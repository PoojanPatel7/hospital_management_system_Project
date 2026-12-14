<?php
require_once 'auth.php';
include 'includes/header.php';
?>

<div class="space-y-5 sm:space-y-6 max-w-[1440px] mx-auto pb-10">
  <!-- Architectural Header & Search -->
  <section class="cp-card p-5 sm:p-7 space-y-5" data-cp-enter>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div class="space-y-2 max-w-2xl">
        <div class="flex flex-wrap items-center gap-2">
          <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Clinical Logbook</span>
          </span>
          <span id="history-count-badge" class="cp-pill cp-num bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
            Loading records...
          </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight leading-tight">
          Global Patient History
        </h1>
        <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
          Master chronological log of outpatient visits, inpatient admissions, bed allocations, and recorded clinical diagnoses.
        </p>
      </div>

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

        <a href="patient_file.php" class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 text-xs">
          <i class="fa-solid fa-folder-open text-[#A8432A]"></i>
          <span>Medical Files</span>
        </a>
      </div>
    </div>

    <!-- Search & Quick Status Filter Row (Immediately Interactive) -->
    <div class="pt-4 border-t border-[#E2D9CC] flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
      <div class="relative flex-1">
        <label for="patient-search-query" class="sr-only">Search patient history by MRN, name, or status</label>
        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-[#5C6470] text-sm pointer-events-none"></i>
        <input
          type="text"
          id="patient-search-query"
          oninput="handleHistorySearchInput()"
          onkeydown="if(event.key==='Enter'){event.preventDefault(); fetchPatientHistoryTable();}"
          placeholder="Search by Patient MRN, name, or visit status..."
          class="cp-input !pl-11 !pr-11 !min-h-[46px] bg-[#FAF7F2] focus:bg-white"
          autocomplete="off"
        >
        <button
          type="button"
          id="history-search-clear"
          onclick="clearHistorySearch()"
          aria-label="Clear search"
          class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg bg-white hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer"
        >
          <i class="fa-solid fa-xmark text-xs"></i>
        </button>
      </div>

      <!-- Status Filter Chips (Progressive Secondary Filter) -->
      <div class="flex flex-wrap items-center gap-1.5 shrink-0" role="group" aria-label="Filter visits by status">
        <button type="button" data-status-filter="all" onclick="setHistoryStatusFilter('all')" class="cp-btn !min-h-[40px] sm:!min-h-[38px] !px-3 !py-1.5 text-xs bg-[#182026] text-white border-[#182026]">
          All Visits
        </button>
        <button type="button" data-status-filter="admit" onclick="setHistoryStatusFilter('admit')" class="cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[38px] !px-3 !py-1.5 text-xs">
          Admitted / ICU
        </button>
        <button type="button" data-status-filter="reports" onclick="setHistoryStatusFilter('reports')" class="cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[38px] !px-3 !py-1.5 text-xs">
          Waiting Reports
        </button>
        <button type="button" data-status-filter="completed" onclick="setHistoryStatusFilter('completed')" class="cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[38px] !px-3 !py-1.5 text-xs">
          Completed
        </button>
      </div>
    </div>
  </section>

  <!-- Inline Geometry-Matched Skeleton Slot -->
  <div id="history-loading-skeleton" class="hidden" aria-live="polite"></div>

  <!-- Desktop Table View (>= 768px) -->
  <div id="history-desktop-table-wrap" class="hidden md:block cp-card overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs text-[#4B5563] min-w-[920px]">
        <thead class="bg-[#FAF7F2] text-[#182026] uppercase font-extrabold border-b border-[#E2D9CC] text-[11px] tracking-wider">
          <tr>
            <th class="py-3.5 px-4">Date &amp; Visit ID</th>
            <th class="py-3.5 px-4">Patient</th>
            <th class="py-3.5 px-4">Consultation</th>
            <th class="py-3.5 px-4">Doctor</th>
            <th class="py-3.5 px-4">Status / Outcome</th>
            <th class="py-3.5 px-4 text-right">Bed</th>
            <th class="py-3.5 px-4">Diagnoses</th>
            <th class="py-3.5 px-4 text-right">Action</th>
          </tr>
        </thead>
        <tbody id="patient-history-tbody" class="divide-y divide-[#E2D9CC]"></tbody>
      </table>
    </div>
  </div>

  <!-- Mobile Single-Column Medical Record Cards (< 768px) -->
  <div id="patient-history-mobile" class="md:hidden space-y-3"></div>
</div>

<script>
  let searchTimeout = null;
  let allHistoryRecords = [];
  let activeStatusFilter = 'all';

  window.addEventListener('DOMContentLoaded', () => {
    fetchPatientHistoryTable(true);
  });

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[m]);
  }

  function handleHistorySearchInput() {
    const q = (document.getElementById('patient-search-query')?.value || '').trim();
    const clearBtn = document.getElementById('history-search-clear');
    if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);

    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
      fetchPatientHistoryTable(false);
    }, 250);
  }

  function clearHistorySearch() {
    const input = document.getElementById('patient-search-query');
    if (input) {
      input.value = '';
      input.focus();
    }
    const clearBtn = document.getElementById('history-search-clear');
    if (clearBtn) clearBtn.classList.add('hidden');
    fetchPatientHistoryTable(false);
  }

  function setHistoryStatusFilter(filter) {
    activeStatusFilter = filter;
    document.querySelectorAll('[data-status-filter]').forEach((btn) => {
      const isSelected = btn.getAttribute('data-status-filter') === filter;
      btn.className = isSelected
        ? 'cp-btn !min-h-[40px] sm:!min-h-[38px] !px-3 !py-1.5 text-xs bg-[#182026] text-white border-[#182026]'
        : 'cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[38px] !px-3 !py-1.5 text-xs';
    });
    renderHistoryData(allHistoryRecords);
  }

  function setHistoryLoading(loading) {
    const skel = document.getElementById('history-loading-skeleton');
    const desktopWrap = document.getElementById('history-desktop-table-wrap');
    const mobileWrap = document.getElementById('patient-history-mobile');
    const badge = document.getElementById('history-count-badge');

    if (loading) {
      if (allHistoryRecords.length === 0) {
        if (badge) badge.textContent = 'Loading records...';
        if (desktopWrap) desktopWrap.classList.add('md:hidden');
        if (mobileWrap) mobileWrap.classList.add('hidden');
        if (skel) {
          skel.classList.remove('hidden');
          if (window.HospitalPreloader && typeof window.HospitalPreloader.renderSkeleton === 'function') {
            window.HospitalPreloader.renderSkeleton(skel, 'table', 5);
          }
        }
      } else {
        if (desktopWrap) desktopWrap.classList.add('opacity-50', 'pointer-events-none');
        if (mobileWrap) mobileWrap.classList.add('opacity-50', 'pointer-events-none');
      }
    } else {
      if (skel) {
        if (window.HospitalPreloader && typeof window.HospitalPreloader.clearSkeleton === 'function') {
          window.HospitalPreloader.clearSkeleton(skel);
        }
        skel.classList.add('hidden');
        skel.innerHTML = '';
      }
      if (desktopWrap) {
        desktopWrap.classList.remove('md:hidden', 'opacity-50', 'pointer-events-none');
      }
      if (mobileWrap) {
        mobileWrap.classList.remove('hidden', 'opacity-50', 'pointer-events-none');
      }
    }
  }

  async function fetchPatientHistoryTable(isInitial = false) {
    const q = (document.getElementById('patient-search-query')?.value || '').trim();
    if (window.HospitalPreloader) {
      HospitalPreloader.show({
        title: 'Global Patient History',
        subtitle: 'Loading patient visit logs & diagnoses...',
        target: allHistoryRecords.length === 0 ? 'history-loading-skeleton' : undefined,
        skeletonKind: 'table',
        skeletonCount: 5,
        onRetry: () => fetchPatientHistoryTable(isInitial)
      });
    }
    setHistoryLoading(true);

    try {
      const res = await fetch(`api/history.php?action=get_all_patients&q=${encodeURIComponent(q)}`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const data = await res.json();
      if (data.status === 'success') {
        allHistoryRecords = data.patients || [];
        setHistoryLoading(false);
        renderHistoryData(allHistoryRecords);
        if (window.HospitalPreloader) {
          HospitalPreloader.setSuccess(`Loaded ${allHistoryRecords.length} visit record${allHistoryRecords.length === 1 ? '' : 's'}.`);
        }
      } else {
        throw new Error(data.message || 'Unable to load history');
      }
    } catch (e) {
      console.error(e);
      setHistoryLoading(false);
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Unable to Load History',
          message: 'Could not retrieve patient visit records.',
          detail: e.message || 'Network error',
          onRetry: () => fetchPatientHistoryTable(isInitial)
        });
      }
      if (allHistoryRecords.length === 0) {
        renderHistoryError(e.message);
      } else if (typeof showToast === 'function') {
        showToast('Sync Warning', e.message || 'Failed to refresh records', 'error');
      }
    }
  }

  function renderHistoryError(msg) {
    const tbody = document.getElementById('patient-history-tbody');
    const mobileWrap = document.getElementById('patient-history-mobile');
    const safeMsg = escapeHtml(msg || 'Server connection interrupted.');

    if (tbody) {
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="py-12 px-4 text-center">
            <div class="max-w-md mx-auto space-y-3">
              <p class="text-xs font-bold text-[#C81E1E]"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Failed to load records (${safeMsg})</p>
              <button type="button" onclick="fetchPatientHistoryTable(false)" class="cp-btn cp-btn-primary !min-h-[38px] !text-xs">
                <i class="fa-solid fa-arrows-rotate"></i>
                <span>Retry</span>
              </button>
            </div>
          </td>
        </tr>
      `;
    }

    if (mobileWrap) {
      mobileWrap.innerHTML = `
        <div class="cp-card p-6 border-[#FCA5A5] bg-[#FEE2E2]/35 text-center space-y-3">
          <p class="text-xs font-extrabold text-[#C81E1E]"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Failed to load records</p>
          <p class="text-xs text-[#4B5563]">${safeMsg}</p>
          <button type="button" onclick="fetchPatientHistoryTable(false)" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
            <i class="fa-solid fa-arrows-rotate"></i>
            <span>Retry</span>
          </button>
        </div>
      `;
    }
  }

  function getStatusPillClasses(status) {
    const st = String(status || '');
    if (st === 'Waiting for Reports') {
      return 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]';
    }
    if (st.includes('Admit') || st.includes('ICU')) {
      return 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]';
    }
    return 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]';
  }

  function matchesStatusFilter(record) {
    if (activeStatusFilter === 'all') return true;
    const st = String(record.status || '').toLowerCase();
    if (activeStatusFilter === 'admit') {
      return st.includes('admit') || st.includes('icu') || Boolean(record.bed_number);
    }
    if (activeStatusFilter === 'reports') {
      return st.includes('waiting') || st.includes('report');
    }
    if (activeStatusFilter === 'completed') {
      return !st.includes('admit') && !st.includes('waiting');
    }
    return true;
  }

  function renderHistoryData(historyRecords) {
    const filtered = (historyRecords || []).filter(matchesStatusFilter);
    const badge = document.getElementById('history-count-badge');
    if (badge) {
      badge.textContent = `${filtered.length} visit record${filtered.length === 1 ? '' : 's'}`;
    }

    const tbody = document.getElementById('patient-history-tbody');
    const mobileWrap = document.getElementById('patient-history-mobile');

    if (filtered.length === 0) {
      if (tbody) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-14 text-[#5C6470] text-sm font-semibold">No history records found.</td></tr>`;
      }
      if (mobileWrap) {
        mobileWrap.innerHTML = `<div class="cp-card p-8 text-center text-sm font-semibold text-[#5C6470]">No history records found.</div>`;
      }
      return;
    }

    if (tbody) {
      tbody.innerHTML = filtered.map(h => {
        const statusColors = getStatusPillClasses(h.status);
        const dateText = h.date ? String(h.date).split(' ')[0] : '-';
        const diagList = Array.isArray(h.diagnoses) ? h.diagnoses : [];
        const diagText = diagList.length > 0 ? diagList.join(', ') : 'No diagnoses';
        const fullName = `${h.name || ''} ${h.surname || ''}`.trim() || h.patient_id;

        return `
          <tr class="hover:bg-[#FAF7F2] transition cursor-pointer group" onclick="window.location.href='patient_profile.php?id=${encodeURIComponent(h.patient_id)}'">
            <td class="py-3.5 px-4 whitespace-nowrap">
              <div class="font-bold text-[#182026] cp-num">${escapeHtml(dateText)}</div>
              <div class="text-[11px] cp-mono cp-num font-bold text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2 py-0.5 rounded inline-block mt-1">
                ${escapeHtml(h.appointment_code || '-')}
              </div>
            </td>
            <td class="py-3.5 px-4">
              <div class="font-extrabold text-[#182026] text-sm cp-phi-mask">${escapeHtml(fullName)}</div>
              <div class="text-[11px] text-[#5C6470] cp-mono cp-num mt-0.5">${escapeHtml(h.patient_id)}</div>
            </td>
            <td class="py-3.5 px-4 font-semibold text-[#182026]">${escapeHtml(h.type || '-')}</td>
            <td class="py-3.5 px-4 text-[#4B5563] font-medium">${escapeHtml(h.doctor_name || '-')}</td>
            <td class="py-3.5 px-4 whitespace-nowrap">
              <span class="cp-pill text-[11px] border ${statusColors}">
                ${escapeHtml(h.status || 'General Checkup')}
              </span>
            </td>
            <td class="py-3.5 px-4 text-right cp-mono cp-num font-extrabold ${h.bed_number ? 'text-[#C81E1E]' : 'text-[#5C6470]'} whitespace-nowrap">
              ${escapeHtml(h.bed_number || '-')}
            </td>
            <td class="py-3.5 px-4 text-[#4B5563] truncate max-w-[220px]" title="${escapeHtml(diagText)}">
              ${escapeHtml(diagText)}
            </td>
            <td class="py-3.5 px-4 text-right whitespace-nowrap" onclick="event.stopPropagation()">
              <a href="patient_profile.php?id=${encodeURIComponent(h.patient_id)}" class="cp-btn cp-btn-secondary group-hover:bg-[#182026] group-hover:text-white group-hover:border-[#182026] !min-h-[34px] !px-3.5 !py-1 !text-xs">
                <span>View Profile</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
              </a>
            </td>
          </tr>
        `;
      }).join('');
    }

    if (mobileWrap) {
      mobileWrap.innerHTML = filtered.map(h => {
        const statusColors = getStatusPillClasses(h.status);
        const dateText = h.date ? String(h.date).split(' ')[0] : '-';
        const diagList = Array.isArray(h.diagnoses) ? h.diagnoses : [];
        const diagText = diagList.length > 0 ? diagList.join(', ') : 'No diagnoses recorded';
        const fullName = `${h.name || ''} ${h.surname || ''}`.trim() || h.patient_id;

        return `
          <article class="cp-card p-4 space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="text-[11px] cp-mono cp-num font-bold text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2 py-0.5 rounded">
                    ${escapeHtml(h.appointment_code || '-')}
                  </span>
                  <span class="text-xs font-bold text-[#4B5563] cp-num">${escapeHtml(dateText)}</span>
                </div>
                <h3 class="text-base font-extrabold text-[#182026] mt-1.5 truncate cp-phi-mask">${escapeHtml(fullName)}</h3>
                <div class="text-[11px] cp-mono cp-num text-[#5C6470]">MRN: ${escapeHtml(h.patient_id)}</div>
              </div>

              <span class="cp-pill text-[10px] border shrink-0 ${statusColors}">
                ${escapeHtml(h.status || 'General Checkup')}
              </span>
            </div>

            <div class="bg-[#FAF7F2] rounded-xl p-3 border border-[#E2D9CC] space-y-1.5 text-xs">
              <div class="flex items-center justify-between gap-2">
                <span class="text-[#5C6470] font-semibold">Consultation</span>
                <span class="font-bold text-[#182026] text-right">${escapeHtml(h.type || '-')}</span>
              </div>
              <div class="flex items-center justify-between gap-2">
                <span class="text-[#5C6470] font-semibold">Doctor</span>
                <span class="font-bold text-[#182026] text-right">${escapeHtml(h.doctor_name || '-')}</span>
              </div>
              ${h.bed_number ? `
              <div class="flex items-center justify-between gap-2">
                <span class="text-[#5C6470] font-semibold">Bed</span>
                <span class="cp-mono cp-num font-extrabold text-[#C81E1E]">${escapeHtml(h.bed_number)}</span>
              </div>` : ''}
              <div class="pt-1.5 border-t border-[#E2D9CC]">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block">Diagnoses</span>
                <span class="text-[#182026] font-medium">${escapeHtml(diagText)}</span>
              </div>
            </div>

            <a href="patient_profile.php?id=${encodeURIComponent(h.patient_id)}" class="cp-btn cp-btn-ink w-full !min-h-[44px] text-xs">
              <span>View Patient Profile</span>
              <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </article>
        `;
      }).join('');
    }
  }
</script>

<?php include 'includes/footer.php'; ?>
