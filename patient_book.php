<?php
require_once 'auth.php';
require_once 'db.php';
require_once __DIR__ . '/includes/hospital_config.php';

$isAdmin = isset($_SESSION['hospital_id']) && !empty($_SESSION['hospital_id']);
$hospital_id = $_SESSION['hospital_id'] ?? 1;
$hospital_full_name = CP_HOSPITAL_FULL_NAME;

$onlineBookingEnabled = true;
$allowPublicCaptcha = true;
$bookingClosedMsg = 'Online booking is temporarily paused. Please contact Reception for walk-in tokens.';
if (isset($conn) && $conn instanceof mysqli) {
    $ssR = @$conn->query("SELECT online_booking_enabled, allow_public_captcha, booking_closed_message FROM system_state WHERE id = 1 LIMIT 1");
    if ($ssR && ($ssRow = $ssR->fetch_assoc())) {
        $onlineBookingEnabled = ((int)($ssRow['online_booking_enabled'] ?? 1)) === 1;
        $allowPublicCaptcha = ((int)($ssRow['allow_public_captcha'] ?? 1)) === 1;
        if (!empty(trim((string)($ssRow['booking_closed_message'] ?? '')))) {
            $bookingClosedMsg = trim((string)$ssRow['booking_closed_message']);
        }
    }
    if (function_exists('cp_get_setting')) {
        $allowPublicCaptcha = $allowPublicCaptcha && (cp_get_setting($conn, (int)$hospital_id, 'allow_public_captcha', '1') === '1');
        $customClosed = cp_get_setting($conn, (int)$hospital_id, 'booking_closed_message', '');
        if ($customClosed !== '') $bookingClosedMsg = $customClosed;
    }
}

// Base64 encode logo for 100% reliable html2canvas capture without CORS taint
$logoDataUri = defined('CP_HOSPITAL_LOGO') ? CP_HOSPITAL_LOGO : 'images/Logo.png';
if (strpos($logoDataUri, 'api/') === false) {
    $logoPath = __DIR__ . '/' . ltrim($logoDataUri, '/');
    if (file_exists($logoPath)) {
        $mimeL = @mime_content_type($logoPath) ?: 'image/png';
        $logoDataUri = 'data:' . $mimeL . ';base64,' . base64_encode(file_get_contents($logoPath));
    }
}

$publicPageTitle = 'Online Appointment Booking | ' . $hospital_full_name;
$publicLogoUri = $logoDataUri;
$publicHeadExtra = <<<HTML
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <script>
    if (typeof html2canvas === 'undefined') {
      document.write('<script src="js/html2canvas.min.js"><\/script>');
    }
  </script>
  <style>
    #printable-slip, #printable-slip * {
      box-sizing: border-box !important;
      overflow: visible !important;
    }
    #printable-slip {
      font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important;
    }
    #printable-slip .field-title {
      font-size: 10px !important;
      text-transform: uppercase !important;
      letter-spacing: 0.05em !important;
      color: #5C6470 !important;
      font-weight: 700 !important;
      line-height: 1.4 !important;
      margin-bottom: 3px !important;
      display: block !important;
      white-space: normal !important;
    }
    #printable-slip .field-val {
      font-size: 13px !important;
      font-weight: 700 !important;
      color: #182026 !important;
      line-height: 1.6 !important;
      display: block !important;
      word-break: break-word !important;
      white-space: normal !important;
      min-height: 22px !important;
      padding-bottom: 4px !important;
    }
    @media print {
      body * { visibility: hidden; }
      #confirmation-modal, #confirmation-modal * { visibility: visible; }
      #confirmation-modal { position: absolute; left: 0; top: 0; width: 100%; height: auto; background: none; }
      .no-print { display: none !important; }
    }
  </style>
HTML;

include __DIR__ . '/includes/public_header.php';
?>

  <div class="space-y-2.5 sm:space-y-7 pb-6">

    <!-- Architectural Booking Hero -->
    <section class="cp-card cp-book-reveal p-3.5 sm:p-6 md:p-7 flex flex-col md:flex-row md:items-center justify-between gap-2 sm:gap-5">
      <div class="max-w-2xl">
        <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] mb-1.5 sm:mb-2.5">
          <i class="fa-solid fa-calendar-check"></i>
          <span>4-Step Outpatient Appointment</span>
        </span>
        <h1 class="text-xl sm:text-3xl font-extrabold text-[#182026] tracking-tight leading-tight">
          Book Your Doctor Consultation
        </h1>
        <p class="hidden sm:block text-xs sm:text-sm text-[#4B5563] font-medium mt-1.5 leading-relaxed">
          Verify your mobile number first. Returning patients are recognized automatically with no form re-entry required.
        </p>
      </div>
      <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
        <div class="px-3 py-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs">
          <div class="text-[10px] font-bold uppercase tracking-wider text-[#5C6470]">OPD Token Rule</div>
          <div class="font-bold text-[#182026] mt-0.5">Arrive 15 min early</div>
        </div>
        <a href="tel:<?php echo htmlspecialchars(CP_HELPLINE_TEL); ?>" class="min-h-[44px] px-3 py-2 rounded-xl bg-[#E7F5F1] hover:bg-[#D5EFE8] border border-[#A7DFD2] text-xs flex flex-col justify-center transition">
          <div class="text-[10px] font-bold uppercase tracking-wider text-[#0F6B58]">Helpdesk Call</div>
          <div class="font-bold text-[#0F6B58] cp-num mt-0.5"><?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></div>
        </a>
      </div>
    </section>

    <?php if (!$onlineBookingEnabled && !$isAdmin): ?>
    <div class="cp-card p-6 sm:p-8 text-center space-y-4 border-[#F2C9BE] bg-[#FCEEE9]">
      <div class="w-14 h-14 rounded-2xl bg-white text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center text-2xl mx-auto">
        <i class="fa-solid fa-calendar-xmark"></i>
      </div>
      <h2 class="text-lg sm:text-xl font-extrabold text-[#182026]">Online Slot Booking Temporarily Paused</h2>
      <p class="text-xs sm:text-sm text-[#4B5563] max-w-lg mx-auto font-medium"><?php echo htmlspecialchars($bookingClosedMsg); ?></p>
      <div class="pt-2 flex flex-wrap gap-3 justify-center">
        <a href="tel:<?php echo htmlspecialchars(CP_HELPLINE_TEL); ?>" class="cp-btn cp-btn-primary">
          <i class="fa-solid fa-phone"></i><span>Call <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></span>
        </a>
        <a href="about.php" class="cp-btn cp-btn-secondary">Hospital Information</a>
      </div>
    </div>
    <?php include __DIR__ . '/includes/public_footer.php'; exit; endif; ?>

    <!-- Focusable NHS-Style Error Summary Box (Replaces browser alert() popups) -->
    <div id="booking-error-summary" role="alert" tabindex="-1" class="hidden scroll-mt-24 sm:scroll-mt-28 cp-card p-4 bg-[#FEE2E2] !border-[#FCA5A5] flex items-start justify-between gap-3">
      <div class="flex items-start gap-3">
        <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 text-base shrink-0"></i>
        <div>
          <h2 class="text-xs sm:text-sm font-extrabold text-[#991B1B]">Please check the highlighted step</h2>
          <p id="booking-error-text" class="text-xs sm:text-sm text-[#7F1D1D] font-medium mt-0.5"></p>
        </div>
      </div>
      <button type="button" onclick="hideBookingError()" class="w-11 h-11 md:w-8 md:h-8 rounded-lg text-[#991B1B] hover:bg-white/60 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Dismiss error message">
        <i class="fa-solid fa-xmark text-xs"></i>
      </button>
    </div>

    <!-- Editorial 4-Step Progress Bar -->
    <nav aria-label="Booking Progress" class="cp-book-reveal grid grid-cols-2 md:grid-cols-4 gap-2 sm:gap-3">
      <button type="button" onclick="goToStep(1)" id="step-tab-1" class="step-tab p-3 sm:p-3.5 rounded-2xl bg-[#A8432A] text-white transition flex items-center gap-3 text-left cursor-pointer border border-[#A8432A]">
        <div id="step-tab-num-1" class="w-8 h-8 rounded-xl bg-white/20 text-white font-extrabold text-xs flex items-center justify-center shrink-0 cp-num">1</div>
        <div class="min-w-0">
          <span class="text-[10px] uppercase font-bold opacity-85 block tracking-wider">Step 1</span>
          <span class="text-xs sm:text-sm font-extrabold block truncate">Mobile &amp; Patient</span>
        </div>
      </button>

      <button type="button" onclick="goToStep(2)" id="step-tab-2" class="step-tab p-3 sm:p-3.5 rounded-2xl bg-white text-[#5C6470] border border-[#E2D9CC] transition flex items-center gap-3 text-left cursor-not-allowed">
        <div id="step-tab-num-2" class="w-8 h-8 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] font-extrabold text-xs flex items-center justify-center shrink-0 cp-num">2</div>
        <div class="min-w-0">
          <span class="text-[10px] uppercase font-bold text-[#5C6470] block tracking-wider">Step 2</span>
          <span class="text-xs sm:text-sm font-bold text-[#182026] block truncate">Select Doctor</span>
        </div>
      </button>

      <button type="button" onclick="goToStep(3)" id="step-tab-3" class="step-tab p-3 sm:p-3.5 rounded-2xl bg-white text-[#5C6470] border border-[#E2D9CC] transition flex items-center gap-3 text-left cursor-not-allowed">
        <div id="step-tab-num-3" class="w-8 h-8 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] font-extrabold text-xs flex items-center justify-center shrink-0 cp-num">3</div>
        <div class="min-w-0">
          <span class="text-[10px] uppercase font-bold text-[#5C6470] block tracking-wider">Step 3</span>
          <span class="text-xs sm:text-sm font-bold text-[#182026] block truncate">Date &amp; Slot</span>
        </div>
      </button>

      <button type="button" onclick="goToStep(4)" id="step-tab-4" class="step-tab p-3 sm:p-3.5 rounded-2xl bg-white text-[#5C6470] border border-[#E2D9CC] transition flex items-center gap-3 text-left cursor-not-allowed">
        <div id="step-tab-num-4" class="w-8 h-8 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] font-extrabold text-xs flex items-center justify-center shrink-0 cp-num">4</div>
        <div class="min-w-0">
          <span class="text-[10px] uppercase font-bold text-[#5C6470] block tracking-wider">Step 4</span>
          <span class="text-xs sm:text-sm font-bold text-[#182026] block truncate">Confirm Pass</span>
        </div>
      </button>
    </nav>

    <!-- ===================================================================== -->
    <!-- STEP 1: MOBILE & PATIENT VERIFICATION                                 -->
    <!-- ===================================================================== -->
    <section id="step-section-1" class="cp-card cp-book-reveal p-3.5 sm:p-8 relative">
      <div class="flex items-center gap-3 mb-3.5 sm:mb-6 pb-3 sm:pb-4 border-b border-[#E2D9CC]">
        <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg shrink-0">
          <i class="fa-solid fa-mobile-screen"></i>
        </div>
        <div>
          <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Step 1 of 4</span>
          <h2 class="text-lg sm:text-xl font-extrabold text-[#182026]">Mobile &amp; Patient Verification</h2>
        </div>
      </div>

      <div class="max-w-xl mx-auto mb-3.5 sm:mb-6">
        <label for="patient-phone-input" class="block text-xs font-bold text-[#182026] mb-2">
          Patient Mobile Number <span class="text-[#C81E1E]">*</span>
        </label>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
          <div class="relative flex-1">
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 flex items-center gap-1.5 pointer-events-none">
              <span class="text-xs font-extrabold text-[#182026] cp-num">+91</span>
              <div class="w-px h-4 bg-[#CBBFA9]"></div>
              <i class="fa-solid fa-phone text-xs text-[#5C6470]"></i>
            </div>
            <input
              type="tel"
              id="patient-phone-input"
              maxlength="15"
              placeholder="10-digit mobile number"
              oninput="handlePhoneInput(this.value)"
              onkeydown="if(event.key==='Enter'){ event.preventDefault(); checkPatientPhone(); }"
              class="cp-input !pl-20 !pr-9 cp-num font-bold"
              autocomplete="tel"
            >
            <div id="phone-search-spinner" class="hidden absolute right-3.5 top-1/2 -translate-y-1/2">
              <i class="fa-solid fa-circle-notch fa-spin text-[#A8432A]"></i>
            </div>
          </div>

          <button
            type="button"
            onclick="checkPatientPhone()"
            id="btn-check-phone"
            class="cp-btn cp-btn-primary min-h-[48px] !px-6 shrink-0"
          >
            <i class="fa-solid fa-magnifying-glass text-xs"></i>
            <span>Verify Number</span>
          </button>
        </div>
        <p class="text-[11px] text-[#5C6470] mt-2 font-medium">
          <i class="fa-solid fa-circle-info mr-1 text-[#A8432A]"></i>
          Existing hospital patients are retrieved automatically after 10 digits.
        </p>
      </div>

      <!-- CASE A: PATIENT ALREADY IN SYSTEM -->
      <div id="existing-patient-card" class="hidden bg-[#E7F5F1] border border-[#A7DFD2] rounded-2xl p-5 sm:p-6 mb-4">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4 pb-4 border-b border-[#A7DFD2]">
          <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center text-xl shrink-0">
              <i class="fa-solid fa-user-check"></i>
            </div>
            <div>
              <span class="inline-flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-[#0F6B58] bg-white px-2.5 py-0.5 rounded-full mb-1 border border-[#A7DFD2]">
                <i class="fa-solid fa-circle-check"></i> Recognized Patient
              </span>
              <h3 id="ex-patient-name" class="text-lg sm:text-xl font-extrabold text-[#182026]">Patient Name</h3>
              <p class="text-xs text-[#0B5647] font-medium">
                Welcome back. Your medical file is linked; no form filling needed.
              </p>
            </div>
          </div>
          <button type="button" onclick="resetPhoneLookup()" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[36px] !py-1.5 !px-3.5 !text-xs text-[#C81E1E]">
            <i class="fa-solid fa-rotate-left"></i>
            <span>Different Number</span>
          </button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-white p-3.5 rounded-xl border border-[#A7DFD2] mb-5 text-xs">
          <div>
            <span class="text-[10px] font-bold uppercase text-[#5C6470] block tracking-wider">Patient MRN</span>
            <strong id="ex-patient-mrn" class="cp-mono text-[#182026]">--</strong>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase text-[#5C6470] block tracking-wider">Gender &amp; Age</span>
            <strong id="ex-patient-gender-age" class="text-[#182026] cp-num">--</strong>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase text-[#5C6470] block tracking-wider">Blood Group</span>
            <strong id="ex-patient-blood" class="text-[#C81E1E]">--</strong>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase text-[#5C6470] block tracking-wider">Last Visit</span>
            <strong id="ex-patient-last-visit" class="text-[#182026] cp-num">--</strong>
          </div>
        </div>

        <div class="flex items-center justify-end">
          <button
            type="button"
            onclick="proceedFromStep1()"
            class="cp-btn cp-btn-pine w-full sm:w-auto !min-h-[44px] !px-7"
          >
            <span>Continue to Select Doctor</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
          </button>
        </div>
      </div>

      <!-- CASE B: NEW PATIENT REGISTRATION -->
      <div id="new-patient-form-section" class="hidden bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl p-5 sm:p-6 mb-2">
        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-[#E2D9CC]">
          <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
            <i class="fa-solid fa-user-plus"></i>
          </div>
          <div>
            <h3 class="text-base font-extrabold text-[#182026]">First-Time Patient Registration</h3>
            <p class="text-xs text-[#5C6470] font-medium">
              Enter basic details once to create your permanent Bhooma Medicare patient card.
            </p>
          </div>
        </div>

        <form id="new-patient-form" onsubmit="handleNewPatientSubmit(event)" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div>
              <label for="reg-name" class="block text-xs font-bold text-[#182026] mb-1">First Name <span class="text-[#C81E1E]">*</span></label>
              <input type="text" id="reg-name" required placeholder="e.g. Ramesh" class="cp-input !min-h-[42px] !text-sm">
            </div>
            <div>
              <label for="reg-father" class="block text-xs font-bold text-[#182026] mb-1">Father / Spouse Name</label>
              <input type="text" id="reg-father" placeholder="e.g. Suresh" class="cp-input !min-h-[42px] !text-sm">
            </div>
            <div>
              <label for="reg-surname" class="block text-xs font-bold text-[#182026] mb-1">Last Name / Surname <span class="text-[#C81E1E]">*</span></label>
              <input type="text" id="reg-surname" required placeholder="e.g. Patel" class="cp-input !min-h-[42px] !text-sm">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div>
              <label for="reg-age" class="block text-xs font-bold text-[#182026] mb-1">Age (Years) <span class="text-[#C81E1E]">*</span></label>
              <input type="number" id="reg-age" required min="1" max="120" placeholder="e.g. 35" class="cp-input !min-h-[42px] !text-sm cp-num">
            </div>
            <div>
              <label for="reg-gender" class="block text-xs font-bold text-[#182026] mb-1">Gender <span class="text-[#C81E1E]">*</span></label>
              <select id="reg-gender" required class="cp-input !min-h-[42px] !text-sm">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div>
              <label for="reg-blood" class="block text-xs font-bold text-[#182026] mb-1">Blood Group</label>
              <select id="reg-blood" class="cp-input !min-h-[42px] !text-sm">
                <option value="A+">A+</option>
                <option value="A-">A-</option>
                <option value="B+">B+</option>
                <option value="B-">B-</option>
                <option value="O+" selected>O+</option>
                <option value="O-">O-</option>
                <option value="AB+">AB+</option>
                <option value="AB-">AB-</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
              <label for="reg-address" class="block text-xs font-bold text-[#182026] mb-1">City / Village</label>
              <input type="text" id="reg-address" placeholder="e.g. Palanpur, Gujarat" class="cp-input !min-h-[42px] !text-sm">
            </div>
            <div>
              <label for="reg-em-phone" class="block text-xs font-bold text-[#182026] mb-1">Emergency Phone (Optional)</label>
              <input type="tel" id="reg-em-phone" placeholder="e.g. 9825099999" class="cp-input !min-h-[42px] !text-sm cp-num">
            </div>
          </div>

          <div class="flex items-center justify-end pt-2">
            <button type="submit" class="cp-btn cp-btn-primary w-full sm:w-auto !min-h-[44px] !px-7">
              <span>Save &amp; Select Doctor</span>
              <i class="fa-solid fa-arrow-right text-xs"></i>
            </button>
          </div>
        </form>
      </div>
    </section>

    <!-- ===================================================================== -->
    <!-- STEP 2: SELECT DOCTOR                                                 -->
    <!-- ===================================================================== -->
    <section id="step-section-2" class="hidden cp-card p-5 sm:p-8 relative">
      <div class="mb-5 bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-3.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center font-bold text-xs">
            <i class="fa-solid fa-user"></i>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase text-[#5C6470] block tracking-wider">Consultation For</span>
            <strong id="step2-patient-name" class="text-xs sm:text-sm font-extrabold text-[#182026]">Patient Name</strong>
            <span id="step2-patient-info" class="text-xs text-[#5C6470] ml-1 cp-mono"></span>
          </div>
        </div>
        <button type="button" onclick="goToStep(1)" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[34px] !py-1 !px-3 !text-xs">
          <i class="fa-solid fa-pen text-[10px]"></i>
          <span>Change Patient</span>
        </button>
      </div>

      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5 pb-4 border-b border-[#E2D9CC]">
        <div class="flex items-center gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-user-doctor"></i>
          </div>
          <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Step 2 of 4</span>
            <h2 class="text-lg sm:text-xl font-extrabold text-[#182026]">Select Doctor</h2>
          </div>
        </div>

        <div class="w-full sm:w-64 relative">
          <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
          <input
            type="text"
            id="doc-search-query"
            oninput="filterDoctorCards()"
            placeholder="Search doctor or specialty..."
            class="cp-input min-h-[44px] sm:!min-h-[40px] !pl-9 !py-2 !text-xs"
          >
        </div>
      </div>

      <!-- Department Filter Pills -->
      <div class="mb-5 flex gap-2 overflow-x-auto pb-2 custom-scrollbar" id="dept-filter-pills">
        <button type="button" onclick="selectDepartmentFilter('all')" class="dept-pill min-h-[44px] md:min-h-[34px] px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-[#182026] text-white shrink-0 transition cursor-pointer" data-dept="all">
          All Specialists
        </button>
      </div>

      <!-- Doctors Grid (Populated with Inline Skeleton while loading) -->
      <div id="doctors-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6"></div>

      <!-- Sticky Mobile Bottom Step Bar -->
      <div class="sticky bottom-2 z-30 md:static bg-white md:bg-transparent border border-[#E2D9CC] md:border-0 md:border-t md:border-[#E2D9CC] rounded-2xl md:rounded-none p-3 md:p-0 md:pt-5 flex items-center justify-between gap-2 shadow-lg md:shadow-none">
        <button type="button" onclick="goToStep(1)" class="cp-btn cp-btn-secondary min-h-[44px] !text-xs sm:!text-sm">
          <i class="fa-solid fa-arrow-left text-xs"></i>
          <span>Back</span>
        </button>

        <button type="button" id="btn-next-to-step3" onclick="proceedFromStep2()" disabled class="cp-btn cp-btn-secondary min-h-[48px] !opacity-50 !text-xs sm:!text-sm cursor-not-allowed">
          <span>Next: Date &amp; Time</span>
          <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>
      </div>
    </section>

    <!-- ===================================================================== -->
    <!-- STEP 3: DATE & TIME SLOT                                              -->
    <!-- ===================================================================== -->
    <section id="step-section-3" class="hidden cp-card p-5 sm:p-8 relative">
      <div class="mb-5 bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-3.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 sm:gap-4 text-xs">
          <div>
            <span class="text-[#5C6470] uppercase font-bold text-[10px]">Patient:</span>
            <strong id="step3-patient-name" class="font-extrabold text-[#182026] ml-1">--</strong>
          </div>
          <div class="h-3 w-px bg-[#CBBFA9] hidden sm:block"></div>
          <div>
            <span class="text-[#5C6470] uppercase font-bold text-[10px]">Doctor:</span>
            <strong id="step3-doctor-name" class="font-extrabold text-[#A8432A] ml-1">--</strong>
          </div>
        </div>
        <button type="button" onclick="goToStep(2)" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[34px] !py-1 !px-3 !text-xs">
          <i class="fa-solid fa-user-doctor text-[10px]"></i>
          <span>Change Doctor</span>
        </button>
      </div>

      <div class="flex items-center gap-3.5 mb-6 pb-4 border-b border-[#E2D9CC]">
        <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg shrink-0">
          <i class="fa-regular fa-clock"></i>
        </div>
        <div>
          <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Step 3 of 4</span>
          <h2 class="text-lg sm:text-xl font-extrabold text-[#182026]">Date &amp; Consultation Slot</h2>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <!-- Left: Date & Visit Details -->
        <div class="lg:col-span-5 space-y-4">
          <div>
            <label for="appt-date-input" class="block text-xs font-bold text-[#182026] mb-1.5">
              Consultation Date <span class="text-[#C81E1E]">*</span>
            </label>
            <input
              type="date"
              id="appt-date-input"
              min="<?php echo date('Y-m-d'); ?>"
              value="<?php echo date('Y-m-d'); ?>"
              onchange="handleDateChange(this.value)"
              class="cp-input !min-h-[42px] !text-sm cp-num font-bold"
            >
            <div class="flex flex-wrap gap-2 mt-2">
              <button type="button" onclick="setQuickDate(0)" class="min-h-[44px] md:min-h-[32px] text-[11px] font-bold px-3.5 py-1.5 rounded-lg bg-[#FAF7F2] hover:bg-[#FCEEE9] hover:text-[#A8432A] border border-[#E2D9CC] text-[#182026] transition cursor-pointer">Today</button>
              <button type="button" onclick="setQuickDate(1)" class="min-h-[44px] md:min-h-[32px] text-[11px] font-bold px-3.5 py-1.5 rounded-lg bg-[#FAF7F2] hover:bg-[#FCEEE9] hover:text-[#A8432A] border border-[#E2D9CC] text-[#182026] transition cursor-pointer">Tomorrow</button>
              <button type="button" onclick="setQuickDate(2)" class="min-h-[44px] md:min-h-[32px] text-[11px] font-bold px-3.5 py-1.5 rounded-lg bg-[#FAF7F2] hover:bg-[#FCEEE9] hover:text-[#A8432A] border border-[#E2D9CC] text-[#182026] transition cursor-pointer">In 2 Days</button>
            </div>
          </div>

          <div>
            <label for="appt-type-select" class="block text-xs font-bold text-[#182026] mb-1.5">
              Consultation Type
            </label>
            <select id="appt-type-select" class="cp-input !min-h-[42px] !text-sm">
              <option value="General Consultation" selected>General Consultation</option>
              <option value="Follow-up Consultation">Follow-up Consultation</option>
              <option value="Routine Health Checkup">Routine Health Checkup</option>
              <option value="Urgent OPD">Urgent OPD</option>
            </select>
          </div>

          <div>
            <label for="appt-symptoms-input" class="block text-xs font-bold text-[#182026] mb-1.5">
              Reason / Symptoms (Optional)
            </label>
            <div class="flex flex-wrap gap-1.5 mb-2">
              <button type="button" onclick="addSymptomChip('Fever')" class="min-h-[44px] md:min-h-[30px] text-[11px] font-bold px-3 py-1 rounded-md bg-[#FAF7F2] hover:bg-[#FCEEE9] border border-[#E2D9CC] text-[#4B5563] transition cursor-pointer">+ Fever</button>
              <button type="button" onclick="addSymptomChip('Cough')" class="min-h-[44px] md:min-h-[30px] text-[11px] font-bold px-3 py-1 rounded-md bg-[#FAF7F2] hover:bg-[#FCEEE9] border border-[#E2D9CC] text-[#4B5563] transition cursor-pointer">+ Cough</button>
              <button type="button" onclick="addSymptomChip('Chest Pain')" class="min-h-[44px] md:min-h-[30px] text-[11px] font-bold px-3 py-1 rounded-md bg-[#FAF7F2] hover:bg-[#FCEEE9] border border-[#E2D9CC] text-[#4B5563] transition cursor-pointer">+ Chest Pain</button>
              <button type="button" onclick="addSymptomChip('Headache')" class="min-h-[44px] md:min-h-[30px] text-[11px] font-bold px-3 py-1 rounded-md bg-[#FAF7F2] hover:bg-[#FCEEE9] border border-[#E2D9CC] text-[#4B5563] transition cursor-pointer">+ Headache</button>
            </div>
            <textarea
              id="appt-symptoms-input"
              rows="3"
              placeholder="Briefly describe your symptoms or reason for visit..."
              class="cp-input !text-xs"
            ></textarea>
          </div>
        </div>

        <!-- Right: Time Slots Matrix -->
        <div class="lg:col-span-7 bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl p-4 sm:p-5">
          <div class="flex items-center justify-between mb-4 pb-2.5 border-b border-[#E2D9CC]">
            <div>
              <h3 class="font-extrabold text-[#182026] text-sm flex items-center gap-1.5">
                <i class="fa-solid fa-calendar-day text-[#A8432A]"></i>
                <span>Slots for <span id="slots-header-date" class="text-[#A8432A]">--</span></span>
              </h3>
              <p id="slots-header-status" class="text-[11px] text-[#5C6470] mt-0.5 font-medium">Select any open slot below.</p>
            </div>
            <span id="slots-counts-badge" class="cp-pill bg-white border border-[#E2D9CC] text-[#182026] text-[11px] cp-num">
              0 Available
            </span>
          </div>

          <div id="slots-day-off-alert" class="hidden p-3.5 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] text-xs font-semibold flex items-center gap-2 mb-4">
            <i class="fa-solid fa-triangle-exclamation text-[#B45309] shrink-0"></i>
            <span id="slots-day-off-msg">Doctor is not consulting on this date. Please pick another date.</span>
          </div>

          <div class="mb-4 p-3 bg-[#FEF3C7]/75 border border-[#FCD34D] rounded-xl flex items-start gap-2.5 text-xs text-[#78350F] font-medium">
            <i class="fa-solid fa-ticket text-[#B45309] text-sm shrink-0 mt-0.5"></i>
            <span><strong>Token at Reception:</strong> Your slot guarantees consultation time; physical token number is assigned at OPD reception 15 min before arrival.</span>
          </div>

          <div id="slots-matrix-container" class="space-y-4">
            <div>
              <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block mb-2 flex items-center gap-1.5">
                <i class="fa-regular fa-sun text-[#B45309]"></i> Morning (09:00 AM - 12:00 PM)
              </span>
              <div id="slots-morning-grid" class="grid grid-cols-3 sm:grid-cols-4 gap-2"></div>
            </div>

            <div>
              <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block mb-2 flex items-center gap-1.5">
                <i class="fa-solid fa-cloud-sun text-[#0F6B58]"></i> Afternoon (12:00 PM - 05:00 PM)
              </span>
              <div id="slots-afternoon-grid" class="grid grid-cols-3 sm:grid-cols-4 gap-2"></div>
            </div>

            <div id="slots-evening-wrapper" class="hidden">
              <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block mb-2 flex items-center gap-1.5">
                <i class="fa-solid fa-moon text-[#A8432A]"></i> Evening (05:00 PM Onwards)
              </span>
              <div id="slots-evening-grid" class="grid grid-cols-3 sm:grid-cols-4 gap-2"></div>
            </div>
          </div>

          <div id="selected-slot-strip" class="hidden mt-4 pt-3 border-t border-[#E2D9CC] flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold text-[#4B5563]">Selected Slot:</span>
              <span id="selected-slot-label" class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-[#A8432A] text-white cp-num">--</span>
            </div>
            <span class="text-xs font-bold text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2] px-2.5 py-0.5 rounded-md flex items-center gap-1">
              <i class="fa-solid fa-check text-[10px]"></i> Ready
            </span>
          </div>
        </div>
      </div>

      <!-- Sticky Mobile Bottom Step Bar -->
      <div class="sticky bottom-2 z-30 md:static bg-white md:bg-transparent border border-[#E2D9CC] md:border-0 md:border-t md:border-[#E2D9CC] rounded-2xl md:rounded-none p-3 md:p-0 md:pt-5 flex items-center justify-between gap-2 shadow-lg md:shadow-none">
        <button type="button" onclick="goToStep(2)" class="cp-btn cp-btn-secondary min-h-[44px] !text-xs sm:!text-sm">
          <i class="fa-solid fa-arrow-left text-xs"></i>
          <span>Back</span>
        </button>

        <button type="button" id="btn-next-to-step4" onclick="proceedFromStep3()" disabled class="cp-btn cp-btn-secondary min-h-[48px] !opacity-50 !text-xs sm:!text-sm cursor-not-allowed">
          <span>Next: Review &amp; Book</span>
          <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>
      </div>
    </section>

    <!-- ===================================================================== -->
    <!-- STEP 4: CONFIRM & BOOK                                                -->
    <!-- ===================================================================== -->
    <section id="step-section-4" class="hidden cp-card p-5 sm:p-8 relative">
      <div class="flex items-center gap-3.5 mb-6 pb-4 border-b border-[#E2D9CC]">
        <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg shrink-0">
          <i class="fa-solid fa-shield-check"></i>
        </div>
        <div>
          <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Step 4 of 4</span>
          <h2 class="text-lg sm:text-xl font-extrabold text-[#182026]">Confirm &amp; Issue Pass</h2>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-6">
        <!-- Quick Human Verification Box -->
        <div class="lg:col-span-6 bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl p-5 sm:p-6 space-y-4">
          <div class="flex items-center justify-between">
            <span class="cp-pill bg-white border border-[#E2D9CC] text-[#182026] text-[10px]">
              <i class="fa-solid fa-user-shield text-[#A8432A]"></i> Patient Check
            </span>
            <button type="button" onclick="loadAntiBotCaptcha()" class="text-xs font-bold text-[#A8432A] hover:underline flex items-center gap-1 cursor-pointer">
              <i class="fa-solid fa-rotate text-xs"></i> New Sum
            </button>
          </div>

          <div>
            <h3 class="text-base font-extrabold text-[#182026]">Confirm Booking Request</h3>
            <p class="text-xs text-[#5C6470] font-medium mt-0.5">Answer the simple sum to reserve your live hospital slot.</p>
          </div>

          <div class="bg-white border border-[#CBBFA9] rounded-xl p-4 flex items-center justify-center gap-3">
            <div id="captcha-num1" class="w-12 h-12 rounded-xl bg-[#182026] text-white font-extrabold text-xl flex items-center justify-center cp-num">?</div>
            <span class="text-xl font-extrabold text-[#5C6470]">+</span>
            <div id="captcha-num2" class="w-12 h-12 rounded-xl bg-[#A8432A] text-white font-extrabold text-xl flex items-center justify-center cp-num">?</div>
            <span class="text-xl font-extrabold text-[#5C6470]">=</span>
            <div class="w-24">
              <input
                type="number"
                id="captcha-answer-input"
                oninput="validateAntiBotAnswer()"
                placeholder="?"
                class="cp-input !min-h-[48px] text-center !text-lg font-extrabold cp-num"
              >
            </div>
          </div>

          <label class="flex items-start gap-2.5 bg-white p-3.5 rounded-xl border border-[#E2D9CC] cursor-pointer select-none">
            <input type="checkbox" id="human-verify-checkbox" onchange="validateAntiBotAnswer()" class="mt-0.5 w-4 h-4 accent-[#0F6B58] rounded">
            <span class="text-xs font-semibold text-[#182026] leading-snug">
              I confirm this is a genuine outpatient appointment for the named patient.
            </span>
          </label>

          <div id="antibot-status-banner" class="hidden p-3 rounded-xl text-xs font-bold flex items-center gap-2"></div>
        </div>

        <!-- Appointment Summary & Confirm CTA -->
        <div class="lg:col-span-6 bg-white border border-[#E2D9CC] rounded-2xl p-5 sm:p-6 space-y-4">
          <h3 class="font-extrabold text-[#182026] text-sm pb-2.5 border-b border-[#E2D9CC] flex items-center gap-2">
            <i class="fa-solid fa-receipt text-[#A8432A]"></i>
            <span>Consultation Summary</span>
          </h3>

          <div class="space-y-2.5 text-xs">
            <div class="flex items-center justify-between py-1 border-b border-[#FAF7F2]">
              <span class="text-[#5C6470] font-semibold">Patient Name</span>
              <strong id="summary-patient-name" class="font-extrabold text-[#182026]">--</strong>
            </div>
            <div class="flex items-center justify-between py-1 border-b border-[#FAF7F2]">
              <span class="text-[#5C6470] font-semibold">Mobile Number</span>
              <strong id="summary-patient-phone" class="cp-mono font-bold text-[#182026]">--</strong>
            </div>
            <div class="flex items-center justify-between py-1 border-b border-[#FAF7F2]">
              <span class="text-[#5C6470] font-semibold">Doctor</span>
              <strong id="summary-doctor-name" class="font-extrabold text-[#A8432A]">--</strong>
            </div>
            <div class="flex items-center justify-between py-1 border-b border-[#FAF7F2]">
              <span class="text-[#5C6470] font-semibold">Specialty</span>
              <strong id="summary-doctor-dept" class="font-semibold text-[#4B5563]">--</strong>
            </div>
            <div class="flex items-center justify-between py-1 border-b border-[#FAF7F2]">
              <span class="text-[#5C6470] font-semibold">Date &amp; Time</span>
              <strong id="summary-slot-time" class="font-extrabold text-[#0F6B58] cp-num">--</strong>
            </div>
            <div class="flex items-center justify-between py-1">
              <span class="text-[#5C6470] font-semibold">Consultation Type</span>
              <span id="summary-consult-type" class="font-semibold text-[#182026]">General Consultation</span>
            </div>
          </div>

          <div class="p-3 bg-[#FEF3C7] border border-[#FCD34D] rounded-xl flex items-start gap-2.5 text-xs text-[#78350F] font-medium">
            <i class="fa-solid fa-ticket text-[#B45309] text-sm shrink-0 mt-0.5"></i>
            <div>
              <strong>Token at Hospital:</strong> Physical OPD token is assigned at reception 15 min prior to your slot.
            </div>
          </div>

          <button
            type="button"
            id="btn-submit-appointment"
            onclick="submitFinalAppointment()"
            disabled
            class="cp-btn cp-btn-secondary w-full !min-h-[48px] !opacity-50 cursor-not-allowed"
          >
            <i class="fa-solid fa-calendar-check"></i>
            <span id="btn-submit-text">Complete Verification to Book</span>
          </button>
        </div>
      </div>

      <div class="flex items-center justify-between pt-5 border-t border-[#E2D9CC]">
        <button type="button" onclick="goToStep(3)" class="cp-btn cp-btn-secondary !text-xs sm:!text-sm">
          <i class="fa-solid fa-arrow-left text-xs"></i>
          <span>Back to Date &amp; Time</span>
        </button>
      </div>
    </section>

  </div>

  <!-- ========================================================================= -->
  <!-- OFFICIAL OPD CONSULTATION PASS MODAL (BHOOMA TERRACOTTA & SLATE)          -->
  <!-- ========================================================================= -->
  <div id="confirmation-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-[#182026]/75 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="cp-card max-w-2xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden my-8 p-4 sm:p-7">

      <div class="mb-4 bg-[#E7F5F1] border border-[#A7DFD2] rounded-2xl p-3 sm:p-3.5 flex items-center justify-between gap-3 text-xs no-print">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center text-sm font-bold shrink-0">
            <i class="fa-solid fa-circle-check"></i>
          </div>
          <div>
            <h4 class="font-extrabold text-[#182026]">Appointment Booked Successfully</h4>
            <p class="text-[#0B5647] text-[11px] font-medium">Download this OPD consultation pass as an HD image or print it.</p>
          </div>
        </div>
        <button type="button" onclick="downloadAppointmentImage()" class="cp-btn cp-btn-pine !min-h-[34px] !py-1.5 !px-3 !text-xs shrink-0">
          <i class="fa-solid fa-download"></i>
          <span class="hidden sm:inline">Save PNG</span>
        </button>
      </div>

      <!-- PRINTABLE / CAPTURE-READY PASS -->
      <div id="printable-slip" class="bg-white rounded-2xl border border-[#CBBFA9]" style="max-width: 660px; margin: 0 auto; color: #182026; overflow: visible;">

        <!-- Top Security Header Ribbon -->
        <div class="bg-[#182026] text-white px-5 py-2.5 flex items-center justify-between text-[11px] font-bold tracking-wider uppercase border-b-2 border-[#A8432A]">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#A7DFD2] inline-block"></span>
            <span>Official Outpatient Consultation Pass (OPD)</span>
          </div>
          <span class="text-[#F2C9BE] cp-mono" id="slip-issue-date"><?php echo date('d M Y'); ?></span>
        </div>

        <!-- Hospital Brand Crest -->
        <div class="p-5 sm:p-6 bg-white border-b border-[#E2D9CC]">
          <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div class="flex flex-col sm:flex-row items-center gap-4">
              <img src="<?php echo $logoDataUri; ?>" alt="Bhooma Medicare Logo" class="h-14 w-auto max-w-[240px] object-contain shrink-0">
              <div class="border-t sm:border-t-0 sm:border-l-2 border-[#E2D9CC] pt-2 sm:pt-0 sm:pl-4">
                <p class="text-xs font-extrabold text-[#182026]">Multi-Speciality &amp; Critical Care Hospital</p>
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-3 gap-y-0.5 text-[11px] text-[#4B5563] font-semibold mt-1">
                  <span><i class="fa-solid fa-location-dot text-[#A8432A] mr-1"></i> <?php echo htmlspecialchars(CP_HOSPITAL_CITY); ?></span>
                  <span class="cp-num"><i class="fa-solid fa-phone text-[#0F6B58] mr-1"></i> <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></span>
                  <span class="text-[#C81E1E] font-bold cp-num"><i class="fa-solid fa-truck-medical mr-1"></i> Emergency: <?php echo htmlspecialchars(CP_EMERGENCY_DIAL); ?></span>
                </div>
              </div>
            </div>

            <div class="shrink-0 flex flex-col items-center sm:items-end">
              <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">
                <i class="fa-solid fa-circle-check"></i> Confirmed
              </span>
              <span class="text-xs text-[#5C6470] mt-1.5 cp-mono font-bold" id="slip-booking-ref-badge">BK-REF</span>
            </div>
          </div>
        </div>

        <!-- Arrival & Token Highlight Box -->
        <div class="mx-5 sm:mx-6 mt-5 p-4 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F]">
          <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-[#B45309] text-white flex items-center justify-center text-xl shrink-0 mt-0.5">
              <i class="fa-solid fa-ticket"></i>
            </div>
            <div class="flex-1">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-[#78350F] text-white text-[10px] font-extrabold uppercase tracking-wider">
                  Important Token Notice
                </span>
                <span class="text-[11px] font-bold text-[#78350F]">OPD Reception Counter</span>
              </div>
              <h2 class="text-sm sm:text-base font-extrabold text-[#182026] leading-tight">
                TOKEN NUMBER ASSIGNED AT HOSPITAL RECEPTION
              </h2>
              <p class="text-xs font-medium text-[#78350F] mt-1 leading-relaxed" id="slip-reporting-note">
                Arrive 15 minutes before your slot by <span id="slip-arrive-time" class="font-extrabold underline text-[#182026]">--:-- AM</span> with Reference (<strong class="cp-mono text-[#182026]" id="slip-booking-ref-note">#APP</strong>).
              </p>
            </div>
          </div>
        </div>

        <!-- Scheduled Slot Hero Card -->
        <div class="mx-5 sm:mx-6 my-4 bg-[#182026] text-white rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-4 border-l-4 border-[#A8432A]">
          <div class="text-center sm:text-left flex-1">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-extrabold uppercase tracking-wider text-[#F2C9BE] mb-1">
              <i class="fa-solid fa-calendar-check"></i> Reserved Consultation Slot
            </span>
            <div class="text-2xl sm:text-3xl font-extrabold text-white cp-num mt-0.5" id="slip-date">-- --- ----</div>
            <div class="text-xs text-[#E2D9CC] font-medium mt-1">
              Consulting Doctor: <strong class="text-white font-bold text-sm" id="slip-doctor-name">--</strong>
            </div>
            <span id="slip-token" class="hidden">SLOT CONFIRMED</span>
          </div>

          <div class="bg-white/10 rounded-xl p-3 sm:p-3.5 border border-white/20 text-center shrink-0 min-w-[170px]">
            <span class="text-[10px] uppercase font-bold text-[#F2C9BE] block tracking-wider">Scheduled Time</span>
            <div class="text-xl sm:text-2xl font-extrabold text-white cp-mono mt-0.5" id="slip-slot">--:-- AM</div>
            <div class="mt-1.5 text-[10px] font-extrabold bg-[#A8432A] text-white px-2.5 py-0.5 rounded inline-block">
              <i class="fa-solid fa-ticket-simple mr-1"></i> Token at Desk
            </div>
          </div>
        </div>

        <!-- Full 2-Column Metadata -->
        <div class="px-5 sm:px-6 pb-6">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="bg-[#FAF7F2] rounded-2xl p-4 sm:p-5 border border-[#E2D9CC]">
              <div class="flex items-center gap-2 pb-2.5 mb-3 border-b border-[#E2D9CC]">
                <div class="w-6 h-6 rounded-lg bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-xs font-bold">
                  <i class="fa-solid fa-user"></i>
                </div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#182026]">Patient Details</h3>
              </div>
              <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-xs">
                <div class="col-span-2">
                  <div class="field-title">Patient Name</div>
                  <div class="field-val text-sm font-extrabold text-[#182026]" id="slip-patient-name">--</div>
                </div>
                <div>
                  <div class="field-title">MRN / Patient ID</div>
                  <div class="field-val cp-mono font-bold text-[#A8432A]" id="slip-patient-mrn">--</div>
                </div>
                <div>
                  <div class="field-title">Contact Phone</div>
                  <div class="field-val cp-mono font-bold" id="slip-patient-phone">--</div>
                </div>
                <div>
                  <div class="field-title">Age &amp; Gender</div>
                  <div class="field-val cp-num" id="slip-patient-gender-age">--</div>
                </div>
                <div>
                  <div class="field-title">Blood Group</div>
                  <div class="field-val text-[#C81E1E] font-extrabold" id="slip-patient-blood">--</div>
                </div>
                <div class="col-span-2">
                  <div class="field-title">Booking Reference</div>
                  <div class="field-val cp-mono font-extrabold text-[#182026]" id="slip-booking-ref">--</div>
                </div>
              </div>
            </div>

            <div class="bg-[#FAF7F2] rounded-2xl p-4 sm:p-5 border border-[#E2D9CC]">
              <div class="flex items-center gap-2 pb-2.5 mb-3 border-b border-[#E2D9CC]">
                <div class="w-6 h-6 rounded-lg bg-[#E7F5F1] text-[#0F6B58] flex items-center justify-center text-xs font-bold">
                  <i class="fa-solid fa-user-doctor"></i>
                </div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#182026]">Doctor &amp; Visit</h3>
              </div>
              <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-xs">
                <div class="col-span-2">
                  <div class="field-title">Specialty / Department</div>
                  <div class="field-val font-bold text-[#182026]" id="slip-doctor-dept">--</div>
                </div>
                <div>
                  <div class="field-title">Consultation Type</div>
                  <div class="field-val font-semibold" id="slip-consult-type">General OPD</div>
                </div>
                <div>
                  <div class="field-title">Status</div>
                  <div class="pt-0.5">
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2] px-2 py-0.5 rounded-md">
                      <i class="fa-solid fa-check text-[9px]"></i> Scheduled
                    </span>
                  </div>
                </div>
                <div class="col-span-2">
                  <div class="field-title">Reason / Symptoms</div>
                  <div class="field-val text-[#4B5563] font-medium text-xs" id="slip-symptoms">--</div>
                </div>
              </div>
            </div>
          </div>

          <div class="mt-4 pt-3.5 border-t border-dashed border-[#CBBFA9] flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-[#5C6470]">
            <div class="flex items-center gap-2">
              <svg class="h-6 w-36 text-[#182026]" viewBox="0 0 100 24" fill="currentColor" aria-hidden="true">
                <rect x="0" y="0" width="3" height="24"/>
                <rect x="5" y="0" width="1" height="24"/>
                <rect x="8" y="0" width="4" height="24"/>
                <rect x="14" y="0" width="2" height="24"/>
                <rect x="18" y="0" width="1" height="24"/>
                <rect x="21" y="0" width="3" height="24"/>
                <rect x="26" y="0" width="2" height="24"/>
                <rect x="30" y="0" width="4" height="24"/>
                <rect x="36" y="0" width="1" height="24"/>
                <rect x="39" y="0" width="3" height="24"/>
                <rect x="44" y="0" width="2" height="24"/>
                <rect x="48" y="0" width="1" height="24"/>
                <rect x="51" y="0" width="4" height="24"/>
                <rect x="57" y="0" width="2" height="24"/>
                <rect x="61" y="0" width="3" height="24"/>
                <rect x="66" y="0" width="1" height="24"/>
                <rect x="69" y="0" width="4" height="24"/>
                <rect x="75" y="0" width="2" height="24"/>
                <rect x="79" y="0" width="3" height="24"/>
                <rect x="84" y="0" width="1" height="24"/>
                <rect x="87" y="0" width="4" height="24"/>
                <rect x="93" y="0" width="2" height="24"/>
                <rect x="97" y="0" width="3" height="24"/>
              </svg>
              <span class="cp-mono text-xs text-[#182026] font-bold" id="slip-barcode-text">BK-00000</span>
            </div>
            <div class="flex items-center gap-1.5 text-xs text-[#4B5563] font-semibold">
              <i class="fa-solid fa-stamp text-[#A8432A]"></i>
              <span>Official Outpatient Consultation Pass</span>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-6 pt-4 border-t border-[#E2D9CC] flex flex-wrap items-center justify-between gap-3 no-print">
        <button type="button" id="btn-download-img" onclick="downloadAppointmentImage()" class="cp-btn cp-btn-pine !text-xs sm:!text-sm">
          <i class="fa-solid fa-download"></i>
          <span>Download Appointment Image</span>
        </button>

        <div class="flex flex-wrap items-center gap-2">
          <button type="button" onclick="window.print()" class="cp-btn cp-btn-ink !text-xs">
            <i class="fa-solid fa-print"></i>
            <span>Print Slip</span>
          </button>
          <button type="button" onclick="resetFullBookingWorkflow()" class="cp-btn cp-btn-secondary !text-xs">
            <i class="fa-solid fa-plus text-[#A8432A]"></i>
            <span>Book Another</span>
          </button>
          <button type="button" onclick="closeConfirmationModal()" class="cp-btn cp-btn-secondary !text-xs">
            Close
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
  const bookingState = {
      currentStep: 1,
      phone: '',
      isExistingPatient: false,
      patientId: '',
      patientName: '',
      patientDetails: null,
      newPatientData: null,
      step1Completed: false,

      selectedDoctorId: '',
      selectedDoctorName: '',
      selectedDoctorDept: '',
      selectedDoctorTiming: '',
      allDoctors: [],
      step2Completed: false,

      selectedDate: '<?php echo date('Y-m-d'); ?>',
      selectedSlot: '',
      selectedSlotNumber: 1,
      totalSlots: 12,
      consultationType: 'General Consultation',
      symptoms: '',
      step3Completed: false,

      captchaAnswer: null,
      captchaToken: '',
      userCaptchaAnswer: '',
      isHumanVerified: false
  };

  let phoneDebounceTimer = null;

  function showBookingError(message, focusId = null) {
      const box = document.getElementById('booking-error-summary');
      const txt = document.getElementById('booking-error-text');
      if (txt) txt.textContent = message;
      if (box) {
          box.classList.remove('hidden');
          window.scrollTo({ top: Math.max(0, box.getBoundingClientRect().top + window.scrollY - 84), behavior: 'auto' });
          if (focusId) {
              const target = document.getElementById(focusId);
              if (target && typeof target.focus === 'function') {
                  try { target.focus({ preventScroll: true }); } catch (e) { target.focus(); }
                  return;
              }
          }
          try { box.focus({ preventScroll: true }); } catch (e) { box.focus(); }
      }
  }

  function hideBookingError() {
      const box = document.getElementById('booking-error-summary');
      if (box) box.classList.add('hidden');
  }

  document.addEventListener('DOMContentLoaded', () => {
      if (window.CarePulseMotion) {
          CarePulseMotion.staggerEnter('.cp-book-reveal', { y: 12, duration: 0.24, stagger: 0.04 });
      }
      loadDepartments();
      loadDoctors();
      loadAntiBotCaptcha();

      const urlParams = new URLSearchParams(window.location.search);
      const prefillPhone = urlParams.get('phone');
      if (prefillPhone) {
          document.getElementById('patient-phone-input').value = prefillPhone;
          checkPatientPhone();
      }
  });

  function goToStep(step) {
      hideBookingError();
      if (step === 2 && !bookingState.step1Completed) {
          showBookingError('Please verify your mobile number in Step 1 before choosing a doctor.', 'patient-phone-input');
          return;
      }
      if (step === 3 && !bookingState.selectedDoctorId) {
          showBookingError('Please select a consulting doctor in Step 2 first.');
          return;
      }
      if (step === 4 && !bookingState.selectedSlot) {
          showBookingError('Please choose a consultation date and time slot in Step 3 first.');
          return;
      }

      for (let i = 1; i <= 4; i++) {
          const sec = document.getElementById(`step-section-${i}`);
          if (sec) sec.classList.add('hidden');
      }

      const activeSec = document.getElementById(`step-section-${step}`);
      if (activeSec) {
          activeSec.classList.remove('hidden');
          activeSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }

      bookingState.currentStep = step;
      updateStepTrackerUI(step);

      if (step === 2) {
          document.getElementById('step2-patient-name').textContent = bookingState.patientName || 'Patient';
          document.getElementById('step2-patient-info').textContent = bookingState.patientId ? `(MRN: ${bookingState.patientId})` : `(Mobile: ${bookingState.phone})`;
      } else if (step === 3) {
          document.getElementById('step3-patient-name').textContent = bookingState.patientName || 'Patient';
          document.getElementById('step3-doctor-name').textContent = bookingState.selectedDoctorName;
          loadDoctorSlotsForDate();
      } else if (step === 4) {
          loadAntiBotCaptcha();
      }
  }

  function updateStepTrackerUI(currentStep) {
      for (let i = 1; i <= 4; i++) {
          const tab = document.getElementById(`step-tab-${i}`);
          const numBadge = document.getElementById(`step-tab-num-${i}`);
          if (!tab || !numBadge) continue;

          if (i < currentStep) {
              tab.className = 'step-tab p-3 sm:p-3.5 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] transition flex items-center gap-3 text-left cursor-pointer';
              numBadge.className = 'w-8 h-8 rounded-xl bg-[#0F6B58] text-white font-extrabold text-xs flex items-center justify-center shrink-0';
              numBadge.innerHTML = '<i class="fa-solid fa-check"></i>';
          } else if (i === currentStep) {
              tab.className = 'step-tab p-3 sm:p-3.5 rounded-2xl bg-[#A8432A] text-white transition flex items-center gap-3 text-left cursor-pointer border border-[#A8432A]';
              numBadge.className = 'w-8 h-8 rounded-xl bg-white/20 text-white font-extrabold text-xs flex items-center justify-center shrink-0 cp-num';
              numBadge.textContent = i;
          } else {
              tab.className = 'step-tab p-3 sm:p-3.5 rounded-2xl bg-white text-[#5C6470] border border-[#E2D9CC] transition flex items-center gap-3 text-left cursor-not-allowed';
              numBadge.className = 'w-8 h-8 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] font-extrabold text-xs flex items-center justify-center shrink-0 cp-num';
              numBadge.textContent = i;
          }
      }
  }

  function handlePhoneInput(val) {
      clearTimeout(phoneDebounceTimer);
      hideBookingError();
      const cleaned = val.replace(/\D/g, '');
      if (cleaned.length === 10) {
          phoneDebounceTimer = setTimeout(() => checkPatientPhone(), 300);
      }
  }

  async function checkPatientPhone() {
      hideBookingError();
      const input = document.getElementById('patient-phone-input');
      const rawVal = (input.value || '').trim();
      const digits = rawVal.replace(/\D/g, '');

      if (digits.length < 5) {
          showBookingError('Please enter a valid 10-digit mobile number.', 'patient-phone-input');
          return;
      }

      const spinner = document.getElementById('phone-search-spinner');
      if (spinner) spinner.classList.remove('hidden');
      if (window.HospitalPreloader) {
          HospitalPreloader.updateStatus('Checking patient mobile registry...');
      }

      try {
          const res = await fetch(`api/booking.php?action=lookup_patient&phone=${encodeURIComponent(rawVal)}`);
          const data = await res.json();

          bookingState.phone = rawVal;

          if (data.status === 'success' && data.found && data.patient) {
              const p = data.patient;
              bookingState.isExistingPatient = true;
              bookingState.patientId = p.id;
              bookingState.patientName = `${p.name || ''} ${p.surname || ''}`.trim();
              bookingState.patientDetails = p;
              bookingState.step1Completed = true;

              document.getElementById('ex-patient-mrn').textContent = p.id;
              document.getElementById('ex-patient-name').textContent = bookingState.patientName;
              document.getElementById('ex-patient-gender-age').textContent = `${p.gender || 'Unknown'}, ${p.age ? p.age + ' Yrs' : '--'}`;
              document.getElementById('ex-patient-blood').textContent = p.blood_group ? p.blood_group : '--';
              document.getElementById('ex-patient-last-visit').textContent = p.last_visit || 'First Visit';

              document.getElementById('existing-patient-card').classList.remove('hidden');
              document.getElementById('new-patient-form-section').classList.add('hidden');
              if (window.HospitalPreloader) {
                  HospitalPreloader.setSuccess(`Verified existing patient: ${bookingState.patientName}`);
              }
          } else {
              bookingState.isExistingPatient = false;
              bookingState.patientId = '';
              bookingState.patientName = '';
              bookingState.patientDetails = null;
              bookingState.step1Completed = false;

              document.getElementById('existing-patient-card').classList.add('hidden');
              document.getElementById('new-patient-form-section').classList.remove('hidden');
              if (window.HospitalPreloader) {
                  HospitalPreloader.setSuccess('New mobile number. Please complete quick registration below.');
              }
          }
      } catch (err) {
          console.error('Phone lookup failed', err);
          showBookingError('Network error while checking phone number. Please retry.');
          if (window.HospitalPreloader) {
              HospitalPreloader.showError({
                  title: 'Mobile Verification Failed',
                  message: 'Unable to reach patient lookup service.',
                  onRetry: () => checkPatientPhone()
              });
          }
      } finally {
          if (spinner) spinner.classList.add('hidden');
      }
  }

  function resetPhoneLookup() {
      hideBookingError();
      bookingState.isExistingPatient = false;
      bookingState.patientId = '';
      bookingState.patientName = '';
      bookingState.patientDetails = null;
      bookingState.step1Completed = false;

      document.getElementById('patient-phone-input').value = '';
      document.getElementById('existing-patient-card').classList.add('hidden');
      document.getElementById('new-patient-form-section').classList.add('hidden');
      document.getElementById('patient-phone-input').focus();
  }

  function handleNewPatientSubmit(e) {
      e.preventDefault();
      hideBookingError();
      const name = document.getElementById('reg-name').value.trim();
      const surname = document.getElementById('reg-surname').value.trim();
      const father = document.getElementById('reg-father').value.trim();
      const age = document.getElementById('reg-age').value.trim();
      const gender = document.getElementById('reg-gender').value;
      const blood = document.getElementById('reg-blood').value;
      const emPhone = document.getElementById('reg-em-phone').value.trim();
      const address = document.getElementById('reg-address').value.trim();

      if (!name || !surname || !age) {
          showBookingError('Please fill in First Name, Last Name, and Age.', !name ? 'reg-name' : (!surname ? 'reg-surname' : 'reg-age'));
          return;
      }

      bookingState.isExistingPatient = false;
      bookingState.patientName = `${name} ${surname}`;
      bookingState.newPatientData = {
          name,
          surname,
          father_name: father,
          age,
          gender,
          blood_group: blood,
          emergency_contact_phone: emPhone,
          address
      };
      bookingState.step1Completed = true;

      proceedFromStep1();
  }

  function proceedFromStep1() {
      if (!bookingState.step1Completed) {
          showBookingError('Please enter and verify your mobile number first.', 'patient-phone-input');
          return;
      }
      goToStep(2);
  }

  async function loadDepartments() {
      try {
          const res = await fetch('api/booking.php?action=get_categories');
          const data = await res.json();
          if (data.status === 'success' && data.categories) {
              const container = document.getElementById('dept-filter-pills');
              data.categories.forEach(cat => {
                  const btn = document.createElement('button');
                  btn.type = 'button';
                  btn.className = 'dept-pill min-h-[44px] md:min-h-[34px] px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] text-[#4B5563] shrink-0 transition cursor-pointer';
                  btn.dataset.dept = cat.name;
                  btn.textContent = cat.name;
                  btn.onclick = () => selectDepartmentFilter(cat.name);
                  container.appendChild(btn);
              });
          }
      } catch (e) { console.error('Failed to load departments', e); }
  }

  async function loadDoctors() {
      if (window.HospitalPreloader) {
          HospitalPreloader.renderSkeleton('doctors-grid', 'cards', 3);
      }
      try {
          const res = await fetch('api/booking.php?action=get_doctors_by_category');
          const data = await res.json();
          if (data.status === 'success' && data.doctors) {
              bookingState.allDoctors = data.doctors;
              renderDoctorsGrid(data.doctors);
              if (window.HospitalPreloader) HospitalPreloader.clearSkeleton('doctors-grid');
          }
      } catch (e) {
          console.error('Failed to load doctors', e);
          const container = document.getElementById('doctors-grid');
          if (container) {
              container.innerHTML = `<div class="col-span-full p-6 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-xs font-semibold text-[#991B1B] text-center">Unable to load doctors directory. Please refresh.</div>`;
          }
      }
  }

  function selectDepartmentFilter(dept) {
      document.querySelectorAll('.dept-pill').forEach(btn => {
          if (btn.dataset.dept === dept) {
              btn.className = 'dept-pill min-h-[44px] md:min-h-[34px] px-3.5 py-2 md:py-1.5 rounded-xl text-xs font-extrabold bg-[#182026] text-white shrink-0 transition cursor-pointer';
          } else {
              btn.className = 'dept-pill min-h-[44px] md:min-h-[34px] px-3.5 py-2 md:py-1.5 rounded-xl text-xs font-semibold bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] text-[#4B5563] shrink-0 transition cursor-pointer';
          }
      });

      if (dept === 'all') {
          renderDoctorsGrid(bookingState.allDoctors);
      } else {
          const filtered = bookingState.allDoctors.filter(d => (d.categories || []).includes(dept));
          renderDoctorsGrid(filtered);
      }
  }

  function filterDoctorCards() {
      const q = (document.getElementById('doc-search-query').value || '').toLowerCase().trim();
      if (!q) {
          renderDoctorsGrid(bookingState.allDoctors);
          return;
      }
      const filtered = bookingState.allDoctors.filter(d => {
          const text = `${d.name} ${(d.categories || []).join(' ')} ${d.degree || ''}`.toLowerCase();
          return text.includes(q);
      });
      renderDoctorsGrid(filtered);
  }

  function renderDoctorsGrid(docs) {
      const container = document.getElementById('doctors-grid');
      if (!container) return;
      container.innerHTML = '';

      if (docs.length === 0) {
          container.innerHTML = `
              <div class="col-span-full text-center py-8 bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl text-[#5C6470] text-xs font-medium">
                  <i class="fa-solid fa-user-doctor text-xl mb-1 text-[#CBBFA9] block"></i>
                  <p>No doctors found matching your search.</p>
              </div>
          `;
          return;
      }

      docs.forEach(doc => {
          const card = document.createElement('div');
          const isSelected = bookingState.selectedDoctorId === doc.id;
          const isAvail = doc.is_available !== false;
          const availCount = doc.available_count ?? 10;
          const initials = (doc.name || 'Dr').replace(/^Dr\.?\s*/i, '').substring(0, 2).toUpperCase() || 'DR';
          const cats = (doc.categories || []).map(c => `<span class="inline-block bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563] text-[10px] font-bold px-2 py-0.5 rounded-md mr-1 mb-1">${c}</span>`).join('') || '<span class="text-[10px] text-[#5C6470]">General OPD</span>';

          card.className = `p-4 sm:p-5 rounded-2xl border-2 transition flex flex-col justify-between ${isSelected ? 'border-[#A8432A] bg-[#FCEEE9]/45' : 'border-[#E2D9CC] bg-white hover:border-[#CBBFA9]'}`;
          card.innerHTML = `
              <div>
                  <div class="flex items-start justify-between gap-3 mb-2.5">
                      <div class="flex items-center gap-3 min-w-0">
                          <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs font-extrabold shrink-0">
                              ${initials}
                          </div>
                          <div class="min-w-0">
                              <h4 class="font-extrabold text-[#182026] text-sm leading-tight truncate">${doc.name}</h4>
                              <p class="text-[11px] text-[#5C6470] font-medium truncate">${doc.degree || 'Specialist Consultant'}</p>
                          </div>
                      </div>
                      <span class="w-2.5 h-2.5 rounded-full ${isAvail ? 'bg-[#0F6B58]' : 'bg-[#CBBFA9]'} shrink-0 mt-1" title="${isAvail ? 'Available' : 'Day Off'}"></span>
                  </div>

                  <div class="mb-3">${cats}</div>

                  <div class="space-y-1 text-xs bg-[#FAF7F2] rounded-xl p-2.5 border border-[#E2D9CC] mb-3.5">
                      <div class="flex items-center justify-between text-[#4B5563]">
                          <span>Hours:</span>
                          <strong class="font-bold text-[#182026] cp-num">${doc.today_timing || '09:00 AM - 05:00 PM'}</strong>
                      </div>
                      <div class="flex items-center justify-between text-[#4B5563]">
                          <span>Slots Today:</span>
                          <strong class="font-bold cp-num ${isAvail ? 'text-[#0F6B58]' : 'text-[#5C6470]'}">${isAvail ? `${availCount} free` : 'Day Off'}</strong>
                      </div>
                  </div>
              </div>

              <button
                  type="button"
                  onclick="chooseDoctor('${doc.id}', '${escapeJs(doc.name)}', '${escapeJs((doc.categories || []).join(', '))}', '${escapeJs(doc.today_timing || '09:00 AM - 05:00 PM')}')"
                  class="cp-btn min-h-[44px] md:!min-h-[38px] !py-2 !px-3 !text-xs w-full ${isSelected ? 'cp-btn-primary' : 'cp-btn-secondary'}"
              >
                  <i class="fa-solid ${isSelected ? 'fa-check' : 'fa-calendar-plus'}"></i>
                  <span>${isSelected ? 'Selected' : 'Select Doctor'}</span>
              </button>
          `;
          container.appendChild(card);
      });
  }

  function chooseDoctor(id, name, specialty, timing) {
      hideBookingError();
      bookingState.selectedDoctorId = id;
      bookingState.selectedDoctorName = name;
      bookingState.selectedDoctorDept = specialty || 'Specialist Consultant';
      bookingState.selectedDoctorTiming = timing;
      bookingState.step2Completed = true;

      const nextBtn = document.getElementById('btn-next-to-step3');
      if (nextBtn) {
          nextBtn.disabled = false;
          nextBtn.className = 'cp-btn cp-btn-primary !text-xs sm:!text-sm';
      }
      renderDoctorsGrid(bookingState.allDoctors);
  }

  function proceedFromStep2() {
      if (!bookingState.selectedDoctorId) {
          showBookingError('Please choose a consulting doctor first.');
          return;
      }
      goToStep(3);
  }

  function handleDateChange(newDate) {
      bookingState.selectedDate = newDate;
      bookingState.selectedSlot = '';
      bookingState.step3Completed = false;
      document.getElementById('selected-slot-strip').classList.add('hidden');

      const nextBtn = document.getElementById('btn-next-to-step4');
      if (nextBtn) {
          nextBtn.disabled = true;
          nextBtn.className = 'cp-btn cp-btn-secondary !opacity-50 !text-xs sm:!text-sm cursor-not-allowed';
      }

      loadDoctorSlotsForDate();
  }

  function setQuickDate(daysAhead) {
      const d = new Date();
      d.setDate(d.getDate() + daysAhead);
      const yyyy = d.getFullYear();
      const mm = String(d.getMonth() + 1).padStart(2, '0');
      const dd = String(d.getDate()).padStart(2, '0');
      const formatted = `${yyyy}-${mm}-${dd}`;
      document.getElementById('appt-date-input').value = formatted;
      handleDateChange(formatted);
  }

  async function loadDoctorSlotsForDate() {
      if (!bookingState.selectedDoctorId) return;

      const dateVal = document.getElementById('appt-date-input').value || bookingState.selectedDate;
      const headerDate = document.getElementById('slots-header-date');
      const headerStatus = document.getElementById('slots-header-status');
      const countsBadge = document.getElementById('slots-counts-badge');
      const dayOffAlert = document.getElementById('slots-day-off-alert');
      const slotsMatrix = document.getElementById('slots-matrix-container');

      const dObj = new Date(dateVal + 'T00:00:00');
      const dateFormatted = dObj.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
      if (headerDate) headerDate.textContent = dateFormatted;

      if (window.HospitalPreloader) {
          HospitalPreloader.renderSkeleton('slots-morning-grid', 'slots', 6);
          HospitalPreloader.updateStatus(`Checking open consultation slots for ${dateFormatted}...`);
      }

      try {
          const res = await fetch(`api/booking.php?action=get_doctor_slots&doctor_id=${encodeURIComponent(bookingState.selectedDoctorId)}&date=${encodeURIComponent(dateVal)}`);
          const data = await res.json();

          if (data.status === 'success') {
              if (!data.is_available) {
                  if (dayOffAlert) {
                      document.getElementById('slots-day-off-msg').textContent = data.message || 'Doctor is off on this date.';
                      dayOffAlert.classList.remove('hidden');
                  }
                  if (slotsMatrix) slotsMatrix.classList.add('hidden');
                  if (countsBadge) countsBadge.textContent = 'Day Off';
                  if (window.HospitalPreloader) HospitalPreloader.setSuccess(`Schedule checked: ${data.message || 'Day Off'}`);
                  return;
              }

              if (dayOffAlert) dayOffAlert.classList.add('hidden');
              if (slotsMatrix) slotsMatrix.classList.remove('hidden');

              const free = data.available_count ?? 0;
              if (countsBadge) countsBadge.textContent = `${free} Available`;
              if (headerStatus) headerStatus.textContent = `${data.day_of_week} consultation hours: ${data.start_time} - ${data.end_time}`;

              renderSlotButtons(data.slots || []);
              if (window.HospitalPreloader) {
                  HospitalPreloader.setSuccess(`${free} slots available for ${dateFormatted}.`);
              }
          }
      } catch (e) {
          console.error('Failed to load slots', e);
          showBookingError('Unable to load doctor schedule. Please check your connection and try again.');
      }
  }

  function renderSlotButtons(slots) {
      const morningGrid = document.getElementById('slots-morning-grid');
      const afternoonGrid = document.getElementById('slots-afternoon-grid');
      const eveningGrid = document.getElementById('slots-evening-grid');
      const eveningWrapper = document.getElementById('slots-evening-wrapper');

      morningGrid.innerHTML = '';
      afternoonGrid.innerHTML = '';
      eveningGrid.innerHTML = '';

      let hasEvening = false;
      const totalSlots = slots.length;

      slots.forEach((item, index) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          const isSelected = bookingState.selectedSlot === item.slot;
          const slotNum = item.slot_number || (index + 1);
          const total = item.total_slots || totalSlots;

          if (item.available) {
              btn.className = `min-h-[44px] md:min-h-[42px] p-2 rounded-xl text-xs font-bold cp-num transition border flex items-center justify-center gap-1 cursor-pointer ${isSelected ? 'border-[#A8432A] bg-[#A8432A] text-white' : 'border-[#E2D9CC] bg-white hover:border-[#A8432A] text-[#182026]'}`;
              btn.innerHTML = `<span>${item.slot}</span> ${isSelected ? '<i class="fa-solid fa-check text-[10px]"></i>' : ''}`;
              btn.onclick = () => selectSlot(item.slot, slotNum, total);
          } else {
              btn.disabled = true;
              btn.className = 'min-h-[44px] md:min-h-[42px] p-2 rounded-xl text-xs font-normal cp-num border border-[#E2D9CC] bg-[#FAF7F2] text-[#5C6470] cursor-not-allowed flex items-center justify-center line-through opacity-60';
              btn.innerHTML = `<span>${item.slot}</span>`;
          }

          if (item.period === 'Morning') {
              morningGrid.appendChild(btn);
          } else if (item.period === 'Afternoon') {
              afternoonGrid.appendChild(btn);
          } else {
              hasEvening = true;
              eveningGrid.appendChild(btn);
          }
      });

      if (eveningWrapper) {
          eveningWrapper.classList.toggle('hidden', !hasEvening);
      }
  }

  function selectSlot(slot, slotNum, totalSlots) {
      hideBookingError();
      bookingState.selectedSlot = slot;
      if (slotNum) bookingState.selectedSlotNumber = slotNum;
      if (totalSlots) bookingState.totalSlots = totalSlots;
      bookingState.step3Completed = true;

      const slotNumStr = String(bookingState.selectedSlotNumber || 1).padStart(2, '0');
      const totalStr = bookingState.totalSlots || 12;

      document.getElementById('selected-slot-label').textContent = `${slot} (Slot #${slotNumStr} of ${totalStr}) on ${bookingState.selectedDate}`;
      document.getElementById('selected-slot-strip').classList.remove('hidden');

      const nextBtn = document.getElementById('btn-next-to-step4');
      if (nextBtn) {
          nextBtn.disabled = false;
          nextBtn.className = 'cp-btn cp-btn-primary !text-xs sm:!text-sm';
      }

      loadDoctorSlotsForDate();
  }

  function addSymptomChip(text) {
      const area = document.getElementById('appt-symptoms-input');
      const current = (area.value || '').trim();
      if (!current) {
          area.value = text;
      } else if (!current.includes(text)) {
          area.value = `${current}, ${text}`;
      }
  }

  function proceedFromStep3() {
      if (!bookingState.selectedSlot) {
          showBookingError('Please select an available consultation time slot first.');
          return;
      }

      bookingState.consultationType = document.getElementById('appt-type-select').value;
      bookingState.symptoms = document.getElementById('appt-symptoms-input').value.trim() || 'General Consultation';

      const slotNumStr = String(bookingState.selectedSlotNumber || 1).padStart(2, '0');
      const totalStr = bookingState.totalSlots || 12;

      document.getElementById('summary-patient-name').textContent = bookingState.patientName || 'Patient';
      document.getElementById('summary-patient-phone').textContent = bookingState.phone;
      document.getElementById('summary-doctor-name').textContent = bookingState.selectedDoctorName;
      document.getElementById('summary-doctor-dept').textContent = bookingState.selectedDoctorDept;
      document.getElementById('summary-slot-time').textContent = `${bookingState.selectedSlot} (Slot #${slotNumStr} of ${totalStr}) on ${bookingState.selectedDate}`;
      document.getElementById('summary-consult-type').textContent = bookingState.consultationType;

      goToStep(4);
  }

  const CP_ALLOW_PUBLIC_CAPTCHA = <?php echo $allowPublicCaptcha ? 'true' : 'false'; ?>;
  async function loadAntiBotCaptcha() {
      if (!CP_ALLOW_PUBLIC_CAPTCHA) {
          const cardBox = document.getElementById('captcha-num1')?.closest('div')?.parentElement;
          if (cardBox) cardBox.classList.add('hidden');
          bookingState.isHumanVerified = true;
          updateAntiBotUI(true);
          return;
      }
      try {
          const res = await fetch('api/booking.php?action=get_captcha', { credentials: 'same-origin' });
          const data = await res.json();
          if (data.status === 'success') {
              if (data.csrf_token && typeof window.setCpCsrfToken === 'function') {
                  window.setCpCsrfToken(data.csrf_token);
              }
              bookingState.captchaAnswer = data.num1 + data.num2;
              bookingState.captchaToken = data.token;
              bookingState.isHumanVerified = false;

              document.getElementById('captcha-num1').textContent = data.num1;
              document.getElementById('captcha-num2').textContent = data.num2;
              document.getElementById('captcha-answer-input').value = '';
              document.getElementById('human-verify-checkbox').checked = false;

              updateAntiBotUI(false);
          }
      } catch (e) {
          console.error('Failed to load captcha', e);
      }
  }

  function validateAntiBotAnswer() {
      const userAns = parseInt(document.getElementById('captcha-answer-input').value, 10);
      const checkbox = document.getElementById('human-verify-checkbox').checked;

      if (!isNaN(userAns) && userAns === bookingState.captchaAnswer && checkbox) {
          bookingState.isHumanVerified = true;
          bookingState.userCaptchaAnswer = userAns;
          updateAntiBotUI(true);
      } else {
          bookingState.isHumanVerified = false;
          updateAntiBotUI(false);
      }
  }

  function updateAntiBotUI(isValid) {
      const banner = document.getElementById('antibot-status-banner');
      const submitBtn = document.getElementById('btn-submit-appointment');
      const submitText = document.getElementById('btn-submit-text');

      if (isValid) {
          banner.className = 'p-3 rounded-xl text-xs font-bold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] flex items-center gap-1.5';
          banner.innerHTML = '<i class="fa-solid fa-circle-check"></i> <span>Verification Complete</span>';
          banner.classList.remove('hidden');

          submitBtn.disabled = false;
          submitBtn.className = 'cp-btn cp-btn-pine w-full !min-h-[48px]';
          submitText.textContent = 'Confirm & Book Appointment';
      } else {
          banner.classList.add('hidden');
          submitBtn.disabled = true;
          submitBtn.className = 'cp-btn cp-btn-secondary w-full !min-h-[48px] !opacity-50 cursor-not-allowed';
          submitText.textContent = 'Complete Verification to Book';
      }
  }

  async function submitFinalAppointment() {
      hideBookingError();
      if (!bookingState.isHumanVerified) {
          showBookingError('Please solve the verification sum and check the patient confirmation box.', 'captcha-answer-input');
          return;
      }

      const submitBtn = document.getElementById('btn-submit-appointment');
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-sm"></i> <span>Reserving Consultation Slot...</span>';

      if (window.HospitalPreloader) {
          HospitalPreloader.show({
              title: 'Submitting Appointment',
              subtitle: 'Locking consultation slot and generating OPD pass...',
              onRetry: () => submitFinalAppointment()
          });
      }

      const payload = {
          require_antibot: true,
          anti_bot_answer: bookingState.userCaptchaAnswer,
          anti_bot_token: bookingState.captchaToken,
          doctor_id: bookingState.selectedDoctorId,
          date: bookingState.selectedDate,
          slot: bookingState.selectedSlot,
          slot_number: bookingState.selectedSlotNumber,
          total_slots: bookingState.totalSlots,
          type: bookingState.consultationType,
          symptoms: bookingState.symptoms,
          phone: bookingState.phone
      };

      if (bookingState.isExistingPatient) {
          payload.patient_id = bookingState.patientId;
      } else {
          Object.assign(payload, bookingState.newPatientData || {});
      }

      try {
          let csrfVal = typeof window.getCpCsrfToken === 'function'
              ? window.getCpCsrfToken()
              : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
          if (!csrfVal) {
              const tokRes = await fetch('api/auth.php?action=csrf', { credentials: 'same-origin', cache: 'no-store' });
              if (tokRes.ok) {
                  const tokData = await tokRes.json();
                  if (tokData && tokData.csrf_token) {
                      csrfVal = tokData.csrf_token;
                      if (typeof window.setCpCsrfToken === 'function') window.setCpCsrfToken(csrfVal);
                  }
              }
          }
          if (csrfVal) payload.csrf_token = csrfVal;

          const sendBooking = (token) => fetch('api/booking.php?action=book', {
              method: 'POST',
              credentials: 'same-origin',
              headers: Object.assign(
                  { 'Content-Type': 'application/json' },
                  token ? { 'X-CSRF-Token': token } : {}
              ),
              body: JSON.stringify(Object.assign({}, payload, token ? { csrf_token: token } : {}))
          });

          let res = await sendBooking(csrfVal);
          let data = await res.json();
          if (res.status === 403 && data && data.csrf_error) {
              const tokRes2 = await fetch('api/auth.php?action=csrf', { credentials: 'same-origin', cache: 'no-store' });
              if (tokRes2.ok) {
                  const tokData2 = await tokRes2.json();
                  if (tokData2 && tokData2.csrf_token) {
                      csrfVal = tokData2.csrf_token;
                      if (typeof window.setCpCsrfToken === 'function') window.setCpCsrfToken(csrfVal);
                      res = await sendBooking(csrfVal);
                      data = await res.json();
                  }
              }
          }

          if (data.status === 'success' && data.appointment) {
              if (window.HospitalPreloader) {
                  HospitalPreloader.setSuccess('Appointment confirmed. Issuing OPD pass...');
              }
              displayConfirmationModal(data.appointment);
          } else {
              showBookingError(data.message || 'Could not confirm slot. Please refresh captcha and retry.');
              loadAntiBotCaptcha();
              submitBtn.disabled = false;
              submitBtn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> <span>Confirm &amp; Book Appointment</span>';
          }
      } catch (err) {
          console.error('Booking submission error', err);
          showBookingError('Network connection error while booking. Please try again.');
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> <span>Confirm &amp; Book Appointment</span>';
      }
  }

  function displayConfirmationModal(appt) {
      const slotTime = appt.slot || '--:-- AM';
      let arriveTime = appt.arrive_by || '';
      if (!arriveTime && slotTime && slotTime.includes(':')) {
          try {
              const [timePart, modifier] = slotTime.split(' ');
              let [hours, minutes] = timePart.split(':').map(Number);
              if (modifier === 'PM' && hours < 12) hours += 12;
              if (modifier === 'AM' && hours === 12) hours = 0;
              const dateObj = new Date(2000, 0, 1, hours, minutes);
              dateObj.setMinutes(dateObj.getMinutes() - 15);
              let h = dateObj.getHours();
              const m = String(dateObj.getMinutes()).padStart(2, '0');
              const ampm = h >= 12 ? 'PM' : 'AM';
              h = h % 12;
              h = h ? h : 12;
              arriveTime = `${String(h).padStart(2, '0')}:${m} ${ampm}`;
          } catch(e) {
              arriveTime = '15 min before slot';
          }
      }

      const tokenEl = document.getElementById('slip-token');
      if (tokenEl) tokenEl.textContent = 'SLOT CONFIRMED';

      const arriveEl = document.getElementById('slip-arrive-time');
      if (arriveEl) arriveEl.textContent = arriveTime || '15 min before slot';

      const bRef = appt.booking_ref || `#APP-${appt.id}`;
      document.getElementById('slip-booking-ref').textContent = bRef;
      document.getElementById('slip-booking-ref-badge').textContent = bRef;
      document.getElementById('slip-barcode-text').textContent = bRef;
      const refNoteEl = document.getElementById('slip-booking-ref-note');
      if (refNoteEl) refNoteEl.textContent = bRef;

      const noteEl = document.getElementById('slip-reporting-note');
      if (noteEl) {
          noteEl.innerHTML = `<i class="fa-solid fa-clock mr-1 text-[#B45309]"></i> Arrive 15 minutes before your slot by <span class="font-extrabold underline text-[#182026]">${arriveTime}</span>. Show reference <strong class="cp-mono text-[#182026]">${bRef}</strong> at reception for your token number.`;
      }

      document.getElementById('slip-patient-mrn').textContent = appt.patient_id;
      document.getElementById('slip-patient-name').textContent = appt.patient_name;
      document.getElementById('slip-patient-phone').textContent = appt.phone;

      const genderAge = `${appt.gender || 'Patient'}${appt.age ? ', ' + appt.age + ' Yrs' : ''}`;
      document.getElementById('slip-patient-gender-age').textContent = genderAge;
      document.getElementById('slip-patient-blood').textContent = appt.blood_group ? appt.blood_group : '--';

      document.getElementById('slip-doctor-name').textContent = appt.doctor_name;
      document.getElementById('slip-doctor-dept').textContent = appt.doctor_specialty;
      document.getElementById('slip-date').textContent = appt.formatted_date || appt.date;
      document.getElementById('slip-slot').textContent = appt.slot;
      document.getElementById('slip-consult-type').textContent = appt.type || 'General OPD';
      document.getElementById('slip-symptoms').textContent = appt.symptoms || 'General Consultation';

      document.getElementById('confirmation-modal').classList.remove('hidden');

      setTimeout(() => downloadAppointmentImage(), 700);
  }

  async function downloadAppointmentImage() {
      const card = document.getElementById('printable-slip');
      if (!card) return;

      const downloadBtn = document.getElementById('btn-download-img');
      const origHtml = downloadBtn ? downloadBtn.innerHTML : '';
      if (downloadBtn) {
          downloadBtn.disabled = true;
          downloadBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-xs"></i> <span>Preparing HD Image...</span>';
      }

      try {
          if (typeof html2canvas === 'undefined') {
              throw new Error('html2canvas library is not loaded');
          }

          const canvas = await html2canvas(card, {
              scale: 2,
              useCORS: true,
              allowTaint: true,
              backgroundColor: '#ffffff',
              logging: false,
              onclone: function(clonedDoc) {
                  const clonedCard = clonedDoc.getElementById('printable-slip');
                  if (clonedCard) {
                      clonedCard.style.width = '680px';
                      clonedCard.style.maxWidth = '680px';
                      clonedCard.style.minWidth = '680px';
                      clonedCard.style.overflow = 'visible';
                      clonedCard.style.boxSizing = 'border-box';

                      clonedCard.querySelectorAll('*').forEach(el => {
                          el.style.overflow = 'visible';
                          el.style.clip = 'auto';
                          el.style.clipPath = 'none';
                      });

                      clonedCard.querySelectorAll('.field-val').forEach(el => {
                          el.style.display = 'block';
                          el.style.overflow = 'visible';
                          el.style.lineHeight = '1.6';
                          el.style.paddingBottom = '4px';
                          el.style.whiteSpace = 'normal';
                          el.style.wordBreak = 'break-word';
                      });
                  }
              }
          });

          const dataUrl = canvas.toDataURL('image/png', 1.0);
          const rawRef = (document.getElementById('slip-booking-ref').textContent || 'SLOT').replace(/[^a-zA-Z0-9]/g, '_');
          const rawName = (document.getElementById('slip-patient-name').textContent || 'Patient').trim().replace(/[^a-zA-Z0-9]/g, '_');
          const fileName = `Appointment_Slot_${rawRef}_${rawName}.png`;

          const link = document.createElement('a');
          link.download = fileName;
          link.href = dataUrl;
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);

          if (downloadBtn) {
              downloadBtn.innerHTML = '<i class="fa-solid fa-circle-check text-xs"></i> <span>Image Downloaded</span>';
              setTimeout(() => {
                  downloadBtn.disabled = false;
                  downloadBtn.innerHTML = origHtml;
              }, 2500);
          }
      } catch (err) {
          console.error('Failed to generate appointment image', err);
          if (downloadBtn) {
              downloadBtn.disabled = false;
              downloadBtn.innerHTML = origHtml;
          }
          showBookingError('Could not save PNG directly. Please use "Print Slip" to save as PDF.');
      }
  }

  function closeConfirmationModal() {
      document.getElementById('confirmation-modal').classList.add('hidden');
  }

  function resetFullBookingWorkflow() {
      closeConfirmationModal();
      window.location.reload();
  }

  function escapeJs(str) {
      return (str || '').replace(/'/g, "\\'");
  }
  </script>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
