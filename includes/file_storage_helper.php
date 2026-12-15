<?php
/**
 * CarePulse OS — Unified Media Storage & Thumbnail Helper
 * Single authority for saving clinical documents, consultation Rx photos,
 * and bed monitor images without triple-writing duplicate BLOBs.
 */

if (!function_exists('cp_create_media_thumbnail')) {
    function cp_create_media_thumbnail(string $sourcePath, string $thumbPath, int $maxW = 360, int $maxH = 360): bool {
        if (!function_exists('imagecreatetruecolor') || !function_exists('getimagesize')) {
            return false;
        }
        try {
            $info = @getimagesize($sourcePath);
            if (!$info) return false;
            [$origW, $origH, $type] = $info;
            if ($origW <= 0 || $origH <= 0) return false;

            $ratio = min($maxW / $origW, $maxH / $origH);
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
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('cp_save_patient_media')) {
    /**
     * Stores uploaded or captured media into uploads/patients/{patient_id}/...,
     * writes one canonical row to `patient_files`, and logs to `file_audit_log`.
     *
     * Options:
     * - hospital_id (int)
     * - patient_id (string)
     * - appointment_id (int|null)
     * - staff_id (int)
     * - staff_name (string)
     * - title (string)
     * - category (string)
     * - highlight (string)
     * - description (string)
     * - tags (string)
     * - record_date (string Y-m-d H:i:s)
     * - is_bed_time (bool)
     * - tmp_path (string|null) OR binary_data (string|null)
     * - orig_name (string)
     * - mime_type (string|null)
     * - max_bytes (int) default 25MB
     */
    function cp_save_patient_media(mysqli $conn, array $opts): ?array {
        $patientId = trim((string)($opts['patient_id'] ?? ''));
        if ($patientId === '') return null;

        $hospitalId = (int)($opts['hospital_id'] ?? 1);
        $appointmentId = !empty($opts['appointment_id']) ? (int)$opts['appointment_id'] : null;
        $staffId = (int)($opts['staff_id'] ?? 0);
        $staffName = (string)($opts['staff_name'] ?? 'Staff Member');
        $isBedTime = !empty($opts['is_bed_time'])
            || in_array((string)($opts['category'] ?? ''), ['Admission Monitor', 'Hourly Bed Monitor', 'Bed Observation'], true);

        $origName = basename((string)($opts['orig_name'] ?? ('file_' . date('Ymd_His') . '.jpg')));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'bmp'];
        if (!in_array($ext, $allowedExts, true)) {
            $ext = 'jpg';
            $origName .= '.jpg';
        }

        $safePatient = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $patientId);
        if ($isBedTime) {
            $admId = !empty($opts['admission_id']) ? (int)$opts['admission_id'] : ($appointmentId ?: 'active');
            $dbBase = "uploads/patients/{$safePatient}/bed_time/admission_{$admId}";
        } else {
            $dbBase = "uploads/patients/{$safePatient}/normal";
        }
        $rootDir = dirname(__DIR__);
        $destDir = $rootDir . '/' . $dbBase;
        $thumbDir = $destDir . '/thumbnails';
        if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
        if (!is_dir($thumbDir)) @mkdir($thumbDir, 0755, true);

        $sanitized = preg_replace('/[^a-zA-Z0-9.\-_]/', '_', $origName);
        $uniqueName = uniqid('cp_', true) . '_' . $sanitized;
        $origPath = $destDir . '/' . $uniqueName;
        $dbOrigPath = $dbBase . '/' . $uniqueName;

        $moved = false;
        if (!empty($opts['binary_data'])) {
            $moved = @file_put_contents($origPath, $opts['binary_data']) !== false;
        } elseif (!empty($opts['tmp_path']) && file_exists((string)$opts['tmp_path'])) {
            $tmp = (string)$opts['tmp_path'];
            $moved = @move_uploaded_file($tmp, $origPath) || @rename($tmp, $origPath) || @copy($tmp, $origPath);
        }
        if (!$moved || !is_file($origPath)) {
            return null;
        }

        $maxBytes = (int)($opts['max_bytes'] ?? (25 * 1024 * 1024));
        $fileSize = (int)@filesize($origPath);
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            @unlink($origPath);
            return null;
        }

        $mime = @mime_content_type($origPath) ?: ((string)($opts['mime_type'] ?? 'application/octet-stream'));
        $dbThumbPath = $dbOrigPath;
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true)) {
            $thumbName = 'thumb_' . $uniqueName;
            if (cp_create_media_thumbnail($origPath, $thumbDir . '/' . $thumbName, 400, 300)) {
                $dbThumbPath = $dbBase . '/thumbnails/' . $thumbName;
            }
        }

        $title = trim((string)($opts['title'] ?? ''));
        if ($title === '') $title = 'Clinical Record - ' . date('d M Y, h:i A');
        $category = trim((string)($opts['category'] ?? ($isBedTime ? 'Admission Monitor' : 'Scan Report'))) ?: 'Scan Report';
        $highlight = trim((string)($opts['highlight'] ?? ''));
        $description = trim((string)($opts['description'] ?? ''));
        $tags = trim((string)($opts['tags'] ?? ($isBedTime ? 'Bed Time' : 'Normal File')));
        $rawDate = (string)($opts['record_date'] ?? date('Y-m-d H:i:s'));
        $recordDate = $rawDate !== '' ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $rawDate))) : date('Y-m-d H:i:s');

        // Store BLOB only up to 8MB to protect MariaDB packet limits while disk holds full copy
        $blob = $fileSize <= (8 * 1024 * 1024) ? @file_get_contents($origPath) : null;

        $stmt = $conn->prepare("INSERT INTO patient_files (patient_id, appointment_id, title, category, highlight, description, record_date, tags, file_name, file_path, thumbnail_path, mime_type, file_size, file_data, uploaded_by_id, uploaded_by_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) return null;

        $nullBlob = null;
        $stmt->bind_param(
            "sissssssssssibis",
            $patientId,
            $appointmentId,
            $title,
            $category,
            $highlight,
            $description,
            $recordDate,
            $tags,
            $origName,
            $dbOrigPath,
            $dbThumbPath,
            $mime,
            $fileSize,
            $nullBlob,
            $staffId,
            $staffName
        );
        if ($blob !== null) {
            $stmt->send_long_data(13, $blob);
        }

        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }
        $fileId = (int)$stmt->insert_id;
        $stmt->close();

        // Update file_path to canonical streaming URL if requested
        $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $aStmt = $conn->prepare("INSERT INTO file_audit_log (hospital_id, patient_id, file_id, action, staff_id, staff_name, ip_address) VALUES (?, ?, ?, 'upload', ?, ?, ?)");
        if ($aStmt) {
            $aStmt->bind_param("isiiss", $hospitalId, $patientId, $fileId, $staffId, $staffName, $ip);
            $aStmt->execute();
            $aStmt->close();
        }

        return [
            'id' => $fileId,
            'patient_id' => $patientId,
            'appointment_id' => $appointmentId,
            'title' => $title,
            'category' => $category,
            'file_name' => $origName,
            'file_path' => $dbOrigPath,
            'thumbnail_path' => $dbThumbPath,
            'mime_type' => $mime,
            'file_size' => $fileSize,
            'url' => 'api/file.php?id=' . $fileId . '&file=' . urlencode($origName),
            'thumb_url' => 'api/file.php?id=' . $fileId . '&thumb=1',
        ];
    }
}
