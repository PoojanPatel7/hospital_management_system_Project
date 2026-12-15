<?php
require_once 'auth.php';
require_once 'db.php';
require_once __DIR__ . '/includes/hospital_config.php';

$hospital_id = $_SESSION['hospital_id'] ?? 1;

// Retrieve patient by token or patient_id
$patient_id = $_GET['patient_id'] ?? '';
$token = $_GET['token'] ?? '';

$patient = null;
if ($token) {
    $stmt = $conn->prepare("SELECT * FROM patients WHERE qr_token = ? AND (hospital_id = ? OR hospital_id IS NULL)");
    $stmt->bind_param("si", $token, $hospital_id);
    $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();
    if ($patient) {
        $patient_id = $patient['id'];
    }
} elseif ($patient_id) {
    $stmt = $conn->prepare("SELECT * FROM patients WHERE id = ? AND (hospital_id = ? OR hospital_id IS NULL)");
    $stmt->bind_param("si", $patient_id, $hospital_id);
    $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();
}

// Get consultation fee
$stmtFee = $conn->prepare("SELECT amount FROM consultation_charges WHERE charge_type = 'online_consultation' AND is_active = 1 AND (hospital_id = ? OR hospital_id IS NULL)");
$stmtFee->bind_param("i", $hospital_id);
$stmtFee->execute();
$feeRow = $stmtFee->get_result()->fetch_assoc();
$consultation_fee = $feeRow ? (float)$feeRow['amount'] : 500.00;

include 'includes/header.php';

if (!$patient):
    // Fetch recent/today online consultations or appointments
    $today = date('Y-m-d');
    $apptsStmt = $conn->prepare("
        SELECT a.id, a.patient_id, a.doctor_id, a.date, a.slot, a.status, a.stage, a.type,
               p.name, p.surname, p.phone, p.gender, p.age,
               d.name AS doctor_name
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN doctors d ON a.doctor_id = d.id
        WHERE (a.hospital_id = ? OR a.hospital_id IS NULL)
        ORDER BY (a.date = CURDATE()) DESC, a.id DESC
        LIMIT 10
    ");
    $apptsStmt->bind_param("i", $hospital_id);
    $apptsStmt->execute();
    $teleQueue = $apptsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="max-w-[1440px] mx-auto space-y-5 sm:space-y-6 pb-10">

    <!-- ================= ARCHITECTURAL HERO BANNER ================= -->
    <section class="cp-card p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5" data-cp-enter>
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
                    <i class="fa-solid fa-laptop-medical"></i>
                    <span>Telemedicine Workstation</span>
                </span>
                <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">
                    <span class="w-2 h-2 rounded-full bg-[#0F6B58] shrink-0"></span>
                    <span>Terminal Active</span>
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight">Online Consultations Terminal</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] font-medium max-w-2xl">Launch virtual doctor-patient clinical consultations, review lifetime electronic medical records, and issue digital prescriptions.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <div class="bg-[#FAF7F2] border border-[#E2D9CC] px-4 py-2 rounded-xl">
                <div class="text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider">Consultation Fee</div>
                <div class="text-lg font-extrabold text-[#182026] cp-mono cp-num">₹<?php echo number_format($consultation_fee, 2); ?></div>
            </div>
            <button
                type="button"
                data-cp-privacy-toggle
                onclick="toggleCarePulsePrivacy()"
                aria-pressed="false"
                class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 text-xs"
                title="Mask patient full names on shared monitors"
            >
                <i class="fa-regular fa-eye-slash text-xs"></i>
                <span class="cp-privacy-label">Privacy: Off</span>
            </button>
            <button type="button" onclick="openQRScannerModal()" class="cp-btn cp-btn-primary !min-h-[44px] !px-4 text-xs">
                <i class="fa-solid fa-qrcode"></i>
                <span>Scan Patient QR</span>
            </button>
        </div>
    </section>

    <!-- ================= PATIENT FAST SEARCH & SELECTION BAR ================= -->
    <section class="cp-card p-5 sm:p-6 space-y-4" data-cp-enter>
        <div>
            <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass text-[#A8432A]"></i>
                <span>Select Patient to Start Consultation</span>
            </h2>
            <p class="text-xs text-[#4B5563] font-medium mt-0.5">Type patient name, phone number, or Patient MRN (e.g., <span class="cp-mono">CP-2026-001</span>) to begin an online session.</p>
        </div>

        <div class="relative">
            <label for="tele-search-input" class="sr-only">Search patient by name, phone, or MRN</label>
            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-[#5C6470] text-sm pointer-events-none"></i>
            <input
                type="text"
                id="tele-search-input"
                placeholder="Search patient by Name, Phone, or MRN..."
                autocomplete="off"
                class="cp-input !pl-11 !min-h-[48px] text-sm font-semibold bg-[#FAF7F2] focus:bg-white"
                oninput="handleTeleSearch(this.value)"
            />
            <div id="tele-search-results" class="hidden absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] py-2 z-50 max-h-80 overflow-y-auto custom-scrollbar"></div>
        </div>
    </section>

    <!-- ================= RECENT PATIENTS & SCHEDULED VISITS ================= -->
    <section class="cp-card p-5 sm:p-6 space-y-4" data-cp-enter>
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E2D9CC]">
            <div>
                <h2 class="text-base font-extrabold text-[#182026] flex items-center gap-2">
                    <i class="fa-solid fa-hospital-user text-[#0F6B58]"></i>
                    <span>Recent Patients &amp; Scheduled Visits</span>
                </h2>
                <p class="text-xs text-[#5C6470] font-medium mt-0.5">Tap any patient record to open their active consultation terminal.</p>
            </div>
            <a href="queue.php" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3.5 text-xs">
                <span>View Full Pipeline</span>
                <i class="fa-solid fa-arrow-right text-[11px]"></i>
            </a>
        </div>

        <?php if (empty($teleQueue)): ?>
        <div class="py-10 px-4 text-center rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
            <div class="w-12 h-12 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xl mx-auto">
                <i class="fa-solid fa-laptop-medical"></i>
            </div>
            <p class="text-sm font-bold text-[#182026]">No recent appointments found</p>
            <p class="text-xs text-[#5C6470]">Use the search bar above or scan a patient QR pass to start an online consultation.</p>
        </div>
        <?php else: ?>

        <!-- Mobile Consult Cards (< 768px) -->
        <div class="md:hidden space-y-3">
            <?php foreach ($teleQueue as $row):
                $pName = trim(($row['name'] ?? '') . ' ' . ($row['surname'] ?? '')) ?: 'Patient';
                $pId = $row['patient_id'] ?: '';
                $statusText = $row['status'] ?: 'Scheduled';
                $stageNum = (int)($row['stage'] ?? 0);
                if ($statusText === 'Cancelled') {
                    $badgeCls = 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]';
                } elseif ($stageNum >= 5 || strpos($statusText, 'Discharged') !== false) {
                    $badgeCls = 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]';
                } elseif ($stageNum === 4 || $statusText === 'In Consultation') {
                    $badgeCls = 'bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]';
                } else {
                    $badgeCls = 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]';
                }
            ?>
            <article class="cp-card bg-[#FAF7F2] p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="font-extrabold text-sm text-[#182026] truncate cp-phi-mask"><?php echo htmlspecialchars($pName); ?></h3>
                        <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-[#5C6470]">
                            <span class="cp-mono cp-num font-bold text-[#A8432A]"><?php echo htmlspecialchars($pId); ?></span>
                            <?php if (!empty($row['phone'])): ?>
                                <a href="tel:<?php echo htmlspecialchars($row['phone']); ?>" class="cp-mono cp-num font-semibold text-[#182026] hover:underline">
                                    <?php echo htmlspecialchars($row['phone']); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="cp-pill text-[10px] border <?php echo $badgeCls; ?> shrink-0"><?php echo htmlspecialchars($statusText); ?></span>
                </div>

                <div class="bg-white border border-[#E2D9CC] rounded-xl p-3 text-xs space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#5C6470] font-semibold">Doctor</span>
                        <span class="font-bold text-[#182026] truncate"><?php echo htmlspecialchars($row['doctor_name'] ?: 'General Physician'); ?></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#5C6470] font-semibold">Schedule</span>
                        <span class="cp-mono cp-num font-bold text-[#182026]"><?php echo htmlspecialchars(trim(($row['date'] ?? '') . ' ' . ($row['slot'] ?? ''))); ?></span>
                    </div>
                </div>

                <a href="online_consult.php?patient_id=<?php echo urlencode($pId); ?>" class="cp-btn cp-btn-primary w-full !min-h-[44px] text-xs">
                    <i class="fa-solid fa-video"></i>
                    <span>Start Consult</span>
                </a>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- Desktop Consult Table (>= 768px) -->
        <div class="hidden md:block overflow-x-auto border border-[#E2D9CC] rounded-2xl">
            <table class="w-full text-left text-xs text-[#4B5563] border-collapse">
                <thead>
                    <tr class="bg-[#FAF7F2] text-[11px] font-extrabold text-[#182026] uppercase tracking-wider border-b border-[#E2D9CC]">
                        <th class="py-3.5 px-4">Patient</th>
                        <th class="py-3.5 px-4 text-right">MRN / ID</th>
                        <th class="py-3.5 px-4">Doctor</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Date &amp; Time</th>
                        <th class="py-3.5 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2D9CC] bg-white">
                    <?php foreach ($teleQueue as $row):
                        $pName = trim(($row['name'] ?? '') . ' ' . ($row['surname'] ?? '')) ?: 'Patient';
                        $pId = $row['patient_id'] ?: '';
                        $statusText = $row['status'] ?: 'Scheduled';
                        $stageNum = (int)($row['stage'] ?? 0);
                        if ($statusText === 'Cancelled') {
                            $badgeCls = 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]';
                        } elseif ($stageNum >= 5 || strpos($statusText, 'Discharged') !== false) {
                            $badgeCls = 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]';
                        } elseif ($stageNum === 4 || $statusText === 'In Consultation') {
                            $badgeCls = 'bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]';
                        } else {
                            $badgeCls = 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]';
                        }
                    ?>
                    <tr class="hover:bg-[#FAF7F2] transition">
                        <td class="py-3.5 px-4">
                            <div class="font-extrabold text-[#182026] text-sm cp-phi-mask"><?php echo htmlspecialchars($pName); ?></div>
                            <?php if (!empty($row['phone'])): ?>
                                <div class="text-[11px] cp-mono cp-num text-[#5C6470]"><?php echo htmlspecialchars($row['phone']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 text-right cp-mono cp-num font-bold text-[#A8432A] whitespace-nowrap">
                            <?php echo htmlspecialchars($pId); ?>
                        </td>
                        <td class="py-3.5 px-4 font-bold text-[#182026]">
                            <?php echo htmlspecialchars($row['doctor_name'] ?: 'General Physician'); ?>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="cp-pill text-[11px] border <?php echo $badgeCls; ?>"><?php echo htmlspecialchars($statusText); ?></span>
                        </td>
                        <td class="py-3.5 px-4 text-right cp-mono cp-num text-[#182026] font-semibold whitespace-nowrap">
                            <?php echo htmlspecialchars(trim(($row['date'] ?? '') . ' ' . ($row['slot'] ?? ''))); ?>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <a href="online_consult.php?patient_id=<?php echo urlencode($pId); ?>" class="cp-btn cp-btn-ink !min-h-[38px] !py-1.5 !px-3.5 !text-xs">
                                <i class="fa-solid fa-video text-[#A7DFD2] text-[11px]"></i>
                                <span>Start Consult</span>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</div>

<script>
let teleSearchTimer = null;

function escapeHtmlTele(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('click', (e) => {
    const input = document.getElementById('tele-search-input');
    const drop = document.getElementById('tele-search-results');
    if (drop && input && !drop.contains(e.target) && e.target !== input) {
        drop.classList.add('hidden');
    }
});

function handleTeleSearch(val) {
    clearTimeout(teleSearchTimer);
    const q = (val || '').trim();
    const drop = document.getElementById('tele-search-results');
    if (!drop) return;
    if (q.length < 1) {
        drop.classList.add('hidden');
        drop.innerHTML = '';
        return;
    }
    drop.classList.remove('hidden');
    drop.innerHTML = `
        <div class="p-3 space-y-2">
            <div class="cp-skel h-10 w-full rounded-xl"></div>
            <div class="cp-skel h-10 w-full rounded-xl"></div>
        </div>
    `;
    teleSearchTimer = setTimeout(async () => {
        try {
            const res = await fetch(`api/patients.php?action=search&q=${encodeURIComponent(q)}`);
            const data = await res.json();
            if (data.status === 'success' && data.patients && data.patients.length > 0) {
                let html = '<div class="divide-y divide-[#F2ECE1]">';
                data.patients.forEach(p => {
                    const fullName = p.full_name || `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient';
                    const initial = p.name ? p.name.charAt(0).toUpperCase() : 'P';
                    html += `
                        <a href="online_consult.php?patient_id=${encodeURIComponent(p.id)}" class="flex items-center justify-between gap-3 p-3 hover:bg-[#FAF7F2] transition">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-xs flex items-center justify-center shrink-0">
                                    ${escapeHtmlTele(initial)}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs sm:text-sm font-extrabold text-[#182026] truncate cp-phi-mask">${escapeHtmlTele(fullName)}</div>
                                    <div class="text-[11px] text-[#5C6470] cp-mono cp-num truncate">${escapeHtmlTele(p.id)} | ${escapeHtmlTele(p.phone || 'No phone')}</div>
                                </div>
                            </div>
                            <span class="shrink-0 cp-btn cp-btn-ink !min-h-[36px] !py-1 !px-3 !text-xs">
                                <span>Consult</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </span>
                        </a>
                    `;
                });
                html += '</div>';
                drop.innerHTML = html;
            } else {
                drop.innerHTML = '<div class="p-4 text-center text-xs font-semibold text-[#5C6470]">No matching patients found.</div>';
            }
        } catch(e) {
            drop.innerHTML = '<div class="p-3 text-center text-xs font-bold text-[#C81E1E]">Error searching patients.</div>';
        }
    }, 200);
}
</script>

<?php
include 'includes/footer.php';
return;
endif;

$patientFullName = trim(($patient['name'] ?? '') . ' ' . ($patient['surname'] ?? '')) ?: 'Patient';
$patientInitials = function_exists('cp_initials') ? cp_initials($patientFullName, 'PT') : strtoupper(substr($patientFullName, 0, 2));
?>

<div class="max-w-[1440px] mx-auto space-y-5 sm:space-y-6 pb-10">

    <!-- ================= CONSULTATION ROOM HEADER ================= -->
    <section class="cp-card p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-cp-enter>
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
                    <i class="fa-solid fa-video"></i>
                    <span>Consultation Room</span>
                </span>
                <span id="consult-session-badge" class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px] cp-num">
                    Initializing session...
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#182026]">Online Consultation</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] font-medium">
                Consulting with patient: <span class="font-extrabold text-[#182026] cp-phi-mask"><?php echo htmlspecialchars($patientFullName); ?></span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="openInvoiceDrawer({ patient_id: patientId, patient_name: <?php echo htmlspecialchars(json_encode($patientFullName), ENT_QUOTES, 'UTF-8'); ?>, appointment_id: currentConsultationId, invoice_type: 'online' })" class="bg-[#E7F5F1] hover:bg-[#D1EFE6] text-[#0F6B58] border border-[#A7DFD2] px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold cp-mono cp-num cursor-pointer transition flex items-center gap-2" title="Issue or view consultation invoice">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <span>Fee: ₹<?php echo number_format($consultation_fee, 2); ?> &bull; Invoice</span>
            </button>
            <button
                type="button"
                data-cp-privacy-toggle
                onclick="toggleCarePulsePrivacy()"
                aria-pressed="false"
                class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 text-xs"
                title="Mask patient full names on shared monitors"
            >
                <i class="fa-regular fa-eye-slash text-xs"></i>
                <span class="cp-privacy-label">Privacy: Off</span>
            </button>
            <a href="online_consult.php" class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 text-xs">
                <i class="fa-solid fa-arrow-left text-[#A8432A]"></i>
                <span>All Consults</span>
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 items-start">

        <!-- Left Column: Patient Profile & Files -->
        <div class="lg:col-span-1 space-y-5">
            <!-- Profile Summary -->
            <section class="cp-card p-5 sm:p-6 space-y-5" data-cp-enter>
                <div class="flex items-center gap-3.5 pb-4 border-b border-[#E2D9CC]">
                    <div class="w-14 h-14 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg font-extrabold shrink-0">
                        <?php echo htmlspecialchars($patientInitials); ?>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-extrabold text-[#182026] truncate cp-phi-mask"><?php echo htmlspecialchars($patientFullName); ?></h2>
                        <p class="text-xs font-bold text-[#A8432A] cp-mono cp-num mt-0.5"><?php echo htmlspecialchars($patient['id']); ?></p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="block text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider">Age / Gender</span>
                        <span class="font-extrabold text-[#182026] cp-num mt-0.5 block">
                            <?php echo htmlspecialchars($patient['age'] ?: '-'); ?> / <?php echo htmlspecialchars($patient['gender'] ?: '-'); ?>
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="block text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider">Blood Group</span>
                        <span class="font-extrabold text-[#C81E1E] mt-0.5 block"><?php echo htmlspecialchars($patient['blood_group'] ?: '-'); ?></span>
                    </div>
                    <div class="col-span-2 p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-between gap-2">
                        <span class="text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider">Phone</span>
                        <?php if (!empty($patient['phone'])): ?>
                            <a href="tel:<?php echo htmlspecialchars($patient['phone']); ?>" class="font-extrabold text-[#182026] cp-mono cp-num hover:text-[#A8432A] hover:underline">
                                <?php echo htmlspecialchars($patient['phone']); ?>
                            </a>
                        <?php else: ?>
                            <span class="font-bold text-[#5C6470]">-</span>
                        <?php endif; ?>
                    </div>
                </div>

                <a href="patient_profile.php?id=<?php echo urlencode($patient['id']); ?>" class="cp-btn cp-btn-secondary w-full !min-h-[44px] text-xs">
                    <i class="fa-solid fa-folder-open text-[#0F6B58]"></i>
                    <span>Open Full Dossier</span>
                </a>
            </section>

            <!-- Previous Files Gallery -->
            <section class="cp-card p-5 sm:p-6 space-y-4" data-cp-enter>
                <div class="flex items-center justify-between">
                    <h3 class="font-extrabold text-[#182026] text-base">Patient Files Gallery</h3>
                    <span id="files-count-badge" class="cp-pill cp-num text-[11px] bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]">0</span>
                </div>
                <div class="grid grid-cols-2 gap-3" id="filesGallery" aria-live="polite">
                    <div class="cp-skel aspect-square rounded-xl"></div>
                    <div class="cp-skel aspect-square rounded-xl"></div>
                </div>
                <button type="button" onclick="loadFiles()" class="cp-btn cp-btn-secondary w-full !min-h-[44px] text-xs">
                    <i class="fa-solid fa-arrows-rotate text-[#A8432A]"></i>
                    <span>Refresh Files</span>
                </button>
            </section>
        </div>

        <!-- Right Column: Consultation Form & History -->
        <div class="lg:col-span-2 space-y-5">
            <section class="cp-card p-5 sm:p-7" data-cp-enter>
                <h2 class="text-lg font-extrabold text-[#182026] mb-5 border-b border-[#E2D9CC] pb-3.5">Consultation Details</h2>

                <form id="consultationForm" onsubmit="submitConsultation(event)" class="space-y-4 sm:space-y-5">
                    <input type="hidden" id="consultation_id" value="">

                    <div>
                        <label for="diagnosis" class="block text-xs font-extrabold text-[#5C6470] uppercase tracking-wider mb-1.5">Diagnosis</label>
                        <textarea id="diagnosis" rows="2" class="cp-input bg-[#FAF7F2] focus:bg-white text-sm" placeholder="Enter patient diagnosis"></textarea>
                    </div>

                    <div>
                        <label for="prescription_notes" class="block text-xs font-extrabold text-[#5C6470] uppercase tracking-wider mb-1.5">Prescription Notes</label>
                        <textarea id="prescription_notes" rows="3" class="cp-input bg-[#FAF7F2] focus:bg-white text-sm" placeholder="Enter medicines and dosages"></textarea>
                    </div>

                    <div>
                        <label for="prescription_files" class="block text-xs font-extrabold text-[#5C6470] uppercase tracking-wider mb-1.5">Upload Prescription Images (Optional)</label>
                        <input
                            type="file"
                            id="prescription_files"
                            multiple
                            accept="image/*,application/pdf"
                            class="cp-input !py-2 text-xs sm:text-sm bg-[#FAF7F2] focus:bg-white file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#182026] file:text-white hover:file:bg-[#253038] file:cursor-pointer"
                        >
                    </div>

                    <div>
                        <label for="doctor_notes" class="block text-xs font-extrabold text-[#5C6470] uppercase tracking-wider mb-1.5">Doctor Notes (Private)</label>
                        <textarea id="doctor_notes" rows="2" class="cp-input bg-[#FAF7F2] focus:bg-white text-sm" placeholder="Internal clinical notes"></textarea>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 pt-4 border-t border-[#E2D9CC]">
                        <button type="button" id="btn-save-draft" onclick="saveConsultation()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-5 text-xs sm:text-sm">
                            <i class="fa-regular fa-floppy-disk"></i>
                            <span>Save Draft</span>
                        </button>
                        <button type="submit" id="btn-complete-consult" class="cp-btn cp-btn-primary !min-h-[44px] !px-6 text-xs sm:text-sm">
                            <i class="fa-solid fa-check"></i>
                            <span>Complete Consultation</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- Previous Consultations -->
            <section class="cp-card p-5 sm:p-6 space-y-4" data-cp-enter>
                <h2 class="font-extrabold text-[#182026] text-base border-b border-[#E2D9CC] pb-3.5">Previous Consultations</h2>
                <div class="space-y-3" id="previousConsultations" aria-live="polite">
                    <div class="cp-skel h-20 w-full rounded-xl"></div>
                    <div class="cp-skel h-20 w-full rounded-xl"></div>
                </div>
            </section>
        </div>

    </div>
</div>

<!-- Simple Lightbox Modal -->
<div id="lightbox" class="hidden fixed inset-0 z-[200] bg-[#182026]/90 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Medical file preview" onclick="closeLightbox()">
    <img id="lightboxImg" src="" alt="Medical file preview" class="max-w-full max-h-full object-contain rounded-xl" onclick="event.stopPropagation()">
    <button type="button" onclick="closeLightbox()" aria-label="Close file preview" class="fixed top-4 right-4 w-11 h-11 rounded-xl bg-white text-[#182026] hover:bg-[#FAF7F2] flex items-center justify-center text-lg shadow-lg cursor-pointer">
        <i class="fa-solid fa-xmark"></i>
    </button>
</div>

<script>
const patientId = "<?php echo htmlspecialchars($patient_id); ?>";
const fee = <?php echo $consultation_fee; ?>;
let currentConsultationId = null;

function escapeHtmlConsult(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

const PDF_THUMB_SVG = 'data:image/svg+xml;base64,' + btoa('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" fill="#FAF7F2"/><rect x="28" y="20" width="64" height="80" rx="8" fill="#FFFFFF" stroke="#E2D9CC" stroke-width="2"/><rect x="38" y="34" width="44" height="16" rx="4" fill="#FCEEE9"/><text x="60" y="46" font-family="sans-serif" font-size="10" font-weight="bold" fill="#A8432A" text-anchor="middle">PDF</text><line x1="38" y1="64" x2="82" y2="64" stroke="#CBBFA9" stroke-width="3" stroke-linecap="round"/><line x1="38" y1="76" x2="74" y2="76" stroke="#E2D9CC" stroke-width="3" stroke-linecap="round"/></svg>');
const FILE_FALLBACK_SVG = 'data:image/svg+xml;base64,' + btoa('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" fill="#FAF7F2"/><text x="60" y="64" font-family="sans-serif" font-size="13" font-weight="bold" fill="#5C6470" text-anchor="middle">File</text></svg>');

document.addEventListener('DOMContentLoaded', () => {
    initiateConsultation();
    loadFiles();
    loadPreviousConsultations();

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeLightbox();
    });
});

async function initiateConsultation() {
    const badge = document.getElementById('consult-session-badge');
    if (window.HospitalPreloader) {
        window.HospitalPreloader.show({
            title: 'Preparing consultation room...',
            subtitle: 'Initializing session and loading clinical records.'
        });
    }

    try {
        const res = await fetch('api/consultation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'initiate', patient_id: patientId })
        });
        const data = await res.json();
        if (data.status === 'success') {
            currentConsultationId = data.consultation_id;
            document.getElementById('consultation_id').value = currentConsultationId;
            if (badge) {
                badge.textContent = `Session #${currentConsultationId} Active`;
                badge.className = 'cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px] cp-num';
            }
            if (window.HospitalPreloader) {
                window.HospitalPreloader.setSuccess(`Consultation session #${currentConsultationId} active.`);
            }
        } else {
            if (badge) {
                badge.textContent = 'Session Error';
                badge.className = 'cp-pill bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] text-[11px]';
            }
            if (window.HospitalPreloader) {
                window.HospitalPreloader.showError({
                    title: 'Session error',
                    message: data.message || 'Failed to initiate consultation session.',
                    onRetry: initiateConsultation
                });
            }
            showToast('Error', data.message || 'Failed to initiate session', 'error');
        }
    } catch (err) {
        console.error(err);
        if (window.HospitalPreloader) {
            window.HospitalPreloader.showError({
                title: 'Connection error',
                message: 'Unable to initiate consultation session.',
                onRetry: initiateConsultation
            });
        }
    }
}

async function loadFiles() {
    const gallery = document.getElementById('filesGallery');
    const countBadge = document.getElementById('files-count-badge');
    if (gallery) {
        gallery.innerHTML = '<div class="cp-skel aspect-square rounded-xl"></div><div class="cp-skel aspect-square rounded-xl"></div>';
    }

    try {
        const res = await fetch(`api/pdf.php?action=get_pdf_data&patient_id=${encodeURIComponent(patientId)}`);
        const data = await res.json();

        if (data.status === 'success' && data.files) {
            gallery.innerHTML = '';
            if (countBadge) countBadge.textContent = String(data.files.length);

            if (data.files.length === 0) {
                gallery.innerHTML = '<div class="col-span-2 text-xs font-semibold text-[#5C6470] text-center py-6 bg-[#FAF7F2] rounded-xl border border-[#E2D9CC]">No medical files uploaded</div>';
                return;
            }

            data.files.forEach(f => {
                const isPdf = Boolean(f.is_pdf) || (f.file_url || '').toLowerCase().endsWith('.pdf');
                const thumb = isPdf ? PDF_THUMB_SVG : (f.thumb_url || f.file_url);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = "relative group rounded-xl overflow-hidden border border-[#E2D9CC] hover:border-[#A8432A] cursor-pointer bg-[#FAF7F2] aspect-square flex flex-col justify-between text-left transition";
                btn.innerHTML = `
                    <img src="${escapeHtmlConsult(thumb)}" alt="${escapeHtmlConsult(f.title)}" class="w-full h-full object-cover transition duration-200" onerror="this.src='${FILE_FALLBACK_SVG}'" />
                    <div class="absolute inset-x-0 bottom-0 bg-[#182026]/85 p-2 text-white">
                        <p class="text-[11px] font-bold truncate">${escapeHtmlConsult(f.title)}</p>
                        <p class="text-[10px] text-[#E2D9CC] cp-mono cp-num truncate">${escapeHtmlConsult(f.record_date || '')}</p>
                    </div>
                `;
                btn.onclick = () => {
                    if (isPdf) {
                        window.open(f.file_url, '_blank', 'noopener');
                    } else {
                        openLightbox(f.file_url);
                    }
                };
                gallery.appendChild(btn);
            });
        }
    } catch (err) {
        console.error(err);
        if (gallery) {
            gallery.innerHTML = '<div class="col-span-2 text-xs font-bold text-[#C81E1E] text-center py-4">Unable to load files</div>';
        }
    }
}

function openLightbox(url) {
    document.getElementById('lightboxImg').src = url;
    document.getElementById('lightbox').classList.remove('hidden');
}

function closeLightbox() {
    document.getElementById('lightbox').classList.add('hidden');
    document.getElementById('lightboxImg').src = '';
}

async function loadPreviousConsultations() {
    const container = document.getElementById('previousConsultations');
    if (container) {
        container.innerHTML = '<div class="cp-skel h-20 w-full rounded-xl"></div><div class="cp-skel h-20 w-full rounded-xl"></div>';
    }

    try {
        const res = await fetch(`api/consultation.php?action=get_patient_consultations&patient_id=${encodeURIComponent(patientId)}`);
        const data = await res.json();
        container.innerHTML = '';

        if (data.status === 'success' && Array.isArray(data.data) && data.data.length > 0) {
            data.data.forEach(c => {
                if (c.id == currentConsultationId) return;

                const div = document.createElement('article');
                div.className = "p-4 rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] space-y-2";
                div.innerHTML = `
                    <div class="flex flex-wrap justify-between items-center gap-2">
                        <span class="cp-pill text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">Dr. ${escapeHtmlConsult(c.doctor_name || c.doctor_id)}</span>
                        <span class="text-[11px] text-[#5C6470] cp-mono cp-num font-semibold">${escapeHtmlConsult(c.started_at || '')}</span>
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-[#182026]">Diagnosis: <span class="font-normal text-[#4B5563]">${escapeHtmlConsult(c.diagnosis || 'N/A')}</span></p>
                    <p class="text-xs sm:text-sm font-bold text-[#182026]">Prescription: <span class="font-normal text-[#4B5563]">${escapeHtmlConsult(c.prescription_notes || 'N/A')}</span></p>
                `;
                container.appendChild(div);
            });
            if (container.children.length === 0) {
                container.innerHTML = '<p class="text-xs sm:text-sm text-[#5C6470] font-medium">No previous completed consultations.</p>';
            }
        } else {
            container.innerHTML = '<p class="text-xs sm:text-sm text-[#5C6470] font-medium">No previous consultations.</p>';
        }
    } catch (err) {
        console.error(err);
        if (container) {
            container.innerHTML = '<p class="text-xs font-bold text-[#C81E1E]">Could not load previous consultations.</p>';
        }
    }
}

async function saveConsultation() {
    if (!currentConsultationId) return;

    const draftBtn = document.getElementById('btn-save-draft');
    if (draftBtn) draftBtn.disabled = true;

    const formData = new FormData();
    formData.append('action', 'save_consultation');
    formData.append('id', currentConsultationId);
    formData.append('patient_id', patientId);
    formData.append('diagnosis', document.getElementById('diagnosis').value);
    formData.append('prescription_notes', document.getElementById('prescription_notes').value);
    formData.append('doctor_notes', document.getElementById('doctor_notes').value);
    formData.append('consultation_fee', fee);

    const filesInput = document.getElementById('prescription_files');
    if (filesInput.files.length > 0) {
        for (let i = 0; i < filesInput.files.length; i++) {
            formData.append('prescription_files[]', filesInput.files[i]);
        }
    }

    try {
        const res = await fetch('api/consultation.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.status === 'success') {
            showToast('Success', 'Draft saved successfully');
            loadFiles();
        } else {
            showToast('Error', data.message || 'Failed to save', 'error');
        }
    } catch (err) {
        showToast('Error', 'Failed to save', 'error');
    } finally {
        if (draftBtn) draftBtn.disabled = false;
    }
}

async function submitConsultation(e) {
    e.preventDefault();
    if (!currentConsultationId) return;

    const completeBtn = document.getElementById('btn-complete-consult');
    if (completeBtn) {
        completeBtn.disabled = true;
        completeBtn.textContent = 'Completing...';
    }

    await saveConsultation();

    const formData = new FormData();
    formData.append('action', 'complete');
    formData.append('id', currentConsultationId);
    formData.append('patient_id', patientId);

    try {
        const res = await fetch('api/consultation.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.status === 'success') {
            const badge = document.getElementById('consult-session-badge');
            if (badge) badge.textContent = `Session #${currentConsultationId} Completed`;
            showToast('Success', 'Consultation marked as complete');
            setTimeout(() => {
                window.location.href = 'patients.php';
            }, 1200);
        } else {
            showToast('Error', data.message || 'Failed to complete', 'error');
            if (completeBtn) {
                completeBtn.disabled = false;
                completeBtn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Complete Consultation</span>';
            }
        }
    } catch (err) {
        showToast('Error', 'Failed to complete', 'error');
        if (completeBtn) {
            completeBtn.disabled = false;
            completeBtn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Complete Consultation</span>';
        }
    }
}
</script>

<?php include __DIR__ . '/includes/components/invoice_drawer.php'; ?>
<?php include 'includes/footer.php'; ?>
