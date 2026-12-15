<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';
require_once 'auth.php';
require_once __DIR__ . '/includes/hospital_config.php';

$hospital_id = (int)($_SESSION['hospital_id'] ?? 1);

// Ensure the logged-in user is a staff member, or allow Admin preview mode
if (empty($_SESSION['staff_id'])) {
    if (isAdmin()) {
        $adminStaffQuery = $conn->query("SELECT id FROM staff WHERE (hospital_id = $hospital_id OR hospital_id IS NULL) AND status = 'Active' ORDER BY id ASC LIMIT 1");
        if ($adminStaffQuery && $asRow = $adminStaffQuery->fetch_assoc()) {
            $staff_id = (int)$asRow['id'];
        } else {
            include 'includes/header.php';
            echo '<div class="max-w-md mx-auto py-8"><div class="cp-card p-6 sm:p-8 text-center space-y-3"><div class="w-12 h-12 rounded-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center mx-auto text-lg"><i class="fa-solid fa-users-slash"></i></div><h2 class="text-base font-extrabold text-[#182026]">No Active Staff Found</h2><p class="text-xs text-[#4B5563]">No active staff members found. Please register staff in the Staff Directory first.</p><a href="staff.php" class="cp-btn cp-btn-primary w-full min-h-[44px]">Open Staff Directory</a></div></div>';
            include 'includes/footer.php';
            exit;
        }
    } else {
        header("Location: dashboard.php");
        exit;
    }
} else {
    $staff_id = (int)$_SESSION['staff_id'];
}

// Get Staff Info
$stmt = $conn->prepare("SELECT first_name, last_name, staff_code, role, shift, avatar FROM staff WHERE id = ? AND hospital_id = ?");
$stmt->bind_param("ii", $staff_id, $hospital_id);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();
if (!$staff) {
    include 'includes/header.php';
    echo '<div class="max-w-md mx-auto py-8"><div class="cp-card p-6 text-center space-y-3"><div class="w-12 h-12 rounded-xl bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] flex items-center justify-center mx-auto text-lg"><i class="fa-solid fa-circle-exclamation"></i></div><h2 class="text-base font-extrabold text-[#182026]">Staff Record Not Found</h2><p class="text-xs text-[#4B5563]">Could not locate an active staff profile for this session.</p><a href="dashboard.php" class="cp-btn cp-btn-secondary w-full min-h-[44px]">Return to Dashboard</a></div></div>';
    include 'includes/footer.php';
    exit;
}

$fullNameRaw = trim(($staff['first_name'] ?? '') . ' ' . ($staff['last_name'] ?? ''));
$fullName = htmlspecialchars($fullNameRaw ?: 'Staff Member');
$staffInitials = htmlspecialchars(cp_initials($fullNameRaw, 'BM'));
$avatarPath = trim((string)($staff['avatar'] ?? ''));

include 'includes/header.php';
?>

<div class="max-w-lg mx-auto w-full pb-24 md:pb-12 space-y-4">

  <!-- Focusable Inline Error Alert Banner (Replaces browser alert popups) -->
  <div id="selfie-error-summary" role="alert" tabindex="-1" class="hidden cp-card p-4 bg-[#FEE2E2] !border-[#FCA5A5] flex items-start justify-between gap-3">
    <div class="flex items-start gap-3">
      <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 text-base shrink-0"></i>
      <div>
        <h2 class="text-xs sm:text-sm font-extrabold text-[#991B1B]">Attendance Verification Notice</h2>
        <p id="selfie-error-text" class="text-xs text-[#7F1D1D] font-medium mt-0.5"></p>
      </div>
    </div>
    <button type="button" onclick="hideSelfieError()" class="w-8 h-8 rounded-lg text-[#991B1B] hover:bg-white/70 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Dismiss alert">
      <i class="fa-solid fa-xmark text-xs"></i>
    </button>
  </div>

  <!-- Inline Face Enrollment Prompt (Shown when staff has not enrolled biometric descriptor yet) -->
  <div id="selfie-enroll-prompt" role="status" class="hidden cp-card p-4 sm:p-5 bg-[#FEF3C7] !border-[#FCD34D] space-y-3">
    <div class="flex items-start gap-3">
      <div class="w-10 h-10 rounded-xl bg-white border border-[#FCD34D] text-[#B45309] flex items-center justify-center shrink-0">
        <i class="fa-solid fa-user-check"></i>
      </div>
      <div class="min-w-0 flex-1">
        <h2 class="text-sm font-extrabold text-[#78350F]">Face Biometrics Not Enrolled</h2>
        <p class="text-xs text-[#78350F] mt-0.5 leading-relaxed">Register your face descriptor in the Face Recognition Lab before punching attendance with the selfie terminal.</p>
      </div>
    </div>
    <div class="flex flex-col sm:flex-row gap-2">
      <a href="staff.php?tab=biometrics" class="cp-btn cp-btn-primary flex-1 min-h-[44px]">
        <i class="fa-solid fa-camera"></i>
        <span>Open Face Lab</span>
      </a>
      <button type="button" onclick="document.getElementById('selfie-enroll-prompt').classList.add('hidden')" class="cp-btn cp-btn-secondary min-h-[44px]">
        Dismiss
      </button>
    </div>
  </div>

  <!-- Staff Identity & Shift Card -->
  <section class="cp-selfie-enter cp-card p-5 bg-white border-[#E2D9CC] space-y-4">
    <div class="flex items-center gap-4">
      <div class="w-16 h-16 rounded-2xl overflow-hidden border border-[#E2D9CC] bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center font-extrabold text-lg shrink-0">
        <?php if ($avatarPath !== ''): ?>
          <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= $fullName ?>" class="w-full h-full object-cover" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
          <span class="hidden w-full h-full flex items-center justify-center bg-[#FCEEE9] text-[#A8432A] font-extrabold text-lg"><?= $staffInitials ?></span>
        <?php else: ?>
          <span><?= $staffInitials ?></span>
        <?php endif; ?>
      </div>

      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-1.5 mb-1">
          <span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-[10px] cp-mono cp-num">
            <?= htmlspecialchars($staff['staff_code']) ?>
          </span>
          <span class="cp-pill bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] text-[10px]">
            Selfie Punch
          </span>
        </div>
        <h1 class="text-lg font-extrabold text-[#182026] tracking-tight truncate"><?= $fullName ?></h1>
        <p class="text-xs font-semibold text-[#4B5563] truncate"><?= htmlspecialchars($staff['role']) ?></p>
        <div class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[11px] font-semibold text-[#5C6470] cp-num">
          <i class="fa-regular fa-clock text-[#A8432A]"></i>
          <span>Shift: <?= htmlspecialchars($staff['shift'] ?: 'General') ?></span>
        </div>
      </div>
    </div>

    <div class="pt-3.5 border-t border-[#E2D9CC] flex flex-wrap items-center justify-between gap-2 text-xs">
      <span class="font-semibold text-[#4B5563] cp-num flex items-center gap-1.5">
        <i class="fa-regular fa-calendar text-[#A8432A]"></i>
        <span><?= date('D, M d, Y') ?></span>
      </span>
      <span id="attendanceStatus" class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-xs cp-num">
        <i class="fa-regular fa-hourglass-half"></i>
        <span>Checking status...</span>
      </span>
    </div>
  </section>

  <!-- Main Vertical Camera & GPS Geofence Punch Workspace -->
  <section id="actionArea" class="cp-selfie-enter cp-card p-5 sm:p-6 bg-white border-[#E2D9CC] flex flex-col">

    <!-- Initial Ready State -->
    <div id="initialState" class="w-full text-center py-4 space-y-5">
      <div class="w-20 h-20 mx-auto rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center">
        <i class="fa-solid fa-camera text-3xl"></i>
      </div>

      <div class="space-y-1.5 max-w-xs mx-auto">
        <h2 class="text-lg font-extrabold text-[#182026] tracking-tight">Verify Face &amp; Hospital Location</h2>
        <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
          Capture a live selfie within the hospital GPS perimeter to record your shift check-in automatically.
        </p>
      </div>

      <div class="grid grid-cols-2 gap-2.5 text-left">
        <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Step 1</div>
          <div class="text-xs font-bold text-[#182026] mt-0.5 flex items-center gap-1.5">
            <i class="fa-solid fa-location-dot text-[#0F6B58]"></i>
            <span>GPS Geofence</span>
          </div>
        </div>
        <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Step 2</div>
          <div class="text-xs font-bold text-[#182026] mt-0.5 flex items-center gap-1.5">
            <i class="fa-solid fa-user-check text-[#A8432A]"></i>
            <span>Face Match</span>
          </div>
        </div>
      </div>

      <button type="button" onclick="startAttendanceProcess()" class="cp-btn cp-btn-primary w-full min-h-[48px] text-sm">
        <i class="fa-solid fa-camera-retro"></i>
        <span>Capture &amp; Mark Attendance</span>
      </button>
    </div>

    <!-- Active Camera & Geofence Verification State -->
    <div id="cameraState" class="w-full flex flex-col gap-3.5 hidden">
      <div class="relative bg-[#182026] rounded-2xl overflow-hidden min-h-[320px] sm:min-h-[360px] border border-[#CBBFA9]">
        <video id="videoPreview" class="w-full h-full object-cover min-h-[320px] sm:min-h-[360px]" playsinline muted></video>
        <canvas id="overlayCanvas" class="absolute inset-0 w-full h-full pointer-events-none"></canvas>

        <div id="scanOverlay" class="absolute inset-0 border-2 border-dashed border-white/55 m-6 rounded-2xl pointer-events-none"></div>

        <div class="absolute bottom-3 left-0 right-0 text-center pointer-events-none px-4">
          <span id="faceStatus" class="bg-[#182026]/90 text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5 border border-white/20">
            Initializing Camera...
          </span>
        </div>
      </div>

      <!-- GPS Lock Status Card -->
      <div id="locStatusCard" class="rounded-xl p-3.5 border border-[#E2D9CC] bg-[#FAF7F2] transition-colors">
        <div class="flex items-center gap-3 text-sm font-semibold text-[#182026]">
          <div id="locIcon" class="w-9 h-9 rounded-xl bg-[#FEF3C7] text-[#B45309] border border-[#FCD34D] flex items-center justify-center shrink-0">
            <i class="fa-solid fa-location-dot"></i>
          </div>
          <div class="min-w-0 flex-1">
            <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">GPS Geofence Verification</div>
            <div id="locStatus" class="text-xs sm:text-sm font-bold text-[#182026] cp-num leading-tight mt-0.5">Checking hospital coordinates...</div>
          </div>
          <span id="locLockBadge" class="cp-pill bg-white text-[#5C6470] border border-[#E2D9CC] text-[10px] shrink-0">
            Acquiring
          </span>
        </div>
      </div>

      <button type="button" onclick="cancelProcess()" class="cp-btn cp-btn-secondary w-full min-h-[44px]">
        <i class="fa-solid fa-xmark"></i>
        <span>Cancel Verification</span>
      </button>
    </div>

    <!-- Verified / Completed State -->
    <div id="successState" class="w-full flex flex-col items-center justify-center hidden text-center py-4 space-y-5">
      <div class="w-20 h-20 bg-[#E7F5F1] text-[#0F6B58] rounded-2xl flex items-center justify-center text-4xl border border-[#A7DFD2]">
        <i class="fa-solid fa-circle-check"></i>
      </div>
      <div class="space-y-1">
        <h2 class="text-xl font-extrabold text-[#182026] tracking-tight">Attendance Verified</h2>
        <p class="text-xs sm:text-sm text-[#4B5563] font-medium">Your duty check-in has been recorded for today.</p>
      </div>

      <div class="bg-[#FAF7F2] rounded-xl p-4 w-full border border-[#E2D9CC] text-left space-y-2.5">
        <div class="flex items-center justify-between text-xs sm:text-sm">
          <span class="text-[#5C6470] font-semibold">Check-In Time</span>
          <span id="resultTime" class="font-bold text-[#182026] cp-mono cp-num">--:--</span>
        </div>
        <div class="pt-2 border-t border-[#E2D9CC] flex items-center justify-between text-xs sm:text-sm">
          <span class="text-[#5C6470] font-semibold">Duty Status</span>
          <span id="resultStatus" class="font-extrabold text-[#0F6B58]">Present</span>
        </div>
      </div>

      <a href="dashboard.php" class="cp-btn cp-btn-ink w-full min-h-[48px]">
        <i class="fa-solid fa-gauge-high"></i>
        <span>Go to Dashboard</span>
      </a>
    </div>

  </section>
</div>

<script src="js/face-api.min.js"></script>
<script src="js/selfie-attendance.js"></script>
<script>
    let isProcessing = false;
    let detectionInterval = null;
    let locData = null;
    let geoSettings = null;

    function showSelfieError(message) {
        const box = document.getElementById('selfie-error-summary');
        const txt = document.getElementById('selfie-error-text');
        if (txt) txt.textContent = message;
        if (box) {
            box.classList.remove('hidden');
            box.focus();
        }
    }

    function hideSelfieError() {
        const box = document.getElementById('selfie-error-summary');
        if (box) box.classList.add('hidden');
    }

    document.addEventListener("DOMContentLoaded", async () => {
        if (window.CarePulseMotion) {
            CarePulseMotion.staggerEnter('.cp-selfie-enter', { y: 12, duration: 0.24, stagger: 0.04 });
        }
        await fetchStatus();
    });

    async function fetchStatus() {
        if (window.HospitalPreloader) {
            HospitalPreloader.updateStatus('Checking today\'s attendance status...');
        }
        try {
            const res = await fetch('api/attendance_selfie.php?action=get_status');
            const data = await res.json();
            const badge = document.getElementById('attendanceStatus');
            if (data.status === 'success' && data.data) {
                const st = data.data.status || 'Present';
                const checkIn = data.data.check_in_time || '';
                if (st === 'Present') {
                    badge.className = "cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-xs cp-num";
                    badge.innerHTML = `<i class="fa-solid fa-circle-check"></i><span>Present (${checkIn})</span>`;
                } else if (st === 'Late') {
                    badge.className = "cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-xs cp-num";
                    badge.innerHTML = `<i class="fa-solid fa-clock text-[#B45309]"></i><span>Late (${checkIn})</span>`;
                } else if (st === 'Half Day') {
                    badge.className = "cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-xs cp-num";
                    badge.innerHTML = `<i class="fa-solid fa-circle-half-stroke text-[#B45309]"></i><span>Half Day (${checkIn})</span>`;
                } else {
                    badge.className = "cp-pill bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] text-xs cp-num";
                    badge.innerHTML = `<i class="fa-solid fa-circle-xmark"></i><span>${st}</span>`;
                }

                showState('successState');
                document.getElementById('resultTime').textContent = checkIn || '--:--';
                document.getElementById('resultStatus').textContent = st;
                if (window.HospitalPreloader) {
                    HospitalPreloader.setSuccess(`Today's attendance recorded: ${st}`);
                }
            } else {
                badge.className = "cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-xs cp-num";
                badge.innerHTML = `<i class="fa-regular fa-clock text-[#A8432A]"></i><span>Not Marked Yet</span>`;
                if (window.HospitalPreloader) {
                    HospitalPreloader.setSuccess('Ready for GPS and biometric check-in.');
                }
            }
        } catch (e) {
            console.error("Error fetching status:", e);
            if (window.HospitalPreloader) {
                HospitalPreloader.showError({
                    title: 'Status check interrupted',
                    message: 'Could not verify current attendance state.',
                    onRetry: fetchStatus
                });
            }
        }
    }

    function showState(stateId) {
        ['initialState', 'cameraState', 'successState'].forEach(id => {
            document.getElementById(id).classList.add('hidden');
        });
        document.getElementById(stateId).classList.remove('hidden');
    }

    async function startAttendanceProcess() {
        hideSelfieError();
        document.getElementById('selfie-enroll-prompt').classList.add('hidden');
        showState('cameraState');
        document.getElementById('faceStatus').textContent = 'Loading biometric models...';
        if (window.HospitalPreloader) {
            HospitalPreloader.show({
                title: 'Starting Attendance Terminal',
                subtitle: 'Loading geofence perimeter and face recognition models...'
            });
        }

        try {
            // 1. Fetch GeoFence
            const geoRes = await fetch('api/attendance_selfie.php?action=get_geofence');
            const geoJson = await geoRes.json();
            if (geoJson.status === 'success') {
                geoSettings = geoJson.data;
            } else {
                throw new Error("Could not load hospital geofence settings.");
            }

            // 2. Fetch Face Descriptor
            const faceRes = await fetch('api/attendance_selfie.php?action=get_face_descriptor');
            const faceJson = await faceRes.json();
            if (faceJson.status === 'success' && faceJson.data) {
                registeredDescriptor = faceJson.data;
            } else {
                if (window.HospitalPreloader) {
                    HospitalPreloader.setSuccess('Enrollment needed before biometric check-in.');
                }
                document.getElementById('selfie-enroll-prompt').classList.remove('hidden');
                cancelProcess();
                return;
            }

            // 3. Start Location Check in parallel
            startLocationCheck();

            // 4. Load Models & Start Camera
            await loadFaceApiModels();
            document.getElementById('faceStatus').textContent = 'Starting camera...';

            const video = document.getElementById('videoPreview');
            await startCamera(video);

            video.addEventListener('loadedmetadata', () => {
                const canvas = document.getElementById('overlayCanvas');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
            });

            document.getElementById('faceStatus').textContent = 'Scanning face...';
            if (window.HospitalPreloader) {
                HospitalPreloader.setSuccess('Camera and GPS geofence active.');
            }
            isProcessing = true;
            detectionLoop();

        } catch (e) {
            showSelfieError(e.message || 'Unable to start biometric camera.');
            if (window.HospitalPreloader) {
                HospitalPreloader.showError({
                    title: 'Terminal Error',
                    message: e.message || 'Could not initialize attendance verification.',
                    onRetry: startAttendanceProcess
                });
            }
            cancelProcess();
        }
    }

    async function startLocationCheck() {
        const locCard = document.getElementById('locStatusCard');
        const locIcon = document.getElementById('locIcon');
        const locStatus = document.getElementById('locStatus');
        const locBadge = document.getElementById('locLockBadge');
        try {
            locData = await checkLocation(geoSettings.latitude, geoSettings.longitude, geoSettings.radius_meters);
            if (locData.withinRange) {
                locCard.className = "rounded-xl p-3.5 border border-[#A7DFD2] bg-[#E7F5F1] transition-colors";
                locIcon.className = "w-9 h-9 rounded-xl bg-white text-[#0F6B58] border border-[#A7DFD2] flex items-center justify-center shrink-0";
                locIcon.innerHTML = '<i class="fa-solid fa-location-dot"></i>';
                locStatus.textContent = `Within hospital perimeter (${locData.distance}m)`;
                locStatus.className = "text-xs sm:text-sm font-bold text-[#0F6B58] cp-num leading-tight mt-0.5";
                if (locBadge) {
                    locBadge.className = "cp-pill bg-white text-[#0F6B58] border border-[#A7DFD2] text-[10px] shrink-0";
                    locBadge.innerHTML = '<i class="fa-solid fa-lock"></i><span>GPS Lock</span>';
                }
            } else {
                locCard.className = "rounded-xl p-3.5 border border-[#FCA5A5] bg-[#FEE2E2] transition-colors";
                locIcon.className = "w-9 h-9 rounded-xl bg-white text-[#C81E1E] border border-[#FCA5A5] flex items-center justify-center shrink-0";
                locIcon.innerHTML = '<i class="fa-solid fa-location-dot"></i>';
                locStatus.textContent = `Outside perimeter (${locData.distance}m away)`;
                locStatus.className = "text-xs sm:text-sm font-bold text-[#991B1B] cp-num leading-tight mt-0.5";
                if (locBadge) {
                    locBadge.className = "cp-pill bg-white text-[#C81E1E] border border-[#FCA5A5] text-[10px] shrink-0";
                    locBadge.textContent = 'Out of Range';
                }
            }
        } catch (e) {
            locCard.className = "rounded-xl p-3.5 border border-[#FCA5A5] bg-[#FEE2E2] transition-colors";
            locIcon.className = "w-9 h-9 rounded-xl bg-white text-[#C81E1E] border border-[#FCA5A5] flex items-center justify-center shrink-0";
            locIcon.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i>';
            locStatus.textContent = "Location Error: " + e.message;
            locStatus.className = "text-xs sm:text-sm font-bold text-[#991B1B] leading-tight mt-0.5";
            if (locBadge) {
                locBadge.className = "cp-pill bg-white text-[#C81E1E] border border-[#FCA5A5] text-[10px] shrink-0";
                locBadge.textContent = 'GPS Error';
            }
            locData = null;
        }
    }

    async function detectionLoop() {
        if (!isProcessing) return;

        const video = document.getElementById('videoPreview');
        const canvas = document.getElementById('overlayCanvas');
        const faceBadge = document.getElementById('faceStatus');

        try {
            const result = await detectAndMatchFace(video);

            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            if (result.detected) {
                const box = result.box;
                ctx.lineWidth = 4;
                if (result.matched) {
                    ctx.strokeStyle = '#0F6B58';
                    faceBadge.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>Face Verified</span>';
                    faceBadge.className = "bg-[#0F6B58] text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5 border border-[#A7DFD2]";

                    if (locData && locData.withinRange) {
                        isProcessing = false;
                        await submitAttendance(result.confidence);
                        return;
                    }
                } else {
                    ctx.strokeStyle = '#C81E1E';
                    faceBadge.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>Face mismatch</span>';
                    faceBadge.className = "bg-[#C81E1E] text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5 border border-[#FCA5A5]";
                }

                ctx.strokeRect(box.x, box.y, box.width, box.height);
            } else {
                faceBadge.textContent = 'Position face inside frame';
                faceBadge.className = "bg-[#182026]/90 text-white text-xs font-bold px-3.5 py-1.5 rounded-full inline-flex items-center gap-1.5 border border-white/20";
            }

        } catch (e) {
            console.error(e);
        }

        if (isProcessing) {
            requestAnimationFrame(detectionLoop);
        }
    }

    async function submitAttendance(confidence) {
        document.getElementById('faceStatus').textContent = 'Submitting attendance...';
        stopCamera();
        if (window.HospitalPreloader) {
            HospitalPreloader.show({
                title: 'Recording Attendance',
                subtitle: 'Saving verified face match and GPS coordinates...'
            });
        }

        try {
            const payload = {
                action: 'mark',
                face_verified: true,
                face_confidence: confidence,
                location_verified: true,
                latitude: locData.lat,
                longitude: locData.lng
            };

            const res = await fetch('api/attendance_selfie.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const json = await res.json();

            if (json.status === 'success') {
                showState('successState');
                document.getElementById('resultTime').textContent = json.data.check_in_time;
                document.getElementById('resultStatus').textContent = json.data.status;
                if (typeof showToast === 'function') {
                    showToast('Attendance Marked', 'Verified selfie & GPS check-in saved.', 'success');
                }
                fetchStatus();
            } else {
                showSelfieError(json.message || 'Could not record attendance.');
                if (window.HospitalPreloader) {
                    HospitalPreloader.showError({
                        title: 'Attendance Failed',
                        message: json.message || 'Server rejected verification.'
                    });
                }
                cancelProcess();
            }
        } catch (e) {
            showSelfieError('Submission error: ' + e.message);
            if (window.HospitalPreloader) {
                HospitalPreloader.showError({
                    title: 'Network Error',
                    message: 'Submission error: ' + e.message
                });
            }
            cancelProcess();
        }
    }

    function cancelProcess() {
        isProcessing = false;
        stopCamera();
        showState('initialState');
    }

    window.addEventListener('beforeunload', stopCamera);
</script>

<?php include 'includes/footer.php'; ?>
