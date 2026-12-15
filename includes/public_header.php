<?php
require_once __DIR__ . '/../api/_guard.php';
require_once __DIR__ . '/hospital_config.php';
$publicPageTitle = $publicPageTitle ?? CP_HOSPITAL_FULL_NAME;
$publicLogoUri = $publicLogoUri ?? CP_HOSPITAL_LOGO;
$currentPublicPage = basename($_SERVER['PHP_SELF']);
$publicCsrfToken = cp_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="csrf-token" content="<?php echo htmlspecialchars($publicCsrfToken); ?>" />
  <title><?php echo htmlspecialchars($publicPageTitle); ?></title>
  <?php include_once __DIR__ . '/pwa_meta.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="js/data-loader.js?v=<?php echo @filemtime(__DIR__ . '/../js/data-loader.js') ?: '1'; ?>"></script>
  <?php if (!empty($publicHeadExtra)) echo $publicHeadExtra; ?>
</head>
<body class="bg-[#F6F2EB] text-[#182026] min-h-screen flex flex-col font-sans antialiased">

  <!-- Shell 1: Calm Architectural Public & Patient Portal Header -->
  <header class="sticky top-0 z-40 bg-white border-b border-[#E2D9CC]">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 sm:h-[72px] flex items-center justify-between gap-2 sm:gap-3">
      <a href="patient_book.php" class="flex items-center gap-3 min-w-0 group" title="<?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?>">
        <img src="<?php echo htmlspecialchars($publicLogoUri); ?>" alt="<?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?>" class="h-10 sm:h-12 w-auto object-contain max-w-[165px] sm:max-w-[240px]" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div class="hidden items-center gap-2.5">
          <span class="w-9 h-9 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-sm font-extrabold">
            <i class="fa-solid fa-hospital"></i>
          </span>
          <span class="font-extrabold text-sm sm:text-base tracking-tight text-[#182026] truncate"><?php echo htmlspecialchars(CP_HOSPITAL_SHORT_NAME); ?></span>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-1.5" aria-label="Patient Portal Navigation">
        <a href="patient_book.php" class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?php echo $currentPublicPage === 'patient_book.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">
          Book Appointment
        </a>
        <a href="about.php" class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?php echo $currentPublicPage === 'about.php' ? 'bg-[#182026] text-white' : 'text-[#4B5563] hover:text-[#182026] hover:bg-[#FAF7F2]'; ?>">
          About Hospital
        </a>
      </nav>

      <div class="flex items-center gap-2 shrink-0">
        <a href="tel:<?php echo htmlspecialchars(CP_HELPLINE_TEL); ?>" class="inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[38px] px-3 py-1.5 rounded-full bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] text-xs font-bold cp-num shrink-0" title="Hospital Helpline">
          <i class="fa-solid fa-phone text-[11px]"></i>
          <span class="sm:hidden">Helpline</span>
          <span class="hidden sm:inline"><?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></span>
        </a>
        <?php if (!empty($_SESSION['hospital_id'])): ?>
        <a href="dashboard.php" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3.5 !text-xs">
          <i class="fa-solid fa-gauge-high text-[#A8432A]"></i>
          <span>Staff Desk</span>
        </a>
        <?php else: ?>
        <a href="login.php" class="cp-btn cp-btn-secondary min-h-[44px] sm:!min-h-[38px] !py-1.5 !px-3.5 !text-xs">
          <i class="fa-solid fa-user-doctor text-[#A8432A]"></i>
          <span>Staff Portal</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
    <div id="cp-status-slot" class="mb-4"></div>
