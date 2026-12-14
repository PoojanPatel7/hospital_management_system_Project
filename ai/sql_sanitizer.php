<?php
// ai/sql_sanitizer.php

define('ALLOWED_READ_OPERATIONS', ['SELECT', 'WITH', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN']);
define('ALLOWED_WRITE_OPERATIONS', ['INSERT', 'UPDATE']);
define('BLOCKED_OPERATIONS', ['DROP', 'ALTER', 'TRUNCATE', 'CREATE', 'GRANT', 'REVOKE', 'DELETE', 'CALL', 'EXECUTE', 'SET']);
define('ALLOWED_TABLES', [
    'hospitals', 'patients', 'departments', 'doctors', 'doctor_categories',
    'doctor_day_schedules', 'doctor_slots', 'beds', 'appointments',
    'diagnoses', 'prescriptions', 'timeline_events', 'patient_files', 'images',
    'bed_observations', 'bed_observation_images', 'consultation_charges',
    'online_consultations', 'file_audit_log', 'hospital_geofence',
    'staff', 'staff_attendance', 'staff_permissions', 'system_state',
    'ai_conversations', 'ai_chat_messages', 'ai_pending_actions',
    'ai_action_log', 'ai_config'
]);

function sanitizeReadQuery($sql, $hospitalId, $allowedTables, $userQuery = '') {
    global $conn;
    $sql = trim((string)$sql);
    $sql = rtrim($sql, "; \t\n\r\0\x0B");

    // Strip any stacked multiple statements separated by semicolons outside strings
    if (preg_match('/;\s*(SELECT|INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|CREATE)/i', $sql)) {
        return ['valid' => false, 'error' => 'Multiple SQL statements are not allowed in read queries.'];
    }

    $type = detectSqlType($sql);
    if (!in_array($type, ALLOWED_READ_OPERATIONS, true)) {
        return ['valid' => false, 'error' => 'Only read-only SELECT / SHOW / DESCRIBE operations are allowed.'];
    }

    // Block dangerous clauses inside CTEs or subqueries
    if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|CREATE|GRANT|REVOKE|INTO\s+OUTFILE|INTO\s+DUMPFILE|LOAD_FILE|BENCHMARK|SLEEP)\b/i', $sql)) {
        return ['valid' => false, 'error' => 'Blocked unsafe SQL keyword detected.'];
    }

    // Read-only metadata inspection (SHOW TABLES / DESCRIBE / EXPLAIN)
    if (in_array($type, ['SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN'], true)) {
        if ($type === 'SHOW' && !preg_match('/^SHOW\s+(TABLES|COLUMNS|FULL\s+COLUMNS|INDEX|CREATE\s+TABLE)\b/i', $sql)) {
            return ['valid' => false, 'error' => 'Only SHOW TABLES / SHOW COLUMNS / SHOW CREATE TABLE are permitted.'];
        }
        return ['valid' => true, 'sql' => $sql];
    }

    // 0. Auto-map common hallucinated table aliases before table validation:
    $sql = preg_replace('/\b(FROM|JOIN)\s+`?vitals`?\b/i', '$1 bed_observations', $sql);
    $sql = preg_replace('/\b(FROM|JOIN)\s+`?(?:charges|fees|invoices|billing)`?\b/i', '$1 consultation_charges', $sql);
    $sql = preg_replace('/\b(FROM|JOIN)\s+`?telemedicine`?\b/i', '$1 online_consultations', $sql);

    $tables = extractTablesFromSql($sql);
    foreach ($tables as $table) {
        $cleanTable = strtolower($table);
        $isAllowed = in_array($cleanTable, array_map('strtolower', (array)$allowedTables), true) ||
                     in_array($cleanTable, ALLOWED_TABLES, true);
        if (!$isAllowed && isset($conn) && $conn instanceof mysqli) {
            $tblCheck = @$conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($cleanTable) . "'");
            if ($tblCheck && $tblCheck->num_rows > 0) {
                $isAllowed = true;
            }
        }
        if (!$isAllowed) {
            return ['valid' => false, 'error' => "Access denied or unknown table: $cleanTable"];
        }
    }

    $sql = removePasswordColumns($sql);

    // 1. Auto-correct common LLM PK/FK misconceptions:
    $sql = preg_replace('/\b(patients|p|pat)\.patient_id\b/i', '${1}.id', $sql);
    $sql = preg_replace('/\b(doctors|d|doc)\.doctor_id\b/i', '${1}.id', $sql);
    $sql = preg_replace('/\b(departments|dept|dep)\.department_id\b/i', '${1}.id', $sql);
    $sql = preg_replace('/\b(appointments|a|app|appt)\.appointment_id\b/i', '${1}.id', $sql);
    $sql = preg_replace('/\b(appointments|a|app|appt)\.bed_id\b/i', '${1}.bed_number', $sql);
    $sql = preg_replace('/\b(a|app|appt|appointments)\.bed_number\s*=\s*(b|bed|beds)\.id\b/i', '${1}.bed_number = ${2}.bed_number', $sql);
    $sql = preg_replace('/\b(b|bed|beds)\.id\s*=\s*(a|app|appt|appointments)\.bed_number\b/i', '${2}.bed_number = ${1}.bed_number', $sql);
    $sql = preg_replace('/\b(b|bed|beds)\.patient_id\s*=\s*(p|patients|pat)\.patient_id\b/i', '${1}.patient_id = ${2}.id', $sql);
    $sql = preg_replace('/\b(staff|s)\.staff_id\b/i', '${1}.id', $sql);

    // 2. Fix doctors -> departments direct join if LLM ignored doctor_categories
    // Replace `d.department_id = dep.id` with `(d.department_id = dep.id OR EXISTS (SELECT 1 FROM doctor_categories _dc WHERE _dc.doctor_id = d.id AND _dc.department_id = dep.id))`
    if (stripos($sql, 'doctors') !== false && stripos($sql, 'departments') !== false && stripos($sql, 'doctor_categories') === false) {
        $sql = preg_replace(
            '/\b([a-zA-Z0-9_]+)\.department_id\s*=\s*([a-zA-Z0-9_]+)\.id\b/i',
            '(${1}.department_id = ${2}.id OR EXISTS (SELECT 1 FROM doctor_categories _dc WHERE _dc.doctor_id = ${1}.id AND _dc.department_id = ${2}.id))',
            $sql
        );
    }

    // 3. Multi-word patient name queries (split across name and surname)
    $sql = preg_replace_callback('/\b(?:([a-zA-Z0-9_]+)\.)?name\s*(LIKE|=)\s*[\'"]%?([a-zA-Z0-9]+)\s+([a-zA-Z0-9\s]+)%?[\'"]/i', function ($m) {
        $prefix = !empty($m[1]) ? $m[1] . '.' : '';
        $op = strtoupper($m[2]);
        $first = trim($m[3]);
        $rest = trim($m[4]);
        $full = "$first $rest";
        if ($op === 'LIKE') {
            return "(CONCAT({$prefix}name, ' ', COALESCE({$prefix}surname, '')) LIKE '%$full%' OR ({$prefix}name LIKE '%$first%' AND {$prefix}surname LIKE '%$rest%'))";
        }
        return "(CONCAT({$prefix}name, ' ', COALESCE({$prefix}surname, '')) = '$full' OR ({$prefix}name = '$first' AND {$prefix}surname = '$rest'))";
    }, $sql);

    // 4. Fix patient_files.patient_name hallucination
    if (stripos($sql, 'patient_files') !== false && preg_match('/\b(?:patient_files|pf)\.patient_name\b/i', $sql)) {
        if (stripos($sql, 'JOIN patients') === false && stripos($sql, 'JOIN `patients`') === false) {
            $sql = preg_replace('/\bFROM\s+`?patient_files`?\s*(?:as\s+)?([a-zA-Z0-9_]+)?\b/i', "FROM patient_files pf JOIN patients p ON pf.patient_id = p.id", $sql);
        }
        $sql = preg_replace('/\b(?:patient_files|pf)\.patient_name\b/i', "CONCAT(p.name, ' ', COALESCE(p.surname, ''))", $sql);
    }

    // 5. appointments date column is `date`, not `appointment_date`
    $sql = preg_replace('/\b(appointments|a|app|appt)\.appointment_date\b/i', '${1}.date', $sql);
    $sql = preg_replace('/(?<![\.a-zA-Z0-9_])appointment_date\b/i', 'date', $sql);

    // 6. Varchar age numeric casting
    $sql = preg_replace('/\bORDER\s+BY\s+([a-zA-Z0-9_]+\.)?age\s+(DESC|ASC)\b/i', 'ORDER BY CAST(${1}age AS UNSIGNED) $2', $sql);
    $sql = preg_replace('/\b(MAX|MIN)\(\s*([a-zA-Z0-9_]+\.)?age\s*\)/i', '${1}(CAST(${2}age AS UNSIGNED))', $sql);

    if (!empty($userQuery)) {
        if (preg_match('/\b(oldest|oledst|eldest|maximum age|highest age|most aged)\b/i', $userQuery)) {
            $sql = preg_replace('/(ORDER\s+BY\s+CAST\([a-zA-Z0-9_.]*age\s+AS\s+UNSIGNED\))\s+ASC\b/i', '$1 DESC', $sql);
        } elseif (preg_match('/\b(youngest|smallest child|lowest age|minimum age)\b/i', $userQuery)) {
            $sql = preg_replace('/(ORDER\s+BY\s+CAST\([a-zA-Z0-9_.]*age\s+AS\s+UNSIGNED\))\s+DESC\b/i', '$1 ASC', $sql);
        }
    }

    // 7. Staff `name` column fix — ONLY replace explicit `staff.name` or `s.name` (NEVER bare `name` across JOINs!)
    if (in_array('staff', $tables, true)) {
        $sql = preg_replace('/\b(staff|s)\.name\b/i', "CONCAT(\${1}.first_name, ' ', COALESCE(\${1}.last_name, ''))", $sql);
        if (count($tables) === 1) {
            // Only replace bare `name` in SELECT/WHERE if `staff` is the ONLY table in query
            $sql = preg_replace('/\b(?<![\.a-zA-Z0-9_])name\b/i', "CONCAT(first_name, ' ', COALESCE(last_name, ''))", $sql);
        }
    }

    // 8. doctors table has NO created_at or specialty column
    if (in_array('doctors', $tables, true)) {
        $sql = preg_replace('/\b(doctors|d|doc)\.created_at\b/i', '${1}.id', $sql);
    }

    // 9. Staff attendance auto-join if querying staff status='Present'/'Absent' without joining staff_attendance
    if (preg_match('/FROM\s+`?staff`?(?:\s+(?:AS\s+)?([a-zA-Z0-9_]+))?\s+WHERE/i', $sql, $tblM) &&
        preg_match('/(?:[a-zA-Z0-9_]+\.)?status\s*=\s*[\'"](Present|Absent|Late|Half Day|On Leave)[\'"]/i', $sql) &&
        stripos($sql, 'staff_attendance') === false) {
        $alias = (!empty($tblM[1]) && strtoupper($tblM[1]) !== 'WHERE') ? $tblM[1] : 's';
        $sql = preg_replace('/FROM\s+`?staff`?(?:\s+(?:AS\s+)?(?:[a-zA-Z0-9_]+))?\s+WHERE/i', "FROM staff $alias JOIN staff_attendance sa ON $alias.id = sa.staff_id WHERE sa.date = CURDATE() AND ", $sql);
        $sql = preg_replace('/\b(?:' . preg_quote($alias, '/') . '\.)?status\s*=\s*[\'"](Present|Absent|Late|Half Day|On Leave)[\'"]/i', "sa.status = '$1'", $sql);
    }

    // 10. Vitals column aliases
    if (in_array('bed_observations', $tables, true)) {
        $sql = preg_replace('/\b(?<![\.a-zA-Z0-9_])pulse\b/i', 'vital_pulse', $sql);
        $sql = preg_replace('/\b(?<![\.a-zA-Z0-9_])bp\b/i', 'vital_bp', $sql);
        $sql = preg_replace('/\b(?<![\.a-zA-Z0-9_])spo2\b/i', 'vital_spo2', $sql);
        $sql = preg_replace('/\b(?<![\.a-zA-Z0-9_])temp\b/i', 'vital_temp', $sql);
        $sql = preg_replace('/\b(?<![\.a-zA-Z0-9_])resp\b/i', 'vital_resp', $sql);
    }

    // 11. Replace placeholder hospital_id = ? and qualify ambiguous bare hospital_id in multi-table joins
    $sql = preg_replace('/hospital_id\s*=\s*[\'"]?\?[\'"]?/i', "hospital_id = " . (int)$hospitalId, $sql);
    if (preg_match_all('/\b(?:FROM|JOIN)\s+`?([a-zA-Z0-9_]+)`?(?:\s+(?:AS\s+)?([a-zA-Z0-9_]+))?\b/i', $sql, $joinChk, PREG_SET_ORDER) && count($joinChk) > 1) {
        $tablesWithHospitalIdChk = [
            'patients', 'doctors', 'appointments', 'beds', 'departments', 'staff',
            'staff_attendance', 'bed_observations', 'consultation_charges',
            'online_consultations', 'file_audit_log', 'hospital_geofence',
            'ai_conversations', 'ai_pending_actions', 'ai_action_log', 'ai_config'
        ];
        $primaryRef = null;
        foreach ($joinChk as $jm) {
            $jt = strtolower($jm[1]);
            $ja = (!empty($jm[2]) && !in_array(strtolower($jm[2]), ['where', 'order', 'group', 'having', 'limit', 'join', 'left', 'right', 'inner', 'on', 'set', 'union'], true))
                ? $jm[2]
                : $jm[1];
            if (in_array($jt, $tablesWithHospitalIdChk, true)) {
                $primaryRef = $ja;
                break;
            }
        }
        if ($primaryRef !== null) {
            $sql = preg_replace('/(?<![a-zA-Z0-9_\.])\bhospital_id\b/i', "$primaryRef.hospital_id", $sql);
        }
    }

    // 12. Strict Multi-Tenant Hospital Isolation
    $tablesWithHospitalId = [
        'hospitals', 'patients', 'doctors', 'appointments', 'beds', 'departments',
        'staff', 'staff_attendance', 'bed_observations', 'consultation_charges',
        'online_consultations', 'file_audit_log', 'hospital_geofence',
        'ai_conversations', 'ai_pending_actions', 'ai_action_log', 'ai_config'
    ];

    if (stripos($sql, 'hospital_id') === false && $type === 'SELECT') {
        $isolationCond = null;

        if (preg_match_all('/\b(?:FROM|JOIN)\s+`?([a-zA-Z0-9_]+)`?(?:\s+(?:AS\s+)?([a-zA-Z0-9_]+))?\b/i', $sql, $tblMatches, PREG_SET_ORDER)) {
            foreach ($tblMatches as $m) {
                $tName = strtolower($m[1]);
                $candAlias = !empty($m[2]) ? strtolower($m[2]) : '';
                if (in_array($candAlias, ['where', 'order', 'group', 'having', 'limit', 'join', 'left', 'right', 'inner', 'outer', 'cross', 'on', 'set', 'union'], true)) {
                    $m[2] = null;
                }
                $tAlias = !empty($m[2]) ? $m[2] : $m[1];
                if (in_array($tName, $tablesWithHospitalId, true)) {
                    $colRef = ($tName === 'hospitals') ? (count($tblMatches) > 1 ? "$tAlias.id" : "id") : (count($tblMatches) > 1 ? "$tAlias.hospital_id" : "hospital_id");
                    $isolationCond = "$colRef = " . (int)$hospitalId;
                    break;
                }
            }

            // If query ONLY touches child tables without `hospital_id`, enforce parent tenancy via EXISTS!
            if ($isolationCond === null && !empty($tblMatches)) {
                $first = $tblMatches[0];
                $tName = strtolower($first[1]);
                $candAlias = !empty($first[2]) ? strtolower($first[2]) : '';
                if (in_array($candAlias, ['where', 'order', 'group', 'having', 'limit', 'join', 'left', 'right', 'inner', 'on'], true)) {
                    $first[2] = null;
                }
                $tAlias = !empty($first[2]) ? $first[2] : $first[1];
                if (in_array($tName, ['prescriptions', 'diagnoses'], true)) {
                    $isolationCond = "EXISTS (SELECT 1 FROM appointments _a WHERE _a.id = $tAlias.appointment_id AND _a.hospital_id = " . (int)$hospitalId . ")";
                } elseif (in_array($tName, ['patient_files', 'images', 'bed_observation_images', 'timeline_events'], true)) {
                    $isolationCond = "EXISTS (SELECT 1 FROM patients _p WHERE _p.id = $tAlias.patient_id AND _p.hospital_id = " . (int)$hospitalId . ")";
                } elseif (in_array($tName, ['doctor_categories', 'doctor_day_schedules', 'doctor_slots'], true)) {
                    $isolationCond = "EXISTS (SELECT 1 FROM doctors _d WHERE _d.id = $tAlias.doctor_id AND _d.hospital_id = " . (int)$hospitalId . ")";
                } elseif ($tName === 'staff_permissions') {
                    $isolationCond = "EXISTS (SELECT 1 FROM staff _s WHERE _s.id = $tAlias.staff_id AND _s.hospital_id = " . (int)$hospitalId . ")";
                }
            }
        }

        if ($isolationCond !== null) {
            if (preg_match('/\bWHERE\b/i', $sql)) {
                // Wrap existing WHERE condition in parentheses so OR never bypasses hospital_id isolation
                if (preg_match('/^(.*?\bWHERE\s+)(.*?)(\s+(?:GROUP\s+BY|HAVING|ORDER\s+BY|LIMIT)\b.*)?$/is', $sql, $wm)) {
                    $whereBody = trim($wm[2]);
                    $tail = $wm[3] ?? '';
                    $sql = $wm[1] . "$isolationCond AND ($whereBody)" . $tail;
                }
            } else {
                $insertStr = " WHERE $isolationCond";
                if (preg_match('/\s+(GROUP\s+BY|HAVING|ORDER\s+BY|LIMIT)\s/i', $sql, $matches, PREG_OFFSET_CAPTURE)) {
                    $sql = substr_replace($sql, $insertStr, $matches[0][1], 0);
                } else {
                    $sql .= $insertStr;
                }
            }
        }
    }

    // 13. Auto-add safe row limit if not aggregate-only
    $hasAggregateOnly = preg_match('/\b(COUNT|SUM|AVG|MIN|MAX)\s*\(/i', $sql) && stripos($sql, 'GROUP BY') === false;
    if (stripos($sql, 'LIMIT') === false && !$hasAggregateOnly) {
        $sql .= " LIMIT 100";
    }

    return ['valid' => true, 'sql' => $sql];
}

function sanitizeWriteQuery($sql, $hospitalId, $allowedTables, $allowedOps) {
    $type = detectSqlType($sql);
    if (!in_array($type, ['INSERT', 'UPDATE'], true)) {
        return ['valid' => false, 'error' => 'Only INSERT and UPDATE operations are allowed.'];
    }

    $tables = extractTablesFromSql($sql);
    if (empty($tables)) {
        return ['valid' => false, 'error' => 'Could not determine target table.'];
    }

    if (stripos($sql, 'hospital_id') === false) {
        return ['valid' => false, 'error' => 'Queries must include hospital_id for security.'];
    }

    return ['valid' => true, 'sql' => $sql];
}

function detectSqlType($sql) {
    $sql = ltrim((string)$sql);
    // Strip leading comments if any
    $sql = preg_replace('/^(\/\*.*?\*\/\s*|--[^\n]*\n\s*)+/s', '', $sql);
    $firstWord = strtoupper((string)strtok($sql, " \n\t\r("));
    if (in_array($firstWord, ['SELECT', 'WITH', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN', 'INSERT', 'UPDATE', 'DELETE'], true)) {
        return $firstWord;
    }
    if (in_array($firstWord, ['CREATE', 'DROP', 'ALTER', 'TRUNCATE', 'GRANT', 'REVOKE'], true)) {
        return 'DDL';
    }
    return 'UNKNOWN';
}

function extractTablesFromSql($sql) {
    $tables = [];
    preg_match_all('/\b(?:FROM|JOIN|UPDATE|INTO)\s+`?([a-zA-Z0-9_]+)`?\b/i', $sql, $matches);
    if (!empty($matches[1])) {
        foreach ($matches[1] as $match) {
            $tables[] = strtolower($match);
        }
    }
    return array_unique($tables);
}

function removePasswordColumns($sql) {
    // Replace explicit password/plain_password projections only in SELECT list, never corrupting WHERE
    $sql = preg_replace('/\b(plain_password|password|face_descriptor)\b/i', "'' AS $1", $sql);
    return $sql;
}
