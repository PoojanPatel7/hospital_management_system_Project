<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/hospital_config.php';

$current_page = basename($_SERVER['PHP_SELF']);
$hospital_name = $_SESSION['hospital_name'] ?? CP_HOSPITAL_FULL_NAME;

$isStaff = isStaff();
$isAdmin = isAdmin();
$staffName = $_SESSION['staff_name'] ?? 'Staff Member';
$staffRole = $_SESSION['staff_role'] ?? 'Staff';

$userName = $isAdmin ? ($_SESSION['username'] ?? 'Gopalbhai') : $staffName;
$userRole = $isAdmin ? 'Hospital Owner & Super Administrator' : $staffRole;
$userInitial = strtoupper(substr($userName ?: 'U', 0, 1));

// Sync user avatar & personal UI preferences from database
$cpUserPrefs = [];
$userAvatarUrl = '';
$cpHospId = (int)($_SESSION['hospital_id'] ?? 1);
$cpStaffId = (int)($_SESSION['staff_id'] ?? 0);
$cpPrefUserType = $cpStaffId > 0 ? 'staff' : 'admin';
$cpPrefUserId = $cpStaffId > 0 ? $cpStaffId : $cpHospId;
if (isset($conn) && $conn instanceof mysqli) {
    $uPrefStmt = @$conn->prepare("SELECT pref_key, pref_value FROM user_preferences WHERE hospital_id = ? AND user_type = ? AND user_id = ?");
    if ($uPrefStmt) {
        $uPrefStmt->bind_param("isi", $cpHospId, $cpPrefUserType, $cpPrefUserId);
        $uPrefStmt->execute();
        $uPrefRes = $uPrefStmt->get_result();
        while ($pr = $uPrefRes->fetch_assoc()) {
            $cpUserPrefs[$pr['pref_key']] = (string)$pr['pref_value'];
        }
        $uPrefStmt->close();
    }
    if ($cpStaffId > 0) {
        $avStmt = @$conn->prepare("SELECT avatar, (avatar_data IS NOT NULL AND LENGTH(avatar_data) > 0) AS has_blob FROM staff WHERE id = ? LIMIT 1");
        if ($avStmt) {
            $avStmt->bind_param("i", $cpStaffId);
            $avStmt->execute();
            $avRow = $avStmt->get_result()->fetch_assoc();
            $avStmt->close();
            if (!empty($avRow['has_blob'])) {
                $userAvatarUrl = 'api/file.php?staff_id=' . $cpStaffId;
            } elseif (!empty($avRow['avatar']) && strpos($avRow['avatar'], 'uploads/') !== false) {
                $userAvatarUrl = $avRow['avatar'];
            }
        }
    } elseif (!empty($cpUserPrefs['admin_avatar_path'])) {
        $userAvatarUrl = $cpUserPrefs['admin_avatar_path'];
    }
}

$canUpload = hasPermission($conn, 'can_upload');
$canViewFiles = hasPermission($conn, 'can_view_files');
$canViewPatients = hasPermission($conn, 'can_view_patients');
$canManageAppts = hasPermission($conn, 'can_manage_appointments');
$canAssignTokens = hasPermission($conn, 'can_assign_tokens');
$canGenerateQR = hasPermission($conn, 'can_generate_qr');
$canConsultOnline = hasPermission($conn, 'can_consult_online');
$canDownloadPdf = hasPermission($conn, 'can_download_pdf');
$canEditPatients = hasPermission($conn, 'can_edit_patients');
$canEditFiles = hasPermission($conn, 'can_edit_files');
$canDeleteFiles = hasPermission($conn, 'can_delete_files');

// System Mode (Client Mode vs College Project AI Mode)
$systemMode = getSystemMode($conn);
$isAiEnabled = ($systemMode === 'college');

// Active group detection for top header nav
$isOverviewActive = in_array($current_page, ['dashboard.php', 'beds.php', 'queue.php']);
$isFrontDeskActive = in_array($current_page, ['index.php', 'patients.php', 'patient_profile.php', 'patient_file_view.php', 'history.php']);
$isAppointmentsActive = in_array($current_page, ['appointments.php', 'doctor_slots.php', 'online_consult.php']);
$isStaffActive = in_array($current_page, ['doctors.php', 'staff.php', 'face_attendance.php', 'selfie_attendance.php']);
$isSystemActive = in_array($current_page, ['settings.php', 'ai_logs.php', 'ai_training_dashboard.php', 'guide.php', 'about.php']);

$pageTitles = [
    'dashboard.php' => 'Command Dashboard',
    'beds.php' => 'Live Bed Observation',
    'index.php' => 'Reception Desk',
    'patients.php' => 'Patients & Files',
    'patient_profile.php' => 'Patient Dossier',
    'patient_file_view.php' => 'Clinical File Viewer',
    'history.php' => 'Medical Records',
    'queue.php' => 'Live OPD Queue',
    'appointments.php' => 'Appointments',
    'doctor_slots.php' => 'Doctor Slot Timings',
    'doctors.php' => 'Doctors Directory',
    'staff.php' => 'Staff & Attendance',
    'face_attendance.php' => 'Smart AI Attendance',
    'selfie_attendance.php' => 'Selfie Attendance',
    'online_consult.php' => 'Online Consultations',
    'ai_training_dashboard.php' => 'AI Training Lab',
    'ai_logs.php' => 'AI Chat Logs',
    'profile.php' => 'My Profile & Preferences',
    'settings.php' => 'Hospital Settings',
    'guide.php' => 'System User Guide',
    'about.php' => 'About Hospital'
];
$currentPageTitle = $pageTitles[$current_page] ?? 'CarePulse OS';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="csrf-token" content="<?php echo htmlspecialchars($cpCsrfToken ?? cp_csrf_token()); ?>" />
  <title><?php echo htmlspecialchars($currentPageTitle . ' | ' . $hospital_name); ?></title>

  <?php include_once __DIR__ . '/pwa_meta.php'; ?>

  <!-- Early Layout Mode, Density & Privacy Mode Init (Prevents FOUC on PC) -->
  <script>
    (function() {
      try {
        var dbPrefs = <?php echo json_encode($cpUserPrefs ?? [], JSON_UNESCAPED_SLASHES); ?>;
        var mode = dbPrefs.layout_mode || localStorage.getItem('hms_pc_layout_mode') || 'sidebar';
        var collapsed = (dbPrefs.sidebar_collapsed !== undefined)
          ? (dbPrefs.sidebar_collapsed === '1')
          : (localStorage.getItem('hms_sidebar_collapsed') === 'true');
        var priv = (dbPrefs.privacy_mode !== undefined)
          ? (dbPrefs.privacy_mode === '1')
          : (localStorage.getItem('cp_privacy_mode') === '1');
        var density = dbPrefs.density || localStorage.getItem('cp_density') || 'comfortable';

        if (dbPrefs.layout_mode) localStorage.setItem('hms_pc_layout_mode', dbPrefs.layout_mode);
        if (dbPrefs.sidebar_collapsed !== undefined) localStorage.setItem('hms_sidebar_collapsed', collapsed ? 'true' : 'false');
        if (dbPrefs.privacy_mode !== undefined) localStorage.setItem('cp_privacy_mode', priv ? '1' : '0');
        if (dbPrefs.density) localStorage.setItem('cp_density', density);
        if (dbPrefs.sound_alerts !== undefined) localStorage.setItem('cp_sound_alerts', dbPrefs.sound_alerts);

        if (mode === 'sidebar') {
          document.documentElement.classList.add('pc-layout-sidebar');
          if (collapsed) document.documentElement.classList.add('pc-sidebar-collapsed');
        } else {
          document.documentElement.classList.add('pc-layout-header');
        }
        if (priv) {
          document.documentElement.classList.add('cp-privacy-mode');
        }
        if (density === 'compact') {
          document.documentElement.classList.add('cp-density-compact');
        }
      } catch(e) {}
    })();
  </script>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="js/data-loader.js?v=<?php echo @filemtime(__DIR__ . '/../js/data-loader.js') ?: '1'; ?>"></script>

  <style>
    .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #CBBFA9; border-radius: 9999px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #A89A82; }

    .no-scrollbar::-webkit-scrollbar { display: none !important; width: 0 !important; height: 0 !important; }
    .no-scrollbar { -ms-overflow-style: none !important; scrollbar-width: none !important; }

    .header-dropdown-container { position: relative; }
    .header-dropdown-container::after {
      content: ''; position: absolute; left: 0; right: 0; top: 100%; height: 12px; z-index: 45; pointer-events: auto;
    }
    .header-dropdown-menu { pointer-events: auto; }
    .header-dropdown-menu::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 12px; z-index: 45; pointer-events: auto;
    }

    @media (min-width: 1024px) {
      .header-dropdown-container:hover > .header-dropdown-menu {
        display: block !important; opacity: 1 !important; visibility: visible !important;
        transform: translateY(0) scale(1) !important; pointer-events: auto !important;
      }
      .header-dropdown-container:hover .header-dropdown-chevron { transform: rotate(180deg) !important; }
    }

    @media (min-width: 768px) {
      #app-bottom-navbar, nav#app-bottom-navbar {
        display: none !important; visibility: hidden !important; opacity: 0 !important; pointer-events: none !important;
        height: 0 !important; width: 0 !important; overflow: hidden !important; position: fixed !important; bottom: -9999px !important;
      }
    }
    @media (max-width: 767.98px) {
      #app-bottom-navbar { display: block !important; }
    }

    /* Solid Bone White Modals & Popups */
    div[id^="modal-"] > div:not([class*="bg-slate-900"]):not([class*="bg-black"]):not([class*="bg-slate-950"]):not([class*="fixed"]):not([class*="pointer-events-none"]),
    div[id$="-modal"] > div:not([class*="bg-slate-900"]):not([class*="bg-black"]):not([class*="bg-slate-950"]):not([class*="fixed"]):not([class*="pointer-events-none"]),
    .modal-dialog > .modal-content {
      background-color: #ffffff !important;
    }

    /* Flexible PC Layout System: Sidebar vs Top Header */
    #desktop-pc-sidebar { display: none; }

    @media (min-width: 1024px) {
      #desktop-pc-sidebar {
        position: fixed; top: 0; bottom: 0; left: 0; z-index: 45;
        background-color: #FFFFFF; border-right: 1px solid #E2D9CC;
        transition: transform 180ms cubic-bezier(0.2, 0.8, 0.2, 1);
      }
      html.pc-layout-sidebar #desktop-pc-sidebar { display: flex !important; width: 16.25rem; }
      html.pc-layout-sidebar #desktop-pc-topbar { padding-left: 16.25rem !important; }
      html.pc-layout-sidebar #main-content-wrapper { padding-left: 16.25rem !important; }
      html.pc-layout-sidebar .header-mode-nav,
      html.pc-layout-sidebar .header-mode-brand { display: none !important; }
      html.pc-layout-sidebar .sidebar-mode-nav-toggle { display: flex !important; }
      html.pc-layout-sidebar #btn-layout-toggle-header { display: inline-flex !important; }
      html.pc-layout-sidebar #btn-layout-toggle-sidebar { display: none !important; }

      html.pc-layout-sidebar.pc-sidebar-collapsed #desktop-pc-sidebar { width: 4.5rem !important; }
      html.pc-layout-sidebar.pc-sidebar-collapsed #desktop-pc-topbar { padding-left: 4.5rem !important; }
      html.pc-layout-sidebar.pc-sidebar-collapsed #main-content-wrapper { padding-left: 4.5rem !important; }
      html.pc-layout-sidebar.pc-sidebar-collapsed .sidebar-expanded-item,
      html.pc-layout-sidebar.pc-sidebar-collapsed .sidebar-group-title,
      html.pc-layout-sidebar.pc-sidebar-collapsed .sidebar-brand-text,
      html.pc-layout-sidebar.pc-sidebar-collapsed .sidebar-user-text { display: none !important; }
      html.pc-layout-sidebar.pc-sidebar-collapsed .sidebar-nav-item { justify-content: center !important; padding-left: 0 !important; padding-right: 0 !important; }
      html.pc-layout-sidebar.pc-sidebar-collapsed #sidebar-collapse-icon { transform: rotate(180deg) !important; }
      html.pc-layout-sidebar.pc-sidebar-collapsed .sidebar-nav-item { position: relative; }
      html.pc-layout-sidebar.pc-sidebar-collapsed .sidebar-nav-item:hover::after {
        content: attr(data-tooltip); position: absolute; left: 100%; top: 50%; transform: translateY(-50%);
        margin-left: 10px; padding: 5px 10px; background: #182026; color: #FFFFFF; font-size: 11px; font-weight: 700;
        white-space: nowrap; border-radius: 8px; box-shadow: 0 6px 16px rgba(24, 32, 38, 0.22); z-index: 60; pointer-events: none;
      }

      html.pc-layout-header #desktop-pc-sidebar { display: none !important; }
      html.pc-layout-header #desktop-pc-topbar { padding-left: 0 !important; }
      html.pc-layout-header #main-content-wrapper { padding-left: 0 !important; }
      html.pc-layout-header .header-mode-nav { display: flex !important; }
      html.pc-layout-header .header-mode-brand { display: flex !important; }
      html.pc-layout-header .sidebar-mode-nav-toggle { display: none !important; }
      html.pc-layout-header #btn-layout-toggle-sidebar { display: inline-flex !important; }
      html.pc-layout-header #btn-layout-toggle-header { display: none !important; }
    }

    @media (max-width: 1023.98px) {
      #desktop-pc-sidebar { display: none !important; }
      #desktop-pc-topbar, #main-content-wrapper { padding-left: 0 !important; }
      .header-mode-nav, .sidebar-mode-nav-toggle, #btn-layout-toggle-sidebar, #btn-layout-toggle-header { display: none !important; }
      .header-mode-brand { display: flex !important; }
    }
  </style>
</head>
<body class="bg-[#F6F2EB] text-[#182026] min-h-screen flex flex-col font-sans antialiased">

  <!-- ================= DESKTOP PC SIDEBAR NAVIGATION ================= -->
  <aside id="desktop-pc-sidebar" class="flex-col" aria-label="Sidebar Navigation">
    <!-- Brand Header (Always light surface so black Logo.png stays crisp) -->
    <div class="h-16 px-3.5 flex items-center justify-between border-b border-[#E2D9CC] bg-white shrink-0">
      <a href="dashboard.php" class="flex items-center gap-2 min-w-0 group" title="<?php echo htmlspecialchars($hospital_name); ?>">
        <img src="<?php echo htmlspecialchars(CP_HOSPITAL_LOGO); ?>" alt="<?php echo htmlspecialchars($hospital_name); ?>" class="h-7 w-auto object-contain shrink-0" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div class="hidden items-center justify-center w-7 h-7 rounded-lg bg-[#A8432A] text-white text-xs font-extrabold shrink-0">
          <i class="fa-solid fa-hospital"></i>
        </div>
        <div class="sidebar-brand-text min-w-0">
          <div class="text-[11px] font-extrabold tracking-tight leading-tight text-[#182026] whitespace-nowrap">CarePulse</div>
          <div class="text-[9px] font-bold uppercase tracking-wider text-[#5C6470] leading-tight whitespace-nowrap">Clinical OS</div>
        </div>
      </a>

      <button type="button" onclick="toggleSidebarCollapse()" id="sidebar-collapse-btn" aria-expanded="true" aria-label="Collapse or expand sidebar" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] flex items-center justify-center transition shrink-0 cursor-pointer" title="Collapse / Expand Sidebar">
        <i class="fa-solid fa-angles-left text-[11px] transition-transform duration-150" id="sidebar-collapse-icon"></i>
      </button>
    </div>

    <nav class="flex-1 min-h-0 px-2.5 py-2 pb-6 space-y-2 overflow-y-auto custom-scrollbar">
      <?php
        $renderSidebarItems = function (array $items) {
          foreach ($items as [$href, $label, $ico, $active]) {
            $cls = $active
              ? 'bg-[#182026] text-white font-bold shadow-xs'
              : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2] font-semibold';
            $icoCls = $active
              ? 'bg-[#A8432A] text-white'
              : 'bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026]';
            echo '<a href="' . htmlspecialchars($href) . '" data-tooltip="' . htmlspecialchars($label) . '" class="sidebar-nav-item flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl text-xs transition ' . $cls . '">';
            echo '<span class="w-7 h-7 rounded-lg ' . $icoCls . ' flex items-center justify-center text-xs shrink-0"><i class="' . $ico . '"></i></span>';
            echo '<span class="sidebar-expanded-item truncate">' . htmlspecialchars($label) . '</span>';
            echo '</a>';
          }
        };
      ?>

      <?php if ($isAdmin): ?>
      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2.5">Core Operations</div>
        <div class="space-y-0.5">
          <?php $renderSidebarItems([
            ['dashboard.php', 'Command Dashboard', 'fa-solid fa-gauge-high', $current_page === 'dashboard.php'],
            ['queue.php', 'Live OPD Queue', 'fa-solid fa-bars-staggered', $current_page === 'queue.php'],
            ['beds.php', 'Bed Ward & ICU', 'fa-solid fa-bed-pulse', $current_page === 'beds.php'],
            ['patients.php', 'Patients & Files', 'fa-solid fa-address-book', in_array($current_page, ['patients.php', 'patient_profile.php', 'patient_file_view.php'])],
          ]); ?>
        </div>
      </div>

      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2.5">Front Desk &amp; Visits</div>
        <div class="space-y-0.5">
          <?php $renderSidebarItems([
            ['index.php', 'Reception Desk', 'fa-solid fa-hospital-user', $current_page === 'index.php'],
            ['appointments.php', 'Appointments & Booking', 'fa-solid fa-calendar-check', $current_page === 'appointments.php'],
            ['doctor_slots.php', 'Slot Timings', 'fa-regular fa-clock', $current_page === 'doctor_slots.php'],
            ['online_consult.php', 'Online Consults', 'fa-solid fa-laptop-medical', $current_page === 'online_consult.php'],
            ['history.php', 'Medical Records', 'fa-solid fa-file-medical', $current_page === 'history.php'],
          ]); ?>
          <button type="button" onclick="openQRScannerModal()" data-tooltip="Scan Patient QR" class="sidebar-nav-item w-full flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl text-xs transition text-[#A8432A] hover:bg-[#FCEEE9] font-bold text-left cursor-pointer">
            <span class="w-7 h-7 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs shrink-0">
              <i class="fa-solid fa-qrcode"></i>
            </span>
            <span class="sidebar-expanded-item truncate">Scan Patient QR</span>
          </button>
        </div>
      </div>

      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2.5">Team &amp; Attendance</div>
        <div class="space-y-0.5">
          <?php $renderSidebarItems([
            ['doctors.php', 'Doctors Directory', 'fa-solid fa-user-doctor', $current_page === 'doctors.php'],
            ['staff.php', 'Staff, Roles & Biometrics', 'fa-solid fa-clipboard-user', $current_page === 'staff.php'],
            ['selfie_attendance.php', 'Selfie Attendance', 'fa-solid fa-camera', $current_page === 'selfie_attendance.php'],
          ]); ?>
        </div>
      </div>

      <?php if ($isAiEnabled): ?>
      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58] mb-1.5 px-2.5">Clinical AI Suite</div>
        <div class="space-y-0.5">
          <button type="button" onclick="if(window.BhoomaAI) BhoomaAI.toggle();" data-tooltip="BHOOMA AI Assistant" class="sidebar-nav-item w-full flex items-center justify-between px-2.5 py-1.5 rounded-xl text-xs font-bold transition text-[#182026] hover:bg-[#182026] hover:text-white text-left cursor-pointer group">
            <span class="flex items-center gap-2.5 min-w-0">
              <span class="w-7 h-7 rounded-lg bg-[#182026] text-white flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-robot"></i></span>
              <span class="sidebar-expanded-item truncate">BHOOMA AI</span>
            </span>
            <span class="sidebar-expanded-item text-[10px] cp-mono bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] px-1.5 py-0.5 rounded shrink-0">Ctrl+/</span>
          </button>
          <?php $renderSidebarItems([
            ['face_attendance.php', 'AI Face Kiosk', 'fa-solid fa-user-check', $current_page === 'face_attendance.php'],
            ['ai_training_dashboard.php', 'AI Training Lab', 'fa-solid fa-microchip', $current_page === 'ai_training_dashboard.php'],
            ['ai_logs.php', 'AI Logs & Audits', 'fa-solid fa-brain', $current_page === 'ai_logs.php'],
          ]); ?>
        </div>
      </div>
      <?php endif; ?>

      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2.5">System &amp; Account</div>
        <div class="space-y-0.5">
          <?php $renderSidebarItems([
            ['settings.php', 'Hospital Settings', 'fa-solid fa-sliders', $current_page === 'settings.php'],
            ['profile.php', 'My Profile', 'fa-solid fa-id-card-clip', $current_page === 'profile.php'],
            ['guide.php', 'User Guide', 'fa-solid fa-book-open', $current_page === 'guide.php'],
          ]); ?>
        </div>
      </div>

      <?php else: ?>
      <!-- ===== STAFF SIDEBAR MODULES ===== -->
      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2.5">Workspace</div>
        <div class="space-y-0.5">
          <?php
            $staffWorkLinks = [
              ['dashboard.php', 'Command Dashboard', 'fa-solid fa-gauge-high', $current_page === 'dashboard.php'],
              ['queue.php', 'Live OPD Queue', 'fa-solid fa-bars-staggered', $current_page === 'queue.php'],
              ['beds.php', 'Bed Ward & ICU', 'fa-solid fa-bed-pulse', $current_page === 'beds.php'],
              ['selfie_attendance.php', 'Selfie Attendance', 'fa-solid fa-camera', $current_page === 'selfie_attendance.php'],
            ];
            if ($isAiEnabled) {
              $staffWorkLinks[] = ['face_attendance.php', 'AI Face Kiosk', 'fa-solid fa-user-check', $current_page === 'face_attendance.php'];
            }
            $renderSidebarItems($staffWorkLinks);
          ?>
        </div>
      </div>

      <?php if ($canViewPatients || $canUpload || $canViewFiles): ?>
      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2.5">Patient Care</div>
        <div class="space-y-0.5">
          <?php
            $staffCareLinks = [];
            if ($canViewPatients || $canUpload) {
              $staffCareLinks[] = ['patients.php', 'Patients & Files', 'fa-solid fa-address-book', in_array($current_page, ['patients.php', 'patient_profile.php', 'patient_file_view.php'])];
            }
            if ($canViewFiles) {
              $staffCareLinks[] = ['history.php', 'Medical Records', 'fa-solid fa-file-medical', $current_page === 'history.php'];
            }
            $renderSidebarItems($staffCareLinks);
          ?>
          <?php if ($canViewPatients || $canUpload): ?>
          <button type="button" onclick="openQRScannerModal()" data-tooltip="Scan Patient QR" class="sidebar-nav-item w-full flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl text-xs transition text-[#A8432A] hover:bg-[#FCEEE9] font-bold text-left cursor-pointer">
            <span class="w-7 h-7 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs shrink-0">
              <i class="fa-solid fa-qrcode"></i>
            </span>
            <span class="sidebar-expanded-item truncate">Scan Patient QR</span>
          </button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <div>
        <div class="sidebar-group-title text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2.5">Scheduling &amp; Profile</div>
        <div class="space-y-0.5">
          <?php
            $staffOtherLinks = [
              ['doctors.php', 'Doctors Directory', 'fa-solid fa-user-doctor', $current_page === 'doctors.php'],
            ];
            if ($canManageAppts || (isset($_SESSION['staff_role']) && stripos($_SESSION['staff_role'], 'doctor') !== false)) {
              $staffOtherLinks[] = ['appointments.php', 'Appointments & Booking', 'fa-solid fa-calendar-check', $current_page === 'appointments.php'];
              $staffOtherLinks[] = ['doctor_slots.php', 'Slot Timings', 'fa-regular fa-clock', $current_page === 'doctor_slots.php'];
            }
            if ($canConsultOnline || (isset($_SESSION['staff_role']) && stripos($_SESSION['staff_role'], 'doctor') !== false)) {
              $staffOtherLinks[] = ['online_consult.php', 'Online Consults', 'fa-solid fa-laptop-medical', $current_page === 'online_consult.php'];
            }
            $staffOtherLinks[] = ['profile.php', 'My Profile', 'fa-solid fa-id-card-clip', $current_page === 'profile.php'];
            $staffOtherLinks[] = ['guide.php', 'User Guide', 'fa-solid fa-book-open', $current_page === 'guide.php'];
            $renderSidebarItems($staffOtherLinks);
          ?>
        </div>
      </div>
      <?php endif; ?>
    </nav>

    <!-- Sidebar Footer -->
    <div class="p-2.5 border-t border-[#E2D9CC] bg-[#FAF7F2] space-y-2 shrink-0">
      <div class="flex items-center gap-2 px-1">
        <?php if (!empty($userAvatarUrl)): ?>
        <img src="<?php echo htmlspecialchars($userAvatarUrl); ?>" alt="<?php echo htmlspecialchars($userName); ?>" class="w-8 h-8 rounded-lg object-cover border border-[#E2D9CC] shrink-0" />
        <?php else: ?>
        <div class="w-8 h-8 rounded-lg bg-[#182026] text-white flex items-center justify-center font-extrabold text-xs shrink-0">
          <?php echo $userInitial; ?>
        </div>
        <?php endif; ?>
        <div class="sidebar-user-text min-w-0 flex-1 truncate">
          <div class="text-xs font-extrabold text-[#182026] truncate flex items-center gap-1">
            <span class="truncate"><?php echo htmlspecialchars($userName); ?></span>
            <?php if ($isAdmin): ?><i class="fa-solid fa-crown text-[9px] text-[#B45309]" title="Super Admin"></i><?php endif; ?>
          </div>
          <div class="text-[10px] font-bold text-[#A8432A] uppercase tracking-wider truncate user-role-display">
            <?php echo $isAdmin ? 'Super Admin' : htmlspecialchars($staffRole); ?>
          </div>
        </div>
        <button type="button" onclick="openLogoutModal()" aria-label="Sign Out" class="w-8 h-8 rounded-lg bg-white hover:bg-[#FEE2E2] text-[#4B5563] hover:text-[#C81E1E] border border-[#E2D9CC] flex items-center justify-center transition shrink-0 cursor-pointer" title="Sign Out">
          <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
        </button>
      </div>

      <button type="button" onclick="setPcLayoutMode('header')" class="sidebar-nav-item w-full py-2 px-2.5 rounded-xl bg-white hover:bg-[#F2ECE1] text-[#182026] text-[11px] font-bold flex items-center justify-center gap-1.5 border border-[#E2D9CC] transition cursor-pointer" title="Switch to Top Header Bar">
        <i class="fa-solid fa-window-maximize text-[#4B5563]"></i>
        <span class="sidebar-expanded-item">Header Mode</span>
      </button>
    </div>
  </aside>

  <!-- ================= TOPBAR NAVIGATION ================= -->
  <header id="desktop-pc-topbar" class="sticky top-0 z-40 bg-white border-b border-[#E2D9CC] transition-all">
    <div class="w-full max-w-[1720px] mx-auto px-3 sm:px-5 lg:px-6 h-16 flex items-center justify-between gap-2">

      <!-- Left: Mobile Hamburger OR Brand OR Sidebar Breadcrumb -->
      <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <button type="button" id="btn-mobile-nav-open" onclick="toggleMobileNav(true)" aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="Open Navigation Menu" class="lg:hidden w-11 h-11 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] flex items-center justify-center transition shrink-0 cursor-pointer">
          <i class="fa-solid fa-bars text-base"></i>
        </button>

        <div class="sidebar-mode-nav-toggle items-center gap-2.5 min-w-0">
          <button type="button" onclick="toggleSidebarCollapse()" aria-label="Toggle Sidebar" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] flex items-center justify-center transition shrink-0 cursor-pointer">
            <i class="fa-solid fa-bars-staggered text-sm"></i>
          </button>
          <div class="hidden sm:flex items-center gap-2 min-w-0">
            <span class="hidden 2xl:inline text-xs font-bold text-[#5C6470] whitespace-nowrap">CarePulse OS</span>
            <i class="hidden 2xl:inline fa-solid fa-chevron-right text-[9px] text-[#CBBFA9]"></i>
            <span class="text-sm font-extrabold text-[#182026] whitespace-nowrap truncate shrink-0"><?php echo htmlspecialchars($currentPageTitle); ?></span>
          </div>
        </div>

        <a href="dashboard.php" class="header-mode-brand items-center gap-2.5 group py-1 min-w-0">
          <img src="<?php echo htmlspecialchars(CP_HOSPITAL_LOGO); ?>" alt="<?php echo htmlspecialchars($hospital_name); ?>" class="h-8 sm:h-9 w-auto object-contain shrink-0" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
          <div class="hidden items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-[#A8432A] text-white flex items-center justify-center text-sm font-extrabold shrink-0"><i class="fa-solid fa-hospital"></i></div>
            <span class="text-sm font-extrabold tracking-tight text-[#182026]">BHOOMA</span>
          </div>
          <span class="hidden sm:inline md:hidden text-xs font-extrabold text-[#182026] truncate pl-2 border-l border-[#E2D9CC]"><?php echo htmlspecialchars($currentPageTitle); ?></span>
        </a>
      </div>

      <!-- Center: Header Mode Dropdowns (Desktop Header Mode only) -->
      <nav class="header-mode-nav hidden items-center gap-1 shrink-0" aria-label="Main Navigation">
        <?php if ($isAdmin): ?>
        <div class="relative header-dropdown-container">
          <button type="button" onclick="toggleHeaderNavDropdown('nav-drop-overview', event)" aria-haspopup="true" aria-expanded="false" aria-controls="nav-drop-overview" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer whitespace-nowrap <?php echo $isOverviewActive ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">
            <i class="fa-solid fa-chart-pie text-xs"></i><span>Overview</span>
            <i id="chev-nav-drop-overview" class="fa-solid fa-chevron-down text-[9px] header-dropdown-chevron transition-transform duration-150"></i>
          </button>
          <div id="nav-drop-overview" class="header-dropdown-menu hidden absolute top-full left-0 pt-2 z-50">
            <div class="w-56 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] p-1.5 space-y-0.5">
              <a href="dashboard.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-gauge-high w-4 text-[#A8432A]"></i><span>Command Dashboard</span></a>
              <a href="queue.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-bars-staggered w-4 text-[#A8432A]"></i><span>Live OPD Queue</span></a>
              <a href="queue.php?view=tv" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-tv w-4 text-[#0F6B58]"></i><span>Waiting Lounge TV</span></a>
              <a href="beds.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-bed-pulse w-4 text-[#0F6B58]"></i><span>Bed Ward &amp; ICU</span></a>
            </div>
          </div>
        </div>

        <div class="relative header-dropdown-container">
          <button type="button" onclick="toggleHeaderNavDropdown('nav-drop-frontdesk', event)" aria-haspopup="true" aria-expanded="false" aria-controls="nav-drop-frontdesk" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer whitespace-nowrap <?php echo $isFrontDeskActive ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">
            <i class="fa-solid fa-hospital-user text-xs"></i><span>Patient Care</span>
            <i id="chev-nav-drop-frontdesk" class="fa-solid fa-chevron-down text-[9px] header-dropdown-chevron transition-transform duration-150"></i>
          </button>
          <div id="nav-drop-frontdesk" class="header-dropdown-menu hidden absolute top-full left-0 pt-2 z-50">
            <div class="w-56 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] p-1.5 space-y-0.5">
              <a href="index.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-hospital-user w-4 text-[#182026]"></i><span>Reception Desk</span></a>
              <a href="patients.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-address-book w-4 text-[#A8432A]"></i><span>Patients &amp; Files</span></a>
              <a href="history.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-file-medical w-4 text-[#182026]"></i><span>Medical Records</span></a>
              <div class="h-px bg-[#E2D9CC] my-1"></div>
              <button type="button" onclick="openQRScannerModal(); closeAllNavDropdowns();" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#A8432A] hover:bg-[#FCEEE9] text-left cursor-pointer"><i class="fa-solid fa-qrcode w-4"></i><span>Scan Patient QR</span></button>
            </div>
          </div>
        </div>

        <div class="relative header-dropdown-container">
          <button type="button" onclick="toggleHeaderNavDropdown('nav-drop-appts', event)" aria-haspopup="true" aria-expanded="false" aria-controls="nav-drop-appts" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer whitespace-nowrap <?php echo $isAppointmentsActive ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">
            <i class="fa-solid fa-calendar-check text-xs"></i><span>Appointments</span>
            <i id="chev-nav-drop-appts" class="fa-solid fa-chevron-down text-[9px] header-dropdown-chevron transition-transform duration-150"></i>
          </button>
          <div id="nav-drop-appts" class="header-dropdown-menu hidden absolute top-full left-0 pt-2 z-50">
            <div class="w-56 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] p-1.5 space-y-0.5">
              <a href="appointments.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-calendar-check w-4 text-[#A8432A]"></i><span>Appointments &amp; Booking</span></a>
              <a href="doctor_slots.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-regular fa-clock w-4 text-[#182026]"></i><span>Manage Slot Timings</span></a>
              <a href="online_consult.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-laptop-medical w-4 text-[#1D4ED8]"></i><span>Online Consultations</span></a>
            </div>
          </div>
        </div>

        <div class="relative header-dropdown-container">
          <button type="button" onclick="toggleHeaderNavDropdown('nav-drop-staff', event)" aria-haspopup="true" aria-expanded="false" aria-controls="nav-drop-staff" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer whitespace-nowrap <?php echo $isStaffActive ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">
            <i class="fa-solid fa-user-doctor text-xs"></i><span>Team</span>
            <i id="chev-nav-drop-staff" class="fa-solid fa-chevron-down text-[9px] header-dropdown-chevron transition-transform duration-150"></i>
          </button>
          <div id="nav-drop-staff" class="header-dropdown-menu hidden absolute top-full left-0 pt-2 z-50">
            <div class="w-56 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] p-1.5 space-y-0.5">
              <a href="doctors.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-user-doctor w-4 text-[#182026]"></i><span>Doctors Directory</span></a>
              <a href="staff.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-clipboard-user w-4 text-[#182026]"></i><span>Staff &amp; Attendance</span></a>
              <a href="staff.php?tab=portal" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-door-open w-4 text-[#A8432A]"></i><span>Staff Portal &amp; Activity</span></a>
              <a href="staff.php?tab=biometrics" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-id-card w-4 text-[#1D4ED8]"></i><span>Face Biometrics Lab</span></a>
              <a href="selfie_attendance.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-camera w-4 text-[#182026]"></i><span>Selfie Attendance</span></a>
              <?php if ($isAiEnabled): ?>
              <a href="face_attendance.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-user-check w-4 text-[#0F6B58]"></i><span>AI Face Kiosk</span></a>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="relative header-dropdown-container">
          <button type="button" onclick="toggleHeaderNavDropdown('nav-drop-system', event)" aria-haspopup="true" aria-expanded="false" aria-controls="nav-drop-system" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold transition cursor-pointer whitespace-nowrap <?php echo $isSystemActive ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">
            <i class="fa-solid fa-sliders text-xs"></i><span><?php echo $isAiEnabled ? 'System &amp; AI' : 'System'; ?></span>
            <i id="chev-nav-drop-system" class="fa-solid fa-chevron-down text-[9px] header-dropdown-chevron transition-transform duration-150"></i>
          </button>
          <div id="nav-drop-system" class="header-dropdown-menu hidden absolute top-full right-0 pt-2 z-50">
            <div class="w-56 bg-white rounded-2xl shadow-xl border border-[#E2D9CC] p-1.5 space-y-0.5">
              <?php if ($isAiEnabled): ?>
              <button type="button" onclick="if(window.BhoomaAI) BhoomaAI.toggle(); closeAllNavDropdowns();" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#A8432A] hover:bg-[#FCEEE9] text-left cursor-pointer"><i class="fa-solid fa-robot w-4"></i><span>BHOOMA AI</span></button>
              <a href="ai_training_dashboard.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-microchip w-4 text-[#182026]"></i><span>AI Training Lab</span></a>
              <a href="ai_logs.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-brain w-4 text-[#182026]"></i><span>AI Chat Logs</span></a>
              <div class="h-px bg-[#E2D9CC] my-1"></div>
              <?php endif; ?>
              <a href="settings.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-sliders w-4 text-[#A8432A]"></i><span>Hospital Settings</span></a>
              <a href="settings.php?tab=billing" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-receipt w-4 text-[#0F6B58]"></i><span>Billing &amp; Tariffs</span></a>
              <a href="settings.php?tab=backup" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-database w-4 text-[#182026]"></i><span>Backup &amp; Audit Logs</span></a>
              <a href="guide.php" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-book-open w-4 text-[#182026]"></i><span>User Guide</span></a>
            </div>
          </div>
        </div>
        <?php else: ?>
        <a href="dashboard.php" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold <?php echo $current_page == 'dashboard.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">Dashboard</a>
        <a href="queue.php" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold <?php echo $current_page == 'queue.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">Queue</a>
        <a href="beds.php" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold <?php echo $current_page == 'beds.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">Beds &amp; ICU</a>
        <a href="patients.php" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold <?php echo $current_page == 'patients.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">Patients</a>
        <a href="appointments.php" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold <?php echo $current_page == 'appointments.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">Appointments</a>
        <a href="profile.php" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold <?php echo $current_page == 'profile.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">Profile</a>
        <a href="guide.php" class="h-9 flex items-center gap-1.5 px-3 rounded-xl text-xs font-bold <?php echo $current_page == 'guide.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">Guide</a>
        <?php endif; ?>
      </nav>

      <!-- Right Controls: Desktop Power Controls + Single Live Status + User Menu -->
      <div class="flex items-center gap-1.5 shrink-0">
        <!-- Ctrl+K Command Palette (Desktop) -->
        <button type="button" onclick="openCarePulsePalette()" class="hidden lg:inline-flex h-9 px-2.5 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] text-xs font-bold items-center gap-2 transition cursor-pointer" title="Quick Switcher (Ctrl+K)">
          <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
          <span class="hidden 2xl:inline">Jump</span>
          <span class="cp-mono text-[10px] px-1.5 py-0.5 rounded bg-white border border-[#E2D9CC]">Ctrl+K</span>
        </button>

        <!-- Privacy Mode Toggle (Desktop) -->
        <button type="button" data-cp-privacy-toggle onclick="toggleCarePulsePrivacy()" aria-pressed="false" class="hidden md:inline-flex h-9 px-2.5 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] text-xs font-bold items-center gap-1.5 transition cursor-pointer" title="Mask patient full names on reception displays">
          <i class="fa-solid fa-eye-slash text-[11px]"></i>
          <span class="hidden 2xl:inline cp-privacy-label">Privacy: Off</span>
        </button>

        <?php if ($isAdmin && $isAiEnabled): ?>
        <button type="button" onclick="if(window.BhoomaAI) BhoomaAI.toggle();" class="hidden lg:inline-flex h-9 px-2.5 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] text-xs font-bold items-center gap-1.5 transition cursor-pointer" title="Open BHOOMA Clinical AI Copilot (Ctrl+/)">
          <i class="fa-solid fa-robot text-[#A8432A] text-[11px]"></i>
          <span class="hidden xl:inline">AI Copilot</span>
        </button>
        <?php endif; ?>

        <!-- System Mode Toggle (Desktop) -->
        <button type="button" onclick="toggleSystemMode()" class="hidden lg:inline-flex h-9 px-2.5 rounded-xl <?php echo $isAiEnabled ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC]'; ?> text-xs font-bold items-center gap-1.5 transition cursor-pointer" title="Switch System Mode">
          <i class="fa-solid <?php echo $isAiEnabled ? 'fa-microchip text-[#A7DFD2]' : 'fa-hospital text-[#0F6B58]'; ?> text-[11px]"></i>
          <span class="hidden xl:inline"><?php echo $isAiEnabled ? 'AI Mode' : 'Hospital'; ?></span>
        </button>

        <!-- Layout Mode Toggles (Desktop) -->
        <button type="button" id="btn-layout-toggle-sidebar" onclick="setPcLayoutMode('sidebar')" class="hidden h-9 px-2.5 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] text-xs font-bold items-center gap-1.5 transition cursor-pointer" title="Switch to Sidebar Navigation">
          <i class="fa-solid fa-table-columns text-[#4B5563]"></i>
        </button>
        <button type="button" id="btn-layout-toggle-header" onclick="setPcLayoutMode('header')" class="hidden h-9 px-2.5 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] text-xs font-bold items-center gap-1.5 transition cursor-pointer" title="Switch to Top Header Navigation">
          <i class="fa-solid fa-window-maximize text-[#4B5563]"></i>
        </button>

        <!-- Universal Scan QR -->
        <button type="button" onclick="openQRScannerModal()" class="h-11 sm:h-9 px-3 rounded-xl bg-[#A8432A] hover:bg-[#8F3721] text-white text-xs font-bold flex items-center gap-1.5 transition cursor-pointer shrink-0" title="Scan Patient QR Code">
          <i class="fa-solid fa-qrcode text-xs"></i>
          <span class="hidden sm:inline">Scan QR</span>
        </button>

        <!-- Single Authentic Live Workspace Status Pill (Allowed by contract) -->
        <a href="queue.php" class="hidden sm:inline-flex h-9 items-center gap-1.5 text-xs bg-[#E7F5F1] hover:bg-[#D4EDE6] text-[#0F6B58] border border-[#A7DFD2] font-bold px-2.5 rounded-xl transition shrink-0" title="Live OPD Queue">
          <span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span>
          <span>Live</span><span class="hidden 2xl:inline"> Queue</span>
        </a>

        <!-- Digital Clock (Desktop wide) -->
        <div class="hidden 2xl:flex h-9 items-center gap-1.5 text-xs text-[#4B5563] font-bold px-2.5 bg-[#FAF7F2] rounded-xl border border-[#E2D9CC] shrink-0" title="Hospital Local Time">
          <i class="fa-regular fa-clock text-[#A8432A]"></i>
          <span id="clock" class="cp-mono">--:--</span>
        </div>

        <!-- User Profile Dropdown -->
        <div class="relative header-dropdown-container shrink-0">
          <button type="button" onclick="toggleHeaderUserDropdown(event)" id="btn-header-user" aria-haspopup="true" aria-expanded="false" aria-controls="header-user-menu" class="h-11 sm:h-9 bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] font-bold pl-1.5 pr-2.5 rounded-xl flex items-center gap-2 border border-[#E2D9CC] transition cursor-pointer" title="<?php echo htmlspecialchars($userRole); ?>">
            <?php if (!empty($userAvatarUrl)): ?>
            <img src="<?php echo htmlspecialchars($userAvatarUrl); ?>" alt="<?php echo htmlspecialchars($userName); ?>" class="w-7 h-7 rounded-lg object-cover shrink-0 border border-[#E2D9CC]" />
            <?php else: ?>
            <span class="w-7 h-7 rounded-lg bg-[#182026] text-white flex items-center justify-center font-extrabold text-xs shrink-0"><?php echo $userInitial; ?></span>
            <?php endif; ?>
            <span class="hidden md:block text-left leading-tight max-w-[110px] truncate text-xs font-extrabold"><?php echo htmlspecialchars($userName); ?></span>
            <i class="fa-solid fa-chevron-down text-[9px] text-[#5C6470] header-dropdown-chevron transition-transform duration-150" id="header-user-chevron"></i>
          </button>

          <div id="header-user-menu" class="header-dropdown-menu hidden absolute top-full right-0 pt-2 z-50">
            <div class="w-72 bg-white rounded-2xl shadow-2xl border border-[#E2D9CC] py-2.5">
              <div class="px-4 py-2.5 border-b border-[#E2D9CC]">
                <div class="font-extrabold text-xs text-[#182026] truncate"><?php echo htmlspecialchars($userName); ?></div>
                <div class="text-[10px] font-bold text-[#A8432A] uppercase tracking-wider truncate user-role-display"><?php echo $isAdmin ? 'Hospital Owner & Super Admin' : htmlspecialchars($staffRole); ?></div>
                <div class="mt-2.5 p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-between gap-2">
                  <span class="text-xs font-bold text-[#182026] truncate"><?php echo $isAiEnabled ? 'Clinical AI Suite' : 'Hospital View'; ?></span>
                  <button type="button" onclick="toggleSystemMode()" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-[#182026] text-white cursor-pointer"><?php echo $isAiEnabled ? 'To Client' : 'To AI'; ?></button>
                </div>
              </div>
              <div class="py-1.5 px-1.5 space-y-0.5">
                <a href="profile.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-id-card-clip w-4 text-[#0F6B58]"></i><span>My Profile &amp; Preferences</span></a>
                <?php if ($isAdmin): ?>
                <a href="settings.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-sliders w-4 text-[#A8432A]"></i><span>Hospital Settings</span></a>
                <?php endif; ?>
                <a href="guide.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-book-open w-4 text-[#182026]"></i><span>User Guide</span></a>
                <a href="about.php" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-circle-info w-4 text-[#182026]"></i><span>About Hospital</span></a>
                <button type="button" onclick="triggerPWAInstall()" class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold text-[#0F6B58] hover:bg-[#E7F5F1] text-left cursor-pointer"><i class="fa-solid fa-mobile-screen-button w-4"></i><span>Install Web App</span></button>
              </div>
              <div class="pt-2 px-3 border-t border-[#E2D9CC]">
                <button type="button" onclick="openLogoutModal()" class="cp-btn cp-btn-secondary w-full !min-h-[38px] !text-xs text-[#C81E1E] hover:!bg-[#FEE2E2]">
                  <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i><span>Sign Out</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- ================= MOBILE OFF-CANVAS NAVIGATION DRAWER ================= -->
  <div id="mobile-nav-backdrop" onclick="toggleMobileNav(false)" class="hidden fixed inset-0 bg-[#182026]/65 z-40 transition-opacity duration-200 lg:hidden"></div>

  <aside id="mobile-nav-drawer" inert aria-hidden="true" role="dialog" aria-modal="true" aria-label="Mobile navigation menu" class="fixed inset-y-0 left-0 w-80 max-w-[85vw] bg-white z-50 transform -translate-x-full transition-transform duration-200 ease-out flex flex-col shadow-2xl border-r border-[#E2D9CC] lg:hidden">
    <div class="h-16 flex items-center justify-between px-4 border-b border-[#E2D9CC] shrink-0">
      <a href="dashboard.php" class="flex items-center gap-2.5 min-w-0">
        <img src="<?php echo htmlspecialchars(CP_HOSPITAL_LOGO); ?>" alt="<?php echo htmlspecialchars($hospital_name); ?>" class="h-8 w-auto object-contain" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div class="hidden items-center gap-2"><span class="w-8 h-8 rounded-lg bg-[#A8432A] text-white flex items-center justify-center text-xs font-extrabold"><i class="fa-solid fa-hospital"></i></span><span class="text-sm font-extrabold text-[#182026]">BHOOMA</span></div>
      </a>
      <button type="button" id="btn-mobile-nav-close" onclick="toggleMobileNav(false)" aria-label="Close Menu" class="w-11 h-11 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] flex items-center justify-center transition cursor-pointer">
        <i class="fa-solid fa-xmark text-base"></i>
      </button>
    </div>

    <!-- Streamlined Mobile Quick Controls -->
    <div class="px-4 py-3 bg-[#FAF7F2] border-b border-[#E2D9CC] flex items-center justify-between gap-2">
      <button type="button" data-cp-privacy-toggle onclick="toggleCarePulsePrivacy()" aria-pressed="false" class="cp-btn cp-btn-secondary flex-1 min-h-[44px] sm:!min-h-[40px] !text-xs">
        <i class="fa-solid fa-eye-slash"></i>
        <span class="cp-privacy-label">Privacy: Off</span>
      </button>
      <button type="button" onclick="toggleSystemMode()" class="cp-btn cp-btn-ink flex-1 min-h-[44px] sm:!min-h-[40px] !text-xs">
        <span><?php echo $isAiEnabled ? 'AI Mode' : 'Hospital'; ?></span>
      </button>
    </div>

    <nav class="flex-1 px-4 py-4 space-y-4 overflow-y-auto no-scrollbar">
      <?php if ($isAdmin): ?>
      <div>
        <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2">Core Operations</div>
        <div class="space-y-1">
          <a href="dashboard.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2] <?php echo $current_page == 'dashboard.php' ? 'bg-[#FCEEE9] text-[#A8432A]' : ''; ?>"><i class="fa-solid fa-gauge-high w-5 text-center"></i><span>Command Dashboard</span></a>
          <a href="queue.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2] <?php echo $current_page == 'queue.php' ? 'bg-[#FCEEE9] text-[#A8432A]' : ''; ?>"><i class="fa-solid fa-bars-staggered w-5 text-center"></i><span>Live OPD Queue</span></a>
          <a href="beds.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2] <?php echo $current_page == 'beds.php' ? 'bg-[#FCEEE9] text-[#A8432A]' : ''; ?>"><i class="fa-solid fa-bed-pulse w-5 text-center text-[#0F6B58]"></i><span>Bed Ward &amp; ICU</span></a>
          <a href="patients.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2] <?php echo in_array($current_page, ['patients.php', 'patient_profile.php', 'patient_file_view.php']) ? 'bg-[#FCEEE9] text-[#A8432A]' : ''; ?>"><i class="fa-solid fa-address-book w-5 text-center"></i><span>Patients &amp; Files</span></a>
        </div>
      </div>

      <div>
        <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2">Front Desk &amp; Visits</div>
        <div class="space-y-1">
          <a href="index.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-hospital-user w-5 text-center"></i><span>Reception Desk</span></a>
          <a href="appointments.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-calendar-check w-5 text-center"></i><span>Appointments &amp; Booking</span></a>
          <a href="doctors.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-user-doctor w-5 text-center"></i><span>Doctors Directory</span></a>
          <a href="doctor_slots.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-regular fa-clock w-5 text-center"></i><span>Slot Timings</span></a>
          <a href="online_consult.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-laptop-medical w-5 text-center"></i><span>Online Consults</span></a>
          <a href="history.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-file-medical w-5 text-center"></i><span>Medical Records</span></a>
        </div>
      </div>

      <div>
        <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5 px-2">Staff &amp; System</div>
        <div class="space-y-1">
          <a href="staff.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-clipboard-user w-5 text-center"></i><span>Staff, Roles &amp; Biometrics</span></a>
          <a href="selfie_attendance.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-camera w-5 text-center"></i><span>Selfie Attendance</span></a>
          <?php if ($isAiEnabled): ?>
          <a href="face_attendance.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#0F6B58] hover:bg-[#E7F5F1]"><i class="fa-solid fa-user-check w-5 text-center"></i><span>AI Face Kiosk</span></a>
          <button type="button" onclick="toggleMobileNav(false); if(window.BhoomaAI) BhoomaAI.toggle();" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#A8432A] hover:bg-[#FCEEE9] text-left cursor-pointer"><i class="fa-solid fa-robot w-5 text-center"></i><span>BHOOMA AI Copilot</span></button>
          <a href="ai_training_dashboard.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-microchip w-5 text-center"></i><span>AI Training Lab</span></a>
          <a href="ai_logs.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-brain w-5 text-center"></i><span>AI Logs</span></a>
          <?php endif; ?>
          <a href="settings.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-sliders w-5 text-center text-[#A8432A]"></i><span>Hospital Settings</span></a>
          <a href="profile.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-id-card-clip w-5 text-center text-[#0F6B58]"></i><span>My Profile</span></a>
          <a href="guide.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-book-open w-5 text-center"></i><span>User Guide</span></a>
        </div>
      </div>
      <?php else: ?>
      <div class="space-y-1">
        <a href="dashboard.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-gauge-high w-5 text-center"></i><span>Dashboard</span></a>
        <a href="queue.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-bars-staggered w-5 text-center"></i><span>Live OPD Queue</span></a>
        <a href="beds.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-bed-pulse w-5 text-center text-[#0F6B58]"></i><span>Bed Ward &amp; ICU</span></a>
        <?php if ($canViewPatients || $canUpload): ?>
        <a href="patients.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-address-book w-5 text-center"></i><span>Patients &amp; Files</span></a>
        <?php endif; ?>
        <?php if ($canViewFiles): ?>
        <a href="history.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-file-medical w-5 text-center"></i><span>Medical Records</span></a>
        <?php endif; ?>
        <a href="appointments.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-calendar-check w-5 text-center"></i><span>Appointments</span></a>
        <a href="selfie_attendance.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-camera w-5 text-center"></i><span>Selfie Attendance</span></a>
        <a href="profile.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-id-card-clip w-5 text-center text-[#0F6B58]"></i><span>My Profile</span></a>
        <a href="guide.php" onclick="toggleMobileNav(false)" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-[#182026] hover:bg-[#FAF7F2]"><i class="fa-solid fa-book-open w-5 text-center"></i><span>User Guide</span></a>
      </div>
      <?php endif; ?>
    </nav>

    <div class="p-4 border-t border-[#E2D9CC] bg-[#FAF7F2] space-y-2.5 shrink-0">
      <div class="flex items-center gap-2.5">
        <?php if (!empty($userAvatarUrl)): ?>
        <img src="<?php echo htmlspecialchars($userAvatarUrl); ?>" alt="<?php echo htmlspecialchars($userName); ?>" class="w-9 h-9 rounded-lg object-cover border border-[#E2D9CC] shrink-0" />
        <?php else: ?>
        <div class="w-9 h-9 rounded-lg bg-[#182026] text-white flex items-center justify-center font-extrabold text-sm shrink-0"><?php echo $userInitial; ?></div>
        <?php endif; ?>
        <div class="min-w-0 flex-1">
          <div class="text-xs font-extrabold text-[#182026] truncate"><?php echo htmlspecialchars($userName); ?></div>
          <div class="text-[10px] font-bold text-[#A8432A] uppercase tracking-wider truncate"><?php echo $isAdmin ? 'Super Admin' : htmlspecialchars($staffRole); ?></div>
        </div>
      </div>
      <button type="button" onclick="openLogoutModal()" class="cp-btn cp-btn-secondary w-full !text-xs text-[#C81E1E]">
        <i class="fa-solid fa-arrow-right-from-bracket"></i><span>Sign Out</span>
      </button>
    </div>
  </aside>

  <!-- ================= STREAMLINED MOBILE BOTTOM THUMB BAR (< 768px) ================= -->
  <?php
    $tab2Link = 'beds.php';
    $tab2Label = 'Beds';
    $tab2Icon = 'fa-solid fa-bed-pulse';
    $tab2Active = ($current_page == 'beds.php');

    $tab4Link = 'patients.php';
    $tab4Label = 'Patients';
    $tab4Icon = 'fa-solid fa-address-book';
    $tab4Active = in_array($current_page, ['patients.php', 'patient_profile.php', 'patient_file_view.php']);

    if ($isStaff && !$isAdmin && !$canViewPatients && !$canUpload) {
      if ($canViewFiles) {
        $tab4Link = 'history.php'; $tab4Label = 'Records'; $tab4Icon = 'fa-solid fa-file-medical'; $tab4Active = ($current_page == 'history.php');
      } else {
        $tab4Link = 'selfie_attendance.php'; $tab4Label = 'Check-In'; $tab4Icon = 'fa-solid fa-camera'; $tab4Active = ($current_page == 'selfie_attendance.php');
      }
    }
    $isMoreActive = !in_array($current_page, ['dashboard.php', $tab2Link, 'patients.php', 'patient_profile.php', 'patient_file_view.php']);
  ?>
  <nav id="app-bottom-navbar" class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-[#E2D9CC] shadow-[0_-4px_20px_rgba(24,32,38,0.06)] pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-1 px-2 select-none" aria-label="Mobile Navigation">
    <div class="max-w-md mx-auto grid grid-cols-5 items-center justify-items-center h-14">
      <a href="dashboard.php" class="flex flex-col items-center justify-center min-h-[44px] w-full py-1 transition <?php echo $current_page == 'dashboard.php' ? 'text-[#A8432A] font-extrabold' : 'text-[#4B5563] font-semibold'; ?>">
        <i class="fa-solid fa-gauge-high text-lg"></i>
        <span class="text-[11px] mt-0.5">Home</span>
      </a>
      <a href="<?php echo htmlspecialchars($tab2Link); ?>" class="flex flex-col items-center justify-center min-h-[44px] w-full py-1 transition <?php echo $tab2Active ? 'text-[#A8432A] font-extrabold' : 'text-[#4B5563] font-semibold'; ?>">
        <i class="<?php echo $tab2Icon; ?> text-lg"></i>
        <span class="text-[11px] mt-0.5"><?php echo htmlspecialchars($tab2Label); ?></span>
      </a>
      <div class="flex flex-col items-center justify-center -mt-5">
        <button type="button" onclick="openQRScannerModal()" class="w-13 h-13 rounded-2xl bg-[#A8432A] active:scale-95 text-white flex items-center justify-center shadow-lg border-[3px] border-white ring-1 ring-[#E2D9CC] transition cursor-pointer" style="width:52px;height:52px;" title="Scan Patient QR Code" aria-label="Scan Patient QR Code">
          <i class="fa-solid fa-qrcode text-xl"></i>
        </button>
        <span class="text-[10px] font-extrabold text-[#182026] mt-0.5">Scan QR</span>
      </div>
      <a href="<?php echo htmlspecialchars($tab4Link); ?>" class="flex flex-col items-center justify-center min-h-[44px] w-full py-1 transition <?php echo $tab4Active ? 'text-[#A8432A] font-extrabold' : 'text-[#4B5563] font-semibold'; ?>">
        <i class="<?php echo $tab4Icon; ?> text-lg"></i>
        <span class="text-[11px] mt-0.5"><?php echo htmlspecialchars($tab4Label); ?></span>
      </a>
      <button type="button" onclick="toggleMobileNav(true)" class="flex flex-col items-center justify-center min-h-[44px] w-full py-1 cursor-pointer transition <?php echo $isMoreActive ? 'text-[#A8432A] font-extrabold' : 'text-[#4B5563] font-semibold'; ?>">
        <i class="fa-solid fa-bars text-lg"></i>
        <span class="text-[11px] mt-0.5">Menu</span>
      </button>
    </div>
  </nav>

  <!-- ================= MAIN CONTENT WRAPPER ================= -->
  <div id="main-content-wrapper" class="flex-1 flex flex-col w-full min-h-0 relative transition-[padding] duration-150">
    <main class="flex-1 w-full max-w-[1720px] mx-auto p-3 sm:p-5 lg:p-8 pb-24 md:pb-12 relative">
      <!-- Embedded Inline Preloader Status Slot (Always rendered inside layout, never a popup) -->
      <div id="cp-status-slot" class="mb-4"></div>

      <!-- Shared Toast Banner -->
      <div id="toast-banner" class="hidden fixed top-4 right-4 sm:top-6 sm:right-6 z-[200] rounded-2xl border border-[#E2D9CC] p-4 shadow-xl flex items-start justify-between transition-all max-w-[92vw] sm:min-w-[320px] bg-white">
        <div class="flex items-center space-x-3">
          <i id="toast-icon" class="fa-solid fa-circle-check text-xl text-[#0F6B58] shrink-0"></i>
          <div>
            <h4 id="toast-title" class="font-bold text-sm text-[#182026]"></h4>
            <p id="toast-msg" class="text-xs text-[#4B5563] mt-0.5 break-words"></p>
          </div>
        </div>
        <button type="button" onclick="closeToast()" aria-label="Dismiss notification" class="text-[#5C6470] hover:text-[#182026] ml-3 shrink-0"><i class="fa-solid fa-xmark"></i></button>
      </div>

      <?php include_once __DIR__ . '/confirm_modal.php'; ?>
      <?php include_once __DIR__ . '/logout_modal.php'; ?>
      <?php include_once __DIR__ . '/qr_scanner_modal.php'; ?>
      <?php if ($isAdmin && $isAiEnabled) include_once __DIR__ . '/chatbot_widget.php'; ?>

      <?php if (!empty($_SESSION['flash_error'])): ?>
      <script>
        document.addEventListener('DOMContentLoaded', () => {
          showToast('Access Restricted', '<?php echo addslashes($_SESSION['flash_error']); ?>', 'error');
        });
      </script>
      <?php unset($_SESSION['flash_error']); endif; ?>

      <script>
        function setPcLayoutMode(mode) {
          try {
            if (mode === 'sidebar') {
              document.documentElement.classList.remove('pc-layout-header');
              document.documentElement.classList.add('pc-layout-sidebar');
              localStorage.setItem('hms_pc_layout_mode', 'sidebar');
              showToast('Sidebar View', 'Switched to sidebar navigation.', 'success');
            } else {
              document.documentElement.classList.remove('pc-layout-sidebar');
              document.documentElement.classList.add('pc-layout-header');
              localStorage.setItem('hms_pc_layout_mode', 'header');
              showToast('Header View', 'Switched to top header bar.', 'success');
            }
          } catch(e) {}
        }

        function togglePcLayoutMode() {
          setPcLayoutMode(document.documentElement.classList.contains('pc-layout-sidebar') ? 'header' : 'sidebar');
        }

        let lastMobileNavOpener = null;

        function toggleSidebarCollapse() {
          try {
            const isCollapsed = document.documentElement.classList.toggle('pc-sidebar-collapsed');
            localStorage.setItem('hms_sidebar_collapsed', isCollapsed ? 'true' : 'false');
            const btn = document.getElementById('sidebar-collapse-btn');
            if (btn) btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
          } catch(e) {}
        }

        function syncDropdownAriaExpanded(menuId, expanded) {
          document.querySelectorAll('[aria-controls]').forEach(btn => {
            if (btn.getAttribute('aria-controls') === menuId) {
              btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
          });
        }

        function toggleHeaderNavDropdown(menuId, event) {
          if (event) { event.stopPropagation(); event.preventDefault(); }
          const menu = document.getElementById(menuId);
          const chev = document.getElementById('chev-' + menuId);
          if (!menu) return;
          const isClosed = menu.classList.contains('hidden');
          closeAllNavDropdowns();
          if (isClosed) {
            menu.classList.remove('hidden');
            syncDropdownAriaExpanded(menuId, true);
            if (chev) chev.classList.add('rotate-180');
          }
        }

        function toggleHeaderUserDropdown(event) {
          if (event) { event.stopPropagation(); event.preventDefault(); }
          const menu = document.getElementById('header-user-menu');
          const chev = document.getElementById('header-user-chevron');
          if (!menu) return;
          const isClosed = menu.classList.contains('hidden');
          closeAllNavDropdowns();
          if (isClosed) {
            menu.classList.remove('hidden');
            syncDropdownAriaExpanded('header-user-menu', true);
            if (chev) chev.classList.add('rotate-180');
          }
        }

        function closeAllNavDropdowns() {
          document.querySelectorAll('.header-dropdown-menu').forEach(m => {
            m.classList.add('hidden');
            if (m.id) syncDropdownAriaExpanded(m.id, false);
          });
          document.querySelectorAll('.header-dropdown-chevron').forEach(c => c.classList.remove('rotate-180'));
          const userMenu = document.getElementById('header-user-menu');
          const userChev = document.getElementById('header-user-chevron');
          if (userMenu) userMenu.classList.add('hidden');
          syncDropdownAriaExpanded('header-user-menu', false);
          if (userChev) userChev.classList.remove('rotate-180');
        }

        document.addEventListener('click', function(e) {
          if (!e.target.closest('.header-dropdown-container')) closeAllNavDropdowns();
        });

        document.addEventListener('keydown', function(e) {
          if (e.key === 'Escape') {
            closeAllNavDropdowns();
            toggleMobileNav(false);
          }
        });

        function toggleMobileNav(open) {
          const drawer = document.getElementById('mobile-nav-drawer');
          const backdrop = document.getElementById('mobile-nav-backdrop');
          const aiBtn = document.getElementById('bhooma-ai-btn-container');
          const openBtn = document.getElementById('btn-mobile-nav-open');
          if (!drawer || !backdrop) return;
          if (open) {
            if (document.activeElement && document.activeElement !== document.body) {
              lastMobileNavOpener = document.activeElement;
            }
            closeAllNavDropdowns();
            backdrop.classList.remove('hidden');
            drawer.removeAttribute('inert');
            drawer.setAttribute('aria-hidden', 'false');
            if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
            drawer.classList.remove('-translate-x-full');
            drawer.classList.add('translate-x-0');
            document.body.classList.add('overflow-hidden');
            if (aiBtn) aiBtn.style.setProperty('display', 'none', 'important');
            const closeBtn = document.getElementById('btn-mobile-nav-close');
            if (closeBtn) setTimeout(() => closeBtn.focus(), 20);
          } else {
            const wasOpen = drawer.classList.contains('translate-x-0');
            drawer.classList.remove('translate-x-0');
            drawer.classList.add('-translate-x-full');
            drawer.setAttribute('inert', '');
            drawer.setAttribute('aria-hidden', 'true');
            if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            if (aiBtn) aiBtn.style.removeProperty('display');
            if (wasOpen && lastMobileNavOpener && typeof lastMobileNavOpener.focus === 'function' && lastMobileNavOpener.isConnected) {
              try { lastMobileNavOpener.focus(); } catch (e) {}
            }
            if (wasOpen) lastMobileNavOpener = null;
          }
        }

        document.addEventListener('DOMContentLoaded', function() {
          const sbBtn = document.getElementById('sidebar-collapse-btn');
          if (sbBtn) {
            sbBtn.setAttribute('aria-expanded', document.documentElement.classList.contains('pc-sidebar-collapsed') ? 'false' : 'true');
          }
          const activeSbItem = document.querySelector('#desktop-pc-sidebar nav a.bg-\\[\\#182026\\]');
          if (activeSbItem && typeof activeSbItem.scrollIntoView === 'function') {
            activeSbItem.scrollIntoView({ block: 'nearest' });
          }
        });

        function checkBottomNavVisibility() {
          const nav = document.getElementById('app-bottom-navbar');
          if (!nav) return;
          if (window.innerWidth >= 768) nav.style.setProperty('display', 'none', 'important');
          else nav.style.removeProperty('display');
        }
        window.addEventListener('resize', checkBottomNavVisibility, { passive: true });
        document.addEventListener('DOMContentLoaded', checkBottomNavVisibility);
        checkBottomNavVisibility();

        function showToast(title, msg, type = 'success') {
          const banner = document.getElementById('toast-banner');
          if (!banner) return;
          document.getElementById('toast-title').textContent = title;
          document.getElementById('toast-msg').textContent = msg;
          const icon = document.getElementById('toast-icon');
          icon.className = type === 'success' ? 'fa-solid fa-circle-check text-xl text-[#0F6B58] shrink-0' : 'fa-solid fa-circle-exclamation text-xl text-[#C81E1E] shrink-0';
          banner.classList.remove('hidden');
          setTimeout(closeToast, 4000);
        }
        function closeToast() {
          const banner = document.getElementById('toast-banner');
          if (banner) banner.classList.add('hidden');
        }

        async function submitSystemModeSwitch(mode, pin) {
          try {
            const res = await fetch('api/system_mode.php?action=set', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': (window.getCpCsrfToken ? window.getCpCsrfToken() : '')
              },
              body: JSON.stringify({ action: 'set', mode: mode, pin: pin || '' })
            });
            const data = await res.json();
            if (data.status === 'success') {
              const modeLabel = data.mode === 'college' ? 'College Final Year Project Mode (AI Suite Active)' : 'Hospital Client Mode (Clean Operations)';
              showToast('Mode Switched', 'Switched to ' + modeLabel, 'success');
              setTimeout(() => { window.location.reload(); }, 500);
            } else if (data.pin_required) {
              openCollegePinModal(mode, data.message || 'Enter College Mode PIN');
            } else {
              showToast('Error', data.message || 'Could not switch mode', 'error');
            }
          } catch (err) {
            showToast('Error', 'Unable to switch system mode right now.', 'error');
          }
        }

        function openCollegePinModal(targetMode, hintText) {
          let modal = document.getElementById('cp-college-pin-modal');
          if (!modal) {
            modal = document.createElement('div');
            modal.id = 'cp-college-pin-modal';
            modal.className = 'fixed inset-0 z-[100] bg-[#182026]/50 backdrop-blur-xs flex items-center justify-center p-4';
            modal.innerHTML = `
              <div class="w-full max-w-sm bg-white rounded-2xl border border-[#E2D9CC] shadow-2xl p-5">
                <div class="flex items-center justify-between mb-3">
                  <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-[#A8432A]/10 text-[#A8432A] flex items-center justify-center"><i class="fa-solid fa-shield-halved"></i></span>
                    <div>
                      <h3 class="text-sm font-extrabold text-[#182026]">College AI Mode Verification</h3>
                      <p class="text-[11px] font-medium text-[#5C6470]">Administrator security PIN required</p>
                    </div>
                  </div>
                  <button type="button" id="cp-pin-close" class="w-8 h-8 rounded-lg hover:bg-[#FAF7F2] text-[#5C6470]"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <p id="cp-pin-hint" class="text-xs font-semibold text-[#C81E1E] mb-2 hidden"></p>
                <form id="cp-pin-form" class="space-y-3">
                  <input type="password" id="cp-pin-input" autocomplete="one-time-code" placeholder="Enter Security PIN" required class="cp-input w-full text-center tracking-widest font-bold" />
                  <div class="flex items-center justify-end gap-2">
                    <button type="button" id="cp-pin-cancel" class="cp-btn cp-btn-secondary !text-xs">Cancel</button>
                    <button type="submit" class="cp-btn cp-btn-primary !text-xs">Unlock AI Suite</button>
                  </div>
                </form>
              </div>`;
            document.body.appendChild(modal);
            const close = () => modal.classList.add('hidden');
            modal.querySelector('#cp-pin-close').addEventListener('click', close);
            modal.querySelector('#cp-pin-cancel').addEventListener('click', close);
            modal.querySelector('#cp-pin-form').addEventListener('submit', (e) => {
              e.preventDefault();
              const pinVal = modal.querySelector('#cp-pin-input').value.trim();
              if (!pinVal) return;
              close();
              submitSystemModeSwitch(modal.dataset.targetMode || 'college', pinVal);
            });
          }
          modal.dataset.targetMode = targetMode || 'college';
          const hintEl = modal.querySelector('#cp-pin-hint');
          if (hintText && hintText.toLowerCase().includes('invalid')) {
            hintEl.textContent = hintText;
            hintEl.classList.remove('hidden');
          } else {
            hintEl.classList.add('hidden');
          }
          modal.querySelector('#cp-pin-input').value = '';
          modal.classList.remove('hidden');
          setTimeout(() => modal.querySelector('#cp-pin-input')?.focus(), 50);
        }

        function toggleSystemMode(targetMode) {
          const currentIsAi = <?php echo $isAiEnabled ? 'true' : 'false'; ?>;
          const nextMode = targetMode || (currentIsAi ? 'client' : 'college');
          if (nextMode === 'college') {
            openCollegePinModal('college', '');
            return;
          }
          submitSystemModeSwitch('client', '');
        }

        function logout() { openLogoutModal(); }

        setInterval(function() {
          if (navigator.onLine) {
            fetch('api/auth.php?action=ping', { credentials: 'same-origin' })
              .then(function(r) { return r.ok ? r.json() : null; })
              .then(function(d) {
                if (d && d.csrf_token && typeof window.setCpCsrfToken === 'function') {
                  window.setCpCsrfToken(d.csrf_token);
                }
              })
              .catch(function() {});
          }
        }, 5 * 60 * 1000);
      </script>
      <script src="js/live_access_sync.js"></script>
