<?php
// ai_training_dashboard.php - Real-Time AI Model Training & GPU Process Monitor
require_once 'auth.php';
require_once 'db.php';
@require_once __DIR__ . '/ai/config.php';
include 'includes/header.php';

$hospitalId = (int)($_SESSION['hospital_id'] ?? 1);
$hospitalName = $_SESSION['hospital_name'] ?? 'BHOOMA Medicare Hospital';
$userRole = $_SESSION['staff_role'] ?? 'Admin';
$systemMode = getSystemMode($conn);
$isAiEnabled = isAiModeEnabled($conn);
$initAiCfg = function_exists('loadAiConfig') ? loadAiConfig($conn, $hospitalId) : ['provider' => 'ollama', 'default_model' => 'hms-ai:latest', 'medical_model' => '', 'context_window' => 4096];
$initModelName = $initAiCfg['default_model'] ?? 'hms-ai:latest';
$initProvider = $initAiCfg['provider'] ?? 'ollama';
?>

<!-- Load Chart.js for High-Precision Loss Curve Rendering -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-5 sm:space-y-6 font-sans pb-10">

  <?php if (!$isAiEnabled): ?>
  <!-- College Project Preview Banner -->
  <div data-cp-enter class="cp-card p-3.5 sm:p-4 !bg-[#FEF3C7] !border-[#FCD34D] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[#78350F]">
    <div class="flex items-start sm:items-center gap-2.5">
      <i class="fa-solid fa-robot text-lg text-[#B45309] shrink-0 mt-0.5 sm:mt-0"></i>
      <div>
        <div class="text-xs font-extrabold text-[#78350F]">Clinical AI Suite Inactive</div>
        <p class="text-[11px] font-medium text-[#78350F]">Hospital is currently set to Client Mode (clean hospital operations). This AI Lab page belongs to your Clinical AI Suite.</p>
      </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
      <button type="button" onclick="toggleSystemMode('college')" class="cp-btn cp-btn-primary !min-h-[40px] !py-1.5 !px-3.5 !text-xs">
        <i class="fa-solid fa-robot"></i>
        <span>Enable AI Mode</span>
      </button>
      <a href="dashboard.php" class="cp-btn cp-btn-secondary !min-h-[40px] !py-1.5 !px-3.5 !text-xs">
        Return to Dashboard
      </a>
    </div>
  </div>
  <?php endif; ?>

  <!-- ================= TOP HERO: BHOOMA TERRACOTTA & SLATE ================= -->
  <section data-cp-enter class="cp-card p-5 sm:p-7 flex flex-col xl:flex-row xl:items-center justify-between gap-5">
    <div class="min-w-0">
      <div class="flex flex-wrap items-center gap-2 mb-2.5">
        <span class="cp-pill text-[11px] bg-[#182026] text-white">
          <i class="fa-solid fa-microchip text-[#F2C9BE]"></i>
          <span id="hero-gpu-badge" class="cp-num">Local Compute Probe</span>
        </span>
        <span id="daemon-status-badge" class="cp-pill text-[11px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">
          <span class="w-2 h-2 rounded-full bg-[#0F6B58] shrink-0"></span>
          <span id="daemon-status-text" class="cp-mono"><?php echo htmlspecialchars(strtoupper($initProvider) . ': ' . $initModelName); ?></span>
        </span>
        <span class="cp-pill text-[11px] bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
          <i class="fa-solid fa-shield-halved"></i>
          <span>Local Server Execution</span>
        </span>
      </div>

      <h1 class="text-xl sm:text-2xl lg:text-3xl font-extrabold tracking-tight text-[#182026]">
        Hospital AI &amp; Model Lab
      </h1>
      <p class="text-xs sm:text-sm text-[#4B5563] max-w-2xl mt-1 font-medium">
        Manage local hospital AI models, inspect live Ollama status, and review dataset or adapter files present on disk.
      </p>
    </div>

    <!-- Quick Action Toolbar -->
    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <button type="button" onclick="trainAiOnLiveDb()" id="btn-hero-train-live" class="cp-btn cp-btn-pine flex-1 sm:flex-none !min-h-[44px] !text-xs" title="Train and synchronize AI on current live MySQL database records">
        <i class="fa-solid fa-database"></i>
        <span>Train on Live DB</span>
      </button>
      <button type="button" onclick="handleDashboardStartBoth()" id="btn-start-both-lab" class="cp-btn cp-btn-primary flex-1 sm:flex-none !min-h-[44px] !text-xs" title="Start Ollama LLM and preload local model into memory">
        <i class="fa-solid fa-bolt-lightning"></i>
        <span>Start AI Engine</span>
      </button>
      <button type="button" onclick="startTrainingRun()" id="btn-start-train" class="cp-btn cp-btn-ink flex-1 sm:flex-none !min-h-[44px] !text-xs">
        <i class="fa-solid fa-rotate text-[#F2C9BE]"></i>
        <span>Retrain Model</span>
      </button>
      <button type="button" onclick="refreshAllTelemetry()" class="cp-btn cp-btn-secondary !min-h-[44px] !px-3.5 !text-xs" title="Refresh Live Status" aria-label="Refresh Live Status">
        <i class="fa-solid fa-arrows-rotate"></i>
      </button>
    </div>
  </section>

  <!-- ================= 4 TELEMETRY SUMMARY CARDS ================= -->
  <section data-cp-enter class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <!-- Stat 1: AI Engine Status (Pine) -->
    <div class="cp-card cp-card-interactive p-4 sm:p-5">
      <div class="flex items-center justify-between">
        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-[#5C6470]">Engine Status</span>
        <div class="w-8 h-8 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-bolt"></i>
        </div>
      </div>
      <div class="mt-2.5">
        <div class="text-xl sm:text-2xl font-extrabold text-[#182026] flex items-center gap-2" id="stat-engine-text">
          <span class="w-2.5 h-2.5 rounded-full bg-[#5C6470] shrink-0"></span>
          <span>Checking...</span>
        </div>
        <span id="stat-latency-text" class="text-[11px] font-semibold text-[#5C6470] cp-mono cp-num block mt-0.5">Probing Ollama daemon</span>
      </div>
    </div>

    <!-- Stat 2: Active Model (Terracotta) -->
    <div class="cp-card cp-card-interactive p-4 sm:p-5">
      <div class="flex items-center justify-between">
        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-[#5C6470]">Active Model</span>
        <div class="w-8 h-8 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-brain"></i>
        </div>
      </div>
      <div class="mt-2.5">
        <div class="text-lg sm:text-xl font-extrabold text-[#182026] truncate cp-mono" id="stat-model-name">--</div>
        <span id="stat-model-sub" class="text-[11px] font-bold text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2 py-0.5 rounded-md inline-block mt-1 cp-num">Not Verified</span>
      </div>
    </div>

    <!-- Stat 3: Dataset Examples (Charcoal) -->
    <div class="cp-card cp-card-interactive p-4 sm:p-5">
      <div class="flex items-center justify-between">
        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-[#5C6470]">Dataset Volume</span>
        <div class="w-8 h-8 rounded-xl bg-[#182026] text-white flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-database"></i>
        </div>
      </div>
      <div class="mt-2.5">
        <div class="text-xl sm:text-2xl font-extrabold text-[#182026] cp-mono cp-num" id="kpi-dataset">--</div>
        <span id="kpi-dataset-sub" class="text-[11px] font-semibold text-[#5C6470] cp-num block mt-0.5">Checking local JSONL corpus</span>
      </div>
    </div>

    <!-- Stat 4: Loss Convergence (Terracotta & Pine) -->
    <div class="cp-card cp-card-interactive p-4 sm:p-5">
      <div class="flex items-center justify-between">
        <span class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-[#5C6470]">Adapter / Loss</span>
        <div class="w-8 h-8 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#A8432A] flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-chart-line"></i>
        </div>
      </div>
      <div class="mt-2.5">
        <div class="text-xl sm:text-2xl font-extrabold text-[#A8432A] flex items-baseline gap-2 flex-wrap">
          <span id="kpi-loss" class="cp-mono cp-num">Not Trained</span>
        </div>
        <span class="text-[11px] font-semibold text-[#5C6470] cp-mono cp-num block mt-0.5" id="kpi-steps">Weights unavailable on disk</span>
      </div>
    </div>
  </section>

  <!-- Hidden elements for backward compatibility -->
  <div class="hidden">
    <div id="kpi-adapter">Unavailable</div>
    <div id="kpi-steps-bar" style="width: 0%"></div>
  </div>

  <!-- ================= MODEL & ENGINE SWITCHER ================= -->
  <section data-cp-enter>
    <?php $switcherTheme = 'careplus'; include __DIR__ . '/includes/ai_model_switcher.php'; ?>
  </section>

  <!-- ================= TAB NAVIGATION ================= -->
  <nav aria-label="AI Lab Sections" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
    <div class="bg-[#FAF7F2] p-1 rounded-2xl flex items-center gap-1 border border-[#E2D9CC] text-xs shrink-0">
      <button type="button" id="tab-btn-playground" onclick="switchLabTab('playground')" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#182026] text-white font-extrabold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-flask-vial text-[#F2C9BE]"></i>
        <span>AI Playground (Test Queries)</span>
      </button>
      <button type="button" id="tab-btn-training" onclick="switchLabTab('training')" class="min-h-[44px] px-4 py-2 rounded-xl text-[#4B5563] hover:text-[#182026] hover:bg-white/70 font-bold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-sliders text-[#A8432A]"></i>
        <span>Training &amp; Dataset</span>
      </button>
      <button type="button" id="tab-btn-telemetry" onclick="switchLabTab('telemetry')" class="min-h-[44px] px-4 py-2 rounded-xl text-[#4B5563] hover:text-[#182026] hover:bg-white/70 font-bold transition flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-microchip text-[#0F6B58]"></i>
        <span>Hardware &amp; Loss Chart</span>
      </button>
    </div>
  </nav>

  <!-- ================= TAB 1: AI PLAYGROUND ================= -->
  <div id="tab-section-playground" class="space-y-4">
    <div class="cp-card p-5 sm:p-6 space-y-4">
      <div>
        <h2 class="text-base sm:text-lg font-extrabold text-[#182026] flex items-center gap-2">
          <i class="fa-solid fa-message text-[#A8432A]"></i>
          <span>Interactive AI Playground</span>
        </h2>
        <p class="text-xs text-[#4B5563] mt-0.5 font-medium">Test real-time hospital queries, natural language patient lookups, and bed allocation requests.</p>
      </div>

      <!-- Preset Operational Tests Chips -->
      <div>
        <span class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider block mb-2">1-Click Test Presets:</span>
        <div class="flex flex-wrap gap-2">
          <button type="button" onclick="setTestPrompt('Find all male patients with blood group A+')" class="min-h-[38px] text-xs font-bold bg-[#FCEEE9] hover:bg-[#F9DDD4] text-[#A8432A] px-3 py-1.5 rounded-xl border border-[#F2C9BE] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-droplet text-[11px]"></i>
            <span>A+ Blood Patients</span>
          </button>
          <button type="button" onclick="setTestPrompt('Kaun sa room khali hai hospital me?')" class="min-h-[38px] text-xs font-bold bg-[#E7F5F1] hover:bg-[#D5EFE8] text-[#0F6B58] px-3 py-1.5 rounded-xl border border-[#A7DFD2] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-bed text-[11px]"></i>
            <span>Available Beds &amp; Rooms</span>
          </button>
          <button type="button" onclick="setTestPrompt('Who is present today in staff?')" class="min-h-[38px] text-xs font-bold bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] px-3 py-1.5 rounded-xl border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-users text-[#0F6B58] text-[11px]"></i>
            <span>Staff On Duty Today</span>
          </button>
          <button type="button" onclick="setTestPrompt('Add doctor Dr. Rajesh Verma in Orthopedics department')" class="min-h-[38px] text-xs font-bold bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] px-3 py-1.5 rounded-xl border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-user-doctor text-[#A8432A] text-[11px]"></i>
            <span>Add Doctor Form</span>
          </button>
          <button type="button" onclick="setTestPrompt('Register new patient Dev Patel male blood group A+ age 32 phone 9825144332')" class="min-h-[38px] text-xs font-bold bg-[#E7F5F1] hover:bg-[#D5EFE8] text-[#0F6B58] px-3 py-1.5 rounded-xl border border-[#A7DFD2] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-hospital-user text-[11px]"></i>
            <span>Register Patient</span>
          </button>
          <button type="button" onclick="setTestPrompt('Patient has sudden chest pain and sweating, what to do?')" class="min-h-[38px] text-xs font-bold bg-[#FEF3C7] hover:bg-[#FDE68A] text-[#78350F] px-3 py-1.5 rounded-xl border border-[#FCD34D] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-heart-pulse text-[#B45309] text-[11px]"></i>
            <span>Cardiac Emergency Triage</span>
          </button>
          <button type="button" onclick="setTestPrompt('Explain all 29 database tables and how their foreign key relationships work')" class="min-h-[38px] text-xs font-bold bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] px-3 py-1.5 rounded-xl border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-diagram-project text-[#A8432A] text-[11px]"></i>
            <span class="cp-num">All 29 DB Tables &amp; Relations</span>
          </button>
          <button type="button" onclick="setTestPrompt('Show doctors with their departments and specialties')" class="min-h-[38px] text-xs font-bold bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] px-3 py-1.5 rounded-xl border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-stethoscope text-[#0F6B58] text-[11px]"></i>
            <span>Doctors &amp; Departments Join</span>
          </button>
          <button type="button" onclick="setTestPrompt('What are normal adult vital signs, CBC, LFT, RFT, and HbA1c reference ranges?')" class="min-h-[38px] text-xs font-bold bg-[#FCEEE9] hover:bg-[#F9DDD4] text-[#A8432A] px-3 py-1.5 rounded-xl border border-[#F2C9BE] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-vials text-[11px]"></i>
            <span>Vitals &amp; Lab Ranges</span>
          </button>
          <button type="button" onclick="setTestPrompt('Show active consultation charges and recent online consultations')" class="min-h-[38px] text-xs font-bold bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] px-3 py-1.5 rounded-xl border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-receipt text-[#182026] text-[11px]"></i>
            <span>Charges &amp; Online Consults</span>
          </button>
          <button type="button" onclick="setTestPrompt('Scan inpatient vitals risk and early warning alerts')" class="min-h-[38px] text-xs font-bold bg-[#FEE2E2] hover:bg-[#FECACA] text-[#991B1B] px-3 py-1.5 rounded-xl border border-[#FCA5A5] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-triangle-exclamation text-[11px]"></i>
            <span>Vitals Early Warning Scan</span>
          </button>
          <button type="button" onclick="setTestPrompt('Show appointments by department as a chart')" class="min-h-[38px] text-xs font-bold bg-[#E7F5F1] hover:bg-[#D5EFE8] text-[#0F6B58] px-3 py-1.5 rounded-xl border border-[#A7DFD2] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-chart-column text-[11px]"></i>
            <span>Department Appointments Chart</span>
          </button>
        </div>
      </div>

      <!-- Prompt Input Bar -->
      <div class="space-y-2.5">
        <div>
          <label for="playground-prompt" class="sr-only">Hospital AI Prompt</label>
          <textarea
            id="playground-prompt"
            rows="3"
            class="cp-input !text-xs sm:!text-sm font-semibold"
            placeholder="Type any hospital command, patient search, or question in English, Hindi, or Gujarati..."></textarea>
        </div>

        <div class="flex items-center justify-between gap-3 flex-wrap">
          <span id="playground-latency" class="text-xs cp-mono cp-num text-[#5C6470]">
            Latency: <strong class="text-[#182026]">Ready</strong>
          </span>
          <div class="flex items-center gap-2">
            <button type="button" onclick="clearPlayground()" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
              Clear
            </button>
            <button type="button" onclick="runPlaygroundPrompt()" id="btn-run-prompt" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
              <i class="fa-solid fa-paper-plane text-xs"></i>
              <span>Ask Hospital AI</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Response Output Box -->
      <div>
        <span class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider block mb-1.5">AI Response &amp; Analysis:</span>
        <div id="playground-output" class="p-4 bg-[#FAF7F2] border border-[#E2D9CC] rounded-2xl text-xs sm:text-sm text-[#182026] min-h-[160px] max-h-96 overflow-y-auto whitespace-pre-wrap font-sans custom-scrollbar">
          <span class="text-[#5C6470] italic">Select one of the quick presets above or type a question to test how your local AI responds.</span>
        </div>
      </div>
    </div>
  </div>

  <!-- ================= TAB 2: TRAINING & DATASET ================= -->
  <div id="tab-section-training" class="hidden space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
      <!-- Left: Dataset & Retraining Controls -->
      <div class="cp-card p-5 sm:p-6 space-y-5">
        <div>
          <h2 class="text-lg font-extrabold text-[#182026] flex items-center gap-2">
            <i class="fa-solid fa-brain text-[#0F6B58]"></i>
            <span>Hospital AI Training &amp; Knowledge</span>
          </h2>
          <p class="text-xs text-[#4B5563] mt-0.5">Keep the AI synchronized with newly registered patients, doctors, and bed layouts.</p>
        </div>

        <!-- Train on Current Live Database Data Card -->
        <div class="p-4 sm:p-5 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] space-y-3.5">
          <div class="flex items-start sm:items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-2.5">
              <span class="w-9 h-9 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-database"></i>
              </span>
              <div>
                <h3 class="text-sm font-extrabold text-[#182026] leading-tight">Train AI on Current Live Database</h3>
                <span class="text-[11px] text-[#0F6B58] font-semibold">Synchronize AI memory directly from active MySQL tables</span>
              </div>
            </div>
            <span id="live-db-synced-badge" class="cp-pill text-[11px] text-[#0F6B58] bg-white border border-[#A7DFD2]">
              <span class="w-2 h-2 rounded-full bg-[#0F6B58] shrink-0"></span>
              <span id="live-db-badge-text" class="cp-mono cp-num">Checking DB</span>
            </span>
          </div>
          <p class="text-xs text-[#182026] leading-relaxed font-medium">
            Indexes active <strong>patients, doctors, bed occupancies, appointments, files, and staff</strong> from MySQL for local context lookup.
          </p>
          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 text-center" id="live-db-stat-cards">
            <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2] space-y-1.5"><div class="cp-skel h-4 w-8 mx-auto"></div><div class="cp-skel h-2.5 w-12 mx-auto"></div></div>
            <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2] space-y-1.5"><div class="cp-skel h-4 w-8 mx-auto"></div><div class="cp-skel h-2.5 w-12 mx-auto"></div></div>
            <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2] space-y-1.5"><div class="cp-skel h-4 w-8 mx-auto"></div><div class="cp-skel h-2.5 w-12 mx-auto"></div></div>
            <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2] space-y-1.5"><div class="cp-skel h-4 w-8 mx-auto"></div><div class="cp-skel h-2.5 w-12 mx-auto"></div></div>
            <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2] space-y-1.5"><div class="cp-skel h-4 w-8 mx-auto"></div><div class="cp-skel h-2.5 w-12 mx-auto"></div></div>
            <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2] space-y-1.5"><div class="cp-skel h-4 w-8 mx-auto"></div><div class="cp-skel h-2.5 w-12 mx-auto"></div></div>
          </div>
          <button type="button" onclick="trainAiOnLiveDb()" id="btn-train-live-db" class="cp-btn cp-btn-pine w-full !min-h-[44px] !text-xs">
            <i class="fa-solid fa-arrows-rotate"></i>
            <span id="btn-train-live-db-text">Train AI on Current Database Records</span>
          </button>
        </div>

        <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-3">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-[#182026]">Dataset Synthesis</span>
            <span class="cp-pill text-[11px] text-[#0F6B58] bg-[#E7F5F1] border border-[#A7DFD2] cp-num">MySQL Schema</span>
          </div>
          <p class="text-xs text-[#4B5563] font-medium">Generates ChatML training pairs from active hospital tables on disk.</p>
          <button type="button" onclick="generateDataset()" id="btn-gen-dataset" class="cp-btn cp-btn-ink w-full !min-h-[44px] !text-xs">
            <i class="fa-solid fa-arrows-rotate text-[#A7DFD2]"></i>
            <span>Re-Generate Training Dataset</span>
          </button>
        </div>

        <div class="p-4 rounded-2xl bg-[#FCEEE9] border border-[#F2C9BE] space-y-3">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-[#A8432A]">LoRA Fine-Tuning Run</span>
            <span id="badge-lora-status" class="cp-pill text-[11px] text-[#A8432A] bg-white border border-[#F2C9BE]">On-Demand Runner</span>
          </div>
          <p class="text-xs text-[#4B5563] font-medium">Invokes local Python LoRA trainer if `ai/python/train_lora.py` and CUDA hardware are installed.</p>
          <button type="button" onclick="startTrainingRun()" class="cp-btn cp-btn-primary w-full !min-h-[44px] !text-xs">
            <i class="fa-solid fa-play"></i>
            <span>Launch Training Run</span>
          </button>
        </div>
      </div>

      <!-- Right: Live Training Console / Terminal (Charcoal #182026) -->
      <div class="cp-card p-5 sm:p-6 !bg-[#182026] !border-[#182026] flex flex-col justify-between text-white">
        <div>
          <div class="flex items-center justify-between pb-3 mb-3 border-b border-white/10">
            <div class="flex items-center gap-2">
              <div class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-[#C81E1E] inline-block"></span>
                <span class="w-3 h-3 rounded-full bg-[#B45309] inline-block"></span>
                <span class="w-3 h-3 rounded-full bg-[#0F6B58] inline-block"></span>
              </div>
              <span class="text-xs cp-mono font-bold text-[#CBBFA9] ml-2">train_runtime.log</span>
            </div>
            <div class="flex items-center gap-1.5">
              <button type="button" onclick="pollLogs()" class="w-11 h-11 md:w-9 md:h-9 rounded-lg text-[#CBBFA9] hover:text-white hover:bg-white/10 text-xs transition flex items-center justify-center cursor-pointer" title="Refresh Logs" aria-label="Refresh Logs">
                <i class="fa-solid fa-rotate"></i>
              </button>
              <button type="button" onclick="clearConsoleView()" class="w-11 h-11 md:w-9 md:h-9 rounded-lg text-[#CBBFA9] hover:text-white hover:bg-white/10 text-xs transition flex items-center justify-center cursor-pointer" title="Clear View" aria-label="Clear View">
                <i class="fa-solid fa-trash-can"></i>
              </button>
            </div>
          </div>

          <!-- Terminal Output -->
          <div id="terminal-window" class="cp-mono cp-num text-xs text-[#A7DFD2] h-72 overflow-y-auto space-y-1.5 bg-[#0F1418] p-3.5 rounded-xl border border-white/10 custom-scrollbar leading-relaxed">
            <div class="text-[#5C6470]">// Probing local AI runtime &amp; train_runtime.log...</div>
          </div>
        </div>

        <div class="pt-3 mt-3 border-t border-white/10 flex items-center justify-between text-[11px] text-[#CBBFA9]">
          <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span> Server File Probe</span>
          <span class="cp-mono">Autoscroll enabled</span>
        </div>
      </div>
    </div>
  </div>

  <!-- ================= TAB 3: HARDWARE & LOSS CHART ================= -->
  <div id="tab-section-telemetry" class="hidden space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
      <!-- Chart: Loss Curve (2 cols) -->
      <div class="lg:col-span-2 cp-card p-5 sm:p-6 flex flex-col justify-between">
        <div>
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
              <h2 class="text-lg font-extrabold text-[#182026] flex items-center gap-2">
                <i class="fa-solid fa-chart-line text-[#A8432A]"></i>
                <span>Training Loss Convergence Curve</span>
              </h2>
              <p class="text-xs text-[#4B5563]">Real metrics parsed from local training logs when available.</p>
            </div>
            <span id="badge-final-loss" class="cp-pill text-xs text-[#4B5563] bg-[#FAF7F2] border border-[#E2D9CC] cp-mono cp-num self-start sm:self-auto">
              Loss: --
            </span>
          </div>

          <div class="relative h-64 sm:h-72 w-full">
            <canvas id="lossChartCanvas"></canvas>
            <div id="loss-chart-empty" class="hidden absolute inset-0 flex items-center justify-center rounded-2xl bg-[#FAF7F2] border border-dashed border-[#CBBFA9] text-xs font-semibold text-[#5C6470] p-4 text-center">
              No training convergence metrics found on disk (ai/python/training_metrics.jsonl).
            </div>
          </div>
        </div>

        <div class="pt-4 mt-4 border-t border-[#E2D9CC] grid grid-cols-3 gap-2.5 text-center text-xs">
          <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
            <span class="text-[#5C6470] block text-[10px] uppercase font-bold">Initial Loss</span>
            <span id="telemetry-initial-loss" class="cp-mono cp-num font-extrabold text-[#182026] text-sm">--</span>
          </div>
          <div class="p-2.5 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE]">
            <span class="text-[#A8432A] block text-[10px] uppercase font-bold">Epochs / Steps</span>
            <span id="telemetry-epochs-steps" class="cp-mono cp-num font-extrabold text-[#A8432A] text-sm">--</span>
          </div>
          <div class="p-2.5 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2]">
            <span class="text-[#0F6B58] block text-[10px] uppercase font-bold">Final Converged</span>
            <span id="telemetry-final-loss" class="cp-mono cp-num font-extrabold text-[#0F6B58] text-sm">--</span>
          </div>
        </div>
      </div>

      <!-- GPU Hardware Card (1 col) -->
      <div class="cp-card p-5 sm:p-6 flex flex-col justify-between space-y-4">
        <div>
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-extrabold text-[#182026] flex items-center gap-2">
              <i class="fa-solid fa-microchip text-[#0F6B58]"></i>
              <span>Local Compute Probe</span>
            </h2>
            <span id="hardware-probe-dot" class="w-2.5 h-2.5 rounded-full bg-[#5C6470]"></span>
          </div>

          <div class="space-y-3">
            <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
              <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Graphics Card</div>
              <div id="hardware-gpu-name" class="text-sm font-extrabold text-[#182026] mt-0.5 cp-num">Checking GPU...</div>
              <div id="hardware-gpu-vram" class="text-xs text-[#4B5563] mt-0.5 cp-mono cp-num">VRAM: --</div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
              <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                <div class="text-[10px] font-bold text-[#5C6470] uppercase">CUDA Stack</div>
                <div id="hardware-cuda-ver" class="text-xs font-extrabold text-[#182026] mt-0.5 cp-mono cp-num">--</div>
              </div>
              <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
                <div class="text-[10px] font-bold text-[#5C6470] uppercase">LoRA Adapter</div>
                <div id="hardware-lora-size" class="text-xs font-extrabold text-[#182026] mt-0.5 cp-mono cp-num">Not Found</div>
              </div>
            </div>

            <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]">
              <div class="text-[11px] font-bold text-[#5C6470] uppercase tracking-wider">Active LLM Engine</div>
              <div id="hardware-base-model" class="text-sm font-extrabold text-[#182026] mt-0.5 cp-mono">--</div>
              <div id="hardware-ctx-label" class="text-xs text-[#4B5563] mt-0.5 cp-num">Local runtime check pending</div>
            </div>
          </div>
        </div>

        <div class="p-3 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-xs text-[#0F6B58] font-bold flex items-center gap-2">
          <i class="fa-solid fa-shield-halved text-[#0F6B58]"></i>
          <span>Local On-Premise Execution</span>
        </div>
      </div>
    </div>

    <!-- Multi-Tenant Schema Coverage Cards -->
    <div class="cp-card p-5 sm:p-6">
      <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-extrabold text-[#182026] flex items-center gap-2">
          <i class="fa-solid fa-database text-[#A8432A]"></i>
          <span>Trained Hospital Data Schemas</span>
        </h3>
        <span class="text-xs font-bold text-[#5C6470]">All Tables Supported</span>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 text-xs">
        <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] font-bold text-[#182026] flex items-center gap-2"><i class="fa-solid fa-bed text-[#0F6B58]"></i> Beds</div>
        <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] font-bold text-[#182026] flex items-center gap-2"><i class="fa-solid fa-user-doctor text-[#A8432A]"></i> Doctors</div>
        <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] font-bold text-[#182026] flex items-center gap-2"><i class="fa-solid fa-calendar-check text-[#182026]"></i> Appointments</div>
        <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] font-bold text-[#182026] flex items-center gap-2"><i class="fa-solid fa-hospital-user text-[#A8432A]"></i> Patients</div>
        <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] font-bold text-[#182026] flex items-center gap-2"><i class="fa-solid fa-clipboard-user text-[#0F6B58]"></i> Staff</div>
        <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] font-bold text-[#182026] flex items-center gap-2"><i class="fa-solid fa-pills text-[#182026]"></i> Prescriptions</div>
      </div>
    </div>
  </div>

</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
let lossChart = null;
let currentLabTab = 'playground';

document.addEventListener('DOMContentLoaded', function() {
    if (window.CarePulseMotion) {
        CarePulseMotion.staggerEnter('[data-cp-enter]', { y: 12, duration: 0.24, stagger: 0.04 });
    }

    initAiLabPreload();
    setInterval(fetchTelemetryStatus, 10000);
});

async function initAiLabPreload() {
    if (window.HospitalPreloader) {
        HospitalPreloader.show({
            title: 'Synchronizing AI Lab Telemetry',
            subtitle: 'Connecting to local GPU runtime, loss metrics, and live database snapshot...',
            onRetry: () => initAiLabPreload()
        });
    }

    try {
        await Promise.allSettled([
            initLossChart(),
            fetchTelemetryStatus(),
            pollLogs(),
            checkLiveDbStatus()
        ]);
        if (window.HospitalPreloader) {
            HospitalPreloader.setSuccess('AI Lab telemetry and local model state synchronized.');
        }
    } catch (err) {
        if (window.HospitalPreloader) {
            HospitalPreloader.showError({
                title: 'AI Lab Sync Warning',
                message: 'Could not connect to AI telemetry endpoints.',
                detail: err.message || 'Network error',
                onRetry: () => initAiLabPreload()
            });
        }
    }
}

// Tab Switcher
function switchLabTab(tab) {
    currentLabTab = tab;

    const tabs = ['playground', 'training', 'telemetry'];
    tabs.forEach(t => {
        const btn = document.getElementById(`tab-btn-${t}`);
        const sec = document.getElementById(`tab-section-${t}`);
        if (t === tab) {
            btn.className = "min-h-[44px] px-4 py-2 rounded-xl bg-[#182026] text-white font-extrabold transition flex items-center gap-2 cursor-pointer";
            sec.classList.remove('hidden');
        } else {
            btn.className = "min-h-[44px] px-4 py-2 rounded-xl text-[#4B5563] hover:text-[#182026] hover:bg-white/70 font-bold transition flex items-center gap-2 cursor-pointer";
            sec.classList.add('hidden');
        }
    });

    if (tab === 'telemetry' && lossChart) {
        lossChart.resize();
    }
}

// Render Step-by-Step Training Loss Curve when real metrics exist on disk
function initLossChart() {
    const emptyEl = document.getElementById('loss-chart-empty');
    const canvas = document.getElementById('lossChartCanvas');
    return fetch('api/ai_train_api.php?action=loss_history')
        .then(res => res.json())
        .then(data => {
            if (!data.points || data.points.length === 0) {
                if (emptyEl) emptyEl.classList.remove('hidden');
                if (canvas) canvas.classList.add('hidden');
                return;
            }
            if (emptyEl) emptyEl.classList.add('hidden');
            if (canvas) canvas.classList.remove('hidden');

            const labels = data.points.map(p => `Step ${p.step}`);
            const lossData = data.points.map(p => p.loss);
            const initL = Number(lossData[0]);
            const finalL = Number(lossData[lossData.length - 1]);
            const lastPt = data.points[data.points.length - 1];
            const elInit = document.getElementById('telemetry-initial-loss');
            const elFinal = document.getElementById('telemetry-final-loss');
            const elSteps = document.getElementById('telemetry-epochs-steps');
            const elBadge = document.getElementById('badge-final-loss');
            if (elInit && !isNaN(initL)) elInit.textContent = initL.toFixed(4);
            if (elFinal && !isNaN(finalL)) elFinal.textContent = finalL.toFixed(4);
            if (elSteps && lastPt) elSteps.textContent = `Step ${Number(lastPt.step || 0).toLocaleString()}`;
            if (elBadge && !isNaN(finalL)) elBadge.textContent = `Final Loss: ${finalL.toFixed(4)}`;

            const ctx = canvas.getContext('2d');

            const gradient = ctx.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(168, 67, 42, 0.24)');
            gradient.addColorStop(1, 'rgba(168, 67, 42, 0.0)');

            const pointColors = lossData.map((_, idx) => (idx === lossData.length - 1 ? '#0F6B58' : '#A8432A'));

            if (lossChart) lossChart.destroy();
            lossChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Training Loss (LoRA)',
                        data: lossData,
                        borderColor: '#A8432A',
                        borderWidth: 2.5,
                        backgroundColor: gradient,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 2,
                        pointBackgroundColor: pointColors,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#A8432A',
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            type: 'logarithmic',
                            grid: { color: '#F2ECE1' },
                            ticks: {
                                color: '#5C6470',
                                font: { size: 10, family: '"JetBrains Mono", monospace' },
                                callback: function(value) { return Number(value).toFixed(2); }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#5C6470',
                                font: { size: 10, family: '"JetBrains Mono", monospace' },
                                maxTicksLimit: 8
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#182026',
                            titleFont: { size: 11, weight: 'bold', family: '"Plus Jakarta Sans", sans-serif' },
                            bodyFont: { size: 12, family: '"JetBrains Mono", monospace' },
                            padding: 10,
                            cornerRadius: 10,
                            callbacks: {
                                label: function(context) { return ` Loss: ${context.parsed.y.toFixed(4)}`; }
                            }
                        }
                    }
                }
            });
        })
        .catch(err => console.error('Failed to load loss history:', err));
}

// Start Both Ollama and Model
function handleDashboardStartBoth() {
    const btn = document.getElementById('btn-start-both-lab');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-bolt-lightning"></i> <span>Starting Engine...</span>';

    fetch('api/ai_train_api.php?action=start_both')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('AI Engine Ready', data.message || 'Active AI engine and model are ready.', 'success');
                fetchTelemetryStatus();
            } else {
                showToast('Startup Warning', data.error || 'Failed to start AI engine', 'warning');
            }
        })
        .catch(e => showToast('Connection Error', 'Could not connect to AI backend service', 'error'))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
}

// Fetch live telemetry status strictly from runtime probes
function fetchTelemetryStatus() {
    return fetch('api/ai_train_api.php?action=status')
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;

            const badge = document.getElementById('daemon-status-badge');
            const text = document.getElementById('daemon-status-text');
            const statText = document.getElementById('stat-engine-text');
            const statLat = document.getElementById('stat-latency-text');

            const heroDot = badge ? badge.querySelector('span.rounded-full') : null;
            if (data.ollama_online) {
                badge.className = "cp-pill text-[11px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]";
                if (heroDot) heroDot.className = "w-2 h-2 rounded-full bg-[#0F6B58] shrink-0";
                text.textContent = `${String(data.provider || 'ollama').toUpperCase()} Active: ${data.current_serving_model || 'Ready'}`;
                statText.className = 'text-xl sm:text-2xl font-extrabold text-[#0F6B58] flex items-center gap-2';
                statText.innerHTML = '<span class="w-2.5 h-2.5 rounded-full bg-[#0F6B58] shrink-0"></span><span>Online</span>';
                statLat.textContent = data.latency_ms !== null && data.latency_ms !== undefined ? `Measured latency: ${data.latency_ms} ms` : 'Ollama daemon reachable';
            } else {
                badge.className = "cp-pill text-[11px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]";
                if (heroDot) heroDot.className = "w-2 h-2 rounded-full bg-[#C81E1E] shrink-0";
                text.textContent = `${String(data.provider || 'ollama').toUpperCase()} Offline`;
                statText.className = 'text-xl sm:text-2xl font-extrabold text-[#C81E1E] flex items-center gap-2';
                statText.innerHTML = '<span class="w-2.5 h-2.5 rounded-full bg-[#C81E1E] shrink-0"></span><span>Offline</span>';
                statLat.textContent = 'Click Start AI Engine to launch daemon';
            }

            const modelEl = document.getElementById('stat-model-name');
            if (modelEl) modelEl.textContent = data.current_serving_model || 'Unavailable';
            const hwEl = document.getElementById('hardware-base-model');
            if (hwEl) hwEl.textContent = data.current_serving_model || 'Not Loaded';

            const subEl = document.getElementById('stat-model-sub');
            if (subEl) {
                subEl.textContent = data.ollama_online
                    ? (String(data.provider || 'ollama').toUpperCase() + (data.medical_model ? ` + Med: ${data.medical_model}` : ''))
                    : 'Runtime Offline';
            }

            const gpu = data.gpu || {};
            const heroGpu = document.getElementById('hero-gpu-badge');
            const hwName = document.getElementById('hardware-gpu-name');
            const hwVram = document.getElementById('hardware-gpu-vram');
            const hwCuda = document.getElementById('hardware-cuda-ver');
            const hwLora = document.getElementById('hardware-lora-size');
            const hwDot = document.getElementById('hardware-probe-dot');
            if (heroGpu) heroGpu.textContent = gpu.name || 'No NVIDIA GPU Detected';
            if (hwName) hwName.textContent = gpu.name || 'Unavailable (CPU / No GPU Detected)';
            if (hwVram) hwVram.textContent = gpu.vram ? `VRAM: ${gpu.vram}` : 'VRAM: --';
            if (hwCuda) hwCuda.textContent = gpu.cuda_version || 'Not Detected';
            if (hwDot) hwDot.className = 'w-2.5 h-2.5 rounded-full ' + (gpu.name ? 'bg-[#0F6B58]' : 'bg-[#B45309]');
            if (hwLora) {
                hwLora.textContent = data.lora_weights_ready && data.lora_size_mb ? `${data.lora_size_mb} MB` : 'Not Found';
            }

            const hwCtx = document.getElementById('hardware-ctx-label');
            if (hwCtx) {
                const hp = data.hyperparameters || {};
                hwCtx.textContent = data.ollama_online
                    ? `${String(data.provider || 'ollama').toUpperCase()} active on localhost:11434`
                    : (hp.base_model ? `Model: ${hp.base_model}` : 'Local daemon unavailable');
            }

            const dsCount = Number(data.dataset_examples || 0);
            const dsEl = document.getElementById('kpi-dataset');
            const dsSubEl = document.getElementById('kpi-dataset-sub');
            if (dsEl) dsEl.textContent = dsCount > 0 ? dsCount.toLocaleString() : '0';
            if (dsSubEl) dsSubEl.textContent = dsCount > 0 ? 'Examples in local JSONL corpus' : 'No local JSONL corpus on disk';

            const kpiLoss = document.getElementById('kpi-loss');
            const kpiSteps = document.getElementById('kpi-steps');
            const hp = data.hyperparameters || {};
            if (kpiLoss) {
                if (hp.final_loss !== null && hp.final_loss !== undefined) {
                    kpiLoss.textContent = Number(hp.final_loss).toFixed(4);
                } else {
                    kpiLoss.textContent = data.lora_weights_ready ? 'Adapter Ready' : 'Not Trained';
                }
            }
            if (kpiSteps) {
                kpiSteps.textContent = data.lora_weights_ready && data.lora_size_mb
                    ? `${data.lora_size_mb} MB LoRA Weights`
                    : 'No LoRA weights found on disk';
            }

            const badgeLora = document.getElementById('badge-lora-status');
            if (badgeLora) {
                badgeLora.textContent = data.lora_weights_ready ? 'Weights on Disk' : 'Trainer Required';
            }
        })
        .catch(err => console.error('Telemetry status error:', err));
}

// Poll terminal logs
function pollLogs() {
    return fetch('api/ai_train_api.php?action=get_logs')
        .then(res => res.json())
        .then(data => {
            if (data.logs) {
                const term = document.getElementById('terminal-window');
                term.textContent = data.logs;
                term.scrollTop = term.scrollHeight;
            }
        })
        .catch(err => console.error('Error fetching logs:', err));
}

// Trigger fresh dataset synthesis
function generateDataset() {
    const btn = document.getElementById('btn-gen-dataset');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-arrows-rotate text-[#A7DFD2]"></i> <span>Synthesizing...</span>';
    btn.disabled = true;

    fetch('api/ai_train_api.php?action=generate_dataset')
        .then(res => res.json())
        .then(data => {
            pollLogs();
            fetchTelemetryStatus();
            showToast('Dataset Updated', data.message || 'Hospital training dataset generated successfully.', 'success');
        })
        .catch(err => showToast('Error', 'Failed to generate dataset: ' + err, 'error'))
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
}

// Trigger real local training run when trainer script is installed
function startTrainingRun() {
    switchLabTab('training');

    const btn = document.getElementById('btn-start-train');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-rotate fa-spin text-[#F2C9BE]"></i> <span>Checking Runner...</span>';
    btn.disabled = true;

    const term = document.getElementById('terminal-window');
    term.innerHTML = '<div class="text-[#F2C9BE] font-bold">[PROBE] Checking local LoRA training runner availability...</div>';

    fetch('api/ai_train_api.php?action=start_training', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('Training Started', data.message || 'Training started in background.', 'success');
                term.innerHTML += `<div class="text-[#A7DFD2]">[STARTED] ${escapeHtml(data.message || 'Dispatched')}</div>`;
                pollLogs();
            } else {
                const msg = data.message || data.error || 'Training pipeline is unavailable on this workstation.';
                showToast('Trainer Unavailable', msg, 'warning');
                term.innerHTML += `<div class="text-[#FCD34D]">[UNAVAILABLE] ${escapeHtml(msg)}</div>`;
            }
            fetchTelemetryStatus();
        })
        .catch(err => {
            showToast('Training Error', String(err), 'error');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
}

// Playground interaction
function setTestPrompt(text) {
    document.getElementById('playground-prompt').value = text;
}

function clearPlayground() {
    document.getElementById('playground-prompt').value = '';
    document.getElementById('playground-output').innerHTML = '<span class="text-[#5C6470] italic">Select one of the quick presets above or type a question to test how your local AI responds.</span>';
    document.getElementById('playground-latency').innerHTML = 'Latency: <strong class="text-[#182026]">Ready</strong>';
}

function formatPlaygroundMarkdown(text) {
    if (!text) return '';
    const normalizeEsc = (s) => String(s || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    const escAttr = (s) => normalizeEsc(s).replace(/"/g, '&quot;');
    const safeUrl = (u) => {
        const trimmed = String(u || '').trim();
        if (/^(javascript|data|vbscript):/i.test(trimmed)) return '#';
        return escAttr(trimmed);
    };
    const inlineFmt = (raw) => {
        let s = String(raw || '');
        const tokens = [];
        const hold = (html) => {
            const key = '%%MDTOK_' + tokens.length + '%%';
            tokens.push(html);
            return key;
        };
        s = s.replace(/`([^`]+)`/g, (_, code) => hold('<code class="bg-[#FCEEE9] text-[#A8432A] px-1.5 py-0.5 rounded cp-mono text-[11px] border border-[#F2C9BE]">' + normalizeEsc(code) + '</code>'));
        s = s.replace(/!\[([^\]]*)\]\(([^)]+)\)/g, (_, alt, url) => hold('<div class="my-2"><a href="' + safeUrl(url) + '" target="_blank" class="inline-block rounded-xl overflow-hidden border border-[#E2D9CC] hover:opacity-95 transition"><img src="' + safeUrl(url) + '" alt="' + escAttr(alt) + '" class="max-h-48 max-w-full rounded-xl object-cover"></a></div>'));
        s = s.replace(/\[([^\]]+)\]\(([^)]+)\)/g, (_, label, url) => hold('<a href="' + safeUrl(url) + '" target="_blank" class="inline-flex items-center gap-1 text-[#A8432A] hover:text-[#8F3721] font-bold underline bg-[#FCEEE9] hover:bg-[#F9DDD4] px-2 py-0.5 rounded-lg border border-[#F2C9BE] transition text-xs my-0.5"><i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> ' + normalizeEsc(label) + '</a>'));
        s = normalizeEsc(s);
        s = s.replace(/\*\*([\s\S]+?)\*\*/g, '<strong>$1</strong>');
        s = s.replace(/\*([^*\n]+?)\*/g, '<em>$1</em>');
        tokens.forEach((html, idx) => { s = s.split('%%MDTOK_' + idx + '%%').join(html); });
        return s;
    };
    const splitPipeRow = (line) => {
        let row = line.trim();
        if (row.startsWith('|')) row = row.slice(1);
        if (row.endsWith('|')) row = row.slice(0, -1);
        return row.split('|').map(c => c.trim());
    };
    let clean = String(text || '').replace(/\r\n?/g, '\n');
    clean = clean.replace(/^>\s*(?:💡\s*)?(?:\*\*)?Direct Answer:(?:\*\*)?\s*/gmi, '');
    clean = clean.replace(/^(?:💡\s*)?(?:\*\*)?Direct Answer:(?:\*\*)?\s*/gmi, '');
    const lines = clean.split('\n');
    const out = [];
    let i = 0;
    while (i < lines.length) {
        const line = lines[i];
        const trimmed = line.trim();
        if (trimmed.startsWith('```')) {
            const lang = trimmed.slice(3).trim();
            const codeLines = [];
            i++;
            while (i < lines.length && !lines[i].trim().startsWith('```')) {
                codeLines.push(lines[i]);
                i++;
            }
            if (i < lines.length) i++;
            const langBadge = lang ? '<div class="text-[10px] uppercase tracking-wider text-[#CBBFA9] font-bold mb-1">' + normalizeEsc(lang) + '</div>' : '';
            out.push('<pre class="bg-[#182026] text-[#A7DFD2] p-3 rounded-xl text-xs overflow-x-auto my-2 cp-mono cp-num">' + langBadge + '<code>' + normalizeEsc(codeLines.join('\n')) + '</code></pre>');
            continue;
        }
        if (i + 1 < lines.length && trimmed.includes('|') && /^\s*\|?(?:\s*:?-{2,}:?\s*\|)+\s*:?-{2,}:?\s*\|?\s*$/.test(lines[i + 1])) {
            const headers = splitPipeRow(lines[i]);
            i += 2;
            const rows = [];
            while (i < lines.length && lines[i].trim().includes('|') && lines[i].trim() !== '') {
                rows.push(splitPipeRow(lines[i]));
                i++;
            }
            let tbl = '<div class="overflow-x-auto my-2 rounded-xl border border-[#E2D9CC] bg-white"><table class="w-full text-[11px] text-left border-collapse">';
            tbl += '<thead class="bg-[#FAF7F2] text-[#182026] font-extrabold border-b border-[#E2D9CC]"><tr>';
            headers.forEach(h => { tbl += '<th class="px-2.5 py-1.5 whitespace-nowrap">' + inlineFmt(h) + '</th>'; });
            tbl += '</tr></thead><tbody class="divide-y divide-[#F2ECE1] text-[#182026]">';
            rows.forEach((r, rIdx) => {
                tbl += '<tr class="' + (rIdx % 2 === 1 ? 'bg-[#FAF7F2]/60' : 'bg-white') + '">';
                for (let c = 0; c < headers.length; c++) {
                    tbl += '<td class="px-2.5 py-1.5 align-top">' + inlineFmt(r[c] !== undefined ? r[c] : '') + '</td>';
                }
                tbl += '</tr>';
            });
            tbl += '</tbody></table></div>';
            out.push(tbl);
            continue;
        }
        const hMatch = line.match(/^(#{1,4})\s+(.+)$/);
        if (hMatch) {
            const lvl = hMatch[1].length;
            const cls = lvl === 1 ? 'text-sm font-extrabold text-[#182026] mt-2.5 mb-1 pb-1 border-b border-[#E2D9CC]'
                      : lvl === 2 ? 'text-[13px] font-extrabold text-[#A8432A] mt-2 mb-1'
                      : 'text-xs font-bold text-[#182026] mt-1.5 mb-0.5';
            out.push('<div class="' + cls + '">' + inlineFmt(hMatch[2]) + '</div>');
            i++;
            continue;
        }
        if (/^\s*([-*_]){3,}\s*$/.test(line)) {
            out.push('<hr class="my-2 border-[#E2D9CC]">');
            i++;
            continue;
        }
        const bqMatch = line.match(/^>\s*(.*)$/);
        if (bqMatch) {
            out.push('<div class="bhooma-callout my-1.5 p-2.5 bg-[#FCEEE9] border-l-4 border-[#A8432A] rounded-r-xl text-[#182026] text-xs font-semibold">' + inlineFmt(bqMatch[1]) + '</div>');
            i++;
            continue;
        }
        const ulMatch = line.match(/^\s*[•\-\*]\s+(.+)$/);
        if (ulMatch) {
            out.push('<div class="flex items-start gap-1.5 my-0.5 text-xs text-[#4B5563] leading-relaxed"><span class="text-[#A8432A] font-bold shrink-0">&bull;</span><span>' + inlineFmt(ulMatch[1]) + '</span></div>');
            i++;
            continue;
        }
        const olMatch = line.match(/^\s*(\d+)\.\s+(.+)$/);
        if (olMatch) {
            out.push('<div class="flex items-start gap-1.5 my-0.5 text-xs text-[#4B5563] leading-relaxed"><span class="text-[#A8432A] font-extrabold cp-num shrink-0 min-w-[16px]">' + olMatch[1] + '.</span><span>' + inlineFmt(olMatch[2]) + '</span></div>');
            i++;
            continue;
        }
        if (trimmed === '') {
            if (out.length > 0 && !out[out.length - 1].includes('h-1.5')) {
                out.push('<div class="h-1.5"></div>');
            }
            i++;
            continue;
        }
        out.push('<div class="my-0.5 leading-relaxed">' + inlineFmt(line) + '</div>');
        i++;
    }
    return out.join('');
}

function renderPlaygroundResultsTable(results) {
    if (!Array.isArray(results) || results.length === 0) return '';
    const cols = Object.keys(results[0]).slice(0, 10);
    const preview = results.slice(0, 25);

    let desktopTbl = `<div class="hidden md:block overflow-x-auto max-h-72"><table class="w-full text-[11px] text-left border-collapse">
        <thead class="bg-[#FAF7F2] text-[#5C6470] font-bold border-b border-[#E2D9CC] sticky top-0"><tr>`;
    cols.forEach(c => { desktopTbl += `<th class="px-2.5 py-1.5 whitespace-nowrap">${escapeHtml(String(c))}</th>`; });
    desktopTbl += `</tr></thead><tbody class="divide-y divide-[#F2ECE1]">`;
    preview.forEach((row, idx) => {
        desktopTbl += `<tr class="${idx % 2 === 1 ? 'bg-[#FAF7F2]/60' : 'bg-white'}">`;
        cols.forEach(c => {
            const rawVal = row[c] === null || row[c] === undefined ? '-' : String(row[c]);
            const isNum = /^-?\d+(\.\d+)?$/.test(rawVal.trim());
            desktopTbl += `<td class="px-2.5 py-1.5 text-[#182026] max-w-[220px] truncate ${isNum ? 'cp-num cp-mono' : ''}">${escapeHtml(rawVal)}</td>`;
        });
        desktopTbl += `</tr>`;
    });
    desktopTbl += `</tbody></table></div>`;

    let mobileCards = `<div class="md:hidden p-2.5 space-y-2 max-h-72 overflow-y-auto">`;
    preview.forEach((row) => {
        mobileCards += `<div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-1 text-[11px]">`;
        cols.slice(0, 6).forEach(c => {
            const rawVal = row[c] === null || row[c] === undefined ? '-' : String(row[c]);
            mobileCards += `<div class="flex items-center justify-between gap-2"><span class="font-bold text-[#5C6470]">${escapeHtml(String(c))}</span><span class="font-semibold text-[#182026] truncate cp-num">${escapeHtml(rawVal)}</span></div>`;
        });
        mobileCards += `</div>`;
    });
    mobileCards += `</div>`;

    return `<div class="mt-3 rounded-xl border border-[#E2D9CC] bg-white overflow-hidden">
        <div class="px-3 py-2 bg-[#FAF7F2] border-b border-[#E2D9CC] flex items-center justify-between text-[11px] font-bold text-[#182026]">
            <span><i class="fa-solid fa-table text-[#A8432A] mr-1.5"></i>Live MySQL Rows Returned</span>
            <span class="bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] px-2 py-0.5 rounded-full cp-num">${results.length} record${results.length === 1 ? '' : 's'}</span>
        </div>
        ${desktopTbl}
        ${mobileCards}
    </div>`;
}

function runPlaygroundPrompt() {
    const prompt = document.getElementById('playground-prompt').value.trim();
    if (!prompt) {
        showToast('Input Required', 'Please enter a test prompt or select a preset.', 'warning');
        return;
    }

    const btn = document.getElementById('btn-run-prompt');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-paper-plane text-xs"></i> <span>Querying...</span>';
    btn.disabled = true;

    const out = document.getElementById('playground-output');
    out.innerHTML = `
      <div class="space-y-2.5 py-2" aria-busy="true">
        <div class="text-xs font-bold text-[#A8432A]">Processing through unified BHOOMA Clinical + 29-Table AI Engine...</div>
        <div class="cp-skel h-4 w-3/4"></div>
        <div class="cp-skel h-3.5 w-full"></div>
        <div class="cp-skel h-3.5 w-5/6"></div>
      </div>
    `;

    const formData = new FormData();
    formData.append('prompt', prompt);

    fetch('api/ai_train_api.php?action=test_prompt', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        const modeTag = data.mode ? ` &bull; Mode: <span class="uppercase font-extrabold text-[#0F6B58]">${escapeHtml(data.mode)}</span>` : '';
        document.getElementById('playground-latency').innerHTML = `Latency: <strong class="text-[#A8432A] font-extrabold cp-num">${data.latency_ms ? data.latency_ms + ' ms' : '--'}</strong>${modeTag}`;

        let html = '';
        if (data.action_json) {
            html += `<div class="mb-2 p-2.5 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] font-bold text-xs"><i class="fa-solid fa-bolt mr-1"></i> Executable Action Plan Detected:</div><pre class="bg-[#182026] text-[#A7DFD2] p-3 rounded-xl text-xs cp-mono mb-2 overflow-x-auto">${escapeHtml(data.action_json)}</pre>`;
        }
        if (data.sql) {
            html += `<div class="mb-2 p-2.5 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] font-bold text-xs"><i class="fa-solid fa-database mr-1"></i> Verified MySQL Query:</div><pre class="bg-[#182026] text-[#F2C9BE] p-3 rounded-xl text-xs cp-mono mb-2 overflow-x-auto">${escapeHtml(data.sql)}</pre>`;
        }

        html += `<div class="text-xs sm:text-[13px] text-[#182026] space-y-1">${formatPlaygroundMarkdown(data.response || 'No response returned.')}</div>`;
        if (data.chart && Array.isArray(data.chart.labels) && data.chart.labels.length > 0) {
            const cid = 'pg-chart-' + Date.now();
            html += `<div class="mt-3 p-3 rounded-xl border border-[#E2D9CC] bg-white"><div class="text-xs font-extrabold text-[#182026] mb-2">${escapeHtml(data.chart.title || 'Hospital Analytics Chart')}</div><div class="h-56"><canvas id="${cid}"></canvas></div></div>`;
            setTimeout(() => {
                const cv = document.getElementById(cid);
                if (cv && typeof Chart !== 'undefined') {
                    new Chart(cv.getContext('2d'), {
                        type: data.chart.type || 'bar',
                        data: {
                            labels: data.chart.labels,
                            datasets: [{
                                label: data.chart.datasetLabel || 'Count',
                                data: data.chart.values || [],
                                backgroundColor: ['#A8432A', '#0F6B58', '#182026', '#B45309', '#4F46E5', '#0D9488'],
                                borderRadius: 6
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                }
            }, 30);
        }
        if (Array.isArray(data.results) && data.results.length > 0) {
            html += renderPlaygroundResultsTable(data.results);
        }
        out.innerHTML = html;
    })
    .catch(err => {
        out.innerHTML = `<span class="text-[#C81E1E] font-bold">Error: ${escapeHtml(String(err))}</span>`;
    })
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function clearConsoleView() {
    document.getElementById('terminal-window').textContent = '// Console view cleared. Standing by...';
}

function refreshAllTelemetry() {
    fetchTelemetryStatus();
    pollLogs();
    if (lossChart) {
        lossChart.destroy();
        initLossChart();
    }
    showToast('Refreshed', 'AI telemetry data updated', 'success');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

// -------------------------------------------------------------
// LIVE DATABASE TRAINING & SYNCHRONIZATION
// -------------------------------------------------------------
function trainAiOnLiveDb() {
    const btn = document.getElementById('btn-train-live-db');
    const heroBtn = document.getElementById('btn-hero-train-live');
    const btnText = document.getElementById('btn-train-live-db-text');

    if (btn) {
        btn.disabled = true;
        if (btnText) btnText.textContent = 'Scanning MySQL & Training AI...';
    }
    if (heroBtn) {
        heroBtn.disabled = true;
        heroBtn.innerHTML = '<i class="fa-solid fa-database"></i> <span>Syncing DB...</span>';
    }

    showToast('Database Training Started', 'Scanning hospital tables and compiling live ChatML training pairs...', 'info');

    fetch('api/ai_train_api.php?action=train_live_db')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const s = data.synced || {};
                const summary = `Synced: ${s.patients || 0} Patients, ${s.doctors || 0} Doctors, ${s.beds || 0} Beds, ${s.appointments || 0} Appointments, ${s.patient_files || 0} Files (${s.training_pairs || 0} pairs).`;
                showToast('AI Model Synchronized!', summary, 'success');
                loadLiveDbCards(data.synced);
                const badge = document.getElementById('live-db-badge-text');
                if (badge) badge.textContent = 'Synced (Just now)';
                pollLogs();
                fetchTelemetryStatus();
            } else {
                showToast('Sync Warning', data.error || 'Failed to sync database', 'warning');
            }
        })
        .catch(err => {
            showToast('Training Error', 'Could not complete live database training', 'error');
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                if (btnText) btnText.textContent = 'Train AI on Current Database Records';
            }
            if (heroBtn) {
                heroBtn.disabled = false;
                heroBtn.innerHTML = '<i class="fa-solid fa-database"></i> <span>Train on Live DB</span>';
            }
        });
}

function loadLiveDbCards(stats) {
    const container = document.getElementById('live-db-stat-cards');
    if (!container) return;
    if (!stats) return;

    container.innerHTML = `
        <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2]">
            <span class="block text-xs font-extrabold text-[#0F6B58] cp-mono cp-num">${stats.patients || 0}</span>
            <span class="text-[10px] text-[#5C6470] font-semibold">Patients</span>
        </div>
        <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2]">
            <span class="block text-xs font-extrabold text-[#A8432A] cp-mono cp-num">${stats.doctors || 0}</span>
            <span class="text-[10px] text-[#5C6470] font-semibold">Doctors</span>
        </div>
        <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2]">
            <span class="block text-xs font-extrabold text-[#0F6B58] cp-mono cp-num">${stats.beds || 0}</span>
            <span class="text-[10px] text-[#5C6470] font-semibold">Beds</span>
        </div>
        <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2]">
            <span class="block text-xs font-extrabold text-[#182026] cp-mono cp-num">${stats.appointments || 0}</span>
            <span class="text-[10px] text-[#5C6470] font-semibold">Appts</span>
        </div>
        <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2]">
            <span class="block text-xs font-extrabold text-[#A8432A] cp-mono cp-num">${stats.patient_files || 0}</span>
            <span class="text-[10px] text-[#5C6470] font-semibold">Files/Images</span>
        </div>
        <div class="bg-white p-2.5 rounded-xl border border-[#A7DFD2]">
            <span class="block text-xs font-extrabold text-[#B45309] cp-mono cp-num">${stats.training_pairs || 0}</span>
            <span class="text-[10px] text-[#5C6470] font-semibold">Pairs</span>
        </div>
    `;
}

function checkLiveDbStatus() {
    return fetch('api/ai_train_api.php?action=live_db_status')
        .then(res => res.json())
        .then(res => {
            if (res.success && res.cached && res.data && res.data.counts) {
                loadLiveDbCards(res.data.counts);
                const badge = document.getElementById('live-db-badge-text');
                if (badge && res.data.last_trained_at) {
                    badge.textContent = `Synced: ${res.data.last_trained_at.split(' ')[1] || 'Active'}`;
                }
            } else {
                loadLiveDbCards({ patients: 0, doctors: 0, beds: 0, appointments: 0, patient_files: 0, training_pairs: 0 });
            }
        })
        .catch(err => console.log('Live DB status check:', err));
}
</script>

<?php include 'includes/footer.php'; ?>
