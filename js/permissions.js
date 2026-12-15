// js/permissions.js
const PERMISSION_KEYS = [
    // Group 1: Patient Care & Operations
    {
        id: 'can_view_patients',
        label: 'View Patients',
        desc: 'Browse patient directory, health metrics & profile info',
        icon: 'fa-users',
        color: 'text-[#0F6B58] bg-[#E7F5F1] border-[#A7DFD2]',
        group: 'Patient Care & Operations'
    },
    {
        id: 'can_edit_patients',
        label: 'Edit Patients',
        desc: 'Register new patients & modify medical records',
        icon: 'fa-user-pen',
        color: 'text-[#A8432A] bg-[#FCEEE9] border-[#F2C9BE]',
        group: 'Patient Care & Operations'
    },
    {
        id: 'can_assign_tokens',
        label: 'Assign OPD Tokens',
        desc: 'Generate live queue tokens & manage waiting room slips',
        icon: 'fa-ticket',
        color: 'text-[#0F6B58] bg-[#E7F5F1] border-[#A7DFD2]',
        group: 'Patient Care & Operations'
    },
    {
        id: 'can_consult_online',
        label: 'Online Telehealth',
        desc: 'Conduct remote video visits & virtual consultations',
        icon: 'fa-video',
        color: 'text-[#0F6B58] bg-[#E7F5F1] border-[#A7DFD2]',
        group: 'Patient Care & Operations'
    },

    // Group 2: Appointments & Scheduling
    {
        id: 'can_manage_appointments',
        label: 'Manage Appointments',
        desc: 'Schedule, reschedule, book & cancel patient doctor visits',
        icon: 'fa-calendar-check',
        color: 'text-[#B45309] bg-[#FEF3C7] border-[#FCD34D]',
        group: 'Appointments & Scheduling'
    },
    {
        id: 'can_generate_qr',
        label: 'Generate QR Health Cards',
        desc: 'Issue physical & digital QR identity cards for patients',
        icon: 'fa-qrcode',
        color: 'text-[#182026] bg-[#FAF7F2] border-[#E2D9CC]',
        group: 'Appointments & Scheduling'
    },
    {
        id: 'can_download_pdf',
        label: 'Export Invoices & PDFs',
        desc: 'Download clinical summaries, discharge slips & receipts',
        icon: 'fa-file-pdf',
        color: 'text-[#A8432A] bg-[#FCEEE9] border-[#F2C9BE]',
        group: 'Appointments & Scheduling'
    },

    // Group 3: Clinical Records & File Storage
    {
        id: 'can_view_files',
        label: 'Browse Medical Files',
        desc: 'Inspect lab attachments, radiology scans & test documents',
        icon: 'fa-eye',
        color: 'text-[#0F6B58] bg-[#E7F5F1] border-[#A7DFD2]',
        group: 'Clinical Records & File Storage'
    },
    {
        id: 'can_upload',
        label: 'Upload File Attachments',
        desc: 'Upload laboratory reports, prescriptions & documents',
        icon: 'fa-cloud-arrow-up',
        color: 'text-[#182026] bg-[#FAF7F2] border-[#E2D9CC]',
        group: 'Clinical Records & File Storage'
    },
    {
        id: 'can_edit_files',
        label: 'Edit Document Metadata',
        desc: 'Update document tags, rename records & write file remarks',
        icon: 'fa-pen-to-square',
        color: 'text-[#B45309] bg-[#FEF3C7] border-[#FCD34D]',
        group: 'Clinical Records & File Storage'
    },
    {
        id: 'can_delete_files',
        label: 'Delete Records',
        desc: 'Permanently remove files & attachments from disk',
        icon: 'fa-trash-can',
        color: 'text-[#C81E1E] bg-[#FEE2E2] border-[#FCA5A5]',
        group: 'Clinical Records & File Storage',
        danger: true
    }
];

const PRESETS = {
    full_access: { can_upload: 1, can_view_files: 1, can_edit_files: 1, can_delete_files: 1, can_view_patients: 1, can_edit_patients: 1, can_manage_appointments: 1, can_assign_tokens: 1, can_generate_qr: 1, can_download_pdf: 1, can_consult_online: 1 },
    upload_only: { can_upload: 1, can_view_files: 0, can_edit_files: 0, can_delete_files: 0, can_view_patients: 0, can_edit_patients: 0, can_manage_appointments: 0, can_assign_tokens: 0, can_generate_qr: 0, can_download_pdf: 0, can_consult_online: 0 },
    view_only: { can_upload: 0, can_view_files: 1, can_edit_files: 0, can_delete_files: 0, can_view_patients: 1, can_edit_patients: 0, can_manage_appointments: 0, can_assign_tokens: 0, can_generate_qr: 0, can_download_pdf: 0, can_consult_online: 0 },
    upload_view: { can_upload: 1, can_view_files: 1, can_edit_files: 0, can_delete_files: 0, can_view_patients: 1, can_edit_patients: 0, can_manage_appointments: 0, can_assign_tokens: 0, can_generate_qr: 0, can_download_pdf: 0, can_consult_online: 0 },
    reception: { can_upload: 1, can_view_files: 0, can_edit_files: 0, can_delete_files: 0, can_view_patients: 1, can_edit_patients: 0, can_manage_appointments: 1, can_assign_tokens: 1, can_generate_qr: 1, can_download_pdf: 0, can_consult_online: 0 },
    lab_tech: { can_upload: 1, can_view_files: 1, can_edit_files: 0, can_delete_files: 0, can_view_patients: 0, can_edit_patients: 0, can_manage_appointments: 0, can_assign_tokens: 0, can_generate_qr: 0, can_download_pdf: 0, can_consult_online: 0 },
    doctor: { can_upload: 1, can_view_files: 1, can_edit_files: 1, can_delete_files: 1, can_view_patients: 1, can_edit_patients: 0, can_manage_appointments: 0, can_assign_tokens: 0, can_generate_qr: 0, can_download_pdf: 1, can_consult_online: 1 },
    blocked: { can_upload: 0, can_view_files: 0, can_edit_files: 0, can_delete_files: 0, can_view_patients: 0, can_edit_patients: 0, can_manage_appointments: 0, can_assign_tokens: 0, can_generate_qr: 0, can_download_pdf: 0, can_consult_online: 0 }
};

document.addEventListener('DOMContentLoaded', () => {
    initPermissionsToggles();
});

function initPermissionsToggles() {
    const container = document.getElementById('permissions-toggles-container');
    if (!container) return;

    const groups = {};
    PERMISSION_KEYS.forEach(p => {
        const g = p.group || 'General Permissions';
        if (!groups[g]) groups[g] = [];
        groups[g].push(p);
    });

    let html = '';
    Object.keys(groups).forEach(groupName => {
        const items = groups[groupName];

        let iconClass = 'fa-cubes';
        if (groupName.includes('Patient')) iconClass = 'fa-user-shield';
        else if (groupName.includes('Appointment')) iconClass = 'fa-calendar-days';
        else if (groupName.includes('File') || groupName.includes('Record')) iconClass = 'fa-folder-tree';

        html += `
        <div class="bg-white rounded-2xl border border-[#E2D9CC] p-3.5">
            <div class="flex items-center gap-2 mb-2.5 pb-2 border-b border-[#E2D9CC]">
                <i class="fa-solid ${iconClass} text-[#A8432A] text-xs"></i>
                <h5 class="text-xs font-extrabold text-[#182026] uppercase tracking-wider">${groupName}</h5>
                <span class="ml-auto text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FAF7F2] border border-[#E2D9CC] text-[#5C6470] cp-num">${items.length} options</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">`;

        items.forEach(p => {
            const dangerTag = p.danger ? '<span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] uppercase ml-1">High Risk</span>' : '';
            html += `
                <div id="card-toggle-${p.id}" onclick="togglePermissionItem('${p.id}')" class="perm-card flex items-center justify-between p-2.5 rounded-xl border border-[#E2D9CC] bg-[#FAF7F2] hover:bg-white hover:border-[#CBBFA9] transition cursor-pointer select-none">
                    <div class="flex items-center gap-2.5 min-w-0 pr-2">
                        <div class="w-8 h-8 rounded-lg ${p.color || 'bg-white text-[#182026] border-[#E2D9CC]'} border flex items-center justify-center text-xs shrink-0">
                            <i class="fa-solid ${p.icon}"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-[#182026] flex items-center gap-1 truncate">
                                <span>${p.label}</span>
                                ${dangerTag}
                            </div>
                            <p class="text-[10px] text-[#5C6470] truncate mt-0.5 leading-tight">${p.desc || ''}</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0" onclick="event.stopPropagation()">
                        <input type="checkbox" id="toggle-${p.id}" onchange="onPermissionToggleChanged('${p.id}')" class="sr-only peer perm-toggle">
                        <div class="w-9 h-5 bg-[#E2D9CC] peer-focus-visible:ring-2 peer-focus-visible:ring-[#A8432A] rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-[#CBBFA9] after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[#A8432A]"></div>
                    </label>
                </div>`;
        });

        html += `
            </div>
        </div>`;
    });

    container.innerHTML = html;
}

function togglePermissionItem(id) {
    const toggle = document.getElementById(`toggle-${id}`);
    if (toggle) {
        toggle.checked = !toggle.checked;
        onPermissionToggleChanged(id);
    }
}

function onPermissionToggleChanged(id) {
    clearPresetHighlights();
    updatePermissionCardStyle(id);
    updateActivePermissionCount();
}

function updatePermissionCardStyle(id) {
    const toggle = document.getElementById(`toggle-${id}`);
    const card = document.getElementById(`card-toggle-${id}`);
    if (!toggle || !card) return;

    if (toggle.checked) {
        card.classList.remove('bg-[#FAF7F2]', 'border-[#E2D9CC]');
        card.classList.add('bg-[#FCEEE9]', 'border-[#F2C9BE]');
    } else {
        card.classList.remove('bg-[#FCEEE9]', 'border-[#F2C9BE]');
        card.classList.add('bg-[#FAF7F2]', 'border-[#E2D9CC]');
    }
}

function updateActivePermissionCount() {
    let count = 0;
    PERMISSION_KEYS.forEach(p => {
        const toggle = document.getElementById(`toggle-${p.id}`);
        if (toggle && toggle.checked) {
            count++;
        }
        updatePermissionCardStyle(p.id);
    });

    const countEl = document.getElementById('perm-active-count');
    if (countEl) countEl.textContent = count;
}

function clearPresetHighlights() {
    document.querySelectorAll('.preset-chip').forEach(btn => {
        btn.classList.remove('ring-2', 'ring-[#A8432A]', 'bg-[#FCEEE9]', 'text-[#A8432A]');
    });
    const sel = document.getElementById('perm-preset');
    if (sel) sel.value = '';
}

function setAccountStatus(status) {
    const normalized = ['Active', 'Suspended', 'Blocked'].includes(status) ? status : 'Active';
    const sel = document.getElementById('perm-account-status');
    if (sel) sel.value = normalized;

    ['Active', 'Suspended', 'Blocked'].forEach(s => {
        const btn = document.getElementById(`status-pill-${s}`);
        if (!btn) return;
        if (s === normalized) {
            if (s === 'Active') {
                btn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] cursor-pointer';
            } else if (s === 'Suspended') {
                btn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 bg-[#FEF3C7] text-[#B45309] border border-[#FCD34D] cursor-pointer';
            } else {
                btn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] cursor-pointer';
            }
        } else {
            btn.className = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-[#4B5563] hover:bg-[#FAF7F2] cursor-pointer';
        }
    });

    const badge = document.getElementById('perm-status-badge');
    if (badge) {
        badge.textContent = normalized;
        if (normalized === 'Active') {
            badge.className = 'cp-pill text-[10px] bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2]';
        } else if (normalized === 'Suspended') {
            badge.className = 'cp-pill text-[10px] bg-[#FEF3C7] text-[#B45309] border border-[#FCD34D]';
        } else {
            badge.className = 'cp-pill text-[10px] bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5]';
        }
    }
}

function setPreset(presetKey, btnEl = null) {
    if (!presetKey || !PRESETS[presetKey]) return;

    clearPresetHighlights();
    const targetBtn = btnEl || document.querySelector(`#preset-chips-container button[onclick*="setPreset('${presetKey}')"]`);
    if (targetBtn) {
        targetBtn.classList.add('ring-2', 'ring-[#A8432A]', 'bg-[#FCEEE9]', 'text-[#A8432A]');
    }

    const sel = document.getElementById('perm-preset');
    if (sel) sel.value = presetKey;

    const preset = PRESETS[presetKey];
    PERMISSION_KEYS.forEach(p => {
        const toggle = document.getElementById(`toggle-${p.id}`);
        if (toggle) {
            toggle.checked = preset[p.id] === 1;
        }
    });

    updateActivePermissionCount();

    const presetTitles = {
        full_access: 'System Administrator',
        doctor: 'Medical Doctor',
        reception: 'Front Desk Officer / Receptionist',
        lab_tech: 'Laboratory Technician',
        upload_view: 'Records & Upload Staff',
        view_only: 'View-Only Staff',
        upload_only: 'Upload-Only Staff',
        blocked: 'Blocked Staff'
    };
    if (presetTitles[presetKey]) {
        const roleInput = document.getElementById('perm-staff-role-input');
        if (roleInput) roleInput.value = presetTitles[presetKey];
    }

    if (presetKey === 'blocked') {
        setAccountStatus('Blocked');
    } else if (presetKey === 'full_access') {
        setAccountStatus('Active');
    }
}

function applyPermissionPreset() {
    const sel = document.getElementById('perm-preset');
    if (sel && sel.value) {
        setPreset(sel.value);
    }
}

function selectAllPermissions(grantAll = true) {
    clearPresetHighlights();
    PERMISSION_KEYS.forEach(p => {
        const toggle = document.getElementById(`toggle-${p.id}`);
        if (toggle) {
            toggle.checked = grantAll;
        }
    });
    updateActivePermissionCount();
}

function applyModalHeaderDetails(details) {
    const nameEl = document.getElementById('perm-staff-name');
    const codeEl = document.getElementById('perm-staff-code');
    const avatarImg = document.getElementById('perm-staff-avatar-img');
    const avatarInit = document.getElementById('perm-staff-avatar-initials');
    const roleDeptEl = document.getElementById('perm-staff-role-dept');

    const fullName = (details.full_name || '').trim() || 'Staff Member';
    const staffCode = (details.staff_code || '').trim() || '--';
    const roleLabel = (details.role || 'Staff Member').trim();
    const deptLabel = (details.department || 'General').trim();

    if (nameEl) nameEl.textContent = fullName;
    if (codeEl) codeEl.textContent = staffCode;
    if (roleDeptEl) roleDeptEl.textContent = `${roleLabel} • ${deptLabel}`;

    if (details.avatar && avatarImg && avatarInit) {
        avatarImg.src = details.avatar;
        avatarImg.classList.remove('hidden');
        avatarInit.classList.add('hidden');
    } else if (avatarImg && avatarInit) {
        avatarImg.src = '';
        avatarImg.classList.add('hidden');
        avatarInit.classList.remove('hidden');
        const parts = fullName.split(/\s+/).filter(Boolean);
        const inits = (parts.length >= 2 ? parts[0][0] + parts[1][0] : fullName.slice(0, 2)).toUpperCase() || 'ST';
        avatarInit.textContent = inits;
    }
}

function togglePermPasswordVisibility() {
    const inp = document.getElementById('perm-new-password');
    const btn = document.getElementById('btn-toggle-perm-pwd');
    if (!inp) return;
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    if (btn) {
        btn.innerHTML = show ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>';
    }
}

function resetPermPasswordField(data = null) {
    const pwdInp = document.getElementById('perm-new-password');
    const pwdBtn = document.getElementById('btn-toggle-perm-pwd');
    const pwdHint = document.getElementById('perm-current-pwd-hint');
    if (pwdInp) {
        pwdInp.value = '';
        pwdInp.type = 'password';
    }
    if (pwdBtn) {
        pwdBtn.innerHTML = '<i class="fa-solid fa-eye"></i>';
    }
    if (pwdHint) {
        if (!data) {
            pwdHint.textContent = '';
        } else if (data.password_masked) {
            pwdHint.textContent = 'Hashed / hidden by policy';
        } else if (data.plain_password) {
            pwdHint.textContent = `Current: ${data.plain_password}`;
        } else {
            pwdHint.textContent = Number(data.is_user) === 1 ? 'Password set (encrypted)' : 'No password set';
        }
    }
}

function refreshPermissionsModalDependents(staffId = null) {
    if (typeof fetchStaffList === 'function') fetchStaffList();
    if (typeof loadAllStaffAccounts === 'function') loadAllStaffAccounts();
    if (typeof loadPermissionsMatrix === 'function') loadPermissionsMatrix();
    if (typeof loadPortalOverview === 'function') loadPortalOverview();
    if (typeof loadPortalActivity === 'function') loadPortalActivity();
    if (staffId && typeof activeDossierStaffId !== 'undefined' && activeDossierStaffId && parseInt(activeDossierStaffId, 10) === parseInt(staffId, 10) && typeof openStaffDossier === 'function') {
        openStaffDossier(activeDossierStaffId);
    }
}

async function openPermissionsModal(staffId, staffName = '', staffCode = '') {
    document.getElementById('perm-staff-id').value = staffId;

    let staffObj = null;
    if (typeof portalStaffList !== 'undefined' && Array.isArray(portalStaffList)) {
        staffObj = portalStaffList.find(s => parseInt(s.id, 10) === parseInt(staffId, 10));
    }
    if (!staffObj && typeof staffList !== 'undefined' && Array.isArray(staffList)) {
        staffObj = staffList.find(s => parseInt(s.id, 10) === parseInt(staffId, 10));
    }
    if (!staffObj && typeof allStaffAccounts !== 'undefined' && Array.isArray(allStaffAccounts)) {
        staffObj = allStaffAccounts.find(s => parseInt(s.id, 10) === parseInt(staffId, 10));
    }

    const fallbackName = staffObj ? `${staffObj.first_name || ''} ${staffObj.last_name || ''}`.trim() : staffName;
    const fallbackCode = (staffObj && staffObj.staff_code) ? staffObj.staff_code : staffCode;

    applyModalHeaderDetails({
        full_name: fallbackName || staffName,
        staff_code: fallbackCode || '--',
        role: staffObj ? staffObj.role : '',
        department: staffObj ? staffObj.department : '',
        avatar: staffObj ? staffObj.avatar : ''
    });

    document.getElementById('modal-staff-permissions').classList.remove('hidden');
    document.body.classList.add('overflow-hidden');

    setAccountStatus(staffObj && staffObj.account_status ? staffObj.account_status : 'Active');
    const roleInp = document.getElementById('perm-staff-role-input');
    if (roleInp) roleInp.value = staffObj ? (staffObj.role || '') : '';

    const isUserCb = document.getElementById('perm-is-user');
    const usernameInp = document.getElementById('perm-username');
    const sessionBadge = document.getElementById('perm-session-badge');
    if (isUserCb) isUserCb.checked = staffObj ? Number(staffObj.is_user) === 1 : false;
    if (usernameInp) usernameInp.value = staffObj ? (staffObj.username || '') : '';
    if (sessionBadge) sessionBadge.textContent = `Session v${staffObj && staffObj.session_version ? staffObj.session_version : 1}`;
    resetPermPasswordField(null);

    clearPresetHighlights();
    document.querySelectorAll('.perm-toggle').forEach(t => { t.checked = false; });
    updateActivePermissionCount();

    try {
        const res = await fetch(`api/permissions.php?action=get_permissions&staff_id=${encodeURIComponent(staffId)}`);
        const data = await res.json();
        if (!res.ok || data.status !== 'success') {
            throw new Error(data.message || `Request failed (${res.status})`);
        }

        applyModalHeaderDetails({
            full_name: data.full_name || fallbackName || staffName,
            staff_code: data.staff_code || fallbackCode || '--',
            role: data.role || (staffObj ? staffObj.role : ''),
            department: data.department || (staffObj ? staffObj.department : ''),
            avatar: data.avatar || (staffObj ? staffObj.avatar : '')
        });

        const perms = data.permissions || {};
        PERMISSION_KEYS.forEach(p => {
            const toggle = document.getElementById(`toggle-${p.id}`);
            if (toggle) {
                toggle.checked = parseInt(perms[p.id] || 0, 10) === 1;
            }
        });

        setAccountStatus(data.account_status || 'Active');
        if (roleInp && data.role !== undefined) roleInp.value = data.role || '';
        if (isUserCb) isUserCb.checked = Number(data.is_user) === 1;
        if (usernameInp) usernameInp.value = data.username || '';
        if (sessionBadge) sessionBadge.textContent = `Session v${data.session_version || 1}`;
        resetPermPasswordField(data);

        updateActivePermissionCount();
    } catch (err) {
        console.error(err);
        showToast('Error', err.message || 'Failed to load permissions from server.', 'error');
    }
}

function closePermissionsModal() {
    const modal = document.getElementById('modal-staff-permissions');
    if (modal) modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

async function savePortalCredentials() {
    const staffId = parseInt(document.getElementById('perm-staff-id')?.value || '0', 10);
    if (!staffId) return;

    const isUser = document.getElementById('perm-is-user')?.checked ? 1 : 0;
    const username = (document.getElementById('perm-username')?.value || '').trim();
    const password = document.getElementById('perm-new-password')?.value || '';
    const accountStatus = document.getElementById('perm-account-status')?.value || 'Active';

    const btn = document.getElementById('btn-save-credentials');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Saving...</span>';
    }

    try {
        const res = await fetch('api/permissions.php?action=update_credentials', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                staff_id: staffId,
                is_user: isUser,
                username: username,
                password: password,
                account_status: accountStatus
            })
        });
        const data = await res.json();
        if (!res.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to update portal credentials.');
        }

        showToast('Credentials Updated', data.message || 'Portal access updated.', 'success');
        resetPermPasswordField({
            is_user: isUser,
            password_masked: true,
            plain_password: ''
        });
        if (data.session_version) {
            const sessionBadge = document.getElementById('perm-session-badge');
            if (sessionBadge) sessionBadge.textContent = `Session v${data.session_version}`;
        }
        refreshPermissionsModalDependents(staffId);
    } catch (err) {
        console.error(err);
        showToast('Credentials Error', err.message || 'Could not update credentials.', 'error');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-user-lock"></i> <span>Save Credentials</span>';
        }
    }
}

async function forceLogoutModalStaff() {
    const staffId = parseInt(document.getElementById('perm-staff-id')?.value || '0', 10);
    if (!staffId) return;

    const btn = document.getElementById('btn-force-logout-modal');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Revoking...</span>';
    }

    try {
        const res = await fetch('api/permissions.php?action=force_logout_staff', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ staff_id: staffId })
        });
        const data = await res.json();
        if (!res.ok || data.status !== 'success') {
            throw new Error(data.message || 'Could not sign out staff session.');
        }

        const sessionBadge = document.getElementById('perm-session-badge');
        if (sessionBadge && data.session_version) {
            sessionBadge.textContent = `Session v${data.session_version}`;
        }
        showToast('Session Revoked', data.message || 'Active staff session terminated.', 'success');
        refreshPermissionsModalDependents(staffId);
    } catch (err) {
        console.error(err);
        showToast('Error', err.message || 'Failed to revoke active session.', 'error');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i> <span>Force Sign Out</span>';
        }
    }
}

async function savePermissions() {
    const staffId = document.getElementById('perm-staff-id').value;
    const accountStatus = document.getElementById('perm-account-status').value;

    const perms = {};
    PERMISSION_KEYS.forEach(p => {
        const toggle = document.getElementById(`toggle-${p.id}`);
        perms[p.id] = (toggle && toggle.checked) ? 1 : 0;
    });

    const btn = document.getElementById('btn-save-permissions');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Saving...</span>';

    const role = document.getElementById('perm-staff-role-input') ? document.getElementById('perm-staff-role-input').value.trim() : '';

    try {
        const res = await fetch('api/permissions.php?action=set_permissions', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                staff_id: staffId,
                permissions: perms,
                account_status: accountStatus,
                role: role
            })
        });
        const data = await res.json();
        if (!res.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to update permissions.');
        }

        showToast('Permissions Saved', data.message || 'Permissions updated successfully.', 'success');
        closePermissionsModal();
        refreshPermissionsModalDependents(staffId);
    } catch (err) {
        console.error(err);
        showToast('Error', err.message || 'Failed to save permissions.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>Save Permissions</span>';
    }
}
