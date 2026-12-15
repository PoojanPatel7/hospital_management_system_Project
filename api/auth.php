<?php
require_once __DIR__ . '/_guard.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$input = cp_json_input();
if ($action === '' && !empty($input['action'])) {
    $action = (string)$input['action'];
}

if ($action === 'register') {
    cp_verify_csrf();

    $name = trim((string)($input['name'] ?? $_POST['name'] ?? ''));
    $username = trim((string)($input['username'] ?? $_POST['username'] ?? ''));
    $password = (string)($input['password'] ?? $_POST['password'] ?? '');

    if (!$name || !$username || $password === '') {
        jsonResponse(['status' => 'error', 'message' => 'All fields are required.']);
    }

    if (strlen($password) < 6) {
        jsonResponse(['status' => 'error', 'message' => 'Password must be at least 6 characters long.']);
    }

    $stmtCheckName = $conn->prepare("SELECT id FROM hospitals WHERE LOWER(name) = LOWER(?) LIMIT 1");
    if ($stmtCheckName) {
        $stmtCheckName->bind_param("s", $name);
        $stmtCheckName->execute();
        if ($stmtCheckName->get_result()->fetch_assoc()) {
            $stmtCheckName->close();
            jsonResponse(['status' => 'error', 'message' => "A hospital named '$name' is already registered. Please sign in or use a different name."]);
        }
        $stmtCheckName->close();
    }

    $stmtCheckUser = $conn->prepare("SELECT id FROM hospitals WHERE LOWER(username) = LOWER(?) LIMIT 1");
    if ($stmtCheckUser) {
        $stmtCheckUser->bind_param("s", $username);
        $stmtCheckUser->execute();
        if ($stmtCheckUser->get_result()->fetch_assoc()) {
            $stmtCheckUser->close();
            jsonResponse(['status' => 'error', 'message' => "The username '$username' is already taken. Please choose a different username."]);
        }
        $stmtCheckUser->close();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO hospitals (name, username, password, session_version) VALUES (?, ?, ?, 1)");
    if ($stmt) {
        $stmt->bind_param("sss", $name, $username, $hashedPassword);
        try {
            $stmt->execute();
            $hospital_id = (int)$stmt->insert_id;
            $stmt->close();

            if (php_sapi_name() !== 'cli') {
                @session_regenerate_id(true);
            }
            $_SESSION['hospital_id'] = $hospital_id;
            $_SESSION['hospital_name'] = $name;
            $_SESSION['username'] = $username;
            $_SESSION['user_full_name'] = $username;
            $_SESSION['role_title'] = 'Hospital Owner & Super Administrator';
            $_SESSION['user_type'] = 'admin';
            $_SESSION['is_admin'] = true;
            $_SESSION['session_version'] = 1;
            unset($_SESSION['staff_id'], $_SESSION['staff_name'], $_SESSION['staff_role'], $_SESSION['staff_department']);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            // Seed default hospital_settings for new tenant
            cp_set_setting($conn, $hospital_id, 'invoice_prefix', 'INV', 'billing', $username);
            cp_set_setting($conn, $hospital_id, 'currency_symbol', 'INR', 'billing', $username);
            cp_set_setting($conn, $hospital_id, 'allow_public_captcha', '1', 'appointments', $username);

            cp_audit_log($conn, 'hospital_registered', 'hospital', (string)$hospital_id, "Registered new hospital '$name' ($username)", $hospital_id);

            jsonResponse([
                'status' => 'success',
                'message' => 'Registration successful',
                'redirect' => 'settings.php?tab=hospital&welcome=1'
            ]);
        } catch (Throwable $e) {
            jsonResponse(['status' => 'error', 'message' => 'Registration failed: ' . $e->getMessage()]);
        }
    } else {
        jsonResponse(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
    }
}

if ($action === 'login') {
    cp_verify_csrf();

    $username = trim((string)($input['username'] ?? $_POST['username'] ?? ''));
    $password = (string)($input['password'] ?? $_POST['password'] ?? '');

    if (!$username || $password === '') {
        jsonResponse(['status' => 'error', 'message' => 'Username and password are required.']);
    }

    $stmt = $conn->prepare("SELECT id, name, username, password, session_version FROM hospitals WHERE LOWER(username) = LOWER(?) LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $stmt->close();
            $isMatch = false;
            if (password_verify($password, (string)$row['password'])) {
                $isMatch = true;
            } elseif (hash_equals((string)$row['password'], $password)) {
                $isMatch = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upStmt = $conn->prepare("UPDATE hospitals SET password = ? WHERE id = ?");
                if ($upStmt) {
                    $upStmt->bind_param("si", $newHash, $row['id']);
                    $upStmt->execute();
                    $upStmt->close();
                }
            }

            if ($isMatch) {
                if (php_sapi_name() !== 'cli') {
                    @session_regenerate_id(true);
                }
                $_SESSION['hospital_id'] = (int)$row['id'];
                $_SESSION['hospital_name'] = $row['name'];
                $_SESSION['username'] = $row['username'] ?: 'Administrator';
                $_SESSION['user_full_name'] = $_SESSION['username'];
                $_SESSION['role_title'] = 'Hospital Owner & Super Administrator';
                $_SESSION['user_type'] = 'admin';
                $_SESSION['is_admin'] = true;
                $_SESSION['session_version'] = (int)($row['session_version'] ?? 1);
                unset($_SESSION['staff_id'], $_SESSION['staff_name'], $_SESSION['staff_role'], $_SESSION['staff_department']);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $rawRedir = $input['redirect'] ?? ($_GET['redirect'] ?? ($_SESSION['redirect_after_login'] ?? ''));
                unset($_SESSION['redirect_after_login']);
                $defaultLanding = 'dashboard.php';
                $prefStmt = $conn->prepare("SELECT pref_value FROM user_preferences WHERE hospital_id = ? AND user_type = 'admin' AND user_id = ? AND pref_key = 'default_landing_page' LIMIT 1");
                if ($prefStmt) {
                    $hidTmp = (int)$row['id'];
                    $prefStmt->bind_param("ii", $hidTmp, $hidTmp);
                    $prefStmt->execute();
                    $pr = $prefStmt->get_result()->fetch_assoc();
                    $prefStmt->close();
                    if ($pr && !empty($pr['pref_value'])) $defaultLanding = $pr['pref_value'];
                }
                $redir = cp_safe_redirect_path((string)$rawRedir, cp_safe_redirect_path($defaultLanding, 'dashboard.php'));

                cp_audit_log($conn, 'login_success', 'hospital', (string)$row['id'], 'Admin signed in', (int)$row['id']);
                jsonResponse(['status' => 'success', 'message' => 'Welcome ' . $_SESSION['username'] . '! Login successful', 'redirect' => $redir]);
            } else {
                cp_audit_log($conn, 'login_failed', 'hospital', (string)$row['id'], "Invalid admin password for '$username'", (int)$row['id']);
                jsonResponse(['status' => 'error', 'message' => 'Invalid password.']);
            }
        } else {
            $stmt->close();
            $stfStmt = $conn->prepare("SELECT s.id, s.hospital_id, s.first_name, s.last_name, s.role, s.department, s.username, s.password, s.is_user, s.status, s.account_status, s.session_version, h.name AS hospital_name
                                       FROM staff s
                                       JOIN hospitals h ON s.hospital_id = h.id
                                       WHERE LOWER(s.username) = LOWER(?) AND s.is_user = 1 LIMIT 1");
            if ($stfStmt) {
                $stfStmt->bind_param("s", $username);
                $stfStmt->execute();
                $stfRes = $stfStmt->get_result();
                if ($stfRow = $stfRes->fetch_assoc()) {
                    $stfStmt->close();
                    if ($stfRow['status'] === 'Inactive' || in_array(strtolower((string)($stfRow['account_status'] ?? '')), ['blocked', 'suspended'], true)) {
                        cp_audit_log($conn, 'login_blocked', 'staff', (string)$stfRow['id'], "Blocked/inactive login attempt for '$username'", (int)$stfRow['hospital_id']);
                        jsonResponse(['status' => 'error', 'message' => 'This staff user account is deactivated, suspended, or blocked. Please contact hospital administrator.']);
                    }
                    $isMatch = false;
                    if (password_verify($password, (string)$stfRow['password'])) {
                        $isMatch = true;
                    } elseif (hash_equals((string)$stfRow['password'], $password)) {
                        $isMatch = true;
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $upStmt = $conn->prepare("UPDATE staff SET password = ?, plain_password = NULL WHERE id = ?");
                        if ($upStmt) {
                            $upStmt->bind_param("si", $newHash, $stfRow['id']);
                            $upStmt->execute();
                            $upStmt->close();
                        }
                    }

                    if ($isMatch) {
                        if (php_sapi_name() !== 'cli') {
                            @session_regenerate_id(true);
                        }
                        $_SESSION['hospital_id'] = (int)$stfRow['hospital_id'];
                        $_SESSION['hospital_name'] = $stfRow['hospital_name'];
                        $_SESSION['staff_id'] = (int)$stfRow['id'];
                        $_SESSION['staff_name'] = trim($stfRow['first_name'] . ' ' . $stfRow['last_name']);
                        $_SESSION['staff_role'] = $stfRow['role'];
                        $_SESSION['staff_department'] = $stfRow['department'] ?? 'General';
                        $_SESSION['user_full_name'] = $_SESSION['staff_name'];
                        $_SESSION['role_title'] = $stfRow['role'];
                        $_SESSION['user_type'] = 'staff';
                        $_SESSION['is_admin'] = false;
                        $_SESSION['session_version'] = (int)($stfRow['session_version'] ?? 1);
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        $rawRedir = $input['redirect'] ?? ($_GET['redirect'] ?? ($_SESSION['redirect_after_login'] ?? ''));
                        unset($_SESSION['redirect_after_login']);
                        $defaultLanding = 'dashboard.php';
                        $prefStmt = $conn->prepare("SELECT pref_value FROM user_preferences WHERE hospital_id = ? AND user_type = 'staff' AND user_id = ? AND pref_key = 'default_landing_page' LIMIT 1");
                        if ($prefStmt) {
                            $hidTmp = (int)$stfRow['hospital_id'];
                            $sidTmp = (int)$stfRow['id'];
                            $prefStmt->bind_param("ii", $hidTmp, $sidTmp);
                            $prefStmt->execute();
                            $pr = $prefStmt->get_result()->fetch_assoc();
                            $prefStmt->close();
                            if ($pr && !empty($pr['pref_value'])) $defaultLanding = $pr['pref_value'];
                        }
                        $redir = cp_safe_redirect_path((string)$rawRedir, cp_safe_redirect_path($defaultLanding, 'dashboard.php'));

                        cp_audit_log($conn, 'login_success', 'staff', (string)$stfRow['id'], 'Staff signed in', (int)$stfRow['hospital_id']);
                        jsonResponse(['status' => 'success', 'message' => 'Welcome ' . $stfRow['first_name'] . '! Staff login successful', 'redirect' => $redir]);
                    } else {
                        cp_audit_log($conn, 'login_failed', 'staff', (string)$stfRow['id'], "Invalid password for staff '$username'", (int)$stfRow['hospital_id']);
                        jsonResponse(['status' => 'error', 'message' => 'Invalid staff password.']);
                    }
                } else {
                    $stfStmt->close();
                    cp_audit_log($conn, 'login_failed', 'unknown', $username, "Unknown username '$username'", 1);
                    jsonResponse(['status' => 'error', 'message' => 'Account not found. Please check your username.']);
                }
            } else {
                jsonResponse(['status' => 'error', 'message' => 'Account not found.']);
            }
        }
    } else {
        jsonResponse(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
    }
}

if ($action === 'csrf' || $action === 'csrf_token') {
    jsonResponse([
        'status' => 'success',
        'csrf_token' => cp_csrf_token(),
        'authenticated' => (!empty($_SESSION['hospital_id']) || !empty($_SESSION['staff_id']))
    ]);
}

if ($action === 'check_access_status' || $action === 'ping') {
    if (!isset($_SESSION['hospital_id']) && !isset($_SESSION['staff_id'])) {
        jsonResponse([
            'status' => 'unauthenticated',
            'authenticated' => false
        ]);
    }

    $isAdmin = cp_is_admin();

    if ($isAdmin) {
        $hid = cp_current_hospital_id();
        $hStmt = $conn->prepare("SELECT session_version FROM hospitals WHERE id = ? LIMIT 1");
        if ($hStmt) {
            $hStmt->bind_param("i", $hid);
            $hStmt->execute();
            $hRow = $hStmt->get_result()->fetch_assoc();
            $hStmt->close();
            $dbVer = (int)($hRow['session_version'] ?? 1);
            $sessVer = isset($_SESSION['session_version']) ? (int)$_SESSION['session_version'] : ($dbVer > 1 ? 0 : 1);
            if ($sessVer !== $dbVer) {
                cp_invalidate_current_session();
                jsonResponse([
                    'status' => 'blocked',
                    'authenticated' => false,
                    'message' => 'Your session was invalidated remotely. Please sign in again.'
                ]);
            }
        }

        jsonResponse([
            'status' => 'success',
            'authenticated' => true,
            'is_admin' => true,
            'role' => 'Hospital Owner & Super Administrator',
            'account_status' => 'Active',
            'user' => $_SESSION['username'] ?? ($_SESSION['user_full_name'] ?? 'Administrator'),
            'csrf_token' => cp_csrf_token(),
            'permissions' => [
                'can_upload' => 1, 'can_view_files' => 1, 'can_edit_files' => 1, 'can_delete_files' => 1,
                'can_view_patients' => 1, 'can_edit_patients' => 1, 'can_manage_appointments' => 1,
                'can_assign_tokens' => 1, 'can_generate_qr' => 1, 'can_download_pdf' => 1, 'can_consult_online' => 1
            ],
            'timestamp' => time()
        ]);
    }

    $staffId = cp_current_staff_id();
    if (!$staffId) {
        jsonResponse(['status' => 'unauthenticated', 'authenticated' => false]);
    }

    $stmt = $conn->prepare("SELECT hospital_id, status, account_status, first_name, last_name, role, department, session_version FROM staff WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $staffId);
    $stmt->execute();
    $staff = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $dbVer = (int)($staff['session_version'] ?? 1);
    $sessVer = isset($_SESSION['session_version']) ? (int)$_SESSION['session_version'] : ($dbVer > 1 ? 0 : 1);

    if (!$staff || $staff['status'] === 'Inactive' || in_array(strtolower((string)($staff['account_status'] ?? '')), ['blocked', 'suspended'], true) || $sessVer !== $dbVer) {
        cp_invalidate_current_session();
        jsonResponse([
            'status' => 'blocked',
            'authenticated' => false,
            'message' => 'Your staff session has been invalidated or your account was suspended.'
        ]);
    }

    $_SESSION['session_version'] = $dbVer;
    $_SESSION['staff_name'] = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));
    $_SESSION['staff_role'] = $staff['role'] ?? 'Staff Member';
    $_SESSION['staff_department'] = $staff['department'] ?? 'General';
    $_SESSION['user_full_name'] = $_SESSION['staff_name'];
    $_SESSION['role_title'] = $_SESSION['staff_role'];

    $validPermissions = [
        'can_upload', 'can_view_files', 'can_edit_files', 'can_delete_files',
        'can_view_patients', 'can_edit_patients', 'can_manage_appointments',
        'can_assign_tokens', 'can_generate_qr', 'can_download_pdf', 'can_consult_online'
    ];
    $perms = [];
    foreach ($validPermissions as $k) {
        $perms[$k] = checkStaffPermission($conn, $staffId, $k) ? 1 : 0;
    }

    jsonResponse([
        'status' => 'success',
        'authenticated' => true,
        'is_admin' => false,
        'staff_id' => $staffId,
        'user' => $_SESSION['staff_name'],
        'role' => $staff['role'] ?? 'Staff Member',
        'department' => $staff['department'] ?? 'General',
        'account_status' => $staff['account_status'] ?? 'Active',
        'csrf_token' => cp_csrf_token(),
        'permissions' => $perms,
        'timestamp' => time()
    ]);
}

if ($action === 'logout') {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        cp_verify_csrf();
    }
    if (cp_current_hospital_id() > 0) {
        cp_audit_log($conn, 'logout', cp_is_admin() ? 'hospital' : 'staff', (string)(cp_current_staff_id() ?: cp_current_hospital_id()), 'User signed out');
    }
    cp_invalidate_current_session();
    jsonResponse(['status' => 'success']);
}

jsonResponse(['status' => 'error', 'message' => 'Invalid auth action']);
