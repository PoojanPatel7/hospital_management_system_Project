<?php
require_once 'auth.php';
require_once 'db.php';
require_once __DIR__ . '/includes/hospital_config.php';

$file_id = (int)($_GET['id'] ?? 0);
$token = trim($_GET['token'] ?? '');

// Permissions check
$is_admin = (!empty($_SESSION['is_admin'])
    || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin')
    || (!empty($_SESSION['hospital_id']) && empty($_SESSION['staff_id']))
    || (isset($_SESSION['staff_role']) && (strtolower($_SESSION['staff_role']) === 'system administrator' || strpos(strtolower($_SESSION['staff_role']), 'admin') !== false)));
$staff_id = (int)($_SESSION['staff_id'] ?? 0);
$isStaffSession = ($staff_id > 0 || $is_admin || !empty($_SESSION['hospital_id']));

if (!$file_id) {
    header("Location: " . ($isStaffSession ? "patients.php" : "patient_book.php"));
    exit;
}

// Fetch target file along with patient demographics
$stmt = $conn->prepare("
    SELECT pf.*,
           p.id as patient_mrn, p.name as patient_name, p.surname as patient_surname,
           p.gender as patient_gender, p.age as patient_age, p.blood_group as patient_blood,
           p.phone as patient_phone, p.emergency_contact_name, p.emergency_contact_phone, p.qr_token
    FROM patient_files pf
    LEFT JOIN patients p ON pf.patient_id = p.id
    WHERE pf.id = ?
");
$stmt->bind_param("i", $file_id);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc();

if (!$file) {
    $publicPageTitle = 'File Not Found | ' . CP_HOSPITAL_FULL_NAME;
    if ($isStaffSession) {
        include 'includes/header.php';
    } else {
        include 'includes/public_header.php';
    }
    ?>
    <div class="max-w-lg mx-auto my-10 cp-card p-6 sm:p-8 text-center space-y-4">
      <div class="w-14 h-14 rounded-2xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-2xl mx-auto">
        <i class="fa-solid fa-file-circle-xmark"></i>
      </div>
      <h1 class="text-xl font-extrabold text-[#182026]">Medical File Not Found</h1>
      <p class="text-xs sm:text-sm text-[#4B5563] leading-relaxed">
        Medical file <span class="cp-mono cp-num font-bold text-[#182026]">#<?= (int)$file_id ?></span> could not be located or may have been removed.
      </p>
      <div class="pt-2 flex flex-wrap gap-2 justify-center">
        <?php if ($isStaffSession): ?>
          <a href="patient_file.php" class="cp-btn cp-btn-primary !min-h-[44px]">Medical Files Hub</a>
          <a href="patients.php" class="cp-btn cp-btn-secondary !min-h-[44px]">Patient Directory</a>
        <?php else: ?>
          <a href="patient_book.php" class="cp-btn cp-btn-primary !min-h-[44px]">Patient Portal</a>
        <?php endif; ?>
      </div>
    </div>
    <?php
    if ($isStaffSession) {
        include 'includes/footer.php';
    } else {
        include 'includes/public_footer.php';
    }
    exit;
}

$patient_id = $file['patient_id'];

$canViewFiles = $is_admin || ($staff_id > 0 && checkStaffPermission($conn, $staff_id, 'can_view_files'));
$canUpload = $is_admin || ($staff_id > 0 && (checkStaffPermission($conn, $staff_id, 'can_upload') || checkStaffPermission($conn, $staff_id, 'can_upload_files')));
$canDownloadPdf = $is_admin || ($staff_id > 0 && (function_exists('hasPermission') ? hasPermission($conn, 'can_download_pdf') : true));

// Token fallback (for public unauthenticated patient QR scan ONLY)
$isGuestTokenMode = false;
if (!$canViewFiles && $staff_id === 0 && !$is_admin && !empty($token)) {
    if (!empty($file['qr_token']) && hash_equals((string)$file['qr_token'], (string)$token)) {
        $canViewFiles = true;
        $isGuestTokenMode = true;
    }
}

if (!$canViewFiles) {
    $publicPageTitle = 'Access Restricted | ' . CP_HOSPITAL_FULL_NAME;
    if ($isStaffSession) {
        include 'includes/header.php';
    } else {
        include 'includes/public_header.php';
    }
    ?>
    <div class="max-w-md mx-auto my-10 cp-card p-6 sm:p-8 text-center space-y-4">
      <div class="w-14 h-14 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-2xl mx-auto">
        <i class="fa-solid fa-lock"></i>
      </div>
      <h1 class="text-xl font-extrabold text-[#182026]">Access Restricted</h1>
      <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
        <?php if ($isStaffSession): ?>
          Your staff account has <strong>Upload-Only</strong> authorization. Viewing archived medical records, scans, and attachments is restricted.
        <?php else: ?>
          A valid patient QR pass token or authorized staff session is required to open this clinical document.
        <?php endif; ?>
      </p>
      <div class="pt-2 flex flex-wrap gap-2 justify-center">
        <?php if ($isStaffSession): ?>
          <a href="dashboard.php" class="cp-btn cp-btn-ink !min-h-[44px]">Go to Dashboard</a>
          <a href="patients.php" class="cp-btn cp-btn-secondary !min-h-[44px]">Patient Directory</a>
        <?php else: ?>
          <a href="login.php" class="cp-btn cp-btn-primary !min-h-[44px]">Staff Sign In</a>
          <a href="patient_book.php" class="cp-btn cp-btn-secondary !min-h-[44px]">Patient Portal</a>
        <?php endif; ?>
      </div>
    </div>
    <?php
    if ($isStaffSession) {
        include 'includes/footer.php';
    } else {
        include 'includes/public_footer.php';
    }
    exit;
}

// Helper function for highlighted date (e.g. 6-May-2020)
function formatHighlightDate($dateStr) {
    if (empty($dateStr)) return '';
    $ts = strtotime($dateStr);
    if ($ts === false) return $dateStr;
    return date('j-M-Y', $ts);
}

// Fetch all files for this patient for the bottom filmstrip navigation
$stmtAll = $conn->prepare("
    SELECT id, title, category, file_name, mime_type, file_size, record_date, created_at,
           DATE_FORMAT(COALESCE(record_date, created_at), '%e-%b-%Y') as formatted_date
    FROM patient_files
    WHERE patient_id = ?
    ORDER BY record_date DESC, id DESC
");
$stmtAll->bind_param("s", $patient_id);
$stmtAll->execute();
$allFiles = $stmtAll->get_result()->fetch_all(MYSQLI_ASSOC);

$isPdf = ($file['mime_type'] === 'application/pdf') ||
         (strtolower(pathinfo($file['file_name'] ?? '', PATHINFO_EXTENSION)) === 'pdf');

$tokenParam = !empty($token) ? ('&token=' . urlencode($token)) : '';
$fileUrl = "api/file.php?id=" . $file['id'] . "&file=" . urlencode($file['file_name'] ?: 'file') . $tokenParam;
$downloadUrl = "api/file.php?id=" . $file['id'] . "&download=1" . $tokenParam;
$backProfileUrl = $isGuestTokenMode
    ? ("patient_profile.php?token=" . urlencode($token))
    : ("patient_profile.php?id=" . urlencode($patient_id));

$patientFullName = trim(($file['patient_name'] ?? '') . ' ' . ($file['patient_surname'] ?? '')) ?: 'Patient';
$patientInitials = cp_initials($patientFullName, 'PT');

$currentFileDateRaw = !empty($file['record_date']) ? $file['record_date'] : $file['created_at'];
$highlightDate = formatHighlightDate($currentFileDateRaw);

$viewerStyles = <<<HTML
<style>
  #viewport-container {
    touch-action: none;
    cursor: grab;
  }
  #viewport-container.grabbing {
    cursor: grabbing;
  }
  #viewer-img {
    transition: transform 0.05s ease-out;
    transform-origin: center center;
    max-width: none;
    will-change: transform;
  }
  .filmstrip-scroll {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-x;
  }
  .filmstrip-scroll::-webkit-scrollbar {
    height: 6px;
  }
  .filmstrip-scroll::-webkit-scrollbar-track {
    background: #FAF7F2;
  }
  .filmstrip-scroll::-webkit-scrollbar-thumb {
    background: #CBBFA9;
    border-radius: 9999px;
  }
  @media print {
    body * {
      visibility: hidden !important;
    }
    #printable-area, #printable-area * {
      visibility: visible !important;
    }
    #printable-area {
      display: block !important;
      position: absolute !important;
      left: 0 !important;
      top: 0 !important;
      width: 100% !important;
      background: #ffffff !important;
      color: #182026 !important;
    }
    #printable-area img {
      max-width: 100% !important;
      height: auto !important;
      display: block !important;
      margin: 0 auto !important;
    }
    .no-print {
      display: none !important;
    }
  }
</style>
HTML;

if ($isGuestTokenMode) {
    $publicPageTitle = $patientFullName . ' | ' . ($file['title'] ?: 'Medical File') . ' (' . $highlightDate . ')';
    $publicHeadExtra = $viewerStyles;
    include 'includes/public_header.php';
} else {
    include 'includes/header.php';
    echo $viewerStyles;
}
?>

<div class="space-y-5 max-w-[1440px] mx-auto pb-8 no-print">

  <!-- ================= TOP CLINICAL FILE TOOLBAR ================= -->
  <section class="cp-card p-4 sm:p-5 flex flex-col xl:flex-row xl:items-center justify-between gap-4" data-cp-enter>
    <div class="flex items-start sm:items-center gap-3 min-w-0">
      <a
        href="<?= htmlspecialchars($backProfileUrl) ?>"
        class="cp-btn cp-btn-secondary !min-h-[44px] !w-11 !p-0 shrink-0"
        title="Back to Patient Dossier"
        aria-label="Back to Patient Dossier"
      >
        <i class="fa-solid fa-arrow-left text-sm"></i>
      </a>

      <div class="min-w-0 flex-1 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="text-base sm:text-xl font-extrabold text-[#182026] truncate <?= $isStaffSession ? 'cp-phi-mask' : '' ?>">
            <?= htmlspecialchars($patientFullName) ?>
          </h1>

          <span class="px-2 py-0.5 rounded-md bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] cp-mono cp-num text-[11px] font-bold shrink-0">
            MRN: <?= htmlspecialchars($patient_id) ?>
          </span>

          <?php if ($highlightDate): ?>
          <span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[11px] cp-num">
            <i class="fa-regular fa-calendar-check text-[#B45309]"></i>
            <span><?= htmlspecialchars($highlightDate) ?></span>
          </span>
          <?php endif; ?>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs text-[#4B5563]">
          <span class="font-bold text-[#182026] truncate"><?= htmlspecialchars($file['title'] ?: 'Doctor Letterhead Pad') ?></span>
          <span class="text-[#CBBFA9]">&bull;</span>
          <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[10px]">
            <?= htmlspecialchars($file['category'] ?: 'Medical File') ?>
          </span>
          <?php if ($isGuestTokenMode): ?>
          <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">
            <i class="fa-solid fa-shield-check"></i> Patient QR View
          </span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Primary Viewer Actions -->
    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <?php if ($isStaffSession): ?>
      <button
        type="button"
        data-cp-privacy-toggle
        onclick="toggleCarePulsePrivacy()"
        aria-pressed="false"
        class="cp-btn cp-btn-secondary !min-h-[44px] !px-3 text-xs"
        title="Mask patient name on shared monitors"
      >
        <i class="fa-regular fa-eye-slash text-xs"></i>
        <span class="cp-privacy-label hidden sm:inline">Privacy: Off</span>
      </button>
      <?php endif; ?>

      <?php if ($canUpload): ?>
      <button
        type="button"
        onclick="openUploadModal()"
        class="cp-btn cp-btn-pine !min-h-[44px] !px-3.5 text-xs"
        title="Upload more images or doctor pads"
      >
        <i class="fa-solid fa-camera"></i>
        <span>+ Add Images</span>
      </button>
      <?php endif; ?>

      <button
        type="button"
        onclick="triggerPrint()"
        class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 text-xs"
        title="Print File"
      >
        <i class="fa-solid fa-print"></i>
        <span class="hidden sm:inline">Print</span>
      </button>

      <a
        href="<?= htmlspecialchars($downloadUrl) ?>"
        download
        class="cp-btn cp-btn-primary !min-h-[44px] !px-3.5 text-xs"
        title="Download Original File"
      >
        <i class="fa-solid fa-download"></i>
        <span>Download</span>
      </a>

      <button
        type="button"
        onclick="openInfoModal()"
        class="cp-btn cp-btn-secondary !min-h-[44px] !px-3 text-xs"
        title="View Patient &amp; File Details"
      >
        <i class="fa-solid fa-circle-info text-[#A8432A]"></i>
        <span class="hidden sm:inline">Details</span>
      </button>
    </div>
  </section>

  <!-- ================= MAIN DIAGNOSTIC VIEWER + METADATA PANEL ================= -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

    <!-- Left/Center: Interactive Document Canvas (8 cols on desktop) -->
    <section class="lg:col-span-8 cp-card overflow-hidden flex flex-col" data-cp-enter>
      <?php if (!$isPdf): ?>
      <div class="px-4 py-2.5 bg-[#FAF7F2] border-b border-[#E2D9CC] flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-1.5">
          <button
            type="button"
            onclick="zoomStep(-0.25)"
            class="cp-btn cp-btn-secondary !min-h-[38px] !w-9 !p-0 text-xs"
            title="Zoom Out (-)"
            aria-label="Zoom out"
          >
            <i class="fa-solid fa-magnifying-glass-minus"></i>
          </button>
          <span id="zoom-level-text" class="px-2.5 py-1 rounded-lg bg-white border border-[#E2D9CC] text-xs cp-mono cp-num font-extrabold text-[#182026] min-w-[58px] text-center">
            100%
          </span>
          <button
            type="button"
            onclick="zoomStep(0.25)"
            class="cp-btn cp-btn-secondary !min-h-[38px] !w-9 !p-0 text-xs"
            title="Zoom In (+)"
            aria-label="Zoom in"
          >
            <i class="fa-solid fa-magnifying-glass-plus"></i>
          </button>
          <button
            type="button"
            onclick="rotateImage()"
            class="cp-btn cp-btn-secondary !min-h-[38px] !px-2.5 !py-1 text-xs"
            title="Rotate 90 degrees"
          >
            <i class="fa-solid fa-rotate-right"></i>
            <span class="hidden sm:inline">Rotate</span>
          </button>
          <button
            type="button"
            onclick="resetZoomPan()"
            class="cp-btn cp-btn-secondary !min-h-[38px] !px-2.5 !py-1 text-xs"
            title="Reset View (Fit)"
          >
            <i class="fa-solid fa-arrows-rotate"></i>
            <span class="hidden sm:inline">Fit</span>
          </button>
        </div>

        <span class="text-[11px] font-semibold text-[#5C6470] hidden sm:inline">
          Drag to pan &bull; Scroll or pinch to zoom
        </span>
      </div>
      <?php else: ?>
      <div class="px-4 py-2.5 bg-[#FAF7F2] border-b border-[#E2D9CC] flex items-center justify-between gap-2 text-xs">
        <span class="font-bold text-[#182026] flex items-center gap-2">
          <i class="fa-solid fa-file-pdf text-[#C81E1E]"></i>
          <span>Embedded PDF Document</span>
        </span>
        <a href="<?= htmlspecialchars($fileUrl) ?>" target="_blank" rel="noopener" class="font-extrabold text-[#A8432A] hover:underline inline-flex items-center gap-1">
          <span>Open Full Tab</span>
          <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
        </a>
      </div>
      <?php endif; ?>

      <!-- High-Contrast Clinical Inspection Canvas -->
      <div class="relative bg-[#182026] h-[54vh] sm:h-[62vh] lg:h-[68vh] min-h-[340px] flex items-center justify-center overflow-hidden">
        <?php if ($isPdf): ?>
          <iframe src="<?= htmlspecialchars($fileUrl) ?>#toolbar=1" class="w-full h-full bg-white border-0" title="Medical PDF Viewer"></iframe>
        <?php else: ?>
          <div id="viewer-loading-overlay" class="hidden absolute inset-0 z-10 p-6 flex items-center justify-center bg-[#182026]">
            <div class="w-full max-w-md space-y-3">
              <div class="cp-skel h-4 w-40 mx-auto"></div>
              <div class="cp-skel h-64 w-full rounded-xl"></div>
            </div>
          </div>

          <div id="viewport-container" class="w-full h-full flex items-center justify-center overflow-hidden relative touch-none">
            <img
              id="viewer-img"
              src="<?= htmlspecialchars($fileUrl) ?>"
              alt="<?= htmlspecialchars($file['title'] ?: 'Medical File') ?>"
              class="max-h-full max-w-full object-contain select-none pointer-events-none rounded-lg"
              onload="handleViewerImageLoaded()"
              onerror="handleViewerImageError()"
            />
          </div>

          <!-- Mobile Quick Floating Controls -->
          <div class="md:hidden absolute bottom-3 right-3 z-20 flex flex-col gap-2 pointer-events-auto">
            <button type="button" onclick="zoomStep(0.3)" aria-label="Zoom in" class="w-11 h-11 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] shadow-lg flex items-center justify-center active:scale-95 transition cursor-pointer">
              <i class="fa-solid fa-plus text-xs"></i>
            </button>
            <button type="button" onclick="zoomStep(-0.3)" aria-label="Zoom out" class="w-11 h-11 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] shadow-lg flex items-center justify-center active:scale-95 transition cursor-pointer">
              <i class="fa-solid fa-minus text-xs"></i>
            </button>
            <button type="button" onclick="rotateImage()" aria-label="Rotate image" class="w-11 h-11 rounded-xl bg-white border border-[#E2D9CC] text-[#182026] shadow-lg flex items-center justify-center active:scale-95 transition cursor-pointer">
              <i class="fa-solid fa-rotate-right text-xs"></i>
            </button>
            <button type="button" onclick="resetZoomPan()" aria-label="Reset zoom" class="w-11 h-11 rounded-xl bg-[#A8432A] text-white shadow-lg flex items-center justify-center active:scale-95 transition cursor-pointer">
              <i class="fa-solid fa-arrows-rotate text-xs"></i>
            </button>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Right: Structured Clinical & File Metadata Sidebar (4 cols on desktop) -->
    <aside class="lg:col-span-4 space-y-4" data-cp-enter>
      <!-- Patient Demographics Card -->
      <div class="cp-card p-5 space-y-3.5">
        <div class="flex items-center gap-3 pb-3 border-b border-[#E2D9CC]">
          <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-sm flex items-center justify-center shrink-0">
            <?= htmlspecialchars($patientInitials) ?>
          </div>
          <div class="min-w-0 flex-1">
            <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Patient Identity</div>
            <h2 class="text-base font-extrabold text-[#182026] truncate <?= $isStaffSession ? 'cp-phi-mask' : '' ?>">
              <?= htmlspecialchars($patientFullName) ?>
            </h2>
          </div>
          <span class="px-2 py-0.5 rounded-md bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] cp-mono cp-num text-[11px] font-bold shrink-0">
            <?= htmlspecialchars($patient_id) ?>
          </span>
        </div>

        <div class="grid grid-cols-3 gap-2 text-xs">
          <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
            <div class="text-[10px] font-bold uppercase text-[#5C6470]">Sex</div>
            <div class="font-extrabold text-[#182026] mt-0.5 truncate"><?= htmlspecialchars($file['patient_gender'] ?: '--') ?></div>
          </div>
          <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
            <div class="text-[10px] font-bold uppercase text-[#5C6470]">Age</div>
            <div class="font-extrabold text-[#182026] cp-num mt-0.5"><?= htmlspecialchars($file['patient_age'] ? $file['patient_age'] . ' Y' : '--') ?></div>
          </div>
          <div class="p-2.5 rounded-xl bg-[#FEE2E2]/50 border border-[#FCA5A5]">
            <div class="text-[10px] font-bold uppercase text-[#991B1B]">Blood</div>
            <div class="font-extrabold text-[#C81E1E] mt-0.5"><?= htmlspecialchars($file['patient_blood'] ?: '--') ?></div>
          </div>
        </div>

        <?php if (!empty($file['patient_phone']) || !empty($file['emergency_contact_phone'])): ?>
        <div class="space-y-2 pt-1 text-xs">
          <?php if (!empty($file['patient_phone'])): ?>
          <div class="flex items-center justify-between gap-2">
            <span class="text-[#5C6470] font-semibold">Mobile</span>
            <span class="cp-num font-bold text-[#0F6B58]"><?= htmlspecialchars($file['patient_phone']) ?></span>
          </div>
          <?php endif; ?>
          <?php if (!empty($file['emergency_contact_name']) || !empty($file['emergency_contact_phone'])): ?>
          <div class="flex items-center justify-between gap-2">
            <span class="text-[#5C6470] font-semibold">Emergency</span>
            <span class="cp-num font-semibold text-[#182026] text-right truncate">
              <?= htmlspecialchars(trim(($file['emergency_contact_name'] ?? '') . ' ' . ($file['emergency_contact_phone'] ? '(' . $file['emergency_contact_phone'] . ')' : ''))) ?>
            </span>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Document Metadata Card -->
      <div class="cp-card p-5 space-y-3.5">
        <div class="flex items-center justify-between pb-2.5 border-b border-[#E2D9CC]">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Document Metadata</h3>
          <span class="text-[11px] cp-mono cp-num font-bold text-[#5C6470]">
            <?= number_format(($file['file_size'] ?? 0) / 1024, 1) ?> KB
          </span>
        </div>

        <div class="space-y-2.5 text-xs">
          <div class="flex items-start justify-between gap-3">
            <span class="text-[#5C6470] font-semibold shrink-0">Title</span>
            <span class="font-bold text-[#182026] text-right"><?= htmlspecialchars($file['title'] ?: 'Doctor Letterhead Pad') ?></span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-[#5C6470] font-semibold shrink-0">Category</span>
            <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[10px]">
              <?= htmlspecialchars($file['category'] ?: 'Medical File') ?>
            </span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-[#5C6470] font-semibold shrink-0">Record Date</span>
            <span class="cp-mono cp-num font-extrabold text-[#182026]"><?= htmlspecialchars($highlightDate ?: '--') ?></span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-[#5C6470] font-semibold shrink-0">Uploaded By</span>
            <span class="font-semibold text-[#182026] text-right"><?= htmlspecialchars($file['uploaded_by_name'] ?: 'Hospital Staff') ?></span>
          </div>
          <div class="flex items-start justify-between gap-3">
            <span class="text-[#5C6470] font-semibold shrink-0">File Name</span>
            <span class="cp-mono text-[11px] text-[#4B5563] text-right break-all"><?= htmlspecialchars($file['file_name'] ?: 'record') ?></span>
          </div>
        </div>

        <?php if (!empty($file['highlight'])): ?>
        <div class="p-3 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] text-xs">
          <div class="text-[10px] font-extrabold uppercase tracking-wider mb-0.5">Clinical Highlight</div>
          <p class="font-bold"><?= htmlspecialchars($file['highlight']) ?></p>
        </div>
        <?php endif; ?>

        <?php if (!empty($file['description'])): ?>
        <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs text-[#182026]">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Clinical Notes</div>
          <p class="leading-relaxed"><?= nl2br(htmlspecialchars($file['description'])) ?></p>
        </div>
        <?php endif; ?>

        <div class="pt-2 space-y-2">
          <a href="<?= htmlspecialchars($backProfileUrl) ?>" class="cp-btn cp-btn-ink w-full !min-h-[44px] text-xs">
            <i class="fa-solid fa-folder-open"></i>
            <span>Open Full Patient Dossier</span>
          </a>

          <?php if ($canDownloadPdf || $isGuestTokenMode): ?>
          <button type="button" onclick="generatePatientPDF(patientId)" class="cp-btn cp-btn-secondary w-full !min-h-[44px] text-xs">
            <i class="fa-solid fa-file-pdf text-[#C81E1E]"></i>
            <span>Export Complete Medical PDF</span>
          </button>
          <?php endif; ?>
        </div>
      </div>
    </aside>

  </div>

  <!-- ================= PATIENT MEDICAL DOSSIER FILMSTRIP & MOBILE CARDS ================= -->
  <section class="cp-card p-4 sm:p-5 space-y-3.5" data-cp-enter>
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-[11px] cp-num">
          <i class="fa-solid fa-photo-film text-[#A8432A]"></i>
          <span>All Medical Files (<?= count($allFiles) ?>)</span>
        </span>
        <span class="text-xs text-[#5C6470] hidden sm:inline">Select any record to switch view</span>
      </div>
      <?php if ($canUpload): ?>
      <button type="button" onclick="openUploadModal()" class="cp-btn cp-btn-pine !min-h-[38px] !px-3 !text-xs">
        <i class="fa-solid fa-plus text-[10px]"></i>
        <span>Add More</span>
      </button>
      <?php endif; ?>
    </div>

    <!-- Desktop & Tablet Filmstrip Carousel (>= 768px) -->
    <div id="filmstrip-carousel" class="hidden md:flex items-center gap-2.5 overflow-x-auto filmstrip-scroll pb-1.5">
      <?php foreach ($allFiles as $fItem):
        $active = ($fItem['id'] == $file_id);
        $isItemPdf = ($fItem['mime_type'] === 'application/pdf') || (strtolower(pathinfo($fItem['file_name'] ?? '', PATHINFO_EXTENSION)) === 'pdf');
        $thumbUrl = "api/file.php?id=" . $fItem['id'] . "&thumb=1" . $tokenParam;
        $itemDate = $fItem['formatted_date'];
      ?>
        <a
          href="patient_file_view.php?id=<?= (int)$fItem['id'] ?><?= $tokenParam ?>"
          id="filmstrip-card-<?= (int)$fItem['id'] ?>"
          class="filmstrip-card flex items-center gap-2.5 p-2 pr-3 rounded-xl border transition shrink-0 <?= $active ? 'filmstrip-active-card bg-[#FCEEE9] border-[#A8432A] ring-2 ring-[#A8432A]/25' : 'bg-[#FAF7F2] hover:bg-[#F2ECE1] border-[#E2D9CC]' ?>"
          style="min-width: 175px; max-width: 220px;"
        >
          <div class="w-12 h-12 rounded-lg bg-white border border-[#E2D9CC] flex items-center justify-center overflow-hidden shrink-0 relative">
            <?php if ($isItemPdf): ?>
              <i class="fa-solid fa-file-pdf text-[#C81E1E] text-lg"></i>
            <?php else: ?>
              <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="thumb" class="w-full h-full object-cover" onerror="this.outerHTML='<i class=\'fa-solid fa-file-image text-[#A8432A] text-lg\'></i>'" />
            <?php endif; ?>
            <?php if ($active): ?>
              <span class="absolute bottom-0 inset-x-0 bg-[#A8432A] text-[8px] font-extrabold uppercase text-center text-white leading-tight py-0.5">ACTIVE</span>
            <?php endif; ?>
          </div>
          <div class="min-w-0 flex-1">
            <div class="text-xs font-extrabold text-[#182026] truncate <?= $active ? 'text-[#A8432A]' : '' ?>"><?= htmlspecialchars($fItem['title'] ?: 'File') ?></div>
            <div class="text-[11px] font-bold text-[#B45309] cp-mono cp-num truncate mt-0.5">
              <?= htmlspecialchars($itemDate) ?>
            </div>
            <div class="text-[10px] font-semibold text-[#5C6470] truncate"><?= htmlspecialchars($fItem['category'] ?: 'Other') ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <!-- Mobile Single-Column File Cards (< 768px) -->
    <div class="md:hidden space-y-2.5">
      <?php foreach ($allFiles as $fItem):
        $active = ($fItem['id'] == $file_id);
        $isItemPdf = ($fItem['mime_type'] === 'application/pdf') || (strtolower(pathinfo($fItem['file_name'] ?? '', PATHINFO_EXTENSION)) === 'pdf');
        $thumbUrl = "api/file.php?id=" . $fItem['id'] . "&thumb=1" . $tokenParam;
        $itemDate = $fItem['formatted_date'];
      ?>
        <a
          href="patient_file_view.php?id=<?= (int)$fItem['id'] ?><?= $tokenParam ?>"
          class="flex items-center justify-between gap-3 p-3 rounded-xl border transition min-h-[64px] <?= $active ? 'bg-[#FCEEE9] border-[#A8432A]' : 'bg-[#FAF7F2] border-[#E2D9CC]' ?>"
        >
          <div class="flex items-center gap-3 min-w-0 flex-1">
            <div class="w-12 h-12 rounded-lg bg-white border border-[#E2D9CC] flex items-center justify-center overflow-hidden shrink-0">
              <?php if ($isItemPdf): ?>
                <i class="fa-solid fa-file-pdf text-[#C81E1E] text-lg"></i>
              <?php else: ?>
                <img src="<?= htmlspecialchars($thumbUrl) ?>" alt="thumb" class="w-full h-full object-cover" onerror="this.outerHTML='<i class=\'fa-solid fa-file-image text-[#A8432A] text-lg\'></i>'" />
              <?php endif; ?>
            </div>
            <div class="min-w-0 flex-1">
              <div class="text-xs font-extrabold text-[#182026] truncate"><?= htmlspecialchars($fItem['title'] ?: 'File') ?></div>
              <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[11px]">
                <span class="cp-mono cp-num font-bold text-[#B45309]"><?= htmlspecialchars($itemDate) ?></span>
                <span class="text-[#CBBFA9]">&bull;</span>
                <span class="font-semibold text-[#4B5563]"><?= htmlspecialchars($fItem['category'] ?: 'Other') ?></span>
                <span class="text-[#CBBFA9]">&bull;</span>
                <span class="cp-num text-[#5C6470]"><?= number_format(($fItem['file_size'] ?? 0) / 1024, 1) ?> KB</span>
              </div>
            </div>
          </div>
          <?php if ($active): ?>
            <span class="cp-pill bg-[#A8432A] text-white text-[10px] shrink-0">Viewing</span>
          <?php else: ?>
            <i class="fa-solid fa-chevron-right text-xs text-[#5C6470] shrink-0"></i>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

</div>

<!-- ================= CLEAN BONE WHITE INFO MODAL ================= -->
<div id="modal-file-info" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto no-print" onclick="closeInfoModal()" role="dialog" aria-modal="true" aria-labelledby="info-modal-title">
  <div class="cp-card bg-white border border-[#E2D9CC] rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl relative my-auto" onclick="event.stopPropagation()">
    <button type="button" onclick="closeInfoModal()" aria-label="Close details dialog" class="absolute top-4 right-4 text-[#4B5563] hover:text-[#182026] w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center transition cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 pb-3 border-b border-[#E2D9CC] pr-10">
      <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-file-medical"></i>
      </div>
      <div>
        <h3 id="info-modal-title" class="text-sm sm:text-base font-extrabold text-[#182026]">Patient &amp; Document Details</h3>
        <p class="text-[11px] text-[#5C6470]">Complete summary for clinical reference</p>
      </div>
    </div>

    <div class="mt-4 space-y-3.5 text-xs">
      <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-extrabold uppercase text-[#5C6470] tracking-wider">Patient Name</span>
          <span class="text-xs cp-mono cp-num font-bold text-[#A8432A]">MRN: <?= htmlspecialchars($patient_id) ?></span>
        </div>
        <div class="text-sm font-extrabold text-[#182026] <?= $isStaffSession ? 'cp-phi-mask' : '' ?>"><?= htmlspecialchars($patientFullName) ?></div>
        <div class="flex items-center gap-2 flex-wrap text-[11px] text-[#4B5563] cp-num">
          <span><?= htmlspecialchars($file['patient_gender'] ?? 'Not specified') ?></span>
          <span>&bull;</span>
          <span><?= htmlspecialchars($file['patient_age'] ? $file['patient_age'] . ' Years' : '--') ?></span>
          <span>&bull;</span>
          <span class="font-bold text-[#C81E1E]">Blood: <?= htmlspecialchars($file['patient_blood'] ?: 'Unknown') ?></span>
        </div>
        <?php if (!empty($file['patient_phone'])): ?>
        <div class="pt-1 text-[11px] text-[#0F6B58] font-bold cp-num flex items-center gap-1.5">
          <i class="fa-solid fa-phone text-[10px]"></i>
          <span><?= htmlspecialchars($file['patient_phone']) ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($file['emergency_contact_name']) || !empty($file['emergency_contact_phone'])): ?>
        <div class="pt-1 text-[11px] text-[#4B5563] cp-num flex items-center gap-1.5">
          <i class="fa-solid fa-shield-halved text-[#B45309] text-[10px]"></i>
          <span>Em: <?= htmlspecialchars(trim(($file['emergency_contact_name'] ?? '') . ' ' . ($file['emergency_contact_phone'] ? '(' . $file['emergency_contact_phone'] . ')' : ''))) ?></span>
        </div>
        <?php endif; ?>
      </div>

      <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
        <div>
          <span class="text-[10px] font-extrabold uppercase text-[#5C6470] tracking-wider block mb-0.5">Document Title</span>
          <div class="text-xs font-extrabold text-[#182026]"><?= htmlspecialchars($file['title'] ?: 'Doctor Letterhead Pad') ?></div>
        </div>

        <div class="grid grid-cols-2 gap-2 pt-1">
          <div>
            <span class="text-[10px] font-extrabold uppercase text-[#5C6470] tracking-wider block mb-0.5">Category</span>
            <span class="inline-block px-2 py-0.5 rounded bg-[#FCEEE9] text-[#A8432A] font-bold border border-[#F2C9BE] text-[10px]">
              <?= htmlspecialchars($file['category'] ?: 'Medical File') ?>
            </span>
          </div>
          <div>
            <span class="text-[10px] font-extrabold uppercase text-[#5C6470] tracking-wider block mb-0.5">Date</span>
            <span class="inline-block px-2 py-0.5 rounded bg-[#FEF3C7] text-[#78350F] font-extrabold border border-[#FCD34D] text-[10px] cp-mono cp-num">
              <?= htmlspecialchars($highlightDate) ?>
            </span>
          </div>
        </div>

        <div>
          <span class="text-[10px] font-extrabold uppercase text-[#5C6470] tracking-wider block mb-0.5">Uploaded By</span>
          <span class="text-[#182026] font-semibold flex items-center gap-1.5">
            <i class="fa-solid fa-user-doctor text-[#A8432A] text-[10px]"></i>
            <?= htmlspecialchars($file['uploaded_by_name'] ?: 'Hospital Staff') ?>
          </span>
        </div>

        <?php if (!empty($file['highlight'])): ?>
        <div class="p-2.5 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F]">
          <span class="text-[10px] font-extrabold uppercase block mb-0.5">Clinical Highlight</span>
          <p class="font-bold text-[11px]"><?= htmlspecialchars($file['highlight']) ?></p>
        </div>
        <?php endif; ?>

        <?php if (!empty($file['description'])): ?>
        <div>
          <span class="text-[10px] font-extrabold uppercase text-[#5C6470] tracking-wider block mb-0.5">Notes</span>
          <p class="text-[#182026] bg-white p-2.5 rounded-xl border border-[#E2D9CC] leading-relaxed"><?= nl2br(htmlspecialchars($file['description'])) ?></p>
        </div>
        <?php endif; ?>

        <div class="text-[11px] text-[#5C6470] cp-mono cp-num pt-1">
          File: <?= htmlspecialchars($file['file_name']) ?> (<?= number_format(($file['file_size'] ?? 0) / 1024, 1) ?> KB)
        </div>
      </div>
    </div>

    <div class="mt-4 pt-3 border-t border-[#E2D9CC] flex items-center justify-between gap-2 flex-wrap">
      <a href="<?= htmlspecialchars($backProfileUrl) ?>" class="cp-btn cp-btn-ink !min-h-[40px] !px-3.5 text-xs">
        <i class="fa-solid fa-user-injured"></i>
        <span>Full Patient Profile</span>
      </a>
      <div class="flex items-center gap-2">
        <?php if ($canDownloadPdf || $isGuestTokenMode): ?>
        <button type="button" onclick="generatePatientPDF(patientId)" class="cp-btn cp-btn-secondary !min-h-[40px] !px-3 text-xs text-[#C81E1E]" title="Export Complete Medical File PDF">
          <i class="fa-solid fa-file-pdf"></i>
          <span>PDF</span>
        </button>
        <?php endif; ?>
        <button type="button" onclick="closeInfoModal()" class="cp-btn cp-btn-secondary !min-h-[40px] !px-3.5 text-xs">
          Close
        </button>
      </div>
    </div>
  </div>
</div>

<?php if ($canUpload): ?>
<!-- ================= MULTIPLE IMAGES UPLOAD MODAL ================= -->
<div id="modal-upload-images" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto no-print" onclick="closeUploadModal()" role="dialog" aria-modal="true" aria-labelledby="upload-modal-title">
  <div class="cp-card bg-white text-[#182026] rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-[#E2D9CC] relative my-auto" onclick="event.stopPropagation()">
    <button type="button" onclick="closeUploadModal()" aria-label="Close upload dialog" class="absolute top-4 right-4 text-[#4B5563] hover:text-[#182026] w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center transition cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-[#E2D9CC] pr-10">
      <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-camera"></i>
      </div>
      <div class="min-w-0">
        <h3 id="upload-modal-title" class="text-base font-extrabold text-[#182026]">Upload Multiple Images / Files</h3>
        <p class="text-xs text-[#5C6470] truncate">For patient <span class="cp-phi-mask font-bold text-[#182026]"><?= htmlspecialchars($patientFullName) ?></span> (MRN: <span class="cp-mono cp-num"><?= htmlspecialchars($patient_id) ?></span>)</p>
      </div>
    </div>

    <form id="view-upload-form" onsubmit="handleViewerMultiUpload(event)" class="space-y-3.5">
      <div>
        <input type="file" id="viewer-files-input" accept="image/*,application/pdf" multiple class="hidden" onchange="handleViewerFileSelection(this)">

        <button
          type="button"
          onclick="document.getElementById('viewer-files-input').click()"
          class="w-full border-2 border-dashed border-[#A7DFD2] hover:border-[#0F6B58] bg-[#E7F5F1]/45 hover:bg-[#E7F5F1] rounded-2xl p-4 text-center cursor-pointer transition"
        >
          <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center mx-auto mb-1.5 text-lg">
            <i class="fa-solid fa-images"></i>
          </div>
          <p class="text-xs sm:text-sm font-extrabold text-[#182026]">Tap to Select Multiple Images or PDFs</p>
          <p class="text-[11px] text-[#5C6470] mt-0.5">Choose photos from gallery or capture with camera</p>
        </button>

        <div id="viewer-preview-container" class="hidden mt-3 p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
          <div class="flex items-center justify-between text-xs font-bold text-[#182026] px-1">
            <span id="viewer-selected-count" class="cp-num">0 files selected</span>
            <button type="button" onclick="clearViewerFiles()" class="text-[#C81E1E] hover:underline text-[11px] font-bold cursor-pointer">Clear all</button>
          </div>
          <div id="viewer-preview-list" class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-48 overflow-y-auto p-1 custom-scrollbar"></div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="viewer-file-title" class="block text-xs font-bold text-[#182026] mb-1">Document Title</label>
          <input type="text" id="viewer-file-title" value="Doctor Letterhead Pad" required class="cp-input !min-h-[42px] !text-xs">
        </div>
        <div>
          <label for="viewer-file-category" class="block text-xs font-bold text-[#182026] mb-1">Category</label>
          <select id="viewer-file-category" class="cp-input !min-h-[42px] !text-xs">
            <option value="Doctor Letterhead">Doctor Letterhead</option>
            <option value="Prescription">Prescription</option>
            <option value="Lab Report">Lab Report</option>
            <option value="Radiology Scan">Radiology Scan</option>
            <option value="Other">Other Document</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="viewer-file-highlight" class="block text-xs font-bold text-[#182026] mb-1">Clinical Highlight (Optional)</label>
          <input type="text" id="viewer-file-highlight" placeholder="e.g. Follow-up 1 week" class="cp-input !min-h-[42px] !text-xs">
        </div>
        <div>
          <label for="viewer-file-date" class="block text-xs font-bold text-[#182026] mb-1">Record Date</label>
          <input type="date" id="viewer-file-date" value="<?= date('Y-m-d') ?>" class="cp-input cp-num !min-h-[42px] !text-xs">
        </div>
      </div>

      <div class="pt-3 border-t border-[#E2D9CC] flex items-center justify-end gap-2.5">
        <button type="button" onclick="closeUploadModal()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] text-xs">
          Cancel
        </button>
        <button type="submit" id="btn-submit-viewer-upload" class="cp-btn cp-btn-pine !min-h-[44px] sm:!min-h-[38px] text-xs">
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <span>Upload Images</span>
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Printable Version (Visible only in print mode) -->
<div id="printable-area" class="hidden">
  <div style="padding: 24px; font-family: 'Plus Jakarta Sans', sans-serif;">
    <div style="border-bottom: 2px solid #182026; padding-bottom: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h2 style="font-size: 20px; font-weight: 800; margin: 0; color: #182026;"><?= htmlspecialchars($file['title'] ?: 'Medical File') ?></h2>
        <p style="font-size: 12px; color: #4B5563; margin: 4px 0 0 0;">Patient: <strong><?= htmlspecialchars($patientFullName) ?></strong> (MRN: <?= htmlspecialchars($patient_id) ?>)</p>
      </div>
      <div style="text-align: right; font-size: 11px; color: #4B5563;">
        <div>Date: <strong><?= htmlspecialchars($highlightDate) ?></strong></div>
        <div>Staff: <?= htmlspecialchars($file['uploaded_by_name'] ?: 'Hospital Staff') ?></div>
      </div>
    </div>
    <?php if (!$isPdf): ?>
      <img src="<?= htmlspecialchars($fileUrl) ?>" alt="Medical Record" style="max-width: 100%; height: auto; display: block; margin: 0 auto;" />
    <?php else: ?>
      <p style="font-size: 14px; color: #182026;">[PDF Document: Please view digitally or print via browser PDF viewer]</p>
    <?php endif; ?>
  </div>
</div>

<!-- Toast Notification Container (Used in Guest Portal mode or fallback) -->
<div id="viewer-toast" class="hidden fixed top-4 right-4 z-[220] max-w-sm w-full no-print">
  <div id="viewer-toast-body" class="p-4 rounded-2xl shadow-xl flex items-center gap-3 bg-white border border-[#E2D9CC] text-[#182026]">
    <i id="viewer-toast-icon" class="fa-solid fa-circle-check text-xl text-[#0F6B58]"></i>
    <div class="text-xs min-w-0">
      <h4 id="viewer-toast-title" class="font-extrabold text-sm text-[#182026]"></h4>
      <p id="viewer-toast-msg" class="text-[#4B5563] mt-0.5"></p>
    </div>
  </div>
</div>

<script>
  const patientId = <?= json_encode((string)$patient_id) ?>;
  const viewerTokenParam = <?= json_encode($tokenParam) ?>;
  let currentScale = 1;
  let currentRotation = 0;
  let panX = 0;
  let panY = 0;
  let isDragging = false;
  let startX = 0;
  let startY = 0;

  const viewport = document.getElementById('viewport-container');
  const img = document.getElementById('viewer-img');
  const zoomText = document.getElementById('zoom-level-text');

  function updateTransform() {
    if (!img) return;
    img.style.transform = `translate(${panX}px, ${panY}px) scale(${currentScale}) rotate(${currentRotation}deg)`;
    if (zoomText) {
      zoomText.textContent = `${Math.round(currentScale * 100)}%`;
    }
  }

  function centerAndInitImage() {
    currentScale = 1;
    currentRotation = 0;
    panX = 0;
    panY = 0;
    updateTransform();
  }

  function handleViewerImageLoaded() {
    centerAndInitImage();
    const ov = document.getElementById('viewer-loading-overlay');
    if (ov) ov.classList.add('hidden');
    if (window.HospitalPreloader) {
      HospitalPreloader.setSuccess('Diagnostic file ready.');
    }
  }

  function handleViewerImageError() {
    const ov = document.getElementById('viewer-loading-overlay');
    if (ov) ov.classList.add('hidden');
    if (window.HospitalPreloader) {
      HospitalPreloader.showError({
        title: 'Unable to load medical image',
        message: 'Could not decode or fetch this record image.',
        onRetry: () => {
          if (img) img.src = img.src.split('&r=')[0] + '&r=' + Date.now();
        }
      });
    }
  }

  function zoomStep(delta) {
    let nextScale = currentScale + delta;
    if (nextScale < 0.2) nextScale = 0.2;
    if (nextScale > 6) nextScale = 6;
    currentScale = Math.round(nextScale * 100) / 100;
    updateTransform();
  }

  function resetZoomPan() {
    centerAndInitImage();
  }

  function rotateImage() {
    currentRotation = (currentRotation + 90) % 360;
    updateTransform();
  }

  function triggerPrint() {
    window.print();
  }

  function openInfoModal() {
    document.getElementById('modal-file-info').classList.remove('hidden');
  }

  function closeInfoModal() {
    document.getElementById('modal-file-info').classList.add('hidden');
  }

  function openUploadModal() {
    const modal = document.getElementById('modal-upload-images');
    if (!modal) return;
    clearViewerFiles();
    modal.classList.remove('hidden');
  }

  function closeUploadModal() {
    const modal = document.getElementById('modal-upload-images');
    if (modal) modal.classList.add('hidden');
  }

  window.addEventListener('DOMContentLoaded', () => {
    const activeCard = document.querySelector('.filmstrip-active-card');
    if (activeCard) {
      activeCard.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    }
    if (img && !img.complete && window.HospitalPreloader) {
      const ov = document.getElementById('viewer-loading-overlay');
      if (ov) ov.classList.remove('hidden');
      HospitalPreloader.show({
        title: 'Loading Medical Record',
        subtitle: 'Streaming diagnostic image from CarePulse archive...',
        onRetry: () => window.location.reload()
      });
    }
  });

  if (viewport && img) {
    viewport.addEventListener('mousedown', (e) => {
      if (e.button !== 0) return;
      isDragging = true;
      viewport.classList.add('grabbing');
      startX = e.clientX - panX;
      startY = e.clientY - panY;
    });

    window.addEventListener('mousemove', (e) => {
      if (!isDragging) return;
      panX = e.clientX - startX;
      panY = e.clientY - startY;
      updateTransform();
    });

    window.addEventListener('mouseup', () => {
      if (isDragging) {
        isDragging = false;
        viewport.classList.remove('grabbing');
      }
    });

    viewport.addEventListener('wheel', (e) => {
      e.preventDefault();
      const delta = e.deltaY < 0 ? 0.15 : -0.15;
      zoomStep(delta);
    }, { passive: false });

    let initialDistance = 0;
    let initialScale = 1;

    viewport.addEventListener('touchstart', (e) => {
      if (e.touches.length === 1) {
        isDragging = true;
        startX = e.touches[0].clientX - panX;
        startY = e.touches[0].clientY - panY;
      } else if (e.touches.length === 2) {
        isDragging = false;
        initialDistance = Math.hypot(
          e.touches[0].clientX - e.touches[1].clientX,
          e.touches[0].clientY - e.touches[1].clientY
        );
        initialScale = currentScale;
      }
    });

    viewport.addEventListener('touchmove', (e) => {
      if (e.touches.length === 1 && isDragging) {
        panX = e.touches[0].clientX - startX;
        panY = e.touches[0].clientY - startY;
        updateTransform();
      } else if (e.touches.length === 2 && initialDistance > 0) {
        const currentDist = Math.hypot(
          e.touches[0].clientX - e.touches[1].clientX,
          e.touches[0].clientY - e.touches[1].clientY
        );
        const factor = currentDist / initialDistance;
        const nextScale = initialScale * factor;
        if (nextScale >= 0.2 && nextScale <= 6) {
          currentScale = Math.round(nextScale * 100) / 100;
          updateTransform();
        }
      }
    }, { passive: false });

    viewport.addEventListener('touchend', () => {
      isDragging = false;
      initialDistance = 0;
    });
  }

  // ================= MULTI-IMAGE UPLOAD HANDLING =================
  let viewerSelectedFiles = [];

  function handleViewerFileSelection(input) {
    if (!input.files || input.files.length === 0) return;
    for (let i = 0; i < input.files.length; i++) {
      viewerSelectedFiles.push(input.files[i]);
    }
    renderViewerFilesPreview();
    input.value = '';
  }

  function renderViewerFilesPreview() {
    const container = document.getElementById('viewer-preview-container');
    const list = document.getElementById('viewer-preview-list');
    const countEl = document.getElementById('viewer-selected-count');
    if (!container || !list) return;

    if (viewerSelectedFiles.length === 0) {
      container.classList.add('hidden');
      list.innerHTML = '';
      return;
    }

    container.classList.remove('hidden');
    countEl.textContent = `${viewerSelectedFiles.length} file${viewerSelectedFiles.length === 1 ? '' : 's'} selected`;

    list.innerHTML = '';
    viewerSelectedFiles.forEach((file, idx) => {
      const item = document.createElement('div');
      item.className = 'relative p-1.5 rounded-xl bg-white border border-[#E2D9CC] flex flex-col items-center text-center';

      const removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.setAttribute('aria-label', `Remove ${file.name}`);
      removeBtn.className = 'absolute -top-1.5 -right-1.5 w-6 h-6 rounded-full bg-[#C81E1E] text-white text-[10px] flex items-center justify-center shadow hover:bg-[#A81717] transition cursor-pointer';
      removeBtn.innerHTML = '<i class="fa-solid fa-xmark"></i>';
      removeBtn.onclick = (e) => {
        e.stopPropagation();
        viewerSelectedFiles.splice(idx, 1);
        renderViewerFilesPreview();
      };

      if (file.type.startsWith('image/')) {
        const previewImg = document.createElement('img');
        previewImg.className = 'w-full h-12 object-cover rounded-lg mb-1 border border-[#E2D9CC]';
        previewImg.src = URL.createObjectURL(file);
        item.appendChild(previewImg);
      } else {
        const iconDiv = document.createElement('div');
        iconDiv.className = 'w-full h-12 bg-[#FAF7F2] rounded-lg mb-1 flex items-center justify-center text-[#C81E1E] text-lg border border-[#E2D9CC]';
        iconDiv.innerHTML = '<i class="fa-solid fa-file-pdf"></i>';
        item.appendChild(iconDiv);
      }

      const nameP = document.createElement('p');
      nameP.className = 'text-[9px] font-bold text-[#182026] truncate w-full';
      nameP.textContent = file.name;
      item.appendChild(nameP);

      item.appendChild(removeBtn);
      list.appendChild(item);
    });
  }

  function clearViewerFiles() {
    viewerSelectedFiles = [];
    const input = document.getElementById('viewer-files-input');
    if (input) input.value = '';
    renderViewerFilesPreview();
  }

  async function handleViewerMultiUpload(e) {
    e.preventDefault();
    if (!viewerSelectedFiles || viewerSelectedFiles.length === 0) {
      notifyViewer('Files Required', 'Please select at least one image or document.', 'warning');
      return;
    }

    const title = document.getElementById('viewer-file-title').value.trim() || 'Doctor Letterhead Pad';
    const category = document.getElementById('viewer-file-category').value;
    const highlight = document.getElementById('viewer-file-highlight').value.trim();
    const dateVal = document.getElementById('viewer-file-date').value;

    const submitBtn = document.getElementById('btn-submit-viewer-upload');
    const ogText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = `<i class="fa-solid fa-cloud-arrow-up mr-1"></i> Uploading ${viewerSelectedFiles.length} file(s)...`;

    if (window.HospitalPreloader) {
      HospitalPreloader.show({
        title: 'Uploading Medical Files',
        subtitle: `Saving ${viewerSelectedFiles.length} record(s) to patient dossier...`
      });
    }

    try {
      const formData = new FormData();
      formData.append('patient_id', patientId);
      formData.append('title', title);
      formData.append('category', category);
      formData.append('highlight', highlight);
      if (dateVal) {
        formData.append('record_date', dateVal + ' 12:00:00');
      }

      viewerSelectedFiles.forEach(f => {
        formData.append('files[]', f);
      });

      const res = await fetch('api/files.php?action=upload', {
        method: 'POST',
        body: formData
      });
      const data = await res.json();

      if (data.status === 'success') {
        if (window.HospitalPreloader) {
          HospitalPreloader.setSuccess(`${viewerSelectedFiles.length} file(s) uploaded.`);
        }
        notifyViewer('Upload Complete', `${viewerSelectedFiles.length} file(s) saved successfully.`, 'success');
        closeUploadModal();
        clearViewerFiles();

        setTimeout(() => {
          if (data.file_ids && data.file_ids.length > 0) {
            window.location.href = `patient_file_view.php?id=${data.file_ids[0]}${viewerTokenParam}`;
          } else {
            window.location.reload();
          }
        }, 700);
      } else {
        if (window.HospitalPreloader) {
          HospitalPreloader.showError({ title: 'Upload Error', message: data.message || 'Unable to upload files.' });
        }
        notifyViewer('Upload Error', data.message || 'Unable to upload files.', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = ogText;
      }
    } catch (err) {
      console.error(err);
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({ title: 'Upload Failed', message: 'Network or server error during upload.' });
      }
      notifyViewer('Upload Failed', 'Network or server error during upload.', 'error');
      submitBtn.disabled = false;
      submitBtn.innerHTML = ogText;
    }
  }

  function notifyViewer(title, msg, type = 'success') {
    if (typeof window.showToast === 'function' && document.getElementById('toast-banner')) {
      window.showToast(title, msg, type === 'warning' ? 'error' : type);
      return;
    }

    const toast = document.getElementById('viewer-toast');
    const toastBody = document.getElementById('viewer-toast-body');
    const toastTitle = document.getElementById('viewer-toast-title');
    const toastMsg = document.getElementById('viewer-toast-msg');
    const toastIcon = document.getElementById('viewer-toast-icon');
    if (!toast) return;

    toastTitle.textContent = title;
    toastMsg.textContent = msg;

    if (type === 'success') {
      toastBody.className = 'p-4 rounded-2xl shadow-xl flex items-center gap-3 bg-[#E7F5F1] border border-[#A7DFD2] text-[#182026]';
      toastIcon.className = 'fa-solid fa-circle-check text-xl text-[#0F6B58]';
    } else if (type === 'warning') {
      toastBody.className = 'p-4 rounded-2xl shadow-xl flex items-center gap-3 bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F]';
      toastIcon.className = 'fa-solid fa-triangle-exclamation text-xl text-[#B45309]';
    } else {
      toastBody.className = 'p-4 rounded-2xl shadow-xl flex items-center gap-3 bg-[#FEE2E2] border border-[#FCA5A5] text-[#7F1D1D]';
      toastIcon.className = 'fa-solid fa-circle-xmark text-xl text-[#C81E1E]';
    }

    toast.classList.remove('hidden');
    setTimeout(() => {
      toast.classList.add('hidden');
    }, 3500);
  }

  if (typeof window.showToast !== 'function') {
    window.showToast = notifyViewer;
  }
</script>

<!-- jsPDF & Medical Dossier PDF Generator Engine -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="js/pdf-generator.js?v=<?= time() ?>"></script>

<?php
if ($isGuestTokenMode) {
    include 'includes/public_footer.php';
} else {
    include 'includes/footer.php';
}
?>
