<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/system_mode.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? 'get';

if ($action === 'get') {
    $mode = getSystemMode($conn);
    echo json_encode([
        'status' => 'success',
        'mode' => $mode,
        'is_ai_enabled' => ($mode === 'college')
    ]);
    exit;
}

if ($action === 'set' || $action === 'toggle') {
    $current = getSystemMode($conn);
    if ($action === 'toggle') {
        $newMode = ($current === 'college') ? 'client' : 'college';
    } else {
        $req = strtolower(trim($_REQUEST['mode'] ?? ''));
        $newMode = ($req === 'college' || $req === 'ai' || $req === 'academic') ? 'college' : 'client';
    }



    $resMode = setSystemMode($newMode, $conn, );
    if (!$resMode) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'pin_required' => true,
            'message' => 'Security verification failed. Invalid PIN.'
        ]);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'mode' => $newMode,
        'is_ai_enabled' => ($newMode === 'college'),
        'message' => ($newMode === 'college') ? 'College Project AI Mode Enabled' : 'Clean Hospital Client Mode Enabled'
    ]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
exit;
