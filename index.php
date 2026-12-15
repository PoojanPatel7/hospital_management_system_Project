<?php
require_once 'auth.php';
require_once __DIR__ . '/includes/hospital_config.php';
include 'includes/header.php';
?>

<style>
  /* Remove default number input spinner arrows */
  input[type=number]::-webkit-inner-spin-button,
  input[type=number]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
  }
  input[type=number] {
    -moz-appearance: textfield;
  }

  /* Custom dropdown scrollbar aligned to Warm Limestone palette */
  .custom-dropdown-scroll::-webkit-scrollbar {
    width: 5px;
  }
  .custom-dropdown-scroll::-webkit-scrollbar-track {
    background: transparent;
  }
  .custom-dropdown-scroll::-webkit-scrollbar-thumb {
    background: #CBBFA9;
    border-radius: 9999px;
  }
  .custom-dropdown-scroll::-webkit-scrollbar-thumb:hover {
    background: #A89A82;
  }

  /* Inline validation error state */
  .cp-input-invalid {
    border-color: #C81E1E !important;
    background-color: #FFF8F8 !important;
  }
</style>

<div class="max-w-6xl mx-auto space-y-5 pb-10">

  <!-- ================= 1. ARCHITECTURAL RECEPTION HEADER ================= -->
  <section class="cp-desk-enter cp-card p-5 sm:p-6 bg-white border-[#E2D9CC] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div class="min-w-0">
      <div class="flex flex-wrap items-center gap-2 mb-1.5">
        <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
          <i class="fa-solid fa-hospital-user"></i>
          <span>Reception Desk</span>
        </span>
        <span class="hidden sm:inline-flex cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
          <i class="fa-solid fa-location-dot text-[#A8432A]"></i>
          <span><?php echo htmlspecialchars(CP_HOSPITAL_CITY); ?></span>
        </span>
      </div>
      <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-[#182026]">
        Walk-In Registration &amp; Quick Check-In
      </h1>
      <p class="text-xs sm:text-sm text-[#4B5563] font-medium mt-1">
        Register walk-in patients for an instant MRN and Lifetime QR Pass, or look up returning patients.
      </p>
    </div>

    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 shrink-0">
      <button
        type="button"
        onclick="openQRScannerModal()"
        class="cp-btn cp-btn-primary min-h-[44px] flex-1 sm:flex-initial"
      >
        <i class="fa-solid fa-qrcode text-sm"></i>
        <span>Scan Patient QR</span>
      </button>
      <a
        href="patients.php"
        class="hidden md:inline-flex cp-btn cp-btn-secondary min-h-[44px]"
      >
        <i class="fa-solid fa-address-book text-[#A8432A] text-xs"></i>
        <span>Directory</span>
      </a>
      <a
        href="queue.php"
        class="cp-btn cp-btn-ink min-h-[44px] flex-1 sm:flex-initial"
      >
        <i class="fa-solid fa-bars-staggered text-[#A7DFD2] text-xs"></i>
        <span>Live Queue</span>
      </a>
    </div>
  </section>

  <!-- ================= 2. QUICK RETURNING PATIENT CHECK-IN SEARCH ================= -->
  <section class="cp-desk-enter cp-card p-4 sm:p-5 bg-white border-[#E2D9CC]" aria-label="Returning Walk-In Lookup">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 shrink-0">
        <div class="w-9 h-9 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-magnifying-glass"></i>
        </div>
        <div>
          <h2 class="text-xs sm:text-sm font-extrabold text-[#182026]">Quick Returning Patient Lookup</h2>
          <p class="text-[11px] text-[#5C6470] font-medium">Avoid duplicate files by checking mobile number or MRN first.</p>
        </div>
      </div>

      <div class="relative flex-1 max-w-2xl">
        <div class="flex items-center gap-2">
          <div class="relative flex-1">
            <i class="fa-solid fa-id-card text-[#5C6470] absolute left-3.5 top-1/2 -translate-y-1/2 text-xs pointer-events-none"></i>
            <input
              type="text"
              id="walkin-quick-search"
              oninput="handleWalkinSearchInput(this.value)"
              onkeydown="if(event.key==='Enter'){ event.preventDefault(); executeWalkinSearch(); }"
              placeholder="Search returning patient by Name, 10-digit Mobile, or MRN..."
              autocomplete="off"
              aria-label="Search returning patient by name, mobile, or MRN"
              class="cp-input !pl-9 !pr-11 md:!pr-9 !text-xs sm:!text-sm font-semibold"
            >
            <button
              type="button"
              id="walkin-search-clear"
              onclick="clearWalkinSearch()"
              aria-label="Clear quick lookup"
              class="hidden absolute right-1 md:right-2 top-1/2 -translate-y-1/2 min-w-[44px] min-h-[44px] md:w-9 md:h-9 md:min-w-0 md:min-h-0 rounded-lg text-[#5C6470] hover:text-[#182026] hover:bg-[#FAF7F2] flex items-center justify-center transition cursor-pointer"
            >
              <i class="fa-solid fa-xmark text-xs"></i>
            </button>
          </div>
          <button
            type="button"
            onclick="executeWalkinSearch()"
            class="cp-btn cp-btn-ink !min-h-[44px] !px-4 !text-xs shrink-0"
          >
            <span>Lookup</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Inline Quick Lookup Results Container -->
    <div id="walkin-search-results" class="hidden mt-3 pt-3 border-t border-[#E2D9CC]" aria-live="polite"></div>
  </section>

  <!-- ================= 3. MAIN SPLIT WORKSPACE ================= -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

    <!-- LEFT RAIL (Desktop 5 cols, Mobile secondary order): Framed Visual & Recent Walk-Ins -->
    <aside class="cp-desk-enter order-2 lg:order-1 lg:col-span-5 flex flex-col gap-5">

      <!-- Clean Framed Hospital Registration Visual (Never behind blurry text) -->
      <div class="cp-card p-4 sm:p-5 bg-[#FAF7F2] border-[#E2D9CC]">
        <div class="bg-white rounded-2xl p-3 sm:p-4 border border-[#E2D9CC]">
          <img
            src="images/Available.png"
            alt="Patient Registration at Bhooma Medicare Reception"
            class="w-full h-auto max-h-[175px] sm:max-h-[210px] lg:max-h-[225px] object-contain rounded-xl mx-auto"
          >
        </div>

        <div class="hidden md:grid grid-cols-3 gap-2.5 mt-3.5 text-left">
          <div class="p-2.5 rounded-xl bg-white border border-[#E2D9CC]">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#A8432A] block cp-num">Step 01</span>
            <span class="text-xs font-bold text-[#182026]">Walk-In Intake</span>
          </div>
          <div class="p-2.5 rounded-xl bg-white border border-[#E2D9CC]">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58] block cp-num">Step 02</span>
            <span class="text-xs font-bold text-[#182026]">Duplicate Guard</span>
          </div>
          <div class="p-2.5 rounded-xl bg-white border border-[#E2D9CC]">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#1D4ED8] block cp-num">Step 03</span>
            <span class="text-xs font-bold text-[#182026]">MRN &amp; QR Pass</span>
          </div>
        </div>
      </div>

      <!-- Recent Registered Walk-Ins Feed (Inline Skeleton Hydrated) -->
      <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex-1 flex flex-col justify-between">
        <div>
          <div class="flex items-center justify-between gap-2 pb-3 mb-3 border-b border-[#E2D9CC]">
            <div class="flex items-center gap-2 min-w-0">
              <div class="w-8 h-8 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs shrink-0">
                <i class="fa-solid fa-clock-rotate-left"></i>
              </div>
              <div class="min-w-0">
                <h2 class="text-xs sm:text-sm font-extrabold text-[#182026] truncate">Recent Registrations</h2>
                <p class="text-[11px] text-[#5C6470] font-medium truncate">Latest MRNs issued at reception</p>
              </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <span id="recent-walkins-count" class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-[11px] cp-num">--</span>
              <button
                type="button"
                onclick="loadRecentWalkIns(true)"
                aria-label="Refresh recent registrations"
                title="Refresh recent registrations"
                class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer"
              >
                <i class="fa-solid fa-arrows-rotate text-xs"></i>
              </button>
            </div>
          </div>

          <div id="recent-walkins-list" class="space-y-2.5" aria-live="polite">
            <!-- Populated via HospitalPreloader.renderSkeleton & api/patients.php -->
          </div>
        </div>

        <div class="hidden md:flex items-center justify-between gap-2 pt-3 mt-4 border-t border-[#E2D9CC] text-xs">
          <a href="patients.php" class="font-bold text-[#A8432A] hover:text-[#8F3721] inline-flex items-center gap-1.5 transition">
            <span>View Full Patient Directory</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
          </a>
          <a href="appointments.php?action=new" class="font-bold text-[#0F6B58] hover:text-[#0B5647] inline-flex items-center gap-1.5 transition">
            <span>Book OPD Slot</span>
            <i class="fa-solid fa-calendar-plus text-[10px]"></i>
          </a>
        </div>
      </div>

    </aside>

    <!-- RIGHT COLUMN (Desktop 7 cols, Mobile Top Priority): Walk-In Registration Form -->
    <section class="cp-desk-enter order-1 lg:order-2 lg:col-span-7 cp-card p-5 sm:p-7 lg:p-8 bg-white border-[#E2D9CC] flex flex-col justify-between">

      <!-- Card Title Header -->
      <div class="pb-4 border-b border-[#E2D9CC] flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div>
          <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A] block">Walk-In Intake Form</span>
          <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#182026]">
            Patient Registration
          </h2>
        </div>
        <span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563] text-[11px] cp-mono cp-num">
          <i class="fa-solid fa-fingerprint text-[#A8432A]"></i>
          <span>MRN: CP-<?php echo date('Y'); ?>-XXX</span>
        </span>
      </div>

      <!-- Focusable NHS-Style Error Summary Box -->
      <div id="reg-error-summary" role="alert" tabindex="-1" class="hidden mt-4 p-4 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] flex items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
          <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 text-base shrink-0"></i>
          <div class="min-w-0">
            <h3 class="text-xs sm:text-sm font-extrabold text-[#991B1B]">There is a problem with the registration details</h3>
            <ul id="reg-error-list" class="mt-1.5 space-y-1 text-xs font-semibold text-[#7F1D1D] list-disc list-inside"></ul>
          </div>
        </div>
        <button
          type="button"
          onclick="hideRegErrors()"
          class="w-9 h-9 rounded-lg text-[#991B1B] hover:bg-white/70 flex items-center justify-center shrink-0 cursor-pointer"
          aria-label="Dismiss validation error summary"
        >
          <i class="fa-solid fa-xmark text-xs"></i>
        </button>
      </div>

      <!-- Registration Form (Preserves ALL required #register-form input IDs) -->
      <form id="register-form" onsubmit="handleRegistrationSubmit(event)" novalidate class="space-y-4 pt-4 flex-1 flex flex-col justify-between">

        <div class="space-y-4">
          <!-- Row 1: First Name & Surname -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
            <div>
              <label for="reg-name" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                First Name <span class="text-[#C81E1E]">*</span>
              </label>
              <input
                type="text"
                id="reg-name"
                required
                autocomplete="off"
                placeholder="e.g. Ramesh"
                oninput="clearFieldError('reg-name')"
                class="cp-input font-semibold"
              >
            </div>

            <div>
              <label for="reg-surname" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                Surname <span class="text-[#C81E1E]">*</span>
              </label>
              <input
                type="text"
                id="reg-surname"
                required
                autocomplete="off"
                placeholder="e.g. Patel"
                oninput="clearFieldError('reg-surname')"
                class="cp-input font-semibold"
              >
            </div>
          </div>

          <!-- Row 2: Father's Name & Phone Number -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
            <div>
              <label for="reg-father" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                Father's Full Name <span class="text-[#C81E1E]">*</span>
              </label>
              <input
                type="text"
                id="reg-father"
                required
                autocomplete="off"
                placeholder="e.g. Sureshbhai"
                oninput="clearFieldError('reg-father')"
                class="cp-input font-semibold"
              >
            </div>

            <div>
              <div class="flex items-center justify-between gap-2 mb-1.5">
                <label for="reg-phone" class="block text-xs sm:text-sm font-bold text-[#182026]">
                  Phone Number
                </label>
                <span class="text-[11px] font-semibold text-[#5C6470]">10 digits (Optional)</span>
              </div>
              <input
                type="tel"
                pattern="[0-9]{10}"
                maxlength="10"
                inputmode="numeric"
                title="Please enter exactly 10 digits"
                id="reg-phone"
                autocomplete="off"
                placeholder="98XXXXXXXX"
                oninput="clearFieldError('reg-phone')"
                class="cp-input cp-mono cp-num font-semibold"
              >
            </div>
          </div>

          <!-- Row 3: Demographics (Gender, Blood Group, Age) -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 sm:gap-4">

            <!-- Gender Dropdown -->
            <div class="relative" id="gender-container">
              <label id="gender-label" for="gender-btn" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                Gender <span class="text-[#C81E1E]">*</span>
              </label>
              <input type="text" id="reg-gender" required class="sr-only" tabindex="-1" aria-hidden="true">
              <button
                type="button"
                onclick="toggleDropdown('gender')"
                id="gender-btn"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="gender-dropdown"
                aria-labelledby="gender-label gender-display"
                class="cp-input flex items-center justify-between text-left cursor-pointer font-semibold"
              >
                <span id="gender-display" class="text-[#5C6470] truncate font-medium">Select</span>
                <i id="gender-icon" class="fa-solid fa-chevron-down text-xs text-[#5C6470] transition-transform duration-150 shrink-0 ml-1"></i>
              </button>

              <div id="gender-dropdown" role="listbox" aria-labelledby="gender-label" class="hidden absolute top-full left-0 mt-1.5 w-full bg-white border border-[#CBBFA9] rounded-xl shadow-xl z-50 overflow-hidden py-1.5 transform opacity-0 scale-95 transition-all duration-150 origin-top">
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="Male" onclick="selectOption('gender', 'Male', 'Male')" class="w-full px-4 py-2.5 min-h-[44px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-semibold transition flex items-center gap-2.5 text-left">
                  <i class="fa-solid fa-mars text-[#1D4ED8] text-sm w-4"></i>
                  <span>Male</span>
                </button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="Female" onclick="selectOption('gender', 'Female', 'Female')" class="w-full px-4 py-2.5 min-h-[44px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-semibold transition flex items-center gap-2.5 text-left">
                  <i class="fa-solid fa-venus text-[#A8432A] text-sm w-4"></i>
                  <span>Female</span>
                </button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="Other" onclick="selectOption('gender', 'Other', 'Other')" class="w-full px-4 py-2.5 min-h-[44px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-semibold transition flex items-center gap-2.5 text-left">
                  <i class="fa-solid fa-user text-[#0F6B58] text-sm w-4"></i>
                  <span>Other</span>
                </button>
              </div>
            </div>

            <!-- Blood Group Dropdown -->
            <div class="relative" id="blood-container">
              <label id="blood-label" for="blood-btn" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                Blood Group <span class="text-[#C81E1E]">*</span>
              </label>
              <input type="text" id="reg-blood" required class="sr-only" tabindex="-1" aria-hidden="true">
              <button
                type="button"
                onclick="toggleDropdown('blood')"
                id="blood-btn"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="blood-dropdown"
                aria-labelledby="blood-label blood-display"
                class="cp-input flex items-center justify-between text-left cursor-pointer font-semibold"
              >
                <span id="blood-display" class="text-[#5C6470] truncate font-medium">Select</span>
                <i id="blood-icon" class="fa-solid fa-chevron-down text-xs text-[#5C6470] transition-transform duration-150 shrink-0 ml-1"></i>
              </button>

              <div id="blood-dropdown" role="listbox" aria-labelledby="blood-label" class="hidden absolute top-full left-0 mt-1.5 w-full bg-white border border-[#CBBFA9] rounded-xl shadow-xl z-50 overflow-hidden py-1.5 transform opacity-0 scale-95 transition-all duration-150 origin-top max-h-56 overflow-y-auto custom-dropdown-scroll">
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="A+" onclick="selectOption('blood', 'A+', 'A+')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">A+</span> <span class="text-xs text-[#5C6470] font-medium">Positive</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="A-" onclick="selectOption('blood', 'A-', 'A-')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">A-</span> <span class="text-xs text-[#5C6470] font-medium">Negative</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="B+" onclick="selectOption('blood', 'B+', 'B+')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">B+</span> <span class="text-xs text-[#5C6470] font-medium">Positive</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="B-" onclick="selectOption('blood', 'B-', 'B-')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">B-</span> <span class="text-xs text-[#5C6470] font-medium">Negative</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="AB+" onclick="selectOption('blood', 'AB+', 'AB+')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">AB+</span> <span class="text-xs text-[#5C6470] font-medium">Positive</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="AB-" onclick="selectOption('blood', 'AB-', 'AB-')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">AB-</span> <span class="text-xs text-[#5C6470] font-medium">Negative</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="O+" onclick="selectOption('blood', 'O+', 'O+')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">O+</span> <span class="text-xs text-[#5C6470] font-medium">Positive</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="O-" onclick="selectOption('blood', 'O-', 'O-')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span class="cp-mono cp-num">O-</span> <span class="text-xs text-[#5C6470] font-medium">Negative</span></button>
                <button type="button" role="option" tabindex="-1" aria-selected="false" data-value="Unknown" onclick="selectOption('blood', 'Unknown', 'Unknown')" class="w-full px-4 py-2.5 min-h-[40px] hover:bg-[#FAF7F2] cursor-pointer text-[#182026] text-sm font-bold transition flex items-center justify-between text-left"><span>Unknown</span> <span class="text-xs text-[#5C6470] font-medium">N/A</span></button>
              </div>
            </div>

            <!-- Age Input -->
            <div>
              <label for="reg-age" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                Age (Years) <span class="text-[#C81E1E]">*</span>
              </label>
              <input
                type="number"
                id="reg-age"
                min="0"
                max="150"
                inputmode="numeric"
                required
                autocomplete="off"
                placeholder="e.g. 34"
                oninput="clearFieldError('reg-age')"
                class="cp-input cp-mono cp-num font-semibold"
              >
            </div>
          </div>

          <!-- Row 4: Emergency Contact -->
          <div class="pt-2">
            <div class="flex items-center gap-3 mb-2.5">
              <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Emergency Contact</span>
              <div class="h-px bg-[#E2D9CC] flex-1"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
              <div>
                <label for="reg-em-name" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                  Emergency Contact Name <span class="text-[#C81E1E]">*</span>
                </label>
                <input
                  type="text"
                  id="reg-em-name"
                  required
                  autocomplete="off"
                  placeholder="Relative or guardian name"
                  oninput="clearFieldError('reg-em-name')"
                  class="cp-input font-semibold"
                >
              </div>

              <div>
                <label for="reg-em-phone" class="block text-xs sm:text-sm font-bold text-[#182026] mb-1.5">
                  Emergency Mobile <span class="text-[#C81E1E]">*</span>
                </label>
                <input
                  type="tel"
                  pattern="[0-9]{10}"
                  maxlength="10"
                  inputmode="numeric"
                  title="Please enter exactly 10 digits"
                  id="reg-em-phone"
                  required
                  autocomplete="off"
                  placeholder="10-digit mobile"
                  oninput="clearFieldError('reg-em-phone')"
                  class="cp-input cp-mono cp-num font-semibold"
                >
              </div>
            </div>
          </div>
        </div>

        <!-- Action Bar -->
        <div class="pt-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <button
            type="submit"
            id="btn-register-submit"
            class="cp-btn cp-btn-primary flex-1 !min-h-[48px] text-sm sm:text-base"
          >
            <i class="fa-solid fa-check text-sm"></i>
            <span>Register Patient</span>
          </button>

          <button
            type="button"
            onclick="resetForm()"
            class="cp-btn cp-btn-secondary !min-h-[48px] !px-6 shrink-0"
            title="Clear Form"
          >
            <i class="fa-solid fa-rotate-left text-xs"></i>
            <span>Clear</span>
          </button>
        </div>

      </form>
    </section>

  </div>
</div>

<!-- ================= DUPLICATE WARNING MODAL ================= -->
<div id="modal-duplicate" onclick="if(event.target===this) closeDuplicateModal()" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#182026]/60 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="duplicate-modal-title">
  <div class="cp-card bg-white rounded-2xl max-w-md w-full p-5 sm:p-7 shadow-2xl relative border border-[#E2D9CC] my-8">
    <div class="flex items-start justify-between gap-3 mb-4">
      <div class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-[#FEF3C7] text-[#B45309] flex items-center justify-center text-lg border border-[#FCD34D] shrink-0">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div>
          <h3 id="duplicate-modal-title" class="text-lg sm:text-xl font-extrabold text-[#182026] tracking-tight">Patient Already Registered</h3>
          <p class="text-xs sm:text-sm text-[#4B5563] mt-0.5">A profile with identical name, surname, and father's name exists.</p>
        </div>
      </div>
      <button type="button" onclick="closeDuplicateModal()" aria-label="Close duplicate warning" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer shrink-0">
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <div id="duplicate-profile-card" class="bg-[#FAF7F2] rounded-xl p-4 border border-[#E2D9CC] mb-5 text-sm">
      <!-- Injected via JS -->
    </div>

    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
      <button
        type="button"
        onclick="closeDuplicateModal()"
        class="cp-btn cp-btn-secondary flex-1 min-h-[44px]"
      >
        Cancel
      </button>
      <a
        id="duplicate-open-existing"
        href="patients.php"
        class="cp-btn cp-btn-pine flex-1 min-h-[44px]"
      >
        <i class="fa-solid fa-folder-open text-xs"></i>
        <span>Open Existing</span>
      </a>
      <button
        type="button"
        onclick="showConfirmationModal()"
        class="cp-btn cp-btn-primary flex-1 min-h-[44px]"
      >
        Register Anyway
      </button>
    </div>
  </div>
</div>

<!-- ================= REGISTRATION SUCCESS & LIFETIME QR PASS MODAL ================= -->
<div id="modal-reg-success" onclick="if(event.target===this) closeRegSuccessModal(false)" class="hidden fixed inset-0 z-[110] flex items-center justify-center p-3 sm:p-5 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="reg-success-title">
  <div class="cp-card bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl relative border border-[#E2D9CC] my-6">

    <!-- Header Banner -->
    <div class="flex items-start justify-between gap-3 pb-4 mb-4 border-b border-[#E2D9CC]">
      <div class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] flex items-center justify-center text-lg shrink-0">
          <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
          <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58] block">Registration Complete</span>
          <h3 id="reg-success-title" class="text-lg font-extrabold text-[#182026] tracking-tight">Lifetime Patient QR Pass</h3>
        </div>
      </div>
      <button type="button" onclick="closeRegSuccessModal(false)" aria-label="Close patient pass" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer shrink-0">
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <!-- Printable / Desk-Ready QR Card -->
    <div id="reg-qr-pass-card" class="rounded-2xl border border-[#CBBFA9] bg-[#FAF7F2] overflow-hidden">
      <!-- Top Architectural Band -->
      <div class="bg-[#182026] text-white px-4 py-2.5 flex items-center justify-between gap-2 border-b-2 border-[#A8432A]">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#F2C9BE]">Bhooma Medicare &bull; Patient Card</span>
        <span id="reg-qr-mrn-badge" class="cp-mono cp-num text-xs font-extrabold text-white bg-white/15 px-2.5 py-0.5 rounded-md">CP-XXXX-XXX</span>
      </div>

      <div class="p-4 sm:p-5 bg-white">
        <div class="flex flex-col sm:flex-row items-center gap-4">
          <!-- QR Frame -->
          <div class="w-40 h-40 rounded-2xl bg-white border-2 border-[#E2D9CC] p-2.5 flex items-center justify-center shrink-0 relative">
            <div id="reg-qr-skeleton" class="w-full h-full cp-skel rounded-xl"></div>
            <img
              id="reg-qr-image"
              src=""
              alt="Lifetime Patient QR Code"
              class="hidden w-full h-full object-contain"
            >
            <div id="reg-qr-fallback" class="hidden flex-col items-center justify-center text-center p-2 space-y-1">
              <i class="fa-solid fa-qrcode text-3xl text-[#A8432A]"></i>
              <span class="text-[10px] font-bold text-[#4B5563]">QR ready in Dossier</span>
              <span id="reg-qr-fallback-mrn" class="text-[11px] cp-mono cp-num font-extrabold text-[#182026]"></span>
            </div>
          </div>

          <!-- Patient Identity Summary -->
          <div class="flex-1 min-w-0 text-center sm:text-left space-y-2 w-full">
            <div>
              <h4 id="reg-qr-name" class="text-base sm:text-lg font-extrabold text-[#182026] truncate">Patient Name</h4>
              <p id="reg-qr-father" class="text-xs text-[#4B5563] font-medium truncate">C/O --</p>
            </div>

            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-1.5">
              <span id="reg-qr-demo" class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-[11px] cp-num">--</span>
              <span id="reg-qr-blood" class="cp-pill bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] text-[11px] cp-num">--</span>
            </div>

            <div class="pt-1 space-y-1 text-xs text-[#4B5563]">
              <div class="flex items-center justify-center sm:justify-start gap-2">
                <i class="fa-solid fa-phone text-[#0F6B58] text-[11px]"></i>
                <span id="reg-qr-phone" class="cp-mono cp-num font-bold text-[#182026]">N/A</span>
              </div>
              <div class="flex items-center justify-center sm:justify-start gap-2">
                <i class="fa-solid fa-truck-medical text-[#A8432A] text-[11px]"></i>
                <span id="reg-qr-emergency" class="cp-num font-semibold truncate">--</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div id="reg-qr-status-note" class="px-4 py-2 bg-[#FAF7F2] border-t border-[#E2D9CC] text-[11px] font-semibold text-[#4B5563] flex items-center justify-between gap-2">
        <span><i class="fa-solid fa-shield-halved text-[#0F6B58] mr-1"></i> Lifetime CarePulse QR Key</span>
        <span class="cp-num"><?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></span>
      </div>
    </div>

    <!-- Modal Actions -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-5">
      <a id="reg-success-dossier-link" href="patients.php" class="cp-btn cp-btn-pine min-h-[44px]">
        <i class="fa-solid fa-id-badge text-xs"></i>
        <span>Open Patient Dossier</span>
      </a>
      <button type="button" id="btn-print-qr-pass" onclick="printRegisteredQRPass()" class="cp-btn cp-btn-ink min-h-[44px]">
        <i class="fa-solid fa-print text-xs"></i>
        <span>Print QR Pass</span>
      </button>
      <a href="appointments.php?action=new" class="cp-btn cp-btn-secondary min-h-[44px]">
        <i class="fa-solid fa-calendar-plus text-[#A8432A] text-xs"></i>
        <span>Book Appointment</span>
      </a>
      <button type="button" onclick="closeRegSuccessModal(true)" class="cp-btn cp-btn-primary min-h-[44px]">
        <i class="fa-solid fa-user-plus text-xs"></i>
        <span>Register Next Patient</span>
      </button>
    </div>
  </div>
</div>

<script>
  let currentPayload = null;
  let activePassData = null;
  let walkinSearchTimer = null;
  let walkinSearchAbort = null;
  let recentWalkinAbort = null;
  let duplicateOpenerEl = null;
  let regSuccessOpenerEl = null;
  const dropdownCloseTimers = {};
  const HOSPITAL_FULL_NAME = <?php echo json_encode(CP_HOSPITAL_FULL_NAME); ?>;
  const HOSPITAL_CITY = <?php echo json_encode(CP_HOSPITAL_CITY); ?>;
  const HOSPITAL_HELPLINE = <?php echo json_encode(CP_HELPLINE_DISPLAY); ?>;

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function getInitials(firstName, lastName) {
    const a = (firstName || '').trim().charAt(0);
    const b = (lastName || '').trim().charAt(0);
    return ((a + b) || 'BM').toUpperCase();
  }

  function getModalFocusable(modal) {
    if (!modal) return [];
    const selector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    return Array.from(modal.querySelectorAll(selector)).filter(el => {
      if (el.closest('.hidden')) return false;
      const style = window.getComputedStyle(el);
      return style.display !== 'none' && style.visibility !== 'hidden';
    });
  }

  function focusModalFirst(modal) {
    if (!modal) return;
    const focusables = getModalFocusable(modal);
    if (focusables.length > 0) {
      focusables[0].focus();
    } else {
      modal.setAttribute('tabindex', '-1');
      modal.focus();
    }
  }

  function trapModalTab(e, modal) {
    if (e.key !== 'Tab' || !modal || modal.classList.contains('hidden')) return;
    const focusables = getModalFocusable(modal);
    if (!focusables.length) {
      e.preventDefault();
      modal.setAttribute('tabindex', '-1');
      modal.focus();
      return;
    }
    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement;

    if (!modal.contains(active)) {
      e.preventDefault();
      (e.shiftKey ? last : first).focus();
      return;
    }
    if (e.shiftKey) {
      if (active === first || active === modal) {
        e.preventDefault();
        last.focus();
      }
    } else if (active === last) {
      e.preventDefault();
      first.focus();
    }
  }

  window.addEventListener('DOMContentLoaded', () => {
    if (window.CarePulseMotion) {
      CarePulseMotion.staggerEnter('.cp-desk-enter', { y: 12, duration: 0.24, stagger: 0.04 });
    }
    initAccessibleDropdown('gender');
    initAccessibleDropdown('blood');
    loadRecentWalkIns(false);
  });

  /* ================= DROPDOWN CONTROLS (GENDER & BLOOD GROUP) ================= */
  function getDropdownOptions(id) {
    const dropdown = document.getElementById(id + '-dropdown');
    if (!dropdown) return [];
    return Array.from(dropdown.querySelectorAll('[role="option"]'));
  }

  function focusDropdownOption(id, mode = 'selected') {
    const options = getDropdownOptions(id);
    if (!options.length) return;
    let target = null;
    if (mode === 'first') {
      target = options[0];
    } else if (mode === 'last') {
      target = options[options.length - 1];
    } else {
      target = options.find(opt => opt.getAttribute('aria-selected') === 'true') || (mode === 'selected-or-last' ? options[options.length - 1] : options[0]);
    }
    if (target) {
      target.focus();
      target.scrollIntoView({ block: 'nearest' });
    }
  }

  function openDropdown(id, focusMode = 'selected') {
    const container = document.getElementById(id + '-container');
    const dropdown = document.getElementById(id + '-dropdown');
    const icon = document.getElementById(id + '-icon');
    const btn = document.getElementById(id + '-btn');
    if (!dropdown) return;

    if (dropdownCloseTimers[id]) {
      clearTimeout(dropdownCloseTimers[id]);
      dropdownCloseTimers[id] = null;
    }

    ['gender', 'blood'].forEach(otherId => {
      if (otherId !== id) closeDropdown(otherId, false);
    });

    if (container) container.classList.add('z-30');
    dropdown.classList.remove('hidden');
    if (btn) btn.setAttribute('aria-expanded', 'true');
    setTimeout(() => {
      dropdown.classList.remove('opacity-0', 'scale-95');
      if (icon) icon.classList.add('rotate-180');
    }, 10);

    if (focusMode) {
      focusDropdownOption(id, focusMode);
    }
  }

  function toggleDropdown(id) {
    const dropdown = document.getElementById(id + '-dropdown');
    if (!dropdown) return;

    if (dropdown.classList.contains('hidden')) {
      openDropdown(id, 'selected');
    } else {
      closeDropdown(id, false);
    }
  }

  function closeDropdown(id, restoreFocus = false) {
    const container = document.getElementById(id + '-container');
    const dropdown = document.getElementById(id + '-dropdown');
    const icon = document.getElementById(id + '-icon');
    const btn = document.getElementById(id + '-btn');
    if (!dropdown) return;

    const isOpen = !dropdown.classList.contains('hidden') || (btn && btn.getAttribute('aria-expanded') === 'true');
    if (!isOpen) return;

    dropdown.classList.add('opacity-0', 'scale-95');
    if (icon) icon.classList.remove('rotate-180');
    if (btn) btn.setAttribute('aria-expanded', 'false');

    if (dropdownCloseTimers[id]) clearTimeout(dropdownCloseTimers[id]);
    dropdownCloseTimers[id] = setTimeout(() => {
      dropdown.classList.add('hidden');
      if (container) container.classList.remove('z-30');
      dropdownCloseTimers[id] = null;
    }, 150);

    if (restoreFocus && btn) {
      btn.focus();
    }
  }

  function selectOption(id, value, labelText) {
    const hiddenInput = document.getElementById('reg-' + id);
    if (hiddenInput) hiddenInput.value = value;
    const display = document.getElementById(id + '-display');
    if (display) {
      display.textContent = labelText;
      display.className = 'text-[#182026] font-bold truncate';
    }
    getDropdownOptions(id).forEach(opt => {
      const isSelected = (opt.dataset.value || '') === String(value);
      opt.setAttribute('aria-selected', isSelected ? 'true' : 'false');
      opt.classList.toggle('bg-[#FAF7F2]', isSelected);
    });
    clearFieldError(id + '-btn');
    closeDropdown(id, true);
  }

  function initAccessibleDropdown(id) {
    const container = document.getElementById(id + '-container');
    const btn = document.getElementById(id + '-btn');
    const dropdown = document.getElementById(id + '-dropdown');
    if (!btn || !dropdown) return;

    btn.addEventListener('keydown', function(e) {
      const isClosed = dropdown.classList.contains('hidden');
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (isClosed) openDropdown(id, 'selected');
        else focusDropdownOption(id, 'first');
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (isClosed) openDropdown(id, 'selected-or-last');
        else focusDropdownOption(id, 'last');
      } else if (e.key === 'Home') {
        e.preventDefault();
        if (isClosed) openDropdown(id, 'first');
        else focusDropdownOption(id, 'first');
      } else if (e.key === 'End') {
        e.preventDefault();
        if (isClosed) openDropdown(id, 'last');
        else focusDropdownOption(id, 'last');
      } else if (e.key === 'Escape' && !isClosed) {
        e.preventDefault();
        e.stopPropagation();
        closeDropdown(id, true);
      }
    });

    dropdown.addEventListener('keydown', function(e) {
      const options = getDropdownOptions(id);
      if (!options.length) return;
      const currentOpt = e.target.closest('[role="option"]');
      const idx = currentOpt ? options.indexOf(currentOpt) : -1;

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        const nextOpt = options[(idx + 1) % options.length];
        nextOpt.focus();
        nextOpt.scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const prevIdx = idx <= 0 ? options.length - 1 : idx - 1;
        const prevOpt = options[prevIdx];
        prevOpt.focus();
        prevOpt.scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Home') {
        e.preventDefault();
        options[0].focus();
        options[0].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'End') {
        e.preventDefault();
        options[options.length - 1].focus();
        options[options.length - 1].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (currentOpt) currentOpt.click();
      } else if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        closeDropdown(id, true);
      }
    });

    if (container) {
      container.addEventListener('focusout', function() {
        setTimeout(() => {
          if (!container.contains(document.activeElement)) {
            closeDropdown(id, false);
          }
        }, 0);
      });
    }
  }

  function resetForm() {
    const form = document.getElementById('register-form');
    if (form) form.reset();

    const genderInp = document.getElementById('reg-gender');
    if (genderInp) genderInp.value = '';
    const genderDisp = document.getElementById('gender-display');
    if (genderDisp) {
      genderDisp.textContent = 'Select';
      genderDisp.className = 'text-[#5C6470] truncate font-medium';
    }

    const bloodInp = document.getElementById('reg-blood');
    if (bloodInp) bloodInp.value = '';
    const bloodDisp = document.getElementById('blood-display');
    if (bloodDisp) {
      bloodDisp.textContent = 'Select';
      bloodDisp.className = 'text-[#5C6470] truncate font-medium';
    }

    ['gender', 'blood'].forEach(id => {
      getDropdownOptions(id).forEach(opt => {
        opt.setAttribute('aria-selected', 'false');
        opt.classList.remove('bg-[#FAF7F2]');
      });
    });

    hideRegErrors();
  }

  document.addEventListener('click', function(e) {
    if (!e.target.closest('#gender-container')) {
      const gd = document.getElementById('gender-dropdown');
      if (gd && !gd.classList.contains('hidden')) closeDropdown('gender', false);
    }
    if (!e.target.closest('#blood-container')) {
      const bd = document.getElementById('blood-dropdown');
      if (bd && !bd.classList.contains('hidden')) closeDropdown('blood', false);
    }
  });

  document.addEventListener('keydown', function(e) {
    const confirmModal = document.getElementById('modal-confirm-global');
    const regSuccessModal = document.getElementById('modal-reg-success');
    const dupModal = document.getElementById('modal-duplicate');

    if (e.key === 'Escape') {
      const gd = document.getElementById('gender-dropdown');
      if (gd && !gd.classList.contains('hidden')) {
        closeDropdown('gender', true);
        return;
      }
      const bd = document.getElementById('blood-dropdown');
      if (bd && !bd.classList.contains('hidden')) {
        closeDropdown('blood', true);
        return;
      }
      if (regSuccessModal && !regSuccessModal.classList.contains('hidden')) {
        closeRegSuccessModal(false);
        return;
      }
      if (dupModal && !dupModal.classList.contains('hidden')) {
        closeDuplicateModal(true);
        return;
      }
    } else if (e.key === 'Tab') {
      if (confirmModal && !confirmModal.classList.contains('hidden')) return;
      if (regSuccessModal && !regSuccessModal.classList.contains('hidden')) {
        trapModalTab(e, regSuccessModal);
        return;
      }
      if (dupModal && !dupModal.classList.contains('hidden')) {
        trapModalTab(e, dupModal);
      }
    }
  });

  /* ================= NHS-STYLE ACCESSIBLE VALIDATION SUMMARY ================= */
  function clearFieldError(elId) {
    const el = document.getElementById(elId);
    if (!el) return;
    el.classList.remove('cp-input-invalid');
    el.removeAttribute('aria-invalid');
  }

  function focusRegField(elId) {
    const el = document.getElementById(elId);
    if (!el) return;
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(() => el.focus(), 80);
  }

  function hideRegErrors() {
    const box = document.getElementById('reg-error-summary');
    const list = document.getElementById('reg-error-list');
    if (box) box.classList.add('hidden');
    if (list) list.innerHTML = '';
    ['reg-name', 'reg-surname', 'reg-father', 'reg-phone', 'gender-btn', 'blood-btn', 'reg-age', 'reg-em-name', 'reg-em-phone'].forEach(clearFieldError);
  }

  function showRegErrors(errors) {
    const box = document.getElementById('reg-error-summary');
    const list = document.getElementById('reg-error-list');
    if (!box || !list) return;

    list.innerHTML = errors.map(err => `
      <li>
        <a href="#${escapeHtml(err.fieldId)}" onclick="event.preventDefault(); focusRegField('${escapeHtml(err.fieldId)}');" class="underline hover:text-[#182026] focus-visible:outline-2">
          ${escapeHtml(err.message)}
        </a>
      </li>
    `).join('');

    errors.forEach(err => {
      const el = document.getElementById(err.fieldId);
      if (el) {
        el.classList.add('cp-input-invalid');
        el.setAttribute('aria-invalid', 'true');
      }
    });

    box.classList.remove('hidden');
    box.focus();
  }

  function validateRegistrationPayload(payload, rawAge) {
    const errors = [];
    if (!payload.name) {
      errors.push({ fieldId: 'reg-name', message: 'Enter the patient first name.' });
    }
    if (!payload.surname) {
      errors.push({ fieldId: 'reg-surname', message: 'Enter the patient surname.' });
    }
    if (!payload.father) {
      errors.push({ fieldId: 'reg-father', message: "Enter the father's full name." });
    }
    if (payload.phone && !/^\d{10}$/.test(payload.phone)) {
      errors.push({ fieldId: 'reg-phone', message: 'Phone number must be exactly 10 digits or left blank.' });
    }
    if (!payload.gender) {
      errors.push({ fieldId: 'gender-btn', message: 'Select the patient gender.' });
    }
    if (!payload.blood_group) {
      errors.push({ fieldId: 'blood-btn', message: 'Select the patient blood group.' });
    }
    const ageNum = Number(rawAge);
    if (rawAge === '' || Number.isNaN(ageNum) || ageNum < 0 || ageNum > 150) {
      errors.push({ fieldId: 'reg-age', message: 'Enter a valid age between 0 and 150 years.' });
    }
    if (!payload.emergency_contact_name) {
      errors.push({ fieldId: 'reg-em-name', message: 'Enter an emergency contact name.' });
    }
    if (!payload.emergency_contact_phone || !/^\d{10}$/.test(payload.emergency_contact_phone)) {
      errors.push({ fieldId: 'reg-em-phone', message: 'Emergency mobile number must be exactly 10 digits.' });
    }
    return errors;
  }

  /* ================= REGISTRATION SUBMISSION & DUPLICATE GUARD ================= */
  async function handleRegistrationSubmit(e) {
    if (e && typeof e.preventDefault === 'function') e.preventDefault();
    const submitOpenerEl = (document.activeElement instanceof HTMLElement && document.activeElement !== document.body)
      ? document.activeElement
      : document.getElementById('btn-register-submit');
    hideRegErrors();

    const rawPhone = document.getElementById('reg-phone').value.trim().replace(/\s+/g, '');
    const rawEmPhone = document.getElementById('reg-em-phone').value.trim().replace(/\s+/g, '');
    const rawAge = document.getElementById('reg-age').value.trim();

    currentPayload = {
      name: document.getElementById('reg-name').value.trim(),
      surname: document.getElementById('reg-surname').value.trim(),
      father: document.getElementById('reg-father').value.trim(),
      phone: rawPhone,
      gender: document.getElementById('reg-gender').value,
      blood_group: document.getElementById('reg-blood').value,
      age: rawAge,
      emergency_contact_name: document.getElementById('reg-em-name').value.trim(),
      emergency_contact_phone: rawEmPhone
    };

    const validationErrors = validateRegistrationPayload(currentPayload, rawAge);
    if (validationErrors.length > 0) {
      showRegErrors(validationErrors);
      return;
    }

    const btn = document.getElementById('btn-register-submit');
    const originalBtnContent = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i> <span>Checking Records...</span>';

    if (window.HospitalPreloader) {
      HospitalPreloader.show({
        title: 'Checking patient registry...',
        subtitle: 'Verifying for existing duplicate MRN profiles.',
        timeout: 10000
      });
    }

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 9000);

    try {
      const res = await fetch('api/patients.php?action=check_duplicate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(currentPayload),
        signal: controller.signal
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();

      if (window.HospitalPreloader) {
        HospitalPreloader.setSuccess('Duplicate verification complete.');
      }

      if (data.status === 'success' && data.duplicates && data.duplicates.length > 0) {
        const p = data.duplicates[0];
        const initials = escapeHtml(getInitials(p.name, p.surname));
        document.getElementById('duplicate-profile-card').innerHTML = `
          <div class="flex items-center gap-3 mb-3 pb-3 border-b border-[#E2D9CC]">
            <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center font-extrabold text-sm border border-[#F2C9BE] shrink-0">
              ${initials}
            </div>
            <div class="min-w-0">
              <h4 class="font-extrabold text-[#182026] text-sm truncate cp-phi-mask">${escapeHtml(p.name)} ${escapeHtml(p.surname)}</h4>
              <p class="text-xs text-[#5C6470] cp-mono cp-num font-bold">${escapeHtml(p.id)}</p>
            </div>
          </div>
          <div class="space-y-1.5 text-xs sm:text-sm text-[#4B5563] font-medium">
            <div class="flex justify-between gap-2"><span>Father:</span> <span class="text-[#182026] font-bold truncate">${escapeHtml(p.father_name || 'N/A')}</span></div>
            <div class="flex justify-between gap-2"><span>Phone:</span> <span class="text-[#182026] cp-mono cp-num font-bold">${escapeHtml(p.phone || 'N/A')}</span></div>
            <div class="flex justify-between gap-2"><span>Blood Group:</span> <span class="text-[#C81E1E] font-extrabold">${escapeHtml(p.blood_group || 'Unknown')}</span></div>
            <div class="flex justify-between gap-2"><span>Registered:</span> <span class="text-[#182026] cp-num">${escapeHtml(p.reg_date || 'N/A')}</span></div>
          </div>
        `;
        const openLink = document.getElementById('duplicate-open-existing');
        if (openLink && p.id) {
          openLink.href = 'patient_profile.php?id=' + encodeURIComponent(p.id);
        }
        const dupModal = document.getElementById('modal-duplicate');
        if (dupModal) {
          duplicateOpenerEl = submitOpenerEl || document.getElementById('btn-register-submit');
          dupModal.classList.remove('hidden');
          focusModalFirst(dupModal);
        }
      } else {
        showConfirmationModal();
      }
    } catch (err) {
      console.error(err);
      showRegErrors([{ fieldId: 'reg-name', message: 'Unable to verify duplicate records. Check connection and try again.' }]);
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Duplicate Check Failed',
          message: 'Could not verify patient registry.',
          detail: err.name === 'AbortError' ? 'Request timed out' : err.message,
          onRetry: () => handleRegistrationSubmit(new Event('submit'))
        });
      }
    } finally {
      clearTimeout(timer);
      btn.disabled = false;
      btn.innerHTML = originalBtnContent;
    }
  }

  function closeDuplicateModal(restoreFocus = true) {
    const modal = document.getElementById('modal-duplicate');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    if (restoreFocus) {
      const target = (duplicateOpenerEl && typeof duplicateOpenerEl.focus === 'function' && duplicateOpenerEl.isConnected && !duplicateOpenerEl.disabled)
        ? duplicateOpenerEl
        : document.getElementById('btn-register-submit');
      if (target && typeof target.focus === 'function') {
        try { target.focus(); } catch (e) {}
      }
    }
    duplicateOpenerEl = null;
  }

  function showConfirmationModal() {
    closeDuplicateModal(false);

    const detailsHtml = `
      <div class="space-y-2.5 text-xs sm:text-sm">
        <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-2">
          <strong class="text-[#5C6470]">Patient Name:</strong>
          <span class="font-extrabold text-[#182026] text-right">${escapeHtml(currentPayload.name)} ${escapeHtml(currentPayload.surname)}</span>
        </div>
        <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-2">
          <strong class="text-[#5C6470]">Father's Name:</strong>
          <span class="font-bold text-[#182026] text-right">${escapeHtml(currentPayload.father)}</span>
        </div>
        <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-2">
          <strong class="text-[#5C6470]">Phone:</strong>
          <span class="font-bold text-[#182026] cp-mono cp-num text-right">${escapeHtml(currentPayload.phone || 'N/A')}</span>
        </div>
        <div class="flex justify-between gap-2 border-b border-[#E2D9CC] pb-2">
          <strong class="text-[#5C6470]">Demographics:</strong>
          <span class="font-bold text-[#182026] cp-num text-right">${escapeHtml(currentPayload.age)} Y, ${escapeHtml(currentPayload.gender)}, <span class="text-[#C81E1E]">${escapeHtml(currentPayload.blood_group)}</span></span>
        </div>
        <div class="flex justify-between gap-2">
          <strong class="text-[#5C6470]">Emergency Contact:</strong>
          <span class="font-bold text-[#182026] cp-num text-right">${escapeHtml(currentPayload.emergency_contact_name)} (${escapeHtml(currentPayload.emergency_contact_phone)})</span>
        </div>
      </div>
    `;

    openConfirmModal(
      'Confirm Registration',
      'Verify patient identity before issuing a permanent MRN.',
      detailsHtml,
      executeRegistration,
      'success'
    );
  }

  async function executeRegistration() {
    const btn = document.getElementById('btn-register-submit');
    const originalBtnContent = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-file-medical"></i> <span>Registering...</span>';
    }

    if (window.HospitalPreloader) {
      HospitalPreloader.show({
        title: 'Creating patient MRN...',
        subtitle: 'Saving registration record and generating QR health pass.',
        timeout: 10000
      });
    }

    const snapshot = Object.assign({}, currentPayload);

    try {
      const res = await fetch('api/patients.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(snapshot)
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();

      if (data.status === 'success') {
        resetForm();
        if (typeof showToast === 'function') {
          showToast('Registered', 'Patient registered. MRN: ' + data.mrn, 'success');
        }
        await openRegisteredQRPass(data.mrn, {
          id: data.mrn,
          name: snapshot.name,
          surname: snapshot.surname,
          father_name: snapshot.father,
          phone: snapshot.phone,
          age: snapshot.age,
          gender: snapshot.gender,
          blood_group: snapshot.blood_group,
          emergency_contact_name: snapshot.emergency_contact_name,
          emergency_contact_phone: snapshot.emergency_contact_phone
        });
        loadRecentWalkIns(false);
      } else {
        showRegErrors([{ fieldId: 'reg-name', message: data.message || 'Unable to register patient.' }]);
        if (window.HospitalPreloader) {
          HospitalPreloader.showError({
            title: 'Registration Failed',
            message: data.message || 'Unable to save patient record.',
            onRetry: () => executeRegistration()
          });
        }
      }
    } catch (err) {
      console.error(err);
      showRegErrors([{ fieldId: 'reg-name', message: 'Network error while registering patient. Please retry.' }]);
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Network Error',
          message: 'Unable to complete patient registration.',
          detail: err.message,
          onRetry: () => executeRegistration()
        });
      }
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = originalBtnContent;
      }
    }
  }

  /* ================= LIFETIME QR PASS GENERATION ================= */
  async function openRegisteredQRPass(patientId, fallbackPatient = {}) {
    const modal = document.getElementById('modal-reg-success');
    const qrImg = document.getElementById('reg-qr-image');
    const qrSkel = document.getElementById('reg-qr-skeleton');
    const qrFallback = document.getElementById('reg-qr-fallback');

    if (!modal) return;

    const activeEl = document.activeElement;
    const fallbackTarget = (typeof window.event !== 'undefined' && window.event && window.event.target instanceof Element)
      ? window.event.target.closest('button, a, [tabindex]')
      : null;
    if (activeEl instanceof HTMLElement && activeEl !== document.body && !activeEl.closest('#modal-confirm-global') && !modal.contains(activeEl)) {
      regSuccessOpenerEl = activeEl;
    } else if (fallbackTarget instanceof HTMLElement && !fallbackTarget.closest('#modal-confirm-global') && !modal.contains(fallbackTarget)) {
      regSuccessOpenerEl = fallbackTarget;
    } else {
      regSuccessOpenerEl = document.getElementById('btn-register-submit');
    }

    // Populate immediately with verified patient details
    const fullName = `${fallbackPatient.name || ''} ${fallbackPatient.surname || ''}`.trim() || 'Registered Patient';
    document.getElementById('reg-qr-mrn-badge').textContent = patientId;
    document.getElementById('reg-qr-name').textContent = fullName;
    document.getElementById('reg-qr-father').textContent = fallbackPatient.father_name ? ('C/O ' + fallbackPatient.father_name) : 'Registered Walk-In';
    document.getElementById('reg-qr-demo').textContent = `${fallbackPatient.age || '--'} Y, ${fallbackPatient.gender || '--'}`;
    document.getElementById('reg-qr-blood').textContent = fallbackPatient.blood_group || 'Unknown';
    document.getElementById('reg-qr-phone').textContent = fallbackPatient.phone || 'Not provided';
    document.getElementById('reg-qr-emergency').textContent = fallbackPatient.emergency_contact_name
      ? `${fallbackPatient.emergency_contact_name} (${fallbackPatient.emergency_contact_phone || ''})`
      : 'Not specified';
    document.getElementById('reg-success-dossier-link').href = 'patient_profile.php?id=' + encodeURIComponent(patientId);
    document.getElementById('reg-qr-fallback-mrn').textContent = patientId;

    if (qrSkel) qrSkel.classList.remove('hidden');
    if (qrImg) {
      qrImg.classList.add('hidden');
      qrImg.removeAttribute('src');
    }
    if (qrFallback) {
      qrFallback.classList.add('hidden');
      qrFallback.classList.remove('flex');
    }

    modal.classList.remove('hidden');
    focusModalFirst(modal);

    activePassData = {
      mrn: patientId,
      name: fullName,
      father: fallbackPatient.father_name || '',
      demo: `${fallbackPatient.age || '--'} Y, ${fallbackPatient.gender || '--'}`,
      blood: fallbackPatient.blood_group || 'Unknown',
      phone: fallbackPatient.phone || 'Not provided',
      qrUrl: ''
    };

    try {
      const res = await fetch(`api/qr.php?action=generate&patient_id=${encodeURIComponent(patientId)}`);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const qrData = await res.json();

      if (qrData.status === 'success') {
        const p = qrData.patient || fallbackPatient;
        const resolvedName = `${p.name || ''} ${p.surname || ''}`.trim() || fullName;
        document.getElementById('reg-qr-name').textContent = resolvedName;
        document.getElementById('reg-success-dossier-link').href = qrData.url || ('patient_profile.php?id=' + encodeURIComponent(patientId));

        activePassData.name = resolvedName;
        activePassData.qrUrl = qrData.qr_image_url || '';

        const localFallbackUrl = qrData.token
          ? `api/qr.php?action=image&token=${encodeURIComponent(qrData.token)}`
          : '';

        const primaryUrl = qrData.qr_image_url || localFallbackUrl;
        if (!primaryUrl) {
          if (qrSkel) qrSkel.classList.add('hidden');
          if (qrFallback) {
            qrFallback.classList.remove('hidden');
            qrFallback.classList.add('flex');
          }
        } else {
          qrImg.onload = () => {
            if (qrSkel) qrSkel.classList.add('hidden');
            qrImg.classList.remove('hidden');
          };
          qrImg.onerror = () => {
            if (localFallbackUrl && qrImg.dataset.fallbackTried !== '1') {
              qrImg.dataset.fallbackTried = '1';
              qrImg.src = localFallbackUrl;
              activePassData.qrUrl = localFallbackUrl;
            } else {
              if (qrSkel) qrSkel.classList.add('hidden');
              qrImg.classList.add('hidden');
              if (qrFallback) {
                qrFallback.classList.remove('hidden');
                qrFallback.classList.add('flex');
              }
            }
          };
          qrImg.dataset.fallbackTried = (primaryUrl === localFallbackUrl) ? '1' : '0';
          qrImg.src = primaryUrl;
        }

        if (window.HospitalPreloader) {
          HospitalPreloader.setSuccess('Patient ' + patientId + ' registered with Lifetime QR Pass.');
        }
      } else {
        throw new Error(qrData.message || 'QR generation unavailable');
      }
    } catch (err) {
      console.warn('QR generation notice:', err);
      if (qrSkel) qrSkel.classList.add('hidden');
      if (qrFallback) {
        qrFallback.classList.remove('hidden');
        qrFallback.classList.add('flex');
      }
      if (window.HospitalPreloader) {
        HospitalPreloader.setSuccess('MRN ' + patientId + ' created. Open Patient Dossier to generate QR when online.');
      }
    }
  }

  function closeRegSuccessModal(focusInput = false) {
    const modal = document.getElementById('modal-reg-success');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    if (focusInput) {
      const nameEl = document.getElementById('reg-name');
      if (nameEl) nameEl.focus();
    } else if (regSuccessOpenerEl && typeof regSuccessOpenerEl.focus === 'function' && regSuccessOpenerEl.isConnected) {
      try { regSuccessOpenerEl.focus(); } catch (e) {}
    } else {
      const nameEl = document.getElementById('reg-name');
      if (nameEl) nameEl.focus();
    }
    regSuccessOpenerEl = null;
  }

  function printRegisteredQRPass() {
    if (!activePassData) return;
    const qrEl = document.getElementById('reg-qr-image');
    const qrSrc = (qrEl && !qrEl.classList.contains('hidden')) ? (qrEl.getAttribute('src') || '') : '';
    const win = window.open('', '', 'width=680,height=640');
    if (!win) {
      window.print();
      return;
    }
    win.document.write(`
      <!DOCTYPE html>
      <html lang="en">
      <head>
        <meta charset="UTF-8">
        <title>Patient Card ${escapeHtml(activePassData.mrn)}</title>
        <style>
          body { font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, sans-serif; background: #F6F2EB; color: #182026; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
          .card { width: 360px; background: #FFFFFF; border: 1px solid #CBBFA9; border-radius: 18px; overflow: hidden; box-shadow: 0 10px 25px rgba(24, 32, 38, 0.12); }
          .band { background: #182026; color: #FFFFFF; padding: 12px 16px; border-bottom: 3px solid #A8432A; display: flex; justify-content: space-between; align-items: center; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; }
          .mrn { font-family: monospace; background: rgba(255,255,255,0.16); padding: 3px 8px; border-radius: 6px; font-size: 12px; }
          .body { padding: 20px; text-align: center; }
          .qr-wrap { display: inline-block; padding: 10px; border: 1px solid #E2D9CC; border-radius: 14px; background: #FFFFFF; margin-bottom: 12px; }
          .qr-wrap img { width: 170px; height: 170px; display: block; }
          h2 { margin: 4px 0; font-size: 18px; font-weight: 800; color: #182026; }
          .meta { font-size: 12px; color: #4B5563; margin: 4px 0; font-weight: 600; }
          .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; background: #FCEEE9; color: #A8432A; border: 1px solid #F2C9BE; margin: 4px 2px; }
          .foot { background: #FAF7F2; border-top: 1px solid #E2D9CC; padding: 10px 16px; font-size: 11px; color: #5C6470; display: flex; justify-content: space-between; font-weight: 700; }
        </style>
      </head>
      <body>
        <div class="card">
          <div class="band">
            <span>${escapeHtml(HOSPITAL_FULL_NAME)}</span>
            <span class="mrn">${escapeHtml(activePassData.mrn)}</span>
          </div>
          <div class="body">
            ${qrSrc ? `<div class="qr-wrap"><img src="${escapeHtml(qrSrc)}" alt="Patient QR"></div>` : ''}
            <h2>${escapeHtml(activePassData.name)}</h2>
            <div class="meta">${escapeHtml(activePassData.demo)}</div>
            <div><span class="pill">Blood: ${escapeHtml(activePassData.blood)}</span></div>
            <div class="meta">Phone: ${escapeHtml(activePassData.phone)}</div>
          </div>
          <div class="foot">
            <span>${escapeHtml(HOSPITAL_CITY)}</span>
            <span>${escapeHtml(HOSPITAL_HELPLINE)}</span>
          </div>
        </div>
        <script>
          window.onload = function() { window.print(); window.close(); };
        <\/script>
      <\/body>
      <\/html>
    `);
    win.document.close();
  }

  /* ================= QUICK RETURNING PATIENT SEARCH ================= */
  function handleWalkinSearchInput(val) {
    const clearBtn = document.getElementById('walkin-search-clear');
    const trimmed = (val || '').trim();
    if (clearBtn) clearBtn.classList.toggle('hidden', trimmed.length === 0);

    clearTimeout(walkinSearchTimer);
    const box = document.getElementById('walkin-search-results');
    if (trimmed.length < 2) {
      if (box) {
        box.classList.add('hidden');
        box.innerHTML = '';
      }
      return;
    }

    walkinSearchTimer = setTimeout(() => executeWalkinSearch(), 240);
  }

  function clearWalkinSearch() {
    const inp = document.getElementById('walkin-quick-search');
    const clearBtn = document.getElementById('walkin-search-clear');
    const box = document.getElementById('walkin-search-results');
    if (inp) {
      inp.value = '';
      inp.focus();
    }
    if (clearBtn) clearBtn.classList.add('hidden');
    if (box) {
      box.classList.add('hidden');
      box.innerHTML = '';
    }
  }

  async function executeWalkinSearch() {
    const inp = document.getElementById('walkin-quick-search');
    const box = document.getElementById('walkin-search-results');
    if (!inp || !box) return;

    const q = inp.value.trim();
    if (q.length < 2) {
      box.classList.remove('hidden');
      box.innerHTML = `<p class="text-xs font-semibold text-[#5C6470]">Enter at least 2 characters (name, mobile number, or MRN) to look up returning patients.</p>`;
      return;
    }

    if (walkinSearchAbort) walkinSearchAbort.abort();
    const currentController = new AbortController();
    walkinSearchAbort = currentController;
    let timedOut = false;
    const timeoutId = setTimeout(() => {
      timedOut = true;
      currentController.abort();
    }, 8000);

    box.classList.remove('hidden');
    if (window.HospitalPreloader) {
      HospitalPreloader.renderSkeleton(box, 'queue', 2);
    }

    try {
      const res = await fetch(`api/patients.php?action=search&q=${encodeURIComponent(q)}`, {
        signal: currentController.signal
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      if (window.HospitalPreloader) HospitalPreloader.clearSkeleton(box);

      const list = (data.status === 'success' && Array.isArray(data.patients)) ? data.patients : [];
      if (list.length === 0) {
        box.innerHTML = `
          <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <span class="font-semibold text-[#4B5563]">No existing patient matched "<strong class="text-[#182026]">${escapeHtml(q)}</strong>". Complete the walk-in registration form below.</span>
            <button type="button" onclick="prefillWalkinQuery('${escapeHtml(q).replace(/'/g, "\\'")}')" class="cp-btn cp-btn-secondary !min-h-[36px] !py-1 !px-3 !text-xs shrink-0">
              <i class="fa-solid fa-pen-to-square text-[#A8432A]"></i>
              <span>Fill Into Form</span>
            </button>
          </div>
        `;
        return;
      }

      box.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
          ${list.slice(0, 6).map(p => {
            const fullName = `${p.name || ''} ${p.surname || ''}`.trim();
            const initials = getInitials(p.name, p.surname);
            const encodedPat = encodeURIComponent(JSON.stringify(p));
            return `
              <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition flex items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-9 h-9 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center font-extrabold text-xs shrink-0">
                    ${escapeHtml(initials)}
                  </div>
                  <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-extrabold text-[#182026] truncate cp-phi-mask">${escapeHtml(fullName)}</div>
                    <div class="text-[11px] text-[#5C6470] cp-mono cp-num truncate">
                      ${escapeHtml(p.id)} &bull; ${escapeHtml(p.phone || 'No phone')}
                    </div>
                  </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                  <button type="button" onclick="openEncodedQRPass('${encodedPat}')" class="cp-btn cp-btn-secondary min-w-[44px] min-h-[44px] sm:!min-h-[38px] sm:!min-w-0 !py-1 !px-2.5 !text-xs" title="Show Lifetime QR Pass">
                    <i class="fa-solid fa-qrcode text-[#A8432A]"></i>
                    <span class="hidden sm:inline">QR</span>
                  </button>
                  <a href="patient_profile.php?id=${encodeURIComponent(p.id)}" class="cp-btn cp-btn-ink min-h-[44px] sm:!min-h-[38px] !py-1 !px-3 !text-xs">
                    <span>Dossier</span>
                  </a>
                </div>
              </div>
            `;
          }).join('')}
        </div>
      `;
    } catch (err) {
      if (err.name === 'AbortError' && !timedOut) return;
      if (window.HospitalPreloader) HospitalPreloader.clearSkeleton(box);
      const errMsg = timedOut ? 'Search timed out on slow Wi-Fi.' : 'Lookup failed. Verify hospital LAN connection.';
      box.innerHTML = `
        <div class="p-3 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] flex items-center justify-between gap-3 text-xs text-[#991B1B]">
          <span class="font-semibold"><i class="fa-solid fa-circle-exclamation mr-1"></i> ${escapeHtml(errMsg)}</span>
          <button type="button" onclick="executeWalkinSearch()" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-3 !text-xs shrink-0">Retry</button>
        </div>
      `;
    } finally {
      clearTimeout(timeoutId);
    }
  }

  function prefillWalkinQuery(q) {
    const cleanDigits = q.replace(/\D/g, '');
    if (/^\d{10}$/.test(cleanDigits)) {
      const phoneEl = document.getElementById('reg-phone');
      if (phoneEl) {
        phoneEl.value = cleanDigits;
        phoneEl.focus();
      }
    } else {
      const parts = q.trim().split(/\s+/);
      const nameEl = document.getElementById('reg-name');
      const surEl = document.getElementById('reg-surname');
      if (nameEl && parts[0]) nameEl.value = parts[0];
      if (surEl && parts[1]) surEl.value = parts.slice(1).join(' ');
      if (nameEl) nameEl.focus();
    }
  }

  function openEncodedQRPass(encodedJson) {
    try {
      const p = JSON.parse(decodeURIComponent(encodedJson));
      openRegisteredQRPass(p.id, p);
    } catch (e) {
      console.error(e);
    }
  }

  /* ================= RECENT WALK-INS FEED ================= */
  async function loadRecentWalkIns(manualRefresh = false) {
    const container = document.getElementById('recent-walkins-list');
    const countBadge = document.getElementById('recent-walkins-count');
    if (!container) return;

    if (recentWalkinAbort) recentWalkinAbort.abort();
    const currentController = new AbortController();
    recentWalkinAbort = currentController;
    let timedOut = false;
    const timeoutId = setTimeout(() => {
      timedOut = true;
      currentController.abort();
    }, 8000);

    if (window.HospitalPreloader) {
      HospitalPreloader.renderSkeleton(container, 'queue', 3);
      if (manualRefresh) {
        HospitalPreloader.show({
          title: 'Refreshing reception log...',
          subtitle: 'Syncing latest registered MRN records.',
          timeout: 8000
        });
      }
    }

    try {
      const res = await fetch('api/patients.php?action=get_all&page=1&limit=4', {
        signal: currentController.signal
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      if (window.HospitalPreloader) HospitalPreloader.clearSkeleton(container);

      const list = (data.status === 'success' && Array.isArray(data.patients)) ? data.patients : [];
      if (countBadge) {
        countBadge.textContent = (data.total !== undefined ? data.total : list.length) + ' total';
      }

      if (list.length === 0) {
        container.innerHTML = `
          <div class="p-5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-center text-xs text-[#5C6470] font-semibold">
            No registered patients yet. Submit the walk-in form to issue the first MRN.
          </div>
        `;
      } else {
        container.innerHTML = list.slice(0, 4).map(p => {
          const fullName = `${p.name || ''} ${p.surname || ''}`.trim();
          const initials = getInitials(p.name, p.surname);
          const encodedPat = encodeURIComponent(JSON.stringify(p));
          return `
            <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:border-[#CBBFA9] transition flex items-center justify-between gap-2.5">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center font-extrabold text-xs shrink-0">
                  ${escapeHtml(initials)}
                </div>
                <div class="min-w-0">
                  <div class="text-xs font-extrabold text-[#182026] truncate cp-phi-mask">${escapeHtml(fullName)}</div>
                  <div class="text-[11px] text-[#5C6470] cp-mono cp-num truncate">
                    ${escapeHtml(p.id)} &bull; ${escapeHtml(p.blood_group || 'Unknown')}
                  </div>
                </div>
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" onclick="openEncodedQRPass('${encodedPat}')" class="min-w-[44px] min-h-[44px] md:w-9 md:h-9 md:min-w-0 md:min-h-0 rounded-lg bg-white hover:bg-[#FCEEE9] border border-[#E2D9CC] text-[#A8432A] flex items-center justify-center transition cursor-pointer" title="Generate QR Card" aria-label="Generate QR Card for ${escapeHtml(fullName)}">
                  <i class="fa-solid fa-qrcode text-xs"></i>
                </button>
                <a href="patient_profile.php?id=${encodeURIComponent(p.id)}" class="min-w-[44px] min-h-[44px] md:w-9 md:h-9 md:min-w-0 md:min-h-0 rounded-lg bg-[#182026] hover:bg-[#253038] text-white flex items-center justify-center transition" title="Open Patient Dossier" aria-label="Open dossier for ${escapeHtml(fullName)}">
                  <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
              </div>
            </div>
          `;
        }).join('');
      }

      if (manualRefresh && window.HospitalPreloader) {
        HospitalPreloader.setSuccess('Reception registration feed updated.');
      }
    } catch (err) {
      if (err.name === 'AbortError' && !timedOut) return;
      if (window.HospitalPreloader) HospitalPreloader.clearSkeleton(container);
      const errMsg = timedOut ? 'Timed out loading recent MRNs.' : 'Unable to load recent MRNs.';
      container.innerHTML = `
        <div class="p-4 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-xs text-[#991B1B] flex items-center justify-between gap-2">
          <span class="font-semibold">${escapeHtml(errMsg)}</span>
          <button type="button" onclick="loadRecentWalkIns(true)" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-3 !text-xs shrink-0">Retry</button>
        </div>
      `;
      if (manualRefresh && window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Recent Walk-Ins Sync Failed',
          message: timedOut ? 'Request timed out on slow connection.' : 'Could not reach patient records service.',
          onRetry: () => loadRecentWalkIns(true)
        });
      }
    } finally {
      clearTimeout(timeoutId);
    }
  }
</script>

<?php include 'includes/footer.php'; ?>
