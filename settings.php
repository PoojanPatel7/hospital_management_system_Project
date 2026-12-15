<?php
require_once __DIR__ . '/includes/header.php';

if (!$isAdmin) {
    echo '<div class="max-w-xl mx-auto my-10 cp-card p-6 text-center"><h1 class="text-lg font-extrabold text-[#C81E1E]">Administrator Privileges Required</h1><p class="text-xs text-[#5C6470] mt-2">Only Hospital Owners or System Administrators can access Settings.</p><a href="dashboard.php" class="cp-btn cp-btn-ink mt-4 inline-flex">Back to Dashboard</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$activeTab = trim((string)($_GET['tab'] ?? 'hospital'));
$validTabs = ['hospital', 'departments', 'appointments', 'billing', 'attendance', 'security', 'ai', 'backup'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'hospital';
}
$isWelcome = !empty($_GET['welcome']);
?>

<div class="max-w-7xl mx-auto space-y-5">
  <?php if ($isWelcome): ?>
  <div class="p-4 rounded-2xl bg-[#E7F5F1] border border-[#A7DFD2] flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
      <span class="w-10 h-10 rounded-xl bg-[#0F6B58] text-white flex items-center justify-center"><i class="fa-solid fa-hospital"></i></span>
      <div>
        <div class="text-sm font-extrabold text-[#182026]">Welcome to <?php echo htmlspecialchars($hospital_name); ?> Workspace!</div>
        <div class="text-xs text-[#0F6B58] font-medium">Confirm your hospital helpline, address, logo, and OPD tariffs below so receipts and booking portals stay accurate.</div>
      </div>
    </div>
    <a href="dashboard.php" class="cp-btn cp-btn-ink !min-h-[36px] !text-xs">Go to Dashboard</a>
  </div>
  <?php endif; ?>

  <!-- Settings Header + 8-Tab Switcher -->
  <section class="cp-card p-5 sm:p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#FAF7F2] border border-[#E2D9CC] text-[10px] font-extrabold uppercase tracking-wider text-[#A8432A] mb-2">
          <i class="fa-solid fa-sliders"></i><span>Admin Control Center</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#182026] tracking-tight">Hospital &amp; System Settings</h1>
        <p class="text-xs sm:text-sm text-[#5C6470] font-medium mt-0.5">Configure branding, departments, OPD queue behavior, billing tariffs, GPS attendance zones, security PINs, AI engines, backups, and audit logs.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="profile.php" class="cp-btn cp-btn-secondary !min-h-[38px] !text-xs"><i class="fa-solid fa-id-card-clip text-[#0F6B58]"></i><span>My Profile</span></a>
      </div>
    </div>

    <nav class="mt-5 pt-4 border-t border-[#E2D9CC] flex flex-wrap gap-1.5" aria-label="Settings Categories">
      <?php
      $tabList = [
          'hospital'     => ['Hospital Profile', 'fa-hospital'],
          'departments'  => ['Departments', 'fa-sitemap'],
          'appointments' => ['Appointments & Queue', 'fa-calendar-check'],
          'billing'      => ['Billing & PDFs', 'fa-file-invoice-dollar'],
          'attendance'   => ['Attendance & GPS', 'fa-location-crosshairs'],
          'security'     => ['Security & RBAC', 'fa-shield-halved'],
          'ai'           => ['Mode & AI Suite', 'fa-microchip'],
          'backup'       => ['Backup & Audit Logs', 'fa-database'],
      ];
      foreach ($tabList as $k => [$lbl, $ico]): ?>
        <button type="button"
                data-settings-tab="<?php echo $k; ?>"
                onclick="switchSettingsTab('<?php echo $k; ?>')"
                class="set-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer <?php echo $activeTab === $k ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] text-[#4B5563] hover:bg-[#F2ECE1] hover:text-[#182026] border border-[#E2D9CC]'; ?>">
          <i class="fa-solid <?php echo $ico; ?>"></i>
          <span><?php echo htmlspecialchars($lbl); ?></span>
        </button>
      <?php endforeach; ?>
    </nav>
  </section>

  <!-- TAB 1: HOSPITAL PROFILE & BRANDING -->
  <section id="set-panel-hospital" class="set-panel <?php echo $activeTab === 'hospital' ? '' : 'hidden'; ?> grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 cp-card p-5 sm:p-6">
      <h2 class="text-base font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-3 mb-4">Institutional Profile &amp; Contact Information</h2>
      <form onsubmit="saveHospitalProfile(event)" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Official Hospital Name</label>
          <input type="text" id="hp-name" required class="cp-input w-full" placeholder="e.g. Bhooma Medicare Hospital & I.C.U." />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">City / District</label>
          <input type="text" id="hp-city" class="cp-input w-full" placeholder="e.g. Palanpur, Gujarat" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Tagline / Subtitle</label>
          <input type="text" id="hp-tagline" class="cp-input w-full" placeholder="24x7 Multi-Speciality & Critical Care" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Primary Helpline / Phone</label>
          <input type="text" id="hp-phone" class="cp-input w-full" placeholder="+91 98201 12345" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Official Email</label>
          <input type="email" id="hp-email" class="cp-input w-full" placeholder="care@hospital.org" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">OPD Consultation Hours</label>
          <input type="text" id="hp-opd-hours" class="cp-input w-full" placeholder="Mon - Sat, 09:00 AM - 08:00 PM" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Emergency / ICU Hours</label>
          <input type="text" id="hp-emerg-hours" class="cp-input w-full" placeholder="24/7 Emergency & I.C.U." />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Registration / NABH No.</label>
          <input type="text" id="hp-reg" class="cp-input w-full" placeholder="Optional license ID" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">GSTIN / Tax ID</label>
          <input type="text" id="hp-gst" class="cp-input w-full" placeholder="Optional GSTIN" />
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Full Street Address (Shown on Invoices, PDFs &amp; About Page)</label>
          <textarea id="hp-address" rows="2" class="cp-input w-full" placeholder="Enter street address, landmark, and PIN code..."></textarea>
        </div>
        <div class="sm:col-span-2">
          <label class="inline-flex items-center gap-2.5 text-xs font-bold text-[#182026] cursor-pointer">
            <input type="checkbox" id="hp-confirmed" class="w-4 h-4 accent-[#0F6B58]" />
            <span>Mark Institutional Profile as Verified &amp; Live on Patient Portals</span>
          </label>
        </div>
        <div class="sm:col-span-2 pt-3 border-t border-[#E2D9CC] flex justify-end">
          <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-floppy-disk"></i><span>Save Hospital Profile</span></button>
        </div>
      </form>
    </div>

    <aside class="cp-card p-5 sm:p-6 space-y-4">
      <h3 class="text-sm font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-2.5">Hospital Brand Logo</h3>
      <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-center min-h-[140px]">
        <img id="hp-logo-preview" src="<?php echo htmlspecialchars(CP_HOSPITAL_LOGO); ?>" alt="Hospital Logo" class="max-h-24 w-auto object-contain" />
      </div>
      <div class="space-y-2">
        <label for="hp-logo-file" class="cp-btn cp-btn-ink w-full cursor-pointer !text-xs">
          <i class="fa-solid fa-cloud-arrow-up"></i><span>Upload Custom Logo</span>
        </label>
        <input type="file" id="hp-logo-file" accept="image/png,image/jpeg,image/webp" class="hidden" onchange="uploadHospitalLogo(this)" />
        <button type="button" id="btn-remove-logo" onclick="removeHospitalLogo()" class="cp-btn cp-btn-secondary w-full !text-xs text-[#C81E1E]">
          <i class="fa-solid fa-rotate-left"></i><span>Reset Default Logo</span>
        </button>
      </div>
      <p class="text-[11px] text-[#5C6470]">Recommended transparent PNG or WebP under 3 MB. Syncs automatically with clinical PDFs and booking slips.</p>
    </aside>
  </section>

  <!-- TAB 2: DEPARTMENTS MASTER -->
  <section id="set-panel-departments" class="set-panel <?php echo $activeTab === 'departments' ? '' : 'hidden'; ?> grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 cp-card p-5 sm:p-6">
      <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3 mb-4">
        <div>
          <h2 class="text-base font-extrabold text-[#182026]">Hospital Specialties &amp; Departments</h2>
          <p class="text-xs text-[#5C6470]">Active departments appear in public booking, doctor assignment, and queue filters.</p>
        </div>
        <span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] cp-num" id="dept-count-pill">0</span>
      </div>
      <div class="overflow-x-auto border border-[#E2D9CC] rounded-xl">
        <table class="w-full text-left text-xs">
          <thead class="bg-[#FAF7F2] text-[#4B5563] uppercase text-[10px] font-extrabold border-b border-[#E2D9CC]">
            <tr>
              <th class="px-3 py-2.5">Department</th>
              <th class="px-3 py-2.5">Order</th>
              <th class="px-3 py-2.5">Doctors</th>
              <th class="px-3 py-2.5">Status</th>
              <th class="px-3 py-2.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody id="dept-tbody" class="divide-y divide-[#EFE9DF]"></tbody>
        </table>
      </div>
    </div>

    <div class="cp-card p-5 sm:p-6">
      <h3 class="text-sm font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-2.5 mb-4" id="dept-form-title">Add Department</h3>
      <form onsubmit="saveDepartment(event)" class="space-y-3.5">
        <input type="hidden" id="dept-id" />
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Department Name</label>
          <input type="text" id="dept-name" required class="cp-input w-full" placeholder="e.g. Cardiology" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">FontAwesome Icon Class</label>
          <input type="text" id="dept-icon" class="cp-input w-full cp-mono" value="fa-stethoscope" placeholder="fa-heart-pulse" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Sort Order</label>
            <input type="number" id="dept-order" class="cp-input w-full" value="0" />
          </div>
          <div class="flex items-end pb-2">
            <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
              <input type="checkbox" id="dept-active" checked class="w-4 h-4 accent-[#0F6B58]" />
              <span>Active</span>
            </label>
          </div>
        </div>
        <div class="pt-2 flex gap-2">
          <button type="submit" class="cp-btn cp-btn-primary flex-1 !text-xs"><i class="fa-solid fa-plus"></i><span>Save Department</span></button>
          <button type="button" onclick="resetDeptForm()" class="cp-btn cp-btn-secondary !text-xs">Reset</button>
        </div>
      </form>
    </div>
  </section>

  <!-- TAB 3: APPOINTMENTS & QUEUE RULES -->
  <section id="set-panel-appointments" class="set-panel <?php echo $activeTab === 'appointments' ? '' : 'hidden'; ?> cp-card p-5 sm:p-6">
    <h2 class="text-base font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-3 mb-4">Appointments, Public Portal &amp; Live Queue Rules</h2>
    <form onsubmit="saveSettingsGroup(event, 'appointments')" class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <div class="space-y-3">
        <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div><div class="text-xs font-extrabold text-[#182026]">Enable Public Online Booking</div><div class="text-[11px] text-[#5C6470]">Allow patients to book slots from patient_book.php</div></div>
          <input type="checkbox" id="st-online-booking" class="w-5 h-5 accent-[#0F6B58]" />
        </label>
        <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div><div class="text-xs font-extrabold text-[#182026]">OPD Queue Line Running</div><div class="text-[11px] text-[#5C6470]">Global queue active toggle synchronized with queue.php</div></div>
          <input type="checkbox" id="st-line-running" class="w-5 h-5 accent-[#0F6B58]" />
        </label>
        <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div><div class="text-xs font-extrabold text-[#182026]">Require Public Anti-Bot CAPTCHA</div><div class="text-[11px] text-[#5C6470]">Protect patient_book.php from automated spam bookings</div></div>
          <input type="checkbox" id="st-public-captcha" class="w-5 h-5 accent-[#A8432A]" />
        </label>
        <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div><div class="text-xs font-extrabold text-[#182026]">Show Patient Names on Waiting Lounge TV</div><div class="text-[11px] text-[#5C6470]">Display patient initials/name alongside Token # in ?view=tv</div></div>
          <input type="checkbox" id="st-tv-names" class="w-5 h-5 accent-[#0F6B58]" />
        </label>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Slot Lead Time (Minutes)</label>
          <input type="number" id="st-lead-min" min="0" max="240" class="cp-input w-full cp-num" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Advance Horizon (Days)</label>
          <input type="number" id="st-max-days" min="1" max="90" class="cp-input w-full cp-num" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Same-Day Cutoff (24h)</label>
          <input type="time" id="st-cutoff" class="cp-input w-full cp-mono" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">TV Refresh Interval (Seconds)</label>
          <input type="number" id="st-tv-refresh" min="5" max="120" class="cp-input w-full cp-num" />
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Public Booking Paused Banner Message</label>
          <input type="text" id="st-closed-msg" class="cp-input w-full" />
        </div>
      </div>

      <div class="md:col-span-2 pt-3 border-t border-[#E2D9CC] flex justify-end">
        <button type="submit" class="cp-btn cp-btn-primary"><i class="fa-solid fa-check"></i><span>Save Appointment &amp; Queue Rules</span></button>
      </div>
    </form>
  </section>

  <!-- TAB 4: BILLING, TARIFFS & PDF SETUP -->
  <section id="set-panel-billing" class="set-panel <?php echo $activeTab === 'billing' ? '' : 'hidden'; ?> space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
      <div class="lg:col-span-2 cp-card p-5 sm:p-6">
        <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3 mb-4">
          <div>
            <h2 class="text-base font-extrabold text-[#182026]">Consultation Charges &amp; Tariff Schedule</h2>
            <p class="text-xs text-[#5C6470]">Unified tariff list shared by Reception Invoices, Online Consults, and Report Downloads.</p>
          </div>
          <span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC] cp-num" id="charge-count-pill">0</span>
        </div>

        <div class="overflow-x-auto border border-[#E2D9CC] rounded-xl mb-4">
          <table class="w-full text-left text-xs">
            <thead class="bg-[#FAF7F2] text-[#4B5563] uppercase text-[10px] font-extrabold border-b border-[#E2D9CC]">
              <tr>
                <th class="px-3 py-2.5">Charge Name</th>
                <th class="px-3 py-2.5">Type Key</th>
                <th class="px-3 py-2.5">Amount</th>
                <th class="px-3 py-2.5">Status</th>
                <th class="px-3 py-2.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody id="charges-tbody" class="divide-y divide-[#EFE9DF]"></tbody>
          </table>
        </div>

        <form onsubmit="addTariffCharge(event)" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 pt-2 border-t border-[#E2D9CC]">
          <input type="text" id="new-charge-type" required class="cp-input cp-mono !text-xs" placeholder="key e.g. emergency_opd" />
          <input type="text" id="new-charge-name" required class="cp-input !text-xs sm:col-span-2" placeholder="Display Name e.g. Emergency Visit" />
          <div class="flex gap-2">
            <input type="number" step="0.01" min="0" id="new-charge-amt" required class="cp-input cp-num !text-xs w-24" placeholder="500" />
            <button type="submit" class="cp-btn cp-btn-ink !text-xs px-3"><i class="fa-solid fa-plus"></i></button>
          </div>
        </form>
      </div>

      <div class="cp-card p-5 sm:p-6">
        <h3 class="text-sm font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-2.5 mb-4">Invoice &amp; PDF Defaults</h3>
        <form onsubmit="saveSettingsGroup(event, 'billing')" class="space-y-3.5">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-extrabold text-[#182026] mb-1">Invoice Prefix</label>
              <input type="text" id="st-inv-prefix" class="cp-input w-full cp-mono" placeholder="INV" />
            </div>
            <div>
              <label class="block text-xs font-extrabold text-[#182026] mb-1">Currency Code</label>
              <input type="text" id="st-currency" class="cp-input w-full cp-mono" placeholder="INR" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Default Tax (%)</label>
            <input type="number" step="0.01" min="0" max="50" id="st-tax-pct" class="cp-input w-full cp-num" />
          </div>
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Clinical PDF Footer Disclaimer</label>
            <textarea id="st-pdf-footer" rows="3" class="cp-input w-full !text-xs"></textarea>
          </div>
          <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
            <input type="checkbox" id="st-pdf-qr" class="w-4 h-4 accent-[#0F6B58]" />
            <span>Embed Patient QR Pass on Clinical PDFs</span>
          </label>
          <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
            <input type="checkbox" id="st-pdf-sig" class="w-4 h-4 accent-[#0F6B58]" />
            <span>Show Attending Doctor Signature Line</span>
          </label>
          <button type="submit" class="cp-btn cp-btn-primary w-full !text-xs"><i class="fa-solid fa-check"></i><span>Save Billing &amp; PDF Config</span></button>
        </form>
      </div>
    </div>
  </section>

  <!-- TAB 5: ATTENDANCE & GEOFENCE -->
  <section id="set-panel-attendance" class="set-panel <?php echo $activeTab === 'attendance' ? '' : 'hidden'; ?> grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="cp-card p-5 sm:p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3">
        <div>
          <h2 class="text-base font-extrabold text-[#182026]">Hospital GPS Geofence Zones</h2>
          <p class="text-xs text-[#5C6470]">Staff Selfie Geo-Attendance checks distance against these active campus perimeters.</p>
        </div>
        <button type="button" onclick="fillCurrentGps()" class="cp-btn cp-btn-secondary !min-h-[34px] !text-xs"><i class="fa-solid fa-location-crosshairs text-[#A8432A]"></i><span>Use My GPS</span></button>
      </div>

      <div id="geofence-list" class="space-y-2.5"></div>

      <form onsubmit="saveGeofence(event)" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-[#E2D9CC]">
        <input type="hidden" id="gf-id" />
        <div class="sm:col-span-2">
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Zone Label</label>
          <input type="text" id="gf-name" required class="cp-input w-full" placeholder="Main Hospital Building" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Latitude</label>
          <input type="number" step="any" id="gf-lat" required class="cp-input w-full cp-mono" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Longitude</label>
          <input type="number" step="any" id="gf-lng" required class="cp-input w-full cp-mono" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Radius (Meters)</label>
          <input type="number" id="gf-radius" min="20" max="5000" value="200" required class="cp-input w-full cp-num" />
        </div>
        <div class="flex items-end">
          <button type="submit" class="cp-btn cp-btn-ink w-full !text-xs"><i class="fa-solid fa-map-pin"></i><span>Save Zone</span></button>
        </div>
      </form>
    </div>

    <div class="cp-card p-5 sm:p-6">
      <h2 class="text-base font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-3 mb-4">Biometric &amp; Shift Timing Rules</h2>
      <form onsubmit="saveSettingsGroup(event, 'attendance')" class="space-y-4">
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Face Recognition Distance Threshold (Lower = Stricter)</label>
          <input type="number" step="0.01" min="0.25" max="0.80" id="st-face-thresh" class="cp-input w-full cp-num" />
          <p class="text-[11px] text-[#5C6470] mt-1">Default 0.50 balances anti-spoof strictness and variable lighting.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Shift Grace (Mins)</label>
            <input type="number" id="st-shift-grace" min="0" max="120" class="cp-input w-full cp-num" />
          </div>
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Min Checkout (Sec)</label>
            <input type="number" id="st-checkout-min" min="60" max="36000" class="cp-input w-full cp-num" />
          </div>
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Half-Day Delay (Sec)</label>
            <input type="number" id="st-halfday-sec" min="1800" max="43200" class="cp-input w-full cp-num" />
          </div>
        </div>
        <button type="submit" class="cp-btn cp-btn-primary !text-xs"><i class="fa-solid fa-check"></i><span>Save Attendance Rules</span></button>
      </form>
    </div>
  </section>

  <!-- TAB 6: SECURITY & RBAC POLICIES -->
  <section id="set-panel-security" class="set-panel <?php echo $activeTab === 'security' ? '' : 'hidden'; ?> grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="cp-card p-5 sm:p-6">
      <h2 class="text-base font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-3 mb-4">Authentication &amp; Access Controls</h2>
      <form onsubmit="saveSettingsGroup(event, 'security')" class="space-y-3.5">
        <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div><div class="text-xs font-extrabold text-[#182026]">Require Security PIN to Unlock College AI Mode</div><div class="text-[11px] text-[#5C6470]">Verify hashed PIN whenever switching from Client to College Mode</div></div>
          <input type="checkbox" id="st-force-pin" class="w-5 h-5 accent-[#A8432A]" />
        </label>
        <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] cursor-pointer">
          <div><div class="text-xs font-extrabold text-[#182026]">Hide Legacy Plaintext Passwords in Staff Screens</div><div class="text-[11px] text-[#5C6470]">Mask password previews and prevent API exposure</div></div>
          <input type="checkbox" id="st-hide-plain" class="w-5 h-5 accent-[#0F6B58]" />
        </label>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Auto Session Idle Lock (Minutes, 0 = Off)</label>
          <input type="number" id="st-idle-min" min="0" max="1440" class="cp-input w-full cp-num" />
        </div>
        <button type="submit" class="cp-btn cp-btn-primary !text-xs"><i class="fa-solid fa-shield-check"></i><span>Save Security Policies</span></button>
      </form>

      <div class="mt-5 pt-4 border-t border-[#E2D9CC] space-y-2.5">
        <div class="flex items-center justify-between text-xs">
          <span class="font-bold text-[#182026]">Staff Rows Still Holding Plaintext Passwords:</span>
          <span class="cp-pill bg-[#FEF3C7] text-[#B45309] cp-num" id="sec-plain-count">0</span>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
          <button type="button" onclick="purgePlaintextPasswords()" class="cp-btn cp-btn-secondary !text-xs text-[#C81E1E]"><i class="fa-solid fa-broom"></i><span>Purge Plaintext Secrets</span></button>
          <a href="staff.php?tab=portal" class="text-xs font-bold text-[#A8432A] hover:underline flex items-center gap-1"><i class="fa-solid fa-door-open"></i><span>Manage Staff Sessions in Staff Portal</span></a>
        </div>
      </div>
    </div>

    <div class="cp-card p-5 sm:p-6">
      <h2 class="text-base font-extrabold text-[#182026] border-b border-[#E2D9CC] pb-3 mb-4">Change College Mode Security PIN</h2>
      <form onsubmit="changeCollegePin(event)" class="space-y-4">
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">Current Security PIN</label>
          <input type="password" id="pin-current" required class="cp-input w-full" placeholder="Default is 9009 if unchanged" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1.5">New Security PIN (Min 4 characters)</label>
          <input type="password" id="pin-new" required minlength="4" class="cp-input w-full" placeholder="Enter new PIN" />
        </div>
        <button type="submit" class="cp-btn cp-btn-ink !text-xs"><i class="fa-solid fa-key"></i><span>Update College Mode PIN</span></button>
      </form>
    </div>
  </section>

  <!-- TAB 7: SYSTEM MODE & AI SUITE -->
  <section id="set-panel-ai" class="set-panel <?php echo $activeTab === 'ai' ? '' : 'hidden'; ?> space-y-5">
    <div class="cp-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h2 class="text-base font-extrabold text-[#182026]">Active System Mode: <span id="ai-mode-badge" class="text-[#A8432A] uppercase"><?php echo htmlspecialchars($systemMode); ?></span></h2>
        <p class="text-xs text-[#5C6470] mt-1">Client Mode focuses strictly on clinical operations; College Mode activates Bhooma AI Assistant, AI Training Lab, and Face Recognition Lab.</p>
      </div>
      <div class="flex flex-wrap gap-2 shrink-0">
        <button type="button" onclick="toggleSystemMode('client')" class="cp-btn cp-btn-secondary !text-xs">Switch to Client Mode</button>
        <button type="button" onclick="toggleSystemMode('college')" class="cp-btn cp-btn-primary !text-xs">Unlock College AI Mode</button>
      </div>
    </div>

    <div class="cp-card p-5 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2D9CC] pb-3 mb-4">
        <div>
          <h3 class="text-base font-extrabold text-[#182026]">Bhooma AI Engine Configuration</h3>
          <p class="text-xs text-[#5C6470]">Reads from <code>ai_config</code> and saves cleanly through <code>api/ai_train_api.php</code>.</p>
        </div>
        <?php if ($isAiEnabled): ?>
        <a href="ai_training_dashboard.php" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs"><i class="fa-solid fa-flask text-[#A8432A]"></i><span>Open AI Lab</span></a>
        <?php endif; ?>
      </div>

      <form onsubmit="saveAiConfig(event)" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Provider Engine</label>
          <select id="ai-provider" class="cp-input w-full">
            <option value="ollama">Local / Remote Ollama Server</option>
            <option value="openai_api">OpenAI-Compatible API (Cloud / vLLM)</option>
            <option value="airllm">AirLLM Local 70B Bridge</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Primary Chat / SQL Model</label>
          <input type="text" id="ai-model" class="cp-input w-full cp-mono" placeholder="hms-ai:latest" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Clinical Medical Model</label>
          <input type="text" id="ai-med-model" class="cp-input w-full cp-mono" placeholder="Optional e.g. medgemma" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Ollama Server URL</label>
          <input type="text" id="ai-ollama-url" class="cp-input w-full cp-mono" placeholder="http://localhost:11434" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Max Tokens</label>
          <input type="number" id="ai-max-tokens" class="cp-input w-full cp-num" />
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Temperature (0.0 - 1.0)</label>
          <input type="number" step="0.05" min="0" max="1" id="ai-temp" class="cp-input w-full cp-num" />
        </div>
        <div class="sm:col-span-2 lg:col-span-3 flex items-center justify-between pt-2">
          <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
            <input type="checkbox" id="ai-enabled" class="w-4 h-4 accent-[#0F6B58]" />
            <span>Enable Clinical AI Copilot</span>
          </label>
          <button type="submit" class="cp-btn cp-btn-primary !text-xs"><i class="fa-solid fa-check"></i><span>Save AI Configuration</span></button>
        </div>
      </form>
    </div>
  </section>

  <!-- TAB 8: BACKUP, RESTORE & AUDIT LOGS -->
  <section id="set-panel-backup" class="set-panel <?php echo $activeTab === 'backup' ? '' : 'hidden'; ?> space-y-5">
    <div class="cp-card p-5 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2D9CC] pb-3 mb-4">
        <div>
          <h2 class="text-base font-extrabold text-[#182026]">Database Backup Snapshots</h2>
          <p class="text-xs text-[#5C6470]">Generate full encrypted-at-rest SQL dumps and download protected backups.</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="button" onclick="createNewBackup()" class="cp-btn cp-btn-primary !min-h-[38px] !text-xs"><i class="fa-solid fa-database"></i><span>Generate SQL Backup</span></button>
        </div>
      </div>

      <div id="backup-list" class="space-y-2 text-xs">
        <div class="text-[#5C6470] py-4">Loading backup snapshots...</div>
      </div>
    </div>

    <div class="cp-card p-5 sm:p-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#E2D9CC] pb-3 mb-4">
        <div>
          <h2 class="text-base font-extrabold text-[#182026]">Unified System Audit Inspector</h2>
          <p class="text-xs text-[#5C6470]">Inspect login events, settings changes, patient file accesses, and AI database executions.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select id="audit-source" onchange="loadAuditLogs()" class="cp-input !py-1.5 !text-xs">
            <option value="security">Security &amp; Config Audit</option>
            <option value="files">Patient File Audit</option>
            <option value="ai">AI Action Audit</option>
          </select>
          <input type="search" id="audit-search" oninput="loadAuditLogs()" placeholder="Filter actor / event..." class="cp-input !py-1.5 !text-xs w-44" />
        </div>
      </div>

      <div class="overflow-x-auto max-h-96 border border-[#E2D9CC] rounded-xl">
        <table class="w-full text-left text-xs">
          <thead class="bg-[#FAF7F2] text-[#4B5563] uppercase text-[10px] font-extrabold border-b border-[#E2D9CC]">
            <tr>
              <th class="px-3 py-2.5">Timestamp</th>
              <th class="px-3 py-2.5">Actor</th>
              <th class="px-3 py-2.5">Event / Action</th>
              <th class="px-3 py-2.5">Subject</th>
              <th class="px-3 py-2.5">Details</th>
              <th class="px-3 py-2.5">IP</th>
            </tr>
          </thead>
          <tbody id="audit-tbody" class="divide-y divide-[#EFE9DF]"></tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<script>
let cachedSettingsState = null;

function esc(str) {
  return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function switchSettingsTab(tabKey) {
  document.querySelectorAll('.set-panel').forEach(p => p.classList.add('hidden'));
  document.getElementById('set-panel-' + tabKey)?.classList.remove('hidden');

  document.querySelectorAll('.set-tab-btn').forEach(btn => {
    const active = btn.dataset.settingsTab === tabKey;
    btn.className = 'set-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer ' +
      (active ? 'bg-[#182026] text-white' : 'bg-[#FAF7F2] text-[#4B5563] hover:bg-[#F2ECE1] hover:text-[#182026] border border-[#E2D9CC]');
  });

  const url = new URL(window.location.href);
  url.searchParams.set('tab', tabKey);
  window.history.replaceState({}, '', url.toString());

  if (tabKey === 'backup') {
    loadBackups();
    loadAuditLogs();
  }
}

async function loadAllSettings() {
  try {
    const res = await fetch('api/settings.php?action=get_all_settings');
    const data = await res.json();
    if (data.status !== 'success') {
      showToast('Error', data.message || 'Could not load settings.', 'error');
      return;
    }
    cachedSettingsState = data;
    hydrateSettingsUI(data);
    if ('<?php echo $activeTab; ?>' === 'backup') {
      loadBackups();
      loadAuditLogs();
    }
  } catch (e) {
    showToast('Network Error', 'Failed to reach settings API.', 'error');
  }
}

function hydrateSettingsUI(data) {
  const h = data.hospital || {};
  const s = data.settings || {};
  const sys = data.system_state || {};

  // Tab 1: Hospital
  document.getElementById('hp-name').value = h.name || '';
  document.getElementById('hp-city').value = h.city || '';
  document.getElementById('hp-tagline').value = h.tagline || '';
  document.getElementById('hp-phone').value = h.phone || '';
  document.getElementById('hp-email').value = h.email || '';
  document.getElementById('hp-opd-hours').value = h.opd_hours || '';
  document.getElementById('hp-emerg-hours').value = h.emergency_hours || '';
  document.getElementById('hp-reg').value = h.registration_no || '';
  document.getElementById('hp-gst').value = h.gst_no || '';
  document.getElementById('hp-address').value = h.address || '';
  document.getElementById('hp-confirmed').checked = !!h.profile_confirmed;
  document.getElementById('hp-logo-preview').src = h.logo_url || 'images/Logo.png';

  // Tab 2: Departments
  const depts = data.departments || [];
  document.getElementById('dept-count-pill').textContent = depts.length;
  document.getElementById('dept-tbody').innerHTML = depts.map(d => `
    <tr class="hover:bg-[#FAF7F2]">
      <td class="px-3 py-2.5 font-bold text-[#182026]"><i class="fa-solid ${esc(d.icon)} text-[#A8432A] mr-2"></i>${esc(d.name)}</td>
      <td class="px-3 py-2.5 cp-num">${d.sort_order}</td>
      <td class="px-3 py-2.5 cp-num">${d.doctor_count}</td>
      <td class="px-3 py-2.5"><span class="cp-pill ${d.is_active ? 'bg-[#E7F5F1] text-[#0F6B58]' : 'bg-[#FAF7F2] text-[#5C6470]'}">${d.is_active ? 'Active' : 'Inactive'}</span></td>
      <td class="px-3 py-2.5 text-right space-x-1">
        <button type="button" onclick='editDepartment(${JSON.stringify(d)})' class="px-2.5 py-1 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] font-bold hover:bg-[#EFE9DF]">Edit</button>
        <button type="button" onclick="deleteDepartment('${esc(d.id)}')" class="px-2.5 py-1 rounded-lg bg-[#FEE2E2] text-[#C81E1E] font-bold hover:bg-[#FCA5A5]">Delete</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="5" class="px-3 py-6 text-center text-[#5C6470]">No departments found.</td></tr>';

  // Tab 3: Appointments & Queue
  document.getElementById('st-online-booking').checked = sys.online_booking_enabled === 1;
  document.getElementById('st-line-running').checked = sys.line_running === 1;
  document.getElementById('st-public-captcha').checked = (s.allow_public_captcha ?? '1') === '1';
  document.getElementById('st-tv-names').checked = (s.tv_show_patient_name ?? '1') === '1';
  document.getElementById('st-lead-min').value = s.booking_slot_lead_minutes || '15';
  document.getElementById('st-max-days').value = s.booking_max_days_ahead || '14';
  document.getElementById('st-cutoff').value = s.booking_same_day_cutoff || '21:00';
  document.getElementById('st-tv-refresh').value = s.tv_refresh_seconds || '15';
  document.getElementById('st-closed-msg').value = s.booking_closed_message || sys.booking_closed_message || '';

  // Tab 4: Billing & Tariffs
  const charges = data.charges || [];
  document.getElementById('charge-count-pill').textContent = charges.length;
  document.getElementById('charges-tbody').innerHTML = charges.map(c => `
    <tr class="hover:bg-[#FAF7F2]">
      <td class="px-3 py-2.5 font-bold text-[#182026]">${esc(c.charge_name)}</td>
      <td class="px-3 py-2.5 cp-mono text-[#5C6470]">${esc(c.charge_type)}</td>
      <td class="px-3 py-2.5">
        <input type="number" step="0.01" min="0" value="${Number(c.amount).toFixed(2)}" onchange="updateChargeAmount(${c.id}, this.value)" class="cp-input cp-num !py-1 !px-2 w-24 !text-xs" />
      </td>
      <td class="px-3 py-2.5">
        <button type="button" onclick="toggleCharge(${c.id}, ${c.is_active ? 0 : 1})" class="cp-pill cursor-pointer ${c.is_active ? 'bg-[#E7F5F1] text-[#0F6B58]' : 'bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC]'}">${c.is_active ? 'Active' : 'Paused'}</button>
      </td>
      <td class="px-3 py-2.5 text-right">
        <button type="button" onclick="deleteCharge(${c.id})" class="px-2.5 py-1 rounded-lg bg-[#FEE2E2] text-[#C81E1E] font-bold">Delete</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="5" class="px-3 py-6 text-center text-[#5C6470]">No tariff rows configured.</td></tr>';

  document.getElementById('st-inv-prefix').value = s.invoice_prefix || 'INV';
  document.getElementById('st-currency').value = s.currency_symbol || 'INR';
  document.getElementById('st-tax-pct').value = s.tax_percent || '0';
  document.getElementById('st-pdf-footer').value = s.pdf_footer_text || '';
  document.getElementById('st-pdf-qr').checked = (s.pdf_show_qr ?? '1') === '1';
  document.getElementById('st-pdf-sig').checked = (s.pdf_show_signature_line ?? '1') === '1';

  // Tab 5: Geofences & Attendance
  const gfs = data.geofences || [];
  document.getElementById('geofence-list').innerHTML = gfs.map(g => `
    <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex items-center justify-between gap-2 text-xs">
      <div>
        <div class="font-extrabold text-[#182026]">${esc(g.name)} <span class="cp-pill bg-white border border-[#E2D9CC] ml-1 cp-num">${g.radius_meters}m</span></div>
        <div class="text-[11px] cp-mono text-[#5C6470]">${g.latitude}, ${g.longitude}</div>
      </div>
      <div class="flex gap-1.5">
        <button type="button" onclick='editGeofence(${JSON.stringify(g)})' class="px-2.5 py-1 rounded-lg bg-white border border-[#E2D9CC] font-bold">Edit</button>
        <button type="button" onclick="deleteGeofence(${g.id})" class="px-2.5 py-1 rounded-lg bg-[#FEE2E2] text-[#C81E1E] font-bold">Del</button>
      </div>
    </div>`).join('') || '<div class="text-xs text-[#5C6470]">No geofence zones configured yet.</div>';

  document.getElementById('st-face-thresh').value = s.selfie_match_threshold || '0.50';
  document.getElementById('st-shift-grace').value = s.shift_grace_minutes || '15';
  document.getElementById('st-checkout-min').value = s.selfie_checkout_min_seconds || '600';
  document.getElementById('st-halfday-sec').value = s.selfie_halfday_seconds || '14400';

  // Tab 6: Security
  document.getElementById('st-force-pin').checked = (s.force_pin_on_college_switch ?? '1') === '1';
  document.getElementById('st-hide-plain').checked = (s.hide_plaintext_passwords ?? '1') === '1';
  document.getElementById('st-idle-min').value = s.session_idle_timeout_minutes || '0';
  document.getElementById('sec-plain-count').textContent = data.security_stats?.staff_with_plaintext_passwords ?? 0;

  // Tab 7: AI Config
  const ai = data.ai_config || {};
  document.getElementById('ai-mode-badge').textContent = sys.system_mode || 'client';
  document.getElementById('ai-provider').value = ai.provider || 'ollama';
  document.getElementById('ai-model').value = ai.model_name || 'hms-ai:latest';
  document.getElementById('ai-med-model').value = ai.medical_model || '';
  document.getElementById('ai-ollama-url').value = ai.ollama_url || 'http://localhost:11434';
  document.getElementById('ai-max-tokens').value = ai.max_tokens || 1200;
  document.getElementById('ai-temp').value = ai.temperature ?? 0.20;
  document.getElementById('ai-enabled').checked = ai.enabled != 0;
}

async function saveHospitalProfile(e) {
  e.preventDefault();
  const payload = {
    action: 'save_hospital_profile',
    name: document.getElementById('hp-name').value.trim(),
    city: document.getElementById('hp-city').value.trim(),
    tagline: document.getElementById('hp-tagline').value.trim(),
    phone: document.getElementById('hp-phone').value.trim(),
    email: document.getElementById('hp-email').value.trim(),
    opd_hours: document.getElementById('hp-opd-hours').value.trim(),
    emergency_hours: document.getElementById('hp-emerg-hours').value.trim(),
    registration_no: document.getElementById('hp-reg').value.trim(),
    gst_no: document.getElementById('hp-gst').value.trim(),
    address: document.getElementById('hp-address').value.trim(),
    profile_confirmed: document.getElementById('hp-confirmed').checked ? 1 : 0
  };
  const res = await fetch('api/settings.php?action=save_hospital_profile', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload)
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Saved' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') loadAllSettings();
}

async function uploadHospitalLogo(input) {
  if (!input.files || !input.files[0]) return;
  const fd = new FormData();
  fd.append('action', 'upload_logo');
  fd.append('logo', input.files[0]);
  const res = await fetch('api/settings.php?action=upload_logo', { method: 'POST', body: fd });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Logo Saved' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') {
    document.getElementById('hp-logo-preview').src = data.logo_url;
  }
  input.value = '';
}

async function removeHospitalLogo() {
  const res = await fetch('api/settings.php?action=remove_logo', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({action:'remove_logo'})
  });
  const data = await res.json();
  if (data.status === 'success') {
    document.getElementById('hp-logo-preview').src = data.logo_url;
    showToast('Reset', data.message, 'success');
  }
}

function editDepartment(d) {
  document.getElementById('dept-form-title').textContent = 'Edit Department';
  document.getElementById('dept-id').value = d.id;
  document.getElementById('dept-name').value = d.name;
  document.getElementById('dept-icon').value = d.icon || 'fa-stethoscope';
  document.getElementById('dept-order').value = d.sort_order || 0;
  document.getElementById('dept-active').checked = !!d.is_active;
}

function resetDeptForm() {
  document.getElementById('dept-form-title').textContent = 'Add Department';
  document.getElementById('dept-id').value = '';
  document.getElementById('dept-name').value = '';
  document.getElementById('dept-icon').value = 'fa-stethoscope';
  document.getElementById('dept-order').value = '0';
  document.getElementById('dept-active').checked = true;
}

async function saveDepartment(e) {
  e.preventDefault();
  const payload = {
    action: 'save_department',
    id: document.getElementById('dept-id').value.trim(),
    name: document.getElementById('dept-name').value.trim(),
    icon: document.getElementById('dept-icon').value.trim(),
    sort_order: parseInt(document.getElementById('dept-order').value || '0', 10),
    is_active: document.getElementById('dept-active').checked ? 1 : 0
  };
  const res = await fetch('api/settings.php?action=save_department', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload)
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Department Saved' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') { resetDeptForm(); loadAllSettings(); }
}

async function deleteDepartment(id) {
  const res = await fetch('api/settings.php?action=delete_department', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({action:'delete_department', id})
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Deleted' : 'Blocked', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') loadAllSettings();
}

async function saveSettingsGroup(e, group) {
  e.preventDefault();
  let settings = {};
  if (group === 'appointments') {
    settings = {
      online_booking_enabled: document.getElementById('st-online-booking').checked ? '1' : '0',
      line_running: document.getElementById('st-line-running').checked ? '1' : '0',
      allow_public_captcha: document.getElementById('st-public-captcha').checked ? '1' : '0',
      tv_show_patient_name: document.getElementById('st-tv-names').checked ? '1' : '0',
      booking_slot_lead_minutes: document.getElementById('st-lead-min').value,
      booking_max_days_ahead: document.getElementById('st-max-days').value,
      booking_same_day_cutoff: document.getElementById('st-cutoff').value,
      tv_refresh_seconds: document.getElementById('st-tv-refresh').value,
      booking_closed_message: document.getElementById('st-closed-msg').value.trim()
    };
  } else if (group === 'billing') {
    settings = {
      invoice_prefix: document.getElementById('st-inv-prefix').value.trim() || 'INV',
      currency_symbol: document.getElementById('st-currency').value.trim() || 'INR',
      tax_percent: document.getElementById('st-tax-pct').value || '0',
      pdf_footer_text: document.getElementById('st-pdf-footer').value.trim(),
      pdf_show_qr: document.getElementById('st-pdf-qr').checked ? '1' : '0',
      pdf_show_signature_line: document.getElementById('st-pdf-sig').checked ? '1' : '0'
    };
  } else if (group === 'attendance') {
    settings = {
      selfie_match_threshold: document.getElementById('st-face-thresh').value,
      shift_grace_minutes: document.getElementById('st-shift-grace').value,
      selfie_checkout_min_seconds: document.getElementById('st-checkout-min').value,
      selfie_halfday_seconds: document.getElementById('st-halfday-sec').value
    };
  } else if (group === 'security') {
    settings = {
      force_pin_on_college_switch: document.getElementById('st-force-pin').checked ? '1' : '0',
      hide_plaintext_passwords: document.getElementById('st-hide-plain').checked ? '1' : '0',
      session_idle_timeout_minutes: document.getElementById('st-idle-min').value
    };
  }

  const res = await fetch('api/settings.php?action=save_group_settings', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({action:'save_group_settings', group, settings})
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Settings Saved' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') loadAllSettings();
}

async function addTariffCharge(e) {
  e.preventDefault();
  const res = await fetch('api/charges.php?action=add', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      charge_type: document.getElementById('new-charge-type').value.trim(),
      charge_name: document.getElementById('new-charge-name').value.trim(),
      amount: document.getElementById('new-charge-amt').value
    })
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Charge Added' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') { e.target.reset(); loadAllSettings(); }
}

async function updateChargeAmount(id, amount) {
  const res = await fetch('api/charges.php?action=update', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id, amount })
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Updated' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
}

async function toggleCharge(id, is_active) {
  const res = await fetch('api/charges.php?action=toggle', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id, is_active })
  });
  const data = await res.json();
  if (data.status === 'success') loadAllSettings();
}

async function deleteCharge(id) {
  const res = await fetch('api/charges.php?action=delete', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id })
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Deleted' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') loadAllSettings();
}

function editGeofence(g) {
  document.getElementById('gf-id').value = g.id;
  document.getElementById('gf-name').value = g.name;
  document.getElementById('gf-lat').value = g.latitude;
  document.getElementById('gf-lng').value = g.longitude;
  document.getElementById('gf-radius').value = g.radius_meters;
}

function fillCurrentGps() {
  if (!navigator.geolocation) { showToast('GPS Error', 'Geolocation unavailable in this browser.', 'error'); return; }
  navigator.geolocation.getCurrentPosition(pos => {
    document.getElementById('gf-lat').value = pos.coords.latitude.toFixed(6);
    document.getElementById('gf-lng').value = pos.coords.longitude.toFixed(6);
    showToast('GPS Acquired', 'Coordinates populated cleanly.', 'success');
  }, err => showToast('GPS Error', err.message, 'error'));
}

async function saveGeofence(e) {
  e.preventDefault();
  const payload = {
    action: 'save_geofence',
    id: document.getElementById('gf-id').value || 0,
    name: document.getElementById('gf-name').value.trim(),
    latitude: document.getElementById('gf-lat').value,
    longitude: document.getElementById('gf-lng').value,
    radius_meters: document.getElementById('gf-radius').value
  };
  const res = await fetch('api/settings.php?action=save_geofence', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload)
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Zone Saved' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') { e.target.reset(); document.getElementById('gf-id').value = ''; loadAllSettings(); }
}

async function deleteGeofence(id) {
  const res = await fetch('api/settings.php?action=delete_geofence', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({action:'delete_geofence', id})
  });
  const data = await res.json();
  if (data.status === 'success') { showToast('Removed', data.message, 'success'); loadAllSettings(); }
}

async function changeCollegePin(e) {
  e.preventDefault();
  const res = await fetch('api/settings.php?action=change_college_pin', {
    method: 'POST', headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      action: 'change_college_pin',
      current_pin: document.getElementById('pin-current').value,
      new_pin: document.getElementById('pin-new').value
    })
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'PIN Updated' : 'Error', data.message, data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') e.target.reset();
}

async function purgePlaintextPasswords() {
  const res = await fetch('api/settings.php?action=purge_plaintext_passwords', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({action:'purge_plaintext_passwords'})
  });
  const data = await res.json();
  showToast('Hygiene Complete', data.message, 'success');
  loadAllSettings();
}

async function saveAiConfig(e) {
  e.preventDefault();
  const res = await fetch('api/ai_train_api.php?action=save_ai_config', {
    method: 'POST', headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      action: 'save_ai_config',
      enabled: document.getElementById('ai-enabled').checked ? 1 : 0,
      provider: document.getElementById('ai-provider').value,
      model_name: document.getElementById('ai-model').value.trim(),
      medical_model: document.getElementById('ai-med-model').value.trim(),
      ollama_url: document.getElementById('ai-ollama-url').value.trim(),
      max_tokens: parseInt(document.getElementById('ai-max-tokens').value || '1200', 10),
      temperature: parseFloat(document.getElementById('ai-temp').value || '0.20')
    })
  });
  const data = await res.json();
  const ok = data.status === 'success' || data.success;
  showToast(ok ? 'AI Saved' : 'Error', data.message || data.error || 'Done', ok ? 'success' : 'error');
}

async function loadBackups() {
  const el = document.getElementById('backup-list');
  try {
    const res = await fetch('api/backup.php?action=list_backups');
    const data = await res.json();
    const list = data.backups || [];
    el.innerHTML = list.map(b => `
      <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] flex flex-wrap items-center justify-between gap-2">
        <div>
          <div class="font-bold text-[#182026] cp-mono">${esc(b.filename || b.name)}</div>
          <div class="text-[11px] text-[#5C6470]">${esc(b.size_formatted || b.size || '')} · ${esc(b.time_ago || b.date || '')}</div>
        </div>
        <a href="api/backup.php?action=download&file=${encodeURIComponent(b.filename || b.name)}" class="cp-btn cp-btn-secondary !min-h-[34px] !text-xs"><i class="fa-solid fa-download"></i><span>Download .SQL</span></a>
      </div>`).join('') || '<div class="text-[#5C6470] py-2">No backups created yet. Click Generate SQL Backup to create one.</div>';
  } catch (e) {
    el.innerHTML = '<div class="text-[#C81E1E]">Could not fetch backups list.</div>';
  }
}

async function createNewBackup() {
  const res = await fetch('api/backup.php?action=create_backup', {
    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({action:'create_backup'})
  });
  const data = await res.json();
  showToast(data.status === 'success' ? 'Backup Created' : 'Error', data.message || 'Done', data.status === 'success' ? 'success' : 'error');
  if (data.status === 'success') loadBackups();
}

async function loadAuditLogs() {
  const src = document.getElementById('audit-source').value;
  const q = document.getElementById('audit-search').value.trim();
  const res = await fetch(`api/settings.php?action=get_audit_logs&source=${encodeURIComponent(src)}&q=${encodeURIComponent(q)}`);
  const data = await res.json();
  const tbody = document.getElementById('audit-tbody');
  const rows = data.logs || [];
  tbody.innerHTML = rows.map(r => `
    <tr class="hover:bg-[#FAF7F2]">
      <td class="px-3 py-2 cp-mono text-[#5C6470] whitespace-nowrap">${esc(r.created_at)}</td>
      <td class="px-3 py-2 font-bold text-[#182026]">${esc(r.actor)}</td>
      <td class="px-3 py-2"><span class="cp-pill bg-[#FAF7F2] border border-[#E2D9CC]">${esc(r.event_type)}</span></td>
      <td class="px-3 py-2 cp-mono">${esc(r.subject)}</td>
      <td class="px-3 py-2 max-w-xs truncate" title="${esc(r.details)}">${esc(r.details)}</td>
      <td class="px-3 py-2 cp-mono text-[#5C6470]">${esc(r.ip_address || '')}</td>
    </tr>`).join('') || '<tr><td colspan="6" class="px-3 py-6 text-center text-[#5C6470]">No audit log entries match your filter.</td></tr>';
}

document.addEventListener('DOMContentLoaded', loadAllSettings);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
