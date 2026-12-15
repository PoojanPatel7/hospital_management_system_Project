<?php
require_once __DIR__ . '/api/_guard.php';
require_once __DIR__ . '/includes/hospital_config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['hospital_id'])) {
    header("Location: dashboard.php");
    exit;
}
$csrfToken = cp_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken); ?>">
    <title>Register Hospital Workspace | <?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?></title>
    <?php include_once __DIR__ . '/includes/pwa_meta.php'; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/data-loader.js?v=<?php echo @filemtime(__DIR__ . '/js/data-loader.js') ?: '1'; ?>"></script>
    <style>
        video::-webkit-media-controls { display: none !important; }
        .cp-architectural-grid {
            background-image: linear-gradient(to right, rgba(203, 191, 169, 0.25) 1px, transparent 1px),
                              linear-gradient(to bottom, rgba(203, 191, 169, 0.25) 1px, transparent 1px);
            background-size: 36px 36px;
        }
        #cp-status-slot:empty { display: none; }
        #cp-status-slot:has(#cp-inline-status.hidden) { display: none; }
    </style>
</head>
<body class="min-h-screen bg-[#F6F2EB] cp-architectural-grid text-[#182026] flex items-center justify-center p-3 sm:p-6 lg:p-8 font-sans">

    <main class="w-full max-w-[1360px] grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">

        <!-- Left Column (Desktop 7 cols, Mobile Secondary): Clinical Media Showcase + Institutional Proof -->
        <div class="lg:col-span-7 flex flex-col gap-4 sm:gap-5 order-2 lg:order-1">
            <!-- Architectural Video & Facility Card -->
            <div class="cp-card cp-register-reveal overflow-hidden relative min-h-[200px] sm:min-h-[300px] lg:flex-1 flex flex-col justify-end bg-[#182026]">
                <video
                    id="register-intro-video"
                    autoplay loop muted playsinline
                    class="absolute inset-0 w-full h-full object-cover pointer-events-none select-none z-0 opacity-85"
                    poster="images/Login.png"
                >
                    <source src="video/intro.mp4" type="video/mp4">
                </video>
                <div class="absolute inset-0 bg-gradient-to-t from-[#182026] via-[#182026]/55 to-transparent z-10 pointer-events-none"></div>

                <div class="relative z-20 p-5 sm:p-8 pointer-events-none">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#182026]/85 border border-white/25 text-white text-[11px] font-bold uppercase tracking-wider mb-3">
                        <span class="w-2 h-2 rounded-full bg-[#34D399]"></span>
                        <span>Network Expansion</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white tracking-tight leading-tight">
                        Modernize Operations
                    </h2>
                    <p class="text-[#E2D9CC] text-xs sm:text-sm font-medium mt-1.5 max-w-lg">
                        Join the CarePulse OS network to unify OPD queue triage, live ICU bed observation, and verified electronic patient dossiers.
                    </p>
                </div>
            </div>

            <!-- Institutional Specs Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                <div class="cp-card cp-register-reveal p-5 sm:p-6 flex flex-col justify-between bg-white">
                    <div class="flex items-center gap-3 mb-3">
                        <img src="images/Logo.png" alt="<?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?>" class="h-9 w-auto object-contain" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="hidden w-9 h-9 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] items-center justify-center shrink-0">
                            <i class="fa-solid fa-building-user text-sm text-[#A8432A]"></i>
                        </div>
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2.5 py-0.5 rounded-full">
                            Enterprise Setup
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
                        Set up your administrative workspace in seconds. Begin managing inpatient beds, queueing patients, and adding doctors immediately.
                    </p>
                </div>

                <div class="cp-card cp-register-reveal p-5 sm:p-6 bg-[#182026] text-white border-[#182026] flex items-center justify-between gap-4">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#A7DFD2]">Clinical Onboarding</div>
                        <div class="text-xl sm:text-2xl font-extrabold cp-num mt-0.5">24/7 Support</div>
                        <div class="text-xs text-[#E2D9CC] cp-num mt-1">
                            Helpline: <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?>
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-headset text-xl text-[#A7DFD2]"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column (Desktop 5 cols, Mobile Top Priority): Hospital Workspace Registration Form -->
        <div class="lg:col-span-5 order-1 lg:order-2 flex">
            <div class="cp-card cp-register-reveal w-full p-6 sm:p-8 lg:p-10 flex flex-col justify-between bg-white">
                <div>
                    <div class="flex items-center justify-between gap-3 mb-5 pb-4 border-b border-[#E2D9CC]">
                        <div>
                            <img src="images/Logo.png" alt="<?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?>" class="h-11 sm:h-12 w-auto object-contain mb-3" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] items-center justify-center mb-3 hidden">
                                <i class="fa-solid fa-building-user text-lg text-[#A8432A]"></i>
                            </div>
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight">Create Workspace</h1>
                            <p class="text-xs sm:text-sm text-[#4B5563] font-medium mt-1">
                                Register your medical facility on CarePulse OS
                            </p>
                        </div>
                        <a href="login.php" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-xs font-bold text-[#182026] transition shrink-0">
                            <i class="fa-solid fa-right-to-bracket text-[#A8432A]"></i>
                            <span>Sign In</span>
                        </a>
                    </div>

                    <!-- Inline Preloader Status Slot (Populated during submission without blocking page) -->
                    <div id="cp-status-slot" class="mb-4"></div>

                    <!-- Accessible Inline Validation / Registration Error Box -->
                    <div id="error-msg" role="alert" tabindex="-1" class="hidden mb-5 bg-[#FEE2E2] border border-[#FCA5A5] p-3.5 rounded-xl flex items-start gap-3">
                        <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 shrink-0"></i>
                        <p id="error-text" class="text-xs sm:text-sm text-[#991B1B] font-semibold">Please correct the errors below.</p>
                    </div>

                    <form id="register-form" onsubmit="handleRegister(event)" class="space-y-4">
                        <div>
                            <label for="reg-name" class="block text-xs font-bold text-[#182026] mb-1.5">
                                Facility Name <span class="text-[#C81E1E]">*</span>
                            </label>
                            <div class="relative">
                                <i class="fa-solid fa-hospital text-xs text-[#5C6470] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input
                                    type="text"
                                    id="reg-name"
                                    required
                                    autofocus
                                    autocomplete="organization"
                                    placeholder="e.g. Bhooma Medicare Hospital"
                                    class="cp-input !pl-9"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="reg-username" class="block text-xs font-bold text-[#182026] mb-1.5">
                                Admin Username <span class="text-[#C81E1E]">*</span>
                            </label>
                            <div class="relative">
                                <i class="fa-solid fa-user-shield text-xs text-[#5C6470] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input
                                    type="text"
                                    id="reg-username"
                                    required
                                    autocomplete="username"
                                    placeholder="Choose administrator username"
                                    class="cp-input !pl-9"
                                >
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="reg-password" class="block text-xs font-bold text-[#182026]">
                                    Password <span class="text-[#C81E1E]">*</span>
                                </label>
                                <span class="text-[11px] font-semibold text-[#5C6470] cp-num">8-20 characters</span>
                            </div>
                            <div class="relative">
                                <i class="fa-solid fa-lock text-xs text-[#5C6470] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input
                                    type="password"
                                    id="reg-password"
                                    required
                                    minlength="8"
                                    maxlength="20"
                                    autocomplete="new-password"
                                    placeholder="Create a secure password"
                                    class="cp-input !pl-9 !pr-11"
                                >
                                <button type="button" onclick="togglePassword('reg-password', 'reg-eye-icon')" class="absolute inset-y-0 right-0 flex items-center justify-center min-w-[44px] px-3 text-[#5C6470] hover:text-[#182026] cursor-pointer" aria-label="Show or hide password">
                                    <i id="reg-eye-icon" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="reg-confirm-password" class="block text-xs font-bold text-[#182026] mb-1.5">
                                Confirm Password <span class="text-[#C81E1E]">*</span>
                            </label>
                            <div class="relative">
                                <i class="fa-solid fa-key text-xs text-[#5C6470] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input
                                    type="password"
                                    id="reg-confirm-password"
                                    required
                                    minlength="8"
                                    maxlength="20"
                                    autocomplete="new-password"
                                    placeholder="Re-enter password to confirm"
                                    class="cp-input !pl-9 !pr-11"
                                >
                                <button type="button" onclick="togglePassword('reg-confirm-password', 'reg-confirm-eye-icon')" class="absolute inset-y-0 right-0 flex items-center justify-center min-w-[44px] px-3 text-[#5C6470] hover:text-[#182026] cursor-pointer" aria-label="Show or hide confirm password">
                                    <i id="reg-confirm-eye-icon" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div class="pt-1 space-y-2">
                            <label class="flex items-start gap-2.5 cursor-pointer text-xs sm:text-sm text-[#4B5563] font-medium select-none min-h-[44px] py-1">
                                <input type="checkbox" id="reg-terms" required class="mt-0.5 h-4 w-4 accent-[#A8432A] border-[#CBBFA9] rounded shrink-0">
                                <span>
                                    I agree to the
                                    <button type="button" onclick="toggleTermsNotice()" class="font-bold text-[#A8432A] hover:text-[#8F3721] underline cursor-pointer">
                                        Workspace Terms &amp; Data Privacy
                                    </button>.
                                </span>
                            </label>

                            <div id="terms-notice-box" class="hidden bg-[#FAF7F2] border border-[#CBBFA9] p-3 rounded-xl text-xs text-[#4B5563] leading-relaxed">
                                <div class="font-bold text-[#182026] mb-1">On-Premises Hospital Workspace Terms</div>
                                Patient records, staff credentials, and consultation logs remain isolated inside your facility's local MariaDB instance under role-based access control.
                            </div>
                        </div>

                        <button
                            type="submit"
                            id="btn-reg-submit"
                            class="cp-btn cp-btn-primary w-full !min-h-[48px] text-sm sm:text-base mt-1"
                        >
                            <span>Create Account</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>
                </div>

                <div class="mt-6 pt-5 border-t border-[#E2D9CC] space-y-3">
                    <button type="button" onclick="if(typeof triggerPWAInstall==='function') triggerPWAInstall();" class="cp-btn cp-btn-secondary w-full !min-h-[44px] !text-xs">
                        <i class="fa-solid fa-mobile-screen-button text-[#A8432A]"></i>
                        <span>Install Clinical App on Phone / PC</span>
                    </button>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#4B5563]">
                        <span>Already have an account? <a href="login.php" class="font-bold text-[#A8432A] hover:underline">Sign In</a></span>
                        <a href="about.php" class="font-semibold text-[#5C6470] hover:text-[#182026] transition">About Hospital</a>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (window.CarePulseMotion) {
                CarePulseMotion.staggerEnter('.cp-register-reveal', { y: 12, duration: 0.24, stagger: 0.04 });
            }

            const vid = document.getElementById('register-intro-video');
            if (vid) {
                vid.muted = true;
                const playVid = () => {
                    const p = vid.play();
                    if (p !== undefined) {
                        p.catch(() => { vid.muted = true; });
                    }
                };
                playVid();
                vid.addEventListener('ended', () => { vid.currentTime = 0; playVid(); });
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden && vid.paused) playVid();
                });
            }
        });

        function toggleTermsNotice() {
            const box = document.getElementById('terms-notice-box');
            if (box) box.classList.toggle('hidden');
        }

        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-regular fa-eye-slash text-sm text-[#182026]';
            } else {
                input.type = 'password';
                icon.className = 'fa-regular fa-eye text-sm text-[#5C6470]';
            }
        }

        function showRegisterError(message, focusFieldId) {
            const errBox = document.getElementById('error-msg');
            const errText = document.getElementById('error-text');
            if (errText) errText.textContent = message;
            if (errBox) {
                errBox.classList.remove('hidden');
                errBox.focus();
            }
            if (focusFieldId) {
                const field = document.getElementById(focusFieldId);
                if (field) field.setAttribute('aria-invalid', 'true');
            }
        }

        async function handleRegister(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-reg-submit');
            const errBox = document.getElementById('error-msg');

            ['reg-name', 'reg-username', 'reg-password', 'reg-confirm-password'].forEach((id) => {
                document.getElementById(id)?.removeAttribute('aria-invalid');
            });

            const name = document.getElementById('reg-name').value.trim();
            const username = document.getElementById('reg-username').value.trim();
            const password = document.getElementById('reg-password').value;
            const confirmPassword = document.getElementById('reg-confirm-password').value;

            if (!name || !username) {
                showRegisterError("Facility name and admin username are required.", !name ? 'reg-name' : 'reg-username');
                return;
            }

            if (password.length < 8 || password.length > 20) {
                showRegisterError("Password must be between 8 and 20 characters.", 'reg-password');
                return;
            }

            if (password !== confirmPassword) {
                showRegisterError("Passwords do not match. Please try again.", 'reg-confirm-password');
                return;
            }

            const originalBtnHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-shield-halved"></i> <span>Creating Workspace...</span>';
            btn.disabled = true;
            errBox.classList.add('hidden');

            if (window.HospitalPreloader) {
                HospitalPreloader.show({
                    title: 'Creating Workspace',
                    subtitle: 'Provisioning hospital workspace on CarePulse OS...'
                });
            }

            const payload = {
                name: name,
                username: username,
                password: password
            };

            try {
                const res = await fetch('api/auth.php?action=register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                const raw = await res.text();
                let data;
                try {
                    data = JSON.parse(raw);
                } catch (parseErr) {
                    throw new Error("Server error. Please contact support or try again later.");
                }

                if (data.status === 'success') {
                    if (window.HospitalPreloader) {
                        HospitalPreloader.setSuccess('Workspace created. Redirecting to Command Dashboard...');
                    }
                    btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Account Created!</span>';
                    btn.classList.remove('cp-btn-primary');
                    btn.classList.add('cp-btn-pine');
                    setTimeout(() => {
                        window.location.href = data.redirect || 'settings.php?tab=hospital&welcome=1';
                    }, 450);
                } else {
                    if (window.HospitalPreloader) HospitalPreloader.hide(true);
                    showRegisterError(data.message || "Registration failed. Username might be taken.");
                    btn.innerHTML = originalBtnHtml;
                    btn.disabled = false;
                }
            } catch (error) {
                if (window.HospitalPreloader) HospitalPreloader.hide(true);
                showRegisterError(error.message || "Network error occurred.");
                btn.innerHTML = originalBtnHtml;
                btn.disabled = false;
            }
        }
    </script>
    <script src="assets/js/carepulse-motion.js"></script>
    <?php include_once __DIR__ . '/includes/pwa_ui.php'; ?>
</body>
</html>
