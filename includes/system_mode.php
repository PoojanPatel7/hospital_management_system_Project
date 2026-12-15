<?php
/**
 * CarePulse OS — Dual System Mode Controller
 * - 'client'  -> Clean clinical Hospital Management System (AI & Academic Lab hidden)
 * - 'college' -> Final Year Academic / AI Exhibition Mode (Bhooma AI, Biometrics, AI Lab active)
 * Security: GET query parameters never mutate mode; switching to 'college' requires PIN verification against system_state.college_pin_hash.
 */

if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    session_start();
}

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
 * Reads current system mode ('client' or 'college') without mutating DB on GET.
 */
function getSystemMode($dbConn = null) {
    global $conn;
    $c = $dbConn ?: (isset($conn) ? $conn : null);

    // 1. Database is authoritative source of truth
    if ($c) {
        ensureSystemModeColumn($c);
        try {
            $res = $c->query("SELECT system_mode FROM system_state WHERE id = 1 LIMIT 1");
            if ($res && $row = $res->fetch_assoc()) {
                $dbMode = $row['system_mode'] ?? 'client';
                if (in_array($dbMode, ['client', 'college'], true)) {
                    $_SESSION['system_mode'] = $dbMode;
                    return $dbMode;
                }
            }
        } catch (\Throwable $e) {}
    }

    // 2. Session fallback
    if (!empty($_SESSION['system_mode']) && in_array($_SESSION['system_mode'], ['client', 'college'], true)) {
        return $_SESSION['system_mode'];
    }

    // 3. Persistent Cookie fallback
    if (!empty($_COOKIE['hms_system_mode']) && in_array($_COOKIE['hms_system_mode'], ['client', 'college'], true)) {
        $_SESSION['system_mode'] = $_COOKIE['hms_system_mode'];
        return $_SESSION['system_mode'];
    }

    $_SESSION['system_mode'] = 'client';
    return 'client';
}

function isAiModeEnabled($dbConn = null) {
    return getSystemMode($dbConn) === 'college';
}

function isClientMode($dbConn = null) {
    return getSystemMode($dbConn) === 'client';
}

function isCollegePinRequired($dbConn = null, int $hospitalId = 1): bool {
    global $conn;
    $c = $dbConn ?: (isset($conn) ? $conn : null);
    if ($c && function_exists('cp_get_setting')) {
        $val = cp_get_setting($c, $hospitalId, 'force_pin_on_college_switch', '1');
        return $val !== '0';
    }
    return true;
}

/**
 * Sets system mode ('client' or 'college').
 * Enforces PIN verification against hashed system_state.college_pin_hash when activating 'college' mode.
 */
function setSystemMode($targetMode, $dbConn = null, $pin = null) {
    global $conn;
    $c = $dbConn ?: (isset($conn) ? $conn : null);
    $reqMode = in_array(strtolower(trim((string)$targetMode)), ['college', 'ai', 'academic'], true) ? 'college' : 'client';

    if ($reqMode === 'college' && $c) {
        $hid = (int)($_SESSION['hospital_id'] ?? 1);
        if (isCollegePinRequired($c, $hid > 0 ? $hid : 1)) {
            $providedPin = trim((string)($pin ?? ''));
            if ($providedPin === '') {
                return false;
            }
            $storedHash = '';
            try {
                $pRes = $c->query("SELECT college_pin_hash FROM system_state WHERE id = 1 LIMIT 1");
                if ($pRes && ($pRow = $pRes->fetch_assoc())) {
                    $storedHash = (string)($pRow['college_pin_hash'] ?? '');
                }
            } catch (\Throwable $e) {}

            if ($storedHash !== '') {
                if (!password_verify($providedPin, $storedHash)) {
                    return false;
                }
            } else {
                // Safe default PIN check only if column hasn't been seeded yet
                if (!hash_equals('9009', $providedPin)) {
                    return false;
                }
            }
        }
    }

    $_SESSION['system_mode'] = $reqMode;
    if (php_sapi_name() !== 'cli' && !headers_sent()) {
        @setcookie('hms_system_mode', $reqMode, [
            'expires' => time() + (86400 * 60),
            'path' => '/',
            'httponly' => false,
            'samesite' => 'Lax'
        ]);
    }
    if ($c) {
        ensureSystemModeColumn($c);
        $stmt = $c->prepare("UPDATE system_state SET system_mode = ? WHERE id = 1");
        if ($stmt) {
            $stmt->bind_param("s", $reqMode);
            $stmt->execute();
            $stmt->close();
        }
        if (function_exists('cp_audit_log')) {
            cp_audit_log($c, 'system_mode_changed', 'system_state', '1', "Switched mode to '$reqMode'");
        }
    }
    return $reqMode;
}
