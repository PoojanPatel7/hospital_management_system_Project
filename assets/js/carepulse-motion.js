/**
 * CarePulse OS — Motion Choreography, Command Palette, Privacy Mode & Accessibility
 * Enforces Direction Contract (.bunshin/direction.md):
 *  - GPU-composited transforms & opacity only (never animates width/height/top/left)
 *  - Respects prefers-reduced-motion: reduce
 *  - Initial mount staggers run once (never on 15s polling updates)
 */
(function (window) {
  'use strict';

  const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

  const CarePulseMotion = {
    isReduced() {
      return reducedMotionQuery.matches;
    },

    /**
     * One-time entrance stagger for card grids & sections (240ms, 12px Y, 40ms stagger)
     */
    staggerEnter(selector, opts = {}) {
      const nodes = Array.from(document.querySelectorAll(selector)).filter(
        (el) => !el.hasAttribute('data-cp-animated')
      );
      if (!nodes.length) return;

      nodes.forEach((el) => el.setAttribute('data-cp-animated', '1'));
      if (this.isReduced() || typeof window.gsap === 'undefined') return;

      const mm = window.gsap.matchMedia();
      mm.add('(prefers-reduced-motion: no-preference)', () => {
        window.gsap.fromTo(
          nodes,
          { opacity: 0, y: opts.y ?? 12 },
          {
            opacity: 1,
            y: 0,
            duration: opts.duration ?? 0.24,
            stagger: opts.stagger ?? 0.04,
            ease: 'power2.out',
            clearProps: 'transform,opacity'
          }
        );
      });
    },

    /**
     * Tactile row feedback when advancing queue/clinical stages
     */
    pulseRow(el) {
      if (!el || this.isReduced() || typeof window.gsap === 'undefined') return;
      window.gsap.fromTo(
        el,
        { opacity: 0.72, x: 8 },
        { opacity: 1, x: 0, duration: 0.16, ease: 'power2.out', clearProps: 'transform,opacity' }
      );
    }
  };

  /* --------------------------------------------------------------------------
     Front-Desk Privacy Mode (Masks patient full names on reception displays)
     -------------------------------------------------------------------------- */
  function applyPrivacyState(enabled) {
    document.documentElement.classList.toggle('cp-privacy-mode', enabled);
    document.querySelectorAll('[data-cp-privacy-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
      const lbl = btn.querySelector('.cp-privacy-label');
      if (lbl) lbl.textContent = enabled ? 'Privacy: On' : 'Privacy: Off';
      if (enabled) {
        btn.classList.remove('bg-[#FAF7F2]', 'hover:bg-[#F2ECE1]', 'text-[#182026]', 'border-[#E2D9CC]', 'bg-white', 'bg-[#A8432A]', 'border-[#A8432A]');
        btn.classList.add('bg-[#182026]', 'text-white', 'border-[#182026]');
      } else {
        btn.classList.remove('bg-[#182026]', 'bg-[#A8432A]', 'text-white', 'border-[#182026]', 'border-[#A8432A]');
        btn.classList.add('bg-white', 'hover:bg-[#FAF7F2]', 'text-[#182026]', 'border-[#E2D9CC]');
      }
    });
  }

  window.toggleCarePulsePrivacy = function () {
    const next = !document.documentElement.classList.contains('cp-privacy-mode');
    try {
      localStorage.setItem('cp_privacy_mode', next ? '1' : '0');
    } catch (e) {}
    applyPrivacyState(next);
    if (typeof window.showToast === 'function') {
      window.showToast(
        next ? 'Privacy Mode On' : 'Privacy Mode Off',
        next ? 'Patient names masked on screen. Hover any field to reveal.' : 'Patient names restored to normal view.',
        'success'
      );
    }
  };

  /* --------------------------------------------------------------------------
     Unified Ctrl+K / Cmd+K Quick Clinical Command Palette
     -------------------------------------------------------------------------- */
  const COMMAND_ROUTES = [
    { label: 'Command Dashboard', hint: 'KPIs & Live Ops', href: 'dashboard.php', icon: 'fa-solid fa-gauge-high' },
    { label: 'Live OPD Queue', hint: 'Check-In -> Engage -> Out', href: 'queue.php', icon: 'fa-solid fa-bars-staggered' },
    { label: 'Live Bed Observation & ICU', hint: 'Ward & Bedside Vitals', href: 'beds.php', icon: 'fa-solid fa-bed-pulse' },
    { label: 'Reception Desk & Registration', hint: 'New Walk-In Patient', href: 'index.php', icon: 'fa-solid fa-hospital-user' },
    { label: 'Patient Directory', hint: 'Search MRN & Records', href: 'patients.php', icon: 'fa-solid fa-address-book' },
    { label: 'Book Appointment (Staff)', hint: 'Schedule Consultation', href: 'appointments.php?action=new', icon: 'fa-solid fa-calendar-plus' },
    { label: 'Public Patient Booking Portal', hint: 'Self-Booking View', href: 'patient_book.php', icon: 'fa-solid fa-globe' },
    { label: 'Appointments Schedule', hint: 'Daily Calendar', href: 'appointments.php', icon: 'fa-solid fa-calendar-check' },
    { label: 'Waiting Lounge TV Display', hint: 'Full-Screen Token Board', href: 'queue.php?view=tv', icon: 'fa-solid fa-tv' },
    { label: 'Doctors & Slot Timings', hint: 'Roster & Slots', href: 'doctors.php', icon: 'fa-solid fa-user-doctor' },
    { label: 'Online Consultations', hint: 'Telemedicine Desk', href: 'online_consult.php', icon: 'fa-solid fa-laptop-medical' },
    { label: 'Staff & Selfie Attendance', hint: 'Shift Roster', href: 'staff.php', icon: 'fa-solid fa-clipboard-user' },
    { label: 'Staff Portal, Permissions & Activity', hint: 'Portal Users, Sessions, RBAC & Live Audit', href: 'staff.php?tab=portal', icon: 'fa-solid fa-door-open' },
    { label: 'Face Biometrics Lab', hint: '128-D Enrollment & Kiosk Test', href: 'staff.php?tab=biometrics', icon: 'fa-solid fa-face-viewfinder' },
    { label: 'My Profile & Preferences', hint: 'Avatar, Password, UI & Biometrics', href: 'profile.php', icon: 'fa-solid fa-id-badge' },
    { label: 'Hospital Settings Control Center', hint: 'Branding, Departments, Billing, AI & Audit', href: 'settings.php', icon: 'fa-solid fa-gear' }
  ];

  let lastPaletteOpener = null;
  let activeCmdIndex = -1;

  function ensureCommandPalette() {
    if (document.getElementById('cp-command-palette')) return;

    const modal = document.createElement('div');
    modal.id = 'cp-command-palette';
    modal.className = 'hidden fixed inset-0 z-[260] flex items-start justify-center pt-[12vh] px-4 bg-[#182026]/65';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Clinical Quick Switcher');

    modal.innerHTML = `
      <div class="w-full max-w-lg bg-white border border-[#E2D9CC] rounded-2xl shadow-2xl overflow-hidden">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-[#E2D9CC] bg-[#FAF7F2]">
          <i class="fa-solid fa-magnifying-glass text-[#A8432A] text-sm"></i>
          <input id="cp-cmd-input" type="text" placeholder="Jump to ward, queue, patient directory, or action..." class="w-full bg-transparent text-sm font-semibold text-[#182026] outline-none placeholder-[#5C6470]">
          <button type="button" id="cp-cmd-close" class="px-2 py-1 text-[11px] cp-mono bg-white border border-[#E2D9CC] rounded-md text-[#4B5563] hover:text-[#182026] cursor-pointer">ESC</button>
        </div>
        <div id="cp-cmd-actions" class="px-3 pt-2.5 pb-1 flex flex-wrap gap-1.5 border-b border-[#F2ECE1]">
          <button type="button" data-cmd-action="qr" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-xs">
            <i class="fa-solid fa-qrcode text-[#A8432A]"></i> Scan Patient QR
          </button>
          <button type="button" data-cmd-action="privacy" class="cp-btn cp-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-xs">
            <i class="fa-solid fa-eye-slash text-[#0F6B58]"></i> Toggle Privacy Mode
          </button>
          <button type="button" data-cmd-action="ai" class="hidden cp-btn cp-btn-primary !min-h-[34px] !py-1 !px-2.5 !text-xs" id="cp-cmd-ai-btn">
            <i class="fa-solid fa-robot"></i> Open BHOOMA AI
          </button>
        </div>
        <div id="cp-cmd-list" class="max-h-72 overflow-y-auto p-2 space-y-1"></div>
      </div>
    `;

    document.body.appendChild(modal);

    const input = document.getElementById('cp-cmd-input');
    const list = document.getElementById('cp-cmd-list');
    const aiBtn = document.getElementById('cp-cmd-ai-btn');
    if (aiBtn && window.BhoomaAI) aiBtn.classList.remove('hidden');

    function highlightItem(idx) {
      const items = Array.from(list.querySelectorAll('a[data-cmd-route]'));
      if (!items.length) { activeCmdIndex = -1; return; }
      activeCmdIndex = ((idx % items.length) + items.length) % items.length;
      items.forEach((el, i) => {
        const isSel = i === activeCmdIndex;
        el.classList.toggle('bg-[#FAF7F2]', isSel);
        el.classList.toggle('ring-1', isSel);
        el.classList.toggle('ring-[#A8432A]/40', isSel);
        if (isSel) el.scrollIntoView({ block: 'nearest' });
      });
    }

    function renderList(q = '') {
      const term = q.trim().toLowerCase();
      const filtered = COMMAND_ROUTES.filter(
        (r) => !term || r.label.toLowerCase().includes(term) || r.hint.toLowerCase().includes(term)
      );
      activeCmdIndex = filtered.length ? 0 : -1;
      list.innerHTML = filtered.length
        ? filtered.map((r, i) => `
            <a href="${r.href}" data-cmd-route="1" class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-[#FAF7F2] text-[#182026] transition group ${i === 0 ? 'bg-[#FAF7F2] ring-1 ring-[#A8432A]/40' : ''}">
              <span class="flex items-center gap-3 min-w-0">
                <span class="w-8 h-8 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] group-hover:bg-[#A8432A] group-hover:text-white group-hover:border-[#A8432A] flex items-center justify-center text-xs transition shrink-0">
                  <i class="${r.icon}"></i>
                </span>
                <span class="text-sm font-bold truncate">${r.label}</span>
              </span>
              <span class="text-[11px] font-semibold text-[#5C6470] shrink-0">${r.hint}</span>
            </a>
          `).join('')
        : `<div class="py-6 text-center text-xs font-semibold text-[#5C6470]">No matching clinical view.</div>`;
    }

    renderList('');
    input.addEventListener('input', () => renderList(input.value));
    input.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        highlightItem(activeCmdIndex + 1);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        highlightItem(activeCmdIndex - 1);
      } else if (e.key === 'Enter' && activeCmdIndex >= 0) {
        const items = list.querySelectorAll('a[data-cmd-route]');
        if (items[activeCmdIndex]) {
          e.preventDefault();
          items[activeCmdIndex].click();
        }
      }
    });

    // Keep Tab focus trapped inside the dialog while visible
    modal.addEventListener('keydown', (e) => {
      if (e.key !== 'Tab') return;
      const focusables = Array.from(modal.querySelectorAll('a[href], button:not(:disabled), input:not(:disabled)')).filter((el) => !el.classList.contains('hidden') && el.offsetParent !== null);
      if (!focusables.length) return;
      const first = focusables[0];
      const last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    });

    document.getElementById('cp-cmd-close').addEventListener('click', closePalette);
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closePalette();
    });

    modal.querySelector('[data-cmd-action="qr"]')?.addEventListener('click', () => {
      closePalette();
      if (typeof window.openQRScannerModal === 'function') window.openQRScannerModal();
    });
    modal.querySelector('[data-cmd-action="privacy"]')?.addEventListener('click', () => {
      closePalette();
      window.toggleCarePulsePrivacy();
    });
    aiBtn?.addEventListener('click', () => {
      closePalette();
      if (window.BhoomaAI) window.BhoomaAI.toggle();
    });
  }

  function openPalette() {
    if (document.activeElement && document.activeElement !== document.body) {
      lastPaletteOpener = document.activeElement;
    }
    ensureCommandPalette();
    const modal = document.getElementById('cp-command-palette');
    const aiBtn = document.getElementById('cp-cmd-ai-btn');
    if (aiBtn) aiBtn.classList.toggle('hidden', !window.BhoomaAI);
    modal.classList.remove('hidden');
    const input = document.getElementById('cp-cmd-input');
    if (input) {
      input.value = '';
      input.dispatchEvent(new Event('input'));
      setTimeout(() => input.focus(), 20);
    }
  }

  function closePalette() {
    const modal = document.getElementById('cp-command-palette');
    if (!modal || modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    if (lastPaletteOpener && typeof lastPaletteOpener.focus === 'function' && lastPaletteOpener.isConnected) {
      try { lastPaletteOpener.focus(); } catch (e) {}
    }
    lastPaletteOpener = null;
  }

  window.openCarePulsePalette = openPalette;

  document.addEventListener('DOMContentLoaded', () => {
    try {
      applyPrivacyState(localStorage.getItem('cp_privacy_mode') === '1');
    } catch (e) {}

    // Keyboard shortcuts: Ctrl/Cmd+K dedicated exclusively to #cp-command-palette
    const isMac = /Mac|iPhone|iPad/.test(navigator.userAgentData?.platform || navigator.platform || navigator.userAgent || '');
    document.addEventListener('keydown', (e) => {
      const mod = isMac ? e.metaKey : e.ctrlKey;
      if (mod && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        const modal = document.getElementById('cp-command-palette');
        if (modal && !modal.classList.contains('hidden')) {
          closePalette();
        } else {
          openPalette();
        }
      } else if (e.key === 'Escape') {
        closePalette();
      }
    });

    // Subtle initial stagger on marked cards once per load
    CarePulseMotion.staggerEnter('[data-cp-enter]');
  });

  window.CarePulseMotion = CarePulseMotion;
})(window);
