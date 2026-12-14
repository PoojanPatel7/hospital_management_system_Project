<?php
/**
 * Single source of truth for Bhooma Medicare Hospital metadata & UI helpers.
 * Prevents contradictory phone numbers, counts, or unverified claims across views.
 */
if (!defined('CP_HOSPITAL_LOADED')) {
    define('CP_HOSPITAL_LOADED', true);

    define('CP_HOSPITAL_SHORT_NAME', 'BHOOMA');
    define('CP_HOSPITAL_SUBTITLE', 'Medicare Hospital & I.C.U.');
    define('CP_PLATFORM_NAME', 'CarePulse OS');

    // Hydrate institutional metadata from `hospitals` table when columns exist; mark fallbacks unconfirmed.
    function cp_load_hospital_profile($conn = null, $hospitalId = 1) {
        $defaults = [
            'full_name' => $_SESSION['hospital_name'] ?? 'Bhooma Medicare Hospital & I.C.U.',
            'city' => 'Palanpur, Gujarat',
            'address' => '',
            'helpline_display' => '+91 98201 12345',
            'helpline_tel' => '+919820112345',
            'emergency_hotline' => '108',
            'emergency_dial' => '108',
            'email' => 'care@bhoomamedicare.local',
            'opd_hours' => 'Mon - Sat, 09:00 AM - 08:00 PM',
            'emergency_hours' => '24/7 Emergency & I.C.U.',
            'profile_confirmed' => false,
        ];
        if (!$conn) {
            return $defaults;
        }
        try {
            $cols = [];
            if ($colRes = @$conn->query("SHOW COLUMNS FROM hospitals")) {
                while ($c = $colRes->fetch_assoc()) {
                    $cols[] = $c['Field'];
                }
            }
            $hId = max(1, (int)$hospitalId);
            if ($res = @$conn->query("SELECT * FROM hospitals WHERE id = $hId LIMIT 1")) {
                if ($row = $res->fetch_assoc()) {
                    if (!empty($row['name'])) $defaults['full_name'] = $row['name'];
                    $dbConfirmed = false;
                    foreach (['city' => 'city', 'address' => 'address', 'email' => 'email', 'phone' => 'helpline_display', 'opd_hours' => 'opd_hours', 'emergency_hours' => 'emergency_hours'] as $col => $key) {
                        if (in_array($col, $cols, true) && !empty(trim((string)($row[$col] ?? '')))) {
                            $defaults[$key] = trim((string)$row[$col]);
                            $dbConfirmed = true;
                        }
                    }
                    if (!empty($defaults['helpline_display'])) {
                        $digits = preg_replace('/[^\d+]/', '', $defaults['helpline_display']);
                        if ($digits !== '') $defaults['helpline_tel'] = $digits;
                    }
                    if (in_array('profile_confirmed', $cols, true)) {
                        $defaults['profile_confirmed'] = !empty($row['profile_confirmed']);
                    } else {
                        $defaults['profile_confirmed'] = $dbConfirmed;
                    }
                }
            }
        } catch (Throwable $e) {
            // Leave pending-confirmation defaults when schema omits optional institutional columns
        }
        return $defaults;
    }

    $_cpProfile = cp_load_hospital_profile(isset($conn) ? $conn : null, (int)($_SESSION['hospital_id'] ?? 1));
    define('CP_HOSPITAL_FULL_NAME', $_cpProfile['full_name']);
    define('CP_HOSPITAL_CITY', $_cpProfile['city']);
    define('CP_HOSPITAL_ADDRESS', $_cpProfile['address']);
    define('CP_HELPLINE_DISPLAY', $_cpProfile['helpline_display']);
    define('CP_HELPLINE_TEL', $_cpProfile['helpline_tel']);
    define('CP_EMERGENCY_HOTLINE', $_cpProfile['emergency_hotline']);
    define('CP_EMERGENCY_DIAL', $_cpProfile['emergency_dial']);
    define('CP_HOSPITAL_EMAIL', $_cpProfile['email']);
    define('CP_OPD_HOURS', $_cpProfile['opd_hours']);
    define('CP_EMERGENCY_HOURS', $_cpProfile['emergency_hours']);
    define('CP_HOSPITAL_PROFILE_CONFIRMED', !empty($_cpProfile['profile_confirmed']));
    unset($_cpProfile);

    /**
     * Fetch verified live counts from MariaDB so institutional pages never display hardcoded fake metrics.
     */
    function cp_get_live_hospital_counts($conn, $hospitalId = 1) {
        $counts = [
            'doctors' => null,
            'departments' => null,
            'beds_total' => null,
            'beds_available' => null,
            'beds_icu' => null,
        ];
        if (!$conn) {
            return $counts;
        }
        try {
            $hId = (int)$hospitalId;
            if ($res = @$conn->query("SELECT COUNT(*) AS c FROM doctors WHERE hospital_id = $hId OR hospital_id IS NULL")) {
                if ($row = $res->fetch_assoc()) $counts['doctors'] = (int)$row['c'];
            }
            if ($res = @$conn->query("SELECT COUNT(*) AS c FROM departments WHERE hospital_id = $hId OR hospital_id IS NULL")) {
                if ($row = $res->fetch_assoc()) $counts['departments'] = (int)$row['c'];
            }
            if ($res = @$conn->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Available' THEN 1 ELSE 0 END) AS avail, SUM(CASE WHEN type='ICU' THEN 1 ELSE 0 END) AS icu FROM beds")) {
                if ($row = $res->fetch_assoc()) {
                    $counts['beds_total'] = (int)($row['total'] ?? 0);
                    $counts['beds_available'] = (int)($row['avail'] ?? 0);
                    $counts['beds_icu'] = (int)($row['icu'] ?? 0);
                }
            }
        } catch (Throwable $e) {
            // Safe fallback when public schema differs
        }
        return $counts;
    }

    /**
     * Deterministic two-letter initials helper for staff/patient avatars (no third-party avatar URLs).
     */
    function cp_initials($name, $fallback = 'BM') {
        $clean = trim(preg_replace('/^(Dr\.?|Mr\.?|Mrs\.?|Ms\.?)\s+/i', '', (string)$name));
        if ($clean === '') return $fallback;
        $parts = preg_split('/\s+/', $clean);
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }
        return strtoupper(substr($clean, 0, 2));
    }
}
