<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/hospital_config.php';

header('Content-Type: application/json');
$action = $_GET['action'] ?? '';

if ($action === 'get_pdf_data') {
    $patient_id = trim((string)($_GET['patient_id'] ?? ''));
    if ($patient_id === '') {
        jsonResponse(['status' => 'error', 'message' => 'Patient ID is required']);
    }

    $token = trim((string)($_GET['token'] ?? ''));
    $isAuthenticated = cp_current_hospital_id() > 0;
    $sessionHospId = cp_current_hospital_id();

    if ($isAuthenticated) {
        $auth = cp_require_auth();
        $sessionHospId = $auth['hospital_id'];
        if (empty($auth['is_admin']) && !checkStaffPermission($conn, (int)$auth['staff_id'], 'can_download_pdf') && !checkStaffPermission($conn, (int)$auth['staff_id'], 'can_view_patients')) {
            http_response_code(403);
            jsonResponse(['status' => 'error', 'message' => 'Permission denied: PDF export requires can_download_pdf authorization.']);
        }
        $pStmt = $conn->prepare("SELECT id, hospital_id, name, surname, father_name, gender, age, blood_group, phone, demographics, qr_token FROM patients WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
        $pStmt->bind_param("si", $patient_id, $sessionHospId);
    } else {
        if ($token === '') {
            http_response_code(401);
            jsonResponse(['status' => 'error', 'message' => 'Authentication or valid patient QR token required.']);
        }
        $pStmt = $conn->prepare("SELECT id, hospital_id, name, surname, father_name, gender, age, blood_group, phone, demographics, qr_token FROM patients WHERE id = ? LIMIT 1");
        $pStmt->bind_param("s", $patient_id);
    }

    $pStmt->execute();
    $patient = $pStmt->get_result()->fetch_assoc();
    $pStmt->close();

    if (!$patient) {
        http_response_code(404);
        jsonResponse(['status' => 'error', 'message' => 'Patient not found']);
    }

    if (!$isAuthenticated) {
        $storedToken = (string)($patient['qr_token'] ?? '');
        if ($storedToken === '' || !hash_equals($storedToken, $token)) {
            http_response_code(403);
            jsonResponse(['status' => 'error', 'message' => 'Invalid or expired patient QR token.']);
        }
    }
    unset($patient['qr_token']);

    $hospital_id = $sessionHospId > 0 ? $sessionHospId : (int)($patient['hospital_id'] ?? 1);
    $appointment_id = !empty($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
    $from_date = trim((string)($_GET['from_date'] ?? ''));
    $to_date = trim((string)($_GET['to_date'] ?? ''));

    // Dynamic Hospital Config & PDF Settings
    $hospProfile = cp_load_hospital_profile($conn, $hospital_id);
    $billingSettings = cp_get_settings_group($conn, $hospital_id, 'billing');

    $hospital = [
        'id' => $hospital_id,
        'name' => $hospProfile['name'],
        'city' => $hospProfile['city'],
        'address' => $hospProfile['address'],
        'phone' => $hospProfile['phone'],
        'email' => $hospProfile['email'],
        'tagline' => $hospProfile['tagline'] ?? '',
        'registration_no' => $hospProfile['registration_no'] ?? '',
        'gst_no' => $hospProfile['gst_no'] ?? '',
        'logo_url' => $hospProfile['logo_url'] ?? 'images/Logo.png',
        'pdf_footer_text' => $billingSettings['pdf_footer_text'] ?? '',
        'pdf_show_qr' => ($billingSettings['pdf_show_qr'] ?? '1') === '1',
        'pdf_show_signature_line' => ($billingSettings['pdf_show_signature_line'] ?? '1') === '1',
    ];

    $fullName = trim(($patient['name'] ?? '') . ' ' . ($patient['surname'] ?? '')) ?: 'Patient';
    $patient['full_name'] = $fullName;

    // Appointments & Attending Doctors (prepared statement)
    $appConds = ["a.patient_id = ?", "(a.hospital_id = ? OR a.hospital_id IS NULL)"];
    $appParams = [$patient_id, $hospital_id];
    $appTypes = "si";
    if ($appointment_id > 0) {
        $appConds[] = "a.id = ?";
        $appParams[] = $appointment_id;
        $appTypes .= "i";
    }
    if ($from_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
        $appConds[] = "a.date >= ?";
        $appParams[] = $from_date;
        $appTypes .= "s";
    }
    if ($to_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
        $appConds[] = "a.date <= ?";
        $appParams[] = $to_date;
        $appTypes .= "s";
    }

    $appSql = "SELECT a.id, a.date as appointment_date, a.slot, a.type, a.status, a.symptoms, a.doctor_notes, a.bed_number,
                      d.id as doc_id, d.name as doctor_name, dep.name as department_name, d.degree
               FROM appointments a
               LEFT JOIN doctors d ON a.doctor_id = d.id
               LEFT JOIN departments dep ON d.department_id = dep.id
               WHERE " . implode(' AND ', $appConds) . "
               ORDER BY a.date DESC, a.id DESC";
    $appStmt = $conn->prepare($appSql);
    $appointments = [];
    $doctorsList = [];
    if ($appStmt) {
        $appStmt->bind_param($appTypes, ...$appParams);
        $appStmt->execute();
        $appRes = $appStmt->get_result();
        while ($row = $appRes->fetch_assoc()) {
            // Attach diagnoses & prescriptions for comprehensive clinical/discharge PDFs
            $aid = (int)$row['id'];
            $dArr = [];
            if ($dS = $conn->prepare("SELECT description FROM diagnoses WHERE appointment_id = ?")) {
                $dS->bind_param("i", $aid);
                $dS->execute();
                $dr = $dS->get_result();
                while ($d = $dr->fetch_assoc()) $dArr[] = $d['description'];
                $dS->close();
            }
            $row['diagnoses'] = $dArr;

            $mArr = [];
            if ($mS = $conn->prepare("SELECT medicine_name as name, dosage as dose, frequency as freq, duration, instructions as note FROM prescriptions WHERE appointment_id = ?")) {
                $mS->bind_param("i", $aid);
                $mS->execute();
                $mr = $mS->get_result();
                while ($m = $mr->fetch_assoc()) $mArr[] = $m;
                $mS->close();
            }
            $row['medicines'] = $mArr;

            $appointments[] = $row;
            if (!empty($row['doctor_name'])) {
                $doctorsList[$row['doctor_name']] = $row['department_name'] ?: ($row['degree'] ?: 'Consultant');
            }
        }
        $appStmt->close();
    }

    if (empty($doctorsList)) {
        $docStmt = $conn->prepare("SELECT d.name, dep.name as department_name, d.degree FROM doctors d LEFT JOIN departments dep ON d.department_id = dep.id WHERE (d.hospital_id = ? OR d.hospital_id IS NULL) LIMIT 3");
        if ($docStmt) {
            $docStmt->bind_param("i", $hospital_id);
            $docStmt->execute();
            $docRes = $docStmt->get_result();
            while ($dRow = $docRes->fetch_assoc()) {
                if (!empty($dRow['name'])) {
                    $doctorsList[$dRow['name']] = $dRow['department_name'] ?: ($dRow['degree'] ?: 'Consultant');
                }
            }
            $docStmt->close();
        }
    }

    $doctors = [];
    foreach ($doctorsList as $dName => $spec) {
        $doctors[] = ['name' => $dName, 'specialty' => $spec];
    }

    $canIncludeFiles = !$isAuthenticated || !empty($auth['is_admin']) || checkStaffPermission($conn, (int)$auth['staff_id'], 'can_view_files');
    $files = [];
    if ($canIncludeFiles) {
        $fConds = ["f.patient_id = ?"];
        $fParams = [$patient_id];
        $fTypes = "s";
        if ($appointment_id > 0) {
            $fConds[] = "f.appointment_id = ?";
            $fParams[] = $appointment_id;
            $fTypes .= "i";
        }
        if ($from_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
            $fConds[] = "DATE(COALESCE(f.record_date, f.created_at)) >= ?";
            $fParams[] = $from_date;
            $fTypes .= "s";
        }
        if ($to_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
            $fConds[] = "DATE(COALESCE(f.record_date, f.created_at)) <= ?";
            $fParams[] = $to_date;
            $fTypes .= "s";
        }

        $filesSql = "SELECT f.id, f.title, f.category, f.highlight, f.description, f.record_date, f.file_name, f.mime_type, f.uploaded_by_name, f.appointment_id,
                            DATE_FORMAT(COALESCE(f.record_date, f.created_at), '%e-%b-%Y') as formatted_date,
                            d.name as doctor_name, a.date as appointment_date
                     FROM patient_files f
                     LEFT JOIN appointments a ON f.appointment_id = a.id
                     LEFT JOIN doctors d ON a.doctor_id = d.id
                     WHERE " . implode(' AND ', $fConds) . "
                     ORDER BY COALESCE(f.record_date, f.created_at) DESC, f.id DESC";
        $fStmt = $conn->prepare($filesSql);
        if ($fStmt) {
            $fStmt->bind_param($fTypes, ...$fParams);
            $fStmt->execute();
            $filesRes = $fStmt->get_result();
            $tokQS = (!$isAuthenticated && $token !== '') ? ('&token=' . urlencode($token)) : '';
            while ($row = $filesRes->fetch_assoc()) {
                $isPdf = ($row['mime_type'] === 'application/pdf') || (strtolower(pathinfo($row['file_name'] ?? '', PATHINFO_EXTENSION)) === 'pdf');
                $files[] = [
                    'id' => $row['id'],
                    'title' => $row['title'] ?: 'Doctor Letterhead Pad',
                    'category' => $row['category'] ?: 'Other',
                    'highlight' => $row['highlight'] ?: '',
                    'description' => $row['description'] ?: '',
                    'record_date' => $row['formatted_date'] ?: $row['record_date'],
                    'uploaded_by_name' => $row['uploaded_by_name'] ?: 'Hospital Staff',
                    'file_url' => "api/file.php?id=" . $row['id'] . $tokQS,
                    'thumb_url' => "api/file.php?id=" . $row['id'] . "&thumb=1" . $tokQS,
                    'is_pdf' => $isPdf,
                    'appointment_date' => $row['appointment_date'],
                    'doctor_name' => $row['doctor_name']
                ];
            }
            $fStmt->close();
        }
    }

    // Also include bed observations summary (useful for Discharge Summary PDF)
    $bedObs = [];
    if ($obsStmt = $conn->prepare("SELECT bed_number, observed_at, observation_hour, vital_pulse, vital_bp, vital_spo2, vital_temp, vital_resp, notes, recorded_by_name FROM bed_observations WHERE patient_id = ? ORDER BY observed_at DESC LIMIT 20")) {
        $obsStmt->bind_param("s", $patient_id);
        $obsStmt->execute();
        $oRes = $obsStmt->get_result();
        while ($o = $oRes->fetch_assoc()) {
            $bedObs[] = $o;
        }
        $obsStmt->close();
    }

    jsonResponse([
        'status' => 'success',
        'hospital' => $hospital,
        'patient' => $patient,
        'doctors' => $doctors,
        'appointments' => $appointments,
        'files' => $files,
        'bed_observations' => $bedObs,
        'generated_at' => date('j-M-Y h:i A'),
        'generated_by' => $isAuthenticated ? ($_SESSION['staff_name'] ?? ($_SESSION['username'] ?? 'Hospital Administrator')) : 'Verified Patient QR Access'
    ]);
} elseif ($action === 'get_charges') {
    $auth = cp_require_auth();
    $hospital_id = $auth['hospital_id'];
    $stmt = $conn->prepare("SELECT amount FROM consultation_charges WHERE hospital_id = ? AND charge_type = 'report_download' AND is_active = 1 LIMIT 1");
    $charge = 0.00;
    if ($stmt) {
        $stmt->bind_param("i", $hospital_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $charge = $row ? (float)$row['amount'] : 0.00;
        $stmt->close();
    }
    jsonResponse(['status' => 'success', 'charge' => $charge]);
}

jsonResponse(['status' => 'error', 'message' => 'Invalid action']);
