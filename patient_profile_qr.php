<?php
// Permanent 301 redirect from legacy patient_profile_qr.php to unified patient_profile.php
$queryString = $_SERVER['QUERY_STRING'] ?? '';
$redirectUrl = 'patient_profile.php' . (!empty($queryString) ? '?' . $queryString : '');
header("Location: " . $redirectUrl, true, 301);
exit;
