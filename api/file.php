<?php
require_once __DIR__ . '/_guard.php';

// Support upload action routed to files.php
if (isset($_REQUEST['action']) && $_REQUEST['action'] === 'upload') {
    require __DIR__ . '/files.php';
    exit;
}

// Discard any previous buffer/whitespace so binary headers are clean
while (ob_get_level()) {
    ob_end_clean();
}

$fileId = (int)($_GET['id'] ?? ($_GET['patient_file_id'] ?? 0));
$staffId = (int)($_GET['staff_id'] ?? 0);
$hospitalLogoId = (int)($_GET['hospital_logo'] ?? 0);
$download = isset($_GET['download']);
$thumb = isset($_GET['thumb']);
$qrToken = trim($_GET['token'] ?? '');

// -------------------------------------------------------------
// 0. STREAM HOSPITAL BRANDING LOGO (Public/Session safe branding asset)
// -------------------------------------------------------------
if ($hospitalLogoId > 0) {
    $stmt = $conn->prepare("SELECT logo_data, logo_mime, logo_path FROM hospitals WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $hospitalLogoId);
        $stmt->execute();
        $hRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($hRow && !empty($hRow['logo_data'])) {
            $mime = $hRow['logo_mime'] ?: 'image/png';
            header("Content-Type: " . $mime);
            header("Content-Length: " . strlen($hRow['logo_data']));
            header("Cache-Control: public, max-age=3600");
            echo $hRow['logo_data'];
            exit;
        }
        if ($hRow && !empty($hRow['logo_path'])) {
            $disk = __DIR__ . '/../' . ltrim($hRow['logo_path'], '/');
            if (is_file($disk)) {
                header("Content-Type: " . (@mime_content_type($disk) ?: 'image/png'));
                header("Content-Length: " . filesize($disk));
                header("Cache-Control: public, max-age=3600");
                readfile($disk);
                exit;
            }
        }
    }
    $fallbackLogo = __DIR__ . '/../images/Logo.png';
    if (is_file($fallbackLogo)) {
        header("Content-Type: image/png");
        header("Content-Length: " . filesize($fallbackLogo));
        readfile($fallbackLogo);
        exit;
    }
    http_response_code(404);
    exit;
}

// -------------------------------------------------------------
// 1. STREAM STAFF AVATAR (Authenticated Hospital Member Only)
// -------------------------------------------------------------
if ($staffId > 0) {
    $auth = cp_require_auth();
    $hid = $auth['hospital_id'];
    $stmt = $conn->prepare("SELECT id, first_name, last_name, avatar, avatar_data, avatar_mime FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
    $stmt->bind_param("ii", $staffId, $hid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row && !empty($row['avatar_data'])) {
        $data = $row['avatar_data'];
        $mime = $row['avatar_mime'] ?: 'image/jpeg';

        header("Content-Type: " . $mime);
        header("Content-Length: " . strlen($data));
        header("Cache-Control: private, max-age=3600");
        $etag = md5('staff_' . $staffId . '_' . strlen($data));
        header("ETag: \"$etag\"");

        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH'], '"') === $etag) {
            http_response_code(304);
            exit;
        }

        echo $data;
        exit;
    }
    if ($row && !empty($row['avatar']) && strpos($row['avatar'], 'uploads/') !== false) {
        $diskAv = __DIR__ . '/../' . ltrim($row['avatar'], '/');
        if (is_file($diskAv)) {
            header("Content-Type: " . (@mime_content_type($diskAv) ?: 'image/jpeg'));
            header("Content-Length: " . filesize($diskAv));
            header("Cache-Control: private, max-age=3600");
            readfile($diskAv);
            exit;
        }
    }
    http_response_code(404);
    die("Avatar not found.");
}

// -------------------------------------------------------------
// 2. STREAM PATIENT FILE
// -------------------------------------------------------------
if ($fileId > 0) {
    $stmt = $conn->prepare("SELECT id, patient_id, title, file_name, mime_type, file_size, file_data, file_path, thumbnail_path, uploaded_by_id FROM patient_files WHERE id = ?");
    $stmt->bind_param("i", $fileId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        // Fallback: check images table
        $imgStmt = $conn->prepare("SELECT id, patient_id, image_name as title, image_name as file_name, image_type as mime_type, file_size, image_data as file_data, image_path as file_path, thumbnail_path, uploaded_by_id FROM images WHERE id = ?");
        if ($imgStmt) {
            $imgStmt->bind_param("i", $fileId);
            $imgStmt->execute();
            $row = $imgStmt->get_result()->fetch_assoc();
        }
    }

    if (!$row) {
        http_response_code(404);
        die("404 Not Found: Medical record file not found.");
    }

    // Permission check
    $is_admin = (!empty($_SESSION['is_admin']) 
        || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') 
        || (!empty($_SESSION['hospital_id']) && empty($_SESSION['staff_id']))
        || (isset($_SESSION['staff_role']) && (strtolower($_SESSION['staff_role']) === 'system administrator' || strpos(strtolower($_SESSION['staff_role']), 'admin') !== false)));
    $current_staff_id = (int)($_SESSION['staff_id'] ?? 0);
    
    $can_view = $is_admin;
    if (!$can_view && $current_staff_id > 0) {
        if (checkStaffPermission($conn, $current_staff_id, 'can_view_files')) {
            $can_view = true;
        }
    }
    
    // Allow public patient access via lifetime QR token ONLY IF not a logged-in staff member
    if (!$can_view && $current_staff_id === 0 && !$is_admin && !empty($qrToken)) {
        $qrCheck = $conn->prepare("SELECT id FROM patients WHERE id = ? AND qr_token = ?");
        if ($qrCheck) {
            $qrCheck->bind_param("ss", $row['patient_id'], $qrToken);
            $qrCheck->execute();
            if ($qrCheck->get_result()->fetch_assoc()) {
                $can_view = true;
            }
        }
    }

    if (!$can_view) {
        http_response_code(403);
        die("403 Forbidden: You do not have permission to view patient files. (Upload-Only authorization)");
    }

    $patient_id = $row['patient_id'];
    $fileName = $row['file_name'] ?: ($row['title'] ?: "medical_record_{$fileId}");
    $mimeType = $row['mime_type'];
    
    $binaryData = null;
    $servePath = null;
    
    // A. Check thumbnail if requested
    if ($thumb && !empty($row['thumbnail_path'])) {
        $cleanThumb = preg_replace('/\?.*$/', '', $row['thumbnail_path']);
        if (strpos($cleanThumb, 'uploads/') !== false && !str_ends_with(strtolower($cleanThumb), '.php')) {
            $testPath = __DIR__ . '/../' . ltrim($cleanThumb, '/');
            if (file_exists($testPath) && is_file($testPath)) {
                $servePath = $testPath;
                $fileName = "thumb_" . $fileName;
            }
        }
    }
    
    // B. Check original disk file if not thumbnail (or if thumbnail wasn't found on disk)
    if (!$servePath && !$thumb && !empty($row['file_path'])) {
        $cleanFilePath = preg_replace('/\?.*$/', '', $row['file_path']);
        if (strpos($cleanFilePath, 'uploads/') !== false && !str_ends_with(strtolower($cleanFilePath), '.php')) {
            $testPath = __DIR__ . '/../' . ltrim($cleanFilePath, '/');
            if (file_exists($testPath) && is_file($testPath)) {
                $servePath = $testPath;
            }
        }
    }
    
    if ($servePath && file_exists($servePath) && is_file($servePath)) {
        $binaryData = file_get_contents($servePath);
        if (!$mimeType) {
            $mimeType = mime_content_type($servePath);
        }
    }

    // Additional fallback paths in case files moved to normal/ or bed_time/
    if (empty($binaryData) && !empty($fileName)) {
        $baseName = basename($fileName);
        $candidatePaths = [
            __DIR__ . "/../uploads/patients/{$patient_id}/normal/{$baseName}",
            __DIR__ . "/../uploads/patients/{$patient_id}/normal/thumbnails/{$baseName}",
            __DIR__ . "/../uploads/patients/{$patient_id}/originals/{$baseName}",
            __DIR__ . "/../uploads/patients/{$patient_id}/thumbnails/{$baseName}",
            __DIR__ . "/../uploads/{$baseName}"
        ];
        foreach ($candidatePaths as $cp) {
            if (file_exists($cp) && is_file($cp)) {
                $binaryData = file_get_contents($cp);
                if (!$mimeType) $mimeType = @mime_content_type($cp);
                break;
            }
        }
    }
    
    // C. Fallback to database binary BLOB
    if (empty($binaryData) && !empty($row['file_data'])) {
        $binaryData = $row['file_data'];
    }

    if (empty($binaryData)) {
        http_response_code(404);
        die("404 Not Found: File data is unavailable.");
    }

    if (!$mimeType) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->buffer($binaryData) ?: 'application/octet-stream';
    }

    // Log file view in audit log
    if (!$thumb && !empty($_SESSION['hospital_id'])) {
        $logStmt = $conn->prepare("INSERT INTO file_audit_log (hospital_id, patient_id, file_id, action, staff_id, staff_name, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($logStmt) {
            $hospId = (int)$_SESSION['hospital_id'];
            $actionStr = $download ? 'download' : 'view';
            $staffName = $_SESSION['staff_name'] ?? ($is_admin ? 'Admin' : 'System');
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $logStmt->bind_param("isiisss", $hospId, $patient_id, $fileId, $actionStr, $current_staff_id, $staffName, $ip);
            $logStmt->execute();
        }
    }

    $length = strlen($binaryData);
    $etag = md5($fileId . '_' . $length . ($thumb ? '_thumb' : ''));

    header("ETag: \"$etag\"");
    header("Cache-Control: public, max-age=86400");

    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH'], '"') === $etag) {
        http_response_code(304);
        exit;
    }

    header("Content-Type: " . $mimeType);
    header("Content-Length: " . $length);

    $disposition = $download ? 'attachment' : 'inline';
    header("Content-Disposition: {$disposition}; filename=\"" . addslashes($fileName) . "\"");

    echo $binaryData;
    exit;
}

// -------------------------------------------------------------
// 3. STREAM BY FILE NAME OR PATH (Authenticated & Permission-Guarded)
// -------------------------------------------------------------
$rawPath = trim($_GET['path'] ?? ($_GET['file'] ?? ''));
if ($rawPath !== '') {
    $auth = cp_require_permission('can_view_files', 'Permission denied: Viewing patient archive files requires can_view_files authorization.');
    $cleanPath = basename(preg_replace('/\?.*$/', '', $rawPath));
    $stmt = $conn->prepare("SELECT id, file_data, mime_type, file_name FROM patient_files WHERE file_name = ? OR file_path LIKE ? LIMIT 1");
    $likePath = "%" . $cleanPath . "%";
    $stmt->bind_param("ss", $cleanPath, $likePath);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row && !empty($row['file_data'])) {
        $mime = $row['mime_type'] ?: 'application/octet-stream';
        header("Content-Type: " . $mime);
        header("Content-Length: " . strlen($row['file_data']));
        header("Content-Disposition: inline; filename=\"" . addslashes($row['file_name']) . "\"");
        header("Cache-Control: private, max-age=3600");
        echo $row['file_data'];
        exit;
    }

    $uploadsRoot = realpath(__DIR__ . '/../uploads');
    $diskPath = $uploadsRoot ? realpath(__DIR__ . '/../uploads/' . $cleanPath) : false;
    if ($diskPath && $uploadsRoot && str_starts_with($diskPath, $uploadsRoot) && is_file($diskPath) && !str_ends_with(strtolower($cleanPath), '.php')) {
        header("Content-Type: " . (@mime_content_type($diskPath) ?: 'application/octet-stream'));
        header("Content-Length: " . filesize($diskPath));
        readfile($diskPath);
        exit;
    }
}

http_response_code(400);
die("Bad Request: Specify a valid file ID.");
