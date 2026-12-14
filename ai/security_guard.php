<?php
// ai/security_guard.php

define('BLOCKED_COLUMNS', ['password', 'plain_password', 'face_descriptor']);

function checkChatPermission($session) {
    return isset($session['hospital_id']) && !empty($session['hospital_id']);
}

function getUserRole($session) {
    if (isset($session['staff_role'])) {
        return $session['staff_role'];
    }
    return 'Admin';
}

function getAllowedTables($role) {
    // All 29 hospital system tables
    return [
        'hospitals', 'patients', 'departments', 'doctors', 'doctor_categories',
        'doctor_day_schedules', 'doctor_slots', 'beds', 'appointments',
        'diagnoses', 'prescriptions', 'timeline_events', 'patient_files', 'images',
        'bed_observations', 'bed_observation_images', 'consultation_charges',
        'online_consultations', 'file_audit_log', 'hospital_geofence',
        'staff', 'staff_attendance', 'staff_permissions', 'system_state',
        'ai_conversations', 'ai_chat_messages', 'ai_pending_actions',
        'ai_action_log', 'ai_config'
    ];
}

function getAllowedWriteOps($role) {
    $role = strtolower((string)$role);
    switch ($role) {
        case 'admin':
            return ['INSERT', 'UPDATE'];
        case 'receptionist':
        case 'front desk officer / receptionist':
            return [
                'INSERT' => ['patients', 'appointments', 'consultation_charges'],
                'UPDATE' => ['appointments']
            ];
        case 'nurse':
        case 'senior staff nurse':
            return [
                'INSERT' => ['bed_observations', 'bed_observation_images'],
                'UPDATE' => ['beds', 'appointments', 'bed_observations']
            ];
        case 'rmo':
        case 'doctor':
        case 'resident medical officer (rmo)':
            return [
                'INSERT' => ['prescriptions', 'diagnoses', 'appointments', 'bed_observations', 'online_consultations'],
                'UPDATE' => ['prescriptions', 'diagnoses', 'appointments', 'beds', 'bed_observations', 'online_consultations']
            ];
        default:
            return [];
    }
}

function canQueryTable($role, $tableName) {
    $allowed = getAllowedTables($role);
    return in_array(strtolower($tableName), $allowed, true);
}

function canWriteTable($role, $tableName, $operation) {
    $operation = strtoupper($operation);
    $tableName = strtolower($tableName);
    $ops = getAllowedWriteOps($role);

    if (strtolower((string)$role) === 'admin') {
        if (in_array($tableName, ['hospitals', 'system_state'], true)) return false;
        return in_array($operation, $ops, true);
    }

    if (isset($ops[$operation])) {
        return in_array($tableName, $ops[$operation], true);
    }

    return false;
}

function checkRateLimit($conn, $hospitalId, $staffId = null, $limit = 30) {
    if (!$conn || !($conn instanceof mysqli)) return true;
    $hospitalId = (int)$hospitalId;
    if ($hospitalId <= 0) return true;
    $maxLimit = (int)$limit > 0 ? (int)$limit : 30;

    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM ai_chat_messages m JOIN ai_conversations c ON m.conversation_id = c.id WHERE c.hospital_id = ? AND m.role = 'user' AND m.created_at >= NOW() - INTERVAL 1 MINUTE");
        if ($stmt) {
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return ($result['cnt'] ?? 0) < $maxLimit;
        }
    } catch (Exception $e) {
        return true;
    }
    return true;
}
