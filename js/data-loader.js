/**
 * CarePulse OS — Inline Design-Element Preloader & Live Sync Engine
 * Replaces the legacy modal popup preloader with non-blocking, in-UI design elements:
 *  1. Top 3px hairline progress trace (#cp-top-progress)
 *  2. Embedded inline status & message strip (#cp-inline-status) with real state,
 *     slow-Wi-Fi detection, offline/online recovery, and Retry/Refresh controls
 *  3. Geometry-matched inline skeleton blocks rendered inside data containers
 *
 * Keeps 100% API compatibility with window.HospitalPreloader.{show,hide,updateStatus,showError,retry}.
 */
(function (window) {
  'use strict';

  class InlinePreloaderManager {
    constructor() {
      this.progressEl = null;
      this.statusEl = null;
      this.lowNetworkTimer = null;
      this.timeoutTimer = null;
      this.retryCallback = null;
      this.startTime = null;
      this.lastSuccessTime = null;
      this.currentTitle = 'Synchronizing hospital records...';
      this.currentSubtitle = 'Fetching latest live data from server.';
      this.isShowing = false;
      this.isError = false;
      this.activeTargets = new Set();
      this.skeletonMarkupCache = new Map();

      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => this.initDom());
      } else {
        this.initDom();
      }
      this.bindNetworkEvents();
    }

    initDom() {
      if (!document.body) return;

      // 1. Slim 3px non-blocking progress trace pinned under top edge
      let progress = document.getElementById('cp-top-progress');
      if (!progress) {
        progress = document.createElement('div');
        progress.id = 'cp-top-progress';
        progress.setAttribute('role', 'progressbar');
        progress.setAttribute('aria-hidden', 'true');
        document.body.appendChild(progress);
      }
      this.progressEl = progress;

      // 2. Inline status strip inside designated #cp-status-slot or first main container
      let statusSlot = document.getElementById('cp-status-slot');
      if (!statusSlot) {
        const main = document.querySelector('main') || document.body;
        statusSlot = document.createElement('div');
        statusSlot.id = 'cp-status-slot';
        statusSlot.className = 'mb-4';
        if (main.firstChild) {
          main.insertBefore(statusSlot, main.firstChild);
        } else {
          main.appendChild(statusSlot);
        }
      }

      if (!document.getElementById('cp-inline-status')) {
        const strip = document.createElement('div');
        strip.id = 'cp-inline-status';
        strip.className = 'cp-inline-status cp-status-ready hidden';
        strip.setAttribute('role', 'status');
        strip.setAttribute('aria-live', 'polite');
        strip.innerHTML = `
          <div class="cp-inline-trace" aria-hidden="true"></div>
          <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <span id="cp-status-dot" class="w-2.5 h-2.5 rounded-full bg-[#0F6B58] shrink-0"></span>
            <div class="min-w-0 flex-1 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
              <strong id="cp-status-title" class="text-xs font-extrabold tracking-tight text-[#182026]">Ready</strong>
              <span id="cp-status-msg" class="text-xs font-medium text-[#4B5563] sm:truncate">Connected to CarePulse OS</span>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <span id="cp-status-time" class="hidden sm:inline text-[11px] cp-mono text-[#5C6470]"></span>
            <button type="button" id="cp-status-retry" class="hidden cp-btn cp-btn-secondary min-h-[44px] md:!min-h-[32px] !py-1 !px-3 !text-xs">
              <i class="fa-solid fa-arrows-rotate text-[11px]"></i>
              <span>Retry</span>
            </button>
            <button type="button" id="cp-status-refresh" class="hidden cp-btn cp-btn-secondary min-h-[44px] md:!min-h-[32px] !py-1 !px-3 !text-xs">
              <i class="fa-solid fa-rotate-right text-[11px]"></i>
              <span>Reload</span>
            </button>
            <button type="button" id="cp-status-dismiss" class="hidden w-11 h-11 md:w-7 md:h-7 rounded-lg text-[#5C6470] hover:text-[#182026] hover:bg-[#F2ECE1] flex items-center justify-center transition" aria-label="Dismiss status message">
              <i class="fa-solid fa-xmark text-xs"></i>
            </button>
          </div>
        `;
        statusSlot.appendChild(strip);

        document.getElementById('cp-status-retry')?.addEventListener('click', () => this.retry());
        document.getElementById('cp-status-refresh')?.addEventListener('click', () => window.location.reload());
        document.getElementById('cp-status-dismiss')?.addEventListener('click', () => this.hide(true));
      }
      this.statusEl = document.getElementById('cp-inline-status');
    }

    bindNetworkEvents() {
      window.addEventListener('offline', () => {
        this.initDom();
        if (!this.statusEl) return;
        this.setVisualState('offline', {
          title: 'Offline connection',
          message: 'No internet or hospital LAN link detected. Showing last loaded screen; syncing will resume automatically.',
          showRetry: Boolean(this.retryCallback),
          showRefresh: false,
          showDismiss: false
        });
      });

      window.addEventListener('online', () => {
        this.initDom();
        if (this.isError && this.retryCallback) {
          this.retry();
        } else if (this.statusEl && this.statusEl.classList.contains('cp-status-offline')) {
          this.setSuccess('Connection restored. Live sync active.');
        }
      });
    }

    checkEffectiveNetwork() {
      if ('connection' in navigator) {
        const c = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        if (c) {
          if (c.saveData || c.effectiveType === '2g' || c.effectiveType === 'slow-2g') {
            return 'very-slow';
          }
          if (c.effectiveType === '3g' || (c.rtt && c.rtt > 700)) {
            return 'slow';
          }
        }
      }
      return 'normal';
    }

    setVisualState(mode, opts = {}) {
      this.initDom();
      const strip = this.statusEl;
      if (!strip) return;

      const dot = document.getElementById('cp-status-dot');
      const titleEl = document.getElementById('cp-status-title');
      const msgEl = document.getElementById('cp-status-msg');
      const timeEl = document.getElementById('cp-status-time');
      const retryBtn = document.getElementById('cp-status-retry');
      const refreshBtn = document.getElementById('cp-status-refresh');
      const dismissBtn = document.getElementById('cp-status-dismiss');

      strip.classList.remove('hidden', 'cp-status-loading', 'cp-status-slow', 'cp-status-offline', 'cp-status-error', 'cp-status-ready');

      if (mode === 'loading') {
        strip.classList.add('cp-status-loading');
        if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-[#A8432A] shrink-0';
        if (this.progressEl) {
          this.progressEl.classList.add('cp-progress-indeterminate');
          this.progressEl.classList.remove('cp-progress-active');
        }
      } else if (mode === 'slow') {
        strip.classList.add('cp-status-slow');
        if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-[#B45309] shrink-0';
      } else if (mode === 'offline' || mode === 'error') {
        strip.classList.add(mode === 'offline' ? 'cp-status-offline' : 'cp-status-error');
        if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-[#C81E1E] shrink-0';
        if (this.progressEl) {
          this.progressEl.classList.remove('cp-progress-indeterminate', 'cp-progress-active');
        }
      } else {
        strip.classList.add('cp-status-ready');
        if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-[#0F6B58] shrink-0';
        if (this.progressEl) {
          this.progressEl.classList.remove('cp-progress-indeterminate', 'cp-progress-active');
        }
      }

      if (titleEl && opts.title !== undefined) titleEl.textContent = opts.title;
      if (msgEl && opts.message !== undefined) msgEl.textContent = opts.message;
      if (timeEl) {
        const nowStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        timeEl.textContent = mode === 'ready' ? `Updated ${nowStr}` : nowStr;
      }

      if (retryBtn) retryBtn.classList.toggle('hidden', !opts.showRetry);
      if (refreshBtn) refreshBtn.classList.toggle('hidden', !opts.showRefresh);
      if (dismissBtn) dismissBtn.classList.toggle('hidden', !opts.showDismiss);
    }

    /**
     * Render geometry-matched inline skeleton elements inside any page container
     * @param {string|HTMLElement} target
     * @param {'kpi'|'queue'|'beds'|'table'|'cards'|'timeline'|'slots'} kind
     * @param {number} count
     */
    renderSkeleton(target, kind = 'cards', count = 4) {
      const el = typeof target === 'string' ? document.getElementById(target) || document.querySelector(target) : target;
      if (!el) return;

      el.setAttribute('aria-busy', 'true');
      this.activeTargets.add(el);

      let html = '';
      if (kind === 'kpi') {
        html = Array.from({ length: count }).map(() => `
          <div class="cp-card p-4 space-y-2.5">
            <div class="cp-skel h-3 w-20"></div>
            <div class="cp-skel h-7 w-16"></div>
            <div class="cp-skel h-2.5 w-28"></div>
          </div>
        `).join('');
      } else if (kind === 'table' || kind === 'queue') {
        html = `<div class="space-y-2">` + Array.from({ length: count }).map(() => `
          <div class="cp-skel-row">
            <div class="cp-skel w-10 h-10 rounded-xl shrink-0"></div>
            <div class="flex-1 space-y-2">
              <div class="cp-skel h-3.5 w-2/5"></div>
              <div class="cp-skel h-2.5 w-3/5"></div>
            </div>
            <div class="cp-skel h-8 w-24 rounded-lg shrink-0"></div>
          </div>
        `).join('') + `</div>`;
      } else if (kind === 'beds') {
        html = Array.from({ length: count }).map(() => `
          <div class="cp-card p-4 space-y-3">
            <div class="flex justify-between items-center">
              <div class="cp-skel h-4 w-16"></div>
              <div class="cp-skel h-5 w-20 rounded-full"></div>
            </div>
            <div class="cp-skel h-5 w-3/4"></div>
            <div class="grid grid-cols-3 gap-2 pt-1">
              <div class="cp-skel h-9 w-full rounded-lg"></div>
              <div class="cp-skel h-9 w-full rounded-lg"></div>
              <div class="cp-skel h-9 w-full rounded-lg"></div>
            </div>
          </div>
        `).join('');
      } else if (kind === 'slots') {
        html = `<div class="grid grid-cols-3 sm:grid-cols-4 gap-2">` + Array.from({ length: count }).map(() => `
          <div class="cp-skel h-11 w-full rounded-xl"></div>
        `).join('') + `</div>`;
      } else {
        html = Array.from({ length: count }).map(() => `
          <div class="cp-card p-4 space-y-3">
            <div class="flex items-center gap-3">
              <div class="cp-skel w-11 h-11 rounded-xl shrink-0"></div>
              <div class="flex-1 space-y-2">
                <div class="cp-skel h-3.5 w-2/3"></div>
                <div class="cp-skel h-2.5 w-1/2"></div>
              </div>
            </div>
            <div class="cp-skel h-9 w-full rounded-lg"></div>
          </div>
        `).join('');
      }
      el.innerHTML = html;
    }

    clearSkeleton(target) {
      const el = typeof target === 'string' ? document.getElementById(target) || document.querySelector(target) : target;
      if (!el) return;
      el.removeAttribute('aria-busy');
      el.querySelectorAll('.cp-skel, .cp-skel-row').forEach((node) => node.remove());
      this.activeTargets.delete(el);
    }

    /**
     * Show inline loading status message & optional container skeleton without blocking page interaction.
     */
    show(opts = {}) {
      this.initDom();
      this.isShowing = true;
      this.isError = false;
      this.startTime = Date.now();
      if (opts.onRetry) this.retryCallback = opts.onRetry;

      const title = opts.title || this.currentTitle;
      const subtitle = opts.subtitle || this.currentSubtitle;
      const timeoutMs = opts.timeout || 12000;

      this.currentTitle = title;
      this.currentSubtitle = subtitle;

      if (opts.target) {
        this.renderSkeleton(opts.target, opts.skeletonKind || 'cards', opts.skeletonCount || 4);
      }

      clearTimeout(this.lowNetworkTimer);
      clearTimeout(this.timeoutTimer);

      const net = this.checkEffectiveNetwork();
      if (!navigator.onLine) {
        this.setVisualState('offline', {
          title: 'Offline connection',
          message: 'No internet or hospital LAN link detected. Waiting to reconnect...',
          showRetry: Boolean(this.retryCallback),
          showRefresh: false,
          showDismiss: true
        });
      } else if (net === 'very-slow' || net === 'slow') {
        this.setVisualState('slow', {
          title: title,
          message: `Slow network detected • ${subtitle}`,
          showRetry: false,
          showRefresh: false,
          showDismiss: false
        });
      } else {
        this.setVisualState('loading', {
          title: title,
          message: subtitle,
          showRetry: false,
          showRefresh: false,
          showDismiss: false
        });
      }

      this.lowNetworkTimer = setTimeout(() => {
        if (this.isShowing && !this.isError) {
          this.setVisualState('slow', {
            title: 'Slow network response',
            message: `${this.currentSubtitle} Still working; healthy page controls remain active.`,
            showRetry: false,
            showRefresh: false,
            showDismiss: false
          });
        }
      }, 3500);

      this.timeoutTimer = setTimeout(() => {
        if (this.isShowing && !this.isError) {
          this.showError({
            title: 'Connection timed out',
            message: `The server took more than ${Math.round(timeoutMs / 1000)}s to respond. Previous view stays usable.`,
            onRetry: this.retryCallback
          });
        }
      }, timeoutMs);
    }

    updateStatus(subtitle) {
      this.initDom();
      if (!subtitle) return;
      this.currentSubtitle = subtitle;
      const msgEl = document.getElementById('cp-status-msg');
      if (msgEl) msgEl.textContent = subtitle;
    }

    setSuccess(message = 'Live hospital records synchronized.') {
      this.initDom();
      clearTimeout(this.lowNetworkTimer);
      clearTimeout(this.timeoutTimer);
      this.isShowing = false;
      this.isError = false;
      this.lastSuccessTime = new Date();
      this.activeTargets.forEach((el) => el.removeAttribute('aria-busy'));
      this.activeTargets.clear();

      this.setVisualState('ready', {
        title: 'Live Sync',
        message: message,
        showRetry: false,
        showRefresh: false,
        showDismiss: false
      });
    }

    hide(force = false) {
      clearTimeout(this.lowNetworkTimer);
      clearTimeout(this.timeoutTimer);
      this.activeTargets.forEach((el) => el.removeAttribute('aria-busy'));
      this.activeTargets.clear();

      if (!this.statusEl) {
        this.isShowing = false;
        this.isError = false;
        return;
      }

      if (force) {
        this.statusEl.classList.add('hidden');
        if (this.progressEl) {
          this.progressEl.classList.remove('cp-progress-indeterminate', 'cp-progress-active');
        }
        this.isShowing = false;
        this.isError = false;
        return;
      }

      const elapsed = Date.now() - (this.startTime || 0);
      const wait = Math.max(0, 140 - elapsed);
      setTimeout(() => {
        this.setSuccess(this.currentTitle.replace(/\.\.\.$/, '') + ' ready');
      }, wait);
    }

    showError(errOpts = {}) {
      this.initDom();
      this.isShowing = true;
      this.isError = true;
      clearTimeout(this.lowNetworkTimer);
      clearTimeout(this.timeoutTimer);
      this.activeTargets.forEach((el) => el.removeAttribute('aria-busy'));

      if (errOpts.onRetry) {
        this.retryCallback = errOpts.onRetry;
      }

      const errTitle = errOpts.title || 'Unable to refresh data';
      const errMsg = errOpts.message || (!navigator.onLine
        ? 'You appear to be offline. Verify hospital Wi-Fi or LAN connection and click Retry.'
        : 'Server communication interrupted. Existing view remains interactive.');
      const detail = errOpts.detail ? ` (${errOpts.detail})` : '';

      this.setVisualState(!navigator.onLine ? 'offline' : 'error', {
        title: errTitle,
        message: `${errMsg}${detail}`,
        showRetry: true,
        showRefresh: true,
        showDismiss: true
      });
    }

    retry() {
      if (typeof this.retryCallback === 'function') {
        const cb = this.retryCallback;
        this.show({
          title: 'Retrying sync...',
          subtitle: 'Reconnecting to CarePulse server...',
          onRetry: cb
        });
        cb();
      } else {
        window.location.reload();
      }
    }
  }

  window.HospitalPreloader = new InlinePreloaderManager();

  // Global Same-Origin CSRF Transport Layer for fetch() and XMLHttpRequest
  window.getCpCsrfToken = function () {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return (meta && meta.getAttribute('content')) || window.CP_CSRF_TOKEN || '';
  };

  window.setCpCsrfToken = function (token) {
    if (!token) return;
    window.CP_CSRF_TOKEN = token;
    let meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta && document.head) {
      meta = document.createElement('meta');
      meta.name = 'csrf-token';
      document.head.appendChild(meta);
    }
    if (meta) meta.setAttribute('content', token);
  };

  function isSameOriginUrl(url) {
    try {
      const parsed = new URL(url, window.location.href);
      return parsed.origin === window.location.origin;
    } catch (e) {
      return !/^[a-zA-Z][a-zA-Z0-9+\-.]*:/.test(String(url || ''));
    }
  }

  if (typeof window.fetch === 'function') {
    const origFetch = window.fetch.bind(window);

    function applyCsrfHeader(init, token) {
      const next = init ? Object.assign({}, init) : {};
      if (!next.credentials) next.credentials = 'same-origin';
      if (token) {
        if (next.headers instanceof Headers) {
          next.headers.set('X-CSRF-Token', token);
        } else {
          next.headers = Object.assign({}, next.headers || {});
          delete next.headers['x-csrf-token'];
          next.headers['X-CSRF-Token'] = token;
        }
      }
      return next;
    }

    async function refreshSameOriginCsrf() {
      try {
        const res = await origFetch('api/auth.php?action=csrf', { credentials: 'same-origin', cache: 'no-store' });
        if (!res.ok) return '';
        const d = await res.json();
        if (d && d.csrf_token) {
          window.setCpCsrfToken(d.csrf_token);
          return d.csrf_token;
        }
      } catch (e) {}
      return '';
    }

    window.refreshCpCsrfToken = refreshSameOriginCsrf;

    window.fetch = function (input, init) {
      const reqUrl = typeof input === 'string' ? input : (input && input.url ? input.url : '');
      const reqMethod = String((init && init.method) || (input && typeof input !== 'string' && input.method) || 'GET').toUpperCase();
      const sameOrigin = isSameOriginUrl(reqUrl);
      const isMutation = sameOrigin && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(reqMethod);

      if (sameOrigin) {
        init = init ? Object.assign({}, init) : {};
        if (!init.credentials) init.credentials = 'same-origin';
      }

      if (isMutation) {
        const token = window.getCpCsrfToken();
        if (token) {
          if (init.headers instanceof Headers) {
            if (!init.headers.has('X-CSRF-Token')) init.headers.set('X-CSRF-Token', token);
          } else {
            init.headers = Object.assign({}, init.headers || {});
            if (!init.headers['X-CSRF-Token'] && !init.headers['x-csrf-token']) {
              init.headers['X-CSRF-Token'] = token;
            }
          }
        }

        const alreadyRetried = !!(init && init._cpCsrfRetried);
        return origFetch(input, init).then(async (response) => {
          if (response.status === 403 && !alreadyRetried && !String(reqUrl).includes('action=csrf')) {
            try {
              const cloned = response.clone();
              const bodyData = await cloned.json();
              if (bodyData && bodyData.csrf_error) {
                const fresh = await refreshSameOriginCsrf();
                if (fresh) {
                  const retryInit = applyCsrfHeader(init, fresh);
                  retryInit._cpCsrfRetried = true;
                  if (typeof retryInit.body === 'string' && retryInit.body.trim().startsWith('{')) {
                    try {
                      const parsedBody = JSON.parse(retryInit.body);
                      if (parsedBody && typeof parsedBody === 'object' && !Array.isArray(parsedBody)) {
                        parsedBody.csrf_token = fresh;
                        retryInit.body = JSON.stringify(parsedBody);
                      }
                    } catch (e) {}
                  }
                  return origFetch(input, retryInit);
                }
              }
            } catch (e) {}
          }
          return response;
        });
      }

      return origFetch(input, init);
    };
  }

  if (typeof window.XMLHttpRequest === 'function') {
    const origOpen = XMLHttpRequest.prototype.open;
    const origSend = XMLHttpRequest.prototype.send;
    const origSetHeader = XMLHttpRequest.prototype.setRequestHeader;

    XMLHttpRequest.prototype.open = function (method, url) {
      this._cpMethod = String(method || 'GET').toUpperCase();
      this._cpUrl = url;
      this._cpHasCsrf = false;
      return origOpen.apply(this, arguments);
    };

    XMLHttpRequest.prototype.setRequestHeader = function (name, value) {
      if (String(name || '').toLowerCase() === 'x-csrf-token') {
        this._cpHasCsrf = true;
      }
      return origSetHeader.apply(this, arguments);
    };

    XMLHttpRequest.prototype.send = function () {
      if (!this._cpHasCsrf && isSameOriginUrl(this._cpUrl) && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(this._cpMethod || 'GET')) {
        const token = window.getCpCsrfToken();
        if (token) {
          try {
            origSetHeader.call(this, 'X-CSRF-Token', token);
          } catch (e) {}
        }
      }
      return origSend.apply(this, arguments);
    };
  }
})(window);
