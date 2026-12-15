<?php
require_once __DIR__ . '/includes/header.php';
$activeTab = trim((string)($_GET['tab'] ?? 'identity'));
if (!in_array($activeTab, ['identity', 'security', 'access', 'attendance', 'preferences'], true)) {
    $activeTab = 'identity';
}
?>

<div class="max-w-6xl mx-auto space-y-5">
  <!-- Header Card -->
  <section class="cp-card p-5 sm:p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="flex items-center gap-4 min-w-0">
        <div class="relative shrink-0">
          <div id="prof-avatar-box" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#182026] text-white flex items-center justify-center font-extrabold text-2xl overflow-hidden border border-[#E2D9CC]">
            <span id="prof-avatar-initials"><?php echo htmlspecialchars($userInitial); ?></span>
            <img id="prof-avatar-img" src="" alt="Profile Photo" class="hidden w-full h-full object-cover" />
          </div>
          <label for="prof-avatar-file" class="absolute -bottom-1.5 -right-1.5 w-8 h-8 rounded-xl bg-[#A8432A] hover:bg-[#8D351F] text-white flex items-center justify-center shadow-md cursor-pointer border-2 border-white transition" title="Upload profile photo">
            <i class="fa-solid fa-camera text-xs"></i>
          </label>
          <input type="file" id="prof-avatar-file" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="handleAvatarUpload(this)" />
        </div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h1 id="prof-hero-name" class="text-xl sm:text-2xl font-extrabold text-[#182026] tracking-tight truncate"><?php echo htmlspecialchars($userName); ?></h1>
            <span id="prof-status-pill" class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Active</span>
          </div>
          <p id="prof-hero-role" class="text-xs sm:text-sm font-bold text-[#A8432A] mt-0.5"><?php echo htmlspecialchars($userRole); ?></p>
          <p id="prof-hero-sub" class="text-xs text-[#5C6470] font-medium mt-1 truncate">Manage personal contact details, security credentials, biometrics, and workspace layout preferences.</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" id="btn-remove-avatar" onclick="removeAvatar()" class="hidden cp-btn cp-btn-secondary !min-h-[38px] !text-xs text-[#C81E1E]">
          <i class="fa-solid fa-trash-can"></i><span>Remove Photo</span>
        </button>
        <?php if ($isAdmin): ?>
        <a href="settings.php" class="cp-btn cp-btn-secondary !min-h-[38px] !text-xs">
          <i class="fa-solid fa-sliders text-[#A8432A]"></i><span>Hospital Settings</span>
        </a>
        <?php endif; ?>
        <a href="dashboard.php" class="cp-btn cp-btn-ink !min-h-[38px] !text-xs">
          <i class="fa-solid fa-gauge-high"></i><span>Dashboard</span>
        </a>
      </div>
    </div>

    <!-- 5-Tab Bar -->
    <nav class="mt-5 pt-4 border-t border-[#E2D9CC] flex flex-wrap gap-1.5" aria-label="Profile Sections">
      <?php
      $tabs = [
          'identity'    => ['label' => 'Identity & Contact', 'icon' => 'fa-id-card'],
          'security'    => ['label' => 'Security & Sessions', 'icon' => 'fa-shield-halved'],
          'access'      => ['label' => 'Access Scope & Shift', 'icon' => 'fa-key'],
          'attendance'  => ['label' => 'Biometrics & Attendance', 'icon' => 'fa-face-viewfinder'],
          'preferences' => ['label' => 'UI Preferences', 'icon' => 'fa-palette'],
      ];
      foreach ($tabs as $tKey => $tMeta): ?>
        <button type="button"
                data-profile-tab="<?php echo $tKey; ?>"
                onclick="switchProfileTab('<?php echo $tKey; ?>')"
                class="prof-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer <?php echo $activeTab === $tKey ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] text-[#4B5563] hover:bg-[#F2ECE1] hover:text-[#182026] border border-[#E2D9CC]'; ?>">
          <i class="fa-solid <?php echo $tMeta['icon']; ?>"></i>
          <span><?php echo htmlspecialchars($tMeta['label']); ?></span>
        </button>
      <?php endforeach; ?>
    </nav>
  </section>

  <!-- TAB 1: IDENTITY & CONTACT -->
  <section id="panel-identity" class="prof-panel <?php echo $activeTab === 'identity' ? '' : 'hidden'; ?> grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 cp-card p-5 sm:p-6">
      <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#E2D9CC]">
        <div>
          <h2 class="text-base font-extrabold text-[#182026]">Personal Contact &amp; Identity</h2>
          <p class="text-xs text-[#5C6470]">Update your reachable details across CarePulse OS rosters and logs.</p>
        </div>
        <span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563] cp-mono" id="id-badge-code">--</span>
      </div>

      <form id="form-identity" onsubmit="saveIdentity(event)" class="space-y-4">
        <!-- Admin vs Staff fields populated dynamically -->
        <div id="identity-fields-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="sm:col-span-2 py-8 text-center text-xs text-[#5C6470]">Loading profile fields...</div>
        </div>

        <div class="pt-3 border-t border-[#E2D9CC] flex items-center justify-end gap-3">
          <button type="submit" id="btn-save-identity" class="cp-btn cp-btn-primary">
            <i class="fa-solid fa-floppy-disk"></i><span>Save Identity Details</span>
          </button>
        </div>
      </form>
    </div>

    <aside class="cp-card p-5 sm:p-6 space-y-4">
      <h3 class="text-sm font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-2.5">Official Roster Record</h3>
      <dl id="identity-readonly-list" class="space-y-3 text-xs">
        <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Department</dt><dd class="font-bold text-[#182026]">--</dd></div>
        <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Assigned Role</dt><dd class="font-bold text-[#182026]">--</dd></div>
        <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Work Shift</dt><dd class="font-bold text-[#182026]">--</dd></div>
      </dl>
      <div class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[11px] text-[#4B5563] leading-relaxed">
        <i class="fa-solid fa-circle-info text-[#A8432A] mr-1"></i>
        Role titles, department assignments, and payroll shift metadata are managed centrally by the Hospital Administrator.
      </div>
    </aside>
  </section>

  <!-- TAB 2: SECURITY & SESSIONS -->
  <section id="panel-security" class="prof-panel <?php echo $activeTab === 'security' ? '' : 'hidden'; ?> grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="cp-card p-5 sm:p-6">
      <div class="mb-4 pb-3 border-b border-[#E2D9CC]">
        <h2 class="text-base font-extrabold text-[#182026]">Change Password</h2>
        <p class="text-xs text-[#5C6470]">Passwords require at least 8 characters and automatically sign out all other active devices.</p>
      </div>

      <form id="form-password" onsubmit="changePassword(event)" class="space-y-4">
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5" for="pw-current">Current Password</label>
          <input type="password" id="pw-current" required autocomplete="current-password" class="cp-input w-full" placeholder="Enter current password" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5" for="pw-new">New Password</label>
          <input type="password" id="pw-new" required minlength="8" autocomplete="new-password" oninput="updatePwStrength(this.value)" class="cp-input w-full" placeholder="Minimum 8 characters" />
          <div class="mt-2 h-1.5 w-full rounded-full bg-[#EFE9DF] overflow-hidden">
            <div id="pw-strength-bar" class="h-full w-0 transition-all duration-200 bg-[#A8432A]"></div>
          </div>
          <p id="pw-strength-label" class="text-[11px] text-[#5C6470] font-semibold mt-1">Strength: Enter at least 8 characters</p>
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5" for="pw-confirm">Confirm New Password</label>
          <input type="password" id="pw-confirm" required minlength="8" autocomplete="new-password" class="cp-input w-full" placeholder="Re-enter new password" />
        </div>
        <div class="pt-2 flex justify-end">
          <button type="submit" id="btn-change-pw" class="cp-btn cp-btn-primary">
            <i class="fa-solid fa-key"></i><span>Update Password</span>
          </button>
        </div>
      </form>
    </div>

    <div class="space-y-5">
      <div class="cp-card p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="text-base font-extrabold text-[#182026]">Active Device Sessions</h2>
            <p class="text-xs text-[#5C6470] mt-1">If you used a shared workstation or lost a mobile phone, revoke all other signed-in sessions immediately.</p>
          </div>
          <span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] cp-mono shrink-0" id="sec-session-ver">v1</span>
        </div>
        <div class="mt-4 pt-4 border-t border-[#E2D9CC] flex flex-wrap items-center justify-between gap-3">
          <span class="text-xs font-semibold text-[#0F6B58]"><i class="fa-solid fa-circle-check mr-1"></i> This browser stays signed in</span>
          <button type="button" onclick="logoutAllSessions()" class="cp-btn cp-btn-secondary text-[#C81E1E] hover:!bg-[#FEE2E2]">
            <i class="fa-solid fa-right-from-bracket"></i><span>Sign Out All Other Sessions</span>
          </button>
        </div>
      </div>

      <div id="sec-audit-box" class="cp-card p-5 sm:p-6 hidden">
        <h3 class="text-sm font-extrabold text-[#182026] mb-3">Recent Security Activity</h3>
        <div id="sec-audit-list" class="space-y-2 text-xs max-h-60 overflow-y-auto custom-scrollbar"></div>
      </div>
    </div>
  </section>

  <!-- TAB 3: ACCESS SCOPE & SHIFT -->
  <section id="panel-access" class="prof-panel <?php echo $activeTab === 'access' ? '' : 'hidden'; ?> space-y-5">
    <div class="cp-card p-5 sm:p-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E2D9CC]">
        <div>
          <h2 class="text-base font-extrabold text-[#182026]">Role-Based Permission Scope (11 Clinical &amp; Operational Keys)</h2>
          <p class="text-xs text-[#5C6470]">Live capabilities synced with hospital RBAC enforcement across every API and page.</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="text-xs font-bold text-[#4B5563]">Shift:</span>
          <span id="access-shift-badge" class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026]">--</span>
        </div>
      </div>

      <div id="access-matrix-grid" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
    </div>
  </section>

  <!-- TAB 4: BIOMETRICS & ATTENDANCE -->
  <section id="panel-attendance" class="prof-panel <?php echo $activeTab === 'attendance' ? '' : 'hidden'; ?> space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-5">
      <div class="lg:col-span-2 cp-card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-base font-extrabold text-[#182026]">Face Recognition Enrollment</h2>
            <p class="text-xs text-[#5C6470]">Used for Selfie Geo-Attendance &amp; Smart Kiosk check-in.</p>
          </div>
          <span id="bio-status-pill" class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563]">Checking...</span>
        </div>

        <div id="bio-staff-controls" class="space-y-3">
          <div class="relative rounded-2xl overflow-hidden bg-[#182026] aspect-video flex items-center justify-center border border-[#E2D9CC]">
            <video id="prof-face-video" autoplay muted playsinline class="w-full h-full object-cover hidden"></video>
            <div id="prof-face-placeholder" class="text-center p-4 text-[#E2D9CC]">
              <i class="fa-solid fa-face-viewfinder text-3xl mb-2 opacity-80"></i>
              <p class="text-xs font-semibold">Start camera to enroll or refresh your 128-point face template</p>
            </div>
          </div>

          <p id="prof-face-msg" class="text-xs font-semibold text-[#5C6470]"></p>

          <div class="flex flex-wrap gap-2">
            <button type="button" id="btn-start-face-cam" onclick="startProfileFaceCamera()" class="cp-btn cp-btn-ink flex-1 !text-xs">
              <i class="fa-solid fa-video"></i><span>Start Camera</span>
            </button>
            <button type="button" id="btn-capture-face" onclick="captureProfileFace()" disabled class="cp-btn cp-btn-pine flex-1 !text-xs disabled:opacity-40">
              <i class="fa-solid fa-fingerprint"></i><span>Save Face Print</span>
            </button>
            <button type="button" id="btn-clear-face" onclick="clearOwnFace()" class="hidden cp-btn cp-btn-secondary !text-xs text-[#C81E1E]">
              <i class="fa-solid fa-eraser"></i><span>Clear</span>
            </button>
          </div>
        </div>

        <div id="bio-admin-note" class="hidden p-4 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-xs text-[#4B5563] space-y-2">
          <p class="font-bold text-[#182026]">Hospital Owner Account</p>
          <p>Biometric selfie check-in applies to staff employee profiles. Manage all employee face templates from the Staff Directory.</p>
          <a href="staff.php" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs inline-flex">Open Staff Directory</a>
        </div>
      </div>

      <div class="lg:col-span-3 cp-card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3">
          <div>
            <h2 class="text-base font-extrabold text-[#182026]">30-Day Attendance Record</h2>
            <p class="text-xs text-[#5C6470]">Your verified shift punches, selfie status, and working hours.</p>
          </div>
          <a href="selfie_attendance.php" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs">
            <i class="fa-solid fa-location-dot text-[#A8432A]"></i><span>Selfie Punch</span>
          </a>
        </div>

        <div id="att-summary-strip" class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
          <div class="p-3 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2]"><div class="text-[10px] font-bold uppercase text-[#0F6B58]">Present</div><div class="text-lg font-extrabold text-[#182026] cp-num" id="att-sum-present">0</div></div>
          <div class="p-3 rounded-xl bg-[#FEF3C7] border border-[#FCD34D]"><div class="text-[10px] font-bold uppercase text-[#B45309]">Late</div><div class="text-lg font-extrabold text-[#182026] cp-num" id="att-sum-late">0</div></div>
          <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]"><div class="text-[10px] font-bold uppercase text-[#4B5563]">Half Day</div><div class="text-lg font-extrabold text-[#182026] cp-num" id="att-sum-half">0</div></div>
          <div class="p-3 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5]"><div class="text-[10px] font-bold uppercase text-[#C81E1E]">Absent</div><div class="text-lg font-extrabold text-[#182026] cp-num" id="att-sum-absent">0</div></div>
          <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC]"><div class="text-[10px] font-bold uppercase text-[#4B5563]">Hours</div><div class="text-lg font-extrabold text-[#182026] cp-num" id="att-sum-hours">0h</div></div>
        </div>

        <div class="overflow-x-auto max-h-80 border border-[#E2D9CC] rounded-xl">
          <table class="w-full text-left text-xs">
            <thead class="bg-[#FAF7F2] text-[#4B5563] uppercase text-[10px] font-extrabold border-b border-[#E2D9CC]">
              <tr>
                <th class="px-3 py-2.5">Date</th>
                <th class="px-3 py-2.5">Status</th>
                <th class="px-3 py-2.5">In / Out</th>
                <th class="px-3 py-2.5">Hours</th>
                <th class="px-3 py-2.5">Method</th>
              </tr>
            </thead>
            <tbody id="att-log-tbody" class="divide-y divide-[#EFE9DF]">
              <tr><td colspan="5" class="px-3 py-6 text-center text-[#5C6470]">Loading attendance...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  <!-- TAB 5: UI PREFERENCES -->
  <section id="panel-preferences" class="prof-panel <?php echo $activeTab === 'preferences' ? '' : 'hidden'; ?> cp-card p-5 sm:p-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-[#E2D9CC]">
      <div>
        <h2 class="text-base font-extrabold text-[#182026]">Personal Workspace Preferences</h2>
        <p class="text-xs text-[#5C6470]">Synced to your user account across browsers and devices.</p>
      </div>
      <span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Cloud Synced</span>
    </div>

    <form id="form-preferences" onsubmit="savePreferences(event)" class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-5">
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5" for="pref-layout">Desktop Navigation Layout</label>
        <select id="pref-layout" class="cp-input w-full">
          <option value="sidebar">Left Sidebar Navigation (Recommended)</option>
          <option value="header">Top Header Navigation Bar</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5" for="pref-landing">Default Landing Page After Login</label>
        <select id="pref-landing" class="cp-input w-full">
          <option value="dashboard.php">Command Dashboard</option>
          <option value="appointments.php">Appointments &amp; Reception</option>
          <option value="queue.php">Live OPD Queue</option>
          <option value="patients.php">Patient Directory</option>
          <option value="beds.php">Bed Observation &amp; Wards</option>
          <option value="profile.php">My Profile</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5" for="pref-density">Information Density</label>
        <select id="pref-density" class="cp-input w-full">
          <option value="comfortable">Comfortable (Standard Clinical Spacing)</option>
          <option value="compact">Compact (High-Density Tables)</option>
        </select>
      </div>

      <div class="space-y-3 pt-1">
        <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div>
            <div class="text-xs font-extrabold text-[#182026]">Collapse Sidebar by Default</div>
            <div class="text-[11px] text-[#5C6470]">Maximize horizontal clinical table width on desktop.</div>
          </div>
          <input type="checkbox" id="pref-collapsed" class="w-5 h-5 accent-[#A8432A]" />
        </label>

        <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div>
            <div class="text-xs font-extrabold text-[#182026]">Clinical Privacy Mode</div>
            <div class="text-[11px] text-[#5C6470]">Mask sensitive numeric totals &amp; metrics on public counters.</div>
          </div>
          <input type="checkbox" id="pref-privacy" class="w-5 h-5 accent-[#0F6B58]" />
        </label>

        <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div>
            <div class="text-xs font-extrabold text-[#182026]">Queue &amp; Toast Audio Alerts</div>
            <div class="text-[11px] text-[#5C6470]">Audible chime on queue calls and alert notifications.</div>
          </div>
          <input type="checkbox" id="pref-sound" class="w-5 h-5 accent-[#A8432A]" />
        </label>
      </div>

      <div class="md:col-span-2 pt-3 border-t border-[#E2D9CC] flex justify-end gap-2">
        <button type="submit" id="btn-save-prefs" class="cp-btn cp-btn-primary">
          <i class="fa-solid fa-check"></i><span>Save &amp; Apply Preferences</span>
        </button>
      </div>
    </form>
  </section>
</div>

<script src="js/face-api.min.js"></script>
<script>
const PERMISSION_META = [
  { key: 'can_view_patients',       label: 'View Patient Directory',    desc: 'Browse demographics & search MRN profiles' },
  { key: 'can_edit_patients',       label: 'Edit / Delete Patients',    desc: 'Modify demographic data or remove records' },
  { key: 'can_view_files',          label: 'View Medical Files',        desc: 'Open uploaded scans, reports & bed monitors' },
  { key: 'can_upload',              label: 'Upload Clinical Files',     desc: 'Attach prescriptions, labs & camera photos' },
  { key: 'can_edit_files',          label: 'Edit File Metadata',        desc: 'Rename categories, notes & tags on records' },
  { key: 'can_delete_files',        label: 'Delete Medical Files',      desc: 'Permanently delete archived file attachments' },
  { key: 'can_manage_appointments', label: 'Manage Appointments',       desc: 'Book, reschedule, cancel & edit visits' },
  { key: 'can_assign_tokens',       label: 'Assign OPD Queue Tokens',   desc: 'Check in patients & issue numbered tokens' },
  { key: 'can_generate_qr',         label: 'Generate Lifetime QR',      desc: 'Print or download patient QR arrival cards' },
  { key: 'can_download_pdf',        label: 'Download Clinical PDFs',    desc: 'Export patient dossiers & discharge PDFs' },
  { key: 'can_consult_online',      label: 'Online Consultations',      desc: 'Conduct telehealth consultations & Rx' }
];

let currentProfileData = null;
let profileStream = null;
let faceModelsLoaded = false;

function switchProfileTab(tabKey) {
  document.querySelectorAll('.prof-panel').forEach(p => p.classList.add('hidden'));
  document.getElementById('panel-' + tabKey)?.classList.remove('hidden');

  document.querySelectorAll('.prof-tab-btn').forEach(btn => {
    const active = btn.dataset.profileTab === tabKey;
    btn.className = 'prof-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer ' +
      (active ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] text-[#4B5563] hover:bg-[#F2ECE1] hover:text-[#182026] border border-[#E2D9CC]');
  });

  const url = new URL(window.location.href);
  url.searchParams.set('tab', tabKey);
  window.history.replaceState({}, '', url.toString());
}

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

async function loadProfile() {
  try {
    const res = await fetch('api/profile.php?action=get_profile');
    const data = await res.json();
    if (data.status !== 'success') {
      showToast('Profile Error', data.message || 'Could not load profile.', 'error');
      return;
    }
    currentProfileData = data;
    renderProfile(data);
  } catch (e) {
    showToast('Network Error', 'Unable to fetch profile details.', 'error');
  }
}

function renderProfile(data) {
  const p = data.profile;
  const isStaffAccount = data.account_type === 'staff';

  document.getElementById('prof-hero-name').textContent = p.full_name || p.username || 'User';
  document.getElementById('prof-hero-role').textContent = p.role || '';
  document.getElementById('prof-status-pill').textContent = p.account_status || 'Active';
  document.getElementById('id-badge-code').textContent = isStaffAccount ? (p.staff_code || ('STF-' + p.id)) : ('HOSP-' + p.id);
  document.getElementById('sec-session-ver').textContent = 'Session v' + (p.session_version || 1);
  document.getElementById('access-shift-badge').textContent = p.shift || 'Standard';

  // Avatar
  const imgEl = document.getElementById('prof-avatar-img');
  const initEl = document.getElementById('prof-avatar-initials');
  const rmBtn = document.getElementById('btn-remove-avatar');
  if (p.avatar_url) {
    imgEl.src = p.avatar_url;
    imgEl.classList.remove('hidden');
    initEl.classList.add('hidden');
    rmBtn.classList.remove('hidden');
  } else {
    imgEl.classList.add('hidden');
    initEl.classList.remove('hidden');
    rmBtn.classList.add('hidden');
  }

  // Identity Form Fields
  const grid = document.getElementById('identity-fields-grid');
  if (isStaffAccount) {
    grid.innerHTML = `
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">First Name</label>
        <input type="text" id="id-first" required class="cp-input w-full" value="${escapeHtml(p.first_name)}" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Last Name</label>
        <input type="text" id="id-last" class="cp-input w-full" value="${escapeHtml(p.last_name)}" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Phone Number</label>
        <input type="text" id="id-phone" class="cp-input w-full" value="${escapeHtml(p.phone)}" placeholder="+91 ..." />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Email Address</label>
        <input type="email" id="id-email" class="cp-input w-full" value="${escapeHtml(p.email)}" placeholder="name@hospital.org" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Blood Group</label>
        <select id="id-blood" class="cp-input w-full">
          ${['','A+','A-','B+','B-','AB+','AB-','O+','O-'].map(bg => `<option value="${bg}" ${p.blood_group===bg?'selected':''}>${bg || 'Select Blood Group'}</option>`).join('')}
        </select>
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Emergency Contact</label>
        <input type="text" id="id-emerg" class="cp-input w-full" value="${escapeHtml(p.emergency_contact)}" placeholder="Contact phone" />
      </div>
      <div class="sm:col-span-2">
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Residential Address</label>
        <input type="text" id="id-address" class="cp-input w-full" value="${escapeHtml(p.address)}" />
      </div>`;

    document.getElementById('identity-readonly-list').innerHTML = `
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Username</dt><dd class="font-bold text-[#182026] cp-mono">${escapeHtml(p.username || 'N/A')}</dd></div>
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Employee ID</dt><dd class="font-bold text-[#182026] cp-mono">${escapeHtml(p.staff_code)}</dd></div>
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Department</dt><dd class="font-bold text-[#182026]">${escapeHtml(p.department)}</dd></div>
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Assigned Role</dt><dd class="font-bold text-[#182026]">${escapeHtml(p.role)}</dd></div>
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Shift</dt><dd class="font-bold text-[#182026]">${escapeHtml(p.shift)}</dd></div>
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Joined</dt><dd class="font-bold text-[#182026]">${escapeHtml(p.joining_date || '--')}</dd></div>`;
  } else {
    grid.innerHTML = `
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Admin Sign-In Username</label>
        <input type="text" id="id-username" required class="cp-input w-full" value="${escapeHtml(p.username)}" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Contact Email</label>
        <input type="email" id="id-email" class="cp-input w-full" value="${escapeHtml(p.email)}" placeholder="admin@hospital.org" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Direct Phone</label>
        <input type="text" id="id-phone" class="cp-input w-full" value="${escapeHtml(p.phone)}" placeholder="+91 ..." />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1.5">City / Location</label>
        <input type="text" id="id-city" class="cp-input w-full" value="${escapeHtml(p.city)}" />
      </div>`;

    document.getElementById('identity-readonly-list').innerHTML = `
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Workspace</dt><dd class="font-bold text-[#182026]">${escapeHtml(p.hospital_name)}</dd></div>
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Account Tier</dt><dd class="font-bold text-[#A8432A]">Owner &amp; Super Admin</dd></div>
      <div class="flex justify-between gap-2"><dt class="text-[#5C6470] font-semibold">Created</dt><dd class="font-bold text-[#182026]">${escapeHtml(p.created_at || '--')}</dd></div>`;
  }

  // Recent audit events for owner
  if (Array.isArray(data.recent_security_events) && data.recent_security_events.length) {
    document.getElementById('sec-audit-box').classList.remove('hidden');
    document.getElementById('sec-audit-list').innerHTML = data.recent_security_events.map(ev => `
      <div class="p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="font-bold text-[#182026] truncate">${escapeHtml(ev.event_type)}</div>
          <div class="text-[11px] text-[#5C6470] truncate">${escapeHtml(ev.details || '')}</div>
        </div>
        <span class="text-[10px] cp-mono text-[#5C6470] shrink-0">${escapeHtml(ev.ip_address || '')}</span>
      </div>`).join('');
  }

  // Access Matrix
  const perms = data.permissions || {};
  document.getElementById('access-matrix-grid').innerHTML = PERMISSION_META.map(pm => {
    const allowed = !!perms[pm.key];
    return `
      <div class="p-3.5 rounded-xl border ${allowed ? 'bg-[#E7F5F1]/60 border-[#A7DFD2]' : 'bg-[#FAF7F2] border-[#E2D9CC]'} flex items-start justify-between gap-3">
        <div class="min-w-0">
          <div class="text-xs font-extrabold text-[#182026]">${escapeHtml(pm.label)}</div>
          <div class="text-[11px] text-[#5C6470] mt-0.5">${escapeHtml(pm.desc)}</div>
        </div>
        <span class="cp-pill shrink-0 ${allowed ? 'bg-[#0F6B58] text-white' : 'bg-white border border-[#E2D9CC] text-[#5C6470]'}">${allowed ? 'Allowed' : 'Restricted'}</span>
      </div>`;
  }).join('');

  // Biometrics & Attendance
  const bioPill = document.getElementById('bio-status-pill');
  if (isStaffAccount) {
    document.getElementById('bio-staff-controls').classList.remove('hidden');
    document.getElementById('bio-admin-note').classList.add('hidden');
    if (p.has_face) {
      bioPill.textContent = 'Face Enrolled';
      bioPill.className = 'cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
      document.getElementById('btn-clear-face').classList.remove('hidden');
    } else {
      bioPill.textContent = 'Not Enrolled';
      bioPill.className = 'cp-pill bg-[#FEF3C7] text-[#B45309] border border-[#FCD34D]';
      document.getElementById('btn-clear-face').classList.add('hidden');
    }

    const s = data.attendance_summary || {};
    document.getElementById('att-sum-present').textContent = s.present || 0;
    document.getElementById('att-sum-late').textContent = s.late || 0;
    document.getElementById('att-sum-half').textContent = s.half_day || 0;
    document.getElementById('att-sum-absent').textContent = s.absent || 0;
    document.getElementById('att-sum-hours').textContent = (s.total_hours || 0) + 'h';

    const log = data.attendance_log || [];
    const tbody = document.getElementById('att-log-tbody');
    if (!log.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-6 text-center text-[#5C6470]">No attendance records in the last 30 days.</td></tr>';
    } else {
      tbody.innerHTML = log.map(r => `
        <tr class="hover:bg-[#FAF7F2]">
          <td class="px-3 py-2.5 font-bold cp-mono">${escapeHtml(r.date)}</td>
          <td class="px-3 py-2.5"><span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC]">${escapeHtml(r.status)}</span></td>
          <td class="px-3 py-2.5 cp-mono">${escapeHtml(r.check_in_time || '--')} / ${escapeHtml(r.check_out_time || '--')}</td>
          <td class="px-3 py-2.5 cp-num font-bold">${r.working_hours ? r.working_hours + 'h' : '--'}</td>
          <td class="px-3 py-2.5">${escapeHtml(r.check_in_method || 'manual')}${r.selfie_verified ? ' (Face)' : ''}</td>
        </tr>`).join('');
    }
  } else {
    bioPill.textContent = 'Owner Mode';
    document.getElementById('bio-staff-controls').classList.add('hidden');
    document.getElementById('bio-admin-note').classList.remove('hidden');
    document.getElementById('att-log-tbody').innerHTML = '<tr><td colspan="5" class="px-3 py-6 text-center text-[#5C6470]">Owner account uses team roster tracking in Staff &amp; Attendance.</td></tr>';
  }

  // Preferences
  const prefs = data.preferences || {};
  document.getElementById('pref-layout').value = prefs.layout_mode || 'sidebar';
  document.getElementById('pref-landing').value = prefs.default_landing_page || 'dashboard.php';
  document.getElementById('pref-density').value = prefs.density || 'comfortable';
  document.getElementById('pref-collapsed').checked = prefs.sidebar_collapsed === '1';
  document.getElementById('pref-privacy').checked = prefs.privacy_mode === '1';
  document.getElementById('pref-sound').checked = prefs.sound_alerts !== '0';
}

async function saveIdentity(e) {
  e.preventDefault();
  const isStaffAccount = currentProfileData?.account_type === 'staff';
  const payload = isStaffAccount ? {
    action: 'update_identity',
    first_name: document.getElementById('id-first').value.trim(),
    last_name: document.getElementById('id-last').value.trim(),
    phone: document.getElementById('id-phone').value.trim(),
    email: document.getElementById('id-email').value.trim(),
    blood_group: document.getElementById('id-blood').value,
    emergency_contact: document.getElementById('id-emerg').value.trim(),
    address: document.getElementById('id-address').value.trim()
  } : {
    action: 'update_identity',
    username: document.getElementById('id-username').value.trim(),
    email: document.getElementById('id-email').value.trim(),
    phone: document.getElementById('id-phone').value.trim(),
    city: document.getElementById('id-city').value.trim()
  };

  const res = await fetch('api/profile.php?action=update_identity', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const data = await res.json();
  if (data.status === 'success') {
    showToast('Saved', data.message, 'success');
    loadProfile();
  } else {
    showToast('Error', data.message || 'Could not update profile.', 'error');
  }
}

async function handleAvatarUpload(input) {
  if (!input.files || !input.files[0]) return;
  const fd = new FormData();
  fd.append('action', 'upload_avatar');
  fd.append('avatar', input.files[0]);

  const res = await fetch('api/profile.php?action=upload_avatar', { method: 'POST', body: fd });
  const data = await res.json();
  if (data.status === 'success') {
    showToast('Avatar Updated', data.message, 'success');
    loadProfile();
  } else {
    showToast('Upload Failed', data.message || 'Could not save photo.', 'error');
  }
  input.value = '';
}

async function removeAvatar() {
  const res = await fetch('api/profile.php?action=remove_avatar', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'remove_avatar' })
  });
  const data = await res.json();
  if (data.status === 'success') {
    showToast('Removed', data.message, 'success');
    loadProfile();
  }
}

function updatePwStrength(pw) {
  const bar = document.getElementById('pw-strength-bar');
  const lbl = document.getElementById('pw-strength-label');
  let score = 0;
  if (pw.length >= 8) score += 25;
  if (pw.length >= 12) score += 20;
  if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score += 20;
  if (/[0-9]/.test(pw)) score += 15;
  if (/[^A-Za-z0-9]/.test(pw)) score += 20;

  bar.style.width = score + '%';
  if (score < 40) {
    bar.className = 'h-full transition-all duration-200 bg-[#C81E1E]';
    lbl.textContent = 'Strength: Weak';
  } else if (score < 75) {
    bar.className = 'h-full transition-all duration-200 bg-[#D97706]';
    lbl.textContent = 'Strength: Moderate';
  } else {
    bar.className = 'h-full transition-all duration-200 bg-[#0F6B58]';
    lbl.textContent = 'Strength: Strong';
  }
}

async function changePassword(e) {
  e.preventDefault();
  const payload = {
    action: 'change_password',
    current_password: document.getElementById('pw-current').value,
    new_password: document.getElementById('pw-new').value,
    confirm_password: document.getElementById('pw-confirm').value
  };
  const res = await fetch('api/profile.php?action=change_password', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const data = await res.json();
  if (data.status === 'success') {
    showToast('Security Updated', data.message, 'success');
    document.getElementById('form-password').reset();
    updatePwStrength('');
    loadProfile();
  } else {
    showToast('Password Error', data.message || 'Failed to update password.', 'error');
  }
}

async function logoutAllSessions() {
  const res = await fetch('api/profile.php?action=logout_all_sessions', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'logout_all_sessions' })
  });
  const data = await res.json();
  if (data.status === 'success') {
    showToast('Sessions Revoked', data.message, 'success');
    loadProfile();
  } else {
    showToast('Error', data.message || 'Could not invalidate sessions.', 'error');
  }
}

async function startProfileFaceCamera() {
  const msgEl = document.getElementById('prof-face-msg');
  try {
    msgEl.textContent = 'Loading face recognition models...';
    if (!faceModelsLoaded) {
      await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri('models'),
        faceapi.nets.faceLandmark68Net.loadFromUri('models'),
        faceapi.nets.faceRecognitionNet.loadFromUri('models')
      ]);
      faceModelsLoaded = true;
    }
    profileStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 } });
    const video = document.getElementById('prof-face-video');
    video.srcObject = profileStream;
    video.classList.remove('hidden');
    document.getElementById('prof-face-placeholder').classList.add('hidden');
    document.getElementById('btn-capture-face').disabled = false;
    msgEl.textContent = 'Camera ready. Look directly at the frame and click Save Face Print.';
  } catch (err) {
    msgEl.textContent = 'Camera or model error: ' + err.message;
  }
}

async function captureProfileFace() {
  const video = document.getElementById('prof-face-video');
  const msgEl = document.getElementById('prof-face-msg');
  if (!video.srcObject || !currentProfileData?.profile?.id) return;

  msgEl.textContent = 'Extracting facial geometry...';
  const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
  if (!detection) {
    msgEl.textContent = 'No clear face detected. Improve lighting and face the camera directly.';
    return;
  }

  const canvas = document.createElement('canvas');
  canvas.width = video.videoWidth || 480;
  canvas.height = video.videoHeight || 360;
  canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

  const res = await fetch('api/staff_face.php?action=register_face', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'register_face',
      staff_id: currentProfileData.profile.id,
      face_descriptor: Array.from(detection.descriptor),
      snapshot_image: canvas.toDataURL('image/jpeg', 0.85)
    })
  });
  const data = await res.json();
  if (data.status === 'success') {
    showToast('Face Enrolled', 'Biometric descriptor saved to your profile.', 'success');
    msgEl.textContent = 'Face print saved successfully.';
    if (profileStream) {
      profileStream.getTracks().forEach(t => t.stop());
      profileStream = null;
    }
    video.classList.add('hidden');
    document.getElementById('prof-face-placeholder').classList.remove('hidden');
    loadProfile();
  } else {
    msgEl.textContent = data.message || 'Failed to save face template.';
  }
}

async function clearOwnFace() {
  const res = await fetch('api/profile.php?action=clear_own_face', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'clear_own_face' })
  });
  const data = await res.json();
  if (data.status === 'success') {
    showToast('Cleared', data.message, 'success');
    loadProfile();
  }
}

async function savePreferences(e) {
  e.preventDefault();
  const prefs = {
    layout_mode: document.getElementById('pref-layout').value,
    default_landing_page: document.getElementById('pref-landing').value,
    density: document.getElementById('pref-density').value,
    sidebar_collapsed: document.getElementById('pref-collapsed').checked ? '1' : '0',
    privacy_mode: document.getElementById('pref-privacy').checked ? '1' : '0',
    sound_alerts: document.getElementById('pref-sound').checked ? '1' : '0'
  };

  const res = await fetch('api/profile.php?action=save_preferences', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'save_preferences', preferences: prefs })
  });
  const data = await res.json();
  if (data.status === 'success') {
    try {
      localStorage.setItem('hms_pc_layout_mode', prefs.layout_mode);
      localStorage.setItem('hms_sidebar_collapsed', prefs.sidebar_collapsed === '1' ? 'true' : 'false');
      localStorage.setItem('cp_privacy_mode', prefs.privacy_mode);
      localStorage.setItem('cp_density', prefs.density);
      localStorage.setItem('cp_sound_alerts', prefs.sound_alerts);
    } catch (err) {}
    showToast('Preferences Saved', 'Applying layout & display settings...', 'success');
    setTimeout(() => window.location.reload(), 500);
  } else {
    showToast('Error', data.message || 'Could not save preferences.', 'error');
  }
}

document.addEventListener('DOMContentLoaded', loadProfile);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
