<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/permission_check.php';

header('Content-Type: application/json');

$auth = cp_require_auth();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST') {
    cp_verify_csrf();
}

$hospitalId = $auth['hospital_id'];
$staffId = (int)$auth['staff_id'];
$isAdmin = !empty($auth['is_admin']);
$userType = $staffId > 0 ? 'staff' : 'admin';
$userId = $staffId > 0 ? $staffId : $hospitalId;

$input = cp_json_input();
$action = $_GET['action'] ?? ($_POST['action'] ?? ($input['action'] ?? 'get_profile'));

$validPermissions = [
    'can_upload', 'can_view_files', 'can_edit_files', 'can_delete_files',
    'can_view_patients', 'can_edit_patients', 'can_manage_appointments',
    'can_assign_tokens', 'can_generate_qr', 'can_download_pdf', 'can_consult_online'
];

$defaultPrefs = [
    'layout_mode'          => 'sidebar',
    'sidebar_collapsed'    => '0',
    'privacy_mode'         => '0',
    'default_landing_page' => 'dashboard.php',
    'density'              => 'comfortable',
    'sound_alerts'         => '1',
    'admin_avatar_path'    => '',
];

function cp_load_user_prefs(mysqli $conn, int $hospitalId, string $userType, int $userId, array $defaults): array {
    $prefs = $defaults;
    $stmt = $conn->prepare("SELECT pref_key, pref_value FROM user_preferences WHERE hospital_id = ? AND user_type = ? AND user_id = ?");
    if ($stmt) {
        $stmt->bind_param("isi", $hospitalId, $userType, $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $prefs[$r['pref_key']] = (string)($r['pref_value'] ?? '');
        }
        $stmt->close();
    }
    return $prefs;
}

if ($action === 'get_profile') {
    $prefs = cp_load_user_prefs($conn, $hospitalId, $userType, $userId, $defaultPrefs);

    if ($staffId > 0) {
        $stmt = $conn->prepare("SELECT id, hospital_id, staff_code, first_name, last_name, email, phone, role, department, gender, date_of_birth, joining_date, shift, status, qualification, blood_group, emergency_contact, address, username, avatar, (avatar_data IS NOT NULL AND LENGTH(avatar_data) > 0) AS has_avatar_blob, (face_descriptor IS NOT NULL AND TRIM(face_descriptor) != '' AND face_descriptor != 'null') AS has_face, account_status, session_version, created_at FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
        $stmt->bind_param("ii", $staffId, $hospitalId);
        $stmt->execute();
        $staff = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$staff) {
            http_response_code(404);
            jsonResponse(['status' => 'error', 'message' => 'Staff profile not found.']);
        }

        $perms = [];
        foreach ($validPermissions as $k) {
            $perms[$k] = ($isAdmin || checkStaffPermission($conn, $staffId, $k)) ? 1 : 0;
        }

        // 30-day attendance log + stats
        $since = date('Y-m-d', strtotime('-29 days'));
        $attStmt = $conn->prepare("SELECT date, status, check_in_time, check_out_time, working_hours, selfie_verified, location_verified, check_in_method, face_confidence, notes FROM staff_attendance WHERE staff_id = ? AND hospital_id = ? AND date >= ? ORDER BY date DESC");
        $attLog = [];
        $summary = ['present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0, 'leave' => 0, 'total_hours' => 0.0];
        if ($attStmt) {
            $attStmt->bind_param("iis", $staffId, $hospitalId, $since);
            $attStmt->execute();
            $attRes = $attStmt->get_result();
            while ($a = $attRes->fetch_assoc()) {
                $attLog[] = $a;
                $st = $a['status'];
                if ($st === 'Present') $summary['present']++;
                elseif ($st === 'Late') $summary['late']++;
                elseif ($st === 'Half Day') $summary['half_day']++;
                elseif ($st === 'Absent') $summary['absent']++;
                elseif ($st === 'On Leave') $summary['leave']++;
                $summary['total_hours'] += (float)($a['working_hours'] ?? 0);
            }
            $attStmt->close();
        }
        $summary['total_hours'] = round($summary['total_hours'], 2);

        $avatarUrl = '';
        if (!empty($staff['has_avatar_blob'])) {
            $avatarUrl = 'api/file.php?staff_id=' . $staffId . '&v=' . (int)$staff['session_version'];
        } elseif (!empty($staff['avatar']) && strpos($staff['avatar'], 'uploads/') !== false) {
            $avatarUrl = $staff['avatar'];
        }

        jsonResponse([
            'status' => 'success',
            'account_type' => 'staff',
            'is_admin' => $isAdmin,
            'profile' => [
                'id' => (int)$staff['id'],
                'staff_code' => $staff['staff_code'],
                'first_name' => $staff['first_name'],
                'last_name' => $staff['last_name'],
                'full_name' => trim($staff['first_name'] . ' ' . $staff['last_name']),
                'username' => $staff['username'],
                'email' => $staff['email'] ?? '',
                'phone' => $staff['phone'] ?? '',
                'role' => $staff['role'],
                'department' => $staff['department'],
                'gender' => $staff['gender'] ?? '',
                'date_of_birth' => $staff['date_of_birth'] ?? '',
                'joining_date' => $staff['joining_date'] ?? '',
                'shift' => $staff['shift'] ?? '',
                'qualification' => $staff['qualification'] ?? '',
                'blood_group' => $staff['blood_group'] ?? '',
                'emergency_contact' => $staff['emergency_contact'] ?? '',
                'address' => $staff['address'] ?? '',
                'account_status' => $staff['account_status'] ?? 'Active',
                'session_version' => (int)$staff['session_version'],
                'has_face' => (bool)$staff['has_face'],
                'avatar_url' => $avatarUrl,
            ],
            'permissions' => $perms,
            'attendance_summary' => $summary,
            'attendance_log' => $attLog,
            'preferences' => $prefs,
        ]);
    } else {
        $stmt = $conn->prepare("SELECT id, name, username, city, address, email, phone, opd_hours, emergency_hours, session_version, created_at FROM hospitals WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $hospitalId);
        $stmt->execute();
        $hosp = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$hosp) {
            http_response_code(404);
            jsonResponse(['status' => 'error', 'message' => 'Hospital account not found.']);
        }

        $perms = array_fill_keys($validPermissions, 1);

        // Recent security logins for owner insight
        $recentLogins = [];
        $lStmt = $conn->prepare("SELECT event_type, details, ip_address, created_at FROM security_audit_log WHERE hospital_id = ? AND actor_type = 'admin' ORDER BY id DESC LIMIT 10");
        if ($lStmt) {
            $lStmt->bind_param("i", $hospitalId);
            $lStmt->execute();
            $lr = $lStmt->get_result();
            while ($r = $lr->fetch_assoc()) $recentLogins[] = $r;
            $lStmt->close();
        }

        jsonResponse([
            'status' => 'success',
            'account_type' => 'admin',
            'is_admin' => true,
            'profile' => [
                'id' => (int)$hosp['id'],
                'hospital_name' => $hosp['name'],
                'full_name' => $hosp['username'],
                'username' => $hosp['username'],
                'email' => $hosp['email'] ?? '',
                'phone' => $hosp['phone'] ?? '',
                'city' => $hosp['city'] ?? '',
                'address' => $hosp['address'] ?? '',
                'role' => 'Hospital Owner & Super Administrator',
                'department' => 'Hospital Administration',
                'shift' => 'Full Access (24x7)',
                'account_status' => 'Active',
                'session_version' => (int)($hosp['session_version'] ?? 1),
                'has_face' => false,
                'avatar_url' => $prefs['admin_avatar_path'] ?? '',
                'created_at' => $hosp['created_at'] ?? '',
            ],
            'permissions' => $perms,
            'attendance_summary' => null,
            'attendance_log' => [],
            'recent_security_events' => $recentLogins,
            'preferences' => $prefs,
        ]);
    }
}

if ($method !== 'POST') {
    http_response_code(405);
    jsonResponse(['status' => 'error', 'message' => 'POST required for profile updates.']);
}

if ($action === 'update_identity') {
    if ($staffId > 0) {
        $first = trim((string)($input['first_name'] ?? ''));
        $last = trim((string)($input['last_name'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $blood = trim((string)($input['blood_group'] ?? ''));
        $emerg = trim((string)($input['emergency_contact'] ?? ''));
        $addr = trim((string)($input['address'] ?? ''));

        if ($first === '') {
            jsonResponse(['status' => 'error', 'message' => 'First name is required.']);
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['status' => 'error', 'message' => 'Please enter a valid email address.']);
        }

        $stmt = $conn->prepare("UPDATE staff SET first_name = ?, last_name = ?, phone = ?, email = ?, blood_group = ?, emergency_contact = ?, address = ? WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("sssssssii", $first, $last, $phone, $email, $blood, $emerg, $addr, $staffId, $hospitalId);
        if ($stmt->execute()) {
            $stmt->close();
            $_SESSION['staff_name'] = trim($first . ' ' . $last);
            $_SESSION['user_full_name'] = $_SESSION['staff_name'];
            cp_audit_log($conn, 'profile_updated', 'staff', (string)$staffId, 'Updated own staff identity details', $hospitalId);
            jsonResponse(['status' => 'success', 'message' => 'Profile details updated.', 'full_name' => $_SESSION['staff_name']]);
        }
        jsonResponse(['status' => 'error', 'message' => 'Failed to update profile.']);
    } else {
        $username = trim((string)($input['username'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));
        $city = trim((string)($input['city'] ?? ''));

        if ($username === '' || strlen($username) < 3) {
            jsonResponse(['status' => 'error', 'message' => 'Username must be at least 3 characters.']);
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['status' => 'error', 'message' => 'Please enter a valid email address.']);
        }

        $chk = $conn->prepare("SELECT id FROM hospitals WHERE LOWER(username) = LOWER(?) AND id != ? LIMIT 1");
        $chk->bind_param("si", $username, $hospitalId);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            $chk->close();
            jsonResponse(['status' => 'error', 'message' => "Username '$username' is already in use."]);
        }
        $chk->close();

        $stmt = $conn->prepare("UPDATE hospitals SET username = ?, email = ?, phone = ?, city = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $username, $email, $phone, $city, $hospitalId);
        if ($stmt->execute()) {
            $stmt->close();
            $_SESSION['username'] = $username;
            $_SESSION['user_full_name'] = $username;
            cp_audit_log($conn, 'profile_updated', 'hospital', (string)$hospitalId, "Updated admin username/contact ($username)", $hospitalId);
            jsonResponse(['status' => 'success', 'message' => 'Administrator profile updated.', 'full_name' => $username]);
        }
        jsonResponse(['status' => 'error', 'message' => 'Failed to update profile.']);
    }
}

if ($action === 'upload_avatar') {
    $imgBin = null;
    $mime = 'image/jpeg';
    $ext = 'jpg';

    if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['avatar']['size'] > 4 * 1024 * 1024) {
            jsonResponse(['status' => 'error', 'message' => 'Avatar file must be under 4 MB.']);
        }
        $imgBin = @file_get_contents($_FILES['avatar']['tmp_name']);
        $mime = @mime_content_type($_FILES['avatar']['tmp_name']) ?: ($_FILES['avatar']['type'] ?? 'image/jpeg');
    } elseif (!empty($input['avatar_base64']) || !empty($_POST['avatar_base64'])) {
        $b64 = (string)($input['avatar_base64'] ?? $_POST['avatar_base64']);
        if (preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,/', $b64, $m)) {
            $mime = strtolower($m[1]);
            $b64 = substr($b64, strpos($b64, ',') + 1);
        }
        $imgBin = base64_decode($b64);
    }

    if (!$imgBin || !in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)) {
        jsonResponse(['status' => 'error', 'message' => 'Please upload a valid JPG, PNG, or WebP image.']);
    }
    if ($mime === 'image/png') $ext = 'png';
    elseif ($mime === 'image/webp') $ext = 'webp';

    $dir = __DIR__ . '/../uploads/staff_avatars';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);

    if ($staffId > 0) {
        $relPath = "uploads/staff_avatars/staff_{$staffId}.{$ext}";
        @file_put_contents(__DIR__ . '/../' . $relPath, $imgBin);

        $stmt = $conn->prepare("UPDATE staff SET avatar = ?, avatar_data = ?, avatar_mime = ? WHERE id = ? AND hospital_id = ?");
        $null = null;
        $stmt->bind_param("sbsii", $relPath, $null, $mime, $staffId, $hospitalId);
        $stmt->send_long_data(1, $imgBin);
        $stmt->execute();
        $stmt->close();

        $avatarUrl = 'api/file.php?staff_id=' . $staffId . '&t=' . time();
        cp_audit_log($conn, 'avatar_updated', 'staff', (string)$staffId, 'Updated staff profile avatar', $hospitalId);
        jsonResponse(['status' => 'success', 'message' => 'Profile photo updated.', 'avatar_url' => $avatarUrl]);
    } else {
        $relPath = "uploads/staff_avatars/admin_{$hospitalId}_" . time() . ".{$ext}";
        @file_put_contents(__DIR__ . '/../' . $relPath, $imgBin);

        // Save in user_preferences
        $stmt = $conn->prepare("INSERT INTO user_preferences (hospital_id, user_type, user_id, pref_key, pref_value) VALUES (?, 'admin', ?, 'admin_avatar_path', ?) ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)");
        $stmt->bind_param("iis", $hospitalId, $hospitalId, $relPath);
        $stmt->execute();
        $stmt->close();

        cp_audit_log($conn, 'avatar_updated', 'hospital', (string)$hospitalId, 'Updated owner avatar', $hospitalId);
        jsonResponse(['status' => 'success', 'message' => 'Profile photo updated.', 'avatar_url' => $relPath]);
    }
}

if ($action === 'remove_avatar') {
    if ($staffId > 0) {
        $stmt = $conn->prepare("UPDATE staff SET avatar = NULL, avatar_data = NULL, avatar_mime = NULL WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("ii", $staffId, $hospitalId);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("DELETE FROM user_preferences WHERE hospital_id = ? AND user_type = 'admin' AND user_id = ? AND pref_key = 'admin_avatar_path'");
        $stmt->bind_param("ii", $hospitalId, $hospitalId);
        $stmt->execute();
        $stmt->close();
    }
    jsonResponse(['status' => 'success', 'message' => 'Profile photo removed.']);
}

if ($action === 'change_password') {
    $currentPw = (string)($input['current_password'] ?? '');
    $newPw = (string)($input['new_password'] ?? '');
    $confirmPw = (string)($input['confirm_password'] ?? '');

    if ($currentPw === '' || $newPw === '') {
        jsonResponse(['status' => 'error', 'message' => 'Current password and new password are required.']);
    }
    if (strlen($newPw) < 8) {
        jsonResponse(['status' => 'error', 'message' => 'New password must be at least 8 characters long.']);
    }
    if ($newPw !== $confirmPw) {
        jsonResponse(['status' => 'error', 'message' => 'New password and confirmation do not match.']);
    }

    if ($staffId > 0) {
        $sStmt = $conn->prepare("SELECT password, session_version FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
        $sStmt->bind_param("ii", $staffId, $hospitalId);
        $sStmt->execute();
        $row = $sStmt->get_result()->fetch_assoc();
        $sStmt->close();

        if (!$row || (!password_verify($currentPw, (string)$row['password']) && !hash_equals((string)$row['password'], $currentPw))) {
            cp_audit_log($conn, 'password_change_failed', 'staff', (string)$staffId, 'Incorrect current password', $hospitalId);
            jsonResponse(['status' => 'error', 'message' => 'Current password is incorrect.']);
        }

        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        $newVer = (int)($row['session_version'] ?? 1) + 1;
        $uStmt = $conn->prepare("UPDATE staff SET password = ?, plain_password = NULL, session_version = ? WHERE id = ? AND hospital_id = ?");
        $uStmt->bind_param("siii", $newHash, $newVer, $staffId, $hospitalId);
        $uStmt->execute();
        $uStmt->close();

        $_SESSION['session_version'] = $newVer;
        cp_audit_log($conn, 'password_changed', 'staff', (string)$staffId, 'Changed own password & cleared plaintext secret', $hospitalId);
        jsonResponse(['status' => 'success', 'message' => 'Password updated securely. All other sessions have been signed out.']);
    } else {
        $hStmt = $conn->prepare("SELECT password, session_version FROM hospitals WHERE id = ? LIMIT 1");
        $hStmt->bind_param("i", $hospitalId);
        $hStmt->execute();
        $row = $hStmt->get_result()->fetch_assoc();
        $hStmt->close();

        if (!$row || (!password_verify($currentPw, (string)$row['password']) && !hash_equals((string)$row['password'], $currentPw))) {
            cp_audit_log($conn, 'password_change_failed', 'hospital', (string)$hospitalId, 'Incorrect current admin password', $hospitalId);
            jsonResponse(['status' => 'error', 'message' => 'Current password is incorrect.']);
        }

        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        $newVer = (int)($row['session_version'] ?? 1) + 1;
        $uStmt = $conn->prepare("UPDATE hospitals SET password = ?, session_version = ? WHERE id = ?");
        $uStmt->bind_param("sii", $newHash, $newVer, $hospitalId);
        $uStmt->execute();
        $uStmt->close();

        $_SESSION['session_version'] = $newVer;
        cp_audit_log($conn, 'password_changed', 'hospital', (string)$hospitalId, 'Changed hospital owner password', $hospitalId);
        jsonResponse(['status' => 'success', 'message' => 'Password updated securely. All other sessions have been signed out.']);
    }
}

if ($action === 'logout_all_sessions') {
    if ($staffId > 0) {
        $conn->query("UPDATE staff SET session_version = session_version + 1 WHERE id = " . (int)$staffId . " AND hospital_id = " . (int)$hospitalId);
        $r = $conn->query("SELECT session_version FROM staff WHERE id = " . (int)$staffId)->fetch_assoc();
        $_SESSION['session_version'] = (int)($r['session_version'] ?? 2);
        cp_audit_log($conn, 'sessions_invalidated', 'staff', (string)$staffId, 'Staff revoked all other active sessions', $hospitalId);
    } else {
        $conn->query("UPDATE hospitals SET session_version = session_version + 1 WHERE id = " . (int)$hospitalId);
        $r = $conn->query("SELECT session_version FROM hospitals WHERE id = " . (int)$hospitalId)->fetch_assoc();
        $_SESSION['session_version'] = (int)($r['session_version'] ?? 2);
        cp_audit_log($conn, 'sessions_invalidated', 'hospital', (string)$hospitalId, 'Owner revoked all other active admin sessions', $hospitalId);
    }
    jsonResponse(['status' => 'success', 'message' => 'All other sessions on mobile/desktop browsers have been signed out.']);
}

if ($action === 'save_preferences') {
    $allowedKeys = [
        'layout_mode'          => ['sidebar', 'header'],
        'sidebar_collapsed'    => ['0', '1'],
        'privacy_mode'         => ['0', '1'],
        'default_landing_page' => ['dashboard.php', 'appointments.php', 'queue.php', 'patients.php', 'beds.php', 'profile.php'],
        'density'              => ['comfortable', 'compact'],
        'sound_alerts'         => ['0', '1'],
    ];

    $prefsPayload = isset($input['preferences']) && is_array($input['preferences']) ? $input['preferences'] : $input;
    $stmt = $conn->prepare("INSERT INTO user_preferences (hospital_id, user_type, user_id, pref_key, pref_value) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)");

    $saved = [];
    foreach ($allowedKeys as $key => $validVals) {
        if (array_key_exists($key, $prefsPayload)) {
            $val = (string)$prefsPayload[$key];
            if (!in_array($val, $validVals, true)) {
                $val = $validVals[0];
            }
            $stmt->bind_param("isiss", $hospitalId, $userType, $userId, $key, $val);
            $stmt->execute();
            $saved[$key] = $val;
        }
    }
    $stmt->close();

    jsonResponse([
        'status' => 'success',
        'message' => 'Personal interface preferences saved.',
        'preferences' => cp_load_user_prefs($conn, $hospitalId, $userType, $userId, $defaultPrefs)
    ]);
}

if ($action === 'clear_own_face') {
    if ($staffId <= 0) {
        jsonResponse(['status' => 'error', 'message' => 'Only staff employee profiles store face biometric templates.']);
    }
    $stmt = $conn->prepare("UPDATE staff SET face_descriptor = NULL WHERE id = ? AND hospital_id = ?");
    $stmt->bind_param("ii", $staffId, $hospitalId);
    $stmt->execute();
    $stmt->close();
    cp_audit_log($conn, 'face_descriptor_cleared', 'staff', (string)$staffId, 'User cleared own face descriptor', $hospitalId);
    jsonResponse(['status' => 'success', 'message' => 'Face biometric template removed. You can re-enroll anytime.']);
}

jsonResponse(['status' => 'error', 'message' => 'Invalid profile action.']);
