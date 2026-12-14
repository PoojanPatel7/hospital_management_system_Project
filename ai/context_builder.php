<?php
// ai/context_builder.php

function buildPageContext($conn, $hospitalId, $currentPage) {
    $stats = "";
    $focus_tables = [];

    $page = basename((string)parse_url($currentPage, PHP_URL_PATH), '.php');

    switch ($page) {
        case 'dashboard':
            $focus_tables = ['patients', 'appointments', 'beds', 'staff_attendance'];
            $stmt = $conn->prepare("SELECT COUNT(*) FROM patients WHERE hospital_id = ? AND DATE(created_at) = CURDATE()");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $patientsToday = $stmt->get_result()->fetch_row()[0] ?? 0;

            $stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE hospital_id = ? AND DATE(date) = CURDATE()");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $appointmentsToday = $stmt->get_result()->fetch_row()[0] ?? 0;

            $stmt = $conn->prepare("SELECT SUM(CASE WHEN LOWER(status) = 'available' THEN 1 ELSE 0 END) as available, SUM(CASE WHEN LOWER(status) = 'occupied' THEN 1 ELSE 0 END) as occupied FROM beds WHERE hospital_id = ?");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $bedRes = $stmt->get_result()->fetch_assoc();
            $bedsAvail = $bedRes['available'] ?? 0;
            $bedsOcc = $bedRes['occupied'] ?? 0;

            $stmt = $conn->prepare("SELECT COUNT(DISTINCT staff_id) FROM staff_attendance WHERE hospital_id = ? AND date = CURDATE() AND LOWER(status) = 'present'");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $staffOnDuty = $stmt->get_result()->fetch_row()[0] ?? 0;

            $stats = "Dashboard Overview:\n- Today's new patients: $patientsToday\n- Today's appointments: $appointmentsToday\n- Beds: $bedsAvail available, $bedsOcc occupied\n- Staff on duty today: $staffOnDuty";
            break;

        case 'queue':
            $focus_tables = ['appointments', 'patients', 'system_state'];
            $stmt = $conn->prepare("SELECT stage, COUNT(*) as count FROM appointments WHERE hospital_id = ? AND DATE(date) = CURDATE() GROUP BY stage");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $res = $stmt->get_result();
            $stages = [];
            while ($row = $res->fetch_assoc()) {
                $stages[$row['stage']] = $row['count'];
            }
            $stageStr = "";
            for ($i = 0; $i <= 5; $i++) {
                $stageStr .= "Stage $i: " . ($stages[$i] ?? 0) . ", ";
            }
            $stageStr = rtrim($stageStr, ", ");

            $stmt = $conn->prepare("SELECT COUNT(*) FROM appointments WHERE hospital_id = ? AND DATE(date) = CURDATE() AND stage IN (3, 4)");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $consulting = $stmt->get_result()->fetch_row()[0] ?? 0;

            $stats = "Queue Status (Today):\n- Appointments by stage: $stageStr\n- Active Waiting/In-Consultation: $consulting";
            break;

        case 'patients':
            $focus_tables = ['patients'];
            $stmt = $conn->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today, SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male, SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female, SUM(CASE WHEN gender = 'Other' THEN 1 ELSE 0 END) as other FROM patients WHERE hospital_id = ?");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            $stats = "Patients Overview:\n- Total: {$row['total']}\n- Registered Today: {$row['today']}\n- Gender Dist: Male({$row['male']}), Female({$row['female']}), Other({$row['other']})";
            break;

        case 'appointments':
            $focus_tables = ['appointments'];
            $stmt = $conn->prepare("SELECT COUNT(*) as total_today, SUM(CASE WHEN date > CURDATE() THEN 1 ELSE 0 END) as upcoming FROM appointments WHERE hospital_id = ? AND (DATE(date) = CURDATE() OR date > CURDATE())");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM appointments WHERE hospital_id = ? GROUP BY status");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $res = $stmt->get_result();
            $statusStr = "";
            while ($r = $res->fetch_assoc()) {
                $statusStr .= "{$r['status']}({$r['count']}), ";
            }
            $statusStr = rtrim($statusStr, ", ");

            $stats = "Appointments Overview:\n- Today: {$row['total_today']}\n- Upcoming: {$row['upcoming']}\n- By Status: $statusStr";
            break;

        case 'beds':
            $focus_tables = ['beds', 'bed_observations'];
            $stmt = $conn->prepare("SELECT type, COUNT(*) as count FROM beds WHERE hospital_id = ? GROUP BY type");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $res = $stmt->get_result();
            $typeStr = "";
            while ($r = $res->fetch_assoc()) {
                $typeStr .= "{$r['type']}({$r['count']}), ";
            }
            $typeStr = rtrim($typeStr, ", ");

            $stmt = $conn->prepare("SELECT SUM(CASE WHEN LOWER(status) = 'available' THEN 1 ELSE 0 END) as avail, SUM(CASE WHEN LOWER(status) = 'occupied' THEN 1 ELSE 0 END) as occ FROM beds WHERE hospital_id = ?");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            $stats = "Beds Overview:\n- Available: {$row['avail']}, Occupied: {$row['occ']}\n- By Type: $typeStr";
            break;

        case 'staff':
            $focus_tables = ['staff', 'staff_attendance'];
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM staff WHERE hospital_id = ?");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $totalStaff = $stmt->get_result()->fetch_row()[0] ?? 0;

            $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM staff_attendance WHERE hospital_id = ? AND date = CURDATE() GROUP BY status");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $res = $stmt->get_result();
            $attStr = "";
            while ($r = $res->fetch_assoc()) {
                $attStr .= "{$r['status']}({$r['count']}), ";
            }
            $attStr = rtrim($attStr, ", ");
            if (empty($attStr)) $attStr = "None recorded yet";

            $stats = "Staff Overview:\n- Total Staff: $totalStaff\n- Today's Attendance: $attStr";
            break;

        case 'doctors':
            $focus_tables = ['doctors', 'doctor_categories', 'departments'];
            $stmt = $conn->prepare("SELECT COUNT(*) FROM doctors WHERE hospital_id = ?");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $totalDocs = $stmt->get_result()->fetch_row()[0] ?? 0;

            // Fixed: doctors links to departments via doctor_categories (and fallback department_id)
            $stmt = $conn->prepare("SELECT COALESCE(dep.name, 'General') as dept_name, COUNT(DISTINCT d.id) as count FROM doctors d LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id WHERE d.hospital_id = ? GROUP BY dept_name");
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $res = $stmt->get_result();
            $depStr = "";
            while ($r = $res->fetch_assoc()) {
                $depStr .= "{$r['dept_name']}({$r['count']}), ";
            }
            $depStr = rtrim($depStr, ", ");

            $stats = "Doctors Overview:\n- Total: $totalDocs\n- By Dept: $depStr";
            break;

        default:
            $focus_tables = ['patients', 'appointments', 'beds'];
            $stats = getTodayStats($conn, $hospitalId);
            break;
    }

    return [
        'stats' => $stats,
        'focus_tables' => $focus_tables
    ];
}

function getTodayStats($conn, $hospitalId) {
    if (!$conn || !($conn instanceof mysqli)) return '';
    $hospitalId = (int)$hospitalId;

    $p = $conn->query("SELECT COUNT(*) FROM patients WHERE hospital_id = $hospitalId")->fetch_row()[0] ?? 0;
    $a = $conn->query("SELECT COUNT(*) FROM appointments WHERE hospital_id = $hospitalId AND DATE(date) = CURDATE()")->fetch_row()[0] ?? 0;
    $bAvail = $conn->query("SELECT COUNT(*) FROM beds WHERE hospital_id = $hospitalId AND LOWER(status) = 'available'")->fetch_row()[0] ?? 0;
    $bOcc = $conn->query("SELECT COUNT(*) FROM beds WHERE hospital_id = $hospitalId AND LOWER(status) = 'occupied'")->fetch_row()[0] ?? 0;
    $d = $conn->query("SELECT COUNT(*) FROM doctors WHERE hospital_id = $hospitalId")->fetch_row()[0] ?? 0;
    $s = $conn->query("SELECT COUNT(DISTINCT staff_id) FROM staff_attendance WHERE hospital_id = $hospitalId AND date = CURDATE() AND LOWER(status) = 'present'")->fetch_row()[0] ?? 0;

    return "Total patients: $p | Doctors: $d | Today's appointments: $a | Beds: $bAvail available, $bOcc occupied | Staff present today: $s";
}

/**
 * Live Hospital Clinical Snapshot (Specialists, Departments, Available ICU/Ward Beds)
 * Used to enrich medical/emergency answers with real hospital context.
 */
function getHospitalClinicalSnapshot($conn, $hospitalId) {
    if (!$conn || !($conn instanceof mysqli)) return '';
    $hospitalId = (int)$hospitalId;

    $docs = [];
    $dSql = "SELECT d.name, d.degree, d.phone, COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General Medicine') AS depts
             FROM doctors d
             LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id
             LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id
             WHERE d.hospital_id = $hospitalId
             GROUP BY d.id
             LIMIT 15";
    if ($dRes = @$conn->query($dSql)) {
        while ($r = $dRes->fetch_assoc()) {
            $deg = !empty($r['degree']) ? " ({$r['degree']})" : '';
            $ph = !empty($r['phone']) ? " | Ph: {$r['phone']}" : '';
            $docs[] = "{$r['name']}$deg — {$r['depts']}$ph";
        }
    }

    $beds = [];
    $bSql = "SELECT type, SUM(CASE WHEN LOWER(status)='available' THEN 1 ELSE 0 END) AS avail, COUNT(*) AS total
             FROM beds WHERE hospital_id = $hospitalId GROUP BY type";
    if ($bRes = @$conn->query($bSql)) {
        while ($r = $bRes->fetch_assoc()) {
            $beds[] = "{$r['type']}: {$r['avail']}/{$r['total']} available";
        }
    }

    $out = "LIVE HOSPITAL CLINICAL CAPACITY:\n";
    $out .= "• On-Staff Doctors: " . (!empty($docs) ? implode('; ', $docs) : 'None listed') . "\n";
    $out .= "• Bed Availability: " . (!empty($beds) ? implode(' | ', $beds) : 'None listed');
    return $out;
}

/**
 * Searches ALL hospital patients cleanly by MRN or Name tokens without arbitrary LIMIT 100 blind spots.
 */
function findPatientInMessage($conn, $hospitalId, $msg) {
    $hospitalId = (int)$hospitalId;

    // 1. Direct MRN / Patient ID match (e.g., CP-2026-005, PAT-101)
    if (preg_match('/\b(CP-\d{4}-\d+|PAT-\w+)\b/i', $msg, $m)) {
        $pId = $conn->real_escape_string(strtoupper(trim($m[1])));
        $res = $conn->query("SELECT id, name, surname, father_name, phone, blood_group, age, gender FROM patients WHERE UPPER(id) = '$pId' AND hospital_id = $hospitalId LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            return $row;
        }
    }

    // 2. Ignore domain-wide / statistical / medical queries that are clearly NOT looking up a named patient
    $nonPatientLookupPatterns = '/\b(all\s+patients|how\s+many\s+patients|total\s+patients|count\s+patients|blood\s+group|blood\s+grp|oldest|oledst|youngest|eldest|all\s+male|all\s+female|available\s+beds|occupied\s+beds|all\s+doctors|which\s+doctor|staff\s+attendance|who\s+is\s+present|absent\s+staff|consultation\s+charge|consultation\s+fee|online\s+consultation|database|all\s+tables|relationships|foreign\s+key|schema)\b/i';
    if (preg_match($nonPatientLookupPatterns, $msg)) {
        return null;
    }

    // 3. Scan cleaned alphabetic tokens against full patients table using SQL
    // Strip new-value tail on field updates (e.g. "change father name to pravinbhai") so values aren't misread as patient names
    $searchMsg = preg_replace('/\b(?:change|chnage|chang|update|updte|edit|edite|modify|set|rename)\b.*?\b(?:to|into)\s+.+$/i', '', $msg);
    $hasLookupVerb = (bool)preg_match('/\b(find|found|search|seach|lookup|get|fetch|show|display|who\s+is|tell\s+me\s+about|patient|pateint|mareez)\b/i', $msg);

    // Strip common filler words so we don't accidentally match common English words
    $stopWords = [
        'find', 'found', 'show', 'give', 'get', 'fetch', 'list', 'search', 'seach', 'lookup', 'display', 'tell', 'about',
        'patient', 'pateint', 'patiant', 'mareez', 'info', 'full', 'all', 'details', 'detail', 'record', 'records',
        'profile', 'history', 'file', 'files', 'image', 'images', 'photo', 'photos', 'report', 'reports',
        'vital', 'vitals', 'bp', 'pulse', 'spo2', 'temp', 'appointment', 'appointments', 'prescription',
        'prescriptions', 'medicine', 'medicines', 'diagnosis', 'diagnoses', 'bed', 'beds', 'timeline',
        'who', 'what', 'where', 'when', 'which', 'how', 'with', 'for', 'from', 'the', 'and', 'his', 'her',
        'him', 'she', 'this', 'that', 'please', 'can', 'you', 'male', 'female', 'blood', 'group', 'hospital',
        'doctor', 'docter', 'staff', 'nurse', 'today', 'now', 'only', 'need', 'want', 'check', 'status',
        'thare', 'there', 'their', 'complete', 'everything', 'more', 'any', 'are', 'was', 'were', 'has', 'have',
        'change', 'chnage', 'chang', 'update', 'updte', 'upadte', 'edit', 'edite', 'modify', 'set', 'rename',
        'father', 'surname', 'name', 'phone', 'mobile', 'age', 'gender', 'emergency', 'contact', 'demographics', 'to', 'into'
    ];

    $clean = preg_replace('/[^a-zA-Z\s]/', ' ', $searchMsg);
    $rawTokens = preg_split('/\s+/', trim($clean), -1, PREG_SPLIT_NO_EMPTY);
    $nameTokens = [];
    foreach ($rawTokens as $tok) {
        $tl = strtolower($tok);
        if (strlen($tl) >= 3 && !in_array($tl, $stopWords, true)) {
            $nameTokens[] = $tl;
        }
    }

    if (empty($nameTokens)) {
        return null;
    }

    // Try matching multi-token full name (name + surname) first
    if (count($nameTokens) >= 2) {
        for ($i = 0; $i < count($nameTokens) - 1; $i++) {
            $t1 = $conn->real_escape_string($nameTokens[$i]);
            $t2 = $conn->real_escape_string($nameTokens[$i + 1]);
            $sql = "SELECT id, name, surname, father_name, phone, demographics, emergency_contact_name, emergency_contact_phone, blood_group, age, gender
                    FROM patients
                    WHERE hospital_id = $hospitalId
                      AND ((LOWER(name) = '$t1' AND LOWER(surname) = '$t2')
                        OR (LOWER(name) = '$t2' AND LOWER(surname) = '$t1'))
                    ORDER BY id DESC LIMIT 1";
            $res = @$conn->query($sql);
            if ($res && $row = $res->fetch_assoc()) {
                return $row;
            }
        }
    }

    // Single exact first name or surname match
    foreach ($nameTokens as $tok) {
        $escTok = $conn->real_escape_string($tok);
        $sql = "SELECT id, name, surname, father_name, phone, demographics, emergency_contact_name, emergency_contact_phone, blood_group, age, gender
                FROM patients
                WHERE hospital_id = $hospitalId
                  AND (LOWER(name) = '$escTok' OR LOWER(surname) = '$escTok')
                ORDER BY id DESC LIMIT 1";
        $res = @$conn->query($sql);
        if ($res && $row = $res->fetch_assoc()) {
            return $row;
        }
    }

    // Fallback fuzzy partial match ONLY when explicit lookup verb is present (e.g. "found the het" -> "Chetan")
    if ($hasLookupVerb) {
        foreach ($nameTokens as $tok) {
            if (strlen($tok) < 3) continue;
            $escTok = $conn->real_escape_string($tok);
            $sql = "SELECT id, name, surname, father_name, phone, demographics, emergency_contact_name, emergency_contact_phone, blood_group, age, gender
                    FROM patients
                    WHERE hospital_id = $hospitalId
                      AND (LOWER(name) LIKE '%$escTok%' OR LOWER(surname) LIKE '%$escTok%')
                    ORDER BY id DESC LIMIT 1";
            $res = @$conn->query($sql);
            if ($res && $row = $res->fetch_assoc()) {
                return $row;
            }
        }
    }

    return null;
}

/**
 * Multi-turn Entity Context Resolver with Strict Anti-Hijack Domain Guard.
 */
function resolveActiveEntityContext($conn, $hospitalId, $message, $history = []) {
    $context = [
        'active_patient' => null,
        'patient_from_current_msg' => false,
        'active_doctor' => null,
        'active_bed' => null,
        'active_appointment' => null,
        'intent' => 'general',
        'keywords' => ''
    ];

    $msg = trim($message);

    // 1. Check if current message explicitly identifies a patient
    $explicitPatient = findPatientInMessage($conn, $hospitalId, $msg);
    if ($explicitPatient) {
        $context['active_patient'] = $explicitPatient;
        $context['patient_from_current_msg'] = true;
    }

    // 2. Check if current message references a prior patient via pronouns, field updates, or follow-up phrasing
    $hasPronounOrFollowup = (bool)preg_match('/\b(he|him|his|she|her|hers|their|this\s+patient|that\s+patient|same\s+patient|full\s*(?:info|information|details?|record|history|profile)|all\s*(?:info|information|details?|records?)|more\s*info|ful\s*nfo|everything\s*about\s*(?:him|her|this|patient)|patient\s*(?:info|details?|profile)|(?:his|her|patient)\s+(?:files?|images?|photos?|reports?|vitals?|bp|pulse|spo2|appointments?|prescriptions?|medicines?|diagnoses?|bed|timeline)|(?:update|updte|upadte|edit|edite|change|chnage|chang|modify|rename|set)\b.{0,45}\b(?:father(?:\'?s)?\s*name|father|surname|last\s*name|first\s*name|phone|mobile|age|gender|blood\s*group|demographics|emergency\s*contact|patient|name))\b/i', $msg);
    $isNewDomainTopic = (bool)preg_match('/\b(all\s+patients|all\s+doctors|which\s+doctor|available\s+beds|occupied\s+beds|staff\s+attendance|who\s+is\s+present|absent\s+staff|consultation\s+charges?|consultation\s+fees?|online\s+consultations?|blood\s+group|oldest|oledst|youngest|database|all\s+tables|table\s+relations|foreign\s+keys?|schema|er\s+diagram|what\s+is\s+(?!his|her)|symptoms\s+of|treatment\s+for|normal\s+range|first\s+aid|code\s+blue)\b/i', $msg);

    if (!$context['active_patient'] && $hasPronounOrFollowup && !$isNewDomainTopic && !empty($history)) {
        $revHistory = array_reverse($history);
        foreach ($revHistory as $h) {
            $hSql = $h['sql_executed'] ?? '';
            $hContent = $h['content'] ?? '';

            if (!empty($hSql)) {
                if (preg_match("/(?:patients\s+WHERE\s+.*id\s*=\s*'([^']+)'|patient_id\s*=\s*'([^']+)')/i", $hSql, $sM)) {
                    $targetPid = !empty($sM[1]) ? $sM[1] : ($sM[2] ?? '');
                    if (!empty($targetPid)) {
                        $escTarget = $conn->real_escape_string($targetPid);
                        $res = $conn->query("SELECT id, name, surname, father_name, phone, blood_group, age, gender FROM patients WHERE id = '$escTarget' AND hospital_id = $hospitalId LIMIT 1");
                        if ($res && $row = $res->fetch_assoc()) {
                            $context['active_patient'] = $row;
                            break;
                        }
                    }
                }
            }

            if (preg_match('/\b(CP-\d{4}-\d+|PAT-\d+)\b/i', $hContent, $cM)) {
                $targetPid = $conn->real_escape_string(strtoupper($cM[1]));
                $res = $conn->query("SELECT id, name, surname, father_name, phone, blood_group, age, gender FROM patients WHERE UPPER(id) = '$targetPid' AND hospital_id = $hospitalId LIMIT 1");
                if ($res && $row = $res->fetch_assoc()) {
                    $context['active_patient'] = $row;
                    break;
                }
            }
        }
    }

    // 3. Classify specific intent when an active patient applies
    $isFullInfoRequest = (bool)preg_match('/\b(full\s*(info|information|details?|record|history|profile)|all\s*(info|information|details?|records?|data)|give\s*me\s*(all|full|everything)|show\s*(all|full|everything)|tell\s*me\s*(all|everything|more)|patient\s*(info|details?|profile)|complete\s*(info|profile|details?)|everything\s*about\s*(him|her|this|patient)|ful\s*nfo|more\s*info)\b/i', $msg);
    $isAppointmentsRequest = (bool)preg_match('/\b(appointments?|bookings?|visits?|consultations?|tokens?)\b/i', $msg);
    $isPrescriptionsRequest = (bool)preg_match('/\b(prescriptions?|medicines?|drugs?|medications?|dawa|tablets?)\b/i', $msg);
    $isDiagnosesRequest = (bool)preg_match('/\b(diagnos(?:is|es)|condition|illness|disease)\b/i', $msg);
    $isBedRequest = (bool)preg_match('/\b(bed|room|ward|admitted|admission|staying|occupying)\b/i', $msg);
    $isFilesRequest = (bool)preg_match('/\b(files?|images?|photos?|pics?|pictures?|documents?|reports?|scans?|x-?rays?|attachments?)\b/i', $msg);
    $isVitalsRequest = (bool)preg_match('/\b(vitals?|vital\s*signs?|bp|blood\s*pressure|pulse|heart\s*rate|spo2|oxygen|temp|temperature|fever|respiration|resp|observation)\b/i', $msg);
    $isOnlineConsultRequest = (bool)preg_match('/\b(online\s*consult(?:ation)?|video\s*call|telemedicine|virtual\s*consult(?:ation)?|remote\s*consult)\b/i', $msg);
    $isTimelineRequest = (bool)preg_match('/\b(timeline|milestones?|journey|events?)\b/i', $msg);

    $msgWords = preg_split('/\s+/', trim($msg));
    $wordCount = count($msgWords);
    $hasMutation = (bool)preg_match('/\b(delete|remove|cancel|discharge|update|updte|upadte|edit|edite|change|chnage|chang|modify|rename|insert|add|create|book|admit)\b/i', $msg);

    if ($context['active_patient']) {
        $p = $context['active_patient'];
        $context['keywords'] = "patient {$p['name']} {$p['surname']} {$p['id']} appointments beds prescriptions diagnoses files images vitals bed_observations timeline_events";

        if ($isVitalsRequest) {
            $context['intent'] = 'patient_vitals';
        } elseif ($isOnlineConsultRequest) {
            $context['intent'] = 'patient_online_consult';
        } elseif ($isFilesRequest) {
            $context['intent'] = 'patient_files';
        } elseif ($isPrescriptionsRequest) {
            $context['intent'] = 'patient_prescriptions';
        } elseif ($isDiagnosesRequest) {
            $context['intent'] = 'patient_diagnoses';
        } elseif ($isAppointmentsRequest) {
            $context['intent'] = 'patient_appointments';
        } elseif ($isBedRequest) {
            $context['intent'] = 'patient_bed';
        } elseif ($isTimelineRequest) {
            $context['intent'] = 'patient_timeline';
        } elseif ($isFullInfoRequest) {
            $context['intent'] = 'patient_full_info';
        } elseif ($context['patient_from_current_msg'] && $wordCount <= 6 && !$hasMutation) {
            $context['intent'] = 'patient_lookup';
        }
    }

    return $context;
}

/**
 * Dedicated retriever for patient medical files, images, lab reports, and radiology scans.
 */
function getPatientFilesDossier($conn, $hospitalId, $patientId, $onlyImages = false) {
    $escId = $conn->real_escape_string($patientId);
    $query = "SELECT pf.id, pf.patient_id, pf.title, pf.file_name, pf.mime_type, pf.file_size, pf.category, pf.description, pf.created_at
              FROM patient_files pf
              JOIN patients p ON pf.patient_id = p.id
              WHERE pf.patient_id = '$escId' AND p.hospital_id = " . (int)$hospitalId . "
              ORDER BY pf.id DESC";
    $res = $conn->query($query);
    $files = [];
    $summaryRecords = [];
    if ($res) {
        while ($f = $res->fetch_assoc()) {
            $mime = strtolower($f['mime_type'] ?? '');
            $isImg = (stripos($mime, 'image/') !== false) || preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', (string)$f['file_name']);
            if ($onlyImages && !$isImg) continue;

            $fileId = (int)$f['id'];
            $fileUrl = "api/file.php?id=$fileId";
            $thumbUrl = "api/file.php?id=$fileId&thumb=1";
            $f['file_url'] = $fileUrl;
            $f['thumb_url'] = $thumbUrl;
            $f['is_image'] = $isImg;
            $files[] = $f;

            $sizeKb = round(($f['file_size'] ?? 0) / 1024, 1) . ' KB';
            $summaryRecords[] = [
                'file_id' => $f['id'],
                'file_name' => $f['file_name'] ?: $f['title'],
                'category' => $f['category'] ?: 'Medical File',
                'type' => $isImg ? 'Clinical Image' : 'Document/Report',
                'size' => $sizeKb,
                'view_link' => $fileUrl,
                'uploaded_at' => $f['created_at']
            ];
        }
    }

    // Also include standalone records from `images` table not yet linked via patient_file_id
    $imgQuery = "SELECT img.id, img.image_name, img.image_path, img.type, img.source, img.patient_file_id, img.created_at
                 FROM images img
                 JOIN patients p ON img.patient_id = p.id
                 WHERE img.patient_id = '$escId' AND p.hospital_id = " . (int)$hospitalId . " AND (img.patient_file_id IS NULL OR img.patient_file_id = 0)
                 ORDER BY img.id DESC";
    if ($iRes = @$conn->query($imgQuery)) {
        while ($img = $iRes->fetch_assoc()) {
            $url = $img['image_path'] ?: '#';
            $files[] = [
                'id' => $img['id'],
                'file_name' => $img['image_name'],
                'category' => $img['type'] ?: 'Clinical Image',
                'mime_type' => 'image/jpeg',
                'file_url' => $url,
                'is_image' => true,
                'created_at' => $img['created_at']
            ];
            $summaryRecords[] = [
                'file_id' => 'IMG-' . $img['id'],
                'file_name' => $img['image_name'],
                'category' => $img['type'] ?: 'Clinical Image',
                'type' => 'Clinical Image (' . ($img['source'] ?: 'upload') . ')',
                'size' => '-',
                'view_link' => $url,
                'uploaded_at' => $img['created_at']
            ];
        }
    }

    return [
        'files' => $files,
        'summary_records' => $summaryRecords,
        'count' => count($files)
    ];
}

/**
 * Retrieves focused patient sub-records (appointments, prescriptions, diagnoses, bed, timeline, online consultations).
 */
function getPatientFocusedRecords($conn, $hospitalId, $patientId, $intent) {
    $escId = $conn->real_escape_string($patientId);
    $hId = (int)$hospitalId;
    $sql = '';
    $rows = [];

    switch ($intent) {
        case 'patient_appointments':
            $sql = "SELECT a.id AS appointment_id, a.date, a.slot, a.type, a.status, a.stage, a.token_number, a.symptoms, d.name AS doctor_name
                    FROM appointments a
                    LEFT JOIN doctors d ON a.doctor_id = d.id
                    WHERE a.patient_id = '$escId' AND a.hospital_id = $hId
                    ORDER BY a.date DESC, a.id DESC LIMIT 20";
            break;
        case 'patient_prescriptions':
            $sql = "SELECT pr.medicine_name, pr.dosage, pr.frequency, pr.duration, pr.instructions, a.date, d.name AS doctor_name
                    FROM prescriptions pr
                    JOIN appointments a ON pr.appointment_id = a.id
                    LEFT JOIN doctors d ON a.doctor_id = d.id
                    WHERE a.patient_id = '$escId' AND a.hospital_id = $hId
                    ORDER BY a.date DESC, pr.id DESC LIMIT 25";
            break;
        case 'patient_diagnoses':
            $sql = "SELECT dg.description AS diagnosis, a.date, a.symptoms, d.name AS doctor_name
                    FROM diagnoses dg
                    JOIN appointments a ON dg.appointment_id = a.id
                    LEFT JOIN doctors d ON a.doctor_id = d.id
                    WHERE a.patient_id = '$escId' AND a.hospital_id = $hId
                    ORDER BY a.date DESC, dg.id DESC LIMIT 20";
            break;
        case 'patient_bed':
            $sql = "SELECT b.bed_number, b.type AS bed_type, b.wing, b.status
                    FROM beds b
                    WHERE b.patient_id = '$escId' AND b.hospital_id = $hId";
            break;
        case 'patient_online_consult':
            $sql = "SELECT oc.id, oc.status, oc.diagnosis, oc.prescription_notes, oc.consultation_fee, oc.fee_status, oc.started_at, COALESCE(d.name, CONCAT(s.first_name, ' ', s.last_name)) AS doctor_name
                    FROM online_consultations oc
                    LEFT JOIN doctors d ON oc.doctor_id = d.id
                    LEFT JOIN staff s ON oc.doctor_id = s.staff_code
                    WHERE oc.patient_id = '$escId' AND oc.hospital_id = $hId
                    ORDER BY oc.started_at DESC LIMIT 15";
            break;
        case 'patient_timeline':
            $sql = "SELECT te.event_time, te.event_description, te.created_at, te.appointment_id
                    FROM timeline_events te
                    JOIN patients p ON te.patient_id = p.id
                    WHERE te.patient_id = '$escId' AND p.hospital_id = $hId
                    ORDER BY te.id DESC LIMIT 25";
            break;
    }

    if ($sql !== '') {
        if ($res = @$conn->query($sql)) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
    }

    return ['sql' => $sql, 'rows' => $rows];
}

/**
 * Retrieves the comprehensive 360-degree patient dossier across all related tables.
 */
function getFullPatientDossier($conn, $hospitalId, $patientId) {
    $escId = $conn->real_escape_string($patientId);
    $hId = (int)$hospitalId;

    $patRes = $conn->query("SELECT * FROM patients WHERE id = '$escId' AND hospital_id = $hId LIMIT 1");
    if (!$patRes || $patRes->num_rows === 0) return null;
    $patient = $patRes->fetch_assoc();
    unset($patient['password']);

    $bed = null;
    $bedRes = $conn->query("SELECT bed_number, type, wing, status FROM beds WHERE patient_id = '$escId' AND hospital_id = $hId LIMIT 1");
    if ($bedRes && $bRow = $bedRes->fetch_assoc()) {
        $bed = $bRow;
    }

    $appointments = [];
    $appRes = $conn->query("SELECT a.id, a.date, a.slot, a.type, a.status, a.stage, a.token_number, a.symptoms, a.allergies, a.doctor_notes, d.name AS doctor_name, d.degree
        FROM appointments a
        LEFT JOIN doctors d ON a.doctor_id = d.id
        WHERE a.patient_id = '$escId' AND a.hospital_id = $hId
        ORDER BY a.date DESC, a.id DESC LIMIT 8");
    if ($appRes) {
        while ($a = $appRes->fetch_assoc()) $appointments[] = $a;
    }

    $prescriptions = [];
    $prRes = $conn->query("SELECT pr.medicine_name, pr.dosage, pr.frequency, pr.duration, pr.instructions
        FROM prescriptions pr
        JOIN appointments a ON pr.appointment_id = a.id
        WHERE a.patient_id = '$escId' AND a.hospital_id = $hId
        ORDER BY pr.id DESC LIMIT 12");
    if ($prRes) {
        while ($pr = $prRes->fetch_assoc()) $prescriptions[] = $pr;
    }

    $diagnoses = [];
    $dgRes = $conn->query("SELECT dg.description
        FROM diagnoses dg
        JOIN appointments a ON dg.appointment_id = a.id
        WHERE a.patient_id = '$escId' AND a.hospital_id = $hId
        ORDER BY dg.id DESC LIMIT 8");
    if ($dgRes) {
        while ($dg = $dgRes->fetch_assoc()) $diagnoses[] = $dg['description'];
    }

    $files = [];
    $fRes = $conn->query("SELECT id, title, file_name, category, mime_type, file_size, description, created_at
        FROM patient_files
        WHERE patient_id = '$escId'
        ORDER BY id DESC LIMIT 10");
    if ($fRes) {
        while ($f = $fRes->fetch_assoc()) {
            $f['file_url'] = "api/file.php?id=" . $f['id'];
            $files[] = $f;
        }
    }

    $vitals = [];
    $vitRes = $conn->query("SELECT id, bed_number, observed_at, observation_hour, vital_pulse, vital_bp, vital_spo2, vital_temp, vital_resp, notes, recorded_by_name
        FROM bed_observations
        WHERE patient_id = '$escId' AND hospital_id = $hId
        ORDER BY observed_at DESC LIMIT 5");
    if ($vitRes) {
        while ($v = $vitRes->fetch_assoc()) $vitals[] = $v;
    }

    $onlineConsults = [];
    $ocRes = $conn->query("SELECT oc.id, oc.status, oc.diagnosis, oc.prescription_notes, oc.doctor_notes, oc.consultation_fee, oc.fee_status, oc.started_at, COALESCE(d.name, CONCAT(s.first_name, ' ', s.last_name)) AS doctor_name
        FROM online_consultations oc
        LEFT JOIN doctors d ON oc.doctor_id = d.id
        LEFT JOIN staff s ON oc.doctor_id = s.staff_code
        WHERE oc.patient_id = '$escId' AND oc.hospital_id = $hId
        ORDER BY oc.started_at DESC LIMIT 5");
    if ($ocRes) {
        while ($oc = $ocRes->fetch_assoc()) $onlineConsults[] = $oc;
    }

    $latestVit = !empty($vitals[0]) ? "BP: {$vitals[0]['vital_bp']}, Pulse: {$vitals[0]['vital_pulse']}, SpO2: {$vitals[0]['vital_spo2']}, Temp: {$vitals[0]['vital_temp']}" : 'No vitals logged yet';
    $summaryRow = [
        'patient_id' => $patient['id'],
        'name' => trim($patient['name'] . ' ' . ($patient['surname'] ?? '')),
        'gender' => $patient['gender'] ?? 'Not specified',
        'age' => $patient['age'] ?? 'N/A',
        'blood_group' => $patient['blood_group'] ?? 'N/A',
        'phone' => $patient['phone'] ?? 'N/A',
        'bed_admission' => $bed ? "Admitted ({$bed['bed_number']} - {$bed['wing']})" : "Outpatient (Not Admitted)",
        'latest_vitals' => $latestVit,
        'medical_files' => count($files) . ' file(s) attached',
        'online_consultations' => count($onlineConsults) . ' session(s)',
        'emergency_contact' => trim(($patient['emergency_contact_name'] ?? '') . ' (' . ($patient['emergency_contact_phone'] ?? '') . ')')
    ];

    return [
        'patient' => $patient,
        'bed' => $bed,
        'appointments' => $appointments,
        'prescriptions' => $prescriptions,
        'diagnoses' => $diagnoses,
        'files' => $files,
        'vitals' => $vitals,
        'online_consultations' => $onlineConsults,
        'summary_records' => [$summaryRow]
    ];
}

function getPatientVitalsDossier($conn, $hospitalId, $patientId) {
    $escId = $conn->real_escape_string($patientId);
    $hId = (int)$hospitalId;
    $query = "SELECT bo.id, bo.bed_number, bo.observed_at, bo.observation_hour, bo.vital_pulse, bo.vital_bp, bo.vital_spo2, bo.vital_temp, bo.vital_resp, bo.notes, bo.recorded_by_name, p.name AS pat_name, p.surname AS pat_surname
        FROM bed_observations bo
        JOIN patients p ON bo.patient_id = p.id
        WHERE bo.patient_id = '$escId' AND bo.hospital_id = $hId
        ORDER BY bo.observed_at DESC LIMIT 10";
    $res = $conn->query($query);
    $vitals = [];
    $summaryRecords = [];
    if ($res) {
        while ($v = $res->fetch_assoc()) {
            $vitals[] = $v;
            $summaryRecords[] = [
                'observed_at' => $v['observed_at'] ?: $v['observation_hour'],
                'bed_number' => $v['bed_number'],
                'bp' => $v['vital_bp'] ?: 'N/A',
                'pulse' => $v['vital_pulse'] ?: 'N/A',
                'spo2' => $v['vital_spo2'] ?: 'N/A',
                'temperature' => $v['vital_temp'] ?: 'N/A',
                'respiration' => $v['vital_resp'] ?: 'N/A',
                'notes' => $v['notes'] ?: 'Normal observation',
                'recorded_by' => $v['recorded_by_name'] ?: 'Duty Nurse'
            ];
        }
    }
    return [
        'vitals' => $vitals,
        'summary_records' => $summaryRecords,
        'count' => count($vitals)
    ];
}
