<?php
// ai_logs.php - Hospital AI Chat Studio, Live Conversations & Action Audit
require_once 'auth.php';
require_once 'db.php';
@require_once __DIR__ . '/ai/config.php';
include 'includes/header.php';

$hospitalId = (int)($_SESSION['hospital_id'] ?? 1);
$hospitalName = $_SESSION['hospital_name'] ?? 'BHOOMA Medicare Hospital';
$userRole = $_SESSION['staff_role'] ?? 'Admin';
$currentUsername = $_SESSION['username'] ?? 'Admin';
$systemMode = getSystemMode($conn);
$isAiEnabled = isAiModeEnabled($conn);
$studioAiCfg = function_exists('loadAiConfig') ? loadAiConfig($conn, $hospitalId) : ['provider' => 'ollama', 'default_model' => 'hms-ai:latest'];
$studioModelName = $studioAiCfg['default_model'] ?? 'hms-ai:latest';
$studioProviderLabel = ($studioAiCfg['provider'] ?? 'ollama') === 'openai_api' ? '70B API' : (($studioAiCfg['provider'] ?? 'ollama') === 'airllm' ? 'AirLLM 70B' : 'Live Ollama');

// -------------------------------------------------------------
// 1. Executive Analytics & KPIs
// -------------------------------------------------------------
$resConv = $conn->query("SELECT COUNT(*) as total_conv, SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_conv FROM ai_conversations WHERE hospital_id = $hospitalId");
$rowConv = $resConv ? $resConv->fetch_assoc() : ['total_conv' => 0, 'today_conv' => 0];
$totalConversations = (int)($rowConv['total_conv'] ?? 0);
$todayConversations = (int)($rowConv['today_conv'] ?? 0);

$resMsg = $conn->query("SELECT COUNT(*) as total_msg FROM ai_chat_messages m JOIN ai_conversations c ON m.conversation_id = c.id WHERE c.hospital_id = $hospitalId");
$totalMessages = $resMsg ? (int)($resMsg->fetch_assoc()['total_msg'] ?? 0) : 0;

$resActs = $conn->query("SELECT COUNT(*) as total_acts, SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as success_acts FROM ai_action_log WHERE hospital_id = $hospitalId");
$rowActs = $resActs ? $resActs->fetch_assoc() : ['total_acts' => 0, 'success_acts' => 0];
$totalActions = (int)($rowActs['total_acts'] ?? 0);
$successActions = (int)($rowActs['success_acts'] ?? 0);
$actionSuccessRate = $totalActions > 0 ? round(($successActions / $totalActions) * 100, 1) : null;

// -------------------------------------------------------------
// 2. Fetch Initial Conversations (for zero-latency initial load)
// -------------------------------------------------------------
$convQuery = "
    SELECT c.id, c.title, c.created_at, c.updated_at, c.user_id, c.user_role,
           COUNT(m.id) as message_count,
           (SELECT content FROM ai_chat_messages WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) as latest_snippet
    FROM ai_conversations c
    LEFT JOIN ai_chat_messages m ON c.id = m.conversation_id
    WHERE c.hospital_id = $hospitalId
    GROUP BY c.id
    ORDER BY c.updated_at DESC, c.id DESC
    LIMIT 50
";
$initialConversations = [];
if ($res = $conn->query($convQuery)) {
    while ($r = $res->fetch_assoc()) {
        $initialConversations[] = $r;
    }
}

// -------------------------------------------------------------
// 3. Fetch Action Audit Logs
// -------------------------------------------------------------
$auditLogs = [];
$auditQuery = "SELECT * FROM ai_action_log WHERE hospital_id = $hospitalId ORDER BY created_at DESC LIMIT 100";
if ($res = $conn->query($auditQuery)) {
    while ($r = $res->fetch_assoc()) {
        $auditLogs[] = $r;
    }
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<div class="space-y-4 sm:space-y-5 font-sans pb-10">

  <!-- ================= TOP CONTROLS & MODE TOGGLE ================= -->
  <section data-cp-enter class="cp-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
    <div class="flex items-center gap-3 min-w-0">
      <div class="w-11 h-11 rounded-xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-heart-pulse"></i>
      </div>
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="text-base sm:text-xl font-extrabold text-[#182026] leading-tight">
            Hospital AI Assistant Studio
          </h1>
          <span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] hidden sm:inline-flex">
            <span class="w-1.5 h-1.5 rounded-full bg-[#0F6B58] shrink-0"></span>
            <span id="studio-provider-badge"><?php echo htmlspecialchars($studioProviderLabel); ?></span>
          </span>
        </div>
        <p class="text-xs text-[#4B5563] font-medium mt-0.5">Ask clinical or operational questions, replay saved threads, and inspect database action logs.</p>
      </div>
    </div>

    <!-- Mode Switcher -->
    <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto shrink-0">
      <div class="bg-[#FAF7F2] p-1 rounded-xl flex items-center gap-1 border border-[#E2D9CC] text-xs font-bold">
        <button type="button" id="btn-mode-chat" onclick="setDashboardMode('chat')" class="min-h-[40px] px-3.5 py-1.5 rounded-lg bg-[#182026] text-white transition flex items-center gap-1.5 font-extrabold cursor-pointer">
          <i class="fa-solid fa-message text-[#F2C9BE]"></i>
          <span>AI Chat</span>
        </button>
        <button type="button" id="btn-mode-audit" onclick="setDashboardMode('audit')" class="min-h-[40px] px-3.5 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] hover:bg-white/70 transition flex items-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-clipboard-list text-[#A8432A]"></i>
          <span class="cp-num">Action Logs (<?php echo count($auditLogs); ?>)</span>
        </button>
      </div>

      <button type="button" onclick="startNewChat()" class="cp-btn cp-btn-primary !min-h-[44px] !text-xs">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>New Chat</span>
      </button>
    </div>
  </section>

  <!-- ================= MODE 1: AI CHAT STUDIO & HISTORY ================= -->
  <div id="section-chat-mode" class="cp-card p-0 overflow-hidden flex flex-col md:flex-row h-[78vh] min-h-[550px] relative">

    <!-- Mobile Backdrop for Sidebar Drawer -->
    <div id="sidebar-mobile-backdrop" onclick="toggleMobileHistory(false)" class="hidden fixed inset-0 bg-[#182026]/55 z-30 md:hidden transition-opacity"></div>

    <!-- Left Sidebar: Chat History (Drawer on mobile, stationary sidebar on desktop) -->
    <aside id="chat-sidebar" class="fixed md:static inset-y-0 left-0 z-40 w-4/5 sm:w-80 md:w-80 lg:w-88 border-r border-[#E2D9CC] bg-white md:bg-[#FAF7F2] flex flex-col shrink-0 h-full shadow-2xl md:shadow-none transition-transform duration-200 ease-out -translate-x-full md:translate-x-0">
      <!-- Sidebar Header -->
      <div class="p-3.5 border-b border-[#E2D9CC] space-y-2.5 bg-white shrink-0">
        <div class="flex items-center justify-between md:hidden pb-1">
          <span class="text-xs font-extrabold text-[#182026] flex items-center gap-1.5">
            <i class="fa-solid fa-clock-rotate-left text-[#A8432A]"></i> Past Chats
          </span>
          <button type="button" onclick="toggleMobileHistory(false)" aria-label="Close History Drawer" class="w-9 h-9 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-xs cursor-pointer">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>

        <button type="button" onclick="startNewChat(); toggleMobileHistory(false);" class="cp-btn cp-btn-primary w-full !min-h-[44px] !text-xs">
          <i class="fa-solid fa-plus text-xs"></i>
          <span>New Chat Session</span>
        </button>

        <!-- Search Input -->
        <div class="relative">
          <i class="fa-solid fa-magnifying-glass text-[#5C6470] text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input
            type="text"
            id="history-search-input"
            oninput="filterHistoryList()"
            placeholder="Search past conversations..."
            class="cp-input !min-h-[40px] !pl-8 !pr-3 !py-2 !text-xs">
        </div>
      </div>

      <!-- History Sessions List -->
      <div class="flex-1 overflow-y-auto p-2 space-y-1 custom-scrollbar" id="history-sessions-container">
        <?php if (empty($initialConversations)): ?>
          <div class="text-center py-12 px-4 text-[#5C6470]">
            <i class="fa-regular fa-comments text-3xl mb-2 text-[#CBBFA9]"></i>
            <p class="text-xs font-bold text-[#182026]">No chat history yet</p>
            <p class="text-[11px] text-[#5C6470] mt-0.5">Start your first AI conversation using the button above.</p>
          </div>
        <?php else: foreach ($initialConversations as $conv):
          $displayTitle = !empty($conv['title']) ? $conv['title'] : 'Conversation #' . $conv['id'];
          $msgCount = (int)($conv['message_count'] ?? 0);
          $timeStr = date('M d, h:i A', strtotime($conv['updated_at']));
        ?>
          <div
            onclick="loadConversation(<?php echo $conv['id']; ?>); toggleMobileHistory(false);"
            data-conv-id="<?php echo $conv['id']; ?>"
            data-search-text="<?php echo strtolower(htmlspecialchars($displayTitle . ' ' . ($conv['latest_snippet'] ?? ''))); ?>"
            class="history-item group relative p-3 rounded-xl transition cursor-pointer border border-transparent hover:border-[#E2D9CC] hover:bg-white flex items-start justify-between gap-2">

            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2 mb-0.5">
                <i class="fa-regular fa-message text-[11px] text-[#5C6470] group-hover:text-[#A8432A]"></i>
                <h4 class="text-xs font-bold text-[#182026] truncate leading-snug history-item-title"><?php echo htmlspecialchars($displayTitle); ?></h4>
              </div>
              <div class="flex items-center gap-2 text-[10px] text-[#5C6470] font-semibold">
                <span class="cp-mono cp-num"><?php echo $timeStr; ?></span>
                <span>&bull;</span>
                <span class="cp-mono cp-num"><?php echo $msgCount; ?> msgs</span>
              </div>
            </div>

            <!-- Delete Button -->
            <button
              type="button"
              onclick="event.stopPropagation(); promptDeleteConversation(<?php echo $conv['id']; ?>)"
              class="opacity-100 md:opacity-0 md:group-hover:opacity-100 min-w-[32px] min-h-[32px] p-1.5 rounded-lg text-[#5C6470] hover:text-[#C81E1E] hover:bg-[#FEE2E2] transition text-xs shrink-0 flex items-center justify-center cursor-pointer"
              title="Delete conversation"
              aria-label="Delete conversation">
              <i class="fa-solid fa-trash text-[11px]"></i>
            </button>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <!-- Sidebar Footer -->
      <div class="p-3 border-t border-[#E2D9CC] bg-white flex items-center justify-between text-xs text-[#5C6470] shrink-0">
        <span class="text-[11px] font-bold cp-mono flex items-center gap-1.5 text-[#182026] min-w-0 truncate">
          <i class="fa-solid fa-microchip text-[#0F6B58] shrink-0"></i>
          <span id="studio-active-model" class="truncate"><?php echo htmlspecialchars($studioModelName); ?></span>
        </span>
        <button type="button" onclick="setDashboardMode('audit'); toggleMobileHistory(false);" class="text-[11px] font-extrabold text-[#A8432A] hover:underline cursor-pointer shrink-0">
          View Logs &rarr;
        </button>
      </div>
    </aside>

    <!-- Right Canvas: Active Conversation Chat Feed & Input -->
    <div class="flex-1 flex flex-col h-full bg-white min-w-0">

      <!-- Chat Canvas Header -->
      <div class="p-3.5 sm:px-5 border-b border-[#E2D9CC] flex items-center justify-between gap-2 bg-white shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
          <!-- Mobile History Toggle Button -->
          <button type="button" onclick="toggleMobileHistory(true)" class="md:hidden cp-btn cp-btn-secondary !min-h-[40px] !px-3 !py-1.5 !text-xs shrink-0" title="View past chats">
            <i class="fa-solid fa-bars text-xs text-[#A8432A]"></i>
            <span>History</span>
          </button>

          <div class="w-9 h-9 rounded-xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-xs font-extrabold shrink-0">
            <i class="fa-solid fa-heart-pulse"></i>
          </div>
          <div class="min-w-0">
            <h2 id="current-chat-title" class="font-extrabold text-[#182026] text-xs sm:text-sm truncate">New Conversation</h2>
            <span id="current-chat-status" class="text-[10px] font-bold text-[#0F6B58] flex items-center gap-1.5 cp-num">
              <span class="w-1.5 h-1.5 rounded-full bg-[#0F6B58] shrink-0"></span>
              <span>Online &bull; Ready</span>
            </span>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="exportCurrentTranscript()" class="cp-btn cp-btn-secondary !min-h-[40px] !px-3 !py-1.5 !text-xs" title="Export conversation as text">
            <i class="fa-solid fa-download text-xs text-[#A8432A]"></i>
            <span class="hidden sm:inline">Export</span>
          </button>
          <button type="button" onclick="startNewChat()" class="cp-btn cp-btn-secondary !min-h-[40px] !px-3 !py-1.5 !text-xs">
            <i class="fa-solid fa-rotate-left text-xs text-[#182026]"></i>
            <span class="hidden sm:inline">Reset</span>
          </button>
        </div>
      </div>

      <!-- Messages Thread Area -->
      <div id="chat-messages-thread" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 custom-scrollbar bg-[#FAF7F2]/60">

        <!-- Welcome Screen (Shown when starting new chat) -->
        <div id="chat-welcome-screen" class="max-w-xl mx-auto py-8 sm:py-12 text-center space-y-4">
          <div class="w-16 h-16 rounded-2xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-2xl font-bold mx-auto">
            <i class="fa-solid fa-heart-pulse text-2xl"></i>
          </div>
          <div>
            <h3 class="text-lg sm:text-xl font-extrabold text-[#182026]">How can I assist you today?</h3>
            <p class="text-xs text-[#4B5563] mt-1 max-w-md mx-auto font-medium">
              Ask about admitted patients, check bed availability, look up doctors, or inspect clinic schedules.
            </p>
          </div>

          <!-- Suggested Starter Prompts -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-left pt-2">
            <button type="button" onclick="sendStarterPrompt('Find all male patients with blood group A+')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center shrink-0"><i class="fa-solid fa-droplet"></i></span>
              <span class="truncate">Find male patients with A+ blood</span>
            </button>
            <button type="button" onclick="sendStarterPrompt('Which beds are currently available in hospital?')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] flex items-center justify-center shrink-0"><i class="fa-solid fa-bed"></i></span>
              <span class="truncate">Check available beds &amp; rooms</span>
            </button>
            <button type="button" onclick="sendStarterPrompt('Who is present today in staff attendance?')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] flex items-center justify-center shrink-0"><i class="fa-solid fa-users"></i></span>
              <span class="truncate">Who is present in staff today?</span>
            </button>
            <button type="button" onclick="sendStarterPrompt('Show today appointments and tokens')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#FEF3C7] text-[#B45309] border border-[#FCD34D] flex items-center justify-center shrink-0"><i class="fa-solid fa-calendar-check"></i></span>
              <span class="truncate">Today's appointments &amp; tokens</span>
            </button>
          </div>
        </div>

        <!-- Chat messages injected dynamically -->
      </div>

      <!-- Quick Suggestion Pills Bar (Above Input) -->
      <div id="quick-suggestions-bar" class="px-4 py-2 border-t border-[#E2D9CC] bg-white flex items-center gap-2 overflow-x-auto no-scrollbar shrink-0">
        <span class="text-[10px] font-extrabold text-[#5C6470] uppercase tracking-wider shrink-0">Suggestions:</span>
        <div id="suggestions-chips-container" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
          <button type="button" onclick="sendStarterPrompt('Show today appointments')" class="shrink-0 min-h-[32px] px-3 py-1 rounded-full text-[11px] font-bold bg-[#FAF7F2] hover:bg-[#FCEEE9] text-[#182026] hover:text-[#A8432A] border border-[#E2D9CC] hover:border-[#F2C9BE] transition cursor-pointer">
            Today's Appointments
          </button>
          <button type="button" onclick="sendStarterPrompt('How many patients are admitted?')" class="shrink-0 min-h-[32px] px-3 py-1 rounded-full text-[11px] font-bold bg-[#FAF7F2] hover:bg-[#FCEEE9] text-[#182026] hover:text-[#A8432A] border border-[#E2D9CC] hover:border-[#F2C9BE] transition cursor-pointer">
            Admitted Patients
          </button>
          <button type="button" onclick="sendStarterPrompt('Show available beds by ward')" class="shrink-0 min-h-[32px] px-3 py-1 rounded-full text-[11px] font-bold bg-[#FAF7F2] hover:bg-[#E7F5F1] text-[#182026] hover:text-[#0F6B58] border border-[#E2D9CC] hover:border-[#A7DFD2] transition cursor-pointer">
            Beds by Ward
          </button>
          <button type="button" onclick="sendStarterPrompt('Who is present today in staff?')" class="shrink-0 min-h-[32px] px-3 py-1 rounded-full text-[11px] font-bold bg-[#FAF7F2] hover:bg-[#FCEEE9] text-[#182026] hover:text-[#A8432A] border border-[#E2D9CC] hover:border-[#F2C9BE] transition cursor-pointer">
            Staff On Duty
          </button>
        </div>
      </div>

      <!-- Chat Input Bar -->
      <div class="p-3 sm:p-4 border-t border-[#E2D9CC] bg-white shrink-0">
        <form id="chat-input-form" onsubmit="handleChatSubmit(event)" class="relative flex items-center gap-2">
          <label for="chat-user-input" class="sr-only">Ask Hospital AI</label>
          <textarea
            id="chat-user-input"
            rows="1"
            onkeydown="handleInputKeydown(event)"
            oninput="autoResizeTextarea(this)"
            placeholder="Ask anything about patients, appointments, doctors..."
            style="overflow-y: hidden !important; resize: none !important; min-height: 44px !important;"
            class="cp-input !pr-14 !py-2.5 !text-xs sm:!text-sm font-semibold max-h-32"></textarea>

          <button
            type="submit"
            id="chat-send-btn"
            aria-label="Send prompt"
            class="cp-btn cp-btn-primary absolute right-1.5 top-1/2 -translate-y-1/2 !w-9 !h-9 !min-h-[36px] !p-0 rounded-xl">
            <i class="fa-solid fa-paper-plane text-xs"></i>
          </button>
        </form>
        <div class="flex items-center justify-between mt-1.5 px-1 text-[10px] text-[#5C6470] font-medium">
          <span>AI outputs natural answers &amp; verified database queries</span>
          <span class="hidden sm:inline cp-mono">Press Shift + Enter for new line</span>
        </div>
      </div>

    </div>
  </div>

  <!-- ================= MODE 2: ACTION AUDIT LOGS ================= -->
  <div id="section-audit-mode" class="hidden space-y-4 sm:space-y-5">
    <!-- KPI Row (Terracotta, Charcoal, Pine) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="cp-card cp-card-interactive p-4 sm:p-5">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#5C6470]">Total Conversations</span>
          <span class="w-7 h-7 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-xs"><i class="fa-solid fa-comments"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-[#182026] cp-num mt-1.5"><?php echo number_format($totalConversations); ?></div>
        <div class="text-[11px] text-[#0F6B58] font-bold mt-0.5 cp-num">+<?php echo $todayConversations; ?> today</div>
      </div>

      <div class="cp-card cp-card-interactive p-4 sm:p-5">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#5C6470]">Messages Sent</span>
          <span class="w-7 h-7 rounded-lg bg-[#182026] text-white flex items-center justify-center text-xs"><i class="fa-solid fa-paper-plane"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-[#182026] cp-num mt-1.5"><?php echo number_format($totalMessages); ?></div>
        <div class="text-[11px] text-[#5C6470] font-semibold mt-0.5">Two-way clinical dialogues</div>
      </div>

      <div class="cp-card cp-card-interactive p-4 sm:p-5">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#5C6470]">Action Success Rate</span>
          <span class="w-7 h-7 rounded-lg bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-xs"><i class="fa-solid fa-circle-check"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-[#0F6B58] cp-num mt-1.5"><?php echo $actionSuccessRate !== null ? ($actionSuccessRate . '%') : '--'; ?></div>
        <div class="text-[11px] text-[#4B5563] font-semibold mt-0.5 cp-num"><?php echo $successActions; ?> of <?php echo $totalActions; ?> executed</div>
      </div>

      <div class="cp-card cp-card-interactive p-4 sm:p-5">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#5C6470]">Audit Trail</span>
          <span class="w-7 h-7 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-xs"><i class="fa-solid fa-clipboard-check"></i></span>
        </div>
        <div class="text-2xl font-extrabold text-[#A8432A] cp-num mt-1.5"><?php echo count($auditLogs); ?></div>
        <div class="text-[11px] text-[#5C6470] font-semibold mt-0.5">Recorded operations</div>
      </div>
    </div>

    <!-- Audit Logs Container -->
    <div class="cp-card overflow-hidden">
      <div class="p-4 sm:px-5 border-b border-[#E2D9CC] flex items-center justify-between gap-3 flex-wrap">
        <div>
          <h2 class="font-extrabold text-sm sm:text-base text-[#182026]">Database Action Audit Trail</h2>
          <p class="text-[11px] text-[#5C6470] font-medium">Chronological SQL operations executed or verified by the AI Assistant</p>
        </div>
        <button type="button" onclick="exportAuditLogCSV()" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
          <i class="fa-solid fa-file-csv text-[#0F6B58]"></i>
          <span>Export CSV</span>
        </button>
      </div>

      <!-- Desktop Table View (>= 768px) -->
      <div class="hidden md:block overflow-x-auto custom-scrollbar">
        <table class="w-full text-left text-xs whitespace-nowrap">
          <thead class="bg-[#FAF7F2] text-[#5C6470] uppercase font-bold tracking-wider text-[11px] border-b border-[#E2D9CC]">
            <tr>
              <th class="py-3 px-4">Timestamp</th>
              <th class="py-3 px-4">Operator</th>
              <th class="py-3 px-4">Action</th>
              <th class="py-3 px-4">Target Table</th>
              <th class="py-3 px-4 text-right">Rows</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4">IP Address</th>
              <th class="py-3 px-4 text-right">SQL Inspection</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#F2ECE1] font-medium">
            <?php if (empty($auditLogs)): ?>
              <tr><td colspan="8" class="py-8 text-center text-[#5C6470]">No operational audit records found.</td></tr>
            <?php else: foreach ($auditLogs as $a): ?>
              <tr class="hover:bg-[#FAF7F2] transition">
                <td class="py-3 px-4 text-[#4B5563] cp-mono cp-num"><?php echo date('M d, Y h:i A', strtotime($a['created_at'])); ?></td>
                <td class="py-3 px-4 font-bold text-[#182026]"><?php echo htmlspecialchars($a['user_id']); ?></td>
                <td class="py-3 px-4">
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
                    <?php echo htmlspecialchars($a['action_type']); ?>
                  </span>
                </td>
                <td class="py-3 px-4 cp-mono font-bold text-[#182026]"><?php echo htmlspecialchars($a['target_table']); ?></td>
                <td class="py-3 px-4 font-extrabold text-[#182026] cp-mono cp-num text-right"><?php echo (int)$a['rows_affected']; ?></td>
                <td class="py-3 px-4">
                  <?php if ($a['success']): ?>
                    <span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Executed</span>
                  <?php else: ?>
                    <span class="cp-pill text-[10px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]">Failed</span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-4 cp-mono cp-num text-[11px] text-[#5C6470]"><?php echo htmlspecialchars($a['ip_address'] ?? '127.0.0.1'); ?></td>
                <td class="py-3 px-4 text-right">
                  <button type="button" data-sql="<?php echo htmlspecialchars($a['sql_executed'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" onclick="showSqlModal(this.dataset.sql)" class="min-h-[36px] px-2.5 py-1 text-[#182026] hover:text-[#A8432A] bg-[#FAF7F2] hover:bg-[#FCEEE9] border border-[#E2D9CC] hover:border-[#F2C9BE] rounded-lg text-xs font-bold transition cursor-pointer">
                    <i class="fa-solid fa-code mr-1"></i> View SQL
                  </button>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Single-Column Audit Cards (< 768px) -->
      <div class="md:hidden p-3 space-y-2.5">
        <?php if (empty($auditLogs)): ?>
          <div class="py-8 text-center text-xs text-[#5C6470] bg-[#FAF7F2] rounded-xl border border-[#E2D9CC]">
            No operational audit records found.
          </div>
        <?php else: foreach ($auditLogs as $a): ?>
          <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]">
                <?php echo htmlspecialchars($a['action_type']); ?>
              </span>
              <?php if ($a['success']): ?>
                <span class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Executed</span>
              <?php else: ?>
                <span class="cp-pill text-[10px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]">Failed</span>
              <?php endif; ?>
            </div>

            <div class="flex items-center justify-between gap-2">
              <div class="min-w-0">
                <div class="text-xs font-extrabold text-[#182026] cp-mono truncate"><?php echo htmlspecialchars($a['target_table']); ?></div>
                <div class="text-[11px] text-[#4B5563] font-semibold">By <?php echo htmlspecialchars($a['user_id']); ?></div>
              </div>
              <div class="text-right shrink-0">
                <div class="text-xs font-extrabold text-[#182026] cp-num"><?php echo (int)$a['rows_affected']; ?> rows</div>
                <div class="text-[10px] text-[#5C6470] cp-mono cp-num"><?php echo htmlspecialchars($a['ip_address'] ?? '127.0.0.1'); ?></div>
              </div>
            </div>

            <div class="pt-2 border-t border-[#E2D9CC] flex items-center justify-between gap-2">
              <span class="text-[11px] text-[#5C6470] cp-mono cp-num"><?php echo date('M d, Y h:i A', strtotime($a['created_at'])); ?></span>
              <button type="button" data-sql="<?php echo htmlspecialchars($a['sql_executed'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" onclick="showSqlModal(this.dataset.sql)" class="cp-btn cp-btn-secondary !min-h-[44px] !py-1.5 !px-3.5 !text-xs">
                <i class="fa-solid fa-code text-[#A8432A]"></i>
                <span>View SQL</span>
              </button>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

</div>

<!-- SQL Inspection Modal -->
<div id="modal-sql" class="fixed inset-0 z-50 bg-[#182026]/60 flex items-center justify-center p-4 hidden" role="dialog" aria-modal="true" aria-labelledby="modal-sql-title">
  <div class="cp-card max-w-xl w-full p-5 bg-white shadow-2xl border border-[#E2D9CC] rounded-2xl flex flex-col overflow-hidden space-y-3">
    <div class="flex items-center justify-between pb-2.5 border-b border-[#E2D9CC]">
      <div id="modal-sql-title" class="font-extrabold text-xs uppercase tracking-wider text-[#182026] flex items-center gap-2">
        <i class="fa-solid fa-code text-[#A8432A]"></i>
        <span>Executed SQL Query</span>
      </div>
      <button type="button" onclick="closeSqlModal()" aria-label="Close SQL modal" class="w-9 h-9 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-[#182026] flex items-center justify-center cursor-pointer">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <div class="p-4 bg-[#182026] text-[#A7DFD2] rounded-xl overflow-x-auto text-xs cp-mono leading-relaxed max-h-80" id="modal-sql-content">
    </div>
    <div class="flex justify-end pt-2 border-t border-[#E2D9CC]">
      <button type="button" onclick="closeSqlModal()" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">Close</button>
    </div>
  </div>
</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
let currentMode = 'chat';
let activeConversationId = null;
let isGenerating = false;
let currentChatMessages = [];

document.addEventListener('DOMContentLoaded', () => {
    if (window.CarePulseMotion) {
        CarePulseMotion.staggerEnter('[data-cp-enter]', { y: 12, duration: 0.24, stagger: 0.04 });
    }

    const urlParams = new URLSearchParams(window.location.search);
    const convId = urlParams.get('id');
    if (convId) {
        loadConversation(parseInt(convId));
    }
});

// Switch Dashboard Mode (Live Chat vs Action Audit Logs)
function setDashboardMode(mode) {
    currentMode = mode;
    const btnChat = document.getElementById('btn-mode-chat');
    const btnAudit = document.getElementById('btn-mode-audit');
    const secChat = document.getElementById('section-chat-mode');
    const secAudit = document.getElementById('section-audit-mode');

    if (mode === 'chat') {
        btnChat.className = "min-h-[40px] px-3.5 py-1.5 rounded-lg bg-[#182026] text-white transition flex items-center gap-1.5 font-extrabold cursor-pointer";
        btnAudit.className = "min-h-[40px] px-3.5 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] hover:bg-white/70 transition flex items-center gap-1.5 cursor-pointer";
        secChat.classList.remove('hidden');
        secAudit.classList.add('hidden');
    } else {
        btnAudit.className = "min-h-[40px] px-3.5 py-1.5 rounded-lg bg-[#182026] text-white transition flex items-center gap-1.5 font-extrabold cursor-pointer";
        btnChat.className = "min-h-[40px] px-3.5 py-1.5 rounded-lg text-[#4B5563] hover:text-[#182026] hover:bg-white/70 transition flex items-center gap-1.5 cursor-pointer";
        secAudit.classList.remove('hidden');
        secChat.classList.add('hidden');
    }
}

// Start New Clean Chat
function startNewChat() {
    setDashboardMode('chat');
    activeConversationId = null;
    currentChatMessages = [];

    document.getElementById('current-chat-title').textContent = 'New Conversation';
    document.getElementById('current-chat-status').innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-[#0F6B58] shrink-0"></span><span>Online &bull; Ready</span>';

    const thread = document.getElementById('chat-messages-thread');
    thread.innerHTML = `
        <div id="chat-welcome-screen" class="max-w-xl mx-auto py-8 sm:py-12 text-center space-y-4">
          <div class="w-16 h-16 rounded-2xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-2xl font-bold mx-auto">
            <i class="fa-solid fa-heart-pulse text-2xl"></i>
          </div>
          <div>
            <h3 class="text-lg sm:text-xl font-extrabold text-[#182026]">How can I assist you today?</h3>
            <p class="text-xs text-[#4B5563] mt-1 max-w-md mx-auto font-medium">
              Ask about admitted patients, check bed availability, look up doctors, or inspect clinic schedules.
            </p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-left pt-2">
            <button type="button" onclick="sendStarterPrompt('Find all male patients with blood group A+')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] flex items-center justify-center shrink-0"><i class="fa-solid fa-droplet"></i></span>
              <span class="truncate">Find male patients with A+ blood</span>
            </button>
            <button type="button" onclick="sendStarterPrompt('Which beds are currently available in hospital?')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] flex items-center justify-center shrink-0"><i class="fa-solid fa-bed"></i></span>
              <span class="truncate">Check available beds &amp; rooms</span>
            </button>
            <button type="button" onclick="sendStarterPrompt('Who is present today in staff attendance?')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] flex items-center justify-center shrink-0"><i class="fa-solid fa-users"></i></span>
              <span class="truncate">Who is present in staff today?</span>
            </button>
            <button type="button" onclick="sendStarterPrompt('Show today appointments and tokens')" class="cp-card cp-card-interactive p-3.5 min-h-[48px] text-xs font-bold text-[#182026] flex items-center gap-2.5 text-left cursor-pointer">
              <span class="w-8 h-8 rounded-lg bg-[#FEF3C7] text-[#B45309] border border-[#FCD34D] flex items-center justify-center shrink-0"><i class="fa-solid fa-calendar-check"></i></span>
              <span class="truncate">Today's appointments &amp; tokens</span>
            </button>
          </div>
        </div>
    `;

    document.querySelectorAll('.history-item').forEach(el => {
        el.classList.remove('bg-[#FCEEE9]', 'border-[#F2C9BE]');
    });

    const input = document.getElementById('chat-user-input');
    input.value = '';
    input.focus();
}

// Load and Replay Conversation from History
async function loadConversation(convId) {
    setDashboardMode('chat');
    activeConversationId = convId;

    document.querySelectorAll('.history-item').forEach(el => {
        const id = parseInt(el.getAttribute('data-conv-id'));
        if (id === convId) {
            el.classList.add('bg-[#FCEEE9]', 'border-[#F2C9BE]');
        } else {
            el.classList.remove('bg-[#FCEEE9]', 'border-[#F2C9BE]');
        }
    });

    const thread = document.getElementById('chat-messages-thread');
    thread.innerHTML = `
        <div class="space-y-4 max-w-2xl mx-auto py-4" aria-busy="true">
            <div class="flex justify-end"><div class="cp-skel h-12 w-56 rounded-2xl"></div></div>
            <div class="flex items-start gap-3">
                <div class="cp-skel w-8 h-8 rounded-xl shrink-0"></div>
                <div class="flex-1 space-y-2">
                    <div class="cp-skel h-4 w-3/4"></div>
                    <div class="cp-skel h-4 w-1/2"></div>
                    <div class="cp-skel h-16 w-full rounded-xl"></div>
                </div>
            </div>
        </div>
    `;

    try {
        const res = await fetch(`api/chatbot.php?action=history&conversation_id=${convId}`);
        const data = await res.json();

        if (!data || !data.messages || data.messages.length === 0) {
            thread.innerHTML = `<div class="text-center py-16 text-[#5C6470] text-xs font-semibold">No messages recorded in this conversation thread.</div>`;
            return;
        }

        document.getElementById('current-chat-title').textContent = data.title || `Thread #${convId}`;
        document.getElementById('current-chat-status').innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-[#0F6B58] shrink-0"></span><span class="cp-num">${data.messages.length} messages loaded</span>`;

        thread.innerHTML = '';
        currentChatMessages = data.messages;

        data.messages.forEach(msg => {
            renderMessageBubble(msg.role, msg.content, msg.sql_executed, msg.created_at);
        });

        thread.scrollTop = thread.scrollHeight;
    } catch (e) {
        console.error(e);
        thread.innerHTML = `<div class="text-center py-16 text-[#C81E1E] text-xs font-bold">Failed to load conversation history.</div>`;
    }
}

// Render Single Message Bubble
function renderMessageBubble(role, content, sql = null, time = null) {
    const thread = document.getElementById('chat-messages-thread');

    const welcome = document.getElementById('chat-welcome-screen');
    if (welcome) welcome.remove();

    const isUser = role === 'user';
    const timeFormatted = time ? new Date(time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    const msgEl = document.createElement('div');
    msgEl.className = `flex items-start gap-3 ${isUser ? 'justify-end' : 'justify-start'}`;

    if (isUser) {
        msgEl.innerHTML = `
            <div class="max-w-[85%] sm:max-w-[75%] space-y-1">
                <div class="bg-[#A8432A] text-white rounded-2xl rounded-tr-sm px-4 py-3 text-xs sm:text-sm font-semibold shadow-xs leading-relaxed whitespace-pre-wrap">
                    ${escapeHtml(content)}
                </div>
                <div class="text-[10px] text-[#5C6470] cp-mono cp-num text-right pr-1">${timeFormatted}</div>
            </div>
            <div class="w-8 h-8 rounded-xl bg-[#182026] text-white flex items-center justify-center font-extrabold text-xs shrink-0 mt-0.5">
                <?php echo htmlspecialchars(strtoupper(substr($currentUsername, 0, 1))); ?>
            </div>
        `;
    } else {
        const sqlSnippet = sql ? `
            <div class="mt-2 pt-2 border-t border-[#E2D9CC]">
                <button type="button" onclick="this.nextElementSibling.classList.toggle('hidden')" class="text-[11px] font-bold text-[#A8432A] flex items-center gap-1.5 hover:underline cursor-pointer">
                    <i class="fa-solid fa-database"></i> <span>Executed SQL Query</span>
                </button>
                <pre class="hidden mt-1.5 bg-[#182026] text-[#A7DFD2] p-2.5 rounded-xl text-[11px] cp-mono overflow-x-auto">${escapeHtml(sql)}</pre>
            </div>
        ` : '';

        msgEl.innerHTML = `
            <div class="w-8 h-8 rounded-xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
                <i class="fa-solid fa-heart-pulse text-xs"></i>
            </div>
            <div class="cp-msg-wrap max-w-[90%] sm:max-w-[80%] space-y-1">
                <div class="bg-white border border-[#E2D9CC] rounded-2xl rounded-tl-sm px-4 py-3 text-xs sm:text-sm text-[#182026] shadow-2xs leading-relaxed prose prose-sm max-w-none">
                    <div class="message-content">${formatMarkdownDisplay(content)}</div>
                    ${sqlSnippet}
                </div>
                <div class="flex items-center justify-between px-1 text-[10px] text-[#5C6470]">
                    <button type="button" onclick="copyMessageText(this)" class="hover:text-[#A8432A] transition flex items-center gap-1 font-semibold cursor-pointer">
                        <i class="fa-regular fa-copy"></i> <span>Copy</span>
                    </button>
                    <span class="cp-mono cp-num">${timeFormatted}</span>
                </div>
            </div>
        `;
    }

    thread.appendChild(msgEl);
    thread.scrollTop = thread.scrollHeight;
    return msgEl;
}

// Handle User Input Submission
async function handleChatSubmit(e) {
    if (e) e.preventDefault();
    if (isGenerating) return;

    const input = document.getElementById('chat-user-input');
    const promptText = input.value.trim();
    if (!promptText) return;

    input.value = '';
    autoResizeTextarea(input);

    renderMessageBubble('user', promptText);

    const thread = document.getElementById('chat-messages-thread');
    const aiBubble = document.createElement('div');
    aiBubble.className = "flex items-start gap-3 justify-start";
    aiBubble.innerHTML = `
        <div class="w-8 h-8 rounded-xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
            <i class="fa-solid fa-heart-pulse text-xs"></i>
        </div>
        <div class="cp-msg-wrap max-w-[90%] sm:max-w-[80%] space-y-1 flex-1">
            <div class="bg-white border border-[#E2D9CC] rounded-2xl rounded-tl-sm px-4 py-3 text-xs sm:text-sm text-[#182026] shadow-2xs leading-relaxed">
                <div class="ai-stream-content space-y-2" aria-busy="true">
                    <div class="text-xs font-bold text-[#A8432A]">Consulting hospital clinical engine...</div>
                    <div class="cp-skel h-3 w-56 max-w-full"></div>
                    <div class="cp-skel h-3 w-40 max-w-full"></div>
                </div>
            </div>
        </div>
    `;
    thread.appendChild(aiBubble);
    thread.scrollTop = thread.scrollHeight;

    isGenerating = true;
    document.getElementById('chat-send-btn').disabled = true;

    let fullAiResponse = '';
    const contentEl = aiBubble.querySelector('.ai-stream-content');

    try {
        const response = await fetch('api/chatbot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'chat',
                message: promptText,
                conversation_id: activeConversationId,
                page_context: 'ai_logs.php'
            })
        });

        const reader = response.body.getReader();
        const decoder = new TextDecoder('utf-8');
        let buffer = '';

        while (true) {
            const { done, value } = await reader.read();
            if (done) break;

            buffer += decoder.decode(value, { stream: true });
            const lines = buffer.split('\n');
            buffer = lines.pop();

            for (const line of lines) {
                if (line.startsWith('data: ')) {
                    const jsonStr = line.substring(6).trim();
                    if (!jsonStr) continue;
                    try {
                        const data = JSON.parse(jsonStr);
                        if (data.type === 'chunk') {
                            fullAiResponse += data.content;
                            contentEl.removeAttribute('aria-busy');
                            contentEl.className = "message-content leading-relaxed";
                            contentEl.innerHTML = formatMarkdownDisplay(fullAiResponse);
                            thread.scrollTop = thread.scrollHeight;
                        } else if (data.type === 'data') {
                            renderDataTable(data.results || data.content, data.summary);
                        } else if (data.type === 'chart') {
                            renderStudioChartCard(data.chart);
                        } else if (data.type === 'action') {
                            renderActionCard(data.action_id, data.content, data.details || null);
                        } else if (data.type === 'suggestions') {
                            updateSuggestions(data.suggestions);
                        } else if (data.type === 'error') {
                            contentEl.removeAttribute('aria-busy');
                            contentEl.className = "message-content leading-relaxed";
                            contentEl.innerHTML = `<span class="text-[#C81E1E] font-bold">${escapeHtml(data.message || 'An error occurred.')}</span>`;
                        } else if (data.type === 'done') {
                            if (data.conversation_id) {
                                activeConversationId = data.conversation_id;
                            }
                            reloadConversationsList();
                        }
                    } catch (parseErr) {
                        // ignore chunk boundaries
                    }
                }
            }
        }

        if (!fullAiResponse && !contentEl.innerHTML.trim()) {
            contentEl.innerHTML = formatMarkdownDisplay("I have processed your query, but no text response was returned.");
        }

    } catch (err) {
        console.error(err);
        contentEl.innerHTML = `<span class="text-[#C81E1E] font-bold">Failed to communicate with AI engine.</span>`;
    } finally {
        isGenerating = false;
        document.getElementById('chat-send-btn').disabled = false;
        input.focus();
    }
}

function sendStarterPrompt(text) {
    document.getElementById('chat-user-input').value = text;
    handleChatSubmit();
}

function handleInputKeydown(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        handleChatSubmit();
    }
}

function autoResizeTextarea(textarea) {
    if (!textarea) return;
    textarea.style.height = 'auto';
    if (textarea.scrollHeight > 115) {
        textarea.style.height = '115px';
        textarea.style.overflowY = 'auto';
    } else {
        textarea.style.height = Math.max(44, textarea.scrollHeight) + 'px';
        textarea.style.overflowY = 'hidden';
    }
}

function filterHistoryList() {
    const q = document.getElementById('history-search-input').value.toLowerCase().trim();
    document.querySelectorAll('.history-item').forEach(item => {
        const text = item.getAttribute('data-search-text') || '';
        item.style.display = (!q || text.includes(q)) ? 'flex' : 'none';
    });
}

async function reloadConversationsList() {
    try {
        const res = await fetch('api/chatbot.php?action=conversations');
        const data = await res.json();
        if (data.success && data.conversations) {
            renderSidebarConversations(data.conversations);
        }
    } catch (e) {
        console.error('Error reloading history:', e);
    }
}

function renderSidebarConversations(convos) {
    const container = document.getElementById('history-sessions-container');
    if (!convos.length) return;

    let html = '';
    convos.forEach(c => {
        const isActive = activeConversationId === c.id;
        const displayTitle = c.title || `Thread #${c.id}`;
        const timeStr = new Date(c.updated_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

        html += `
          <div
            onclick="loadConversation(${c.id}); toggleMobileHistory(false);"
            data-conv-id="${c.id}"
            data-search-text="${escapeHtml(displayTitle.toLowerCase())}"
            class="history-item group relative p-3 rounded-xl transition cursor-pointer border ${isActive ? 'bg-[#FCEEE9] border-[#F2C9BE]' : 'border-transparent hover:border-[#E2D9CC] hover:bg-white'} flex items-start justify-between gap-2">

            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2 mb-0.5">
                <i class="fa-regular fa-message text-[11px] ${isActive ? 'text-[#A8432A]' : 'text-[#5C6470] group-hover:text-[#A8432A]'}"></i>
                <h4 class="text-xs font-bold text-[#182026] truncate leading-snug history-item-title">${escapeHtml(displayTitle)}</h4>
              </div>
              <div class="flex items-center gap-2 text-[10px] text-[#5C6470] font-semibold">
                <span class="cp-mono cp-num">${timeStr}</span>
                <span>&bull;</span>
                <span class="cp-mono cp-num">${c.message_count || 1} msgs</span>
              </div>
            </div>

            <button
              type="button"
              onclick="event.stopPropagation(); promptDeleteConversation(${c.id})"
              class="opacity-100 md:opacity-0 md:group-hover:opacity-100 min-w-[32px] min-h-[32px] p-1.5 rounded-lg text-[#5C6470] hover:text-[#C81E1E] hover:bg-[#FEE2E2] transition text-xs shrink-0 flex items-center justify-center cursor-pointer"
              title="Delete conversation"
              aria-label="Delete conversation">
              <i class="fa-solid fa-trash text-[11px]"></i>
            </button>
          </div>
        `;
    });
    container.innerHTML = html;
}

function promptDeleteConversation(id) {
    openConfirmModal(
        'Delete Chat Session',
        'Are you sure you want to delete this chat session?',
        '<p class="text-xs text-[#4B5563]">All message records in this thread will be permanently deleted from hospital memory.</p>',
        async () => {
            try {
                const res = await fetch('api/chatbot.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_conversation', conversation_id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('Deleted', 'Conversation removed');
                    if (activeConversationId === id) {
                        startNewChat();
                    }
                    reloadConversationsList();
                }
            } catch (e) {
                showToast('Error', 'Failed to delete conversation', 'error');
            }
        },
        'danger'
    );
}

function copyMessageText(btn) {
    const wrap = btn.closest('.cp-msg-wrap') || btn.closest('.max-w-\\[90\\%\\]');
    const bubble = wrap ? wrap.querySelector('.message-content') : null;
    if (!bubble) return;
    navigator.clipboard.writeText(bubble.innerText).then(() => {
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check text-[#0F6B58]"></i> <span class="text-[#0F6B58] font-bold">Copied!</span>';
        setTimeout(() => btn.innerHTML = orig, 2000);
    });
}

function exportCurrentTranscript() {
    if (!currentChatMessages || currentChatMessages.length === 0) {
        showToast('Empty Thread', 'No messages to export.', 'warning');
        return;
    }
    let text = `BHOOMA HOSPITAL AI TRANSCRIPT\nThread #${activeConversationId || 'New'}\nDate: ${new Date().toLocaleString()}\n==========================================\n\n`;
    currentChatMessages.forEach(m => {
        text += `[${m.role.toUpperCase()}] (${m.created_at || ''}):\n${m.content}\n\n`;
    });

    const blob = new Blob([text], { type: 'text/plain;charset=utf-8;' });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `AI_Chat_Transcript_${activeConversationId || 'latest'}.txt`;
    link.click();
}

function showSqlModal(sql) {
    document.getElementById('modal-sql-content').textContent = sql || '';
    document.getElementById('modal-sql').classList.remove('hidden');
}

function closeSqlModal() {
    document.getElementById('modal-sql').classList.add('hidden');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function formatMarkdownDisplay(text) {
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

// Toggle Mobile History Sidebar Drawer
function toggleMobileHistory(show) {
    const sidebar = document.getElementById('chat-sidebar');
    const backdrop = document.getElementById('sidebar-mobile-backdrop');
    if (!sidebar) return;

    const isHidden = sidebar.classList.contains('-translate-x-full');
    const willShow = (typeof show === 'boolean') ? show : isHidden;

    if (willShow) {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
    } else {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
    }
}

// Update Quick Suggestion Pills dynamically
function updateSuggestions(suggestions) {
    if (!suggestions || !suggestions.length) return;
    const container = document.getElementById('suggestions-chips-container');
    if (!container) return;
    container.innerHTML = suggestions.map(s => `
        <button type="button" onclick="sendStarterPrompt('${escapeHtml(s).replace(/'/g, "\\'")}')" class="shrink-0 min-h-[32px] px-3 py-1 rounded-full text-[11px] font-bold bg-[#FAF7F2] hover:bg-[#FCEEE9] text-[#182026] hover:text-[#A8432A] border border-[#E2D9CC] hover:border-[#F2C9BE] transition cursor-pointer">
            ${escapeHtml(s)}
        </button>
    `).join('');
}

function renderStudioChartCard(chartData) {
    if (!chartData || !Array.isArray(chartData.labels) || chartData.labels.length === 0) return;
    const thread = document.getElementById('chat-messages-thread');
    const cid = 'studio-chart-' + Date.now();
    const wrapper = document.createElement('div');
    wrapper.className = 'flex items-start gap-3 justify-start max-w-full';
    wrapper.innerHTML = `
        <div class="w-8 h-8 rounded-xl bg-[#182026] text-[#F2C9BE] flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
            <i class="fa-solid fa-chart-column"></i>
        </div>
        <div class="bg-white border border-[#E2D9CC] rounded-2xl rounded-tl-sm p-4 shadow-2xs w-full max-w-xl">
            <div class="text-xs font-extrabold text-[#182026] mb-2">${escapeHtml(chartData.title || 'Hospital Analytics')}</div>
            <div class="h-56"><canvas id="${cid}"></canvas></div>
        </div>
    `;
    thread.appendChild(wrapper);
    thread.scrollTop = thread.scrollHeight;
    setTimeout(() => {
        const cv = document.getElementById(cid);
        if (cv && typeof Chart !== 'undefined') {
            new Chart(cv.getContext('2d'), {
                type: chartData.type || 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: chartData.datasetLabel || 'Count',
                        data: chartData.values || [],
                        backgroundColor: ['#A8432A', '#0F6B58', '#182026', '#B45309', '#4F46E5', '#0D9488'],
                        borderRadius: 6
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }
    }, 30);
}

// Render Hospital Records Data Table (Single KPI or Multi-row tabular view)
function renderDataTable(dataArr, summary) {
    if (!dataArr) return;
    const thread = document.getElementById('chat-messages-thread');
    const wrapper = document.createElement('div');
    wrapper.className = 'flex items-start gap-3 justify-start max-w-full';

    if (!dataArr.length || dataArr.length === 0) {
        wrapper.innerHTML = `
            <div class="w-8 h-8 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-xs shrink-0 mt-0.5">
                <i class="fa-solid fa-circle-info"></i>
            </div>
            <div class="bg-[#FAF7F2] border border-[#E2D9CC] py-3 px-4 rounded-2xl rounded-tl-sm text-xs text-[#4B5563] font-semibold flex items-center gap-2">
                <i class="fa-solid fa-inbox text-[#A8432A]"></i>
                <span>${escapeHtml(summary || 'No matching records found in hospital database.')}</span>
            </div>
        `;
        thread.appendChild(wrapper);
        thread.scrollTop = thread.scrollHeight;
        return;
    }

    const columns = Object.keys(dataArr[0]);
    let visualHTML = '';

    if (dataArr.length === 1 && columns.length === 1) {
        const key = columns[0];
        const val = dataArr[0][key];
        const label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        visualHTML = `
            <div class="inline-flex items-center gap-3 bg-[#FCEEE9] border border-[#F2C9BE] rounded-xl px-4 py-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#A8432A] text-white flex items-center justify-center font-bold text-xs shrink-0">
                    <i class="fa-solid fa-chart-simple"></i>
                </div>
                <div>
                    <div class="text-[10px] uppercase font-bold tracking-wider text-[#A8432A]">${escapeHtml(label)}</div>
                    <div class="text-xl font-extrabold text-[#182026] cp-num leading-tight">${escapeHtml(String(val))}</div>
                </div>
            </div>
        `;
    } else {
        let desktopHTML = `
            <div class="hidden md:block w-full overflow-x-auto">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-[#FAF7F2] text-[#5C6470] font-bold border-b border-[#E2D9CC]">
                        <tr>`;
        columns.forEach(col => {
            const colLabel = col.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            desktopHTML += `<th class="px-3.5 py-2 text-[11px] tracking-tight uppercase">${escapeHtml(colLabel)}</th>`;
        });
        desktopHTML += `</tr></thead><tbody class="divide-y divide-[#F2ECE1] bg-white font-medium">`;
        dataArr.forEach((row, i) => {
            const bg = i % 2 === 0 ? 'bg-white' : 'bg-[#FAF7F2]/60';
            desktopHTML += `<tr class="${bg} hover:bg-[#FCEEE9]/50 transition">`;
            columns.forEach(col => {
                const rawVal = row[col] !== null && row[col] !== undefined ? String(row[col]) : '-';
                const isNum = /^-?\d+(\.\d+)?$/.test(rawVal.trim());
                desktopHTML += `<td class="px-3.5 py-2 text-[#182026] ${isNum ? 'cp-num cp-mono' : ''}">${escapeHtml(rawVal)}</td>`;
            });
            desktopHTML += `</tr>`;
        });
        desktopHTML += `</tbody></table></div>`;

        let mobileHTML = `<div class="md:hidden p-2.5 space-y-2">`;
        dataArr.forEach(row => {
            mobileHTML += `<div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-1 text-[11px]">`;
            columns.slice(0, 6).forEach(col => {
                const colLabel = col.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                const rawVal = row[col] !== null && row[col] !== undefined ? String(row[col]) : '-';
                mobileHTML += `<div class="flex items-center justify-between gap-2"><span class="font-bold text-[#5C6470]">${escapeHtml(colLabel)}</span><span class="font-semibold text-[#182026] truncate cp-num">${escapeHtml(rawVal)}</span></div>`;
            });
            mobileHTML += `</div>`;
        });
        mobileHTML += `</div>`;

        visualHTML = `
            <div class="w-full border border-[#E2D9CC] rounded-xl overflow-hidden">
                <div class="bg-[#FAF7F2] px-3 py-2 border-b border-[#E2D9CC] flex items-center justify-between text-[11px] font-bold text-[#182026]">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-table-list text-[#A8432A]"></i> Hospital Records</span>
                    <span class="bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px] px-2 py-0.5 rounded-full font-bold cp-num">${dataArr.length} records</span>
                </div>
                ${desktopHTML}
                ${mobileHTML}
            </div>
        `;
    }

    wrapper.innerHTML = `
        <div class="w-8 h-8 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center text-xs font-bold shrink-0 mt-0.5">
            <i class="fa-solid fa-database"></i>
        </div>
        <div class="max-w-[95%] sm:max-w-[85%] bg-white border border-[#E2D9CC] rounded-2xl rounded-tl-sm p-3.5 shadow-2xs overflow-hidden">
            ${visualHTML}
        </div>
    `;
    thread.appendChild(wrapper);
    thread.scrollTop = thread.scrollHeight;
}

// Render Action Approval Card
function renderActionCard(actionId, details, meta = null) {
    const thread = document.getElementById('chat-messages-thread');
    const isDelete = typeof details === 'string' && (details.toLowerCase().includes('delete') || details.toLowerCase().includes('cancel') || details.toLowerCase().includes('remove'));
    const badgeBg = isDelete ? 'bg-[#C81E1E] text-white' : 'bg-[#A8432A] text-white';
    const cardBg = isDelete
        ? 'bg-[#FEE2E2] border border-[#FCA5A5]'
        : 'bg-[#FAF7F2] border border-[#F2C9BE]';
    const titleText = isDelete ? 'Confirm Permanent Deletion' : 'Confirm Hospital Operation';
    const titleColor = isDelete ? 'text-[#991B1B]' : 'text-[#182026]';
    const iconClass = isDelete ? 'fa-triangle-exclamation' : 'fa-bolt-lightning';
    const confirmBtnClass = isDelete ? 'cp-btn cp-btn-danger' : 'cp-btn cp-btn-primary';
    const confirmBtnText = isDelete
        ? '<i class="fa-solid fa-trash-can text-xs"></i> <span>Confirm Delete</span>'
        : '<i class="fa-solid fa-circle-check text-xs"></i> <span>Confirm &amp; Execute</span>';

    const wrapper = document.createElement('div');
    wrapper.className = 'flex items-start gap-3 justify-start max-w-[95%] sm:max-w-[85%]';
    wrapper.innerHTML = `
        <div class="w-8 h-8 rounded-xl ${badgeBg} flex items-center justify-center text-xs shrink-0 mt-0.5">
            <i class="fa-solid ${iconClass}"></i>
        </div>
        <div class="${cardBg} p-4 rounded-2xl w-full transition-all" id="action-card-${actionId}">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-[#E2D9CC] gap-2 flex-wrap">
                <span class="font-extrabold ${titleColor} text-xs tracking-tight">${titleText}</span>
                <span class="cp-pill text-[9px] uppercase tracking-wider ${isDelete ? 'bg-white text-[#C81E1E] border border-[#FCA5A5]' : 'bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE]'}">
                    Requires Approval
                </span>
            </div>
            <div class="text-xs text-[#182026] mb-2 leading-relaxed font-semibold">
                ${escapeHtml(details)}
            </div>
            ${meta && meta.sql ? `<div class="mb-3"><div class="text-[10px] font-bold uppercase tracking-wider text-[#5C6470] mb-1">Proposed SQL Query (Preview Before Executing)</div><pre class="bg-[#182026] text-[#A7DFD2] p-2.5 rounded-xl text-[11px] cp-mono overflow-x-auto">${escapeHtml(meta.sql + ';')}</pre></div>` : ''}
            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="executePendingAction(${actionId}, this)" class="${confirmBtnClass} !min-h-[44px] !text-xs flex-1">
                    ${confirmBtnText}
                </button>
                <button type="button" onclick="cancelPendingAction(${actionId})" class="cp-btn cp-btn-secondary !min-h-[44px] !text-xs">
                    Cancel
                </button>
            </div>
        </div>
    `;
    thread.appendChild(wrapper);
    thread.scrollTop = thread.scrollHeight;
}

// Execute Pending Action
async function executePendingAction(actionId, btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-bolt text-xs"></i> <span>Executing...</span>';
    try {
        const res = await fetch('api/chatbot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'execute_action', action_id: actionId })
        });
        const data = await res.json();
        const card = document.getElementById('action-card-' + actionId);
        if (data.success) {
            if (card) {
                card.className = "bg-[#E7F5F1] border border-[#A7DFD2] p-3.5 rounded-2xl";
                card.innerHTML = `<div class="text-xs font-bold text-[#0F6B58] flex items-center gap-2"><i class="fa-solid fa-circle-check text-[#0F6B58]"></i> Operation successfully executed and committed to hospital records.</div>`;
            }
            showToast('Success', data.message || 'Operation executed successfully');
        } else {
            if (card) {
                card.innerHTML = `<div class="text-xs font-bold text-[#C81E1E] flex items-center gap-2"><i class="fa-solid fa-triangle-exclamation text-[#C81E1E]"></i> ${escapeHtml(data.error || 'Execution failed')}</div>`;
            }
            showToast('Failed', data.error || 'Action failed', 'error');
        }
    } catch (e) {
        showToast('Error', 'Connection error while executing action', 'error');
    }
}

// Cancel Pending Action
async function cancelPendingAction(actionId) {
    try {
        await fetch('api/chatbot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'cancel_action', action_id: actionId })
        });
        const card = document.getElementById('action-card-' + actionId);
        if (card) {
            card.className = "bg-[#FAF7F2] border border-[#E2D9CC] p-3 rounded-2xl";
            card.innerHTML = `<div class="text-xs font-semibold text-[#5C6470] flex items-center gap-2"><i class="fa-solid fa-ban text-[#5C6470]"></i> Action was cancelled by user.</div>`;
        }
    } catch (e) {}
}

function exportAuditLogCSV() {
    const rows = [["Timestamp", "Operator", "Role", "Action Type", "Target Table", "Rows Affected", "Status", "IP Address"]];
    <?php foreach ($auditLogs as $a): ?>
      rows.push([
        "<?php echo addslashes($a['created_at']); ?>",
        "<?php echo addslashes($a['user_id']); ?>",
        "<?php echo addslashes($a['user_role']); ?>",
        "<?php echo addslashes($a['action_type']); ?>",
        "<?php echo addslashes($a['target_table']); ?>",
        "<?php echo (int)$a['rows_affected']; ?>",
        "<?php echo $a['success'] ? 'Executed' : 'Failed'; ?>",
        "<?php echo addslashes($a['ip_address'] ?? '127.0.0.1'); ?>"
      ]);
    <?php endforeach; ?>

    let csvContent = "data:text/csv;charset=utf-8," + rows.map(e => e.map(i => `"${i}"`).join(",")).join("\n");
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", `Hospital_AI_Audit_${new Date().toISOString().slice(0,10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php include 'includes/footer.php'; ?>
