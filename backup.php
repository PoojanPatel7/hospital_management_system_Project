<?php
require_once 'auth.php';
include 'includes/header.php';
?>

<style>
  @keyframes checkmark-circle {
    0% {
      stroke-dashoffset: 280;
      transform: rotate(-90deg);
    }
    100% {
      stroke-dashoffset: 0;
      transform: rotate(-90deg);
    }
  }

  @keyframes checkmark-check {
    0% {
      stroke-dashoffset: 80;
      opacity: 0;
      transform: scale(0.8);
    }
    50% {
      opacity: 1;
    }
    100% {
      stroke-dashoffset: 0;
      opacity: 1;
      transform: scale(1);
    }
  }

  @keyframes success-pop {
    0% { transform: scale(0.92); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
  }

  .animate-checkmark-circle {
    stroke-dasharray: 280;
    stroke-dashoffset: 280;
    animation: checkmark-circle 0.65s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
  }

  .animate-checkmark-check {
    stroke-dasharray: 80;
    stroke-dashoffset: 80;
    animation: checkmark-check 0.4s 0.45s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
  }

  .animate-success-pop {
    animation: success-pop 0.28s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
  }

  @keyframes row-highlight {
    0% { background-color: rgba(168, 67, 42, 0.14); }
    100% { background-color: transparent; }
  }
  .row-just-added {
    animation: row-highlight 2.8s ease-out forwards;
  }

  @media (prefers-reduced-motion: reduce) {
    .animate-checkmark-circle,
    .animate-checkmark-check,
    .animate-success-pop,
    .row-just-added {
      animation: none !important;
      stroke-dashoffset: 0 !important;
      opacity: 1 !important;
      transform: none !important;
    }
  }
</style>

<div class="max-w-[1640px] mx-auto pb-14 space-y-5 sm:space-y-6">

  <!-- ================= TOP ARCHITECTURAL HEADER ================= -->
  <section class="cp-card p-5 sm:p-6 bg-white border-[#E2D9CC] flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-cp-enter>
    <div class="space-y-2 max-w-3xl">
      <div class="flex flex-wrap items-center gap-2">
        <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
          <i class="fa-solid fa-database"></i>
          <span>SQL Archive &amp; Recovery</span>
        </span>
        <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">
          <i class="fa-solid fa-shield-halved"></i>
          <span>.htaccess Protected</span>
        </span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#182026]">
        Database Backup &amp; Disaster Recovery
      </h1>
      <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
        Generate on-demand SQL snapshots, download verified copies of patient records and binary files, and manage local archive history.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
      <button type="button" onclick="openBackupFolderOnPC()" class="cp-btn cp-btn-secondary min-h-[44px]" title="Open backup storage folder directly in Windows File Explorer">
        <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
        <span>Open Backup Folder</span>
      </button>
      <button type="button" onclick="fetchBackupsList()" class="cp-btn cp-btn-secondary min-h-[44px]" title="Refresh archive list">
        <i class="fa-solid fa-arrow-rotate-right text-[#4B5563]" id="btn-refresh-icon"></i>
        <span>Refresh</span>
      </button>
      <button type="button" onclick="openConfirmBackupModal()" class="cp-btn cp-btn-primary min-h-[44px]">
        <i class="fa-solid fa-cloud-arrow-down"></i>
        <span>Take Backup Now</span>
      </button>
    </div>
  </section>

  <!-- ================= FOCUSABLE ERROR SUMMARY BANNER ================= -->
  <div id="backup-error-summary" role="alert" tabindex="-1" class="hidden cp-card p-4 bg-[#FEE2E2] !border-[#FCA5A5] flex items-start justify-between gap-3">
    <div class="flex items-start gap-3">
      <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 text-base shrink-0"></i>
      <div>
        <h2 class="text-xs sm:text-sm font-extrabold text-[#991B1B]">Backup Operation Error</h2>
        <p id="backup-error-text" class="text-xs text-[#7F1D1D] font-medium mt-0.5"></p>
      </div>
    </div>
    <button type="button" onclick="hideBackupError()" class="w-9 h-9 rounded-lg text-[#991B1B] hover:bg-white/70 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Dismiss error alert">
      <i class="fa-solid fa-xmark text-xs"></i>
    </button>
  </div>

  <!-- ================= KPI STATS CARDS ================= -->
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" data-cp-enter>
    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex flex-col justify-between">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Database</span>
        <div class="w-9 h-9 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-server"></i>
        </div>
      </div>
      <div class="mt-2 truncate">
        <span id="kpi-db-name" class="text-lg sm:text-xl font-extrabold text-[#182026] cp-mono truncate block">hospital_db</span>
      </div>
      <p id="kpi-db-tables" class="text-[11px] font-bold text-[#0F6B58] cp-num mt-1">-- Tables Online</p>
    </div>

    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex flex-col justify-between">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Archived Backups</span>
        <div class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-box-archive"></i>
        </div>
      </div>
      <div class="mt-2 flex items-baseline gap-1.5">
        <span id="kpi-total-backups" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num">0</span>
        <span class="text-[11px] font-semibold text-[#5C6470]">Snapshots</span>
      </div>
      <div class="flex items-center justify-between mt-1 text-[11px]">
        <span class="font-semibold text-[#5C6470] cp-mono">/backups</span>
      </div>
    </div>

    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex flex-col justify-between">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Disk Storage</span>
        <div class="w-9 h-9 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-hard-drive"></i>
        </div>
      </div>
      <div class="mt-2">
        <span id="kpi-total-size" class="text-2xl sm:text-3xl font-extrabold text-[#0F6B58] cp-num cp-mono">0 KB</span>
      </div>
      <p class="text-[11px] font-semibold text-[#4B5563] mt-1">Local SQL Archive Size</p>
    </div>

    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex flex-col justify-between">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#B45309]">Latest Snapshot</span>
        <div class="w-9 h-9 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-xs shrink-0">
          <i class="fa-regular fa-clock"></i>
        </div>
      </div>
      <div class="mt-2 truncate">
        <span id="kpi-latest-relative" class="text-base sm:text-lg font-extrabold text-[#182026] cp-num truncate block">Never</span>
      </div>
      <p id="kpi-latest-date" class="text-[11px] cp-mono cp-num text-[#5C6470] mt-1 truncate">No backups recorded</p>
    </div>
  </section>

  <!-- ================= EXPLICIT OPERATIONAL & DESTRUCTIVE WARNING BANNER ================= -->
  <div class="p-3.5 sm:p-4 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs" data-cp-enter>
    <div class="flex items-start gap-3">
      <i class="fa-solid fa-triangle-exclamation text-[#B45309] text-base mt-0.5 shrink-0"></i>
      <div>
        <strong class="font-extrabold text-[#78350F] block">Archive Retention &amp; Off-Device Safeguard</strong>
        <p class="font-medium mt-0.5 leading-relaxed">
          Full MySQL / MariaDB SQL export (schemas + binary patient files, foreign-key safe). Download a copy to an external drive after major updates.
        </p>
      </div>
    </div>
    <a href="restore.php" class="cp-btn cp-btn-pine min-h-[44px] !text-xs shrink-0">
      <i class="fa-solid fa-rotate-left"></i>
      <span>Open Load / Restore Page</span>
    </a>
  </div>

  <!-- ================= BACKUP ARCHIVES HISTORY ================= -->
  <section class="cp-card bg-white border-[#E2D9CC] overflow-hidden" data-cp-enter>
    <div class="p-4 sm:p-5 border-b border-[#E2D9CC] bg-[#FAF7F2] flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div>
        <div class="flex items-center gap-2 flex-wrap">
          <h2 class="font-extrabold text-[#182026] text-base">Backup Archive History</h2>
          <span id="archives-badge-count" class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] cp-num">0 files</span>
        </div>
        <p class="text-xs text-[#5C6470] font-medium mt-0.5">All generated SQL snapshots stored locally on this CarePulse server.</p>
      </div>

      <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full md:w-auto">
        <div class="relative w-full sm:w-64">
          <label for="filter-backups" class="sr-only">Search backups by date or filename</label>
          <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
          <input type="text" id="filter-backups" oninput="filterBackupsTable()" placeholder="Search backups by date or name..." class="cp-input !pl-9 !pr-3 !py-2 !min-h-[44px] sm:!min-h-[40px] !text-xs">
        </div>
      </div>
    </div>

    <!-- Inline Geometry-Matched Skeleton Loader (Non-blocking) -->
    <div id="backups-loading-skeleton" class="p-4 sm:p-5 space-y-2" aria-live="polite"></div>

    <!-- Desktop Precision Archive Table (>= 768px) -->
    <div class="hidden md:block overflow-x-auto custom-scrollbar">
      <table class="w-full text-left text-xs">
        <thead class="bg-[#FAF7F2] text-[#5C6470] uppercase font-extrabold tracking-wider text-[11px] border-b border-[#E2D9CC]">
          <tr>
            <th class="py-3.5 px-4">SQL Backup Snapshot</th>
            <th class="py-3.5 px-4">Created Date &amp; Time</th>
            <th class="py-3.5 px-4 text-right">File Size</th>
            <th class="py-3.5 px-4">Security &amp; Storage</th>
            <th class="py-3.5 px-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody id="backups-table-body" class="divide-y divide-[#E2D9CC] font-medium">
        </tbody>
      </table>
    </div>

    <!-- Mobile Single-Column Archive Cards (< 768px) -->
    <div id="backups-mobile-cards" class="md:hidden divide-y divide-[#E2D9CC]"></div>

    <!-- Shared Empty State -->
    <div id="backups-empty-state" class="hidden py-12 px-6 text-center">
      <div class="w-12 h-12 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-xl mx-auto mb-3">
        <i class="fa-solid fa-box-open"></i>
      </div>
      <p class="font-extrabold text-sm text-[#182026]">No backup snapshots found.</p>
      <p class="text-xs text-[#5C6470] mt-1">Click "Take Backup Now" to generate your first SQL database snapshot.</p>
    </div>
  </section>

</div>

<!-- ================= STEP 1 MODAL: CONFIRM BACKUP GENERATION ================= -->
<div id="modal-confirm-backup" class="hidden fixed inset-0 z-[120] flex items-center justify-center p-4 bg-[#182026]/60 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="confirm-backup-title">
  <div class="cp-card bg-white rounded-2xl max-w-lg w-full p-6 sm:p-7 relative my-6 shadow-2xl border border-[#E2D9CC]">
    <button type="button" onclick="closeConfirmBackupModal()" aria-label="Close confirmation dialog" class="absolute top-5 right-5 text-[#4B5563] hover:text-[#182026] transition w-9 h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="space-y-5">
      <div class="flex items-center gap-3.5 pr-8">
        <div class="w-12 h-12 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xl font-bold shrink-0">
          <i class="fa-solid fa-cloud-arrow-down"></i>
        </div>
        <div>
          <h3 id="confirm-backup-title" class="text-lg font-extrabold text-[#182026]">Confirm Database Backup</h3>
          <p class="text-xs text-[#4B5563] mt-0.5 font-medium">Review target schema details before writing a new snapshot.</p>
        </div>
      </div>

      <div class="bg-[#FAF7F2] p-4 rounded-xl border border-[#E2D9CC] space-y-2.5 text-xs">
        <div class="flex items-center justify-between pb-2 border-b border-[#E2D9CC]">
          <span class="text-[#5C6470] font-bold">Target Database</span>
          <span class="cp-mono font-extrabold text-[#182026]" id="confirm-modal-dbname">hospital_db</span>
        </div>
        <div class="flex items-center justify-between pb-2 border-b border-[#E2D9CC]">
          <span class="text-[#5C6470] font-bold">Included Tables</span>
          <span class="font-extrabold text-[#0F6B58] cp-num" id="confirm-modal-tables">All Tables</span>
        </div>
        <div class="flex items-center justify-between pb-2 border-b border-[#E2D9CC]">
          <span class="text-[#5C6470] font-bold">Output Format</span>
          <span class="cp-mono font-bold text-[#182026]">MySQL SQL Dump (.sql)</span>
        </div>
        <div class="flex items-center justify-between">
          <span class="text-[#5C6470] font-bold">Estimated Duration</span>
          <span class="font-extrabold text-[#0F6B58] cp-num">&lt; 1 second</span>
        </div>
      </div>

      <div class="p-3.5 bg-[#FEF3C7] border border-[#FCD34D] rounded-xl text-xs text-[#78350F] flex items-start gap-2.5">
        <i class="fa-solid fa-circle-info text-[#B45309] mt-0.5 text-sm shrink-0"></i>
        <span class="font-semibold leading-relaxed">A full point-in-time snapshot will be written to the protected local <code class="cp-mono font-bold">/backups</code> directory and made available for download.</span>
      </div>

      <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
        <button type="button" onclick="closeConfirmBackupModal()" class="cp-btn cp-btn-secondary flex-1 min-h-[44px]">
          Cancel
        </button>
        <button type="button" onclick="executeBackup()" id="btn-execute-backup" class="cp-btn cp-btn-primary flex-1 min-h-[44px]">
          <i class="fa-solid fa-check"></i>
          <span>Confirm &amp; Take Backup</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ================= STEP 2 MODAL: LIVE PROGRESS & SUCCESS VERIFICATION ================= -->
<div id="modal-backup-progress-success" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-4 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-label="Backup progress and result">

  <canvas id="confetti-canvas" class="fixed inset-0 pointer-events-none z-[140] w-full h-full"></canvas>

  <div class="cp-card bg-white rounded-2xl max-w-md w-full p-6 sm:p-8 relative my-6 shadow-2xl border border-[#E2D9CC] text-center z-[150] overflow-hidden">

    <button type="button" id="btn-close-success-modal" onclick="closeProgressSuccessModal()" aria-label="Close modal" class="hidden absolute top-4 right-4 text-[#4B5563] hover:text-[#182026] transition w-9 h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <!-- STATE A: IN PROGRESS -->
    <div id="backup-state-progress" class="py-5 space-y-5">
      <div class="w-16 h-16 mx-auto rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-2xl">
        <i class="fa-solid fa-database"></i>
      </div>

      <div>
        <h4 class="text-lg font-extrabold text-[#182026]">Generating SQL Snapshot...</h4>
        <p class="text-xs text-[#4B5563] font-medium mt-1" id="progress-step-text">Dumping schemas and patient records</p>
      </div>

      <div class="w-full bg-[#FAF7F2] rounded-full h-2.5 overflow-hidden border border-[#E2D9CC]">
        <div id="progress-bar-fill" class="bg-[#A8432A] h-full rounded-full transition-all duration-300 w-1/4"></div>
      </div>
    </div>

    <!-- STATE B: SUCCESS -->
    <div id="backup-state-success" class="hidden py-2 space-y-5 animate-success-pop">

      <div class="relative w-20 h-20 mx-auto rounded-full bg-[#E7F5F1] border border-[#A7DFD2] flex items-center justify-center">
        <svg class="w-20 h-20" viewBox="0 0 100 100" aria-hidden="true">
          <circle cx="50" cy="50" r="42" fill="none" stroke="#A7DFD2" stroke-width="5" />
          <circle class="animate-checkmark-circle" cx="50" cy="50" r="42" fill="none" stroke="#0F6B58" stroke-width="5" stroke-linecap="round" />
          <path class="animate-checkmark-check" fill="none" stroke="#0F6B58" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" d="M31 52 L44 65 L70 37" />
        </svg>
      </div>

      <div>
        <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px] uppercase tracking-wider mb-1.5">
          <i class="fa-solid fa-circle-check"></i>
          <span>Backup Completed</span>
        </span>
        <h3 class="text-xl font-extrabold text-[#182026] tracking-tight">Database Backup Successful</h3>
        <p class="text-xs text-[#4B5563] font-medium mt-1">Your SQL snapshot has been generated and verified on disk.</p>
      </div>

      <div class="bg-[#FAF7F2] p-4 rounded-xl border border-[#E2D9CC] text-left space-y-2.5 text-xs">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-[#E2D9CC]">
          <span class="text-[#5C6470] font-bold flex items-center gap-1.5 shrink-0">
            <i class="fa-solid fa-file-code text-[#A8432A]"></i> File Name
          </span>
          <span class="cp-mono font-bold text-[#182026] truncate max-w-[210px]" id="success-filename">-</span>
        </div>

        <div class="grid grid-cols-3 gap-2 pt-1 text-center">
          <div class="bg-white p-2.5 rounded-xl border border-[#E2D9CC]">
            <span class="text-[10px] text-[#5C6470] font-extrabold uppercase block">Size</span>
            <span class="cp-mono cp-num font-extrabold text-[#0F6B58] text-xs sm:text-sm" id="success-filesize">-</span>
          </div>
          <div class="bg-white p-2.5 rounded-xl border border-[#E2D9CC]">
            <span class="text-[10px] text-[#5C6470] font-extrabold uppercase block">Tables</span>
            <span class="cp-mono cp-num font-extrabold text-[#182026] text-xs sm:text-sm" id="success-tables">-</span>
          </div>
          <div class="bg-white p-2.5 rounded-xl border border-[#E2D9CC]">
            <span class="text-[10px] text-[#5C6470] font-extrabold uppercase block">Rows</span>
            <span class="cp-mono cp-num font-extrabold text-[#A8432A] text-xs sm:text-sm" id="success-rows">-</span>
          </div>
        </div>
      </div>

      <div class="space-y-2 pt-1">
        <a id="btn-download-sql-file" href="#" class="cp-btn cp-btn-pine w-full min-h-[44px] text-xs">
          <i class="fa-solid fa-download"></i>
          <span>Download .SQL File Now</span>
        </a>

        <button type="button" onclick="openBackupFolderOnPC(latestNewFilename)" class="cp-btn cp-btn-secondary w-full min-h-[44px] text-xs">
          <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
          <span>Open Backup Folder in PC</span>
        </button>

        <button type="button" onclick="closeProgressSuccessModal()" class="cp-btn cp-btn-secondary w-full min-h-[44px] text-xs">
          Done &amp; View in Archive
        </button>
      </div>

    </div>

  </div>
</div>

<!-- ================= MODAL: PC BACKUP FOLDER INFO & PATH ================= -->
<div id="modal-folder-path" class="hidden fixed inset-0 z-[125] flex items-center justify-center p-4 bg-[#182026]/60" role="dialog" aria-modal="true" aria-labelledby="folder-modal-title">
  <div class="cp-card bg-white rounded-2xl max-w-lg w-full p-6 sm:p-7 relative my-6 shadow-2xl border border-[#E2D9CC]">
    <button type="button" onclick="closeFolderModal()" aria-label="Close folder path modal" class="absolute top-5 right-5 text-[#4B5563] hover:text-[#182026] transition w-9 h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>
    <div class="space-y-4">
      <div class="flex items-center gap-3.5 pr-8">
        <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg font-bold shrink-0">
          <i class="fa-solid fa-folder-open"></i>
        </div>
        <div>
          <h3 id="folder-modal-title" class="text-lg font-extrabold text-[#182026]">PC Backup Storage Directory</h3>
          <p class="text-xs text-[#4B5563] font-medium">Local directory path where SQL snapshots are saved.</p>
        </div>
      </div>

      <div class="bg-[#FAF7F2] p-4 rounded-xl border border-[#E2D9CC] space-y-2">
        <div class="flex items-center justify-between">
          <label for="input-pc-backup-path" class="text-[11px] font-extrabold text-[#5C6470] uppercase tracking-wider">Local Folder Path</label>
          <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">Directly Accessible</span>
        </div>
        <div class="flex items-center gap-2">
          <input type="text" id="input-pc-backup-path" readonly value="D:\xampp\htdocs\Hospital Management System\backups" class="cp-input cp-mono !text-xs select-all font-bold">
          <button type="button" onclick="copyPcBackupPath()" class="cp-btn cp-btn-primary min-h-[44px] shrink-0 text-xs">
            <i class="fa-regular fa-copy"></i>
            <span>Copy</span>
          </button>
        </div>
      </div>

      <div class="p-3.5 bg-[#FEF3C7] border border-[#FCD34D] rounded-xl text-xs text-[#78350F] space-y-1.5">
        <p class="font-extrabold flex items-center gap-1.5"><i class="fa-solid fa-lightbulb text-[#B45309]"></i> Windows Run Shortcut</p>
        <p class="text-[11px] font-medium leading-relaxed">Press <kbd class="px-2 py-0.5 rounded-md bg-white border border-[#FCD34D] cp-mono font-bold text-[#182026]">Win</kbd> + <kbd class="px-2 py-0.5 rounded-md bg-white border border-[#FCD34D] cp-mono font-bold text-[#182026]">R</kbd>, paste the path above, and press <kbd class="px-2 py-0.5 rounded-md bg-white border border-[#FCD34D] cp-mono font-bold text-[#182026]">Enter</kbd> to open Windows File Explorer.</p>
      </div>

      <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
        <button type="button" onclick="closeFolderModal()" class="cp-btn cp-btn-secondary min-h-[44px]">
          Close
        </button>
        <button type="button" onclick="openBackupFolderOnPC(); closeFolderModal();" class="cp-btn cp-btn-ink flex-1 min-h-[44px]">
          <i class="fa-solid fa-arrow-up-right-from-square"></i>
          <span>Open in Windows File Explorer</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ================= JAVASCRIPT LOGIC ================= -->
<script>
  let backupsList = [];
  let latestNewFilename = null;
  let confettiAnimationId = null;
  let backupFolderPath = 'D:\\xampp\\htdocs\\Hospital Management System\\backups';

  document.addEventListener('DOMContentLoaded', () => {
    fetchBackupsList();
    if (window.CarePulseMotion && typeof window.CarePulseMotion.staggerEnter === 'function') {
      window.CarePulseMotion.staggerEnter('[data-cp-enter]');
    }
  });

  function showBackupError(msg) {
    const box = document.getElementById('backup-error-summary');
    const txt = document.getElementById('backup-error-text');
    if (txt) txt.textContent = msg;
    if (box) {
      box.classList.remove('hidden');
      box.focus();
    }
  }

  function hideBackupError() {
    const box = document.getElementById('backup-error-summary');
    if (box) box.classList.add('hidden');
  }

  function showBackupsSkeleton() {
    const skel = document.getElementById('backups-loading-skeleton');
    if (!skel || backupsList.length > 0) return;
    skel.classList.remove('hidden');
    if (window.HospitalPreloader && typeof window.HospitalPreloader.renderSkeleton === 'function') {
      window.HospitalPreloader.renderSkeleton(skel, 'table', 4);
    } else {
      skel.innerHTML = '<div class="cp-skel h-14 w-full rounded-xl"></div><div class="cp-skel h-14 w-full rounded-xl"></div>';
    }
  }

  function hideBackupsSkeleton() {
    const skel = document.getElementById('backups-loading-skeleton');
    if (skel) {
      skel.classList.add('hidden');
      skel.innerHTML = '';
      skel.removeAttribute('aria-busy');
    }
  }

  // Fetch Backups List
  async function fetchBackupsList() {
    hideBackupError();
    showBackupsSkeleton();
    const icon = document.getElementById('btn-refresh-icon');
    if (icon) icon.classList.add('fa-spin');

    if (window.HospitalPreloader && typeof window.HospitalPreloader.show === 'function') {
      window.HospitalPreloader.show({
        title: 'Scanning SQL backups...',
        subtitle: 'Checking local archive snapshots and storage footprint.',
        onRetry: fetchBackupsList
      });
    }

    try {
      const res = await fetch('api/backup.php?action=list_backups');
      const data = await res.json();
      hideBackupsSkeleton();

      if (data.status === 'success' && data.data) {
        backupsList = data.data.backups || [];
        const summ = data.data.summary || {};

        if (summ.backup_folder_path) {
          backupFolderPath = summ.backup_folder_path;
          const inp = document.getElementById('input-pc-backup-path');
          if (inp) inp.value = summ.backup_folder_path;
        }

        document.getElementById('kpi-total-backups').textContent = summ.total_backups || 0;
        document.getElementById('kpi-total-size').textContent = summ.total_size_formatted || '0 KB';
        document.getElementById('kpi-db-name').textContent = summ.database_name || 'hospital_db';
        document.getElementById('kpi-db-tables').textContent = summ.db_tables_count ? `${summ.db_tables_count} Tables Online` : 'Verified Tables';

        document.getElementById('confirm-modal-dbname').textContent = summ.database_name || 'hospital_db';
        document.getElementById('confirm-modal-tables').textContent = summ.db_tables_count ? `All ${summ.db_tables_count} Tables` : 'All Verified Tables';

        if (summ.latest_backup) {
          const first = backupsList[0];
          document.getElementById('kpi-latest-relative').textContent = first ? first.relative_time : 'Recently';
          document.getElementById('kpi-latest-date').textContent = summ.latest_backup;
        } else {
          document.getElementById('kpi-latest-relative').textContent = 'Never';
          document.getElementById('kpi-latest-date').textContent = 'No backups recorded';
        }

        const selRestore = document.getElementById('select-restore-snapshot');
        if (selRestore) {
          const curVal = selRestore.value;
          selRestore.innerHTML = '<option value="">Choose a backup snapshot...</option>' +
            backupsList.map(b => `<option value="${escapeHtml(b.filename)}">${escapeHtml(b.filename)} (${b.size_formatted} - ${b.created_at})</option>`).join('');
          if (curVal) selRestore.value = curVal;
        }

        filterBackupsTable();

        if (window.HospitalPreloader && typeof window.HospitalPreloader.setSuccess === 'function') {
          window.HospitalPreloader.setSuccess(`Archive ready (${backupsList.length} SQL snapshots).`);
        }
      } else {
        const msg = data.message || 'Could not load backups archive.';
        showBackupError(msg);
        if (window.HospitalPreloader && typeof window.HospitalPreloader.showError === 'function') {
          window.HospitalPreloader.showError({ title: 'Archive scan failed', message: msg, onRetry: fetchBackupsList });
        }
      }
    } catch (err) {
      hideBackupsSkeleton();
      console.error(err);
      const msg = 'Could not load backups archive from server.';
      showBackupError(msg);
      if (window.HospitalPreloader && typeof window.HospitalPreloader.showError === 'function') {
        window.HospitalPreloader.showError({ title: 'Connection error', message: msg, onRetry: fetchBackupsList });
      }
      if (typeof window.showToast === 'function') {
        window.showToast('Error', msg, 'error');
      }
    } finally {
      if (icon) icon.classList.remove('fa-spin');
    }
  }

  // Render Desktop Table & Mobile Cards
  function renderBackupsTable(list) {
    const tbody = document.getElementById('backups-table-body');
    const mobileWrap = document.getElementById('backups-mobile-cards');
    const emptyState = document.getElementById('backups-empty-state');

    document.getElementById('archives-badge-count').textContent = `${list.length} file${list.length === 1 ? '' : 's'}`;

    if (!list.length) {
      if (tbody) tbody.innerHTML = '';
      if (mobileWrap) mobileWrap.innerHTML = '';
      if (emptyState) emptyState.classList.remove('hidden');
      return;
    }

    if (emptyState) emptyState.classList.add('hidden');

    let desktopHtml = '';
    let mobileHtml = '';

    list.forEach((b) => {
      const isNew = b.filename === latestNewFilename;
      const safeFileJs = escapeJs(b.filename);
      const safeFileHtml = escapeHtml(b.filename);
      const safeSizeHtml = escapeHtml(b.size_formatted);

      desktopHtml += `
        <tr class="hover:bg-[#FAF7F2]/80 transition ${isNew ? 'row-just-added' : ''}">
          <td class="py-3.5 px-4">
            <div class="flex items-center gap-3">
              <div class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-bold flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-file-code"></i>
              </div>
              <div class="min-w-0">
                <a href="${b.download_url}" class="cp-mono font-bold text-[#182026] hover:text-[#A8432A] text-xs truncate block transition">
                  ${safeFileHtml}
                </a>
                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2] px-2 py-0.5 rounded-full mt-1">
                  <i class="fa-solid fa-check text-[9px]"></i> Verified SQL Snapshot
                </span>
              </div>
            </div>
          </td>

          <td class="py-3.5 px-4">
            <div>
              <span class="cp-mono cp-num font-bold text-[#182026] text-xs">${escapeHtml(b.created_at)}</span>
              <span class="block text-[11px] text-[#5C6470] cp-num mt-0.5">${escapeHtml(b.relative_time)}</span>
            </div>
          </td>

          <td class="py-3.5 px-4 text-right cp-mono cp-num font-bold text-[#182026]">
            ${safeSizeHtml}
          </td>

          <td class="py-3.5 px-4">
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#4B5563] bg-[#FAF7F2] border border-[#E2D9CC] px-2.5 py-1 rounded-lg">
              <i class="fa-solid fa-lock text-[10px] text-[#0F6B58]"></i> .htaccess Protected
            </span>
          </td>

          <td class="py-3.5 px-4 text-right">
            <div class="flex items-center justify-end gap-1.5">
              <a href="restore.php?file=${encodeURIComponent(b.filename)}" class="cp-btn cp-btn-pine !min-h-[34px] !py-1 !px-2.5 !text-[11px]" title="Scan and restore database from this snapshot">
                <i class="fa-solid fa-rotate-left"></i>
                <span>Scan &amp; Load</span>
              </a>
              <button type="button" onclick="openBackupFolderOnPC('${safeFileJs}')" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-[11px]" title="Open and highlight this file in Windows File Explorer">
                <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
                <span class="hidden xl:inline">Folder</span>
              </button>
              <a href="${b.download_url}" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-[11px]" title="Download SQL file">
                <i class="fa-solid fa-download text-[#182026]"></i>
                <span>Download</span>
              </a>
              <button type="button" onclick="confirmDeleteBackup('${safeFileJs}', '${escapeJs(b.size_formatted)}')" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#FEE2E2] text-[#5C6470] hover:text-[#C81E1E] border border-[#E2D9CC] hover:border-[#FCA5A5] transition flex items-center justify-center text-xs cursor-pointer" title="Delete backup permanently" aria-label="Delete ${safeFileHtml}">
                <i class="fa-regular fa-trash-can"></i>
              </button>
            </div>
          </td>
        </tr>`;

      mobileHtml += `
        <article class="p-4 space-y-3 ${isNew ? 'row-just-added' : ''}">
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
              <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-bold flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-file-code"></i>
              </div>
              <div class="min-w-0">
                <a href="${b.download_url}" class="cp-mono font-bold text-[#182026] text-xs break-all block">
                  ${safeFileHtml}
                </a>
                <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-[#5C6470] cp-num">
                  <span class="cp-mono font-semibold text-[#182026]">${escapeHtml(b.created_at)}</span>
                  <span>&bull;</span>
                  <span>${escapeHtml(b.relative_time)}</span>
                </div>
              </div>
            </div>
            <span class="cp-pill bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] cp-mono cp-num text-[11px] shrink-0">
              ${safeSizeHtml}
            </span>
          </div>

          <div class="grid grid-cols-2 gap-2 pt-1">
            <a href="restore.php?file=${encodeURIComponent(b.filename)}" class="cp-btn cp-btn-pine min-h-[44px] !text-xs">
              <i class="fa-solid fa-rotate-left"></i>
              <span>Scan &amp; Load</span>
            </a>
            <a href="${b.download_url}" class="cp-btn cp-btn-secondary min-h-[44px] !text-xs">
              <i class="fa-solid fa-download text-[#A8432A]"></i>
              <span>Download</span>
            </a>
            <button type="button" onclick="openBackupFolderOnPC('${safeFileJs}')" class="cp-btn cp-btn-secondary min-h-[44px] !text-xs">
              <i class="fa-solid fa-folder-open text-[#4B5563]"></i>
              <span>Show in PC</span>
            </button>
            <button type="button" onclick="confirmDeleteBackup('${safeFileJs}', '${escapeJs(b.size_formatted)}')" class="cp-btn min-h-[44px] !text-xs bg-[#FEE2E2] text-[#991B1B] border border-[#FCA5A5] hover:bg-[#FECACA]">
              <i class="fa-regular fa-trash-can"></i>
              <span>Delete</span>
            </button>
          </div>
        </article>`;
    });

    if (tbody) tbody.innerHTML = desktopHtml;
    if (mobileWrap) mobileWrap.innerHTML = mobileHtml;
  }

  // Filter Table
  function filterBackupsTable() {
    const term = (document.getElementById('filter-backups')?.value || '').toLowerCase().trim();
    if (!term) {
      renderBackupsTable(backupsList);
      return;
    }
    const filtered = backupsList.filter(b =>
      b.filename.toLowerCase().includes(term) ||
      b.created_at.toLowerCase().includes(term) ||
      b.relative_time.toLowerCase().includes(term)
    );
    renderBackupsTable(filtered);
  }

  // Step 1: Open Confirmation Modal
  function openConfirmBackupModal() {
    document.getElementById('modal-confirm-backup').classList.remove('hidden');
  }

  function closeConfirmBackupModal() {
    document.getElementById('modal-confirm-backup').classList.add('hidden');
  }

  // Step 2: Execute Backup with Live Progress -> Success State
  async function executeBackup() {
    closeConfirmBackupModal();
    hideBackupError();

    const progModal = document.getElementById('modal-backup-progress-success');
    const stateProgress = document.getElementById('backup-state-progress');
    const stateSuccess = document.getElementById('backup-state-success');
    const closeBtn = document.getElementById('btn-close-success-modal');
    const progressBar = document.getElementById('progress-bar-fill');
    const progressStep = document.getElementById('progress-step-text');

    stateProgress.classList.remove('hidden');
    stateSuccess.classList.add('hidden');
    closeBtn.classList.add('hidden');
    progressBar.style.width = '25%';
    progressStep.textContent = 'Connecting to database engine...';
    progModal.classList.remove('hidden');

    const step1 = setTimeout(() => {
      progressBar.style.width = '55%';
      progressStep.textContent = 'Extracting table schemas & foreign keys...';
    }, 200);

    const step2 = setTimeout(() => {
      progressBar.style.width = '80%';
      progressStep.textContent = 'Dumping clinical orders, patient data & staff logs...';
    }, 450);

    try {
      const res = await fetch('api/backup.php?action=create_backup');
      const data = await res.json();

      clearTimeout(step1);
      clearTimeout(step2);

      if (data.status === 'success' && data.data) {
        progressBar.style.width = '100%';
        progressStep.textContent = 'Verifying SQL dump integrity...';

        const d = data.data;
        latestNewFilename = d.filename;

        setTimeout(() => {
          stateProgress.classList.add('hidden');
          stateSuccess.classList.remove('hidden');
          closeBtn.classList.remove('hidden');

          document.getElementById('success-filename').textContent = d.filename;
          document.getElementById('success-filesize').textContent = d.size_formatted;
          document.getElementById('success-tables').textContent = `${d.tables_count} Tables`;
          document.getElementById('success-rows').textContent = `${d.rows_count} Rows`;

          const dlBtn = document.getElementById('btn-download-sql-file');
          dlBtn.href = d.download_url;
          dlBtn.setAttribute('download', d.filename);

          launchConfetti();
          fetchBackupsList();
        }, 400);

      } else {
        closeProgressSuccessModal();
        const msg = data.message || 'Error occurred while creating backup.';
        showBackupError(msg);
        if (typeof window.showToast === 'function') {
          window.showToast('Backup Failed', msg, 'error');
        }
      }
    } catch (err) {
      console.error(err);
      clearTimeout(step1);
      clearTimeout(step2);
      closeProgressSuccessModal();
      const msg = 'Server connection failure during backup.';
      showBackupError(msg);
      if (typeof window.showToast === 'function') {
        window.showToast('Error', msg, 'error');
      }
    }
  }

  function closeProgressSuccessModal() {
    document.getElementById('modal-backup-progress-success').classList.add('hidden');
    stopConfetti();
  }

  // Delete Backup with Explicit Destructive Confirmation Modal
  function confirmDeleteBackup(filename, sizeFormatted = '') {
    const sizeText = sizeFormatted ? ` (${escapeHtml(sizeFormatted)})` : '';
    openConfirmModal(
      'Permanently Delete SQL Snapshot?',
      'This destructive operation permanently erases the snapshot from disk.',
      `<div class="p-3.5 bg-[#FEE2E2] border border-[#FCA5A5] rounded-xl text-xs text-[#7F1D1D] space-y-1.5">
        <p class="font-extrabold flex items-center gap-1.5 text-[#991B1B]">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <span>Destructive Action Warning</span>
        </p>
        <p class="font-bold">Snapshot: <span class="cp-mono text-[#182026]">${escapeHtml(filename)}</span><span class="cp-num">${sizeText}</span></p>
        <p class="font-medium leading-relaxed">Once deleted, this archive cannot be recovered from the server. Confirm you already have an external copy if needed.</p>
      </div>`,
      async () => {
        try {
          const res = await fetch('api/backup.php?action=delete_backup', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ filename: filename })
          });
          const data = await res.json();
          if (data.status === 'success') {
            if (typeof window.showToast === 'function') {
              window.showToast('Deleted', data.message, 'success');
            }
            closeConfirmModal();
            fetchBackupsList();
          } else {
            showBackupError(data.message || 'Could not delete backup.');
            if (typeof window.showToast === 'function') {
              window.showToast('Error', data.message || 'Could not delete backup', 'error');
            }
          }
        } catch (e) {
          console.error(e);
          showBackupError('Delete request failed due to network error.');
          if (typeof window.showToast === 'function') {
            window.showToast('Error', 'Delete failed', 'error');
          }
        }
      },
      'danger'
    );
  }

  function launchConfetti() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const canvas = document.getElementById('confetti-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const colors = ['#A8432A', '#0F6B58', '#B45309', '#182026', '#D97757', '#1D4ED8'];
    const particles = [];
    const count = 100;

    for (let i = 0; i < count; i++) {
      particles.push({
        x: canvas.width / 2 + (Math.random() * 200 - 100),
        y: canvas.height / 2 - 50,
        r: Math.random() * 5 + 3,
        color: colors[Math.floor(Math.random() * colors.length)],
        tilt: Math.floor(Math.random() * 10) - 10,
        tiltAngleIncremental: (Math.random() * 0.07) + 0.05,
        tiltAngle: 0,
        vx: (Math.random() - 0.5) * 14,
        vy: (Math.random() * -12) - 4,
        gravity: 0.35,
        opacity: 1
      });
    }

    const startTime = Date.now();

    function render() {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      const elapsed = Date.now() - startTime;

      particles.forEach(p => {
        p.vy += p.gravity;
        p.x += p.vx;
        p.y += p.vy;
        p.tiltAngle += p.tiltAngleIncremental;
        p.tilt = Math.sin(p.tiltAngle) * 12;

        if (elapsed > 1800) {
          p.opacity = Math.max(0, p.opacity - 0.025);
        }

        ctx.beginPath();
        ctx.lineWidth = p.r;
        ctx.strokeStyle = p.color;
        ctx.globalAlpha = p.opacity;
        ctx.moveTo(p.x + p.tilt + p.r, p.y);
        ctx.lineTo(p.x + p.tilt, p.y + p.tilt + p.r);
        ctx.stroke();
      });

      if (elapsed < 3000) {
        confettiAnimationId = requestAnimationFrame(render);
      } else {
        stopConfetti();
      }
    }

    if (confettiAnimationId) cancelAnimationFrame(confettiAnimationId);
    render();
  }

  function stopConfetti() {
    if (confettiAnimationId) {
      cancelAnimationFrame(confettiAnimationId);
      confettiAnimationId = null;
    }
    const canvas = document.getElementById('confetti-canvas');
    if (canvas) {
      const ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
  }

  function escapeHtml(text) {
    if (!text) return '';
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function escapeJs(str) {
    if (!str) return '';
    return String(str).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
  }

  // ================= OPEN BACKUP FOLDER IN PC =================
  async function openBackupFolderOnPC(filename = '') {
    try {
      const url = filename
        ? `api/backup.php?action=open_folder&file=${encodeURIComponent(filename)}`
        : 'api/backup.php?action=open_folder';

      const res = await fetch(url);
      const data = await res.json();

      if (data.status === 'success') {
        const path = data.data?.folder_path || backupFolderPath;
        backupFolderPath = path;
        const msg = filename
          ? `File Explorer focused on "${filename}".`
          : 'Backup folder opened in PC File Explorer.';
        if (typeof window.showToast === 'function') {
          window.showToast('File Explorer', msg, 'success');
        }
      } else {
        showFolderModal(data.data?.folder_path || backupFolderPath);
      }
    } catch (err) {
      console.error(err);
      showFolderModal(backupFolderPath);
    }
  }

  function showFolderModal(path = null) {
    if (path) {
      backupFolderPath = path;
      const inp = document.getElementById('input-pc-backup-path');
      if (inp) inp.value = path;
    }
    const modal = document.getElementById('modal-folder-path');
    if (modal) modal.classList.remove('hidden');
  }

  function closeFolderModal() {
    const modal = document.getElementById('modal-folder-path');
    if (modal) modal.classList.add('hidden');
  }

  function copyPcBackupPath() {
    const path = backupFolderPath || 'D:\\xampp\\htdocs\\Hospital Management System\\backups';
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(path).then(() => {
        if (typeof window.showToast === 'function') {
          window.showToast('Copied', 'Folder path copied to clipboard.', 'success');
        }
      }).catch(() => fallbackCopy(path));
    } else {
      fallbackCopy(path);
    }
  }

  function fallbackCopy(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    try {
      document.execCommand('copy');
      if (typeof window.showToast === 'function') {
        window.showToast('Copied', 'Folder path copied to clipboard.', 'success');
      }
    } catch (e) {
      showBackupError('Copy blocked. Backup folder path: ' + text);
    }
    document.body.removeChild(ta);
  }
</script>

<?php include 'includes/footer.php'; ?>
