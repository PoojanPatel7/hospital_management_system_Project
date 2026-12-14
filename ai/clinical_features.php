<?php
// ai/clinical_features.php
// Advanced Clinical Intelligence Beyond Normal Search:
// 1. Drug Allergy & Contraindication Guard
// 2. Automated Inpatient Vitals Risk / Early Warning Scanner (qSOFA & SpO2/BP/HR)
// 3. One-Click Discharge Summary & Shift Handover Builder
// 4. Symptom-to-Doctor Smart Triage & Pre-Filled Booking/Admission Routing
// 5. Medical Image / Lab Report Vision Analyzer
// 6. Conversational Chart.js Analytics Generator

require_once __DIR__ . '/context_builder.php';
require_once __DIR__ . '/ollama_client.php';

/**
 * 1. Proactive Drug Allergy & Interaction Guard for a patient.
 */
function checkPatientMedicationSafety($conn, $hospitalId, $patientId, $messageText = '') {
    $hospitalId = (int)$hospitalId;
    $escId = $conn->real_escape_string($patientId);

    $allergies = [];
    $symptomsList = [];
    $aRes = @$conn->query("SELECT allergies, symptoms FROM appointments WHERE patient_id = '$escId' AND hospital_id = $hospitalId ORDER BY id DESC LIMIT 8");
    if ($aRes) {
        while ($r = $aRes->fetch_assoc()) {
            $al = trim((string)($r['allergies'] ?? ''));
            if ($al !== '' && !preg_match('/^(none|nil|na|n\/a|no|none recorded)$/i', $al)) {
                $allergies[] = $al;
            }
            $sy = trim((string)($r['symptoms'] ?? ''));
            if ($sy !== '') $symptomsList[] = $sy;
        }
    }

    $diagnoses = [];
    $dRes = @$conn->query("SELECT dg.description FROM diagnoses dg JOIN appointments a ON dg.appointment_id = a.id WHERE a.patient_id = '$escId' AND a.hospital_id = $hospitalId ORDER BY dg.id DESC LIMIT 8");
    if ($dRes) {
        while ($r = $dRes->fetch_assoc()) {
            if (!empty($r['description'])) $diagnoses[] = $r['description'];
        }
    }

    $meds = [];
    $mRes = @$conn->query("SELECT pr.medicine_name, pr.dosage, pr.frequency FROM prescriptions pr JOIN appointments a ON pr.appointment_id = a.id WHERE a.patient_id = '$escId' AND a.hospital_id = $hospitalId ORDER BY pr.id DESC LIMIT 15");
    if ($mRes) {
        while ($r = $mRes->fetch_assoc()) {
            if (!empty($r['medicine_name'])) $meds[] = $r['medicine_name'];
        }
    }

    $allergyText = strtolower(implode(' ', $allergies));
    $diagText = strtolower(implode(' ', array_merge($diagnoses, $symptomsList)));
    $medsAndQueryText = strtolower(implode(' ', $meds) . ' ' . $messageText);

    $alerts = [];

    // Penicillin / Beta-lactam allergy check
    if (preg_match('/penicillin|amoxicillin|ampicillin|beta.?lactam/i', $allergyText) &&
        preg_match('/\b(amoxicillin|ampicillin|augmentin|piperacillin|tazobactam|penicillin)\b/i', $medsAndQueryText, $m)) {
        $alerts[] = "🚨 **ALLERGY ALERT (Penicillin):** Patient has recorded allergy (`" . implode(', ', array_unique($allergies)) . "`). Avoid **{$m[1]}**; consider Azithromycin or a non-cross-reactive alternative.";
    }

    // Sulfa allergy check
    if (preg_match('/sulfa|sulfonamide|cotrimoxazole/i', $allergyText) &&
        preg_match('/\b(sulfamethoxazole|cotrimoxazole|bactrim|septran|sulfadiazine)\b/i', $medsAndQueryText, $m)) {
        $alerts[] = "🚨 **ALLERGY ALERT (Sulfa):** Recorded allergy conflicts with **{$m[1]}**.";
    }

    // NSAID / Aspirin allergy check
    if (preg_match('/nsaid|aspirin|ibuprofen|diclofenac/i', $allergyText) &&
        preg_match('/\b(aspirin|ibuprofen|diclofenac|naproxen|ketorolac|aceclofenac|nimesulide)\b/i', $medsAndQueryText, $m)) {
        $alerts[] = "🚨 **ALLERGY ALERT (NSAID/Aspirin):** Recorded allergy conflicts with **{$m[1]}**.";
    }

    // Dengue / Thrombocytopenia vs NSAIDs/Aspirin check
    if (preg_match('/dengue|thrombocytopenia|low\s*platelet/i', $diagText . ' ' . $messageText) &&
        preg_match('/\b(aspirin|ibuprofen|diclofenac|naproxen|ketorolac|aceclofenac|nsaid)\b/i', $medsAndQueryText, $m)) {
        $alerts[] = "⚠️ **DENGUE BLEEDING HAZARD:** Suspected/diagnosed Dengue or thrombocytopenia with **{$m[1]}**! Avoid all NSAIDs & Aspirin — use **Paracetamol** only and monitor platelet counts.";
    }

    // Warfarin / Anticoagulant interaction check
    if (preg_match('/\b(warfarin|acenocoumarol|heparin|enoxaparin|rivaroxaban|apixaban)\b/i', $medsAndQueryText) &&
        preg_match('/\b(aspirin|ibuprofen|diclofenac|naproxen|ciprofloxacin|azithromycin|fluconazole)\b/i', $medsAndQueryText, $m)) {
        $alerts[] = "⚠️ **DRUG INTERACTION ALERT (Anticoagulant + {$m[1]}):** Elevated bleeding / INR prolongation risk. Verify INR and physician review.";
    }

    // Direct match between recorded allergy token and prescribed/asked drug
    foreach (array_unique($allergies) as $al) {
        $cleanAl = trim(preg_replace('/[^a-zA-Z]/', '', $al));
        if (strlen($cleanAl) >= 4 && stripos($medsAndQueryText, strtolower($cleanAl)) !== false && empty($alerts)) {
            $alerts[] = "🚨 **RECORDED ALLERGY MATCH:** Patient chart lists allergy to **$al**, which appears in active/queried medications.";
        }
    }

    return [
        'alerts' => array_values(array_unique($alerts)),
        'allergies' => array_values(array_unique($allergies)),
        'diagnoses' => array_values(array_unique($diagnoses)),
        'active_meds' => array_values(array_unique($meds))
    ];
}

/**
 * 2. Automated Inpatient Vitals Risk / Early Warning Scanner (qSOFA & critical thresholds).
 */
function scanHospitalVitalsRisk($conn, $hospitalId) {
    $hospitalId = (int)$hospitalId;
    $sql = "SELECT bo.bed_number, bo.patient_id, CONCAT(p.name, ' ', COALESCE(p.surname, '')) AS patient_name,
                   p.age, p.blood_group, b.type AS bed_type, b.wing,
                   bo.vital_bp, bo.vital_pulse, bo.vital_spo2, bo.vital_temp, bo.vital_resp, bo.notes, bo.observed_at
            FROM bed_observations bo
            INNER JOIN (
                SELECT patient_id, MAX(id) AS max_id
                FROM bed_observations
                WHERE hospital_id = $hospitalId
                GROUP BY patient_id
            ) latest ON bo.id = latest.max_id
            JOIN patients p ON bo.patient_id = p.id
            LEFT JOIN beds b ON bo.bed_number = b.bed_number AND b.hospital_id = $hospitalId
            WHERE bo.hospital_id = $hospitalId
            ORDER BY bo.observed_at DESC";

    $res = @$conn->query($sql);
    $alerts = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $flags = [];
            $score = 0;
            $qsofa = 0;

            // Parse BP (e.g. "180/110" or "88/54 mmHg")
            $sbp = null;
            $dbp = null;
            if (preg_match('/(\d{2,3})\s*\/\s*(\d{2,3})/', (string)($row['vital_bp'] ?? ''), $bm)) {
                $sbp = (int)$bm[1];
                $dbp = (int)$bm[2];
                if ($sbp >= 180 || $dbp >= 120) {
                    $flags[] = "Hypertensive Crisis ({$sbp}/{$dbp})";
                    $score += 3;
                } elseif ($sbp < 90 || $dbp < 60) {
                    $flags[] = "Hypotension ({$sbp}/{$dbp})";
                    $score += 3;
                }
                if ($sbp <= 100) $qsofa++;
            }

            // Parse SpO2
            if (preg_match('/(\d{2,3})/', (string)($row['vital_spo2'] ?? ''), $sm)) {
                $spo2 = (int)$sm[1];
                if ($spo2 < 85) {
                    $flags[] = "Severe Hypoxemia (SpO2 {$spo2}%)";
                    $score += 4;
                } elseif ($spo2 < 90) {
                    $flags[] = "Urgent Hypoxia (SpO2 {$spo2}%)";
                    $score += 3;
                } elseif ($spo2 <= 93) {
                    $flags[] = "Borderline SpO2 ({$spo2}%)";
                    $score += 1;
                }
            }

            // Parse Pulse
            if (preg_match('/(\d{2,3})/', (string)($row['vital_pulse'] ?? ''), $pm)) {
                $hr = (int)$pm[1];
                if ($hr > 130 || $hr < 45) {
                    $flags[] = "Critical HR ({$hr} bpm)";
                    $score += 3;
                } elseif ($hr > 105 || $hr < 55) {
                    $flags[] = "Abnormal HR ({$hr} bpm)";
                    $score += 1;
                }
            }

            // Parse Temperature (handle both Fahrenheit and Celsius)
            if (preg_match('/(\d{2,3}(?:\.\d+)?)/', (string)($row['vital_temp'] ?? ''), $tm)) {
                $temp = (float)$tm[1];
                $isC = ($temp < 45);
                if ((!$isC && $temp >= 103.0) || ($isC && $temp >= 39.4)) {
                    $flags[] = "High Fever ({$row['vital_temp']})";
                    $score += 2;
                } elseif ((!$isC && $temp >= 100.4) || ($isC && $temp >= 38.0)) {
                    $flags[] = "Fever ({$row['vital_temp']})";
                    $score += 1;
                } elseif ((!$isC && $temp < 95.0) || ($isC && $temp < 35.0)) {
                    $flags[] = "Hypothermia ({$row['vital_temp']})";
                    $score += 3;
                }
            }

            // Parse Resp Rate
            if (preg_match('/(\d{1,2})/', (string)($row['vital_resp'] ?? ''), $rm)) {
                $rr = (int)$rm[1];
                if ($rr >= 22) {
                    $flags[] = "Tachypnea (RR {$rr}/min)";
                    $score += 2;
                    $qsofa++;
                } elseif ($rr < 10) {
                    $flags[] = "Bradypnea (RR {$rr}/min)";
                    $score += 3;
                }
            }

            if ($qsofa >= 2) {
                $flags[] = "qSOFA >= 2 (Sepsis Screen Positive)";
                $score += 2;
            }

            $risk = $score >= 4 ? 'CRITICAL' : ($score >= 2 ? 'HIGH' : ($score >= 1 ? 'MODERATE' : 'STABLE'));
            $alerts[] = [
                'risk_level' => $risk,
                'ews_score' => $score,
                'patient_id' => $row['patient_id'],
                'patient_name' => trim($row['patient_name']),
                'bed_number' => $row['bed_number'] . ($row['bed_type'] ? " ({$row['bed_type']})" : ''),
                'bp' => $row['vital_bp'] ?: '-',
                'pulse' => $row['vital_pulse'] ?: '-',
                'spo2' => $row['vital_spo2'] ?: '-',
                'temp' => $row['vital_temp'] ?: '-',
                'resp' => $row['vital_resp'] ?: '-',
                'clinical_flags' => !empty($flags) ? implode('; ', $flags) : 'Within normal adult thresholds',
                'observed_at' => $row['observed_at']
            ];
        }
    }

    usort($alerts, fn($a, $b) => $b['ews_score'] <=> $a['ews_score']);

    $critCount = count(array_filter($alerts, fn($a) => $a['risk_level'] === 'CRITICAL'));
    $highCount = count(array_filter($alerts, fn($a) => $a['risk_level'] === 'HIGH'));

    $summary = "### Inpatient Vitals Early Warning Scan (" . count($alerts) . " Monitored Patients)\n";
    if (empty($alerts)) {
        $summary .= "• No recent bedside vital observations (`bed_observations`) were found for this hospital.\n";
    } else {
        $summary .= "• **Critical Alerts:** $critCount | **High Risk Alerts:** $highCount\n\n";
        foreach (array_slice($alerts, 0, 8) as $al) {
            $icon = $al['risk_level'] === 'CRITICAL' ? '🚨' : ($al['risk_level'] === 'HIGH' ? '⚠️' : ($al['risk_level'] === 'MODERATE' ? '🟡' : '✅'));
            $summary .= "• $icon **[{$al['risk_level']} | EWS {$al['ews_score']}] {$al['patient_name']}** (`{$al['patient_id']}` — Bed {$al['bed_number']}): BP `{$al['bp']}`, SpO2 `{$al['spo2']}`, HR `{$al['pulse']}`, Temp `{$al['temp']}` — *{$al['clinical_flags']}*\n";
        }
        $summary .= "\n*Review flagged patients immediately with the duty RMO / ICU team.*";
    }

    return ['alerts' => $alerts, 'summary' => $summary, 'sql' => $sql];
}

/**
 * 3. Discharge Summary / Shift Handover Builder.
 */
function buildPatientDischargeSummaryContext($conn, $hospitalId, $patientId) {
    $dossier = getFullPatientDossier($conn, $hospitalId, $patientId);
    if (!$dossier || empty($dossier['patient'])) {
        return null;
    }

    $p = $dossier['patient'];
    $safety = checkPatientMedicationSafety($conn, $hospitalId, $patientId);
    $escId = $conn->real_escape_string($patientId);

    $timeline = [];
    $tRes = @$conn->query("SELECT event_time, event_description, created_at FROM timeline_events WHERE patient_id = '$escId' ORDER BY id DESC LIMIT 10");
    if ($tRes) {
        while ($t = $tRes->fetch_assoc()) $timeline[] = $t;
    }

    $ctx = "=== VERIFIED DISCHARGE / HANDOVER DOSSIER ===\n";
    $ctx .= "Patient: {$p['name']} " . ($p['surname'] ?? '') . " (MRN: {$p['id']})\n";
    $ctx .= "Demographics: " . ($p['gender'] ?? 'N/A') . ", Age: " . ($p['age'] ?? 'N/A') . " yrs, Blood Group: " . ($p['blood_group'] ?? 'N/A') . "\n";
    $ctx .= "Phone: " . ($p['phone'] ?? 'N/A') . " | Emergency Contact: " . ($p['emergency_contact_name'] ?? 'None') . " (" . ($p['emergency_contact_phone'] ?? '-') . ")\n";
    $ctx .= "Bed Status: " . (!empty($dossier['bed']) ? "{$dossier['bed']['bed_number']} ({$dossier['bed']['type']} - {$dossier['bed']['wing']})" : "Outpatient / Discharged") . "\n";
    $ctx .= "Recorded Allergies: " . (!empty($safety['allergies']) ? implode(', ', $safety['allergies']) : 'None recorded') . "\n";
    $ctx .= "Diagnoses: " . (!empty($dossier['diagnoses']) ? implode('; ', $dossier['diagnoses']) : 'None recorded') . "\n";

    if (!empty($dossier['prescriptions'])) {
        $ctx .= "Prescriptions:\n";
        foreach ($dossier['prescriptions'] as $pr) {
            $ctx .= "  - {$pr['medicine_name']} | {$pr['dosage']} | {$pr['frequency']} | {$pr['duration']} | {$pr['instructions']}\n";
        }
    }
    if (!empty($dossier['vitals'])) {
        $ctx .= "Recent Vitals Trend:\n";
        foreach ($dossier['vitals'] as $v) {
            $ctx .= "  - " . ($v['observed_at'] ?: $v['observation_hour']) . " | BP: {$v['vital_bp']} | HR: {$v['vital_pulse']} | SpO2: {$v['vital_spo2']} | Temp: {$v['vital_temp']} | Notes: {$v['notes']}\n";
        }
    }
    if (!empty($timeline)) {
        $ctx .= "Clinical Timeline Events:\n";
        foreach ($timeline as $ev) {
            $ctx .= "  - {$ev['event_time']}: {$ev['event_description']}\n";
        }
    }
    if (!empty($safety['alerts'])) {
        $ctx .= "Medication Safety Flags:\n  - " . implode("\n  - ", $safety['alerts']) . "\n";
    }

    return [
        'context' => $ctx,
        'dossier' => $dossier,
        'safety' => $safety
    ];
}

/**
 * 4. Symptom-to-Doctor Smart Triage & Pre-Filled Form Routing.
 */
function detectAcuteTriageAndDoctorRouting($conn, $hospitalId, $message) {
    $hospitalId = (int)$hospitalId;
    $lower = strtolower($message);

    $rules = [
        ['regex' => '/\b(chest\s*pain|angina|sweating|diaphoresis|heart\s*attack|stemi|palpitations)\b/i', 'dept' => 'Cardiology', 'urgency' => 'EMERGENCY (Code ACS / Immediate ECG <10 min)', 'icu' => true],
        ['regex' => '/\b(stroke|facial\s*droop|arm\s*weakness|slurred\s*speech|paralysis|seizure|convulsion)\b/i', 'dept' => 'Neurology', 'urgency' => 'EMERGENCY (Acute Stroke FAST / CT Head STAT)', 'icu' => true],
        ['regex' => '/\b(breathlessness|shortness\s*of\s*breath|wheezing|asthma|copd|low\s*spo2|hypoxia)\b/i', 'dept' => 'Pulmonology', 'urgency' => 'URGENT (Oxygen + Nebulization Assessment)', 'icu' => true],
        ['regex' => '/\b(fracture|bone\s*pain|dislocation|trauma|accident|bleeding\s*wound)\b/i', 'dept' => 'Orthopedics', 'urgency' => 'URGENT (ABCDE Primary Survey + X-Ray)', 'icu' => false],
        ['regex' => '/\b(anaphylaxis|throat\s*swelling|severe\s*allergy|bee\s*sting)\b/i', 'dept' => 'Emergency', 'urgency' => 'CRITICAL (IM Epinephrine STAT)', 'icu' => true],
        ['regex' => '/\b(high\s*fever|dengue|typhoid|malaria|sepsis|chills|infection)\b/i', 'dept' => 'General Medicine', 'urgency' => 'PRIORITY (CBC / Platelets / Cultures)', 'icu' => false],
        ['regex' => '/\b(child|infant|pediatric|baby|febrile\s*seizure)\b/i', 'dept' => 'Pediatrics', 'urgency' => 'PRIORITY (Pediatric Assessment)', 'icu' => false]
    ];

    $matched = null;
    foreach ($rules as $rule) {
        if (preg_match($rule['regex'], $lower)) {
            $matched = $rule;
            break;
        }
    }
    if (!$matched) return null;

    $deptEsc = $conn->real_escape_string($matched['dept']);
    $docs = [];
    $dSql = "SELECT d.id, d.name, d.degree, d.phone, COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General Medicine') AS departments
             FROM doctors d
             LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id
             LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id
             WHERE d.hospital_id = $hospitalId
             GROUP BY d.id, d.name, d.degree, d.phone
             ORDER BY MAX(CASE WHEN dep.name LIKE '%$deptEsc%' THEN 1 ELSE 0 END) DESC, d.name ASC
             LIMIT 5";
    if ($dRes = @$conn->query($dSql)) {
        while ($r = $dRes->fetch_assoc()) $docs[] = $r;
    }

    $beds = [];
    $bSql = "SELECT bed_number, type, wing FROM beds WHERE hospital_id = $hospitalId AND status = 'Available' ORDER BY (type = 'ICU') DESC, bed_number ASC LIMIT 6";
    if ($bRes = @$conn->query($bSql)) {
        while ($r = $bRes->fetch_assoc()) $beds[] = $r;
    }

    $routingText = "LIVE TRIAGE ROUTING SNAPSHOT:\n"
        . "• Recommended Specialty: **{$matched['dept']}** | Urgency: **{$matched['urgency']}**\n";
    if (!empty($docs)) {
        $docLines = array_map(fn($d) => "{$d['name']} ({$d['departments']})", $docs);
        $routingText .= "• Available Specialists: " . implode('; ', $docLines) . "\n";
    }
    if (!empty($beds)) {
        $bedLines = array_map(fn($b) => "{$b['bed_number']} ({$b['type']}, {$b['wing']})", $beds);
        $routingText .= "• Vacant Beds Ready: " . implode(' | ', $bedLines) . "\n";
    }

    $wantsBooking = (bool)preg_match('/\b(book|admit|schedule|assign|allot|register|appointment|icu)\b/i', $lower);
    $suggestedForm = null;
    if ($wantsBooking) {
        $suggestedForm = $matched['icu'] ? [
            'form_type' => 'admit_patient',
            'title' => 'Urgent Inpatient Bed Admission (' . $matched['dept'] . ')',
            'prefill' => ['doctor_id' => $docs[0]['id'] ?? '', 'bed_number' => $beds[0]['bed_number'] ?? '', 'reason' => $matched['urgency']]
        ] : [
            'form_type' => 'book_appointment',
            'title' => 'Priority Consultation Booking (' . $matched['dept'] . ')',
            'prefill' => ['doctor_id' => $docs[0]['id'] ?? '', 'symptoms' => substr($message, 0, 140)]
        ];
    }

    return [
        'matched' => $matched,
        'routing_text' => $routingText,
        'doctors' => $docs,
        'beds' => $beds,
        'form' => $suggestedForm
    ];
}

/**
 * 5. Medical Image / Lab Report Vision Analyzer.
 */
function analyzePatientFileWithAi($conn, $hospitalId, $fileId, $question, $aiConfig, $rawImageB64 = null, $rawImageName = null) {
    $hospitalId = (int)$hospitalId;
    $imageB64 = $rawImageB64;
    $fileLabel = $rawImageName ?: 'Uploaded Clinical Image';
    $patientCtx = '';
    $isPatientBound = false;

    if ($imageB64 === null && $fileId > 0) {
        $stmt = $conn->prepare("SELECT pf.id, pf.patient_id, pf.title, pf.file_name, pf.mime_type, pf.file_data, pf.file_path, p.name, p.surname
                                FROM patient_files pf
                                JOIN patients p ON pf.patient_id = p.id
                                WHERE pf.id = ? AND p.hospital_id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("ii", $fileId, $hospitalId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                $stmt2 = $conn->prepare("SELECT img.id, img.patient_id, img.image_name AS title, img.image_name AS file_name, img.image_type AS mime_type, img.image_data AS file_data, img.image_path AS file_path, p.name, p.surname
                                         FROM images img
                                         JOIN patients p ON img.patient_id = p.id
                                         WHERE img.id = ? AND p.hospital_id = ? LIMIT 1");
                if ($stmt2) {
                    $stmt2->bind_param("ii", $fileId, $hospitalId);
                    $stmt2->execute();
                    $row = $stmt2->get_result()->fetch_assoc();
                    $stmt2->close();
                }
            }

            if (!$row) {
                return ['success' => false, 'error' => "File #$fileId was not found for this hospital."];
            }

            $isPatientBound = true;
            $fileLabel = $row['file_name'] ?: ($row['title'] ?: "File #$fileId");
            $patientCtx = "Patient: {$row['name']} " . ($row['surname'] ?? '') . " (MRN: {$row['patient_id']})\n";
            $mime = strtolower((string)($row['mime_type'] ?? ''));
            $isImg = str_starts_with($mime, 'image/') || preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $fileLabel);

            if (!$isImg) {
                return [
                    'success' => true,
                    'response' => "### Document Preview Notice\n• **$fileLabel** is stored as `$mime` (non-image document). Export or screenshot the key lab page as PNG/JPG and attach it with the paperclip icon for vision analysis.",
                    'model' => $aiConfig['default_model'] ?? 'hms-ai:latest'
                ];
            }

            $bytes = $row['file_data'];
            if (empty($bytes) && !empty($row['file_path'])) {
                $diskPath = __DIR__ . '/../' . ltrim(preg_replace('/\?.*$/', '', $row['file_path']), '/');
                if (file_exists($diskPath) && is_file($diskPath)) {
                    $bytes = @file_get_contents($diskPath);
                }
            }
            if (empty($bytes)) {
                return ['success' => false, 'error' => "Image binary for '$fileLabel' could not be loaded."];
            }
            $imageB64 = base64_encode($bytes);
        }
    }

    if (empty($imageB64)) {
        return ['success' => false, 'error' => 'No image data supplied for vision analysis.'];
    }

    $visionConfig = $aiConfig;
    $targetModel = !empty($aiConfig['medical_model']) ? $aiConfig['medical_model'] : ($aiConfig['default_model'] ?? 'medgemma1.5:4b');

    // Respect Hybrid Privacy Mode for patient-bound DB images if primary provider is external API
    if ($isPatientBound && ($aiConfig['provider'] ?? 'ollama') === 'openai_api' && !empty($aiConfig['hybrid_privacy_mode'])) {
        $visionConfig = [
            'provider' => 'ollama',
            'ollama_url' => OLLAMA_URL,
            'default_model' => !empty($aiConfig['medical_model']) ? $aiConfig['medical_model'] : 'medgemma1.5:4b',
            'temperature' => 0.15,
            'context_window' => 4096,
            'max_tokens' => 1200
        ];
        $targetModel = $visionConfig['default_model'];
    }

    $sys = "You are BHOOMA Clinical Vision AI. Analyze medical scans, prescriptions, monitor photos, or lab reports carefully. List visible values, highlight abnormal markers/red flags, and remind the clinician to verify against the original report.";
    $usrMsg = $patientCtx . "File: $fileLabel\nRequest: $question";

    $resp = llmChat($visionConfig, [
        ['role' => 'user', 'content' => $usrMsg, 'images' => [$imageB64]]
    ], $sys, ['temperature' => 0.15, 'num_predict' => 900], $targetModel);

    if (!empty($resp['error'])) {
        return [
            'success' => false,
            'error' => "Vision analysis failed with `$targetModel`: {$resp['error']}. Tip: pull `medgemma1.5:4b` in Ollama and select it as Clinical/Vision Model."
        ];
    }

    return [
        'success' => true,
        'response' => (string)($resp['message']['content'] ?? ''),
        'model' => $targetModel
    ];
}

/**
 * 6. Conversational Chart.js Analytics Generator.
 */
function detectAndBuildChartData($conn, $hospitalId, $message) {
    $hospitalId = (int)$hospitalId;
    $lower = strtolower($message);
    if (!preg_match('/\b(chart|graph|plot|pie\s*chart|bar\s*chart|doughnut|visual|breakdown|distribution|trend)\b/i', $lower)) {
        return null;
    }

    $sql = null;
    $title = 'Hospital Analytics';
    $type = 'bar';
    $datasetLabel = 'Count';

    if (preg_match('/\b(bed|beds|ward|icu|occupancy)\b/i', $lower)) {
        $title = 'Bed Inventory by Type & Status';
        $type = 'bar';
        $datasetLabel = 'Beds';
        $sql = "SELECT CONCAT(type, ' (', status, ')') AS label, COUNT(*) AS value FROM beds WHERE hospital_id = $hospitalId GROUP BY type, status ORDER BY type, status";
    } elseif (preg_match('/\b(blood\s*group|blood)\b/i', $lower)) {
        $title = 'Patients by Blood Group';
        $type = 'doughnut';
        $datasetLabel = 'Patients';
        $sql = "SELECT COALESCE(NULLIF(blood_group,''), 'Unknown') AS label, COUNT(*) AS value FROM patients WHERE hospital_id = $hospitalId GROUP BY label ORDER BY value DESC";
    } elseif (preg_match('/\b(gender|male|female)\b/i', $lower)) {
        $title = 'Patient Gender Distribution';
        $type = 'doughnut';
        $datasetLabel = 'Patients';
        $sql = "SELECT COALESCE(NULLIF(gender,''), 'Other') AS label, COUNT(*) AS value FROM patients WHERE hospital_id = $hospitalId GROUP BY label ORDER BY value DESC";
    } elseif (preg_match('/\b(staff|attendance)\b/i', $lower)) {
        $title = "Today's Staff Attendance Breakdown";
        $type = 'doughnut';
        $datasetLabel = 'Staff';
        $sql = "SELECT COALESCE(sa.status, 'Unmarked') AS label, COUNT(*) AS value FROM staff s LEFT JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.date = CURDATE() WHERE s.hospital_id = $hospitalId GROUP BY label ORDER BY value DESC";
    } elseif (preg_match('/\b(department|doctor|specialty|appointment|opd|visit|weekly|daily)\b/i', $lower)) {
        if (preg_match('/\b(daily|day|trend|date|weekly)\b/i', $lower)) {
            $title = 'Appointments Over Recent Dates';
            $type = 'line';
            $datasetLabel = 'Appointments';
            $sql = "SELECT DATE_FORMAT(date, '%b %d') AS label, COUNT(*) AS value FROM appointments WHERE hospital_id = $hospitalId AND date IS NOT NULL GROUP BY date ORDER BY date DESC LIMIT 14";
        } else {
            $title = 'Appointments by Clinical Department';
            $type = 'bar';
            $datasetLabel = 'Appointments';
            $sql = "SELECT COALESCE(dep.name, 'General') AS label, COUNT(a.id) AS value
                    FROM appointments a
                    LEFT JOIN doctors d ON a.doctor_id = d.id
                    LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id
                    LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id
                    WHERE a.hospital_id = $hospitalId
                    GROUP BY label
                    ORDER BY value DESC LIMIT 12";
        }
    }

    if (!$sql) return null;

    $res = @$conn->query($sql);
    if (!$res) return null;
    $rows = [];
    $labels = [];
    $values = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
        $labels[] = (string)$r['label'];
        $values[] = (int)$r['value'];
    }
    if (str_contains($title, 'Recent Dates')) {
        $labels = array_reverse($labels);
        $values = array_reverse($values);
    }

    return [
        'sql' => $sql,
        'results' => $rows,
        'chart' => [
            'type' => $type,
            'title' => $title,
            'labels' => $labels,
            'values' => $values,
            'datasetLabel' => $datasetLabel
        ]
    ];
}
