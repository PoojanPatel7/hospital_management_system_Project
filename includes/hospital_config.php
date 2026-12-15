<?php
/**
 * Single source of truth for Hospital metadata & UI helpers.
 * Hydrates dynamically from `hospitals` table and custom logo streaming.
 */
if (!defined('CP_HOSPITAL_LOADED')) {
    define('CP_HOSPITAL_LOADED', true);

    define('CP_HOSPITAL_SHORT_NAME', 'BHOOMA');
    define('CP_HOSPITAL_SUBTITLE', 'Medicare Hospital & I.C.U.');
    define('CP_PLATFORM_NAME', 'CarePulse OS');

    function cp_load_hospital_profile($conn = null, $hospitalId = 1) {
        $hId = max(1, (int)$hospitalId);
        $defaults = [
            'id'                => $hId,
            'name'              => $_SESSION['hospital_name'] ?? 'Bhooma Medicare Hospital & I.C.U.',
            'full_name'         => $_SESSION['hospital_name'] ?? 'Bhooma Medicare Hospital & I.C.U.',
            'city'              => 'Palanpur, Gujarat',
            'address'           => '',
            'phone'             => '+91 98201 12345',
            'helpline_display'  => '+91 98201 12345',
            'helpline_tel'      => '+919820112345',
            'emergency_hotline' => '108',
            'emergency_dial'    => '108',
            'email'             => 'care@bhoomamedicare.local',
            'opd_hours'         => 'Mon - Sat, 09:00 AM - 08:00 PM',
            'emergency_hours'   => '24/7 Emergency & I.C.U.',
            'tagline'           => '',
            'registration_no'   => '',
            'gst_no'            => '',
            'logo_url'          => 'images/Logo.png',
            'has_custom_logo'   => false,
            'profile_confirmed' => false,
        ];
        if (!$conn || !($conn instanceof mysqli)) {
            return $defaults;
        }
        try {
            $stmt = @$conn->prepare("SELECT id, name, city, address, email, phone, opd_hours, emergency_hours, profile_confirmed, logo_path, (logo_data IS NOT NULL AND LENGTH(logo_data) > 0) AS has_logo_blob, tagline, registration_no, gst_no FROM hospitals WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $hId);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($row) {
                    if (!empty($row['name'])) {
                        $defaults['name'] = $row['name'];
                        $defaults['full_name'] = $row['name'];
                    }
                    $dbConfirmed = false;
                    foreach (['city' => 'city', 'address' => 'address', 'email' => 'email', 'phone' => 'helpline_display', 'opd_hours' => 'opd_hours', 'emergency_hours' => 'emergency_hours', 'tagline' => 'tagline', 'registration_no' => 'registration_no', 'gst_no' => 'gst_no'] as $col => $key) {
                        if (!empty(trim((string)($row[$col] ?? '')))) {
                            $defaults[$key] = trim((string)$row[$col]);
                            $dbConfirmed = true;
                        }
                    }
                    $defaults['phone'] = $defaults['helpline_display'];
                    if (!empty($defaults['helpline_display'])) {
                        $digits = preg_replace('/[^\d+]/', '', $defaults['helpline_display']);
                        if ($digits !== '') $defaults['helpline_tel'] = $digits;
                    }
                    if (!empty($row['has_logo_blob'])) {
                        $defaults['logo_url'] = 'api/file.php?hospital_logo=' . $hId;
                        $defaults['has_custom_logo'] = true;
                    } elseif (!empty($row['logo_path'])) {
                        $defaults['logo_url'] = $row['logo_path'];
                        $defaults['has_custom_logo'] = true;
                    }
                    $defaults['profile_confirmed'] = !empty($row['profile_confirmed']) || $dbConfirmed;
                }
            }
        } catch (Throwable $e) {
            // Safe fallback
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
    define('CP_HOSPITAL_TAGLINE', $_cpProfile['tagline']);
    define('CP_HOSPITAL_REG_NO', $_cpProfile['registration_no']);
    define('CP_HOSPITAL_GST_NO', $_cpProfile['gst_no']);
    define('CP_HOSPITAL_LOGO', $_cpProfile['logo_url']);
    define('CP_HOSPITAL_PROFILE_CONFIRMED', !empty($_cpProfile['profile_confirmed']));
    unset($_cpProfile);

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
            if ($s = @$conn->prepare("SELECT COUNT(*) AS c FROM doctors WHERE hospital_id = ? OR hospital_id IS NULL")) {
                $s->bind_param("i", $hId);
                $s->execute();
                if ($row = $s->get_result()->fetch_assoc()) $counts['doctors'] = (int)$row['c'];
                $s->close();
            }
            if ($s = @$conn->prepare("SELECT COUNT(*) AS c FROM departments WHERE (hospital_id = ? OR hospital_id IS NULL) AND COALESCE(is_active, 1) = 1")) {
                $s->bind_param("i", $hId);
                $s->execute();
                if ($row = $s->get_result()->fetch_assoc()) $counts['departments'] = (int)$row['c'];
                $s->close();
            }
            if ($res = @$conn->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Available' THEN 1 ELSE 0 END) AS avail, SUM(CASE WHEN type='ICU' THEN 1 ELSE 0 END) AS icu FROM beds")) {
                if ($row = $res->fetch_assoc()) {
                    $counts['beds_total'] = (int)($row['total'] ?? 0);
                    $counts['beds_available'] = (int)($row['avail'] ?? 0);
                    $counts['beds_icu'] = (int)($row['icu'] ?? 0);
                }
            }
        } catch (Throwable $e) {
            // Safe fallback
        }
        return $counts;
    }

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
