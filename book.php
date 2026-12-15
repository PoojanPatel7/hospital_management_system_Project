<?php
require_once __DIR__ . '/auth.php';
$isSignedIn = !empty($_SESSION['hospital_id']);
$qs = $_SERVER['QUERY_STRING'] ?? '';
if ($isSignedIn) {
    $target = 'appointments.php?action=new' . ($qs !== '' ? '&' . $qs : '');
} else {
    $target = 'patient_book.php' . ($qs !== '' ? '?' . $qs : '');
}
header("Location: $target", true, 301);
exit;
