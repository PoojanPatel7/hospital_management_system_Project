<?php
/**
 * CarePulse OS — Unified Clinical Media & PDF Lightbox
 * Exposes window.openMediaLightbox({ files, index?, canEdit?, canDelete?, onUpdated? })
 */
?>
<div id="cp-media-lightbox" class="hidden fixed inset-0 z-[155] bg-[#182026]/85 flex flex-col justify-between p-4" role="dialog" aria-modal="true">
  <div class="flex items-center justify-between text-white pb-3 border-b border-white/15">
    <div class="min-w-0">
      <div id="cp-lb-title" class="text-sm font-extrabold truncate">Clinical Record</div>
      <div id="cp-lb-meta" class="text-[11px] text-[#E2D9CC] truncate"></div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
      <a id="cp-lb-download" href="#" download class="cp-btn cp-btn-pine !min-h-[36px] !px-3 !text-xs"><i class="fa-solid fa-download"></i><span>Download</span></a>
      <button type="button" id="cp-lb-delete" onclick="deleteLightboxMedia()" class="hidden cp-btn cp-btn-secondary !min-h-[36px] !px-3 !text-xs text-[#C81E1E]"><i class="fa-solid fa-trash-can"></i><span>Delete</span></button>
      <button type="button" onclick="closeMediaLightbox()" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
    </div>
  </div>

  <div class="flex-1 flex items-center justify-center overflow-auto py-3">
    <img id="cp-lb-img" src="" alt="Preview" class="hidden max-h-[75vh] max-w-full rounded-xl shadow-2xl object-contain" />
    <iframe id="cp-lb-pdf" src="" class="hidden w-full max-w-4xl h-[75vh] rounded-xl bg-white" title="PDF Preview"></iframe>
  </div>

  <div class="flex items-center justify-between text-white pt-2 border-t border-white/15">
    <button type="button" onclick="navMediaLightbox(-1)" class="cp-btn cp-btn-secondary !min-h-[36px] !px-3 !text-xs"><i class="fa-solid fa-chevron-left"></i><span>Prev</span></button>
    <span id="cp-lb-counter" class="text-xs cp-mono font-bold">1 / 1</span>
    <button type="button" onclick="navMediaLightbox(1)" class="cp-btn cp-btn-secondary !min-h-[36px] !px-3 !text-xs"><span>Next</span><i class="fa-solid fa-chevron-right"></i></button>
  </div>
</div>

<script>
(function () {
  let lbFiles = [];
  let lbIdx = 0;
  let lbCanDelete = false;
  let lbOnUpdate = null;

  function renderLightboxItem() {
    const f = lbFiles[lbIdx];
    if (!f) return;
    const url = f.url || f.file_path || '';
    const isPdf = !!(f.is_pdf || String(f.mime_type || '').includes('pdf') || String(f.file_name || '').toLowerCase().endsWith('.pdf'));

    document.getElementById('cp-lb-title').textContent = f.title || f.file_name || 'Record #' + f.id;
    document.getElementById('cp-lb-meta').textContent = [f.category, f.formatted_date || f.file_date, f.uploaded_by_name].filter(Boolean).join(' · ');
    document.getElementById('cp-lb-counter').textContent = `${lbIdx + 1} / ${lbFiles.length}`;
    document.getElementById('cp-lb-download').href = url + (url.includes('?') ? '&' : '?') + 'download=1';

    const delBtn = document.getElementById('cp-lb-delete');
    delBtn.classList.toggle('hidden', !(lbCanDelete && f.id));

    const imgEl = document.getElementById('cp-lb-img');
    const pdfEl = document.getElementById('cp-lb-pdf');
    if (isPdf) {
      imgEl.classList.add('hidden');
      pdfEl.src = url;
      pdfEl.classList.remove('hidden');
    } else {
      pdfEl.classList.add('hidden');
      pdfEl.src = '';
      imgEl.src = url;
      imgEl.classList.remove('hidden');
    }
  }

  window.openMediaLightbox = function (opts = {}) {
    lbFiles = Array.isArray(opts.files) ? opts.files : [];
    if (!lbFiles.length) return;
    lbIdx = Math.max(0, Math.min(lbFiles.length - 1, opts.index || 0));
    lbCanDelete = !!opts.canDelete;
    lbOnUpdate = typeof opts.onUpdated === 'function' ? opts.onUpdated : null;
    renderLightboxItem();
    document.getElementById('cp-media-lightbox').classList.remove('hidden');
  };

  window.closeMediaLightbox = function () {
    document.getElementById('cp-media-lightbox').classList.add('hidden');
    document.getElementById('cp-lb-pdf').src = '';
  };

  window.navMediaLightbox = function (delta) {
    if (!lbFiles.length) return;
    lbIdx = (lbIdx + delta + lbFiles.length) % lbFiles.length;
    renderLightboxItem();
  };

  window.deleteLightboxMedia = async function () {
    const f = lbFiles[lbIdx];
    if (!f || !f.id) return;
    const fd = new FormData();
    fd.append('action', 'delete_file');
    fd.append('file_id', f.id);
    const res = await fetch('api/files.php?action=delete_file', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.status === 'success') {
      if (window.showToast) showToast('Deleted', 'File removed from medical archive.', 'success');
      closeMediaLightbox();
      if (lbOnUpdate) lbOnUpdate();
    } else if (window.showToast) {
      showToast('Error', data.message || 'Could not delete file.', 'error');
    }
  };
})();
</script>
