<?php
/**
 * CarePulse OS — Database Connection, Session Init & Core Helpers
 * Runtime DDL and BLOB backfill are extracted to migrations/001 & migrations/002
 * and execute only when system_state.schema_version < 2.
 */

$cpEnvPath = __DIR__ . '/config/env.php';
$cpEnv = is_file($cpEnvPath) ? (array)require $cpEnvPath : [];

// Global Timezone: Indian Standard Time (IST +05:30)
date_default_timezone_set((string)($cpEnv['timezone'] ?? 'Asia/Kolkata'));

// Auto-detect environment: Localhost (XAMPP) vs Production
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$hostClean = explode(':', $httpHost)[0];
$isPrivateIp = (filter_var($hostClean, FILTER_VALIDATE_IP) !== false)
    && (filter_var($hostClean, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);

$isLocal = (
    php_sapi_name() === 'cli' ||
    PHP_OS_FAMILY === 'Windows' ||
    strpos(__DIR__, 'xampp') !== false ||
    $hostClean === 'localhost' ||
    $hostClean === '127.0.0.1' ||
    $hostClean === '::1' ||
    $isPrivateIp ||
    str_ends_with($hostClean, '.local') ||
    str_ends_with($hostClean, '.test') ||
    str_ends_with($hostClean, '.lan')
);

if ($isLocal) {
    $dbCfg    = $cpEnv['db']['local'] ?? [];
    $host     = (string)($dbCfg['host'] ?? (getenv('CP_DB_HOST') ?: 'localhost'));
    $user     = (string)($dbCfg['user'] ?? (getenv('CP_DB_USER') ?: 'root'));
    $password = (string)($dbCfg['password'] ?? (getenv('CP_DB_PASS') !== false ? getenv('CP_DB_PASS') : ''));
    $dbname   = (string)($dbCfg['name'] ?? (getenv('CP_DB_NAME') ?: 'hospital_db'));
    $port     = (int)($dbCfg['port'] ?? (getenv('CP_DB_PORT') ?: 3306));

    $conn = @new mysqli($host, $user, $password, '', $port);
    if ($conn && !$conn->connect_error) {
        $safeDb = str_replace('`', '', $dbname);
        @$conn->query("CREATE DATABASE IF NOT EXISTS `$safeDb`");
        @$conn->close();
    }
    $conn = @new mysqli($host, $user, $password, $dbname, $port);
} else {
    $dbCfg    = $cpEnv['db']['production'] ?? [];
    $host     = (string)($dbCfg['host'] ?: getenv('CP_PROD_DB_HOST') ?: '');
    $user     = (string)($dbCfg['user'] ?: getenv('CP_PROD_DB_USER') ?: '');
    $password = (string)($dbCfg['password'] ?: getenv('CP_PROD_DB_PASS') ?: '');
    $dbname   = (string)($dbCfg['name'] ?: getenv('CP_PROD_DB_NAME') ?: '');
    $port     = (int)($dbCfg['port'] ?: (getenv('CP_PROD_DB_PORT') ?: 3306));

    if ($host === '' || $user === '' || $dbname === '') {
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Production database configuration is missing. Copy config/env.example.php to config/env.php.'
        ]);
        exit;
    }

    $conn = @new mysqli($host, $user, $password, $dbname, $port);
}

if (!$conn || $conn->connect_error) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => $isLocal
            ? ('Database connection failed: ' . ($conn ? $conn->connect_error : 'Unknown error'))
            : 'Database connection unavailable.'
    ]);
    exit;
}

@$conn->query("SET time_zone = '+05:30'");
$conn->set_charset("utf8mb4");

// Auto start session if not started with persistent mobile-friendly cookie parameters
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    ini_set('session.gc_maxlifetime', 60 * 60 * 24 * 30); // 30 days
    ini_set('session.cookie_lifetime', 60 * 60 * 24 * 30); // 30 days
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
} elseif (session_status() === PHP_SESSION_NONE && php_sapi_name() === 'cli') {
    // Allow CLI scripts to populate $_SESSION safely if needed
    if (!isset($_SESSION)) {
        $_SESSION = [];
    }
}

// Fast version-gated migration check (1 PK query once schema_version == 2)
$cpSchemaVer = 0;
try {
    $cpVerRes = $conn->query("SELECT schema_version FROM system_state WHERE id = 1 LIMIT 1");
    if ($cpVerRes && ($cpVerRow = $cpVerRes->fetch_assoc())) {
        $cpSchemaVer = (int)$cpVerRow['schema_version'];
    }
} catch (Throwable $e) {
    $cpSchemaVer = 0;
}
if ($cpSchemaVer < 2) {
    require_once __DIR__ . '/migrations/runner.php';
    cp_run_migrations($conn, $cpEnv);
}

function jsonResponse($data) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    $flags = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0;
    $encoded = json_encode($data, $flags);
    if ($encoded === false) {
        $encoded = json_encode([
            'status' => 'error',
            'message' => 'JSON serialization failed: ' . json_last_error_msg()
        ]);
    }
    echo $encoded;
    exit;
}

function checkStaffPermission($conn, $staffId, $permissionKey) {
    $sid = (int)$staffId;
    if ($sid <= 0) return false;

    $stmt = $conn->prepare("SELECT permission_value FROM staff_permissions WHERE staff_id = ? AND permission_key = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("is", $sid, $permissionKey);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row !== null) {
            return (bool)$row['permission_value'];
        }
    }

    // Smart fallback if staff permissions have not been saved yet in database
    $stfStmt = $conn->prepare("SELECT role FROM staff WHERE id = ? LIMIT 1");
    if ($stfStmt) {
        $stfStmt->bind_param("i", $sid);
        $stfStmt->execute();
        $sData = $stfStmt->get_result()->fetch_assoc();
        $stfStmt->close();
        if ($sData) {
            $roleLower = strtolower($sData['role'] ?? '');
            if (strpos($roleLower, 'upload') !== false) {
                return in_array($permissionKey, ['can_upload'], true);
            }
            if (strpos($roleLower, 'view') !== false && strpos($roleLower, 'upload') === false) {
                return in_array($permissionKey, ['can_view_files', 'can_view_patients'], true);
            }
            if (strpos($roleLower, 'reception') !== false || strpos($roleLower, 'front desk') !== false) {
                return in_array($permissionKey, ['can_upload', 'can_view_patients', 'can_manage_appointments', 'can_assign_tokens', 'can_generate_qr'], true);
            }
            if (strpos($roleLower, 'doctor') !== false || strpos($roleLower, 'physician') !== false || strpos($roleLower, 'rmo') !== false) {
                return in_array($permissionKey, ['can_upload', 'can_view_files', 'can_edit_files', 'can_delete_files', 'can_view_patients', 'can_download_pdf', 'can_consult_online'], true);
            }
            if (strpos($roleLower, 'lab') !== false || strpos($roleLower, 'tech') !== false || strpos($roleLower, 'radiolog') !== false) {
                return in_array($permissionKey, ['can_upload', 'can_view_files'], true);
            }
            return in_array($permissionKey, ['can_upload', 'can_view_files', 'can_view_patients'], true);
        }
    }
    return false;
}

function generateUUIDv4() {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
