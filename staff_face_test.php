<?php
require_once 'auth.php';
require_once 'db.php';

$hospital_id = (int)($_SESSION['hospital_id'] ?? 1);

// Initial summary queries
$totalStaffQuery = $conn->query("SELECT COUNT(*) AS total FROM staff WHERE hospital_id = $hospital_id");
$totalStaff = $totalStaffQuery ? (int)$totalStaffQuery->fetch_assoc()['total'] : 0;

$registeredFacesQuery = $conn->query("SELECT COUNT(*) AS reg FROM staff WHERE hospital_id = $hospital_id AND face_descriptor IS NOT NULL AND TRIM(face_descriptor) != '' AND face_descriptor != 'null'");
$registeredFaces = $registeredFacesQuery ? (int)$registeredFacesQuery->fetch_assoc()['reg'] : 0;

$pendingFaces = max(0, $totalStaff - $registeredFaces);

include 'includes/header.php';
?>

<div class="space-y-5 sm:space-y-6 max-w-7xl mx-auto pb-12 font-sans">

  <!-- ================= TOP ARCHITECTURAL HEADER ================= -->
  <section data-cp-enter class="cp-card p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center gap-3.5 min-w-0">
      <div class="w-12 h-12 rounded-xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-xl font-bold shrink-0">
        <i class="fa-solid fa-face-viewfinder"></i>
      </div>
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-[#182026]">Staff Face Recognition Lab</h1>
          <span class="cp-pill text-[10px] uppercase tracking-wider bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
            AI Biometric Suite
          </span>
        </div>
        <p class="text-[#4B5563] text-xs sm:text-sm font-medium mt-1">
          Register staff facial biometric profiles and test real-time camera recognition with 3D anti-spoofing and voice announcements.
        </p>
      </div>
    </div>

    <!-- Right Quick Actions -->
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
      <a href="staff.php" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Back to Staff Roster</span>
      </a>
      <a href="selfie_attendance.php" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
        <i class="fa-solid fa-camera"></i>
        <span>Selfie Attendance</span>
      </a>
    </div>
  </section>

  <!-- ================= METRICS & STATS BAR ================= -->
  <section data-cp-enter class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <div class="cp-card cp-card-interactive p-4 flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-users"></i>
      </div>
      <div class="min-w-0">
        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Total Staff</div>
        <div class="text-xl sm:text-2xl font-extrabold text-[#182026] cp-num" id="stat-total-staff"><?= $totalStaff ?></div>
      </div>
    </div>

    <div class="cp-card cp-card-interactive p-4 flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-face-smile"></i>
      </div>
      <div class="min-w-0">
        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Faces Registered</div>
        <div class="text-xl sm:text-2xl font-extrabold text-[#0F6B58] cp-num" id="stat-registered-faces"><?= $registeredFaces ?></div>
      </div>
    </div>

    <div class="cp-card cp-card-interactive p-4 flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-user-clock"></i>
      </div>
      <div class="min-w-0">
        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Pending Faces</div>
        <div class="text-xl sm:text-2xl font-extrabold text-[#B45309] cp-num" id="stat-pending-faces"><?= $pendingFaces ?></div>
      </div>
    </div>

    <div class="cp-card cp-card-interactive p-4 flex items-center gap-3.5">
      <div id="model-status-icon" class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-microchip"></i>
      </div>
      <div class="min-w-0">
        <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">AI Model Engine</div>
        <div id="model-status-text" class="text-xs sm:text-sm font-extrabold text-[#A8432A] truncate">Initializing Weights...</div>
      </div>
    </div>
  </section>

  <!-- ================= TABS NAVIGATION ================= -->
  <nav aria-label="Biometric Lab Modes" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
    <div class="bg-[#FAF7F2] p-1 rounded-2xl border border-[#E2D9CC] inline-flex items-center gap-1 shrink-0">
      <button type="button" id="tab-btn-register" onclick="switchLabTab('register')" class="min-h-[44px] px-4 py-2 rounded-xl font-extrabold text-xs sm:text-sm flex items-center gap-2 transition bg-[#182026] text-white cursor-pointer">
        <i class="fa-solid fa-id-badge"></i>
        <span>1. Register Staff Face</span>
      </button>
      <button type="button" id="tab-btn-scanner" onclick="switchLabTab('scanner')" class="min-h-[44px] px-4 py-2 rounded-xl font-bold text-xs sm:text-sm flex items-center gap-2 transition text-[#4B5563] hover:text-[#182026] hover:bg-white/70 cursor-pointer">
        <i class="fa-solid fa-camera-rotate"></i>
        <span>2. Live Scanner &amp; Recognition Test</span>
      </button>
      <button type="button" id="tab-btn-roster" onclick="switchLabTab('roster')" class="min-h-[44px] px-4 py-2 rounded-xl font-bold text-xs sm:text-sm flex items-center gap-2 transition text-[#4B5563] hover:text-[#182026] hover:bg-white/70 cursor-pointer">
        <i class="fa-solid fa-table-list"></i>
        <span>3. Registered Staff Directory</span>
      </button>
    </div>
  </nav>

  <!-- ================= TAB 1: REGISTER STAFF FACE ================= -->
  <div id="tab-content-register" class="space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">

      <!-- Left Panel: Staff Selection & Details -->
      <div class="lg:col-span-5 space-y-5">
        <div class="cp-card p-5">
          <h2 class="text-sm font-extrabold text-[#182026] uppercase tracking-wider mb-3.5 flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-[#182026] text-white flex items-center justify-center text-xs cp-num">1</span>
            <span>Select Staff Member</span>
          </h2>

          <div class="space-y-3">
            <div class="relative">
              <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
              <input type="text" id="reg-staff-search" oninput="filterStaffSelect()" placeholder="Search staff by name or code..." class="cp-input !pl-9 !text-xs font-semibold">
            </div>

            <div>
              <label for="reg-staff-select" class="block text-[11px] font-bold text-[#5C6470] uppercase tracking-wider mb-1.5">Staff Roster Dropdown</label>
              <select id="reg-staff-select" onchange="onStaffSelected(this.value)" class="cp-input !text-xs sm:!text-sm font-bold text-[#182026]">
                <option value="">Choose a Staff Member</option>
              </select>
            </div>
          </div>

          <!-- Staff Detail Card -->
          <div id="reg-staff-card" class="mt-5 p-4 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hidden transition-all">
            <div class="flex items-start gap-3.5">
              <img id="reg-staff-avatar" src="" alt="Staff Avatar" class="w-16 h-16 rounded-xl object-cover border border-[#CBBFA9] bg-white shrink-0">
              <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                  <h3 id="reg-staff-name" class="text-base font-extrabold text-[#182026] truncate">Staff Name</h3>
                  <span id="reg-staff-badge" class="cp-pill text-[10px]">Status</span>
                </div>
                <div class="text-xs text-[#5C6470] cp-mono cp-num mt-0.5" id="reg-staff-code">--</div>
                <div class="text-xs font-bold text-[#4B5563] mt-1" id="reg-staff-role">Role &bull; Department</div>
                <div class="text-[11px] text-[#5C6470] cp-num mt-0.5" id="reg-staff-shift">Shift: Regular</div>
              </div>
            </div>

            <div class="mt-4 pt-3 border-t border-[#E2D9CC] flex items-center justify-between gap-2 flex-wrap">
              <div id="reg-face-status-indicator" class="text-xs font-bold text-[#B45309] flex items-center gap-1.5">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>No face registered</span>
              </div>
              <button type="button" id="btn-delete-face" onclick="deleteFaceForSelectedStaff()" class="hidden min-h-[36px] px-2.5 py-1 rounded-lg bg-[#FEE2E2] hover:bg-[#FECACA] border border-[#FCA5A5] text-xs text-[#C81E1E] font-bold transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-trash-can"></i>
                <span>Remove Face</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Registration Guidelines Card -->
        <div class="cp-card !bg-[#FAF7F2] p-4 text-xs text-[#4B5563] space-y-2">
          <div class="font-extrabold flex items-center gap-2 text-[#182026]">
            <i class="fa-solid fa-circle-info text-[#A8432A]"></i>
            <span>Enrollment Quality Guidelines</span>
          </div>
          <ul class="list-disc pl-5 space-y-1 text-[#4B5563] text-[11px] font-medium">
            <li>Position directly facing the webcam under bright, even ambient lighting.</li>
            <li>Keep a neutral expression and ensure glasses or headwear stay consistent.</li>
            <li>Wait for the Pine detection frame and checkmark before clicking Capture.</li>
            <li>A 128-dimensional biometric vector is computed locally and saved to hospital records.</li>
          </ul>
        </div>
      </div>

      <!-- Right Panel: Camera Viewport & Capture -->
      <div class="lg:col-span-7">
        <div class="cp-card p-5 flex flex-col h-full">
          <div class="flex items-center justify-between gap-2 mb-3.5 flex-wrap">
            <h2 class="text-sm font-extrabold text-[#182026] uppercase tracking-wider flex items-center gap-2">
              <span class="w-6 h-6 rounded-lg bg-[#A8432A] text-white flex items-center justify-center text-xs cp-num">2</span>
              <span>Webcam Capture &amp; Facial Embedding</span>
            </h2>
            <div class="flex items-center gap-2">
              <button type="button" onclick="toggleRegisterCamera()" id="btn-toggle-reg-cam" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
                <i class="fa-solid fa-video text-[#A8432A]"></i>
                <span id="txt-reg-cam-btn">Start Camera</span>
              </button>
            </div>
          </div>

          <!-- Video Viewport Frame -->
          <div class="relative w-full aspect-video sm:aspect-[4/3] bg-[#182026] rounded-2xl overflow-hidden flex items-center justify-center border border-[#CBBFA9]">
            <video id="reg-video" class="w-full h-full object-cover" playsinline muted autoplay></video>
            <canvas id="reg-canvas" class="absolute inset-0 w-full h-full pointer-events-none"></canvas>

            <!-- Guide Reticle Overlay -->
            <div id="reg-reticle" class="absolute inset-0 pointer-events-none flex items-center justify-center">
              <div class="w-48 h-60 sm:w-60 sm:h-72 border-2 border-dashed border-white/40 rounded-[50px] transition-colors duration-200"></div>
            </div>

            <!-- In-Video Status Pill -->
            <div class="absolute bottom-4 left-0 right-0 text-center pointer-events-none px-4 z-10">
              <span id="reg-feedback-badge" class="bg-[#182026]/90 text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-2 border border-white/20 shadow-md">
                <i class="fa-solid fa-camera text-[#F2C9BE]"></i>
                <span id="reg-feedback-text">Camera Off</span>
              </span>
            </div>

            <!-- Camera Idle Placeholder -->
            <div id="reg-cam-placeholder" class="absolute inset-0 bg-[#182026] flex flex-col items-center justify-center text-[#E2D9CC] p-6 text-center">
              <div class="w-16 h-16 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center text-2xl text-[#F2C9BE] mb-3">
                <i class="fa-solid fa-camera"></i>
              </div>
              <h3 class="text-sm sm:text-base font-extrabold text-white">Camera Feed Stopped</h3>
              <p class="text-xs text-[#CBBFA9] mt-1 max-w-xs">Select a staff member from the left panel and click Start Camera Feed to enroll biometrics.</p>
              <button type="button" onclick="toggleRegisterCamera()" class="cp-btn cp-btn-primary !min-h-[44px] mt-4 !text-xs">
                <i class="fa-solid fa-play"></i>
                <span>Start Camera Feed</span>
              </button>
            </div>
          </div>

          <!-- Bottom Action Buttons -->
          <div class="mt-4 pt-4 border-t border-[#E2D9CC] flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-[#5C6470] font-semibold flex items-center gap-2">
              <i class="fa-solid fa-shield-halved text-[#0F6B58]"></i>
              <span>Biometric 128-D vector extracted locally in browser</span>
            </div>

            <button type="button" id="btn-capture-save" onclick="captureAndRegisterFace()" disabled class="cp-btn w-full sm:w-auto !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed !text-xs sm:!text-sm">
              <i class="fa-solid fa-floppy-disk"></i>
              <span id="btn-capture-save-text">Capture &amp; Save Face</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ================= TAB 2: LIVE SCANNER & ALL-DAY ATTENDANCE KIOSK ================= -->
  <div id="tab-content-scanner" class="space-y-5 hidden">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">

      <!-- Left Column: Real-time Camera Scanner & Kiosk Viewport -->
      <div class="lg:col-span-7 space-y-4">
        <div class="cp-card p-5">
          <!-- Terminal Header Bar -->
          <div class="flex items-center justify-between mb-3.5 flex-wrap gap-3 pb-3.5 border-b border-[#E2D9CC]">
            <div class="flex items-center gap-3">
              <div class="w-3 h-3 rounded-full bg-[#0F6B58] shrink-0"></div>
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="text-sm font-extrabold text-[#182026] uppercase tracking-wider">All-Day Face Attendance Terminal</h2>
                  <span class="cp-pill text-[10px] uppercase tracking-wider bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">
                    Live Auto-Punch
                  </span>
                </div>
                <div class="text-[11px] font-bold text-[#5C6470] mt-0.5 flex items-center gap-2">
                  <span id="kiosk-live-clock" class="text-[#A8432A] cp-mono cp-num font-bold text-xs">--:--:--</span>
                  <span class="text-[#CBBFA9]">&bull;</span>
                  <span id="kiosk-live-date" class="text-[#4B5563] cp-num"><?= date('l, d M Y') ?></span>
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <!-- Reset Today's Test Data -->
              <button type="button" onclick="resetTodayAttendanceForTesting()" class="cp-btn !min-h-[44px] !py-1.5 !px-3 !text-xs bg-[#FEF3C7] hover:bg-[#FDE68A] text-[#78350F] border-[#FCD34D]" title="Reset today's face punch records to test fresh">
                <i class="fa-solid fa-arrows-rotate text-[#B45309]"></i>
                <span>Reset Today (Test)</span>
              </button>

              <!-- Anti-Spoofing Liveness Toggle -->
              <label class="min-h-[44px] flex items-center gap-1.5 cursor-pointer bg-[#FAF7F2] border border-[#E2D9CC] px-3 py-1.5 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#F2ECE1] transition select-none" title="Prevent attendance via printed photo or phone screen (Requires live human presence)">
                <input type="checkbox" id="chk-scanner-antispoof" checked class="rounded accent-[#0F6B58]">
                <i class="fa-solid fa-shield-halved text-[#0F6B58]"></i>
                <span>Anti-Spoof</span>
              </label>

              <!-- Auto-Punch Toggle -->
              <label class="min-h-[44px] flex items-center gap-1.5 cursor-pointer bg-[#FAF7F2] border border-[#E2D9CC] px-3 py-1.5 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#F2ECE1] transition select-none" title="Automatically record attendance as soon as face & liveness is verified">
                <input type="checkbox" id="chk-scanner-autopunch" checked class="rounded accent-[#A8432A]">
                <i class="fa-solid fa-bolt text-[#B45309]"></i>
                <span>Auto-Punch</span>
              </label>

              <!-- Voice Toggle -->
              <label class="min-h-[44px] flex items-center gap-1.5 cursor-pointer bg-[#FAF7F2] border border-[#E2D9CC] px-3 py-1.5 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#F2ECE1] transition select-none">
                <input type="checkbox" id="chk-scanner-voice" checked class="rounded accent-[#182026]">
                <i class="fa-solid fa-volume-high text-[#182026]"></i>
                <span>Voice</span>
              </label>

              <!-- Scanner Toggle Button -->
              <button type="button" onclick="toggleScannerCamera()" id="btn-toggle-scan-cam" class="cp-btn cp-btn-ink !min-h-[44px] !text-xs">
                <i class="fa-solid fa-video"></i>
                <span id="txt-scan-cam-btn">Start All-Day Scanner</span>
              </button>
            </div>
          </div>

          <!-- Video Viewport Frame -->
          <div class="relative w-full aspect-video sm:aspect-[4/3] bg-[#182026] rounded-2xl overflow-hidden flex items-center justify-center border border-[#CBBFA9]">
            <video id="scan-video" class="w-full h-full object-cover" playsinline muted autoplay></video>
            <canvas id="scan-canvas" class="absolute inset-0 w-full h-full pointer-events-none"></canvas>

            <!-- Liveness & Anti-Spoof In-Video HUD Badge (Top-Left) -->
            <div class="absolute top-4 left-4 z-20 pointer-events-none">
              <span id="scan-liveness-pill" class="bg-[#182026]/90 text-white text-[11px] font-bold px-3 py-1 rounded-full inline-flex items-center gap-1.5 border border-white/20 shadow-md">
                <i class="fa-solid fa-shield-halved text-[#A7DFD2]"></i>
                <span id="scan-liveness-text">Anti-Spoof Active</span>
              </span>
            </div>

            <!-- In-Video Overlay Status (Bottom) -->
            <div class="absolute bottom-4 left-0 right-0 text-center pointer-events-none px-4 z-10">
              <span id="scan-status-badge" class="bg-[#182026]/90 text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-white/20">
                <i class="fa-solid fa-camera text-[#F2C9BE]"></i>
                <span id="scan-status-text">Scanner Inactive</span>
              </span>
            </div>

            <!-- Scanner Stopped Placeholder -->
            <div id="scan-placeholder" class="absolute inset-0 bg-[#182026] flex flex-col items-center justify-center text-[#E2D9CC] p-6 text-center">
              <div class="w-16 h-16 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center text-2xl text-[#A7DFD2] mb-3">
                <i class="fa-solid fa-face-viewfinder"></i>
              </div>
              <h3 class="text-base font-extrabold text-white">Attendance Terminal Ready</h3>
              <p class="text-xs text-[#CBBFA9] mt-1 max-w-sm">Click below to start camera. Leave this terminal running all day so staff members can look into the camera, blink naturally, and have attendance logged automatically.</p>
              <button type="button" onclick="toggleScannerCamera()" class="cp-btn cp-btn-primary !min-h-[44px] mt-4 !text-xs">
                <i class="fa-solid fa-play"></i>
                <span>Start All-Day Terminal</span>
              </button>
            </div>
          </div>

          <div class="mt-3.5 flex items-center justify-between text-[11px] text-[#5C6470] font-semibold flex-wrap gap-2">
            <span id="scan-registered-count-label" class="cp-num"><i class="fa-solid fa-database text-[#A8432A] mr-1"></i> Loaded faces: 0</span>
            <div class="flex items-center gap-3">
              <span class="text-[#0F6B58] font-bold"><i class="fa-solid fa-shield-halved mr-1"></i> Anti-Photocopy Active</span>
              <span class="text-[#182026] font-bold"><i class="fa-solid fa-bullhorn text-[#A8432A] mr-1"></i> TTS Voice Active</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Recognition Result & Today's Live Attendance Feed -->
      <div class="lg:col-span-5 space-y-4">

        <!-- Live Terminal Status Card -->
        <div class="cp-card p-5 transition-all duration-200">
          <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC]">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Terminal Attendance Status</h3>
            <span id="match-status-pill" class="cp-pill text-[10px] uppercase tracking-wider bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]">
              Awaiting Staff Face
            </span>
          </div>

          <!-- 1. EMPTY / IDLE STATE -->
          <div id="res-empty-state" class="py-10 text-center">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-2xl mb-3">
              <i class="fa-solid fa-clock"></i>
            </div>
            <h4 class="text-base font-extrabold text-[#182026]">Ready for Staff Attendance</h4>
            <p class="text-xs text-[#4B5563] mt-1 max-w-xs mx-auto">Stand in front of the camera and blink naturally. The AI verifies 3D live depth and logs attendance.</p>
            <div class="mt-4 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-xs font-bold">
              <i class="fa-solid fa-eye text-[#0F6B58]"></i>
              <span>Anti-Spoofing: Natural Eye Blink Required</span>
            </div>
          </div>

          <!-- 2. SUCCESS STATE: FIRST TIME CHECK-IN TODAY -->
          <div id="res-success-card" class="mt-4 space-y-4 hidden transition-all">
            <div class="p-4 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2]">
              <div class="flex items-start gap-4">
                <img id="succ-avatar" src="" alt="Staff Avatar" class="w-20 h-20 rounded-xl object-cover border-2 border-[#0F6B58] bg-white shrink-0">
                <div class="min-w-0 flex-1">
                  <div class="cp-pill text-[10px] uppercase tracking-wider bg-[#0F6B58] text-white">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Attendance Marked</span>
                  </div>
                  <h3 id="succ-name" class="text-xl font-extrabold text-[#182026] truncate mt-1.5">Staff Full Name</h3>
                  <div class="text-xs font-bold text-[#4B5563] cp-mono cp-num" id="succ-code">--</div>
                  <div class="text-xs font-semibold text-[#4B5563]" id="succ-role">Nurse &bull; Emergency</div>
                </div>
              </div>

              <!-- Time & Status Banner -->
              <div class="mt-4 p-3 bg-white rounded-xl border border-[#A7DFD2] flex items-center justify-between">
                <div>
                  <div class="text-[10px] font-bold text-[#5C6470] uppercase tracking-wider">Punch Time</div>
                  <div class="text-base font-extrabold text-[#182026] cp-mono cp-num" id="succ-time">09:15 AM</div>
                </div>
                <div class="text-right">
                  <div class="text-[10px] font-bold text-[#5C6470] uppercase tracking-wider">Status</div>
                  <span id="succ-status" class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">
                    Present
                  </span>
                </div>
              </div>

              <!-- Liveness & Match metrics -->
              <div class="mt-3 flex items-center justify-between text-[11px] font-bold text-[#0F6B58] bg-white/80 border border-[#A7DFD2] p-2.5 rounded-xl">
                <span><i class="fa-solid fa-shield-halved mr-1"></i> Live Human Verified (Blink OK)</span>
                <span id="succ-confidence" class="cp-mono cp-num">98% Match</span>
              </div>
            </div>
          </div>

          <!-- 3. ALREADY MARKED TODAY STATE -->
          <div id="res-already-card" class="mt-4 space-y-4 hidden transition-all">
            <div class="p-4 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D]">
              <div class="flex items-start gap-4">
                <img id="alr-avatar" src="" alt="Staff Avatar" class="w-18 h-18 rounded-xl object-cover border-2 border-[#B45309] bg-white shrink-0" style="width:4.5rem;height:4.5rem;">
                <div class="min-w-0 flex-1">
                  <div class="cp-pill text-[10px] uppercase tracking-wider bg-[#B45309] text-white">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Already Marked Today</span>
                  </div>
                  <h3 id="alr-name" class="text-lg font-extrabold text-[#182026] truncate mt-1.5">Staff Full Name</h3>
                  <div class="text-xs font-bold text-[#78350F] cp-mono cp-num" id="alr-code">--</div>
                  <div class="text-xs font-semibold text-[#78350F]" id="alr-role">Role &bull; Department</div>
                </div>
              </div>

              <!-- Notice Box -->
              <div class="mt-3 p-3 bg-white rounded-xl border border-[#FCD34D]">
                <div class="flex items-center justify-between text-xs font-bold">
                  <span class="text-[#5C6470]">First Punch Today:</span>
                  <span class="text-[#B45309] font-extrabold text-sm cp-mono cp-num" id="alr-time">09:05 AM</span>
                </div>
                <div class="flex items-center justify-between text-xs font-bold mt-1">
                  <span class="text-[#5C6470]">Attendance Status:</span>
                  <span class="text-[#0F6B58] font-bold" id="alr-status">Present</span>
                </div>
                <div class="text-[11px] text-[#78350F] mt-2 font-medium bg-[#FEF3C7] p-2 rounded-lg border border-[#FCD34D]">
                  <i class="fa-solid fa-check-double mr-1"></i> Today's attendance is already recorded. No duplicate punch needed.
                </div>
              </div>
            </div>
          </div>

          <!-- 4. ANTI-SPOOFING REJECTED (PHONE / SCREEN / PHOTO DETECTED) -->
          <div id="res-spoof-card" class="mt-4 p-5 rounded-2xl bg-[#FEE2E2] border border-[#FCA5A5] text-center space-y-3 hidden transition-all">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-white border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-2xl">
              <i class="fa-solid fa-mobile-screen-button"></i>
            </div>
            <div>
              <div class="cp-pill text-[10px] uppercase tracking-wider bg-[#C81E1E] text-white">
                3D Anti-Spoof Shield
              </div>
              <h4 class="text-base font-extrabold text-[#991B1B] mt-2">2D Phone Screen or Flat Photo Detected</h4>
              <p class="text-xs text-[#7F1D1D] mt-1 leading-relaxed">
                Attendance was <strong>blocked</strong> because the camera detected a flat 2D plane with zero 3D facial depth.
                <br><span class="font-bold underline">A living person with natural 3D depth</span> must stand before the camera.
              </p>
            </div>
          </div>

          <!-- 5. UNRECOGNIZED PERSON STATE -->
          <div id="res-unknown-card" class="mt-4 p-5 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] text-center space-y-3 hidden">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-white border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-xl">
              <i class="fa-solid fa-user-xmark"></i>
            </div>
            <div>
              <h4 class="text-sm font-extrabold text-[#182026]">Face Not Registered</h4>
              <p class="text-xs text-[#4B5563] mt-1">This face is not enrolled in the hospital biometric database. Register this staff member in Tab 1 first.</p>
            </div>
            <button type="button" onclick="switchLabTab('register')" class="cp-btn cp-btn-ink !min-h-[44px] !text-xs">
              Go to Face Enrollment
            </button>
          </div>
        </div>

        <!-- Today's Live Attendance Feed -->
        <div class="cp-card p-5">
          <div class="flex items-center justify-between mb-3 pb-2.5 border-b border-[#E2D9CC]">
            <div class="flex items-center gap-2">
              <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#182026]">Today's Live Attendance Feed</h3>
              <span id="today-punch-badge" class="cp-pill text-[10px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] cp-num">
                0 Punched
              </span>
            </div>
            <button type="button" onclick="fetchTodayFacePunches()" class="min-h-[36px] px-2.5 py-1 rounded-lg text-[11px] font-bold text-[#A8432A] hover:bg-[#FCEEE9] transition flex items-center gap-1 cursor-pointer">
              <i class="fa-solid fa-rotate"></i>
              <span>Refresh</span>
            </button>
          </div>
          <div id="today-punches-list" class="space-y-2 max-h-60 overflow-y-auto custom-scrollbar text-xs">
            <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3 w-2/3"></div><div class="cp-skel h-2.5 w-1/2"></div></div><div class="cp-skel h-6 w-16 rounded-lg shrink-0"></div></div>
            <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3 w-1/2"></div><div class="cp-skel h-2.5 w-2/5"></div></div><div class="cp-skel h-6 w-16 rounded-lg shrink-0"></div></div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- ================= TAB 3: REGISTERED STAFF DIRECTORY ================= -->
  <div id="tab-content-roster" class="space-y-4 hidden">
    <div class="cp-card p-5 space-y-4">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-extrabold text-[#182026]">Hospital Staff Biometric Roster</h2>
          <p class="text-xs text-[#4B5563]">Overview of all hospital personnel and their 128-D face enrollment status.</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
          <div class="relative sm:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
            <input type="text" id="roster-search-input" oninput="filterRosterTable()" placeholder="Search staff by name or code..." class="cp-input !pl-9 !text-xs font-semibold">
          </div>
          <select id="roster-status-filter" onchange="filterRosterTable()" class="cp-input !w-auto !text-xs font-bold text-[#182026]">
            <option value="All">All Statuses</option>
            <option value="Registered">Registered Only</option>
            <option value="Pending">Pending Only</option>
          </select>
        </div>
      </div>

      <!-- Desktop Table (>= 768px) -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-[#E2D9CC] text-[#5C6470] font-bold uppercase text-[10px] tracking-wider bg-[#FAF7F2]">
              <th class="py-3 px-4">Staff Member</th>
              <th class="py-3 px-4">Staff Code</th>
              <th class="py-3 px-4">Role &amp; Department</th>
              <th class="py-3 px-4">Shift</th>
              <th class="py-3 px-4">Face Biometrics</th>
              <th class="py-3 px-4 text-right">Actions</th>
            </tr>
          </thead>
          <tbody id="roster-table-body" class="divide-y divide-[#F2ECE1] font-medium text-[#182026]">
            <tr>
              <td colspan="6" class="py-4 px-4">
                <div class="space-y-2">
                  <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-1/3"></div><div class="cp-skel h-2.5 w-1/4"></div></div><div class="cp-skel h-8 w-28 rounded-lg shrink-0"></div></div>
                  <div class="cp-skel-row"><div class="cp-skel w-9 h-9 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-2/5"></div><div class="cp-skel h-2.5 w-1/3"></div></div><div class="cp-skel h-8 w-28 rounded-lg shrink-0"></div></div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Single-Column Card Stack (< 768px) -->
      <div id="roster-mobile-list" class="md:hidden space-y-2.5">
        <div class="cp-skel-row"><div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-2/3"></div><div class="cp-skel h-2.5 w-1/2"></div></div></div>
        <div class="cp-skel-row"><div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div><div class="flex-1 space-y-1.5"><div class="cp-skel h-3.5 w-1/2"></div><div class="cp-skel h-2.5 w-2/5"></div></div></div>
      </div>
    </div>
  </div>

</div>

<!-- 100% Local Offline Face-API.js library -->
<script src="js/face-api.min.js"></script>

<script>
// ===================================================================
// GLOBAL STATE & VARIABLES
// ===================================================================
let allStaffList = [];
let registeredStaffList = [];
let registeredStaffMap = {};
let faceMatcher = null;
let modelsLoaded = false;

// Register Camera State
let regStream = null;
let regInterval = null;
let regCurrentDetection = null;
let selectedStaffMember = null;

// Scanner Camera & Terminal State
let scanStream = null;
let scanAnimationId = null;
let isScanning = false;
let lastMatchedStaff = null;
let lastAnnouncementTime = 0;
let lastAnnouncedStaffId = null;
const ANNOUNCEMENT_COOLDOWN_MS = 6000;

// All-Day Kiosk Terminal State & Cooldowns
let terminalDisplayLockedUntil = 0;
let currentDisplayedStaffId = null;
let autoPunchCooldown = {}; // { [staffId]: timestamp }
let isPunchRequestInProgress = false;
let clockTimerInterval = null;
let todayPunchesRefreshInterval = null;
let noFaceFramesCount = 0;

// Anti-Spoofing & Liveness State (3D Live Depth, Parallax, EAR & Natural Micro-movement)
let livenessTracker = {
  facePresent: false,
  firstSeenTime: 0,
  framesCount: 0,
  earHistory: [],
  depthHistory: [],
  vertHistory: [],
  motionHistory: [],
  baselineEAR: 0.28,
  blinkDetected: false,
  lastBlinkTime: 0,
  blinkCount: 0,
  isEyeClosed: false,
  closedFrames: 0,
  isPhotoBlocked: false,
  isPhoneScreenDetected: false,
  liveConfidence: 15,
  depthScore: 0,
  lastSpoofAlertTime: 0
};

// ===================================================================
// SAFE DETERMINISTIC INITIALS AVATAR HELPERS (Zero External Avatar Calls)
// ===================================================================
function getStaffInitialsSvg(fullName, seedId = 0) {
  const clean = String(fullName || 'BM').replace(/^(Dr\.?|Mr\.?|Mrs\.?|Ms\.?)\s+/i, '').trim();
  const parts = clean ? clean.split(/\s+/) : ['BM'];
  const initials = parts.length >= 2
    ? (parts[0][0] + parts[1][0]).toUpperCase()
    : clean.slice(0, 2).toUpperCase();
  const safeInit = initials.replace(/[<>&"']/g, '') || 'BM';
  const palettes = [
    { bg: '#FCEEE9', fg: '#A8432A', bd: '#F2C9BE' },
    { bg: '#E7F5F1', fg: '#0F6B58', bd: '#A7DFD2' },
    { bg: '#FAF7F2', fg: '#182026', bd: '#E2D9CC' },
    { bg: '#FEF3C7', fg: '#B45309', bd: '#FCD34D' }
  ];
  const pal = palettes[Math.abs(parseInt(seedId, 10) || 0) % palettes.length];
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" viewBox="0 0 96 96"><rect width="96" height="96" rx="18" fill="${pal.bg}" stroke="${pal.bd}" stroke-width="2"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-family="Plus Jakarta Sans, Arial, sans-serif" font-size="34" font-weight="800" fill="${pal.fg}">${safeInit}</text></svg>`;
  return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
}

function resolveStaffAvatar(avatarUrl, fullName, seedId = 0) {
  const raw = String(avatarUrl || '').trim();
  if (!raw) return getStaffInitialsSvg(fullName, seedId);
  if (/^https?:\/\//i.test(raw) && !raw.startsWith(window.location.origin)) {
    return getStaffInitialsSvg(fullName, seedId);
  }
  return raw;
}

function bindAvatarElement(imgEl, avatarUrl, fullName, seedId = 0) {
  if (!imgEl) return;
  const fallback = getStaffInitialsSvg(fullName, seedId);
  imgEl.onerror = function() {
    this.onerror = null;
    this.src = fallback;
  };
  imgEl.src = resolveStaffAvatar(avatarUrl, fullName, seedId);
}

function escapeLabHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// ===================================================================
// INITIALIZATION
// ===================================================================
document.addEventListener('DOMContentLoaded', async () => {
  if (window.CarePulseMotion) {
    CarePulseMotion.staggerEnter('[data-cp-enter]', { y: 12, duration: 0.24, stagger: 0.04 });
  }

  initTerminalClock();

  if (window.HospitalPreloader) {
    HospitalPreloader.show({
      title: 'Loading Biometric Lab',
      subtitle: 'Initializing neural face models and hospital staff directory...',
      onRetry: () => initBiometricLabData()
    });
  }

  await loadFaceModels();
  await initBiometricLabData();

  // Periodic background refresh for today's punches list (every 30 seconds)
  if (todayPunchesRefreshInterval) clearInterval(todayPunchesRefreshInterval);
  todayPunchesRefreshInterval = setInterval(fetchTodayFacePunches, 30000);
});

async function initBiometricLabData() {
  try {
    await Promise.all([
      refreshStaffData(),
      refreshRegisteredFaces(),
      fetchTodayFacePunches()
    ]);
    if (window.HospitalPreloader) {
      HospitalPreloader.setSuccess('Biometric directory and live attendance punches synchronized.');
    }
  } catch (err) {
    if (window.HospitalPreloader) {
      HospitalPreloader.showError({
        title: 'Biometric Sync Interrupted',
        message: 'Could not refresh staff biometric data. Existing screen stays usable.',
        detail: err.message || 'Network error',
        onRetry: () => initBiometricLabData()
      });
    }
  }
}

// Load Face API Neural Net Models
async function loadFaceModels() {
  const statusIcon = document.getElementById('model-status-icon');
  const statusText = document.getElementById('model-status-text');

  // 100% Local models directory (Offline)
  const MODEL_URL = 'models/';

  try {
    statusText.innerText = "Loading AI Weights...";

    // Load SSD MobileNet (accurate), Tiny Face (fast), Landmark68 and RecognitionNet
    await faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL);
    await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
    await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
    await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);

    modelsLoaded = true;
    statusIcon.className = "w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg font-bold shrink-0";
    statusIcon.innerHTML = '<i class="fa-solid fa-circle-check"></i>';
    statusText.className = "text-xs sm:text-sm font-extrabold text-[#0F6B58] truncate cp-num";
    statusText.innerText = "AI Model Ready (30+ FPS)";
  } catch (err) {
    console.error("Failed to load FaceAPI models:", err);
    statusIcon.className = "w-11 h-11 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-lg font-bold shrink-0";
    statusIcon.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
    statusText.className = "text-xs sm:text-sm font-extrabold text-[#C81E1E] truncate";
    statusText.innerText = "Model Load Failed";
    if (typeof showToast === 'function') {
      showToast('Model Load Error', 'Could not load facial recognition AI weights from models/.', 'error');
    } else {
      alert("Could not load facial recognition AI models. Please check local models directory.");
    }
  }
}

// Fetch all staff for registration & roster
async function refreshStaffData() {
  const res = await fetch('api/staff_face.php?action=get_all_staff');
  const json = await res.json();
  if (json.status === 'success') {
    allStaffList = json.data;
    updateStats();
    populateStaffSelect();
    renderRosterTable();
  }
}

// Fetch all staff who have face descriptors registered
async function refreshRegisteredFaces() {
  const res = await fetch('api/staff_face.php?action=get_registered_faces');
  const json = await res.json();
  if (json.status === 'success') {
    registeredStaffList = json.data;
    registeredStaffMap = {};

    const labeledDescriptors = [];
    registeredStaffList.forEach(s => {
      registeredStaffMap[s.id] = s;
      if (s.descriptor && Array.isArray(s.descriptor) && s.descriptor.length >= 64) {
        labeledDescriptors.push(new faceapi.LabeledFaceDescriptors(
          String(s.id),
          [new Float32Array(s.descriptor)]
        ));
      }
    });

    if (labeledDescriptors.length > 0) {
      // 0.55 distance threshold: < 0.55 distance is considered a solid match
      faceMatcher = new faceapi.FaceMatcher(labeledDescriptors, 0.55);
    } else {
      faceMatcher = null;
    }

    document.getElementById('scan-registered-count-label').innerHTML = `<i class="fa-solid fa-database text-[#A8432A] mr-1"></i> Loaded faces: <strong class="cp-num text-[#182026]">${registeredStaffList.length}</strong>`;
    updateStats();
  }
}

function updateStats() {
  const total = allStaffList.length;
  const reg = allStaffList.filter(s => s.has_face).length;
  const pending = Math.max(0, total - reg);

  document.getElementById('stat-total-staff').innerText = total;
  document.getElementById('stat-registered-faces').innerText = reg;
  document.getElementById('stat-pending-faces').innerText = pending;
}

// ===================================================================
// TAB SWITCHING
// ===================================================================
function switchLabTab(tab) {
  // Stop any running camera streams when switching tabs
  stopRegisterCamera();
  stopScannerCamera();

  ['register', 'scanner', 'roster'].forEach(t => {
    const btn = document.getElementById(`tab-btn-${t}`);
    const content = document.getElementById(`tab-content-${t}`);
    if (t === tab) {
      btn.className = "min-h-[44px] px-4 py-2 rounded-xl font-extrabold text-xs sm:text-sm flex items-center gap-2 transition bg-[#182026] text-white cursor-pointer";
      content.classList.remove('hidden');
    } else {
      btn.className = "min-h-[44px] px-4 py-2 rounded-xl font-bold text-xs sm:text-sm flex items-center gap-2 transition text-[#4B5563] hover:text-[#182026] hover:bg-white/70 cursor-pointer";
      content.classList.add('hidden');
    }
  });
}

// ===================================================================
// TAB 1: FACE REGISTRATION
// ===================================================================
function populateStaffSelect(filterText = '') {
  const select = document.getElementById('reg-staff-select');
  const currentVal = select.value;
  select.innerHTML = '<option value="">Choose a Staff Member</option>';

  const query = filterText.toLowerCase().trim();
  allStaffList.forEach(s => {
    const fullName = `${s.first_name} ${s.last_name}`;
    const match = !query || fullName.toLowerCase().includes(query) || (s.staff_code && s.staff_code.toLowerCase().includes(query));
    if (match) {
      const opt = document.createElement('option');
      opt.value = s.id;
      const statusIcon = s.has_face ? '[Enrolled]' : '[Pending]';
      opt.textContent = `${statusIcon} ${fullName} (${s.staff_code || 'ID: ' + s.id}) - ${s.role}`;
      select.appendChild(opt);
    }
  });

  if (currentVal && select.querySelector(`option[value="${currentVal}"]`)) {
    select.value = currentVal;
  }
}

function filterStaffSelect() {
  const query = document.getElementById('reg-staff-search').value;
  populateStaffSelect(query);
}

function onStaffSelected(staffId) {
  const card = document.getElementById('reg-staff-card');
  const captureBtn = document.getElementById('btn-capture-save');

  if (!staffId) {
    selectedStaffMember = null;
    card.classList.add('hidden');
    captureBtn.disabled = true;
    captureBtn.className = "cp-btn w-full sm:w-auto !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed !text-xs sm:!text-sm";
    return;
  }

  selectedStaffMember = allStaffList.find(s => String(s.id) === String(staffId));
  if (!selectedStaffMember) return;

  const fullName = `${selectedStaffMember.first_name} ${selectedStaffMember.last_name}`.trim();
  card.classList.remove('hidden');
  bindAvatarElement(document.getElementById('reg-staff-avatar'), selectedStaffMember.avatar, fullName, selectedStaffMember.id);
  document.getElementById('reg-staff-name').innerText = fullName;
  document.getElementById('reg-staff-code').innerText = selectedStaffMember.staff_code || `ID: #${selectedStaffMember.id}`;
  document.getElementById('reg-staff-role').innerText = `${selectedStaffMember.role} • ${selectedStaffMember.department || 'General'}`;
  document.getElementById('reg-staff-shift').innerText = `Shift: ${selectedStaffMember.shift || 'General (09:00 - 17:00)'}`;

  const badge = document.getElementById('reg-staff-badge');
  const statusIndicator = document.getElementById('reg-face-status-indicator');
  const delBtn = document.getElementById('btn-delete-face');

  if (selectedStaffMember.has_face) {
    badge.className = "cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]";
    badge.innerText = "Face Enrolled";
    statusIndicator.className = "text-xs font-bold text-[#0F6B58] flex items-center gap-1.5";
    statusIndicator.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>Face biometric registered</span>';
    delBtn.classList.remove('hidden');
  } else {
    badge.className = "cp-pill text-[10px] bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]";
    badge.innerText = "Pending Registration";
    statusIndicator.className = "text-xs font-bold text-[#B45309] flex items-center gap-1.5";
    statusIndicator.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i><span>No face registered yet</span>';
    delBtn.classList.add('hidden');
  }

  checkCaptureButtonReadiness();
}

function checkCaptureButtonReadiness() {
  const captureBtn = document.getElementById('btn-capture-save');
  const btnText = document.getElementById('btn-capture-save-text');

  if (selectedStaffMember && regCurrentDetection && regStream) {
    captureBtn.disabled = false;
    captureBtn.className = "cp-btn cp-btn-primary w-full sm:w-auto !min-h-[44px] !text-xs sm:!text-sm";
    btnText.innerText = selectedStaffMember.has_face ? "Re-Capture & Update Face" : "Capture & Save Face";
  } else {
    captureBtn.disabled = true;
    captureBtn.className = "cp-btn w-full sm:w-auto !min-h-[44px] bg-[#E2D9CC] text-[#5C6470] cursor-not-allowed !text-xs sm:!text-sm";
    if (!selectedStaffMember) {
      btnText.innerText = "Select Staff Member First";
    } else if (!regStream) {
      btnText.innerText = "Start Camera First";
    } else {
      btnText.innerText = "Align Face in Center";
    }
  }
}

async function toggleRegisterCamera() {
  if (regStream) {
    stopRegisterCamera();
  } else {
    await startRegisterCamera();
  }
}

async function startRegisterCamera() {
  if (!modelsLoaded) {
    alert("Please wait for AI neural models to finish loading.");
    return;
  }

  const video = document.getElementById('reg-video');
  const placeholder = document.getElementById('reg-cam-placeholder');
  const txtBtn = document.getElementById('txt-reg-cam-btn');
  const feedbackText = document.getElementById('reg-feedback-text');

  try {
    feedbackText.innerText = "Opening webcam...";
    const stream = await navigator.mediaDevices.getUserMedia({
      video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
      audio: false
    });

    video.srcObject = stream;
    regStream = stream;
    placeholder.classList.add('hidden');
    txtBtn.innerText = "Stop Camera";
    feedbackText.innerText = "Camera Active • Looking for face...";

    video.onloadedmetadata = () => {
      video.play();
      const canvas = document.getElementById('reg-canvas');
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      startRegisterDetectionLoop();
    };
  } catch (err) {
    console.error("Camera access error:", err);
    alert("Could not access camera: " + err.message + "\nPlease verify browser camera permissions.");
    stopRegisterCamera();
  }
}

function stopRegisterCamera() {
  if (regStream) {
    regStream.getTracks().forEach(t => t.stop());
    regStream = null;
  }
  if (regInterval) {
    cancelAnimationFrame(regInterval);
    regInterval = null;
  }

  regCurrentDetection = null;
  const placeholder = document.getElementById('reg-cam-placeholder');
  const txtBtn = document.getElementById('txt-reg-cam-btn');
  const feedbackBadge = document.getElementById('reg-feedback-badge');
  const feedbackText = document.getElementById('reg-feedback-text');
  const canvas = document.getElementById('reg-canvas');

  if (placeholder) placeholder.classList.remove('hidden');
  if (txtBtn) txtBtn.innerText = "Start Camera";
  if (feedbackBadge) feedbackBadge.className = "bg-[#182026]/90 text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-2 border border-white/20 shadow-md";
  if (feedbackText) feedbackText.innerText = "Camera Off";
  if (canvas) {
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
  }

  checkCaptureButtonReadiness();
}

async function startRegisterDetectionLoop() {
  const video = document.getElementById('reg-video');
  const canvas = document.getElementById('reg-canvas');
  const feedbackBadge = document.getElementById('reg-feedback-badge');
  const feedbackText = document.getElementById('reg-feedback-text');
  const reticle = document.getElementById('reg-reticle');

  if (!video || !canvas) return;
  const ctx = canvas.getContext('2d');

  const detectFrame = async () => {
    if (!regStream) return;

    try {
      // Detect single face with landmarks & descriptor using high-speed TinyFaceDetector
      const detection = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
        .withFaceLandmarks()
        .withFaceDescriptor();

      ctx.clearRect(0, 0, canvas.width, canvas.height);

      if (detection) {
        regCurrentDetection = detection;
        const box = detection.detection.box;

        // Draw crisp Pine Teal corner brackets
        drawCornerBox(ctx, box.x, box.y, box.width, box.height, '#0F6B58', 4);

        // Draw landmarks dots subtly
        const landmarks = detection.landmarks.positions;
        ctx.fillStyle = '#A7DFD2';
        landmarks.forEach(pt => {
          ctx.beginPath();
          ctx.arc(pt.x, pt.y, 1.5, 0, 2 * Math.PI);
          ctx.fill();
        });

        feedbackBadge.className = "bg-[#0F6B58] text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-[#A7DFD2]";
        feedbackText.innerText = `Face Detected (${Math.round(detection.detection.score * 100)}% quality)`;

        if (reticle) reticle.querySelector('div').style.borderColor = '#0F6B58';
      } else {
        regCurrentDetection = null;
        feedbackBadge.className = "bg-[#B45309] text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-[#FCD34D]";
        feedbackText.innerText = "No Face Detected • Center your face";
        if (reticle) reticle.querySelector('div').style.borderColor = 'rgba(255,255,255,0.4)';
      }

      checkCaptureButtonReadiness();
    } catch (e) {
      console.warn("Register detection loop error:", e);
    }

    if (regStream) {
      regInterval = requestAnimationFrame(detectFrame);
    }
  };

  regInterval = requestAnimationFrame(detectFrame);
}

// Capture current face descriptor and send to server
async function captureAndRegisterFace() {
  if (!selectedStaffMember) {
    alert("Please select a staff member first.");
    return;
  }
  if (!regCurrentDetection) {
    alert("No clear face detected in the camera frame. Please position face inside the guide.");
    return;
  }

  // DUPLICATE FACE ENROLLMENT PRE-CHECK (Client-Side)
  if (faceMatcher && regCurrentDetection && regCurrentDetection.descriptor) {
    const bestMatch = faceMatcher.findBestMatch(regCurrentDetection.descriptor);
    if (bestMatch.label !== 'unknown' && String(bestMatch.label) !== String(selectedStaffMember.id) && bestMatch.distance < 0.48) {
      const otherStaff = registeredStaffMap[bestMatch.label];
      const otherName = otherStaff ? `${otherStaff.first_name} ${otherStaff.last_name}` : `Staff ID #${bestMatch.label}`;
      const otherCode = otherStaff?.staff_code ? ` (${otherStaff.staff_code})` : '';
      const similarity = Math.round((1.0 - (bestMatch.distance / 0.6)) * 100);
      alert(`DUPLICATE FACE DETECTED!\n\nThis face is ALREADY enrolled for: ${otherName}${otherCode} (${similarity}% similarity match).\n\nThe system prohibits registering the same face for multiple staff members.`);
      return;
    }
  }

  const video = document.getElementById('reg-video');
  const captureBtn = document.getElementById('btn-capture-save');
  const btnText = document.getElementById('btn-capture-save-text');

  // Snap photo snapshot from video frame
  const snapCanvas = document.createElement('canvas');
  snapCanvas.width = video.videoWidth || 640;
  snapCanvas.height = video.videoHeight || 480;
  const sCtx = snapCanvas.getContext('2d');
  sCtx.drawImage(video, 0, 0, snapCanvas.width, snapCanvas.height);
  const snapshotDataUrl = snapCanvas.toDataURL('image/jpeg', 0.85);

  // Convert 128 Float32Array to standard array
  const descriptorArray = Array.from(regCurrentDetection.descriptor);

  captureBtn.disabled = true;
  btnText.textContent = 'Saving Biometrics...';

  try {
    const payload = {
      action: 'register_face',
      staff_id: selectedStaffMember.id,
      face_descriptor: descriptorArray,
      snapshot_image: snapshotDataUrl
    };

    const res = await fetch('api/staff_face.php?action=register_face', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });

    const result = await res.json();

    if (result.status === 'success') {
      playSuccessChime();
      alert(`Success! Face biometrics registered for ${result.data.staff_name}.`);

      await refreshStaffData();
      await refreshRegisteredFaces();
      onStaffSelected(selectedStaffMember.id);
    } else {
      if (result.code === 'DUPLICATE_FACE') {
        alert("REGISTRATION REJECTED:\n\n" + result.message);
      } else {
        alert("Registration failed: " + result.message);
      }
    }
  } catch (err) {
    console.error("Save face error:", err);
    alert("Network or server error while registering face: " + err.message);
  } finally {
    checkCaptureButtonReadiness();
  }
}

// Delete face for selected staff
async function deleteFaceForSelectedStaff() {
  if (!selectedStaffMember) return;
  if (!confirm(`Are you sure you want to remove registered face biometrics for ${selectedStaffMember.first_name} ${selectedStaffMember.last_name}?`)) {
    return;
  }

  try {
    const res = await fetch('api/staff_face.php?action=delete_face', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete_face', staff_id: selectedStaffMember.id })
    });
    const result = await res.json();
    if (result.status === 'success') {
      alert("Face data removed.");
      await refreshStaffData();
      await refreshRegisteredFaces();
      onStaffSelected(selectedStaffMember.id);
    } else {
      alert("Error: " + result.message);
    }
  } catch (e) {
    alert("Request error: " + e.message);
  }
}

// ===================================================================
// TAB 2: ALL-DAY ATTENDANCE TERMINAL (KIOSK SCANNER)
// ===================================================================
function initTerminalClock() {
  const clockEl = document.getElementById('kiosk-live-clock');
  const dateEl = document.getElementById('kiosk-live-date');

  function updateTime() {
    const now = new Date();
    if (clockEl) {
      clockEl.innerText = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
    }
    if (dateEl) {
      dateEl.innerText = now.toLocaleDateString([], { weekday: 'long', day: '2-digit', month: 'short', year: 'numeric' });
    }
  }

  updateTime();
  if (clockTimerInterval) clearInterval(clockTimerInterval);
  clockTimerInterval = setInterval(updateTime, 1000);
}

// Fetch Today's Live Attendance Punches for the terminal feed
async function fetchTodayFacePunches() {
  const listEl = document.getElementById('today-punches-list');
  const badgeEl = document.getElementById('today-punch-badge');
  if (!listEl) return;

  try {
    const res = await fetch('api/staff_face.php?action=get_today_face_punches');
    const json = await res.json();
    if (json.status === 'success') {
      const punches = json.data || [];
      if (badgeEl) {
        badgeEl.innerText = `${punches.length} Punched Today`;
      }

      if (punches.length === 0) {
        listEl.innerHTML = `
          <div class="text-[#5C6470] text-center py-6 bg-[#FAF7F2] rounded-xl border border-[#E2D9CC]">
            <i class="fa-regular fa-calendar-xmark text-lg mb-1 block text-[#A8432A]"></i>
            No attendance punches recorded yet today.
          </div>
        `;
        return;
      }

      listEl.innerHTML = punches.map(p => {
        const isLate = p.status === 'Late';
        const isHalfDay = p.status === 'Half Day';
        const badgeClass = isLate
          ? 'bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]'
          : (isHalfDay ? 'bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]' : 'bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]');
        const fullName = `${p.first_name || ''} ${p.last_name || ''}`.trim();
        const safeSrc = resolveStaffAvatar(p.avatar, fullName, p.staff_id || p.id || 0);
        const fallbackSrc = getStaffInitialsSvg(fullName, p.staff_id || p.id || 0);

        return `
          <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] hover:bg-white transition">
            <div class="flex items-center gap-2.5 min-w-0">
              <img src="${escapeLabHtml(safeSrc)}" onerror="this.onerror=null;this.src='${escapeLabHtml(fallbackSrc)}';" alt="${escapeLabHtml(fullName)}" class="w-9 h-9 rounded-xl object-cover border border-[#CBBFA9] bg-white shrink-0">
              <div class="min-w-0">
                <div class="font-bold text-[#182026] truncate">${escapeLabHtml(fullName)}</div>
                <div class="text-[10px] text-[#5C6470] font-semibold truncate">${escapeLabHtml(p.role)} &bull; ${escapeLabHtml(p.department || 'General')}</div>
              </div>
            </div>
            <div class="text-right shrink-0">
              <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold ${badgeClass}">
                ${escapeLabHtml(p.status)}
              </span>
              <div class="text-[10px] text-[#4B5563] cp-mono cp-num font-bold mt-0.5">${escapeLabHtml(p.time_formatted || p.check_in_time)}</div>
            </div>
          </div>
        `;
      }).join('');
    }
  } catch (err) {
    console.error("Error fetching today's punches:", err);
    listEl.innerHTML = `<div class="p-3 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#991B1B] text-center font-semibold">Unable to load today's attendance feed.</div>`;
  }
}

// -------------------------------------------------------------------
// ANTI-SPOOFING & EYE ASPECT RATIO (EAR) LIVENESS ENGINE
// -------------------------------------------------------------------
function euclideanDistance(pt1, pt2) {
  return Math.hypot(pt1.x - pt2.x, pt1.y - pt2.y);
}

// Calculates Eye Aspect Ratio (EAR) using 6 landmark points
function getEyeAspectRatio(eye) {
  const v1 = euclideanDistance(eye[1], eye[5]);
  const v2 = euclideanDistance(eye[2], eye[4]);
  const h = euclideanDistance(eye[0], eye[3]);
  if (h === 0) return 0;
  return (v1 + v2) / (2.0 * h);
}

function resetLivenessTracker() {
  livenessTracker.facePresent = false;
  livenessTracker.firstSeenTime = 0;
  livenessTracker.framesCount = 0;
  livenessTracker.earHistory = [];
  livenessTracker.depthHistory = [];
  livenessTracker.vertHistory = [];
  livenessTracker.motionHistory = [];
  livenessTracker.baselineEAR = 0.28;
  livenessTracker.blinkDetected = false;
  livenessTracker.lastBlinkTime = 0;
  livenessTracker.blinkCount = 0;
  livenessTracker.isEyeClosed = false;
  livenessTracker.closedFrames = 0;
  livenessTracker.isPhotoBlocked = false;
  livenessTracker.isPhoneScreenDetected = false;
  livenessTracker.liveConfidence = 15;
  livenessTracker.depthScore = 0;
}

// Smart Multi-Signal 3D Live Depth & Anti-Spoofing Engine
function evaluateLiveness(landmarks, box) {
  const now = Date.now();
  const pts = landmarks.positions || landmarks;

  // 68 Facial Landmarks: Left eye = points 36..41, Right eye = points 42..47
  const leftEye = pts.slice(36, 42);
  const rightEye = pts.slice(42, 48);

  const leftEAR = getEyeAspectRatio(leftEye);
  const rightEAR = getEyeAspectRatio(rightEye);
  const avgEAR = (leftEAR + rightEAR) / 2.0;

  const leftEyeCenter = {
    x: (pts[36].x + pts[39].x) / 2.0,
    y: (pts[36].y + pts[39].y) / 2.0
  };
  const rightEyeCenter = {
    x: (pts[42].x + pts[45].x) / 2.0,
    y: (pts[42].y + pts[45].y) / 2.0
  };
  const interOcularDist = Math.hypot(leftEyeCenter.x - rightEyeCenter.x, leftEyeCenter.y - rightEyeCenter.y);

  // Nose Tip (Point 30)
  const noseTip = pts[30];
  const distNoseToLeft = Math.hypot(noseTip.x - leftEyeCenter.x, noseTip.y - leftEyeCenter.y);
  const distNoseToRight = Math.hypot(noseTip.x - rightEyeCenter.x, noseTip.y - rightEyeCenter.y);

  const depthParallaxRatio = (interOcularDist > 15) ? ((distNoseToLeft - distNoseToRight) / interOcularDist) : 0;

  const midEyeY = (leftEyeCenter.y + rightEyeCenter.y) / 2.0;
  const vertNoseRatio = (interOcularDist > 15) ? ((noseTip.y - midEyeY) / interOcularDist) : 0;

  const cx = box ? (box.x + box.width / 2.0) : 0;
  const cy = box ? (box.y + box.height / 2.0) : 0;

  if (!livenessTracker.facePresent) {
    livenessTracker.facePresent = true;
    livenessTracker.firstSeenTime = now;
    livenessTracker.framesCount = 0;
    livenessTracker.earHistory = [];
    livenessTracker.depthHistory = [];
    livenessTracker.vertHistory = [];
    livenessTracker.motionHistory = [];
    livenessTracker.baselineEAR = Math.max(0.24, avgEAR);
    livenessTracker.blinkDetected = false;
    livenessTracker.lastBlinkTime = 0;
    livenessTracker.blinkCount = 0;
    livenessTracker.isEyeClosed = false;
    livenessTracker.closedFrames = 0;
    livenessTracker.isPhotoBlocked = false;
    livenessTracker.isPhoneScreenDetected = false;
    livenessTracker.liveConfidence = 15;
    livenessTracker.depthScore = 0;
  }

  livenessTracker.framesCount++;
  livenessTracker.earHistory.push(avgEAR);
  if (livenessTracker.earHistory.length > 20) livenessTracker.earHistory.shift();

  livenessTracker.depthHistory.push(depthParallaxRatio);
  if (livenessTracker.depthHistory.length > 20) livenessTracker.depthHistory.shift();

  livenessTracker.vertHistory.push(vertNoseRatio);
  if (livenessTracker.vertHistory.length > 20) livenessTracker.vertHistory.shift();

  if (box) {
    livenessTracker.motionHistory.push({ cx, cy, t: now });
    if (livenessTracker.motionHistory.length > 20) livenessTracker.motionHistory.shift();
  }

  // Adaptive baseline open-eye EAR
  if (!livenessTracker.isEyeClosed && avgEAR > 0.21) {
    if (avgEAR > livenessTracker.baselineEAR) {
      livenessTracker.baselineEAR = avgEAR;
    } else {
      livenessTracker.baselineEAR = (livenessTracker.baselineEAR * 0.95) + (avgEAR * 0.05);
    }
  }
  livenessTracker.baselineEAR = Math.max(0.24, Math.min(0.42, livenessTracker.baselineEAR));

  // Natural Eye Blink Detection
  const closeThresh = Math.min(0.21, livenessTracker.baselineEAR * 0.78);
  const openThresh = Math.max(0.23, livenessTracker.baselineEAR * 0.86);

  if (avgEAR <= closeThresh) {
    livenessTracker.isEyeClosed = true;
    livenessTracker.closedFrames++;
  } else if (avgEAR >= openThresh && livenessTracker.isEyeClosed) {
    if (livenessTracker.closedFrames >= 1 && livenessTracker.closedFrames <= 14) {
      livenessTracker.blinkDetected = true;
      livenessTracker.lastBlinkTime = now;
      livenessTracker.liveConfidence = 100;
      livenessTracker.isPhotoBlocked = false;
      livenessTracker.isPhoneScreenDetected = false;
    }
    livenessTracker.isEyeClosed = false;
    livenessTracker.closedFrames = 0;
  }

  if (livenessTracker.lastBlinkTime > 0 && (now - livenessTracker.lastBlinkTime < 4000)) {
    livenessTracker.blinkDetected = true;
    livenessTracker.liveConfidence = 100;
  }

  let depthStd = 0;
  let vertStd = 0;
  let earStd = 0;
  let boxMotionStd = 0;

  if (livenessTracker.depthHistory.length >= 6) {
    const dHist = livenessTracker.depthHistory;
    const meanD = dHist.reduce((a, b) => a + b, 0) / dHist.length;
    depthStd = Math.sqrt(dHist.reduce((a, b) => a + Math.pow(b - meanD, 2), 0) / dHist.length);

    const vHist = livenessTracker.vertHistory;
    const meanV = vHist.reduce((a, b) => a + b, 0) / vHist.length;
    vertStd = Math.sqrt(vHist.reduce((a, b) => a + Math.pow(b - meanV, 2), 0) / vHist.length);

    const eHist = livenessTracker.earHistory;
    const meanE = eHist.reduce((a, b) => a + b, 0) / eHist.length;
    earStd = Math.sqrt(eHist.reduce((a, b) => a + Math.pow(b - meanE, 2), 0) / eHist.length);

    if (livenessTracker.motionHistory.length >= 6) {
      const mHist = livenessTracker.motionHistory;
      const mX = mHist.reduce((a, b) => a + b.cx, 0) / mHist.length;
      const mY = mHist.reduce((a, b) => a + b.cy, 0) / mHist.length;
      boxMotionStd = Math.sqrt(
        (mHist.reduce((a, b) => a + Math.pow(b.cx - mX, 2), 0) +
         mHist.reduce((a, b) => a + Math.pow(b.cy - mY, 2), 0)) / mHist.length
      );
    }

    if (depthStd >= 0.0022 || (vertStd >= 0.0025 && earStd >= 0.0016)) {
      livenessTracker.depthScore = Math.min(100, livenessTracker.depthScore + 20);
      livenessTracker.liveConfidence = Math.min(100, livenessTracker.liveConfidence + 22);
      livenessTracker.isPhotoBlocked = false;
      livenessTracker.isPhoneScreenDetected = false;
    }

    const timeInView = now - livenessTracker.firstSeenTime;
    const isFlatDepthPlane = (depthStd < 0.0015 && vertStd < 0.0016);
    const isEyesDeadStatic = (earStd < 0.0010 && !livenessTracker.blinkDetected);
    const isHandheldPlaneMoving = (boxMotionStd >= 0.45 && isFlatDepthPlane);

    if (livenessTracker.framesCount >= 10 && !livenessTracker.blinkDetected) {
      if ((isHandheldPlaneMoving && timeInView > 600) || (isFlatDepthPlane && isEyesDeadStatic && timeInView > 1000)) {
        livenessTracker.isPhotoBlocked = true;
        livenessTracker.isPhoneScreenDetected = true;
        livenessTracker.liveConfidence = 5;
        livenessTracker.depthScore = 0;
      }
    }
  }

  const isVerified = !livenessTracker.isPhotoBlocked &&
                     !livenessTracker.isPhoneScreenDetected &&
                     ((livenessTracker.liveConfidence >= 65) || livenessTracker.blinkDetected);

  return {
    avgEAR,
    isVerified,
    blinkDetected: livenessTracker.blinkDetected,
    isPhotoBlocked: livenessTracker.isPhotoBlocked,
    isPhoneScreenDetected: livenessTracker.isPhoneScreenDetected,
    liveConfidence: livenessTracker.liveConfidence,
    depthScore: livenessTracker.depthScore,
    depthStd: (depthStd * 1000).toFixed(1)
  };
}

// -------------------------------------------------------------------
// TERMINAL CAMERA CONTROLS
// -------------------------------------------------------------------
async function toggleScannerCamera() {
  if (isScanning) {
    stopScannerCamera();
  } else {
    await startScannerCamera();
  }
}

async function startScannerCamera() {
  if (!modelsLoaded) {
    alert("Please wait for AI neural models to load.");
    return;
  }
  if (registeredStaffList.length === 0) {
    alert("No staff members have registered their faces yet! Please register at least one staff face in Tab 1 first.");
    switchLabTab('register');
    return;
  }

  const video = document.getElementById('scan-video');
  const placeholder = document.getElementById('scan-placeholder');
  const txtBtn = document.getElementById('txt-scan-cam-btn');
  const statusBadge = document.getElementById('scan-status-badge');
  const statusText = document.getElementById('scan-status-text');

  try {
    statusText.innerText = "Opening camera terminal...";
    const stream = await navigator.mediaDevices.getUserMedia({
      video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
      audio: false
    });

    video.srcObject = stream;
    scanStream = stream;
    isScanning = true;
    placeholder.classList.add('hidden');
    txtBtn.innerText = "Stop Terminal";

    statusBadge.className = "bg-[#0F6B58] text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-[#A7DFD2]";
    statusText.innerText = "Terminal Active • Stand in front of camera";

    video.onloadedmetadata = () => {
      video.play();
      const canvas = document.getElementById('scan-canvas');
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      resetLivenessTracker();
      startScannerRecognitionLoop();
    };
  } catch (err) {
    console.error("Scanner camera error:", err);
    alert("Could not access camera for terminal: " + err.message);
    stopScannerCamera();
  }
}

function stopScannerCamera() {
  if (scanStream) {
    scanStream.getTracks().forEach(t => t.stop());
    scanStream = null;
  }
  if (scanAnimationId) {
    cancelAnimationFrame(scanAnimationId);
    scanAnimationId = null;
  }

  isScanning = false;
  resetLivenessTracker();

  const placeholder = document.getElementById('scan-placeholder');
  const txtBtn = document.getElementById('txt-scan-cam-btn');
  const statusBadge = document.getElementById('scan-status-badge');
  const statusText = document.getElementById('scan-status-text');
  const canvas = document.getElementById('scan-canvas');

  if (placeholder) placeholder.classList.remove('hidden');
  if (txtBtn) txtBtn.innerText = "Start All-Day Terminal";
  if (statusBadge) {
    statusBadge.className = "bg-[#182026]/90 text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-white/20";
  }
  if (statusText) statusText.innerText = "Terminal Inactive";
  if (canvas) {
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
  }
}

// -------------------------------------------------------------------
// ALL-DAY RECOGNITION & AUTO-PUNCH LOOP
// -------------------------------------------------------------------
async function startScannerRecognitionLoop() {
  const video = document.getElementById('scan-video');
  const canvas = document.getElementById('scan-canvas');
  const statusBadge = document.getElementById('scan-status-badge');
  const statusText = document.getElementById('scan-status-text');
  const livenessPill = document.getElementById('scan-liveness-pill');
  const livenessText = document.getElementById('scan-liveness-text');

  if (!video || !canvas) return;
  const ctx = canvas.getContext('2d');

  const loop = async () => {
    if (!isScanning || !scanStream) return;
    const now = Date.now();

    try {
      const antiSpoofEnabled = document.getElementById('chk-scanner-antispoof')?.checked ?? true;
      const autoPunchEnabled = document.getElementById('chk-scanner-autopunch')?.checked ?? true;

      const detection = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
        .withFaceLandmarks()
        .withFaceDescriptor();

      ctx.clearRect(0, 0, canvas.width, canvas.height);

      if (detection) {
        noFaceFramesCount = 0;
        const box = detection.detection.box;

        // 1. Evaluate 3D Live Depth, Parallax & Blink Dynamics
        const liveness = evaluateLiveness(detection.landmarks, box);

        // 2. Match against registered staff faces
        if (faceMatcher) {
          const bestMatch = faceMatcher.findBestMatch(detection.descriptor);

          if (bestMatch.label !== 'unknown') {
            const staffId = parseInt(bestMatch.label);
            const staff = registeredStaffMap[staffId];
            const distance = bestMatch.distance;
            const confidence = Math.max(0, Math.min(100, Math.round((1 - (distance / 0.7)) * 100)));

            // Check Anti-Spoof status:
            if (antiSpoofEnabled && !liveness.isVerified) {
              if (liveness.isPhotoBlocked || liveness.isPhoneScreenDetected) {
                // 2D Phone Screen or Static Photo Blocked
                drawCornerBox(ctx, box.x, box.y, box.width, box.height, '#C81E1E', 4);
                drawLabelBanner(ctx, box.x, box.y - 12, 'PHONE SCREEN / 2D PHOTO DETECTED • BLOCKED', '#C81E1E');

                livenessPill.className = "bg-[#C81E1E] text-white text-[11px] font-extrabold px-3.5 py-1 rounded-full inline-flex items-center gap-1.5 border border-[#FCA5A5] shadow-md";
                livenessText.innerText = "Anti-Spoof Alert: 2D Screen / Photo Blocked";

                statusBadge.className = "bg-[#C81E1E] text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-[#FCA5A5]";
                statusText.innerText = "2D Phone Screen / Flat Photo Detected • Real Face Required";

                showSpoofCard();
                speakSpoofAlert(staff.first_name);
              } else {
                // Live 3D Depth & Organic Presence Verification
                drawCornerBox(ctx, box.x, box.y, box.width, box.height, '#B45309', 3);
                const bannerText = `${staff.first_name} (Analyzing 3D Depth ${liveness.liveConfidence}%...)`;
                drawLabelBanner(ctx, box.x, box.y - 12, bannerText, '#B45309');

                livenessPill.className = "bg-[#B45309] text-white text-[11px] font-bold px-3 py-1 rounded-full inline-flex items-center gap-1.5 border border-[#FCD34D] shadow-md";
                livenessText.innerText = `Analyzing 3D Depth (${liveness.liveConfidence}%)...`;

                statusBadge.className = "bg-[#B45309] text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-[#FCD34D]";
                statusText.innerText = `Recognized ${staff.first_name} • Verifying 3D facial depth...`;

                if (now > terminalDisplayLockedUntil) {
                  const pill = document.getElementById('match-status-pill');
                  pill.className = "cp-pill text-[10px] uppercase tracking-wider bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] cp-num";
                  pill.innerText = `Analyzing 3D Depth (${liveness.liveConfidence}%)`;
                  document.getElementById('res-spoof-card')?.classList.add('hidden');
                }
              }
            } else {
              // 3D Live Human Verified
              drawCornerBox(ctx, box.x, box.y, box.width, box.height, '#0F6B58', 4);
              const bannerText = `${staff.first_name} ${staff.last_name} (${confidence}%) • 3D Live`;
              drawLabelBanner(ctx, box.x, box.y - 12, bannerText, '#0F6B58');

              livenessPill.className = "bg-[#0F6B58] text-white text-[11px] font-bold px-3 py-1 rounded-full inline-flex items-center gap-1.5 border border-[#A7DFD2] shadow-md";
              livenessText.innerText = "3D Live Human Verified";

              statusBadge.className = "bg-[#0F6B58] text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-[#A7DFD2]";
              statusText.innerText = `Verified: ${staff.first_name} ${staff.last_name} (${confidence}%)`;

              if (autoPunchEnabled) {
                executeAutoPunch(staff, confidence);
              }
            }
          } else {
            // Unregistered Face
            drawCornerBox(ctx, box.x, box.y, box.width, box.height, '#5C6470', 3);
            drawLabelBanner(ctx, box.x, box.y - 12, 'Unregistered Person', '#5C6470');

            livenessPill.className = "bg-[#182026]/90 text-white text-[11px] font-bold px-3 py-1 rounded-full inline-flex items-center gap-1.5 border border-white/20";
            livenessText.innerText = "Face Unregistered";

            statusBadge.className = "bg-[#4B5563] text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-white/20";
            statusText.innerText = "Unregistered Person in Front of Camera";

            if (now > terminalDisplayLockedUntil) {
              showUnknownCard();
            }
          }
        }
      } else {
        // No face in current frame
        noFaceFramesCount++;
        if (noFaceFramesCount > 25) {
          resetLivenessTracker();
          livenessPill.className = "bg-[#182026]/90 text-white text-[11px] font-bold px-3 py-1 rounded-full inline-flex items-center gap-1.5 border border-white/20 shadow-md";
          livenessText.innerText = "Anti-Spoof Active";
        }

        statusBadge.className = "bg-[#182026]/90 text-white text-xs font-bold px-4 py-1.5 rounded-full inline-flex items-center gap-2 shadow-md border border-white/20";
        statusText.innerText = "Terminal Active • Ready for Next Staff Member";

        if (now > terminalDisplayLockedUntil && noFaceFramesCount > 20) {
          showEmptyState();
        }
      }
    } catch (e) {
      console.warn("Terminal scanner loop error:", e);
    }

    if (isScanning) {
      scanAnimationId = requestAnimationFrame(loop);
    }
  };

  scanAnimationId = requestAnimationFrame(loop);
}

// Reset today's face punch data for testing First-Time vs Already Marked punch
async function resetTodayAttendanceForTesting() {
  if (!confirm("Reset today's face attendance punch records so you can test fresh?")) return;

  try {
    const res = await fetch('api/staff_face.php?action=reset_test_attendance', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'reset_test_attendance' })
    });
    const result = await res.json();
    if (result.status === 'success') {
      alert("Success: " + result.message);
      autoPunchCooldown = {};
      terminalDisplayLockedUntil = 0;
      showEmptyState();
      await fetchTodayFacePunches();
    } else {
      alert("Error: " + result.message);
    }
  } catch (err) {
    alert("Request error: " + err.message);
  }
}

// -------------------------------------------------------------------
// AUTO-PUNCH EXECUTION (WITH 15s COOLDOWN PER STAFF)
// -------------------------------------------------------------------
async function executeAutoPunch(staff, confidence) {
  const now = Date.now();

  if (autoPunchCooldown[staff.id] && now < autoPunchCooldown[staff.id]) {
    return;
  }

  if (isPunchRequestInProgress) return;
  isPunchRequestInProgress = true;

  autoPunchCooldown[staff.id] = now + 15000;
  terminalDisplayLockedUntil = now + 4500;
  currentDisplayedStaffId = staff.id;

  try {
    const res = await fetch('api/staff_face.php?action=auto_punch_attendance', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'auto_punch_attendance',
        staff_id: staff.id,
        confidence: confidence / 100
      })
    });

    const result = await res.json();

    if (result.status === 'success') {
      showSuccessPunchCard(result.data, confidence);
      playSuccessChime();
      speakAttendanceMarked(result.data.staff_name, result.data.status, result.data.check_in_time_formatted);
      await fetchTodayFacePunches();
    } else if (result.status === 'already_marked') {
      showAlreadyMarkedCard(result.data);
      playAlreadyChime();
      speakAlreadyMarked(result.data.staff_name, result.data.check_in_time_formatted);
    } else {
      console.warn("Punch response:", result.message);
    }
  } catch (err) {
    console.error("Auto-punch request failed:", err);
  } finally {
    isPunchRequestInProgress = false;
  }
}

// -------------------------------------------------------------------
// RESULT CARDS DISPLAY HANDLERS
// -------------------------------------------------------------------
function showSuccessPunchCard(data, confidence) {
  document.getElementById('res-empty-state').classList.add('hidden');
  document.getElementById('res-already-card').classList.add('hidden');
  document.getElementById('res-spoof-card').classList.add('hidden');
  document.getElementById('res-unknown-card').classList.add('hidden');

  const card = document.getElementById('res-success-card');
  card.classList.remove('hidden');

  bindAvatarElement(document.getElementById('succ-avatar'), data.avatar, data.staff_name, data.staff_id);
  document.getElementById('succ-name').innerText = data.staff_name;
  document.getElementById('succ-code').innerText = data.staff_code || `Staff ID: #${data.staff_id}`;
  document.getElementById('succ-role').innerText = `${data.role} • ${data.department || 'General'}`;
  document.getElementById('succ-time').innerText = data.check_in_time_formatted || data.check_in_time;

  const statusEl = document.getElementById('succ-status');
  statusEl.innerText = data.status;
  if (data.status === 'Late') {
    statusEl.className = "px-2.5 py-1 rounded-lg text-xs font-extrabold bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]";
  } else if (data.status === 'Half Day') {
    statusEl.className = "px-2.5 py-1 rounded-lg text-xs font-extrabold bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]";
  } else {
    statusEl.className = "px-2.5 py-1 rounded-lg text-xs font-extrabold bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]";
  }

  document.getElementById('succ-confidence').innerText = `${confidence}% Match`;

  const pill = document.getElementById('match-status-pill');
  pill.className = "cp-pill text-[10px] uppercase tracking-wider bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]";
  pill.innerText = "Attendance Marked";
}

function showAlreadyMarkedCard(data) {
  document.getElementById('res-empty-state').classList.add('hidden');
  document.getElementById('res-success-card').classList.add('hidden');
  document.getElementById('res-spoof-card').classList.add('hidden');
  document.getElementById('res-unknown-card').classList.add('hidden');

  const card = document.getElementById('res-already-card');
  card.classList.remove('hidden');

  bindAvatarElement(document.getElementById('alr-avatar'), data.avatar, data.staff_name, data.staff_id);
  document.getElementById('alr-name').innerText = data.staff_name;
  document.getElementById('alr-code').innerText = data.staff_code || `Staff ID: #${data.staff_id}`;
  document.getElementById('alr-role').innerText = `${data.role} • ${data.department || 'General'}`;
  document.getElementById('alr-time').innerText = data.check_in_time_formatted || data.check_in_time;
  document.getElementById('alr-status').innerText = data.status;

  const pill = document.getElementById('match-status-pill');
  pill.className = "cp-pill text-[10px] uppercase tracking-wider bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]";
  pill.innerText = "Already Marked Today";
}

function showSpoofCard() {
  document.getElementById('res-empty-state').classList.add('hidden');
  document.getElementById('res-success-card').classList.add('hidden');
  document.getElementById('res-already-card').classList.add('hidden');
  document.getElementById('res-unknown-card').classList.add('hidden');

  const card = document.getElementById('res-spoof-card');
  card.classList.remove('hidden');

  const pill = document.getElementById('match-status-pill');
  pill.className = "cp-pill text-[10px] uppercase tracking-wider bg-[#FEE2E2] text-[#991B1B] border border-[#FCA5A5]";
  pill.innerText = "Spoof Blocked: 2D Screen / Photo";
}

function showUnknownCard() {
  document.getElementById('res-empty-state').classList.add('hidden');
  document.getElementById('res-success-card').classList.add('hidden');
  document.getElementById('res-already-card').classList.add('hidden');
  document.getElementById('res-spoof-card').classList.add('hidden');

  const card = document.getElementById('res-unknown-card');
  card.classList.remove('hidden');

  const pill = document.getElementById('match-status-pill');
  pill.className = "cp-pill text-[10px] uppercase tracking-wider bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]";
  pill.innerText = "Unregistered Face";
}

function showEmptyState() {
  document.getElementById('res-success-card').classList.add('hidden');
  document.getElementById('res-already-card').classList.add('hidden');
  document.getElementById('res-spoof-card').classList.add('hidden');
  document.getElementById('res-unknown-card').classList.add('hidden');

  document.getElementById('res-empty-state').classList.remove('hidden');

  const pill = document.getElementById('match-status-pill');
  pill.className = "cp-pill text-[10px] uppercase tracking-wider bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]";
  pill.innerText = "Awaiting Staff Face";
}

// -------------------------------------------------------------------
// VOICE SYNTHESIS (TTS)
// -------------------------------------------------------------------
function speakAttendanceMarked(fullName, status, checkInTime) {
  const chkVoice = document.getElementById('chk-scanner-voice');
  if (!chkVoice || !chkVoice.checked) return;
  if (!('speechSynthesis' in window)) return;

  window.speechSynthesis.cancel();
  const phrase = `Attendance marked for ${fullName}. Status: ${status}. Check-in time: ${checkInTime}.`;
  const utterance = new SpeechSynthesisUtterance(phrase);
  utterance.rate = 1.0;
  utterance.pitch = 1.05;
  utterance.lang = 'en-US';
  window.speechSynthesis.speak(utterance);
}

function speakAlreadyMarked(fullName, checkInTime) {
  const chkVoice = document.getElementById('chk-scanner-voice');
  if (!chkVoice || !chkVoice.checked) return;
  if (!('speechSynthesis' in window)) return;

  window.speechSynthesis.cancel();
  const phrase = `${fullName}, your attendance was already marked today at ${checkInTime}. Have a great day!`;
  const utterance = new SpeechSynthesisUtterance(phrase);
  utterance.rate = 1.0;
  utterance.pitch = 1.0;
  utterance.lang = 'en-US';
  window.speechSynthesis.speak(utterance);
}

let lastSpoofSpeechTime = 0;
function speakSpoofAlert(staffName = '') {
  const now = Date.now();
  if (now - lastSpoofSpeechTime < 8000) return;
  lastSpoofSpeechTime = now;

  const chkVoice = document.getElementById('chk-scanner-voice');
  if (!chkVoice || !chkVoice.checked) return;
  if (!('speechSynthesis' in window)) return;

  playWarningBeep();
  window.speechSynthesis.cancel();
  const phrase = staffName ?
    `2D phone screen or photo detected for ${staffName}. Attendance blocked. Real living face with 3D depth required.` :
    "2D phone screen or photo detected. Attendance blocked. Real living face with 3D depth required.";
  const utterance = new SpeechSynthesisUtterance(phrase);
  utterance.rate = 1.0;
  utterance.pitch = 1.0;
  utterance.lang = 'en-US';
  window.speechSynthesis.speak(utterance);
}

// -------------------------------------------------------------------
// WEB AUDIO SOUND EFFECTS
// -------------------------------------------------------------------
function playSuccessChime() {
  try {
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;
    const ctx = new AudioContext();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.type = 'sine';
    const now = ctx.currentTime;
    osc.frequency.setValueAtTime(587.33, now);
    osc.frequency.setValueAtTime(880.00, now + 0.09);
    gain.gain.setValueAtTime(0.15, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
    osc.start(now);
    osc.stop(now + 0.35);
  } catch(e) {}
}

function playAlreadyChime() {
  try {
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;
    const ctx = new AudioContext();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.type = 'triangle';
    const now = ctx.currentTime;
    osc.frequency.setValueAtTime(740.00, now);
    osc.frequency.setValueAtTime(740.00, now + 0.12);
    gain.gain.setValueAtTime(0.12, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.3);
    osc.start(now);
    osc.stop(now + 0.3);
  } catch(e) {}
}

function playWarningBeep() {
  try {
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;
    const ctx = new AudioContext();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.type = 'sawtooth';
    const now = ctx.currentTime;
    osc.frequency.setValueAtTime(220, now);
    osc.frequency.setValueAtTime(180, now + 0.15);
    gain.gain.setValueAtTime(0.2, now);
    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.4);
    osc.start(now);
    osc.stop(now + 0.4);
  } catch(e) {}
}

// ===================================================================
// TAB 3: STAFF ROSTER DIRECTORY (Desktop Table + Mobile Cards)
// ===================================================================
function renderRosterTable() {
  const tbody = document.getElementById('roster-table-body');
  const mobileList = document.getElementById('roster-mobile-list');

  if (!allStaffList || allStaffList.length === 0) {
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-[#5C6470]">No staff records found.</td></tr>';
    if (mobileList) mobileList.innerHTML = '<div class="text-center py-6 text-xs text-[#5C6470] bg-[#FAF7F2] rounded-xl border border-[#E2D9CC]">No staff records found.</div>';
    return;
  }

  const search = (document.getElementById('roster-search-input')?.value || '').toLowerCase().trim();
  const filter = document.getElementById('roster-status-filter')?.value || 'All';

  const filtered = allStaffList.filter(s => {
    const fullName = `${s.first_name} ${s.last_name}`.toLowerCase();
    const code = (s.staff_code || '').toLowerCase();
    const matchSearch = !search || fullName.includes(search) || code.includes(search);

    let matchStatus = true;
    if (filter === 'Registered') matchStatus = s.has_face;
    if (filter === 'Pending') matchStatus = !s.has_face;

    return matchSearch && matchStatus;
  });

  if (filtered.length === 0) {
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-[#5C6470]">No staff matching criteria.</td></tr>';
    if (mobileList) mobileList.innerHTML = '<div class="text-center py-6 text-xs text-[#5C6470] bg-[#FAF7F2] rounded-xl border border-[#E2D9CC]">No staff matching criteria.</div>';
    return;
  }

  if (tbody) {
    tbody.innerHTML = filtered.map(s => {
      const fullName = `${s.first_name} ${s.last_name}`.trim();
      const safeNameAttr = fullName.replace(/'/g, "\\'");
      const safeSrc = resolveStaffAvatar(s.avatar, fullName, s.id);
      const fallbackSrc = getStaffInitialsSvg(fullName, s.id);
      const faceBadge = s.has_face
        ? '<span class="cp-pill text-[11px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]"><i class="fa-solid fa-circle-check"></i> Enrolled (128-D)</span>'
        : '<span class="cp-pill text-[11px] bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]"><i class="fa-solid fa-circle-exclamation"></i> Not Enrolled</span>';

      return `
        <tr class="hover:bg-[#FAF7F2] transition">
          <td class="py-3 px-4">
            <div class="flex items-center gap-3">
              <img src="${escapeLabHtml(safeSrc)}" onerror="this.onerror=null;this.src='${escapeLabHtml(fallbackSrc)}';" alt="${escapeLabHtml(fullName)}" class="w-9 h-9 rounded-xl object-cover border border-[#CBBFA9] bg-white shrink-0">
              <div>
                <div class="font-bold text-[#182026]">${escapeLabHtml(fullName)}</div>
                <div class="text-[10px] text-[#5C6470] font-semibold">${escapeLabHtml(s.status || 'Active')}</div>
              </div>
            </div>
          </td>
          <td class="py-3 px-4 font-bold text-[#4B5563] cp-mono cp-num">${escapeLabHtml(s.staff_code || 'ID: #' + s.id)}</td>
          <td class="py-3 px-4">
            <div class="font-semibold text-[#182026]">${escapeLabHtml(s.role)}</div>
            <div class="text-[10px] text-[#5C6470]">${escapeLabHtml(s.department || 'General')}</div>
          </td>
          <td class="py-3 px-4 text-[#4B5563] cp-num">${escapeLabHtml(s.shift || 'General')}</td>
          <td class="py-3 px-4">${faceBadge}</td>
          <td class="py-3 px-4 text-right">
            <div class="inline-flex items-center gap-1.5">
              <button type="button" onclick="quickEnrollFromTable(${s.id})" class="min-h-[36px] px-2.5 py-1.5 rounded-lg bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] hover:bg-[#F9DDD4] font-bold text-xs transition cursor-pointer" title="Enroll Face">
                <i class="fa-solid fa-camera mr-1"></i> ${s.has_face ? 'Re-Enroll' : 'Enroll Face'}
              </button>
              ${s.has_face ? `
                <button type="button" onclick="quickTestFromTable()" class="min-h-[36px] px-2.5 py-1.5 rounded-lg bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] hover:bg-[#D5EFE8] font-bold text-xs transition cursor-pointer" title="Test Scanner">
                  <i class="fa-solid fa-play"></i> Test
                </button>
                <button type="button" onclick="quickDeleteFromTable(${s.id}, '${escapeLabHtml(safeNameAttr)}')" class="min-h-[36px] px-2.5 py-1.5 rounded-lg text-[#C81E1E] hover:bg-[#FEE2E2] border border-transparent hover:border-[#FCA5A5] font-bold text-xs transition cursor-pointer" title="Delete Face Biometrics">
                  <i class="fa-solid fa-trash-can"></i>
                </button>
              ` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  if (mobileList) {
    mobileList.innerHTML = filtered.map(s => {
      const fullName = `${s.first_name} ${s.last_name}`.trim();
      const safeNameAttr = fullName.replace(/'/g, "\\'");
      const safeSrc = resolveStaffAvatar(s.avatar, fullName, s.id);
      const fallbackSrc = getStaffInitialsSvg(fullName, s.id);
      const faceBadge = s.has_face
        ? '<span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]"><i class="fa-solid fa-circle-check"></i> Enrolled</span>'
        : '<span class="cp-pill text-[10px] bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]"><i class="fa-solid fa-circle-exclamation"></i> Pending</span>';

      return `
        <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-3">
          <div class="flex items-start justify-between gap-2.5">
            <div class="flex items-center gap-3 min-w-0">
              <img src="${escapeLabHtml(safeSrc)}" onerror="this.onerror=null;this.src='${escapeLabHtml(fallbackSrc)}';" alt="${escapeLabHtml(fullName)}" class="w-11 h-11 rounded-xl object-cover border border-[#CBBFA9] bg-white shrink-0">
              <div class="min-w-0">
                <div class="font-extrabold text-sm text-[#182026] truncate">${escapeLabHtml(fullName)}</div>
                <div class="text-[11px] cp-mono cp-num text-[#5C6470]">${escapeLabHtml(s.staff_code || 'ID: #' + s.id)}</div>
                <div class="text-xs font-semibold text-[#4B5563] truncate">${escapeLabHtml(s.role)} &bull; ${escapeLabHtml(s.department || 'General')}</div>
              </div>
            </div>
            ${faceBadge}
          </div>
          <div class="flex items-center justify-between text-[11px] text-[#5C6470] border-t border-[#E2D9CC] pt-2.5">
            <span class="cp-num"><strong class="text-[#182026]">Shift:</strong> ${escapeLabHtml(s.shift || 'General')}</span>
            <span class="font-semibold">${escapeLabHtml(s.status || 'Active')}</span>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" onclick="quickEnrollFromTable(${s.id})" class="cp-btn cp-btn-primary flex-1 !min-h-[44px] !text-xs">
              <i class="fa-solid fa-camera"></i>
              <span>${s.has_face ? 'Re-Enroll Face' : 'Enroll Face'}</span>
            </button>
            ${s.has_face ? `
              <button type="button" onclick="quickTestFromTable()" class="cp-btn cp-btn-pine !min-h-[44px] !text-xs">
                <i class="fa-solid fa-play"></i>
                <span>Test</span>
              </button>
              <button type="button" onclick="quickDeleteFromTable(${s.id}, '${escapeLabHtml(safeNameAttr)}')" class="cp-btn cp-btn-secondary !min-h-[44px] !px-3 text-[#C81E1E] hover:!bg-[#FEE2E2]" title="Delete Face Biometrics">
                <i class="fa-solid fa-trash-can"></i>
              </button>
            ` : ''}
          </div>
        </div>
      `;
    }).join('');
  }
}

function filterRosterTable() {
  renderRosterTable();
}

function quickEnrollFromTable(staffId) {
  switchLabTab('register');
  document.getElementById('reg-staff-select').value = staffId;
  onStaffSelected(staffId);
  startRegisterCamera();
}

function quickTestFromTable() {
  switchLabTab('scanner');
  startScannerCamera();
}

async function quickDeleteFromTable(staffId, staffName) {
  if (!confirm(`Are you sure you want to remove registered face biometrics for ${staffName}?`)) return;
  try {
    const res = await fetch('api/staff_face.php?action=delete_face', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'delete_face', staff_id: staffId })
    });
    const result = await res.json();
    if (result.status === 'success') {
      alert("Face data removed.");
      await refreshStaffData();
      await refreshRegisteredFaces();
    } else {
      alert("Error: " + result.message);
    }
  } catch (e) {
    alert("Error: " + e.message);
  }
}

// ===================================================================
// CANVAS DRAWING HELPERS
// ===================================================================
function drawCornerBox(ctx, x, y, width, height, color, lineWidth = 3) {
  const lineLength = Math.min(width, height) * 0.25;
  ctx.save();
  ctx.strokeStyle = color;
  ctx.lineWidth = lineWidth;
  ctx.shadowColor = color;
  ctx.shadowBlur = 10;

  // Top-left
  ctx.beginPath();
  ctx.moveTo(x, y + lineLength);
  ctx.lineTo(x, y);
  ctx.lineTo(x + lineLength, y);
  ctx.stroke();

  // Top-right
  ctx.beginPath();
  ctx.moveTo(x + width - lineLength, y);
  ctx.lineTo(x + width, y);
  ctx.lineTo(x + width, y + lineLength);
  ctx.stroke();

  // Bottom-left
  ctx.beginPath();
  ctx.moveTo(x, y + height - lineLength);
  ctx.lineTo(x, y + height);
  ctx.lineTo(x + lineLength, y + height);
  ctx.stroke();

  // Bottom-right
  ctx.beginPath();
  ctx.moveTo(x + width - lineLength, y + height);
  ctx.lineTo(x + width, y + height);
  ctx.lineTo(x + width, y + height - lineLength);
  ctx.stroke();

  ctx.restore();
}

function drawLabelBanner(ctx, x, y, text, bgColor) {
  ctx.save();
  ctx.font = 'bold 12px "Plus Jakarta Sans", sans-serif';
  const textWidth = ctx.measureText(text).width;
  const padding = 8;
  const h = 22;

  ctx.fillStyle = bgColor;
  ctx.shadowColor = 'rgba(24,32,38,0.4)';
  ctx.shadowBlur = 6;

  const r = 6;
  const bx = x;
  const by = Math.max(10, y - h);
  const bw = textWidth + (padding * 2);

  ctx.beginPath();
  ctx.moveTo(bx + r, by);
  ctx.arcTo(bx + bw, by, bx + bw, by + h, r);
  ctx.arcTo(bx + bw, by + h, bx, by + h, r);
  ctx.arcTo(bx, by + h, bx, by, r);
  ctx.arcTo(bx, by, bx + bw, by, r);
  ctx.closePath();
  ctx.fill();

  ctx.fillStyle = '#ffffff';
  ctx.fillText(text, bx + padding, by + 15);
  ctx.restore();
}

// Cleanup cameras on page unload
window.addEventListener('beforeunload', () => {
  stopRegisterCamera();
  stopScannerCamera();
});
</script>

<?php include 'includes/footer.php'; ?>
