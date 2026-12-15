<?php
/**
 * CarePulse OS — Shared Inpatient Observation & Vitals Renderer
 * Used by beds.php and patient_profile.php to format vitals and bedside snapshots consistently.
 */
?>
<script>
(function () {
  function escHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function escJsAttr(text) {
    if (text === null || text === undefined) return '';
    return escHtml(String(text).replace(/\\/g, '\\\\').replace(/'/g, "\\'"));
  }

  window.cpExtractVitalPills = function (obs) {
    if (!obs) return [];
    const pills = [];
    if (obs.vital_bp && obs.vital_bp !== '-') pills.push(`BP ${escHtml(obs.vital_bp)} mmHg`);
    if (obs.vital_pulse && obs.vital_pulse !== '-') pills.push(`HR ${escHtml(obs.vital_pulse)} bpm`);
    if (obs.vital_spo2 && obs.vital_spo2 !== '-') pills.push(`SpO2 ${escHtml(obs.vital_spo2)}`);
    if (obs.vital_temp && obs.vital_temp !== '-') pills.push(`Temp ${escHtml(obs.vital_temp)} F`);
    if (obs.vital_resp && obs.vital_resp !== '-') pills.push(`RR ${escHtml(obs.vital_resp)}/min`);
    return pills;
  };

  window.cpRenderObservationItemHtml = function (obs, compact = false) {
    const imgs = Array.isArray(obs?.images) ? obs.images : [];
    const pills = window.cpExtractVitalPills(obs);

    return `
      <div class="drawer-card bg-white rounded-xl p-3 border border-[#E2D9CC] space-y-2">
        <div class="flex items-center justify-between gap-2 text-xs">
          <div class="min-w-0">
            <strong class="drawer-ink text-[#182026]">${escHtml(obs.observation_hour || 'Observation')}</strong>
            <span class="text-[11px] cp-mono cp-num drawer-muted text-[#5C6470] ml-1.5">${escHtml(obs.observed_time_12h || '')} ${obs.observed_date ? '(' + escHtml(obs.observed_date) + ')' : ''}</span>
          </div>
          ${obs.recorded_by_name ? `<span class="text-[10px] font-bold drawer-muted text-[#5C6470] shrink-0">${escHtml(obs.recorded_by_name)}</span>` : ''}
        </div>
        ${pills.length ? `
          <div class="flex flex-wrap gap-1.5">
            ${pills.map(p => `<span class="px-2 py-0.5 rounded-md drawer-surface bg-[#FAF7F2] border border-[#E2D9CC] cp-mono cp-num text-[11px] font-bold">${p}</span>`).join('')}
          </div>
        ` : ''}
        ${obs.notes ? `<p class="text-xs drawer-muted text-[#4B5563]">${escHtml(obs.notes)}</p>` : ''}
        ${imgs.length ? `
          <div class="grid ${compact ? 'grid-cols-3' : 'grid-cols-2 sm:grid-cols-4'} gap-2 pt-1">
            ${imgs.map(img => `
              <div class="relative rounded-lg overflow-hidden aspect-video bg-[#0F1418] cursor-pointer border border-[#2A353E]" onclick="if (typeof openImagePreview === 'function') { openImagePreview('${escJsAttr(img.image_path)}', '${escJsAttr(img.title || obs.observation_hour)}'); } else if (typeof openMediaLightbox === 'function') { openMediaLightbox({ files: [{ url: '${escJsAttr(img.image_path)}', title: '${escJsAttr(img.title || obs.observation_hour)}' }], index: 0 }); }">
                <img src="${escHtml(img.thumbnail_path || img.image_path)}" class="w-full h-full object-cover" alt="Monitor snapshot">
                <span class="absolute bottom-1 right-1 px-1 rounded bg-[#182026]/85 text-[9px] text-white cp-mono cp-num">${escHtml(img.captured_time || '')}</span>
              </div>
            `).join('')}
          </div>
        ` : ''}
      </div>
    `;
  };
})();
</script>
