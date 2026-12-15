<?php
/**
 * CarePulse OS — Unified Scheduling & Walk-In Token Drawer
 * Consolidates book.php / book_popup.php / booking_modal.php into one canonical component.
 * Exposes window.openBookingDrawer({ mode?, patient_id?, patient_name?, doctor_id?, appointment_id?, onSuccess? })
 */
?>
<div id="cp-booking-drawer" class="hidden fixed inset-0 z-[140] bg-[#182026]/65 flex justify-end" role="dialog" aria-modal="true" aria-labelledby="cp-bk-title">
  <div class="bg-white w-full max-w-lg h-full overflow-y-auto p-5 sm:p-6 border-l border-[#E2D9CC] shadow-2xl flex flex-col justify-between">
    <div>
      <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3.5 mb-4">
        <div class="flex items-center gap-3">
          <span class="w-10 h-10 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center">
            <i class="fa-solid fa-calendar-plus"></i>
          </span>
          <div>
            <h3 id="cp-bk-title" class="text-base font-extrabold text-[#182026]">Schedule Appointment / Walk-In</h3>
            <p class="text-xs text-[#5C6470]">Unified scheduling &amp; reception token issuance</p>
          </div>
        </div>
        <button type="button" onclick="closeBookingDrawer()" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#EFE9DF] text-[#5C6470] flex items-center justify-center cursor-pointer">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>

      <!-- Mode Switcher -->
      <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] mb-4" id="cp-bk-mode-tabs">
        <button type="button" onclick="setBookingDrawerMode('walkin')" id="cp-bk-tab-walkin" class="py-2 rounded-lg text-xs font-extrabold bg-[#182026] text-white cursor-pointer">Immediate Walk-In</button>
        <button type="button" onclick="setBookingDrawerMode('appointment')" id="cp-bk-tab-appointment" class="py-2 rounded-lg text-xs font-extrabold text-[#4B5563] cursor-pointer">Scheduled Slot</button>
      </div>

      <form id="cp-bk-form" onsubmit="submitBookingDrawer(event)" class="space-y-4">
        <input type="hidden" id="cp-bk-appt-id" />
        <input type="hidden" id="cp-bk-patient-id" />

        <!-- Patient Picker -->
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Patient Search (Name, Phone or MRN) <span class="text-[#C81E1E]">*</span></label>
          <div class="flex gap-2">
            <input type="text" id="cp-bk-pat-search" oninput="searchDrawerPatients(this.value)" class="cp-input flex-1" placeholder="Type name / phone / CP-2026-..." autocomplete="off" />
            <?php if (function_exists('cp_current_hospital_id')): ?>
            <button type="button" onclick="quickRegisterFromDrawer()" class="cp-btn cp-btn-secondary !min-h-[38px] !px-3 !text-xs shrink-0" title="Register new patient">+ New</button>
            <?php endif; ?>
          </div>
          <div id="cp-bk-pat-results" class="hidden mt-1.5 border border-[#E2D9CC] rounded-xl bg-white max-h-40 overflow-y-auto divide-y divide-[#EFE9DF] shadow-md"></div>
          <div id="cp-bk-pat-selected" class="hidden mt-1.5 px-3 py-2 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-xs font-bold text-[#0F6B58] flex items-center justify-between">
            <span id="cp-bk-pat-label">--</span>
            <button type="button" onclick="clearDrawerPatient()" class="text-[#C81E1E] text-[11px] font-extrabold cursor-pointer">Change</button>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Doctor <span class="text-[#C81E1E]">*</span></label>
            <select id="cp-bk-doctor" required onchange="loadDrawerSlots()" class="cp-input w-full"></select>
          </div>
          <div>
            <label class="block text-xs font-extrabold text-[#182026] mb-1">Visit Type</label>
            <select id="cp-bk-type" class="cp-input w-full">
              <option value="General Consultation">General Consultation</option>
              <option value="Follow-up Visit">Follow-up Visit</option>
              <option value="Specialist Opinion">Specialist Opinion</option>
              <option value="Emergency Case">Emergency Case</option>
              <option value="Online Consultation">Online Consultation</option>
            </select>
          </div>
        </div>

        <!-- Walk-in Token Row -->
        <div id="cp-bk-walkin-fields" class="p-3.5 rounded-xl bg-[#FAF7F2] border border-[#E2D9CC] space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-extrabold text-[#182026]" for="cp-bk-token">OPD Queue Token # <span class="text-[#C81E1E]">*</span></label>
            <span id="cp-bk-token-hint" class="text-[11px] cp-mono text-[#0F6B58] font-bold"></span>
          </div>
          <input type="number" min="1" id="cp-bk-token" class="cp-input w-full cp-num font-extrabold" placeholder="Enter printed/desk token #" oninput="verifyDrawerToken()" />
        </div>

        <!-- Scheduled Date & Slot Row -->
        <div id="cp-bk-slot-fields" class="hidden space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-extrabold text-[#182026] mb-1">Appointment Date</label>
              <input type="date" id="cp-bk-date" onchange="loadDrawerSlots()" class="cp-input w-full cp-mono" />
            </div>
            <div>
              <label class="block text-xs font-extrabold text-[#182026] mb-1">Time Slot</label>
              <select id="cp-bk-slot" class="cp-input w-full cp-mono"></select>
            </div>
          </div>
        </div>

        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Chief Symptoms / Reason</label>
          <textarea id="cp-bk-symptoms" rows="2" class="cp-input w-full" placeholder="Fever, follow-up report review, etc."></textarea>
        </div>

        <div class="pt-3 border-t border-[#E2D9CC] flex items-center justify-end gap-2">
          <button type="button" onclick="closeBookingDrawer()" class="cp-btn cp-btn-secondary !text-xs">Cancel</button>
          <button type="submit" id="cp-bk-submit" class="cp-btn cp-btn-primary !text-xs">
            <i class="fa-solid fa-check"></i><span>Confirm &amp; Issue</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  let bkMode = 'walkin';
  let bkCb = null;
  let bkDoctorsLoaded = false;

  async function ensureDrawerDoctors() {
    if (bkDoctorsLoaded) return;
    try {
      const res = await fetch('api/doctors.php?action=get_hospital_doctors');
      const data = await res.json();
      const sel = document.getElementById('cp-bk-doctor');
      if (data.status === 'success' && Array.isArray(data.doctors)) {
        sel.innerHTML = data.doctors.map(d => `<option value="${d.id}">${d.name} (${(d.categories || []).join(', ') || 'OPD'})</option>`).join('');
        bkDoctorsLoaded = true;
      }
    } catch (e) {}
  }

  window.setBookingDrawerMode = function (mode) {
    bkMode = mode === 'appointment' ? 'appointment' : (mode === 'reschedule' ? 'reschedule' : 'walkin');
    const isWalkin = bkMode === 'walkin';
    document.getElementById('cp-bk-walkin-fields').classList.toggle('hidden', !isWalkin);
    document.getElementById('cp-bk-slot-fields').classList.toggle('hidden', isWalkin);
    document.getElementById('cp-bk-token').required = isWalkin;

    const wTab = document.getElementById('cp-bk-tab-walkin');
    const aTab = document.getElementById('cp-bk-tab-appointment');
    wTab.className = 'py-2 rounded-lg text-xs font-extrabold cursor-pointer ' + (isWalkin ? 'bg-[#182026] text-white' : 'text-[#4B5563]');
    aTab.className = 'py-2 rounded-lg text-xs font-extrabold cursor-pointer ' + (!isWalkin ? 'bg-[#182026] text-white' : 'text-[#4B5563]');
    if (!isWalkin) loadDrawerSlots();
  };

  window.openBookingDrawer = async function (opts = {}) {
    bkCb = typeof opts.onSuccess === 'function' ? opts.onSuccess : null;
    await ensureDrawerDoctors();

    document.getElementById('cp-bk-form').reset();
    document.getElementById('cp-bk-appt-id').value = opts.appointment_id || '';
    document.getElementById('cp-bk-date').value = opts.date || new Date().toISOString().slice(0, 10);
    if (opts.doctor_id) document.getElementById('cp-bk-doctor').value = opts.doctor_id;
    if (opts.type) document.getElementById('cp-bk-type').value = opts.type;
    if (opts.symptoms) document.getElementById('cp-bk-symptoms').value = opts.symptoms;

    if (opts.patient_id) {
      selectDrawerPatient(opts.patient_id, opts.patient_name || opts.patient_id);
    } else {
      clearDrawerPatient();
    }

    document.getElementById('cp-bk-mode-tabs').classList.toggle('hidden', opts.mode === 'reschedule');
    document.getElementById('cp-bk-title').textContent = opts.mode === 'reschedule' ? 'Edit / Reschedule Appointment' : 'Schedule Appointment / Walk-In';
    setBookingDrawerMode(opts.mode || 'walkin');
    document.getElementById('cp-booking-drawer').classList.remove('hidden');
  };

  window.closeBookingDrawer = function () {
    document.getElementById('cp-booking-drawer')?.classList.add('hidden');
  };

  window.searchDrawerPatients = async function (q) {
    const box = document.getElementById('cp-bk-pat-results');
    if (String(q || '').trim().length < 2) {
      box.classList.add('hidden');
      return;
    }
    try {
      const res = await fetch(`api/patients.php?action=get_all&limit=8&search=${encodeURIComponent(q.trim())}`);
      const data = await res.json();
      const rows = data.patients || data.data || [];
      if (!rows.length) {
        box.innerHTML = '<div class="px-3 py-2 text-xs text-[#5C6470]">No matching patients. Click + New to register.</div>';
      } else {
        box.innerHTML = rows.map(p => {
          const full = `${p.surname || ''} ${p.name || ''}`.trim();
          return `<button type="button" onclick="selectDrawerPatient('${p.id}', '${full.replace(/'/g, "\\'")} (${p.id})')" class="w-full text-left px-3 py-2 hover:bg-[#FAF7F2] text-xs flex justify-between cursor-pointer">
            <span class="font-bold text-[#182026]">${full}</span>
            <span class="cp-mono text-[#5C6470]">${p.id} · ${p.phone || ''}</span>
          </button>`;
        }).join('');
      }
      box.classList.remove('hidden');
    } catch (e) {}
  };

  window.selectDrawerPatient = function (id, label) {
    document.getElementById('cp-bk-patient-id').value = id;
    document.getElementById('cp-bk-pat-label').textContent = label;
    document.getElementById('cp-bk-pat-selected').classList.remove('hidden');
    document.getElementById('cp-bk-pat-results').classList.add('hidden');
    document.getElementById('cp-bk-pat-search').classList.add('hidden');
  };

  window.clearDrawerPatient = function () {
    document.getElementById('cp-bk-patient-id').value = '';
    document.getElementById('cp-bk-pat-selected').classList.add('hidden');
    document.getElementById('cp-bk-pat-search').classList.remove('hidden');
    document.getElementById('cp-bk-pat-search').value = '';
  };

  window.quickRegisterFromDrawer = function () {
    if (typeof window.openPatientRegisterModal !== 'function') return;
    window.openPatientRegisterModal({
      onSuccess: (res, p) => {
        if (res.mrn) selectDrawerPatient(res.mrn, `${p.surname || ''} ${p.name || ''} (${res.mrn})`.trim());
      }
    });
  };

  window.loadDrawerSlots = async function () {
    const docId = document.getElementById('cp-bk-doctor').value;
    const date = document.getElementById('cp-bk-date').value || new Date().toISOString().slice(0, 10);
    const sel = document.getElementById('cp-bk-slot');
    if (!docId) return;
    try {
      const res = await fetch(`api/booking.php?action=get_doctor_slots&doctor_id=${encodeURIComponent(docId)}&date=${encodeURIComponent(date)}`);
      const data = await res.json();
      const slots = (data.slots || []).filter(s => s.available !== false && !s.is_booked);
      if (!slots.length) {
        sel.innerHTML = '<option value="09:00 AM">09:00 AM (Manual Override)</option>';
      } else {
        sel.innerHTML = slots.map(s => {
          const val = s.time || s.slot || s;
          return `<option value="${val}">${val}</option>`;
        }).join('');
      }
    } catch (e) {}
  };

  window.verifyDrawerToken = async function () {
    const docId = document.getElementById('cp-bk-doctor').value;
    const tok = document.getElementById('cp-bk-token').value;
    const hint = document.getElementById('cp-bk-token-hint');
    if (!docId || !tok) { hint.textContent = ''; return; }
    try {
      const res = await fetch(`api/booking.php?action=check_token_availability&doctor_id=${encodeURIComponent(docId)}&token_number=${encodeURIComponent(tok)}`);
      const data = await res.json();
      hint.textContent = data.is_available ? 'Available' : 'Already Taken!';
      hint.className = 'text-[11px] cp-mono font-bold ' + (data.is_available ? 'text-[#0F6B58]' : 'text-[#C81E1E]');
    } catch (e) {}
  };

  window.submitBookingDrawer = async function (e) {
    e.preventDefault();
    const pid = document.getElementById('cp-bk-patient-id').value.trim();
    const apptId = document.getElementById('cp-bk-appt-id').value.trim();
    if (!pid && !apptId) {
      if (window.showToast) showToast('Missing Patient', 'Please select or register a patient first.', 'error');
      return;
    }

    const docId = document.getElementById('cp-bk-doctor').value;
    const type = document.getElementById('cp-bk-type').value;
    const symptoms = document.getElementById('cp-bk-symptoms').value.trim();

    let url = 'api/booking.php?action=create_walkin';
    let payload = {};

    if (apptId) {
      url = 'api/booking.php?action=edit_appointment';
      payload = {
        appointment_id: parseInt(apptId, 10),
        doctor_id: docId,
        type,
        symptoms,
        date: document.getElementById('cp-bk-date').value,
        slot: document.getElementById('cp-bk-slot').value
      };
    } else if (bkMode === 'walkin') {
      url = 'api/booking.php?action=create_walkin';
      payload = {
        patient_id: pid,
        doctor_id: docId,
        type,
        symptoms,
        token_number: parseInt(document.getElementById('cp-bk-token').value || '0', 10)
      };
    } else {
      url = 'api/booking.php?action=book';
      payload = {
        patient_id: pid,
        doctor_id: docId,
        type,
        symptoms,
        date: document.getElementById('cp-bk-date').value,
        slot: document.getElementById('cp-bk-slot').value,
        require_antibot: false
      };
    }

    const btn = document.getElementById('cp-bk-submit');
    btn.disabled = true;
    try {
      let csrfVal = typeof window.getCpCsrfToken === 'function'
        ? window.getCpCsrfToken()
        : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
      if (!csrfVal && typeof window.refreshCpCsrfToken === 'function') {
        csrfVal = await window.refreshCpCsrfToken();
      }
      if (csrfVal) payload.csrf_token = csrfVal;

      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: Object.assign(
          { 'Content-Type': 'application/json' },
          csrfVal ? { 'X-CSRF-Token': csrfVal } : {}
        ),
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.status === 'success') {
        if (window.showToast) showToast('Success', data.message || 'Scheduled cleanly.', 'success');
        closeBookingDrawer();
        if (bkCb) bkCb(data);
      } else {
        if (window.showToast) showToast('Error', data.message || 'Failed to schedule.', 'error');
      }
    } catch (err) {
      if (window.showToast) showToast('Network Error', 'Unable to connect to booking service.', 'error');
    } finally {
      btn.disabled = false;
    }
  };
})();
</script>
