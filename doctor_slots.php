<?php
require_once 'auth.php';
include 'includes/header.php';

$selected_doctor_id = trim($_GET['doctor_id'] ?? '');
$initialDoctorName = 'Doctor';
$initialDoctorInitials = function_exists('cp_initials') ? cp_initials('Doctor', 'DR') : 'DR';

if ($selected_doctor_id !== '') {
    try {
        $docLookupStmt = $conn->prepare("SELECT name FROM doctors WHERE id = ? LIMIT 1");
        if ($docLookupStmt) {
            $docLookupStmt->bind_param("s", $selected_doctor_id);
            $docLookupStmt->execute();
            $docLookupRow = $docLookupStmt->get_result()->fetch_assoc();
            if ($docLookupRow && !empty($docLookupRow['name'])) {
                $initialDoctorName = $docLookupRow['name'];
                $initialDoctorInitials = function_exists('cp_initials') ? cp_initials($initialDoctorName, 'DR') : 'DR';
            }
        }
    } catch (Throwable $e) {
        // Fallback to JS hydration
    }
}
?>

<div class="max-w-[1440px] mx-auto space-y-5 sm:space-y-6 pb-28 md:pb-10">

    <!-- ================= TOP ARCHITECTURAL HEADER ================= -->
    <section class="cp-card p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-cp-enter>
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
                    <i class="fa-regular fa-clock"></i>
                    <span>Scheduling &amp; Availability</span>
                </span>
                <span id="unsaved-badge" class="hidden cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[11px] font-extrabold">
                    <i class="fa-solid fa-circle-dot text-[#B45309] text-[10px]"></i>
                    <span>Unsaved Changes</span>
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight">Doctor Timings &amp; Slots</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] font-medium">Set daily working hours, slot durations, break windows, and active consultation times.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="doctors.php" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs sm:text-sm">
                <i class="fa-solid fa-arrow-left text-[#A8432A]"></i>
                <span>Doctors</span>
            </a>
            <a href="appointments.php" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs sm:text-sm">
                <i class="fa-solid fa-calendar-check text-[#0F6B58]"></i>
                <span>Appointments</span>
            </a>
        </div>
    </section>

    <!-- ================= DOCTOR SELECTOR & SUMMARY STRIP ================= -->
    <section class="cp-card p-4 sm:p-6" data-cp-enter>
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">

            <!-- Doctor Select -->
            <div class="flex-1 min-w-0">
                <label for="slot-doctor-select" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-2">Select Doctor</label>
                <div class="relative">
                    <select id="slot-doctor-select" onchange="onDoctorChanged(this.value)" class="cp-input !pl-11 !pr-10 !min-h-[48px] text-sm sm:text-base font-extrabold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer appearance-none">
                        <option value="">Select a doctor...</option>
                    </select>
                    <i class="fa-solid fa-user-doctor absolute left-4 top-1/2 -translate-y-1/2 text-[#A8432A] text-base pointer-events-none"></i>
                    <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                </div>
            </div>

            <!-- Doctor Details & Slot Stats -->
            <div id="doctor-info-strip" class="flex flex-wrap items-center justify-between sm:justify-start gap-4 bg-[#FAF7F2] px-4 sm:px-5 py-3.5 rounded-2xl border border-[#E2D9CC]">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-12 h-12 rounded-xl bg-[#A8432A] text-white flex items-center justify-center font-extrabold text-base shrink-0" id="doc-avatar-initials">
                        <?php echo htmlspecialchars($initialDoctorInitials); ?>
                    </div>
                    <div class="min-w-0 pr-2">
                        <h2 id="doc-name-display" class="font-extrabold text-sm sm:text-base text-[#182026] truncate"><?php echo htmlspecialchars($initialDoctorName); ?></h2>
                        <p id="doc-specialties-display" class="text-xs font-bold text-[#A8432A] truncate">Loading specialty...</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 pt-2 sm:pt-0 border-t sm:border-t-0 sm:border-l border-[#E2D9CC] sm:pl-4 w-full sm:w-auto justify-around sm:justify-start">
                    <div class="text-center">
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Weekly Slots</span>
                        <span id="doc-total-weekly-slots" class="text-lg sm:text-xl font-extrabold text-[#A8432A] cp-num">0</span>
                    </div>
                    <div class="text-center">
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Open Days</span>
                        <span id="doc-active-days-count" class="text-lg sm:text-xl font-extrabold text-[#0F6B58] cp-num">0 / 7</span>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- ================= 7-DAY NAVIGATION RIBBON ================= -->
    <section class="cp-card p-4 sm:p-5 space-y-3" data-cp-enter>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <span class="text-sm font-extrabold text-[#182026]">Select Day to Edit</span>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="copyActiveDayToWeekdays()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !px-3.5 !text-xs">
                    <i class="fa-regular fa-copy text-[#A8432A]"></i>
                    <span>Copy to Mon - Fri</span>
                </button>
                <button type="button" onclick="copyActiveDayToAll()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !px-3.5 !text-xs">
                    <i class="fa-solid fa-clone text-[#0F6B58]"></i>
                    <span>Copy to All Days</span>
                </button>
            </div>
        </div>

        <!-- 7 Day Tabs -->
        <div id="day-tabs-grid" class="flex overflow-x-auto no-scrollbar md:grid md:grid-cols-7 gap-2.5 pb-1">
            <!-- Populated dynamically -->
        </div>
    </section>

    <!-- ================= DAY CONFIGURATOR (2 COLUMNS) ================= -->
    <section id="day-configurator-section" class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">

        <!-- LEFT COLUMN: Shift Settings (lg:col-span-6) -->
        <div class="lg:col-span-6 space-y-5">

            <!-- Day Working Status Card -->
            <div class="cp-card p-5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div id="day-status-avatar" class="w-12 h-12 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg font-bold shrink-0">
                        <i class="fa-solid fa-calendar-check" id="day-status-icon"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 id="active-day-heading" class="text-lg sm:text-xl font-extrabold text-[#182026] truncate">Monday</h3>
                        <p id="day-avail-subtext" class="text-xs sm:text-sm font-bold text-[#0F6B58] truncate">Open for patient appointments</p>
                    </div>
                </div>

                <!-- Tactile Toggle Switch with keyboard focus-visible ring -->
                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none shrink-0" aria-label="Toggle day availability">
                    <input type="checkbox" id="day-avail-toggle" onchange="toggleDayAvailability(this.checked)" class="sr-only peer" checked>
                    <div class="relative w-14 h-8 bg-[#CBBFA9] rounded-full transition-colors peer-checked:bg-[#0F6B58] peer-focus-visible:ring-2 peer-focus-visible:ring-[#A8432A] peer-focus-visible:ring-offset-2 after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-white after:rounded-full after:h-6 after:w-6 after:shadow-xs after:transition-transform peer-checked:after:translate-x-6"></div>
                </label>
            </div>

            <!-- Shift & Duration Controls (Visible when Day is Open) -->
            <div id="shift-controls-section" class="cp-card p-5 sm:p-6 space-y-5">

                <!-- Start & End Time -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="shift-start-time" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Shift Starts</label>
                        <div class="relative">
                            <select id="shift-start-time" onchange="onTimeParamsChanged()" class="cp-input cp-mono cp-num !min-h-[46px] !pl-3.5 !pr-9 text-sm sm:text-base font-bold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer appearance-none">
                                <!-- Populated via JS -->
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                        </div>
                    </div>
                    <div>
                        <label for="shift-end-time" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Shift Ends</label>
                        <div class="relative">
                            <select id="shift-end-time" onchange="onTimeParamsChanged()" class="cp-input cp-mono cp-num !min-h-[46px] !pl-3.5 !pr-9 text-sm sm:text-base font-bold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer appearance-none">
                                <!-- Populated via JS -->
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                <!-- Slot Duration -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470]">Consultation Duration</label>
                        <span id="active-duration-badge" class="cp-pill cp-num text-xs bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">30 Min</span>
                    </div>
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                        <button type="button" onclick="setSlotDuration(15)" class="dur-btn min-h-[44px] py-2.5 px-2 rounded-xl border transition font-extrabold text-xs sm:text-sm cp-num cursor-pointer text-center" data-dur="15">
                            15 min
                        </button>
                        <button type="button" onclick="setSlotDuration(20)" class="dur-btn min-h-[44px] py-2.5 px-2 rounded-xl border transition font-extrabold text-xs sm:text-sm cp-num cursor-pointer text-center" data-dur="20">
                            20 min
                        </button>
                        <button type="button" onclick="setSlotDuration(30)" class="dur-btn min-h-[44px] py-2.5 px-2 rounded-xl border transition font-extrabold text-xs sm:text-sm cp-num cursor-pointer text-center" data-dur="30">
                            30 min
                        </button>
                        <button type="button" onclick="setSlotDuration(45)" class="dur-btn min-h-[44px] py-2.5 px-2 rounded-xl border transition font-extrabold text-xs sm:text-sm cp-num cursor-pointer text-center" data-dur="45">
                            45 min
                        </button>
                        <button type="button" onclick="setSlotDuration(60)" class="dur-btn min-h-[44px] py-2.5 px-2 rounded-xl border transition font-extrabold text-xs sm:text-sm cp-num cursor-pointer text-center" data-dur="60">
                            60 min
                        </button>
                    </div>
                </div>

                <!-- Lunch / Tea Break -->
                <div class="pt-4 border-t border-[#E2D9CC]">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-extrabold text-[#182026] flex items-center gap-2">
                            <i class="fa-solid fa-mug-saucer text-[#B45309]"></i>
                            <span>Lunch / Tea Break</span>
                        </span>

                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <span id="break-toggle-label" class="text-xs font-bold text-[#4B5563]">Included</span>
                            <input type="checkbox" id="break-enabled-toggle" onchange="onBreakToggleChanged(this.checked)" class="sr-only peer" checked>
                            <div class="relative w-11 h-6 bg-[#CBBFA9] rounded-full transition-colors peer-checked:bg-[#B45309] peer-focus-visible:ring-2 peer-focus-visible:ring-[#A8432A] peer-focus-visible:ring-offset-2 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:shadow-xs after:transition-transform peer-checked:after:translate-x-5"></div>
                        </label>
                    </div>

                    <div id="break-times-row" class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-[#FEF3C7]/45 p-3.5 rounded-xl border border-[#FCD34D]">
                        <div>
                            <label for="break-start-time" class="block text-xs font-bold text-[#78350F] mb-1">Break Starts</label>
                            <select id="break-start-time" onchange="onTimeParamsChanged()" class="cp-input cp-mono cp-num !min-h-[44px] px-3 text-sm font-bold text-[#182026] bg-white cursor-pointer">
                                <!-- Populated via JS -->
                            </select>
                        </div>
                        <div>
                            <label for="break-end-time" class="block text-xs font-bold text-[#78350F] mb-1">Break Ends</label>
                            <select id="break-end-time" onchange="onTimeParamsChanged()" class="cp-input cp-mono cp-num !min-h-[44px] px-3 text-sm font-bold text-[#182026] bg-white cursor-pointer">
                                <!-- Populated via JS -->
                            </select>
                        </div>
                    </div>

                    <div id="break-disabled-notice" class="hidden p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-center text-xs font-bold text-[#5C6470]">
                        No break scheduled. Consultation slots run continuously.
                    </div>
                </div>

            </div>

            <!-- Day Off Notice (Visible when Day is Off) -->
            <div id="day-off-banner" class="hidden cp-card bg-[#FEF3C7]/45 !border-[#FCD34D] p-7 sm:p-8 text-center space-y-3">
                <div class="w-14 h-14 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-2xl mx-auto">
                    <i class="fa-solid fa-calendar-xmark"></i>
                </div>
                <h4 class="text-lg font-extrabold text-[#182026]">Day Off (Closed)</h4>
                <p class="text-sm font-medium text-[#78350F]">No appointments will be booked for this doctor on <span class="font-extrabold" id="day-off-name">Monday</span>.</p>
                <button type="button" onclick="document.getElementById('day-avail-toggle').click()" class="cp-btn cp-btn-pine !min-h-[44px] !px-5 text-sm">
                    <i class="fa-solid fa-calendar-plus"></i>
                    <span>Make This Day Open</span>
                </button>
            </div>

        </div>

        <!-- RIGHT COLUMN: Single-Day Slot Cards & Save (lg:col-span-6) -->
        <div class="lg:col-span-6 space-y-5">

            <div class="cp-card p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <!-- Header -->
                    <div class="flex items-center justify-between gap-2 pb-3 mb-4 border-b border-[#E2D9CC]">
                        <div class="min-w-0">
                            <h4 class="font-extrabold text-base sm:text-lg text-[#182026] flex flex-wrap items-center gap-1.5">
                                <span>Consultation Slots</span>
                                <span class="text-[#A8432A]" id="slots-preview-day-name">(Monday)</span>
                            </h4>
                            <p class="text-xs font-semibold text-[#5C6470] mt-0.5">Tap any time pill below to enable or pause that slot</p>
                        </div>
                        <span id="slots-count-pill" class="cp-pill cp-num text-xs sm:text-sm bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] shrink-0">
                            0 Slots
                        </span>
                    </div>

                    <!-- Fast Bulk Toggles -->
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5 bg-[#FAF7F2] p-2.5 rounded-xl border border-[#E2D9CC]">
                        <span class="text-xs font-extrabold text-[#4B5563] px-1">Quick Adjust:</span>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <button type="button" onclick="enableAllDaySlots()" class="cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 !text-xs text-[#0F6B58]">
                                Enable All
                            </button>
                            <button type="button" onclick="disableAllDaySlots()" class="cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 !text-xs text-[#C81E1E]">
                                Disable All
                            </button>
                            <button type="button" onclick="resetDaySlots()" class="cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 !text-xs text-[#A8432A]">
                                Reset
                            </button>
                        </div>
                    </div>

                    <!-- Grouped Time-Slot Pills Container -->
                    <div id="slots-chips-container" class="space-y-3 max-h-[460px] overflow-y-auto custom-scrollbar p-3 bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC]" aria-live="polite">
                        <!-- Populated via JS / Inline Skeleton -->
                    </div>
                </div>

                <!-- Primary Save Schedule Button -->
                <button type="button" id="btn-save-all-schedules" onclick="saveAllDoctorSchedules()" class="cp-btn cp-btn-primary mt-5 w-full !min-h-[48px] text-sm sm:text-base">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save Doctor Schedule</span>
                </button>
            </div>

        </div>

    </section>

    <!-- ================= WEEKLY SCHEDULE OVERVIEW (DESKTOP GRID + MOBILE SINGLE-DAY CARDS) ================= -->
    <section class="cp-card p-5 sm:p-6 space-y-4" data-cp-enter>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-extrabold text-base sm:text-lg text-[#182026] flex items-center gap-2">
                    <i class="fa-solid fa-table-list text-[#A8432A]"></i>
                    <span>Full Week Overview</span>
                </h2>
                <p class="text-xs font-semibold text-[#5C6470] mt-0.5">Select any day to customize its shift timings and active consultation slots</p>
            </div>
        </div>

        <!-- Mobile Single-Day Slot Cards (< 768px) -->
        <div id="weekly-overview-mobile" class="md:hidden space-y-3" aria-live="polite">
            <!-- Populated via JS / Inline Skeleton -->
        </div>

        <!-- Desktop Weekly Schedule Grid (>= 768px) -->
        <div class="hidden md:block overflow-x-auto custom-scrollbar rounded-xl border border-[#E2D9CC]">
            <table class="w-full text-left text-xs text-[#4B5563]">
                <thead class="border-b border-[#E2D9CC] bg-[#FAF7F2] text-[#182026] font-extrabold uppercase text-[11px] tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4">Day</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Shift Hours</th>
                        <th class="py-3.5 px-4">Lunch Break</th>
                        <th class="py-3.5 px-4 text-right">Duration</th>
                        <th class="py-3.5 px-4 text-right">Total Slots</th>
                        <th class="py-3.5 px-4 text-right">Edit</th>
                    </tr>
                </thead>
                <tbody id="weekly-overview-tbody" class="divide-y divide-[#E2D9CC] bg-white">
                    <!-- Populated via JS / Inline Skeleton -->
                </tbody>
            </table>
        </div>
    </section>

</div>

<!-- ================= STICKY MOBILE SAVE BAR (< 768px) ================= -->
<div id="sticky-save-bar" class="md:hidden fixed bottom-[calc(4.6rem+env(safe-area-inset-bottom))] left-3 right-3 z-30 bg-[#182026] text-white p-3.5 rounded-2xl shadow-xl border border-[#2A353E] flex items-center justify-between gap-3">
    <div class="min-w-0">
        <div class="font-extrabold text-sm text-white truncate" id="floating-doc-name"><?php echo htmlspecialchars($initialDoctorName); ?></div>
        <div class="text-xs font-semibold text-[#F2C9BE] cp-num truncate" id="floating-slot-summary">0 Slots</div>
    </div>
    <button type="button" onclick="saveAllDoctorSchedules()" id="btn-floating-save" class="cp-btn cp-btn-primary !min-h-[44px] !px-4 !text-xs shrink-0">
        <i class="fa-solid fa-floppy-disk"></i>
        <span>Save</span>
    </button>
</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
    let allDoctorsList = [];
    let currentDoctorId = "<?php echo htmlspecialchars($selected_doctor_id, ENT_QUOTES, 'UTF-8'); ?>";
    let currentDoctorName = <?php echo json_encode($initialDoctorName); ?>;
    let activeDay = 'Monday';
    let doctorSchedules = [];
    let hasUnsavedChanges = false;

    const daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    document.addEventListener('DOMContentLoaded', () => {
        if (window.CarePulseMotion) {
            CarePulseMotion.staggerEnter('[data-cp-enter]', { y: 12, duration: 0.24, stagger: 0.04 });
        }

        loadDoctors();

        // Keyboard Shortcut: Ctrl+S / Cmd+S to save
        window.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                saveAllDoctorSchedules();
            }
        });

        // Warn before leaving with unsaved changes
        window.addEventListener('beforeunload', (e) => {
            if (hasUnsavedChanges) {
                e.preventDefault();
                e.returnValue = '';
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

    /**
     * Mirrors includes/hospital_config.php cp_initials()
     */
    function cpInitials(name, fallback = 'DR') {
        const clean = String(name || '').replace(/^(Dr\.?|Doctor|Mr\.?|Mrs\.?|Ms\.?)\s+/i, '').trim();
        if (!clean) return fallback;
        const parts = clean.split(/\s+/).filter(Boolean);
        if (parts.length >= 2) {
            return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
        }
        return clean.substring(0, 2).toUpperCase();
    }

    function setDirty(isDirty = true) {
        hasUnsavedChanges = isDirty;
        const badge = document.getElementById('unsaved-badge');
        if (badge) badge.classList.toggle('hidden', !isDirty);
    }

    function renderSlotScheduleSkeletons() {
        const chipsEl = document.getElementById('slots-chips-container');
        if (chipsEl && window.HospitalPreloader) {
            HospitalPreloader.renderSkeleton(chipsEl, 'slots', 9);
        }

        const mobileEl = document.getElementById('weekly-overview-mobile');
        if (mobileEl && window.HospitalPreloader) {
            HospitalPreloader.renderSkeleton(mobileEl, 'cards', 3);
        }

        const tbody = document.getElementById('weekly-overview-tbody');
        if (tbody) {
            tbody.innerHTML = Array.from({ length: 4 }).map(() => `
                <tr>
                    <td class="py-3.5 px-4"><div class="cp-skel h-4 w-20"></div></td>
                    <td class="py-3.5 px-4"><div class="cp-skel h-6 w-20 rounded-full"></div></td>
                    <td class="py-3.5 px-4"><div class="cp-skel h-4 w-32"></div></td>
                    <td class="py-3.5 px-4"><div class="cp-skel h-4 w-24"></div></td>
                    <td class="py-3.5 px-4"><div class="cp-skel h-4 w-12 ml-auto"></div></td>
                    <td class="py-3.5 px-4"><div class="cp-skel h-4 w-16 ml-auto"></div></td>
                    <td class="py-3.5 px-4"><div class="cp-skel h-8 w-14 ml-auto rounded-lg"></div></td>
                </tr>
            `).join('');
        }
    }

    // ================= 1. LOAD DOCTORS =================
    async function loadDoctors() {
        renderSlotScheduleSkeletons();
        if (window.HospitalPreloader) {
            HospitalPreloader.show({
                title: 'Loading Doctor Roster',
                subtitle: 'Fetching registered clinicians and schedule rules...',
                onRetry: loadDoctors
            });
        }

        try {
            const res = await fetch('api/doctors.php?action=get_hospital_doctors');
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            if (data.status === 'success') {
                allDoctorsList = data.doctors || [];
                const select = document.getElementById('slot-doctor-select');
                select.innerHTML = '';

                if (allDoctorsList.length === 0) {
                    select.innerHTML = '<option value="">No doctors registered yet</option>';
                    if (window.HospitalPreloader) {
                        HospitalPreloader.clearSkeleton('slots-chips-container');
                        HospitalPreloader.clearSkeleton('weekly-overview-mobile');
                        HospitalPreloader.setSuccess('No doctors registered yet.');
                    }
                    const chipsEl = document.getElementById('slots-chips-container');
                    if (chipsEl) chipsEl.innerHTML = '<div class="text-center py-8 text-xs font-bold text-[#5C6470]">Add a doctor in Doctors Directory to configure schedule slots.</div>';
                    const mobileEl = document.getElementById('weekly-overview-mobile');
                    if (mobileEl) mobileEl.innerHTML = '<div class="cp-card p-6 text-center text-xs font-bold text-[#5C6470]">No doctor selected.</div>';
                    const tbody = document.getElementById('weekly-overview-tbody');
                    if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-xs font-bold text-[#5C6470]">No doctors registered yet.</td></tr>';
                    return;
                }

                allDoctorsList.forEach(doc => {
                    const opt = document.createElement('option');
                    opt.value = doc.id;
                    const cats = (doc.categories || []).join(', ') || 'General Medicine';
                    opt.textContent = `${doc.name} (${cats})`;
                    select.appendChild(opt);
                });

                if (currentDoctorId && allDoctorsList.some(d => d.id === currentDoctorId)) {
                    select.value = currentDoctorId;
                } else {
                    currentDoctorId = allDoctorsList[0].id;
                    select.value = currentDoctorId;
                }

                updateDoctorInfoStrip();
                await loadDoctorSchedules(currentDoctorId);
            } else {
                throw new Error(data.message || 'Could not load doctors');
            }
        } catch (e) {
            console.error('Error loading doctors:', e);
            if (window.HospitalPreloader) {
                HospitalPreloader.clearSkeleton('slots-chips-container');
                HospitalPreloader.clearSkeleton('weekly-overview-mobile');
                HospitalPreloader.showError({
                    title: 'Doctor Roster Sync Failed',
                    message: 'Could not load hospital doctors.',
                    detail: e.message || 'Connection failed',
                    onRetry: loadDoctors
                });
            }
            const chipsEl = document.getElementById('slots-chips-container');
            if (chipsEl) {
                chipsEl.innerHTML = `
                    <div class="text-center py-8 px-4 space-y-3">
                        <p class="text-xs font-bold text-[#C81E1E]">Unable to load doctors list.</p>
                        <button type="button" onclick="loadDoctors()" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
                            <i class="fa-solid fa-arrows-rotate"></i>
                            <span>Retry</span>
                        </button>
                    </div>
                `;
            }
            const mobileEl = document.getElementById('weekly-overview-mobile');
            if (mobileEl) mobileEl.innerHTML = '<div class="cp-card p-6 text-center text-xs font-bold text-[#5C6470]">Could not load schedule overview. Use Retry above.</div>';
            const tbody = document.getElementById('weekly-overview-tbody');
            if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-xs font-bold text-[#C81E1E]">Could not load schedule overview.</td></tr>';
            showToast('Error', 'Could not load doctors', 'error');
        }
    }

    function applyDoctorSwitch(docId) {
        currentDoctorId = docId;
        setDirty(false);
        updateDoctorInfoStrip();
        loadDoctorSchedules(docId);
    }

    function onDoctorChanged(docId) {
        if (hasUnsavedChanges) {
            const previousId = currentDoctorId;
            if (typeof openConfirmModal === 'function') {
                openConfirmModal(
                    'Unsaved Schedule Changes',
                    'You have unsaved slot modifications for the current doctor.',
                    '<p class="text-xs sm:text-sm text-[#4B5563]">Switch doctors anyway and discard unsaved changes?</p>',
                    () => applyDoctorSwitch(docId),
                    'info',
                    () => {
                        const sel = document.getElementById('slot-doctor-select');
                        if (sel) sel.value = previousId;
                    }
                );
                return;
            }
            if (!confirm('You have unsaved changes. Discard and switch doctor?')) {
                document.getElementById('slot-doctor-select').value = currentDoctorId;
                return;
            }
        }
        applyDoctorSwitch(docId);
    }

    function updateDoctorInfoStrip() {
        const doc = allDoctorsList.find(d => d.id === currentDoctorId);
        if (!doc) return;

        currentDoctorName = doc.name;
        document.getElementById('doc-name-display').textContent = doc.name;
        document.getElementById('floating-doc-name').textContent = doc.name;
        document.getElementById('doc-specialties-display').textContent = (doc.categories || []).join(', ') || 'General Medicine';

        const initials = cpInitials(doc.name, 'DR');
        document.getElementById('doc-avatar-initials').textContent = initials;
    }

    // ================= 2. LOAD SCHEDULES =================
    async function loadDoctorSchedules(docId) {
        if (!docId) return;
        renderSlotScheduleSkeletons();
        if (window.HospitalPreloader) {
            HospitalPreloader.show({
                title: 'Loading Slot Schedule',
                subtitle: 'Synchronizing weekly shift timings and slot availability...',
                onRetry: () => loadDoctorSchedules(docId)
            });
        }

        try {
            const res = await fetch(`api/doctors.php?action=get_doctor_day_schedules&doctor_id=${encodeURIComponent(docId)}`);
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            if (data.status === 'success') {
                doctorSchedules = data.schedules || [];
                setDirty(false);
                if (window.HospitalPreloader) {
                    HospitalPreloader.clearSkeleton('slots-chips-container');
                    HospitalPreloader.clearSkeleton('weekly-overview-mobile');
                }
                renderDayTabs();
                renderActiveDayEditor();
                renderWeeklyOverviewTable();
                updateWeeklySummaryStats();

                if (window.HospitalPreloader) {
                    HospitalPreloader.setSuccess(`Schedule synchronized for ${currentDoctorName || 'doctor'}.`);
                }
            } else {
                throw new Error(data.message || 'Could not load schedules');
            }
        } catch (e) {
            console.error(e);
            if (window.HospitalPreloader) {
                HospitalPreloader.showError({
                    title: 'Schedule Sync Interrupted',
                    message: 'Could not retrieve doctor slot schedules.',
                    detail: e.message || 'Connection failed',
                    onRetry: () => loadDoctorSchedules(docId)
                });
            }
            showToast('Error', 'Connection failed', 'error');
        }
    }

    function getDayConfig(day) {
        let conf = doctorSchedules.find(s => s.day_of_week === day);
        if (!conf) {
            conf = {
                day_of_week: day,
                is_available: (day === 'Sunday' ? 0 : 1),
                start_time: '09:00 AM',
                end_time: '05:00 PM',
                duration_minutes: 30,
                break_start: '01:00 PM',
                break_end: '02:00 PM',
                slots: []
            };
            doctorSchedules.push(conf);
        }
        return conf;
    }

    function updateWeeklySummaryStats() {
        let totalSlots = 0;
        let activeDays = 0;

        daysOfWeek.forEach(day => {
            const c = getDayConfig(day);
            if (Number(c.is_available) === 1) {
                activeDays++;
                totalSlots += (c.slots || []).length;
            }
        });

        document.getElementById('doc-total-weekly-slots').textContent = totalSlots;
        document.getElementById('doc-active-days-count').textContent = `${activeDays} / 7`;
        document.getElementById('floating-slot-summary').textContent = `${totalSlots} Total Slots (${activeDays} Days Open)`;
    }

    // ================= 3. DAY TABS =================
    function renderDayTabs() {
        const container = document.getElementById('day-tabs-grid');
        container.innerHTML = '';

        daysOfWeek.forEach(day => {
            const sched = getDayConfig(day);
            const isSelected = (day === activeDay);
            const isAvail = (Number(sched.is_available) === 1);
            const slotCount = (sched.slots || []).length;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `min-h-[62px] p-3 rounded-xl transition flex flex-col items-center justify-center gap-1 border min-w-[92px] md:min-w-0 shrink-0 cursor-pointer select-none text-center ${
                isSelected
                    ? 'bg-[#A8432A] text-white border-[#A8432A] shadow-xs font-extrabold'
                    : (isAvail
                        ? 'bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] border-[#E2D9CC] hover:border-[#CBBFA9] font-bold'
                        : 'bg-[#FAF7F2]/60 text-[#5C6470] border-[#E2D9CC] font-semibold')
            }`;

            btn.innerHTML = `
                <span class="text-xs sm:text-sm font-extrabold tracking-tight">${day.substring(0, 3).toUpperCase()}</span>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full cp-num ${
                    isSelected
                        ? 'bg-white/20 text-white'
                        : (isAvail ? 'bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]' : 'bg-[#F2ECE1] text-[#5C6470]')
                }">
                    ${isAvail ? `${slotCount} Slots` : 'Off'}
                </span>
            `;
            btn.onclick = () => switchActiveDay(day);
            container.appendChild(btn);
        });
    }

    function switchActiveDay(day, scrollToEditor = false) {
        activeDay = day;
        renderDayTabs();
        renderActiveDayEditor();
        renderWeeklyOverviewTable();

        if (scrollToEditor) {
            const target = document.getElementById('day-configurator-section');
            if (target) {
                window.scrollTo({
                    top: Math.max(0, target.getBoundingClientRect().top + window.pageYOffset - 90),
                    behavior: 'smooth'
                });
            }
        }
    }

    // ================= 4. TIME UTILITIES =================
    function generateTimeList() {
        const list = [];
        for (let h = 6; h <= 22; h++) {
            for (let m of [0, 30]) {
                if (h === 22 && m > 0) break;
                const h12 = (h % 12 === 0) ? 12 : (h % 12);
                const ampm = (h < 12) ? 'AM' : 'PM';
                list.push(`${String(h12).padStart(2, '0')}:${String(m).padStart(2, '0')} ${ampm}`);
            }
        }
        return list;
    }

    function populateSelect(selectId, options, selectedVal) {
        const sel = document.getElementById(selectId);
        if (!sel) return;
        sel.innerHTML = '';
        options.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t;
            opt.textContent = t;
            if (t === selectedVal) opt.selected = true;
            sel.appendChild(opt);
        });
        if (selectedVal && !options.includes(selectedVal)) {
            const custom = document.createElement('option');
            custom.value = selectedVal;
            custom.textContent = selectedVal;
            custom.selected = true;
            sel.appendChild(custom);
        }
    }

    function parseTimeMinutes(tStr) {
        if (!tStr) return null;
        const match = tStr.trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
        if (!match) return null;
        let h = parseInt(match[1], 10);
        const m = parseInt(match[2], 10);
        const p = match[3].toUpperCase();
        if (p === 'PM' && h < 12) h += 12;
        if (p === 'AM' && h === 12) h = 0;
        return h * 60 + m;
    }

    function computeSlots(start, end, duration, breakStart, breakEnd) {
        duration = Number(duration) || 30;
        const sMin = parseTimeMinutes(start);
        const eMin = parseTimeMinutes(end);
        if (sMin === null || eMin === null || sMin >= eMin) return [];

        const bSMin = breakStart ? parseTimeMinutes(breakStart) : null;
        const bEMin = breakEnd ? parseTimeMinutes(breakEnd) : null;

        const result = [];
        let curr = sMin;
        while (curr + duration <= eMin) {
            const slotEnd = curr + duration;
            let inBreak = false;
            if (bSMin !== null && bEMin !== null && bSMin < bEMin) {
                if (curr < bEMin && slotEnd > bSMin) {
                    inBreak = true;
                }
            }

            if (!inBreak) {
                const h24 = Math.floor(curr / 60);
                const m = curr % 60;
                const h12 = (h24 % 12 === 0) ? 12 : (h24 % 12);
                const ampm = (h24 < 12) ? 'AM' : 'PM';
                result.push(`${String(h12).padStart(2, '0')}:${String(m).padStart(2, '0')} ${ampm}`);
            }
            curr += duration;
        }
        return result;
    }

    // ================= 5. RENDER ACTIVE DAY EDITOR =================
    function renderActiveDayEditor() {
        const conf = getDayConfig(activeDay);
        const times = generateTimeList();

        document.getElementById('active-day-heading').textContent = activeDay;
        document.getElementById('slots-preview-day-name').textContent = `(${activeDay})`;
        document.getElementById('day-off-name').textContent = activeDay;

        const isAvail = (Number(conf.is_available) === 1);
        const toggle = document.getElementById('day-avail-toggle');
        const iconBg = document.getElementById('day-status-avatar');
        const icon = document.getElementById('day-status-icon');
        const subtext = document.getElementById('day-avail-subtext');
        const controls = document.getElementById('shift-controls-section');
        const banner = document.getElementById('day-off-banner');

        toggle.checked = isAvail;
        iconBg.className = isAvail
            ? 'w-12 h-12 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg font-bold shrink-0'
            : 'w-12 h-12 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-lg font-bold shrink-0';
        icon.className = isAvail ? 'fa-solid fa-calendar-check' : 'fa-solid fa-calendar-xmark';
        subtext.textContent = isAvail ? 'Open for patient appointments' : 'Doctor is marked as Day Off';
        subtext.className = isAvail ? 'text-xs sm:text-sm font-bold text-[#0F6B58] truncate' : 'text-xs sm:text-sm font-bold text-[#B45309] truncate';

        controls.classList.toggle('hidden', !isAvail);
        banner.classList.toggle('hidden', isAvail);

        populateSelect('shift-start-time', times, conf.start_time || '09:00 AM');
        populateSelect('shift-end-time', times, conf.end_time || '05:00 PM');

        const hasBreak = Boolean(conf.break_start && conf.break_end);
        const breakToggle = document.getElementById('break-enabled-toggle');
        const breakRow = document.getElementById('break-times-row');
        const breakNotice = document.getElementById('break-disabled-notice');
        const breakLabel = document.getElementById('break-toggle-label');

        breakToggle.checked = hasBreak;
        breakLabel.textContent = hasBreak ? 'Included' : 'None';
        breakRow.classList.toggle('hidden', !hasBreak);
        breakNotice.classList.toggle('hidden', hasBreak);

        populateSelect('break-start-time', times, conf.break_start || '01:00 PM');
        populateSelect('break-end-time', times, conf.break_end || '02:00 PM');

        updateDurationButtons(conf.duration_minutes || 30);
        renderSlotsChips(conf);
    }

    function toggleDayAvailability(isChecked) {
        const conf = getDayConfig(activeDay);
        conf.is_available = isChecked ? 1 : 0;
        if (isChecked && (!conf.slots || conf.slots.length === 0)) {
            conf.slots = computeSlots(conf.start_time, conf.end_time, conf.duration_minutes, conf.break_start, conf.break_end);
            conf.custom_slots = conf.slots;
        }
        setDirty(true);
        renderDayTabs();
        renderActiveDayEditor();
        renderWeeklyOverviewTable();
        updateWeeklySummaryStats();
    }

    function updateDurationButtons(dur) {
        document.getElementById('active-duration-badge').textContent = `${dur} Min`;
        document.querySelectorAll('.dur-btn').forEach(btn => {
            const bDur = Number(btn.getAttribute('data-dur'));
            if (bDur === Number(dur)) {
                btn.className = "dur-btn min-h-[44px] py-2.5 px-2 rounded-xl border border-[#A8432A] bg-[#A8432A] text-white font-extrabold text-xs sm:text-sm cp-num shadow-xs transition cursor-pointer text-center";
            } else {
                btn.className = "dur-btn min-h-[44px] py-2.5 px-2 rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] font-bold text-xs sm:text-sm cp-num transition cursor-pointer text-center";
            }
        });
    }

    function setSlotDuration(dur) {
        const conf = getDayConfig(activeDay);
        conf.duration_minutes = dur;
        updateDurationButtons(dur);
        conf.custom_slots = null;
        recalculateSlots();
    }

    function onBreakToggleChanged(isChecked) {
        const conf = getDayConfig(activeDay);
        const breakRow = document.getElementById('break-times-row');
        const breakNotice = document.getElementById('break-disabled-notice');
        const breakLabel = document.getElementById('break-toggle-label');

        breakRow.classList.toggle('hidden', !isChecked);
        breakNotice.classList.toggle('hidden', isChecked);
        breakLabel.textContent = isChecked ? 'Included' : 'None';

        if (isChecked) {
            conf.break_start = document.getElementById('break-start-time').value || '01:00 PM';
            conf.break_end = document.getElementById('break-end-time').value || '02:00 PM';
        } else {
            conf.break_start = null;
            conf.break_end = null;
        }
        recalculateSlots();
    }

    function onTimeParamsChanged() {
        const conf = getDayConfig(activeDay);
        conf.start_time = document.getElementById('shift-start-time').value;
        conf.end_time = document.getElementById('shift-end-time').value;

        const breakToggle = document.getElementById('break-enabled-toggle');
        if (breakToggle.checked) {
            conf.break_start = document.getElementById('break-start-time').value;
            conf.break_end = document.getElementById('break-end-time').value;
        } else {
            conf.break_start = null;
            conf.break_end = null;
        }
        recalculateSlots();
    }

    function recalculateSlots() {
        const conf = getDayConfig(activeDay);
        const generated = computeSlots(conf.start_time, conf.end_time, conf.duration_minutes, conf.break_start, conf.break_end);
        conf.slots = generated;
        conf.custom_slots = generated;
        setDirty(true);
        renderSlotsChips(conf);
        renderDayTabs();
        renderWeeklyOverviewTable();
        updateWeeklySummaryStats();
    }

    // ================= 6. RENDER SLOTS CHIPS (TERRACOTTA & PINE PILLS) =================
    function renderSlotsChips(conf) {
        const container = document.getElementById('slots-chips-container');
        const pill = document.getElementById('slots-count-pill');
        const activeSlots = conf.slots || [];
        const fullGenerated = computeSlots(conf.start_time, conf.end_time, conf.duration_minutes, conf.break_start, conf.break_end);

        pill.textContent = `${activeSlots.length} Slot${activeSlots.length === 1 ? '' : 's'}`;

        if (Number(conf.is_available) !== 1) {
            container.innerHTML = `
                <div class="text-center py-8 px-4 text-[#78350F] font-bold text-xs sm:text-sm bg-[#FEF3C7]/45 rounded-xl border border-[#FCD34D]">
                    <i class="fa-solid fa-calendar-xmark text-[#B45309] mr-1.5"></i>
                    ${escapeHtml(activeDay)} is marked as Day Off. Toggle availability on to generate slots.
                </div>
            `;
            return;
        }

        if (fullGenerated.length === 0) {
            container.innerHTML = `
                <div class="text-center py-8 px-4 text-[#5C6470] font-bold text-xs sm:text-sm">
                    No slots generated. Verify that Shift Starts is earlier than Shift Ends.
                </div>
            `;
            return;
        }

        const morning = [];
        const afternoon = [];
        const evening = [];

        fullGenerated.forEach(slot => {
            const min = parseTimeMinutes(slot);
            if (min < 720) morning.push(slot);
            else if (min < 1020) afternoon.push(slot);
            else evening.push(slot);
        });

        let html = '';

        function renderGroup(title, iconClass, slots) {
            if (slots.length === 0) return '';
            const activeInGroup = slots.filter(s => activeSlots.includes(s)).length;
            return `
                <div class="bg-white p-3.5 rounded-xl border border-[#E2D9CC]">
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-xs sm:text-sm font-extrabold text-[#182026] flex items-center gap-1.5">
                            <i class="${iconClass}"></i>
                            <span>${title}</span>
                        </span>
                        <span class="cp-pill cp-num text-[11px] text-[#182026] bg-[#FAF7F2] border border-[#E2D9CC]">
                            ${activeInGroup} / ${slots.length}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        ${slots.map(s => {
                            const isEnabled = activeSlots.includes(s);
                            const safeSlot = escapeHtml(s);
                            if (isEnabled) {
                                return `
                                    <button type="button" data-slot="${safeSlot}" onclick="toggleSlotExclusion(this.dataset.slot)" class="min-h-[44px] py-2 px-3 rounded-xl bg-[#E7F5F1] hover:bg-[#FCEEE9] border border-[#A7DFD2] hover:border-[#F2C9BE] text-xs sm:text-sm cp-mono cp-num font-bold text-[#0F6B58] hover:text-[#A8432A] transition cursor-pointer flex items-center justify-between gap-2" title="Tap to pause slot">
                                        <span>${safeSlot}</span>
                                        <i class="fa-solid fa-check text-xs"></i>
                                    </button>
                                `;
                            } else {
                                return `
                                    <button type="button" data-slot="${safeSlot}" onclick="toggleSlotExclusion(this.dataset.slot)" class="min-h-[44px] py-2 px-3 rounded-xl bg-[#FAF7F2] border border-dashed border-[#CBBFA9] hover:bg-[#E7F5F1] hover:border-[#A7DFD2] text-xs sm:text-sm cp-mono cp-num font-semibold text-[#5C6470] hover:text-[#0F6B58] line-through hover:no-underline transition cursor-pointer flex items-center justify-between gap-2" title="Tap to restore slot">
                                        <span>${safeSlot}</span>
                                        <i class="fa-solid fa-plus text-xs"></i>
                                    </button>
                                `;
                            }
                        }).join('')}
                    </div>
                </div>
            `;
        }

        html += renderGroup('Morning', 'fa-regular fa-sun text-[#A8432A]', morning);
        html += renderGroup('Afternoon', 'fa-solid fa-sun text-[#B45309]', afternoon);
        html += renderGroup('Evening', 'fa-solid fa-moon text-[#0F6B58]', evening);

        container.innerHTML = html;
    }

    function toggleSlotExclusion(slotTime) {
        const conf = getDayConfig(activeDay);
        const currentSlots = conf.slots || [];
        if (currentSlots.includes(slotTime)) {
            conf.slots = currentSlots.filter(s => s !== slotTime);
        } else {
            conf.slots = [...currentSlots, slotTime];
            conf.slots.sort((a, b) => parseTimeMinutes(a) - parseTimeMinutes(b));
        }
        conf.custom_slots = conf.slots;
        setDirty(true);
        renderSlotsChips(conf);
        renderDayTabs();
        renderWeeklyOverviewTable();
        updateWeeklySummaryStats();
    }

    function enableAllDaySlots() {
        const conf = getDayConfig(activeDay);
        const full = computeSlots(conf.start_time, conf.end_time, conf.duration_minutes, conf.break_start, conf.break_end);
        conf.slots = full;
        conf.custom_slots = full;
        setDirty(true);
        renderSlotsChips(conf);
        renderDayTabs();
        renderWeeklyOverviewTable();
        updateWeeklySummaryStats();
    }

    function disableAllDaySlots() {
        const conf = getDayConfig(activeDay);
        conf.slots = [];
        conf.custom_slots = [];
        setDirty(true);
        renderSlotsChips(conf);
        renderDayTabs();
        renderWeeklyOverviewTable();
        updateWeeklySummaryStats();
    }

    function resetDaySlots() {
        recalculateSlots();
    }

    // ================= 8. COPY ACTIONS =================
    function copyActiveDayToWeekdays() {
        const src = getDayConfig(activeDay);
        ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'].forEach(day => {
            const dest = getDayConfig(day);
            dest.is_available = src.is_available;
            dest.start_time = src.start_time;
            dest.end_time = src.end_time;
            dest.duration_minutes = src.duration_minutes;
            dest.break_start = src.break_start;
            dest.break_end = src.break_end;
            dest.slots = [...(src.slots || [])];
            dest.custom_slots = dest.slots;
        });
        setDirty(true);
        renderDayTabs();
        renderWeeklyOverviewTable();
        updateWeeklySummaryStats();
        showToast('Copied', `${activeDay} schedule copied to Mon - Fri!`, 'success');
    }

    function copyActiveDayToAll() {
        const src = getDayConfig(activeDay);
        daysOfWeek.forEach(day => {
            if (day === activeDay) return;
            const dest = getDayConfig(day);
            dest.is_available = src.is_available;
            dest.start_time = src.start_time;
            dest.end_time = src.end_time;
            dest.duration_minutes = src.duration_minutes;
            dest.break_start = src.break_start;
            dest.break_end = src.break_end;
            dest.slots = [...(src.slots || [])];
            dest.custom_slots = dest.slots;
        });
        setDirty(true);
        renderDayTabs();
        renderWeeklyOverviewTable();
        updateWeeklySummaryStats();
        showToast('Copied', `${activeDay} schedule copied to all 7 days!`, 'success');
    }

    // ================= 9. WEEKLY OVERVIEW (DESKTOP TABLE + MOBILE SINGLE-DAY CARDS) =================
    function renderWeeklyOverviewTable() {
        const tbody = document.getElementById('weekly-overview-tbody');
        const mobileWrap = document.getElementById('weekly-overview-mobile');
        if (tbody) tbody.innerHTML = '';
        if (mobileWrap) mobileWrap.innerHTML = '';

        daysOfWeek.forEach(day => {
            const sched = getDayConfig(day);
            const isAvail = (Number(sched.is_available) === 1);
            const isCurrent = (day === activeDay);
            const slotCount = (sched.slots || []).length;
            const shiftText = isAvail ? `${sched.start_time} - ${sched.end_time}` : '--';
            const breakText = (isAvail && sched.break_start && sched.break_end) ? `${sched.break_start} - ${sched.break_end}` : 'None';
            const durText = isAvail ? `${sched.duration_minutes} min` : '--';

            if (tbody) {
                const tr = document.createElement('tr');
                tr.className = `transition cursor-pointer ${isCurrent ? 'bg-[#FCEEE9]/55 font-bold border-l-4 border-[#A8432A]' : 'hover:bg-[#FAF7F2]'}`;
                tr.onclick = (e) => {
                    if (!e.target.closest('button')) switchActiveDay(day);
                };

                tr.innerHTML = `
                    <td class="py-3.5 px-4 font-extrabold text-[#182026] text-sm">${escapeHtml(day)}</td>
                    <td class="py-3.5 px-4">
                        <span class="cp-pill text-[11px] ${isAvail ? 'bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]' : 'bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC]'}">
                            ${isAvail ? 'Available' : 'Day Off'}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 cp-mono cp-num font-bold text-[#182026] whitespace-nowrap">${escapeHtml(shiftText)}</td>
                    <td class="py-3.5 px-4 cp-mono cp-num text-[#4B5563] whitespace-nowrap">${escapeHtml(breakText)}</td>
                    <td class="py-3.5 px-4 text-right cp-num font-bold text-[#4B5563] whitespace-nowrap">${escapeHtml(durText)}</td>
                    <td class="py-3.5 px-4 text-right cp-num font-extrabold text-[#A8432A] whitespace-nowrap">${isAvail ? `${slotCount} slots` : '0'}</td>
                    <td class="py-3.5 px-4 text-right">
                        <button type="button" onclick="switchActiveDay('${day}')" class="cp-btn ${isCurrent ? 'cp-btn-primary' : 'cp-btn-secondary'} !min-h-[34px] !px-3 !py-1 !text-xs">
                            Edit
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            }

            if (mobileWrap) {
                const card = document.createElement('article');
                card.className = `cp-card p-4 space-y-3 transition ${isCurrent ? '!border-[#A8432A] bg-[#FCEEE9]/25' : ''}`;
                card.innerHTML = `
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <h3 class="font-extrabold text-sm text-[#182026]">${escapeHtml(day)}</h3>
                            <span class="cp-pill text-[11px] ${isAvail ? 'bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]' : 'bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC]'}">
                                ${isAvail ? 'Open' : 'Day Off'}
                            </span>
                        </div>
                        <span class="cp-pill cp-num text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
                            ${isAvail ? `${slotCount} slots` : '0 slots'}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs bg-[#FAF7F2] p-3 rounded-xl border border-[#E2D9CC]">
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block">Shift Hours</span>
                            <span class="cp-mono cp-num font-bold text-[#182026]">${escapeHtml(shiftText)}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] block">Duration / Break</span>
                            <span class="cp-mono cp-num font-bold text-[#4B5563]">${escapeHtml(durText)}</span>
                        </div>
                    </div>

                    <button type="button" onclick="switchActiveDay('${day}', true)" class="cp-btn ${isCurrent ? 'cp-btn-primary' : 'cp-btn-secondary'} w-full !min-h-[44px] !text-xs">
                        <i class="fa-regular fa-pen-to-square"></i>
                        <span>${isCurrent ? `Editing ${day}` : `Edit ${day} Schedule`}</span>
                    </button>
                `;
                mobileWrap.appendChild(card);
            }
        });
    }

    // ================= 10. SAVE SCHEDULES =================
    async function saveAllDoctorSchedules() {
        if (!currentDoctorId) {
            showToast('Select Doctor', 'Please select a doctor first.', 'error');
            return;
        }

        const saveBtn = document.getElementById('btn-save-all-schedules');
        const floatingBtn = document.getElementById('btn-floating-save');

        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>Saving schedule...</span>';
        if (floatingBtn) {
            floatingBtn.disabled = true;
            floatingBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>Saving...</span>';
        }

        if (window.HospitalPreloader) {
            HospitalPreloader.show({
                title: 'Saving Doctor Schedule',
                subtitle: `Updating weekly consultation slots for ${currentDoctorName || 'doctor'}...`
            });
        }

        try {
            const payload = {
                doctor_id: currentDoctorId,
                schedules: doctorSchedules.map(s => ({
                    day_of_week: s.day_of_week,
                    is_available: s.is_available,
                    start_time: s.start_time,
                    end_time: s.end_time,
                    duration_minutes: s.duration_minutes,
                    break_start: s.break_start,
                    break_end: s.break_end,
                    custom_slots: s.slots
                }))
            };

            const res = await fetch('api/doctors.php?action=save_doctor_day_schedules', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const data = await res.json();
            if (data.status === 'success') {
                setDirty(false);
                showToast('Saved!', `Schedules for ${currentDoctorName} updated successfully!`, 'success');
                renderDayTabs();
                renderWeeklyOverviewTable();
                updateWeeklySummaryStats();
                if (window.HospitalPreloader) {
                    HospitalPreloader.setSuccess(`Schedules saved for ${currentDoctorName}.`);
                }
            } else {
                showToast('Error', data.message || 'Could not save schedules', 'error');
                if (window.HospitalPreloader) {
                    HospitalPreloader.showError({
                        title: 'Could Not Save Schedule',
                        message: data.message || 'Server rejected schedule payload.',
                        onRetry: saveAllDoctorSchedules
                    });
                }
            }
        } catch (e) {
            console.error(e);
            showToast('Save Failed', 'Server connection error', 'error');
            if (window.HospitalPreloader) {
                HospitalPreloader.showError({
                    title: 'Schedule Save Failed',
                    message: 'Server connection error while saving schedule.',
                    onRetry: saveAllDoctorSchedules
                });
            }
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>Save Doctor Schedule</span>';
            if (floatingBtn) {
                floatingBtn.disabled = false;
                floatingBtn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>Save</span>';
            }
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
