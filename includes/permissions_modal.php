<?php
// includes/permissions_modal.php
?>
<!-- ================= MODAL: STAFF PERMISSIONS (BHOOMA TERRACOTTA & SLATE) ================= -->
<div id="modal-staff-permissions" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-3 sm:p-5 bg-[#182026]/75 overflow-y-auto">
  <div class="cp-card max-w-3xl w-full p-5 sm:p-7 relative my-6 max-h-[92vh] overflow-y-auto flex flex-col justify-between shadow-2xl border border-[#E2D9CC] bg-white rounded-3xl">

    <button type="button" onclick="closePermissionsModal()" class="absolute top-5 right-5 text-[#5C6470] hover:text-[#182026] transition w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center z-10 cursor-pointer" aria-label="Close Modal" title="Close Modal">
      <i class="fa-solid fa-xmark text-sm"></i>
    </button>

    <div class="space-y-5">
      <!-- Staff Profile Summary Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E2D9CC]">
        <div class="flex items-center gap-3.5">
          <div id="perm-staff-avatar-wrap" class="w-12 h-12 rounded-2xl overflow-hidden bg-[#182026] text-white flex items-center justify-center text-lg font-extrabold shrink-0 border border-[#E2D9CC]">
            <img id="perm-staff-avatar-img" src="" class="w-full h-full object-cover hidden" alt="Staff Avatar">
            <span id="perm-staff-avatar-initials"><i class="fa-solid fa-shield-halved text-[#F2C9BE]"></i></span>
          </div>
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <h3 class="text-base sm:text-lg font-extrabold text-[#182026] tracking-tight" id="perm-staff-name">Staff Member</h3>
              <span id="perm-staff-code" class="cp-mono text-[11px] font-bold bg-[#FAF7F2] text-[#182026] px-2 py-0.5 rounded-md border border-[#E2D9CC]">--</span>
              <span id="perm-status-badge" class="cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]">Active</span>
            </div>
            <p class="text-xs text-[#5C6470] mt-0.5" id="perm-staff-role-dept">
              Configure system module access and role-based permissions
            </p>
          </div>
        </div>
      </div>

      <input type="hidden" id="perm-staff-id" value="0">

      <!-- Account Login Status Pill Selector -->
      <div class="bg-[#FAF7F2] p-3.5 rounded-2xl border border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <label class="block text-xs font-extrabold text-[#182026]">Account Login Access</label>
          <p class="text-[11px] text-[#5C6470] mt-0.5">Controls whether this user account may sign in to CarePulse OS.</p>
        </div>

        <div class="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-[#E2D9CC] self-start sm:self-center">
          <button type="button" onclick="setAccountStatus('Active')" id="status-pill-Active" class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cursor-pointer">
            <span class="w-2 h-2 rounded-full bg-[#0F6B58]"></span> Active
          </button>
          <button type="button" onclick="setAccountStatus('Suspended')" id="status-pill-Suspended" class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-[#4B5563] hover:bg-[#FAF7F2] cursor-pointer">
            <span class="w-2 h-2 rounded-full bg-[#B45309]"></span> Suspended
          </button>
          <button type="button" onclick="setAccountStatus('Blocked')" id="status-pill-Blocked" class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-[#4B5563] hover:bg-[#FAF7F2] cursor-pointer">
            <span class="w-2 h-2 rounded-full bg-[#C81E1E]"></span> Blocked
          </button>
        </div>

        <select id="perm-account-status" class="hidden">
          <option value="Active">Active</option>
          <option value="Suspended">Suspended</option>
          <option value="Blocked">Blocked</option>
        </select>
      </div>

      <!-- Staff Role / Designation Input -->
      <div class="bg-[#FAF7F2] p-3.5 rounded-2xl border border-[#E2D9CC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <label for="perm-staff-role-input" class="block text-xs font-extrabold text-[#182026]">Staff Role / Designation</label>
          <p class="text-[11px] text-[#5C6470] mt-0.5">Job title displayed across portal, header, and active logs.</p>
        </div>
        <div class="w-full sm:w-72">
          <input type="text" id="perm-staff-role-input" placeholder="e.g. Upload-Only Staff" class="cp-input !min-h-[38px] !py-1.5 !text-xs font-bold">
        </div>
      </div>

      <!-- Quick Role Presets Bar -->
      <div class="bg-[#FAF7F2] p-3.5 rounded-2xl border border-[#E2D9CC] space-y-2.5">
        <div class="flex items-center justify-between gap-2 flex-wrap">
          <div class="flex items-center gap-1.5">
            <i class="fa-solid fa-sliders text-[#A8432A] text-xs"></i>
            <span class="text-xs font-extrabold text-[#182026] uppercase tracking-wider">Quick Role Presets</span>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" onclick="selectAllPermissions(true)" class="text-[11px] font-bold text-[#A8432A] hover:underline flex items-center gap-1 cursor-pointer">
              <i class="fa-solid fa-check-double text-[10px]"></i> Grant All
            </button>
            <span class="text-[#CBBFA9]">&bull;</span>
            <button type="button" onclick="selectAllPermissions(false)" class="text-[11px] font-bold text-[#5C6470] hover:text-[#C81E1E] hover:underline flex items-center gap-1 cursor-pointer">
              <i class="fa-solid fa-rotate-left text-[10px]"></i> Clear All
            </button>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5" id="preset-chips-container">
          <button type="button" onclick="setPreset('full_access')" class="preset-chip px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#FCEEE9] hover:text-[#A8432A] text-[#182026] font-bold text-xs border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-crown text-[#A8432A] text-[11px]"></i> Full Admin
          </button>
          <button type="button" onclick="setPreset('doctor')" class="preset-chip px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#E7F5F1] hover:text-[#0F6B58] text-[#182026] font-bold text-xs border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-user-doctor text-[#0F6B58] text-[11px]"></i> Doctor
          </button>
          <button type="button" onclick="setPreset('reception')" class="preset-chip px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#E7F5F1] hover:text-[#0F6B58] text-[#182026] font-bold text-xs border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-headset text-[#0F6B58] text-[11px]"></i> Receptionist
          </button>
          <button type="button" onclick="setPreset('lab_tech')" class="preset-chip px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#182026] font-bold text-xs border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-flask-vial text-[#182026] text-[11px]"></i> Lab Tech
          </button>
          <button type="button" onclick="setPreset('upload_view')" class="preset-chip px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#182026] font-bold text-xs border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-folder-open text-[#B45309] text-[11px]"></i> Upload &amp; View
          </button>
          <button type="button" onclick="setPreset('view_only')" class="preset-chip px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#FAF7F2] text-[#4B5563] font-bold text-xs border border-[#E2D9CC] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-eye text-[#5C6470] text-[11px]"></i> View Only
          </button>
          <button type="button" onclick="setPreset('blocked')" class="preset-chip px-2.5 py-1.5 rounded-xl bg-white hover:bg-[#FEE2E2] hover:text-[#C81E1E] text-[#C81E1E] font-bold text-xs border border-[#FCA5A5] transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-ban text-[#C81E1E] text-[11px]"></i> Blocked
          </button>
        </div>

        <select id="perm-preset" class="hidden">
          <option value="">Select a preset...</option>
          <option value="full_access">Full Admin Access</option>
          <option value="reception">Receptionist</option>
          <option value="doctor">Doctor</option>
          <option value="lab_tech">Lab Technician</option>
          <option value="upload_view">Upload &amp; View Files</option>
          <option value="view_only">View Only</option>
          <option value="upload_only">Upload Only</option>
          <option value="blocked">Blocked (No Access)</option>
        </select>
      </div>

      <!-- Categorized Permissions Container -->
      <div>
        <div class="flex items-center justify-between mb-2.5">
          <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#5C6470] flex items-center gap-1.5">
            <i class="fa-solid fa-sliders text-[#A8432A]"></i> Module Access Matrix
          </h4>
          <span class="text-xs font-bold text-[#4B5563] cp-num">
            <span id="perm-active-count" class="font-extrabold text-[#A8432A]">0</span> of 11 active
          </span>
        </div>

        <div id="permissions-toggles-container" class="space-y-4"></div>
      </div>

      <!-- Action Buttons Footer -->
      <div class="flex items-center justify-between pt-3.5 border-t border-[#E2D9CC] flex-wrap gap-2">
        <div class="text-[11px] text-[#5C6470] font-medium hidden sm:block">
          Changes take effect immediately on next user action.
        </div>
        <div class="flex items-center gap-2.5 ml-auto">
          <button type="button" onclick="closePermissionsModal()" class="cp-btn cp-btn-secondary !text-xs">
            Cancel
          </button>
          <button type="button" onclick="savePermissions()" id="btn-save-permissions" class="cp-btn cp-btn-primary !text-xs">
            <i class="fa-solid fa-floppy-disk"></i>
            <span>Save Permissions</span>
          </button>
        </div>
      </div>

    </div>
  </div>
</div>
