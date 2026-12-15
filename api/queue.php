<?php
require_once __DIR__ . '/_guard.php';

$auth = cp_require_auth();
$hospital_id = $auth['hospital_id'];
$action = $_GET['action'] ?? '';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST') {
    cp_verify_csrf();
}

if ($method === 'GET') {
    if ($action === 'get_tv_board') {
        $today = date('Y-m-d');
        $qSettings = cp_get_settings_group($conn, $hospital_id, 'appointments');
        $showNames = ($qSettings['tv_show_patient_name'] ?? '1') === '1';
        $refreshSec = max(5, (int)($qSettings['tv_refresh_seconds'] ?? 15));

        $resLine = $conn->query("SELECT line_running FROM system_state WHERE id = 1");
        $line_running = (int)($resLine ? ($resLine->fetch_assoc()['line_running'] ?? 1) : 1);

        $stmt = $conn->prepare("
            SELECT a.id, a.token_number, a.status, a.stage, a.type, a.slot,
                   p.name AS patient_name, p.surname AS patient_surname,
                   d.id AS doctor_id, d.name AS doctor_name
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN doctors d ON a.doctor_id = d.id
            WHERE (a.hospital_id = ? OR a.hospital_id IS NULL)
              AND a.date = ?
              AND a.stage BETWEEN 1 AND 4
              AND a.status != 'Cancelled'
            ORDER BY FIELD(a.stage, 4, 3, 2, 1),
                     CASE WHEN a.token_number IS NOT NULL AND a.token_number > 0 THEN a.token_number ELSE 999999 END ASC,
                     a.id ASC
        ");
        $stmt->bind_param("is", $hospital_id, $today);
        $stmt->execute();
        $res = $stmt->get_result();
        $board = [];
        while ($r = $res->fetch_assoc()) {
            $full = trim(($r['patient_name'] ?? '') . ' ' . ($r['patient_surname'] ?? ''));
            $r['display_patient'] = $showNames ? $full : ('Token #' . str_pad((string)($r['token_number'] ?: $r['id']), 2, '0', STR_PAD_LEFT));
            unset($r['patient_name'], $r['patient_surname']);
            $board[] = $r;
        }
        $stmt->close();

        jsonResponse([
            'status' => 'success',
            'line_running' => $line_running,
            'refresh_seconds' => $refreshSec,
            'show_patient_names' => $showNames,
            'server_time' => date('h:i A'),
            'items' => $board,
        ]);
    }
    else if ($action === 'get_queue') {
        // Get line running state
        $res = $conn->query("SELECT line_running FROM system_state WHERE id = 1");
        $line_running = $res->fetch_assoc()['line_running'] ?? 1;
        
        // Date parameter support for Daily Hospital Register
        $selected_date = !empty($_GET['date']) ? trim($_GET['date']) : date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
            $selected_date = date('Y-m-d');
        }
        $is_today = ($selected_date === date('Y-m-d'));

        // Daily Hospital Register strictly for the selected date (Today or chosen date)
        // Ensures clean day register with no leaked records from old dates and fresh tokens per day
        $query = "
            SELECT a.*, 
                   p.name, p.surname, p.father_name, p.blood_group, p.phone, p.gender, p.age, p.demographics, p.emergency_contact_name, p.emergency_contact_phone,
                   d.name as doctor_name,
                   (SELECT department_id FROM doctor_categories dc WHERE dc.doctor_id = a.doctor_id LIMIT 1) as dept_id
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN doctors d ON a.doctor_id = d.id
            WHERE (a.hospital_id = ? OR a.hospital_id IS NULL)
              AND a.date = ?
              AND a.status != 'Cancelled'
            ORDER BY 
              CASE WHEN a.token_number IS NOT NULL AND a.token_number > 0 THEN a.token_number ELSE 999999 END ASC,
              a.id ASC
        ";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $hospital_id, $selected_date);

        $stmt->execute();
        $res = $stmt->get_result();
        
        $patients = [];
        $active_cnt = 0;
        $waiting_cnt = 0;
        $consult_cnt = 0;
        $completed_cnt = 0;
        $prebooked_cnt = 0;

        while ($row = $res->fetch_assoc()) {
            $assignedToken = (!empty($row['token_number']) && (int)$row['token_number'] > 0) ? (int)$row['token_number'] : null;
            $st = (int)($row['stage'] ?? 0);
            $statusStr = $row['status'] ?? '';

            if ($st >= 1 && $st <= 4 && !str_contains($statusStr, 'Discharged')) {
                $active_cnt++;
                if ($st === 4) {
                    $consult_cnt++;
                } else {
                    $waiting_cnt++;
                }
            } else if ($st === 5 || str_contains($statusStr, 'Discharged') || $statusStr === 'Completed') {
                $completed_cnt++;
            } else if ($st === 0 || $statusStr === 'Pre-Booked' || $statusStr === 'Online-Booked') {
                $prebooked_cnt++;
            }

            $patients[] = [
                'token_no' => $assignedToken,
                'token_display' => $assignedToken ? ('TOKEN #' . str_pad($assignedToken, 2, '0', STR_PAD_LEFT)) : 'No Token',
                'id' => $row['patient_id'],
                'appointment_id' => $row['id'],
                'appointment_code' => sprintf("APP-%04d", (int)$row['id']),
                'name' => $row['name'],
                'surname' => $row['surname'],
                'father' => $row['father_name'],
                'blood_group' => $row['blood_group'],
                'phone' => $row['phone'] ?? '',
                'gender' => $row['gender'] ?? '',
                'age' => $row['age'] ?? '',
                'demographics' => $row['demographics'] ?? '',
                'emergency_contact_name' => $row['emergency_contact_name'] ?? '',
                'emergency_contact_phone' => $row['emergency_contact_phone'] ?? '',
                'type' => $row['type'],
                'dept' => $row['dept_id'] ?? 'General',
                'doctor' => $row['doctor_name'] ?? 'Unassigned',
                'doctor_id' => $row['doctor_id'] ?? '',
                'date' => $row['date'],
                'slot' => $row['slot'],
                'symptoms' => $row['symptoms'],
                'status' => $row['status'],
                'stage' => (int)$row['stage'],
                'booking_type' => $row['booking_type'] ?? 'walk-in',
                'booking_ref' => $row['booking_ref'] ?? ''
            ];
        }
        
        jsonResponse([
            'status' => 'success', 
            'lineRunning' => (bool)$line_running, 
            'selected_date' => $selected_date,
            'is_today' => $is_today,
            'date_display' => date('D, d M Y', strtotime($selected_date)),
            'stats' => [
                'total' => count($patients),
                'active' => $active_cnt,
                'waiting' => $waiting_cnt,
                'consultation' => $consult_cnt,
                'completed' => $completed_cnt,
                'prebooked' => $prebooked_cnt
            ],
            'queue' => $patients
        ]);
    }
    else if ($action === 'get_advance_appointments') {
        $hospital_id = !empty($_SESSION['hospital_id']) ? (int)$_SESSION['hospital_id'] : 1;
        $date = $_GET['date'] ?? '';
        
        $query = "
            SELECT a.*, 
                   p.name, p.surname, p.father_name, p.phone, p.blood_group, p.gender, p.age, p.demographics,
                   d.name as doctor_name,
                   (SELECT department_id FROM doctor_categories dc WHERE dc.doctor_id = a.doctor_id LIMIT 1) as dept_id
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN doctors d ON a.doctor_id = d.id
            WHERE (a.hospital_id = ? OR a.hospital_id IS NULL)
              AND a.status NOT IN ('Cancelled', 'Discharged (Normal Medicine)', 'Discharged from Bed')
              AND a.stage != 5
        ";
        if ($date) {
            $query .= " AND a.date = ? ORDER BY a.slot ASC, a.created_at ASC";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("is", $hospital_id, $date);
        } else {
            $query .= " AND (a.date > CURDATE() OR (a.date = CURDATE() AND (a.status = 'Pre-Booked' OR a.stage = 0))) ORDER BY a.date ASC, a.slot ASC";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $hospital_id);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        
        $appointments = [];
        $idx = 1;
        while ($row = $res->fetch_assoc()) {
            $row['token_no'] = $idx++;
            $row['appointment_code'] = sprintf("APP-%04d", (int)$row['id']);
            $appointments[] = $row;
        }
        jsonResponse(['status' => 'success', 'appointments' => $appointments]);
    }
}
else if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'update_status') {
        $appointment_id = (int)($data['appointment_id'] ?? 0);
        $patient_id = $data['patient_id'] ?? '';
        $new_status = $data['status'] ?? '';
        $new_stage = (int)($data['stage'] ?? 1);
        $event_desc = $data['event_desc'] ?? 'Status updated';
        
        if (empty($patient_id) && $appointment_id) {
            $pRes = $conn->query("SELECT patient_id FROM appointments WHERE id = $appointment_id");
            if ($pRow = $pRes->fetch_assoc()) {
                $patient_id = $pRow['patient_id'];
            }
        }

        $stmt = $conn->prepare("UPDATE appointments SET status = ?, stage = ? WHERE id = ?");
        $stmt->bind_param("sii", $new_status, $new_stage, $appointment_id);
        
        if ($stmt->execute()) {
            $time_now = date('h:i A');
            $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $tStmt->bind_param("isss", $appointment_id, $patient_id, $time_now, $event_desc);
            $tStmt->execute();
            
            jsonResponse(['status' => 'success', 'message' => 'Status updated']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Update failed: ' . $conn->error]);
        }
    }
    else if ($action === 'check_in_advance') {
        cp_require_any_permission(['can_assign_tokens', 'can_manage_appointments']);
        $appointment_id = (int)($data['appointment_id'] ?? 0);
        if (!$appointment_id) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment ID required']);
        }

        $pStmt = $conn->prepare("SELECT a.*, d.name as doctor_name FROM appointments a LEFT JOIN doctors d ON a.doctor_id = d.id WHERE a.id = ? AND (a.hospital_id = ? OR a.hospital_id IS NULL) LIMIT 1");
        $pStmt->bind_param("ii", $appointment_id, $hospital_id);
        $pStmt->execute();
        $appt = $pStmt->get_result()->fetch_assoc();
        $pStmt->close();
        if (!$appt) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment not found']);
        }
        $pid = $appt['patient_id'];
        $date = $appt['date'] ?: date('Y-m-d');
        $slot = $appt['slot'];
        $doc_id = $appt['doctor_id'];

        $tokStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM appointments WHERE doctor_id = ? AND date = ? AND status NOT IN ('Cancelled', 'Online-Booked', 'Pre-Booked') AND stage >= 1");
        $tokStmt->bind_param("ss", $doc_id, $date);
        $tokStmt->execute();
        $tokRow = $tokStmt->get_result()->fetch_assoc();
        $tokStmt->close();
        $token_number = (int)($tokRow['cnt'] ?? 0) + 1;
        $token_str = str_pad($token_number, 2, '0', STR_PAD_LEFT);

        $staff_id = (int)($_SESSION['staff_id'] ?? 0);
        $staff_name = $_SESSION['staff_name'] ?? ($_SESSION['username'] ?? 'Admin');

        $stmt = $conn->prepare("UPDATE appointments SET status = 'Checked-In', stage = 1, token_number = ?, token_assigned_at = NOW(), token_assigned_by = ? WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $stmt->bind_param("iiii", $token_number, $staff_id, $appointment_id, $hospital_id);
        if ($stmt->execute()) {
            $stmt->close();
            $time_now = date('h:i A');
            $desc = "Patient arrived at hospital and checked in at desk. Token #{$token_str} assigned by {$staff_name} (Date: $date, Slot: $slot).";
            if ($pid) {
                $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
                $tStmt->bind_param("isss", $appointment_id, $pid, $time_now, $desc);
                $tStmt->execute();
                $tStmt->close();
            }
            jsonResponse([
                'status' => 'success',
                'message' => "Patient checked in! Token #{$token_str} assigned.",
                'token_number' => $token_number,
                'token_str' => $token_str
            ]);
        } else {
            jsonResponse(['status' => 'error', 'message' => $conn->error]);
        }
    }
    else if ($action === 'undo_check_in') {
        cp_require_any_permission(['can_assign_tokens', 'can_manage_appointments']);
        $appointment_id = (int)($data['appointment_id'] ?? 0);
        if (!$appointment_id) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment ID required']);
        }

        $pStmt = $conn->prepare("SELECT patient_id, date, slot FROM appointments WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
        $pStmt->bind_param("ii", $appointment_id, $hospital_id);
        $pStmt->execute();
        $pRow = $pStmt->get_result()->fetch_assoc();
        $pStmt->close();

        $pid = $pRow['patient_id'] ?? '';
        $date = $pRow['date'] ?? '';
        $slot = $pRow['slot'] ?? '';

        $stmt = $conn->prepare("UPDATE appointments SET status = 'Pre-Booked', stage = 0, token_number = NULL, token_assigned_at = NULL, token_assigned_by = NULL WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $stmt->bind_param("ii", $appointment_id, $hospital_id);
        if ($stmt->execute()) {
            $stmt->close();
            $time_now = date('h:i A');
            $desc = "Check-in undone. Reverted to Pre-Booked status (Date: $date, Slot: $slot).";
            if ($pid) {
                $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
                $tStmt->bind_param("isss", $appointment_id, $pid, $time_now, $desc);
                $tStmt->execute();
                $tStmt->close();
            }
            jsonResponse(['status' => 'success', 'message' => 'Appointment reverted back to Pre-Booked status.']);
        } else {
            jsonResponse(['status' => 'error', 'message' => $conn->error]);
        }
    }
    else if ($action === 'toggle_line') {
        cp_require_any_permission(['can_manage_appointments', 'can_assign_tokens']);
        $state = !empty($data['running']) ? 1 : 0;
        $st = $conn->prepare("UPDATE system_state SET line_running = ? WHERE id = 1");
        $st->bind_param("i", $state);
        $st->execute();
        $st->close();
        cp_audit_log($conn, 'queue_line_toggled', 'system_state', '1', "Queue line_running=$state", $hospital_id);
        jsonResponse(['status' => 'success']);
    }
    else if ($action === 'register_walkin') {
        cp_require_any_permission(['can_manage_appointments', 'can_assign_tokens']);
        $name = trim((string)($data['name'] ?? ''));
        $surname = trim((string)($data['surname'] ?? ''));
        $father = trim((string)($data['father'] ?? ''));
        $type = trim((string)($data['type'] ?? 'General Consultation'));
        $doctor_id = trim((string)($data['doctor_id'] ?? ''));
        $symptoms = trim((string)($data['symptoms'] ?? ''));
        $date = date('Y-m-d');

        if ($name === '' || $doctor_id === '') {
            jsonResponse(['status' => 'error', 'message' => 'Patient name and doctor are required.']);
        }

        $res = $conn->query("SELECT COUNT(*) as cnt FROM patients");
        $count = ($res ? (int)$res->fetch_assoc()['cnt'] : 0) + 1;
        $uniqueId = 'CP-' . date('Y') . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

        $pIns = $conn->prepare("INSERT INTO patients (id, name, surname, father_name, phone, demographics, hospital_id) VALUES (?, ?, ?, ?, '+1 555-WALK', 'Walk-In', ?)");
        $pIns->bind_param("ssssi", $uniqueId, $name, $surname, $father, $hospital_id);
        $pIns->execute();
        $pIns->close();

        $status = 'Available at Hospital';
        $stage = 2;

        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, type, date, slot, symptoms, allergies, status, stage, hospital_id) VALUES (?, ?, ?, ?, 'Immediate Walk-In', ?, 'None recorded', ?, ?, ?)");
        $stmt->bind_param("ssssssii", $uniqueId, $doctor_id, $type, $date, $symptoms, $status, $stage, $hospital_id);
        $stmt->execute();
        $app_id = $stmt->insert_id;
        $stmt->close();

        $time_now = date('h:i A');
        $event = "Walk-in registered by staff. Marked Available at Hospital ($uniqueId).";
        $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
        $tStmt->bind_param("isss", $app_id, $uniqueId, $time_now, $event);
        $tStmt->execute();
        $tStmt->close();

        jsonResponse(['status' => 'success', 'message' => 'Walk-In registered successfully', 'patient_id' => $uniqueId, 'appointment_id' => $app_id]);
    }
    else if ($action === 'book_existing') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) { echo json_encode(['status' => 'error', 'message' => 'Invalid input']); exit; }
        
        try {
            $hospital_id = !empty($_SESSION['hospital_id']) ? (int)$_SESSION['hospital_id'] : 1;
            $slotPlaceholder = $input['slot'] ?? '';
            $datePlaceholder = !empty($input['date']) ? $input['date'] : date('Y-m-d');
            $type = $input['type'] ?? 'General Consultation';
            $isEmergency = ($type === 'Emergency Case');
            
            // Determine if this is a pre-booked / advance appointment
            $isPreBooked = false;
            if ($datePlaceholder > date('Y-m-d')) {
                // Any future date is pre-booked
                $isPreBooked = true;
            } else if (!empty($slotPlaceholder) && $slotPlaceholder !== 'Walk-in' && $slotPlaceholder !== 'Immediate Walk-In') {
                // If booked with a specific scheduled slot, it is pre-booked for future time
                $isPreBooked = true;
            }
            
            if ($isEmergency) {
                $stage = 2;
                $status = 'Available at Hospital';
            } else if ($isPreBooked) {
                $stage = 0;
                $status = 'Pre-Booked';
            } else {
                $stage = 1;
                $status = 'Checked-In';
            }
            
            if (empty($slotPlaceholder)) {
                $slotPlaceholder = $isPreBooked ? '09:00 AM' : 'Walk-in';
            }
            
            $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, type, date, slot, symptoms, status, stage, hospital_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssii", $input['patient_id'], $input['doctor_id'], $type, $datePlaceholder, $slotPlaceholder, $input['symptoms'], $status, $stage, $hospital_id);
            $stmt->execute();
            
            $appointment_id = $conn->insert_id;
    
            $stmtTL = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $time_now = date('h:i A');
            $desc = $isPreBooked 
                ? "Pre-booked appointment scheduled for date $datePlaceholder at $slotPlaceholder." 
                : "Patient arrived and was added to the queue.";
            $stmtTL->bind_param("isss", $appointment_id, $input['patient_id'], $time_now, $desc);
            $stmtTL->execute();
    
            echo json_encode(['status' => 'success', 'appointment_id' => $appointment_id, 'is_prebooked' => $isPreBooked]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
    else if ($action === 'book_advance') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) { echo json_encode(['status' => 'error', 'message' => 'Invalid input']); exit; }
        
        try {
            $hospital_id = !empty($_SESSION['hospital_id']) ? (int)$_SESSION['hospital_id'] : 1;
            $patient_id = $input['patient_id'] ?? '';
            $doctor_id = $input['doctor_id'] ?? '';
            $date = $input['date'] ?? date('Y-m-d');
            $slot = $input['slot'] ?? '09:00 AM';
            $type = $input['type'] ?? 'General Consultation';
            $symptoms = $input['symptoms'] ?? 'Pre-booked appointment';
            
            if (!$patient_id || !$doctor_id) {
                echo json_encode(['status' => 'error', 'message' => 'Patient and Doctor are required']);
                exit;
            }
            
            $isEmergency = ($type === 'Emergency Case');
            $stage = $isEmergency ? 2 : 0;
            $status = $isEmergency ? 'Available at Hospital' : 'Pre-Booked';
            
            $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, type, date, slot, symptoms, status, stage, hospital_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssii", $patient_id, $doctor_id, $type, $date, $slot, $symptoms, $status, $stage, $hospital_id);
            $stmt->execute();
            
            $appointment_id = $conn->insert_id;
            
            $stmtTL = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $time_now = date('h:i A');
            $desc = "Advance appointment pre-booked for date $date at $slot ($type).";
            $stmtTL->bind_param("isss", $appointment_id, $patient_id, $time_now, $desc);
            $stmtTL->execute();
            
            echo json_encode(['status' => 'success', 'appointment_id' => $appointment_id, 'is_prebooked' => true, 'message' => 'Advance appointment scheduled successfully.']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
    else if ($action === 'edit_appointment') {
        cp_require_any_permission(['can_manage_appointments', 'can_assign_tokens']);
        $data = cp_json_input();
        $appointment_id = (int)($data['appointment_id'] ?? 0);
        if (!$appointment_id) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment ID is required']);
        }

        $doctor_id = trim((string)($data['doctor_id'] ?? ''));
        $type = trim((string)($data['type'] ?? 'General Consultation'));
        $symptoms = trim((string)($data['symptoms'] ?? ''));
        $date = trim((string)($data['date'] ?? ''));
        $slot = trim((string)($data['slot'] ?? ''));

        $qStmt = $conn->prepare("SELECT * FROM appointments WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
        $qStmt->bind_param("ii", $appointment_id, $hospital_id);
        $qStmt->execute();
        $curr = $qStmt->get_result()->fetch_assoc();
        $qStmt->close();
        if (!$curr) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment not found']);
        }
        $patient_id = $curr['patient_id'];

        if ($date === '') $date = $curr['date'];
        if ($slot === '') $slot = $curr['slot'];
        if ($doctor_id === '') $doctor_id = $curr['doctor_id'];

        $stmt = $conn->prepare("UPDATE appointments SET doctor_id = ?, type = ?, symptoms = ?, date = ?, slot = ? WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $stmt->bind_param("sssssii", $doctor_id, $type, $symptoms, $date, $slot, $appointment_id, $hospital_id);
        if ($stmt->execute()) {
            $stmt->close();
            $time_now = date('h:i A');
            $event_desc = "Appointment updated: Type: $type, Slot: $slot.";
            $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $tStmt->bind_param("isss", $appointment_id, $patient_id, $time_now, $event_desc);
            $tStmt->execute();
            $tStmt->close();

            jsonResponse(['status' => 'success', 'message' => 'Appointment updated successfully.']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Failed to update appointment: ' . $conn->error]);
        }
    }
    else if ($action === 'delete_appointment') {
        cp_require_any_permission(['can_manage_appointments', 'can_assign_tokens']);
        $data = cp_json_input();
        $appointment_id = (int)($data['appointment_id'] ?? 0);
        if (!$appointment_id) {
            jsonResponse(['status' => 'error', 'message' => 'Appointment ID is required']);
        }

        $chk = $conn->prepare("SELECT id FROM appointments WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
        $chk->bind_param("ii", $appointment_id, $hospital_id);
        $chk->execute();
        if (!$chk->get_result()->fetch_assoc()) {
            $chk->close();
            jsonResponse(['status' => 'error', 'message' => 'Appointment not found']);
        }
        $chk->close();

        foreach (['timeline_events', 'diagnoses', 'prescriptions', 'patient_files'] as $tbl) {
            $delSub = $conn->prepare("DELETE FROM `$tbl` WHERE appointment_id = ?");
            if ($delSub) {
                $delSub->bind_param("i", $appointment_id);
                $delSub->execute();
                $delSub->close();
            }
        }

        $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $stmt->bind_param("ii", $appointment_id, $hospital_id);
        if ($stmt->execute()) {
            $stmt->close();
            cp_audit_log($conn, 'appointment_deleted', 'appointments', (string)$appointment_id, "Deleted appointment #$appointment_id", $hospital_id);
            jsonResponse(['status' => 'success', 'message' => 'Appointment deleted successfully.']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Failed to delete appointment: ' . $conn->error]);
        }
    }
}
?>



