<?php
require_once 'auth.php';
require_once 'db.php';
include 'includes/header.php';

// Dynamic patient self-booking portal URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dir = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
$patientBookUrl = $protocol . $host . $dir . '/patient_book.php';

$preset_doctor_id = $_GET['doctor_id'] ?? '';
$preset_date = $_GET['date'] ?? date('Y-m-d');
?>

<div class="max-w-[1440px] mx-auto space-y-5 sm:space-y-6 pb-10">

    <!-- ================= TOP ARCHITECTURAL HEADER ================= -->
    <section class="cp-card p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4" data-cp-enter>
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
                    <i class="fa-solid fa-calendar-plus"></i>
                    <span>Staff Scheduler</span>
                </span>
                <span id="header-doc-pill" class="cp-pill cp-num bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
                    Syncing roster...
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight">Book Appointment</h1>
            <p class="text-xs sm:text-sm text-[#4B5563] font-medium">Schedule a patient consultation with live doctor availability and time slots.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto shrink-0">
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
            <button
                type="button"
                onclick="copyPatientPortalUrl()"
                class="cp-btn flex-1 sm:flex-initial !min-h-[44px] !px-3.5 text-xs bg-[#E7F5F1] hover:bg-[#D5EFE8] text-[#0F6B58] border border-[#A7DFD2]"
                title="Copy public link to send to patients"
            >
                <i class="fa-solid fa-share-nodes"></i>
                <span id="copy-portal-btn-text">Share Patient Link</span>
            </button>
            <a href="appointments.php" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[44px] !px-4 text-xs">
                <i class="fa-solid fa-calendar-check text-[#A8432A]"></i>
                <span>View Appointments</span>
            </a>
        </div>
    </section>

    <!-- ================= DOCTOR CARDS GRID (TERRACOTTA & SLATE) ================= -->
    <section class="cp-card p-5 sm:p-6 space-y-4" data-cp-enter>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-user-doctor text-[#A8432A]"></i>
                    <span>Consulting Doctors</span>
                </h2>
                <p class="text-xs text-[#4B5563] font-medium mt-0.5">Select any doctor card below to load their live time slots for your chosen date.</p>
            </div>

            <div class="flex items-center gap-2 w-full md:w-72">
                <div class="relative flex-1">
                    <label for="grid-doc-search" class="sr-only">Filter consulting doctors</label>
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                    <input
                        type="text"
                        id="grid-doc-search"
                        oninput="filterDoctorGrid(this.value)"
                        placeholder="Filter doctor or specialty..."
                        class="cp-input !min-h-[44px] !pl-9 !pr-3 text-xs font-semibold bg-[#FAF7F2] focus:bg-white"
                        autocomplete="off"
                    >
                </div>
            </div>
        </div>

        <!-- Department Pills -->
        <div id="grid-dept-pills" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <button type="button" onclick="filterDoctorsByDept('all')" class="doc-grid-pill cp-btn !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 text-xs bg-[#182026] text-white border-[#182026] shrink-0" data-dept="all">
                All
            </button>
        </div>

        <!-- Doctor Cards Grid -->
        <div id="book-doctors-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5" aria-live="polite">
            <div class="cp-card p-4 space-y-3">
                <div class="flex items-center gap-3">
                    <div class="cp-skel w-11 h-11 rounded-xl shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="cp-skel h-3.5 w-2/3"></div>
                        <div class="cp-skel h-2.5 w-1/2"></div>
                    </div>
                </div>
                <div class="cp-skel h-10 w-full rounded-xl"></div>
            </div>
            <div class="cp-card p-4 space-y-3 hidden md:block">
                <div class="flex items-center gap-3">
                    <div class="cp-skel w-11 h-11 rounded-xl shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="cp-skel h-3.5 w-2/3"></div>
                        <div class="cp-skel h-2.5 w-1/2"></div>
                    </div>
                </div>
                <div class="cp-skel h-10 w-full rounded-xl"></div>
            </div>
            <div class="cp-card p-4 space-y-3 hidden lg:block">
                <div class="flex items-center gap-3">
                    <div class="cp-skel w-11 h-11 rounded-xl shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="cp-skel h-3.5 w-2/3"></div>
                        <div class="cp-skel h-2.5 w-1/2"></div>
                    </div>
                </div>
                <div class="cp-skel h-10 w-full rounded-xl"></div>
            </div>
        </div>
    </section>

    <!-- ================= BOOKING WORKSPACE (2 COLUMNS ON DESKTOP) ================= -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">

        <!-- LEFT: MAIN BOOKING FORM (lg:col-span-8) -->
        <div class="lg:col-span-8 space-y-5">

            <form id="booking-form" onsubmit="handleBookingSubmit(event)" class="cp-card p-5 sm:p-7 space-y-5 sm:space-y-6" data-cp-enter>

                <!-- STEP 1: SELECT DOCTOR (CUSTOM ACCESSIBLE DROPDOWN) -->
                <div class="relative" id="doctor-picker-component">
                    <label class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-2 flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-[#A8432A] text-white text-[11px] font-extrabold flex items-center justify-center cp-num">1</span>
                            <span class="text-[#182026]">Select Doctor <span class="text-[#C81E1E]">*</span></span>
                        </span>
                        <span id="doc-count-badge" class="cp-pill cp-num text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
                            Syncing...
                        </span>
                    </label>

                    <!-- Hidden native select for form validation & fallback -->
                    <select id="book-doctor" onchange="onDoctorOrDateChanged()" class="sr-only" required>
                        <option value="">Choose Doctor</option>
                    </select>

                    <!-- Custom Dropdown Trigger Button -->
                    <button
                        type="button"
                        id="doc-dropdown-trigger"
                        onclick="toggleDoctorDropdown()"
                        class="w-full min-h-[58px] sm:min-h-[64px] px-3.5 sm:px-4 py-2.5 bg-[#FAF7F2] hover:bg-white border border-[#CBBFA9] hover:border-[#A8432A] rounded-2xl transition flex items-center justify-between gap-3 text-left cursor-pointer group"
                        aria-haspopup="listbox"
                        aria-expanded="false"
                    >
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div id="trigger-doc-avatar" class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center font-extrabold text-sm shrink-0">
                                <i class="fa-solid fa-user-doctor text-base"></i>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span id="trigger-doc-name" class="font-extrabold text-sm sm:text-base text-[#182026] truncate">
                                        Choose Doctor
                                    </span>
                                    <span id="trigger-doc-cat" class="hidden sm:inline-flex text-[10px] font-bold text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2 py-0.5 rounded-md truncate max-w-[180px]">
                                        Specialty
                                    </span>
                                </div>
                                <p id="trigger-doc-sub" class="text-xs text-[#5C6470] font-medium truncate mt-0.5">
                                    Click to select consulting specialist
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span id="trigger-doc-status" class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2] px-2.5 py-0.5 rounded-lg">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#0F6B58]"></span>
                                <span>Selected</span>
                            </span>
                            <div class="w-8 h-8 rounded-xl bg-white border border-[#E2D9CC] text-[#5C6470] group-hover:text-[#A8432A] flex items-center justify-center transition" id="trigger-chevron-box">
                                <i class="fa-solid fa-chevron-down text-xs transition-transform duration-150" id="trigger-chevron-icon"></i>
                            </div>
                        </div>
                    </button>

                    <!-- Custom Dropdown Menu Panel -->
                    <div
                        id="doc-dropdown-menu"
                        class="hidden absolute left-0 right-0 top-full mt-2 bg-white border border-[#E2D9CC] rounded-2xl shadow-2xl z-50 overflow-hidden"
                        role="listbox"
                    >
                        <div class="p-3 bg-[#FAF7F2] border-b border-[#E2D9CC] space-y-2.5">
                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
                                <input
                                    type="text"
                                    id="doc-dropdown-search"
                                    oninput="filterDoctorDropdown(this.value)"
                                    placeholder="Search by doctor name or specialty..."
                                    class="cp-input !min-h-[44px] !pl-9 !pr-9 text-xs sm:text-sm font-semibold"
                                    autocomplete="off"
                                >
                                <button
                                    type="button"
                                    id="btn-clear-doc-search"
                                    onclick="clearDoctorSearch()"
                                    aria-label="Clear doctor search"
                                    class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-[#5C6470] hover:text-[#182026] w-8 h-8 rounded-lg flex items-center justify-center cursor-pointer"
                                >
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>

                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar text-[11px]" id="doc-category-pills">
                                <button type="button" onclick="filterDoctorsByDept('all')" class="doc-cat-pill px-3 py-1.5 rounded-lg font-bold bg-[#182026] text-white shrink-0 transition cursor-pointer" data-dept="all">
                                    All
                                </button>
                            </div>
                        </div>

                        <div id="doc-dropdown-list" class="max-h-72 overflow-y-auto custom-scrollbar p-2 space-y-1.5">
                            <div class="p-3 space-y-2">
                                <div class="cp-skel h-12 w-full rounded-xl"></div>
                                <div class="cp-skel h-12 w-full rounded-xl"></div>
                            </div>
                        </div>

                        <div class="px-3.5 py-2 bg-[#FAF7F2] border-t border-[#E2D9CC] flex items-center justify-between text-[11px] text-[#5C6470] font-semibold">
                            <span><i class="fa-solid fa-circle-info text-[#A8432A] mr-1"></i> Select any doctor to load slots</span>
                            <span id="doc-dropdown-footer-count" class="cp-num">0 Doctors</span>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: CHOOSE DATE -->
                <div>
                    <label for="book-date" class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-2 flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-[#A8432A] text-white text-[11px] font-extrabold flex items-center justify-center cp-num">2</span>
                        <span class="text-[#182026]">Consultation Date <span class="text-[#C81E1E]">*</span></span>
                    </label>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <div class="relative flex-1">
                            <input
                                type="date"
                                id="book-date"
                                value="<?php echo htmlspecialchars($preset_date); ?>"
                                onchange="onDoctorOrDateChanged()"
                                class="cp-input cp-num !min-h-[48px] text-sm sm:text-base font-bold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer"
                                required
                            >
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="btn-book-today" onclick="setDate('today')" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[48px] !px-4 text-xs sm:text-sm">
                                Today
                            </button>
                            <button type="button" id="btn-book-tomorrow" onclick="setDate('tomorrow')" class="cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[48px] !px-4 text-xs sm:text-sm">
                                Tomorrow
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: PICK TIME SLOT -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-[#A8432A] text-white text-[11px] font-extrabold flex items-center justify-center cp-num">3</span>
                            <span class="text-[#182026]">Available Time Slot <span class="text-[#C81E1E]">*</span></span>
                        </label>
                        <span id="slots-status-badge" class="cp-pill cp-num text-xs bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]">
                            Select Doctor &amp; Date
                        </span>
                    </div>

                    <input type="hidden" id="selected-slot-input" required>

                    <div id="slots-container" class="p-3 sm:p-4 bg-[#FAF7F2] rounded-2xl border border-[#E2D9CC] min-h-[92px] flex flex-wrap gap-2 items-center">
                        <span class="text-xs font-bold text-[#5C6470] p-2">Select a doctor to load available time slots.</span>
                    </div>
                </div>

                <!-- STEP 4: SELECT PATIENT -->
                <div class="pt-4 border-t border-[#E2D9CC]">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label for="patient-search-input" class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-[#A8432A] text-white text-[11px] font-extrabold flex items-center justify-center cp-num">4</span>
                            <span class="text-[#182026]">Patient Details <span class="text-[#C81E1E]">*</span></span>
                        </label>
                        <button type="button" onclick="openNewPatientModal()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !px-3.5 text-xs">
                            <i class="fa-solid fa-user-plus text-[#A8432A]"></i>
                            <span>New Patient</span>
                        </button>
                    </div>

                    <input type="hidden" id="selected-patient-id" required>

                    <!-- Patient Search Box -->
                    <div id="patient-search-wrapper" class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-[#5C6470] text-sm pointer-events-none"></i>
                        <input
                            type="text"
                            id="patient-search-input"
                            oninput="onPatientSearch(this.value)"
                            onfocus="onPatientSearch(this.value)"
                            placeholder="Search patient by name, phone, or MRN..."
                            autocomplete="off"
                            class="cp-input !pl-11 !pr-11 !min-h-[48px] text-sm sm:text-base font-semibold bg-[#FAF7F2] focus:bg-white"
                        >

                        <button type="button" id="btn-clear-patient-search" onclick="clearPatientSearch()" aria-label="Clear patient search" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg bg-white border border-[#E2D9CC] text-[#5C6470] hover:text-[#182026] flex items-center justify-center cursor-pointer">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>

                        <div id="patient-suggestions" class="hidden absolute left-0 right-0 top-full mt-1.5 bg-white border border-[#E2D9CC] rounded-2xl shadow-2xl z-50 max-h-64 overflow-y-auto custom-scrollbar divide-y divide-[#F2ECE1]">
                        </div>
                    </div>

                    <!-- Selected Patient Display Card -->
                    <div id="selected-patient-card" class="hidden mt-2 p-3.5 sm:p-4 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center font-extrabold text-sm shrink-0" id="selected-patient-initials">
                                P
                            </div>
                            <div class="min-w-0">
                                <h3 id="selected-patient-name" class="font-extrabold text-sm sm:text-base text-[#182026] truncate cp-phi-mask">Patient Name</h3>
                                <p id="selected-patient-meta" class="text-xs font-bold text-[#0B5647] cp-mono cp-num truncate">CP-2026-001 | 9876543210</p>
                            </div>
                        </div>
                        <button type="button" onclick="clearSelectedPatient()" class="cp-btn cp-btn-secondary !min-h-[44px] sm:!min-h-[36px] !px-3.5 text-xs text-[#C81E1E] shrink-0">
                            Change
                        </button>
                    </div>
                </div>

                <!-- STEP 5: TYPE & SYMPTOMS -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-4 border-t border-[#E2D9CC]">
                    <div>
                        <label for="book-type" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Consultation Type</label>
                        <select id="book-type" class="cp-input !min-h-[44px] text-sm font-bold text-[#182026] bg-[#FAF7F2] focus:bg-white cursor-pointer">
                            <option value="General Consultation">General Consultation</option>
                            <option value="Follow-up">Follow-up Visit</option>
                            <option value="Emergency Case">Emergency Case</option>
                        </select>
                    </div>

                    <div>
                        <label for="book-symptoms" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1.5">Reason / Symptoms (Optional)</label>
                        <input
                            type="text"
                            id="book-symptoms"
                            placeholder="e.g. Fever, routine checkup, headache..."
                            class="cp-input !min-h-[44px] text-sm font-semibold text-[#182026] bg-[#FAF7F2] focus:bg-white"
                        >
                    </div>
                </div>

                <!-- SUBMIT BUTTON -->
                <button type="submit" id="btn-submit-booking" class="cp-btn cp-btn-primary w-full !min-h-[48px] sm:!min-h-[54px] text-sm sm:text-base">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Confirm &amp; Book Appointment</span>
                </button>

            </form>

        </div>

        <!-- RIGHT: DOCTOR SUMMARY & DIRECT PORTAL LINK (lg:col-span-4) -->
        <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">

            <!-- Doctor Live Schedule Summary Card -->
            <div class="cp-card p-5 sm:p-6 space-y-4" data-cp-enter>
                <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#5C6470] flex items-center gap-2">
                    <i class="fa-solid fa-stethoscope text-[#A8432A]"></i>
                    <span>Doctor Schedule</span>
                </h2>

                <div class="flex items-center gap-3.5 pb-4 border-b border-[#E2D9CC]">
                    <div class="w-12 h-12 rounded-2xl bg-[#A8432A] text-white flex items-center justify-center font-extrabold text-base shrink-0" id="doc-card-initials">
                        DR
                    </div>
                    <div class="min-w-0">
                        <h3 id="doc-card-name" class="font-extrabold text-base text-[#182026] truncate">Select Doctor</h3>
                        <p id="doc-card-specialties" class="text-xs font-bold text-[#A8432A] truncate">Specialty</p>
                    </div>
                </div>

                <div class="space-y-2 text-xs font-bold text-[#4B5563]">
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="text-[#5C6470]">Working Hours</span>
                        <span id="doc-card-hours" class="font-extrabold text-[#182026] cp-mono cp-num">Not loaded</span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="text-[#5C6470]">Available Slots</span>
                        <span id="doc-card-open-slots" class="font-extrabold text-[#0F6B58] cp-num">0 Open</span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                        <span class="text-[#5C6470]">Booked on Date</span>
                        <span id="doc-card-booked-slots" class="font-extrabold text-[#A8432A] cp-num">0 Booked</span>
                    </div>
                </div>
            </div>

            <!-- Shareable Patient Booking Portal Box -->
            <div class="cp-card bg-[#FAF7F2] p-5 space-y-3" data-cp-enter>
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-sm shrink-0">
                        <i class="fa-solid fa-globe"></i>
                    </span>
                    <div>
                        <h3 class="font-extrabold text-sm text-[#182026]">Patient Booking Portal</h3>
                        <p class="text-[11px] font-medium text-[#5C6470]">Share public self-booking page with patients</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="copyPatientPortalUrl()" class="cp-btn cp-btn-primary flex-1 !min-h-[44px] !px-3 text-xs">
                        <i class="fa-solid fa-copy"></i>
                        <span>Copy Portal Link</span>
                    </button>
                    <a href="<?php echo htmlspecialchars($patientBookUrl); ?>" target="_blank" rel="noopener" class="cp-btn cp-btn-secondary !min-h-[44px] !w-11 !p-0 text-xs" title="Open patient self-booking page in new tab" aria-label="Open patient self-booking portal">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
            </div>

        </aside>

    </div>
</div>

<!-- ================= QUICK REGISTER PATIENT MODAL ================= -->
<div id="modal-quick-patient" class="hidden fixed inset-0 z-[160] flex items-center justify-center p-3 sm:p-4 bg-[#182026]/55 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="quick-patient-title" onclick="if(event.target === this) closeNewPatientModal()">
    <div class="cp-card bg-white max-w-md w-full p-5 sm:p-6 rounded-2xl shadow-2xl border border-[#E2D9CC] relative my-6 max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="closeNewPatientModal()" aria-label="Close modal" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <div class="flex items-center gap-3 mb-4 pb-3 border-b border-[#E2D9CC]">
            <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <div>
                <h3 id="quick-patient-title" class="font-extrabold text-[#182026] text-base sm:text-lg">New Patient</h3>
                <p class="text-xs font-medium text-[#5C6470]">Quickly register patient for appointment</p>
            </div>
        </div>

        <form id="quick-patient-form" onsubmit="handleQuickPatientSubmit(event)" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="new-patient-name" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">First Name *</label>
                    <input type="text" id="new-patient-name" required placeholder="First name" class="cp-input !min-h-[44px] text-sm font-semibold">
                </div>
                <div>
                    <label for="new-patient-surname" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Surname</label>
                    <input type="text" id="new-patient-surname" placeholder="Surname" class="cp-input !min-h-[44px] text-sm font-semibold">
                </div>
            </div>

            <div>
                <label for="new-patient-phone" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Phone Number *</label>
                <input type="tel" id="new-patient-phone" required placeholder="e.g. 9876543210" class="cp-input cp-mono cp-num !min-h-[44px] text-sm font-bold">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="new-patient-gender" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Gender</label>
                    <select id="new-patient-gender" class="cp-input !min-h-[44px] text-sm font-semibold">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label for="new-patient-age" class="block text-xs font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Age</label>
                    <input type="number" id="new-patient-age" min="0" max="130" placeholder="e.g. 32" class="cp-input cp-num !min-h-[44px] text-sm font-semibold">
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeNewPatientModal()" class="cp-btn cp-btn-secondary !min-h-[44px] text-xs">
                    Cancel
                </button>
                <button type="submit" id="btn-save-new-patient" class="cp-btn cp-btn-primary !min-h-[44px] text-xs">
                    Save &amp; Select Patient
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
    let allDoctors = [];
    let allPatients = [];
    let selectedPatient = null;
    let selectedSlot = '';
    let currentDeptFilter = 'all';

    const presetDocId = "<?php echo htmlspecialchars($preset_doctor_id); ?>";
    const patientPortalUrl = "<?php echo htmlspecialchars($patientBookUrl); ?>";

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

    function getDocInitials(name) {
        const clean = String(name || '').replace(/^(Dr\.?|Doctor)\s*/i, '').trim();
        const parts = clean.split(/\s+/).filter(Boolean);
        if (parts.length >= 2) {
            return (parts[0][0] + parts[1][0]).toUpperCase();
        }
        return clean.substring(0, 2).toUpperCase() || 'DR';
    }

    function updateDatePresetButtons(dateStr) {
        const todayStr = formatLocalDate(new Date());
        const tmrwDate = new Date();
        tmrwDate.setDate(tmrwDate.getDate() + 1);
        const tmrwStr = formatLocalDate(tmrwDate);

        const btnToday = document.getElementById('btn-book-today');
        const btnTmrw = document.getElementById('btn-book-tomorrow');
        if (btnToday) {
            btnToday.className = (dateStr === todayStr)
                ? 'cp-btn cp-btn-primary flex-1 sm:flex-initial !min-h-[48px] !px-4 text-xs sm:text-sm'
                : 'cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[48px] !px-4 text-xs sm:text-sm';
        }
        if (btnTmrw) {
            btnTmrw.className = (dateStr === tmrwStr)
                ? 'cp-btn cp-btn-primary flex-1 sm:flex-initial !min-h-[48px] !px-4 text-xs sm:text-sm'
                : 'cp-btn cp-btn-secondary flex-1 sm:flex-initial !min-h-[48px] !px-4 text-xs sm:text-sm';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateDatePresetButtons(document.getElementById('book-date').value);
        loadDoctorsList();
        loadAllPatients();

        document.addEventListener('click', (e) => {
            const wrapper = document.getElementById('patient-search-wrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                const sugg = document.getElementById('patient-suggestions');
                if (sugg) sugg.classList.add('hidden');
            }

            const docPicker = document.getElementById('doctor-picker-component');
            if (docPicker && !docPicker.contains(e.target)) {
                closeDoctorDropdown();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDoctorDropdown();
                closeNewPatientModal();
                const sugg = document.getElementById('patient-suggestions');
                if (sugg) sugg.classList.add('hidden');
            }
        });
    });

    // ================= 1. DOCTOR & DATE =================
    async function loadDoctorsList() {
        const selectedDate = document.getElementById('book-date')?.value || formatLocalDate(new Date());
        if (window.HospitalPreloader) {
            window.HospitalPreloader.show({
                title: 'Loading doctors...',
                subtitle: 'Fetching specialist availability and consultation slots.',
                onRetry: loadDoctorsList
            });
        }

        try {
            const [hospRes, schedRes] = await Promise.all([
                fetch('api/doctors.php?action=get_hospital_doctors'),
                fetch(`api/booking.php?action=get_doctors_by_category&date=${encodeURIComponent(selectedDate)}`).catch(() => null)
            ]);
            const data = await hospRes.json();
            let schedData = null;
            if (schedRes && schedRes.ok) {
                try { schedData = await schedRes.json(); } catch (err) {}
            }

            const schedMap = new Map();
            if (schedData && schedData.status === 'success' && Array.isArray(schedData.doctors)) {
                schedData.doctors.forEach(d => schedMap.set(String(d.id), d));
            }

            if (data.status === 'success') {
                allDoctors = (data.doctors || []).map(doc => {
                    const live = schedMap.get(String(doc.id));
                    return live ? { ...doc, ...live } : doc;
                });

                const countBadge = document.getElementById('doc-count-badge');
                if (countBadge) countBadge.textContent = `${allDoctors.length} Doctors`;
                const headerPill = document.getElementById('header-doc-pill');
                if (headerPill) headerPill.textContent = `${allDoctors.length} Doctors Available`;
                const footerCount = document.getElementById('doc-dropdown-footer-count');
                if (footerCount) footerCount.textContent = `${allDoctors.length} Doctors`;

                const select = document.getElementById('book-doctor');
                select.innerHTML = '<option value="">Choose Doctor</option>';

                const depts = new Set();
                allDoctors.forEach(doc => {
                    const opt = document.createElement('option');
                    opt.value = doc.id;
                    const cats = (doc.categories || []).join(', ') || 'General';
                    opt.textContent = `${doc.name} (${cats})`;
                    select.appendChild(opt);

                    (doc.categories || []).forEach(c => {
                        if (c) depts.add(c.trim());
                    });
                });

                // Populate Dropdown & Grid Category Filter Pills
                const pillsContainer = document.getElementById('doc-category-pills');
                const gridPillsContainer = document.getElementById('grid-dept-pills');

                if (pillsContainer) {
                    pillsContainer.innerHTML = `
                        <button type="button" onclick="filterDoctorsByDept('all')" class="doc-cat-pill px-3 py-1.5 rounded-lg font-bold bg-[#182026] text-white shrink-0 transition cursor-pointer" data-dept="all">
                            All (${allDoctors.length})
                        </button>
                    `;
                    depts.forEach(dept => {
                        const count = allDoctors.filter(d => (d.categories || []).includes(dept)).length;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'doc-cat-pill px-3 py-1.5 rounded-lg font-semibold bg-white hover:bg-[#F2ECE1] text-[#4B5563] border border-[#E2D9CC] shrink-0 transition cursor-pointer';
                        btn.dataset.dept = dept;
                        btn.textContent = `${dept} (${count})`;
                        btn.onclick = () => filterDoctorsByDept(dept);
                        pillsContainer.appendChild(btn);
                    });
                }

                if (gridPillsContainer) {
                    gridPillsContainer.innerHTML = `
                        <button type="button" onclick="filterDoctorsByDept('all')" class="doc-grid-pill cp-btn !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 text-xs bg-[#182026] text-white border-[#182026] shrink-0" data-dept="all">
                            All (${allDoctors.length})
                        </button>
                    `;
                    depts.forEach(dept => {
                        const count = allDoctors.filter(d => (d.categories || []).includes(dept)).length;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'doc-grid-pill cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 text-xs shrink-0';
                        btn.dataset.dept = dept;
                        btn.textContent = `${dept} (${count})`;
                        btn.onclick = () => filterDoctorsByDept(dept);
                        gridPillsContainer.appendChild(btn);
                    });
                }

                let selectedId = '';
                if (presetDocId && allDoctors.some(d => d.id === presetDocId)) {
                    selectedId = presetDocId;
                } else if (allDoctors.length > 0) {
                    selectedId = allDoctors[0].id;
                }

                if (selectedId) {
                    selectDoctorFromDropdown(selectedId, false);
                } else {
                    renderDoctorDropdownOptions(allDoctors);
                    renderDoctorCardsGrid(allDoctors);
                }

                if (window.HospitalPreloader) {
                    window.HospitalPreloader.setSuccess(`Loaded ${allDoctors.length} consulting doctors.`);
                }
            }
        } catch (e) {
            console.error('Failed to load doctors list', e);
            if (window.HospitalPreloader) {
                window.HospitalPreloader.showError({
                    title: 'Could not load doctors',
                    message: 'Unable to fetch hospital doctors.',
                    onRetry: loadDoctorsList
                });
            }
        }
    }

    async function refreshDoctorGridAvailability(dateStr) {
        try {
            const res = await fetch(`api/booking.php?action=get_doctors_by_category&date=${encodeURIComponent(dateStr)}`);
            const data = await res.json();
            if (data.status === 'success' && Array.isArray(data.doctors)) {
                const schedMap = new Map(data.doctors.map(d => [String(d.id), d]));
                allDoctors = allDoctors.map(doc => {
                    const live = schedMap.get(String(doc.id));
                    return live ? { ...doc, ...live } : doc;
                });
                renderDoctorCardsGrid(getGridFilteredDoctors());
            }
        } catch (e) {
            // Keep existing cards visible on transient error
        }
    }

    function filterDoctorGrid(query) {
        const dropSearch = document.getElementById('doc-dropdown-search');
        if (dropSearch && dropSearch.value !== query) {
            dropSearch.value = query;
        }
        renderDoctorCardsGrid(getGridFilteredDoctors());
    }

    function getGridFilteredDoctors() {
        const q = (document.getElementById('grid-doc-search')?.value || '').toLowerCase().trim();
        return allDoctors.filter(doc => {
            const matchesDept = (currentDeptFilter === 'all') || (doc.categories || []).includes(currentDeptFilter);
            if (!matchesDept) return false;
            if (!q) return true;
            const name = (doc.name || '').toLowerCase();
            const cats = (doc.categories || []).join(' ').toLowerCase();
            const phone = (doc.phone || '').toLowerCase();
            return name.includes(q) || cats.includes(q) || phone.includes(q);
        });
    }

    function renderDoctorCardsGrid(doctorsToRender) {
        const gridEl = document.getElementById('book-doctors-grid');
        if (!gridEl) return;

        const currentSelectedId = document.getElementById('book-doctor')?.value || '';

        if (!doctorsToRender || doctorsToRender.length === 0) {
            gridEl.innerHTML = `
                <div class="col-span-full py-8 px-4 text-center rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC]">
                    <i class="fa-solid fa-user-doctor text-2xl text-[#CBBFA9] mb-2 block"></i>
                    <p class="text-xs sm:text-sm font-bold text-[#4B5563]">No doctors match your selected specialty or search filter.</p>
                </div>
            `;
            return;
        }

        gridEl.innerHTML = doctorsToRender.map(doc => {
            const isSelected = (String(doc.id) === String(currentSelectedId));
            const initials = getDocInitials(doc.name);
            const cats = doc.categories || [];
            const catHtml = cats.length > 0
                ? cats.map(c => `<span class="inline-block text-[10px] font-bold bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] px-2 py-0.5 rounded-md">${escapeHtml(c)}</span>`).join(' ')
                : `<span class="inline-block text-[10px] font-semibold bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC] px-2 py-0.5 rounded-md">General OPD</span>`;

            const hasScheduleInfo = (typeof doc.is_available !== 'undefined');
            const isAvail = !hasScheduleInfo || (doc.is_available !== false && doc.is_available !== 0);
            const timingText = doc.today_timing || (isAvail ? 'Schedule ready' : 'Day Off');
            const availSlots = doc.available_count;
            const totalSlots = doc.total_slots;

            return `
                <article class="cp-card p-4 flex flex-col justify-between gap-3 transition ${isSelected ? '!border-2 !border-[#A8432A] bg-[#FCEEE9]/20' : 'hover:border-[#CBBFA9]'}">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-xl ${isSelected ? 'bg-[#A8432A] text-white' : 'bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]'} flex items-center justify-center font-extrabold text-sm shrink-0">
                                    ${escapeHtml(initials)}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-extrabold text-sm text-[#182026] truncate" title="${escapeHtml(doc.name)}">${escapeHtml(doc.name)}</h3>
                                    ${doc.phone ? `
                                        <p class="text-[11px] cp-mono cp-num text-[#5C6470] mt-0.5 truncate">
                                            <i class="fa-solid fa-phone text-[9px] mr-1"></i>${escapeHtml(doc.phone)}
                                        </p>
                                    ` : `<p class="text-[11px] text-[#5C6470] mt-0.5">Hospital Specialist</p>`}
                                </div>
                            </div>
                            ${isSelected ? `<span class="cp-pill text-[10px] bg-[#A8432A] text-white shrink-0">Selected</span>` : ''}
                        </div>

                        <div class="flex flex-wrap gap-1">${catHtml}</div>

                        ${hasScheduleInfo ? `
                            <div class="bg-[#FAF7F2] border border-[#E2D9CC] rounded-xl p-2.5 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[#5C6470] font-semibold">Hours</span>
                                    <span class="font-bold cp-mono cp-num ${isAvail ? 'text-[#182026]' : 'text-[#B45309]'}">${escapeHtml(timingText)}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[#5C6470] font-semibold">Open Slots</span>
                                    <span class="font-extrabold cp-num ${!isAvail ? 'text-[#B45309]' : (availSlots > 0 ? 'text-[#0F6B58]' : 'text-[#C81E1E]')}">
                                        ${!isAvail ? 'Day Off' : `${escapeHtml(availSlots)} / ${escapeHtml(totalSlots)}`}
                                    </span>
                                </div>
                            </div>
                        ` : ''}
                    </div>

                    <button
                        type="button"
                        onclick="selectDoctorFromDropdown('${escapeHtml(doc.id)}', true)"
                        class="cp-btn w-full !min-h-[44px] text-xs ${isSelected ? 'cp-btn-primary' : 'cp-btn-secondary'}"
                    >
                        <i class="fa-solid ${isSelected ? 'fa-check' : 'fa-calendar-check'}"></i>
                        <span>${isSelected ? 'Doctor Selected' : 'Select Doctor'}</span>
                    </button>
                </article>
            `;
        }).join('');
    }

    // ================= CUSTOM DOCTOR DROPDOWN HANDLERS =================
    function toggleDoctorDropdown() {
        const menu = document.getElementById('doc-dropdown-menu');
        if (!menu) return;
        if (menu.classList.contains('hidden')) {
            openDoctorDropdown();
        } else {
            closeDoctorDropdown();
        }
    }

    function openDoctorDropdown() {
        const menu = document.getElementById('doc-dropdown-menu');
        const trigger = document.getElementById('doc-dropdown-trigger');
        const chevron = document.getElementById('trigger-chevron-icon');

        if (!menu) return;
        menu.classList.remove('hidden');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'true');
            trigger.classList.add('border-[#A8432A]', 'bg-white');
        }
        if (chevron) chevron.classList.add('rotate-180');

        const searchInput = document.getElementById('doc-dropdown-search');
        if (searchInput) searchInput.focus();

        renderDoctorDropdownOptions(getFilteredDoctors());
    }

    function closeDoctorDropdown() {
        const menu = document.getElementById('doc-dropdown-menu');
        const trigger = document.getElementById('doc-dropdown-trigger');
        const chevron = document.getElementById('trigger-chevron-icon');

        if (!menu) return;
        menu.classList.add('hidden');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
            trigger.classList.remove('border-[#A8432A]', 'bg-white');
        }
        if (chevron) chevron.classList.remove('rotate-180');
    }

    function getFilteredDoctors() {
        const query = (document.getElementById('doc-dropdown-search')?.value || '').toLowerCase().trim();
        return allDoctors.filter(doc => {
            const matchesDept = (currentDeptFilter === 'all') || (doc.categories || []).includes(currentDeptFilter);
            if (!matchesDept) return false;
            if (!query) return true;

            const name = (doc.name || '').toLowerCase();
            const cats = (doc.categories || []).join(' ').toLowerCase();
            const phone = (doc.phone || '').toLowerCase();
            return name.includes(query) || cats.includes(query) || phone.includes(query);
        });
    }

    function filterDoctorDropdown(query) {
        const clearBtn = document.getElementById('btn-clear-doc-search');
        if (clearBtn) clearBtn.classList.toggle('hidden', !query);
        renderDoctorDropdownOptions(getFilteredDoctors());
    }

    function clearDoctorSearch() {
        const searchInput = document.getElementById('doc-dropdown-search');
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
        filterDoctorDropdown('');
    }

    function filterDoctorsByDept(deptName) {
        currentDeptFilter = deptName;
        document.querySelectorAll('.doc-cat-pill').forEach(btn => {
            if (btn.dataset.dept === deptName) {
                btn.className = 'doc-cat-pill px-3 py-1.5 rounded-lg font-bold bg-[#182026] text-white shrink-0 transition cursor-pointer';
            } else {
                btn.className = 'doc-cat-pill px-3 py-1.5 rounded-lg font-semibold bg-white hover:bg-[#F2ECE1] text-[#4B5563] border border-[#E2D9CC] shrink-0 transition cursor-pointer';
            }
        });
        document.querySelectorAll('.doc-grid-pill').forEach(btn => {
            if (btn.dataset.dept === deptName) {
                btn.className = 'doc-grid-pill cp-btn !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 text-xs bg-[#182026] text-white border-[#182026] shrink-0';
            } else {
                btn.className = 'doc-grid-pill cp-btn cp-btn-secondary !min-h-[40px] sm:!min-h-[34px] !px-3 !py-1 text-xs shrink-0';
            }
        });
        renderDoctorDropdownOptions(getFilteredDoctors());
        renderDoctorCardsGrid(getGridFilteredDoctors());
    }

    function renderDoctorDropdownOptions(doctorsToRender) {
        const listEl = document.getElementById('doc-dropdown-list');
        if (!listEl) return;

        const currentSelectedId = document.getElementById('book-doctor').value;

        if (doctorsToRender.length === 0) {
            listEl.innerHTML = `
                <div class="py-6 px-4 text-center text-xs font-bold text-[#5C6470]">
                    <i class="fa-solid fa-user-doctor text-2xl text-[#CBBFA9] mb-2 block"></i>
                    <span>No doctors found matching your search.</span>
                </div>
            `;
            return;
        }

        listEl.innerHTML = doctorsToRender.map(doc => {
            const isSelected = (doc.id === currentSelectedId);
            const initials = getDocInitials(doc.name);
            const categories = doc.categories || [];
            const catBadges = categories.length > 0
                ? categories.map(c => `<span class="inline-block text-[10px] font-bold bg-[#FCEEE9] text-[#A8432A] px-2 py-0.5 rounded-md border border-[#F2C9BE]">${escapeHtml(c)}</span>`).join(' ')
                : `<span class="inline-block text-[10px] font-medium text-[#5C6470]">General OPD</span>`;

            return `
                <div
                    onclick="selectDoctorFromDropdown('${escapeHtml(doc.id)}')"
                    class="p-2.5 sm:p-3 rounded-xl transition cursor-pointer flex items-center justify-between gap-3 ${isSelected ? 'bg-[#FCEEE9]/60 border border-[#A8432A]' : 'hover:bg-[#FAF7F2] border border-transparent'}"
                    role="option"
                    aria-selected="${isSelected ? 'true' : 'false'}"
                >
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl ${isSelected ? 'bg-[#A8432A] text-white' : 'bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026]'} flex items-center justify-center font-extrabold text-xs shrink-0">
                            ${escapeHtml(initials)}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="font-extrabold text-xs sm:text-sm text-[#182026] truncate leading-tight">${escapeHtml(doc.name)}</div>
                            <div class="flex flex-wrap items-center gap-1 mt-1">
                                ${catBadges}
                                ${doc.phone ? `<span class="text-[10px] cp-mono cp-num text-[#5C6470] hidden sm:inline"><i class="fa-solid fa-phone text-[9px] mr-0.5"></i>${escapeHtml(doc.phone)}</span>` : ''}
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0 flex items-center">
                        ${isSelected ? `
                            <span class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-[#A8432A] text-white text-xs flex items-center justify-center">
                                <i class="fa-solid fa-check"></i>
                            </span>
                        ` : `
                            <span class="text-[11px] font-bold text-[#4B5563] px-2.5 py-1 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC]">
                                Select
                            </span>
                        `}
                    </div>
                </div>
            `;
        }).join('');
    }

    function selectDoctorFromDropdown(docId, scrollToForm = false) {
        const select = document.getElementById('book-doctor');
        select.value = docId;

        const doc = allDoctors.find(d => d.id === docId);
        if (doc) {
            const initials = getDocInitials(doc.name);
            document.getElementById('trigger-doc-avatar').innerHTML = `<span class="font-extrabold">${escapeHtml(initials)}</span>`;
            document.getElementById('trigger-doc-name').textContent = doc.name;

            const cats = (doc.categories || []).join(', ') || 'General OPD';
            const catBadge = document.getElementById('trigger-doc-cat');
            if (catBadge) {
                catBadge.textContent = cats;
                catBadge.classList.remove('hidden');
            }
            document.getElementById('trigger-doc-sub').textContent = 'Click to switch doctor';
            document.getElementById('trigger-doc-status').classList.remove('hidden');
        }

        closeDoctorDropdown();
        onDoctorOrDateChanged();

        renderDoctorDropdownOptions(getFilteredDoctors());
        renderDoctorCardsGrid(getGridFilteredDoctors());

        if (scrollToForm && window.innerWidth < 1024) {
            const formEl = document.getElementById('booking-form');
            if (formEl) formEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function setDate(type) {
        const input = document.getElementById('book-date');
        const now = new Date();
        if (type === 'today') {
            input.value = formatLocalDate(now);
        } else if (type === 'tomorrow') {
            now.setDate(now.getDate() + 1);
            input.value = formatLocalDate(now);
        }
        onDoctorOrDateChanged();
    }

    async function onDoctorOrDateChanged() {
        const docId = document.getElementById('book-doctor').value;
        const date = document.getElementById('book-date').value;

        updateDatePresetButtons(date);
        updateDoctorSummaryCard(docId);
        if (date) refreshDoctorGridAvailability(date);

        if (!docId || !date) {
            document.getElementById('slots-container').innerHTML = '<span class="text-xs font-bold text-[#5C6470] p-2">Select a doctor to load available time slots.</span>';
            document.getElementById('slots-status-badge').textContent = 'Select Doctor';
            document.getElementById('slots-status-badge').className = 'cp-pill cp-num text-xs bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC]';
            return;
        }

        await loadAvailableSlots(docId, date);
    }

    function updateDoctorSummaryCard(docId) {
        const doc = allDoctors.find(d => d.id === docId);
        if (!doc) {
            document.getElementById('doc-card-name').textContent = 'Select Doctor';
            document.getElementById('doc-card-specialties').textContent = 'Specialty';
            document.getElementById('doc-card-hours').textContent = 'Not loaded';
            document.getElementById('doc-card-open-slots').textContent = '0 Open';
            document.getElementById('doc-card-booked-slots').textContent = '0 Booked';
            return;
        }

        document.getElementById('doc-card-name').textContent = doc.name;
        document.getElementById('doc-card-specialties').textContent = (doc.categories || []).join(', ') || 'General Medicine';
        document.getElementById('doc-card-initials').textContent = getDocInitials(doc.name);
    }

    // ================= 2. LIVE SLOTS =================
    async function loadAvailableSlots(docId, date) {
        const container = document.getElementById('slots-container');
        const badge = document.getElementById('slots-status-badge');

        if (window.HospitalPreloader && typeof window.HospitalPreloader.renderSkeleton === 'function') {
            window.HospitalPreloader.renderSkeleton(container, 'slots', 8);
        } else {
            container.innerHTML = '<div class="grid grid-cols-3 sm:grid-cols-4 gap-2 w-full"><div class="cp-skel h-11 rounded-xl"></div><div class="cp-skel h-11 rounded-xl"></div><div class="cp-skel h-11 rounded-xl"></div><div class="cp-skel h-11 rounded-xl"></div></div>';
        }

        try {
            const res = await fetch(`api/booking.php?action=get_doctor_slots&doctor_id=${encodeURIComponent(docId)}&date=${encodeURIComponent(date)}`);
            const data = await res.json();
            if (window.HospitalPreloader && typeof window.HospitalPreloader.clearSkeleton === 'function') {
                window.HospitalPreloader.clearSkeleton(container);
            }

            if (data.status === 'success') {
                if (!data.is_available) {
                    badge.textContent = 'Day Off (Closed)';
                    badge.className = 'cp-pill cp-num text-xs bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]';
                    container.innerHTML = `<span class="text-xs font-extrabold text-[#78350F] p-3 bg-[#FEF3C7] rounded-xl border border-[#FCD34D] w-full text-center">Doctor is not available on ${escapeHtml(data.day_of_week)}s. Please choose another date.</span>`;
                    document.getElementById('doc-card-hours').textContent = 'Day Off';
                    document.getElementById('doc-card-open-slots').textContent = '0 Open';
                    document.getElementById('doc-card-booked-slots').textContent = '0 Booked';
                    selectedSlot = '';
                    document.getElementById('selected-slot-input').value = '';
                    return;
                }

                document.getElementById('doc-card-hours').textContent = `${data.start_time} - ${data.end_time}`;
                document.getElementById('doc-card-open-slots').textContent = `${data.available_count} Open`;
                document.getElementById('doc-card-booked-slots').textContent = `${data.booked_count} Booked`;

                badge.textContent = `${data.available_count} Open Slots`;
                badge.className = data.available_count > 0
                    ? 'cp-pill cp-num text-xs bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]'
                    : 'cp-pill cp-num text-xs bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]';

                const slots = data.slots || [];
                if (slots.length === 0) {
                    container.innerHTML = '<span class="text-xs font-bold text-[#5C6470] p-2">No slots configured for this day.</span>';
                    return;
                }

                container.innerHTML = '';
                selectedSlot = '';
                document.getElementById('selected-slot-input').value = '';

                slots.forEach(s => {
                    const btn = document.createElement('button');
                    btn.type = 'button';

                    if (s.available) {
                        btn.className = 'slot-btn cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 cp-mono cp-num text-xs sm:text-sm font-extrabold';
                        btn.textContent = s.slot;
                        btn.onclick = () => selectSlot(s.slot, btn);
                    } else {
                        btn.className = 'cp-btn !min-h-[44px] !px-3.5 bg-[#F2ECE1] border-[#E2D9CC] cp-mono cp-num text-xs sm:text-sm font-bold text-[#5C6470] line-through opacity-60 cursor-not-allowed';
                        btn.textContent = s.slot;
                        btn.disabled = true;
                        btn.title = 'Already booked';
                    }
                    container.appendChild(btn);
                });

                const firstAvail = slots.find(s => s.available);
                if (firstAvail) {
                    const firstBtn = container.querySelector('.slot-btn');
                    if (firstBtn) selectSlot(firstAvail.slot, firstBtn);
                }
            } else {
                container.innerHTML = `<span class="text-xs font-bold text-[#C81E1E] p-2">${escapeHtml(data.message || 'Error loading slots')}</span>`;
            }
        } catch (e) {
            console.error(e);
            container.innerHTML = '<span class="text-xs font-bold text-[#C81E1E] p-2">Error connecting to server.</span>';
        }
    }

    function selectSlot(slotTime, btnEl) {
        selectedSlot = slotTime;
        document.getElementById('selected-slot-input').value = slotTime;

        document.querySelectorAll('.slot-btn').forEach(b => {
            b.className = 'slot-btn cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 cp-mono cp-num text-xs sm:text-sm font-extrabold';
        });

        if (btnEl) {
            btnEl.className = 'slot-btn cp-btn cp-btn-primary !min-h-[44px] !px-3.5 cp-mono cp-num text-xs sm:text-sm font-extrabold';
        }
    }

    // ================= 3. PATIENTS =================
    async function loadAllPatients() {
        try {
            const res = await fetch('api/patients.php?action=get_all');
            const data = await res.json();
            if (data.status === 'success') {
                allPatients = data.patients || [];
            }
        } catch (e) {
            console.error(e);
        }
    }

    function onPatientSearch(query) {
        query = (query || '').toLowerCase().trim();
        const suggestions = document.getElementById('patient-suggestions');
        const clearBtn = document.getElementById('btn-clear-patient-search');

        clearBtn.classList.toggle('hidden', query.length === 0);

        if (query.length === 0) {
            suggestions.classList.add('hidden');
            return;
        }

        const matches = allPatients.filter(p => {
            const name = `${p.name || ''} ${p.surname || ''}`.toLowerCase();
            const phone = (p.phone || '').toLowerCase();
            const id = (p.id || '').toLowerCase();
            return name.includes(query) || phone.includes(query) || id.includes(query);
        }).slice(0, 8);

        if (matches.length === 0) {
            suggestions.innerHTML = `
                <div class="p-4 text-center text-xs font-bold text-[#5C6470]">
                    No patients match "${escapeHtml(query)}".
                    <button type="button" onclick="openNewPatientModal()" class="text-[#A8432A] underline font-extrabold ml-1 cursor-pointer">Create New Patient</button>
                </div>
            `;
            suggestions.classList.remove('hidden');
            return;
        }

        suggestions.innerHTML = matches.map(p => `
            <div onclick="selectPatient('${escapeHtml(p.id)}')" class="p-3 hover:bg-[#FAF7F2] transition cursor-pointer flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="block font-extrabold text-sm text-[#182026] truncate cp-phi-mask">${escapeHtml(p.name)} ${escapeHtml(p.surname || '')}</span>
                    <span class="block text-xs font-semibold text-[#5C6470] cp-mono cp-num truncate">${escapeHtml(p.id)} | ${escapeHtml(p.phone || 'No phone')}</span>
                </div>
                <span class="text-xs font-extrabold text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2.5 py-1 rounded-lg shrink-0">Select</span>
            </div>
        `).join('');

        suggestions.classList.remove('hidden');
    }

    function selectPatient(patientId) {
        const p = allPatients.find(x => x.id === patientId);
        if (!p) return;

        selectedPatient = p;
        document.getElementById('selected-patient-id').value = p.id;
        document.getElementById('selected-patient-name').textContent = `${p.name} ${p.surname || ''}`.trim();
        document.getElementById('selected-patient-meta').textContent = `${p.id} | ${p.phone || 'N/A'}`;

        const initials = ((p.name ? p.name[0] : '') + (p.surname ? p.surname[0] : '')).toUpperCase() || 'P';
        document.getElementById('selected-patient-initials').textContent = initials;

        document.getElementById('patient-search-wrapper').classList.add('hidden');
        document.getElementById('selected-patient-card').classList.remove('hidden');
        document.getElementById('patient-suggestions').classList.add('hidden');
    }

    function clearSelectedPatient() {
        selectedPatient = null;
        document.getElementById('selected-patient-id').value = '';
        document.getElementById('patient-search-input').value = '';
        document.getElementById('patient-search-wrapper').classList.remove('hidden');
        document.getElementById('selected-patient-card').classList.add('hidden');
        document.getElementById('patient-search-input').focus();
    }

    function clearPatientSearch() {
        document.getElementById('patient-search-input').value = '';
        document.getElementById('btn-clear-patient-search').classList.add('hidden');
        document.getElementById('patient-suggestions').classList.add('hidden');
    }

    // ================= 4. QUICK NEW PATIENT MODAL =================
    function openNewPatientModal() {
        document.getElementById('quick-patient-form').reset();
        document.getElementById('modal-quick-patient').classList.remove('hidden');
        document.getElementById('new-patient-name').focus();
    }

    function closeNewPatientModal() {
        document.getElementById('modal-quick-patient').classList.add('hidden');
    }

    async function handleQuickPatientSubmit(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-save-new-patient');
        btn.disabled = true;
        btn.textContent = 'Saving...';

        const payload = {
            name: document.getElementById('new-patient-name').value.trim(),
            surname: document.getElementById('new-patient-surname').value.trim(),
            phone: document.getElementById('new-patient-phone').value.trim(),
            gender: document.getElementById('new-patient-gender').value,
            age: document.getElementById('new-patient-age').value.trim()
        };

        try {
            const res = await fetch('api/patients.php?action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();

            if (data.status === 'success') {
                const newId = data.mrn || data.id || ('CP-' + Date.now());
                const newP = { ...payload, id: newId };
                allPatients.unshift(newP);

                closeNewPatientModal();
                selectPatient(newId);
                showToast('Patient Registered', `${payload.name} created and selected!`, 'success');
            } else {
                showToast('Error', data.message || 'Could not register patient', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Error', 'Connection failed', 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Save & Select Patient';
        }
    }

    // ================= 5. BOOKING SUBMISSION =================
    async function handleBookingSubmit(e) {
        e.preventDefault();

        const doctorId = document.getElementById('book-doctor').value;
        const date = document.getElementById('book-date').value;
        const slot = document.getElementById('selected-slot-input').value;
        const patientId = document.getElementById('selected-patient-id').value;
        const type = document.getElementById('book-type').value;
        const symptoms = document.getElementById('book-symptoms').value.trim();

        if (!doctorId) {
            showToast('Doctor Required', 'Please select a doctor.', 'error');
            return;
        }
        if (!date) {
            showToast('Date Required', 'Please choose an appointment date.', 'error');
            return;
        }
        if (!slot) {
            showToast('Time Slot Required', 'Please pick an open time slot.', 'error');
            return;
        }
        if (!patientId) {
            showToast('Patient Required', 'Please search and select a patient.', 'error');
            document.getElementById('patient-search-input').focus();
            return;
        }

        const submitBtn = document.getElementById('btn-submit-booking');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>Booking Consultation...</span>';
        if (window.HospitalPreloader) {
            window.HospitalPreloader.show({
                title: 'Booking consultation...',
                subtitle: 'Confirming slot reservation in hospital schedule.'
            });
        }

        try {
            const payload = {
                patient_id: patientId,
                doctor_id: doctorId,
                date: date,
                slot: slot,
                type: type,
                symptoms: symptoms
            };

            const res = await fetch('api/queue.php?action=book_existing', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();

            if (data.status === 'success') {
                if (window.HospitalPreloader) {
                    window.HospitalPreloader.setSuccess('Appointment confirmed.');
                }
                showToast('Booked', 'Appointment booked successfully!', 'success');
                setTimeout(() => {
                    window.location.href = `appointments.php?date=${encodeURIComponent(date)}&doctor_id=${encodeURIComponent(doctorId)}`;
                }, 900);
            } else {
                if (window.HospitalPreloader) {
                    window.HospitalPreloader.showError({
                        title: 'Booking failed',
                        message: data.message || 'Could not confirm slot.'
                    });
                }
                showToast('Error', data.message || 'Failed to book appointment', 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> <span>Confirm &amp; Book Appointment</span>';
            }
        } catch (e) {
            console.error(e);
            if (window.HospitalPreloader) {
                window.HospitalPreloader.showError({
                    title: 'Connection error',
                    message: 'Could not reach booking service.'
                });
            }
            showToast('Error', 'Server connection error', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> <span>Confirm &amp; Book Appointment</span>';
        }
    }

    // ================= 6. COPY PORTAL URL =================
    function copyPatientPortalUrl() {
        const textEl = document.getElementById('copy-portal-btn-text');
        const markCopied = () => {
            if (textEl) textEl.textContent = 'Link Copied';
            showToast('Link Copied', 'Patient Self-Booking link copied to clipboard.', 'success');
            setTimeout(() => {
                if (textEl) textEl.textContent = 'Share Patient Link';
            }, 3000);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(patientPortalUrl).then(markCopied).catch(markCopied);
        } else {
            markCopied();
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
