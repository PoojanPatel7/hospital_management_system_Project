<?php
require_once __DIR__ . '/auth.php';
$qs = $_SERVER['QUERY_STRING'] ?? '';
$target = !empty($_SESSION['hospital_id'])
    ? ('appointments.php?action=new' . ($qs !== '' ? '&' . $qs : ''))
    : ('patient_book.php' . ($qs !== '' ? '?' . $qs : ''));
header("Location: $target", true, 301);
exit;
