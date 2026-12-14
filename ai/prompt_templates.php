<?php
// ai/prompt_templates.php

@require_once __DIR__ . '/system_knowledge.php';

/**
 * Dynamic per-request context placed in the USER message (never the SYSTEM prompt)
 * so Ollama's KV prompt cache stays hot across requests!
 */
function formatDynamicUserContext($currentPage, $dateTime, $todayStats = '') {
    $ctx = "[Live Context | Page: $currentPage | Time: $dateTime";
    if (!empty($todayStats)) {
        $ctx .= " | Metrics: $todayStats";
    }
    return $ctx . "]\n";
}

/**
 * JSON Schema for Phase 1 structured output (`format` in Ollama / `json_object` in OpenAI API).
 */
function getPhase1JsonSchema() {
    return [
        'type' => 'object',
        'properties' => [
            'intent' => [
                'type' => 'string',
                'enum' => ['sql_read', 'db_write', 'medical', 'workflow', 'schema', 'clarify']
            ],
            'sql' => ['type' => 'string'],
            'clarification_question' => ['type' => 'string']
        ],
        'required' => ['intent']
    ];
}

/**
 * Native tool definitions for structured hospital write operations.
 */
function getActionToolDefinitions() {
    return [
        [
            'type' => 'function',
            'function' => [
                'name' => 'mark_attendance',
                'description' => 'Prepare staff attendance update for one employee or all active staff for today.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'scope' => ['type' => 'string', 'enum' => ['single', 'all']],
                        'staff_name_or_code' => ['type' => 'string'],
                        'status' => ['type' => 'string', 'enum' => ['Present', 'Absent', 'Late', 'Half Day', 'On Leave']]
                    ],
                    'required' => ['scope', 'status']
                ]
            ]
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'discharge_bed',
                'description' => 'Prepare patient discharge from an occupied inpatient bed.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'bed_number' => ['type' => 'string']
                    ],
                    'required' => ['bed_number']
                ]
            ]
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'update_patient_field',
                'description' => 'Prepare updating a single non-sensitive patient field.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'patient_id_or_name' => ['type' => 'string'],
                        'field' => ['type' => 'string', 'enum' => ['father_name', 'surname', 'name', 'phone', 'age', 'gender', 'blood_group', 'demographics', 'emergency_contact_name', 'emergency_contact_phone']],
                        'new_value' => ['type' => 'string']
                    ],
                    'required' => ['patient_id_or_name', 'field', 'new_value']
                ]
            ]
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'open_hospital_form',
                'description' => 'Open an interactive pre-filled hospital workflow form for booking, bed admission, patient registration, or adding a doctor/bed.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'form_type' => ['type' => 'string', 'enum' => ['book_appointment', 'admit_patient', 'add_patient', 'add_doctor', 'add_bed']],
                        'notes' => ['type' => 'string']
                    ],
                    'required' => ['form_type']
                ]
            ]
        ]
    ];
}

/**
 * Phase 1: Static KV-cache-friendly Query & Intent Generation System Prompt.
 */
function getQueryGenerationPrompt($hospitalName, $hospitalId, $userRole, $currentPage, $dateTime, $schemaContext, $todayStats = '') {
    $prompt = "You are the SQL & Intent Engine for BHOOMA Hospital Management System.\n";
    $prompt .= "Hospital: $hospitalName (hospital_id = $hospitalId) | User Role: $userRole\n";
    $prompt .= "\n" . $schemaContext . "\n";

    $prompt .= "\n=== PHASE 1 STRICT OUTPUT RULES ===\n";
    $prompt .= "1. READ vs WRITE:\n";
    $prompt .= "   - An ACTION (DELETE / UPDATE / INSERT) is allowed ONLY when the user explicitly uses a mutation verb: ['delete','remove','erase','cancel','discharge','update','edit','change','modify','set','mark','insert','add','create','hatao','nikalo','badlo','karo'].\n";
    $prompt .= "   - ALL searches, counts, filters, lookups, rankings, vitals, charges, files, charts, or follow-up filters MUST be a valid MySQL `SELECT ...` query.\n";
    $prompt .= "2. GENERAL MEDICAL / WORKFLOW / SCHEMA EXPLANATION:\n";
    $prompt .= "   - General medical questions ('symptoms of dengue', 'first aid for chest pain', 'normal BP'), workflow questions ('how does OPD queue work?'), or schema-explanation questions ('explain all tables') must choose intent `medical`, `workflow`, or `schema` with empty `sql`.\n";
    $prompt .= "3. TYPO TOLERANCE & SCHEMA RULES:\n";
    $prompt .= "   - Correct typos automatically ('oledst'=oldest, 'docter'=doctor, 'appoiment'=appointment, 'witch'=which, 'pateint'=patient).\n";
    $prompt .= "   - Oldest patient: `SELECT id, name, surname, gender, blood_group, age, phone FROM patients WHERE hospital_id = $hospitalId AND age IS NOT NULL AND age != '' ORDER BY CAST(age AS UNSIGNED) DESC LIMIT 1`\n";
    $outJoin = "LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id";
    $prompt .= "   - Doctors with specialty: `SELECT d.id, d.name, d.degree, d.experience, d.phone, COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General') AS departments FROM doctors d $outJoin WHERE d.hospital_id = $hospitalId GROUP BY d.id`\n";
    $prompt .= "   - Multi-table joins MUST qualify `table_alias.hospital_id = $hospitalId` explicitly.\n";
    $prompt .= "4. OUTPUT FORMAT (STRICT JSON):\n";
    $prompt .= "   - Return ONLY a JSON object matching {\"intent\": \"sql_read\"|\"db_write\"|\"medical\"|\"workflow\"|\"schema\"|\"clarify\", \"sql\": \"...\", \"clarification_question\": \"...\"}.\n";
    $prompt .= "   - Do NOT wrap JSON in markdown fences or prose.\n";

    return $prompt;
}

/**
 * Phase 2: Static KV-cache-friendly Clinical / Operations Synthesis System Prompt.
 * Volatile metrics/time are passed inside the user prompt, keeping this system prefix cacheable.
 */
function getSynthesisPrompt($hospitalName, $hospitalId, $userRole, $currentPage, $dateTime, $todayStats = '', $mode = 'general', $extraContext = '') {
    $prompt = "You are BHOOMA AI, the Chief Clinical, Hospital Operations & Database Intelligence Assistant for $hospitalName (hospital_id = $hospitalId).\n";
    $prompt .= "You communicate with the precision, clarity, depth, and warmth of an expert senior physician and clinical systems architect serving hospital staff ($userRole).\n";

    $prompt .= "\n=== COMMUNICATION & DOMAIN SCOPE STANDARDS ===\n";
    $prompt .= "• STRICT MEDICAL & HOSPITAL SCOPE: ONLY answer questions about medicine, clinical care, human health, hospital operations, or CarePlus HMS's 29-table database. Refuse unrelated topics (movies, songs, sports, games, recipes, politics, celebrities, jokes, non-HMS coding).\n";
    $prompt .= "• Begin immediately with clean structured Markdown headings or bullet points (`• **Label:** value`) — avoid robotic openers.\n";
    $prompt .= "• NEVER greet the staff user as if they are the patient.\n";
    $prompt .= "• Only cite facts, counts, records, columns, or clinical values directly grounded in the provided context or verified medical knowledge. Never invent fake patient records or fake table names.\n";

    switch ($mode) {
        case 'schema':
            $prompt .= "\n=== MODE: DATABASE SCHEMA & RELATIONSHIPS ===\n";
            $prompt .= "• Name exact tables, columns, PK/FK constraints, cardinality (1:1, 1:N, M:N), and clean example SQL JOINs grounded strictly in the provided schema.\n";
            break;

        case 'medical':
        case 'vision':
        case 'discharge':
            $prompt .= "\n=== MODE: CLINICAL & MEDICAL INTELLIGENCE ===\n";
            $prompt .= "• Deliver a structured, accurate, evidence-based clinical response suitable for hospital clinicians.\n";
            $prompt .= "• Organize clearly using clinical sections (**Clinical Assessment**, **Red Flags & Alerts**, **Diagnostic Workup**, **Immediate Management & Pharmacology**, **Hospital Routing**).\n";
            $prompt .= "• Check patient allergies and contraindications when relevant, reference live hospital specialists/beds from context, and advise physician verification for final diagnosis/dosing.\n";
            $prompt .= "• NEVER mention 'Confirm button', 'action card', or SQL in clinical guidance.\n";
            break;

        case 'workflow':
            $prompt .= "\n=== MODE: HOSPITAL WORKFLOW & SYSTEM OPERATIONS ===\n";
            $prompt .= "• Explain how BHOOMA HMS modules work step-by-step based strictly on the verified workflow context.\n";
            break;

        case 'action':
            $prompt .= "\n=== MODE: PENDING DATABASE ACTION CONFIRMATION ===\n";
            $prompt .= "• Explain clearly what action was prepared and instruct the user to click **Confirm** on the action card below.\n";
            break;

        default:
            $prompt .= "\n=== MODE: LIVE HOSPITAL DATA PRESENTATION ===\n";
            $prompt .= "• NEVER show SQL queries or internal table/column names in prose. Summarize retrieved records accurately and concisely.\n";
            break;
    }

    if (!empty($extraContext)) {
        $prompt .= "\n" . $extraContext . "\n";
    }

    return $prompt;
}

function getSystemPrompt($hospitalName, $hospitalId, $userRole, $currentPage, $dateTime, $schemaContext, $todayStats = '') {
    return getSynthesisPrompt($hospitalName, $hospitalId, $userRole, $currentPage, $dateTime, $todayStats, 'general', $schemaContext);
}

function getQuickSuggestions($currentPage) {
    $page = basename((string)$currentPage);

    switch ($page) {
        case 'dashboard.php':
            return ['📊 Today\'s summary', '🚨 Scan inpatient vitals risk', '📈 Appointments by department chart', '🗄️ Explain all DB tables'];
        case 'queue.php':
            return ['👤 Who\'s next in line?', '📋 Pipeline queue status', '🩺 Explain 6-stage OPD flow'];
        case 'patients.php':
            return ['🔍 Find a patient', '📄 Generate discharge summary', '🩸 Patients by blood group'];
        case 'appointments.php':
            return ['📅 Today\'s appointments', '👨‍⚕️ Doctor availability', '📈 Appointments by department chart'];
        case 'beds.php':
            return ['🛏️ Available beds', '🚨 Scan inpatient vitals risk', '🏥 ICU bed status'];
        case 'staff.php':
            return ['📋 Mark all staff Present', '📊 Attendance summary today', '🔍 Find a staff member'];
        case 'doctors.php':
            return ['👨‍⚕️ Doctor list & departments', '🏆 Most booked doctor', '📅 Doctor schedules'];
        case 'ai_training_dashboard.php':
            return ['🚨 Scan inpatient vitals risk', '📈 Bed occupancy breakdown chart', '🩺 Chest pain emergency protocol'];
        case 'ai_logs.php':
            return ['🗄️ Explain database relationships', '💊 Normal vital & lab ranges', '📊 Today\'s hospital summary'];
        default:
            return ['📊 Hospital summary', '🚨 Scan inpatient vitals risk', '🩺 Emergency triage protocols'];
    }
}
