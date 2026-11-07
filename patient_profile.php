<?php
require_once 'auth.php';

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

if (!$patient) {
    if ($isStaffLoggedIn) {
        include 'includes/header.php';
        ?>
        <div class="max-w-xl mx-auto my-12 bg-white rounded-3xl p-8 shadow-xl border border-slate-200 text-center space-y-4">
            <div class="w-16 h-16 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center text-3xl mx-auto shadow-inner">
                <i class="fa-solid fa-qrcode"></i>
            </div>
            <h2 class="text-xl font-black text-slate-900">Patient Record / QR Code Not Found</h2>
            <p class="text-xs text-slate-500 leading-relaxed">No patient record in the system matches the scanned QR token or MRN. Please verify the code or search the patient directory.</p>
            <div class="pt-2 flex flex-col sm:flex-row gap-2 justify-center">
                <button onclick="if(typeof openQRScannerModal === 'function'){openQRScannerModal();}else{window.location.href='patients.php';}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl font-bold text-xs transition flex items-center justify-center gap-1.5 shadow">
                    <i class="fa-solid fa-camera"></i> Scan Another QR
                </button>
                <a href="patients.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl font-bold text-xs transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-address-book"></i> Patient Directory
                </a>
            </div>
        </div>
        <?php 
        include 'includes/footer.php';
    } else {
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Patient Not Found | CarePulse Hospital</title>
            <script src="https://cdn.tailwindcss.com"></script>
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
        </head>
        <body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-4 font-sans">
            <div class="max-w-md w-full bg-white border border-slate-200 rounded-3xl p-8 text-center space-y-4 shadow-xl">
                <div class="w-16 h-16 bg-rose-50 text-rose-500 rounded-2xl flex items-center justify-center text-3xl mx-auto border border-rose-100">
                    <i class="fa-solid fa-qrcode"></i>
                </div>
                <h1 class="text-xl font-black text-slate-900">QR Code Not Found</h1>
                <p class="text-xs text-slate-500 leading-relaxed">This QR code does not match any registered patient in the system. Please verify with hospital reception.</p>
                <div class="pt-2">
                    <a href="login.php" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white px-5 py-2.5 rounded-xl font-bold text-xs transition shadow-md">
                        <i class="fa-solid fa-user-doctor"></i> Doctor / Staff Sign In
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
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

$fullName = trim(($patient['name'] ?? '') . ' ' . ($patient['surname'] ?? ''));
if (empty($fullName)) $fullName = 'Patient Record';
$initials = strtoupper(substr($patient['name'] ?? 'P', 0, 1) . substr($patient['surname'] ?? 'R', 0, 1));

// Hospital name resolution
$hospital_id = $_SESSION['hospital_id'] ?? ($patient['hospital_id'] ?? 1);
$hospital_name = 'CarePulse Hospital';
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

// Phone masking for guests
$rawPhone = trim((string)($patient['phone'] ?? ''));
if (!empty($rawPhone)) {
    $cleanPhone = preg_replace('/[^0-9+]/', '', $rawPhone);
    if (strlen($cleanPhone) >= 8) {
        $maskedPhone = substr($cleanPhone, 0, 3) . '•••••' . substr($cleanPhone, -3);
    } else {
        $maskedPhone = $rawPhone;
    }
} else {
    $maskedPhone = 'Not provided';
}

$loginRedirectUrl = "login.php?redirect=" . urlencode("patient_profile.php?token=" . urlencode($token));

// =========================================================================
// VIEW 1: RESTRICTED COMPACT VIEW FOR UNLOGGED PATIENT / GUEST SCANNING QR
// Consistent with website UI (Light, Clean, Hospital Theme)
// =========================================================================
if (!$isStaffLoggedIn):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= htmlspecialchars($fullName) ?> — Patient Health Pass | <?= htmlspecialchars($hospital_name) ?></title>

    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="<?= htmlspecialchars($hospital_name) ?>" />
    <meta property="og:title" content="🏥 Patient Health Record: <?= htmlspecialchars($fullName) ?> (<?= htmlspecialchars($patient_id) ?>)" />
    <meta property="og:description" content="<?= htmlspecialchars($hospital_name) ?> — Verified clinical profile, prescriptions, and digital QR health dossier." />
    <meta property="og:image" content="<?= htmlspecialchars($qrImageUrl) ?>" />
    <meta property="og:image:secure_url" content="<?= htmlspecialchars($qrImageUrl) ?>" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="500" />
    <meta property="og:image:height" content="500" />
    <meta property="og:url" content="<?= htmlspecialchars($fullProfileUrl) ?>" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="Patient Health Record: <?= htmlspecialchars($fullName) ?>" />
    <meta name="twitter:description" content="<?= htmlspecialchars($hospital_name) ?> — View patient profile and prescriptions." />
    <meta name="twitter:image" content="<?= htmlspecialchars($qrImageUrl) ?>" />

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; 
            background-color: #f8fafc; 
            color: #1e293b; 
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 antialiased flex flex-col justify-between p-4 sm:p-6">

    <!-- Top Hospital Mini Brand -->
    <header class="max-w-md w-full mx-auto flex items-center justify-between py-2">
        <div class="flex items-center gap-2.5">
            <div class="w-10 h-10 rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-bold text-base shadow-sm">
                <i class="fa-solid fa-hospital"></i>
            </div>
            <div>
                <h1 class="text-sm font-extrabold text-slate-900 leading-tight"><?= htmlspecialchars($hospital_name) ?></h1>
                <p class="text-[11px] text-emerald-600 font-bold flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Digital Health Network</span>
                </p>
            </div>
        </div>
        <span class="text-xs font-bold text-slate-600 bg-white px-3 py-1 rounded-full border border-slate-200 shadow-2xs">
            <i class="fa-solid fa-lock text-emerald-600 mr-1"></i> Protected
        </span>
    </header>

    <!-- Main Compact Health Card (Website UI Match) -->
    <main class="max-w-md w-full mx-auto my-auto py-4 space-y-4">

        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 shadow-xl text-center space-y-5 relative overflow-hidden">
            <!-- Verified Pill & MRN -->
            <div class="flex items-center justify-center gap-2 relative z-10 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i> Verified Health Pass
                </span>
                <span class="font-mono text-slate-700 text-xs font-bold bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                    MRN: <?= htmlspecialchars($patient_id) ?>
                </span>
            </div>

            <!-- Patient Name & Demographics -->
            <div class="space-y-2 relative z-10">
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                    <?= htmlspecialchars($fullName) ?>
                </h2>

                <div class="flex flex-wrap items-center justify-center gap-1.5 text-xs font-semibold">
                    <?php if (!empty($age)): ?>
                        <span class="bg-slate-100 px-3 py-1 rounded-xl border border-slate-200 text-slate-700 font-bold">
                            <?= htmlspecialchars($age) ?> Yrs
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($gender)): ?>
                        <span class="bg-slate-100 px-3 py-1 rounded-xl border border-slate-200 text-slate-700 font-bold">
                            <?= htmlspecialchars($gender) ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($blood)): ?>
                        <span class="bg-rose-50 px-3 py-1 rounded-xl border border-rose-200 text-rose-700 font-bold">
                            <i class="fa-solid fa-droplet text-rose-500 mr-1 text-[11px]"></i><?= htmlspecialchars($blood) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Crisp QR Code Centerpiece -->
            <div class="relative z-10 py-1">
                <div class="bg-slate-50 p-4 rounded-3xl inline-block shadow-inner border-2 border-slate-200 transition-transform duration-200 hover:scale-105">
                    <img 
                        id="patient-qr-img" 
                        src="<?= htmlspecialchars($qrImageUrl) ?>" 
                        alt="Patient Lifetime QR Code" 
                        class="w-48 h-48 sm:w-56 sm:h-56 object-contain mx-auto block rounded-2xl bg-white p-2 border border-slate-100 shadow-xs" 
                    />
                </div>
                <div class="mt-3 text-xs font-medium text-slate-500 flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-qrcode text-indigo-600"></i>
                    <span>Show this QR code at hospital reception for instant check-in</span>
                </div>
            </div>

            <!-- Direct Share Button -->
            <div class="pt-2 relative z-10">
                <button 
                    id="btn-share-doctor" 
                    onclick="shareDirectToDoctor()" 
                    class="w-full bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white font-black py-3.5 px-5 rounded-2xl shadow-lg shadow-indigo-100 transition flex items-center justify-between gap-3 cursor-pointer group"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-share-nodes text-white"></i>
                        </div>
                        <div class="text-left">
                            <div class="text-[10px] uppercase tracking-wider font-extrabold text-indigo-200 leading-tight">Digital Clinical Dossier</div>
                            <div class="text-sm sm:text-base font-black tracking-tight leading-snug">Share with Doctor</div>
                        </div>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center text-white shrink-0 group-hover:translate-x-1 transition-transform">
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </div>
                </button>
            </div>
        </div>

        <!-- Doctor / Staff Sign In Access -->
        <div class="text-center pt-1">
            <a href="<?= htmlspecialchars($loginRedirectUrl) ?>" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-indigo-600 transition py-2 px-4 rounded-xl hover:bg-white border border-transparent hover:border-slate-200">
                <i class="fa-solid fa-user-doctor text-indigo-600"></i>
                <span>Doctor or Hospital Staff? Sign In here</span>
                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
            </a>
        </div>

    </main>

    <!-- Footer -->
    <footer class="max-w-md w-full mx-auto py-3 text-center text-xs text-slate-400">
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($hospital_name) ?> • CarePulse Digital Health</p>
    </footer>

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 bg-slate-900 text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-2.5 text-xs font-bold transition-all transform translate-y-16 opacity-0 pointer-events-none">
        <i id="toast-icon" class="fa-solid fa-circle-check text-emerald-400 text-sm"></i>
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
        profileUrl: "<?= addslashes($fullProfileUrl) ?>",
        qrImageUrl: "<?= addslashes($qrImageUrl) ?>",
        localQrImageUrl: "<?= addslashes($localQrImageUrl) ?>",
        qrToken: "<?= addslashes($token) ?>"
    };

    function generateShareText() {
        return `🏥 *PATIENT HEALTH RECORD - ${shareData.hospitalName.toUpperCase()}*\n` +
               `━━━━━━━━━━━━━━━━━━━━━\n` +
               `👤 *Patient:* ${shareData.patientName}\n` +
               `🆔 *MRN:* ${shareData.patientMrn}\n` +
               `🩸 *Blood:* ${shareData.patientBlood}  |  🎂 *Age/Sex:* ${shareData.patientAge} / ${shareData.patientGender}\n\n` +
               `📲 *PATIENT PROFILE LINK (Tap to Open):*\n` +
               `${shareData.profileUrl}\n\n` +
               `*(Doctor: Tap the link above to view verified medical records, prescriptions & diagnostic reports)*`;
    }

    async function shareDirectToDoctor() {
        const btn = document.getElementById('btn-share-doctor');
        const originalHtml = btn.innerHTML;
        
        btn.disabled = true;
        btn.innerHTML = `<span class="text-xs font-bold py-1 w-full text-center"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Sharing...</span>`;

        const text = generateShareText();

        try {
            if (navigator.clipboard) {
                await navigator.clipboard.writeText(text);
            }
        } catch(e) {}

        if (navigator.share) {
            try {
                await navigator.share({
                    title: `Patient Health Record: ${shareData.patientName} (${shareData.patientMrn})`,
                    text: text,
                    url: shareData.profileUrl
                });
                btn.innerHTML = originalHtml;
                btn.disabled = false;
                showToast("Shared successfully!", "fa-solid fa-check text-emerald-400");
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
        showToast("Patient profile link ready!", "fa-solid fa-link text-indigo-400");
        btn.innerHTML = originalHtml;
        btn.disabled = false;
    }

    let toastTimeout = null;
    function showToast(text, iconClass) {
        const toast = document.getElementById('toast');
        const toastText = document.getElementById('toast-text');
        const toastIcon = document.getElementById('toast-icon');

        if (!toast || !toastText) return;
        toastText.textContent = text;
        if (iconClass && toastIcon) toastIcon.className = iconClass;

        toast.classList.remove('translate-y-16', 'opacity-0', 'pointer-events-none');
        toast.classList.add('translate-y-0', 'opacity-100');

        if (toastTimeout) clearTimeout(toastTimeout);
        toastTimeout = setTimeout(() => {
            toast.classList.add('translate-y-16', 'opacity-0', 'pointer-events-none');
            toast.classList.remove('translate-y-0', 'opacity-100');
        }, 3200);
    }
    </script>
</body>
</html>
<?php
    exit;
endif;
?>

<?php
// =========================================================================
// VIEW 2: UNIFIED FULL PATIENT PROFILE (LOGGED IN STAFF / DOCTORS)
// Completely Redesigned: Clean, Intuitive, Simple for New Users
// Fully Responsive: Optimized for Both Desktop and Phone Views
// =========================================================================

// Check if patient already has an active appointment / token today or active in queue
$today = date('Y-m-d');
$todayApptStmt = $conn->prepare("
    SELECT a.*, d.name AS doctor_name, d.degree,
           GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', ') AS doctor_specialties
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

$activeTokenNum = null;
$activeApptCode = null;
if (!empty($existingTodayAppt['token_number']) && (int)$existingTodayAppt['token_number'] > 0) {
    $activeTokenNum = (int)$existingTodayAppt['token_number'];
}
if (!empty($existingTodayAppt['id'])) {
    $activeApptCode = sprintf("APP-%04d", (int)$existingTodayAppt['id']);
}
?>
<?php include 'includes/header.php'; ?>

<style>
/* Clean scrollbar utility */
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<!-- Top Notification Toast -->
<div id="toast" class="fixed bottom-6 right-6 z-50 bg-slate-900 text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-2.5 text-xs font-bold transition-all transform translate-y-16 opacity-0 pointer-events-none">
    <i id="toast-icon" class="fa-solid fa-circle-check text-emerald-400 text-sm"></i>
    <span id="toast-text">Notification</span>
</div>

<div class="max-w-7xl mx-auto space-y-4 sm:space-y-5 pb-20 px-3 sm:px-6">

    <!-- Top Navigation & Breadcrumb Bar -->
    <div class="flex items-center justify-between gap-3 pt-2">
        <div class="flex items-center gap-2">
            <a href="patients.php" class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 hover:text-indigo-600 transition bg-white px-3.5 py-2 rounded-xl border border-slate-200 shadow-2xs hover:border-slate-300">
                <i class="fa-solid fa-arrow-left text-indigo-600"></i>
                <span>Patients</span>
            </a>
            <span class="text-slate-300 hidden sm:inline">/</span>
            <span class="font-mono text-xs font-bold bg-slate-100 text-slate-700 px-3 py-1.5 rounded-xl border border-slate-200">
                MRN: <?= htmlspecialchars($patient_id) ?>
            </span>
        </div>

        <div class="flex items-center gap-2">
            <a href="queue.php" class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 hover:text-indigo-600 transition bg-white px-3.5 py-2 rounded-xl border border-slate-200 shadow-2xs hover:border-slate-300">
                <i class="fa-solid fa-users-line text-indigo-600"></i>
                <span class="hidden sm:inline">Live Queue</span>
            </a>
            <a href="online_consult.php?patient_id=<?= urlencode($patient_id) ?>" class="inline-flex items-center gap-2 text-xs font-bold text-blue-700 hover:text-blue-800 transition bg-blue-50 hover:bg-blue-100 px-3.5 py-2 rounded-xl border border-blue-200 shadow-2xs">
                <i class="fa-solid fa-laptop-medical text-blue-600"></i>
                <span class="hidden sm:inline">Online Consult</span>
            </a>
        </div>
    </div>

    <!-- ================= UNIFIED PATIENT HERO CARD ================= -->
    <div class="bg-white rounded-3xl p-4 sm:p-7 border border-slate-200/90 shadow-sm space-y-4 sm:space-y-5">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 sm:gap-6">
            
            <!-- Left: Avatar, Name & Demographics -->
            <div class="flex items-start sm:items-center gap-3.5 sm:gap-4">
                <div class="w-14 h-14 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-indigo-900 text-white font-black text-xl sm:text-3xl flex items-center justify-center shadow-md shadow-indigo-100 shrink-0 select-none" id="card-patient-initials">
                    <?= htmlspecialchars($initials) ?>
                </div>

                <div class="min-w-0 space-y-1.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl sm:text-3xl font-black text-slate-900 tracking-tight" id="card-patient-name"><?= htmlspecialchars($fullName) ?></h1>
                        <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200" id="card-patient-mrn">MRN: <?= htmlspecialchars($patient_id) ?></span>
                        
                        <span id="card-patient-status" class="text-xs font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Active Patient</span>
                        </span>


                        <!-- Active Token Badge Pill -->
                        <span id="top-token-badge-pill" class="<?= $activeTokenNum ? 'inline-flex' : 'hidden'; ?> font-mono text-slate-950 text-xs font-black bg-gradient-to-r from-amber-400 via-amber-300 to-yellow-400 px-3 py-1 rounded-lg border-2 border-amber-300 shadow-xs items-center gap-1.5 animate-pulse">
                            <i class="fa-solid fa-ticket text-slate-950"></i>
                            <span id="top-token-badge-text">TOKEN #<?= $activeTokenNum ? str_pad($activeTokenNum, 2, '0', STR_PAD_LEFT) : '--'; ?></span>
                            <span id="top-token-badge-code" class="bg-slate-950 text-amber-300 px-1.5 py-0.5 rounded text-[10px] tracking-wide font-black"><?= $activeApptCode ?: ''; ?></span>
                        </span>
                    </div>

                    <!-- Key Demographic Chips -->
                    <div class="flex items-center gap-2 text-xs text-slate-600 font-medium flex-wrap pt-0.5">
                        <span class="bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/80" id="card-patient-age-gender">
                            Age: <strong><?= htmlspecialchars($age ?: '--') ?></strong> • Gender: <strong><?= htmlspecialchars($gender ?: '--') ?></strong>
                        </span>

                        <span class="bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200 text-rose-700 font-bold" id="card-patient-blood">
                            🩸 Blood: <?= htmlspecialchars($blood ?: '--') ?>
                        </span>

                        <span class="bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/80 flex items-center gap-1.5" id="card-patient-phone">
                            📞 <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $patient['phone'] ?? '')) ?>" class="text-slate-800 hover:text-indigo-600 font-bold"><?= htmlspecialchars($patient['phone'] ?? 'Not provided') ?></a>
                            <?php if (!empty($patient['phone'])): ?>
                            <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $patient['phone'])) ?>" target="_blank" class="text-emerald-600 hover:text-emerald-700 font-bold ml-1" title="Open WhatsApp Chat">
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                            </a>
                            <?php endif; ?>
                        </span>

                        <?php if (!empty($patient['father_name'])): ?>
                        <span class="bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/80 text-slate-600">
                            Guardian: <strong class="text-slate-800"><?= htmlspecialchars($patient['father_name']) ?></strong>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Action Center with Clean Dropdown Menu (Mobile & Desktop Optimized) -->
            <div class="flex items-center gap-2 pt-1 xl:pt-0 shrink-0">
                <!-- Primary Action: Upload File (Directly Visible on Phone & Desktop) -->
                <?php if ($canUpload): ?>
                <button onclick="openUploadFileModal()" class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-500 hover:to-emerald-500 text-white font-black text-xs flex items-center justify-center gap-2 transition shadow-sm shadow-teal-100 cursor-pointer">
                    <i class="fa-solid fa-cloud-arrow-up text-sm"></i>
                    <span>+ Upload File</span>
                </button>
                <?php endif; ?>

                <!-- Elegant Actions Dropdown Menu (Contains all other tools) -->
                <div class="relative inline-block text-left" id="patient-dropdown-wrapper">
                    <button type="button" onclick="togglePatientDropdown(event)" id="patient-dropdown-btn" class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-extrabold text-xs flex items-center gap-2 transition border border-slate-200/90 shadow-2xs cursor-pointer">
                        <i class="fa-solid fa-bars text-indigo-600"></i>
                        <span>Actions</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-500 transition-transform duration-200" id="patient-dropdown-chevron"></i>
                    </button>

                    <!-- Dropdown Menu Box -->
                    <div id="patient-actions-dropdown" class="hidden absolute right-0 top-full mt-2 w-64 bg-white rounded-2xl shadow-2xl border border-slate-200 py-2 z-50 animate-in fade-in zoom-in-95 duration-150">
                        <div class="px-3.5 py-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100 flex items-center justify-between">
                            <span>Patient Actions</span>
                            <span class="text-slate-300 font-mono"><?= htmlspecialchars($patient_id) ?></span>
                        </div>

                        <!-- Today's Visit & Token -->
                        <button onclick="switchProfileTab('today'); closePatientDropdown();" class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-amber-50 hover:text-amber-900 flex items-center gap-2.5 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-ticket"></i>
                            </div>
                            <div>
                                <div class="font-bold leading-tight">Today's Visit &amp; Token</div>
                                <div class="text-[10px] text-slate-400 font-normal">View live queue &amp; token status</div>
                            </div>
                        </button>

                        <!-- Upload File (Always visible in dropdown on mobile) -->
                        <?php if ($canUpload): ?>
                        <button onclick="openUploadFileModal(); closePatientDropdown();" class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-teal-50 hover:text-teal-900 flex items-center gap-2.5 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-teal-100 text-teal-800 flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>
                            <div>
                                <div class="font-bold leading-tight">Upload Medical File</div>
                                <div class="text-[10px] text-slate-400 font-normal">Letterhead, prescription, labs</div>
                            </div>
                        </button>
                        <?php endif; ?>

                        <!-- QR Card -->
                        <button onclick="showPatientQRCode(patientId); closePatientDropdown();" class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 hover:text-slate-900 flex items-center gap-2.5 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-slate-900 text-white flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-qrcode text-indigo-300"></i>
                            </div>
                            <div>
                                <div class="font-bold leading-tight">Lifetime QR Health Pass</div>
                                <div class="text-[10px] text-slate-400 font-normal">View, print or download QR</div>
                            </div>
                        </button>

                        <!-- Full Details Info -->
                        <button onclick="openFullInfoModal(); closePatientDropdown();" class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-indigo-50 hover:text-indigo-900 flex items-center gap-2.5 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-circle-info"></i>
                            </div>
                            <div>
                                <div class="font-bold leading-tight">Full Patient Information</div>
                                <div class="text-[10px] text-slate-400 font-normal">Master demographics &amp; family</div>
                            </div>
                        </button>

                        <!-- Edit Profile -->
                        <?php if ($canEditPatients): ?>
                        <button onclick="openEditProfile(); closePatientDropdown();" class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-blue-50 hover:text-blue-900 flex items-center gap-2.5 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-user-pen"></i>
                            </div>
                            <div>
                                <div class="font-bold leading-tight">Edit Patient Profile</div>
                                <div class="text-[10px] text-slate-400 font-normal">Update phone, age, contacts</div>
                            </div>
                        </button>
                        <?php endif; ?>

                        <div class="my-1 border-t border-slate-100"></div>

                        <!-- PDF Dossier -->
                        <button onclick="generatePatientPDF(patientId); closePatientDropdown();" class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-rose-50 hover:text-rose-900 flex items-center gap-2.5 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-800 flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-file-pdf"></i>
                            </div>
                            <div>
                                <div class="font-bold leading-tight">Download PDF Dossier</div>
                                <div class="text-[10px] text-slate-400 font-normal">Complete clinical dossier export</div>
                            </div>
                        </button>

                        <!-- Share to Doctor -->
                        <button onclick="shareStaffQRToDoctor(); closePatientDropdown();" class="w-full text-left px-3.5 py-2.5 text-xs font-bold text-slate-700 hover:bg-indigo-50 hover:text-indigo-900 flex items-center gap-2.5 transition cursor-pointer">
                            <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-800 flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-share-nodes"></i>
                            </div>
                            <div>
                                <div class="font-bold leading-tight">Share with Doctor</div>
                                <div class="text-[10px] text-slate-400 font-normal">WhatsApp or copy access link</div>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Prominent Active Token Banner if already assigned today -->
        <div id="top-active-token-banner" class="<?= $activeTokenNum ? 'block' : 'hidden'; ?> p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-amber-500/15 via-amber-50 to-white border-2 border-amber-300 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center font-black text-xl sm:text-2xl shadow-xs shrink-0">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-[10px] font-black uppercase tracking-wider bg-amber-300 text-slate-950 px-2.5 py-0.5 rounded-full font-black">
                                Today's Active Token
                            </span>
                            <span id="top-banner-app-code" class="text-xs font-mono font-black bg-white text-indigo-800 px-2.5 py-0.5 rounded-md border border-amber-300 shadow-2xs">
                                <?= $activeApptCode ?: 'APP-XXXX'; ?>
                            </span>
                            <span id="top-banner-token-status" class="text-xs font-bold text-emerald-700 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <?= htmlspecialchars($existingTodayAppt['status'] ?? 'Checked-In'); ?>
                            </span>
                        </div>
                        <div class="text-lg sm:text-2xl font-black text-slate-900 mt-0.5">
                            <span id="top-banner-token-num" class="text-indigo-900">TOKEN #<?= $activeTokenNum ? str_pad($activeTokenNum, 2, '0', STR_PAD_LEFT) : '--'; ?></span>
                            <?php if (!empty($existingTodayAppt['slot'])): ?>
                            <span id="top-banner-token-slot" class="text-xs font-mono font-bold text-slate-500 ml-2">(Slot: <?= htmlspecialchars($existingTodayAppt['slot']); ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div id="top-banner-token-doc" class="text-xs text-slate-600 mt-0.5 font-medium">
                            <?php if (!empty($existingTodayAppt['doctor_name'])): ?>
                            Consulting Doctor: <strong class="text-slate-900">Dr. <?= htmlspecialchars(preg_replace('/^Dr\.?\s*/i', '', $existingTodayAppt['doctor_name'])); ?></strong>
                            <?php if (!empty($existingTodayAppt['doctor_specialties'])): ?>
                            &bull; <?= htmlspecialchars($existingTodayAppt['doctor_specialties']); ?>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 pt-2 sm:pt-0">
                    <a href="queue.php" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs transition shadow-xs flex items-center justify-center gap-2">
                        <i class="fa-solid fa-bars-staggered"></i>
                        <span>Track in Live Pipeline</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= SMART SEGMENTED TAB NAVIGATION ================= -->
    <div class="bg-white rounded-2xl p-2 border border-slate-200/90 shadow-2xs flex items-center justify-between gap-2">
        <!-- Scrollable Tabs Row (Touch-Friendly on Phone with no visible scrollbar) -->
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5 text-xs font-bold flex-1" id="profile-tabs-nav">
            <!-- Tab 1: Today's Visit & Token -->
            <button onclick="switchProfileTab('today')" id="tab-btn-today" class="profile-tab-btn active-tab px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl transition shrink-0 flex items-center gap-1.5 bg-indigo-600 text-white shadow-xs cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-calendar-check text-xs"></i>
                <span class="hidden sm:inline">Today's Visit &amp; Token</span>
                <span class="sm:hidden">Today</span>
                <span id="today-visit-badge" class="text-[10px] font-black px-1.5 py-0.5 rounded-full bg-white/20 text-white">...</span>
            </button>

            <!-- Tab 2: Medical Files & Prescriptions -->
            <button onclick="switchProfileTab('files')" id="tab-btn-files" class="profile-tab-btn px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl transition shrink-0 flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-folder-medical text-indigo-600 text-xs"></i>
                <span class="hidden sm:inline">Medical Files &amp; Rx</span>
                <span class="sm:hidden">Files</span>
                <span id="files-count-badge" class="text-[10px] font-black px-1.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700">0</span>
            </button>

            <!-- Tab 3: Visit History & Past Appointments -->
            <button onclick="switchProfileTab('history')" id="tab-btn-history" class="profile-tab-btn px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl transition shrink-0 flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-clock-rotate-left text-blue-600 text-xs"></i>
                <span class="hidden sm:inline">Visit History</span>
                <span class="sm:hidden">History</span>
                <span id="appt-count-badge" class="text-[10px] font-black px-1.5 py-0.5 rounded-full bg-blue-100 text-blue-700">0</span>
            </button>

            <!-- Tab 4: Bed Stay & Monitor Logs -->
            <button onclick="switchProfileTab('admission')" id="tab-btn-admission" class="profile-tab-btn px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl transition shrink-0 flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-bed-pulse text-rose-600 text-xs"></i>
                <span class="hidden sm:inline">Bed &amp; Monitor Logs</span>
                <span class="sm:hidden">Bed Logs</span>
                <span id="admission-obs-count-badge" class="text-[10px] font-black px-1.5 py-0.5 rounded-full bg-rose-100 text-rose-700">0</span>
            </button>

            <!-- Tab 5: Patient Details & Family Contacts -->
            <button onclick="switchProfileTab('info')" id="tab-btn-info" class="profile-tab-btn px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-xl transition shrink-0 flex items-center gap-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-address-card text-emerald-600 text-xs"></i>
                <span class="hidden sm:inline">Full Profile Info</span>
                <span class="sm:hidden">Info</span>
            </button>
        </div>

        <!-- View Mode Switcher: Hidden on mobile to avoid clutter, visible on md+ -->
        <div class="hidden md:flex items-center gap-1 shrink-0 pl-2 border-l border-slate-100">
            <span class="text-[11px] text-slate-400 font-bold px-1">View:</span>
            <button onclick="setViewMode('tabs')" id="view-mode-tabs" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 transition cursor-pointer">
                <i class="fa-solid fa-table-columns mr-1"></i> Tabs
            </button>
            <button onclick="setViewMode('all')" id="view-mode-all" class="px-2.5 py-1 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                <i class="fa-solid fa-bars mr-1"></i> Show All
            </button>
        </div>
    </div>

    <!-- ================= TAB PANELS CONTAINER ================= -->
    <div id="tab-panels-wrapper" class="space-y-6">

        <!-- ================= PANEL 1: TODAY'S VISIT & WALK-IN TOKEN ================= -->
        <div id="tab-panel-today" class="profile-tab-panel space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: Today's Active / Walk-in Booking Container (2 Cols) -->
                <div class="lg:col-span-2 space-y-4">
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-200/90 p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-sm font-bold shadow-2xs">
                                    <i class="fa-solid fa-calendar-check"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">Today's OPD Visit &amp; Token Check-In</h3>
                                    <p class="text-[11px] text-slate-400 font-medium">Issue queue token, verify check-in, or reassign token number</p>
                                </div>
                            </div>
                        </div>

                        <!-- Dynamic Content Container -->
                        <div id="today-visit-container" class="space-y-3">
                            <div class="animate-pulse space-y-3 py-6">
                                <div class="h-5 bg-slate-100 rounded w-2/3"></div>
                                <div class="h-20 bg-slate-100 rounded-2xl"></div>
                                <div class="h-10 bg-slate-100 rounded-xl"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Quick Guide / Help & Upcoming Online Bookings (1 Col) -->
                <div class="lg:col-span-1 space-y-6">
                    <!-- Quick Reception Guide Card -->
                    <div class="bg-gradient-to-br from-indigo-50/70 via-white to-slate-50 rounded-3xl shadow-sm border border-indigo-100 p-5 space-y-3">
                        <div class="flex items-center gap-2 text-indigo-900 font-extrabold text-xs">
                            <i class="fa-solid fa-lightbulb text-amber-500 text-sm"></i>
                            <span>How Token Check-In Works</span>
                        </div>
                        <ul class="text-xs text-slate-600 space-y-2 leading-relaxed">
                            <li class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                                <span>If patient has an online booking, type the token number from their printed OPD slip to check them in.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                                <span>For walk-in patients without booking, select the doctor and enter their token number directly.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                                <span>The system verifies live that the token number is not already given to another patient today.</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Upcoming Bookings (Rendered dynamically if any) -->
                    <div id="upcoming-online-bookings-sec" class="hidden"></div>
                </div>
            </div>
        </div>

        <!-- ================= PANEL 2: MEDICAL FILES & PRESCRIPTIONS ================= -->
        <div id="tab-panel-files" class="profile-tab-panel hidden space-y-5">
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-5">
                <!-- Section Header & Controls -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0 border border-indigo-100 shadow-2xs">
                            <i class="fa-solid fa-folder-medical"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-lg font-black text-slate-900">Medical Files &amp; Prescriptions</h2>
                                <span class="text-xs font-black px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-mono" id="files-section-count">0</span>
                            </div>
                            <p class="text-xs text-slate-400 font-medium">Doctor letterhead pads, prescriptions, lab tests, radiology scans</p>
                        </div>
                    </div>

                    <!-- Search and Upload Button -->
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <div class="relative flex-1 sm:w-64">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="text" id="file-search-input" oninput="filterPatientFiles()" placeholder="Search files, doctor, tests..." class="w-full h-10 pl-8 pr-3 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-indigo-600 transition font-medium">
                        </div>
                        <?php if ($canUpload): ?>
                        <button onclick="openUploadFileModal()" class="h-10 px-4 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs flex items-center gap-1.5 transition shrink-0 shadow-sm shadow-teal-100 cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                            <span>Upload</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Category Filter Pills -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs no-scrollbar">
                    <button onclick="setFileCategoryFilter('All', this)" class="file-cat-filter active-filter px-3.5 py-2 rounded-xl font-bold bg-indigo-600 text-white transition shrink-0 shadow-2xs cursor-pointer">All Documents</button>
                    <button onclick="setFileCategoryFilter('Doctor Letterhead', this)" class="file-cat-filter px-3.5 py-2 rounded-xl font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition shrink-0 cursor-pointer">📝 Doctor Letterhead</button>
                    <button onclick="setFileCategoryFilter('Prescription', this)" class="file-cat-filter px-3.5 py-2 rounded-xl font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition shrink-0 cursor-pointer">📋 Prescriptions</button>
                    <button onclick="setFileCategoryFilter('Lab Report', this)" class="file-cat-filter px-3.5 py-2 rounded-xl font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition shrink-0 cursor-pointer">🧪 Lab Reports</button>
                    <button onclick="setFileCategoryFilter('Radiology Scan', this)" class="file-cat-filter px-3.5 py-2 rounded-xl font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition shrink-0 cursor-pointer">🩻 Radiology Scans</button>
                    <button onclick="setFileCategoryFilter('Other', this)" class="file-cat-filter px-3.5 py-2 rounded-xl font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition shrink-0 cursor-pointer">📁 Other</button>
                </div>

                <!-- Files Grid -->
                <div id="patient-files-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <div class="animate-pulse bg-slate-50 rounded-2xl h-56 border border-slate-200"></div>
                    <div class="animate-pulse bg-slate-50 rounded-2xl h-56 border border-slate-200"></div>
                    <div class="animate-pulse bg-slate-50 rounded-2xl h-56 border border-slate-200"></div>
                </div>
            </div>
        </div>

        <!-- ================= PANEL 3: VISIT HISTORY & PAST APPOINTMENTS ================= -->
        <div id="tab-panel-history" class="profile-tab-panel hidden space-y-5">
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0 border border-blue-100 shadow-2xs">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <div>
                            <h2 class="text-base sm:text-lg font-black text-slate-900">Past Visits &amp; Consultations</h2>
                            <p class="text-xs text-slate-400 font-medium">Chronological consultation history, diagnosed conditions, and statuses</p>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs bg-blue-50 text-blue-800 font-extrabold border border-blue-200" id="history-section-badge">0 Visits</span>
                </div>

                <div id="history-container" class="space-y-3">
                    <div class="text-center text-slate-400 py-8 text-xs font-medium">
                        <i class="fa-solid fa-circle-notch fa-spin text-base text-indigo-500 mb-2 block"></i>
                        Loading visit history...
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= PANEL 4: INPATIENT BED OBSERVATIONS & MONITOR LOGS ================= -->
        <div id="tab-panel-admission" class="profile-tab-panel hidden space-y-5">
            <div id="patient-admission-monitor-section" class="bg-white rounded-3xl p-5 sm:p-6 border border-rose-200 shadow-sm space-y-5">
                <!-- Section Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-rose-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0 border border-rose-200 shadow-2xs">
                            <i class="fa-solid fa-bed-pulse"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-lg font-black text-slate-900">Inpatient Bed Observations &amp; Machine Monitor Logs</h2>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Hourly patient vitals and bedside machine photos permanently preserved even after discharge</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span id="admission-status-badge" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            <span>Checking stay status...</span>
                        </span>
                    </div>
                </div>

                <!-- Admission Observations Container -->
                <div id="admission-observations-container" class="space-y-4">
                    <!-- Rendered dynamically -->
                </div>
            </div>
        </div>

        <!-- ================= PANEL 5: FULL PATIENT INFORMATION & FAMILY DETAILS ================= -->
        <div id="tab-panel-info" class="profile-tab-panel hidden space-y-5">
            <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/90 shadow-sm space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0 border border-emerald-100 shadow-2xs">
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <div>
                            <h2 class="text-base sm:text-lg font-black text-slate-900">Full Patient Profile &amp; Demographics</h2>
                            <p class="text-xs text-slate-400 font-medium">Verified master registration data, emergency contacts, and identifiers</p>
                        </div>
                    </div>

                    <?php if ($canEditPatients): ?>
                    <button onclick="openEditProfile()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition border border-slate-200 flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-user-pen text-indigo-600"></i>
                        <span>Edit Patient Data</span>
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Demographics 3-Card Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="bg-slate-50/80 rounded-2xl p-4 border border-slate-200/80 text-center">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Age</span>
                        <span class="text-xl font-black text-slate-800"><?= htmlspecialchars($age ?: '--') ?> Years</span>
                    </div>
                    <div class="bg-slate-50/80 rounded-2xl p-4 border border-slate-200/80 text-center">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-400 block mb-1">Gender</span>
                        <span class="text-xl font-black text-slate-800"><?= htmlspecialchars($gender ?: '--') ?></span>
                    </div>
                    <div class="bg-rose-50/80 rounded-2xl p-4 border border-rose-200/80 text-center">
                        <span class="text-[11px] font-black uppercase tracking-wider text-rose-500 block mb-1">Blood Group</span>
                        <span class="text-xl font-black text-rose-700"><?= htmlspecialchars($blood ?: '--') ?></span>
                    </div>
                </div>

                <!-- Detailed Information Table -->
                <div class="bg-slate-50/50 rounded-2xl p-5 border border-slate-200/80 space-y-3.5 text-xs">
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-200/60">
                        <span class="text-slate-500 font-bold uppercase text-[11px]">Patient Full Name:</span>
                        <strong class="text-slate-900 text-sm"><?= htmlspecialchars($fullName) ?></strong>
                    </div>
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-200/60">
                        <span class="text-slate-500 font-bold uppercase text-[11px]">Primary Contact Phone:</span>
                        <div class="flex items-center gap-2">
                            <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $patient['phone'] ?? '')) ?>" class="font-bold text-indigo-600 hover:text-indigo-800"><?= htmlspecialchars($patient['phone'] ?? 'Not provided') ?></a>
                            <?php if (!empty($patient['phone'])): ?>
                            <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $patient['phone'])) ?>" target="_blank" class="text-emerald-600 hover:text-emerald-700" title="Open WhatsApp">
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-200/60">
                        <span class="text-slate-500 font-bold uppercase text-[11px]">Father / Guardian Name:</span>
                        <strong class="text-slate-900"><?= htmlspecialchars($patient['father_name'] ?? 'Not listed') ?></strong>
                    </div>
                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-200/60">
                        <span class="text-slate-500 font-bold uppercase text-[11px]">Emergency Contact:</span>
                        <div class="text-right">
                            <span class="font-bold text-slate-800 block"><?= htmlspecialchars($patient['emergency_contact_name'] ?? 'None listed') ?></span>
                            <?php if (!empty($patient['emergency_contact_phone'])): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $patient['emergency_contact_phone'])) ?>" class="text-rose-600 font-bold hover:underline"><?= htmlspecialchars($patient['emergency_contact_phone']) ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-bold uppercase text-[11px]">Lifetime QR Token:</span>
                        <span class="font-mono text-slate-600 bg-white px-2.5 py-1 rounded-md border border-slate-200 text-[11px] font-bold"><?= htmlspecialchars($token) ?></span>
                    </div>
                </div>

                <!-- Lifetime QR Pass Strip -->
                <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white flex flex-col sm:flex-row items-center justify-between gap-4 shadow-md">
                    <div class="flex items-center gap-3.5">
                        <div class="w-14 h-14 bg-white rounded-2xl p-1 shrink-0 flex items-center justify-center shadow">
                            <img src="<?= htmlspecialchars($qrImageUrl) ?>" alt="QR" class="w-full h-full object-contain" />
                        </div>
                        <div>
                            <div class="font-black text-white text-sm">Lifetime Patient QR Health Pass</div>
                            <div class="text-xs text-indigo-300">Authorized medical personnel can scan to access complete verified dossier</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                        <button onclick="showPatientQRCode(patientId);" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-white text-slate-900 font-black text-xs hover:bg-slate-100 transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-qrcode text-indigo-600"></i>
                            <span>View &amp; Print Card</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- ================= MODAL: PATIENT FULL INFORMATION POPUP ================= -->
<div id="modal-patient-full-info" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 relative shadow-2xl border border-slate-200 my-auto animate-in fade-in zoom-in duration-200" onclick="event.stopPropagation()">
        <!-- Close Button -->
        <button onclick="closeFullInfoModal()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <div class="flex items-center gap-3.5 mb-5 pb-4 border-b border-slate-100">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-id-card"></i>
            </div>
            <div>
                <h3 class="text-xl font-black text-slate-900" id="full-info-name"><?= htmlspecialchars($fullName) ?></h3>
                <div class="flex items-center gap-2 mt-0.5">
                    <span class="font-mono text-xs font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded border border-slate-200" id="full-info-mrn">MRN: <?= htmlspecialchars($patient_id) ?></span>
                    <span class="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100" id="full-info-status">Active Patient</span>
                </div>
            </div>
        </div>

        <!-- Demographics Grid -->
        <div class="space-y-4 text-xs">
            <div class="grid grid-cols-3 gap-2.5">
                <div class="bg-slate-50 rounded-2xl p-3 text-center border border-slate-100">
                    <span class="block text-[10px] text-slate-400 font-extrabold uppercase tracking-wider mb-0.5">Age</span>
                    <span id="full-info-age" class="text-sm font-black text-slate-800"><?= htmlspecialchars($age ?: '--') ?></span>
                </div>
                <div class="bg-slate-50 rounded-2xl p-3 text-center border border-slate-100">
                    <span class="block text-[10px] text-slate-400 font-extrabold uppercase tracking-wider mb-0.5">Gender</span>
                    <span id="full-info-gender" class="text-sm font-black text-slate-800"><?= htmlspecialchars($gender ?: '--') ?></span>
                </div>
                <div class="bg-rose-50/80 rounded-2xl p-3 text-center border border-rose-100">
                    <span class="block text-[10px] text-rose-500 font-extrabold uppercase tracking-wider mb-0.5">Blood Group</span>
                    <span id="full-info-blood" class="text-sm font-black text-rose-700"><?= htmlspecialchars($blood ?: '--') ?></span>
                </div>
            </div>

            <!-- Details List -->
            <div class="bg-slate-50/60 rounded-2xl p-4 border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/60">
                    <span class="text-slate-400 font-bold uppercase text-[10px]">Contact Phone:</span>
                    <a href="#" id="full-info-phone" class="font-bold text-indigo-600 hover:text-indigo-800 transition"><?= htmlspecialchars($patient['phone'] ?? 'None') ?></a>
                </div>
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/60">
                    <span class="text-slate-400 font-bold uppercase text-[10px]">Father's / Guardian Name:</span>
                    <span id="full-info-father" class="font-bold text-slate-800"><?= htmlspecialchars($patient['father_name'] ?? 'None') ?></span>
                </div>
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200/60">
                    <span class="text-slate-400 font-bold uppercase text-[10px]">Emergency Contact:</span>
                    <div class="text-right">
                        <span id="full-info-em-name" class="font-bold text-slate-800 block"><?= htmlspecialchars($patient['emergency_contact_name'] ?? 'None') ?></span>
                        <a href="#" id="full-info-em-phone" class="text-rose-600 font-bold hover:underline"><?= htmlspecialchars($patient['emergency_contact_phone'] ?? '') ?></a>
                    </div>
                </div>
                <div id="full-info-bed-row" class="hidden flex items-center justify-between gap-2">
                    <span class="text-slate-400 font-bold uppercase text-[10px]">Admitted Bed:</span>
                    <span id="full-info-bed" class="font-black text-blue-700 bg-blue-100/70 px-2 py-0.5 rounded border border-blue-200">Bed #--</span>
                </div>
            </div>

            <!-- QR Card Highlight Strip -->
            <div class="p-4 rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white flex items-center justify-between gap-3 shadow-md">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-white rounded-xl p-1 shrink-0 flex items-center justify-center">
                        <img id="full-info-qr-thumb" src="<?= htmlspecialchars($qrImageUrl) ?>" alt="QR" class="w-full h-full object-contain" />
                    </div>
                    <div>
                        <div class="font-bold text-white text-xs">Lifetime Patient Health QR</div>
                        <div class="text-[10px] text-indigo-300">Instant scan for authorized doctor access</div>
                    </div>
                </div>
                <button onclick="closeFullInfoModal(); showPatientQRCode(patientId);" class="px-3 py-2 rounded-xl bg-white text-slate-900 font-bold text-xs hover:bg-slate-100 transition shadow-sm shrink-0 cursor-pointer">
                    <i class="fa-solid fa-qrcode mr-1"></i> View Card
                </button>
            </div>
        </div>

        <!-- Footer Buttons -->
        <div class="pt-5 mt-4 border-t border-slate-100 flex items-center justify-between gap-3">
            <?php if ($canEditPatients): ?>
            <button onclick="closeFullInfoModal(); openEditProfile();" class="px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-user-pen text-indigo-600"></i> Edit Profile
            </button>
            <?php else: ?>
            <div></div>
            <?php endif; ?>

            <button onclick="closeFullInfoModal()" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-xs transition cursor-pointer">
                Close
            </button>
        </div>
    </div>
</div>

<!-- ================= UPLOAD MEDICAL FILE / DOCTOR LETTERHEAD MODAL ================= -->
<div id="modal-upload-patient-file" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 relative shadow-2xl border border-slate-200 my-auto" onclick="event.stopPropagation()">
        <!-- Close Button -->
        <button onclick="closeUploadFileModal()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <div class="flex items-center gap-3 mb-4">
            <div class="w-11 h-11 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center text-xl shadow-xs">
                <i class="fa-solid fa-camera"></i>
            </div>
            <div>
                <h3 class="text-lg font-black text-slate-900 leading-tight">Upload Doctor Letterhead / File</h3>
                <p class="text-xs text-slate-500">Capture photo with phone camera or upload digital documents.</p>
            </div>
        </div>

        <form id="upload-file-form" onsubmit="handleQuickFileUpload(event)" class="space-y-4">
            <!-- Native Phone Camera Input (Direct mobile camera intent: bypasses HTTP WebRTC restrictions, 100% reliable) -->
            <input type="file" id="quick-camera-input" accept="image/*" capture="environment" class="hidden" onchange="handleQuickFileSelection(this)">
            <!-- Multi-file & PDF Input -->
            <input type="file" id="quick-file-input" accept="image/*,application/pdf" multiple class="hidden" onchange="handleQuickFileSelection(this)">

            <!-- Action Selectors: Camera vs Gallery -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Option 1: Camera (Opens phone camera directly) -->
                <button type="button" onclick="triggerPhoneCamera()" class="border-2 border-teal-500 bg-gradient-to-br from-teal-500 to-emerald-600 text-white hover:from-teal-600 hover:to-emerald-700 rounded-2xl p-4 text-center cursor-pointer transition shadow-md shadow-teal-500/20 flex items-center sm:flex-col justify-center gap-3 group">
                    <div class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center text-2xl shrink-0 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-camera"></i>
                    </div>
                    <div class="text-left sm:text-center">
                        <span class="text-sm font-black block">Take Photo (Camera)</span>
                        <span class="text-[11px] text-teal-100 font-medium block">Direct phone camera capture</span>
                    </div>
                </button>

                <!-- Option 2: Files / Gallery -->
                <button type="button" onclick="document.getElementById('quick-file-input').click()" class="border-2 border-slate-200 hover:border-indigo-400 bg-slate-50 hover:bg-indigo-50/40 text-slate-800 rounded-2xl p-4 text-center cursor-pointer transition shadow-xs flex items-center sm:flex-col justify-center gap-3 group">
                    <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-2xl shrink-0 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <div class="text-left sm:text-center">
                        <span class="text-sm font-black block">Browse Files / Gallery</span>
                        <span class="text-[11px] text-slate-500 font-medium block">Select PDFs, reports, multiple images</span>
                    </div>
                </button>
            </div>

            <!-- In-browser Live Camera Viewfinder (For webcams on PC / laptop) -->
            <div id="live-camera-viewfinder" class="hidden relative bg-black rounded-2xl overflow-hidden border border-slate-700 text-center">
                <video id="live-camera-video" class="w-full max-h-64 object-contain bg-black mx-auto" autoplay playsinline muted></video>
                <div class="p-3 bg-slate-900/90 flex items-center justify-center gap-3">
                    <button type="button" onclick="captureLiveWebcamPhoto()" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs flex items-center gap-2 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-camera"></i> Snap Photo
                    </button>
                    <button type="button" onclick="stopLiveCameraViewfinder()" class="px-4 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white font-bold text-xs cursor-pointer">
                        Cancel
                    </button>
                </div>
            </div>

            <!-- Instant Multi-Preview Container -->
            <div id="quick-preview-container" class="hidden p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between text-xs font-bold text-slate-700 px-1">
                    <span id="quick-selected-count" class="text-teal-700 font-black">0 files selected</span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="triggerPhoneCamera()" class="text-teal-600 hover:text-teal-700 font-bold text-xs flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-camera text-[10px]"></i> Snap Another Photo
                        </button>
                        <span>&bull;</span>
                        <button type="button" onclick="clearQuickFileSelection()" class="text-rose-600 hover:text-rose-700 font-semibold text-xs cursor-pointer">Clear All</button>
                    </div>
                </div>
                <div id="quick-preview-list" class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-44 overflow-y-auto custom-scrollbar p-1">
                </div>
            </div>

            <!-- Title & Category -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1 ml-1">Document Category *</label>
                    <select id="quick-file-category" required class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 outline-none bg-white">
                        <option value="Doctor Letterhead" selected>📝 Doctor Letterhead Pad</option>
                        <option value="Prescription">📋 Doctor Prescription Slip</option>
                        <option value="Lab Report">🧪 Pathology &amp; Lab Report</option>
                        <option value="Radiology Scan">🩻 Radiology Scan (X-Ray/CT/MRI)</option>
                        <option value="Other">📁 Other Medical File</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1 ml-1">Document Title *</label>
                    <input type="text" id="quick-file-title" value="Doctor Letterhead Pad" required placeholder="e.g. Doctor Letterhead Pad" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 outline-none">
                </div>
            </div>

            <!-- Clinical Highlight / Note -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1 ml-1">Clinical Note / Highlight (Optional)</label>
                <input type="text" id="quick-file-highlight" placeholder="e.g. Prescribed 5-day antibiotic course, follow-up after 1 week" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium focus:ring-2 focus:ring-teal-500/30 focus:border-teal-600 outline-none">
            </div>

            <!-- Footer Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeUploadFileModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-600 text-xs font-bold transition cursor-pointer">
                    Cancel
                </button>
                <button type="submit" id="btn-submit-quick-upload" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-black shadow-md shadow-emerald-100 transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <span>Upload to Record</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= EDIT PROFILE MODAL ================= -->
<div id="modal-edit-profile" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 relative shadow-2xl border border-slate-200 my-auto" onclick="event.stopPropagation()">
        <button onclick="document.getElementById('modal-edit-profile').classList.add('hidden')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <h3 class="text-lg font-black text-slate-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-user-pen text-indigo-600"></i>
            <span>Edit Patient Profile</span>
        </h3>

        <form onsubmit="submitEditProfile(event)" class="space-y-3.5 text-xs">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">First Name *</label>
                    <input type="text" id="ep-name" required class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Surname *</label>
                    <input type="text" id="ep-surname" required class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Father's / Guardian Name</label>
                <input type="text" id="ep-father" class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Age</label>
                    <input type="number" id="ep-age" class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Gender</label>
                    <select id="ep-gender" class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium bg-white">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Blood Group</label>
                    <select id="ep-blood" class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium bg-white">
                        <option value="">Unknown</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Phone Number</label>
                <input type="text" id="ep-phone" class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium">
            </div>

            <div class="grid grid-cols-2 gap-3 pt-1 border-t border-slate-100">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Emergency Contact Name</label>
                    <input type="text" id="ep-em-name" class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Emergency Phone</label>
                    <input type="text" id="ep-em-phone" class="w-full border border-slate-200 rounded-xl px-3 py-2 font-medium">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" onclick="document.getElementById('modal-edit-profile').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold cursor-pointer">Cancel</button>
                <button type="submit" id="ep-submit-btn" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= OBSERVATION IMAGE LIGHTBOX MODAL ================= -->
<div id="modal-obs-image-preview" class="hidden fixed inset-0 z-[150] flex items-center justify-center p-3 sm:p-5 bg-slate-900/85 backdrop-blur-md" onclick="closeObsImagePreview()">
    <div class="relative max-w-4xl max-h-[90vh] bg-black rounded-3xl overflow-hidden shadow-2xl p-2 flex flex-col items-center justify-center" onclick="event.stopPropagation()">
        <button onclick="closeObsImagePreview()" class="absolute top-4 right-4 z-10 w-9 h-9 rounded-full bg-white/20 hover:bg-white/40 text-white flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <img id="obs-preview-img" src="" class="max-w-full max-h-[82vh] object-contain rounded-2xl" alt="Machine Monitor Screen">
        <div class="text-white text-xs font-bold mt-2 px-4 py-1 truncate max-w-full text-center" id="obs-preview-title">Monitor Preview</div>
    </div>
</div>

<script>
    const patientId = "<?= htmlspecialchars($patient_id); ?>";
    const qrToken = "<?= htmlspecialchars($token); ?>";
    let currentPatientData = null;
    let allPatientFiles = [];
    let currentCategoryFilter = 'All';
    let activeDoctorsList = [];
    const tokenCheckDebounceTimers = {};
    let activeProfileTab = 'today';
    let currentViewMode = 'tabs'; // 'tabs' or 'all'

    // Clean Doctor Name formatter to avoid duplicate "Dr. Dr."
    function formatDoctorName(name) {
        if (!name) return 'Attending Doctor';
        const cleaned = String(name).replace(/^Dr\.?\s*/i, '').trim();
        return 'Dr. ' + cleaned;
    }

    // Toggle Dropdown Menu
    function togglePatientDropdown(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const menu = document.getElementById('patient-actions-dropdown');
        const chevron = document.getElementById('patient-dropdown-chevron');
        if (!menu) return;
        const isHidden = menu.classList.contains('hidden');
        if (isHidden) {
            menu.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            menu.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    }

    function closePatientDropdown() {
        const menu = document.getElementById('patient-actions-dropdown');
        const chevron = document.getElementById('patient-dropdown-chevron');
        if (menu && !menu.classList.contains('hidden')) {
            menu.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    }

    // Close dropdown on outside click or Escape
    document.addEventListener('click', (e) => {
        const dropdownWrap = document.getElementById('patient-dropdown-wrapper');
        if (dropdownWrap && !dropdownWrap.contains(e.target)) {
            closePatientDropdown();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closePatientDropdown();
    });

    // Smart Tab Switching
    function switchProfileTab(tabId) {
        activeProfileTab = tabId;
        if (currentViewMode === 'all') {
            setViewMode('tabs');
        }

        // Hide all tab panels
        document.querySelectorAll('.profile-tab-panel').forEach(panel => {
            panel.classList.add('hidden');
        });

        // Unhighlight all tab buttons
        document.querySelectorAll('.profile-tab-btn').forEach(btn => {
            btn.classList.remove('bg-indigo-600', 'text-white', 'shadow-xs');
            btn.classList.add('bg-slate-50', 'text-slate-700');
        });

        // Show target panel
        const targetPanel = document.getElementById(`tab-panel-${tabId}`);
        if (targetPanel) {
            targetPanel.classList.remove('hidden');
        }

        // Highlight target button
        const targetBtn = document.getElementById(`tab-btn-${tabId}`);
        if (targetBtn) {
            targetBtn.classList.remove('bg-slate-50', 'text-slate-700');
            targetBtn.classList.add('bg-indigo-600', 'text-white', 'shadow-xs');
        }

        try {
            sessionStorage.setItem('active_patient_tab', tabId);
        } catch(e) {}
    }

    function setViewMode(mode) {
        currentViewMode = mode;
        const btnTabs = document.getElementById('view-mode-tabs');
        const btnAll = document.getElementById('view-mode-all');

        if (mode === 'all') {
            // Show all panels
            document.querySelectorAll('.profile-tab-panel').forEach(panel => {
                panel.classList.remove('hidden');
            });
            if (btnTabs) btnTabs.className = "px-2.5 py-1 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer";
            if (btnAll) btnAll.className = "px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 transition cursor-pointer";
        } else {
            // Re-apply tab filtering
            if (btnTabs) btnTabs.className = "px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 transition cursor-pointer";
            if (btnAll) btnAll.className = "px-2.5 py-1 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer";
            switchProfileTab(activeProfileTab || 'today');
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        // Check hash or session for active tab
        const hash = window.location.hash.replace('#', '');
        if (['today', 'files', 'history', 'admission', 'info'].includes(hash)) {
            activeProfileTab = hash;
        } else {
            const saved = sessionStorage.getItem('active_patient_tab');
            if (saved && ['today', 'files', 'history', 'admission', 'info'].includes(saved)) {
                activeProfileTab = saved;
            }
        }
        switchProfileTab(activeProfileTab);
        loadPatientProfile(patientId);
    });

    // Web Audio API beep sound for check-in confirmation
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

    // Unified Patient Data Loading
    async function loadPatientProfile(id) {
        try {
            const [dossierRes, bookingRes] = await Promise.all([
                fetch(`api/history.php?action=get_dossier&patient_id=${encodeURIComponent(id)}&token=${encodeURIComponent(qrToken)}`),
                fetch(`api/booking.php?action=get_patient_today_booking&patient_id=${encodeURIComponent(id)}`)
            ]);

            const dossierData = await dossierRes.json();
            const bookingData = await bookingRes.json();
            
            if (dossierData.status === 'success') {
                const p = dossierData.dossier;
                currentPatientData = p;
                allPatientFiles = p.files || [];

                // 1. Populate Minimal Patient Card
                const fullName = `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient Record';
                const nameEl = document.getElementById('card-patient-name');
                if (nameEl) nameEl.textContent = fullName;

                const mrnEl = document.getElementById('card-patient-mrn');
                if (mrnEl) mrnEl.textContent = `MRN: ${p.id}`;
                
                const initials = ((p.name ? p.name.charAt(0) : '') + (p.surname ? p.surname.charAt(0) : 'P')).toUpperCase();
                const initEl = document.getElementById('card-patient-initials');
                if (initEl) initEl.textContent = initials;

                let age = p.age || '--', gender = p.gender || '--', blood = p.blood_group || '--';
                if ((!age || age === '--') && p.demographics) {
                    const parts = p.demographics.split(',').map(s => s.trim());
                    parts.forEach(part => {
                        if (part.endsWith('Y') || part.endsWith('y') || !isNaN(part)) age = part;
                        if (part === 'Male' || part === 'Female' || part === 'Other') gender = part;
                        if (part.includes('+') || part.includes('-')) blood = part;
                    });
                }

                const ageGenderEl = document.getElementById('card-patient-age-gender');
                if (ageGenderEl) ageGenderEl.innerHTML = `Age: <strong>${escapeHtml(age)}</strong> • Gender: <strong>${escapeHtml(gender)}</strong>`;

                const bloodEl = document.getElementById('card-patient-blood');
                if (bloodEl) bloodEl.innerHTML = `🩸 Blood: ${escapeHtml(blood)}`;
                
                const phoneEl = document.getElementById('card-patient-phone');
                if (phoneEl) {
                    if (p.phone) {
                        const cleanP = p.phone.replace(/[^0-9+]/g, '');
                        phoneEl.innerHTML = `📞 <a href="tel:${cleanP}" class="text-slate-800 hover:text-indigo-600 font-bold">${escapeHtml(p.phone)}</a> <a href="https://wa.me/${cleanP.replace(/[^0-9]/g, '')}" target="_blank" class="text-emerald-600 hover:text-emerald-700 font-bold ml-1" title="Open WhatsApp"><i class="fa-brands fa-whatsapp text-sm"></i></a>`;
                    } else {
                        phoneEl.innerHTML = `📞 <span class="text-slate-400">No phone</span>`;
                    }
                }

                // Status Pill (Sanitize "Normal Medicine" so it is never displayed)
                const statusEl = document.getElementById('card-patient-status');
                if (statusEl) {
                    if (p.bed_number) {
                        statusEl.innerHTML = `<i class="fa-solid fa-bed text-blue-600 mr-1.5"></i> Inpatient (Bed #${p.bed_number})`;
                        statusEl.className = "text-xs font-bold px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 border border-blue-200 flex items-center";
                    } else if (p.status) {
                        let cleanStatus = String(p.status).replace(/\s*\((?:Normal\s+)?Medicine\)/gi, '').trim();
                        if (!cleanStatus || cleanStatus.toLowerCase() === 'normal medicine') {
                            cleanStatus = 'Active Patient';
                        }
                        const isDischarged = cleanStatus.toLowerCase().includes('discharged');
                        if (isDischarged) {
                            statusEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-slate-400 mr-1.5"></span> Discharged`;
                            statusEl.className = "text-xs font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 flex items-center";
                        } else {
                            statusEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse mr-1.5"></span> ${escapeHtml(cleanStatus)}`;
                            statusEl.className = "text-xs font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-center";
                        }
                    }
                }

                // 2. Render Today's Visit & Token box
                const bookings = (bookingData.status === 'success') ? bookingData : { bookings: [], all_online_bookings: [], default_suggested_token: 1 };
                renderTodayStatus(p, bookings);

                // 3. Render Recent Appointments List
                renderHistory(p.appointments || []);

                // 4. Render Files Grid
                filterPatientFiles();

                // 5. Render Dedicated Inpatient Bed Observations & Machine Monitor Logs
                renderAdmissionObservations(p.bed_observations || [], p);

            } else {
                showToast('Error: ' + (dossierData.message || 'Failed to load patient record.'), 'fa-solid fa-triangle-exclamation text-rose-400');
            }
        } catch (err) {
            console.error('Error loading patient dossier:', err);
        }
    }

    // ================= TODAY'S VISIT & TOKEN STATUS =================
    function renderTodayStatus(dossier, bookingData) {
        const cont = document.getElementById('today-visit-container');
        const badge = document.getElementById('today-visit-badge');
        if (!cont) return;

        const today = new Date().toISOString().split('T')[0];

        // Check today's appointments
        let todayBookings = (bookingData && bookingData.bookings && bookingData.bookings.length) 
            ? bookingData.bookings 
            : (dossier.appointments ? dossier.appointments.filter(a => a.date === today && a.status !== 'Cancelled') : []);

        if (!todayBookings.length && dossier.appointments) {
            todayBookings = dossier.appointments.filter(a => (a.date === today || (parseInt(a.stage) >= 1 && parseInt(a.stage) < 4)) && a.status !== 'Cancelled' && !String(a.status).includes('Discharged'));
        }

        // Prioritize appointment that has a token number
        todayBookings.sort((a, b) => {
            const tokA = parseInt(a.token_number) || 0;
            const tokB = parseInt(b.token_number) || 0;
            return tokB - tokA;
        });

        const todayAppt = todayBookings.length ? todayBookings[0] : null;
        const apptId = todayAppt ? (todayAppt.id || todayAppt.appointment_id) : 0;
        const apptCode = todayAppt ? (todayAppt.appointment_code || (apptId ? ('APP-' + String(apptId).padStart(4, '0')) : '')) : '';
        const hasToken = todayAppt && todayAppt.token_number && parseInt(todayAppt.token_number) > 0;
        const tokenVal = hasToken ? parseInt(todayAppt.token_number) : 0;
        const tokenDisplay = hasToken ? `TOKEN #${String(tokenVal).padStart(2, '0')}` : '';

        // Update top banner
        updateTopTokenBanner(hasToken, tokenVal, todayAppt);

        if (todayAppt) {
            const docName = todayAppt.doctor_name || todayAppt.doctor || 'Attending Doctor';
            const deptName = todayAppt.doctor_specialties || todayAppt.dept_name || todayAppt.dept || 'General OPD';

            // CASE 1: PATIENT ALREADY HAS A TOKEN ASSIGNED
            if (hasToken) {
                if (badge) {
                    badge.innerHTML = `<span class="hidden sm:inline">Token </span>#${tokenVal}`;
                    badge.className = 'text-[10px] font-black px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 border border-amber-300 shadow-2xs';
                }

                cont.innerHTML = `
                    <div class="bg-gradient-to-br from-amber-50/80 via-emerald-50/40 to-indigo-50/70 border-2 border-amber-300 rounded-3xl p-5 sm:p-6 text-slate-900 space-y-4 shadow-sm">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-black uppercase tracking-wider text-slate-950 bg-amber-300 border border-amber-400 px-3 py-1 rounded-full shadow-2xs">
                                    <i class="fa-solid fa-circle-check text-emerald-800"></i> Active Token Assigned
                                </span>
                                ${apptCode ? `<span class="font-mono text-xs font-black text-indigo-900 bg-white px-2.5 py-1 rounded-xl border border-amber-300 shadow-2xs">${escapeHtml(apptCode)}</span>` : ''}
                            </div>
                            <span class="font-mono text-xs font-bold text-slate-600 bg-white px-3 py-1 rounded-xl border border-slate-200">
                                Slot: ${escapeHtml(todayAppt.slot || 'Today')}
                            </span>
                        </div>

                        <div class="bg-white rounded-2xl p-4 sm:p-5 border-2 border-amber-200 shadow-xs flex items-center justify-between">
                            <div>
                                <span class="text-[10px] uppercase font-extrabold text-slate-400 block tracking-wider">Queue Token Number</span>
                                <div class="text-3xl sm:text-5xl font-black text-indigo-900 tracking-tight mt-1">${tokenDisplay}</div>
                                ${apptCode ? `<div class="font-mono text-xs font-bold text-indigo-600 mt-0.5">Application ID: <strong class="text-indigo-900 font-black">${escapeHtml(apptCode)}</strong></div>` : ''}
                            </div>
                            <div class="w-16 h-16 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-3xl font-bold shadow-sm shrink-0">
                                <i class="fa-solid fa-ticket"></i>
                            </div>
                        </div>

                        <div class="text-xs text-slate-700 space-y-2 bg-white/80 rounded-2xl p-4 border border-amber-200/60">
                            ${apptCode ? `
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">Application ID:</span>
                                <span class="font-mono font-black text-xs sm:text-sm text-indigo-900 bg-indigo-50 px-2.5 py-0.5 rounded-lg border border-indigo-200">${escapeHtml(apptCode)}</span>
                            </div>` : ''}
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">Consulting Doctor:</span>
                                <strong class="text-slate-900 font-bold text-sm">${escapeHtml(formatDoctorName(docName))}</strong>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">Specialty:</span>
                                <span class="font-semibold text-slate-700">${escapeHtml(deptName)}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">Queue Status:</span>
                                <span class="font-extrabold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-lg border border-emerald-200">${escapeHtml(todayAppt.status)} (Stage ${todayAppt.stage || 1})</span>
                            </div>
                            ${todayAppt.booking_ref ? `
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500 font-medium">Booking Ref:</span>
                                <span class="font-mono font-bold text-indigo-700">${escapeHtml(todayAppt.booking_ref)}</span>
                            </div>` : ''}
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <a href="queue.php" class="bg-slate-900 hover:bg-black text-white font-extrabold py-3 px-4 rounded-xl text-xs transition shadow-sm flex items-center justify-center gap-2">
                                <i class="fa-solid fa-bars-staggered text-amber-400"></i>
                                <span>Track in Live Pipeline</span>
                            </a>
                            <button type="button" onclick="toggleEditTokenBox(${todayAppt.id})" class="bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 font-bold py-3 px-3 rounded-xl text-xs transition border border-slate-200 flex items-center justify-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-pen-to-square text-indigo-600"></i>
                                <span>Change / Reassign Token</span>
                            </button>
                        </div>

                        <!-- Collapsible Change Token Form -->
                        <div id="edit-token-box-${todayAppt.id}" class="hidden bg-white border-2 border-indigo-200 rounded-2xl p-4 space-y-3 mt-2">
                            <div class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-keyboard text-indigo-600"></i>
                                <span>Type New Token Number:</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-black text-slate-400 text-xl">#</span>
                                <input 
                                    type="number" 
                                    id="manual-token-${todayAppt.id}" 
                                    min="1" 
                                    placeholder="Type #" 
                                    value="${tokenVal}" 
                                    oninput="liveCheckToken(${todayAppt.id}, '${todayAppt.doctor_id}', this.value)"
                                    class="w-full text-center font-black text-xl text-indigo-700 bg-indigo-50/50 border-2 border-indigo-300 rounded-xl py-2 px-3 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none transition" 
                                    autocomplete="off"
                                />
                            </div>
                            <div id="token-feedback-${todayAppt.id}" class="text-[11px] font-bold text-slate-500 pt-1 border-t border-indigo-100 flex items-center gap-1">
                                Current Token #${tokenVal} assigned. Type new number to check availability.
                            </div>
                            <button onclick="assignTokenForToday(${todayAppt.id})" id="btn-assign-token-${todayAppt.id}" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold py-2.5 px-3 rounded-xl text-xs transition flex items-center justify-center gap-1.5 cursor-pointer shadow-sm">
                                <i class="fa-solid fa-check"></i>
                                <span>Update Token</span>
                            </button>
                        </div>
                    </div>
                `;
            }
            // CASE 2: ONLINE BOOKING FOUND BUT NO TOKEN YET
            else if (todayAppt.status === 'Online-Booked' || (todayAppt.stage === 0 && todayAppt.booking_type === 'online')) {
                if (badge) {
                    badge.textContent = 'Booked';
                    badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200';
                }
                
                cont.innerHTML = `
                    <div class="bg-indigo-50/80 border-2 border-indigo-200 rounded-3xl p-5 sm:p-6 text-indigo-950 space-y-4 shadow-sm">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-black uppercase tracking-wider text-emerald-800 bg-emerald-100 border border-emerald-300 px-3 py-1 rounded-full">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Online Booking Ready for Check-in
                                </span>
                                ${apptCode ? `<span class="font-mono text-xs font-black text-indigo-900 bg-white px-2.5 py-1 rounded-xl border border-indigo-300 shadow-2xs">${escapeHtml(apptCode)}</span>` : ''}
                            </div>
                            <span class="font-mono text-xs font-black text-indigo-700 bg-white px-3 py-1 rounded-xl border border-indigo-200 shadow-2xs">
                                Slot: ${escapeHtml(todayAppt.slot || '--')}
                            </span>
                        </div>
                        
                        <div class="bg-white rounded-2xl p-4 border border-indigo-100 space-y-1.5">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <div class="font-black text-base text-slate-900">${escapeHtml(formatDoctorName(docName))}</div>
                                ${apptCode ? `<span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200">${escapeHtml(apptCode)}</span>` : ''}
                            </div>
                            <div class="text-xs text-indigo-900 font-medium">${escapeHtml(deptName)} &bull; ${escapeHtml(todayAppt.type || 'Consultation')}</div>
                            ${todayAppt.booking_ref ? `<div class="text-xs font-mono text-slate-500 mt-1">Booking Ref: <strong class="text-indigo-700">${escapeHtml(todayAppt.booking_ref)}</strong></div>` : ''}
                            ${todayAppt.symptoms ? `<div class="text-xs text-slate-600 mt-1"><span class="font-bold text-slate-700">Symptoms:</span> ${escapeHtml(todayAppt.symptoms)}</div>` : ''}
                        </div>

                        <!-- Manual Typed Token Number Input Box with Live Check -->
                        <div class="bg-white border-2 border-indigo-300 rounded-2xl p-4 shadow-xs space-y-2.5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <label for="manual-token-${todayAppt.id}" class="text-xs font-black uppercase tracking-wider text-slate-800 block">
                                        <i class="fa-solid fa-keyboard text-indigo-600 mr-1"></i> Give Token by Typing: <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-[11px] text-slate-500 font-medium">Type token number given on patient slip</span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="text-lg font-black text-indigo-700">#</span>
                                    <input 
                                        type="number" 
                                        id="manual-token-${todayAppt.id}" 
                                        min="1" 
                                        placeholder="Type #" 
                                        value="" 
                                        oninput="liveCheckToken(${todayAppt.id}, '${todayAppt.doctor_id}', this.value)"
                                        class="w-28 text-center font-black text-2xl text-indigo-700 bg-indigo-50/50 border-2 border-indigo-400 rounded-xl py-1.5 px-3 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none transition" 
                                        autocomplete="off"
                                    />
                                </div>
                            </div>
                            <div id="token-feedback-${todayAppt.id}" class="text-xs font-bold text-slate-500 pt-1.5 border-t border-indigo-100 flex items-center gap-1">
                                <i class="fa-solid fa-keyboard text-slate-400"></i> Please type token number to check availability
                            </div>
                        </div>

                        <div>
                            <button onclick="assignTokenForToday(${todayAppt.id})" id="btn-assign-token-${todayAppt.id}" disabled class="w-full bg-slate-200 text-slate-400 font-extrabold py-3 px-4 rounded-xl text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-not-allowed">
                                <i class="fa-solid fa-ticket-simple text-sm"></i>
                                <span>Assign Token &amp; Check-In</span>
                            </button>
                        </div>
                    </div>
                `;
            }
            // CASE 3: OTHER STATUS
            else {
                if (badge) badge.textContent = todayAppt.status;
                cont.innerHTML = `
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 text-center space-y-2">
                        <span class="text-sm font-bold text-slate-800">Today's Visit Status: ${escapeHtml(todayAppt.status)}</span>
                        <p class="text-xs text-slate-500">Doctor: ${escapeHtml(formatDoctorName(docName))}</p>
                    </div>
                `;
            }
        } else {
            // No appointment booked for today -> Direct Walk-in Booking Box
            if (badge) {
                badge.textContent = 'Walk-in';
                badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200';
            }

            cont.innerHTML = `
                <div class="bg-gradient-to-br from-indigo-50/70 to-slate-50 border-2 border-indigo-200 rounded-3xl p-5 sm:p-6 text-slate-900 space-y-4 shadow-xs">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="text-xs font-black uppercase tracking-wider bg-indigo-100 text-indigo-800 border border-indigo-300 px-3 py-1 rounded-full">
                            Walk-in Patient &bull; No Prior Booking
                        </span>
                        <span class="text-xs font-bold text-slate-500">Today's OPD</span>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Select Consulting Doctor <span class="text-rose-500">*</span></label>
                            <select id="inline-walkin-doc" onchange="onInlineDocChange(this.value)" class="w-full text-xs font-semibold border border-slate-300 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                                <option value="">Loading doctors...</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Visit Type</label>
                                <select id="inline-walkin-type" class="w-full text-xs font-semibold border border-slate-300 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                                    <option value="General Consultation" selected>General Consultation</option>
                                    <option value="Emergency OPD">Emergency OPD</option>
                                    <option value="Follow-up Consultation">Follow-up Consultation</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Symptoms / Reason</label>
                                <input type="text" id="inline-walkin-symptoms" placeholder="e.g. Fever, body ache" class="w-full text-xs font-medium border border-slate-300 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-indigo-500 outline-none" />
                            </div>
                        </div>

                        <!-- Manual Typed Token Number for Walkin with Live Check -->
                        <div class="bg-white border-2 border-indigo-300 rounded-2xl p-4 shadow-xs space-y-2.5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <label for="inline-walkin-token" class="text-xs font-black uppercase tracking-wider text-slate-800 block">
                                        <i class="fa-solid fa-keyboard text-indigo-600 mr-1"></i> Give Token by Typing: <span class="text-rose-500">*</span>
                                    </label>
                                    <span class="text-[11px] text-slate-500 font-medium">Type token number given on patient slip</span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="text-lg font-black text-indigo-700">#</span>
                                    <input 
                                        type="number" 
                                        id="inline-walkin-token" 
                                        min="1" 
                                        placeholder="Type #" 
                                        value="" 
                                        oninput="liveCheckWalkinToken(this.value)"
                                        class="w-28 text-center font-black text-2xl text-indigo-700 bg-indigo-50/50 border-2 border-indigo-400 rounded-xl py-1.5 px-3 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none transition" 
                                        autocomplete="off"
                                    />
                                </div>
                            </div>
                            <div id="inline-walkin-token-feedback" class="text-xs font-bold text-slate-500 pt-1.5 border-t border-indigo-100 flex items-center gap-1">
                                <i class="fa-solid fa-keyboard text-slate-400"></i> Please type token number to check availability
                            </div>
                        </div>

                        <button onclick="submitInlineWalkin()" id="btn-submit-inline-walkin" disabled class="w-full bg-slate-200 text-slate-400 font-extrabold py-3.5 px-4 rounded-xl text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-not-allowed">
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
                        const depts = d.categories && d.categories.length ? ` (${d.categories.join(', ')})` : '';
                        sel.innerHTML += `<option value="${d.id}">${escapeHtml(formatDoctorName(d.name))}${escapeHtml(depts)}</option>`;
                    });
                }
            });
        }

        renderUpcomingOnlineBookings(bookingData.all_online_bookings || [], today);
    }

    function updateTopTokenBanner(hasToken, tokenVal, appt) {
        const pill = document.getElementById('top-token-badge-pill');
        const pillText = document.getElementById('top-token-badge-text');
        const pillCode = document.getElementById('top-token-badge-code');
        const banner = document.getElementById('top-active-token-banner');
        const bannerNum = document.getElementById('top-banner-token-num');
        const bannerCode = document.getElementById('top-banner-app-code');
        const bannerStatus = document.getElementById('top-banner-token-status');
        const bannerSlot = document.getElementById('top-banner-token-slot');
        const bannerDoc = document.getElementById('top-banner-token-doc');

        const apptId = appt ? (appt.id || appt.appointment_id) : 0;
        const apptCode = appt ? (appt.appointment_code || (apptId ? ('APP-' + String(apptId).padStart(4, '0')) : '')) : '';

        if (hasToken && tokenVal > 0) {
            const tokenStr = `TOKEN #${String(tokenVal).padStart(2, '0')}`;
            if (pill) {
                pill.classList.remove('hidden');
                pill.classList.add('inline-flex');
            }
            if (pillText) pillText.textContent = tokenStr;
            if (pillCode) pillCode.textContent = apptCode || '';

            if (banner) {
                banner.classList.remove('hidden');
                banner.classList.add('block');
            }
            if (bannerNum) bannerNum.textContent = tokenStr;
            if (bannerCode) bannerCode.textContent = apptCode || 'APP-XXXX';
            if (bannerStatus && appt) {
                bannerStatus.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> ${escapeHtml(appt.status || 'Checked-In')}`;
            }
            if (bannerSlot && appt) {
                bannerSlot.textContent = appt.slot ? `(Slot: ${appt.slot})` : '';
            }
            if (bannerDoc && appt) {
                const docName = appt.doctor_name || appt.doctor || '';
                const depts = appt.doctor_specialties || appt.dept_name || appt.dept || '';
                bannerDoc.innerHTML = docName ? `Consulting Doctor: <strong class="text-slate-900">${escapeHtml(formatDoctorName(docName))}</strong> ${depts ? '&bull; ' + escapeHtml(depts) : ''}` : '';
            }
        } else {
            if (pill) {
                pill.classList.add('hidden');
                pill.classList.remove('inline-flex');
            }
            if (banner) {
                banner.classList.add('hidden');
                banner.classList.remove('block');
            }
        }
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
        if (activeDoctorsList.length) return activeDoctorsList;
        try {
            const res = await fetch('api/booking.php?action=get_all_doctors_with_schedules');
            const data = await res.json();
            if (data.status === 'success' && data.doctors) {
                activeDoctorsList = data.doctors;
            }
        } catch(e) {}
        return activeDoctorsList;
    }

    // Live Token Collision Validation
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
                feedback.innerHTML = '<i class="fa-solid fa-keyboard text-slate-400"></i> Please type token number to check availability';
                feedback.className = 'text-xs font-bold text-slate-500 pt-1.5 border-t border-indigo-100 flex items-center gap-1';
            }
            if (input) {
                input.classList.remove('border-rose-500', 'border-emerald-500', 'bg-rose-50', 'bg-emerald-50');
                input.classList.add('border-indigo-300', 'bg-indigo-50/50');
            }
            if (btn) {
                btn.disabled = true;
                btn.className = 'w-full bg-slate-200 text-slate-400 font-extrabold py-3 px-4 rounded-xl text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-not-allowed';
            }
            return;
        }

        if (feedback) {
            feedback.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin text-indigo-500"></i> Checking Token #${tokenVal}...`;
            feedback.className = 'text-xs font-bold text-indigo-600 pt-1.5 border-t border-indigo-100 flex items-center gap-1';
        }

        tokenCheckDebounceTimers[`token_${apptId}`] = setTimeout(async () => {
            try {
                const today = new Date().toISOString().split('T')[0];
                const url = `api/booking.php?action=check_token&doctor_id=${encodeURIComponent(doctorId)}&date=${today}&token_number=${tokenVal}&exclude_appointment_id=${apptId}`;
                const res = await fetch(url);
                const data = await res.json();

                if (data.status === 'success' && data.is_available) {
                    if (feedback) {
                        feedback.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i> <span class="text-emerald-700 font-bold">✓ Token #${tokenVal} is Available</span>`;
                        feedback.className = 'text-xs font-bold text-emerald-700 pt-1.5 border-t border-emerald-100 flex items-center gap-1';
                    }
                    if (input) {
                        input.classList.remove('border-rose-500', 'border-indigo-300', 'bg-rose-50', 'bg-indigo-50/50');
                        input.classList.add('border-emerald-500', 'bg-emerald-50');
                    }
                    if (btn) {
                        btn.disabled = false;
                        btn.className = 'w-full bg-gradient-to-r from-indigo-600 to-teal-600 hover:from-indigo-700 hover:to-teal-700 text-white font-extrabold py-3 px-4 rounded-xl text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2 cursor-pointer';
                    }
                } else {
                    const warnMsg = data.message || `⚠️ Token #${tokenVal} is ALREADY GIVEN to someone today!`;
                    if (feedback) {
                        feedback.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-rose-600"></i> <span class="text-rose-600 font-bold">${warnMsg}</span>`;
                        feedback.className = 'text-xs font-bold text-rose-600 pt-1.5 border-t border-rose-100 flex items-center gap-1';
                    }
                    if (input) {
                        input.classList.remove('border-emerald-500', 'border-indigo-300', 'bg-emerald-50', 'bg-indigo-50/50');
                        input.classList.add('border-rose-500', 'bg-rose-50');
                    }
                    if (btn) {
                        btn.disabled = true;
                        btn.className = 'w-full bg-rose-100 text-rose-400 font-extrabold py-3 px-4 rounded-xl text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-not-allowed';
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
                feedback.innerHTML = '<i class="fa-solid fa-user-doctor text-amber-500"></i> Please choose a consulting doctor first';
                feedback.className = 'text-xs font-bold text-amber-700 pt-1.5 border-t border-amber-100 flex items-center gap-1';
            }
            if (btn) {
                btn.disabled = true;
                btn.className = 'w-full bg-slate-200 text-slate-400 font-extrabold py-3.5 px-4 rounded-xl text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-not-allowed';
            }
            return;
        }

        if (!val || isNaN(tokenVal) || tokenVal <= 0) {
            if (feedback) {
                feedback.innerHTML = '<i class="fa-solid fa-keyboard text-slate-400"></i> Please type token number to check availability';
                feedback.className = 'text-xs font-bold text-slate-500 pt-1.5 border-t border-indigo-100 flex items-center gap-1';
            }
            if (input) {
                input.classList.remove('border-rose-500', 'border-emerald-500', 'bg-rose-50', 'bg-emerald-50');
                input.classList.add('border-indigo-400', 'bg-indigo-50/50');
            }
            if (btn) {
                btn.disabled = true;
                btn.className = 'w-full bg-slate-200 text-slate-400 font-extrabold py-3.5 px-4 rounded-xl text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-not-allowed';
            }
            return;
        }

        if (feedback) {
            feedback.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin text-indigo-500"></i> Checking Token #${tokenVal}...`;
            feedback.className = 'text-xs font-bold text-indigo-600 pt-1.5 border-t border-indigo-100 flex items-center gap-1';
        }

        tokenCheckDebounceTimers['inline_walkin'] = setTimeout(async () => {
            try {
                const today = new Date().toISOString().split('T')[0];
                const url = `api/booking.php?action=check_token&doctor_id=${encodeURIComponent(doctorId)}&date=${today}&token_number=${tokenVal}`;
                const res = await fetch(url);
                const data = await res.json();

                if (data.status === 'success' && data.is_available) {
                    if (feedback) {
                        feedback.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i> <span class="text-emerald-700 font-bold">✓ Token #${tokenVal} is Available</span>`;
                        feedback.className = 'text-xs font-bold text-emerald-700 pt-1.5 border-t border-emerald-100 flex items-center gap-1';
                    }
                    if (input) {
                        input.classList.remove('border-rose-500', 'border-indigo-400', 'bg-rose-50', 'bg-indigo-50/50');
                        input.classList.add('border-emerald-500', 'bg-emerald-50');
                    }
                    if (btn) {
                        btn.disabled = false;
                        btn.className = 'w-full bg-gradient-to-r from-indigo-600 to-teal-600 hover:from-indigo-700 hover:to-teal-700 text-white font-extrabold py-3.5 px-4 rounded-xl text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2 cursor-pointer';
                    }
                } else {
                    const warnMsg = data.message || `⚠️ Token #${tokenVal} is ALREADY GIVEN to someone today!`;
                    if (feedback) {
                        feedback.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-rose-600"></i> <span class="text-rose-600 font-bold">${warnMsg}</span>`;
                        feedback.className = 'text-xs font-bold text-rose-600 pt-1.5 border-t border-rose-100 flex items-center gap-1';
                    }
                    if (input) {
                        input.classList.remove('border-emerald-500', 'border-indigo-400', 'bg-emerald-50', 'bg-indigo-50/50');
                        input.classList.add('border-rose-500', 'bg-rose-50');
                    }
                    if (btn) {
                        btn.disabled = true;
                        btn.className = 'w-full bg-rose-100 text-rose-400 font-extrabold py-3.5 px-4 rounded-xl text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-not-allowed';
                    }
                }
            } catch (e) {
                console.error('Error checking walkin token:', e);
            }
        }, 200);
    }

    async function assignTokenForToday(appointmentId) {
        const input = document.getElementById(`manual-token-${appointmentId}`);
        const customToken = input ? parseInt(input.value) : 0;
        const btn = document.getElementById(`btn-assign-token-${appointmentId}`);

        if (!customToken || isNaN(customToken) || customToken <= 0) {
            alert('Please enter a valid token number.');
            if (input) input.focus();
            return;
        }

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Assigning Token...</span>';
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
                showToast(data.message || 'Token assigned successfully!', 'fa-solid fa-circle-check text-emerald-400');
                loadPatientProfile(patientId);
            } else {
                alert(data.message || 'Failed to assign token.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-ticket-simple text-sm"></i> <span>Assign Token &amp; Check-In</span>';
                }
            }
        } catch (err) {
            alert('Network error while assigning token.');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-ticket-simple text-sm"></i> <span>Assign Token &amp; Check-In</span>';
            }
        }
    }

    async function submitInlineWalkin() {
        const docId = document.getElementById('inline-walkin-doc').value;
        const type = document.getElementById('inline-walkin-type').value;
        const symptoms = document.getElementById('inline-walkin-symptoms').value.trim() || 'Walk-in consultation';
        const tokenInput = document.getElementById('inline-walkin-token');
        const customToken = tokenInput ? parseInt(tokenInput.value) : 0;
        const btn = document.getElementById('btn-submit-inline-walkin');

        if (!docId) {
            alert('Please select a consulting doctor.');
            return;
        }

        if (!customToken || isNaN(customToken) || customToken <= 0) {
            alert('Please type a valid token number given on patient slip.');
            if (tokenInput) tokenInput.focus();
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Assigning Token...</span>';

        try {
            const payload = {
                patient_id: patientId,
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
                showToast(data.message || 'Token assigned and patient checked in!', 'fa-solid fa-circle-check text-emerald-400');
                loadPatientProfile(patientId);
            } else {
                alert(data.message || 'Failed to create walk-in appointment.');
            }
        } catch(e) {
            alert('Network error creating walk-in appointment.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-ticket-simple text-sm"></i> <span>Book Appointment &amp; Assign Token</span>';
            }
        }
    }

    function renderUpcomingOnlineBookings(allOnlineBookings, todayDate) {
        let existingSec = document.getElementById('upcoming-online-bookings-sec');
        const upcoming = allOnlineBookings.filter(b => b.date > todayDate && b.status !== 'Cancelled');
        
        if (!existingSec) return;

        if (!upcoming.length) {
            existingSec.classList.add('hidden');
            existingSec.innerHTML = '';
            return;
        }

        existingSec.classList.remove('hidden');
        let itemsHtml = '';
        upcoming.forEach(b => {
            itemsHtml += `
                <div class="p-3 bg-indigo-50/60 rounded-2xl border border-indigo-100 flex items-center justify-between text-xs">
                    <div>
                        <div class="font-bold text-slate-900">${escapeHtml(formatDoctorName(b.doctor_name || 'Doctor'))}</div>
                        <div class="text-[11px] text-indigo-700 font-medium">📅 ${formatHighlightDate(b.date)} &bull; ${escapeHtml(b.slot)}</div>
                    </div>
                    <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800">Upcoming</span>
                </div>
            `;
        });

        existingSec.innerHTML = `
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/90 p-5 space-y-3">
                <h4 class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-1.5 pb-2 border-b border-slate-100">
                    <i class="fa-solid fa-calendar-days text-indigo-600"></i> Upcoming Online Bookings (${upcoming.length})
                </h4>
                <div class="space-y-2">${itemsHtml}</div>
            </div>
        `;
    }

    // ================= RECENT VISITS HISTORY =================
    function renderHistory(appts) {
        const cont = document.getElementById('history-container');
        const badge = document.getElementById('appt-count-badge');
        const secBadge = document.getElementById('history-section-badge');
        if (!cont) return;
        
        if (badge) badge.textContent = appts.length;
        if (secBadge) secBadge.textContent = `${appts.length} Visit${appts.length === 1 ? '' : 's'}`;

        if (!appts.length) {
            cont.innerHTML = '<div class="text-center text-slate-400 py-8 text-xs font-medium">No previous visits recorded in the system.</div>';
            return;
        }
        
        let html = '';
        appts.forEach(a => {
            const docName = a.doctor_name || a.doctor || 'Consultant';
            const deptName = a.dept_name || a.dept || a.department || 'General';
            const formattedDate = formatHighlightDate(a.date);
            const aId = a.id || a.appointment_id || 0;
            const aCode = a.appointment_code || (aId ? ('APP-' + String(aId).padStart(4, '0')) : '');
            const tokNum = a.token_number && parseInt(a.token_number) > 0 ? parseInt(a.token_number) : 0;
            html += `
                <div class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-slate-50/70 hover:bg-slate-100/80 rounded-2xl border border-slate-200/80 transition gap-2">
                    <div class="space-y-1 min-w-0 pr-2">
                        <div class="text-xs font-black text-slate-900 flex items-center gap-2 flex-wrap">
                            <span class="inline-block px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-bold border border-indigo-200/60 text-[11px]">📅 ${formattedDate}</span>
                            ${aCode ? `<span class="font-mono text-[11px] font-black px-2 py-0.5 rounded-md bg-slate-900 text-amber-300 shadow-2xs">${escapeHtml(aCode)}</span>` : ''}
                            ${tokNum ? `<span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 border border-amber-300">Token #${tokNum}</span>` : ''}
                            <span class="text-xs font-medium text-slate-400">&bull; ${escapeHtml(a.slot || '')}</span>
                        </div>
                        <div class="text-xs text-slate-700 font-semibold truncate">${escapeHtml(formatDoctorName(docName))} &bull; <span class="text-indigo-600 font-medium">${escapeHtml(deptName)}</span></div>
                        ${a.diagnoses && a.diagnoses.length ? `
                            <div class="text-[11px] text-slate-500 flex items-center gap-1.5 flex-wrap pt-0.5">
                                <span class="font-bold text-slate-600">Diagnosis:</span>
                                ${a.diagnoses.map(d => `<span class="bg-white px-2 py-0.5 rounded border border-slate-200 font-medium">${escapeHtml(d)}</span>`).join('')}
                            </div>
                        ` : ''}
                    </div>
                    <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto">
                        <span class="text-xs font-bold px-3 py-1 rounded-xl bg-white border border-slate-200 text-slate-700 shadow-2xs">${escapeHtml(a.status || 'Completed')}</span>
                    </div>
                </div>
            `;
        });
        cont.innerHTML = html;
    }

    // ================= FULL INFO MODAL =================
    function openFullInfoModal() {
        if (!currentPatientData) return;
        const p = currentPatientData;

        const fullName = `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient Record';
        const nameEl = document.getElementById('full-info-name');
        if (nameEl) nameEl.textContent = fullName;

        const mrnEl = document.getElementById('full-info-mrn');
        if (mrnEl) mrnEl.textContent = `MRN: ${p.id}`;

        let age = p.age || '--', gender = p.gender || '--', blood = p.blood_group || '--';
        if ((!age || age === '--') && p.demographics) {
            const parts = p.demographics.split(',').map(s => s.trim());
            parts.forEach(part => {
                if (part.endsWith('Y') || part.endsWith('y') || !isNaN(part)) age = part;
                if (part === 'Male' || part === 'Female' || part === 'Other') gender = part;
                if (part.includes('+') || part.includes('-')) blood = part;
            });
        }

        const ageEl = document.getElementById('full-info-age');
        if (ageEl) ageEl.textContent = age;

        const genEl = document.getElementById('full-info-gender');
        if (genEl) genEl.textContent = gender;

        const bldEl = document.getElementById('full-info-blood');
        if (bldEl) bldEl.textContent = blood;

        const phoneLink = document.getElementById('full-info-phone');
        if (phoneLink) {
            phoneLink.textContent = p.phone || 'Not provided';
            phoneLink.href = p.phone ? `tel:${p.phone.replace(/[^0-9+]/g, '')}` : '#';
        }

        const fatEl = document.getElementById('full-info-father');
        if (fatEl) fatEl.textContent = p.father_name || 'Not provided';

        const emNameEl = document.getElementById('full-info-em-name');
        if (emNameEl) emNameEl.textContent = p.emergency_contact_name || 'None listed';

        const emPhoneLink = document.getElementById('full-info-em-phone');
        if (emPhoneLink) {
            emPhoneLink.textContent = p.emergency_contact_phone || '';
            emPhoneLink.href = p.emergency_contact_phone ? `tel:${p.emergency_contact_phone.replace(/[^0-9+]/g, '')}` : '#';
        }

        const bedRow = document.getElementById('full-info-bed-row');
        const bedEl = document.getElementById('full-info-bed');
        if (bedRow && bedEl) {
            if (p.bed_number) {
                bedRow.classList.remove('hidden');
                bedEl.textContent = `Bed #${p.bed_number} (${p.status || 'Admitted'})`;
            } else {
                bedRow.classList.add('hidden');
            }
        }

        document.getElementById('modal-patient-full-info').classList.remove('hidden');
    }

    function closeFullInfoModal() {
        document.getElementById('modal-patient-full-info').classList.add('hidden');
    }

    // ================= PATIENT MEDICAL FILES & DOCTOR PRESCRIPTIONS =================
    function setFileCategoryFilter(cat, btn) {
        currentCategoryFilter = cat;
        document.querySelectorAll('.file-cat-filter').forEach(el => {
            el.className = "file-cat-filter px-3.5 py-2 rounded-xl font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition shrink-0 cursor-pointer";
        });
        btn.className = "file-cat-filter active-filter px-3.5 py-2 rounded-xl font-bold bg-indigo-600 text-white transition shrink-0 shadow-2xs cursor-pointer";
        filterPatientFiles();
    }

    function filterPatientFiles() {
        const query = (document.getElementById('file-search-input')?.value || '').toLowerCase().trim();
        const normalFiles = allPatientFiles.filter(f => (f.category || '') !== 'Admission Monitor');

        const filtered = normalFiles.filter(f => {
            if (currentCategoryFilter !== 'All') {
                const fCat = (f.category || '').toLowerCase();
                const targetCat = currentCategoryFilter.toLowerCase();
                if (targetCat === 'doctor letterhead' && !fCat.includes('letterhead')) return false;
                else if (targetCat === 'prescription' && !fCat.includes('prescription')) return false;
                else if (targetCat === 'lab report' && !fCat.includes('lab') && !fCat.includes('pathology')) return false;
                else if (targetCat === 'radiology scan' && !fCat.includes('radiology') && !fCat.includes('scan') && !fCat.includes('x-ray')) return false;
                else if (targetCat === 'other' && (fCat.includes('letterhead') || fCat.includes('prescription') || fCat.includes('lab') || fCat.includes('radiology'))) return false;
            }
            if (query) {
                const matchStr = `${f.title || ''} ${f.category || ''} ${f.uploaded_by_name || ''} ${f.file_date || ''}`.toLowerCase();
                if (!matchStr.includes(query)) return false;
            }
            return true;
        });

        renderFilesGrid(filtered);
    }

    function formatHighlightDate(dateStr) {
        if (!dateStr) return '';
        if (/^\d{1,2}-[A-Za-z]{3}-\d{4}$/.test(dateStr)) return dateStr;
        const d = new Date(dateStr);
        if (!isNaN(d.getTime())) {
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            return `${d.getDate()}-${months[d.getMonth()]}-${d.getFullYear()}`;
        }
        const match = String(dateStr).match(/(\d{4})-(\d{2})-(\d{2})/);
        if (match) {
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            return `${parseInt(match[3], 10)}-${months[parseInt(match[2], 10) - 1]}-${match[1]}`;
        }
        return dateStr;
    }

    function renderFilesGrid(files) {
        const grid = document.getElementById('patient-files-grid');
        const countBadge = document.getElementById('files-count-badge');
        const secCount = document.getElementById('files-section-count');
        if (countBadge) countBadge.textContent = files.length;
        if (secCount) secCount.textContent = `${files.length} Document${files.length === 1 ? '' : 's'}`;

        if (!files || files.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full py-12 px-4 text-center bg-slate-50/70 rounded-3xl border-2 border-dashed border-slate-200">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center text-2xl mx-auto mb-3">
                        <i class="fa-solid fa-file-circle-plus"></i>
                    </div>
                    <h4 class="text-sm font-black text-slate-800 mb-1">No Medical Files or Prescriptions Found</h4>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto mb-4">No doctor letterheads or diagnostic reports match the current filter.</p>
                    <button onclick="openUploadFileModal()" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs inline-flex items-center gap-2 transition shadow-xs cursor-pointer">
                        <i class="fa-solid fa-camera"></i>
                        <span>Upload First Doctor Letterhead / File</span>
                    </button>
                </div>
            `;
            return;
        }

        grid.innerHTML = files.map(f => {
            const isPdf = (f.mime_type === 'application/pdf') || (f.file_name && f.file_name.toLowerCase().endsWith('.pdf'));
            const thumbUrl = `api/file.php?id=${f.id}&thumb=1`;
            const fullUrl = `api/file.php?id=${f.id}&file=${encodeURIComponent(f.file_name || 'file')}`;
            const isLetterhead = (f.category || '').toLowerCase().includes('letterhead');
            const fileDateFormatted = f.formatted_date || formatHighlightDate(f.record_date || f.file_date);

            let catBadge = `<span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md bg-teal-50 text-teal-800 border border-teal-200">${escapeHtml(f.category || 'File')}</span>`;
            if (isLetterhead) {
                catBadge = `<span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200">📝 Doctor Letterhead</span>`;
            } else if ((f.category || '').toLowerCase().includes('prescription')) {
                catBadge = `<span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200">📋 Prescription</span>`;
            }

            return `
                <a href="patient_file_view.php?id=${f.id}" target="_blank" class="group bg-white rounded-2xl p-3 border border-slate-200/90 hover:border-indigo-400 hover:shadow-lg transition-all duration-300 flex flex-col justify-between">
                    <div>
                        <div class="aspect-[4/3] bg-slate-900/5 rounded-xl overflow-hidden mb-3 border border-slate-100 flex items-center justify-center relative group-hover:scale-[1.01] transition duration-300">
                            <div class="absolute top-2 left-2 px-2.5 py-1 rounded-lg bg-slate-900/85 backdrop-blur-md text-amber-300 font-black text-[11px] shadow-md border border-amber-400/30 flex items-center gap-1.5 z-10">
                                <i class="fa-regular fa-calendar-check text-amber-400"></i>
                                <span>${escapeHtml(fileDateFormatted)}</span>
                            </div>

                            ${isPdf ? `
                                <div class="flex flex-col items-center gap-1.5 text-rose-500">
                                    <i class="fa-solid fa-file-pdf text-4xl"></i>
                                    <span class="text-[9px] font-black uppercase tracking-wider text-rose-600 bg-rose-50 px-2 py-0.5 rounded border border-rose-100">PDF Document</span>
                                </div>
                            ` : `
                                <img src="${thumbUrl}" alt="${escapeHtml(f.title)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" onerror="this.src='${fullUrl}'; this.onerror=null;" />
                            `}

                            <div class="absolute inset-0 bg-indigo-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center backdrop-blur-xs">
                                <span class="px-3 py-1.5 rounded-xl bg-white text-slate-900 font-extrabold text-xs shadow-lg flex items-center gap-1.5">
                                    <i class="fa-solid fa-expand text-indigo-600"></i> Open Viewer
                                </span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-1 flex-wrap">
                                ${catBadge}
                                <span class="text-[10px] font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200/80 flex items-center gap-1">
                                    <i class="fa-regular fa-calendar text-amber-600"></i>
                                    <span>${escapeHtml(fileDateFormatted)}</span>
                                </span>
                            </div>

                            <h4 class="text-xs font-black text-slate-900 group-hover:text-indigo-600 transition truncate" title="${escapeHtml(f.title || 'Untitled Document')}">
                                ${escapeHtml(f.title || 'Doctor Letterhead Pad')}
                            </h4>

                            ${f.highlight ? `
                                <p class="text-[10px] font-semibold text-amber-900 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200/80 truncate">
                                    ⭐ ${escapeHtml(f.highlight)}
                                </p>
                            ` : ''}

                            <div class="text-[10px] text-slate-400 flex items-center gap-1 truncate pt-0.5">
                                <i class="fa-solid fa-user-doctor text-indigo-500"></i>
                                <span>${escapeHtml(f.uploaded_by_name || 'Hospital Staff')}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 mt-2 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-indigo-600">
                        <span class="group-hover:translate-x-1 transition-transform flex items-center gap-1 text-[11px]">
                            <span>View Full</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </span>
                        <span class="text-slate-400 text-[10px]">#${f.id}</span>
                    </div>
                </a>
            `;
        }).join('');
    }

    // ================= MULTI-IMAGE / FILE UPLOAD =================
    let quickSelectedFiles = [];
    let liveWebcamStream = null;

    function openUploadFileModal() {
        clearQuickFileSelection();
        stopLiveCameraViewfinder();
        document.getElementById('quick-file-title').value = 'Doctor Letterhead Pad';
        document.getElementById('quick-file-category').value = 'Doctor Letterhead';
        document.getElementById('quick-file-highlight').value = '';
        document.getElementById('modal-upload-patient-file').classList.remove('hidden');
    }

    function closeUploadFileModal() {
        stopLiveCameraViewfinder();
        document.getElementById('modal-upload-patient-file').classList.add('hidden');
    }

    // Direct phone camera capture with fallback to live webcam or native intent
    function triggerPhoneCamera() {
        const isMobile = /Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        const cameraInput = document.getElementById('quick-camera-input');
        const isSecure = window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';

        // On mobile or on non-HTTPS origins, always use native camera input directly
        // to bypass WebRTC camera permission restrictions and guarantee full resolution camera launch
        if (isMobile || !isSecure || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (cameraInput) {
                cameraInput.click();
            }
            return;
        }

        // On desktop with webcam & secure context, try live in-browser preview
        startLiveCameraViewfinder();
    }

    async function startLiveCameraViewfinder() {
        const viewfinder = document.getElementById('live-camera-viewfinder');
        const video = document.getElementById('live-camera-video');
        const cameraInput = document.getElementById('quick-camera-input');

        try {
            stopLiveCameraViewfinder();
            liveWebcamStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false
            });

            if (video && viewfinder) {
                video.srcObject = liveWebcamStream;
                viewfinder.classList.remove('hidden');
                video.play();
            }
        } catch (err) {
            console.warn("Live webcam stream unavailable, falling back to native file/camera input:", err);
            if (cameraInput) {
                cameraInput.click();
            }
        }
    }

    function captureLiveWebcamPhoto() {
        const video = document.getElementById('live-camera-video');
        if (!video || !video.videoWidth) return;

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        canvas.toBlob((blob) => {
            if (!blob) return;
            const file = new File([blob], `camera_${Date.now()}.jpg`, { type: 'image/jpeg' });
            quickSelectedFiles.push(file);
            renderQuickFilesPreview();
            stopLiveCameraViewfinder();
            showToast('Photo captured successfully', 'fa-solid fa-camera text-emerald-400');
        }, 'image/jpeg', 0.9);
    }

    function stopLiveCameraViewfinder() {
        if (liveWebcamStream) {
            liveWebcamStream.getTracks().forEach(t => t.stop());
            liveWebcamStream = null;
        }
        const viewfinder = document.getElementById('live-camera-viewfinder');
        if (viewfinder) viewfinder.classList.add('hidden');
    }

    function handleQuickFileSelection(input) {
        if (!input.files || input.files.length === 0) return;
        for (let i = 0; i < input.files.length; i++) {
            quickSelectedFiles.push(input.files[i]);
        }
        renderQuickFilesPreview();
        input.value = '';
    }

    function renderQuickFilesPreview() {
        const container = document.getElementById('quick-preview-container');
        const list = document.getElementById('quick-preview-list');
        const countEl = document.getElementById('quick-selected-count');
        if (!container || !list) return;

        if (quickSelectedFiles.length === 0) {
            container.classList.add('hidden');
            list.innerHTML = '';
            return;
        }

        container.classList.remove('hidden');
        countEl.textContent = `${quickSelectedFiles.length} file${quickSelectedFiles.length === 1 ? '' : 's'} selected`;

        list.innerHTML = '';
        quickSelectedFiles.forEach((file, idx) => {
            const item = document.createElement('div');
            item.className = "relative p-2 rounded-xl bg-white border border-slate-200 flex flex-col items-center text-center shadow-xs";
            
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = "absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-500 text-white text-[10px] flex items-center justify-center shadow hover:bg-rose-600 transition cursor-pointer";
            removeBtn.innerHTML = '<i class="fa-solid fa-xmark"></i>';
            removeBtn.onclick = (e) => {
                e.stopPropagation();
                quickSelectedFiles.splice(idx, 1);
                renderQuickFilesPreview();
            };

            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.className = "w-full h-14 object-cover rounded-lg mb-1 border border-slate-100";
                img.src = URL.createObjectURL(file);
                item.appendChild(img);
            } else {
                const iconDiv = document.createElement('div');
                iconDiv.className = "w-full h-14 bg-slate-100 rounded-lg mb-1 flex items-center justify-center text-rose-500 text-xl";
                iconDiv.innerHTML = '<i class="fa-solid fa-file-pdf"></i>';
                item.appendChild(iconDiv);
            }

            const nameP = document.createElement('p');
            nameP.className = "text-[10px] font-bold text-slate-800 truncate w-full";
            nameP.textContent = file.name;
            item.appendChild(nameP);

            const sizeP = document.createElement('p');
            sizeP.className = "text-[9px] text-slate-400 font-mono";
            sizeP.textContent = `${(file.size / 1024).toFixed(1)} KB`;
            item.appendChild(sizeP);

            item.appendChild(removeBtn);
            list.appendChild(item);
        });
    }

    function clearQuickFileSelection() {
        quickSelectedFiles = [];
        const fileInput = document.getElementById('quick-file-input');
        if (fileInput) fileInput.value = '';
        const camInput = document.getElementById('quick-camera-input');
        if (camInput) camInput.value = '';
        renderQuickFilesPreview();
    }

    async function handleQuickFileUpload(e) {
        e.preventDefault();
        if (!quickSelectedFiles || quickSelectedFiles.length === 0) {
            showToast('Please select or capture at least one image/file.', 'fa-solid fa-triangle-exclamation text-amber-400');
            return;
        }

        const title = document.getElementById('quick-file-title').value.trim() || 'Doctor Letterhead Pad';
        const category = document.getElementById('quick-file-category').value;
        const highlight = document.getElementById('quick-file-highlight').value.trim();

        const submitBtn = document.getElementById('btn-submit-quick-upload');
        const ogText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Uploading ' + quickSelectedFiles.length + ' file(s)...';

        try {
            const formData = new FormData();
            formData.append('patient_id', patientId);
            formData.append('title', title);
            formData.append('category', category);
            formData.append('highlight', highlight);
            formData.append('record_date', new Date().toISOString());

            quickSelectedFiles.forEach(f => {
                formData.append('files[]', f);
            });

            const res = await fetch('api/files.php?action=upload', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.status === 'success') {
                showToast(`${quickSelectedFiles.length} file(s) saved successfully.`, 'fa-solid fa-circle-check text-emerald-400');
                closeUploadFileModal();
                clearQuickFileSelection();
                loadPatientProfile(patientId);
                // Switch to files tab automatically
                switchProfileTab('files');
            } else {
                showToast(data.message || 'Unable to upload files.', 'fa-solid fa-triangle-exclamation text-rose-400');
            }
        } catch (err) {
            console.error(err);
            showToast('Failed to connect to server during upload.', 'fa-solid fa-triangle-exclamation text-rose-400');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = ogText;
        }
    }

    // ================= EDIT PROFILE =================
    function openEditProfile() {
        if (!currentPatientData) return;
        const p = currentPatientData;

        document.getElementById('ep-name').value = p.name || '';
        document.getElementById('ep-surname').value = p.surname || '';
        document.getElementById('ep-father').value = p.father_name || '';
        document.getElementById('ep-phone').value = p.phone || '';
        
        let age = p.age || '', gender = p.gender || '', blood = p.blood_group || '';
        if (!age && p.demographics) {
            const parts = p.demographics.split(',').map(s => s.trim());
            parts.forEach(part => {
                if (part.endsWith('Y') || part.endsWith('y')) age = part.replace(/[^0-9]/g, '');
                if (part === 'Male' || part === 'Female' || part === 'Other') gender = part;
                if (part.includes('+') || part.includes('-')) blood = part;
            });
        }
        
        document.getElementById('ep-age').value = age;
        document.getElementById('ep-gender').value = gender;
        document.getElementById('ep-blood').value = blood;
        document.getElementById('ep-em-name').value = p.emergency_contact_name || '';
        document.getElementById('ep-em-phone').value = p.emergency_contact_phone || '';

        document.getElementById('modal-edit-profile').classList.remove('hidden');
    }

    async function submitEditProfile(e) {
        e.preventDefault();
        const btn = document.getElementById('ep-submit-btn');
        const ogText = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
        btn.disabled = true;

        const payload = {
            id: currentPatientData.id,
            name: document.getElementById('ep-name').value.trim(),
            surname: document.getElementById('ep-surname').value.trim(),
            father: document.getElementById('ep-father').value.trim(),
            phone: document.getElementById('ep-phone').value.trim(),
            age: document.getElementById('ep-age').value.trim(),
            gender: document.getElementById('ep-gender').value.trim(),
            blood_group: document.getElementById('ep-blood').value.trim(),
            emergency_contact_name: document.getElementById('ep-em-name').value.trim(),
            emergency_contact_phone: document.getElementById('ep-em-phone').value.trim()
        };

        try {
            const res = await fetch('api/patients.php?action=update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            
            if (data.status === 'success') {
                showToast('Patient details updated successfully.', 'fa-solid fa-circle-check text-emerald-400');
                document.getElementById('modal-edit-profile').classList.add('hidden');
                loadPatientProfile(currentPatientData.id);
            } else {
                showToast(data.message || 'Failed to update patient profile.', 'fa-solid fa-triangle-exclamation text-rose-400');
            }
        } catch (err) {
            console.error(err);
            showToast('An unexpected network error occurred.', 'fa-solid fa-triangle-exclamation text-rose-400');
        } finally {
            btn.innerHTML = ogText;
            btn.disabled = false;
        }
    }

    // ================= DEDICATED INPATIENT BED OBSERVATIONS & MONITOR LOGS =================
    function renderAdmissionObservations(observations, patient) {
        const container = document.getElementById('admission-observations-container');
        const badge = document.getElementById('admission-obs-count-badge');
        const statusBadge = document.getElementById('admission-status-badge');

        if (badge) badge.textContent = `${observations.length} Log${observations.length === 1 ? '' : 's'}`;

        if (statusBadge) {
            if (patient && patient.bed_number) {
                statusBadge.className = "text-xs font-bold px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 flex items-center gap-1.5 shadow-2xs";
                statusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span><span>Currently Inpatient (Bed #${escapeHtml(patient.bed_number)})</span>`;
            } else if (observations && observations.length > 0) {
                statusBadge.className = "text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 flex items-center gap-1.5";
                statusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-slate-400"></span><span>Discharged (Permanent Stay Archive)</span>`;
            } else {
                statusBadge.className = "text-xs font-medium px-3 py-1.5 rounded-xl bg-slate-50 text-slate-500 border border-slate-200 flex items-center gap-1.5";
                statusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-slate-300"></span><span>No Bed Stay History</span>`;
            }
        }

        if (!observations || observations.length === 0) {
            container.innerHTML = `
                <div class="py-10 px-4 text-center bg-slate-50/70 rounded-2xl border-2 border-dashed border-slate-200">
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-xl mx-auto mb-2">
                        <i class="fa-solid fa-bed"></i>
                    </div>
                    <h4 class="text-sm font-black text-slate-800 mb-0.5">No Inpatient Bed Observations Recorded</h4>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto">When this patient is admitted to a bed, all hourly monitor snapshots and vitals observations will be permanently archived here.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = observations.map((obs, idx) => {
            const hasImages = obs.images && obs.images.length > 0;
            const vitalsList = [];
            if (obs.vital_bp) vitalsList.push(`<span class="bg-white px-2 py-0.5 rounded border border-slate-200"><strong>BP:</strong> ${escapeHtml(obs.vital_bp)}</span>`);
            if (obs.vital_pulse) vitalsList.push(`<span class="bg-white px-2 py-0.5 rounded border border-slate-200"><strong>HR:</strong> ${escapeHtml(obs.vital_pulse)} bpm</span>`);
            if (obs.vital_spo2) vitalsList.push(`<span class="bg-white px-2 py-0.5 rounded border border-slate-200"><strong>SpO2:</strong> ${escapeHtml(obs.vital_spo2)}%</span>`);
            if (obs.vital_temp) vitalsList.push(`<span class="bg-white px-2 py-0.5 rounded border border-slate-200"><strong>Temp:</strong> ${escapeHtml(obs.vital_temp)}°F</span>`);
            if (obs.vital_resp) vitalsList.push(`<span class="bg-white px-2 py-0.5 rounded border border-slate-200"><strong>Resp:</strong> ${escapeHtml(obs.vital_resp)}/min</span>`);

            return `
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-2xs hover:border-rose-200 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 mb-3 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-800 font-black text-xs flex items-center justify-center shrink-0">
                                #${observations.length - idx}
                            </span>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-black text-slate-900">${escapeHtml(obs.observation_hour || 'Observation Log')}</span>
                                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fa-solid fa-bed mr-1"></i>Bed ${escapeHtml(obs.bed_number)}
                                    </span>
                                    <span class="text-[10px] text-slate-400 font-bold">
                                        🕒 ${escapeHtml(obs.observed_time_12h || '')} • ${escapeHtml(obs.observed_date || '')}
                                    </span>
                                </div>
                                <div class="text-[10px] text-slate-500 font-medium mt-0.5">
                                    Recorded by: <span class="font-bold text-slate-700">${escapeHtml(obs.recorded_by_name || 'Staff')}</span>
                                </div>
                            </div>
                        </div>

                        ${vitalsList.length > 0 ? `
                            <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-700 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-100">
                                ${vitalsList.join(' ')}
                            </div>
                        ` : ''}
                    </div>

                    ${obs.notes ? `
                        <div class="mb-3 p-3 rounded-xl bg-amber-50/60 border border-amber-200/80 text-xs text-amber-950 font-medium">
                            <i class="fa-solid fa-clipboard-user text-amber-600 mr-1.5"></i>
                            <strong>Clinical Notes:</strong> ${escapeHtml(obs.notes)}
                        </div>
                    ` : ''}

                    <div>
                        <div class="text-[11px] font-bold text-slate-600 mb-2 flex items-center gap-1.5">
                            <i class="fa-solid fa-camera text-rose-600"></i>
                            <span>Machine &amp; Monitor Screen Photos (${obs.images ? obs.images.length : 0} photos)</span>
                        </div>

                        ${hasImages ? `
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                                ${obs.images.map(img => {
                                    const thumbSrc = img.thumbnail_path || img.image_path;
                                    const fullSrc = img.image_path;
                                    return `
                                        <div class="group relative bg-slate-900 rounded-xl overflow-hidden aspect-video border border-slate-200 hover:border-rose-400 cursor-pointer shadow-2xs"
                                             onclick="openObsImagePreview('${escapeHtml(fullSrc)}', '${escapeHtml(img.title || 'Bed Monitor Screen')}')">
                                            <img src="${escapeHtml(thumbSrc)}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" alt="Monitor Image">
                                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs font-bold gap-1">
                                                <i class="fa-solid fa-magnifying-glass-plus"></i> View
                                            </div>
                                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-black/75 text-[9px] font-mono text-white">
                                                ${escapeHtml(img.captured_time || '')}
                                            </span>
                                        </div>
                                    `;
                                }).join('')}
                            </div>
                        ` : `
                            <p class="text-xs text-slate-400 italic">No machine monitor images attached to this observation entry.</p>
                        `}
                    </div>
                </div>
            `;
        }).join('');
    }

    function openObsImagePreview(src, title) {
        const modal = document.getElementById('modal-obs-image-preview');
        if (!modal) return;
        document.getElementById('obs-preview-img').src = src;
        document.getElementById('obs-preview-title').textContent = title || 'Machine Monitor Screen';
        modal.classList.remove('hidden');
    }

    function closeObsImagePreview() {
        const modal = document.getElementById('modal-obs-image-preview');
        if (modal) modal.classList.add('hidden');
    }

    async function shareStaffQRToDoctor() {
        const text = `🏥 *Patient Health QR Dossier*\n\n` +
            `👤 *Name:* <?= addslashes($fullName) ?>\n` +
            `🆔 *MRN:* <?= addslashes($patient_id) ?>\n` +
            `🩸 *Blood Group:* <?= addslashes($blood ?: 'Not specified') ?>\n` +
            `🎂 *Age/Gender:* <?= addslashes(($age ? $age . ' Yrs' : '') . ($gender ? ' / ' . $gender : '')) ?>\n` +
            `🏥 *Hospital:* <?= addslashes($hospital_name) ?>\n\n` +
            `🔗 *Doctor Direct Access Link:*\n<?= addslashes($fullProfileUrl) ?>\n\n` +
            `*(Tap or scan link to view complete patient medical profile & prescriptions)*`;

        if (navigator.share) {
            try {
                await navigator.share({
                    title: 'Patient Health Record - <?= addslashes($fullName) ?>',
                    text: text,
                    url: '<?= addslashes($fullProfileUrl) ?>'
                });
                return;
            } catch(e) {}
        }

        navigator.clipboard.writeText(text).then(() => {
            showToast('Doctor access link & record copied to clipboard!', 'fa-solid fa-copy text-indigo-400');
        }).catch(() => {
            prompt('Copy Doctor Access Link:', '<?= addslashes($fullProfileUrl) ?>');
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
</script>

<!-- jsPDF & Medical File PDF Generator Engine -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="js/pdf-generator.js?v=<?= time() ?>"></script>

<?php include 'includes/patient_qr_card_modal.php'; ?>
<?php include 'includes/footer.php'; ?>
