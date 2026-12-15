<?php
/**
 * CarePulse OS — Unified Clinical & Online Consultation API
 * Consolidates in-person OPD consultations (api/consultation.php) and telehealth workflows
 * (formerly api/online_consultation.php) using includes/file_storage_helper.php.
 */
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/file_storage_helper.php';

header('Content-Type: application/json');

$auth = cp_require_auth();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST') {
    cp_verify_csrf();
}

$hospital_id = $auth['hospital_id'];
$staff_id = (int)$auth['staff_id'];
$staff_name = $auth['actor']['name'];

$jsonInput = cp_json_input();
$action = $_REQUEST['action'] ?? ($jsonInput['action'] ?? '');

// Backward-compatible online consultation endpoints
if ($method === 'GET' && $action === 'get_patient_consultations') {
    cp_require_permission('can_consult_online', 'Permission denied: Telehealth access required.');
    $patient_id = trim((string)($_GET['patient_id'] ?? ''));
    if ($patient_id === '') jsonResponse(['status' => 'error', 'message' => 'Patient ID required']);

    $stmt = $conn->prepare("SELECT c.*,
                                   COALESCE((SELECT CONCAT(first_name, ' ', last_name) FROM staff WHERE staff_code = c.doctor_id LIMIT 1),
                                            (SELECT name FROM doctors WHERE id = c.doctor_id LIMIT 1)) AS doctor_name
                            FROM online_consultations c
                            WHERE c.patient_id = ? AND c.hospital_id = ?
                            ORDER BY c.started_at DESC");
    $stmt->bind_param("si", $patient_id, $hospital_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $consultations = [];
    while ($row = $res->fetch_assoc()) $consultations[] = $row;
    $stmt->close();
    jsonResponse(['status' => 'success', 'data' => $consultations]);
}

if ($method === 'GET' && $action === 'get_online_queue') {
    cp_require_permission('can_consult_online', 'Permission denied: Telehealth access required.');
    $stmt = $conn->prepare("SELECT c.*, p.name AS patient_name, p.surname AS patient_surname, p.phone AS patient_phone, p.age, p.gender,
                                   COALESCE((SELECT CONCAT(first_name, ' ', last_name) FROM staff WHERE staff_code = c.doctor_id LIMIT 1),
                                            (SELECT name FROM doctors WHERE id = c.doctor_id LIMIT 1)) AS doctor_name
                            FROM online_consultations c
                            JOIN patients p ON c.patient_id = p.id
                            WHERE c.hospital_id = ?
                            ORDER BY FIELD(c.status, 'in_progress', 'initiated', 'completed', 'cancelled'), c.started_at DESC
                            LIMIT 100");
    $stmt->bind_param("i", $hospital_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $list = [];
    while ($r = $res->fetch_assoc()) $list[] = $r;
    $stmt->close();
    jsonResponse(['status' => 'success', 'data' => $list]);
}

if ($method === 'GET' && $action === 'get_consultation') {
    $appointment_id = (int)($_GET['appointment_id'] ?? 0);
    $online_id = (int)($_GET['id'] ?? 0);

    if ($online_id > 0 && $appointment_id === 0) {
        cp_require_permission('can_consult_online', 'Permission denied: Telehealth access required.');
        $stmt = $conn->prepare("SELECT c.*, COALESCE((SELECT CONCAT(first_name, ' ', last_name) FROM staff WHERE staff_code = c.doctor_id LIMIT 1), (SELECT name FROM doctors WHERE id = c.doctor_id LIMIT 1)) AS doctor_name
                                FROM online_consultations c WHERE c.id = ? AND c.hospital_id = ?");
        $stmt->bind_param("ii", $online_id, $hospital_id);
        $stmt->execute();
        $consultation = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($consultation) jsonResponse(['status' => 'success', 'data' => $consultation]);
        jsonResponse(['status' => 'error', 'message' => 'Consultation not found']);
    }

    if (!$appointment_id) {
        jsonResponse(['status' => 'error', 'message' => 'Appointment ID required']);
    }

    $stmt = $conn->prepare("SELECT id, patient_id, status, stage, doctor_notes, bed_number FROM appointments WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
    $stmt->bind_param("ii", $appointment_id, $hospital_id);
    $stmt->execute();
    $appt = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$appt) {
        jsonResponse(['status' => 'error', 'message' => 'Appointment not found']);
    }

    $diagnoses = [];
    if ($ds = $conn->prepare("SELECT description FROM diagnoses WHERE appointment_id = ? ORDER BY id ASC")) {
        $ds->bind_param("i", $appointment_id);
        $ds->execute();
        $dr = $ds->get_result();
        while ($d = $dr->fetch_assoc()) $diagnoses[] = $d['description'];
        $ds->close();
    }

    $medicines = [];
    if ($ms = $conn->prepare("SELECT medicine_name as name, dosage as dose, frequency as freq, duration, instructions as note FROM prescriptions WHERE appointment_id = ? ORDER BY id ASC")) {
        $ms->bind_param("i", $appointment_id);
        $ms->execute();
        $mr = $ms->get_result();
        while ($m = $mr->fetch_assoc()) $medicines[] = $m;
        $ms->close();
    }

    $files = [];
    if ($fs = $conn->prepare("SELECT id, title, file_path, file_name, mime_type, file_size, DATE_FORMAT(record_date, '%b %d, %Y') as file_date FROM patient_files WHERE appointment_id = ? ORDER BY id ASC")) {
        $fs->bind_param("i", $appointment_id);
        $fs->execute();
        $fr = $fs->get_result();
        while ($f = $fr->fetch_assoc()) {
            $f['file_path'] = 'api/file.php?id=' . $f['id'] . '&file=' . urlencode($f['file_name'] ?: 'file');
            $files[] = $f;
        }
        $fs->close();
    }

    $images = [];
    if ($is = $conn->prepare("SELECT id, patient_id, appointment_id, image_name, image_path, thumbnail_path, image_type, type, file_size, source, patient_file_id, DATE_FORMAT(created_at, '%b %d, %Y %h:%i %p') as created_at_formatted FROM images WHERE appointment_id = ? ORDER BY id ASC")) {
        $is->bind_param("i", $appointment_id);
        $is->execute();
        $ir = $is->get_result();
        while ($img = $ir->fetch_assoc()) {
            $img['view_url'] = !empty($img['patient_file_id'])
                ? ('api/file.php?id=' . $img['patient_file_id'] . '&file=' . urlencode($img['image_name']))
                : ($img['image_path'] ?? '');
            $images[] = $img;
        }
        $is->close();
    }

    $tests_ordered = '';
    if ($ts = $conn->prepare("SELECT event_description FROM timeline_events WHERE appointment_id = ? AND event_description LIKE '%diagnostic tests%' ORDER BY id DESC LIMIT 1")) {
        $ts->bind_param("i", $appointment_id);
        $ts->execute();
        $tr = $ts->get_result()->fetch_assoc();
        $ts->close();
        if ($tr) {
            if (preg_match('/diagnostic tests \((.*?)\)\.\s*Waiting/i', $tr['event_description'], $m)) $tests_ordered = $m[1];
            elseif (preg_match('/diagnostic tests \((.*)\)/i', $tr['event_description'], $m)) $tests_ordered = $m[1];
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

if ($method === 'POST') {
    if ($action === 'initiate') {
        cp_require_permission('can_consult_online', 'Permission denied: Initiating telehealth requires can_consult_online.');
        $patient_id = trim((string)($jsonInput['patient_id'] ?? ($_POST['patient_id'] ?? '')));
        $doctor_id = trim((string)($jsonInput['doctor_id'] ?? ($_POST['doctor_id'] ?? ($_SESSION['staff_code'] ?? ''))));
        if ($patient_id === '' || $doctor_id === '') {
            jsonResponse(['status' => 'error', 'message' => 'Patient ID and Doctor ID required']);
        }
        $stmt = $conn->prepare("INSERT INTO online_consultations (hospital_id, patient_id, doctor_id, status) VALUES (?, ?, ?, 'in_progress')");
        $stmt->bind_param("iss", $hospital_id, $patient_id, $doctor_id);
        if ($stmt->execute()) {
            $cid = $stmt->insert_id;
            $stmt->close();
            cp_audit_log($conn, 'online_consult_initiated', 'online_consultations', (string)$cid, "Started online consult for patient $patient_id", $hospital_id);
            jsonResponse(['status' => 'success', 'consultation_id' => $cid]);
        }
        jsonResponse(['status' => 'error', 'message' => 'Failed to initiate consultation']);
    }

    if ($action === 'save_consultation') {
        cp_require_permission('can_consult_online', 'Permission denied: Saving telehealth notes requires can_consult_online.');
        $id = (int)($_POST['id'] ?? ($jsonInput['id'] ?? 0));
        $patient_id = trim((string)($_POST['patient_id'] ?? ($jsonInput['patient_id'] ?? '')));
        $diagnosis = trim((string)($_POST['diagnosis'] ?? ($jsonInput['diagnosis'] ?? '')));
        $prescription_notes = trim((string)($_POST['prescription_notes'] ?? ($jsonInput['prescription_notes'] ?? '')));
        $doctor_notes = trim((string)($_POST['doctor_notes'] ?? ($jsonInput['doctor_notes'] ?? '')));
        $consultation_fee = (float)($_POST['consultation_fee'] ?? ($jsonInput['consultation_fee'] ?? 0));

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE online_consultations SET diagnosis = ?, prescription_notes = ?, doctor_notes = ?, consultation_fee = ? WHERE id = ? AND hospital_id = ?");
            $stmt->bind_param("sssddi", $diagnosis, $prescription_notes, $doctor_notes, $consultation_fee, $id, $hospital_id);
            $stmt->execute();
            $stmt->close();

            if (!empty($_FILES['prescription_files']['name']) && is_array($_FILES['prescription_files']['name'])) {
                $cnt = count($_FILES['prescription_files']['name']);
                for ($i = 0; $i < $cnt; $i++) {
                    if ($_FILES['prescription_files']['error'][$i] === UPLOAD_ERR_OK) {
                        cp_save_patient_media($conn, [
                            'hospital_id' => $hospital_id,
                            'patient_id' => $patient_id,
                            'staff_id' => $staff_id,
                            'staff_name' => $staff_name,
                            'title' => 'Online Prescription - ' . date('d M Y'),
                            'category' => 'Prescription',
                            'description' => 'Prescription from Online Consultation #' . $id,
                            'tmp_path' => $_FILES['prescription_files']['tmp_name'][$i],
                            'orig_name' => $_FILES['prescription_files']['name'][$i],
                            'mime_type' => $_FILES['prescription_files']['type'][$i] ?? null,
                        ]);
                    }
                }
            }

            $event_desc = "Online consultation updated. Diagnosis: " . ($diagnosis ?: 'Pending');
            $time_now = date('h:i A');
            $tStmt = $conn->prepare("INSERT INTO timeline_events (patient_id, event_time, event_description) VALUES (?, ?, ?)");
            $tStmt->bind_param("sss", $patient_id, $time_now, $event_desc);
            $tStmt->execute();
            $tStmt->close();

            $conn->commit();
            jsonResponse(['status' => 'success', 'message' => 'Consultation saved']);
        } catch (Throwable $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    if ($action === 'complete') {
        cp_require_permission('can_consult_online', 'Permission denied: Completing telehealth requires can_consult_online.');
        $id = (int)($_POST['id'] ?? ($jsonInput['id'] ?? 0));
        $patient_id = trim((string)($_POST['patient_id'] ?? ($jsonInput['patient_id'] ?? '')));

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE online_consultations SET status = 'completed', completed_at = NOW() WHERE id = ? AND hospital_id = ?");
            $stmt->bind_param("ii", $id, $hospital_id);
            $stmt->execute();
            $stmt->close();

            $event_desc = "Online consultation completed.";
            $time_now = date('h:i A');
            $tStmt = $conn->prepare("INSERT INTO timeline_events (patient_id, event_time, event_description) VALUES (?, ?, ?)");
            $tStmt->bind_param("sss", $patient_id, $time_now, $event_desc);
            $tStmt->execute();
            $tStmt->close();

            $conn->commit();
            jsonResponse(['status' => 'success', 'message' => 'Consultation completed']);
        } catch (Throwable $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    if ($action === 'delete_image') {
        cp_require_any_permission(['can_delete_files', 'can_edit_files', 'can_consult_online']);
        $image_id = (int)($_POST['image_id'] ?? ($_GET['image_id'] ?? ($jsonInput['image_id'] ?? 0)));
        if (!$image_id) jsonResponse(['status' => 'error', 'message' => 'Image ID required']);

        $stmtFind = $conn->prepare("SELECT id, patient_file_id, image_path, thumbnail_path FROM images WHERE id = ?");
        $stmtFind->bind_param("i", $image_id);
        $stmtFind->execute();
        $imgRow = $stmtFind->get_result()->fetch_assoc();
        $stmtFind->close();

        if ($imgRow) {
            if (!empty($imgRow['image_path'])) @unlink(__DIR__ . '/../' . ltrim($imgRow['image_path'], '/'));
            if (!empty($imgRow['thumbnail_path']) && $imgRow['thumbnail_path'] !== $imgRow['image_path']) @unlink(__DIR__ . '/../' . ltrim($imgRow['thumbnail_path'], '/'));
            if (!empty($imgRow['patient_file_id'])) {
                $pfDel = $conn->prepare("DELETE FROM patient_files WHERE id = ?");
                $pfId = (int)$imgRow['patient_file_id'];
                $pfDel->bind_param("i", $pfId);
                $pfDel->execute();
                $pfDel->close();
            }
            $imDel = $conn->prepare("DELETE FROM images WHERE id = ?");
            $imDel->bind_param("i", $image_id);
            $imDel->execute();
            $imDel->close();
            jsonResponse(['status' => 'success', 'message' => 'Image deleted successfully']);
        }
        jsonResponse(['status' => 'error', 'message' => 'Image record not found']);
    }

    if ($action === 'save_with_files') {
        $conn->begin_transaction();
        try {
            $app_id = (int)$_POST['appointment_id'];
            $patient_id = trim((string)($_POST['patient_id'] ?? ''));
            $diagnoses = json_decode($_POST['diagnoses'] ?? '[]', true) ?? [];
            $medicines = json_decode($_POST['medicines'] ?? '[]', true) ?? [];
            $disposition = trim((string)($_POST['disposition'] ?? 'Normal Medicine'));
            $notes = trim((string)($_POST['doctor_notes'] ?? ''));
            $bed_number = $_POST['bed_number'] ?? null;

            $new_status = 'Discharged (Normal Medicine)';
            $new_stage = 5;
            $event_desc = "Consultation finalized. Discharged with medicine.";

            if ($disposition !== 'Normal Medicine' && $bed_number) {
                $new_status = "Admitted ($disposition)";
                $event_desc = "Patient admitted to $disposition Bed [$bed_number].";
                $stmtBed = $conn->prepare("UPDATE beds SET status = 'Occupied', patient_id = ? WHERE bed_number = ? AND (hospital_id = ? OR hospital_id IS NULL)");
                $stmtBed->bind_param("ssi", $patient_id, $bed_number, $hospital_id);
                $stmtBed->execute();
                $stmtBed->close();
            } else {
                $bed_number = null;
            }

            $stmtApp = $conn->prepare("UPDATE appointments SET status = ?, stage = ?, doctor_notes = ?, bed_number = ? WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
            $stmtApp->bind_param("sissii", $new_status, $new_stage, $notes, $bed_number, $app_id, $hospital_id);
            $stmtApp->execute();
            $stmtApp->close();

            $dDel = $conn->prepare("DELETE FROM diagnoses WHERE appointment_id = ?");
            $dDel->bind_param("i", $app_id);
            $dDel->execute();
            $dDel->close();

            $pDel = $conn->prepare("DELETE FROM prescriptions WHERE appointment_id = ?");
            $pDel->bind_param("i", $app_id);
            $pDel->execute();
            $pDel->close();

            $stmtDiag = $conn->prepare("INSERT INTO diagnoses (appointment_id, description) VALUES (?, ?)");
            foreach ($diagnoses as $diag) {
                if (trim((string)$diag) === '') continue;
                $stmtDiag->bind_param("is", $app_id, $diag);
                $stmtDiag->execute();
            }
            $stmtDiag->close();

            if (!empty($medicines) && is_array($medicines)) {
                $stmtMed = $conn->prepare("INSERT INTO prescriptions (appointment_id, medicine_name, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($medicines as $med) {
                    $medName = trim((string)($med['name'] ?? ''));
                    if ($medName === '') continue;
                    $dose = $med['dose'] ?? ($med['dosage'] ?? '');
                    $freq = $med['freq'] ?? ($med['frequency'] ?? '');
                    $duration = $med['duration'] ?? '';
                    $instruction = $med['note'] ?? ($med['instructions'] ?? '');
                    $stmtMed->bind_param("isssss", $app_id, $medName, $dose, $freq, $duration, $instruction);
                    $stmtMed->execute();
                }
                $stmtMed->close();
            }

            $time_now = date('h:i A');
            $stmtTL = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $stmtTL->bind_param("isss", $app_id, $patient_id, $time_now, $event_desc);
            $stmtTL->execute();
            $stmtTL->close();

            // Canonical file uploads (single copy via shared storage helper, zero triple-writes!)
            $uploadedImages = $_FILES['consult_images'] ?? ($_FILES['files'] ?? null);
            if ($uploadedImages && !empty($uploadedImages['name'])) {
                $namesArr = is_array($uploadedImages['name']) ? $uploadedImages['name'] : [$uploadedImages['name']];
                $tmpArr   = is_array($uploadedImages['tmp_name']) ? $uploadedImages['tmp_name'] : [$uploadedImages['tmp_name']];
                $errorArr = is_array($uploadedImages['error']) ? $uploadedImages['error'] : [$uploadedImages['error']];
                $typeArr  = is_array($uploadedImages['type']) ? $uploadedImages['type'] : [$uploadedImages['type']];

                $imageNames = $_POST['image_names'] ?? [];
                $imageTypes = $_POST['image_types'] ?? [];
                $imageSources = $_POST['image_sources'] ?? [];
                $titles = $_POST['file_titles'] ?? [];
                $categories = $_POST['file_categories'] ?? [];

                $countLimit = min(5, count($namesArr));
                for ($i = 0; $i < $countLimit; $i++) {
                    if ($errorArr[$i] === UPLOAD_ERR_OK) {
                        $source = strtolower((string)($imageSources[$i] ?? 'device'));
                        $cat = $categories[$i] ?? ($imageTypes[$i] ?? 'Prescription');
                        $docTitle = ($source === 'camera' ? 'Camera Prescription Photo' : (!empty($titles[$i]) ? $titles[$i] : 'Prescription Image'));
                        cp_save_patient_media($conn, [
                            'hospital_id' => $hospital_id,
                            'patient_id' => $patient_id,
                            'appointment_id' => $app_id,
                            'staff_id' => $staff_id,
                            'staff_name' => $staff_name,
                            'title' => $docTitle,
                            'category' => $cat,
                            'tags' => 'Consultation',
                            'tmp_path' => $tmpArr[$i],
                            'orig_name' => !empty($imageNames[$i]) ? $imageNames[$i] : $namesArr[$i],
                            'mime_type' => $typeArr[$i] ?? null,
                        ]);
                    }
                }
            }

            $conn->commit();
            jsonResponse(['status' => 'success', 'message' => 'Consultation saved successfully']);
        } catch (Throwable $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    if ($action === 'save') {
        $data = $jsonInput;
        $appointment_id = (int)($data['appointment_id'] ?? 0);
        $patient_id = trim((string)($data['patient_id'] ?? ''));
        $diagnoses = $data['diagnoses'] ?? [];
        $medicines = $data['medicines'] ?? [];
        $disposition = trim((string)($data['disposition'] ?? 'Normal Medicine'));
        $doctor_notes = trim((string)($data['doctor_notes'] ?? ''));
        $bed_number = $data['bed_number'] ?? null;

        $conn->begin_transaction();
        try {
            $dDel = $conn->prepare("DELETE FROM diagnoses WHERE appointment_id = ?");
            $dDel->bind_param("i", $appointment_id);
            $dDel->execute();
            $dDel->close();

            $pDel = $conn->prepare("DELETE FROM prescriptions WHERE appointment_id = ?");
            $pDel->bind_param("i", $appointment_id);
            $pDel->execute();
            $pDel->close();

            $stmtD = $conn->prepare("INSERT INTO diagnoses (appointment_id, description) VALUES (?, ?)");
            foreach ($diagnoses as $diag) {
                if (trim((string)$diag) === '') continue;
                $stmtD->bind_param("is", $appointment_id, $diag);
                $stmtD->execute();
            }
            $stmtD->close();

            $stmtM = $conn->prepare("INSERT INTO prescriptions (appointment_id, medicine_name, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($medicines as $med) {
                $medName = trim((string)($med['name'] ?? ''));
                if ($medName === '') continue;
                $dose = $med['dose'] ?? ($med['dosage'] ?? '');
                $freq = $med['freq'] ?? ($med['frequency'] ?? '');
                $duration = $med['duration'] ?? '';
                $instruction = $med['note'] ?? ($med['instructions'] ?? '');
                $stmtM->bind_param("isssss", $appointment_id, $medName, $dose, $freq, $duration, $instruction);
                $stmtM->execute();
            }
            $stmtM->close();

            $status = 'Discharged (Normal Medicine)';
            $stage = 5;
            $event_desc = "Consultation finalized. Diagnosed with: " . implode(', ', $diagnoses) . ". Normal medicine prescribed and discharged.";

            if ($disposition !== 'Normal Medicine' && $bed_number) {
                $status = "Admitted ($disposition)";
                $event_desc = "Patient admitted to $disposition Bed [$bed_number]. Diagnoses: " . implode(', ', $diagnoses) . ".";
                $stmtB = $conn->prepare("UPDATE beds SET status = 'Occupied', patient_id = ? WHERE bed_number = ? AND (hospital_id = ? OR hospital_id IS NULL)");
                $stmtB->bind_param("ssi", $patient_id, $bed_number, $hospital_id);
                $stmtB->execute();
                $stmtB->close();
            } else {
                $bed_number = null;
            }

            $stmtA = $conn->prepare("UPDATE appointments SET status = ?, stage = ?, bed_number = ?, doctor_notes = ? WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
            $stmtA->bind_param("sissii", $status, $stage, $bed_number, $doctor_notes, $appointment_id, $hospital_id);
            $stmtA->execute();
            $stmtA->close();

            $time_now = date('h:i A');
            $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $tStmt->bind_param("isss", $appointment_id, $patient_id, $time_now, $event_desc);
            $tStmt->execute();
            $tStmt->close();

            $conn->commit();
            jsonResponse(['status' => 'success', 'message' => "Patient record updated. Disposition: $status."]);
        } catch (Throwable $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}

jsonResponse(['status' => 'error', 'message' => 'Invalid consultation action.']);
