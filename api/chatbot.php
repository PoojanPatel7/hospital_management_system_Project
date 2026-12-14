<?php
// c:\xampp\htdocs\Hospital Management System\api\chatbot.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../db.php';

// Include AI components silently
@require_once __DIR__ . '/../ai/config.php';
@require_once __DIR__ . '/../ai/ollama_client.php';
@require_once __DIR__ . '/../ai/schema_provider.php';
@require_once __DIR__ . '/../ai/context_builder.php';
@require_once __DIR__ . '/../ai/sql_sanitizer.php';
@require_once __DIR__ . '/../ai/security_guard.php';
@require_once __DIR__ . '/../ai/prompt_templates.php';
@require_once __DIR__ . '/../ai/system_knowledge.php';
@require_once __DIR__ . '/../ai/action_engine.php';
@require_once __DIR__ . '/../ai/intelligence_engine.php';

if (!isset($_SESSION['hospital_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$hospitalId = (int)$_SESSION['hospital_id'];
$staffId = $_SESSION['staff_id'] ?? null;
$staffRole = $_SESSION['staff_role'] ?? 'Admin';
$userId = $_SESSION['username'] ?? $_SESSION['hospital_name'] ?? 'admin';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $jsonInput = !empty($rawInput) ? json_decode($rawInput, true) : null;
    if (is_array($jsonInput)) {
        $input = array_merge($_POST, $jsonInput);
    } else {
        $input = $_POST;
    }
    $action = $input['action'] ?? '';
} else {
    $action = $_GET['action'] ?? '';
    $input = $_GET;
}

/**
 * Resolves an existing patient or cleanly registers a new patient with sanitized name.
 * Guaranteed to NEVER create duplicate patients when selecting an existing one,
 * and guaranteed to store ONLY clean patient names without IDs, parentheses, or digits.
 */
function resolveHospitalPatientRecord($conn, $hospitalId, $patIdHint = '', $patNameInput = '', $autoCreate = true) {
    $patIdHint = trim((string)$patIdHint);
    $patNameInput = trim((string)$patNameInput);

    // 1. Direct ID hint match (e.g. from hidden form field or selected dropdown)
    if (!empty($patIdHint)) {
        $cleanId = $patIdHint;
        if (preg_match('/(CP-\d{4}-\d+|PAT-\d+)/i', $patIdHint, $m)) {
            $cleanId = strtoupper($m[1]);
        }
        $stmt = $conn->prepare("SELECT id, name, surname, phone, gender, blood_group, age FROM patients WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
        $stmt->bind_param("si", $cleanId, $hospitalId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return ['record' => $row, 'created' => false];
    }

    // 2. Extract MRN/ID from name input if user typed or pasted "CP-2026-002 (Kishan Patel)"
    $composite = trim($patNameInput . ' ' . $patIdHint);
    if (preg_match('/(CP-\d{4}-\d+|PAT-\d+)/i', $composite, $m)) {
        $extractedId = strtoupper($m[1]);
        $stmt = $conn->prepare("SELECT id, name, surname, phone, gender, blood_group, age FROM patients WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL) LIMIT 1");
        $stmt->bind_param("si", $extractedId, $hospitalId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return ['record' => $row, 'created' => false];
    }

    // 3. Search by Phone number if 10+ digits are detected
    $digits = preg_replace('/\D/', '', $composite);
    if (strlen($digits) >= 10) {
        $last10 = substr($digits, -10);
        $likePhone = '%' . $last10 . '%';
        $stmt = $conn->prepare("SELECT id, name, surname, phone, gender, blood_group, age FROM patients WHERE (hospital_id = ? OR hospital_id IS NULL) AND (REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+91', '') LIKE ? OR phone LIKE ?) LIMIT 1");
        $stmt->bind_param("iss", $hospitalId, $likePhone, $likePhone);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return ['record' => $row, 'created' => false];
    }

    // 4. Clean the input to get ONLY patient name (strip IDs, parentheses, digits, special characters)
    $cleanName = preg_replace('/\((.*?)\)|\[(.*?)\]/i', ' $1 ', $composite);
    $cleanName = preg_replace('/(CP-\d{4}-\d+|PAT-\d+)/i', ' ', $cleanName);
    $cleanName = preg_replace('/[\d\+\-\#\:\/\@\_\*\.\,\;]/', ' ', $cleanName);
    $cleanName = trim(preg_replace('/\s+/', ' ', $cleanName));

    if (!empty($cleanName)) {
        // 4a. Exact full name match
        $stmt = $conn->prepare("SELECT id, name, surname, phone, gender, blood_group, age FROM patients WHERE (hospital_id = ? OR hospital_id IS NULL) AND LOWER(TRIM(CONCAT(name, ' ', COALESCE(surname, '')))) = LOWER(?) LIMIT 1");
        $stmt->bind_param("is", $hospitalId, $cleanName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return ['record' => $row, 'created' => false];

        // 4b. Exact first name or LIKE name match
        $likeTerm = '%' . $cleanName . '%';
        $stmt = $conn->prepare("SELECT id, name, surname, phone, gender, blood_group, age FROM patients WHERE (hospital_id = ? OR hospital_id IS NULL) AND (LOWER(TRIM(name)) = LOWER(?) OR LOWER(CONCAT(name, ' ', COALESCE(surname, ''))) LIKE LOWER(?)) ORDER BY id DESC LIMIT 1");
        $stmt->bind_param("iss", $hospitalId, $cleanName, $likeTerm);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) return ['record' => $row, 'created' => false];
    }

    if (!$autoCreate) {
        return null;
    }

    // 5. TRULY A NEW PATIENT: Register cleanly storing ONLY patient name in name/surname
    $words = explode(' ', $cleanName ?: 'Patient');
    $firstName = ucfirst(strtolower(trim($words[0] ?? 'Patient')));
    $firstName = preg_replace('/[^a-zA-Z]/', '', $firstName) ?: 'Patient';
    $surname = '';
    if (count($words) > 1) {
        $surnameParts = array_slice($words, 1);
        $surname = ucfirst(strtolower(trim(implode(' ', $surnameParts))));
        $surname = preg_replace('/[^a-zA-Z\s]/', '', $surname);
    }

    // Generate standard MRN matching system standard: CP-YYYY-XXX
    $year = date('Y');
    $maxRes = $conn->query("SELECT MAX(CAST(SUBSTRING_INDEX(id, '-', -1) AS UNSIGNED)) as max_num FROM patients WHERE id LIKE 'CP-$year-%'");
    $maxRow = $maxRes ? $maxRes->fetch_assoc() : null;
    $nextNum = ($maxRow['max_num'] ?? 0) + 1;
    $newPatId = "CP-$year-" . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

    $insP = $conn->prepare("INSERT INTO patients (id, name, surname, demographics, hospital_id) VALUES (?, ?, ?, 'Registered via AI Assistant', ?)");
    $insP->bind_param("sssi", $newPatId, $firstName, $surname, $hospitalId);
    $insP->execute();

    return [
        'record' => [
            'id' => $newPatId,
            'name' => $firstName,
            'surname' => $surname,
            'phone' => '',
            'gender' => 'Other',
            'blood_group' => '',
            'age' => ''
        ],
        'created' => true
    ];
}

switch ($action) {
    case 'chat':
        $aiCfgForChat = function_exists('loadAiConfig') ? loadAiConfig($conn, $hospitalId) : ['provider' => 'ollama', 'default_model' => 'hms-ai:latest', 'rate_limit' => 30];
        $activeChatProvider = $aiCfgForChat['provider'] ?? 'ollama';
        $activeChatModel = $aiCfgForChat['default_model'] ?? 'hms-ai:latest';
        set_time_limit($activeChatProvider === 'airllm' ? 600 : 120);

        $message = trim($input['message'] ?? '');
        $conversationId = isset($input['conversation_id']) ? (int)$input['conversation_id'] : null;
        $pageContext = $input['page_context'] ?? 'dashboard.php';
        $attachedFileId = isset($input['file_id']) ? (int)$input['file_id'] : 0;

        // Optional image upload attached directly in chat
        $uploadedImageB64 = null;
        $uploadedImageName = null;
        if (!empty($_FILES['medical_image']['tmp_name']) && is_uploaded_file($_FILES['medical_image']['tmp_name'])) {
            $tmpSize = (int)($_FILES['medical_image']['size'] ?? 0);
            if ($tmpSize > 0 && $tmpSize <= 10 * 1024 * 1024) {
                $rawBytes = @file_get_contents($_FILES['medical_image']['tmp_name']);
                if ($rawBytes !== false) {
                    $uploadedImageB64 = base64_encode($rawBytes);
                    $uploadedImageName = basename((string)($_FILES['medical_image']['name'] ?? 'clinical_image.jpg'));
                    if ($message === '') {
                        $message = "Analyze this uploaded clinical image/report ($uploadedImageName) and summarize key findings or abnormal values.";
                    }
                }
            }
        }

        if (empty($message) && $attachedFileId <= 0) {
            echo json_encode(['error' => 'Empty message']);
            exit;
        }
        if ($message === '' && $attachedFileId > 0) {
            $message = "Analyze medical file #$attachedFileId";
        }

        if (function_exists('checkRateLimit')) {
            if (!checkRateLimit($conn, $hospitalId, $staffId, (int)($aiCfgForChat['rate_limit'] ?? 30))) {
                echo json_encode(['error' => 'Rate limit exceeded']);
                exit;
            }
        }

        if (!$conversationId) {
            $title = substr($message, 0, 50);
            $stmt = $conn->prepare("INSERT INTO ai_conversations (hospital_id, user_id, user_role, title, model_used, page_context) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $hospitalId, $userId, $staffRole, $title, $activeChatModel, $pageContext);
            $stmt->execute();
            $conversationId = $stmt->insert_id;
        } else {
            $stmt = $conn->prepare("SELECT id FROM ai_conversations WHERE id = ? AND hospital_id = ?");
            $stmt->bind_param("ii", $conversationId, $hospitalId);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                echo json_encode(['error' => 'Invalid conversation']);
                exit;
            }
        }

        $stmt = $conn->prepare("INSERT INTO ai_chat_messages (conversation_id, role, content) VALUES (?, 'user', ?)");
        $stmt->bind_param("is", $conversationId, $message);
        $stmt->execute();

        session_write_close();

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        
        while (ob_get_level() > 0) ob_end_flush();

        // Retrieve the LATEST 10 messages (ordered chronologically) for multi-turn memory
        $stmt = $conn->prepare("SELECT id, role, content, sql_executed FROM (SELECT id, role, content, sql_executed FROM ai_chat_messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 10) sub ORDER BY id ASC");
        $stmt->bind_param("i", $conversationId);
        $stmt->execute();
        $historyRes = $stmt->get_result();
        $history = [];
        $rawHistory = [];
        while ($row = $historyRes->fetch_assoc()) {
            $rawHistory[] = $row;
            $cleanContent = preg_replace('/```sql[\s\S]*?```/i', '', $row['content']);
            if (!empty(trim($cleanContent)) && stripos($cleanContent, 'Medical & Hospital Scope Only') === false) {
                $history[] = ['role' => $row['role'], 'content' => $cleanContent];
            }
        }

        $hospitalName = $_SESSION['hospital_name'] ?? 'BHOOMA Medicare Hospital';
        $chatStartTime = microtime(true);

        $pipelineResult = runHospitalAiPipeline(
            $conn,
            $hospitalId,
            $hospitalName,
            $staffRole,
            $pageContext,
            $message,
            $history,
            $rawHistory,
            function ($eventType, $payload) {
                echo "data: " . json_encode(array_merge(['type' => $eventType], $payload), JSON_UNESCAPED_UNICODE) . "\n\n";
                flush();
            },
            $conversationId,
            [
                'file_id' => $attachedFileId,
                'uploaded_image_b64' => $uploadedImageB64,
                'uploaded_image_name' => $uploadedImageName
            ]
        );

        $fullResponse = $pipelineResult['response'] ?? '';
        $sqlExecuted = $pipelineResult['sql'] ?? null;
        $respMs = (int)round((microtime(true) - $chatStartTime) * 1000);

        if (!empty($pipelineResult['suggestions'])) {
            echo "data: " . json_encode(['type' => 'suggestions', 'suggestions' => $pipelineResult['suggestions']], JSON_UNESCAPED_UNICODE) . "\n\n";
            flush();
        }

        // Save assistant message to conversation history
        $stmt = $conn->prepare("INSERT INTO ai_chat_messages (conversation_id, role, content, sql_executed, response_time_ms) VALUES (?, 'assistant', ?, ?, ?)");
        $stmt->bind_param("issi", $conversationId, $fullResponse, $sqlExecuted, $respMs);
        $stmt->execute();

        echo "data: " . json_encode([
            'type' => 'done',
            'conversation_id' => $conversationId,
            'model' => $pipelineResult['model_used'] ?? $activeChatModel,
            'provider' => $activeChatProvider,
            'latency_ms' => $respMs
        ], JSON_UNESCAPED_UNICODE) . "\n\n";
        flush();
        break;

    case 'confirm':
    case 'execute_action':
        $actionId = (int)($input['action_id'] ?? 0);
        $stmt = $conn->prepare("SELECT sql_query, action_type, target_table, description FROM ai_pending_actions WHERE id = ? AND hospital_id = ? AND status = 'pending' AND expires_at > NOW()");
        $stmt->bind_param("ii", $actionId, $hospitalId);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 0) {
            echo json_encode(['success' => false, 'status' => 'error', 'error' => 'Action expired, invalid, or already executed', 'message' => 'Action expired, invalid, or already executed']);
            exit;
        }

        $row = $res->fetch_assoc();
        $sql = $row['sql_query'];

        if (!empty($sql)) {
            try {
                if (strpos($sql, ';') !== false) {
                    $conn->multi_query($sql);
                    $affected = 0;
                    do {
                        if ($result = $conn->store_result()) {
                            $result->free();
                        }
                        $affected += max(0, $conn->affected_rows);
                    } while ($conn->more_results() && $conn->next_result());
                } else {
                    $conn->query($sql);
                    $affected = $conn->affected_rows;
                }

                $stmt = $conn->prepare("UPDATE ai_pending_actions SET status = 'executed', executed_at = NOW() WHERE id = ?");
                $stmt->bind_param("i", $actionId);
                $stmt->execute();

                $logUserId = $staffId ?? ($_SESSION['hospital_name'] ?? 'admin');
                $stmt = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_id, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)");
                $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                $stmt->bind_param("ississsis", $hospitalId, $logUserId, $staffRole, $actionId, $row['action_type'], $row['target_table'], $sql, $affected, $ip);
                $stmt->execute();

                echo json_encode(['success' => true, 'status' => 'success', 'message' => $row['description'] . ' ? completed successfully', 'rows_affected' => $affected]);
            } catch (Exception $e) {
                $stmt = $conn->prepare("UPDATE ai_pending_actions SET status = 'failed', error_message = ? WHERE id = ?");
                $errMsg = $e->getMessage();
                $stmt->bind_param("si", $errMsg, $actionId);
                $stmt->execute();
                echo json_encode(['success' => false, 'status' => 'error', 'error' => 'Execution failed: ' . $e->getMessage(), 'message' => 'Execution failed: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'status' => 'error', 'error' => 'No executable SQL found in action', 'message' => 'No executable SQL found in action']);
        }
        break;

    case 'cancel':
    case 'cancel_action':
        $actionId = (int)($input['action_id'] ?? 0);
        $stmt = $conn->prepare("UPDATE ai_pending_actions SET status = 'cancelled' WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("ii", $actionId, $hospitalId);
        $stmt->execute();
        echo json_encode(['success' => true, 'status' => 'success', 'message' => 'Action cancelled']);
        break;

    case 'history':
        $conversationId = (int)($input['conversation_id'] ?? 0);
        $stmt = $conn->prepare("SELECT id, title, created_at FROM ai_conversations WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("ii", $conversationId, $hospitalId);
        $stmt->execute();
        $convRes = $stmt->get_result();
        if ($convRes->num_rows === 0) {
            echo json_encode(['error' => 'Invalid conversation']);
            exit;
        }
        $convInfo = $convRes->fetch_assoc();

        $stmt = $conn->prepare("SELECT id, role, content, sql_executed, created_at FROM ai_chat_messages WHERE conversation_id = ? ORDER BY id ASC");
        $stmt->bind_param("i", $conversationId);
        $stmt->execute();
        $res = $stmt->get_result();
        $msgs = [];
        while ($r = $res->fetch_assoc()) {
            $msgs[] = $r;
        }

        // Check if there is an active pending action for this conversation
        $stmt = $conn->prepare("SELECT id, action_type, target_table, description, sql_query, sql_params, status FROM ai_pending_actions WHERE conversation_id = ? AND hospital_id = ? AND status = 'pending' AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $stmt->bind_param("ii", $conversationId, $hospitalId);
        $stmt->execute();
        $pendingAct = $stmt->get_result()->fetch_assoc();

        echo json_encode([
            'success' => true,
            'conversation_id' => $conversationId,
            'title' => $convInfo['title'],
            'created_at' => $convInfo['created_at'],
            'messages' => $msgs,
            'pending_action' => $pendingAct
        ]);
        break;

    case 'conversations':
        $stmt = $conn->prepare("
            SELECT c.id, c.title, c.created_at, c.updated_at,
                   COALESCE((SELECT content FROM ai_chat_messages WHERE conversation_id = c.id AND role = 'user' ORDER BY id ASC LIMIT 1), c.title) as first_user_query,
                   COALESCE((SELECT content FROM ai_chat_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1), '') as last_message,
                   (SELECT COUNT(*) FROM ai_chat_messages WHERE conversation_id = c.id) as message_count
            FROM ai_conversations c 
            WHERE c.hospital_id = ? 
            ORDER BY c.updated_at DESC, c.id DESC 
            LIMIT 40
        ");
        $stmt->bind_param("i", $hospitalId);
        $stmt->execute();
        $res = $stmt->get_result();
        $convos = [];
        while ($r = $res->fetch_assoc()) {
            // Strip any raw SQL code blocks from last message preview
            $r['last_message'] = trim(preg_replace('/```[\s\S]*?```/i', '', $r['last_message']));
            if (mb_strlen($r['last_message']) > 80) {
                $r['last_message'] = mb_substr($r['last_message'], 0, 80) . '...';
            }
            $convos[] = $r;
        }
        echo json_encode(['success' => true, 'conversations' => $convos]);
        break;

    case 'delete_conversation':
        $conversationId = (int)($input['conversation_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM ai_chat_messages WHERE conversation_id = ?");
        $stmt->bind_param("i", $conversationId);
        $stmt->execute();
        $stmt = $conn->prepare("DELETE FROM ai_pending_actions WHERE conversation_id = ?");
        $stmt->bind_param("i", $conversationId);
        $stmt->execute();
        $stmt = $conn->prepare("DELETE FROM ai_conversations WHERE id = ? AND hospital_id = ?");
        $stmt->bind_param("ii", $conversationId, $hospitalId);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Conversation deleted successfully']);
        break;

    case 'new_conversation':
        $pageCtx = $input['page_context'] ?? '';
        $title = 'New Conversation';
        $stmt = $conn->prepare("INSERT INTO ai_conversations (hospital_id, user_id, user_role, title, page_context) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $hospitalId, $userId, $staffRole, $title, $pageCtx);
        $stmt->execute();
        echo json_encode(['success' => true, 'conversation_id' => $stmt->insert_id]);
        break;

    case 'get_form_options':
        $docStmt = $conn->prepare("
            SELECT d.id, d.name, d.degree, d.experience, 
                   COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General Specialist') as department
            FROM doctors d
            LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id
            LEFT JOIN departments dep ON dc.department_id = dep.id
            WHERE d.hospital_id = ?
            GROUP BY d.id
            ORDER BY d.name ASC
        ");
        $docStmt->bind_param("i", $hospitalId);
        $docStmt->execute();
        $docRes = $docStmt->get_result();
        $doctors = [];
        while ($r = $docRes->fetch_assoc()) $doctors[] = $r;

        $bedStmt = $conn->prepare("SELECT id, bed_number, type, wing FROM beds WHERE hospital_id = ? AND status = 'Available' ORDER BY type, bed_number ASC");
        $bedStmt->bind_param("i", $hospitalId);
        $bedStmt->execute();
        $bedRes = $bedStmt->get_result();
        $beds = [];
        while ($r = $bedRes->fetch_assoc()) $beds[] = $r;

        $types = ['General Consultation', 'Specialist Review', 'Follow-up Consultation', 'Emergency Consultation'];
        $slots = ['09:00 AM', '09:30 AM', '10:00 AM', '10:30 AM', '11:00 AM', '11:30 AM', '02:00 PM', '02:30 PM', '03:00 PM', '03:30 PM', '04:00 PM', '04:30 PM'];

        echo json_encode([
            'status' => 'success',
            'doctors' => $doctors,
            'beds' => $beds,
            'types' => $types,
            'slots' => $slots
        ]);
        break;

    case 'patient_quick_search':
        $q = trim($input['query'] ?? $_GET['query'] ?? '');
        $patients = [];
        if (strlen($q) >= 1) {
            $like = "%$q%";
            $pStmt = $conn->prepare("SELECT id, name, surname, phone, age, gender, blood_group, father_name FROM patients WHERE (hospital_id = ? OR hospital_id IS NULL) AND (id LIKE ? OR name LIKE ? OR surname LIKE ? OR phone LIKE ? OR CONCAT(name, ' ', surname) LIKE ?) ORDER BY id DESC LIMIT 10");
            $pStmt->bind_param("isssss", $hospitalId, $like, $like, $like, $like, $like);
            $pStmt->execute();
            $pRes = $pStmt->get_result();
            while ($r = $pRes->fetch_assoc()) $patients[] = $r;
        }
        echo json_encode(['status' => 'success', 'patients' => $patients]);
        break;

    case 'book_appointment_form':
        $docId = trim($input['doctor_id'] ?? '');
        $patIdHint = trim($input['patient_id'] ?? '');
        $patNameInput = trim($input['patient_name'] ?? '');
        $appDate = trim($input['date'] ?? date('Y-m-d'));
        $appSlot = trim($input['slot'] ?? '09:00 AM');
        $appType = trim($input['type'] ?? 'General Consultation');
        $symptoms = trim($input['symptoms'] ?? 'Booked via BHOOMA AI Assistant');

        if (empty($docId)) {
            echo json_encode(['status' => 'error', 'message' => 'Please select a doctor.']);
            exit;
        }
        if (empty($patIdHint) && empty($patNameInput)) {
            echo json_encode(['status' => 'error', 'message' => 'Please select or enter a Patient name.']);
            exit;
        }
        if (empty($appDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $appDate)) {
            echo json_encode(['status' => 'error', 'message' => 'Please choose a valid appointment date.']);
            exit;
        }

        $patRes = resolveHospitalPatientRecord($conn, $hospitalId, $patIdHint, $patNameInput, true);
        $patientId = $patRes['record']['id'];
        $patientName = trim($patRes['record']['name'] . ' ' . ($patRes['record']['surname'] ?? ''));

        $docRow = $conn->query("SELECT name FROM doctors WHERE id = '$docId' AND (hospital_id = $hospitalId OR hospital_id IS NULL)")->fetch_assoc();
        $docName = $docRow['name'] ?? 'Doctor';

        $dupStmt = $conn->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND date = ? AND slot = ? AND status NOT IN ('Cancelled', 'Discharged from Bed') AND (hospital_id = ? OR hospital_id IS NULL)");
        $dupStmt->bind_param("sssi", $docId, $appDate, $appSlot, $hospitalId);
        $dupStmt->execute();
        if ($dupStmt->get_result()->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => "Dr. $docName is already booked for slot $appSlot on $appDate. Please select another slot."]);
            exit;
        }

        $insApp = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, type, date, slot, symptoms, allergies, status, stage, hospital_id) VALUES (?, ?, ?, ?, ?, ?, 'None recorded', 'Pre-Booked', 0, ?)");
        $insApp->bind_param("ssssssi", $patientId, $docId, $appType, $appDate, $appSlot, $symptoms, $hospitalId);
        if ($insApp->execute()) {
            $appId = $insApp->insert_id;
            
            $timeNow = date('h:i A');
            $evDesc = "Appointment scheduled for $appType with $docName on $appDate ($appSlot). Assigned to patient $patientName ($patientId). Status: Pre-Booked.";
            $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
            $tStmt->bind_param("isss", $appId, $patientId, $timeNow, $evDesc);
            $tStmt->execute();

            $actSql = "INSERT INTO appointments (id, patient_id, doctor_id, date, slot, status) VALUES ($appId, '$patientId', '$docId', '$appDate', '$appSlot', 'Pre-Booked')";
            $logUser = $userId ?? 'Admin';
            $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'INSERT', 'appointments', ?, 1, 1, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
            $aLog->execute();

            echo json_encode([
                'status' => 'success',
                'appointment_id' => $appId,
                'patient_id' => $patientId,
                'patient_name' => $patientName,
                'doctor_name' => $docName,
                'date' => $appDate,
                'slot' => $appSlot,
                'type' => $appType,
                'message' => "Appointment #$appId confirmed successfully for $patientName ($patientId) with Dr. $docName."
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to book appointment: ' . $conn->error]);
        }
        break;

    case 'admit_patient_form':
        $patIdHint = trim($input['patient_id'] ?? '');
        $patNameInput = trim($input['patient_name'] ?? '');
        $bedNumber = trim($input['bed_number'] ?? '');
        $docId = trim($input['doctor_id'] ?? '');
        $reason = trim($input['reason'] ?? 'Emergency Clinical Admission');

        if (empty($patIdHint) && empty($patNameInput)) {
            echo json_encode(['status' => 'error', 'message' => 'Please provide a valid Patient MRN or Name.']);
            exit;
        }
        if (empty($bedNumber)) {
            echo json_encode(['status' => 'error', 'message' => 'Please select an available Bed.']);
            exit;
        }

        $bedChk = $conn->prepare("SELECT id, bed_number, type, status FROM beds WHERE bed_number = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $bedChk->bind_param("si", $bedNumber, $hospitalId);
        $bedChk->execute();
        $bedRow = $bedChk->get_result()->fetch_assoc();
        if (!$bedRow) {
            echo json_encode(['status' => 'error', 'message' => "Bed $bedNumber not found in hospital inventory."]);
            exit;
        }
        if ($bedRow['status'] !== 'Available') {
            echo json_encode(['status' => 'error', 'message' => "Bed $bedNumber is currently Occupied. Please choose an available bed."]);
            exit;
        }

        $patRes = resolveHospitalPatientRecord($conn, $hospitalId, $patIdHint, $patNameInput, true);
        $patientId = $patRes['record']['id'];
        $patientName = trim($patRes['record']['name'] . ' ' . ($patRes['record']['surname'] ?? ''));

        $upBed = $conn->prepare("UPDATE beds SET status = 'Occupied', patient_id = ? WHERE bed_number = ? AND hospital_id = ?");
        $upBed->bind_param("ssi", $patientId, $bedNumber, $hospitalId);
        $upBed->execute();

        $appChk = $conn->prepare("SELECT id FROM appointments WHERE patient_id = ? AND hospital_id = ? AND date = CURDATE() ORDER BY id DESC LIMIT 1");
        $appChk->bind_param("si", $patientId, $hospitalId);
        $appChk->execute();
        $appRow = $appChk->get_result()->fetch_assoc();

        $appId = 0;
        if ($appRow) {
            $appId = (int)$appRow['id'];
            $upApp = $conn->prepare("UPDATE appointments SET status = 'Admitted to Bed', stage = 5, bed_number = ?, doctor_notes = CONCAT(COALESCE(doctor_notes, ''), '\nAdmitted: ', ?) WHERE id = ?");
            $upApp->bind_param("ssi", $bedNumber, $reason, $appId);
            $upApp->execute();
        } else {
            $today = date('Y-m-d');
            $timeSlot = date('h:i A');
            $docToUse = !empty($docId) ? $docId : ($conn->query("SELECT id FROM doctors WHERE hospital_id = $hospitalId LIMIT 1")->fetch_assoc()['id'] ?? 'doc-1');
            $insApp = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, type, date, slot, symptoms, status, stage, bed_number, doctor_notes, hospital_id) VALUES (?, ?, 'Inpatient Admission', ?, ?, ?, 'Admitted to Bed', 5, ?, ?, ?)");
            $insApp->bind_param("sssssssi", $patientId, $docToUse, $today, $timeSlot, $reason, $bedNumber, $reason, $hospitalId);
            $insApp->execute();
            $appId = $insApp->insert_id;
        }

        $timeNow = date('h:i A');
        $evDesc = "Patient admitted to {$bedRow['type']} Bed $bedNumber. Reason: $reason.";
        $tStmt = $conn->prepare("INSERT INTO timeline_events (appointment_id, patient_id, event_time, event_description) VALUES (?, ?, ?, ?)");
        $tStmt->bind_param("isss", $appId, $patientId, $timeNow, $evDesc);
        $tStmt->execute();

        $actSql = "UPDATE beds SET status='Occupied', patient_id='$patientId' WHERE bed_number='$bedNumber'";
        $logUser = $userId ?? 'Admin';
        $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'UPDATE', 'beds', ?, 1, 1, ?)");
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
        $aLog->execute();

        echo json_encode([
            'status' => 'success',
            'bed_number' => $bedNumber,
            'bed_type' => $bedRow['type'],
            'patient_name' => $patientName,
            'patient_id' => $patientId,
            'message' => "Patient $patientName successfully admitted to Bed $bedNumber ({$bedRow['type']})."
        ]);
        break;

    case 'update_doctor_form':
        $docId = trim($input['doctor_id'] ?? '');
        $name = trim($input['name'] ?? '');
        $degree = trim($input['degree'] ?? '');
        $experience = trim($input['experience'] ?? '');
        $phone = trim($input['phone'] ?? '');

        if (empty($docId) || empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid doctor ID or name.']);
            exit;
        }

        $upStmt = $conn->prepare("UPDATE doctors SET name = ?, degree = ?, experience = ?, phone = ? WHERE id = ? AND hospital_id = ?");
        $upStmt->bind_param("sssssi", $name, $degree, $experience, $phone, $docId, $hospitalId);
        if ($upStmt->execute()) {
            $actSql = "UPDATE doctors SET name='$name', degree='$degree', experience='$experience', phone='$phone' WHERE id='$docId'";
            $logUser = $userId ?? 'Admin';
            $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'UPDATE', 'doctors', ?, 1, 1, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
            $aLog->execute();

            echo json_encode(['status' => 'success', 'message' => "Dr. $name profile updated successfully."]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update doctor: ' . $conn->error]);
        }
        break;

    case 'update_patient_form':
        $patId = trim($input['patient_id'] ?? '');
        $name = trim($input['name'] ?? '');
        $surname = trim($input['surname'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $bloodGroup = trim($input['blood_group'] ?? '');
        $age = (int)($input['age'] ?? 0);
        $gender = trim($input['gender'] ?? 'Other');

        // Sanitize names to guarantee only pure letters and spaces
        $name = trim(preg_replace('/[^\p{L}\s\']/u', '', $name));
        $surname = trim(preg_replace('/[^\p{L}\s\']/u', '', $surname));

        if (empty($patId) || empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid patient record or name.']);
            exit;
        }

        $upStmt = $conn->prepare("UPDATE patients SET name = ?, surname = ?, phone = ?, blood_group = ?, age = ?, gender = ? WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $upStmt->bind_param("ssssissi", $name, $surname, $phone, $bloodGroup, $age, $gender, $patId, $hospitalId);
        if ($upStmt->execute()) {
            $actSql = "UPDATE patients SET name='$name', surname='$surname', phone='$phone', blood_group='$bloodGroup', age=$age, gender='$gender' WHERE id='$patId'";
            $logUser = $userId ?? 'Admin';
            $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'UPDATE', 'patients', ?, 1, 1, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
            $aLog->execute();

            echo json_encode(['status' => 'success', 'message' => "Patient $name $surname ($patId) updated successfully."]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update patient: ' . $conn->error]);
        }
        break;

    case 'update_bed_form':
        $bedNumber = trim($input['bed_number'] ?? '');
        $type = trim($input['type'] ?? 'General Ward');
        $wing = trim($input['wing'] ?? 'Wing A');
        $status = trim($input['status'] ?? 'Available');

        if (empty($bedNumber)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid bed number.']);
            exit;
        }

        $upStmt = $conn->prepare("UPDATE beds SET type = ?, wing = ?, status = ? WHERE bed_number = ? AND (hospital_id = ? OR hospital_id IS NULL)");
        $upStmt->bind_param("ssssi", $type, $wing, $status, $bedNumber, $hospitalId);
        if ($upStmt->execute()) {
            $actSql = "UPDATE beds SET type='$type', wing='$wing', status='$status' WHERE bed_number='$bedNumber'";
            $logUser = $userId ?? 'Admin';
            $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'UPDATE', 'beds', ?, 1, 1, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
            $aLog->execute();

            echo json_encode(['status' => 'success', 'message' => "Bed $bedNumber settings updated to $type ($status)."]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update bed: ' . $conn->error]);
        }
        break;

    case 'add_patient_form':
        $name = trim($input['name'] ?? '');
        $surname = trim($input['surname'] ?? '');
        $gender = trim($input['gender'] ?? 'Male');
        $bloodGroup = trim($input['blood_group'] ?? 'A+');
        $age = (int)($input['age'] ?? 25);
        $phone = trim($input['phone'] ?? '');
        $emergName = trim($input['emergency_contact_name'] ?? '');
        $emergPhone = trim($input['emergency_contact_phone'] ?? '');

        // Sanitize names to guarantee only pure letters and spaces
        $name = trim(preg_replace('/[^\p{L}\s\']/u', '', $name));
        $surname = trim(preg_replace('/[^\p{L}\s\']/u', '', $surname));

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Patient name is required.']);
            exit;
        }

        $year = date('Y');
        $maxRes = $conn->query("SELECT MAX(CAST(SUBSTRING_INDEX(id, '-', -1) AS UNSIGNED)) as max_num FROM patients WHERE id LIKE 'CP-$year-%'");
        $maxRow = $maxRes ? $maxRes->fetch_assoc() : null;
        $nextNum = ($maxRow['max_num'] ?? 0) + 1;
        $mrn = "CP-$year-" . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        $ins = $conn->prepare("INSERT INTO patients (id, name, surname, gender, blood_group, age, phone, emergency_contact_name, emergency_contact_phone, hospital_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("sssssisssi", $mrn, $name, $surname, $gender, $bloodGroup, $age, $phone, $emergName, $emergPhone, $hospitalId);
        if ($ins->execute()) {
            $actSql = "INSERT INTO patients (id, name, surname, gender, blood_group, age, phone) VALUES ('$mrn', '$name', '$surname', '$gender', '$bloodGroup', $age, '$phone')";
            $logUser = $userId ?? 'Admin';
            $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'INSERT', 'patients', ?, 1, 1, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
            $aLog->execute();

            echo json_encode(['status' => 'success', 'patient_id' => $mrn, 'message' => "Patient $name $surname registered successfully with MRN $mrn (Blood: $bloodGroup, Gender: $gender)."]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to register patient: ' . $conn->error]);
        }
        break;

    case 'add_doctor_form':
        $name = trim($input['name'] ?? '');
        $degree = trim($input['degree'] ?? 'MBBS, MD');
        $deptName = trim($input['department'] ?? 'General Medicine');
        $phone = trim($input['phone'] ?? '');
        $experience = trim($input['experience'] ?? '5 Years');

        if (empty($name)) {
            echo json_encode(['status' => 'error', 'message' => 'Doctor name is required.']);
            exit;
        }

        $deptId = null;
        $escDept = $conn->real_escape_string($deptName);
        $dRes = $conn->query("SELECT id FROM departments WHERE (name LIKE '%$escDept%' OR id LIKE '%$escDept%') AND hospital_id = $hospitalId LIMIT 1");
        if ($dRes && $row = $dRes->fetch_assoc()) {
            $deptId = $row['id'];
        } else {
            $dFallback = $conn->query("SELECT id FROM departments WHERE hospital_id = $hospitalId LIMIT 1");
            if ($dFallback && $fbRow = $dFallback->fetch_assoc()) {
                $deptId = $fbRow['id'];
            }
        }

        $newDocId = 'doc-' . uniqid();
        $ins = $conn->prepare("INSERT INTO doctors (id, name, degree, experience, department_id, phone, hospital_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("ssssssi", $newDocId, $name, $degree, $experience, $deptId, $phone, $hospitalId);
        if ($ins->execute()) {
            if (!empty($deptId)) {
                $catStmt = $conn->prepare("INSERT IGNORE INTO doctor_categories (doctor_id, department_id) VALUES (?, ?)");
                if ($catStmt) {
                    $catStmt->bind_param("ss", $newDocId, $deptId);
                    $catStmt->execute();
                }
            }
            $actSql = "INSERT INTO doctors (name, degree, experience, phone) VALUES ('$name', '$degree', '$experience', '$phone')";
            $logUser = $userId ?? 'Admin';
            $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'INSERT', 'doctors', ?, 1, 1, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
            $aLog->execute();

            echo json_encode(['status' => 'success', 'doctor_id' => $newDocId, 'message' => "$name ($degree) added successfully to $deptName roster."]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to add doctor: ' . $conn->error]);
        }
        break;

    case 'add_bed_form':
        $bedNumber = trim($input['bed_number'] ?? '');
        $type = trim($input['type'] ?? 'General Ward');
        $wing = trim($input['wing'] ?? 'North Wing');

        if (empty($bedNumber)) {
            echo json_encode(['status' => 'error', 'message' => 'Bed number is required.']);
            exit;
        }

        $ins = $conn->prepare("INSERT INTO beds (bed_number, type, wing, status, hospital_id) VALUES (?, ?, ?, 'Available', ?)");
        $ins->bind_param("sssi", $bedNumber, $type, $wing, $hospitalId);
        if ($ins->execute()) {
            $actSql = "INSERT INTO beds (bed_number, type, wing, status) VALUES ('$bedNumber', '$type', '$wing', 'Available')";
            $logUser = $userId ?? 'Admin';
            $aLog = $conn->prepare("INSERT INTO ai_action_log (hospital_id, user_id, user_role, action_type, target_table, sql_executed, rows_affected, success, ip_address) VALUES (?, ?, ?, 'INSERT', 'beds', ?, 1, 1, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $aLog->bind_param("issss", $hospitalId, $logUser, $staffRole, $actSql, $ip);
            $aLog->execute();

            echo json_encode(['status' => 'success', 'message' => "Bed $bedNumber ($type, $wing) created as Available in inventory."]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create bed: ' . $conn->error]);
        }
        break;

    case 'status':
        $cfg = function_exists('loadAiConfig') ? loadAiConfig($conn, $hospitalId) : ['provider' => 'ollama', 'default_model' => 'hms-ai:latest', 'medical_model' => ''];
        $health = function_exists('checkProviderHealth') ? checkProviderHealth($cfg) : ['online' => false, 'models' => []];
        $online = !empty($health['online']);
        $defModel = $cfg['default_model'] ?? (defined('DEFAULT_MODEL') ? DEFAULT_MODEL : 'hms-ai:latest');
        echo json_encode([
            'ollama' => $online,
            'online' => $online,
            'provider' => $cfg['provider'] ?? 'ollama',
            'model' => $defModel,
            'medical_model' => $cfg['medical_model'] ?? '',
            'models' => $health['models'] ?? [],
            'status' => $online ? 'online' : 'offline'
        ]);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>
