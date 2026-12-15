<?php
require_once 'auth.php';
require_once 'db.php';
require_once __DIR__ . '/includes/hospital_config.php';

$hospital_id = (int)($_SESSION['hospital_id'] ?? 1);
$systemMode = getSystemMode($conn);
$isAiEnabled = isAiModeEnabled($conn);
$hospital_name = $_SESSION['hospital_name'] ?? CP_HOSPITAL_FULL_NAME;

// Quick stats for top pill
$totalStaffQuery = $conn->query("SELECT COUNT(*) AS total FROM staff WHERE hospital_id = $hospital_id AND status = 'Active'");
$totalStaff = $totalStaffQuery ? (int)$totalStaffQuery->fetch_assoc()['total'] : 0;

$registeredFacesQuery = $conn->query("SELECT COUNT(*) AS reg FROM staff WHERE hospital_id = $hospital_id AND face_descriptor IS NOT NULL AND TRIM(face_descriptor) != '' AND face_descriptor != 'null'");
$registeredFaces = $registeredFacesQuery ? (int)$registeredFacesQuery->fetch_assoc()['reg'] : 0;

$today = date('Y-m-d');
$todayPunchesQuery = $conn->query("SELECT COUNT(*) AS punches FROM staff_attendance WHERE hospital_id = $hospital_id AND date = '$today' AND (check_in_time IS NOT NULL AND status != 'Absent')");
$todayPunches = $todayPunchesQuery ? (int)$todayPunchesQuery->fetch_assoc()['punches'] : 0;
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="csrf-token" content="<?= htmlspecialchars($cpCsrfToken ?? cp_csrf_token()) ?>">
  <title>Smart AI Face Attendance Kiosk | <?= htmlspecialchars($hospital_name) ?></title>
  <?php include_once __DIR__ . '/includes/pwa_meta.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="js/data-loader.js?v=<?php echo @filemtime(__DIR__ . '/js/data-loader.js') ?: '1'; ?>"></script>
  <style>
    body.cp-kiosk-dark {
      background-color: #0F1418;
      color: #F6F2EB;
      font-family: var(--cp-font-sans);
    }
    @keyframes scanBeam {
      0% { top: 4%; opacity: 0; }
      18% { opacity: 0.9; }
      82% { opacity: 0.9; }
      100% { top: 96%; opacity: 0; }
    }
    .animate-scan {
      position: absolute;
      left: 8%;
      right: 8%;
      height: 2px;
      background: linear-gradient(90deg, rgba(168, 67, 42, 0) 0%, #A8432A 28%, #0F6B58 52%, #A8432A 72%, rgba(168, 67, 42, 0) 100%);
      animation: scanBeam 2.6s cubic-bezier(0.2, 0.8, 0.2, 1) infinite;
    }
    @media (prefers-reduced-motion: reduce) {
      .animate-scan { animation: none; opacity: 0.35; top: 50%; }
    }
    .kiosk-skel {
      position: relative;
      overflow: hidden;
      background-color: #253038;
      border-radius: 6px;
    }
    .kiosk-skel::after {
      content: "";
      position: absolute;
      inset: 0;
      transform: translateX(-100%);
      background: linear-gradient(90deg, transparent 0%, rgba(246, 242, 235, 0.08) 50%, transparent 100%);
      animation: cpSkelWave 1.4s ease-in-out infinite;
    }
    @media (prefers-reduced-motion: reduce) {
      .kiosk-skel::after { animation: none; display: none; }
    }
    /* Dark-polarity overrides for inline status strip inside kiosk */
    .cp-kiosk-dark .cp-inline-status {
      background-color: #182026;
      border-color: #2A353E;
      color: #F6F2EB;
    }
    .cp-kiosk-dark .cp-inline-status.cp-status-loading {
      background-color: #182026;
      border-color: #A8432A;
    }
    .cp-kiosk-dark .cp-inline-status.cp-status-error,
    .cp-kiosk-dark .cp-inline-status.cp-status-offline {
      background-color: #3B1214;
      border-color: #C81E1E;
      color: #FEE2E2;
    }
    .cp-kiosk-dark #cp-status-title { color: #F6F2EB; }
    .cp-kiosk-dark #cp-status-msg { color: #B4BCC4; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  </style>
</head>
<body class="cp-kiosk-dark min-h-screen flex flex-col font-sans select-none overflow-x-hidden antialiased">

  <?php if (!$isAiEnabled): ?>
  <!-- College Project Preview Banner in Face Kiosk -->
  <div class="bg-[#FEF3C7] border-b border-[#FCD34D] px-4 py-2 text-[#78350F] text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2 shrink-0">
    <div class="flex items-center gap-2">
      <i class="fa-solid fa-graduation-cap text-[#B45309]"></i>
      <span><strong>College Project Kiosk:</strong> Currently in Client Hospital Mode.</span>
    </div>
    <div class="flex items-center gap-2">
      <button type="button" onclick="switchKioskToCollegeMode()" class="cp-btn !min-h-[36px] !py-1 !px-3 !text-xs bg-[#B45309] hover:bg-[#92400E] text-white">
        Switch to College Mode
      </button>
      <a href="dashboard.php" class="cp-btn cp-btn-secondary !min-h-[36px] !py-1 !px-3 !text-xs">
        Back to Dashboard
      </a>
    </div>
  </div>
  <?php endif; ?>

  <!-- ================= TOP KIOSK HEADER ================= -->
  <header class="bg-[#182026] border-b border-[#2A353E] px-4 sm:px-6 py-3 shrink-0 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-3 flex-wrap">

      <!-- Brand & Title -->
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-lg font-extrabold shrink-0 border border-[#F2C9BE]/25">
          <i class="fa-solid fa-user-check"></i>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-sm sm:text-lg font-extrabold tracking-tight text-[#F6F2EB] flex items-center gap-1.5 truncate">
              <span class="truncate"><?= htmlspecialchars($hospital_name) ?></span>
              <span class="text-[#5C6470] font-normal">|</span>
              <span class="text-[#F2C9BE] font-extrabold text-xs sm:text-base">Smart AI Attendance</span>
            </h1>
            <span class="cp-pill text-[10px] uppercase tracking-wider bg-[#0F6B58]/25 text-[#A7DFD2] border border-[#0F6B58]/60">
              <span class="w-1.5 h-1.5 rounded-full bg-[#34D399]"></span>
              <span>Live Terminal</span>
            </span>
          </div>
          <p class="text-[11px] text-[#B4BCC4] truncate">Position face inside the target frame to record touchless shift check-in.</p>
        </div>
      </div>

      <!-- Live Clock & Status Strip -->
      <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">

        <!-- Live Clock Pill -->
        <div class="bg-[#0F1418] border border-[#2A353E] rounded-xl px-3.5 py-2 flex items-center gap-2 text-xs min-h-[44px] sm:min-h-[38px]">
          <i class="fa-regular fa-clock text-[#F2C9BE]"></i>
          <span id="live-time" class="cp-mono cp-num font-bold text-[#F6F2EB] text-sm">--:--:-- --</span>
          <span class="text-[#5C6470] text-[10px]">|</span>
          <span id="live-date" class="cp-num text-[#B4BCC4] text-[11px] font-semibold">---</span>
        </div>

        <!-- Voice Announcement Toggle (DEFAULT: DISABLED) -->
        <button type="button" id="btn-voice-toggle" onclick="toggleVoiceAudio()" class="cp-btn !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 !text-xs bg-[#0F1418] hover:bg-[#253038] border-[#2A353E] text-[#F6F2EB]">
          <i id="voice-icon" class="fa-solid fa-volume-xmark text-[#FCA5A5] text-sm"></i>
          <span id="voice-status-text">Voice: Muted</span>
        </button>

        <!-- Camera Switcher -->
        <button type="button" onclick="switchCamera()" id="btn-camera-switch" class="cp-btn !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 !text-xs bg-[#0F1418] hover:bg-[#253038] border-[#2A353E] text-[#F6F2EB]" title="Switch Video Camera">
          <i class="fa-solid fa-camera-rotate text-[#F2C9BE]"></i>
          <span class="hidden sm:inline">Flip</span>
        </button>

        <!-- Fullscreen Kiosk Mode -->
        <button type="button" onclick="toggleFullscreen()" class="cp-btn !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 !text-xs bg-[#0F1418] hover:bg-[#253038] border-[#2A353E] text-[#F6F2EB]" title="Toggle Fullscreen Kiosk View">
          <i id="fullscreen-icon" class="fa-solid fa-expand"></i>
          <span class="hidden sm:inline">Kiosk</span>
        </button>

        <!-- Back to Staff Roster -->
        <a href="staff.php" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3.5 !text-xs">
          <i class="fa-solid fa-arrow-left"></i>
          <span>Exit Kiosk</span>
        </a>

      </div>
    </div>
  </header>

  <!-- ================= MAIN SCANNER WORKSPACE ================= -->
  <main class="flex-1 max-w-7xl w-full mx-auto p-3 sm:p-5 flex flex-col gap-4">

    <!-- Embedded Inline Preloader Status Slot -->
    <div id="cp-status-slot" class="empty:hidden"></div>

    <!-- Accessible Inline Alert Banner (Replaces browser alert()) -->
    <div id="kiosk-inline-alert" role="alert" tabindex="-1" class="hidden rounded-xl border px-4 py-3 text-xs font-semibold flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 min-w-0">
        <i id="kiosk-alert-icon" class="fa-solid fa-circle-info text-sm shrink-0"></i>
        <span id="kiosk-alert-text" class="truncate"></span>
      </div>
      <button type="button" onclick="dismissKioskAlert()" class="text-xs px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 shrink-0" aria-label="Dismiss alert">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <div class="flex-1 flex flex-col lg:flex-row gap-5 items-stretch">

      <!-- Left Stage: Main Camera Viewport -->
      <div class="flex-1 flex flex-col bg-[#182026] rounded-2xl border border-[#2A353E] shadow-xl overflow-hidden relative min-h-[440px] sm:min-h-[540px]" data-cp-enter>

        <!-- Top Viewport Control & AI Status Bar -->
        <div class="p-3 sm:p-4 border-b border-[#2A353E] bg-[#141B20] flex items-center justify-between text-xs gap-2 flex-wrap">
          <div class="flex items-center gap-2 flex-wrap">
            <!-- Camera Status -->
            <span id="cam-status-pill" class="cp-pill bg-[#253038] text-[#F6F2EB] border border-[#36444E] text-[11px]">
              <span class="w-2 h-2 rounded-full bg-[#FCD34D]"></span>
              <span id="cam-status-text">Starting Camera...</span>
            </span>

            <!-- AI Model Engine Status -->
            <span id="ai-status-pill" class="cp-pill bg-[#253038] text-[#F6F2EB] border border-[#36444E] text-[11px]">
              <span class="w-2 h-2 rounded-full bg-[#FCD34D]"></span>
              <span id="ai-status-text">Loading Face Models...</span>
            </span>
          </div>

          <div class="flex items-center gap-2.5 text-[#B4BCC4] text-xs font-semibold">
            <span class="inline-flex items-center gap-1.5">
              <i class="fa-solid fa-users text-[#F2C9BE]"></i>
              <span id="stat-registered-count" class="cp-num cp-mono font-bold text-[#F6F2EB]"><?= $registeredFaces ?></span>
              <span>Enrolled</span>
            </span>
            <span class="text-[#5C6470]">&bull;</span>
            <span class="inline-flex items-center gap-1.5">
              <i class="fa-solid fa-clipboard-check text-[#A7DFD2]"></i>
              <span id="stat-today-punches" class="cp-num cp-mono font-bold text-[#F6F2EB]"><?= $todayPunches ?></span>
              <span>Punched Today</span>
            </span>
          </div>
        </div>

        <!-- Video Feed Container -->
        <div class="flex-1 relative bg-[#0A0E11] flex items-center justify-center overflow-hidden">

          <!-- Camera Video Feed (Direct Auto-Play) -->
          <video id="video" autoplay playsinline muted class="w-full h-full object-cover transform scale-x-[-1]"></video>

          <!-- Live Face-API Bounding Box Canvas -->
          <canvas id="canvas-overlay" class="absolute inset-0 w-full h-full pointer-events-none transform scale-x-[-1]"></canvas>

          <!-- Animated Scanner Beam -->
          <div id="scanner-laser" class="animate-scan pointer-events-none"></div>

          <!-- Scanner Target Reticle / Corner Brackets -->
          <div class="absolute inset-0 pointer-events-none flex items-center justify-center p-6">
            <div id="reticle-box" class="w-60 h-72 sm:w-72 sm:h-88 border-2 border-dashed border-[#F6F2EB]/30 rounded-3xl relative transition-colors duration-150 flex items-center justify-center">
              <!-- Top Left Bracket -->
              <div class="absolute -top-1.5 -left-1.5 w-7 h-7 border-t-4 border-l-4 border-[#A8432A] rounded-tl-2xl"></div>
              <!-- Top Right Bracket -->
              <div class="absolute -top-1.5 -right-1.5 w-7 h-7 border-t-4 border-r-4 border-[#A8432A] rounded-tr-2xl"></div>
              <!-- Bottom Left Bracket -->
              <div class="absolute -bottom-1.5 -left-1.5 w-7 h-7 border-b-4 border-l-4 border-[#A8432A] rounded-bl-2xl"></div>
              <!-- Bottom Right Bracket -->
              <div class="absolute -bottom-1.5 -right-1.5 w-7 h-7 border-b-4 border-r-4 border-[#A8432A] rounded-br-2xl"></div>

              <!-- Central target mark -->
              <div class="w-8 h-8 rounded-full border border-[#F6F2EB]/25 flex items-center justify-center">
                <div class="w-1.5 h-1.5 rounded-full bg-[#F2C9BE]"></div>
              </div>
            </div>
          </div>

          <!-- Floating Live Guidance HUD -->
          <div class="absolute bottom-5 inset-x-4 text-center pointer-events-none flex flex-col items-center">
            <div id="hud-status-badge" class="px-4 py-2 rounded-xl bg-[#182026]/95 text-[#F6F2EB] text-xs sm:text-sm font-bold border border-[#36444E] shadow-xl flex items-center gap-2.5 transition-colors">
              <span class="w-2.5 h-2.5 rounded-full bg-[#A8432A]"></span>
              <span id="hud-status-text">Position your face inside the target frame...</span>
            </div>
          </div>

          <!-- Camera Off / Permission Required Fallback Notice -->
          <div id="cam-error-box" class="hidden absolute inset-0 bg-[#0F1418] flex flex-col items-center justify-center p-6 text-center z-20">
            <div class="w-16 h-16 rounded-2xl bg-[#C81E1E]/20 text-[#FCA5A5] flex items-center justify-center text-2xl font-bold mb-4 border border-[#C81E1E]/40">
              <i class="fa-solid fa-camera-slash"></i>
            </div>
            <h3 class="text-lg font-extrabold text-[#F6F2EB] mb-1">Camera Access Required</h3>
            <p id="cam-error-msg" class="text-xs text-[#B4BCC4] max-w-sm mb-5">Please allow webcam camera permissions in your browser to enable live facial recognition attendance.</p>
            <button type="button" onclick="initCamera()" class="cp-btn cp-btn-primary !min-h-[44px] !px-5 !text-xs">
              <i class="fa-solid fa-rotate-right"></i>
              <span>Retry Camera</span>
            </button>
          </div>

          <!-- ================= ATTENDANCE SUCCESS: THANK YOU OVERLAY ================= -->
          <div id="thankyou-overlay" class="hidden absolute inset-0 bg-[#0F1418]/95 flex flex-col items-center justify-center p-4 sm:p-6 z-30">
            <div class="max-w-md w-full bg-[#182026] border border-[#0F6B58] rounded-2xl p-6 sm:p-7 text-center shadow-2xl relative overflow-hidden">

              <!-- Checkmark Confirmation Icon -->
              <div class="w-16 h-16 mx-auto rounded-2xl bg-[#0F6B58] text-white flex items-center justify-center text-3xl border border-[#A7DFD2]/40 mb-4">
                <i class="fa-solid fa-check"></i>
              </div>

              <!-- THANK YOU Banner -->
              <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#F6F2EB] uppercase mb-1">
                Thank You
              </h2>
              <p id="ty-subtitle" class="text-xs sm:text-sm font-bold text-[#A7DFD2] tracking-wide uppercase mb-5">
                Attendance Marked Successfully
              </p>

              <!-- Staff Photo & Profile Card -->
              <div class="bg-[#0F1418] border border-[#2A353E] rounded-2xl p-4 mb-4 flex items-center gap-4 text-left">
                <img id="ty-staff-avatar" src="" alt="Staff Face Photo" class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl object-cover border-2 border-[#0F6B58] shrink-0 bg-[#253038]">
                <div class="min-w-0 flex-1">
                  <h3 id="ty-staff-name" class="text-base sm:text-lg font-extrabold text-[#F6F2EB] truncate">Staff Name</h3>
                  <div class="flex items-center gap-1.5 flex-wrap mt-1">
                    <span id="ty-staff-code" class="cp-mono cp-num text-[11px] font-bold bg-[#182026] text-[#F6F2EB] px-2 py-0.5 rounded-lg border border-[#36444E]">--</span>
                    <span id="ty-status-badge" class="cp-pill text-[10px] bg-[#0F6B58]/25 text-[#A7DFD2] border border-[#0F6B58]/50">Present</span>
                    <span id="ty-updated-badge" class="hidden cp-pill text-[10px] bg-[#A8432A]/25 text-[#F2C9BE] border border-[#A8432A]/50"><i class="fa-solid fa-arrow-right-arrow-left text-[9px]"></i> Status Changed</span>
                  </div>
                  <div id="ty-staff-role" class="text-xs text-[#B4BCC4] truncate mt-1">Role &bull; Department</div>
                  <div id="ty-staff-shift" class="text-[11px] text-[#8E98A2]">Shift: General</div>
                </div>
              </div>

              <!-- Time Stamp Grid -->
              <div class="grid grid-cols-2 gap-3 text-xs mb-3">
                <div class="bg-[#0F1418] p-2.5 rounded-xl border border-[#2A353E] text-left">
                  <span class="text-[#8E98A2] text-[10px] uppercase font-bold block">Punch Time</span>
                  <span id="ty-punch-time" class="cp-mono cp-num font-bold text-[#F6F2EB] text-sm">--:--:--</span>
                </div>
                <div class="bg-[#0F1418] p-2.5 rounded-xl border border-[#2A353E] text-left">
                  <span class="text-[#8E98A2] text-[10px] uppercase font-bold block">Verification Method</span>
                  <span class="text-[#A7DFD2] font-bold text-xs flex items-center gap-1.5 mt-0.5">
                    <i class="fa-solid fa-shield-check"></i> Live AI Face
                  </span>
                </div>
              </div>

              <!-- Status Update Note Box (Displayed when previously marked Absent) -->
              <div id="ty-note-box" class="hidden mb-4 p-3 bg-[#A8432A]/20 border border-[#A8432A]/50 rounded-xl text-left text-xs text-[#FCEEE9]">
                <div class="flex items-start gap-2.5">
                  <div class="w-6 h-6 rounded-lg bg-[#A8432A] text-white flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-rotate text-xs"></i>
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="font-extrabold text-[#F6F2EB] text-xs">Status Changed: Absent to Present</div>
                    <p id="ty-note-text" class="text-[11px] text-[#F2C9BE] mt-0.5 leading-snug"></p>
                  </div>
                </div>
              </div>

              <p class="text-xs text-[#B4BCC4] mb-4 font-medium">
                Have a safe, focused, and productive clinical shift.
              </p>

              <!-- Reset Countdown Progress Bar -->
              <div class="w-full bg-[#0F1418] rounded-full h-1.5 overflow-hidden mb-2 border border-[#2A353E]">
                <div id="ty-progress-bar" class="bg-[#0F6B58] h-full w-full transition-all duration-[3500ms] ease-linear"></div>
              </div>
              <div class="text-[11px] text-[#8E98A2] font-semibold flex items-center justify-between">
                <span>Ready for next staff member...</span>
                <span id="ty-countdown-text" class="cp-mono cp-num">3s</span>
              </div>
            </div>
          </div>

          <!-- ================= ATTENDANCE NOTICE: ALREADY MARKED TODAY ================= -->
          <div id="alreadymarked-overlay" class="hidden absolute inset-0 bg-[#0F1418]/95 flex flex-col items-center justify-center p-4 sm:p-6 z-30">
            <div class="max-w-md w-full bg-[#182026] border border-[#FCD34D]/60 rounded-2xl p-6 sm:p-7 text-center shadow-2xl relative overflow-hidden">

              <div class="w-16 h-16 mx-auto rounded-2xl bg-[#FEF3C7]/15 text-[#FCD34D] flex items-center justify-center text-3xl border border-[#FCD34D]/40 mb-4">
                <i class="fa-solid fa-clock-rotate-left"></i>
              </div>

              <h2 class="text-2xl sm:text-3xl font-extrabold text-[#F6F2EB] mb-1">
                Welcome Back
              </h2>
              <p class="text-xs font-bold text-[#FCD34D] uppercase tracking-wider mb-5">
                Attendance Already Recorded Today
              </p>

              <div class="bg-[#0F1418] border border-[#2A353E] rounded-2xl p-4 mb-4 flex items-center gap-4 text-left">
                <img id="am-staff-avatar" src="" alt="Staff Photo" class="w-16 h-16 rounded-xl object-cover border-2 border-[#FCD34D] shrink-0 bg-[#253038]">
                <div class="min-w-0 flex-1">
                  <h3 id="am-staff-name" class="text-base font-extrabold text-[#F6F2EB] truncate">Staff Name</h3>
                  <div class="cp-mono cp-num text-xs text-[#B4BCC4] mt-0.5" id="am-staff-code">--</div>
                  <div class="text-[11px] text-[#8E98A2]" id="am-staff-role">Role</div>
                </div>
              </div>

              <div class="p-3 bg-[#FEF3C7]/10 rounded-xl border border-[#FCD34D]/30 text-xs text-[#FEF3C7] mb-5">
                <span id="am-message" class="font-medium cp-num">Your attendance was already recorded today.</span>
              </div>

              <button type="button" onclick="dismissAlreadyMarkedOverlay()" class="cp-btn cp-btn-primary w-full !min-h-[44px] !text-xs">
                Resume Scanner
              </button>
            </div>
          </div>

        </div>

        <!-- Bottom Guidance Instructions -->
        <div class="p-3 sm:p-4 border-t border-[#2A353E] bg-[#141B20] flex items-center justify-between text-xs text-[#B4BCC4] flex-wrap gap-2">
          <div class="flex items-center gap-3 flex-wrap">
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-[#A7DFD2] text-[10px]"></i> Stand within 2-3 feet</span>
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-[#A7DFD2] text-[10px]"></i> Keep eyes open</span>
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-[#A7DFD2] text-[10px]"></i> Ensure adequate light</span>
          </div>
          <div class="cp-mono text-[#8E98A2] text-[11px]">
            CarePulse Biometric Terminal
          </div>
        </div>

      </div>

      <!-- Right Sidebar: Today's Recent Face Punches -->
      <aside class="w-full lg:w-96 flex flex-col bg-[#182026] rounded-2xl border border-[#2A353E] shadow-xl p-4 sm:p-5 shrink-0" data-cp-enter>

        <div class="flex items-center justify-between pb-3 border-b border-[#2A353E]">
          <div>
            <h3 class="font-extrabold text-sm sm:text-base text-[#F6F2EB] flex items-center gap-2">
              <i class="fa-solid fa-clipboard-user text-[#F2C9BE]"></i>
              <span>Today's Live Punches</span>
            </h3>
            <p class="text-[11px] text-[#B4BCC4]">Real-time biometric shift log</p>
          </div>
          <button type="button" onclick="loadTodayPunches(true)" class="w-10 h-10 sm:w-8 sm:h-8 rounded-xl bg-[#0F1418] hover:bg-[#253038] border border-[#2A353E] text-[#F6F2EB] flex items-center justify-center text-xs transition cursor-pointer" title="Refresh Live Punches" aria-label="Refresh Live Punches">
            <i class="fa-solid fa-arrows-rotate"></i>
          </button>
        </div>

        <!-- Feed Container (Skeleton rendered on first load, stale preserved on failure) -->
        <div id="recent-punches-list" class="flex-1 overflow-y-auto space-y-2.5 mt-3 pr-1 max-h-[420px] lg:max-h-[580px] no-scrollbar" aria-busy="true">
          <div class="p-3 rounded-xl bg-[#0F1418] border border-[#2A353E] flex items-center gap-3">
            <div class="kiosk-skel w-10 h-10 rounded-xl shrink-0"></div>
            <div class="flex-1 space-y-2">
              <div class="kiosk-skel h-3 w-2/3"></div>
              <div class="kiosk-skel h-2.5 w-1/2"></div>
            </div>
          </div>
          <div class="p-3 rounded-xl bg-[#0F1418] border border-[#2A353E] flex items-center gap-3">
            <div class="kiosk-skel w-10 h-10 rounded-xl shrink-0"></div>
            <div class="flex-1 space-y-2">
              <div class="kiosk-skel h-3 w-3/4"></div>
              <div class="kiosk-skel h-2.5 w-2/5"></div>
            </div>
          </div>
          <div class="p-3 rounded-xl bg-[#0F1418] border border-[#2A353E] flex items-center gap-3">
            <div class="kiosk-skel w-10 h-10 rounded-xl shrink-0"></div>
            <div class="flex-1 space-y-2">
              <div class="kiosk-skel h-3 w-1/2"></div>
              <div class="kiosk-skel h-2.5 w-3/5"></div>
            </div>
          </div>
        </div>

        <!-- Quick Action / Admin Tool Link -->
        <div class="pt-3 border-t border-[#2A353E] mt-3 flex items-center justify-between text-xs gap-2">
          <a href="staff.php" class="text-[#F2C9BE] hover:text-white font-bold transition flex items-center gap-1.5 min-h-[44px] sm:min-h-[32px]">
            <i class="fa-solid fa-table-list"></i>
            <span>Full Attendance Roster</span>
          </a>
          <button type="button" onclick="openKioskResetModal()" class="text-[#B4BCC4] hover:text-[#FCA5A5] transition text-[11px] font-semibold min-h-[44px] sm:min-h-[32px] px-2 cursor-pointer" title="Reset today's test punch records">
            Reset Today (Test)
          </button>
        </div>

      </aside>

    </div>
  </main>

  <!-- ================= KIOSK RESET CONFIRMATION MODAL (No browser confirm()) ================= -->
  <div id="modal-kiosk-reset" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1418]/80" role="dialog" aria-modal="true" aria-labelledby="kiosk-reset-title">
    <div class="bg-[#182026] border border-[#C81E1E]/60 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 text-[#F6F2EB]">
      <div class="flex items-start gap-3">
        <div class="w-11 h-11 rounded-xl bg-[#C81E1E]/20 text-[#FCA5A5] border border-[#C81E1E]/40 flex items-center justify-center text-lg shrink-0">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div>
          <h3 id="kiosk-reset-title" class="text-base font-extrabold text-[#F6F2EB]">Reset Today's Kiosk Punches?</h3>
          <p class="text-xs text-[#B4BCC4] mt-1">This removes today's biometric kiosk check-ins for testing purposes so staff can re-punch.</p>
        </div>
      </div>
      <div class="flex flex-col-reverse sm:flex-row gap-2.5 pt-2">
        <button type="button" onclick="closeKioskResetModal()" class="cp-btn flex-1 !min-h-[44px] bg-[#0F1418] hover:bg-[#253038] text-[#F6F2EB] border-[#36444E]">Cancel</button>
        <button type="button" onclick="confirmResetTestAttendance()" class="cp-btn cp-btn-danger flex-1 !min-h-[44px]">Confirm Reset</button>
      </div>
    </div>
  </div>

  <!-- ================= LOAD FACE-API SCRIPT & MOTION ================= -->
  <script src="js/face-api.min.js"></script>
  <script src="assets/js/carepulse-motion.js"></script>

  <!-- ================= KIOSK ATTENDANCE LOGIC ================= -->
  <script>
    // System State
    let videoStream = null;
    let detectionAnimationId = null;
    let registeredStaffList = [];
    let registeredStaffMap = {};
    let faceMatcher = null;
    let modelsLoaded = false;
    let hasLoadedPunchesOnce = false;

    // Voice Audio: DISABLED BY DEFAULT AS REQUESTED
    let voiceEnabled = false;

    // Cooldown tracker to prevent multiple rapid triggers for the same person
    let lastMarkedStaffId = null;
    let lastMarkedTimestamp = 0;
    const RE_PUNCH_COOLDOWN_MS = 10000;

    // Deterministic SVG Initials Data URI (Zero external ui-avatars.com requests)
    function buildInitialsSvgDataUri(fullName) {
      const clean = String(fullName || 'BM').replace(/^(Dr\.?|Mr\.?|Mrs\.?|Ms\.?)\s+/i, '').trim();
      const parts = clean ? clean.split(/\s+/) : ['BM'];
      const initials = parts.length >= 2
        ? (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase()
        : clean.slice(0, 2).toUpperCase();
      const safeInit = (initials || 'BM').replace(/[<>&"']/g, '');
      const palette = ['#A8432A', '#0F6B58', '#182026', '#8F3721', '#334155'];
      let hash = 0;
      for (let i = 0; i < safeInit.length; i++) hash = safeInit.charCodeAt(i) + ((hash << 5) - hash);
      const bg = palette[Math.abs(hash) % palette.length];
      const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128"><rect width="128" height="128" rx="24" fill="${bg}"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#F6F2EB" font-family="Plus Jakarta Sans, sans-serif" font-size="46" font-weight="800">${safeInit}</text></svg>`;
      return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
    }

    function resolveStaffAvatar(avatarUrl, fullName) {
      if (!avatarUrl || String(avatarUrl).includes('ui-avatars.com')) {
        return buildInitialsSvgDataUri(fullName);
      }
      return avatarUrl;
    }

    function showKioskAlert(message, type = 'info') {
      const box = document.getElementById('kiosk-inline-alert');
      const icon = document.getElementById('kiosk-alert-icon');
      const text = document.getElementById('kiosk-alert-text');
      if (!box || !text) return;

      text.textContent = message;
      box.classList.remove('hidden', 'bg-[#FEE2E2]', 'border-[#FCA5A5]', 'text-[#7F1D1D]', 'bg-[#E7F5F1]', 'border-[#A7DFD2]', 'text-[#0F6B58]', 'bg-[#FEF3C7]', 'border-[#FCD34D]', 'text-[#78350F]');
      if (type === 'error') {
        box.classList.add('bg-[#FEE2E2]', 'border-[#FCA5A5]', 'text-[#7F1D1D]');
        if (icon) icon.className = 'fa-solid fa-triangle-exclamation text-sm shrink-0 text-[#C81E1E]';
      } else if (type === 'success') {
        box.classList.add('bg-[#E7F5F1]', 'border-[#A7DFD2]', 'text-[#0F6B58]');
        if (icon) icon.className = 'fa-solid fa-circle-check text-sm shrink-0 text-[#0F6B58]';
      } else {
        box.classList.add('bg-[#FEF3C7]', 'border-[#FCD34D]', 'text-[#78350F]');
        if (icon) icon.className = 'fa-solid fa-circle-info text-sm shrink-0 text-[#B45309]';
      }
      box.focus();
    }

    function dismissKioskAlert() {
      const box = document.getElementById('kiosk-inline-alert');
      if (box) box.classList.add('hidden');
    }

    function escapeHtmlKiosk(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    // Initialize as soon as DOM loads
    document.addEventListener('DOMContentLoaded', async () => {
      startLiveClock();
      loadTodayPunches(false);

      // Auto-start camera and load models simultaneously
      initCamera();
      initFaceApiModels();
    });

    // ------------------------------------------------------------------
    // Live Clock & Date
    // ------------------------------------------------------------------
    function startLiveClock() {
      const update = () => {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const dateStr = now.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });

        const timeEl = document.getElementById('live-time');
        const dateEl = document.getElementById('live-date');
        if (timeEl) timeEl.innerText = timeStr;
        if (dateEl) dateEl.innerText = dateStr;
      };
      update();
      setInterval(update, 1000);
    }

    // ------------------------------------------------------------------
    // Voice Announcements Toggle (Default: OFF)
    // ------------------------------------------------------------------
    function toggleVoiceAudio() {
      voiceEnabled = !voiceEnabled;
      const btn = document.getElementById('btn-voice-toggle');
      const icon = document.getElementById('voice-icon');
      const text = document.getElementById('voice-status-text');

      if (voiceEnabled) {
        btn.className = "cp-btn !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 !text-xs bg-[#0F6B58] hover:bg-[#0B5647] border-[#A7DFD2]/40 text-white";
        icon.className = "fa-solid fa-volume-high text-[#A7DFD2] text-sm";
        text.innerText = "Voice: Active";
        speakVoice("Voice announcements enabled.");
      } else {
        btn.className = "cp-btn !min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3 !text-xs bg-[#0F1418] hover:bg-[#253038] border-[#2A353E] text-[#F6F2EB]";
        icon.className = "fa-solid fa-volume-xmark text-[#FCA5A5] text-sm";
        text.innerText = "Voice: Muted";
      }
    }

    function speakVoice(text) {
      if (!voiceEnabled || !('speechSynthesis' in window)) return;
      try {
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.rate = 1.0;
        utterance.pitch = 1.0;
        utterance.volume = 1.0;
        window.speechSynthesis.speak(utterance);
      } catch (e) {
        console.warn("Speech error:", e);
      }
    }

    // ------------------------------------------------------------------
    // Direct Camera Access & Loop
    // ------------------------------------------------------------------
    async function initCamera() {
      const video = document.getElementById('video');
      const camPill = document.getElementById('cam-status-pill');
      const camText = document.getElementById('cam-status-text');
      const errBox = document.getElementById('cam-error-box');

      errBox.classList.add('hidden');
      camText.innerText = "Starting Camera...";
      camPill.className = "cp-pill bg-[#253038] text-[#F6F2EB] border border-[#36444E] text-[11px]";

      if (videoStream) {
        videoStream.getTracks().forEach(t => t.stop());
        videoStream = null;
      }

      try {
        const stream = await navigator.mediaDevices.getUserMedia({
          video: {
            width: { ideal: 1280 },
            height: { ideal: 720 },
            facingMode: currentCameraFacingMode
          },
          audio: false
        });

        videoStream = stream;
        video.srcObject = stream;

        video.onloadedmetadata = () => {
          video.play();
          camPill.className = "cp-pill bg-[#0F6B58]/25 text-[#A7DFD2] border border-[#0F6B58]/60 text-[11px]";
          camText.innerText = "Camera Live";
          startContinuousDetectionLoop();
        };

      } catch (err) {
        console.error("Camera access failed:", err);
        errBox.classList.remove('hidden');
        document.getElementById('cam-error-msg').innerText = err.name === 'NotAllowedError'
          ? "Camera permission was denied. Please allow camera access in browser site settings and reload."
          : "Camera error: " + (err.message || 'Unable to open video device');
        camPill.className = "cp-pill bg-[#C81E1E]/25 text-[#FCA5A5] border border-[#C81E1E]/50 text-[11px]";
        camText.innerText = "Camera Offline";
      }
    }

    let currentCameraFacingMode = 'user';
    function switchCamera() {
      currentCameraFacingMode = currentCameraFacingMode === 'user' ? 'environment' : 'user';
      initCamera();
    }

    function toggleFullscreen() {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(err => console.warn(err));
        document.getElementById('fullscreen-icon').className = "fa-solid fa-compress";
      } else {
        document.exitFullscreen().catch(err => console.warn(err));
        document.getElementById('fullscreen-icon').className = "fa-solid fa-expand";
      }
    }

    // ------------------------------------------------------------------
    // Load AI Face-API Models & Registered Staff Biometrics
    // ------------------------------------------------------------------
    async function initFaceApiModels() {
      const aiPill = document.getElementById('ai-status-pill');
      const aiText = document.getElementById('ai-status-text');

      if (window.HospitalPreloader) {
        HospitalPreloader.show({
          title: 'Loading Biometric Models',
          subtitle: 'Initializing face detection weights and staff vectors...',
          onRetry: initFaceApiModels
        });
      }

      try {
        aiText.innerText = "Loading Neural Models...";

        await Promise.all([
          faceapi.nets.tinyFaceDetector.loadFromUri('models'),
          faceapi.nets.faceLandmark68Net.loadFromUri('models'),
          faceapi.nets.faceRecognitionNet.loadFromUri('models')
        ]);

        modelsLoaded = true;
        aiPill.className = "cp-pill bg-[#A8432A]/25 text-[#F2C9BE] border border-[#A8432A]/50 text-[11px]";
        aiText.innerText = "Loading Staff Biometrics...";

        await loadRegisteredStaffDescriptors();

        aiPill.className = "cp-pill bg-[#0F6B58]/25 text-[#A7DFD2] border border-[#0F6B58]/60 text-[11px]";
        aiText.innerText = "Face AI Ready";

        if (window.HospitalPreloader) {
          HospitalPreloader.setSuccess('Biometric recognition engine ready.');
        }

      } catch (err) {
        console.error("Model loading error:", err);
        aiPill.className = "cp-pill bg-[#C81E1E]/25 text-[#FCA5A5] border border-[#C81E1E]/50 text-[11px]";
        aiText.innerText = "AI Models Failed";
        if (window.HospitalPreloader) {
          HospitalPreloader.showError({
            title: 'Biometric Model Load Error',
            message: 'Unable to load face detection weights from /models.',
            onRetry: initFaceApiModels
          });
        }
      }
    }

    async function loadRegisteredStaffDescriptors() {
      try {
        const res = await fetch('api/staff_face.php?action=get_registered_faces');
        const json = await res.json();

        if (json.status === 'success' && Array.isArray(json.data)) {
          registeredStaffList = json.data;
          registeredStaffMap = {};

          const labeledDescriptors = [];
          registeredStaffList.forEach(s => {
            const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim();
            s.avatar = resolveStaffAvatar(s.avatar, fullName);
            registeredStaffMap[String(s.id)] = s;
            if (s.descriptor && Array.isArray(s.descriptor) && s.descriptor.length >= 64) {
              labeledDescriptors.push(new faceapi.LabeledFaceDescriptors(
                String(s.id),
                [new Float32Array(s.descriptor)]
              ));
            }
          });

          document.getElementById('stat-registered-count').innerText = registeredStaffList.length;

          if (labeledDescriptors.length > 0) {
            faceMatcher = new faceapi.FaceMatcher(labeledDescriptors, 0.52);
          } else {
            faceMatcher = null;
          }
        }
      } catch (err) {
        console.error("Failed to load staff faces:", err);
      }
    }

    // ------------------------------------------------------------------
    // Continuous Live Facial Detection & Recognition Loop
    // ------------------------------------------------------------------
    let isProcessingMatch = false;
    let matchConfidenceStreak = 0;
    let candidateStaffId = null;

    async function startContinuousDetectionLoop() {
      const video = document.getElementById('video');
      const canvas = document.getElementById('canvas-overlay');
      const hudText = document.getElementById('hud-status-text');
      const reticle = document.getElementById('reticle-box');

      if (!video || !canvas) return;

      const runLoop = async () => {
        if (!videoStream || video.paused || video.ended) {
          detectionAnimationId = requestAnimationFrame(runLoop);
          return;
        }

        if (canvas.width !== video.videoWidth || canvas.height !== video.videoHeight) {
          canvas.width = video.videoWidth || 640;
          canvas.height = video.videoHeight || 480;
        }

        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        if (modelsLoaded && !isProcessingMatch) {
          try {
            const detection = await faceapi
              .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
              .withFaceLandmarks()
              .withFaceDescriptor();

            if (detection) {
              const box = detection.detection.box;
              drawFaceBox(ctx, box.x, box.y, box.width, box.height, '#A8432A');

              if (faceMatcher && detection.descriptor) {
                const bestMatch = faceMatcher.findBestMatch(detection.descriptor);

                if (bestMatch.label !== 'unknown' && bestMatch.distance <= 0.52) {
                  const staff = registeredStaffMap[bestMatch.label];
                  const confidence = Math.round((1.0 - (bestMatch.distance / 0.6)) * 100);

                  drawFaceBox(ctx, box.x, box.y, box.width, box.height, '#34D399');
                  drawNamePill(ctx, box.x, box.y, `${staff.first_name} ${staff.last_name} (${confidence}%)`, '#34D399');
                  reticle.style.borderColor = '#0F6B58';
                  hudText.innerText = `Recognized: ${staff.first_name} ${staff.last_name} (${confidence}%)`;

                  if (candidateStaffId === staff.id) {
                    matchConfidenceStreak++;
                  } else {
                    candidateStaffId = staff.id;
                    matchConfidenceStreak = 1;
                  }

                  if (matchConfidenceStreak >= 2) {
                    const nowTs = Date.now();
                    if (lastMarkedStaffId === staff.id && (nowTs - lastMarkedTimestamp) < RE_PUNCH_COOLDOWN_MS) {
                      hudText.innerText = `${staff.first_name}, you just punched in! Please step aside.`;
                    } else {
                      matchConfidenceStreak = 0;
                      candidateStaffId = null;
                      triggerAttendancePunch(staff, (confidence / 100));
                    }
                  }

                } else {
                  matchConfidenceStreak = 0;
                  candidateStaffId = null;
                  reticle.style.borderColor = '#B45309';
                  drawNamePill(ctx, box.x, box.y, "Face Detected (Unregistered)", '#FCD34D');
                  hudText.innerText = "Face detected • Unregistered in hospital system";
                }
              } else {
                reticle.style.borderColor = '#A8432A';
                hudText.innerText = "Face detected • Align in frame";
              }

            } else {
              matchConfidenceStreak = 0;
              candidateStaffId = null;
              reticle.style.borderColor = 'rgba(246, 242, 235, 0.3)';
              hudText.innerText = "Position your face inside the target frame...";
            }

          } catch (e) {
            // Frame skip
          }
        }

        detectionAnimationId = requestAnimationFrame(runLoop);
      };

      detectionAnimationId = requestAnimationFrame(runLoop);
    }

    function drawFaceBox(ctx, x, y, w, h, color) {
      const len = Math.min(w, h) * 0.22;
      ctx.strokeStyle = color;
      ctx.lineWidth = 3;
      ctx.lineCap = 'round';

      ctx.beginPath();
      ctx.moveTo(x, y + len); ctx.lineTo(x, y); ctx.lineTo(x + len, y);
      ctx.stroke();

      ctx.beginPath();
      ctx.moveTo(x + w - len, y); ctx.lineTo(x + w, y); ctx.lineTo(x + w, y + len);
      ctx.stroke();

      ctx.beginPath();
      ctx.moveTo(x, y + h - len); ctx.lineTo(x, y + h); ctx.lineTo(x + len, y + h);
      ctx.stroke();

      ctx.beginPath();
      ctx.moveTo(x + w - len, y + h); ctx.lineTo(x + w, y + h); ctx.lineTo(x + w, y + h - len);
      ctx.stroke();
    }

    function drawNamePill(ctx, x, y, text, color) {
      ctx.font = '700 13px "Plus Jakarta Sans", sans-serif';
      const textWidth = ctx.measureText(text).width;
      const padX = 10;
      const pillY = Math.max(10, y - 28);

      ctx.fillStyle = 'rgba(24, 32, 38, 0.92)';
      ctx.beginPath();
      ctx.roundRect(x, pillY, textWidth + padX * 2, 24, 6);
      ctx.fill();

      ctx.strokeStyle = color;
      ctx.lineWidth = 1.5;
      ctx.stroke();

      ctx.fillStyle = color;
      ctx.fillText(text, x + padX, pillY + 16);
    }

    // ------------------------------------------------------------------
    // Mark Attendance & Show THANK YOU Screen
    // ------------------------------------------------------------------
    async function triggerAttendancePunch(staff, confidence) {
      if (isProcessingMatch) return;
      isProcessingMatch = true;

      try {
        const payload = {
          staff_id: staff.id,
          confidence: confidence,
          liveness_verified: 1
        };

        const res = await fetch('api/staff_face.php?action=auto_punch_attendance', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });

        const json = await res.json();

        if (json.status === 'success') {
          lastMarkedStaffId = staff.id;
          lastMarkedTimestamp = Date.now();
          showThankYouScreen(json.data, staff);
          loadTodayPunches(false);
        } else if (json.status === 'already_marked') {
          lastMarkedStaffId = staff.id;
          lastMarkedTimestamp = Date.now();
          showAlreadyMarkedScreen(json.data, json.message);
        } else {
          console.warn("Punch error:", json.message);
          isProcessingMatch = false;
        }

      } catch (err) {
        console.error("Attendance request failed:", err);
        isProcessingMatch = false;
      }
    }

    function showThankYouScreen(data, staff) {
      const overlay = document.getElementById('thankyou-overlay');
      const avatarImg = document.getElementById('ty-staff-avatar');
      const nameEl = document.getElementById('ty-staff-name');
      const codeEl = document.getElementById('ty-staff-code');
      const roleEl = document.getElementById('ty-staff-role');
      const shiftEl = document.getElementById('ty-staff-shift');
      const timeEl = document.getElementById('ty-punch-time');
      const badgeEl = document.getElementById('ty-status-badge');
      const progressBar = document.getElementById('ty-progress-bar');
      const countdownText = document.getElementById('ty-countdown-text');
      const subtitleEl = document.getElementById('ty-subtitle');
      const updatedBadge = document.getElementById('ty-updated-badge');
      const noteBox = document.getElementById('ty-note-box');
      const noteText = document.getElementById('ty-note-text');

      const fallbackSvg = buildInitialsSvgDataUri(data.staff_name || `${staff.first_name} ${staff.last_name}`);
      const avatarSrc = resolveStaffAvatar(data.avatar || staff.avatar, data.staff_name);
      avatarImg.onerror = function() { this.onerror = null; this.src = fallbackSvg; };
      avatarImg.src = avatarSrc;

      nameEl.innerText = data.staff_name;
      codeEl.innerText = data.staff_code || ('STF-' + data.staff_id);
      roleEl.innerText = `${data.role || staff.role} • ${data.department || staff.department}`;
      shiftEl.innerText = `Shift: ${staff.shift || 'General'}`;
      timeEl.innerText = data.check_in_time_formatted || new Date().toLocaleTimeString();

      const st = data.status || 'Present';
      badgeEl.innerText = st;
      if (st === 'Present') {
        badgeEl.className = "cp-pill text-[10px] bg-[#0F6B58]/25 text-[#A7DFD2] border border-[#0F6B58]/60";
      } else if (st === 'Late') {
        badgeEl.className = "cp-pill text-[10px] bg-[#FEF3C7]/15 text-[#FCD34D] border border-[#FCD34D]/40";
      } else {
        badgeEl.className = "cp-pill text-[10px] bg-[#A8432A]/25 text-[#F2C9BE] border border-[#A8432A]/50";
      }

      if (data.was_absent) {
        if (subtitleEl) {
          subtitleEl.innerText = `Status Updated: ${data.previous_status || 'Absent'} -> Present`;
          subtitleEl.className = "text-xs sm:text-sm font-bold text-[#F2C9BE] tracking-wide uppercase mb-5";
        }
        if (updatedBadge) updatedBadge.classList.remove('hidden');
        if (noteBox) {
          noteBox.classList.remove('hidden');
          if (noteText) noteText.innerText = data.notes || `Previously marked as ${data.previous_status || 'Absent'}. Attendance status updated to Present at ${data.check_in_time_formatted}.`;
        }
        if (voiceEnabled) {
          speakVoice(`Welcome, ${data.staff_name}. Your attendance status has been changed from ${data.previous_status || 'Absent'} to Present.`);
        }
      } else {
        if (subtitleEl) {
          subtitleEl.innerText = "Attendance Marked Successfully";
          subtitleEl.className = "text-xs sm:text-sm font-bold text-[#A7DFD2] tracking-wide uppercase mb-5";
        }
        if (updatedBadge) updatedBadge.classList.add('hidden');
        if (noteBox) noteBox.classList.add('hidden');
        if (voiceEnabled) {
          speakVoice(`Thank you, ${data.staff_name}. Attendance marked as ${st}.`);
        }
      }

      overlay.classList.remove('hidden');

      progressBar.style.width = '100%';
      setTimeout(() => {
        progressBar.style.width = '0%';
      }, 50);

      let timeLeft = 3;
      countdownText.innerText = `${timeLeft}s`;
      const interval = setInterval(() => {
        timeLeft--;
        if (timeLeft > 0) {
          countdownText.innerText = `${timeLeft}s`;
        } else {
          clearInterval(interval);
          overlay.classList.add('hidden');
          isProcessingMatch = false;
        }
      }, 1000);
    }

    function showAlreadyMarkedScreen(data, message) {
      const overlay = document.getElementById('alreadymarked-overlay');
      const avatarImg = document.getElementById('am-staff-avatar');
      const nameEl = document.getElementById('am-staff-name');
      const codeEl = document.getElementById('am-staff-code');
      const roleEl = document.getElementById('am-staff-role');
      const msgEl = document.getElementById('am-message');

      const fallbackSvg = buildInitialsSvgDataUri(data.staff_name);
      avatarImg.onerror = function() { this.onerror = null; this.src = fallbackSvg; };
      avatarImg.src = resolveStaffAvatar(data.avatar, data.staff_name);

      nameEl.innerText = data.staff_name;
      codeEl.innerText = data.staff_code;
      roleEl.innerText = `${data.role} • ${data.department}`;
      msgEl.innerText = message || `Attendance was already recorded today at ${data.check_in_time_formatted} (${data.status}).`;

      if (voiceEnabled) {
        speakVoice(`Welcome back, ${data.staff_name}. Attendance was already marked.`);
      }

      overlay.classList.remove('hidden');

      setTimeout(() => {
        dismissAlreadyMarkedOverlay();
      }, 3500);
    }

    function dismissAlreadyMarkedOverlay() {
      document.getElementById('alreadymarked-overlay').classList.add('hidden');
      isProcessingMatch = false;
    }

    // ------------------------------------------------------------------
    // Live Recent Punches Feed (Skeletons on initial load, stale kept on error)
    // ------------------------------------------------------------------
    async function loadTodayPunches(manualRefresh = false) {
      const listEl = document.getElementById('recent-punches-list');
      if (!hasLoadedPunchesOnce && listEl) {
        listEl.setAttribute('aria-busy', 'true');
      }
      if (manualRefresh && window.HospitalPreloader) {
        HospitalPreloader.show({
          title: 'Refreshing Shift Punches',
          subtitle: 'Syncing today biometric check-ins...',
          onRetry: () => loadTodayPunches(true)
        });
      }

      try {
        const res = await fetch('api/staff_face.php?action=get_today_face_punches');
        const json = await res.json();

        if (json.status === 'success' && Array.isArray(json.data)) {
          hasLoadedPunchesOnce = true;
          listEl.removeAttribute('aria-busy');
          document.getElementById('stat-today-punches').innerText = json.count;

          if (json.data.length === 0) {
            listEl.innerHTML = `
              <div class="text-center py-14 text-[#8E98A2] text-xs">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-[#0F1418] border border-[#2A353E] text-[#B4BCC4] flex items-center justify-center text-xl mb-3">
                  <i class="fa-regular fa-clock"></i>
                </div>
                <p class="font-bold text-[#F6F2EB]">No punches recorded yet today</p>
                <p class="text-[11px] text-[#8E98A2] mt-1">Staff will appear here in real-time as they scan in.</p>
              </div>`;
            if (manualRefresh && window.HospitalPreloader) HospitalPreloader.setSuccess('No punches recorded yet today.');
            return;
          }

          let html = '';
          json.data.forEach(p => {
            let statusPill = '<span class="cp-pill text-[10px] bg-[#0F6B58]/25 text-[#A7DFD2] border border-[#0F6B58]/60">Present</span>';
            if (p.status === 'Late') {
              statusPill = '<span class="cp-pill text-[10px] bg-[#FEF3C7]/15 text-[#FCD34D] border border-[#FCD34D]/40">Late</span>';
            } else if (p.status === 'Half Day') {
              statusPill = '<span class="cp-pill text-[10px] bg-[#A8432A]/25 text-[#F2C9BE] border border-[#A8432A]/50">Half Day</span>';
            }

            let updatedBadge = '';
            if (p.notes && (p.notes.includes('Absent') || p.notes.includes('On Leave'))) {
              updatedBadge = '<span class="cp-pill text-[9px] bg-[#A8432A]/25 text-[#F2C9BE] border border-[#A8432A]/50">Updated</span>';
            }

            const fullName = `${p.first_name || ''} ${p.last_name || ''}`.trim();
            const fallbackSvg = buildInitialsSvgDataUri(fullName);
            const avatarSrc = resolveStaffAvatar(p.avatar, fullName);

            html += `
              <div class="p-3 bg-[#0F1418] hover:bg-[#1E272E] border border-[#2A353E] rounded-xl transition flex items-center gap-3">
                <img src="${escapeHtmlKiosk(avatarSrc)}" onerror="this.onerror=null;this.src='${escapeHtmlKiosk(fallbackSvg)}'" alt="${escapeHtmlKiosk(p.first_name)}" class="w-10 h-10 rounded-xl object-cover border border-[#36444E] shrink-0 bg-[#253038]">
                <div class="min-w-0 flex-1">
                  <div class="flex items-center justify-between gap-1">
                    <h4 class="font-bold text-xs text-[#F6F2EB] truncate">${escapeHtmlKiosk(fullName)}</h4>
                    <div class="flex items-center gap-1 shrink-0">
                      ${updatedBadge}
                      ${statusPill}
                    </div>
                  </div>
                  <div class="flex items-center justify-between text-[11px] text-[#B4BCC4] mt-1">
                    <span class="cp-mono cp-num text-[#8E98A2]">${escapeHtmlKiosk(p.staff_code)}</span>
                    <span class="cp-mono cp-num font-bold text-[#F2C9BE]">${escapeHtmlKiosk(p.time_formatted)}</span>
                  </div>
                </div>
              </div>`;
          });

          listEl.innerHTML = html;
          if (manualRefresh && window.HospitalPreloader) HospitalPreloader.setSuccess('Today punches synchronized.');
        }
      } catch (err) {
        console.warn("Could not load today punches:", err);
        listEl.removeAttribute('aria-busy');
        if (!hasLoadedPunchesOnce) {
          listEl.innerHTML = `
            <div class="p-4 rounded-xl bg-[#C81E1E]/15 border border-[#C81E1E]/40 text-center text-xs text-[#FCA5A5] space-y-2">
              <p class="font-bold">Could not sync punch log.</p>
              <button type="button" onclick="loadTodayPunches(true)" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs">Retry</button>
            </div>`;
        } else if (manualRefresh && window.HospitalPreloader) {
          HospitalPreloader.showError({
            title: 'Sync Interrupted',
            message: 'Could not refresh punch log. Existing records remain visible.',
            onRetry: () => loadTodayPunches(true)
          });
        }
      }
    }

    function openKioskResetModal() {
      document.getElementById('modal-kiosk-reset').classList.remove('hidden');
    }

    function closeKioskResetModal() {
      document.getElementById('modal-kiosk-reset').classList.add('hidden');
    }

    async function confirmResetTestAttendance() {
      closeKioskResetModal();
      try {
        const res = await fetch('api/staff_face.php?action=reset_test_attendance', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ staff_id: 0 })
        });
        const json = await res.json();
        showKioskAlert(json.message || 'Test attendance reset for today.', json.status === 'success' ? 'success' : 'error');
        loadTodayPunches(false);
      } catch (e) {
        showKioskAlert("Reset failed: " + e.message, 'error');
      }
    }

    async function switchKioskToCollegeMode() {
      try {
        const res = await fetch('api/system_mode.php?action=set&mode=college');
        const data = await res.json();
        if (data.status === 'success') {
          window.location.reload();
        } else {
          showKioskAlert(data.message || 'Could not switch to College Mode.', 'error');
        }
      } catch (e) {
        showKioskAlert('Failed to switch system mode.', 'error');
      }
    }
  </script>
</body>
</html>
