<?php
require_once __DIR__ . '/auth.php';
$patient_id = trim($_GET['id'] ?? $_GET['patient_id'] ?? '');
$token = trim($_GET['token'] ?? '');
if ($patient_id !== '' || $token !== '') {
    $param = $patient_id !== '' ? ('id=' . urlencode($patient_id)) : ('token=' . urlencode($token));
    $canView = hasPermission($conn, 'can_view_files');
    $sec = !empty($_GET['section']) ? ('&section=' . urlencode($_GET['section'])) : ($canView ? '&section=medical-file' : '&section=upload-files');
    header("Location: patient_profile.php?$param$sec", true, 301);
    exit;
}
header("Location: patients.php?view=files", true, 301);
exit;
