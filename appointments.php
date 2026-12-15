<?php
require_once 'auth.php';
include 'includes/header.php';

$initial_doctor_id = $_GET['doctor_id'] ?? 'all';
$initial_date = $_GET['date'] ?? date('Y-m-d');
?>

<div class="max-w-[1440px] mx-auto space-y-5 sm:space-y-6 pb-8">

    <!-- ================= TOP ARCHITECTURAL HEADER ================= -->
    <section class="cp-card p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-cp-enter>
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>OPD Schedule</span>
                </span>
                <span id="header-count-badge" class="cp-pill cp-num bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[11px]">
                    0 Total
                </span>
                <span id="mobile-date-pill" class="md:hidden cp-pill cp-num bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">
                    1-Day Triage
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight">Appointments</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] font-medium">View, search, and manage scheduled doctor consultations.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                data-cp-privacy-toggle
                onclick="toggleCarePulsePrivacy()"
                aria-pressed="false"
                class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 text-xs"
                title="Mask patient full names on reception monitors"
            >
                <i class="fa-regular fa-eye-slash text-xs"></i>
                <span class="cp-privacy-label">Privacy: Off</span>
            </button>
            <a href="doctor_slots.php" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs">
                <i class="fa-regular fa-clock text-[#0F6B58]"></i>
                <span>Doctor Slots</span>
            </a>
            <button type="button" onclick="openBookingDrawer({ onSuccess: () => loadAppointments() })" class="cp-btn cp-btn-primary w-full sm:w-auto !min-h-[44px] !px-4 text-xs">
                <i class="fa-solid fa-plus"></i>
                <span>Book Appointment</span>
            </button>
        </div>
    </section>

    <!-- ================= FILTERS & 1-DAY NAVIGATION CARD ================= -->
    <section class="cp-card p-4 sm:p-5 space-y-4" data-cp-enter>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">

            <!-- Date Selector (1-Day Stepper + Presets) -->
            <div class="md:col-span-6 lg:col-span-5">
                <label for="filter-date" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Date</label>
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                    <div class="flex items-center gap-1.5 flex-1 min-w-[200px]">
                        <button type="button" onclick="setDatePreset('prev')" aria-label="Previous day" class="cp-btn cp-btn-secondary !min-h-[44px] !w-11 !px-0 shrink-0" title="Previous Day">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <input
                            type="date"
                            id="filter-date"
                            value="<?php echo htmlspecialchars($initial_date); ?>"
                            onchange="loadAppointments()"
                            class="cp-input cp-num !min-h-[44px] !px-2.5 text-sm font-bold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer flex-1 min-w-[148px]"
                        >
                        <button type="button" onclick="setDatePreset('next')" aria-label="Next day" class="cp-btn cp-btn-secondary !min-h-[44px] !w-11 !px-0 shrink-0" title="Next Day">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                    <div class="flex items-center gap-1.5 w-full sm:w-auto shrink-0">
                        <button type="button" id="btn-preset-today" onclick="setDatePreset('today')" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-3 text-xs">
                            Today
                        </button>
                        <button type="button" id="btn-preset-tmrw" onclick="setDatePreset('tomorrow')" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-3 text-xs">
                            Tmrw
                        </button>
                    </div>
                </div>
            </div>

            <!-- Doctor Selector -->
            <div class="md:col-span-3 lg:col-span-3">
                <label for="filter-doctor" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Doctor</label>
                <div class="relative">
                    <select id="filter-doctor" onchange="loadAppointments()" class="cp-input !pl-10 !pr-9 !min-h-[44px] text-sm font-bold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer appearance-none">
                        <option value="all">All Doctors</option>
                    </select>
                    <i class="fa-solid fa-user-doctor absolute left-3.5 top-1/2 -translate-y-1/2 text-[#A8432A] text-sm pointer-events-none"></i>
                    <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                </div>
            </div>

            <!-- Patient Search Input -->
            <div class="md:col-span-3 lg:col-span-4">
                <label for="filter-search" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Search Patient</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-sm pointer-events-none"></i>
                    <input
                        type="text"
                        id="filter-search"
                        oninput="debounceSearch()"
                        placeholder="Name, phone, MRN, or token..."
                        class="cp-input !pl-10 !pr-10 !min-h-[44px] text-sm font-semibold text-[#182026] bg-[#FAF7F2] focus:bg-white"
                        autocomplete="off"
                    >
                    <button type="button" id="btn-clear-search" onclick="clearSearch()" aria-label="Clear search" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Status Filter Tabs (Live Counts) -->
        <div class="pt-3 border-t border-[#E2D9CC] flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5 max-w-full">
                <button type="button" onclick="setStatusFilter('all')" class="status-tab-btn cp-btn !min-h-[44px] sm:!min-h-[38px] !px-3.5 !py-1.5 text-xs sm:text-sm bg-[#182026] text-white border-[#182026] shrink-0" data-status="all">
                    <span>All (<span id="count-all" class="cp-num">0</span>)</span>
                </button>
                <button type="button" onclick="setStatusFilter('Waiting')" class="status-tab-btn cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3.5 !py-1.5 text-xs sm:text-sm shrink-0" data-status="Waiting">
                    <span class="w-2 h-2 rounded-full bg-[#B45309] shrink-0"></span>
                    <span>Waiting (<span id="count-waiting" class="cp-num">0</span>)</span>
                </button>
                <button type="button" onclick="setStatusFilter('In Consultation')" class="status-tab-btn cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3.5 !py-1.5 text-xs sm:text-sm shrink-0" data-status="In Consultation">
                    <span class="w-2 h-2 rounded-full bg-[#A8432A] shrink-0"></span>
                    <span>Consulting (<span id="count-consulting" class="cp-num">0</span>)</span>
                </button>
                <button type="button" onclick="setStatusFilter('Discharged (Normal Medicine)')" class="status-tab-btn cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3.5 !py-1.5 text-xs sm:text-sm shrink-0" data-status="Discharged (Normal Medicine)">
                    <span class="w-2 h-2 rounded-full bg-[#0F6B58] shrink-0"></span>
                    <span>Completed (<span id="count-completed" class="cp-num">0</span>)</span>
                </button>
                <button type="button" onclick="setStatusFilter('Cancelled')" class="status-tab-btn cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3.5 !py-1.5 text-xs sm:text-sm shrink-0" data-status="Cancelled">
                    <span class="w-2 h-2 rounded-full bg-[#C81E1E] shrink-0"></span>
                    <span>Cancelled</span>
                </button>
            </div>

            <button type="button" onclick="resetFilters()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3 !py-1.5 text-xs shrink-0">
                <i class="fa-solid fa-rotate-left text-[#A8432A]"></i>
                <span>Reset</span>
            </button>
        </div>
    </section>

    <!-- ================= APPOINTMENTS LIST CONTAINER ================= -->
    <section class="space-y-3">
        <!-- Inline Skeleton Loading State -->
        <div id="appointments-loading-state" class="hidden space-y-2.5" aria-live="polite">
            <div class="cp-skel-row">
                <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
                <div class="flex-1 space-y-2">
                    <div class="cp-skel h-3.5 w-2/5"></div>
                    <div class="cp-skel h-2.5 w-3/5"></div>
                </div>
                <div class="cp-skel h-8 w-24 rounded-lg shrink-0"></div>
            </div>
            <div class="cp-skel-row">
                <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
                <div class="flex-1 space-y-2">
                    <div class="cp-skel h-3.5 w-1/3"></div>
                    <div class="cp-skel h-2.5 w-1/2"></div>
                </div>
                <div class="cp-skel h-8 w-24 rounded-lg shrink-0"></div>
            </div>
            <div class="cp-skel-row">
                <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
                <div class="flex-1 space-y-2">
                    <div class="cp-skel h-3.5 w-2/5"></div>
                    <div class="cp-skel h-2.5 w-1/2"></div>
                </div>
                <div class="cp-skel h-8 w-24 rounded-lg shrink-0"></div>
            </div>
        </div>

        <!-- Desktop Multi-Column Schedule Table (>= 768px) -->
        <div id="appointments-table-container" class="hidden md:block cp-card overflow-hidden">
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left text-xs text-[#4B5563]">
                    <thead class="bg-[#FAF7F2] text-[#182026] uppercase font-extrabold text-[11px] tracking-wider border-b border-[#E2D9CC]">
                        <tr>
                            <th class="py-3.5 px-4 text-right">Token</th>
                            <th class="py-3.5 px-4">Patient</th>
                            <th class="py-3.5 px-4 text-right">MRN</th>
                            <th class="py-3.5 px-4 text-right">Phone</th>
                            <th class="py-3.5 px-4">Doctor &amp; Reason</th>
                            <th class="py-3.5 px-4 text-right">Date &amp; Slot</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="appointments-table-tbody" class="divide-y divide-[#E2D9CC]">
                        <!-- Populated via JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile 1-Day Triage Card List (< 768px) -->
        <div id="appointments-cards-container" class="md:hidden grid grid-cols-1 gap-3">
            <!-- Populated via JS -->
        </div>

        <!-- Empty State -->
        <div id="appointments-empty-state" class="hidden cp-card p-10 sm:p-12 text-center space-y-3">
            <div class="w-14 h-14 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-2xl mx-auto">
                <i class="fa-regular fa-calendar-xmark"></i>
            </div>
            <h2 class="text-lg font-extrabold text-[#182026]">No Appointments Found</h2>
            <p class="text-sm font-medium text-[#4B5563] max-w-md mx-auto">No consultations scheduled for the selected doctor, date, or status filter.</p>
            <div class="pt-1">
                <button type="button" onclick="openBookingDrawer({ onSuccess: () => loadAppointments() })" class="cp-btn cp-btn-primary !min-h-[44px] !px-5 text-xs">
                    <i class="fa-solid fa-plus"></i>
                    <span>Book New Appointment</span>
                </button>
            </div>
        </div>
    </section>
</div>

<!-- ================= CANCEL APPOINTMENT MODAL ================= -->
<div id="modal-cancel-appointment" class="hidden fixed inset-0 z-[160] flex items-center justify-center p-4 bg-[#182026]/55" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title" onclick="if(event.target === this) closeCancelModal()">
    <div class="cp-card bg-white max-w-md w-full p-6 rounded-2xl shadow-2xl border border-[#E2D9CC] relative">
        <button type="button" onclick="closeCancelModal()" aria-label="Close modal" class="absolute top-4 right-4 w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#4B5563] hover:text-[#182026] flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
        <div class="w-12 h-12 rounded-2xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-xl mb-4">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 id="cancel-modal-title" class="font-extrabold text-[#182026] text-lg mb-1">Cancel Appointment</h3>
        <p class="text-sm text-[#4B5563] mb-4">Are you sure you want to cancel this scheduled appointment?</p>
        <input type="hidden" id="cancel-modal-appt-id">
        <div class="mb-5">
            <label for="cancel-modal-reason" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Reason (Optional)</label>
            <input type="text" id="cancel-modal-reason" placeholder="e.g. Patient requested, Doctor rescheduled..." class="cp-input !min-h-[44px] text-sm font-semibold">
        </div>
        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5">
            <button type="button" onclick="closeCancelModal()" class="cp-btn cp-btn-secondary !min-h-[44px] text-xs">Keep Appointment</button>
            <button type="button" id="btn-confirm-cancel-appt" onclick="executeCancelAppointment()" class="cp-btn cp-btn-danger !min-h-[44px] text-xs">Confirm Cancel</button>
        </div>
    </div>
</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
    let allDoctors = [];
    let currentStatusFilter = 'all';
    let searchDebounceTimer = null;

    const initialDocParam = "<?php echo htmlspecialchars($initial_doctor_id); ?>";

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatLocalDate(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    function updateDatePresetUI(dateStr) {
        const todayStr = formatLocalDate(new Date());
        const tmrwDate = new Date();
        tmrwDate.setDate(tmrwDate.getDate() + 1);
        const tmrwStr = formatLocalDate(tmrwDate);

        const todayBtn = document.getElementById('btn-preset-today');
        const tmrwBtn = document.getElementById('btn-preset-tmrw');
        const mobilePill = document.getElementById('mobile-date-pill');

        if (todayBtn) {
            todayBtn.className = (dateStr === todayStr)
                ? 'cp-btn cp-btn-primary flex-1 sm:flex-initial !min-h-[44px] !px-3 text-xs'
                : 'cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-3 text-xs';
        }
        if (tmrwBtn) {
            tmrwBtn.className = (dateStr === tmrwStr)
                ? 'cp-btn cp-btn-primary flex-1 sm:flex-initial !min-h-[44px] !px-3 text-xs'
                : 'cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-3 text-xs';
        }
        if (mobilePill) {
            if (dateStr === todayStr) {
                mobilePill.textContent = '1-Day: Today';
            } else if (dateStr === tmrwStr) {
                mobilePill.textContent = '1-Day: Tomorrow';
            } else {
                mobilePill.textContent = `1-Day: ${dateStr || 'All'}`;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateDatePresetUI(document.getElementById('filter-date').value);
        loadDoctorsList();
        loadAppointments();

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeCancelModal();
            }
        });
    });

    async function loadDoctorsList() {
        try {
            const res = await fetch('api/doctors.php?action=get_hospital_doctors');
            const data = await res.json();
            if (data.status === 'success') {
                allDoctors = data.doctors || [];
                const select = document.getElementById('filter-doctor');
                select.innerHTML = '<option value="all">All Doctors</option>';
                allDoctors.forEach(doc => {
                    const opt = document.createElement('option');
                    opt.value = doc.id;
                    const cats = (doc.categories || []).join(', ') || 'General';
                    opt.textContent = `${doc.name} (${cats})`;
                    if (doc.id === initialDocParam) opt.selected = true;
                    select.appendChild(opt);
                });
            }
        } catch (e) {
            console.error('Error loading doctors:', e);
        }
    }

    function setDatePreset(type) {
        const dateInput = document.getElementById('filter-date');
        const base = dateInput.value ? new Date(dateInput.value + 'T00:00:00') : new Date();
        const now = new Date();
        if (type === 'today') {
            dateInput.value = formatLocalDate(now);
        } else if (type === 'tomorrow') {
            const tmrw = new Date(now);
            tmrw.setDate(tmrw.getDate() + 1);
            dateInput.value = formatLocalDate(tmrw);
        } else if (type === 'prev') {
            base.setDate(base.getDate() - 1);
            dateInput.value = formatLocalDate(base);
        } else if (type === 'next') {
            base.setDate(base.getDate() + 1);
            dateInput.value = formatLocalDate(base);
        }
        loadAppointments();
    }

    function setStatusFilter(status) {
        currentStatusFilter = status;
        document.querySelectorAll('.status-tab-btn').forEach(btn => {
            const bStat = btn.getAttribute('data-status');
            if (bStat === status) {
                btn.className = "status-tab-btn cp-btn !min-h-[44px] sm:!min-h-[38px] !px-3.5 !py-1.5 text-xs sm:text-sm bg-[#182026] text-white border-[#182026] shrink-0";
            } else {
                btn.className = "status-tab-btn cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[38px] !px-3.5 !py-1.5 text-xs sm:text-sm shrink-0";
            }
        });
        loadAppointments();
    }

    function debounceSearch() {
        clearTimeout(searchDebounceTimer);
        const clearBtn = document.getElementById('btn-clear-search');
        const val = document.getElementById('filter-search').value.trim();
        clearBtn.classList.toggle('hidden', val.length === 0);
        searchDebounceTimer = setTimeout(loadAppointments, 300);
    }

    function clearSearch() {
        document.getElementById('filter-search').value = '';
        document.getElementById('btn-clear-search').classList.add('hidden');
        loadAppointments();
    }

    function resetFilters() {
        document.getElementById('filter-doctor').value = 'all';
        document.getElementById('filter-date').value = formatLocalDate(new Date());
        document.getElementById('filter-search').value = '';
        document.getElementById('btn-clear-search').classList.add('hidden');
        setStatusFilter('all');
    }

    function buildStatusBadge(a) {
        const st = a.status || '';
        const stage = Number(a.stage || 0);
        if (st === 'Cancelled') {
            return '<span class="cp-pill text-[11px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]">Cancelled</span>';
        }
        if (stage >= 5 || st.includes('Discharged') || st === 'Completed') {
            return '<span class="cp-pill text-[11px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Completed</span>';
        }
        if (stage === 4 || st === 'In Consultation') {
            return '<span class="cp-pill text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">Consulting</span>';
        }
        if (st === 'Pre-Booked' || stage === 0) {
            return '<span class="cp-pill text-[11px] bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]">Pre-Booked</span>';
        }
        return '<span class="cp-pill text-[11px] bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]">Waiting</span>';
    }

    async function loadAppointments() {
        const docId = document.getElementById('filter-doctor').value;
        const date = document.getElementById('filter-date').value;
        const search = document.getElementById('filter-search').value.trim();

        updateDatePresetUI(date);

        const cardsEl = document.getElementById('appointments-cards-container');
        const tableEl = document.getElementById('appointments-table-container');
        const emptyEl = document.getElementById('appointments-empty-state');
        const loadingEl = document.getElementById('appointments-loading-state');

        loadingEl.classList.remove('hidden');
        cardsEl.classList.add('hidden');
        tableEl.classList.add('hidden');
        emptyEl.classList.add('hidden');

        if (window.HospitalPreloader && typeof window.HospitalPreloader.renderSkeleton === 'function') {
            window.HospitalPreloader.renderSkeleton(loadingEl, 'table', 5);
            window.HospitalPreloader.show({
                title: 'Loading appointments...',
                subtitle: date ? `Synchronizing OPD schedule for ${date}` : 'Synchronizing OPD schedule...',
                onRetry: loadAppointments
            });
        }

        try {
            const params = new URLSearchParams({
                action: 'get_appointments_filtered',
                doctor_id: docId,
                date: date,
                status: currentStatusFilter,
                search: search
            });

            const res = await fetch(`api/doctors.php?${params.toString()}`);
            const data = await res.json();

            loadingEl.classList.add('hidden');
            if (window.HospitalPreloader && typeof window.HospitalPreloader.clearSkeleton === 'function') {
                window.HospitalPreloader.clearSkeleton(loadingEl);
            }

            if (data.status === 'success') {
                const list = data.appointments || [];

                document.getElementById('header-count-badge').textContent = `${data.summary?.total ?? list.length} Total`;
                document.getElementById('count-all').textContent = data.summary?.total ?? list.length;
                document.getElementById('count-waiting').textContent = data.summary?.waiting ?? 0;
                document.getElementById('count-consulting').textContent = data.summary?.consulting ?? 0;
                document.getElementById('count-completed').textContent = data.summary?.completed ?? 0;

                if (window.HospitalPreloader) {
                    window.HospitalPreloader.setSuccess(`Loaded ${list.length} appointment${list.length === 1 ? '' : 's'} for ${date || 'selected view'}.`);
                }

                if (list.length === 0) {
                    emptyEl.classList.remove('hidden');
                    return;
                }

                renderAppointmentCards(list);
                renderAppointmentTable(list);
                cardsEl.classList.remove('hidden');
                tableEl.classList.remove('hidden');
            } else {
                if (window.HospitalPreloader) {
                    window.HospitalPreloader.showError({
                        title: 'Could not load appointments',
                        message: data.message || 'Server returned an error.',
                        onRetry: loadAppointments
                    });
                }
                showToast('Error', data.message || 'Could not fetch appointments', 'error');
            }
        } catch (e) {
            console.error('Error fetching appointments:', e);
            loadingEl.classList.add('hidden');
            if (window.HospitalPreloader) {
                window.HospitalPreloader.showError({
                    title: 'Connection interrupted',
                    message: 'Could not reach appointments service.',
                    onRetry: loadAppointments
                });
            }
            showToast('Error', 'Connection failed', 'error');
        }
    }

    function renderAppointmentTable(list) {
        const tbody = document.getElementById('appointments-table-tbody');
        if (!tbody) return;

        tbody.innerHTML = list.map(a => {
            const fullName = `${a.patient_name || ''} ${a.patient_surname || ''}`.trim() || 'Patient';
            const statusBadge = buildStatusBadge(a);
            const apptCode = a.appointment_code || `APP-${String(a.id || 0).padStart(4, '0')}`;
            const isEmergency = (a.type === 'Emergency Case');

            return `
                <tr class="hover:bg-[#FAF7F2] transition ${isEmergency ? 'bg-[#FEE2E2]/30' : ''}">
                    <td class="py-3.5 px-4 text-right align-middle whitespace-nowrap">
                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg bg-[#A8432A] text-white font-extrabold text-xs cp-mono cp-num">#${escapeHtml(a.token_no)}</span>
                    </td>
                    <td class="py-3.5 px-4 align-middle">
                        <div class="font-extrabold text-[#182026] text-sm truncate max-w-[210px] cp-phi-mask" title="${escapeHtml(fullName)}">
                            ${escapeHtml(fullName)}
                        </div>
                        <div class="flex items-center gap-1.5 mt-0.5 text-[11px] text-[#5C6470]">
                            <span class="cp-mono cp-num">${escapeHtml(apptCode)}</span>
                            ${isEmergency ? '<span class="px-1.5 py-0.5 rounded bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] text-[10px] font-extrabold uppercase">Emergency</span>' : ''}
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-right align-middle whitespace-nowrap cp-mono cp-num font-bold text-[#182026]">
                        ${escapeHtml(a.patient_id || '-')}
                    </td>
                    <td class="py-3.5 px-4 text-right align-middle whitespace-nowrap cp-mono cp-num">
                        ${a.patient_phone ? `
                            <a href="tel:${escapeHtml(a.patient_phone)}" class="font-bold text-[#A8432A] hover:underline">
                                ${escapeHtml(a.patient_phone)}
                            </a>
                        ` : '<span class="text-[#5C6470]">N/A</span>'}
                    </td>
                    <td class="py-3.5 px-4 align-middle">
                        <div class="font-bold text-[#182026] truncate max-w-[200px]">${escapeHtml(a.doctor_name || 'Unassigned')}</div>
                        <div class="text-[11px] text-[#5C6470] truncate max-w-[220px]" title="${escapeHtml(a.symptoms || '')}">
                            ${escapeHtml(a.symptoms || a.type || 'General Consultation')}
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-right align-middle whitespace-nowrap cp-mono cp-num">
                        <div class="font-bold text-[#182026]">${escapeHtml(a.slot || 'Regular')}</div>
                        <div class="text-[11px] text-[#5C6470]">${escapeHtml(a.date || '')}</div>
                    </td>
                    <td class="py-3.5 px-4 align-middle whitespace-nowrap">
                        ${statusBadge}
                    </td>
                    <td class="py-3.5 px-4 text-right align-middle whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-1.5">
                            <a href="patient_profile.php?id=${encodeURIComponent(a.patient_id)}" class="cp-btn cp-btn-secondary !min-h-[36px] !py-1 !px-3 !text-xs">
                                Profile
                            </a>
                            <a href="queue.php" class="cp-btn cp-btn-secondary !min-h-[36px] !w-9 !p-0 text-xs" title="Queue Pipeline" aria-label="Open Queue Pipeline">
                                <i class="fa-solid fa-bars-staggered text-[#0F6B58]"></i>
                            </a>
                            ${a.status !== 'Cancelled' ? `
                                <button type="button" onclick="promptCancelAppointment(${Number(a.id)})" class="cp-btn !min-h-[36px] !w-9 !p-0 text-xs bg-[#FEE2E2] hover:bg-[#FECACA] text-[#C81E1E] border border-[#FCA5A5]" title="Cancel Appointment" aria-label="Cancel Appointment">
                                    <i class="fa-solid fa-ban"></i>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function renderAppointmentCards(list) {
        const container = document.getElementById('appointments-cards-container');
        container.innerHTML = '';

        list.forEach(a => {
            const card = document.createElement('article');
            const isEmergency = (a.type === 'Emergency Case');
            card.className = `cp-card p-4 flex flex-col justify-between gap-3 ${isEmergency ? '!border-[#FCA5A5] bg-[#FEE2E2]/20' : ''}`;

            const statusBadge = buildStatusBadge(a);
            const fullName = `${a.patient_name || ''} ${a.patient_surname || ''}`.trim() || 'Patient';

            card.innerHTML = `
                <div>
                    <div class="flex items-center justify-between gap-2 pb-3 mb-3 border-b border-[#E2D9CC]">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="bg-[#A8432A] text-white font-extrabold text-xs px-2.5 py-1 rounded-lg cp-mono cp-num shrink-0">#${escapeHtml(a.token_no)}</span>
                            <span class="text-xs cp-mono cp-num font-bold text-[#182026] bg-[#FAF7F2] px-2.5 py-1 rounded-lg border border-[#E2D9CC] truncate">
                                <i class="fa-regular fa-clock text-[#A8432A] mr-1"></i>${escapeHtml(a.slot || 'Regular')}
                            </span>
                        </div>
                        ${statusBadge}
                    </div>

                    <div class="mb-3">
                        <h3 class="font-extrabold text-[#182026] text-base leading-tight truncate cp-phi-mask">
                            ${escapeHtml(fullName)}
                        </h3>
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 mt-1 text-xs text-[#5C6470] font-semibold">
                            <span class="cp-mono cp-num text-[#182026]">${escapeHtml(a.patient_id)}</span>
                            <span class="cp-mono cp-num">${escapeHtml(a.date || '')}</span>
                            ${a.patient_phone ? `
                                <a href="tel:${escapeHtml(a.patient_phone)}" class="cp-mono cp-num text-[#A8432A] font-bold hover:underline inline-flex items-center gap-1">
                                    <i class="fa-solid fa-phone text-[10px]"></i><span>${escapeHtml(a.patient_phone)}</span>
                                </a>
                            ` : ''}
                        </div>
                    </div>

                    <div class="bg-[#FAF7F2] p-3 rounded-xl border border-[#E2D9CC] text-xs space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#5C6470] font-bold">Doctor</span>
                            <span class="font-extrabold text-[#182026] truncate max-w-[200px]">${escapeHtml(a.doctor_name || 'Unassigned')}</span>
                        </div>
                        ${a.symptoms ? `
                            <div class="flex items-start justify-between gap-2 pt-1.5 border-t border-[#E2D9CC]">
                                <span class="text-[#5C6470] font-bold shrink-0">Reason</span>
                                <span class="font-semibold text-[#4B5563] text-right break-words">${escapeHtml(a.symptoms)}</span>
                            </div>
                        ` : ''}
                    </div>
                </div>

                <div class="pt-3 border-t border-[#E2D9CC] flex items-center justify-between gap-2">
                    <a href="patient_profile.php?id=${encodeURIComponent(a.patient_id)}" class="cp-btn cp-btn-secondary flex-1 !min-h-[44px] !px-3 text-xs">
                        Patient Profile
                    </a>
                    <a href="queue.php" class="cp-btn cp-btn-secondary !min-h-[44px] !w-11 !p-0 text-xs" title="Queue Pipeline" aria-label="Open Queue Pipeline">
                        <i class="fa-solid fa-bars-staggered text-[#0F6B58]"></i>
                    </a>
                    ${a.status !== 'Cancelled' ? `
                        <button type="button" onclick="promptCancelAppointment(${Number(a.id)})" class="cp-btn !min-h-[44px] !w-11 !p-0 text-xs bg-[#FEE2E2] hover:bg-[#FECACA] text-[#C81E1E] border border-[#FCA5A5]" title="Cancel Appointment" aria-label="Cancel Appointment">
                            <i class="fa-solid fa-ban"></i>
                        </button>
                    ` : ''}
                </div>
            `;
            container.appendChild(card);
        });
    }

    function promptCancelAppointment(id) {
        document.getElementById('cancel-modal-appt-id').value = id;
        document.getElementById('cancel-modal-reason').value = '';
        document.getElementById('modal-cancel-appointment').classList.remove('hidden');
        document.getElementById('cancel-modal-reason').focus();
    }

    function closeCancelModal() {
        document.getElementById('modal-cancel-appointment').classList.add('hidden');
    }

    async function executeCancelAppointment() {
        const apptId = document.getElementById('cancel-modal-appt-id').value;
        const reason = document.getElementById('cancel-modal-reason').value.trim() || 'Cancelled by staff';
        const btn = document.getElementById('btn-confirm-cancel-appt');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Cancelling...';
        }

        try {
            const res = await fetch('api/doctors.php?action=cancel_appointment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ appointment_id: apptId, reason })
            });
            const data = await res.json();
            if (data.status === 'success') {
                closeCancelModal();
                showToast('Cancelled', 'Appointment cancelled successfully', 'success');
                loadAppointments();
            } else {
                showToast('Error', data.message || 'Could not cancel', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Error', 'Connection failed', 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Confirm Cancel';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const sp = new URLSearchParams(window.location.search);
        if (sp.get('action') === 'new' && typeof openBookingDrawer === 'function') {
            openBookingDrawer({
                mode: 'appointment',
                doctor_id: sp.get('doctor_id') || '',
                date: sp.get('date') || '',
                onSuccess: () => loadAppointments()
            });
        }
    });
</script>

<?php include 'includes/components/patient_register_modal.php'; ?>
<?php include 'includes/components/booking_drawer.php'; ?>
<?php include 'includes/footer.php'; ?>
