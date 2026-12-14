<!-- ================= PWA MOBILE INSTALL ENGINE & UI ================= -->
<div id="mobile-pwa-install-banner" class="hidden fixed z-[200] left-3 right-3 sm:left-auto sm:right-6 sm:w-96 transition-all duration-200 transform translate-y-10 opacity-0 pointer-events-auto select-none" style="bottom: 78px;">
  <div class="bg-[#182026] text-white p-3.5 rounded-2xl shadow-xl border border-[#2C3740] flex items-center justify-between gap-3">
    <div class="w-11 h-11 rounded-xl bg-white p-1 flex items-center justify-center shrink-0 border border-[#E2D9CC]">
      <img src="images/icons/icon-192x192.png" alt="Hospital App Logo" class="w-full h-full object-contain">
    </div>
    <div class="min-w-0 flex-1">
      <div class="flex items-center gap-1.5">
        <h4 class="text-xs font-extrabold text-white truncate">Bhooma Medicare</h4>
        <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 bg-[#A8432A]/30 text-[#FDE8E2] border border-[#A8432A]/60 rounded">PWA</span>
      </div>
      <p class="text-[11px] text-[#D1D5DB] truncate mt-0.5" id="pwa-banner-subtext">Install Hospital App</p>
    </div>
    <div class="flex items-center gap-1.5 shrink-0">
      <button type="button" onclick="triggerPWAInstall(this)" id="pwa-banner-action-btn" class="cp-btn cp-btn-primary !min-h-[38px] !px-3.5 !py-1.5 !text-xs">
        <i class="fa-solid fa-download text-[11px]" id="pwa-btn-icon"></i>
        <span id="pwa-btn-label">Install</span>
      </button>
      <button type="button" onclick="dismissPWABanner()" class="w-8 h-8 flex items-center justify-center text-[#9CA3AF] hover:text-white rounded-lg transition text-xs cursor-pointer" aria-label="Dismiss install banner">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
  </div>
</div>

<div id="pwa-insecure-http-notice" class="hidden fixed z-[200] bottom-20 left-3 right-3 sm:left-auto sm:right-6 sm:w-96 bg-[#78350F] border border-[#FCD34D] text-white p-3.5 rounded-2xl shadow-xl text-xs space-y-2">
  <div class="flex items-start justify-between gap-2">
    <div class="flex items-center gap-2 font-bold text-[#FEF3C7]">
      <i class="fa-solid fa-shield-halved text-sm"></i>
      <span>Enable 1-Tap App Install</span>
    </div>
    <button type="button" onclick="document.getElementById('pwa-insecure-http-notice').remove()" class="text-[#FEF3C7] hover:text-white" aria-label="Close HTTPS notice">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>
  <p class="text-[11px] text-[#FEF3C7]">
    Android Chrome requires <strong>HTTPS</strong> to install the full app. Open securely below:
  </p>
  <a id="btn-switch-https" href="#" class="cp-btn cp-btn-pine w-full !min-h-[38px] !text-xs">
    <i class="fa-solid fa-lock text-[10px]"></i>
    <span>Open via Secure HTTPS</span>
  </a>
</div>

<div id="ios-direct-hint" class="hidden fixed bottom-2 left-4 right-4 z-50 bg-[#182026] text-white p-3 rounded-2xl shadow-xl border border-[#2C3740] text-xs flex items-center justify-between gap-2">
  <div class="flex items-center gap-2">
    <div class="w-8 h-8 rounded-lg bg-[#A8432A] flex items-center justify-center text-white shrink-0">
      <i class="fa-solid fa-arrow-up-from-bracket text-xs"></i>
    </div>
    <div>
      <span class="font-bold">iPhone Install:</span> Tap <span class="font-bold text-[#FDE8E2]">Share</span> and choose <span class="font-bold">"Add to Home Screen"</span>
    </div>
  </div>
  <button type="button" onclick="document.getElementById('ios-direct-hint').classList.add('hidden')" class="w-8 h-8 flex items-center justify-center text-[#9CA3AF] hover:text-white rounded-md text-xs" aria-label="Dismiss iPhone hint">
    <i class="fa-solid fa-xmark"></i>
  </button>
</div>

<script>
  (function() {
    var isStandalone = window.matchMedia('(display-mode: standalone)').matches ||
                       window.navigator.standalone === true ||
                       document.referrer.includes('android-app://') ||
                       window.location.search.includes('source=pwa');

    window.deferredPWAInstallPrompt = null;
    window.autoTriggerInstallOnPrompt = false;
    window.isPWAInstalled = isStandalone;

    var isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    var isInsecureLan = location.protocol === 'http:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1';

    function adjustPWABannerPosition() {
      var banner = document.getElementById('mobile-pwa-install-banner');
      if (!banner) return;
      var bottomNav = document.getElementById('app-bottom-navbar');
      banner.style.bottom = (bottomNav && window.innerWidth < 768) ? '78px' : '16px';
    }

    function showDirectBanner() {
      if (window.isPWAInstalled) return;
      var dismissedUntil = localStorage.getItem('hms_pwa_banner_dismissed_until');
      if (dismissedUntil && Date.now() < parseInt(dismissedUntil, 10)) return;

      if (isInsecureLan && /Android|Mobile/i.test(navigator.userAgent)) {
        var notice = document.getElementById('pwa-insecure-http-notice');
        var switchBtn = document.getElementById('btn-switch-https');
        if (notice && switchBtn) {
          switchBtn.href = 'https://' + location.hostname + location.pathname + location.search;
          notice.classList.remove('hidden');
          return;
        }
      }

      var banner = document.getElementById('mobile-pwa-install-banner');
      if (!banner) return;
      adjustPWABannerPosition();

      var btnLabel = document.getElementById('pwa-btn-label');
      var subText = document.getElementById('pwa-banner-subtext');
      if (isIOS) {
        if (btnLabel) btnLabel.textContent = 'Add';
        if (subText) subText.textContent = 'Tap Share -> Add to Screen';
      }

      banner.classList.remove('hidden');
      setTimeout(function() {
        banner.classList.remove('translate-y-10', 'opacity-0');
        banner.classList.add('translate-y-0', 'opacity-100');
      }, 60);
    }

    window.addEventListener('resize', adjustPWABannerPosition);
    window.addEventListener('beforeinstallprompt', function(e) {
      e.preventDefault();
      window.deferredPWAInstallPrompt = e;
      document.querySelectorAll('.pwa-install-btn').forEach(function(btn) {
        btn.classList.remove('hidden');
        btn.style.display = 'flex';
      });
      if (window.autoTriggerInstallOnPrompt) {
        window.autoTriggerInstallOnPrompt = false;
        triggerPWAInstall();
        return;
      }
    });

    window.addEventListener('appinstalled', function() {
      window.deferredPWAInstallPrompt = null;
      window.isPWAInstalled = true;
      var banner = document.getElementById('mobile-pwa-install-banner');
      if (banner) banner.style.display = 'none';
      var notice = document.getElementById('pwa-insecure-http-notice');
      if (notice) notice.style.display = 'none';
      document.querySelectorAll('.pwa-install-btn').forEach(function(btn) {
        btn.classList.add('hidden');
        btn.style.display = 'none';
      });
    });
  })();

  function triggerPWAInstall(btnElement) {
    var isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    if (window.deferredPWAInstallPrompt) {
      window.deferredPWAInstallPrompt.prompt();
      window.deferredPWAInstallPrompt.userChoice.then(function(choice) {
        if (choice.outcome === 'accepted') {
          var banner = document.getElementById('mobile-pwa-install-banner');
          if (banner) banner.style.display = 'none';
        }
        window.deferredPWAInstallPrompt = null;
      });
      return;
    }
    if (!isIOS) {
      window.autoTriggerInstallOnPrompt = true;
      if (btnElement) {
        var label = btnElement.querySelector('span');
        if (label) label.textContent = 'Installing...';
      }
      var isInsecure = location.protocol === 'http:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1';
      if (isInsecure) {
        var notice = document.getElementById('pwa-insecure-http-notice');
        if (notice) notice.classList.remove('hidden');
        return;
      }
      if (typeof showToast === 'function') {
        showToast('Install App', 'Open browser menu and tap Install App / Add to Home Screen.', 'success');
      }
      return;
    }
    var hint = document.getElementById('ios-direct-hint');
    if (hint) hint.classList.remove('hidden');
  }

  function dismissPWABanner() {
    var banner = document.getElementById('mobile-pwa-install-banner');
    if (banner) {
      banner.classList.remove('translate-y-0', 'opacity-100');
      banner.classList.add('translate-y-10', 'opacity-0');
      setTimeout(function() { banner.classList.add('hidden'); }, 220);
    }
    localStorage.setItem('hms_pwa_banner_dismissed_until', (Date.now() + 2 * 60 * 60 * 1000).toString());
  }
</script>
