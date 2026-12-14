<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);

if ($action === 'register') {
    $name = trim($input['name'] ?? '');
    $username = trim($input['username'] ?? '');
    $password = (string)($input['password'] ?? '');

    if (!$name || !$username || $password === '') {
        jsonResponse(['status' => 'error', 'message' => 'All fields are required.']);
    }

    if (strlen($password) < 6) {
        jsonResponse(['status' => 'error', 'message' => 'Password must be at least 6 characters long.']);
    }

    // Check if hospital name already exists
    $stmtCheckName = $conn->prepare("SELECT id FROM hospitals WHERE LOWER(name) = LOWER(?)");
    if ($stmtCheckName) {
        $stmtCheckName->bind_param("s", $name);
        $stmtCheckName->execute();
        if ($stmtCheckName->get_result()->fetch_assoc()) {
            jsonResponse(['status' => 'error', 'message' => "A hospital named '$name' is already registered. Please sign in or use a different name."]);
        }
    }

    // Check if username already exists
    $stmtCheckUser = $conn->prepare("SELECT id FROM hospitals WHERE LOWER(username) = LOWER(?)");
    if ($stmtCheckUser) {
        $stmtCheckUser->bind_param("s", $username);
        $stmtCheckUser->execute();
        if ($stmtCheckUser->get_result()->fetch_assoc()) {
            jsonResponse(['status' => 'error', 'message' => "The username '$username' is already taken. Please choose a different username."]);
        }
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO hospitals (name, username, password) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sss", $name, $username, $hashedPassword);
        try {
            $stmt->execute();
            $hospital_id = $stmt->insert_id;
            
            $_SESSION['hospital_id'] = (int)$hospital_id;
            $_SESSION['hospital_name'] = $name;

            jsonResponse(['status' => 'success', 'message' => 'Registration successful']);
        } catch (Throwable $e) {
            jsonResponse(['status' => 'error', 'message' => 'Registration failed: ' . $e->getMessage()]);
        }
    } else {
        jsonResponse(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
    }
}

if ($action === 'login') {
    $username = trim($input['username'] ?? '');
    $password = (string)($input['password'] ?? '');

    if (!$username || $password === '') {
        jsonResponse(['status' => 'error', 'message' => 'Username and password are required.']);
    }

    $stmt = $conn->prepare("SELECT id, name, username, password FROM hospitals WHERE LOWER(username) = LOWER(?)");
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $isMatch = false;
            if (password_verify($password, $row['password'])) {
                $isMatch = true;
            } else if ($password === $row['password']) {
                // Matched plain-text password - auto-upgrade to secure bcrypt hash
                $isMatch = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upStmt = $conn->prepare("UPDATE hospitals SET password = ? WHERE id = ?");
                $upStmt->bind_param("si", $newHash, $row['id']);
                $upStmt->execute();
            }

            if ($isMatch) {
                $_SESSION['hospital_id'] = (int)$row['id'];
                $_SESSION['hospital_name'] = $row['name'];
                $_SESSION['username'] = $row['username'] ?: 'Gopalbhai';
                $_SESSION['user_full_name'] = $row['username'] ?: 'Gopalbhai';
                $_SESSION['role_title'] = 'Hospital Owner & Super Administrator';
                $_SESSION['user_type'] = 'admin';
                $_SESSION['is_admin'] = true;
                $redir = !empty($input['redirect']) ? $input['redirect'] : (!empty($_GET['redirect']) ? $_GET['redirect'] : ($_SESSION['redirect_after_login'] ?? 'dashboard.php'));
                unset($_SESSION['redirect_after_login']);
                jsonResponse(['status' => 'success', 'message' => 'Welcome ' . ($_SESSION['username']) . '! Login successful', 'redirect' => $redir]);
            } else {
                jsonResponse(['status' => 'error', 'message' => 'Invalid password.']);
            }
        } else {
            // Check if it's a staff member user account
            $stfStmt = $conn->prepare("SELECT s.id, s.hospital_id, s.first_name, s.last_name, s.role, s.department, s.username, s.password, s.is_user, s.status, s.account_status, h.name AS hospital_name 
                                       FROM staff s 
                                       JOIN hospitals h ON s.hospital_id = h.id 
                                       WHERE LOWER(s.username) = LOWER(?) AND s.is_user = 1");
            if ($stfStmt) {
                $stfStmt->bind_param("s", $username);
                $stfStmt->execute();
                $stfRes = $stfStmt->get_result();
                if ($stfRow = $stfRes->fetch_assoc()) {
                    if ($stfRow['status'] === 'Inactive' || in_array(strtolower($stfRow['account_status'] ?? ''), ['blocked', 'suspended'])) {
                        jsonResponse(['status' => 'error', 'message' => 'This staff user account is deactivated, suspended, or blocked. Please contact hospital administrator.']);
                    }
                    $isMatch = false;
                    if (password_verify($password, $stfRow['password'])) {
                        $isMatch = true;
                    } else if ($password === $stfRow['password']) {
                        $isMatch = true;
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $upStmt = $conn->prepare("UPDATE staff SET password = ? WHERE id = ?");
                        $upStmt->bind_param("si", $newHash, $stfRow['id']);
                        $upStmt->execute();
                    }

                    if ($isMatch) {
                        $_SESSION['hospital_id'] = (int)$stfRow['hospital_id'];
                        $_SESSION['hospital_name'] = $stfRow['hospital_name'];
                        $_SESSION['staff_id'] = (int)$stfRow['id'];
                        $_SESSION['staff_name'] = $stfRow['first_name'] . ' ' . $stfRow['last_name'];
                        $_SESSION['staff_role'] = $stfRow['role'];
                        $_SESSION['staff_department'] = $stfRow['department'] ?? 'General';
                        $_SESSION['user_full_name'] = $_SESSION['staff_name'];
                        $_SESSION['role_title'] = $stfRow['role'];
                        $_SESSION['user_type'] = 'staff';
                        $_SESSION['is_admin'] = false;
                        $redir = !empty($input['redirect']) ? $input['redirect'] : (!empty($_GET['redirect']) ? $_GET['redirect'] : ($_SESSION['redirect_after_login'] ?? 'dashboard.php'));
                        unset($_SESSION['redirect_after_login']);
                        jsonResponse(['status' => 'success', 'message' => 'Welcome ' . $stfRow['first_name'] . '! Staff login successful', 'redirect' => $redir]);
                    } else {
                        jsonResponse(['status' => 'error', 'message' => 'Invalid staff password.']);
                    }
                } else {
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

if ($action === 'check_access_status' || $action === 'ping') {
    if (!isset($_SESSION['hospital_id']) && !isset($_SESSION['staff_id'])) {
        jsonResponse([
            'status' => 'unauthenticated',
            'authenticated' => false
        ]);
    }

    $isAdmin = (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') 
        || (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'])
        || (!isset($_SESSION['staff_id']) && isset($_SESSION['hospital_id']))
        || (isset($_SESSION['staff_role']) && (strtolower($_SESSION['staff_role']) === 'system administrator' || strpos(strtolower($_SESSION['staff_role']), 'admin') !== false));

    if ($isAdmin) {
        jsonResponse([
            'status' => 'success',
            'authenticated' => true,
            'is_admin' => true,
            'role' => 'Hospital Owner & Super Administrator',
            'account_status' => 'Active',
            'user' => $_SESSION['username'] ?? 'Gopalbhai',
            'permissions' => [
                'can_upload' => 1, 'can_view_files' => 1, 'can_edit_files' => 1, 'can_delete_files' => 1,
                'can_view_patients' => 1, 'can_edit_patients' => 1, 'can_manage_appointments' => 1,
                'can_assign_tokens' => 1, 'can_generate_qr' => 1, 'can_download_pdf' => 1, 'can_consult_online' => 1
            ],
            'timestamp' => time()
        ]);
    }

    $staffId = (int)($_SESSION['staff_id'] ?? 0);
    if (!$staffId) {
        jsonResponse(['status' => 'unauthenticated', 'authenticated' => false]);
    }

    // Live query to fetch latest staff status, role, and department from database
    $stmt = $conn->prepare("SELECT status, account_status, first_name, last_name, role, department FROM staff WHERE id = ?");
    $stmt->bind_param("i", $staffId);
    $stmt->execute();
    $staff = $stmt->get_result()->fetch_assoc();

    if (!$staff || $staff['status'] === 'Inactive' || in_array(strtolower($staff['account_status'] ?? ''), ['blocked', 'suspended'])) {
        session_unset();
        session_destroy();
        jsonResponse([
            'status' => 'blocked',
            'authenticated' => false,
            'message' => 'Your staff account has been deactivated, suspended, or blocked by the hospital administrator.'
        ]);
    }

    // Refresh PHP session variables immediately
    $_SESSION['staff_name'] = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));
    $_SESSION['staff_role'] = $staff['role'] ?? 'Staff Member';
    $_SESSION['staff_department'] = $staff['department'] ?? 'General';
    $_SESSION['user_full_name'] = $_SESSION['staff_name'];
    $_SESSION['role_title'] = $_SESSION['staff_role'];

    // Read normalized key-value permissions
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
        'permissions' => $perms,
        'timestamp' => time()
    ]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    jsonResponse(['status' => 'success']);
}
?>
