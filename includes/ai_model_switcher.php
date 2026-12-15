<?php
// includes/ai_model_switcher.php
// Shared Dynamic AI Engine & Model Switcher UI (Ollama / OpenAI-Compatible 70B API / AirLLM 70B)
$switcherTheme = $switcherTheme ?? 'careplus'; // 'careplus' (ai_training_dashboard) | 'slate' (dashboard control)
$isCarePlus = ($switcherTheme === 'careplus');
$cardCls = $isCarePlus
    ? 'cp-card p-5 sm:p-6 space-y-4'
    : 'p-5 sm:p-6 bg-slate-50/80 border border-slate-200/90 rounded-2xl space-y-4';
$inputCls = $isCarePlus
    ? 'cp-input !min-h-[40px] !text-xs font-semibold'
    : 'w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-900 outline-none focus:border-indigo-500';
$labelCls = $isCarePlus
    ? 'block text-[11px] font-bold uppercase tracking-wider text-[#5C6470] mb-1'
    : 'block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1';
$primaryBtnCls = $isCarePlus
    ? 'cp-btn cp-btn-primary !min-h-[40px] !text-xs'
    : 'px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs flex items-center gap-1.5 transition cursor-pointer';
$secondaryBtnCls = $isCarePlus
    ? 'cp-btn cp-btn-secondary !min-h-[40px] !text-xs'
    : 'px-4 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-bold text-xs flex items-center gap-1.5 transition cursor-pointer';
?>
<div id="ai-model-switcher-card" class="<?php echo $cardCls; ?>">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b <?php echo $isCarePlus ? 'border-[#E2D9CC]' : 'border-slate-200/80'; ?>">
    <div>
      <h3 class="text-sm sm:text-base font-extrabold <?php echo $isCarePlus ? 'text-[#182026]' : 'text-slate-900'; ?> flex items-center gap-2">
        <i class="fa-solid fa-sliders <?php echo $isCarePlus ? 'text-[#A8432A]' : 'text-indigo-600'; ?>"></i>
        <span>AI Engine &amp; Model Switcher</span>
      </h3>
      <p class="text-[11px] <?php echo $isCarePlus ? 'text-[#5C6470]' : 'text-slate-500'; ?> font-medium mt-0.5">
        Switch live between Local Ollama (4B–8B GPU), Cloud/Remote 70B API, or AirLLM Local 70B Bridge without editing code.
      </p>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
      <span id="switcher-active-pill" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold <?php echo $isCarePlus ? 'bg-[#FAF7F2] text-[#182026] border border-[#E2D9CC]' : 'bg-indigo-50 text-indigo-700 border border-indigo-200'; ?>">
        <i class="fa-solid fa-microchip text-[10px]"></i>
        <span id="switcher-active-label">Loading config...</span>
      </span>
      <a href="settings.php?tab=ai" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold <?php echo $isCarePlus ? 'bg-white text-[#182026] border border-[#E2D9CC] hover:border-[#A8432A]' : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-400'; ?> transition">
        <i class="fa-solid fa-sliders text-[10px]"></i>
        <span>All Settings</span>
      </a>
    </div>
  </div>

  <!-- Provider + Models Grid -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
    <div>
      <label for="cfg-provider" class="<?php echo $labelCls; ?>">Engine Provider</label>
      <select id="cfg-provider" onchange="onAiProviderChange()" class="<?php echo $inputCls; ?>">
        <option value="ollama">Local / Remote Ollama (Fast GPU)</option>
        <option value="openai_api">OpenAI-Compatible 70B API (Groq / OpenRouter / vLLM)</option>
        <option value="airllm">AirLLM Local 70B Bridge (SSD Layer Stream)</option>
      </select>
    </div>

    <div>
      <label for="cfg-model-preset" class="<?php echo $labelCls; ?>">Primary / SQL Model</label>
      <select id="cfg-model-preset" onchange="onModelPresetSelect()" class="<?php echo $inputCls; ?>">
        <option value="hms-ai:latest">hms-ai:latest</option>
      </select>
      <input type="text" id="cfg-model-custom" aria-label="Custom Model Name" placeholder="Enter exact model ID (e.g. qwen3:8b)..." class="<?php echo $inputCls; ?> hidden mt-1.5" />
    </div>

    <div>
      <label for="cfg-medical-model" class="<?php echo $labelCls; ?>">Clinical / Vision Model (Dual-Route)</label>
      <select id="cfg-medical-model" class="<?php echo $inputCls; ?>">
        <option value="">Same as Primary Model</option>
        <option value="medgemma1.5:4b">medgemma1.5:4b (Medical + Vision)</option>
        <option value="medgemma:4b">medgemma:4b (Medical + Vision)</option>
        <option value="qwen3:8b">qwen3:8b (Clinical Reasoning)</option>
      </select>
    </div>
  </div>

  <!-- Endpoint + API Key + Tuning -->
  <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
    <div class="md:col-span-2">
      <label for="cfg-endpoint-url" class="<?php echo $labelCls; ?>">Endpoint URL</label>
      <input type="text" id="cfg-endpoint-url" placeholder="http://localhost:11434" class="<?php echo $inputCls; ?> font-mono" />
    </div>

    <div id="cfg-api-key-wrap" class="hidden md:col-span-2">
      <label for="cfg-api-key" class="<?php echo $labelCls; ?>">
        API Key (Bearer) <span id="cfg-api-key-status" class="text-[10px] font-semibold text-emerald-600 normal-case ml-1"></span>
      </label>
      <input type="password" id="cfg-api-key" placeholder="Paste API key (leave blank to keep saved key)" autocomplete="off" class="<?php echo $inputCls; ?> font-mono" />
    </div>

    <div>
      <label for="cfg-context-window" class="<?php echo $labelCls; ?>">Context Window</label>
      <select id="cfg-context-window" class="<?php echo $inputCls; ?>">
        <option value="2048">2048</option>
        <option value="4096" selected>4096 (Optimal 8GB VRAM)</option>
        <option value="8192">8192</option>
        <option value="16384">16384 (API / 70B)</option>
        <option value="32768">32768 (API / 70B)</option>
      </select>
    </div>

    <div>
      <label for="cfg-max-tokens" class="<?php echo $labelCls; ?>">Max Tokens / Temp</label>
      <div class="flex items-center gap-1.5">
        <input type="number" id="cfg-max-tokens" value="1200" min="256" max="8192" step="100" class="<?php echo $inputCls; ?> w-1/2" title="Max output tokens" />
        <input type="number" id="cfg-temperature" value="0.2" min="0" max="1.2" step="0.05" class="<?php echo $inputCls; ?> w-1/2" title="Sampling temperature" />
      </div>
    </div>
  </div>

  <!-- Provider Notice Banners -->
  <div id="cfg-airllm-banner" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
    <div>
      <strong>AirLLM Local 70B Mode:</strong> Streams 70B layers one-by-one from NVMe SSD (~0.2–3 tok/s, ~1–5 min/reply). Requires <code>airllm</code> &amp; <code>bitsandbytes</code> in <code>D:\ai_env</code> and ~160GB+ free on <code>D:</code> for uncached 70B weights. Recommended for offline lab testing, not live OPD reception.
    </div>
    <div class="flex items-center gap-1.5 shrink-0">
      <button type="button" onclick="controlAirLlmBridge('start')" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] cursor-pointer">Start Bridge</button>
      <button type="button" onclick="controlAirLlmBridge('stop')" class="px-3 py-1.5 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-bold text-[11px] cursor-pointer">Stop</button>
    </div>
  </div>

  <div id="cfg-privacy-wrap" class="hidden p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex items-center justify-between gap-3">
    <label for="cfg-hybrid-privacy" class="flex items-center gap-2 cursor-pointer font-semibold">
      <input type="checkbox" id="cfg-hybrid-privacy" checked class="w-4 h-4 accent-emerald-600 rounded" />
      <span><strong>Hybrid Privacy Mode (Recommended):</strong> Keep patient PHI (names, phones, MRNs, dossiers) strictly local in PHP; send only anonymized schemas and general clinical questions to external 70B APIs.</span>
    </label>
  </div>

  <!-- Actions Row -->
  <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t <?php echo $isCarePlus ? 'border-[#E2D9CC]' : 'border-slate-200/80'; ?>">
    <div id="cfg-test-status" class="text-[11px] font-semibold <?php echo $isCarePlus ? 'text-[#5C6470]' : 'text-slate-500'; ?>">
      Ready to configure model settings.
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <button type="button" id="btn-test-ai-cfg" onclick="testAiSwitcherConnection()" class="<?php echo $secondaryBtnCls; ?>">
        <i class="fa-solid fa-plug-circle-check"></i>
        <span>Test Connection</span>
      </button>
      <button type="button" id="btn-save-ai-cfg" onclick="saveAiSwitcherConfig()" class="<?php echo $primaryBtnCls; ?>">
        <i class="fa-solid fa-floppy-disk"></i>
        <span>Save &amp; Activate Model</span>
      </button>
    </div>
  </div>
</div>

<script>
window._aiSwitcherPresets = window._aiSwitcherPresets || {};
window._aiInstalledOllamaModels = window._aiInstalledOllamaModels || [];

async function loadAiSwitcherConfig() {
    try {
        const res = await fetch('api/ai_train_api.php?action=get_ai_config');
        const data = await res.json();
        if (!data.success) return;

        window._aiSwitcherPresets = data.presets || {};
        window._aiInstalledOllamaModels = data.installed_ollama_models || [];

        const cfg = data.config || {};
        const provEl = document.getElementById('cfg-provider');
        const urlEl = document.getElementById('cfg-endpoint-url');
        const medEl = document.getElementById('cfg-medical-model');
        const ctxEl = document.getElementById('cfg-context-window');
        const maxEl = document.getElementById('cfg-max-tokens');
        const tmpEl = document.getElementById('cfg-temperature');
        const privEl = document.getElementById('cfg-hybrid-privacy');
        const keyStatus = document.getElementById('cfg-api-key-status');

        if (provEl) provEl.value = cfg.provider || 'ollama';
        onAiProviderChange(false);

        if (urlEl && cfg.ollama_url) urlEl.value = cfg.ollama_url;
        if (ctxEl && cfg.context_window) ctxEl.value = String(cfg.context_window);
        if (maxEl && cfg.max_tokens) maxEl.value = cfg.max_tokens;
        if (tmpEl && cfg.temperature !== undefined) tmpEl.value = cfg.temperature;
        if (privEl) privEl.checked = cfg.hybrid_privacy_mode !== false;
        if (keyStatus) keyStatus.textContent = cfg.has_api_key ? '(Saved key active)' : '(No key saved)';

        // Populate medical model dropdown
        if (medEl) {
            const defaultMedPresets = [
                { id: '', label: 'Same as Primary Model' },
                { id: 'medgemma1.5:4b', label: 'medgemma1.5:4b (Medical + Vision)' },
                { id: 'medgemma:4b', label: 'medgemma:4b (Medical + Vision)' },
                { id: 'qwen3:8b', label: 'qwen3:8b (Clinical Reasoning)' }
            ];
            const medPresets = (Array.isArray(window._aiSwitcherPresets.medical) && window._aiSwitcherPresets.medical.length > 0)
                ? window._aiSwitcherPresets.medical
                : defaultMedPresets;
            const currentMed = cfg.medical_model || '';
            medEl.innerHTML = '';
            const seenMed = new Set();
            medPresets.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.label;
                medEl.appendChild(opt);
                seenMed.add(item.id);
            });
            window._aiInstalledOllamaModels.forEach(m => {
                if (!seenMed.has(m)) {
                    const opt = document.createElement('option');
                    opt.value = m;
                    opt.textContent = m + ' (Installed)';
                    medEl.appendChild(opt);
                    seenMed.add(m);
                }
            });
            if (currentMed && !seenMed.has(currentMed)) {
                const opt = document.createElement('option');
                opt.value = currentMed;
                opt.textContent = currentMed;
                medEl.appendChild(opt);
            }
            medEl.value = currentMed;
        }

        const customModelEl = document.getElementById('cfg-model-custom');
        const presetSelect = document.getElementById('cfg-model-preset');
        const activeModel = cfg.default_model || 'hms-ai:latest';
        if (customModelEl) customModelEl.value = activeModel;
        if (presetSelect) {
            const hasOpt = Array.from(presetSelect.options).some(o => o.value === activeModel);
            if (!hasOpt) {
                const opt = document.createElement('option');
                opt.value = activeModel;
                opt.textContent = activeModel + ' (Active)';
                presetSelect.appendChild(opt);
            }
            presetSelect.value = activeModel;
        }

        updateActiveSwitcherBadge(cfg.provider || 'ollama', activeModel, cfg.medical_model || '');
    } catch (e) {
        console.warn('AI Switcher load error:', e);
    }
}

function updateActiveSwitcherBadge(provider, model, medModel) {
    const lbl = document.getElementById('switcher-active-label');
    if (!lbl) return;
    const provTag = provider === 'openai_api' ? 'API 70B' : (provider === 'airllm' ? 'AirLLM 70B' : 'Ollama');
    lbl.textContent = `Configured: ${provTag} · ${model}` + (medModel ? ` + ${medModel}` : '');
}

function onAiProviderChange(resetEndpoint = true) {
    const prov = document.getElementById('cfg-provider')?.value || 'ollama';
    const presetSelect = document.getElementById('cfg-model-preset');
    const customInput = document.getElementById('cfg-model-custom');
    const urlEl = document.getElementById('cfg-endpoint-url');
    const keyWrap = document.getElementById('cfg-api-key-wrap');
    const airBanner = document.getElementById('cfg-airllm-banner');
    const privWrap = document.getElementById('cfg-privacy-wrap');

    if (keyWrap) keyWrap.classList.toggle('hidden', prov !== 'openai_api');
    if (privWrap) privWrap.classList.toggle('hidden', prov !== 'openai_api');
    if (airBanner) airBanner.classList.toggle('hidden', prov !== 'airllm');

    if (resetEndpoint && urlEl) {
        if (prov === 'ollama') urlEl.value = 'http://localhost:11434';
        else if (prov === 'airllm') urlEl.value = 'http://127.0.0.1:11435';
        else if (prov === 'openai_api') urlEl.value = 'https://api.groq.com/openai/v1';
    }

    if (presetSelect) {
        const list = (window._aiSwitcherPresets[prov] || []);
        const seen = new Set();
        presetSelect.innerHTML = '';
        if (prov === 'ollama' && window._aiInstalledOllamaModels.length > 0) {
            window._aiInstalledOllamaModels.forEach(m => {
                const opt = document.createElement('option');
                opt.value = m;
                opt.textContent = m + ' (Installed Locally)';
                presetSelect.appendChild(opt);
                seen.add(m);
            });
        }
        list.forEach(item => {
            if (!seen.has(item.id)) {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.label;
                presetSelect.appendChild(opt);
                seen.add(item.id);
            }
        });
        const customOpt = document.createElement('option');
        customOpt.value = '__custom__';
        customOpt.textContent = 'Custom model ID...';
        presetSelect.appendChild(customOpt);
        if (resetEndpoint && presetSelect.options.length > 0 && customInput) {
            customInput.value = presetSelect.options[0].value;
            customInput.classList.add('hidden');
        }
    }
}

function onModelPresetSelect() {
    const presetSelect = document.getElementById('cfg-model-preset');
    const customInput = document.getElementById('cfg-model-custom');
    if (presetSelect && customInput) {
        if (presetSelect.value === '__custom__') {
            customInput.classList.remove('hidden');
            customInput.value = '';
            customInput.focus();
        } else {
            customInput.classList.add('hidden');
            customInput.value = presetSelect.value;
        }
    }
}

async function saveAiSwitcherConfig() {
    const btn = document.getElementById('btn-save-ai-cfg');
    const statusEl = document.getElementById('cfg-test-status');
    const orig = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Saving...</span>';
    }

    const payload = {
        action: 'save_ai_config',
        provider: document.getElementById('cfg-provider')?.value || 'ollama',
        model_name: ((document.getElementById('cfg-model-preset')?.value === '__custom__' ? document.getElementById('cfg-model-custom')?.value : document.getElementById('cfg-model-preset')?.value) || document.getElementById('cfg-model-custom')?.value || 'hms-ai:latest').trim(),
        medical_model: document.getElementById('cfg-medical-model')?.value || '',
        ollama_url: (document.getElementById('cfg-endpoint-url')?.value || '').trim(),
        api_key: document.getElementById('cfg-api-key')?.value || '',
        context_window: document.getElementById('cfg-context-window')?.value || 4096,
        max_tokens: document.getElementById('cfg-max-tokens')?.value || 1200,
        temperature: document.getElementById('cfg-temperature')?.value || 0.2,
        hybrid_privacy_mode: document.getElementById('cfg-hybrid-privacy')?.checked ? 1 : 0
    };

    try {
        const res = await fetch('api/ai_train_api.php?action=save_ai_config', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            const cfg = data.config || {};
            updateActiveSwitcherBadge(cfg.provider, cfg.default_model, cfg.medical_model);
            if (statusEl) statusEl.textContent = `Saved: ${cfg.provider} / ${cfg.default_model}`;
            if (typeof showToast === 'function') {
                showToast('AI Model Updated', `Active engine: ${cfg.default_model} (${cfg.provider})`, 'success');
            }
            if (typeof fetchTelemetryStatus === 'function') fetchTelemetryStatus();
            if (typeof refreshAiTelemetry === 'function') refreshAiTelemetry(false);
            if (window.BhoomaAI && typeof window.BhoomaAI.checkStatus === 'function') window.BhoomaAI.checkStatus();
        } else {
            if (statusEl) statusEl.textContent = data.error || 'Failed to save';
            if (typeof showToast === 'function') showToast('Save Error', data.error || 'Could not save config.', 'error');
        }
    } catch (e) {
        if (statusEl) statusEl.textContent = 'Network error saving config.';
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    }
}

async function testAiSwitcherConnection() {
    const btn = document.getElementById('btn-test-ai-cfg');
    const statusEl = document.getElementById('cfg-test-status');
    const orig = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Testing...</span>';
    }
    if (statusEl) statusEl.textContent = 'Testing provider endpoint...';

    const payload = {
        action: 'test_provider_connection',
        provider: document.getElementById('cfg-provider')?.value || 'ollama',
        model_name: (document.getElementById('cfg-model-custom')?.value || '').trim(),
        ollama_url: (document.getElementById('cfg-endpoint-url')?.value || '').trim(),
        api_key: document.getElementById('cfg-api-key')?.value || ''
    };

    try {
        const res = await fetch('api/ai_train_api.php?action=test_provider_connection', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.online) {
            const msg = `Connected (${data.latency_ms ?? '--'} ms)${data.model_ready ? ' • Model ready' : ''}`;
            if (statusEl) statusEl.textContent = msg;
            if (typeof showToast === 'function') showToast('Connection Verified', msg, 'success');
        } else {
            const errMsg = data.error || 'Endpoint unreachable or offline.';
            if (statusEl) statusEl.textContent = 'Offline: ' + errMsg;
            if (typeof showToast === 'function') showToast('Connection Offline', errMsg, 'warning');
        }
    } catch (e) {
        if (statusEl) statusEl.textContent = 'Connection check failed.';
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    }
}

async function controlAirLlmBridge(op) {
    const statusEl = document.getElementById('cfg-test-status');
    const action = op === 'stop' ? 'stop_airllm' : 'start_airllm';
    if (statusEl) statusEl.textContent = op === 'stop' ? 'Stopping AirLLM bridge...' : 'Starting AirLLM HTTP bridge...';
    try {
        const res = await fetch(`api/ai_train_api.php?action=${action}`, { method: 'POST' });
        const data = await res.json();
        if (data.success) {
            if (statusEl) statusEl.textContent = data.message || 'AirLLM bridge updated.';
            if (typeof showToast === 'function') showToast('AirLLM Bridge', data.message || 'Success', 'success');
        } else {
            if (statusEl) statusEl.textContent = data.error || 'AirLLM bridge action failed.';
            if (typeof showToast === 'function') showToast('AirLLM Notice', data.error || 'Failed', 'warning');
        }
    } catch (e) {
        if (statusEl) statusEl.textContent = 'Failed reaching backend API.';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadAiSwitcherConfig();
});
</script>
