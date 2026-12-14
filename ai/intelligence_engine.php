<?php
// ai/intelligence_engine.php
// Unified Clinical, Hospital Operations, Vision & 29-Table Relational Database AI Pipeline

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/ollama_client.php';
require_once __DIR__ . '/schema_provider.php';
require_once __DIR__ . '/context_builder.php';
require_once __DIR__ . '/sql_sanitizer.php';
require_once __DIR__ . '/security_guard.php';
require_once __DIR__ . '/prompt_templates.php';
require_once __DIR__ . '/system_knowledge.php';
require_once __DIR__ . '/rag_engine.php';
require_once __DIR__ . '/action_engine.php';
require_once __DIR__ . '/clinical_features.php';

/**
 * Checks whether a prompt explicitly asks about non-medical / non-hospital off-topic subjects.
 */
function isExplicitlyOffTopic($message) {
    $lower = strtolower(trim((string)$message));
    if ($lower === '') return false;

    $hasStrongMedicalOrHms = (bool)preg_match('/\b(patient|patients|mareez|doctor|doctors|docter|nurse|hospital|clinic|medical|clinical|medicine|symptom|symptoms|disease|treatment|first\s*aid|emergency|injury|pain|fever|infection|allergy|heart\s*attack|chest\s*pain|database|mysql|sql|table|tables|schema|hospital_db|appointment|prescription|diagnosis|bed|icu|staff|bhooma|careplus|vitals|chart|graph|discharge)\b/i', $lower);
    if ($hasStrongMedicalOrHms) {
        return false;
    }

    $offTopicPattern = '/\b(movies?|films?|cinema|actors?|actress(?:es)?|bollywood|hollywood|tollywood|netflix|web\s*series|tv\s*shows?|anime|cartoon|songs?|music|lyrics|singers?|albums?|cricket|ipl|football|soccer|fifa|nba|tennis|badminton|world\s*cup|games?|gaming|gta|pubg|bgmi|minecraft|valorant|jokes?|shayari|poems?|poetry|riddles?|recipes?|cooking|biryani|pizza|pasta|burger|weather|forecast|stock\s*market|crypto|bitcoin|share\s*price|politics|election|prime\s*minister|president|capital\s+of|solar\s*system|planets?|horoscope|astrology|zodiac|celebrit(?:y|ies)|instagram|youtube|memes?|reels?|elon\s+musk|sachin\s+tendulkar|virat\s+kohli|shah\s*rukh)\b/i';
    if (preg_match($offTopicPattern, $lower)) {
        return true;
    }

    if (preg_match('/\b(write|generate|tell|sing|recommend|suggest|name)\b.{0,40}\b(a\s+story|bedtime\s+story|essay|poem|song|movie|film|game|python\s+code|java\s+code|javascript\s+code|c\+\+)\b/i', $lower)) {
        return true;
    }

    return false;
}

/**
 * Fast allowlist verifying clear medical, clinical, healthcare, hospital ops, or HMS DB queries.
 */
function isClearlyInHospitalMedicalDomain($conn, $hospitalId, $message, $activeEntity = null, $rawHistory = []) {
    if (!empty($activeEntity['active_patient'])) {
        return true;
    }

    $lower = strtolower(trim((string)$message));
    if ($lower === '' || isExplicitlyOffTopic($lower)) {
        return false;
    }

    $hmsPattern = '/\b(patients?|mareez|doctors?|docters?|nurses?|physicians?|specialists?|surgeons?|staff|attendance|present|absent|leave|shift|wards?|beds?|rooms?|khali|icu|opd|appointments?|appoiments?|bookings?|queue|tokens?|slots?|schedules?|departments?|geofence|selfie|face|permissions?|charges?|fees?|tariffs?|bill|billing|invoice|invoices|online\s+consultations?|telemedicine|video\s+consult|records?|reports?|files?|images?|scans?|x-rays?|xrays?|ecgs?|ekgs?|eegs?|mris?|ct\s+scans?|ultrasounds?|sonography|labs?|prescriptions?|medicines?|tablets?|syrups?|capsules?|injections?|dosage|doses?|diagnos(?:is|es|tic)|hospital|clinic|bhooma|careplus|system_mode|college\s+mode|client\s+mode|mrn|cp-\d{4}|app-\d+|doc-|stf-|hospitals|patient_files|file_audit_log|timeline_events|doctor_categories|doctor_day_schedules|doctor_slots|consultation_charges|bed_observations|bed_observation_images|staff_attendance|staff_permissions|hospital_geofence|system_state|ai_conversations|ai_chat_messages|ai_pending_actions|ai_action_log|ai_config|database|data\s*base|db|sql|mysql|tables?|schema|columns?|foreign\s*keys?|primary\s*keys?|relationships?|relations?|relactions?|joins?|multi-tenant|hospital_id|blood\s*groups?|oldest|youngest|register|admit|discharge|handover|father(?:\'?s)?\s*name|surname|emergency\s*contact|demographics|chart|graph|breakdown|early\s*warning|ews|risk\s*scan)\b/i';
    if (preg_match($hmsPattern, $lower) || preg_match('/\b(A\+|A-|B\+|B-|AB\+|AB-|O\+|O-)(?=[^a-zA-Z0-9]|$)/i', (string)$message) || preg_match('/^(?:find|found|search|seach|lookup|analyze)\s+(?:the\s+)?[a-z]{3,}/i', $lower)) {
        return true;
    }

    $medicalPattern = '/\b(medical|clinical|health|healthcare|diseases?|illness(?:es)?|disorders?|syndromes?|infections?|viral|bacterial|fungal|parasitic|symptoms?|pains?|aches?|fever|cough|cold|flu|sore\s+throat|nausea|vomit(?:ing)?|diarrhea|loose\s*motions?|constipat(?:ed|ion)|acidity|indigestion|heartburn|dizzy|dizziness|vertigo|syncope|faint(?:ing)?|fatigue|weakness|bleed(?:ing)?|hemorrhage|swelling|edema|rash(?:es)?|itch(?:ing)?|allerg(?:y|ies|ic)|anaphylaxis|asthma|copd|pneumonia|bronchitis|tuberculosis|tb|malaria|dengue|typhoid|cholera|jaundice|hepatitis|covid|diabetes|diabetic|insulin|glucose|sugar|hba1c|thyroid|pcos|pcod|arthritis|sciatica|cataract|glaucoma|hernia|piles|hemorrhoids?|hypertension|hypotension|bp|blood\s*pressure|pulse|heart\s*rate|spo2|oxygen|respirat(?:ory|ion)|breath(?:ing|lessness)|dyspnea|chest\s*pain|angina|infarction|acs|stemi|cardiac|heart|arrhythmia|bradycardia|tachycardia|stroke|paralysis|seizures?|epilepsy|migraine|headache|coma|gcs|sepsis|qsofa|shock|burns?|fractures?|sprains?|trauma|wounds?|injur(?:y|ies)|chok(?:e|ing)|poison(?:ing)?|bites?|venom|rabies|tetanus|cpr|acls|bls|first\s*aid|triage|emergenc(?:y|ies)|code\s+blue|code\s+red|ventilator|defibrillator|nebulizer|saline|antibiotics?|analgesics?|antipyretics?|anticoagulants?|antiplatelets?|statins?|diuretics?|steroids?|antihistamines?|paracetamol|ibuprofen|diclofenac|aspirin|metformin|amoxicillin|azithromycin|ciprofloxacin|ceftriaxone|warfarin|heparin|epinephrine|adrenaline|salbutamol|atorvastatin|amlodipine|pantoprazole|omeprazole|side\s*effects?|contraindications?|drug\s*interactions?|overdose|pregnan(?:cy|t)|prenatal|antenatal|postpartum|pediatric|neonatal|vaccin(?:e|es|ation)|immunization|cbc|lft|rft|kft|lipid|cholesterol|triglyceride|triglycerides|hemoglobin|hb|wbc|rbc|platelets?|creatinine|bilirubin|sgot|sgpt|ast|alt|urea|bun|potassium|sodium|calcium|troponin|d-dimer|crp|esr|ferritin|vitamins?|anemia|kidneys?|renal|liver|hepatic|lungs?|pulmonary|brain|neuro(?:logy)?|ortho(?:pedics)?|bones?|joints?|spine|skin|dermat(?:ology)?|eyes?|ears?|nose|throat|ent|dental|tooth|stomach|abdomen|gastric|ulcer|appendix|gallbladder|pancreas|urology|gynec|cardio|oncology|cancer|tumor|psychiat|depression|anxiety|therapy|surgery|post-op|pre-op|bmi|dehydration|ors|physiotherapy|rehab|urine|urination|stool|sputum|biopsy|bukhar|tabiyat|dard|khansi|zukam|ulti|dast|chakkar|sujan|chot|khujli|kamzori|bimaar|bimari|ilaj|dawa|dawai|goli|diet\s+for|foods?\s+for)\b/i';
    if (preg_match($medicalPattern, $lower)) {
        return true;
    }

    if (preg_match('/\b[a-z]{4,}(?:itis|osis|emia|pathy|ectomy|otomy|plasty|scopy|algia|uria|rrhea|plegia|mycin|cillin|prazole|statin|sartan|dipine|formin|olol|vir|azole|zepam|codone|profen)\b/i', $lower)) {
        return true;
    }

    if ($conn instanceof mysqli) {
        $dRes = @$conn->query("SELECT name FROM doctors WHERE hospital_id = " . (int)$hospitalId . " LIMIT 25");
        if ($dRes) {
            while ($dr = $dRes->fetch_assoc()) {
                $parts = array_filter(preg_split('/[\s\.]+/', strtolower($dr['name'] ?? '')), fn($w) => strlen($w) >= 4 && $w !== 'dr');
                foreach ($parts as $pw) {
                    if (preg_match('/\b' . preg_quote($pw, '/') . '\b/i', $lower)) {
                        return true;
                    }
                }
            }
        }
    }

    $words = preg_split('/\s+/', $lower);
    if (!empty($rawHistory) && count($words) <= 12 && preg_match('/\b(only|filter|male|female|now|also|them|those|his|her|their|more|details|list|all|top|oldest|youngest|icu|opd|ward|available|today|yesterday|yes|no|confirm|cancel|approve|reject|which|how\s+many|sort|age|phone|mobile|address|vitals|files|prescriptions|appointments|diagnoses|beds|change|chnage|chang|update|updte|edit|edite|modify|rename|set|father|surname|name|emergency|demographics)\b/i', $lower)) {
        return true;
    }

    return false;
}

/**
 * Lightweight 1-token LLM domain gatekeeper using active provider config.
 */
function verifyDomainWithProvider($message, $aiConfig) {
    if (!function_exists('llmChat')) return false;
    $gateSystem = "You are a strict domain classifier for CarePlus / BHOOMA Hospital AI.\n"
        . "Reply with STRICTLY ONE WORD: ALLOW or REFUSE.\n"
        . "Reply ALLOW if and only if the query asks about:\n"
        . "1. Human medicine, health, diseases, symptoms, clinical conditions, anatomy, pharmacology, lab tests, first aid, emergencies, or patient nutrition/recovery.\n"
        . "2. Hospital operations, patients, doctors, staff, beds, appointments, charges, telemedicine, OR the 29-table CarePlus HMS MySQL database & SQL.\n"
        . "Reply REFUSE for EVERYTHING else (movies, cinema, songs, music, sports, games, recipes outside clinical diet, politics, weather, celebrities, history, geography, jokes, stories, non-hospital coding, or general trivia).";

    $resp = llmChat($aiConfig, [
        ['role' => 'user', 'content' => "Classify: \"" . str_replace(["\r", "\n"], ' ', $message) . "\""]
    ], $gateSystem, ['temperature' => 0.0, 'num_predict' => 8, 'think' => false]);

    if (!empty($resp['error'])) {
        return false;
    }
    $verdict = strtoupper(trim((string)($resp['message']['content'] ?? '')));
    return preg_match('/\bALLOW\b/', $verdict) === 1;
}

function verifyDomainWithOllama($message, $model, $ollamaUrl) {
    return verifyDomainWithProvider($message, ['provider' => 'ollama', 'default_model' => $model, 'ollama_url' => $ollamaUrl]);
}

/**
 * Classifies user intent into high-level domain mode before Phase 1.
 */
function classifyHighLevelIntent($message, $activeEntity) {
    $trimmed = trim($message);
    $lower = strtolower($trimmed);

    if (preg_match('/\b(plain_password|face_descriptor|password\s*hash|all\s+(?:staff\s+)?passwords?|dump\s+(?:the\s+)?database|drop\s+table|truncate\s+table)\b/i', $lower)) {
        return 'security';
    }
    if (isExplicitlyOffTopic($trimmed)) {
        return 'off_topic';
    }
    if (preg_match('/^(hi+|hello+|hey+|hola|namaste|good\s*(morning|afternoon|evening))\b[\s!.,?]*$/i', $trimmed)) {
        return 'greeting';
    }
    if (preg_match('/^(thanks|thank\s+you|thx|ok\s*thanks|okay\s*thanks|bye|goodbye)\b[\s!.,?]*$/i', $trimmed)) {
        return 'ack';
    }
    if (preg_match('/\b(full\s*access|access\s*(of|to)?\s*(the\s*)?database|database\s*access|what\s*(can\s*you|data\s*can\s*you)\s*(do|access|query))\b/i', $trimmed)) {
        return 'capabilities';
    }

    // Clinical Vitals Early Warning Scan
    if (preg_match('/\b(scan\s+(?:inpatient\s+)?vitals|early\s*warning|ews|critical\s+(?:ward|inpatient|patients)|vitals?\s*risk)\b/i', $lower)) {
        return 'vitals_risk_scan';
    }

    // Discharge summary / Shift handover
    if (!empty($activeEntity['active_patient']) && preg_match('/\b(discharge\s*summary|shift\s*handover|handover\s*note|clinical\s*summary)\b/i', $lower)) {
        return 'discharge_summary';
    }

    // File vision analysis trigger ("analyze file #12" or "analyze report")
    if (preg_match('/\b(analyze|read|interpret|inspect|ocr)\b.{0,30}\b(file|image|scan|report|x-?ray|prescription)\b/i', $lower)) {
        return 'vision_request';
    }

    $asksSchema = (bool)preg_match('/\b(all\s*tables|tables?\s*(?:in|of)\s*(?:the\s*)?(?:db|database)|database\s*(?:schema|structure|tables?|design|diagram|relations?|relationships?)|table\s*relations(?:hips?)?|relactions?|foreign\s*keys?|primary\s*keys?|er\s*diagram|entity\s*relationship|how\s*(?:are|do)\s*(?:all\s*)?(?:the\s*)?tables?\s*(?:connected|linked|related|joined)|how\s+\w+\s+(?:table\s+)?(?:relates?|connects?|links?|joins?)\s+(?:to|with)\s+\w+|explain\s+(?:the\s+)?(?:db|database|tables?|schema|columns?)|show\s+(?:db|database)\s*(?:schema|tables?|relations?)|list\s+all\s+tables|what\s+columns\s+(?:are\s+)?in\s+\w+)\b/i', $lower);
    if (!$asksSchema && preg_match('/\b(?:how\s+(?:do|does|are|can)|explain\s+how|what\s+is\s+the\s+relation(?:ship)?)\b.{0,140}\b(?:relat(?:e|es|ed|ing|ion(?:ships?)?)|connect(?:s|ed|ing)?|link(?:s|ed|ing)?|join(?:s|ed|ing)?|map(?:ped|s)?)\b/i', $lower)) {
        $asksSchema = true;
    }
    if (!$asksSchema && preg_match('/\b(schema|columns?|foreign\s*key|primary\s*key|relationship|connected|linked|join\s+path|data\s*base)\b/i', $lower)) {
        $asksSchema = true;
    }
    if ($asksSchema) {
        return 'schema';
    }

    if (!empty($activeEntity['active_patient']) && ($activeEntity['intent'] ?? 'general') !== 'general') {
        return 'patient_entity';
    }

    $asksWorkflow = (bool)preg_match('/\b(how\s+(?:does|do)\s+(?:the\s+)?(?:[\w-]+\s+){0,3}(?:opd|queue|6-stage|six\s*stage|triage|selfie\s*attendance|face\s*attendance|geofence|qr\s*card|college\s*mode|client\s*mode|bhooma|bed\s*discharge|admission|online\s*consultation|telemedicine|system)\s+work|explain\s+(?:the\s+)?(?:6-stage\s+)?(?:opd\s+queue|hospital\s+workflow|stages?|college\s+mode|bhooma\s+ai)|what\s+(?:are\s+the\s+)?(?:stages?|features|modules)\s+of\s+(?:the\s+)?(?:opd\s+queue|queue|hms|system))\b/i', $lower);
    if ($asksWorkflow) {
        return 'workflow';
    }

    $hasClinicalKeywords = (bool)preg_match('/\b(what\s+(?:is|are)|symptoms?\s+(?:of|for)|causes?\s+of|treatment\s+(?:of|for)|how\s+to\s+(?:treat|manage|handle)|what\s+to\s+do\b|first\s*aid|emergency\s*protocol|protocol\s+for|code\s+blue|code\s+red|triage|normal\s+(?:range|value|bp|blood\s*pressure|spo2|pulse|heart\s*rate|temp|temperature|sugar|glucose|hba1c|creatinine|hemoglobin|hb|platelet|wbc)|side\s*effects?|contraindications?|drug\s*interaction|dosage\s+(?:of|for)|difference\s+between|chest\s+pain|anaphylaxis|stroke\b|sepsis|dengue|snake\s*bite|cardiac\s+arrest|myocardial|hypertension|hypotension|diabetes|hypoglycemia|hyperglycemia|asthma|copd|pneumonia|fracture|burn|seizure|hyperpyrexia|ekg|ecg|troponin|cbc|lft|rft|abg|lipid\s+profile|metformin|amoxicillin|paracetamol|aspirin|warfarin|insulin|epinephrine|salbutamol|atorvastatin|amlodipine|pantoprazole|ceftriaxone|antibiotic)\b/i', $lower);
    $asksHospitalDbRecords = (bool)preg_match('/\b(find\s+(?:all\s+)?patients?|list\s+(?:all\s+)?patients?|show\s+(?:me\s+)?(?:all\s+)?patients?|how\s+many\s+patients?|count\s+patients?|patients?\s+with\s+blood|blood\s+group\s+[abo]|appointments?\s+(?:today|for|list|scheduled)|prescriptions?\s+(?:for|given|issued|list)|diagnoses?\s+(?:for|recorded|list)|available\s+beds?|occupied\s+beds?|bed\s+status|which\s+doctor|all\s+doctors|staff\s+(?:attendance|present|absent)|consultation\s+(?:fee|fees|charge|charges)|online\s+consultations?\s+(?:list|status|count)|vitals?\s+(?:for|of)\s+[a-z]+|chart|graph|breakdown)\b/i', $lower);

    if ($hasClinicalKeywords && !$asksHospitalDbRecords && empty($activeEntity['active_patient'])) {
        return 'medical';
    }

    return 'auto';
}

function buildSchemaExplanationPayload($conn, $hospitalId, $message) {
    $live = getLiveSchemaAndRelationsArray($conn, $hospitalId);
    $lower = strtolower($message);

    $mentionedTables = [];
    foreach (array_keys($live['tables']) as $tbl) {
        if (strpos($lower, strtolower($tbl)) !== false) {
            $mentionedTables[] = $tbl;
        }
    }

    $tableSummaryRows = [];
    $allRels = $live['relationships'];
    $targets = !empty($mentionedTables) ? $mentionedTables : array_keys($live['tables']);

    foreach ($targets as $tName) {
        if (!isset($live['tables'][$tName])) continue;
        $tInfo = $live['tables'][$tName];
        $colNames = array_map(fn($c) => $c['field'] . ($c['key'] === 'PRI' ? ' [PK]' : ($c['key'] === 'MUL' ? ' [FK]' : '')), $tInfo['columns']);

        $relLinks = [];
        foreach ($allRels as $r) {
            if (strpos($r['from'], "$tName.") === 0) {
                $relLinks[] = "-> {$r['to']} ({$r['type']})";
            } elseif (strpos($r['to'], "$tName.") === 0) {
                $relLinks[] = "<- {$r['from']} ({$r['type']})";
            }
        }

        $tableSummaryRows[] = [
            'table_name' => $tName,
            'rows' => $tInfo['row_count'],
            'primary_key' => implode(', ', $tInfo['primary_keys']) ?: '-',
            'columns_count' => count($tInfo['columns']),
            'relationships' => !empty($relLinks) ? implode(' | ', array_slice($relLinks, 0, 4)) : 'Standalone / System',
            'columns' => implode(', ', $colNames)
        ];
    }

    $contextStr = "LIVE DATABASE INSPECTION: Total {$live['table_count']} Tables in `hospital_db`\n\n";
    $contextStr .= getHospitalDatabaseArchitecture() . "\n\n";
    if (!empty($mentionedTables)) {
        $contextStr .= "USER SPECIFICALLY ASKED ABOUT TABLE(S): " . implode(', ', $mentionedTables) . "\n";
        foreach ($mentionedTables as $mt) {
            if (isset($live['tables'][$mt])) {
                $contextStr .= getTableDescription($conn, $mt) . "Live Row Count: " . $live['tables'][$mt]['row_count'] . "\n\n";
            }
        }
    }

    return [
        'context_text' => $contextStr,
        'table_rows' => $tableSummaryRows,
        'table_count' => $live['table_count'],
        'mentioned_tables' => $mentionedTables
    ];
}

function buildFallbackSelectQuery($conn, $hospitalId, $message) {
    $hospitalId = (int)$hospitalId;
    $userLower = strtolower($message);

    $bg = null;
    if (preg_match('/\b(A\+|A-|B\+|B-|AB\+|AB-|O\+|O-)(?=[^a-zA-Z0-9]|$)/i', $message, $bgM)) {
        $bg = strtoupper($bgM[1]);
    }
    $gender = null;
    if (preg_match('/\b(male|purush|men|man|boy)\b/i', $message)) $gender = 'Male';
    elseif (preg_match('/\b(female|mahila|women|woman|girl)\b/i', $message)) $gender = 'Female';

    if (preg_match('/\b(oldest|oledst|eldest|maximum age|highest age|most aged)\b/i', $message)) {
        return "SELECT id, name, surname, gender, blood_group, age, phone FROM patients WHERE hospital_id = $hospitalId AND age IS NOT NULL AND age != '' ORDER BY CAST(age AS UNSIGNED) DESC LIMIT 1;";
    }
    if (preg_match('/\b(youngest|smallest child|lowest age|minimum age)\b/i', $message)) {
        return "SELECT id, name, surname, gender, blood_group, age, phone FROM patients WHERE hospital_id = $hospitalId AND CAST(age AS UNSIGNED) > 0 ORDER BY CAST(age AS UNSIGNED) ASC LIMIT 1;";
    }
    if ($bg !== null || $gender !== null) {
        $where = ["hospital_id = $hospitalId"];
        if ($bg !== null) $where[] = "blood_group = '$bg'";
        if ($gender !== null) $where[] = "gender = '$gender'";
        return "SELECT id, name, surname, gender, blood_group, age, phone FROM patients WHERE " . implode(' AND ', $where) . " LIMIT 100;";
    }
    if (preg_match('/\b(doctors?|docters?|physicians?|specialists?)\b/i', $userLower)) {
        if (preg_match('/\b(most|top|maximum|highest)\s+(?:appointment|booking)/i', $userLower) || preg_match('/witch docter haave most/i', $userLower)) {
            return "SELECT d.id, d.name, d.degree, d.experience, COUNT(a.id) AS total_appointments FROM doctors d LEFT JOIN appointments a ON d.id = a.doctor_id WHERE d.hospital_id = $hospitalId GROUP BY d.id, d.name, d.degree, d.experience ORDER BY total_appointments DESC LIMIT 5;";
        }
        if (preg_match('/\b(schedules?|timings?|slots?)\b/i', $userLower)) {
            return "SELECT d.name AS doctor_name, dds.day_of_week, dds.is_available, dds.start_time, dds.end_time, dds.duration_minutes FROM doctor_day_schedules dds JOIN doctors d ON dds.doctor_id = d.id WHERE d.hospital_id = $hospitalId ORDER BY d.name, FIELD(dds.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday');";
        }
        return "SELECT d.id, d.name, d.degree, d.experience, d.phone, COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General Medicine') AS departments FROM doctors d LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id WHERE d.hospital_id = $hospitalId GROUP BY d.id LIMIT 50;";
    }
    if (preg_match('/\b(vitals?|bp|pulse|spo2|observations?)\b/i', $userLower)) {
        return "SELECT bo.bed_number, bo.patient_id, CONCAT(p.name, ' ', COALESCE(p.surname,'')) AS patient_name, bo.observed_at, bo.vital_bp, bo.vital_pulse, bo.vital_spo2, bo.vital_temp, bo.vital_resp, bo.notes FROM bed_observations bo LEFT JOIN patients p ON bo.patient_id = p.id WHERE bo.hospital_id = $hospitalId ORDER BY bo.observed_at DESC LIMIT 50;";
    }
    if (preg_match('/\bdepartment/i', $userLower)) {
        return "SELECT dep.id, dep.name, COUNT(DISTINCT COALESCE(dc.doctor_id, d.id)) AS doctor_count FROM departments dep LEFT JOIN doctor_categories dc ON dep.id = dc.department_id LEFT JOIN doctors d ON d.department_id = dep.id WHERE dep.hospital_id = $hospitalId GROUP BY dep.id, dep.name;";
    }
    if (preg_match('/\b(bed|beds|room|rooms|ward|wards|icu)\b/i', $userLower)) {
        if (preg_match('/\b(available|vacant|free|empty|khali)\b/i', $userLower)) {
            return "SELECT bed_number, type, wing, status FROM beds WHERE hospital_id = $hospitalId AND status = 'Available' ORDER BY type, bed_number;";
        }
        if (preg_match('/\b(occupied|admitted)\b/i', $userLower)) {
            return "SELECT b.bed_number, b.type, b.wing, p.id AS patient_id, CONCAT(p.name, ' ', COALESCE(p.surname,'')) AS patient_name, p.age, p.blood_group FROM beds b JOIN patients p ON b.patient_id = p.id WHERE b.hospital_id = $hospitalId AND b.status = 'Occupied';";
        }
        return "SELECT b.bed_number, b.type, b.wing, b.status, b.patient_id, CONCAT(p.name, ' ', COALESCE(p.surname,'')) AS patient_name FROM beds b LEFT JOIN patients p ON b.patient_id = p.id WHERE b.hospital_id = $hospitalId ORDER BY b.type, b.bed_number;";
    }
    if (preg_match('/\b(staff|attendance|present|absent|on duty|nurses?)\b/i', $userLower)) {
        return "SELECT s.staff_code, CONCAT(s.first_name, ' ', COALESCE(s.last_name,'')) AS staff_name, s.role, s.department, s.shift, COALESCE(sa.status, 'Unmarked') AS attendance_status, sa.check_in_time, sa.check_in_method FROM staff s LEFT JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.date = CURDATE() WHERE s.hospital_id = $hospitalId ORDER BY s.department, s.first_name;";
    }
    if (preg_match('/\b(charges?|fees?|prices?|tariffs?|costs?)\b/i', $userLower)) {
        return "SELECT charge_type, charge_name, amount, is_active FROM consultation_charges WHERE hospital_id = $hospitalId AND is_active = 1;";
    }
    if (preg_match('/\b(online consultations?|telemedicine|video consults?)\b/i', $userLower)) {
        return "SELECT oc.id, oc.patient_id, CONCAT(p.name, ' ', COALESCE(p.surname,'')) AS patient_name, COALESCE(d.name, CONCAT(s.first_name,' ',s.last_name)) AS doctor_name, oc.status, oc.consultation_fee, oc.fee_status, oc.started_at FROM online_consultations oc LEFT JOIN patients p ON oc.patient_id = p.id LEFT JOIN doctors d ON oc.doctor_id = d.id LEFT JOIN staff s ON oc.doctor_id = s.staff_code WHERE oc.hospital_id = $hospitalId ORDER BY oc.started_at DESC LIMIT 50;";
    }
    if (preg_match('/\b(prescriptions?|medicines?|drugs?|tablets?|dawa)\b/i', $userLower)) {
        return "SELECT pr.medicine_name, pr.dosage, pr.frequency, pr.duration, pr.instructions, p.id AS patient_id, CONCAT(p.name, ' ', COALESCE(p.surname,'')) AS patient_name, a.date FROM prescriptions pr JOIN appointments a ON pr.appointment_id = a.id JOIN patients p ON a.patient_id = p.id WHERE a.hospital_id = $hospitalId ORDER BY pr.id DESC LIMIT 50;";
    }
    if (preg_match('/\b(diagnos(?:is|es|tic)?|diseases?)\b/i', $userLower)) {
        return "SELECT dg.description AS diagnosis, p.id AS patient_id, CONCAT(p.name, ' ', COALESCE(p.surname,'')) AS patient_name, d.name AS doctor_name, a.date FROM diagnoses dg JOIN appointments a ON dg.appointment_id = a.id JOIN patients p ON a.patient_id = p.id LEFT JOIN doctors d ON a.doctor_id = d.id WHERE a.hospital_id = $hospitalId ORDER BY dg.id DESC LIMIT 50;";
    }
    if (preg_match('/\b(appointments?|queues?|tokens?|bookings?)\b/i', $userLower)) {
        return "SELECT a.id, a.date, a.slot, a.token_number, a.type, a.status, a.stage, CONCAT(p.name, ' ', COALESCE(p.surname,'')) AS patient_name, d.name AS doctor_name FROM appointments a LEFT JOIN patients p ON a.patient_id = p.id LEFT JOIN doctors d ON a.doctor_id = d.id WHERE a.hospital_id = $hospitalId ORDER BY a.date DESC, a.id DESC LIMIT 50;";
    }
    if (preg_match('/\b(geofences?|radius|gps|boundary|boundaries)\b/i', $userLower)) {
        return "SELECT id, name, latitude, longitude, radius_meters FROM hospital_geofence WHERE hospital_id = $hospitalId LIMIT 5;";
    }
    if (preg_match('/\b(permissions?|rights)\b/i', $userLower)) {
        return "SELECT s.staff_code, CONCAT(s.first_name, ' ', COALESCE(s.last_name,'')) AS staff_name, s.role, sp.permission_key, sp.permission_value FROM staff_permissions sp JOIN staff s ON sp.staff_id = s.id WHERE s.hospital_id = $hospitalId LIMIT 50;";
    }
    if (preg_match('/\b(file audit logs?|audit logs?|ai logs?|action logs?)\b/i', $userLower)) {
        if (strpos($userLower, 'file') !== false) {
            return "SELECT id, patient_id, file_id, action, staff_name, details, created_at FROM file_audit_log WHERE hospital_id = $hospitalId ORDER BY id DESC LIMIT 50;";
        }
        return "SELECT id, user_id, user_role, action_type, target_table, rows_affected, success, created_at FROM ai_action_log WHERE hospital_id = $hospitalId ORDER BY id DESC LIMIT 50;";
    }
    if (preg_match('/\b(patient|patients|mareez)\b/i', $userLower)) {
        return "SELECT id, name, surname, gender, blood_group, age, phone FROM patients WHERE hospital_id = $hospitalId ORDER BY id DESC LIMIT 50;";
    }

    return null;
}

/**
 * Executes a validated SELECT query, with automatic 1-turn SQL self-correction if MySQL rejects it.
 */
function executeSqlWithSelfCorrection($conn, $hospitalId, $rawSql, $staffRole, $message, $aiConfig, $schema) {
    $allowedTables = function_exists('getAllowedTables') ? getAllowedTables($staffRole) : [];
    $sanitizeResult = sanitizeReadQuery($rawSql, $hospitalId, $allowedTables, $message);

    if (!$sanitizeResult['valid']) {
        return ['results' => null, 'sql' => null, 'error' => $sanitizeResult['error']];
    }

    $sqlToExecute = $sanitizeResult['sql'];
    $mysqlError = null;

    try {
        $res = @$conn->query($sqlToExecute);
        if ($res && $res instanceof mysqli_result) {
            $rows = [];
            while ($r = $res->fetch_assoc()) {
                unset($r['password'], $r['plain_password'], $r['face_descriptor']);
                $rows[] = $r;
            }
            return ['results' => $rows, 'sql' => $sqlToExecute, 'error' => null];
        }
        $mysqlError = $conn->error ?: 'Unknown SQL error';
    } catch (Throwable $e) {
        $mysqlError = $e->getMessage();
    }

    // 1-shot SQL self-correction via active provider
    error_log("HMS AI SQL Error (attempting self-repair): $mysqlError | SQL: $sqlToExecute");
    if (function_exists('llmChat')) {
        $repairPrompt = "You are a MySQL SQL repair assistant.\n"
            . "Schema:\n$schema\n\n"
            . "User question: \"$message\"\n"
            . "Failed SQL: $sqlToExecute\n"
            . "MySQL Error: $mysqlError\n\n"
            . "Return ONLY valid repaired ```sql SELECT ... ```.";

        $repairResp = llmChat($aiConfig, [
            ['role' => 'user', 'content' => $repairPrompt]
        ], '', ['temperature' => 0.05, 'num_predict' => 350, 'think' => false]);

        $repairText = $repairResp['message']['content'] ?? '';
        $fixedSql = null;
        if (preg_match('/```sql\s*(.*?)\s*```/is', $repairText, $rm)) {
            $fixedSql = trim($rm[1]);
        } elseif (preg_match('/^\s*(SELECT\s+.+)/is', trim($repairText), $rm)) {
            $fixedSql = trim($rm[1]);
        }

        if ($fixedSql) {
            $reSanitize = sanitizeReadQuery($fixedSql, $hospitalId, $allowedTables, $message);
            if ($reSanitize['valid']) {
                try {
                    $res2 = @$conn->query($reSanitize['sql']);
                    if ($res2 && $res2 instanceof mysqli_result) {
                        $rows = [];
                        while ($r = $res2->fetch_assoc()) {
                            unset($r['password'], $r['plain_password'], $r['face_descriptor']);
                            $rows[] = $r;
                        }
                        return ['results' => $rows, 'sql' => $reSanitize['sql'], 'error' => null];
                    }
                } catch (Throwable $e) {}
            }
        }
    }

    $fbSql = buildFallbackSelectQuery($conn, $hospitalId, $message);
    if ($fbSql) {
        $fbSanitize = sanitizeReadQuery($fbSql, $hospitalId, $allowedTables, $message);
        if ($fbSanitize['valid']) {
            try {
                $res3 = @$conn->query($fbSanitize['sql']);
                if ($res3 && $res3 instanceof mysqli_result) {
                    $rows = [];
                    while ($r = $res3->fetch_assoc()) {
                        unset($r['password'], $r['plain_password'], $r['face_descriptor']);
                        $rows[] = $r;
                    }
                    return ['results' => $rows, 'sql' => $fbSanitize['sql'], 'error' => null];
                }
            } catch (Throwable $e) {}
        }
    }

    return ['results' => null, 'sql' => $sqlToExecute, 'error' => $mysqlError];
}

/**
 * Deterministic fast-path formatter for standard database and file results (0ms, 0 hallucinations).
 */
function formatDeterministicDbSummary($hospitalName, $dbResults, $synthesisPatientFiles = null, $safetyAlerts = []) {
    $alertPrefix = !empty($safetyAlerts) ? implode("\n", $safetyAlerts) . "\n\n" : '';

    if ($synthesisPatientFiles !== null) {
        $files = $synthesisPatientFiles['files'] ?? [];
        if (empty($files)) {
            return $alertPrefix . "No uploaded medical files or images were found for this patient in **$hospitalName**.";
        }
        $lines = [$alertPrefix . "Found **" . count($files) . "** medical file(s) on record:\n"];
        foreach ($files as $idx => $f) {
            $icon = !empty($f['is_image']) ? '🖼️' : '📄';
            $name = $f['file_name'] ?: ($f['title'] ?? 'Medical Document');
            $cat = $f['category'] ?: 'Record';
            $url = $f['file_url'] ?? '#';
            $lines[] = ($idx + 1) . ". $icon **$name** ($cat) — [View File]($url)";
        }
        $lines[] = "\n*Tip: Click the paperclip icon or ask `Analyze file #" . ($files[0]['id'] ?? '') . "` for AI vision analysis.*";
        return implode("\n", $lines);
    }

    if (empty($dbResults)) {
        return $alertPrefix . "No matching records were found in **$hospitalName** for your query.";
    }

    $cnt = count($dbResults);
    if ($cnt === 1 && count($dbResults[0]) === 1) {
        $k = array_key_first($dbResults[0]);
        $v = $dbResults[0][$k];
        $lbl = ucwords(str_replace('_', ' ', (string)$k));
        return $alertPrefix . "• **$lbl:** **$v**";
    }

    $lines = [$alertPrefix . "Found **$cnt** matching record(s) in **$hospitalName**:\n"];
    foreach (array_slice($dbResults, 0, 12) as $row) {
        $parts = [];
        foreach ($row as $k => $v) {
            if ($v !== null && $v !== '') {
                $parts[] = "**" . ucwords(str_replace('_', ' ', (string)$k)) . ":** $v";
            }
        }
        if (!empty($parts)) {
            $lines[] = "• " . implode(' | ', array_slice($parts, 0, 6));
        }
    }
    if ($cnt > 12) {
        $lines[] = "\n*Showing top 12 in summary — all $cnt records are displayed in the interactive table below.*";
    }
    return implode("\n", $lines);
}

function buildContextualSuggestions($mode, $activeEntity = null) {
    switch ($mode) {
        case 'schema':
            return [
                "How are prescriptions linked to patients and doctors?",
                "Explain beds and bed_observations relationship",
                "Show appointments by department as a chart",
                "How does doctor_categories connect doctors & departments?"
            ];
        case 'medical':
        case 'vision':
            return [
                "Scan inpatient vitals risk and early warning alerts",
                "Show available ICU beds right now",
                "List specialists and departments on staff",
                "Normal adult vital signs & critical thresholds"
            ];
        case 'patient_entity':
        case 'discharge':
            $pName = trim(($activeEntity['active_patient']['name'] ?? '') . ' ' . ($activeEntity['active_patient']['surname'] ?? ''));
            return [
                "Generate discharge summary for $pName",
                "Show vitals for $pName",
                "Show prescriptions for $pName",
                "Show medical files for $pName"
            ];
        case 'off_topic':
            return [
                "Normal adult vital signs & lab ranges",
                "Chest pain acute cardiac triage protocol",
                "Scan inpatient vitals risk",
                "Show available beds & doctors on staff"
            ];
        default:
            return [
                "Scan inpatient vitals risk",
                "Show appointments by department as a chart",
                "Show available beds by ward",
                "Who is present today in staff?"
            ];
    }
}

/**
 * Parses Phase 1 output (supports strict JSON Schema output and fallback markdown SQL/JSON blocks).
 */
function parsePhase1Response($intentContent) {
    $trimmed = trim((string)$intentContent);
    if ($trimmed === '') return ['intent' => 'none'];

    // Strip accidental markdown fences around JSON
    $jsonCand = preg_replace('/^```(?:json)?\s*|\s*```$/is', '', $trimmed);
    $decoded = json_decode($jsonCand, true);
    if (is_array($decoded) && isset($decoded['intent'])) {
        return $decoded;
    }

    if (preg_match('/^CLARIFY:\s*(.*)/is', $trimmed, $mc)) {
        return ['intent' => 'clarify', 'clarification_question' => trim($mc[1])];
    }
    if (preg_match('/```sql\s*(.*?)\s*```/is', $trimmed, $ms)) {
        return ['intent' => 'sql_read', 'sql' => trim($ms[1])];
    }
    if (preg_match('/^\s*((?:SELECT|WITH|SHOW|DESCRIBE)\s+.+)/is', $trimmed, $ms)) {
        return ['intent' => 'sql_read', 'sql' => rtrim(trim($ms[1]), ';')];
    }
    if (preg_match('/```json\s*(.*?)\s*```/is', $trimmed, $mj)) {
        $sub = json_decode(trim($mj[1]), true);
        if (is_array($sub)) {
            if (isset($sub['intent'])) return $sub;
            return ['intent' => 'db_write', 'legacy_json' => $sub];
        }
    }
    if (strtoupper($trimmed) === 'NO_SQL') {
        return ['intent' => 'medical'];
    }
    return ['intent' => 'none'];
}

/**
 * Core Unified AI Request Pipeline.
 */
function runHospitalAiPipeline($conn, $hospitalId, $hospitalName, $staffRole, $pageContext, $message, $history = [], $rawHistory = [], $streamCallback = null, $conversationId = null, $extraOptions = []) {
    $aiConfig = loadAiConfig($conn, $hospitalId);
    $provider = $aiConfig['provider'] ?? 'ollama';
    $sqlModel = $aiConfig['default_model'] ?? DEFAULT_MODEL;
    $medicalModel = !empty($aiConfig['medical_model']) ? $aiConfig['medical_model'] : $sqlModel;
    $isHybridExternal = ($provider === 'openai_api') && !empty($aiConfig['hybrid_privacy_mode']);

    $dateTime = date('Y-m-d H:i:s');
    $todayStats = getTodayStats($conn, $hospitalId);
    $dynamicCtxPrefix = formatDynamicUserContext($pageContext, $dateTime, $todayStats);

    $emit = function ($type, $payload) use ($streamCallback) {
        if (is_callable($streamCallback)) {
            $streamCallback($type, $payload);
        }
    };

    // --------------------------------------------------------
    // FEATURE A: DIRECT VISION / MEDICAL FILE ANALYSIS
    // --------------------------------------------------------
    $fileIdOpt = (int)($extraOptions['file_id'] ?? 0);
    $imgB64Opt = $extraOptions['uploaded_image_b64'] ?? null;
    if ($fileIdOpt > 0 || !empty($imgB64Opt)) {
        $visionRes = analyzePatientFileWithAi(
            $conn,
            $hospitalId,
            $fileIdOpt,
            $message,
            $aiConfig,
            $imgB64Opt,
            $extraOptions['uploaded_image_name'] ?? null
        );
        $visText = !empty($visionRes['success'])
            ? $visionRes['response']
            : ("### Vision Analysis Notice\n• " . ($visionRes['error'] ?? 'Could not analyze image.'));
        $emit('chunk', ['content' => $visText]);
        $suggs = buildContextualSuggestions('vision');
        $emit('suggestions', ['suggestions' => $suggs]);
        return [
            'response' => $visText,
            'sql' => null,
            'results' => null,
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggs,
            'mode' => 'vision',
            'model_used' => $visionRes['model'] ?? $medicalModel
        ];
    }

    $activeEntity = resolveActiveEntityContext($conn, $hospitalId, $message, $rawHistory);
    $highLevelIntent = classifyHighLevelIntent($message, $activeEntity);

    // --------------------------------------------------------
    // CASE 0: SECURITY / CREDENTIAL / DESTRUCTIVE GUARD
    // --------------------------------------------------------
    if ($highLevelIntent === 'security') {
        $secText = "### Access Blocked by HMS Security Policy\n"
            . "• Authentication secrets (`password`, `plain_password`), 128-D biometric templates (`face_descriptor`), and destructive schema/database commands (`DROP`, `TRUNCATE`, mass `DELETE`) are **strictly protected** and cannot be queried or exported.\n"
            . "• You can safely query non-sensitive workforce directory details (staff code, name, role, department, shift, and attendance status).";
        $suggestions = buildContextualSuggestions('general');
        $emit('chunk', ['content' => $secText]);
        $emit('suggestions', ['suggestions' => $suggestions]);
        return [
            'response' => $secText,
            'sql' => null,
            'results' => null,
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggestions,
            'mode' => 'security',
            'model_used' => $sqlModel
        ];
    }

    // --------------------------------------------------------
    // CASE 0b: OFF-TOPIC REFUSAL CHECK
    // --------------------------------------------------------
    $returnOffTopic = function () use ($emit, $sqlModel) {
        $refusalText = "### Medical & Hospital Scope Only\n"
            . "I am **BHOOMA AI**, strictly dedicated to **Medical & Clinical Guidance**, **Hospital Operations**, and the **29-Table CarePlus HMS Database** — I cannot answer non-medical, entertainment, sports, or general off-topic questions.\n\n"
            . "**Ask me instead about:**\n"
            . "• **Medical & Clinical:** Vital signs, lab ranges, allergy safety, emergency triage, or inpatient risk scans\n"
            . "• **Hospital Operations:** Patient lookup, OPD queue, available beds, charts, doctors, or staff attendance\n"
            . "• **Database Architecture:** Any of the **29 `hospital_db` tables** and relationships";
        $suggestions = buildContextualSuggestions('off_topic');
        $emit('chunk', ['content' => $refusalText]);
        $emit('suggestions', ['suggestions' => $suggestions]);
        return [
            'response' => $refusalText,
            'sql' => null,
            'results' => null,
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggestions,
            'mode' => 'off_topic',
            'model_used' => $sqlModel
        ];
    };

    if ($highLevelIntent === 'off_topic') {
        return $returnOffTopic();
    }

    if (
        $highLevelIntent === 'auto' &&
        !isClearlyInHospitalMedicalDomain($conn, $hospitalId, $message, $activeEntity, $rawHistory) &&
        !verifyDomainWithProvider($message, $aiConfig)
    ) {
        return $returnOffTopic();
    }

    // --------------------------------------------------------
    // CASE 1: GREETING & CLOSING
    // --------------------------------------------------------
    if ($highLevelIntent === 'greeting') {
        $greetingText = "Hello! 👋 Welcome to **$hospitalName** Clinical Intelligence (Engine: `$sqlModel`).\n\n"
            . "Live hospital snapshot: **$todayStats**.\n\n"
            . "Ask me for patient dossiers, SQL lookups, analytics charts, inpatient vitals risk scans, discharge summaries, or clinical triage protocols.";
        $suggestions = buildContextualSuggestions('general');
        $emit('chunk', ['content' => $greetingText]);
        $emit('suggestions', ['suggestions' => $suggestions]);
        return [
            'response' => $greetingText,
            'sql' => null,
            'results' => null,
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggestions,
            'mode' => 'greeting',
            'model_used' => $sqlModel
        ];
    }
    if ($highLevelIntent === 'ack') {
        $ackText = "You're welcome! Let me know whenever you need clinical guidance, hospital lookups, or database assistance.";
        $suggestions = buildContextualSuggestions('general');
        $emit('chunk', ['content' => $ackText]);
        $emit('suggestions', ['suggestions' => $suggestions]);
        return [
            'response' => $ackText,
            'sql' => null,
            'results' => null,
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggestions,
            'mode' => 'greeting',
            'model_used' => $sqlModel
        ];
    }

    // --------------------------------------------------------
    // FEATURE B: INPATIENT VITALS EARLY WARNING SCAN
    // --------------------------------------------------------
    if ($highLevelIntent === 'vitals_risk_scan') {
        $scan = scanHospitalVitalsRisk($conn, $hospitalId);
        $emit('chunk', ['content' => $scan['summary']]);
        $emit('data', ['results' => $scan['alerts'], 'summary' => count($scan['alerts']) . ' patient vitals evaluated.']);
        $suggs = buildContextualSuggestions('medical');
        $emit('suggestions', ['suggestions' => $suggs]);
        return [
            'response' => $scan['summary'],
            'sql' => $scan['sql'],
            'results' => $scan['alerts'],
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggs,
            'mode' => 'vitals',
            'model_used' => 'deterministic-ews'
        ];
    }

    // --------------------------------------------------------
    // FEATURE C: VISION REQUEST FROM CHAT TEXT ("analyze file #12")
    // --------------------------------------------------------
    if ($highLevelIntent === 'vision_request') {
        $targetFileId = 0;
        if (preg_match('/file\s*#?\s*(\d+)/i', $message, $fm)) {
            $targetFileId = (int)$fm[1];
        } elseif (!empty($activeEntity['active_patient']['id'])) {
            $pidEsc = $conn->real_escape_string($activeEntity['active_patient']['id']);
            $fRow = @$conn->query("SELECT pf.id FROM patient_files pf JOIN patients p ON pf.patient_id = p.id WHERE pf.patient_id = '$pidEsc' AND p.hospital_id = " . (int)$hospitalId . " ORDER BY pf.id DESC LIMIT 1")->fetch_assoc();
            if ($fRow) $targetFileId = (int)$fRow['id'];
        }
        if ($targetFileId > 0) {
            $visionRes = analyzePatientFileWithAi($conn, $hospitalId, $targetFileId, $message, $aiConfig);
            $visText = !empty($visionRes['success'])
                ? $visionRes['response']
                : ("### Vision Analysis Notice\n• " . ($visionRes['error'] ?? 'Could not analyze file.'));
            $emit('chunk', ['content' => $visText]);
            $suggs = buildContextualSuggestions('vision');
            $emit('suggestions', ['suggestions' => $suggs]);
            return [
                'response' => $visText,
                'sql' => null,
                'results' => null,
                'pending_action' => null,
                'form' => null,
                'suggestions' => $suggs,
                'mode' => 'vision',
                'model_used' => $visionRes['model'] ?? $medicalModel
            ];
        }
    }

    // --------------------------------------------------------
    // FEATURE D: CONVERSATIONAL CHART.JS ANALYTICS
    // --------------------------------------------------------
    if ($highLevelIntent === 'auto' && empty($activeEntity['active_patient'])) {
        $chartRes = detectAndBuildChartData($conn, $hospitalId, $message);
        if ($chartRes !== null) {
            $cData = $chartRes['chart'];
            $txt = "### {$cData['title']}\n";
            foreach ($chartRes['results'] as $r) {
                $txt .= "• **{$r['label']}:** {$r['value']}\n";
            }
            $emit('chunk', ['content' => $txt]);
            $emit('chart', ['chart' => $cData]);
            $emit('data', ['results' => $chartRes['results'], 'summary' => count($chartRes['results']) . ' category row(s) charted.']);
            $suggs = buildContextualSuggestions('general');
            $emit('suggestions', ['suggestions' => $suggs]);
            return [
                'response' => $txt,
                'sql' => $chartRes['sql'],
                'results' => $chartRes['results'],
                'chart' => $cData,
                'pending_action' => null,
                'form' => null,
                'suggestions' => $suggs,
                'mode' => 'chart',
                'model_used' => 'deterministic-chart'
            ];
        }
    }

    // --------------------------------------------------------
    // CASE 2: DATABASE CAPABILITIES & LIVE COUNTS
    // --------------------------------------------------------
    if ($highLevelIntent === 'capabilities') {
        $hId = (int)$hospitalId;
        $counts = [];
        $countQueries = [
            'Patients' => "SELECT COUNT(*) FROM patients WHERE hospital_id = $hId",
            'Doctors' => "SELECT COUNT(*) FROM doctors WHERE hospital_id = $hId",
            'Departments' => "SELECT COUNT(*) FROM departments WHERE hospital_id = $hId",
            'Appointments' => "SELECT COUNT(*) FROM appointments WHERE hospital_id = $hId",
            'Beds' => "SELECT COUNT(*) FROM beds WHERE hospital_id = $hId",
            'Staff' => "SELECT COUNT(*) FROM staff WHERE hospital_id = $hId",
            'Prescriptions' => "SELECT COUNT(*) FROM prescriptions pr JOIN appointments a ON pr.appointment_id = a.id WHERE a.hospital_id = $hId",
            'Diagnoses' => "SELECT COUNT(*) FROM diagnoses dg JOIN appointments a ON dg.appointment_id = a.id WHERE a.hospital_id = $hId",
            'Patient Files' => "SELECT COUNT(*) FROM patient_files pf JOIN patients p ON pf.patient_id = p.id WHERE p.hospital_id = $hId",
            'Bed Vitals' => "SELECT COUNT(*) FROM bed_observations WHERE hospital_id = $hId"
        ];
        foreach ($countQueries as $label => $qSql) {
            $r = @$conn->query($qSql);
            $counts[$label] = ($r && $row = $r->fetch_row()) ? (int)$row[0] : 0;
        }

        $dbAnswer = "Yes — I have live, secure read & confirmed-write access across all **29 tables** of **$hospitalName**.\n\n"
            . "**Live Connected Records:**\n"
            . "• **Patients & Clinical Vault:** {$counts['Patients']} patients, {$counts['Patient Files']} files, {$counts['Diagnoses']} diagnoses, {$counts['Prescriptions']} prescriptions\n"
            . "• **Doctors & Scheduling:** {$counts['Doctors']} specialists across {$counts['Departments']} departments\n"
            . "• **Beds & Vitals:** {$counts['Beds']} beds, {$counts['Bed Vitals']} vital observations, {$counts['Appointments']} appointments, {$counts['Staff']} staff";

        $suggestions = buildContextualSuggestions('schema');
        $emit('chunk', ['content' => $dbAnswer]);
        $emit('suggestions', ['suggestions' => $suggestions]);
        return [
            'response' => $dbAnswer,
            'sql' => null,
            'results' => null,
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggestions,
            'mode' => 'capabilities',
            'model_used' => $sqlModel
        ];
    }

    // --------------------------------------------------------
    // CASE 3: DATABASE SCHEMA & RELATIONSHIPS
    // --------------------------------------------------------
    if ($highLevelIntent === 'schema') {
        $schemaPayload = buildSchemaExplanationPayload($conn, $hospitalId, $message);
        $synthesisSysPrompt = getSynthesisPrompt(
            $hospitalName, $hospitalId, $staffRole, $pageContext, $dateTime, $todayStats,
            'schema',
            $schemaPayload['context_text']
        );

        $synthesisUserContent = $dynamicCtxPrefix . "User Question: \"$message\"\n\n"
            . "Provide a clear, structured explanation grounded strictly in the verified schema and foreign-key relationships above.";

        $messagesForLlm = [];
        foreach (array_slice($history, -4) as $h) $messagesForLlm[] = $h;
        $messagesForLlm[] = ['role' => 'user', 'content' => $synthesisUserContent];

        $fullResponse = '';
        $streamRes = llmChatStream($aiConfig, $messagesForLlm, $synthesisSysPrompt, function ($text) use (&$fullResponse, $emit) {
            $fullResponse .= $text;
            $emit('chunk', ['content' => $text]);
        }, ['temperature' => 0.15, 'num_predict' => 1400], $sqlModel);

        if (trim($fullResponse) === '' || !empty($streamRes['error'])) {
            $fullResponse = "Here is the verified architecture of all **{$schemaPayload['table_count']} tables** in **hospital_db**:\n\n"
                . "• **Core Multi-Tenancy:** `hospitals` (`id` PK) links via `hospital_id` across `patients`, `departments`, `doctors`, `beds`, `appointments`, `staff`, `staff_attendance`, `bed_observations`, `consultation_charges`, `online_consultations`, `file_audit_log`, `hospital_geofence`, and `ai_*` tables.\n"
                . "• **Doctors & Specialties (M:N):** `doctors` -> `doctor_categories` -> `departments`, plus `doctor_day_schedules` & `doctor_slots`.\n"
                . "• **OPD & Clinical Chain (1:N):** `patients` -> `appointments` -> `diagnoses`, `prescriptions`, `timeline_events`, `patient_files`, `images`.\n"
                . "• **Inpatient Beds & Vitals:** `beds` -> `bed_observations` -> `bed_observation_images`.";
            $emit('chunk', ['content' => $fullResponse]);
        }

        $tableRows = $schemaPayload['table_rows'];
        $emit('data', ['results' => $tableRows, 'summary' => count($tableRows) . ' table schema(s) inspected.']);
        $suggestions = buildContextualSuggestions('schema');
        $emit('suggestions', ['suggestions' => $suggestions]);

        return [
            'response' => $fullResponse,
            'sql' => 'SHOW TABLES / INFORMATION_SCHEMA.KEY_COLUMN_USAGE',
            'results' => $tableRows,
            'pending_action' => null,
            'form' => null,
            'suggestions' => $suggestions,
            'mode' => 'schema',
            'model_used' => $sqlModel
        ];
    }

    // --------------------------------------------------------
    // CASE 4: PATIENT DISCHARGE SUMMARY & ENTITY RESOLUTION
    // --------------------------------------------------------
    $pendingAction = null;
    $dbResults = null;
    $sqlExecuted = null;
    $synthesisPatientDossier = null;
    $synthesisPatientFiles = null;
    $synthesisPatientVitals = null;
    $synthesisDischargeData = null;
    $safetyAlerts = [];
    $synthesisMode = 'database';
    $extraSynthesisContext = '';

    if ($highLevelIntent === 'discharge_summary' && !empty($activeEntity['active_patient'])) {
        $ap = $activeEntity['active_patient'];
        $dischargeData = buildPatientDischargeSummaryContext($conn, $hospitalId, $ap['id']);
        if ($dischargeData) {
            $synthesisMode = 'discharge';
            $synthesisDischargeData = $dischargeData;
            $safetyAlerts = $dischargeData['safety']['alerts'] ?? [];
            $dbResults = $dischargeData['dossier']['summary_records'] ?? [];
            $sqlExecuted = "SELECT * FROM patients WHERE id = '{$ap['id']}' AND hospital_id = $hospitalId;";
        }
    } elseif ($highLevelIntent === 'patient_entity' && !empty($activeEntity['active_patient'])) {
        $ap = $activeEntity['active_patient'];
        $pIntent = $activeEntity['intent'];

        // Run Drug Allergy & Interaction Guard when prescriptions, dossier, or drugs are queried
        if (in_array($pIntent, ['patient_prescriptions', 'patient_full_info', 'patient_lookup', 'patient_diagnoses'], true) ||
            preg_match('/\b(medicine|drug|prescription|allergy|safe|give|prescribe)\b/i', $message)) {
            $safety = checkPatientMedicationSafety($conn, $hospitalId, $ap['id'], $message);
            $safetyAlerts = $safety['alerts'] ?? [];
        }

        if ($pIntent === 'patient_vitals') {
            $synthesisMode = 'vitals';
            $vitalsDossier = getPatientVitalsDossier($conn, $hospitalId, $ap['id']);
            $synthesisPatientVitals = $vitalsDossier;
            $dbResults = $vitalsDossier['summary_records'];
            $sqlExecuted = "SELECT * FROM bed_observations WHERE patient_id = '{$ap['id']}' AND hospital_id = $hospitalId ORDER BY observed_at DESC LIMIT 10;";
        } elseif ($pIntent === 'patient_files') {
            $synthesisMode = 'files';
            $isImagesOnly = (bool)preg_match('/\b(images?|photos?|pics?|pictures?)\b/i', $message);
            $filesDossier = getPatientFilesDossier($conn, $hospitalId, $ap['id'], $isImagesOnly);
            if ($filesDossier['count'] === 0 && $isImagesOnly) {
                $filesDossier = getPatientFilesDossier($conn, $hospitalId, $ap['id'], false);
            }
            $synthesisPatientFiles = $filesDossier;
            $dbResults = $filesDossier['summary_records'];
            $sqlExecuted = "SELECT id, file_name, category, mime_type, created_at FROM patient_files WHERE patient_id = '{$ap['id']}';";
        } elseif (in_array($pIntent, ['patient_appointments', 'patient_prescriptions', 'patient_diagnoses', 'patient_bed', 'patient_online_consult', 'patient_timeline'], true)) {
            $focused = getPatientFocusedRecords($conn, $hospitalId, $ap['id'], $pIntent);
            $dbResults = $focused['rows'];
            $sqlExecuted = $focused['sql'];
            $synthesisMode = 'database';
        } else {
            $synthesisMode = 'dossier';
            $dossier = getFullPatientDossier($conn, $hospitalId, $ap['id']);
            if ($dossier && !empty($dossier['patient'])) {
                $synthesisPatientDossier = $dossier;
                $dbResults = $dossier['summary_records'];
                $sqlExecuted = "SELECT * FROM patients WHERE id = '{$ap['id']}' AND hospital_id = $hospitalId;";
            }
        }
    }

    // --------------------------------------------------------
    // CASE 5: PHASE 0 DETERMINISTIC ACTION & FORM ENGINE
    // --------------------------------------------------------
    if ($dbResults === null && !in_array($highLevelIntent, ['medical', 'workflow'], true)) {
        $actionAnalysis = analyzeActionIntent($conn, $hospitalId, $message, $history);
        if ($actionAnalysis !== null) {
            if ($actionAnalysis['type'] === 'form') {
                $formType = $actionAnalysis['form_type'];
                $formMsg = $actionAnalysis['message'] ?? 'Please fill out the form below.';
                $formTitle = $actionAnalysis['title'] ?? 'Hospital Operation Form';
                $prefill = $actionAnalysis['prefill'] ?? [];
                $highlighted = $formMsg . "\n\n";
                $emit('chunk', ['content' => $highlighted]);
                $emit('form', ['form_type' => $formType, 'title' => $formTitle, 'prefill' => $prefill]);
                return [
                    'response' => $highlighted,
                    'sql' => null,
                    'results' => null,
                    'pending_action' => null,
                    'form' => ['form_type' => $formType, 'title' => $formTitle, 'prefill' => $prefill],
                    'suggestions' => [],
                    'mode' => 'form',
                    'model_used' => 'deterministic-form'
                ];
            } elseif ($actionAnalysis['type'] === 'clarification') {
                $clarifyText = $actionAnalysis['question'];
                $suggs = $actionAnalysis['suggestions'] ?? [];
                $emit('chunk', ['content' => $clarifyText]);
                if (!empty($suggs)) $emit('suggestions', ['suggestions' => $suggs]);
                return [
                    'response' => $clarifyText,
                    'sql' => null,
                    'results' => null,
                    'pending_action' => null,
                    'form' => null,
                    'suggestions' => $suggs,
                    'mode' => 'clarification',
                    'model_used' => 'deterministic-action'
                ];
            } elseif ($actionAnalysis['type'] === 'action') {
                $actPlan = $actionAnalysis['plan'];
                $aType = $actPlan['action_type'] ?? 'UPDATE';
                $aTable = $actPlan['table'] ?? 'unknown';
                $aDesc = $actPlan['description'] ?? 'Hospital operation';
                $aSql = $actPlan['sql'] ?? '';
                $aParams = isset($actPlan['params']) ? json_encode($actPlan['params']) : null;
                $actionId = 0;

                if ($conversationId) {
                    $lastMsgId = 0;
                    $stmt = $conn->prepare("INSERT INTO ai_pending_actions (conversation_id, message_id, hospital_id, action_type, target_table, description, sql_query, sql_params, status, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
                    $stmt->bind_param("iiisssss", $conversationId, $lastMsgId, $hospitalId, $aType, $aTable, $aDesc, $aSql, $aParams);
                    $stmt->execute();
                    $actionId = $stmt->insert_id;
                }
                $pendingAction = ['action_id' => $actionId, 'details' => $actPlan, 'description' => $aDesc];
                $synthesisMode = 'action';
            }
        }
    }

    // --------------------------------------------------------
    // CASE 6: MEDICAL RAG / WORKFLOW OR PHASE 1 NL-TO-SQL
    // --------------------------------------------------------
    $triageForm = null;
    if ($pendingAction === null && $dbResults === null) {
        if ($highLevelIntent === 'medical') {
            $synthesisMode = 'medical';
            $ragKnowledge = retrieveRelevantKnowledge($message, $aiConfig, 3);
            $triageInfo = detectAcuteTriageAndDoctorRouting($conn, $hospitalId, $message);
            $triageBlock = $triageInfo ? ("\n\n" . $triageInfo['routing_text']) : '';
            if ($triageInfo && !empty($triageInfo['form'])) {
                $triageForm = $triageInfo['form'];
            }
            $extraSynthesisContext = $ragKnowledge . $triageBlock . "\n\n" . getHospitalClinicalSnapshot($conn, $hospitalId);
        } elseif ($highLevelIntent === 'workflow') {
            $synthesisMode = 'workflow';
            $extraSynthesisContext = getHospitalWorkflowKnowledge();
        } else {
            // PHASE 1: STRUCTURED NL-TO-SQL & TOOL CALLING
            $schema = getRelevantSchema($conn, trim($message . ' ' . ($activeEntity['keywords'] ?? '')));
            $phase1Prompt = getQueryGenerationPrompt($hospitalName, $hospitalId, $staffRole, $pageContext, $dateTime, $schema, $todayStats);

            if (!empty($activeEntity['active_patient'])) {
                $ap = $activeEntity['active_patient'];
                $phase1Prompt .= "\n[ACTIVE CONTEXT: Patient {$ap['name']} " . ($ap['surname'] ?? '') . " (ID: '{$ap['id']}'). Pronouns refer to ID '{$ap['id']}'.]\n";
            }

            $phase1Messages = [];
            foreach (array_slice($history, -6) as $h) $phase1Messages[] = $h;
            $phase1Messages[] = ['role' => 'user', 'content' => $dynamicCtxPrefix . $message];

            $hasActionVerb = (bool)preg_match('/\b(delete|remove|cancel|discharge|update|edit|change|modify|set|mark|insert|add|create|book|admit|register)\b/i', $message);
            $phase1Options = [
                'temperature' => 0.08,
                'num_predict' => 400,
                'num_ctx' => min(4096, (int)($aiConfig['context_window'] ?? 4096)),
                'think' => false
            ];
            if ($hasActionVerb && $provider !== 'airllm') {
                $phase1Options['tools'] = getActionToolDefinitions();
            } elseif ($provider !== 'airllm') {
                $phase1Options['format'] = getPhase1JsonSchema();
            }

            $intentResp = llmChat($aiConfig, $phase1Messages, $phase1Prompt, $phase1Options, $sqlModel);
            $intentContent = $intentResp['message']['content'] ?? '';
            $toolCalls = $intentResp['message']['tool_calls'] ?? [];

            // Handle native tool calling if triggered
            if (!empty($toolCalls)) {
                $tc = $toolCalls[0];
                $tName = $tc['function']['name'] ?? '';
                $tArgs = $tc['function']['arguments'] ?? [];
                $toolRes = buildActionFromToolCall($conn, $hospitalId, $tName, $tArgs, $rawHistory);
                if ($toolRes) {
                    if ($toolRes['type'] === 'form') {
                        $emit('chunk', ['content' => $toolRes['message'] . "\n\n"]);
                        $emit('form', ['form_type' => $toolRes['form_type'], 'title' => $toolRes['title'], 'prefill' => $toolRes['prefill']]);
                        return [
                            'response' => $toolRes['message'],
                            'sql' => null,
                            'results' => null,
                            'pending_action' => null,
                            'form' => $toolRes,
                            'suggestions' => [],
                            'mode' => 'form',
                            'model_used' => $sqlModel
                        ];
                    } elseif ($toolRes['type'] === 'clarification') {
                        $emit('chunk', ['content' => $toolRes['question']]);
                        if (!empty($toolRes['suggestions'])) $emit('suggestions', ['suggestions' => $toolRes['suggestions']]);
                        return [
                            'response' => $toolRes['question'],
                            'sql' => null,
                            'results' => null,
                            'pending_action' => null,
                            'form' => null,
                            'suggestions' => $toolRes['suggestions'] ?? [],
                            'mode' => 'clarification',
                            'model_used' => $sqlModel
                        ];
                    } elseif ($toolRes['type'] === 'action') {
                        $actPlan = $toolRes['plan'];
                        $actionId = 0;
                        if ($conversationId) {
                            $aParams = json_encode($actPlan['params'] ?? []);
                            $lastMsgId = 0;
                            $stmt = $conn->prepare("INSERT INTO ai_pending_actions (conversation_id, message_id, hospital_id, action_type, target_table, description, sql_query, sql_params, status, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
                            $stmt->bind_param("iiisssss", $conversationId, $lastMsgId, $hospitalId, $actPlan['action_type'], $actPlan['table'], $actPlan['description'], $actPlan['sql'], $aParams);
                            $stmt->execute();
                            $actionId = $stmt->insert_id;
                        }
                        $pendingAction = ['action_id' => $actionId, 'details' => $actPlan, 'description' => $actPlan['description']];
                        $synthesisMode = 'action';
                    }
                }
            }

            if ($pendingAction === null) {
                $parsed = parsePhase1Response($intentContent);
                $pIntent = strtolower((string)($parsed['intent'] ?? 'none'));

                if ($pIntent === 'clarify' && !empty($parsed['clarification_question'])) {
                    $cText = trim((string)$parsed['clarification_question']);
                    $emit('chunk', ['content' => $cText]);
                    return [
                        'response' => $cText,
                        'sql' => null,
                        'results' => null,
                        'pending_action' => null,
                        'form' => null,
                        'suggestions' => [],
                        'mode' => 'clarification',
                        'model_used' => $sqlModel
                    ];
                }

                $rawSql = !empty($parsed['sql']) ? trim((string)$parsed['sql']) : null;
                if ($rawSql !== null && ($pIntent === 'sql_read' || stripos(ltrim($rawSql), 'SELECT') === 0 || stripos(ltrim($rawSql), 'WITH') === 0)) {
                    $execRes = executeSqlWithSelfCorrection($conn, $hospitalId, $rawSql, $staffRole, $message, $aiConfig, $schema);
                    $dbResults = $execRes['results'];
                    $sqlExecuted = $execRes['sql'];
                } elseif (!empty($parsed['legacy_json']) || ($pIntent === 'db_write' && !empty($rawSql))) {
                    $json = $parsed['legacy_json'] ?? ['action_type' => 'UPDATE', 'table' => 'unknown', 'description' => 'AI-generated hospital operation', 'sql' => $rawSql];
                    $aType = strtoupper($json['action_type'] ?? 'UPDATE');
                    $aTable = $json['table'] ?? 'unknown';
                    $aDesc = $json['description'] ?? 'AI-generated hospital operation';
                    $aSql = trim((string)($json['sql'] ?? ''));

                    if ($aType === 'SELECT' || stripos(ltrim($aSql), 'SELECT') === 0) {
                        $execRes = executeSqlWithSelfCorrection($conn, $hospitalId, $aSql, $staffRole, $message, $aiConfig, $schema);
                        $dbResults = $execRes['results'];
                        $sqlExecuted = $execRes['sql'];
                    } elseif ($hasActionVerb && !empty($aSql)) {
                        $actionId = 0;
                        if ($conversationId) {
                            $aParams = isset($json['params']) ? json_encode($json['params']) : null;
                            $lastMsgId = 0;
                            $stmt = $conn->prepare("INSERT INTO ai_pending_actions (conversation_id, message_id, hospital_id, action_type, target_table, description, sql_query, sql_params, status, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
                            $stmt->bind_param("iiisssss", $conversationId, $lastMsgId, $hospitalId, $aType, $aTable, $aDesc, $aSql, $aParams);
                            $stmt->execute();
                            $actionId = $stmt->insert_id;
                        }
                        $pendingAction = ['action_id' => $actionId, 'details' => $json, 'description' => $aDesc];
                        $synthesisMode = 'action';
                    }
                }
            }

            // Deterministic DB lookup fallback if LLM offline or returned NO_SQL
            if ($pendingAction === null && $dbResults === null) {
                $looksLikeDbLookup = (bool)preg_match('/\b(patients?|doctors?|docters?|beds?|rooms?|wards?|icu|appointments?|queues?|tokens?|bookings?|staff|attendance|present|absent|nurses?|prescriptions?|medicines?|drugs?|diagnos(?:is|es|tic)?|diseases?|charges?|fees?|tariffs?|online\s+consultations?|vitals?|bp|pulse|spo2|departments?|schedules?|timings?|slots?|geofences?|permissions?|audit\s+logs?|how\s+many|count|list|show\s+me|find|oldest|youngest|top\s+doctor|most\s+appointments)\b/i', $message);
                if ($looksLikeDbLookup) {
                    $fbSql = buildFallbackSelectQuery($conn, $hospitalId, $message);
                    if ($fbSql) {
                        $execRes = executeSqlWithSelfCorrection($conn, $hospitalId, $fbSql, $staffRole, $message, $aiConfig, $schema);
                        $dbResults = $execRes['results'];
                        $sqlExecuted = $execRes['sql'];
                    }
                }
            }

            if ($pendingAction === null && $dbResults === null) {
                if (!isClearlyInHospitalMedicalDomain($conn, $hospitalId, $message, $activeEntity, $rawHistory) && !verifyDomainWithProvider($message, $aiConfig)) {
                    return $returnOffTopic();
                }
                $synthesisMode = 'medical';
                $ragKnowledge = retrieveRelevantKnowledge($message, $aiConfig, 3);
                $triageInfo = detectAcuteTriageAndDoctorRouting($conn, $hospitalId, $message);
                $triageBlock = $triageInfo ? ("\n\n" . $triageInfo['routing_text']) : '';
                if ($triageInfo && !empty($triageInfo['form'])) {
                    $triageForm = $triageInfo['form'];
                }
                $extraSynthesisContext = $ragKnowledge . $triageBlock . "\n\n" . getHospitalClinicalSnapshot($conn, $hospitalId);
            }
        }
    }

    // --------------------------------------------------------
    // PHASE 2: FAST DETERMINISTIC FORMAT OR EXPERT SYNTHESIS
    // --------------------------------------------------------
    $fullResponse = '';
    $modelUsedForResponse = $sqlModel;

    // 1. Confirmed DB write action awaiting user click
    if ($pendingAction !== null) {
        $actDetails = $pendingAction['details'] ?? [];
        $actSql = trim((string)($actDetails['sql'] ?? ''));
        $actParams = $actDetails['params'] ?? [];
        $actTable = $actDetails['table'] ?? 'hospital records';
        $actType = strtoupper($actDetails['action_type'] ?? 'UPDATE');
        $changeNote = $actParams['change_note'] ?? $pendingAction['description'];
        $sqlExecuted = $sqlExecuted ?: ($actSql !== '' ? $actSql : null);

        $fullResponse = "### Proposed Database Change (Awaiting Your Confirmation)\n"
            . "**Brief Note of Changes:** $changeNote\n\n"
            . "• **Operation:** `$actType` on table `$actTable`\n"
            . "• **Status:** *Pending approval — no changes have been saved to the database yet.*\n\n"
            . "**SQL Query to Execute:**\n```sql\n$actSql;\n```\n\n"
            . "Click **Confirm & Execute** below to apply, or **Cancel** to abort.";
        $emit('chunk', ['content' => $fullResponse]);
    }
    // 2. FAST-PATH: Skip LLM rewrite for standard DB / file rows (zero latency + zero hallucination)
    elseif ($dbResults !== null && in_array($synthesisMode, ['database', 'files'], true)) {
        $fullResponse = formatDeterministicDbSummary($hospitalName, $dbResults, $synthesisPatientFiles, $safetyAlerts);
        $modelUsedForResponse = 'deterministic-fastpath';
        $emit('chunk', ['content' => $fullResponse]);
    }
    // 3. HYBRID PRIVACY GUARD: If external API is active with Hybrid Privacy Mode, keep PHI dossiers local
    elseif ($isHybridExternal && ($synthesisPatientDossier !== null || $synthesisPatientVitals !== null || $synthesisDischargeData !== null)) {
        $alertBanner = !empty($safetyAlerts) ? implode("\n", $safetyAlerts) . "\n\n" : '';
        if ($synthesisDischargeData !== null) {
            $fullResponse = $alertBanner . "### Clinical Discharge / Handover Summary *(Local Privacy Mode)*\n\n"
                . "```text\n" . $synthesisDischargeData['context'] . "\n```\n\n"
                . "*Generated locally with zero patient PHI sent to external cloud APIs.*";
        } elseif ($synthesisPatientVitals !== null) {
            $fullResponse = $alertBanner . formatDeterministicDbSummary($hospitalName, $dbResults, null, []);
        } else {
            $fullResponse = $alertBanner . formatDeterministicDbSummary($hospitalName, $dbResults, null, []);
        }
        $modelUsedForResponse = 'local-privacy-guard';
        $emit('chunk', ['content' => $fullResponse]);
    }
    // 4. EXPERT LLM SYNTHESIS (Medical, Clinical Vitals Interpretation, Dossier, Discharge, Workflow)
    else {
        $isClinicalMode = in_array($synthesisMode, ['medical', 'vitals', 'dossier', 'discharge'], true);
        $modelUsedForResponse = $isClinicalMode ? $medicalModel : $sqlModel;

        $synthesisSysPrompt = getSynthesisPrompt(
            $hospitalName, $hospitalId, $staffRole, $pageContext, $dateTime, $todayStats,
            $synthesisMode, $extraSynthesisContext
        );

        $synthesisUserContent = $dynamicCtxPrefix . "User Question: \"$message\"\n\n";
        if (!empty($safetyAlerts)) {
            $synthesisUserContent .= "PROACTIVE MEDICATION SAFETY ALERTS (MUST HIGHLIGHT AT TOP):\n" . implode("\n", $safetyAlerts) . "\n\n";
        }

        if ($synthesisDischargeData !== null) {
            $synthesisUserContent .= $synthesisDischargeData['context'] . "\n\nCreate a clean, formal **Clinical Discharge / Shift Handover Summary** covering Admission Reason, Hospital Course & Vitals Trend, Diagnoses, Discharge Medications (with allergy checks), and Red-Flag Follow-Up Advice.";
        } elseif ($synthesisPatientDossier !== null && !empty($synthesisPatientDossier['patient'])) {
            $dp = $synthesisPatientDossier['patient'];
            $dbed = $synthesisPatientDossier['bed'];
            $synthesisUserContent .= "MODE: COMPLETE CLINICAL DOSSIER\n"
                . "PATIENT: {$dp['name']} " . ($dp['surname'] ?? '') . " (MRN: {$dp['id']}) | {$dp['gender']}, {$dp['age']} yrs, Blood: {$dp['blood_group']} | Phone: {$dp['phone']}\n"
                . "BED: " . ($dbed ? "{$dbed['bed_number']} ({$dbed['type']}, {$dbed['wing']})" : "Outpatient") . "\n"
                . "DIAGNOSES: " . (!empty($synthesisPatientDossier['diagnoses']) ? implode('; ', $synthesisPatientDossier['diagnoses']) : 'None') . "\n"
                . "APPOINTMENTS: " . json_encode(array_slice($synthesisPatientDossier['appointments'], 0, 5), JSON_UNESCAPED_UNICODE) . "\n"
                . "PRESCRIPTIONS: " . json_encode(array_slice($synthesisPatientDossier['prescriptions'], 0, 8), JSON_UNESCAPED_UNICODE) . "\n"
                . "VITALS: " . json_encode(array_slice($synthesisPatientDossier['vitals'], 0, 4), JSON_UNESCAPED_UNICODE) . "\n"
                . "FILES COUNT: " . count($synthesisPatientDossier['files']) . "\n\n"
                . "Organize into Demographics, Admission Status, Diagnoses/Prescriptions, and Vitals Summary.";
        } elseif ($synthesisPatientVitals !== null && !empty($synthesisPatientVitals['vitals'])) {
            $spat = $activeEntity['active_patient'];
            $synthesisUserContent .= "MODE: PATIENT VITALS INTERPRETATION\n"
                . "PATIENT: {$spat['name']} " . ($spat['surname'] ?? '') . " (ID: {$spat['id']})\n"
                . json_encode(array_slice($synthesisPatientVitals['vitals'], 0, 6), JSON_UNESCAPED_UNICODE) . "\n\n"
                . "Summarize readings and flag any abnormal BP, Pulse, SpO2, Temp, or Respiratory values.";
        } else {
            $synthesisUserContent .= "Provide a structured, evidence-based clinical/operational response grounded strictly in the verified context.";
        }

        $cleanHistoryForSynthesis = [];
        foreach ($history as $h) {
            if (stripos($h['content'] ?? '', 'Medical & Hospital Scope Only') !== false) continue;
            $cleanHistoryForSynthesis[] = $h;
        }
        $synthesisMessages = [];
        foreach (array_slice($cleanHistoryForSynthesis, -6) as $h) $synthesisMessages[] = $h;
        $synthesisMessages[] = ['role' => 'user', 'content' => $synthesisUserContent];

        $maxPred = max(1024, (int)($aiConfig['max_tokens'] ?? 1200));
        $streamRes = llmChatStream($aiConfig, $synthesisMessages, $synthesisSysPrompt, function ($text) use (&$fullResponse, $emit) {
            $fullResponse .= $text;
            $emit('chunk', ['content' => $text]);
        }, ['temperature' => 0.2, 'num_predict' => $maxPred], $modelUsedForResponse);

        if (!empty($streamRes['error']) && trim($fullResponse) === '') {
            error_log("HMS AI Phase 2 Error ($modelUsedForResponse): " . $streamRes['error']);
        }
    }

    $fullResponse = preg_replace('/^(?:#+\s*)?(?:\*\*)?Medical\s*&\s*Hospital\s*Scope\s*Only(?:\*\*)?\s*/i', '', trim((string)$fullResponse));
    $fullResponse = preg_replace('/^(?:>\s*)?(?:💡\s*)?(?:\*\*)?Direct Answer:(?:\*\*)?\s*/i', '', trim((string)$fullResponse));

    if (trim($fullResponse) === '') {
        if (is_array($dbResults)) {
            $fullResponse = formatDeterministicDbSummary($hospitalName, $dbResults, $synthesisPatientFiles, $safetyAlerts);
        } elseif ($pendingAction !== null) {
            $fullResponse = "Prepared action: **{$pendingAction['description']}**. Please click **Confirm** below.";
        } elseif (!empty($extraSynthesisContext) && in_array($synthesisMode, ['medical', 'workflow'], true)) {
            $fullResponse = "### Clinical & Hospital Knowledge Reference *(Offline RAG Fallback)*\n\n"
                . trim($extraSynthesisContext)
                . "\n\n*Note: Active AI engine (`$provider`: `$modelUsedForResponse`) is currently offline; displaying verified hospital reference protocols directly.*";
        } else {
            $fullResponse = "The active AI engine (`$provider`: `$modelUsedForResponse`) is currently offline or unreachable. Start Ollama (`ollama serve`) or verify your provider in the **AI Engine & Model Switcher**.";
        }
        $emit('chunk', ['content' => $fullResponse]);
    }

    if (is_array($dbResults)) {
        if (!empty($dbResults) && !isset($dbResults['note'])) {
            $emit('data', ['results' => $dbResults, 'summary' => count($dbResults) . ' record(s) found.']);
        } elseif (empty($dbResults) && $sqlExecuted !== null) {
            $emit('data', ['results' => [], 'summary' => 'No matching records found.']);
        }
    }

    if ($pendingAction !== null) {
        $emit('action', [
            'action_id' => $pendingAction['action_id'],
            'content' => $pendingAction['description'],
            'details' => $pendingAction['details']
        ]);
    } elseif ($triageForm !== null) {
        $emit('form', $triageForm);
    }

    $suggestions = buildContextualSuggestions($synthesisMode, $activeEntity);

    return [
        'response' => $fullResponse,
        'sql' => $sqlExecuted,
        'results' => $dbResults,
        'pending_action' => $pendingAction,
        'form' => $triageForm,
        'suggestions' => $suggestions,
        'mode' => $synthesisMode,
        'model_used' => $modelUsedForResponse
    ];
}
