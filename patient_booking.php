<?php
$qs = $_SERVER['QUERY_STRING'] ?? '';
header("Location: patient_book.php" . ($qs !== '' ? '?' . $qs : ''), true, 301);
exit;
