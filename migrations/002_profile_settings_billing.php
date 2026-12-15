<?php
/**
 * Migration 002 — Profile, Unified Settings Control Center, Security Hardening, and Invoicing
 */

return static function (mysqli $conn, array $env = []): void {
    // 1. Hospitals profile, branding, and session invalidation columns
    cp_mig_add_col_safe($conn, 'hospitals', 'city', 'VARCHAR(120) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'address', 'TEXT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'email', 'VARCHAR(150) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'phone', 'VARCHAR(50) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'opd_hours', 'VARCHAR(120) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'emergency_hours', 'VARCHAR(120) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'profile_confirmed', 'TINYINT(1) DEFAULT 0');
    cp_mig_add_col_safe($conn, 'hospitals', 'logo_path', 'VARCHAR(255) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'logo_data', 'LONGBLOB DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'logo_mime', 'VARCHAR(100) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'tagline', 'VARCHAR(255) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'registration_no', 'VARCHAR(120) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'gst_no', 'VARCHAR(50) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'hospitals', 'session_version', 'INT NOT NULL DEFAULT 1');

    // 2. Staff binary avatar + session invalidation columns (fixes missing columns referenced by api/file.php)
    cp_mig_add_col_safe($conn, 'staff', 'avatar_data', 'LONGBLOB DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'staff', 'avatar_mime', 'VARCHAR(100) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'staff', 'session_version', 'INT NOT NULL DEFAULT 1');

    // 3. Departments active/ordering columns
    cp_mig_add_col_safe($conn, 'departments', 'is_active', 'TINYINT(1) NOT NULL DEFAULT 1');
    cp_mig_add_col_safe($conn, 'departments', 'sort_order', 'INT NOT NULL DEFAULT 0');

    // 4. Appointments channel & fee tracking
    cp_mig_add_col_safe($conn, 'appointments', 'consultation_channel', "ENUM('in_person','online') NOT NULL DEFAULT 'in_person'");
    cp_mig_add_col_safe($conn, 'appointments', 'consultation_fee', 'DECIMAL(10,2) DEFAULT NULL');

    // 5. System state schema versioning + College Mode PIN hash + Public booking switches
    cp_mig_add_col_safe($conn, 'system_state', 'schema_version', 'INT NOT NULL DEFAULT 0');
    cp_mig_add_col_safe($conn, 'system_state', 'college_pin_hash', 'VARCHAR(255) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'system_state', 'allow_public_captcha', 'TINYINT(1) NOT NULL DEFAULT 1');
    cp_mig_add_col_safe($conn, 'system_state', 'booking_closed_message', 'VARCHAR(255) DEFAULT NULL');

    // Seed default College Mode PIN hash ONLY if unset
    $ssRes = @$conn->query("SELECT id, college_pin_hash FROM system_state WHERE id = 1");
    if ($ssRes && ($ssRow = $ssRes->fetch_assoc())) {
        if (empty($ssRow['college_pin_hash'])) {
            $defaultPin = (string)($env['default_college_pin'] ?? '9009');
            if ($defaultPin === '') {
                $defaultPin = '9009';
            }
            $pinHash = password_hash($defaultPin, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE system_state SET college_pin_hash = ? WHERE id = 1");
            if ($stmt) {
                $stmt->bind_param("s", $pinHash);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    // 6. Key-value hospital settings store
    @$conn->query("CREATE TABLE IF NOT EXISTS hospital_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        setting_key VARCHAR(100) NOT NULL,
        setting_value LONGTEXT DEFAULT NULL,
        setting_group VARCHAR(50) NOT NULL DEFAULT 'general',
        updated_by VARCHAR(100) DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_hosp_key (hospital_id, setting_key),
        KEY idx_group (hospital_id, setting_group)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 7. Per-user UI & personal preferences store
    @$conn->query("CREATE TABLE IF NOT EXISTS user_preferences (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        user_type ENUM('admin', 'staff') NOT NULL,
        user_id INT NOT NULL,
        pref_key VARCHAR(100) NOT NULL,
        pref_value TEXT DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_user_pref (user_type, user_id, pref_key),
        KEY idx_hosp_user (hospital_id, user_type, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 8. Unified security & configuration audit log
    @$conn->query("CREATE TABLE IF NOT EXISTS security_audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        actor_type ENUM('admin', 'staff', 'public', 'system') NOT NULL DEFAULT 'system',
        actor_id INT DEFAULT NULL,
        actor_name VARCHAR(150) NOT NULL DEFAULT 'System',
        event_type VARCHAR(80) NOT NULL,
        target_type VARCHAR(60) DEFAULT NULL,
        target_id VARCHAR(100) DEFAULT NULL,
        details TEXT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        user_agent VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_hosp_date (hospital_id, created_at),
        KEY idx_event (event_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 9. Unified billing invoices & itemized lines
    @$conn->query("CREATE TABLE IF NOT EXISTS invoices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        invoice_number VARCHAR(50) NOT NULL,
        patient_id VARCHAR(50) NOT NULL,
        appointment_id INT DEFAULT NULL,
        bed_number VARCHAR(50) DEFAULT NULL,
        invoice_type ENUM('opd', 'online', 'ipd_discharge', 'procedure') NOT NULL DEFAULT 'opd',
        subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        discount_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        tax_percent DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
        tax_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        paid_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        payment_status ENUM('unpaid', 'partial', 'paid', 'waived') NOT NULL DEFAULT 'unpaid',
        payment_method VARCHAR(50) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        created_by VARCHAR(150) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_hosp_inv_no (hospital_id, invoice_number),
        KEY idx_patient (patient_id),
        KEY idx_appt (appointment_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS invoice_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        invoice_id INT NOT NULL,
        charge_id INT DEFAULT NULL,
        description VARCHAR(255) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        line_total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
        KEY idx_invoice (invoice_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 10. Seed default hospital_settings for all existing hospitals
    $defaultSettings = [
        'booking_slot_lead_minutes'       => ['15', 'appointments'],
        'booking_max_days_ahead'          => ['14', 'appointments'],
        'booking_same_day_cutoff'         => ['21:00', 'appointments'],
        'auto_reset_queue_midnight'       => ['0', 'appointments'],
        'tv_refresh_seconds'              => ['15', 'appointments'],
        'tv_show_patient_name'            => ['1', 'appointments'],
        'allow_public_captcha'            => ['1', 'appointments'],
        'booking_closed_message'          => ['Online booking is temporarily paused. Please contact Reception for walk-in tokens.', 'appointments'],
        'pdf_footer_text'                 => ['This is a computer-generated clinical summary. Valid for hospital clinical reference.', 'billing'],
        'pdf_show_qr'                     => ['1', 'billing'],
        'pdf_show_signature_line'         => ['1', 'billing'],
        'invoice_prefix'                  => ['INV', 'billing'],
        'currency_symbol'                 => ['INR', 'billing'],
        'tax_percent'                     => ['0', 'billing'],
        'default_geofence_lat'            => ['23.02250000', 'attendance'],
        'default_geofence_lng'            => ['72.57140000', 'attendance'],
        'default_geofence_radius'         => ['200', 'attendance'],
        'selfie_match_threshold'          => ['0.50', 'attendance'],
        'selfie_checkout_min_seconds'     => ['600', 'attendance'],
        'selfie_halfday_seconds'          => ['14400', 'attendance'],
        'shift_grace_minutes'             => ['15', 'attendance'],
        'force_pin_on_college_switch'     => ['1', 'security'],
        'require_staff_face_for_sensitive'=> ['0', 'security'],
        'hide_plaintext_passwords'        => ['1', 'security'],
        'session_idle_timeout_minutes'    => ['0', 'security'],
    ];

    $hospIds = [];
    $hRes = @$conn->query("SELECT id FROM hospitals");
    if ($hRes) {
        while ($hr = $hRes->fetch_assoc()) {
            $hospIds[] = (int)$hr['id'];
        }
    }
    if (empty($hospIds)) {
        $hospIds = [1];
    }

    $seedStmt = $conn->prepare("INSERT IGNORE INTO hospital_settings (hospital_id, setting_key, setting_value, setting_group, updated_by) VALUES (?, ?, ?, ?, 'migration_002')");
    if ($seedStmt) {
        foreach ($hospIds as $hid) {
            foreach ($defaultSettings as $key => $meta) {
                $val = $meta[0];
                $grp = $meta[1];
                $seedStmt->bind_param("isss", $hid, $key, $val, $grp);
                $seedStmt->execute();
            }
        }
        $seedStmt->close();
    }

    // Backfill geofence row for hospital if hospital_geofence is empty
    $gfCheck = @$conn->query("SELECT COUNT(*) AS c FROM hospital_geofence");
    if ($gfCheck && ($gfRow = $gfCheck->fetch_assoc()) && (int)$gfRow['c'] === 0) {
        $gfStmt = $conn->prepare("INSERT INTO hospital_geofence (hospital_id, latitude, longitude, radius_meters, name) VALUES (?, 23.02250000, 72.57140000, 200, 'Main Building')");
        if ($gfStmt) {
            $firstHid = $hospIds[0];
            $gfStmt->bind_param("i", $firstHid);
            $gfStmt->execute();
            $gfStmt->close();
        }
    }

    // Helpful secondary indexes for dashboard/queue/profile performance
    cp_mig_ensure_index($conn, 'appointments', 'idx_hosp_date_status', 'INDEX idx_hosp_date_status (hospital_id, date, status)');
    cp_mig_ensure_index($conn, 'patients', 'idx_hosp_phone', 'INDEX idx_hosp_phone (hospital_id, phone)');

    // Mark schema_version = 2
    @$conn->query("UPDATE system_state SET schema_version = 2 WHERE id = 1");
};
