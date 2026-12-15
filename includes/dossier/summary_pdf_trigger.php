<?php
/**
 * CarePulse OS — Shared Clinical Dossier & Discharge Summary PDF Trigger
 * Ensures jsPDF + js/pdf-generator.js are loaded once and exposes window.triggerDischargeSummaryPdf().
 */
?>
<script src="js/pdf-generator.js?v=<?php echo @filemtime(__DIR__ . '/../../js/pdf-generator.js') ?: '1'; ?>"></script>
<script>
(function () {
  window.cpEnsureJsPdfLoaded = async function () {
    if (typeof window.jspdf !== 'undefined' && typeof window.jspdf.jsPDF === 'function') {
      return true;
    }
    return new Promise((resolve, reject) => {
      const existing = document.querySelector('script[data-cp-jspdf="1"]');
      if (existing) {
        existing.addEventListener('load', () => resolve(true));
        existing.addEventListener('error', () => reject(new Error('Failed to load jsPDF library.')));
        return;
      }
      const s = document.createElement('script');
      s.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
      s.dataset.cpJspdf = '1';
      s.onload = () => resolve(true);
      s.onerror = () => reject(new Error('Failed to load jsPDF library from CDN.'));
      document.head.appendChild(s);
    });
  };

  window.triggerDischargeSummaryPdf = async function (patientId, options = {}) {
    if (!patientId) {
      if (typeof showToast === 'function') showToast('PDF Error', 'Patient ID is required for Discharge Summary.', 'error');
      return;
    }
    try {
      await window.cpEnsureJsPdfLoaded();
      if (typeof window.generateDischargeSummaryPdf === 'function') {
        await window.generateDischargeSummaryPdf(patientId, options);
      } else {
        throw new Error('Discharge Summary PDF module is not ready.');
      }
    } catch (err) {
      console.error('Discharge PDF error:', err);
      if (typeof showToast === 'function') {
        showToast('PDF Error', err?.message || 'Unable to generate Discharge Summary PDF.', 'error');
      }
    }
  };
})();
</script>
