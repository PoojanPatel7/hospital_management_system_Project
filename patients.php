<?php
require_once 'auth.php';
include 'includes/header.php';
?>

<div class="space-y-5 sm:space-y-6">
  <!-- Architectural Directory Hero & Controls (Zero Watermarked Clutter) -->
  <section class="cp-card p-5 sm:p-7 space-y-5" data-cp-enter>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
      <div class="space-y-2 max-w-2xl">
        <div class="flex flex-wrap items-center gap-2">
          <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px]">
            <i class="fa-solid fa-address-book"></i>
            <span>Patient Registry</span>
          </span>
          <span id="patient-count-badge" class="cp-pill cp-num bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
            Loading directory...
          </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight leading-tight">
          Patient Directory
        </h1>
        <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
          Search registered patients by MRN, name, mobile number, or blood group to book visits, issue QR health cards, or open clinical dossiers.
        </p>
      </div>

      <!-- Primary Front-Desk Actions -->
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button
          type="button"
          data-cp-privacy-toggle
          onclick="toggleCarePulsePrivacy()"
          aria-pressed="false"
          class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 text-xs"
          title="Mask patient names on shared reception monitors"
        >
          <i class="fa-regular fa-eye-slash text-xs"></i>
          <span class="cp-privacy-label">Privacy: Off</span>
        </button>

        <button
          type="button"
          onclick="openQRScannerModal()"
          class="cp-btn cp-btn-secondary !min-h-[44px] !px-4 text-xs"
        >
          <i class="fa-solid fa-qrcode text-[#A8432A]"></i>
          <span>Scan QR</span>
        </button>

        <button type="button" onclick="openPatientRegisterModal({ onSuccess: () => { if (typeof loadPatients === 'function') loadPatients(); else window.location.reload(); } })" class="cp-btn cp-btn-primary !min-h-[44px] !px-4 text-xs">
          <i class="fa-solid fa-user-plus"></i>
          <span>Register Patient</span>
        </button>
      </div>
    </div>

    <!-- Search & Display Mode Bar (Always immediately interactive at mount) -->
    <div class="pt-4 border-t border-[#E2D9CC] flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
      <div class="relative flex-1">
        <label for="directory-search" class="sr-only">Search patients by name, MRN, or phone</label>
        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-[#5C6470] text-sm pointer-events-none"></i>
        <input
          type="text"
          id="directory-search"
          oninput="handleSearchInput()"
          onkeydown="if(event.key==='Enter'){event.preventDefault(); triggerSearchNow();}"
          placeholder="Search by patient name, MRN (e.g. CP-2026-001), mobile, or blood group..."
          class="cp-input !pl-11 !pr-11 !min-h-[46px]"
          autocomplete="off"
        >
        <button
          type="button"
          id="search-clear-btn"
          onclick="clearSearch()"
          aria-label="Clear search query"
          class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer"
        >
          <i class="fa-solid fa-xmark text-xs"></i>
        </button>
      </div>

      <!-- Desktop Grid vs Table Switcher (Mobile uses single-column triage cards automatically) -->
      <div class="hidden md:flex items-center bg-[#FAF7F2] p-1 rounded-xl border border-[#E2D9CC] shrink-0" role="group" aria-label="Directory layout view">
        <button
          type="button"
          id="btn-pat-view-grid"
          onclick="setPatDisplayMode('grid')"
          class="px-3.5 py-2 rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] text-xs font-extrabold flex items-center gap-2 transition cursor-pointer"
        >
          <i class="fa-solid fa-border-all text-[#A8432A]"></i>
          <span>Cards</span>
        </button>
        <button
          type="button"
          id="btn-pat-view-table"
          onclick="setPatDisplayMode('table')"
          class="px-3.5 py-2 rounded-lg text-[#4B5563] hover:text-[#182026] text-xs font-bold flex items-center gap-2 transition cursor-pointer"
        >
          <i class="fa-solid fa-table-list"></i>
          <span>Table</span>
        </button>
      </div>
    </div>
  </section>

  <!-- Inline Geometry-Matched Skeleton Slot (Non-blocking) -->
  <div id="pat-loading-skeleton" class="hidden" aria-live="polite"></div>

  <!-- Cards / Mobile Triage Grid View -->
  <div id="pat-container-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 transition-opacity duration-200"></div>

  <!-- Table View (Desktop multi-column table + Mobile triage fallback) -->
  <div id="pat-container-table" class="hidden transition-opacity duration-200">
    <!-- Desktop Clinical Table (>= 768px) -->
    <div class="hidden md:block cp-card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-[#4B5563]">
          <thead class="bg-[#FAF7F2] text-[#182026] uppercase font-extrabold border-b border-[#E2D9CC] text-[11px] tracking-wider">
            <tr>
              <th class="py-3.5 px-4">Patient</th>
              <th class="py-3.5 px-4 text-right">MRN</th>
              <th class="py-3.5 px-4 text-right">Age</th>
              <th class="py-3.5 px-4">Blood</th>
              <th class="py-3.5 px-4 text-right">Phone</th>
              <th class="py-3.5 px-4 text-right">Registered</th>
              <th class="py-3.5 px-4 text-right">Action</th>
            </tr>
          </thead>
          <tbody id="pat-table-tbody" class="divide-y divide-[#E2D9CC]"></tbody>
        </table>
      </div>
    </div>

    <!-- Mobile Triage Cards Fallback (< 768px) -->
    <div id="pat-mobile-cards" class="md:hidden space-y-3"></div>
  </div>

  <!-- Pagination Bar -->
  <div id="pat-pagination-bar" class="cp-card px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row items-center justify-between gap-3">
    <div class="text-xs font-semibold text-[#4B5563] cp-num">
      Showing <span id="pat-page-start" class="font-extrabold text-[#182026]">0</span> - <span id="pat-page-end" class="font-extrabold text-[#182026]">0</span> of <span id="pat-page-total" class="font-extrabold text-[#182026]">0</span> patients (<span class="cp-num">10</span> per page)
    </div>

    <div class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2">
      <button
        type="button"
        id="pat-btn-first"
        onclick="goToPage(1)"
        title="First Page"
        aria-label="First Page"
        class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !w-10 sm:!w-9 !p-0 text-xs cp-num"
      >
        <i class="fa-solid fa-angles-left"></i>
      </button>

      <button
        type="button"
        id="pat-btn-prev"
        onclick="goToPage(currentPage - 1)"
        title="Previous 10 Patients"
        class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !px-3 !py-1.5 text-xs"
      >
        <i class="fa-solid fa-chevron-left text-[10px]"></i>
        <span>Prev</span>
      </button>

      <div id="pat-page-numbers" class="flex items-center gap-1"></div>

      <button
        type="button"
        id="pat-btn-next"
        onclick="goToPage(currentPage + 1)"
        title="Next 10 Patients"
        class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !px-3 !py-1.5 text-xs"
      >
        <span>Next</span>
        <i class="fa-solid fa-chevron-right text-[10px]"></i>
      </button>

      <button
        type="button"
        id="pat-btn-last"
        onclick="goToPage(totalPages)"
        title="Last Page"
        aria-label="Last Page"
        class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !w-10 sm:!w-9 !p-0 text-xs cp-num"
      >
        <i class="fa-solid fa-angles-right"></i>
      </button>
    </div>
  </div>
</div>

<script>
  let allPatients = [];
  let displayMode = 'grid';
  let currentPage = 1;
  const pageSize = 10;
  let totalPatients = 0;
  let totalPages = 1;
  let isLoading = false;
  let searchDebounceTimer = null;

  window.addEventListener('DOMContentLoaded', () => {
    fetchPatients(1, true);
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

  function getPatientInitials(name, surname) {
    const clean = `${name || ''} ${surname || ''}`.trim();
    if (!clean) return 'PT';
    const parts = clean.split(/\s+/);
    if (parts.length >= 2) {
      return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
    }
    return clean.substring(0, 2).toUpperCase();
  }

  function extractPatientAge(p) {
    if (p.age !== undefined && p.age !== null && String(p.age).trim() !== '' && String(p.age).trim() !== '0') {
      return String(p.age).replace(/[^0-9]/g, '') || String(p.age).trim();
    }
    if (p.demographics) {
      const m = String(p.demographics).match(/(\d+)\s*Y/i);
      if (m) return m[1];
    }
    return '';
  }

  function extractPatientGender(p) {
    if (p.gender && String(p.gender).trim() !== '') return String(p.gender).trim();
    if (p.demographics) {
      const m = String(p.demographics).match(/\b(Male|Female|Other)\b/i);
      if (m) return m[1];
    }
    return '';
  }

  function setPatDisplayMode(mode) {
    displayMode = mode;
    const gridBtn = document.getElementById('btn-pat-view-grid');
    const tableBtn = document.getElementById('btn-pat-view-table');
    if (gridBtn) {
      gridBtn.className = mode === 'grid'
        ? 'px-3.5 py-2 rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] text-xs font-extrabold flex items-center gap-2 transition cursor-pointer'
        : 'px-3.5 py-2 rounded-lg text-[#4B5563] hover:text-[#182026] text-xs font-bold flex items-center gap-2 transition cursor-pointer';
    }
    if (tableBtn) {
      tableBtn.className = mode === 'table'
        ? 'px-3.5 py-2 rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] text-xs font-extrabold flex items-center gap-2 transition cursor-pointer'
        : 'px-3.5 py-2 rounded-lg text-[#4B5563] hover:text-[#182026] text-xs font-bold flex items-center gap-2 transition cursor-pointer';
    }

    document.getElementById('pat-container-grid').classList.toggle('hidden', mode !== 'grid');
    document.getElementById('pat-container-table').classList.toggle('hidden', mode !== 'table');
    renderPatients();
  }

  function handleSearchInput() {
    const rawQ = (document.getElementById('directory-search').value || '').trim();
    const clearBtn = document.getElementById('search-clear-btn');
    if (clearBtn) clearBtn.classList.toggle('hidden', rawQ.length === 0);

    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
      fetchPatients(1);
    }, 280);
  }

  function triggerSearchNow() {
    clearTimeout(searchDebounceTimer);
    fetchPatients(1);
  }

  function clearSearch() {
    const input = document.getElementById('directory-search');
    input.value = '';
    const clearBtn = document.getElementById('search-clear-btn');
    if (clearBtn) clearBtn.classList.add('hidden');
    clearTimeout(searchDebounceTimer);
    fetchPatients(1);
    input.focus();
  }

  function showLoadingUI(loading) {
    const grid = document.getElementById('pat-container-grid');
    const table = document.getElementById('pat-container-table');
    const skel = document.getElementById('pat-loading-skeleton');
    const badge = document.getElementById('patient-count-badge');
    const prevBtn = document.getElementById('pat-btn-prev');
    const nextBtn = document.getElementById('pat-btn-next');
    const firstBtn = document.getElementById('pat-btn-first');
    const lastBtn = document.getElementById('pat-btn-last');

    if (loading) {
      if (prevBtn) prevBtn.disabled = true;
      if (nextBtn) nextBtn.disabled = true;
      if (firstBtn) firstBtn.disabled = true;
      if (lastBtn) lastBtn.disabled = true;

      if (allPatients.length === 0) {
        if (badge) badge.textContent = 'Loading directory...';
        if (grid) grid.classList.add('hidden');
        if (table) table.classList.add('hidden');
        if (skel) {
          skel.classList.remove('hidden');
          if (window.HospitalPreloader && typeof window.HospitalPreloader.renderSkeleton === 'function') {
            window.HospitalPreloader.renderSkeleton(skel, 'table', 5);
          }
        }
      } else {
        if (grid) grid.classList.add('opacity-50', 'pointer-events-none');
        if (table) table.classList.add('opacity-50', 'pointer-events-none');
      }
    } else {
      if (skel) {
        if (window.HospitalPreloader && typeof window.HospitalPreloader.clearSkeleton === 'function') {
          window.HospitalPreloader.clearSkeleton(skel);
        }
        skel.classList.add('hidden');
        skel.innerHTML = '';
      }
      if (grid) {
        grid.classList.remove('opacity-50', 'pointer-events-none');
        grid.classList.toggle('hidden', displayMode !== 'grid');
      }
      if (table) {
        table.classList.remove('opacity-50', 'pointer-events-none');
        table.classList.toggle('hidden', displayMode !== 'table');
      }
    }
  }

  async function fetchPatients(page = 1, isInitial = false) {
    if (isLoading) return;
    isLoading = true;
    currentPage = page;

    if (window.HospitalPreloader) {
      HospitalPreloader.show({
        title: 'Patient Directory',
        subtitle: 'Retrieving registered patients & MRN profiles...',
        target: allPatients.length === 0 ? 'pat-loading-skeleton' : undefined,
        skeletonKind: 'table',
        skeletonCount: 5,
        onRetry: () => fetchPatients(page, isInitial)
      });
    }
    showLoadingUI(true);

    const searchVal = (document.getElementById('directory-search')?.value || '').trim();

    try {
      const res = await fetch(`api/patients.php?action=get_all&page=${encodeURIComponent(page)}&limit=${pageSize}&search=${encodeURIComponent(searchVal)}`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const data = await res.json();
      if (data.status === 'success') {
        allPatients = data.patients || [];
        totalPatients = Number(data.total ?? allPatients.length);
        totalPages = Math.max(1, Number(data.total_pages ?? Math.ceil(totalPatients / pageSize)));
        currentPage = Math.min(Math.max(1, Number(data.page ?? page)), totalPages);
        showLoadingUI(false);
        renderPatients();
        renderPagination();
        if (window.HospitalPreloader) {
          HospitalPreloader.setSuccess(`Synchronized ${totalPatients} registered patient${totalPatients === 1 ? '' : 's'}.`);
        }
        if (isInitial && window.CarePulseMotion) {
          CarePulseMotion.staggerEnter('#pat-container-grid > div[data-cp-enter]');
        }
      } else {
        throw new Error(data.message || 'Failed to fetch patients');
      }
    } catch (e) {
      console.error(e);
      showLoadingUI(false);
      if (window.HospitalPreloader) {
        HospitalPreloader.showError({
          title: 'Unable to Load Patients',
          message: 'Could not connect to the patient database directory.',
          detail: e.message || 'Network request failed',
          onRetry: () => fetchPatients(page, isInitial)
        });
      }
      if (allPatients.length === 0) {
        renderInlinePatientError(e.message);
      } else if (typeof showToast === 'function') {
        showToast('Sync Warning', e.message || 'Unable to refresh directory', 'error');
      }
    } finally {
      isLoading = false;
    }
  }

  function renderInlinePatientError(msg) {
    const grid = document.getElementById('pat-container-grid');
    const tableBody = document.getElementById('pat-table-tbody');
    const mobileCards = document.getElementById('pat-mobile-cards');
    const safeMsg = escapeHtml(msg || 'Network connection failed or server is slow to respond.');
    const errHtml = `
      <div class="col-span-full cp-card p-7 border-[#FCA5A5] bg-[#FEE2E2]/35 text-center max-w-md mx-auto my-4">
        <div class="w-12 h-12 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-xl mx-auto mb-3">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 class="text-sm font-extrabold text-[#182026] mb-1">Failed to Load Patient Records</h3>
        <p class="text-xs text-[#4B5563] mb-4 leading-relaxed">${safeMsg}</p>
        <div class="flex items-center justify-center gap-2">
          <button type="button" onclick="fetchPatients(currentPage)" class="cp-btn cp-btn-primary !min-h-[40px] !text-xs">
            <i class="fa-solid fa-arrows-rotate"></i>
            <span>Retry</span>
          </button>
          <button type="button" onclick="window.location.reload()" class="cp-btn cp-btn-secondary !min-h-[40px] !text-xs">
            <i class="fa-solid fa-rotate-right"></i>
            <span>Reload</span>
          </button>
        </div>
      </div>
    `;
    if (grid) grid.innerHTML = errHtml;
    if (mobileCards) mobileCards.innerHTML = errHtml;
    if (tableBody) {
      tableBody.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-xs text-[#4B5563]"><div class="max-w-md mx-auto space-y-3"><p class="font-bold text-[#C81E1E]"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Failed to fetch records (${safeMsg})</p><button type="button" onclick="fetchPatients(currentPage)" class="cp-btn cp-btn-primary !min-h-[36px] !text-xs"><i class="fa-solid fa-arrows-rotate"></i> Retry</button></div></td></tr>`;
    }
  }

  function goToPage(page) {
    if (page < 1 || page > totalPages || page === currentPage || isLoading) return;
    fetchPatients(page);
    const container = document.getElementById('pat-container-grid') || document.getElementById('pat-container-table');
    if (container) {
      window.scrollTo({
        top: Math.max(0, container.getBoundingClientRect().top + window.pageYOffset - 120),
        behavior: 'smooth'
      });
    }
  }

  function renderPagination() {
    const startSpan = document.getElementById('pat-page-start');
    const endSpan = document.getElementById('pat-page-end');
    const totalSpan = document.getElementById('pat-page-total');
    const prevBtn = document.getElementById('pat-btn-prev');
    const nextBtn = document.getElementById('pat-btn-next');
    const firstBtn = document.getElementById('pat-btn-first');
    const lastBtn = document.getElementById('pat-btn-last');
    const numbersContainer = document.getElementById('pat-page-numbers');

    const start = totalPatients === 0 ? 0 : (currentPage - 1) * pageSize + 1;
    const end = Math.min(currentPage * pageSize, totalPatients);

    if (startSpan) startSpan.textContent = start;
    if (endSpan) endSpan.textContent = end;
    if (totalSpan) totalSpan.textContent = totalPatients;

    if (prevBtn) prevBtn.disabled = (currentPage <= 1 || isLoading);
    if (nextBtn) nextBtn.disabled = (currentPage >= totalPages || isLoading);
    if (firstBtn) firstBtn.disabled = (currentPage <= 1 || isLoading);
    if (lastBtn) lastBtn.disabled = (currentPage >= totalPages || isLoading);

    if (numbersContainer) {
      numbersContainer.innerHTML = '';
      if (totalPages <= 1) {
        numbersContainer.innerHTML = `<span class="w-9 h-9 rounded-lg bg-[#FCEEE9] text-[#A8432A] text-xs font-extrabold border border-[#F2C9BE] flex items-center justify-center cp-num">1</span>`;
        return;
      }

      const maxVisible = 5;
      let startPage = Math.max(1, currentPage - 2);
      let endPage = Math.min(totalPages, startPage + maxVisible - 1);
      if (endPage - startPage < maxVisible - 1) {
        startPage = Math.max(1, endPage - maxVisible + 1);
      }

      if (startPage > 1) {
        numbersContainer.innerHTML += `<button type="button" onclick="goToPage(1)" class="w-9 h-9 rounded-lg border border-[#E2D9CC] bg-white hover:bg-[#FAF7F2] text-[#182026] text-xs font-bold transition flex items-center justify-center cp-num cursor-pointer">1</button>`;
        if (startPage > 2) {
          numbersContainer.innerHTML += `<span class="px-1 text-[#5C6470] text-xs">...</span>`;
        }
      }

      for (let p = startPage; p <= endPage; p++) {
        if (p === currentPage) {
          numbersContainer.innerHTML += `<button type="button" aria-current="page" class="w-9 h-9 rounded-lg bg-[#A8432A] text-white text-xs font-extrabold cursor-default flex items-center justify-center cp-num">${p}</button>`;
        } else {
          numbersContainer.innerHTML += `<button type="button" onclick="goToPage(${p})" class="w-9 h-9 rounded-lg border border-[#E2D9CC] bg-white hover:bg-[#FAF7F2] text-[#182026] text-xs font-bold transition flex items-center justify-center cp-num cursor-pointer">${p}</button>`;
        }
      }

      if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
          numbersContainer.innerHTML += `<span class="px-1 text-[#5C6470] text-xs">...</span>`;
        }
        numbersContainer.innerHTML += `<button type="button" onclick="goToPage(${totalPages})" class="w-9 h-9 rounded-lg border border-[#E2D9CC] bg-white hover:bg-[#FAF7F2] text-[#182026] text-xs font-bold transition flex items-center justify-center cp-num cursor-pointer">${totalPages}</button>`;
      }
    }
  }

  function buildPatientCardHtml(p) {
    const fullName = `${p.name || ''} ${p.surname || ''}`.trim() || p.id;
    const initials = getPatientInitials(p.name, p.surname);
    const ageVal = extractPatientAge(p);
    const genderVal = extractPatientGender(p);
    const phoneDigits = p.phone ? String(p.phone).replace(/[^0-9+]/g, '') : '';
    const emDigits = p.emergency_contact_phone ? String(p.emergency_contact_phone).replace(/[^0-9+]/g, '') : '';
    const ageGenderText = [ageVal ? `${ageVal} Y` : '', genderVal].filter(Boolean).join(' • ') || (p.demographics || 'Demographics N/A');

    return `
      <article class="cp-card cp-card-interactive p-4 sm:p-5 flex flex-col justify-between gap-4" data-cp-enter>
        <div class="space-y-3.5">
          <!-- Top Row: Monogram + Identity + Quick Edit/Delete -->
          <div class="flex items-start gap-3">
            <div class="w-12 h-12 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center font-extrabold text-base shrink-0">
              ${escapeHtml(initials)}
            </div>

            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between gap-1.5 mb-1">
                <span class="px-2 py-0.5 rounded-md bg-[#FAF7F2] text-[#182026] cp-mono cp-num text-[11px] font-bold border border-[#E2D9CC]">
                  ${escapeHtml(p.id)}
                </span>
                <div class="flex items-center gap-1 shrink-0">
                  <button
                    type="button"
                    data-id="${escapeHtml(p.id)}"
                    onclick="editPatient(this.dataset.id)"
                    class="min-w-[44px] min-h-[44px] md:w-8 md:h-8 md:min-w-0 md:min-h-0 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer"
                    title="Edit Patient"
                    aria-label="Edit ${escapeHtml(fullName)}"
                  >
                    <i class="fa-solid fa-pen text-[11px]"></i>
                  </button>
                  <button
                    type="button"
                    data-id="${escapeHtml(p.id)}"
                    onclick="triggerDeleteById(this.dataset.id)"
                    class="min-w-[44px] min-h-[44px] md:w-8 md:h-8 md:min-w-0 md:min-h-0 rounded-lg bg-[#FEE2E2]/70 hover:bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center transition cursor-pointer"
                    title="Delete Patient"
                    aria-label="Delete ${escapeHtml(fullName)}"
                  >
                    <i class="fa-solid fa-trash text-[11px]"></i>
                  </button>
                </div>
              </div>

              <h3 class="font-extrabold text-[#182026] text-base leading-snug truncate cp-phi-mask" title="${escapeHtml(fullName)}">
                ${escapeHtml(fullName)}
              </h3>

              <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px] font-semibold text-[#4B5563]">
                <span class="cp-num">${escapeHtml(ageGenderText)}</span>
                ${p.blood_group ? `<span class="text-[#CBBFA9]">&bull;</span><span class="px-1.5 py-0.5 rounded bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] font-extrabold text-[10px]">${escapeHtml(p.blood_group)}</span>` : ''}
                ${p.visit_count != null ? `<span class="text-[#CBBFA9]">&bull;</span><span class="cp-num font-bold text-[#0F6B58]">${escapeHtml(p.visit_count)} visits</span>` : ''}
              </div>
            </div>
          </div>

          <!-- Clinical Contact Ledger -->
          <div class="bg-[#FAF7F2] rounded-xl p-3.5 border border-[#E2D9CC] space-y-2 text-xs">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[#5C6470] font-semibold flex items-center gap-1.5 shrink-0">
                <i class="fa-solid fa-phone text-[11px] text-[#0F6B58] w-3.5 text-center"></i>
                <span>Mobile</span>
              </span>
              ${phoneDigits
                ? `<a href="tel:${escapeHtml(phoneDigits)}" class="cp-num font-bold text-[#0F6B58] hover:underline truncate">${escapeHtml(p.phone)}</a>`
                : `<span class="cp-num font-semibold text-[#5C6470]">N/A</span>`}
            </div>

            <div class="flex items-center justify-between gap-2">
              <span class="text-[#5C6470] font-semibold flex items-center gap-1.5 shrink-0">
                <i class="fa-solid fa-user-tie text-[11px] text-[#5C6470] w-3.5 text-center"></i>
                <span>Father</span>
              </span>
              <span class="font-bold text-[#182026] truncate text-right cp-phi-mask" title="${escapeHtml(p.father_name || '')}">${escapeHtml(p.father_name || 'N/A')}</span>
            </div>

            <div class="pt-2 border-t border-[#E2D9CC] flex items-center justify-between gap-2">
              <span class="text-[#5C6470] font-semibold flex items-center gap-1.5 shrink-0">
                <i class="fa-solid fa-truck-medical text-[11px] text-[#A8432A] w-3.5 text-center"></i>
                <span>Emergency</span>
              </span>
              <div class="text-right min-w-0">
                <div class="font-bold text-[#182026] truncate cp-phi-mask">${escapeHtml(p.emergency_contact_name || 'N/A')}</div>
                ${emDigits ? `<a href="tel:${escapeHtml(emDigits)}" class="cp-num font-bold text-[#A8432A] hover:underline block text-[11px]">${escapeHtml(p.emergency_contact_phone)}</a>` : ''}
              </div>
            </div>
          </div>
        </div>

        <!-- Touch-Friendly Action Row -->
        <div class="flex items-center gap-2 pt-1">
          <button
            type="button"
            data-id="${escapeHtml(p.id)}"
            onclick="triggerBookingById(this.dataset.id)"
            class="cp-btn cp-btn-pine flex-1 !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs"
          >
            <i class="fa-solid fa-calendar-plus"></i>
            <span>Book</span>
          </button>

          <button
            type="button"
            data-id="${escapeHtml(p.id)}"
            onclick="showPatientQRCode(this.dataset.id)"
            class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs"
            title="Lifetime Patient QR Card"
          >
            <i class="fa-solid fa-qrcode text-[#A8432A]"></i>
            <span>QR</span>
          </button>

          <a
            href="patient_profile.php?id=${encodeURIComponent(p.id)}"
            class="cp-btn cp-btn-ink flex-1 !min-h-[44px] sm:!min-h-[38px] !px-3 !text-xs"
          >
            <span>Profile</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
          </a>
        </div>
      </article>
    `;
  }

  function renderPatients() {
    const badge = document.getElementById('patient-count-badge');
    const searchVal = (document.getElementById('directory-search')?.value || '').trim();
    if (badge) {
      if (totalPatients === 0) {
        badge.textContent = '0 patients found';
      } else if (searchVal.length > 0) {
        badge.textContent = `Found ${totalPatients} patient${totalPatients === 1 ? '' : 's'} (Page ${currentPage} of ${totalPages})`;
      } else {
        badge.textContent = `${totalPatients} patient${totalPatients === 1 ? '' : 's'} (Page ${currentPage} of ${totalPages})`;
      }
    }

    const emptyHtml = `
      <div class="col-span-full cp-card py-14 px-6 text-center text-[#4B5563]">
        <div class="w-12 h-12 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-xl mx-auto mb-3">
          <i class="fa-solid fa-user-slash"></i>
        </div>
        <p class="text-sm font-extrabold text-[#182026]">No patients match this search</p>
        <p class="text-xs text-[#5C6470] mt-1">Try another MRN, partial name, or 10-digit phone number.</p>
      </div>
    `;

    if (displayMode === 'grid') {
      const grid = document.getElementById('pat-container-grid');
      if (allPatients.length === 0) {
        grid.innerHTML = emptyHtml;
        return;
      }
      grid.innerHTML = allPatients.map(buildPatientCardHtml).join('');
    } else {
      const tbody = document.getElementById('pat-table-tbody');
      const mobileCards = document.getElementById('pat-mobile-cards');
      if (allPatients.length === 0) {
        if (tbody) {
          tbody.innerHTML = `<tr><td colspan="7" class="text-center text-[#5C6470] py-14 text-sm font-semibold"><i class="fa-solid fa-user-slash text-xl inline-block mr-2"></i>No patients found.</td></tr>`;
        }
        if (mobileCards) mobileCards.innerHTML = emptyHtml;
        return;
      }

      if (tbody) {
        tbody.innerHTML = allPatients.map(p => {
          const fullName = `${p.name || ''} ${p.surname || ''}`.trim() || p.id;
          const initials = getPatientInitials(p.name, p.surname);
          const ageVal = extractPatientAge(p);
          const genderVal = extractPatientGender(p);
          const phoneDigits = p.phone ? String(p.phone).replace(/[^0-9+]/g, '') : '';
          return `
            <tr class="hover:bg-[#FAF7F2] transition">
              <td class="py-3.5 px-4">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-9 h-9 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-extrabold text-xs flex items-center justify-center shrink-0">
                    ${escapeHtml(initials)}
                  </div>
                  <div class="min-w-0">
                    <div class="font-extrabold text-[#182026] text-sm truncate cp-phi-mask">${escapeHtml(fullName)}</div>
                    <div class="text-[11px] text-[#5C6470] truncate">
                      ${p.father_name ? `Father: <span class="cp-phi-mask">${escapeHtml(p.father_name)}</span>` : 'Father: N/A'}${genderVal ? ` &bull; ${escapeHtml(genderVal)}` : ''}
                    </div>
                  </div>
                </div>
              </td>
              <td class="py-3.5 px-4 text-right cp-mono cp-num font-bold text-[#182026] whitespace-nowrap">${escapeHtml(p.id)}</td>
              <td class="py-3.5 px-4 text-right cp-num font-bold text-[#182026] whitespace-nowrap">${ageVal ? `${escapeHtml(ageVal)} Y` : '--'}</td>
              <td class="py-3.5 px-4 whitespace-nowrap">
                ${p.blood_group
                  ? `<span class="px-2 py-0.5 rounded-md bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] font-extrabold text-[11px]">${escapeHtml(p.blood_group)}</span>`
                  : `<span class="text-[#5C6470]">--</span>`}
              </td>
              <td class="py-3.5 px-4 text-right cp-num whitespace-nowrap">
                ${phoneDigits
                  ? `<a href="tel:${escapeHtml(phoneDigits)}" class="font-bold text-[#0F6B58] hover:underline">${escapeHtml(p.phone)}</a>`
                  : `<span class="text-[#5C6470]">--</span>`}
              </td>
              <td class="py-3.5 px-4 text-right cp-num text-[#4B5563] whitespace-nowrap">${escapeHtml(p.reg_date || '-')}</td>
              <td class="py-3.5 px-4 text-right whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-1.5">
                  <button type="button" data-id="${escapeHtml(p.id)}" onclick="showPatientQRCode(this.dataset.id)" class="cp-btn cp-btn-secondary !min-h-[32px] !px-2.5 !py-1 !text-[11px]" title="Lifetime QR Card">
                    <i class="fa-solid fa-qrcode text-[#A8432A]"></i>
                    <span>QR</span>
                  </button>
                  <button type="button" data-id="${escapeHtml(p.id)}" onclick="triggerBookingById(this.dataset.id)" class="cp-btn cp-btn-pine !min-h-[32px] !px-2.5 !py-1 !text-[11px]">
                    Book
                  </button>
                  <a href="patient_profile.php?id=${encodeURIComponent(p.id)}" class="cp-btn cp-btn-ink !min-h-[32px] !px-2.5 !py-1 !text-[11px]">
                    Profile
                  </a>
                  <button type="button" data-id="${escapeHtml(p.id)}" onclick="editPatient(this.dataset.id)" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] inline-flex items-center justify-center transition cursor-pointer" title="Edit Patient">
                    <i class="fa-solid fa-pen text-[11px]"></i>
                  </button>
                  <button type="button" data-id="${escapeHtml(p.id)}" onclick="triggerDeleteById(this.dataset.id)" class="w-8 h-8 rounded-lg bg-[#FEE2E2]/70 hover:bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] inline-flex items-center justify-center transition cursor-pointer" title="Delete Patient">
                    <i class="fa-solid fa-trash text-[11px]"></i>
                  </button>
                </div>
              </td>
            </tr>
          `;
        }).join('');
      }

      if (mobileCards) {
        mobileCards.innerHTML = allPatients.map(buildPatientCardHtml).join('');
      }
    }
  }

  function triggerBookingById(id) {
    const p = allPatients.find(x => String(x.id) === String(id));
    if (!p) return;
    openBookingModal(p.id, p.name || '', p.surname || '');
  }

  function triggerDeleteById(id) {
    const p = allPatients.find(x => String(x.id) === String(id));
    if (!p) return;
    promptDeletePatient(p.id, `${p.name || ''} ${p.surname || ''}`.trim());
  }

  // --- Edit Patient Logic ---
  let editPatId = null;
  let editModalOpenerEl = null;

  function getEditModalFocusable(modal) {
    if (!modal) return [];
    const selector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    return Array.from(modal.querySelectorAll(selector)).filter(el => {
      if (el.closest('.hidden')) return false;
      const style = window.getComputedStyle(el);
      return style.display !== 'none' && style.visibility !== 'hidden';
    });
  }

  function closeEditPatientModal(restoreFocus = true) {
    const modal = document.getElementById('modal-edit-patient');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    if (restoreFocus && editModalOpenerEl && typeof editModalOpenerEl.focus === 'function' && editModalOpenerEl.isConnected) {
      try { editModalOpenerEl.focus(); } catch (e) {}
    }
    editModalOpenerEl = null;
  }

  function editPatient(id) {
    const p = allPatients.find(x => String(x.id) === String(id));
    if (!p) return;

    const modal = document.getElementById('modal-edit-patient');
    const activeEl = document.activeElement;
    const fallbackTarget = (typeof window.event !== 'undefined' && window.event && window.event.target instanceof Element)
      ? window.event.target.closest('button, a, [tabindex]')
      : null;
    if (activeEl instanceof HTMLElement && activeEl !== document.body && (!modal || !modal.contains(activeEl))) {
      editModalOpenerEl = activeEl;
    } else if (fallbackTarget instanceof HTMLElement && (!modal || !modal.contains(fallbackTarget))) {
      editModalOpenerEl = fallbackTarget;
    } else {
      editModalOpenerEl = null;
    }

    editPatId = id;
    document.getElementById('edit-pat-name').value = p.name || '';
    document.getElementById('edit-pat-surname').value = p.surname || '';
    document.getElementById('edit-pat-father').value = p.father_name || '';
    document.getElementById('edit-pat-phone').value = p.phone || '';

    let age = p.age && String(p.age) !== '0' ? String(p.age) : '';
    let gender = p.gender || '';
    let blood = p.blood_group || '';
    if (p.demographics) {
      const parts = p.demographics.split(',').map(s => s.trim());
      parts.forEach(part => {
        if (!age && (part.endsWith('Y') || part.endsWith('y'))) age = part.replace(/[^0-9]/g, '');
        if (!gender && (part === 'Male' || part === 'Female' || part === 'Other')) gender = part;
        if (!blood && (part.includes('+') || part.includes('-'))) blood = part;
      });
    }

    document.getElementById('edit-pat-age').value = age;
    document.getElementById('edit-pat-gender').value = gender;
    document.getElementById('edit-pat-blood').value = blood;
    document.getElementById('edit-pat-em-name').value = p.emergency_contact_name || '';
    document.getElementById('edit-pat-em-phone').value = p.emergency_contact_phone || '';

    if (modal) {
      modal.classList.remove('hidden');
      const nameInput = document.getElementById('edit-pat-name');
      const focusables = getEditModalFocusable(modal);
      if (nameInput && typeof nameInput.focus === 'function') {
        nameInput.focus();
      } else if (focusables.length > 0) {
        focusables[0].focus();
      } else {
        modal.setAttribute('tabindex', '-1');
        modal.focus();
      }
    }
  }

  document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('modal-edit-patient');
    if (!modal || modal.classList.contains('hidden')) return;
    const confirmModal = document.getElementById('modal-confirm-global');
    if (confirmModal && !confirmModal.classList.contains('hidden')) return;

    if (e.key === 'Escape') {
      e.preventDefault();
      closeEditPatientModal(true);
    } else if (e.key === 'Tab') {
      const focusables = getEditModalFocusable(modal);
      if (!focusables.length) {
        e.preventDefault();
        modal.setAttribute('tabindex', '-1');
        modal.focus();
        return;
      }
      const first = focusables[0];
      const last = focusables[focusables.length - 1];
      const active = document.activeElement;
      if (!modal.contains(active)) {
        e.preventDefault();
        (e.shiftKey ? last : first).focus();
        return;
      }
      if (e.shiftKey) {
        if (active === first || active === modal) {
          e.preventDefault();
          last.focus();
        }
      } else if (active === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  function handleEditPatient(e) {
    e.preventDefault();

    const payload = {
      id: editPatId,
      name: document.getElementById('edit-pat-name').value.trim(),
      surname: document.getElementById('edit-pat-surname').value.trim(),
      father: document.getElementById('edit-pat-father').value.trim(),
      phone: document.getElementById('edit-pat-phone').value.trim(),
      age: document.getElementById('edit-pat-age').value.trim(),
      gender: document.getElementById('edit-pat-gender').value.trim(),
      blood_group: document.getElementById('edit-pat-blood').value.trim(),
      emergency_contact_name: document.getElementById('edit-pat-em-name').value.trim(),
      emergency_contact_phone: document.getElementById('edit-pat-em-phone').value.trim()
    };

    const html = `
      <div class="grid grid-cols-3 gap-2 border-b border-[#E2D9CC] pb-2"><span class="font-bold text-[#4B5563]">Name:</span> <span class="col-span-2 font-bold text-[#182026]">${escapeHtml(payload.name)} ${escapeHtml(payload.surname)}</span></div>
      <div class="grid grid-cols-3 gap-2 border-b border-[#E2D9CC] pb-2"><span class="font-bold text-[#4B5563]">Demographics:</span> <span class="col-span-2 font-semibold text-[#182026] cp-num">${payload.age ? escapeHtml(payload.age) + ' Y, ' : ''}${escapeHtml(payload.gender)} (Blood: ${escapeHtml(payload.blood_group || 'N/A')})</span></div>
      <div class="grid grid-cols-3 gap-2 border-b border-[#E2D9CC] pb-2"><span class="font-bold text-[#4B5563]">Phone:</span> <span class="col-span-2 font-semibold text-[#182026] cp-num">${escapeHtml(payload.phone || 'N/A')}</span></div>
      <div class="grid grid-cols-3 gap-2"><span class="font-bold text-[#4B5563]">Em. Contact:</span> <span class="col-span-2 font-semibold text-[#182026] cp-num">${escapeHtml(payload.emergency_contact_name || 'N/A')} (${escapeHtml(payload.emergency_contact_phone || '--')})</span></div>
    `;

    closeEditPatientModal(false);

    openConfirmModal('Confirm Edit', 'Verify the updated patient details.', html, async () => {
      try {
        const res = await fetch('api/patients.php?action=update', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.status === 'success') {
          showToast('Success', 'Patient updated successfully.');
          fetchPatients(currentPage);
        } else {
          showToast('Error', data.message, 'error');
        }
      } catch (err) {
        console.error(err);
        showToast('Error', 'Network error occurred while updating.', 'error');
      }
    });
  }

  let deletePatId = null;
  function promptDeletePatient(id, name) {
    deletePatId = id;
    const html = `
      <div class="text-[#C81E1E] font-bold mb-2">Warning: This action cannot be undone.</div>
      <div class="font-bold text-[#182026]">You are about to delete Patient: ${escapeHtml(name)} (<span class="cp-mono cp-num">${escapeHtml(id)}</span>)</div>
      <p class="text-sm text-[#4B5563] mt-1">This will permanently remove their profile and all associated files and clinical history.</p>
    `;
    openConfirmModal('Delete Patient', 'Are you absolutely sure?', html, executeDeletePatient, 'danger');
  }

  async function executeDeletePatient() {
    try {
      const res = await fetch(`api/patients.php?action=delete&id=${encodeURIComponent(deletePatId)}`);
      const data = await res.json();
      if (data.status === 'success') {
        showToast('Deleted', 'Patient removed successfully');
        if (allPatients.length <= 1 && currentPage > 1) {
          fetchPatients(currentPage - 1);
        } else {
          fetchPatients(currentPage);
        }
      } else {
        showToast('Error', data.message, 'error');
      }
    } catch (e) {
      console.error(e);
      showToast('Error', 'Network error occurred while deleting.', 'error');
    }
  }
</script>

<!-- Edit Patient Modal -->
<div id="modal-edit-patient" onclick="if(event.target===this) closeEditPatientModal()" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4 bg-[#182026]/65 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="edit-patient-modal-title">
  <div class="cp-card bg-white rounded-2xl max-w-2xl w-full p-5 sm:p-8 relative my-8 shadow-2xl border border-[#E2D9CC]">
    <button
      type="button"
      onclick="closeEditPatientModal()"
      aria-label="Close edit patient modal"
      class="absolute top-4 right-4 min-w-[44px] min-h-[44px] sm:w-9 sm:h-9 sm:min-w-0 sm:min-h-0 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer"
    >
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-5 pb-3 border-b border-[#E2D9CC] pr-10">
      <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-user-pen"></i>
      </div>
      <div>
        <h3 id="edit-patient-modal-title" class="text-lg font-extrabold text-[#182026]">Edit Patient Profile</h3>
        <p class="text-xs text-[#5C6470]">Update full patient demographics and emergency contacts.</p>
      </div>
    </div>

    <form onsubmit="handleEditPatient(event)" class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label for="edit-pat-name" class="block text-xs font-bold text-[#182026] mb-1.5">First Name *</label>
        <input type="text" id="edit-pat-name" required class="cp-input">
      </div>
      <div>
        <label for="edit-pat-surname" class="block text-xs font-bold text-[#182026] mb-1.5">Surname *</label>
        <input type="text" id="edit-pat-surname" required class="cp-input">
      </div>
      <div>
        <label for="edit-pat-father" class="block text-xs font-bold text-[#182026] mb-1.5">Father's Name *</label>
        <input type="text" id="edit-pat-father" required class="cp-input">
      </div>
      <div>
        <label for="edit-pat-phone" class="block text-xs font-bold text-[#182026] mb-1.5">Phone Number</label>
        <input type="tel" pattern="[0-9]{10}" maxlength="10" title="Please enter exactly 10 digits" id="edit-pat-phone" class="cp-input cp-num">
      </div>

      <div>
        <label for="edit-pat-age" class="block text-xs font-bold text-[#182026] mb-1.5">Age</label>
        <input type="number" id="edit-pat-age" class="cp-input cp-num">
      </div>
      <div>
        <label for="edit-pat-gender" class="block text-xs font-bold text-[#182026] mb-1.5">Gender</label>
        <select id="edit-pat-gender" class="cp-input">
          <option value="">Select Gender</option>
          <option value="Male">Male</option>
          <option value="Female">Female</option>
          <option value="Other">Other</option>
        </select>
      </div>
      <div>
        <label for="edit-pat-blood" class="block text-xs font-bold text-[#182026] mb-1.5">Blood Group</label>
        <select id="edit-pat-blood" class="cp-input">
          <option value="">Select Blood Group</option>
          <option value="A+">A+</option>
          <option value="A-">A-</option>
          <option value="B+">B+</option>
          <option value="B-">B-</option>
          <option value="AB+">AB+</option>
          <option value="AB-">AB-</option>
          <option value="O+">O+</option>
          <option value="O-">O-</option>
        </select>
      </div>

      <div class="md:col-span-2 pt-2 border-t border-[#E2D9CC] mt-1">
        <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Emergency Contact</h4>
      </div>
      <div>
        <label for="edit-pat-em-name" class="block text-xs font-bold text-[#182026] mb-1.5">Contact Name</label>
        <input type="text" id="edit-pat-em-name" class="cp-input">
      </div>
      <div>
        <label for="edit-pat-em-phone" class="block text-xs font-bold text-[#182026] mb-1.5">Contact Phone</label>
        <input type="tel" pattern="[0-9]{10}" maxlength="10" title="Please enter exactly 10 digits" id="edit-pat-em-phone" class="cp-input cp-num">
      </div>

      <div class="md:col-span-2 pt-3 flex flex-col-reverse sm:flex-row gap-2.5">
        <button type="button" onclick="closeEditPatientModal()" class="cp-btn cp-btn-secondary flex-1">Cancel</button>
        <button type="submit" id="ep-submit-btn" class="cp-btn cp-btn-primary flex-1">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/components/patient_register_modal.php'; ?>
<?php include 'includes/components/booking_drawer.php'; ?>
<?php include 'includes/components/file_upload_modal.php'; ?>
<?php include 'includes/components/media_lightbox.php'; ?>
<?php include 'includes/components/patient_qr_card_modal.php'; ?>

<?php include 'includes/footer.php'; ?>
