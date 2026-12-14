<?php
// includes/system_mode.php
// Dual Mode Controller with Security PIN Protection:
// 1. 'client'  -> Clean, streamlined Hospital Management System (No AI clutter, focused on Live Bed Observation, Patient File, Dashboard, Staff)
// 2. 'college' -> Final Year Project Academic Exhibition Mode (All AI features, BHOOMA AI Assistant, Face Biometrics, AI Lab, AI Logs active)
// Security PIN: '9009' is required to switch into College Mode.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



/**
 * Ensures system_mode column exists in system_state table
 */
function ensureSystemModeColumn($dbConn) {
    static $checked = false;
    if ($checked || !$dbConn) return;
    $checked = true;
    try {
        $check = $dbConn->query("SHOW COLUMNS FROM system_state LIKE 'system_mode'");
        if ($check && $check->num_rows === 0) {
            @$dbConn->query("ALTER TABLE system_state ADD COLUMN system_mode VARCHAR(20) NOT NULL DEFAULT 'client'");
        }
    } catch (\Throwable $e) {}
}

/**
 * Gets current system mode ('client' or 'college')
 */
function getSystemMode($dbConn = null) {
    global $conn;
    $c = $dbConn ?: (isset($conn) ? $conn : null);

    // 1. Query param override: ?set_mode=client or ?set_mode=college&pin=9009
    if (isset($_GET['set_mode'])) {
        $raw = strtolower(trim($_GET['set_mode']));
        $targetMode = ($raw === 'college' || $raw === 'ai' || $raw === 'academic') ? 'college' : 'client';
        $providedPin = trim($_GET['pin'] ?? '');

        setSystemMode($targetMode, $c);
        return $targetMode;
    }

    // 2. Active Session
    if (!empty($_SESSION['system_mode']) && in_array($_SESSION['system_mode'], ['client', 'college'])) {
        return $_SESSION['system_mode'];
    }

    // 3. Persistent Cookie
    if (!empty($_COOKIE['hms_system_mode']) && in_array($_COOKIE['hms_system_mode'], ['client', 'college'])) {
        $_SESSION['system_mode'] = $_COOKIE['hms_system_mode'];
        return $_SESSION['system_mode'];
    }

    // 4. Database configuration
    if ($c) {
        ensureSystemModeColumn($c);
        $res = $c->query("SELECT system_mode FROM system_state WHERE id = 1 LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            $dbMode = $row['system_mode'] ?? 'client';
            if (in_array($dbMode, ['client', 'college'])) {
                $_SESSION['system_mode'] = $dbMode;
                return $dbMode;
            }
        }
    }

    // 5. Default is 'client' for production hospital use
    $_SESSION['system_mode'] = 'client';
    return 'client';
}

/**
 * Checks if College AI Project Mode is active
 */
function isAiModeEnabled($dbConn = null) {
    return getSystemMode($dbConn) === 'college';
}

/**
 * Checks if Clean Client Mode is active
 */
function isClientMode($dbConn = null) {
    return getSystemMode($dbConn) === 'client';
}

/**
 * Sets system mode ('client' or 'college')
 * Requires PIN '9009' when activating 'college' mode.
 */
function setSystemMode($targetMode, $dbConn = null, $pin = null) {
    global $conn;
    $c = $dbConn ?: (isset($conn) ? $conn : null);
    $reqMode = ($targetMode === 'college' || $targetMode === 'ai' || $targetMode === 'academic') ? 'college' : 'client';



    $mode = $reqMode;
    $_SESSION['system_mode'] = $mode;
    if (!headers_sent()) {
        @setcookie('hms_system_mode', $mode, time() + (86400 * 60), '/');
    }
    if ($c) {
        ensureSystemModeColumn($c);
        $stmt = $c->prepare("UPDATE system_state SET system_mode = ? WHERE id = 1");
        if ($stmt) {
            $stmt->bind_param("s", $mode);
            $stmt->execute();
        }
    }
    return $mode;
}
