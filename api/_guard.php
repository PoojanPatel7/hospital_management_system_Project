<?php
/**
 * CarePulse OS — Centralized API Security, CSRF, Auth, RBAC, Audit & Settings Guard
 */

require_once __DIR__ . '/../db.php';

if (!function_exists('cp_json_input')) {
    function cp_json_input(): array {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $raw = @file_get_contents('php://input');
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $cached = $decoded;
                return $cached;
            }
        }
        $cached = [];
        return $cached;
    }
}

if (!function_exists('cp_csrf_token')) {
    function cp_csrf_token(): string {
        if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
            @session_start();
        }
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('cp_verify_csrf')) {
    function cp_verify_csrf(bool $exitOnFailure = true): bool {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return true;
        }

        $expected = cp_csrf_token();
        $provided = '';

        if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $provided = trim((string)$_SERVER['HTTP_X_CSRF_TOKEN']);
        } elseif (!empty($_POST['csrf_token'])) {
            $provided = trim((string)$_POST['csrf_token']);
        } else {
            $json = cp_json_input();
            if (!empty($json['csrf_token'])) {
                $provided = trim((string)$json['csrf_token']);
            }
        }

        $valid = ($provided !== '' && hash_equals($expected, $provided));
        if (!$valid && $exitOnFailure) {
            http_response_code(403);
            jsonResponse([
                'status' => 'error',
                'csrf_error' => true,
                'message' => 'Security token missing or expired (CSRF). Please refresh the page and retry.'
            ]);
        }
        return $valid;
    }
}

if (!function_exists('cp_current_hospital_id')) {
    function cp_current_hospital_id(): int {
        return (int)($_SESSION['hospital_id'] ?? 0);
    }
}

if (!function_exists('cp_current_staff_id')) {
    function cp_current_staff_id(): int {
        return (int)($_SESSION['staff_id'] ?? 0);
    }
}

if (!function_exists('cp_is_admin')) {
    function cp_is_admin(): bool {
        if (cp_current_hospital_id() <= 0) {
            return false;
        }
        $isStaffUser = (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'staff') || isset($_SESSION['staff_id']);
        $isStaffAdmin = $isStaffUser && (
            !empty($_SESSION['is_admin'])
            || (isset($_SESSION['staff_role']) && (
                strtolower((string)$_SESSION['staff_role']) === 'system administrator'
                || strpos(strtolower((string)$_SESSION['staff_role']), 'admin') !== false
            ))
        );
        return (!$isStaffUser && isset($_SESSION['hospital_id'])) || $isStaffAdmin;
    }
}

if (!function_exists('cp_current_actor')) {
    function cp_current_actor(): array {
        $hid = cp_current_hospital_id();
        if (cp_is_admin()) {
            $staffId = cp_current_staff_id();
            $name = (string)($_SESSION['username'] ?? $_SESSION['user_full_name'] ?? 'Administrator');
            return [
                'type' => $staffId > 0 ? 'staff' : 'admin',
                'id' => $staffId > 0 ? $staffId : ($hid > 0 ? $hid : null),
                'name' => $name,
                'hospital_id' => $hid,
                'is_admin' => true,
            ];
        }
        if (cp_current_staff_id() > 0) {
            return [
                'type' => 'staff',
                'id' => cp_current_staff_id(),
                'name' => (string)($_SESSION['staff_name'] ?? $_SESSION['user_full_name'] ?? 'Staff'),
                'hospital_id' => $hid,
                'is_admin' => false,
            ];
        }
        return [
            'type' => 'public',
            'id' => null,
            'name' => 'Public Visitor',
            'hospital_id' => $hid,
            'is_admin' => false,
        ];
    }
}

if (!function_exists('cp_invalidate_current_session')) {
    function cp_invalidate_current_session(): void {
        $_SESSION = [];
        if (php_sapi_name() !== 'cli' && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            @setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_destroy();
        }
    }
}

if (!function_exists('cp_require_auth')) {
    function cp_require_auth(bool $verifySessionDb = true): array {
        global $conn;
        $hid = cp_current_hospital_id();
        if ($hid <= 0) {
            http_response_code(401);
            jsonResponse([
                'status' => 'error',
                'auth_required' => true,
                'message' => 'Authentication required. Please sign in.'
            ]);
        }

        $isAdmin = cp_is_admin();
        $staffId = cp_current_staff_id();

        if ($verifySessionDb && isset($conn) && $conn instanceof mysqli) {
            if ($staffId > 0) {
                $stmt = $conn->prepare("SELECT hospital_id, status, account_status, session_version, first_name, last_name, role, department FROM staff WHERE id = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param("i", $staffId);
                    $stmt->execute();
                    $stf = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    $dbVer = (int)($stf['session_version'] ?? 1);
                    $sessVer = isset($_SESSION['session_version']) ? (int)$_SESSION['session_version'] : ($dbVer > 1 ? 0 : 1);

                    if (
                        !$stf
                        || (int)$stf['hospital_id'] !== $hid
                        || ($stf['status'] ?? '') === 'Inactive'
                        || in_array(strtolower((string)($stf['account_status'] ?? '')), ['blocked', 'suspended'], true)
                        || $sessVer !== $dbVer
                    ) {
                        cp_invalidate_current_session();
                        http_response_code(401);
                        jsonResponse([
                            'status' => 'error',
                            'auth_required' => true,
                            'message' => 'Your session is no longer active. Please sign in again.'
                        ]);
                    }
                    $_SESSION['session_version'] = $dbVer;
                }
            } else {
                $stmt = $conn->prepare("SELECT id, username, name, session_version FROM hospitals WHERE id = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param("i", $hid);
                    $stmt->execute();
                    $hRow = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    $dbVer = (int)($hRow['session_version'] ?? 1);
                    $sessVer = isset($_SESSION['session_version']) ? (int)$_SESSION['session_version'] : ($dbVer > 1 ? 0 : 1);

                    if (!$hRow || $sessVer !== $dbVer) {
                        cp_invalidate_current_session();
                        http_response_code(401);
                        jsonResponse([
                            'status' => 'error',
                            'auth_required' => true,
                            'message' => 'Your session has expired or was signed out remotely. Please sign in again.'
                        ]);
                    }
                    $_SESSION['session_version'] = $dbVer;
                }
            }
        }

        return [
            'hospital_id' => $hid,
            'is_admin' => $isAdmin,
            'staff_id' => $staffId,
            'actor' => cp_current_actor(),
        ];
    }
}

if (!function_exists('cp_require_admin')) {
    function cp_require_admin(): array {
        $auth = cp_require_auth();
        if (empty($auth['is_admin'])) {
            http_response_code(403);
            jsonResponse([
                'status' => 'error',
                'message' => 'Access denied. Administrator privileges required.'
            ]);
        }
        return $auth;
    }
}

if (!function_exists('cp_require_permission')) {
    function cp_require_permission(string $permissionKey, ?string $message = null): array {
        global $conn;
        $auth = cp_require_auth();
        if (!empty($auth['is_admin'])) {
            return $auth;
        }
        $sid = (int)$auth['staff_id'];
        if ($sid <= 0 || !checkStaffPermission($conn, $sid, $permissionKey)) {
            http_response_code(403);
            jsonResponse([
                'status' => 'error',
                'permission_required' => $permissionKey,
                'message' => $message ?: "Permission denied: '$permissionKey' is required."
            ]);
        }
        return $auth;
    }
}

if (!function_exists('cp_require_any_permission')) {
    function cp_require_any_permission(array $permissionKeys, ?string $message = null): array {
        global $conn;
        $auth = cp_require_auth();
        if (!empty($auth['is_admin'])) {
            return $auth;
        }
        $sid = (int)$auth['staff_id'];
        if ($sid > 0) {
            foreach ($permissionKeys as $key) {
                if (checkStaffPermission($conn, $sid, (string)$key)) {
                    return $auth;
                }
            }
        }
        http_response_code(403);
        jsonResponse([
            'status' => 'error',
            'permission_required' => implode('|', $permissionKeys),
            'message' => $message ?: 'Permission denied for this operation.'
        ]);
    }
}

if (!function_exists('cp_audit_log')) {
    function cp_audit_log(
        mysqli $conn,
        string $eventType,
        ?string $targetType = null,
        ?string $targetId = null,
        ?string $details = null,
        ?int $hospitalId = null
    ): void {
        try {
            $actor = cp_current_actor();
            $hid = $hospitalId ?? ($actor['hospital_id'] > 0 ? $actor['hospital_id'] : 1);
            $actorType = $actor['type'];
            $actorId = $actor['id'];
            $actorName = substr($actor['name'], 0, 150);
            $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            $stmt = $conn->prepare("INSERT INTO security_audit_log (hospital_id, actor_type, actor_id, actor_name, event_type, target_type, target_id, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param(
                    "isisssssss",
                    $hid,
                    $actorType,
                    $actorId,
                    $actorName,
                    $eventType,
                    $targetType,
                    $targetId,
                    $details,
                    $ip,
                    $ua
                );
                $stmt->execute();
                $stmt->close();
            }
        } catch (Throwable $e) {
            error_log('cp_audit_log warning: ' . $e->getMessage());
        }
    }
}

if (!function_exists('cp_get_setting')) {
    function cp_get_setting(mysqli $conn, int $hospitalId, string $key, ?string $default = null): ?string {
        try {
            $stmt = $conn->prepare("SELECT setting_value FROM hospital_settings WHERE hospital_id = ? AND setting_key = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("is", $hospitalId, $key);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($row !== null && $row['setting_value'] !== null) {
                    return (string)$row['setting_value'];
                }
            }
        } catch (Throwable $e) {
            return $default;
        }
        return $default;
    }
}

if (!function_exists('cp_get_settings_group')) {
    function cp_get_settings_group(mysqli $conn, int $hospitalId, ?string $group = null): array {
        $out = [];
        try {
            if ($group !== null && $group !== '') {
                $stmt = $conn->prepare("SELECT setting_key, setting_value FROM hospital_settings WHERE hospital_id = ? AND setting_group = ?");
                if ($stmt) {
                    $stmt->bind_param("is", $hospitalId, $group);
                }
            } else {
                $stmt = $conn->prepare("SELECT setting_key, setting_value FROM hospital_settings WHERE hospital_id = ?");
                if ($stmt) {
                    $stmt->bind_param("i", $hospitalId);
                }
            }
            if (!empty($stmt)) {
                $stmt->execute();
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) {
                    $out[$r['setting_key']] = $r['setting_value'];
                }
                $stmt->close();
            }
        } catch (Throwable $e) {
            return [];
        }
        return $out;
    }
}

if (!function_exists('cp_set_setting')) {
    function cp_set_setting(mysqli $conn, int $hospitalId, string $key, ?string $value, string $group = 'general', ?string $updatedBy = null): bool {
        try {
            $actor = cp_current_actor();
            $by = substr((string)($updatedBy ?: $actor['name']), 0, 100);
            $stmt = $conn->prepare("INSERT INTO hospital_settings (hospital_id, setting_key, setting_value, setting_group, updated_by) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_by = VALUES(updated_by)");
            if (!$stmt) return false;
            $stmt->bind_param("issss", $hospitalId, $key, $value, $group, $by);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('cp_safe_redirect_path')) {
    function cp_safe_redirect_path(?string $path, string $fallback = 'dashboard.php'): string {
        $p = trim((string)$path);
        if ($p === '') return $fallback;
        // Reject scheme, protocol-relative, newlines, backslashes, or traversal
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+\-.]*:/', $p) || str_starts_with($p, '//') || strpbrk($p, "\r\n\\") !== false || strpos($p, '..') !== false) {
            return $fallback;
        }
        $clean = ltrim($p, '/');
        if (!preg_match('/^[a-zA-Z0-9_\-\.]+\.php(\?[a-zA-Z0-9_\-=&%+.]+)?$/', $clean)) {
            return $fallback;
        }
        return $clean;
    }
}
