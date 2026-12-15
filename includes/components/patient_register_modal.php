<?php
/**
 * CarePulse OS — Shared Patient Registration & Edit Modal
 * Exposes window.openPatientRegisterModal({ patient?, onSuccess? })
 */
?>
<div id="cp-patient-reg-modal" class="hidden fixed inset-0 z-[140] bg-[#182026]/65 flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="cp-pat-modal-title">
  <div class="bg-white rounded-3xl max-w-2xl w-full p-5 sm:p-6 border border-[#E2D9CC] shadow-2xl my-6">
    <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3.5 mb-4">
      <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center">
          <i class="fa-solid fa-user-plus"></i>
        </span>
        <div>
          <h3 id="cp-pat-modal-title" class="text-base font-extrabold text-[#182026]">Register New Patient</h3>
          <p class="text-xs text-[#5C6470]">Creates a canonical MRN (CP-YYYY-XXX) with duplicate phone guard</p>
        </div>
      </div>
      <button type="button" onclick="closePatientRegisterModal()" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#EFE9DF] text-[#5C6470] flex items-center justify-center cursor-pointer">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <div id="cp-pat-dup-warn" class="hidden mb-4 p-3 rounded-xl bg-[#FEF3C7] border border-[#FCD34D] text-xs text-[#78350F] font-semibold"></div>

    <form id="cp-pat-reg-form" onsubmit="submitSharedPatientReg(event)" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
      <input type="hidden" id="cp-pat-id" />
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Surname / Last Name</label>
        <input type="text" id="cp-pat-surname" class="cp-input w-full" placeholder="Patel" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">First Name <span class="text-[#C81E1E]">*</span></label>
        <input type="text" id="cp-pat-name" required class="cp-input w-full" placeholder="Rameshbhai" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Father / Husband Name</label>
        <input type="text" id="cp-pat-father" class="cp-input w-full" placeholder="Mohanbhai" />
      </div>

      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Mobile Number <span class="text-[#C81E1E]">*</span></label>
        <input type="tel" id="cp-pat-phone" required onblur="checkSharedPatientDuplicate()" class="cp-input w-full cp-num" placeholder="9820112345" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Age (Years)</label>
        <input type="number" min="0" max="125" id="cp-pat-age" class="cp-input w-full cp-num" placeholder="38" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Gender</label>
        <select id="cp-pat-gender" class="cp-input w-full">
          <option value="Male">Male</option>
          <option value="Female">Female</option>
          <option value="Other">Other</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Blood Group</label>
        <select id="cp-pat-blood" class="cp-input w-full">
          <option value="">Unknown</option>
          <option>O+</option><option>O-</option><option>A+</option><option>A-</option>
          <option>B+</option><option>B-</option><option>AB+</option><option>AB-</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Emergency Contact Name</label>
        <input type="text" id="cp-pat-em-name" class="cp-input w-full" placeholder="Next of kin" />
      </div>
      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Emergency Phone</label>
        <input type="tel" id="cp-pat-em-phone" class="cp-input w-full cp-num" placeholder="+91 ..." />
      </div>

      <div class="sm:col-span-3 pt-3 border-t border-[#E2D9CC] flex items-center justify-end gap-2">
        <button type="button" onclick="closePatientRegisterModal()" class="cp-btn cp-btn-secondary !text-xs">Cancel</button>
        <button type="submit" id="cp-pat-submit-btn" class="cp-btn cp-btn-primary !text-xs">
          <i class="fa-solid fa-check"></i><span>Save Patient Record</span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  let patRegCb = null;

  window.openPatientRegisterModal = function (opts = {}) {
    patRegCb = typeof opts.onSuccess === 'function' ? opts.onSuccess : null;
    const modal = document.getElementById('cp-patient-reg-modal');
    const p = opts.patient || null;
    document.getElementById('cp-pat-dup-warn').classList.add('hidden');
    document.getElementById('cp-pat-reg-form').reset();

    if (p && p.id) {
      document.getElementById('cp-pat-modal-title').textContent = 'Edit Patient Details (' + p.id + ')';
      document.getElementById('cp-pat-id').value = p.id;
      document.getElementById('cp-pat-surname').value = p.surname || '';
      document.getElementById('cp-pat-name').value = p.name || '';
      document.getElementById('cp-pat-father').value = p.father_name || '';
      document.getElementById('cp-pat-phone').value = p.phone || '';
      document.getElementById('cp-pat-age').value = p.age || '';
      document.getElementById('cp-pat-gender').value = p.gender || 'Male';
      document.getElementById('cp-pat-blood').value = p.blood_group || '';
      document.getElementById('cp-pat-em-name').value = p.emergency_contact_name || '';
      document.getElementById('cp-pat-em-phone').value = p.emergency_contact_phone || '';
    } else {
      document.getElementById('cp-pat-modal-title').textContent = 'Register New Patient';
      document.getElementById('cp-pat-id').value = '';
    }
    modal.classList.remove('hidden');
    setTimeout(() => document.getElementById('cp-pat-name')?.focus(), 40);
  };

  window.closePatientRegisterModal = function () {
    document.getElementById('cp-patient-reg-modal')?.classList.add('hidden');
  };

  window.checkSharedPatientDuplicate = async function () {
    const id = document.getElementById('cp-pat-id').value.trim();
    const phone = document.getElementById('cp-pat-phone').value.trim();
    const name = document.getElementById('cp-pat-name').value.trim();
    const box = document.getElementById('cp-pat-dup-warn');
    if (id || phone.length < 6) {
      box.classList.add('hidden');
      return;
    }
    try {
      const res = await fetch(`api/patients.php?action=check_duplicate&phone=${encodeURIComponent(phone)}&name=${encodeURIComponent(name)}`);
      const data = await res.json();
      if (data.duplicate && data.existing) {
        box.textContent = `Existing patient matched: ${data.existing.name || ''} ${data.existing.surname || ''} (${data.existing.id}, ${data.existing.phone}). Verify before creating a duplicate MRN.`;
        box.classList.remove('hidden');
      } else {
        box.classList.add('hidden');
      }
    } catch (e) {}
  };

  window.submitSharedPatientReg = async function (e) {
    e.preventDefault();
    const btn = document.getElementById('cp-pat-submit-btn');
    const id = document.getElementById('cp-pat-id').value.trim();
    const payload = {
      id: id || undefined,
      name: document.getElementById('cp-pat-name').value.trim(),
      surname: document.getElementById('cp-pat-surname').value.trim(),
      father: document.getElementById('cp-pat-father').value.trim(),
      phone: document.getElementById('cp-pat-phone').value.trim(),
      age: document.getElementById('cp-pat-age').value.trim(),
      gender: document.getElementById('cp-pat-gender').value,
      blood_group: document.getElementById('cp-pat-blood').value,
      emergency_contact_name: document.getElementById('cp-pat-em-name').value.trim(),
      emergency_contact_phone: document.getElementById('cp-pat-em-phone').value.trim()
    };

    btn.disabled = true;
    try {
      const action = id ? 'update' : 'create';
      const res = await fetch(`api/patients.php?action=${action}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.status === 'success') {
        if (window.showToast) showToast('Saved', id ? 'Patient record updated.' : ('Patient registered: ' + (data.mrn || '')), 'success');
        closePatientRegisterModal();
        if (patRegCb) patRegCb(data, payload);
      } else {
        if (window.showToast) showToast('Error', data.message || 'Could not save patient.', 'error');
      }
    } catch (err) {
      if (window.showToast) showToast('Network Error', 'Unable to save patient record.', 'error');
    } finally {
      btn.disabled = false;
    }
  };
})();
</script>
