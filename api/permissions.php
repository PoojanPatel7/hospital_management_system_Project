<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/permission_check.php';

header('Content-Type: application/json');

$auth = cp_require_admin();
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    cp_verify_csrf();
}

$hospitalId = (int)$auth['hospital_id'];
$adminId = !empty($auth['staff_id']) ? (int)$auth['staff_id'] : $hospitalId;
$hidePlaintext = cp_get_setting($conn, $hospitalId, 'hide_plaintext_passwords', '1') !== '0';
$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$input = cp_json_input();

$validPermissions = [
    'can_upload', 'can_view_files', 'can_edit_files', 'can_delete_files',
    'can_view_patients', 'can_edit_patients', 'can_manage_appointments',
    'can_assign_tokens', 'can_generate_qr', 'can_download_pdf', 'can_consult_online'
];

$presets = [
    'upload_only' => ['can_upload' => 1, 'can_view_files' => 0, 'can_edit_files' => 0, 'can_delete_files' => 0, 'can_view_patients' => 0, 'can_edit_patients' => 0, 'can_manage_appointments' => 0, 'can_assign_tokens' => 0, 'can_generate_qr' => 0, 'can_download_pdf' => 0, 'can_consult_online' => 0],
    'view_only' => ['can_upload' => 0, 'can_view_files' => 1, 'can_edit_files' => 0, 'can_delete_files' => 0, 'can_view_patients' => 1, 'can_edit_patients' => 0, 'can_manage_appointments' => 0, 'can_assign_tokens' => 0, 'can_generate_qr' => 0, 'can_download_pdf' => 0, 'can_consult_online' => 0],
    'upload_view' => ['can_upload' => 1, 'can_view_files' => 1, 'can_edit_files' => 0, 'can_delete_files' => 0, 'can_view_patients' => 1, 'can_edit_patients' => 0, 'can_manage_appointments' => 0, 'can_assign_tokens' => 0, 'can_generate_qr' => 0, 'can_download_pdf' => 0, 'can_consult_online' => 0],
    'reception' => ['can_upload' => 1, 'can_view_files' => 0, 'can_edit_files' => 0, 'can_delete_files' => 0, 'can_view_patients' => 1, 'can_edit_patients' => 0, 'can_manage_appointments' => 1, 'can_assign_tokens' => 1, 'can_generate_qr' => 1, 'can_download_pdf' => 0, 'can_consult_online' => 0],
    'lab_tech' => ['can_upload' => 1, 'can_view_files' => 1, 'can_edit_files' => 0, 'can_delete_files' => 0, 'can_view_patients' => 0, 'can_edit_patients' => 0, 'can_manage_appointments' => 0, 'can_assign_tokens' => 0, 'can_generate_qr' => 0, 'can_download_pdf' => 0, 'can_consult_online' => 0],
    'doctor' => ['can_upload' => 1, 'can_view_files' => 1, 'can_edit_files' => 1, 'can_delete_files' => 1, 'can_view_patients' => 1, 'can_edit_patients' => 0, 'can_manage_appointments' => 0, 'can_assign_tokens' => 0, 'can_generate_qr' => 0, 'can_download_pdf' => 1, 'can_consult_online' => 1],
    'full_access' => ['can_upload' => 1, 'can_view_files' => 1, 'can_edit_files' => 1, 'can_delete_files' => 1, 'can_view_patients' => 1, 'can_edit_patients' => 1, 'can_manage_appointments' => 1, 'can_assign_tokens' => 1, 'can_generate_qr' => 1, 'can_download_pdf' => 1, 'can_consult_online' => 1],
    'blocked' => ['can_upload' => 0, 'can_view_files' => 0, 'can_edit_files' => 0, 'can_delete_files' => 0, 'can_view_patients' => 0, 'can_edit_patients' => 0, 'can_manage_appointments' => 0, 'can_assign_tokens' => 0, 'can_generate_qr' => 0, 'can_download_pdf' => 0, 'can_consult_online' => 0]
];

$presetRoleTitles = [
    'upload_only' => 'Upload-Only Staff',
    'view_only' => 'View-Only Staff',
    'upload_view' => 'Records & Upload Staff',
    'reception' => 'Front Desk Officer / Receptionist',
    'lab_tech' => 'Laboratory Technician',
    'doctor' => 'Medical Doctor',
    'full_access' => 'System Administrator',
    'blocked' => null
];

function cp_build_staff_perm_row(array $row, array $validPermissions, bool $hidePlaintext): array {
    $hasBlob = !empty($row['has_avatar_blob']);
    if ($hasBlob) {
        $row['avatar'] = 'api/file.php?staff_id=' . (int)$row['id'];
    }
    $row['has_avatar_blob'] = $hasBlob;
    $row['has_face'] = !empty($row['has_face']);
    $row['is_user'] = (int)($row['is_user'] ?? 0);
    $row['account_status'] = $row['account_status'] ?: 'Active';
    $row['plain_password'] = $hidePlaintext ? '' : ($row['plain_password'] ?? '');
    $row['password_masked'] = $hidePlaintext;
    unset($row['avatar_data'], $row['password'], $row['face_descriptor']);
    return $row;
}

if ($action === 'get_permissions') {
    $staffId = (int)($_GET['staff_id'] ?? 0);
    if (!$staffId) {
        jsonResponse(['status' => 'error', 'message' => 'Staff ID is required.']);
    }

    $perms = array_fill_keys($validPermissions, 0);
    $stmt = $conn->prepare("SELECT permission_key, permission_value FROM staff_permissions WHERE staff_id = ?");
    $stmt->bind_param("i", $staffId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $key = $row['permission_key'];
        if (in_array($key, $validPermissions, true)) {
            $perms[$key] = (int)$row['permission_value'];
        }
    }
    $stmt->close();

    $statusStmt = $conn->prepare("
        SELECT id, first_name, last_name, staff_code, role, department, username, plain_password, is_user, account_status, status, session_version, avatar,
               (avatar_data IS NOT NULL AND LENGTH(avatar_data) > 0) AS has_avatar_blob
        FROM staff
        WHERE id = ? AND hospital_id = ?
        LIMIT 1
    ");
    $statusStmt->bind_param("ii", $staffId, $hospitalId);
    $statusStmt->execute();
    $statusRow = $statusStmt->get_result()->fetch_assoc();
    $statusStmt->close();
    if (!$statusRow) {
        jsonResponse(['status' => 'error', 'message' => 'Staff record not found in your hospital.']);
    }

    $avatarUrl = $statusRow['avatar'] ?? '';
    if (!empty($statusRow['has_avatar_blob'])) {
        $avatarUrl = 'api/file.php?staff_id=' . $staffId;
    }

    jsonResponse([
        'status' => 'success',
        'permissions' => $perms,
        'account_status' => $statusRow['account_status'] ?: 'Active',
        'employment_status' => $statusRow['status'] ?: 'Active',
        'role' => $statusRow['role'] ?? '',
        'department' => $statusRow['department'] ?? '',
        'staff_code' => $statusRow['staff_code'] ?? ('STF-' . $staffId),
        'full_name' => trim(($statusRow['first_name'] ?? '') . ' ' . ($statusRow['last_name'] ?? '')),
        'avatar' => $avatarUrl,
        'username' => $statusRow['username'] ?? '',
        'plain_password' => $hidePlaintext ? '' : ($statusRow['plain_password'] ?? ''),
        'password_masked' => $hidePlaintext,
        'is_user' => (int)($statusRow['is_user'] ?? 0),
        'session_version' => (int)($statusRow['session_version'] ?? 1)
    ]);
}

if ($action === 'set_permissions') {
    $staffId = (int)($input['staff_id'] ?? 0);
    $perms = $input['permissions'] ?? [];
    $accountStatus = trim($input['account_status'] ?? 'Active');
    if (!in_array($accountStatus, ['Active', 'Suspended', 'Blocked'], true)) {
        $accountStatus = 'Active';
    }
    $role = trim($input['role'] ?? '');

    if (!$staffId) {
        jsonResponse(['status' => 'error', 'message' => 'Staff ID is required.']);
    }

    $chk = $conn->prepare("SELECT id FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
    $chk->bind_param("ii", $staffId, $hospitalId);
    $chk->execute();
    if (!$chk->get_result()->fetch_assoc()) {
        $chk->close();
        jsonResponse(['status' => 'error', 'message' => 'Staff record not found in your hospital.']);
    }
    $chk->close();

    $updStmt = $conn->prepare("
        INSERT INTO staff_permissions (staff_id, permission_key, permission_value, granted_by, granted_at)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE permission_value = VALUES(permission_value), granted_by = VALUES(granted_by), granted_at = NOW()
    ");

    foreach ($validPermissions as $key) {
        $val = isset($perms[$key]) ? (int)$perms[$key] : 0;
        $updStmt->bind_param("isii", $staffId, $key, $val, $adminId);
        $updStmt->execute();
    }
    $updStmt->close();

    if ($role !== '') {
        $statusStmt = $conn->prepare("UPDATE staff SET account_status = ?, role = ? WHERE id = ? AND hospital_id = ?");
        $statusStmt->bind_param("ssii", $accountStatus, $role, $staffId, $hospitalId);
        $statusStmt->execute();
        $statusStmt->close();
    } else {
        $statusStmt = $conn->prepare("UPDATE staff SET account_status = ? WHERE id = ? AND hospital_id = ?");
        $statusStmt->bind_param("sii", $accountStatus, $staffId, $hospitalId);
        $statusStmt->execute();
        $statusStmt->close();
    }

    if ($accountStatus !== 'Active') {
        $revStmt = $conn->prepare("UPDATE staff SET session_version = session_version + 1 WHERE id = ? AND hospital_id = ?");
        if ($revStmt) {
            $revStmt->bind_param("ii", $staffId, $hospitalId);
            $revStmt->execute();
            $revStmt->close();
        }
    }

    cp_audit_log($conn, 'staff_permissions_updated', 'staff', (string)$staffId, "Updated permissions matrix (status=$accountStatus)", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => 'Permissions and account status updated successfully.']);
}

if ($action === 'quick_preset') {
    $staffId = (int)($input['staff_id'] ?? 0);
    $presetKey = trim($input['preset'] ?? '');

    if (!$staffId || !isset($presets[$presetKey])) {
        jsonResponse(['status' => 'error', 'message' => 'Invalid staff ID or preset.']);
    }

    $chk = $conn->prepare("SELECT id FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
    $chk->bind_param("ii", $staffId, $hospitalId);
    $chk->execute();
    if (!$chk->get_result()->fetch_assoc()) {
        $chk->close();
        jsonResponse(['status' => 'error', 'message' => 'Staff record not found in your hospital.']);
    }
    $chk->close();

    $targetPerms = $presets[$presetKey];
    $updStmt = $conn->prepare("
        INSERT INTO staff_permissions (staff_id, permission_key, permission_value, granted_by, granted_at)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE permission_value = VALUES(permission_value), granted_by = VALUES(granted_by), granted_at = NOW()
    ");

    foreach ($validPermissions as $key) {
        $val = $targetPerms[$key] ?? 0;
        $updStmt->bind_param("isii", $staffId, $key, $val, $adminId);
        $updStmt->execute();
    }
    $updStmt->close();

    $newRoleTitle = $presetRoleTitles[$presetKey] ?? null;
    if ($presetKey === 'blocked') {
        $bStmt = $conn->prepare("UPDATE staff SET account_status = 'Blocked', session_version = session_version + 1 WHERE id = ? AND hospital_id = ?");
        $bStmt->bind_param("ii", $staffId, $hospitalId);
        $bStmt->execute();
        $bStmt->close();
    } else {
        if ($newRoleTitle) {
            $updRole = $conn->prepare("UPDATE staff SET role = ?, account_status = 'Active' WHERE id = ? AND hospital_id = ?");
            $updRole->bind_param("sii", $newRoleTitle, $staffId, $hospitalId);
            $updRole->execute();
            $updRole->close();
        } else {
            $uStmt = $conn->prepare("UPDATE staff SET account_status = 'Active' WHERE id = ? AND hospital_id = ? AND account_status = 'Blocked'");
            $uStmt->bind_param("ii", $staffId, $hospitalId);
            $uStmt->execute();
            $uStmt->close();
        }
    }

    cp_audit_log($conn, 'staff_preset_applied', 'staff', (string)$staffId, "Applied RBAC preset '$presetKey'", $hospitalId);
    jsonResponse([
        'status' => 'success',
        'message' => "Preset '" . ucfirst(str_replace('_', ' ', $presetKey)) . "' applied successfully.",
        'new_role' => $newRoleTitle,
        'permissions' => $targetPerms
    ]);
}

if ($action === 'update_credentials') {
    $staffId = (int)($input['staff_id'] ?? 0);
    $username = trim((string)($input['username'] ?? ''));
    $password = trim((string)($input['password'] ?? ''));
    $accountStatus = trim((string)($input['account_status'] ?? 'Active'));
    if (!in_array($accountStatus, ['Active', 'Suspended', 'Blocked'], true)) {
        $accountStatus = 'Active';
    }
    $isUser = isset($input['is_user']) ? ((int)$input['is_user'] ? 1 : 0) : 1;

    if (!$staffId) {
        jsonResponse(['status' => 'error', 'message' => 'Staff ID is required.']);
    }
    if ($isUser === 1 && $username === '') {
        jsonResponse(['status' => 'error', 'message' => 'Username is required when portal login access is enabled.']);
    }

    $chkHosp = $conn->prepare("SELECT id, password FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
    $chkHosp->bind_param("ii", $staffId, $hospitalId);
    $chkHosp->execute();
    $currStaff = $chkHosp->get_result()->fetch_assoc();
    $chkHosp->close();
    if (!$currStaff) {
        jsonResponse(['status' => 'error', 'message' => 'Staff record not found in your hospital.']);
    }
    if ($isUser === 1 && $password === '' && empty($currStaff['password'])) {
        jsonResponse(['status' => 'error', 'message' => 'Please enter an initial password when enabling portal login for this staff member.']);
    }

    if ($username !== '') {
        $chkHospName = $conn->prepare("SELECT id FROM hospitals WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $chkHospName->bind_param("s", $username);
        $chkHospName->execute();
        if ($chkHospName->get_result()->fetch_assoc()) {
            $chkHospName->close();
            jsonResponse(['status' => 'error', 'message' => "The username '$username' is reserved. Please pick another."]);
        }
        $chkHospName->close();

        $chkStmt = $conn->prepare("SELECT id FROM staff WHERE LOWER(username) = LOWER(?) AND id != ? LIMIT 1");
        $chkStmt->bind_param("si", $username, $staffId);
        $chkStmt->execute();
        if ($chkStmt->get_result()->fetch_assoc()) {
            $chkStmt->close();
            jsonResponse(['status' => 'error', 'message' => "The username '$username' is already taken by another staff member."]);
        }
        $chkStmt->close();
    }
    $userVal = $username !== '' ? $username : null;

    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE staff SET username = ?, password = ?, plain_password = NULL, is_user = ?, account_status = ?, session_version = session_version + 1 WHERE id = ? AND hospital_id = ?");
        $upd->bind_param("ssisii", $userVal, $hash, $isUser, $accountStatus, $staffId, $hospitalId);
    } else {
        $bumpSql = ($isUser === 0 || $accountStatus !== 'Active') ? ", session_version = session_version + 1" : "";
        $upd = $conn->prepare("UPDATE staff SET username = ?, is_user = ?, account_status = ?{$bumpSql} WHERE id = ? AND hospital_id = ?");
        $upd->bind_param("sisii", $userVal, $isUser, $accountStatus, $staffId, $hospitalId);
    }
    $upd->execute();
    $upd->close();

    cp_audit_log($conn, 'staff_credentials_updated', 'staff', (string)$staffId, "Updated portal access (is_user=$isUser, status=$accountStatus" . ($userVal ? ", user=$userVal" : "") . ")", $hospitalId);

    $svQ = $conn->prepare("SELECT session_version FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
    $newSv = 1;
    if ($svQ) {
        $svQ->bind_param("ii", $staffId, $hospitalId);
        $svQ->execute();
        $svRow = $svQ->get_result()->fetch_assoc();
        if ($svRow) $newSv = (int)$svRow['session_version'];
        $svQ->close();
    }

    jsonResponse(['status' => 'success', 'message' => 'Portal credentials updated cleanly.', 'session_version' => $newSv]);
}

if ($action === 'toggle_status') {
    $staffId = (int)($input['staff_id'] ?? 0);
    $newStatus = trim($input['account_status'] ?? 'Active');

    if (!$staffId || !in_array($newStatus, ['Active', 'Suspended', 'Blocked'], true)) {
        jsonResponse(['status' => 'error', 'message' => 'Invalid staff ID or status.']);
    }

    $upd = $conn->prepare("UPDATE staff SET account_status = ?, session_version = session_version + 1 WHERE id = ? AND hospital_id = ?");
    $upd->bind_param("sii", $newStatus, $staffId, $hospitalId);
    $upd->execute();
    $upd->close();
    cp_audit_log($conn, 'staff_status_changed', 'staff', (string)$staffId, "Account status set to '$newStatus'", $hospitalId);

    jsonResponse(['status' => 'success', 'message' => "Account status set to $newStatus."]);
}

if ($action === 'force_logout_staff') {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        jsonResponse(['status' => 'error', 'message' => 'Method not allowed']);
    }
    $staffId = (int)($input['staff_id'] ?? 0);
    if (!$staffId) {
        jsonResponse(['status' => 'error', 'message' => 'Staff ID is required.']);
    }
    $upd = $conn->prepare("UPDATE staff SET session_version = session_version + 1 WHERE id = ? AND hospital_id = ?");
    $upd->bind_param("ii", $staffId, $hospitalId);
    $upd->execute();
    $upd->close();
    cp_audit_log($conn, 'staff_force_logout', 'staff', (string)$staffId, "Forced sign-out of active staff sessions", $hospitalId);

    $svQ = $conn->prepare("SELECT session_version FROM staff WHERE id = ? AND hospital_id = ? LIMIT 1");
    $newSv = 1;
    if ($svQ) {
        $svQ->bind_param("ii", $staffId, $hospitalId);
        $svQ->execute();
        $svRow = $svQ->get_result()->fetch_assoc();
        if ($svRow) $newSv = (int)$svRow['session_version'];
        $svQ->close();
    }

    jsonResponse(['status' => 'success', 'message' => 'Staff session revoked. User must sign in again on next request.', 'session_version' => $newSv]);
}

if ($action === 'force_logout_all_staff') {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        jsonResponse(['status' => 'error', 'message' => 'Method not allowed']);
    }
    $upd = $conn->prepare("UPDATE staff SET session_version = session_version + 1 WHERE hospital_id = ?");
    $upd->bind_param("i", $hospitalId);
    $upd->execute();
    $affected = $upd->affected_rows;
    $upd->close();
    cp_audit_log($conn, 'staff_force_logout_all', 'staff', 'all', "Signed out all $affected staff accounts", $hospitalId);
    jsonResponse(['status' => 'success', 'message' => "Signed out active sessions for {$affected} staff accounts."]);
}

if ($action === 'get_all_staff_permissions' || $action === 'get_portal_overview') {
    $today = date('Y-m-d');
    $stmt = $conn->prepare("
        SELECT s.id, s.first_name, s.last_name, s.staff_code, s.role, s.department, s.shift, s.phone, s.email,
               s.is_user, s.username, s.plain_password, s.status, s.account_status, s.session_version, s.avatar,
               (s.avatar_data IS NOT NULL AND LENGTH(s.avatar_data) > 0) AS has_avatar_blob,
               (s.face_descriptor IS NOT NULL AND TRIM(s.face_descriptor) != '' AND s.face_descriptor != 'null') AS has_face,
               sa.status AS today_att_status, sa.check_in_time AS today_check_in, sa.check_out_time AS today_check_out,
               sa.check_in_method AS today_check_in_method
        FROM staff s
        LEFT JOIN staff_attendance sa ON sa.staff_id = s.id AND sa.hospital_id = s.hospital_id AND sa.date = ?
        WHERE s.hospital_id = ?
        ORDER BY s.is_user DESC, s.account_status ASC, s.first_name ASC
    ");
    $stmt->bind_param("si", $today, $hospitalId);
    $stmt->execute();
    $res = $stmt->get_result();

    $rowsById = [];
    while ($row = $res->fetch_assoc()) {
        $sid = (int)$row['id'];
        $clean = cp_build_staff_perm_row($row, $validPermissions, $hidePlaintext);
        $clean['permissions'] = array_fill_keys($validPermissions, 0);
        $clean['active_perm_count'] = 0;
        $clean['activity_count'] = 0;
        $clean['last_activity_at'] = null;
        $clean['last_activity_event'] = null;
        $rowsById[$sid] = $clean;
    }
    $stmt->close();

    // Batch load permissions cleanly
    if (!empty($rowsById)) {
        $pRes = $conn->query("
            SELECT sp.staff_id, sp.permission_key, sp.permission_value
            FROM staff_permissions sp
            INNER JOIN staff s ON s.id = sp.staff_id
            WHERE s.hospital_id = " . $hospitalId
        );
        if ($pRes) {
            while ($pRow = $pRes->fetch_assoc()) {
                $sid = (int)$pRow['staff_id'];
                $k = $pRow['permission_key'];
                $v = (int)$pRow['permission_value'];
                if (isset($rowsById[$sid]) && in_array($k, $validPermissions, true)) {
                    $rowsById[$sid]['permissions'][$k] = $v;
                }
            }
        }
        foreach ($rowsById as $sid => &$u) {
            $u['active_perm_count'] = count(array_filter($u['permissions'], fn($x) => (int)$x === 1));
        }
        unset($u);

        // Hydrate recent activity stats from security_audit_log & file_audit_log
        $secRes = $conn->query("
            SELECT actor_id, target_type, target_id, event_type, created_at
            FROM security_audit_log
            WHERE hospital_id = {$hospitalId}
              AND (actor_type = 'staff' OR target_type = 'staff')
            ORDER BY id DESC
            LIMIT 400
        ");
        if ($secRes) {
            while ($sRow = $secRes->fetch_assoc()) {
                $sid = (int)($sRow['actor_id'] ?? 0);
                if (!isset($rowsById[$sid]) && ($sRow['target_type'] ?? '') === 'staff') {
                    $sid = (int)($sRow['target_id'] ?? 0);
                }
                if (isset($rowsById[$sid])) {
                    $rowsById[$sid]['activity_count']++;
                    if ($rowsById[$sid]['last_activity_at'] === null) {
                        $rowsById[$sid]['last_activity_at'] = $sRow['created_at'];
                        $rowsById[$sid]['last_activity_event'] = $sRow['event_type'];
                    }
                }
            }
        }
        $falRes = @$conn->query("
            SELECT staff_id, action, created_at
            FROM file_audit_log
            WHERE hospital_id = {$hospitalId} AND staff_id > 0
            ORDER BY id DESC
            LIMIT 300
        ");
        if ($falRes) {
            while ($fRow = $falRes->fetch_assoc()) {
                $sid = (int)$fRow['staff_id'];
                if (isset($rowsById[$sid])) {
                    $rowsById[$sid]['activity_count']++;
                    if ($rowsById[$sid]['last_activity_at'] === null || $fRow['created_at'] > $rowsById[$sid]['last_activity_at']) {
                        $rowsById[$sid]['last_activity_at'] = $fRow['created_at'];
                        $rowsById[$sid]['last_activity_event'] = 'file_' . $fRow['action'];
                    }
                }
            }
        }
    }

    $staffList = array_values($rowsById);
    $summary = [
        'total_staff' => count($staffList),
        'portal_enabled' => 0,
        'portal_active' => 0,
        'portal_blocked' => 0,
        'checked_in_today' => 0,
    ];
    foreach ($staffList as $s) {
        if ($s['is_user'] === 1) {
            $summary['portal_enabled']++;
            if ($s['account_status'] === 'Active' && $s['status'] !== 'Inactive') {
                $summary['portal_active']++;
            } else {
                $summary['portal_blocked']++;
            }
        }
        if (!empty($s['today_check_in']) || in_array($s['today_att_status'] ?? '', ['Present', 'Late', 'Half Day'], true)) {
            $summary['checked_in_today']++;
        }
    }

    jsonResponse([
        'status' => 'success',
        'data' => $staffList,
        'summary' => $summary
    ]);
}

if ($action === 'get_portal_activity') {
    $filterStaffId = (int)($_GET['staff_id'] ?? 0);
    $sourceFilter = trim((string)($_GET['source'] ?? 'all'));
    $q = strtolower(trim((string)($_GET['q'] ?? '')));
    $limit = max(10, min(200, (int)($_GET['limit'] ?? 100)));

    // Load staff index for labels
    $staffMeta = [];
    $sStmt = $conn->prepare("SELECT id, first_name, last_name, staff_code, username, role FROM staff WHERE hospital_id = ?");
    if ($sStmt) {
        $sStmt->bind_param("i", $hospitalId);
        $sStmt->execute();
        $sr = $sStmt->get_result();
        while ($r = $sr->fetch_assoc()) {
            $r['full_name'] = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            $staffMeta[(int)$r['id']] = $r;
        }
        $sStmt->close();
    }

    $activities = [];

    // 1. Security & Portal Operations Audit Log
    if (in_array($sourceFilter, ['all', 'security', 'permissions'], true)) {
        $secRes = @$conn->query("
            SELECT id, actor_type, actor_id, actor_name, event_type, target_type, target_id, details, ip_address, created_at
            FROM security_audit_log
            WHERE hospital_id = {$hospitalId}
            ORDER BY id DESC
            LIMIT 200
        ");
        if ($secRes) {
            while ($r = $secRes->fetch_assoc()) {
                $actorType = (string)($r['actor_type'] ?? '');
                $targetType = (string)($r['target_type'] ?? '');
                $evType = (string)($r['event_type'] ?? '');
                $isStaffRelated = ($actorType === 'staff') || ($targetType === 'staff') || (strpos($evType, 'staff_') === 0) || (strpos($evType, 'login_') === 0);
                if (!$isStaffRelated) continue;
                if ($sourceFilter === 'permissions' && strpos($evType, 'staff_') !== 0) continue;

                $sid = ($actorType === 'staff' && !empty($r['actor_id']))
                    ? (int)$r['actor_id']
                    : (($targetType === 'staff' && is_numeric($r['target_id'])) ? (int)$r['target_id'] : 0);

                if ($filterStaffId > 0 && $sid !== $filterStaffId) continue;

                $meta = $staffMeta[$sid] ?? null;
                $staffLabel = $meta ? $meta['full_name'] : ($r['actor_name'] ?: 'Staff User');

                $activities[] = [
                    'source' => strpos($evType, 'staff_') === 0 ? 'permissions' : 'security',
                    'staff_id' => $sid,
                    'staff_name' => $staffLabel,
                    'staff_code' => $meta['staff_code'] ?? '',
                    'username' => $meta['username'] ?? '',
                    'actor_display' => $r['actor_name'] ?: $staffLabel,
                    'event_type' => $evType,
                    'target' => trim(($targetType ? $targetType . ' ' : '') . ($r['target_id'] ?? '')),
                    'details' => (string)($r['details'] ?? ''),
                    'ip_address' => (string)($r['ip_address'] ?? ''),
                    'created_at' => (string)($r['created_at'] ?? ''),
                ];
            }
        }
    }

    // 2. Patient File Operations by Staff
    if (in_array($sourceFilter, ['all', 'files'], true)) {
        $fSql = "
            SELECT f.id, f.patient_id, f.file_id, f.action, f.staff_id, f.staff_name, f.details, f.ip_address, f.created_at
            FROM file_audit_log f
            INNER JOIN staff s ON s.id = f.staff_id
            WHERE f.hospital_id = {$hospitalId} AND s.hospital_id = {$hospitalId}
        ";
        if ($filterStaffId > 0) {
            $fSql .= " AND f.staff_id = {$filterStaffId}";
        }
        $fSql .= " ORDER BY f.id DESC LIMIT 120";
        $fRes = @$conn->query($fSql);
        if ($fRes) {
            while ($r = $fRes->fetch_assoc()) {
                $sid = (int)$r['staff_id'];
                $meta = $staffMeta[$sid] ?? null;
                $activities[] = [
                    'source' => 'files',
                    'staff_id' => $sid,
                    'staff_name' => $meta ? $meta['full_name'] : $r['staff_name'],
                    'staff_code' => $meta['staff_code'] ?? '',
                    'username' => $meta['username'] ?? '',
                    'actor_display' => $r['staff_name'],
                    'event_type' => 'file_' . $r['action'],
                    'target' => 'Patient ' . $r['patient_id'] . ($r['file_id'] ? ' #' . $r['file_id'] : ''),
                    'details' => (string)($r['details'] ?: ucfirst($r['action']) . ' medical file'),
                    'ip_address' => (string)($r['ip_address'] ?? ''),
                    'created_at' => (string)($r['created_at'] ?? ''),
                ];
            }
        }
    }

    // 3. Staff Attendance Punches
    if (in_array($sourceFilter, ['all', 'attendance'], true)) {
        $aSql = "
            SELECT sa.staff_id, sa.date, sa.status, sa.check_in_time, sa.check_out_time, sa.check_in_method, sa.marked_by, sa.notes, sa.updated_at
            FROM staff_attendance sa
            INNER JOIN staff s ON s.id = sa.staff_id
            WHERE sa.hospital_id = {$hospitalId}
        ";
        if ($filterStaffId > 0) {
            $aSql .= " AND sa.staff_id = {$filterStaffId}";
        }
        $aSql .= " ORDER BY sa.updated_at DESC LIMIT 120";
        $aRes = @$conn->query($aSql);
        if ($aRes) {
            while ($r = $aRes->fetch_assoc()) {
                $sid = (int)$r['staff_id'];
                $meta = $staffMeta[$sid] ?? null;
                $method = $r['check_in_method'] ?: 'manual';
                $detailParts = [
                    "Date: {$r['date']}",
                    "Status: {$r['status']}",
                    $r['check_in_time'] ? "In: {$r['check_in_time']}" : '',
                    $r['check_out_time'] ? "Out: {$r['check_out_time']}" : '',
                    "Via: {$method}"
                ];
                if (!empty($r['notes'])) $detailParts[] = $r['notes'];
                $activities[] = [
                    'source' => 'attendance',
                    'staff_id' => $sid,
                    'staff_name' => $meta ? $meta['full_name'] : 'Staff #' . $sid,
                    'staff_code' => $meta['staff_code'] ?? '',
                    'username' => $meta['username'] ?? '',
                    'actor_display' => $r['marked_by'] ?: ($meta ? $meta['full_name'] : 'Attendance'),
                    'event_type' => 'attendance_' . strtolower(str_replace(' ', '_', $r['status'])),
                    'target' => $r['date'],
                    'details' => implode(' • ', array_filter($detailParts)),
                    'ip_address' => '',
                    'created_at' => (string)($r['updated_at'] ?? ($r['date'] . ' 00:00:00')),
                ];
            }
        }
    }

    if ($q !== '') {
        $activities = array_values(array_filter($activities, function ($a) use ($q) {
            $haystack = strtolower(implode(' ', [
                $a['staff_name'] ?? '',
                $a['staff_code'] ?? '',
                $a['username'] ?? '',
                $a['event_type'] ?? '',
                $a['target'] ?? '',
                $a['details'] ?? '',
                $a['ip_address'] ?? '',
            ]));
            return strpos($haystack, $q) !== false;
        }));
    }

    usort($activities, fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
    $activities = array_slice($activities, 0, $limit);

    jsonResponse([
        'status' => 'success',
        'count' => count($activities),
        'activities' => $activities
    ]);
}

jsonResponse(['status' => 'error', 'message' => 'Invalid action specified.']);
