<?php
require_once 'auth.php';
require_once __DIR__ . '/includes/hospital_config.php';
include 'includes/header.php';

$hospital_id = !empty($_SESSION['hospital_id']) ? (int)$_SESSION['hospital_id'] : 0;
$hCond = $hospital_id ? "WHERE (hospital_id = $hospital_id OR hospital_id IS NULL)" : "";

$initialBedCounts = [
    'total' => 0,
    'occupied' => 0,
    'available' => 0,
    'caution' => 0,
    'icu_total' => 0,
    'icu_occupied' => 0,
    'hdu_total' => 0,
    'hdu_occupied' => 0,
    'general_total' => 0,
    'general_occupied' => 0,
];

if (isset($conn) && $conn) {
    $cRes = @$conn->query("SELECT type, status FROM beds $hCond");
    if ($cRes) {
        while ($cRow = $cRes->fetch_assoc()) {
            $initialBedCounts['total']++;
            $stLower = strtolower(trim($cRow['status'] ?? 'available'));
            $isOcc = ($stLower === 'occupied');
            if ($isOcc) {
                $initialBedCounts['occupied']++;
            } elseif ($stLower === 'available') {
                $initialBedCounts['available']++;
            } else {
                $initialBedCounts['caution']++;
            }

            $tLower = strtolower(trim($cRow['type'] ?? 'opd'));
            if (strpos($tLower, 'icu') !== false || strpos($tLower, 'critical') !== false) {
                $initialBedCounts['icu_total']++;
                if ($isOcc) $initialBedCounts['icu_occupied']++;
            } elseif (strpos($tLower, 'hdu') !== false || strpos($tLower, 'emerg') !== false || $tLower === 'er') {
                $initialBedCounts['hdu_total']++;
                if ($isOcc) $initialBedCounts['hdu_occupied']++;
            } else {
                $initialBedCounts['general_total']++;
                if ($isOcc) $initialBedCounts['general_occupied']++;
            }
        }
    }
}
?>

<!-- Print, Scrollbar & 2 AM Night ICU Styles -->
<style>
@media print {
    body * { visibility: hidden !important; }
    #printable-prescription-container, #printable-prescription-container * { visibility: visible !important; }
    #printable-prescription-container {
        position: fixed !important; left: 0 !important; top: 0 !important;
        width: 100vw !important; height: auto !important; margin: 0 !important;
        padding: 24px !important; background: #ffffff !important; color: #182026 !important;
        display: block !important; z-index: 999999 !important;
    }
    .no-print { display: none !important; }
}

.touch-scroll {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scroll-behavior: smooth;
    scrollbar-width: thin;
    scrollbar-color: #CBBFA9 transparent;
}
.touch-scroll::-webkit-scrollbar { height: 4px; }
.touch-scroll::-webkit-scrollbar-track { background: transparent; }
.touch-scroll::-webkit-scrollbar-thumb { background-color: #CBBFA9; border-radius: 9999px; }

.slider-transition {
    transition: transform 160ms cubic-bezier(0.2, 0.8, 0.2, 1), opacity 160ms cubic-bezier(0.2, 0.8, 0.2, 1);
}

/* Hover reveals gated to pointer devices only; mobile keeps primary actions visible */
.cp-hover-zoom-overlay { opacity: 0; transition: opacity 160ms ease; }
@media (hover: hover) and (pointer: fine) {
    .cp-monitor-frame:hover .cp-hover-zoom-overlay { opacity: 1; }
}
@media (hover: none) {
    .cp-hover-zoom-overlay { display: none !important; }
}

/* 2 AM Low-Glare ICU Mode Extensions */
#beds-ward-workspace[data-icu-theme="night"] {
    background-color: #0F1418 !important;
    border: 1px solid #2A353E !important;
    color: #F6F2EB !important;
}
#beds-ward-workspace[data-icu-theme="night"] .icu-tier-bar {
    background-color: #182026 !important;
    border-color: #2A353E !important;
}
#beds-ward-workspace[data-icu-theme="night"] .icu-subtle,
#beds-ward-workspace[data-icu-theme="night"] .cp-bed-capture-empty {
    background-color: #12191E !important;
    border-color: #2A353E !important;
    color: #F6F2EB !important;
}
#beds-ward-workspace[data-icu-theme="night"] .icu-ink {
    color: #F6F2EB !important;
}
#beds-ward-workspace[data-icu-theme="night"] .icu-muted {
    color: #B4BCC4 !important;
}
#beds-ward-workspace[data-icu-theme="night"] .icu-border {
    border-color: #2A353E !important;
}
#beds-ward-workspace[data-icu-theme="night"] .cp-btn-secondary {
    background-color: #202A32 !important;
    border-color: #32404B !important;
    color: #F6F2EB !important;
}
#beds-ward-workspace[data-icu-theme="night"] .cp-pill-neutral {
    background-color: #202A32 !important;
    border-color: #32404B !important;
    color: #F6F2EB !important;
}
#beds-ward-workspace[data-icu-theme="night"] .cp-skel {
    background-color: #222C34 !important;
}
#beds-ward-workspace[data-icu-theme="night"] table thead tr {
    border-color: #2A353E !important;
}
#beds-ward-workspace[data-icu-theme="night"] table tbody tr {
    border-color: #222C34 !important;
}
#beds-ward-workspace[data-icu-theme="night"] table tbody tr:hover {
    background-color: #1F2830 !important;
}

/* Night Polarity for Bedside Detail Drawer */
#bed-detail-drawer[data-icu-theme="night"] #bed-detail-panel {
    background-color: #182026 !important;
    border-color: #2A353E !important;
    color: #F6F2EB !important;
}
#bed-detail-drawer[data-icu-theme="night"] .drawer-surface {
    background-color: #12191E !important;
    border-color: #2A353E !important;
    color: #F6F2EB !important;
}
#bed-detail-drawer[data-icu-theme="night"] .drawer-card {
    background-color: #1E272E !important;
    border-color: #2E3A44 !important;
    color: #F6F2EB !important;
}
#bed-detail-drawer[data-icu-theme="night"] .drawer-ink { color: #F6F2EB !important; }
#bed-detail-drawer[data-icu-theme="night"] .drawer-muted { color: #B4BCC4 !important; }
#bed-detail-drawer[data-icu-theme="night"] .cp-input {
    background-color: #0F1418 !important;
    border-color: #34414D !important;
    color: #F6F2EB !important;
}
#bed-detail-drawer[data-icu-theme="night"] .cp-btn-secondary {
    background-color: #202A32 !important;
    border-color: #34414D !important;
    color: #F6F2EB !important;
}

/* IEC 60601-1-8 Critical Alarm Card Highlight */
.cp-bed-critical {
    border-color: #FCA5A5 !important;
    box-shadow: 0 0 0 1px #C81E1E, 0 8px 20px -6px rgba(200, 30, 30, 0.16) !important;
}
#beds-ward-workspace[data-icu-theme="night"] .cp-bed-critical {
    border-color: #C81E1E !important;
    box-shadow: 0 0 0 1px #C81E1E, 0 8px 20px -6px rgba(200, 30, 30, 0.35) !important;
}
</style>

<div class="space-y-4 sm:space-y-5 max-w-[1440px] mx-auto pb-24 md:pb-8">

  <!-- ================= 1. WARD COMMAND HEADER ================= -->
  <section class="cp-card p-3.5 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
    <div class="flex items-start sm:items-center gap-3 min-w-0">
      <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#182026] text-white flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-bed-pulse text-[#F2C9BE]"></i>
      </div>
      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight leading-tight">
            Live Bed Observation &amp; ICU Grid
          </h1>
          <span id="header-bed-count-pill" class="cp-pill bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[11px] cp-num">
            <span class="w-2 h-2 rounded-full bg-[#0F6B58] shrink-0"></span>
            <span id="header-bed-count-text" class="cp-mono"><?php echo (int)$initialBedCounts['occupied']; ?> Occ &bull; <?php echo (int)$initialBedCounts['available']; ?> Avail</span>
          </span>
          <span id="header-alarm-pill" class="hidden cp-pill bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] text-[11px] cp-num">
            <span class="w-2 h-2 rounded-full bg-[#C81E1E] animate-pulse shrink-0"></span>
            <span id="header-alarm-text">0 Critical Alarms</span>
          </span>
        </div>
        <p class="text-xs text-[#5C6470] font-medium mt-0.5 leading-snug">
          Ward telemetry across ICU, HDU / Emergency &amp; General Ward beds with IEC 60601-1-8 alarm discipline.
        </p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <!-- 2 AM Night / Low-Glare ICU Mode Toggle -->
      <button
        type="button"
        id="btn-icu-night-toggle"
        onclick="toggleIcuNightMode()"
        aria-pressed="false"
        class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs"
        title="Toggle 2 AM Low-Glare Night ICU Polarity"
      >
        <i id="icu-night-icon" class="fa-solid fa-moon text-[#182026]"></i>
        <span id="icu-night-label">2 AM Night</span>
      </button>

      <!-- Front-Desk Privacy Toggle -->
      <button
        type="button"
        data-cp-privacy-toggle
        onclick="toggleCarePulsePrivacy()"
        aria-pressed="false"
        class="hidden sm:inline-flex cp-btn cp-btn-secondary !min-h-[38px] !px-3 !text-xs"
        title="Mask patient full names on ward displays"
      >
        <i class="fa-regular fa-eye-slash text-xs"></i>
        <span class="cp-privacy-label">Privacy: Off</span>
      </button>

      <!-- Live Sync -->
      <button
        type="button"
        onclick="fetchBeds(true)"
        class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs"
        title="Refresh ward telemetry"
        aria-label="Refresh ward telemetry"
      >
        <i class="fa-solid fa-arrows-rotate text-[#4B5563]" id="refresh-icon"></i>
        <span class="hidden sm:inline">Sync</span>
      </button>

      <!-- Add Bed -->
      <button
        type="button"
        onclick="openAddBedModal()"
        class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs"
        title="Add New Bed to Inventory"
      >
        <i class="fa-solid fa-plus text-[#A8432A]"></i>
        <span class="hidden sm:inline">Add Bed</span>
      </button>

      <!-- Primary Admit CTA -->
      <button
        type="button"
        onclick="openQuickAdmitModal()"
        class="cp-btn cp-btn-primary !min-h-[48px] sm:!min-h-[38px] !px-4 !text-xs w-full sm:w-auto"
      >
        <i class="fa-solid fa-user-plus text-xs"></i>
        <span>Admit Patient</span>
      </button>
    </div>
  </section>

  <!-- ================= 2. WARD CENSUS METRICS STRIP ================= -->
  <!-- Mobile progressive disclosure toggle for secondary KPIs -->
  <div class="md:hidden flex items-center justify-between px-1">
    <span class="text-xs font-extrabold text-[#4B5563] uppercase tracking-wider">Ward Telemetry Summary</span>
    <button
      type="button"
      id="btn-mobile-census-toggle"
      onclick="toggleMobileCensusSummary()"
      aria-expanded="false"
      class="text-xs font-bold text-[#A8432A] hover:underline flex items-center gap-1 min-h-[44px] px-2"
    >
      <span id="mobile-census-toggle-text">Show All Metrics</span>
      <i id="mobile-census-chevron" class="fa-solid fa-chevron-down text-[10px] transition-transform"></i>
    </button>
  </div>

  <section id="ward-census-grid" class="hidden md:grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-3 2xl:grid-cols-6 gap-2.5 sm:gap-3">
    <div class="cp-card p-3.5 flex items-center justify-between gap-2">
      <div>
        <div class="text-[11px] font-bold text-[#5C6470]">Total Beds</div>
        <div id="census-total" class="text-xl font-extrabold text-[#182026] cp-num cp-mono mt-0.5"><?php echo (int)$initialBedCounts['total']; ?></div>
      </div>
      <span class="w-8 h-8 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-xs">
        <i class="fa-solid fa-bed"></i>
      </span>
    </div>

    <div class="cp-card p-3.5 flex items-center justify-between gap-2">
      <div>
        <div class="text-[11px] font-bold text-[#0F6B58]">Available</div>
        <div id="census-available" class="text-xl font-extrabold text-[#0F6B58] cp-num cp-mono mt-0.5"><?php echo (int)$initialBedCounts['available']; ?></div>
      </div>
      <span class="w-8 h-8 rounded-lg bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-xs">
        <i class="fa-solid fa-circle-check"></i>
      </span>
    </div>

    <div class="cp-card p-3.5 flex items-center justify-between gap-2">
      <div>
        <div class="text-[11px] font-bold text-[#5C6470]">Occupied</div>
        <div id="census-occupied" class="text-xl font-extrabold text-[#182026] cp-num cp-mono mt-0.5"><?php echo (int)$initialBedCounts['occupied']; ?></div>
      </div>
      <span class="w-8 h-8 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs">
        <i class="fa-solid fa-user-injured"></i>
      </span>
    </div>

    <div class="cp-card p-3.5 flex items-center justify-between gap-2">
      <div>
        <div class="text-[11px] font-bold text-[#5C6470]">ICU Active</div>
        <div id="census-icu" class="text-xl font-extrabold text-[#182026] cp-num cp-mono mt-0.5"><?php echo (int)$initialBedCounts['icu_occupied']; ?>/<?php echo (int)$initialBedCounts['icu_total']; ?></div>
      </div>
      <span class="w-8 h-8 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-xs">
        <i class="fa-solid fa-heart-pulse"></i>
      </span>
    </div>

    <div class="cp-card p-3.5 flex items-center justify-between gap-2">
      <div>
        <div class="text-[11px] font-bold text-[#B45309]">Caution / Maint</div>
        <div id="census-caution" class="text-xl font-extrabold text-[#B45309] cp-num cp-mono mt-0.5"><?php echo (int)$initialBedCounts['caution']; ?></div>
      </div>
      <span class="w-8 h-8 rounded-lg bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-xs">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </span>
    </div>

    <div id="census-alarms-card" class="cp-card p-3.5 flex items-center justify-between gap-2">
      <div>
        <div id="census-alarms-label" class="text-[11px] font-bold text-[#5C6470]">Critical Alarms</div>
        <div id="census-alarms" class="text-xl font-extrabold text-[#182026] cp-num cp-mono mt-0.5">0</div>
      </div>
      <span id="census-alarms-icon-box" class="w-8 h-8 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-xs">
        <i class="fa-solid fa-bell"></i>
      </span>
    </div>
  </section>

  <!-- ================= 3. SEARCH, TIER FILTER & VIEW SWITCHER ================= -->
  <section class="cp-card p-3 sm:p-3.5 space-y-2.5">
    <div class="flex flex-col lg:flex-row lg:flex-wrap 2xl:flex-nowrap items-stretch lg:items-center justify-between gap-2.5">
      <!-- Search Bar + Mobile Filter Toggle -->
      <div class="flex items-center gap-2 flex-1 min-w-0 lg:min-w-[240px]">
        <div class="relative flex-1 min-w-0">
          <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#A8432A] text-xs pointer-events-none"></i>
          <input
            type="text"
            id="bed-search-input"
            oninput="applyFilters()"
            placeholder="Search bed, patient, MRN..."
            class="cp-input !pl-9 !pr-11 !text-xs sm:!text-sm"
          >
          <button
            type="button"
            onclick="clearBedSearch()"
            id="btn-clear-search"
            aria-label="Clear search"
            class="hidden absolute right-1 top-1/2 -translate-y-1/2 text-[#5C6470] hover:text-[#182026] w-11 h-11 md:w-8 md:h-8 rounded-full flex items-center justify-center"
          >
            <i class="fa-solid fa-xmark text-xs"></i>
          </button>
        </div>

        <button
          type="button"
          id="btn-mobile-filters-toggle"
          onclick="toggleMobileFiltersPanel()"
          aria-expanded="false"
          class="md:hidden cp-btn cp-btn-secondary !min-h-[44px] !px-3 !text-xs shrink-0"
          title="Toggle doctor and view filters"
        >
          <i class="fa-solid fa-filter text-[#A8432A]"></i>
          <span>Filters</span>
        </button>
      </div>

      <!-- Ward Tier Pills (Always reachable) -->
      <div class="flex items-center gap-1.5 overflow-x-auto touch-scroll pb-0.5 lg:pb-0 shrink-0">
        <div class="bg-[#FAF7F2] p-1 rounded-xl flex items-center border border-[#E2D9CC] text-xs font-bold shrink-0">
          <button type="button" id="filter-ward-all" onclick="setWardFilter('all')" class="min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg bg-[#182026] text-white font-bold transition">All Wards</button>
          <button type="button" id="filter-ward-icu" onclick="setWardFilter('ICU')" class="min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg text-[#4B5563] hover:text-[#182026] transition">ICU</button>
          <button type="button" id="filter-ward-hdu" onclick="setWardFilter('HDU')" class="min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg text-[#4B5563] hover:text-[#182026] transition">HDU / ER</button>
          <button type="button" id="filter-ward-opd" onclick="setWardFilter('OPD')" class="min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg text-[#4B5563] hover:text-[#182026] transition">General Ward</button>
        </div>
      </div>

      <!-- Desktop Secondary Controls (Doctor Filter + Display Mode Switcher); tucked in toggle on < 768px -->
      <div id="mobile-filters-panel" class="hidden md:flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
        <select
          id="filter-doctor-select"
          onchange="applyFilters()"
          class="cp-input !w-auto sm:max-w-[190px] !min-h-[44px] sm:!min-h-[40px] !py-1.5 !px-3 !text-xs font-bold cursor-pointer"
          title="Filter beds by attending doctor"
        >
          <option value="all">All Attending Doctors</option>
        </select>

        <div class="bg-[#FAF7F2] p-1 rounded-xl flex items-center border border-[#E2D9CC] text-xs font-bold shrink-0">
          <button type="button" id="btn-bed-view-grid" onclick="setBedDisplayMode('grid')" class="flex-1 sm:flex-initial min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg bg-[#182026] text-white flex items-center justify-center gap-1.5 transition" title="Grouped Ward Grid">
            <i class="fa-solid fa-table-cells-large text-[11px]"></i>
            <span>Ward Grid</span>
          </button>
          <button type="button" id="btn-bed-view-slider" onclick="setBedDisplayMode('slider')" class="flex-1 sm:flex-initial min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg text-[#4B5563] hover:text-[#182026] flex items-center justify-center gap-1.5 transition" title="1-Hand Bedside Rounding Deck">
            <i class="fa-solid fa-sliders text-[11px]"></i>
            <span>Slider</span>
          </button>
          <button type="button" id="btn-bed-view-table" onclick="setBedDisplayMode('table')" class="flex-1 sm:flex-initial min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg text-[#4B5563] hover:text-[#182026] flex items-center justify-center gap-1.5 transition" title="Census Table / Triage Cards">
            <i class="fa-solid fa-table-list text-[11px]"></i>
            <span>Census</span>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- Hidden global inputs for 1-tap direct camera capture and device upload -->
  <input type="file" id="direct-card-camera-input" accept="image/*" capture="environment" class="hidden" onchange="handleDirectCardFileSelection(this)">
  <input type="file" id="direct-card-gallery-input" accept="image/*,application/pdf" multiple class="hidden" onchange="handleDirectCardFileSelection(this)">

  <!-- ================= 4. MAIN WARD WORKSPACE (Supports data-icu-theme="night") ================= -->
  <div id="beds-ward-workspace" class="space-y-5 transition-colors duration-200 rounded-2xl">

    <!-- Inline Geometry-Matched Skeleton Loader Container (Replaced by live beds) -->
    <div id="beds-loading-skeleton" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>

    <!-- ========================================================================= -->
    <!-- ================= A. ALL BEDS WARD-TIERED GRID VIEW ===================== -->
    <!-- ========================================================================= -->
    <div id="bed-container-grid" class="space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-2 px-1">
        <div class="flex items-center gap-2 text-xs icu-muted text-[#5C6470]">
          <span id="grid-match-count" class="font-extrabold icu-ink text-[#182026] cp-num">All Bed Stations</span>
          <span>&bull;</span>
          <span>Grouped by clinical care tier</span>
        </div>
        <button type="button" onclick="setBedDisplayMode('slider')" class="text-xs font-bold text-[#A8432A] hover:underline flex items-center gap-1.5 min-h-[44px]">
          <i class="fa-solid fa-sliders"></i>
          <span>Open Bedside Slider Deck</span>
        </button>
      </div>

      <!-- Tiered Sections Rendered Dynamically Here -->
      <div id="bed-card-grid-container" class="space-y-6"></div>
    </div>

    <!-- ========================================================================= -->
    <!-- ================= B. OCCUPIED BEDS SLIDER DECK (ROUNDING MODE) ========== -->
    <!-- ========================================================================= -->
    <div id="bed-container-slider" class="hidden space-y-3.5">
      <div class="cp-card p-2.5 sm:p-3 flex items-center justify-between gap-2">
        <button type="button" onclick="navigateSlider(-1)" class="cp-btn cp-btn-secondary !w-12 !h-11 sm:!w-14 sm:!h-12 !p-0 text-base" title="Previous Occupied Bed" aria-label="Previous Occupied Bed">
          <i class="fa-solid fa-chevron-left"></i>
        </button>

        <div class="text-center min-w-[150px] px-2">
          <div id="slider-counter-title" class="text-xs sm:text-sm font-extrabold icu-ink text-[#182026] cp-mono cp-num">Bed -- of --</div>
          <div class="text-[10px] icu-muted text-[#5C6470] font-bold uppercase tracking-wider flex items-center justify-center gap-1 mt-0.5">
            <i class="fa-solid fa-arrows-left-right text-[9px]"></i>
            <span>Swipe or use arrow keys</span>
          </div>
        </div>

        <button type="button" onclick="navigateSlider(1)" class="cp-btn cp-btn-secondary !w-12 !h-11 sm:!w-14 sm:!h-12 !p-0 text-base" title="Next Occupied Bed" aria-label="Next Occupied Bed">
          <i class="fa-solid fa-chevron-right"></i>
        </button>
      </div>

      <div id="slider-active-bed-card" class="slider-transition"></div>

      <div class="cp-card p-2 touch-scroll flex items-center gap-1.5" id="slider-jump-pills-strip"></div>
    </div>

    <!-- ========================================================================= -->
    <!-- ================= C. CENSUS TABLE (DESKTOP) & TRIAGE CARDS (MOBILE) ===== -->
    <!-- ========================================================================= -->
    <div id="bed-container-table" class="hidden space-y-3">
      <!-- Desktop Multi-Column Clinical Census Matrix (>= 768px) -->
      <div class="hidden md:block cp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E2D9CC] icu-border flex items-center justify-between">
          <div>
            <h2 class="text-sm font-extrabold icu-ink text-[#182026]">Ward Census &amp; Vital Matrix</h2>
            <p class="text-[11px] icu-muted text-[#5C6470] font-medium">Right-aligned tabular vital telemetry across all visible beds. Click any row to open the Bedside Detail Drawer.</p>
          </div>
          <span id="table-match-badge" class="cp-pill cp-pill-neutral bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[11px] cp-num">0 Beds</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="text-[11px] font-bold uppercase tracking-wider icu-muted text-[#5C6470] border-b border-[#E2D9CC] icu-border">
                <th class="py-3 px-4">Bed</th>
                <th class="py-3 px-3">Ward Tier</th>
                <th class="py-3 px-3">State / IEC</th>
                <th class="py-3 px-3">Patient &amp; MRN</th>
                <th class="py-3 px-3 text-right">BP (mmHg)</th>
                <th class="py-3 px-3 text-right">HR (bpm)</th>
                <th class="py-3 px-3 text-right">SpO2 (%)</th>
                <th class="py-3 px-3 text-right">Temp (&deg;F)</th>
                <th class="py-3 px-3 text-right">Logs</th>
                <th class="py-3 px-4 text-right">Action</th>
              </tr>
            </thead>
            <tbody id="bed-table-body" class="divide-y divide-[#F2ECE1]"></tbody>
          </table>
        </div>
      </div>

      <!-- Mobile Single-Column Triage Cards (< 768px) -->
      <div id="bed-table-mobile-cards" class="md:hidden space-y-2.5"></div>
    </div>

  </div><!-- End #beds-ward-workspace -->
</div>

<!-- ========================================================================= -->
<!-- ================= SLIDE-OVER BEDSIDE DETAIL & VITALS DRAWER ============= -->
<!-- ========================================================================= -->
<div id="bed-detail-drawer" class="hidden fixed inset-0 z-[165]" role="dialog" aria-modal="true" aria-labelledby="drawer-bed-number">
  <div id="bed-detail-backdrop" onclick="closeBedDetailDrawer()" class="fixed inset-0 bg-[#182026]/60 transition-opacity"></div>

  <div
    id="bed-detail-panel"
    class="fixed inset-x-0 bottom-0 md:inset-y-0 md:right-0 md:left-auto md:w-[500px] md:max-w-[92vw] max-h-[90vh] md:max-h-full bg-white border-t md:border-t-0 md:border-l border-[#E2D9CC] rounded-t-3xl md:rounded-t-none md:rounded-l-2xl shadow-2xl flex flex-col overflow-hidden"
    onclick="event.stopPropagation()"
  >
    <!-- Mobile Drag Handle Indicator -->
    <div class="md:hidden flex justify-center pt-2.5 pb-1 shrink-0">
      <span class="w-10 h-1 rounded-full bg-[#CBBFA9]"></span>
    </div>

    <!-- Drawer Header -->
    <div class="px-4 sm:px-6 py-3.5 border-b border-[#E2D9CC] flex items-center justify-between gap-3 shrink-0">
      <div class="flex items-center gap-2.5 min-w-0">
        <span id="drawer-bed-number" class="px-3 py-1 rounded-xl bg-[#182026] text-white cp-mono cp-num font-extrabold text-sm shrink-0">--</span>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <span id="drawer-ward-tier" class="text-xs font-extrabold drawer-ink text-[#182026] truncate">Ward Station</span>
            <span id="drawer-status-pill" class="cp-pill text-[10px] bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]">Status</span>
          </div>
          <p id="drawer-bed-wing" class="text-[11px] drawer-muted text-[#5C6470] truncate mt-0.5">Floor Location</p>
        </div>
      </div>

      <button
        type="button"
        onclick="closeBedDetailDrawer()"
        aria-label="Close bedside drawer"
        class="cp-btn cp-btn-secondary !w-11 !h-11 !min-h-[44px] !p-0 !rounded-xl shrink-0"
      >
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <!-- Drawer Scrollable Body -->
    <div id="drawer-body-content" class="flex-1 overflow-y-auto custom-scrollbar p-4 sm:p-6 space-y-4 pb-[max(1.25rem,env(safe-area-inset-bottom))]"></div>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: LOG VITALS & MONITOR SNAPSHOTS ================= -->
<!-- ========================================================================= -->
<div id="modal-add-observation" class="hidden fixed inset-0 z-[170] flex items-center justify-center p-3 sm:p-5 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="obs-modal-title">
  <div class="bg-white rounded-2xl sm:rounded-3xl max-w-lg w-full p-4 sm:p-6 relative my-auto shadow-2xl border border-[#E2D9CC]" onclick="event.stopPropagation()">
    <button type="button" onclick="closeObservationModal()" aria-label="Close observation modal" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] w-11 h-11 md:w-10 md:h-10 rounded-full bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center transition">
      <i class="fa-solid fa-xmark text-sm font-bold"></i>
    </button>

    <div class="flex items-center gap-3 mb-3.5 pr-10">
      <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-camera"></i>
      </div>
      <div>
        <h3 id="obs-modal-title" class="font-extrabold text-[#182026] text-base leading-tight">Log Vitals &amp; Monitor Snapshot</h3>
        <p class="text-xs text-[#5C6470] font-medium">Record bedside vitals and optional monitor camera capture</p>
      </div>
    </div>

    <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] mb-3.5 flex items-center justify-between gap-2 text-xs">
      <div class="min-w-0">
        <span class="text-[10px] uppercase font-bold text-[#5C6470] block">Patient</span>
        <strong id="obs-patient-name" class="text-[#182026] text-sm font-extrabold truncate block cp-phi-mask">Patient Name</strong>
        <span id="obs-patient-id" class="text-[11px] cp-mono cp-num text-[#5C6470]">--</span>
      </div>
      <div class="text-right shrink-0">
        <span id="obs-bed-badge" class="px-2.5 py-1 rounded-lg bg-[#182026] text-white cp-mono cp-num font-bold text-xs">Bed #--</span>
      </div>
    </div>

    <form onsubmit="handleSaveObservation(event)" class="space-y-3.5">
      <input type="hidden" id="obs-bed-number-val">
      <input type="hidden" id="obs-patient-id-val">

      <!-- Camera & Photo Upload Area -->
      <div class="border border-[#E2D9CC] rounded-2xl p-3 bg-[#FAF7F2] space-y-2.5">
        <div class="flex items-center justify-between text-xs">
          <label class="font-extrabold text-[#182026] flex items-center gap-1.5">
            <i class="fa-solid fa-camera text-[#A8432A]"></i>
            <span>Monitor Snapshots (Optional)</span>
          </label>
          <span class="text-[11px] text-[#5C6470] font-bold cp-num" id="obs-selected-count">0 / 3 files staged</span>
        </div>

        <input type="file" id="modal-camera-input" accept="image/*" capture="environment" class="hidden" onchange="handleModalFileSelection(this)">
        <input type="file" id="modal-gallery-input" accept="image/*,application/pdf" multiple class="hidden" onchange="handleModalFileSelection(this)">

        <div id="obs-add-buttons-box" class="grid grid-cols-2 gap-2">
          <button type="button" onclick="document.getElementById('modal-camera-input').click()" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
            <i class="fa-solid fa-camera"></i>
            <span>+ Snap Camera</span>
          </button>

          <button type="button" onclick="document.getElementById('modal-gallery-input').click()" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
            <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
            <span>+ From Device</span>
          </button>
        </div>

        <div id="obs-max-reached-msg" class="hidden text-center text-xs font-bold text-[#78350F] bg-[#FEF3C7] border border-[#FCD34D] p-2.5 rounded-xl">
          <i class="fa-solid fa-circle-check text-[#B45309] mr-1"></i> Maximum 3 images reached for this check.
        </div>

        <div id="obs-preview-container" class="hidden mt-2 p-2 rounded-xl bg-white border border-[#E2D9CC]">
          <div class="flex items-center justify-between text-[11px] font-bold text-[#4B5563] mb-2 px-1">
            <span>Staged Photos (<span id="obs-staged-count-num" class="cp-num">0</span>):</span>
            <button type="button" onclick="clearObsImages()" class="text-[#C81E1E] hover:underline text-[11px] font-bold">Clear all</button>
          </div>
          <div id="obs-preview-list" class="grid grid-cols-3 gap-2 max-h-36 overflow-y-auto custom-scrollbar p-1"></div>
        </div>

        <div id="obs-empty-preview-prompt" class="p-2.5 text-center rounded-xl border border-dashed border-[#CBBFA9] text-xs text-[#5C6470]">
          Tap <strong>+ Snap Camera</strong> or <strong>+ From Device</strong> to attach monitor photos.
        </div>
      </div>

      <!-- Check Interval / Label -->
      <div>
        <label for="obs-hour-label" class="block text-xs font-bold text-[#182026] mb-1">Check Time / Interval</label>
        <input type="text" id="obs-hour-label" required placeholder="e.g. Observation Check (11:30 AM)..." class="cp-input !text-xs">
      </div>

      <!-- Bedside Vitals Entry -->
      <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl p-3 text-xs text-[#182026] space-y-2.5">
        <div class="flex items-center justify-between">
          <span class="font-extrabold text-[#182026]">Bedside Vitals (IEC Alarm Evaluated)</span>
          <span class="text-[10px] font-bold text-[#5C6470] cp-mono">mmHg / bpm / % / &deg;F</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
          <div>
            <label for="obs-vital-bp" class="text-[10px] text-[#5C6470] font-bold block mb-0.5">BP (mmHg)</label>
            <input type="text" id="obs-vital-bp" placeholder="120/80" class="cp-input !min-h-[40px] !px-2.5 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div>
            <label for="obs-vital-pulse" class="text-[10px] text-[#5C6470] font-bold block mb-0.5">HR (bpm)</label>
            <input type="text" id="obs-vital-pulse" placeholder="78" class="cp-input !min-h-[40px] !px-2.5 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div>
            <label for="obs-vital-spo2" class="text-[10px] text-[#5C6470] font-bold block mb-0.5">SpO2 (%)</label>
            <input type="text" id="obs-vital-spo2" placeholder="98%" class="cp-input !min-h-[40px] !px-2.5 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div>
            <label for="obs-vital-temp" class="text-[10px] text-[#5C6470] font-bold block mb-0.5">Temp (&deg;F)</label>
            <input type="text" id="obs-vital-temp" placeholder="98.6" class="cp-input !min-h-[40px] !px-2.5 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div class="col-span-2 sm:col-span-1">
            <label for="obs-vital-resp" class="text-[10px] text-[#5C6470] font-bold block mb-0.5">RR (/min)</label>
            <input type="text" id="obs-vital-resp" placeholder="16" class="cp-input !min-h-[40px] !px-2.5 !py-1.5 !text-xs cp-mono cp-num">
          </div>
        </div>
        <div>
          <label for="obs-notes" class="text-[10px] text-[#5C6470] font-bold block mb-0.5">Clinical Note (Optional)</label>
          <input type="text" id="obs-notes" placeholder="e.g. Regular sinus rhythm, resting comfortably..." class="cp-input !min-h-[40px] !px-2.5 !py-1.5 !text-xs">
        </div>
      </div>

      <div class="pt-1 flex items-center justify-end gap-2">
        <button type="button" onclick="closeObservationModal()" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
          Cancel
        </button>
        <button type="submit" id="btn-submit-obs" class="cp-btn cp-btn-primary flex-1 sm:flex-initial !min-h-[44px] !px-6 !text-xs">
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <span>Save Observation</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: QUICK ADMIT PATIENT (VALIDATED) ================ -->
<!-- ========================================================================= -->
<div id="modal-admit-patient" class="hidden fixed inset-0 z-[170] flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="admit-modal-title">
  <div class="bg-white rounded-2xl sm:rounded-3xl max-w-lg w-full p-4 sm:p-7 relative my-auto shadow-2xl border border-[#E2D9CC]" onclick="event.stopPropagation()">
    <button type="button" onclick="closeQuickAdmitModal()" aria-label="Close admit modal" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] w-11 h-11 md:w-10 md:h-10 rounded-full bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center">
      <i class="fa-solid fa-xmark text-sm font-bold"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pr-10">
      <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-user-plus"></i>
      </div>
      <div>
        <h3 id="admit-modal-title" class="font-extrabold text-[#182026] text-base">Inpatient Bed Admission</h3>
        <p class="text-xs text-[#5C6470] font-medium">Assign registered patient to a vacant ward or ICU bed.</p>
      </div>
    </div>

    <form onsubmit="handleAdmitPatient(event)" class="space-y-3.5">
      <div>
        <label for="admit-patient-select" class="block text-xs font-bold text-[#182026] mb-1">Select Registered Patient *</label>
        <select id="admit-patient-select" onchange="checkSelectedPatientBed(this.value)" required class="cp-input !text-xs">
          <option value="">-- Choose Patient --</option>
        </select>
        <div id="admit-patient-warning" class="hidden mt-1.5 p-2.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[11px] font-bold text-[#991B1B] flex items-center gap-1.5">
          <i class="fa-solid fa-triangle-exclamation text-[#C81E1E]"></i>
          <span id="admit-patient-warning-text">This patient is already admitted to another bed!</span>
        </div>
      </div>

      <div>
        <label for="admit-bed-select" class="block text-xs font-bold text-[#182026] mb-1">Assign Vacant Bed *</label>
        <select id="admit-bed-select" required class="cp-input !text-xs">
          <option value="">-- Choose Vacant Bed --</option>
        </select>
      </div>

      <div>
        <label for="admit-doctor-select" class="block text-xs font-bold text-[#182026] mb-1">Attending Doctor</label>
        <select id="admit-doctor-select" class="cp-input !text-xs">
          <option value="">-- General Duty / Unassigned --</option>
        </select>
      </div>

      <div>
        <label for="admit-reason" class="block text-xs font-bold text-[#182026] mb-1">Reason for Admission / Diagnosis</label>
        <textarea id="admit-reason" rows="2" placeholder="e.g. Post-operative observation, continuous vitals monitoring..." class="cp-input !text-xs"></textarea>
      </div>

      <div class="pt-1">
        <button type="submit" id="btn-submit-admit" class="cp-btn cp-btn-primary w-full !min-h-[44px] !text-xs">
          <i class="fa-solid fa-check"></i>
          <span>Confirm Admission &amp; Allocate Bed</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: TRANSFER BED =================================== -->
<!-- ========================================================================= -->
<div id="modal-transfer-bed" class="hidden fixed inset-0 z-[175] flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="transfer-modal-title">
  <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-4 sm:p-6 relative my-auto shadow-2xl border border-[#E2D9CC]" onclick="event.stopPropagation()">
    <button type="button" onclick="closeTransferModal()" aria-label="Close transfer modal" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] w-11 h-11 md:w-10 md:h-10 rounded-full bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center">
      <i class="fa-solid fa-xmark text-sm font-bold"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pr-10">
      <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-arrows-turn-to-dots"></i>
      </div>
      <div>
        <h3 id="transfer-modal-title" class="font-extrabold text-[#182026] text-base">Transfer Inpatient</h3>
        <p class="text-xs text-[#5C6470] font-medium">Relocate patient to another vacant bed.</p>
      </div>
    </div>

    <form onsubmit="handleTransferBed(event)" class="space-y-3.5">
      <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
        <span class="text-[10px] uppercase font-bold text-[#5C6470] block">Current Bed &amp; Patient</span>
        <div class="text-xs font-extrabold text-[#182026] cp-num" id="transfer-current-label">Bed --</div>
        <input type="hidden" id="transfer-current-bed-val">
      </div>

      <div>
        <label for="transfer-new-bed-select" class="block text-xs font-bold text-[#182026] mb-1">Destination Vacant Bed *</label>
        <select id="transfer-new-bed-select" required class="cp-input !text-xs">
          <option value="">-- Choose New Bed --</option>
        </select>
      </div>

      <div>
        <label for="transfer-reason" class="block text-xs font-bold text-[#182026] mb-1">Reason for Transfer</label>
        <input type="text" id="transfer-reason" placeholder="e.g. Upgraded to ICU, Shifted to Ward..." class="cp-input !text-xs">
      </div>

      <div class="pt-1">
        <button type="submit" class="cp-btn cp-btn-ink w-full !min-h-[44px] !text-xs">
          <i class="fa-solid fa-arrow-right-arrow-left text-[#A7DFD2]"></i>
          <span>Complete Bed Relocation</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: DISCHARGE PATIENT ============================== -->
<!-- ========================================================================= -->
<div id="modal-discharge-patient" class="hidden fixed inset-0 z-[175] flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="discharge-modal-title">
  <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-4 sm:p-6 relative my-auto shadow-2xl border border-[#E2D9CC]" onclick="event.stopPropagation()">
    <button type="button" onclick="closeDischargeModal()" aria-label="Close discharge modal" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] w-11 h-11 md:w-10 md:h-10 rounded-full bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center">
      <i class="fa-solid fa-xmark text-sm font-bold"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pr-10">
      <div class="w-10 h-10 rounded-xl bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-person-walking-arrow-right"></i>
      </div>
      <div>
        <h3 id="discharge-modal-title" class="font-extrabold text-[#182026] text-base">Discharge Inpatient</h3>
        <p class="text-xs text-[#5C6470] font-medium">Free bed and archive inpatient monitoring records.</p>
      </div>
    </div>

    <form onsubmit="handleConfirmDischarge(event)" class="space-y-3.5">
      <div class="p-3.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5]">
        <div class="text-[10px] uppercase font-bold text-[#991B1B] block mb-0.5">Confirm Bed Discharge</div>
        <div class="text-sm font-extrabold text-[#182026] cp-phi-mask" id="discharge-patient-name">Patient Name</div>
        <div class="text-xs text-[#7F1D1D] mt-0.5 cp-mono cp-num font-bold" id="discharge-bed-num">Bed #--</div>
        <input type="hidden" id="discharge-bed-val">
        <input type="hidden" id="discharge-patient-id">
      </div>

      <div>
        <label for="discharge-notes" class="block text-xs font-bold text-[#182026] mb-1">Discharge Advice / Clinical Summary</label>
        <textarea id="discharge-notes" rows="2" class="cp-input !text-xs" placeholder="e.g. Patient recovered well. Discharged with home medication."></textarea>
      </div>

      <label class="flex items-center gap-2 text-xs font-bold text-[#182026] bg-[#FAF7F2] px-3 py-2 rounded-xl border border-[#E2D9CC] cursor-pointer">
        <input type="checkbox" id="discharge-auto-pdf" checked class="w-4 h-4 accent-[#0F6B58]">
        <span>Auto-download Discharge Summary PDF on discharge</span>
      </label>

      <div class="pt-1 flex items-center gap-2">
        <button type="button" onclick="closeDischargeModal()" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px] !text-xs">Cancel</button>
        <button type="submit" class="cp-btn cp-btn-danger flex-1 !min-h-[44px] !text-xs">
          <i class="fa-solid fa-check"></i>
          <span>Discharge &amp; Free</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: ADD NEW BED TO INVENTORY ======================= -->
<!-- ========================================================================= -->
<div id="modal-add-bed" class="hidden fixed inset-0 z-[170] flex items-center justify-center p-3 sm:p-4 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="add-bed-modal-title">
  <div class="bg-white rounded-2xl sm:rounded-3xl max-w-sm w-full p-4 sm:p-6 relative my-auto shadow-2xl border border-[#E2D9CC]" onclick="event.stopPropagation()">
    <button type="button" onclick="closeAddBedModal()" aria-label="Close add bed modal" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] w-11 h-11 md:w-10 md:h-10 rounded-full bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center">
      <i class="fa-solid fa-xmark text-sm font-bold"></i>
    </button>
    <div class="flex items-center gap-3 mb-4 pr-10">
      <div class="w-9 h-9 rounded-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-bed-pulse"></i>
      </div>
      <div>
        <h3 id="add-bed-modal-title" class="font-extrabold text-[#182026] text-base">Add New Bed</h3>
        <p class="text-[11px] text-[#5C6470] font-medium">Configure ward tier, floor and designation.</p>
      </div>
    </div>
    <form onsubmit="handleCreateBed(event)" class="space-y-3">
      <div>
        <label for="new-bed-type" class="block text-xs font-bold text-[#182026] mb-1">Ward Tier</label>
        <select id="new-bed-type" onchange="autoSuggestBedNumber()" class="cp-input !text-xs font-bold">
          <option value="ICU">ICU Critical Care Ward</option>
          <option value="HDU">HDU / Emergency Observation</option>
          <option value="OPD">General Ward / OPD Observation</option>
        </select>
      </div>
      <div>
        <label for="new-bed-number" class="block text-xs font-bold text-[#182026] mb-1">Bed Designation Number *</label>
        <input type="text" id="new-bed-number" required class="cp-input !text-xs cp-mono cp-num font-bold">
      </div>
      <div>
        <label for="new-bed-wing" class="block text-xs font-bold text-[#182026] mb-1">Wing / Floor Location</label>
        <input type="text" id="new-bed-wing" value="" placeholder="e.g. North Wing, 2nd Floor" class="cp-input !text-xs">
      </div>
      <button type="submit" class="cp-btn cp-btn-primary w-full !min-h-[44px] !text-xs">Add Bed to Inventory</button>
    </form>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: PATIENT CLINICAL DOSSIER ======================= -->
<!-- ========================================================================= -->
<div id="modal-patient-report" class="hidden fixed inset-0 z-[170] flex items-center justify-center p-2.5 sm:p-5 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="pop-patient-name">
  <div class="bg-white rounded-2xl sm:rounded-3xl max-w-4xl w-full shadow-2xl border border-[#E2D9CC] relative my-auto flex flex-col max-h-[94vh] overflow-hidden" onclick="event.stopPropagation()">
    <div class="p-3.5 sm:px-6 bg-white border-b border-[#E2D9CC] flex items-center justify-between shrink-0">
      <div class="flex items-center gap-2.5 min-w-0 pr-2">
        <span class="w-9 h-9 rounded-xl bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-sm font-bold border border-[#F2C9BE] shrink-0">
          <i class="fa-solid fa-file-medical"></i>
        </span>
        <div class="min-w-0">
          <h2 class="text-xs sm:text-sm font-extrabold text-[#182026] leading-none flex items-center gap-2 truncate">
            <span>Patient Inpatient Dossier</span>
            <span id="pop-header-mrn" class="cp-mono cp-num text-[11px] font-bold text-[#4B5563] bg-[#FAF7F2] border border-[#E2D9CC] px-2 py-0.5 rounded shrink-0">--</span>
          </h2>
          <p class="text-[11px] text-[#5C6470] mt-0.5 truncate">Clinical summary &amp; admission records</p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="if (currentViewingPatientId) triggerDischargeSummaryPdf(currentViewingPatientId)" class="cp-btn cp-btn-pine !min-h-[38px] !px-3 !text-xs" title="Download Discharge Summary PDF">
          <i class="fa-solid fa-file-signature text-xs"></i>
          <span class="hidden sm:inline">Discharge PDF</span>
        </button>
        <button type="button" onclick="if (currentViewingPatientId && typeof openInvoiceDrawer === 'function') openInvoiceDrawer({ patient_id: currentViewingPatientId, invoice_type: 'ipd_discharge' })" class="cp-btn cp-btn-secondary !min-h-[38px] !px-2.5 !text-xs" title="Billing &amp; Final Invoice">
          <i class="fa-solid fa-file-invoice-dollar text-xs text-[#0F6B58]"></i>
          <span class="hidden sm:inline">Bill</span>
        </button>
        <button type="button" onclick="if (currentViewingPatientId && typeof showPatientQRCode === 'function') showPatientQRCode(currentViewingPatientId)" class="cp-btn cp-btn-secondary !min-h-[38px] !px-2.5 !text-xs" title="Patient QR Card">
          <i class="fa-solid fa-qrcode text-xs text-[#A8432A]"></i>
        </button>
        <a id="pop-btn-open-full" href="#" target="_blank" class="cp-btn cp-btn-secondary !min-h-[38px] !px-3 !text-xs">
          <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
          <span class="hidden sm:inline">Profile</span>
        </a>
        <button type="button" onclick="closePatientReportModal()" aria-label="Close patient dossier" class="cp-btn cp-btn-secondary !w-10 !h-10 !min-h-[40px] !p-0">
          <i class="fa-solid fa-xmark text-sm font-bold"></i>
        </button>
      </div>
    </div>

    <div class="overflow-y-auto custom-scrollbar flex-1 p-3.5 sm:p-6 space-y-4 bg-[#FAF7F2]">
      <div class="bg-white rounded-2xl p-3.5 sm:p-5 border border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3">
          <div id="pop-avatar" class="w-12 h-12 rounded-xl bg-[#182026] text-white flex items-center justify-center text-lg font-extrabold shrink-0">
            PT
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-1.5 mb-0.5">
              <span id="pop-bed-text" class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] cp-mono cp-num">Bed #--</span>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Active Stay</span>
            </div>
            <h1 id="pop-patient-name" class="text-base sm:text-lg font-extrabold text-[#182026] truncate cp-phi-mask">Patient Name</h1>
            <div class="text-[11px] sm:text-xs text-[#5C6470] font-medium mt-0.5 truncate">
              Phone: <strong id="pop-phone" class="text-[#182026] cp-mono cp-num">--</strong> &bull; Emergency: <strong id="pop-emergency" class="text-[#182026] cp-num">--</strong>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-3 bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC] text-center text-xs self-start sm:self-auto">
          <div>
            <span class="text-[10px] uppercase tracking-wider text-[#5C6470] font-bold block">Age / Gender</span>
            <span id="pop-age-gender" class="font-extrabold text-[#182026] cp-num">--</span>
          </div>
          <div class="border-l border-[#E2D9CC] pl-3">
            <span class="text-[10px] uppercase tracking-wider text-[#A8432A] font-bold block">Blood</span>
            <span id="pop-blood" class="font-extrabold text-[#A8432A] cp-mono">--</span>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-[#E2D9CC] p-1 flex gap-1 text-xs font-bold touch-scroll">
        <button type="button" onclick="switchPopupTab('observations')" id="poptab-btn-observations" class="poptab shrink-0 sm:flex-1 py-2 px-3 rounded-lg text-white bg-[#182026] flex items-center justify-center gap-1.5 transition min-h-[40px]">
          <i class="fa-solid fa-camera"></i>
          <span>Monitor Logs (<span id="pop-obs-count" class="cp-num">0</span>)</span>
        </button>
        <button type="button" onclick="switchPopupTab('consultations')" id="poptab-btn-consultations" class="poptab shrink-0 sm:flex-1 py-2 px-3 rounded-lg text-[#4B5563] hover:bg-[#FAF7F2] flex items-center justify-center gap-1.5 transition min-h-[40px]">
          <i class="fa-solid fa-stethoscope"></i>
          <span>Prescriptions &amp; Notes</span>
        </button>
        <button type="button" onclick="switchPopupTab('files')" id="poptab-btn-files" class="poptab shrink-0 sm:flex-1 py-2 px-3 rounded-lg text-[#4B5563] hover:bg-[#FAF7F2] flex items-center justify-center gap-1.5 transition min-h-[40px]">
          <i class="fa-solid fa-file-waveform"></i>
          <span>Reports &amp; Scans (<span id="pop-files-count" class="cp-num">0</span>)</span>
        </button>
      </div>

      <div id="poptab-content-observations" class="poptab-view space-y-3">
        <div id="pop-obs-container" class="space-y-3"></div>
      </div>

      <div id="poptab-content-consultations" class="poptab-view hidden space-y-3">
        <div id="pop-consultations-list" class="space-y-3"></div>
      </div>

      <div id="poptab-content-files" class="poptab-view hidden space-y-3">
        <div id="pop-files-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3"></div>
      </div>
    </div>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: HOURLY OBSERVATION TIMELINE HISTORY ============ -->
<!-- ========================================================================= -->
<div id="modal-obs-history" class="hidden fixed inset-0 z-[170] flex items-center justify-center p-3 sm:p-5 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="hist-title">
  <div class="bg-white rounded-2xl sm:rounded-3xl max-w-3xl w-full p-4 sm:p-6 relative my-auto shadow-2xl border border-[#E2D9CC] max-h-[92vh] flex flex-col overflow-hidden" onclick="event.stopPropagation()">
    <div class="flex items-center justify-between pb-3.5 border-b border-[#E2D9CC] shrink-0 gap-2">
      <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] text-[#A8432A] flex items-center justify-center text-base border border-[#F2C9BE] shrink-0">
          <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
        <div class="min-w-0">
          <h3 class="font-extrabold text-[#182026] text-sm sm:text-base truncate" id="hist-title">Hourly Machine Monitor History</h3>
          <p class="text-xs text-[#5C6470] font-medium truncate" id="hist-subtitle">Patient Bed Timeline &amp; Snapshots</p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="openObsFromHistory()" class="cp-btn cp-btn-primary !min-h-[38px] !px-3 !text-xs">
          <i class="fa-solid fa-camera"></i>
          <span>+ Log Snapshot</span>
        </button>
        <button type="button" onclick="closeObsHistoryModal()" aria-label="Close observation history" class="cp-btn cp-btn-secondary !w-10 !h-10 !min-h-[40px] !p-0">
          <i class="fa-solid fa-xmark text-sm font-bold"></i>
        </button>
      </div>
    </div>

    <div id="hist-observations-list" class="overflow-y-auto custom-scrollbar flex-1 py-4 space-y-3.5"></div>
  </div>
</div>

<!-- ========================================================================= -->
<!-- ================= MODAL: UNIVERSAL IMAGE PREVIEW LIGHTBOX =============== -->
<!-- ========================================================================= -->
<div id="modal-image-preview" class="hidden fixed inset-0 z-[200] flex items-center justify-center p-2.5 sm:p-4 bg-[#0F1418]/90" onclick="closeImagePreview()" role="dialog" aria-modal="true" aria-labelledby="image-preview-title">
  <div class="relative w-full max-w-5xl max-h-[96vh] sm:max-h-[94vh] bg-white rounded-2xl overflow-hidden shadow-2xl p-2.5 sm:p-4 flex flex-col items-center justify-between border border-[#E2D9CC]" onclick="event.stopPropagation()">
    <div class="w-full flex items-center justify-between pb-2.5 mb-2.5 border-b border-[#E2D9CC] shrink-0 px-1 sm:px-2">
      <div class="min-w-0 pr-2">
        <h4 id="image-preview-title" class="text-xs sm:text-sm font-extrabold text-[#182026] truncate">Preview Document</h4>
        <p id="image-preview-sub" class="text-[10px] sm:text-[11px] text-[#5C6470] cp-mono mt-0.5 truncate">Patient Inpatient Record</p>
      </div>
      <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <a id="image-preview-download-btn" href="#" target="_blank" download class="cp-btn cp-btn-secondary !min-h-[38px] !px-3 !text-xs" title="Open Full in New Window">
          <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
          <span class="hidden sm:inline">Open Full</span>
        </a>
        <button type="button" onclick="closeImagePreview()" aria-label="Close image preview" class="cp-btn cp-btn-secondary !w-10 !h-10 !min-h-[40px] !p-0">
          <i class="fa-solid fa-xmark text-sm font-bold"></i>
        </button>
      </div>
    </div>

    <div class="w-full flex-1 flex items-center justify-center overflow-auto rounded-xl bg-[#0F1418] max-h-[80vh] min-h-[220px] p-1 sm:p-2">
      <img id="image-preview-element" src="" class="max-w-full max-h-[78vh] object-contain rounded-lg transition duration-150" alt="Monitor Preview">
      <iframe id="image-preview-iframe" src="" class="hidden w-full h-[78vh] rounded-lg border-none"></iframe>
    </div>
  </div>
</div>

<!-- ================= JAVASCRIPT ENGINE ================= -->
<script>
  let allBeds = [];
  let currentFilteredBeds = [];
  let currentSliderIndex = 0;
  let allPatients = [];
  let allDoctors = [];
  let currentFilterWard = 'all';
  let displayMode = 'grid'; // Ward-tiered grid by default on CarePulse OS
  let autoRefreshTimer = null;
  let stagedObsImages = [];
  let currentObsTargetBed = null;
  let currentViewingPatientId = null;
  let currentHistoryContext = null;
  let currentDrawerBedNumber = null;
  let isNightIcuMode = false;
  let hasAnimatedInitialMount = false;

  const expandedBeds = new Set();
  const bedImageIndexes = {};

  window.addEventListener('DOMContentLoaded', () => {
    restoreIcuNightMode();
    fetchBeds(false, true);
    loadDirectoryPatients();
    loadHospitalDoctors();
    startAutoRefreshEngine();
    setupSliderTouchGestures();
  });

  // =========================================================================
  // ================= 2 AM LOW-GLARE ICU NIGHT MODE =========================
  // =========================================================================
  function restoreIcuNightMode() {
    try {
      const saved = localStorage.getItem('cp_icu_night_mode') === '1';
      applyIcuNightMode(saved);
    } catch (e) {}
  }

  function applyIcuNightMode(enabled) {
    isNightIcuMode = Boolean(enabled);
    const workspace = document.getElementById('beds-ward-workspace');
    const drawer = document.getElementById('bed-detail-drawer');
    const btn = document.getElementById('btn-icu-night-toggle');
    const icon = document.getElementById('icu-night-icon');
    const label = document.getElementById('icu-night-label');

    [workspace, drawer].forEach(el => {
      if (!el) return;
      if (isNightIcuMode) el.setAttribute('data-icu-theme', 'night');
      else el.removeAttribute('data-icu-theme');
    });

    if (btn) {
      btn.setAttribute('aria-pressed', isNightIcuMode ? 'true' : 'false');
      if (isNightIcuMode) {
        btn.className = 'cp-btn cp-btn-ink !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs';
      } else {
        btn.className = 'cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs';
      }
    }
    if (icon) {
      icon.className = isNightIcuMode ? 'fa-solid fa-sun text-[#FCD34D]' : 'fa-solid fa-moon text-[#182026]';
    }
    if (label) {
      label.textContent = isNightIcuMode ? 'Daylight Mode' : '2 AM Night';
    }
  }

  function toggleIcuNightMode() {
    const next = !isNightIcuMode;
    try {
      localStorage.setItem('cp_icu_night_mode', next ? '1' : '0');
    } catch (e) {}
    applyIcuNightMode(next);
    if (typeof showToast === 'function') {
      showToast(
        next ? '2 AM Night ICU Mode' : 'Daylight Ward Mode',
        next ? 'Low-glare dark ICU monitoring polarity enabled.' : 'Restored warm sandstone clinical daylight surfaces.',
        'success'
      );
    }
  }

  // =========================================================================
  // ================= MOBILE PROGRESSIVE TOGGLES ============================
  // =========================================================================
  function toggleMobileCensusSummary() {
    const grid = document.getElementById('ward-census-grid');
    const btn = document.getElementById('btn-mobile-census-toggle');
    const txt = document.getElementById('mobile-census-toggle-text');
    const chev = document.getElementById('mobile-census-chevron');
    if (!grid || !btn) return;
    const isHidden = grid.classList.contains('hidden');
    grid.classList.toggle('hidden', !isHidden);
    grid.classList.toggle('grid', isHidden);
    btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    if (txt) txt.textContent = isHidden ? 'Hide Metrics' : 'Show All Metrics';
    if (chev) chev.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
  }

  function toggleMobileFiltersPanel() {
    const panel = document.getElementById('mobile-filters-panel');
    const btn = document.getElementById('btn-mobile-filters-toggle');
    if (!panel || !btn) return;
    const isHidden = panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !isHidden);
    panel.classList.toggle('flex', isHidden);
    btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
  }

  // =========================================================================
  // ================= WARD TIER & IEC 60601-1-8 CLASSIFIERS =================
  // =========================================================================
  function classifyWardTier(bed) {
    const type = String(bed.type || '').toLowerCase().trim();
    const wing = String(bed.wing || '').toLowerCase();
    const num = String(bed.bed_number || '').toLowerCase();

    if (type.includes('icu') || type.includes('critical') || type.includes('nicu') || type.includes('picu') || num.startsWith('icu')) {
      return 'ICU';
    }
    if (type.includes('hdu') || type.includes('emerg') || type === 'er' || type.includes('trauma') || type.includes('step') ||
        wing.includes('hdu') || wing.includes('emergency') || num.startsWith('hdu') || num.startsWith('er-')) {
      return 'HDU';
    }
    return 'GENERAL';
  }

  function formatWardTierLabel(tier) {
    if (tier === 'ICU') return 'ICU Critical Care';
    if (tier === 'HDU') return 'HDU / Emergency';
    return 'General Ward';
  }

  function parseNumericVital(raw) {
    if (raw === null || raw === undefined) return null;
    const m = String(raw).match(/-?\d+(\.\d+)?/);
    return m ? parseFloat(m[0]) : null;
  }

  function parseBpParts(raw) {
    if (!raw) return null;
    const m = String(raw).match(/(\d{2,3})\s*\/\s*(\d{2,3})/);
    if (!m) return null;
    return { sys: parseInt(m[1], 10), dia: parseInt(m[2], 10) };
  }

  function evaluateBedClinicalState(bed) {
    const status = String(bed.status || 'Available').trim();
    const stLower = status.toLowerCase();

    if (stLower === 'available') {
      return {
        level: 'available',
        badgeText: 'Available',
        reasons: [],
        vitalsFlags: {}
      };
    }

    if (stLower !== 'occupied') {
      return {
        level: 'caution',
        badgeText: status || 'Maintenance',
        reasons: [`Status: ${status}`],
        vitalsFlags: {}
      };
    }

    const obs = bed.latest_observation || null;
    const criticalReasons = [];
    const cautionReasons = [];
    const vitalsFlags = {};

    // Explicit alarm flags if supplied by backend/notes
    if (bed.alarm_active === true || bed.alarm_active === 1 || bed.is_critical === true) {
      criticalReasons.push('Active Bedside Alarm');
    }

    if (obs) {
      const spo2 = parseNumericVital(obs.vital_spo2);
      if (spo2 !== null) {
        if (spo2 < 90) {
          criticalReasons.push(`SpO2 ${spo2}% (<90%)`);
          vitalsFlags.spo2 = 'critical';
        } else if (spo2 <= 93) {
          cautionReasons.push(`SpO2 ${spo2}% (Low)`);
          vitalsFlags.spo2 = 'caution';
        } else {
          vitalsFlags.spo2 = 'normal';
        }
      }

      const pulse = parseNumericVital(obs.vital_pulse);
      if (pulse !== null) {
        if (pulse < 45 || pulse > 130) {
          criticalReasons.push(`HR ${pulse} bpm`);
          vitalsFlags.pulse = 'critical';
        } else if (pulse < 55 || pulse > 110) {
          cautionReasons.push(`HR ${pulse} bpm`);
          vitalsFlags.pulse = 'caution';
        } else {
          vitalsFlags.pulse = 'normal';
        }
      }

      const bp = parseBpParts(obs.vital_bp);
      if (bp) {
        if (bp.sys < 85 || bp.sys >= 180 || bp.dia >= 115) {
          criticalReasons.push(`BP ${bp.sys}/${bp.dia} mmHg`);
          vitalsFlags.bp = 'critical';
        } else if (bp.sys <= 94 || bp.sys >= 150 || bp.dia >= 95) {
          cautionReasons.push(`BP ${bp.sys}/${bp.dia} mmHg`);
          vitalsFlags.bp = 'caution';
        } else {
          vitalsFlags.bp = 'normal';
        }
      }

      const temp = parseNumericVital(obs.vital_temp);
      if (temp !== null) {
        if (temp > 45) {
          // Fahrenheit
          if (temp >= 103.0 || temp <= 95.0) {
            criticalReasons.push(`Temp ${temp} F`);
            vitalsFlags.temp = 'critical';
          } else if (temp >= 100.4 || temp <= 96.4) {
            cautionReasons.push(`Temp ${temp} F`);
            vitalsFlags.temp = 'caution';
          } else {
            vitalsFlags.temp = 'normal';
          }
        } else {
          // Celsius
          if (temp >= 39.4 || temp <= 35.0) {
            criticalReasons.push(`Temp ${temp} C`);
            vitalsFlags.temp = 'critical';
          } else if (temp >= 38.0 || temp <= 35.8) {
            cautionReasons.push(`Temp ${temp} C`);
            vitalsFlags.temp = 'caution';
          } else {
            vitalsFlags.temp = 'normal';
          }
        }
      }

      const resp = parseNumericVital(obs.vital_resp);
      if (resp !== null) {
        if (resp < 9 || resp > 28) {
          criticalReasons.push(`RR ${resp}/min`);
          vitalsFlags.resp = 'critical';
        } else if (resp < 12 || resp > 22) {
          cautionReasons.push(`RR ${resp}/min`);
          vitalsFlags.resp = 'caution';
        } else {
          vitalsFlags.resp = 'normal';
        }
      }

      const noteStr = String(obs.notes || '').toLowerCase();
      if (noteStr.includes('[alarm]') || noteStr.includes('code blue') || noteStr.includes('critical distress')) {
        criticalReasons.push('Critical Note Flag');
      }
    }

    if (criticalReasons.length > 0) {
      return {
        level: 'critical',
        badgeText: 'CRITICAL ALARM',
        reasons: criticalReasons,
        vitalsFlags
      };
    }

    if (cautionReasons.length > 0) {
      return {
        level: 'caution',
        badgeText: 'Caution Vitals',
        reasons: cautionReasons,
        vitalsFlags
      };
    }

    return {
      level: 'occupied',
      badgeText: 'Occupied',
      reasons: [],
      vitalsFlags
    };
  }

  function formatVitalUnits(obs, vitalsFlags = {}) {
    const bpVal = obs && obs.vital_bp ? `${escapeHtml(obs.vital_bp)}` : '--';
    const hrVal = obs && obs.vital_pulse ? `${escapeHtml(String(obs.vital_pulse).replace(/\s*bpm/i, ''))}` : '--';
    const spo2Val = obs && obs.vital_spo2 ? `${escapeHtml(String(obs.vital_spo2).replace(/%/g, ''))}` : '--';
    const tempVal = obs && obs.vital_temp ? `${escapeHtml(String(obs.vital_temp).replace(/°?[FC]/gi, ''))}` : '--';
    const respVal = obs && obs.vital_resp ? `${escapeHtml(String(obs.vital_resp).replace(/\/min/gi, ''))}` : '--';

    function cellClass(flag) {
      if (flag === 'critical') return 'bg-[#FEE2E2] border-[#FCA5A5] text-[#C81E1E]';
      if (flag === 'caution') return 'bg-[#FEF3C7] border-[#FCD34D] text-[#78350F]';
      return 'icu-subtle bg-[#FAF7F2] border-[#E2D9CC] icu-ink text-[#182026]';
    }

    return {
      bp: { val: bpVal, unit: bpVal === '--' ? '' : 'mmHg', cls: cellClass(vitalsFlags.bp) },
      hr: { val: hrVal, unit: hrVal === '--' ? '' : 'bpm', cls: cellClass(vitalsFlags.pulse) },
      spo2: { val: spo2Val, unit: spo2Val === '--' ? '' : '%', cls: cellClass(vitalsFlags.spo2) },
      temp: { val: tempVal, unit: tempVal === '--' ? '' : 'F', cls: cellClass(vitalsFlags.temp) },
      resp: { val: respVal, unit: respVal === '--' ? '' : '/min', cls: cellClass(vitalsFlags.resp) }
    };
  }

  function formatDoctorName(name) {
    if (!name) return 'General Duty';
    const clean = String(name).trim().replace(/^(Dr\.?\s*)+/i, '');
    return clean ? 'Dr. ' + clean : 'General Duty';
  }

  function getPatientInitials(name) {
    const clean = String(name || '').replace(/^(Dr\.?|Mr\.?|Mrs\.?|Ms\.?)\s+/i, '').trim();
    if (!clean) return 'PT';
    const parts = clean.split(/\s+/);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return clean.slice(0, 2).toUpperCase();
  }

  // =========================================================================
  // ================= AUTO-REFRESH & INLINE DATA FETCHING ===================
  // =========================================================================
  function startAutoRefreshEngine() {
    if (autoRefreshTimer) clearInterval(autoRefreshTimer);
    autoRefreshTimer = setInterval(() => {
      if (!isAnyModalOpen() && !window.isPickingFile && !isBedDrawerOpen()) {
        silentFetchBeds();
      }
    }, 10000);
  }

  function isBedDrawerOpen() {
    const dr = document.getElementById('bed-detail-drawer');
    return dr && !dr.classList.contains('hidden');
  }

  function isAnyModalOpen() {
    const modals = [
      'modal-add-observation',
      'modal-obs-history',
      'modal-admit-patient',
      'modal-transfer-bed',
      'modal-discharge-patient',
      'modal-add-bed',
      'modal-patient-report',
      'modal-image-preview'
    ];
    return modals.some(id => {
      const el = document.getElementById(id);
      return el && !el.classList.contains('hidden');
    });
  }

  async function silentFetchBeds() {
    try {
      const res = await fetch('api/beds.php?action=get_all');
      const data = await res.json();
      if (data.status === 'success') {
        allBeds = data.beds || [];
        updateHeaderStats(allBeds);
        applyFilters(true);
      }
    } catch (e) {
      console.warn('Silent sync notice:', e);
    }
  }

  async function fetchBeds(showSpinner = false, isInitial = false) {
    const skelEl = document.getElementById('beds-loading-skeleton');
    const gridCont = document.getElementById('bed-card-grid-container');

    if ((isInitial || showSpinner) && window.HospitalPreloader) {
      if (isInitial && skelEl) {
        if (gridCont) gridCont.classList.add('hidden');
        HospitalPreloader.renderSkeleton('beds-loading-skeleton', 'beds', 6);
      }
      HospitalPreloader.show({
        title: showSpinner ? 'Syncing Ward Telemetry' : 'Inpatient Bed Stations',
        subtitle: 'Loading ICU, HDU/Emergency & General Ward monitors...',
        onRetry: () => fetchBeds(false, true)
      });
    }

    try {
      const res = await fetch('api/beds.php?action=get_all');
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const data = await res.json();
      if (data.status === 'success') {
        allBeds = data.beds || [];
        if (skelEl) {
          skelEl.innerHTML = '';
          if (window.HospitalPreloader && typeof HospitalPreloader.clearSkeleton === 'function') {
            HospitalPreloader.clearSkeleton('beds-loading-skeleton');
          }
        }
        if (gridCont) gridCont.classList.remove('hidden');

        updateHeaderStats(allBeds);
        applyFilters(!isInitial);

        if (currentDrawerBedNumber && isBedDrawerOpen()) {
          renderDrawerContentForBed(currentDrawerBedNumber, false);
        }

        if (window.HospitalPreloader) {
          HospitalPreloader.setSuccess(`Synced ${allBeds.length} ward bed stations & bedside telemetry.`);
        }

        if (!hasAnimatedInitialMount && window.CarePulseMotion) {
          hasAnimatedInitialMount = true;
          CarePulseMotion.staggerEnter('.cp-bed-enter', { y: 12, duration: 0.24, stagger: 0.04 });
        }
      } else {
        throw new Error(data.message || 'Failed to fetch bed stations');
      }
    } catch (e) {
      console.error(e);
      if (skelEl) skelEl.innerHTML = '';
      if (gridCont) gridCont.classList.remove('hidden');
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Unable to Sync Bed Stations',
          message: 'Could not synchronize ward occupancy and bedside telemetry. Existing cards stay usable.',
          detail: e.message || 'Network connection failed',
          onRetry: () => fetchBeds(false, true)
        });
      }
    }
  }

  // =========================================================================
  // ================= HEADER & CENSUS STATS UPDATE ==========================
  // =========================================================================
  function updateHeaderStats(beds) {
    const total = beds.length;
    const occupied = beds.filter(b => b.status === 'Occupied').length;
    const avail = beds.filter(b => b.status === 'Available').length;
    let cautionCount = 0;
    let alarmCount = 0;
    let icuTotal = 0;
    let icuOccupied = 0;

    beds.forEach(b => {
      const tier = classifyWardTier(b);
      if (tier === 'ICU') {
        icuTotal++;
        if (b.status === 'Occupied') icuOccupied++;
      }
      const st = evaluateBedClinicalState(b);
      if (st.level === 'critical') alarmCount++;
      else if (st.level === 'caution') cautionCount++;
    });

    const el = document.getElementById('header-bed-count-text');
    if (el) el.textContent = `${occupied} Occ \u2022 ${avail} Avail`;

    const alarmPill = document.getElementById('header-alarm-pill');
    const alarmTxt = document.getElementById('header-alarm-text');
    if (alarmPill && alarmTxt) {
      if (alarmCount > 0) {
        alarmPill.classList.remove('hidden');
        alarmTxt.textContent = `${alarmCount} Critical ${alarmCount === 1 ? 'Alarm' : 'Alarms'}`;
      } else {
        alarmPill.classList.add('hidden');
      }
    }

    const setVal = (id, v) => {
      const node = document.getElementById(id);
      if (node) node.textContent = v;
    };
    setVal('census-total', total);
    setVal('census-available', avail);
    setVal('census-occupied', occupied);
    setVal('census-icu', `${icuOccupied}/${icuTotal}`);
    setVal('census-caution', cautionCount);
    setVal('census-alarms', alarmCount);

    const alarmCard = document.getElementById('census-alarms-card');
    const alarmLbl = document.getElementById('census-alarms-label');
    const alarmNum = document.getElementById('census-alarms');
    const alarmIco = document.getElementById('census-alarms-icon-box');
    if (alarmCard && alarmLbl && alarmNum && alarmIco) {
      if (alarmCount > 0) {
        alarmCard.classList.add('cp-bed-critical');
        alarmLbl.className = 'text-[11px] font-extrabold text-[#C81E1E]';
        alarmNum.className = 'text-xl font-extrabold text-[#C81E1E] cp-num cp-mono mt-0.5';
        alarmIco.className = 'w-8 h-8 rounded-lg bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-xs';
      } else {
        alarmCard.classList.remove('cp-bed-critical');
        alarmLbl.className = 'text-[11px] font-bold text-[#5C6470]';
        alarmNum.className = 'text-xl font-extrabold text-[#182026] cp-num cp-mono mt-0.5';
        alarmIco.className = 'w-8 h-8 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-xs';
      }
    }
  }

  // =========================================================================
  // ================= FILTER, SEARCH & VIEW MODE SWITCHING ==================
  // =========================================================================
  function applyFilters(silent = false) {
    const searchEl = document.getElementById('bed-search-input');
    const query = searchEl ? searchEl.value.trim().toLowerCase() : '';
    const clearBtn = document.getElementById('btn-clear-search');
    if (clearBtn) clearBtn.classList.toggle('hidden', query.length === 0);

    const docFilter = document.getElementById('filter-doctor-select')?.value || 'all';

    currentFilteredBeds = allBeds.filter(b => {
      if (currentFilterWard !== 'all') {
        const tier = classifyWardTier(b);
        if (currentFilterWard === 'ICU' && tier !== 'ICU') return false;
        if (currentFilterWard === 'HDU' && tier !== 'HDU') return false;
        if (currentFilterWard === 'OPD' && tier !== 'GENERAL') return false;
      }

      if (docFilter !== 'all') {
        const docMatches = (b.doctor_id && String(b.doctor_id) === String(docFilter)) ||
                           (b.doctor_name && b.doctor_name.toLowerCase().includes(docFilter.toLowerCase()));
        if (!docMatches) return false;
      }

      if (query) {
        const pName = ((b.name || '') + ' ' + (b.surname || '')).toLowerCase();
        const mrn = (b.patient_id || '').toLowerCase();
        const bedNum = (b.bed_number || '').toLowerCase();
        const phone = (b.phone || '').toLowerCase();
        const wing = (b.wing || '').toLowerCase();
        return pName.includes(query) || mrn.includes(query) || bedNum.includes(query) || phone.includes(query) || wing.includes(query);
      }
      return true;
    });

    renderAllBedsGrid(currentFilteredBeds);
    renderOccupiedSlider();
    renderBedsTableView(currentFilteredBeds);
  }

  function clearBedSearch() {
    const el = document.getElementById('bed-search-input');
    if (el) el.value = '';
    applyFilters();
  }

  function setWardFilter(ward) {
    currentFilterWard = ward;
    const map = { all: 'filter-ward-all', ICU: 'filter-ward-icu', HDU: 'filter-ward-hdu', OPD: 'filter-ward-opd' };
    Object.keys(map).forEach(key => {
      const btn = document.getElementById(map[key]);
      if (!btn) return;
      const active = key.toLowerCase() === ward.toLowerCase();
      btn.className = active
        ? 'min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg bg-[#182026] text-white font-bold transition'
        : 'min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg text-[#4B5563] hover:text-[#182026] font-bold transition';
    });
    applyFilters();
  }

  function setBedDisplayMode(mode) {
    displayMode = mode;
    ['grid', 'slider', 'table'].forEach(m => {
      const btn = document.getElementById(`btn-bed-view-${m}`);
      const cont = document.getElementById(`bed-container-${m}`);
      const isActive = m === mode;
      if (btn) {
        btn.className = isActive
          ? 'flex-1 sm:flex-initial min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg bg-[#182026] text-white font-bold flex items-center justify-center gap-1.5 transition'
          : 'flex-1 sm:flex-initial min-h-[44px] md:min-h-[36px] px-3 py-1 rounded-lg text-[#4B5563] hover:text-[#182026] font-bold flex items-center justify-center gap-1.5 transition';
      }
      if (cont) {
        cont.classList.toggle('hidden', !isActive);
      }
    });

    if (mode === 'slider') renderOccupiedSlider();
    else if (mode === 'table') renderBedsTableView(currentFilteredBeds);
  }

  // =========================================================================
  // ================= 1. WARD-TIERED GRID VIEW ==============================
  // =========================================================================
  function renderAllBedsGrid(beds) {
    const container = document.getElementById('bed-card-grid-container');
    if (!container) return;

    const matchCountEl = document.getElementById('grid-match-count');
    if (matchCountEl) matchCountEl.textContent = `${beds.length} Total Bed ${beds.length === 1 ? 'Station' : 'Stations'}`;

    const groups = {
      ICU: [],
      HDU: [],
      GENERAL: []
    };
    beds.forEach(bed => {
      groups[classifyWardTier(bed)].push(bed);
    });

    const tierConfigs = [
      {
        key: 'ICU',
        title: 'ICU Critical Care',
        subtitle: 'Continuous bedside monitor & ventilator observation tier',
        icon: 'fa-solid fa-heart-pulse',
        badgeCls: 'bg-[#182026] text-white',
        addType: 'ICU'
      },
      {
        key: 'HDU',
        title: 'HDU / Emergency',
        subtitle: 'High-dependency step-down, trauma & acute emergency bay',
        icon: 'fa-solid fa-kit-medical',
        badgeCls: 'bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]',
        addType: 'HDU'
      },
      {
        key: 'GENERAL',
        title: 'General Ward',
        subtitle: 'Inpatient recovery & OPD observation ward beds',
        icon: 'fa-solid fa-bed',
        badgeCls: 'bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]',
        addType: 'OPD'
      }
    ];

    const visibleTiers = tierConfigs.filter(cfg => {
      if (currentFilterWard === 'ICU') return cfg.key === 'ICU';
      if (currentFilterWard === 'HDU') return cfg.key === 'HDU';
      if (currentFilterWard === 'OPD') return cfg.key === 'GENERAL';
      return true;
    });

    if (beds.length === 0 && currentFilterWard !== 'all') {
      container.innerHTML = `
        <div class="cp-card p-10 text-center text-xs icu-muted text-[#5C6470] border-dashed">
          No beds found matching your filters in this ward tier.
        </div>
      `;
      return;
    }

    container.innerHTML = visibleTiers.map(cfg => {
      const list = groups[cfg.key];
      const occCount = list.filter(b => b.status === 'Occupied').length;
      const availCount = list.filter(b => b.status === 'Available').length;
      const tierAlarms = list.filter(b => evaluateBedClinicalState(b).level === 'critical').length;

      return `
        <section class="space-y-3" aria-label="${escapeHtml(cfg.title)}">
          <div class="icu-tier-bar bg-white border border-[#E2D9CC] rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-3 min-w-0">
              <span class="w-9 h-9 rounded-xl ${cfg.badgeCls} flex items-center justify-center text-sm shrink-0">
                <i class="${cfg.icon}"></i>
              </span>
              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <h2 class="text-sm font-extrabold icu-ink text-[#182026] tracking-tight">${escapeHtml(cfg.title)}</h2>
                  <span class="cp-pill cp-pill-neutral bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-[11px] cp-num cp-mono">
                    ${occCount}/${list.length} Occ &bull; ${availCount} Avail
                  </span>
                  ${tierAlarms > 0 ? `
                    <span class="cp-pill bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] text-[10px] cp-num">
                      <span class="w-1.5 h-1.5 rounded-full bg-[#C81E1E] animate-pulse"></span>
                      <span>${tierAlarms} Alarm${tierAlarms > 1 ? 's' : ''}</span>
                    </span>
                  ` : ''}
                </div>
                <p class="text-[11px] icu-muted text-[#5C6470] font-medium sm:truncate">${escapeHtml(cfg.subtitle)}</p>
              </div>
            </div>

            <button
              type="button"
              onclick="openAddBedModal('${cfg.addType}')"
              class="cp-btn cp-btn-secondary min-h-[44px] md:!min-h-[36px] !px-3 !text-xs shrink-0"
            >
              <i class="fa-solid fa-plus text-[#A8432A]"></i>
              <span>Add ${cfg.key === 'GENERAL' ? 'Ward' : cfg.key} Bed</span>
            </button>
          </div>

          ${list.length > 0 ? `
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
              ${list.map(bed => renderGridBedCardHtml(bed)).join('')}
            </div>
          ` : `
            <div class="cp-card p-5 border-dashed flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
              <div class="icu-muted text-[#5C6470] font-medium">
                No beds assigned to <strong>${escapeHtml(cfg.title)}</strong> matching current search.
              </div>
              <button type="button" onclick="openAddBedModal('${cfg.addType}')" class="cp-btn cp-btn-secondary min-h-[44px] md:!min-h-[38px] !px-3.5 !text-xs">
                <i class="fa-solid fa-plus text-[#A8432A]"></i>
                <span>Configure ${escapeHtml(cfg.title)} Bed</span>
              </button>
            </div>
          `}
        </section>
      `;
    }).join('');

    beds.forEach(bed => {
      if (bed.status === 'Occupied') {
        setupImageBoxSwipe(bed.bed_number);
      }
    });
  }

  function renderGridBedCardHtml(bed) {
    const st = evaluateBedClinicalState(bed);
    const tier = classifyWardTier(bed);
    const bedEsc = escJs(bed.bed_number);

    if (st.level === 'available') {
      return `
        <article class="cp-card cp-bed-enter p-4 flex flex-col justify-between gap-3 border-t-4 border-t-[#0F6B58]">
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#E2D9CC] icu-border">
              <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-lg bg-[#182026] text-white cp-mono cp-num font-extrabold text-xs">
                  ${escapeHtml(bed.bed_number)}
                </span>
                <span class="text-[11px] font-bold icu-muted text-[#5C6470]">${escapeHtml(formatWardTierLabel(tier))}</span>
              </div>
              <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">
                <i class="fa-solid fa-circle-check text-[9px]"></i>
                <span>Available</span>
              </span>
            </div>

            <div class="icu-subtle rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] p-3.5 text-center space-y-1">
              <i class="fa-solid fa-bed text-xl text-[#0F6B58]"></i>
              <div class="text-xs font-extrabold icu-ink text-[#182026]">Sanitized &amp; Ready</div>
              <p class="text-[11px] icu-muted text-[#5C6470]">${escapeHtml(bed.wing || 'Ready for inpatient admission')}</p>
            </div>
          </div>

          <div class="grid grid-cols-3 gap-2 pt-1">
            <button type="button" onclick="openQuickAdmitModal('${bedEsc}')" class="col-span-2 cp-btn cp-btn-pine !min-h-[44px] !text-xs">
              <i class="fa-solid fa-user-plus text-xs"></i>
              <span>Admit Patient</span>
            </button>
            <button type="button" onclick="openBedDetailDrawer('${bedEsc}')" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
              <i class="fa-solid fa-sliders"></i>
              <span>Bed</span>
            </button>
          </div>
        </article>
      `;
    }

    if (st.level === 'caution' && bed.status !== 'Occupied') {
      return `
        <article class="cp-card cp-bed-enter p-4 flex flex-col justify-between gap-3 border-t-4 border-t-[#B45309]">
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-[#E2D9CC] icu-border">
              <span class="px-2.5 py-1 rounded-lg bg-[#182026] text-white cp-mono cp-num font-extrabold text-xs">
                ${escapeHtml(bed.bed_number)}
              </span>
              <span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[10px]">
                <i class="fa-solid fa-triangle-exclamation text-[9px]"></i>
                <span>${escapeHtml(st.badgeText)}</span>
              </span>
            </div>
            <div class="rounded-xl bg-[#FEF3C7] border border-[#FCD34D] p-3 text-xs text-[#78350F]">
              <div class="font-extrabold">Bed Hold / Maintenance</div>
              <div class="text-[11px] mt-0.5">${escapeHtml(bed.wing || 'Check with charge nurse before admission')}</div>
            </div>
          </div>
          <button type="button" onclick="openBedDetailDrawer('${bedEsc}')" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
            <i class="fa-solid fa-circle-info"></i>
            <span>View Bed Details</span>
          </button>
        </article>
      `;
    }

    // Occupied bed card with IEC 60601-1-8 alarm semantics
    const fullName = `${bed.name || ''} ${bed.surname || ''}`.trim() || 'Inpatient';
    const patientId = bed.patient_id || '--';
    const phone = bed.phone || 'No phone';
    const v = formatVitalUnits(bed.latest_observation, st.vitalsFlags);
    const obsTime = bed.latest_observation && bed.latest_observation.formatted_time
      ? bed.latest_observation.formatted_time
      : 'No vitals logged';

    let topBorderCls = 'border-t-4 border-t-[#A8432A]';
    let statusBadgeHtml = `
      <span class="cp-pill cp-pill-neutral bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[10px]">
        <span class="w-1.5 h-1.5 rounded-full bg-[#A8432A]"></span>
        <span>Occupied</span>
      </span>
    `;
    let cardAlarmCls = '';
    let alertBannerHtml = '';

    if (st.level === 'critical') {
      topBorderCls = 'border-t-4 border-t-[#C81E1E]';
      cardAlarmCls = 'cp-bed-critical';
      statusBadgeHtml = `
        <span class="cp-pill bg-[#C81E1E] text-white text-[10px]">
          <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
          <span>CRITICAL ALARM</span>
        </span>
      `;
      alertBannerHtml = `
        <div class="p-2.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#991B1B] text-[11px] font-extrabold flex items-start gap-2 cp-num leading-snug">
          <i class="fa-solid fa-bell text-[#C81E1E] shrink-0 mt-0.5"></i>
          <span>${escapeHtml(st.reasons.join(' | '))}</span>
        </div>
      `;
    } else if (st.level === 'caution') {
      topBorderCls = 'border-t-4 border-t-[#B45309]';
      statusBadgeHtml = `
        <span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[10px]">
          <i class="fa-solid fa-triangle-exclamation text-[9px] text-[#B45309]"></i>
          <span>Caution Vitals</span>
        </span>
      `;
      alertBannerHtml = `
        <div class="p-2 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] text-[11px] font-bold flex items-start gap-2 cp-num leading-snug">
          <i class="fa-solid fa-circle-exclamation text-[#B45309] shrink-0 mt-0.5"></i>
          <span>${escapeHtml(st.reasons.join(' | '))}</span>
        </div>
      `;
    }

    const patEsc = escJs(patientId);
    const nameEsc = escJs(fullName);

    return `
      <article class="cp-card cp-bed-enter ${topBorderCls} ${cardAlarmCls} p-4 flex flex-col justify-between gap-3">
        <div class="space-y-2.5">
          <!-- Card Header -->
          <div class="flex items-center justify-between gap-2 pb-2 border-b border-[#E2D9CC] icu-border">
            <div class="flex items-center gap-2 min-w-0">
              <span class="px-2.5 py-1 rounded-lg ${st.level === 'critical' ? 'bg-[#C81E1E]' : 'bg-[#182026]'} text-white cp-mono cp-num font-extrabold text-xs shrink-0">
                ${escapeHtml(bed.bed_number)}
              </span>
              <span class="text-[11px] font-bold icu-muted text-[#5C6470] truncate">${escapeHtml(bed.wing || formatWardTierLabel(tier))}</span>
            </div>
            ${statusBadgeHtml}
          </div>

          ${alertBannerHtml}

          <!-- Patient Header -->
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <button type="button" onclick="openBedDetailDrawer('${bedEsc}')" class="text-sm font-extrabold icu-ink text-[#182026] hover:text-[#A8432A] transition text-left truncate block w-full cp-phi-mask" title="Open Bedside Vitals & Details">
                ${escapeHtml(fullName)}
              </button>
              <div class="text-[11px] icu-muted text-[#5C6470] flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
                <span class="cp-mono cp-num font-bold">${escapeHtml(patientId)}</span>
                <span>&bull;</span>
                <span class="cp-mono cp-num">${escapeHtml(phone)}</span>
              </div>
              ${bed.doctor_name ? `<div class="text-[11px] font-bold text-[#A8432A] mt-0.5 truncate">${escapeHtml(formatDoctorName(bed.doctor_name))}</div>` : ''}
            </div>
            <span class="w-9 h-9 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs font-extrabold shrink-0">
              ${escapeHtml(getPatientInitials(fullName))}
            </span>
          </div>

          <!-- 4-Cell Tabular Vitals Strip -->
          <div class="grid grid-cols-4 gap-1.5 text-center">
            <div class="p-1.5 rounded-lg border ${v.bp.cls}">
              <span class="text-[9px] font-bold uppercase opacity-75 block">BP</span>
              <span class="text-[11px] cp-mono cp-num font-extrabold block truncate">${v.bp.val}</span>
              <span class="text-[9px] opacity-75 block">${v.bp.unit || 'mmHg'}</span>
            </div>
            <div class="p-1.5 rounded-lg border ${v.hr.cls}">
              <span class="text-[9px] font-bold uppercase opacity-75 block">HR</span>
              <span class="text-[11px] cp-mono cp-num font-extrabold block truncate">${v.hr.val}</span>
              <span class="text-[9px] opacity-75 block">${v.hr.unit || 'bpm'}</span>
            </div>
            <div class="p-1.5 rounded-lg border ${v.spo2.cls}">
              <span class="text-[9px] font-bold uppercase opacity-75 block">SpO2</span>
              <span class="text-[11px] cp-mono cp-num font-extrabold block truncate">${v.spo2.val}${v.spo2.unit}</span>
              <span class="text-[9px] opacity-75 block">O2 sat</span>
            </div>
            <div class="p-1.5 rounded-lg border ${v.temp.cls}">
              <span class="text-[9px] font-bold uppercase opacity-75 block">Temp</span>
              <span class="text-[11px] cp-mono cp-num font-extrabold block truncate">${v.temp.val}${v.temp.unit ? '&deg;F' : ''}</span>
              <span class="text-[9px] opacity-75 block">${escapeHtml(obsTime.split(',')[0])}</span>
            </div>
          </div>

          <!-- Hourly Monitor Snapshot Slider -->
          ${renderBedImageSliderHtml(bed, fullName)}
        </div>

        <!-- Primary Action Bar (44px touch targets) -->
        <div class="space-y-1.5 pt-1">
          <div class="grid grid-cols-2 gap-1.5">
            <button type="button" onclick="quickSnapBedCamera('${bedEsc}', '${patEsc}', '${nameEsc}')" class="cp-btn cp-btn-primary !min-h-[44px] sm:!min-h-[38px] !px-2.5 !text-xs">
              <i class="fa-solid fa-camera"></i>
              <span>Snap Camera</span>
            </button>
            <button type="button" onclick="quickGalleryForBed('${bedEsc}', '${patEsc}', '${nameEsc}')" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-2.5 !text-xs">
              <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
              <span>From Device</span>
            </button>
          </div>
          <div class="grid grid-cols-3 gap-1.5">
            <button type="button" onclick="openBedDetailDrawer('${bedEsc}')" class="col-span-2 cp-btn cp-btn-ink !min-h-[44px] sm:!min-h-[38px] !px-2.5 !text-xs">
              <i class="fa-solid fa-heart-pulse text-[#F2C9BE]"></i>
              <span>Vitals &amp; Details</span>
            </button>
            <button type="button" onclick="openPatientDossier('${patEsc}', '${bedEsc}')" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-2 !text-xs" title="Open Inpatient Dossier">
              <i class="fa-solid fa-notes-medical text-[#0F6B58]"></i>
              <span>Dossier</span>
            </button>
          </div>
        </div>
      </article>
    `;
  }

  // =========================================================================
  // ================= 2. MONITOR IMAGE SLIDER HELPER ========================
  // =========================================================================
  function navigateBedImage(bedNumber, delta, event) {
    if (event) {
      event.preventDefault();
      event.stopPropagation();
    }
    const bed = allBeds.find(b => b.bed_number === bedNumber);
    if (!bed || !bed.recent_images || bed.recent_images.length === 0) return;

    const count = bed.recent_images.length;
    let cur = bedImageIndexes[bedNumber] || 0;
    cur = (cur + delta + count) % count;
    bedImageIndexes[bedNumber] = cur;

    if (displayMode === 'slider') renderOccupiedSlider();
    else renderAllBedsGrid(currentFilteredBeds);
  }

  function setBedImageIndex(bedNumber, idx, event) {
    if (event) {
      event.preventDefault();
      event.stopPropagation();
    }
    bedImageIndexes[bedNumber] = idx;
    if (displayMode === 'slider') renderOccupiedSlider();
    else renderAllBedsGrid(currentFilteredBeds);
  }

  function setupImageBoxSwipe(bedNumber) {
    const el = document.getElementById(`image-box-${bedNumber}`);
    if (!el || el.dataset.swipeBound === '1') return;
    el.dataset.swipeBound = '1';
    let startX = 0, startY = 0;
    el.addEventListener('touchstart', (e) => {
      startX = e.changedTouches[0].screenX;
      startY = e.changedTouches[0].screenY;
    }, { passive: true });
    el.addEventListener('touchend', (e) => {
      const endX = e.changedTouches[0].screenX;
      const endY = e.changedTouches[0].screenY;
      const diffX = endX - startX;
      const diffY = endY - startY;
      if (Math.abs(diffX) > 35 && Math.abs(diffX) > Math.abs(diffY)) {
        navigateBedImage(bedNumber, diffX < 0 ? 1 : -1);
      }
    }, { passive: true });
  }

  function renderBedImageSliderHtml(bed, fullName) {
    const images = bed.recent_images || [];
    const count = images.length;
    const bedEsc = escJs(bed.bed_number);
    const patEsc = escJs(bed.patient_id);
    const nameEsc = escJs(fullName);

    if (count === 0) {
      return `
        <button
          type="button"
          onclick="quickSnapBedCamera('${bedEsc}', '${patEsc}', '${nameEsc}')"
          class="cp-bed-capture-empty w-full min-h-[44px] rounded-xl bg-[#FAF7F2] border border-dashed border-[#CBBFA9] flex items-center justify-between gap-2.5 text-[#4B5563] px-3 py-2 text-left cursor-pointer hover:border-[#A8432A] transition select-none"
        >
          <span class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs shrink-0">
              <i class="fa-solid fa-camera"></i>
            </span>
            <span class="min-w-0">
              <span class="block text-xs font-bold icu-ink text-[#182026]">Add Monitor Photo</span>
              <span class="block text-[10px] icu-muted text-[#5C6470] truncate">Capture bedside monitor</span>
            </span>
          </span>
          <i class="fa-solid fa-plus text-[11px] text-[#A8432A] shrink-0"></i>
        </button>
      `;
    }

    let idx = bedImageIndexes[bed.bed_number];
    if (idx === undefined || idx < 0 || idx >= count) {
      idx = 0;
      bedImageIndexes[bed.bed_number] = 0;
    }
    const currentImg = images[idx];
    const dateText = currentImg.formatted_date || '';
    const timeText = currentImg.formatted_time || '';
    const dateTimeDisplay = (dateText && timeText) ? `${dateText} \u2022 ${timeText}` : (currentImg.formatted_full_time || dateText || timeText || 'Bed Photo');

    return `
      <div id="image-box-${escapeHtml(bed.bed_number)}" class="cp-monitor-frame relative rounded-xl overflow-hidden aspect-video sm:aspect-[16/9] bg-[#0F1418] border border-[#2A353E] select-none">
        <img
          src="${escapeHtml(currentImg.image_path)}"
          class="w-full h-full object-contain cursor-pointer"
          alt="${escapeHtml(dateTimeDisplay)}"
          onclick="openImagePreview('${escJs(currentImg.image_path)}', '${escJs(dateTimeDisplay)}')"
        >

        <div class="cp-hover-zoom-overlay absolute inset-0 bg-[#182026]/35 flex items-center justify-center text-white text-xs font-bold pointer-events-none">
          <span class="px-2.5 py-1 rounded-lg bg-[#182026]/90 border border-white/15 flex items-center gap-1.5">
            <i class="fa-solid fa-magnifying-glass-plus"></i>
            <span>Inspect</span>
          </span>
        </div>

        <div class="absolute top-2 left-2 z-10 flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#182026]/95 text-white border border-white/15 text-[11px] cp-mono cp-num font-bold pointer-events-none">
          <span class="w-1.5 h-1.5 rounded-full bg-[#0F6B58] shrink-0"></span>
          <span>${escapeHtml(dateText)}</span>
          ${dateText && timeText ? `<span class="text-[#9CA3AF]">&bull;</span>` : ''}
          <span class="text-[#FCD34D]">${escapeHtml(timeText)}</span>
        </div>

        ${count > 1 ? `
          <button type="button" onclick="navigateBedImage('${bedEsc}', -1, event)" class="absolute left-2 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-[#182026]/85 hover:bg-[#182026] text-white flex items-center justify-center transition border border-white/20 z-20 cursor-pointer" title="Previous Photo" aria-label="Previous Photo">
            <i class="fa-solid fa-chevron-left text-xs"></i>
          </button>
          <button type="button" onclick="navigateBedImage('${bedEsc}', 1, event)" class="absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-[#182026]/85 hover:bg-[#182026] text-white flex items-center justify-center transition border border-white/20 z-20 cursor-pointer" title="Next Photo" aria-label="Next Photo">
            <i class="fa-solid fa-chevron-right text-xs"></i>
          </button>
          <div class="absolute bottom-2 inset-x-0 flex items-center justify-center gap-1.5 z-10">
            ${images.map((_, i) => `
              <button type="button" onclick="setBedImageIndex('${bedEsc}', ${i}, event)" aria-label="Show photo ${i + 1}" class="h-1.5 rounded-full transition-all cursor-pointer ${i === idx ? 'bg-[#FCD34D] w-5' : 'bg-white/45 hover:bg-white w-1.5'}"></button>
            `).join('')}
          </div>
        ` : ''}
      </div>
    `;
  }

  // =========================================================================
  // ================= 3. OCCUPIED BEDS SLIDER DECK ==========================
  // =========================================================================
  function getOccupiedFilteredBeds() {
    return currentFilteredBeds.filter(b => b.status === 'Occupied');
  }

  function navigateSlider(delta) {
    const occupied = getOccupiedFilteredBeds();
    if (occupied.length === 0) return;
    currentSliderIndex = (currentSliderIndex + delta + occupied.length) % occupied.length;
    renderOccupiedSlider();
  }

  function jumpToSliderBed(idx) {
    const occupied = getOccupiedFilteredBeds();
    if (idx >= 0 && idx < occupied.length) {
      currentSliderIndex = idx;
      renderOccupiedSlider();
    }
  }

  function renderOccupiedSlider() {
    const container = document.getElementById('slider-active-bed-card');
    const counterTitle = document.getElementById('slider-counter-title');
    const pillsStrip = document.getElementById('slider-jump-pills-strip');
    if (!container) return;

    const occupiedBeds = getOccupiedFilteredBeds();

    if (occupiedBeds.length === 0) {
      if (counterTitle) counterTitle.textContent = '0 Occupied Beds';
      if (pillsStrip) pillsStrip.innerHTML = '';
      container.innerHTML = `
        <div class="cp-card p-8 sm:p-12 text-center max-w-md mx-auto space-y-4">
          <div class="w-16 h-16 rounded-2xl bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] flex items-center justify-center text-2xl mx-auto">
            <i class="fa-solid fa-bed"></i>
          </div>
          <div>
            <h3 class="text-base sm:text-lg font-extrabold icu-ink text-[#182026]">No Occupied Beds Currently</h3>
            <p class="text-xs icu-muted text-[#5C6470] font-medium mt-1">All beds in this ward filter are sanitized and ready.</p>
          </div>
          <button type="button" onclick="openQuickAdmitModal()" class="cp-btn cp-btn-primary mx-auto !min-h-[44px] !text-xs">
            <i class="fa-solid fa-user-plus"></i>
            <span>Admit Patient Now</span>
          </button>
        </div>
      `;
      return;
    }

    if (currentSliderIndex >= occupiedBeds.length) {
      currentSliderIndex = Math.max(0, occupiedBeds.length - 1);
    }

    const bed = occupiedBeds[currentSliderIndex];
    const st = evaluateBedClinicalState(bed);
    const tier = classifyWardTier(bed);
    const fullName = `${bed.name || ''} ${bed.surname || ''}`.trim() || 'Inpatient';
    const patientId = bed.patient_id || '--';
    const v = formatVitalUnits(bed.latest_observation, st.vitalsFlags);
    const bedEsc = escJs(bed.bed_number);
    const patEsc = escJs(patientId);
    const nameEsc = escJs(fullName);

    if (counterTitle) {
      counterTitle.innerHTML = `<span class="text-[#A8432A] font-extrabold">${escapeHtml(bed.bed_number)}</span> <span class="cp-num">(${currentSliderIndex + 1} of ${occupiedBeds.length})</span>`;
    }

    if (pillsStrip) {
      pillsStrip.innerHTML = occupiedBeds.map((b, idx) => {
        const isActive = idx === currentSliderIndex;
        const bState = evaluateBedClinicalState(b);
        const dotCls = isActive
          ? 'bg-white'
          : (bState.level === 'critical' ? 'bg-[#C81E1E]' : (bState.level === 'caution' ? 'bg-[#B45309]' : 'bg-[#A8432A]'));
        const cls = isActive
          ? 'shrink-0 px-3 py-1.5 rounded-xl text-xs cp-mono cp-num font-bold transition flex items-center gap-1.5 cursor-pointer bg-[#182026] text-white min-h-[38px]'
          : 'shrink-0 px-3 py-1.5 rounded-xl text-xs cp-mono cp-num font-bold transition flex items-center gap-1.5 cursor-pointer cp-pill-neutral bg-[#FAF7F2] text-[#182026] hover:bg-[#F2ECE1] border border-[#E2D9CC] min-h-[38px]';
        return `
          <button type="button" onclick="jumpToSliderBed(${idx})" id="jump-pill-${idx}" class="${cls}">
            <span class="w-1.5 h-1.5 rounded-full ${dotCls}"></span>
            <span>${escapeHtml(b.bed_number)}</span>
          </button>
        `;
      }).join('');

      const activePill = document.getElementById(`jump-pill-${currentSliderIndex}`);
      if (activePill) activePill.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }

    const headerBadge = st.level === 'critical'
      ? `<span class="cp-pill bg-[#C81E1E] text-white text-[10px]"><span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span><span>CRITICAL ALARM</span></span>`
      : (st.level === 'caution'
        ? `<span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[10px]"><i class="fa-solid fa-triangle-exclamation text-[9px] text-[#B45309]"></i><span>Caution Vitals</span></span>`
        : `<span class="cp-pill cp-pill-neutral bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[10px]"><span class="w-1.5 h-1.5 rounded-full bg-[#A8432A]"></span><span>Occupied</span></span>`);

    container.innerHTML = `
      <div class="cp-card ${st.level === 'critical' ? 'cp-bed-critical' : ''} p-4 sm:p-6 space-y-4 max-w-xl mx-auto">
        <div class="flex items-center justify-between pb-3 border-b border-[#E2D9CC] icu-border">
          <div class="flex items-center gap-2">
            <span class="px-3 py-1 rounded-xl cp-mono cp-num font-extrabold text-sm text-white ${st.level === 'critical' ? 'bg-[#C81E1E]' : 'bg-[#182026]'}">
              ${escapeHtml(bed.bed_number)}
            </span>
            <span class="text-xs font-bold icu-muted text-[#5C6470]">${escapeHtml(formatWardTierLabel(tier))}</span>
          </div>
          ${headerBadge}
        </div>

        ${st.level === 'critical' ? `
          <div class="p-2.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#991B1B] text-xs font-extrabold flex items-center gap-2 cp-num">
            <i class="fa-solid fa-bell text-[#C81E1E]"></i>
            <span>${escapeHtml(st.reasons.join(' | '))}</span>
          </div>
        ` : ''}

        <div class="icu-subtle space-y-2 bg-[#FAF7F2] p-3.5 rounded-2xl border border-[#E2D9CC]">
          <div>
            <span class="text-[10px] font-bold uppercase tracking-wider icu-muted text-[#5C6470] block">Patient Name</span>
            <button type="button" onclick="openBedDetailDrawer('${bedEsc}')" class="text-base sm:text-lg font-extrabold icu-ink text-[#182026] hover:text-[#A8432A] transition text-left block truncate w-full cp-phi-mask" title="Open Bedside Vitals Drawer">
              ${escapeHtml(fullName)}
            </button>
          </div>

          <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#E2D9CC] icu-border text-xs">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider icu-muted text-[#5C6470] block">Patient ID (MRN)</span>
              <span class="cp-mono cp-num font-extrabold icu-ink text-[#182026] text-xs sm:text-sm">${escapeHtml(patientId)}</span>
            </div>
            <div>
              <span class="text-[10px] font-bold uppercase tracking-wider icu-muted text-[#5C6470] block">Phone Number</span>
              ${bed.phone ? `
                <a href="tel:${escapeHtml(bed.phone)}" class="cp-mono cp-num font-bold text-[#A8432A] hover:underline inline-flex items-center gap-1 text-xs sm:text-sm">
                  <i class="fa-solid fa-phone text-[10px]"></i>
                  <span>${escapeHtml(bed.phone)}</span>
                </a>
              ` : `<span class="icu-muted text-[#5C6470] italic">None</span>`}
            </div>
          </div>
        </div>

        <!-- Vitals Strip -->
        <div class="grid grid-cols-4 gap-2 text-center">
          <div class="p-2 rounded-xl border ${v.bp.cls}">
            <span class="text-[10px] font-bold uppercase opacity-75 block">BP</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.bp.val}</span>
            <span class="text-[9px] opacity-75 block">mmHg</span>
          </div>
          <div class="p-2 rounded-xl border ${v.hr.cls}">
            <span class="text-[10px] font-bold uppercase opacity-75 block">HR</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.hr.val}</span>
            <span class="text-[9px] opacity-75 block">bpm</span>
          </div>
          <div class="p-2 rounded-xl border ${v.spo2.cls}">
            <span class="text-[10px] font-bold uppercase opacity-75 block">SpO2</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.spo2.val}${v.spo2.unit}</span>
            <span class="text-[9px] opacity-75 block">O2 sat</span>
          </div>
          <div class="p-2 rounded-xl border ${v.temp.cls}">
            <span class="text-[10px] font-bold uppercase opacity-75 block">Temp</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.temp.val}${v.temp.unit ? '&deg;F' : ''}</span>
            <span class="text-[9px] opacity-75 block">deg F</span>
          </div>
        </div>

        ${renderBedImageSliderHtml(bed, fullName)}

        <div class="grid grid-cols-2 gap-2">
          <button type="button" onclick="quickSnapBedCamera('${bedEsc}', '${patEsc}', '${nameEsc}')" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
            <i class="fa-solid fa-camera"></i>
            <span>Snap Camera</span>
          </button>
          <button type="button" onclick="quickGalleryForBed('${bedEsc}', '${patEsc}', '${nameEsc}')" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
            <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
            <span>From Device</span>
          </button>
        </div>

        <button type="button" onclick="openBedDetailDrawer('${bedEsc}')" class="cp-btn cp-btn-ink w-full !min-h-[44px] !text-xs">
          <i class="fa-solid fa-heart-pulse text-[#F2C9BE]"></i>
          <span>Open Bedside Vitals &amp; Actions Drawer</span>
        </button>

        <details class="icu-subtle bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC] p-3 text-xs">
          <summary class="font-bold cursor-pointer select-none icu-ink text-[#182026] flex items-center justify-between py-0.5">
            <span>More Details &amp; Bed Actions</span>
            <i class="fa-solid fa-chevron-down text-[10px] icu-muted text-[#5C6470]"></i>
          </summary>

          <div class="pt-3 space-y-2.5 border-t border-[#E2D9CC] icu-border mt-2">
            <div class="flex items-center justify-between text-xs">
              <span class="icu-muted text-[#5C6470] font-bold">Attending:</span>
              <span class="font-bold text-[#A8432A]">${bed.doctor_name ? escapeHtml(formatDoctorName(bed.doctor_name)) : 'General Duty'}</span>
            </div>
            <div class="flex items-center justify-between text-xs">
              <span class="icu-muted text-[#5C6470] font-bold">Admitted Date:</span>
              <span class="cp-mono cp-num icu-ink text-[#182026] font-bold">${escapeHtml(bed.admit_date || bed.appt_date || 'Today')}</span>
            </div>
            ${bed.diagnoses_list || bed.symptoms ? `
              <div class="text-[11px] pt-1">
                <span class="icu-muted text-[#5C6470] font-bold block mb-1">Diagnosis / Symptoms:</span>
                <div class="bg-white text-[#182026] p-2.5 rounded-xl border border-[#E2D9CC]">
                  ${escapeHtml(bed.diagnoses_list || bed.symptoms)}
                </div>
              </div>
            ` : ''}

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 pt-2">
              <a href="patient_profile.php?id=${encodeURIComponent(patientId)}&section=medical-file" class="cp-btn cp-btn-secondary !min-h-[40px] !px-2 !text-xs">
                <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
                <span>File</span>
              </a>
              <button type="button" onclick="openObsHistoryModal('${bedEsc}', '${patEsc}', '${nameEsc}')" class="cp-btn cp-btn-secondary !min-h-[40px] !px-2 !text-xs">
                <i class="fa-solid fa-clock-rotate-left text-[#0F6B58]"></i>
                <span>Timeline</span>
              </button>
              <button type="button" onclick="openTransferModal('${bedEsc}', '${nameEsc}')" class="cp-btn cp-btn-secondary !min-h-[40px] !px-2 !text-xs">
                <i class="fa-solid fa-arrows-turn-to-dots text-[#1D4ED8]"></i>
                <span>Transfer</span>
              </button>
              <button type="button" onclick="promptDischarge('${bedEsc}', '${nameEsc}')" class="cp-btn cp-btn-danger !min-h-[40px] !px-2 !text-xs">
                <i class="fa-solid fa-person-walking-arrow-right"></i>
                <span>Discharge</span>
              </button>
            </div>
          </div>
        </details>
      </div>
    `;
    setupImageBoxSwipe(bed.bed_number);
  }

  function setupSliderTouchGestures() {
    let touchStartX = 0;
    let touchStartY = 0;
    const sliderEl = document.getElementById('bed-container-slider');
    if (!sliderEl) return;

    sliderEl.addEventListener('touchstart', (e) => {
      touchStartX = e.changedTouches[0].screenX;
      touchStartY = e.changedTouches[0].screenY;
    }, { passive: true });

    sliderEl.addEventListener('touchend', (e) => {
      if (e.target && e.target.closest && e.target.closest('[id^="image-box-"]')) return;
      const diffX = e.changedTouches[0].screenX - touchStartX;
      const diffY = e.changedTouches[0].screenY - touchStartY;
      if (Math.abs(diffX) > 40 && Math.abs(diffX) > Math.abs(diffY)) {
        navigateSlider(diffX < 0 ? 1 : -1);
      }
    }, { passive: true });
  }

  window.addEventListener('keydown', (e) => {
    if (displayMode === 'slider' && !isAnyModalOpen() && !isBedDrawerOpen() &&
        document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA' &&
        document.activeElement.tagName !== 'SELECT') {
      if (e.key === 'ArrowLeft') navigateSlider(-1);
      else if (e.key === 'ArrowRight') navigateSlider(1);
    }
  });

  // =========================================================================
  // ================= 4. CENSUS TABLE (DESKTOP) & TRIAGE CARDS (MOBILE) =====
  // =========================================================================
  function renderBedsTableView(beds) {
    const tbody = document.getElementById('bed-table-body');
    const mobileBox = document.getElementById('bed-table-mobile-cards');
    const badge = document.getElementById('table-match-badge');
    if (badge) badge.textContent = `${beds.length} ${beds.length === 1 ? 'Bed' : 'Beds'}`;

    if (!beds || beds.length === 0) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="10" class="py-10 text-center text-xs icu-muted text-[#5C6470]">No beds found matching filters.</td></tr>`;
      if (mobileBox) mobileBox.innerHTML = `<div class="cp-card p-6 text-center text-xs icu-muted text-[#5C6470]">No beds found matching filters.</div>`;
      return;
    }

    if (tbody) {
      tbody.innerHTML = beds.map(bed => {
        const st = evaluateBedClinicalState(bed);
        const tier = classifyWardTier(bed);
        const isOcc = bed.status === 'Occupied';
        const fullName = isOcc ? `${bed.name || ''} ${bed.surname || ''}`.trim() : 'Vacant & Sanitized';
        const mrn = isOcc ? (bed.patient_id || '--') : '--';
        const v = formatVitalUnits(bed.latest_observation, st.vitalsFlags);
        const bedEsc = escJs(bed.bed_number);

        let pill = `<span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">Available</span>`;
        if (st.level === 'critical') {
          pill = `<span class="cp-pill bg-[#C81E1E] text-white text-[10px]"><span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span><span>ALARM</span></span>`;
        } else if (st.level === 'caution') {
          pill = `<span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[10px]">${escapeHtml(st.badgeText)}</span>`;
        } else if (isOcc) {
          pill = `<span class="cp-pill cp-pill-neutral bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[10px]">Occupied</span>`;
        }

        return `
          <tr class="cursor-pointer transition" onclick="openBedDetailDrawer('${bedEsc}')">
            <td class="py-3 px-4">
              <span class="px-2 py-0.5 rounded-md ${st.level === 'critical' ? 'bg-[#C81E1E]' : 'bg-[#182026]'} text-white cp-mono cp-num font-bold text-xs">${escapeHtml(bed.bed_number)}</span>
            </td>
            <td class="py-3 px-3 text-xs font-bold icu-muted text-[#4B5563]">${escapeHtml(formatWardTierLabel(tier))}</td>
            <td class="py-3 px-3">${pill}</td>
            <td class="py-3 px-3">
              <div class="text-xs font-extrabold icu-ink text-[#182026] ${isOcc ? 'cp-phi-mask' : 'icu-muted text-[#5C6470]'}">${escapeHtml(fullName)}</div>
              ${isOcc ? `<div class="text-[11px] cp-mono cp-num icu-muted text-[#5C6470]">${escapeHtml(mrn)}</div>` : ''}
            </td>
            <td class="py-3 px-3 text-right cp-mono cp-num text-xs font-bold ${st.vitalsFlags.bp === 'critical' ? 'text-[#C81E1E]' : (st.vitalsFlags.bp === 'caution' ? 'text-[#B45309]' : '')}">${isOcc ? v.bp.val : '--'}</td>
            <td class="py-3 px-3 text-right cp-mono cp-num text-xs font-bold ${st.vitalsFlags.pulse === 'critical' ? 'text-[#C81E1E]' : (st.vitalsFlags.pulse === 'caution' ? 'text-[#B45309]' : '')}">${isOcc ? v.hr.val : '--'}</td>
            <td class="py-3 px-3 text-right cp-mono cp-num text-xs font-bold ${st.vitalsFlags.spo2 === 'critical' ? 'text-[#C81E1E]' : (st.vitalsFlags.spo2 === 'caution' ? 'text-[#B45309]' : '')}">${isOcc ? (v.spo2.val + v.spo2.unit) : '--'}</td>
            <td class="py-3 px-3 text-right cp-mono cp-num text-xs font-bold ${st.vitalsFlags.temp === 'critical' ? 'text-[#C81E1E]' : (st.vitalsFlags.temp === 'caution' ? 'text-[#B45309]' : '')}">${isOcc ? v.temp.val : '--'}</td>
            <td class="py-3 px-3 text-right cp-mono cp-num text-xs font-bold">${isOcc ? (bed.observations_count || 0) : 0}</td>
            <td class="py-3 px-4 text-right" onclick="event.stopPropagation()">
              ${isOcc ? `
                <button type="button" onclick="openBedDetailDrawer('${bedEsc}')" class="cp-btn cp-btn-secondary !min-h-[34px] !px-3 !text-xs">Vitals</button>
              ` : `
                <button type="button" onclick="openQuickAdmitModal('${bedEsc}')" class="cp-btn cp-btn-pine !min-h-[34px] !px-3 !text-xs">Admit</button>
              `}
            </td>
          </tr>
        `;
      }).join('');
    }

    if (mobileBox) {
      mobileBox.innerHTML = beds.map(bed => {
        const st = evaluateBedClinicalState(bed);
        const tier = classifyWardTier(bed);
        const isOcc = bed.status === 'Occupied';
        const fullName = isOcc ? `${bed.name || ''} ${bed.surname || ''}`.trim() : 'Sanitized & Available';
        const v = formatVitalUnits(bed.latest_observation, st.vitalsFlags);
        const bedEsc = escJs(bed.bed_number);

        return `
          <div class="cp-card ${st.level === 'critical' ? 'cp-bed-critical' : ''} p-3.5 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="px-2.5 py-1 rounded-lg ${st.level === 'critical' ? 'bg-[#C81E1E]' : 'bg-[#182026]'} text-white cp-mono cp-num font-bold text-xs">${escapeHtml(bed.bed_number)}</span>
                <span class="text-xs font-bold icu-muted text-[#5C6470] truncate">${escapeHtml(formatWardTierLabel(tier))}</span>
              </div>
              ${st.level === 'available'
                ? `<span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px]">Available</span>`
                : (st.level === 'critical'
                  ? `<span class="cp-pill bg-[#C81E1E] text-white text-[10px]"><span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span><span>ALARM</span></span>`
                  : (st.level === 'caution'
                    ? `<span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[10px]">${escapeHtml(st.badgeText)}</span>`
                    : `<span class="cp-pill cp-pill-neutral bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[10px]">Occupied</span>`))}
            </div>
            <div class="flex items-center justify-between gap-2">
              <div class="min-w-0">
                <div class="text-sm font-extrabold icu-ink text-[#182026] truncate ${isOcc ? 'cp-phi-mask' : ''}">${escapeHtml(fullName)}</div>
                <div class="text-[11px] cp-mono cp-num icu-muted text-[#5C6470]">${isOcc ? `${escapeHtml(bed.patient_id || '')} \u2022 BP ${v.bp.val} \u2022 SpO2 ${v.spo2.val}${v.spo2.unit}` : escapeHtml(bed.wing || 'Ready')}</div>
              </div>
              <button type="button" onclick="${isOcc ? `openBedDetailDrawer('${bedEsc}')` : `openQuickAdmitModal('${bedEsc}')`}" class="cp-btn ${isOcc ? 'cp-btn-ink' : 'cp-btn-pine'} !min-h-[44px] !px-3.5 !text-xs shrink-0">
                ${isOcc ? 'Vitals' : 'Admit'}
              </button>
            </div>
          </div>
        `;
      }).join('');
    }
  }

  // =========================================================================
  // ================= 5. SLIDE-OVER BEDSIDE DETAIL & VITALS DRAWER ==========
  // =========================================================================
  async function openBedDetailDrawer(bedNumber) {
    const bed = allBeds.find(b => b.bed_number === bedNumber);
    if (!bed) return;

    currentDrawerBedNumber = bedNumber;
    const drawer = document.getElementById('bed-detail-drawer');
    if (drawer) {
      if (isNightIcuMode) drawer.setAttribute('data-icu-theme', 'night');
      else drawer.removeAttribute('data-icu-theme');
      drawer.classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
    }

    renderDrawerContentForBed(bedNumber, true);
  }

  function closeBedDetailDrawer() {
    currentDrawerBedNumber = null;
    const drawer = document.getElementById('bed-detail-drawer');
    if (drawer) drawer.classList.add('hidden');
    if (!isAnyModalOpen()) document.body.classList.remove('overflow-hidden');
  }

  async function renderDrawerContentForBed(bedNumber, fetchTimeline = true) {
    const bed = allBeds.find(b => b.bed_number === bedNumber);
    const bodyEl = document.getElementById('drawer-body-content');
    const numEl = document.getElementById('drawer-bed-number');
    const tierEl = document.getElementById('drawer-ward-tier');
    const wingEl = document.getElementById('drawer-bed-wing');
    const statusEl = document.getElementById('drawer-status-pill');
    if (!bed || !bodyEl) return;

    const st = evaluateBedClinicalState(bed);
    const tier = classifyWardTier(bed);
    const bedEsc = escJs(bed.bed_number);

    if (numEl) {
      numEl.textContent = bed.bed_number;
      numEl.className = `px-3 py-1 rounded-xl ${st.level === 'critical' ? 'bg-[#C81E1E]' : 'bg-[#182026]'} text-white cp-mono cp-num font-extrabold text-sm shrink-0`;
    }
    if (tierEl) tierEl.textContent = formatWardTierLabel(tier);
    if (wingEl) wingEl.textContent = bed.wing || 'Hospital Inpatient Wing';
    if (statusEl) {
      if (st.level === 'available') {
        statusEl.className = 'cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
        statusEl.textContent = 'Available';
      } else if (st.level === 'critical') {
        statusEl.className = 'cp-pill text-[10px] bg-[#C81E1E] text-white';
        statusEl.textContent = 'CRITICAL ALARM';
      } else if (st.level === 'caution') {
        statusEl.className = 'cp-pill text-[10px] bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]';
        statusEl.textContent = st.badgeText;
      } else {
        statusEl.className = 'cp-pill text-[10px] bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]';
        statusEl.textContent = 'Occupied';
      }
    }

    if (bed.status !== 'Occupied') {
      bodyEl.innerHTML = `
        <div class="drawer-surface rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] p-5 text-center space-y-3">
          <div class="w-12 h-12 rounded-2xl ${st.level === 'available' ? 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]' : 'bg-[#FEF3C7] text-[#B45309] border-[#FCD34D]'} border flex items-center justify-center text-xl mx-auto">
            <i class="fa-solid ${st.level === 'available' ? 'fa-bed' : 'fa-triangle-exclamation'}"></i>
          </div>
          <div>
            <h4 class="text-base font-extrabold drawer-ink text-[#182026]">${st.level === 'available' ? 'Sanitized & Ready for Admission' : escapeHtml(st.badgeText)}</h4>
            <p class="text-xs drawer-muted text-[#5C6470] mt-1">${escapeHtml(bed.wing || 'Ward floor unassigned')}</p>
          </div>
          ${st.level === 'available' ? `
            <button type="button" onclick="closeBedDetailDrawer(); openQuickAdmitModal('${bedEsc}')" class="cp-btn cp-btn-pine w-full !min-h-[44px] !text-xs">
              <i class="fa-solid fa-user-plus"></i>
              <span>Admit Patient to ${escapeHtml(bed.bed_number)}</span>
            </button>
          ` : ''}
        </div>

        <div class="drawer-card rounded-2xl bg-white border border-[#E2D9CC] p-4 space-y-3">
          <h5 class="text-xs font-extrabold uppercase tracking-wider drawer-muted text-[#5C6470]">Inventory Controls</h5>
          <button type="button" onclick="deleteBed('${bedEsc}')" class="cp-btn cp-btn-danger w-full !min-h-[44px] !text-xs">
            <i class="fa-solid fa-trash"></i>
            <span>Remove Vacant Bed from Inventory</span>
          </button>
        </div>
      `;
      return;
    }

    const fullName = `${bed.name || ''} ${bed.surname || ''}`.trim() || 'Inpatient';
    const patientId = bed.patient_id || '--';
    const patEsc = escJs(patientId);
    const nameEsc = escJs(fullName);
    const v = formatVitalUnits(bed.latest_observation, st.vitalsFlags);
    const lastObsTime = bed.latest_observation && bed.latest_observation.formatted_time
      ? bed.latest_observation.formatted_time
      : 'No prior observation recorded';

    bodyEl.innerHTML = `
      ${st.level === 'critical' ? `
        <div class="p-3.5 rounded-2xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#991B1B] space-y-1">
          <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-[#C81E1E]">
            <span class="w-2 h-2 rounded-full bg-[#C81E1E] animate-pulse"></span>
            <span>IEC 60601-1-8 High-Priority Alarm</span>
          </div>
          <div class="text-xs font-bold cp-num">${escapeHtml(st.reasons.join(' | '))}</div>
        </div>
      ` : (st.level === 'caution' ? `
        <div class="p-3 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] text-xs font-bold flex items-center gap-2 cp-num">
          <i class="fa-solid fa-triangle-exclamation text-[#B45309]"></i>
          <span>Caution Vitals: ${escapeHtml(st.reasons.join(' | '))}</span>
        </div>
      ` : '')}

      <!-- Patient Card -->
      <div class="drawer-surface rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] p-4 space-y-3">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-xl bg-[#182026] text-white flex items-center justify-center text-sm font-extrabold shrink-0">
            ${escapeHtml(getPatientInitials(fullName))}
          </div>
          <div class="min-w-0 flex-1">
            <h4 class="text-base font-extrabold drawer-ink text-[#182026] truncate cp-phi-mask">${escapeHtml(fullName)}</h4>
            <div class="text-xs drawer-muted text-[#5C6470] cp-mono cp-num truncate">
              ${escapeHtml(patientId)} &bull; ${escapeHtml(bed.age ? bed.age + 'Y' : '--')} ${escapeHtml(bed.gender || '')} ${bed.blood_group ? '&bull; ' + escapeHtml(bed.blood_group) : ''}
            </div>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-[#E2D9CC] text-xs">
          <div>
            <span class="text-[10px] font-bold uppercase drawer-muted text-[#5C6470] block">Attending Doctor</span>
            <span class="font-bold text-[#A8432A]">${bed.doctor_name ? escapeHtml(formatDoctorName(bed.doctor_name)) : 'General Duty'}</span>
          </div>
          <div>
            <span class="text-[10px] font-bold uppercase drawer-muted text-[#5C6470] block">Contact Phone</span>
            ${bed.phone ? `<a href="tel:${escapeHtml(bed.phone)}" class="cp-mono cp-num font-bold text-[#A8432A] hover:underline">${escapeHtml(bed.phone)}</a>` : '<span class="drawer-muted">None</span>'}
          </div>
        </div>
        ${bed.diagnoses_list || bed.symptoms ? `
          <div class="drawer-card rounded-xl bg-white border border-[#E2D9CC] p-2.5 text-xs">
            <span class="text-[10px] font-bold uppercase drawer-muted text-[#5C6470] block mb-0.5">Diagnosis / Notes</span>
            <span class="drawer-ink text-[#182026]">${escapeHtml(bed.diagnoses_list || bed.symptoms)}</span>
          </div>
        ` : ''}
      </div>

      <!-- Current Vitals Snapshot -->
      <div class="drawer-card rounded-2xl bg-white border border-[#E2D9CC] p-4 space-y-2.5">
        <div class="flex items-center justify-between text-xs">
          <span class="font-extrabold drawer-ink text-[#182026]">Latest Bedside Vitals</span>
          <span class="text-[11px] cp-mono cp-num drawer-muted text-[#5C6470]">${escapeHtml(lastObsTime)}</span>
        </div>
        <div class="grid grid-cols-5 gap-1.5 text-center">
          <div class="p-2 rounded-xl border ${v.bp.cls}">
            <span class="text-[9px] font-bold uppercase opacity-75 block">BP</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.bp.val}</span>
            <span class="text-[9px] opacity-75 block">mmHg</span>
          </div>
          <div class="p-2 rounded-xl border ${v.hr.cls}">
            <span class="text-[9px] font-bold uppercase opacity-75 block">HR</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.hr.val}</span>
            <span class="text-[9px] opacity-75 block">bpm</span>
          </div>
          <div class="p-2 rounded-xl border ${v.spo2.cls}">
            <span class="text-[9px] font-bold uppercase opacity-75 block">SpO2</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.spo2.val}${v.spo2.unit}</span>
            <span class="text-[9px] opacity-75 block">%</span>
          </div>
          <div class="p-2 rounded-xl border ${v.temp.cls}">
            <span class="text-[9px] font-bold uppercase opacity-75 block">Temp</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.temp.val}</span>
            <span class="text-[9px] opacity-75 block">F</span>
          </div>
          <div class="p-2 rounded-xl border ${v.resp.cls}">
            <span class="text-[9px] font-bold uppercase opacity-75 block">RR</span>
            <span class="text-xs cp-mono cp-num font-extrabold block">${v.resp.val}</span>
            <span class="text-[9px] opacity-75 block">/min</span>
          </div>
        </div>
      </div>

      <!-- Inline Bedside Vitals Entry Form -->
      <form onsubmit="handleDrawerVitalsSubmit(event, '${bedEsc}', '${patEsc}')" class="drawer-surface rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] p-4 space-y-3">
        <div class="flex items-center justify-between">
          <h5 class="text-xs font-extrabold drawer-ink text-[#182026]">Record New Vitals Check</h5>
          <button type="button" onclick="openObservationModal('${bedEsc}', '${patEsc}', '${nameEsc}')" class="text-xs font-bold text-[#A8432A] hover:underline flex items-center gap-1">
            <i class="fa-solid fa-camera"></i>
            <span>+ Attach Photo</span>
          </button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
          <div>
            <label for="drawer-vital-bp" class="text-[10px] font-bold drawer-muted text-[#5C6470] block mb-0.5">BP</label>
            <input type="text" id="drawer-vital-bp" placeholder="120/80" class="cp-input !min-h-[40px] !px-2 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div>
            <label for="drawer-vital-pulse" class="text-[10px] font-bold drawer-muted text-[#5C6470] block mb-0.5">HR</label>
            <input type="text" id="drawer-vital-pulse" placeholder="78" class="cp-input !min-h-[40px] !px-2 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div>
            <label for="drawer-vital-spo2" class="text-[10px] font-bold drawer-muted text-[#5C6470] block mb-0.5">SpO2 %</label>
            <input type="text" id="drawer-vital-spo2" placeholder="98" class="cp-input !min-h-[40px] !px-2 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div>
            <label for="drawer-vital-temp" class="text-[10px] font-bold drawer-muted text-[#5C6470] block mb-0.5">Temp F</label>
            <input type="text" id="drawer-vital-temp" placeholder="98.6" class="cp-input !min-h-[40px] !px-2 !py-1.5 !text-xs cp-mono cp-num">
          </div>
          <div class="col-span-2 sm:col-span-1">
            <label for="drawer-vital-resp" class="text-[10px] font-bold drawer-muted text-[#5C6470] block mb-0.5">RR</label>
            <input type="text" id="drawer-vital-resp" placeholder="16" class="cp-input !min-h-[40px] !px-2 !py-1.5 !text-xs cp-mono cp-num">
          </div>
        </div>

        <input type="text" id="drawer-vital-notes" placeholder="Bedside clinical observation note..." class="cp-input !min-h-[40px] !px-3 !py-1.5 !text-xs">

        <div class="grid grid-cols-2 gap-2">
          <button type="submit" id="btn-drawer-save-vitals" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
            <i class="fa-solid fa-check"></i>
            <span>Save Vitals</span>
          </button>
          <button type="button" onclick="quickSnapBedCamera('${bedEsc}', '${patEsc}', '${nameEsc}')" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
            <i class="fa-solid fa-camera text-[#A8432A]"></i>
            <span>Snap Monitor</span>
          </button>
        </div>
      </form>

      <!-- Action Strip -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <a href="patient_profile.php?id=${encodeURIComponent(patientId)}&section=medical-file" class="cp-btn cp-btn-secondary !min-h-[44px] !px-2 !text-xs">
          <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
          <span>Case File</span>
        </a>
        <button type="button" onclick="openPatientDossier('${patEsc}', '${bedEsc}')" class="cp-btn cp-btn-secondary !min-h-[44px] !px-2 !text-xs">
          <i class="fa-solid fa-file-medical text-[#0F6B58]"></i>
          <span>Dossier</span>
        </button>
        <button type="button" onclick="openTransferModal('${bedEsc}', '${nameEsc}')" class="cp-btn cp-btn-secondary !min-h-[44px] !px-2 !text-xs">
          <i class="fa-solid fa-arrows-turn-to-dots text-[#1D4ED8]"></i>
          <span>Transfer</span>
        </button>
        <button type="button" onclick="promptDischarge('${bedEsc}', '${nameEsc}')" class="cp-btn cp-btn-danger !min-h-[44px] !px-2 !text-xs">
          <i class="fa-solid fa-person-walking-arrow-right"></i>
          <span>Discharge</span>
        </button>
      </div>

      <!-- Recent Observation Rounds inside Drawer -->
      <div class="space-y-2.5">
        <div class="flex items-center justify-between">
          <h5 class="text-xs font-extrabold uppercase tracking-wider drawer-muted text-[#5C6470]">Observation Timeline (${bed.observations_count || 0})</h5>
          <button type="button" onclick="openObsHistoryModal('${bedEsc}', '${patEsc}', '${nameEsc}')" class="text-xs font-bold text-[#A8432A] hover:underline">Full Timeline</button>
        </div>
        <div id="drawer-timeline-list" class="space-y-2">
          <div class="cp-skel h-16 w-full rounded-xl"></div>
        </div>
      </div>
    `;

    if (fetchTimeline) {
      try {
        const res = await fetch(`api/beds.php?action=get_observations&bed_number=${encodeURIComponent(bedNumber)}&patient_id=${encodeURIComponent(patientId)}`);
        const data = await res.json();
        const listEl = document.getElementById('drawer-timeline-list');
        if (!listEl) return;
        const obsArr = (data.status === 'success' && Array.isArray(data.observations)) ? data.observations : [];
        if (obsArr.length === 0) {
          listEl.innerHTML = `<div class="drawer-surface rounded-xl bg-[#FAF7F2] border border-dashed border-[#CBBFA9] p-4 text-center text-xs drawer-muted text-[#5C6470]">No hourly observations recorded for this stay yet.</div>`;
          return;
        }
        listEl.innerHTML = obsArr.slice(0, 6).map(obs => renderObservationTimelineItemHtml(obs, true)).join('');
      } catch (e) {
        const listEl = document.getElementById('drawer-timeline-list');
        if (listEl) listEl.innerHTML = `<div class="p-3 rounded-xl bg-[#FEE2E2] text-[#C81E1E] text-xs font-bold">Could not load observation timeline.</div>`;
      }
    }
  }

  async function handleDrawerVitalsSubmit(e, bedNumber, patientId) {
    e.preventDefault();
    const bp = document.getElementById('drawer-vital-bp')?.value.trim() || '';
    const pulse = document.getElementById('drawer-vital-pulse')?.value.trim() || '';
    const spo2 = document.getElementById('drawer-vital-spo2')?.value.trim() || '';
    const temp = document.getElementById('drawer-vital-temp')?.value.trim() || '';
    const resp = document.getElementById('drawer-vital-resp')?.value.trim() || '';
    const notes = document.getElementById('drawer-vital-notes')?.value.trim() || '';

    if (!bp && !pulse && !spo2 && !temp && !resp && !notes) {
      if (typeof showToast === 'function') showToast('Enter Vitals', 'Please enter at least one vital reading or clinical note.', 'error');
      return;
    }

    const btn = document.getElementById('btn-drawer-save-vitals');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Saving...';
    }

    const nowStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const formData = new FormData();
    formData.append('bed_number', bedNumber);
    formData.append('patient_id', patientId);
    formData.append('observation_hour', `Vitals Check (${nowStr})`);
    formData.append('vital_bp', bp);
    formData.append('vital_pulse', pulse);
    formData.append('vital_spo2', spo2);
    formData.append('vital_temp', temp);
    formData.append('vital_resp', resp);
    formData.append('notes', notes);

    try {
      const res = await fetch('api/beds.php?action=add_observation', { method: 'POST', body: formData });
      const data = await res.json();
      if (data.status === 'success') {
        if (typeof showToast === 'function') showToast('Vitals Logged', `Recorded vitals for Bed ${bedNumber}.`, 'success');
        await fetchBeds(false, false);
        renderDrawerContentForBed(bedNumber, true);
      } else {
        if (typeof showToast === 'function') showToast('Error', data.message || 'Could not log vitals.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Error', 'Server communication error.', 'error');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  function renderObservationTimelineItemHtml(obs, compact = false) {
    if (typeof window.cpRenderObservationItemHtml === 'function') {
      return window.cpRenderObservationItemHtml(obs, compact);
    }
    return '';
  }

  // =========================================================================
  // ================= 6. CAMERA SNAP & IMAGE COMPRESSION (MAX 3) ============
  // =========================================================================
  const MAX_OBS_IMAGES = 3;
  window.isPickingFile = false;
  window.addEventListener('focus', () => {
    if (window.isPickingFile) {
      setTimeout(() => { window.isPickingFile = false; }, 1500);
    }
  });

  async function compressImageFile(file, maxWidth = 1200, maxHeight = 1200, quality = 0.75) {
    if (!file.type || !file.type.startsWith('image/')) {
      return { file, blob: file, previewUrl: URL.createObjectURL(file), size: file.size };
    }

    return new Promise((resolve) => {
      const objectUrl = URL.createObjectURL(file);
      const img = new Image();

      img.onload = () => {
        URL.revokeObjectURL(objectUrl);
        let width = img.naturalWidth || img.width;
        let height = img.naturalHeight || img.height;

        if (width > maxWidth || height > maxHeight) {
          const ratio = Math.min(maxWidth / width, maxHeight / height);
          width = Math.round(width * ratio);
          height = Math.round(height * ratio);
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'medium';
        ctx.drawImage(img, 0, 0, width, height);

        canvas.toBlob((blob) => {
          const compressedBlob = blob || file;
          const newFile = new File([compressedBlob], (file.name || 'monitor.jpg').replace(/\.[^/.]+$/, '.jpg'), { type: 'image/jpeg' });
          const previewUrl = URL.createObjectURL(compressedBlob);
          canvas.width = 0;
          canvas.height = 0;
          resolve({ file: newFile, blob: compressedBlob, previewUrl, width, height, size: compressedBlob.size });
        }, 'image/jpeg', quality);
      };

      img.onerror = () => {
        URL.revokeObjectURL(objectUrl);
        resolve({ file, blob: file, previewUrl: URL.createObjectURL(file), size: file.size });
      };

      img.src = objectUrl;
    });
  }

  function quickSnapBedCamera(bedNumber, patientId, patientName) {
    currentObsTargetBed = { bedNumber, patientId, patientName };
    window.isPickingFile = true;
    const input = document.getElementById('direct-card-camera-input');
    if (input) input.click();
  }

  function quickGalleryForBed(bedNumber, patientId, patientName) {
    currentObsTargetBed = { bedNumber, patientId, patientName };
    window.isPickingFile = true;
    const input = document.getElementById('direct-card-gallery-input');
    if (input) input.click();
  }

  async function handleDirectCardFileSelection(input) {
    window.isPickingFile = false;
    if (!input.files || input.files.length === 0 || !currentObsTargetBed) return;

    openObservationModal(currentObsTargetBed.bedNumber, currentObsTargetBed.patientId, currentObsTargetBed.patientName, true);

    const availableSlots = MAX_OBS_IMAGES - stagedObsImages.length;
    if (availableSlots <= 0) {
      if (typeof showToast === 'function') showToast('Limit Reached', `Maximum ${MAX_OBS_IMAGES} images allowed per check.`, 'error');
      input.value = '';
      return;
    }

    const filesToProcess = Array.from(input.files).slice(0, availableSlots);
    if (input.files.length > availableSlots && typeof showToast === 'function') {
      showToast('Partial Selection', `Added ${availableSlots} image(s). Maximum is ${MAX_OBS_IMAGES} per check.`, 'error');
    }

    for (let i = 0; i < filesToProcess.length; i++) {
      const item = await compressImageFile(filesToProcess[i]);
      stagedObsImages.push(item);
    }
    input.value = '';
    renderObsImagePreviews();
  }

  async function handleModalFileSelection(input) {
    window.isPickingFile = false;
    if (!input.files || input.files.length === 0) return;

    const availableSlots = MAX_OBS_IMAGES - stagedObsImages.length;
    if (availableSlots <= 0) {
      if (typeof showToast === 'function') showToast('Limit Reached', `Maximum ${MAX_OBS_IMAGES} images allowed per check.`, 'error');
      input.value = '';
      return;
    }

    const filesToProcess = Array.from(input.files).slice(0, availableSlots);
    if (input.files.length > availableSlots && typeof showToast === 'function') {
      showToast('Partial Selection', `Added ${availableSlots} image(s). Maximum is ${MAX_OBS_IMAGES} per check.`, 'error');
    }

    for (let i = 0; i < filesToProcess.length; i++) {
      const item = await compressImageFile(filesToProcess[i]);
      stagedObsImages.push(item);
    }
    input.value = '';
    renderObsImagePreviews();
  }

  function openObservationModal(bedNumber, patientId, patientName, preserveStaged = false) {
    currentObsTargetBed = { bedNumber, patientId, patientName };
    document.getElementById('obs-bed-number-val').value = bedNumber;
    document.getElementById('obs-patient-id-val').value = patientId;
    document.getElementById('obs-bed-badge').textContent = `Bed #${bedNumber}`;
    document.getElementById('obs-patient-name').textContent = patientName;
    document.getElementById('obs-patient-id').textContent = patientId;

    const now = new Date();
    const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    document.getElementById('obs-hour-label').value = `Observation Check (${timeStr})`;

    if (!preserveStaged) {
      clearObsImages();
      document.getElementById('obs-vital-pulse').value = '';
      document.getElementById('obs-vital-bp').value = '';
      document.getElementById('obs-vital-spo2').value = '';
      document.getElementById('obs-vital-temp').value = '';
      const respEl = document.getElementById('obs-vital-resp');
      if (respEl) respEl.value = '';
      document.getElementById('obs-notes').value = '';
    }

    document.getElementById('modal-add-observation').classList.remove('hidden');
    renderObsImagePreviews();
  }

  function closeObservationModal() {
    window.isPickingFile = false;
    document.getElementById('modal-add-observation').classList.add('hidden');
  }

  function renderObsImagePreviews() {
    const container = document.getElementById('obs-preview-container');
    const emptyPrompt = document.getElementById('obs-empty-preview-prompt');
    const list = document.getElementById('obs-preview-list');
    const countEl = document.getElementById('obs-selected-count');
    const countNum = document.getElementById('obs-staged-count-num');
    const addBtnsBox = document.getElementById('obs-add-buttons-box');
    const maxMsg = document.getElementById('obs-max-reached-msg');
    if (!container || !list) return;

    const currentCount = stagedObsImages.length;

    if (currentCount === 0) {
      container.classList.add('hidden');
      if (emptyPrompt) emptyPrompt.classList.remove('hidden');
      list.innerHTML = '';
      if (countEl) countEl.innerHTML = `<span class="text-[#5C6470] cp-mono">0 / ${MAX_OBS_IMAGES} staged</span>`;
      if (countNum) countNum.textContent = '0';
      if (addBtnsBox) addBtnsBox.classList.remove('hidden');
      if (maxMsg) maxMsg.classList.add('hidden');
      return;
    }

    container.classList.remove('hidden');
    if (emptyPrompt) emptyPrompt.classList.add('hidden');
    if (countEl) {
      countEl.innerHTML = currentCount >= MAX_OBS_IMAGES
        ? `<span class="text-[#B45309] font-extrabold cp-mono">3 / 3 Max images</span>`
        : `<span class="text-[#A8432A] font-bold cp-mono">${currentCount} / ${MAX_OBS_IMAGES} images</span>`;
    }
    if (countNum) countNum.textContent = currentCount;

    if (currentCount >= MAX_OBS_IMAGES) {
      if (addBtnsBox) addBtnsBox.classList.add('hidden');
      if (maxMsg) maxMsg.classList.remove('hidden');
    } else {
      if (addBtnsBox) addBtnsBox.classList.remove('hidden');
      if (maxMsg) maxMsg.classList.add('hidden');
    }

    list.innerHTML = '';
    stagedObsImages.forEach((item, idx) => {
      const div = document.createElement('div');
      div.className = 'relative rounded-xl overflow-hidden aspect-video bg-[#0F1418] border border-[#E2D9CC]';
      div.innerHTML = `
        <img src="${item.previewUrl}" class="w-full h-full object-cover" alt="Photo #${idx + 1}">
        <button type="button" onclick="removeObsStagedImage(${idx})" aria-label="Remove Photo" class="absolute top-1 right-1 w-6 h-6 rounded-full bg-[#C81E1E] text-white flex items-center justify-center text-xs hover:bg-[#A81717] transition cursor-pointer">
          <i class="fa-solid fa-xmark"></i>
        </button>
        <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-[#182026]/85 text-[10px] text-white cp-mono cp-num font-bold">#${idx + 1} of ${currentCount}</span>
      `;
      list.appendChild(div);
    });
  }

  function removeObsStagedImage(idx) {
    if (stagedObsImages[idx]) {
      if (stagedObsImages[idx].previewUrl && stagedObsImages[idx].previewUrl.startsWith('blob:')) {
        URL.revokeObjectURL(stagedObsImages[idx].previewUrl);
      }
      stagedObsImages.splice(idx, 1);
      renderObsImagePreviews();
    }
  }

  function clearObsImages() {
    stagedObsImages.forEach(item => {
      if (item.previewUrl && item.previewUrl.startsWith('blob:')) {
        URL.revokeObjectURL(item.previewUrl);
      }
    });
    stagedObsImages = [];
    renderObsImagePreviews();
  }

  async function handleSaveObservation(e) {
    e.preventDefault();
    const bed = document.getElementById('obs-bed-number-val').value;
    const pat = document.getElementById('obs-patient-id-val').value;
    const hourLabel = document.getElementById('obs-hour-label').value.trim();
    const pulse = document.getElementById('obs-vital-pulse').value.trim();
    const bp = document.getElementById('obs-vital-bp').value.trim();
    const spo2 = document.getElementById('obs-vital-spo2').value.trim();
    const temp = document.getElementById('obs-vital-temp').value.trim();
    const resp = document.getElementById('obs-vital-resp')?.value.trim() || '';
    const notes = document.getElementById('obs-notes').value.trim();

    const submitBtn = document.getElementById('btn-submit-obs');
    const ogText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up mr-1"></i> Saving...';
    submitBtn.disabled = true;

    const formData = new FormData();
    formData.append('bed_number', bed);
    formData.append('patient_id', pat);
    formData.append('observation_hour', hourLabel);
    formData.append('vital_pulse', pulse);
    formData.append('vital_bp', bp);
    formData.append('vital_spo2', spo2);
    formData.append('vital_temp', temp);
    formData.append('vital_resp', resp);
    formData.append('notes', notes);

    stagedObsImages.forEach(item => {
      if (item.file) formData.append('images[]', item.file, item.file.name || 'monitor.jpg');
    });

    try {
      const res = await fetch('api/beds.php?action=add_observation', { method: 'POST', body: formData });
      const data = await res.json();
      if (data.status === 'success') {
        if (typeof showToast === 'function') showToast('Observation Saved', data.message || 'Vitals and monitor data saved successfully.', 'success');
        closeObservationModal();
        fetchBeds();
      } else {
        if (typeof showToast === 'function') showToast('Upload Error', data.message || 'Failed to save observation.', 'error');
      }
    } catch (err) {
      console.error(err);
      if (typeof showToast === 'function') showToast('Error', 'Server communication error.', 'error');
    } finally {
      submitBtn.innerHTML = ogText;
      submitBtn.disabled = false;
    }
  }

  // =========================================================================
  // ================= 7. OBSERVATION TIMELINE HISTORY MODAL =================
  // =========================================================================
  async function openObsHistoryModal(bedNumber, patientId, patientName) {
    currentHistoryContext = { bedNumber, patientId, patientName };
    const titleEl = document.getElementById('hist-title');
    const subEl = document.getElementById('hist-subtitle');
    const listEl = document.getElementById('hist-observations-list');
    if (titleEl) titleEl.textContent = `Monitor Timeline: Bed #${bedNumber}`;
    if (subEl) subEl.textContent = `${patientName} (${patientId})`;
    if (listEl) listEl.innerHTML = `<div class="space-y-2.5"><div class="cp-skel h-20 w-full rounded-xl"></div><div class="cp-skel h-20 w-full rounded-xl"></div></div>`;

    document.getElementById('modal-obs-history').classList.remove('hidden');

    try {
      const res = await fetch(`api/beds.php?action=get_observations&bed_number=${encodeURIComponent(bedNumber)}&patient_id=${encodeURIComponent(patientId)}`);
      const data = await res.json();
      if (!listEl) return;
      const obsArr = (data.status === 'success' && Array.isArray(data.observations)) ? data.observations : [];
      if (obsArr.length === 0) {
        listEl.innerHTML = `<div class="py-10 text-center text-xs text-[#5C6470] bg-[#FAF7F2] rounded-2xl border border-dashed border-[#CBBFA9]">No machine monitor observations recorded yet.</div>`;
        return;
      }
      listEl.innerHTML = obsArr.map(obs => renderObservationTimelineItemHtml(obs, false)).join('');
    } catch (err) {
      if (listEl) listEl.innerHTML = `<div class="p-4 rounded-xl bg-[#FEE2E2] text-[#C81E1E] text-xs font-bold">Failed to load timeline.</div>`;
    }
  }

  function closeObsHistoryModal() {
    document.getElementById('modal-obs-history').classList.add('hidden');
  }

  function openObsFromHistory() {
    if (!currentHistoryContext) return;
    closeObsHistoryModal();
    openObservationModal(currentHistoryContext.bedNumber, currentHistoryContext.patientId, currentHistoryContext.patientName);
  }

  // =========================================================================
  // ================= 8. ADMISSION, TRANSFER, DISCHARGE, INVENTORY ==========
  // =========================================================================
  async function loadDirectoryPatients() {
    try {
      const res = await fetch('api/patients.php?action=get_all');
      const data = await res.json();
      if (data.status === 'success') allPatients = data.patients || [];
    } catch (e) {}
  }

  async function loadHospitalDoctors() {
    try {
      const res = await fetch('api/doctors.php?action=get_hospital_doctors');
      const data = await res.json();
      if (data.status === 'success') {
        allDoctors = data.doctors || [];
        const docSelect = document.getElementById('filter-doctor-select');
        if (docSelect && allDoctors.length > 0) {
          const currentVal = docSelect.value;
          docSelect.innerHTML = '<option value="all">All Attending Doctors</option>' +
            allDoctors.map(d => `<option value="${escapeHtml(d.id)}">${escapeHtml(formatDoctorName(d.name))}</option>`).join('');
          if (currentVal) docSelect.value = currentVal;
        }
      }
    } catch (e) {}
  }

  function openQuickAdmitModal(preSelectedBed = '') {
    const patSelect = document.getElementById('admit-patient-select');
    patSelect.innerHTML = '<option value="">-- Choose Patient --</option>';

    allPatients.forEach(p => {
      const activeBed = allBeds.find(b => b.patient_id === p.id && b.status === 'Occupied');
      const opt = document.createElement('option');
      opt.value = p.id;
      if (activeBed) {
        opt.textContent = `[Admitted: Bed #${activeBed.bed_number}] ${p.name || ''} ${p.surname || ''} (${p.id})`;
        opt.disabled = true;
      } else {
        opt.textContent = `${p.name || ''} ${p.surname || ''} (${p.id})`;
      }
      patSelect.appendChild(opt);
    });

    const bedSelect = document.getElementById('admit-bed-select');
    bedSelect.innerHTML = '<option value="">-- Choose Vacant Bed --</option>';
    const vacantBeds = allBeds.filter(b => b.status === 'Available');
    vacantBeds.forEach(b => {
      const opt = document.createElement('option');
      opt.value = b.bed_number;
      opt.textContent = `${b.bed_number} (${b.type} Ward - ${b.wing || 'Floor'})`;
      if (preSelectedBed && b.bed_number === preSelectedBed) opt.selected = true;
      bedSelect.appendChild(opt);
    });

    const docSelect = document.getElementById('admit-doctor-select');
    docSelect.innerHTML = '<option value="">-- General Duty / Unassigned --</option>';
    allDoctors.forEach(d => {
      docSelect.innerHTML += `<option value="${escapeHtml(d.id)}">${escapeHtml(formatDoctorName(d.name))}</option>`;
    });

    document.getElementById('admit-patient-warning').classList.add('hidden');
    document.getElementById('admit-reason').value = '';
    document.getElementById('modal-admit-patient').classList.remove('hidden');
  }

  function checkSelectedPatientBed(patientId) {
    const warning = document.getElementById('admit-patient-warning');
    const warningText = document.getElementById('admit-patient-warning-text');
    const submitBtn = document.getElementById('btn-submit-admit');

    const activeBed = allBeds.find(b => b.patient_id === patientId && b.status === 'Occupied');
    if (activeBed) {
      warningText.textContent = `Validation Error: Patient is already admitted in Bed #${activeBed.bed_number}!`;
      warning.classList.remove('hidden');
      submitBtn.disabled = true;
    } else {
      warning.classList.add('hidden');
      submitBtn.disabled = false;
    }
  }

  function closeQuickAdmitModal() {
    document.getElementById('modal-admit-patient').classList.add('hidden');
  }

  async function handleAdmitPatient(e) {
    e.preventDefault();
    const bed = document.getElementById('admit-bed-select').value;
    const pat = document.getElementById('admit-patient-select').value;
    const doc = document.getElementById('admit-doctor-select').value;
    const reason = document.getElementById('admit-reason').value;

    if (!bed || !pat) {
      if (typeof showToast === 'function') showToast('Missing Details', 'Please choose both a bed and a patient.', 'error');
      return;
    }

    try {
      const res = await fetch('api/beds.php?action=admit', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ bed_number: bed, patient_id: pat, doctor_id: doc, reason: reason })
      });
      const data = await res.json();
      if (data.status === 'success') {
        closeQuickAdmitModal();
        fetchBeds();
        if (typeof showToast === 'function') showToast('Admitted', data.message || `Patient allocated to Bed ${bed}.`, 'success');
      } else {
        if (typeof showToast === 'function') showToast('Admission Blocked', data.message || 'Failed to admit patient.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Error', 'Server communication error.', 'error');
    }
  }

  function openTransferModal(currentBed, patientName) {
    document.getElementById('transfer-current-bed-val').value = currentBed;
    document.getElementById('transfer-current-label').textContent = `${patientName} \u2022 Current Bed #${currentBed}`;

    const select = document.getElementById('transfer-new-bed-select');
    select.innerHTML = '<option value="">-- Choose Destination Bed --</option>';
    allBeds.filter(b => b.status === 'Available' && b.bed_number !== currentBed).forEach(b => {
      select.innerHTML += `<option value="${escapeHtml(b.bed_number)}">${escapeHtml(b.bed_number)} (${escapeHtml(b.type)} Ward - ${escapeHtml(b.wing || 'Floor')})</option>`;
    });

    document.getElementById('transfer-reason').value = '';
    document.getElementById('modal-transfer-bed').classList.remove('hidden');
  }

  function closeTransferModal() {
    document.getElementById('modal-transfer-bed').classList.add('hidden');
  }

  async function handleTransferBed(e) {
    e.preventDefault();
    const curBed = document.getElementById('transfer-current-bed-val').value;
    const newBed = document.getElementById('transfer-new-bed-select').value;
    const reason = document.getElementById('transfer-reason').value;

    if (!newBed) {
      if (typeof showToast === 'function') showToast('Error', 'Please select a destination bed.', 'error');
      return;
    }

    try {
      const res = await fetch('api/beds.php?action=transfer', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ current_bed: curBed, new_bed: newBed, reason: reason })
      });
      const data = await res.json();
      if (data.status === 'success') {
        closeTransferModal();
        closePatientReportModal();
        closeBedDetailDrawer();
        fetchBeds();
        if (typeof showToast === 'function') showToast('Relocated', data.message || `Patient transferred to Bed ${newBed}.`, 'success');
      } else {
        if (typeof showToast === 'function') showToast('Error', data.message || 'Failed to transfer patient.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Error', 'Server error.', 'error');
    }
  }

  function promptDischarge(bedNumber, patientName) {
    const activeBed = (Array.isArray(allBeds) ? allBeds : []).find(b => String(b.bed_number) === String(bedNumber));
    document.getElementById('discharge-bed-val').value = bedNumber;
    const pidEl = document.getElementById('discharge-patient-id');
    if (pidEl) pidEl.value = activeBed?.patient_id || (typeof currentViewingPatientId !== 'undefined' ? currentViewingPatientId : '') || '';
    document.getElementById('discharge-patient-name').textContent = patientName;
    document.getElementById('discharge-bed-num').textContent = `Hospital Bed #${bedNumber}`;
    document.getElementById('discharge-notes').value = 'Discharged from inpatient bed. Inpatient stay completed.';
    document.getElementById('modal-discharge-patient').classList.remove('hidden');
  }

  function closeDischargeModal() {
    document.getElementById('modal-discharge-patient').classList.add('hidden');
  }

  async function handleConfirmDischarge(e) {
    e.preventDefault();
    const bedNumber = document.getElementById('discharge-bed-val').value;
    const patientId = document.getElementById('discharge-patient-id')?.value || '';
    const patientName = document.getElementById('discharge-patient-name')?.textContent || 'Patient';
    const notes = document.getElementById('discharge-notes').value;
    const autoPdf = !!document.getElementById('discharge-auto-pdf')?.checked;

    try {
      const res = await fetch('api/beds.php?action=discharge', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ number: bedNumber, notes: notes })
      });
      const data = await res.json();
      if (data.status === 'success') {
        closeDischargeModal();
        closePatientReportModal();
        closeBedDetailDrawer();
        fetchBeds();
        window.cpLastDischargeContext = { patient_id: patientId, patient_name: patientName, bed_number: bedNumber, notes: notes };
        if (typeof showToast === 'function') showToast('Discharged', data.message || `Bed ${bedNumber} is now sanitized and available.`, 'success');
        if (autoPdf && patientId && typeof triggerDischargeSummaryPdf === 'function') {
          triggerDischargeSummaryPdf(patientId, { bedNumber: bedNumber, dischargeNotes: notes });
        }
        window.dispatchEvent(new CustomEvent('cp:patient-discharged', { detail: window.cpLastDischargeContext }));
      } else {
        if (typeof showToast === 'function') showToast('Error', data.message || 'Failed to discharge patient.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Error', 'Server error during discharge.', 'error');
    }
  }

  function openAddBedModal(preselectedType = '') {
    const typeSelect = document.getElementById('new-bed-type');
    if (preselectedType && typeSelect) {
      typeSelect.value = preselectedType;
    }
    autoSuggestBedNumber();
    document.getElementById('modal-add-bed').classList.remove('hidden');
  }

  function closeAddBedModal() {
    document.getElementById('modal-add-bed').classList.add('hidden');
  }

  function autoSuggestBedNumber() {
    const type = document.getElementById('new-bed-type').value;
    const currentCount = allBeds.filter(b => b.type === type).length;
    const nextNum = String(currentCount + 1).padStart(2, '0');
    document.getElementById('new-bed-number').value = `${type}-${nextNum}`;
    const wingEl = document.getElementById('new-bed-wing');
    if (wingEl) {
      wingEl.value = '';
      if (type === 'ICU') {
        wingEl.placeholder = 'e.g. Critical Care Wing, 3rd Floor';
      } else if (type === 'HDU') {
        wingEl.placeholder = 'e.g. Emergency & HDU Bay, Ground Floor';
      } else {
        wingEl.placeholder = 'e.g. General Ward Wing, 2nd Floor';
      }
    }
  }

  async function handleCreateBed(e) {
    e.preventDefault();
    try {
      const res = await fetch('api/beds.php?action=add', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          type: document.getElementById('new-bed-type').value,
          number: document.getElementById('new-bed-number').value,
          wing: document.getElementById('new-bed-wing').value
        })
      });
      const data = await res.json();
      if (data.status === 'success') {
        closeAddBedModal();
        fetchBeds();
        if (typeof showToast === 'function') showToast('Bed Added', data.message || 'New bed added to inventory.', 'success');
      } else {
        if (typeof showToast === 'function') showToast('Error', data.message || 'Failed to add bed.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Error', 'Server error.', 'error');
    }
  }

  async function executeDeleteBed(num) {
    try {
      const res = await fetch('api/beds.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ number: num })
      });
      const data = await res.json();
      if (data.status === 'success') {
        closeBedDetailDrawer();
        fetchBeds();
        if (typeof showToast === 'function') showToast('Bed Removed', data.message || `Bed ${num} deleted.`, 'success');
      } else {
        if (typeof showToast === 'function') showToast('Error', data.message || 'Bed is occupied or not found.', 'error');
      }
    } catch (err) {
      if (typeof showToast === 'function') showToast('Error', 'Failed to delete bed.', 'error');
    }
  }

  function deleteBed(num) {
    if (typeof openConfirmModal === 'function') {
      openConfirmModal(
        'Remove Bed Station',
        `Confirm removal of Bed ${num} from ward inventory.`,
        `<div class="text-xs font-semibold text-[#182026]">Bed <span class="cp-mono font-extrabold">${escapeHtml(num)}</span> will be permanently removed if vacant.</div>`,
        () => executeDeleteBed(num),
        'danger'
      );
      return;
    }
    if (confirm(`Are you sure you want to remove Bed ${num} from inventory?`)) {
      executeDeleteBed(num);
    }
  }

  // =========================================================================
  // ================= 9. PATIENT DOSSIER & UNIVERSAL LIGHTBOX ===============
  // =========================================================================
  async function openPatientDossier(patient_id, bed_number = null) {
    if (!patient_id) return;
    currentViewingPatientId = patient_id;

    try {
      const res = await fetch(`api/history.php?action=get_dossier&patient_id=${encodeURIComponent(patient_id)}`);
      const data = await res.json();

      if (data.status === 'success') {
        const p = data.dossier;
        const fullName = `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient Record';
        document.getElementById('pop-patient-name').textContent = fullName;
        document.getElementById('pop-header-mrn').textContent = p.id;
        document.getElementById('pop-avatar').textContent = getPatientInitials(fullName);
        document.getElementById('pop-phone').textContent = p.phone || 'None';
        document.getElementById('pop-emergency').textContent = p.emergency_contact_phone ? `${p.emergency_contact_name || ''} (${p.emergency_contact_phone})` : 'None';

        const age = p.age || '--';
        const gender = p.gender || '--';
        const blood = p.blood_group || '--';
        document.getElementById('pop-age-gender').textContent = `${age} Y \u2022 ${gender}`;
        document.getElementById('pop-blood').textContent = blood;
        document.getElementById('pop-bed-text').textContent = bed_number ? `Bed #${bed_number}` : 'Admitted';
        document.getElementById('pop-btn-open-full').href = `patient_profile.php?id=${encodeURIComponent(p.id)}`;

        const obsList = p.bed_observations || [];
        document.getElementById('pop-obs-count').textContent = obsList.length;
        document.getElementById('pop-files-count').textContent = (p.files || []).length;

        renderPopupObservations(obsList);
        renderPopupConsultations(p.appointments || []);
        renderPopupFiles(p.files || []);

        switchPopupTab('observations');
        document.getElementById('modal-patient-report').classList.remove('hidden');
      } else {
        if (typeof showToast === 'function') showToast('Error', data.message || 'Failed to load dossier.', 'error');
      }
    } catch (e) {
      console.error(e);
      if (typeof showToast === 'function') showToast('Error', 'Unable to retrieve dossier.', 'error');
    }
  }

  function closePatientReportModal() {
    document.getElementById('modal-patient-report').classList.add('hidden');
  }

  function switchPopupTab(tab) {
    document.querySelectorAll('.poptab').forEach(el => {
      el.classList.remove('text-white', 'bg-[#182026]');
      el.classList.add('text-[#4B5563]', 'hover:bg-[#FAF7F2]');
    });
    document.querySelectorAll('.poptab-view').forEach(el => el.classList.add('hidden'));

    const btn = document.getElementById(`poptab-btn-${tab}`);
    if (btn) {
      btn.classList.add('text-white', 'bg-[#182026]');
      btn.classList.remove('text-[#4B5563]', 'hover:bg-[#FAF7F2]');
    }
    const view = document.getElementById(`poptab-content-${tab}`);
    if (view) view.classList.remove('hidden');
  }

  function renderPopupObservations(observations) {
    const cont = document.getElementById('pop-obs-container');
    if (!observations || observations.length === 0) {
      cont.innerHTML = `<div class="py-10 text-center text-xs text-[#5C6470] bg-white rounded-2xl border border-dashed border-[#CBBFA9]">No machine monitor observations logged for this patient yet.</div>`;
      return;
    }

    cont.innerHTML = observations.map(obs => {
      const hasImages = obs.images && obs.images.length > 0;
      const pills = [];
      if (obs.vital_bp) pills.push(`BP ${escapeHtml(obs.vital_bp)} mmHg`);
      if (obs.vital_pulse) pills.push(`HR ${escapeHtml(obs.vital_pulse)} bpm`);
      if (obs.vital_spo2) pills.push(`SpO2 ${escapeHtml(obs.vital_spo2)}`);
      if (obs.vital_temp) pills.push(`Temp ${escapeHtml(obs.vital_temp)} F`);
      if (obs.vital_resp) pills.push(`RR ${escapeHtml(obs.vital_resp)}/min`);

      return `
        <div class="bg-white rounded-2xl p-3.5 border border-[#E2D9CC] space-y-2">
          <div class="flex items-center justify-between text-xs pb-2 border-b border-[#E2D9CC] flex-wrap gap-1">
            <div>
              <strong class="text-[#182026]">${escapeHtml(obs.observation_hour || 'Observation')}</strong>
              <span class="text-[11px] text-[#5C6470] ml-1.5 cp-mono cp-num font-bold">${escapeHtml(obs.observed_time_12h || '')}</span>
            </div>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] cp-mono cp-num">Bed #${escapeHtml(obs.bed_number)}</span>
          </div>
          ${pills.length ? `<div class="flex flex-wrap gap-1.5">${pills.map(p => `<span class="px-2 py-0.5 rounded bg-[#FAF7F2] border border-[#E2D9CC] text-[11px] cp-mono cp-num font-bold text-[#182026]">${p}</span>`).join('')}</div>` : ''}
          ${obs.notes ? `<p class="text-xs text-[#4B5563] bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC]"><strong>Notes:</strong> ${escapeHtml(obs.notes)}</p>` : ''}
          ${hasImages ? `
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
              ${obs.images.map(img => `
                <div class="relative rounded-xl overflow-hidden aspect-video bg-[#0F1418] cursor-pointer group border border-[#2A353E]" onclick="openImagePreview('${escJs(img.image_path)}', '${escJs(img.title)}')">
                  <img src="${escapeHtml(img.thumbnail_path || img.image_path)}" class="w-full h-full object-cover" alt="Monitor">
                  <span class="absolute bottom-1 right-1 px-1 rounded bg-[#182026]/85 text-[9px] text-white cp-mono cp-num">${escapeHtml(img.captured_time || '')}</span>
                </div>
              `).join('')}
            </div>
          ` : ''}
        </div>
      `;
    }).join('');
  }

  function renderPopupConsultations(appts) {
    const cont = document.getElementById('pop-consultations-list');
    if (!appts || appts.length === 0) {
      cont.innerHTML = `<div class="py-10 text-center text-xs text-[#5C6470] bg-white rounded-2xl border border-dashed border-[#CBBFA9]">No consultation appointments recorded.</div>`;
      return;
    }
    cont.innerHTML = appts.map(a => `
      <div class="bg-white rounded-2xl p-3.5 border border-[#E2D9CC] space-y-2">
        <div class="flex items-center justify-between text-xs pb-2 border-b border-[#E2D9CC] flex-wrap gap-1">
          <div>
            <span class="font-extrabold text-[#182026]">${escapeHtml(formatDoctorName(a.doctor_name || 'Medical Officer'))}</span>
            <span class="text-[11px] text-[#A8432A] ml-1 font-bold">(${escapeHtml(a.dept || 'General')})</span>
          </div>
          <span class="text-[11px] cp-mono cp-num text-[#5C6470] font-bold">${escapeHtml(a.date || '')}</span>
        </div>
        ${a.symptoms ? `<div class="text-xs text-[#4B5563]"><strong>Symptoms:</strong> ${escapeHtml(a.symptoms)}</div>` : ''}
      </div>
    `).join('');
  }

  function renderPopupFiles(files) {
    const cont = document.getElementById('pop-files-grid');
    if (!files || files.length === 0) {
      cont.innerHTML = `<div class="col-span-full py-10 text-center text-xs text-[#5C6470] bg-white rounded-2xl border border-dashed border-[#CBBFA9]">No medical files or scans uploaded.</div>`;
      return;
    }
    cont.innerHTML = files.map(f => {
      const fileUrl = f.url || f.file_path || `api/file.php?id=${f.id}`;
      const thumbUrl = f.thumb_url || f.thumbnail_path || fileUrl;
      const isImg = f.is_image !== false && (!f.mime_type || f.mime_type.startsWith('image/'));

      return `
        <div class="bg-white rounded-2xl border border-[#E2D9CC] p-2 text-center cursor-pointer hover:border-[#A8432A] transition" onclick="openImagePreview('${escJs(fileUrl)}', '${escJs(f.title)}', ${isImg})">
          <div class="aspect-square bg-[#FAF7F2] rounded-xl overflow-hidden mb-1.5 flex items-center justify-center border border-[#E2D9CC]">
            ${isImg ? `
              <img src="${escapeHtml(thumbUrl)}" class="w-full h-full object-cover" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" alt="File">
              <div class="hidden w-full h-full items-center justify-center bg-[#FCEEE9] text-[#A8432A] text-lg">
                <i class="fa-solid fa-file-waveform"></i>
              </div>
            ` : `
              <div class="w-full h-full flex items-center justify-center bg-[#FEE2E2] text-[#C81E1E] text-lg">
                <i class="fa-solid fa-file-pdf"></i>
              </div>
            `}
          </div>
          <div class="text-[11px] font-bold text-[#182026] truncate" title="${escapeHtml(f.title)}">${escapeHtml(f.title)}</div>
        </div>
      `;
    }).join('');
  }

  function openImagePreview(src, title, isImage = true) {
    const imgEl = document.getElementById('image-preview-element');
    const iframeEl = document.getElementById('image-preview-iframe');
    const titleEl = document.getElementById('image-preview-title');
    const dlBtn = document.getElementById('image-preview-download-btn');

    titleEl.textContent = title || 'Document Preview';
    dlBtn.href = src;

    if (isImage) {
      iframeEl.classList.add('hidden');
      iframeEl.src = '';
      imgEl.src = src;
      imgEl.classList.remove('hidden');
    } else {
      imgEl.classList.add('hidden');
      imgEl.src = '';
      iframeEl.src = src;
      iframeEl.classList.remove('hidden');
    }

    document.getElementById('modal-image-preview').classList.remove('hidden');
  }

  function closeImagePreview() {
    document.getElementById('modal-image-preview').classList.add('hidden');
    document.getElementById('image-preview-iframe').src = '';
  }

  // =========================================================================
  // ================= BACKWARD COMPATIBILITY & ESCAPE HELPERS ===============
  // =========================================================================
  function openFullscreenBedStation(bedNumber) {
    const occupied = getOccupiedFilteredBeds();
    const idx = occupied.findIndex(b => b.bed_number == bedNumber);
    if (idx !== -1) jumpToSliderBed(idx);
    setBedDisplayMode('slider');
  }

  function closeFullscreenBedStation() {
    setBedDisplayMode('slider');
  }

  function toggleBedBoxFullScreen() {
    setBedDisplayMode('slider');
  }

  window.openFullscreenBedStation = openFullscreenBedStation;
  window.closeFullscreenBedStation = closeFullscreenBedStation;
  window.toggleBedBoxFullScreen = toggleBedBoxFullScreen;

  function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function escJs(text) {
    if (text === null || text === undefined) return '';
    const jsSafe = String(text).replace(/\\/g, '\\\\').replace(/'/g, "\\'");
    return escapeHtml(jsSafe);
  }

  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeObservationModal();
      closeObsHistoryModal();
      closePatientReportModal();
      closeQuickAdmitModal();
      closeTransferModal();
      closeDischargeModal();
      closeAddBedModal();
      closeImagePreview();
      closeBedDetailDrawer();
    }
  });

  [
    'modal-add-observation',
    'modal-obs-history',
    'modal-patient-report',
    'modal-admit-patient',
    'modal-transfer-bed',
    'modal-discharge-patient',
    'modal-add-bed',
    'modal-image-preview'
  ].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('click', (e) => {
        if (e.target === el) el.classList.add('hidden');
      });
    }
  });
</script>

<?php
include __DIR__ . '/includes/beds/observation_panel.php';
include __DIR__ . '/includes/dossier/summary_pdf_trigger.php';
include __DIR__ . '/includes/components/patient_qr_card_modal.php';
include __DIR__ . '/includes/components/invoice_drawer.php';
?>
<script>
window.addEventListener('cp:patient-discharged', function (ev) {
  const d = ev?.detail || {};
  if (d.patient_id && typeof window.openInvoiceDrawer === 'function') {
    window.openInvoiceDrawer({
      patient_id: d.patient_id,
      patient_name: d.patient_name || d.patient_id,
      bed_number: d.bed_number || '',
      invoice_type: 'ipd_discharge'
    });
  }
});
</script>
<?php include 'includes/footer.php'; ?>
