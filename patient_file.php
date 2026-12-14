<?php
require_once 'auth.php';
require_once 'db.php';

$canViewFiles = hasPermission($conn, 'can_view_files');
$canUploadFiles = hasPermission($conn, 'can_upload');

// If a patient ID or token is provided, redirect directly to their complete case file or upload module
$patient_id = trim($_GET['id'] ?? $_GET['patient_id'] ?? '');
$token = trim($_GET['token'] ?? '');

if (!empty($patient_id) || !empty($token)) {
    $param = !empty($patient_id) ? ('id=' . urlencode($patient_id)) : ('token=' . urlencode($token));
    $defaultSec = $canViewFiles ? '&section=medical-file' : '&section=upload-files';
    $sec = !empty($_GET['section']) ? ('&section=' . urlencode($_GET['section'])) : $defaultSec;
    header("Location: patient_profile.php?$param$sec");
    exit;
}

include 'includes/header.php';

// Fetch currently admitted inpatients (top priority files)
$admittedPatients = [];
$admRes = $conn->query("
    SELECT b.bed_number, b.type as bed_type, p.id, p.name, p.surname, p.father_name, p.phone, p.gender, p.age, p.blood_group,
           (SELECT COUNT(*) FROM patient_files pf WHERE pf.patient_id = p.id) as files_count,
           (SELECT COUNT(*) FROM bed_observations bo WHERE bo.patient_id = p.id) as obs_count
    FROM beds b
    JOIN patients p ON b.patient_id = p.id
    WHERE b.status = 'Occupied'
    ORDER BY b.bed_number ASC
    LIMIT 8
");
if ($admRes) {
    while ($row = $admRes->fetch_assoc()) {
        $admittedPatients[] = $row;
    }
}

// Fetch recent registered or active patients
$recentPatients = [];
$recRes = $conn->query("
    SELECT p.id, p.name, p.surname, p.father_name, p.phone, p.gender, p.age, p.blood_group, p.created_at,
           (SELECT COUNT(*) FROM patient_files pf WHERE pf.patient_id = p.id) as files_count
    FROM patients p
    ORDER BY p.id DESC
    LIMIT 12
");
if ($recRes) {
    while ($row = $recRes->fetch_assoc()) {
        $recentPatients[] = $row;
    }
}
?>

<div class="space-y-6 max-w-[1440px] mx-auto pb-10">

  <!-- ================= TOP HEADER & UNIVERSAL RECORD SEARCH ================= -->
  <section class="cp-card p-5 sm:p-7 space-y-5" data-cp-enter>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
      <div class="space-y-2 max-w-2xl">
        <div class="flex flex-wrap items-center gap-2">
          <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px]">
            <i class="fa-solid fa-folder-open"></i>
            <span>Clinical Documentation</span>
          </span>
          <span class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
            <?= $canViewFiles ? 'Full Archive Access' : 'Upload-Only Mode' ?>
          </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight leading-tight">
          Patient Medical Files
        </h1>
        <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
          Access patient clinical histories, prescriptions, lab diagnostics, radiology scans, and ward observation rounds.
        </p>
      </div>

      <!-- Action Buttons: Privacy, Scan QR & Full Directory -->
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button
          type="button"
          data-cp-privacy-toggle
          onclick="toggleCarePulsePrivacy()"
          aria-pressed="false"
          class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 text-xs"
          title="Mask patient names on shared displays"
        >
          <i class="fa-regular fa-eye-slash text-xs"></i>
          <span class="cp-privacy-label">Privacy: Off</span>
        </button>

        <button
          type="button"
          onclick="openQRScannerModal()"
          class="cp-btn cp-btn-primary !min-h-[44px] !px-4 text-xs"
        >
          <i class="fa-solid fa-qrcode"></i>
          <span>Scan Patient QR</span>
        </button>

        <a href="patients.php" class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 text-xs">
          <i class="fa-solid fa-address-book text-[#A8432A]"></i>
          <span>Patient Directory</span>
        </a>
      </div>
    </div>

    <!-- Live Universal Search Bar (Always Interactive) -->
    <div id="file-search-wrapper" class="relative pt-1">
      <label for="patient-file-search" class="sr-only">Search patient medical files by name, MRN, phone, or blood group</label>
      <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-[#5C6470] text-sm pointer-events-none"></i>
      <input
        type="text"
        id="patient-file-search"
        oninput="searchPatientFiles(this.value)"
        placeholder="Search by Patient Name, MRN (e.g. CP-2026-001), Phone Number, or Blood Group..."
        class="cp-input !pl-11 !pr-11 !min-h-[48px] bg-[#FAF7F2] focus:bg-white"
        autocomplete="off"
      >
      <button
        type="button"
        id="clear-search-btn"
        onclick="clearFileSearch()"
        aria-label="Clear medical file search"
        class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg bg-white hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition text-xs cursor-pointer"
      >
        <i class="fa-solid fa-xmark"></i>
      </button>

      <!-- Live Search Dropdown Results -->
      <div id="file-search-results" class="hidden absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl border border-[#E2D9CC] shadow-xl z-50 max-h-96 overflow-y-auto custom-scrollbar divide-y divide-[#E2D9CC]"></div>
    </div>
  </section>

  <!-- ================= ACTIVE INPATIENT FILES (ADMITTED BEDS) ================= -->
  <?php if (!empty($admittedPatients)): ?>
  <section class="space-y-3.5" data-cp-enter>
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">
          <span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span>
          <span class="cp-num"><?= count($admittedPatients) ?> Admitted</span>
        </span>
        <h2 class="text-sm sm:text-base font-extrabold text-[#182026] tracking-tight">
          Active Inpatient Case Files
        </h2>
      </div>
      <a href="beds.php" class="text-xs font-extrabold text-[#A8432A] hover:text-[#8F3721] inline-flex items-center gap-1.5 transition">
        <span>Live Bed Observation</span>
        <i class="fa-solid fa-arrow-right text-[10px]"></i>
      </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
      <?php foreach ($admittedPatients as $ap):
        $fullName = trim(($ap['name'] ?? '') . ' ' . ($ap['surname'] ?? '') . ' ' . ($ap['father_name'] ?? ''));
        if (empty($fullName)) $fullName = $ap['id'];
        $initials = cp_initials($fullName, 'PT');
      ?>
      <article class="cp-card cp-card-interactive p-4 flex flex-col justify-between gap-3.5">
        <div class="space-y-3">
          <div class="flex items-center justify-between gap-2">
            <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px] cp-num">
              <i class="fa-solid fa-bed-pulse text-[10px]"></i>
              <span>Bed #<?= htmlspecialchars($ap['bed_number']) ?> &bull; <?= htmlspecialchars($ap['bed_type']) ?></span>
            </span>
            <span class="text-[11px] cp-mono cp-num font-bold text-[#5C6470]">
              <?= htmlspecialchars($ap['id']) ?>
            </span>
          </div>

          <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-xs flex items-center justify-center shrink-0">
              <?= htmlspecialchars($initials) ?>
            </div>
            <div class="min-w-0 flex-1">
              <h3 class="text-sm font-extrabold text-[#182026] truncate cp-phi-mask" title="<?= htmlspecialchars($fullName) ?>">
                <?= htmlspecialchars($fullName) ?>
              </h3>
              <div class="text-[11px] font-semibold text-[#4B5563] mt-0.5 flex flex-wrap items-center gap-1.5 cp-num">
                <span><?= htmlspecialchars($ap['gender'] ?: 'Patient') ?><?= !empty($ap['age']) ? ' &bull; ' . htmlspecialchars($ap['age']) . ' Y' : '' ?></span>
                <?php if (!empty($ap['blood_group'])): ?>
                <span class="text-[#CBBFA9]">&bull;</span>
                <span class="px-1.5 py-0.5 rounded bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] font-extrabold text-[10px]">
                  <?= htmlspecialchars($ap['blood_group']) ?>
                </span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs">
            <div class="flex items-center justify-between gap-1 px-1">
              <span class="text-[#5C6470] font-semibold"><i class="fa-solid fa-file-medical text-[#A8432A] mr-1"></i>Files</span>
              <strong class="text-[#182026] font-extrabold cp-num"><?= (int)$ap['files_count'] ?></strong>
            </div>
            <div class="flex items-center justify-between gap-1 px-1 border-l border-[#E2D9CC]">
              <span class="text-[#5C6470] font-semibold"><i class="fa-solid fa-stethoscope text-[#0F6B58] mr-1"></i>Rounds</span>
              <strong class="text-[#182026] font-extrabold cp-num"><?= (int)$ap['obs_count'] ?></strong>
            </div>
          </div>
        </div>

        <a
          href="patient_profile.php?id=<?= urlencode($ap['id']) ?>&section=<?= $canViewFiles ? 'medical-file' : 'upload-files' ?>"
          class="cp-btn cp-btn-ink w-full !min-h-[44px] sm:!min-h-[38px] !text-xs"
        >
          <i class="fa-solid <?= $canViewFiles ? 'fa-folder-open' : 'fa-cloud-arrow-up' ?> text-xs"></i>
          <span><?= $canViewFiles ? 'Open Case File' : 'Upload Scans' ?></span>
        </a>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- ================= RECENT PATIENT CASE FILES ================= -->
  <section class="space-y-3.5" data-cp-enter>
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <span class="cp-pill bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[11px] cp-num">
          <?= count($recentPatients) ?> Recent
        </span>
        <h2 class="text-sm sm:text-base font-extrabold text-[#182026] tracking-tight">
          Recently Registered Patients
        </h2>
      </div>
      <a href="patients.php" class="text-xs font-extrabold text-[#A8432A] hover:text-[#8F3721] inline-flex items-center gap-1.5 transition">
        <span>View All Patients</span>
        <i class="fa-solid fa-arrow-right text-[10px]"></i>
      </a>
    </div>

    <?php if (empty($recentPatients)): ?>
      <div class="cp-card p-10 text-center text-sm font-semibold text-[#5C6470]">
        No registered patients found yet.
      </div>
    <?php else: ?>
      <!-- Desktop Clinical Table (>= 768px) -->
      <div class="hidden md:block cp-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs text-[#4B5563]">
            <thead class="bg-[#FAF7F2] text-[#182026] uppercase font-extrabold border-b border-[#E2D9CC] text-[11px] tracking-wider">
              <tr>
                <th class="py-3.5 px-4">Patient</th>
                <th class="py-3.5 px-4 text-right">MRN</th>
                <th class="py-3.5 px-4 text-right">Age / Sex</th>
                <th class="py-3.5 px-4">Blood</th>
                <th class="py-3.5 px-4 text-right">Mobile</th>
                <th class="py-3.5 px-4 text-right">Files</th>
                <th class="py-3.5 px-4 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[#E2D9CC]">
              <?php foreach ($recentPatients as $rp):
                $fullName = trim(($rp['name'] ?? '') . ' ' . ($rp['surname'] ?? '') . ' ' . ($rp['father_name'] ?? ''));
                if (empty($fullName)) $fullName = $rp['id'];
                $initials = cp_initials($fullName, 'PT');
                $ageLabel = !empty($rp['age']) && (string)$rp['age'] !== '0' ? ($rp['age'] . ' Y') : '--';
                $sexLabel = !empty($rp['gender']) ? $rp['gender'] : '';
              ?>
              <tr class="hover:bg-[#FAF7F2] transition">
                <td class="py-3.5 px-4">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-xs flex items-center justify-center shrink-0">
                      <?= htmlspecialchars($initials) ?>
                    </div>
                    <div class="min-w-0">
                      <div class="font-extrabold text-[#182026] text-sm truncate cp-phi-mask" title="<?= htmlspecialchars($fullName) ?>">
                        <?= htmlspecialchars($fullName) ?>
                      </div>
                      <?php if (!empty($rp['father_name'])): ?>
                      <div class="text-[11px] text-[#5C6470] truncate">
                        Father: <span class="cp-phi-mask"><?= htmlspecialchars($rp['father_name']) ?></span>
                      </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td class="py-3.5 px-4 text-right cp-mono cp-num font-bold text-[#182026] whitespace-nowrap">
                  <?= htmlspecialchars($rp['id']) ?>
                </td>
                <td class="py-3.5 px-4 text-right cp-num font-semibold text-[#182026] whitespace-nowrap">
                  <?= htmlspecialchars($ageLabel) ?><?= $sexLabel ? ' &bull; ' . htmlspecialchars($sexLabel) : '' ?>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <?php if (!empty($rp['blood_group'])): ?>
                    <span class="px-2 py-0.5 rounded-md bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] font-extrabold text-[11px]">
                      <?= htmlspecialchars($rp['blood_group']) ?>
                    </span>
                  <?php else: ?>
                    <span class="text-[#5C6470]">--</span>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-4 text-right cp-num whitespace-nowrap">
                  <?= !empty($rp['phone']) ? htmlspecialchars($rp['phone']) : '--' ?>
                </td>
                <td class="py-3.5 px-4 text-right cp-num font-extrabold text-[#182026] whitespace-nowrap">
                  <?= (int)$rp['files_count'] ?>
                </td>
                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                  <div class="inline-flex items-center justify-end gap-1.5">
                    <a
                      href="patient_profile.php?id=<?= urlencode($rp['id']) ?>&section=<?= $canViewFiles ? 'medical-file' : 'upload-files' ?>"
                      class="cp-btn cp-btn-primary !min-h-[34px] !px-3 !py-1 !text-[11px]"
                    >
                      <i class="fa-solid <?= $canViewFiles ? 'fa-file-medical' : 'fa-cloud-arrow-up' ?>"></i>
                      <span><?= $canViewFiles ? 'Case File' : 'Upload Scans' ?></span>
                    </a>
                    <a
                      href="patient_profile.php?id=<?= urlencode($rp['id']) ?>"
                      class="cp-btn cp-btn-secondary !min-h-[34px] !px-2.5 !py-1 !text-[11px]"
                      title="Patient Profile &amp; Details"
                    >
                      <i class="fa-solid fa-user"></i>
                      <span>Profile</span>
                    </a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Mobile Single-Column Medical File Cards (< 768px) -->
      <div class="md:hidden space-y-3">
        <?php foreach ($recentPatients as $rp):
          $fullName = trim(($rp['name'] ?? '') . ' ' . ($rp['surname'] ?? '') . ' ' . ($rp['father_name'] ?? ''));
          if (empty($fullName)) $fullName = $rp['id'];
          $initials = cp_initials($fullName, 'PT');
        ?>
        <article class="cp-card p-4 space-y-3.5">
          <div class="flex items-center justify-between gap-2">
            <span class="px-2 py-0.5 rounded-md bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] cp-mono cp-num text-[11px] font-bold">
              <?= htmlspecialchars($rp['id']) ?>
            </span>
            <div class="flex items-center gap-1.5">
              <span class="px-2 py-0.5 rounded-md bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] text-[11px] font-bold cp-num">
                <i class="fa-solid fa-file-medical text-[#A8432A] mr-1"></i><?= (int)$rp['files_count'] ?> files
              </span>
              <?php if (!empty($rp['blood_group'])): ?>
              <span class="px-2 py-0.5 rounded-md bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] text-[11px] font-extrabold">
                <?= htmlspecialchars($rp['blood_group']) ?>
              </span>
              <?php endif; ?>
            </div>
          </div>

          <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-sm flex items-center justify-center shrink-0">
              <?= htmlspecialchars($initials) ?>
            </div>
            <div class="min-w-0 flex-1">
              <h3 class="text-sm font-extrabold text-[#182026] truncate cp-phi-mask" title="<?= htmlspecialchars($fullName) ?>">
                <?= htmlspecialchars($fullName) ?>
              </h3>
              <p class="text-xs font-semibold text-[#4B5563] cp-num truncate mt-0.5">
                <?= htmlspecialchars($rp['phone'] ?: 'No phone') ?>
              </p>
            </div>
          </div>

          <div class="flex items-center gap-2 pt-2 border-t border-[#E2D9CC]">
            <a
              href="patient_profile.php?id=<?= urlencode($rp['id']) ?>&section=<?= $canViewFiles ? 'medical-file' : 'upload-files' ?>"
              class="cp-btn cp-btn-primary flex-1 !min-h-[44px] !text-xs"
            >
              <i class="fa-solid <?= $canViewFiles ? 'fa-file-medical' : 'fa-cloud-arrow-up' ?>"></i>
              <span><?= $canViewFiles ? 'Case File' : 'Upload Scans' ?></span>
            </a>
            <a
              href="patient_profile.php?id=<?= urlencode($rp['id']) ?>"
              class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 !text-xs"
              title="Patient Profile &amp; Details"
            >
              <i class="fa-solid fa-user"></i>
              <span>Profile</span>
            </a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

</div>

<script>
  let searchTimeout = null;
  const userCanViewFiles = <?php echo json_encode((bool)$canViewFiles); ?>;

  document.addEventListener('click', (e) => {
    const wrapper = document.getElementById('file-search-wrapper');
    const resultsBox = document.getElementById('file-search-results');
    if (wrapper && resultsBox && !wrapper.contains(e.target)) {
      resultsBox.classList.add('hidden');
    }
  });

  function searchPatientFiles(q) {
    clearTimeout(searchTimeout);
    const resultsBox = document.getElementById('file-search-results');
    const clearBtn = document.getElementById('clear-search-btn');

    if (!q || q.trim().length === 0) {
      resultsBox.classList.add('hidden');
      resultsBox.innerHTML = '';
      clearBtn.classList.add('hidden');
      return;
    }

    clearBtn.classList.remove('hidden');

    searchTimeout = setTimeout(async () => {
      resultsBox.classList.remove('hidden');
      if (window.HospitalPreloader && typeof window.HospitalPreloader.renderSkeleton === 'function') {
        window.HospitalPreloader.renderSkeleton(resultsBox, 'table', 3);
      }

      try {
        const res = await fetch(`api/patients.php?action=search&q=${encodeURIComponent(q.trim())}`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();

        const patients = data.patients || [];
        if (window.HospitalPreloader && typeof window.HospitalPreloader.clearSkeleton === 'function') {
          window.HospitalPreloader.clearSkeleton(resultsBox);
        }

        if (patients.length === 0) {
          resultsBox.innerHTML = `<div class="p-6 text-center text-xs text-[#5C6470] font-semibold">No patient records found matching "${escapeHtml(q)}".</div>`;
          resultsBox.classList.remove('hidden');
          return;
        }

        const targetSec = userCanViewFiles ? 'medical-file' : 'upload-files';
        const targetBtn = userCanViewFiles ? 'Open File' : 'Upload Scans';
        const targetIcon = userCanViewFiles ? 'fa-folder-open' : 'fa-cloud-arrow-up';

        resultsBox.innerHTML = patients.map(p => {
          const pName = `${p.name || ''} ${p.surname || ''} ${p.father_name || ''}`.trim() || p.id;
          return `
            <a href="patient_profile.php?id=${encodeURIComponent(p.id)}&section=${targetSec}" class="p-3.5 hover:bg-[#FAF7F2] transition flex items-center justify-between gap-3 group">
              <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] group-hover:bg-[#A8432A] group-hover:text-white font-extrabold text-xs flex items-center justify-center shrink-0 transition">
                  <i class="fa-solid ${targetIcon} text-xs"></i>
                </div>
                <div class="min-w-0">
                  <div class="text-xs font-extrabold text-[#182026] group-hover:text-[#A8432A] truncate cp-phi-mask">
                    ${escapeHtml(pName)}
                  </div>
                  <div class="text-[11px] text-[#5C6470] font-medium cp-num">
                    MRN: <span class="cp-mono font-bold text-[#182026]">${escapeHtml(p.id)}</span>
                    ${p.phone ? ` &bull; Phone: ${escapeHtml(p.phone)}` : ''}
                    ${p.blood_group ? ` &bull; Blood: <span class="font-bold text-[#C81E1E]">${escapeHtml(p.blood_group)}</span>` : ''}
                  </div>
                </div>
              </div>
              <div class="flex items-center gap-1.5 text-xs font-extrabold text-[#A8432A] shrink-0">
                <span>${targetBtn}</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
              </div>
            </a>
          `;
        }).join('');
        resultsBox.classList.remove('hidden');
      } catch (err) {
        console.error(err);
        if (window.HospitalPreloader && typeof window.HospitalPreloader.clearSkeleton === 'function') {
          window.HospitalPreloader.clearSkeleton(resultsBox);
        }
        resultsBox.innerHTML = `<div class="p-4 text-center text-xs font-semibold text-[#C81E1E]">Unable to search patient records right now. Please try again.</div>`;
        resultsBox.classList.remove('hidden');
      }
    }, 200);
  }

  function clearFileSearch() {
    const input = document.getElementById('patient-file-search');
    if (input) {
      input.value = '';
      input.focus();
    }
    const resultsBox = document.getElementById('file-search-results');
    if (resultsBox) {
      resultsBox.classList.add('hidden');
      resultsBox.innerHTML = '';
    }
    const clearBtn = document.getElementById('clear-search-btn');
    if (clearBtn) clearBtn.classList.add('hidden');
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
    });
  }
</script>

<?php include 'includes/footer.php'; ?>
