<!-- ================= QR SCANNER MODAL (LIVE CAMERA HUD + MANUAL LOOKUP) ================= -->
<style>
@keyframes cpScanLaserSweep {
  0% { transform: translateY(0); opacity: 0.75; }
  50% { transform: translateY(210px); opacity: 1; }
  100% { transform: translateY(0); opacity: 0.75; }
}
.scanner-laser-anim {
  animation: cpScanLaserSweep 2.2s ease-in-out infinite;
}
@media (prefers-reduced-motion: reduce) {
  .scanner-laser-anim { animation: none; }
}
</style>

<div id="qr-scanner-modal" class="hidden fixed inset-0 z-[160] flex items-center justify-center p-3 sm:p-4 bg-[#182026]/80 transition-opacity overflow-y-auto" role="dialog" aria-modal="true" aria-label="Patient QR Scanner">
  <div class="cp-card max-w-md w-full p-5 sm:p-6 relative my-6 bg-white">

    <!-- Modal Header -->
    <div class="flex items-center justify-between pb-3 mb-3 border-b border-[#E2D9CC]">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-sm font-extrabold">
          <i class="fa-solid fa-qrcode"></i>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[#182026] leading-tight">Patient QR Scanner</h3>
          <p class="text-[11px] text-[#5C6470] font-medium">Scan Lifetime QR Card or search by MRN</p>
        </div>
      </div>
      <button type="button" onclick="closeQRScannerModal()" class="text-[#5C6470] hover:text-[#182026] w-9 h-9 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center transition cursor-pointer" aria-label="Close Scanner" title="Close Scanner">
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <!-- Scanner Viewfinder -->
    <div class="space-y-3">
      <div id="scanner-viewport-box" class="relative bg-[#11171B] rounded-2xl overflow-hidden border-2 border-[#A8432A]/45 flex flex-col items-center justify-center min-h-[250px] sm:min-h-[270px]">
        <div id="qr-reader" class="w-full" style="width: 100%;"></div>

        <!-- Laser Line Animation (GPU translateY only) -->
        <div id="scanner-laser" class="pointer-events-none absolute top-5 inset-x-6 h-0.5 bg-gradient-to-r from-transparent via-[#F2C9BE] to-transparent scanner-laser-anim z-10"></div>

        <!-- Reticle Corner Brackets -->
        <div class="pointer-events-none absolute top-3 left-3 w-6 h-6 border-t-2 border-l-2 border-[#A8432A] rounded-tl-lg z-10"></div>
        <div class="pointer-events-none absolute top-3 right-3 w-6 h-6 border-t-2 border-r-2 border-[#A8432A] rounded-tr-lg z-10"></div>
        <div class="pointer-events-none absolute bottom-3 left-3 w-6 h-6 border-b-2 border-l-2 border-[#A8432A] rounded-bl-lg z-10"></div>
        <div class="pointer-events-none absolute bottom-3 right-3 w-6 h-6 border-b-2 border-r-2 border-[#A8432A] rounded-br-lg z-10"></div>

        <!-- Success Overlay -->
        <div id="scanner-success-overlay" class="hidden absolute inset-0 bg-[#0B5647]/95 flex flex-col items-center justify-center text-center p-6 space-y-2 z-30 transition-opacity">
          <div class="w-16 h-16 rounded-full bg-white/15 border-2 border-[#A7DFD2] text-[#A7DFD2] flex items-center justify-center text-3xl">
            <i class="fa-solid fa-check"></i>
          </div>
          <h4 class="text-white font-extrabold text-base mt-2">QR Code Verified</h4>
          <p id="scanner-success-subtitle" class="text-xs text-[#E7F5F1] font-medium">Opening Patient Dossier...</p>
        </div>

        <!-- Live Status Message Overlay -->
        <div id="qr-scanner-status" class="absolute bottom-2 left-2 right-2 text-center text-[11px] font-bold text-white bg-[#182026]/85 py-1.5 px-3 rounded-xl border border-white/15 truncate z-20">
          <i class="fa-solid fa-camera mr-1 text-[#F2C9BE]"></i> Initializing camera...
        </div>
      </div>

      <!-- Camera Controls -->
      <div id="live-camera-controls" class="flex items-center justify-between gap-2 pt-0.5">
        <button type="button" id="btn-toggle-camera-facing" onclick="toggleCameraFacing()" class="cp-btn cp-btn-secondary !min-h-[36px] !py-1.5 !px-3 !text-xs">
          <i class="fa-solid fa-camera-rotate text-[11px] text-[#A8432A]"></i>
          <span>Switch Camera</span>
        </button>
        <button type="button" id="btn-restart-camera" onclick="startCameraScanner()" class="cp-btn cp-btn-secondary !min-h-[36px] !py-1.5 !px-3 !text-xs text-[#A8432A] !border-[#F2C9BE] !bg-[#FCEEE9]">
          <i class="fa-solid fa-arrows-rotate text-[11px]"></i>
          <span>Restart Video</span>
        </button>
      </div>

      <!-- Separator -->
      <div class="relative flex py-1.5 items-center">
        <div class="flex-grow border-t border-[#E2D9CC]"></div>
        <span class="flex-shrink mx-3 text-[10px] font-extrabold text-[#5C6470] uppercase tracking-widest">Or Manual Lookup</span>
        <div class="flex-grow border-t border-[#E2D9CC]"></div>
      </div>

      <!-- Manual MRN / Token Form -->
      <form onsubmit="handleManualQRLookup(event)" class="space-y-2">
        <div class="flex gap-2">
          <div class="relative flex-1">
            <i class="fa-solid fa-barcode absolute left-3 top-1/2 -translate-y-1/2 text-[#5C6470] text-xs pointer-events-none"></i>
            <input
              type="text"
              id="manual-qr-input"
              placeholder="Scan or enter MRN (e.g. CP-2026-005)"
              class="cp-input !min-h-[40px] !pl-8 !py-2 !text-xs uppercase cp-mono"
              autocomplete="off"
            >
          </div>
          <button type="submit" class="cp-btn cp-btn-ink !min-h-[40px] !px-4 !text-xs shrink-0">
            <i class="fa-solid fa-arrow-right"></i>
            <span>Open</span>
          </button>
        </div>
        <p class="text-[11px] text-[#5C6470] font-medium">Supports USB barcode scanners, typed MRNs, and QR tokens.</p>
      </form>
    </div>

  </div>
</div>

<!-- Load Html5Qrcode Library (Self-contained CDN) -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script src="js/qr-scanner.js?v=<?= time() ?>"></script>
