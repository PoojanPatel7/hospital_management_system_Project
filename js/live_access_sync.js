/**
 * live_access_sync.js
 * Real-Time RBAC & Role Enforcement Engine for Hospital Management System.
 * Polls access status, synchronizes active session permissions live across devices,
 * and restricts unauthorized views immediately without requiring manual reload.
 */
(function() {
    let lastKnownRole = null;
    let lastCanViewFiles = null;
    let lastCanManageAppts = null;
    let lastAccountStatus = null;
    let isChecking = false;

    async function checkAccessStatus() {
        if (isChecking) return;
        isChecking = true;

        try {
            const res = await fetch('api/auth.php?action=check_access_status', {
                cache: 'no-store',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!res.ok) {
                isChecking = false;
                return;
            }

            const data = await res.json();

            // 1. Account blocked / suspended check
            if (data.status === 'blocked') {
                alert("Account Alert: " + (data.message || "Your staff account has been deactivated or blocked by the administrator."));
                window.location.href = 'login.php?error=' + encodeURIComponent(data.message || 'Account blocked');
                return;
            }

            if (data.status !== 'success') {
                isChecking = false;
                return;
            }

            if (data.is_admin) {
                window.currentUserIsAdmin = true;
                window.currentUserCanViewFiles = true;
                window.currentUserCanUpload = true;
                document.querySelectorAll('.user-role-display').forEach(el => {
                    if (data.role && el.textContent.trim() !== data.role) {
                        el.textContent = data.role;
                    }
                });
                isChecking = false;
                return;
            }

            const currentRole = (data.role || 'Staff Member').trim();
            const perms = data.permissions || {};
            const canViewFiles = parseInt(perms.can_view_files || 0) === 1;
            const canUpload = parseInt(perms.can_upload || 0) === 1;
            const canManageAppts = parseInt(perms.can_manage_appointments || 0) === 1;
            const accountStatus = (data.account_status || 'Active').trim();

            // 2. Update all role text displays across the DOM live
            document.querySelectorAll('.user-role-display').forEach(el => {
                if (el.textContent.trim() !== currentRole) {
                    el.textContent = currentRole;
                }
            });

            // 3. First-run baseline initialization
            if (lastKnownRole === null) {
                lastKnownRole = currentRole;
                lastCanViewFiles = canViewFiles;
                lastCanManageAppts = canManageAppts;
                lastAccountStatus = accountStatus;
                isChecking = false;
                return;
            }

            // 4. Detect live changes while page is open on device
            const roleChanged = (lastKnownRole !== currentRole);
            const viewFilesChanged = (lastCanViewFiles !== canViewFiles);
            const apptsChanged = (lastCanManageAppts !== canManageAppts);

            if (roleChanged || viewFilesChanged || apptsChanged) {
                console.log("[LiveAccessSync] Active role/permission updated:", {
                    oldRole: lastKnownRole,
                    newRole: currentRole,
                    canViewFiles,
                    canUpload
                });

                lastKnownRole = currentRole;
                lastCanViewFiles = canViewFiles;
                lastCanManageAppts = canManageAppts;

                const currentPath = window.location.pathname.toLowerCase();

                // Live Navigation Item Toggles in Sidebar & Header
                document.querySelectorAll('a[href*="history.php"]').forEach(link => {
                    link.style.display = canViewFiles ? '' : 'none';
                });

                // A. Restricted on History or File Viewer pages
                if (!canViewFiles && (currentPath.includes('history.php') || currentPath.includes('patient_file_view.php'))) {
                    alert("Permission Updated: Your staff account is now set to Upload-Only by Administrator. File browsing is restricted. Redirecting to dashboard...");
                    window.location.href = 'dashboard.php';
                    return;
                }

                // B. Restricted on Appointments page
                if (!canManageAppts && currentPath.includes('appointments.php')) {
                    alert("Permission Updated: Appointment management has been restricted by Administrator. Redirecting...");
                    window.location.href = 'dashboard.php';
                    return;
                }

                // C. Live updates inside Patient Profile (patient_profile.php)
                if (currentPath.includes('patient_profile.php')) {
                    window.currentUserCanViewFiles = canViewFiles;
                    window.currentUserCanUpload = canUpload;

                    if (!canViewFiles) {
                        // Switch immediately away from medical case file to upload
                        if (typeof openSection === 'function') {
                            openSection('section-upload-files');
                        }

                        // Lock / Disable Medical Case File tile and pills
                        const medPill = document.getElementById('nav-pill-medical-file');
                        if (medPill) {
                            medPill.classList.add('opacity-40', 'pointer-events-none');
                            medPill.title = 'Restricted (Upload-Only)';
                        }

                        // Replace file grid views with restricted notice
                        const gridEl = document.getElementById('normal-files-grid-view');
                        const fullEl = document.getElementById('normal-files-full-view');
                        const restrictedNotice = `
                            <div class="col-span-full py-12 px-6 text-center bg-amber-50/90 rounded-2xl border border-amber-200 shadow-2xs">
                                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl mx-auto mb-3">
                                    <i class="fa-solid fa-lock"></i>
                                </div>
                                <h4 class="font-black text-slate-800 text-sm">File Archive Restricted</h4>
                                <p class="text-xs text-slate-600 mt-1 max-w-md mx-auto">
                                    Your role was updated to <strong>Upload-Only</strong> in real time. Viewing past clinical files is restricted. Use the <em>Upload Scans</em> tab to attach new patient records.
                                </p>
                            </div>
                        `;
                        if (gridEl) gridEl.innerHTML = restrictedNotice;
                        if (fullEl) fullEl.innerHTML = restrictedNotice;

                        if (typeof showToast === 'function') {
                            showToast("Permissions Synchronized", "Your role is now Upload-Only. Medical files are protected.", "warning");
                        }
                    } else {
                        // Re-enable if view permission was granted
                        const medPill = document.getElementById('nav-pill-medical-file');
                        if (medPill) {
                            medPill.classList.remove('opacity-40', 'pointer-events-none');
                            medPill.title = '';
                        }
                    }
                }

                // D. Show toast notification on screen
                if (typeof showToast === 'function') {
                    showToast("Access Updated", `Your role is now: ${currentRole}`, "success");
                }
            }

        } catch (err) {
            // Silently ignore temporary offline or network packet loss
        } finally {
            isChecking = false;
        }
    }

    // Run first check after DOM content ready, then repeat every 3.5 seconds
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(checkAccessStatus, 800);
            setInterval(checkAccessStatus, 3500);
        });
    } else {
        setTimeout(checkAccessStatus, 800);
        setInterval(checkAccessStatus, 3500);
    }
})();
