<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/includes/hospital_config.php';

$isLoggedIn = !empty($_SESSION['hospital_id']);
$hospitalId = $isLoggedIn ? (int)$_SESSION['hospital_id'] : 1;
$hospital_name = $isLoggedIn ? ($_SESSION['hospital_name'] ?? CP_HOSPITAL_FULL_NAME) : CP_HOSPITAL_FULL_NAME;
$isProfileConfirmed = defined('CP_HOSPITAL_PROFILE_CONFIRMED') && CP_HOSPITAL_PROFILE_CONFIRMED;

// Fetch verified live hospital counts via shared helper, with safe fallback for departments/beds
$liveCounts = cp_get_live_hospital_counts($conn ?? null, $hospitalId);
$liveDepartments = [];

if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
    try {
        if ($liveCounts['departments'] === null) {
            $depRes = @$conn->query("SELECT COUNT(*) AS c FROM departments WHERE hospital_id = $hospitalId OR hospital_id IS NULL");
            if ($depRes && ($depRow = $depRes->fetch_assoc())) {
                $liveCounts['departments'] = (int)$depRow['c'];
            }
        }
        if ($liveCounts['beds_total'] === null) {
            $bedRes = @$conn->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Available' THEN 1 ELSE 0 END) AS avail, SUM(CASE WHEN type='ICU' THEN 1 ELSE 0 END) AS icu FROM beds");
            if ($bedRes && ($bedRow = $bedRes->fetch_assoc())) {
                $liveCounts['beds_total'] = (int)($bedRow['total'] ?? 0);
                $liveCounts['beds_available'] = (int)($bedRow['avail'] ?? 0);
                $liveCounts['beds_icu'] = (int)($bedRow['icu'] ?? 0);
            }
        }
        $deptListRes = @$conn->query("SELECT name, icon FROM departments WHERE hospital_id = $hospitalId OR hospital_id IS NULL ORDER BY name ASC");
        if ($deptListRes) {
            while ($dRow = $deptListRes->fetch_assoc()) {
                if (!empty($dRow['name'])) {
                    $liveDepartments[] = $dRow;
                }
            }
        }
    } catch (Throwable $e) {
        // Safe fallback when database tables are not yet initialized
    }
}

$doctorsMetric = $liveCounts['doctors'] !== null ? number_format((int)$liveCounts['doctors']) : '--';
$departmentsMetric = $liveCounts['departments'] !== null ? number_format((int)$liveCounts['departments']) : '--';
$bedsMetric = $liveCounts['beds_total'] !== null
    ? ((int)$liveCounts['beds_available'] . ' / ' . (int)$liveCounts['beds_total'])
    : '--';
$icuSubtext = $liveCounts['beds_icu'] !== null
    ? ((int)$liveCounts['beds_icu'] . ' ICU beds monitored')
    : 'ICU, HDU & General Wards';

$departmentDescriptions = [
    'General Medicine' => 'Comprehensive outpatient consultations, fever diagnostics, chronic care, and preventive health check-ups.',
    'Cardiology' => 'Cardiac screening, ECG diagnostics, coronary care monitoring, and acute chest evaluation.',
    'Orthopedics' => 'Fracture stabilization, bone trauma management, joint care, and physical rehabilitation.',
    'Pediatrics' => 'Infant, child, and adolescent wellness consultations, growth tracking, and immunization support.',
    'Neurology' => 'Clinical evaluation and continuity care for stroke, migraine, neuropathy, and seizure disorders.',
    'Pulmonology' => 'Respiratory assessment, asthma management, acute chest infections, and oxygen therapy support.',
    'Dermatology' => 'Outpatient skin, hair, and allergy diagnostics with targeted clinical treatment plans.',
    'Emergency Trauma' => '24/7 rapid casualty triage, acute stabilization, and immediate inpatient or ICU handover.'
];

if ($isLoggedIn) {
    include __DIR__ . '/includes/header.php';
} else {
    $publicPageTitle = 'About Hospital | ' . $hospital_name;
    include __DIR__ . '/includes/public_header.php';
}
?>

<div class="space-y-6 sm:space-y-8 pb-8 <?php echo $isLoggedIn ? 'max-w-[1440px] mx-auto' : ''; ?>">

  <!-- ========================================================================= -->
  <!-- 1. ARCHITECTURAL HERO & BUILDING SHOWCASE                                 -->
  <!-- ========================================================================= -->
  <section class="cp-card cp-about-reveal overflow-hidden grid grid-cols-1 lg:grid-cols-12 bg-white">
    <div class="lg:col-span-7 p-5 sm:p-8 lg:p-10 flex flex-col justify-between gap-6">
      <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
          <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px]">
            <i class="fa-solid fa-hospital"></i>
            <span><?php echo htmlspecialchars(CP_HOSPITAL_CITY); ?></span>
          </span>
          <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px] cp-num">
            <i class="fa-solid fa-shield-heart"></i>
            <span><?php echo htmlspecialchars(CP_EMERGENCY_HOURS); ?></span>
          </span>
          <?php if (!$isProfileConfirmed): ?>
          <span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[11px]">
            <i class="fa-solid fa-circle-info"></i>
            <span>Pending hospital confirmation</span>
          </span>
          <?php endif; ?>
        </div>

        <div class="flex items-center gap-3 pt-1">
          <img src="images/Logo.png" alt="<?php echo htmlspecialchars($hospital_name); ?>" class="h-10 sm:h-11 w-auto object-contain" onerror="this.style.display='none';">
        </div>

        <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-[#182026] leading-tight">
          Calm, Timely Care Backed by Real-Time Clinical Coordination
        </h1>

        <p class="text-sm sm:text-base text-[#4B5563] font-medium leading-relaxed max-w-2xl">
          <strong class="font-extrabold text-[#182026]"><?php echo htmlspecialchars($hospital_name); ?></strong> combines outpatient consultations, emergency trauma response, and monitored ICU/ward inpatient care on a single on-premises clinical operating system (<strong class="font-bold text-[#182026]"><?php echo htmlspecialchars(CP_PLATFORM_NAME); ?></strong>).
        </p>
      </div>

      <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3 pt-2">
        <?php if ($isLoggedIn): ?>
          <a href="dashboard.php" class="cp-btn cp-btn-primary !min-h-[46px] !px-6">
            <i class="fa-solid fa-gauge-high"></i>
            <span>Open Command Dashboard</span>
          </a>
          <a href="guide.php" class="cp-btn cp-btn-secondary !min-h-[46px] !px-5">
            <i class="fa-solid fa-book-open text-[#A8432A]"></i>
            <span>System User Guide</span>
          </a>
          <a href="patient_book.php" class="cp-btn cp-btn-secondary !min-h-[46px] !px-5">
            <i class="fa-solid fa-calendar-check text-[#0F6B58]"></i>
            <span>Public Booking View</span>
          </a>
        <?php else: ?>
          <a href="patient_book.php" class="cp-btn cp-btn-primary !min-h-[48px] !px-6 text-sm sm:text-base">
            <i class="fa-solid fa-calendar-check"></i>
            <span>Book OPD Appointment</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
          </a>
          <a href="tel:<?php echo htmlspecialchars(CP_HELPLINE_TEL); ?>" class="cp-btn cp-btn-secondary !min-h-[48px] !px-5 cp-num">
            <i class="fa-solid fa-phone text-[#0F6B58]"></i>
            <span>Helpline: <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></span>
          </a>
          <a href="login.php" class="cp-btn cp-btn-ink !min-h-[48px] !px-5">
            <i class="fa-solid fa-user-doctor text-[#F2C9BE]"></i>
            <span>Staff Sign In</span>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Real Facility Photo & Emergency Plaque -->
    <div class="lg:col-span-5 bg-[#182026] text-white flex flex-col justify-between border-t lg:border-t-0 lg:border-l border-[#E2D9CC]">
      <div class="relative min-h-[210px] sm:min-h-[250px] flex-1 overflow-hidden">
        <img
          src="images/Login.png"
          alt="<?php echo htmlspecialchars($hospital_name); ?> Exterior"
          class="absolute inset-0 w-full h-full object-cover opacity-90"
          onerror="this.onerror=null; this.src='images/Consulting.png';"
        >
        <div class="absolute inset-0 bg-gradient-to-t from-[#182026] via-[#182026]/35 to-transparent"></div>
        <div class="relative z-10 h-full flex flex-col justify-end p-5 sm:p-6">
          <span class="inline-block w-fit text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-md bg-white/15 border border-white/25 text-[#F6F2EB] mb-2">
            <?php echo $isProfileConfirmed ? htmlspecialchars($hospital_name . ' Campus') : 'Hospital Campus (Pending hospital confirmation)'; ?>
          </span>
          <h2 class="text-lg sm:text-xl font-extrabold text-white leading-snug">
            Integrated OPD, Trauma &amp; I.C.U. Facility
          </h2>
        </div>
      </div>

      <div class="p-5 sm:p-6 bg-[#182026] border-t border-white/10 space-y-3">
        <div class="flex items-center justify-between gap-3">
          <div>
            <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#A7DFD2]">24/7 Emergency &amp; Ambulance</div>
            <div class="text-lg sm:text-xl font-extrabold cp-mono cp-num text-white mt-0.5">
              <?php echo htmlspecialchars(CP_EMERGENCY_HOTLINE); ?> / <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?>
            </div>
          </div>
          <a href="tel:<?php echo htmlspecialchars(CP_HELPLINE_TEL); ?>" class="cp-btn cp-btn-pine !min-h-[44px] !px-4 !text-xs shrink-0" aria-label="Call Hospital Helpline">
            <i class="fa-solid fa-phone-volume"></i>
            <span>Call Desk</span>
          </a>
        </div>
        <div class="text-xs text-[#E2D9CC] cp-num flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
          <span><strong class="text-white">OPD:</strong> <?php echo htmlspecialchars(CP_OPD_HOURS); ?></span>
          <?php if (!$isProfileConfirmed): ?>
            <span class="text-[10px] font-bold text-[#FCD34D]">Pending hospital confirmation</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================================= -->
  <!-- 2. LIVE HOSPITAL CENSUS METRICS (SOURCED FROM MARIADB)                    -->
  <!-- ========================================================================= -->
  <section aria-label="Live Hospital Capacity" class="cp-about-reveal grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
    <div class="cp-card p-5 bg-white flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Consultants</span>
        <span class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-user-doctor"></i>
        </span>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num cp-mono"><?php echo htmlspecialchars($doctorsMetric); ?></div>
        <div class="text-xs font-bold text-[#182026] mt-1">Registered Doctors</div>
        <p class="text-[11px] text-[#5C6470] mt-0.5">Live active physician roster</p>
      </div>
    </div>

    <div class="cp-card p-5 bg-white flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Departments</span>
        <span class="w-9 h-9 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-stethoscope"></i>
        </span>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num cp-mono"><?php echo htmlspecialchars($departmentsMetric); ?></div>
        <div class="text-xs font-bold text-[#182026] mt-1">Clinical Specialties</div>
        <p class="text-[11px] text-[#5C6470] mt-0.5">OPD &amp; inpatient units</p>
      </div>
    </div>

    <div class="cp-card p-5 bg-white flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Ward &amp; I.C.U.</span>
        <span class="w-9 h-9 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-bed-pulse"></i>
        </span>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-extrabold text-[#0F6B58] cp-num cp-mono"><?php echo htmlspecialchars($bedsMetric); ?></div>
        <div class="text-xs font-bold text-[#182026] mt-1">Available / Total Beds</div>
        <p class="text-[11px] text-[#5C6470] mt-0.5 cp-num"><?php echo htmlspecialchars($icuSubtext); ?></p>
      </div>
    </div>

    <div class="cp-card p-5 bg-white flex flex-col justify-between">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Emergency</span>
        <span class="w-9 h-9 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-truck-medical"></i>
        </span>
      </div>
      <div>
        <div class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num cp-mono">24/7</div>
        <div class="text-xs font-bold text-[#182026] mt-1">Trauma &amp; Critical Care</div>
        <p class="text-[11px] text-[#5C6470] mt-0.5 cp-num">Hotline <?php echo htmlspecialchars(CP_EMERGENCY_HOTLINE); ?> always open</p>
      </div>
    </div>
  </section>

  <!-- ========================================================================= -->
  <!-- 3. TRANSPARENT 4-STEP PATIENT CARE JOURNEY                                -->
  <!-- ========================================================================= -->
  <section class="cp-card cp-about-reveal p-5 sm:p-8 bg-white space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#E2D9CC]">
      <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Transparent Patient Journey</span>
        <h2 class="text-xl sm:text-2xl font-extrabold text-[#182026] tracking-tight mt-1">
          What to Expect From Arrival to Discharge
        </h2>
        <p class="text-xs sm:text-sm text-[#4B5563] mt-1 max-w-2xl">
          Every visit follows four predictable stages with live token tracking and a permanent digital QR health pass.
        </p>
      </div>
      <?php if (!$isLoggedIn): ?>
      <a href="patient_book.php" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs self-start sm:self-auto shrink-0">
        <span>Start Step 1 Online</span>
        <i class="fa-solid fa-arrow-right text-[11px] text-[#A8432A]"></i>
      </a>
      <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="p-5 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-xl bg-[#A8432A] text-white font-extrabold text-xs flex items-center justify-center cp-num">01</span>
            <span class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Check-In</span>
          </div>
          <h3 class="text-base font-extrabold text-[#182026]">Book or Walk-In Reception</h3>
          <p class="text-xs text-[#4B5563] mt-1.5 leading-relaxed">
            Reserve an outpatient slot online with your mobile number or check in at the front desk to receive your MRN and daily queue token.
          </p>
        </div>
        <div class="text-[11px] font-bold text-[#A8432A] cp-mono">MRN + OPD Token Issued</div>
      </div>

      <div class="p-5 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-xl bg-[#0F6B58] text-white font-extrabold text-xs flex items-center justify-center cp-num">02</span>
            <span class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Triage</span>
          </div>
          <h3 class="text-base font-extrabold text-[#182026]">Vitals &amp; Waiting Lounge</h3>
          <p class="text-xs text-[#4B5563] mt-1.5 leading-relaxed">
            Nursing staff verify baseline vitals and direct urgent emergency cases straight to priority triage without waiting in routine lines.
          </p>
        </div>
        <div class="text-[11px] font-bold text-[#0F6B58] cp-mono">Live Queue Visibility</div>
      </div>

      <div class="p-5 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-xl bg-[#182026] text-white font-extrabold text-xs flex items-center justify-center cp-num">03</span>
            <span class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Consult</span>
          </div>
          <h3 class="text-base font-extrabold text-[#182026]">Doctor Examination</h3>
          <p class="text-xs text-[#4B5563] mt-1.5 leading-relaxed">
            Your specialist reviews prior lab reports and prescriptions inside your unified dossier, records clinical notes, and prescribes treatment.
          </p>
        </div>
        <div class="text-[11px] font-bold text-[#182026] cp-mono">Digital Rx &amp; Lab Vault</div>
      </div>

      <div class="p-5 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between mb-3">
            <span class="w-8 h-8 rounded-xl bg-[#B45309] text-white font-extrabold text-xs flex items-center justify-center cp-num">04</span>
            <span class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Continuity</span>
          </div>
          <h3 class="text-base font-extrabold text-[#182026]">Ward Care or QR Follow-Up</h3>
          <p class="text-xs text-[#4B5563] mt-1.5 leading-relaxed">
            Inpatients transition to monitored HDU, ICU, or general ward beds; outpatients leave with a lifetime QR pass for instant future visits.
          </p>
        </div>
        <div class="text-[11px] font-bold text-[#B45309] cp-mono">Zero-Login QR Health Pass</div>
      </div>
    </div>
  </section>

  <!-- ========================================================================= -->
  <!-- 4. INPATIENT ENVIRONMENT & HOSPITAL PHOTOGRAPHY                           -->
  <!-- ========================================================================= -->
  <section class="cp-about-reveal grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
    <div class="lg:col-span-5 cp-card overflow-hidden bg-white flex flex-col">
      <div class="relative h-56 sm:h-64 bg-[#FAF7F2] overflow-hidden">
        <img
          src="images/Waiting Lounge.png"
          alt="Waiting Lounge and Care Facilities at <?php echo htmlspecialchars($hospital_name); ?>"
          class="w-full h-full object-cover"
          onerror="this.onerror=null; this.src='images/Consulting.png';"
        >
      </div>
      <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-3">
        <div>
          <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Inpatient &amp; Critical Care</span>
          <h3 class="text-lg font-extrabold text-[#182026] mt-1">Monitored Ward &amp; I.C.U. Stations</h3>
          <p class="text-xs sm:text-sm text-[#4B5563] mt-1.5 leading-relaxed">
            Dedicated ICU, HDU, and general recovery beds equipped with structured hourly vital logging (pulse, BP, SpO2, temperature, respiration) directly linked to the patient dossier.
          </p>
        </div>
        <div class="pt-3 border-t border-[#E2D9CC] flex items-center justify-between text-xs">
          <span class="font-bold text-[#5C6470]">Live Occupancy Status</span>
          <span class="font-extrabold text-[#0F6B58] cp-num cp-mono"><?php echo htmlspecialchars($bedsMetric); ?> Available</span>
        </div>
      </div>
    </div>

    <!-- Mission & Clinical Governance Pillars -->
    <div class="lg:col-span-7 cp-card p-5 sm:p-8 bg-white flex flex-col justify-between gap-6">
      <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Clinical Principles</span>
        <h2 class="text-xl sm:text-2xl font-extrabold text-[#182026] tracking-tight mt-1">
          Built for Patient Safety &amp; Zero Paperwork Delays
        </h2>
        <p class="text-xs sm:text-sm text-[#4B5563] mt-1.5 leading-relaxed">
          Every workflow in CarePulse OS keeps clinical data accurate, on-premises, and immediately accessible to authorized doctors and nursing teams.
        </p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
          <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base">
            <i class="fa-solid fa-hand-holding-medical"></i>
          </div>
          <h3 class="text-sm font-extrabold text-[#182026]">Empathetic Triage</h3>
          <p class="text-xs text-[#4B5563] leading-relaxed">
            Transparent queue progression reduces reception crowding and prioritizes urgent cases safely.
          </p>
        </div>

        <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
          <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base">
            <i class="fa-solid fa-folder-open"></i>
          </div>
          <h3 class="text-sm font-extrabold text-[#182026]">Unified Dossiers</h3>
          <p class="text-xs text-[#4B5563] leading-relaxed">
            Prescriptions, lab uploads, and bed observations remain archived under one lifetime patient MRN.
          </p>
        </div>

        <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
          <div class="w-10 h-10 rounded-xl bg-[#182026] text-white flex items-center justify-center text-base">
            <i class="fa-solid fa-shield-halved"></i>
          </div>
          <h3 class="text-sm font-extrabold text-[#182026]">On-Premises Privacy</h3>
          <p class="text-xs text-[#4B5563] leading-relaxed">
            Role-based access controls, audit logs, and local SQL backups protect every clinical record.
          </p>
        </div>
      </div>

      <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <img src="images/Available.png" alt="Bhooma Medicare Front Desk" class="w-14 h-14 rounded-xl object-cover border border-[#E2D9CC] shrink-0" onerror="this.style.display='none';">
          <div>
            <div class="text-xs font-extrabold text-[#182026]">Revisit Ready in One Scan</div>
            <p class="text-[11px] text-[#4B5563] mt-0.5">
              Every registered patient receives a permanent QR pass for instant front-desk check-in and medical file retrieval.
            </p>
          </div>
        </div>
        <?php if ($isLoggedIn): ?>
          <a href="patients.php" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs shrink-0">Patient Directory</a>
        <?php else: ?>
          <a href="patient_book.php" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs shrink-0">Book Consultation</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- ========================================================================= -->
  <!-- 5. CLINICAL DEPARTMENTS (LIVE FROM MARIADB WHEN AVAILABLE)                -->
  <!-- ========================================================================= -->
  <section class="cp-about-reveal space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
      <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Medical Specialties</span>
        <h2 class="text-xl sm:text-2xl font-extrabold text-[#182026] tracking-tight mt-0.5">
          Clinical Departments
        </h2>
      </div>
      <span class="text-xs font-semibold text-[#5C6470] cp-num">
        <?php echo count($liveDepartments); ?> Active Care Units
      </span>
    </div>

    <?php if (empty($liveDepartments)): ?>
    <div class="cp-card p-6 sm:p-8 bg-white text-center space-y-2">
      <div class="w-12 h-12 mx-auto rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-lg">
        <i class="fa-solid fa-stethoscope"></i>
      </div>
      <h3 class="text-base font-extrabold text-[#182026]">No clinical departments configured yet</h3>
      <p class="text-xs sm:text-sm text-[#4B5563] max-w-md mx-auto">
        Active clinical specialties will appear here once hospital departments are added.
      </p>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <?php foreach ($liveDepartments as $dept):
        $dName = $dept['name'];
        $dIconRaw = trim((string)($dept['icon'] ?? 'fa-stethoscope'));
        $dIcon = preg_match('/^fa-(solid|regular|brands)\s+/', $dIconRaw)
            ? $dIconRaw
            : (strpos($dIconRaw, 'fa-') === 0 ? 'fa-solid ' . $dIconRaw : 'fa-solid fa-stethoscope');
        $dDesc = $departmentDescriptions[$dName] ?? 'Specialized outpatient consultations, diagnostic evaluation, and continuity care.';
      ?>
      <div class="cp-card p-5 bg-white flex flex-col justify-between gap-3">
        <div>
          <div class="w-10 h-10 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#A8432A] flex items-center justify-center text-base mb-3">
            <i class="<?php echo htmlspecialchars($dIcon); ?>"></i>
          </div>
          <h3 class="text-sm sm:text-base font-extrabold text-[#182026]"><?php echo htmlspecialchars($dName); ?></h3>
          <p class="text-xs text-[#4B5563] mt-1 leading-relaxed"><?php echo htmlspecialchars($dDesc); ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- ========================================================================= -->
  <!-- 6. CONTACT, HOURS & CAMPUS DETAILS                                        -->
  <!-- ========================================================================= -->
  <section class="cp-about-reveal space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
      <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Desk &amp; Campus Directory</span>
        <h2 class="text-xl sm:text-2xl font-extrabold text-[#182026] tracking-tight mt-0.5">
          Contact, Hours &amp; Campus Details
        </h2>
      </div>
      <?php if (!$isProfileConfirmed): ?>
      <span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[11px] self-start sm:self-auto">
        <i class="fa-solid fa-circle-info"></i>
        <span>Pending hospital confirmation</span>
      </span>
      <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
      <!-- Emergency Helpline -->
      <div class="cp-card p-6 bg-white flex flex-col justify-between gap-4">
        <div>
          <div class="w-11 h-11 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-lg mb-4">
            <i class="fa-solid fa-phone-volume"></i>
          </div>
          <h3 class="text-base sm:text-lg font-extrabold text-[#182026]">Emergency &amp; Helpline</h3>
          <p class="text-xs text-[#4B5563] mt-1 leading-relaxed">
            Direct desk contact for casualty triage, I.C.U. bed inquiry, and outpatient appointment support.
          </p>
          <div class="mt-4 p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-1">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">24/7 Hospital Helpline</span>
              <?php if (!$isProfileConfirmed): ?>
                <span class="text-[10px] font-bold text-[#B45309]">Pending hospital confirmation</span>
              <?php endif; ?>
            </div>
            <div class="text-base font-extrabold cp-mono cp-num text-[#182026]">
              <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?>
            </div>
            <div class="text-xs font-bold text-[#C81E1E] cp-num">
              Emergency Ambulance: <?php echo htmlspecialchars(CP_EMERGENCY_HOTLINE); ?>
            </div>
          </div>
        </div>
        <a href="tel:<?php echo htmlspecialchars(CP_HELPLINE_TEL); ?>" class="cp-btn cp-btn-primary w-full !min-h-[44px] !text-xs cp-num">
          <i class="fa-solid fa-phone"></i>
          <span>Call <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></span>
        </a>
      </div>

      <!-- OPD Hours -->
      <div class="cp-card p-6 bg-white flex flex-col justify-between gap-4">
        <div>
          <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg mb-4">
            <i class="fa-regular fa-clock"></i>
          </div>
          <h3 class="text-base sm:text-lg font-extrabold text-[#182026]">Consultation Hours</h3>
          <p class="text-xs text-[#4B5563] mt-1 leading-relaxed">
            Scheduled outpatient specialist hours and continuous round-the-clock critical care coverage.
          </p>
          <div class="mt-4 p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2 text-xs text-[#182026]">
            <div>
              <div class="flex items-center justify-between gap-2 flex-wrap">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Outpatient (OPD)</span>
                <?php if (!$isProfileConfirmed): ?>
                  <span class="text-[10px] font-bold text-[#B45309]">Pending hospital confirmation</span>
                <?php endif; ?>
              </div>
              <strong class="cp-num"><?php echo htmlspecialchars(CP_OPD_HOURS); ?></strong>
            </div>
            <div class="pt-1.5 border-t border-[#E2D9CC]">
              <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58] block">Emergency &amp; I.C.U.</span>
              <strong class="cp-num"><?php echo htmlspecialchars(CP_EMERGENCY_HOURS); ?></strong>
            </div>
          </div>
        </div>
        <a href="<?php echo $isLoggedIn ? 'book.php' : 'patient_book.php'; ?>" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
          <i class="fa-solid fa-calendar-plus text-[#A8432A]"></i>
          <span>Schedule Outpatient Visit</span>
        </a>
      </div>

      <!-- Campus & Desk -->
      <div class="cp-card p-6 bg-white flex flex-col justify-between gap-4">
        <div>
          <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg mb-4">
            <i class="fa-solid fa-location-dot"></i>
          </div>
          <h3 class="text-base sm:text-lg font-extrabold text-[#182026]">Hospital Campus</h3>
          <p class="text-xs text-[#4B5563] mt-1 leading-relaxed">
            Accessible ground-floor reception desk with stretcher and wheelchair entry for inpatient and outpatient visits.
          </p>
          <div class="mt-4 p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-1.5 text-xs">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <span class="font-extrabold text-[#182026]"><?php echo htmlspecialchars($hospital_name); ?></span>
              <?php if (!$isProfileConfirmed): ?>
                <span class="text-[10px] font-bold text-[#B45309]">Pending hospital confirmation</span>
              <?php endif; ?>
            </div>
            <div class="text-[#4B5563] font-medium">
              <?php
                $campusLocation = (defined('CP_HOSPITAL_ADDRESS') && CP_HOSPITAL_ADDRESS !== '')
                    ? CP_HOSPITAL_ADDRESS . ', ' . CP_HOSPITAL_CITY
                    : CP_HOSPITAL_CITY;
                echo htmlspecialchars($campusLocation);
              ?>
            </div>
            <div class="cp-mono text-[11px] text-[#0F6B58] font-bold break-all"><?php echo htmlspecialchars(CP_HOSPITAL_EMAIL); ?></div>
          </div>
        </div>
        <?php if ($isLoggedIn): ?>
        <a href="guide.php" class="cp-btn cp-btn-ink w-full !min-h-[44px] !text-xs">
          <i class="fa-solid fa-book-open text-[#F2C9BE]"></i>
          <span>Read CarePulse OS Manual</span>
        </a>
        <?php else: ?>
        <a href="login.php" class="cp-btn cp-btn-ink w-full !min-h-[44px] !text-xs">
          <i class="fa-solid fa-right-to-bracket text-[#F2C9BE]"></i>
          <span>Staff Workspace Login</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
  </section>

</div>

<script>
  window.addEventListener('DOMContentLoaded', () => {
    if (window.CarePulseMotion) {
      CarePulseMotion.staggerEnter('.cp-about-reveal', { y: 12, duration: 0.24, stagger: 0.04 });
    }
  });
</script>

<?php
if ($isLoggedIn) {
    include __DIR__ . '/includes/footer.php';
} else {
    include __DIR__ . '/includes/public_footer.php';
}
?>
