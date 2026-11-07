<?php require_once 'auth.php'; ?>
<?php include 'includes/header.php'; ?>

<div class="space-y-6">
  <!-- Top Navigation & Control Bar -->
  <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-3">
        <h2 class="text-xl font-bold text-slate-900">Hospital Queue</h2>
        <span id="line-status-pill" class="text-xs px-2.5 py-1 rounded-full font-bold bg-amber-50 text-amber-800 border border-amber-200 flex items-center gap-1.5">
          <span class="w-2 h-2 rounded-full bg-amber-500"></span> Line Idle
        </span>
      </div>
      <p class="text-xs text-slate-500 mt-1">Live patient tracking from desk check-in to doctor consultation.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto justify-start lg:justify-end">
      <!-- Filter by Department -->
      <div class="relative w-40 sm:w-44" id="dept-filter-container">
        <input type="hidden" id="queue-dept-filter" value="All">
        <div onclick="toggleQueueDropdown('dept')" class="flex items-center justify-between w-full px-3 py-2 bg-white border border-slate-200 hover:border-slate-300 rounded-xl cursor-pointer shadow-xs transition">
          <span id="dept-display" class="text-xs font-semibold text-slate-700 truncate">All Departments</span>
          <i id="dept-icon" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200"></i>
        </div>
        <div id="dept-dropdown" class="hidden absolute top-full right-0 mt-1.5 w-full min-w-[12rem] bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-64 overflow-y-auto py-1 opacity-0 scale-95 transition-all duration-200 origin-top-right">
          <div onclick="selectQueueFilter('dept', 'All', 'All Departments')" class="px-3 py-2 hover:bg-slate-50 hover:text-slate-900 cursor-pointer text-xs font-semibold text-slate-700 transition">All Departments</div>
        </div>
      </div>
      
      <!-- Filter by Doctor -->
      <div class="relative w-40 sm:w-44" id="doc-filter-container">
        <input type="hidden" id="queue-doctor-filter" value="All">
        <input type="hidden" id="queue-doc-filter" value="All">
        <div onclick="toggleQueueDropdown('doc')" class="flex items-center justify-between w-full px-3 py-2 bg-white border border-slate-200 hover:border-slate-300 rounded-xl cursor-pointer shadow-xs transition">
          <span id="doc-display" class="text-xs font-semibold text-slate-700 truncate">All Doctors</span>
          <i id="doc-icon" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200"></i>
        </div>
        <div id="doc-dropdown" class="hidden absolute top-full right-0 mt-1.5 w-full min-w-[12rem] bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-64 overflow-y-auto py-1 opacity-0 scale-95 transition-all duration-200 origin-top-right">
          <div onclick="selectQueueFilter('doc', 'All', 'All Doctors')" class="px-3 py-2 hover:bg-slate-50 hover:text-slate-900 cursor-pointer text-xs font-semibold text-slate-700 transition">All Doctors</div>
        </div>
      </div>

      <!-- Patient Search with Autocomplete -->
      <div class="relative flex-1 sm:flex-initial">
        <input type="text" id="queue-patient-search" placeholder="Search patient by MRN or Name..." class="w-full sm:w-56 text-xs font-medium border border-slate-200 rounded-xl px-3 py-2 bg-slate-50/70 focus:bg-white focus:outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-400 transition" onkeyup="handlePatientSearch()">
        <div id="patient-search-dropdown" class="hidden absolute top-full mt-1.5 w-full min-w-[16rem] bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-64 overflow-y-auto divide-y divide-slate-100">
        </div>
      </div>

      <!-- Kanban / Table View Toggle -->
      <div class="bg-slate-100 p-1 rounded-xl flex items-center border border-slate-200 text-xs font-semibold">
        <button id="btn-queue-view-kanban" onclick="setQueueDisplayMode('kanban')" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 font-semibold transition">Kanban</button>
        <button id="btn-queue-view-table" onclick="setQueueDisplayMode('table')" class="px-3 py-1.5 rounded-lg bg-white shadow-xs text-slate-900 font-bold transition">Table</button>
      </div>

      <!-- Scan QR, Pre-Book, Pause Line Action Buttons (Commented out per user request)
      <button type="button" onclick="openQRScannerModal()" class="bg-slate-900 hover:bg-black text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition flex items-center gap-1.5 cursor-pointer" title="Scan Patient Lifetime QR Code to Check In">
        <i class="fa-solid fa-qrcode text-slate-300"></i> <span>Scan QR</span>
      </button>

      <button onclick="openDirectBook()" class="bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition flex items-center gap-1.5" title="Pre-Book or Schedule Appointment">
        <i class="fa-solid fa-calendar-plus text-slate-300"></i> <span>Pre-Book</span>
      </button>

      <button id="btn-toggle-line" onclick="toggleDoctorLine()" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-xs transition flex items-center gap-2">
        <i class="fa-solid fa-play"></i> <span id="line-btn-text">Start Line</span>
      </button>
      -->
    </div>
  </div>

  <!-- Daily Register Controller & Live Status Bar (Grand Spacious Look) -->
  <div class="bg-gradient-to-r from-slate-950 via-slate-900 to-indigo-950 rounded-3xl p-5 sm:p-7 text-white shadow-xl border border-slate-800 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-5 sm:gap-6">
    <!-- Left: Date Navigator & Live Status Badge -->
    <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6 w-full xl:w-auto">
      <div class="flex items-center gap-3.5 sm:gap-4">
        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-amber-400 via-amber-300 to-yellow-500 text-slate-950 flex items-center justify-center text-2xl sm:text-3xl font-black shadow-lg shadow-amber-500/25 shrink-0 border border-amber-300">
          <i class="fa-solid fa-hospital-user"></i>
        </div>
        <div>
          <div class="flex items-center gap-2.5 flex-wrap">
            <span class="text-xs font-black uppercase tracking-widest text-amber-400">Hospital Register</span>
            <span id="register-live-indicator" class="text-xs px-3 py-1 rounded-full font-black bg-emerald-500/25 text-emerald-300 border border-emerald-400/40 flex items-center gap-2 shadow-xs">
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
              <span id="register-live-text">Live Today</span>
            </span>
          </div>
          <div class="text-xl sm:text-2xl lg:text-3xl font-black text-white tracking-tight mt-1" id="register-date-title">
            <span>Loading date...</span>
          </div>
        </div>
      </div>

      <!-- Quick Day Navigators (Large & Touch-Friendly) -->
      <div class="flex items-center gap-2 bg-white/10 p-2 rounded-2xl border border-white/15 shrink-0">
        <button type="button" onclick="navigateQueueDate(-1)" title="Previous Day" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm transition font-black cursor-pointer shadow-xs">
          <i class="fa-solid fa-chevron-left"></i>
        </button>

        <button type="button" id="btn-reg-today" onclick="selectQueueToday()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black text-xs sm:text-sm transition shadow-md flex items-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-circle-dot text-xs"></i>
          <span>Today</span>
        </button>

        <div class="relative flex items-center">
          <input type="date" id="queue-custom-date" onchange="onQueueDateChange(this.value)" class="bg-white/15 hover:bg-white/25 text-white text-xs sm:text-sm font-black px-3.5 py-2 rounded-xl border border-white/25 outline-none focus:ring-2 focus:ring-amber-400 transition cursor-pointer text-center" title="Pick Date">
        </div>

        <button type="button" onclick="navigateQueueDate(1)" title="Next Day" class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm transition font-black cursor-pointer shadow-xs">
          <i class="fa-solid fa-chevron-right"></i>
        </button>
      </div>
    </div>

    <!-- Right: Day Summary Stat Counters (Big Spacious Cards) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 w-full xl:w-auto">
      <div class="bg-white/10 hover:bg-white/15 backdrop-blur-md border border-white/15 rounded-2xl px-4 py-3 sm:py-3.5 text-center min-w-[110px] sm:min-w-[120px] transition shadow-xs">
        <div class="text-[11px] uppercase font-black tracking-wider text-slate-300 flex items-center justify-center gap-1.5">
          <i class="fa-solid fa-users text-indigo-300 text-xs"></i>
          <span>Total</span>
        </div>
        <div id="stat-total-reg" class="text-2xl sm:text-3xl font-black text-white mt-1">0</div>
      </div>
      <div class="bg-amber-500/10 hover:bg-amber-500/15 backdrop-blur-md border border-amber-400/20 rounded-2xl px-4 py-3 sm:py-3.5 text-center min-w-[110px] sm:min-w-[120px] transition shadow-xs">
        <div class="text-[11px] uppercase font-black tracking-wider text-amber-300 flex items-center justify-center gap-1.5">
          <i class="fa-solid fa-bars-staggered text-amber-400 text-xs"></i>
          <span>In Pipeline</span>
        </div>
        <div id="stat-in-queue" class="text-2xl sm:text-3xl font-black text-amber-400 mt-1">0</div>
      </div>
      <div class="bg-purple-500/10 hover:bg-purple-500/15 backdrop-blur-md border border-purple-400/20 rounded-2xl px-4 py-3 sm:py-3.5 text-center min-w-[110px] sm:min-w-[120px] transition shadow-xs">
        <div class="text-[11px] uppercase font-black tracking-wider text-purple-300 flex items-center justify-center gap-1.5">
          <i class="fa-solid fa-user-doctor text-purple-400 text-xs"></i>
          <span>In Consult</span>
        </div>
        <div id="stat-in-consult" class="text-2xl sm:text-3xl font-black text-purple-300 mt-1">0</div>
      </div>
      <div class="bg-emerald-500/10 hover:bg-emerald-500/15 backdrop-blur-md border border-emerald-400/20 rounded-2xl px-4 py-3 sm:py-3.5 text-center min-w-[110px] sm:min-w-[120px] transition shadow-xs">
        <div class="text-[11px] uppercase font-black tracking-wider text-emerald-300 flex items-center justify-center gap-1.5">
          <i class="fa-solid fa-circle-check text-emerald-400 text-xs"></i>
          <span>Completed</span>
        </div>
        <div id="stat-completed" class="text-2xl sm:text-3xl font-black text-emerald-400 mt-1">0</div>
      </div>
    </div>
  </div>

  <!-- Advance & Pre-Booked Appointments Section (Commented out per user request)
  <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-sm shrink-0 border border-slate-200">
          <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h4 class="font-bold text-slate-900 text-sm">Pre-Booked Appointments</h4>
            <span id="advance-count-badge-header" class="text-[11px] font-bold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full border border-slate-200">0</span>
          </div>
          <p class="text-[11px] text-slate-500 mt-0.5">Filter upcoming appointments or pick a specific date.</p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
        <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl p-1 gap-1">
          <button type="button" id="btn-adv-filter-upcoming" onclick="setAdvanceDateFilter('upcoming')" class="text-xs px-2.5 py-1.5 rounded-lg transition bg-slate-900 text-white font-bold shadow-xs">
            All Upcoming
          </button>
          <button type="button" id="btn-adv-filter-today" onclick="setAdvanceDateFilter('today')" class="text-xs px-2.5 py-1.5 rounded-lg transition bg-transparent hover:bg-slate-200/60 text-slate-700 font-semibold">
            Today
          </button>
          <div class="relative flex items-center pl-1 border-l border-slate-200">
            <input type="date" id="adv-custom-date" onchange="handleAdvanceDatePick(this.value)" class="text-xs font-medium bg-white border border-slate-200 rounded-lg px-2 py-1 text-slate-700 outline-none focus:ring-1 focus:ring-slate-400 transition cursor-pointer" title="Pick specific date">
            <button type="button" id="adv-clear-date-btn" onclick="clearAdvanceCustomDate()" title="Reset to upcoming" class="hidden text-slate-400 hover:text-slate-700 text-xs px-1.5 py-1 transition">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>

        <button onclick="toggleAdvanceScheduleView()" id="btn-toggle-advance-view" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-3 py-2 rounded-xl transition flex items-center gap-1.5 border border-slate-200 shrink-0">
          <i class="fa-solid fa-chevron-down text-[10px]" id="advance-chevron"></i>
          <span id="advance-view-label">View (<span id="advance-count-badge">0</span>)</span>
        </button>

        <button onclick="openDirectBook()" class="text-xs bg-slate-900 hover:bg-black text-white font-bold px-3 py-2 rounded-xl transition shadow-xs flex items-center gap-1.5 shrink-0">
          <i class="fa-solid fa-plus text-[10px]"></i> Schedule New
        </button>
      </div>
    </div>

    <div id="advance-schedule-container" class="hidden mt-4 pt-3 border-t border-slate-100">
      <div class="flex items-center justify-between mb-3 text-xs">
        <span id="advance-filter-summary" class="font-medium text-slate-600">Showing: <strong class="text-slate-900">All Upcoming Pre-Booked Appointments</strong></span>
        <span id="advance-filter-count-label" class="text-[11px] font-semibold text-slate-700 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md">0 appointments</span>
      </div>
      <div id="advance-schedule-cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
      </div>
    </div>
  </div>
  -->

  <!-- Kanban View (4 Clear Stages) -->
  <div id="queue-container-kanban" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
    
    <!-- Stage 1: Checked-In -->
    <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-200 flex flex-col min-h-[460px]">
      <div class="flex items-center justify-between pb-3 border-b border-slate-200 mb-3">
        <div class="flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-blue-100 text-blue-700 font-bold text-xs flex items-center justify-center">1</span>
          <div>
            <h3 class="font-bold text-sm text-slate-900">Checked-In</h3>
            <span class="text-[10px] text-slate-500 font-medium block">Desk Check-In & Token</span>
          </div>
        </div>
        <div class="flex items-center gap-1.5">
          <span id="slider-indicator-stage-1" class="hidden text-[10px] font-bold text-slate-600 bg-white px-2 py-0.5 rounded-full border border-slate-200 shadow-2xs">1/1</span>
          <button onclick="slideStage(1, -1)" id="btn-prev-stage-1" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-left"></i></button>
          <button onclick="slideStage(1, 1)" id="btn-next-stage-1" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-right"></i></button>
          <button onclick="toggleLaneMode(1)" id="btn-mode-stage-1" title="Toggle Slider / Stack View" class="w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-700 shadow-2xs transition"><i class="fa-solid fa-sliders"></i></button>
          <span id="count-stage-1" class="text-xs font-mono font-bold bg-white px-2 py-0.5 rounded-full text-slate-700 border border-slate-200 shadow-2xs">0</span>
        </div>
      </div>
      <div id="lane-stage-1" class="flex-1 flex flex-col justify-between"></div>
    </div>

    <!-- Stage 2: Available / Arrived -->
    <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-200 flex flex-col min-h-[460px]">
      <div class="flex items-center justify-between pb-3 border-b border-slate-200 mb-3">
        <div class="flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-teal-100 text-teal-800 font-bold text-xs flex items-center justify-center">2</span>
          <div>
            <h3 class="font-bold text-sm text-slate-900">Arrived</h3>
            <span class="text-[10px] text-slate-500 font-medium block">Present at Hospital</span>
          </div>
        </div>
        <div class="flex items-center gap-1.5">
          <span id="slider-indicator-stage-2" class="hidden text-[10px] font-bold text-slate-600 bg-white px-2 py-0.5 rounded-full border border-slate-200 shadow-2xs">1/1</span>
          <button onclick="slideStage(2, -1)" id="btn-prev-stage-2" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-left"></i></button>
          <button onclick="slideStage(2, 1)" id="btn-next-stage-2" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-right"></i></button>
          <button onclick="toggleLaneMode(2)" id="btn-mode-stage-2" title="Toggle Slider / Stack View" class="w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-700 shadow-2xs transition"><i class="fa-solid fa-sliders"></i></button>
          <span id="count-stage-2" class="text-xs font-mono font-bold bg-white px-2 py-0.5 rounded-full text-slate-700 border border-slate-200 shadow-2xs">0</span>
        </div>
      </div>
      <div id="lane-stage-2" class="flex-1 flex flex-col justify-between"></div>
    </div>

    <!-- Stage 3: Waiting Lounge -->
    <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-200 flex flex-col min-h-[460px]">
      <div class="flex items-center justify-between pb-3 border-b border-slate-200 mb-3">
        <div class="flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 font-bold text-xs flex items-center justify-center">3</span>
          <div>
            <h3 class="font-bold text-sm text-slate-900">Waiting Lounge</h3>
            <span class="text-[10px] text-slate-500 font-medium block">Waiting / Diagnostic Lab</span>
          </div>
        </div>
        <div class="flex items-center gap-1.5">
          <span id="slider-indicator-stage-3" class="hidden text-[10px] font-bold text-slate-600 bg-white px-2 py-0.5 rounded-full border border-slate-200 shadow-2xs">1/1</span>
          <button onclick="slideStage(3, -1)" id="btn-prev-stage-3" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-left"></i></button>
          <button onclick="slideStage(3, 1)" id="btn-next-stage-3" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-right"></i></button>
          <button onclick="toggleLaneMode(3)" id="btn-mode-stage-3" title="Toggle Slider / Stack View" class="w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-700 shadow-2xs transition"><i class="fa-solid fa-sliders"></i></button>
          <span id="count-stage-3" class="text-xs font-mono font-bold bg-white px-2 py-0.5 rounded-full text-slate-700 border border-slate-200 shadow-2xs">0</span>
        </div>
      </div>
      <div id="lane-stage-3" class="flex-1 flex flex-col justify-between"></div>
    </div>

    <!-- Stage 4: Consulting Room -->
    <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-200 flex flex-col min-h-[460px]">
      <div class="flex items-center justify-between pb-3 border-b border-slate-200 mb-3">
        <div class="flex items-center gap-2">
          <span class="w-6 h-6 rounded-lg bg-purple-100 text-purple-800 font-bold text-xs flex items-center justify-center">4</span>
          <div>
            <h3 class="font-bold text-sm text-slate-900">Consultation</h3>
            <span class="text-[10px] text-slate-500 font-medium block">In Doctor Room</span>
          </div>
        </div>
        <div class="flex items-center gap-1.5">
          <span id="slider-indicator-stage-4" class="hidden text-[10px] font-bold text-slate-600 bg-white px-2 py-0.5 rounded-full border border-slate-200 shadow-2xs">1/1</span>
          <button onclick="slideStage(4, -1)" id="btn-prev-stage-4" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-left"></i></button>
          <button onclick="slideStage(4, 1)" id="btn-next-stage-4" class="hidden w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-600 shadow-2xs transition"><i class="fa-solid fa-chevron-right"></i></button>
          <button onclick="toggleLaneMode(4)" id="btn-mode-stage-4" title="Toggle Slider / Stack View" class="w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 flex items-center justify-center text-[10px] text-slate-700 shadow-2xs transition"><i class="fa-solid fa-sliders"></i></button>
          <span id="count-stage-4" class="text-xs font-mono font-bold bg-white px-2 py-0.5 rounded-full text-slate-700 border border-slate-200 shadow-2xs">0</span>
        </div>
      </div>
      <div id="lane-stage-4" class="flex-1 flex flex-col justify-between"></div>
    </div>

  </div>

  <!-- Table View: Daily Hospital Register Table (Big, Spacious, High Impact) -->
  <div id="queue-container-table" class="bg-white rounded-3xl border border-slate-200/90 overflow-hidden shadow-sm">
    <div class="p-5 sm:p-6 bg-gradient-to-r from-slate-50 via-indigo-50/20 to-white border-b border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-xl font-black shadow-md shadow-indigo-200 shrink-0">
          <i class="fa-solid fa-book-medical"></i>
        </div>
        <div>
          <h4 class="font-black text-slate-900 text-base sm:text-lg tracking-tight">Daily Hospital Register</h4>
          <p class="text-xs text-slate-500 mt-0.5">Live official daily record of all patient consultations, walk-ins, and tokens.</p>
        </div>
      </div>
      <div class="px-4 py-2 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-xs sm:text-sm font-black text-slate-800" id="table-register-summary">
        Showing all registered patients for selected day
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs sm:text-sm text-slate-600">
        <thead class="bg-slate-100/90 text-slate-700 uppercase font-black text-xs tracking-wider border-b-2 border-slate-200">
          <tr>
            <th class="py-3.5 px-5 whitespace-nowrap">Token #</th>
            <th class="py-3.5 px-4 whitespace-nowrap">App ID</th>
            <th class="py-3.5 px-5 whitespace-nowrap">Patient Details</th>
            <th class="py-3.5 px-5 whitespace-nowrap">Consulting Doctor</th>
            <th class="py-3.5 px-4 whitespace-nowrap">Slot / Time</th>
            <th class="py-3.5 px-5 whitespace-nowrap">Symptoms / Reason</th>
            <th class="py-3.5 px-4 whitespace-nowrap">Status &amp; Stage</th>
            <th class="py-3.5 px-5 text-right whitespace-nowrap">Quick Actions</th>
          </tr>
        </thead>
        <tbody id="queue-table-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ================= MODALS ================= -->

<!-- 1. CONFIRM STAGE MOVE MODAL -->
<div id="modal-confirm-move" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
  <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl relative border border-slate-200 my-8">
    <button onclick="closeConfirmMoveModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 bg-slate-100 hover:bg-slate-200 w-8 h-8 rounded-full flex items-center justify-center transition">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
      <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center text-base shrink-0 border border-slate-200">
        <i class="fa-solid fa-arrow-right-arrow-left"></i>
      </div>
      <div>
        <h3 class="text-base font-bold text-slate-900">Move Patient</h3>
        <p class="text-xs text-slate-500">Confirm stage update in hospital pipeline.</p>
      </div>
    </div>

    <!-- Patient Summary -->
    <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200 mb-4 space-y-2.5">
      <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-3">
          <div id="confirm-move-avatar" class="w-10 h-10 rounded-xl bg-slate-800 text-white font-bold flex items-center justify-center text-xs shrink-0">
            --
          </div>
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h4 id="confirm-move-name" class="font-bold text-slate-900 text-sm">Patient Name</h4>
              <span id="confirm-move-token" class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-200 text-slate-800 font-mono">Token #1</span>
              <span id="confirm-move-priority" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-200 text-slate-700">Regular</span>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mt-0.5">
              <span class="font-mono font-medium text-slate-600" id="confirm-move-mrn">MRN: -</span>
              <span>•</span>
              <span id="confirm-move-gender-age">Age / Gender</span>
              <span>•</span>
              <span id="confirm-move-blood" class="text-slate-600 font-medium">Blood: -</span>
            </div>
          </div>
        </div>
      </div>

      <div class="pt-2 border-t border-slate-200/60 grid grid-cols-2 gap-2 text-xs">
        <div>
          <span class="text-slate-400 block text-[10px] uppercase font-bold">Assigned Doctor</span>
          <span id="confirm-move-doctor" class="font-semibold text-slate-800 truncate block">-</span>
        </div>
        <div>
          <span class="text-slate-400 block text-[10px] uppercase font-bold">Department</span>
          <span id="confirm-move-dept" class="font-semibold text-slate-800 truncate block">-</span>
        </div>
      </div>

      <div class="pt-1 text-xs">
        <span class="text-slate-400 block text-[10px] uppercase font-bold">Symptoms / Reason</span>
        <span id="confirm-move-symptoms" class="font-medium text-slate-700 block truncate">-</span>
      </div>

      <!-- Hidden fallbacks for legacy IDs to avoid script errors -->
      <span id="confirm-move-app-code" class="hidden"></span>
      <span id="confirm-move-father" class="hidden"></span>
      <span id="confirm-move-phone" class="hidden"></span>
      <span id="confirm-move-demographics" class="hidden"></span>
    </div>

    <!-- Stage Transfer Summary -->
    <div class="mb-5 bg-white p-3 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
      <div class="flex-1 text-center">
        <span class="block text-[10px] text-slate-400 font-bold uppercase">Current</span>
        <span id="confirm-move-current-stage" class="font-bold text-slate-700 block truncate">-</span>
      </div>
      <div class="px-3 text-slate-400">
        <i class="fa-solid fa-arrow-right"></i>
      </div>
      <div class="flex-1 text-center">
        <span class="block text-[10px] text-slate-900 font-bold uppercase">Target</span>
        <span id="confirm-move-target" class="font-bold text-slate-900 block truncate">-</span>
      </div>
    </div>

    <!-- Quick Link to Dossier -->
    <div class="mb-4 flex justify-end">
      <button type="button" id="confirm-move-dossier-btn" class="text-xs font-semibold text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5">
        <i class="fa-solid fa-folder-medical text-slate-400"></i> View Patient Dossier
      </button>
    </div>

    <div class="flex gap-2.5">
      <button onclick="closeConfirmMoveModal()" class="flex-1 px-4 py-2.5 border border-slate-300 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 transition">Cancel</button>
      <button id="btn-execute-move" class="flex-1 px-4 py-2.5 bg-slate-900 hover:bg-black text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center justify-center gap-1.5">
        <i class="fa-solid fa-check"></i> Confirm Move
      </button>
    </div>
  </div>
</div>

<!-- 2. EDIT APPOINTMENT MODAL -->
<div id="modal-edit-appointment" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
  <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl relative border border-slate-200 my-8 max-h-[92vh] overflow-y-auto">
    <button onclick="closeEditAppointmentModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 bg-slate-100 hover:bg-slate-200 w-8 h-8 rounded-full flex items-center justify-center transition">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
      <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center text-base shrink-0 border border-slate-200">
        <i class="fa-solid fa-pen-to-square"></i>
      </div>
      <div>
        <h3 class="text-base font-bold text-slate-900">Edit Appointment</h3>
        <p class="text-xs text-slate-500">Update doctor, priority, or symptoms.</p>
      </div>
    </div>

    <!-- Patient Header Card -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 mb-4 flex items-center justify-between">
      <div>
        <div class="flex items-center gap-2">
          <span id="edit-app-code" class="text-xs font-mono font-bold bg-white text-slate-800 border border-slate-200 px-2 py-0.5 rounded">APP-0000</span>
          <h4 id="edit-app-patient-name" class="font-bold text-slate-900 text-xs">Patient Name</h4>
        </div>
        <p class="text-[11px] text-slate-500 font-mono mt-0.5" id="edit-app-patient-mrn">MRN: CP-0000</p>
      </div>
      <span id="edit-app-current-stage" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-white text-slate-700 border border-slate-200">Stage 1</span>
    </div>

    <form onsubmit="handleEditAppointmentSubmit(event)" class="space-y-3.5">
      <input type="hidden" id="edit-app-id">

      <!-- Doctor Selection -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Assigned Doctor *</label>
        <select id="edit-app-doctor-id" required class="w-full text-xs font-medium border border-slate-300 rounded-xl px-3 py-2 bg-white focus:outline-none focus:border-slate-500 transition">
          <option value="">Select doctor...</option>
        </select>
      </div>

      <!-- Priority / Case Type -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Consultation Type / Priority *</label>
        <select id="edit-app-type" required class="w-full text-xs font-medium border border-slate-300 rounded-xl px-3 py-2 bg-white focus:outline-none focus:border-slate-500 transition">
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
          <label class="block text-xs font-bold text-slate-700 mb-1">Date</label>
          <input type="date" id="edit-app-date" class="w-full text-xs font-medium border border-slate-300 rounded-xl px-3 py-2 bg-white focus:outline-none focus:border-slate-500 transition">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Time Slot</label>
          <input type="text" id="edit-app-slot" placeholder="e.g. 10:30 AM or Walk-in" class="w-full text-xs font-medium border border-slate-300 rounded-xl px-3 py-2 bg-white focus:outline-none focus:border-slate-500 transition">
        </div>
      </div>

      <!-- Symptoms -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Symptoms / Reason *</label>
        <textarea id="edit-app-symptoms" required rows="2" placeholder="Patient symptoms or complaints..." class="w-full text-xs font-medium border border-slate-300 rounded-xl p-2.5 bg-white focus:outline-none focus:border-slate-500 transition"></textarea>
      </div>

      <div class="flex gap-2.5 pt-2">
        <button type="button" onclick="closeEditAppointmentModal()" class="flex-1 px-4 py-2.5 border border-slate-300 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 transition">Cancel</button>
        <button type="submit" id="btn-save-edit-app" class="flex-1 px-4 py-2.5 bg-slate-900 hover:bg-black text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center justify-center gap-1.5">
          <i class="fa-solid fa-floppy-disk"></i> Save Changes
        </button>
      </div>
    </form>
  </div>
</div>

<!-- 3. DELETE APPOINTMENT CONFIRMATION MODAL -->
<div id="modal-delete-appointment" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
  <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl relative border border-slate-200 my-8">
    <div class="flex items-center gap-3 mb-4">
      <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base shrink-0 border border-rose-200">
        <i class="fa-solid fa-trash-can"></i>
      </div>
      <div>
        <h3 class="text-base font-bold text-slate-900">Delete Appointment</h3>
        <p class="text-xs text-slate-500">Remove patient from pipeline.</p>
      </div>
    </div>

    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 mb-4 text-xs space-y-1 text-slate-700">
      <p class="font-semibold text-slate-900">Are you sure you want to remove this appointment?</p>
      <div class="flex items-center gap-2 pt-1">
        <span id="delete-app-code" class="font-mono font-bold text-slate-800 bg-white px-2 py-0.5 rounded border border-slate-200">APP-0000</span>
        <span id="delete-app-patient" class="font-semibold text-slate-800">-</span>
      </div>
      <p class="text-[11px] text-slate-500 pt-1">This will remove the patient from today's active pipeline.</p>
    </div>

    <input type="hidden" id="delete-app-id">

    <div class="flex gap-2.5">
      <button onclick="closeDeleteAppointmentModal()" class="flex-1 px-4 py-2.5 border border-slate-300 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 transition">Cancel</button>
      <button onclick="executeDeleteAppointment()" id="btn-confirm-delete-app" class="flex-1 px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center justify-center gap-1.5">
        <i class="fa-solid fa-trash-can"></i> Delete
      </button>
    </div>
  </div>
</div>

<!-- 4. DOCTOR CONSULTATION MODAL -->
<div id="modal-consultation" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
  <div class="bg-white rounded-2xl max-w-3xl xl:max-w-4xl w-full shadow-2xl border border-slate-200 relative my-auto sm:my-6 max-h-[92vh] flex flex-col overflow-hidden">
    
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
    <div class="shrink-0 bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center shrink-0 border border-slate-200 text-base">
          <i class="fa-solid fa-stethoscope"></i>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h3 class="text-base font-bold text-slate-900 truncate" id="consult-patient-name">Patient Name</h3>
            <span id="consult-patient-id" class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">MRN: -</span>
            <span id="consult-patient-vitals" class="text-xs text-slate-500 font-medium">Age & Gender</span>
            <span id="consult-patient-blood" class="text-xs text-slate-600 font-semibold">Blood: -</span>
          </div>
          <div class="text-xs text-slate-500 truncate mt-0.5">
            Chief Complaint: <span id="consult-reported-symptoms" class="text-slate-800 font-medium">-</span>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="openPatientDossier(activeConsultPatientId)" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-2xs">
          <i class="fa-solid fa-folder-medical text-slate-500"></i> Dossier
        </button>
        <button type="button" onclick="closeConsultModal()" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center transition">
          <i class="fa-solid fa-xmark text-sm"></i>
        </button>
      </div>
    </div>

    <!-- Main Consultation Form Body -->
    <div class="flex-1 overflow-y-auto p-4 sm:p-6 bg-slate-50/50 space-y-4">
      <form onsubmit="handleConsultationSave(event)" id="consult-form" class="space-y-4">
        
        <!-- COMMENTED OUT: Restored Consultation Notice (if returning from lab)
        <div id="consult-restored-banner" class="hidden p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-rotate-left"></i>
          </div>
          <div class="min-w-0 flex-1">
            <span class="font-bold block" id="restored-banner-title">Patient Returned from Diagnostic Lab</span>
            <span class="text-slate-600 block text-[11px]" id="restored-banner-subtitle">Previous diagnosis loaded. Finalize consultation disposition.</span>
          </div>
        </div>
        -->

        <!-- Consultation Method Switcher Tabs (Manual vs Upload Images) -->
        <div class="bg-white p-1.5 rounded-2xl border border-slate-200 shadow-2xs">
          <div class="flex items-center gap-1">
            <button type="button" id="tab-btn-manual" onclick="switchConsultTab('manual')" class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 bg-slate-900 text-white shadow-xs">
              <i class="fa-solid fa-file-pen text-slate-300"></i>
              <span>Manual Prescription</span>
            </button>
            <button type="button" id="tab-btn-upload" onclick="switchConsultTab('upload')" class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 text-slate-600 hover:text-slate-900 bg-transparent">
              <i class="fa-solid fa-images text-slate-400"></i>
              <span>Upload Images</span>
              <span id="tab-img-counter-badge" class="text-[10px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-mono font-bold border border-slate-200">0/5</span>
            </button>
          </div>
        </div>

        <!-- 1. CLINICAL DIAGNOSIS (Common to both modes) -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs space-y-3">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
              <span class="w-5 h-5 rounded-md bg-slate-800 text-white flex items-center justify-center text-[11px]">1</span>
              <span>Clinical Diagnosis *</span>
            </label>
            <span class="text-[11px] text-slate-400">Search or type diagnosis</span>
          </div>

          <!-- Input row -->
          <div class="flex items-center gap-2">
            <div class="relative flex-1">
              <input type="text" id="custom-diagnosis-input" list="common-diagnoses-list" placeholder="e.g. Viral Fever, Hypertension, Tonsillitis..." class="w-full h-10 px-3 text-xs sm:text-sm font-medium border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-slate-500 transition" onkeydown="if(event.key==='Enter'){event.preventDefault();addCustomDiagnosis();}">
            </div>
            <button type="button" onclick="addCustomDiagnosis()" class="h-10 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition flex items-center gap-1.5 shrink-0">
              <i class="fa-solid fa-plus text-xs"></i> Add
            </button>
          </div>

          <!-- Quick Suggestions -->
          <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
            <span class="text-[11px] text-slate-400 mr-1">Quick:</span>
            <button type="button" onclick="addQuickDiag('Acute Viral Fever')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Viral Fever</button>
            <button type="button" onclick="addQuickDiag('Essential Hypertension')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Hypertension</button>
            <button type="button" onclick="addQuickDiag('Type 2 Diabetes Mellitus')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Diabetes T2</button>
            <button type="button" onclick="addQuickDiag('Acute Tonsillopharyngitis')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Pharyngitis</button>
            <button type="button" onclick="addQuickDiag('Acute Bronchitis')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Bronchitis</button>
            <button type="button" onclick="addQuickDiag('Urinary Tract Infection (UTI)')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ UTI</button>
          </div>

          <!-- Selected Diagnoses Display -->
          <div id="selected-diagnoses-display" class="flex flex-wrap gap-2 min-h-[38px] p-2.5 rounded-xl bg-slate-50 border border-slate-200 items-center"></div>
        </div>

        <!-- 2A. MANUAL PRESCRIPTION MODE CONTAINER -->
        <div id="consult-manual-section" class="space-y-4">
          <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <label class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <span class="w-5 h-5 rounded-md bg-slate-800 text-white flex items-center justify-center text-[11px]">2</span>
                <span>Prescribed Medications</span>
              </label>
              <button type="button" onclick="addMedicineRow()" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold transition flex items-center gap-1.5 shadow-2xs">
                <i class="fa-solid fa-plus text-[10px]"></i> Add Medicine
              </button>
            </div>

            <!-- Quick Add Medications -->
            <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
              <span class="text-[11px] text-slate-400 mr-1">Quick:</span>
              <button type="button" onclick="addQuickMedicine('Paracetamol', '650mg', '1-0-1', '5 Days', 'After meals')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Paracetamol 650</button>
              <button type="button" onclick="addQuickMedicine('Amoxicillin', '500mg', '1-0-1', '5 Days', 'After food')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Amoxicillin 500</button>
              <button type="button" onclick="addQuickMedicine('Pantoprazole', '40mg', '1-0-0', '7 Days', 'Empty stomach (Morning)')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Pantoprazole 40</button>
              <button type="button" onclick="addQuickMedicine('Cetirizine', '10mg', '0-0-1', '3 Days', 'At bedtime')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Cetirizine 10</button>
              <button type="button" onclick="addQuickMedicine('Azithromycin', '500mg', '1-0-0', '3 Days', 'After meals')" class="text-xs font-medium px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">+ Azithromycin 500</button>
            </div>

            <!-- Medicine Rows List Container -->
            <div id="consult-medicines-list" class="space-y-2.5 pt-1">
              <!-- Rendered via JS -->
            </div>
          </div>
        </div>

        <!-- 2B. UPLOAD IMAGES MODE CONTAINER (Camera & Device - Max 5) -->
        <div id="consult-upload-section" class="hidden space-y-4">
          <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
              <label class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <span class="w-5 h-5 rounded-md bg-slate-800 text-white flex items-center justify-center text-[11px]">2</span>
                <span>Prescription & Letterhead Photos</span>
              </label>
              <div class="flex items-center gap-2">
                <span id="consult-img-count-badge" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 border border-slate-200 font-mono">0 / 5 Images</span>
              </div>
            </div>

            <!-- Hidden File Inputs -->
            <input type="file" id="consult-camera-input" accept="image/*" capture="environment" class="hidden" onchange="handleConsultFilesSelected(this, 'camera')">
            <input type="file" id="consult-device-input" accept="image/*" multiple class="hidden" onchange="handleConsultFilesSelected(this, 'device')">

            <!-- 2 Distinct Action Buttons: Camera & Device -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
              <!-- Camera Option -->
              <button type="button" id="btn-capture-camera" onclick="triggerCameraCapture()" class="p-3.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-slate-800 bg-slate-50/50 hover:bg-slate-50 transition flex items-center gap-3 shadow-2xs group cursor-pointer text-left">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center text-base shrink-0 transition border border-blue-100">
                  <i class="fa-solid fa-camera"></i>
                </div>
                <div>
                  <h5 class="text-xs font-bold text-slate-900 group-hover:text-black">Take Photo (Camera)</h5>
                  <p class="text-[11px] text-slate-500">Capture prescription with device camera</p>
                </div>
              </button>

              <!-- Device Option -->
              <button type="button" id="btn-upload-device" onclick="triggerDeviceUpload()" class="p-3.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-slate-800 bg-slate-50/50 hover:bg-slate-50 transition flex items-center gap-3 shadow-2xs group cursor-pointer text-left">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-700 group-hover:bg-purple-600 group-hover:text-white flex items-center justify-center text-base shrink-0 transition border border-purple-100">
                  <i class="fa-solid fa-folder-open"></i>
                </div>
                <div>
                  <h5 class="text-xs font-bold text-slate-900 group-hover:text-black">Upload from Device</h5>
                  <p class="text-[11px] text-slate-500">Browse files / gallery from computer or phone</p>
                </div>
              </button>
            </div>

            <!-- Drag & Drop Zone -->
            <div id="consult-drag-dropzone" 
                 ondragover="handleConsultDragOver(event)" 
                 ondragleave="handleConsultDragLeave(event)" 
                 ondrop="handleConsultDrop(event)"
                 onclick="triggerDeviceUpload()"
                 class="border-2 border-dashed border-slate-200 hover:border-slate-400 bg-slate-50/40 hover:bg-slate-50 rounded-xl p-4 text-center cursor-pointer transition">
              <i class="fa-solid fa-cloud-arrow-up text-slate-400 text-lg mb-1 block"></i>
              <p class="text-xs font-semibold text-slate-700">Drag & drop prescription images here or click to browse</p>
              <p class="text-[10px] text-slate-400 mt-0.5">JPEG, PNG, WEBP, GIF • Up to 5 images max</p>
            </div>

            <!-- Attached Images Preview Gallery (Previews, Names, Types, Sizes, Sources & Remove) -->
            <div id="consult-images-preview-section" class="hidden space-y-2 pt-2 border-t border-slate-100">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                  <i class="fa-solid fa-images text-slate-500"></i> Selected Images Preview:
                </span>
                <span class="text-[11px] text-slate-400">Click image to view full size</span>
              </div>
              <div id="consult-images-preview-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                <!-- Rendered dynamically -->
              </div>
            </div>

            <!-- Previously Saved Images (Loaded from Database `images` table) -->
            <div id="consult-saved-images-section" class="hidden space-y-2 pt-3 border-t border-slate-100">
              <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-box-archive text-slate-500"></i> Previously Saved Prescription Images:
              </span>
              <div id="consult-saved-images-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
            </div>

            <!-- Fallback existing patient files -->
            <div id="consult-existing-files" class="hidden space-y-2 pt-2 border-t border-slate-100">
              <span class="text-[11px] font-bold text-slate-500 block">Existing Files for this Visit:</span>
              <div id="consult-existing-files-list" class="space-y-1.5"></div>
            </div>
          </div>
        </div>

        <!-- 3. DISPOSITION (PATIENT NEXT STEP) -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs space-y-3">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
              <span class="w-5 h-5 rounded-md bg-slate-800 text-white flex items-center justify-center text-[11px]">3</span>
              <span>Next Action (Disposition) *</span>
            </label>
          </div>

          <!-- Completion Disposition: 2 Clean Options (Go Home or To Bed) -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- 1. Go Home (Discharge) -->
            <label id="label-disp-discharge" class="border-2 rounded-xl p-3.5 cursor-pointer transition flex items-center gap-3 border-slate-900 bg-slate-50">
              <input type="radio" name="dispositionOutcome" value="Normal Medicine" checked onchange="handleSimpleDispositionChange('Normal Medicine')" class="accent-slate-900 w-4 h-4">
              <div>
                <span class="text-xs font-bold text-slate-900 block flex items-center gap-1.5"><i class="fa-solid fa-house-chimney text-emerald-600"></i> Go Home</span>
                <span class="text-[10px] text-slate-500 block">Complete visit & discharge patient with medicines</span>
              </div>
            </label>

            <!-- 2. To Bed (Hospital Admission) -->
            <label id="label-disp-admit" class="border-2 rounded-xl p-3.5 cursor-pointer transition flex items-center gap-3 border-slate-200 hover:border-slate-300 bg-white">
              <input type="radio" name="dispositionOutcome" value="OPD" onchange="handleSimpleDispositionChange('OPD')" class="accent-slate-900 w-4 h-4">
              <div>
                <span class="text-xs font-bold text-slate-900 block flex items-center gap-1.5"><i class="fa-solid fa-bed-pulse text-indigo-600"></i> To Bed</span>
                <span class="text-[10px] text-slate-500 block">Admit patient to hospital inpatient bed ward / ICU</span>
              </div>
            </label>
          </div>

          <!-- COMMENTED OUT: Waiting for Reports (Lab / Diagnostic Tests post-consultation hold)
          <div class="hidden">
            <label id="label-disp-reports">
              <input type="radio" name="dispositionOutcome" value="Waiting for Reports" onchange="handleSimpleDispositionChange('Waiting for Reports')" class="accent-slate-900 w-4 h-4">
              <div>
                <span class="text-xs font-bold text-slate-900 block">Lab / Diagnostic Tests</span>
                <span class="text-[10px] text-slate-500 block">Await lab or radiology</span>
              </div>
            </label>
          </div>

          <div id="simple-tests-section" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2">
            <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
              <i class="fa-solid fa-flask text-slate-500"></i> Select Ordered Diagnostic Tests:
            </span>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="Complete Blood Count (CBC)" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">CBC / Blood</span>
              </label>
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="Urine Routine" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">Urine Routine</span>
              </label>
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="Chest X-Ray" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">Chest X-Ray</span>
              </label>
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="USG Abdomen" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">Ultrasound</span>
              </label>
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="Blood Sugar (FBS/PP)" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">Blood Sugar</span>
              </label>
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="12-Lead ECG" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">12-Lead ECG</span>
              </label>
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="Serum Electrolytes" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">Electrolytes</span>
              </label>
              <label class="flex items-center gap-1.5 bg-white p-2 rounded-lg border border-slate-200 cursor-pointer">
                <input type="checkbox" value="Liver Function (LFT)" class="test-checkbox rounded">
                <span class="font-medium text-slate-700">Liver (LFT)</span>
              </label>
            </div>
            <input type="text" id="simple-custom-tests" placeholder="Other tests (e.g. Dengue, CT Brain)..." class="w-full h-9 px-3 text-xs border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-slate-500">
          </div>
          -->

          <!-- Bed Select (when Hospital Admission) -->
          <div id="simple-bed-section" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1.5">
            <label class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
              <i class="fa-solid fa-bed text-slate-500"></i> Assign Hospital Bed *
            </label>
            <select id="simple-bed-select" class="w-full h-10 px-3 text-xs sm:text-sm font-medium border border-slate-300 rounded-xl bg-white focus:outline-none focus:border-slate-500 transition"></select>
          </div>
        </div>

        <!-- 4. DOCTOR NOTES (OPTIONAL) -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-2xs space-y-2">
          <label class="block text-xs font-bold text-slate-700">Doctor's Advice & Notes (Optional)</label>
          <textarea id="consult-doctor-notes" rows="2" placeholder="e.g. Rest for 3 days, drink plenty of fluids, review after 3 days..." class="w-full text-xs font-medium border border-slate-300 rounded-xl p-3 bg-white focus:outline-none focus:border-slate-500 transition resize-none"></textarea>
        </div>

        <!-- Footer Actions -->
        <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-3">
          <button type="button" onclick="closeConsultModal()" class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
            Cancel
          </button>
          
          <button type="submit" id="btn-finalize-consult" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-xs sm:text-sm shadow-xs transition flex items-center gap-2">
            <i class="fa-solid fa-check"></i>
            <span>Save & Complete Consultation</span>
          </button>
        </div>

      </form>
    </div>

  </div>
</div>

<!-- 4A. CONSULTATION METHOD CHOICE POPUP (Manual vs Upload Images) -->
<div id="modal-consult-choice" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
  <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl relative border border-slate-200 my-8">
    <button type="button" onclick="closeConsultChoiceModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 bg-slate-100 hover:bg-slate-200 w-8 h-8 rounded-full flex items-center justify-center transition">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-slate-100">
      <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-800 flex items-center justify-center text-base shrink-0 border border-slate-200">
        <i class="fa-solid fa-stethoscope"></i>
      </div>
      <div>
        <h3 class="text-base font-bold text-slate-900">Doctor Consultation</h3>
        <p class="text-xs text-slate-500">Select how to record this patient's consultation & prescription</p>
      </div>
    </div>

    <!-- Patient Summary -->
    <div class="bg-slate-50 rounded-xl p-3 border border-slate-200 mb-5 flex items-center justify-between gap-3">
      <div class="min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
          <h4 id="choice-patient-name" class="font-bold text-slate-900 text-sm truncate">Patient Name</h4>
          <span id="choice-patient-token" class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-900 text-white font-mono">Token #1</span>
        </div>
        <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
          <span id="choice-patient-mrn" class="font-mono">MRN: -</span>
          <span>•</span>
          <span id="choice-patient-doctor" class="truncate font-medium text-slate-700">Doctor: -</span>
        </div>
      </div>
      <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 shrink-0">Stage 4: In Room</span>
    </div>

    <!-- The 2 Options (Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-5">
      <!-- Option 1: Manual -->
      <button type="button" onclick="selectConsultationMode('manual')" class="group p-4 rounded-2xl border-2 border-slate-200 hover:border-slate-900 bg-white hover:bg-slate-50/70 text-left transition flex flex-col justify-between shadow-xs hover:shadow-md cursor-pointer">
        <div>
          <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-900 flex items-center justify-center text-lg mb-3 group-hover:bg-slate-900 group-hover:text-white transition">
            <i class="fa-solid fa-file-pen"></i>
          </div>
          <h4 class="font-bold text-sm text-slate-900 group-hover:text-black">1. Manually</h4>
          <p class="text-xs text-slate-500 mt-1 leading-relaxed">Type clinical diagnoses, prescribe medications (dosage, frequency, duration, instructions), and add advice.</p>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-800">
          <span>Write Prescription</span>
          <i class="fa-solid fa-arrow-right text-[11px] text-slate-400 group-hover:text-slate-900 group-hover:translate-x-0.5 transition"></i>
        </div>
      </button>

      <!-- Option 2: Upload Images -->
      <button type="button" onclick="selectConsultationMode('upload')" class="group p-4 rounded-2xl border-2 border-slate-200 hover:border-slate-900 bg-white hover:bg-slate-50/70 text-left transition flex flex-col justify-between shadow-xs hover:shadow-md cursor-pointer">
        <div>
          <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-900 flex items-center justify-center text-lg mb-3 group-hover:bg-slate-900 group-hover:text-white transition">
            <i class="fa-solid fa-camera-retro"></i>
          </div>
          <div class="flex items-center gap-1.5">
            <h4 class="font-bold text-sm text-slate-900 group-hover:text-black">2. Upload Images</h4>
            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Max 5</span>
          </div>
          <p class="text-xs text-slate-500 mt-1 leading-relaxed">Capture prescription photo with Camera or upload up to 5 images from Device with live previews & details.</p>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-800">
          <span>Camera & Device</span>
          <i class="fa-solid fa-arrow-right text-[11px] text-slate-400 group-hover:text-slate-900 group-hover:translate-x-0.5 transition"></i>
        </div>
      </button>
    </div>

    <div class="flex justify-end">
      <button type="button" onclick="closeConsultChoiceModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
        Cancel
      </button>
    </div>
  </div>
</div>

<!-- 4B. IMAGE LIGHTBOX PREVIEW MODAL -->
<div id="modal-image-lightbox" class="hidden fixed inset-0 z-60 flex items-center justify-center p-3 sm:p-6 bg-slate-950/80 backdrop-blur-sm">
  <div class="relative max-w-4xl max-h-[90vh] bg-slate-900 rounded-2xl overflow-hidden shadow-2xl flex flex-col border border-slate-700">
    <div class="flex items-center justify-between p-3.5 bg-slate-900 border-b border-slate-800 text-white">
      <div class="flex items-center gap-2 min-w-0">
        <i class="fa-regular fa-image text-slate-400"></i>
        <h4 id="lightbox-title" class="text-xs font-bold truncate">Image Preview</h4>
      </div>
      <button type="button" onclick="closeImageLightbox()" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center text-xs transition">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <div class="flex-1 overflow-auto p-2 flex items-center justify-center bg-black/40">
      <img id="lightbox-img" src="" alt="Full Preview" class="max-w-full max-h-[75vh] object-contain rounded-lg" />
    </div>
  </div>
</div>

<script>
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
    return String(name).replace(/^(Dr\.?\s*)+/i, 'Dr. ');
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
    }, 200);
  }

  function selectQueueFilter(id, value, displayHtml) {
    const el1 = document.getElementById('queue-' + id + '-filter');
    const el2 = document.getElementById('queue-' + (id === 'doc' ? 'doctor' : id) + '-filter');
    if (el1) el1.value = value;
    if (el2) el2.value = value;
    const disp = document.getElementById(id + '-display');
    if (disp) disp.innerHTML = displayHtml;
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
    loadDepartments();
    fetchQueuePipeline();
    fetchBedsForModal();
    fetchAllDirectoryPatients();
    fetchAdvanceAppointments();
    loadHospitalDoctorsForAdvance();
    setupTouchSwipeForLanes();
    setInterval(fetchQueuePipeline, 10000);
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
      sel.innerHTML += `<option value="${p.id}">${p.name} ${p.surname} (${p.id}) - 📞 ${p.phone || 'No phone'}</option>`;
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
          allDiv.className = "px-3 py-2 hover:bg-slate-50 hover:text-slate-900 cursor-pointer text-xs font-semibold text-slate-700 transition";
          allDiv.textContent = "All Doctors";
          allDiv.onclick = () => selectQueueFilter('doc', 'All', 'All Doctors');
          filterDropdown.appendChild(allDiv);

          allHospitalDoctors.forEach(d => {
            const spec = d.categories && d.categories.length ? ' (' + d.categories.join(', ') + ')' : '';
            const optHTML = '<option value="' + d.id + '">' + d.name + spec + '</option>';
            if (sel) sel.innerHTML += optHTML;

            const docDiv = document.createElement('div');
            docDiv.className = "px-3 py-2 hover:bg-slate-50 hover:text-slate-900 cursor-pointer text-xs font-semibold text-slate-700 transition";
            docDiv.textContent = d.name + spec;
            docDiv.onclick = () => selectQueueFilter('doc', d.id, d.name);
            filterDropdown.appendChild(docDiv);
          });
        }
      }
    } catch (e) {}
  }
  
  function setAdvanceDateFilter(mode) {
    advanceFilterMode = mode;
    const dateInput = document.getElementById('adv-custom-date');
    if (mode === 'today') {
      const todayStr = new Date().toISOString().substring(0, 10);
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

    const activeBtnClass = "text-xs px-2.5 py-1.5 rounded-lg transition bg-slate-900 text-white font-bold shadow-xs";
    const inactiveBtnClass = "text-xs px-2.5 py-1.5 rounded-lg transition bg-transparent hover:bg-slate-200/60 text-slate-700 font-semibold";

    if (btnUpcoming) {
      btnUpcoming.className = (advanceFilterMode === 'upcoming') ? activeBtnClass : inactiveBtnClass;
    }
    if (btnToday) {
      btnToday.className = (advanceFilterMode === 'today') ? activeBtnClass : inactiveBtnClass;
    }
    if (dateInput) {
      if (advanceFilterMode === 'custom') {
        dateInput.classList.add('ring-1', 'ring-slate-400', 'border-slate-400');
      } else {
        dateInput.classList.remove('ring-1', 'ring-slate-400', 'border-slate-400');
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
            sumEl.innerHTML = `Showing: <strong class="text-slate-900">Today's Appointments (${advanceCustomDate})</strong>`;
          } else if (advanceFilterMode === 'custom') {
            sumEl.innerHTML = `Showing: <strong class="text-slate-900">Appointments for Date: ${advanceCustomDate}</strong>`;
          } else {
            sumEl.innerHTML = `Showing: <strong class="text-slate-900">All Upcoming Pre-Booked Appointments</strong>`;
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
      container.innerHTML = `<div class="col-span-full text-center py-6 px-4 bg-slate-50 rounded-xl border border-dashed border-slate-200 text-slate-400 text-xs">
        <i class="fa-regular fa-calendar-xmark text-xl text-slate-300 mb-1.5 block"></i>
        <span class="font-medium text-slate-600 block">${emptyText}</span>
      </div>`;
      return;
    }

    advanceAppointments.forEach(a => {
      const isToday = a.date === new Date().toISOString().substring(0, 10);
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
      card.className = "bg-white hover:bg-slate-50/50 rounded-xl p-3.5 border border-slate-200 transition shadow-xs flex flex-col justify-between";
      card.innerHTML = `
        <div>
          <div class="flex items-center justify-between gap-1 mb-2">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${isToday ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700'}">
                ${isToday ? 'Today' : a.date}
              </span>
              <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-slate-50 text-slate-700 border border-slate-200">
                ${apptCode}
              </span>
            </div>
            <span class="text-[10px] font-medium text-slate-600 bg-slate-50 px-2 py-0.5 rounded border border-slate-200">
              <i class="fa-regular fa-clock text-slate-400 mr-1"></i>${a.slot || 'N/A'}
            </span>
          </div>

          <div class="flex items-start justify-between gap-1">
            <div class="cursor-pointer group" onclick="openPatientDossier('${a.patient_id}')" title="Click to view patient dossier">
              <h5 class="font-bold text-slate-900 text-xs leading-tight group-hover:text-blue-600 transition flex items-center gap-1">
                <span>${a.name} ${a.surname}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-slate-400 opacity-0 group-hover:opacity-100 transition"></i>
              </h5>
              <p class="text-[10px] font-mono text-slate-500 mt-0.5">${a.patient_id}</p>
            </div>
            <button type="button" onclick="openPatientDossier('${a.patient_id}')" class="text-[10px] bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold px-2 py-0.5 rounded-lg transition flex items-center gap-1 shadow-2xs shrink-0" title="View Patient Dossier">
              <i class="fa-solid fa-folder-medical text-slate-500"></i> Dossier
            </button>
          </div>

          <div class="mt-2 text-[11px] text-slate-600 bg-slate-50/70 p-2 rounded-lg border border-slate-100 space-y-0.5">
            <div><span class="text-slate-400">Doctor:</span> <strong class="text-slate-800">${a.doctor_name || 'Unassigned'}</strong></div>
            <div class="truncate"><span class="text-slate-400">Reason:</span> ${a.symptoms || 'General Consultation'}</div>
          </div>
        </div>

        <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between gap-1">
          <span class="text-[10px] font-semibold text-slate-500 truncate">${a.status}</span>
          <div class="flex items-center gap-1 shrink-0">
            <button onclick="openEditAppointmentModal('${aStr}')" class="w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center text-[10px] transition shadow-2xs" title="Edit Appointment"><i class="fa-solid fa-pen"></i></button>
            <button onclick="confirmDeleteAppointment(${a.id}, '${escapeJsQueue(a.name)} ${escapeJsQueue(a.surname)}', '${apptCode}')" class="w-6 h-6 rounded-md bg-white border border-slate-200 hover:bg-rose-50 text-rose-600 flex items-center justify-center text-[10px] transition shadow-2xs" title="Cancel Appointment"><i class="fa-solid fa-trash-can"></i></button>
            ${isPreBooked ? `<button onclick="checkInAdvancePatient(${a.id})" class="text-[10px] bg-slate-900 hover:bg-black text-white font-bold px-2.5 py-1 rounded-lg transition shadow-2xs flex items-center gap-1"><i class="fa-solid fa-check"></i> Check-In</button>` : ''}
            ${isCheckedIn ? `<button onclick="undoCheckInToPreBookedById(${a.id})" class="text-[10px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2 py-1 rounded-lg transition shadow-2xs flex items-center gap-1" title="Undo Check-In and revert to Pre-Booked"><i class="fa-solid fa-rotate-left"></i> Undo</button>` : ''}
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
        fetchQueuePipeline();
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
      `Revert <strong>${name}</strong> (${apptCode}) back to <strong>Pre-Booked</strong> status?<br><span class="text-xs text-slate-500 mt-1 block">This will remove the patient from Stage 1 in the live queue.</span>`,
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
            fetchQueuePipeline();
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
      `Revert <strong>${name}</strong> (${apptCode}) back to <strong>Pre-Booked</strong> status?<br><span class="text-xs text-slate-500 mt-1 block">This will update the appointment status back to Pre-Booked.</span>`,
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
            fetchQueuePipeline();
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
    const today = new Date().toISOString().substring(0, 10);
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
      dropdown.innerHTML = '<div class="p-3 text-xs text-slate-500 text-center">No matching patients</div>';
    } else {
      filtered.slice(0, 8).forEach(p => {
        const div = document.createElement('div');
        div.className = "p-2.5 hover:bg-slate-50 cursor-pointer flex justify-between items-center transition";
        div.innerHTML = `
          <div>
            <div class="font-bold text-slate-900 text-xs">${p.name} ${p.surname}</div>
            <div class="text-[10px] text-slate-500 font-mono mt-0.5">${p.id} • ${p.phone || 'No phone'}</div>
          </div>
          <button class="bg-slate-100 hover:bg-slate-200 text-slate-800 px-2.5 py-1 rounded-lg text-[10px] font-bold transition" onclick="openBookingModalFromSearch('${p.id}', '${escapeJsQueue(p.name)}', '${escapeJsQueue(p.surname)}')">Add</button>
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
            dropdown.innerHTML += `<div onclick="selectQueueFilter('dept', '${d.id}', '${safeName}')" class="px-3 py-2 hover:bg-slate-50 hover:text-slate-900 cursor-pointer text-xs font-semibold text-slate-700 transition">${d.name}</div>`;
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
      ? "px-3 py-1.5 rounded-lg bg-white shadow-xs text-slate-900 font-bold transition" 
      : "px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 font-semibold transition";
    document.getElementById('btn-queue-view-table').className = mode === 'table' 
      ? "px-3 py-1.5 rounded-lg bg-white shadow-xs text-slate-900 font-bold transition" 
      : "px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 font-semibold transition";
    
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
      fetchQueuePipeline();
      showToast('Line Status', lineRunning ? 'Queue is now active.' : 'Queue paused.');
    } catch (e) {}
  }

  let selectedQueueDate = new Date().toISOString().split('T')[0];

  function updateRegisterBar(data) {
    const titleEl = document.getElementById('register-date-title');
    const badgeEl = document.getElementById('register-live-indicator');
    const dateInput = document.getElementById('queue-custom-date');
    const btnToday = document.getElementById('btn-reg-today');

    if (dateInput) dateInput.value = data.selected_date;
    if (titleEl) titleEl.innerHTML = `<span>${data.date_display || data.selected_date}</span>`;

    if (data.is_today) {
      if (badgeEl) {
        badgeEl.className = "text-xs px-2.5 py-0.5 rounded-full font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1.5";
        badgeEl.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span><span>Live Today</span>';
      }
      if (btnToday) {
        btnToday.className = "px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs transition shadow-xs flex items-center gap-1 cursor-pointer";
      }
    } else {
      if (badgeEl) {
        badgeEl.className = "text-xs px-2.5 py-0.5 rounded-full font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 flex items-center gap-1.5";
        badgeEl.innerHTML = '<i class="fa-solid fa-calendar text-[11px] text-amber-400"></i><span>Daily Register</span>';
      }
      if (btnToday) {
        btnToday.className = "px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition border border-white/20 flex items-center gap-1 cursor-pointer";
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
      if (tableSummaryEl) {
        tableSummaryEl.innerHTML = `Showing <strong>${data.stats.total || 0}</strong> registered applications for <strong>${data.date_display || data.selected_date}</strong>`;
      }
    }
  }

  function selectQueueToday() {
    selectedQueueDate = new Date().toISOString().split('T')[0];
    fetchQueuePipeline();
  }

  function onQueueDateChange(val) {
    if (!val) return;
    selectedQueueDate = val;
    fetchQueuePipeline();
  }

  function navigateQueueDate(days) {
    const d = new Date(selectedQueueDate);
    d.setDate(d.getDate() + days);
    selectedQueueDate = d.toISOString().split('T')[0];
    fetchQueuePipeline();
  }

  async function fetchQueuePipeline() {
    try {
      const url = `api/queue.php?action=get_queue&date=${encodeURIComponent(selectedQueueDate)}`;
      const res = await fetch(url);
      const data = await res.json();
      if (data.status === 'success') {
        lineRunning = data.lineRunning;
        currentQueue = data.queue;
        updateRegisterBar(data);
        renderQueuePipeline(currentQueue);
      }
    } catch (e) { console.error(e); }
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

  function renderQueuePipeline(queue) {
    const filterDept = document.getElementById('queue-dept-filter') ? document.getElementById('queue-dept-filter').value : 'All';
    const filterDocEl = document.getElementById('queue-doc-filter') || document.getElementById('queue-doctor-filter');
    const filterDoc = filterDocEl ? filterDocEl.value : 'All';
    const btnToggle = document.getElementById('btn-toggle-line');
    const statusPill = document.getElementById('line-status-pill');

    if (statusPill) {
      if (lineRunning) {
        statusPill.className = "text-xs px-2.5 py-1 rounded-full font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-center gap-1.5";
        statusPill.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> Live Line Active';
      } else {
        statusPill.className = "text-xs px-2.5 py-1 rounded-full font-bold bg-amber-50 text-amber-800 border border-amber-200 flex items-center gap-1.5";
        statusPill.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500"></span> Line Idle';
      }
    }
    if (btnToggle) {
      if (lineRunning) {
        btnToggle.className = "bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-xs transition flex items-center gap-2";
        btnToggle.innerHTML = '<i class="fa-solid fa-pause"></i> Pause Line';
      } else {
        btnToggle.className = "bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-xs transition flex items-center gap-2";
        btnToggle.innerHTML = '<i class="fa-solid fa-play"></i> Start Line';
      }
    }

    const filtered = queue.filter(p => (filterDept === 'All' || String(p.dept) === String(filterDept)) && (filterDoc === 'All' || String(p.doctor_id) === String(filterDoc)));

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
      tableSummaryEl.innerHTML = `Showing <strong>${filtered.length}</strong> registered applications for <strong>${escapeHtml(docDisp)}</strong> (${selectedQueueDate})`;
    }

    // Sort strictly by token number ascending
    filtered.sort((a, b) => {
      const tA = (a.token_no && parseInt(a.token_no) > 0) ? parseInt(a.token_no) : 999999;
      const tB = (b.token_no && parseInt(b.token_no) > 0) ? parseInt(b.token_no) : 999999;
      if (tA !== tB) return tA - tB;
      return (a.appointment_id || 0) - (b.appointment_id || 0);
    });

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
      tbody.innerHTML = '';
      if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center text-slate-400 py-12 text-sm font-medium"><i class="fa-solid fa-inbox text-slate-300 text-2xl block mb-2"></i>No patient applications found for this date.</td></tr>`;
        return;
      }
      filtered.forEach(p => {
        const isEmergency = p.type === 'Emergency Case';
        const apptCode = p.appointment_code || ('APP-' + String(p.appointment_id || p.id).padStart(4, '0'));
        const pStr = encodeURIComponent(JSON.stringify(p));
        const isCompleted = (p.stage === 5 || String(p.status).includes('Discharged') || p.status === 'Completed');
        const isPreBooked = (p.stage === 0 || p.status === 'Pre-Booked' || p.status === 'Online-Booked');

        tbody.innerHTML += `
          <tr class="hover:bg-indigo-50/30 transition-colors border-b border-slate-100 ${isEmergency ? 'bg-rose-50/50' : (isCompleted ? 'bg-slate-50/40 opacity-80 hover:opacity-100' : '')}">
            <td class="py-4 px-5 whitespace-nowrap">
              ${p.token_no 
                ? `<span class="inline-flex items-center justify-center bg-gradient-to-r from-slate-950 via-slate-900 to-indigo-950 text-amber-300 text-sm font-black px-3.5 py-1.5 rounded-xl shadow-xs border border-amber-400/30">#${p.token_no}</span>` 
                : `<span class="bg-slate-100 text-slate-500 text-xs font-bold px-3 py-1.5 rounded-xl border border-slate-200">No Token</span>`}
            </td>
            <td class="py-4 px-4 whitespace-nowrap">
              <span class="font-mono text-xs sm:text-sm font-black px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-900 border border-indigo-200 shadow-2xs">${apptCode}</span>
            </td>
            <td class="py-4 px-5">
              <button type="button" onclick="openPatientDossier('${p.id}')" class="font-black text-slate-900 hover:text-indigo-600 text-left transition flex items-center gap-1.5 text-sm sm:text-base group">
                <span>${escapeHtml(p.name)} ${escapeHtml(p.surname)}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-slate-400 group-hover:text-indigo-600"></i>
              </button>
              <div class="text-xs text-slate-500 font-medium flex items-center gap-1.5 flex-wrap mt-1">
                <span class="font-mono font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200/80">${p.id}</span>
                <span>&bull;</span>
                <span class="text-rose-600 font-bold">🩸 ${escapeHtml(p.blood_group || '--')}</span>
                <span>&bull;</span>
                <span>${escapeHtml(p.gender || '--')}</span>
                <span>&bull;</span>
                <span class="font-bold">${p.age ? p.age + 'y' : '--'}</span>
              </div>
            </td>
            <td class="py-4 px-5 whitespace-nowrap">
              <div class="font-extrabold text-sm text-slate-900">${escapeHtml(formatDoctorName(p.doctor))}</div>
              <div class="text-xs text-indigo-600 font-bold mt-0.5">${escapeHtml(p.dept || 'General OPD')}</div>
            </td>
            <td class="py-4 px-4 whitespace-nowrap">
              <div class="font-mono font-black text-slate-900 text-sm">${escapeHtml(p.slot || 'Walk-in')}</div>
              <div class="text-xs text-slate-400 font-mono mt-0.5">${p.date}</div>
            </td>
            <td class="py-4 px-5 truncate max-w-[200px] text-xs font-medium text-slate-700" title="${escapeHtml(p.symptoms || '')}">
              ${escapeHtml(p.symptoms || 'General Consultation')}
            </td>
            <td class="py-4 px-4 whitespace-nowrap">
              ${isCompleted 
                ? `<span class="text-xs font-black px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1.5 w-fit shadow-2xs"><i class="fa-solid fa-circle-check text-emerald-600"></i> Completed</span>` 
                : (isPreBooked 
                    ? `<span class="text-xs font-bold px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200 flex items-center gap-1.5 w-fit shadow-2xs"><i class="fa-solid fa-calendar-check text-indigo-600"></i> Scheduled</span>`
                    : `<span class="text-xs font-black px-3 py-1.5 rounded-xl ${p.stage === 4 ? 'bg-purple-100 text-purple-900 border-purple-300' : 'bg-blue-50 text-blue-900 border-blue-200'} border flex items-center gap-1.5 w-fit shadow-2xs">Stage ${p.stage}: ${escapeHtml(p.status)}</span>`)}
            </td>
            <td class="py-4 px-5 text-right flex items-center justify-end gap-2 flex-wrap">
              <button type="button" onclick="openPatientDossier('${p.id}')" class="text-xs bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold px-3 py-1.5 rounded-xl transition shadow-2xs flex items-center gap-1.5 cursor-pointer" title="View Patient Dossier"><i class="fa-solid fa-folder-medical text-indigo-600"></i> Dossier</button>
              ${isPreBooked ? `<button type="button" onclick="checkInAdvancePatient(${p.appointment_id})" class="text-xs bg-slate-900 hover:bg-black text-white font-black px-3 py-1.5 rounded-xl transition shadow-xs flex items-center gap-1.5 cursor-pointer"><i class="fa-solid fa-check text-emerald-400"></i> Check-In</button>` : ''}
              ${(!isCompleted && !isPreBooked) ? getActionButtonsForCard(p, p.stage) : ''}
              <button type="button" onclick="openEditAppointmentModal('${pStr}')" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-bold px-2.5 py-1.5 rounded-xl transition cursor-pointer" title="Edit Appointment"><i class="fa-solid fa-pen"></i></button>
              <button type="button" onclick="confirmDeleteAppointment(${p.appointment_id}, '${escapeJsQueue(p.name)} ${escapeJsQueue(p.surname)}', '${apptCode}')" class="text-xs bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-200 font-bold px-2.5 py-1.5 rounded-xl transition cursor-pointer" title="Delete Appointment"><i class="fa-solid fa-trash-can"></i></button>
            </td>
          </tr>
        `;
      });
    }
  }

  function renderLane(laneId, list, stageNum) {
    const container = document.getElementById(laneId);
    container.innerHTML = '';

    const ind = document.getElementById(`slider-indicator-stage-${stageNum}`);
    const btnPrev = document.getElementById(`btn-prev-stage-${stageNum}`);
    const btnNext = document.getElementById(`btn-next-stage-${stageNum}`);
    const btnMode = document.getElementById(`btn-mode-stage-${stageNum}`);

    if (list.length === 0) {
      if (ind) ind.classList.add('hidden');
      if (btnPrev) btnPrev.classList.add('hidden');
      if (btnNext) btnNext.classList.add('hidden');
      container.innerHTML = `<div class="text-slate-400 text-xs text-center py-16 flex flex-col items-center justify-center gap-1.5"><i class="fa-solid fa-inbox text-slate-300 text-xl"></i><span>No patients in this stage</span></div>`;
      return;
    }

    const mode = stageModes[stageNum];
    if (btnMode) {
      btnMode.className = mode === 'slider' 
        ? "w-6 h-6 rounded-md bg-slate-900 text-white flex items-center justify-center text-[10px] shadow-2xs transition" 
        : "w-6 h-6 rounded-md bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 flex items-center justify-center text-[10px] shadow-2xs transition";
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
          dot.className = `h-1.5 rounded-full transition-all ${i === currentIdx ? 'w-4 bg-slate-800' : 'w-1.5 bg-slate-300 hover:bg-slate-400'}`;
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
      stackDiv.className = "space-y-3 max-h-[64vh] overflow-y-auto pr-1";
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
    const card = document.createElement('div');
    card.className = isEmergency 
      ? "bg-white rounded-2xl p-4 border-2 border-rose-300 shadow-sm space-y-3 transition hover:shadow-md"
      : "bg-white rounded-2xl p-4 border border-slate-200 shadow-xs space-y-3 transition hover:shadow-sm";

    card.innerHTML = `
      <div class="flex items-start justify-between gap-2">
        <div class="flex items-center gap-1.5 flex-wrap">
          <span class="${p.token_no ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-700'} font-bold text-[11px] px-2.5 py-0.5 rounded-lg shadow-2xs">${p.token_no ? ('#' + p.token_no) : 'No Token'}</span>
          <span class="text-[10px] font-mono font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">${apptCode}</span>
          ${isEmergency 
            ? `<span class="bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[10px] px-2 py-0.5 rounded-md flex items-center gap-1"><i class="fa-solid fa-triangle-exclamation"></i> Emergency</span>` 
            : ''}
        </div>
        <div class="flex items-center gap-1">
          <button onclick="openEditAppointmentModal('${pStr}')" class="w-6 h-6 rounded-md bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center text-[10px] transition border border-slate-200" title="Edit Appointment"><i class="fa-solid fa-pen"></i></button>
          <button onclick="confirmDeleteAppointment(${p.appointment_id}, '${escapeJsQueue(p.name)} ${escapeJsQueue(p.surname)}', '${apptCode}')" class="w-6 h-6 rounded-md bg-slate-50 hover:bg-rose-50 text-slate-400 hover:text-rose-600 flex items-center justify-center text-[10px] transition border border-slate-200" title="Delete Appointment"><i class="fa-solid fa-trash-can"></i></button>
        </div>
      </div>

      <div class="cursor-pointer group" onclick="openPatientDossier('${p.id}')" title="Click to view patient dossier">
        <h4 class="font-bold text-slate-900 text-sm leading-tight group-hover:text-blue-600 transition flex items-center gap-1.5">
          <span>${p.name} ${p.surname}</span>
          <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-slate-400 opacity-0 group-hover:opacity-100 transition"></i>
        </h4>
        <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500 mt-1">
          <span class="font-mono text-[11px] text-slate-600">${p.id}</span>
          <span>•</span>
          <span class="text-[10px] text-slate-600">🩸 ${p.blood_group || 'Unknown'}</span>
          ${p.gender ? `<span>•</span><span class="text-[10px] text-slate-600">${p.gender}</span>` : ''}
          ${p.age ? `<span>•</span><span class="text-[10px] text-slate-600">${p.age}y</span>` : ''}
        </div>
      </div>

      <div class="bg-slate-50 rounded-xl p-2.5 text-[11px] space-y-1 border border-slate-100">
        <div class="text-slate-600 flex items-center gap-1.5"><i class="fa-solid fa-user-doctor text-slate-400 text-xs"></i> <span class="font-semibold text-slate-800">${p.doctor}</span></div>
        <div class="text-slate-600 flex items-start gap-1.5"><i class="fa-solid fa-notes-medical text-slate-400 text-xs mt-0.5"></i> <span class="truncate">${p.symptoms || 'General Consultation'}</span></div>
      </div>

      ${(stageNum === 1 && isFutureOrPrebookedAppointment(p)) ? `
        <div class="bg-slate-100 text-slate-700 text-[10px] font-medium px-2.5 py-1 rounded-lg flex items-center justify-between border border-slate-200">
          <span><i class="fa-regular fa-clock text-slate-400 mr-1"></i> Slot: <strong>${p.slot || 'N/A'}</strong> ${p.date ? '(' + p.date + ')' : ''}</span>
          <span class="text-[9px] font-bold text-slate-500 uppercase">Pre-Booked</span>
        </div>
      ` : ''}

      <!-- Quick Dossier Link -->
      <button type="button" onclick="openPatientDossier('${p.id}')" class="w-full bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold py-1.5 px-3 rounded-xl text-[11px] transition flex items-center justify-center gap-1.5 shadow-2xs">
        <i class="fa-solid fa-folder-medical text-slate-500"></i> View Patient Dossier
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
      html += `<button onclick="undoCheckInToPreBooked('${pStr}')" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold flex items-center gap-1 transition shadow-2xs" title="Undo check-in"><i class="fa-solid fa-rotate-left"></i> Undo</button>`;
      html += `<button onclick="promptQueueStatusMove('${pStr}', 'Available at Hospital', 2, 'Patient arrived at hospital desk.')" class="flex-1 min-w-[110px] px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold flex items-center justify-center gap-1.5 transition shadow-2xs"><i class="fa-solid fa-check"></i> Mark Arrived</button>`;
    } else if (stage === 2) {
      html += `<button onclick="promptQueueStatusMove('${pStr}', 'Checked-In', 1, 'Reverted to checked-in.')" class="w-8 h-8 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center transition shadow-2xs shrink-0" title="Back to Checked-In"><i class="fa-solid fa-rotate-left"></i></button>`;
      html += `<button onclick="attemptMoveToWaiting('${pStr}')" class="flex-1 min-w-[120px] px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition shadow-2xs"><i class="fa-solid fa-couch"></i> Send to Waiting</button>`;
    } else if (stage === 3) {
      html += `<button onclick="promptQueueStatusMove('${pStr}', 'Available at Hospital', 2, 'Reverted to available.')" class="w-8 h-8 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center transition shadow-2xs shrink-0" title="Back to Available"><i class="fa-solid fa-rotate-left"></i></button>`;
      /*
      // COMMENTED OUT: Waiting for Reports actions in Stage 3 (Live line view - patients move directly to Consultation)
      if (p.status === 'Waiting for Reports') {
        html += `<button onclick="promptQueueStatusMove('${pStr}', 'In Consulting Room', 4, 'Lab reports ready. Called into Consulting Room.')" class="flex-1 min-w-[100px] px-2.5 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold flex items-center justify-center gap-1 transition shadow-2xs"><i class="fa-solid fa-flask"></i> Reports Ready</button>`;
        html += `<button onclick="openConsultChoiceModal(${p.appointment_id})" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold flex items-center justify-center gap-1 transition shadow-2xs"><i class="fa-solid fa-stethoscope"></i> Prescribe</button>`;
      } else {
        html += `<button onclick="promptQueueStatusMove('${pStr}', 'In Consulting Room', 4, 'Called into consulting room.')" class="flex-1 min-w-[110px] px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold flex items-center justify-center gap-1.5 transition shadow-2xs"><i class="fa-solid fa-door-open"></i> Call to Room</button>`;
      }
      */
      html += `<button onclick="promptQueueStatusMove('${pStr}', 'In Consulting Room', 4, 'Called into consulting room.')" class="flex-1 min-w-[110px] px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold flex items-center justify-center gap-1.5 transition shadow-2xs"><i class="fa-solid fa-door-open"></i> Call to Room</button>`;
    } else if (stage === 4) {
      html += `<button onclick="promptQueueStatusMove('${pStr}', 'In Waiting Area', 3, 'Reverted to waiting room.')" class="w-8 h-8 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold flex items-center justify-center transition shadow-2xs shrink-0" title="Back to Waiting Lounge"><i class="fa-solid fa-rotate-left"></i></button>`;
      html += `<button onclick="openConsultChoiceModal(${p.appointment_id})" class="flex-1 min-w-[130px] px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold flex items-center justify-center gap-1.5 transition shadow-2xs"><i class="fa-solid fa-stethoscope"></i> Consult & Prescribe</button>`;
    }
    return html;
  }

  function attemptMoveToWaiting(pStr) {
    if (!lineRunning) {
      showToast('Line Idle', 'Please start the Line before admitting patients to waiting area.', 'error');
      return;
    }
    promptQueueStatusMove(pStr, 'In Waiting Area', 3, 'Patient transferred to Waiting Lounge.');
  }

  // --- Confirmation Modal Logic ---
  function promptQueueStatusMove(pStr, new_status, new_stage, event_desc) {
    const p = JSON.parse(decodeURIComponent(pStr));
    const dirPatient = (allDirectoryPatients || []).find(d => d.id === p.id) || {};

    const initials = (((p.name ? p.name.charAt(0) : '') + (p.surname ? p.surname.charAt(0) : '')) || 'P').toUpperCase();
    document.getElementById('confirm-move-avatar').textContent = initials;
    document.getElementById('confirm-move-name').textContent = `${p.name} ${p.surname}`;
    document.getElementById('confirm-move-token').textContent = `Token #${p.token_no || '1'}`;
    
    const isEmergency = p.type === 'Emergency Case';
    const prioBadge = document.getElementById('confirm-move-priority');
    prioBadge.textContent = isEmergency ? 'Emergency' : 'Regular';
    prioBadge.className = isEmergency 
      ? 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200' 
      : 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-200 text-slate-700';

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
    try {
      await fetch('api/queue.php?action=update_status', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(pendingMoveArgs)
      });
      showToast('Queue Updated', `Status changed to ${pendingMoveArgs.status}`);
      closeConfirmMoveModal();
      fetchQueuePipeline();
      fetchAdvanceAppointments();
    } catch (e) {}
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
        tabBtnManual.className = "flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 bg-slate-900 text-white shadow-xs";
        const icon = tabBtnManual.querySelector('i');
        if (icon) icon.className = "fa-solid fa-file-pen text-slate-300";
      }
      if (tabBtnUpload) {
        tabBtnUpload.className = "flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 text-slate-600 hover:text-slate-900 bg-transparent";
        const icon = tabBtnUpload.querySelector('i');
        if (icon) icon.className = "fa-solid fa-images text-slate-400";
      }
    } else {
      if (manualSec) manualSec.classList.add('hidden');
      if (uploadSec) uploadSec.classList.remove('hidden');
      if (tabBtnUpload) {
        tabBtnUpload.className = "flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 bg-slate-900 text-white shadow-xs";
        const icon = tabBtnUpload.querySelector('i');
        if (icon) icon.className = "fa-solid fa-images text-slate-300";
      }
      if (tabBtnManual) {
        tabBtnManual.className = "flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 text-slate-600 hover:text-slate-900 bg-transparent";
        const icon = tabBtnManual.querySelector('i');
        if (icon) icon.className = "fa-solid fa-file-pen text-slate-400";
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
        <div class="p-6 rounded-xl border-2 border-dashed border-slate-200 text-center bg-slate-50/50">
          <i class="fa-solid fa-pills text-slate-300 text-xl mb-1.5 block"></i>
          <p class="text-xs font-bold text-slate-700">No Medications Added</p>
          <p class="text-[11px] text-slate-400 mt-0.5">Click "+ Add Medicine" or click quick suggestions above to prescribe drugs.</p>
        </div>
      `;
      return;
    }

    container.innerHTML = consultMedicinesList.map((m, idx) => `
      <div class="medicine-item-row bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-2">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
            <span class="w-4 h-4 rounded-full bg-slate-800 text-white text-[9px] flex items-center justify-center font-mono">${idx + 1}</span>
            <span>Drug #${idx + 1}</span>
          </span>
          <button type="button" onclick="removeMedicineRow(${idx})" class="w-6 h-6 rounded-md hover:bg-rose-50 text-slate-400 hover:text-rose-600 flex items-center justify-center transition" title="Delete medicine">
            <i class="fa-solid fa-trash-can text-xs"></i>
          </button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
          <div class="sm:col-span-4">
            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Medicine Name *</label>
            <input type="text" list="common-medicines-list" class="med-name w-full h-8 px-2.5 text-xs font-semibold border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-slate-500" placeholder="e.g. Paracetamol 650" value="${escapeHtml(m.name)}">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Dosage</label>
            <input type="text" class="med-dose w-full h-8 px-2.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-slate-500" placeholder="e.g. 1 tab / 500mg" value="${escapeHtml(m.dose)}">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Frequency</label>
            <select class="med-freq w-full h-8 px-2 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-slate-500">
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
            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Duration</label>
            <input type="text" class="med-duration w-full h-8 px-2.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-slate-500" placeholder="e.g. 5 Days" value="${escapeHtml(m.duration)}">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Instructions</label>
            <input type="text" class="med-note w-full h-8 px-2.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:border-slate-500" placeholder="e.g. After food" value="${escapeHtml(m.note)}">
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
    if (zone) zone.classList.add('border-slate-800', 'bg-slate-100');
  }

  function handleConsultDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    const zone = document.getElementById('consult-drag-dropzone');
    if (zone) zone.classList.remove('border-slate-800', 'bg-slate-100');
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
        ? 'text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 font-mono'
        : 'text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 border border-slate-200 font-mono';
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
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 flex items-start gap-2.5 transition hover:shadow-xs group">
          <div class="relative w-16 h-16 rounded-lg overflow-hidden border border-slate-200 shrink-0 bg-slate-200 cursor-pointer" onclick="openImageLightbox('${escapeJsQueue(img.previewUrl)}', '${escapeJsQueue(img.name)}')">
            <img src="${img.previewUrl}" alt="${escapeHtml(img.name)}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs transition">
              <i class="fa-solid fa-magnifying-glass-plus"></i>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-slate-900 truncate" title="${escapeHtml(img.name)}">${escapeHtml(img.name)}</p>
            <div class="flex items-center gap-1.5 flex-wrap mt-1">
              <span class="text-[9px] font-mono font-semibold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 uppercase">${escapeHtml((img.type || 'IMAGE').replace('image/', ''))}</span>
              <span class="text-[9px] font-mono text-slate-500">${img.sizeStr}</span>
              <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded ${img.source === 'camera' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-purple-50 text-purple-700 border border-purple-200'}">${img.source === 'camera' ? '📷 Camera' : '📁 Device'}</span>
            </div>
          </div>
          <button type="button" onclick="removeConsultImage(${idx})" class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition shrink-0" title="Delete image">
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
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 flex items-start gap-2.5 transition hover:shadow-xs group">
          <div class="relative w-16 h-16 rounded-lg overflow-hidden border border-slate-200 shrink-0 bg-slate-200 cursor-pointer" onclick="openImageLightbox('${escapeJsQueue(viewUrl)}', '${escapeJsQueue(img.image_name)}')">
            <img src="${viewUrl}" alt="${escapeHtml(img.image_name)}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white text-xs transition">
              <i class="fa-solid fa-magnifying-glass-plus"></i>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-slate-900 truncate" title="${escapeHtml(img.image_name)}">${escapeHtml(img.image_name)}</p>
            <div class="flex items-center gap-1.5 flex-wrap mt-1">
              <span class="text-[9px] font-mono font-semibold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">${escapeHtml((img.image_type || img.type || 'IMAGE').replace('image/', ''))}</span>
              ${sizeStr ? `<span class="text-[9px] font-mono text-slate-500">${sizeStr}</span>` : ''}
              <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-slate-200 text-slate-700">${img.source === 'camera' ? '📷 Camera' : '📁 Device'}</span>
            </div>
            <div class="mt-1">
              <a href="${viewUrl}" target="_blank" class="text-[10px] text-slate-700 font-bold hover:underline inline-flex items-center gap-1">
                <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i> View Full
              </a>
            </div>
          </div>
          <button type="button" onclick="deleteSavedImage(${img.id})" class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition shrink-0" title="Delete from server">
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
    document.getElementById('consult-patient-vitals').textContent = [ageVal, genderVal].filter(Boolean).join(' • ') || 'Age/Gender not recorded';
    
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
          <div class="flex items-center justify-between p-2 rounded-lg bg-slate-100 border border-slate-200 text-xs">
            <span class="font-medium text-slate-800 truncate">${escapeHtml(f.title || 'Attachment')} (${f.file_date})</span>
            <a href="${f.file_path}" target="_blank" class="text-slate-900 font-bold hover:underline flex items-center gap-1">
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
      // Prompt user or allow proceeding with diagnosis only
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

    /*
    // COMMENTED OUT: Waiting for Reports (Patient leaves live line on completion - Go Home or To Bed)
    if (disposition === 'Waiting for Reports') {
      const selected = [];
      document.querySelectorAll('.test-checkbox:checked').forEach(cb => selected.push(cb.value));
      const custom = (document.getElementById('simple-custom-tests')?.value || '').trim();
      if (custom) selected.push(custom);
      formData.append('tests_ordered', selected.join(', '));
    }
    */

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
        fetchQueuePipeline();
        const msg = disposition === 'Normal Medicine'
          ? 'Patient consultation completed — Discharged to Go Home.'
          : `Patient consultation completed — Admitted to Bed [${bed_number}].`;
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
      { id: 'label-disp-discharge', radioVal: 'Normal Medicine', activeClass: 'border-slate-900 bg-slate-50' },
      /* { id: 'label-disp-reports', radioVal: 'Waiting for Reports', activeClass: 'border-slate-900 bg-slate-50' }, */
      { id: 'label-disp-admit', radioVal: 'OPD', activeClass: 'border-slate-900 bg-slate-50' }
    ];

    cards.forEach(c => {
      const el = document.getElementById(c.id);
      if (el) {
        el.className = "border-2 rounded-xl p-3.5 cursor-pointer transition flex items-center gap-3 bg-white border-slate-200 hover:border-slate-300";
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

    /*
    // COMMENTED OUT: Waiting for Reports / Tests Section
    const testSection = document.getElementById('simple-tests-section');
    if (disposition === 'Waiting for Reports') {
      if (testSection) testSection.classList.remove('hidden');
      if (bedSection) bedSection.classList.add('hidden');
    } else ...
    */

    if (disposition === 'OPD' || disposition === 'ICU') {
      if (bedSection) bedSection.classList.remove('hidden');

      const avail = allBeds.filter(b => b.status === 'Available');
      if (bedSelect) {
        bedSelect.innerHTML = avail.length === 0 ? '<option value="">No beds currently available!</option>' : '';
        avail.forEach(b => {
          bedSelect.innerHTML += `<option value="${b.bed_number}">${b.bed_number} — ${b.type} (${b.wing || 'General'})</option>`;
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
      display.innerHTML = '<span class="text-xs text-slate-400 italic">No diagnoses added yet. Type or click quick suggestions above.</span>';
      return;
    }
    display.innerHTML = Array.from(selectedDiagnoses).map(d => `
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">
        <span>${escapeHtml(d)}</span>
        <button type="button" onclick="removeDiagnosis('${escapeJsQueue(d)}')" class="hover:text-rose-600 transition">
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
    document.getElementById('edit-app-date').value = p.date || new Date().toISOString().substring(0, 10);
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
        fetchQueuePipeline();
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
        fetchQueuePipeline();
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

<?php include 'includes/booking_modal.php'; ?>
<?php include 'includes/book_popup.php'; ?>
<?php include 'includes/dossier_modal.php'; ?>
<?php include 'includes/footer.php'; ?>
