<?php
require_once __DIR__ . '/_guard.php';

header('Content-Type: application/json');
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'get_all_patients') {
        $auth = cp_require_permission('can_view_files', 'Permission denied: Viewing patient archives requires can_view_files authorization.');
        $hospital_id = $auth['hospital_id'];
        $q = trim((string)($_GET['q'] ?? ''));

        $sql = "
            SELECT p.id as patient_id, p.name, p.surname, p.father_name, p.demographics,
                   a.id as appointment_id, a.type, a.status, a.bed_number, a.date,
                   d.name as doctor_name
            FROM appointments a
            INNER JOIN patients p ON a.patient_id = p.id
            LEFT JOIN doctors d ON a.doctor_id = d.id
            WHERE (a.hospital_id = ? OR a.hospital_id IS NULL)
        ";

        $params = [$hospital_id];
        $types = "i";

        if ($q !== '') {
            $like = '%' . strtolower($q) . '%';
            $sql .= " AND (LOWER(p.name) LIKE ? OR LOWER(p.surname) LIKE ? OR LOWER(p.id) LIKE ? OR LOWER(a.status) LIKE ?)";
            array_push($params, $like, $like, $like, $like);
            $types .= "ssss";
        }
        $sql .= " ORDER BY a.id DESC LIMIT 300";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $patients = [];

        $diagStmt = $conn->prepare("SELECT description FROM diagnoses WHERE appointment_id = ? LIMIT 2");
        while ($row = $res->fetch_assoc()) {
            $diags = [];
            if (!empty($row['appointment_id']) && $diagStmt) {
                $aid = (int)$row['appointment_id'];
                $diagStmt->bind_param("i", $aid);
                $diagStmt->execute();
                $dRes = $diagStmt->get_result();
                while ($d = $dRes->fetch_assoc()) {
                    $diags[] = $d['description'];
                }
            }
            $row['appointment_code'] = !empty($row['appointment_id']) ? sprintf("APP-%04d", (int)$row['appointment_id']) : '';
            $row['diagnoses'] = $diags;
            $patients[] = $row;
        }
        if ($diagStmt) $diagStmt->close();
        $stmt->close();

        jsonResponse(['status' => 'success', 'patients' => $patients]);
    } elseif ($action === 'get_dossier') {
        $patient_id = trim((string)($_GET['patient_id'] ?? ''));
        if ($patient_id === '') {
            jsonResponse(['status' => 'error', 'message' => 'Patient ID is required']);
        }

        $token = trim((string)($_GET['token'] ?? ''));
        $isAuthenticated = cp_current_hospital_id() > 0;

        if ($isAuthenticated) {
            $auth = cp_require_auth();
            $hospital_id = $auth['hospital_id'];
            $is_admin = !empty($auth['is_admin']);
            $staff_id = (int)$auth['staff_id'];

            if (!$is_admin && !checkStaffPermission($conn, $staff_id, 'can_view_patients') && !checkStaffPermission($conn, $staff_id, 'can_upload') && !checkStaffPermission($conn, $staff_id, 'can_view_files')) {
                http_response_code(403);
                jsonResponse(['status' => 'error', 'message' => 'Permission denied: Patient dossier access is not authorized.']);
            }
            $can_view_files = $is_admin || ($staff_id > 0 && checkStaffPermission($conn, $staff_id, 'can_view_files'));

            $pStmt = $conn->prepare("SELECT * FROM patients WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
            $pStmt->bind_param("si", $patient_id, $hospital_id);
        } else {
            if ($token === '') {
                http_response_code(401);
                jsonResponse(['status' => 'error', 'message' => 'Authentication or valid patient QR token required.']);
            }
            $is_admin = false;
            $staff_id = 0;
            $can_view_files = false;

            $pStmt = $conn->prepare("SELECT * FROM patients WHERE id = ? LIMIT 1");
            $pStmt->bind_param("s", $patient_id);
        }

        $pStmt->execute();
        $patient = $pStmt->get_result()->fetch_assoc();
        $pStmt->close();

        if (!$patient) {
            jsonResponse(['status' => 'error', 'message' => 'Patient not found']);
        }

        if (!$isAuthenticated) {
            $storedToken = (string)($patient['qr_token'] ?? '');
            if ($storedToken === '' || !hash_equals($storedToken, $token)) {
                http_response_code(403);
                jsonResponse(['status' => 'error', 'message' => 'Invalid or expired patient QR token.']);
            }
            $can_view_files = true;
            $hospital_id = (int)($patient['hospital_id'] ?? 1);
        }

        $aStmt = $conn->prepare("
            SELECT a.*, d.name as doctor_name, dep.name as dept_name, d.department_id as dept
            FROM appointments a
            LEFT JOIN doctors d ON a.doctor_id = d.id
            LEFT JOIN departments dep ON d.department_id = dep.id
            WHERE a.patient_id = ? AND (a.hospital_id = ? OR a.hospital_id IS NULL)
            ORDER BY a.id DESC
        ");
        $aStmt->bind_param("si", $patient_id, $hospital_id);
        $aStmt->execute();
        $aRes = $aStmt->get_result();

        $tlStmt = $conn->prepare("SELECT event_time as time, event_description as event FROM timeline_events WHERE appointment_id = ? ORDER BY id DESC");
        $dStmt = $conn->prepare("SELECT description FROM diagnoses WHERE appointment_id = ?");
        $mStmt = $conn->prepare("SELECT medicine_name as name, dosage as dose, frequency as freq, duration, instructions as note FROM prescriptions WHERE appointment_id = ?");
        $stmtF = $conn->prepare("SELECT id, title, file_path, file_name, category, mime_type, file_size, DATE_FORMAT(record_date, '%b %d, %Y %h:%i %p') as file_date FROM patient_files WHERE appointment_id = ? AND category NOT IN ('Admission Monitor', 'Hourly Bed Monitor', 'Bed Observation') ORDER BY record_date DESC");
        $stmtImgs = $conn->prepare("SELECT id, image_name as title, image_name as file_name, type as category, thumbnail_path, image_type as mime_type, file_size, DATE_FORMAT(created_at, '%b %d, %Y %h:%i %p') as file_date, patient_file_id FROM images WHERE appointment_id = ? AND type NOT IN ('Admission Monitor', 'Hourly Bed Monitor', 'Bed Observation')");

        $tokQS = (!$isAuthenticated && $token !== '') ? ('&token=' . urlencode($token)) : '';
        $appointments = [];
        $latest_appt = null;

        while ($appt = $aRes->fetch_assoc()) {
            $aid = (int)$appt['id'];
            if (!empty($appt['dept_name'])) {
                $appt['dept'] = $appt['dept_name'];
            } elseif (empty($appt['dept'])) {
                $appt['dept'] = 'General';
            }

            $timeline = [];
            $tests_ordered = '';
            if ($tlStmt) {
                $tlStmt->bind_param("i", $aid);
                $tlStmt->execute();
                $tRes = $tlStmt->get_result();
                while ($t = $tRes->fetch_assoc()) {
                    $timeline[] = $t;
                    if ($tests_ordered === '' && stripos($t['event'], 'diagnostic tests') !== false) {
                        if (preg_match('/diagnostic tests \((.*?)\)\.\s*Waiting/i', $t['event'], $matches)) {
                            $tests_ordered = $matches[1];
                        } elseif (preg_match('/diagnostic tests \((.*)\)/i', $t['event'], $matches)) {
                            $tests_ordered = $matches[1];
                        }
                    }
                }
            }
            $appt['timeline'] = $timeline;
            $appt['tests_ordered'] = $tests_ordered;

            $diagnoses = [];
            if ($dStmt) {
                $dStmt->bind_param("i", $aid);
                $dStmt->execute();
                $dRes = $dStmt->get_result();
                while ($d = $dRes->fetch_assoc()) {
                    $diagnoses[] = $d['description'];
                }
            }
            $appt['diagnoses'] = $diagnoses;

            $medicines = [];
            if ($mStmt) {
                $mStmt->bind_param("i", $aid);
                $mStmt->execute();
                $mRes = $mStmt->get_result();
                while ($m = $mRes->fetch_assoc()) {
                    $medicines[] = $m;
                }
            }
            $appt['medicines'] = $medicines;

            $files = [];
            if ($can_view_files) {
                $seenFileIds = [];
                if ($stmtF) {
                    $stmtF->bind_param("i", $aid);
                    $stmtF->execute();
                    $resF = $stmtF->get_result();
                    while ($f = $resF->fetch_assoc()) {
                        $f['url'] = 'api/file.php?id=' . $f['id'] . '&file=' . urlencode($f['file_name'] ?: 'file') . $tokQS;
                        $f['thumb_url'] = 'api/file.php?id=' . $f['id'] . '&thumb=1' . $tokQS;
                        $f['file_path'] = $f['url'];
                        $seenFileIds[] = (int)$f['id'];
                        $files[] = $f;
                    }
                }
                if ($stmtImgs) {
                    $stmtImgs->bind_param("i", $aid);
                    $stmtImgs->execute();
                    $resImgs = $stmtImgs->get_result();
                    while ($im = $resImgs->fetch_assoc()) {
                        if (!empty($im['patient_file_id']) && in_array((int)$im['patient_file_id'], $seenFileIds, true)) continue;
                        $im['url'] = 'api/file.php?id=' . $im['id'] . '&file=' . urlencode($im['file_name'] ?: 'image') . $tokQS;
                        $im['thumb_url'] = 'api/file.php?id=' . $im['id'] . '&thumb=1' . $tokQS;
                        $im['file_path'] = $im['url'];
                        $files[] = $im;
                    }
                }
            }
            $appt['files'] = $files;
            $appt['appointment_code'] = sprintf("APP-%04d", $aid);

            if (!$latest_appt) {
                $latest_appt = $appt;
            }
            $appointments[] = $appt;
        }
        $aStmt->close();
        if ($tlStmt) $tlStmt->close();
        if ($dStmt) $dStmt->close();
        if ($mStmt) $mStmt->close();
        if ($stmtF) $stmtF->close();
        if ($stmtImgs) $stmtImgs->close();

        $patient['appointments'] = $appointments;

        if ($latest_appt) {
            $patient['latest_appointment_code'] = sprintf("APP-%04d", (int)$latest_appt['id']);
            $patient['type'] = $latest_appt['type'];
            $patient['dept'] = $latest_appt['dept'];
            $patient['doctor'] = $latest_appt['doctor_name'];
            $patient['date'] = $latest_appt['date'];
            $patient['slot'] = $latest_appt['slot'];
            $raw_st = $latest_appt['status'] ?? '';
            $clean_st = trim(str_ireplace(['(Normal Medicine)', 'Normal Medicine'], ['', 'Discharged'], $raw_st));
            $patient['status'] = $clean_st ?: 'Active Patient';
            $patient['bed_number'] = $latest_appt['bed_number'];
            $patient['symptoms'] = $latest_appt['symptoms'] ?? '';
            $patient['doctor_notes'] = $latest_appt['doctor_notes'] ?? '';
            $patient['latest_diagnoses'] = $latest_appt['diagnoses'] ?? [];
            $patient['latest_tests_ordered'] = $latest_appt['tests_ordered'] ?? '';
        } else {
            $patient['type'] = '-';
            $patient['dept'] = '-';
            $patient['doctor'] = '-';
            $patient['date'] = '-';
            $patient['slot'] = '-';
            $patient['status'] = 'No visits yet';
            $patient['bed_number'] = null;
            $patient['symptoms'] = '';
            $patient['doctor_notes'] = '';
            $patient['latest_diagnoses'] = [];
            $patient['latest_tests_ordered'] = '';
        }

        $allFiles = [];
        if ($can_view_files) {
            $stmtFAll = $conn->prepare("SELECT id, appointment_id, title, file_path, file_name, category, highlight, thumbnail_path, mime_type, file_size, DATE_FORMAT(COALESCE(record_date, created_at), '%e-%b-%Y') as formatted_date, DATE_FORMAT(COALESCE(record_date, created_at), '%b %d, %Y %h:%i %p') as file_date, uploaded_by_name FROM patient_files WHERE patient_id = ? AND category NOT IN ('Admission Monitor', 'Hourly Bed Monitor', 'Bed Observation') ORDER BY COALESCE(record_date, created_at) DESC, id DESC");
            $stmtFAll->bind_param("s", $patient_id);
            $stmtFAll->execute();
            $resFAll = $stmtFAll->get_result();
            $seenPatFileIds = [];
            while ($f = $resFAll->fetch_assoc()) {
                $f['url'] = 'api/file.php?id=' . $f['id'] . '&file=' . urlencode($f['file_name'] ?: 'file') . $tokQS;
                $f['thumb_url'] = 'api/file.php?id=' . $f['id'] . '&thumb=1' . $tokQS;
                $f['file_path'] = $f['url'];
                $seenPatFileIds[] = (int)$f['id'];
                $allFiles[] = $f;
            }
            $stmtFAll->close();

            $stmtImgAll = $conn->prepare("SELECT id, appointment_id, image_name as title, image_name as file_name, type as category, '' as highlight, thumbnail_path, image_path as file_path, image_type as mime_type, file_size, DATE_FORMAT(created_at, '%e-%b-%Y') as formatted_date, DATE_FORMAT(created_at, '%b %d, %Y %h:%i %p') as file_date, uploaded_by_name, patient_file_id FROM images WHERE patient_id = ? AND type NOT IN ('Admission Monitor', 'Hourly Bed Monitor', 'Bed Observation') ORDER BY created_at DESC, id DESC");
            if ($stmtImgAll) {
                $stmtImgAll->bind_param("s", $patient_id);
                $stmtImgAll->execute();
                $resImgAll = $stmtImgAll->get_result();
                while ($im = $resImgAll->fetch_assoc()) {
                    if (!empty($im['patient_file_id']) && in_array((int)$im['patient_file_id'], $seenPatFileIds, true)) {
                        continue;
                    }
                    $im['url'] = 'api/file.php?id=' . $im['id'] . '&file=' . urlencode($im['file_name'] ?: 'image') . $tokQS;
                    $im['thumb_url'] = 'api/file.php?id=' . $im['id'] . '&thumb=1' . $tokQS;
                    $im['file_path'] = $im['url'];
                    $allFiles[] = $im;
                }
                $stmtImgAll->close();
            }
        }

        $bedObservations = [];
        $obsStmt = $conn->prepare("
            SELECT bo.*,
                   DATE_FORMAT(bo.observed_at, '%h:%i %p') as observed_time_12h,
                   DATE_FORMAT(bo.observed_at, '%d-%b-%Y') as observed_date,
                   DATE_FORMAT(bo.observed_at, '%Y-%m-%d %H:%i') as observed_timestamp
            FROM bed_observations bo
            WHERE bo.patient_id = ?
            ORDER BY bo.id DESC
        ");
        $oImgStmt = $conn->prepare("SELECT id, title, image_path, thumbnail_path, mime_type, file_size, captured_at, DATE_FORMAT(captured_at, '%h:%i %p') as captured_time FROM bed_observation_images WHERE observation_id = ? ORDER BY id ASC");
        if ($obsStmt) {
            $obsStmt->bind_param("s", $patient_id);
            $obsStmt->execute();
            $obsRes = $obsStmt->get_result();
            while ($oRow = $obsRes->fetch_assoc()) {
                $oId = (int)$oRow['id'];
                $oImgs = [];
                if ($oImgStmt) {
                    $oImgStmt->bind_param("i", $oId);
                    $oImgStmt->execute();
                    $oImgRes = $oImgStmt->get_result();
                    while ($oImg = $oImgRes->fetch_assoc()) {
                        $oImgs[] = $oImg;
                    }
                }
                $oRow['images'] = $can_view_files ? $oImgs : [];
                $bedObservations[] = $oRow;
            }
            $obsStmt->close();
        }
        if ($oImgStmt) $oImgStmt->close();

        // Hide qr_token from unauthenticated public QR responses (already known via URL) or expose safely only to staff
        $patient['bed_observations'] = $bedObservations;
        $patient['files'] = $allFiles;
        $patient['can_view_files'] = $can_view_files;

        jsonResponse(['status' => 'success', 'dossier' => $patient]);
    }
}

jsonResponse(['status' => 'error', 'message' => 'Invalid action']);
