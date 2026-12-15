<?php
require_once __DIR__ . '/api/_guard.php';
require_once __DIR__ . '/includes/permission_check.php';
require_once __DIR__ . '/includes/system_mode.php';

if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    session_start();
}

// Generate CSRF token eagerly for authenticated & public shells
$cpCsrfToken = cp_csrf_token();

// Exclude public/unauthenticated pages from redirection loop
$currentPage = basename($_SERVER['PHP_SELF']);
$allowedPages = [
    'about.php',
    'login.php',
    'login_backup.php',
    'register_hospital.php',
    'register_hospital_backup.php',
    'book.php',
    'book_appointment.php',
    'patient_book.php',
    'patient_booking.php',
    'patient_profile_qr.php',
    'patient_profile.php',
    'patient_file_view.php'
];

if (!in_array($currentPage, $allowedPages, true)) {
    if (!isset($_SESSION['hospital_id'])) {
        $_SESSION['redirect_after_login'] = cp_safe_redirect_path($currentPage . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''), 'dashboard.php');
        header("Location: login.php");
        exit;
    }
}

// -------------------------------------------------------------
// Role Helper Flags & Live Database Session Verification
// -------------------------------------------------------------
$isStaffUser = (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'staff') || isset($_SESSION['staff_id']);
$isStaffAdmin = $isStaffUser && (
    (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'])
    || (isset($_SESSION['staff_role']) && (strtolower((string)$_SESSION['staff_role']) === 'system administrator' || strpos(strtolower((string)$_SESSION['staff_role']), 'admin') !== false))
);
$isAdminUser = (!$isStaffUser && isset($_SESSION['hospital_id'])) || $isStaffAdmin;

if (isset($_SESSION['hospital_id']) && !$isStaffUser) {
    $hId = (int)$_SESSION['hospital_id'];
    $hStmt = $conn->prepare("SELECT username, name, session_version FROM hospitals WHERE id = ? LIMIT 1");
    if ($hStmt) {
        $hStmt->bind_param("i", $hId);
        $hStmt->execute();
        $hRow = $hStmt->get_result()->fetch_assoc();
        $hStmt->close();

        if ($hRow) {
            $dbVer = (int)($hRow['session_version'] ?? 1);
            $sessVer = isset($_SESSION['session_version']) ? (int)$_SESSION['session_version'] : ($dbVer > 1 ? 0 : 1);
            if ($sessVer !== $dbVer && !in_array($currentPage, $allowedPages, true)) {
                cp_invalidate_current_session();
                header("Location: login.php?error=" . urlencode("Your session expired or was signed out from another device."));
                exit;
            }
            $_SESSION['session_version'] = $dbVer;
            $_SESSION['username'] = $hRow['username'] ?: ($_SESSION['username'] ?? 'Administrator');
            $_SESSION['hospital_name'] = $hRow['name'] ?: ($_SESSION['hospital_name'] ?? 'CarePulse Hospital');
        }
    }
    $_SESSION['user_full_name'] = $_SESSION['username'] ?? 'Administrator';
    $_SESSION['role_title'] = 'Hospital Owner & Super Administrator';
} elseif ($isStaffUser && isset($_SESSION['staff_id'])) {
    $sId = (int)$_SESSION['staff_id'];
    $stfCheck = $conn->prepare("SELECT hospital_id, first_name, last_name, role, department, status, account_status, session_version FROM staff WHERE id = ? LIMIT 1");
    if ($stfCheck) {
        $stfCheck->bind_param("i", $sId);
        $stfCheck->execute();
        $stfData = $stfCheck->get_result()->fetch_assoc();
        $stfCheck->close();

        $dbVer = (int)($stfData['session_version'] ?? 1);
        $sessVer = isset($_SESSION['session_version']) ? (int)$_SESSION['session_version'] : ($dbVer > 1 ? 0 : 1);

        if (
            !$stfData
            || (int)$stfData['hospital_id'] !== (int)($_SESSION['hospital_id'] ?? 0)
            || ($stfData['status'] ?? '') === 'Inactive'
            || in_array(strtolower((string)($stfData['account_status'] ?? '')), ['blocked', 'suspended'], true)
            || ($sessVer !== $dbVer && !in_array($currentPage, $allowedPages, true))
        ) {
            cp_invalidate_current_session();
            header("Location: login.php?error=" . urlencode("Your staff session is no longer active or your account was suspended. Please sign in again."));
            exit;
        }

        $_SESSION['session_version'] = $dbVer;
        $_SESSION['staff_name'] = trim(($stfData['first_name'] ?? '') . ' ' . ($stfData['last_name'] ?? ''));
        $_SESSION['staff_role'] = $stfData['role'] ?? 'Staff Member';
        $_SESSION['staff_department'] = $stfData['department'] ?? 'General';
        $_SESSION['user_full_name'] = $_SESSION['staff_name'] ?: 'Staff Member';
        $_SESSION['role_title'] = $_SESSION['staff_role'];
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin() {
        global $isAdminUser;
        return $isAdminUser;
    }
}

if (!function_exists('isStaff')) {
    function isStaff() {
        global $isStaffUser;
        return $isStaffUser;
    }
}

if (!function_exists('getLoggedInUserName')) {
    function getLoggedInUserName() {
        global $isAdminUser;
        if ($isAdminUser && !empty($_SESSION['username'])) {
            return $_SESSION['username'];
        }
        if ($isAdminUser) {
            return $_SESSION['user_full_name'] ?? 'Administrator';
        }
        return $_SESSION['staff_name'] ?? 'Staff Member';
    }
}

if (!function_exists('getLoggedInUserRole')) {
    function getLoggedInUserRole() {
        global $isAdminUser;
        if ($isAdminUser) {
            return 'Hospital Owner & Super Administrator';
        }
        return $_SESSION['staff_role'] ?? 'Staff';
    }
}

// -------------------------------------------------------------
// Role-Based Access Control (RBAC) Page Protection for Staff
// -------------------------------------------------------------
if ($isStaffUser && !$isAdminUser && !in_array($currentPage, $allowedPages, true)) {
    // 1. HOSPITAL OWNER / ADMIN-ONLY PAGES
    $ownerOnlyPages = [
        'staff_permissions.php',
        'staff.php',
        'settings.php',
        'backup.php',
        'restore.php',
        'ai_training_dashboard.php',
        'ai_logs.php',
        'charges.php'
    ];

    if (in_array($currentPage, $ownerOnlyPages, true)) {
        $_SESSION['flash_error'] = "Access Restricted: Administrative owner privileges required for " . htmlspecialchars($currentPage);
        header("Location: dashboard.php");
        exit;
    }

    // 2. GRANULAR PERMISSION ENFORCEMENT
    if ($currentPage === 'history.php' && !hasPermission($conn, 'can_view_files')) {
        $_SESSION['flash_error'] = "Access Restricted: You have Upload-Only authorization. File viewing is restricted.";
        header("Location: dashboard.php");
        exit;
    }

    if (in_array($currentPage, ['appointments.php', 'index.php'], true) && !hasPermission($conn, 'can_manage_appointments')) {
        $_SESSION['flash_error'] = "Access Restricted: Appointment reception access is restricted on your account.";
        header("Location: dashboard.php");
        exit;
    }

    $staffRoleLower = strtolower((string)($_SESSION['staff_role'] ?? ''));
    $isClinicalStaff = (
        strpos($staffRoleLower, 'doctor') !== false
        || strpos($staffRoleLower, 'nurse') !== false
        || strpos($staffRoleLower, 'physician') !== false
        || strpos($staffRoleLower, 'consultant') !== false
        || strpos($staffRoleLower, 'pharm') !== false
    );
    if ($currentPage === 'queue.php' && !hasPermission($conn, 'can_assign_tokens') && !hasPermission($conn, 'can_manage_appointments') && !hasPermission($conn, 'can_view_patients') && !hasPermission($conn, 'can_consult_online') && !$isClinicalStaff) {
        $_SESSION['flash_error'] = "Access Restricted: Live pipeline triage is restricted on your account.";
        header("Location: dashboard.php");
        exit;
    }

    if ($currentPage === 'doctor_slots.php' && !$isClinicalStaff && !hasPermission($conn, 'can_manage_appointments')) {
        $_SESSION['flash_error'] = "Access Restricted: You do not have permission to view doctor schedules.";
        header("Location: dashboard.php");
        exit;
    }

    if ($currentPage === 'patients.php' && !hasPermission($conn, 'can_view_patients') && !hasPermission($conn, 'can_upload')) {
        $_SESSION['flash_error'] = "Access Restricted: You do not have permission to access the patient directory.";
        header("Location: dashboard.php");
        exit;
    }

    if ($currentPage === 'patient_profile.php' && !hasPermission($conn, 'can_view_patients') && !hasPermission($conn, 'can_upload') && !hasPermission($conn, 'can_view_files')) {
        $_SESSION['flash_error'] = "Access Restricted: Patient profile access is not authorized on your account.";
        header("Location: dashboard.php");
        exit;
    }

    if ($currentPage === 'online_consult.php' && !hasPermission($conn, 'can_consult_online')) {
        $_SESSION['flash_error'] = "Access Restricted: Online consultation terminal is restricted on your account.";
        header("Location: dashboard.php");
        exit;
    }
}
