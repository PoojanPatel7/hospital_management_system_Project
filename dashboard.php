<?php
require_once 'auth.php';
require_once 'db.php';
require_once __DIR__ . '/includes/hospital_config.php';
include 'includes/header.php';

$hospital_name = $_SESSION['hospital_name'] ?? CP_HOSPITAL_FULL_NAME;
$isStaffUser = isStaff();
$isAdminUser = isAdmin();

$user_name = $isAdminUser ? ($_SESSION['username'] ?? 'Gopalbhai') : ($_SESSION['staff_name'] ?? 'Staff Member');
$user_role = $isAdminUser ? 'Super Administrator' : ($_SESSION['staff_role'] ?? 'Hospital Staff');
$user_dept = $_SESSION['staff_department'] ?? '';

$roleLower = strtolower($user_role);
$isDoctor = (strpos($roleLower, 'doctor') !== false || strpos($roleLower, 'physician') !== false || strpos($roleLower, 'surgeon') !== false || strpos($roleLower, 'rmo') !== false || strpos($roleLower, 'medical officer') !== false);
$isNurse = (strpos($roleLower, 'nurse') !== false);
$isReceptionist = (strpos($roleLower, 'reception') !== false);
$isPharmacist = (strpos($roleLower, 'pharm') !== false);
$isLabTech = (strpos($roleLower, 'lab') !== false || strpos($roleLower, 'patholog') !== false);

$todayDate = date('Y-m-d');

$systemMode = getSystemMode($conn);
$isAiEnabled = isAiModeEnabled($conn);

// Fetch Ward Bed Stats for Inpatient Station
$bedStats = ['total_beds' => 0, 'occupied_beds' => 0, 'available_beds' => 0, 'icu_occupied' => 0, 'icu_total' => 0];
$bedStatsRes = $conn->query("SELECT
    COUNT(*) as total_beds,
    SUM(CASE WHEN status='Occupied' THEN 1 ELSE 0 END) as occupied_beds,
    SUM(CASE WHEN status='Available' THEN 1 ELSE 0 END) as available_beds,
    SUM(CASE WHEN type='ICU' AND status='Occupied' THEN 1 ELSE 0 END) as icu_occupied,
    SUM(CASE WHEN type='ICU' THEN 1 ELSE 0 END) as icu_total
FROM beds");
if ($bedStatsRes && $row = $bedStatsRes->fetch_assoc()) {
    $bedStats = $row;
}

// Check today's personal attendance for staff
$loggedStaffId = (int)($_SESSION['staff_id'] ?? 0);
$myTodayAttendance = null;
if ($isStaffUser && $loggedStaffId > 0) {
    $myAttStmt = $conn->prepare("SELECT * FROM staff_attendance WHERE staff_id = ? AND date = ? ORDER BY id DESC LIMIT 1");
    if ($myAttStmt) {
        $myAttStmt->bind_param("is", $loggedStaffId, $todayDate);
        $myAttStmt->execute();
        $myTodayAttendance = $myAttStmt->get_result()->fetch_assoc();
    }
}

$current_hour = (int)date('H');
if ($current_hour < 12) {
    $greeting = "Good morning";
} elseif ($current_hour < 17) {
    $greeting = "Good afternoon";
} else {
    $greeting = "Good evening";
}

// Check online appointment booking state
$online_booking_active = 1;
$res = $conn->query("SHOW COLUMNS FROM system_state LIKE 'online_booking_enabled'");
if ($res && $res->num_rows == 0) {
    $conn->query("ALTER TABLE system_state ADD COLUMN online_booking_enabled TINYINT(1) DEFAULT 1");
}
$stRes = $conn->query("SELECT online_booking_enabled FROM system_state WHERE id = 1");
if ($stRes && $stRow = $stRes->fetch_assoc()) {
    $online_booking_active = (int)($stRow['online_booking_enabled'] ?? 1);
}

// Fetch all staff members & today's attendance for dashboard roster
$hospital_id = !empty($_SESSION['hospital_id']) ? (int)$_SESSION['hospital_id'] : 1;
$staffListQuery = "
    SELECT s.id, s.staff_code, s.first_name, s.last_name, s.role, s.department, s.shift, s.phone, s.status, s.avatar,
           a.status AS att_status, a.check_in_time
    FROM staff s
    LEFT JOIN staff_attendance a ON s.id = a.staff_id AND a.date = ?
    WHERE (s.hospital_id = ? OR s.hospital_id IS NULL)
    ORDER BY
        CASE
            WHEN a.status = 'Present' THEN 1
            WHEN a.status = 'Late' THEN 2
            WHEN a.status = 'Half Day' THEN 3
            WHEN a.status = 'On Leave' THEN 4
            WHEN a.status = 'Absent' THEN 5
            ELSE 6
        END ASC,
        s.first_name ASC
";
$staffStmt = $conn->prepare($staffListQuery);
$staffStmt->bind_param("si", $todayDate, $hospital_id);
$staffStmt->execute();
$staffResult = $staffStmt->get_result();
$dashboardStaffList = [];
$staffCounts = ['total' => 0, 'present' => 0, 'absent' => 0, 'leave' => 0, 'off_duty' => 0];

while ($st = $staffResult->fetch_assoc()) {
    $staffCounts['total']++;
    $att = $st['att_status'] ?? '';
    if ($att === 'Present' || $att === 'Late') {
        $staffCounts['present']++;
    } elseif ($att === 'Absent') {
        $staffCounts['absent']++;
    } elseif ($att === 'On Leave' || $att === 'Half Day') {
        $staffCounts['leave']++;
    } else {
        $staffCounts['off_duty']++;
    }
    $dashboardStaffList[] = $st;
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-5 sm:space-y-6 font-sans">

    <?php if ($isAiEnabled): ?>
    <!-- Academic AI Suite Bar -->
    <div class="cp-card dash-card p-4 sm:p-5 bg-[#182026] text-white border-[#182026] flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-lg text-[#F2C9BE] shrink-0">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white/15 text-[#F2C9BE]">
                        Project AI Suite Active
                    </span>
                    <span class="text-xs font-semibold text-[#A7DFD2]">Vision Kiosk &amp; Model Telemetry Enabled</span>
                </div>
                <h3 class="text-sm sm:text-base font-extrabold tracking-tight text-white mt-0.5">Bhooma AI Assistant, Face Attendance &amp; Training Lab</h3>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="ai_training_dashboard.php" class="cp-btn cp-btn-primary min-h-[44px] sm:!min-h-[36px] !py-1.5 !px-3.5 !text-xs">
                <i class="fa-solid fa-chart-line"></i>
                <span>AI Training Lab</span>
            </a>
            <button type="button" onclick="toggleSystemMode('client')" class="cp-btn min-h-[44px] sm:!min-h-[36px] !py-1.5 !px-3.5 !text-xs bg-white/10 hover:bg-white/20 text-white border-white/20">
                <i class="fa-solid fa-hospital"></i>
                <span>Client Mode</span>
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= 1. ARCHITECTURAL COMMAND HERO ================= -->
    <section class="cp-card dash-card p-3.5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 sm:gap-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1.5 sm:mb-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold tracking-wide uppercase bg-[#182026] text-white">
                    <?php if ($isAdminUser): ?>
                        <i class="fa-solid fa-crown text-[#F2C9BE]"></i>
                        <span>Super Administrator</span>
                    <?php elseif ($isDoctor): ?>
                        <i class="fa-solid fa-stethoscope text-[#A7DFD2]"></i>
                        <span>Doctor &bull; <?php echo strtoupper(htmlspecialchars($user_dept ?: 'Clinical')); ?></span>
                    <?php elseif ($isNurse): ?>
                        <i class="fa-solid fa-user-nurse text-[#F2C9BE]"></i>
                        <span>Nursing &bull; Ward Desk</span>
                    <?php elseif ($isReceptionist): ?>
                        <i class="fa-solid fa-hospital-user text-[#F2C9BE]"></i>
                        <span>Front Desk &bull; Reception</span>
                    <?php elseif ($isPharmacist): ?>
                        <i class="fa-solid fa-prescription-bottle-medical text-[#A7DFD2]"></i>
                        <span>Hospital Pharmacy</span>
                    <?php elseif ($isLabTech): ?>
                        <i class="fa-solid fa-vials text-[#F2C9BE]"></i>
                        <span>Lab Diagnostics</span>
                    <?php else: ?>
                        <i class="fa-solid fa-id-badge text-[#F2C9BE]"></i>
                        <span>Staff &bull; <?php echo strtoupper(htmlspecialchars($user_role)); ?></span>
                    <?php endif; ?>
                </span>

                <?php if ($isStaffUser): ?>
                    <?php if ($myTodayAttendance && ($myTodayAttendance['status'] ?? '') === 'Present'): ?>
                        <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>On Duty (In <?php echo date('h:i A', strtotime($myTodayAttendance['check_in_time'])); ?>)</span>
                        </span>
                    <?php else: ?>
                        <a href="selfie_attendance.php" class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] hover:bg-[#FDE68A] text-[11px] transition">
                            <i class="fa-solid fa-camera text-[#B45309]"></i>
                            <span>Check-In Needed &rarr;</span>
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
                        <i class="fa-solid fa-location-dot text-[#A8432A]"></i>
                        <span><?php echo htmlspecialchars(CP_HOSPITAL_CITY); ?> Command Desk</span>
                    </span>
                <?php endif; ?>
            </div>

            <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-[#182026] tracking-tight leading-tight">
                <?php echo htmlspecialchars($hospital_name); ?>
            </h1>
            <p class="text-xs sm:text-base text-[#4B5563] font-medium mt-0.5 sm:mt-1">
                <?php echo $greeting; ?>, <span class="font-bold text-[#182026]"><?php echo htmlspecialchars($user_name); ?></span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto">
            <!-- Live Clock & Date -->
            <div class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex items-center gap-2">
                <i class="fa-regular fa-clock text-xs text-[#A8432A]"></i>
                <span id="dash-live-time" class="text-xs sm:text-sm font-bold cp-mono cp-num text-[#182026]">--:--:--</span>
                <span class="text-[#CBBFA9]">|</span>
                <span id="dash-live-date" class="text-xs font-semibold text-[#4B5563]">Today</span>
            </div>

            <!-- Front-Desk Privacy Mask Toggle (hidden on lg+ where sticky topbar provides it) -->
            <button
                type="button"
                data-cp-privacy-toggle
                onclick="toggleCarePulsePrivacy()"
                aria-pressed="false"
                class="hidden sm:inline-flex lg:hidden cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 !text-xs"
                title="Mask patient full names on reception monitors"
            >
                <i class="fa-regular fa-eye-slash text-xs"></i>
                <span class="cp-privacy-label">Privacy: Off</span>
            </button>

            <!-- Command Palette Shortcut (hidden on lg+ where sticky topbar provides it) -->
            <button
                type="button"
                onclick="if(typeof openCarePulsePalette==='function') openCarePulsePalette();"
                class="hidden md:inline-flex lg:hidden cp-btn cp-btn-secondary !min-h-[38px] !py-1.5 !px-3 !text-xs"
                title="Quick Jump (Ctrl+K)"
            >
                <i class="fa-solid fa-magnifying-glass text-xs text-[#A8432A]"></i>
                <span>Quick Jump</span>
                <kbd class="ml-0.5 px-1.5 py-0.5 rounded bg-[#FAF7F2] border border-[#E2D9CC] text-[10px] cp-mono text-[#5C6470]">Ctrl+K</kbd>
            </button>

            <!-- Online Booking Toggle -->
            <?php if ($isAdminUser || $canManageAppts): ?>
            <button
                id="btn-dash-booking-toggle"
                type="button"
                onclick="toggleDashboardBooking()"
                class="cp-btn min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3.5 !text-xs whitespace-nowrap border <?php echo $online_booking_active ? 'bg-[#E7F5F1] border-[#A7DFD2] text-[#0F6B58] hover:bg-[#D5EFE8]' : 'bg-[#FEE2E2] border-[#FCA5A5] text-[#C81E1E] hover:bg-[#FECACA]'; ?>"
            >
                <i id="dash-booking-toggle-icon" class="fa-solid <?php echo $online_booking_active ? 'fa-toggle-on text-[#0F6B58]' : 'fa-toggle-off text-[#C81E1E]'; ?> text-sm"></i>
                <span id="dash-booking-toggle-text">Online Booking: <?php echo $online_booking_active ? 'Active' : 'Paused'; ?></span>
            </button>
            <?php else: ?>
            <div class="px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-2 border <?php echo $online_booking_active ? 'bg-[#E7F5F1] border-[#A7DFD2] text-[#0F6B58]' : 'bg-[#FAF7F2] border-[#E2D9CC] text-[#4B5563]'; ?>">
                <span class="w-2 h-2 rounded-full <?php echo $online_booking_active ? 'bg-[#0F6B58]' : 'bg-[#9CA3AF]'; ?>"></span>
                <span>Online Booking: <?php echo $online_booking_active ? 'Active' : 'Paused'; ?></span>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Urgent Critical Triage Alert (Hidden unless emergency_cases > 0) -->
    <div id="dash-emergency-alert" class="hidden cp-card p-4 sm:p-5 bg-[#FEE2E2] !border-[#FCA5A5]">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#C81E1E] text-white flex items-center justify-center text-sm font-bold shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#991B1B]">Urgent Triage Required</span>
                    <div id="dash-emergency-count" class="text-sm font-extrabold text-[#182026] cp-num">0 Critical Cases in Queue</div>
                </div>
            </div>
            <a href="queue.php" class="cp-btn cp-btn-danger min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-4 !text-xs self-start sm:self-auto">
                <span>Open Urgent Queue</span>
                <i class="fa-solid fa-arrow-right text-[11px]"></i>
            </a>
        </div>
    </div>

    <!-- ================= 2. RECEPTION & QUICK CHECK-IN HUB ================= -->
    <section class="cp-card dash-card p-4 sm:p-7 space-y-4 sm:space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 sm:pb-4 border-b border-[#E2D9CC]">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-base font-extrabold shrink-0">
                    <?php if ($isDoctor): ?>
                        <i class="fa-solid fa-stethoscope"></i>
                    <?php elseif ($isNurse): ?>
                        <i class="fa-solid fa-bed-pulse"></i>
                    <?php elseif ($isPharmacist): ?>
                        <i class="fa-solid fa-prescription-bottle-medical"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-hospital-user"></i>
                    <?php endif; ?>
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">
                        <?php echo $isDoctor ? 'Patient Lookup &amp; Clinical Consult' : 'Reception &amp; Quick Check-In'; ?>
                    </h2>
                    <p class="hidden sm:block text-xs text-[#5C6470] font-medium">
                        Search by Name, Mobile, or MRN to check in walk-ins, assign tokens, or open dossiers.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="index.php" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3.5 !text-xs">
                    <i class="fa-solid fa-user-plus text-[#A8432A]"></i>
                    <span>New Patient</span>
                </a>
                <a href="queue.php" class="cp-btn cp-btn-ink min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3.5 !text-xs">
                    <i class="fa-solid fa-bars-staggered text-[#A7DFD2]"></i>
                    <span>Live Pipeline</span>
                </a>
            </div>
        </div>

        <!-- Primary Action Row: QR Scanner + Live Autocomplete Search -->
        <div class="flex flex-col lg:flex-row items-stretch gap-3">
            <button type="button" onclick="openQRScannerModal()" class="cp-btn cp-btn-primary !min-h-[48px] !px-5 !text-sm shrink-0">
                <i class="fa-solid fa-qrcode text-base"></i>
                <span>Scan Patient QR</span>
            </button>

            <div class="relative flex-1">
                <div class="flex items-center bg-[#FAF7F2] border border-[#CBBFA9] hover:border-[#9A8E7A] focus-within:bg-white focus-within:border-[#A8432A] focus-within:ring-2 focus-within:ring-[#A8432A]/15 rounded-xl p-1 transition">
                    <i class="fa-solid fa-magnifying-glass text-[#A8432A] ml-3 text-sm pointer-events-none"></i>
                    <input
                        type="text"
                        id="reception-search-input"
                        placeholder="Search name, mobile, or MRN..."
                        autocomplete="off"
                        class="w-full bg-transparent px-3 py-2 text-sm font-semibold text-[#182026] placeholder:text-[#5C6470] focus:outline-none"
                        oninput="handleReceptionSearch(this.value)"
                        onkeydown="if(event.key==='Enter') executeReceptionSearch()"
                    />
                    <button
                        type="button"
                        onclick="executeReceptionSearch()"
                        class="cp-btn cp-btn-ink min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-4 !text-xs shrink-0"
                    >
                        <span>Search</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </button>
                </div>

                <!-- Live Autocomplete Dropdown -->
                <div id="reception-search-results" class="hidden absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] py-2 z-50 max-h-96 overflow-y-auto custom-scrollbar"></div>
            </div>
        </div>

        <!-- Live Reception Counter Strip (4 metrics) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 pt-1">
            <a href="queue.php" class="p-3 sm:p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-[#5C6470]">Checked-In Today</div>
                    <div class="text-xl font-extrabold text-[#182026] cp-num mt-0.5" id="hub-stat-total">0</div>
                </div>
                <i class="fa-solid fa-hospital-user text-[#A8432A] text-base"></i>
            </a>

            <a href="queue.php" class="p-3 sm:p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#FCD34D] transition flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-[#5C6470]">Waiting</div>
                    <div class="text-xl font-extrabold text-[#B45309] cp-num mt-0.5" id="hub-stat-waiting">0</div>
                </div>
                <i class="fa-solid fa-user-clock text-[#B45309] text-base"></i>
            </a>

            <a href="queue.php" class="p-3 sm:p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#A7DFD2] transition flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-[#5C6470]">With Doctor</div>
                    <div class="text-xl font-extrabold text-[#0F6B58] cp-num mt-0.5" id="hub-stat-consulting">0</div>
                </div>
                <i class="fa-solid fa-stethoscope text-[#0F6B58] text-base"></i>
            </a>

            <a href="queue.php" class="p-3 sm:p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold text-[#5C6470]">Completed</div>
                    <div class="text-xl font-extrabold text-[#182026] cp-num mt-0.5" id="hub-stat-completed">0</div>
                </div>
                <i class="fa-solid fa-circle-check text-[#0F6B58] text-base"></i>
            </a>
        </div>
    </section>

    <!-- ================= 3. KEY METRICS OVERVIEW (6 TILES) ================= -->
    <section class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
        <a href="patients.php" class="cp-card cp-card-interactive dash-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between text-xs font-bold text-[#5C6470]">
                <span>Patients</span>
                <i class="fa-solid fa-users text-[#A8432A]"></i>
            </div>
            <div id="kpi-patients" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num my-1.5">--</div>
            <div class="text-[11px] text-[#5C6470] font-semibold">Registered records</div>
        </a>

        <a href="queue.php" class="cp-card cp-card-interactive dash-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between text-xs font-bold text-[#5C6470]">
                <span>Active Queue</span>
                <i class="fa-solid fa-bars-staggered text-[#0F6B58]"></i>
            </div>
            <div id="kpi-queue" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num my-1.5">--</div>
            <div class="text-[11px] text-[#0F6B58] font-bold">In OPD flow</div>
        </a>

        <a href="appointments.php" class="cp-card cp-card-interactive dash-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between text-xs font-bold text-[#5C6470]">
                <span>Today Appts</span>
                <i class="fa-solid fa-calendar-check text-[#A8432A]"></i>
            </div>
            <div id="kpi-appointments" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num my-1.5">--</div>
            <div class="text-[11px] text-[#5C6470] font-semibold">Scheduled today</div>
        </a>

        <a href="beds.php" class="cp-card cp-card-interactive dash-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between text-xs font-bold text-[#5C6470]">
                <span>Available Beds</span>
                <i class="fa-solid fa-bed-pulse text-[#0F6B58]"></i>
            </div>
            <div id="kpi-beds" class="text-2xl sm:text-3xl font-extrabold text-[#0F6B58] cp-num my-1.5">--</div>
            <div class="text-[11px] text-[#5C6470] font-semibold">Ward &amp; ICU ready</div>
        </a>

        <a href="doctors.php" class="cp-card cp-card-interactive dash-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between text-xs font-bold text-[#5C6470]">
                <span>Doctors</span>
                <i class="fa-solid fa-user-doctor text-[#182026]"></i>
            </div>
            <div id="kpi-doctors" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num my-1.5">--</div>
            <div class="text-[11px] text-[#5C6470] font-semibold">Medical staff</div>
        </a>

        <a href="staff.php" class="cp-card cp-card-interactive dash-card p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between text-xs font-bold text-[#5C6470]">
                <span>Staff On Duty</span>
                <i class="fa-solid fa-user-check text-[#A8432A]"></i>
            </div>
            <div id="kpi-staff" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num my-1.5">--</div>
            <div class="text-[11px] text-[#5C6470] font-semibold">Punched in today</div>
        </a>
    </section>

    <!-- ================= 4. LIVE OPD PIPELINE + WARD/WORKSTATION ================= -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- Left 7 Cols: Active OPD Pipeline -->
        <div class="lg:col-span-7 cp-card dash-card p-5 sm:p-6 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC]">
                <div>
                    <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Active OPD Pipeline</h3>
                    <p class="text-[11px] text-[#5C6470] font-medium">Real-time patient movement across today's 4 stages</p>
                </div>
                <a href="queue.php" class="text-xs font-bold text-[#A8432A] hover:underline flex items-center gap-1 shrink-0">
                    <span>Manage All</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <!-- 4-Stage Summary Strip -->
            <div class="grid grid-cols-4 gap-2 sm:gap-3">
                <div class="p-2.5 sm:p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-center">
                    <div class="text-[11px] font-bold text-[#5C6470]"><span class="hidden sm:inline">1. </span>Arrived</div>
                    <div id="stage-count-1" class="text-lg sm:text-2xl font-extrabold text-[#182026] cp-num mt-0.5">0</div>
                </div>
                <div class="p-2.5 sm:p-3 rounded-xl bg-[#FEF3C7]/60 border border-[#FCD34D] text-center">
                    <div class="text-[11px] font-bold text-[#78350F]"><span class="hidden sm:inline">2. </span>Waiting</div>
                    <div id="stage-count-2" class="text-lg sm:text-2xl font-extrabold text-[#B45309] cp-num mt-0.5">0</div>
                </div>
                <div class="p-2.5 sm:p-3 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-center">
                    <div class="text-[11px] font-bold text-[#0F6B58]"><span class="hidden sm:inline">3. </span>Consult</div>
                    <div id="stage-count-3" class="text-lg sm:text-2xl font-extrabold text-[#0F6B58] cp-num mt-0.5">0</div>
                </div>
                <div class="p-2.5 sm:p-3 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-center">
                    <div class="text-[11px] font-bold text-[#A8432A]"><span class="hidden sm:inline">4. </span>Exit</div>
                    <div id="stage-count-4" class="text-lg sm:text-2xl font-extrabold text-[#A8432A] cp-num mt-0.5">0</div>
                </div>
            </div>

            <!-- Inline Skeleton Container shown during initial fetch -->
            <div id="dash-queue-loading-skeleton"></div>

            <!-- Desktop Table View (>= 768px) -->
            <div id="dash-queue-desktop-wrap" class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider border-b border-[#E2D9CC]">
                            <th class="py-2.5 px-3">Token</th>
                            <th class="py-2.5 px-3">Patient</th>
                            <th class="py-2.5 px-3">Doctor</th>
                            <th class="py-2.5 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="dash-live-queue-body" class="divide-y divide-[#F2ECE1]">
                    </tbody>
                </table>
            </div>

            <!-- Streamlined Mobile Card Stack (< 768px): 1-tap patient triage cards -->
            <div id="dash-live-queue-mobile" class="md:hidden space-y-2"></div>
        </div>

        <!-- Right 5 Cols: Ward/AI Status + System/Workstation Hub -->
        <div class="lg:col-span-5 space-y-5">
            <?php if ($isAiEnabled): ?>
            <!-- AI Assistant Control (College Mode) -->
            <div class="cp-card dash-card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#182026] text-white flex items-center justify-center text-sm">
                            <i class="fa-solid fa-brain text-[#F2C9BE]"></i>
                        </div>
                        <h3 class="text-base font-extrabold text-[#182026] tracking-tight">AI Clinical Engine</h3>
                    </div>
                    <span id="ai-telemetry-badge" class="cp-pill bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC] text-[10px]">Checking...</span>
                </div>

                <div class="flex items-center justify-between p-4 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-[#182026]">Hospital AI Model</span>
                            <span id="ai-model-status-pill" class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-[#E2D9CC] text-[#4B5563]">OFF</span>
                        </div>
                        <div id="ai-model-serving-name" class="text-[11px] cp-mono text-[#5C6470] mt-0.5"><?php @require_once __DIR__ . '/ai/config.php'; echo htmlspecialchars(function_exists('loadAiConfig') ? (loadAiConfig($conn, $hospital_id)['default_model'] ?? 'hms-ai:latest') : 'hms-ai:latest'); ?></div>
                    </div>
                    <button
                        type="button"
                        id="btn-ai-toggle-quick"
                        onclick="toggleAiEngineModel()"
                        class="cp-btn cp-btn-ink !min-h-[36px] !py-1.5 !px-3.5 !text-xs"
                    >
                        <i id="btn-ai-icon" class="fa-solid fa-power-off text-xs"></i>
                        <span id="btn-ai-text">Turn ON</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" onclick="openChatbotModal()" class="cp-btn cp-btn-primary !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-message"></i>
                        <span>Open Assistant</span>
                    </button>
                    <a href="ai_training_dashboard.php" class="cp-btn cp-btn-secondary !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-chart-line text-[#A8432A]"></i>
                        <span>Training Lab</span>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <!-- Live Ward & Bed Station Card (Hospital Mode) -->
            <div class="cp-card dash-card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-bed-pulse"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold text-[#182026] tracking-tight">Live Ward &amp; Beds</h3>
                            <p class="text-[11px] text-[#5C6470] font-medium">Inpatient occupancy &amp; ICU status</p>
                        </div>
                    </div>
                    <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px] cp-num">
                        <?php echo (int)($bedStats['occupied_beds'] ?? 0); ?> / <?php echo (int)($bedStats['total_beds'] ?? 0); ?> Occupied
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider">ICU Ward</span>
                            <span class="w-2 h-2 rounded-full <?php echo ((int)$bedStats['icu_occupied'] > 0) ? 'bg-[#C81E1E]' : 'bg-[#0F6B58]'; ?>"></span>
                        </div>
                        <div class="text-lg font-extrabold text-[#182026] cp-mono cp-num">
                            <?php echo (int)$bedStats['icu_occupied']; ?> <span class="text-xs text-[#5C6470] font-normal">/ <?php echo (int)$bedStats['icu_total']; ?> In Use</span>
                        </div>
                        <div class="text-[11px] text-[#0F6B58] font-bold mt-1 cp-num">
                            <?php echo max(0, (int)$bedStats['icu_total'] - (int)$bedStats['icu_occupied']); ?> ICU Free
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider">General / OPD</span>
                            <span class="w-2 h-2 rounded-full bg-[#A8432A]"></span>
                        </div>
                        <div class="text-lg font-extrabold text-[#182026] cp-mono cp-num">
                            <?php echo max(0, (int)$bedStats['occupied_beds'] - (int)$bedStats['icu_occupied']); ?> <span class="text-xs text-[#5C6470] font-normal">/ <?php echo max(0, (int)$bedStats['total_beds'] - (int)$bedStats['icu_total']); ?> In Use</span>
                        </div>
                        <div class="text-[11px] text-[#4B5563] font-semibold mt-1 cp-num">
                            <?php echo max(0, max(0, (int)$bedStats['total_beds'] - (int)$bedStats['icu_total']) - max(0, (int)$bedStats['occupied_beds'] - (int)$bedStats['icu_occupied'])); ?> General Free
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <a href="beds.php" class="cp-btn cp-btn-pine min-h-[44px] sm:!min-h-[42px] !text-xs">
                        <i class="fa-solid fa-bed-pulse"></i>
                        <span>Bed Monitor</span>
                    </a>
                    <a href="patients.php" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[42px] !text-xs">
                        <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
                        <span>Patient Files</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- System & Data Card (Admin) OR Staff Workstation Links (Staff) -->
            <?php if ($isAdminUser): ?>
            <div class="cp-card dash-card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC]">
                    <h3 class="text-base font-extrabold text-[#182026] tracking-tight">System &amp; Backups</h3>
                    <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">Healthy</span>
                </div>
                <div class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs font-bold text-[#4B5563]">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-database text-[#A8432A]"></i>
                        <span>MySQL Database</span>
                    </div>
                    <span class="text-[#182026] cp-mono">Connected</span>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="settings.php?tab=backup" class="cp-btn cp-btn-ink min-h-[44px] sm:!min-h-[40px] !text-xs">
                        <i class="fa-solid fa-download text-xs"></i>
                        <span>Backup DB</span>
                    </a>
                    <a href="settings.php?tab=backup" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[40px] !text-xs">
                        <i class="fa-solid fa-rotate-left text-xs text-[#A8432A]"></i>
                        <span>Settings &amp; Restore</span>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="cp-card dash-card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC]">
                    <h3 class="text-base font-extrabold text-[#182026] tracking-tight">Workstation Shortcuts</h3>
                    <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">Ready</span>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="beds.php" class="cp-btn cp-btn-secondary !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-bed-pulse text-[#0F6B58]"></i>
                        <span>Ward &amp; ICU</span>
                    </a>
                    <a href="selfie_attendance.php" class="cp-btn cp-btn-secondary !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-camera text-[#A8432A]"></i>
                        <span>My Attendance</span>
                    </a>
                    <a href="queue.php" class="cp-btn cp-btn-ink !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-bars-staggered text-[#A7DFD2]"></i>
                        <span>Live Queue</span>
                    </a>
                    <a href="patients.php" class="cp-btn cp-btn-secondary !min-h-[40px] !text-xs">
                        <i class="fa-solid fa-address-book text-[#A8432A]"></i>
                        <span>Directory</span>
                    </a>
                </div>
                <div class="p-3 bg-[#FAF7F2] rounded-xl border border-[#E2D9CC] flex items-center justify-between text-xs text-[#4B5563]">
                    <span>Role: <strong class="text-[#182026]"><?php echo htmlspecialchars($user_role); ?></strong></span>
                    <a href="guide.php" class="text-[#A8432A] hover:underline font-bold">User Guide &rarr;</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ================= MOBILE PROGRESSIVE DISCLOSURE FOR SECONDARY DESKTOP WIDGETS ================= -->
    <div class="md:hidden">
        <button
            type="button"
            id="btn-mobile-ops-expand"
            onclick="toggleMobileSecondaryOps()"
            aria-expanded="false"
            aria-controls="mobile-secondary-ops"
            class="cp-card w-full p-4 flex items-center justify-between text-left cursor-pointer active:scale-[0.99]"
        >
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#A8432A] flex items-center justify-center text-sm">
                    <i class="fa-solid fa-chart-area"></i>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-[#182026]">Analytics, Staff Roster &amp; App Grid</div>
                    <div class="text-[11px] text-[#5C6470] font-medium">Tap to inspect trends and full staff attendance</div>
                </div>
            </div>
            <i id="mobile-ops-chevron" class="fa-solid fa-chevron-down text-xs text-[#5C6470] transition-transform"></i>
        </button>
    </div>

    <!-- ================= 5 & 6 & 7: FULL DESKTOP ANALYTICS, STAFF ROSTER & APP LAUNCHER ================= -->
    <div id="mobile-secondary-ops" class="hidden md:block space-y-5 sm:space-y-6">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

            <!-- Left 7 Cols: Visit Analytics -->
            <div id="visit-analytics-card" class="cp-card dash-card p-5 sm:p-6 lg:col-span-7 flex flex-col justify-between space-y-5">
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E2D9CC]">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#182026] text-white flex items-center justify-center text-xs">
                                <i class="fa-solid fa-chart-line text-[#F2C9BE]"></i>
                            </div>
                            <div>
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Visit Analytics</h3>
                                <p class="text-[11px] text-[#5C6470] font-medium">OPD patient footfall &amp; consultation completion trends</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 bg-[#FAF7F2] p-1 rounded-xl border border-[#E2D9CC] self-start sm:self-auto">
                            <button type="button" onclick="setChartTimeline('7days')" id="btn-chart-7d" class="px-3 py-1 rounded-lg text-xs font-bold bg-[#182026] text-white cursor-pointer">7 Days</button>
                            <button type="button" onclick="setChartTimeline('14days')" id="btn-chart-14d" class="px-3 py-1 rounded-lg text-xs font-bold text-[#5C6470] hover:text-[#182026] cursor-pointer">14 Days</button>
                            <button type="button" onclick="setChartTimeline('30days')" id="btn-chart-30d" class="px-3 py-1 rounded-lg text-xs font-bold text-[#5C6470] hover:text-[#182026] cursor-pointer">30 Days</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 mt-3">
                        <div class="flex items-center gap-4 text-[11px] font-bold text-[#4B5563]">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-4 h-0.5 bg-[#A8432A] inline-block"></span>
                                <span>Total Visits</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-4 h-0 border-t-2 border-dashed border-[#0F6B58] inline-block"></span>
                                <span>Completed Visits</span>
                            </span>
                        </div>
                    </div>

                    <div class="h-60 sm:h-68 w-full mt-2 relative">
                        <canvas id="canvas-dashboard-timeline"></canvas>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 pt-4 border-t border-[#E2D9CC]">
                    <div>
                        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Total Visits</div>
                        <div id="chart-stat-total" class="text-lg sm:text-xl font-extrabold text-[#182026] cp-num mt-0.5">--</div>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Completion</div>
                        <div id="chart-stat-rate" class="text-lg sm:text-xl font-extrabold text-[#0F6B58] cp-num mt-0.5">--%</div>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Peak Day</div>
                        <div id="chart-stat-peak" class="text-base sm:text-xl font-extrabold text-[#182026] cp-num mt-0.5 truncate">--</div>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Daily Avg</div>
                        <div id="chart-stat-avg" class="text-lg sm:text-xl font-extrabold text-[#A8432A] cp-num mt-0.5">--</div>
                    </div>
                </div>
            </div>

            <!-- Right 5 Cols: Employee Status Roster -->
            <div id="dash-employee-status-card" class="cp-card dash-card p-5 sm:p-6 lg:col-span-5 flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between pb-3.5 border-b border-[#E2D9CC]">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-xs">
                                <i class="fa-solid fa-id-badge"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Staff Roster</h3>
                                    <span id="staff-badge-total" class="cp-pill bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[10px] cp-num">
                                        <?php echo $staffCounts['total']; ?> Staff
                                    </span>
                                </div>
                                <p class="text-[11px] text-[#5C6470] font-medium">Today's attendance &amp; duty roster</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <a href="<?php echo $isAiEnabled ? 'face_attendance.php' : 'selfie_attendance.php'; ?>" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-xs">
                                <i class="fa-solid fa-camera text-[#A8432A]"></i>
                                <span>Mark</span>
                            </a>
                            <a href="staff.php" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition" title="Manage Staff Directory">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Roster Search & Filter Pills -->
                    <div class="space-y-2.5 pt-3">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                            <input
                                type="text"
                                id="employee-search-input"
                                oninput="filterStaffRoster()"
                                placeholder="Search employee name, role, or dept..."
                                class="cp-input !min-h-[38px] !pl-8 !pr-8 !py-1.5 !text-xs"
                            />
                            <button
                                type="button"
                                id="btn-clear-staff-search"
                                onclick="clearStaffSearch()"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-[#5C6470] hover:text-[#182026] p-1 text-xs cursor-pointer"
                            >
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs select-none no-scrollbar">
                            <button type="button" onclick="setStaffFilter('all')" id="filter-staff-all" class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#182026] text-white cursor-pointer">
                                All (<span id="count-staff-all"><?php echo $staffCounts['total']; ?></span>)
                            </button>
                            <button type="button" onclick="setStaffFilter('present')" id="filter-staff-present" class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cursor-pointer">
                                Present (<span id="count-staff-present"><?php echo $staffCounts['present']; ?></span>)
                            </button>
                            <button type="button" onclick="setStaffFilter('off_duty')" id="filter-staff-off_duty" class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] cursor-pointer">
                                Off Duty (<span id="count-staff-off_duty"><?php echo $staffCounts['off_duty']; ?></span>)
                            </button>
                            <button type="button" onclick="setStaffFilter('absent')" id="filter-staff-absent" class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] cursor-pointer">
                                Absent (<span id="count-staff-absent"><?php echo $staffCounts['absent'] + $staffCounts['leave']; ?></span>)
                            </button>
                        </div>
                    </div>

                    <!-- Roster Container -->
                    <div id="employee-roster-container" class="mt-2.5 max-h-[310px] overflow-y-auto space-y-2 pr-1 custom-scrollbar">
                        <?php if (empty($dashboardStaffList)): ?>
                            <div class="py-8 text-center text-xs text-[#5C6470] font-medium">
                                No employees registered in workspace.
                            </div>
                        <?php else: ?>
                            <?php foreach ($dashboardStaffList as $st):
                                $name = trim($st['first_name'] . ' ' . $st['last_name']);
                                $role = $st['role'] ?? 'Staff';
                                $dept = $st['department'] ?? 'Hospital';
                                $att = $st['att_status'] ?? '';
                                $empStatus = $st['status'] ?? 'Active';
                                $initials = cp_initials($name);

                                $badgeClass = 'bg-[#FAF7F2] text-[#5C6470] border-[#E2D9CC]';
                                $statusLabel = 'Off Duty';
                                $filterGroup = 'off_duty';

                                if ($att === 'Present') {
                                    $badgeClass = 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]';
                                    $statusLabel = 'Present';
                                    $filterGroup = 'present';
                                } elseif ($att === 'Late') {
                                    $badgeClass = 'bg-[#FEF3C7] text-[#B45309] border-[#FCD34D]';
                                    $statusLabel = 'Late';
                                    $filterGroup = 'present';
                                } elseif ($att === 'Half Day') {
                                    $badgeClass = 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]';
                                    $statusLabel = 'Half Day';
                                    $filterGroup = 'absent';
                                } elseif ($att === 'On Leave') {
                                    $badgeClass = 'bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]';
                                    $statusLabel = 'On Leave';
                                    $filterGroup = 'absent';
                                } elseif ($att === 'Absent') {
                                    $badgeClass = 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]';
                                    $statusLabel = 'Absent';
                                    $filterGroup = 'absent';
                                } elseif ($empStatus === 'Inactive') {
                                    $badgeClass = 'bg-[#E2D9CC]/60 text-[#4B5563] border-[#CBBFA9]';
                                    $statusLabel = 'Inactive';
                                }

                                $avatarTones = [
                                    'bg-[#FCEEE9] text-[#A8432A]',
                                    'bg-[#E7F5F1] text-[#0F6B58]',
                                    'bg-[#FAF7F2] text-[#182026]',
                                    'bg-[#FEF3C7] text-[#B45309]'
                                ];
                                $avatarTone = $avatarTones[$st['id'] % count($avatarTones)];
                            ?>
                            <div
                                class="staff-roster-row flex items-center justify-between p-2.5 rounded-xl bg-[#FAF7F2]/80 hover:bg-white border border-[#E2D9CC] transition"
                                data-name="<?php echo htmlspecialchars(strtolower($name)); ?>"
                                data-role="<?php echo htmlspecialchars(strtolower($role)); ?>"
                                data-dept="<?php echo htmlspecialchars(strtolower($dept)); ?>"
                                data-filter="<?php echo $filterGroup; ?>"
                            >
                                <div class="flex items-center gap-2.5 min-w-0 flex-1 pr-2">
                                    <div class="w-9 h-9 rounded-lg <?php echo $avatarTone; ?> border border-[#E2D9CC] flex items-center justify-center font-extrabold text-xs shrink-0">
                                        <?php echo htmlspecialchars($initials); ?>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-extrabold text-[#182026] truncate"><?php echo htmlspecialchars($name); ?></div>
                                        <div class="text-[11px] text-[#5C6470] truncate"><?php echo htmlspecialchars($role); ?> &bull; <?php echo htmlspecialchars($dept); ?></div>
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0 <?php echo $badgeClass; ?>">
                                    <?php echo htmlspecialchars($statusLabel); ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div id="staff-search-empty" class="hidden py-6 text-center text-xs text-[#5C6470] font-semibold">
                            No staff match that filter.
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#E2D9CC] flex items-center justify-between text-xs text-[#4B5563]">
                    <span>On Duty Today: <strong id="staff-summary-onduty" class="text-[#0F6B58] cp-num"><?php echo $staffCounts['present']; ?></strong></span>
                    <a href="staff.php" class="font-bold text-[#A8432A] hover:underline">Full Roster &rarr;</a>
                </div>
            </div>
        </div>

        <!-- ================= 6. STAFF ATTENDANCE TERMINAL CTA ================= -->
        <div class="cp-card dash-card p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-[#182026] text-white flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid <?php echo $isAiEnabled ? 'fa-user-check text-[#F2C9BE]' : 'fa-clipboard-user text-[#A7DFD2]'; ?>"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 mb-0.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#A8432A]">
                            <?php echo $isAiEnabled ? 'AI Facial Terminal' : 'Staff Duty Check-In'; ?>
                        </span>
                    </div>
                    <h3 class="text-base sm:text-lg font-extrabold text-[#182026]">
                        <?php echo $isAiEnabled ? 'Mark Biometric Face Attendance' : 'Staff Attendance &amp; Duty Log'; ?>
                    </h3>
                    <p class="text-xs text-[#5C6470]">
                        <span id="staff-terminal-present-count" class="font-bold text-[#0F6B58] cp-num"><?php echo (int)$staffCounts['present']; ?> staff present</span> &bull;
                        <span id="staff-terminal-pending-count" class="cp-num"><?php echo max(0, (int)$staffCounts['total'] - (int)$staffCounts['present']); ?> pending / off-duty</span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="selfie_attendance.php" class="cp-btn cp-btn-pine min-h-[44px] sm:!min-h-[40px] !text-xs">
                    <i class="fa-solid fa-camera"></i>
                    <span>Selfie Punch</span>
                </a>
                <?php if ($isAiEnabled): ?>
                <a href="face_attendance.php" class="cp-btn cp-btn-primary min-h-[44px] sm:!min-h-[40px] !text-xs">
                    <i class="fa-solid fa-user-check"></i>
                    <span>Open AI Kiosk</span>
                </a>
                <?php else: ?>
                <a href="staff.php" class="cp-btn cp-btn-ink min-h-[44px] sm:!min-h-[40px] !text-xs">
                    <i class="fa-solid fa-users"></i>
                    <span>Staff Directory</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- ================= 7. QUICK APP LAUNCHER ================= -->
        <div class="cp-card dash-card p-5 sm:p-6 space-y-4">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Workspace Modules</h3>
            <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-9 gap-2.5">
                <a href="dashboard.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#A8432A] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-[#182026] text-white flex items-center justify-center text-base"><i class="fa-solid fa-gauge-high"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Dashboard</span>
                </a>
                <a href="beds.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#0F6B58] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-[#E7F5F1] text-[#0F6B58] flex items-center justify-center text-base"><i class="fa-solid fa-bed-pulse"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Live Beds</span>
                </a>
                <a href="patients.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#A8432A] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-base"><i class="fa-solid fa-folder-open"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Directory &amp; Files</span>
                </a>
                <?php if ($isAdminUser): ?>
                <a href="settings.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#A8432A] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-base"><i class="fa-solid fa-gear"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Settings</span>
                </a>
                <?php endif; ?>
                <a href="profile.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#0F6B58] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-[#E7F5F1] text-[#0F6B58] flex items-center justify-center text-base"><i class="fa-solid fa-id-badge"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">My Profile</span>
                </a>
                <a href="staff.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-base"><i class="fa-solid fa-users"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Staff</span>
                </a>
                <a href="queue.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-white border border-[#E2D9CC] text-[#0F6B58] flex items-center justify-center text-base"><i class="fa-solid fa-bars-staggered"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Pipeline</span>
                </a>
                <a href="index.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-white border border-[#E2D9CC] text-[#A8432A] flex items-center justify-center text-base"><i class="fa-solid fa-hospital-user"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Desk</span>
                </a>
                <a href="appointments.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-base"><i class="fa-solid fa-calendar-check"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Bookings</span>
                </a>
                <a href="doctors.php" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-base"><i class="fa-solid fa-user-doctor"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]">Doctors</span>
                </a>
                <a href="<?php echo $isAiEnabled ? 'face_attendance.php' : 'selfie_attendance.php'; ?>" class="flex flex-col items-center gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#A8432A] transition text-center">
                    <span class="w-10 h-10 rounded-xl bg-[#FEF3C7] text-[#B45309] flex items-center justify-center text-base"><i class="fa-solid <?php echo $isAiEnabled ? 'fa-user-check' : 'fa-camera'; ?>"></i></span>
                    <span class="text-[11px] font-bold text-[#182026]"><?php echo $isAiEnabled ? 'AI Kiosk' : 'Selfie'; ?></span>
                </a>
            </div>
        </div>

    </div>

</div>

<script>
let timelineChart = null;
let currentTimelineRange = '7days';
let isDashboardBookingActive = <?php echo $online_booking_active ? 'true' : 'false'; ?>;
let isAiEngineOnline = false;

document.addEventListener('DOMContentLoaded', () => {
    if (window.CarePulseMotion) {
        CarePulseMotion.staggerEnter('.dash-card', { y: 12, duration: 0.24, stagger: 0.04 });
    }

    updateClock();
    setInterval(updateClock, 1000);

    initDashboardPreload(true);

    setInterval(() => {
        fetchPipelineQueue(false);
        fetchOverviewKPIs();
        fetchStaffRosterLive();
    }, 15000);
});

function toggleMobileSecondaryOps() {
    const container = document.getElementById('mobile-secondary-ops');
    const btn = document.getElementById('btn-mobile-ops-expand');
    const chev = document.getElementById('mobile-ops-chevron');
    if (!container || !btn) return;

    const isHidden = container.classList.contains('hidden');
    container.classList.toggle('hidden', !isHidden);
    btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    if (chev) chev.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
    if (isHidden && timelineChart && typeof timelineChart.resize === 'function') {
        setTimeout(() => timelineChart.resize(), 40);
    }
}

async function initDashboardPreload(isInitial = false) {
    const skelEl = document.getElementById('dash-queue-loading-skeleton');
    if (isInitial && window.HospitalPreloader) {
        if (skelEl) {
            HospitalPreloader.renderSkeleton('dash-queue-loading-skeleton', 'queue', 4);
        }
        HospitalPreloader.show({
            title: 'Synchronizing Hospital Operations',
            subtitle: 'Fetching live census, OPD pipeline queue, and analytics...',
            onRetry: () => initDashboardPreload(true)
        });
    }

    try {
        const tasks = [
            fetchOverviewKPIs(),
            fetchTimelineChart(currentTimelineRange),
            fetchPipelineQueue(true),
            fetchStaffRosterLive()
        ];
        <?php if ($isAiEnabled): ?>
        tasks.push(fetchAiTelemetry());
        <?php endif; ?>
        const results = await Promise.allSettled(tasks);

        if (skelEl) skelEl.innerHTML = '';

        const allRejected = results.every(r => r.status === 'rejected');
        if (allRejected) {
            throw new Error('Unable to reach hospital analytics endpoints.');
        }

        if (isInitial && window.HospitalPreloader) {
            HospitalPreloader.setSuccess('Hospital census, OPD queue, and analytics synchronized.');
        }
    } catch (err) {
        if (skelEl) skelEl.innerHTML = '';
        if (isInitial && window.HospitalPreloader) {
            HospitalPreloader.showError({
                title: 'Dashboard Sync Interrupted',
                message: 'Could not load live metrics. Existing screen remains usable.',
                detail: err.message || 'Network request failed',
                onRetry: () => initDashboardPreload(true)
            });
        }
    }
}

function updateClock() {
    const now = new Date();
    const tEl = document.getElementById('dash-live-time');
    const dEl = document.getElementById('dash-live-date');
    if (tEl) tEl.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    if (dEl) dEl.textContent = now.toLocaleDateString([], { weekday: 'short', month: 'short', day: 'numeric' });
}

async function fetchOverviewKPIs() {
    const res = await fetch('api/dashboard.php?action=get_overview');
    const data = await res.json();
    if (data.status === 'success' && data.kpis) {
        const k = data.kpis;
        setNum('kpi-patients', k.total_patients);
        setNum('kpi-queue', k.live_queue);
        setNum('kpi-appointments', k.today_appointments ? k.today_appointments.total : 0);
        setNum('kpi-doctors', k.total_doctors);
        setNum('kpi-beds', k.available_beds);
        setNum('kpi-staff', k.staff ? k.staff.on_duty : 0);

        const emAlert = document.getElementById('dash-emergency-alert');
        const emCount = document.getElementById('dash-emergency-count');
        if (emAlert && emCount) {
            if (k.emergency_cases > 0) {
                emAlert.classList.remove('hidden');
                emCount.textContent = `${k.emergency_cases} Critical ${k.emergency_cases === 1 ? 'Case' : 'Cases'} in Queue`;
            } else {
                emAlert.classList.add('hidden');
            }
        }
    }
}

function setNum(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = (val !== undefined && val !== null) ? val : '0';
}

async function fetchTimelineChart(range) {
    const res = await fetch(`api/dashboard.php?action=get_charts&timeline=${range}`);
    const data = await res.json();
    if (data.status === 'success') {
        renderTimelineChart(data.timeline || [], data.summary || {});
    }
}

function setChartTimeline(range) {
    currentTimelineRange = range;
    ['7d', '14d', '30d'].forEach(k => {
        const btn = document.getElementById('btn-chart-' + k);
        if (btn) {
            if (range.startsWith(k.replace('d', ''))) {
                btn.className = 'px-3 py-1 rounded-lg text-xs font-bold bg-[#182026] text-white cursor-pointer';
            } else {
                btn.className = 'px-3 py-1 rounded-lg text-xs font-bold text-[#5C6470] hover:text-[#182026] cursor-pointer';
            }
        }
    });
    fetchTimelineChart(range).catch(e => console.warn('Chart reload error:', e));
}

function renderTimelineChart(timeline, summary) {
    const totalEl = document.getElementById('chart-stat-total');
    const rateEl = document.getElementById('chart-stat-rate');
    const peakEl = document.getElementById('chart-stat-peak');
    const avgEl = document.getElementById('chart-stat-avg');
    if (totalEl) totalEl.textContent = summary.total || 0;
    if (rateEl) rateEl.textContent = (summary.completion_rate || 0) + '%';
    if (peakEl) peakEl.textContent = summary.peak_day || '--';
    if (avgEl) avgEl.textContent = summary.avg_per_day || 0;

    const ctx = document.getElementById('canvas-dashboard-timeline');
    if (!ctx || typeof Chart === 'undefined') return;
    if (timelineChart) timelineChart.destroy();

    const labels = timeline.map(i => i.label || i.key);
    const totals = timeline.map(i => Number(i.total || 0));
    const completed = timeline.map(i => Number(i.completed || 0));
    const peakValue = Math.max(10, ...totals, ...completed);
    const ySuggestedMax = Math.ceil((peakValue * 1.18) / 5) * 5;

    timelineChart = new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Total Visits',
                    data: totals,
                    borderColor: '#A8432A',
                    backgroundColor: 'rgba(168, 67, 42, 0.08)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2.5,
                    pointRadius: 3,
                    pointBackgroundColor: '#A8432A'
                },
                {
                    label: 'Completed',
                    data: completed,
                    borderColor: '#0F6B58',
                    backgroundColor: 'transparent',
                    borderDash: [4, 4],
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 2.5,
                    pointBackgroundColor: '#0F6B58'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11, weight: '600' }, color: '#5C6470' }
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: ySuggestedMax,
                    grid: { color: '#F2ECE1' },
                    ticks: { font: { size: 11, weight: '600' }, color: '#5C6470', precision: 0 }
                }
            }
        }
    });
}

async function fetchPipelineQueue(clearSkel = false) {
    const res = await fetch('api/queue.php?action=get_queue');
    const data = await res.json();
    if (clearSkel) {
        const skelEl = document.getElementById('dash-queue-loading-skeleton');
        if (skelEl) skelEl.innerHTML = '';
    }
    if (data.status === 'success') {
        const list = data.queue || [];

        const s1 = list.filter(p => Number(p.stage) === 1).length;
        const s2 = list.filter(p => Number(p.stage) === 2).length;
        const s3 = list.filter(p => Number(p.stage) === 3).length;
        const s4 = list.filter(p => Number(p.stage) >= 4).length;

        setNum('stage-count-1', s1);
        setNum('stage-count-2', s2);
        setNum('stage-count-3', s3);
        setNum('stage-count-4', s4);

        setNum('hub-stat-total', list.length);
        setNum('hub-stat-waiting', s1 + s2);
        setNum('hub-stat-consulting', s3);
        setNum('hub-stat-completed', s4);

        const tbody = document.getElementById('dash-live-queue-body');
        const mobBox = document.getElementById('dash-live-queue-mobile');
        const slice = list.slice(0, 5);

        if (!slice.length) {
            if (tbody) tbody.innerHTML = `<tr><td colspan="4" class="py-8 text-center text-xs text-[#5C6470] font-medium">No patients currently in today's OPD queue.</td></tr>`;
            if (mobBox) mobBox.innerHTML = `<div class="py-6 text-center text-xs text-[#5C6470] font-medium bg-[#FAF7F2] rounded-xl border border-[#E2D9CC]">No patients currently in today's OPD queue.</div>`;
            return;
        }

        if (tbody) {
            tbody.innerHTML = slice.map(p => {
                const tokenStr = p.token_no ? ('#' + String(p.token_no).padStart(2, '0')) : '--';
                const pName = p.name ? `${p.name} ${p.surname || ''}`.trim() : 'Patient';
                const rawDoc = String(p.doctor || '').trim(); const docName = rawDoc ? ('Dr. ' + rawDoc.replace(/^(Dr\.?\s*)+/i, '')) : 'Unassigned';
                const mrn = p.id || '';
                return `
                    <tr class="hover:bg-[#FAF7F2] transition">
                        <td class="py-3 px-3">
                            <span class="inline-flex px-2.5 py-0.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] cp-mono font-bold text-xs text-[#182026]">${escapeHtml(tokenStr)}</span>
                        </td>
                        <td class="py-3 px-3">
                            <div class="text-xs font-extrabold text-[#182026] cp-privacy-blur">${escapeHtml(pName)}</div>
                            <div class="text-[11px] cp-mono text-[#5C6470]">${escapeHtml(mrn)}</div>
                        </td>
                        <td class="py-3 px-3 text-xs font-semibold text-[#4B5563]">
                            ${escapeHtml(docName)}
                        </td>
                        <td class="py-3 px-3 text-right">
                            <a href="patient_profile.php?id=${encodeURIComponent(mrn)}" class="cp-btn cp-btn-secondary !min-h-[32px] !py-1 !px-3 !text-xs">
                                Open
                            </a>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        if (mobBox) {
            mobBox.innerHTML = slice.map(p => {
                const tokenStr = p.token_no ? ('#' + String(p.token_no).padStart(2, '0')) : '--';
                const pName = p.name ? `${p.name} ${p.surname || ''}`.trim() : 'Patient';
                const rawDoc = String(p.doctor || '').trim(); const docName = rawDoc ? ('Dr. ' + rawDoc.replace(/^(Dr\.?\s*)+/i, '')) : 'Unassigned';
                const mrn = p.id || '';
                return `
                    <a href="patient_profile.php?id=${encodeURIComponent(mrn)}" class="flex items-center justify-between gap-3 p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] active:bg-[#F2ECE1] transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-10 h-10 rounded-lg bg-white border border-[#E2D9CC] flex items-center justify-center cp-mono font-extrabold text-xs text-[#A8432A] shrink-0">${escapeHtml(tokenStr)}</span>
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-[#182026] truncate cp-privacy-blur">${escapeHtml(pName)}</div>
                                <div class="text-[11px] text-[#5C6470] truncate">${escapeHtml(docName)} &bull; <span class="cp-mono">${escapeHtml(mrn)}</span></div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-[#5C6470] shrink-0"></i>
                    </a>
                `;
            }).join('');
        }
    }
}

let searchDebounceTimer = null;
function handleReceptionSearch(val) {
    clearTimeout(searchDebounceTimer);
    const q = (val || '').trim();
    const drop = document.getElementById('reception-search-results');
    if (!drop) return;

    if (q.length < 1) {
        drop.classList.add('hidden');
        drop.innerHTML = '';
        return;
    }

    searchDebounceTimer = setTimeout(async () => {
        drop.classList.remove('hidden');
        drop.innerHTML = `<div class="p-4 space-y-2"><div class="cp-skel h-4 w-1/2"></div><div class="cp-skel h-3 w-3/4"></div></div>`;

        try {
            const res = await fetch(`api/patients.php?action=search&q=${encodeURIComponent(q)}`);
            const data = await res.json();

            if (data.status === 'success' && data.patients && data.patients.length > 0) {
                let html = '<div class="divide-y divide-[#F2ECE1]">';
                data.patients.slice(0, 8).forEach(p => {
                    const mrn = p.id || '';
                    const fullName = `${p.name || ''} ${p.surname || ''}`.trim();
                    const phone = p.phone || 'No Phone';
                    const ageGender = `${p.gender || ''} ${p.age ? p.age + 'y' : ''}`.trim();
                    html += `
                        <a href="patient_profile.php?id=${encodeURIComponent(mrn)}" class="flex items-center justify-between px-4 py-3 hover:bg-[#FAF7F2] transition group">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center font-extrabold text-xs shrink-0">
                                    ${escapeHtml((fullName || 'P').substring(0, 2).toUpperCase())}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-extrabold text-[#182026] truncate cp-privacy-blur">${escapeHtml(fullName)}</div>
                                    <div class="text-[11px] text-[#5C6470] cp-mono truncate">${escapeHtml(mrn)} &bull; ${escapeHtml(phone)} ${ageGender ? '&bull; ' + escapeHtml(ageGender) : ''}</div>
                                </div>
                            </div>
                            <span class="shrink-0 px-3 py-1 rounded-lg bg-[#182026] text-white text-[11px] font-bold">Check-In</span>
                        </a>
                    `;
                });
                html += '</div>';
                drop.innerHTML = html;
            } else {
                drop.innerHTML = `
                    <div class="p-5 text-center">
                        <div class="text-[#5C6470] text-xs font-semibold mb-2">No patient matching "${escapeHtml(q)}"</div>
                        <a href="index.php" class="cp-btn cp-btn-primary !min-h-[36px] !py-1.5 !px-3.5 !text-xs">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span>Register New Patient</span>
                        </a>
                    </div>
                `;
            }
        } catch(e) {
            drop.innerHTML = `<div class="p-3 text-center text-xs text-[#C81E1E] font-semibold">Error connecting to search.</div>`;
        }
    }, 200);
}

function executeReceptionSearch() {
    const input = document.getElementById('reception-search-input');
    if (!input) return;
    const q = input.value.trim();
    if (!q) return;
    if (/^(CP-\d{4}-\d+|PAT-\d+)$/i.test(q)) {
        window.location.href = `patient_profile.php?id=${encodeURIComponent(q.toUpperCase())}`;
        return;
    }
    handleReceptionSearch(q);
}

document.addEventListener('click', function(e) {
    const input = document.getElementById('reception-search-input');
    const drop = document.getElementById('reception-search-results');
    if (drop && input && !input.contains(e.target) && !drop.contains(e.target)) {
        drop.classList.add('hidden');
    }
});

async function toggleDashboardBooking() {
    const btn = document.getElementById('btn-dash-booking-toggle');
    const icon = document.getElementById('dash-booking-toggle-icon');
    const text = document.getElementById('dash-booking-toggle-text');
    const nextState = !isDashboardBookingActive;

    btn.disabled = true;
    try {
        const res = await fetch('api/dashboard.php?action=toggle_booking_status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ enabled: nextState ? 1 : 0 })
        });
        const data = await res.json();
        if (data.status === 'success') {
            isDashboardBookingActive = (data.booking_enabled === 1);
            if (isDashboardBookingActive) {
                btn.className = "cp-btn !min-h-[38px] !py-1.5 !px-3.5 !text-xs border bg-[#E7F5F1] border-[#A7DFD2] text-[#0F6B58] hover:bg-[#D5EFE8]";
                icon.className = "fa-solid fa-toggle-on text-[#0F6B58] text-sm";
                text.textContent = "Online Booking: Active";
            } else {
                btn.className = "cp-btn !min-h-[38px] !py-1.5 !px-3.5 !text-xs border bg-[#FEE2E2] border-[#FCA5A5] text-[#C81E1E] hover:bg-[#FECACA]";
                icon.className = "fa-solid fa-toggle-off text-[#C81E1E] text-sm";
                text.textContent = "Online Booking: Paused";
            }
        }
    } catch(e) {
        console.warn('Booking toggle error:', e);
    } finally {
        btn.disabled = false;
    }
}

async function fetchAiTelemetry() {
    try {
        const res = await fetch('api/ai_train_api.php?action=status');
        const data = await res.json();
        const badge = document.getElementById('ai-telemetry-badge');
        const statusPill = document.getElementById('ai-model-status-pill');
        const btn = document.getElementById('btn-ai-toggle-quick');
        const btnText = document.getElementById('btn-ai-text');
        const btnIcon = document.getElementById('btn-ai-icon');
        const servingName = document.getElementById('ai-model-serving-name');

        if (data.success && data.ollama_online) {
            isAiEngineOnline = true;
            const modelLoaded = data.model_loaded_in_vram;
            const vram = data.model_vram_size ? ` (${data.model_vram_size})` : '';
            if (badge) {
                badge.className = 'cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]';
                badge.textContent = 'Online';
            }
            if (statusPill) {
                statusPill.className = 'px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
                statusPill.textContent = 'ON' + (modelLoaded ? ' Active' : '');
            }
            if (servingName) servingName.textContent = (data.current_serving_model || 'hms-ai:latest') + vram;
            if (btn) btn.className = "cp-btn cp-btn-danger !min-h-[36px] !py-1.5 !px-3.5 !text-xs";
            if (btnText) btnText.textContent = 'Turn OFF';
            if (btnIcon) btnIcon.className = 'fa-solid fa-power-off text-xs';
        } else {
            isAiEngineOnline = false;
            if (badge) {
                badge.className = 'cp-pill bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC] text-[10px]';
                badge.textContent = 'Offline';
            }
            if (statusPill) {
                statusPill.className = 'px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-[#E2D9CC] text-[#4B5563]';
                statusPill.textContent = 'OFF';
            }
            if (servingName) servingName.textContent = data.current_serving_model || 'hms-ai:latest';
            if (btn) btn.className = "cp-btn cp-btn-ink !min-h-[36px] !py-1.5 !px-3.5 !text-xs";
            if (btnText) btnText.textContent = 'Turn ON';
            if (btnIcon) btnIcon.className = 'fa-solid fa-power-off text-[#F2C9BE] text-xs';
        }
    } catch(e) {
        console.warn('AI telemetry error:', e);
    }
}

async function toggleAiEngineModel() {
    const btn = document.getElementById('btn-ai-toggle-quick');
    const btnText = document.getElementById('btn-ai-text');
    const btnIcon = document.getElementById('btn-ai-icon');
    btn.disabled = true;

    if (isAiEngineOnline) {
        if (btnText) btnText.textContent = 'Stopping...';
        if (btnIcon) btnIcon.className = 'fa-solid fa-circle-notch fa-spin text-xs';
        try { await fetch('api/ai_train_api.php?action=stop_ollama', { method: 'POST' }); } catch(e) {}
    } else {
        if (btnText) btnText.textContent = 'Starting...';
        if (btnIcon) btnIcon.className = 'fa-solid fa-circle-notch fa-spin text-xs';
        try { await fetch('api/ai_train_api.php?action=start_both', { method: 'POST' }); } catch(e) {}
    }

    setTimeout(() => {
        fetchAiTelemetry();
        btn.disabled = false;
    }, 1500);
}

function openChatbotModal() {
    const trigger = document.getElementById('ai-chat-pill-trigger') || document.querySelector('[onclick*="toggleChatbot"]');
    if (trigger) trigger.click();
    else if (typeof toggleChatbot === 'function') toggleChatbot();
}

let currentStaffFilter = 'all';

function filterStaffRoster() {
    const input = document.getElementById('employee-search-input');
    const term = input ? input.value.trim().toLowerCase() : '';
    const clearBtn = document.getElementById('btn-clear-staff-search');
    if (clearBtn) clearBtn.classList.toggle('hidden', term === '');

    const rows = document.querySelectorAll('.staff-roster-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const name = row.getAttribute('data-name') || '';
        const role = row.getAttribute('data-role') || '';
        const dept = row.getAttribute('data-dept') || '';
        const filterGroup = row.getAttribute('data-filter') || '';

        const matchesSearch = term === '' || name.includes(term) || role.includes(term) || dept.includes(term);
        const matchesFilter = (currentStaffFilter === 'all') || (filterGroup === currentStaffFilter);

        if (matchesSearch && matchesFilter) {
            row.classList.remove('hidden');
            visibleCount++;
        } else {
            row.classList.add('hidden');
        }
    });

    const emptyMsg = document.getElementById('staff-search-empty');
    if (emptyMsg) emptyMsg.classList.toggle('hidden', visibleCount > 0);
}

function setStaffFilter(filter) {
    currentStaffFilter = filter;
    const filterKeys = ['all', 'present', 'off_duty', 'absent'];
    filterKeys.forEach(k => {
        const btn = document.getElementById('filter-staff-' + k);
        if (!btn) return;
        if (k === filter) {
            btn.className = 'shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#182026] text-white cursor-pointer';
        } else if (k === 'present') {
            btn.className = 'shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cursor-pointer';
        } else if (k === 'absent') {
            btn.className = 'shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] cursor-pointer';
        } else {
            btn.className = 'shrink-0 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] cursor-pointer';
        }
    });
    filterStaffRoster();
}

function clearStaffSearch() {
    const input = document.getElementById('employee-search-input');
    if (input) input.value = '';
    filterStaffRoster();
}

async function fetchStaffRosterLive() {
    const res = await fetch('api/dashboard.php?action=get_staff_roster');
    const data = await res.json();
    if (data.status === 'success' && data.counts) {
        const c = data.counts;
        const bTotal = document.getElementById('staff-badge-total');
        if (bTotal) bTotal.textContent = `${c.total} Staff`;
        setNum('count-staff-all', c.total);
        setNum('count-staff-present', c.present);
        setNum('count-staff-off_duty', c.off_duty);
        setNum('count-staff-absent', (c.absent || 0) + (c.leave || 0));
        setNum('staff-summary-onduty', c.present);
        const tpEl = document.getElementById('staff-terminal-present-count');
        const tdEl = document.getElementById('staff-terminal-pending-count');
        if (tpEl) tpEl.textContent = `${c.present || 0} staff present`;
        if (tdEl) tdEl.textContent = `${Math.max(0, (c.total || 0) - (c.present || 0))} pending / off-duty`;
    }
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

<?php include 'includes/footer.php'; ?>
