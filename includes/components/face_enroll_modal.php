<?php
/**
 * CarePulse OS — Shared 128-Point Biometric Face Enrollment Modal
 * Eliminates duplicate face-enrollment scripts between staff.php, profile.php, and staff_face_test.php.
 * Exposes window.openFaceEnrollModal({ staffId, staffName, onSaved? })
 */
?>
<div id="cp-face-enroll-modal" class="hidden fixed inset-0 z-[150] bg-[#182026]/70 flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
  <div class="bg-white rounded-3xl max-w-lg w-full p-5 sm:p-6 border border-[#E2D9CC] shadow-2xl space-y-4">
    <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3">
      <div>
        <h3 class="text-base font-extrabold text-[#182026]">Biometric Face Enrollment</h3>
        <p class="text-xs text-[#5C6470]" id="cp-fe-subtitle">Capture live 128-point facial template</p>
      </div>
      <button type="button" onclick="closeFaceEnrollModal()" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#EFE9DF] text-[#5C6470] flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <div class="rounded-2xl overflow-hidden bg-[#182026] aspect-video flex items-center justify-center relative">
      <video id="cp-fe-video" autoplay muted playsinline class="w-full h-full object-cover"></video>
    </div>
    <p id="cp-fe-status" class="text-xs font-bold text-[#4B5563]">Initializing models...</p>

    <div class="flex justify-end gap-2 pt-2 border-t border-[#E2D9CC]">
      <button type="button" onclick="closeFaceEnrollModal()" class="cp-btn cp-btn-secondary !text-xs">Cancel</button>
      <button type="button" id="cp-fe-capture-btn" onclick="captureSharedFacePrint(false)" disabled class="cp-btn cp-btn-primary !text-xs disabled:opacity-40"><i class="fa-solid fa-fingerprint"></i><span>Enroll Face Print</span></button>
    </div>
  </div>
</div>

<script>
(function () {
  let feStaffId = 0;
  let feCb = null;
  let feStream = null;
  let feModelsReady = false;

  window.openFaceEnrollModal = async function (opts = {}) {
    feStaffId = parseInt(opts.staffId || 0, 10);
    feCb = typeof opts.onSaved === 'function' ? opts.onSaved : null;
    if (!feStaffId || typeof faceapi === 'undefined') {
      if (window.showToast) showToast('Biometrics', 'Face-API library or staff selection unavailable.', 'error');
      return;
    }

    document.getElementById('cp-fe-subtitle').textContent = 'Enrolling: ' + (opts.staffName || ('Staff #' + feStaffId));
    document.getElementById('cp-face-enroll-modal').classList.remove('hidden');
    const st = document.getElementById('cp-fe-status');
    const btn = document.getElementById('cp-fe-capture-btn');
    btn.disabled = true;

    try {
      st.textContent = 'Loading neural face recognition models...';
      if (!feModelsReady) {
        await Promise.all([
          faceapi.nets.tinyFaceDetector.loadFromUri('models'),
          faceapi.nets.faceLandmark68Net.loadFromUri('models'),
          faceapi.nets.faceRecognitionNet.loadFromUri('models')
        ]);
        feModelsReady = true;
      }
      feStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 } });
      document.getElementById('cp-fe-video').srcObject = feStream;
      btn.disabled = false;
      st.textContent = 'Position face clearly in center frame and click Enroll Face Print.';
    } catch (e) {
      st.textContent = 'Camera error: ' + e.message;
    }
  };

  window.closeFaceEnrollModal = function () {
    if (feStream) {
      feStream.getTracks().forEach(t => t.stop());
      feStream = null;
    }
    document.getElementById('cp-face-enroll-modal')?.classList.add('hidden');
  };

  window.captureSharedFacePrint = async function (forceOverride) {
    const video = document.getElementById('cp-fe-video');
    const st = document.getElementById('cp-fe-status');
    if (!video || !feStream) return;

    st.textContent = 'Detecting 128 facial landmarks...';
    const det = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
    if (!det) {
      st.textContent = 'No face detected. Ensure good lighting and look at the camera.';
      return;
    }

    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth || 480;
    canvas.height = video.videoHeight || 360;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    const res = await fetch('api/biometric_attendance.php?action=register_face', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'register_face',
        staff_id: feStaffId,
        face_descriptor: Array.from(det.descriptor),
        snapshot_image: canvas.toDataURL('image/jpeg', 0.85),
        force_override: !!forceOverride
      })
    });
    const data = await res.json();
    if (data.status === 'success') {
      if (window.showToast) showToast('Enrolled', data.message, 'success');
      closeFaceEnrollModal();
      if (feCb) feCb(data);
    } else if (data.code === 'DUPLICATE_FACE' && !forceOverride) {
      st.textContent = data.message;
      const btn = document.getElementById('cp-fe-capture-btn');
      btn.onclick = () => captureSharedFacePrint(true);
      btn.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>Override &amp; Assign Anyway</span>';
    } else {
      st.textContent = data.message || 'Enrollment failed.';
    }
  };
})();
</script>
