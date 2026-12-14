<?php
require_once 'auth.php';
include 'includes/header.php';

// Read-only lookup of active hospital consultation tariffs (grounded in DB)
$hospitalId = (int)($_SESSION['hospital_id'] ?? 1);
$opdFee = null;
$specialistFee = null;
try {
    $feeStmt = $conn->prepare("SELECT charge_type, amount FROM consultation_charges WHERE (hospital_id = ? OR hospital_id IS NULL) AND is_active = 1");
    if ($feeStmt) {
        $feeStmt->bind_param("i", $hospitalId);
        $feeStmt->execute();
        $feeRes = $feeStmt->get_result();
        while ($feeRow = $feeRes->fetch_assoc()) {
            if ($feeRow['charge_type'] === 'general_opd') {
                $opdFee = (float)$feeRow['amount'];
            } elseif ($feeRow['charge_type'] === 'specialist') {
                $specialistFee = (float)$feeRow['amount'];
            }
        }
    }
} catch (Throwable $e) {
    // Graceful fallback when consultation_charges is unavailable
}

$defaultDocInitials = function_exists('cp_initials') ? cp_initials('Doctor', 'DR') : 'DR';
?>

<div class="max-w-[1440px] mx-auto space-y-5 sm:space-y-6 pb-10">

    <!-- ================= TOP ARCHITECTURAL HEADER ================= -->
    <section class="cp-card p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-cp-enter>
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
                    <i class="fa-solid fa-user-doctor"></i>
                    <span>Medical Staff</span>
                </span>
                <span class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
                    Hospital Roster
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#182026]">Doctors Directory</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] font-medium">Manage hospital doctors, assign specialty departments, and configure daily consultation slots.</p>
        </div>

        <!-- Primary Action Buttons -->
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="doctor_slots.php" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs">
                <i class="fa-regular fa-clock text-[#A8432A]"></i>
                <span>Timings &amp; Slots</span>
            </a>
            <a href="appointments.php" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs">
                <i class="fa-solid fa-calendar-check text-[#0F6B58]"></i>
                <span>Appointments</span>
            </a>
            <?php if ($isAdmin): ?>
            <button type="button" onclick="openAddDoctor()" class="cp-btn cp-btn-primary w-full sm:w-auto !min-h-[44px] !px-4 text-xs">
                <i class="fa-solid fa-user-plus"></i>
                <span>Add Doctor</span>
            </button>
            <?php endif; ?>
        </div>
    </section>

    <!-- ================= SUMMARY METRICS ================= -->
    <section class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4" data-cp-enter>
        <div class="cp-card p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-user-doctor"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-extrabold text-[#5C6470] uppercase tracking-wider block">Doctors</span>
                <span id="metric-total-docs" class="text-xl sm:text-2xl font-extrabold text-[#182026] cp-num leading-tight">0</span>
            </div>
        </div>

        <div class="cp-card p-4 sm:p-5 flex items-center gap-3.5">
            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-stethoscope"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-extrabold text-[#5C6470] uppercase tracking-wider block">Specialties</span>
                <span id="metric-total-cats" class="text-xl sm:text-2xl font-extrabold text-[#0F6B58] cp-num leading-tight">0</span>
            </div>
        </div>

        <div class="cp-card p-4 sm:p-5 col-span-2 sm:col-span-1 flex items-center gap-3.5">
            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid <?php echo ($opdFee !== null || $specialistFee !== null) ? 'fa-indian-rupee-sign text-[#A8432A]' : 'fa-shield-halved text-[#0F6B58]'; ?>"></i>
            </div>
            <div class="min-w-0 flex-1">
                <?php if ($opdFee !== null || $specialistFee !== null): ?>
                <span class="text-[11px] font-extrabold text-[#5C6470] uppercase tracking-wider block truncate">OPD / Specialist Fee</span>
                <div class="text-sm sm:text-base font-extrabold text-[#182026] cp-num cp-mono leading-tight truncate">
                    <?php
                    $parts = [];
                    if ($opdFee !== null) $parts[] = 'OPD ₹' . number_format($opdFee, 0);
                    if ($specialistFee !== null) $parts[] = 'Spec ₹' . number_format($specialistFee, 0);
                    echo htmlspecialchars(implode(' / ', $parts));
                    ?>
                </div>
                <span class="text-[11px] font-bold text-[#0F6B58] block mt-0.5">Hospital Roster</span>
                <?php else: ?>
                <span class="text-[11px] font-extrabold text-[#5C6470] uppercase tracking-wider block truncate">Roster Status</span>
                <span class="text-sm font-extrabold text-[#0F6B58] leading-tight block">Hospital Roster</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ================= FILTER & SEARCH BAR ================= -->
    <section class="cp-card p-4 sm:p-5 space-y-3.5" data-cp-enter>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <!-- Search Bar -->
            <div class="relative flex-1 max-w-md">
                <label for="doc-search-input" class="sr-only">Search doctor by name or phone</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                <input
                    type="text"
                    id="doc-search-input"
                    oninput="handleDoctorFilter()"
                    placeholder="Search doctor by name or phone..."
                    class="cp-input !pl-10 !pr-10 !min-h-[44px] bg-[#FAF7F2] focus:bg-white text-xs sm:text-sm font-semibold"
                    autocomplete="off">
                <button
                    type="button"
                    id="doc-search-clear"
                    onclick="clearDocSearch()"
                    aria-label="Clear doctor search"
                    class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-[#5C6470] hover:text-[#182026] w-8 h-8 flex items-center justify-center rounded-lg hover:bg-[#F2ECE1] transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <!-- Specialty Filter Dropdown & Desktop View Switcher -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <label for="doc-category-filter" class="sr-only">Filter by specialty department</label>
                <select id="doc-category-filter" onchange="handleDropdownFilterChange()" class="cp-input !w-auto flex-1 sm:flex-none min-w-[210px] !min-h-[44px] px-3.5 text-xs sm:text-sm font-bold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer">
                    <option value="all">All Specialties / Departments</option>
                </select>

                <!-- Desktop Grid / Table Switcher (Mobile uses single-column cards automatically) -->
                <div class="hidden md:flex bg-[#FAF7F2] p-1 rounded-xl items-center border border-[#E2D9CC] text-xs font-bold shrink-0" role="group" aria-label="Doctor directory view mode">
                    <button type="button" id="btn-view-grid" onclick="setDoctorViewMode('grid')" title="Cards Grid View" class="px-3 py-1.5 rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-grip text-[#A8432A]"></i>
                        <span>Grid</span>
                    </button>
                    <button type="button" id="btn-view-table" onclick="setDoctorViewMode('table')" title="List Table View" class="px-3 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-list"></i>
                        <span>Table</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Quick Category Pills -->
        <div class="pt-3 border-t border-[#E2D9CC] flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5" id="doc-filter-pills">
            <!-- Populated via JS -->
        </div>
    </section>

    <!-- ================= DOCTORS CONTENT AREA ================= -->
    <section class="space-y-3">
        <!-- Results Header -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-1">
            <div class="flex items-center gap-2 flex-wrap">
                <span id="doctors-count-label" class="cp-pill cp-num text-xs bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]">
                    0 Doctors Registered
                </span>
                <span id="active-filter-badge" class="hidden cp-pill text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
                    <span id="active-filter-text"></span>
                    <button type="button" onclick="selectDepartmentFilter('all')" aria-label="Clear department filter" class="hover:text-[#762C1A] ml-1 cursor-pointer">
                        <i class="fa-solid fa-xmark text-[10px]"></i>
                    </button>
                </span>
            </div>
            <span class="text-xs text-[#5C6470] font-medium hidden sm:inline">Tap card actions to manage daily slot timings or view appointments</span>
        </div>

        <!-- Inline Geometry-Matched Skeleton Slot -->
        <div id="doctors-loading-skeleton" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4" aria-live="polite"></div>

        <!-- Grid Cards View (Default, also single-column on mobile) -->
        <div id="doctors-grid-container" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <!-- Loaded via JS -->
        </div>

        <!-- Table View (Desktop Multi-Column Table + Mobile Single-Column Card Fallback) -->
        <div id="doctors-table-container" class="hidden">
            <div class="hidden md:block cp-card overflow-hidden">
                <div class="overflow-x-auto custom-scrollbar">
                    <table class="w-full text-left text-xs text-[#4B5563]">
                        <thead class="border-b border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] font-extrabold uppercase text-[11px] tracking-wider">
                            <tr>
                                <th class="py-3.5 px-5">Doctor</th>
                                <th class="py-3.5 px-5">Assigned Specialties</th>
                                <th class="py-3.5 px-5 text-right">Phone Number</th>
                                <th class="py-3.5 px-5 text-right">Doctor ID</th>
                                <th class="py-3.5 px-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="doctors-tbody" class="divide-y divide-[#E2D9CC]">
                            <!-- Loaded via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile Single-Column Cards (< 768px) -->
            <div id="doctors-mobile-table-cards" class="md:hidden space-y-3"></div>
        </div>

        <!-- Empty State -->
        <div id="doctors-empty-state" class="hidden cp-card p-10 sm:p-14 text-center">
            <div class="w-14 h-14 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-2xl mx-auto mb-3">
                <i class="fa-solid fa-user-doctor"></i>
            </div>
            <h2 class="font-extrabold text-[#182026] text-base sm:text-lg">No Doctors Found</h2>
            <p class="text-xs sm:text-sm text-[#4B5563] mt-1 max-w-sm mx-auto">No medical doctors match your current search keywords or selected department filter.</p>
            <button type="button" onclick="clearDocSearch()" class="cp-btn cp-btn-secondary mt-4 !min-h-[44px] !text-xs">
                <i class="fa-solid fa-rotate-left"></i>
                <span>Clear Search &amp; Filters</span>
            </button>
        </div>
    </section>

</div>

<!-- ================= ADD / EDIT DOCTOR MODAL ================= -->
<div id="modal-doctor" class="hidden fixed inset-0 z-[120] flex items-center justify-center p-3 sm:p-4 bg-[#182026]/55 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="doc-modal-title">
    <div class="cp-card max-w-lg w-full max-h-[92vh] flex flex-col p-0 relative my-auto bg-white shadow-2xl border border-[#E2D9CC] rounded-2xl overflow-hidden">

        <!-- Modal Header -->
        <div class="p-4 sm:p-6 border-b border-[#E2D9CC] flex items-center justify-between bg-[#FAF7F2]">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-lg font-bold shrink-0">
                    <i class="fa-solid fa-user-doctor"></i>
                </div>
                <div>
                    <h3 id="doc-modal-title" class="text-base sm:text-lg font-extrabold text-[#182026] leading-tight">Add New Doctor</h3>
                    <p class="text-xs text-[#4B5563] font-medium">Assign specialty departments and contact details.</p>
                </div>
            </div>
            <button onclick="closeDoctorModal()" type="button" aria-label="Close doctor modal" class="text-[#4B5563] hover:text-[#182026] transition w-11 h-11 md:w-10 md:h-10 rounded-full bg-white border border-[#E2D9CC] hover:bg-[#F2ECE1] flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Modal Body & Form -->
        <form id="form-doctor" onsubmit="handleDoctorSubmit(event)" class="flex flex-col flex-1 overflow-hidden">
            <div class="p-4 sm:p-6 overflow-y-auto space-y-4 flex-1">
                <!-- Name -->
                <div>
                    <label for="doc-name" class="block text-xs font-extrabold uppercase tracking-wider text-[#182026] mb-1.5">Doctor Full Name *</label>
                    <input type="text" id="doc-name" required class="cp-input text-xs sm:text-sm font-semibold" placeholder="e.g. Dr. Rajesh Patel, MD">
                </div>

                <!-- Phone -->
                <div>
                    <label for="doc-phone" class="block text-xs font-extrabold uppercase tracking-wider text-[#182026] mb-1.5">Phone Number *</label>
                    <input type="tel" id="doc-phone" required class="cp-input cp-num text-xs sm:text-sm font-semibold" placeholder="e.g. 98250 11111">
                </div>

                <!-- Hidden Native Multi-Select (preserved for backward compatibility & form submissions) -->
                <select id="doc-categories" multiple class="hidden" aria-hidden="true">
                    <!-- Synced dynamically -->
                </select>

                <!-- Interactive Specialty Chips Picker -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-[#182026]">
                            Select Specialties / Departments *
                        </label>
                        <div class="flex items-center gap-2">
                            <span id="modal-dept-selected-count" class="cp-pill cp-num text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
                                0 selected
                            </span>
                            <button type="button" onclick="selectAllModalDepts(false)" class="text-[11px] font-bold text-[#4B5563] hover:text-[#182026] underline cursor-pointer px-1 py-1">
                                Clear
                            </button>
                        </div>
                    </div>

                    <p class="text-[11px] text-[#5C6470] mb-2">Tap on the departments this doctor specializes in:</p>

                    <div id="modal-dept-chips" class="flex flex-wrap gap-2 p-3 bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl max-h-48 overflow-y-auto custom-scrollbar">
                        <!-- Populated by JS -->
                    </div>
                    <p id="modal-dept-error" class="hidden text-xs text-[#C81E1E] font-bold mt-1.5">
                        <i class="fa-solid fa-circle-exclamation mr-1"></i> Please select at least one department.
                    </p>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 sm:p-5 border-t border-[#E2D9CC] flex items-center justify-end gap-2.5 bg-[#FAF7F2] shrink-0">
                <button type="button" onclick="closeDoctorModal()" class="cp-btn cp-btn-secondary !min-h-[44px] text-xs">
                    Cancel
                </button>
                <button type="submit" class="cp-btn cp-btn-primary !min-h-[44px] !px-6 text-xs">
                    <i class="fa-solid fa-check"></i>
                    <span>Save Doctor</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
    const isUserAdmin = <?php echo ($isAdmin ? 'true' : 'false'); ?>;
    const defaultDoctorFallbackInitials = <?php echo json_encode($defaultDocInitials); ?>;
    let allDoctorsList = [];
    let allCategoriesList = [];
    let currentDoctorView = 'grid';
    let editDoctorId = null;
    let tempDoctorPayload = null;
    let deleteDoctorId = null;
    let hasLoadedDoctorsOnce = false;

    document.addEventListener('DOMContentLoaded', () => {
        if (window.CarePulseMotion) {
            CarePulseMotion.staggerEnter('[data-cp-enter]', { y: 12, duration: 0.24, stagger: 0.04 });
        }
        fetchCategories();
        fetchDoctors();

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modal-doctor');
                if (modal && !modal.classList.contains('hidden')) {
                    closeDoctorModal();
                }
            }
        });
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

    function escapeJs(str) {
        return String(str || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
    }

    /**
     * Mirrors includes/hospital_config.php cp_initials() so missing images always fall back cleanly.
     */
    function cpInitials(name, fallback = defaultDoctorFallbackInitials || 'DR') {
        const clean = String(name || '').replace(/^(Dr\.?|Doctor|Mr\.?|Mrs\.?|Ms\.?)\s+/i, '').trim();
        if (!clean) return fallback;
        const parts = clean.split(/\s+/).filter(Boolean);
        if (parts.length >= 2) {
            return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
        }
        return clean.substring(0, 2).toUpperCase();
    }

    function setDoctorViewMode(mode) {
        currentDoctorView = mode;
        const btnGrid = document.getElementById('btn-view-grid');
        const btnTable = document.getElementById('btn-view-table');
        const gridEl = document.getElementById('doctors-grid-container');
        const tableEl = document.getElementById('doctors-table-container');

        if (mode === 'grid') {
            if (btnGrid) btnGrid.className = "px-3 py-1.5 rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-1.5 cursor-pointer";
            if (btnTable) btnTable.className = "px-3 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] transition flex items-center gap-1.5 cursor-pointer";
            if (gridEl && allDoctorsList.length > 0) gridEl.classList.remove('hidden');
            if (tableEl) tableEl.classList.add('hidden');
        } else {
            if (btnTable) btnTable.className = "px-3 py-1.5 rounded-lg bg-white border border-[#E2D9CC] shadow-xs text-[#182026] font-extrabold transition flex items-center gap-1.5 cursor-pointer";
            if (btnGrid) btnGrid.className = "px-3 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] transition flex items-center gap-1.5 cursor-pointer";
            if (gridEl) gridEl.classList.add('hidden');
            if (tableEl && allDoctorsList.length > 0) tableEl.classList.remove('hidden');
        }
    }

    function showDoctorsLoadingSkeleton(loading) {
        const skel = document.getElementById('doctors-loading-skeleton');
        const gridEl = document.getElementById('doctors-grid-container');
        const tableEl = document.getElementById('doctors-table-container');
        const emptyEl = document.getElementById('doctors-empty-state');

        if (loading && allDoctorsList.length === 0) {
            if (emptyEl) emptyEl.classList.add('hidden');
            if (gridEl) gridEl.classList.add('hidden');
            if (tableEl) tableEl.classList.add('hidden');
            if (skel) {
                skel.className = currentDoctorView === 'table'
                    ? 'block'
                    : 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4';
                if (window.HospitalPreloader && typeof HospitalPreloader.renderSkeleton === 'function') {
                    HospitalPreloader.renderSkeleton(skel, currentDoctorView === 'table' ? 'table' : 'cards', 4);
                }
            }
        } else {
            if (skel) {
                if (window.HospitalPreloader && typeof HospitalPreloader.clearSkeleton === 'function') {
                    HospitalPreloader.clearSkeleton(skel);
                }
                skel.classList.add('hidden');
                skel.innerHTML = '';
            }
        }
    }

    async function fetchCategories() {
        try {
            const res = await fetch('api/doctors.php?action=get_categories');
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            if (data.status === 'success') {
                allCategoriesList = data.categories || [];

                const modalSelect = document.getElementById('doc-categories');
                modalSelect.innerHTML = '';

                const filterSelect = document.getElementById('doc-category-filter');
                filterSelect.innerHTML = '<option value="all">All Specialties / Departments</option>';

                const modalChips = document.getElementById('modal-dept-chips');
                modalChips.innerHTML = '';

                allCategoriesList.forEach(c => {
                    const optModal = document.createElement('option');
                    optModal.value = c.id;
                    optModal.textContent = c.name;
                    modalSelect.appendChild(optModal);

                    const optFilter = document.createElement('option');
                    optFilter.value = c.name;
                    optFilter.textContent = c.name;
                    filterSelect.appendChild(optFilter);

                    const chipBtn = document.createElement('button');
                    chipBtn.type = 'button';
                    chipBtn.setAttribute('data-dept-id', c.id);
                    chipBtn.className = "dept-chip min-h-[40px] px-3 py-2 rounded-xl text-xs font-semibold bg-white hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC] flex items-center gap-1.5 transition cursor-pointer";
                    chipBtn.onclick = () => toggleModalDeptChip(c.id);
                    chipBtn.innerHTML = `
                        <span class="check-icon hidden text-[#A8432A] font-bold"><i class="fa-solid fa-check text-xs"></i></span>
                        <span>${escapeHtml(c.name)}</span>
                    `;
                    modalChips.appendChild(chipBtn);
                });

                document.getElementById('metric-total-cats').textContent = allCategoriesList.length;
                renderCategoryPills();
            }
        } catch (e) {
            console.error('Error fetching categories:', e);
        }
    }

    async function fetchDoctors() {
        showDoctorsLoadingSkeleton(true);
        if (window.HospitalPreloader) {
            HospitalPreloader.show({
                title: 'Loading Doctors Directory',
                subtitle: 'Fetching registered doctors and department assignments...',
                onRetry: fetchDoctors
            });
        }

        try {
            const res = await fetch('api/doctors.php?action=get_hospital_doctors');
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            if (data.status === 'success') {
                allDoctorsList = data.doctors || [];
                showDoctorsLoadingSkeleton(false);
                document.getElementById('metric-total-docs').textContent = allDoctorsList.length;
                const effectiveCats = allCategoriesList.length > 0
                    ? allCategoriesList
                    : Array.from(new Set(allDoctorsList.flatMap(d => d.categories || []).filter(Boolean))).sort().map(name => ({ id: name, name }));
                document.getElementById('metric-total-cats').textContent = effectiveCats.length;
                renderCategoryPills();
                handleDoctorFilter();

                if (!hasLoadedDoctorsOnce && window.CarePulseMotion) {
                    hasLoadedDoctorsOnce = true;
                    CarePulseMotion.staggerEnter('#doctors-grid-container > article[data-cp-enter]', { y: 12, duration: 0.24, stagger: 0.04 });
                }

                if (window.HospitalPreloader) {
                    HospitalPreloader.setSuccess(`Loaded ${allDoctorsList.length} registered doctor${allDoctorsList.length === 1 ? '' : 's'}.`);
                }
            } else {
                throw new Error(data.message || 'Unable to load doctors directory');
            }
        } catch (e) {
            console.error('Error fetching doctors:', e);
            showDoctorsLoadingSkeleton(false);
            if (window.HospitalPreloader) {
                HospitalPreloader.showError({
                    title: 'Doctors Sync Interrupted',
                    message: 'Could not reach the doctors roster endpoint.',
                    detail: e.message || 'Connection failed',
                    onRetry: fetchDoctors
                });
            }
            if (allDoctorsList.length === 0) {
                const gridEl = document.getElementById('doctors-grid-container');
                if (gridEl) {
                    gridEl.classList.remove('hidden');
                    gridEl.innerHTML = `
                        <div class="col-span-full cp-card p-8 text-center border-[#FCA5A5] bg-[#FEE2E2]/35 max-w-md mx-auto">
                            <div class="w-12 h-12 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-xl mx-auto mb-3">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </div>
                            <h3 class="text-sm font-extrabold text-[#182026]">Unable to Load Doctors</h3>
                            <p class="text-xs text-[#4B5563] mt-1 mb-4">${escapeHtml(e.message || 'Server connection failed.')}</p>
                            <button type="button" onclick="fetchDoctors()" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
                                <i class="fa-solid fa-arrows-rotate"></i>
                                <span>Retry</span>
                            </button>
                        </div>
                    `;
                }
            }
        }
    }

    function renderCategoryPills() {
        const pillsContainer = document.getElementById('doc-filter-pills');
        if (!pillsContainer) return;

        const currentCat = document.getElementById('doc-category-filter') ? document.getElementById('doc-category-filter').value : 'all';
        const effectiveCats = allCategoriesList.length > 0
            ? allCategoriesList
            : Array.from(new Set(allDoctorsList.flatMap(d => d.categories || []).filter(Boolean))).sort().map(name => ({ id: name, name }));

        let html = `
            <button type="button" onclick="selectDepartmentFilter('all')" data-cat="all" class="doc-cat-pill shrink-0 min-h-[44px] md:min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition cursor-pointer ${currentCat === 'all' ? 'bg-[#A8432A] text-white border border-[#A8432A]' : 'bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC]'}">
                All <span class="cp-num cp-mono ml-0.5 opacity-85">(${allDoctorsList.length})</span>
            </button>
        `;

        effectiveCats.forEach(c => {
            const count = allDoctorsList.filter(d => (d.categories || []).includes(c.name)).length;
            const isSelected = currentCat === c.name;
            html += `
                <button type="button" onclick="selectDepartmentFilter('${escapeJs(c.name)}')" data-cat="${escapeHtml(c.name)}" class="doc-cat-pill shrink-0 min-h-[44px] md:min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer ${isSelected ? 'bg-[#A8432A] text-white border border-[#A8432A]' : 'bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC]'}">
                    ${escapeHtml(c.name)} <span class="text-[11px] opacity-80 cp-num cp-mono ml-0.5">(${count})</span>
                </button>
            `;
        });

        pillsContainer.innerHTML = html;
    }

    function handleDropdownFilterChange() {
        const val = document.getElementById('doc-category-filter').value;
        selectDepartmentFilter(val);
    }

    function selectDepartmentFilter(catName) {
        const sel = document.getElementById('doc-category-filter');
        if (sel) sel.value = catName;

        document.querySelectorAll('.doc-cat-pill').forEach(pill => {
            const cat = pill.getAttribute('data-cat');
            if (cat === catName) {
                pill.className = "doc-cat-pill shrink-0 min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#A8432A] text-white border border-[#A8432A]";
            } else {
                pill.className = "doc-cat-pill shrink-0 min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC]";
            }
        });

        handleDoctorFilter();
    }

    function handleDoctorFilter() {
        const query = document.getElementById('doc-search-input').value.trim().toLowerCase();
        const selectedCat = document.getElementById('doc-category-filter').value;
        const clearBtn = document.getElementById('doc-search-clear');
        if (clearBtn) clearBtn.classList.toggle('hidden', query.length === 0);

        const filtered = allDoctorsList.filter(d => {
            const nameMatch = (d.name || '').toLowerCase().includes(query);
            const phoneMatch = (d.phone || '').toLowerCase().includes(query);
            const idMatch = (d.id || '').toLowerCase().includes(query);
            const catMatch = (selectedCat === 'all') || (d.categories || []).includes(selectedCat);
            return (nameMatch || phoneMatch || idMatch) && catMatch;
        });

        document.getElementById('doctors-count-label').textContent = `${filtered.length} Doctor${filtered.length === 1 ? '' : 's'} Displayed`;

        const badgeEl = document.getElementById('active-filter-badge');
        const badgeText = document.getElementById('active-filter-text');
        if (selectedCat !== 'all') {
            badgeText.textContent = selectedCat;
            badgeEl.classList.remove('hidden');
        } else {
            badgeEl.classList.add('hidden');
        }

        const emptyEl = document.getElementById('doctors-empty-state');
        const gridEl = document.getElementById('doctors-grid-container');
        const tableEl = document.getElementById('doctors-table-container');

        if (filtered.length === 0) {
            emptyEl.classList.remove('hidden');
            gridEl.classList.add('hidden');
            tableEl.classList.add('hidden');
            return;
        }

        emptyEl.classList.add('hidden');
        renderDoctorCards(filtered, 'doctors-grid-container');
        renderDoctorCards(filtered, 'doctors-mobile-table-cards');
        renderDoctorTable(filtered);

        if (currentDoctorView === 'grid') {
            gridEl.classList.remove('hidden');
            tableEl.classList.add('hidden');
        } else {
            tableEl.classList.remove('hidden');
            gridEl.classList.add('hidden');
        }
    }

    function clearDocSearch() {
        document.getElementById('doc-search-input').value = '';
        selectDepartmentFilter('all');
    }

    function buildDoctorCardMarkup(d) {
        const specialtiesHtml = (d.categories || []).map(c =>
            `<span class="inline-flex items-center bg-[#FAF7F2] text-[#182026] text-[11px] font-bold px-2.5 py-0.5 rounded-lg border border-[#E2D9CC] mr-1 mb-1">${escapeHtml(c)}</span>`
        ).join('') || '<span class="text-xs text-[#5C6470] italic">Unassigned Specialty</span>';

        const initials = cpInitials(d.name, 'DR');
        const safeName = escapeHtml(d.name);
        const safeId = escapeHtml(d.id);
        const safePhone = escapeHtml(d.phone || '');
        const phoneDigits = String(d.phone || '').replace(/[^0-9+]/g, '');

        return `
            <div class="space-y-3">
                <!-- Top Doctor Info (Uncluttered full-width name row) -->
                <div class="flex items-start gap-3 pb-3 border-b border-[#E2D9CC]">
                    <div class="w-12 h-12 rounded-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center text-sm font-extrabold shrink-0">
                        ${escapeHtml(initials)}
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-extrabold text-[#182026] text-sm sm:text-base leading-snug break-words" title="${safeName}">${safeName}</h2>
                        <span class="text-[11px] cp-mono cp-num font-bold bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563] px-2 py-0.5 rounded-md mt-1 inline-block truncate">${safeId}</span>
                    </div>
                </div>

                <!-- Phone Contact -->
                <div class="flex items-center justify-between gap-2 bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl px-3 py-2 text-xs">
                    <span class="text-[#5C6470] font-semibold flex items-center gap-1.5 shrink-0">
                        <i class="fa-solid fa-phone text-[#0F6B58] text-[11px]"></i>
                        <span>Contact</span>
                    </span>
                    ${phoneDigits ? `
                    <a href="tel:${escapeHtml(phoneDigits)}" class="cp-num cp-mono font-bold text-[#0F6B58] hover:underline truncate" title="Tap to call">
                        ${safePhone}
                    </a>
                    ` : `<span class="cp-num text-[#5C6470] font-semibold">No phone</span>`}
                </div>

                <!-- Specialties Tags -->
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block mb-1.5">Departments</span>
                    <div>${specialtiesHtml}</div>
                </div>
            </div>

            <!-- Action Buttons Footer -->
            <div class="pt-3 border-t border-[#E2D9CC] flex items-center gap-2">
                <a href="doctor_slots.php?doctor_id=${encodeURIComponent(d.id)}" class="cp-btn cp-btn-secondary flex-1 min-h-[44px] sm:!min-h-[38px] !px-2.5 !text-xs" title="Manage Availability &amp; Slot Timings">
                    <i class="fa-regular fa-clock text-[#A8432A] text-xs"></i>
                    <span>Timings</span>
                </a>
                <a href="appointments.php?doctor_id=${encodeURIComponent(d.id)}" class="cp-btn cp-btn-pine flex-1 min-h-[44px] sm:!min-h-[38px] !px-2.5 !text-xs" title="View Patient Appointments">
                    <i class="fa-solid fa-calendar-check text-xs"></i>
                    <span>Appts</span>
                </a>
                ${isUserAdmin ? `
                <button type="button" data-id="${safeId}" onclick="openEditDoctor(this.dataset.id)" class="min-w-[44px] min-h-[44px] sm:w-[38px] sm:h-[38px] sm:min-w-0 sm:min-h-0 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center shrink-0 cursor-pointer" title="Edit Doctor Profile" aria-label="Edit ${safeName}">
                    <i class="fa-solid fa-pen text-xs"></i>
                </button>
                <button type="button" data-id="${safeId}" data-name="${safeName}" onclick="promptDeleteDoctor(this.dataset.id, this.dataset.name)" class="min-w-[44px] min-h-[44px] sm:w-[38px] sm:h-[38px] sm:min-w-0 sm:min-h-0 rounded-xl bg-[#FEE2E2]/70 hover:bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] transition flex items-center justify-center shrink-0 cursor-pointer" title="Delete Doctor" aria-label="Delete ${safeName}">
                    <i class="fa-solid fa-trash text-xs"></i>
                </button>
                ` : ''}
            </div>
        `;
    }

    function renderDoctorCards(list, targetId = 'doctors-grid-container') {
        const container = document.getElementById(targetId);
        if (!container) return;
        container.innerHTML = '';

        list.forEach(d => {
            const card = document.createElement('article');
            card.className = "cp-card cp-card-interactive p-4 sm:p-5 flex flex-col justify-between gap-4";
            if (!hasLoadedDoctorsOnce) {
                card.setAttribute('data-cp-enter', '');
            }
            card.innerHTML = buildDoctorCardMarkup(d);
            container.appendChild(card);
        });
    }

    function renderDoctorTable(list) {
        const tbody = document.getElementById('doctors-tbody');
        if (!tbody) return;
        tbody.innerHTML = '';

        list.forEach(d => {
            const tr = document.createElement('tr');
            tr.className = "hover:bg-[#FAF7F2] transition";

            const specialtiesHtml = (d.categories || []).map(c =>
                `<span class="inline-flex items-center bg-[#FAF7F2] text-[#182026] text-[11px] font-bold px-2 py-0.5 rounded-md border border-[#E2D9CC] mr-1 mb-1">${escapeHtml(c)}</span>`
            ).join('') || '<span class="text-xs text-[#5C6470] italic">Unassigned Specialty</span>';

            const initials = cpInitials(d.name, 'DR');
            const safeName = escapeHtml(d.name);
            const safeId = escapeHtml(d.id);
            const safePhone = escapeHtml(d.phone || '');
            const phoneDigits = String(d.phone || '').replace(/[^0-9+]/g, '');

            tr.innerHTML = `
                <td class="py-3.5 px-5">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs font-extrabold shrink-0">
                            ${escapeHtml(initials)}
                        </div>
                        <span class="font-extrabold text-[#182026] text-sm truncate">${safeName}</span>
                    </div>
                </td>
                <td class="py-3.5 px-5 max-w-xs">${specialtiesHtml}</td>
                <td class="py-3.5 px-5 text-right cp-mono cp-num whitespace-nowrap">
                    ${phoneDigits
                        ? `<a href="tel:${escapeHtml(phoneDigits)}" class="font-bold text-[#0F6B58] hover:underline">${safePhone}</a>`
                        : '<span class="text-[#5C6470]">--</span>'}
                </td>
                <td class="py-3.5 px-5 text-right cp-mono cp-num font-bold text-[#4B5563] whitespace-nowrap">${safeId}</td>
                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                    <div class="inline-flex items-center justify-end gap-1.5">
                        <a href="doctor_slots.php?doctor_id=${encodeURIComponent(d.id)}" class="cp-btn cp-btn-secondary !min-h-[34px] !px-2.5 !py-1 !text-[11px]" title="Manage Slots">
                            <i class="fa-regular fa-clock text-[#A8432A]"></i>
                            <span>Slots</span>
                        </a>
                        <a href="appointments.php?doctor_id=${encodeURIComponent(d.id)}" class="cp-btn cp-btn-pine !min-h-[34px] !px-2.5 !py-1 !text-[11px]" title="Appointments">
                            <i class="fa-solid fa-calendar-check"></i>
                            <span>Appts</span>
                        </a>
                        ${isUserAdmin ? `
                        <button type="button" data-id="${safeId}" onclick="openEditDoctor(this.dataset.id)" class="w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] transition flex items-center justify-center cursor-pointer" title="Edit" aria-label="Edit ${safeName}">
                            <i class="fa-solid fa-pen text-xs"></i>
                        </button>
                        <button type="button" data-id="${safeId}" data-name="${safeName}" onclick="promptDeleteDoctor(this.dataset.id, this.dataset.name)" class="w-8 h-8 rounded-lg bg-[#FEE2E2]/70 hover:bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] transition flex items-center justify-center cursor-pointer" title="Delete" aria-label="Delete ${safeName}">
                            <i class="fa-solid fa-trash text-xs"></i>
                        </button>
                        ` : ''}
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    // Modal Department Chips Synchronizer
    function toggleModalDeptChip(deptId) {
        const sel = document.getElementById('doc-categories');
        const opt = Array.from(sel.options).find(o => o.value == deptId);
        if (opt) {
            opt.selected = !opt.selected;
            syncModalChipsFromSelect();
        }
    }

    function selectAllModalDepts(selectAll) {
        const sel = document.getElementById('doc-categories');
        Array.from(sel.options).forEach(o => o.selected = selectAll);
        syncModalChipsFromSelect();
    }

    function syncModalChipsFromSelect() {
        const sel = document.getElementById('doc-categories');
        const selectedValues = new Set(Array.from(sel.selectedOptions).map(o => o.value));
        const chipsContainer = document.getElementById('modal-dept-chips');

        chipsContainer.querySelectorAll('[data-dept-id]').forEach(chip => {
            const id = chip.getAttribute('data-dept-id');
            const isSelected = selectedValues.has(id);
            const icon = chip.querySelector('.check-icon');

            if (isSelected) {
                chip.className = "dept-chip active min-h-[40px] px-3 py-2 rounded-xl text-xs font-bold bg-[#A8432A] text-white border border-[#A8432A] flex items-center gap-1.5 transition cursor-pointer";
                if (icon) {
                    icon.classList.remove('hidden');
                    icon.className = "check-icon text-white font-bold";
                }
            } else {
                chip.className = "dept-chip min-h-[40px] px-3 py-2 rounded-xl text-xs font-semibold bg-white hover:bg-[#F2ECE1] text-[#182026] border border-[#E2D9CC] flex items-center gap-1.5 transition cursor-pointer";
                if (icon) icon.classList.add('hidden');
            }
        });

        const countEl = document.getElementById('modal-dept-selected-count');
        if (countEl) {
            countEl.textContent = `${selectedValues.size} selected`;
        }

        const errorEl = document.getElementById('modal-dept-error');
        if (errorEl && selectedValues.size > 0) {
            errorEl.classList.add('hidden');
        }
    }

    function openAddDoctor() {
        editDoctorId = null;
        document.getElementById('form-doctor').reset();
        document.getElementById('doc-modal-title').textContent = 'Add New Doctor';

        const sel = document.getElementById('doc-categories');
        Array.from(sel.options).forEach(opt => opt.selected = false);
        syncModalChipsFromSelect();

        const errorEl = document.getElementById('modal-dept-error');
        if (errorEl) errorEl.classList.add('hidden');

        document.getElementById('modal-doctor').classList.remove('hidden');
        setTimeout(() => document.getElementById('doc-name')?.focus(), 20);
    }

    function openEditDoctor(id) {
        const d = allDoctorsList.find(x => x.id == id);
        if (!d) return;

        editDoctorId = id;
        document.getElementById('doc-modal-title').textContent = 'Edit Doctor Details';
        document.getElementById('doc-name').value = d.name;
        document.getElementById('doc-phone').value = d.phone;

        const sel = document.getElementById('doc-categories');
        Array.from(sel.options).forEach(opt => {
            opt.selected = (d.categories || []).includes(opt.text);
        });
        syncModalChipsFromSelect();

        const errorEl = document.getElementById('modal-dept-error');
        if (errorEl) errorEl.classList.add('hidden');

        document.getElementById('modal-doctor').classList.remove('hidden');
        setTimeout(() => document.getElementById('doc-name')?.focus(), 20);
    }

    function closeDoctorModal() {
        document.getElementById('modal-doctor').classList.add('hidden');
    }

    function handleDoctorSubmit(e) {
        e.preventDefault();
        const selOpts = Array.from(document.getElementById('doc-categories').selectedOptions);

        if (selOpts.length === 0) {
            const errorEl = document.getElementById('modal-dept-error');
            if (errorEl) errorEl.classList.remove('hidden');
            showToast('Department Required', 'Please select at least one specialty department', 'error');
            return;
        }

        tempDoctorPayload = {
            id: editDoctorId,
            name: document.getElementById('doc-name').value.trim(),
            phone: document.getElementById('doc-phone').value.trim(),
            categories: selOpts.map(o => o.value),
            categoryNames: selOpts.map(o => o.text)
        };

        const html = `
            <div class="space-y-2 text-xs sm:text-sm">
                <div class="grid grid-cols-3 gap-2 border-b border-[#E2D9CC] pb-2"><span class="font-bold text-[#5C6470]">Name:</span> <span class="col-span-2 font-extrabold text-[#182026]">${escapeHtml(tempDoctorPayload.name)}</span></div>
                <div class="grid grid-cols-3 gap-2 border-b border-[#E2D9CC] pb-2"><span class="font-bold text-[#5C6470]">Phone:</span> <span class="col-span-2 cp-mono cp-num font-semibold text-[#182026]">${escapeHtml(tempDoctorPayload.phone)}</span></div>
                <div class="grid grid-cols-3 gap-2"><span class="font-bold text-[#5C6470]">Specialties:</span> <span class="col-span-2 font-semibold text-[#182026]">${escapeHtml(tempDoctorPayload.categoryNames.join(', '))}</span></div>
            </div>
        `;

        closeDoctorModal();

        const title = editDoctorId ? 'Confirm Doctor Edits' : 'Confirm New Doctor';

        openConfirmModal(
            title,
            'Please verify the details below before saving.',
            html,
            executeSaveDoctor,
            'success'
        );
    }

    async function executeSaveDoctor() {
        try {
            const action = editDoctorId ? 'update_hospital_doctor' : 'create_hospital_doctor';
            const res = await fetch(`api/doctors.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(tempDoctorPayload)
            });
            const data = await res.json();
            if (data.status === 'success') {
                document.getElementById('form-doctor').reset();
                showToast('Success', editDoctorId ? 'Doctor updated successfully' : 'Doctor registered successfully');
                fetchDoctors();
            } else {
                showToast('Error', data.message || 'Could not save doctor', 'error');
            }
        } catch (err) {
            console.error(err);
            showToast('Error', 'Connection failed', 'error');
        }
    }

    function promptDeleteDoctor(id, name) {
        deleteDoctorId = id;
        const html = `
            <div class="text-xs sm:text-sm space-y-2">
                <div class="text-[#C81E1E] font-extrabold flex items-center gap-1.5"><i class="fa-solid fa-triangle-exclamation"></i> Warning: This action cannot be undone.</div>
                <div class="font-bold text-[#182026]">You are about to remove Doctor: <span class="text-[#A8432A]">${escapeHtml(name)}</span></div>
                <p class="text-xs text-[#4B5563]">Their profile will be removed from the active hospital registry and their scheduled slots will be cleared.</p>
            </div>
        `;

        openConfirmModal(
            'Delete Doctor',
            'Are you absolutely sure?',
            html,
            executeDeleteDoctor,
            'danger'
        );
    }

    async function executeDeleteDoctor() {
        try {
            const res = await fetch(`api/doctors.php?action=delete_hospital_doctor&id=${encodeURIComponent(deleteDoctorId)}`);
            const data = await res.json();
            if (data.status === 'success') {
                showToast('Deleted', 'Doctor removed successfully');
                fetchDoctors();
            } else {
                showToast('Error', data.message || 'Could not delete doctor', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Error', 'Connection failed', 'error');
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
