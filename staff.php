<?php
require_once 'auth.php';
$systemMode = getSystemMode($conn);
$isAiEnabled = isAiModeEnabled($conn);
include 'includes/header.php';
?>

<div class="max-w-[1440px] mx-auto space-y-5 sm:space-y-6 pb-10">

  <!-- ================= TOP HEADER & VIEW CONTROLS ================= -->
  <section class="cp-card p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-cp-enter>
    <div class="min-w-0 space-y-2">
      <div class="flex flex-wrap items-center gap-2">
        <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
          <i class="fa-solid fa-clipboard-user"></i>
          <span>Hospital Operations</span>
        </span>
        <span class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
          Staff Roster &amp; Attendance
        </span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#182026]">Staff &amp; Attendance</h1>
      <p class="text-xs sm:text-sm text-[#4B5563] font-medium">Manage hospital staff registry, user accounts, and real-time attendance rosters.</p>
    </div>

    <!-- Action Buttons & Tools Bar -->
    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <?php if ($isAiEnabled): ?>
      <!-- Face Attendance Kiosk Button -->
      <a href="face_attendance.php" class="cp-btn cp-btn-ink flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs shrink-0" title="Open Live Camera AI Attendance Kiosk">
        <i class="fa-solid fa-user-check text-[#F2C9BE] text-sm"></i>
        <span>AI Attendance Kiosk</span>
      </a>

      <!-- Quick Face Enrollment Button -->
      <button type="button" onclick="openFaceEnrollModal(0)" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-3.5 text-xs shrink-0" title="Enroll / Capture Staff Face Biometrics">
        <i class="fa-solid fa-camera text-[#A8432A] text-xs"></i>
        <span>Enroll Face</span>
      </button>
      <?php endif; ?>

      <!-- Quick Mark All Present -->
      <button type="button" onclick="quickMarkAllPresent()" id="btn-quick-mark" class="cp-btn cp-btn-pine flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs shrink-0" title="Quick Mark All Active Staff as Present for Selected Date">
        <i class="fa-solid fa-check-double text-xs"></i>
        <span>Mark All Present</span>
      </button>

      <!-- Add Staff Primary Button -->
      <button type="button" onclick="openStaffModal()" class="cp-btn cp-btn-primary flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs shrink-0">
        <i class="fa-solid fa-user-plus text-xs"></i>
        <span>+ Add Staff</span>
      </button>

      <!-- Tools Dropdown Menu -->
      <div class="relative inline-block text-left" id="tools-dropdown-container">
        <button type="button" onclick="toggleToolsMenu()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 text-xs shrink-0">
          <i class="fa-solid fa-sliders text-[#4B5563]"></i>
          <span>Tools</span>
          <i class="fa-solid fa-chevron-down text-[10px] text-[#5C6470]"></i>
        </button>
        <div id="tools-menu" class="hidden absolute right-0 mt-1.5 w-64 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] py-2 z-50 text-xs divide-y divide-[#E2D9CC]">
          <div class="py-1">
            <?php if ($isAiEnabled): ?>
            <a href="face_attendance.php" class="w-full text-left px-3.5 py-2.5 hover:bg-[#E7F5F1] flex items-center gap-2.5 text-[#182026] font-semibold hover:text-[#0F6B58] transition">
              <i class="fa-solid fa-user-check text-[#0F6B58] text-sm"></i>
              <div>
                <div class="font-bold">Face Attendance Kiosk</div>
                <div class="text-[10px] text-[#5C6470] font-normal">Real-time camera attendance scan</div>
              </div>
            </a>
            <button type="button" onclick="openFaceEnrollModal(0)" class="w-full text-left px-3.5 py-2.5 hover:bg-[#FCEEE9] flex items-center gap-2.5 text-[#182026] font-semibold hover:text-[#A8432A] transition cursor-pointer">
              <i class="fa-solid fa-camera text-[#A8432A] text-sm"></i>
              <div>
                <div class="font-bold">Enroll Staff Face</div>
                <div class="text-[10px] text-[#5C6470] font-normal">Register / update face biometrics</div>
              </div>
            </button>
            <button type="button" onclick="switchView('biometrics'); toggleToolsMenu();" class="w-full text-left px-3.5 py-2.5 hover:bg-[#FAF7F2] flex items-center gap-2.5 text-[#182026] font-semibold hover:text-[#A8432A] transition cursor-pointer">
              <i class="fa-solid fa-microchip text-[#4B5563] text-sm"></i>
              <div>
                <div class="font-bold">Face Recognition Biometrics</div>
                <div class="text-[10px] text-[#5C6470] font-normal">Enroll &amp; verify employee templates</div>
              </div>
            </button>
            <?php endif; ?>
            <button type="button" onclick="switchView('portal'); toggleToolsMenu();" class="w-full text-left px-3.5 py-2.5 hover:bg-[#FCEEE9] flex items-center gap-2.5 text-[#182026] font-semibold hover:text-[#A8432A] transition cursor-pointer">
              <i class="fa-solid fa-door-open text-[#A8432A] text-sm"></i>
              <div>
                <div class="font-bold">Staff Portal &amp; Activity</div>
                <div class="text-[10px] text-[#5C6470] font-normal">Users, active sessions &amp; audit logs</div>
              </div>
            </button>
            <button type="button" onclick="switchView('permissions'); toggleToolsMenu();" class="w-full text-left px-3.5 py-2.5 hover:bg-[#FCEEE9] flex items-center gap-2.5 text-[#182026] font-semibold hover:text-[#A8432A] transition cursor-pointer">
              <i class="fa-solid fa-user-shield text-[#A8432A] text-sm"></i>
              <div>
                <div class="font-bold">Accounts &amp; Permissions</div>
                <div class="text-[10px] text-[#5C6470] font-normal">Login credentials &amp; 11-key RBAC</div>
              </div>
            </button>
          </div>
          <div class="py-1">
            <button type="button" onclick="exportCurrentViewCSV()" class="w-full text-left px-3.5 py-2.5 hover:bg-[#FAF7F2] flex items-center gap-2.5 text-[#182026] font-semibold transition cursor-pointer">
              <i class="fa-solid fa-file-excel text-[#0F6B58] text-sm"></i>
              <span>Export Roster to CSV</span>
            </button>
            <button type="button" onclick="window.print()" class="w-full text-left px-3.5 py-2.5 hover:bg-[#FAF7F2] flex items-center gap-2.5 text-[#182026] font-semibold transition cursor-pointer">
              <i class="fa-solid fa-print text-[#1D4ED8] text-sm"></i>
              <span>Print Current Roster</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Hidden export container for backward compatibility -->
      <div id="export-dropdown-container" class="hidden">
        <div id="export-menu" class="hidden"></div>
      </div>
    </div>
  </section>

  <!-- ================= VIEW NAVIGATION TABS ================= -->
  <div class="flex items-center justify-between gap-3 overflow-x-auto no-scrollbar pb-1">
    <div class="bg-[#FAF7F2] p-1 rounded-2xl flex items-center border border-[#E2D9CC] text-xs font-semibold shrink-0" role="tablist" aria-label="Staff views">
      <button type="button" id="btn-view-roster" onclick="switchView('roster')" class="px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-calendar-check text-[#A8432A]"></i>
        <span>Daily Roster</span>
      </button>
      <button type="button" id="btn-view-directory" onclick="switchView('directory')" class="px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl border border-transparent text-[#4B5563] hover:text-[#182026] font-bold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-id-card-clip text-[#5C6470]"></i>
        <span>Staff Directory</span>
      </button>
      <button type="button" id="btn-view-monthly" onclick="switchView('monthly')" class="px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl border border-transparent text-[#4B5563] hover:text-[#182026] font-bold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-table-cells text-[#5C6470]"></i>
        <span>Monthly Sheet</span>
      </button>
      <button type="button" id="btn-view-portal" onclick="switchView('portal')" class="px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl border border-transparent text-[#4B5563] hover:text-[#182026] font-bold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-door-open text-[#5C6470]"></i>
        <span>Portal &amp; Activity</span>
      </button>
      <button type="button" id="btn-view-permissions" onclick="switchView('permissions')" class="px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl border border-transparent text-[#4B5563] hover:text-[#182026] font-bold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-user-shield text-[#5C6470]"></i>
        <span>Permissions Matrix</span>
      </button>
      <?php if ($isAiEnabled): ?>
      <button type="button" id="btn-view-biometrics" onclick="switchView('biometrics')" class="px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl border border-transparent text-[#4B5563] hover:text-[#182026] font-bold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-face-viewfinder text-[#5C6470]"></i>
        <span>Face Biometrics</span>
      </button>
      <?php endif; ?>
    </div>

    <!-- Active View Helper Info -->
    <div class="hidden md:flex items-center gap-3 text-xs font-semibold text-[#4B5563] shrink-0">
      <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span> Present</span>
      <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#B45309]"></span> Late</span>
      <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#1D4ED8]"></span> Half Day</span>
      <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#C81E1E]"></span> Absent</span>
      <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#182026]"></span> Leave</span>
    </div>
  </div>

  <!-- ================= KPI STATS HIGHLIGHTS ================= -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <!-- Active Staff -->
    <div class="cp-card p-4 sm:p-5" data-cp-enter>
      <div class="flex items-center justify-between gap-2">
        <span class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Total Staff</span>
        <div class="w-9 h-9 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-users"></i>
        </div>
      </div>
      <div class="mt-2.5 flex items-baseline gap-2">
        <span id="kpi-total-staff" class="cp-num text-2xl sm:text-3xl font-extrabold text-[#182026] leading-tight">0</span>
        <span class="text-[11px] font-semibold text-[#5C6470]">Active Roster</span>
      </div>
    </div>

    <!-- Present Today -->
    <div class="cp-card p-4 sm:p-5" data-cp-enter>
      <div class="flex items-center justify-between gap-2">
        <span class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#0F6B58]">Present</span>
        <div class="w-9 h-9 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-check"></i>
        </div>
      </div>
      <div class="mt-2.5 flex flex-wrap items-baseline gap-2">
        <span id="kpi-present" class="cp-num text-2xl sm:text-3xl font-extrabold text-[#0F6B58] leading-tight">0</span>
        <span id="kpi-rate" class="cp-pill cp-num text-[11px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">0% rate</span>
      </div>
      <span id="kpi-present-label" class="hidden">On duty</span>
    </div>

    <!-- Late & Half Day -->
    <div class="cp-card p-4 sm:p-5" data-cp-enter>
      <div class="flex items-center justify-between gap-2">
        <span class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#B45309]">Late &amp; Half Day</span>
        <div class="w-9 h-9 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-xs shrink-0">
          <i class="fa-regular fa-clock"></i>
        </div>
      </div>
      <div class="mt-2.5 flex flex-wrap items-baseline gap-2">
        <span id="kpi-late" class="cp-num text-2xl sm:text-3xl font-extrabold text-[#B45309] leading-tight">0</span>
        <span class="text-xs font-semibold text-[#4B5563]">Late / <strong id="kpi-halfday" class="cp-num text-[#1D4ED8] font-extrabold">0</strong> Half</span>
      </div>
    </div>

    <!-- Absent & Leave -->
    <div class="cp-card p-4 sm:p-5" data-cp-enter>
      <div class="flex items-center justify-between gap-2">
        <span class="text-[10px] sm:text-xs font-extrabold uppercase tracking-wider text-[#C81E1E]">Absent &amp; Leave</span>
        <div class="w-9 h-9 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-calendar-xmark"></i>
        </div>
      </div>
      <div class="mt-2.5 flex flex-wrap items-baseline gap-2">
        <span id="kpi-absent" class="cp-num text-2xl sm:text-3xl font-extrabold text-[#C81E1E] leading-tight">0</span>
        <span id="kpi-leave-detail" class="cp-num text-xs font-semibold text-[#4B5563]">0 On Leave</span>
      </div>
      <span id="kpi-unmarked" class="hidden">0 unrecorded</span>
    </div>
  </div>

  <!-- ================= DATE NAVIGATION & FILTER BAR ================= -->
  <section id="staff-main-filter-bar" class="cp-card p-4 sm:p-5 space-y-3.5" data-cp-enter>

    <!-- Row 1: Date & Search -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">

      <!-- Date Selector Control (Active in Daily Roster & Directory) -->
      <div id="date-controls-group" class="flex flex-wrap items-center gap-2">
        <div class="flex items-center bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-1">
          <button type="button" onclick="navigateDate(-1)" class="w-9 h-9 min-h-[38px] rounded-lg hover:bg-white text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center text-xs cursor-pointer" title="Previous Day" aria-label="Previous Day">
            <i class="fa-solid fa-chevron-left"></i>
          </button>
          <input type="date" id="selected-date-input" onchange="onDateChanged(this.value)" aria-label="Selected attendance date" class="cp-mono cp-num text-xs font-bold bg-transparent text-[#182026] px-2 py-1 border-none cursor-pointer">
          <button type="button" onclick="navigateDate(1)" class="w-9 h-9 min-h-[38px] rounded-lg hover:bg-white text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center text-xs cursor-pointer" title="Next Day" aria-label="Next Day">
            <i class="fa-solid fa-chevron-right"></i>
          </button>
        </div>

        <button type="button" onclick="setTodayDate()" id="btn-today-pill" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[38px] !px-3.5 text-xs">
          Today
        </button>

        <span id="selected-date-label" class="cp-num text-xs font-bold text-[#4B5563] pl-1 hidden sm:inline">
          Loading date...
        </span>
      </div>

      <!-- Month Selector (Hidden unless in Monthly Sheet view) -->
      <div id="month-controls-group" class="hidden flex-wrap items-center gap-2">
        <div class="flex items-center bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-1">
          <button type="button" onclick="navigateMonth(-1)" class="w-9 h-9 min-h-[38px] rounded-lg hover:bg-white text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center text-xs cursor-pointer" title="Previous Month" aria-label="Previous Month">
            <i class="fa-solid fa-chevron-left"></i>
          </button>
          <input type="month" id="selected-month-input" onchange="onMonthChanged(this.value)" aria-label="Selected attendance month" class="cp-mono cp-num text-xs font-bold bg-transparent text-[#182026] px-2.5 py-1 border-none cursor-pointer">
          <button type="button" onclick="navigateMonth(1)" class="w-9 h-9 min-h-[38px] rounded-lg hover:bg-white text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center text-xs cursor-pointer" title="Next Month" aria-label="Next Month">
            <i class="fa-solid fa-chevron-right"></i>
          </button>
        </div>

        <button type="button" onclick="setCurrentMonth()" class="cp-btn !min-h-[44px] sm:!min-h-[38px] !px-3.5 text-xs bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] hover:bg-[#F9DDD4]">
          This Month
        </button>
      </div>

      <!-- Search Input -->
      <div class="relative flex-1 max-w-md">
        <label for="filter-search" class="sr-only">Search staff by name, code, role, or phone</label>
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
        <input
          type="text"
          id="filter-search"
          oninput="debounceFilter()"
          placeholder="Search staff by name, code, role, or phone..."
          class="cp-input !pl-10 !pr-10 !min-h-[44px] bg-[#FAF7F2] focus:bg-white text-xs sm:text-sm font-semibold">
        <button type="button" onclick="clearSearch()" id="btn-clear-search" aria-label="Clear search" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-[#4B5563] hover:text-[#182026] text-xs w-7 h-7 flex items-center justify-center rounded-lg hover:bg-[#F2ECE1] transition cursor-pointer">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
    </div>

    <!-- Row 2: Secondary Filters & Category Selectors -->
    <div class="pt-3 border-t border-[#E2D9CC] flex flex-wrap items-center justify-between gap-2.5">
      <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2 w-full md:w-auto">
        <!-- Department Filter -->
        <select id="filter-department" onchange="applyFilters()" aria-label="Filter by department" class="cp-input !w-full sm:!w-auto !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 bg-[#FAF7F2] focus:bg-white text-xs font-bold">
          <option value="All">All Departments</option>
          <option value="Nursing">Nursing</option>
          <option value="Pharmacy">Pharmacy</option>
          <option value="Laboratory">Laboratory</option>
          <option value="Reception">Reception</option>
          <option value="Radiology">Radiology</option>
          <option value="Administration">Administration</option>
          <option value="Emergency">Emergency</option>
          <option value="Maintenance">Maintenance</option>
          <option value="Security">Security</option>
          <option value="General Medicine">General Medicine</option>
        </select>

        <!-- Shift Filter -->
        <select id="filter-shift" onchange="applyFilters()" aria-label="Filter by shift" class="cp-input !w-full sm:!w-auto !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 bg-[#FAF7F2] focus:bg-white text-xs font-bold">
          <option value="All">All Shifts</option>
          <option value="Morning">Morning</option>
          <option value="Evening">Evening</option>
          <option value="Night">Night</option>
          <option value="General">General</option>
        </select>

        <!-- Attendance Filter (Visible on Roster tab) -->
        <select id="filter-attendance" onchange="applyFilters()" aria-label="Filter by attendance status" class="cp-input !w-full sm:!w-auto !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 bg-[#FAF7F2] focus:bg-white text-xs font-bold">
          <option value="All">All Statuses</option>
          <option value="Present">Present</option>
          <option value="Late">Late</option>
          <option value="Half Day">Half Day</option>
          <option value="Absent">Absent</option>
          <option value="On Leave">On Leave</option>
          <option value="Unmarked">Unmarked</option>
        </select>
      </div>

      <div class="text-xs font-bold text-[#4B5563] flex items-center gap-1.5">
        <span id="active-filter-indicator" class="hidden cp-pill text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
          Filter Active
        </span>
      </div>
    </div>
  </section>

  <!-- ================= TAB 1: DAILY ATTENDANCE ROSTER ================= -->
  <div id="section-roster" class="space-y-3">
    <!-- Section Title & Roster Counter -->
    <div class="flex items-center justify-between px-1">
      <div class="flex items-center gap-2">
        <h2 class="font-extrabold text-[#182026] text-sm sm:text-base">Daily Attendance</h2>
        <span id="roster-badge-count" class="cp-pill cp-num text-xs bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">0 staff</span>
      </div>
      <span class="text-xs font-medium text-[#5C6470] hidden sm:inline">Tap [P], [L], [H], [A], or [V] to immediately record attendance</span>
    </div>

    <!-- Responsive Mobile Cards View (Visible on Small Screens < 768px) -->
    <div id="roster-cards-container" class="md:hidden space-y-3" aria-live="polite">
      <div class="cp-card p-4 space-y-3">
        <div class="flex items-center gap-3">
          <div class="cp-skel w-11 h-11 rounded-xl shrink-0"></div>
          <div class="flex-1 space-y-2">
            <div class="cp-skel h-4 w-2/3"></div>
            <div class="cp-skel h-3 w-1/2"></div>
          </div>
        </div>
        <div class="cp-skel h-10 w-full rounded-xl"></div>
        <div class="grid grid-cols-5 gap-1.5">
          <div class="cp-skel h-11 rounded-xl"></div>
          <div class="cp-skel h-11 rounded-xl"></div>
          <div class="cp-skel h-11 rounded-xl"></div>
          <div class="cp-skel h-11 rounded-xl"></div>
          <div class="cp-skel h-11 rounded-xl"></div>
        </div>
      </div>
      <div class="cp-card p-4 space-y-3">
        <div class="flex items-center gap-3">
          <div class="cp-skel w-11 h-11 rounded-xl shrink-0"></div>
          <div class="flex-1 space-y-2">
            <div class="cp-skel h-4 w-1/2"></div>
            <div class="cp-skel h-3 w-2/5"></div>
          </div>
        </div>
        <div class="cp-skel h-10 w-full rounded-xl"></div>
      </div>
    </div>

    <!-- High-Density Table Container (Desktop & Tablet >= 768px) -->
    <div class="hidden md:block cp-card overflow-hidden">
      <div class="overflow-x-auto custom-scrollbar">
        <table class="w-full text-left text-xs">
          <thead class="bg-[#FAF7F2] text-[#182026] uppercase font-extrabold tracking-wider text-[11px] border-b border-[#E2D9CC]">
            <tr>
              <th class="py-3.5 px-4">Staff Member</th>
              <th class="py-3.5 px-4">Department &amp; Role</th>
              <th class="py-3.5 px-4">Shift</th>
              <th class="py-3.5 px-4 text-right">In / Out Time</th>
              <th class="py-3.5 px-4 text-right">Hours</th>
              <th class="py-3.5 px-4 text-center">Mark Attendance</th>
              <th class="py-3.5 px-4">Notes / Remarks</th>
              <th class="py-3.5 px-4 text-right">Actions</th>
            </tr>
          </thead>
          <tbody id="roster-table-body" class="divide-y divide-[#E2D9CC] font-medium">
            <tr>
              <td colspan="8" class="p-4">
                <div class="space-y-2.5">
                  <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-2.5 w-1/4"></div></div><div class="cp-skel h-7 w-40 rounded-lg"></div></div>
                  <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-2/5"></div><div class="cp-skel h-2.5 w-1/3"></div></div><div class="cp-skel h-7 w-40 rounded-lg"></div></div>
                  <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-2.5 w-1/5"></div></div><div class="cp-skel h-7 w-40 rounded-lg"></div></div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ================= TAB 2: STAFF DIRECTORY ================= -->
  <div id="section-directory" class="hidden space-y-4">
    <div class="flex items-center justify-between px-1">
      <div>
        <h2 class="font-extrabold text-[#182026] text-sm sm:text-base flex items-center gap-2">
          <span>Hospital Staff Registry</span>
          <span id="directory-badge-count" class="cp-pill cp-num text-xs bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]">0 Total</span>
        </h2>
      </div>

      <!-- Layout Switcher (Grid vs Table) -->
      <div class="bg-[#FAF7F2] p-1 rounded-xl flex items-center border border-[#E2D9CC] text-xs font-bold shrink-0">
        <button type="button" onclick="setDirectoryLayout('grid')" id="btn-dir-grid" class="px-3 py-1.5 min-h-[38px] rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-1.5 cursor-pointer" title="Employee ID Cards View">
          <i class="fa-solid fa-id-badge text-xs text-[#A8432A]"></i> <span class="hidden sm:inline text-xs">I-Cards</span>
        </button>
        <button type="button" onclick="setDirectoryLayout('table')" id="btn-dir-table" class="px-3 py-1.5 min-h-[38px] rounded-lg border border-transparent text-[#4B5563] hover:text-[#182026] transition flex items-center gap-1.5 cursor-pointer" title="Dense Table View">
          <i class="fa-solid fa-list text-xs"></i> <span class="hidden sm:inline text-xs">Table</span>
        </button>
      </div>
    </div>

    <!-- Grid Container (Employee ID Cards) -->
    <div id="directory-grid-view" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 2xl:grid-cols-4 gap-5 sm:gap-6">
      <div class="cp-card p-5 space-y-4">
        <div class="flex items-center gap-3">
          <div class="cp-skel w-14 h-14 rounded-2xl shrink-0"></div>
          <div class="flex-1 space-y-2"><div class="cp-skel h-4 w-2/3"></div><div class="cp-skel h-3 w-1/2"></div></div>
        </div>
        <div class="cp-skel h-24 w-full rounded-xl"></div>
        <div class="cp-skel h-10 w-full rounded-xl"></div>
      </div>
      <div class="cp-card p-5 space-y-4">
        <div class="flex items-center gap-3">
          <div class="cp-skel w-14 h-14 rounded-2xl shrink-0"></div>
          <div class="flex-1 space-y-2"><div class="cp-skel h-4 w-3/4"></div><div class="cp-skel h-3 w-1/2"></div></div>
        </div>
        <div class="cp-skel h-24 w-full rounded-xl"></div>
        <div class="cp-skel h-10 w-full rounded-xl"></div>
      </div>
    </div>

    <!-- Dense Table Container (Desktop table >= 768px + Mobile single-column fallback < 768px) -->
    <div id="directory-table-view" class="hidden space-y-3">
      <div class="hidden md:block cp-card overflow-hidden">
        <div class="overflow-x-auto custom-scrollbar">
          <table class="w-full text-left text-xs">
            <thead class="bg-[#FAF7F2] text-[#182026] uppercase font-extrabold tracking-wider text-[11px] border-b border-[#E2D9CC]">
              <tr>
                <th class="py-3.5 px-4">Staff Member</th>
                <th class="py-3.5 px-4">Role &amp; Dept</th>
                <th class="py-3.5 px-4">Shift</th>
                <th class="py-3.5 px-4 text-right">Contact</th>
                <th class="py-3.5 px-4">User Portal Login</th>
                <th class="py-3.5 px-4 text-right">Salary</th>
                <th class="py-3.5 px-4 text-right">Joining Date</th>
                <th class="py-3.5 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody id="directory-table-body" class="divide-y divide-[#E2D9CC] font-medium">
              <tr>
                <td colspan="8" class="p-4">
                  <div class="space-y-2.5">
                    <div class="cp-skel-row"><div class="cp-skel w-8 h-8 rounded-lg shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-2.5 w-1/4"></div></div><div class="cp-skel h-7 w-28 rounded-lg"></div></div>
                    <div class="cp-skel-row"><div class="cp-skel w-8 h-8 rounded-lg shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-2/5"></div><div class="cp-skel h-2.5 w-1/3"></div></div><div class="cp-skel h-7 w-28 rounded-lg"></div></div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Mobile Staff Directory Cards (< 768px) -->
      <div id="directory-table-mobile-cards" class="md:hidden space-y-3"></div>
    </div>
  </div>

  <!-- ================= TAB 3: MONTHLY ATTENDANCE MATRIX SHEET ================= -->
  <div id="section-monthly" class="hidden cp-card overflow-hidden">
    <div class="p-4 sm:p-5 border-b border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-[#FAF7F2]">
      <div>
        <h2 class="font-extrabold text-[#182026] text-sm sm:text-base flex items-center gap-2">
          <span>Monthly Attendance Matrix</span>
          <span id="monthly-sheet-badge" class="cp-pill cp-mono cp-num text-xs bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">Month</span>
        </h2>
        <p class="text-xs text-[#4B5563] mt-0.5 font-medium">Hospital-wide day-by-day attendance heatmap with working hour aggregates.</p>
      </div>

      <div class="flex items-center gap-2.5">
        <button type="button" onclick="exportMonthlyCSV()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3.5 text-xs">
          <i class="fa-solid fa-file-excel text-[#0F6B58]"></i>
          <span>Download Month Sheet</span>
        </button>
      </div>
    </div>

    <!-- Mobile Monthly Summary Cards (< 768px) -->
    <div id="monthly-mobile-cards" class="md:hidden p-3.5 space-y-3">
      <div class="cp-card p-4 space-y-2.5">
        <div class="cp-skel h-4 w-1/2"></div>
        <div class="cp-skel h-3 w-1/3"></div>
        <div class="grid grid-cols-5 gap-1.5 pt-1">
          <div class="cp-skel h-10 rounded-lg"></div>
          <div class="cp-skel h-10 rounded-lg"></div>
          <div class="cp-skel h-10 rounded-lg"></div>
          <div class="cp-skel h-10 rounded-lg"></div>
          <div class="cp-skel h-10 rounded-lg"></div>
        </div>
      </div>
    </div>

    <!-- Matrix Table Container (>= 768px) -->
    <div class="hidden md:block overflow-x-auto custom-scrollbar max-h-[70vh]">
      <table class="w-full text-left text-xs border-collapse">
        <thead id="monthly-table-header" class="bg-[#FAF7F2] text-[#182026] font-extrabold text-[11px] sticky top-0 z-20 border-b border-[#E2D9CC]">
          <!-- Injected via JS -->
        </thead>
        <tbody id="monthly-table-body" class="divide-y divide-[#E2D9CC]">
          <tr>
            <td colspan="36" class="p-4">
              <div class="space-y-2.5">
                <div class="cp-skel-row"><div class="cp-skel w-7 h-7 rounded-md shrink-0"></div><div class="flex-1"><div class="cp-skel h-3.5 w-1/3"></div></div><div class="cp-skel h-6 w-48 rounded-md"></div></div>
                <div class="cp-skel-row"><div class="cp-skel w-7 h-7 rounded-md shrink-0"></div><div class="flex-1"><div class="cp-skel h-3.5 w-2/5"></div></div><div class="cp-skel h-6 w-48 rounded-md"></div></div>
                <div class="cp-skel-row"><div class="cp-skel w-7 h-7 rounded-md shrink-0"></div><div class="flex-1"><div class="cp-skel h-3.5 w-1/4"></div></div><div class="cp-skel h-6 w-48 rounded-md"></div></div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ================= VIEW 3B: STAFF PORTAL, ACTIVE USERS & ACTIVITY LOG ================= -->
  <div id="section-portal" class="hidden space-y-5">

    <!-- Portal Summary KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
      <div class="cp-card p-4 flex items-center justify-between gap-3">
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-[#5C6470]">Portal Accounts</div>
          <div class="flex items-baseline gap-1.5 mt-1">
            <span id="portal-kpi-enabled" class="text-2xl font-extrabold text-[#182026] cp-num">0</span>
            <span class="text-xs font-semibold text-[#5C6470] cp-num">/ <span id="portal-kpi-total">0</span> staff</span>
          </div>
        </div>
        <div class="w-10 h-10 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center shrink-0">
          <i class="fa-solid fa-door-open"></i>
        </div>
      </div>

      <div class="cp-card p-4 flex items-center justify-between gap-3">
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-[#5C6470]">Active Portal Users</div>
          <div class="text-2xl font-extrabold text-[#0F6B58] cp-num mt-1" id="portal-kpi-active">0</div>
        </div>
        <div class="w-10 h-10 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center shrink-0">
          <i class="fa-solid fa-user-check"></i>
        </div>
      </div>

      <div class="cp-card p-4 flex items-center justify-between gap-3">
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-[#5C6470]">Checked-In Today</div>
          <div class="text-2xl font-extrabold text-[#182026] cp-num mt-1" id="portal-kpi-checkedin">0</div>
        </div>
        <div class="w-10 h-10 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center shrink-0">
          <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
      </div>

      <div class="cp-card p-4 flex items-center justify-between gap-3">
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-[#5C6470]">Blocked / Suspended</div>
          <div class="text-2xl font-extrabold text-[#C81E1E] cp-num mt-1" id="portal-kpi-blocked">0</div>
        </div>
        <div class="w-10 h-10 rounded-2xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center shrink-0">
          <i class="fa-solid fa-user-lock"></i>
        </div>
      </div>
    </div>

    <!-- Staff Portal Access & Active Directory Card -->
    <div class="cp-card overflow-hidden">
      <div class="p-4 sm:p-5 border-b border-[#E2D9CC] bg-[#FAF7F2] space-y-3.5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-base font-extrabold text-[#182026]">Staff Portal Access &amp; Active Accounts</h2>
            <p class="text-xs text-[#5C6470]">Inspect portal logins, active status, today&apos;s attendance check-ins, and revoke sessions in real time.</p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="loadPortalOverview(); loadPortalActivity();" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs">
              <i class="fa-solid fa-arrows-rotate"></i><span>Refresh</span>
            </button>
            <button type="button" onclick="forceLogoutAllPortalStaff()" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs text-[#C81E1E]">
              <i class="fa-solid fa-right-from-bracket"></i><span>Sign Out All Staff</span>
            </button>
          </div>
        </div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter portal accounts">
            <button type="button" id="portal-filter-all" onclick="setPortalFilter('all')" class="portal-filter-chip px-3 py-1.5 rounded-xl text-xs font-bold bg-[#182026] text-white border border-[#182026] cursor-pointer">All Staff</button>
            <button type="button" id="portal-filter-enabled" onclick="setPortalFilter('enabled')" class="portal-filter-chip px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] cursor-pointer">Portal Enabled</button>
            <button type="button" id="portal-filter-active" onclick="setPortalFilter('active')" class="portal-filter-chip px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] cursor-pointer">Active Only</button>
            <button type="button" id="portal-filter-checkedin" onclick="setPortalFilter('checkedin')" class="portal-filter-chip px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] cursor-pointer">Checked-In Today</button>
            <button type="button" id="portal-filter-blocked" onclick="setPortalFilter('blocked')" class="portal-filter-chip px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] cursor-pointer">Blocked / Suspended</button>
          </div>
          <div class="relative w-full lg:w-72">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs"></i>
            <input type="text" id="portal-search-input" oninput="renderPortalRoster()" placeholder="Search name, @username, code..." class="cp-input !min-h-[38px] !py-1.5 !pl-8 !text-xs">
          </div>
        </div>
      </div>

      <!-- Desktop Portal Users Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-[#FAF7F2] text-[#4B5563] uppercase text-[10px] font-extrabold border-b border-[#E2D9CC]">
            <tr>
              <th class="px-4 py-3">Staff Member</th>
              <th class="px-4 py-3">Portal Login &amp; Session</th>
              <th class="px-4 py-3">Portal Status &amp; Today</th>
              <th class="px-4 py-3">RBAC &amp; Last Activity</th>
              <th class="px-4 py-3 text-right">Portal Controls</th>
            </tr>
          </thead>
          <tbody id="portal-users-tbody" class="divide-y divide-[#EFE9DF]"></tbody>
        </table>
      </div>

      <!-- Mobile Portal Users Cards -->
      <div id="portal-users-mobile" class="md:hidden divide-y divide-[#EFE9DF]"></div>
    </div>

    <!-- All-Staff Operational & Portal Activity Feed -->
    <div id="portal-activity-card" class="cp-card overflow-hidden">
      <div class="p-4 sm:p-5 border-b border-[#E2D9CC] bg-[#FAF7F2] space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h2 class="text-base font-extrabold text-[#182026]">All-Staff Portal &amp; Operational Activity</h2>
              <span id="portal-activity-count" class="cp-pill bg-white border border-[#E2D9CC] text-[#182026] text-[10px] cp-num">0 events</span>
              <button type="button" id="portal-activity-selected-pill" onclick="filterActivityByStaff(0)" class="hidden cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[10px] font-bold cursor-pointer">
                <span id="portal-activity-selected-label">Filtered Staff</span>
                <i class="fa-solid fa-xmark ml-1"></i>
              </button>
            </div>
            <p class="text-xs text-[#5C6470] mt-0.5">Chronological stream of staff logins, RBAC edits, medical file uploads/downloads, and attendance punches.</p>
          </div>
          <button type="button" onclick="loadPortalActivity()" class="cp-btn cp-btn-secondary !min-h-[34px] !text-xs">
            <i class="fa-solid fa-rotate"></i><span>Refresh Feed</span>
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
          <select id="portal-activity-staff-filter" onchange="onPortalActivityStaffChanged()" aria-label="Filter activity by staff member" class="cp-input !min-h-[38px] !py-1.5 !text-xs font-semibold">
            <option value="0">All Staff Members</option>
          </select>
          <select id="portal-activity-source" onchange="loadPortalActivity()" aria-label="Filter activity by category" class="cp-input !min-h-[38px] !py-1.5 !text-xs font-semibold">
            <option value="all">All Activity Sources</option>
            <option value="security">Logins &amp; Security</option>
            <option value="permissions">Role &amp; Portal Access Changes</option>
            <option value="files">Medical File Actions</option>
            <option value="attendance">Attendance &amp; Biometric Punches</option>
          </select>
          <div class="relative">
            <i class="fa-solid fa-filter absolute left-3 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs"></i>
            <input type="text" id="portal-activity-search" oninput="debouncedPortalActivitySearch()" placeholder="Search event, IP, patient, file..." class="cp-input !min-h-[38px] !py-1.5 !pl-8 !text-xs">
          </div>
        </div>
      </div>

      <div id="portal-activity-feed" class="divide-y divide-[#EFE9DF] max-h-[540px] overflow-y-auto"></div>
    </div>

  </div>

  <!-- ================= VIEW 4: RBAC PERMISSIONS MATRIX ================= -->
  <div id="section-permissions" class="hidden cp-card overflow-hidden">
    <div class="p-4 sm:p-5 border-b border-[#E2D9CC] flex flex-wrap items-center justify-between gap-3 bg-[#FAF7F2]">
      <div>
        <h2 class="text-base font-extrabold text-[#182026]">Staff Credentials &amp; 11-Key Access Matrix</h2>
        <p class="text-xs text-[#5C6470]">Manage portal login credentials, status blocks, and role capability presets in one place.</p>
      </div>
      <button type="button" onclick="switchView('portal')" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs"><i class="fa-solid fa-door-open text-[#A8432A]"></i><span>Portal &amp; Activity</span></button>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#FAF7F2] text-[#4B5563] uppercase text-[10px] font-extrabold border-b border-[#E2D9CC]">
          <tr>
            <th class="px-4 py-3">Staff Member</th>
            <th class="px-4 py-3">Portal Login</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3">Active Permissions</th>
            <th class="px-4 py-3 text-right">Configure</th>
          </tr>
        </thead>
        <tbody id="staff-permissions-tbody" class="divide-y divide-[#EFE9DF]"></tbody>
      </table>
    </div>
  </div>

  <!-- ================= VIEW 5: BIOMETRIC FACE ENROLLMENT LAB ================= -->
  <div id="section-biometrics" class="hidden cp-card p-5 sm:p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2D9CC] pb-3.5">
      <div>
        <h2 class="text-base font-extrabold text-[#182026]">Employee Facial Biometrics Console</h2>
        <p class="text-xs text-[#5C6470]">Enroll or re-capture 128-point facial descriptors used by the Selfie Attendance &amp; Kiosk terminals.</p>
      </div>
      <a href="face_attendance.php" class="cp-btn cp-btn-ink !min-h-[38px] !text-xs"><i class="fa-solid fa-user-check text-[#F2C9BE]"></i><span>Open Live Attendance Kiosk</span></a>
    </div>
    <div id="staff-biometrics-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5"></div>
  </div>

</div>

<!-- ================= MODAL: ADD / EDIT STAFF MEMBER ================= -->
<div id="modal-staff-form" class="hidden fixed inset-0 z-[120] flex items-center justify-center p-3 sm:p-5 bg-[#182026]/60 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="staff-modal-title">
  <div class="cp-card max-w-3xl w-full max-h-[92vh] flex flex-col p-0 relative my-auto bg-white shadow-2xl border border-[#E2D9CC] rounded-2xl overflow-hidden">

    <!-- Modal Header -->
    <div class="p-4 sm:p-5 border-b border-[#E2D9CC] flex items-center justify-between bg-[#FAF7F2] shrink-0">
      <div class="flex items-center gap-3">
        <div id="staff-modal-icon-bg" class="w-11 h-11 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center text-lg font-bold shadow-xs shrink-0">
          <i class="fa-solid fa-user-plus"></i>
        </div>
        <div>
          <h3 id="staff-modal-title" class="text-base sm:text-lg font-extrabold text-[#182026] leading-tight">Add New Staff Member</h3>
          <p class="text-xs text-[#4B5563] font-medium">Register employee profile and portal access.</p>
        </div>
      </div>
      <button onclick="closeStaffModal()" type="button" aria-label="Close staff modal" class="text-[#4B5563] hover:text-[#182026] hover:bg-[#F2ECE1] transition w-10 h-10 rounded-full bg-white border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <!-- Modal Form Body -->
    <form id="staff-form" onsubmit="handleStaffSubmit(event)" class="flex flex-col flex-1 overflow-hidden">
      <input type="hidden" id="staff-id" value="0">

      <div class="p-4 sm:p-6 overflow-y-auto space-y-5 flex-1">

        <!-- Section 1: Personal Information -->
        <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC]">
          <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-3 flex items-center gap-1.5">
            <i class="fa-solid fa-user text-[#A8432A]"></i> Personal Details
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label for="staff-first-name" class="block text-xs font-bold text-[#182026] mb-1">First Name *</label>
              <input type="text" id="staff-first-name" required placeholder="e.g. Ananya" class="cp-input !min-h-[42px] text-xs font-semibold">
            </div>
            <div>
              <label for="staff-last-name" class="block text-xs font-bold text-[#182026] mb-1">Last Name *</label>
              <input type="text" id="staff-last-name" required placeholder="e.g. Sharma" class="cp-input !min-h-[42px] text-xs font-semibold">
            </div>
            <div>
              <label for="staff-code" class="block text-xs font-bold text-[#182026] mb-1">Staff ID Code</label>
              <input type="text" id="staff-code" placeholder="Auto-assigned on save" class="cp-input cp-mono cp-num !min-h-[42px] text-xs font-bold">
            </div>

            <div>
              <label for="staff-gender" class="block text-xs font-bold text-[#182026] mb-1">Gender</label>
              <select id="staff-gender" class="cp-input !min-h-[42px] text-xs font-semibold">
                <option value="Female">Female</option>
                <option value="Male">Male</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div>
              <label for="staff-dob" class="block text-xs font-bold text-[#182026] mb-1">Date of Birth</label>
              <input type="date" id="staff-dob" class="cp-input cp-mono cp-num !min-h-[42px] text-xs font-semibold">
            </div>
            <div>
              <label for="staff-blood-group" class="block text-xs font-bold text-[#182026] mb-1">Blood Group</label>
              <select id="staff-blood-group" class="cp-input !min-h-[42px] text-xs font-semibold">
                <option value="">Select Blood Group</option>
                <option value="A+">A+</option>
                <option value="A-">A-</option>
                <option value="B+">B+</option>
                <option value="B-">B-</option>
                <option value="O+">O+</option>
                <option value="O-">O-</option>
                <option value="AB+">AB+</option>
                <option value="AB-">AB-</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Section 2: Hospital Employment -->
        <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC]">
          <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-3 flex items-center gap-1.5">
            <i class="fa-solid fa-hospital-user text-[#0F6B58]"></i> Role &amp; Department Assignment
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label for="staff-role" class="block text-xs font-bold text-[#182026] mb-1">Role / Job Title *</label>
              <input type="text" id="staff-role" required list="staff-roles-list" placeholder="e.g. Senior Nurse" class="cp-input !min-h-[42px] text-xs font-semibold">
              <datalist id="staff-roles-list">
                <option value="Senior Staff Nurse"></option>
                <option value="Ward Nurse"></option>
                <option value="Head Pharmacist"></option>
                <option value="Assistant Pharmacist"></option>
                <option value="Chief Medical Lab Technician"></option>
                <option value="Lab Technician"></option>
                <option value="Front Desk Officer / Receptionist"></option>
                <option value="Radiology Technician"></option>
                <option value="Housekeeping Supervisor"></option>
                <option value="Chief Security Officer"></option>
                <option value="Resident Medical Officer (RMO)"></option>
                <option value="Billing &amp; TPA Executive"></option>
                <option value="Ward Boy / Attendant"></option>
              </datalist>
            </div>

            <div>
              <label for="staff-department" class="block text-xs font-bold text-[#182026] mb-1">Department *</label>
              <select id="staff-department" required class="cp-input !min-h-[42px] text-xs font-semibold">
                <option value="Nursing">Nursing</option>
                <option value="Pharmacy">Pharmacy</option>
                <option value="Laboratory">Laboratory</option>
                <option value="Reception">Reception</option>
                <option value="Radiology">Radiology</option>
                <option value="Administration">Administration</option>
                <option value="Emergency">Emergency</option>
                <option value="Maintenance">Maintenance</option>
                <option value="Security">Security</option>
                <option value="General Medicine">General Medicine</option>
              </select>
            </div>

            <div>
              <label for="staff-shift" class="block text-xs font-bold text-[#182026] mb-1">Assigned Shift *</label>
              <select id="staff-shift" class="cp-input !min-h-[42px] text-xs font-semibold">
                <option value="Morning (08:00 - 16:00)">Morning (08:00 - 16:00)</option>
                <option value="Evening (14:00 - 22:00)">Evening (14:00 - 22:00)</option>
                <option value="Night (22:00 - 08:00)">Night (22:00 - 08:00)</option>
                <option value="General (09:00 - 18:00)">General (09:00 - 18:00)</option>
              </select>
            </div>

            <div>
              <label for="staff-joining-date" class="block text-xs font-bold text-[#182026] mb-1">Joining Date</label>
              <input type="date" id="staff-joining-date" class="cp-input cp-mono cp-num !min-h-[42px] text-xs font-semibold">
            </div>

            <div>
              <label for="staff-salary" class="block text-xs font-bold text-[#182026] mb-1">Monthly Salary (₹)</label>
              <input type="number" id="staff-salary" step="500" placeholder="e.g. 45000" class="cp-input cp-mono cp-num !min-h-[42px] text-xs font-semibold">
            </div>

            <div>
              <label for="staff-status" class="block text-xs font-bold text-[#182026] mb-1">Employment Status</label>
              <select id="staff-status" class="cp-input !min-h-[42px] text-xs font-semibold">
                <option value="Active">Active</option>
                <option value="On Leave">On Leave</option>
                <option value="Inactive">Inactive</option>
              </select>
            </div>

            <div class="sm:col-span-3">
              <label for="staff-qualification" class="block text-xs font-bold text-[#182026] mb-1">Educational Qualifications / Certifications</label>
              <input type="text" id="staff-qualification" placeholder="e.g. B.Sc Nursing, Critical Care Certification" class="cp-input !min-h-[42px] text-xs font-medium">
            </div>
          </div>
        </div>

        <!-- Section 3: Contact & Address -->
        <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC]">
          <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-3 flex items-center gap-1.5">
            <i class="fa-solid fa-address-book text-[#A8432A]"></i> Contact &amp; Address
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label for="staff-phone" class="block text-xs font-bold text-[#182026] mb-1">Phone Number</label>
              <input type="tel" id="staff-phone" placeholder="e.g. +91 98201 12345" class="cp-input cp-mono cp-num !min-h-[42px] text-xs font-semibold">
            </div>
            <div>
              <label for="staff-email" class="block text-xs font-bold text-[#182026] mb-1">Email Address</label>
              <input type="email" id="staff-email" placeholder="e.g. mary.joseph@carepulse.org" class="cp-input !min-h-[42px] text-xs font-semibold">
            </div>
            <div>
              <label for="staff-emergency" class="block text-xs font-bold text-[#182026] mb-1">Emergency Contact</label>
              <input type="text" id="staff-emergency" placeholder="e.g. +91 98201 54321 (Spouse)" class="cp-input cp-num !min-h-[42px] text-xs font-semibold">
            </div>
            <div class="sm:col-span-3">
              <label for="staff-address" class="block text-xs font-bold text-[#182026] mb-1">Residential Address</label>
              <input type="text" id="staff-address" placeholder="e.g. Flat 402, Palm Heights, Medical Enclave" class="cp-input !min-h-[42px] text-xs font-medium">
            </div>
          </div>
        </div>

        <!-- Section 4: System User Account (Portal Login) -->
        <div class="bg-[#FAF7F2] p-4 sm:p-5 rounded-2xl border border-[#E2D9CC]">
          <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center text-sm font-bold shrink-0">
                <i class="fa-solid fa-key"></i>
              </div>
              <div>
                <h4 class="font-extrabold text-[#182026] text-sm">Portal User Login Access</h4>
                <p class="text-[11px] text-[#4B5563]">Allow this staff member to sign in to the hospital system.</p>
              </div>
            </div>
            <!-- Toggle Checkbox -->
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
              <input type="checkbox" id="staff-is-user" onchange="toggleUserAccountFields(this.checked)" class="sr-only peer">
              <div class="w-11 h-6 bg-[#CBBFA9] rounded-full peer peer-focus-visible:ring-2 peer-focus-visible:ring-[#A8432A] peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-[#CBBFA9] after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#0F6B58]"></div>
            </label>
          </div>

          <!-- Conditional User Account Credentials Fields -->
          <div id="user-account-fields" class="hidden mt-4 pt-4 border-t border-[#E2D9CC] grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="staff-username" class="block text-xs font-bold text-[#182026] mb-1">Username *</label>
              <div class="relative">
                <i class="fa-solid fa-at absolute left-3 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                <input type="text" id="staff-username" placeholder="e.g. nurse.mary" class="cp-input cp-mono !pl-8 !min-h-[42px] text-xs font-bold">
              </div>
              <p class="text-[10px] text-[#5C6470] mt-1">Unique login username</p>
            </div>

            <div>
              <label for="staff-password" class="block text-xs font-bold text-[#182026] mb-1">
                <span id="staff-pwd-label">Password *</span>
                <span id="staff-pwd-hint" class="text-[10px] text-[#5C6470] font-normal hidden">(leave blank to keep current)</span>
              </label>
              <div class="relative">
                <i class="fa-solid fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                <input type="password" id="staff-password" placeholder="Enter secure password" class="cp-input !pl-8 !pr-10 !min-h-[42px] text-xs font-medium">
                <button type="button" onclick="togglePasswordVisibility('staff-password')" aria-label="Toggle password visibility" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#5C6470] hover:text-[#182026] text-xs w-7 h-7 flex items-center justify-center rounded-lg cursor-pointer">
                  <i class="fa-regular fa-eye"></i>
                </button>
              </div>
              <p class="text-[10px] text-[#5C6470] mt-1">Minimum 6 characters recommended</p>
            </div>
          </div>
        </div>

        <!-- Section 5: Smart AI Face Biometrics Profile -->
        <div class="bg-[#FAF7F2] p-4 sm:p-5 rounded-2xl border border-[#E2D9CC]">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
              <div id="form-face-avatar-wrap" class="w-12 h-12 rounded-2xl overflow-hidden border border-[#F2C9BE] bg-[#FCEEE9] flex items-center justify-center text-[#A8432A] shrink-0">
                <img id="form-face-avatar-img" src="" class="w-full h-full object-cover hidden" alt="Staff Face Photo">
                <i id="form-face-avatar-icon" class="fa-solid fa-user-check text-xl"></i>
              </div>
              <div>
                <div class="flex items-center gap-2 flex-wrap">
                  <h4 class="font-extrabold text-[#182026] text-sm">Smart AI Face Biometrics</h4>
                  <span id="form-face-status-badge" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#4B5563] border border-[#E2D9CC]">Pending</span>
                </div>
                <p class="text-[11px] text-[#4B5563] mt-0.5" id="form-face-hint">Capture and store staff face photo for instant camera attendance.</p>
              </div>
            </div>
            <button type="button" onclick="triggerFaceEnrollFromForm()" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[38px] !px-4 text-xs shrink-0">
              <i class="fa-solid fa-camera"></i>
              <span id="form-face-btn-text">Enroll / Update Face</span>
            </button>
          </div>
        </div>

      </div>

      <!-- Modal Footer -->
      <div class="p-4 sm:p-5 border-t border-[#E2D9CC] flex items-center justify-end gap-2 bg-[#FAF7F2] shrink-0">
        <button type="button" onclick="closeStaffModal()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 text-xs">
          Cancel
        </button>
        <button type="submit" id="btn-save-staff" class="cp-btn cp-btn-primary !min-h-[44px] !px-6 text-xs">
          <i class="fa-solid fa-floppy-disk"></i>
          <span>Save Staff Member</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ================= MODAL: STAFF PROFILE DOSSIER & HISTORY ================= -->
<div id="modal-staff-dossier" class="hidden fixed inset-0 z-[120] flex items-center justify-center p-3 sm:p-6 bg-[#182026]/60 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="dossier-name">
  <div class="cp-card max-w-4xl w-full p-5 sm:p-7 relative my-6 max-h-[94vh] overflow-y-auto flex flex-col justify-between shadow-2xl border border-[#E2D9CC] bg-white rounded-2xl">
    <button type="button" onclick="closeDossierModal()" aria-label="Close staff dossier" class="absolute top-5 right-5 text-[#4B5563] hover:text-[#182026] transition w-10 h-10 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="space-y-6">
      <!-- Profile Header Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#E2D9CC] pr-12 sm:pr-0">
        <div class="flex items-center gap-4">
          <div id="dossier-avatar-wrap" class="w-16 h-16 rounded-2xl overflow-hidden relative border-2 border-[#F2C9BE] shrink-0 bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-2xl font-extrabold">
            <img id="dossier-avatar-img" src="" class="w-full h-full object-cover hidden" alt="Staff Profile Image">
            <span id="dossier-avatar">ST</span>
          </div>
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h3 id="dossier-name" class="text-xl sm:text-2xl font-extrabold text-[#182026]">Staff Full Name</h3>
              <span id="dossier-code" class="text-xs cp-mono cp-num font-bold bg-[#FAF7F2] text-[#182026] px-2.5 py-0.5 rounded-lg border border-[#E2D9CC]">--</span>
              <span id="dossier-status-pill" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Active</span>
              <span id="dossier-face-badge" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] flex items-center gap-1"><i class="fa-solid fa-user-check text-[#0F6B58]"></i> AI Face Enrolled</span>
            </div>
            <p id="dossier-subheading" class="text-xs text-[#4B5563] font-medium mt-0.5">Role &bull; Department</p>
            <div id="dossier-user-tag" class="mt-1.5">
              <!-- User login badge if enabled -->
            </div>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap sm:pr-12">
          <?php if ($isAiEnabled): ?>
          <button type="button" id="btn-dossier-face" onclick="openFaceEnrollModal(activeDossierStaffId)" class="cp-btn cp-btn-secondary !min-h-[42px] !px-3.5 text-xs">
            <i class="fa-solid fa-user-check text-[#0F6B58]"></i> <span id="dossier-face-btn-text">AI Face Biometrics</span>
          </button>
          <?php endif; ?>
          <button type="button" id="btn-dossier-edit" onclick="editStaffFromDossier()" class="cp-btn cp-btn-primary !min-h-[42px] !px-4 text-xs">
            <i class="fa-solid fa-user-pen"></i> Edit Profile
          </button>
        </div>
      </div>

      <!-- Quick Metrics Strip -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-[#FAF7F2] rounded-xl p-3.5 border border-[#E2D9CC]">
          <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Monthly Attendance</span>
          <div class="mt-1 flex items-baseline gap-1">
            <span id="dossier-stat-rate" class="cp-num text-xl font-extrabold text-[#A8432A]">0%</span>
            <span class="text-[10px] text-[#5C6470]">rate</span>
          </div>
        </div>
        <div class="bg-[#E7F5F1] rounded-xl p-3.5 border border-[#A7DFD2]">
          <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Days Present</span>
          <div class="mt-1 flex items-baseline gap-1">
            <span id="dossier-stat-present" class="cp-num text-xl font-extrabold text-[#0F6B58]">0</span>
            <span id="dossier-stat-late" class="cp-num text-[10px] text-[#0F6B58] font-semibold">+0 late</span>
          </div>
        </div>
        <div class="bg-[#FEE2E2]/70 rounded-xl p-3.5 border border-[#FCA5A5]">
          <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#C81E1E]">Days Absent</span>
          <div class="mt-1 flex items-baseline gap-1">
            <span id="dossier-stat-absent" class="cp-num text-xl font-extrabold text-[#C81E1E]">0</span>
            <span id="dossier-stat-leave" class="cp-num text-[10px] text-[#C81E1E] font-semibold">+0 leave</span>
          </div>
        </div>
        <div class="bg-[#FAF7F2] rounded-xl p-3.5 border border-[#E2D9CC]">
          <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Total Hours</span>
          <div class="mt-1 flex items-baseline gap-1">
            <span id="dossier-stat-hours" class="cp-num text-xl font-extrabold text-[#182026]">0</span>
            <span class="text-[10px] text-[#4B5563] font-medium">hrs this month</span>
          </div>
        </div>
      </div>

      <?php if ($isAiEnabled): ?>
      <!-- Smart AI Face Attendance Biometrics Card -->
      <div class="bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC] p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="flex items-center gap-3.5">
            <div id="dossier-face-preview-wrap" class="w-16 h-16 rounded-2xl overflow-hidden border border-[#F2C9BE] bg-[#FCEEE9] flex items-center justify-center text-[#A8432A] shrink-0">
              <img id="dossier-face-photo" src="" class="w-full h-full object-cover hidden" alt="Saved Face Photo">
              <i id="dossier-face-placeholder-icon" class="fa-solid fa-user-check text-2xl"></i>
            </div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h4 class="text-sm font-extrabold text-[#182026]">Smart AI Face Attendance Biometrics</h4>
                <span id="dossier-face-status-pill" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">AI Face Active</span>
              </div>
              <p id="dossier-face-desc" class="text-xs text-[#4B5563] mt-0.5">Face biometric profile registered &amp; ready for high-speed AI camera attendance.</p>
              <div class="flex items-center gap-3 text-[11px] font-semibold text-[#4B5563] mt-1.5 flex-wrap">
                <span class="inline-flex items-center gap-1"><i class="fa-solid fa-shield-halved text-[#A8432A]"></i> 128-D Vector</span>
                <span class="inline-flex items-center gap-1"><i class="fa-solid fa-bolt text-[#B45309]"></i> Instant 0.3s Scan</span>
                <span class="inline-flex items-center gap-1"><i class="fa-solid fa-circle-check text-[#0F6B58]"></i> Auto Punch Enabled</span>
              </div>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <button type="button" onclick="openFaceEnrollModal(activeDossierStaffId)" class="cp-btn cp-btn-primary !min-h-[42px] !px-4 text-xs">
              <i class="fa-solid fa-camera"></i>
              <span id="dossier-face-action-text">Re-Capture Face</span>
            </button>
            <a href="face_attendance.php" class="cp-btn cp-btn-secondary !min-h-[42px] !px-3.5 text-xs" title="Open Face Kiosk to Test Punch">
              <i class="fa-solid fa-play text-[#0F6B58]"></i>
              <span>Test Punch</span>
            </a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Employee Details Grid -->
      <div class="bg-white rounded-2xl border border-[#E2D9CC] p-4">
        <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-3 flex items-center gap-1.5">
          <i class="fa-solid fa-id-card text-[#A8432A]"></i> Full Employee Bio
        </h4>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-y-3 gap-x-4 text-xs">
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Phone:</span>
            <span id="dossier-phone" class="cp-mono cp-num font-bold text-[#182026]">-</span>
          </div>
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Email:</span>
            <span id="dossier-email" class="font-bold text-[#182026] truncate block">-</span>
          </div>
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Assigned Shift:</span>
            <span id="dossier-shift" class="font-bold text-[#182026]">-</span>
          </div>
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Joining Date:</span>
            <span id="dossier-joining" class="cp-mono cp-num font-bold text-[#182026]">-</span>
          </div>
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Blood Group:</span>
            <span id="dossier-blood" class="font-bold text-[#182026]">-</span>
          </div>
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Salary:</span>
            <span id="dossier-salary" class="cp-mono cp-num font-bold text-[#182026]">-</span>
          </div>
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Emergency Contact:</span>
            <span id="dossier-emergency" class="cp-num font-bold text-[#182026]">-</span>
          </div>
          <div>
            <span class="text-[#5C6470] font-semibold text-[11px] block">Portal User Login:</span>
            <span id="dossier-user-login" class="cp-mono font-bold text-[#182026]">-</span>
          </div>
          <div class="col-span-2 sm:col-span-4">
            <span class="text-[#5C6470] font-semibold text-[11px] block">Qualifications:</span>
            <span id="dossier-qualification" class="font-medium text-[#4B5563]">-</span>
          </div>
          <div class="col-span-2 sm:col-span-4">
            <span class="text-[#5C6470] font-semibold text-[11px] block">Residential Address:</span>
            <span id="dossier-address" class="font-medium text-[#4B5563]">-</span>
          </div>
        </div>
      </div>

      <!-- 30-Day Attendance History -->
      <div>
        <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-3 flex items-center justify-between">
          <span class="flex items-center gap-1.5"><i class="fa-solid fa-clock-rotate-left text-[#A8432A]"></i> Recent 30-Day Attendance Log</span>
          <span class="text-[11px] font-medium text-[#5C6470]">Chronological history</span>
        </h4>
        <!-- Mobile Log Cards (< 768px) -->
        <div id="dossier-history-mobile" class="md:hidden space-y-2 max-h-64 overflow-y-auto"></div>
        <!-- Desktop Log Table (>= 768px) -->
        <div class="hidden md:block max-h-60 overflow-y-auto custom-scrollbar border border-[#E2D9CC] rounded-xl">
          <table class="w-full text-left text-xs">
            <thead class="bg-[#FAF7F2] text-[#182026] font-extrabold sticky top-0 text-[11px] border-b border-[#E2D9CC]">
              <tr>
                <th class="py-2.5 px-3">Date</th>
                <th class="py-2.5 px-3">Status</th>
                <th class="py-2.5 px-3 text-right">In / Out</th>
                <th class="py-2.5 px-3 text-right">Hours</th>
                <th class="py-2.5 px-3">Remarks</th>
                <th class="py-2.5 px-3 text-right">Marked By</th>
              </tr>
            </thead>
            <tbody id="dossier-history-body" class="divide-y divide-[#E2D9CC] font-medium">
              <!-- Injected via JS -->
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ================= MODAL: EDIT ATTENDANCE RECORD ================= -->
<div id="modal-attendance-edit" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-4 bg-[#182026]/60 overflow-y-auto" role="dialog" aria-modal="true" aria-label="Edit Attendance Record">
  <div class="cp-card max-w-md w-full p-5 sm:p-6 relative my-6 shadow-2xl border border-[#E2D9CC] bg-white rounded-2xl">
    <button type="button" onclick="closeAttendanceEditModal()" aria-label="Close attendance editor" class="absolute top-4 right-4 text-[#4B5563] hover:text-[#182026] transition w-9 h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <form id="attendance-edit-form" onsubmit="handleAttendanceEditSubmit(event)" class="space-y-4">
      <input type="hidden" id="edit-att-staff-id" value="0">
      <input type="hidden" id="edit-att-date" value="">

      <div class="flex items-center gap-3 pb-3 border-b border-[#E2D9CC] pr-8">
        <div class="w-10 h-10 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-sm font-bold shrink-0">
          <i class="fa-regular fa-clock"></i>
        </div>
        <div>
          <h3 class="text-base font-extrabold text-[#182026]">Attendance Details</h3>
          <p id="edit-att-subtitle" class="cp-num text-xs text-[#4B5563]">Staff Member &bull; Date</p>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-[#182026] mb-1.5">Attendance Status *</label>
        <div class="grid grid-cols-3 gap-2">
          <label class="cursor-pointer">
            <input type="radio" name="att_status_radio" value="Present" class="sr-only peer">
            <div class="min-h-[44px] flex items-center justify-center py-2 px-2 text-center rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] text-xs font-bold text-[#182026] peer-checked:bg-[#0F6B58] peer-checked:text-white peer-checked:border-[#0F6B58] transition">
              Present
            </div>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="att_status_radio" value="Late" class="sr-only peer">
            <div class="min-h-[44px] flex items-center justify-center py-2 px-2 text-center rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] text-xs font-bold text-[#182026] peer-checked:bg-[#B45309] peer-checked:text-white peer-checked:border-[#B45309] transition">
              Late
            </div>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="att_status_radio" value="Half Day" class="sr-only peer">
            <div class="min-h-[44px] flex items-center justify-center py-2 px-2 text-center rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] text-xs font-bold text-[#182026] peer-checked:bg-[#1D4ED8] peer-checked:text-white peer-checked:border-[#1D4ED8] transition">
              Half Day
            </div>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="att_status_radio" value="Absent" class="sr-only peer">
            <div class="min-h-[44px] flex items-center justify-center py-2 px-2 text-center rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] text-xs font-bold text-[#182026] peer-checked:bg-[#C81E1E] peer-checked:text-white peer-checked:border-[#C81E1E] transition">
              Absent
            </div>
          </label>
          <label class="cursor-pointer">
            <input type="radio" name="att_status_radio" value="On Leave" class="sr-only peer">
            <div class="min-h-[44px] flex items-center justify-center py-2 px-2 text-center rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] text-xs font-bold text-[#182026] peer-checked:bg-[#182026] peer-checked:text-white peer-checked:border-[#182026] transition">
              On Leave
            </div>
          </label>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3" id="att-times-container">
        <div>
          <label for="edit-att-check-in" class="block text-xs font-bold text-[#182026] mb-1">Check-In Time</label>
          <input type="time" id="edit-att-check-in" class="cp-input cp-mono cp-num !min-h-[42px] text-xs font-semibold">
        </div>
        <div>
          <label for="edit-att-check-out" class="block text-xs font-bold text-[#182026] mb-1">Check-Out Time</label>
          <input type="time" id="edit-att-check-out" class="cp-input cp-mono cp-num !min-h-[42px] text-xs font-semibold">
        </div>
      </div>

      <div>
        <label for="edit-att-notes" class="block text-xs font-bold text-[#182026] mb-1">Remarks / Reason</label>
        <textarea id="edit-att-notes" rows="2" placeholder="e.g. On-time duty, approved sick leave, delayed..." class="cp-input !min-h-[70px] text-xs font-medium resize-none"></textarea>
      </div>

      <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#E2D9CC]">
        <button type="button" onclick="closeAttendanceEditModal()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 text-xs">
          Cancel
        </button>
        <button type="submit" id="btn-save-attendance-record" class="cp-btn cp-btn-primary !min-h-[44px] !px-5 text-xs">
          <i class="fa-solid fa-check"></i>
          <span>Save Attendance</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ================= MODAL: SMART AI FACE ENROLLMENT ================= -->
<div id="modal-face-enroll" class="hidden fixed inset-0 z-[140] flex items-center justify-center p-3 sm:p-5 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-label="Smart AI Face Enrollment">
  <div class="cp-card max-w-xl w-full p-5 sm:p-6 relative my-6 shadow-2xl border border-[#E2D9CC] bg-white rounded-3xl overflow-hidden flex flex-col justify-between">
    <!-- Header -->
    <div class="flex items-center justify-between pb-3.5 border-b border-[#E2D9CC]">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-lg font-bold shrink-0">
          <i class="fa-solid fa-user-check"></i>
        </div>
        <div>
          <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Smart AI Face Enrollment</h3>
          <p class="text-[11px] sm:text-xs text-[#4B5563]">Capture &amp; save employee face biometric profile for smart camera attendance.</p>
        </div>
      </div>
      <button type="button" onclick="closeFaceEnrollModal()" aria-label="Close face enrollment modal" class="w-9 h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer">
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <!-- Staff Selector / Target Staff Card -->
    <div class="mt-4 p-3.5 bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC]">
      <div class="flex items-center gap-3">
        <div id="enroll-staff-avatar-wrap" class="w-12 h-12 rounded-2xl overflow-hidden bg-[#FCEEE9] text-[#A8432A] font-extrabold flex items-center justify-center text-sm shrink-0 border border-[#F2C9BE]">
          <img id="enroll-staff-avatar-img" src="" class="w-full h-full object-cover hidden" alt="Staff Profile">
          <span id="enroll-staff-avatar-initials">ST</span>
        </div>
        <div class="min-w-0 flex-1">
          <div class="flex items-center justify-between gap-2">
            <h4 id="enroll-staff-name" class="font-extrabold text-[#182026] text-sm truncate">Select Staff Member</h4>
            <span id="enroll-staff-status-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-[#4B5563] border border-[#E2D9CC]">Pending</span>
          </div>
          <div class="flex items-center gap-2 text-xs text-[#4B5563] mt-0.5 flex-wrap">
            <span id="enroll-staff-code" class="cp-mono cp-num font-bold text-[#182026]">--</span>
            <span>&bull;</span>
            <span id="enroll-staff-dept" class="truncate">Department</span>
            <span>&bull;</span>
            <span id="enroll-staff-role" class="truncate font-semibold text-[#182026]">Role</span>
          </div>
        </div>
      </div>
      <!-- If opened generically (staffId == 0), provide a dropdown to pick staff -->
      <div id="enroll-staff-select-container" class="hidden mt-3 pt-3 border-t border-[#E2D9CC]">
        <label for="enroll-staff-select" class="block text-[11px] font-bold text-[#4B5563] uppercase tracking-wider mb-1">Select Employee to Enroll</label>
        <select id="enroll-staff-select" onchange="onEnrollStaffSelected(this.value)" class="cp-input !min-h-[42px] text-xs font-semibold">
          <option value="">-- Choose Staff Member --</option>
        </select>
      </div>
    </div>

    <!-- Camera Viewport & Live Face Box -->
    <div class="mt-4 relative bg-[#0F1418] rounded-2xl overflow-hidden aspect-[4/3] sm:aspect-[16/11] border border-[#182026] flex items-center justify-center">
      <video id="enroll-video" autoplay playsinline muted class="w-full h-full object-cover transform scale-x-[-1]"></video>
      <canvas id="enroll-canvas" class="absolute inset-0 w-full h-full pointer-events-none transform scale-x-[-1]"></canvas>

      <!-- Corner HUD Target Reticle -->
      <div class="absolute inset-0 pointer-events-none p-4 sm:p-6 flex items-center justify-center">
        <div id="enroll-scan-box" class="w-48 h-56 sm:w-56 sm:h-64 border-2 border-dashed border-white/40 rounded-3xl transition-colors duration-200 flex items-center justify-center relative">
          <!-- Top Left Corner -->
          <div class="absolute -top-1 -left-1 w-5 h-5 border-t-4 border-l-4 border-[#A8432A] rounded-tl-xl"></div>
          <!-- Top Right Corner -->
          <div class="absolute -top-1 -right-1 w-5 h-5 border-t-4 border-r-4 border-[#A8432A] rounded-tr-xl"></div>
          <!-- Bottom Left Corner -->
          <div class="absolute -bottom-1 -left-1 w-5 h-5 border-b-4 border-l-4 border-[#A8432A] rounded-bl-xl"></div>
          <!-- Bottom Right Corner -->
          <div class="absolute -bottom-1 -right-1 w-5 h-5 border-b-4 border-r-4 border-[#A8432A] rounded-br-xl"></div>
        </div>
      </div>

      <!-- Live Floating Status Badge -->
      <div class="absolute top-3 inset-x-3 flex items-center justify-between pointer-events-none">
        <div id="enroll-camera-badge" class="px-3 py-1 rounded-full bg-[#182026]/90 text-white text-[11px] font-bold flex items-center gap-1.5 border border-white/15">
          <span class="w-2 h-2 rounded-full bg-[#FCD34D]"></span>
          <span id="enroll-camera-badge-text">Starting Camera...</span>
        </div>
        <button type="button" onclick="switchEnrollCamera()" class="pointer-events-auto px-3 py-1.5 rounded-full bg-[#182026]/90 hover:bg-[#182026] text-white text-[11px] font-bold flex items-center gap-1.5 border border-white/15 transition cursor-pointer">
          <i class="fa-solid fa-camera-rotate"></i>
          <span>Switch</span>
        </button>
      </div>

      <!-- Bottom Hint Overlay -->
      <div class="absolute bottom-3 inset-x-4 text-center pointer-events-none">
        <div id="enroll-hint-badge" class="inline-block px-3.5 py-1.5 rounded-full bg-[#182026]/90 text-white text-xs font-semibold border border-white/15 shadow-lg">
          Please look straight at the camera with clear lighting
        </div>
      </div>

      <!-- Snapshot Preview Overlay (shown after capture) -->
      <div id="enroll-preview-overlay" class="hidden absolute inset-0 bg-[#182026]/95 flex flex-col items-center justify-center p-4 z-20">
        <img id="enroll-preview-img" src="" class="w-36 h-36 sm:w-44 sm:h-44 rounded-2xl object-cover border-4 border-[#0F6B58] shadow-xl mb-2 bg-[#0F1418]" alt="Captured Face Snapshot">
        <div class="text-white text-sm font-bold flex items-center gap-2">
          <i class="fa-solid fa-circle-check text-[#A7DFD2]"></i> Face Snapshot Captured
        </div>
        <p class="text-[#CBBFA9] text-xs mt-1 text-center max-w-xs">128-D Biometric vector successfully computed from camera frame.</p>
        <div class="flex items-center gap-2 mt-4">
          <button type="button" onclick="retakeEnrollSnapshot()" class="cp-btn cp-btn-secondary !min-h-[42px] !px-4 text-xs">
            <i class="fa-solid fa-arrow-rotate-left"></i> Retake
          </button>
          <button type="button" id="btn-save-enroll-captured" onclick="saveCapturedFace()" class="cp-btn cp-btn-pine !min-h-[42px] !px-5 text-xs">
            <i class="fa-solid fa-floppy-disk"></i> Save to Profile
          </button>
        </div>
      </div>
    </div>

    <!-- Action Buttons Footer -->
    <div class="mt-4 pt-3.5 border-t border-[#E2D9CC] flex flex-wrap items-center justify-between gap-2.5">
      <div class="flex items-center gap-2">
        <button type="button" id="btn-delete-face" onclick="deleteCurrentStaffFace()" class="hidden cp-btn !min-h-[44px] !px-3.5 border-[#FCA5A5] bg-[#FEE2E2]/60 hover:bg-[#FEE2E2] text-[#C81E1E] text-xs">
          <i class="fa-regular fa-trash-can"></i>
          <span>Delete Biometrics</span>
        </button>
      </div>

      <div class="flex items-center gap-2 ml-auto">
        <button type="button" onclick="closeFaceEnrollModal()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 text-xs">
          Close
        </button>
        <button type="button" id="btn-capture-face" onclick="captureAndProcessFace()" disabled class="cp-btn !min-h-[44px] !px-6 bg-[#EAE2D6] text-[#5C6470] cursor-not-allowed text-xs">
          <i class="fa-solid fa-camera"></i>
          <span id="btn-capture-face-text">Align Face to Capture</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ================= JAVASCRIPT LOGIC ================= -->
<script src="js/face-api.min.js"></script>
<script>
  // System Environment Mode Flag
  const isAiModeEnabled = <?php echo $isAiEnabled ? 'true' : 'false'; ?>;

  // App State
  let currentView = 'roster'; // 'roster', 'directory', 'monthly'
  let directoryLayout = 'grid'; // 'grid', 'table'
  let selectedDate = new Date().toISOString().split('T')[0];
  let selectedMonth = selectedDate.substring(0, 7);
  let staffList = [];
  let filterTimer = null;
  let activeDossierStaffId = 0;
  let monthlyData = null;
  let hasLoadedStaffOnce = false;

  // Initialize on page load
  document.addEventListener('DOMContentLoaded', () => {
    // Set date input to today
    document.getElementById('selected-date-input').value = selectedDate;
    document.getElementById('selected-month-input').value = selectedMonth;
    updateDateDisplay();

    // Initial Load
    fetchDailySummary();
    const urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab && ['roster', 'directory', 'monthly', 'portal', 'permissions', 'biometrics'].includes(urlTab)) {
      switchView(urlTab);
    } else {
      fetchStaffList();
    }

    // Close tools menu on outside click
    document.addEventListener('click', (e) => {
      const container = document.getElementById('tools-dropdown-container');
      if (container && !container.contains(e.target)) {
        document.getElementById('tools-menu').classList.add('hidden');
      }
    });

    // React to radio changes in edit attendance modal
    const radios = document.querySelectorAll('input[name="att_status_radio"]');
    radios.forEach(r => {
      r.addEventListener('change', () => {
        const val = r.value;
        const timeBox = document.getElementById('att-times-container');
        if (val === 'Absent' || val === 'On Leave') {
          timeBox.classList.add('opacity-40', 'pointer-events-none');
        } else {
          timeBox.classList.remove('opacity-40', 'pointer-events-none');
        }
      });
    });
  });

  function toggleToolsMenu() {
    const menu = document.getElementById('tools-menu');
    menu.classList.toggle('hidden');
  }

  let portalStaffList = [];
  let portalFilterMode = 'all';
  let portalActivityTimer = null;

  function portalEscJs(str) {
    return String(str || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\r?\n/g, ' ');
  }

  // Switch Active View
  function switchView(view) {
    currentView = view;

    const btnRoster = document.getElementById('btn-view-roster');
    const btnDir = document.getElementById('btn-view-directory');
    const btnMonth = document.getElementById('btn-view-monthly');
    const btnPortal = document.getElementById('btn-view-portal');
    const btnPerms = document.getElementById('btn-view-permissions');
    const btnBio = document.getElementById('btn-view-biometrics');

    const secRoster = document.getElementById('section-roster');
    const secDir = document.getElementById('section-directory');
    const secMonth = document.getElementById('section-monthly');
    const secPortal = document.getElementById('section-portal');
    const secPerms = document.getElementById('section-permissions');
    const secBio = document.getElementById('section-biometrics');

    const mainFilterBar = document.getElementById('staff-main-filter-bar');
    const dateGroup = document.getElementById('date-controls-group');
    const monthGroup = document.getElementById('month-controls-group');
    const attFilter = document.getElementById('filter-attendance');

    const activeClass = 'px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-2 cursor-pointer';
    const inactiveClass = 'px-3.5 sm:px-4 py-2 min-h-[44px] sm:min-h-[38px] rounded-xl border border-transparent text-[#4B5563] hover:text-[#182026] font-bold transition flex items-center gap-2 cursor-pointer';

    [btnRoster, btnDir, btnMonth, btnPortal, btnPerms, btnBio].forEach(b => {
      if (!b) return;
      b.className = inactiveClass;
      const ico = b.querySelector('i');
      if (ico) ico.classList.replace('text-[#A8432A]', 'text-[#5C6470]');
    });
    const mapBtn = { roster: btnRoster, directory: btnDir, monthly: btnMonth, portal: btnPortal, permissions: btnPerms, biometrics: btnBio }[view];
    if (mapBtn) {
      mapBtn.className = activeClass;
      const ico = mapBtn.querySelector('i');
      if (ico) ico.classList.replace('text-[#5C6470]', 'text-[#A8432A]');
    }

    if (secRoster) secRoster.classList.toggle('hidden', view !== 'roster');
    if (secDir) secDir.classList.toggle('hidden', view !== 'directory');
    if (secMonth) secMonth.classList.toggle('hidden', view !== 'monthly');
    if (secPortal) secPortal.classList.toggle('hidden', view !== 'portal');
    if (secPerms) secPerms.classList.toggle('hidden', view !== 'permissions');
    if (secBio) secBio.classList.toggle('hidden', view !== 'biometrics');

    if (mainFilterBar) {
      mainFilterBar.classList.toggle('hidden', ['portal', 'permissions', 'biometrics'].includes(view));
    }

    if (view === 'monthly') {
      dateGroup.classList.add('hidden');
      monthGroup.classList.remove('hidden');
      monthGroup.classList.add('flex');
      attFilter.classList.add('hidden');
      fetchMonthlySheet();
    } else if (view === 'portal') {
      dateGroup.classList.add('hidden');
      monthGroup.classList.add('hidden');
      attFilter.classList.add('hidden');
      loadPortalOverview();
      loadPortalActivity();
    } else if (view === 'permissions') {
      dateGroup.classList.add('hidden');
      monthGroup.classList.add('hidden');
      attFilter.classList.add('hidden');
      loadPermissionsMatrix();
    } else if (view === 'biometrics') {
      dateGroup.classList.add('hidden');
      monthGroup.classList.add('hidden');
      attFilter.classList.add('hidden');
      loadBiometricsRoster();
    } else {
      dateGroup.classList.remove('hidden');
      monthGroup.classList.add('hidden');
      monthGroup.classList.remove('flex');
      attFilter.classList.toggle('hidden', view === 'directory');
      fetchStaffList();
    }
  }

  function setPortalFilter(mode) {
    portalFilterMode = mode || 'all';
    document.querySelectorAll('.portal-filter-chip').forEach(btn => {
      btn.className = 'portal-filter-chip px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-[#4B5563] border border-[#E2D9CC] hover:text-[#182026] cursor-pointer';
    });
    const activeBtn = document.getElementById(`portal-filter-${portalFilterMode}`);
    if (activeBtn) {
      activeBtn.className = 'portal-filter-chip px-3 py-1.5 rounded-xl text-xs font-bold bg-[#182026] text-white border border-[#182026] cursor-pointer';
    }
    renderPortalRoster();
  }

  async function loadPortalOverview() {
    const tbody = document.getElementById('portal-users-tbody');
    const mobileWrap = document.getElementById('portal-users-mobile');
    if (tbody) {
      tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-[#5C6470]">Loading staff portal overview...</td></tr>';
    }
    try {
      const res = await fetch('api/permissions.php?action=get_portal_overview');
      const json = await res.json();
      if (!res.ok || json.status !== 'success') {
        throw new Error(json.message || 'Failed to load staff portal overview.');
      }
      portalStaffList = Array.isArray(json.data) ? json.data : [];
      const sum = json.summary || {};

      const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v ?? 0; };
      setTxt('portal-kpi-enabled', sum.portal_enabled || 0);
      setTxt('portal-kpi-total', sum.total_staff || portalStaffList.length);
      setTxt('portal-kpi-active', sum.portal_active || 0);
      setTxt('portal-kpi-checkedin', sum.checked_in_today || 0);
      setTxt('portal-kpi-blocked', sum.portal_blocked || 0);

      const staffSel = document.getElementById('portal-activity-staff-filter');
      if (staffSel) {
        const prevVal = staffSel.value || '0';
        const opts = ['<option value="0">All Staff Members</option>'];
        portalStaffList.forEach(s => {
          const full = `${s.first_name || ''} ${s.last_name || ''}`.trim() || ('Staff #' + s.id);
          const tag = s.username ? ` (@${s.username})` : (s.staff_code ? ` (${s.staff_code})` : '');
          opts.push(`<option value="${s.id}">${escapeHtml(full + tag)}</option>`);
        });
        staffSel.innerHTML = opts.join('');
        staffSel.value = Array.from(staffSel.options).some(o => o.value === prevVal) ? prevVal : '0';
      }

      renderPortalRoster();
    } catch (err) {
      console.error(err);
      if (tbody) tbody.innerHTML = `<tr><td colspan="5" class="px-4 py-8 text-center text-[#C81E1E]">${escapeHtml(err.message || 'Could not load staff portal directory.')}</td></tr>`;
      if (mobileWrap) mobileWrap.innerHTML = `<div class="p-4 text-center text-xs text-[#C81E1E]">${escapeHtml(err.message || 'Could not load staff portal directory.')}</div>`;
    }
  }

  function formatPortalTime(dtStr) {
    if (!dtStr) return 'No recent activity';
    const d = new Date(String(dtStr).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(dtStr);
    return d.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
  }

  function renderPortalRoster() {
    const tbody = document.getElementById('portal-users-tbody');
    const mobileWrap = document.getElementById('portal-users-mobile');
    const q = (document.getElementById('portal-search-input')?.value || '').trim().toLowerCase();

    const filtered = portalStaffList.filter(s => {
      const isUser = Number(s.is_user) === 1;
      const acct = s.account_status || 'Active';
      const checkedIn = Boolean(s.today_check_in) || ['Present', 'Late', 'Half Day'].includes(s.today_att_status || '');
      if (portalFilterMode === 'enabled' && !isUser) return false;
      if (portalFilterMode === 'active' && (!isUser || acct !== 'Active' || s.status === 'Inactive')) return false;
      if (portalFilterMode === 'checkedin' && !checkedIn) return false;
      if (portalFilterMode === 'blocked' && acct === 'Active') return false;

      if (q) {
        const hay = `${s.first_name || ''} ${s.last_name || ''} ${s.username || ''} ${s.staff_code || ''} ${s.role || ''} ${s.department || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    if (!filtered.length) {
      if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-[#5C6470]">No staff members match the active portal filter.</td></tr>';
      if (mobileWrap) mobileWrap.innerHTML = '<div class="p-6 text-center text-xs text-[#5C6470]">No staff members match the active portal filter.</div>';
      return;
    }

    const rowHtml = [];
    const cardHtml = [];

    filtered.forEach(s => {
      const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim() || ('Staff #' + s.id);
      const code = s.staff_code || ('STF-' + s.id);
      const jsName = portalEscJs(fullName);
      const jsCode = portalEscJs(code);
      const isUser = Number(s.is_user) === 1;
      const acct = s.account_status || 'Active';
      const nextStatus = acct === 'Active' ? 'Blocked' : 'Active';

      const initials = (((s.first_name || '')[0] || '') + ((s.last_name || '')[0] || '')).toUpperCase() || 'ST';
      const avatarEl = s.avatar
        ? `<img src="${escapeHtml(s.avatar)}" alt="${escapeHtml(fullName)}" class="w-9 h-9 rounded-xl object-cover border border-[#E2D9CC] shrink-0">`
        : `<div class="w-9 h-9 rounded-xl bg-[#182026] text-white text-xs font-extrabold flex items-center justify-center shrink-0">${escapeHtml(initials)}</div>`;

      const acctBadgeClass = acct === 'Active'
        ? 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]'
        : (acct === 'Suspended' ? 'bg-[#FEF3C7] text-[#B45309] border-[#FCD34D]' : 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]');

      const attText = s.today_att_status
        ? `${escapeHtml(s.today_att_status)}${s.today_check_in ? ' (' + escapeHtml(s.today_check_in.slice(0, 5)) + (s.today_check_out ? '–' + escapeHtml(s.today_check_out.slice(0, 5)) : '') + ')' : ''}`
        : 'No check-in today';

      const loginBlock = isUser
        ? `<div class="flex items-center gap-1.5 flex-wrap">
             <span class="cp-mono font-bold text-[#182026]">@${escapeHtml(s.username || 'unassigned')}</span>
             <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">Enabled</span>
           </div>
           <div class="text-[10px] text-[#5C6470] mt-0.5 cp-num">
             Session v${Number(s.session_version || 1)}${s.plain_password ? ' &bull; Pwd: <span class="cp-mono font-bold text-[#182026]">' + escapeHtml(s.plain_password) + '</span>' : ''}
           </div>`
        : `<span class="cp-pill bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC] text-[10px]">Portal Disabled</span>`;

      const lastEv = s.last_activity_event
        ? `${escapeHtml(String(s.last_activity_event).replace(/_/g, ' '))} &bull; ${escapeHtml(formatPortalTime(s.last_activity_at))}`
        : 'No recorded portal activity';

      rowHtml.push(`
        <tr class="hover:bg-[#FAF7F2] transition">
          <td class="px-4 py-3">
            <div class="flex items-center gap-2.5">
              ${avatarEl}
              <div>
                <button type="button" onclick="openStaffDossier(${s.id})" class="font-extrabold text-[#182026] hover:text-[#A8432A] text-left cursor-pointer">${escapeHtml(fullName)}</button>
                <div class="text-[11px] text-[#5C6470]">${escapeHtml(code)} &bull; ${escapeHtml(s.role || 'Staff')} &bull; ${escapeHtml(s.department || 'General')}</div>
              </div>
            </div>
          </td>
          <td class="px-4 py-3">${loginBlock}</td>
          <td class="px-4 py-3">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span class="cp-pill border text-[10px] ${acctBadgeClass}">${escapeHtml(acct)}</span>
              ${s.has_face ? '<span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-[10px]"><i class="fa-solid fa-face-viewfinder text-[#0F6B58] mr-1"></i>Face ID</span>' : ''}
            </div>
            <div class="text-[10px] text-[#5C6470] mt-1">${attText}</div>
          </td>
          <td class="px-4 py-3">
            <div class="flex items-center gap-1.5">
              <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[10px] cp-num">${Number(s.active_perm_count || 0)}/11 RBAC</span>
              <span class="cp-pill bg-white border border-[#E2D9CC] text-[#4B5563] text-[10px] cp-num">${Number(s.activity_count || 0)} events</span>
            </div>
            <div class="text-[10px] text-[#5C6470] mt-1">${lastEv}</div>
          </td>
          <td class="px-4 py-3 text-right">
            <div class="inline-flex items-center gap-1.5 flex-wrap justify-end">
              <button type="button" onclick="openPermissionsModal(${s.id}, '${jsName}', '${jsCode}')" class="cp-btn cp-btn-secondary !min-h-[32px] !px-2.5 !text-[11px]">
                <i class="fa-solid fa-sliders text-[#A8432A]"></i><span>Access</span>
              </button>
              <button type="button" onclick="togglePortalAccountStatus(${s.id}, '${nextStatus}')" class="cp-btn cp-btn-secondary !min-h-[32px] !px-2.5 !text-[11px] ${acct === 'Active' ? 'text-[#C81E1E]' : 'text-[#0F6B58]'}" title="${acct === 'Active' ? 'Block Portal Access' : 'Activate Portal Access'}">
                <i class="fa-solid ${acct === 'Active' ? 'fa-ban' : 'fa-circle-check'}"></i><span>${acct === 'Active' ? 'Block' : 'Activate'}</span>
              </button>
              ${isUser ? `<button type="button" onclick="forceLogoutPortalStaff(${s.id}, '${jsName}')" class="cp-btn cp-btn-secondary !min-h-[32px] !px-2.5 !text-[11px]" title="Force Sign Out Session"><i class="fa-solid fa-right-from-bracket text-[#5C6470]"></i></button>` : ''}
              <button type="button" onclick="filterActivityByStaff(${s.id})" class="cp-btn cp-btn-ink !min-h-[32px] !px-2.5 !text-[11px]" title="View Staff Activity">
                <i class="fa-solid fa-clock-rotate-left"></i><span>Logs</span>
              </button>
            </div>
          </td>
        </tr>
      `);

      cardHtml.push(`
        <div class="p-4 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
              ${avatarEl}
              <div>
                <div class="font-extrabold text-sm text-[#182026]">${escapeHtml(fullName)}</div>
                <div class="text-[11px] text-[#5C6470]">${escapeHtml(code)} &bull; ${escapeHtml(s.role || 'Staff')}</div>
              </div>
            </div>
            <span class="cp-pill border text-[10px] ${acctBadgeClass}">${escapeHtml(acct)}</span>
          </div>
          <div class="text-xs flex flex-wrap items-center justify-between gap-2 bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC]">
            <div>${loginBlock}</div>
            <div class="text-[10px] text-[#5C6470]">${Number(s.active_perm_count || 0)}/11 RBAC &bull; ${attText}</div>
          </div>
          <div class="flex flex-wrap gap-1.5">
            <button type="button" onclick="openPermissionsModal(${s.id}, '${jsName}', '${jsCode}')" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs flex-1">Access &amp; RBAC</button>
            <button type="button" onclick="togglePortalAccountStatus(${s.id}, '${nextStatus}')" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs ${acct === 'Active' ? 'text-[#C81E1E]' : 'text-[#0F6B58]'}">${acct === 'Active' ? 'Block' : 'Activate'}</button>
            <button type="button" onclick="filterActivityByStaff(${s.id})" class="cp-btn cp-btn-ink !min-h-[36px] !text-xs">Activity (${Number(s.activity_count || 0)})</button>
          </div>
        </div>
      `);
    });

    if (tbody) tbody.innerHTML = rowHtml.join('');
    if (mobileWrap) mobileWrap.innerHTML = cardHtml.join('');
  }

  async function togglePortalAccountStatus(staffId, nextStatus) {
    try {
      const res = await fetch('api/permissions.php?action=toggle_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ staff_id: staffId, account_status: nextStatus })
      });
      const data = await res.json();
      if (!res.ok || data.status !== 'success') {
        throw new Error(data.message || 'Could not update portal account status.');
      }
      showToast('Status Updated', data.message || `Account set to ${nextStatus}.`, 'success');
      loadPortalOverview();
      loadPortalActivity();
      if (!document.getElementById('section-permissions')?.classList.contains('hidden')) {
        loadPermissionsMatrix();
      }
    } catch (err) {
      console.error(err);
      showToast('Error', err.message || 'Failed to toggle portal status.', 'error');
    }
  }

  async function forceLogoutPortalStaff(staffId, staffName = '') {
    try {
      const res = await fetch('api/permissions.php?action=force_logout_staff', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ staff_id: staffId })
      });
      const data = await res.json();
      if (!res.ok || data.status !== 'success') {
        throw new Error(data.message || 'Could not sign out staff session.');
      }
      showToast('Session Revoked', data.message || `${staffName || 'Staff'} signed out cleanly.`, 'success');
      loadPortalOverview();
      loadPortalActivity();
    } catch (err) {
      console.error(err);
      showToast('Error', err.message || 'Failed to revoke session.', 'error');
    }
  }

  function forceLogoutAllPortalStaff() {
    openConfirmModal(
      'Sign Out All Staff Sessions?',
      'Every active staff portal session in this hospital will be terminated immediately and require re-authentication.',
      '<div class="p-3 bg-[#FEF3C7]/60 border border-[#FCD34D] rounded-xl text-xs text-[#92400E] font-semibold">Primary hospital owner sessions remain signed in; all staff tokens rotate immediately.</div>',
      async () => {
        try {
          const res = await fetch('api/permissions.php?action=force_logout_all_staff', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
          });
          const data = await res.json();
          if (!res.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to revoke staff sessions.');
          }
          closeConfirmModal();
          showToast('Sessions Revoked', data.message || 'All staff sessions invalidated.', 'success');
          loadPortalOverview();
          loadPortalActivity();
        } catch (err) {
          console.error(err);
          showToast('Error', err.message || 'Failed to sign out staff sessions.', 'error');
        }
      },
      'warning'
    );
  }

  function updatePortalActivitySelectedPill() {
    const sel = document.getElementById('portal-activity-staff-filter');
    const pill = document.getElementById('portal-activity-selected-pill');
    const label = document.getElementById('portal-activity-selected-label');
    if (!sel || !pill || !label) return;
    const sid = parseInt(sel.value || '0', 10);
    if (sid > 0) {
      const opt = sel.options[sel.selectedIndex];
      label.textContent = opt ? opt.textContent : `Staff #${sid}`;
      pill.classList.remove('hidden');
    } else {
      pill.classList.add('hidden');
    }
  }

  function onPortalActivityStaffChanged() {
    updatePortalActivitySelectedPill();
    loadPortalActivity();
  }

  function filterActivityByStaff(staffId) {
    const sel = document.getElementById('portal-activity-staff-filter');
    if (sel) sel.value = String(staffId || 0);
    updatePortalActivitySelectedPill();
    loadPortalActivity();
    if (staffId > 0) {
      document.getElementById('portal-activity-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  function openStaffPortalActivity(staffId) {
    switchView('portal');
    setTimeout(() => filterActivityByStaff(staffId), 150);
  }

  function debouncedPortalActivitySearch() {
    clearTimeout(portalActivityTimer);
    portalActivityTimer = setTimeout(() => loadPortalActivity(), 250);
  }

  async function loadPortalActivity() {
    const feed = document.getElementById('portal-activity-feed');
    const countPill = document.getElementById('portal-activity-count');
    if (!feed) return;

    const staffId = parseInt(document.getElementById('portal-activity-staff-filter')?.value || '0', 10);
    const source = document.getElementById('portal-activity-source')?.value || 'all';
    const q = (document.getElementById('portal-activity-search')?.value || '').trim();

    updatePortalActivitySelectedPill();
    feed.innerHTML = '<div class="p-6 text-center text-xs text-[#5C6470]">Loading staff activity feed...</div>';

    try {
      const params = new URLSearchParams({
        action: 'get_portal_activity',
        staff_id: String(staffId),
        source: source,
        q: q,
        limit: '100'
      });
      const res = await fetch(`api/permissions.php?${params.toString()}`);
      const json = await res.json();
      if (!res.ok || json.status !== 'success') {
        throw new Error(json.message || 'Could not retrieve staff portal activity.');
      }

      const items = Array.isArray(json.activities) ? json.activities : [];
      if (countPill) countPill.textContent = `${items.length} event${items.length === 1 ? '' : 's'}`;

      if (!items.length) {
        feed.innerHTML = '<div class="p-8 text-center text-xs text-[#5C6470]">No portal, security, file, or attendance events match the current filters.</div>';
        return;
      }

      const sourceStyle = {
        security: { icon: 'fa-shield-halved', badge: 'bg-[#FEF3C7] text-[#B45309] border-[#FCD34D]', label: 'Security' },
        permissions: { icon: 'fa-user-shield', badge: 'bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]', label: 'Portal / RBAC' },
        files: { icon: 'fa-folder-open', badge: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]', label: 'Medical File' },
        attendance: { icon: 'fa-fingerprint', badge: 'bg-[#FAF7F2] text-[#182026] border-[#E2D9CC]', label: 'Attendance' }
      };

      feed.innerHTML = items.map(ev => {
        const st = sourceStyle[ev.source] || sourceStyle.security;
        const userTag = ev.username ? `@${escapeHtml(ev.username)}` : (ev.staff_code ? escapeHtml(ev.staff_code) : '');
        return `
          <div class="p-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-[#FAF7F2] transition">
            <div class="flex items-start gap-3 min-w-0">
              <div class="w-8 h-8 rounded-xl border ${st.badge} flex items-center justify-center shrink-0 mt-0.5 text-xs">
                <i class="fa-solid ${st.icon}"></i>
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="font-extrabold text-xs text-[#182026]">${escapeHtml(ev.staff_name || ev.actor_display || 'Staff')}</span>
                  ${userTag ? `<span class="cp-mono text-[10px] font-bold text-[#5C6470]">${userTag}</span>` : ''}
                  <span class="cp-pill border text-[10px] ${st.badge}">${st.label}</span>
                  <span class="cp-mono text-[10px] bg-white border border-[#E2D9CC] px-1.5 py-0.5 rounded text-[#182026]">${escapeHtml(ev.event_type || '')}</span>
                </div>
                <div class="text-xs text-[#4B5563] mt-0.5 break-words">
                  ${ev.target ? `<span class="font-bold text-[#182026]">[${escapeHtml(ev.target)}]</span> ` : ''}${escapeHtml(ev.details || '')}
                </div>
              </div>
            </div>
            <div class="sm:text-right shrink-0 pl-11 sm:pl-0">
              <div class="text-[11px] font-bold text-[#182026] cp-num">${escapeHtml(formatPortalTime(ev.created_at))}</div>
              ${ev.ip_address ? `<div class="text-[10px] cp-mono text-[#5C6470]">IP ${escapeHtml(ev.ip_address)}</div>` : ''}
            </div>
          </div>`;
      }).join('');
    } catch (err) {
      console.error(err);
      feed.innerHTML = `<div class="p-6 text-center text-xs text-[#C81E1E]">${escapeHtml(err.message || 'Failed to load activity feed.')}</div>`;
    }
  }

  async function loadPermissionsMatrix() {
    const tbody = document.getElementById('staff-permissions-tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-[#5C6470]">Loading RBAC permission matrix...</td></tr>';
    try {
      const res = await fetch('api/permissions.php?action=get_all_staff_permissions');
      const json = await res.json();
      if (!res.ok || json.status !== 'success') {
        throw new Error(json.message || 'Could not load RBAC permissions.');
      }
      const list = json.data || [];
      tbody.innerHTML = list.map(s => {
        const name = `${s.first_name || ''} ${s.last_name || ''}`.trim() || ('Staff #' + s.id);
        const code = s.staff_code || ('STF-' + s.id);
        const jsName = portalEscJs(name);
        const jsCode = portalEscJs(code);
        const perms = Object.entries(s.permissions || {}).filter(([, v]) => Number(v) === 1).map(([k]) => k.replace('can_', '').replace(/_/g, ' '));
        const acctStatus = s.account_status || 'Active';
        const statusClass = acctStatus === 'Active' ? 'bg-[#E7F5F1] text-[#0F6B58]' : (acctStatus === 'Suspended' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#FEE2E2] text-[#C81E1E]');
        return `<tr class="hover:bg-[#FAF7F2]">
          <td class="px-4 py-3"><div class="font-extrabold text-[#182026]">${escapeHtml(name)}</div><div class="text-[11px] text-[#5C6470]">${escapeHtml(code)} &bull; ${escapeHtml(s.role || '')}</div></td>
          <td class="px-4 py-3 cp-mono">${Number(s.is_user) === 1 && s.username ? escapeHtml(s.username) : '<span class="text-[#5C6470]">No Login</span>'}</td>
          <td class="px-4 py-3"><span class="cp-pill ${statusClass}">${escapeHtml(acctStatus)}</span></td>
          <td class="px-4 py-3"><div class="flex flex-wrap gap-1">${perms.slice(0, 5).map(p => `<span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[10px]">${escapeHtml(p)}</span>`).join('')}${perms.length > 5 ? `<span class="cp-pill bg-[#182026] text-white text-[10px]">+${perms.length - 5}</span>` : (!perms.length ? '<span class="text-[#5C6470]">None</span>' : '')}</div></td>
          <td class="px-4 py-3 text-right">
            <div class="inline-flex items-center gap-1.5">
              <button type="button" onclick="openStaffPortalActivity(${s.id})" class="cp-btn cp-btn-secondary !min-h-[34px] !px-2.5 !text-xs" title="View Activity"><i class="fa-solid fa-clock-rotate-left"></i></button>
              <button type="button" onclick="openPermissionsModal(${s.id}, '${jsName}', '${jsCode}')" class="cp-btn cp-btn-secondary !min-h-[34px] !text-xs">Manage RBAC</button>
            </div>
          </td>
        </tr>`;
      }).join('') || '<tr><td colspan="5" class="px-4 py-6 text-center text-[#5C6470]">No staff profiles found.</td></tr>';
    } catch (e) {
      console.error(e);
      tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-[#C81E1E]">Could not load RBAC permissions.</td></tr>';
    }
  }

  async function loadBiometricsRoster() {
    const grid = document.getElementById('staff-biometrics-grid');
    if (!grid) return;
    grid.innerHTML = '<div class="col-span-full py-6 text-center text-xs text-[#5C6470]">Loading staff biometric statuses...</div>';
    try {
      const res = await fetch('api/biometric_attendance.php?action=get_all_staff');
      const json = await res.json();
      if (!res.ok || json.status !== 'success') {
        throw new Error(json.message || 'Failed to load biometrics roster.');
      }
      const list = json.data || [];
      grid.innerHTML = list.map(s => {
        const name = `${s.first_name || ''} ${s.last_name || ''}`.trim() || ('Staff #' + s.id);
        return `<div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-col justify-between gap-3">
          <div class="flex items-center justify-between gap-2">
            <div><div class="font-extrabold text-sm text-[#182026]">${escapeHtml(name)}</div><div class="text-[11px] text-[#5C6470]">${escapeHtml(s.staff_code || '')} &bull; ${escapeHtml(s.role || '')}</div></div>
            <span class="cp-pill ${s.has_face ? 'bg-[#E7F5F1] text-[#0F6B58]' : 'bg-[#FEF3C7] text-[#B45309]'}">${s.has_face ? 'Enrolled' : 'Pending'}</span>
          </div>
          <button type="button" onclick="openFaceEnrollModal(${s.id})" class="cp-btn cp-btn-ink w-full !min-h-[36px] !text-xs"><i class="fa-solid fa-camera"></i><span>${s.has_face ? 'Update Face Print' : 'Enroll Face Print'}</span></button>
        </div>`;
      }).join('') || '<div class="col-span-full text-xs text-[#5C6470]">No staff members found.</div>';
    } catch (e) {
      console.error(e);
      grid.innerHTML = '<div class="col-span-full text-xs text-[#C81E1E]">Failed to load biometrics roster.</div>';
    }
  }

  // Toggle Directory Layout (Grid vs Table)
  function setDirectoryLayout(layout) {
    directoryLayout = layout;
    const btnGrid = document.getElementById('btn-dir-grid');
    const btnTable = document.getElementById('btn-dir-table');
    const gridView = document.getElementById('directory-grid-view');
    const tableView = document.getElementById('directory-table-view');

    if (layout === 'grid') {
      btnGrid.className = 'px-3 py-1.5 min-h-[38px] rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-1.5 cursor-pointer';
      btnTable.className = 'px-3 py-1.5 min-h-[38px] rounded-lg border border-transparent text-[#4B5563] hover:text-[#182026] transition flex items-center gap-1.5 cursor-pointer';
      btnGrid.querySelector('i').className = 'fa-solid fa-id-badge text-xs text-[#A8432A]';
      btnTable.querySelector('i').className = 'fa-solid fa-list text-xs';
      gridView.classList.remove('hidden');
      tableView.classList.add('hidden');
    } else {
      btnTable.className = 'px-3 py-1.5 min-h-[38px] rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-1.5 cursor-pointer';
      btnGrid.className = 'px-3 py-1.5 min-h-[38px] rounded-lg border border-transparent text-[#4B5563] hover:text-[#182026] transition flex items-center gap-1.5 cursor-pointer';
      btnTable.querySelector('i').className = 'fa-solid fa-list text-xs text-[#A8432A]';
      btnGrid.querySelector('i').className = 'fa-solid fa-id-badge text-xs';
      gridView.classList.add('hidden');
      tableView.classList.remove('hidden');
    }
  }

  // Date Navigation Helpers
  function onDateChanged(val) {
    selectedDate = val;
    updateDateDisplay();
    fetchDailySummary();
    fetchStaffList();
  }

  function navigateDate(days) {
    const d = new Date(selectedDate);
    d.setDate(d.getDate() + days);
    selectedDate = d.toISOString().split('T')[0];
    document.getElementById('selected-date-input').value = selectedDate;
    updateDateDisplay();
    fetchDailySummary();
    fetchStaffList();
  }

  function setTodayDate() {
    selectedDate = new Date().toISOString().split('T')[0];
    document.getElementById('selected-date-input').value = selectedDate;
    updateDateDisplay();
    fetchDailySummary();
    fetchStaffList();
  }

  function updateDateDisplay() {
    const d = new Date(selectedDate + 'T00:00:00');
    const today = new Date().toISOString().split('T')[0];
    const yest = new Date(Date.now() - 86400000).toISOString().split('T')[0];

    const todayBtn = document.getElementById('btn-today-pill');
    if (selectedDate === today) {
      todayBtn.className = 'cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[38px] !px-3.5 text-xs';
    } else {
      todayBtn.className = 'cp-btn !min-h-[44px] sm:!min-h-[38px] !px-3.5 text-xs bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] hover:bg-[#F9DDD4]';
    }

    const options = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' };
    const formatted = d.toLocaleDateString('en-US', options);

    let prefix = '';
    if (selectedDate === today) prefix = '(Today) ';
    else if (selectedDate === yest) prefix = '(Yesterday) ';

    document.getElementById('selected-date-label').textContent = `${prefix}${formatted}`;
  }

  // Month Navigation Helpers
  function onMonthChanged(val) {
    selectedMonth = val;
    fetchMonthlySheet();
  }

  function navigateMonth(delta) {
    const [y, m] = selectedMonth.split('-').map(Number);
    const d = new Date(y, m - 1 + delta, 1);
    const ny = d.getFullYear();
    const nm = String(d.getMonth() + 1).padStart(2, '0');
    selectedMonth = `${ny}-${nm}`;
    document.getElementById('selected-month-input').value = selectedMonth;
    fetchMonthlySheet();
  }

  function setCurrentMonth() {
    selectedMonth = new Date().toISOString().split('T')[0].substring(0, 7);
    document.getElementById('selected-month-input').value = selectedMonth;
    fetchMonthlySheet();
  }

  // Search & Filter Debouncing
  function debounceFilter() {
    const val = document.getElementById('filter-search').value.trim();
    document.getElementById('btn-clear-search').classList.toggle('hidden', val === '');
    clearTimeout(filterTimer);
    filterTimer = setTimeout(() => {
      fetchStaffList();
    }, 300);
  }

  function clearSearch() {
    document.getElementById('filter-search').value = '';
    document.getElementById('btn-clear-search').classList.add('hidden');
    fetchStaffList();
  }

  function applyFilters() {
    const dept = document.getElementById('filter-department').value;
    const shift = document.getElementById('filter-shift').value;
    const att = document.getElementById('filter-attendance').value;
    const ind = document.getElementById('active-filter-indicator');

    if (dept !== 'All' || shift !== 'All' || att !== 'All') {
      ind.classList.remove('hidden');
    } else {
      ind.classList.add('hidden');
    }

    fetchStaffList();
  }

  // Fetch KPI Daily Summary
  async function fetchDailySummary() {
    try {
      const res = await fetch(`api/staff.php?action=get_daily_summary&date=${selectedDate}`);
      const data = await res.json();
      if (data.status === 'success' && data.summary) {
        const s = data.summary;
        document.getElementById('kpi-total-staff').textContent = s.total_active_staff;
        document.getElementById('kpi-present').textContent = s.present;
        document.getElementById('kpi-late').textContent = s.late;
        document.getElementById('kpi-halfday').textContent = s.half_day;
        document.getElementById('kpi-absent').textContent = s.absent;
        document.getElementById('kpi-leave-detail').textContent = `${s.on_leave} On Leave`;
        document.getElementById('kpi-rate').textContent = `${s.attendance_rate}% rate`;
      }
    } catch (err) {
      console.error('Error fetching summary:', err);
    }
  }

  function showStaffSkeletons() {
    const cardsContainer = document.getElementById('roster-cards-container');
    const tbody = document.getElementById('roster-table-body');
    const gridContainer = document.getElementById('directory-grid-view');
    const dirMobile = document.getElementById('directory-table-mobile-cards');

    if (window.HospitalPreloader && typeof HospitalPreloader.renderSkeleton === 'function') {
      if (cardsContainer) HospitalPreloader.renderSkeleton(cardsContainer, 'cards', 3);
      if (gridContainer) HospitalPreloader.renderSkeleton(gridContainer, 'cards', 4);
      if (dirMobile) HospitalPreloader.renderSkeleton(dirMobile, 'cards', 3);
    }
    if (tbody) {
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="p-4">
            <div class="space-y-2.5">
              <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-2.5 w-1/4"></div></div><div class="cp-skel h-7 w-40 rounded-lg"></div></div>
              <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-2/5"></div><div class="cp-skel h-2.5 w-1/3"></div></div><div class="cp-skel h-7 w-40 rounded-lg"></div></div>
              <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-2.5 w-1/5"></div></div><div class="cp-skel h-7 w-40 rounded-lg"></div></div>
            </div>
          </td>
        </tr>`;
    }
  }

  // Fetch Staff List
  async function fetchStaffList() {
    const search = encodeURIComponent(document.getElementById('filter-search').value.trim());
    const dept = encodeURIComponent(document.getElementById('filter-department').value);
    const shift = encodeURIComponent(document.getElementById('filter-shift').value);
    const attStatus = encodeURIComponent(document.getElementById('filter-attendance').value);

    const url = `api/staff.php?action=get_staff&date=${selectedDate}&search=${search}&department=${dept}&shift=${shift}&att_status=${attStatus}`;

    if (staffList.length === 0) {
      showStaffSkeletons();
    }
    if (window.HospitalPreloader) {
      HospitalPreloader.show({
        title: 'Staff & Attendance Roster',
        subtitle: 'Synchronizing active staff registry and daily attendance...',
        onRetry: fetchStaffList
      });
    }

    try {
      const res = await fetch(url);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const json = await res.json();
      if (json.status === 'success') {
        staffList = json.data || [];
        renderRosterViews(staffList);
        renderDirectoryViews(staffList);

        if (window.HospitalPreloader) {
          HospitalPreloader.clearSkeleton('roster-cards-container');
          HospitalPreloader.clearSkeleton('directory-grid-view');
          HospitalPreloader.clearSkeleton('directory-table-mobile-cards');
          HospitalPreloader.setSuccess(`Loaded ${staffList.length} staff member${staffList.length === 1 ? '' : 's'} for ${selectedDate}.`);
        }
        if (!hasLoadedStaffOnce && window.CarePulseMotion) {
          hasLoadedStaffOnce = true;
          CarePulseMotion.staggerEnter('[data-cp-enter]');
        }
      } else {
        throw new Error(json.message || 'Failed to load staff list');
      }
    } catch (err) {
      console.error('Error loading staff:', err);
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Staff Roster Sync Failed',
          message: 'Could not retrieve the hospital staff attendance roster.',
          detail: err.message || 'Network connection error',
          onRetry: fetchStaffList
        });
      }
      if (staffList.length === 0) {
        const errCard = `
          <div class="col-span-full cp-card p-6 border-[#FCA5A5] bg-[#FEE2E2]/35 text-center max-w-md mx-auto">
            <div class="w-11 h-11 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-lg mx-auto mb-3">
              <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 class="text-sm font-extrabold text-[#182026]">Unable to Load Staff Roster</h3>
            <p class="text-xs text-[#4B5563] mt-1 mb-4">${escapeHtml(err.message || 'Server connection failed.')}</p>
            <button type="button" onclick="fetchStaffList()" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
              <i class="fa-solid fa-arrows-rotate"></i>
              <span>Retry</span>
            </button>
          </div>`;
        const cardsContainer = document.getElementById('roster-cards-container');
        const tbody = document.getElementById('roster-table-body');
        const gridContainer = document.getElementById('directory-grid-view');
        if (cardsContainer) cardsContainer.innerHTML = errCard;
        if (gridContainer) gridContainer.innerHTML = errCard;
        if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-6">${errCard}</td></tr>`;
      } else {
        showToast('Error', err.message || 'Failed to refresh staff list', 'error');
      }
    }
  }

  function escapeJsAttr(text) {
    return escapeHtml(String(text || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'"));
  }

  // Helper: Render Staff Avatar with Image (if available), Initials fallback, and Smart AI Face Badge
  function renderStaffAvatarHtml(s, size = 'w-11 h-11', textClass = 'text-xs') {
    const initials = (((s.first_name ? s.first_name[0] : '') + (s.last_name ? s.last_name[0] : '')) || 'ST').toUpperCase();
    const hasFace = !!(s.has_face || (s.avatar && s.avatar.includes('face_')));
    const avatarSrc = s.avatar ? escapeHtml(s.avatar) : '';

    let imgHtml = '';
    if (avatarSrc) {
      imgHtml = `<img src="${avatarSrc}" alt="${escapeHtml(s.first_name)}" class="w-full h-full object-cover rounded-xl" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">`;
    }

    return `
      <div class="${size} rounded-2xl overflow-hidden relative shrink-0 border border-[#E2D9CC] bg-[#FCEEE9]">
        ${imgHtml}
        <div class="w-full h-full bg-[#FCEEE9] text-[#A8432A] font-extrabold flex items-center justify-center ${textClass} ${avatarSrc ? 'hidden' : ''}">
          ${escapeHtml(initials)}
        </div>
        ${hasFace ? `<span title="Smart AI Face Enrolled" class="absolute -bottom-0.5 -right-0.5 w-4 h-4 rounded-full bg-[#0F6B58] text-white flex items-center justify-center text-[8px] ring-2 ring-white pointer-events-none"><i class="fa-solid fa-user-check"></i></span>` : ''}
      </div>
    `;
  }

  // Render Daily Attendance Roster (Dual View: Mobile Cards & Desktop Table)
  function renderRosterViews(list) {
    const tbody = document.getElementById('roster-table-body');
    const cardsContainer = document.getElementById('roster-cards-container');
    document.getElementById('roster-badge-count').textContent = `${list.length} staff`;

    if (!list.length) {
      const emptyHtml = `
        <div class="text-center py-12 cp-card p-6 bg-white border border-[#E2D9CC]">
          <i class="fa-regular fa-folder-open text-3xl mb-2 text-[#CBBFA9]"></i>
          <p class="font-bold text-[#182026] text-sm">No staff members found matching criteria.</p>
          <p class="text-xs text-[#5C6470] mt-1">Adjust filters or click "+ Add Staff" to register a new employee.</p>
        </div>`;
      tbody.innerHTML = `<tr><td colspan="8" class="text-center py-12 text-[#5C6470] font-bold">No staff records found.</td></tr>`;
      cardsContainer.innerHTML = emptyHtml;
      return;
    }

    let tableHtml = '';
    let cardsHtml = '';

    list.forEach(s => {
      const hasFace = !!(s.has_face || (s.avatar && s.avatar.includes('face_')));
      const st = s.att_status || '';
      const inTime = s.check_in_time ? s.check_in_time.substring(0, 5) : '--:--';
      const outTime = s.check_out_time ? s.check_out_time.substring(0, 5) : '--:--';
      const hrs = s.working_hours !== null && s.working_hours !== undefined ? `${parseFloat(s.working_hours).toFixed(1)}h` : '-';
      const notes = s.att_notes ? escapeHtml(s.att_notes) : '<span class="text-[#5C6470] italic">No remarks</span>';
      const jsFullName = escapeJsAttr(`${s.first_name || ''} ${s.last_name || ''}`.trim());

      const pActive = st === 'Present';
      const lActive = st === 'Late';
      const hActive = st === 'Half Day';
      const aActive = st === 'Absent';
      const vActive = st === 'On Leave';

      // Status pill badge
      let statusBadge = '<span class="cp-pill text-[10px] bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC]">Unmarked</span>';
      if (pActive) statusBadge = '<span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Present</span>';
      else if (lActive) statusBadge = '<span class="cp-pill text-[10px] bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]">Late</span>';
      else if (hActive) statusBadge = '<span class="cp-pill text-[10px] bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]">Half Day</span>';
      else if (aActive) statusBadge = '<span class="cp-pill text-[10px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]">Absent</span>';
      else if (vActive) statusBadge = '<span class="cp-pill text-[10px] bg-[#FAF7F2] text-[#182026] border border-[#CBBFA9]">On Leave</span>';

      // 1. Mobile Touch-Friendly Card (< 768px)
      cardsHtml += `
        <article class="cp-card p-4 space-y-3">
          <!-- Top Row -->
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              ${renderStaffAvatarHtml(s, 'w-11 h-11', 'text-xs')}
              <div class="min-w-0">
                <button type="button" onclick="openStaffDossier(${s.id})" class="font-extrabold text-[#182026] hover:text-[#A8432A] text-sm truncate text-left block cursor-pointer">
                  ${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}
                </button>
                <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                  <span class="cp-mono cp-num text-[10px] font-bold bg-[#FAF7F2] text-[#182026] px-1.5 py-0.5 rounded border border-[#E2D9CC]">${escapeHtml(s.staff_code)}</span>
                  <span class="text-[11px] font-semibold text-[#4B5563]">&bull; ${escapeHtml(s.role)}</span>
                </div>
              </div>
            </div>
            <div class="shrink-0">${statusBadge}</div>
          </div>

          <!-- Middle Row: Times & Remarks -->
          <div class="flex items-center justify-between text-xs bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC]">
            <div class="flex items-center gap-2">
              <span class="text-[#5C6470] font-semibold">Hours:</span>
              <span class="cp-mono cp-num font-bold text-[#182026]">${hrs}</span>
              <span class="text-[#CBBFA9]">|</span>
              <span class="cp-mono cp-num text-[#4B5563] text-[11px]">${inTime} - ${outTime}</span>
            </div>
            <button type="button" onclick="openAttendanceEditModal(${s.id}, '${selectedDate}', '${jsFullName}')" class="min-h-[36px] px-2.5 rounded-lg bg-white border border-[#E2D9CC] text-[#A8432A] font-bold text-[11px] flex items-center gap-1 cursor-pointer" title="Edit Time &amp; Remarks">
              <i class="fa-regular fa-clock"></i> Edit
            </button>
          </div>

          <!-- Attendance 1-Tap Marker Buttons Row -->
          <div class="pt-0.5">
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block mb-1.5">Mark Status</span>
            <div class="grid grid-cols-5 gap-1.5">
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Present')" class="min-h-[44px] py-2 rounded-xl text-xs font-extrabold transition flex flex-col items-center justify-center cursor-pointer ${pActive ? 'bg-[#0F6B58] text-white ring-2 ring-[#0F6B58]/30' : 'bg-[#E7F5F1] text-[#0F6B58] hover:bg-[#D5EFE8] border border-[#A7DFD2]'}">
                <span>P</span>
                <span class="text-[9px] font-semibold opacity-90">Present</span>
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Late')" class="min-h-[44px] py-2 rounded-xl text-xs font-extrabold transition flex flex-col items-center justify-center cursor-pointer ${lActive ? 'bg-[#B45309] text-white ring-2 ring-[#B45309]/30' : 'bg-[#FEF3C7] text-[#78350F] hover:bg-[#FDE68A] border border-[#FCD34D]'}">
                <span>L</span>
                <span class="text-[9px] font-semibold opacity-90">Late</span>
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Half Day')" class="min-h-[44px] py-2 rounded-xl text-xs font-extrabold transition flex flex-col items-center justify-center cursor-pointer ${hActive ? 'bg-[#1D4ED8] text-white ring-2 ring-[#1D4ED8]/30' : 'bg-[#EFF6FF] text-[#1D4ED8] hover:bg-[#DBEAFE] border border-[#BFDBFE]'}">
                <span>H</span>
                <span class="text-[9px] font-semibold opacity-90">Half</span>
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Absent')" class="min-h-[44px] py-2 rounded-xl text-xs font-extrabold transition flex flex-col items-center justify-center cursor-pointer ${aActive ? 'bg-[#C81E1E] text-white ring-2 ring-[#C81E1E]/30' : 'bg-[#FEE2E2] text-[#C81E1E] hover:bg-[#FECACA] border border-[#FCA5A5]'}">
                <span>A</span>
                <span class="text-[9px] font-semibold opacity-90">Absent</span>
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'On Leave')" class="min-h-[44px] py-2 rounded-xl text-xs font-extrabold transition flex flex-col items-center justify-center cursor-pointer ${vActive ? 'bg-[#182026] text-white ring-2 ring-[#182026]/30' : 'bg-[#FAF7F2] text-[#182026] hover:bg-[#F2ECE1] border border-[#CBBFA9]'}">
                <span>V</span>
                <span class="text-[9px] font-semibold opacity-90">Leave</span>
              </button>
            </div>
          </div>

          <!-- Bottom Actions -->
          <div class="pt-2.5 border-t border-[#E2D9CC] flex items-center justify-between gap-2 text-xs">
            <span class="text-[#4B5563] text-[11px] truncate flex-1">${notes}</span>
            <div class="flex items-center gap-1.5 shrink-0">
              ${isAiModeEnabled ? `<button type="button" onclick="openFaceEnrollModal(${s.id})" class="w-10 h-10 rounded-xl border transition flex items-center justify-center cursor-pointer ${hasFace ? 'text-[#0F6B58] bg-[#E7F5F1] border-[#A7DFD2]' : 'text-[#4B5563] bg-[#FAF7F2] border-[#E2D9CC] hover:text-[#A8432A]'}" title="${hasFace ? 'Update AI Face Biometrics' : 'Enroll AI Face for Attendance'}"><i class="fa-solid fa-user-check text-xs"></i></button>` : ''}
              <button type="button" onclick="openStaffDossier(${s.id})" class="cp-btn cp-btn-secondary !min-h-[40px] !px-3 !text-[11px]">
                Dossier
              </button>
              <button type="button" onclick="openStaffModal(${s.id})" class="w-10 h-10 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer" title="Edit Profile">
                <i class="fa-solid fa-pen-to-square text-xs"></i>
              </button>
            </div>
          </div>
        </article>`;

      // 2. Desktop High-Density Table Row
      tableHtml += `
        <tr class="hover:bg-[#FAF7F2] transition-colors group">
          <!-- Staff Info -->
          <td class="py-3.5 px-4">
            <div class="flex items-center gap-3">
              ${renderStaffAvatarHtml(s, 'w-9 h-9', 'text-[11px]')}
              <div class="min-w-0">
                <button type="button" onclick="openStaffDossier(${s.id})" class="font-extrabold text-[#182026] hover:text-[#A8432A] text-xs truncate text-left transition flex items-center gap-1.5 cursor-pointer">
                  <span>${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}</span>
                  ${s.is_user ? '<i class="fa-solid fa-key text-[10px] text-[#0F6B58]" title="System User Login Active (@' + escapeHtml(s.username || '') + ')"></i>' : ''}
                </button>
                <div class="flex items-center gap-2 text-[11px] text-[#5C6470] mt-0.5">
                  <span class="cp-mono cp-num font-bold text-[#4B5563]">${escapeHtml(s.staff_code)}</span>
                  ${s.phone ? `<span>&bull;</span><span class="cp-mono cp-num">${escapeHtml(s.phone)}</span>` : ''}
                </div>
              </div>
            </div>
          </td>

          <!-- Dept & Role -->
          <td class="py-3.5 px-4">
            <div>
              <span class="inline-block px-2 py-0.5 rounded-md bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] font-bold text-[10px] mb-0.5">
                ${escapeHtml(s.department)}
              </span>
              <div class="text-xs text-[#4B5563] font-medium truncate max-w-[170px]">${escapeHtml(s.role)}</div>
            </div>
          </td>

          <!-- Shift -->
          <td class="py-3.5 px-4">
            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#4B5563] bg-[#FAF7F2] border border-[#E2D9CC] px-2 py-1 rounded-lg cp-num">
              <i class="fa-regular fa-clock text-[#5C6470] text-[10px]"></i>
              ${escapeHtml(s.shift || 'General')}
            </span>
          </td>

          <!-- In / Out Time -->
          <td class="py-3.5 px-4 text-right whitespace-nowrap">
            <button type="button" onclick="openAttendanceEditModal(${s.id}, '${selectedDate}', '${jsFullName}')" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-[#E2D9CC] bg-white hover:bg-[#FAF7F2] text-[11px] cp-mono cp-num text-[#182026] transition cursor-pointer">
              <span class="${s.check_in_time ? 'text-[#0F6B58] font-bold' : 'text-[#5C6470]'}">${inTime}</span>
              <span class="text-[#CBBFA9]">-</span>
              <span class="${s.check_out_time ? 'text-[#1D4ED8] font-bold' : 'text-[#5C6470]'}">${outTime}</span>
            </button>
          </td>

          <!-- Hours -->
          <td class="py-3.5 px-4 text-right cp-mono cp-num font-bold text-[#182026] whitespace-nowrap">
            ${hrs}
          </td>

          <!-- Quick Status Buttons -->
          <td class="py-3.5 px-4 text-center">
            <div class="inline-flex items-center gap-1 bg-[#FAF7F2] p-1 rounded-xl border border-[#E2D9CC]">
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Present')" title="Mark Present (P)" class="w-7 h-7 rounded-lg text-xs font-extrabold transition cursor-pointer ${pActive ? 'bg-[#0F6B58] text-white shadow-xs' : 'text-[#0F6B58] hover:bg-[#E7F5F1]'}">
                P
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Late')" title="Mark Late (L)" class="w-7 h-7 rounded-lg text-xs font-extrabold transition cursor-pointer ${lActive ? 'bg-[#B45309] text-white shadow-xs' : 'text-[#B45309] hover:bg-[#FEF3C7]'}">
                L
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Half Day')" title="Mark Half Day (H)" class="w-7 h-7 rounded-lg text-xs font-extrabold transition cursor-pointer ${hActive ? 'bg-[#1D4ED8] text-white shadow-xs' : 'text-[#1D4ED8] hover:bg-[#EFF6FF]'}">
                H
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'Absent')" title="Mark Absent (A)" class="w-7 h-7 rounded-lg text-xs font-extrabold transition cursor-pointer ${aActive ? 'bg-[#C81E1E] text-white shadow-xs' : 'text-[#C81E1E] hover:bg-[#FEE2E2]'}">
                A
              </button>
              <button type="button" onclick="quickMarkStaff(${s.id}, 'On Leave')" title="Mark On Leave (V)" class="w-7 h-7 rounded-lg text-xs font-extrabold transition cursor-pointer ${vActive ? 'bg-[#182026] text-white shadow-xs' : 'text-[#182026] hover:bg-[#F2ECE1]'}">
                V
              </button>
            </div>
          </td>

          <!-- Notes -->
          <td class="py-3.5 px-4">
            <button type="button" onclick="openAttendanceEditModal(${s.id}, '${selectedDate}', '${jsFullName}')" class="text-left text-xs text-[#4B5563] truncate max-w-[180px] block hover:text-[#A8432A] transition cursor-pointer" title="Click to edit notes">
              ${notes}
            </button>
          </td>

          <!-- Actions -->
          <td class="py-3.5 px-4 text-right">
            <div class="flex items-center justify-end gap-1.5">
              ${isAiModeEnabled ? `<button type="button" onclick="openFaceEnrollModal(${s.id})" class="w-8 h-8 rounded-lg border transition flex items-center justify-center text-xs cursor-pointer ${hasFace ? 'bg-[#E7F5F1] hover:bg-[#D5EFE8] text-[#0F6B58] border-[#A7DFD2]' : 'bg-[#FAF7F2] hover:bg-[#FCEEE9] text-[#4B5563] hover:text-[#A8432A] border-[#E2D9CC]'}" title="${hasFace ? 'Update AI Face Biometrics' : 'Enroll AI Face for Attendance'}"><i class="fa-solid fa-user-check"></i></button>` : ''}
              <button type="button" onclick="openAttendanceEditModal(${s.id}, '${selectedDate}', '${jsFullName}')" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center text-xs cursor-pointer" title="Adjust Time &amp; Remarks">
                <i class="fa-regular fa-clock"></i>
              </button>
              <button type="button" onclick="openStaffDossier(${s.id})" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#A8432A] transition flex items-center justify-center text-xs cursor-pointer" title="View Dossier">
                <i class="fa-regular fa-id-card"></i>
              </button>
              <button type="button" onclick="openStaffModal(${s.id})" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#A8432A] transition flex items-center justify-center text-xs cursor-pointer" title="Edit Staff Profile">
                <i class="fa-solid fa-pen-to-square"></i>
              </button>
            </div>
          </td>
        </tr>`;
    });

    tbody.innerHTML = tableHtml;
    cardsContainer.innerHTML = cardsHtml;
  }

  // Render Directory Views (Cards + Dense Table + Mobile Table Fallback)
  function renderDirectoryViews(list) {
    const gridContainer = document.getElementById('directory-grid-view');
    const tableBody = document.getElementById('directory-table-body');
    const mobileCards = document.getElementById('directory-table-mobile-cards');
    document.getElementById('directory-badge-count').textContent = `${list.length} Total`;

    if (!list.length) {
      const emptyBox = `
        <div class="col-span-full text-center py-14 cp-card p-8 bg-white border border-[#E2D9CC]">
          <i class="fa-regular fa-id-badge text-4xl text-[#CBBFA9] mb-3"></i>
          <h4 class="text-base font-extrabold text-[#182026]">No staff found</h4>
          <p class="text-xs text-[#5C6470] mt-1">Try resetting the search keyword or department filters.</p>
        </div>`;
      gridContainer.innerHTML = emptyBox;
      tableBody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-[#5C6470] font-bold">No staff records found.</td></tr>`;
      if (mobileCards) mobileCards.innerHTML = emptyBox;
      return;
    }

    let gridHtml = '';
    let tableHtml = '';
    let mobileHtml = '';

    list.forEach(s => {
      const initials = (((s.first_name ? s.first_name[0] : '') + (s.last_name ? s.last_name[0] : '')) || 'ST').toUpperCase();
      const hasFace = !!(s.has_face || (s.avatar && s.avatar.includes('face_')));
      const jsFullName = escapeJsAttr(`${s.first_name || ''} ${s.last_name || ''}`.trim());
      const jsCode = escapeJsAttr(s.staff_code || '');

      const userBadge = s.is_user ? `
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px] font-bold cp-mono">
          <i class="fa-solid fa-key text-[#0F6B58]"></i>
          <span>@${escapeHtml(s.username || '')}</span>
        </span>` : `
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] text-[11px] font-medium">
          <i class="fa-solid fa-lock text-[10px]"></i> No Portal Account
        </span>`;

      // Status pill
      let statusClass = 'bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
      if (s.status === 'On Leave') statusClass = 'bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]';
      if (s.status === 'Inactive') statusClass = 'bg-[#FAF7F2] text-[#4B5563] border border-[#CBBFA9]';

      let accountStatusBadge = '';
      if (s.account_status === 'Blocked') {
        accountStatusBadge = '<span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]">Blocked</span>';
      } else if (s.account_status === 'Suspended') {
        accountStatusBadge = '<span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]">Suspended</span>';
      }

      // Architectural Department Banner Theme (Bhooma Terracotta & Slate)
      let deptTheme = 'bg-[#182026]';
      if (s.department === 'Emergency' || s.department === 'ICU') deptTheme = 'bg-[#8F241E]';
      else if (s.department === 'Nursing' || s.department === 'General Medicine') deptTheme = 'bg-[#0F6B58]';
      else if (s.department === 'Reception' || s.department === 'Administration') deptTheme = 'bg-[#A8432A]';
      else if (s.department === 'Radiology' || s.department === 'Laboratory') deptTheme = 'bg-[#1E3A5F]';

      // Portrait Image vs Deterministic Initials Fallback
      const avatarSrc = s.avatar ? escapeHtml(s.avatar) : '';
      let portraitHtml = '';
      if (avatarSrc) {
        portraitHtml = `
          <img src="${avatarSrc}" alt="${escapeHtml(s.first_name)}" class="w-full h-full object-cover" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
          <div class="w-full h-full bg-[#FCEEE9] text-[#A8432A] font-extrabold flex items-center justify-center text-2xl hidden">
            ${escapeHtml(initials)}
          </div>`;
      } else {
        portraitHtml = `
          <div class="w-full h-full bg-[#FCEEE9] text-[#A8432A] font-extrabold flex items-center justify-center text-2xl">
            ${escapeHtml(initials)}
          </div>`;
      }

      // Card Grid Item (Executive Hospital Employee ID Badge)
      gridHtml += `
        <article class="cp-card cp-card-interactive flex flex-col justify-between group relative overflow-hidden">
          <div>
            <!-- Lanyard Punch Slot Header -->
            <div class="pt-3 pb-1.5 flex justify-center items-center bg-[#FAF7F2] border-b border-[#E2D9CC]">
              <div class="w-12 h-2 rounded-full bg-[#E2D9CC] border border-[#CBBFA9] flex items-center justify-center">
                <span class="w-6 h-0.5 bg-[#CBBFA9] rounded-full"></span>
              </div>
            </div>

            <!-- Hospital Brand Banner -->
            <div class="px-4 py-2.5 ${deptTheme} text-white flex items-center justify-between">
              <div class="flex items-center gap-2 min-w-0">
                <div class="w-6 h-6 rounded-lg bg-white/15 text-white border border-white/25 flex items-center justify-center text-xs shrink-0">
                  <i class="fa-solid fa-hospital"></i>
                </div>
                <div class="min-w-0">
                  <span class="text-[11px] font-extrabold uppercase tracking-wider block truncate leading-tight">BHOOMA MEDICARE</span>
                  <span class="text-[9px] text-white/80 font-semibold tracking-tight block truncate">CarePulse Staff Identity</span>
                </div>
              </div>
              <span class="text-[9px] cp-mono cp-num font-extrabold tracking-widest text-white/95 uppercase bg-black/25 px-2 py-0.5 rounded-md border border-white/20 shrink-0">
                OFFICIAL ID
              </span>
            </div>

            <!-- ID Portrait & Bio Centerpiece -->
            <div class="pt-5 pb-3 px-4 flex flex-col items-center text-center">
              <!-- Portrait Frame -->
              <div class="relative">
                <div class="w-22 h-22 sm:w-24 sm:h-24 rounded-2xl overflow-hidden border-2 border-[#E2D9CC] bg-[#FAF7F2] flex items-center justify-center shrink-0">
                  ${portraitHtml}
                </div>
                ${isAiModeEnabled ? (hasFace ? `
                  <span title="Smart AI Face Biometrics Active" class="absolute -bottom-1.5 -right-1.5 w-6 h-6 rounded-full bg-[#0F6B58] text-white flex items-center justify-center text-[10px] ring-2 ring-white">
                    <i class="fa-solid fa-user-check"></i>
                  </span>` : `
                  <button type="button" onclick="openFaceEnrollModal(${s.id}, '${jsFullName}')" title="Click to Enroll AI Face" class="absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-full bg-[#FAF7F2] hover:bg-[#A8432A] text-[#4B5563] hover:text-white border border-[#E2D9CC] flex items-center justify-center text-[10px] ring-2 ring-white transition cursor-pointer">
                    <i class="fa-solid fa-camera"></i>
                  </button>`) : ''}
              </div>

              <!-- Full Name -->
              <h4 class="font-extrabold text-[#182026] group-hover:text-[#A8432A] transition mt-3 text-base sm:text-lg tracking-tight leading-snug truncate max-w-full px-2">
                ${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}
              </h4>

              <!-- Role / Title Pill -->
              <div class="mt-1">
                <span class="inline-flex items-center px-3 py-0.5 rounded-full bg-[#FCEEE9] text-[#A8432A] text-xs font-bold border border-[#F2C9BE] max-w-[240px] truncate">
                  ${escapeHtml(s.role)}
                </span>
              </div>

              <!-- Staff ID & Status Badges -->
              <div class="flex items-center justify-center gap-1.5 mt-2 flex-wrap">
                <span class="cp-mono cp-num text-[11px] font-extrabold text-[#182026] bg-[#FAF7F2] px-2.5 py-0.5 rounded-md border border-[#E2D9CC]">
                  ID: ${escapeHtml(s.staff_code)}
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${statusClass}">
                  ${escapeHtml(s.status)}
                </span>
                ${accountStatusBadge}
              </div>
            </div>

            <!-- Badge Key Metadata Grid -->
            <div class="mx-3.5 mb-2 bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC] p-3 space-y-1.5 text-xs">
              <div class="flex items-center justify-between gap-2">
                <span class="text-[#5C6470] font-semibold flex items-center gap-1.5">
                  <i class="fa-regular fa-building text-[10px] text-[#5C6470] w-3 text-center"></i> Dept:
                </span>
                <span class="font-bold text-[#182026] text-right truncate max-w-[170px]">${escapeHtml(s.department)}</span>
              </div>
              <div class="flex items-center justify-between gap-2">
                <span class="text-[#5C6470] font-semibold flex items-center gap-1.5">
                  <i class="fa-regular fa-clock text-[10px] text-[#5C6470] w-3 text-center"></i> Shift:
                </span>
                <span class="cp-num font-medium text-[#4B5563] text-right truncate max-w-[170px]">${escapeHtml(s.shift || 'General')}</span>
              </div>
              <div class="flex items-center justify-between gap-2">
                <span class="text-[#5C6470] font-semibold flex items-center gap-1.5">
                  <i class="fa-solid fa-phone text-[10px] text-[#5C6470] w-3 text-center"></i> Contact:
                </span>
                <a href="tel:${escapeHtml(s.phone || '')}" class="cp-mono cp-num font-bold text-[#0F6B58] hover:underline truncate max-w-[170px]">${escapeHtml(s.phone || '-')}</a>
              </div>
              <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-[#E2D9CC]">
                <span class="text-[#5C6470] font-semibold flex items-center gap-1.5">
                  <i class="fa-solid fa-key text-[10px] text-[#5C6470] w-3 text-center"></i> Portal:
                </span>
                <div>${userBadge}</div>
              </div>
            </div>

            <!-- Barcode & Salary Strip -->
            <div class="mx-4 my-2.5 pt-2 border-t border-dashed border-[#CBBFA9] flex items-center justify-between">
              <div class="flex items-center gap-[2px] h-5 opacity-70" title="Security Barcode">
                <div class="w-[2px] h-full bg-[#182026]"></div>
                <div class="w-[1px] h-full bg-[#182026]"></div>
                <div class="w-[3px] h-full bg-[#182026]"></div>
                <div class="w-[1px] h-full bg-[#182026]"></div>
                <div class="w-[2px] h-full bg-[#182026]"></div>
                <div class="w-[4px] h-full bg-[#182026]"></div>
                <div class="w-[1px] h-full bg-[#182026]"></div>
                <div class="w-[2px] h-full bg-[#182026]"></div>
                <div class="w-[3px] h-full bg-[#182026]"></div>
                <div class="w-[1px] h-full bg-[#182026]"></div>
                <div class="w-[2px] h-full bg-[#182026]"></div>
                <div class="w-[1px] h-full bg-[#182026]"></div>
                <div class="w-[3px] h-full bg-[#182026]"></div>
              </div>
              <span class="cp-mono cp-num text-[9px] font-bold text-[#5C6470] tracking-wider">${escapeHtml(s.staff_code)}</span>
              <span class="cp-mono cp-num text-xs font-extrabold text-[#182026]">
                ₹${Number(s.salary || 0).toLocaleString('en-IN')}<span class="text-[10px] font-normal text-[#5C6470]">/mo</span>
              </span>
            </div>
          </div>

          <!-- Card Base Actions Toolbar -->
          <div class="p-3 bg-[#FAF7F2] border-t border-[#E2D9CC] flex items-center gap-1.5">
            <button type="button" onclick="openStaffDossier(${s.id})" class="cp-btn cp-btn-secondary flex-1 !min-h-[40px] !px-2.5 !text-xs" title="View Full Employee Dossier">
              <i class="fa-regular fa-id-card text-[#A8432A]"></i>
              <span>Dossier</span>
            </button>
            ${isAiModeEnabled ? `<button type="button" onclick="openFaceEnrollModal(${s.id}, '${jsFullName}')" class="cp-btn !min-h-[40px] !px-2.5 !text-xs ${hasFace ? 'bg-[#E7F5F1] text-[#0F6B58] hover:bg-[#D5EFE8] border-[#A7DFD2]' : 'bg-white text-[#4B5563] hover:text-[#A8432A] border-[#E2D9CC]'}" title="${hasFace ? 'Update AI Face Biometrics' : 'Enroll AI Face Biometrics'}"><i class="fa-solid fa-user-check"></i><span>${hasFace ? 'Face' : 'Enroll'}</span></button>` : ''}
            <button type="button" onclick="openPermissionsModal(${s.id}, '${jsFullName}', '${jsCode}')" class="cp-btn !min-h-[40px] !px-2.5 !text-xs bg-[#FCEEE9] text-[#A8432A] hover:bg-[#F9DDD4] border-[#F2C9BE]" title="Manage Account Permissions">
              <i class="fa-solid fa-shield-halved"></i>
              <span>Perms</span>
            </button>
            <button type="button" onclick="openStaffModal(${s.id})" class="w-10 h-10 rounded-xl bg-white hover:bg-[#F2ECE1] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] flex items-center justify-center text-xs transition cursor-pointer" title="Edit Staff Profile">
              <i class="fa-solid fa-pen-to-square"></i>
            </button>
            <button type="button" onclick="confirmDeleteStaff(${s.id}, '${jsFullName}')" class="w-10 h-10 rounded-xl bg-[#FEE2E2]/60 hover:bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] flex items-center justify-center text-xs transition cursor-pointer" title="Delete Staff">
              <i class="fa-regular fa-trash-can"></i>
            </button>
          </div>
        </article>`;

      // Mobile Compact Directory Card (< 768px when Table view active)
      mobileHtml += `
        <article class="cp-card p-4 space-y-3">
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              ${renderStaffAvatarHtml(s, 'w-11 h-11', 'text-xs')}
              <div class="min-w-0">
                <button type="button" onclick="openStaffDossier(${s.id})" class="font-extrabold text-[#182026] hover:text-[#A8432A] text-sm truncate text-left block cursor-pointer">
                  ${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}
                </button>
                <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                  <span class="cp-mono cp-num text-[10px] font-bold bg-[#FAF7F2] text-[#182026] px-1.5 py-0.5 rounded border border-[#E2D9CC]">${escapeHtml(s.staff_code)}</span>
                  <span class="text-[11px] font-semibold text-[#4B5563]">${escapeHtml(s.role)}</span>
                </div>
              </div>
            </div>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0 ${statusClass}">${escapeHtml(s.status)}</span>
          </div>
          <div class="grid grid-cols-2 gap-2 text-xs bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC]">
            <div><span class="text-[10px] text-[#5C6470] block">Department</span><span class="font-bold text-[#182026]">${escapeHtml(s.department)}</span></div>
            <div><span class="text-[10px] text-[#5C6470] block">Salary</span><span class="cp-mono cp-num font-bold text-[#182026]">₹${Number(s.salary || 0).toLocaleString('en-IN')}</span></div>
            <div><span class="text-[10px] text-[#5C6470] block">Contact</span><span class="cp-mono cp-num font-bold text-[#0F6B58]">${escapeHtml(s.phone || '-')}</span></div>
            <div><span class="text-[10px] text-[#5C6470] block">Joined</span><span class="cp-mono cp-num font-semibold text-[#4B5563]">${escapeHtml(s.joining_date || '-')}</span></div>
          </div>
          <div class="flex flex-wrap items-center gap-1.5 pt-1">
            <button type="button" onclick="openStaffDossier(${s.id})" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px] !text-xs">Dossier</button>
            <button type="button" onclick="openPermissionsModal(${s.id}, '${jsFullName}', '${jsCode}')" class="cp-btn !min-h-[44px] !px-3 !text-xs bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]">Perms</button>
            <button type="button" onclick="openStaffModal(${s.id})" class="w-11 h-11 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563] flex items-center justify-center cursor-pointer" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
            <button type="button" onclick="confirmDeleteStaff(${s.id}, '${jsFullName}')" class="w-11 h-11 rounded-xl bg-[#FEE2E2]/60 border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center cursor-pointer" title="Delete"><i class="fa-regular fa-trash-can"></i></button>
          </div>
        </article>`;

      // Desktop Table Row Item
      tableHtml += `
        <tr class="hover:bg-[#FAF7F2] transition">
          <td class="py-3 px-4">
            <div class="flex items-center gap-2.5">
              ${renderStaffAvatarHtml(s, 'w-8 h-8', 'text-[11px]')}
              <div>
                <div class="font-extrabold text-[#182026]">${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}</div>
                <div class="text-[11px] cp-mono cp-num text-[#5C6470]">${escapeHtml(s.staff_code)}</div>
              </div>
            </div>
          </td>
          <td class="py-3 px-4">
            <div class="font-bold text-[#182026]">${escapeHtml(s.role)}</div>
            <div class="text-[11px] text-[#5C6470]">${escapeHtml(s.department)}</div>
          </td>
          <td class="py-3 px-4 text-[#4B5563] text-xs cp-num">${escapeHtml(s.shift || 'General')}</td>
          <td class="py-3 px-4 text-right cp-mono cp-num text-xs whitespace-nowrap">
            <a href="tel:${escapeHtml(s.phone || '')}" class="font-bold text-[#0F6B58] hover:underline transition">${escapeHtml(s.phone || '-')}</a>
          </td>
          <td class="py-3 px-4">${userBadge}</td>
          <td class="py-3 px-4 text-right cp-mono cp-num font-bold text-[#182026] whitespace-nowrap">₹${Number(s.salary || 0).toLocaleString('en-IN')}</td>
          <td class="py-3 px-4 text-right cp-mono cp-num text-[#4B5563] text-xs whitespace-nowrap">${escapeHtml(s.joining_date || '-')}</td>
          <td class="py-3 px-4 text-right">
            <div class="flex items-center justify-end gap-1.5">
              <button type="button" onclick="openStaffDossier(${s.id})" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#A8432A] transition flex items-center justify-center cursor-pointer" title="View Dossier">
                <i class="fa-regular fa-id-card"></i>
              </button>
              ${isAiModeEnabled ? `<button type="button" onclick="openFaceEnrollModal(${s.id}, '${jsFullName}')" class="w-8 h-8 rounded-lg border transition flex items-center justify-center cursor-pointer ${hasFace ? 'bg-[#E7F5F1] text-[#0F6B58] hover:bg-[#D5EFE8] border-[#A7DFD2]' : 'bg-[#FAF7F2] hover:bg-[#FCEEE9] text-[#4B5563] hover:text-[#A8432A] border-[#E2D9CC]'}" title="${hasFace ? 'Update AI Face Biometrics' : 'Enroll AI Face Biometrics'}"><i class="fa-solid fa-user-check"></i></button>` : ''}
              <button type="button" onclick="openPermissionsModal(${s.id}, '${jsFullName}', '${jsCode}')" class="px-2.5 py-1.5 rounded-lg bg-[#FCEEE9] hover:bg-[#F9DDD4] text-[#A8432A] font-bold text-xs border border-[#F2C9BE] transition inline-flex items-center gap-1 cursor-pointer" title="Manage Permissions">
                <i class="fa-solid fa-shield-halved"></i> Perms
              </button>
              <button type="button" onclick="openStaffModal(${s.id})" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center cursor-pointer" title="Edit Staff">
                <i class="fa-solid fa-pen-to-square"></i>
              </button>
              <button type="button" onclick="confirmDeleteStaff(${s.id}, '${jsFullName}')" class="w-8 h-8 rounded-lg bg-[#FEE2E2]/60 hover:bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] transition flex items-center justify-center cursor-pointer" title="Delete">
                <i class="fa-regular fa-trash-can"></i>
              </button>
            </div>
          </td>
        </tr>`;
    });

    gridContainer.innerHTML = gridHtml;
    tableBody.innerHTML = tableHtml;
    if (mobileCards) mobileCards.innerHTML = mobileHtml;
  }

  // Quick 1-Click Mark Attendance for Staff
  async function quickMarkStaff(staffId, status) {
    try {
      const res = await fetch('api/staff.php?action=mark_attendance', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          staff_id: staffId,
          date: selectedDate,
          status: status
        })
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Attendance Updated', `Marked as ${status}`, 'success');
        fetchDailySummary();
        fetchStaffList();
      } else {
        showToast('Error', data.message || 'Failed to mark attendance', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Error', 'Connection failed', 'error');
    }
  }

  // Quick Mark All Present
  async function quickMarkAllPresent() {
    const btn = document.getElementById('btn-quick-mark');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Marking...</span>';

    try {
      const res = await fetch('api/staff.php?action=quick_mark_all', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          date: selectedDate,
          status: 'Present'
        })
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Success', data.message, 'success');
        fetchDailySummary();
        fetchStaffList();
      } else {
        showToast('Error', data.message || 'Operation failed', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Error', 'Connection error', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-check-double text-xs"></i> <span>Mark All Present</span>';
    }
  }

  // Open Add / Edit Staff Modal
  async function openStaffModal(staffId = 0) {
    const modal = document.getElementById('modal-staff-form');
    const form = document.getElementById('staff-form');
    form.reset();

    document.getElementById('staff-id').value = staffId;
    const titleEl = document.getElementById('staff-modal-title');
    const iconBg = document.getElementById('staff-modal-icon-bg');
    const pwdHint = document.getElementById('staff-pwd-hint');
    const pwdInput = document.getElementById('staff-password');
    const userFields = document.getElementById('user-account-fields');
    const isUserToggle = document.getElementById('staff-is-user');

    if (staffId > 0) {
      titleEl.textContent = 'Edit Staff Member';
      iconBg.innerHTML = '<i class="fa-solid fa-user-pen"></i>';
      pwdHint.classList.remove('hidden');
      pwdInput.required = false;

      // Fetch current data
      try {
        const res = await fetch(`api/staff.php?action=get_staff_details&id=${staffId}`);
        const data = await res.json();
        if (data.status === 'success' && data.data.staff) {
          const s = data.data.staff;
          document.getElementById('staff-first-name').value = s.first_name || '';
          document.getElementById('staff-last-name').value = s.last_name || '';
          document.getElementById('staff-code').value = s.staff_code || '';
          document.getElementById('staff-gender').value = s.gender || 'Female';
          document.getElementById('staff-dob').value = s.date_of_birth || '';
          document.getElementById('staff-blood-group').value = s.blood_group || '';
          document.getElementById('staff-role').value = s.role || '';
          document.getElementById('staff-department').value = s.department || 'Nursing';
          document.getElementById('staff-shift').value = s.shift || 'Morning (08:00 - 16:00)';
          document.getElementById('staff-joining-date').value = s.joining_date || '';
          document.getElementById('staff-salary').value = s.salary || '';
          document.getElementById('staff-status').value = s.status || 'Active';
          document.getElementById('staff-qualification').value = s.qualification || '';
          document.getElementById('staff-phone').value = s.phone || '';
          document.getElementById('staff-email').value = s.email || '';
          document.getElementById('staff-emergency').value = s.emergency_contact || '';
          document.getElementById('staff-address').value = s.address || '';

          // User account
          const isUser = parseInt(s.is_user) === 1;
          isUserToggle.checked = isUser;
          userFields.classList.toggle('hidden', !isUser);
          document.getElementById('staff-username').value = s.username || '';
          // Smart AI Face Biometrics Section
          const hasFace = !!(s.has_face || (s.avatar && s.avatar.includes('face_')));
          const faceImg = document.getElementById('form-face-avatar-img');
          const faceIcon = document.getElementById('form-face-avatar-icon');
          const faceBadge = document.getElementById('form-face-status-badge');
          const faceHint = document.getElementById('form-face-hint');
          const faceBtnText = document.getElementById('form-face-btn-text');

          if (s.avatar) {
            faceImg.src = s.avatar;
            faceImg.classList.remove('hidden');
            faceIcon.classList.add('hidden');
          } else {
            faceImg.src = '';
            faceImg.classList.add('hidden');
            faceIcon.classList.remove('hidden');
          }

          if (hasFace) {
            faceBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
            faceBadge.innerHTML = '<i class="fa-solid fa-circle-check text-[9px] mr-1"></i>Enrolled';
            faceHint.textContent = 'Active AI face biometric profile is registered and ready for attendance.';
            faceBtnText.textContent = 'Update Face Photo';
          } else {
            faceBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#4B5563] border border-[#E2D9CC]';
            faceBadge.textContent = 'Not Enrolled';
            faceHint.textContent = 'No biometric face enrolled yet. Click to capture live photo.';
            faceBtnText.textContent = 'Enroll Face Photo';
          }
        }
      } catch (e) {
        console.error(e);
      }
    } else {
      titleEl.textContent = 'Add New Staff Member';
      iconBg.innerHTML = '<i class="fa-solid fa-user-plus"></i>';
      pwdHint.classList.add('hidden');
      document.getElementById('staff-joining-date').value = new Date().toISOString().split('T')[0];
      isUserToggle.checked = false;
      userFields.classList.add('hidden');

      // Reset face section for new staff
      const faceImg = document.getElementById('form-face-avatar-img');
      const faceIcon = document.getElementById('form-face-avatar-icon');
      const faceBadge = document.getElementById('form-face-status-badge');
      const faceHint = document.getElementById('form-face-hint');
      const faceBtnText = document.getElementById('form-face-btn-text');
      if (faceImg) {
        faceImg.src = '';
        faceImg.classList.add('hidden');
      }
      if (faceIcon) faceIcon.classList.remove('hidden');
      if (faceBadge) {
        faceBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-[#4B5563] border border-[#E2D9CC]';
        faceBadge.textContent = 'New Staff';
      }
      if (faceHint) faceHint.textContent = 'Save this staff member first, then you can enroll their face biometrics.';
      if (faceBtnText) faceBtnText.textContent = 'Enroll Face Photo';
    }

    modal.classList.remove('hidden');
  }

  function triggerFaceEnrollFromForm() {
    const staffId = parseInt(document.getElementById('staff-id').value) || 0;
    const firstName = document.getElementById('staff-first-name').value.trim();
    const lastName = document.getElementById('staff-last-name').value.trim();
    const fullName = (firstName + ' ' + lastName).trim() || 'Staff Member';

    if (!staffId) {
      showToast('Save Required', 'Please save the staff details first before capturing face biometrics.', 'warning');
      return;
    }
    closeStaffModal();
    openFaceEnrollModal(staffId, fullName);
  }

  function closeStaffModal() {
    document.getElementById('modal-staff-form').classList.add('hidden');
  }

  function toggleUserAccountFields(checked) {
    const fields = document.getElementById('user-account-fields');
    fields.classList.toggle('hidden', !checked);
    const pwdInput = document.getElementById('staff-password');
    const staffId = parseInt(document.getElementById('staff-id').value);
    if (checked && staffId === 0) {
      pwdInput.required = true;
    } else {
      pwdInput.required = false;
    }
  }

  function togglePasswordVisibility(fieldId) {
    const input = document.getElementById(fieldId);
    if (input.type === 'password') {
      input.type = 'text';
    } else {
      input.type = 'password';
    }
  }

  // Handle Staff Save Submit
  async function handleStaffSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-staff');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

    const isUser = document.getElementById('staff-is-user').checked ? 1 : 0;
    const username = document.getElementById('staff-username').value.trim();
    const password = document.getElementById('staff-password').value;

    if (isUser && !username) {
      showToast('Validation Error', 'Username is required when granting portal access.', 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>Save Staff Member</span>';
      return;
    }

    const payload = {
      id: parseInt(document.getElementById('staff-id').value),
      first_name: document.getElementById('staff-first-name').value.trim(),
      last_name: document.getElementById('staff-last-name').value.trim(),
      staff_code: document.getElementById('staff-code').value.trim(),
      gender: document.getElementById('staff-gender').value,
      date_of_birth: document.getElementById('staff-dob').value,
      blood_group: document.getElementById('staff-blood-group').value,
      role: document.getElementById('staff-role').value.trim(),
      department: document.getElementById('staff-department').value,
      shift: document.getElementById('staff-shift').value,
      joining_date: document.getElementById('staff-joining-date').value,
      salary: document.getElementById('staff-salary').value,
      status: document.getElementById('staff-status').value,
      qualification: document.getElementById('staff-qualification').value.trim(),
      phone: document.getElementById('staff-phone').value.trim(),
      email: document.getElementById('staff-email').value.trim(),
      emergency_contact: document.getElementById('staff-emergency').value.trim(),
      address: document.getElementById('staff-address').value.trim(),
      is_user: isUser,
      username: username,
      password: password
    };

    try {
      const res = await fetch('api/staff.php?action=save_staff', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Success', data.message, 'success');
        closeStaffModal();
        fetchDailySummary();
        fetchStaffList();
        if (currentView === 'portal') {
          loadPortalOverview();
          loadPortalActivity();
        } else if (currentView === 'permissions') {
          loadPermissionsMatrix();
        } else if (currentView === 'biometrics') {
          loadBiometricsRoster();
        }
      } else {
        showToast('Save Failed', data.message || 'Error occurred', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Error', 'Server connection error', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>Save Staff Member</span>';
    }
  }

  // Confirm and Delete Staff
  function confirmDeleteStaff(staffId, staffName) {
    openConfirmModal(
      'Delete Staff Member?',
      'This will remove employee information and associated attendance history.',
      `<div class="p-3 bg-[#FEE2E2]/60 border border-[#FCA5A5] rounded-xl text-xs text-[#C81E1E]">
        <p class="font-bold">Staff Member: <span class="font-extrabold">${escapeHtml(staffName)}</span></p>
        <p class="mt-1">All attendance tracking, portal credentials, and records will be deleted immediately.</p>
      </div>`,
      async () => {
        try {
          const res = await fetch('api/staff.php?action=delete_staff', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: staffId })
          });
          const data = await res.json();
          if (data.status === 'success') {
            showToast('Deleted', data.message, 'success');
            closeConfirmModal();
            fetchDailySummary();
            fetchStaffList();
            if (currentView === 'portal') {
              loadPortalOverview();
              loadPortalActivity();
            } else if (currentView === 'permissions') {
              loadPermissionsMatrix();
            } else if (currentView === 'biometrics') {
              loadBiometricsRoster();
            }
          } else {
            showToast('Delete Failed', data.message || 'Could not delete staff member', 'error');
          }
        } catch (e) {
          console.error(e);
          showToast('Error', 'Connection failed', 'error');
        }
      },
      'danger'
    );
  }

  // Open Staff Dossier Modal
  async function openStaffDossier(staffId) {
    activeDossierStaffId = staffId;
    const modal = document.getElementById('modal-staff-dossier');
    modal.classList.remove('hidden');

    const histBody = document.getElementById('dossier-history-body');
    const histMobile = document.getElementById('dossier-history-mobile');
    if (histBody) {
      histBody.innerHTML = `
        <tr>
          <td colspan="6" class="p-3">
            <div class="space-y-2">
              <div class="cp-skel h-7 w-full rounded-lg"></div>
              <div class="cp-skel h-7 w-full rounded-lg"></div>
              <div class="cp-skel h-7 w-full rounded-lg"></div>
            </div>
          </td>
        </tr>`;
    }
    if (histMobile) {
      histMobile.innerHTML = `
        <div class="cp-card p-3 space-y-2"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-3 w-2/3"></div></div>
        <div class="cp-card p-3 space-y-2"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-3 w-2/3"></div></div>`;
    }

    try {
      const res = await fetch(`api/staff.php?action=get_staff_details&id=${staffId}`);
      const data = await res.json();
      if (data.status === 'success') {
        const s = data.data.staff;
        const st = data.data.stats;
        const hist = data.data.history || [];

        const initials = (((s.first_name ? s.first_name[0] : '') + (s.last_name ? s.last_name[0] : '')) || 'ST').toUpperCase();
        const avatarImg = document.getElementById('dossier-avatar-img');
        const avatarText = document.getElementById('dossier-avatar');
        if (s.avatar) {
          avatarImg.src = s.avatar;
          avatarImg.classList.remove('hidden');
          avatarText.classList.add('hidden');
        } else {
          avatarImg.src = '';
          avatarImg.classList.add('hidden');
          avatarText.classList.remove('hidden');
          avatarText.textContent = initials;
        }

        document.getElementById('dossier-name').textContent = `${s.first_name} ${s.last_name}`;
        document.getElementById('dossier-code').textContent = s.staff_code;
        document.getElementById('dossier-subheading').textContent = `${s.role} • ${s.department}`;

        // Face biometrics dossier elements
        const hasFace = !!(s.has_face || (s.avatar && s.avatar.includes('face_')));
        const faceBadge = document.getElementById('dossier-face-badge');
        const faceBtnText = document.getElementById('dossier-face-btn-text');
        const facePhoto = document.getElementById('dossier-face-photo');
        const facePlaceholderIcon = document.getElementById('dossier-face-placeholder-icon');
        const faceStatusPill = document.getElementById('dossier-face-status-pill');
        const faceDesc = document.getElementById('dossier-face-desc');
        const faceActionText = document.getElementById('dossier-face-action-text');

        if (hasFace) {
          if (faceBadge) faceBadge.classList.remove('hidden');
          if (faceBtnText) faceBtnText.textContent = 'Face Enrolled';
          if (s.avatar && facePhoto) {
            facePhoto.src = s.avatar;
            facePhoto.classList.remove('hidden');
            if (facePlaceholderIcon) facePlaceholderIcon.classList.add('hidden');
          } else if (facePhoto) {
            facePhoto.classList.add('hidden');
            if (facePlaceholderIcon) facePlaceholderIcon.classList.remove('hidden');
          }
          if (faceStatusPill) {
            faceStatusPill.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
            faceStatusPill.innerHTML = '<i class="fa-solid fa-circle-check text-[9px] mr-1"></i>AI Face Active';
          }
          if (faceDesc) faceDesc.textContent = 'Face biometric profile registered & ready for high-speed AI camera attendance.';
          if (faceActionText) faceActionText.textContent = 'Re-Capture Face';
        } else {
          if (faceBadge) faceBadge.classList.add('hidden');
          if (faceBtnText) faceBtnText.textContent = 'Enroll Face';
          if (facePhoto) {
            facePhoto.classList.add('hidden');
            if (facePlaceholderIcon) facePlaceholderIcon.classList.remove('hidden');
          }
          if (faceStatusPill) {
            faceStatusPill.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]';
            faceStatusPill.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-[9px] mr-1"></i>Not Registered';
          }
          if (faceDesc) faceDesc.textContent = 'No biometric face enrolled yet. Enroll face profile to enable smart 1-second auto punch.';
          if (faceActionText) faceActionText.textContent = 'Enroll Face Now';
        }

        // Status badge
        const statusEl = document.getElementById('dossier-status-pill');
        statusEl.textContent = s.status;
        statusEl.className = s.status === 'Active' ? 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]' : 'text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#FAF7F2] text-[#4B5563] border border-[#CBBFA9]';

        // User tag
        const userTag = document.getElementById('dossier-user-tag');
        if (s.is_user) {
          userTag.innerHTML = `
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px] font-bold cp-mono">
              <i class="fa-solid fa-key text-[10px]"></i> Portal User: @${escapeHtml(s.username || '')}
            </span>`;
        } else {
          userTag.innerHTML = `<span class="text-[11px] text-[#5C6470] font-medium">No portal login account</span>`;
        }

        // Stats
        document.getElementById('dossier-stat-rate').textContent = `${st.attendance_rate || 0}%`;
        document.getElementById('dossier-stat-present').textContent = st.present_count || 0;
        document.getElementById('dossier-stat-late').textContent = `+${st.late_count || 0} late`;
        document.getElementById('dossier-stat-absent').textContent = st.absent_count || 0;
        document.getElementById('dossier-stat-leave').textContent = `+${st.leave_count || 0} leave`;
        document.getElementById('dossier-stat-hours').textContent = `${parseFloat(st.total_hours || 0).toFixed(1)}`;

        // Bio details
        document.getElementById('dossier-phone').textContent = s.phone || '-';
        document.getElementById('dossier-email').textContent = s.email || '-';
        document.getElementById('dossier-shift').textContent = s.shift || 'General';
        document.getElementById('dossier-joining').textContent = s.joining_date || '-';
        document.getElementById('dossier-blood').textContent = s.blood_group || '-';
        document.getElementById('dossier-salary').textContent = s.salary ? `₹${Number(s.salary).toLocaleString('en-IN')}/mo` : '-';
        document.getElementById('dossier-emergency').textContent = s.emergency_contact || '-';
        document.getElementById('dossier-user-login').textContent = s.is_user ? `@${s.username}` : 'Disabled';
        document.getElementById('dossier-qualification').textContent = s.qualification || '-';
        document.getElementById('dossier-address').textContent = s.address || '-';

        // 30-Day History Table & Mobile Cards
        if (!hist.length) {
          histBody.innerHTML = `<tr><td colspan="6" class="text-center py-6 text-[#5C6470]">No attendance records in the last 30 days.</td></tr>`;
          if (histMobile) histMobile.innerHTML = `<div class="cp-card p-4 text-center text-xs text-[#5C6470]">No attendance records in the last 30 days.</div>`;
        } else {
          let hHtml = '';
          let hMobileHtml = '';
          hist.forEach(h => {
            let badgeClass = 'bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
            if (h.status === 'Late') badgeClass = 'bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]';
            if (h.status === 'Half Day') badgeClass = 'bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]';
            if (h.status === 'Absent') badgeClass = 'bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]';
            if (h.status === 'On Leave') badgeClass = 'bg-[#FAF7F2] text-[#182026] border border-[#CBBFA9]';

            const inT = h.check_in_time ? h.check_in_time.substring(0, 5) : '--:--';
            const outT = h.check_out_time ? h.check_out_time.substring(0, 5) : '--:--';
            const hrsStr = `${parseFloat(h.working_hours || 0).toFixed(1)}h`;

            hHtml += `
              <tr class="hover:bg-[#FAF7F2] transition">
                <td class="py-2.5 px-3 cp-mono cp-num font-bold text-[#182026]">${escapeHtml(h.date)}</td>
                <td class="py-2.5 px-3">
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${badgeClass}">${escapeHtml(h.status)}</span>
                </td>
                <td class="py-2.5 px-3 text-right cp-mono cp-num text-[11px] text-[#4B5563]">${inT} - ${outT}</td>
                <td class="py-2.5 px-3 text-right cp-mono cp-num font-bold text-[#182026]">${hrsStr}</td>
                <td class="py-2.5 px-3 text-[#4B5563] truncate max-w-[160px]">${escapeHtml(h.notes || '-')}</td>
                <td class="py-2.5 px-3 text-right text-[#5C6470] text-[11px]">${escapeHtml(h.marked_by || 'Admin')}</td>
              </tr>`;

            hMobileHtml += `
              <div class="cp-card p-3 space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                  <span class="cp-mono cp-num font-extrabold text-[#182026]">${escapeHtml(h.date)}</span>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${badgeClass}">${escapeHtml(h.status)}</span>
                </div>
                <div class="flex items-center justify-between text-[11px] text-[#4B5563]">
                  <span class="cp-mono cp-num">${inT} - ${outT}</span>
                  <span class="cp-mono cp-num font-bold text-[#182026]">${hrsStr}</span>
                </div>
                ${h.notes ? `<div class="text-[11px] text-[#4B5563] truncate">${escapeHtml(h.notes)}</div>` : ''}
              </div>`;
          });
          histBody.innerHTML = hHtml;
          if (histMobile) histMobile.innerHTML = hMobileHtml;
        }
      }
    } catch (e) {
      console.error(e);
    }
  }

  function closeDossierModal() {
    document.getElementById('modal-staff-dossier').classList.add('hidden');
  }

  function editStaffFromDossier() {
    closeDossierModal();
    if (activeDossierStaffId) {
      openStaffModal(activeDossierStaffId);
    }
  }

  // Open Attendance Edit Modal (Specific Times & Remarks)
  function openAttendanceEditModal(staffId, date, staffName) {
    const s = staffList.find(item => item.id == staffId);
    document.getElementById('edit-att-staff-id').value = staffId;
    document.getElementById('edit-att-date').value = date;
    document.getElementById('edit-att-subtitle').textContent = `${staffName} • ${date}`;

    const currentStatus = (s && s.att_status) ? s.att_status : 'Present';
    const radios = document.querySelectorAll('input[name="att_status_radio"]');
    radios.forEach(r => {
      r.checked = r.value === currentStatus;
    });

    const inTime = (s && s.check_in_time) ? s.check_in_time.substring(0, 5) : '08:00';
    const outTime = (s && s.check_out_time) ? s.check_out_time.substring(0, 5) : '16:00';
    const notes = (s && s.att_notes) ? s.att_notes : '';

    document.getElementById('edit-att-check-in').value = inTime;
    document.getElementById('edit-att-check-out').value = outTime;
    document.getElementById('edit-att-notes').value = notes;

    const timeBox = document.getElementById('att-times-container');
    if (currentStatus === 'Absent' || currentStatus === 'On Leave') {
      timeBox.classList.add('opacity-40', 'pointer-events-none');
    } else {
      timeBox.classList.remove('opacity-40', 'pointer-events-none');
    }

    document.getElementById('modal-attendance-edit').classList.remove('hidden');
  }

  function closeAttendanceEditModal() {
    document.getElementById('modal-attendance-edit').classList.add('hidden');
  }

  async function handleAttendanceEditSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-attendance-record');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

    const staffId = parseInt(document.getElementById('edit-att-staff-id').value);
    const date = document.getElementById('edit-att-date').value;
    const selectedRadio = document.querySelector('input[name="att_status_radio"]:checked');
    const status = selectedRadio ? selectedRadio.value : 'Present';

    const checkIn = document.getElementById('edit-att-check-in').value;
    const checkOut = document.getElementById('edit-att-check-out').value;
    const notes = document.getElementById('edit-att-notes').value.trim();

    try {
      const res = await fetch('api/staff.php?action=mark_attendance', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          staff_id: staffId,
          date: date,
          status: status,
          check_in_time: checkIn ? `${checkIn}:00` : null,
          check_out_time: checkOut ? `${checkOut}:00` : null,
          notes: notes
        })
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Success', data.message, 'success');
        closeAttendanceEditModal();
        fetchDailySummary();
        fetchStaffList();
      } else {
        showToast('Error', data.message || 'Failed to save', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Error', 'Connection failed', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Save Attendance</span>';
    }
  }

  // Fetch & Render Monthly Attendance Matrix Sheet
  async function fetchMonthlySheet() {
    document.getElementById('monthly-sheet-badge').textContent = selectedMonth;
    const tbody = document.getElementById('monthly-table-body');
    const mobileContainer = document.getElementById('monthly-mobile-cards');

    if (tbody) {
      tbody.innerHTML = `
        <tr>
          <td colspan="36" class="p-4">
            <div class="space-y-2.5">
              <div class="cp-skel-row"><div class="cp-skel w-7 h-7 rounded-md shrink-0"></div><div class="flex-1"><div class="cp-skel h-3.5 w-1/3"></div></div><div class="cp-skel h-6 w-48 rounded-md"></div></div>
              <div class="cp-skel-row"><div class="cp-skel w-7 h-7 rounded-md shrink-0"></div><div class="flex-1"><div class="cp-skel h-3.5 w-2/5"></div></div><div class="cp-skel h-6 w-48 rounded-md"></div></div>
            </div>
          </td>
        </tr>`;
    }
    if (window.HospitalPreloader && mobileContainer) {
      HospitalPreloader.renderSkeleton(mobileContainer, 'cards', 3);
      HospitalPreloader.show({
        title: 'Monthly Attendance Matrix',
        subtitle: `Compiling ${selectedMonth} hospital attendance records...`,
        onRetry: fetchMonthlySheet
      });
    }

    try {
      const res = await fetch(`api/staff.php?action=get_monthly_sheet&month=${selectedMonth}`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const data = await res.json();
      if (data.status === 'success') {
        monthlyData = data;
        renderMonthlySheet(data);
        if (window.HospitalPreloader) {
          HospitalPreloader.clearSkeleton('monthly-mobile-cards');
          HospitalPreloader.setSuccess(`Loaded monthly matrix for ${selectedMonth}.`);
        }
      } else {
        throw new Error(data.message || 'Failed to load month sheet');
      }
    } catch (err) {
      console.error(err);
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Monthly Matrix Unavailable',
          message: 'Could not load monthly attendance data.',
          detail: err.message || 'Connection failed',
          onRetry: fetchMonthlySheet
        });
      }
    }
  }

  function renderMonthlySheet(data) {
    const thead = document.getElementById('monthly-table-header');
    const tbody = document.getElementById('monthly-table-body');
    const mobileContainer = document.getElementById('monthly-mobile-cards');
    const daysInMonth = data.days_in_month;
    const mStaffList = data.staff || [];
    const matrix = data.matrix || {};

    const [year, mon] = selectedMonth.split('-').map(Number);

    // Build Header
    let hHtml = `
      <tr>
        <th class="py-3 px-3 text-left min-w-[200px] sticky left-0 bg-[#FAF7F2] z-30 border-r border-[#E2D9CC]">Staff Member</th>
        <th class="py-3 px-3 text-left min-w-[120px]">Dept</th>`;

    for (let d = 1; d <= daysInMonth; d++) {
      const dateObj = new Date(year, mon - 1, d);
      const dayName = dateObj.toLocaleDateString('en-US', { weekday: 'narrow' });
      const isWeekend = dateObj.getDay() === 0 || dateObj.getDay() === 6;
      hHtml += `
        <th class="py-2 px-1 text-center w-8 min-w-[32px] cp-num ${isWeekend ? 'bg-[#F2ECE1] text-[#C81E1E]' : 'text-[#4B5563]'}">
          <div class="text-[9px] font-semibold uppercase">${dayName}</div>
          <div class="text-[11px] font-extrabold">${d}</div>
        </th>`;
    }

    hHtml += `
        <th class="py-3 px-2 text-center bg-[#E7F5F1] text-[#0F6B58] min-w-[36px]" title="Present">P</th>
        <th class="py-3 px-2 text-center bg-[#FEF3C7] text-[#78350F] min-w-[36px]" title="Late">L</th>
        <th class="py-3 px-2 text-center bg-[#EFF6FF] text-[#1D4ED8] min-w-[36px]" title="Half Day">H</th>
        <th class="py-3 px-2 text-center bg-[#FEE2E2] text-[#C81E1E] min-w-[36px]" title="Absent">A</th>
        <th class="py-3 px-2 text-center bg-[#FAF7F2] text-[#182026] min-w-[36px]" title="Leave">V</th>
        <th class="py-3 px-2 text-right bg-[#FAF7F2] text-[#182026] min-w-[54px]">Hours</th>
        <th class="py-3 px-3 text-right bg-[#FCEEE9] text-[#A8432A] min-w-[65px]">Rate</th>
      </tr>`;
    thead.innerHTML = hHtml;

    // Build Rows
    if (!mStaffList.length) {
      tbody.innerHTML = `<tr><td colspan="${daysInMonth + 9}" class="text-center py-10 text-[#5C6470]">No active staff members found.</td></tr>`;
      if (mobileContainer) mobileContainer.innerHTML = `<div class="cp-card p-6 text-center text-xs font-bold text-[#5C6470]">No active staff members found.</div>`;
      return;
    }

    let bHtml = '';
    let mobileHtml = '';
    mStaffList.forEach(s => {
      const sid = s.id;
      const summ = s.summary || { present: 0, late: 0, half_day: 0, absent: 0, leave: 0, total_hours: 0, attendance_rate: 0 };
      const initials = `${(s.first_name && s.first_name[0]) || ''}${(s.last_name && s.last_name[0]) || ''}`.toUpperCase() || 'ST';

      bHtml += `
        <tr class="hover:bg-[#FAF7F2] transition group">
          <td class="py-2.5 px-3 sticky left-0 bg-white group-hover:bg-[#FAF7F2] z-10 border-r border-[#E2D9CC]">
            <div class="flex items-center gap-2">
              <span class="w-6 h-6 rounded-md bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-[10px] flex items-center justify-center shrink-0">
                ${escapeHtml(initials)}
              </span>
              <div class="truncate">
                <button type="button" onclick="openStaffDossier(${s.id})" class="font-extrabold text-[#182026] hover:text-[#A8432A] truncate text-xs transition text-left block cursor-pointer">
                  ${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}
                </button>
                <span class="text-[10px] cp-mono cp-num text-[#5C6470]">${escapeHtml(s.staff_code)}</span>
              </div>
            </div>
          </td>
          <td class="py-2.5 px-3 text-[#4B5563] text-[11px] font-medium truncate max-w-[120px]">
            ${escapeHtml(s.department)}
          </td>`;

      // Day Cells
      for (let d = 1; d <= daysInMonth; d++) {
        const dateObj = new Date(year, mon - 1, d);
        const isWeekend = dateObj.getDay() === 0 || dateObj.getDay() === 6;
        const record = (matrix[sid] && matrix[sid][d]) ? matrix[sid][d] : null;

        let cellContent = `<span class="text-[#CBBFA9] text-[10px] cp-mono">-</span>`;
        if (record) {
          const st = record.status;
          const tooltip = escapeHtml(`${st} (${record.in ? record.in.substring(0, 5) : ''}-${record.out ? record.out.substring(0, 5) : ''}) ${record.hrs}h`);

          if (st === 'Present') cellContent = `<span class="w-6 h-6 rounded font-extrabold cp-mono text-[10px] bg-[#0F6B58] text-white flex items-center justify-center mx-auto" title="${tooltip}">P</span>`;
          else if (st === 'Late') cellContent = `<span class="w-6 h-6 rounded font-extrabold cp-mono text-[10px] bg-[#B45309] text-white flex items-center justify-center mx-auto" title="${tooltip}">L</span>`;
          else if (st === 'Half Day') cellContent = `<span class="w-6 h-6 rounded font-extrabold cp-mono text-[10px] bg-[#1D4ED8] text-white flex items-center justify-center mx-auto" title="${tooltip}">H</span>`;
          else if (st === 'Absent') cellContent = `<span class="w-6 h-6 rounded font-extrabold cp-mono text-[10px] bg-[#C81E1E] text-white flex items-center justify-center mx-auto" title="${tooltip}">A</span>`;
          else if (st === 'On Leave') cellContent = `<span class="w-6 h-6 rounded font-extrabold cp-mono text-[10px] bg-[#182026] text-white flex items-center justify-center mx-auto" title="${tooltip}">V</span>`;
        }

        bHtml += `
          <td class="py-2 px-1 text-center ${isWeekend ? 'bg-[#FAF7F2]' : ''}">
            ${cellContent}
          </td>`;
      }

      // Summary columns
      bHtml += `
          <td class="py-2 px-2 text-center cp-num font-bold text-[#0F6B58] bg-[#E7F5F1]/40 text-xs">${summ.present}</td>
          <td class="py-2 px-2 text-center cp-num font-bold text-[#B45309] bg-[#FEF3C7]/40 text-xs">${summ.late}</td>
          <td class="py-2 px-2 text-center cp-num font-bold text-[#1D4ED8] bg-[#EFF6FF]/40 text-xs">${summ.half_day}</td>
          <td class="py-2 px-2 text-center cp-num font-bold text-[#C81E1E] bg-[#FEE2E2]/40 text-xs">${summ.absent}</td>
          <td class="py-2 px-2 text-center cp-num font-bold text-[#182026] bg-[#FAF7F2] text-xs">${summ.leave}</td>
          <td class="py-2 px-2 text-right cp-mono cp-num font-bold text-[#182026] text-xs">${summ.total_hours}</td>
          <td class="py-2 px-3 text-right cp-mono cp-num font-extrabold text-[#A8432A] bg-[#FCEEE9]/50 text-xs">${summ.attendance_rate}%</td>
        </tr>`;

      // Mobile Monthly Summary Card (< 768px)
      mobileHtml += `
        <article class="cp-card p-4 space-y-3">
          <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
              <span class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-xs flex items-center justify-center shrink-0">${escapeHtml(initials)}</span>
              <div class="min-w-0">
                <button type="button" onclick="openStaffDossier(${s.id})" class="font-extrabold text-[#182026] text-sm truncate text-left block cursor-pointer">${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)}</button>
                <span class="cp-mono cp-num text-[11px] text-[#5C6470]">${escapeHtml(s.staff_code)} &bull; ${escapeHtml(s.department)}</span>
              </div>
            </div>
            <div class="text-right shrink-0">
              <span class="cp-pill cp-num cp-mono text-xs bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">${summ.attendance_rate}%</span>
              <span class="cp-mono cp-num text-[11px] font-bold text-[#4B5563] block mt-1">${summ.total_hours}h total</span>
            </div>
          </div>
          <div class="grid grid-cols-5 gap-1.5 text-center text-xs">
            <div class="p-2 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2]"><span class="block text-[9px] font-bold text-[#0F6B58]">P</span><strong class="cp-num text-[#0F6B58]">${summ.present}</strong></div>
            <div class="p-2 rounded-xl bg-[#FEF3C7] border border-[#FCD34D]"><span class="block text-[9px] font-bold text-[#78350F]">L</span><strong class="cp-num text-[#B45309]">${summ.late}</strong></div>
            <div class="p-2 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE]"><span class="block text-[9px] font-bold text-[#1D4ED8]">H</span><strong class="cp-num text-[#1D4ED8]">${summ.half_day}</strong></div>
            <div class="p-2 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5]"><span class="block text-[9px] font-bold text-[#C81E1E]">A</span><strong class="cp-num text-[#C81E1E]">${summ.absent}</strong></div>
            <div class="p-2 rounded-xl bg-[#FAF7F2] border border-[#CBBFA9]"><span class="block text-[9px] font-bold text-[#4B5563]">V</span><strong class="cp-num text-[#182026]">${summ.leave}</strong></div>
          </div>
          <button type="button" onclick="openStaffDossier(${s.id})" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
            <i class="fa-regular fa-id-card text-[#A8432A]"></i> View 30-Day Punch History
          </button>
        </article>`;
    });

    tbody.innerHTML = bHtml;
    if (mobileContainer) mobileContainer.innerHTML = mobileHtml;
  }

  // Export Helpers
  function exportCurrentViewCSV() {
    document.getElementById('tools-menu').classList.add('hidden');
    if (currentView === 'monthly') {
      exportMonthlyCSV();
    } else {
      exportRosterCSV();
    }
  }

  function exportRosterCSV() {
    if (!staffList.length) {
      showToast('Export Empty', 'No staff records to export.', 'error');
      return;
    }

    let csv = "Staff Code,Full Name,Role,Department,Shift,Phone,Status,Date,Attendance Status,Check-In,Check-Out,Hours,Remarks\n";
    staffList.forEach(s => {
      const row = [
        `"${s.staff_code}"`,
        `"${s.first_name} ${s.last_name}"`,
        `"${s.role}"`,
        `"${s.department}"`,
        `"${s.shift || ''}"`,
        `"${s.phone || ''}"`,
        `"${s.status}"`,
        `"${selectedDate}"`,
        `"${s.att_status || 'Unmarked'}"`,
        `"${s.check_in_time || ''}"`,
        `"${s.check_out_time || ''}"`,
        `"${s.working_hours || '0'}"`,
        `"${(s.att_notes || '').replace(/"/g, '""')}"`
      ];
      csv += row.join(',') + "\n";
    });

    downloadCSV(csv, `Hospital_Staff_Attendance_${selectedDate}.csv`);
  }

  function exportMonthlyCSV() {
    if (!monthlyData || !monthlyData.staff) {
      showToast('Export Error', 'Monthly data not loaded yet.', 'error');
      return;
    }

    const days = monthlyData.days_in_month;
    let header = ["Staff Code", "Full Name", "Department", "Role"];
    for (let d = 1; d <= days; d++) {
      header.push(`Day ${d}`);
    }
    header.push("Present", "Late", "Half Day", "Absent", "Leave", "Total Hours", "Attendance Rate %");

    let csv = header.join(',') + "\n";

    monthlyData.staff.forEach(s => {
      const sid = s.id;
      const summ = s.summary || {};
      let row = [
        `"${s.staff_code}"`,
        `"${s.first_name} ${s.last_name}"`,
        `"${s.department}"`,
        `"${s.role}"`
      ];

      for (let d = 1; d <= days; d++) {
        const rec = (monthlyData.matrix[sid] && monthlyData.matrix[sid][d]) ? monthlyData.matrix[sid][d] : null;
        row.push(`"${rec ? rec.status : '-'}"`);
      }

      row.push(
        summ.present || 0,
        summ.late || 0,
        summ.half_day || 0,
        summ.absent || 0,
        summ.leave || 0,
        summ.total_hours || 0,
        `"${summ.attendance_rate || 0}%"`
      );

      csv += row.join(',') + "\n";
    });

    downloadCSV(csv, `Hospital_Attendance_Sheet_${selectedMonth}.csv`);
  }

  function downloadCSV(csvContent, fileName) {
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");
    const url = URL.createObjectURL(blob);
    link.setAttribute("href", url);
    link.setAttribute("download", fileName);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  // HTML sanitization helper
  function escapeHtml(text) {
    if (!text) return '';
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // =================================================================
  // SMART AI FACE ENROLLMENT CONTROLLER
  // =================================================================
  let enrollModelsLoaded = false;
  let enrollMediaStream = null;
  let enrollCurrentStaff = null;
  let enrollCurrentDescriptor = null;
  let enrollCurrentSnapshot = null;
  let enrollCameraFacing = 'user';
  let enrollDetectLoopActive = false;
  let enrollIsProcessing = false;

  async function loadEnrollModels() {
    if (enrollModelsLoaded) return true;
    const badgeText = document.getElementById('enroll-camera-badge-text');
    if (badgeText) badgeText.textContent = 'Loading AI Models...';
    try {
      if (typeof faceapi === 'undefined') {
        console.error('faceapi is not defined');
        return false;
      }
      await Promise.all([
        faceapi.nets.ssdMobilenetv1.loadFromUri('models'),
        faceapi.nets.faceLandmark68Net.loadFromUri('models'),
        faceapi.nets.faceRecognitionNet.loadFromUri('models')
      ]);
      enrollModelsLoaded = true;
      if (badgeText) badgeText.textContent = 'AI Models Ready';
      return true;
    } catch (err) {
      console.error('Failed to load face-api models:', err);
      if (badgeText) badgeText.textContent = 'Model Load Failed';
      showToast('AI Model Error', 'Could not load biometric models from /models directory.', 'error');
      return false;
    }
  }

  async function openFaceEnrollModal(staffId = 0, staffName = '') {
    const modal = document.getElementById('modal-face-enroll');
    if (!modal) return;
    modal.classList.remove('hidden');

    retakeEnrollSnapshot();

    const selectContainer = document.getElementById('enroll-staff-select-container');
    const selectEl = document.getElementById('enroll-staff-select');

    if (!staffList || staffList.length === 0) {
      await fetchStaffList();
    }

    const sid = parseInt(staffId) || 0;
    if (sid > 0) {
      if (selectContainer) selectContainer.classList.add('hidden');
      let target = staffList.find(s => parseInt(s.id) === sid);
      if (!target) {
        try {
          const res = await fetch(`api/staff.php?action=get_staff_details&id=${sid}`);
          const data = await res.json();
          if (data.status === 'success' && data.data.staff) {
            target = data.data.staff;
          }
        } catch (e) {
          console.error(e);
        }
      }
      setEnrollTargetStaff(target || { id: sid, first_name: staffName || 'Staff', last_name: '', staff_code: 'STF-' + sid });
    } else {
      // Generic open: show staff selector dropdown
      if (selectContainer) selectContainer.classList.remove('hidden');
      if (selectEl) {
        let optHtml = '<option value="">-- Choose Staff Member --</option>';
        staffList.forEach(s => {
          const hasF = !!(s.has_face || (s.avatar && s.avatar.includes('face_')));
          optHtml += `<option value="${s.id}">${escapeHtml(s.first_name)} ${escapeHtml(s.last_name)} (${escapeHtml(s.staff_code)}) ${hasF ? '✓ Enrolled' : ''}</option>`;
        });
        selectEl.innerHTML = optHtml;

        if (staffList.length > 0) {
          selectEl.value = staffList[0].id;
          setEnrollTargetStaff(staffList[0]);
        } else {
          setEnrollTargetStaff(null);
        }
      }
    }

    await loadEnrollModels();
    await startEnrollCamera();
  }

  function setEnrollTargetStaff(s) {
    enrollCurrentStaff = s;
    const nameEl = document.getElementById('enroll-staff-name');
    const badgeEl = document.getElementById('enroll-staff-status-badge');
    const codeEl = document.getElementById('enroll-staff-code');
    const deptEl = document.getElementById('enroll-staff-dept');
    const roleEl = document.getElementById('enroll-staff-role');
    const avatarImg = document.getElementById('enroll-staff-avatar-img');
    const avatarInit = document.getElementById('enroll-staff-avatar-initials');
    const delBtn = document.getElementById('btn-delete-face');

    if (!s) {
      if (nameEl) nameEl.textContent = 'Select Staff Member';
      if (badgeEl) {
        badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-[#4B5563] border border-[#E2D9CC]';
        badgeEl.textContent = 'None';
      }
      if (codeEl) codeEl.textContent = '---';
      if (deptEl) deptEl.textContent = '---';
      if (roleEl) roleEl.textContent = '---';
      if (avatarImg) avatarImg.classList.add('hidden');
      if (avatarInit) {
        avatarInit.classList.remove('hidden');
        avatarInit.textContent = '--';
      }
      if (delBtn) delBtn.classList.add('hidden');
      return;
    }

    const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim() || 'Staff Member';
    const initials = (((s.first_name ? s.first_name[0] : '') + (s.last_name ? s.last_name[0] : '')) || 'ST').toUpperCase();
    const hasFace = !!(s.has_face || (s.avatar && s.avatar.includes('face_')));

    if (nameEl) nameEl.textContent = fullName;
    if (codeEl) codeEl.textContent = s.staff_code || ('STF-' + s.id);
    if (deptEl) deptEl.textContent = s.department || 'General';
    if (roleEl) roleEl.textContent = s.role || 'Staff';

    if (s.avatar && avatarImg && avatarInit) {
      avatarImg.src = s.avatar;
      avatarImg.classList.remove('hidden');
      avatarInit.classList.add('hidden');
    } else if (avatarImg && avatarInit) {
      avatarImg.src = '';
      avatarImg.classList.add('hidden');
      avatarInit.classList.remove('hidden');
      avatarInit.textContent = initials;
    }

    if (hasFace) {
      if (badgeEl) {
        badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
        badgeEl.innerHTML = '<i class="fa-solid fa-user-check mr-1"></i>Enrolled';
      }
      if (delBtn) delBtn.classList.remove('hidden');
    } else {
      if (badgeEl) {
        badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]';
        badgeEl.textContent = 'Not Enrolled';
      }
      if (delBtn) delBtn.classList.add('hidden');
    }
  }

  function onEnrollStaffSelected(staffId) {
    if (!staffId) {
      setEnrollTargetStaff(null);
      return;
    }
    const target = staffList.find(s => parseInt(s.id) === parseInt(staffId));
    if (target) {
      setEnrollTargetStaff(target);
    }
  }

  function closeFaceEnrollModal() {
    stopEnrollCamera();
    const modal = document.getElementById('modal-face-enroll');
    if (modal) modal.classList.add('hidden');
    retakeEnrollSnapshot();
  }

  async function startEnrollCamera() {
    const video = document.getElementById('enroll-video');
    const badgeText = document.getElementById('enroll-camera-badge-text');
    const hint = document.getElementById('enroll-hint-badge');

    stopEnrollCamera();

    if (badgeText) badgeText.textContent = 'Starting Camera...';

    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: {
          width: { ideal: 1280 },
          height: { ideal: 720 },
          facingMode: enrollCameraFacing
        },
        audio: false
      });

      enrollMediaStream = stream;
      if (video) {
        video.srcObject = stream;
        await new Promise(resolve => {
          video.onloadedmetadata = () => {
            video.play();
            resolve();
          };
        });
      }

      if (badgeText) badgeText.textContent = 'Camera Active';
      if (hint) hint.textContent = 'Align face inside the frame';

      startEnrollDetectionLoop();
    } catch (err) {
      console.error('Camera access error:', err);
      if (badgeText) badgeText.textContent = 'Camera Unavailable';
      if (hint) hint.textContent = 'Please allow camera permission in browser settings';
      showToast('Camera Error', 'Could not access camera. Check device permissions.', 'error');
    }
  }

  function stopEnrollCamera() {
    enrollDetectLoopActive = false;
    if (enrollMediaStream) {
      enrollMediaStream.getTracks().forEach(track => track.stop());
      enrollMediaStream = null;
    }
    const video = document.getElementById('enroll-video');
    if (video) video.srcObject = null;
  }

  async function switchEnrollCamera() {
    enrollCameraFacing = enrollCameraFacing === 'user' ? 'environment' : 'user';
    await startEnrollCamera();
  }

  function startEnrollDetectionLoop() {
    enrollDetectLoopActive = true;
    const video = document.getElementById('enroll-video');
    const canvas = document.getElementById('enroll-canvas');
    const scanBox = document.getElementById('enroll-scan-box');
    const btnCapture = document.getElementById('btn-capture-face');
    const btnText = document.getElementById('btn-capture-face-text');
    const hint = document.getElementById('enroll-hint-badge');

    const loop = async () => {
      if (!enrollDetectLoopActive || !video || video.paused || video.ended) return;

      if (enrollModelsLoaded && video.videoWidth > 0 && !enrollIsProcessing) {
        try {
          canvas.width = video.videoWidth;
          canvas.height = video.videoHeight;
          const displaySize = { width: video.videoWidth, height: video.videoHeight };
          faceapi.matchDimensions(canvas, displaySize);

          const detection = await faceapi.detectSingleFace(video).withFaceLandmarks();
          const ctx = canvas.getContext('2d');
          ctx.clearRect(0, 0, canvas.width, canvas.height);

          if (detection) {
            const resizedDetection = faceapi.resizeResults(detection, displaySize);

            // Draw bounding box and landmarks
            faceapi.draw.drawDetections(canvas, resizedDetection);
            faceapi.draw.drawFaceLandmarks(canvas, resizedDetection);

            if (scanBox) {
              scanBox.classList.remove('border-dashed', 'border-white/40', 'border-[#C81E1E]');
              scanBox.classList.add('border-[#0F6B58]');
            }

            if (btnCapture) {
              btnCapture.disabled = false;
              btnCapture.className = 'cp-btn cp-btn-primary !min-h-[44px] !px-6 text-xs cursor-pointer';
            }
            if (btnText) btnText.textContent = 'Capture Face';
            if (hint) hint.textContent = 'Face detected! Hold still and click Capture Face';
          } else {
            if (scanBox) {
              scanBox.classList.remove('border-[#0F6B58]');
              scanBox.classList.add('border-dashed', 'border-white/40');
            }

            if (btnCapture) {
              btnCapture.disabled = true;
              btnCapture.className = 'cp-btn !min-h-[44px] !px-6 bg-[#EAE2D6] text-[#5C6470] cursor-not-allowed text-xs';
            }
            if (btnText) btnText.textContent = 'Align Face to Capture';
            if (hint) hint.textContent = 'Looking for face... Look straight at the camera';
          }
        } catch (e) {
          // Ignore transient detection frame errors
        }
      }

      if (enrollDetectLoopActive) {
        requestAnimationFrame(loop);
      }
    };

    requestAnimationFrame(loop);
  }

  async function captureAndProcessFace() {
    if (!enrollCurrentStaff) {
      showToast('Select Staff', 'Please choose a staff member to enroll.', 'warning');
      return;
    }

    const video = document.getElementById('enroll-video');
    const previewOverlay = document.getElementById('enroll-preview-overlay');
    const previewImg = document.getElementById('enroll-preview-img');
    const btnCapture = document.getElementById('btn-capture-face');
    const btnText = document.getElementById('btn-capture-face-text');

    if (!video || video.videoWidth === 0) return;

    enrollIsProcessing = true;
    if (btnText) btnText.textContent = 'Computing 128-D Vector...';
    if (btnCapture) btnCapture.disabled = true;

    try {
      const fullDetection = await faceapi.detectSingleFace(video)
        .withFaceLandmarks()
        .withFaceDescriptor();

      if (!fullDetection) {
        showToast('Face Lost', 'Please hold steady in front of the camera and try again.', 'warning');
        enrollIsProcessing = false;
        if (btnText) btnText.textContent = 'Capture Face';
        if (btnCapture) btnCapture.disabled = false;
        return;
      }

      enrollCurrentDescriptor = Array.from(fullDetection.descriptor);

      // Snapshot mirrored horizontally if selfie camera
      const snapCanvas = document.createElement('canvas');
      snapCanvas.width = video.videoWidth;
      snapCanvas.height = video.videoHeight;
      const ctx = snapCanvas.getContext('2d');
      if (enrollCameraFacing === 'user') {
        ctx.translate(snapCanvas.width, 0);
        ctx.scale(-1, 1);
      }
      ctx.drawImage(video, 0, 0, snapCanvas.width, snapCanvas.height);

      enrollCurrentSnapshot = snapCanvas.toDataURL('image/jpeg', 0.88);

      enrollDetectLoopActive = false;
      if (previewImg) previewImg.src = enrollCurrentSnapshot;
      if (previewOverlay) previewOverlay.classList.remove('hidden');

    } catch (err) {
      console.error('Face processing error:', err);
      showToast('Error', 'Failed to process biometric face data.', 'error');
    } finally {
      enrollIsProcessing = false;
    }
  }

  function retakeEnrollSnapshot() {
    const previewOverlay = document.getElementById('enroll-preview-overlay');
    if (previewOverlay) previewOverlay.classList.add('hidden');
    enrollCurrentDescriptor = null;
    enrollCurrentSnapshot = null;
    startEnrollDetectionLoop();
  }

  async function saveCapturedFace(forceOverride = false) {
    if (!enrollCurrentStaff || !enrollCurrentDescriptor || !enrollCurrentSnapshot) {
      showToast('Missing Data', 'No face biometrics captured yet.', 'warning');
      return;
    }

    const saveBtn = document.getElementById('btn-save-enroll-captured');
    const origHtml = saveBtn ? saveBtn.innerHTML : '';
    if (saveBtn) {
      saveBtn.disabled = true;
      saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving Biometrics...';
    }

    try {
      const payload = {
        staff_id: enrollCurrentStaff.id,
        face_descriptor: enrollCurrentDescriptor,
        snapshot_image: enrollCurrentSnapshot
      };
      if (forceOverride) {
        payload.force_override = true;
      }

      const res = await fetch('api/biometric_attendance.php?action=register_face', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      if (data.status === 'success') {
        showToast('Face Biometrics Saved!', `${enrollCurrentStaff.first_name}'s face profile is now live for AI attendance.`, 'success');
        
        enrollCurrentStaff.has_face = true;
        if (data.data && data.data.avatar) {
          enrollCurrentStaff.avatar = data.data.avatar;
        }

        closeFaceEnrollModal();
        await fetchStaffList();
        if (currentView === 'biometrics') loadBiometricsRoster();
        if (currentView === 'portal') { loadPortalOverview(); loadPortalActivity(); }

        // Update Dossier if open
        if (activeDossierStaffId && parseInt(activeDossierStaffId) === parseInt(enrollCurrentStaff.id)) {
          openStaffDossier(activeDossierStaffId);
        }

        // Update Staff Edit Modal if open
        const editStaffId = parseInt(document.getElementById('staff-id').value) || 0;
        if (editStaffId === parseInt(enrollCurrentStaff.id)) {
          const faceImg = document.getElementById('form-face-avatar-img');
          const faceIcon = document.getElementById('form-face-avatar-icon');
          const faceBadge = document.getElementById('form-face-status-badge');
          const faceBtnText = document.getElementById('form-face-btn-text');
          if (faceImg && enrollCurrentStaff.avatar) {
            faceImg.src = enrollCurrentStaff.avatar;
            faceImg.classList.remove('hidden');
            if (faceIcon) faceIcon.classList.add('hidden');
          }
          if (faceBadge) {
            faceBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
            faceBadge.innerHTML = '<i class="fa-solid fa-circle-check text-[9px] mr-1"></i>Enrolled';
          }
          if (faceBtnText) faceBtnText.textContent = 'Update Face Photo';
        }

      } else if (data.status === 'duplicate') {
        const conf = confirm(
          `${data.message}\n\nExisting profile: ${data.data.matched_staff.name} (${data.data.matched_staff.code})\n\nDo you want to FORCE ASSIGN this face to ${enrollCurrentStaff.first_name} anyway?`
        );
        if (conf) {
          await saveCapturedFace(true);
        }
      } else {
        showToast('Save Failed', data.message || 'Could not register face biometrics.', 'error');
      }
    } catch (err) {
      console.error('Save face error:', err);
      showToast('Error', 'Connection failed while saving biometrics.', 'error');
    } finally {
      if (saveBtn) {
        saveBtn.disabled = false;
        saveBtn.innerHTML = origHtml;
      }
    }
  }

  async function deleteCurrentStaffFace() {
    if (!enrollCurrentStaff) return;

    if (!confirm(`Are you sure you want to delete the AI face biometric profile for ${enrollCurrentStaff.first_name} ${enrollCurrentStaff.last_name}?`)) {
      return;
    }

    try {
      const res = await fetch('api/biometric_attendance.php?action=delete_face', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ staff_id: enrollCurrentStaff.id })
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Biometrics Removed', 'Face profile deleted successfully.', 'success');
        enrollCurrentStaff.has_face = false;
        closeFaceEnrollModal();
        await fetchStaffList();
        if (currentView === 'biometrics') loadBiometricsRoster();
        if (currentView === 'portal') { loadPortalOverview(); loadPortalActivity(); }

        if (activeDossierStaffId && parseInt(activeDossierStaffId) === parseInt(enrollCurrentStaff.id)) {
          openStaffDossier(activeDossierStaffId);
        }
      } else {
        showToast('Error', data.message || 'Failed to delete biometrics.', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Error', 'Connection error.', 'error');
    }
  }
</script>

<?php include 'includes/permissions_modal.php'; ?>
<?php include 'includes/footer.php'; ?>
<script src="js/permissions.js?v=<?php echo @filemtime(__DIR__ . '/js/permissions.js') ?: '1'; ?>"></script>
