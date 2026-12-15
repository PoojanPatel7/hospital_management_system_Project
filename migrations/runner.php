<?php
/**
 * CarePulse OS — Idempotent Migration Runner
 * Executes once when system_state.schema_version < CP_TARGET_SCHEMA_VERSION,
 * or directly via CLI: php migrations/runner.php
 */

define('CP_TARGET_SCHEMA_VERSION', 2);

if (!function_exists('cp_get_current_schema_version')) {
    function cp_get_current_schema_version(mysqli $conn): int {
        try {
            $tRes = $conn->query("SHOW TABLES LIKE 'system_state'");
            if (!$tRes || $tRes->num_rows === 0) {
                return 0;
            }
            $cRes = $conn->query("SHOW COLUMNS FROM `system_state` LIKE 'schema_version'");
            if (!$cRes || $cRes->num_rows === 0) {
                return 1; // baseline v3 exists without schema_version column
            }
            $vRes = $conn->query("SELECT schema_version FROM system_state WHERE id = 1 LIMIT 1");
            if ($vRes && ($row = $vRes->fetch_assoc())) {
                return (int)$row['schema_version'];
            }
        } catch (Throwable $e) {
            return 0;
        }
        return 0;
    }

    function cp_run_migrations(mysqli $conn, array $env = []): int {
        $current = cp_get_current_schema_version($conn);
        if ($current >= CP_TARGET_SCHEMA_VERSION) {
            return $current;
        }

        $m001 = require __DIR__ . '/001_baseline_v3.php';
        if (is_callable($m001)) {
            $m001($conn, $env);
        }

        if ($current < 2) {
            $m002 = require __DIR__ . '/002_profile_settings_billing.php';
            if (is_callable($m002)) {
                $m002($conn, $env);
            }
        }

        return cp_get_current_schema_version($conn);
    }
}

// Allow direct CLI execution for manual setup / CI verification
if (php_sapi_name() === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once dirname(__DIR__) . '/db.php';
    $finalVersion = cp_run_migrations($conn, $cpEnv ?? []);
    echo "CarePulse OS schema_version is now v{$finalVersion}" . PHP_EOL;
}
