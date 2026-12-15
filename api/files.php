<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/file_storage_helper.php';

$auth = cp_require_auth();
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    cp_verify_csrf();
}

$action = $_REQUEST['action'] ?? '';
$is_admin = !empty($auth['is_admin']);
$staff_id = (int)$auth['staff_id'];
$staff_name = $auth['actor']['name'];
$hospital_id = $auth['hospital_id'];

function cp_log_file_audit(mysqli $conn, int $hospital_id, string $patient_id, int $fileId, string $action, int $staff_id, string $staff_name): void {
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $stmt = $conn->prepare("INSERT INTO file_audit_log (hospital_id, patient_id, file_id, action, staff_id, staff_name, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isisiss", $hospital_id, $patient_id, $fileId, $action, $staff_id, $staff_name, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

function createThumbnail($sourcePath, $thumbPath, $maxWidth = 200, $maxHeight = 200) {
    if (!function_exists('imagecreatetruecolor') || !function_exists('getimagesize')) {
        return false;
    }
    try {
        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) return false;
        
        list($origW, $origH, $type) = $imageInfo;
        if ($origW <= 0 || $origH <= 0) return false;

        $ratio = min($maxWidth / $origW, $maxHeight / $origH);
        $newW = max(1, (int)($origW * $ratio));
        $newH = max(1, (int)($origH * $ratio));
        
        $thumb = @imagecreatetruecolor($newW, $newH);
        if (!$thumb) return false;
        
        $source = false;
        switch ($type) {
            case IMAGETYPE_JPEG: 
                if (function_exists('imagecreatefromjpeg')) $source = @imagecreatefromjpeg($sourcePath); 
                break;
            case IMAGETYPE_PNG:
                if (function_exists('imagecreatefrompng')) {
                    $source = @imagecreatefrompng($sourcePath);
                    @imagealphablending($thumb, false);
                    @imagesavealpha($thumb, true);
                }
                break;
            case IMAGETYPE_GIF: 
                if (function_exists('imagecreatefromgif')) $source = @imagecreatefromgif($sourcePath); 
                break;
            case IMAGETYPE_WEBP: 
                if (function_exists('imagecreatefromwebp')) $source = @imagecreatefromwebp($sourcePath); 
                break;
            case IMAGETYPE_BMP: 
                if (function_exists('imagecreatefrombmp')) $source = @imagecreatefrombmp($sourcePath); 
                break;
            default: 
                @imagedestroy($thumb);
                return false;
        }
        
        if (!$source) {
            @imagedestroy($thumb);
            return false;
        }
        @imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        @imagejpeg($thumb, $thumbPath, 85);
        @imagedestroy($thumb);
        @imagedestroy($source);
        return file_exists($thumbPath);
    } catch (\Throwable $e) {
        return false;
    }
}

if ($action === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_admin && !checkStaffPermission($conn, $staff_id, 'can_upload') && !checkStaffPermission($conn, $staff_id, 'can_upload_files')) {
        jsonResponse(['status' => 'error', 'message' => 'Permission denied: Your staff account is not authorized to upload patient medical files.']);
    }

    $patient_id = trim($_POST['patient_id'] ?? '');
    $appointment_id = !empty($_POST['appointment_id']) ? (int)$_POST['appointment_id'] : null;
    if (!$patient_id) {
        jsonResponse(['status' => 'error', 'message' => 'Patient ID required']);
    }

    $titles = $_POST['titles'] ?? [];
    $categories = $_POST['categories'] ?? [];
    $highlights = $_POST['highlights'] ?? [];
    $descriptions = $_POST['descriptions'] ?? [];
    $record_dates = $_POST['record_dates'] ?? [];
    $tags = $_POST['tags'] ?? [];

    $isBedTime = (isset($_POST['is_bed_time']) && ($_POST['is_bed_time'] === '1' || $_POST['is_bed_time'] === 'true'))
        || (isset($_POST['category']) && in_array($_POST['category'], ['Admission Monitor', 'Hourly Bed Monitor', 'Bed Observation'], true));

    $fileItems = [];
    if (isset($_FILES['files']) && is_array($_FILES['files']['name'])) {
        for ($i = 0; $i < count($_FILES['files']['name']); $i++) {
            if ($_FILES['files']['error'][$i] === UPLOAD_ERR_OK) {
                $fileItems[] = [
                    'name' => $_FILES['files']['name'][$i],
                    'tmp_name' => $_FILES['files']['tmp_name'][$i],
                    'type' => $_FILES['files']['type'][$i] ?? '',
                    'binary' => null,
                ];
            }
        }
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileItems[] = [
            'name' => $_FILES['image']['name'],
            'tmp_name' => $_FILES['image']['tmp_name'],
            'type' => $_FILES['image']['type'] ?? '',
            'binary' => null,
        ];
    }

    $b64Inputs = [];
    if (!empty($_POST['images_base64'])) {
        if (is_array($_POST['images_base64'])) {
            $b64Inputs = $_POST['images_base64'];
        } else {
            $dec = json_decode((string)$_POST['images_base64'], true);
            $b64Inputs = is_array($dec) ? $dec : [$_POST['images_base64']];
        }
    } elseif (!empty($_POST['image_base64'])) {
        $b64Inputs = [$_POST['image_base64']];
    }

    foreach ($b64Inputs as $b64Str) {
        if (empty($b64Str)) continue;
        $b64Ext = 'jpg';
        if (preg_match('/^data:image\/(\w+);base64,/', (string)$b64Str, $m)) {
            $b64Ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
            $b64Str = substr((string)$b64Str, strpos((string)$b64Str, ',') + 1);
        }
        $rawBin = base64_decode((string)$b64Str);
        if ($rawBin) {
            $fileItems[] = [
                'name' => 'camera_snap_' . date('Ymd_His') . '_' . uniqid() . '.' . $b64Ext,
                'tmp_name' => null,
                'type' => 'image/' . ($b64Ext === 'jpg' ? 'jpeg' : $b64Ext),
                'binary' => $rawBin,
            ];
        }
    }

    if (empty($fileItems)) {
        jsonResponse(['status' => 'error', 'message' => 'No files or camera snapshots provided for upload.']);
    }

    $uploadedIds = [];
    $uploadedItems = [];
    foreach ($fileItems as $idx => $fItem) {
        $saved = cp_save_patient_media($conn, [
            'hospital_id' => $hospital_id,
            'patient_id' => $patient_id,
            'appointment_id' => $appointment_id,
            'admission_id' => $_POST['admission_id'] ?? null,
            'staff_id' => $staff_id,
            'staff_name' => $staff_name,
            'title' => trim((string)($titles[$idx] ?? ($_POST['title'] ?? ''))),
            'category' => trim((string)($categories[$idx] ?? ($_POST['category'] ?? ($isBedTime ? 'Admission Monitor' : 'Scan Report')))),
            'highlight' => trim((string)($highlights[$idx] ?? ($_POST['highlight'] ?? ''))),
            'description' => trim((string)($descriptions[$idx] ?? ($_POST['description'] ?? ''))),
            'tags' => trim((string)($tags[$idx] ?? ($_POST['tag'] ?? ($isBedTime ? 'Bed Time' : 'Normal File')))),
            'record_date' => $record_dates[$idx] ?? ($_POST['record_date'] ?? date('Y-m-d H:i:s')),
            'is_bed_time' => $isBedTime,
            'tmp_path' => $fItem['tmp_name'],
            'binary_data' => $fItem['binary'],
            'orig_name' => $fItem['name'],
            'mime_type' => $fItem['type'],
        ]);
        if ($saved) {
            $uploadedIds[] = $saved['id'];
            $uploadedItems[] = $saved;
        }
    }

    jsonResponse([
        'status' => 'success',
        'uploaded_ids' => $uploadedIds,
        'files' => $uploadedItems,
        'message' => count($uploadedIds) . ' file(s) uploaded successfully'
    ]);
}
elseif ($action === 'get_files' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$is_admin && !checkStaffPermission($conn, $staff_id, 'can_view_files')) {
        jsonResponse(['status' => 'error', 'message' => 'Permission denied: Viewing medical archive files is restricted for your account. (Upload-Only authorization)']);
    }

    $patient_id = $_GET['patient_id'] ?? '';
    if (!$patient_id) jsonResponse(['status' => 'error', 'message' => 'Patient ID required']);
    
    $where = ["patient_id = ?"];
    $params = [$patient_id];
    $types = "s";
    
    if (!empty($_GET['appointment_id'])) {
        $where[] = "appointment_id = ?";
        $params[] = $_GET['appointment_id'];
        $types .= "i";
    }
    if (!empty($_GET['category'])) {
        $where[] = "category = ?";
        $params[] = $_GET['category'];
        $types .= "s";
    }
    if (!empty($_GET['from_date'])) {
        $where[] = "record_date >= ?";
        $params[] = $_GET['from_date'] . ' 00:00:00';
        $types .= "s";
    }
    if (!empty($_GET['to_date'])) {
        $where[] = "record_date <= ?";
        $params[] = $_GET['to_date'] . ' 23:59:59';
        $types .= "s";
    }
    if (!empty($_GET['uploaded_by'])) {
        $where[] = "uploaded_by_id = ?";
        $params[] = $_GET['uploaded_by'];
        $types .= "i";
    }
    if (!empty($_GET['search'])) {
        $search = "%" . $_GET['search'] . "%";
        $where[] = "(title LIKE ? OR description LIKE ? OR highlight LIKE ? OR tags LIKE ?)";
        $params = array_merge($params, [$search, $search, $search, $search]);
        $types .= "ssss";
    }
    
    $sort = $_GET['sort'] ?? 'date_desc';
    $order = "ORDER BY record_date DESC";
    if ($sort === 'date_asc') $order = "ORDER BY record_date ASC";
    elseif ($sort === 'title_asc') $order = "ORDER BY title ASC";
    elseif ($sort === 'category') $order = "ORDER BY category ASC, record_date DESC";
    
    $whereSql = implode(' AND ', $where);
    $query = "SELECT * FROM patient_files WHERE $whereSql $order";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $files = [];
    while ($row = $result->fetch_assoc()) {
        unset($row['file_data']); // Do not send raw blob data in JSON
        $row['url'] = "api/file.php?id=" . $row['id'] . "&file=" . urlencode($row['file_name'] ?: 'file');
        $row['thumb_url'] = "api/file.php?id=" . $row['id'] . "&thumb=1";
        $row['file_path'] = $row['url'];
        $files[] = $row;
    }
    
    jsonResponse(['status' => 'success', 'data' => $files]);
}
elseif ($action === 'get_file_detail' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$is_admin && !checkStaffPermission($conn, $staff_id, 'can_view_files')) {
        jsonResponse(['status' => 'error', 'message' => 'Permission denied: Viewing medical archive files is restricted for your account. (Upload-Only authorization)']);
    }

    $file_id = (int)($_GET['file_id'] ?? 0);
    if (!$file_id) jsonResponse(['status' => 'error', 'message' => 'File ID required']);
    
    $stmt = $conn->prepare("SELECT * FROM patient_files WHERE id = ?");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    
    if (!$row) jsonResponse(['status' => 'error', 'message' => 'File not found']);
    
    unset($row['file_data']);
    $row['url'] = "api/file.php?id=" . $row['id'] . "&file=" . urlencode($row['file_name'] ?: 'file');
    $row['thumb_url'] = "api/file.php?id=" . $row['id'] . "&thumb=1";
    $row['file_path'] = $row['url'];
    
    jsonResponse(['status' => 'success', 'data' => $row]);
}
elseif ($action === 'update_file' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_admin && !checkStaffPermission($conn, $staff_id, 'can_edit_files')) {
        jsonResponse(['status' => 'error', 'message' => 'Permission denied']);
    }
    
    $file_id = (int)($_POST['file_id'] ?? 0);
    if (!$file_id) jsonResponse(['status' => 'error', 'message' => 'File ID required']);
    
    $title = $_POST['title'] ?? '';
    $category = $_POST['category'] ?? '';
    $highlight = $_POST['highlight'] ?? '';
    $description = $_POST['description'] ?? '';
    $tags = $_POST['tags'] ?? '';
    $record_date = $_POST['record_date'] ?? '';
    
    $stmt = $conn->prepare("UPDATE patient_files SET title=?, category=?, highlight=?, description=?, tags=?, record_date=? WHERE id=?");
    $stmt->bind_param("ssssssi", $title, $category, $highlight, $description, $tags, $record_date, $file_id);
    
    if ($stmt->execute()) {
        $ptStmt = $conn->prepare("SELECT patient_id FROM patient_files WHERE id = ? LIMIT 1");
        if ($ptStmt) {
            $ptStmt->bind_param("i", $file_id);
            $ptStmt->execute();
            $ptRow = $ptStmt->get_result()->fetch_assoc();
            $ptStmt->close();
            if ($ptRow) {
                cp_log_file_audit($conn, $hospital_id, $ptRow['patient_id'], $file_id, 'edit', $staff_id, $staff_name);
            }
        }
        jsonResponse(['status' => 'success']);
    } else {
        jsonResponse(['status' => 'error', 'message' => 'Update failed']);
    }
}
elseif ($action === 'delete_file' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_admin && !checkStaffPermission($conn, $staff_id, 'can_delete_files')) {
        jsonResponse(['status' => 'error', 'message' => 'Permission denied']);
    }
    
    $file_id = (int)($_POST['file_id'] ?? 0);
    if (!$file_id) jsonResponse(['status' => 'error', 'message' => 'File ID required']);
    
    $stmt = $conn->prepare("SELECT patient_id, file_path, thumbnail_path FROM patient_files WHERE id = ?");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    
    if ($row) {
        $patient_id = $row['patient_id'];
        
        $delStmt = $conn->prepare("DELETE FROM patient_files WHERE id = ?");
        $delStmt->bind_param("i", $file_id);
        
        if ($delStmt->execute()) {
            if ($row['file_path']) @unlink(__DIR__ . '/../' . $row['file_path']);
            if ($row['thumbnail_path']) @unlink(__DIR__ . '/../' . $row['thumbnail_path']);
            
            cp_log_file_audit($conn, $hospital_id, $patient_id, $file_id, 'delete', $staff_id, $staff_name);
            
            jsonResponse(['status' => 'success']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Delete failed']);
        }
    } else {
        jsonResponse(['status' => 'error', 'message' => 'File not found']);
    }
}
elseif ($action === 'get_categories' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $categories = ['X-Ray', 'Blood Report', 'MRI', 'CT Scan', 'Prescription', 'Ultrasound', 'ECG', 'Other'];
    jsonResponse(['status' => 'success', 'data' => $categories]);
}
elseif ($action === 'get_appointment_files' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $patient_id = $_GET['patient_id'] ?? '';
    if (!$patient_id) jsonResponse(['status' => 'error', 'message' => 'Patient ID required']);
    
    $stmt = $conn->prepare("SELECT * FROM patient_files WHERE patient_id = ? AND appointment_id IS NOT NULL ORDER BY appointment_id DESC, record_date DESC");
    $stmt->bind_param("s", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $grouped = [];
    while ($row = $result->fetch_assoc()) {
        unset($row['file_data']);
        $row['url'] = "api/file.php?id=" . $row['id'];
        $row['thumb_url'] = $row['thumbnail_path'] ? "api/file.php?id=" . $row['id'] . "&thumb=1" : null;
        
        $aid = $row['appointment_id'];
        if (!isset($grouped[$aid])) {
            $grouped[$aid] = [];
        }
        $grouped[$aid][] = $row;
    }
    
    jsonResponse(['status' => 'success', 'data' => $grouped]);
}

jsonResponse(['status' => 'error', 'message' => 'Invalid action']);
