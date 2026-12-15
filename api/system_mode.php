<?php
require_once __DIR__ . '/_guard.php';
require_once __DIR__ . '/../includes/system_mode.php';

header('Content-Type: application/json');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = cp_json_input();
$action = $_REQUEST['action'] ?? ($input['action'] ?? 'get');

if ($action === 'get' && $method === 'GET') {
    $mode = getSystemMode($conn);
    $hid = cp_current_hospital_id();
    echo json_encode([
        'status' => 'success',
        'mode' => $mode,
        'is_ai_enabled' => ($mode === 'college'),
        'pin_required' => isCollegePinRequired($conn, $hid > 0 ? $hid : 1)
    ]);
    exit;
}

if ($action === 'set' || $action === 'toggle') {
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed. Use POST.']);
        exit;
    }

    cp_require_admin();
    cp_verify_csrf();

    $current = getSystemMode($conn);
    if ($action === 'toggle') {
        $newMode = ($current === 'college') ? 'client' : 'college';
    } else {
        $req = strtolower(trim((string)($input['mode'] ?? $_POST['mode'] ?? '')));
        $newMode = in_array($req, ['college', 'ai', 'academic'], true) ? 'college' : 'client';
    }

    $pin = trim((string)($input['pin'] ?? $_POST['pin'] ?? ''));
    $resMode = setSystemMode($newMode, $conn, $pin);
    if (!$resMode) {
        cp_audit_log($conn, 'system_mode_pin_failed', 'system_state', '1', "Failed attempt to switch to '$newMode'");
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'pin_required' => true,
            'message' => 'Security verification failed. Valid College Mode PIN is required.'
        ]);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'mode' => $resMode,
        'is_ai_enabled' => ($resMode === 'college'),
        'message' => ($resMode === 'college') ? 'College Project AI Mode Enabled' : 'Clean Hospital Client Mode Enabled'
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
exit;
