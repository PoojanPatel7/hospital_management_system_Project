<?php
require_once 'auth.php';
require_once __DIR__ . '/includes/hospital_config.php';
include 'includes/header.php';

$hospital_name = $_SESSION['hospital_name'] ?? CP_HOSPITAL_FULL_NAME;
$user_name = $_SESSION['username'] ?? ($_SESSION['staff_name'] ?? 'Administrator');
?>

<div class="space-y-6 sm:space-y-7 pb-12 max-w-7xl mx-auto">

    <!-- ========================================================================= -->
    <!-- 1. EDITORIAL HERO: SYSTEM GUIDE & INTERACTIVE KNOWLEDGE BASE              -->
    <!-- ========================================================================= -->
    <section class="cp-card cp-guide-reveal p-5 sm:p-8 lg:p-10 bg-white">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-3xl">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px]">
                        <i class="fa-solid fa-book-open"></i>
                        <span>Complete User Manual &amp; Tour</span>
                    </span>
                    <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[11px]">
                        <i class="fa-solid fa-graduation-cap"></i>
                        <span>Beginner-Friendly Walkthrough</span>
                    </span>
                    <span class="hidden sm:inline-flex cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px]">
                        <i class="fa-solid fa-hospital text-[#A8432A]"></i>
                        <span><?php echo htmlspecialchars($hospital_name); ?></span>
                    </span>
                </div>

                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-[#182026] leading-tight">
                    Hospital Clinical OS: System User Guide
                </h1>

                <p class="text-[#4B5563] mt-2.5 text-xs sm:text-sm md:text-base font-medium leading-relaxed">
                    Welcome, <strong class="text-[#182026] font-bold"><?php echo htmlspecialchars($user_name); ?></strong>. Whether you are a newly joined doctor, receptionist, triage nurse, or hospital administrator, this interactive guide explains every page, section, button, and clinical workflow in the system.
                </p>

                <!-- Omni Search Input for Guide -->
                <div class="mt-5 relative max-w-2xl">
                    <label for="guide-search-input" class="sr-only">Search system guide topics</label>
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-sm pointer-events-none"></i>
                    <input
                        type="text"
                        id="guide-search-input"
                        oninput="filterGuideTopics()"
                        placeholder="Search any feature, page, or button (e.g. token, MRN, slots, backup, triage)..."
                        class="cp-input !pl-10 !pr-24 !min-h-[46px] !text-xs sm:!text-sm"
                    >
                    <button
                        type="button"
                        onclick="clearGuideSearch()"
                        id="guide-clear-search-btn"
                        class="hidden absolute right-2 top-1/2 -translate-y-1/2 cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-xs"
                    >
                        Clear
                    </button>
                </div>
            </div>

            <!-- Quick Action Shortcuts -->
            <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 shrink-0">
                <a href="dashboard.php" class="cp-btn cp-btn-primary !min-h-[46px] !px-5 text-xs sm:text-sm">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>Open Live Dashboard</span>
                </a>
                <a href="about.php" class="cp-btn cp-btn-secondary !min-h-[46px] !px-5 text-xs sm:text-sm">
                    <i class="fa-solid fa-circle-info text-[#0F6B58]"></i>
                    <span>About Hospital Overview</span>
                </a>
            </div>
        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 2. MODULE FILTER TABS & MOBILE ACCORDION CONTROLS                         -->
    <!-- ========================================================================= -->
    <section aria-label="Guide Category Filters" class="cp-guide-reveal space-y-3">
        <div class="flex flex-wrap items-center gap-2 pb-1 text-xs font-bold">
            <button type="button" onclick="selectGuideCategory('all')" id="tab-cat-all" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-[#182026] text-white border border-[#182026] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-layer-group"></i>
                <span>All Modules (<span class="cp-num">12</span>)</span>
            </button>
            <button type="button" onclick="selectGuideCategory('workflow')" id="tab-cat-workflow" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-arrows-spin text-[#0F6B58]"></i>
                <span>Patient Journey</span>
            </button>
            <button type="button" onclick="selectGuideCategory('overview')" id="tab-cat-overview" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-gauge-high text-[#A8432A]"></i>
                <span>Dashboard &amp; Analytics</span>
            </button>
            <button type="button" onclick="selectGuideCategory('frontdesk')" id="tab-cat-frontdesk" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-hospital-user text-[#1D4ED8]"></i>
                <span>Front Desk &amp; Patients</span>
            </button>
            <button type="button" onclick="selectGuideCategory('appointments')" id="tab-cat-appointments" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-calendar-check text-[#A8432A]"></i>
                <span>Appointments &amp; Slots</span>
            </button>
            <button type="button" onclick="selectGuideCategory('pipeline')" id="tab-cat-pipeline" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-bars-staggered text-[#0F6B58]"></i>
                <span>Live Queue &amp; Pipeline</span>
            </button>
            <button type="button" onclick="selectGuideCategory('clinical')" id="tab-cat-clinical" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-user-doctor text-[#A8432A]"></i>
                <span>Doctors &amp; Wards</span>
            </button>
            <button type="button" onclick="selectGuideCategory('system')" id="tab-cat-system" class="guide-cat-tab min-h-[44px] px-4 py-2 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] hover:text-[#182026] border border-[#E2D9CC] transition shrink-0 inline-flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-database text-[#182026]"></i>
                <span>Staff &amp; Database Backups</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs px-1">
            <span class="font-semibold text-[#4B5563]">
                Showing <span id="guide-visible-count" class="cp-num font-extrabold text-[#182026]">12</span> of <span class="cp-num font-extrabold text-[#182026]">12</span> guide sections
            </span>
            <div class="flex items-center gap-2 md:hidden">
                <button type="button" onclick="setAllAccordions(true)" class="cp-btn cp-btn-secondary !min-h-[38px] !py-1.5 !px-3 !text-xs">
                    Expand All
                </button>
                <button type="button" onclick="setAllAccordions(false)" class="cp-btn cp-btn-secondary !min-h-[38px] !py-1.5 !px-3 !text-xs">
                    Collapse All
                </button>
            </div>
        </div>
    </section>

    <!-- Empty Filter State -->
    <div id="guide-empty-state" class="hidden cp-card p-8 text-center bg-white space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center mx-auto text-lg">
            <i class="fa-solid fa-magnifying-glass"></i>
        </div>
        <h2 class="text-base sm:text-lg font-extrabold text-[#182026]">No matching documentation topics found</h2>
        <p class="text-xs sm:text-sm text-[#4B5563] max-w-md mx-auto">
            Try searching another clinical keyword like <span class="cp-mono font-bold text-[#182026]">MRN</span>, <span class="cp-mono font-bold text-[#182026]">token</span>, <span class="cp-mono font-bold text-[#182026]">ICU</span>, or reset the module filter.
        </p>
        <div class="pt-1">
            <button type="button" onclick="resetGuideFilters()" class="cp-btn cp-btn-primary !min-h-[44px] !px-5 !text-xs">
                <i class="fa-solid fa-rotate-left"></i>
                <span>Show All 12 Guide Topics</span>
            </button>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 3. VISUAL PATIENT JOURNEY (THE 6-STEP COMPLETE CLINICAL LIFECYCLE)         -->
    <!-- ========================================================================= -->
    <section id="section-patient-journey" class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden is-open" data-category="workflow" data-keywords="workflow lifecycle patient flow steps journey registration booking consultation queue bed discharge">
        <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
            <button type="button" onclick="toggleGuideCard(this)" aria-expanded="true" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base shrink-0">
                        <i class="fa-solid fa-arrows-spin"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-xl font-extrabold text-[#182026] tracking-tight">The Complete Patient Lifecycle (Step-by-Step Flow)</h2>
                        <p class="text-xs text-[#4B5563] mt-0.5">How a patient enters the hospital, undergoes consultation, and exits the system.</p>
                    </div>
                </div>
                <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron rotate-180 transition-transform duration-150"></i>
                </span>
            </button>
            <span class="hidden md:inline-flex cp-pill cp-mono text-xs bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] shrink-0">
                Standard Clinical SOP
            </span>
        </div>

        <div class="guide-card-body border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">

                <!-- Step 1 -->
                <div class="p-5 rounded-2xl bg-[#EFF6FF] border border-[#BFDBFE] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="w-7 h-7 rounded-lg bg-[#1D4ED8] text-white font-extrabold cp-num text-xs flex items-center justify-center">1</span>
                        <a href="index.php" class="text-xs font-bold text-[#1D4ED8] hover:underline">Reception Desk &rarr;</a>
                    </div>
                    <h3 class="font-extrabold text-[#182026] text-sm">Patient Registration</h3>
                    <p class="text-xs text-[#4B5563] leading-relaxed">
                        Front-desk staff inputs name, father's name, phone, age, gender, and blood group. The system automatically creates a unique <strong>Medical Record Number (MRN)</strong> formatted as <code class="cp-mono bg-white border border-[#BFDBFE] text-[#1D4ED8] px-1.5 py-0.5 rounded text-[11px] font-bold">CP-2026-XXX</code>.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="p-5 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="w-7 h-7 rounded-lg bg-[#A8432A] text-white font-extrabold cp-num text-xs flex items-center justify-center">2</span>
                        <a href="appointments.php?action=new" class="text-xs font-bold text-[#A8432A] hover:underline">Book Appointment &rarr;</a>
                    </div>
                    <h3 class="font-extrabold text-[#182026] text-sm">Consultation Booking</h3>
                    <p class="text-xs text-[#4B5563] leading-relaxed">
                        Select department and doctor. Pick an available time slot (e.g. <span class="cp-num font-bold text-[#182026]">09:30 AM</span>), enter chief complaints, and designate whether it is a <strong>General</strong>, <strong>Follow-up</strong>, or urgent <strong>Emergency</strong> case.
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="p-5 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="w-7 h-7 rounded-lg bg-[#0F6B58] text-white font-extrabold cp-num text-xs flex items-center justify-center">3</span>
                        <a href="queue.php" class="text-xs font-bold text-[#0F6B58] hover:underline">Live Pipeline &rarr;</a>
                    </div>
                    <h3 class="font-extrabold text-[#182026] text-sm">Token Check-In &amp; Triage</h3>
                    <p class="text-xs text-[#4B5563] leading-relaxed">
                        Patient receives Token #. They advance in real-time through: <strong>Stage 1 (Checked-In)</strong> &rarr; <strong>Stage 2 (Arrived at Reception)</strong> &rarr; <strong>Stage 3 (Waiting Lounge)</strong>. Emergency cases are flagged in red for priority triage.
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="p-5 rounded-2xl bg-[#FAF7F2] border border-[#CBBFA9] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="w-7 h-7 rounded-lg bg-[#182026] text-white font-extrabold cp-num text-xs flex items-center justify-center">4</span>
                        <a href="queue.php" class="text-xs font-bold text-[#182026] hover:underline">Consulting Room &rarr;</a>
                    </div>
                    <h3 class="font-extrabold text-[#182026] text-sm">Doctor Consultation</h3>
                    <p class="text-xs text-[#4B5563] leading-relaxed">
                        At <strong>Stage 4 (Consulting Room)</strong>, the doctor opens the consultation modal, reviews history, inputs diagnosis, prescribes medicines with dosages/instructions, and logs clinical notes.
                    </p>
                </div>

                <!-- Step 5 -->
                <div class="p-5 rounded-2xl bg-[#FEE2E2] border border-[#FCA5A5] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="w-7 h-7 rounded-lg bg-[#C81E1E] text-white font-extrabold cp-num text-xs flex items-center justify-center">5</span>
                        <a href="beds.php" class="text-xs font-bold text-[#991B1B] hover:underline">Bed Ward &rarr;</a>
                    </div>
                    <h3 class="font-extrabold text-[#182026] text-sm">Inpatient Bed Admission</h3>
                    <p class="text-xs text-[#4B5563] leading-relaxed">
                        If inpatient care or surgery is required, the doctor allocates an ICU, HDU, or General Bed. The bed status automatically switches to <strong class="text-[#C81E1E]">Occupied</strong> with patient name and MRN attached.
                    </p>
                </div>

                <!-- Step 6 -->
                <div class="p-5 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="w-7 h-7 rounded-lg bg-[#0F6B58] text-white font-extrabold cp-num text-xs flex items-center justify-center">6</span>
                        <a href="history.php" class="text-xs font-bold text-[#0F6B58] hover:underline">Medical Dossiers &rarr;</a>
                    </div>
                    <h3 class="font-extrabold text-[#182026] text-sm">Discharge &amp; Dossier Vault</h3>
                    <p class="text-xs text-[#4B5563] leading-relaxed">
                        Patient is discharged with printed prescription and summary. Their complete record permanently archives into the <strong>Medical Records Vault</strong> with timestamps and doctor signatures.
                    </p>
                </div>

            </div>
        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 4. DETAILED PAGE-BY-PAGE COMPLETE MANUAL                                  -->
    <!-- ========================================================================= -->
    <div class="space-y-4 sm:space-y-5" id="guide-modules-container">

        <!-- Module 1: Dashboard -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="overview" data-keywords="dashboard charts analytics graph timeline doctor filter kpi metrics overview ekg heartbeat emergency banner">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-gauge-high"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Hospital Dashboard</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">dashboard.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Real-time command center, key performance indicators, and interactive analytics.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="dashboard.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Dashboard</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check text-[#A8432A] text-xs"></i> <span>What You See Here</span>
                        </h4>
                        <ul class="space-y-1.5 list-disc list-inside">
                            <li><strong>Live Clinical Telemetry &amp; Clock:</strong> Real-time tabular clock (<span class="cp-mono">#dash-live-time</span>) and instant workspace status.</li>
                            <li><strong>Critical Emergency Banner:</strong> Prominently alerts staff if high-priority cases require triage.</li>
                            <li><strong><span class="cp-num">6</span> Big KPI Metric Cards:</strong> Total Patients, Live Pipeline Queue, Today's Consultations, Doctors on Duty, Bed Ward Space, Staff Attendance.</li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-chart-line text-[#0F6B58] text-xs"></i> <span>Interactive Chart.js Analytics</span>
                        </h4>
                        <ul class="space-y-1.5 list-disc list-inside">
                            <li><strong>Doctor Filter:</strong> Filter appointment charts by a specific doctor or all consultants.</li>
                            <li><strong>Timeline Selector:</strong> Switch between <span class="cp-num font-bold">7</span> Days, <span class="cp-num font-bold">14</span> Days, <span class="cp-num font-bold">30</span> Days, or <span class="cp-num font-bold">12</span> Months.</li>
                            <li><strong>Doughnut Chart:</strong> Visual breakdown of Waiting, Consulting, Completed, and Pre-Booked visits.</li>
                            <li><strong>Department Workload:</strong> Compares patient intake across hospital specialties.</li>
                        </ul>
                    </div>

                    <div class="space-y-2 bg-[#FEF3C7] p-4 rounded-2xl border border-[#FCD34D]">
                        <h4 class="font-extrabold text-[#78350F] text-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-lightbulb text-[#B45309] text-xs"></i> <span>Beginner Tip</span>
                        </h4>
                        <p class="text-[#78350F] font-medium">
                            Always check the top Emergency Banner when starting your shift. If a red card is present, immediately click <strong>Triage Emergency Pipeline</strong> to prioritize the patient.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="dashboard.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Dashboard</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 2: Reception Desk -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="frontdesk" data-keywords="reception desk register patient new profile mrn phone demographics duplicate check checkin frontdesk">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#1D4ED8] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-hospital-user"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Reception Desk &amp; Registration</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]">index.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Patient intake, profile creation, and MRN assignment.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="index.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Reception Desk</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">How to Register a New Patient:</h4>
                        <ol class="space-y-1.5 list-decimal list-inside">
                            <li>Fill in <strong>First Name</strong>, <strong>Surname</strong>, and <strong>Father's Name</strong>.</li>
                            <li>Enter patient's mobile number, age, gender, and blood group.</li>
                            <li>Add address/demographics and emergency contact details.</li>
                            <li>Click <strong>Register Patient</strong>. The system generates an MRN like <code class="cp-mono bg-[#EFF6FF] border border-[#BFDBFE] text-[#1D4ED8] font-bold px-1.5 py-0.5 rounded">CP-2026-006</code>.</li>
                        </ol>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Duplicate Detection &amp; Safety:</h4>
                        <p>
                            The system automatically checks for existing patients with matching name, surname, and father's name. If found, a duplicate modal alerts the receptionist to avoid creating redundant files.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC]">
                        <h4 class="font-extrabold text-[#182026] text-sm">Next Step After Registration:</h4>
                        <p class="text-[#4B5563]">
                            After registering, click <strong>Book Consultation</strong> to assign the patient to a doctor or check them into the Live Pipeline immediately.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="index.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Reception Desk</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 3: Book Appointment -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="appointments" data-keywords="book appointment schedule slot time doctor date consultation token emergency complaints allergies">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-calendar-plus"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Book &amp; Schedule Appointments Workspace</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">appointments.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Scheduling consultations, choosing doctors, time slots, and token allocation via unified booking drawer.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="appointments.php?action=new" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Booking Drawer</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Booking Steps:</h4>
                        <ol class="space-y-1.5 list-decimal list-inside">
                            <li>Search and select the patient by MRN or Name.</li>
                            <li>Select clinical department (e.g. Cardiology, General Medicine).</li>
                            <li>Choose the attending Doctor and consultation Date.</li>
                            <li>Pick an available Time Slot (e.g. <span class="cp-num font-bold">10:00 AM</span>). Booked slots appear grayed out.</li>
                            <li>Choose appointment type: <strong>General</strong>, <strong>Follow-up</strong>, or <strong>Emergency</strong>.</li>
                        </ol>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Token &amp; Appointment Code:</h4>
                        <p>
                            Every confirmed appointment receives an official code like <code class="cp-mono bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] font-bold px-1.5 py-0.5 rounded">APP-0042</code> and an ordinal Token Number for the day.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#FCEEE9] p-4 rounded-2xl border border-[#F2C9BE]">
                        <h4 class="font-extrabold text-[#182026] text-sm">Pre-Booked vs Immediate:</h4>
                        <p class="text-[#4B5563]">
                            Appointments for future dates stay marked as <strong>Pre-Booked</strong>. Once the day arrives and the patient walks into the hospital, they transition into the Live Pipeline.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="appointments.php?action=new" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Booking Drawer</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 4: Live Pipeline & Queue -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="pipeline" data-keywords="live pipeline queue stages check-in available waiting lounge consulting room token kanban triage emergency call token">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-bars-staggered"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Live Pipeline Board</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">queue.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Real-time Kanban triage across desk check-in, waiting lounge, and consulting room.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="queue.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Live Pipeline</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 text-xs">
                    <div class="p-4 rounded-2xl bg-[#EFF6FF] border border-[#BFDBFE] space-y-1.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#1D4ED8] cp-num">Stage 1</span>
                        <h4 class="font-extrabold text-[#182026] text-sm">Checked-In</h4>
                        <p class="text-[#4B5563] text-xs leading-relaxed">Patient has entered the hospital premises and registered their arrival at the desk.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] space-y-1.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F6B58] cp-num">Stage 2</span>
                        <h4 class="font-extrabold text-[#182026] text-sm">Available</h4>
                        <p class="text-[#4B5563] text-xs leading-relaxed">Vitals checked by nursing staff. Patient is confirmed available and ready for consultation.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D] space-y-1.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#B45309] cp-num">Stage 3</span>
                        <h4 class="font-extrabold text-[#182026] text-sm">Waiting Lounge</h4>
                        <p class="text-[#78350F] text-xs leading-relaxed">Patient seated in the waiting lounge outside the assigned doctor's examination suite.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] space-y-1.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#A8432A] cp-num">Stage 4</span>
                        <h4 class="font-extrabold text-[#182026] text-sm">Consulting Room</h4>
                        <p class="text-[#4B5563] text-xs leading-relaxed">Doctor is currently examining the patient, writing prescriptions, and creating diagnoses.</p>
                    </div>
                </div>

                <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC] text-xs text-[#4B5563] space-y-1.5">
                    <h4 class="font-extrabold text-[#182026] text-sm">Triage &amp; Advancement Actions:</h4>
                    <p class="leading-relaxed">
                        Staff can drag-and-drop or click <strong>Advance Stage</strong> to push the patient forward. Click <strong>Call Token</strong> to trigger a visual audio chime calling the patient by their token number.
                    </p>
                </div>

                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="queue.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Live Pipeline</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 5: Appointments Schedule -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="appointments" data-keywords="appointments schedule calendar list search filter doctor date status cancel table view cards view">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#1D4ED8] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Appointments Schedule Directory</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#EFF6FF] text-[#1D4ED8] border border-[#BFDBFE]">appointments.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Filter by doctor and date, view cards or table lists, and manage patient visits.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="appointments.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Appointments Hub</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Core Capabilities:</h4>
                        <ul class="space-y-1.5 list-disc list-inside">
                            <li><strong>Doctor Selector:</strong> Switch between All Doctors or select a specific physician.</li>
                            <li><strong>Date Picker:</strong> Pick any historical or upcoming date, or click <em>Today</em> / <em>Tomorrow</em>.</li>
                            <li><strong>View Switcher:</strong> Toggle between <em>Cards Grid</em> and <em>Detailed Table View</em>.</li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Advanced Multi-Field Filters:</h4>
                        <p>
                            Open the <strong>Advanced Search</strong> drawer to filter by Status (Waiting, In Consultation, Pre-Booked, Completed, Cancelled) or Type (General, Follow-up, Emergency), or search by symptom keywords.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC]">
                        <h4 class="font-extrabold text-[#182026] text-sm">Cancelling Appointments:</h4>
                        <p class="text-[#4B5563]">
                            To cancel an appointment, click the <em>Cancel</em> button on any visit card. A safe confirmation modal asks for confirmation before updating status to Cancelled.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="appointments.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Appointments Hub</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 6: Doctor Slots -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="appointments" data-keywords="doctor slots timings weekly schedule intervals duty hours break time consultation duration availability">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#FAF7F2] border border-[#CBBFA9] text-[#182026] flex items-center justify-center text-base shrink-0">
                            <i class="fa-regular fa-clock"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Doctor Slot Timings &amp; Schedules</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#FAF7F2] text-[#182026] border border-[#CBBFA9]">doctor_slots.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Configure weekly duty hours, slot intervals, and consultation availability.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="doctor_slots.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Manage Doctor Slots</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">How to Set Weekly Schedules:</h4>
                        <ol class="space-y-1.5 list-decimal list-inside">
                            <li>Select a doctor from the roster.</li>
                            <li>For each day (Monday to Sunday), mark if the doctor is <strong>Available</strong> or taking a <strong>Day Off</strong>.</li>
                            <li>Configure <strong>Shift Start Time</strong> and <strong>Shift End Time</strong>.</li>
                            <li>Set <strong>Slot Duration</strong> (e.g. <span class="cp-num font-bold">15</span>, <span class="cp-num font-bold">30</span>, or <span class="cp-num font-bold">45</span> minutes per patient).</li>
                            <li>Click <strong>Save Weekly Schedule</strong>.</li>
                        </ol>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Automated Slot Generation:</h4>
                        <p>
                            The booking calendar automatically parses these duty hours into clean slots (e.g., <span class="cp-num font-bold">09:00 AM</span>, <span class="cp-num font-bold">09:30 AM</span>, <span class="cp-num font-bold">10:00 AM</span>) and marks days off as unavailable.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#E7F5F1] p-4 rounded-2xl border border-[#A7DFD2]">
                        <h4 class="font-extrabold text-[#0F6B58] text-sm">Capacity Management:</h4>
                        <p class="text-[#0F6B58] font-medium">
                            Adjusting slot intervals allows busy specialists to see more patients without causing long waiting room queues.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="doctor_slots.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Manage Doctor Slots</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 7: Medical Records Vault -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="frontdesk" data-keywords="medical records history dossier vault rx prescriptions lab files diagnoses tests pdf print notes">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-file-medical"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Medical Records &amp; Dossiers Vault</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D]">history.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Comprehensive electronic health records, past prescriptions, and lab reports.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="history.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Records Vault</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">What is Stored in the Vault:</h4>
                        <ul class="space-y-1.5 list-disc list-inside">
                            <li>Every past consultation timeline and date.</li>
                            <li>Attending physician and department.</li>
                            <li>Recorded diagnoses and clinical symptoms.</li>
                            <li>Digital prescriptions with medicine name, dosage, frequency, and instructions.</li>
                            <li>Uploaded laboratory files, X-rays, and ECG reports.</li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Searching Patient Files:</h4>
                        <p>
                            Use the search input to search by patient name, MRN (<code class="cp-mono bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] font-bold px-1.5 py-0.5 rounded">CP-2026-XXX</code>), phone number, or prescription medicine name.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#FEF3C7] p-4 rounded-2xl border border-[#FCD34D]">
                        <h4 class="font-extrabold text-[#78350F] text-sm">Printing &amp; Export:</h4>
                        <p class="text-[#78350F] font-medium">
                            Click the <strong>Print Dossier</strong> button on any record to generate a clean, official medical summary formatted for printing or insurance claims.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="history.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Records Vault</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 8: Doctors Directory -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="clinical" data-keywords="doctors directory add doctor specialties departments degree experience consultants roster">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-user-doctor"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Doctors Directory &amp; Specialists</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">doctors.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Managing hospital consultant profiles, specialties, and contact directory.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="doctors.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Doctors Directory</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Managing Doctors:</h4>
                        <ul class="space-y-1.5 list-disc list-inside">
                            <li>Click <strong>Add New Doctor</strong> to register a physician.</li>
                            <li>Assign multi-specialty departments (e.g. General Medicine &amp; Cardiology).</li>
                            <li>Record contact telephone number, degree, and clinical experience.</li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Data Integrity Protection:</h4>
                        <p>
                            When a doctor's profile is updated or removed, the system safely preserves all historical patient visit records to protect medical history integrity.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC]">
                        <h4 class="font-extrabold text-[#182026] text-sm">Slot Coordination:</h4>
                        <p class="text-[#4B5563]">
                            After creating a doctor, immediately navigate to <strong>Doctor Time Slots</strong> to define their active consultation hours and shift schedule.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="doctors.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Doctors Directory</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 9: Bed Ward Management -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="clinical" data-keywords="beds ward icu general hdu occupancy allocate patient admit discharge wings">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-bed-pulse"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Bed Ward &amp; Inpatient Management</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">beds.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Live tracking of ICU, HDU, and general ward bed turnover and occupancy.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="beds.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Bed Ward</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Bed Classification:</h4>
                        <ul class="space-y-1.5 list-disc list-inside">
                            <li><strong>ICU Beds:</strong> Equipped with intensive cardiac monitors and oxygen.</li>
                            <li><strong>HDU Beds:</strong> Step-down high dependency monitoring units.</li>
                            <li><strong>General Wards:</strong> Inpatient post-surgery and observation recovery rooms.</li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Allocating &amp; Discharging Beds:</h4>
                        <p>
                            To admit a patient, select an <em>Available</em> bed, search the patient's MRN, and confirm allocation. When the patient recovers, click <strong>Discharge Bed</strong> to free up the bed immediately.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#E7F5F1] p-4 rounded-2xl border border-[#A7DFD2]">
                        <h4 class="font-extrabold text-[#0F6B58] text-sm">Dashboard Integration:</h4>
                        <p class="text-[#0F6B58] font-medium">
                            Bed availability percentages reflect in real time on the top KPI card on the main Dashboard so emergency teams know ward capacity at all times.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="beds.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Bed Ward</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 10: Staff & Attendance -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="system" data-keywords="staff attendance checkin checkout shifts roster workforce present late absent on duty employee">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-clipboard-user"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Staff Registry &amp; Daily Attendance</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">staff.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Workforce roster, check-in times, attendance status, and portal logins.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="staff.php" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Staff &amp; Attendance</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Marking Attendance:</h4>
                        <ul class="space-y-1.5 list-disc list-inside">
                            <li>Quick mark as <strong>Present</strong>, <strong>Late</strong>, <strong>Half Day</strong>, or <strong>Absent / On Leave</strong>.</li>
                            <li>System records exact check-in and check-out timestamps.</li>
                            <li>Computes total daily working hours automatically.</li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Attendance Rate Metrics:</h4>
                        <p>
                            A real-time attendance rate gauge displays total on-duty percentage for the current day and updates the dashboard staff card automatically.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#FAF7F2] p-4 rounded-2xl border border-[#E2D9CC]">
                        <h4 class="font-extrabold text-[#182026] text-sm">Staff Directory:</h4>
                        <p class="text-[#4B5563]">
                            Register nurses, ward boys, lab technicians, and receptionists with role-based designations and departmental tags.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="staff.php" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Staff &amp; Attendance</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

        <!-- Module 11: Database Backup & Security -->
        <article class="guide-topic-card cp-card cp-guide-reveal bg-white overflow-hidden" data-category="system" data-keywords="backup restore database sql dump snapshot disaster recovery security archive download tables">
            <div class="p-5 sm:p-7 flex items-center justify-between gap-3">
                <button type="button" onclick="toggleGuideCard(this)" aria-expanded="false" class="guide-acc-btn w-full md:w-auto flex-1 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#FAF7F2] border border-[#CBBFA9] text-[#182026] flex items-center justify-center text-base shrink-0">
                            <i class="fa-solid fa-database"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight">Hospital Settings, Backups &amp; Control Center</h3>
                                <span class="text-[11px] cp-mono font-bold px-2 py-0.5 rounded bg-[#FAF7F2] text-[#182026] border border-[#CBBFA9]">settings.php</span>
                            </div>
                            <p class="text-xs text-[#4B5563] mt-0.5">Hospital branding, departments master, tariffs, geofencing, security PIN, AI engine switching, backups &amp; audit logs.</p>
                        </div>
                    </div>
                    <span class="md:hidden w-9 h-9 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] guide-acc-chevron transition-transform duration-150"></i>
                    </span>
                </button>
                <a href="settings.php?tab=backup" class="hidden md:inline-flex cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs shrink-0">
                    <span>Open Control Center</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="guide-card-body hidden md:block border-t border-[#E2D9CC] p-5 sm:p-7 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 text-xs text-[#4B5563] leading-relaxed">
                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">How to Take an SQL Snapshot:</h4>
                        <ol class="space-y-1.5 list-decimal list-inside">
                            <li>Navigate to <strong>Hospital Settings &rarr; Backup</strong> (<code class="cp-mono font-bold">settings.php?tab=backup</code>).</li>
                            <li>Click the prominent button: <strong>Create Full Backup Snapshot</strong>.</li>
                            <li>The system serializes all MySQL tables into a timestamped <code class="cp-mono">.sql</code> file in the <code class="cp-mono">backups/</code> folder.</li>
                            <li>Click <strong>Download SQL</strong> to store a secondary copy on your local computer or secure drive.</li>
                        </ol>
                    </div>

                    <div class="space-y-2">
                        <h4 class="font-extrabold text-[#182026] text-sm">Personal Profile &amp; Preferences:</h4>
                        <p>
                            Every logged-in administrator or staff member can manage their avatar photo, password (invalidates old sessions), UI preferences, and self-enroll face biometrics inside <a href="profile.php" class="text-[#A8432A] font-bold underline">profile.php</a>.
                        </p>
                    </div>

                    <div class="space-y-2 bg-[#EFF6FF] p-4 rounded-2xl border border-[#BFDBFE]">
                        <h4 class="font-extrabold text-[#1D4ED8] text-sm">Recommended Best Practice:</h4>
                        <p class="text-[#182026] font-medium">
                            Hospital administrators should create a backup daily at the end of shifts or before performing major staff roster or permission updates.
                        </p>
                    </div>
                </div>
                <div class="md:hidden pt-2 border-t border-[#E2D9CC]">
                    <a href="settings.php?tab=backup" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <span>Open Control Center</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </article>

    </div>

    <!-- ========================================================================= -->
    <!-- 5. BEGINNER FAQS & OPERATIONAL CHEATSHEET                                 -->
    <!-- ========================================================================= -->
    <section class="cp-card cp-guide-reveal p-5 sm:p-8 lg:p-10 bg-white space-y-5">
        <div class="border-b border-[#E2D9CC] pb-4">
            <div class="flex items-center gap-2.5 mb-1">
                <span class="w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-sm font-bold shrink-0">
                    <i class="fa-solid fa-circle-question"></i>
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-[#182026] tracking-tight">Frequently Asked Questions &amp; Cheatsheet</h2>
            </div>
            <p class="text-xs sm:text-sm text-[#4B5563]">Quick answers to common clinical scenarios and technical questions.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-[#4B5563]">

            <div class="rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] overflow-hidden">
                <button type="button" onclick="toggleFaqCard(this)" aria-expanded="false" class="w-full p-4 sm:p-5 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <span class="font-extrabold text-[#182026] text-sm flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-[#C81E1E] shrink-0"></i>
                        <span>How do I handle an urgent emergency walk-in?</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] md:hidden guide-faq-chevron transition-transform duration-150 shrink-0"></i>
                </button>
                <div class="guide-faq-body hidden md:block px-4 pb-4 sm:px-5 sm:pb-5 pt-0 leading-relaxed">
                    <span class="cp-num font-bold">1.</span> Open <strong>Appointments &rarr; Book</strong> (<code class="cp-mono font-bold">appointments.php?action=new</code>).<br>
                    <span class="cp-num font-bold">2.</span> Select the patient or quickly register them at <strong>Reception</strong>.<br>
                    <span class="cp-num font-bold">3.</span> Select Type: <strong class="text-[#C81E1E] font-bold">Emergency Case</strong>.<br>
                    <span class="cp-num font-bold">4.</span> Submit booking. The patient immediately appears on the top red <strong>Emergency Alert Banner</strong> on the Dashboard and in the Live Pipeline with high-priority red badges for instant triage.
                </div>
            </div>

            <div class="rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] overflow-hidden">
                <button type="button" onclick="toggleFaqCard(this)" aria-expanded="false" class="w-full p-4 sm:p-5 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <span class="font-extrabold text-[#182026] text-sm flex items-center gap-2">
                        <i class="fa-solid fa-user-doctor text-[#A8432A] shrink-0"></i>
                        <span>How do I add new consulting doctors to the hospital?</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] md:hidden guide-faq-chevron transition-transform duration-150 shrink-0"></i>
                </button>
                <div class="guide-faq-body hidden md:block px-4 pb-4 sm:px-5 sm:pb-5 pt-0 leading-relaxed">
                    <span class="cp-num font-bold">1.</span> Visit <strong>Doctors Directory</strong> (<code class="cp-mono font-bold">doctors.php</code>) and click <em>Add Doctor</em>.<br>
                    <span class="cp-num font-bold">2.</span> Choose their specialty departments (Cardiology, General Medicine, etc.) and save.<br>
                    <span class="cp-num font-bold">3.</span> Next, navigate to <strong>Manage Slot Timings</strong> (<code class="cp-mono font-bold">doctor_slots.php</code>) to set their working days, start/end hours, and slot intervals (e.g. <span class="cp-num font-bold">30</span> mins).
                </div>
            </div>

            <div class="rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] overflow-hidden">
                <button type="button" onclick="toggleFaqCard(this)" aria-expanded="false" class="w-full p-4 sm:p-5 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <span class="font-extrabold text-[#182026] text-sm flex items-center gap-2">
                        <i class="fa-solid fa-print text-[#B45309] shrink-0"></i>
                        <span>How do I print a patient's prescription or medical history?</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] md:hidden guide-faq-chevron transition-transform duration-150 shrink-0"></i>
                </button>
                <div class="guide-faq-body hidden md:block px-4 pb-4 sm:px-5 sm:pb-5 pt-0 leading-relaxed">
                    <span class="cp-num font-bold">1.</span> Navigate to <strong>Medical Records Vault</strong> (<code class="cp-mono font-bold">history.php</code>).<br>
                    <span class="cp-num font-bold">2.</span> Type the patient's name or MRN code into the search box.<br>
                    <span class="cp-num font-bold">3.</span> Open their visit record and click <strong>Print Dossier</strong> or <strong>Print Prescription</strong> to open a clean, print-ready document with hospital headers.
                </div>
            </div>

            <div class="rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] overflow-hidden">
                <button type="button" onclick="toggleFaqCard(this)" aria-expanded="false" class="w-full p-4 sm:p-5 flex items-center justify-between gap-3 text-left min-h-[44px] cursor-pointer md:cursor-default">
                    <span class="font-extrabold text-[#182026] text-sm flex items-center gap-2">
                        <i class="fa-solid fa-lock text-[#0F6B58] shrink-0"></i>
                        <span>Is patient health information secure?</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-[#4B5563] md:hidden guide-faq-chevron transition-transform duration-150 shrink-0"></i>
                </button>
                <div class="guide-faq-body hidden md:block px-4 pb-4 sm:px-5 sm:pb-5 pt-0 leading-relaxed">
                    Yes. All patient files, prescriptions, and diagnoses are stored in authenticated relational database tables isolated per hospital tenant. Automatic session timeouts protect inactive terminals, and regular SQL snapshots protect against hardware failure.
                </div>
            </div>

        </div>
    </section>

</div>

<!-- ========================================================================= -->
<!-- JAVASCRIPT: INTERACTIVE GUIDE FILTERING, SEARCH & MOBILE ACCORDIONS       -->
<!-- ========================================================================= -->
<script>
let currentActiveCat = 'all';

document.addEventListener('DOMContentLoaded', () => {
    if (window.CarePulseMotion) {
        CarePulseMotion.staggerEnter('.cp-guide-reveal', { y: 12, duration: 0.24, stagger: 0.04 });
    }
});

function setCardExpanded(card, expanded) {
    if (!card) return;
    const body = card.querySelector('.guide-card-body');
    const btn = card.querySelector('.guide-acc-btn');
    const chev = card.querySelector('.guide-acc-chevron');
    if (body) {
        body.classList.toggle('hidden', !expanded);
    }
    if (btn) {
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }
    if (chev) {
        chev.classList.toggle('rotate-180', expanded);
    }
    card.classList.toggle('is-open', expanded);
}

function toggleGuideCard(btn) {
    if (window.innerWidth >= 768) return;
    const card = btn.closest('.guide-topic-card');
    if (!card) return;
    const isCurrentlyOpen = card.classList.contains('is-open');
    setCardExpanded(card, !isCurrentlyOpen);
}

function setAllAccordions(expand) {
    document.querySelectorAll('.guide-topic-card').forEach((card) => {
        if (!card.classList.contains('hidden')) {
            setCardExpanded(card, expand);
        }
    });
}

function toggleFaqCard(btn) {
    if (window.innerWidth >= 768) return;
    const box = btn.parentElement;
    const body = box ? box.querySelector('.guide-faq-body') : null;
    const chev = btn.querySelector('.guide-faq-chevron');
    if (!body) return;
    const isHidden = body.classList.contains('hidden');
    body.classList.toggle('hidden', !isHidden);
    btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    if (chev) chev.classList.toggle('rotate-180', isHidden);
}

function selectGuideCategory(category) {
    currentActiveCat = category;

    document.querySelectorAll('.guide-cat-tab').forEach(tab => {
        tab.classList.remove('bg-[#182026]', 'text-white', 'border-[#182026]');
        tab.classList.add('bg-white', 'hover:bg-[#FAF7F2]', 'text-[#4B5563]', 'hover:text-[#182026]', 'border-[#E2D9CC]');
    });

    const activeTab = document.getElementById(`tab-cat-${category}`);
    if (activeTab) {
        activeTab.classList.remove('bg-white', 'hover:bg-[#FAF7F2]', 'text-[#4B5563]', 'hover:text-[#182026]', 'border-[#E2D9CC]');
        activeTab.classList.add('bg-[#182026]', 'text-white', 'border-[#182026]');
    }

    applyFilters();
}

function filterGuideTopics() {
    const input = document.getElementById('guide-search-input');
    const clearBtn = document.getElementById('guide-clear-search-btn');
    const term = (input ? input.value : '').trim();

    if (clearBtn) {
        clearBtn.classList.toggle('hidden', term.length === 0);
    }

    applyFilters();
}

function clearGuideSearch() {
    const input = document.getElementById('guide-search-input');
    const clearBtn = document.getElementById('guide-clear-search-btn');
    if (input) input.value = '';
    if (clearBtn) clearBtn.classList.add('hidden');
    applyFilters();
}

function resetGuideFilters() {
    const input = document.getElementById('guide-search-input');
    const clearBtn = document.getElementById('guide-clear-search-btn');
    if (input) input.value = '';
    if (clearBtn) clearBtn.classList.add('hidden');
    selectGuideCategory('all');
}

function applyFilters() {
    const searchInput = document.getElementById('guide-search-input');
    const searchVal = (searchInput ? searchInput.value : '').toLowerCase().trim();
    const cards = document.querySelectorAll('.guide-topic-card');
    let visibleCount = 0;

    cards.forEach((card, index) => {
        const cat = card.getAttribute('data-category') || '';
        const keywords = (card.getAttribute('data-keywords') || '').toLowerCase();
        const cardText = (card.textContent || '').toLowerCase();

        const matchesCat = (currentActiveCat === 'all') || (cat === currentActiveCat);
        const matchesSearch = (searchVal === '') || (keywords.includes(searchVal)) || (cardText.includes(searchVal));

        if (matchesCat && matchesSearch) {
            card.classList.remove('hidden');
            visibleCount++;
            if (searchVal !== '' || currentActiveCat !== 'all') {
                setCardExpanded(card, true);
            } else if (index === 0) {
                setCardExpanded(card, true);
            } else {
                setCardExpanded(card, false);
            }
        } else {
            card.classList.add('hidden');
        }
    });

    const countEl = document.getElementById('guide-visible-count');
    if (countEl) countEl.textContent = visibleCount;

    const emptyState = document.getElementById('guide-empty-state');
    if (emptyState) emptyState.classList.toggle('hidden', visibleCount > 0);
}
</script>

<?php include 'includes/footer.php'; ?>
