<?php
require_once 'auth.php';
require_once 'db.php';
require_once __DIR__ . '/includes/hospital_config.php';
include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-5 sm:space-y-6 pb-10">

  <!-- Architectural Header -->
  <section class="cp-charge-enter cp-card p-5 sm:p-6 bg-white border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="min-w-0">
      <div class="flex flex-wrap items-center gap-2 mb-1.5">
        <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
          <i class="fa-solid fa-receipt"></i>
          <span>Tariff &amp; Billing</span>
        </span>
        <span class="text-xs font-semibold text-[#5C6470]">&bull; Hospital Fee Schedule</span>
      </div>
      <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-[#182026]">Consultation &amp; Hospital Charges</h1>
      <p class="text-xs sm:text-sm text-[#4B5563] font-medium mt-1">Manage outpatient consultation fees, diagnostic report charges, and PDF download tariffs.</p>
    </div>

    <div class="flex items-center gap-2.5 shrink-0">
      <button type="button" onclick="loadCharges(true)" class="cp-btn cp-btn-secondary min-h-[44px]" title="Refresh Tariff List">
        <i class="fa-solid fa-arrows-rotate text-xs"></i>
        <span class="hidden sm:inline">Refresh</span>
      </button>
      <button type="button" onclick="openAddModal()" class="cp-btn cp-btn-primary min-h-[44px] flex-1 sm:flex-initial">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Add Charge</span>
      </button>
    </div>
  </section>

  <!-- Inline Focusable Alert Summary (Replaces browser alert popups) -->
  <div id="charges-error-summary" role="alert" tabindex="-1" class="hidden cp-card p-4 bg-[#FEE2E2] !border-[#FCA5A5] flex items-start justify-between gap-3">
    <div class="flex items-start gap-3">
      <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 text-base shrink-0"></i>
      <div>
        <h2 class="text-xs sm:text-sm font-extrabold text-[#991B1B]">Tariff Action Error</h2>
        <p id="charges-error-text" class="text-xs text-[#7F1D1D] font-medium mt-0.5"></p>
      </div>
    </div>
    <button type="button" onclick="hideChargesError()" class="w-8 h-8 rounded-lg text-[#991B1B] hover:bg-white/70 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Dismiss error message">
      <i class="fa-solid fa-xmark text-xs"></i>
    </button>
  </div>

  <!-- Summary KPI Cards -->
  <section class="cp-charge-enter grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex items-center justify-between gap-3">
      <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Total Tariffs</span>
        <div id="charge-kpi-total" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num mt-1">0</div>
      </div>
      <div class="w-11 h-11 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-list-check"></i>
      </div>
    </div>

    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex items-center justify-between gap-3">
      <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Active Services</span>
        <div id="charge-kpi-active" class="text-2xl sm:text-3xl font-extrabold text-[#0F6B58] cp-num mt-1">0</div>
      </div>
      <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-circle-check"></i>
      </div>
    </div>

    <div class="cp-card p-4 sm:p-5 col-span-2 lg:col-span-1 bg-white border-[#E2D9CC] flex items-center justify-between gap-3">
      <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#A8432A]">Average Tariff</span>
        <div id="charge-kpi-avg" class="text-2xl sm:text-3xl font-extrabold text-[#A8432A] cp-num cp-mono mt-1">&#8377;0.00</div>
      </div>
      <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
    </div>
  </section>

  <!-- Search & Status Filter Strip -->
  <section class="cp-charge-enter cp-card p-4 bg-white border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="relative flex-1 max-w-md">
      <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
      <input
        type="text"
        id="charges-search-input"
        oninput="filterCharges()"
        placeholder="Search by tariff key or service name..."
        class="cp-input !pl-9 !pr-9 !text-xs sm:!text-sm"
      >
      <button type="button" id="charges-search-clear" onclick="clearChargesSearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 rounded-lg text-[#5C6470] hover:text-[#182026] hover:bg-[#FAF7F2] flex items-center justify-center cursor-pointer" aria-label="Clear search">
        <i class="fa-solid fa-xmark text-xs"></i>
      </button>
    </div>

    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar" role="group" aria-label="Filter charges by status">
      <button type="button" onclick="setChargeStatusFilter('all')" id="charge-filter-all" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-[#182026] text-white transition cursor-pointer shrink-0">
        All
      </button>
      <button type="button" onclick="setChargeStatusFilter('active')" id="charge-filter-active" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:bg-[#F2ECE1] transition cursor-pointer shrink-0">
        Active
      </button>
      <button type="button" onclick="setChargeStatusFilter('inactive')" id="charge-filter-inactive" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:bg-[#F2ECE1] transition cursor-pointer shrink-0">
        Inactive
      </button>
    </div>
  </section>

  <!-- Mobile Price Cards View (< 768px) -->
  <div id="chargesMobileCards" class="md:hidden space-y-3">
    <!-- Populated via JS / Inline Skeleton -->
  </div>

  <!-- Desktop Precision Tariff Table (>= 768px) -->
  <div class="hidden md:block cp-card bg-white border-[#E2D9CC] overflow-hidden">
    <div class="overflow-x-auto custom-scrollbar">
      <table class="w-full text-sm text-left">
        <thead class="text-[11px] font-extrabold text-[#5C6470] uppercase tracking-wider bg-[#FAF7F2] border-b border-[#E2D9CC]">
          <tr>
            <th class="px-5 py-2.5">Charge Type (Key)</th>
            <th class="px-5 py-2.5">Service Name</th>
            <th class="px-5 py-2.5 text-center">Status</th>
            <th class="px-5 py-2.5 text-right">Amount (&#8377;)</th>
            <th class="px-5 py-2.5 text-right">Actions</th>
          </tr>
        </thead>
        <tbody id="chargesTableBody" class="divide-y divide-[#E2D9CC]/70">
          <!-- Populated via JS / Inline Skeleton -->
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Add Charge Modal -->
<div id="addChargeModal" class="hidden fixed inset-0 bg-[#182026]/55 z-[100] flex items-center justify-center p-4 opacity-0 transition-opacity duration-200" role="dialog" aria-modal="true" aria-labelledby="addChargeModalTitle">
  <div class="cp-card bg-white rounded-2xl shadow-2xl w-full max-w-md border border-[#E2D9CC] overflow-hidden transform scale-95 transition-transform duration-200" id="addChargeModalContent">
    <div class="px-6 py-4 border-b border-[#E2D9CC] flex items-center justify-between bg-[#FAF7F2]">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-sm">
          <i class="fa-solid fa-plus"></i>
        </div>
        <h3 id="addChargeModalTitle" class="font-extrabold text-base text-[#182026]">Add New Tariff Charge</h3>
      </div>
      <button type="button" onclick="closeAddModal()" class="w-9 h-9 rounded-xl bg-white border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] hover:bg-[#F2ECE1] flex items-center justify-center transition cursor-pointer" aria-label="Close modal">
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <form id="addChargeForm" onsubmit="submitAddCharge(event)" novalidate class="p-6 space-y-4">
      <div id="add-charge-error" role="alert" tabindex="-1" class="hidden p-3 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-xs font-bold text-[#991B1B] flex items-start gap-2">
        <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0"></i>
        <span id="add-charge-error-text"></span>
      </div>

      <div>
        <label for="add_charge_type" class="block text-xs font-extrabold text-[#182026] uppercase tracking-wider mb-1.5">Charge Type (Key) *</label>
        <input type="text" id="add_charge_type" required class="cp-input cp-mono !text-sm" placeholder="e.g. online_consultation">
        <p class="text-[11px] text-[#5C6470] mt-1">Lowercase identifier used by billing endpoints.</p>
      </div>
      <div>
        <label for="add_charge_name" class="block text-xs font-extrabold text-[#182026] uppercase tracking-wider mb-1.5">Display Name *</label>
        <input type="text" id="add_charge_name" required class="cp-input !text-sm" placeholder="e.g. Online Consultation Fee">
      </div>
      <div>
        <label for="add_amount" class="block text-xs font-extrabold text-[#182026] uppercase tracking-wider mb-1.5">Amount (&#8377;) *</label>
        <div class="relative">
          <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-bold text-[#5C6470] pointer-events-none">&#8377;</span>
          <input type="number" id="add_amount" required min="0" step="0.01" class="cp-input cp-mono cp-num !pl-8 text-right !text-sm font-bold" placeholder="0.00">
        </div>
      </div>

      <div class="pt-3 border-t border-[#E2D9CC] flex flex-col-reverse sm:flex-row justify-end gap-2.5">
        <button type="button" onclick="closeAddModal()" class="cp-btn cp-btn-secondary min-h-[44px]">Cancel</button>
        <button type="submit" id="btn-submit-add-charge" class="cp-btn cp-btn-primary min-h-[44px]">
          <i class="fa-solid fa-check text-xs"></i>
          <span>Add Charge</span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
let allCharges = [];
let chargeStatusFilter = 'all';

document.addEventListener('DOMContentLoaded', () => {
    if (window.CarePulseMotion) {
        CarePulseMotion.staggerEnter('.cp-charge-enter', { y: 12, duration: 0.24, stagger: 0.04 });
    }
    loadCharges(true);
});

function showChargesError(msg) {
    const box = document.getElementById('charges-error-summary');
    const txt = document.getElementById('charges-error-text');
    if (txt) txt.textContent = msg;
    if (box) {
        box.classList.remove('hidden');
        box.focus();
    }
}

function hideChargesError() {
    const box = document.getElementById('charges-error-summary');
    if (box) box.classList.add('hidden');
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderChargesSkeletons() {
    if (window.HospitalPreloader && allCharges.length === 0) {
        HospitalPreloader.renderSkeleton('chargesMobileCards', 'cards', 3);
    }
    const tbody = document.getElementById('chargesTableBody');
    if (tbody && allCharges.length === 0) {
        tbody.innerHTML = Array.from({ length: 4 }).map(() => `
            <tr>
                <td class="px-5 py-2.5"><div class="cp-skel h-4 w-36"></div></td>
                <td class="px-5 py-2.5"><div class="cp-skel h-4 w-48"></div></td>
                <td class="px-5 py-2.5"><div class="cp-skel h-6 w-20 mx-auto rounded-full"></div></td>
                <td class="px-5 py-2.5"><div class="cp-skel h-8 w-28 ml-auto rounded-lg"></div></td>
                <td class="px-5 py-2.5"><div class="cp-skel h-8 w-8 ml-auto rounded-lg"></div></td>
            </tr>
        `).join('');
    }
}

async function loadCharges(isInitial = false) {
    hideChargesError();
    renderChargesSkeletons();

    if (window.HospitalPreloader) {
        HospitalPreloader.show({
            title: isInitial ? 'Loading Tariff Directory' : 'Refreshing Tariffs',
            subtitle: 'Fetching consultation and hospital fee schedule...',
            onRetry: () => loadCharges(true)
        });
    }

    try {
        const res = await fetch('api/charges.php?action=get_all');
        const data = await res.json();

        if (data.status === 'success') {
            allCharges = data.charges || [];
            updateChargeKPIs(allCharges);
            filterCharges();
            if (window.HospitalPreloader) {
                HospitalPreloader.setSuccess(`Loaded ${allCharges.length} hospital tariff entries.`);
            }
        } else {
            throw new Error(data.message || 'Could not load charges');
        }
    } catch (err) {
        if (allCharges.length === 0) {
            const tbody = document.getElementById('chargesTableBody');
            const mobile = document.getElementById('chargesMobileCards');
            if (tbody) tbody.innerHTML = `<tr><td colspan="5" class="px-6 py-10 text-center text-xs font-bold text-[#5C6470]">Could not load tariffs. Use Retry above to try again.</td></tr>`;
            if (mobile) mobile.innerHTML = `<div class="cp-card p-6 text-center text-xs font-bold text-[#5C6470]">Could not load tariffs. Use Retry above to try again.</div>`;
        }
        showChargesError(err.message || 'Failed to load hospital tariff schedule.');
        if (window.HospitalPreloader) {
            HospitalPreloader.showError({
                title: 'Tariff Sync Interrupted',
                message: 'Could not reach charges endpoint. Any loaded data remains visible.',
                onRetry: () => loadCharges(true)
            });
        }
    }
}

function updateChargeKPIs(list) {
    const safeList = Array.isArray(list) ? list : [];
    const total = safeList.length;
    const activeList = safeList.filter(c => Number(c.is_active) === 1);
    const avg = total > 0
        ? safeList.reduce((sum, c) => sum + (parseFloat(c?.amount) || 0), 0) / total
        : 0;

    document.getElementById('charge-kpi-total').textContent = total;
    document.getElementById('charge-kpi-active').textContent = activeList.length;
    document.getElementById('charge-kpi-avg').textContent = `₹${avg.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function setChargeStatusFilter(mode) {
    chargeStatusFilter = mode;
    const map = {
        all: 'charge-filter-all',
        active: 'charge-filter-active',
        inactive: 'charge-filter-inactive'
    };
    Object.keys(map).forEach(k => {
        const btn = document.getElementById(map[k]);
        if (!btn) return;
        btn.className = k === mode
            ? 'px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-[#182026] text-white transition cursor-pointer shrink-0'
            : 'px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:bg-[#F2ECE1] transition cursor-pointer shrink-0';
    });
    filterCharges();
}

function clearChargesSearch() {
    const inp = document.getElementById('charges-search-input');
    if (inp) {
        inp.value = '';
        inp.focus();
    }
    filterCharges();
}

function filterCharges() {
    const q = (document.getElementById('charges-search-input')?.value || '').trim().toLowerCase();
    const clearBtn = document.getElementById('charges-search-clear');
    if (clearBtn) clearBtn.classList.toggle('hidden', q === '');

    const filtered = allCharges.filter(c => {
        const isActive = Number(c.is_active) === 1;
        if (chargeStatusFilter === 'active' && !isActive) return false;
        if (chargeStatusFilter === 'inactive' && isActive) return false;
        if (!q) return true;
        const typeText = String(c.charge_type ?? '').trim().toLowerCase() || '--';
        const nameText = String(c.charge_name ?? '').trim().toLowerCase() || '--';
        return typeText.includes(q) || nameText.includes(q);
    });

    renderCharges(filtered);
}

function renderCharges(list) {
    const tbody = document.getElementById('chargesTableBody');
    const mobile = document.getElementById('chargesMobileCards');
    if (!tbody || !mobile) return;

    if (window.HospitalPreloader) {
        HospitalPreloader.clearSkeleton('chargesMobileCards');
    }

    if (!list.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="px-6 py-12 text-center">
                    <div class="text-sm font-extrabold text-[#182026]">No tariffs match this filter</div>
                    <p class="text-xs text-[#5C6470] mt-1">Adjust your search or add a new hospital charge.</p>
                </td>
            </tr>
        `;
        mobile.innerHTML = `
            <div class="cp-card p-6 text-center bg-white border-[#E2D9CC]">
                <div class="text-sm font-extrabold text-[#182026]">No tariffs match this filter</div>
                <p class="text-xs text-[#5C6470] mt-1">Adjust your search or tap Add Charge.</p>
            </div>
        `;
        return;
    }

    let tableHtml = '';
    let mobileHtml = '';

    list.forEach(charge => {
        const id = parseInt(charge.id, 10);
        const isActive = Number(charge.is_active) === 1;
        const rawType = String(charge.charge_type ?? '').trim();
        const rawName = String(charge.charge_name ?? '').trim();
        const typeSafe = escapeHtml(rawType || '--');
        const nameSafe = escapeHtml(rawName || '--');
        const amountVal = parseFloat(charge.amount || 0).toFixed(2);

        const statusPill = isActive
            ? `<span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">Active</span>`
            : `<span class="cp-pill bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC] text-[11px]">Inactive</span>`;

        tableHtml += `
            <tr class="hover:bg-[#FAF7F2] transition-colors">
                <td class="px-5 py-2.5">
                    <span class="cp-mono text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563]">${typeSafe}</span>
                </td>
                <td class="px-5 py-2.5 font-extrabold text-[#182026]">${nameSafe}</td>
                <td class="px-5 py-2.5 text-center">
                    <div class="inline-flex items-center gap-2">
                        <button
                            type="button"
                            role="switch"
                            aria-checked="${isActive ? 'true' : 'false'}"
                            aria-label="Toggle active status for ${nameSafe}"
                            onclick="toggleStatus(${id}, ${isActive ? 1 : 0})"
                            class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors cursor-pointer ${isActive ? 'bg-[#0F6B58]' : 'bg-[#CBBFA9]'}"
                        >
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform ${isActive ? 'translate-x-6' : 'translate-x-1'}"></span>
                        </button>
                        ${statusPill}
                    </div>
                </td>
                <td class="px-5 py-2.5 text-right">
                    <div class="inline-flex items-center justify-end gap-1.5">
                        <span class="text-xs font-bold text-[#5C6470]">&#8377;</span>
                        <input
                            type="number"
                            min="0"
                            step="0.01"
                            value="${amountVal}"
                            aria-label="Tariff amount in rupees for ${nameSafe}"
                            onchange="updateChargeAmount(${id}, this.value)"
                            class="cp-input cp-mono cp-num !w-28 !min-h-[36px] !py-1 !px-2.5 text-right font-extrabold text-sm text-[#182026]"
                        >
                    </div>
                </td>
                <td class="px-5 py-2.5 text-right">
                    <button
                        type="button"
                        onclick="deleteCharge(${id})"
                        aria-label="Delete ${nameSafe}"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#FEE2E2]/70 text-[#C81E1E] hover:bg-[#C81E1E] hover:text-white border border-[#FCA5A5] transition cursor-pointer ml-auto"
                        title="Delete Charge"
                    >
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </td>
            </tr>
        `;

        mobileHtml += `
            <div class="cp-card p-4 bg-white border-[#E2D9CC] space-y-3.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-extrabold text-sm text-[#182026] leading-snug">${nameSafe}</h3>
                        <span class="inline-block mt-1 cp-mono text-[11px] font-semibold px-2 py-0.5 rounded-md bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470]">${typeSafe}</span>
                    </div>
                    ${statusPill}
                </div>

                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-between gap-3">
                    <label for="mobile-amt-${id}" class="text-xs font-bold text-[#4B5563]">Tariff (&#8377;)</label>
                    <div class="flex items-center gap-1.5">
                        <span class="text-sm font-extrabold text-[#5C6470]">&#8377;</span>
                        <input
                            id="mobile-amt-${id}"
                            type="number"
                            min="0"
                            step="0.01"
                            value="${amountVal}"
                            onchange="updateChargeAmount(${id}, this.value)"
                            class="cp-input cp-mono cp-num !w-32 !min-h-[44px] text-right font-extrabold text-sm text-[#182026]"
                        >
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                    <button
                        type="button"
                        role="switch"
                        aria-checked="${isActive ? 'true' : 'false'}"
                        onclick="toggleStatus(${id}, ${isActive ? 1 : 0})"
                        class="cp-btn cp-btn-secondary min-h-[44px] flex-1 !text-xs"
                    >
                        <span class="w-2.5 h-2.5 rounded-full ${isActive ? 'bg-[#0F6B58]' : 'bg-[#CBBFA9]'}"></span>
                        <span>${isActive ? 'Active (Tap to Pause)' : 'Inactive (Tap to Enable)'}</span>
                    </button>
                    <button
                        type="button"
                        onclick="deleteCharge(${id})"
                        aria-label="Delete ${nameSafe}"
                        class="cp-btn min-h-[44px] px-3.5 bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] hover:bg-[#C81E1E] hover:text-white !text-xs"
                    >
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Delete</span>
                    </button>
                </div>
            </div>
        `;
    });

    tbody.innerHTML = tableHtml;
    mobile.innerHTML = mobileHtml;
}

async function updateChargeAmount(id, amount) {
    const numVal = parseFloat(amount);
    if (isNaN(numVal) || numVal < 0) {
        showChargesError('Tariff amount must be a valid non-negative number.');
        filterCharges();
        return;
    }

    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('id', id);
    formData.append('amount', numVal);

    try {
        const res = await fetch('api/charges.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.status === 'success') {
            const target = allCharges.find(c => parseInt(c.id, 10) === parseInt(id, 10));
            if (target) target.amount = numVal;
            updateChargeKPIs(allCharges);
            if (typeof showToast === 'function') showToast('Success', 'Charge updated');
        } else {
            showChargesError(data.message || 'Could not update charge amount.');
            loadCharges(false);
        }
    } catch (err) {
        showChargesError('Network error while updating charge amount.');
    }
}

async function toggleStatus(id, currentStatus) {
    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('id', id);
    formData.append('is_active', currentStatus ? 0 : 1);

    try {
        const res = await fetch('api/charges.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.status === 'success') {
            loadCharges(false);
        } else {
            showChargesError(data.message || 'Could not update status.');
        }
    } catch (err) {
        showChargesError('Failed to toggle charge status.');
    }
}

function deleteCharge(id) {
    const target = allCharges.find(c => parseInt(c.id, 10) === parseInt(id, 10));
    const label = target ? escapeHtml(target.charge_name) : 'this charge';
    const execDelete = async () => {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        try {
            const res = await fetch('api/charges.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                if (typeof showToast === 'function') showToast('Success', 'Charge deleted');
                loadCharges(false);
            } else {
                showChargesError(data.message || 'Failed to delete charge.');
            }
        } catch (err) {
            showChargesError('Network error while deleting charge.');
        }
    };

    if (typeof openConfirmModal === 'function') {
        openConfirmModal(
            'Delete Tariff Charge?',
            'This will remove the tariff entry from hospital billing.',
            `<div class="p-3 bg-[#FEE2E2] border border-[#FCA5A5] rounded-xl text-xs text-[#7F1D1D] font-semibold">Tariff: <strong class="font-extrabold">${label}</strong></div>`,
            execDelete,
            'danger'
        );
    } else {
        execDelete();
    }
}

function openAddModal() {
    const modal = document.getElementById('addChargeModal');
    const content = document.getElementById('addChargeModalContent');
    const errBox = document.getElementById('add-charge-error');
    if (errBox) errBox.classList.add('hidden');
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('opacity-0');
        content.classList.remove('scale-95');
        document.getElementById('add_charge_type')?.focus();
    }, 10);
}

function closeAddModal() {
    const modal = document.getElementById('addChargeModal');
    const content = document.getElementById('addChargeModalContent');
    modal.classList.add('opacity-0');
    content.classList.add('scale-95');
    setTimeout(() => {
        modal.classList.add('hidden');
        document.getElementById('addChargeForm').reset();
        const errBox = document.getElementById('add-charge-error');
        if (errBox) errBox.classList.add('hidden');
    }, 200);
}

async function submitAddCharge(e) {
    e.preventDefault();
    const errBox = document.getElementById('add-charge-error');
    const errTxt = document.getElementById('add-charge-error-text');

    const type = document.getElementById('add_charge_type').value.trim();
    const name = document.getElementById('add_charge_name').value.trim();
    const amountRaw = document.getElementById('add_amount').value.trim();
    const amount = parseFloat(amountRaw);

    if (!type || !name || amountRaw === '' || isNaN(amount) || amount < 0) {
        if (errTxt) errTxt.textContent = 'Please provide a valid charge key, display name, and non-negative amount.';
        if (errBox) {
            errBox.classList.remove('hidden');
            errBox.focus();
        }
        return;
    }
    if (errBox) errBox.classList.add('hidden');

    const btn = document.getElementById('btn-submit-add-charge');
    if (btn) btn.disabled = true;

    const formData = new FormData();
    formData.append('action', 'add');
    formData.append('charge_type', type);
    formData.append('charge_name', name);
    formData.append('amount', amount);

    try {
        const res = await fetch('api/charges.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.status === 'success') {
            if (typeof showToast === 'function') showToast('Success', 'Charge added');
            closeAddModal();
            loadCharges(false);
        } else {
            if (errTxt) errTxt.textContent = data.message || 'Could not add charge.';
            if (errBox) {
                errBox.classList.remove('hidden');
                errBox.focus();
            }
        }
    } catch (err) {
        if (errTxt) errTxt.textContent = 'Network error while saving charge.';
        if (errBox) {
            errBox.classList.remove('hidden');
            errBox.focus();
        }
    } finally {
        if (btn) btn.disabled = false;
    }
}
</script>

<?php include 'includes/footer.php'; ?>
