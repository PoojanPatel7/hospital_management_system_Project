<?php
/**
 * CarePulse OS — Unified Biometric Face & Selfie Geo-Attendance API
 * Merges api/staff_face.php and api/attendance_selfie.php into a single secured authority.
 */
require_once __DIR__ . '/_guard.php';

header('Content-Type: application/json');

$auth = cp_require_auth();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST') {
    cp_verify_csrf();
}

$hospital_id = $auth['hospital_id'];
$current_staff_id = (int)$auth['staff_id'];
$is_admin = !empty($auth['is_admin']);

$jsonInput = cp_json_input();
$data = !empty($jsonInput) ? $jsonInput : $_POST;
$action = $_GET['action'] ?? $_POST['action'] ?? ($jsonInput['action'] ?? '');

$attSettings = cp_get_settings_group($conn, $hospital_id, 'attendance');
$graceSeconds = max(60, (int)($attSettings['shift_grace_minutes'] ?? 15) * 60);
$halfDaySeconds = max(1800, (int)($attSettings['selfie_halfday_seconds'] ?? 14400));
$matchThreshold = (float)($attSettings['selfie_match_threshold'] ?? 0.50);

// 1. Get all active/inactive hospital staff with face enrollment flag
if ($action === 'get_all_staff') {
    $stmt = $conn->prepare("SELECT id, first_name, last_name, staff_code, role, department, shift, avatar,
                                   (face_descriptor IS NOT NULL AND TRIM(face_descriptor) != '' AND face_descriptor != 'null') AS has_face,
                                   created_at
                            FROM staff
                            WHERE hospital_id = ?
                            ORDER BY status ASC, first_name ASC");
    $stmt->bind_param("i", $hospital_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $list = [];
    while ($row = $res->fetch_assoc()) {
        $row['has_face'] = (bool)$row['has_face'];
        $row['avatar'] = $row['avatar'] ?: '';
        $list[] = $row;
    }
    $stmt->close();
    jsonResponse(['status' => 'success', 'count' => count($list), 'data' => $list]);
}

// 2. Get all enrolled face vectors for live FaceMatcher kiosk
if ($action === 'get_registered_faces') {
    $stmt = $conn->prepare("SELECT id, first_name, last_name, staff_code, role, department, shift, avatar, face_descriptor
                            FROM staff
                            WHERE hospital_id = ?
                              AND face_descriptor IS NOT NULL
                              AND TRIM(face_descriptor) != ''
                              AND face_descriptor != 'null'
                            ORDER BY first_name ASC");
    $stmt->bind_param("i", $hospital_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $registered = [];
    while ($row = $res->fetch_assoc()) {
        $desc = json_decode((string)$row['face_descriptor'], true);
        if (is_array($desc) && count($desc) > 0) {
            $row['descriptor'] = $desc;
            unset($row['face_descriptor']);
            $row['avatar'] = $row['avatar'] ?: '';
            $registered[] = $row;
        }
    }
    $stmt->close();
    jsonResponse(['status' => 'success', 'count' => count($registered), 'threshold' => $matchThreshold, 'data' => $registered]);
}

// 3. Register / Enroll 128-point facial descriptor (Admin OR self)
if ($action === 'register_face') {
    $staff_id = (int)($data['staff_id'] ?? $current_staff_id);
    $descriptor = $data['face_descriptor'] ?? null;
    $snapshot = $data['snapshot_image'] ?? null;

    if (!$staff_id) {
        jsonResponse(['status' => 'error', 'message' => 'Staff ID is required']);
    }
    if (!$is_admin && $current_staff_id !== $staff_id) {
        http_response_code(403);
        jsonResponse(['status' => 'error', 'message' => 'Permission denied: You can only enroll your own face descriptor.']);
    }

    if (is_string($descriptor)) {
        $descriptor = json_decode($descriptor, true);
    }
    if (!is_array($descriptor) || count($descriptor) < 64) {
        jsonResponse(['status' => 'error', 'message' => 'Valid face descriptor array is required (128 facial feature points).']);
    }

    $stmt = $conn->prepare("SELECT id, first_name, last_name, staff_code, avatar FROM staff WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $staff_id, $hospital_id);
    $stmt->execute();
    $staff = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$staff) {
        jsonResponse(['status' => 'error', 'message' => 'Staff member not found in this hospital.']);
    }

    // Prevent duplicate face enrollment across staff
    $dupStmt = $conn->prepare("SELECT id, first_name, last_name, staff_code, role, face_descriptor
                               FROM staff
                               WHERE hospital_id = ? AND id != ?
                                 AND face_descriptor IS NOT NULL
                                 AND TRIM(face_descriptor) != ''
                                 AND face_descriptor != 'null'");
    $dupStmt->bind_param("ii", $hospital_id, $staff_id);
    $dupStmt->execute();
    $existingFaces = $dupStmt->get_result();

    $duplicateStaff = null;
    $minDistance = 999.0;
    while ($row = $existingFaces->fetch_assoc()) {
        $otherDesc = json_decode((string)$row['face_descriptor'], true);
        if (is_array($otherDesc) && count($otherDesc) === count($descriptor)) {
            $sumSq = 0.0;
            $len = count($descriptor);
            for ($i = 0; $i < $len; $i++) {
                $d = (float)$descriptor[$i] - (float)$otherDesc[$i];
                $sumSq += $d * $d;
            }
            $dist = sqrt($sumSq);
            if ($dist < 0.48 && $dist < $minDistance) {
                $minDistance = $dist;
                $duplicateStaff = $row;
            }
        }
    }
    $dupStmt->close();

    $forceOverride = !empty($data['force_override']);
    if ($duplicateStaff && !$forceOverride) {
        $matchScore = round(max(0, min(100, (1.0 - ($minDistance / 0.6)) * 100)));
        jsonResponse([
            'status' => 'error',
            'code' => 'DUPLICATE_FACE',
            'message' => 'Duplicate Face Detected: Already enrolled for ' .
                         $duplicateStaff['first_name'] . ' ' . $duplicateStaff['last_name'] .
                         ' (' . ($duplicateStaff['staff_code'] ?: 'ID #' . $duplicateStaff['id']) . ') with ' .
                         $matchScore . '% similarity.',
            'duplicate_staff' => [
                'id' => $duplicateStaff['id'],
                'name' => $duplicateStaff['first_name'] . ' ' . $duplicateStaff['last_name'],
                'staff_code' => $duplicateStaff['staff_code'],
                'similarity' => $matchScore . '%'
            ]
        ]);
    }

    $avatarPath = null;
    $avatarBlob = null;
    $avatarMime = 'image/jpeg';
    if ($snapshot && preg_match('/^data:image\/(\w+);base64,/', (string)$snapshot, $type)) {
        $imageType = strtolower($type[1]);
        $imageData = base64_decode(substr((string)$snapshot, strpos((string)$snapshot, ',') + 1));
        if ($imageData !== false) {
            $dir = __DIR__ . '/../uploads/staff_avatars';
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $ext = ($imageType === 'png') ? 'png' : 'jpg';
            $avatarMime = ($ext === 'png') ? 'image/png' : 'image/jpeg';
            $filename = 'face_' . $staff_id . '_' . time() . '.' . $ext;
            if (@file_put_contents($dir . '/' . $filename, $imageData)) {
                $avatarPath = 'uploads/staff_avatars/' . $filename;
                $avatarBlob = $imageData;
            }
        }
    }

    $descriptor_json = json_encode($descriptor);
    if ($avatarPath && $avatarBlob !== null) {
        $upStmt = $conn->prepare("UPDATE staff SET face_descriptor = ?, avatar = ?, avatar_data = ?, avatar_mime = ? WHERE id = ? AND hospital_id = ?");
        $null = null;
        $upStmt->bind_param("ssbsii", $descriptor_json, $avatarPath, $null, $avatarMime, $staff_id, $hospital_id);
        $upStmt->send_long_data(2, $avatarBlob);
    } else {
        $upStmt = $conn->prepare("UPDATE staff SET face_descriptor = ? WHERE id = ? AND hospital_id = ?");
        $upStmt->bind_param("sii", $descriptor_json, $staff_id, $hospital_id);
    }

    if ($upStmt->execute()) {
        $upStmt->close();
        cp_audit_log($conn, 'face_enrolled', 'staff', (string)$staff_id, 'Enrolled facial biometric descriptor', $hospital_id);
        jsonResponse([
            'status' => 'success',
            'message' => 'Face registered successfully for ' . $staff['first_name'] . ' ' . $staff['last_name'],
            'data' => [
                'staff_id' => $staff_id,
                'staff_name' => $staff['first_name'] . ' ' . $staff['last_name'],
                'staff_code' => $staff['staff_code'],
                'avatar' => $avatarPath ?: $staff['avatar'],
                'points_count' => count($descriptor)
            ]
        ]);
    }
    jsonResponse(['status' => 'error', 'message' => 'Failed to update database: ' . $conn->error]);
}

// 4. Delete face descriptor
if ($action === 'delete_face' || $action === 'remove_face') {
    $staff_id = (int)($data['staff_id'] ?? $current_staff_id);
    if (!$staff_id) jsonResponse(['status' => 'error', 'message' => 'Staff ID is required']);
    if (!$is_admin && $current_staff_id !== $staff_id) {
        http_response_code(403);
        jsonResponse(['status' => 'error', 'message' => 'Permission denied']);
    }

    $stmt = $conn->prepare("UPDATE staff SET face_descriptor = NULL WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $staff_id, $hospital_id);
    if ($stmt->execute()) {
        $stmt->close();
        cp_audit_log($conn, 'face_deleted', 'staff', (string)$staff_id, 'Removed face descriptor', $hospital_id);
        jsonResponse(['status' => 'success', 'message' => 'Face biometric data deleted successfully']);
    }
    jsonResponse(['status' => 'error', 'message' => 'Database error']);
}

// 5. Kiosk face check-in
if ($action === 'mark_test_attendance' || $action === 'auto_punch_attendance' || $action === 'punch_kiosk_attendance') {
    $staff_id = (int)($data['staff_id'] ?? 0);
    $confidence = (float)($data['confidence'] ?? 0.95);
    if (!$staff_id) jsonResponse(['status' => 'error', 'message' => 'Staff ID required']);

    $stmt = $conn->prepare("SELECT id, first_name, last_name, staff_code, role, department, shift, avatar FROM staff WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $staff_id, $hospital_id);
    $stmt->execute();
    $staff = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$staff) jsonResponse(['status' => 'error', 'message' => 'Staff not found']);

    $today = date('Y-m-d');
    $now = date('H:i:s');

    $checkStmt = $conn->prepare("SELECT id, status, check_in_time, check_out_time FROM staff_attendance WHERE hospital_id = ? AND staff_id = ? AND date = ?");
    $checkStmt->bind_param("iis", $hospital_id, $staff_id, $today);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    $wasAbsent = ($existing && in_array($existing['status'], ['Absent', 'On Leave'], true));
    $previousStatus = $existing ? $existing['status'] : null;

    if ($existing && !empty($existing['check_in_time']) && !$wasAbsent) {
        jsonResponse([
            'status' => 'already_marked',
            'message' => 'Attendance was already marked today at ' . date('h:i A', strtotime($existing['check_in_time'])),
            'data' => [
                'staff_id' => $staff['id'],
                'staff_name' => $staff['first_name'] . ' ' . $staff['last_name'],
                'staff_code' => $staff['staff_code'],
                'role' => $staff['role'],
                'department' => $staff['department'],
                'avatar' => $staff['avatar'],
                'status' => $existing['status'],
                'check_in_time' => $existing['check_in_time'],
                'check_in_time_formatted' => date('h:i A', strtotime($existing['check_in_time'])),
                'check_out_time' => $existing['check_out_time']
            ]
        ]);
    }

    $face_verified = 1;
    $loc_verified = 1;
    $methodStr = 'face_scan_kiosk';
    $timeFormatted = date('h:i:s A', strtotime($now));

    if ($wasAbsent) {
        $status = 'Present';
        $working_hours = 8.0;
        $notes = "Status updated from $previousStatus to Present via Face AI Terminal at $timeFormatted (Live Face Match: " . round($confidence * 100, 1) . "%).";
    } else {
        $shift_start = '09:00:00';
        if (!empty($staff['shift']) && preg_match('/\((\d{2}:\d{2})/', (string)$staff['shift'], $m)) {
            $shift_start = $m[1] . ':00';
        }
        $start_ts = strtotime("$today $shift_start");
        $now_ts = strtotime("$today $now");
        $status = 'Present';
        if ($now_ts > $start_ts + $graceSeconds) $status = 'Late';
        if ($now_ts > $start_ts + $halfDaySeconds) $status = 'Half Day';
        $working_hours = ($status === 'Present') ? 8.0 : (($status === 'Late') ? 7.5 : 4.0);
        $notes = 'Live Face Biometric Verified (' . round($confidence * 100, 1) . '% match)';
    }

    if ($existing) {
        $upStmt = $conn->prepare("UPDATE staff_attendance SET status = ?, check_in_time = ?, working_hours = ?, selfie_verified = ?, location_verified = ?, check_in_method = ?, face_confidence = ?, marked_by = 'Face Attendance Terminal', notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $upStmt->bind_param("ssdiisdsi", $status, $now, $working_hours, $face_verified, $loc_verified, $methodStr, $confidence, $notes, $existing['id']);
        $ok = $upStmt->execute();
        $upStmt->close();
    } else {
        $insStmt = $conn->prepare("INSERT INTO staff_attendance (hospital_id, staff_id, date, status, check_in_time, working_hours, selfie_verified, location_verified, check_in_method, face_confidence, marked_by, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Face Attendance Terminal', ?)");
        $insStmt->bind_param("iisssdiisds", $hospital_id, $staff_id, $today, $status, $now, $working_hours, $face_verified, $loc_verified, $methodStr, $confidence, $notes);
        $ok = $insStmt->execute();
        $insStmt->close();
    }

    if ($ok) {
        $msg = $wasAbsent
            ? "Attendance updated: {$staff['first_name']} {$staff['last_name']} marked Present at " . date('h:i A', strtotime($now))
            : "Attendance successfully recorded for {$staff['first_name']} {$staff['last_name']} ($status)";

        jsonResponse([
            'status' => 'success',
            'was_absent' => $wasAbsent,
            'previous_status' => $previousStatus,
            'message' => $msg,
            'data' => [
                'staff_id' => $staff['id'],
                'staff_name' => $staff['first_name'] . ' ' . $staff['last_name'],
                'staff_code' => $staff['staff_code'],
                'role' => $staff['role'],
                'department' => $staff['department'],
                'avatar' => $staff['avatar'],
                'status' => $status,
                'was_absent' => $wasAbsent,
                'previous_status' => $previousStatus,
                'check_in_time' => $now,
                'check_in_time_formatted' => date('h:i A', strtotime($now)),
                'notes' => $notes
            ]
        ]);
    }
    jsonResponse(['status' => 'error', 'message' => 'Failed to save attendance']);
}

if ($action === 'reset_test_attendance') {
    cp_require_admin();
    $staff_id = (int)($data['staff_id'] ?? 0);
    $today = date('Y-m-d');
    if ($staff_id > 0) {
        $del = $conn->prepare("DELETE FROM staff_attendance WHERE hospital_id = ? AND staff_id = ? AND date = ?");
        $del->bind_param("iis", $hospital_id, $staff_id, $today);
        $del->execute();
        $del->close();
    } else {
        $del = $conn->prepare("DELETE FROM staff_attendance WHERE hospital_id = ? AND date = ? AND (marked_by = 'Face Attendance Terminal' OR check_in_method = 'face_scan_kiosk')");
        $del->bind_param("is", $hospital_id, $today);
        $del->execute();
        $del->close();
    }
    jsonResponse(['status' => 'success', 'message' => 'Attendance reset for today.']);
}

if ($action === 'get_today_face_punches') {
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT a.id, a.check_in_time, a.status, a.face_confidence, a.marked_by, a.notes,
                                   s.id AS staff_id, s.first_name, s.last_name, s.staff_code, s.role, s.department, s.avatar
                            FROM staff_attendance a
                            JOIN staff s ON a.staff_id = s.id
                            WHERE a.hospital_id = ? AND a.date = ? AND a.check_in_time IS NOT NULL AND a.status != 'Absent'
                            ORDER BY a.check_in_time DESC LIMIT 25");
    $stmt->bind_param("is", $hospital_id, $today);
    $stmt->execute();
    $res = $stmt->get_result();
    $punches = [];
    while ($row = $res->fetch_assoc()) {
        $row['avatar'] = $row['avatar'] ?: '';
        $row['time_formatted'] = date('h:i A', strtotime($row['check_in_time']));
        $punches[] = $row;
    }
    $stmt->close();
    jsonResponse(['status' => 'success', 'count' => count($punches), 'data' => $punches]);
}

// 6. Geofence & Selfie Geo-Attendance Actions
if ($action === 'get_geofence') {
    $zones = [];
    $stmt = $conn->prepare("SELECT id, name, latitude, longitude, radius_meters FROM hospital_geofence WHERE hospital_id = ? ORDER BY id ASC");
    $stmt->bind_param("i", $hospital_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $zones[] = $r;
    $stmt->close();

    if (!empty($zones)) {
        $primary = $zones[0];
        $primary['match_threshold'] = $matchThreshold;
        $primary['zones'] = $zones;
        jsonResponse(['status' => 'success', 'data' => $primary]);
    }
    jsonResponse([
        'status' => 'success',
        'data' => [
            'latitude' => (float)($attSettings['default_geofence_lat'] ?? 23.0225),
            'longitude' => (float)($attSettings['default_geofence_lng'] ?? 72.5714),
            'radius_meters' => (int)($attSettings['default_geofence_radius'] ?? 200),
            'match_threshold' => $matchThreshold,
            'zones' => []
        ]
    ]);
}

if ($action === 'get_status') {
    if (!$current_staff_id) jsonResponse(['status' => 'error', 'message' => 'Not logged in as staff']);
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT status, check_in_time, check_out_time, selfie_verified, location_verified FROM staff_attendance WHERE hospital_id = ? AND staff_id = ? AND date = ?");
    $stmt->bind_param("iis", $hospital_id, $current_staff_id, $today);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    jsonResponse(['status' => 'success', 'data' => $row ?: null]);
}

if ($action === 'get_face_descriptor') {
    $targetId = $is_admin && !empty($_GET['staff_id']) ? (int)$_GET['staff_id'] : $current_staff_id;
    if (!$targetId) jsonResponse(['status' => 'error', 'message' => 'Not logged in as staff']);
    $stmt = $conn->prepare("SELECT face_descriptor FROM staff WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $targetId, $hospital_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        jsonResponse(['status' => 'success', 'threshold' => $matchThreshold, 'data' => json_decode((string)$row['face_descriptor'], true)]);
    }
    jsonResponse(['status' => 'error', 'message' => 'Staff not found']);
}

if ($action === 'mark' || $action === 'mark_selfie') {
    if (!$current_staff_id) jsonResponse(['status' => 'error', 'message' => 'Not logged in as staff']);
    $face_verified = !empty($data['face_verified']) ? 1 : 0;
    $location_verified = !empty($data['location_verified']) ? 1 : 0;
    $face_confidence = $data['face_confidence'] ?? null;
    $latitude = $data['latitude'] ?? null;
    $longitude = $data['longitude'] ?? null;

    if (!$face_verified || !$location_verified) {
        jsonResponse(['status' => 'error', 'message' => 'Verification failed. Both live face and GPS verification required.']);
    }

    $stmt = $conn->prepare("SELECT shift FROM staff WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $current_staff_id, $hospital_id);
    $stmt->execute();
    $staff = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $shift_start = '09:00:00';
    if ($staff && preg_match('/\((\d{2}:\d{2})/', (string)$staff['shift'], $m)) {
        $shift_start = $m[1] . ':00';
    }
    $now = date('H:i:s');
    $today = date('Y-m-d');
    $start_ts = strtotime("$today $shift_start");
    $now_ts = strtotime("$today $now");

    $status = 'Present';
    if ($now_ts > $start_ts + $graceSeconds) $status = 'Late';
    if ($now_ts > $start_ts + $halfDaySeconds) $status = 'Half Day';

    $chk = $conn->prepare("SELECT id FROM staff_attendance WHERE hospital_id = ? AND staff_id = ? AND date = ?");
    $chk->bind_param("iis", $hospital_id, $current_staff_id, $today);
    $chk->execute();
    $existing = $chk->get_result()->fetch_assoc();
    $chk->close();
    if ($existing) {
        jsonResponse(['status' => 'error', 'message' => 'Attendance already marked for today.']);
    }

    $ins = $conn->prepare("INSERT INTO staff_attendance (hospital_id, staff_id, date, status, check_in_time, selfie_verified, location_verified, check_in_lat, check_in_lng, check_in_method, face_confidence, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'selfie', ?, 'Self')");
    $ins->bind_param("iisssiiddsd", $hospital_id, $current_staff_id, $today, $status, $now, $face_verified, $location_verified, $latitude, $longitude, $face_confidence);
    $ins->execute();
    $ins->close();

    jsonResponse(['status' => 'success', 'message' => 'Attendance marked successfully', 'data' => ['status' => $status, 'check_in_time' => $now]]);
}

if ($action === 'checkout') {
    if (!$current_staff_id) jsonResponse(['status' => 'error', 'message' => 'Not logged in as staff']);
    $today = date('Y-m-d');
    $now = date('H:i:s');
    $stmt = $conn->prepare("UPDATE staff_attendance SET check_out_time = ? WHERE hospital_id = ? AND staff_id = ? AND date = ?");
    $stmt->bind_param("siis", $now, $hospital_id, $current_staff_id, $today);
    $stmt->execute();
    $stmt->close();
    jsonResponse(['status' => 'success', 'message' => 'Checked out successfully']);
}

jsonResponse(['status' => 'error', 'message' => 'Invalid biometric attendance action.']);
