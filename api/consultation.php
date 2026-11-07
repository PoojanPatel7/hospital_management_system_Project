<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$action = $_REQUEST['action'] ?? '';

function createConsultThumb($sourcePath, $thumbPath, $maxWidth = 300, $maxHeight = 300) {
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'get_consultation') {
        $appointment_id = (int)($_GET['appointment_id'] ?? 0);
        if (!$appointment_id) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment ID required']);
        }

        $stmt = $conn->prepare("SELECT id, patient_id, status, stage, doctor_notes, bed_number FROM appointments WHERE id = ?");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $appt = $stmt->get_result()->fetch_assoc();

        if (!$appt) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment not found']);
        }

        // Get diagnoses
        $dRes = $conn->query("SELECT description FROM diagnoses WHERE appointment_id = $appointment_id ORDER BY id ASC");
        $diagnoses = [];
        if ($dRes) {
            while ($d = $dRes->fetch_assoc()) {
                $diagnoses[] = $d['description'];
            }
        }

        // Get medicines
        $mRes = $conn->query("SELECT medicine_name as name, dosage as dose, frequency as freq, duration, instructions as note FROM prescriptions WHERE appointment_id = $appointment_id ORDER BY id ASC");
        $medicines = [];
        if ($mRes) {
            while ($m = $mRes->fetch_assoc()) {
                $medicines[] = $m;
            }
        }

        // Get attached files from patient_files
        $fRes = $conn->query("SELECT id, title, file_path, file_name, mime_type, file_size, DATE_FORMAT(record_date, '%b %d, %Y') as file_date FROM patient_files WHERE appointment_id = $appointment_id ORDER BY id ASC");
        $files = [];
        if ($fRes) {
            while ($f = $fRes->fetch_assoc()) {
                if (empty($f['file_path']) || strpos($f['file_path'], 'api/file.php') === false) {
                    $f['file_path'] = 'api/file.php?id=' . $f['id'] . '&file=' . urlencode($f['file_name'] ?: 'file');
                }
                $files[] = $f;
            }
        }

        // Get images from images table
        $iRes = $conn->query("SELECT id, patient_id, appointment_id, image_name, image_path, thumbnail_path, image_type, type, file_size, source, patient_file_id, DATE_FORMAT(created_at, '%b %d, %Y %h:%i %p') as created_at_formatted FROM images WHERE appointment_id = $appointment_id ORDER BY id ASC");
        $images = [];
        if ($iRes) {
            while ($img = $iRes->fetch_assoc()) {
                if (!empty($img['patient_file_id'])) {
                    $img['view_url'] = 'api/file.php?id=' . $img['patient_file_id'] . '&file=' . urlencode($img['image_name']);
                } else if (!empty($img['image_path'])) {
                    $img['view_url'] = $img['image_path'];
                }
                $images[] = $img;
            }
        }

        // Extract ordered diagnostic tests from timeline if any
        $tRes = $conn->query("SELECT event_description FROM timeline_events WHERE appointment_id = $appointment_id AND event_description LIKE '%diagnostic tests%' ORDER BY id DESC LIMIT 1");
        $tests_ordered = '';
        if ($tRow = $tRes->fetch_assoc()) {
            if (preg_match('/diagnostic tests \((.*?)\)\.\s*Waiting/i', $tRow['event_description'], $matches)) {
                $tests_ordered = $matches[1];
            } else if (preg_match('/diagnostic tests \((.*)\)/i', $tRow['event_description'], $matches)) {
                $tests_ordered = $matches[1];
            }
        }

        jsonResponse([
            'status' => 'success',
            'data' => [
                'appointment_id' => $appt['id'],
                'patient_id' => $appt['patient_id'],
                'status' => $appt['status'],
                'stage' => (int)$appt['stage'],
                'doctor_notes' => $appt['doctor_notes'] ?? '',
                'bed_number' => $appt['bed_number'],
                'diagnoses' => $diagnoses,
                'medicines' => $medicines,
                'files' => $files,
                'images' => $images,
                'tests_ordered' => $tests_ordered
            ]
        ]);
    }
}
else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'delete_image') {
        $image_id = (int)($_POST['image_id'] ?? ($_GET['image_id'] ?? 0));
        if (!$image_id) {
            jsonResponse(['status' => 'error', 'message' => 'Image ID required']);
        }
        $stmtFind = $conn->prepare("SELECT id, patient_file_id, image_path, thumbnail_path FROM images WHERE id = ?");
        $stmtFind->bind_param("i", $image_id);
        $stmtFind->execute();
        $imgRow = $stmtFind->get_result()->fetch_assoc();
        if ($imgRow) {
            if (!empty($imgRow['image_path'])) {
                @unlink(__DIR__ . '/../' . ltrim($imgRow['image_path'], '/'));
            }
            if (!empty($imgRow['thumbnail_path']) && $imgRow['thumbnail_path'] !== $imgRow['image_path']) {
                @unlink(__DIR__ . '/../' . ltrim($imgRow['thumbnail_path'], '/'));
            }
            if (!empty($imgRow['patient_file_id'])) {
                $conn->query("DELETE FROM patient_files WHERE id = " . (int)$imgRow['patient_file_id']);
            }
            $conn->query("DELETE FROM images WHERE id = $image_id");
            jsonResponse(['status' => 'success', 'message' => 'Image deleted successfully']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Image record not found']);
        }
    }
    else if ($action === 'save_with_files') {
        try {
            $conn->begin_transaction();

            $app_id = (int)$_POST['appointment_id'];
            $patient_id = $_POST['patient_id'] ?? '';
            $diagnoses = json_decode($_POST['diagnoses'] ?? '[]', true) ?? [];
            $medicines = json_decode($_POST['medicines'] ?? '[]', true) ?? [];
            $disposition = $_POST['disposition'] ?? 'Normal Medicine';
            $notes = $_POST['doctor_notes'] ?? '';
            $bed_number = $_POST['bed_number'] ?? null;
            $consult_mode = $_POST['consultation_mode'] ?? 'manual';

            $new_status = 'Discharged (Normal Medicine)';
            $new_stage = 5;
            $event_desc = "Consultation finalized. Discharged with medicine.";

            /*
            // COMMENTED OUT: Waiting for Reports (Only Go Home or To Bed disposition)
            if ($disposition === 'Waiting for Reports') {
                $new_status = 'Waiting for Reports';
                $new_stage = 3;
                $tests_ordered = $_POST['tests_ordered'] ?? '';
                $event_desc = "Consultation on hold. Patient sent for diagnostic tests" . ($tests_ordered ? " ($tests_ordered)" : "") . ". Waiting for reports.";
                $bed_number = null;
            } else 
            */
            if ($disposition !== 'Normal Medicine' && $bed_number) {
                $new_status = "Admitted ($disposition)";
                $event_desc = "Patient admitted to $disposition Bed [$bed_number].";
                
                $stmtBed = $conn->prepare("UPDATE beds SET status = 'Occupied', patient_id = ? WHERE bed_number = ?");
                $stmtBed->bind_param("ss", $patient_id, $bed_number);
                $stmtBed->execute();
            } else {
                $bed_number = null;
            }

            $stmtApp = $conn->prepare("UPDATE appointments SET status = ?, stage = ?, doctor_notes = ?, bed_number = ? WHERE id = ?");
            $stmtApp->bind_param("sissi", $new_status, $new_stage, $notes, $bed_number, $app_id);
            $stmtApp->execute();

            // Clear previous diagnoses & prescriptions for this appointment
            $conn->query("DELETE FROM diagnoses WHERE appointment_id = $app_id");
            $conn->query("DELETE FROM prescriptions WHERE appointment_id = $app_id");

            $stmtDiag = $conn->prepare("INSERT INTO diagnoses (appointment_id, description) VALUES (?, ?)");
            foreach ($diagnoses as $diag) {
                if (trim($diag) === '') continue;
                $stmtDiag->bind_param("is", $app_id, $diag);
                $stmtDiag->execute();
            }

            // Save medicines if provided (Manual Entry)
            if (!empty($medicines) && is_array($medicines)) {
                $stmtMed = $conn->prepare("INSERT INTO prescriptions (appointment_id, medicine_name, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($medicines as $med) {
                    $medName = trim($med['name'] ?? '');
                    if ($medName === '') continue;
                    $dose = $med['dose'] ?? ($med['dosage'] ?? '');
                    $freq = $med['freq'] ?? ($med['frequency'] ?? '');
                    $duration = $med['duration'] ?? '';
                    $instruction = $med['note'] ?? ($med['instructions'] ?? '');
                    $stmtMed->bind_param("isssss", $app_id, $medName, $dose, $freq, $duration, $instruction);
                    $stmtMed->execute();
                }
            }

            $time_now = date('h:i A');
            $stmtTL = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $stmtTL->bind_param("isss", $app_id, $patient_id, $time_now, $event_desc);
            $stmtTL->execute();

            // --- Handle Image Uploads (Camera & Device - Max 5 images) ---
            $uploadedImages = null;
            if (isset($_FILES['consult_images']) && !empty($_FILES['consult_images']['name'])) {
                $uploadedImages = $_FILES['consult_images'];
            } else if (isset($_FILES['files']) && !empty($_FILES['files']['name'])) {
                $uploadedImages = $_FILES['files'];
            }

            if ($uploadedImages && isset($uploadedImages['name'])) {
                $namesArr = is_array($uploadedImages['name']) ? $uploadedImages['name'] : [$uploadedImages['name']];
                $tmpArr   = is_array($uploadedImages['tmp_name']) ? $uploadedImages['tmp_name'] : [$uploadedImages['tmp_name']];
                $errorArr = is_array($uploadedImages['error']) ? $uploadedImages['error'] : [$uploadedImages['error']];
                $sizeArr  = is_array($uploadedImages['size']) ? $uploadedImages['size'] : [$uploadedImages['size']];
                $typeArr  = is_array($uploadedImages['type']) ? $uploadedImages['type'] : [$uploadedImages['type']];

                $imageNames = $_POST['image_names'] ?? [];
                $imageTypes = $_POST['image_types'] ?? [];
                $imageSources = $_POST['image_sources'] ?? []; // 'camera' or 'device'
                $titles = $_POST['file_titles'] ?? [];
                $categories = $_POST['file_categories'] ?? [];

                $staff_id = $_SESSION['staff_id'] ?? null;
                $staff_name = $_SESSION['staff_name'] ?? ($_SESSION['username'] ?? 'Doctor');
                $now = date('Y-m-d H:i:s');

                // Prepare directories
                $patientOrigDir = __DIR__ . "/../uploads/patients/{$patient_id}/originals";
                $patientThumbDir = __DIR__ . "/../uploads/patients/{$patient_id}/thumbnails";
                $prescDir = __DIR__ . "/../uploads/prescriptions";
                if (!is_dir($patientOrigDir)) @mkdir($patientOrigDir, 0755, true);
                if (!is_dir($patientThumbDir)) @mkdir($patientThumbDir, 0755, true);
                if (!is_dir($prescDir)) @mkdir($prescDir, 0755, true);

                $stmtImg = $conn->prepare("INSERT INTO images (patient_id, appointment_id, image_name, image_path, thumbnail_path, image_type, type, file_size, source, image_data, patient_file_id, uploaded_by_id, uploaded_by_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmtFile = $conn->prepare("INSERT INTO patient_files (patient_id, appointment_id, title, file_name, mime_type, file_size, file_data, file_path, thumbnail_path, record_date, category, uploaded_by_id, uploaded_by_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                // Enforce max 5 images
                $countLimit = min(5, count($namesArr));
                for ($i = 0; $i < $countLimit; $i++) {
                    if ($errorArr[$i] === UPLOAD_ERR_OK && (is_uploaded_file($tmpArr[$i]) || file_exists($tmpArr[$i]))) {
                        $tmpName = $tmpArr[$i];
                        $origFileName = !empty($imageNames[$i]) ? basename($imageNames[$i]) : basename($namesArr[$i]);
                        $ext = strtolower(pathinfo($origFileName, PATHINFO_EXTENSION));
                        if (!$ext) $ext = 'jpg';

                        $fileSize = (int)$sizeArr[$i];
                        if ($fileSize <= 0 && file_exists($tmpName)) {
                            $fileSize = filesize($tmpName);
                        }

                        $mimeType = mime_content_type($tmpName) ?: ($typeArr[$i] ?? 'image/jpeg');
                        $source = !empty($imageSources[$i]) ? strtolower($imageSources[$i]) : 'device';
                        $imgCategory = !empty($categories[$i]) ? $categories[$i] : (!empty($imageTypes[$i]) ? $imageTypes[$i] : 'Prescription');

                        $binaryContent = file_get_contents($tmpName);

                        $uniquePrefix = $patient_id . "_" . uniqid();
                        $savedName = $uniquePrefix . "." . $ext;
                        $diskPath = $patientOrigDir . "/" . $savedName;
                        $relPath = "uploads/patients/{$patient_id}/originals/{$savedName}";

                        // Copy to root uploads & prescriptions for fast direct URL access
                        $rootUploadDest = __DIR__ . "/../uploads/" . $savedName;
                        @copy($tmpName, $rootUploadDest);
                        $prescDest = __DIR__ . "/../uploads/prescriptions/" . $savedName;
                        @copy($tmpName, $prescDest);

                        if (@move_uploaded_file($tmpName, $diskPath) || file_exists($diskPath) || @copy($rootUploadDest, $diskPath)) {
                            // Generate thumbnail
                            $thumbName = "thumb_" . $uniquePrefix . ".jpg";
                            $thumbDiskPath = $patientThumbDir . "/" . $thumbName;
                            $relThumbPath = "uploads/patients/{$patient_id}/thumbnails/{$thumbName}";

                            $thumbCreated = createConsultThumb($diskPath, $thumbDiskPath, 300, 300);
                            if (!$thumbCreated) {
                                $relThumbPath = $relPath;
                            }

                            // 1. Insert into patient_files
                            $initialPath = "api/file.php?file=" . urlencode($origFileName);
                            $docTitle = ($source === 'camera' ? 'Camera Prescription Photo' : (!empty($titles[$i]) ? $titles[$i] : 'Prescription Image'));
                            $stmtFile->bind_param("sisssisssssis", $patient_id, $app_id, $docTitle, $origFileName, $mimeType, $fileSize, $binaryContent, $initialPath, $relThumbPath, $now, $imgCategory, $staff_id, $staff_name);
                            $stmtFile->execute();
                            $patientFileId = (int)$stmtFile->insert_id;

                            $finalFilePath = "api/file.php?id=" . $patientFileId . "&file=" . urlencode($origFileName);
                            $conn->query("UPDATE patient_files SET file_path = '" . $conn->real_escape_string($finalFilePath) . "' WHERE id = " . $patientFileId);

                            // 2. Insert into images table
                            $stmtImg->bind_param("sissssssssiis",
                                $patient_id,
                                $app_id,
                                $origFileName,
                                $relPath,
                                $relThumbPath,
                                $mimeType,
                                $imgCategory,
                                $fileSize,
                                $source,
                                $binaryContent,
                                $patientFileId,
                                $staff_id,
                                $staff_name
                            );
                            $stmtImg->execute();
                        }
                    }
                }
            }

            $conn->commit();
            jsonResponse(['status' => 'success', 'message' => 'Consultation saved successfully']);
        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
    else if ($action === 'save') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $appointment_id = (int)$data['appointment_id'];
        $patient_id = $data['patient_id'];
        $diagnoses = $data['diagnoses'] ?? [];
        $medicines = $data['medicines'] ?? [];
        $disposition = $data['disposition'] ?? 'Normal Medicine';
        $doctor_notes = $data['doctor_notes'] ?? '';
        $bed_number = $data['bed_number'] ?? null;
        
        $conn->begin_transaction();
        
        try {
            $conn->query("DELETE FROM diagnoses WHERE appointment_id = " . (int)$appointment_id);
            $conn->query("DELETE FROM prescriptions WHERE appointment_id = " . (int)$appointment_id);

            // Save diagnoses
            $stmtD = $conn->prepare("INSERT INTO diagnoses (appointment_id, description) VALUES (?, ?)");
            foreach ($diagnoses as $diag) {
                if (trim($diag) === '') continue;
                $stmtD->bind_param("is", $appointment_id, $diag);
                $stmtD->execute();
            }
            
            // Save medicines
            $stmtM = $conn->prepare("INSERT INTO prescriptions (appointment_id, medicine_name, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($medicines as $med) {
                $medName = trim($med['name'] ?? '');
                if ($medName === '') continue;
                $dose = $med['dose'] ?? ($med['dosage'] ?? '');
                $freq = $med['freq'] ?? ($med['frequency'] ?? '');
                $duration = $med['duration'] ?? '';
                $instruction = $med['note'] ?? ($med['instructions'] ?? '');
                $stmtM->bind_param("isssss", $appointment_id, $medName, $dose, $freq, $duration, $instruction);
                $stmtM->execute();
            }
            
            // Update appointment
            $status = 'Discharged (Normal Medicine)';
            $stage = 5;
            $event_desc = "Consultation finalized. Diagnosed with: " . implode(', ', $diagnoses) . ". Normal medicine prescribed and discharged.";
            
            /*
            // COMMENTED OUT: Waiting for Reports (Only Go Home or To Bed disposition)
            if ($disposition === 'Waiting for Reports') {
                $status = 'Waiting for Reports';
                $stage = 3;
                $tests_ordered = $data['tests_ordered'] ?? '';
                $event_desc = "Consultation on hold. Patient sent for diagnostic tests" . ($tests_ordered ? " ($tests_ordered)" : "") . ". Waiting for reports.";
                $bed_number = null;
            } else 
            */
            if ($disposition !== 'Normal Medicine' && $bed_number) {
                $status = "Admitted ($disposition)";
                $event_desc = "Patient admitted to $disposition Bed [$bed_number]. Diagnoses: " . implode(', ', $diagnoses) . ".";
                
                $stmtB = $conn->prepare("UPDATE beds SET status = 'Occupied', patient_id = ? WHERE bed_number = ?");
                $stmtB->bind_param("ss", $patient_id, $bed_number);
                $stmtB->execute();
            } else {
                $bed_number = null;
            }
            
            $stmtA = $conn->prepare("UPDATE appointments SET status = ?, stage = ?, bed_number = ?, doctor_notes = ? WHERE id = ?");
            $stmtA->bind_param("sissi", $status, $stage, $bed_number, $doctor_notes, $appointment_id);
            $stmtA->execute();
            
            // Timeline event
            $time_now = date('h:i A');
            $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $tStmt->bind_param("isss", $appointment_id, $patient_id, $time_now, $event_desc);
            $tStmt->execute();
            
            $conn->commit();
            jsonResponse(['status' => 'success', 'message' => "Patient record updated. Disposition: $status."]);
            
        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => 'Failed to save consultation: ' . $e->getMessage()]);
        }
    }
}
?>