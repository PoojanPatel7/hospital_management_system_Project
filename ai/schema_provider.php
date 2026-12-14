<?php
// ai/schema_provider.php
// Dynamic Live MySQL Schema Introspector + Complete 29-Table Relationship Provider

require_once __DIR__ . '/system_knowledge.php';

/**
 * Returns the canonical list of all 29 table relationships in hospital_db.
 */
function getAllTableRelationships() {
    return [
        ['from' => 'patients.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Multi-tenant isolation of patient records per hospital'],
        ['from' => 'departments.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital clinical departments'],
        ['from' => 'doctors.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital physician directory'],
        ['from' => 'doctors.department_id', 'to' => 'departments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Legacy/primary department FK (nullable; primary link uses doctor_categories)'],
        ['from' => 'doctor_categories.doctor_id', 'to' => 'doctors.id', 'type' => 'MANY_TO_MANY', 'desc' => 'Junction linking doctors to specialties/departments'],
        ['from' => 'doctor_categories.department_id', 'to' => 'departments.id', 'type' => 'MANY_TO_MANY', 'desc' => 'Junction linking departments to assigned doctors'],
        ['from' => 'doctor_day_schedules.doctor_id', 'to' => 'doctors.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Weekly day-wise working hours, breaks, and custom slots'],
        ['from' => 'doctor_slots.doctor_id', 'to' => 'doctors.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Configured consultation time slots for a doctor'],
        ['from' => 'beds.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital bed inventory (ICU/OPD/Ward)'],
        ['from' => 'beds.patient_id', 'to' => 'patients.id', 'type' => 'ONE_TO_ONE', 'desc' => 'Currently admitted inpatient occupying the bed (NULL when Available)'],
        ['from' => 'appointments.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital isolation for appointments'],
        ['from' => 'appointments.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Patient booked or checked into the appointment'],
        ['from' => 'appointments.doctor_id', 'to' => 'doctors.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Consulting doctor assigned to the appointment'],
        ['from' => 'appointments.bed_number', 'to' => 'beds.bed_number', 'type' => 'MANY_TO_ONE', 'desc' => 'Assigned inpatient bed when admitted at Stage 5'],
        ['from' => 'diagnoses.appointment_id', 'to' => 'appointments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Clinical diagnosis recorded during consultation'],
        ['from' => 'prescriptions.appointment_id', 'to' => 'appointments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Prescribed medicines, dosage, frequency, and duration'],
        ['from' => 'timeline_events.appointment_id', 'to' => 'appointments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Chronological audit event for an appointment'],
        ['from' => 'timeline_events.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Chronological patient journey milestone'],
        ['from' => 'patient_files.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Medical reports, lab PDFs, and scans belonging to patient'],
        ['from' => 'patient_files.appointment_id', 'to' => 'appointments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Visit/consultation during which file was uploaded'],
        ['from' => 'images.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Prescription/clinical image linked to patient'],
        ['from' => 'images.appointment_id', 'to' => 'appointments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Appointment linked to uploaded clinical image'],
        ['from' => 'images.patient_file_id', 'to' => 'patient_files.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Optional binary vault file link in patient_files'],
        ['from' => 'bed_observations.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital isolation for nursing vitals'],
        ['from' => 'bed_observations.bed_number', 'to' => 'beds.bed_number', 'type' => 'MANY_TO_ONE', 'desc' => 'Bed where hourly vital signs were recorded'],
        ['from' => 'bed_observations.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Inpatient whose BP, Pulse, SpO2, Temp, Resp were recorded'],
        ['from' => 'bed_observations.appointment_id', 'to' => 'appointments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Admission appointment associated with observation'],
        ['from' => 'bed_observation_images.observation_id', 'to' => 'bed_observations.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Monitor/ECG photo attached to a specific vital observation'],
        ['from' => 'bed_observation_images.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Patient shown on bedside monitor image'],
        ['from' => 'bed_observation_images.patient_file_id', 'to' => 'patient_files.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Synced file record in patient_files vault'],
        ['from' => 'online_consultations.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital isolation for telemedicine sessions'],
        ['from' => 'online_consultations.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Remote patient in telemedicine session'],
        ['from' => 'online_consultations.doctor_id', 'to' => 'doctors.id / staff.staff_code', 'type' => 'MANY_TO_ONE', 'desc' => 'Consulting doctor/RMO conducting virtual consultation'],
        ['from' => 'online_consultations.appointment_id', 'to' => 'appointments.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Optional linked appointment'],
        ['from' => 'consultation_charges.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital OPD, specialist, and telemedicine fee catalog'],
        ['from' => 'file_audit_log.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital HIPAA file access audit trail'],
        ['from' => 'file_audit_log.patient_id', 'to' => 'patients.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Patient whose medical file was accessed'],
        ['from' => 'file_audit_log.file_id', 'to' => 'patient_files.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Medical file viewed/uploaded/downloaded/deleted'],
        ['from' => 'file_audit_log.staff_id', 'to' => 'staff.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Staff member who performed the file action'],
        ['from' => 'staff.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital workforce directory'],
        ['from' => 'staff_attendance.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Hospital daily attendance tracking'],
        ['from' => 'staff_attendance.staff_id', 'to' => 'staff.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Staff member linked to attendance & face/GPS check-in'],
        ['from' => 'staff_permissions.staff_id', 'to' => 'staff.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Granular module RBAC permissions per staff member'],
        ['from' => 'hospital_geofence.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'GPS campus geofence coordinates and radius'],
        ['from' => 'ai_conversations.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'AI chat session isolated by hospital'],
        ['from' => 'ai_chat_messages.conversation_id', 'to' => 'ai_conversations.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Individual user/assistant messages and executed SQL'],
        ['from' => 'ai_pending_actions.conversation_id', 'to' => 'ai_conversations.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Two-step confirmed database write action'],
        ['from' => 'ai_action_log.hospital_id', 'to' => 'hospitals.id', 'type' => 'MANY_TO_ONE', 'desc' => 'Immutable audit log of AI-executed mutations'],
        ['from' => 'ai_config.hospital_id', 'to' => 'hospitals.id', 'type' => 'ONE_TO_ONE', 'desc' => 'Per-hospital AI model and rate-limit configuration']
    ];
}

define('SCHEMA_CACHE_FILE', __DIR__ . '/schema_cache.json');
define('SCHEMA_CACHE_TTL_SECONDS', 600);

function invalidateSchemaCache() {
    if (file_exists(SCHEMA_CACHE_FILE)) {
        @unlink(SCHEMA_CACHE_FILE);
    }
}

function getCachedLiveTables($conn) {
    static $memCache = null;
    if ($memCache !== null) return $memCache;

    if (file_exists(SCHEMA_CACHE_FILE)) {
        $age = time() - (int)@filemtime(SCHEMA_CACHE_FILE);
        if ($age >= 0 && $age <= SCHEMA_CACHE_TTL_SECONDS) {
            $raw = @file_get_contents(SCHEMA_CACHE_FILE);
            $decoded = $raw ? json_decode($raw, true) : null;
            if (is_array($decoded) && !empty($decoded)) {
                $memCache = $decoded;
                return $memCache;
            }
        }
    }

    $liveTables = [];
    if ($conn instanceof mysqli) {
        $res = @$conn->query("SHOW TABLES");
        if ($res) {
            while ($row = $res->fetch_array()) {
                $t = $row[0];
                $cols = [];
                $cRes = @$conn->query("SHOW COLUMNS FROM `" . $conn->real_escape_string($t) . "`");
                if ($cRes) {
                    while ($c = $cRes->fetch_assoc()) {
                        if (in_array($c['Field'], ['password', 'plain_password', 'face_descriptor', 'file_data', 'image_data'], true)) {
                            continue;
                        }
                        $tag = '';
                        if ($c['Key'] === 'PRI') $tag = '[PK]';
                        elseif ($c['Key'] === 'MUL' || $c['Key'] === 'UNI') $tag = '[FK]';
                        $cols[] = $c['Field'] . $tag;
                    }
                }
                $liveTables[$t] = $cols;
            }
        }
    }

    if (!empty($liveTables)) {
        @file_put_contents(SCHEMA_CACHE_FILE, json_encode($liveTables, JSON_UNESCAPED_UNICODE));
    }
    $memCache = $liveTables;
    return $liveTables;
}

/**
 * Compact, token-efficient schema specifically designed for Phase 1 SQL generation.
 * Accepts optional table whitelist to prune unrelated tables and shrink prompt tokens.
 */
function getCompactSchemaForSql($conn, $tableWhitelist = []) {
    $liveTables = getCachedLiveTables($conn);
    $filtered = $liveTables;
    if (!empty($tableWhitelist)) {
        $allowedSet = array_flip(array_map('strtolower', $tableWhitelist));
        $subset = [];
        foreach ($liveTables as $tName => $cols) {
            if (isset($allowedSet[strtolower($tName)])) {
                $subset[$tName] = $cols;
            }
        }
        if (!empty($subset)) {
            $filtered = $subset;
        }
    }

    $out = "=== HOSPITAL MYSQL SCHEMA (" . count($filtered) . " TABLES) ===\n";
    foreach ($filtered as $tName => $cols) {
        $out .= "• $tName: " . implode(', ', $cols) . "\n";
    }

    $out .= "\n=== CRITICAL JOIN & SCHEMA RULES ===\n";
    $out .= "1. DOCTORS <-> DEPARTMENTS: `doctors` has NO `department`, `specialty`, or `created_at` column! Join via `doctor_categories`: `FROM doctors d LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id`.\n";
    $out .= "2. STAFF <-> ATTENDANCE: `staff` uses `first_name` and `last_name` (NO `name` column!). Attendance is ONLY in `staff_attendance` (`JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.date = CURDATE()`).\n";
    $out .= "3. APPOINTMENTS: Date column is `date` (NEVER `appointment_date`). `patient_id` = `patients.id`, `doctor_id` = `doctors.id`, `bed_number` = `beds.bed_number`. Stages: 0=Pre-Booked,1=Checked-In,2=Available/Triage,3=Waiting,4=In Consultation,5=Completed/Admitted.\n";
    $out .= "4. BEDS: `status` is `'Available'` or `'Occupied'`. Admitted patient: `JOIN patients p ON b.patient_id = p.id`.\n";
    $out .= "5. PATIENTS: PK `id` (e.g. 'CP-2026-002'), `name`, `surname`, `age` (varchar -> use `CAST(age AS UNSIGNED)` to sort), `gender` ('Male'/'Female'), `blood_group` ('A+','B+','AB+','O+', etc.).\n";
    $out .= "6. CHILD TABLES WITHOUT `hospital_id` (`prescriptions`, `diagnoses`, `patient_files`, `images`, `bed_observation_images`, `timeline_events`, `doctor_categories`, `doctor_day_schedules`, `doctor_slots`, `staff_permissions`): ALWAYS join parent table (`appointments`, `patients`, `doctors`, `staff`) and filter `parent.hospital_id = \$hospitalId`.\n";
    $out .= "7. CHARGES/FEES: Stored in `consultation_charges` (`charge_type`, `charge_name`, `amount`, `is_active`). There is NO `invoices` or `billing` table!\n";
    $out .= "8. VITALS: Stored in `bed_observations` (`vital_pulse`, `vital_bp`, `vital_spo2`, `vital_temp`, `vital_resp`, `notes`, `observed_at`) and monitor photos in `bed_observation_images`.\n";
    $out .= "9. TELEMEDICINE: `online_consultations` (`patient_id`, `doctor_id`, `status`, `consultation_fee`, `fee_status`). Note `doctor_id` may match `doctors.id` OR `staff.staff_code`.\n";
    $out .= "10. SYSTEM STATE: `system_state` (`line_running`, `online_booking_enabled`, `system_mode`).\n";

    return $out;
}

/**
 * Full detailed schema with column types & canonical SQL templates.
 */
function getFullSchema($conn) {
    static $cachedSchema = null;
    if ($cachedSchema !== null) return $cachedSchema;

    $schema = "=== BHOOMA HOSPITAL DATABASE SCHEMA ===\n\n";
    $result = $conn ? @$conn->query("SHOW TABLES") : null;
    if ($result) {
        while ($row = $result->fetch_array()) {
            $table = $row[0];
            $schema .= getTableDescription($conn, $table) . "\n";
        }
    }

    $schema .= "\n" . getHospitalDatabaseArchitecture() . "\n";
    $schema .= "\n=== CANONICAL HOSPITAL SQL TEMPLATES ===\n";
    $schema .= "• Full Patient Profile: SELECT p.*, b.bed_number, b.type AS bed_type, b.wing AS bed_wing FROM patients p LEFT JOIN beds b ON p.id = b.patient_id WHERE p.id = ? AND p.hospital_id = ?;\n";
    $schema .= "• Doctors with Departments: SELECT d.id, d.name, d.degree, d.experience, d.phone, COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General') AS departments FROM doctors d LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id WHERE d.hospital_id = ? GROUP BY d.id;\n";
    $schema .= "• Patient Prescriptions: SELECT pr.medicine_name, pr.dosage, pr.frequency, pr.duration, pr.instructions, a.date, d.name AS doctor_name FROM prescriptions pr JOIN appointments a ON pr.appointment_id = a.id LEFT JOIN doctors d ON a.doctor_id = d.id WHERE a.patient_id = ? AND a.hospital_id = ?;\n";
    $schema .= "• Patient Diagnoses: SELECT dg.description, a.date, d.name AS doctor_name FROM diagnoses dg JOIN appointments a ON dg.appointment_id = a.id LEFT JOIN doctors d ON a.doctor_id = d.id WHERE a.patient_id = ? AND a.hospital_id = ?;\n";
    $schema .= "• Patient Vitals: SELECT bo.observed_at, bo.bed_number, bo.vital_bp, bo.vital_pulse, bo.vital_spo2, bo.vital_temp, bo.vital_resp, bo.notes FROM bed_observations bo WHERE bo.patient_id = ? AND bo.hospital_id = ? ORDER BY bo.observed_at DESC LIMIT 10;\n";
    $schema .= "• Today's Staff Attendance: SELECT s.staff_code, s.first_name, s.last_name, s.role, s.department, sa.status, sa.check_in_time, sa.check_in_method FROM staff s LEFT JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.date = CURDATE() WHERE s.hospital_id = ?;\n";
    $schema .= "• Consultation Charges: SELECT charge_type, charge_name, amount, is_active FROM consultation_charges WHERE hospital_id = ? AND is_active = 1;\n";

    $cachedSchema = $schema;
    return $schema;
}

/**
 * Returns live structured schema + relationships + row counts for DB Architecture & Relationship queries.
 */
function getLiveSchemaAndRelationsArray($conn, $hospitalId = null) {
    $tables = [];
    if ($conn instanceof mysqli) {
        $res = @$conn->query("SHOW TABLES");
        if ($res) {
            while ($row = $res->fetch_array()) {
                $t = $row[0];
                $cols = [];
                $pks = [];
                $cRes = @$conn->query("SHOW COLUMNS FROM `" . $conn->real_escape_string($t) . "`");
                if ($cRes) {
                    while ($c = $cRes->fetch_assoc()) {
                        $cols[] = [
                            'field' => $c['Field'],
                            'type' => $c['Type'],
                            'key' => $c['Key'],
                            'nullable' => $c['Null'] === 'YES'
                        ];
                        if ($c['Key'] === 'PRI') {
                            $pks[] = $c['Field'];
                        }
                    }
                }
                $cnt = 0;
                $cntRes = @$conn->query("SELECT COUNT(*) FROM `" . $conn->real_escape_string($t) . "`");
                if ($cntRes && $cr = $cntRes->fetch_row()) {
                    $cnt = (int)$cr[0];
                }
                $tables[$t] = [
                    'table' => $t,
                    'primary_keys' => $pks,
                    'columns' => $cols,
                    'row_count' => $cnt
                ];
            }
        }
    }

    // Query live MySQL foreign key constraints as well
    $dbForeignKeys = [];
    if ($conn instanceof mysqli) {
        $fkSql = "SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
                  FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                  WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL 
                  ORDER BY TABLE_NAME, COLUMN_NAME";
        $fkRes = @$conn->query($fkSql);
        if ($fkRes) {
            while ($fk = $fkRes->fetch_assoc()) {
                $dbForeignKeys[] = $fk;
            }
        }
    }

    return [
        'table_count' => count($tables),
        'tables' => $tables,
        'db_foreign_keys' => $dbForeignKeys,
        'relationships' => getAllTableRelationships()
    ];
}

function getRelevantSchema($conn, $keywords) {
    $schemaMap = [
        'patients' => ['patient', 'pateint', 'patiant', 'pecent', 'sick', 'admit', 'ipd', 'opd', 'register', 'blood', 'a+', 'a-', 'b+', 'b-', 'ab+', 'ab-', 'o+', 'o-', 'male', 'female', 'men', 'women', 'donor', 'demographic', 'age', 'gender', 'phone', 'surname', 'contact', 'mareez', 'bimar', 'qr', 'oldest', 'oledst', 'youngest'],
        'beds' => ['bed', 'bedd', 'baid', 'ward', 'icu', 'occupied', 'available', 'empty', 'allot', 'room', 'wing', 'admit', 'kamra', 'khatiya', 'palang', 'vacant', 'admitted', 'inpatient'],
        'bed_observations' => ['vital', 'vitals', 'bp', 'blood pressure', 'pulse', 'heart rate', 'spo2', 'oxygen', 'temperature', 'temp', 'fever', 'respiration', 'resp', 'observation', 'monitor', 'nurse note'],
        'bed_observation_images' => ['monitor image', 'ecg image', 'wound photo', 'observation picture', 'monitor screenshot', 'bed picture', 'monitor photo'],
        'doctors' => ['doctor', 'docter', 'doctar', 'dr', 'doc', 'surgeon', 'physician', 'specialist', 'experience', 'degree', 'schedule', 'slot', 'vaidya'],
        'doctor_categories' => ['category', 'specialty', 'speciality', 'department', 'dept'],
        'doctor_day_schedules' => ['schedule', 'timing', 'available', 'day', 'break', 'slot', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
        'doctor_slots' => ['slot', 'time_slot', 'booking_time', 'time'],
        'departments' => ['department', 'deparment', 'dept', 'specialty', 'speciality', 'cardio', 'ortho', 'pediatric', 'neuro', 'derma', 'pulmo', 'trauma', 'general medicine'],
        'appointments' => ['appointment', 'apointment', 'appoinment', 'appoiment', 'book', 'booking', 'consult', 'queue', 'visit', 'token', 'slot', 'parchi', 'slip', 'stage', 'schedule', 'symptom', 'allerg'],
        'prescriptions' => ['prescription', 'prescribtion', 'medicine', 'medisin', 'drug', 'dawa', 'dosage', 'frequency', 'duration', 'goli', 'tablet', 'meds'],
        'diagnoses' => ['diagnosis', 'diagnose', 'diagnoses', 'disease', 'illness', 'condition'],
        'timeline_events' => ['timeline', 'milestone', 'journey', 'history', 'event', 'audit'],
        'patient_files' => ['file', 'files', 'report', 'reports', 'upload', 'document', 'documents', 'test', 'scan', 'scans', 'lab', 'x-ray', 'xray', 'attachment'],
        'images' => ['image', 'images', 'photo', 'photos', 'pic', 'pics', 'picture', 'pictures', 'prescription photo', 'scan image'],
        'file_audit_log' => ['file audit', 'file history', 'file access', 'who viewed', 'download log', 'hipaa'],
        'staff' => ['staff', 'staf', 'stff', 'nurse', 'nurce', 'employee', 'worker', 'receptionist', 'duty', 'shift', 'salary', 'sister', 'compounder', 'karamchari', 'pharmacist', 'technician'],
        'staff_attendance' => ['attendance', 'attendence', 'attdence', 'present', 'absent', 'late', 'half day', 'leave', 'checkin', 'checkout', 'haziri', 'on duty', 'selfie', 'face'],
        'staff_permissions' => ['permission', 'permissions', 'access rights', 'role permission', 'module access', 'rbac'],
        'hospital_geofence' => ['geofence', 'location', 'gps', 'radius', 'coordinates', 'lat', 'lng', 'campus boundary'],
        'consultation_charges' => ['charge', 'charges', 'fee', 'fees', 'cost', 'pricing', 'tariff', 'price', 'rate', 'opd fee', 'bill', 'hisaab'],
        'online_consultations' => ['online consultation', 'video call', 'telemedicine', 'virtual consultation', 'remote consult', 'tele-consult', 'video consult'],
        'system_state' => ['queue running', 'line running', 'online booking', 'system mode', 'college mode', 'client mode'],
        'ai_conversations' => ['conversation', 'chat session', 'chat history', 'ai chat'],
        'ai_chat_messages' => ['chat message', 'ai message'],
        'ai_action_log' => ['action log', 'ai audit', 'ai log'],
        'hospitals' => ['hospital', 'hosptial', 'clinic', 'hospital_id']
    ];

    $matchedTables = [];
    $lowerKeywords = strtolower($keywords);

    foreach ($schemaMap as $table => $words) {
        foreach ($words as $word) {
            if (strpos($lowerKeywords, $word) !== false) {
                $matchedTables[] = $table;
                break;
            }
        }
    }

    // Always include 1-hop relational neighbors so joins never miss parent/bridge tables
    if (!empty($matchedTables)) {
        $neighbors = [
            'patients' => ['beds', 'appointments'],
            'doctors' => ['doctor_categories', 'departments', 'doctor_day_schedules', 'appointments'],
            'departments' => ['doctor_categories', 'doctors'],
            'doctor_categories' => ['doctors', 'departments'],
            'doctor_day_schedules' => ['doctors', 'doctor_slots'],
            'doctor_slots' => ['doctors', 'doctor_day_schedules'],
            'appointments' => ['patients', 'doctors', 'beds', 'diagnoses', 'prescriptions'],
            'prescriptions' => ['appointments', 'patients', 'doctors'],
            'diagnoses' => ['appointments', 'patients', 'doctors'],
            'beds' => ['patients', 'bed_observations', 'appointments'],
            'bed_observations' => ['beds', 'patients', 'appointments'],
            'bed_observation_images' => ['bed_observations', 'patients', 'patient_files'],
            'patient_files' => ['patients', 'appointments', 'images'],
            'images' => ['patients', 'patient_files', 'appointments'],
            'timeline_events' => ['patients', 'appointments'],
            'online_consultations' => ['patients', 'doctors', 'staff', 'appointments'],
            'staff' => ['staff_attendance', 'staff_permissions'],
            'staff_attendance' => ['staff'],
            'staff_permissions' => ['staff'],
            'file_audit_log' => ['patients', 'patient_files', 'staff']
        ];

        $expanded = array_flip($matchedTables);
        foreach ($matchedTables as $mt) {
            foreach ($neighbors[$mt] ?? [] as $nb) {
                $expanded[$nb] = true;
            }
        }
        $prunedList = array_keys($expanded);
        // Only prune if subset is meaningfully smaller than all 29 tables
        if (count($prunedList) >= 2 && count($prunedList) <= 18) {
            return getCompactSchemaForSql($conn, $prunedList);
        }
    }

    return getCompactSchemaForSql($conn);
}

function getTableDescription($conn, $tableName) {
    $safeName = $conn->real_escape_string($tableName);
    $stmt = $conn->prepare("SHOW COLUMNS FROM `" . $safeName . "`");
    if (!$stmt) return "Table $tableName not found.";

    $stmt->execute();
    $result = $stmt->get_result();

    $desc = "Table: $tableName\nColumns: ";
    $cols = [];
    while ($row = $result->fetch_assoc()) {
        if (in_array($row['Field'], ['file_data', 'image_data'], true)) {
            $cols[] = $row['Field'] . " (longblob)";
            continue;
        }
        $colStr = $row['Field'] . " (" . $row['Type'] . ")";
        if ($row['Key'] == 'PRI') $colStr .= " [PK]";
        if ($row['Key'] == 'MUL') $colStr .= " [FK/INDEX]";
        if ($row['Key'] == 'UNI') $colStr .= " [UNIQUE]";
        $cols[] = $colStr;
    }
    $desc .= implode(', ', $cols) . "\n";
    return $desc;
}
