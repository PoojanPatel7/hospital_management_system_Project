<?php
require_once 'db.php';
require_once 'auth.php';

// Only admins can access this page
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'staff') {
    header("Location: dashboard.php");
    exit;
}

$pageTitle = "Staff Accounts & Access Management";
include 'includes/header.php';
?>

<style>
  .cp-matrix-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 22px;
    border-radius: 9999px;
    background-color: #E2D9CC;
    border: 1px solid #CBBFA9;
    transition: background-color 160ms cubic-bezier(0.2, 0.8, 0.2, 1), border-color 160ms cubic-bezier(0.2, 0.8, 0.2, 1);
    cursor: pointer;
  }
  .cp-matrix-switch::after {
    content: "";
    position: absolute;
    left: 2px;
    top: 50%;
    width: 16px;
    height: 16px;
    border-radius: 9999px;
    background-color: #FFFFFF;
    border: 1px solid #CBBFA9;
    transform: translateY(-50%) translateX(0);
    transition: transform 160ms cubic-bezier(0.2, 0.8, 0.2, 1), border-color 160ms ease;
    box-shadow: 0 1px 2px rgba(24, 32, 38, 0.14);
  }
  .cp-matrix-input:checked + .cp-matrix-switch {
    background-color: #A8432A;
    border-color: #8F3721;
  }
  .cp-matrix-input.cp-matrix-danger:checked + .cp-matrix-switch {
    background-color: #C81E1E;
    border-color: #A81717;
  }
  .cp-matrix-input:checked + .cp-matrix-switch::after {
    transform: translateY(-50%) translateX(16px);
    border-color: #FFFFFF;
  }
  .cp-matrix-input:focus-visible + .cp-matrix-switch {
    outline: 2px solid #A8432A;
    outline-offset: 2px;
  }
  .cp-matrix-input:disabled + .cp-matrix-switch {
    opacity: 0.5;
    cursor: not-allowed;
  }
</style>

<div class="max-w-[1640px] mx-auto pb-14 space-y-5 sm:space-y-6">

  <!-- ================= ARCHITECTURAL HERO HEADER ================= -->
  <section class="cp-card p-5 sm:p-6 bg-white border-[#E2D9CC] flex flex-col lg:flex-row lg:items-center justify-between gap-5" data-cp-enter>
    <div class="space-y-2 max-w-3xl">
      <div class="flex flex-wrap items-center gap-2">
        <span class="cp-pill bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] text-[11px] uppercase tracking-wider">
          <i class="fa-solid fa-user-shield"></i>
          <span>Security &amp; RBAC Control</span>
        </span>
        <span class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[11px] cp-num">
          11 Granular Keys
        </span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight leading-tight">
        Staff Accounts &amp; Permission Matrix
      </h1>
      <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
        Manage portal login credentials (Login ID &amp; Password), toggle 11 role-based permissions directly in the RBAC matrix, apply instant presets, or block compromised accounts.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
      <a href="staff.php" class="cp-btn cp-btn-secondary min-h-[44px]" title="Go to Staff Directory">
        <i class="fa-solid fa-id-card-clip text-[#A8432A]"></i>
        <span>Staff Directory</span>
      </a>
      <button type="button" onclick="openNewStaffUserModal()" class="cp-btn cp-btn-primary min-h-[44px]">
        <i class="fa-solid fa-user-plus"></i>
        <span>New Staff Account</span>
      </button>
    </div>
  </section>

  <!-- ================= FOCUSABLE ERROR SUMMARY BANNER ================= -->
  <div id="perm-error-summary" role="alert" tabindex="-1" class="hidden cp-card p-4 bg-[#FEE2E2] !border-[#FCA5A5] flex items-start justify-between gap-3">
    <div class="flex items-start gap-3">
      <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 text-base shrink-0"></i>
      <div>
        <h2 class="text-xs sm:text-sm font-extrabold text-[#991B1B]">Permission Update Issue</h2>
        <p id="perm-error-text" class="text-xs text-[#7F1D1D] font-medium mt-0.5"></p>
      </div>
    </div>
    <button type="button" onclick="hidePermError()" class="w-9 h-9 rounded-lg text-[#991B1B] hover:bg-white/70 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Dismiss error alert">
      <i class="fa-solid fa-xmark text-xs"></i>
    </button>
  </div>

  <!-- ================= KPI STATS CARDS ================= -->
  <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" data-cp-enter>
    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex items-center justify-between gap-3">
      <div class="min-w-0">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#5C6470]">Total Staff Accounts</p>
        <h3 id="stat-total-staff" class="text-2xl sm:text-3xl font-extrabold text-[#182026] cp-num mt-1">--</h3>
        <p class="text-[11px] text-[#4B5563] font-semibold mt-0.5"><span id="stat-portal-users" class="font-bold text-[#A8432A] cp-num">--</span></p>
      </div>
      <div class="w-11 h-11 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#182026] flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-users"></i>
      </div>
    </div>

    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex items-center justify-between gap-3">
      <div class="min-w-0">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F6B58]">Active Logins</p>
        <h3 id="stat-active-staff" class="text-2xl sm:text-3xl font-extrabold text-[#0F6B58] cp-num mt-1">--</h3>
        <p class="text-[11px] text-[#4B5563] font-medium mt-0.5">Permitted to sign in</p>
      </div>
      <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-circle-check"></i>
      </div>
    </div>

    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex items-center justify-between gap-3">
      <div class="min-w-0">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#B45309]">Upload-Only Staff</p>
        <h3 id="stat-upload-only" class="text-2xl sm:text-3xl font-extrabold text-[#B45309] cp-num mt-1">--</h3>
        <p class="text-[11px] text-[#78350F] font-medium mt-0.5">File viewing disabled</p>
      </div>
      <div class="w-11 h-11 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-cloud-arrow-up"></i>
      </div>
    </div>

    <div class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex items-center justify-between gap-3">
      <div class="min-w-0">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#C81E1E]">Blocked / Suspended</p>
        <h3 id="stat-blocked-staff" class="text-2xl sm:text-3xl font-extrabold text-[#C81E1E] cp-num mt-1">--</h3>
        <p class="text-[11px] text-[#7F1D1D] font-medium mt-0.5">Login restricted</p>
      </div>
      <div class="w-11 h-11 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-user-slash"></i>
      </div>
    </div>
  </section>

  <!-- ================= SEARCH & FILTER CONTROLS ================= -->
  <section class="cp-card p-4 sm:p-5 bg-white border-[#E2D9CC] flex flex-col lg:flex-row gap-3 items-stretch lg:items-center justify-between" data-cp-enter>
    <div class="relative flex-1 lg:max-w-sm">
      <label for="search-staff-input" class="sr-only">Search staff by name, code, or username</label>
      <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
      <input
        type="text"
        id="search-staff-input"
        oninput="filterStaffCards()"
        placeholder="Search staff name, code, username..."
        class="cp-input !pl-9 !pr-4 !text-xs sm:!text-sm"
      />
    </div>

    <div class="grid grid-cols-2 sm:flex items-center gap-2 flex-wrap">
      <select id="filter-role" onchange="filterStaffCards()" aria-label="Filter by staff role" class="cp-input !w-auto !min-w-[130px] !py-2 !text-xs font-bold">
        <option value="">All Roles</option>
        <option value="Nurse">Nurses</option>
        <option value="Technician">Lab / Radiology</option>
        <option value="Receptionist">Receptionists</option>
        <option value="Pharmacist">Pharmacists</option>
        <option value="Doctor">Doctors</option>
        <option value="Upload">Upload-Only Staff</option>
      </select>

      <select id="filter-status" onchange="filterStaffCards()" aria-label="Filter by account status" class="cp-input !w-auto !min-w-[130px] !py-2 !text-xs font-bold">
        <option value="">All Statuses</option>
        <option value="Active">Active Only</option>
        <option value="Blocked">Blocked Only</option>
        <option value="Suspended">Suspended Only</option>
      </select>

      <select id="filter-access" onchange="filterStaffCards()" aria-label="Filter by file access level" class="cp-input !w-auto !min-w-[155px] !py-2 !text-xs font-bold col-span-2 sm:col-span-1">
        <option value="">All Access Types</option>
        <option value="upload_only">Upload-Only (Restricted)</option>
        <option value="view_only">View-Only</option>
        <option value="full_access">Full Access</option>
      </select>

      <button type="button" onclick="loadAllStaffAccounts()" class="cp-btn cp-btn-secondary min-h-[44px] col-span-2 sm:col-span-1" title="Refresh staff permissions">
        <i class="fa-solid fa-arrows-rotate text-xs"></i>
        <span>Refresh</span>
      </button>
    </div>
  </section>

  <!-- ================= HIGH-RISK PERMISSION ADVISORY ================= -->
  <div class="p-3.5 sm:p-4 rounded-2xl bg-[#FEF3C7] border border-[#FCD34D] text-[#78350F] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
    <div class="flex items-start sm:items-center gap-2.5">
      <i class="fa-solid fa-shield-halved text-[#B45309] text-sm mt-0.5 sm:mt-0 shrink-0"></i>
      <p class="font-semibold leading-relaxed">
        <strong class="font-extrabold">RBAC Security Notice:</strong> Changes to permission switches and account blocks take effect immediately on the staff member's next request. Keep <span class="font-extrabold text-[#C81E1E]">Delete Files</span> restricted to trusted clinical admins.
      </p>
    </div>
    <span id="matrix-match-count" class="cp-pill bg-white/80 text-[#78350F] border border-[#FCD34D] text-[11px] cp-num shrink-0">0 accounts</span>
  </div>

  <!-- ================= INLINE LOADING SKELETON (NON-BLOCKING) ================= -->
  <div id="staff-perm-loading-skeleton" class="space-y-3" aria-live="polite"></div>

  <!-- ================= DESKTOP RBAC PERMISSION MATRIX TABLE (>= 768px) ================= -->
  <section id="desktop-permission-matrix-wrap" class="hidden md:block cp-card bg-white border-[#E2D9CC] overflow-hidden">
    <div class="px-5 py-3.5 border-b border-[#E2D9CC] bg-[#FAF7F2] flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5">
        <span class="w-8 h-8 rounded-lg bg-[#182026] text-white flex items-center justify-center text-xs">
          <i class="fa-solid fa-table-cells"></i>
        </span>
        <div>
          <h2 class="text-sm font-extrabold text-[#182026]">RBAC Permission Matrix</h2>
          <p class="text-[11px] text-[#5C6470] font-medium">Use Tab and Space to toggle any permission switch directly in the matrix.</p>
        </div>
      </div>
      <div class="flex items-center gap-3 text-[11px] font-bold text-[#4B5563]">
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#A8432A]"></span> Standard Access</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#C81E1E]"></span> High-Risk Delete</span>
      </div>
    </div>

    <div class="overflow-x-auto custom-scrollbar">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="bg-[#FAF7F2] border-b border-[#E2D9CC] text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">
            <th rowspan="2" class="py-3 px-4 border-r border-[#E2D9CC] min-w-[250px] text-[#182026]">Staff Member &amp; Portal Login</th>
            <th colspan="4" class="py-2 px-2 text-center border-r border-[#E2D9CC] text-[#182026] bg-[#FAF7F2]">Patient Care</th>
            <th colspan="3" class="py-2 px-2 text-center border-r border-[#E2D9CC] text-[#0F6B58] bg-[#E7F5F1]/60">Scheduling &amp; Docs</th>
            <th colspan="4" class="py-2 px-2 text-center border-r border-[#E2D9CC] text-[#A8432A] bg-[#FCEEE9]/60">Clinical Files</th>
            <th rowspan="2" class="py-3 px-4 text-right min-w-[175px] text-[#182026]">Preset &amp; Actions</th>
          </tr>
          <tr class="bg-[#FAF7F2] border-b border-[#E2D9CC] text-[10px] font-bold text-[#4B5563]">
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="View Patients">View Pt</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="Edit Patients">Edit Pt</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="Assign OPD Tokens">Tokens</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap border-r border-[#E2D9CC]" title="Online Telehealth Consult">Consult</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="Manage Appointments">Appts</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="Generate QR Health Cards">QR Card</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap border-r border-[#E2D9CC]" title="Export Invoices & PDFs">PDF</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="Browse Medical Files">View File</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="Upload File Attachments">Upload</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap" title="Edit Document Metadata">Edit File</th>
            <th class="py-2 px-1.5 text-center whitespace-nowrap border-r border-[#E2D9CC] text-[#C81E1E]" title="Delete Records (High Risk)">Delete</th>
          </tr>
        </thead>
        <tbody id="staff-matrix-tbody" class="divide-y divide-[#E2D9CC]">
          <!-- Populated dynamically -->
        </tbody>
      </table>
    </div>
  </section>

  <!-- ================= MOBILE STAFF PERMISSION ACCORDIONS (< 768px) ================= -->
  <section id="staff-mobile-accordions" class="md:hidden space-y-3" aria-label="Mobile Staff Permissions">
    <!-- Populated dynamically -->
  </section>

  <!-- Empty State Container (Shared) -->
  <div id="staff-empty-state" class="hidden cp-card py-12 px-6 text-center bg-white border-[#E2D9CC]">
    <div class="w-12 h-12 rounded-2xl bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] flex items-center justify-center text-xl mx-auto mb-3">
      <i class="fa-solid fa-user-slash"></i>
    </div>
    <p class="text-sm font-extrabold text-[#182026]">No staff accounts match your filters.</p>
    <p class="text-xs text-[#5C6470] mt-1">Clear the search box or adjust role/status filters to view all staff.</p>
  </div>

</div>

<!-- ================= QUICK CREDENTIAL EDIT MODAL ================= -->
<div id="modal-edit-credentials" class="hidden fixed inset-0 z-[140] flex items-center justify-center p-4 bg-[#182026]/60 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="cred-modal-title">
  <div class="cp-card bg-white rounded-2xl max-w-md w-full p-6 relative shadow-2xl border border-[#E2D9CC]">
    <button type="button" onclick="closeEditCredentialsModal()" aria-label="Close credentials modal" class="absolute top-4 right-4 text-[#4B5563] hover:text-[#182026] w-9 h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-center gap-3 mb-4 pb-3 border-b border-[#E2D9CC] pr-8">
      <div class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center text-base font-bold shrink-0">
        <i class="fa-solid fa-key"></i>
      </div>
      <div class="min-w-0">
        <h3 id="cred-modal-title" class="text-base font-extrabold text-[#182026]">Manage Login Credentials</h3>
        <p id="cred-modal-staff-name" class="text-xs text-[#5C6470] font-semibold truncate">Staff Member</p>
      </div>
    </div>

    <form id="form-edit-credentials" onsubmit="saveStaffCredentials(event)" class="space-y-4">
      <input type="hidden" id="cred-staff-id" value="">

      <div>
        <label for="cred-username" class="block text-xs font-extrabold text-[#182026] mb-1.5">Username / Login ID *</label>
        <div class="relative">
          <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
          <input type="text" id="cred-username" required class="cp-input !pl-9 cp-mono !text-xs font-bold">
        </div>
      </div>

      <div>
        <label for="cred-password" class="block text-xs font-extrabold text-[#182026] mb-1.5">Password *</label>
        <div class="relative">
          <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
          <input type="text" id="cred-password" required placeholder="Leave unchanged or enter new" class="cp-input !pl-9 !pr-24 cp-mono !text-xs font-bold">
          <button type="button" onclick="generateRandomPassword()" class="absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1.5 bg-[#FCEEE9] hover:bg-[#F2C9BE]/60 text-[#A8432A] border border-[#F2C9BE] text-[11px] font-extrabold rounded-lg transition cursor-pointer">
            Generate
          </button>
        </div>
      </div>

      <div>
        <label for="cred-status" class="block text-xs font-extrabold text-[#182026] mb-1.5">Account Login Status</label>
        <select id="cred-status" class="cp-input !text-xs font-bold">
          <option value="Active">Active (Can log in)</option>
          <option value="Suspended">Suspended (Temporarily restricted)</option>
          <option value="Blocked">Blocked (Login completely disabled)</option>
        </select>
      </div>

      <div class="pt-2 flex flex-col-reverse sm:flex-row gap-2.5">
        <button type="button" onclick="closeEditCredentialsModal()" class="cp-btn cp-btn-secondary flex-1 min-h-[44px]">
          Cancel
        </button>
        <button type="submit" id="btn-save-cred" class="cp-btn cp-btn-primary flex-1 min-h-[44px]">
          <i class="fa-solid fa-floppy-disk"></i>
          <span>Save Credentials</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ================= ACCOUNT STATUS / BLOCK CONFIRMATION MODAL ================= -->
<div id="modal-confirm-status" class="hidden fixed inset-0 z-[150] flex items-center justify-center p-4 bg-[#182026]/60 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="status-confirm-title">
  <div class="cp-card bg-white rounded-2xl max-w-md w-full p-6 relative shadow-2xl border border-[#E2D9CC] space-y-4">
    <button type="button" onclick="closeStatusConfirmModal()" aria-label="Close confirmation dialog" class="absolute top-4 right-4 text-[#4B5563] hover:text-[#182026] w-9 h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center cursor-pointer">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="flex items-start gap-3.5 pr-8">
      <div id="status-confirm-icon-box" class="w-11 h-11 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-lg shrink-0">
        <i id="status-confirm-icon" class="fa-solid fa-ban"></i>
      </div>
      <div>
        <h3 id="status-confirm-title" class="text-base font-extrabold text-[#182026]">Confirm Status Change</h3>
        <p id="status-confirm-subtitle" class="text-xs text-[#4B5563] mt-0.5 font-medium"></p>
      </div>
    </div>

    <div id="status-confirm-banner" class="p-3.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-xs text-[#7F1D1D] font-semibold leading-relaxed"></div>

    <div class="flex flex-col-reverse sm:flex-row gap-2.5 pt-1">
      <button type="button" onclick="closeStatusConfirmModal()" class="cp-btn cp-btn-secondary flex-1 min-h-[44px]">
        Cancel
      </button>
      <button type="button" id="btn-confirm-status-exec" onclick="executeStatusConfirm()" class="cp-btn cp-btn-danger flex-1 min-h-[44px]">
        Confirm
      </button>
    </div>
  </div>
</div>

<?php include 'includes/permissions_modal.php'; ?>

<script src="js/permissions.js"></script>
<script>
let allStaffAccounts = [];
const expandedMobileAccordions = new Set();
const revealedPasswords = new Set();
let pendingStatusAction = null;

const MATRIX_PERMISSION_COLS = [
    { key: 'can_view_patients', label: 'View Patients', shortLabel: 'View Pt', group: 'Patient Care & Operations', icon: 'fa-users' },
    { key: 'can_edit_patients', label: 'Edit Patients', shortLabel: 'Edit Pt', group: 'Patient Care & Operations', icon: 'fa-user-pen' },
    { key: 'can_assign_tokens', label: 'Assign OPD Tokens', shortLabel: 'Tokens', group: 'Patient Care & Operations', icon: 'fa-ticket' },
    { key: 'can_consult_online', label: 'Online Telehealth', shortLabel: 'Consult', group: 'Patient Care & Operations', icon: 'fa-video' },
    { key: 'can_manage_appointments', label: 'Manage Appointments', shortLabel: 'Appts', group: 'Appointments & Scheduling', icon: 'fa-calendar-check' },
    { key: 'can_generate_qr', label: 'Generate QR Cards', shortLabel: 'QR Card', group: 'Appointments & Scheduling', icon: 'fa-qrcode' },
    { key: 'can_download_pdf', label: 'Export Invoices & PDFs', shortLabel: 'PDF', group: 'Appointments & Scheduling', icon: 'fa-file-pdf' },
    { key: 'can_view_files', label: 'Browse Medical Files', shortLabel: 'View File', group: 'Clinical Records & Files', icon: 'fa-eye' },
    { key: 'can_upload', label: 'Upload File Attachments', shortLabel: 'Upload', group: 'Clinical Records & Files', icon: 'fa-cloud-arrow-up' },
    { key: 'can_edit_files', label: 'Edit Document Metadata', shortLabel: 'Edit File', group: 'Clinical Records & Files', icon: 'fa-pen-to-square' },
    { key: 'can_delete_files', label: 'Delete Records', shortLabel: 'Delete', group: 'Clinical Records & Files', icon: 'fa-trash-can', danger: true }
];

function showPermError(msg) {
    const box = document.getElementById('perm-error-summary');
    const txt = document.getElementById('perm-error-text');
    if (txt) txt.textContent = msg;
    if (box) {
        box.classList.remove('hidden');
        box.focus();
    }
}

function hidePermError() {
    const box = document.getElementById('perm-error-summary');
    if (box) box.classList.add('hidden');
}

function showSkeletonIfEmpty() {
    const skel = document.getElementById('staff-perm-loading-skeleton');
    if (!skel || allStaffAccounts.length > 0) return;
    skel.classList.remove('hidden');
    if (window.HospitalPreloader && typeof window.HospitalPreloader.renderSkeleton === 'function') {
        window.HospitalPreloader.renderSkeleton(skel, 'table', 5);
    } else {
        skel.innerHTML = '<div class="cp-skel h-16 w-full rounded-xl"></div><div class="cp-skel h-16 w-full rounded-xl"></div><div class="cp-skel h-16 w-full rounded-xl"></div>';
    }
}

function hideSkeleton() {
    const skel = document.getElementById('staff-perm-loading-skeleton');
    if (skel) {
        skel.classList.add('hidden');
        skel.innerHTML = '';
        skel.removeAttribute('aria-busy');
    }
}

async function loadAllStaffAccounts() {
    hidePermError();
    showSkeletonIfEmpty();
    if (window.HospitalPreloader && typeof window.HospitalPreloader.show === 'function') {
        window.HospitalPreloader.show({
            title: 'Loading RBAC matrix...',
            subtitle: 'Fetching staff accounts, portal logins, and 11-key permissions.',
            onRetry: loadAllStaffAccounts
        });
    }

    try {
        const res = await fetch('api/permissions.php?action=get_all_staff_permissions');
        const data = await res.json();
        hideSkeleton();

        if (data.status === 'success') {
            allStaffAccounts = data.data || [];
            updateKPICards(allStaffAccounts);
            filterStaffCards();
            if (window.HospitalPreloader && typeof window.HospitalPreloader.setSuccess === 'function') {
                window.HospitalPreloader.setSuccess(`Synchronized ${allStaffAccounts.length} staff accounts.`);
            }
        } else {
            const msg = data.message || 'Error fetching staff permissions.';
            showPermError(msg);
            if (window.HospitalPreloader && typeof window.HospitalPreloader.showError === 'function') {
                window.HospitalPreloader.showError({ title: 'Could not load permissions', message: msg, onRetry: loadAllStaffAccounts });
            }
        }
    } catch (err) {
        hideSkeleton();
        console.error('Failed to load staff accounts:', err);
        const msg = 'Unable to connect to permissions service. Verify server connectivity and retry.';
        showPermError(msg);
        if (window.HospitalPreloader && typeof window.HospitalPreloader.showError === 'function') {
            window.HospitalPreloader.showError({ title: 'Network error', message: msg, onRetry: loadAllStaffAccounts });
        }
    }
}

function updateKPICards(list) {
    document.getElementById('stat-total-staff').textContent = list.length;
    const portalUsers = list.filter(s => parseInt(s.is_user) === 1);
    document.getElementById('stat-portal-users').textContent = `${portalUsers.length} active logins`;

    const activeCount = list.filter(s => (s.account_status || 'Active').toLowerCase() === 'active').length;
    document.getElementById('stat-active-staff').textContent = activeCount;

    const uploadOnlyCount = list.filter(s => {
        const p = s.permissions || {};
        return parseInt(p.can_upload || 0) === 1 && parseInt(p.can_view_files || 0) === 0;
    }).length;
    document.getElementById('stat-upload-only').textContent = uploadOnlyCount;

    const blockedCount = list.filter(s => {
        const st = (s.account_status || '').toLowerCase();
        return st === 'blocked' || st === 'suspended';
    }).length;
    document.getElementById('stat-blocked-staff').textContent = blockedCount;
}

function getStatusMeta(status) {
    const st = (status || 'Active').toLowerCase();
    if (st === 'blocked') {
        return {
            label: 'Blocked',
            badge: 'bg-[#FEE2E2] text-[#991B1B] border-[#FCA5A5]',
            avatar: 'bg-[#C81E1E] text-white'
        };
    }
    if (st === 'suspended') {
        return {
            label: 'Suspended',
            badge: 'bg-[#FEF3C7] text-[#78350F] border-[#FCD34D]',
            avatar: 'bg-[#B45309] text-white'
        };
    }
    return {
        label: 'Active',
        badge: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]',
        avatar: 'bg-[#182026] text-white'
    };
}

function countActivePerms(p) {
    let count = 0;
    MATRIX_PERMISSION_COLS.forEach(c => {
        if (parseInt((p || {})[c.key] || 0) === 1) count++;
    });
    return count;
}

function getAccessSummaryPill(p) {
    const canUpload = parseInt((p || {}).can_upload || 0) === 1;
    const canView = parseInt((p || {}).can_view_files || 0) === 1;
    if (canUpload && !canView) {
        return '<span class="cp-pill bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] text-[10px] !py-0.5 !px-2">Upload-Only</span>';
    }
    if (!canUpload && canView) {
        return '<span class="cp-pill bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] text-[10px] !py-0.5 !px-2">View-Only</span>';
    }
    if (canUpload && canView) {
        return '<span class="cp-pill bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] text-[10px] !py-0.5 !px-2">Read &amp; Upload</span>';
    }
    return '<span class="cp-pill bg-[#FEE2E2] text-[#991B1B] border border-[#FCA5A5] text-[10px] !py-0.5 !px-2">No File Access</span>';
}

function renderStaffCards(list) {
    const tbody = document.getElementById('staff-matrix-tbody');
    const mobileWrap = document.getElementById('staff-mobile-accordions');
    const desktopWrap = document.getElementById('desktop-permission-matrix-wrap');
    const emptyState = document.getElementById('staff-empty-state');
    const countBadge = document.getElementById('matrix-match-count');

    if (countBadge) countBadge.textContent = `${list.length} account${list.length === 1 ? '' : 's'}`;

    if (!list.length) {
        if (tbody) tbody.innerHTML = '';
        if (mobileWrap) mobileWrap.innerHTML = '';
        if (desktopWrap) desktopWrap.classList.remove('md:block');
        if (emptyState) emptyState.classList.remove('hidden');
        return;
    }

    if (desktopWrap) desktopWrap.classList.add('md:block');
    if (emptyState) emptyState.classList.add('hidden');

    let desktopHtml = '';
    let mobileHtml = '';

    list.forEach(s => {
        const staffId = parseInt(s.id, 10);
        const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim() || 'Staff Member';
        const initials = (((s.first_name ? s.first_name[0] : 'S') + (s.last_name ? s.last_name[0] : 'T')) || 'ST').toUpperCase();
        const p = s.permissions || {};
        const statusMeta = getStatusMeta(s.account_status);
        const isBlocked = (s.account_status || '').toLowerCase() === 'blocked';
        const username = s.username || 'No login set';
        const plainPwd = s.plain_password || 'staff123';
        const isPwdShown = revealedPasswords.has(staffId);
        const activePerms = countActivePerms(p);
        const isExpanded = expandedMobileAccordions.has(staffId);

        // Desktop Matrix Cells
        let matrixCells = '';
        MATRIX_PERMISSION_COLS.forEach(col => {
            const checked = parseInt(p[col.key] || 0) === 1;
            const borderCls = (col.key === 'can_consult_online' || col.key === 'can_download_pdf' || col.key === 'can_delete_files')
                ? 'border-r border-[#E2D9CC]'
                : '';
            const dangerInputCls = col.danger ? 'cp-matrix-danger' : '';

            matrixCells += `
              <td class="py-3 px-1.5 text-center align-middle ${borderCls}">
                <label class="inline-flex items-center justify-center p-1.5 rounded-lg hover:bg-[#FAF7F2] transition cursor-pointer" title="${escapeHtml(col.label)} for ${escapeHtml(fullName)}">
                  <input
                    type="checkbox"
                    id="matrix-chk-${staffId}-${col.key}"
                    class="sr-only cp-matrix-input ${dangerInputCls}"
                    ${checked ? 'checked' : ''}
                    aria-label="${escapeHtml(col.label)} for ${escapeHtml(fullName)}"
                    onchange="toggleMatrixPermission(${staffId}, '${col.key}', this.checked)"
                  >
                  <span class="cp-matrix-switch" aria-hidden="true"></span>
                </label>
              </td>
            `;
        });

        desktopHtml += `
          <tr id="matrix-row-${staffId}" class="hover:bg-[#FAF7F2]/70 transition">
            <td class="py-3 px-4 border-r border-[#E2D9CC] align-top">
              <div class="flex items-start gap-2.5">
                <div class="w-9 h-9 rounded-xl ${statusMeta.avatar} font-extrabold flex items-center justify-center text-xs shrink-0 mt-0.5">
                  ${escapeHtml(initials)}
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                  <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold text-[#182026] text-xs truncate" title="${escapeHtml(fullName)}">${escapeHtml(fullName)}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border ${statusMeta.badge} shrink-0">${statusMeta.label}</span>
                  </div>
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="cp-mono cp-num text-[10px] font-bold text-[#182026] bg-[#FAF7F2] border border-[#E2D9CC] px-1.5 py-0.5 rounded">${escapeHtml(s.staff_code || 'STF')}</span>
                    <span class="text-[11px] font-semibold text-[#5C6470] truncate max-w-[125px]" title="${escapeHtml(s.role || '')}">${escapeHtml(s.role || 'Staff')}</span>
                    <span id="row-saving-pill-${staffId}" class="hidden text-[10px] font-bold text-[#A8432A]">Saving...</span>
                  </div>
                  <div class="mt-1.5 p-2 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-1 text-[11px]">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-[#5C6470] font-semibold">ID: <strong class="cp-mono text-[#182026]">${escapeHtml(username)}</strong></span>
                      <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="copyToClipboard('${escapeJs(username)}')" class="text-[#5C6470] hover:text-[#182026] p-1 rounded focus-visible:outline-2 focus-visible:outline-[#A8432A]" title="Copy Login ID" aria-label="Copy login ID for ${escapeHtml(fullName)}">
                          <i class="fa-regular fa-copy"></i>
                        </button>
                        <button type="button" onclick="openEditCredentialsById(${staffId})" class="text-[#A8432A] hover:text-[#8F3721] font-extrabold text-[10px] px-1.5 py-0.5 rounded bg-[#FCEEE9] border border-[#F2C9BE] cursor-pointer">
                          Edit Login
                        </button>
                      </div>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-[#5C6470] font-semibold">Pwd: <span id="pwd-display-${staffId}" class="cp-mono font-bold text-[#182026]">${isPwdShown ? escapeHtml(plainPwd) : '••••••••'}</span></span>
                      <div class="flex items-center gap-1 shrink-0">
                        <button type="button" onclick="togglePasswordVisibility(${staffId}, '${escapeJs(plainPwd)}')" class="text-[#5C6470] hover:text-[#182026] p-1 rounded cursor-pointer" title="Show or hide password" aria-label="Toggle password visibility for ${escapeHtml(fullName)}">
                          <i id="pwd-icon-${staffId}" class="fa-regular ${isPwdShown ? 'fa-eye-slash text-[#A8432A]' : 'fa-eye'}"></i>
                        </button>
                        <button type="button" onclick="copyToClipboard('${escapeJs(plainPwd)}')" class="text-[#5C6470] hover:text-[#182026] p-1 rounded cursor-pointer" title="Copy password" aria-label="Copy password for ${escapeHtml(fullName)}">
                          <i class="fa-regular fa-copy"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </td>
            ${matrixCells}
            <td class="py-3 px-3 text-right align-top">
              <div class="flex flex-col items-end gap-2">
                <select aria-label="Apply role preset for ${escapeHtml(fullName)}" onchange="if(this.value){ applyQuickPreset(${staffId}, this.value); this.value=''; }" class="cp-input !min-h-[34px] !py-1 !px-2.5 !text-[11px] font-bold !w-40">
                  <option value="">Quick Preset...</option>
                  <option value="upload_only">Upload Only</option>
                  <option value="view_only">View Only</option>
                  <option value="upload_view">Upload &amp; View</option>
                  <option value="reception">Receptionist</option>
                  <option value="lab_tech">Lab Technician</option>
                  <option value="doctor">Doctor</option>
                  <option value="full_access">Full Admin</option>
                </select>
                <div class="flex items-center justify-end gap-1.5">
                  <button type="button" onclick="openPermissionsModal(${staffId}, '${escapeJs(fullName)}', '${escapeJs(s.staff_code || '')}')" class="cp-btn cp-btn-ink !min-h-[34px] !py-1 !px-2.5 !text-[11px]" title="Open Full Permissions Modal">
                    <i class="fa-solid fa-sliders"></i>
                    <span>Modal</span>
                  </button>
                  <button type="button" onclick="toggleStaffBlock(${staffId}, '${escapeJs(s.account_status || 'Active')}')" class="cp-btn !min-h-[34px] !py-1 !px-2.5 !text-[11px] border ${isBlocked ? 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2] hover:bg-[#D4EDE6]' : 'bg-[#FEE2E2] text-[#991B1B] border-[#FCA5A5] hover:bg-[#FECACA]'}">
                    ${isBlocked ? '<i class="fa-solid fa-lock-open"></i> Unblock' : '<i class="fa-solid fa-ban"></i> Block'}
                  </button>
                </div>
              </div>
            </td>
          </tr>
        `;

        // Mobile Accordion Cards (< 768px)
        const groups = {};
        MATRIX_PERMISSION_COLS.forEach(c => {
            if (!groups[c.group]) groups[c.group] = [];
            groups[c.group].push(c);
        });

        let mobileSwitchesHtml = '';
        Object.keys(groups).forEach(gName => {
            mobileSwitchesHtml += `
              <div class="space-y-1.5 pt-2">
                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">${escapeHtml(gName)}</div>
                <div class="divide-y divide-[#E2D9CC] rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] overflow-hidden">
            `;
            groups[gName].forEach(col => {
                const checked = parseInt(p[col.key] || 0) === 1;
                const dangerInputCls = col.danger ? 'cp-matrix-danger' : '';
                mobileSwitchesHtml += `
                  <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 min-h-[48px] bg-white hover:bg-[#FAF7F2] transition cursor-pointer">
                    <span class="flex items-center gap-2.5 min-w-0">
                      <span class="w-8 h-8 rounded-lg ${col.danger ? 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]' : 'bg-[#FAF7F2] text-[#182026] border-[#E2D9CC]'} border flex items-center justify-center text-xs shrink-0">
                        <i class="fa-solid ${col.icon}"></i>
                      </span>
                      <span class="text-xs font-bold ${col.danger ? 'text-[#991B1B]' : 'text-[#182026]'} truncate">
                        ${escapeHtml(col.label)}
                        ${col.danger ? '<span class="ml-1 text-[9px] uppercase font-extrabold px-1.5 py-0.5 rounded bg-[#FEE2E2] text-[#991B1B] border border-[#FCA5A5]">High Risk</span>' : ''}
                      </span>
                    </span>
                    <span class="shrink-0 flex items-center">
                      <input
                        type="checkbox"
                        id="mobile-chk-${staffId}-${col.key}"
                        class="sr-only cp-matrix-input ${dangerInputCls}"
                        ${checked ? 'checked' : ''}
                        aria-label="${escapeHtml(col.label)} for ${escapeHtml(fullName)}"
                        onchange="toggleMatrixPermission(${staffId}, '${col.key}', this.checked)"
                      >
                      <span class="cp-matrix-switch" aria-hidden="true"></span>
                    </span>
                  </label>
                `;
            });
            mobileSwitchesHtml += `</div></div>`;
        });

        mobileHtml += `
          <article class="cp-card bg-white border-[#E2D9CC] overflow-hidden">
            <div class="p-4 space-y-3">
              <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-11 h-11 rounded-xl ${statusMeta.avatar} font-extrabold flex items-center justify-center text-sm shrink-0">
                    ${escapeHtml(initials)}
                  </div>
                  <div class="min-w-0">
                    <h3 class="font-extrabold text-[#182026] text-sm truncate">${escapeHtml(fullName)}</h3>
                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                      <span class="cp-mono cp-num text-[10px] font-bold text-[#182026] bg-[#FAF7F2] border border-[#E2D9CC] px-1.5 py-0.5 rounded">${escapeHtml(s.staff_code || 'STF')}</span>
                      <span class="text-xs font-semibold text-[#5C6470] truncate">${escapeHtml(s.role || 'Staff')}</span>
                    </div>
                  </div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold border ${statusMeta.badge} shrink-0">${statusMeta.label}</span>
              </div>

              <div class="flex items-center justify-between gap-2 flex-wrap pt-1">
                <div class="flex items-center gap-1.5 flex-wrap">
                  ${getAccessSummaryPill(p)}
                  <span class="cp-pill bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC] text-[10px] cp-num !py-0.5 !px-2">
                    <span id="mobile-active-count-${staffId}">${activePerms}</span> / 11 active
                  </span>
                </div>
                <button
                  type="button"
                  onclick="toggleMobileAccordion(${staffId})"
                  id="mobile-acc-btn-${staffId}"
                  aria-expanded="${isExpanded ? 'true' : 'false'}"
                  aria-controls="mobile-acc-panel-${staffId}"
                  class="cp-btn cp-btn-secondary !min-h-[44px] !py-1.5 !px-3.5 !text-xs w-full sm:w-auto justify-between mt-1"
                >
                  <span><i class="fa-solid fa-sliders text-[#A8432A] mr-1.5"></i>Manage Access &amp; Login</span>
                  <i id="mobile-acc-chev-${staffId}" class="fa-solid fa-chevron-down text-[11px] transition-transform ${isExpanded ? 'rotate-180' : ''}"></i>
                </button>
              </div>
            </div>

            <div id="mobile-acc-panel-${staffId}" class="${isExpanded ? '' : 'hidden'} px-4 pb-4 pt-3 border-t border-[#E2D9CC] bg-[#FAF7F2]/60 space-y-4">
              <!-- Portal Credentials -->
              <div class="p-3.5 rounded-xl bg-white border border-[#E2D9CC] space-y-2.5">
                <div class="flex items-center justify-between">
                  <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] flex items-center gap-1.5">
                    <i class="fa-solid fa-key text-[#A8432A]"></i> Portal Login Access
                  </span>
                  <button type="button" onclick="openEditCredentialsById(${staffId})" class="text-xs font-extrabold text-[#A8432A] hover:text-[#8F3721] px-2.5 py-1.5 rounded-lg bg-[#FCEEE9] border border-[#F2C9BE] min-h-[36px] cursor-pointer">
                    <i class="fa-solid fa-pen mr-1"></i> Edit Login
                  </button>
                </div>

                <div class="flex items-center justify-between bg-[#FAF7F2] px-3 py-2 rounded-xl border border-[#E2D9CC] text-xs">
                  <span class="text-[#5C6470] font-semibold">Login ID</span>
                  <div class="flex items-center gap-2">
                    <span class="cp-mono font-bold text-[#182026]">${escapeHtml(username)}</span>
                    <button type="button" onclick="copyToClipboard('${escapeJs(username)}')" class="w-8 h-8 rounded-lg bg-white border border-[#E2D9CC] text-[#4B5563] flex items-center justify-center" aria-label="Copy username">
                      <i class="fa-regular fa-copy text-xs"></i>
                    </button>
                  </div>
                </div>

                <div class="flex items-center justify-between bg-[#FAF7F2] px-3 py-2 rounded-xl border border-[#E2D9CC] text-xs">
                  <span class="text-[#5C6470] font-semibold">Password</span>
                  <div class="flex items-center gap-1.5">
                    <span id="mobile-pwd-display-${staffId}" class="cp-mono font-bold text-[#182026]">${isPwdShown ? escapeHtml(plainPwd) : '••••••••'}</span>
                    <button type="button" onclick="togglePasswordVisibility(${staffId}, '${escapeJs(plainPwd)}')" class="w-8 h-8 rounded-lg bg-white border border-[#E2D9CC] text-[#4B5563] flex items-center justify-center" aria-label="Show or hide password">
                      <i id="mobile-pwd-icon-${staffId}" class="fa-regular ${isPwdShown ? 'fa-eye-slash text-[#A8432A]' : 'fa-eye'} text-xs"></i>
                    </button>
                    <button type="button" onclick="copyToClipboard('${escapeJs(plainPwd)}')" class="w-8 h-8 rounded-lg bg-white border border-[#E2D9CC] text-[#4B5563] flex items-center justify-center" aria-label="Copy password">
                      <i class="fa-regular fa-copy text-xs"></i>
                    </button>
                  </div>
                </div>
              </div>

              <!-- Quick Role Presets -->
              <div class="space-y-2">
                <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470]">Quick Preset (1-Tap)</div>
                <div class="flex flex-wrap gap-1.5">
                  <button type="button" onclick="applyQuickPreset(${staffId}, 'upload_only')" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-[#FEF3C7] text-[#78350F] border border-[#FCD34D] cursor-pointer">
                    <i class="fa-solid fa-cloud-arrow-up mr-1"></i> Upload Only
                  </button>
                  <button type="button" onclick="applyQuickPreset(${staffId}, 'view_only')" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-white text-[#182026] border border-[#E2D9CC] cursor-pointer">
                    <i class="fa-solid fa-eye mr-1"></i> View Only
                  </button>
                  <button type="button" onclick="applyQuickPreset(${staffId}, 'reception')" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-white text-[#182026] border border-[#E2D9CC] cursor-pointer">
                    <i class="fa-solid fa-headset mr-1 text-[#0F6B58]"></i> Reception
                  </button>
                  <button type="button" onclick="applyQuickPreset(${staffId}, 'lab_tech')" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-white text-[#182026] border border-[#E2D9CC] cursor-pointer">
                    <i class="fa-solid fa-flask-vial mr-1 text-[#A8432A]"></i> Lab Tech
                  </button>
                  <button type="button" onclick="applyQuickPreset(${staffId}, 'doctor')" class="px-3 py-2 min-h-[40px] rounded-xl text-xs font-bold bg-white text-[#182026] border border-[#E2D9CC] cursor-pointer">
                    <i class="fa-solid fa-user-doctor mr-1 text-[#0F6B58]"></i> Doctor
                  </button>
                </div>
              </div>

              <!-- Grouped 11 Permission Toggles -->
              <div class="space-y-2">
                ${mobileSwitchesHtml}
              </div>

              <!-- Action Controls -->
              <div class="grid grid-cols-2 gap-2 pt-2">
                <button type="button" onclick="openPermissionsModal(${staffId}, '${escapeJs(fullName)}', '${escapeJs(s.staff_code || '')}')" class="cp-btn cp-btn-primary min-h-[44px] !text-xs">
                  <i class="fa-solid fa-sliders"></i>
                  <span>Full Config</span>
                </button>
                <button type="button" onclick="toggleStaffBlock(${staffId}, '${escapeJs(s.account_status || 'Active')}')" class="cp-btn min-h-[44px] !text-xs border ${isBlocked ? 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]' : 'bg-[#FEE2E2] text-[#991B1B] border-[#FCA5A5]'}">
                  ${isBlocked ? '<i class="fa-solid fa-lock-open"></i> Unblock' : '<i class="fa-solid fa-ban"></i> Block'}
                </button>
              </div>
            </div>
          </article>
        `;
    });

    if (tbody) tbody.innerHTML = desktopHtml;
    if (mobileWrap) mobileWrap.innerHTML = mobileHtml;
}

function toggleMobileAccordion(staffId) {
    const panel = document.getElementById(`mobile-acc-panel-${staffId}`);
    const btn = document.getElementById(`mobile-acc-btn-${staffId}`);
    const chev = document.getElementById(`mobile-acc-chev-${staffId}`);
    if (!panel) return;

    const willOpen = panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !willOpen);
    if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    if (chev) chev.classList.toggle('rotate-180', willOpen);

    if (willOpen) expandedMobileAccordions.add(staffId);
    else expandedMobileAccordions.delete(staffId);
}

async function toggleMatrixPermission(staffId, permKey, isChecked) {
    const staff = allStaffAccounts.find(item => parseInt(item.id, 10) === parseInt(staffId, 10));
    if (!staff) return;

    hidePermError();
    if (!staff.permissions) staff.permissions = {};
    const prevVal = parseInt(staff.permissions[permKey] || 0, 10);
    const nextVal = isChecked ? 1 : 0;
    staff.permissions[permKey] = nextVal;

    // Sync desktop & mobile checkboxes
    const dChk = document.getElementById(`matrix-chk-${staffId}-${permKey}`);
    const mChk = document.getElementById(`mobile-chk-${staffId}-${permKey}`);
    if (dChk) dChk.checked = isChecked;
    if (mChk) mChk.checked = isChecked;

    const mobCount = document.getElementById(`mobile-active-count-${staffId}`);
    if (mobCount) mobCount.textContent = countActivePerms(staff.permissions);

    const savingPill = document.getElementById(`row-saving-pill-${staffId}`);
    if (savingPill) savingPill.classList.remove('hidden');

    try {
        const res = await fetch('api/permissions.php?action=set_permissions', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                staff_id: staffId,
                permissions: staff.permissions,
                account_status: staff.account_status || 'Active',
                role: staff.role || ''
            })
        });
        const data = await res.json();
        if (data.status === 'success') {
            updateKPICards(allStaffAccounts);
            if (typeof window.showToast === 'function') {
                window.showToast('Permission Updated', `${staff.first_name || 'Staff'} access saved.`, 'success');
            }
        } else {
            throw new Error(data.message || 'Could not update permission.');
        }
    } catch (err) {
        // Revert optimistic update
        staff.permissions[permKey] = prevVal;
        if (dChk) dChk.checked = prevVal === 1;
        if (mChk) mChk.checked = prevVal === 1;
        if (mobCount) mobCount.textContent = countActivePerms(staff.permissions);
        const msg = err.message || 'Network error while saving permission.';
        showPermError(msg);
        if (typeof window.showToast === 'function') {
            window.showToast('Save Failed', msg, 'error');
        }
    } finally {
        if (savingPill) savingPill.classList.add('hidden');
    }
}

function filterStaffCards() {
    const q = (document.getElementById('search-staff-input')?.value || '').toLowerCase().trim();
    const roleF = (document.getElementById('filter-role')?.value || '').toLowerCase();
    const statusF = (document.getElementById('filter-status')?.value || '').toLowerCase();
    const accessF = document.getElementById('filter-access')?.value || '';

    const filtered = allStaffAccounts.filter(s => {
        const name = `${s.first_name || ''} ${s.last_name || ''}`.toLowerCase();
        const code = (s.staff_code || '').toLowerCase();
        const user = (s.username || '').toLowerCase();
        const role = (s.role || '').toLowerCase();
        const dept = (s.department || '').toLowerCase();
        const status = (s.account_status || 'Active').toLowerCase();
        const p = s.permissions || {};

        const matchQ = !q || name.includes(q) || code.includes(q) || user.includes(q) || role.includes(q) || dept.includes(q);
        const matchRole = !roleF || role.includes(roleF);
        const matchStatus = !statusF || status === statusF;

        let matchAccess = true;
        if (accessF === 'upload_only') {
            matchAccess = (parseInt(p.can_upload || 0) === 1 && parseInt(p.can_view_files || 0) === 0);
        } else if (accessF === 'view_only') {
            matchAccess = (parseInt(p.can_view_files || 0) === 1 && parseInt(p.can_upload || 0) === 0);
        } else if (accessF === 'full_access') {
            matchAccess = (parseInt(p.can_upload || 0) === 1 && parseInt(p.can_view_files || 0) === 1);
        }

        return matchQ && matchRole && matchStatus && matchAccess;
    });

    renderStaffCards(filtered);
}

function togglePasswordVisibility(staffId, plainPwd) {
    const id = parseInt(staffId, 10);
    const shouldReveal = !revealedPasswords.has(id);
    if (shouldReveal) revealedPasswords.add(id);
    else revealedPasswords.delete(id);

    const desktopSpan = document.getElementById(`pwd-display-${id}`);
    const desktopIcon = document.getElementById(`pwd-icon-${id}`);
    const mobileSpan = document.getElementById(`mobile-pwd-display-${id}`);
    const mobileIcon = document.getElementById(`mobile-pwd-icon-${id}`);

    if (desktopSpan) desktopSpan.textContent = shouldReveal ? plainPwd : '••••••••';
    if (desktopIcon) desktopIcon.className = shouldReveal ? 'fa-regular fa-eye-slash text-[#A8432A]' : 'fa-regular fa-eye';
    if (mobileSpan) mobileSpan.textContent = shouldReveal ? plainPwd : '••••••••';
    if (mobileIcon) mobileIcon.className = shouldReveal ? 'fa-regular fa-eye-slash text-xs text-[#A8432A]' : 'fa-regular fa-eye text-xs';
}

function copyToClipboard(text) {
    if (!text || text === 'No login set') {
        if (typeof window.showToast === 'function') {
            window.showToast('No Credential', 'Set a portal login ID before copying.', 'error');
        }
        return;
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            if (typeof window.showToast === 'function') {
                window.showToast('Copied', 'Credential copied to clipboard.', 'success');
            }
        }).catch(() => fallbackCopyText(text));
    } else {
        fallbackCopyText(text);
    }
}

function fallbackCopyText(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    try {
        document.execCommand('copy');
        if (typeof window.showToast === 'function') {
            window.showToast('Copied', 'Credential copied to clipboard.', 'success');
        }
    } catch (e) {
        showPermError('Clipboard access blocked. Value: ' + text);
    }
    document.body.removeChild(ta);
}

async function applyQuickPreset(staffId, preset) {
    hidePermError();
    try {
        const res = await fetch('api/permissions.php?action=quick_preset', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ staff_id: staffId, preset: preset })
        });
        const data = await res.json();
        if (data.status === 'success') {
            if (typeof window.showToast === 'function') {
                window.showToast('Preset Applied', data.message || 'Staff role preset updated.', 'success');
            }
            loadAllStaffAccounts();
        } else {
            const msg = data.message || 'Failed to apply preset.';
            showPermError(msg);
        }
    } catch (err) {
        showPermError('Network error while applying preset.');
    }
}

function toggleStaffBlock(staffId, currentStatus) {
    const newStatus = (String(currentStatus || '').toLowerCase() === 'blocked') ? 'Active' : 'Blocked';
    const staff = allStaffAccounts.find(s => parseInt(s.id, 10) === parseInt(staffId, 10));
    const staffName = staff ? `${staff.first_name || ''} ${staff.last_name || ''}`.trim() : 'Staff Member';
    const staffCode = staff ? (staff.staff_code || '') : '';

    pendingStatusAction = { staffId, newStatus };

    const isBlock = newStatus === 'Blocked';
    const titleEl = document.getElementById('status-confirm-title');
    const subEl = document.getElementById('status-confirm-subtitle');
    const bannerEl = document.getElementById('status-confirm-banner');
    const iconBox = document.getElementById('status-confirm-icon-box');
    const iconEl = document.getElementById('status-confirm-icon');
    const execBtn = document.getElementById('btn-confirm-status-exec');

    if (titleEl) titleEl.textContent = isBlock ? 'Block Staff Portal Login?' : 'Restore Staff Portal Login?';
    if (subEl) subEl.textContent = `${staffName}${staffCode ? ' (' + staffCode + ')' : ''}`;

    if (isBlock) {
        if (iconBox) iconBox.className = 'w-11 h-11 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-[#C81E1E] flex items-center justify-center text-lg shrink-0';
        if (iconEl) iconEl.className = 'fa-solid fa-ban';
        if (bannerEl) {
            bannerEl.className = 'p-3.5 rounded-xl bg-[#FEE2E2] border border-[#FCA5A5] text-xs text-[#7F1D1D] font-semibold leading-relaxed';
            bannerEl.textContent = 'Blocking immediately prevents this account from signing into CarePulse OS and invalidates active permissions until unblocked.';
        }
        if (execBtn) {
            execBtn.className = 'cp-btn cp-btn-danger flex-1 min-h-[44px]';
            execBtn.innerHTML = '<i class="fa-solid fa-ban"></i><span>Yes, Block Account</span>';
        }
    } else {
        if (iconBox) iconBox.className = 'w-11 h-11 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-[#B45309] flex items-center justify-center text-lg shrink-0';
        if (iconEl) iconEl.className = 'fa-solid fa-lock-open';
        if (bannerEl) {
            bannerEl.className = 'p-3.5 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-xs text-[#78350F] font-semibold leading-relaxed';
            bannerEl.textContent = 'Restoring status to Active allows this user to log back in with their assigned 11-key permissions.';
        }
        if (execBtn) {
            execBtn.className = 'cp-btn cp-btn-pine flex-1 min-h-[44px]';
            execBtn.innerHTML = '<i class="fa-solid fa-lock-open"></i><span>Restore Active Access</span>';
        }
    }

    document.getElementById('modal-confirm-status').classList.remove('hidden');
}

function closeStatusConfirmModal() {
    document.getElementById('modal-confirm-status').classList.add('hidden');
    pendingStatusAction = null;
}

async function executeStatusConfirm() {
    if (!pendingStatusAction) return;
    const { staffId, newStatus } = pendingStatusAction;
    closeStatusConfirmModal();
    hidePermError();

    try {
        const res = await fetch('api/permissions.php?action=toggle_status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ staff_id: staffId, account_status: newStatus })
        });
        const data = await res.json();
        if (data.status === 'success') {
            if (typeof window.showToast === 'function') {
                window.showToast('Account Updated', data.message || `Account status set to ${newStatus}.`, 'success');
            }
            loadAllStaffAccounts();
        } else {
            showPermError(data.message || 'Failed to toggle status.');
        }
    } catch (err) {
        showPermError('Network error while toggling status.');
    }
}

function openEditCredentialsById(staffId) {
    const s = allStaffAccounts.find(item => parseInt(item.id, 10) === parseInt(staffId, 10));
    if (!s) return;
    const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim() || 'Staff Member';
    openEditCredentialsModal(s.id, fullName, s.username || '', s.plain_password || 'staff123', s.account_status || 'Active');
}

function openEditCredentialsModal(id, name, username, password, status) {
    document.getElementById('cred-staff-id').value = id;
    document.getElementById('cred-modal-staff-name').textContent = name;
    document.getElementById('cred-username').value = (username !== 'No login set') ? username : '';
    document.getElementById('cred-password').value = password || 'staff123';
    document.getElementById('cred-status').value = status || 'Active';

    document.getElementById('modal-edit-credentials').classList.remove('hidden');
}

function closeEditCredentialsModal() {
    document.getElementById('modal-edit-credentials').classList.add('hidden');
}

function generateRandomPassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789@#%';
    let pwd = '';
    for (let i = 0; i < 9; i++) {
        pwd += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('cred-password').value = pwd;
}

async function saveStaffCredentials(e) {
    e.preventDefault();
    hidePermError();
    const id = document.getElementById('cred-staff-id').value;
    const username = document.getElementById('cred-username').value.trim();
    const password = document.getElementById('cred-password').value.trim();
    const status = document.getElementById('cred-status').value;

    const btn = document.getElementById('btn-save-cred');
    if (btn) btn.disabled = true;

    try {
        const res = await fetch('api/permissions.php?action=update_credentials', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                staff_id: id,
                username: username,
                password: password,
                account_status: status,
                is_user: 1
            })
        });
        const data = await res.json();
        if (data.status === 'success') {
            closeEditCredentialsModal();
            if (typeof window.showToast === 'function') {
                window.showToast('Credentials Saved', 'Staff portal login updated.', 'success');
            }
            loadAllStaffAccounts();
        } else {
            showPermError(data.message || 'Error updating credentials.');
        }
    } catch (err) {
        showPermError('Network error while saving credentials.');
    } finally {
        if (btn) btn.disabled = false;
    }
}

function openNewStaffUserModal() {
    window.location.href = 'staff.php';
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function escapeJs(str) {
    if (!str) return '';
    return String(str).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

window.addEventListener('DOMContentLoaded', () => {
    loadAllStaffAccounts();
    if (window.CarePulseMotion && typeof window.CarePulseMotion.staggerEnter === 'function') {
        window.CarePulseMotion.staggerEnter('[data-cp-enter]');
    }
});
</script>

<?php include 'includes/footer.php'; ?>
