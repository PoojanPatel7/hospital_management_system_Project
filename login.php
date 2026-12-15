<?php
require_once __DIR__ . '/api/_guard.php';
require_once __DIR__ . '/includes/hospital_config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['hospital_id'])) {
    $redirect = cp_safe_redirect_path($_GET['redirect'] ?? '', 'dashboard.php');
    header("Location: " . $redirect);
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
    <title>Hospital Staff Portal | <?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?></title>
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
    </style>
</head>
<body class="min-h-screen bg-[#F6F2EB] cp-architectural-grid text-[#182026] flex items-center justify-center p-3 sm:p-6 lg:p-8 font-sans">

    <main class="w-full max-w-[1360px] grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">

        <!-- Left Column (Desktop 7 cols): Clinical Media Showcase + Institutional Proof -->
        <div class="lg:col-span-7 flex flex-col gap-4 sm:gap-5 order-2 lg:order-1">
            <!-- Architectural Video & Facility Card -->
            <div class="cp-card cp-login-reveal overflow-hidden relative min-h-[190px] sm:min-h-[300px] lg:flex-1 flex flex-col justify-end bg-[#182026]">
                <video
                    id="login-intro-video"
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
                        <span>Clinical Operations Suite</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white tracking-tight leading-tight">
                        CarePulse OS
                    </h2>
                    <p class="text-[#E2D9CC] text-xs sm:text-sm font-medium mt-1.5 max-w-lg">
                        Unified OPD queue triage, live ICU bed monitoring, electronic patient dossiers, and staff roster management.
                    </p>
                </div>
            </div>

            <!-- Institutional Specs Strip (Tucked cleanly below form on mobile, balanced under showcase on desktop) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                <div class="cp-card cp-login-reveal p-5 sm:p-6 flex flex-col justify-between bg-white">
                    <div class="flex items-center gap-3 mb-3">
                        <img src="images/Logo.png" alt="<?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?>" class="h-9 w-auto object-contain" onerror="this.style.display='none';">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[#A8432A] bg-[#FCEEE9] border border-[#F2C9BE] px-2.5 py-0.5 rounded-full">
                            <?php echo htmlspecialchars(CP_HOSPITAL_CITY); ?>
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-[#4B5563] font-medium leading-relaxed">
                        Role-verified clinical terminal for receptionists, resident doctors, ward nurses, and hospital administrators.
                    </p>
                </div>

                <div class="cp-card cp-login-reveal p-5 sm:p-6 bg-[#182026] text-white border-[#182026] flex items-center justify-between gap-4">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#A7DFD2]">Patient Portal</div>
                        <div class="text-xl sm:text-2xl font-extrabold cp-num mt-0.5">24x7 Triage</div>
                        <a href="patient_book.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F2C9BE] hover:text-white mt-2 transition">
                            <span>Open Self-Booking Portal</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-shield-halved text-xl text-[#A7DFD2]"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column (Desktop 5 cols, Mobile Top Priority): Staff Sign-In Form -->
        <div class="lg:col-span-5 order-1 lg:order-2 flex">
            <div class="cp-card cp-login-reveal w-full p-6 sm:p-8 lg:p-10 flex flex-col justify-between bg-white">
                <div>
                    <div class="flex items-center justify-between gap-3 mb-6 pb-5 border-b border-[#E2D9CC]">
                        <div>
                            <img src="images/Logo.png" alt="<?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?>" class="h-11 sm:h-12 w-auto object-contain mb-3" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="w-11 h-11 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] items-center justify-center mb-3 hidden">
                                <i class="fa-solid fa-hospital text-lg text-[#A8432A]"></i>
                            </div>
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#182026] tracking-tight">Staff Sign In</h1>
                            <p class="text-xs sm:text-sm text-[#4B5563] font-medium mt-1">
                                Access <?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?> workspace
                            </p>
                        </div>
                        <a href="patient_book.php" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] text-xs font-bold text-[#182026] transition shrink-0">
                            <i class="fa-solid fa-calendar-check text-[#A8432A]"></i>
                            <span>Patient Book</span>
                        </a>
                    </div>

                    <!-- Accessible Inline Validation / Auth Error Box -->
                    <div id="error-msg" role="alert" tabindex="-1" class="hidden mb-5 bg-[#FEE2E2] border border-[#FCA5A5] p-3.5 rounded-xl flex items-start gap-3">
                        <i class="fa-solid fa-circle-exclamation text-[#C81E1E] mt-0.5 shrink-0"></i>
                        <p id="error-text" class="text-xs sm:text-sm text-[#991B1B] font-semibold">Invalid credentials provided.</p>
                    </div>

                    <!-- Inline Password Reset Help Notice -->
                    <div id="forgot-help-box" class="hidden mb-5 bg-[#FAF7F2] border border-[#CBBFA9] p-3.5 rounded-xl text-xs text-[#4B5563]">
                        <div class="font-bold text-[#182026] mb-1">Password Reset Procedure</div>
                        Staff passwords can be reset instantly from <strong>Staff Permissions</strong> by the Hospital Super Administrator, or call Reception Helpline <strong class="cp-num text-[#182026]"><?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></strong>.
                    </div>

                    <form id="login-form" onsubmit="handleLogin(event)" class="space-y-4">
                        <div>
                            <label for="log-username" class="block text-xs font-bold text-[#182026] mb-1.5">
                                Username / Staff Account <span class="text-[#C81E1E]">*</span>
                            </label>
                            <div class="relative">
                                <i class="fa-solid fa-user text-xs text-[#5C6470] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input
                                    type="text"
                                    id="log-username"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="Enter username or staff ID"
                                    class="cp-input !pl-9"
                                >
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="log-password" class="block text-xs font-bold text-[#182026]">
                                    Password <span class="text-[#C81E1E]">*</span>
                                </label>
                                <button type="button" onclick="toggleForgotHelp()" class="text-xs font-bold text-[#A8432A] hover:text-[#8F3721] cursor-pointer">
                                    Forgot password?
                                </button>
                            </div>
                            <div class="relative">
                                <i class="fa-solid fa-lock text-xs text-[#5C6470] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input
                                    type="password"
                                    id="log-password"
                                    required
                                    minlength="4"
                                    maxlength="50"
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    class="cp-input !pl-9 !pr-11"
                                >
                                <button type="button" onclick="togglePassword('log-password', 'eye-icon')" class="absolute inset-y-0 right-0 flex items-center px-3.5 text-[#5C6470] hover:text-[#182026] cursor-pointer" aria-label="Show or hide password">
                                    <i id="eye-icon" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <label class="flex items-center gap-2 cursor-pointer text-xs sm:text-sm text-[#4B5563] font-medium select-none">
                                <input type="checkbox" checked class="h-4 w-4 accent-[#A8432A] border-[#CBBFA9] rounded">
                                <span>Keep session active on this terminal</span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            id="btn-submit"
                            class="cp-btn cp-btn-primary w-full !min-h-[48px] text-sm sm:text-base mt-2"
                        >
                            <span>Sign In to Workspace</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>
                </div>

                <div class="mt-6 pt-5 border-t border-[#E2D9CC] space-y-3">
                    <button type="button" onclick="if(typeof triggerPWAInstall==='function') triggerPWAInstall();" class="cp-btn cp-btn-secondary w-full !text-xs">
                        <i class="fa-solid fa-mobile-screen-button text-[#A8432A]"></i>
                        <span>Install Clinical App on Phone / PC</span>
                    </button>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#4B5563]">
                        <span>New clinic branch? <a href="register_hospital.php" class="font-bold text-[#A8432A] hover:underline">Register Hospital</a></span>
                        <a href="about.php" class="font-semibold text-[#5C6470] hover:text-[#182026] transition">About Bhooma Medicare</a>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (window.CarePulseMotion) {
                CarePulseMotion.staggerEnter('.cp-login-reveal', { y: 12, duration: 0.24, stagger: 0.04 });
            }

            const vid = document.getElementById('login-intro-video');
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

        function toggleForgotHelp() {
            const box = document.getElementById('forgot-help-box');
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

        async function handleLogin(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-submit');
            const errBox = document.getElementById('error-msg');
            const errText = document.getElementById('error-text');
            const password = document.getElementById('log-password').value;

            if (password.length < 4 || password.length > 50) {
                errText.textContent = "Password must be at least 4 characters.";
                errBox.classList.remove('hidden');
                errBox.focus();
                return;
            }

            const originalBtnHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Authenticating...</span>';
            btn.disabled = true;
            errBox.classList.add('hidden');

            const urlParams = new URLSearchParams(window.location.search);
            const redirectParam = urlParams.get('redirect') || '';

            const payload = {
                username: document.getElementById('log-username').value.trim(),
                password: password,
                redirect: redirectParam
            };

            try {
                const res = await fetch('api/auth.php?action=login', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(payload)
                });

                const raw = await res.text();
                let data;
                try {
                    data = JSON.parse(raw);
                } catch (parseErr) {
                    throw new Error("Invalid server response. Please try again later.");
                }

                if (data.status === 'success') {
                    btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Signed In</span>';
                    btn.classList.remove('cp-btn-primary');
                    btn.classList.add('cp-btn-pine');
                    setTimeout(() => {
                        window.location.href = redirectParam || data.redirect || 'dashboard.php';
                    }, 350);
                } else {
                    errText.textContent = data.message || "Invalid username or password.";
                    errBox.classList.remove('hidden');
                    errBox.focus();
                    btn.innerHTML = originalBtnHtml;
                    btn.disabled = false;
                }
            } catch (error) {
                errText.textContent = error.message || "Network error occurred.";
                errBox.classList.remove('hidden');
                errBox.focus();
                btn.innerHTML = originalBtnHtml;
                btn.disabled = false;
            }
        }
    </script>
    <script src="assets/js/carepulse-motion.js"></script>
    <?php include_once __DIR__ . '/includes/pwa_ui.php'; ?>
</body>
</html>
