<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
require_once 'auth.php';
require_once __DIR__ . '/includes/hospital_config.php';

$token = trim($_GET['token'] ?? '');
$patient_id_param = trim($_GET['patient_id'] ?? $_GET['id'] ?? '');

$patient = null;
if (!empty($token)) {
    // Lookup patient directly by unique lifetime QR token or MRN
    $stmt = $conn->prepare("SELECT * FROM patients WHERE qr_token = ? OR id = ?");
    $stmt->bind_param("ss", $token, $token);
    $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();
}

if (!$patient && !empty($patient_id_param)) {
    $stmt = $conn->prepare("SELECT * FROM patients WHERE id = ? OR qr_token = ?");
    $stmt->bind_param("ss", $patient_id_param, $patient_id_param);
    $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();
}

$isStaffLoggedIn = isset($_SESSION['hospital_id']) || isset($_SESSION['staff_id']);

$isAdminUser = (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') 
    || (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'])
    || (!isset($_SESSION['staff_id']) && isset($_SESSION['hospital_id']))
    || (isset($_SESSION['staff_role']) && (strtolower($_SESSION['staff_role']) === 'system administrator' || strpos(strtolower($_SESSION['staff_role']), 'admin') !== false));

$canViewFiles = $isAdminUser || (function_exists('hasPermission') ? hasPermission($conn, 'can_view_files') : true);
$canUpload = $isAdminUser || (function_exists('hasPermission') ? hasPermission($conn, 'can_upload') : true);

if (!$patient) {
    if ($isStaffLoggedIn) {
        include 'includes/header.php';
        ?>
        <div class="max-w-xl mx-auto my-12 cp-card p-8 text-center space-y-4">
            <div class="w-16 h-16 bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] rounded-2xl flex items-center justify-center text-3xl mx-auto">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <h2 class="text-xl font-extrabold text-[#182026] tracking-tight">Patient Record / QR Code Not Found</h2>
            <p class="text-xs sm:text-sm text-[#4B5563] leading-relaxed">No patient record in the system matches the scanned QR token or MRN. Please verify the code or search the patient directory.</p>
            <div class="pt-2 flex flex-col sm:flex-row gap-2.5 justify-center">
                <button type="button" onclick="if(typeof openQRScannerModal === 'function'){openQRScannerModal();}else{window.location.href='patients.php';}" class="cp-btn cp-btn-primary">
                    <i class="fa-solid fa-camera"></i>
                    <span>Scan Another QR</span>
                </button>
                <a href="patients.php" class="cp-btn cp-btn-secondary">
                    <i class="fa-solid fa-address-book text-[#0F6B58]"></i>
                    <span>Patient Directory</span>
                </a>
            </div>
        </div>
        <?php
        include 'includes/footer.php';
    } else {
        $publicPageTitle = 'QR Pass Not Found | ' . CP_HOSPITAL_FULL_NAME;
        include __DIR__ . '/includes/public_header.php';
        ?>
        <div class="max-w-md mx-auto my-8 cp-card p-7 sm:p-8 text-center space-y-4">
            <div class="w-16 h-16 bg-[#FEE2E2] text-[#C81E1E] rounded-2xl flex items-center justify-center text-3xl mx-auto border border-[#FCA5A5]">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <h1 class="text-xl font-extrabold text-[#182026] tracking-tight">QR Arrival Pass Not Found</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] leading-relaxed">This QR code does not match any registered patient in our hospital directory. Please verify with hospital reception.</p>
            <div class="pt-2 flex flex-col sm:flex-row gap-2.5 justify-center">
                <a href="patient_book.php" class="cp-btn cp-btn-primary">
                    <i class="fa-solid fa-calendar-plus"></i>
                    <span>Book Appointment</span>
                </a>
                <a href="login.php" class="cp-btn cp-btn-secondary">
                    <i class="fa-solid fa-user-doctor text-[#A8432A]"></i>
                    <span>Staff Sign In</span>
                </a>
            </div>
        </div>
        <?php
        include __DIR__ . '/includes/public_footer.php';
    }
    exit;
}

$patient_id = $patient['id'];

// Ensure lifetime QR token is generated if missing
if (empty($patient['qr_token'])) {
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
    $newToken = generateUUIDv4();
    $upd = $conn->prepare("UPDATE patients SET qr_token = ?, qr_generated_at = NOW() WHERE id = ?");
    $upd->bind_param("ss", $newToken, $patient['id']);
    $upd->execute();
    $token = $newToken;
    $patient['qr_token'] = $newToken;
} else {
    $token = $patient['qr_token'];
}

// Normalize demographics
$age = trim((string)($patient['age'] ?? ''));
$gender = trim((string)($patient['gender'] ?? ''));
$blood = trim((string)($patient['blood_group'] ?? ''));
$demo = trim((string)($patient['demographics'] ?? ''));

if (($age === '' || $age === '0') && !empty($demo)) {
    if (preg_match('/(\d+)\s*(Y|y|Years?)/i', $demo, $m)) $age = $m[1];
}
if (($gender === '' || strtolower($gender) === 'other') && !empty($demo)) {
    if (preg_match('/\b(Male|Female)\b/i', $demo, $m)) $gender = ucfirst(strtolower($m[1]));
}
if (empty($blood) && !empty($demo)) {
    if (preg_match('/\b(A|B|AB|O)[+-]\b/i', $demo, $m)) $blood = strtoupper($m[0]);
}

$surname = trim((string)($patient['surname'] ?? ''));
$firstName = trim((string)($patient['name'] ?? ''));
$fatherName = trim((string)($patient['father_name'] ?? ''));

// Always construct full name as: Surname First_Name Father_Name
$nameParts = array_filter([$surname, $firstName, $fatherName]);
$fullName = !empty($nameParts) ? implode(' ', $nameParts) : 'Patient Record';
$initials = function_exists('cp_initials')
    ? cp_initials($fullName, 'BM')
    : strtoupper(substr($firstName ?: ($surname ?: 'P'), 0, 1) . substr($surname ?: ($fatherName ?: 'R'), 0, 1));

if (!function_exists('formatDateDMY')) {
    function formatDateDMY($dateStr) {
        if (empty($dateStr)) return '-';
        $ts = strtotime($dateStr);
        return $ts ? date('d-m-Y', $ts) : $dateStr;
    }
}

// Hospital name resolution
$hospital_id = $_SESSION['hospital_id'] ?? ($patient['hospital_id'] ?? 1);
$hospital_name = CP_HOSPITAL_FULL_NAME;
if ($hospital_id) {
    $hStmt = $conn->prepare("SELECT name FROM hospitals WHERE id = ?");
    if ($hStmt) {
        $hStmt->bind_param("i", $hospital_id);
        $hStmt->execute();
        $hRes = $hStmt->get_result()->fetch_assoc();
        if ($hRes && !empty($hRes['name'])) {
            $hospital_name = $hRes['name'];
        }
    }
}

// Compute URLs
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$protocol = $isHttps ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$hostOnly = explode(':', $host)[0];
$portSuffix = (strpos($host, ':') !== false) ? (':' . explode(':', $host)[1]) : '';
$doctorHost = $host;
if (in_array($hostOnly, ['localhost', '127.0.0.1'])) {
    $lanIp = gethostbyname(gethostname());
    if (!empty($lanIp) && $lanIp !== '127.0.0.1' && filter_var($lanIp, FILTER_VALIDATE_IP)) {
        $doctorHost = $lanIp . $portSuffix;
    }
}

$rawScriptDir = str_replace('\\', '/', dirname($_SERVER['PHP_SELF']));
$dirParts = array_filter(explode('/', $rawScriptDir), function($p) { return $p !== ''; });
$encodedScriptDir = !empty($dirParts) ? '/' . implode('/', array_map('rawurlencode', $dirParts)) : '';

$doctorBaseUrl = rtrim($protocol . $doctorHost . $encodedScriptDir, '/');
$localBaseUrl = rtrim($protocol . $host . $encodedScriptDir, '/');

$fullProfileUrl = $doctorBaseUrl . "/patient_profile.php?token=" . urlencode($token);
$qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=500x500&ecc=H&margin=10&data=" . urlencode($fullProfileUrl);
$localQrImageUrl = $localBaseUrl . "/api/qr.php?action=image&token=" . urlencode($token);
$offlineQrFallbackSvg = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" rx="10" fill="#FFFFFF" stroke="#E2D9CC" stroke-width="2"/><rect x="10" y="10" width="28" height="28" fill="#182026"/><rect x="16" y="16" width="16" height="16" fill="#FFFFFF"/><rect x="20" y="20" width="8" height="8" fill="#A8432A"/><rect x="82" y="10" width="28" height="28" fill="#182026"/><rect x="88" y="16" width="16" height="16" fill="#FFFFFF"/><rect x="92" y="20" width="8" height="8" fill="#A8432A"/><rect x="10" y="82" width="28" height="28" fill="#182026"/><rect x="16" y="88" width="16" height="16" fill="#FFFFFF"/><rect x="20" y="92" width="8" height="8" fill="#A8432A"/><rect x="46" y="46" width="28" height="28" rx="4" fill="#A8432A"/></svg>');

// Phone masking for public guests
$rawPhone = trim((string)($patient['phone'] ?? ''));
if (!empty($rawPhone)) {
    $cleanPhone = preg_replace('/[^0-9+]/', '', $rawPhone);
    if (strlen($cleanPhone) >= 8) {
        $maskedPhone = substr($cleanPhone, 0, 3) . '••••••' . substr($cleanPhone, -3);
    } else {
        $maskedPhone = $rawPhone;
    }
} else {
    $maskedPhone = 'Not provided';
}

$loginRedirectUrl = "login.php?redirect=" . urlencode("patient_profile.php?token=" . urlencode($token));

// 1. Check if patient has an active appointment / token today (shared safely with public arrival pass & staff cockpit)
$today = date('Y-m-d');
$todayApptStmt = $conn->prepare("
    SELECT a.*, d.name AS doctor_name, d.degree,
           GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', ') AS doctor_specialties,
           (SELECT COUNT(*) FROM diagnoses dg WHERE dg.appointment_id = a.id) AS diag_count
    FROM appointments a
    LEFT JOIN doctors d ON a.doctor_id = d.id
    LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id
    LEFT JOIN departments dep ON dc.department_id = dep.id
    WHERE a.patient_id = ? AND (a.date = ? OR a.stage >= 1) AND a.status NOT IN ('Cancelled')
    GROUP BY a.id
    ORDER BY (a.token_number IS NOT NULL AND a.token_number > 0) DESC, a.id DESC 
    LIMIT 1
");
$todayApptStmt->bind_param("ss", $patient_id, $today);
$todayApptStmt->execute();
$existingTodayAppt = $todayApptStmt->get_result()->fetch_assoc();

// Check if patient has already gone through diagnosis today
$hasDiagnosisToday = false;
if ($existingTodayAppt) {
    $diagCount = (int)($existingTodayAppt['diag_count'] ?? 0);
    $stage = (int)($existingTodayAppt['stage'] ?? 0);
    $status = $existingTodayAppt['status'] ?? '';
    if ($diagCount > 0 || $stage >= 5 || stripos($status, 'Discharged') !== false || stripos($status, 'Completed') !== false) {
        $hasDiagnosisToday = true;
    }
}

$activeTokenNum = null;
$activeApptCode = null;
if (!$hasDiagnosisToday && !empty($existingTodayAppt['token_number']) && (int)$existingTodayAppt['token_number'] > 0) {
    $activeTokenNum = (int)$existingTodayAppt['token_number'];
}
if (!empty($existingTodayAppt['id'])) {
    $activeApptCode = sprintf("APP-%04d", (int)$existingTodayAppt['id']);
}

// =========================================================================
// VIEW 1: PUBLIC QR ARRIVAL PASS FOR PATIENT / GUEST (SHELL 1 - NO STAFF CHROME)
// =========================================================================
if (!$isStaffLoggedIn):
    $logoPath = __DIR__ . '/images/Logo.png';
    $publicLogoUri = file_exists($logoPath) ? ('data:image/png;base64,' . base64_encode(file_get_contents($logoPath))) : 'images/Logo.png';
    $publicPageTitle = $fullName . ' - Patient QR Arrival Pass | ' . $hospital_name;
    $ogTitle = htmlspecialchars('Patient Health Pass: ' . $fullName . ' (' . $patient_id . ')');
    $ogDesc = htmlspecialchars($hospital_name . ' - Verified patient QR arrival pass and digital health identifier.');
    $ogImg = htmlspecialchars($qrImageUrl);
    $ogUrl = htmlspecialchars($fullProfileUrl);
    $publicHeadExtra = <<<HTML
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="{$hospital_name}" />
    <meta property="og:title" content="{$ogTitle}" />
    <meta property="og:description" content="{$ogDesc}" />
    <meta property="og:image" content="{$ogImg}" />
    <meta property="og:image:secure_url" content="{$ogImg}" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="500" />
    <meta property="og:image:height" content="500" />
    <meta property="og:url" content="{$ogUrl}" />
HTML;

    include __DIR__ . '/includes/public_header.php';
?>
    <div class="max-w-xl mx-auto space-y-5 pb-6">

        <!-- Architectural Terracotta & Slate Arrival Pass Card -->
        <section class="cp-card overflow-hidden" data-cp-enter>
            <!-- Top Charcoal Slate Identity Band -->
            <div class="bg-[#182026] text-white p-5 sm:p-7 border-b border-[#2A353E]">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="cp-pill bg-[#A8432A] text-white text-[10px] uppercase tracking-wider">
                                <i class="fa-solid fa-id-badge"></i>
                                <span>Verified Patient QR Arrival Pass</span>
                            </span>
                            <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>Active Pass</span>
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight text-white break-words">
                            <?= htmlspecialchars($fullName) ?>
                        </h1>
                        <div class="mt-3 flex flex-wrap items-baseline gap-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#CBBFA9] block">Hospital MRN</span>
                                <span class="cp-mono cp-num text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                                    <?= htmlspecialchars($patient_id) ?>
                                </span>
                            </div>
                            <?php if ($activeTokenNum): ?>
                            <div class="pl-3 border-l border-white/20">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#A7DFD2] block">Today's Queue Token</span>
                                <span class="cp-mono cp-num text-2xl sm:text-3xl font-extrabold text-[#A7DFD2]">
                                    #<?= str_pad((string)$activeTokenNum, 2, '0', STR_PAD_LEFT) ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center text-xl sm:text-2xl font-extrabold border border-[#F2C9BE]/30 shrink-0">
                        <?= htmlspecialchars($initials) ?>
                    </div>
                </div>

                <!-- Privacy-Protected Patient Metadata Strip -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mt-5 pt-4 border-t border-white/15">
                    <div class="rounded-xl bg-white/5 border border-white/10 p-2.5">
                        <span class="text-[10px] uppercase tracking-wider text-[#CBBFA9] font-bold block">Blood Group</span>
                        <span class="cp-num text-sm font-extrabold text-white mt-0.5 block"><?= htmlspecialchars($blood ?: 'Not Recorded') ?></span>
                    </div>
                    <div class="rounded-xl bg-white/5 border border-white/10 p-2.5">
                        <span class="text-[10px] uppercase tracking-wider text-[#CBBFA9] font-bold block">Age / Sex</span>
                        <span class="cp-num text-sm font-extrabold text-white mt-0.5 block">
                            <?= htmlspecialchars($age ? $age . ' Y' : '--') ?> / <?= htmlspecialchars($gender ?: '--') ?>
                        </span>
                    </div>
                    <div class="rounded-xl bg-white/5 border border-white/10 p-2.5 col-span-2">
                        <span class="text-[10px] uppercase tracking-wider text-[#CBBFA9] font-bold flex items-center gap-1">
                            <i class="fa-solid fa-shield-halved text-[#A7DFD2]"></i>
                            <span>Privacy-Masked Mobile</span>
                        </span>
                        <span class="cp-mono cp-num text-sm font-bold text-white mt-0.5 block"><?= htmlspecialchars($maskedPhone) ?></span>
                    </div>
                </div>
            </div>

            <!-- Arrival QR Scan Zone -->
            <div class="p-6 sm:p-8 bg-white text-center space-y-4">
                <?php if ($activeTokenNum && !empty($existingTodayAppt)): ?>
                <div class="p-3.5 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] text-left flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Today's Active OPD Arrival</div>
                        <div class="text-sm font-extrabold text-[#182026] mt-0.5">
                            <?= htmlspecialchars($existingTodayAppt['slot'] ?: 'Walk-In OPD') ?>
                            <?php if (!empty($existingTodayAppt['doctor_name'])): ?>
                            &bull; Dr. <?= htmlspecialchars(preg_replace('/^Dr\.?\s*/i', '', $existingTodayAppt['doctor_name'])) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="cp-mono cp-num text-xl font-extrabold px-3 py-1.5 rounded-xl bg-[#0F6B58] text-white shrink-0">
                        #<?= str_pad((string)$activeTokenNum, 2, '0', STR_PAD_LEFT) ?>
                    </span>
                </div>
                <?php endif; ?>

                <div>
                    <span class="text-[11px] uppercase tracking-widest font-extrabold text-[#5C6470]">Reception &amp; Doctor Check-In</span>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#182026] mt-0.5 tracking-tight">Show this QR Pass at the Desk</h2>
                </div>

                <!-- High-Contrast QR Frame with Local Fallback -->
                <div class="inline-flex flex-col items-center p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC]">
                    <div class="bg-white p-2.5 rounded-xl border border-[#E2D9CC]">
                        <img src="<?= htmlspecialchars($localQrImageUrl) ?>"
                             onerror="if(!this.dataset.remoteTried){this.dataset.remoteTried='1';this.src='<?= htmlspecialchars($qrImageUrl, ENT_QUOTES) ?>';}else{this.onerror=null;this.src='<?= htmlspecialchars($offlineQrFallbackSvg, ENT_QUOTES) ?>';}"
                             alt="Patient QR Arrival Pass for <?= htmlspecialchars($fullName) ?>"
                             class="w-52 h-52 sm:w-56 sm:h-56 object-contain mx-auto rounded-lg" />
                    </div>
                    <div class="mt-2.5 flex items-center gap-2 text-[11px] text-[#5C6470] cp-mono cp-num font-semibold">
                        <i class="fa-solid fa-qrcode text-[#A8432A]"></i>
                        <span>PASS ID: <?= htmlspecialchars(strtoupper(substr($token, 0, 12))) ?></span>
                    </div>
                </div>

                <p class="text-xs sm:text-sm text-[#4B5563] leading-relaxed max-w-md mx-auto">
                    Authorized hospital clinicians scan this lifetime pass to check you in, issue queue tokens, and review clinical records securely.
                </p>

                <!-- Action Buttons (>= 48px touch targets) -->
                <div class="pt-2 space-y-2.5">
                    <button type="button" id="btn-share-doctor" onclick="shareDirectToDoctor()" class="cp-btn cp-btn-primary w-full !min-h-[48px] !rounded-2xl justify-between px-4">
                        <span class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-share-nodes"></i>
                            </span>
                            <span class="text-left">
                                <span class="text-[10px] uppercase tracking-wider font-bold text-[#FCEEE9] block leading-tight">Digital Arrival Pass</span>
                                <span class="text-sm font-extrabold block leading-snug">Share Pass with Doctor</span>
                            </span>
                        </span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <a href="<?= htmlspecialchars($localQrImageUrl) ?>" download="Patient_QR_<?= htmlspecialchars($patient_id) ?>.png" class="cp-btn cp-btn-secondary w-full !min-h-[44px]">
                            <i class="fa-solid fa-download text-[#0F6B58]"></i>
                            <span>Save QR Image</span>
                        </a>
                        <a href="patient_book.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px]">
                            <i class="fa-solid fa-calendar-plus text-[#A8432A]"></i>
                            <span>Book Follow-Up</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Discreet Clinical Staff Sign-In Link (Zero Staff Chrome) -->
        <div class="text-center">
            <a href="<?= htmlspecialchars($loginRedirectUrl) ?>" class="inline-flex items-center gap-2 text-xs font-bold text-[#4B5563] hover:text-[#A8432A] transition py-2.5 px-4 rounded-xl bg-white border border-[#E2D9CC] hover:border-[#CBBFA9]">
                <i class="fa-solid fa-user-doctor text-[#A8432A]"></i>
                <span>Attending Doctor or Hospital Staff? Sign In to Open Chart</span>
                <i class="fa-solid fa-chevron-right text-[10px] text-[#5C6470]"></i>
            </a>
        </div>
    </div>

    <!-- Public Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 bg-[#182026] text-white px-5 py-3 rounded-2xl shadow-xl border border-[#2A353E] flex items-center gap-2.5 text-xs font-bold transition-all transform translate-y-16 opacity-0 pointer-events-none">
        <i id="toast-icon" class="fa-solid fa-circle-check text-[#A7DFD2] text-sm"></i>
        <span id="toast-text">Notification</span>
    </div>

    <script>
    const shareData = {
        patientName: "<?= addslashes($fullName) ?>",
        patientMrn: "<?= addslashes($patient_id) ?>",
        patientBlood: "<?= addslashes($blood ?: 'N/A') ?>",
        patientAge: "<?= addslashes($age ?: '--') ?>",
        patientGender: "<?= addslashes($gender ?: '--') ?>",
        hospitalName: "<?= addslashes($hospital_name) ?>",
        profileUrl: "<?= addslashes($fullProfileUrl) ?>"
    };

    function generateShareText() {
        return `*PATIENT HEALTH PASS - ${shareData.hospitalName.toUpperCase()}*\n` +
               `--------------------------------\n` +
               `Patient: ${shareData.patientName}\n` +
               `MRN: ${shareData.patientMrn}\n` +
               `Blood: ${shareData.patientBlood} | Age/Sex: ${shareData.patientAge} / ${shareData.patientGender}\n\n` +
               `Patient Profile Link (Tap to Open):\n` +
               `${shareData.profileUrl}\n\n` +
               `(Doctor: Tap the link above to view verified medical records, prescriptions & diagnostic reports)`;
    }

    async function shareDirectToDoctor() {
        const btn = document.getElementById('btn-share-doctor');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<span class="text-xs font-bold py-1 w-full text-center"><i class="fa-solid fa-share-nodes mr-1.5"></i> Preparing Share Link...</span>`;

        const text = generateShareText();
        try {
            if (navigator.clipboard) await navigator.clipboard.writeText(text);
        } catch(e) {}

        if (navigator.share) {
            try {
                await navigator.share({
                    title: `Patient Health Pass: ${shareData.patientName} (${shareData.patientMrn})`,
                    text: text,
                    url: shareData.profileUrl
                });
                btn.innerHTML = originalHtml;
                btn.disabled = false;
                showToast("Pass shared successfully!", "fa-solid fa-check text-[#A7DFD2]");
                return;
            } catch(e) {
                if (e.name === 'AbortError') {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                    return;
                }
            }
        }

        const waUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(text)}`;
        window.open(waUrl, '_blank');
        btn.innerHTML = originalHtml;
        btn.disabled = false;
        showToast("Link copied & WhatsApp opened.", "fa-solid fa-check text-[#A7DFD2]");
    }

    function showToast(text, iconClass) {
        const toast = document.getElementById('toast');
        const toastText = document.getElementById('toast-text');
        const toastIcon = document.getElementById('toast-icon');
        if (!toast) return;
        toastText.textContent = text;
        if (iconClass) toastIcon.className = iconClass;
        toast.classList.remove('translate-y-16', 'opacity-0', 'pointer-events-none');
        setTimeout(() => {
            toast.classList.add('translate-y-16', 'opacity-0', 'pointer-events-none');
        }, 3000);
    }
    </script>
<?php
    include __DIR__ . '/includes/public_footer.php';
    exit;
endif;
?>

<?php
// =========================================================================
// VIEW 2: AUTHENTICATED CLINICAL COCKPIT (ELATION-INSPIRED 3-PANE ON LG+)
// =========================================================================

// Fetch recorded allergies from recent appointments (without exposing anything if none recorded)
$patientAllergies = [];
$allergyStmt = $conn->prepare("SELECT DISTINCT allergies FROM appointments WHERE patient_id = ? AND allergies IS NOT NULL AND TRIM(allergies) != '' ORDER BY id DESC LIMIT 10");
if ($allergyStmt) {
    $allergyStmt->bind_param("s", $patient_id);
    $allergyStmt->execute();
    $aRes = $allergyStmt->get_result();
    while ($ar = $aRes->fetch_assoc()) {
        $val = trim((string)$ar['allergies']);
        if ($val !== '' && !in_array(strtolower($val), ['none', 'none reported', 'none recorded', 'nil', 'n/a', 'nkda', '-'])) {
            $patientAllergies[] = $val;
        }
    }
}
$hasAllergyAlert = !empty($patientAllergies);
$allergyDisplayText = $hasAllergyAlert ? implode(', ', $patientAllergies) : 'No Known Drug Allergies (NKDA)';

// Fetch latest recorded vital signs from bed_observations for sticky identity summary
$latestVitals = null;
$lvStmt = $conn->prepare("SELECT bo.*, DATE_FORMAT(bo.observed_at, '%d-%b %h:%i %p') AS observed_label FROM bed_observations bo WHERE bo.patient_id = ? ORDER BY bo.id DESC LIMIT 1");
if ($lvStmt) {
    $lvStmt->bind_param("s", $patient_id);
    $lvStmt->execute();
    $latestVitals = $lvStmt->get_result()->fetch_assoc();
}

// 2. Check if patient is currently admitted to an Inpatient Bed / ICU
$admittedBed = null;
$bedStmt = $conn->prepare("SELECT * FROM beds WHERE (patient_id = ? OR patient_id = ?) AND status = 'Occupied' LIMIT 1");
if ($bedStmt) {
    $bedStmt->bind_param("ss", $patient_id, $patient['id']);
    $bedStmt->execute();
    $admittedBed = $bedStmt->get_result()->fetch_assoc();
}
if (!$admittedBed && !empty($existingTodayAppt['bed_number'])) {
    $bedStmt2 = $conn->prepare("SELECT * FROM beds WHERE bed_number = ? LIMIT 1");
    if ($bedStmt2) {
        $bedStmt2->bind_param("s", $existingTodayAppt['bed_number']);
        $bedStmt2->execute();
        $admittedBed = $bedStmt2->get_result()->fetch_assoc();
    }
}
$isAdmitted = !empty($admittedBed);
$admittedBedNumber = $admittedBed['bed_number'] ?? ($existingTodayAppt['bed_number'] ?? null);
$admittedBedType = $admittedBed['type'] ?? 'General';
$admittedBedWing = $admittedBed['wing'] ?? 'Inpatient Ward';

include 'includes/header.php';
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<style>
/* Clean PDF Export & Print Rules (1 Appointment per Page, Zero Content Cut) */
@media print {
    body * { visibility: hidden !important; }
    #pdf-print-stage, #pdf-print-stage * { visibility: visible !important; }
    #pdf-print-stage {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        display: block !important;
    }
    .pdf-appointment-page {
        page-break-after: always !important;
        break-after: page !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        width: 100% !important;
        min-height: 98vh !important;
        box-sizing: border-box !important;
        padding: 10mm 12mm !important;
        margin: 0 0 10mm 0 !important;
        background: #ffffff !important;
        border-bottom: 2px dashed #CBBFA9 !important;
    }
}

/* Clean scrollbars */
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

/* ======================================================== */
/* MEDICAL CASE FILE / DOSSIER BOOK STYLING (TERRACOTTA & SLATE) */
/* ======================================================== */
.medical-book-container {
    perspective: 1400px;
}
.medical-folder-cover {
    background: #182026;
    border: 2px solid #2A353E;
    box-shadow: 0 14px 32px -12px rgba(24, 32, 38, 0.25);
    position: relative;
}
.medical-folder-cover::before {
    content: '';
    position: absolute;
    top: 0; bottom: 0; left: 24px;
    width: 2px;
    background: rgba(255,255,255,0.14);
}
.medical-page-sheet {
    background-color: #FFFFFF;
    box-shadow: 0 4px 14px -4px rgba(24, 32, 38, 0.06);
    border: 1px solid #E2D9CC;
    position: relative;
    transition: transform 160ms cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 160ms cubic-bezier(0.2, 0.8, 0.2, 1);
}
@media (hover: hover) and (pointer: fine) {
    .medical-page-sheet:hover {
        box-shadow: 0 12px 28px -10px rgba(24, 32, 38, 0.12);
    }
}
/* Ruled clinical letterhead watermark */
.rx-watermark {
    position: absolute;
    right: 20px;
    bottom: 20px;
    font-size: 110px;
    font-family: Georgia, serif;
    font-weight: 900;
    color: rgba(168, 67, 42, 0.05);
    pointer-events: none;
    line-height: 1;
    user-select: none;
}

/* File Tab Buttons */
.file-folder-tab {
    position: relative;
    transition: all 160ms cubic-bezier(0.2, 0.8, 0.2, 1);
}
.file-folder-tab.active-tab {
    background-color: #FFFFFF !important;
    color: #182026 !important;
    font-weight: 800 !important;
    box-shadow: 0 -4px 10px rgba(24, 32, 38, 0.04), 0 2px 0 #FFFFFF;
    border-bottom: 2px solid transparent !important;
}
</style>

<!-- Main Clinical Dossier Cockpit Wrapper -->
<div class="max-w-[1680px] mx-auto space-y-4 pb-24 md:pb-12">

    <!-- ================= MOBILE & TABLET TOP IDENTITY BANNER (< lg) ================= -->
    <div id="top-identity-banner" class="lg:hidden cp-card relative overflow-hidden">

        <!-- 1. COMPACT COLLAPSED VIEW (DEFAULT MOBILE VIEW) -->
        <div id="top-banner-collapsed-view" class="p-3.5 sm:p-4 bg-white">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                
                <!-- Patient Identity & Demographics Block -->
                <div class="flex items-start sm:items-center gap-3 min-w-0 flex-1">
                    <div class="shrink-0 pt-0.5 sm:pt-0">
                        <span class="cp-mono cp-num text-xs font-extrabold bg-[#182026] text-white px-2.5 py-1 rounded-lg tracking-tight inline-block">
                            <?= htmlspecialchars($patient_id) ?>
                        </span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <span class="cp-phi-mask text-sm sm:text-base font-extrabold text-[#182026] leading-snug break-words tracking-tight" title="<?= htmlspecialchars($fullName) ?>">
                                <?= htmlspecialchars($fullName) ?>
                            </span>

                            <?php if ($isAdmitted): ?>
                            <span class="cp-pill text-[10px] bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]">
                                <i class="fa-solid fa-bed-pulse"></i>
                                <span class="cp-num">Bed #<?= htmlspecialchars($admittedBedNumber) ?></span>
                            </span>
                            <?php endif; ?>

                            <span id="top-collapsed-token-badge" class="<?= $activeTokenNum ? 'inline-flex' : 'hidden' ?> items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cp-num shrink-0">
                                <i class="fa-solid fa-ticket text-[10px]"></i>
                                <span id="top-collapsed-token-text">Token #<?= $activeTokenNum ?></span>
                            </span>
                        </div>

                        <!-- Secondary Row: Phone, Demographics & Allergy Flag -->
                        <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                            <?php if (!empty($rawPhone)): ?>
                            <a href="tel:<?= htmlspecialchars($rawPhone) ?>" class="cp-phi-mask inline-flex items-center gap-1.5 cp-mono cp-num text-xs font-bold text-[#A8432A] hover:text-[#8F3721] bg-[#FCEEE9] px-2 py-0.5 rounded-md border border-[#F2C9BE] transition shrink-0" title="Tap to Call Patient">
                                <i class="fa-solid fa-phone text-[10px]"></i>
                                <span><?= htmlspecialchars($rawPhone) ?></span>
                            </a>
                            <?php endif; ?>

                            <span class="text-[11px] font-bold text-[#4B5563] flex items-center gap-1.5 cp-num">
                                <?php if (!empty($age)): ?><span><?= htmlspecialchars($age) ?> Y</span><?php endif; ?>
                                <?php if (!empty($gender)): ?><span class="text-[#CBBFA9]">/</span><span><?= htmlspecialchars($gender) ?></span><?php endif; ?>
                                <?php if (!empty($blood)): ?><span class="text-[#CBBFA9]">/</span><span class="text-[#A8432A] font-extrabold"><?= htmlspecialchars($blood) ?></span><?php endif; ?>
                            </span>

                            <?php if ($hasAllergyAlert): ?>
                            <span class="cp-pill text-[10px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>Allergy: <?= htmlspecialchars($allergyDisplayText) ?></span>
                            </span>
                            <?php else: ?>
                            <span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">
                                <i class="fa-solid fa-shield-check"></i>
                                <span>NKDA</span>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Controls Block -->
                <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0 pt-2 sm:pt-0 border-t border-[#E2D9CC] sm:border-0">
                    <div id="top-collapsed-action-buttons" class="flex items-center gap-1.5">
                        <?php if ($activeTokenNum): ?>
                        <button type="button" onclick="openSection('section-today-visit')" class="cp-btn cp-btn-pine !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs cp-num">
                            <i class="fa-solid fa-ticket text-xs"></i>
                            <span>Token #<?= $activeTokenNum ?></span>
                        </button>
                        <?php else: ?>
                        <button type="button" onclick="openSection('section-today-visit'); focusTokenInput();" class="cp-btn cp-btn-ink !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs">
                            <i class="fa-solid fa-ticket text-[#FCD34D] text-xs"></i>
                            <span>+ Token</span>
                        </button>
                        <?php endif; ?>

                        <?php if ($isAdmitted): ?>
                        <button type="button" onclick="openSection('section-bed-rounds')" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs" title="Hourly Bed Round Check">
                            <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                            <span>Round</span>
                        </button>
                        <?php endif; ?>
                    </div>

                    <button type="button" onclick="toggleTopBannerCollapse()" id="btn-toggle-collapsed-expand" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs shrink-0" title="Expand Full Demographics & Actions">
                        <span>Details</span>
                        <i class="fa-solid fa-chevron-down text-xs text-[#5C6470]"></i>
                    </button>
                </div>

            </div>

            <?php if ($latestVitals): ?>
            <!-- Mobile Latest Vitals Strip -->
            <div class="mt-2.5 pt-2.5 border-t border-[#E2D9CC] grid grid-cols-4 gap-1.5 text-center cp-num">
                <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-lg py-1 px-1.5">
                    <span class="text-[9px] font-bold uppercase text-[#5C6470] block">Pulse</span>
                    <span class="text-xs font-extrabold text-[#182026]"><?= htmlspecialchars($latestVitals['vital_pulse'] ?: '--') ?></span>
                </div>
                <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-lg py-1 px-1.5">
                    <span class="text-[9px] font-bold uppercase text-[#5C6470] block">BP</span>
                    <span class="text-xs font-extrabold text-[#182026]"><?= htmlspecialchars($latestVitals['vital_bp'] ?: '--') ?></span>
                </div>
                <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-lg py-1 px-1.5">
                    <span class="text-[9px] font-bold uppercase text-[#5C6470] block">SpO2</span>
                    <span class="text-xs font-extrabold text-[#0F6B58]"><?= htmlspecialchars($latestVitals['vital_spo2'] ?: '--') ?></span>
                </div>
                <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-lg py-1 px-1.5">
                    <span class="text-[9px] font-bold uppercase text-[#5C6470] block">Temp</span>
                    <span class="text-xs font-extrabold text-[#182026]"><?= htmlspecialchars($latestVitals['vital_temp'] ?: '--') ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- 2. FULL EXPANDED MOBILE VIEW -->
        <div id="top-banner-expanded-view" class="hidden p-4 sm:p-5 bg-white">
            <div class="flex flex-col gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="relative shrink-0">
                        <div class="w-14 h-14 rounded-2xl bg-[#182026] text-white flex items-center justify-center font-extrabold text-xl border-2 border-[#A8432A]">
                            <?= htmlspecialchars($initials) ?>
                        </div>
                        <span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full <?= $isAdmitted ? 'bg-[#1D4ED8]' : 'bg-[#0F6B58]' ?> border-2 border-white"></span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                            <span class="cp-mono cp-num text-xs font-extrabold bg-[#182026] text-white px-2.5 py-0.5 rounded-lg">
                                <?= htmlspecialchars($patient_id) ?>
                            </span>
                            <?php if ($isAdmitted): ?>
                            <span class="cp-pill text-[11px] bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE] cp-num">
                                <i class="fa-solid fa-bed-pulse"></i>
                                <span>Bed #<?= htmlspecialchars($admittedBedNumber) ?> (<?= htmlspecialchars($admittedBedType) ?>)</span>
                            </span>
                            <?php else: ?>
                            <span class="cp-pill text-[11px] bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]">
                                <i class="fa-solid fa-user-check text-[#0F6B58]"></i>
                                <span>Outpatient</span>
                            </span>
                            <?php endif; ?>

                            <span id="top-token-badge-pill" class="<?= $activeTokenNum ? 'inline-flex' : 'hidden' ?> items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cp-num">
                                <i class="fa-solid fa-ticket"></i>
                                <span id="top-token-badge-text">Today's Token #<?= $activeTokenNum ?: '--' ?></span>
                            </span>
                        </div>

                        <h1 class="cp-phi-mask text-xl font-extrabold text-[#182026] tracking-tight leading-tight break-words">
                            <?= htmlspecialchars($fullName) ?>
                        </h1>

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5 text-xs text-[#4B5563] font-semibold cp-num">
                            <span><?= htmlspecialchars($age ? $age . ' Yrs' : 'Age N/A') ?></span>
                            <span class="text-[#CBBFA9]">&bull;</span>
                            <span><?= htmlspecialchars($gender ?: 'Gender N/A') ?></span>
                            <span class="text-[#CBBFA9]">&bull;</span>
                            <span class="font-extrabold text-[#A8432A]"><?= htmlspecialchars($blood ?: 'Blood N/A') ?></span>
                            <?php if (!empty($rawPhone)): ?>
                            <span class="text-[#CBBFA9]">&bull;</span>
                            <a href="tel:<?= htmlspecialchars($rawPhone) ?>" class="cp-phi-mask cp-mono text-[#A8432A] hover:underline"><?= htmlspecialchars($rawPhone) ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-[#E2D9CC]">
                    <div id="top-token-button-wrapper" class="flex-1 min-w-[140px]">
                        <?php if ($activeTokenNum): ?>
                        <button type="button" onclick="openSection('section-today-visit')" class="cp-btn cp-btn-pine w-full !min-h-[44px] !text-xs cp-num">
                            <i class="fa-solid fa-ticket"></i>
                            <span>Token #<?= $activeTokenNum ?> Active</span>
                        </button>
                        <?php else: ?>
                        <button type="button" onclick="openSection('section-today-visit'); focusTokenInput();" class="cp-btn cp-btn-ink w-full !min-h-[44px] !text-xs">
                            <i class="fa-solid fa-ticket text-[#FCD34D]"></i>
                            <span>+ Assign Token</span>
                        </button>
                        <?php endif; ?>
                    </div>

                    <?php if ($isAdmitted): ?>
                    <button type="button" onclick="openSection('section-bed-rounds')" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                        <span>Hourly Round</span>
                    </button>
                    <?php else: ?>
                    <a href="beds.php?patient_id=<?= urlencode($patient_id) ?>" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
                        <i class="fa-solid fa-bed text-[#1D4ED8]"></i>
                        <span>Admit Bed</span>
                    </a>
                    <?php endif; ?>

                    <button type="button" onclick="openEditProfile()" class="cp-btn cp-btn-secondary !min-h-[44px] !w-11 !px-0" title="Edit Demographics & Phone" aria-label="Edit Demographics">
                        <i class="fa-solid fa-user-pen text-xs"></i>
                    </button>
                    <button type="button" onclick="shareStaffQRToDoctor()" class="cp-btn cp-btn-secondary !min-h-[44px] !w-11 !px-0" title="Share Patient QR Pass" aria-label="Share Patient QR Pass">
                        <i class="fa-solid fa-share-nodes text-xs"></i>
                    </button>
                    <button type="button" onclick="toggleTopBannerCollapse()" id="btn-toggle-top-collapse" class="cp-btn cp-btn-ink !min-h-[44px] !w-11 !px-0" title="Collapse Header" aria-label="Collapse Header">
                        <i id="top-banner-arrow" class="fa-solid fa-chevron-up text-xs"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= ELATION-INSPIRED 3-PANE CLINICAL COCKPIT (LG+) ================= -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- ========== LEFT PANE (LG+ STICKY): IDENTITY, MRN, BLOOD, ALLERGY & LATEST VITALS ========== -->
        <aside class="hidden lg:block lg:col-span-3 lg:sticky lg:top-20 space-y-4" aria-label="Patient Clinical Identity Summary">

            <!-- Identity & Allergy Summary Card -->
            <div class="cp-card overflow-hidden" data-cp-enter>
                <div class="bg-[#182026] text-white p-4 space-y-3 border-b border-[#2A353E]">
                    <div class="flex items-start gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center font-extrabold text-lg border border-[#F2C9BE]/30 shrink-0">
                            <?= htmlspecialchars($initials) ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="cp-mono cp-num text-[11px] font-extrabold bg-white/15 text-white px-2 py-0.5 rounded-md border border-white/15">
                                    <?= htmlspecialchars($patient_id) ?>
                                </span>
                                <span id="left-pane-token-badge" class="<?= $activeTokenNum ? 'inline-flex' : 'hidden' ?> items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-[#0F6B58] text-white cp-num">
                                    <i class="fa-solid fa-ticket text-[9px]"></i>
                                    <span id="left-pane-token-text">Token #<?= $activeTokenNum ?: '--' ?></span>
                                </span>
                            </div>
                            <h1 class="cp-phi-mask text-base font-extrabold text-white leading-snug break-words tracking-tight">
                                <?= htmlspecialchars($fullName) ?>
                            </h1>
                            <div class="text-xs text-[#CBBFA9] font-semibold mt-0.5 cp-num">
                                <?= htmlspecialchars($age ? $age . ' Yrs' : 'Age N/A') ?> &bull; <?= htmlspecialchars($gender ?: 'Gender N/A') ?>
                            </div>
                        </div>
                    </div>

                    <!-- Admission / Care Setting Pill -->
                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-white/15 text-xs">
                        <?php if ($isAdmitted): ?>
                        <span class="inline-flex items-center gap-1.5 font-extrabold text-[#BFDBFE] cp-num">
                            <i class="fa-solid fa-bed-pulse"></i>
                            <span>Inpatient: Bed #<?= htmlspecialchars($admittedBedNumber) ?> (<?= htmlspecialchars($admittedBedType) ?>)</span>
                        </span>
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 font-bold text-[#A7DFD2]">
                            <i class="fa-solid fa-user-check"></i>
                            <span>Outpatient Care</span>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="p-4 space-y-3 bg-white">
                    <!-- Blood Group & Phone Row -->
                    <div class="grid grid-cols-2 gap-2">
                        <div class="p-2.5 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE]">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#A8432A] block">Blood Group</span>
                            <span class="cp-num text-base font-extrabold text-[#182026] mt-0.5 block">
                                <i class="fa-solid fa-droplet text-[#A8432A] text-xs mr-1"></i><?= htmlspecialchars($blood ?: 'Unknown') ?>
                            </span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block">Mobile</span>
                            <?php if (!empty($rawPhone)): ?>
                            <a href="tel:<?= htmlspecialchars($rawPhone) ?>" class="cp-phi-mask cp-mono cp-num text-xs font-extrabold text-[#182026] hover:text-[#A8432A] mt-1 block truncate" title="<?= htmlspecialchars($rawPhone) ?>">
                                <?= htmlspecialchars($rawPhone) ?>
                            </a>
                            <?php else: ?>
                            <span class="text-xs font-bold text-[#5C6470] mt-1 block">Not provided</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- IEC-60601-1-8 Allergy Alert Box (Crimson ONLY when true allergy exists) -->
                    <div id="left-pane-allergy-box" class="p-3 rounded-xl <?= $hasAllergyAlert ? 'bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E]' : 'bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58]' ?>">
                        <div class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider">
                            <i class="fa-solid <?= $hasAllergyAlert ? 'fa-triangle-exclamation' : 'fa-shield-check' ?>"></i>
                            <span><?= $hasAllergyAlert ? 'Clinical Allergy Alert' : 'Allergies' ?></span>
                        </div>
                        <div id="left-pane-allergy-text" class="text-xs font-extrabold mt-1 leading-snug <?= $hasAllergyAlert ? 'text-[#7F1D1D]' : 'text-[#0F6B58]' ?>">
                            <?= htmlspecialchars($allergyDisplayText) ?>
                        </div>
                    </div>

                    <!-- Emergency Contact Summary -->
                    <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block">Emergency Contact</span>
                        <div class="font-bold text-[#182026] truncate">
                            <?= htmlspecialchars($patient['emergency_contact_name'] ?: 'Not recorded') ?>
                        </div>
                        <?php if (!empty($patient['emergency_contact_phone'])): ?>
                        <a href="tel:<?= htmlspecialchars($patient['emergency_contact_phone']) ?>" class="cp-mono cp-num text-[11px] font-bold text-[#A8432A] hover:underline block">
                            <i class="fa-solid fa-phone-volume mr-1"></i><?= htmlspecialchars($patient['emergency_contact_phone']) ?>
                        </a>
                        <?php endif; ?>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <button type="button" onclick="openEditProfile()" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs !px-2.5">
                            <i class="fa-solid fa-user-pen text-[#A8432A]"></i>
                            <span>Edit Info</span>
                        </button>
                        <button type="button" onclick="shareStaffQRToDoctor()" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs !px-2.5">
                            <i class="fa-solid fa-share-nodes text-[#0F6B58]"></i>
                            <span>Share QR</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Latest Recorded Bedside Vitals Card -->
            <div id="left-pane-vitals-card" class="cp-card p-4 space-y-3" data-cp-enter>
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-[#E2D9CC]">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-xs">
                            <i class="fa-solid fa-heart-pulse"></i>
                        </span>
                        <span class="text-xs font-extrabold text-[#182026] tracking-tight">Latest Vitals</span>
                    </div>
                    <span id="left-pane-vitals-time" class="cp-mono cp-num text-[10px] font-semibold text-[#5C6470]">
                        <?= $latestVitals ? htmlspecialchars($latestVitals['observed_label'] ?? 'Recorded') : 'No vitals yet' ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs cp-num">
                    <div class="p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#5C6470] block">Pulse</span>
                        <span id="lv-pulse" class="text-sm font-extrabold text-[#182026]"><?= $latestVitals && !empty($latestVitals['vital_pulse']) ? htmlspecialchars($latestVitals['vital_pulse']) . ' bpm' : '--' ?></span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#5C6470] block">BP (mmHg)</span>
                        <span id="lv-bp" class="text-sm font-extrabold text-[#182026]"><?= $latestVitals && !empty($latestVitals['vital_bp']) ? htmlspecialchars($latestVitals['vital_bp']) : '--' ?></span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2]">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#0F6B58] block">SpO2</span>
                        <span id="lv-spo2" class="text-sm font-extrabold text-[#0F6B58]"><?= $latestVitals && !empty($latestVitals['vital_spo2']) ? htmlspecialchars($latestVitals['vital_spo2']) : '--' ?></span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="text-[9px] font-bold uppercase tracking-wider text-[#5C6470] block">Temp / Resp</span>
                        <span id="lv-temp" class="text-xs font-extrabold text-[#182026]"><?= $latestVitals && !empty($latestVitals['vital_temp']) ? htmlspecialchars($latestVitals['vital_temp']) : '--' ?></span>
                        <span id="lv-resp" class="text-[10px] font-bold text-[#5C6470] block"><?= $latestVitals && !empty($latestVitals['vital_resp']) ? htmlspecialchars($latestVitals['vital_resp']) : '' ?></span>
                    </div>
                </div>

                <button type="button" onclick="openSection('section-bed-rounds')" class="cp-btn cp-btn-secondary w-full !min-h-[38px] !text-xs">
                    <i class="fa-solid fa-bed-pulse text-[#1D4ED8]"></i>
                    <span><?= $isAdmitted ? 'Record Hourly Round' : 'View Vitals Log' ?></span>
                </button>
            </div>

        </aside>

        <!-- ========== CENTER PANE: TRIAGE TABS + CHRONOLOGICAL TIMELINE + MODULE WORKSPACE ========== -->
        <section class="lg:col-span-6 space-y-4 min-w-0" aria-label="Patient Clinical Timeline & Modules">

            <!-- Unified Responsive Triage Tabs Bar (Wraps cleanly on desktop so all 6 modules stay visible) -->
            <div id="section-subnav-bar" class="cp-card p-1.5 sm:p-2 flex items-center md:flex-wrap gap-1 overflow-x-auto md:overflow-visible no-scrollbar" role="tablist" aria-label="Clinical Dossier Modules">
                <button type="button" onclick="returnToHub()" id="nav-pill-timeline" role="tab" class="cp-btn !min-h-[44px] sm:!min-h-[36px] !px-2.5 !text-xs whitespace-nowrap bg-[#182026] text-white shrink-0">
                    <i class="fa-solid fa-timeline text-[#F2C9BE]"></i>
                    <span>Timeline</span>
                </button>
                <button type="button" onclick="openSection('section-today-visit')" id="nav-pill-today-visit" role="tab" class="cp-btn !min-h-[44px] sm:!min-h-[36px] !px-2.5 !text-xs whitespace-nowrap text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2] shrink-0">
                    <i class="fa-solid fa-ticket text-[#B45309]"></i>
                    <span>Token &amp; Visit</span>
                </button>
                <button type="button" onclick="openSection('section-bed-rounds')" id="nav-pill-bed-rounds" role="tab" class="cp-btn !min-h-[44px] sm:!min-h-[36px] !px-2.5 !text-xs whitespace-nowrap text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2] shrink-0">
                    <i class="fa-solid fa-bed-pulse text-[#1D4ED8]"></i>
                    <span>Bed &amp; Rounds</span>
                </button>
                <button type="button" onclick="openSection('section-medical-file')" id="nav-pill-medical-file" role="tab" class="cp-btn !min-h-[44px] sm:!min-h-[36px] !px-2.5 !text-xs whitespace-nowrap text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2] shrink-0 <?= !$canViewFiles ? 'opacity-45 pointer-events-none' : '' ?>">
                    <i class="fa-solid <?= $canViewFiles ? 'fa-book-medical text-[#A8432A]' : 'fa-lock text-[#B45309]' ?>"></i>
                    <span>Case File <?= !$canViewFiles ? '(Locked)' : '' ?></span>
                </button>
                <button type="button" onclick="openSection('section-upload-files')" id="nav-pill-upload-files" role="tab" class="cp-btn !min-h-[44px] sm:!min-h-[36px] !px-2.5 !text-xs whitespace-nowrap text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2] shrink-0">
                    <i class="fa-solid fa-cloud-arrow-up text-[#0F6B58]"></i>
                    <span>Upload Scans</span>
                </button>
                <button type="button" onclick="openSection('section-full-info')" id="nav-pill-full-info" role="tab" class="cp-btn !min-h-[44px] sm:!min-h-[36px] !px-2.5 !text-xs whitespace-nowrap text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2] shrink-0">
                    <i class="fa-solid fa-id-card text-[#4B5563]"></i>
                    <span>Full Info</span>
                </button>
            </div>

            <!-- ================= DEFAULT CENTER VIEW: CHRONOLOGICAL TIMELINE + MODULE LAUNCHER ================= -->
            <div id="first-interface-hub" class="space-y-4">

                <!-- 1. Chronological Clinical Timeline Card -->
                <div id="center-chronological-timeline-card" class="cp-card p-4 sm:p-5 space-y-4" data-cp-enter>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#E2D9CC]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-sm shrink-0">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Chronological Clinical Timeline</h2>
                                    <span id="center-timeline-count" class="cp-pill text-[11px] bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] cp-num">0 events</span>
                                </div>
                                <p class="text-xs text-[#5C6470] font-medium">Unified feed of doctor visits, prescriptions, hourly bed rounds &amp; diagnostic uploads.</p>
                            </div>
                        </div>

                        <button type="button" onclick="loadPatientMasterData(true)" class="cp-btn cp-btn-secondary !min-h-[38px] !px-3 !text-xs self-start sm:self-auto" title="Refresh Patient Dossier">
                            <i class="fa-solid fa-arrows-rotate text-[#0F6B58]"></i>
                            <span>Sync</span>
                        </button>
                    </div>

                    <!-- Timeline Category Filter Chips -->
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                        <button type="button" onclick="filterChronologicalTimeline('all')" id="tl-filter-all" class="tl-filter-btn cp-btn !min-h-[40px] md:!min-h-[34px] !py-1 !px-3 !text-xs bg-[#182026] text-white shrink-0">All Activity</button>
                        <button type="button" onclick="filterChronologicalTimeline('visit')" id="tl-filter-visit" class="tl-filter-btn cp-btn !min-h-[40px] md:!min-h-[34px] !py-1 !px-3 !text-xs bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] shrink-0">
                            <i class="fa-solid fa-stethoscope text-[#A8432A]"></i> Visits &amp; Rx
                        </button>
                        <button type="button" onclick="filterChronologicalTimeline('vitals')" id="tl-filter-vitals" class="tl-filter-btn cp-btn !min-h-[40px] md:!min-h-[34px] !py-1 !px-3 !text-xs bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] shrink-0">
                            <i class="fa-solid fa-heart-pulse text-[#1D4ED8]"></i> Bed Vitals
                        </button>
                        <button type="button" onclick="filterChronologicalTimeline('file')" id="tl-filter-file" class="tl-filter-btn cp-btn !min-h-[40px] md:!min-h-[34px] !py-1 !px-3 !text-xs bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] shrink-0">
                            <i class="fa-solid fa-file-medical text-[#0F6B58]"></i> Scans &amp; Labs
                        </button>
                    </div>

                    <!-- Inline Skeleton Placeholder on Initial Mount (Populated by renderChronologicalTimeline) -->
                    <div id="center-timeline-list" class="space-y-3">
                        <div class="cp-skel-row">
                            <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
                            <div class="flex-1 space-y-2">
                                <div class="cp-skel h-3.5 w-2/5"></div>
                                <div class="cp-skel h-2.5 w-3/4"></div>
                            </div>
                            <div class="cp-skel h-7 w-20 rounded-lg shrink-0"></div>
                        </div>
                        <div class="cp-skel-row">
                            <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
                            <div class="flex-1 space-y-2">
                                <div class="cp-skel h-3.5 w-1/2"></div>
                                <div class="cp-skel h-2.5 w-2/3"></div>
                            </div>
                            <div class="cp-skel h-7 w-20 rounded-lg shrink-0"></div>
                        </div>
                    </div>

                    <div id="center-timeline-loadmore" class="text-center hidden pt-1"></div>
                </div>

                <!-- 2. Compact Clinical Module Hub Tiles -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between px-1">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Clinical Modules</h3>
                        <span class="text-[11px] font-semibold text-[#5C6470]">Tap to open workspace</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Tile 1: Today's Visit & Token -->
                        <button type="button" onclick="openSection('section-today-visit')" class="cp-card cp-card-interactive p-4 text-left flex items-start gap-3.5 cursor-pointer group min-h-[44px]">
                            <div class="w-11 h-11 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-ticket"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">OPD Desk</div>
                                <h4 class="text-sm font-extrabold text-[#182026] mt-0.5">Token &amp; Visit</h4>
                                <p id="hub-tile-token-desc" class="text-xs text-[#4B5563] mt-0.5 leading-snug">
                                    <?= $activeTokenNum ? "Active Token #$activeTokenNum in Live Queue" : "Assign walk-in token or check in booking" ?>
                                </p>
                                <span id="hub-tile-token-action" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#A8432A] mt-2">
                                    <?= $activeTokenNum ? "View Queue" : "Assign Token" ?> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </span>
                            </div>
                        </button>

                        <!-- Tile 2: Inpatient Bed & Hourly Rounds -->
                        <button type="button" onclick="openSection('section-bed-rounds')" class="cp-card cp-card-interactive p-4 text-left flex items-start gap-3.5 cursor-pointer group min-h-[44px]">
                            <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#1D4ED8] flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-bed-pulse"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Inpatient Care</div>
                                <h4 class="text-sm font-extrabold text-[#182026] mt-0.5">Bed &amp; 1-Hr Rounds</h4>
                                <p class="text-xs text-[#4B5563] mt-0.5 leading-snug">
                                    <?= $isAdmitted ? "Bed #$admittedBedNumber ($admittedBedType). Hourly vitals & monitor log." : "Outpatient status. View past bed logs or admit." ?>
                                </p>
                                <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#1D4ED8] mt-2">
                                    <?= $isAdmitted ? "Take Hourly Round" : "Bed & Rounds" ?> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </span>
                            </div>
                        </button>

                        <!-- Tile 3: Medical Case File (Book UI) -->
                        <?php if ($canViewFiles): ?>
                        <button type="button" onclick="openSection('section-medical-file')" class="cp-card cp-card-interactive p-4 text-left flex items-start gap-3.5 cursor-pointer group min-h-[44px]">
                            <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-book-medical"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Case Folder</div>
                                <h4 class="text-sm font-extrabold text-[#182026] mt-0.5">Medical Case File</h4>
                                <p class="text-xs text-[#4B5563] mt-0.5 leading-snug">
                                    Prescriptions (Rx), doctor case sheets, lab reports &amp; PDF export.
                                </p>
                                <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#A8432A] mt-2">
                                    Open Case File <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </span>
                            </div>
                        </button>
                        <?php else: ?>
                        <button type="button" onclick="openSection('section-upload-files'); if(typeof showToast==='function') showToast('Upload-Only Account', 'Viewing existing medical case files is restricted for your role. Please upload reports here.', 'warning');" class="cp-card p-4 text-left flex items-start gap-3.5 cursor-pointer border-[#FCD34D] bg-[#FEF3C7]/35 min-h-[44px]">
                            <div class="w-11 h-11 rounded-xl bg-[#FEF3C7] text-[#B45309] flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#B45309]">Restricted Archive</div>
                                <h4 class="text-sm font-extrabold text-[#182026] mt-0.5">Medical Case File</h4>
                                <p class="text-xs text-[#4B5563] mt-0.5 leading-snug">Upload-Only account. Use Upload Scans to attach new reports.</p>
                            </div>
                        </button>
                        <?php endif; ?>

                        <!-- Tile 4: Upload Records & Scans -->
                        <button type="button" onclick="openSection('section-upload-files')" class="cp-card cp-card-interactive p-4 text-left flex items-start gap-3.5 cursor-pointer group min-h-[44px]">
                            <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Documents</div>
                                <h4 class="text-sm font-extrabold text-[#182026] mt-0.5">Upload Scans</h4>
                                <p class="text-xs text-[#4B5563] mt-0.5 leading-snug">
                                    Snap camera photos or upload prescriptions, labs, X-rays &amp; ECGs.
                                </p>
                                <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#0F6B58] mt-2">
                                    Upload Document <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </span>
                            </div>
                        </button>

                        <!-- Tile 5: Full Patient Information (Full width on 2-col grid) -->
                        <button type="button" onclick="openSection('section-full-info')" class="cp-card cp-card-interactive p-4 text-left flex items-start gap-3.5 cursor-pointer group sm:col-span-2 min-h-[44px]">
                            <div class="w-11 h-11 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-id-card"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Master Record</div>
                                <h4 class="text-sm font-extrabold text-[#182026] mt-0.5">Full Patient Info &amp; Lifetime Visit Log</h4>
                                <p class="text-xs text-[#4B5563] mt-0.5 leading-snug">
                                    Demographics, family emergency contact, lifetime QR pass, and full consultation table.
                                </p>
                            </div>
                            <span class="text-xs font-extrabold text-[#A8432A] self-center shrink-0">
                                Open <i class="fa-solid fa-arrow-right text-[10px] ml-0.5"></i>
                            </span>
                        </button>
                    </div>
                </div>

            </div>

            <!-- ================= DEDICATED SECTION PANELS CONTAINER ================= -->
            <div id="section-panels-container" class="space-y-4">

                <!-- ================= SECTION 1: TODAY'S VISIT & WALK-IN TOKEN DESK ================= -->
                <div id="section-today-visit" class="section-panel hidden space-y-4">
                    <div class="cp-card p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E2D9CC]">
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-sm">
                                        <i class="fa-solid fa-ticket"></i>
                                    </span>
                                    <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Today's Consultation &amp; Queue Token</h2>
                                </div>
                                <p class="text-xs text-[#5C6470] mt-1">Manage today's doctor appointment, issue walk-in queue tokens, and track live pipeline progress.</p>
                            </div>

                            <div class="flex items-center gap-2">
                                <a href="queue.php" class="cp-btn cp-btn-secondary !min-h-[40px] !text-xs">
                                    <i class="fa-solid fa-bars-staggered text-[#0F6B58]"></i>
                                    <span>Open Live Queue</span>
                                </a>
                            </div>
                        </div>

                        <!-- Dynamic Today's Booking State Container -->
                        <div id="today-visit-container" class="pt-4">
                            <div class="space-y-2.5">
                                <div class="cp-skel-row">
                                    <div class="cp-skel w-12 h-12 rounded-xl shrink-0"></div>
                                    <div class="flex-1 space-y-2">
                                        <div class="cp-skel h-4 w-1/3"></div>
                                        <div class="cp-skel h-3 w-2/3"></div>
                                    </div>
                                    <div class="cp-skel h-9 w-28 rounded-xl shrink-0"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Upcoming Online Bookings Container -->
                        <div id="upcoming-online-bookings-sec" class="hidden pt-4 border-t border-[#E2D9CC]"></div>
                    </div>
                </div>

                <!-- ================= SECTION 2: INPATIENT BED & HOURLY ROUNDS (EVERY 1 HOUR) ================= -->
                <div id="section-bed-rounds" class="section-panel hidden space-y-4">
                    <div class="cp-card p-4 sm:p-6 space-y-5">
                        
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E2D9CC]">
                            <div class="flex items-start gap-3.5">
                                <div class="w-11 h-11 rounded-2xl <?= $isAdmitted ? 'bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]' : 'bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC]' ?> flex items-center justify-center text-lg shrink-0">
                                    <i class="fa-solid fa-bed-pulse"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight cp-num">
                                            <?= $isAdmitted ? "Inpatient Bed: #$admittedBedNumber" : "Outpatient (Not Admitted)" ?>
                                        </h2>
                                        <?php if ($isAdmitted): ?>
                                        <span class="cp-pill text-[10px] uppercase bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Admitted</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-[#4B5563] mt-1">
                                        <?= $isAdmitted ? "Patient admitted in $admittedBedWing ($admittedBedType Bed). Record vitals taken every 1 hour below." : "Patient is currently receiving OPD care. You can assign a ward or ICU bed." ?>
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a href="beds.php?patient_id=<?= urlencode($patient_id) ?><?= $isAdmitted ? '&bed=' . urlencode($admittedBedNumber) : '' ?>" class="cp-btn cp-btn-ink !min-h-[44px] sm:!min-h-[40px] !text-xs">
                                    <i class="fa-solid fa-bed"></i>
                                    <span>Open in Bed Ward</span>
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-[#CBBFA9]"></i>
                                </a>
                            </div>
                        </div>

                        <?php if ($isAdmitted): ?>
                        <div class="bg-[#FAF7F2] p-4 sm:p-5 rounded-2xl border border-[#E2D9CC] space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="cp-pill text-[10px] uppercase tracking-wider text-[#1D4ED8] bg-[#EFF6FF] border border-[#BFDBFE]">1-Hour Routine</span>
                                    <h3 class="text-sm sm:text-base font-extrabold text-[#182026] mt-1.5 flex items-center gap-2">
                                        <i class="fa-solid fa-heart-pulse text-[#C81E1E]"></i>
                                        <span>Record Hourly Vitals &amp; Clinical Progress</span>
                                    </h3>
                                    <p class="text-xs text-[#5C6470]">Record hourly observations or snap a photo of the bedside monitor screen.</p>
                                </div>
                                <span id="hourly-timer-pill" class="text-xs font-bold text-[#182026] bg-white px-3 py-1.5 rounded-xl border border-[#E2D9CC] flex items-center gap-2 self-start sm:self-auto">
                                    <span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span>
                                    <span class="text-[10px] text-[#5C6470] font-bold uppercase tracking-wider">Time:</span>
                                    <strong id="live-realtime-round-clock" class="cp-mono cp-num font-extrabold text-[#182026] text-xs"><?= date('h:i:s A') ?></strong>
                                </span>
                            </div>

                            <!-- Rapid Vitals Form -->
                            <form id="hourly-vitals-form" onsubmit="handleHourlyObservationSubmit(event)" class="space-y-3.5">
                                <input type="hidden" name="bed_number" value="<?= htmlspecialchars($admittedBedNumber) ?>">
                                <input type="hidden" name="patient_id" value="<?= htmlspecialchars($patient_id) ?>">

                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Round Hour *</label>
                                        <input type="text" name="observation_hour" id="obs-hour-input" value="Hour <?= date('h A') ?>" required class="cp-input !min-h-[44px] !py-2 !text-xs font-bold cp-num">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Pulse (bpm)</label>
                                        <input type="text" name="vital_pulse" placeholder="e.g. 76" class="cp-input !min-h-[44px] !py-2 !text-xs font-bold cp-num">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">BP (mmHg)</label>
                                        <input type="text" name="vital_bp" placeholder="e.g. 120/80" class="cp-input !min-h-[44px] !py-2 !text-xs font-bold cp-num">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">SpO2 (%)</label>
                                        <input type="text" name="vital_spo2" placeholder="e.g. 98%" class="cp-input !min-h-[44px] !py-2 !text-xs font-bold cp-num">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Temp (°F / °C)</label>
                                        <div class="flex items-center gap-1">
                                            <input type="text" id="vital_temp_f" placeholder="98.6" oninput="syncHourlyTemp('f')" class="cp-input !min-h-[44px] !px-2 !py-2 !text-xs font-bold cp-num" title="Fahrenheit">
                                            <span class="text-[10px] font-extrabold text-[#5C6470]">°F</span>
                                            <input type="text" id="vital_temp_c" placeholder="37.0" oninput="syncHourlyTemp('c')" class="cp-input !min-h-[44px] !px-2 !py-2 !text-xs font-bold cp-num" title="Celsius">
                                            <span class="text-[10px] font-extrabold text-[#5C6470]">°C</span>
                                            <input type="hidden" name="vital_temp" id="vital_temp_hidden" value="">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Resp Rate</label>
                                        <input type="text" name="vital_resp" placeholder="e.g. 18 /min" class="cp-input !min-h-[44px] !py-2 !text-xs font-bold cp-num">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                                    <div class="md:col-span-7">
                                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Nurse Observation Notes</label>
                                        <input type="text" name="notes" placeholder="e.g. Patient conscious, IV line intact, stable on 2L O2." class="cp-input !min-h-[44px] !py-2 !text-xs font-medium">
                                    </div>

                                    <div class="md:col-span-5 flex items-center gap-2">
                                        <label class="flex-1 min-h-[44px] px-3 py-2 bg-white hover:bg-[#F2ECE1] border border-[#CBBFA9] rounded-xl text-xs font-bold text-[#182026] flex items-center justify-center gap-2 transition cursor-pointer truncate">
                                            <i class="fa-solid fa-camera text-[#A8432A]"></i>
                                            <span id="obs-photo-label" class="truncate font-bold">Monitor Photo</span>
                                            <input type="file" name="observation_image" id="obs-photo-file" accept="image/*" capture="environment" onchange="previewBedObsPhoto(this)" class="hidden">
                                        </label>

                                        <button type="submit" id="btn-submit-hourly-vital" class="cp-btn cp-btn-primary !min-h-[44px] !px-4 !text-xs shrink-0">
                                            <i class="fa-solid fa-check"></i>
                                            <span>Save Round</span>
                                        </button>
                                    </div>
                                </div>

                                <div id="bed-obs-photo-preview" class="hidden p-3 bg-white rounded-2xl border border-[#BFDBFE] space-y-2 mt-2">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-extrabold text-[#182026] flex items-center gap-1.5">
                                            <i class="fa-solid fa-camera text-[#1D4ED8]"></i>
                                            <span>Captured Bedside Monitor Screen:</span>
                                        </span>
                                        <button type="button" onclick="clearBedObsPhoto()" class="text-[#C81E1E] hover:underline font-extrabold text-xs flex items-center gap-1 cursor-pointer">
                                            <i class="fa-solid fa-xmark"></i> Remove Photo
                                        </button>
                                    </div>
                                    <div class="bg-[#FAF7F2] rounded-xl p-2 flex items-center justify-center max-h-60 overflow-hidden border border-[#E2D9CC]">
                                        <img id="bed-obs-photo-img" src="" class="max-h-56 w-auto object-contain rounded-lg" alt="Full Monitor Preview">
                                    </div>
                                </div>
                            </form>
                        </div>
                        <?php endif; ?>

                        <!-- Past Hourly Rounds & Vitals Log Timeline -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-extrabold text-[#182026] flex items-center gap-2">
                                    <i class="fa-solid fa-clock-rotate-left text-[#5C6470]"></i>
                                    <span>Hourly Bed Check-ins &amp; Vitals History</span>
                                </h4>
                                <span id="obs-count-badge" class="cp-num text-xs font-bold text-[#5C6470]">0 logs recorded</span>
                            </div>

                            <div id="hourly-observations-timeline" class="space-y-3">
                                <div class="cp-skel-row">
                                    <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
                                    <div class="flex-1 space-y-2">
                                        <div class="cp-skel h-3.5 w-1/3"></div>
                                        <div class="cp-skel h-2.5 w-2/3"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ================= SECTION 3: MEDICAL CASE FILE / DOSSIER BOOK (2-FOLDER SYSTEM) ================= -->
                <div id="section-medical-file" class="section-panel hidden space-y-4">
                    <div class="medical-book-container">
                        
                        <!-- Medical Folder Outer Header -->
                        <div class="bg-[#182026] rounded-t-2xl pt-4 pb-3.5 px-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white border border-[#2A353E]">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#A8432A] flex items-center justify-center text-base font-extrabold text-white shrink-0">
                                    <i class="fa-solid fa-folder-closed"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-[9px] font-extrabold uppercase tracking-widest text-[#FCEEE9] bg-[#A8432A] px-2 py-0.5 rounded-full">Official Patient Record</span>
                                        <span class="cp-mono cp-num text-[11px] text-[#CBBFA9]">Dossier #<?= htmlspecialchars($patient_id) ?></span>
                                    </div>
                                    <h3 class="cp-phi-mask text-sm sm:text-base font-extrabold tracking-tight text-white mt-0.5"><?= htmlspecialchars($fullName) ?> &bull; Medical Records File</h3>
                                </div>
                            </div>

                            <!-- Clean PDF & Print Actions -->
                            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                                <button type="button" onclick="openPdfDownloadModal()" id="btn-export-dossier-pdf" class="cp-btn cp-btn-primary !min-h-[38px] !px-3 !text-xs" title="Download Clean PDF (1 Appointment per Page)">
                                    <i class="fa-solid fa-file-pdf"></i>
                                    <span>Download PDF</span>
                                </button>
                                <button type="button" onclick="window.print()" class="cp-btn !min-h-[38px] !px-3 !text-xs bg-white/10 hover:bg-white/20 text-white border border-white/15">
                                    <i class="fa-solid fa-print"></i>
                                    <span class="hidden sm:inline">Print</span>
                                </button>
                                <button type="button" onclick="openSection('section-upload-files')" class="cp-btn cp-btn-pine !min-h-[38px] !px-3 !text-xs">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <span>Upload Scan</span>
                                </button>
                            </div>
                        </div>

                        <!-- Interior Body -->
                        <div class="bg-white rounded-b-2xl border border-[#E2D9CC] border-t-0 p-3.5 sm:p-6 min-h-[460px] relative space-y-4">
                            <div class="rx-watermark">Rx</div>

                            <!-- 2-FOLDER MASTER SELECTOR -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button type="button" id="btn-folder-tab-normal" onclick="switchMedicalFileFolder('normal')" class="p-3.5 rounded-2xl border-2 transition-all text-left flex items-center justify-between group cursor-pointer bg-[#FCEEE9] border-[#A8432A] relative overflow-hidden">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div id="icon-folder-normal" class="w-10 h-10 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-base shrink-0 transition">
                                            <i class="fa-solid fa-images"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <h3 class="text-xs sm:text-sm font-extrabold text-[#182026] truncate">File 1: Normal Files</h3>
                                                <span id="badge-folder-normal-count" class="cp-num px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#A8432A] text-white shrink-0">0</span>
                                            </div>
                                            <p class="text-[11px] text-[#4B5563] font-medium truncate mt-0.5">Scans, lab reports, X-rays &amp; prescriptions</p>
                                        </div>
                                    </div>
                                    <div id="check-folder-normal" class="w-6 h-6 rounded-full bg-[#A8432A] text-white flex items-center justify-center text-xs shrink-0 ml-2">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                </button>

                                <button type="button" id="btn-folder-tab-appointments" onclick="switchMedicalFileFolder('appointments')" class="p-3.5 rounded-2xl border-2 transition-all text-left flex items-center justify-between group cursor-pointer bg-[#FAF7F2] border-[#E2D9CC] hover:border-[#CBBFA9] relative overflow-hidden">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div id="icon-folder-appointments" class="w-10 h-10 rounded-xl bg-[#E2D9CC] text-[#182026] flex items-center justify-center text-base shrink-0 transition">
                                            <i class="fa-solid fa-book-medical"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <h3 class="text-xs sm:text-sm font-extrabold text-[#182026] truncate">File 2: Visit Case Sheets</h3>
                                                <span id="badge-folder-appointments-count" class="cp-num px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E2D9CC] text-[#182026] shrink-0">0</span>
                                            </div>
                                            <p class="text-[11px] text-[#4B5563] font-medium truncate mt-0.5">Visits, Rx, attached files &amp; hourly bed logs</p>
                                        </div>
                                    </div>
                                    <div id="check-folder-appointments" class="hidden w-6 h-6 rounded-full bg-[#A8432A] text-white flex items-center justify-center text-xs shrink-0 ml-2">
                                        <i class="fa-solid fa-check"></i>
                                    </div>
                                </button>
                            </div>

                            <!-- CONTAINER 1: ALL NORMAL FILES & SCANS -->
                            <div id="medical-folder-normal-container" class="space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC]">
                                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5">
                                        <button type="button" onclick="filterNormalFilesFolder('all')" id="btn-normal-filter-all" class="normal-filter-pill active-pill px-3 py-1.5 rounded-xl text-xs font-extrabold transition cursor-pointer whitespace-nowrap bg-[#A8432A] text-white">
                                            <span>All Files</span>
                                        </button>
                                        <button type="button" onclick="filterNormalFilesFolder('Prescription')" id="btn-normal-filter-Prescription" class="normal-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold text-[#4B5563] hover:text-[#182026] hover:bg-white transition cursor-pointer whitespace-nowrap">
                                            <i class="fa-solid fa-prescription text-[#C81E1E] mr-1"></i>
                                            <span>Prescriptions</span>
                                        </button>
                                        <button type="button" onclick="filterNormalFilesFolder('Lab Report')" id="btn-normal-filter-Lab Report" class="normal-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold text-[#4B5563] hover:text-[#182026] hover:bg-white transition cursor-pointer whitespace-nowrap">
                                            <i class="fa-solid fa-flask text-[#0F6B58] mr-1"></i>
                                            <span>Lab Reports</span>
                                        </button>
                                        <button type="button" onclick="filterNormalFilesFolder('Scan / Radiology')" id="btn-normal-filter-Scan / Radiology" class="normal-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold text-[#4B5563] hover:text-[#182026] hover:bg-white transition cursor-pointer whitespace-nowrap">
                                            <i class="fa-solid fa-x-ray text-[#1D4ED8] mr-1"></i>
                                            <span>Scans &amp; X-Rays</span>
                                        </button>
                                        <button type="button" onclick="filterNormalFilesFolder('General Document')" id="btn-normal-filter-General Document" class="normal-filter-pill px-3 py-1.5 rounded-xl text-xs font-bold text-[#4B5563] hover:text-[#182026] hover:bg-white transition cursor-pointer whitespace-nowrap">
                                            <i class="fa-solid fa-file-lines text-[#5C6470] mr-1"></i>
                                            <span>Other</span>
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-1 bg-white p-1 rounded-xl border border-[#E2D9CC] shrink-0 self-start sm:self-auto">
                                        <button type="button" onclick="setViewModeNormalFiles('grid')" id="btn-view-mode-grid" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer flex items-center gap-1.5 bg-[#182026] text-white">
                                            <i class="fa-solid fa-table-cells-large"></i>
                                            <span>Grid View</span>
                                        </button>
                                        <button type="button" onclick="setViewModeNormalFiles('full')" id="btn-view-mode-full" class="px-3 py-1.5 rounded-lg text-xs font-bold text-[#4B5563] hover:text-[#182026] transition cursor-pointer flex items-center gap-1.5">
                                            <i class="fa-solid fa-file-invoice"></i>
                                            <span>Full View</span>
                                        </button>
                                    </div>
                                </div>

                                <div id="normal-files-grid-view" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
                                <div id="normal-files-full-view" class="hidden space-y-5"></div>
                            </div>

                            <!-- CONTAINER 2: APPOINTMENT-WISE FILE -->
                            <div id="medical-folder-appointments-container" class="hidden space-y-5">
                                <div id="medical-book-sheets-list" class="space-y-5">
                                    <div class="cp-skel-row">
                                        <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
                                        <div class="flex-1 space-y-2">
                                            <div class="cp-skel h-4 w-1/2"></div>
                                            <div class="cp-skel h-3 w-3/4"></div>
                                        </div>
                                    </div>
                                </div>
                                <div id="btn-load-more-dossier-wrapper" class="pt-2 text-center"></div>
                            </div>

                            <!-- Backwards compatibility containers -->
                            <div id="medical-book-bed-logs-list" class="hidden"></div>
                            <span id="dossier-records-count" class="hidden"></span>
                            <span id="book-bed-logs-count" class="hidden"></span>
                        </div>
                    </div>
                </div>

                <!-- ================= SECTION 4: UPLOAD MEDICAL RECORDS & SCANS ================= -->
                <div id="section-upload-files" class="section-panel hidden space-y-4">
                    <div class="cp-card p-4 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC] flex-wrap gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-sm">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </span>
                                <div>
                                    <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight leading-tight">Patient Scans &amp; Files</h2>
                                    <p class="text-xs text-[#5C6470] font-medium">Direct upload: Snap with camera or select from device</p>
                                </div>
                            </div>
                            <span class="cp-pill text-[11px] text-[#4B5563] bg-[#FAF7F2] border border-[#E2D9CC]">
                                <i class="fa-solid fa-folder-closed text-[#A8432A]"></i>
                                <span>Normal Files Archive</span>
                            </span>
                        </div>

                        <form id="quick-file-upload-form" onsubmit="handleQuickFileUpload(event)" class="bg-[#FAF7F2] rounded-2xl p-3.5 sm:p-4 border border-[#E2D9CC] space-y-3">
                            <input type="hidden" name="patient_id" value="<?= htmlspecialchars($patient_id) ?>">
                            <input type="file" id="quick-camera-input" accept="image/*" capture="environment" class="hidden" onchange="handleStagedFileSelection(this)">
                            <input type="file" id="quick-file-input" name="files[]" multiple accept="image/*,application/pdf" class="hidden" onchange="handleStagedFileSelection(this)">

                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                <button type="button" onclick="triggerPhoneCamera()" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs shrink-0">
                                    <i class="fa-solid fa-camera"></i>
                                    <span>Camera Capture</span>
                                </button>

                                <button type="button" onclick="document.getElementById('quick-file-input').click()" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs shrink-0">
                                    <i class="fa-solid fa-folder-open text-[#0F6B58]"></i>
                                    <span>Choose Files</span>
                                </button>

                                <div class="flex-1">
                                    <input type="text" id="quick-file-title" name="title" placeholder="Document Title (Optional - auto-named with date)" class="cp-input !min-h-[44px] !text-xs font-bold">
                                </div>

                                <button type="submit" id="btn-quick-upload-submit" class="cp-btn cp-btn-pine !min-h-[44px] !px-5 !text-xs shrink-0">
                                    <i class="fa-solid fa-arrow-up-from-bracket"></i>
                                    <span id="btn-quick-upload-label">Upload Now</span>
                                </button>
                            </div>

                            <div id="quick-files-preview-container" class="hidden pt-3 border-t border-[#E2D9CC] space-y-2">
                                <div class="flex items-center justify-between text-xs font-bold text-[#4B5563]">
                                    <span>Ready to upload (<span id="staged-files-count" class="cp-num">0</span>):</span>
                                    <button type="button" onclick="clearStagedFiles()" class="text-[#C81E1E] hover:underline cursor-pointer text-xs font-extrabold">Clear All</button>
                                </div>
                                <div id="quick-files-preview-list" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5"></div>
                            </div>
                        </form>

                        <div class="space-y-3 pt-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2 border-b border-[#E2D9CC]">
                                <div>
                                    <h4 class="text-sm font-extrabold text-[#182026] flex items-center gap-2">
                                        <i class="fa-solid fa-images text-[#A8432A]"></i>
                                        <span>Normal Files &amp; Scan Reports (<span id="normal-files-count" class="cp-num">0</span>)</span>
                                    </h4>
                                    <p class="text-[11px] text-[#5C6470] font-medium">Diagnostic scans, prescriptions &amp; lab reports</p>
                                </div>

                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <button type="button" onclick="filterPatientFiles('all')" id="pat-file-filter-all" class="px-2.5 py-1.5 rounded-lg bg-[#182026] text-white text-[11px] font-bold cp-num">All (<span id="filter-cnt-all">0</span>)</button>
                                    <button type="button" onclick="filterPatientFiles('Scan Report')" id="pat-file-filter-scans" class="px-2.5 py-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] hover:bg-[#F2ECE1] text-[#4B5563] text-[11px] font-bold">Scans</button>
                                    <button type="button" onclick="filterPatientFiles('Prescription')" id="pat-file-filter-rx" class="px-2.5 py-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] hover:bg-[#F2ECE1] text-[#4B5563] text-[11px] font-bold">Prescriptions</button>
                                    <button type="button" onclick="filterPatientFiles('Lab Report')" id="pat-file-filter-lab" class="px-2.5 py-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] hover:bg-[#F2ECE1] text-[#4B5563] text-[11px] font-bold">Lab Reports</button>
                                </div>
                            </div>

                            <div id="patient-files-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <div class="col-span-full cp-skel-row">
                                    <div class="cp-skel w-12 h-12 rounded-xl shrink-0"></div>
                                    <div class="flex-1 space-y-2">
                                        <div class="cp-skel h-3.5 w-1/2"></div>
                                        <div class="cp-skel h-2.5 w-2/3"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ================= SECTION 5: ONE FULL INFO PAGE (MASTER PROFILE DOSSIER) ================= -->
                <div id="section-full-info" class="section-panel hidden space-y-4">
                    <div class="cp-card p-4 sm:p-6 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E2D9CC]">
                            <div>
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-sm">
                                        <i class="fa-solid fa-id-card"></i>
                                    </span>
                                    <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Full Patient Information &amp; Health Dossier</h2>
                                </div>
                                <p class="text-xs text-[#5C6470] mt-1">Master hospital registry details, family emergency contacts, lifetime QR health pass, and consultation history.</p>
                            </div>

                            <button type="button" onclick="openEditProfile()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !text-xs self-start sm:self-auto">
                                <i class="fa-solid fa-user-pen text-[#A8432A]"></i>
                                <span>Edit Demographics</span>
                            </button>
                        </div>

                        <!-- Master Demographic Details Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Identity & Family -->
                            <div class="bg-[#FAF7F2] rounded-2xl p-4 border border-[#E2D9CC] space-y-3">
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] flex items-center gap-1.5">
                                    <i class="fa-solid fa-user text-[#A8432A]"></i> Identity &amp; Family
                                </h4>
                                <div class="space-y-2 text-xs">
                                    <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-1.5">
                                        <span class="text-[#5C6470] font-semibold">Patient Name:</span>
                                        <span class="cp-phi-mask font-extrabold text-[#182026] text-right"><?= htmlspecialchars($fullName) ?></span>
                                    </div>
                                    <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-1.5">
                                        <span class="text-[#5C6470] font-semibold">Father's Name:</span>
                                        <span class="font-bold text-[#182026] text-right"><?= htmlspecialchars($patient['father_name'] ?? 'N/A') ?></span>
                                    </div>
                                    <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-1.5">
                                        <span class="text-[#5C6470] font-semibold">Age / Gender:</span>
                                        <span class="cp-num font-bold text-[#182026]"><?= htmlspecialchars($age ?: '--') ?> Yrs / <?= htmlspecialchars($gender ?: '--') ?></span>
                                    </div>
                                    <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-1.5">
                                        <span class="text-[#5C6470] font-semibold">Blood Group:</span>
                                        <span class="cp-num font-extrabold text-[#A8432A] bg-[#FCEEE9] px-2 py-0.5 rounded border border-[#F2C9BE]"><?= htmlspecialchars($blood ?: 'Unknown') ?></span>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <span class="text-[#5C6470] font-semibold">Hospital MRN:</span>
                                        <span class="cp-mono cp-num font-extrabold text-[#182026]"><?= htmlspecialchars($patient_id) ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Contact & Emergency -->
                            <div class="bg-[#FAF7F2] rounded-2xl p-4 border border-[#E2D9CC] space-y-3">
                                <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] flex items-center gap-1.5">
                                    <i class="fa-solid fa-phone text-[#0F6B58]"></i> Contacts &amp; Location
                                </h4>
                                <div class="space-y-2 text-xs">
                                    <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-1.5">
                                        <span class="text-[#5C6470] font-semibold">Mobile Phone:</span>
                                        <a href="tel:<?= htmlspecialchars($rawPhone) ?>" class="cp-phi-mask cp-mono cp-num font-bold text-[#A8432A] hover:underline"><?= htmlspecialchars($rawPhone ?: 'Not provided') ?></a>
                                    </div>
                                    <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-1.5">
                                        <span class="text-[#5C6470] font-semibold">Emergency Name:</span>
                                        <span class="font-bold text-[#182026] text-right"><?= htmlspecialchars($patient['emergency_contact_name'] ?? 'Not provided') ?></span>
                                    </div>
                                    <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-1.5">
                                        <span class="text-[#5C6470] font-semibold">Emergency Phone:</span>
                                        <a href="tel:<?= htmlspecialchars($patient['emergency_contact_phone'] ?? '') ?>" class="cp-mono cp-num font-bold text-[#182026] hover:underline"><?= htmlspecialchars($patient['emergency_contact_phone'] ?? 'N/A') ?></a>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <span class="text-[#5C6470] font-semibold">Hospital Unit:</span>
                                        <span class="font-bold text-[#182026] text-right"><?= htmlspecialchars($hospital_name) ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Lifetime QR Health Pass -->
                            <div class="bg-[#FAF7F2] rounded-2xl p-4 border border-[#E2D9CC] space-y-3 text-center md:col-span-2 flex flex-col sm:flex-row items-center justify-between gap-4">
                                <div class="flex items-center gap-4 text-left">
                                    <div class="p-2 bg-white rounded-xl border border-[#E2D9CC] shrink-0">
                                        <img src="<?= htmlspecialchars($localQrImageUrl) ?>" onerror="if(!this.dataset.remoteTried){this.dataset.remoteTried='1';this.src='<?= htmlspecialchars($qrImageUrl, ENT_QUOTES) ?>';}else{this.onerror=null;this.src='<?= htmlspecialchars($offlineQrFallbackSvg, ENT_QUOTES) ?>';}" alt="QR" class="w-20 h-20 object-contain rounded">
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">
                                            <i class="fa-solid fa-qrcode text-[#A8432A] mr-1"></i> Lifetime Health QR Pass
                                        </h4>
                                        <div class="cp-mono cp-num text-xs text-[#182026] font-bold truncate max-w-xs mt-1">
                                            Token: <?= htmlspecialchars($token) ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 w-full sm:w-auto">
                                    <a href="<?= htmlspecialchars($localQrImageUrl) ?>" download="Patient_QR_<?= htmlspecialchars($patient_id) ?>.png" class="cp-btn cp-btn-secondary flex-1 sm:flex-none !min-h-[40px] !text-xs">
                                        <i class="fa-solid fa-download text-[#0F6B58]"></i>
                                        <span>Download</span>
                                    </a>
                                    <button type="button" onclick="shareStaffQRToDoctor()" class="cp-btn cp-btn-primary flex-1 sm:flex-none !min-h-[40px] !text-xs">
                                        <i class="fa-solid fa-share-nodes"></i>
                                        <span>Share Pass</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Complete Lifetime Visit History (Mobile Cards + Desktop Table) -->
                        <div class="space-y-3 pt-4 border-t border-[#E2D9CC]">
                            <h3 class="text-sm font-extrabold text-[#182026] flex items-center gap-2">
                                <i class="fa-solid fa-calendar-check text-[#0F6B58]"></i>
                                <span>Lifetime Consultation &amp; Visit History</span>
                            </h3>

                            <!-- Mobile Single-Column Visit Triage Cards (< 768px) -->
                            <div id="full-info-visits-mobile" class="md:hidden space-y-2.5">
                                <div class="cp-skel-row">
                                    <div class="flex-1 space-y-2">
                                        <div class="cp-skel h-3.5 w-1/2"></div>
                                        <div class="cp-skel h-2.5 w-3/4"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Desktop Visit History Table (>= 768px) -->
                            <div class="hidden md:block overflow-x-auto rounded-2xl border border-[#E2D9CC]">
                                <table class="w-full text-left text-xs text-[#182026]">
                                    <thead class="bg-[#FAF7F2] text-[#5C6470] font-extrabold uppercase tracking-wider text-[10px] border-b border-[#E2D9CC]">
                                        <tr>
                                            <th class="py-3 px-4">Visit ID</th>
                                            <th class="py-3 px-4">Date &amp; Slot</th>
                                            <th class="py-3 px-4">Doctor</th>
                                            <th class="py-3 px-4">Department</th>
                                            <th class="py-3 px-4">Bed Stay</th>
                                            <th class="py-3 px-4 text-right">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="full-info-visits-tbody" class="divide-y divide-[#E2D9CC]">
                                        <tr>
                                            <td colspan="6" class="p-4">
                                                <div class="cp-skel h-4 w-2/3 mx-auto"></div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

        </section>

        <!-- ========== RIGHT PANE (LG+ STICKY): QUICK CLINICAL ACTIONS & AI RAIL ========== -->
        <aside class="lg:col-span-3 lg:sticky lg:top-20 space-y-4" aria-label="Quick Actions and Clinical Copilot">

            <!-- Card 1: Quick Clinical Actions -->
            <div class="cp-card p-4 space-y-3" data-cp-enter>
                <div class="flex items-center justify-between pb-2 border-b border-[#E2D9CC]">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Quick Actions</span>
                    <span class="cp-mono cp-num text-[11px] font-bold text-[#182026]"><?= htmlspecialchars($patient_id) ?></span>
                </div>

                <div class="space-y-2">
                    <div id="right-rail-token-wrapper">
                        <?php if ($activeTokenNum): ?>
                        <button type="button" onclick="openSection('section-today-visit')" class="cp-btn cp-btn-pine w-full justify-between !min-h-[44px] !text-xs cp-num">
                            <span class="flex items-center gap-2"><i class="fa-solid fa-ticket"></i> Manage Token #<?= $activeTokenNum ?></span>
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </button>
                        <?php else: ?>
                        <button type="button" onclick="openSection('section-today-visit'); focusTokenInput();" class="cp-btn cp-btn-primary w-full justify-between !min-h-[44px] !text-xs">
                            <span class="flex items-center gap-2"><i class="fa-solid fa-ticket"></i> + Assign OPD Token</span>
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </button>
                        <?php endif; ?>
                    </div>

                    <?php if ($isAdmitted): ?>
                    <button type="button" onclick="openSection('section-bed-rounds')" class="cp-btn cp-btn-ink w-full justify-between !min-h-[42px] !text-xs">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-clock-rotate-left text-[#A7DFD2]"></i> Record Hourly Bed Round</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </button>
                    <?php else: ?>
                    <a href="beds.php?patient_id=<?= urlencode($patient_id) ?>" class="cp-btn cp-btn-secondary w-full justify-between !min-h-[42px] !text-xs">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-bed-pulse text-[#1D4ED8]"></i> Admit to Ward / ICU</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-[#5C6470]"></i>
                    </a>
                    <?php endif; ?>

                    <button type="button" onclick="openSection('section-upload-files')" class="cp-btn cp-btn-secondary w-full justify-between !min-h-[42px] !text-xs">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-camera text-[#0F6B58]"></i> Snap / Upload Scan</span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-[#5C6470]"></i>
                    </button>

                    <?php if ($canViewFiles): ?>
                    <button type="button" onclick="openPdfDownloadModal()" class="cp-btn cp-btn-secondary w-full justify-between !min-h-[42px] !text-xs">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-file-pdf text-[#A8432A]"></i> Export Dossier PDF</span>
                        <i class="fa-solid fa-download text-[10px] text-[#5C6470]"></i>
                    </button>
                    <?php endif; ?>

                    <button type="button" onclick="openInvoiceDrawer({ patient_id: currentPatientId, patient_name: <?php echo htmlspecialchars(json_encode($fullName), ENT_QUOTES, 'UTF-8'); ?> })" class="cp-btn cp-btn-secondary w-full justify-between !min-h-[42px] !text-xs">
                        <span class="flex items-center gap-2"><i class="fa-solid fa-file-invoice-dollar text-[#0F6B58]"></i> Billing &amp; Invoices</span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-[#5C6470]"></i>
                    </button>
                </div>
            </div>

            <!-- Card 2: Active Clinical & Rx Snapshot -->
            <div id="right-rail-clinical-snapshot" class="cp-card p-4 space-y-3" data-cp-enter>
                <div class="flex items-center justify-between pb-2 border-b border-[#E2D9CC]">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Clinical Snapshot</span>
                    <span class="cp-pill text-[10px] bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563]">Live Chart</span>
                </div>

                <div class="grid grid-cols-3 gap-2 text-center cp-num">
                    <div class="p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span id="rail-stat-visits" class="text-base font-extrabold text-[#182026] block">--</span>
                        <span class="text-[10px] font-bold text-[#5C6470]">Visits</span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span id="rail-stat-files" class="text-base font-extrabold text-[#0F6B58] block">--</span>
                        <span class="text-[10px] font-bold text-[#5C6470]">Scans</span>
                    </div>
                    <div class="p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span id="rail-stat-rounds" class="text-base font-extrabold text-[#1D4ED8] block">--</span>
                        <span class="text-[10px] font-bold text-[#5C6470]">Rounds</span>
                    </div>
                </div>

                <div id="right-rail-rx-list" class="space-y-2 text-xs">
                    <div class="cp-skel h-3.5 w-3/4"></div>
                    <div class="cp-skel h-3 w-1/2"></div>
                </div>
            </div>

            <!-- Card 3: Clinical AI Copilot & QR Pass Rail -->
            <div id="right-rail-ai-card" class="cp-card p-4 space-y-3" data-cp-enter>
                <div class="flex items-center justify-between pb-2 border-b border-[#E2D9CC]">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-[#182026] text-white flex items-center justify-center text-xs">
                            <i class="fa-solid <?= !empty($isAiEnabled) ? 'fa-robot text-[#F2C9BE]' : 'fa-qrcode text-[#A7DFD2]' ?>"></i>
                        </span>
                        <span class="text-xs font-extrabold text-[#182026] tracking-tight">
                            <?= !empty($isAiEnabled) ? 'BHOOMA AI Copilot' : 'Digital QR Health Pass' ?>
                        </span>
                    </div>
                    <?php if (!empty($isAiEnabled)): ?>
                    <span class="cp-pill text-[9px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">AI Ready</span>
                    <?php endif; ?>
                </div>

                <div id="rail-ai-summary" class="text-xs text-[#4B5563] leading-relaxed bg-[#FAF7F2] p-3 rounded-xl border border-[#E2D9CC]">
                    Syncing clinical records to prepare chart brief...
                </div>

                <?php if (!empty($isAiEnabled)): ?>
                <div class="space-y-1.5">
                    <button type="button" onclick="askPatientAICopilot('Summarize full clinical history, active diagnoses, and prescribed medicines for patient ' + currentPatientId)" class="cp-btn cp-btn-secondary w-full justify-start !min-h-[38px] !text-xs !px-3">
                        <i class="fa-solid fa-notes-medical text-[#A8432A]"></i>
                        <span>Summarize History &amp; Rx</span>
                    </button>
                    <button type="button" onclick="askPatientAICopilot('Review latest recorded vitals and bed observation trends for patient ' + currentPatientId)" class="cp-btn cp-btn-secondary w-full justify-start !min-h-[38px] !text-xs !px-3">
                        <i class="fa-solid fa-heart-pulse text-[#0F6B58]"></i>
                        <span>Analyze Vitals &amp; Rounds</span>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Compact Patient QR Pass Snippet -->
                <div class="pt-2 border-t border-[#E2D9CC] flex items-center gap-3">
                    <div class="p-1.5 bg-white rounded-xl border border-[#E2D9CC] shrink-0">
                        <img src="<?= htmlspecialchars($localQrImageUrl) ?>" onerror="if(!this.dataset.remoteTried){this.dataset.remoteTried='1';this.src='<?= htmlspecialchars($qrImageUrl, ENT_QUOTES) ?>';}else{this.onerror=null;this.src='<?= htmlspecialchars($offlineQrFallbackSvg, ENT_QUOTES) ?>';}" alt="Patient QR" class="w-14 h-14 object-contain rounded">
                    </div>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="cp-mono cp-num text-[10px] font-bold text-[#5C6470] truncate">
                            Pass: <?= htmlspecialchars(strtoupper(substr($token, 0, 10))) ?>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="shareStaffQRToDoctor()" class="cp-btn cp-btn-secondary !min-h-[32px] !py-1 !px-2.5 !text-[11px] flex-1">
                                <i class="fa-solid fa-share-nodes text-[#A8432A]"></i>
                                <span>Share</span>
                            </button>
                            <a href="<?= htmlspecialchars($localQrImageUrl) ?>" download="Patient_QR_<?= htmlspecialchars($patient_id) ?>.png" class="cp-btn cp-btn-secondary !min-h-[32px] !py-1 !px-2.5 !text-[11px]" title="Download QR">
                                <i class="fa-solid fa-download text-[#0F6B58]"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </aside>

    </div>

</div>

<!-- Backwards-compatibility placeholder for mobile-profile-dock ID (Avoids overlap with #app-bottom-navbar) -->
<div id="mobile-profile-dock" class="hidden" aria-hidden="true"></div>

<!-- ================= MODAL: EDIT PATIENT DEMOGRAPHICS ================= -->
<div id="modal-edit-profile" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#182026]/70 overflow-y-auto">
    <div class="cp-card bg-white max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-[#E2D9CC] relative my-8">
        <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC]">
            <h3 class="text-base font-extrabold text-[#182026] flex items-center gap-2">
                <i class="fa-solid fa-user-pen text-[#A8432A]"></i>
                <span>Edit Patient Demographics</span>
            </h3>
            <button type="button" onclick="document.getElementById('modal-edit-profile').classList.add('hidden')" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] flex items-center justify-center transition cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="edit-profile-form" onsubmit="submitEditProfile(event)" class="space-y-4 pt-4">
            <input type="hidden" name="id" value="<?= htmlspecialchars($patient_id) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">First Name *</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($patient['name'] ?? '') ?>" required class="cp-input !text-xs font-bold">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Surname</label>
                    <input type="text" name="surname" value="<?= htmlspecialchars($patient['surname'] ?? '') ?>" class="cp-input !text-xs font-bold">
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Father's Full Name</label>
                <input type="text" name="father_name" value="<?= htmlspecialchars($patient['father_name'] ?? '') ?>" class="cp-input !text-xs font-bold">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Age</label>
                    <input type="number" name="age" value="<?= htmlspecialchars($age) ?>" min="0" max="150" class="cp-input cp-num !text-xs font-bold">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Gender</label>
                    <select name="gender" class="cp-input !text-xs font-bold">
                        <option value="Male" <?= $gender == 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $gender == 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other" <?= $gender == 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Blood Group</label>
                    <select name="blood_group" class="cp-input !text-xs font-bold">
                        <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'] as $bg): ?>
                        <option value="<?= $bg ?>" <?= $blood == $bg ? 'selected' : '' ?>><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Phone Number</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($rawPhone) ?>" class="cp-input cp-mono cp-num !text-xs font-bold">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Emergency Phone</label>
                    <input type="tel" name="emergency_contact_phone" value="<?= htmlspecialchars($patient['emergency_contact_phone'] ?? '') ?>" class="cp-input cp-mono cp-num !text-xs font-bold">
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Emergency Contact Name</label>
                <input type="text" name="emergency_contact_name" value="<?= htmlspecialchars($patient['emergency_contact_name'] ?? '') ?>" class="cp-input !text-xs font-bold">
            </div>

            <div class="flex items-center gap-2.5 pt-2">
                <button type="button" onclick="document.getElementById('modal-edit-profile').classList.add('hidden')" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px]">
                    Cancel
                </button>
                <button type="submit" id="btn-save-profile-edit" class="cp-btn cp-btn-primary flex-1 !min-h-[44px]">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>


<!-- ================= DEDICATED CLEAN PDF PRINT STAGE (1 Appointment per Page) ================= -->
<div id="pdf-print-stage" class="hidden"></div>

<!-- ================= MODAL: DIRECT PDF DOWNLOAD OPTIONS ================= -->
<div id="modal-pdf-download-options" class="hidden fixed inset-0 z-[110] flex items-center justify-center p-3 sm:p-6 bg-[#182026]/80" style="display: none;">
    <div class="relative max-w-xl w-full bg-white rounded-3xl overflow-hidden shadow-2xl border border-[#E2D9CC]">
        
        <!-- Header -->
        <div class="px-5 py-4 bg-[#182026] text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-file-pdf"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-white">Download Patient Medical PDF</h3>
                    <p class="text-[11px] text-[#CBBFA9] font-medium">Direct download &bull; Auto-compressed lightweight PDF</p>
                </div>
            </div>
            <button type="button" onclick="closePdfDownloadModal()" class="w-9 h-9 rounded-lg bg-white/10 hover:bg-[#C81E1E] text-white flex items-center justify-center transition cursor-pointer" title="Close" aria-label="Close PDF Options">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Body with 2 Direct Download Options -->
        <div class="p-4 sm:p-6 space-y-4">
            <p class="text-xs text-[#4B5563] font-medium leading-relaxed">
                Choose the PDF file you wish to download directly. All embedded images are optimized and compressed for fast hospital sharing.
            </p>

            <!-- Option 1: All Normal Images & Files PDF -->
            <div class="p-4 rounded-2xl bg-[#FCEEE9]/60 border-2 border-[#F2C9BE] hover:border-[#A8432A] transition-all text-left flex flex-col justify-between">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center text-xl shrink-0 mt-0.5">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <h4 class="text-sm font-extrabold text-[#182026]">1. All Normal Files &amp; Scans PDF</h4>
                            <span class="cp-num px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#A8432A] text-white">
                                <span id="pdf-modal-normal-count">0</span> Normal Files
                            </span>
                        </div>
                        <p class="text-xs text-[#4B5563] font-medium mt-1 leading-relaxed">
                            Downloads a dedicated document archive containing uploaded medical scans, lab test reports, prescriptions &amp; X-rays.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 mt-2 text-[11px] font-bold text-[#5C6470]">
                            <span class="flex items-center gap-1"><i class="fa-solid fa-check text-[#0F6B58]"></i> Full page per document</span>
                            <span class="flex items-center gap-1"><i class="fa-solid fa-compress text-[#A8432A]"></i> JPEG compressed</span>
                        </div>
                    </div>
                </div>

                <div class="mt-3.5 pt-3 border-t border-[#F2C9BE] flex items-center justify-between gap-2">
                    <span class="text-[11px] cp-mono text-[#5C6470]">Format: A4 PDF</span>
                    <button type="button" id="btn-download-opt1" onclick="generateAndDownloadNormalFilesPDF()" class="cp-btn cp-btn-primary !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-download"></i>
                        <span>Download Normal Files PDF</span>
                    </button>
                </div>
            </div>

            <!-- Option 2: Complete Appointment & Hourly Bed Dossier PDF -->
            <div class="p-4 rounded-2xl bg-[#FAF7F2] border-2 border-[#E2D9CC] hover:border-[#182026] transition-all text-left flex flex-col justify-between">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[#182026] text-white flex items-center justify-center text-xl shrink-0 mt-0.5">
                        <i class="fa-solid fa-book-medical text-[#FCD34D]"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <h4 class="text-sm font-extrabold text-[#182026]">2. Complete Appointment Dossier PDF</h4>
                            <span class="cp-num px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#182026] text-[#FCD34D]">
                                <span id="pdf-modal-appts-count">0</span> Visits + Bed Logs
                            </span>
                        </div>
                        <p class="text-xs text-[#4B5563] font-medium mt-1 leading-relaxed">
                            Complete comprehensive file: All doctor visits, Rx medications, diagnoses, attached normal files, and hourly bed logs.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 mt-2 text-[11px] font-bold text-[#5C6470]">
                            <span class="flex items-center gap-1"><i class="fa-solid fa-check text-[#0F6B58]"></i> Consultations &amp; Rx</span>
                            <span class="flex items-center gap-1"><i class="fa-solid fa-bed-pulse text-[#1D4ED8]"></i> Hourly Bed Logs</span>
                        </div>
                    </div>
                </div>

                <div class="mt-3.5 pt-3 border-t border-[#E2D9CC] flex items-center justify-between gap-2">
                    <span class="text-[11px] cp-mono text-[#5C6470]">Format: Clinical Binder PDF</span>
                    <button type="button" id="btn-download-opt2" onclick="generateAndDownloadCompleteDossierPDF()" class="cp-btn cp-btn-ink !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-download text-[#FCD34D]"></i>
                        <span>Download Complete PDF</span>
                    </button>
                </div>
            </div>

            <!-- Option 3: Clinical Discharge Summary PDF -->
            <div class="p-4 rounded-2xl bg-[#E7F5F1]/60 border-2 border-[#A7DFD2] hover:border-[#0F6B58] transition-all text-left flex flex-col justify-between">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-[#0F6B58] text-white flex items-center justify-center text-xl shrink-0 mt-0.5">
                        <i class="fa-solid fa-file-signature"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <h4 class="text-sm font-extrabold text-[#182026]">3. Discharge &amp; Clinical Summary PDF</h4>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#0F6B58] text-white">Official Summary</span>
                        </div>
                        <p class="text-xs text-[#4B5563] font-medium mt-1 leading-relaxed">
                            Single clean summary sheet containing active diagnosis, discharge medications, recent vitals &amp; follow-up advice.
                        </p>
                    </div>
                </div>
                <div class="mt-3.5 pt-3 border-t border-[#A7DFD2] flex items-center justify-between gap-2">
                    <span class="text-[11px] cp-mono text-[#5C6470]">Hospital Letterhead + Signature</span>
                    <button type="button" id="btn-download-opt3" onclick="closePdfDownloadModal(); triggerDischargeSummaryPdf(currentPatientId);" class="cp-btn cp-btn-pine !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-file-medical"></i>
                        <span>Download Discharge Summary</span>
                    </button>
                </div>
            </div>

            <!-- Live Progress Bar when generating PDF -->
            <div id="pdf-generation-progress" class="hidden p-3.5 rounded-2xl bg-[#182026] text-white space-y-2">
                <div class="flex items-center justify-between text-xs font-bold">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-file-pdf text-[#FCD34D]"></i>
                        <span id="pdf-progress-text">Preparing medical document...</span>
                    </div>
                    <span id="pdf-progress-percent" class="cp-mono cp-num text-[#FCD34D]">0%</span>
                </div>
                <div class="w-full h-2 bg-white/20 rounded-full overflow-hidden">
                    <div id="pdf-progress-bar" class="h-full bg-[#A8432A] transition-all duration-200" style="width: 0%;"></div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-[#E2D9CC] text-xs text-[#5C6470]">
                <button type="button" onclick="triggerBrowserPrintFallback()" class="hover:text-[#182026] underline font-semibold cursor-pointer">
                    <i class="fa-solid fa-print mr-1"></i> Use System Print Dialog instead
                </button>
                <button type="button" onclick="closePdfDownloadModal()" class="cp-btn cp-btn-secondary !min-h-[36px] !px-3 !text-xs">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL: HIGH-RESOLUTION LIGHTBOX DOCUMENT VIEWER WITH TOUCH SWIPE & FINDER ================= -->
<div id="modal-image-lightbox" class="hidden fixed inset-0 z-[100] flex flex-col bg-[#182026]/95" style="display: none;">
    <!-- Top Bar -->
    <div class="px-4 py-3 bg-[#182026] border-b border-[#2A353E] text-white flex items-center justify-between shrink-0">
        <div class="flex items-center gap-2.5 min-w-0 pr-2">
            <span id="lightbox-counter-chip" class="px-2.5 py-1 rounded-lg bg-[#A8432A] text-white cp-mono cp-num text-[11px] font-extrabold shrink-0">1 / 1</span>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <span id="lightbox-category-badge" class="text-[9px] uppercase font-extrabold px-1.5 py-0.5 rounded bg-[#0F6B58] text-[#E7F5F1] shrink-0">Document</span>
                    <h4 id="lightbox-title" class="text-xs sm:text-sm font-extrabold truncate">Medical Document</h4>
                </div>
                <p id="lightbox-subtitle" class="text-[10px] text-[#CBBFA9] font-medium truncate">BHOOMA Medicare Hospital</p>
            </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" onclick="rotateLightboxImage()" class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer" title="Rotate 90°" aria-label="Rotate Image">
                <i class="fa-solid fa-rotate-right text-xs"></i>
            </button>
            <a id="lightbox-download-link" href="#" download class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer" title="Download Original" aria-label="Download Document">
                <i class="fa-solid fa-download text-xs"></i>
            </a>
            <button type="button" onclick="closeLightbox()" class="w-9 h-9 rounded-lg bg-[#C81E1E] hover:bg-[#A81717] text-white flex items-center justify-center transition cursor-pointer" title="Close Viewer" aria-label="Close Viewer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
    </div>

    <!-- Swipeable Canvas Stage Area -->
    <div id="lightbox-swipe-area" class="relative flex-1 flex items-center justify-center p-2 sm:p-4 overflow-hidden select-none">
        <button type="button" id="btn-lightbox-prev" onclick="lightboxPrev()" class="absolute left-2 sm:left-4 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-[#182026]/90 hover:bg-[#A8432A] text-white flex items-center justify-center transition shadow-lg cursor-pointer border border-white/15" aria-label="Previous Image">
            <i class="fa-solid fa-chevron-left text-sm sm:text-base"></i>
        </button>

        <div class="w-full h-full flex items-center justify-center overflow-auto">
            <img id="lightbox-img" src="" alt="Clinical Preview" class="max-w-full max-h-[72vh] sm:max-h-[78vh] object-contain rounded-lg transition-transform duration-200">
        </div>

        <button type="button" id="btn-lightbox-next" onclick="lightboxNext()" class="absolute right-2 sm:right-4 z-20 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-[#182026]/90 hover:bg-[#A8432A] text-white flex items-center justify-center transition shadow-lg cursor-pointer border border-white/15" aria-label="Next Image">
            <i class="fa-solid fa-chevron-right text-sm sm:text-base"></i>
        </button>

        <div class="absolute bottom-2 left-1/2 -translate-x-1/2 z-10 sm:hidden pointer-events-none">
            <span class="px-3 py-1 rounded-full bg-[#182026]/90 text-[#F6F2EB] text-[10px] font-bold flex items-center gap-1.5 border border-white/15">
                <i class="fa-solid fa-hand-point-left text-[#F2C9BE]"></i> Swipe by finger <i class="fa-solid fa-hand-point-right text-[#F2C9BE]"></i>
            </span>
        </div>
    </div>

    <!-- Bottom Thumbnail Filmstrip (Finder) -->
    <div id="lightbox-finder-container" class="shrink-0 bg-[#182026] border-t border-[#2A353E] p-2 sm:p-2.5">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1" id="lightbox-finder-strip"></div>
    </div>
</div>

<!-- ================= JAVASCRIPT CONTROLLERS ================= -->
<script>
const currentPatientId = "<?= addslashes($patient_id) ?>";
const currentQrToken = "<?= addslashes($token) ?>";
let patientDossierData = null;
let currentActiveSection = 'hub';
let lightboxRotationAngle = 0;
let medicalBookVisibleCount = 4;
let currentMedicalFolder = 'normal'; // 'normal' vs 'appointments'
let currentNormalFileViewMode = 'grid'; // 'grid' (File Style View) vs 'full' (Full View)
let currentNormalFileCategory = 'all';
let activeLightboxItems = [];
let activeLightboxIndex = 0;
let touchStartX = 0;
let touchStartY = 0;
let touchEndX = 0;
let touchEndY = 0;
let hourlyObsVisibleCount = 5;
let patientFilesVisibleCount = 8;

window.currentUserIsAdmin = <?php echo json_encode($isAdminUser); ?>;
window.currentUserCanViewFiles = <?php echo json_encode($canViewFiles); ?>;
window.currentUserCanUpload = <?php echo json_encode($canUpload); ?>;

document.addEventListener('DOMContentLoaded', () => {
    initTopBannerState();
    loadPatientMasterData(true);
    initLiveRoundClock();
    
    // Check URL section parameter or restore task
    try {
        const urlParams = new URLSearchParams(window.location.search);
        let targetSec = urlParams.get('section');
        if (targetSec && !targetSec.startsWith('section-')) targetSec = 'section-' + targetSec;
        
        const savedSec = sessionStorage.getItem('active_profile_section_' + currentPatientId);
        const secToOpen = targetSec || savedSec;

        if (secToOpen && document.getElementById(secToOpen)) {
            if (secToOpen === 'section-medical-file' && !window.currentUserCanViewFiles && !window.currentUserIsAdmin) {
                setTimeout(() => { openSection('section-upload-files'); }, 50);
            } else {
                setTimeout(() => { openSection(secToOpen); }, 50);
            }
        } else if (!window.currentUserCanViewFiles && !window.currentUserIsAdmin && !targetSec) {
            // Default to upload scans for upload-only accounts
            setTimeout(() => { openSection('section-upload-files'); }, 50);
        }
    } catch(e) {}
});

function initLiveRoundClock() {
    updateLiveRoundClock();
    setInterval(updateLiveRoundClock, 1000);
}

function updateLiveRoundClock() {
    const clockEl = document.getElementById('live-realtime-round-clock');
    const hourInput = document.getElementById('obs-hour-input');
    const now = new Date();
    const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
    const hourStr = "Hour " + now.toLocaleTimeString([], { hour: '2-digit', hour12: true });
    if (clockEl) clockEl.textContent = timeStr;
    if (hourInput && (!hourInput.dataset.manualEdited || hourInput.dataset.manualEdited === '0')) {
        hourInput.value = hourStr;
    }
}

// ========================================================
// 1. NAVIGATION & PROGRESSIVE DISCLOSURE (3-PANE + MOBILE TABS)
// ========================================================
function setActiveNavPill(pillId) {
    document.querySelectorAll('#section-subnav-bar button[id^="nav-pill-"]').forEach(btn => {
        btn.classList.remove('bg-[#182026]', 'text-white', 'font-extrabold');
        btn.classList.add('text-[#4B5563]', 'hover:text-[#182026]', 'hover:bg-[#FAF7F2]');
        btn.setAttribute('aria-selected', 'false');
    });
    const activeBtn = document.getElementById(pillId);
    if (activeBtn) {
        activeBtn.classList.remove('text-[#4B5563]', 'hover:text-[#182026]', 'hover:bg-[#FAF7F2]');
        activeBtn.classList.add('bg-[#182026]', 'text-white', 'font-extrabold');
        activeBtn.setAttribute('aria-selected', 'true');
    }
}

function returnToHub() {
    currentActiveSection = 'hub';
    try {
        sessionStorage.removeItem('active_profile_section_' + currentPatientId);
    } catch(e) {}
    document.querySelectorAll('.section-panel').forEach(p => p.classList.add('hidden'));
    const subnav = document.getElementById('section-subnav-bar');
    if (subnav) subnav.classList.remove('hidden');
    const hub = document.getElementById('first-interface-hub');
    if (hub) hub.classList.remove('hidden');
    setActiveNavPill('nav-pill-timeline');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function openSection(sectionId) {
    if (sectionId === 'section-medical-file' && !window.currentUserCanViewFiles && !window.currentUserIsAdmin) {
        if (typeof showToast === 'function') {
            showToast("Upload-Only Account", "Viewing existing patient medical files is restricted for your role. Please use Upload Scans.", "error");
        }
        openSection('section-upload-files');
        return;
    }
    currentActiveSection = sectionId;
    // Preserve task on mobile across reloads / camera app launches
    try {
        sessionStorage.setItem('active_profile_section_' + currentPatientId, sectionId);
    } catch(e) {}

    const hub = document.getElementById('first-interface-hub');
    if (hub) hub.classList.add('hidden');
    
    document.querySelectorAll('.section-panel').forEach(p => p.classList.add('hidden'));
    const target = document.getElementById(sectionId);
    if (target) target.classList.remove('hidden');

    const subnav = document.getElementById('section-subnav-bar');
    if (subnav) subnav.classList.remove('hidden');

    const activePillId = sectionId.replace('section-', 'nav-pill-');
    setActiveNavPill(activePillId);

    window.scrollTo({ top: 96, behavior: 'smooth' });
}

// ========================================================
// 2. MASTER DATA LOADER (INLINE SKELETON + SETSUCCESS / SHOWERROR)
// ========================================================
async function loadPatientMasterData(isInitial = false) {
    if (isInitial && window.HospitalPreloader) {
        if (typeof HospitalPreloader.renderSkeleton === 'function') {
            HospitalPreloader.renderSkeleton('center-timeline-list', 'queue', 4);
            HospitalPreloader.renderSkeleton('today-visit-container', 'cards', 1);
            HospitalPreloader.renderSkeleton('hourly-observations-timeline', 'queue', 3);
            HospitalPreloader.renderSkeleton('medical-book-sheets-list', 'cards', 2);
            HospitalPreloader.renderSkeleton('patient-files-grid', 'cards', 4);
        }
        HospitalPreloader.show({
            title: 'Patient Clinical Dossier',
            subtitle: 'Retrieving digital health history, prescriptions & visits...',
            onRetry: () => loadPatientMasterData(true)
        });
    }

    try {
        const [dossierRes, bookingRes] = await Promise.all([
            fetch(`api/history.php?action=get_dossier&patient_id=${encodeURIComponent(currentPatientId)}&token=${encodeURIComponent(currentQrToken)}`),
            fetch(`api/booking.php?action=get_patient_today_booking&patient_id=${encodeURIComponent(currentPatientId)}`)
        ]);

        if (!dossierRes.ok && !bookingRes.ok) {
            throw new Error(`Server returned HTTP ${dossierRes.status || bookingRes.status}`);
        }

        const dossierJson = await dossierRes.json();
        const bookingJson = await bookingRes.json();

        if (window.HospitalPreloader && typeof HospitalPreloader.updateStatus === 'function') {
            HospitalPreloader.updateStatus('Rendering chronological timeline & clinical modules...');
        }

        if (dossierJson.status === 'success' && dossierJson.dossier) {
            patientDossierData = dossierJson.dossier;
            if (typeof renderChronologicalTimeline === 'function') {
                try { renderChronologicalTimeline(patientDossierData); } catch(e) { console.error("renderChronologicalTimeline error:", e); }
            }
            if (typeof updateClinicalCockpitRails === 'function') {
                try { updateClinicalCockpitRails(patientDossierData); } catch(e) { console.error("updateClinicalCockpitRails error:", e); }
            }
            if (typeof renderMedicalBookSheets === 'function') {
                try { renderMedicalBookSheets(patientDossierData); } catch(e) { console.error("renderMedicalBookSheets error:", e); }
            }
            if (typeof renderDocumentGallery === 'function') {
                try { renderDocumentGallery(patientDossierData.files || []); } catch(e) { console.error("renderDocumentGallery error:", e); }
            }
            if (typeof renderHourlyObservationsTimeline === 'function') {
                try { renderHourlyObservationsTimeline(patientDossierData.bed_observations || []); } catch(e) { console.error("renderHourlyObservationsTimeline error:", e); }
            }
            if (typeof renderFullInfoTable === 'function') {
                try { renderFullInfoTable(patientDossierData.appointments || []); } catch(e) { console.error("renderFullInfoTable error:", e); }
            }

            if (typeof renderTodayVisitPanel === 'function') {
                try { renderTodayVisitPanel(bookingJson); } catch(e) { console.error("renderTodayVisitPanel error:", e); }
            }

            if (window.HospitalPreloader) {
                if (typeof HospitalPreloader.clearSkeleton === 'function') {
                    ['center-timeline-list', 'today-visit-container', 'hourly-observations-timeline', 'medical-book-sheets-list', 'patient-files-grid'].forEach(id => {
                        HospitalPreloader.clearSkeleton(id);
                    });
                }
                if (typeof HospitalPreloader.setSuccess === 'function') {
                    HospitalPreloader.setSuccess('Patient clinical dossier synchronized.');
                } else {
                    HospitalPreloader.hide();
                }
            }
        } else {
            // Clear leftover skeletons cleanly when dossier object is missing or invalid
            const tlList = document.getElementById('center-timeline-list');
            if (tlList) {
                tlList.innerHTML = '<div class="py-10 px-4 text-center rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs font-semibold text-[#4B5563]">Patient dossier records are currently unavailable for this profile.</div>';
            }
            const rxBox = document.getElementById('right-rail-rx-list');
            if (rxBox) {
                rxBox.innerHTML = '<div class="text-xs text-[#5C6470] font-medium py-1">No active diagnoses or prescriptions available.</div>';
            }
            const aiSummaryEl = document.getElementById('rail-ai-summary');
            if (aiSummaryEl) {
                aiSummaryEl.textContent = 'Patient clinical record summary unavailable.';
            }
            ['hourly-observations-timeline', 'medical-book-sheets-list', 'patient-files-grid'].forEach(id => {
                const container = document.getElementById(id);
                if (container && container.querySelector('.cp-skel, .cp-skel-row')) {
                    container.innerHTML = '<div class="p-4 text-xs text-[#5C6470] font-medium">No records returned for this section.</div>';
                }
            });
            if (typeof renderTodayVisitPanel === 'function') {
                try { renderTodayVisitPanel(bookingJson); } catch(e) { console.error("renderTodayVisitPanel error:", e); }
            }
            if (window.HospitalPreloader) {
                if (typeof HospitalPreloader.clearSkeleton === 'function') {
                    ['center-timeline-list', 'today-visit-container', 'hourly-observations-timeline', 'medical-book-sheets-list', 'patient-files-grid', 'right-rail-rx-list'].forEach(id => {
                        HospitalPreloader.clearSkeleton(id);
                    });
                }
                if (typeof HospitalPreloader.showError === 'function') {
                    HospitalPreloader.showError({
                        title: 'Dossier Payload Unavailable',
                        message: dossierJson.message || 'Could not retrieve clinical dossier records for this patient.',
                        onRetry: () => loadPatientMasterData(true)
                    });
                }
            }
        }
    } catch(err) {
        console.error("Error loading patient master data:", err);
        const tlList = document.getElementById('center-timeline-list');
        if (isInitial && tlList) {
            tlList.innerHTML = `
                <div class="p-5 rounded-2xl bg-[#FEE2E2] border border-[#FCA5A5] text-center space-y-2.5">
                    <div class="text-xs font-extrabold text-[#C81E1E] flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>Unable to load timeline records</span>
                    </div>
                    <p class="text-xs text-[#7F1D1D]">${escapeHtml(err.message || 'Server connection interrupted.')}</p>
                    <button type="button" onclick="loadPatientMasterData(true)" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs">
                        <i class="fa-solid fa-arrows-rotate text-[#A8432A]"></i>
                        <span>Retry Fetch</span>
                    </button>
                </div>
            `;
        }
        if (window.HospitalPreloader) {
            HospitalPreloader.showError({
                title: 'Patient Dossier Load Failed',
                message: 'Unable to retrieve clinical health records for this patient.',
                detail: err.message || 'Connection timeout or server error',
                onRetry: () => loadPatientMasterData(true)
            });
        }
    }
}

// ========================================================
// 2B. CENTER CHRONOLOGICAL TIMELINE & COCKPIT RAILS
// ========================================================
let timelineFilterMode = 'all';
let timelineVisibleLimit = 10;

function filterChronologicalTimeline(mode) {
    timelineFilterMode = mode;
    timelineVisibleLimit = 10;
    document.querySelectorAll('.tl-filter-btn').forEach(btn => {
        btn.className = 'tl-filter-btn cp-btn !min-h-[40px] md:!min-h-[34px] !py-1 !px-3 !text-xs bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] shrink-0';
    });
    const active = document.getElementById('tl-filter-' + mode);
    if (active) {
        active.className = 'tl-filter-btn cp-btn !min-h-[40px] md:!min-h-[34px] !py-1 !px-3 !text-xs bg-[#182026] text-white shrink-0';
    }
    if (patientDossierData) {
        renderChronologicalTimeline(patientDossierData);
    }
}

function loadMoreChronologicalTimeline() {
    timelineVisibleLimit += 10;
    if (patientDossierData) {
        renderChronologicalTimeline(patientDossierData);
    }
}

function parseSortableTimestamp(dateStr, fallbackId = 0) {
    if (!dateStr) return fallbackId;
    const t = Date.parse(String(dateStr).replace(/-/g, '/'));
    if (!isNaN(t)) return t;
    const t2 = Date.parse(String(dateStr));
    return !isNaN(t2) ? t2 : fallbackId;
}

function renderChronologicalTimeline(dossier) {
    const listEl = document.getElementById('center-timeline-list');
    const countEl = document.getElementById('center-timeline-count');
    const loadMoreEl = document.getElementById('center-timeline-loadmore');
    if (!listEl) return;

    const appointments = Array.isArray(dossier?.appointments) ? dossier.appointments : [];
    const observations = Array.isArray(dossier?.bed_observations) ? dossier.bed_observations : [];
    const normalFiles = (Array.isArray(dossier?.files) ? dossier.files : []).filter(f => {
        const cat = (f.category || '').toLowerCase();
        return cat !== 'admission monitor' && cat !== 'hourly bed monitor' && cat !== 'bed observation';
    });

    const events = [];

    appointments.forEach(appt => {
        events.push({
            kind: 'visit',
            sortTs: parseSortableTimestamp(appt.date, (appt.id || 0) * 1000),
            sortId: Number(appt.id || 0),
            data: appt
        });
    });

    observations.forEach(obs => {
        events.push({
            kind: 'vitals',
            sortTs: parseSortableTimestamp(obs.observed_timestamp || obs.observed_at || obs.observed_date, (obs.id || 0) * 1000),
            sortId: Number(obs.id || 0),
            data: obs
        });
    });

    if (window.currentUserIsAdmin || window.currentUserCanViewFiles) {
        normalFiles.forEach(f => {
            events.push({
                kind: 'file',
                sortTs: parseSortableTimestamp(f.file_date || f.formatted_date, (f.id || 0) * 1000),
                sortId: Number(f.id || 0),
                data: f
            });
        });
    }

    events.sort((a, b) => (b.sortTs - a.sortTs) || (b.sortId - a.sortId));

    const filtered = timelineFilterMode === 'all'
        ? events
        : events.filter(ev => ev.kind === timelineFilterMode);

    if (countEl) {
        countEl.textContent = `${filtered.length} event${filtered.length === 1 ? '' : 's'}`;
    }

    if (filtered.length === 0) {
        listEl.innerHTML = `
            <div class="py-10 px-4 text-center rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
                <div class="w-11 h-11 rounded-xl bg-white border border-[#E2D9CC] text-[#A8432A] flex items-center justify-center text-lg mx-auto">
                    <i class="fa-solid fa-timeline"></i>
                </div>
                <div class="text-sm font-extrabold text-[#182026]">No Chronological Events Recorded</div>
                <p class="text-xs text-[#5C6470] max-w-sm mx-auto">Consultations, vital sign rounds, and diagnostic files will appear here in chronological order.</p>
            </div>
        `;
        if (loadMoreEl) loadMoreEl.classList.add('hidden');
        return;
    }

    const visible = filtered.slice(0, timelineVisibleLimit);

    listEl.innerHTML = visible.map(ev => {
        if (ev.kind === 'visit') {
            const a = ev.data;
            const code = a.appointment_code || ('APP-' + String(a.id).padStart(4, '0'));
            const diags = Array.isArray(a.diagnoses) ? a.diagnoses : [];
            const meds = Array.isArray(a.medicines) ? a.medicines : [];
            return `
                <article class="p-3.5 sm:p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-8 h-8 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-stethoscope"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-extrabold text-[#182026] truncate">${escapeHtml(formatDoctorName(a.doctor_name))}</div>
                                <div class="text-[11px] font-semibold text-[#5C6470]">${escapeHtml(a.dept || 'General OPD')} &bull; <span class="cp-num">${formatFullDate(a.date)}</span></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="cp-mono cp-num text-[11px] font-extrabold px-2 py-0.5 rounded-md bg-[#182026] text-white">${escapeHtml(code)}</span>
                            <span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">${escapeHtml(a.status || 'Completed')}</span>
                        </div>
                    </div>

                    ${a.symptoms ? `<div class="text-xs text-[#4B5563]"><strong class="text-[#182026]">Symptoms:</strong> ${escapeHtml(a.symptoms)}</div>` : ''}

                    ${diags.length > 0 ? `
                        <div class="flex flex-wrap items-center gap-1.5">
                            ${diags.map(d => `<span class="px-2 py-0.5 rounded-md bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] text-[11px] font-extrabold">${escapeHtml(d)}</span>`).join('')}
                        </div>
                    ` : ''}

                    ${meds.length > 0 ? `
                        <div class="p-2.5 rounded-xl bg-white border border-[#E2D9CC] text-xs space-y-1">
                            <div class="font-extrabold text-[#A8432A] text-[11px] uppercase tracking-wider">Rx Medications (<span class="cp-num">${meds.length}</span>)</div>
                            <div class="flex flex-wrap gap-1.5">
                                ${meds.slice(0, 4).map(m => `<span class="px-2 py-0.5 rounded-md bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] font-bold text-[11px]">${escapeHtml(m.name)}${m.dose ? ' (' + escapeHtml(m.dose) + ')' : ''}</span>`).join('')}
                                ${meds.length > 4 ? `<span class="text-[11px] font-bold text-[#5C6470] px-1">+${meds.length - 4} more</span>` : ''}
                            </div>
                        </div>
                    ` : ''}

                    <div class="flex items-center justify-between pt-1 text-[11px]">
                        <span class="cp-num text-[#5C6470] font-semibold">Slot: ${escapeHtml(a.slot || 'OPD')}</span>
                        ${window.currentUserIsAdmin || window.currentUserCanViewFiles ? `
                        <button type="button" onclick="switchMedicalFileFolder('appointments'); openSection('section-medical-file');" class="font-extrabold text-[#A8432A] hover:underline cursor-pointer">
                            Open Case Sheet <i class="fa-solid fa-arrow-right text-[10px] ml-0.5"></i>
                        </button>` : ''}
                    </div>
                </article>
            `;
        } else if (ev.kind === 'vitals') {
            const obs = ev.data;
            const obsTime = obs.observed_time_12h || '--';
            const obsDate = obs.observed_date || formatFullDate(obs.observed_at);
            const obsImgs = Array.isArray(obs.images) ? obs.images : [];
            const obsGalleryJson = JSON.stringify(obsImgs.map(img => ({
                url: img.image_path || img.thumbnail_path,
                thumb_url: img.thumbnail_path || img.image_path,
                title: `Bed ${obs.bed_number || ''} Monitor (${obsTime})`,
                subtitle: `${obs.observation_hour || 'Hourly Round'} - ${obsDate}`,
                category: 'Bed Monitor'
            }))).replace(/"/g, '&quot;');

            return `
                <article class="p-3.5 sm:p-4 rounded-2xl bg-white border border-[#BFDBFE] space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-8 h-8 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#1D4ED8] flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-bed-pulse"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-extrabold text-[#182026] cp-num">${escapeHtml(obs.observation_hour || 'Hourly Round')} &bull; Bed #${escapeHtml(obs.bed_number || 'Ward')}</div>
                                <div class="text-[11px] font-semibold text-[#5C6470] cp-num">${escapeHtml(obsDate)} at ${escapeHtml(obsTime)} &bull; ${escapeHtml(obs.recorded_by_name || 'Nurse')}</div>
                            </div>
                        </div>
                        <span class="cp-pill text-[10px] bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]">Vitals Check</span>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-1.5 text-center cp-num text-xs">
                        <div class="p-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC]">
                            <span class="text-[9px] font-bold uppercase text-[#5C6470] block">Pulse</span>
                            <span class="font-extrabold text-[#182026]">${obs.vital_pulse && obs.vital_pulse !== '-' ? escapeHtml(obs.vital_pulse) : '--'}</span>
                        </div>
                        <div class="p-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC]">
                            <span class="text-[9px] font-bold uppercase text-[#5C6470] block">BP</span>
                            <span class="font-extrabold text-[#182026]">${obs.vital_bp && obs.vital_bp !== '-' ? escapeHtml(obs.vital_bp) : '--'}</span>
                        </div>
                        <div class="p-1.5 rounded-lg bg-[#E7F5F1] border border-[#A7DFD2]">
                            <span class="text-[9px] font-bold uppercase text-[#0F6B58] block">SpO2</span>
                            <span class="font-extrabold text-[#0F6B58]">${obs.vital_spo2 && obs.vital_spo2 !== '-' ? escapeHtml(obs.vital_spo2) : '--'}</span>
                        </div>
                        <div class="p-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC]">
                            <span class="text-[9px] font-bold uppercase text-[#5C6470] block">Temp</span>
                            <span class="font-extrabold text-[#182026]">${obs.vital_temp && obs.vital_temp !== '-' ? escapeHtml(obs.vital_temp) : '--'}</span>
                        </div>
                        <div class="p-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] col-span-2 sm:col-span-1">
                            <span class="text-[9px] font-bold uppercase text-[#5C6470] block">Resp</span>
                            <span class="font-extrabold text-[#182026]">${obs.vital_resp && obs.vital_resp !== '-' ? escapeHtml(obs.vital_resp) : '--'}</span>
                        </div>
                    </div>

                    ${obs.notes ? `<div class="text-xs text-[#4B5563] bg-[#FAF7F2] p-2 rounded-xl border border-[#E2D9CC]"><strong class="text-[#182026]">Note:</strong> ${escapeHtml(obs.notes)}</div>` : ''}

                    ${obsImgs.length > 0 ? `
                        <div class="flex items-center gap-2 flex-wrap pt-0.5">
                            ${obsImgs.map((img, i) => `
                                <button type="button" onclick="openGalleryLightbox(${obsGalleryJson}, ${i})" class="w-16 h-12 rounded-lg overflow-hidden border border-[#E2D9CC] bg-[#FAF7F2] p-0.5 cursor-pointer hover:border-[#1D4ED8] transition">
                                    <img src="${img.thumbnail_path || img.image_path}" class="w-full h-full object-contain rounded">
                                </button>
                            `).join('')}
                        </div>
                    ` : ''}
                </article>
            `;
        } else {
            const f = ev.data;
            const titleStr = f.title || f.file_name || 'Medical Document';
            const dateStr = formatFullDate(f.file_date || f.formatted_date);
            const isPdf = (f.mime_type && f.mime_type.includes('pdf')) || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'));

            return `
                <article class="p-3.5 rounded-2xl bg-white border border-[#E2D9CC] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base shrink-0 overflow-hidden">
                            ${isPdf ? `<i class="fa-solid fa-file-pdf text-[#C81E1E]"></i>` : `<img src="${f.thumb_url || f.url}" alt="" class="w-full h-full object-cover">`}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58] bg-[#E7F5F1] px-2 py-0.5 rounded">${escapeHtml(f.category || 'Document')}</span>
                                <span class="cp-num text-[11px] font-semibold text-[#5C6470]">${dateStr}</span>
                            </div>
                            <div class="text-xs sm:text-sm font-extrabold text-[#182026] truncate mt-0.5">${escapeHtml(titleStr)}</div>
                        </div>
                    </div>
                    <button type="button" onclick="openLightbox('${f.url}', '${escapeHtml(titleStr)}', 'Uploaded ${dateStr}')" class="cp-btn cp-btn-secondary !min-h-[38px] !px-3 !text-xs shrink-0">
                        <i class="fa-solid fa-eye text-[#A8432A]"></i>
                        <span>View</span>
                    </button>
                </article>
            `;
        }
    }).join('');

    if (loadMoreEl) {
        if (filtered.length > timelineVisibleLimit) {
            loadMoreEl.classList.remove('hidden');
            loadMoreEl.innerHTML = `
                <button type="button" onclick="loadMoreChronologicalTimeline()" class="cp-btn cp-btn-secondary !min-h-[40px] !text-xs cp-num">
                    <i class="fa-solid fa-circle-chevron-down text-[#A8432A]"></i>
                    <span>Show More Timeline Events (${filtered.length - timelineVisibleLimit} remaining)</span>
                </button>
            `;
        } else {
            loadMoreEl.classList.add('hidden');
            loadMoreEl.innerHTML = '';
        }
    }
}

function updateClinicalCockpitRails(dossier) {
    if (!dossier) return;
    const appointments = Array.isArray(dossier.appointments) ? dossier.appointments : [];
    const observations = Array.isArray(dossier.bed_observations) ? dossier.bed_observations : [];
    const normalFiles = (Array.isArray(dossier.files) ? dossier.files : []).filter(f => {
        const cat = (f.category || '').toLowerCase();
        return cat !== 'admission monitor' && cat !== 'hourly bed monitor' && cat !== 'bed observation';
    });

    // Update Right Rail Counts
    const visitsEl = document.getElementById('rail-stat-visits');
    const filesEl = document.getElementById('rail-stat-files');
    const roundsEl = document.getElementById('rail-stat-rounds');
    if (visitsEl) visitsEl.textContent = appointments.length;
    if (filesEl) filesEl.textContent = normalFiles.length;
    if (roundsEl) roundsEl.textContent = observations.length;

    // Update Left Sticky Allergy Box if appointment records have allergies
    const recordedAllergies = [];
    appointments.forEach(a => {
        const al = String(a.allergies || '').trim();
        if (al && !['none', 'none reported', 'none recorded', 'nil', 'n/a', 'nkda', '-'].includes(al.toLowerCase()) && !recordedAllergies.includes(al)) {
            recordedAllergies.push(al);
        }
    });
    const allergyBox = document.getElementById('left-pane-allergy-box');
    const allergyText = document.getElementById('left-pane-allergy-text');
    if (allergyBox && allergyText && recordedAllergies.length > 0) {
        allergyBox.className = 'p-3 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E]';
        allergyText.className = 'text-xs font-extrabold mt-1 leading-snug text-[#7F1D1D]';
        allergyText.textContent = recordedAllergies.join(', ');
    }

    // Update Left Sticky Vitals Summary from latest observation
    if (observations.length > 0) {
        const lv = observations[0];
        const setEl = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setEl('lv-pulse', lv.vital_pulse && lv.vital_pulse !== '-' ? `${lv.vital_pulse} bpm` : '--');
        setEl('lv-bp', lv.vital_bp && lv.vital_bp !== '-' ? lv.vital_bp : '--');
        setEl('lv-spo2', lv.vital_spo2 && lv.vital_spo2 !== '-' ? lv.vital_spo2 : '--');
        setEl('lv-temp', lv.vital_temp && lv.vital_temp !== '-' ? lv.vital_temp : '--');
        setEl('lv-resp', lv.vital_resp && lv.vital_resp !== '-' ? lv.vital_resp : '');
        setEl('left-pane-vitals-time', `${lv.observed_date || ''} ${lv.observed_time_12h || ''}`.trim() || 'Recorded');
    }

    // Update Right Rail Active Clinical Snapshot (Latest Diagnosis & Rx)
    const rxBox = document.getElementById('right-rail-rx-list');
    if (rxBox) {
        const latestApptWithRx = appointments.find(a => (a.medicines && a.medicines.length) || (a.diagnoses && a.diagnoses.length));
        if (latestApptWithRx) {
            const diags = latestApptWithRx.diagnoses || [];
            const meds = latestApptWithRx.medicines || [];
            rxBox.innerHTML = `
                ${diags.length ? `
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block mb-1">Latest Diagnosis</span>
                        <div class="flex flex-wrap gap-1">
                            ${diags.map(d => `<span class="px-2 py-0.5 rounded-md bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-bold text-[11px]">${escapeHtml(d)}</span>`).join('')}
                        </div>
                    </div>
                ` : ''}
                ${meds.length ? `
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block mb-1">Recent Rx (${meds.length})</span>
                        <div class="space-y-1">
                            ${meds.slice(0, 3).map(m => `
                                <div class="px-2.5 py-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#182026] truncate">${escapeHtml(m.name)}</span>
                                    <span class="cp-mono cp-num text-[10px] font-semibold text-[#5C6470] shrink-0">${escapeHtml(m.dose || m.freq || '')}</span>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                ` : ''}
            `;
        } else {
            rxBox.innerHTML = `<div class="text-xs text-[#5C6470] font-medium py-1">No active diagnoses or prescriptions recorded yet.</div>`;
        }
    }

    // Update Right Rail Chart Brief / AI Summary
    const aiSummaryEl = document.getElementById('rail-ai-summary');
    if (aiSummaryEl) {
        const lastVisit = appointments[0];
        const summaryParts = [];
        if (lastVisit) {
            summaryParts.push(`Last consultation on <strong>${formatFullDate(lastVisit.date)}</strong> with <strong>${escapeHtml(formatDoctorName(lastVisit.doctor_name))}</strong> (${escapeHtml(lastVisit.status || 'Active')}).`);
        } else {
            summaryParts.push('No prior OPD consultations logged yet.');
        }
        if (observations.length > 0) {
            const lv = observations[0];
            summaryParts.push(`Latest bed vital: SpO2 <strong>${escapeHtml(lv.vital_spo2 || '--')}</strong>, BP <strong>${escapeHtml(lv.vital_bp || '--')}</strong>.`);
        }
        aiSummaryEl.innerHTML = summaryParts.join(' ');
    }
}

async function askPatientAICopilot(promptText) {
    if (window.BhoomaAI && typeof window.BhoomaAI.toggle === 'function') {
        window.BhoomaAI.toggle(true);
        if (window.BhoomaAI.dom && window.BhoomaAI.dom.input) {
            window.BhoomaAI.dom.input.value = promptText;
            if (typeof window.BhoomaAI.sendMessage === 'function') {
                window.BhoomaAI.sendMessage();
                return;
            }
        }
    }
    const aiSummaryEl = document.getElementById('rail-ai-summary');
    if (aiSummaryEl) {
        aiSummaryEl.innerHTML = `<div class="text-xs font-bold text-[#A8432A]">Querying BHOOMA Clinical AI...</div>`;
    }
    try {
        const res = await fetch('api/chatbot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'send_message', message: promptText })
        });
        const json = await res.json();
        const reply = json.reply || json.response || json.message || 'AI copilot response received.';
        if (aiSummaryEl) {
            aiSummaryEl.innerHTML = `<div class="text-xs text-[#182026] leading-relaxed">${escapeHtml(String(reply)).replace(/\n/g, '<br>')}</div>`;
        }
    } catch (err) {
        if (aiSummaryEl) {
            aiSummaryEl.textContent = 'BHOOMA AI service is currently offline. Showing local chart summary.';
        }
    }
}

// ========================================================
// 3. TOP BANNER COLLAPSIBLE CONTROLLER (UP/DOWN ARROW)
// ========================================================
function initTopBannerState() {
    // DEFAULT TO SMALL (COLLAPSED) VIEW
    const saved = localStorage.getItem('hms_profile_top_collapsed');
    // If not set, default to true (small view). Only expand if explicitly set to '0'
    const isCollapsed = (saved === null) ? true : (saved === '1');
    setTopBannerCollapsed(isCollapsed);
}

function toggleTopBannerCollapse() {
    const collapsedView = document.getElementById('top-banner-collapsed-view');
    const isCurrentlyCollapsed = collapsedView && !collapsedView.classList.contains('hidden');
    const newState = !isCurrentlyCollapsed; // true = collapse, false = expand
    setTopBannerCollapsed(newState);
    localStorage.setItem('hms_profile_top_collapsed', newState ? '1' : '0');
}

function setTopBannerCollapsed(collapsed) {
    const collapsedView = document.getElementById('top-banner-collapsed-view');
    const expandedView = document.getElementById('top-banner-expanded-view');
    const arrow = document.getElementById('top-banner-arrow');
    const banner = document.getElementById('top-identity-banner');

    if (!collapsedView || !expandedView) return;

    if (collapsed) {
        collapsedView.classList.remove('hidden');
        expandedView.classList.add('hidden');
        if (arrow) arrow.className = 'fa-solid fa-chevron-down text-xs';
        if (banner) banner.classList.add('shadow-2xs');
    } else {
        collapsedView.classList.add('hidden');
        expandedView.classList.remove('hidden');
        if (arrow) arrow.className = 'fa-solid fa-chevron-up text-xs';
        if (banner) banner.classList.remove('shadow-2xs');
    }
}

// Temperature Synchronizer (Supports both °F and °C simultaneously)
function syncHourlyTemp(source) {
    const fInput = document.getElementById('vital_temp_f');
    const cInput = document.getElementById('vital_temp_c');
    const hiddenInput = document.getElementById('vital_temp_hidden');
    if (!fInput || !cInput) return;

    let fVal = parseFloat(fInput.value);
    let cVal = parseFloat(cInput.value);

    if (source === 'f') {
        if (!isNaN(fVal)) {
            const calculatedC = ((fVal - 32) * 5 / 9).toFixed(1);
            cInput.value = calculatedC;
            if (hiddenInput) hiddenInput.value = `${fVal.toFixed(1)}°F (${calculatedC}°C)`;
        } else {
            cInput.value = '';
            if (hiddenInput) hiddenInput.value = '';
        }
    } else if (source === 'c') {
        if (!isNaN(cVal)) {
            const calculatedF = ((cVal * 9 / 5) + 32).toFixed(1);
            fInput.value = calculatedF;
            if (hiddenInput) hiddenInput.value = `${calculatedF}°F (${cVal.toFixed(1)}°C)`;
        } else {
            fInput.value = '';
            if (hiddenInput) hiddenInput.value = '';
        }
    }
}

// Bed Observation Monitor Photo Camera Preview (Full image without cut)
function previewBedObsPhoto(input) {
    const previewContainer = document.getElementById('bed-obs-photo-preview');
    const previewImg = document.getElementById('bed-obs-photo-img');
    const label = document.getElementById('obs-photo-label');

    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (label) label.textContent = `Photo: ${file.name.substring(0, 15)}...`;
        if (previewImg && previewContainer) {
            previewImg.src = URL.createObjectURL(file);
            previewContainer.classList.remove('hidden');
        }
    }
}

function clearBedObsPhoto() {
    const fileInput = document.getElementById('obs-photo-file');
    const previewContainer = document.getElementById('bed-obs-photo-preview');
    const previewImg = document.getElementById('bed-obs-photo-img');
    const label = document.getElementById('obs-photo-label');

    if (fileInput) fileInput.value = '';
    if (previewImg) previewImg.src = '';
    if (previewContainer) previewContainer.classList.add('hidden');
    if (label) label.textContent = 'Monitor Photo';
}

// ========================================================
// HOURLY BED OBSERVATIONS & MONITOR TIMELINE
// ========================================================
function renderHourlyObservationsTimeline(observations) {
    const container = document.getElementById('hourly-observations-timeline');
    const badge = document.getElementById('obs-count-badge');
    if (!container) return;

    const obsList = Array.isArray(observations) ? observations : [];
    if (badge) {
        badge.textContent = `${obsList.length} log${obsList.length === 1 ? '' : 's'} recorded`;
    }

    if (obsList.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC]">
                <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#1D4ED8] flex items-center justify-center text-lg mx-auto mb-2">
                    <i class="fa-solid fa-bed-pulse"></i>
                </div>
                <div class="text-xs font-extrabold text-[#182026]">No Bed Observations Recorded</div>
                <div class="text-[11px] text-[#5C6470] mt-0.5">Hourly rounds, vitals, and monitor snapshots will appear here.</div>
            </div>
        `;
        return;
    }

    let html = '';
    obsList.forEach((obs, index) => {
        const obsTime = obs.observed_time_12h || (obs.observed_at ? obs.observed_at.substring(11, 16) : '--');
        const obsDate = obs.observed_date || (obs.observed_at ? formatFullDate(obs.observed_at) : '--');
        const hasPulse = obs.vital_pulse && obs.vital_pulse !== '-';
        const hasBp = obs.vital_bp && obs.vital_bp !== '-';
        const hasSpo2 = obs.vital_spo2 && obs.vital_spo2 !== '-';
        const hasTemp = obs.vital_temp && obs.vital_temp !== '-';
        const hasResp = obs.vital_resp && obs.vital_resp !== '-';
        const obsImgs = Array.isArray(obs.images) ? obs.images : [];

        const obsGallery = obsImgs.map(img => ({
            id: img.id,
            url: img.image_path || img.thumbnail_path,
            thumb_url: img.thumbnail_path || img.image_path,
            title: img.title || `Bed Monitor Observation #${obs.id}`,
            subtitle: `Round: ${obs.observation_hour || 'Hourly Check'} - ${obsDate} at ${obsTime}`,
            category: 'Bed Monitor'
        }));
        const obsGalleryJson = JSON.stringify(obsGallery).replace(/"/g, '&quot;');

        html += `
            <div class="cp-card p-3.5 sm:p-4 border border-[#BFDBFE] space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-[#E2D9CC]">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="w-2.5 h-2.5 rounded-full ${index === 0 ? 'bg-[#0F6B58]' : 'bg-[#CBBFA9]'}"></span>
                        <strong class="text-xs sm:text-sm font-extrabold text-[#182026] cp-num">${escapeHtml(obs.observation_hour || 'Hourly Round')} &bull; Bed #${escapeHtml(obs.bed_number || 'General')}</strong>
                        <span class="cp-mono cp-num text-xs font-extrabold text-[#1D4ED8] bg-[#EFF6FF] px-2 py-0.5 rounded-lg border border-[#BFDBFE]">${escapeHtml(obsTime)}</span>
                        <span class="cp-num text-[11px] text-[#5C6470] font-semibold">${escapeHtml(obsDate)}</span>
                    </div>
                    <div class="text-[11px] text-[#5C6470] font-medium">
                        Recorded by: <span class="font-bold text-[#182026]">${escapeHtml(obs.recorded_by_name || 'Nurse / Staff')}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs cp-num">
                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                        <span class="text-[9px] font-extrabold uppercase text-[#5C6470] block">Pulse</span>
                        <span class="font-extrabold text-[#182026] text-sm">${hasPulse ? escapeHtml(obs.vital_pulse) + ' bpm' : '--'}</span>
                    </div>
                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                        <span class="text-[9px] font-extrabold uppercase text-[#5C6470] block">Blood Pressure</span>
                        <span class="font-extrabold text-[#182026] text-sm">${hasBp ? escapeHtml(obs.vital_bp) : '--'}</span>
                    </div>
                    <div class="bg-[#E7F5F1] rounded-xl p-2 border border-[#A7DFD2] text-center">
                        <span class="text-[9px] font-extrabold uppercase text-[#0F6B58] block">SpO2 Oxygen</span>
                        <span class="font-extrabold text-[#0F6B58] text-sm">${hasSpo2 ? escapeHtml(obs.vital_spo2) : '--'}</span>
                    </div>
                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                        <span class="text-[9px] font-extrabold uppercase text-[#5C6470] block">Temperature</span>
                        <span class="font-extrabold text-[#182026] text-sm">${hasTemp ? escapeHtml(obs.vital_temp) : '--'}</span>
                    </div>
                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center col-span-2 sm:col-span-1">
                        <span class="text-[9px] font-extrabold uppercase text-[#5C6470] block">Resp Rate</span>
                        <span class="font-extrabold text-[#182026] text-sm">${hasResp ? escapeHtml(obs.vital_resp) : '--'}</span>
                    </div>
                </div>

                ${obs.notes ? `
                    <div class="text-xs text-[#4B5563] bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC] font-medium">
                        <span class="font-extrabold text-[#182026]">Notes:</span> ${escapeHtml(obs.notes)}
                    </div>
                ` : ''}

                ${obsImgs.length > 0 ? `
                    <div class="pt-1">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-camera text-[#1D4ED8]"></i>
                            <span>Monitor Screen Snapshots (${obsImgs.length}):</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                            ${obsImgs.map((img, imgIdx) => `
                                <button type="button" onclick="openGalleryLightbox(${obsGalleryJson}, ${imgIdx})" class="relative group rounded-xl overflow-hidden border border-[#E2D9CC] bg-[#FAF7F2] p-1 h-44 sm:h-48 block w-full cursor-pointer hover:border-[#1D4ED8] transition">
                                    <img src="${img.thumbnail_path || img.image_path}" class="w-full h-full object-contain rounded-lg">
                                    <div class="absolute inset-0 bg-[#182026]/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                        <span class="px-3 py-1.5 rounded-xl bg-[#182026] text-white text-xs font-bold flex items-center gap-1.5 shadow-md">
                                            <i class="fa-solid fa-expand text-[#A7DFD2]"></i> Zoom Monitor
                                        </span>
                                    </div>
                                </button>
                            `).join('')}
                        </div>
                    </div>
                ` : ''}
            </div>
        `;
    });

    container.innerHTML = html;
}

// Handle Hourly Bed Observation Form Submission
async function handleHourlyObservationSubmit(event) {
    if (event) event.preventDefault();
    const form = document.getElementById('hourly-vitals-form');
    if (!form) return;

    const submitBtn = form.querySelector('button[type="submit"]');
    const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-hourglass-half mr-1"></i> Saving Round...';
    }

    try {
        const formData = new FormData(form);
        const res = await fetch('api/beds.php?action=add_observation', {
            method: 'POST',
            body: formData
        });

        const data = await res.json();
        if (data.status === 'success') {
            if (typeof showToast === 'function') {
                showToast("Hourly Observation Saved", data.message || "Observation recorded successfully.", "success");
            }
            form.reset();
            clearBedObsPhoto();
            const hourInput = document.getElementById('obs-hour-input');
            if (hourInput) {
                const now = new Date();
                let hours = now.getHours();
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? hours : 12;
                hourInput.value = `Hour ${String(hours).padStart(2, '0')} ${ampm}`;
            }
            loadPatientMasterData(false);
        } else {
            if (typeof showToast === 'function') {
                showToast("Observation Error", data.message || "Failed to save observation.", "error");
            }
        }
    } catch(err) {
        console.error("Error submitting observation:", err);
        if (typeof showToast === 'function') {
            showToast("Network Error", err.message || "Unable to save observation.", "error");
        }
    } finally {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origBtnHtml;
        }
    }
}

// Document Upload Title Quick Suggestions
function selectQuickDocTitle(title, category) {
    const titleInput = document.getElementById('quick-file-title');
    const catSelect = document.getElementById('quick-file-category');
    if (titleInput) {
        titleInput.value = title;
        titleInput.focus();
    }
    if (catSelect && category) {
        catSelect.value = category;
    }
}

// Standard Global Date Formatter: DD-MM-YYYY across the FULL PAGE
function formatFullDate(dateStr) {
    if (!dateStr) return '-';
    const s = String(dateStr).trim();
    if (/^\d{2}-\d{2}-\d{4}$/.test(s)) return s;
    const parts = s.split('T')[0].split('-');
    if (parts.length === 3 && parts[0].length === 4) {
        return `${parts[2]}-${parts[1]}-${parts[0]}`;
    }
    try {
        const d = new Date(s);
        if (isNaN(d.getTime())) return dateStr;
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        return `${day}-${month}-${year}`;
    } catch(e) {
        return dateStr;
    }
}

// ========================================================
// 4. TODAY'S VISIT & LIVE TOKEN DESK (WITH DIAGNOSIS DEACTIVATION)
// ========================================================
let tokenCheckDebounceTimers = {};
let activeDoctorsList = [];

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function formatDoctorName(name) {
    if (!name) return 'Attending Doctor';
    const cleaned = String(name).replace(/^Dr\.?\s*/i, '').trim();
    return 'Dr. ' + cleaned;
}

function formatHighlightDate(dateStr) {
    if (!dateStr) return '';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    } catch(e) {
        return dateStr;
    }
}

function playCheckinBeep() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(660, ctx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.12);
        gain.gain.setValueAtTime(0.2, ctx.currentTime);
        gain.gain.linearRampToValueAtTime(0.01, ctx.currentTime + 0.16);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.16);
    } catch(e) {}
}

function updateTopTokenElements(hasToken, tokenVal, isDiagnosedToday = false) {
    const topBadgePill = document.getElementById('top-token-badge-pill');
    const topBadgeText = document.getElementById('top-token-badge-text');
    const collapsedBadge = document.getElementById('top-collapsed-token-badge');
    const topBtnWrapper = document.getElementById('top-token-button-wrapper');
    const hubTileDesc = document.getElementById('hub-tile-token-desc');
    const hubTileAction = document.getElementById('hub-tile-token-action');
    const leftPaneTokenBadge = document.getElementById('left-pane-token-badge');
    const leftPaneTokenText = document.getElementById('left-pane-token-text');
    const rightRailTokenWrapper = document.getElementById('right-rail-token-wrapper');

    const collapsedActionWrapper = document.getElementById('top-collapsed-action-buttons');
    const isAdmittedFlag = <?= $isAdmitted ? 'true' : 'false' ?>;

    // Case A: Patient went through diagnosis today -> Token is deactivated for today
    if (isDiagnosedToday) {
        if (topBadgePill) {
            topBadgePill.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]';
        }
        if (topBadgeText) topBadgeText.textContent = "Diagnosis Done Today";
        if (leftPaneTokenBadge) {
            leftPaneTokenBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-[#A8432A] text-white cp-num';
        }
        if (leftPaneTokenText) leftPaneTokenText.textContent = "Diagnosed Today";
        if (collapsedBadge) {
            collapsedBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]';
            collapsedBadge.textContent = "Diagnosis Done";
        }
        if (topBtnWrapper) {
            topBtnWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-medical-file')" class="cp-btn cp-btn-primary w-full !min-h-[44px] !text-xs">
                    <i class="fa-solid fa-clipboard-check"></i>
                    <span>Diagnosis Done</span>
                </button>
            `;
        }
        if (rightRailTokenWrapper) {
            rightRailTokenWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-medical-file')" class="cp-btn cp-btn-primary w-full justify-between !min-h-[44px] !text-xs">
                    <span class="flex items-center gap-2"><i class="fa-solid fa-clipboard-check"></i> View Case Sheet</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            `;
        }
        if (collapsedActionWrapper) {
            collapsedActionWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-medical-file')" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs">
                    <i class="fa-solid fa-clipboard-check text-xs"></i>
                    <span>Diagnosed</span>
                </button>
                ${isAdmittedFlag ? `
                <button type="button" onclick="openSection('section-bed-rounds')" class="cp-btn cp-btn-ink !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs">
                    <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                    <span>Round</span>
                </button>
                ` : ''}
            `;
        }
        if (hubTileDesc) hubTileDesc.textContent = "Today's consultation & diagnosis completed. Token closed.";
        if (hubTileAction) hubTileAction.textContent = "View Case Sheet";
        return;
    }

    // Case B: Active Queue Token for today
    if (hasToken && tokenVal > 0) {
        if (topBadgePill) {
            topBadgePill.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cp-num';
        }
        if (topBadgeText) topBadgeText.textContent = `Today's Token #${tokenVal}`;
        if (leftPaneTokenBadge) {
            leftPaneTokenBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-[#0F6B58] text-white cp-num';
        }
        if (leftPaneTokenText) leftPaneTokenText.textContent = `Token #${tokenVal}`;
        if (collapsedBadge) {
            collapsedBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cp-num';
            collapsedBadge.textContent = `Token #${tokenVal}`;
        }
        if (topBtnWrapper) {
            topBtnWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-today-visit')" class="cp-btn cp-btn-pine w-full !min-h-[44px] !text-xs cp-num">
                    <i class="fa-solid fa-ticket"></i>
                    <span>Token #${tokenVal} Active</span>
                </button>
            `;
        }
        if (rightRailTokenWrapper) {
            rightRailTokenWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-today-visit')" class="cp-btn cp-btn-pine w-full justify-between !min-h-[44px] !text-xs cp-num">
                    <span class="flex items-center gap-2"><i class="fa-solid fa-ticket"></i> Manage Token #${tokenVal}</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            `;
        }
        if (collapsedActionWrapper) {
            collapsedActionWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-today-visit')" class="cp-btn cp-btn-pine !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs cp-num">
                    <i class="fa-solid fa-ticket text-xs"></i>
                    <span>Token #${tokenVal}</span>
                </button>
                ${isAdmittedFlag ? `
                <button type="button" onclick="openSection('section-bed-rounds')" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs">
                    <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                    <span>Round</span>
                </button>
                ` : ''}
            `;
        }
        if (hubTileDesc) hubTileDesc.textContent = `Active Token #${tokenVal} in Live Queue`;
        if (hubTileAction) hubTileAction.textContent = 'View Queue';
    } 
    // Case C: No token / Outpatient
    else {
        if (topBadgePill) {
            topBadgePill.classList.add('hidden');
            topBadgePill.classList.remove('inline-flex');
        }
        if (leftPaneTokenBadge) {
            leftPaneTokenBadge.classList.add('hidden');
            leftPaneTokenBadge.classList.remove('inline-flex');
        }
        if (collapsedBadge) {
            collapsedBadge.classList.add('hidden');
        }
        if (topBtnWrapper) {
            topBtnWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-today-visit'); focusTokenInput();" class="cp-btn cp-btn-ink w-full !min-h-[44px] !text-xs">
                    <i class="fa-solid fa-ticket text-[#FCD34D]"></i>
                    <span>+ Assign Token</span>
                </button>
            `;
        }
        if (rightRailTokenWrapper) {
            rightRailTokenWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-today-visit'); focusTokenInput();" class="cp-btn cp-btn-primary w-full justify-between !min-h-[44px] !text-xs">
                    <span class="flex items-center gap-2"><i class="fa-solid fa-ticket"></i> + Assign OPD Token</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            `;
        }
        if (collapsedActionWrapper) {
            collapsedActionWrapper.innerHTML = `
                <button type="button" onclick="openSection('section-today-visit'); focusTokenInput();" class="cp-btn cp-btn-ink !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs">
                    <i class="fa-solid fa-ticket text-[#FCD34D] text-xs"></i>
                    <span>+ Token</span>
                </button>
                ${isAdmittedFlag ? `
                <button type="button" onclick="openSection('section-bed-rounds')" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[36px] !px-3 !text-xs">
                    <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                    <span>Round</span>
                </button>
                ` : ''}
            `;
        }
        if (hubTileDesc) hubTileDesc.textContent = 'Assign walk-in token or book consultation slot';
        if (hubTileAction) hubTileAction.textContent = 'Assign Token';
    }
}

function focusTokenInput() {
    setTimeout(() => {
        const inp = document.querySelector('#section-today-visit input[type="number"]') || document.getElementById('inline-walkin-doc');
        if (inp) {
            inp.focus();
            if (inp.select) inp.select();
        }
    }, 200);
}

function toggleEditTokenBox(apptId) {
    const box = document.getElementById(`edit-token-box-${apptId}`);
    if (box) {
        box.classList.toggle('hidden');
        const input = document.getElementById(`manual-token-${apptId}`);
        if (!box.classList.contains('hidden') && input) {
            input.focus();
            input.select();
        }
    }
}

async function getDoctorsList() {
    if (activeDoctorsList && activeDoctorsList.length) return activeDoctorsList;
    try {
        const res = await fetch('api/booking.php?action=get_all_doctors_with_schedules');
        const data = await res.json();
        if (data.status === 'success' && data.doctors) {
            activeDoctorsList = data.doctors;
        }
    } catch(e) {}
    return activeDoctorsList;
}

// Live Token Collision Validation for existing appointment
async function liveCheckToken(apptId, doctorId, val) {
    const tokenVal = parseInt(val);
    const feedback = document.getElementById(`token-feedback-${apptId}`);
    const input = document.getElementById(`manual-token-${apptId}`);
    const btn = document.getElementById(`btn-assign-token-${apptId}`);

    if (tokenCheckDebounceTimers[`token_${apptId}`]) {
        clearTimeout(tokenCheckDebounceTimers[`token_${apptId}`]);
    }

    if (!val || isNaN(tokenVal) || tokenVal <= 0) {
        if (feedback) {
            feedback.innerHTML = '<i class="fa-solid fa-keyboard text-[#5C6470]"></i> Please type token number to check availability';
            feedback.className = 'text-xs font-bold text-[#5C6470] pt-2 border-t border-[#E2D9CC] flex items-center gap-1.5';
        }
        if (input) {
            input.classList.remove('!border-[#C81E1E]', '!border-[#0F6B58]', '!bg-[#FEE2E2]', '!bg-[#E7F5F1]');
        }
        if (btn) {
            btn.disabled = true;
            btn.className = 'cp-btn w-full !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed';
        }
        return;
    }

    if (feedback) {
        feedback.innerHTML = `<i class="fa-solid fa-hourglass-half text-[#A8432A]"></i> Checking Token #${tokenVal}...`;
        feedback.className = 'text-xs font-bold text-[#A8432A] pt-2 border-t border-[#E2D9CC] flex items-center gap-1.5 cp-num';
    }

    tokenCheckDebounceTimers[`token_${apptId}`] = setTimeout(async () => {
        try {
            const today = new Date().toISOString().split('T')[0];
            const url = `api/booking.php?action=check_token&doctor_id=${encodeURIComponent(doctorId)}&date=${today}&token_number=${tokenVal}&exclude_appointment_id=${apptId}`;
            const res = await fetch(url);
            const data = await res.json();

            if (data.status === 'success' && data.is_available) {
                if (feedback) {
                    feedback.innerHTML = `<i class="fa-solid fa-circle-check text-[#0F6B58]"></i> <span class="text-[#0F6B58] font-bold">Token #${tokenVal} is Available</span>`;
                    feedback.className = 'text-xs font-bold text-[#0F6B58] pt-2 border-t border-[#A7DFD2] flex items-center gap-1.5 cp-num';
                }
                if (input) {
                    input.classList.remove('!border-[#C81E1E]', '!bg-[#FEE2E2]');
                    input.classList.add('!border-[#0F6B58]', '!bg-[#E7F5F1]');
                }
                if (btn) {
                    btn.disabled = false;
                    btn.className = 'cp-btn cp-btn-pine w-full !min-h-[44px]';
                }
            } else {
                const warnMsg = data.message || `Token #${tokenVal} is already assigned today!`;
                if (feedback) {
                    feedback.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-[#C81E1E]"></i> <span class="text-[#C81E1E] font-bold">${warnMsg}</span>`;
                    feedback.className = 'text-xs font-bold text-[#C81E1E] pt-2 border-t border-[#FCA5A5] flex items-center gap-1.5 cp-num';
                }
                if (input) {
                    input.classList.remove('!border-[#0F6B58]', '!bg-[#E7F5F1]');
                    input.classList.add('!border-[#C81E1E]', '!bg-[#FEE2E2]');
                }
                if (btn) {
                    btn.disabled = true;
                    btn.className = 'cp-btn w-full !min-h-[44px] bg-[#FEE2E2] text-[#C81E1E] cursor-not-allowed';
                }
            }
        } catch (e) {
            console.error('Error checking token:', e);
        }
    }, 200);
}

function onInlineDocChange(docId) {
    const tokenInput = document.getElementById('inline-walkin-token');
    if (tokenInput && tokenInput.value) {
        liveCheckWalkinToken(tokenInput.value);
    }
}

// Live Token Collision Validation for walk-in appointment
async function liveCheckWalkinToken(val) {
    const docSelect = document.getElementById('inline-walkin-doc');
    const doctorId = docSelect ? docSelect.value : '';
    const feedback = document.getElementById('inline-walkin-token-feedback');
    const input = document.getElementById('inline-walkin-token');
    const btn = document.getElementById('btn-submit-inline-walkin');
    const tokenVal = parseInt(val);

    if (tokenCheckDebounceTimers['inline_walkin']) {
        clearTimeout(tokenCheckDebounceTimers['inline_walkin']);
    }

    if (!doctorId) {
        if (feedback) {
            feedback.innerHTML = '<i class="fa-solid fa-user-doctor text-[#B45309]"></i> Please choose a consulting doctor first';
            feedback.className = 'text-xs font-bold text-[#B45309] pt-2 border-t border-[#FCD34D] flex items-center gap-1.5';
        }
        if (btn) {
            btn.disabled = true;
            btn.className = 'cp-btn w-full !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed';
        }
        return;
    }

    if (!val || isNaN(tokenVal) || tokenVal <= 0) {
        if (feedback) {
            feedback.innerHTML = '<i class="fa-solid fa-keyboard text-[#5C6470]"></i> Please type token number to check availability';
            feedback.className = 'text-xs font-bold text-[#5C6470] pt-2 border-t border-[#E2D9CC] flex items-center gap-1.5';
        }
        if (input) {
            input.classList.remove('!border-[#C81E1E]', '!border-[#0F6B58]', '!bg-[#FEE2E2]', '!bg-[#E7F5F1]');
        }
        if (btn) {
            btn.disabled = true;
            btn.className = 'cp-btn w-full !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed';
        }
        return;
    }

    if (feedback) {
        feedback.innerHTML = `<i class="fa-solid fa-hourglass-half text-[#A8432A]"></i> Checking Token #${tokenVal}...`;
        feedback.className = 'text-xs font-bold text-[#A8432A] pt-2 border-t border-[#E2D9CC] flex items-center gap-1.5 cp-num';
    }

    tokenCheckDebounceTimers['inline_walkin'] = setTimeout(async () => {
        try {
            const today = new Date().toISOString().split('T')[0];
            const url = `api/booking.php?action=check_token&doctor_id=${encodeURIComponent(doctorId)}&date=${today}&token_number=${tokenVal}`;
            const res = await fetch(url);
            const data = await res.json();

            if (data.status === 'success' && data.is_available) {
                if (feedback) {
                    feedback.innerHTML = `<i class="fa-solid fa-circle-check text-[#0F6B58]"></i> <span class="text-[#0F6B58] font-bold">Token #${tokenVal} is Available</span>`;
                    feedback.className = 'text-xs font-bold text-[#0F6B58] pt-2 border-t border-[#A7DFD2] flex items-center gap-1.5 cp-num';
                }
                if (input) {
                    input.classList.remove('!border-[#C81E1E]', '!bg-[#FEE2E2]');
                    input.classList.add('!border-[#0F6B58]', '!bg-[#E7F5F1]');
                }
                if (btn) {
                    btn.disabled = false;
                    btn.className = 'cp-btn cp-btn-primary w-full !min-h-[44px]';
                }
            } else {
                const warnMsg = data.message || `Token #${tokenVal} is already assigned today!`;
                if (feedback) {
                    feedback.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-[#C81E1E]"></i> <span class="text-[#C81E1E] font-bold">${warnMsg}</span>`;
                    feedback.className = 'text-xs font-bold text-[#C81E1E] pt-2 border-t border-[#FCA5A5] flex items-center gap-1.5 cp-num';
                }
                if (input) {
                    input.classList.remove('!border-[#0F6B58]', '!bg-[#E7F5F1]');
                    input.classList.add('!border-[#C81E1E]', '!bg-[#FEE2E2]');
                }
                if (btn) {
                    btn.disabled = true;
                    btn.className = 'cp-btn w-full !min-h-[44px] bg-[#FEE2E2] text-[#C81E1E] cursor-not-allowed';
                }
            }
        } catch (e) {
            console.error('Error checking walkin token:', e);
        }
    }, 200);
}

// Assign Token to an existing appointment (check-in / reassign)
async function assignTokenForToday(appointmentId) {
    const input = document.getElementById(`manual-token-${appointmentId}`);
    const customToken = input ? parseInt(input.value) : 0;
    const btn = document.getElementById(`btn-assign-token-${appointmentId}`);

    if (!customToken || isNaN(customToken) || customToken <= 0) {
        showToast('Invalid Token', 'Please enter a valid token number.', 'error');
        if (input) input.focus();
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-hourglass-half mr-1"></i> <span>Assigning Token...</span>';
    }

    try {
        const payload = { 
            appointment_id: appointmentId,
            token_number: customToken
        };

        const res = await fetch('api/booking.php?action=assign_token', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.status === 'success') {
            playCheckinBeep();
            showToast('Token Assigned', data.message || `Token #${customToken} assigned successfully!`, 'success');
            await loadPatientMasterData();
        } else {
            showToast('Token Error', data.message || 'Failed to assign token.', 'error');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-ticket text-sm mr-1"></i> <span>Assign Token &amp; Check-In</span>';
            }
        }
    } catch (err) {
        showToast('Network Error', 'Unable to assign token. Please retry.', 'error');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-ticket text-sm mr-1"></i> <span>Assign Token &amp; Check-In</span>';
        }
    }
}

// Create Walk-in Consultation with typed token
async function submitInlineWalkin() {
    const docSelect = document.getElementById('inline-walkin-doc');
    const docId = docSelect ? docSelect.value : '';
    const typeSelect = document.getElementById('inline-walkin-type');
    const type = typeSelect ? typeSelect.value : 'General Consultation';
    const symptomsInput = document.getElementById('inline-walkin-symptoms');
    const symptoms = symptomsInput && symptomsInput.value.trim() ? symptomsInput.value.trim() : 'Walk-in consultation';
    const tokenInput = document.getElementById('inline-walkin-token');
    const customToken = tokenInput ? parseInt(tokenInput.value) : 0;
    const btn = document.getElementById('btn-submit-inline-walkin');

    if (!docId) {
        showToast('Doctor Required', 'Please select a consulting doctor.', 'error');
        if (docSelect) docSelect.focus();
        return;
    }

    if (!customToken || isNaN(customToken) || customToken <= 0) {
        showToast('Invalid Token', 'Please type a valid token number given on patient slip.', 'error');
        if (tokenInput) tokenInput.focus();
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-hourglass-half mr-1"></i> <span>Assigning Token...</span>';
    }

    try {
        const payload = {
            patient_id: currentPatientId,
            doctor_id: docId,
            type: type,
            symptoms: symptoms,
            token_number: customToken
        };

        const res = await fetch('api/booking.php?action=create_walkin', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.status === 'success') {
            playCheckinBeep();
            showToast('Walk-In Checked In', data.message || `Token #${customToken} assigned & patient checked in!`, 'success');
            await loadPatientMasterData();
        } else {
            showToast('Check-In Failed', data.message || 'Failed to create walk-in appointment.', 'error');
        }
    } catch(e) {
        showToast('Network Error', 'Network error creating walk-in appointment.', 'error');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-ticket text-sm mr-1"></i> <span>Book Appointment &amp; Assign Token</span>';
        }
    }
}

// RENDER TODAY'S VISIT PANEL (CASE 1, CASE 2, CASE 3, AND DIAGNOSIS COMPLETED)
function renderTodayVisitPanel(data) {
    const container = document.getElementById('today-visit-container');
    if (!container) return;

    if (data && data.status === 'success' && data.has_booking && data.bookings && data.bookings.length > 0) {
        const todayAppt = data.bookings[0];
        const docName = todayAppt.doctor_name || 'Attending Physician';
        const deptName = todayAppt.doctor_specialties || todayAppt.dept || 'General Medicine';
        const apptCode = todayAppt.appointment_code || (todayAppt.id ? ('APP-' + String(todayAppt.id).padStart(4, '0')) : '');
        const tokenVal = parseInt(todayAppt.token_number || 0);
        const hasToken = tokenVal > 0;

        // CHECK IF PATIENT WENT THROUGH DIAGNOSIS TODAY
        const diagCount = parseInt(todayAppt.diagnoses_count || 0);
        const stageNum = parseInt(todayAppt.stage || 0);
        const statusStr = String(todayAppt.status || '').toLowerCase();
        const hasDiagnosisToday = (diagCount > 0) || (stageNum >= 5) || statusStr.includes('discharged') || statusStr.includes('completed');

        if (hasDiagnosisToday) {
            updateTopTokenElements(false, 0, true);
            renderDiagnosisCompletedTodayCard(todayAppt);
            renderUpcomingOnlineBookings(data.all_online_bookings || [], data.today || new Date().toISOString().split('T')[0]);
            return;
        }

        updateTopTokenElements(hasToken, tokenVal, false);

        // CASE 1: PATIENT ALREADY HAS AN ACTIVE TOKEN TODAY
        if (hasToken) {
            const stageColors = {
                1: 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]',
                2: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]',
                3: 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE]',
                4: 'bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]',
                5: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]'
            };
            const stageColor = stageColors[todayAppt.stage] || 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]';
            const stageLabel = todayAppt.stage_label || todayAppt.status || 'Active in Queue';

            container.innerHTML = `
                <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl p-4 sm:p-6 text-[#182026] space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-[#E2D9CC]">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="cp-pill text-xs uppercase tracking-wider ${stageColor} border cp-num">
                                <span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span>
                                <span>Stage ${todayAppt.stage || 1}: ${escapeHtml(stageLabel)}</span>
                            </span>
                            ${apptCode ? `<span class="cp-mono cp-num text-xs font-extrabold text-[#182026] bg-white px-2.5 py-1 rounded-lg border border-[#E2D9CC]">${escapeHtml(apptCode)}</span>` : ''}
                        </div>
                        <span class="cp-mono cp-num text-xs font-bold text-[#4B5563] bg-white px-3 py-1 rounded-lg border border-[#E2D9CC]">
                            Slot: ${escapeHtml(todayAppt.slot || 'Today')}
                        </span>
                    </div>

                    <!-- Token Display Box -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E2D9CC] flex items-center justify-between gap-3">
                        <div>
                            <span class="text-[10px] uppercase font-extrabold text-[#5C6470] block tracking-wider">Queue Token Number</span>
                            <div class="cp-mono cp-num text-3xl sm:text-5xl font-extrabold text-[#182026] tracking-tight mt-1">
                                TOKEN #${String(tokenVal).padStart(2, '0')}
                            </div>
                            ${apptCode ? `<div class="cp-mono cp-num text-xs font-bold text-[#A8432A] mt-1">Application ID: <strong>${escapeHtml(apptCode)}</strong></div>` : ''}
                        </div>
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center text-2xl sm:text-3xl shrink-0">
                            <i class="fa-solid fa-ticket"></i>
                        </div>
                    </div>

                    <!-- Details Box -->
                    <div class="text-xs text-[#4B5563] space-y-2 bg-white rounded-2xl p-4 border border-[#E2D9CC]">
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-[#5C6470] font-medium">Consulting Doctor:</span>
                            <strong class="text-[#182026] font-extrabold text-sm">${escapeHtml(formatDoctorName(docName))}</strong>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-[#5C6470] font-medium">Specialty:</span>
                            <span class="font-bold text-[#182026]">${escapeHtml(deptName)}</span>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-[#5C6470] font-medium">Queue Status:</span>
                            <span class="cp-num font-extrabold text-[#0F6B58] bg-[#E7F5F1] px-2.5 py-0.5 rounded-lg border border-[#A7DFD2]">${escapeHtml(todayAppt.status)} (Stage ${todayAppt.stage || 1})</span>
                        </div>
                        ${todayAppt.booking_ref ? `
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-[#5C6470] font-medium">Booking Ref:</span>
                            <span class="cp-mono cp-num font-bold text-[#A8432A]">${escapeHtml(todayAppt.booking_ref)}</span>
                        </div>` : ''}
                        ${todayAppt.symptoms ? `
                        <div class="flex justify-between items-center gap-2 pt-1.5 border-t border-[#E2D9CC]">
                            <span class="text-[#5C6470] font-medium">Chief Symptoms:</span>
                            <span class="font-semibold text-[#182026] text-right">${escapeHtml(todayAppt.symptoms)}</span>
                        </div>` : ''}
                    </div>

                    <!-- Action Controls -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                        <a href="queue.php" class="cp-btn cp-btn-ink !min-h-[44px] !text-xs">
                            <i class="fa-solid fa-bars-staggered text-[#FCD34D]"></i>
                            <span>Track in Live Pipeline</span>
                        </a>
                        <button type="button" onclick="toggleEditTokenBox(${todayAppt.id})" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
                            <i class="fa-solid fa-pen-to-square text-[#A8432A]"></i>
                            <span>Change / Reassign Token</span>
                        </button>
                    </div>

                    <!-- Collapsible Change Token Form with Live Check -->
                    <div id="edit-token-box-${todayAppt.id}" class="hidden bg-white border border-[#CBBFA9] rounded-2xl p-4 space-y-3 mt-2">
                        <div class="text-xs font-extrabold text-[#182026] flex items-center gap-1.5">
                            <i class="fa-solid fa-keyboard text-[#A8432A]"></i>
                            <span>Type New Token Number:</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-[#5C6470] text-xl">#</span>
                            <input 
                                type="number" 
                                id="manual-token-${todayAppt.id}" 
                                min="1" 
                                placeholder="Type #" 
                                value="${tokenVal}" 
                                oninput="liveCheckToken(${todayAppt.id}, '${todayAppt.doctor_id}', this.value)"
                                class="cp-input cp-mono cp-num text-center !text-xl font-extrabold" 
                                autocomplete="off"
                            />
                        </div>
                        <div id="token-feedback-${todayAppt.id}" class="text-[11px] font-bold text-[#5C6470] pt-2 border-t border-[#E2D9CC] flex items-center gap-1 cp-num">
                            Current Token #${tokenVal} assigned. Type a new number to check live availability.
                        </div>
                        <button onclick="assignTokenForToday(${todayAppt.id})" id="btn-assign-token-${todayAppt.id}" class="cp-btn cp-btn-primary w-full !min-h-[44px]">
                            <i class="fa-solid fa-check"></i>
                            <span>Update Token</span>
                        </button>
                    </div>
                </div>
            `;
        }
        // CASE 2: ONLINE / PRIOR BOOKING FOUND FOR TODAY WITHOUT TOKEN
        else {
            container.innerHTML = `
                <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl p-4 sm:p-6 text-[#182026] space-y-4">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="cp-pill text-xs uppercase tracking-wider text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2]">
                                <span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span> Online Booking Ready for Check-in
                            </span>
                            ${apptCode ? `<span class="cp-mono cp-num text-xs font-extrabold text-[#182026] bg-white px-2.5 py-1 rounded-lg border border-[#E2D9CC]">${escapeHtml(apptCode)}</span>` : ''}
                        </div>
                        <span class="cp-mono cp-num text-xs font-extrabold text-[#A8432A] bg-[#FCEEE9] px-3 py-1 rounded-lg border border-[#F2C9BE]">
                            Slot: ${escapeHtml(todayAppt.slot || '--')}
                        </span>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-4 border border-[#E2D9CC] space-y-1.5">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="font-extrabold text-base text-[#182026]">${escapeHtml(formatDoctorName(docName))}</div>
                            ${apptCode ? `<span class="cp-mono cp-num text-xs font-bold px-2 py-0.5 rounded bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]">${escapeHtml(apptCode)}</span>` : ''}
                        </div>
                        <div class="text-xs text-[#4B5563] font-semibold">${escapeHtml(deptName)} &bull; ${escapeHtml(todayAppt.type || 'Consultation')}</div>
                        ${todayAppt.booking_ref ? `<div class="text-xs cp-mono cp-num text-[#5C6470] mt-1">Booking Ref: <strong class="text-[#A8432A]">${escapeHtml(todayAppt.booking_ref)}</strong></div>` : ''}
                        ${todayAppt.symptoms ? `<div class="text-xs text-[#4B5563] mt-1"><span class="font-bold text-[#182026]">Symptoms:</span> ${escapeHtml(todayAppt.symptoms)}</div>` : ''}
                    </div>

                    <div class="bg-white border border-[#CBBFA9] rounded-2xl p-4 space-y-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <label for="manual-token-${todayAppt.id}" class="text-xs font-extrabold uppercase tracking-wider text-[#182026] block">
                                    <i class="fa-solid fa-keyboard text-[#A8432A] mr-1"></i> Give Token by Typing: <span class="text-[#C81E1E]">*</span>
                                </label>
                                <span class="text-[11px] text-[#5C6470] font-medium">Type token number given on patient slip</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="text-lg font-extrabold text-[#A8432A]">#</span>
                                <input 
                                    type="number" 
                                    id="manual-token-${todayAppt.id}" 
                                    min="1" 
                                    placeholder="Type #" 
                                    value="${todayAppt.suggested_token || ''}" 
                                    oninput="liveCheckToken(${todayAppt.id}, '${todayAppt.doctor_id}', this.value)"
                                    class="cp-input cp-mono cp-num !w-28 text-center !text-2xl font-extrabold" 
                                    autocomplete="off"
                                />
                            </div>
                        </div>
                        <div id="token-feedback-${todayAppt.id}" class="text-xs font-bold text-[#5C6470] pt-2 border-t border-[#E2D9CC] flex items-center gap-1.5">
                            <i class="fa-solid fa-keyboard text-[#5C6470]"></i> Please type token number to check availability
                        </div>
                    </div>

                    <div>
                        <button onclick="assignTokenForToday(${todayAppt.id})" id="btn-assign-token-${todayAppt.id}" disabled class="cp-btn w-full !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed">
                            <i class="fa-solid fa-ticket-simple text-sm"></i>
                            <span>Assign Token &amp; Check-In</span>
                        </button>
                    </div>
                </div>
            `;

            if (todayAppt.suggested_token) {
                liveCheckToken(todayAppt.id, todayAppt.doctor_id, todayAppt.suggested_token);
            }
        }
    } else {
        // CASE 3: NO APPOINTMENT BOOKED FOR TODAY -> DIRECT WALKIN BOOKING
        updateTopTokenElements(false, 0);

        container.innerHTML = `
            <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl p-4 sm:p-6 text-[#182026] space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <span class="cp-pill text-xs uppercase tracking-wider bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
                        Walk-in Patient &bull; No Prior Booking
                    </span>
                    <span class="text-xs font-bold text-[#5C6470]">Today's OPD</span>
                </div>

                <div class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Select Consulting Doctor <span class="text-[#C81E1E]">*</span></label>
                        <select id="inline-walkin-doc" onchange="onInlineDocChange(this.value)" class="cp-input !text-xs font-semibold">
                            <option value="">Loading doctors...</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Visit Type</label>
                            <select id="inline-walkin-type" class="cp-input !text-xs font-semibold">
                                <option value="General Consultation" selected>General Consultation</option>
                                <option value="Emergency OPD">Emergency OPD</option>
                                <option value="Follow-up Consultation">Follow-up Consultation</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#4B5563] mb-1">Symptoms / Reason</label>
                            <input type="text" id="inline-walkin-symptoms" placeholder="e.g. Fever, body ache, regular consultation" class="cp-input !text-xs font-medium" />
                        </div>
                    </div>

                    <div class="bg-white border border-[#CBBFA9] rounded-2xl p-4 space-y-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <label for="inline-walkin-token" class="text-xs font-extrabold uppercase tracking-wider text-[#182026] block">
                                    <i class="fa-solid fa-keyboard text-[#A8432A] mr-1"></i> Give Token by Typing: <span class="text-[#C81E1E]">*</span>
                                </label>
                                <span class="text-[11px] text-[#5C6470] font-medium">Type token number given on patient slip</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="text-lg font-extrabold text-[#A8432A]">#</span>
                                <input 
                                    type="number" 
                                    id="inline-walkin-token" 
                                    min="1" 
                                    placeholder="Type #" 
                                    value="${(data && data.default_suggested_token) ? data.default_suggested_token : ''}" 
                                    oninput="liveCheckWalkinToken(this.value)"
                                    class="cp-input cp-mono cp-num !w-28 text-center !text-2xl font-extrabold" 
                                    autocomplete="off"
                                />
                            </div>
                        </div>
                        <div id="inline-walkin-token-feedback" class="text-xs font-bold text-[#5C6470] pt-2 border-t border-[#E2D9CC] flex items-center gap-1.5">
                            <i class="fa-solid fa-keyboard text-[#5C6470]"></i> Please choose a consulting doctor first
                        </div>
                    </div>

                    <button onclick="submitInlineWalkin()" id="btn-submit-inline-walkin" disabled class="cp-btn w-full !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed">
                        <i class="fa-solid fa-ticket-simple text-sm"></i>
                        <span>Book Appointment &amp; Assign Token</span>
                    </button>
                </div>
            </div>
        `;

        getDoctorsList().then(docs => {
            const sel = document.getElementById('inline-walkin-doc');
            if (sel) {
                sel.innerHTML = '<option value="">-- Choose Consulting Doctor --</option>';
                docs.forEach(d => {
                    const depts = d.department_name || (d.categories && d.categories.length ? d.categories.join(', ') : '');
                    sel.innerHTML += `<option value="${d.id}">${escapeHtml(formatDoctorName(d.name))}${depts ? ' (' + escapeHtml(depts) + ')' : ''}</option>`;
                });
            }
        });
    }

    renderUpcomingOnlineBookings(data ? (data.all_online_bookings || []) : [], data ? (data.today || new Date().toISOString().split('T')[0]) : '');
}


// Render Upcoming Online Bookings List
function renderUpcomingOnlineBookings(upcoming, todayStr) {
    const existingSec = document.getElementById('upcoming-online-bookings-sec') || document.getElementById('upcoming-online-bookings-sub');
    if (!existingSec) return;

    if (!upcoming || !Array.isArray(upcoming) || upcoming.length === 0) {
        existingSec.innerHTML = '';
        existingSec.classList.add('hidden');
        return;
    }

    let itemsHtml = '';
    upcoming.forEach(b => {
        const docName = typeof formatDoctorName === 'function' ? formatDoctorName(b.doctor_name || 'Doctor') : (b.doctor_name || 'Doctor');
        itemsHtml += `
            <div class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs gap-2">
                <div>
                    <div class="font-extrabold text-[#182026]">${escapeHtml(docName)}</div>
                    <div class="cp-num text-[11px] text-[#A8432A] font-semibold mt-0.5"><i class="fa-regular fa-calendar mr-1"></i>${formatFullDate(b.date)} &bull; ${escapeHtml(b.slot || 'Standard Slot')}</div>
                </div>
                <span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Upcoming Online</span>
            </div>
        `;
    });

    existingSec.innerHTML = `
        <div class="space-y-2.5">
            <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#182026] flex items-center gap-1.5">
                <i class="fa-solid fa-calendar-days text-[#A8432A]"></i>
                <span>Upcoming Online Bookings (<span class="cp-num">${upcoming.length}</span>)</span>
            </h4>
            <div class="space-y-2">${itemsHtml}</div>
        </div>
    `;
    existingSec.classList.remove('hidden');
}

function renderDiagnosisCompletedTodayCard(appt) {
    const container = document.getElementById('today-visit-container');
    if (!container) return;

    const docName = appt.doctor_name || 'Consulting Physician';
    const deptName = appt.doctor_specialties || appt.dept || 'Clinical OPD';
    const apptCode = appt.appointment_code || ('APP-' + String(appt.id).padStart(4, '0'));
    const visitDate = formatFullDate(appt.date);

    container.innerHTML = `
        <div class="bg-[#FAF7F2] border border-[#A7DFD2] rounded-2xl p-4 sm:p-6 text-[#182026] space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-[#E2D9CC]">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="cp-pill text-xs uppercase tracking-wider bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Diagnosis Completed for Today</span>
                    </span>
                    <span class="cp-mono cp-num text-xs font-extrabold text-[#182026] bg-white px-2.5 py-1 rounded-lg border border-[#E2D9CC]">
                        ${escapeHtml(apptCode)}
                    </span>
                </div>
                <span class="text-xs font-bold text-[#5C6470]">
                    Token Closed &bull; Consultation Finalized
                </span>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E2D9CC] space-y-2">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block">Consulting Doctor</span>
                        <div class="text-base font-extrabold text-[#182026]">${escapeHtml(formatDoctorName(docName))}</div>
                        <div class="cp-num text-xs text-[#A8432A] font-semibold">${escapeHtml(deptName)} &bull; ${escapeHtml(visitDate)}</div>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xl shrink-0">
                        <i class="fa-solid fa-stethoscope"></i>
                    </div>
                </div>
                <div class="text-xs text-[#4B5563] pt-2 border-t border-[#E2D9CC]">
                    Patient has completed consultation and diagnosis. Today's queue token is deactivated and findings are filed in the Medical Case File.
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-2.5 pt-1">
                <button type="button" onclick="openSection('section-medical-file')" class="cp-btn cp-btn-primary w-full sm:w-auto flex-1 !min-h-[44px] !text-xs">
                    <i class="fa-solid fa-book-medical"></i>
                    <span>Open Case Sheet &amp; Prescriptions</span>
                </button>
                <button type="button" onclick="showWalkinFormAfterDiagnosis()" class="cp-btn cp-btn-secondary w-full sm:w-auto !min-h-[44px] !text-xs">
                    <i class="fa-solid fa-plus text-[#A8432A]"></i>
                    <span>Issue Another Token Today</span>
                </button>
            </div>
        </div>
    `;
}

function showWalkinFormAfterDiagnosis() {
    renderTodayVisitPanel({
        status: 'success',
        has_booking: false,
        bookings: [],
        default_suggested_token: 1
    });
}

// ========================================================
// DIRECT PDF EXPORT ENGINES (OPTION 1: NORMAL FILES | OPTION 2: COMPLETE DOSSIER)
// Image compression optimized for smallest file size + direct download
// ========================================================

function openPdfDownloadModal() {
    const modal = document.getElementById('modal-pdf-download-options');
    const normalCountEl = document.getElementById('pdf-modal-normal-count');
    const apptsCountEl = document.getElementById('pdf-modal-appts-count');
    const progressEl = document.getElementById('pdf-generation-progress');

    if (!modal) return;

    const normalFiles = (patientDossierData?.files || []).filter(f => f.category !== 'Admission Monitor' && f.category !== 'Hourly Bed Monitor');
    const appointments = patientDossierData?.appointments || [];
    const bedLogs = patientDossierData?.bed_observations || [];

    if (normalCountEl) normalCountEl.textContent = normalFiles.length;
    if (apptsCountEl) apptsCountEl.textContent = `${appointments.length} Visits (${bedLogs.length} Bed Logs)`;

    if (progressEl) progressEl.classList.add('hidden');

    modal.style.display = 'flex';
    modal.classList.remove('hidden');
}

function closePdfDownloadModal() {
    const modal = document.getElementById('modal-pdf-download-options');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

function exportDossierToCleanPDF() {
    openPdfDownloadModal();
}

async function ensureJsPdfLoaded() {
    if (typeof window.jspdf !== 'undefined') return true;
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
        s.onload = () => resolve(true);
        s.onerror = () => reject(new Error('Failed to load jsPDF library from CDN. Please check your internet connection.'));
        document.head.appendChild(s);
    });
}

function updatePdfProgress(text, percent) {
    const box = document.getElementById('pdf-generation-progress');
    const textEl = document.getElementById('pdf-progress-text');
    const pctEl = document.getElementById('pdf-progress-percent');
    const barEl = document.getElementById('pdf-progress-bar');
    if (!box) return;

    box.classList.remove('hidden');
    if (textEl) textEl.textContent = text;
    if (pctEl) pctEl.textContent = Math.round(percent) + '%';
    if (barEl) barEl.style.width = Math.round(percent) + '%';
}

/**
 * Loads an image, downscales it to maxDim (e.g. 850px) and compresses it to JPEG
 * at quality 0.65 to ensure the smallest possible PDF file size.
 */
async function compressImageForPDF(url, maxDim = 850, quality = 0.65) {
    if (!url) return null;
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            try {
                let w = img.naturalWidth || img.width || 800;
                let h = img.naturalHeight || img.height || 600;

                // Scale down dimensions to maxDim
                if (w > maxDim || h > maxDim) {
                    if (w > h) {
                        h = Math.round((h * maxDim) / w);
                        w = maxDim;
                    } else {
                        w = Math.round((w * maxDim) / h);
                        h = maxDim;
                    }
                }

                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');

                // Fill white background for transparent PNGs
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);

                // Export compressed JPEG
                const dataUrl = canvas.toDataURL('image/jpeg', quality);
                resolve({
                    dataUrl: dataUrl,
                    width: w,
                    height: h
                });
            } catch (err) {
                console.warn("Canvas compression error:", err);
                resolve(null);
            }
        };
        img.onerror = () => {
            console.warn("Image load failed:", url);
            resolve(null);
        };
        img.src = url;
    });
}

// ========================================================
// OPTION 1: ALL NORMAL FILES & SCANS PDF GENERATOR
// ========================================================
async function generateAndDownloadNormalFilesPDF() {
    if (!patientDossierData) {
        showToast("No Records", "No clinical records available to export.", "error");
        return;
    }

    const normalFiles = (patientDossierData.files || []).filter(f => f.category !== 'Admission Monitor' && f.category !== 'Hourly Bed Monitor');
    if (!normalFiles.length) {
        showToast("Nothing to Export", "No normal files or scans available to export.", "error");
        return;
    }

    const btn = document.getElementById('btn-download-opt1');
    if (btn) btn.disabled = true;

    try {
        updatePdfProgress("Initializing PDF engine...", 10);
        await ensureJsPdfLoaded();

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            compress: true
        });

        const pageWidth = Number(doc.internal.pageSize.getWidth().toFixed(2));
        const pageHeight = Number(doc.internal.pageSize.getHeight().toFixed(2));
        const margin = 18;

        const hospName = 'BHOOMA MEDICARE HOSPITAL & I.C.U';
        const pName = String(patientDossierData.name || 'Patient');
        const pSurname = String(patientDossierData.surname || '');
        const pFullName = pSurname ? `${pSurname} ${pName}` : pName;
        const pId = String(currentPatientId || patientDossierData.id || 'PATIENT');
        const pAge = String(patientDossierData.age || '--');
        const pGen = String(patientDossierData.gender || '--');
        const pBlood = String(patientDossierData.blood_group || 'N/A');
        const pPhone = String(patientDossierData.phone || 'N/A');
        const todayStr = new Date().toLocaleDateString('en-GB');

        // Page 1: Clinical Cover & Summary Page
        updatePdfProgress("Building dossier cover page...", 20);

        let curY = 22;
        doc.setFont("helvetica", "bold");
        doc.setFontSize(18);
        doc.setTextColor(15, 23, 42); // slate-900
        doc.text(hospName, pageWidth / 2, curY, { align: 'center' });
        curY += 6;

        doc.setFont("helvetica", "normal");
        doc.setFontSize(9.5);
        doc.setTextColor(100, 116, 139); // slate-500
        doc.text("Multi-Specialty Care • Clinical Records Archive • Verified E-Health Pass", pageWidth / 2, curY, { align: 'center' });
        curY += 8;

        doc.setDrawColor(226, 232, 240);
        doc.setLineWidth(0.5);
        doc.line(margin, curY, pageWidth - margin, curY);
        curY += 8;

        doc.setFont("helvetica", "bold");
        doc.setFontSize(13);
        doc.setTextColor(168, 67, 42); // Bhooma Terracotta #A8432A
        doc.text("PATIENT NORMAL FILES & SCANS DOSSIER", pageWidth / 2, curY, { align: 'center' });
        curY += 9;

        // Patient Information Box
        doc.setFillColor(248, 250, 252); // slate-50
        doc.setDrawColor(203, 213, 225); // slate-300
        doc.roundedRect(margin, curY, pageWidth - (margin * 2), 48, 3, 3, 'FD');

        let bY = curY + 7;
        doc.setFont("helvetica", "bold");
        doc.setFontSize(10.5);
        doc.setTextColor(15, 23, 42);
        doc.text("PATIENT IDENTIFICATION", margin + 6, bY);
        bY += 7;

        doc.setFontSize(9.5);
        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Patient Full Name:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pFullName, margin + 45, bY);
        bY += 6.5;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Patient MRN / ID:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pId, margin + 45, bY);
        bY += 6.5;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Age / Gender:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(`${pAge} Yrs / ${pGen}`, margin + 45, bY);

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Blood Group:", margin + 95, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(225, 29, 72); // rose-600
        doc.text(pBlood, margin + 120, bY);
        bY += 6.5;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Contact:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pPhone, margin + 45, bY);

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Compiled Files:", margin + 95, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(168, 67, 42);
        doc.text(`${normalFiles.length} Normal Documents`, margin + 120, bY);

        curY += 56;

        // Summary Index List
        doc.setFont("helvetica", "bold");
        doc.setFontSize(10.5);
        doc.setTextColor(15, 23, 42);
        doc.text("INDEX OF COMPILED CLINICAL DOCUMENTS", margin, curY);
        curY += 6;

        doc.setFont("helvetica", "normal");
        doc.setFontSize(8.5);
        doc.setTextColor(51, 65, 85);

        normalFiles.slice(0, 15).forEach((f, idx) => {
            if (curY > pageHeight - 30) return;
            const titleStr = f.title || f.file_name || 'Medical Document';
            const catStr = f.category || 'Scan';
            const dateStr = formatFullDate(f.file_date || f.formatted_date);
            doc.text(`${idx + 1}. [${catStr}] ${titleStr} - ${dateStr}`, margin + 3, curY);
            curY += 5;
        });

        if (normalFiles.length > 15) {
            doc.setFont("helvetica", "italic");
            doc.text(`... and ${normalFiles.length - 15} more documents attached on following pages.`, margin + 3, curY);
        }

        // Footer on Cover
        doc.setFont("helvetica", "normal");
        doc.setFontSize(8);
        doc.setTextColor(148, 163, 184);
        doc.text(`Generated on: ${todayStr} • Digital Clinical Health Record System`, margin, pageHeight - 12);

        // Subsequent Pages: Each normal file
        const totalSteps = normalFiles.length;
        for (let i = 0; i < normalFiles.length; i++) {
            const f = normalFiles[i];
            const pct = 25 + Math.round(((i + 1) / totalSteps) * 70);
            updatePdfProgress(`Compressing & embedding file ${i + 1} of ${totalSteps}...`, pct);

            doc.addPage();
            const pageNum = i + 2;

            // Header Banner
            doc.setFont("helvetica", "bold");
            doc.setFontSize(8);
            doc.setTextColor(148, 163, 184);
            doc.text(`${hospName}  |  PATIENT: ${pFullName} (${pId})`, margin, 12);
            doc.text(`DOCUMENT ${i + 1} OF ${totalSteps}`, pageWidth - margin, 12, { align: 'right' });

            doc.setDrawColor(226, 232, 240);
            doc.setLineWidth(0.3);
            doc.line(margin, 14, pageWidth - margin, 14);

            let docY = 20;
            const titleStr = f.title || f.file_name || 'Medical Document';
            const catStr = f.category || 'General Document';
            const dateStr = formatFullDate(f.file_date || f.formatted_date);
            const uploaderStr = f.uploaded_by_name || 'Hospital Staff';

            // Document Title
            doc.setFont("helvetica", "bold");
            doc.setFontSize(11);
            doc.setTextColor(15, 23, 42);
            doc.text(titleStr, margin, docY);
            docY += 5;

            // Category & Date Pills
            doc.setFont("helvetica", "normal");
            doc.setFontSize(8.5);
            doc.setTextColor(71, 85, 105);
            doc.text(`Category: ${catStr}  •  Upload Date: ${dateStr}  •  By: ${uploaderStr}`, margin, docY);
            docY += 7;

            // Embed Image (or PDF placeholder)
            const isPdf = (f.mime_type && f.mime_type.includes('pdf')) || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'));
            let imgRendered = false;

            if (!isPdf && f.url) {
                // Compress image as small as possible
                const imgObj = await compressImageForPDF(f.url, 850, 0.65);
                if (imgObj && imgObj.dataUrl && imgObj.width > 0 && imgObj.height > 0) {
                    try {
                        const maxW = pageWidth - (margin * 2); // 174mm
                        const maxH = pageHeight - docY - 20; // Available vertical space

                        let finalW = maxW;
                        let finalH = (imgObj.height * maxW) / imgObj.width;

                        if (finalH > maxH) {
                            finalH = maxH;
                            finalW = (imgObj.width * maxH) / imgObj.height;
                        }

                        finalW = Math.max(20, Number(finalW.toFixed(2)));
                        finalH = Math.max(20, Number(finalH.toFixed(2)));
                        const xPos = Number(((pageWidth - finalW) / 2).toFixed(2));

                        doc.addImage(imgObj.dataUrl, 'JPEG', xPos, docY, finalW, finalH, undefined, 'FAST');
                        imgRendered = true;
                    } catch (addErr) {
                        console.warn("Failed to add image to PDF:", addErr);
                    }
                }
            }

            if (!imgRendered) {
                const boxH = 45;
                doc.setFillColor(241, 245, 249);
                doc.setDrawColor(203, 213, 225);
                doc.roundedRect(margin, docY, pageWidth - (margin * 2), boxH, 3, 3, 'FD');

                doc.setFont("helvetica", "bold");
                doc.setFontSize(11);
                doc.setTextColor(225, 29, 72);
                doc.text(isPdf ? "[ Attached PDF Medical Document ]" : "[ Clinical Document File ]", pageWidth / 2, docY + 20, { align: 'center' });

                doc.setFont("helvetica", "normal");
                doc.setFontSize(8.5);
                doc.setTextColor(100, 116, 139);
                doc.text("Document stored in digital clinical hospital archive. View directly in patient profile.", pageWidth / 2, docY + 28, { align: 'center' });
            }

            // Page Bottom Footer
            doc.setFont("helvetica", "normal");
            doc.setFontSize(7.5);
            doc.setTextColor(148, 163, 184);
            doc.text(`Official Medical Record • Bhooma Medicare Hospital • Dossier #${pId}`, margin, pageHeight - 8);
        }

        updatePdfProgress("Finalizing & saving PDF file...", 98);
        await new Promise(r => setTimeout(r, 150));

        const cleanFileName = `${pFullName.replace(/[^a-zA-Z0-9]/g, '_')}_Normal_Files.pdf`;
        doc.save(cleanFileName);

        updatePdfProgress("Download started successfully!", 100);
        setTimeout(() => {
            closePdfDownloadModal();
            showToast("PDF Ready", "Normal Files PDF downloaded successfully!", "success");
        }, 600);

    } catch (err) {
        console.error("PDF generation error:", err);
        showToast("PDF Error", "Error generating PDF: " + err.message, "error");
    } finally {
        if (btn) btn.disabled = false;
    }
}

// ========================================================
// OPTION 2: COMPLETE APPOINTMENT & HOURLY BED DOSSIER PDF
// ========================================================
async function generateAndDownloadCompleteDossierPDF() {
    if (!patientDossierData) {
        showToast("No Records", "No clinical records available to export.", "error");
        return;
    }

    const appointments = patientDossierData.appointments || [];
    const bedLogs = patientDossierData.bed_observations || [];

    if (!appointments.length && !bedLogs.length) {
        showToast("Nothing to Export", "No consultation or bed observation records to export.", "error");
        return;
    }

    const btn = document.getElementById('btn-download-opt2');
    if (btn) btn.disabled = true;

    try {
        updatePdfProgress("Initializing PDF engine...", 8);
        await ensureJsPdfLoaded();

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
            compress: true
        });

        const pageWidth = Number(doc.internal.pageSize.getWidth().toFixed(2));
        const pageHeight = Number(doc.internal.pageSize.getHeight().toFixed(2));
        const margin = 18;

        const hospName = 'BHOOMA MEDICARE HOSPITAL & I.C.U';
        const pName = String(patientDossierData.name || 'Patient');
        const pSurname = String(patientDossierData.surname || '');
        const pFullName = pSurname ? `${pSurname} ${pName}` : pName;
        const pId = String(currentPatientId || patientDossierData.id || 'PATIENT');
        const pAge = String(patientDossierData.age || '--');
        const pGen = String(patientDossierData.gender || '--');
        const pBlood = String(patientDossierData.blood_group || 'N/A');
        const pPhone = String(patientDossierData.phone || 'N/A');
        const todayStr = new Date().toLocaleDateString('en-GB');

        function checkAddPage(neededHeight = 25) {
            if (currentY + neededHeight > pageHeight - 15) {
                doc.addPage();
                doc.setFont("helvetica", "bold");
                doc.setFontSize(8);
                doc.setTextColor(148, 163, 184);
                doc.text(`${hospName}  |  PATIENT: ${pFullName} (${pId})`, margin, 12);
                doc.setDrawColor(226, 232, 240);
                doc.setLineWidth(0.3);
                doc.line(margin, 14, pageWidth - margin, 14);
                currentY = 20;
            }
        }

        // ================= PAGE 1: COVER & SUMMARY =================
        updatePdfProgress("Building comprehensive dossier cover...", 15);
        let currentY = 22;

        doc.setFont("helvetica", "bold");
        doc.setFontSize(18);
        doc.setTextColor(15, 23, 42);
        doc.text(hospName, pageWidth / 2, currentY, { align: 'center' });
        currentY += 6;

        doc.setFont("helvetica", "normal");
        doc.setFontSize(9.5);
        doc.setTextColor(100, 116, 139);
        doc.text("Complete Medical Case Dossier • Visits, Prescriptions & Bed Rounds", pageWidth / 2, currentY, { align: 'center' });
        currentY += 8;

        doc.setDrawColor(226, 232, 240);
        doc.setLineWidth(0.5);
        doc.line(margin, currentY, pageWidth - margin, currentY);
        currentY += 8;

        doc.setFont("helvetica", "bold");
        doc.setFontSize(13);
        doc.setTextColor(15, 23, 42);
        doc.text("OFFICIAL CLINICAL CASE DOSSIER", pageWidth / 2, currentY, { align: 'center' });
        currentY += 9;

        // Patient Details Box
        doc.setFillColor(248, 250, 252);
        doc.setDrawColor(203, 213, 225);
        doc.roundedRect(margin, currentY, pageWidth - (margin * 2), 48, 3, 3, 'FD');

        let bY = currentY + 7;
        doc.setFont("helvetica", "bold");
        doc.setFontSize(10.5);
        doc.setTextColor(15, 23, 42);
        doc.text("PATIENT INFORMATION", margin + 6, bY);
        bY += 7;

        doc.setFontSize(9.5);
        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Patient Full Name:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pFullName, margin + 45, bY);
        bY += 6.5;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Patient MRN / ID:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(pId, margin + 45, bY);
        bY += 6.5;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Age / Gender:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(`${pAge} Yrs / ${pGen}`, margin + 45, bY);

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Blood Group:", margin + 95, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(225, 29, 72);
        doc.text(pBlood, margin + 120, bY);
        bY += 6.5;

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Consultations:", margin + 6, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(15, 23, 42);
        doc.text(`${appointments.length} Total Visits`, margin + 45, bY);

        doc.setFont("helvetica", "normal");
        doc.setTextColor(71, 85, 105);
        doc.text("Bed Observations:", margin + 95, bY);
        doc.setFont("helvetica", "bold");
        doc.setTextColor(37, 99, 235);
        doc.text(`${bedLogs.length} Hourly Rounds`, margin + 120, bY);

        currentY += 56;

        // Cover page visit timeline summary
        doc.setFont("helvetica", "bold");
        doc.setFontSize(10.5);
        doc.setTextColor(15, 23, 42);
        doc.text("CHRONOLOGICAL CONSULTATION SUMMARY", margin, currentY);
        currentY += 6;

        doc.setFont("helvetica", "normal");
        doc.setFontSize(8.5);
        doc.setTextColor(51, 65, 85);

        appointments.slice(0, 10).forEach((appt, idx) => {
            if (currentY > pageHeight - 30) return;
            const code = appt.appointment_code || `APP-${appt.id}`;
            const date = formatFullDate(appt.date);
            const docName = formatDoctorName(appt.doctor_name);
            const status = appt.status || 'Completed';
            doc.text(`${idx + 1}. [${code}] ${date} - ${docName} (${status})`, margin + 3, currentY);
            currentY += 5;
        });

        // ================= APPOINTMENT CASE SHEETS =================
        let seenObsIds = new Set();
        const totalAppts = appointments.length;

        for (let aIdx = 0; aIdx < appointments.length; aIdx++) {
            const appt = appointments[aIdx];
            const pct = 20 + Math.round(((aIdx + 1) / (totalAppts + 1)) * 75);
            updatePdfProgress(`Processing visit #${appt.id} (${aIdx + 1} of ${totalAppts})...`, pct);

            doc.addPage();
            currentY = 16;

            // Hospital Letterhead
            doc.setFont("helvetica", "bold");
            doc.setFontSize(13);
            doc.setTextColor(15, 23, 42);
            doc.text(hospName, margin, currentY);

            const apptCode = appt.appointment_code || `APP-${String(appt.id).padStart(4, '0')}`;
            doc.setFontSize(10);
            doc.setTextColor(168, 67, 42);
            doc.text(apptCode, pageWidth - margin, currentY, { align: 'right' });
            currentY += 5;

            doc.setFont("helvetica", "normal");
            doc.setFontSize(8);
            doc.setTextColor(100, 116, 139);
            doc.text(`Doctor Case Sheet • Visit Date: ${formatFullDate(appt.date)} (${appt.slot || 'OPD'})`, margin, currentY);
            doc.text(`Status: ${appt.status || 'Completed'}`, pageWidth - margin, currentY, { align: 'right' });
            currentY += 4;

            doc.setDrawColor(15, 23, 42);
            doc.setLineWidth(0.6);
            doc.line(margin, currentY, pageWidth - margin, currentY);
            currentY += 6;

            // Doctor & Specialty strip
            doc.setFillColor(248, 250, 252);
            doc.setDrawColor(226, 232, 240);
            doc.roundedRect(margin, currentY, pageWidth - (margin * 2), 16, 2, 2, 'FD');

            doc.setFont("helvetica", "normal");
            doc.setFontSize(8);
            doc.setTextColor(100, 116, 139);
            doc.text("Consulting Doctor:", margin + 4, currentY + 6);
            doc.text("Specialty:", margin + 70, currentY + 6);
            doc.text("Chief Symptoms:", margin + 115, currentY + 6);

            doc.setFont("helvetica", "bold");
            doc.setFontSize(9);
            doc.setTextColor(15, 23, 42);
            doc.text(formatDoctorName(appt.doctor_name), margin + 4, currentY + 12);
            doc.text(String(appt.dept || 'General OPD'), margin + 70, currentY + 12);
            doc.text(String(appt.symptoms || 'Regular Consultation'), margin + 115, currentY + 12);

            currentY += 21;

            // Diagnoses
            const diagnoses = appt.diagnoses || [];
            if (diagnoses.length > 0) {
                checkAddPage(12);
                doc.setFont("helvetica", "bold");
                doc.setFontSize(8.5);
                doc.setTextColor(71, 85, 105);
                doc.text("Clinical Diagnoses:", margin, currentY);
                doc.setFont("helvetica", "bold");
                doc.setTextColor(168, 67, 42);
                doc.text(diagnoses.join(', '), margin + 32, currentY);
                currentY += 6;
            }

            // Prescriptions Table (Rx)
            const medicines = appt.medicines || [];
            if (medicines.length > 0) {
                checkAddPage(20);
                doc.setFont("helvetica", "bold");
                doc.setFontSize(10);
                doc.setTextColor(168, 67, 42); // Bhooma Terracotta #A8432A
                doc.text("Rx - Prescribed Medications", margin, currentY);
                currentY += 5;

                // Table Header
                doc.setFillColor(241, 245, 249);
                doc.rect(margin, currentY, pageWidth - (margin * 2), 6, 'F');
                doc.setFontSize(7.5);
                doc.setFont("helvetica", "bold");
                doc.setTextColor(71, 85, 105);
                doc.text("#", margin + 2, currentY + 4);
                doc.text("Medicine Name", margin + 8, currentY + 4);
                doc.text("Dosage", margin + 65, currentY + 4);
                doc.text("Frequency", margin + 95, currentY + 4);
                doc.text("Duration", margin + 125, currentY + 4);
                doc.text("Instructions", margin + 148, currentY + 4);
                currentY += 6.5;

                // Table Rows
                doc.setFont("helvetica", "normal");
                doc.setFontSize(7.5);
                medicines.forEach((m, mIdx) => {
                    checkAddPage(6);
                    doc.setTextColor(15, 23, 42);
                    doc.text(String(mIdx + 1), margin + 2, currentY + 4);
                    doc.setFont("helvetica", "bold");
                    doc.text(String(m.name || '-'), margin + 8, currentY + 4);
                    doc.setFont("helvetica", "normal");
                    doc.text(String(m.dose || '-'), margin + 65, currentY + 4);
                    doc.text(String(m.freq || '-'), margin + 95, currentY + 4);
                    doc.text(String(m.duration || '-'), margin + 125, currentY + 4);
                    doc.setTextColor(100, 116, 139);
                    doc.text(String(m.note || '-'), margin + 148, currentY + 4);
                    
                    doc.setDrawColor(241, 245, 249);
                    doc.setLineWidth(0.2);
                    doc.line(margin, currentY + 5.5, pageWidth - margin, currentY + 5.5);
                    currentY += 6;
                });
                currentY += 3;
            }

            // Doctor Advice / Notes
            if (appt.doctor_notes) {
                checkAddPage(14);
                doc.setFillColor(254, 243, 199); // amber-100
                doc.roundedRect(margin, currentY, pageWidth - (margin * 2), 10, 1.5, 1.5, 'F');
                doc.setFont("helvetica", "bold");
                doc.setFontSize(8);
                doc.setTextColor(146, 64, 14); // amber-800
                doc.text("Doctor Clinical Advice:", margin + 3, currentY + 6.5);
                doc.setFont("helvetica", "normal");
                doc.text(String(appt.doctor_notes), margin + 40, currentY + 6.5);
                currentY += 14;
            }

            // 1. Attached Normal Files for this visit
            const apptFiles = (appt.files || []).filter(f => f.category !== 'Admission Monitor' && f.category !== 'Hourly Bed Monitor');
            if (apptFiles.length > 0) {
                checkAddPage(25);
                doc.setFont("helvetica", "bold");
                doc.setFontSize(9.5);
                doc.setTextColor(16, 185, 129); // emerald-600
                doc.text(`Attached Normal Files & Scans (${apptFiles.length}):`, margin, currentY);
                currentY += 5;

                for (let fIdx = 0; fIdx < apptFiles.length; fIdx++) {
                    const f = apptFiles[fIdx];
                    checkAddPage(55);

                    doc.setFont("helvetica", "bold");
                    doc.setFontSize(8.5);
                    doc.setTextColor(15, 23, 42);
                    doc.text(`• ${f.title || f.file_name} [${f.category || 'File'}]`, margin + 2, currentY + 4);
                    currentY += 6;

                    const isPdf = (f.mime_type && f.mime_type.includes('pdf')) || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'));
                    if (!isPdf && f.url) {
                        const imgObj = await compressImageForPDF(f.url, 750, 0.60);
                        if (imgObj && imgObj.dataUrl) {
                            const imgW = Math.min(120, pageWidth - (margin * 2));
                            const imgH = Math.min(65, (imgObj.height * imgW) / imgObj.width);
                            checkAddPage(imgH + 5);
                            doc.addImage(imgObj.dataUrl, 'JPEG', margin + 4, currentY, imgW, imgH, undefined, 'FAST');
                            currentY += imgH + 6;
                        }
                    }
                }
            }

            // 2. Attached Hourly Bed Observations for this visit
            const apptBedLogs = bedLogs.filter(o => {
                if (o.appointment_id && o.appointment_id == appt.id) {
                    seenObsIds.add(o.id);
                    return true;
                }
                return false;
            });

            if (apptBedLogs.length > 0) {
                checkAddPage(25);
                doc.setFont("helvetica", "bold");
                doc.setFontSize(9.5);
                doc.setTextColor(15, 107, 88); // Pine Teal #0F6B58
                doc.text(`Inpatient Bed Monitoring - ${apptBedLogs.length} Hourly Rounds:`, margin, currentY);
                currentY += 5;

                for (let oIdx = 0; oIdx < apptBedLogs.length; oIdx++) {
                    const obs = apptBedLogs[oIdx];
                    checkAddPage(30);

                    const obsTime = obs.observed_time_12h || 'Hourly Check';
                    const obsDate = formatFullDate(obs.observed_date);
                    const roundLabel = `${obs.observation_hour || 'Round'} • Bed #${obs.bed_number || 'General'} (${obsTime} - ${obsDate})`;

                    doc.setFillColor(239, 246, 255); // blue-50
                    doc.setDrawColor(191, 219, 254); // blue-200
                    doc.roundedRect(margin, currentY, pageWidth - (margin * 2), 14, 2, 2, 'FD');

                    doc.setFont("helvetica", "bold");
                    doc.setFontSize(8);
                    doc.setTextColor(30, 64, 175);
                    doc.text(roundLabel, margin + 3, currentY + 5);

                    doc.setFont("helvetica", "normal");
                    doc.setFontSize(7.5);
                    doc.setTextColor(71, 85, 105);
                    const vitalsText = `Pulse: ${obs.vital_pulse || '--'} bpm   BP: ${obs.vital_bp || '--'}   SpO2: ${obs.vital_spo2 || '--'}   Temp: ${obs.vital_temp || '--'}   Resp: ${obs.vital_resp || '--'}`;
                    doc.text(vitalsText, margin + 3, currentY + 10);
                    currentY += 16;

                    if (obs.notes) {
                        checkAddPage(7);
                        doc.setFont("helvetica", "italic");
                        doc.setFontSize(7.5);
                        doc.setTextColor(71, 85, 105);
                        doc.text(`Notes: ${obs.notes}`, margin + 3, currentY + 3);
                        currentY += 6;
                    }

                    // Machine monitor photos for this round
                    const obsImgs = obs.images || [];
                    if (obsImgs.length > 0) {
                        for (let imIdx = 0; imIdx < obsImgs.length; imIdx++) {
                            const im = obsImgs[imIdx];
                            const imgPath = im.thumbnail_path || im.image_path;
                            if (imgPath) {
                                const imgObj = await compressImageForPDF(imgPath, 700, 0.60);
                                if (imgObj && imgObj.dataUrl) {
                                    const monW = Math.min(100, pageWidth - (margin * 2));
                                    const monH = Math.min(50, (imgObj.height * monW) / imgObj.width);
                                    checkAddPage(monH + 8);
                                    doc.addImage(imgObj.dataUrl, 'JPEG', margin + 4, currentY, monW, monH, undefined, 'FAST');
                                    doc.setFont("helvetica", "normal");
                                    doc.setFontSize(6.5);
                                    doc.setTextColor(148, 163, 184);
                                    doc.text(`Bedside Machine Monitor Snapshot (${obsTime})`, margin + 4, currentY + monH + 3);
                                    currentY += monH + 6;
                                }
                            }
                        }
                    }
                }
            }

            // Doctor Signature Footer
            checkAddPage(15);
            doc.setFont("helvetica", "bold");
            doc.setFontSize(8);
            doc.setTextColor(15, 23, 42);
            doc.text(`Verified Clinical Sign-off: ${formatDoctorName(appt.doctor_name)}`, margin, currentY + 6);
            doc.setFont("helvetica", "normal");
            doc.setFontSize(7);
            doc.setTextColor(148, 163, 184);
            doc.text(`Bhooma Medical Hospital System • Digitally Authenticated Case Sheet`, margin, currentY + 10);
        }

        // Unlinked Bed Observations (if any not matching an appointment ID)
        const unlinkedObs = bedLogs.filter(o => !seenObsIds.has(o.id));
        if (unlinkedObs.length > 0) {
            updatePdfProgress("Compiling inpatient bed observations...", 92);
            doc.addPage();
            currentY = 20;

            doc.setFont("helvetica", "bold");
            doc.setFontSize(13);
            doc.setTextColor(30, 64, 175);
            doc.text("INPATIENT BED ROUNDS & MACHINE MONITOR ARCHIVE", margin, currentY);
            currentY += 6;

            doc.setFont("helvetica", "normal");
            doc.setFontSize(8.5);
            doc.setTextColor(100, 116, 139);
            doc.text(`${unlinkedObs.length} Inpatient Bed Checks recorded during patient hospital stay.`, margin, currentY);
            currentY += 8;

            for (let uIdx = 0; uIdx < unlinkedObs.length; uIdx++) {
                const obs = unlinkedObs[uIdx];
                checkAddPage(30);

                const obsTime = obs.observed_time_12h || '';
                const obsDate = formatFullDate(obs.observed_date);
                const roundLabel = `${obs.observation_hour || 'Hourly Round'} • Bed #${obs.bed_number || 'General'} (${obsTime} - ${obsDate})`;

                doc.setFillColor(239, 246, 255);
                doc.setDrawColor(191, 219, 254);
                doc.roundedRect(margin, currentY, pageWidth - (margin * 2), 14, 2, 2, 'FD');

                doc.setFont("helvetica", "bold");
                doc.setFontSize(8);
                doc.setTextColor(30, 64, 175);
                doc.text(roundLabel, margin + 3, currentY + 5);

                doc.setFont("helvetica", "normal");
                doc.setFontSize(7.5);
                doc.setTextColor(71, 85, 105);
                const vitalsText = `Pulse: ${obs.vital_pulse || '--'} bpm   BP: ${obs.vital_bp || '--'}   SpO2: ${obs.vital_spo2 || '--'}   Temp: ${obs.vital_temp || '--'}   Resp: ${obs.vital_resp || '--'}`;
                doc.text(vitalsText, margin + 3, currentY + 10);
                currentY += 16;

                // Monitor photos
                const obsImgs = obs.images || [];
                if (obsImgs.length > 0) {
                    for (let imIdx = 0; imIdx < obsImgs.length; imIdx++) {
                        const im = obsImgs[imIdx];
                        const imgPath = im.thumbnail_path || im.image_path;
                        if (imgPath) {
                            const imgObj = await compressImageForPDF(imgPath, 700, 0.60);
                            if (imgObj && imgObj.dataUrl) {
                                const monW = Math.min(100, pageWidth - (margin * 2));
                                const monH = Math.min(50, (imgObj.height * monW) / imgObj.width);
                                checkAddPage(monH + 8);
                                doc.addImage(imgObj.dataUrl, 'JPEG', margin + 4, currentY, monW, monH, undefined, 'FAST');
                                currentY += monH + 6;
                            }
                        }
                    }
                }
            }
        }

        updatePdfProgress("Finalizing & saving complete PDF...", 98);
        await new Promise(r => setTimeout(r, 150));

        const cleanFileName = `${pFullName.replace(/[^a-zA-Z0-9]/g, '_')}_Complete_Dossier.pdf`;
        doc.save(cleanFileName);

        updatePdfProgress("Download started successfully!", 100);
        setTimeout(() => {
            closePdfDownloadModal();
            showToast("PDF Ready", "Complete Medical Dossier PDF downloaded successfully!", "success");
        }, 600);

    } catch (err) {
        console.error("Complete PDF generation error:", err);
        showToast("PDF Error", "Error generating PDF: " + err.message, "error");
    } finally {
        if (btn) btn.disabled = false;
    }
}

// Fallback legacy print stage generator
function triggerBrowserPrintFallback() {
    closePdfDownloadModal();
    const stage = document.getElementById('pdf-print-stage');
    if (!stage || !patientDossierData) {
        window.print();
        return;
    }
    const appointments = patientDossierData.appointments || [];
    if (!appointments.length) {
        window.print();
        return;
    }

    stage.innerHTML = appointments.map((appt, idx) => {
        const apptDate = formatFullDate(appt.date);
        const apptCode = 'APP-' + String(appt.id).padStart(4, '0');
        const medicines = appt.medicines || [];
        const diagnoses = appt.diagnoses || [];

        return `
            <div class="pdf-appointment-page" style="page-break-after: always; break-after: page; page-break-inside: avoid; break-inside: avoid; width: 100%; min-height: 96vh; box-sizing: border-box; padding: 22px 28px; background: #fff; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif; color: #0f172a;">
                <div style="border-bottom: 2.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h2 style="margin: 0; font-size: 19px; font-weight: 900; letter-spacing: -0.5px; text-transform: uppercase; color: #0f172a;">BHOOMA MEDICARE HOSPITAL &amp; I.C.U</h2>
                        <div style="font-size: 10.5px; color: #475569; font-weight: bold; margin-top: 2px;">Multi-Specialty Care &bull; Critical Care &bull; Emergency Medicine</div>
                    </div>
                    <div style="text-align: right;">
                        <span style="display: inline-block; background: #0f172a; color: #ffffff; padding: 3px 8px; border-radius: 6px; font-family: monospace; font-size: 11px; font-weight: 900;">${apptCode}</span>
                        <div style="font-size: 11px; font-weight: 800; color: #1e293b; margin-top: 4px;">Visit Date: ${apptDate}</div>
                    </div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; margin-bottom: 14px; display: grid; grid-template-columns: 1.2fr 1fr; gap: 10px; font-size: 11px;">
                    <div>
                        <div style="font-size: 13px; font-weight: 900; color: #0f172a;">${escapeHtml(patientDossierData.name || 'Patient')}</div>
                        <div style="color: #334155; font-size: 10.5px; margin-top: 2px;">MRN: <strong>${escapeHtml(currentPatientId)}</strong> &bull; Blood: <strong>${escapeHtml(patientDossierData.blood_group || 'N/A')}</strong></div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 12.5px; font-weight: 900; color: #182026;">${escapeHtml(formatDoctorName(appt.doctor_name))}</div>
                        <div style="color: #A8432A; font-size: 10.5px; font-weight: 700;">${escapeHtml(appt.dept || 'General OPD')}</div>
                    </div>
                </div>
                ${medicines.length > 0 ? `
                    <div style="margin-bottom: 14px;">
                        <div style="font-weight: 900; font-size: 12px; color: #0f172a; margin-bottom: 6px;">Rx Prescriptions</div>
                        <table style="width: 100%; border-collapse: collapse; font-size: 10.5px;">
                            ${medicines.map((m, mIdx) => `
                                <tr style="border-bottom: 1px solid #e2e8f0;">
                                    <td style="padding: 5px 8px; font-weight: bold;">${mIdx + 1}</td>
                                    <td style="padding: 5px 8px; font-weight: 900;">${escapeHtml(m.name)}</td>
                                    <td style="padding: 5px 8px;">${escapeHtml(m.dose || '-')}</td>
                                    <td style="padding: 5px 8px;">${escapeHtml(m.freq || '-')}</td>
                                </tr>
                            `).join('')}
                        </table>
                    </div>
                ` : ''}
            </div>
        `;
    }).join('');

    stage.classList.remove('hidden');
    window.print();
    setTimeout(() => {
        stage.classList.add('hidden');
        stage.innerHTML = '';
    }, 1000);
}

// 5. MEDICAL CASE FILE / DOSSIER BOOK RENDERER (2-FOLDER ARCHITECTURE)
// ========================================================
function switchMedicalFileFolder(folder) {
    currentMedicalFolder = folder;
    const tabNormal = document.getElementById('btn-folder-tab-normal');
    const tabAppts = document.getElementById('btn-folder-tab-appointments');
    const iconNormal = document.getElementById('icon-folder-normal');
    const iconAppts = document.getElementById('icon-folder-appointments');
    const checkNormal = document.getElementById('check-folder-normal');
    const checkAppts = document.getElementById('check-folder-appointments');
    const containerNormal = document.getElementById('medical-folder-normal-container');
    const containerAppts = document.getElementById('medical-folder-appointments-container');

    if (folder === 'normal') {
        if (tabNormal) {
            tabNormal.className = "p-3.5 sm:p-4 rounded-2xl border-2 transition-all text-left flex items-center justify-between group cursor-pointer bg-[#FCEEE9] border-[#A8432A] shadow-sm relative overflow-hidden";
        }
        if (tabAppts) {
            tabAppts.className = "p-3.5 sm:p-4 rounded-2xl border-2 transition-all text-left flex items-center justify-between group cursor-pointer bg-[#FAF7F2] border-[#E2D9CC] hover:border-[#CBBFA9] relative overflow-hidden";
        }
        if (iconNormal) {
            iconNormal.className = "w-11 h-11 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center text-lg font-black shrink-0 shadow-2xs transition";
        }
        if (iconAppts) {
            iconAppts.className = "w-11 h-11 rounded-2xl bg-[#E2D9CC]/70 text-[#4B5563] group-hover:bg-[#E2D9CC] flex items-center justify-center text-lg font-black shrink-0 transition";
        }
        if (checkNormal) checkNormal.classList.remove('hidden');
        if (checkAppts) checkAppts.classList.add('hidden');

        if (containerNormal) containerNormal.classList.remove('hidden');
        if (containerAppts) containerAppts.classList.add('hidden');
    } else {
        if (tabNormal) {
            tabNormal.className = "p-3.5 sm:p-4 rounded-2xl border-2 transition-all text-left flex items-center justify-between group cursor-pointer bg-[#FAF7F2] border-[#E2D9CC] hover:border-[#CBBFA9] relative overflow-hidden";
        }
        if (tabAppts) {
            tabAppts.className = "p-3.5 sm:p-4 rounded-2xl border-2 transition-all text-left flex items-center justify-between group cursor-pointer bg-[#FCEEE9] border-[#A8432A] shadow-sm relative overflow-hidden";
        }
        if (iconNormal) {
            iconNormal.className = "w-11 h-11 rounded-2xl bg-[#E2D9CC]/70 text-[#4B5563] group-hover:bg-[#E2D9CC] flex items-center justify-center text-lg font-black shrink-0 transition";
        }
        if (iconAppts) {
            iconAppts.className = "w-11 h-11 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center text-lg font-black shrink-0 shadow-2xs transition";
        }
        if (checkNormal) checkNormal.classList.add('hidden');
        if (checkAppts) checkAppts.classList.remove('hidden');

        if (containerNormal) containerNormal.classList.add('hidden');
        if (containerAppts) containerAppts.classList.remove('hidden');
    }
}

function setViewModeNormalFiles(mode) {
    currentNormalFileViewMode = mode;
    const btnGrid = document.getElementById('btn-view-mode-grid');
    const btnFull = document.getElementById('btn-view-mode-full');
    const gridView = document.getElementById('normal-files-grid-view');
    const fullView = document.getElementById('normal-files-full-view');

    if (mode === 'grid') {
        if (btnGrid) {
            btnGrid.className = "px-3 py-1.5 rounded-lg text-xs font-black transition cursor-pointer flex items-center gap-1.5 bg-slate-900 text-white shadow-2xs";
        }
        if (btnFull) {
            btnFull.className = "px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-black transition cursor-pointer flex items-center gap-1.5";
        }
        if (gridView) gridView.classList.remove('hidden');
        if (fullView) fullView.classList.add('hidden');
    } else {
        if (btnGrid) {
            btnGrid.className = "px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-black transition cursor-pointer flex items-center gap-1.5";
        }
        if (btnFull) {
            btnFull.className = "px-3 py-1.5 rounded-lg text-xs font-black transition cursor-pointer flex items-center gap-1.5 bg-slate-900 text-white shadow-2xs";
        }
        if (gridView) gridView.classList.add('hidden');
        if (fullView) fullView.classList.remove('hidden');
    }
}

function filterNormalFilesFolder(cat) {
    currentNormalFileCategory = cat;
    document.querySelectorAll('.normal-filter-pill').forEach(btn => {
        btn.className = "normal-filter-pill px-3.5 py-2 min-h-[44px] sm:min-h-0 sm:py-1.5 rounded-xl text-xs font-bold text-[#4B5563] hover:text-[#182026] hover:bg-white border border-transparent hover:border-[#E2D9CC] transition cursor-pointer whitespace-nowrap inline-flex items-center";
    });
    const activeBtn = document.getElementById('btn-normal-filter-' + cat);
    if (activeBtn) {
        activeBtn.className = "normal-filter-pill active-pill px-3.5 py-2 min-h-[44px] sm:min-h-0 sm:py-1.5 rounded-xl text-xs font-bold transition cursor-pointer whitespace-nowrap bg-[#A8432A] text-white shadow-2xs inline-flex items-center";
    }
    renderNormalFilesFolder();
}

function renderNormalFilesFolder() {
    const gridEl = document.getElementById('normal-files-grid-view');
    const fullEl = document.getElementById('normal-files-full-view');
    if (!gridEl || !fullEl) return;

    if (!window.currentUserIsAdmin && (!window.currentUserCanViewFiles || patientDossierData?.can_view_files === false)) {
        const restHtml = `
            <div class="col-span-full py-12 px-6 text-center bg-[#FEF3C7]/70 rounded-2xl border border-[#FCD34D] shadow-2xs">
                <div class="w-12 h-12 rounded-xl bg-[#FEF3C7] text-[#B45309] flex items-center justify-center text-xl mx-auto mb-3 border border-[#FCD34D]">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <h4 class="font-black text-[#182026] text-sm">File Archive Restricted</h4>
                <p class="text-xs text-[#4B5563] mt-1 max-w-md mx-auto">
                    Your account has <strong>Upload-Only</strong> authorization. Viewing archived clinical files is restricted. Use the <em>Upload Scans</em> tab to attach new patient records.
                </p>
            </div>
        `;
        gridEl.innerHTML = restHtml;
        fullEl.innerHTML = restHtml;
        return;
    }

    const allFiles = (patientDossierData?.files || []).filter(f => f.category !== 'Admission Monitor' && f.category !== 'Hourly Bed Monitor');
    
    let filtered = allFiles;
    if (currentNormalFileCategory !== 'all') {
        filtered = allFiles.filter(f => (f.category || 'General Document').toLowerCase() === currentNormalFileCategory.toLowerCase());
    }

    if (filtered.length === 0) {
        const emptyHtml = `
            <div class="col-span-full py-12 text-center text-[#5C6470] bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC]">
                <i class="fa-solid fa-folder-open text-4xl mb-2 text-[#CBBFA9]"></i>
                <h4 class="font-black text-[#182026] text-sm">No Files Found</h4>
                <p class="text-xs text-[#5C6470] mt-1">No documents found matching this category filter.</p>
            </div>
        `;
        gridEl.innerHTML = emptyHtml;
        fullEl.innerHTML = emptyHtml;
        return;
    }

    // Build gallery items
    const normalGallery = filtered.map(f => ({
        url: f.url,
        thumb_url: f.thumb_url || f.url,
        title: f.title || f.file_name || 'Medical Document',
        subtitle: `Uploaded on ${formatFullDate(f.file_date || f.formatted_date)} &bull; ${escapeHtml(f.uploaded_by_name || 'Staff')}`,
        category: f.category || 'Normal File',
        is_pdf: (f.mime_type && f.mime_type.includes('pdf')) || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'))
    }));
    window.currentNormalGalleryItems = normalGallery;

    // Mode A: File Style View (Cards Grid with Big Mobile Previews)
    gridEl.innerHTML = filtered.map((f, idx) => {
        const isPdf = (f.mime_type && f.mime_type.includes('pdf')) || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'));
        const titleStr = f.title || f.file_name || 'Medical Record';
        const dateStr = formatFullDate(f.file_date || f.formatted_date);
        const catStr = f.category || 'General Document';

        return `
            <div class="cp-card p-3 sm:p-3.5 rounded-2xl bg-white hover:bg-[#FAF7F2] border border-[#E2D9CC] shadow-2xs hover:shadow-md transition flex flex-col justify-between group">
                <div>
                    <!-- Big Preview Image Container on Mobile (h-60 sm:h-52) -->
                    <button type="button" onclick="openGalleryLightbox(window.currentNormalGalleryItems, ${idx})" class="w-full h-60 sm:h-52 rounded-xl bg-[#FAF7F2] flex items-center justify-center overflow-hidden mb-3 border border-[#E2D9CC] cursor-pointer p-1.5 relative group-hover:border-[#A8432A] transition">
                        ${isPdf ? `
                            <div class="flex flex-col items-center justify-center text-center p-3">
                                <i class="fa-solid fa-file-pdf text-5xl text-[#C81E1E] mb-2"></i>
                                <span class="text-xs font-bold text-[#182026]">PDF Document</span>
                            </div>
                        ` : `
                            <img src="${f.thumb_url || f.url}" alt="${escapeHtml(titleStr)}" class="w-full h-full object-contain rounded-lg">
                        `}
                        <div class="absolute inset-0 bg-[#182026]/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                            <span class="px-3 py-1.5 rounded-xl bg-[#182026]/95 text-white text-xs font-bold flex items-center gap-1.5 shadow-md">
                                <i class="fa-solid fa-expand text-[#F2C9BE]"></i> Tap to View
                            </span>
                        </div>
                    </button>
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-[9px] font-black uppercase tracking-wider text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2] px-2 py-0.5 rounded-md truncate">${escapeHtml(catStr)}</span>
                            <span class="text-[10px] text-[#5C6470] font-bold shrink-0 cp-num">${dateStr}</span>
                        </div>
                        <h4 class="text-xs sm:text-sm font-black text-[#182026] line-clamp-2" title="${escapeHtml(titleStr)}">${escapeHtml(titleStr)}</h4>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2.5 mt-3 border-t border-[#E2D9CC]/70 text-xs">
                    <button type="button" onclick="openGalleryLightbox(window.currentNormalGalleryItems, ${idx})" class="min-h-[44px] sm:min-h-0 py-1 font-bold text-[#A8432A] hover:text-[#8F3721] flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-eye text-xs"></i>
                        <span>View Full</span>
                    </button>
                    <a href="${f.url}" download class="min-h-[44px] sm:min-h-0 py-1 text-[#4B5563] hover:text-[#182026] font-bold flex items-center gap-1">
                        <i class="fa-solid fa-download text-xs"></i>
                        <span>Download</span>
                    </a>
                </div>
            </div>
        `;
    }).join('');

    // Mode B: Full View (Stream of Uncut Clinical Document Binder Sheets)
    fullEl.innerHTML = filtered.map((f, idx) => {
        const isPdf = (f.mime_type && f.mime_type.includes('pdf')) || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'));
        const titleStr = f.title || f.file_name || 'Medical Document';
        const dateStr = formatFullDate(f.file_date || f.formatted_date);
        const catStr = f.category || 'General Document';

        return `
            <div class="medical-page-sheet rounded-3xl p-4 sm:p-7 space-y-4 shadow-sm border border-[#E2D9CC] bg-white">
                <!-- Sheet Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b-2 border-[#182026]">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-[#182026] text-white flex items-center justify-center text-xs font-black shrink-0 cp-mono cp-num">
                            #${idx + 1}
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[9px] font-black uppercase tracking-wider text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2] px-2 py-0.5 rounded">${escapeHtml(catStr)}</span>
                                <span class="text-[10px] text-[#5C6470] font-bold cp-num">${dateStr}</span>
                            </div>
                            <h3 class="text-xs sm:text-sm font-black text-[#182026] mt-0.5">${escapeHtml(titleStr)}</h3>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto">
                        <button type="button" onclick="openGalleryLightbox(window.currentNormalGalleryItems, ${idx})" class="cp-btn cp-btn-primary px-3 py-2 min-h-[44px] sm:min-h-0 sm:py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-2xs cursor-pointer">
                            <i class="fa-solid fa-expand"></i>
                            <span>Fullscreen &amp; Swipe</span>
                        </button>
                        <a href="${f.url}" download class="cp-btn cp-btn-secondary px-3 py-2 min-h-[44px] sm:min-h-0 sm:py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                            <i class="fa-solid fa-download"></i>
                            <span>Download</span>
                        </a>
                    </div>
                </div>

                <!-- Full Document Image Area (Max Height, No Cut Offs) -->
                <div class="w-full flex items-center justify-center bg-slate-950/5 rounded-2xl border border-slate-200/80 p-2 sm:p-4 overflow-hidden">
                    ${isPdf ? `
                        <div class="py-16 text-center">
                            <i class="fa-solid fa-file-pdf text-6xl text-rose-500 mb-3"></i>
                            <h4 class="text-sm font-black text-slate-800">${escapeHtml(titleStr)}</h4>
                            <p class="text-xs text-slate-500 mt-1">Adobe PDF Document</p>
                            <a href="${f.url}" target="_blank" class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-black hover:bg-black transition">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i> Open PDF Document
                            </a>
                        </div>
                    ` : `
                        <img src="${f.url}" alt="${escapeHtml(titleStr)}" onclick="openGalleryLightbox(window.currentNormalGalleryItems, ${idx})" class="w-full max-h-[82vh] object-contain rounded-xl cursor-pointer hover:opacity-95 transition shadow-xs">
                    `}
                </div>
            </div>
        `;
    }).join('');
}

function renderMedicalBookSheets(dossier) {
    const container = document.getElementById('medical-book-sheets-list');
    const badgeNormal = document.getElementById('badge-folder-normal-count');
    const badgeAppts = document.getElementById('badge-folder-appointments-count');
    const loadMoreWrapper = document.getElementById('btn-load-more-dossier-wrapper');
    if (!container) return;

    const appointments = dossier.appointments || [];
    // Separate normal clinical files from hourly monitor snapshots
    const normalFiles = (dossier.files || []).filter(f => f.category !== 'Admission Monitor' && f.category !== 'Hourly Bed Monitor');
    const bedLogs = dossier.bed_observations || [];

    if (badgeNormal) badgeNormal.textContent = normalFiles.length;
    if (badgeAppts) badgeAppts.textContent = `${appointments.length} Visits`;

    // 1. Render Folder 1 (All Normal Files)
    renderNormalFilesFolder();

    // 2. Render Folder 2 (Appointment-Wise File)
    if (appointments.length === 0) {
        container.innerHTML = `
            <div class="text-center py-16 text-slate-400 bg-slate-50 rounded-2xl border border-slate-200">
                <i class="fa-solid fa-book-medical text-4xl mb-2 text-slate-300"></i>
                <h4 class="font-black text-slate-800 text-base">No Appointment Records</h4>
                <p class="text-xs text-slate-400 mt-1">No doctor consultations or OPD visits have been filed yet for this patient.</p>
            </div>
        `;
        if (loadMoreWrapper) loadMoreWrapper.innerHTML = '';
        return;
    }

    const visibleAppts = appointments.slice(0, medicalBookVisibleCount);
    let seenObsIds = new Set();

    let sheetsHtml = visibleAppts.map((appt, i) => {
        const hasMedicines = appt.medicines && appt.medicines.length > 0;
        const hasDiagnoses = appt.diagnoses && appt.diagnoses.length > 0;
        // Normal files attached specifically to this appointment
        const apptFiles = (appt.files || []).filter(f => f.category !== 'Admission Monitor' && f.category !== 'Hourly Bed Monitor');
        
        // Bed observations linked to this appointment
        const apptBedLogs = bedLogs.filter(o => {
            if (o.appointment_id && o.appointment_id == appt.id) {
                seenObsIds.add(o.id);
                return true;
            }
            return false;
        });

        // Gallery items for attached normal files
        const apptFilesGallery = apptFiles.map(f => ({
            url: f.url,
            thumb_url: f.thumb_url || f.url,
            title: f.title || f.file_name || 'Prescription / Scan',
            subtitle: `Visit #${appt.id} • ${formatFullDate(appt.date)}`,
            category: f.category || 'Consultation File'
        }));

        const apptFilesGalleryJson = JSON.stringify(apptFilesGallery).replace(/"/g, '&quot;');

        return `
            <div class="medical-page-sheet rounded-3xl p-5 sm:p-7 space-y-4 shadow-sm border border-slate-200">
                
                <!-- Clinical Sheet Header (Authentic Hospital Letterhead) -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b-2 border-slate-900">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center font-black text-lg shrink-0">
                            <i class="fa-solid fa-hospital"></i>
                        </div>
                        <div>
                            <div class="text-xs font-black tracking-tight text-slate-900 uppercase">BHOOMA MEDICARE HOSPITAL &amp; I.C.U</div>
                            <div class="text-[10px] text-slate-500 font-bold">Doctor Case Sheet &bull; Visit Record #${appointments.length - i}</div>
                        </div>
                    </div>

                    <div class="text-left sm:text-right text-xs">
                        <div class="font-mono font-black text-slate-900 text-sm">${appt.appointment_code || ('APP-' + String(appt.id).padStart(4, '0'))}</div>
                        <div class="text-slate-500 font-bold text-[11px]">${formatFullDate(appt.date)} &bull; ${escapeHtml(appt.slot || 'OPD')}</div>
                    </div>
                </div>

                <!-- Doctor & Patient Summary Strip -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3 rounded-2xl text-xs border border-slate-200/70">
                    <div>
                        <span class="text-slate-400 font-bold uppercase text-[9px] block">Consulting Doctor</span>
                        <span class="font-black text-slate-900">${escapeHtml(formatDoctorName(appt.doctor_name || 'Attending Physician'))}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold uppercase text-[9px] block">Specialty</span>
                        <span class="font-bold text-slate-800">${escapeHtml(appt.dept || 'General Medicine')}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold uppercase text-[9px] block">Symptoms</span>
                        <span class="font-bold text-slate-800 truncate block">${escapeHtml(appt.symptoms || 'Regular Consultation')}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold uppercase text-[9px] block">Status</span>
                        <span class="font-bold text-emerald-700">${escapeHtml(appt.status || 'Completed')}</span>
                    </div>
                </div>

                ${hasDiagnoses ? `
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <span class="text-xs font-black text-[#4B5563] mr-1">Diagnoses:</span>
                        ${appt.diagnoses.map(d => `
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-black text-xs">
                                ${escapeHtml(d)}
                            </span>
                        `).join('')}
                    </div>
                ` : ''}

                <!-- Prescribed Medicines (Rx) - Mobile Cards + Desktop Table -->
                ${hasMedicines ? `
                    <div class="pt-2 appt-medicines-container">
                        <div class="text-xs font-black uppercase tracking-wider text-[#182026] mb-2 flex items-center gap-1.5">
                            <span class="font-serif font-black text-base text-[#A8432A]">Rx</span>
                            <span>Prescribed Medications</span>
                        </div>
                        <div class="md:hidden space-y-2">
                            ${appt.medicines.map(m => `
                                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-1 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-black text-[#182026]">${escapeHtml(m.name)}</span>
                                        <span class="cp-num font-bold text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2 py-0.5 rounded-md">${escapeHtml(m.dose || '-')}</span>
                                    </div>
                                    <div class="flex items-center gap-3 text-[11px] font-semibold text-[#4B5563] cp-num">
                                        <span>Freq: <strong class="text-[#182026]">${escapeHtml(m.freq || '-')}</strong></span>
                                        <span>Duration: <strong class="text-[#182026]">${escapeHtml(m.duration || '-')}</strong></span>
                                    </div>
                                    ${m.note ? `<div class="text-[11px] text-[#5C6470] italic">${escapeHtml(m.note)}</div>` : ''}
                                </div>
                            `).join('')}
                        </div>
                        <div class="hidden md:block overflow-x-auto rounded-xl border border-[#E2D9CC]">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-[#FAF7F2] text-[#5C6470] font-black uppercase text-[10px] border-b border-[#E2D9CC]">
                                    <tr>
                                        <th class="py-2.5 px-3">Medicine</th>
                                        <th class="py-2.5 px-3 text-right">Dose</th>
                                        <th class="py-2.5 px-3">Frequency</th>
                                        <th class="py-2.5 px-3 text-right">Duration</th>
                                        <th class="py-2.5 px-3">Instructions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2D9CC]/70 bg-white">
                                    ${appt.medicines.map(m => `
                                        <tr class="hover:bg-[#FAF7F2]">
                                            <td class="py-2 px-3 font-black text-[#182026]">${escapeHtml(m.name)}</td>
                                            <td class="py-2 px-3 text-right font-semibold text-[#4B5563] cp-num">${escapeHtml(m.dose || '-')}</td>
                                            <td class="py-2 px-3 font-semibold text-[#4B5563] cp-num">${escapeHtml(m.freq || '-')}</td>
                                            <td class="py-2 px-3 text-right font-semibold text-[#4B5563] cp-num">${escapeHtml(m.duration || '-')}</td>
                                            <td class="py-2 px-3 font-medium text-[#5C6470] italic">${escapeHtml(m.note || '-')}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                ` : ''}

                ${appt.doctor_notes ? `
                    <div class="p-3 rounded-2xl bg-[#FEF3C7]/70 border border-[#FCD34D] text-xs text-[#182026] font-medium appt-doctor-notes-container">
                        <span class="font-black text-[#B45309]">Doctor Advice:</span> ${escapeHtml(appt.doctor_notes)}
                    </div>
                ` : ''}

                <!-- Sub-section 1: Attached Normal Files for this appointment -->
                ${apptFiles.length > 0 ? `
                    <div class="pt-2 appt-clinical-files-container">
                        <div class="text-[11px] font-black uppercase tracking-wider text-slate-700 mb-2.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-file-waveform text-emerald-600"></i>
                            <span>Attached Normal Scans &amp; Prescriptions (${apptFiles.length}):</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-2.5">
                            ${apptFiles.map((f, fIdx) => `
                                <button type="button" onclick="openGalleryLightbox(${apptFilesGalleryJson}, ${fIdx})" class="p-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-left transition flex flex-col justify-between group cursor-pointer shadow-2xs">
                                    <img src="${f.thumb_url || f.url}" class="w-full h-24 sm:h-28 object-contain rounded-lg mb-1.5 border border-slate-200 bg-slate-950/5 p-1">
                                    <div class="text-[11px] font-black text-slate-800 truncate">${escapeHtml(f.title || f.file_name)}</div>
                                    <div class="text-[9px] text-slate-400 font-bold">${formatFullDate(f.file_date)}</div>
                                </button>
                            `).join('')}
                        </div>
                    </div>
                ` : ''}

                <!-- Sub-section 2: Per-Hour Bed Observations in Hourly Round Style -->
                ${apptBedLogs.length > 0 ? `
                    <div class="mt-4 p-3.5 sm:p-5 rounded-2xl bg-blue-50/60 border border-blue-200/90 text-xs space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-blue-200/60 flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs font-black shadow-2xs">
                                    <i class="fa-solid fa-bed-pulse"></i>
                                </span>
                                <div>
                                    <h4 class="font-black text-blue-900 text-xs sm:text-sm">Inpatient Bed Monitoring (${apptBedLogs.length} Hourly Rounds)</h4>
                                    <p class="text-[10px] text-blue-700 font-medium">Recorded per-hour with vitals &amp; bedside machine monitor photos</p>
                                </div>
                            </div>
                        </div>

                        <!-- Hourly Rounds List -->
                        <div class="space-y-3">
                            ${apptBedLogs.map((obs, obsIdx) => {
                                const hasPulse = obs.vital_pulse && obs.vital_pulse !== '-';
                                const hasBp = obs.vital_bp && obs.vital_bp !== '-';
                                const hasSpo2 = obs.vital_spo2 && obs.vital_spo2 !== '-';
                                const hasTemp = obs.vital_temp && obs.vital_temp !== '-';
                                const hasResp = obs.vital_resp && obs.vital_resp !== '-';
                                const obsTime = obs.observed_time_12h || '';
                                const obsDate = formatFullDate(obs.observed_date);

                                const obsImgs = obs.images || [];
                                const obsGallery = obsImgs.map(img => ({
                                    url: img.image_path,
                                    thumb_url: img.thumbnail_path || img.image_path,
                                    title: `Bed ${obs.bed_number} Monitor Snapshot (${obsTime})`,
                                    subtitle: `Round: ${obs.observation_hour || 'Hourly Check'} • ${obsDate} at ${obsTime}`,
                                    category: 'Bed Monitor'
                                }));
                                const obsGalleryJson = JSON.stringify(obsGallery).replace(/"/g, '&quot;');

                                return `
                                    <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-[#E2D9CC] shadow-2xs space-y-3">
                                        <!-- Round Header -->
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-[#E2D9CC]/70">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="w-2.5 h-2.5 rounded-full bg-[#0F6B58]"></span>
                                                <strong class="text-xs sm:text-sm font-black text-[#182026] cp-num">${escapeHtml(obs.observation_hour || 'Hourly Round')} &bull; Bed #${escapeHtml(obs.bed_number || 'General')}</strong>
                                                <span class="text-xs font-black text-[#0F6B58] bg-[#E7F5F1] px-2 py-0.5 rounded-lg border border-[#A7DFD2] cp-num">${escapeHtml(obsTime)}</span>
                                            </div>
                                            <div class="text-[11px] text-[#5C6470] font-medium">
                                                Recorded by: <span class="font-bold text-[#182026]">${escapeHtml(obs.recorded_by_name || 'Nurse')}</span>
                                            </div>
                                        </div>

                                        <!-- Vitals Strip in Round Style -->
                                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs">
                                            <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                                                <span class="text-[9px] font-black uppercase text-[#5C6470] block">Pulse</span>
                                                <span class="font-black text-[#182026] text-sm cp-num">${hasPulse ? obs.vital_pulse + ' bpm' : '--'}</span>
                                            </div>
                                            <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                                                <span class="text-[9px] font-black uppercase text-[#5C6470] block">Blood Pressure</span>
                                                <span class="font-black text-[#182026] text-sm cp-num">${hasBp ? obs.vital_bp : '--'}</span>
                                            </div>
                                            <div class="bg-slate-50 rounded-xl p-2 border border-slate-200/80 text-center">
                                                <span class="text-[9px] font-black uppercase text-slate-400 block">SpO2 Oxygen</span>
                                                <span class="font-black text-emerald-600 text-sm">${hasSpo2 ? obs.vital_spo2 : '--'}</span>
                                            </div>
                                            <div class="bg-slate-50 rounded-xl p-2 border border-slate-200/80 text-center">
                                                <span class="text-[9px] font-black uppercase text-slate-400 block">Temperature</span>
                                                <span class="font-black text-slate-900 text-sm">${hasTemp ? obs.vital_temp : '--'}</span>
                                            </div>
                                            <div class="bg-slate-50 rounded-xl p-2 border border-slate-200/80 text-center col-span-2 sm:col-span-1">
                                                <span class="text-[9px] font-black uppercase text-slate-400 block">Resp Rate</span>
                                                <span class="font-black text-slate-900 text-sm">${hasResp ? obs.vital_resp : '--'}</span>
                                            </div>
                                        </div>

                                        ${obs.notes ? `
                                            <div class="text-xs text-slate-700 bg-slate-50 p-2.5 rounded-xl border border-slate-200/60 font-medium">
                                                <span class="font-bold text-slate-900">Notes:</span> ${escapeHtml(obs.notes)}
                                            </div>
                                        ` : ''}

                                        <!-- Big Machine Monitor Photos (Readable numbers & waves) -->
                                        ${obsImgs.length > 0 ? `
                                            <div class="pt-1">
                                                <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5 flex items-center gap-1.5">
                                                    <i class="fa-solid fa-camera text-blue-600"></i>
                                                    <span>Monitor Screen Snapshots (${obsImgs.length}):</span>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                                                    ${obsImgs.map((img, imgIdx) => `
                                                        <button type="button" onclick="openGalleryLightbox(${obsGalleryJson}, ${imgIdx})" class="relative group rounded-xl overflow-hidden border border-slate-200 bg-slate-950/5 p-1 h-48 sm:h-52 block w-full cursor-pointer hover:border-blue-500 transition shadow-2xs">
                                                            <img src="${img.thumbnail_path || img.image_path}" class="w-full h-full object-contain rounded-lg">
                                                            <div class="absolute inset-0 bg-slate-950/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                                                <span class="px-3 py-1.5 rounded-xl bg-slate-900/90 text-white text-xs font-bold flex items-center gap-1.5 shadow-md">
                                                                    <i class="fa-solid fa-expand text-blue-400"></i> Tap to Zoom Monitor
                                                                </span>
                                                            </div>
                                                        </button>
                                                    `).join('')}
                                                </div>
                                            </div>
                                        ` : ''}
                                    </div>
                                `;
                            }).join('')}
                        </div>
                    </div>
                ` : ''}

                <!-- Doctor Digital Signature Footer -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                    <span class="text-[10px] font-mono">Bhooma Medical Case Record System</span>
                    <span class="font-black text-slate-800 flex items-center gap-1">
                        <i class="fa-solid fa-stamp text-blue-600"></i> Verified Clinical Sign-off
                    </span>
                </div>

            </div>
        `;
    }).join('');

    // If there are unlinked bed observations (not matching any appointment ID), render an Inpatient Observation Sheet
    const unlinkedObs = bedLogs.filter(o => !seenObsIds.has(o.id));
    if (unlinkedObs.length > 0) {
        sheetsHtml += `
            <div class="medical-page-sheet rounded-3xl p-5 sm:p-7 space-y-4 shadow-sm border border-slate-200 bg-blue-50/30">
                <div class="flex items-center justify-between pb-3 border-b-2 border-slate-900 flex-wrap gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-black text-sm shadow-2xs">
                            <i class="fa-solid fa-bed-pulse"></i>
                        </div>
                        <div>
                            <h4 class="text-xs sm:text-sm font-black uppercase tracking-tight text-slate-900">Inpatient Bed Monitoring Archive</h4>
                            <div class="text-[10px] text-slate-500 font-bold">${unlinkedObs.length} Hourly Bed Logs &amp; Monitor Check-ins</div>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    ${unlinkedObs.map((obs, obsIdx) => {
                        const hasPulse = obs.vital_pulse && obs.vital_pulse !== '-';
                        const hasBp = obs.vital_bp && obs.vital_bp !== '-';
                        const hasSpo2 = obs.vital_spo2 && obs.vital_spo2 !== '-';
                        const hasTemp = obs.vital_temp && obs.vital_temp !== '-';
                        const hasResp = obs.vital_resp && obs.vital_resp !== '-';
                        const obsTime = obs.observed_time_12h || '';
                        const obsDate = formatFullDate(obs.observed_date);

                        const obsImgs = obs.images || [];
                        const obsGallery = obsImgs.map(img => ({
                            url: img.image_path,
                            thumb_url: img.thumbnail_path || img.image_path,
                            title: `Bed ${obs.bed_number} Monitor Snapshot (${obsTime})`,
                            subtitle: `Round: ${obs.observation_hour || 'Hourly Check'} • ${obsDate} at ${obsTime}`,
                            category: 'Bed Monitor'
                        }));
                        const obsGalleryJson = JSON.stringify(obsGallery).replace(/"/g, '&quot;');

                        return `
                            <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-[#E2D9CC] shadow-2xs space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-[#E2D9CC]/70">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#0F6B58]"></span>
                                        <strong class="text-xs sm:text-sm font-black text-[#182026] cp-num">${escapeHtml(obs.observation_hour || 'Hourly Round')} &bull; Bed #${escapeHtml(obs.bed_number || 'General')}</strong>
                                        <span class="text-xs font-black text-[#0F6B58] bg-[#E7F5F1] px-2 py-0.5 rounded-lg border border-[#A7DFD2] cp-num">${escapeHtml(obsTime)}</span>
                                        <span class="text-[10px] text-[#5C6470] cp-num">&bull; ${obsDate}</span>
                                    </div>
                                    <div class="text-[11px] text-[#5C6470] font-medium">
                                        Recorded by: <span class="font-bold text-[#182026]">${escapeHtml(obs.recorded_by_name || 'Nurse')}</span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs">
                                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                                        <span class="text-[9px] font-black uppercase text-[#5C6470] block">Pulse</span>
                                        <span class="font-black text-[#182026] text-sm cp-num">${hasPulse ? obs.vital_pulse + ' bpm' : '--'}</span>
                                    </div>
                                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                                        <span class="text-[9px] font-black uppercase text-[#5C6470] block">Blood Pressure</span>
                                        <span class="font-black text-[#182026] text-sm cp-num">${hasBp ? obs.vital_bp : '--'}</span>
                                    </div>
                                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                                        <span class="text-[9px] font-black uppercase text-[#5C6470] block">SpO2 Oxygen</span>
                                        <span class="font-black text-[#0F6B58] text-sm cp-num">${hasSpo2 ? obs.vital_spo2 : '--'}</span>
                                    </div>
                                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center">
                                        <span class="text-[9px] font-black uppercase text-[#5C6470] block">Temperature</span>
                                        <span class="font-black text-[#182026] text-sm cp-num">${hasTemp ? obs.vital_temp : '--'}</span>
                                    </div>
                                    <div class="bg-[#FAF7F2] rounded-xl p-2 border border-[#E2D9CC] text-center col-span-2 sm:col-span-1">
                                        <span class="text-[9px] font-black uppercase text-[#5C6470] block">Resp Rate</span>
                                        <span class="font-black text-[#182026] text-sm cp-num">${hasResp ? obs.vital_resp : '--'}</span>
                                    </div>
                                </div>

                                ${obs.notes ? `
                                    <div class="text-xs text-[#4B5563] bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC] font-medium">
                                        <span class="font-bold text-[#182026]">Notes:</span> ${escapeHtml(obs.notes)}
                                    </div>
                                ` : ''}

                                ${obsImgs.length > 0 ? `
                                    <div class="pt-1">
                                        <div class="text-[10px] font-black uppercase tracking-wider text-[#5C6470] mb-1.5 flex items-center gap-1.5">
                                            <i class="fa-solid fa-camera text-[#A8432A]"></i>
                                            <span class="cp-num">Monitor Photos (${obsImgs.length}):</span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                                            ${obsImgs.map((img, imgIdx) => `
                                                <button type="button" onclick="openGalleryLightbox(${obsGalleryJson}, ${imgIdx})" class="relative group rounded-xl overflow-hidden border border-[#E2D9CC] bg-[#FAF7F2] p-1 h-48 sm:h-52 block w-full cursor-pointer hover:border-[#A8432A] transition shadow-2xs">
                                                    <img src="${img.thumbnail_path || img.image_path}" class="w-full h-full object-contain rounded-lg">
                                                    <div class="absolute inset-0 bg-[#182026]/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                                        <span class="px-3 py-1.5 rounded-xl bg-[#182026]/95 text-white text-xs font-bold flex items-center gap-1.5 shadow-md">
                                                            <i class="fa-solid fa-expand text-[#F2C9BE]"></i> Tap to Zoom Monitor
                                                        </span>
                                                    </div>
                                                </button>
                                            `).join('')}
                                        </div>
                                    </div>
                                ` : ''}
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>
        `;
    }

    container.innerHTML = sheetsHtml;

    // Load More Button
    if (loadMoreWrapper) {
        if (appointments.length > medicalBookVisibleCount) {
            loadMoreWrapper.innerHTML = `
                <button type="button" onclick="loadMoreMedicalRecords()" class="cp-btn cp-btn-ink min-h-[44px] px-5 py-2.5 rounded-xl font-black text-xs transition shadow-xs cursor-pointer flex items-center gap-2 mx-auto">
                    <i class="fa-solid fa-circle-chevron-down text-[#F2C9BE]"></i>
                    <span class="cp-num">Load More Visit Sheets (+4) &bull; ${appointments.length - medicalBookVisibleCount} Remaining</span>
                </button>
            `;
        } else {
            loadMoreWrapper.innerHTML = `
                <div class="text-[11px] text-[#5C6470] font-bold cp-num">
                    All ${appointments.length} consultation visit records loaded.
                </div>
            `;
        }
    }
}

function loadMoreMedicalRecords() {
    medicalBookVisibleCount += 4;
    if (patientDossierData) {
        renderMedicalBookSheets(patientDossierData);
    }
}

function setDossierBookTab(tabId) {
    if (tabId === 'tab-bed-logs' || tabId === 'tab-rx' || tabId === 'tab-notes') {
        switchMedicalFileFolder('appointments');
    } else if (tabId === 'tab-reports') {
        switchMedicalFileFolder('normal');
    } else {
        switchMedicalFileFolder('normal');
    }
}

// 6. UPLOAD, CAMERA & GALLERY HANDLERS (SIMPLE, ROBUST, LOW-MEMORY)
// ========================================================
let patientDocStagedUploadFiles = [];
let patientDocCameraStream = null;
let patientDocCameraFacingMode = 'environment'; // Rear camera for documents / scans

// A. Image Compression to avoid Android out-of-memory crashes
async function compressImageFile(file, maxWidth = 1200, maxHeight = 1200, quality = 0.75) {
    if (!file.type || !file.type.startsWith('image/')) {
        return file;
    }
    return new Promise((resolve) => {
        const img = new Image();
        const objUrl = URL.createObjectURL(file);
        img.onload = () => {
            URL.revokeObjectURL(objUrl);
            let w = img.naturalWidth || img.width;
            let h = img.naturalHeight || img.height;
            if (w > maxWidth || h > maxHeight) {
                const ratio = Math.min(maxWidth / w, maxHeight / h);
                w = Math.round(w * ratio);
                h = Math.round(h * ratio);
            }
            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'medium';
            ctx.drawImage(img, 0, 0, w, h);
            canvas.toBlob((blob) => {
                const compressed = blob ? new File([blob], (file.name || 'scan.jpg').replace(/\.[^/.]+$/, ".jpg"), { type: 'image/jpeg' }) : file;
                resolve(compressed);
            }, 'image/jpeg', quality);
        };
        img.onerror = () => {
            URL.revokeObjectURL(objUrl);
            resolve(file);
        };
        img.src = objUrl;
    });
}

// B. Staged Files Management
async function handleStagedFileSelection(input) {
    if (!input.files || input.files.length === 0) return;
    const files = Array.from(input.files);
    for (const f of files) {
        await addStagedFile(f);
    }
    input.value = ''; // Reset input so re-selecting same file fires onchange
}

async function addStagedFile(file) {
    // Compress image to protect mobile browser RAM
    const readyFile = file.type.startsWith('image/') ? await compressImageFile(file, 1200, 1200, 0.75) : file;
    patientDocStagedUploadFiles.push({
        id: 'stg_' + Math.random().toString(36).substr(2, 9),
        file: readyFile,
        name: readyFile.name,
        size: readyFile.size,
        previewUrl: readyFile.type.startsWith('image/') ? URL.createObjectURL(readyFile) : null,
        isImage: readyFile.type.startsWith('image/')
    });
    renderStagedFilesPreview();
}

function removeStagedFile(id) {
    const idx = patientDocStagedUploadFiles.findIndex(f => f.id === id);
    if (idx !== -1) {
        if (patientDocStagedUploadFiles[idx].previewUrl) URL.revokeObjectURL(patientDocStagedUploadFiles[idx].previewUrl);
        patientDocStagedUploadFiles.splice(idx, 1);
        renderStagedFilesPreview();
    }
}

function clearStagedFiles() {
    patientDocStagedUploadFiles.forEach(f => {
        if (f.previewUrl) URL.revokeObjectURL(f.previewUrl);
    });
    patientDocStagedUploadFiles = [];
    renderStagedFilesPreview();
}

function renderStagedFilesPreview() {
    const container = document.getElementById('quick-files-preview-container');
    const list = document.getElementById('quick-files-preview-list');
    const countEl = document.getElementById('staged-files-count');
    const submitBtn = document.getElementById('btn-quick-upload-submit');
    const submitLabel = document.getElementById('btn-quick-upload-label');

    if (!container || !list) return;

    if (patientDocStagedUploadFiles.length === 0) {
        container.classList.add('hidden');
        if (countEl) countEl.textContent = '0';
        if (submitLabel) submitLabel.textContent = 'Upload Now';
        return;
    }

    container.classList.remove('hidden');
    if (countEl) countEl.textContent = patientDocStagedUploadFiles.length;
    if (submitLabel) submitLabel.textContent = `Upload Now (${patientDocStagedUploadFiles.length})`;

    list.innerHTML = patientDocStagedUploadFiles.map(item => `
        <div class="relative bg-white rounded-xl p-2 border border-slate-200 shadow-2xs group flex flex-col items-center">
            <button type="button" onclick="removeStagedFile('${item.id}')" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-[10px] shadow-sm cursor-pointer z-10" title="Remove">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="w-full h-24 rounded-lg bg-slate-950/5 flex items-center justify-center overflow-hidden mb-1.5">
                ${item.isImage ? `
                    <img src="${item.previewUrl}" class="w-full h-full object-contain rounded">
                ` : `
                    <i class="fa-solid fa-file-pdf text-3xl text-rose-500"></i>
                `}
            </div>
            <div class="text-[10px] font-bold text-slate-800 truncate w-full text-center" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</div>
            <div class="text-[9px] text-slate-400 font-semibold">${(item.size / 1024).toFixed(0)} KB</div>
        </div>
    `).join('');
}

// C. Direct Camera Handling (Native + In-App Viewfinder)
function triggerPhoneCamera() {
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    if (!isMobile && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        openPatientCameraModal();
    } else {
        const camInput = document.getElementById('quick-camera-input');
        if (camInput) camInput.click();
    }
}

async function openPatientCameraModal() {
    const modal = document.getElementById('modal-patient-camera');
    const video = document.getElementById('patient-camera-video');
    const indicator = document.getElementById('camera-loading-indicator');
    if (!modal || !video) return;

    modal.style.display = 'flex';
    modal.classList.remove('hidden');
    if (indicator) indicator.classList.remove('hidden');

    try {
        if (patientDocCameraStream) {
            patientDocCameraStream.getTracks().forEach(t => t.stop());
        }
        patientDocCameraStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: patientDocCameraFacingMode },
                width: { ideal: 1920 },
                height: { ideal: 1080 }
            },
            audio: false
        });
        video.srcObject = patientDocCameraStream;
        await video.play();
        if (indicator) indicator.classList.add('hidden');
    } catch (err) {
        console.warn("In-browser camera unavailable, falling back to native:", err);
        fallbackToNativeCamera();
    }
}

function fallbackToNativeCamera() {
    closePatientCamera();
    const camInput = document.getElementById('quick-camera-input');
    if (camInput) camInput.click();
}

function closePatientCamera() {
    const modal = document.getElementById('modal-patient-camera');
    const video = document.getElementById('patient-camera-video');
    if (patientDocCameraStream) {
        patientDocCameraStream.getTracks().forEach(t => t.stop());
        patientDocCameraStream = null;
    }
    if (video) video.srcObject = null;
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

async function switchCameraFacingMode() {
    patientDocCameraFacingMode = patientDocCameraFacingMode === 'environment' ? 'user' : 'environment';
    await openPatientCameraModal();
}

async function snapCameraFrame() {
    const video = document.getElementById('patient-camera-video');
    const canvas = document.getElementById('patient-camera-canvas');
    if (!video || !canvas) return;

    const w = video.videoWidth || 1280;
    const h = video.videoHeight || 720;
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, w, h);

    canvas.toBlob(async (blob) => {
        if (blob) {
            const fileName = `camera_snap_${Date.now()}.jpg`;
            const file = new File([blob], fileName, { type: 'image/jpeg' });
            await addStagedFile(file);
            showToast("Photo Captured", "Photo captured! Tap Upload Now to save.", "success");
        }
        closePatientCamera();
    }, 'image/jpeg', 0.85);
}

// D. Upload Submission to api/files.php?action=upload
async function handleQuickFileUpload(e) {
    if (e) e.preventDefault();
    if (patientDocStagedUploadFiles.length === 0) {
        showToast("No Files Staged", "Please snap a camera photo or choose files first.", "error");
        return;
    }

    const btn = document.getElementById('btn-quick-upload-submit');
    const label = document.getElementById('btn-quick-upload-label');
    const titleInput = document.getElementById('quick-file-title');
    const customTitle = titleInput ? titleInput.value.trim() : '';

    if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-75', 'cursor-not-allowed');
    }
    if (label) label.textContent = 'Uploading...';

    try {
        const formData = new FormData();
        formData.append('patient_id', currentPatientId);
        formData.append('is_bed_time', '0'); // Normal files
        formData.append('category', 'Scan Report');
        if (customTitle) {
            formData.append('title', customTitle);
        }

        patientDocStagedUploadFiles.forEach((item) => {
            formData.append('files[]', item.file, item.name);
        });

        const res = await fetch('api/files.php?action=upload', {
            method: 'POST',
            body: formData
        });
        const json = await res.json();

        if (json.status === 'success') {
            showToast("Upload Complete", "Patient scan reports uploaded successfully!", "success");
            clearStagedFiles();
            if (titleInput) titleInput.value = '';
            // Reload patient dossier to refresh all galleries
            await loadPatientMasterData();
        } else {
            showToast("Upload Failed", json.message || "Failed to upload file.", "error");
        }
    } catch (err) {
        console.error("Upload error:", err);
        showToast("Server Error", "Server error during upload. Please try again.", "error");
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.classList.remove('opacity-75', 'cursor-not-allowed');
        }
        if (label) label.textContent = patientDocStagedUploadFiles.length > 0 ? `Upload Now (${patientDocStagedUploadFiles.length})` : 'Upload Now';
    }
}

// E. Normal Files Gallery Renderer (Strictly excludes bed time reports)
function renderDocumentGallery(files) {
    const grid = document.getElementById('patient-files-grid');
    const countEl = document.getElementById('normal-files-count');
    const filterAllEl = document.getElementById('filter-cnt-all');
    if (!grid) return;

    if (!window.currentUserIsAdmin && !window.currentUserCanViewFiles) {
        grid.innerHTML = `
            <div class="col-span-full py-8 text-center text-slate-500 bg-amber-50/60 rounded-2xl border border-amber-200">
                <i class="fa-solid fa-lock text-amber-600 text-2xl mb-1.5"></i>
                <div class="text-xs font-bold text-slate-800">File viewing is restricted on your account.</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Your staff account is authorized for Upload-Only.</div>
            </div>
        `;
        if (countEl) countEl.textContent = '0';
        if (filterAllEl) filterAllEl.textContent = '0';
        return;
    }

    // Filter out hourly bed monitor images from normal clinical documents gallery
    const normalFiles = (files || []).filter(f => {
        const cat = (f.category || '').toLowerCase();
        return cat !== 'admission monitor' && cat !== 'hourly bed monitor' && cat !== 'bed observation' && !cat.includes('monitor');
    });

    if (countEl) countEl.textContent = normalFiles.length;
    if (filterAllEl) filterAllEl.textContent = normalFiles.length;

    if (!normalFiles || normalFiles.length === 0) {
        grid.innerHTML = `
            <div class="col-span-full text-center py-12 text-slate-400 bg-slate-50/80 rounded-2xl border border-dashed border-slate-200 text-xs font-bold space-y-2">
                <i class="fa-solid fa-folder-open text-3xl text-slate-300"></i>
                <div>No normal scan reports or clinical documents uploaded yet.</div>
                <div class="text-[11px] text-slate-400 font-medium">Use the "Camera Capture" or "Choose Files" button above to add patient reports.</div>
            </div>
        `;
        return;
    }

    const visibleFiles = normalFiles.slice(0, patientFilesVisibleCount);
    let html = visibleFiles.map(f => {
        const formattedDocDate = formatFullDate(f.file_date || f.formatted_date);
        const fileName = f.title || f.file_name || 'Medical Document';
        const isPdf = (f.mime_type && f.mime_type.includes('pdf')) || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'));

        return `
        <div class="bg-white hover:bg-slate-50/90 rounded-2xl p-3 border border-slate-200 transition space-y-2.5 flex flex-col justify-between shadow-2xs hover:shadow-sm">
            <!-- Full Image / Document View without Cut -->
            <button type="button" onclick="openLightbox('${f.url}', '${escapeHtml(fileName)}', 'Uploaded on ${formattedDocDate}')" class="relative group rounded-xl overflow-hidden border border-slate-200 block w-full h-44 bg-slate-950/5 p-1.5 cursor-pointer">
                ${isPdf ? `
                    <div class="w-full h-full flex flex-col items-center justify-center text-slate-400">
                        <i class="fa-solid fa-file-pdf text-4xl text-rose-500 mb-1"></i>
                        <span class="text-[10px] font-black text-slate-700">PDF Document</span>
                    </div>
                ` : `
                    <img src="${f.thumb_url || f.url}" class="w-full h-full object-contain rounded-lg">
                `}
                <span class="absolute inset-0 bg-black/25 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs transition rounded-xl">
                    <i class="fa-solid fa-expand text-lg"></i>
                </span>
            </button>

            <div class="space-y-1">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[9px] font-black uppercase tracking-wider text-emerald-800 bg-emerald-100/80 px-2 py-0.5 rounded-md truncate max-w-[140px]">
                        ${escapeHtml(f.category || 'Scan Report')}
                    </span>
                    <span class="text-[10px] text-slate-400 font-bold shrink-0">
                        ${formattedDocDate}
                    </span>
                </div>
                <div class="text-xs font-black text-slate-900 truncate" title="${escapeHtml(fileName)}">
                    ${escapeHtml(fileName)}
                </div>
                ${f.highlight ? `
                    <div class="text-[10px] text-slate-500 font-medium truncate">
                        ${escapeHtml(f.highlight)}
                    </div>
                ` : ''}
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-[#E2D9CC]/70 text-xs font-bold">
                <a href="${f.url}" download class="min-h-[44px] sm:min-h-0 py-1 text-[#A8432A] hover:text-[#8F3721] flex items-center gap-1.5">
                    <i class="fa-solid fa-download text-[11px]"></i>
                    <span>Download</span>
                </a>
                <button type="button" onclick="openLightbox('${f.url}', '${escapeHtml(fileName)}', 'Uploaded on ${formattedDocDate}')" class="min-h-[44px] sm:min-h-0 py-1 text-[#182026] hover:text-[#A8432A] flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-eye text-[11px]"></i>
                    <span>Preview</span>
                </button>
            </div>
        </div>
        `;
    }).join('');

    // Load More Button
    if (normalFiles.length > patientFilesVisibleCount) {
        html += `
            <div class="col-span-full text-center pt-3">
                <button type="button" onclick="loadMorePatientFiles()" class="cp-btn cp-btn-secondary min-h-[44px] px-5 py-2.5 rounded-xl font-black text-xs transition cursor-pointer shadow-2xs flex items-center gap-2 mx-auto">
                    <i class="fa-solid fa-folder-open text-[#0F6B58]"></i>
                    <span class="cp-num">Load More (${normalFiles.length - patientFilesVisibleCount} more files)</span>
                </button>
            </div>
        `;
    }

    grid.innerHTML = html;
}

function loadMorePatientFiles() {
    patientFilesVisibleCount += 8;
    if (patientDossierData && patientDossierData.files) {
        renderDocumentGallery(patientDossierData.files);
    }
}

function filterPatientFiles(category) {
    if (!patientDossierData || !patientDossierData.files) return;

    ['all', 'scans', 'rx', 'lab'].forEach(id => {
        const btn = document.getElementById('pat-file-filter-' + id);
        if (btn) {
            btn.className = "px-3 py-1.5 min-h-[44px] sm:min-h-0 rounded-lg bg-[#FAF7F2] hover:bg-white border border-[#E2D9CC] text-[#4B5563] text-[11px] font-bold transition cursor-pointer inline-flex items-center";
        }
    });

    const activeBtn = (category === 'all') ? document.getElementById('pat-file-filter-all') :
                     (category.toLowerCase().includes('scan')) ? document.getElementById('pat-file-filter-scans') :
                     (category.toLowerCase().includes('presc')) ? document.getElementById('pat-file-filter-rx') :
                     (category.toLowerCase().includes('lab')) ? document.getElementById('pat-file-filter-lab') : null;
    if (activeBtn) {
        activeBtn.className = "px-3 py-1.5 min-h-[44px] sm:min-h-0 rounded-lg bg-[#182026] text-white border border-[#182026] text-[11px] font-bold transition cursor-pointer inline-flex items-center";
    }

    if (category === 'all') {
        renderDocumentGallery(patientDossierData.files);
    } else {
        const filtered = patientDossierData.files.filter(f => {
            const cat = (f.category || '').toLowerCase();
            return cat.includes(category.toLowerCase());
        });
        renderDocumentGallery(filtered);
    }
}

// 7. FULL INFO & EDIT PROFILE
// ========================================================
function renderFullInfoTable(appointments) {
    const tbody = document.getElementById('full-info-visits-tbody');
    const mobileEl = document.getElementById('full-info-visits-mobile');
    if (!tbody && !mobileEl) return;

    if (!appointments || appointments.length === 0) {
        if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-[#5C6470]">No past hospital visits recorded yet.</td></tr>`;
        if (mobileEl) mobileEl.innerHTML = `<div class="py-6 text-center text-xs text-[#5C6470] bg-[#FAF7F2] rounded-xl border border-[#E2D9CC]">No past hospital visits recorded yet.</div>`;
        return;
    }

    if (mobileEl) {
        mobileEl.innerHTML = appointments.map(a => `
            <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="cp-mono cp-num font-black text-[#182026]">APP-${String(a.id).padStart(4, '0')}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">${escapeHtml(a.status || 'Active')}</span>
                </div>
                <div class="font-bold text-[#182026]">${escapeHtml(a.doctor_name || 'General Doctor')} <span class="text-[#5C6470] font-medium">&bull; ${escapeHtml(a.dept || 'General OPD')}</span></div>
                <div class="flex items-center justify-between gap-2 text-[11px] text-[#4B5563]">
                    <span class="cp-num">${formatFullDate(a.date)} &bull; ${escapeHtml(a.slot || '')}</span>
                    ${a.bed_number ? `<span class="cp-num bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE] font-bold px-2 py-0.5 rounded">Bed #${escapeHtml(a.bed_number)}</span>` : '<span class="text-[#5C6470]">Outpatient</span>'}
                </div>
            </div>
        `).join('');
    }

    if (tbody) {
        tbody.innerHTML = appointments.map(a => `
            <tr class="hover:bg-[#FAF7F2] transition">
                <td class="py-3 px-4 cp-mono cp-num font-black text-[#182026]">APP-${String(a.id).padStart(4, '0')}</td>
                <td class="py-3 px-4 font-semibold text-[#182026] cp-num">${formatFullDate(a.date)} &bull; ${escapeHtml(a.slot || '')}</td>
                <td class="py-3 px-4 font-bold text-[#182026]">${escapeHtml(a.doctor_name || 'General Doctor')}</td>
                <td class="py-3 px-4 text-[#4B5563]">${escapeHtml(a.dept || 'General OPD')}</td>
                <td class="py-3 px-4">${a.bed_number ? `<span class="cp-num bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE] font-black px-2 py-0.5 rounded">Bed #${escapeHtml(a.bed_number)}</span>` : '<span class="text-[#5C6470]">Outpatient</span>'}</td>
                <td class="py-3 px-4 text-right font-bold text-[#0F6B58]">${escapeHtml(a.status || 'Active')}</td>
            </tr>
        `).join('');
    }
}

function openEditProfile() {
    const modal = document.getElementById('modal-edit-profile');
    if (modal) modal.classList.remove('hidden');
}

async function submitEditProfile(e) {
    e.preventDefault();
    const form = document.getElementById('edit-profile-form');
    const btn = document.getElementById('btn-save-profile-edit');
    if (!form || !btn) return;

    btn.disabled = true;
    btn.innerHTML = `<i class="fa-solid fa-hourglass-half mr-1"></i> Saving...`;

    try {
        const formData = new FormData(form);
        const res = await fetch('api/patients.php?action=update', {
            method: 'POST',
            body: formData
        });
        const json = await res.json();

        if (json.status === 'success') {
            showToast("Profile Updated", "Demographics updated successfully!", "success");
            document.getElementById('modal-edit-profile').classList.add('hidden');
            setTimeout(() => { location.reload(); }, 800);
        } else {
            showToast("Update Failed", json.message || "Failed to update profile", "error");
        }
    } catch(err) {
        showToast("Network Error", "Error updating patient profile.", "error");
    } finally {
        btn.disabled = false;
        btn.innerHTML = `Save Changes`;
    }
}

// ========================================================
// 8. LIGHTBOX PREVIEWER WITH MOBILE TOUCH SWIPE & FINDER FILMSTRIP
// ========================================================
function openGalleryLightbox(items, startIndex = 0) {
    if (!items || items.length === 0) return;
    activeLightboxItems = items;
    activeLightboxIndex = startIndex >= 0 && startIndex < items.length ? startIndex : 0;

    const modal = document.getElementById('modal-image-lightbox');
    if (!modal) return;

    modal.style.display = 'flex';
    modal.classList.remove('hidden');

    initLightboxSwipe();
    showCurrentLightboxItem();
}

function openLightbox(url, title, subtitle) {
    // Backwards-compatible single item or gallery lookup
    if (activeLightboxItems && activeLightboxItems.length > 0) {
        const foundIdx = activeLightboxItems.findIndex(i => i.url === url);
        if (foundIdx !== -1) {
            openGalleryLightbox(activeLightboxItems, foundIdx);
            return;
        }
    }
    const singleItem = [{
        url: url,
        thumb_url: url,
        title: title || 'Medical Record Document',
        subtitle: subtitle || 'BHOOMA Medicare Hospital',
        category: 'Document'
    }];
    openGalleryLightbox(singleItem, 0);
}

function showCurrentLightboxItem() {
    if (!activeLightboxItems || activeLightboxItems.length === 0) return;
    const item = activeLightboxItems[activeLightboxIndex];
    if (!item) return;

    const img = document.getElementById('lightbox-img');
    const titleEl = document.getElementById('lightbox-title');
    const subEl = document.getElementById('lightbox-subtitle');
    const badgeEl = document.getElementById('lightbox-category-badge');
    const counterEl = document.getElementById('lightbox-counter-chip');
    const download = document.getElementById('lightbox-download-link');
    const prevBtn = document.getElementById('btn-lightbox-prev');
    const nextBtn = document.getElementById('btn-lightbox-next');

    lightboxRotationAngle = 0;
    if (img) {
        img.style.transform = `rotate(${lightboxRotationAngle}deg)`;
        img.src = item.url;
    }
    if (titleEl) titleEl.textContent = item.title || 'Medical Document';
    if (subEl) subEl.textContent = item.subtitle || 'BHOOMA Medicare Hospital';
    if (badgeEl) badgeEl.textContent = item.category || 'Document';
    if (counterEl) counterEl.textContent = `${activeLightboxIndex + 1} / ${activeLightboxItems.length}`;
    if (download) download.href = item.url;

    // Toggle nav buttons
    if (prevBtn) prevBtn.style.display = activeLightboxItems.length > 1 ? 'flex' : 'none';
    if (nextBtn) nextBtn.style.display = activeLightboxItems.length > 1 ? 'flex' : 'none';

    renderLightboxFinderStrip();
}

function renderLightboxFinderStrip() {
    const strip = document.getElementById('lightbox-finder-strip');
    const container = document.getElementById('lightbox-finder-container');
    if (!strip || !container) return;

    if (activeLightboxItems.length <= 1) {
        container.style.display = 'none';
        return;
    }
    container.style.display = 'block';

    strip.innerHTML = activeLightboxItems.map((item, idx) => {
        const isActive = idx === activeLightboxIndex;
        return `
            <button type="button" onclick="jumpToLightboxItem(${idx})" id="lightbox-thumb-${idx}" class="relative shrink-0 w-14 h-14 sm:w-16 sm:h-16 rounded-xl overflow-hidden border-2 transition-all cursor-pointer p-0.5 bg-[#182026] ${isActive ? 'border-[#A8432A] ring-2 ring-[#A8432A] scale-105' : 'border-[#4B5563] opacity-60 hover:opacity-100'}">
                <img src="${item.thumb_url || item.url}" class="w-full h-full object-contain rounded-lg">
                <span class="absolute bottom-0.5 right-0.5 bg-[#182026]/90 text-[8px] cp-mono cp-num px-1 rounded text-white font-bold">${idx + 1}</span>
            </button>
        `;
    }).join('');

    setTimeout(() => {
        const activeThumb = document.getElementById(`lightbox-thumb-${activeLightboxIndex}`);
        if (activeThumb) {
            activeThumb.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
    }, 50);
}

function jumpToLightboxItem(idx) {
    if (idx >= 0 && idx < activeLightboxItems.length) {
        activeLightboxIndex = idx;
        showCurrentLightboxItem();
    }
}

function lightboxNext() {
    if (!activeLightboxItems || activeLightboxItems.length <= 1) return;
    activeLightboxIndex = (activeLightboxIndex + 1) % activeLightboxItems.length;
    showCurrentLightboxItem();
}

function lightboxPrev() {
    if (!activeLightboxItems || activeLightboxItems.length <= 1) return;
    activeLightboxIndex = (activeLightboxIndex - 1 + activeLightboxItems.length) % activeLightboxItems.length;
    showCurrentLightboxItem();
}

function closeLightbox() {
    const modal = document.getElementById('modal-image-lightbox');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

function rotateLightboxImage() {
    const img = document.getElementById('lightbox-img');
    if (!img) return;
    lightboxRotationAngle = (lightboxRotationAngle + 90) % 360;
    img.style.transform = `rotate(${lightboxRotationAngle}deg)`;
}

// Mobile Touch Swipe Handling
let isLightboxSwipeInitialized = false;
function initLightboxSwipe() {
    if (isLightboxSwipeInitialized) return;
    const swipeArea = document.getElementById('lightbox-swipe-area');
    if (!swipeArea) return;

    swipeArea.addEventListener('touchstart', (e) => {
        if (e.touches.length === 1) {
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
        }
    }, { passive: true });

    swipeArea.addEventListener('touchend', (e) => {
        if (e.changedTouches.length === 1) {
            touchEndX = e.changedTouches[0].clientX;
            touchEndY = e.changedTouches[0].clientY;
            handleLightboxSwipe();
        }
    }, { passive: true });

    isLightboxSwipeInitialized = true;
}

function handleLightboxSwipe() {
    const diffX = touchEndX - touchStartX;
    const diffY = touchEndY - touchStartY;
    if (Math.abs(diffX) > 40 && Math.abs(diffX) > Math.abs(diffY)) {
        if (diffX < 0) {
            // Swiped left -> next
            lightboxNext();
        } else {
            // Swiped right -> prev
            lightboxPrev();
        }
    }
}

// Global Keyboard Navigation
window.addEventListener('keydown', (e) => {
    const modal = document.getElementById('modal-image-lightbox');
    if (!modal || modal.style.display === 'none' || modal.classList.contains('hidden')) return;

    if (e.key === 'ArrowRight') {
        lightboxNext();
    } else if (e.key === 'ArrowLeft') {
        lightboxPrev();
    } else if (e.key === 'Escape') {
        closeLightbox();
    }
});

// ========================================================
// 9. SHARE STAFF QR
// ========================================================
function shareStaffQRToDoctor() {
    const text = `🏥 *PATIENT HEALTH RECORD - <?= strtoupper(htmlspecialchars($hospital_name)) ?>*\n` +
                 `👤 *Patient:* <?= addslashes($fullName) ?> (ID: <?= addslashes($patient_id) ?>)\n` +
                 `🩸 *Blood:* <?= addslashes($blood ?: 'N/A') ?>  |  🚻 *Age/Sex:* <?= addslashes($age ?: '--') ?> / <?= addslashes($gender ?: '--') ?>\n` +
                 `🔗 *Profile Link:* <?= addslashes($fullProfileUrl) ?>`;
    
    if (navigator.share) {
        navigator.share({
            title: `Patient Health Record: <?= addslashes($fullName) ?>`,
            text: text,
            url: "<?= addslashes($fullProfileUrl) ?>"
        }).catch(() => {});
    } else {
        const waUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(text)}`;
        window.open(waUrl, '_blank');
    }
}
</script>


<!-- Interactive In-Browser Camera Viewfinder Modal -->
<div id="modal-patient-camera" class="hidden fixed inset-0 z-[200] flex items-center justify-center p-3 sm:p-5 bg-[#182026]/85" style="display: none;">
    <div class="bg-[#182026] rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-[#4B5563] flex flex-col relative" onclick="event.stopPropagation()">
        <!-- Top Controls -->
        <div class="p-3.5 bg-[#11171B] flex items-center justify-between text-white border-b border-[#4B5563]/60">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#A8432A]"></span>
                <span class="text-xs font-black uppercase tracking-wider">Live Document Camera</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="switchCameraFacingMode()" class="min-w-[44px] min-h-[44px] sm:min-w-8 sm:min-h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-xs transition cursor-pointer" title="Flip Camera">
                    <i class="fa-solid fa-camera-rotate"></i>
                </button>
                <button type="button" onclick="closePatientCamera()" class="min-w-[44px] min-h-[44px] sm:min-w-8 sm:min-h-8 rounded-xl bg-white/10 hover:bg-[#C81E1E] text-white flex items-center justify-center text-xs transition cursor-pointer" title="Close Camera">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Video Viewfinder -->
        <div class="relative bg-black aspect-[4/3] w-full flex items-center justify-center overflow-hidden">
            <video id="patient-camera-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
            <canvas id="patient-camera-canvas" class="hidden"></canvas>
            <div id="camera-loading-indicator" class="absolute inset-0 flex flex-col items-center justify-center bg-[#182026]/80 text-white text-xs font-bold gap-2.5">
                <span class="cp-skel inline-block w-12 h-2 rounded-full opacity-75"></span>
                <span>Opening Camera Device...</span>
            </div>
        </div>

        <!-- Shutter Bar -->
        <div class="p-4 bg-[#11171B] flex items-center justify-between border-t border-[#4B5563]/60">
            <button type="button" onclick="fallbackToNativeCamera()" class="min-h-[44px] px-2 text-[#CBBFA9] hover:text-white text-xs font-bold flex items-center gap-1.5 transition cursor-pointer">
                <i class="fa-solid fa-mobile-screen"></i>
                <span>Native Camera</span>
            </button>
            <button type="button" onclick="snapCameraFrame()" class="w-16 h-16 rounded-full border-4 border-white bg-[#A8432A] hover:bg-[#8F3721] active:scale-90 transition flex items-center justify-center shadow-lg cursor-pointer" title="Snap Photo">
                <i class="fa-solid fa-camera text-white text-xl"></i>
            </button>
            <button type="button" onclick="closePatientCamera()" class="min-h-[44px] px-2 text-[#CBBFA9] hover:text-[#FCA5A5] text-xs font-bold transition cursor-pointer">
                Cancel
            </button>
        </div>
    </div>
</div>

<?php
include __DIR__ . '/includes/beds/observation_panel.php';
include __DIR__ . '/includes/dossier/summary_pdf_trigger.php';
include __DIR__ . '/includes/components/patient_qr_card_modal.php';
include __DIR__ . '/includes/components/media_lightbox.php';
include __DIR__ . '/includes/components/invoice_drawer.php';
?>
<?php include 'includes/footer.php'; ?>
