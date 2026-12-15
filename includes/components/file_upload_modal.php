<?php
/**
 * CarePulse OS — Shared File & Camera Capture Upload Modal
 * Requires js/file-upload.js
 */
?>
<div id="cp-file-upload-modal" class="hidden fixed inset-0 z-[145] bg-[#182026]/65 flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="cp-fu-title-heading">
  <div class="bg-white rounded-3xl max-w-xl w-full p-5 sm:p-6 border border-[#E2D9CC] shadow-2xl my-6">
    <div class="flex items-center justify-between border-b border-[#E2D9CC] pb-3.5 mb-4">
      <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-xl bg-[#FCEEE9] border border-[#F2C9BE] text-[#A8432A] flex items-center justify-center"><i class="fa-solid fa-cloud-arrow-up"></i></span>
        <div>
          <h3 id="cp-fu-title-heading" class="text-base font-extrabold text-[#182026]">Upload Clinical Document / Scan</h3>
          <p class="text-xs text-[#5C6470]">Supports multi-file JPG, PNG, PDF uploads or live camera snapshots</p>
        </div>
      </div>
      <button type="button" onclick="closeFileUploadModal()" class="w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#EFE9DF] text-[#5C6470] flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <form onsubmit="submitSharedFileUpload(event)" class="space-y-4">
      <input type="hidden" id="cp-fu-patient-id" />
      <input type="hidden" id="cp-fu-appt-id" />

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Category</label>
          <select id="cp-fu-category" class="cp-input w-full">
            <option>Scan Report</option>
            <option>Prescription</option>
            <option>Blood Report</option>
            <option>X-Ray</option>
            <option>MRI</option>
            <option>CT Scan</option>
            <option>Ultrasound</option>
            <option>ECG</option>
            <option>Discharge Summary</option>
            <option>Other</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#182026] mb-1">Document Title</label>
          <input type="text" id="cp-fu-title" class="cp-input w-full" placeholder="e.g. Chest X-Ray PA View" />
        </div>
      </div>

      <div>
        <label class="block text-xs font-extrabold text-[#182026] mb-1">Clinical Notes</label>
        <input type="text" id="cp-fu-desc" class="cp-input w-full" placeholder="Optional clinical remarks..." />
      </div>

      <div class="p-4 rounded-2xl border-2 border-dashed border-[#CBBFA9] bg-[#FAF7F2] text-center space-y-2.5">
        <input type="file" id="cp-fu-files" multiple accept="image/*,application/pdf" onchange="renderUploadQueuePreview()" class="hidden" />
        <div class="flex flex-wrap justify-center gap-2">
          <label for="cp-fu-files" class="cp-btn cp-btn-ink !min-h-[38px] !text-xs cursor-pointer"><i class="fa-solid fa-folder-open"></i><span>Choose Files / PDFs</span></label>
          <button type="button" onclick="toggleUploadModalCamera()" class="cp-btn cp-btn-secondary !min-h-[38px] !text-xs"><i class="fa-solid fa-camera text-[#A8432A]"></i><span>Camera Snap</span></button>
        </div>
        <div id="cp-fu-preview-list" class="space-y-1 text-left"></div>
      </div>

      <div id="cp-fu-cam-wrap" class="hidden space-y-2 rounded-2xl overflow-hidden bg-[#182026] p-3">
        <video id="cp-fu-video" autoplay playsinline muted class="w-full max-h-56 object-cover rounded-xl"></video>
        <div class="flex justify-end gap-2">
          <button type="button" onclick="snapUploadModalPhoto()" class="cp-btn cp-btn-pine !min-h-[36px] !text-xs"><i class="fa-solid fa-camera"></i><span>Capture Frame</span></button>
          <button type="button" onclick="stopUploadModalCamera()" class="cp-btn cp-btn-secondary !min-h-[36px] !text-xs">Close Camera</button>
        </div>
      </div>

      <div class="pt-3 border-t border-[#E2D9CC] flex justify-end gap-2">
        <button type="button" onclick="closeFileUploadModal()" class="cp-btn cp-btn-secondary !text-xs">Cancel</button>
        <button type="submit" id="cp-fu-submit-btn" class="cp-btn cp-btn-primary !text-xs"><i class="fa-solid fa-cloud-arrow-up"></i><span>Upload to Patient File</span></button>
      </div>
    </form>
  </div>
</div>
<script src="js/file-upload.js"></script>
