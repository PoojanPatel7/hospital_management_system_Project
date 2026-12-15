<?php
/**
 * Migration 001 — CarePulse OS Baseline Schema & Directory Setup
 * Safe, idempotent baseline extracted out of db.php so per-request DDL no longer executes on every page load.
 */

if (!function_exists('cp_mig_table_exists')) {
    function cp_mig_table_exists(mysqli $conn, string $table): bool {
        $safe = $conn->real_escape_string($table);
        $res = @$conn->query("SHOW TABLES LIKE '$safe'");
        return $res && $res->num_rows > 0;
    }

    function cp_mig_column_exists(mysqli $conn, string $table, string $column): bool {
        $safeT = str_replace('`', '', $table);
        $safeC = $conn->real_escape_string($column);
        $res = @$conn->query("SHOW COLUMNS FROM `$safeT` LIKE '$safeC'");
        return $res && $res->num_rows > 0;
    }

    function cp_mig_add_col_safe(mysqli $conn, string $table, string $column, string $definition): void {
        if (!cp_mig_table_exists($conn, $table)) {
            return;
        }
        if (!cp_mig_column_exists($conn, $table, $column)) {
            $safeT = str_replace('`', '', $table);
            $safeC = str_replace('`', '', $column);
            @$conn->query("ALTER TABLE `$safeT` ADD COLUMN `$safeC` $definition");
        }
    }

    function cp_mig_ensure_index(mysqli $conn, string $table, string $indexName, string $indexSql): void {
        if (!cp_mig_table_exists($conn, $table)) {
            return;
        }
        try {
            $safeT = str_replace('`', '', $table);
            $safeIdx = $conn->real_escape_string($indexName);
            $res = $conn->query("SHOW INDEX FROM `$safeT` WHERE Key_name = '$safeIdx'");
            if (!$res || $res->num_rows === 0) {
                $conn->query("ALTER TABLE `$safeT` ADD $indexSql");
            }
        } catch (Throwable $e) {
            error_log("Index migration notice ($table.$indexName): " . $e->getMessage());
        }
    }
}

return static function (mysqli $conn, array $env = []): void {
    $rootDir = dirname(__DIR__);

    // Core base tables (if deploying onto an empty DB)
    @$conn->query("CREATE TABLE IF NOT EXISTS system_state (
        id INT PRIMARY KEY,
        line_running TINYINT(1) NOT NULL DEFAULT 1,
        online_booking_enabled TINYINT(1) NOT NULL DEFAULT 1,
        system_mode VARCHAR(20) NOT NULL DEFAULT 'college'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    @$conn->query("INSERT IGNORE INTO system_state (id, line_running, online_booking_enabled, system_mode) VALUES (1, 1, 1, 'college')");

    @$conn->query("CREATE TABLE IF NOT EXISTS hospitals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        username VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS departments (
        id VARCHAR(100) PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        icon VARCHAR(50) DEFAULT 'fa-stethoscope',
        hospital_id INT DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS patients (
        id VARCHAR(50) PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(50) DEFAULT NULL,
        dob DATE DEFAULT NULL,
        medical_history TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS doctors (
        id VARCHAR(50) PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        specialty VARCHAR(150) DEFAULT NULL,
        department_id VARCHAR(100) DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'Available',
        hospital_id INT DEFAULT NULL,
        phone VARCHAR(50) DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id VARCHAR(50) DEFAULT NULL,
        doctor_id VARCHAR(50) DEFAULT NULL,
        type VARCHAR(50) DEFAULT NULL,
        date DATE DEFAULT NULL,
        slot VARCHAR(20) DEFAULT NULL,
        symptoms TEXT DEFAULT NULL,
        allergies TEXT DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'Waiting',
        stage INT DEFAULT NULL,
        bed_number VARCHAR(50) DEFAULT NULL,
        doctor_notes TEXT DEFAULT NULL,
        token_number INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS beds (
        id VARCHAR(50) PRIMARY KEY,
        ward VARCHAR(100) DEFAULT NULL,
        patient_id VARCHAR(50) DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'Available',
        admission_date DATETIME DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        hospital_id INT DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS patient_files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id VARCHAR(50) NOT NULL,
        appointment_id INT DEFAULT NULL,
        file_path VARCHAR(255) NOT NULL,
        file_type VARCHAR(100) DEFAULT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Patients & patient_files additional columns
    cp_mig_add_col_safe($conn, 'patients', 'gender', 'VARCHAR(20) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patients', 'blood_group', 'VARCHAR(10) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patients', 'age', 'VARCHAR(20) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patients', 'emergency_contact_name', 'VARCHAR(255) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patients', 'emergency_contact_phone', 'VARCHAR(50) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patients', 'hospital_id', 'INT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patients', 'qr_token', 'VARCHAR(255) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patients', 'qr_generated_at', 'DATETIME DEFAULT NULL');

    cp_mig_add_col_safe($conn, 'patient_files', 'file_data', 'LONGBLOB DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'file_name', 'VARCHAR(255) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'mime_type', 'VARCHAR(100) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'file_size', 'INT DEFAULT 0');
    cp_mig_add_col_safe($conn, 'patient_files', 'description', 'TEXT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'category', "VARCHAR(50) DEFAULT 'Other'");
    cp_mig_add_col_safe($conn, 'patient_files', 'highlight', 'VARCHAR(255) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'tags', 'VARCHAR(500) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'uploaded_by_id', 'INT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'uploaded_by_name', 'VARCHAR(200) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'patient_files', 'thumbnail_path', 'VARCHAR(255) DEFAULT NULL');

    // Doctor categories & schedules
    @$conn->query("CREATE TABLE IF NOT EXISTS doctor_categories (
        doctor_id VARCHAR(50) NOT NULL,
        department_id VARCHAR(100) NOT NULL,
        PRIMARY KEY (doctor_id, department_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS doctor_day_schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        doctor_id VARCHAR(50) NOT NULL,
        day_of_week VARCHAR(20) NOT NULL,
        is_available TINYINT(1) DEFAULT 1,
        start_time VARCHAR(10) DEFAULT '09:00 AM',
        end_time VARCHAR(10) DEFAULT '05:00 PM',
        duration_minutes INT DEFAULT 30,
        break_start VARCHAR(10) DEFAULT NULL,
        break_end VARCHAR(10) DEFAULT NULL,
        custom_slots TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY doc_day (doctor_id, day_of_week),
        KEY (doctor_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    cp_mig_add_col_safe($conn, 'doctors', 'hospital_id', 'INT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'doctors', 'phone', 'VARCHAR(50) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'appointments', 'hospital_id', 'INT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'appointments', 'booking_type', "VARCHAR(20) DEFAULT 'walk-in'");
    cp_mig_add_col_safe($conn, 'appointments', 'booking_ref', 'VARCHAR(50) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'appointments', 'token_assigned_at', 'DATETIME DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'appointments', 'token_assigned_by', 'INT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'beds', 'hospital_id', 'INT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'departments', 'hospital_id', 'INT DEFAULT NULL');

    @$conn->query("INSERT IGNORE INTO doctor_categories (doctor_id, department_id) SELECT id, department_id FROM doctors WHERE department_id IS NOT NULL");

    // Staff & Attendance
    @$conn->query("CREATE TABLE IF NOT EXISTS staff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        staff_code VARCHAR(50) NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(150) DEFAULT NULL,
        phone VARCHAR(50) DEFAULT NULL,
        role VARCHAR(100) NOT NULL,
        department VARCHAR(100) NOT NULL,
        gender VARCHAR(20) DEFAULT 'Female',
        date_of_birth DATE DEFAULT NULL,
        joining_date DATE DEFAULT NULL,
        shift VARCHAR(50) DEFAULT 'Morning (08:00 - 16:00)',
        status VARCHAR(50) DEFAULT 'Active',
        qualification VARCHAR(255) DEFAULT NULL,
        salary DECIMAL(10,2) DEFAULT 0.00,
        blood_group VARCHAR(10) DEFAULT NULL,
        emergency_contact VARCHAR(100) DEFAULT NULL,
        address TEXT DEFAULT NULL,
        is_user TINYINT(1) DEFAULT 0,
        username VARCHAR(100) DEFAULT NULL,
        password VARCHAR(255) DEFAULT NULL,
        avatar VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_hospital (hospital_id),
        UNIQUE KEY idx_hosp_code (hospital_id, staff_code),
        UNIQUE KEY idx_staff_user (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    cp_mig_add_col_safe($conn, 'staff', 'face_descriptor', 'TEXT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'staff', 'account_status', "VARCHAR(20) DEFAULT 'Active'");
    cp_mig_add_col_safe($conn, 'staff', 'plain_password', "VARCHAR(100) DEFAULT NULL");

    @$conn->query("CREATE TABLE IF NOT EXISTS staff_attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        staff_id INT NOT NULL,
        date DATE NOT NULL,
        status ENUM('Present', 'Absent', 'Late', 'Half Day', 'On Leave') NOT NULL DEFAULT 'Present',
        check_in_time TIME DEFAULT NULL,
        check_out_time TIME DEFAULT NULL,
        working_hours DECIMAL(4,2) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        marked_by VARCHAR(100) DEFAULT 'Admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_hosp_date (hospital_id, date),
        UNIQUE KEY unique_staff_day (staff_id, date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    cp_mig_add_col_safe($conn, 'staff_attendance', 'selfie_verified', 'TINYINT(1) DEFAULT 0');
    cp_mig_add_col_safe($conn, 'staff_attendance', 'location_verified', 'TINYINT(1) DEFAULT 0');
    cp_mig_add_col_safe($conn, 'staff_attendance', 'check_in_lat', 'DECIMAL(10, 8) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'staff_attendance', 'check_in_lng', 'DECIMAL(11, 8) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'staff_attendance', 'check_in_method', "VARCHAR(20) DEFAULT 'manual'");
    cp_mig_add_col_safe($conn, 'staff_attendance', 'face_confidence', 'DECIMAL(5, 4) DEFAULT NULL');

    // AI tables
    @$conn->query("CREATE TABLE IF NOT EXISTS ai_conversations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        user_type ENUM('admin', 'staff') NOT NULL DEFAULT 'admin',
        user_id VARCHAR(100) NOT NULL,
        user_role VARCHAR(100) DEFAULT 'Admin',
        title VARCHAR(255) DEFAULT 'New Chat',
        model_used VARCHAR(100) DEFAULT 'qwen3:4b',
        page_context VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_hospital_user (hospital_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS ai_chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        conversation_id INT NOT NULL,
        role ENUM('user', 'assistant', 'system') NOT NULL,
        content TEXT NOT NULL,
        tokens_used INT DEFAULT 0,
        sql_executed TEXT DEFAULT NULL,
        response_time_ms INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE,
        KEY idx_conversation (conversation_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS ai_pending_actions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        conversation_id INT NOT NULL,
        message_id INT NOT NULL,
        hospital_id INT NOT NULL,
        action_type ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
        target_table VARCHAR(100) NOT NULL,
        description TEXT NOT NULL,
        sql_query TEXT NOT NULL,
        sql_params TEXT DEFAULT NULL,
        validation_data TEXT DEFAULT NULL,
        status ENUM('pending', 'confirmed', 'cancelled', 'expired', 'executed', 'failed') DEFAULT 'pending',
        confirmed_at TIMESTAMP NULL,
        executed_at TIMESTAMP NULL,
        error_message TEXT DEFAULT NULL,
        expires_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_status (status),
        KEY idx_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS ai_action_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        user_id VARCHAR(100) NOT NULL,
        user_role VARCHAR(100) NOT NULL,
        action_id INT DEFAULT NULL,
        action_type VARCHAR(20) NOT NULL,
        target_table VARCHAR(100) NOT NULL,
        sql_executed TEXT NOT NULL,
        rows_affected INT DEFAULT 0,
        success TINYINT(1) DEFAULT 1,
        error_message TEXT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_hospital (hospital_id),
        KEY idx_user (user_id),
        KEY idx_date (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS ai_config (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL UNIQUE,
        enabled TINYINT(1) DEFAULT 1,
        provider VARCHAR(32) DEFAULT 'ollama',
        model_name VARCHAR(100) DEFAULT 'hms-ai:latest',
        medical_model VARCHAR(100) DEFAULT NULL,
        ollama_url VARCHAR(255) DEFAULT 'http://localhost:11434',
        api_key TEXT DEFAULT NULL,
        hybrid_privacy_mode TINYINT(1) DEFAULT 1,
        max_tokens INT DEFAULT 1200,
        temperature DECIMAL(3,2) DEFAULT 0.20,
        context_window INT DEFAULT 4096,
        rate_limit_per_minute INT DEFAULT 30,
        allowed_tables TEXT DEFAULT NULL,
        system_prompt_override TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    cp_mig_add_col_safe($conn, 'ai_config', 'provider', "VARCHAR(32) DEFAULT 'ollama'");
    cp_mig_add_col_safe($conn, 'ai_config', 'medical_model', 'VARCHAR(100) DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'ai_config', 'api_key', 'TEXT DEFAULT NULL');
    cp_mig_add_col_safe($conn, 'ai_config', 'hybrid_privacy_mode', 'TINYINT(1) DEFAULT 1');

    // RBAC, Geofence, Audit, Consultations, Charges, Observations, Images
    @$conn->query("CREATE TABLE IF NOT EXISTS staff_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        permission_key VARCHAR(50) NOT NULL,
        permission_value TINYINT(1) DEFAULT 0,
        granted_by INT DEFAULT NULL,
        granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_staff_perm (staff_id, permission_key),
        FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS hospital_geofence (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        latitude DECIMAL(10, 8) NOT NULL,
        longitude DECIMAL(11, 8) NOT NULL,
        radius_meters INT DEFAULT 100,
        name VARCHAR(100) DEFAULT 'Main Building',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS file_audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        patient_id VARCHAR(50) NOT NULL,
        file_id INT DEFAULT NULL,
        action ENUM('upload', 'view', 'edit', 'delete', 'download') NOT NULL,
        staff_id INT NOT NULL,
        staff_name VARCHAR(200) NOT NULL,
        details TEXT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_patient (patient_id),
        KEY idx_staff (staff_id),
        KEY idx_date (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS online_consultations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        patient_id VARCHAR(50) NOT NULL,
        doctor_id VARCHAR(50) NOT NULL,
        appointment_id INT DEFAULT NULL,
        status ENUM('initiated', 'in_progress', 'completed', 'cancelled') DEFAULT 'initiated',
        diagnosis TEXT DEFAULT NULL,
        prescription_notes TEXT DEFAULT NULL,
        doctor_notes TEXT DEFAULT NULL,
        consultation_fee DECIMAL(10, 2) DEFAULT 0.00,
        fee_status ENUM('pending', 'paid', 'waived') DEFAULT 'pending',
        started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        KEY idx_patient (patient_id),
        KEY idx_doctor (doctor_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS consultation_charges (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT NOT NULL,
        charge_type VARCHAR(100) NOT NULL,
        charge_name VARCHAR(255) NOT NULL,
        amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_hospital (hospital_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS bed_observations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        hospital_id INT DEFAULT 1,
        bed_number VARCHAR(50) NOT NULL,
        patient_id VARCHAR(50) NOT NULL,
        appointment_id INT DEFAULT NULL,
        observed_at DATETIME NOT NULL,
        observation_hour VARCHAR(50) DEFAULT NULL,
        vital_pulse VARCHAR(30) DEFAULT NULL,
        vital_bp VARCHAR(30) DEFAULT NULL,
        vital_spo2 VARCHAR(30) DEFAULT NULL,
        vital_temp VARCHAR(30) DEFAULT NULL,
        vital_resp VARCHAR(30) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        recorded_by_id INT DEFAULT NULL,
        recorded_by_name VARCHAR(150) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_bed (bed_number),
        KEY idx_pat (patient_id),
        KEY idx_hosp (hospital_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS bed_observation_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        observation_id INT NOT NULL,
        bed_number VARCHAR(50) NOT NULL,
        patient_id VARCHAR(50) NOT NULL,
        appointment_id INT DEFAULT NULL,
        title VARCHAR(255) DEFAULT 'Monitor Image',
        image_path VARCHAR(255) NOT NULL,
        thumbnail_path VARCHAR(255) DEFAULT NULL,
        mime_type VARCHAR(100) DEFAULT 'image/jpeg',
        file_size INT DEFAULT 0,
        captured_at DATETIME NOT NULL,
        patient_file_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_obs (observation_id),
        KEY idx_bed (bed_number),
        KEY idx_pat (patient_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @$conn->query("CREATE TABLE IF NOT EXISTS images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id VARCHAR(50) NOT NULL,
        appointment_id INT DEFAULT NULL,
        image_name VARCHAR(255) NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        thumbnail_path VARCHAR(255) DEFAULT NULL,
        image_type VARCHAR(100) NOT NULL,
        type VARCHAR(100) DEFAULT 'Prescription',
        file_size INT DEFAULT 0,
        source VARCHAR(50) DEFAULT 'device',
        image_data LONGBLOB DEFAULT NULL,
        patient_file_id INT DEFAULT NULL,
        uploaded_by_id INT DEFAULT NULL,
        uploaded_by_name VARCHAR(150) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_patient (patient_id),
        KEY idx_appointment (appointment_id),
        KEY idx_type (type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Ensure upload directories exist
    $dirs = [
        $rootDir . '/uploads/patients',
        $rootDir . '/uploads/staff_avatars',
        $rootDir . '/uploads/bed_monitors',
        $rootDir . '/uploads/hospital_logos',
    ];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    // Backfill NULL hospital_id records only if an existing hospital exists
    $hRes = @$conn->query("SELECT id FROM hospitals ORDER BY id ASC LIMIT 1");
    $firstHospId = 1;
    if ($hRes && $hRow = $hRes->fetch_assoc()) {
        $firstHospId = (int)$hRow['id'];
        @$conn->query("UPDATE patients SET hospital_id = $firstHospId WHERE hospital_id IS NULL OR hospital_id = 0");
        @$conn->query("UPDATE doctors SET hospital_id = $firstHospId WHERE hospital_id IS NULL OR hospital_id = 0");
        @$conn->query("UPDATE appointments SET hospital_id = $firstHospId WHERE hospital_id IS NULL OR hospital_id = 0");
        @$conn->query("UPDATE beds SET hospital_id = $firstHospId WHERE hospital_id IS NULL OR hospital_id = 0");
        @$conn->query("UPDATE departments SET hospital_id = $firstHospId WHERE hospital_id IS NULL OR hospital_id = 0");
    }

    // Seed default consultation charges only if empty
    $ccCheck = @$conn->query("SELECT COUNT(*) AS c FROM consultation_charges");
    if ($ccCheck && ($ccRow = $ccCheck->fetch_assoc()) && (int)$ccRow['c'] === 0) {
        $defaultCharges = [
            ['online_consultation', 'Online Consultation Fee', 500.00],
            ['online_follow_up', 'Online Follow-up Fee', 300.00],
            ['general_opd', 'General OPD Consultation', 200.00],
            ['specialist', 'Specialist Consultation', 800.00],
            ['report_download', 'Medical Record PDF Download', 0.00]
        ];
        $ccStmt = $conn->prepare("INSERT INTO consultation_charges (hospital_id, charge_type, charge_name, amount) VALUES (?, ?, ?, ?)");
        if ($ccStmt) {
            foreach ($defaultCharges as $ch) {
                $ccStmt->bind_param("issd", $firstHospId, $ch[0], $ch[1], $ch[2]);
                $ccStmt->execute();
            }
            $ccStmt->close();
        }
    }
};
