/**
 * CarePulse OS — Shared File & Camera Snapshot Upload Controller
 * Pairs with includes/components/file_upload_modal.php
 */
(function (window) {
  'use strict';

  let uploadCallback = null;
  let cameraStream = null;
  let capturedBlobs = [];

  window.openFileUploadModal = function (opts = {}) {
    uploadCallback = typeof opts.onUploaded === 'function' ? opts.onUploaded : null;
    capturedBlobs = [];
    const modal = document.getElementById('cp-file-upload-modal');
    if (!modal) return;

    document.getElementById('cp-fu-patient-id').value = opts.patient_id || '';
    document.getElementById('cp-fu-appt-id').value = opts.appointment_id || '';
    document.getElementById('cp-fu-category').value = opts.category || 'Scan Report';
    document.getElementById('cp-fu-title').value = opts.title || '';
    document.getElementById('cp-fu-desc').value = '';
    document.getElementById('cp-fu-files').value = '';
    document.getElementById('cp-fu-preview-list').innerHTML = '';
    modal.classList.remove('hidden');
  };

  window.closeFileUploadModal = function () {
    stopUploadModalCamera();
    document.getElementById('cp-file-upload-modal')?.classList.add('hidden');
  };

  window.stopUploadModalCamera = function () {
    if (cameraStream) {
      cameraStream.getTracks().forEach(t => t.stop());
      cameraStream = null;
    }
    document.getElementById('cp-fu-cam-wrap')?.classList.add('hidden');
  };

  window.toggleUploadModalCamera = async function () {
    const wrap = document.getElementById('cp-fu-cam-wrap');
    const video = document.getElementById('cp-fu-video');
    if (!wrap.classList.contains('hidden')) {
      stopUploadModalCamera();
      return;
    }
    try {
      cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
      video.srcObject = cameraStream;
      wrap.classList.remove('hidden');
    } catch (e) {
      if (window.showToast) showToast('Camera Error', e.message, 'error');
    }
  };

  window.snapUploadModalPhoto = function () {
    const video = document.getElementById('cp-fu-video');
    if (!video || !video.srcObject) return;
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth || 800;
    canvas.height = video.videoHeight || 600;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    const dataUrl = canvas.toDataURL('image/jpeg', 0.88);
    capturedBlobs.push(dataUrl);
    renderUploadQueuePreview();
  };

  window.renderUploadQueuePreview = function () {
    const input = document.getElementById('cp-fu-files');
    const list = document.getElementById('cp-fu-preview-list');
    const items = [];
    if (input && input.files) {
      Array.from(input.files).forEach(f => items.push({ label: f.name, size: Math.round(f.size / 1024) + ' KB' }));
    }
    capturedBlobs.forEach((_, idx) => items.push({ label: `Camera Snapshot #${idx + 1}.jpg`, size: 'Captured' }));
    list.innerHTML = items.map(it => `
      <div class="px-3 py-1.5 rounded-lg bg-[#FAF7F2] border border-[#E2D9CC] flex justify-between text-xs">
        <span class="font-bold text-[#182026] truncate">${it.label}</span>
        <span class="cp-mono text-[#5C6470] shrink-0">${it.size}</span>
      </div>`).join('');
  };

  window.submitSharedFileUpload = async function (e) {
    e.preventDefault();
    const pid = document.getElementById('cp-fu-patient-id').value.trim();
    const fileInput = document.getElementById('cp-fu-files');
    if (!pid) return;
    if ((!fileInput.files || !fileInput.files.length) && !capturedBlobs.length) {
      if (window.showToast) showToast('No File Selected', 'Choose files or capture a camera photo first.', 'error');
      return;
    }

    const fd = new FormData();
    fd.append('action', 'upload');
    fd.append('patient_id', pid);
    const aid = document.getElementById('cp-fu-appt-id').value.trim();
    if (aid) fd.append('appointment_id', aid);
    fd.append('category', document.getElementById('cp-fu-category').value);
    fd.append('title', document.getElementById('cp-fu-title').value.trim());
    fd.append('description', document.getElementById('cp-fu-desc').value.trim());

    if (fileInput.files) {
      Array.from(fileInput.files).forEach(f => fd.append('files[]', f));
    }
    capturedBlobs.forEach(b64 => fd.append('images_base64[]', b64));

    const btn = document.getElementById('cp-fu-submit-btn');
    btn.disabled = true;
    try {
      const res = await fetch('api/files.php?action=upload', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.status === 'success') {
        if (window.showToast) showToast('Uploaded', data.message || 'Files uploaded successfully.', 'success');
        closeFileUploadModal();
        if (uploadCallback) uploadCallback(data);
      } else {
        if (window.showToast) showToast('Upload Failed', data.message || 'Could not upload file.', 'error');
      }
    } catch (err) {
      if (window.showToast) showToast('Network Error', 'Failed to upload media.', 'error');
    } finally {
      btn.disabled = false;
    }
  };
})(window);
