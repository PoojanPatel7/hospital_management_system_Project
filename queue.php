<?php
require_once 'auth.php';
require_once __DIR__ . '/includes/hospital_config.php';

if (($_GET['view'] ?? '') === 'tv') {
    $hospital_name = $_SESSION['hospital_name'] ?? CP_HOSPITAL_FULL_NAME;
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8" />
      <meta name="viewport" content="width=device-width, initial-scale=1.0" />
      <meta name="csrf-token" content="<?php echo htmlspecialchars(cp_csrf_token()); ?>" />
      <title>Waiting Lounge Display | <?php echo htmlspecialchars($hospital_name); ?></title>
      <script src="https://cdn.tailwindcss.com"></script>
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
      <link rel="stylesheet" href="assets/css/carepulse-theme.css" />
    </head>
    <body class="min-h-screen bg-[#182026] text-white font-sans p-5 sm:p-8 flex flex-col justify-between">
      <div>
        <header class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-white/15">
          <div class="flex items-center gap-4">
            <div class="bg-white rounded-2xl p-2 px-3">
              <img src="<?php echo htmlspecialchars(CP_HOSPITAL_LOGO); ?>" alt="Hospital" class="h-10 w-auto object-contain" />
            </div>
            <div>
              <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight"><?php echo htmlspecialchars($hospital_name); ?></h1>
              <p class="text-xs sm:text-sm text-[#A7DFD2] font-bold uppercase tracking-wider">Outpatient Waiting Lounge &bull; Live Queue Display</p>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span id="tv-line-badge" class="px-4 py-2 rounded-full text-sm font-extrabold bg-[#0F6B58] text-white">LINE ACTIVE</span>
            <span id="tv-clock" class="px-4 py-2 rounded-2xl bg-white/10 cp-mono text-xl font-extrabold">--:--</span>
            <a href="queue.php" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold text-[#E2D9CC]">Reception View</a>
          </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mt-6">
          <section class="lg:col-span-5 bg-[#0F6B58]/25 border border-[#0F6B58] rounded-3xl p-6">
            <h2 class="text-sm font-extrabold uppercase tracking-widest text-[#A7DFD2] mb-4 flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-[#34D399] animate-pulse"></span><span>Now Consulting / Called</span>
            </h2>
            <div id="tv-now-list" class="space-y-4"></div>
          </section>

          <section class="lg:col-span-7 bg-white/5 border border-white/15 rounded-3xl p-6">
            <h2 class="text-sm font-extrabold uppercase tracking-widest text-[#F2C9BE] mb-4">Up Next in Queue</h2>
            <div id="tv-next-list" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5"></div>
          </section>
        </div>
      </div>

      <footer class="pt-4 mt-6 border-t border-white/10 flex justify-between text-xs text-[#E2D9CC]/70">
        <span>Please keep your OPD Token slip ready when your number is called.</span>
        <span id="tv-refresh-note" class="cp-mono">Syncing...</span>
      </footer>

      <script>
      function escTv(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
      let tvTimer = null;
      async function refreshTvBoard() {
        try {
          const res = await fetch('api/queue.php?action=get_tv_board');
          const data = await res.json();
          if (data.status !== 'success') return;

          document.getElementById('tv-clock').textContent = data.server_time || '';
          const badge = document.getElementById('tv-line-badge');
          if (data.line_running) {
            badge.textContent = 'OPD LINE RUNNING';
            badge.className = 'px-4 py-2 rounded-full text-sm font-extrabold bg-[#0F6B58] text-white';
          } else {
            badge.textContent = 'LINE PAUSED';
            badge.className = 'px-4 py-2 rounded-full text-sm font-extrabold bg-[#A8432A] text-white';
          }

          const items = data.items || [];
          const consulting = items.filter(i => Number(i.stage) === 4 || Number(i.stage) === 3);
          const waiting = items.filter(i => Number(i.stage) <= 2);

          document.getElementById('tv-now-list').innerHTML = consulting.map(i => `
            <div class="p-5 rounded-2xl bg-white text-[#182026] flex items-center justify-between gap-4 shadow-xl">
              <div>
                <div class="text-xs font-extrabold uppercase text-[#A8432A]">${escTv(i.status)}</div>
                <div class="text-2xl font-extrabold mt-0.5">${escTv(i.display_patient)}</div>
                <div class="text-sm font-bold text-[#4B5563] mt-0.5">${escTv(i.doctor_name || 'Duty Physician')}</div>
              </div>
              <div class="px-5 py-3 rounded-2xl bg-[#182026] text-white text-3xl font-extrabold cp-num">#${String(i.token_number || i.id).padStart(2, '0')}</div>
            </div>`).join('') || '<div class="p-6 rounded-2xl bg-white/10 text-sm text-[#E2D9CC]">No patient currently inside consultation room.</div>';

          document.getElementById('tv-next-list').innerHTML = waiting.slice(0, 10).map(i => `
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-between gap-3">
              <div class="min-w-0">
                <div class="text-base font-extrabold text-white truncate">${escTv(i.display_patient)}</div>
                <div class="text-xs text-[#E2D9CC] truncate">${escTv(i.doctor_name || 'OPD')} &bull; ${escTv(i.status)}</div>
              </div>
              <span class="px-3.5 py-2 rounded-xl bg-[#A8432A] text-white text-xl font-extrabold cp-num shrink-0">#${String(i.token_number || i.id).padStart(2, '0')}</span>
            </div>`).join('') || '<div class="sm:col-span-2 p-6 text-sm text-[#E2D9CC]">Waiting queue is currently clear.</div>';

          const sec = Math.max(5, Number(data.refresh_seconds || 15));
          document.getElementById('tv-refresh-note').textContent = `Auto-refresh every ${sec}s`;
          if (tvTimer) clearTimeout(tvTimer);
          tvTimer = setTimeout(refreshTvBoard, sec * 1000);
        } catch (e) {
          if (tvTimer) clearTimeout(tvTimer);
          tvTimer = setTimeout(refreshTvBoard, 15000);
        }
      }
      document.addEventListener('DOMContentLoaded', refreshTvBoard);
      </script>
    </body>
    </html>
    <?php
    exit;
}
include 'includes/header.php';
?>
<?php
$todayLocalDate = date('Y-m-d');
$todayLocalDisplay = date('D, d M Y');
?>

<div class="space-y-2.5 sm:space-y-5 font-sans pb-28 md:pb-8">
  <!-- Top Navigation & Control Bar -->
  <section class="cp-card cp-queue-enter p-3 sm:p-5 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-2.5 sm:gap-4">
    <div class="min-w-0">
      <div class="flex items-center gap-2.5">
        <span class="w-9 h-9 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-bars-staggered"></i>
        </span>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-nowrap">
            <h1 class="text-base sm:text-xl font-extrabold text-[#182026] tracking-tight whitespace-nowrap">Live OPD Queue</h1>
            <span id="line-status-pill" class="cp-pill text-xs bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]">
              <span class="w-2 h-2 rounded-full bg-[#B45309]"></span>
              <span>Line Idle</span>
            </span>
          </div>
          <p class="text-xs text-[#5C6470] font-medium mt-0.5">Live patient tracking from desk check-in to doctor consultation.</p>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 w-full xl:w-auto justify-start xl:justify-end">
      <!-- Front-Desk Privacy Mode Toggle + Waiting TV -->
      <a href="queue.php?view=tv" target="_blank" class="cp-btn cp-btn-secondary !min-h-[44px] md:!min-h-[38px] !py-1.5 !px-3 !text-xs shrink-0" title="Open Fullscreen Waiting Lounge TV Board">
        <i class="fa-solid fa-tv text-[#0F6B58] text-xs"></i>
        <span>Lounge TV</span>
      </a>
      <button
        type="button"
        data-cp-privacy-toggle
        onclick="toggleCarePulsePrivacy()"
        aria-pressed="false"
        class="cp-btn cp-btn-secondary !min-h-[44px] md:!min-h-[38px] !py-1.5 !px-3 !text-xs shrink-0"
        title="Mask patient full names on reception displays"
      >
        <i class="fa-regular fa-eye-slash text-xs"></i>
        <span class="cp-privacy-label">Privacy: Off</span>
      </button>

      <!-- Patient Search with Autocomplete -->
      <div class="relative flex-1 min-w-[200px] sm:flex-initial sm:w-64">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
        <input
          type="text"
          id="queue-patient-search"
          placeholder="Search MRN or patient..."
          class="cp-input !min-h-[44px] md:!min-h-[38px] !pl-8 !pr-3 !py-1.5 !text-xs"
          onkeyup="handlePatientSearch()"
          oninput="handlePatientSearch()"
        >
        <div id="patient-search-dropdown" class="hidden absolute top-full left-0 right-0 mt-1.5 min-w-[16rem] bg-white border border-[#E2D9CC] rounded-2xl shadow-xl z-50 max-h-64 overflow-y-auto divide-y divide-[#F2ECE1]">
        </div>
      </div>

      <!-- Mobile Progressive Toggle for Secondary Filters & Register Clutter -->
      <button
        type="button"
        id="btn-mobile-queue-filters"
        onclick="toggleMobileQueueFilters()"
        aria-expanded="false"
        aria-controls="queue-secondary-controls"
        class="md:hidden cp-btn cp-btn-secondary !min-h-[44px] !px-3 !text-xs shrink-0"
      >
        <i class="fa-solid fa-sliders text-[#A8432A]"></i>
        <span>Filters</span>
        <i id="mobile-queue-filters-chevron" class="fa-solid fa-chevron-down text-[10px] text-[#5C6470] transition-transform"></i>
      </button>

      <!-- Secondary Desktop Controls (Department, Doctor Dropdown, Kanban/Table Toggle) -->
      <div id="queue-secondary-controls" class="hidden md:flex flex-wrap items-center gap-2.5 w-full md:w-auto pt-1 md:pt-0 border-t md:border-t-0 border-[#E2D9CC]">
        <!-- Filter by Department -->
        <div class="relative flex-1 min-w-[155px] sm:flex-initial sm:w-44" id="dept-filter-container">
          <input type="hidden" id="queue-dept-filter" value="All">
          <button type="button" onclick="toggleQueueDropdown('dept')" class="flex items-center justify-between w-full min-h-[44px] md:min-h-[38px] px-3 py-1.5 bg-white border border-[#CBBFA9] hover:border-[#9A8E7A] rounded-xl cursor-pointer transition text-left">
            <span id="dept-display" class="text-xs font-bold text-[#182026] truncate">All Departments</span>
            <i id="dept-icon" class="fa-solid fa-chevron-down text-[10px] text-[#5C6470] transition-transform duration-150"></i>
          </button>
          <div id="dept-dropdown" class="hidden absolute top-full right-0 mt-1.5 w-full min-w-[12rem] bg-white border border-[#E2D9CC] rounded-xl shadow-xl z-50 max-h-64 overflow-y-auto py-1 opacity-0 scale-95 transition-all duration-150 origin-top-right">
            <div onclick="selectQueueFilter('dept', 'All', 'All Departments')" class="px-3 py-2 hover:bg-[#FAF7F2] hover:text-[#182026] cursor-pointer text-xs font-semibold text-[#4B5563] transition">All Departments</div>
          </div>
        </div>

        <!-- Filter by Doctor -->
        <div class="relative flex-1 min-w-[155px] sm:flex-initial sm:w-44" id="doc-filter-container">
          <input type="hidden" id="queue-doctor-filter" value="All">
          <input type="hidden" id="queue-doc-filter" value="All">
          <button type="button" onclick="toggleQueueDropdown('doc')" class="flex items-center justify-between w-full min-h-[44px] md:min-h-[38px] px-3 py-1.5 bg-white border border-[#CBBFA9] hover:border-[#9A8E7A] rounded-xl cursor-pointer transition text-left">
            <span id="doc-display" class="text-xs font-bold text-[#182026] truncate">All Doctors</span>
            <i id="doc-icon" class="fa-solid fa-chevron-down text-[10px] text-[#5C6470] transition-transform duration-150"></i>
          </button>
          <div id="doc-dropdown" class="hidden absolute top-full right-0 mt-1.5 w-full min-w-[12rem] bg-white border border-[#E2D9CC] rounded-xl shadow-xl z-50 max-h-64 overflow-y-auto py-1 opacity-0 scale-95 transition-all duration-150 origin-top-right">
            <div onclick="selectQueueFilter('doc', 'All', 'All Doctors')" class="px-3 py-2 hover:bg-[#FAF7F2] hover:text-[#182026] cursor-pointer text-xs font-semibold text-[#4B5563] transition">All Doctors</div>
          </div>
        </div>

        <!-- Kanban / Table View Toggle (Desktop >= 768px) -->
        <div class="hidden md:flex bg-[#FAF7F2] p-1 rounded-xl items-center border border-[#E2D9CC] text-xs font-bold">
          <button type="button" id="btn-queue-view-kanban" onclick="setQueueDisplayMode('kanban')" class="px-3 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] font-semibold transition cursor-pointer">Kanban</button>
          <button type="button" id="btn-queue-view-table" onclick="setQueueDisplayMode('table')" class="px-3 py-1.5 rounded-lg bg-[#182026] text-white font-bold transition cursor-pointer">Table</button>
        </div>
      </div>

      <!-- Scan QR, Pre-Book, Pause Line Action Buttons (Commented out per user request)
      <button type="button" onclick="openQRScannerModal()" class="cp-btn cp-btn-ink text-xs" title="Scan Patient Lifetime QR Code to Check In">
        <i class="fa-solid fa-qrcode"></i> <span>Scan QR</span>
      </button>

      <button onclick="openDirectBook()" class="cp-btn cp-btn-secondary text-xs" title="Pre-Book or Schedule Appointment">
        <i class="fa-solid fa-calendar-plus"></i> <span>Pre-Book</span>
      </button>

      <button id="btn-toggle-line" onclick="toggleDoctorLine()" class="cp-btn cp-btn-pine text-xs">
        <i class="fa-solid fa-play"></i> <span id="line-btn-text">Start Line</span>
      </button>
      -->
    </div>
  </section>

  <!-- Daily Register Controller & Live KPI Strip (Collapsible controls on < 768px so triage cards sit above fold) -->
  <section class="cp-card cp-queue-enter p-2.5 sm:p-5 space-y-2 md:space-y-0 md:flex md:flex-col xl:flex-row items-stretch xl:items-center justify-between gap-2.5 sm:gap-5">
    <!-- Left: Date Navigator & Live Status Badge -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 w-full xl:w-auto">
      <div class="flex items-center justify-between gap-2 w-full sm:w-auto">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="hidden sm:flex w-12 h-12 rounded-2xl bg-[#182026] text-[#F2C9BE] items-center justify-center text-xl shrink-0">
            <i class="fa-solid fa-hospital-user"></i>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Hospital Register</span>
              <span id="register-live-indicator" class="cp-pill text-[10px] sm:text-[11px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">
                <span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span>
                <span id="register-live-text">Live Today</span>
              </span>
            </div>
            <div class="text-sm sm:text-xl font-extrabold text-[#182026] tracking-tight mt-0.5 cp-num truncate" id="register-date-title">
              <span><?php echo htmlspecialchars($todayLocalDisplay); ?></span>
            </div>
          </div>
        </div>
        <button type="button" id="btn-mobile-register-toggle" onclick="toggleMobileRegisterDrawer()" aria-expanded="false" aria-controls="mobile-register-drawer" class="md:hidden cp-btn cp-btn-secondary min-h-[44px] !px-3 !text-xs shrink-0">
          <i class="fa-regular fa-calendar text-[#A8432A]"></i>
          <span id="mob-register-summary-count" class="cp-num">Date</span>
          <i id="mobile-register-chevron" class="fa-solid fa-chevron-down text-[10px] text-[#5C6470] transition-transform"></i>
        </button>
      </div>

      <!-- Quick Day Navigators (Hidden behind Date toggle on < 768px to keep triage cards above 664px fold) -->
      <div id="mobile-register-drawer" class="hidden md:flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
        <div class="flex items-center gap-1.5 bg-[#FAF7F2] p-1.5 rounded-2xl border border-[#E2D9CC] w-full sm:w-auto justify-between sm:justify-start shrink-0">
          <button type="button" onclick="navigateQueueDate(-1)" title="Previous Day" aria-label="Previous Day" class="w-11 h-11 md:w-9 md:h-9 rounded-xl bg-white hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC] flex items-center justify-center text-xs transition font-bold cursor-pointer shrink-0">
            <i class="fa-solid fa-chevron-left"></i>
          </button>

          <button type="button" id="btn-reg-today" onclick="selectQueueToday()" class="min-h-[44px] md:min-h-[36px] px-3.5 py-1.5 rounded-xl bg-[#0F6B58] hover:bg-[#0B5647] text-white font-extrabold text-xs transition flex items-center gap-1.5 cursor-pointer shrink-0">
            <i class="fa-solid fa-circle-dot text-[11px]"></i>
            <span>Today</span>
          </button>

          <div class="relative flex items-center flex-1 sm:flex-initial">
            <input type="date" id="queue-custom-date" value="<?php echo htmlspecialchars($todayLocalDate); ?>" onchange="onQueueDateChange(this.value)" class="cp-input !min-h-[44px] md:!min-h-[36px] !py-1 !px-2.5 !text-xs font-bold cp-mono cp-num text-center cursor-pointer" title="Pick Date">
          </div>

          <button type="button" onclick="navigateQueueDate(1)" title="Next Day" aria-label="Next Day" class="w-11 h-11 md:w-9 md:h-9 rounded-xl bg-white hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC] flex items-center justify-center text-xs transition font-bold cursor-pointer shrink-0">
            <i class="fa-solid fa-chevron-right"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Right: Day Summary Stat Counters (No min-width overflow on 1280px; compact toggleable on < 768px) -->
    <div id="register-kpi-strip" class="hidden md:grid grid-cols-4 gap-2 sm:gap-2.5 w-full xl:w-auto shrink-0">
      <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl px-3 py-2 text-center min-w-[78px]">
        <div class="text-[10px] uppercase font-extrabold tracking-wider text-[#5C6470]">Total</div>
        <div id="stat-total-reg" class="text-lg sm:text-xl font-extrabold text-[#182026] cp-num cp-mono mt-0.5">0</div>
      </div>
      <div class="bg-[#FEF3C7]/60 border border-[#FCD34D] rounded-2xl px-3 py-2 text-center min-w-[78px]">
        <div class="text-[10px] uppercase font-extrabold tracking-wider text-[#78350F]">Queue</div>
        <div id="stat-in-queue" class="text-lg sm:text-xl font-extrabold text-[#B45309] cp-num cp-mono mt-0.5">0</div>
      </div>
      <div class="bg-[#FCEEE9] border border-[#F2C9BE] rounded-2xl px-3 py-2 text-center min-w-[78px]">
        <div class="text-[10px] uppercase font-extrabold tracking-wider text-[#A8432A]">Consult</div>
        <div id="stat-in-consult" class="text-lg sm:text-xl font-extrabold text-[#A8432A] cp-num cp-mono mt-0.5">0</div>
      </div>
      <div class="bg-[#E7F5F1] border border-[#A7DFD2] rounded-2xl px-3 py-2 text-center min-w-[78px]">
        <div class="text-[10px] uppercase font-extrabold tracking-wider text-[#0F6B58]">Done</div>
        <div id="stat-completed" class="text-lg sm:text-xl font-extrabold text-[#0F6B58] cp-num cp-mono mt-0.5">0</div>
      </div>
    </div>
  </section>

  <!-- Inline Queue Skeleton Container (Shown on initial mount before first payload resolves) -->
  <div id="queue-loading-skeleton" class="hidden"></div>

  <!-- Advance & Pre-Booked Appointments Section (Commented out per user request)
  <div class="bg-white rounded-2xl border border-[#E2D9CC] p-4 shadow-xs">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-[#FAF7F2] text-[#182026] flex items-center justify-center text-sm shrink-0 border border-[#E2D9CC]">
          <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h4 class="font-bold text-[#182026] text-sm">Pre-Booked Appointments</h4>
            <span id="advance-count-badge-header" class="text-[11px] font-bold bg-[#FAF7F2] text-[#182026] px-2 py-0.5 rounded-full border border-[#E2D9CC] cp-num">0</span>
          </div>
          <p class="text-[11px] text-[#5C6470] mt-0.5">Filter upcoming appointments or pick a specific date.</p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
        <div class="flex items-center bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-1 gap-1">
          <button type="button" id="btn-adv-filter-upcoming" onclick="setAdvanceDateFilter('upcoming')" class="text-xs px-2.5 py-1.5 rounded-lg transition bg-[#182026] text-white font-bold shadow-xs">
            All Upcoming
          </button>
          <button type="button" id="btn-adv-filter-today" onclick="setAdvanceDateFilter('today')" class="text-xs px-2.5 py-1.5 rounded-lg transition bg-transparent hover:bg-[#F2ECE1] text-[#4B5563] font-semibold">
            Today
          </button>
          <div class="relative flex items-center pl-1 border-l border-[#E2D9CC]">
            <input type="date" id="adv-custom-date" onchange="handleAdvanceDatePick(this.value)" class="text-xs font-medium bg-white border border-[#CBBFA9] rounded-lg px-2 py-1 text-[#182026] focus-visible:outline-2 focus-visible:outline-[#A8432A] transition cursor-pointer" title="Pick specific date">
            <button type="button" id="adv-clear-date-btn" onclick="clearAdvanceCustomDate()" title="Reset to upcoming" class="hidden text-[#5C6470] hover:text-[#182026] text-xs px-1.5 py-1 transition">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>

        <button onclick="toggleAdvanceScheduleView()" id="btn-toggle-advance-view" class="text-xs bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] font-bold px-3 py-2 rounded-xl transition flex items-center gap-1.5 border border-[#E2D9CC] shrink-0">
          <i class="fa-solid fa-chevron-down text-[10px]" id="advance-chevron"></i>
          <span id="advance-view-label">View (<span id="advance-count-badge" class="cp-num">0</span>)</span>
        </button>

        <button onclick="openDirectBook()" class="cp-btn cp-btn-primary text-xs shrink-0">
          <i class="fa-solid fa-plus text-[10px]"></i> Schedule New
        </button>
      </div>
    </div>

    <div id="advance-schedule-container" class="hidden mt-4 pt-3 border-t border-[#E2D9CC]">
      <div class="flex items-center justify-between mb-3 text-xs">
        <span id="advance-filter-summary" class="font-medium text-[#4B5563]">Showing: <strong class="text-[#182026]">All Upcoming Pre-Booked Appointments</strong></span>
        <span id="advance-filter-count-label" class="text-[11px] font-semibold text-[#182026] bg-[#FAF7F2] border border-[#E2D9CC] px-2 py-0.5 rounded-md cp-num">0 appointments</span>
      </div>
      <div id="advance-schedule-cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
      </div>
    </div>
  </div>
  -->

  <div id="queue-views-stage" class="space-y-5">
  <!-- ================= MOBILE TRIAGE VIEW (< 768px) ================= -->
  <section id="queue-mobile-views" class="md:hidden space-y-2">
    <!-- Horizontal Doctor Chips -->
    <div>
      <div class="flex items-center justify-between mb-1.5 px-0.5">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Doctors On Roster</span>
        <span id="mobile-active-doctor-label" class="text-[11px] font-bold text-[#A8432A] truncate max-w-[55%]">All Doctors</span>
      </div>
      <div id="mobile-doctor-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
        <button type="button" onclick="selectQueueFilter('doc', 'All', 'All Doctors')" class="shrink-0 min-h-[44px] px-3.5 rounded-xl bg-[#182026] text-white text-xs font-extrabold flex items-center gap-2 cursor-pointer">
          <span>All Doctors</span>
        </button>
      </div>
    </div>

    <!-- Horizontal Stage Filter Chips -->
    <div id="mobile-stage-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
      <button type="button" id="mob-stage-btn-all" onclick="setMobileStageFilter('all')" class="shrink-0 min-h-[44px] px-3.5 rounded-xl bg-[#A8432A] text-white text-xs font-extrabold flex items-center gap-1.5 cursor-pointer">
        <span>All</span>
        <span id="mob-stage-count-all" class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-white/20">0</span>
      </button>
      <button type="button" id="mob-stage-btn-1" onclick="setMobileStageFilter(1)" class="shrink-0 min-h-[44px] px-3 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] text-xs font-bold flex items-center gap-1.5 cursor-pointer">
        <span>1. Checked-In</span>
        <span id="mob-stage-count-1" class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-[#FAF7F2] text-[#4B5563]">0</span>
      </button>
      <button type="button" id="mob-stage-btn-2" onclick="setMobileStageFilter(2)" class="shrink-0 min-h-[44px] px-3 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] text-xs font-bold flex items-center gap-1.5 cursor-pointer">
        <span>2. Arrived</span>
        <span id="mob-stage-count-2" class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-[#FAF7F2] text-[#4B5563]">0</span>
      </button>
      <button type="button" id="mob-stage-btn-3" onclick="setMobileStageFilter(3)" class="shrink-0 min-h-[44px] px-3 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] text-xs font-bold flex items-center gap-1.5 cursor-pointer">
        <span>3. Waiting</span>
        <span id="mob-stage-count-3" class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-[#FAF7F2] text-[#4B5563]">0</span>
      </button>
      <button type="button" id="mob-stage-btn-4" onclick="setMobileStageFilter(4)" class="shrink-0 min-h-[44px] px-3 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] text-xs font-bold flex items-center gap-1.5 cursor-pointer">
        <span>4. Consult</span>
        <span id="mob-stage-count-4" class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-[#FAF7F2] text-[#4B5563]">0</span>
      </button>
      <button type="button" id="mob-stage-btn-5" onclick="setMobileStageFilter(5)" class="shrink-0 min-h-[44px] px-3 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] text-xs font-bold flex items-center gap-1.5 cursor-pointer">
        <span>Done</span>
        <span id="mob-stage-count-5" class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-[#FAF7F2] text-[#4B5563]">0</span>
      </button>
    </div>

    <!-- Single-Column Mobile Triage Cards -->
    <div id="queue-mobile-triage-list" class="space-y-3"></div>
  </section>

  <!-- ================= DESKTOP PIPELINE VIEWS (>= 768px) ================= -->
  <div id="queue-desktop-views" class="hidden md:block space-y-5">
    <!-- Kanban View (4 Clear Stages) -->
    <div id="queue-container-kanban" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">

      <!-- Stage 1: Checked-In -->
      <div class="cp-card p-4 bg-[#FAF7F2] flex flex-col min-h-[460px]">
        <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC] mb-3">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE] font-extrabold text-xs cp-num flex items-center justify-center">1</span>
            <div>
              <h3 class="font-extrabold text-sm text-[#182026]">Checked-In</h3>
              <span class="text-[11px] text-[#5C6470] font-medium block">Desk Check-In &amp; Token</span>
            </div>
          </div>
          <div class="flex items-center gap-1.5">
            <span id="slider-indicator-stage-1" class="hidden text-[11px] font-bold cp-mono cp-num text-[#4B5563] bg-white px-2 py-0.5 rounded-full border border-[#E2D9CC]">1/1</span>
            <button type="button" onclick="slideStage(1, -1)" id="btn-prev-stage-1" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Previous Stage 1 card"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" onclick="slideStage(1, 1)" id="btn-next-stage-1" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Next Stage 1 card"><i class="fa-solid fa-chevron-right"></i></button>
            <button type="button" onclick="toggleLaneMode(1)" id="btn-mode-stage-1" title="Toggle Slider / Stack View" class="w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer"><i class="fa-solid fa-sliders"></i></button>
            <span id="count-stage-1" class="text-xs cp-mono cp-num font-bold bg-white px-2.5 py-0.5 rounded-full text-[#182026] border border-[#E2D9CC]">0</span>
          </div>
        </div>
        <div id="lane-stage-1" class="flex-1 flex flex-col justify-between"></div>
      </div>

      <!-- Stage 2: Available / Arrived -->
      <div class="cp-card p-4 bg-[#FAF7F2] flex flex-col min-h-[460px]">
        <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC] mb-3">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] font-extrabold text-xs cp-num flex items-center justify-center">2</span>
            <div>
              <h3 class="font-extrabold text-sm text-[#182026]">Arrived</h3>
              <span class="text-[11px] text-[#5C6470] font-medium block">Present at Hospital</span>
            </div>
          </div>
          <div class="flex items-center gap-1.5">
            <span id="slider-indicator-stage-2" class="hidden text-[11px] font-bold cp-mono cp-num text-[#4B5563] bg-white px-2 py-0.5 rounded-full border border-[#E2D9CC]">1/1</span>
            <button type="button" onclick="slideStage(2, -1)" id="btn-prev-stage-2" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Previous Stage 2 card"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" onclick="slideStage(2, 1)" id="btn-next-stage-2" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Next Stage 2 card"><i class="fa-solid fa-chevron-right"></i></button>
            <button type="button" onclick="toggleLaneMode(2)" id="btn-mode-stage-2" title="Toggle Slider / Stack View" class="w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer"><i class="fa-solid fa-sliders"></i></button>
            <span id="count-stage-2" class="text-xs cp-mono cp-num font-bold bg-white px-2.5 py-0.5 rounded-full text-[#182026] border border-[#E2D9CC]">0</span>
          </div>
        </div>
        <div id="lane-stage-2" class="flex-1 flex flex-col justify-between"></div>
      </div>

      <!-- Stage 3: Waiting Lounge -->
      <div class="cp-card p-4 bg-[#FAF7F2] flex flex-col min-h-[460px]">
        <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC] mb-3">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] font-extrabold text-xs cp-num flex items-center justify-center">3</span>
            <div>
              <h3 class="font-extrabold text-sm text-[#182026]">Waiting Lounge</h3>
              <span class="text-[11px] text-[#5C6470] font-medium block">Waiting / Diagnostic Hold</span>
            </div>
          </div>
          <div class="flex items-center gap-1.5">
            <span id="slider-indicator-stage-3" class="hidden text-[11px] font-bold cp-mono cp-num text-[#4B5563] bg-white px-2 py-0.5 rounded-full border border-[#E2D9CC]">1/1</span>
            <button type="button" onclick="slideStage(3, -1)" id="btn-prev-stage-3" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Previous Stage 3 card"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" onclick="slideStage(3, 1)" id="btn-next-stage-3" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Next Stage 3 card"><i class="fa-solid fa-chevron-right"></i></button>
            <button type="button" onclick="toggleLaneMode(3)" id="btn-mode-stage-3" title="Toggle Slider / Stack View" class="w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer"><i class="fa-solid fa-sliders"></i></button>
            <span id="count-stage-3" class="text-xs cp-mono cp-num font-bold bg-white px-2.5 py-0.5 rounded-full text-[#182026] border border-[#E2D9CC]">0</span>
          </div>
        </div>
        <div id="lane-stage-3" class="flex-1 flex flex-col justify-between"></div>
      </div>

      <!-- Stage 4: Consulting Room -->
      <div class="cp-card p-4 bg-[#FAF7F2] flex flex-col min-h-[460px]">
        <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC] mb-3">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] font-extrabold text-xs cp-num flex items-center justify-center">4</span>
            <div>
              <h3 class="font-extrabold text-sm text-[#182026]">Consultation</h3>
              <span class="text-[11px] text-[#5C6470] font-medium block">In Doctor Room</span>
            </div>
          </div>
          <div class="flex items-center gap-1.5">
            <span id="slider-indicator-stage-4" class="hidden text-[11px] font-bold cp-mono cp-num text-[#4B5563] bg-white px-2 py-0.5 rounded-full border border-[#E2D9CC]">1/1</span>
            <button type="button" onclick="slideStage(4, -1)" id="btn-prev-stage-4" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Previous Stage 4 card"><i class="fa-solid fa-chevron-left"></i></button>
            <button type="button" onclick="slideStage(4, 1)" id="btn-next-stage-4" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer" aria-label="Next Stage 4 card"><i class="fa-solid fa-chevron-right"></i></button>
            <button type="button" onclick="toggleLaneMode(4)" id="btn-mode-stage-4" title="Toggle Slider / Stack View" class="w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] text-[#182026] transition cursor-pointer"><i class="fa-solid fa-sliders"></i></button>
            <span id="count-stage-4" class="text-xs cp-mono cp-num font-bold bg-white px-2.5 py-0.5 rounded-full text-[#182026] border border-[#E2D9CC]">0</span>
          </div>
        </div>
        <div id="lane-stage-4" class="flex-1 flex flex-col justify-between"></div>
      </div>

    </div>

    <!-- Table View: Daily Hospital Register Table -->
    <div id="queue-container-table" class="cp-card overflow-hidden">
      <div class="p-4 sm:p-5 bg-[#FAF7F2] border-b border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-book-medical"></i>
          </div>
          <div>
            <h2 class="font-extrabold text-[#182026] text-base sm:text-lg tracking-tight">Daily Hospital Register</h2>
            <p class="text-xs text-[#5C6470] mt-0.5">Official daily record of all OPD consultations, walk-ins, and live tokens.</p>
          </div>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-white border border-[#E2D9CC] text-xs font-bold text-[#182026] cp-num" id="table-register-summary">
          Showing all registered patients for selected day
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm text-[#4B5563]">
          <thead class="bg-[#FAF7F2] text-[#182026] uppercase font-extrabold text-[11px] tracking-wider border-b border-[#E2D9CC]">
            <tr>
              <th class="py-2.5 px-2.5 whitespace-nowrap">Token / ID</th>
              <th class="py-2.5 px-2.5 whitespace-nowrap">Patient</th>
              <th class="py-2.5 px-2.5 whitespace-nowrap">Doctor</th>
              <th class="py-2.5 px-2.5 text-right whitespace-nowrap">Slot / Wait</th>
              <th class="py-2.5 px-2.5 whitespace-nowrap">Symptoms</th>
              <th class="py-2.5 px-2.5 whitespace-nowrap">Stage</th>
              <th class="py-2.5 px-2.5 text-right whitespace-nowrap">Actions</th>
            </tr>
          </thead>
          <tbody id="queue-table-tbody" class="divide-y divide-[#F2ECE1]"></tbody>
        </table>
      </div>
    </div>
  </div>
  </div> <!-- End #queue-views-stage -->
</div>

<!-- ================= MODALS ================= -->

<!-- 1. CONFIRM STAGE MOVE MODAL -->
<div id="modal-confirm-move" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto">
  <div class="cp-card bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl relative border border-[#E2D9CC] my-8">
    <button type="button" onclick="closeConfirmMoveModal()" aria-label="Close dialog" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] w-9 h-9 rounded-xl flex items-center justify-center transition cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-[#E2D9CC]">
      <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-base shrink-0 border border-[#F2C9BE]">
        <i class="fa-solid fa-arrow-right-arrow-left"></i>
      </div>
      <div>
        <h3 class="text-base font-extrabold text-[#182026]">Move Patient</h3>
        <p class="text-xs text-[#5C6470]">Confirm stage update in hospital pipeline.</p>
      </div>
    </div>

    <!-- Patient Summary -->
    <div class="bg-[#FAF7F2] rounded-xl p-3.5 border border-[#E2D9CC] mb-4 space-y-2.5">
      <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-3">
          <div id="confirm-move-avatar" class="w-10 h-10 rounded-xl bg-[#182026] text-white font-extrabold flex items-center justify-center text-xs shrink-0">
            --
          </div>
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h4 id="confirm-move-name" class="font-extrabold text-[#182026] text-sm cp-phi-mask">Patient Name</h4>
              <span id="confirm-move-token" class="text-[11px] font-bold px-2 py-0.5 rounded bg-white border border-[#E2D9CC] text-[#182026] cp-mono cp-num">Token #1</span>
              <span id="confirm-move-priority" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-[#E2D9CC] text-[#4B5563]">Regular</span>
            </div>
            <div class="flex items-center gap-2 text-xs text-[#5C6470] mt-0.5">
              <span class="cp-mono cp-num font-bold text-[#182026]" id="confirm-move-mrn">MRN: -</span>
              <span>&bull;</span>
              <span id="confirm-move-gender-age" class="cp-num">Age / Gender</span>
              <span>&bull;</span>
              <span id="confirm-move-blood" class="text-[#C81E1E] font-bold">Blood: -</span>
            </div>
          </div>
        </div>
      </div>

      <div class="pt-2 border-t border-[#E2D9CC] grid grid-cols-2 gap-2 text-xs">
        <div>
          <span class="text-[#5C6470] block text-[10px] uppercase font-bold">Assigned Doctor</span>
          <span id="confirm-move-doctor" class="font-bold text-[#182026] truncate block">-</span>
        </div>
        <div>
          <span class="text-[#5C6470] block text-[10px] uppercase font-bold">Department</span>
          <span id="confirm-move-dept" class="font-bold text-[#182026] truncate block">-</span>
        </div>
      </div>

      <div class="pt-1 text-xs">
        <span class="text-[#5C6470] block text-[10px] uppercase font-bold">Symptoms / Reason</span>
        <span id="confirm-move-symptoms" class="font-semibold text-[#4B5563] block truncate">-</span>
      </div>

      <!-- Hidden fallbacks for legacy IDs to avoid script errors -->
      <span id="confirm-move-app-code" class="hidden"></span>
      <span id="confirm-move-father" class="hidden"></span>
      <span id="confirm-move-phone" class="hidden"></span>
      <span id="confirm-move-demographics" class="hidden"></span>
    </div>

    <!-- Stage Transfer Summary -->
    <div class="mb-4 bg-white p-3 rounded-xl border border-[#E2D9CC] flex items-center justify-between text-xs">
      <div class="flex-1 text-center">
        <span class="block text-[10px] text-[#5C6470] font-bold uppercase">Current</span>
        <span id="confirm-move-current-stage" class="font-bold text-[#4B5563] block truncate">-</span>
      </div>
      <div class="px-3 text-[#A8432A]">
        <i class="fa-solid fa-arrow-right"></i>
      </div>
      <div class="flex-1 text-center">
        <span class="block text-[10px] text-[#0F6B58] font-extrabold uppercase">Target</span>
        <span id="confirm-move-target" class="font-extrabold text-[#182026] block truncate">-</span>
      </div>
    </div>

    <!-- Quick Link to Dossier -->
    <div class="mb-4 flex justify-end">
      <button type="button" id="confirm-move-dossier-btn" class="text-xs font-bold text-[#A8432A] hover:underline transition flex items-center gap-1.5 cursor-pointer">
        <i class="fa-solid fa-folder-open"></i> View Patient Dossier
      </button>
    </div>

    <div class="flex gap-2.5">
      <button type="button" onclick="closeConfirmMoveModal()" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px] !text-xs">Cancel</button>
      <button type="button" id="btn-execute-move" class="cp-btn cp-btn-primary flex-1 !min-h-[44px] !text-xs">
        <i class="fa-solid fa-check"></i> Confirm Move
      </button>
    </div>
  </div>
</div>

<!-- 2. EDIT APPOINTMENT MODAL -->
<div id="modal-edit-appointment" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto">
  <div class="cp-card bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl relative border border-[#E2D9CC] my-8 max-h-[92vh] overflow-y-auto">
    <button type="button" onclick="closeEditAppointmentModal()" aria-label="Close dialog" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] w-9 h-9 rounded-xl flex items-center justify-center transition cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-[#E2D9CC]">
      <div class="w-10 h-10 rounded-xl bg-[#FAF7F2] text-[#182026] flex items-center justify-center text-base shrink-0 border border-[#E2D9CC]">
        <i class="fa-solid fa-pen-to-square"></i>
      </div>
      <div>
        <h3 class="text-base font-extrabold text-[#182026]">Edit Appointment</h3>
        <p class="text-xs text-[#5C6470]">Update doctor, priority, or symptoms.</p>
      </div>
    </div>

    <!-- Patient Header Card -->
    <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-3 mb-4 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
          <span id="edit-app-code" class="text-xs cp-mono cp-num font-bold bg-white text-[#182026] border border-[#E2D9CC] px-2 py-0.5 rounded">--</span>
          <h4 id="edit-app-patient-name" class="font-extrabold text-[#182026] text-xs cp-phi-mask truncate">Patient Name</h4>
        </div>
        <p class="text-[11px] text-[#5C6470] cp-mono cp-num mt-0.5" id="edit-app-patient-mrn">MRN: --</p>
      </div>
      <span id="edit-app-current-stage" class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-white text-[#182026] border border-[#E2D9CC] shrink-0">Stage 1</span>
    </div>

    <form onsubmit="handleEditAppointmentSubmit(event)" class="space-y-3.5">
      <input type="hidden" id="edit-app-id">

      <!-- Doctor Selection -->
      <div>
        <label for="edit-app-doctor-id" class="block text-xs font-bold text-[#182026] mb-1">Assigned Doctor *</label>
        <select id="edit-app-doctor-id" required class="cp-input !min-h-[44px] !py-2 !text-xs">
          <option value="">Select doctor...</option>
        </select>
      </div>

      <!-- Priority / Case Type -->
      <div>
        <label for="edit-app-type" class="block text-xs font-bold text-[#182026] mb-1">Consultation Type / Priority *</label>
        <select id="edit-app-type" required class="cp-input !min-h-[44px] !py-2 !text-xs">
          <option value="General Consultation">General Consultation (Regular)</option>
          <option value="Emergency Case">Emergency Case (Urgent)</option>
          <option value="Routine Checkup">Routine Checkup</option>
          <option value="Follow-up Consultation">Follow-up Consultation</option>
          <option value="Specialist Examination">Specialist Examination</option>
        </select>
      </div>

      <!-- Date & Slot -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="edit-app-date" class="block text-xs font-bold text-[#182026] mb-1">Date</label>
          <input type="date" id="edit-app-date" class="cp-input !min-h-[44px] !py-2 !text-xs cp-mono cp-num">
        </div>
        <div>
          <label for="edit-app-slot" class="block text-xs font-bold text-[#182026] mb-1">Time Slot</label>
          <input type="text" id="edit-app-slot" placeholder="e.g. 10:30 AM or Walk-in" class="cp-input !min-h-[44px] !py-2 !text-xs cp-mono cp-num">
        </div>
      </div>

      <!-- Symptoms -->
      <div>
        <label for="edit-app-symptoms" class="block text-xs font-bold text-[#182026] mb-1">Symptoms / Reason *</label>
        <textarea id="edit-app-symptoms" required rows="2" placeholder="Patient symptoms or complaints..." class="cp-input !min-h-[72px] !py-2 !text-xs"></textarea>
      </div>

      <div class="flex gap-2.5 pt-2">
        <button type="button" onclick="closeEditAppointmentModal()" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px] !text-xs">Cancel</button>
        <button type="submit" id="btn-save-edit-app" class="cp-btn cp-btn-primary flex-1 !min-h-[44px] !text-xs">
          <i class="fa-solid fa-floppy-disk"></i> Save Changes
        </button>
      </div>
    </form>
  </div>
</div>

<!-- 3. DELETE APPOINTMENT CONFIRMATION MODAL -->
<div id="modal-delete-appointment" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto">
  <div class="cp-card bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl relative border border-[#E2D9CC] my-8">
    <div class="flex items-center gap-3 mb-4">
      <div class="w-10 h-10 rounded-xl bg-[#FEE2E2] text-[#C81E1E] flex items-center justify-center text-base shrink-0 border border-[#FCA5A5]">
        <i class="fa-solid fa-trash-can"></i>
      </div>
      <div>
        <h3 class="text-base font-extrabold text-[#182026]">Delete Appointment</h3>
        <p class="text-xs text-[#5C6470]">Remove patient from pipeline.</p>
      </div>
    </div>

    <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-3.5 mb-4 text-xs space-y-1.5 text-[#4B5563]">
      <p class="font-bold text-[#182026]">Are you sure you want to remove this appointment?</p>
      <div class="flex items-center gap-2 pt-1 flex-wrap">
        <span id="delete-app-code" class="cp-mono cp-num font-bold text-[#182026] bg-white px-2 py-0.5 rounded border border-[#E2D9CC]">--</span>
        <span id="delete-app-patient" class="font-bold text-[#182026] cp-phi-mask">-</span>
      </div>
      <p class="text-[11px] text-[#5C6470] pt-1">This will remove the patient from today's active pipeline.</p>
    </div>

    <input type="hidden" id="delete-app-id">

    <div class="flex gap-2.5">
      <button type="button" onclick="closeDeleteAppointmentModal()" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px] !text-xs">Cancel</button>
      <button type="button" onclick="executeDeleteAppointment()" id="btn-confirm-delete-app" class="cp-btn cp-btn-danger flex-1 !min-h-[44px] !text-xs">
        <i class="fa-solid fa-trash-can"></i> Delete
      </button>
    </div>
  </div>
</div>

<!-- 4. DOCTOR CONSULTATION MODAL -->
<div id="modal-consultation" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto">
  <div class="cp-card bg-white rounded-2xl max-w-3xl xl:max-w-4xl w-full shadow-2xl border border-[#E2D9CC] relative my-auto sm:my-6 max-h-[92vh] flex flex-col overflow-hidden">

    <!-- Datalist: Common Diagnoses -->
    <datalist id="common-diagnoses-list">
      <option value="Acute Upper Respiratory Tract Infection (URTI)"></option>
      <option value="Acute Viral Fever / Pyrexia of Unknown Origin"></option>
      <option value="Acute Tonsillopharyngitis"></option>
      <option value="Acute Bronchitis"></option>
      <option value="Acute Gastroenteritis / Diarrhea"></option>
      <option value="Essential Hypertension"></option>
      <option value="Type 2 Diabetes Mellitus"></option>
      <option value="Tension Headache / Migraine"></option>
      <option value="Allergic Rhinitis / Sinusitis"></option>
      <option value="Urinary Tract Infection (UTI)"></option>
      <option value="Acid Peptic Disease / Gastritis"></option>
      <option value="Mechanical Low Back Pain"></option>
      <option value="Bronchial Asthma"></option>
      <option value="Allergic Dermatitis"></option>
    </datalist>

    <!-- Datalist: Common Medicines -->
    <datalist id="common-medicines-list">
      <option value="Paracetamol 650mg"></option>
      <option value="Paracetamol 500mg"></option>
      <option value="Amoxicillin 500mg"></option>
      <option value="Amoxicillin + Clavulanic Acid 625mg"></option>
      <option value="Azithromycin 500mg"></option>
      <option value="Pantoprazole 40mg"></option>
      <option value="Omeprazole 20mg"></option>
      <option value="Cetirizine 10mg"></option>
      <option value="Levocetirizine 5mg"></option>
      <option value="Ibuprofen 400mg"></option>
      <option value="Aceclofenac + Paracetamol"></option>
      <option value="Metformin 500mg"></option>
      <option value="Telmisartan 40mg"></option>
      <option value="Amlodipine 5mg"></option>
      <option value="Ciprofloxacin 500mg"></option>
      <option value="Metronidazole 400mg"></option>
      <option value="Dolo 650"></option>
      <option value="ORS Sachet"></option>
      <option value="Cough Syrup (Ascoril / Benadryl)"></option>
    </datalist>

    <!-- Header Section -->
    <div class="shrink-0 bg-white border-b border-[#E2D9CC] px-4 sm:px-6 py-3.5 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] text-[#0F6B58] flex items-center justify-center shrink-0 border border-[#A7DFD2] text-base">
          <i class="fa-solid fa-stethoscope"></i>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h3 class="text-base font-extrabold text-[#182026] truncate cp-phi-mask" id="consult-patient-name">Patient Name</h3>
            <span id="consult-patient-id" class="cp-mono cp-num text-xs font-bold px-2 py-0.5 rounded bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]">MRN: -</span>
            <span id="consult-patient-vitals" class="text-xs text-[#5C6470] font-semibold cp-num">Age &amp; Gender</span>
            <span id="consult-patient-blood" class="text-xs text-[#C81E1E] font-bold">Blood: -</span>
          </div>
          <div class="text-xs text-[#5C6470] truncate mt-0.5">
            Chief Complaint: <span id="consult-reported-symptoms" class="text-[#182026] font-semibold">-</span>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="openPatientDossier(activeConsultPatientId)" class="hidden sm:inline-flex cp-btn cp-btn-secondary !min-h-[36px] !py-1 !px-3 !text-xs">
          <i class="fa-solid fa-folder-open text-[#A8432A]"></i> Dossier
        </button>
        <button type="button" onclick="closeConsultModal()" aria-label="Close consultation modal" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#5C6470] hover:text-[#182026] flex items-center justify-center transition cursor-pointer">
          <i class="fa-solid fa-xmark text-sm"></i>
        </button>
      </div>
    </div>

    <!-- Main Consultation Form Body -->
    <div class="flex-1 overflow-y-auto p-4 sm:p-6 bg-[#FAF7F2] space-y-4">
      <form onsubmit="handleConsultationSave(event)" id="consult-form" class="space-y-4">

        <!-- COMMENTED OUT: Restored Consultation Notice (if returning from lab)
        <div id="consult-restored-banner" class="hidden p-3.5 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] text-xs flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-white text-[#B45309] flex items-center justify-center shrink-0">
            <i class="fa-solid fa-rotate-left"></i>
          </div>
          <div class="min-w-0 flex-1">
            <span class="font-bold block" id="restored-banner-title">Patient Returned from Diagnostic Lab</span>
            <span class="text-[#4B5563] block text-[11px]" id="restored-banner-subtitle">Previous diagnosis loaded. Finalize consultation disposition.</span>
          </div>
        </div>
        -->

        <!-- Consultation Method Switcher Tabs (Manual vs Upload Images) -->
        <div class="bg-white p-1.5 rounded-2xl border border-[#E2D9CC]">
          <div class="flex items-center gap-1">
            <button type="button" id="tab-btn-manual" onclick="switchConsultTab('manual')" class="flex-1 min-h-[44px] py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 bg-[#182026] text-white cursor-pointer">
              <i class="fa-solid fa-file-pen text-[#F2C9BE]"></i>
              <span>Manual Prescription</span>
            </button>
            <button type="button" id="tab-btn-upload" onclick="switchConsultTab('upload')" class="flex-1 min-h-[44px] py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 text-[#4B5563] hover:text-[#182026] bg-transparent cursor-pointer">
              <i class="fa-solid fa-images text-[#5C6470]"></i>
              <span>Upload Images</span>
              <span id="tab-img-counter-badge" class="text-[10px] px-2 py-0.5 rounded-full bg-[#FAF7F2] text-[#182026] cp-mono cp-num font-bold border border-[#E2D9CC]">0/5</span>
            </button>
          </div>
        </div>

        <!-- 1. CLINICAL DIAGNOSIS (Common to both modes) -->
        <div class="bg-white rounded-xl p-4 border border-[#E2D9CC] space-y-3">
          <div class="flex items-center justify-between">
            <label for="custom-diagnosis-input" class="text-xs font-extrabold text-[#182026] uppercase tracking-wider flex items-center gap-2">
              <span class="w-5 h-5 rounded-md bg-[#182026] text-white flex items-center justify-center text-[11px] cp-num">1</span>
              <span>Clinical Diagnosis *</span>
            </label>
            <span class="text-[11px] text-[#5C6470]">Search or type diagnosis</span>
          </div>

          <!-- Input row -->
          <div class="flex items-center gap-2">
            <div class="relative flex-1">
              <input type="text" id="custom-diagnosis-input" list="common-diagnoses-list" placeholder="e.g. Viral Fever, Hypertension, Tonsillitis..." class="cp-input !min-h-[44px] !py-2 !text-xs sm:!text-sm" onkeydown="if(event.key==='Enter'){event.preventDefault();addCustomDiagnosis();}">
            </div>
            <button type="button" onclick="addCustomDiagnosis()" class="cp-btn cp-btn-ink !min-h-[44px] !px-4 !text-xs shrink-0">
              <i class="fa-solid fa-plus text-xs"></i> Add
            </button>
          </div>

          <!-- Quick Suggestions -->
          <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
            <span class="text-[11px] text-[#5C6470] mr-1 font-semibold">Quick:</span>
            <button type="button" onclick="addQuickDiag('Acute Viral Fever')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#FCEEE9] hover:border-[#F2C9BE] hover:text-[#A8432A] transition cursor-pointer">+ Viral Fever</button>
            <button type="button" onclick="addQuickDiag('Essential Hypertension')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#FCEEE9] hover:border-[#F2C9BE] hover:text-[#A8432A] transition cursor-pointer">+ Hypertension</button>
            <button type="button" onclick="addQuickDiag('Type 2 Diabetes Mellitus')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#FCEEE9] hover:border-[#F2C9BE] hover:text-[#A8432A] transition cursor-pointer">+ Diabetes T2</button>
            <button type="button" onclick="addQuickDiag('Acute Tonsillopharyngitis')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#FCEEE9] hover:border-[#F2C9BE] hover:text-[#A8432A] transition cursor-pointer">+ Pharyngitis</button>
            <button type="button" onclick="addQuickDiag('Acute Bronchitis')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#FCEEE9] hover:border-[#F2C9BE] hover:text-[#A8432A] transition cursor-pointer">+ Bronchitis</button>
            <button type="button" onclick="addQuickDiag('Urinary Tract Infection (UTI)')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#FCEEE9] hover:border-[#F2C9BE] hover:text-[#A8432A] transition cursor-pointer">+ UTI</button>
          </div>

          <!-- Selected Diagnoses Display -->
          <div id="selected-diagnoses-display" class="flex flex-wrap gap-2 min-h-[40px] p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] items-center"></div>
        </div>

        <!-- 2A. MANUAL PRESCRIPTION MODE CONTAINER -->
        <div id="consult-manual-section" class="space-y-4">
          <div class="bg-white rounded-xl p-4 border border-[#E2D9CC] space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <label class="text-xs font-extrabold text-[#182026] uppercase tracking-wider flex items-center gap-2">
                <span class="w-5 h-5 rounded-md bg-[#182026] text-white flex items-center justify-center text-[11px] cp-num">2</span>
                <span>Prescribed Medications</span>
              </label>
              <button type="button" onclick="addMedicineRow()" class="cp-btn cp-btn-ink !min-h-[38px] !py-1.5 !px-3 !text-xs">
                <i class="fa-solid fa-plus text-[10px]"></i> Add Medicine
              </button>
            </div>

            <!-- Quick Add Medications -->
            <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
              <span class="text-[11px] text-[#5C6470] mr-1 font-semibold">Quick:</span>
              <button type="button" onclick="addQuickMedicine('Paracetamol', '650mg', '1-0-1', '5 Days', 'After meals')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#E7F5F1] hover:border-[#A7DFD2] hover:text-[#0F6B58] transition cursor-pointer">+ Paracetamol 650</button>
              <button type="button" onclick="addQuickMedicine('Amoxicillin', '500mg', '1-0-1', '5 Days', 'After food')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#E7F5F1] hover:border-[#A7DFD2] hover:text-[#0F6B58] transition cursor-pointer">+ Amoxicillin 500</button>
              <button type="button" onclick="addQuickMedicine('Pantoprazole', '40mg', '1-0-0', '7 Days', 'Empty stomach (Morning)')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#E7F5F1] hover:border-[#A7DFD2] hover:text-[#0F6B58] transition cursor-pointer">+ Pantoprazole 40</button>
              <button type="button" onclick="addQuickMedicine('Cetirizine', '10mg', '0-0-1', '3 Days', 'At bedtime')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#E7F5F1] hover:border-[#A7DFD2] hover:text-[#0F6B58] transition cursor-pointer">+ Cetirizine 10</button>
              <button type="button" onclick="addQuickMedicine('Azithromycin', '500mg', '1-0-0', '3 Days', 'After meals')" class="text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] hover:bg-[#E7F5F1] hover:border-[#A7DFD2] hover:text-[#0F6B58] transition cursor-pointer">+ Azithromycin 500</button>
            </div>

            <!-- Medicine Rows List Container -->
            <div id="consult-medicines-list" class="space-y-2.5 pt-1">
              <!-- Rendered via JS -->
            </div>
          </div>
        </div>

        <!-- 2B. UPLOAD IMAGES MODE CONTAINER (Camera & Device - Max 5) -->
        <div id="consult-upload-section" class="hidden space-y-4">
          <div class="bg-white rounded-xl p-4 border border-[#E2D9CC] space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <label class="text-xs font-extrabold text-[#182026] uppercase tracking-wider flex items-center gap-2">
                <span class="w-5 h-5 rounded-md bg-[#182026] text-white flex items-center justify-center text-[11px] cp-num">2</span>
                <span>Prescription &amp; Letterhead Photos</span>
              </label>
              <div class="flex items-center gap-2">
                <span id="consult-img-count-badge" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] cp-mono cp-num">0 / 5 Images</span>
              </div>
            </div>

            <!-- Hidden File Inputs -->
            <input type="file" id="consult-camera-input" accept="image/*" capture="environment" class="hidden" onchange="handleConsultFilesSelected(this, 'camera')">
            <input type="file" id="consult-device-input" accept="image/*" multiple class="hidden" onchange="handleConsultFilesSelected(this, 'device')">

            <!-- 2 Distinct Action Buttons: Camera & Device -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
              <!-- Camera Option -->
              <button type="button" id="btn-capture-camera" onclick="triggerCameraCapture()" class="min-h-[56px] p-3.5 rounded-xl border-2 border-dashed border-[#CBBFA9] hover:border-[#1D4ED8] bg-[#FAF7F2] hover:bg-[#EFF6FF]/60 transition flex items-center gap-3 group cursor-pointer text-left">
                <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#1D4ED8] group-hover:bg-[#1D4ED8] group-hover:text-white flex items-center justify-center text-base shrink-0 transition border border-[#BFDBFE]">
                  <i class="fa-solid fa-camera"></i>
                </div>
                <div>
                  <h5 class="text-xs font-extrabold text-[#182026]">Take Photo (Camera)</h5>
                  <p class="text-[11px] text-[#5C6470]">Capture prescription with device camera</p>
                </div>
              </button>

              <!-- Device Option -->
              <button type="button" id="btn-upload-device" onclick="triggerDeviceUpload()" class="min-h-[56px] p-3.5 rounded-xl border-2 border-dashed border-[#CBBFA9] hover:border-[#A8432A] bg-[#FAF7F2] hover:bg-[#FCEEE9]/60 transition flex items-center gap-3 group cursor-pointer text-left">
                <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] group-hover:bg-[#A8432A] group-hover:text-white flex items-center justify-center text-base shrink-0 transition border border-[#F2C9BE]">
                  <i class="fa-solid fa-folder-open"></i>
                </div>
                <div>
                  <h5 class="text-xs font-extrabold text-[#182026]">Upload from Device</h5>
                  <p class="text-[11px] text-[#5C6470]">Browse files / gallery from computer or phone</p>
                </div>
              </button>
            </div>

            <!-- Drag & Drop Zone -->
            <div id="consult-drag-dropzone"
                 ondragover="handleConsultDragOver(event)"
                 ondragleave="handleConsultDragLeave(event)"
                 ondrop="handleConsultDrop(event)"
                 onclick="triggerDeviceUpload()"
                 class="border-2 border-dashed border-[#CBBFA9] hover:border-[#A8432A] bg-[#FAF7F2] hover:bg-[#F2ECE1]/60 rounded-xl p-4 text-center cursor-pointer transition">
              <i class="fa-solid fa-cloud-arrow-up text-[#A8432A] text-lg mb-1 block"></i>
              <p class="text-xs font-bold text-[#182026]">Drag &amp; drop prescription images here or click to browse</p>
              <p class="text-[11px] text-[#5C6470] mt-0.5 cp-num">JPEG, PNG, WEBP, GIF &bull; Up to 5 images max</p>
            </div>

            <!-- Attached Images Preview Gallery -->
            <div id="consult-images-preview-section" class="hidden space-y-2 pt-2 border-t border-[#E2D9CC]">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-[#182026] flex items-center gap-1.5">
                  <i class="fa-solid fa-images text-[#A8432A]"></i> Selected Images Preview:
                </span>
                <span class="text-[11px] text-[#5C6470]">Click image to view full size</span>
              </div>
              <div id="consult-images-preview-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
            </div>

            <!-- Previously Saved Images -->
            <div id="consult-saved-images-section" class="hidden space-y-2 pt-3 border-t border-[#E2D9CC]">
              <span class="text-xs font-bold text-[#182026] flex items-center gap-1.5">
                <i class="fa-solid fa-box-archive text-[#0F6B58]"></i> Previously Saved Prescription Images:
              </span>
              <div id="consult-saved-images-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
            </div>

            <!-- Fallback existing patient files -->
            <div id="consult-existing-files" class="hidden space-y-2 pt-2 border-t border-[#E2D9CC]">
              <span class="text-[11px] font-bold text-[#5C6470] block">Existing Files for this Visit:</span>
              <div id="consult-existing-files-list" class="space-y-1.5"></div>
            </div>
          </div>
        </div>

        <!-- 3. DISPOSITION (PATIENT NEXT STEP) -->
        <div class="bg-white rounded-xl p-4 border border-[#E2D9CC] space-y-3">
          <div class="flex items-center justify-between">
            <label class="text-xs font-extrabold text-[#182026] uppercase tracking-wider flex items-center gap-2">
              <span class="w-5 h-5 rounded-md bg-[#182026] text-white flex items-center justify-center text-[11px] cp-num">3</span>
              <span>Next Action (Disposition) *</span>
            </label>
          </div>

          <!-- Completion Disposition: 2 Clean Options (Go Home or To Bed) -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- 1. Go Home (Discharge) -->
            <label id="label-disp-discharge" class="border-2 rounded-xl p-3.5 cursor-pointer transition flex items-center gap-3 border-[#182026] bg-[#FAF7F2]">
              <input type="radio" name="dispositionOutcome" value="Normal Medicine" checked onchange="handleSimpleDispositionChange('Normal Medicine')" class="accent-[#0F6B58] w-4 h-4">
              <div>
                <span class="text-xs font-extrabold text-[#182026] block flex items-center gap-1.5"><i class="fa-solid fa-house-chimney text-[#0F6B58]"></i> Go Home</span>
                <span class="text-[11px] text-[#5C6470] block">Complete visit &amp; discharge patient with medicines</span>
              </div>
            </label>

            <!-- 2. To Bed (Hospital Admission) -->
            <label id="label-disp-admit" class="border-2 rounded-xl p-3.5 cursor-pointer transition flex items-center gap-3 border-[#E2D9CC] hover:border-[#CBBFA9] bg-white">
              <input type="radio" name="dispositionOutcome" value="OPD" onchange="handleSimpleDispositionChange('OPD')" class="accent-[#A8432A] w-4 h-4">
              <div>
                <span class="text-xs font-extrabold text-[#182026] block flex items-center gap-1.5"><i class="fa-solid fa-bed-pulse text-[#A8432A]"></i> To Bed</span>
                <span class="text-[11px] text-[#5C6470] block">Admit patient to hospital inpatient bed ward / ICU</span>
              </div>
            </label>
          </div>

          <!-- Bed Select (when Hospital Admission) -->
          <div id="simple-bed-section" class="hidden bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-3 space-y-1.5">
            <label for="simple-bed-select" class="text-xs font-bold text-[#182026] flex items-center gap-1.5">
              <i class="fa-solid fa-bed text-[#A8432A]"></i> Assign Hospital Bed *
            </label>
            <select id="simple-bed-select" class="cp-input !min-h-[44px] !py-2 !text-xs sm:!text-sm"></select>
          </div>
        </div>

        <!-- 4. DOCTOR NOTES (OPTIONAL) -->
        <div class="bg-white rounded-xl p-4 border border-[#E2D9CC] space-y-2">
          <label for="consult-doctor-notes" class="block text-xs font-bold text-[#182026]">Doctor's Advice &amp; Notes (Optional)</label>
          <textarea id="consult-doctor-notes" rows="2" placeholder="e.g. Rest for 3 days, drink plenty of fluids, review after 3 days..." class="cp-input !min-h-[72px] !py-2.5 !text-xs resize-none"></textarea>
        </div>

        <!-- Footer Actions -->
        <div class="pt-3 border-t border-[#E2D9CC] flex items-center justify-between gap-3">
          <button type="button" onclick="closeConsultModal()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-5 !text-xs">
            Cancel
          </button>

          <button type="submit" id="btn-finalize-consult" class="cp-btn cp-btn-pine !min-h-[44px] !px-6 !text-xs sm:!text-sm">
            <i class="fa-solid fa-check"></i>
            <span>Save &amp; Complete Consultation</span>
          </button>
        </div>

      </form>
    </div>

  </div>
</div>

<!-- 4A. CONSULTATION METHOD CHOICE POPUP (Manual vs Upload Images) -->
<div id="modal-consult-choice" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto">
  <div class="cp-card bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl relative border border-[#E2D9CC] my-8">
    <button type="button" onclick="closeConsultChoiceModal()" aria-label="Close dialog" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] w-9 h-9 rounded-xl flex items-center justify-center transition cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-[#E2D9CC]">
      <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] text-[#0F6B58] flex items-center justify-center text-base shrink-0 border border-[#A7DFD2]">
        <i class="fa-solid fa-stethoscope"></i>
      </div>
      <div>
        <h3 class="text-base font-extrabold text-[#182026]">Doctor Consultation</h3>
        <p class="text-xs text-[#5C6470]">Select how to record this patient's consultation &amp; prescription</p>
      </div>
    </div>

    <!-- Patient Summary -->
    <div class="bg-[#FAF7F2] rounded-xl p-3 border border-[#E2D9CC] mb-5 flex items-center justify-between gap-3">
      <div class="min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
          <h4 id="choice-patient-name" class="font-extrabold text-[#182026] text-sm truncate cp-phi-mask">Patient Name</h4>
          <span id="choice-patient-token" class="text-[11px] font-bold px-2 py-0.5 rounded bg-[#182026] text-white cp-mono cp-num">Token #1</span>
        </div>
        <div class="text-xs text-[#5C6470] mt-0.5 flex items-center gap-2 flex-wrap">
          <span id="choice-patient-mrn" class="cp-mono cp-num">MRN: -</span>
          <span>&bull;</span>
          <span id="choice-patient-doctor" class="truncate font-semibold text-[#182026]">Doctor: -</span>
        </div>
      </div>
      <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] shrink-0">Stage 4: In Room</span>
    </div>

    <!-- The 2 Options (Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-5">
      <!-- Option 1: Manual -->
      <button type="button" onclick="selectConsultationMode('manual')" class="group p-4 rounded-2xl border-2 border-[#E2D9CC] hover:border-[#182026] bg-white hover:bg-[#FAF7F2] text-left transition flex flex-col justify-between cursor-pointer">
        <div>
          <div class="w-11 h-11 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-lg mb-3 group-hover:bg-[#182026] group-hover:text-white transition">
            <i class="fa-solid fa-file-pen"></i>
          </div>
          <h4 class="font-extrabold text-sm text-[#182026]">1. Manually</h4>
          <p class="text-xs text-[#5C6470] mt-1 leading-relaxed">Type clinical diagnoses, prescribe medications (dosage, frequency, duration, instructions), and add advice.</p>
        </div>
        <div class="mt-4 pt-3 border-t border-[#E2D9CC] flex items-center justify-between text-xs font-extrabold text-[#182026]">
          <span>Write Prescription</span>
          <i class="fa-solid fa-arrow-right text-[11px] text-[#A8432A] group-hover:translate-x-0.5 transition"></i>
        </div>
      </button>

      <!-- Option 2: Upload Images -->
      <button type="button" onclick="selectConsultationMode('upload')" class="group p-4 rounded-2xl border-2 border-[#E2D9CC] hover:border-[#A8432A] bg-white hover:bg-[#FAF7F2] text-left transition flex flex-col justify-between cursor-pointer">
        <div>
          <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg mb-3 group-hover:bg-[#A8432A] group-hover:text-white transition">
            <i class="fa-solid fa-camera-retro"></i>
          </div>
          <div class="flex items-center gap-1.5">
            <h4 class="font-extrabold text-sm text-[#182026]">2. Upload Images</h4>
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cp-num">Max 5</span>
          </div>
          <p class="text-xs text-[#5C6470] mt-1 leading-relaxed">Capture prescription photo with Camera or upload up to 5 images from Device with live previews &amp; details.</p>
        </div>
        <div class="mt-4 pt-3 border-t border-[#E2D9CC] flex items-center justify-between text-xs font-extrabold text-[#182026]">
          <span>Camera &amp; Device</span>
          <i class="fa-solid fa-arrow-right text-[11px] text-[#A8432A] group-hover:translate-x-0.5 transition"></i>
        </div>
      </button>
    </div>

    <div class="flex justify-end">
      <button type="button" onclick="closeConsultChoiceModal()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 !text-xs">
        Cancel
      </button>
    </div>
  </div>
</div>

<!-- 4B. IMAGE LIGHTBOX PREVIEW MODAL -->
<div id="modal-image-lightbox" class="hidden fixed inset-0 z-60 flex items-center justify-center p-3 sm:p-6 bg-[#182026]/85">
  <div class="relative max-w-4xl max-h-[90vh] bg-[#182026] rounded-2xl overflow-hidden shadow-2xl flex flex-col border border-[#2A353E]">
    <div class="flex items-center justify-between p-3.5 bg-[#182026] border-b border-[#2A353E] text-white">
      <div class="flex items-center gap-2 min-w-0">
        <i class="fa-regular fa-image text-[#F2C9BE]"></i>
        <h4 id="lightbox-title" class="text-xs font-bold truncate">Image Preview</h4>
      </div>
      <button type="button" onclick="closeImageLightbox()" aria-label="Close preview" class="w-8 h-8 rounded-lg bg-[#253038] hover:bg-[#34414B] text-white flex items-center justify-center text-xs transition cursor-pointer">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <div class="flex-1 overflow-auto p-2 flex items-center justify-center bg-black/50">
      <img id="lightbox-img" src="" alt="Full Preview" class="max-w-full max-h-[75vh] object-contain rounded-lg" />
    </div>
  </div>
</div>

<script>
  const SERVER_TODAY_DATE = <?php echo json_encode($todayLocalDate); ?>;

  function escapeJsQueue(str) {
    return (str || '')
      .replace(/\\/g, '\\\\')
      .replace(/'/g, "\\'")
      .replace(/"/g, '&quot;')
      .replace(/[\r\n]+/g, ' ');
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

  function formatDoctorName(name) {
    if (!name) return 'Unassigned';
    const clean = String(name).trim().replace(/^(Dr\.?\s*)+/i, '');
    return clean ? 'Dr. ' + clean : 'Unassigned';
  }

  function getPatientInitials(name, surname) {
    const first = (name || '').trim().charAt(0);
    const second = (surname || '').trim().charAt(0) || (name || '').trim().charAt(1);
    return ((first + second) || 'BM').toUpperCase();
  }

  function formatLocalIsoDate(dateObj) {
    const y = dateObj.getFullYear();
    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
    const d = String(dateObj.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  function formatElapsedMins(totalMins) {
    const mins = Math.max(0, Math.floor(totalMins));
    if (mins < 60) return `${mins}m`;
    const h = Math.floor(mins / 60);
    const rem = mins % 60;
    return `${h}h ${String(rem).padStart(2, '0')}m`;
  }

  const queueFirstSeenMap = new Map();

  function parseSlotDate(dateStr, slotStr) {
    if (!dateStr || !slotStr) return null;
    const m = String(slotStr).trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
    if (!m) return null;
    let hours = parseInt(m[1], 10);
    const mins = parseInt(m[2], 10);
    const mer = m[3].toUpperCase();
    if (mer === 'PM' && hours !== 12) hours += 12;
    if (mer === 'AM' && hours === 12) hours = 0;
    const parts = dateStr.split('-').map(n => parseInt(n, 10));
    if (parts.length !== 3) return null;
    return new Date(parts[0], parts[1] - 1, parts[2], hours, mins, 0, 0);
  }

  function getWaitTimerBadge(p) {
    const isCompleted = (p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed');
    if (isCompleted) {
      return { label: 'Done', toneClass: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]' };
    }
    const isPreBooked = (p.stage === 0 || p.status === 'Pre-Booked' || p.status === 'Online-Booked');
    if (isPreBooked) {
      return { label: p.slot || 'Scheduled', toneClass: 'bg-[#FAF7F2] text-[#4B5563] border-[#E2D9CC]' };
    }

    const now = new Date();
    const todayIso = formatLocalIsoDate(now);
    const rawTs = p.token_assigned_at || p.created_at;
    if (rawTs) {
      const parsedTs = new Date(String(rawTs).replace(' ', 'T'));
      if (!isNaN(parsedTs.getTime())) {
        const diffMins = Math.max(0, Math.floor((now.getTime() - parsedTs.getTime()) / 60000));
        const isLong = diffMins >= 30;
        return {
          label: `Wait ${formatElapsedMins(diffMins)}`,
          toneClass: isLong ? 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]' : 'bg-[#FAF7F2] text-[#182026] border-[#E2D9CC]'
        };
      }
    }

    const slotDt = parseSlotDate(p.date, p.slot);
    if (slotDt && p.date === todayIso) {
      const deltaMs = now.getTime() - slotDt.getTime();
      if (deltaMs >= 0) {
        const waitMins = Math.floor(deltaMs / 60000);
        return {
          label: `Wait ${formatElapsedMins(waitMins)}`,
          toneClass: waitMins >= 30 ? 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]' : 'bg-[#FAF7F2] text-[#182026] border-[#E2D9CC]'
        };
      }
      const aheadMins = Math.ceil(Math.abs(deltaMs) / 60000);
      return {
        label: `In ${formatElapsedMins(aheadMins)}`,
        toneClass: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]'
      };
    }

    if (p.date === todayIso) {
      const key = String(p.appointment_id || p.id || '');
      if (key && !queueFirstSeenMap.has(key)) {
        queueFirstSeenMap.set(key, Date.now());
      }
      const seenAt = queueFirstSeenMap.get(key) || Date.now();
      const liveMins = Math.max(0, Math.floor((Date.now() - seenAt) / 60000));
      return {
        label: `Live ${formatElapsedMins(liveMins)}`,
        toneClass: liveMins >= 30 ? 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]' : 'bg-[#FAF7F2] text-[#182026] border-[#E2D9CC]'
      };
    }

    return {
      label: p.slot || 'Walk-in',
      toneClass: 'bg-[#FAF7F2] text-[#5C6470] border-[#E2D9CC]'
    };
  }

  function refreshWaitTimers() {
    if (!Array.isArray(currentQueue) || currentQueue.length === 0) return;
    document.querySelectorAll('[data-cp-wait-appt]').forEach(el => {
      const appId = el.getAttribute('data-cp-wait-appt');
      const patient = currentQueue.find(item => String(item.appointment_id) === String(appId));
      if (!patient) return;
      const meta = getWaitTimerBadge(patient);
      el.textContent = meta.label;
    });
  }

  function getStageBadgeMeta(p) {
    const isCompleted = (p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed');
    const isPreBooked = (p.stage === 0 || p.status === 'Pre-Booked' || p.status === 'Online-Booked');
    if (isCompleted) {
      return {
        label: 'Completed',
        pillClass: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]',
        icon: 'fa-solid fa-circle-check text-[#0F6B58]'
      };
    }
    if (isPreBooked) {
      return {
        label: 'Scheduled',
        pillClass: 'bg-[#FAF7F2] text-[#4B5563] border-[#E2D9CC]',
        icon: 'fa-solid fa-calendar-check text-[#A8432A]'
      };
    }
    const statusFallback = { 1: 'Checked-In', 2: 'Arrived', 3: 'Waiting Lounge', 4: 'Consulting' };
    const statusText = String(p.status || '').trim() || statusFallback[Number(p.stage)] || 'Checked-In';
    if (Number(p.stage) === 4) {
      return {
        label: `Stage 4: ${escapeHtml(statusText)}`,
        pillClass: 'bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]',
        icon: 'fa-solid fa-stethoscope text-[#A8432A]'
      };
    }
    if (Number(p.stage) === 3) {
      return {
        label: `Stage 3: ${escapeHtml(statusText)}`,
        pillClass: 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]',
        icon: 'fa-solid fa-couch text-[#B45309]'
      };
    }
    if (Number(p.stage) === 2) {
      return {
        label: `Stage 2: ${escapeHtml(statusText)}`,
        pillClass: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]',
        icon: 'fa-solid fa-person-walking-arrow-right text-[#0F6B58]'
      };
    }
    return {
      label: `Stage ${Number(p.stage || 1)}: ${escapeHtml(statusText)}`,
      pillClass: 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE]',
      icon: 'fa-solid fa-clipboard-check text-[#1D4ED8]'
    };
  }

  function toggleMobileRegisterDrawer() {
    const drawer = document.getElementById('mobile-register-drawer');
    const kpi = document.getElementById('register-kpi-strip');
    const btn = document.getElementById('btn-mobile-register-toggle');
    const chev = document.getElementById('mobile-register-chevron');
    if (!drawer || !btn) return;
    const opening = drawer.classList.contains('hidden');
    drawer.classList.toggle('hidden', !opening);
    drawer.classList.toggle('flex', opening);
    if (kpi) {
      kpi.classList.toggle('hidden', !opening);
      kpi.classList.toggle('grid', opening);
    }
    btn.setAttribute('aria-expanded', opening ? 'true' : 'false');
    if (chev) chev.style.transform = opening ? 'rotate(180deg)' : 'rotate(0deg)';
  }

  function toggleMobileQueueFilters() {
    const panel = document.getElementById('queue-secondary-controls');
    const btn = document.getElementById('btn-mobile-queue-filters');
    const chev = document.getElementById('mobile-queue-filters-chevron');
    if (!panel || !btn) return;
    const isHidden = panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !isHidden);
    panel.classList.toggle('flex', isHidden);
    btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    if (chev) chev.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
  }

  function toggleQueueDropdown(id) {
    const dropdown = document.getElementById(id + '-dropdown');
    const icon = document.getElementById(id + '-icon');
    if (!dropdown) return;
    if (dropdown.classList.contains('hidden')) {
      if (id !== 'dept') closeQueueDropdown('dept');
      if (id !== 'doc') closeQueueDropdown('doc');

      dropdown.classList.remove('hidden');
      setTimeout(() => {
        dropdown.classList.remove('opacity-0', 'scale-95');
        if (icon) icon.classList.add('rotate-180');
      }, 10);
    } else {
      closeQueueDropdown(id);
    }
  }

  function closeQueueDropdown(id) {
    const dropdown = document.getElementById(id + '-dropdown');
    const icon = document.getElementById(id + '-icon');
    if (!dropdown) return;
    dropdown.classList.add('opacity-0', 'scale-95');
    if (icon) icon.classList.remove('rotate-180');
    setTimeout(() => {
      dropdown.classList.add('hidden');
    }, 160);
  }

  function selectQueueFilter(id, value, displayHtml) {
    const el1 = document.getElementById('queue-' + id + '-filter');
    const el2 = document.getElementById('queue-' + (id === 'doc' ? 'doctor' : id) + '-filter');
    if (el1) el1.value = value;
    if (el2) el2.value = value;
    const disp = document.getElementById(id + '-display');
    if (disp) disp.innerHTML = displayHtml;
    if (id === 'doc') {
      const mobLbl = document.getElementById('mobile-active-doctor-label');
      if (mobLbl) mobLbl.textContent = disp ? disp.textContent.trim() : 'All Doctors';
    }
    closeQueueDropdown(id);
    renderQueuePipeline(currentQueue);
  }

  // Close dropdowns on outside click
  document.addEventListener('click', function(e) {
    if (!e.target.closest('#dept-filter-container')) closeQueueDropdown('dept');
    if (!e.target.closest('#doc-filter-container')) closeQueueDropdown('doc');
  });

  let lineRunning = true;
  let currentQueue = [];
  let displayMode = 'table';
  let mobileStageFilter = 'all';
  let hasLoadedInitialQueue = false;
  let lastQueueFetchHadError = false;
  let allDirectoryPatients = [];
  let allHospitalDoctors = [];
  let advanceAppointments = [];
  let advanceViewOpen = false;
  let advanceFilterMode = 'upcoming'; // 'upcoming' | 'today' | 'custom'
  let advanceCustomDate = '';

  // Stage sliders and view mode states
  let stageSliderIndices = { 1: 0, 2: 0, 3: 0, 4: 0 };
  let stageModes = { 1: 'slider', 2: 'slider', 3: 'slider', 4: 'slider' };

  let pendingMoveArgs = null;

  // Consultation state variables
  let selectedConsultFile = null;
  let selectedDiagnoses = new Set();
  let activeConsultPatientId = null;
  let activeConsultAppId = null;
  let activeConsultQueuePatient = null;
  let currentConsultTab = 'manual'; // 'manual' | 'upload'
  let consultMedicinesList = []; // [{ name, dose, freq, duration, note }]
  let consultUploadedImages = []; // [{ file, name, type, size, sizeStr, source, previewUrl }] (MAX 5)
  let consultSavedImages = []; // images loaded from DB
  let allBeds = [];

  window.addEventListener('DOMContentLoaded', () => {
    if (window.CarePulseMotion) {
      CarePulseMotion.staggerEnter('.cp-queue-enter', { y: 12, duration: 0.24, stagger: 0.04 });
    }
    loadDepartments();
    fetchQueuePipeline(true);
    fetchBedsForModal();
    fetchAllDirectoryPatients();
    fetchAdvanceAppointments();
    loadHospitalDoctorsForAdvance();
    setupTouchSwipeForLanes();
    setInterval(() => fetchQueuePipeline(false), 10000);
    setInterval(refreshWaitTimers, 30000);
  });

  async function fetchAllDirectoryPatients() {
    try {
      const res = await fetch('api/patients.php?action=get_all');
      const data = await res.json();
      if (data.status === 'success') {
        allDirectoryPatients = data.patients;
        populateAdvancePatientDropdown();
      }
    } catch (e) {}
  }

  function populateAdvancePatientDropdown() {
    const sel = document.getElementById('adv-patient-id');
    if (!sel) return;
    sel.innerHTML = '<option value="">Select registered patient...</option>';
    allDirectoryPatients.forEach(p => {
      sel.innerHTML += `<option value="${p.id}">${p.name} ${p.surname} (${p.id}) - ${p.phone || 'No phone'}</option>`;
    });
  }

  async function loadHospitalDoctorsForAdvance() {
    try {
      const res = await fetch('api/doctors.php?action=get_hospital_doctors');
      const data = await res.json();
      if (data.status === 'success') {
        allHospitalDoctors = data.doctors;
        const sel = document.getElementById('adv-doctor-id');
        if (sel) sel.innerHTML = '<option value="">Choose doctor...</option>';
        const filterDropdown = document.getElementById('doc-dropdown');
        if (filterDropdown) {
          filterDropdown.innerHTML = '';
          const allDiv = document.createElement('div');
          allDiv.className = "px-3 py-2 hover:bg-[#FAF7F2] hover:text-[#182026] cursor-pointer text-xs font-semibold text-[#4B5563] transition";
          allDiv.textContent = "All Doctors";
          allDiv.onclick = () => selectQueueFilter('doc', 'All', 'All Doctors');
          filterDropdown.appendChild(allDiv);

          allHospitalDoctors.forEach(d => {
            const spec = d.categories && d.categories.length ? ' (' + d.categories.join(', ') + ')' : '';
            const optHTML = '<option value="' + d.id + '">' + d.name + spec + '</option>';
            if (sel) sel.innerHTML += optHTML;

            const docDiv = document.createElement('div');
            docDiv.className = "px-3 py-2 hover:bg-[#FAF7F2] hover:text-[#182026] cursor-pointer text-xs font-semibold text-[#4B5563] transition";
            docDiv.textContent = d.name + spec;
            docDiv.onclick = () => selectQueueFilter('doc', d.id, d.name);
            filterDropdown.appendChild(docDiv);
          });
        }
        renderMobileDoctorChips();
      }
    } catch (e) {}
  }

  function setMobileStageFilter(stageKey) {
    mobileStageFilter = stageKey;
    const keys = ['all', 1, 2, 3, 4, 5];
    keys.forEach(k => {
      const btn = document.getElementById(`mob-stage-btn-${k}`);
      if (!btn) return;
      const isActive = (String(k) === String(stageKey));
      btn.className = isActive
        ? 'shrink-0 min-h-[44px] px-3.5 rounded-xl bg-[#A8432A] text-white text-xs font-extrabold flex items-center gap-1.5 cursor-pointer transition'
        : 'shrink-0 min-h-[44px] px-3 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] text-xs font-bold flex items-center gap-1.5 cursor-pointer transition';
      const badge = document.getElementById(`mob-stage-count-${k}`);
      if (badge) {
        badge.className = isActive
          ? 'cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-white/20 text-white'
          : 'cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md bg-[#FAF7F2] text-[#4B5563]';
      }
    });
    renderQueuePipeline(currentQueue);
  }

  function renderMobileDoctorChips() {
    const container = document.getElementById('mobile-doctor-chips');
    if (!container) return;

    const filterDocEl = document.getElementById('queue-doc-filter') || document.getElementById('queue-doctor-filter');
    const activeDocId = filterDocEl ? String(filterDocEl.value) : 'All';
    const filterDept = document.getElementById('queue-dept-filter') ? document.getElementById('queue-dept-filter').value : 'All';

    const deptQueue = (currentQueue || []).filter(p => filterDept === 'All' || String(p.dept) === String(filterDept));
    const docMap = new Map();

    (allHospitalDoctors || []).forEach(d => {
      docMap.set(String(d.id), { id: String(d.id), name: formatDoctorName(d.name), count: 0 });
    });
    deptQueue.forEach(p => {
      if (!p.doctor_id) return;
      const key = String(p.doctor_id);
      if (!docMap.has(key)) {
        docMap.set(key, { id: key, name: formatDoctorName(p.doctor), count: 0 });
      }
      docMap.get(key).count += 1;
    });

    const isAllActive = activeDocId === 'All';
    let html = `
      <button type="button" onclick="selectQueueFilter('doc', 'All', 'All Doctors')" class="shrink-0 min-h-[44px] px-3.5 rounded-xl ${isAllActive ? 'bg-[#182026] text-white' : 'bg-white border border-[#E2D9CC] text-[#182026]'} text-xs font-extrabold flex items-center gap-2 cursor-pointer transition">
        <span>All Doctors</span>
        <span class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md ${isAllActive ? 'bg-white/20 text-white' : 'bg-[#FAF7F2] text-[#4B5563]'}">${deptQueue.length}</span>
      </button>
    `;

    docMap.forEach(doc => {
      const isSelected = activeDocId === doc.id;
      html += `
        <button type="button" onclick="selectQueueFilter('doc', '${escapeJsQueue(doc.id)}', '${escapeJsQueue(doc.name)}')" class="shrink-0 min-h-[44px] px-3.5 rounded-xl ${isSelected ? 'bg-[#182026] text-white' : 'bg-white border border-[#E2D9CC] text-[#182026]'} text-xs font-bold flex items-center gap-2 cursor-pointer transition">
          <i class="fa-solid fa-user-doctor text-[11px] ${isSelected ? 'text-[#F2C9BE]' : 'text-[#A8432A]'}"></i>
          <span class="truncate max-w-[140px]">${escapeHtml(doc.name)}</span>
          <span class="cp-mono cp-num text-[11px] px-1.5 py-0.5 rounded-md ${isSelected ? 'bg-white/20 text-white' : 'bg-[#FAF7F2] text-[#4B5563]'}">${doc.count}</span>
        </button>
      `;
    });

    container.innerHTML = html;
  }
  
  function setAdvanceDateFilter(mode) {
    advanceFilterMode = mode;
    const dateInput = document.getElementById('adv-custom-date');
    if (mode === 'today') {
      const todayStr = formatLocalIsoDate(new Date());
      advanceCustomDate = todayStr;
      if (dateInput) dateInput.value = todayStr;
    } else if (mode === 'upcoming') {
      advanceCustomDate = '';
      if (dateInput) dateInput.value = '';
    }
    updateAdvanceFilterUI();
    if (!advanceViewOpen) {
      toggleAdvanceScheduleView();
    } else {
      fetchAdvanceAppointments();
    }
  }

  function handleAdvanceDatePick(val) {
    if (!val) {
      setAdvanceDateFilter('upcoming');
      return;
    }
    advanceFilterMode = 'custom';
    advanceCustomDate = val;
    updateAdvanceFilterUI();
    if (!advanceViewOpen) {
      toggleAdvanceScheduleView();
    } else {
      fetchAdvanceAppointments();
    }
  }

  function clearAdvanceCustomDate() {
    setAdvanceDateFilter('upcoming');
  }

  function updateAdvanceFilterUI() {
    const btnUpcoming = document.getElementById('btn-adv-filter-upcoming');
    const btnToday = document.getElementById('btn-adv-filter-today');
    const clearBtn = document.getElementById('adv-clear-date-btn');
    const dateInput = document.getElementById('adv-custom-date');

    const activeBtnClass = "text-xs px-2.5 py-1.5 rounded-lg transition bg-[#182026] text-white font-bold";
    const inactiveBtnClass = "text-xs px-2.5 py-1.5 rounded-lg transition bg-transparent hover:bg-[#F2ECE1] text-[#4B5563] font-semibold";

    if (btnUpcoming) {
      btnUpcoming.className = (advanceFilterMode === 'upcoming') ? activeBtnClass : inactiveBtnClass;
    }
    if (btnToday) {
      btnToday.className = (advanceFilterMode === 'today') ? activeBtnClass : inactiveBtnClass;
    }
    if (dateInput) {
      if (advanceFilterMode === 'custom') {
        dateInput.classList.add('ring-1', 'ring-[#A8432A]', 'border-[#A8432A]');
      } else {
        dateInput.classList.remove('ring-1', 'ring-[#A8432A]', 'border-[#A8432A]');
      }
    }
    if (clearBtn) {
      if (advanceFilterMode === 'custom' || advanceFilterMode === 'today') {
        clearBtn.classList.remove('hidden');
      } else {
        clearBtn.classList.add('hidden');
      }
    }
  }

  async function fetchAdvanceAppointments() {
    try {
      let url = 'api/queue.php?action=get_advance_appointments';
      if ((advanceFilterMode === 'today' || advanceFilterMode === 'custom') && advanceCustomDate) {
        url += '&date=' + encodeURIComponent(advanceCustomDate);
      }
      const res = await fetch(url);
      const data = await res.json();
      if (data.status === 'success') {
        advanceAppointments = data.appointments || [];
        const countBadge = document.getElementById('advance-count-badge');
        if (countBadge) countBadge.textContent = advanceAppointments.length;
        const headerBadge = document.getElementById('advance-count-badge-header');
        if (headerBadge) headerBadge.textContent = advanceAppointments.length;

        const sumEl = document.getElementById('advance-filter-summary');
        const countLabel = document.getElementById('advance-filter-count-label');
        if (sumEl) {
          if (advanceFilterMode === 'today') {
            sumEl.innerHTML = `Showing: <strong class="text-[#182026]">Today's Appointments (<span class="cp-mono cp-num">${escapeHtml(advanceCustomDate)}</span>)</strong>`;
          } else if (advanceFilterMode === 'custom') {
            sumEl.innerHTML = `Showing: <strong class="text-[#182026]">Appointments for Date: <span class="cp-mono cp-num">${escapeHtml(advanceCustomDate)}</span></strong>`;
          } else {
            sumEl.innerHTML = `Showing: <strong class="text-[#182026]">All Upcoming Pre-Booked Appointments</strong>`;
          }
        }
        if (countLabel) {
          countLabel.textContent = `${advanceAppointments.length} appointment${advanceAppointments.length === 1 ? '' : 's'}`;
        }

        renderAdvanceAppointments();
      }
    } catch (e) {
      console.error("fetchAdvanceAppointments error:", e);
    }
  }

  function toggleAdvanceScheduleView() {
    advanceViewOpen = !advanceViewOpen;
    const container = document.getElementById('advance-schedule-container');
    const chevron = document.getElementById('advance-chevron');
    if (advanceViewOpen) {
      container.classList.remove('hidden');
      chevron.className = "fa-solid fa-chevron-up text-[10px]";
      fetchAdvanceAppointments();
    } else {
      container.classList.add('hidden');
      chevron.className = "fa-solid fa-chevron-down text-[10px]";
    }
  }

  function renderAdvanceAppointments() {
    const container = document.getElementById('advance-schedule-cards');
    if (!container) return;
    container.innerHTML = '';
    if (advanceAppointments.length === 0) {
      let emptyText = "No upcoming pre-booked appointments found. Click '+ Schedule New' to book ahead.";
      if (advanceFilterMode === 'today') {
        emptyText = `No appointments scheduled for Today (${advanceCustomDate}).`;
      } else if (advanceFilterMode === 'custom') {
        emptyText = `No appointments scheduled for ${advanceCustomDate}.`;
      }
      container.innerHTML = `<div class="col-span-full text-center py-6 px-4 bg-[#FAF7F2] rounded-xl border border-dashed border-[#CBBFA9] text-[#5C6470] text-xs">
        <i class="fa-regular fa-calendar-xmark text-xl text-[#CBBFA9] mb-1.5 block"></i>
        <span class="font-semibold text-[#4B5563] block">${emptyText}</span>
      </div>`;
      return;
    }

    advanceAppointments.forEach(a => {
      const isToday = a.date === formatLocalIsoDate(new Date());
      const apptCode = a.appointment_code || ('APP-' + String(a.id).padStart(4, '0'));
      const aStr = encodeURIComponent(JSON.stringify({
        appointment_id: a.id,
        appointment_code: apptCode,
        id: a.patient_id,
        name: a.name,
        surname: a.surname,
        doctor_id: a.doctor_id,
        doctor: a.doctor_name,
        type: a.type || 'General Consultation',
        symptoms: a.symptoms || '',
        date: a.date,
        slot: a.slot,
        stage: a.stage || 0,
        status: a.status || 'Pre-Booked'
      }));

      const isPreBooked = (a.status === 'Pre-Booked' || a.stage === 0);
      const isCheckedIn = (a.status === 'Checked-In' || a.stage === 1 || a.status === 'Available at Hospital' || a.stage === 2);

      const card = document.createElement('div');
      card.className = "cp-card bg-white hover:bg-[#FAF7F2] rounded-xl p-3.5 border border-[#E2D9CC] transition flex flex-col justify-between";
      card.innerHTML = `
        <div>
          <div class="flex items-center justify-between gap-1 mb-2">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full cp-num ${isToday ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]'}">
                ${isToday ? 'Today' : escapeHtml(a.date)}
              </span>
              <span class="text-[10px] cp-mono cp-num font-bold px-1.5 py-0.5 rounded bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]">
                ${escapeHtml(apptCode)}
              </span>
            </div>
            <span class="text-[10px] cp-mono cp-num font-semibold text-[#4B5563] bg-[#FAF7F2] px-2 py-0.5 rounded border border-[#E2D9CC]">
              <i class="fa-regular fa-clock text-[#A8432A] mr-1"></i>${escapeHtml(a.slot || 'N/A')}
            </span>
          </div>

          <div class="flex items-start justify-between gap-1">
            <div class="cursor-pointer group" onclick="openPatientDossier('${escapeJsQueue(a.patient_id)}')" title="Click to view patient dossier">
              <h5 class="font-extrabold text-[#182026] text-xs leading-tight group-hover:text-[#A8432A] transition flex items-center gap-1">
                <span class="cp-phi-mask">${escapeHtml(a.name)} ${escapeHtml(a.surname)}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-[#5C6470] opacity-0 group-hover:opacity-100 transition"></i>
              </h5>
              <p class="text-[10px] cp-mono cp-num text-[#5C6470] mt-0.5">${escapeHtml(a.patient_id)}</p>
            </div>
            <button type="button" onclick="openPatientDossier('${escapeJsQueue(a.patient_id)}')" class="text-[10px] bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC] font-bold px-2 py-1 rounded-lg transition flex items-center gap-1 shrink-0 cursor-pointer" title="View Patient Dossier">
              <i class="fa-solid fa-folder-open text-[#A8432A]"></i> Dossier
            </button>
          </div>

          <div class="mt-2 text-[11px] text-[#4B5563] bg-[#FAF7F2] p-2 rounded-lg border border-[#E2D9CC] space-y-0.5">
            <div><span class="text-[#5C6470]">Doctor:</span> <strong class="text-[#182026]">${escapeHtml(a.doctor_name || 'Unassigned')}</strong></div>
            <div class="truncate"><span class="text-[#5C6470]">Reason:</span> ${escapeHtml(a.symptoms || 'General Consultation')}</div>
          </div>
        </div>

        <div class="mt-3 pt-2 border-t border-[#E2D9CC] flex items-center justify-between gap-1">
          <span class="text-[10px] font-bold text-[#5C6470] truncate">${escapeHtml(a.status)}</span>
          <div class="flex items-center gap-1 shrink-0">
            <button type="button" onclick="openEditAppointmentModal('${aStr}')" class="w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#FAF7F2] text-[#182026] flex items-center justify-center text-[10px] transition cursor-pointer" title="Edit Appointment"><i class="fa-solid fa-pen"></i></button>
            <button type="button" onclick="confirmDeleteAppointment(${a.id}, '${escapeJsQueue(a.name)} ${escapeJsQueue(a.surname)}', '${escapeJsQueue(apptCode)}')" class="w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] hover:bg-[#FEE2E2] text-[#C81E1E] flex items-center justify-center text-[10px] transition cursor-pointer" title="Cancel Appointment"><i class="fa-solid fa-trash-can"></i></button>
            ${isPreBooked ? `<button type="button" onclick="checkInAdvancePatient(${a.id})" class="text-[10px] bg-[#A8432A] hover:bg-[#8F3721] text-white font-bold px-2.5 py-1 rounded-lg transition flex items-center gap-1 cursor-pointer"><i class="fa-solid fa-check"></i> Check-In</button>` : ''}
            ${isCheckedIn ? `<button type="button" onclick="undoCheckInToPreBookedById(${a.id})" class="text-[10px] bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] font-bold px-2 py-1 rounded-lg transition flex items-center gap-1 cursor-pointer" title="Undo Check-In and revert to Pre-Booked"><i class="fa-solid fa-rotate-left"></i> Undo</button>` : ''}
          </div>
        </div>
      `;
      container.appendChild(card);
    });
  }

  async function checkInAdvancePatient(appointmentId) {
    try {
      const res = await fetch('api/queue.php?action=check_in_advance', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ appointment_id: appointmentId })
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Checked In', 'Patient moved to Stage 1 (Checked-In).');
        fetchAdvanceAppointments();
        fetchQueuePipeline(false);
      } else {
        showToast('Error', data.message || 'Check-in failed', 'error');
      }
    } catch (e) {
      showToast('Error', 'Network error during check-in', 'error');
    }
  }

  async function undoCheckInToPreBooked(pStr) {
    const p = typeof pStr === 'string' ? JSON.parse(decodeURIComponent(pStr)) : pStr;
    const apptId = p.appointment_id || p.id;
    const name = `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient';
    const apptCode = p.appointment_code || ('APP-' + String(apptId).padStart(4, '0'));

    openConfirmModal(
      'Undo Check-In?',
      `Revert <strong>${escapeHtml(name)}</strong> (${escapeHtml(apptCode)}) back to <strong>Pre-Booked</strong> status?<br><span class="text-xs text-[#5C6470] mt-1 block">This will remove the patient from Stage 1 in the live queue.</span>`,
      '',
      async () => {
        try {
          const res = await fetch('api/queue.php?action=undo_check_in', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ appointment_id: apptId })
          });
          const data = await res.json();
          if (data.status === 'success') {
            showToast('Check-In Undone', 'Appointment returned to Pre-Booked.');
            fetchQueuePipeline(false);
            fetchAdvanceAppointments();
          } else {
            showToast('Error', data.message || 'Failed to undo check-in', 'error');
          }
        } catch (e) {
          showToast('Error', 'Network error during undo', 'error');
        }
      },
      'warning'
    );
  }

  async function undoCheckInToPreBookedById(appointmentId) {
    const appt = advanceAppointments.find(a => a.id == appointmentId) || {};
    const name = `${appt.name || ''} ${appt.surname || ''}`.trim() || 'Patient';
    const apptCode = appt.appointment_code || ('APP-' + String(appointmentId).padStart(4, '0'));

    openConfirmModal(
      'Undo Check-In?',
      `Revert <strong>${escapeHtml(name)}</strong> (${escapeHtml(apptCode)}) back to <strong>Pre-Booked</strong> status?<br><span class="text-xs text-[#5C6470] mt-1 block">This will update the appointment status back to Pre-Booked.</span>`,
      '',
      async () => {
        try {
          const res = await fetch('api/queue.php?action=undo_check_in', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ appointment_id: appointmentId })
          });
          const data = await res.json();
          if (data.status === 'success') {
            showToast('Check-In Undone', 'Appointment returned to Pre-Booked.');
            fetchAdvanceAppointments();
            fetchQueuePipeline(false);
          } else {
            showToast('Error', data.message || 'Failed to undo check-in', 'error');
          }
        } catch (e) {
          showToast('Error', 'Network error during undo', 'error');
        }
      },
      'warning'
    );
  }

  function isFutureOrPrebookedAppointment(p) {
    if (!p) return false;
    const today = formatLocalIsoDate(new Date());
    if (p.date && p.date > today) return true;
    if (p.slot && p.slot !== 'Walk-in' && p.slot !== 'Immediate Walk-In') {
      return true;
    }
    return false;
  }

  function handlePatientSearch() {
    const rawQ = (document.getElementById('queue-patient-search').value || '').trim();
    const dropdown = document.getElementById('patient-search-dropdown');
    dropdown.innerHTML = '';
    if (rawQ.length < 1) {
      dropdown.classList.add('hidden');
      return;
    }

    const terms = rawQ.toLowerCase().split(/\s+/).filter(Boolean);
    const filtered = (allDirectoryPatients || []).filter(p => {
      if (terms.length === 0) return true;
      const searchable = [
        p.id,
        p.name,
        p.surname,
        `${p.name || ''} ${p.surname || ''}`,
        `${p.surname || ''} ${p.name || ''}`,
        p.father_name,
        p.phone,
        p.blood_group,
        p.gender,
        p.age ? `${p.age}` : '',
        p.demographics
      ].filter(Boolean).join(' ').toLowerCase();

      return terms.every(term => searchable.includes(term));
    });

    if (filtered.length === 0) {
      dropdown.innerHTML = '<div class="p-3.5 text-xs text-[#5C6470] font-semibold text-center">No matching patients</div>';
    } else {
      filtered.slice(0, 8).forEach(p => {
        const div = document.createElement('div');
        div.className = "p-2.5 hover:bg-[#FAF7F2] cursor-pointer flex justify-between items-center gap-2 transition";
        div.innerHTML = `
          <div class="min-w-0">
            <div class="font-extrabold text-[#182026] text-xs truncate cp-phi-mask">${escapeHtml(p.name)} ${escapeHtml(p.surname)}</div>
            <div class="text-[11px] text-[#5C6470] cp-mono cp-num mt-0.5 truncate">${escapeHtml(p.id)} &bull; ${escapeHtml(p.phone || 'No phone')}</div>
          </div>
          <button type="button" class="cp-btn cp-btn-primary !min-h-[36px] !py-1 !px-3 !text-xs shrink-0" onclick="openBookingModalFromSearch('${escapeJsQueue(p.id)}', '${escapeJsQueue(p.name)}', '${escapeJsQueue(p.surname)}')">Add</button>
        `;
        dropdown.appendChild(div);
      });
    }
    dropdown.classList.remove('hidden');
  }

  async function loadDepartments() {
    try {
      const res = await fetch('api/booking.php?action=get_categories');
      const data = await res.json();
      if (data.status === 'success') {
        const dropdown = document.getElementById('dept-dropdown');
        if (dropdown) {
          data.categories.forEach(d => {
            const safeName = escapeJsQueue(d.name);
            dropdown.innerHTML += `<div onclick="selectQueueFilter('dept', '${escapeJsQueue(d.id)}', '${safeName}')" class="px-3 py-2 hover:bg-[#FAF7F2] hover:text-[#182026] cursor-pointer text-xs font-semibold text-[#4B5563] transition">${escapeHtml(d.name)}</div>`;
          });
        }
      }
    } catch (e) {}
  }

  // Close search dropdown on click outside
  document.addEventListener('click', (e) => {
    if (!e.target.closest('#queue-patient-search') && !e.target.closest('#patient-search-dropdown')) {
      const dropdown = document.getElementById('patient-search-dropdown');
      if (dropdown) dropdown.classList.add('hidden');
    }
  });

  function openBookingModalFromSearch(id, name, surname) {
    const dropdown = document.getElementById('patient-search-dropdown');
    if (dropdown) dropdown.classList.add('hidden');
    document.getElementById('queue-patient-search').value = '';
    if (typeof openBookingModal === 'function') {
      openBookingModal(id, name, surname);
    }
  }

  function setQueueDisplayMode(mode) {
    displayMode = mode;
    document.getElementById('btn-queue-view-kanban').className = mode === 'kanban'
      ? "px-3 py-1.5 rounded-lg bg-[#182026] text-white font-bold transition cursor-pointer"
      : "px-3 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] font-semibold transition cursor-pointer";
    document.getElementById('btn-queue-view-table').className = mode === 'table'
      ? "px-3 py-1.5 rounded-lg bg-[#182026] text-white font-bold transition cursor-pointer"
      : "px-3 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] font-semibold transition cursor-pointer";

    document.getElementById('queue-container-kanban').classList.toggle('hidden', mode !== 'kanban');
    document.getElementById('queue-container-table').classList.toggle('hidden', mode !== 'table');
    renderQueuePipeline(currentQueue);
  }

  async function toggleDoctorLine() {
    try {
      const nextState = !lineRunning;
      await fetch('api/queue.php?action=toggle_line', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ running: nextState ? 1 : 0 })
      });
      lineRunning = nextState;
      fetchQueuePipeline(false);
      showToast('Line Status', lineRunning ? 'Queue is now active.' : 'Queue paused.');
    } catch (e) {}
  }

  let selectedQueueDate = SERVER_TODAY_DATE || formatLocalIsoDate(new Date());

  function updateRegisterBar(data) {
    const titleEl = document.getElementById('register-date-title');
    const badgeEl = document.getElementById('register-live-indicator');
    const dateInput = document.getElementById('queue-custom-date');
    const btnToday = document.getElementById('btn-reg-today');

    const isoDate = data.selected_date || selectedQueueDate || SERVER_TODAY_DATE || formatLocalIsoDate(new Date());
    const dispDate = data.date_display || isoDate;
    if (dateInput) dateInput.value = isoDate;
    if (titleEl) titleEl.innerHTML = `<span>${escapeHtml(dispDate)}</span>`;

    if (data.is_today) {
      if (badgeEl) {
        badgeEl.className = "cp-pill text-[11px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]";
        badgeEl.innerHTML = '<span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span><span id="register-live-text">Live Today</span>';
      }
      if (btnToday) {
        btnToday.className = "min-h-[44px] md:min-h-[36px] px-3.5 py-1.5 rounded-xl bg-[#0F6B58] hover:bg-[#0B5647] text-white font-extrabold text-xs transition flex items-center gap-1.5 cursor-pointer shrink-0";
      }
    } else {
      if (badgeEl) {
        badgeEl.className = "cp-pill text-[11px] bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]";
        badgeEl.innerHTML = '<i class="fa-solid fa-calendar text-[10px] text-[#B45309]"></i><span id="register-live-text">Daily Register</span>';
      }
      if (btnToday) {
        btnToday.className = "min-h-[44px] md:min-h-[36px] px-3.5 py-1.5 rounded-xl bg-white hover:bg-[#F2ECE1] text-[#182026] border border-[#CBBFA9] font-bold text-xs transition flex items-center gap-1.5 cursor-pointer shrink-0";
      }
    }

    if (data.stats) {
      const elTotal = document.getElementById('stat-total-reg');
      const elQueue = document.getElementById('stat-in-queue');
      const elConsult = document.getElementById('stat-in-consult');
      const elComp = document.getElementById('stat-completed');
      if (elTotal) elTotal.textContent = data.stats.total || 0;
      if (elQueue) elQueue.textContent = (data.stats.waiting || 0) + (data.stats.consultation || 0);
      if (elConsult) elConsult.textContent = data.stats.consultation || 0;
      if (elComp) elComp.textContent = data.stats.completed || 0;

      const tableSummaryEl = document.getElementById('table-register-summary');
      const mobSum = document.getElementById('mob-register-summary-count');
      if (mobSum) mobSum.textContent = `${data.stats.total || 0} Pts`;
      if (tableSummaryEl) {
        tableSummaryEl.innerHTML = `Showing <strong class="cp-num">${data.stats.total || 0}</strong> registered applications for <strong>${escapeHtml(dispDate)}</strong>`;
      }
    }
  }

  function selectQueueToday() {
    selectedQueueDate = formatLocalIsoDate(new Date());
    fetchQueuePipeline(false, true);
  }

  function onQueueDateChange(val) {
    if (!val) return;
    selectedQueueDate = val;
    fetchQueuePipeline(false, true);
  }

  function navigateQueueDate(days) {
    const parts = (selectedQueueDate || formatLocalIsoDate(new Date())).split('-').map(n => parseInt(n, 10));
    const d = new Date(parts[0], parts[1] - 1, parts[2] + days);
    selectedQueueDate = formatLocalIsoDate(d);
    fetchQueuePipeline(false, true);
  }

  async function fetchQueuePipeline(isInitial = false, isUserAction = false) {
    const skelEl = document.getElementById('queue-loading-skeleton');
    const viewsStage = document.getElementById('queue-views-stage');
    const showInitialSkeleton = (isInitial && !hasLoadedInitialQueue);

    if (showInitialSkeleton && window.HospitalPreloader) {
      if (skelEl) {
        skelEl.classList.remove('hidden');
        HospitalPreloader.renderSkeleton('queue-loading-skeleton', 'queue', 4);
      }
      if (viewsStage) viewsStage.classList.add('hidden');
      HospitalPreloader.show({
        title: 'Live OPD Queue Pipeline',
        subtitle: 'Syncing live tokens, consultation rooms & waiting lines...',
        onRetry: () => fetchQueuePipeline(true, true)
      });
    } else if (isUserAction && window.HospitalPreloader) {
      HospitalPreloader.show({
        title: 'Refreshing Daily Register',
        subtitle: `Loading queue records for ${selectedQueueDate}...`,
        onRetry: () => fetchQueuePipeline(false, true)
      });
    }

    try {
      const url = `api/queue.php?action=get_queue&date=${encodeURIComponent(selectedQueueDate)}`;
      const res = await fetch(url);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const data = await res.json();
      if (data.status === 'success') {
        lineRunning = data.lineRunning;
        currentQueue = data.queue || [];
        hasLoadedInitialQueue = true;

        if (skelEl) {
          if (window.HospitalPreloader) HospitalPreloader.clearSkeleton('queue-loading-skeleton');
          skelEl.innerHTML = '';
          skelEl.classList.add('hidden');
        }
        if (viewsStage) viewsStage.classList.remove('hidden');

        updateRegisterBar(data);
        renderQueuePipeline(currentQueue);

        if (window.HospitalPreloader && (showInitialSkeleton || isUserAction || lastQueueFetchHadError)) {
          HospitalPreloader.setSuccess(
            lastQueueFetchHadError
              ? 'Connection restored. Live OPD queue synchronized.'
              : 'Live OPD queue and daily register synchronized.'
          );
        }
        lastQueueFetchHadError = false;
      } else {
        throw new Error(data.message || 'Failed to fetch queue');
      }
    } catch (e) {
      console.error(e);
      if (showInitialSkeleton) {
        if (skelEl) {
          if (window.HospitalPreloader) HospitalPreloader.clearSkeleton('queue-loading-skeleton');
          skelEl.innerHTML = '';
          skelEl.classList.add('hidden');
        }
        if (viewsStage) viewsStage.classList.remove('hidden');
      }

      lastQueueFetchHadError = true;
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: hasLoadedInitialQueue ? 'Queue Sync Interrupted' : 'Queue Pipeline Sync Failed',
          message: hasLoadedInitialQueue
            ? 'Showing last loaded patient queue. Live polling will retry automatically.'
            : 'Unable to retrieve live patient waiting queue from hospital server.',
          detail: e.message || 'Network connection failed',
          onRetry: () => fetchQueuePipeline(!hasLoadedInitialQueue, true)
        });
      }
    }
  }

  function toggleLaneMode(stageNum) {
    stageModes[stageNum] = stageModes[stageNum] === 'slider' ? 'stack' : 'slider';
    renderQueuePipeline(currentQueue);
  }

  function slideStage(stageNum, delta) {
    const list = getStageList(stageNum);
    if (!list || list.length <= 1) return;
    let nextIdx = stageSliderIndices[stageNum] + delta;
    if (nextIdx < 0) nextIdx = list.length - 1;
    if (nextIdx >= list.length) nextIdx = 0;
    stageSliderIndices[stageNum] = nextIdx;
    renderLane(`lane-stage-${stageNum}`, list, stageNum);
  }

  function getStageList(stageNum) {
    const filterDept = document.getElementById('queue-dept-filter') ? document.getElementById('queue-dept-filter').value : 'All';
    const filterDocEl = document.getElementById('queue-doc-filter') || document.getElementById('queue-doctor-filter');
    const filterDoc = filterDocEl ? filterDocEl.value : 'All';
    const filtered = currentQueue.filter(p => (filterDept === 'All' || String(p.dept) === String(filterDept)) && (filterDoc === 'All' || String(p.doctor_id) === String(filterDoc)));
    filtered.sort((a, b) => {
      const tA = (a.token_no && parseInt(a.token_no) > 0) ? parseInt(a.token_no) : 999999;
      const tB = (b.token_no && parseInt(b.token_no) > 0) ? parseInt(b.token_no) : 999999;
      if (tA !== tB) return tA - tB;
      return (a.appointment_id || 0) - (b.appointment_id || 0);
    });
    return filtered.filter(p => p.stage === stageNum);
  }

  function getMobilePrimaryActionHtml(p, pStr) {
    const isCompleted = (p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed');
    const isPreBooked = (p.stage === 0 || p.status === 'Pre-Booked' || p.status === 'Online-Booked');
    if (isPreBooked) {
      return `<button type="button" onclick="checkInAdvancePatient(${p.appointment_id})" class="cp-btn cp-btn-primary w-full !min-h-[48px] !text-sm"><i class="fa-solid fa-check"></i><span>Check-In Patient</span></button>`;
    }
    if (isCompleted) {
      return `<button type="button" onclick="openPatientDossier('${escapeJsQueue(p.id)}')" class="cp-btn cp-btn-secondary w-full !min-h-[48px] !text-sm"><i class="fa-solid fa-folder-open text-[#0F6B58]"></i><span>View Patient Dossier</span></button>`;
    }
    if (p.stage === 1) {
      return `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'Available at Hospital', 2, 'Patient arrived at hospital desk.')" class="cp-btn cp-btn-ink w-full !min-h-[48px] !text-sm"><i class="fa-solid fa-check"></i><span>Mark Arrived</span></button>`;
    }
    if (p.stage === 2) {
      return `<button type="button" onclick="attemptMoveToWaiting('${pStr}')" class="cp-btn cp-btn-ink w-full !min-h-[48px] !text-sm"><i class="fa-solid fa-couch"></i><span>Send to Waiting</span></button>`;
    }
    if (p.stage === 3) {
      return `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'In Consulting Room', 4, 'Called into consulting room.')" class="cp-btn cp-btn-primary w-full !min-h-[48px] !text-sm"><i class="fa-solid fa-door-open"></i><span>Engage Consult</span></button>`;
    }
    return `
      <div class="flex items-center gap-2 w-full">
        <button type="button" onclick="openConsultChoiceModal(${p.appointment_id})" class="cp-btn cp-btn-pine flex-1 !min-h-[48px] !text-sm"><i class="fa-solid fa-stethoscope"></i><span>Check-Out &amp; Rx</span></button>
        <button type="button" onclick="openQueueInvoiceFor('${pStr}')" class="cp-btn cp-btn-secondary !min-h-[48px] !px-3.5 !text-xs" title="Billing &amp; Invoice"><i class="fa-solid fa-file-invoice-dollar text-[#A8432A]"></i><span>Bill</span></button>
      </div>
    `;
  }

  function renderMobileTriageCards(filtered) {
    const container = document.getElementById('queue-mobile-triage-list');
    if (!container) return;

    const countAllEl = document.getElementById('mob-stage-count-all');
    if (countAllEl) countAllEl.textContent = filtered.length;
    [1, 2, 3, 4].forEach(st => {
      const el = document.getElementById(`mob-stage-count-${st}`);
      if (el) el.textContent = filtered.filter(p => p.stage === st).length;
    });
    const doneCount = filtered.filter(p => p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed').length;
    const doneEl = document.getElementById('mob-stage-count-5');
    if (doneEl) doneEl.textContent = doneCount;

    const stageList = filtered.filter(p => {
      if (mobileStageFilter === 'all') return true;
      if (Number(mobileStageFilter) === 5) {
        return (p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed');
      }
      return Number(p.stage) === Number(mobileStageFilter);
    });

    if (stageList.length === 0) {
      container.innerHTML = `
        <div class="cp-card p-8 text-center text-[#5C6470] text-xs font-semibold">
          <i class="fa-solid fa-inbox text-[#CBBFA9] text-2xl block mb-2"></i>
          <span>No patients matching selected filter for ${escapeHtml(selectedQueueDate)}.</span>
        </div>
      `;
      return;
    }

    container.innerHTML = stageList.map(p => {
      const isEmergency = p.type === 'Emergency Case';
      const apptCode = p.appointment_code || ('APP-' + String(p.appointment_id || p.id).padStart(4, '0'));
      const pStr = encodeURIComponent(JSON.stringify(p));
      const isCompleted = (p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed');
      const isPreBooked = (p.stage === 0 || p.status === 'Pre-Booked' || p.status === 'Online-Booked');
      const stageMeta = getStageBadgeMeta(p);
      const waitMeta = getWaitTimerBadge(p);
      const initials = getPatientInitials(p.name, p.surname);

      let backBtnHtml = '';
      if (p.stage === 1) {
        backBtnHtml = `<button type="button" onclick="undoCheckInToPreBooked('${pStr}')" class="cp-btn cp-btn-secondary !min-h-[44px] !w-[44px] !px-0 shrink-0" title="Undo Check-In" aria-label="Undo Check-In"><i class="fa-solid fa-rotate-left text-xs"></i></button>`;
      } else if (p.stage === 2) {
        backBtnHtml = `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'Checked-In', 1, 'Reverted to checked-in.')" class="cp-btn cp-btn-secondary !min-h-[44px] !w-[44px] !px-0 shrink-0" title="Back to Checked-In" aria-label="Back to Checked-In"><i class="fa-solid fa-rotate-left text-xs"></i></button>`;
      } else if (p.stage === 3) {
        backBtnHtml = `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'Available at Hospital', 2, 'Reverted to available.')" class="cp-btn cp-btn-secondary !min-h-[44px] !w-[44px] !px-0 shrink-0" title="Back to Arrived" aria-label="Back to Arrived"><i class="fa-solid fa-rotate-left text-xs"></i></button>`;
      } else if (p.stage === 4) {
        backBtnHtml = `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'In Waiting Area', 3, 'Reverted to waiting room.')" class="cp-btn cp-btn-secondary !min-h-[44px] !w-[44px] !px-0 shrink-0" title="Back to Waiting Lounge" aria-label="Back to Waiting Lounge"><i class="fa-solid fa-rotate-left text-xs"></i></button>`;
      }

      return `
        <article class="cp-card p-4 space-y-3 ${isEmergency ? '!border-[#C81E1E] bg-[#FEE2E2]/25' : (isCompleted ? 'opacity-85' : '')}">
          <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg cp-mono cp-num text-xs font-extrabold ${isEmergency ? 'bg-[#C81E1E] text-white' : (p.token_no ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]')}">
                ${p.token_no ? ('#' + p.token_no) : 'No Token'}
              </span>
              <span class="text-[11px] cp-mono cp-num font-bold px-2 py-0.5 rounded-lg bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]">
                ${escapeHtml(apptCode)}
              </span>
              <span class="text-[11px] cp-mono cp-num font-bold px-2 py-0.5 rounded-lg border ${waitMeta.toneClass}" data-cp-wait-appt="${p.appointment_id}">
                ${escapeHtml(waitMeta.label)}
              </span>
            </div>
            <span class="cp-pill text-[11px] border ${stageMeta.pillClass}">
              <i class="${stageMeta.icon} text-[10px]"></i>
              <span>${stageMeta.label}</span>
            </span>
          </div>

          <div class="flex items-center justify-between gap-2.5">
            <button type="button" onclick="openPatientDossier('${escapeJsQueue(p.id)}')" class="flex items-center gap-3 min-w-0 text-left flex-1 cursor-pointer">
              <span class="w-10 h-10 rounded-xl ${isEmergency ? 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]' : 'bg-[#FCEEE9] text-[#A8432A] border-[#F2C9BE]'} border font-extrabold text-xs flex items-center justify-center shrink-0">
                ${escapeHtml(initials)}
              </span>
              <span class="min-w-0 flex-1">
                <span class="block font-extrabold text-sm text-[#182026] truncate cp-phi-mask">${escapeHtml(p.name)} ${escapeHtml(p.surname)}</span>
                <span class="block text-[11px] text-[#5C6470] cp-num mt-0.5 truncate">
                  <span class="cp-mono font-bold text-[#182026]">${escapeHtml(p.id)}</span>
                  &bull; <span class="text-[#C81E1E] font-bold">${escapeHtml(p.blood_group || '--')}</span>
                  ${p.gender ? ` &bull; ${escapeHtml(p.gender)}` : ''}
                  ${p.age ? ` &bull; ${escapeHtml(p.age)}y` : ''}
                </span>
              </span>
            </button>

            ${isEmergency ? `<span class="cp-pill text-[10px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] shrink-0"><i class="fa-solid fa-triangle-exclamation"></i> Urgent</span>` : ''}
          </div>

          <div class="bg-[#FAF7F2] rounded-xl p-2.5 border border-[#E2D9CC] text-xs space-y-1">
            <div class="flex items-center justify-between gap-2">
              <span class="font-bold text-[#182026] truncate"><i class="fa-solid fa-user-doctor text-[#A8432A] mr-1.5"></i>${escapeHtml(formatDoctorName(p.doctor))}</span>
              <span class="text-[11px] font-bold text-[#0F6B58] shrink-0">${escapeHtml(p.dept || 'General OPD')}</span>
            </div>
            <div class="text-[11px] text-[#4B5563] truncate">
              <i class="fa-solid fa-notes-medical text-[#5C6470] mr-1.5"></i>${escapeHtml(p.symptoms || 'General Consultation')}
            </div>
          </div>

          <div class="space-y-2 pt-1">
            ${getMobilePrimaryActionHtml(p, pStr)}
            <div class="flex items-center justify-between gap-2">
              ${backBtnHtml}
              ${!isCompleted ? `<button type="button" onclick="openPatientDossier('${escapeJsQueue(p.id)}')" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px] !text-xs" title="Patient Dossier"><i class="fa-solid fa-folder-open text-[#A8432A] text-xs"></i><span>Dossier</span></button>` : ''}
              <button type="button" onclick="openEditAppointmentModal('${pStr}')" class="cp-btn cp-btn-secondary !min-h-[44px] !w-[44px] !px-0 shrink-0" title="Edit Appointment" aria-label="Edit Appointment"><i class="fa-solid fa-pen text-xs"></i></button>
              <button type="button" onclick="confirmDeleteAppointment(${p.appointment_id}, '${escapeJsQueue(p.name)} ${escapeJsQueue(p.surname)}', '${escapeJsQueue(apptCode)}')" class="cp-btn cp-btn-secondary !min-h-[44px] !w-[44px] !px-0 hover:!bg-[#FEE2E2] hover:!border-[#FCA5A5] text-[#C81E1E] shrink-0" title="Delete Appointment" aria-label="Delete Appointment"><i class="fa-solid fa-trash-can text-xs"></i></button>
            </div>
          </div>
        </article>
      `;
    }).join('');
  }

  function renderQueuePipeline(queue) {
    const filterDept = document.getElementById('queue-dept-filter') ? document.getElementById('queue-dept-filter').value : 'All';
    const filterDocEl = document.getElementById('queue-doc-filter') || document.getElementById('queue-doctor-filter');
    const filterDoc = filterDocEl ? filterDocEl.value : 'All';
    const btnToggle = document.getElementById('btn-toggle-line');
    const statusPill = document.getElementById('line-status-pill');

    if (statusPill) {
      if (lineRunning) {
        statusPill.className = "cp-pill text-xs bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]";
        statusPill.innerHTML = '<span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span><span>Live Line Active</span>';
      } else {
        statusPill.className = "cp-pill text-xs bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]";
        statusPill.innerHTML = '<span class="w-2 h-2 rounded-full bg-[#B45309]"></span><span>Line Idle</span>';
      }
    }
    if (btnToggle) {
      if (lineRunning) {
        btnToggle.className = "cp-btn cp-btn-ink text-xs";
        btnToggle.innerHTML = '<i class="fa-solid fa-pause"></i> Pause Line';
      } else {
        btnToggle.className = "cp-btn cp-btn-pine text-xs";
        btnToggle.innerHTML = '<i class="fa-solid fa-play"></i> Start Line';
      }
    }

    const filtered = (queue || []).filter(p => (filterDept === 'All' || String(p.dept) === String(filterDept)) && (filterDoc === 'All' || String(p.doctor_id) === String(filterDoc)));

    // Update day summary stat cards to reflect current doctor/department filter
    const elTotal = document.getElementById('stat-total-reg');
    const elQueue = document.getElementById('stat-in-queue');
    const elConsult = document.getElementById('stat-in-consult');
    const elComp = document.getElementById('stat-completed');
    if (elTotal) elTotal.textContent = filtered.length;
    if (elQueue) elQueue.textContent = filtered.filter(p => p.stage >= 1 && p.stage <= 4 && !String(p.status).includes('Discharged')).length;
    if (elConsult) elConsult.textContent = filtered.filter(p => p.stage === 4).length;
    if (elComp) elComp.textContent = filtered.filter(p => p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed').length;

    const tableSummaryEl = document.getElementById('table-register-summary');
    if (tableSummaryEl) {
      const docDisp = (document.getElementById('doc-display') ? document.getElementById('doc-display').textContent.trim() : 'All Doctors');
      tableSummaryEl.innerHTML = `Showing <strong class="cp-num">${filtered.length}</strong> registered applications for <strong>${escapeHtml(docDisp)}</strong> (<span class="cp-mono cp-num">${escapeHtml(selectedQueueDate)}</span>)`;
    }

    // Sort strictly by token number ascending
    filtered.sort((a, b) => {
      const tA = (a.token_no && parseInt(a.token_no) > 0) ? parseInt(a.token_no) : 999999;
      const tB = (b.token_no && parseInt(b.token_no) > 0) ? parseInt(b.token_no) : 999999;
      if (tA !== tB) return tA - tB;
      return (a.appointment_id || 0) - (b.appointment_id || 0);
    });

    // Always keep mobile chips and mobile triage cards synced
    renderMobileDoctorChips();
    renderMobileTriageCards(filtered);

    if (displayMode === 'kanban') {
      const stage1 = filtered.filter(p => p.stage === 1);
      const stage2 = filtered.filter(p => p.stage === 2);
      const stage3 = filtered.filter(p => p.stage === 3);
      const stage4 = filtered.filter(p => p.stage === 4);

      document.getElementById('count-stage-1').textContent = stage1.length;
      document.getElementById('count-stage-2').textContent = stage2.length;
      document.getElementById('count-stage-3').textContent = stage3.length;
      document.getElementById('count-stage-4').textContent = stage4.length;

      renderLane('lane-stage-1', stage1, 1);
      renderLane('lane-stage-2', stage2, 2);
      renderLane('lane-stage-3', stage3, 3);
      renderLane('lane-stage-4', stage4, 4);
    } else {
      const tbody = document.getElementById('queue-table-tbody');
      if (!tbody) return;
      tbody.innerHTML = '';
      if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center text-[#5C6470] py-12 text-sm font-semibold"><i class="fa-solid fa-inbox text-[#CBBFA9] text-2xl block mb-2"></i>No patient applications found for this date.</td></tr>`;
        return;
      }
      tbody.innerHTML = filtered.map(p => {
        const isEmergency = p.type === 'Emergency Case';
        const apptCode = p.appointment_code || ('APP-' + String(p.appointment_id || p.id).padStart(4, '0'));
        const pStr = encodeURIComponent(JSON.stringify(p));
        const isCompleted = (p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed');
        const isPreBooked = (p.stage === 0 || p.status === 'Pre-Booked' || p.status === 'Online-Booked');
        const stageMeta = getStageBadgeMeta(p);
        const waitMeta = getWaitTimerBadge(p);

        return `
          <tr class="hover:bg-[#FAF7F2] transition-colors border-b border-[#F2ECE1] ${isEmergency ? 'bg-[#FEE2E2]/45' : (isCompleted ? 'bg-[#FAF7F2]/60 opacity-85 hover:opacity-100' : '')}">
            <td class="py-2.5 px-2.5 whitespace-nowrap">
              <div class="flex flex-col items-start gap-1">
                ${p.token_no
                  ? `<span class="inline-flex items-center justify-center cp-mono cp-num ${isEmergency ? 'bg-[#C81E1E] text-white' : 'bg-[#182026] text-white'} text-[11px] font-extrabold px-2 py-0.5 rounded-lg">#${p.token_no}</span>`
                  : `<span class="bg-[#FAF7F2] text-[#5C6470] text-[11px] font-bold px-2 py-0.5 rounded-lg border border-[#E2D9CC] cp-num">--</span>`}
                <span class="cp-mono cp-num text-[10px] font-semibold text-[#5C6470]">${escapeHtml(apptCode)}</span>
              </div>
            </td>
            <td class="py-2.5 px-2.5">
              <button type="button" onclick="openPatientDossier('${escapeJsQueue(p.id)}')" class="font-extrabold text-[#182026] hover:text-[#A8432A] text-left transition flex items-center gap-1.5 text-xs sm:text-sm group cursor-pointer">
                <span class="cp-phi-mask">${escapeHtml(p.name)} ${escapeHtml(p.surname)}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-[#5C6470] group-hover:text-[#A8432A]"></i>
              </button>
              <div class="text-[11px] text-[#5C6470] font-medium flex items-center gap-1 flex-wrap mt-0.5">
                <span class="cp-mono cp-num font-bold text-[#182026] bg-[#FAF7F2] px-1.5 py-0.5 rounded border border-[#E2D9CC]">${escapeHtml(p.id)}</span>
                <span>&bull;</span>
                <span class="text-[#C81E1E] font-bold">${escapeHtml(p.blood_group || '--')}</span>
                <span>&bull;</span>
                <span class="font-bold cp-num">${p.age ? p.age + 'y' : '--'}</span>
              </div>
            </td>
            <td class="py-2.5 px-2.5 whitespace-nowrap">
              <div class="font-extrabold text-xs sm:text-sm text-[#182026]">${escapeHtml(formatDoctorName(p.doctor))}</div>
              <div class="text-[11px] text-[#A8432A] font-bold mt-0.5">${escapeHtml(p.dept || 'General OPD')}</div>
            </td>
            <td class="py-2.5 px-2.5 text-right whitespace-nowrap">
              <div class="cp-mono cp-num font-extrabold text-[#182026] text-xs">${escapeHtml(p.slot || 'Walk-in')}</div>
              <div class="mt-0.5 inline-flex items-center gap-1 text-[10px] cp-mono cp-num font-bold px-1.5 py-0.5 rounded border ${waitMeta.toneClass}" data-cp-wait-appt="${p.appointment_id}">
                ${escapeHtml(waitMeta.label)}
              </div>
            </td>
            <td class="py-2.5 px-2.5 max-w-[165px] truncate text-xs font-medium text-[#4B5563]" title="${escapeHtml(p.symptoms || '')}">
              ${escapeHtml(p.symptoms || 'General Consultation')}
            </td>
            <td class="py-2.5 px-2.5 whitespace-nowrap">
              <span class="cp-pill text-[11px] border ${stageMeta.pillClass} w-fit">
                <i class="${stageMeta.icon}"></i>
                <span>${stageMeta.label}</span>
              </span>
            </td>
            <td class="py-2.5 px-2.5 text-right whitespace-nowrap">
              <div class="inline-flex items-center justify-end gap-1">
                <button type="button" onclick="openPatientDossier('${escapeJsQueue(p.id)}')" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2 !text-xs" title="View Patient Dossier"><i class="fa-solid fa-folder-open text-[#A8432A]"></i></button>
                ${isPreBooked ? `<button type="button" onclick="checkInAdvancePatient(${p.appointment_id})" class="cp-btn cp-btn-primary !min-h-[34px] !py-1 !px-2.5 !text-xs"><i class="fa-solid fa-check"></i> Check-In</button>` : ''}
                ${(!isCompleted && !isPreBooked) ? getActionButtonsForCard(p, p.stage) : ''}
                <button type="button" onclick="openEditAppointmentModal('${pStr}')" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2 !text-xs" title="Edit Appointment" aria-label="Edit Appointment"><i class="fa-solid fa-pen"></i></button>
                <button type="button" onclick="confirmDeleteAppointment(${p.appointment_id}, '${escapeJsQueue(p.name)} ${escapeJsQueue(p.surname)}', '${escapeJsQueue(apptCode)}')" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2 !text-xs hover:!bg-[#FEE2E2] hover:!border-[#FCA5A5] text-[#C81E1E]" title="Delete Appointment" aria-label="Delete Appointment"><i class="fa-solid fa-trash-can"></i></button>
              </div>
            </td>
          </tr>
        `;
      }).join('');
    }
  }

  function renderLane(laneId, list, stageNum) {
    const container = document.getElementById(laneId);
    if (!container) return;
    container.innerHTML = '';

    const ind = document.getElementById(`slider-indicator-stage-${stageNum}`);
    const btnPrev = document.getElementById(`btn-prev-stage-${stageNum}`);
    const btnNext = document.getElementById(`btn-next-stage-${stageNum}`);
    const btnMode = document.getElementById(`btn-mode-stage-${stageNum}`);

    if (list.length === 0) {
      if (ind) ind.classList.add('hidden');
      if (btnPrev) btnPrev.classList.add('hidden');
      if (btnNext) btnNext.classList.add('hidden');
      container.innerHTML = `<div class="text-[#5C6470] text-xs text-center py-16 flex flex-col items-center justify-center gap-1.5"><i class="fa-solid fa-inbox text-[#CBBFA9] text-xl"></i><span>No patients in this stage</span></div>`;
      return;
    }

    const mode = stageModes[stageNum];
    if (btnMode) {
      btnMode.className = mode === 'slider'
        ? "w-7 h-7 rounded-lg bg-[#182026] text-white flex items-center justify-center text-[10px] transition cursor-pointer"
        : "w-7 h-7 rounded-lg bg-white border border-[#E2D9CC] text-[#182026] hover:bg-[#F2ECE1] flex items-center justify-center text-[10px] transition cursor-pointer";
      btnMode.title = mode === 'slider' ? "Switch to Stack View" : "Switch to Slider View";
      btnMode.innerHTML = mode === 'slider' ? '<i class="fa-solid fa-sliders"></i>' : '<i class="fa-solid fa-bars"></i>';
    }

    if (mode === 'slider') {
      if (stageSliderIndices[stageNum] >= list.length) stageSliderIndices[stageNum] = list.length - 1;
      if (stageSliderIndices[stageNum] < 0) stageSliderIndices[stageNum] = 0;
      const currentIdx = stageSliderIndices[stageNum];

      if (ind) {
        ind.classList.remove('hidden');
        ind.textContent = `${currentIdx + 1} / ${list.length}`;
      }
      if (btnPrev) btnPrev.classList.toggle('hidden', list.length <= 1);
      if (btnNext) btnNext.classList.toggle('hidden', list.length <= 1);

      const p = list[currentIdx];
      const card = createPatientCard(p, stageNum, true);
      container.appendChild(card);

      // Pagination dots indicator
      if (list.length > 1) {
        const dots = document.createElement('div');
        dots.className = "flex items-center justify-center gap-1.5 pt-3 pb-1";
        list.forEach((_, i) => {
          const dot = document.createElement('button');
          dot.type = 'button';
          dot.className = `h-1.5 rounded-full transition-all cursor-pointer ${i === currentIdx ? 'w-4 bg-[#A8432A]' : 'w-1.5 bg-[#CBBFA9] hover:bg-[#5C6470]'}`;
          dot.setAttribute('aria-label', `Card ${i + 1}`);
          dot.onclick = () => { stageSliderIndices[stageNum] = i; renderLane(laneId, list, stageNum); };
          dots.appendChild(dot);
        });
        container.appendChild(dots);
      }
    } else {
      // Stack Mode
      if (ind) ind.classList.add('hidden');
      if (btnPrev) btnPrev.classList.add('hidden');
      if (btnNext) btnNext.classList.add('hidden');

      const stackDiv = document.createElement('div');
      stackDiv.className = "space-y-3 max-h-[64vh] overflow-y-auto pr-1 custom-scrollbar";
      list.forEach(p => {
        stackDiv.appendChild(createPatientCard(p, stageNum, false));
      });
      container.appendChild(stackDiv);
    }
  }

  function createPatientCard(p, stageNum, isSlider = false) {
    const isEmergency = p.type === 'Emergency Case';
    const apptCode = p.appointment_code || ('APP-' + String(p.appointment_id).padStart(4, '0'));
    const pStr = encodeURIComponent(JSON.stringify(p));
    const waitMeta = getWaitTimerBadge(p);
    const card = document.createElement('div');
    card.className = isEmergency
      ? "cp-card bg-white rounded-2xl p-4 border-2 border-[#C81E1E] space-y-3"
      : "cp-card bg-white rounded-2xl p-4 border border-[#E2D9CC] space-y-3";

    card.innerHTML = `
      <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-1.5 flex-wrap">
          <span class="${isEmergency ? 'bg-[#C81E1E] text-white' : (p.token_no ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC]')} font-extrabold cp-mono cp-num text-[11px] px-2.5 py-0.5 rounded-lg">${p.token_no ? ('#' + p.token_no) : 'No Token'}</span>
          <span class="text-[10px] cp-mono cp-num font-bold px-2 py-0.5 rounded-md bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]">${escapeHtml(apptCode)}</span>
          <span class="text-[10px] cp-mono cp-num font-bold px-2 py-0.5 rounded-md border ${waitMeta.toneClass}" data-cp-wait-appt="${p.appointment_id}">${escapeHtml(waitMeta.label)}</span>
          ${isEmergency
            ? `<span class="bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] font-bold text-[10px] px-2 py-0.5 rounded-md flex items-center gap-1"><i class="fa-solid fa-triangle-exclamation"></i> Emergency</span>`
            : ''}
        </div>
        <div class="flex items-center gap-1">
          <button type="button" onclick="openEditAppointmentModal('${pStr}')" class="w-7 h-7 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] flex items-center justify-center text-[10px] transition border border-[#E2D9CC] cursor-pointer" title="Edit Appointment" aria-label="Edit Appointment"><i class="fa-solid fa-pen"></i></button>
          <button type="button" onclick="confirmDeleteAppointment(${p.appointment_id}, '${escapeJsQueue(p.name)} ${escapeJsQueue(p.surname)}', '${escapeJsQueue(apptCode)}')" class="w-7 h-7 rounded-lg bg-[#FAF7F2] hover:bg-[#FEE2E2] text-[#5C6470] hover:text-[#C81E1E] flex items-center justify-center text-[10px] transition border border-[#E2D9CC] cursor-pointer" title="Delete Appointment" aria-label="Delete Appointment"><i class="fa-solid fa-trash-can"></i></button>
        </div>
      </div>

      <div class="cursor-pointer group" onclick="openPatientDossier('${escapeJsQueue(p.id)}')" title="Click to view patient dossier">
        <h4 class="font-extrabold text-[#182026] text-sm leading-tight group-hover:text-[#A8432A] transition flex items-center gap-1.5">
          <span class="cp-phi-mask">${escapeHtml(p.name)} ${escapeHtml(p.surname)}</span>
          <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-[#5C6470] opacity-0 group-hover:opacity-100 transition"></i>
        </h4>
        <div class="flex flex-wrap items-center gap-1.5 text-xs text-[#5C6470] mt-1 cp-num">
          <span class="cp-mono cp-num text-[11px] font-bold text-[#182026]">${escapeHtml(p.id)}</span>
          <span>&bull;</span>
          <span class="text-[11px] font-bold text-[#C81E1E]">${escapeHtml(p.blood_group || 'Unknown')}</span>
          ${p.gender ? `<span>&bull;</span><span class="text-[11px]">${escapeHtml(p.gender)}</span>` : ''}
          ${p.age ? `<span>&bull;</span><span class="text-[11px] font-bold cp-num">${escapeHtml(p.age)}y</span>` : ''}
        </div>
      </div>

      <div class="bg-[#FAF7F2] rounded-xl p-2.5 text-[11px] space-y-1 border border-[#E2D9CC]">
        <div class="text-[#4B5563] flex items-center gap-1.5"><i class="fa-solid fa-user-doctor text-[#A8432A] text-xs"></i> <span class="font-bold text-[#182026]">${escapeHtml(formatDoctorName(p.doctor))}</span></div>
        <div class="text-[#4B5563] flex items-start gap-1.5"><i class="fa-solid fa-notes-medical text-[#5C6470] text-xs mt-0.5"></i> <span class="truncate">${escapeHtml(p.symptoms || 'General Consultation')}</span></div>
      </div>

      ${(stageNum === 1 && isFutureOrPrebookedAppointment(p)) ? `
        <div class="bg-[#FAF7F2] text-[#182026] text-[10px] font-semibold px-2.5 py-1 rounded-lg flex items-center justify-between border border-[#E2D9CC]">
          <span><i class="fa-regular fa-clock text-[#A8432A] mr-1"></i> Slot: <strong class="cp-mono cp-num">${escapeHtml(p.slot || 'N/A')}</strong> ${p.date ? `<span class="cp-mono cp-num">(${escapeHtml(p.date)})</span>` : ''}</span>
          <span class="text-[9px] font-extrabold text-[#5C6470] uppercase">Pre-Booked</span>
        </div>
      ` : ''}

      <!-- Quick Dossier Link -->
      <button type="button" onclick="openPatientDossier('${escapeJsQueue(p.id)}')" class="cp-btn cp-btn-secondary w-full !min-h-[36px] !py-1 !text-[11px]">
        <i class="fa-solid fa-folder-open text-[#A8432A]"></i> View Patient Dossier
      </button>

      <div class="pt-1 flex items-center gap-1.5 flex-wrap">
        ${getActionButtonsForCard(p, stageNum)}
      </div>
    `;
    return card;
  }

  function getActionButtonsForCard(p, stage) {
    const pStr = encodeURIComponent(JSON.stringify(p));
    let html = '';
    if (stage === 1) {
      html += `<button type="button" onclick="undoCheckInToPreBooked('${pStr}')" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-xs" title="Undo check-in"><i class="fa-solid fa-rotate-left"></i> Undo</button>`;
      html += `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'Available at Hospital', 2, 'Patient arrived at hospital desk.')" class="cp-btn cp-btn-ink flex-1 min-w-[110px] !min-h-[34px] !py-1 !px-3 !text-xs"><i class="fa-solid fa-check"></i> Mark Arrived</button>`;
    } else if (stage === 2) {
      html += `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'Checked-In', 1, 'Reverted to checked-in.')" class="cp-btn cp-btn-secondary !min-h-[34px] !w-[34px] !px-0 shrink-0" title="Back to Checked-In" aria-label="Back to Checked-In"><i class="fa-solid fa-rotate-left text-xs"></i></button>`;
      html += `<button type="button" onclick="attemptMoveToWaiting('${pStr}')" class="cp-btn cp-btn-ink flex-1 min-w-[120px] !min-h-[34px] !py-1 !px-3 !text-xs"><i class="fa-solid fa-couch"></i> Send to Waiting</button>`;
    } else if (stage === 3) {
      html += `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'Available at Hospital', 2, 'Reverted to available.')" class="cp-btn cp-btn-secondary !min-h-[34px] !w-[34px] !px-0 shrink-0" title="Back to Available" aria-label="Back to Available"><i class="fa-solid fa-rotate-left text-xs"></i></button>`;
      html += `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'In Consulting Room', 4, 'Called into consulting room.')" class="cp-btn cp-btn-primary flex-1 min-w-[110px] !min-h-[34px] !py-1 !px-3 !text-xs"><i class="fa-solid fa-door-open"></i> Call to Room</button>`;
    } else if (stage === 4) {
      html += `<button type="button" onclick="promptQueueStatusMove('${pStr}', 'In Waiting Area', 3, 'Reverted to waiting room.')" class="cp-btn cp-btn-secondary !min-h-[34px] !w-[34px] !px-0 shrink-0" title="Back to Waiting Lounge" aria-label="Back to Waiting Lounge"><i class="fa-solid fa-rotate-left text-xs"></i></button>`;
      html += `<button type="button" onclick="openConsultChoiceModal(${p.appointment_id})" class="cp-btn cp-btn-pine flex-1 min-w-[120px] !min-h-[34px] !py-1 !px-3 !text-xs"><i class="fa-solid fa-stethoscope"></i> Consult &amp; Rx</button>`;
      html += `<button type="button" onclick="openQueueInvoiceFor('${pStr}')" class="cp-btn cp-btn-secondary !min-h-[34px] !px-2.5 !text-xs" title="Billing &amp; Invoice"><i class="fa-solid fa-file-invoice-dollar text-[#A8432A]"></i></button>`;
    }
    return html;
  }

  function attemptMoveToWaiting(pStr) {
    promptQueueStatusMove(pStr, 'In Waiting Area', 3, 'Patient transferred to Waiting Lounge.');
  }

  // --- Confirmation Modal Logic ---
  function promptQueueStatusMove(pStr, new_status, new_stage, event_desc) {
    const p = JSON.parse(decodeURIComponent(pStr));
    const dirPatient = (allDirectoryPatients || []).find(d => d.id === p.id) || {};

    const initials = getPatientInitials(p.name, p.surname);
    document.getElementById('confirm-move-avatar').textContent = initials;
    document.getElementById('confirm-move-name').textContent = `${p.name} ${p.surname}`;
    document.getElementById('confirm-move-token').textContent = `Token #${p.token_no || '1'}`;

    const isEmergency = p.type === 'Emergency Case';
    const prioBadge = document.getElementById('confirm-move-priority');
    prioBadge.textContent = isEmergency ? 'Emergency' : 'Regular';
    prioBadge.className = isEmergency
      ? 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]'
      : 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-[#E2D9CC] text-[#4B5563]';

    document.getElementById('confirm-move-mrn').textContent = `MRN: ${p.id}`;
    document.getElementById('confirm-move-blood').textContent = `Blood: ${p.blood_group || dirPatient.blood_group || 'Unknown'}`;

    const gender = p.gender || dirPatient.gender || '';
    const age = p.age || dirPatient.age ? `${p.age || dirPatient.age} yrs` : '';
    document.getElementById('confirm-move-gender-age').textContent = [gender, age].filter(Boolean).join(', ') || 'N/A';

    document.getElementById('confirm-move-doctor').textContent = p.doctor || 'Unassigned';
    document.getElementById('confirm-move-dept').textContent = p.dept || 'General';
    document.getElementById('confirm-move-symptoms').textContent = p.symptoms || 'General Consultation';

    document.getElementById('confirm-move-current-stage').textContent = p.stage === 0 ? `Pre-Booked` : `Stage ${p.stage}: ${p.status}`;
    document.getElementById('confirm-move-target').textContent = new_stage === 0 ? `Pre-Booked` : `Stage ${new_stage}: ${new_status}`;

    const dossierBtn = document.getElementById('confirm-move-dossier-btn');
    if (dossierBtn) {
      dossierBtn.onclick = () => { openPatientDossier(p.id); };
    }

    pendingMoveArgs = {
      appointment_id: p.appointment_id,
      patient_id: p.id,
      status: new_status,
      stage: new_stage,
      event_desc: event_desc
    };

    document.getElementById('modal-confirm-move').classList.remove('hidden');
  }

  function closeConfirmMoveModal() {
    pendingMoveArgs = null;
    document.getElementById('modal-confirm-move').classList.add('hidden');
  }

  document.getElementById('btn-execute-move').addEventListener('click', async () => {
    if (!pendingMoveArgs) return;
    const btn = document.getElementById('btn-execute-move');
    const ogHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Updating...';
    try {
      const res = await fetch('api/queue.php?action=update_status', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(pendingMoveArgs)
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Queue Updated', `Status changed to ${pendingMoveArgs.status}`);
        closeConfirmMoveModal();
        fetchQueuePipeline(false);
        fetchAdvanceAppointments();
      } else {
        showToast('Error', data.message || 'Unable to update queue stage.', 'error');
      }
    } catch (e) {
      showToast('Network Error', 'Failed to update stage.', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = ogHtml;
    }
  });

  // --- Consultation Modal Logic ---
  async function fetchBedsForModal() {
    try {
      const res = await fetch('api/beds.php?action=get_all');
      const data = await res.json();
      if (data.status === 'success') allBeds = data.beds;
    } catch (e) {}
  }

  // --- 1. Choice Modal Logic (Manual vs Upload Images) ---
  function openConsultChoiceModal(app_id) {
    activeConsultAppId = app_id;
    let qPatient = (currentQueue || []).find(x => x.appointment_id == app_id || x.id == app_id);
    if (!qPatient) {
      qPatient = (advanceAppointments || []).find(x => x.id == app_id || x.appointment_id == app_id) || {};
    }
    const fullName = `${qPatient.name || ''} ${qPatient.surname || ''}`.trim() || 'Patient';
    const nameEl = document.getElementById('choice-patient-name');
    if (nameEl) nameEl.textContent = fullName;
    const tokenEl = document.getElementById('choice-patient-token');
    if (tokenEl) tokenEl.textContent = qPatient.token_no ? `Token #${qPatient.token_no}` : 'No Token';
    const mrnEl = document.getElementById('choice-patient-mrn');
    if (mrnEl) mrnEl.textContent = `MRN: ${qPatient.patient_id || qPatient.id || '-'}`;
    const docEl = document.getElementById('choice-patient-doctor');
    if (docEl) docEl.textContent = `Doctor: ${qPatient.doctor || '-'}`;

    const choiceModal = document.getElementById('modal-consult-choice');
    if (choiceModal) {
      choiceModal.classList.remove('hidden');
    } else {
      openConsultationModal(app_id);
    }
  }

  function closeConsultChoiceModal() {
    const choiceModal = document.getElementById('modal-consult-choice');
    if (choiceModal) choiceModal.classList.add('hidden');
  }

  function selectConsultationMode(mode) {
    closeConsultChoiceModal();
    openConsultationModal(activeConsultAppId, null, null, null, null, null, null, mode);
  }

  // --- 2. Consultation Tabs Switcher ---
  function switchConsultTab(mode) {
    currentConsultTab = mode;
    const manualSec = document.getElementById('consult-manual-section');
    const uploadSec = document.getElementById('consult-upload-section');
    const tabBtnManual = document.getElementById('tab-btn-manual');
    const tabBtnUpload = document.getElementById('tab-btn-upload');

    if (mode === 'manual') {
      if (manualSec) manualSec.classList.remove('hidden');
      if (uploadSec) uploadSec.classList.add('hidden');
      if (tabBtnManual) {
        tabBtnManual.className = "flex-1 min-h-[44px] py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 bg-[#182026] text-white cursor-pointer";
        const icon = tabBtnManual.querySelector('i');
        if (icon) icon.className = "fa-solid fa-file-pen text-[#F2C9BE]";
      }
      if (tabBtnUpload) {
        tabBtnUpload.className = "flex-1 min-h-[44px] py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 text-[#4B5563] hover:text-[#182026] bg-transparent cursor-pointer";
        const icon = tabBtnUpload.querySelector('i');
        if (icon) icon.className = "fa-solid fa-images text-[#5C6470]";
      }
    } else {
      if (manualSec) manualSec.classList.add('hidden');
      if (uploadSec) uploadSec.classList.remove('hidden');
      if (tabBtnUpload) {
        tabBtnUpload.className = "flex-1 min-h-[44px] py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 bg-[#182026] text-white cursor-pointer";
        const icon = tabBtnUpload.querySelector('i');
        if (icon) icon.className = "fa-solid fa-images text-[#F2C9BE]";
      }
      if (tabBtnManual) {
        tabBtnManual.className = "flex-1 min-h-[44px] py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 text-[#4B5563] hover:text-[#182026] bg-transparent cursor-pointer";
        const icon = tabBtnManual.querySelector('i');
        if (icon) icon.className = "fa-solid fa-file-pen text-[#5C6470]";
      }
    }
  }

  // --- 3. Medicine Rows Logic (Manual Prescription) ---
  function syncMedicineRowsFromDOM() {
    const listEl = document.getElementById('consult-medicines-list');
    if (!listEl) return;
    const rows = listEl.querySelectorAll('.medicine-item-row');
    const updated = [];
    rows.forEach(r => {
      const name = r.querySelector('.med-name')?.value.trim() || '';
      const dose = r.querySelector('.med-dose')?.value.trim() || '';
      const freq = r.querySelector('.med-freq')?.value || '1-0-1';
      const duration = r.querySelector('.med-duration')?.value.trim() || '5 Days';
      const note = r.querySelector('.med-note')?.value.trim() || 'After meals';
      if (name !== '') {
        updated.push({ name, dose, freq, duration, note });
      }
    });
    consultMedicinesList = updated;
  }

  function renderMedicineRows() {
    const container = document.getElementById('consult-medicines-list');
    if (!container) return;

    if (consultMedicinesList.length === 0) {
      container.innerHTML = `
        <div class="p-6 rounded-xl border-2 border-dashed border-[#CBBFA9] text-center bg-[#FAF7F2]">
          <i class="fa-solid fa-pills text-[#CBBFA9] text-xl mb-1.5 block"></i>
          <p class="text-xs font-extrabold text-[#182026]">No Medications Added</p>
          <p class="text-[11px] text-[#5C6470] mt-0.5">Click "+ Add Medicine" or click quick suggestions above to prescribe drugs.</p>
        </div>
      `;
      return;
    }

    container.innerHTML = consultMedicinesList.map((m, idx) => `
      <div class="medicine-item-row bg-[#FAF7F2] p-3 rounded-xl border border-[#E2D9CC] space-y-2">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider flex items-center gap-1.5">
            <span class="w-4 h-4 rounded-full bg-[#182026] text-white text-[9px] flex items-center justify-center cp-mono cp-num">${idx + 1}</span>
            <span class="cp-num">Drug #${idx + 1}</span>
          </span>
          <button type="button" onclick="removeMedicineRow(${idx})" class="w-7 h-7 rounded-lg hover:bg-[#FEE2E2] text-[#5C6470] hover:text-[#C81E1E] flex items-center justify-center transition cursor-pointer" title="Delete medicine">
            <i class="fa-solid fa-trash-can text-xs"></i>
          </button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
          <div class="sm:col-span-4">
            <label class="block text-[10px] font-bold text-[#182026] mb-0.5">Medicine Name *</label>
            <input type="text" list="common-medicines-list" class="med-name cp-input !min-h-[38px] !py-1.5 !px-2.5 !text-xs font-semibold" placeholder="e.g. Paracetamol 650" value="${escapeHtml(m.name)}">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold text-[#182026] mb-0.5">Dosage</label>
            <input type="text" class="med-dose cp-input !min-h-[38px] !py-1.5 !px-2.5 !text-xs" placeholder="e.g. 1 tab / 500mg" value="${escapeHtml(m.dose)}">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold text-[#182026] mb-0.5">Frequency</label>
            <select class="med-freq cp-input !min-h-[38px] !py-1.5 !px-2 !text-xs">
              <option value="1-0-1" ${m.freq === '1-0-1' ? 'selected' : ''}>1-0-1 (Twice)</option>
              <option value="1-0-0" ${m.freq === '1-0-0' ? 'selected' : ''}>1-0-0 (Morning)</option>
              <option value="0-0-1" ${m.freq === '0-0-1' ? 'selected' : ''}>0-0-1 (Night)</option>
              <option value="1-1-1" ${m.freq === '1-1-1' ? 'selected' : ''}>1-1-1 (Thrice)</option>
              <option value="1-1-1-1" ${m.freq === '1-1-1-1' ? 'selected' : ''}>1-1-1-1 (4 times)</option>
              <option value="SOS" ${m.freq === 'SOS' ? 'selected' : ''}>SOS (As needed)</option>
              <option value="Once Daily" ${m.freq === 'Once Daily' ? 'selected' : ''}>Once Daily</option>
            </select>
          </div>
          <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold text-[#182026] mb-0.5">Duration</label>
            <input type="text" class="med-duration cp-input !min-h-[38px] !py-1.5 !px-2.5 !text-xs cp-num" placeholder="e.g. 5 Days" value="${escapeHtml(m.duration)}">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold text-[#182026] mb-0.5">Instructions</label>
            <input type="text" class="med-note cp-input !min-h-[38px] !py-1.5 !px-2.5 !text-xs" placeholder="e.g. After food" value="${escapeHtml(m.note)}">
          </div>
        </div>
      </div>
    `).join('');
  }

  function addMedicineRow(name = '', dose = '', freq = '1-0-1', duration = '5 Days', note = 'After meals') {
    syncMedicineRowsFromDOM();
    consultMedicinesList.push({ name, dose, freq, duration, note });
    renderMedicineRows();
    const listEl = document.getElementById('consult-medicines-list');
    if (listEl) {
      const inputs = listEl.querySelectorAll('.med-name');
      if (inputs.length) inputs[inputs.length - 1].focus();
    }
  }

  function removeMedicineRow(idx) {
    syncMedicineRowsFromDOM();
    consultMedicinesList.splice(idx, 1);
    renderMedicineRows();
  }

  function addQuickMedicine(name, dose, freq, duration, note) {
    syncMedicineRowsFromDOM();
    consultMedicinesList.push({ name, dose, freq, duration, note });
    renderMedicineRows();
    showToast('Medicine Added', `${name} added to prescription.`);
  }

  // --- 4. Upload Images Logic (Camera & Device - Max 5 Images) ---
  function triggerCameraCapture() {
    if (consultUploadedImages.length >= 5) {
      showToast('Maximum Reached', 'Maximum 5 images allowed. Please remove an image before adding more.', 'warning');
      return;
    }
    const camInput = document.getElementById('consult-camera-input');
    if (camInput) camInput.click();
  }

  function triggerDeviceUpload() {
    if (consultUploadedImages.length >= 5) {
      showToast('Maximum Reached', 'Maximum 5 images allowed. Please remove an image before adding more.', 'warning');
      return;
    }
    const devInput = document.getElementById('consult-device-input');
    if (devInput) devInput.click();
  }

  function handleConsultFilesSelected(input, source = 'device') {
    if (!input || !input.files || input.files.length === 0) return;

    const files = Array.from(input.files).filter(f => f.type.startsWith('image/') || /\.(jpe?g|png|webp|gif|bmp)$/i.test(f.name));
    if (files.length === 0) {
      showToast('Invalid File', 'Please select valid image files (JPG, PNG, WEBP, GIF).', 'error');
      input.value = '';
      return;
    }

    const availableSlots = 5 - consultUploadedImages.length;
    if (availableSlots <= 0) {
      showToast('Maximum Reached', 'Maximum 5 images allowed. Please remove an image first.', 'warning');
      input.value = '';
      return;
    }

    if (files.length > availableSlots) {
      showToast('Image Limit', `Only ${availableSlots} more image(s) allowed (max 5). Extra files were ignored.`, 'warning');
    }

    const filesToAdd = files.slice(0, availableSlots);
    filesToAdd.forEach(file => {
      const previewUrl = URL.createObjectURL(file);
      const sizeStr = file.size > 1024 * 1024
        ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
        : `${(file.size / 1024).toFixed(1)} KB`;

      consultUploadedImages.push({
        file: file,
        name: file.name,
        type: file.type || 'image/jpeg',
        size: file.size,
        sizeStr: sizeStr,
        source: source,
        previewUrl: previewUrl
      });
    });

    input.value = '';
    renderConsultImagesPreview();
  }

  function handleConsultDragOver(e) {
    e.preventDefault();
    e.stopPropagation();
    const zone = document.getElementById('consult-drag-dropzone');
    if (zone) zone.classList.add('border-[#A8432A]', 'bg-[#FCEEE9]/50');
  }

  function handleConsultDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    const zone = document.getElementById('consult-drag-dropzone');
    if (zone) zone.classList.remove('border-[#A8432A]', 'bg-[#FCEEE9]/50');
  }

  function handleConsultDrop(e) {
    e.preventDefault();
    e.stopPropagation();
    handleConsultDragLeave(e);
    if (!e.dataTransfer || !e.dataTransfer.files) return;

    const dummyInput = { files: e.dataTransfer.files, value: '' };
    handleConsultFilesSelected(dummyInput, 'device');
  }

  function renderConsultImagesPreview() {
    const previewSection = document.getElementById('consult-images-preview-section');
    const previewGrid = document.getElementById('consult-images-preview-grid');
    const countBadge = document.getElementById('consult-img-count-badge');
    const tabCountBadge = document.getElementById('tab-img-counter-badge');
    const dropzone = document.getElementById('consult-drag-dropzone');

    const total = consultUploadedImages.length;
    if (countBadge) countBadge.textContent = `${total} / 5 Images`;
    if (tabCountBadge) tabCountBadge.textContent = `${total}/5`;

    if (countBadge) {
      countBadge.className = total >= 5
        ? 'text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cp-mono cp-num'
        : 'text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] cp-mono cp-num';
    }

    if (total === 0) {
      if (previewSection) previewSection.classList.add('hidden');
      if (previewGrid) previewGrid.innerHTML = '';
      if (dropzone) dropzone.classList.remove('hidden');
      return;
    }

    if (previewSection) previewSection.classList.remove('hidden');
    if (previewGrid) {
      previewGrid.innerHTML = consultUploadedImages.map((img, idx) => `
        <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-2.5 flex items-start gap-2.5 transition group">
          <div class="relative w-16 h-16 rounded-lg overflow-hidden border border-[#E2D9CC] shrink-0 bg-[#F2ECE1] cursor-pointer" onclick="openImageLightbox('${escapeJsQueue(img.previewUrl)}', '${escapeJsQueue(img.name)}')">
            <img src="${img.previewUrl}" alt="${escapeHtml(img.name)}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs transition">
              <i class="fa-solid fa-magnifying-glass-plus"></i>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-[#182026] truncate" title="${escapeHtml(img.name)}">${escapeHtml(img.name)}</p>
            <div class="flex items-center gap-1.5 flex-wrap mt-1">
              <span class="text-[9px] cp-mono font-semibold px-1.5 py-0.5 rounded bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE] uppercase">${escapeHtml((img.type || 'IMAGE').replace('image/', ''))}</span>
              <span class="text-[9px] cp-mono cp-num text-[#5C6470]">${img.sizeStr}</span>
              <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded ${img.source === 'camera' ? 'bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]' : 'bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]'}">${img.source === 'camera' ? 'Camera' : 'Device'}</span>
            </div>
          </div>
          <button type="button" onclick="removeConsultImage(${idx})" class="w-7 h-7 rounded-lg text-[#5C6470] hover:text-[#C81E1E] hover:bg-[#FEE2E2] flex items-center justify-center transition shrink-0 cursor-pointer" title="Delete image">
            <i class="fa-solid fa-trash-can text-xs"></i>
          </button>
        </div>
      `).join('');
    }

    if (dropzone) {
      dropzone.classList.toggle('hidden', total >= 5);
    }
  }

  function removeConsultImage(idx) {
    if (idx >= 0 && idx < consultUploadedImages.length) {
      if (consultUploadedImages[idx].previewUrl) {
        URL.revokeObjectURL(consultUploadedImages[idx].previewUrl);
      }
      consultUploadedImages.splice(idx, 1);
      renderConsultImagesPreview();
    }
  }

  async function deleteSavedImage(imageId) {
    if (!confirm('Are you sure you want to permanently delete this prescription image?')) return;
    try {
      const res = await fetch(`api/consultation.php?action=delete_image&image_id=${imageId}`, { method: 'POST' });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Image Deleted', 'Prescription image removed.');
        consultSavedImages = consultSavedImages.filter(img => img.id != imageId);
        renderSavedImagesGallery();
      } else {
        showToast('Error', data.message || 'Failed to delete image.', 'error');
      }
    } catch (e) {
      showToast('Error', 'Network error occurred.', 'error');
    }
  }

  function renderSavedImagesGallery() {
    const container = document.getElementById('consult-saved-images-section');
    const grid = document.getElementById('consult-saved-images-grid');
    if (!container || !grid) return;

    if (consultSavedImages.length === 0) {
      container.classList.add('hidden');
      grid.innerHTML = '';
      return;
    }

    container.classList.remove('hidden');
    grid.innerHTML = consultSavedImages.map(img => {
      const viewUrl = img.view_url || img.image_path || ('api/file.php?id=' + img.patient_file_id);
      const sizeStr = img.file_size ? `${(img.file_size / 1024).toFixed(1)} KB` : '';
      return `
        <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-2.5 flex items-start gap-2.5 transition group">
          <div class="relative w-16 h-16 rounded-lg overflow-hidden border border-[#E2D9CC] shrink-0 bg-[#F2ECE1] cursor-pointer" onclick="openImageLightbox('${escapeJsQueue(viewUrl)}', '${escapeJsQueue(img.image_name)}')">
            <img src="${viewUrl}" alt="${escapeHtml(img.image_name)}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs transition">
              <i class="fa-solid fa-magnifying-glass-plus"></i>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-[#182026] truncate" title="${escapeHtml(img.image_name)}">${escapeHtml(img.image_name)}</p>
            <div class="flex items-center gap-1.5 flex-wrap mt-1">
              <span class="text-[9px] cp-mono font-semibold px-1.5 py-0.5 rounded bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] uppercase">${escapeHtml((img.image_type || img.type || 'IMAGE').replace('image/', ''))}</span>
              ${sizeStr ? `<span class="text-[9px] cp-mono cp-num text-[#5C6470]">${sizeStr}</span>` : ''}
              <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-white text-[#4B5563] border border-[#E2D9CC]">${img.source === 'camera' ? 'Camera' : 'Device'}</span>
            </div>
            <div class="mt-1">
              <a href="${viewUrl}" target="_blank" class="text-[10px] text-[#A8432A] font-bold hover:underline inline-flex items-center gap-1">
                <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i> View Full
              </a>
            </div>
          </div>
          <button type="button" onclick="deleteSavedImage(${img.id})" class="w-7 h-7 rounded-lg text-[#5C6470] hover:text-[#C81E1E] hover:bg-[#FEE2E2] flex items-center justify-center transition shrink-0 cursor-pointer" title="Delete from server">
            <i class="fa-solid fa-trash-can text-xs"></i>
          </button>
        </div>
      `;
    }).join('');
  }

  // --- 5. Image Lightbox ---
  function openImageLightbox(src, title = 'Prescription Image Preview') {
    const modal = document.getElementById('modal-image-lightbox');
    const img = document.getElementById('lightbox-img');
    const titleEl = document.getElementById('lightbox-title');
    if (img) img.src = src;
    if (titleEl) titleEl.textContent = title;
    if (modal) modal.classList.remove('hidden');
  }

  function closeImageLightbox() {
    const modal = document.getElementById('modal-image-lightbox');
    if (modal) modal.classList.add('hidden');
    const img = document.getElementById('lightbox-img');
    if (img) img.src = '';
  }

  // --- 6. Main Open Consultation Modal (Opens directly without interrupting popups) ---
  async function openConsultationModal(app_id, patient_id, name, surname, father, type, symptoms, mode = 'manual') {
    if (!mode) {
      mode = 'manual';
    }

    await fetchBedsForModal();
    if (typeof app_id === 'string' && app_id.startsWith('%7B')) {
      try {
        const parsed = JSON.parse(decodeURIComponent(app_id));
        app_id = parsed.appointment_id || parsed.id;
        patient_id = parsed.patient_id || parsed.id;
        name = parsed.name;
        surname = parsed.surname;
        father = parsed.father || parsed.father_name;
        symptoms = parsed.symptoms;
      } catch (e) {}
    }

    let qPatient = (currentQueue || []).find(x => x.appointment_id == app_id || x.id == app_id);
    if (!qPatient) {
      qPatient = (advanceAppointments || []).find(x => x.id == app_id || x.appointment_id == app_id) || {};
    }

    patient_id = patient_id || qPatient.patient_id || qPatient.id || '';
    name = name || qPatient.name || '';
    surname = surname || qPatient.surname || '';
    father = father || qPatient.father || qPatient.father_name || '';
    symptoms = symptoms || qPatient.symptoms || '';

    activeConsultPatientId = patient_id;
    activeConsultAppId = app_id || qPatient.appointment_id || qPatient.id;
    activeConsultQueuePatient = qPatient;

    const dirPatient = (allDirectoryPatients || []).find(x => x.id === patient_id) || {};
    const fullName = `${name || ''} ${surname || ''}`.trim() || 'Patient';

    document.getElementById('consult-patient-name').textContent = fullName;
    document.getElementById('consult-patient-id').textContent = `MRN: ${patient_id || 'N/A'}`;
    document.getElementById('consult-reported-symptoms').textContent = symptoms || 'Routine consultation';

    const ageVal = qPatient.age || dirPatient.age ? `${qPatient.age || dirPatient.age} Yrs` : '';
    const genderVal = qPatient.gender || dirPatient.gender || '';
    document.getElementById('consult-patient-vitals').textContent = [ageVal, genderVal].filter(Boolean).join(' / ') || 'Age/Gender not recorded';

    const bloodVal = qPatient.blood_group || dirPatient.blood_group || '';
    document.getElementById('consult-patient-blood').textContent = bloodVal ? `Blood: ${bloodVal}` : 'Blood: Unknown';

    // Reset Form Fields
    selectedDiagnoses.clear();
    renderSelectedDiagnoses();
    const customInput = document.getElementById('custom-diagnosis-input');
    if (customInput) customInput.value = '';

    // Reset Medicines
    consultMedicinesList = [];
    renderMedicineRows();

    // Reset Uploaded Images
    consultUploadedImages = [];
    consultSavedImages = [];
    renderConsultImagesPreview();
    renderSavedImagesGallery();

    handleSimpleDispositionChange('Normal Medicine');

    const notesEl = document.getElementById('consult-doctor-notes');
    if (notesEl) notesEl.value = '';

    document.querySelectorAll('.test-checkbox').forEach(cb => cb.checked = false);
    const customTests = document.getElementById('simple-custom-tests');
    if (customTests) customTests.value = '';

    const restoredBanner = document.getElementById('consult-restored-banner');
    if (restoredBanner) restoredBanner.classList.add('hidden');

    const prevFilesSection = document.getElementById('consult-existing-files');
    if (prevFilesSection) prevFilesSection.classList.add('hidden');

    // Switch to requested mode tab
    switchConsultTab(mode || 'manual');

    // Show modal immediately
    const modal = document.getElementById('modal-consultation');
    if (modal) modal.classList.remove('hidden');

    // Load existing consultation data if any
    if (activeConsultAppId) {
      try {
        const res = await fetch(`api/consultation.php?action=get_consultation&appointment_id=${activeConsultAppId}`);
        const json = await res.json();
        if (json.status === 'success' && json.data) {
          populateExistingConsultation(json.data, qPatient);
        }
      } catch (err) {
        console.warn('Could not load consultation record:', err);
      }
    }
  }

  function populateExistingConsultation(data, qPatient) {
    if (data.diagnoses && data.diagnoses.length > 0) {
      selectedDiagnoses.clear();
      data.diagnoses.forEach(d => selectedDiagnoses.add(d));
      renderSelectedDiagnoses();
    }

    if (data.medicines && data.medicines.length > 0) {
      consultMedicinesList = data.medicines.map(m => ({
        name: m.name || '',
        dose: m.dose || '',
        freq: m.freq || '1-0-1',
        duration: m.duration || '5 Days',
        note: m.note || 'After meals'
      }));
      renderMedicineRows();
    }

    if (data.images && data.images.length > 0) {
      consultSavedImages = data.images;
      renderSavedImagesGallery();
      // If images exist and no medicines, default tab to upload
      if ((!data.medicines || data.medicines.length === 0) && currentConsultTab !== 'manual') {
        switchConsultTab('upload');
      }
    }

    if (data.doctor_notes) {
      const notesEl = document.getElementById('consult-doctor-notes');
      if (notesEl) notesEl.value = data.doctor_notes;
    }

    /*
    // COMMENTED OUT: Waiting for reports banner restoration
    const wasWaiting = (data.status === 'Waiting for Reports' || (qPatient && qPatient.status === 'Waiting for Reports'));
    if (wasWaiting) {
      const banner = document.getElementById('consult-restored-banner');
      if (banner) banner.classList.remove('hidden');
      handleSimpleDispositionChange('Normal Medicine');
    }
    */

    if (data.files && data.files.length > 0) {
      const section = document.getElementById('consult-existing-files');
      const list = document.getElementById('consult-existing-files-list');
      if (section && list) {
        section.classList.remove('hidden');
        list.innerHTML = data.files.map(f => `
          <div class="flex items-center justify-between p-2 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-xs">
            <span class="font-semibold text-[#182026] truncate">${escapeHtml(f.title || 'Attachment')} (<span class="cp-mono cp-num">${escapeHtml(f.file_date)}</span>)</span>
            <a href="${f.file_path}" target="_blank" class="text-[#A8432A] font-bold hover:underline flex items-center gap-1">
              <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> View
            </a>
          </div>
        `).join('');
      }
    }
  }

  function closeConsultModal() {
    const modal = document.getElementById('modal-consultation');
    if (modal) modal.classList.add('hidden');
  }

  // --- 7. Save Consultation (Manual or Images with Max 5) ---
  async function handleConsultationSave(e) {
    e.preventDefault();

    const customInput = document.getElementById('custom-diagnosis-input');
    if (customInput && customInput.value.trim()) {
      addCustomDiagnosis();
    }

    const diagnoses = Array.from(selectedDiagnoses);
    if (diagnoses.length === 0) {
      showToast('Diagnosis Required', 'Please add at least one clinical diagnosis.', 'warning');
      if (customInput) customInput.focus();
      return;
    }

    // Sync medicines from DOM if in manual mode
    syncMedicineRowsFromDOM();

    // Check if either medicines or images are provided
    const hasMedicines = consultMedicinesList.length > 0;
    const hasImages = consultUploadedImages.length > 0 || consultSavedImages.length > 0;

    if (!hasMedicines && !hasImages && currentConsultTab === 'manual') {
      if (!confirm('No medicines have been added. Do you want to proceed with diagnosis and advice only?')) {
        return;
      }
    }

    const disposition = document.querySelector('input[name="dispositionOutcome"]:checked')?.value || 'Normal Medicine';
    const doctor_notes = document.getElementById('consult-doctor-notes')?.value.trim() || '';
    let bed_number = (disposition === 'OPD' || disposition === 'ICU') ? document.getElementById('simple-bed-select')?.value : null;

    if ((disposition === 'OPD' || disposition === 'ICU') && !bed_number) {
      showToast('Bed Required', 'Please select an available hospital bed for admission.', 'error');
      return;
    }

    const submitBtn = document.getElementById('btn-finalize-consult');
    const ogHtml = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Saving Consultation...';

    const formData = new FormData();
    formData.append('appointment_id', activeConsultAppId);
    formData.append('patient_id', activeConsultPatientId);
    formData.append('consultation_mode', currentConsultTab);
    formData.append('diagnoses', JSON.stringify(diagnoses));
    formData.append('medicines', JSON.stringify(consultMedicinesList));
    formData.append('disposition', disposition);
    formData.append('doctor_notes', doctor_notes);
    if (bed_number) formData.append('bed_number', bed_number);

    // Append up to 5 uploaded images with their metadata
    consultUploadedImages.slice(0, 5).forEach(imgObj => {
      formData.append('consult_images[]', imgObj.file);
      formData.append('image_names[]', imgObj.name);
      formData.append('image_types[]', imgObj.type);
      formData.append('image_sources[]', imgObj.source); // 'camera' or 'device'
      formData.append('file_titles[]', imgObj.source === 'camera' ? 'Camera Prescription Photo' : 'Prescription Image');
      formData.append('file_categories[]', 'Doctor Letterhead');
    });

    try {
      const res = await fetch('api/consultation.php?action=save_with_files', {
        method: 'POST',
        body: formData
      });
      const data = await res.json();

      if (data.status === 'success') {
        closeConsultModal();
        fetchQueuePipeline(false);
        const msg = disposition === 'Normal Medicine'
          ? 'Patient consultation completed - Discharged to Go Home.'
          : `Patient consultation completed - Admitted to Bed [${bed_number}].`;
        showToast('Consultation Complete', msg);
      } else {
        showToast('Error', data.message || 'Unable to save consultation.', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Network Error', 'Failed to communicate with server.', 'error');
    } finally {
      submitBtn.disabled = false;
      submitBtn.innerHTML = ogHtml;
    }
  }

  function handleSimpleDispositionChange(disposition) {
    const cards = [
      { id: 'label-disp-discharge', radioVal: 'Normal Medicine', activeClass: 'border-[#182026] bg-[#FAF7F2]' },
      { id: 'label-disp-admit', radioVal: 'OPD', activeClass: 'border-[#A8432A] bg-[#FCEEE9]/60' }
    ];

    cards.forEach(c => {
      const el = document.getElementById(c.id);
      if (el) {
        el.className = "border-2 rounded-xl p-3.5 cursor-pointer transition flex items-center gap-3 bg-white border-[#E2D9CC] hover:border-[#CBBFA9]";
        const radio = el.querySelector('input[type="radio"]');
        if (radio) radio.checked = (c.radioVal === disposition);
      }
    });

    const activeObj = cards.find(c => c.radioVal === disposition);
    if (activeObj) {
      const activeEl = document.getElementById(activeObj.id);
      if (activeEl) {
        activeEl.className = `border-2 rounded-xl p-3.5 cursor-pointer transition flex items-center gap-3 ${activeObj.activeClass}`;
      }
    }

    const bedSection = document.getElementById('simple-bed-section');
    const bedSelect = document.getElementById('simple-bed-select');

    if (disposition === 'OPD' || disposition === 'ICU') {
      if (bedSection) bedSection.classList.remove('hidden');

      const avail = allBeds.filter(b => b.status === 'Available');
      if (bedSelect) {
        bedSelect.innerHTML = avail.length === 0 ? '<option value="">No beds currently available!</option>' : '';
        avail.forEach(b => {
          bedSelect.innerHTML += `<option value="${b.bed_number}">${b.bed_number} - ${b.type} (${b.wing || 'General'})</option>`;
        });
      }
    } else {
      if (bedSection) bedSection.classList.add('hidden');
    }
  }

  // Diagnosis management
  function addQuickDiag(diag) {
    if (diag && !selectedDiagnoses.has(diag)) {
      selectedDiagnoses.add(diag);
      renderSelectedDiagnoses();
    }
  }

  function addCustomDiagnosis() {
    const input = document.getElementById('custom-diagnosis-input');
    if (!input) return;
    const val = input.value.trim();
    if (val && !selectedDiagnoses.has(val)) {
      selectedDiagnoses.add(val);
      renderSelectedDiagnoses();
    }
    input.value = '';
    input.focus();
  }

  function removeDiagnosis(diag) {
    selectedDiagnoses.delete(diag);
    renderSelectedDiagnoses();
  }

  function renderSelectedDiagnoses() {
    const display = document.getElementById('selected-diagnoses-display');
    if (!display) return;
    if (selectedDiagnoses.size === 0) {
      display.innerHTML = '<span class="text-xs text-[#5C6470] italic">No diagnoses added yet. Type or click quick suggestions above.</span>';
      return;
    }
    display.innerHTML = Array.from(selectedDiagnoses).map(d => `
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-white text-[#182026] border border-[#E2D9CC]">
        <span>${escapeHtml(d)}</span>
        <button type="button" onclick="removeDiagnosis('${escapeJsQueue(d)}')" class="text-[#5C6470] hover:text-[#C81E1E] transition cursor-pointer" aria-label="Remove diagnosis">
          <i class="fa-solid fa-xmark text-[10px]"></i>
        </button>
      </span>
    `).join('');
  }

  // --- Edit Appointment Modal Logic ---
  function openEditAppointmentModal(pStr) {
    const p = typeof pStr === 'string' ? JSON.parse(decodeURIComponent(pStr)) : pStr;
    const apptCode = p.appointment_code || ('APP-' + String(p.appointment_id).padStart(4, '0'));

    document.getElementById('edit-app-id').value = p.appointment_id;
    document.getElementById('edit-app-code').textContent = apptCode;
    document.getElementById('edit-app-patient-name').textContent = `${p.name} ${p.surname}`;
    document.getElementById('edit-app-patient-mrn').textContent = `MRN: ${p.id || p.patient_id}`;
    document.getElementById('edit-app-current-stage').textContent = `Stage ${p.stage || 1}: ${p.status || 'Active'}`;
    
    const docSelect = document.getElementById('edit-app-doctor-id');
    docSelect.innerHTML = '<option value="">Select doctor...</option>';
    (allHospitalDoctors || []).forEach(d => {
      const isSel = (d.id == p.doctor_id || d.name == p.doctor) ? 'selected' : '';
      docSelect.innerHTML += `<option value="${d.id}" ${isSel}>${d.name} (${(d.categories || []).join(', ') || 'General'})</option>`;
    });

    document.getElementById('edit-app-type').value = p.type || 'General Consultation';
    document.getElementById('edit-app-date').value = p.date || formatLocalIsoDate(new Date());
    document.getElementById('edit-app-slot').value = p.slot || 'Walk-in';
    document.getElementById('edit-app-symptoms').value = p.symptoms || '';

    document.getElementById('modal-edit-appointment').classList.remove('hidden');
  }

  function closeEditAppointmentModal() {
    document.getElementById('modal-edit-appointment').classList.add('hidden');
  }

  async function handleEditAppointmentSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-edit-app');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

    const payload = {
      appointment_id: parseInt(document.getElementById('edit-app-id').value),
      doctor_id: document.getElementById('edit-app-doctor-id').value,
      type: document.getElementById('edit-app-type').value,
      date: document.getElementById('edit-app-date').value,
      slot: document.getElementById('edit-app-slot').value.trim(),
      symptoms: document.getElementById('edit-app-symptoms').value.trim()
    };

    try {
      const res = await fetch('api/queue.php?action=edit_appointment', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Updated', data.message || 'Appointment updated successfully');
        closeEditAppointmentModal();
        fetchQueuePipeline(false);
        fetchAdvanceAppointments();
      } else {
        showToast('Error', data.message || 'Failed to update appointment', 'error');
      }
    } catch (err) {
      showToast('Error', 'Network error occurred', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save Changes';
    }
  }

  // --- Delete Appointment Modal Logic ---
  let pendingDeleteApptId = null;

  function confirmDeleteAppointment(appointmentId, patientName, apptCode) {
    pendingDeleteApptId = appointmentId;
    document.getElementById('delete-app-id').value = appointmentId;
    document.getElementById('delete-app-code').textContent = apptCode;
    document.getElementById('delete-app-patient').textContent = patientName;
    document.getElementById('modal-delete-appointment').classList.remove('hidden');
  }

  function closeDeleteAppointmentModal() {
    pendingDeleteApptId = null;
    document.getElementById('modal-delete-appointment').classList.add('hidden');
  }

  async function executeDeleteAppointment() {
    if (!pendingDeleteApptId) return;
    const btn = document.getElementById('btn-confirm-delete-app');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Deleting...';

    try {
      const res = await fetch('api/queue.php?action=delete_appointment', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ appointment_id: pendingDeleteApptId })
      });
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Deleted', data.message || 'Appointment removed from pipeline');
        closeDeleteAppointmentModal();
        fetchQueuePipeline(false);
        fetchAdvanceAppointments();
      } else {
        showToast('Error', data.message || 'Failed to delete appointment', 'error');
      }
    } catch (err) {
      showToast('Error', 'Network error occurred', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-trash-can"></i> Delete';
    }
  }

  // --- Mobile Touch Swipe Navigation for Queue Stages ---
  function setupTouchSwipeForLanes() {
    [1, 2, 3, 4].forEach(stageNum => {
      const lane = document.getElementById(`lane-stage-${stageNum}`);
      if (!lane) return;
      let startX = 0;
      let startY = 0;

      lane.addEventListener('touchstart', (e) => {
        if (!e.touches || e.touches.length === 0) return;
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
      }, { passive: true });

      lane.addEventListener('touchend', (e) => {
        if (!e.changedTouches || e.changedTouches.length === 0) return;
        const endX = e.changedTouches[0].clientX;
        const endY = e.changedTouches[0].clientY;
        const diffX = endX - startX;
        const diffY = endY - startY;

        if (Math.abs(diffX) > 40 && Math.abs(diffX) > Math.abs(diffY)) {
          if (diffX < 0) {
            slideStage(stageNum, 1);
          } else {
            slideStage(stageNum, -1);
          }
        }
      }, { passive: true });
    });
  }
</script>

<?php include 'includes/components/patient_register_modal.php'; ?>
<?php include 'includes/components/booking_drawer.php'; ?>
<?php include 'includes/components/patient_qr_card_modal.php'; ?>
<?php include 'includes/components/file_upload_modal.php'; ?>
<?php include 'includes/components/media_lightbox.php'; ?>
<?php include 'includes/components/invoice_drawer.php'; ?>
<script>
function openQueueInvoiceFor(encodedPatientStr) {
  try {
    const p = JSON.parse(decodeURIComponent(encodedPatientStr));
    if (typeof window.openInvoiceDrawer === 'function') {
      window.openInvoiceDrawer({
        patient_id: p.id,
        patient_name: ((p.name || '') + ' ' + (p.surname || '')).trim(),
        appointment_id: p.appointment_id || '',
        invoice_type: (p.consultation_channel === 'online' || p.booking_type === 'online') ? 'online' : 'opd'
      });
    }
  } catch (e) {}
}
</script>
<?php include 'includes/footer.php'; ?>
