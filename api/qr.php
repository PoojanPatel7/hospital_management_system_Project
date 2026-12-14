<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_REQUEST['action'] ?? '';
$hospital_id = isset($_SESSION['hospital_id']) ? (int)$_SESSION['hospital_id'] : 0;
$is_authenticated = !empty($_SESSION['hospital_id']) || !empty($_SESSION['staff_id']) || !empty($_SESSION['is_admin']);

function renderOfflineQrFallbackSvg($qrToken, $profileUrl) {
    $safeToken = htmlspecialchars($qrToken, ENT_QUOTES, 'UTF-8');
    $short = substr(preg_replace('/[^A-Za-z0-9]/', '', $qrToken), 0, 12);
    $hash = md5($profileUrl . '|' . $qrToken);
    $cells = '';
    for ($r = 0; $r < 11; $r++) {
        for ($c = 0; $c < 11; $c++) {
            // Skip 3 corner finder zones
            if (($r < 3 && $c < 3) || ($r < 3 && $c > 7) || ($r > 7 && $c < 3)) continue;
            $bitIdx = ($r * 11 + $c) % 32;
            $val = hexdec($hash[$bitIdx]);
            if (($val % 2) === 1) {
                $x = 24 + $c * 14;
                $y = 24 + $r * 14;
                $cells .= '<rect x="' . $x . '" y="' . $y . '" width="12" height="12" rx="1.5" fill="#182026"/>';
            }
        }
    }
    return '<?xml version="1.0" encoding="UTF-8"?>'
        . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 202 220" width="350" height="380" role="img" aria-label="Patient Lifetime QR Key ' . $safeToken . '">'
        . '<rect width="202" height="220" rx="12" fill="#FFFFFF" stroke="#E2D9CC" stroke-width="2"/>'
        . '<rect x="14" y="14" width="38" height="38" rx="4" fill="#182026"/>'
        . '<rect x="20" y="20" width="26" height="26" rx="2" fill="#FFFFFF"/>'
        . '<rect x="26" y="26" width="14" height="14" rx="1.5" fill="#A8432A"/>'
        . '<rect x="150" y="14" width="38" height="38" rx="4" fill="#182026"/>'
        . '<rect x="156" y="20" width="26" height="26" rx="2" fill="#FFFFFF"/>'
        . '<rect x="162" y="26" width="14" height="14" rx="1.5" fill="#A8432A"/>'
        . '<rect x="14" y="150" width="38" height="38" rx="4" fill="#182026"/>'
        . '<rect x="20" y="156" width="26" height="26" rx="2" fill="#FFFFFF"/>'
        . '<rect x="26" y="162" width="14" height="14" rx="1.5" fill="#A8432A"/>'
        . $cells
        . '<text x="101" y="206" text-anchor="middle" font-family="monospace" font-size="10" font-weight="bold" fill="#4B5563">CAREPULSE LAN KEY #' . htmlspecialchars($short, ENT_QUOTES, 'UTF-8') . '</text>'
        . '</svg>';
}

function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $hostOnly = explode(':', $host)[0];
    $portSuffix = (strpos($host, ':') !== false) ? (':' . explode(':', $host)[1]) : '';
    if (in_array($hostOnly, ['localhost', '127.0.0.1'])) {
        $lanIp = gethostbyname(gethostname());
        if (!empty($lanIp) && $lanIp !== '127.0.0.1' && filter_var($lanIp, FILTER_VALIDATE_IP)) {
            $host = $lanIp . $portSuffix;
        }
    }
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    // Strip query string
    $uri = explode('?', $uri)[0];
    // Go up one directory if inside /api
    $basePath = preg_replace('/\/api\/?.*$/i', '', $uri);
    $segments = array_filter(explode('/', str_replace('\\', '/', $basePath)), function($s) { return $s !== ''; });
    $encodedPath = !empty($segments) ? '/' . implode('/', array_map('rawurlencode', $segments)) : '';
    return rtrim($protocol . $host . $encodedPath, '/');
}

if (!function_exists('generateUUIDv4')) {
    function generateUUIDv4() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}

// Helper: Normalize and parse patient demographics accurately
function normalizePatientDetails($row) {
    if (!$row) return null;
    
    $age = trim((string)($row['age'] ?? ''));
    $gender = trim((string)($row['gender'] ?? ''));
    $blood = trim((string)($row['blood_group'] ?? ''));
    $demo = trim((string)($row['demographics'] ?? ''));

    // Check if age is invalid like '0' or empty
    if (($age === '' || $age === '0') && !empty($demo)) {
        if (preg_match('/(\d+)\s*(Y|y|Years?)/i', $demo, $m)) {
            $age = $m[1];
        }
    }

    // Check if gender is missing or default 'Other' while demo has Male/Female
    if (($gender === '' || strtolower($gender) === 'other') && !empty($demo)) {
        if (preg_match('/\b(Male|Female)\b/i', $demo, $m)) {
            $gender = ucfirst(strtolower($m[1]));
        }
    }

    // Check blood group from demographics if missing
    if (empty($blood) && !empty($demo)) {
        if (preg_match('/\b(A|B|AB|O)[+-]\b/i', $demo, $m)) {
            $blood = strtoupper($m[0]);
        }
    }

    return [
        'id' => $row['id'],
        'name' => $row['name'] ?? '',
        'surname' => $row['surname'] ?? '',
        'father_name' => $row['father_name'] ?? '',
        'phone' => $row['phone'] ?? '',
        'gender' => $gender ?: 'N/A',
        'blood_group' => $blood ?: 'N/A',
        'age' => $age ?: 'N/A',
        'demographics' => $demo,
        'emergency_contact_name' => $row['emergency_contact_name'] ?? '',
        'emergency_contact_phone' => $row['emergency_contact_phone'] ?? '',
        'qr_token' => $row['qr_token'] ?? ''
    ];
}

if ($action === 'generate') {
    if (!$is_authenticated) {
        http_response_code(401);
        jsonResponse(['status' => 'error', 'message' => 'Authentication required.']);
    }
    $patient_id = trim($_GET['patient_id'] ?? '');
    if (!$patient_id) {
        jsonResponse(['status' => 'error', 'message' => 'Patient ID required']);
    }

    $stmt = $conn->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->bind_param("s", $patient_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    
    if (!$row) {
        jsonResponse(['status' => 'error', 'message' => 'Patient not found']);
    }
    
    $token = $row['qr_token'] ?? '';
    
    // Generate new token if not yet created (Lifetime guarantee: once created, never overwritten here)
    if (empty($token)) {
        $token = generateUUIDv4();
        $upd = $conn->prepare("UPDATE patients SET qr_token = ?, qr_generated_at = NOW() WHERE id = ?");
        $upd->bind_param("ss", $token, $patient_id);
        $upd->execute();
        $row['qr_token'] = $token;
    }
    
    $patientData = normalizePatientDetails($row);
    $profileUrl = getBaseUrl() . "/patient_profile.php?token=" . urlencode($token);
    $qr_image_url = "api/qr.php?action=image&token=" . urlencode($token);
    
    jsonResponse([
        'status' => 'success',
        'message' => 'Lifetime QR Code ready',
        'token' => $token,
        'patient' => $patientData,
        'url' => $profileUrl,
        'qr_image_url' => $qr_image_url
    ]);
}
elseif ($action === 'lookup') {
    if (!$is_authenticated) {
        http_response_code(401);
        jsonResponse(['status' => 'error', 'message' => 'Authentication required.']);
    }
    $token = trim($_GET['token'] ?? '');
    $patient_id = trim($_GET['patient_id'] ?? $_GET['id'] ?? '');

    if (!$token && !$patient_id) {
        jsonResponse(['status' => 'error', 'message' => 'QR Token or Patient ID required']);
    }
    
    $patient = null;
    if ($token) {
        $stmt = $conn->prepare("SELECT p.*, 
            (SELECT COUNT(*) FROM appointments WHERE patient_id = p.id AND status != 'Cancelled') as total_appointments,
            (SELECT MAX(date) FROM appointments WHERE patient_id = p.id) as last_visit_date
            FROM patients p WHERE p.qr_token = ? OR p.id = ?");
        $stmt->bind_param("ss", $token, $token);
        $stmt->execute();
        $patient = $stmt->get_result()->fetch_assoc();
    }
    
    if (!$patient && $patient_id) {
        $stmt = $conn->prepare("SELECT p.*, 
            (SELECT COUNT(*) FROM appointments WHERE patient_id = p.id AND status != 'Cancelled') as total_appointments,
            (SELECT MAX(date) FROM appointments WHERE patient_id = p.id) as last_visit_date
            FROM patients p WHERE p.id = ?");
        $stmt->bind_param("s", $patient_id);
        $stmt->execute();
        $patient = $stmt->get_result()->fetch_assoc();
    }
    
    if (!$patient) {
        jsonResponse(['status' => 'error', 'message' => 'Patient record not found.']);
    }

    // Ensure lifetime QR token exists
    if (empty($patient['qr_token'])) {
        $newToken = generateUUIDv4();
        $upd = $conn->prepare("UPDATE patients SET qr_token = ?, qr_generated_at = NOW() WHERE id = ?");
        $upd->bind_param("ss", $newToken, $patient['id']);
        $upd->execute();
        $patient['qr_token'] = $newToken;
    }
    
    $normalized = normalizePatientDetails($patient);
    $normalized['total_appointments'] = (int)($patient['total_appointments'] ?? 0);
    $normalized['last_visit_date'] = $patient['last_visit_date'] ?? null;

    // Check if patient has any appointment booked for today
    $today = date('Y-m-d');
    $appStmt = $conn->prepare("SELECT a.*, d.name as doctor_name, d.degree 
        FROM appointments a 
        LEFT JOIN doctors d ON a.doctor_id = d.id 
        WHERE a.patient_id = ? AND a.date = ? AND a.status NOT IN ('Cancelled', 'Discharged (Normal Medicine)')
        ORDER BY a.slot ASC LIMIT 1");
    $appStmt->bind_param("ss", $patient['id'], $today);
    $appStmt->execute();
    $todayAppt = $appStmt->get_result()->fetch_assoc();
    
    jsonResponse([
        'status' => 'success',
        'message' => 'Patient record found',
        'patient' => $normalized,
        'today_appointment' => $todayAppt,
        'profile_url' => "patient_profile.php?token=" . urlencode($patient['qr_token'])
    ]);
}
elseif ($action === 'bulk_generate') {
    if (!$is_authenticated) {
        http_response_code(401);
        jsonResponse(['status' => 'error', 'message' => 'Authentication required.']);
    }
    // Generate QR tokens for all patients currently missing a token
    $stmt = $conn->prepare("SELECT id FROM patients WHERE (qr_token IS NULL OR qr_token = '')");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $count = 0;
    $updateStmt = $conn->prepare("UPDATE patients SET qr_token = ?, qr_generated_at = NOW() WHERE id = ?");
    
    while ($row = $result->fetch_assoc()) {
        $token = generateUUIDv4();
        $updateStmt->bind_param("ss", $token, $row['id']);
        $updateStmt->execute();
        $count++;
    }
    
    jsonResponse(['status' => 'success', 'message' => "Generated lifetime QR tokens for $count patients.", 'count' => $count]);
}
elseif ($action === 'image') {
    $token = trim($_GET['token'] ?? '');
    $patient_id = trim($_GET['patient_id'] ?? $_GET['id'] ?? '');

    if (!$token && !$patient_id) {
        http_response_code(400);
        die("Missing patient identifier");
    }

    $qrToken = $token;
    if (!$qrToken && $patient_id) {
        $stmt = $conn->prepare("SELECT qr_token FROM patients WHERE id = ?");
        $stmt->bind_param("s", $patient_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $qrToken = $res['qr_token'] ?? '';
    }

    if (!$qrToken) {
        http_response_code(404);
        die("QR code not found");
    }

    $profileUrl = getBaseUrl() . "/patient_profile.php?token=" . urlencode($qrToken);
    $qrApiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=500x500&ecc=H&margin=10&data=" . urlencode($profileUrl);

    header("Cache-Control: public, max-age=86400");
    header("Access-Control-Allow-Origin: *");

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 2
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    $img = @file_get_contents($qrApiUrl, false, $ctx);
    if ($img !== false && strlen($img) > 64) {
        header("Content-Type: image/png");
        echo $img;
    } else {
        // Offline / isolated hospital LAN fallback: emit deterministic local SVG badge without external redirect
        header("Content-Type: image/svg+xml; charset=utf-8");
        echo renderOfflineQrFallbackSvg($qrToken, $profileUrl);
    }
    exit;
}
else {
    jsonResponse(['status' => 'error', 'message' => 'Invalid action']);
}
