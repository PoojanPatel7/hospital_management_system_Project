<!-- ================= PATIENT LIFETIME QR CODE MODAL (BHOOMA TERRACOTTA & SLATE) ================= -->
<div id="patient-qr-modal" class="hidden fixed inset-0 z-[150] flex items-center justify-center p-4 bg-[#182026]/65 transition-opacity overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="qr-modal-heading">
    <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 relative my-8 shadow-2xl border border-[#E2D9CC]">
        <!-- Close Button -->
        <button type="button" onclick="closePatientQRModal()" aria-label="Close Patient QR Card" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] w-11 h-11 md:w-9 md:h-9 rounded-full bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] flex items-center justify-center transition cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <!-- Printable Card Container -->
        <div id="printable-qr-card" class="bg-[#182026] text-white rounded-2xl p-6 shadow-xl border border-[#CBBFA9]/30 text-center relative overflow-hidden">
            <!-- Hospital Branding Header -->
            <div class="flex items-center justify-center gap-2 mb-3 pb-3 border-b border-white/15">
                <i class="fa-solid fa-hospital text-[#F2C9BE] text-lg"></i>
                <span id="qr-modal-heading" class="font-extrabold text-xs tracking-wider uppercase text-white"><?php echo htmlspecialchars(defined('CP_HOSPITAL_FULL_NAME') ? CP_HOSPITAL_FULL_NAME : 'Bhooma Medicare Hospital & I.C.U'); ?></span>
            </div>

            <div class="text-[10px] uppercase font-extrabold tracking-widest text-[#A7DFD2] mb-3">
                Lifetime Patient Health Card
            </div>

            <!-- Crisp QR Code Image -->
            <div class="bg-white p-3 rounded-2xl inline-block shadow-xl my-1 border border-[#E2D9CC]">
                <img id="qr-modal-image" src="" alt="Patient QR Code" class="w-48 h-48 object-contain mx-auto transition-transform hover:scale-105 duration-200" />
            </div>

            <!-- Patient Info -->
            <div class="mt-4 space-y-1">
                <h3 id="qr-modal-patient-name" class="text-xl font-extrabold text-white truncate leading-tight">Patient Name</h3>
                <div class="flex items-center justify-center gap-2">
                    <span id="qr-modal-patient-id" class="px-2.5 py-0.5 rounded-lg bg-[#A8432A] text-white cp-mono text-xs font-bold border border-white/15">--</span>
                    <span id="qr-modal-blood" class="px-2 py-0.5 rounded-lg bg-[#E7F5F1] text-[#0F6B58] text-xs font-bold border border-[#A7DFD2]">Blood: --</span>
                </div>
                <p id="qr-modal-demographics" class="text-xs text-[#E2D9CC] pt-1">Age: -- | Gender: --</p>
                <p id="qr-modal-phone" class="text-[11px] text-[#A7DFD2] cp-mono">Phone: --</p>
            </div>

            <div class="mt-4 pt-3 border-t border-white/15 text-[10px] text-[#E2D9CC] flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-lock text-[9px] text-[#34D399]"></i>
                <span>Permanent lifetime QR key &bull; Scannable by clinical staff</span>
            </div>
        </div>

        <!-- Action Controls -->
        <div class="grid grid-cols-2 gap-2.5 mt-5">
            <button type="button" onclick="shareQRViaNative()" class="col-span-2 cp-btn cp-btn-primary min-h-[44px] !text-xs">
                <i class="fa-solid fa-share-nodes text-sm"></i> Share Patient Record
            </button>
            <button type="button" onclick="printPatientQRCard()" class="cp-btn cp-btn-ink min-h-[44px] !text-xs">
                <i class="fa-solid fa-print"></i> Print Card
            </button>
            <button type="button" onclick="downloadQRImage()" class="cp-btn cp-btn-pine min-h-[44px] !text-xs">
                <i class="fa-solid fa-download"></i> Save Image
            </button>
            <button type="button" onclick="copyQRProfileUrl()" class="col-span-1 cp-btn cp-btn-secondary min-h-[44px] !text-xs">
                <i class="fa-solid fa-link text-[#A8432A]"></i> Copy Link
            </button>
            <a id="qr-modal-open-link" href="#" target="_blank" class="col-span-1 cp-btn cp-btn-secondary min-h-[44px] !text-xs">
                <i class="fa-solid fa-arrow-up-right-from-square text-[#0F6B58]"></i> Open Profile
            </a>
        </div>
    </div>
</div>

<script>
let currentQRData = null;
let lastPatientQROpener = null;

async function showPatientQRCode(patientId) {
    if (document.activeElement && document.activeElement !== document.body) {
        lastPatientQROpener = document.activeElement;
    }
    try {
        const res = await fetch(`api/qr.php?action=generate&patient_id=${encodeURIComponent(patientId)}`);
        const data = await res.json();
        if (data.status !== 'success') {
            alert(data.message || 'Failed to generate QR code.');
            return;
        }

        currentQRData = data;
        const p = data.patient || {};
        
        let age = (p.age && p.age !== '0') ? p.age : '';
        let gender = (p.gender && p.gender.toLowerCase() !== 'other') ? p.gender : '';
        let blood = p.blood_group || '';
        const demo = p.demographics || '';

        if (!age && demo) {
            const m = demo.match(/(\d+)\s*(Y|y|Years?)/i);
            if (m) age = m[1];
        }
        if (!gender && demo) {
            const m = demo.match(/\b(Male|Female)\b/i);
            if (m) gender = m[1];
        }
        if (!blood && demo) {
            const m = demo.match(/\b(A|B|AB|O)[+-]\b/i);
            if (m) blood = m[0];
        }

        document.getElementById('qr-modal-image').src = data.qr_image_url;
        document.getElementById('qr-modal-patient-name').textContent = `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient';
        document.getElementById('qr-modal-patient-id').textContent = p.id || patientId;
        document.getElementById('qr-modal-blood').textContent = blood ? `Blood: ${blood}` : 'Blood: N/A';
        document.getElementById('qr-modal-demographics').textContent = `Age: ${age || '--'} | Sex: ${gender || '--'}`;
        document.getElementById('qr-modal-phone').textContent = p.phone ? `Phone: ${p.phone}` : 'Phone: N/A';
        document.getElementById('qr-modal-open-link').href = data.url;

        const modal = document.getElementById('patient-qr-modal');
        modal.classList.remove('hidden');
        const closeBtn = modal.querySelector('button[aria-label="Close Patient QR Card"]');
        if (closeBtn) setTimeout(() => closeBtn.focus(), 20);
    } catch (err) {
        console.error('QR Load error:', err);
        alert('Could not load QR code. Please try again.');
    }
}

function closePatientQRModal() {
    const modal = document.getElementById('patient-qr-modal');
    if (modal) modal.classList.add('hidden');
    if (lastPatientQROpener && typeof lastPatientQROpener.focus === 'function' && lastPatientQROpener.isConnected) {
        try { lastPatientQROpener.focus(); } catch (e) {}
    }
    lastPatientQROpener = null;
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('patient-qr-modal');
        if (modal && !modal.classList.contains('hidden')) {
            closePatientQRModal();
        }
    }
});

function printPatientQRCard() {
    const hospName = <?php echo json_encode(defined('CP_HOSPITAL_FULL_NAME') ? CP_HOSPITAL_FULL_NAME : 'Bhooma Medicare Hospital & I.C.U'); ?>;
    const win = window.open('', '', 'width=650,height=650');
    win.document.write(`
        <html>
            <head>
                <title>Patient Health Card - ${hospName}</title>
                <style>
                    body { font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #F6F2EB; }
                    .card { width: 340px; background: #182026; color: #FFFFFF; border-radius: 16px; padding: 24px; text-align: center; border: 2px solid #A8432A; box-shadow: 0 10px 25px rgba(24,32,38,0.18); }
                    .qr-box { background: #FFFFFF; padding: 12px; border-radius: 12px; display: inline-block; margin: 12px auto; border: 1px solid #E2D9CC; }
                    .qr-box img { width: 180px; height: 180px; display: block; }
                    .header { font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 1px; color: #F2C9BE; }
                    h2 { margin: 8px 0 4px; font-size: 18px; color: #FFFFFF; }
                    .id-pill { background: #A8432A; color: #FFFFFF; padding: 3px 10px; border-radius: 6px; font-family: monospace; font-size: 12px; font-weight: bold; display: inline-block; margin-bottom: 6px; }
                    .meta { font-size: 12px; color: #E2D9CC; margin: 4px 0; }
                    .footer { font-size: 10px; color: #A7DFD2; margin-top: 14px; border-top: 1px solid rgba(255,255,255,0.15); padding-top: 8px; }
                </style>
            </head>
            <body>
                <div class="card">
                    <div class="header">${hospName} &bull; Health Card</div>
                    <div class="qr-box">
                        <img src="${document.getElementById('qr-modal-image').src}" alt="QR Code" />
                    </div>
                    <h2>${document.getElementById('qr-modal-patient-name').textContent}</h2>
                    <div class="id-pill">${document.getElementById('qr-modal-patient-id').textContent}</div>
                    <div class="meta">${document.getElementById('qr-modal-blood').textContent} &bull; ${document.getElementById('qr-modal-demographics').textContent}</div>
                    <div class="meta">${document.getElementById('qr-modal-phone').textContent}</div>
                    <div class="footer">Permanent Patient Lifetime QR Key</div>
                </div>
                <script>
                    window.onload = function() { window.print(); window.close(); }
                <\/script>
            <\/body>
        <\/html>
    `);
    win.document.close();
}

function downloadQRImage() {
    if (!currentQRData || !currentQRData.qr_image_url) return;
    const a = document.createElement('a');
    a.href = currentQRData.qr_image_url;
    a.download = `QR_${currentQRData.token || 'patient'}.png`;
    a.target = '_blank';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

function copyQRProfileUrl() {
    if (!currentQRData || !currentQRData.url) return;
    navigator.clipboard.writeText(currentQRData.url).then(() => {
        alert('Permanent patient profile URL copied to clipboard!');
    }).catch(() => {
        prompt('Copy patient profile URL:', currentQRData.url);
    });
}

function getShareMessageForModal() {
    if (!currentQRData) return '';
    const p = currentQRData.patient || {};
    const patientName = `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient';
    const patientMrn = p.id || 'N/A';
    const patientBlood = p.blood_group || 'N/A';
    const patientAge = p.age || '--';
    const patientGender = p.gender || '--';
    const profileUrl = currentQRData.url || window.location.href;
    const qrImg = currentQRData.qr_image_url || '';

    return `🏥 *PATIENT HEALTH PROFILE - CAREPULSE HOSPITAL*\n` +
           `━━━━━━━━━━━━━━━━━━━━━\n` +
           `👤 *Patient:* ${patientName}\n` +
           `🆔 *MRN / ID:* ${patientMrn}\n` +
           `🩸 *Blood:* ${patientBlood}  |  🎂 *Age/Sex:* ${patientAge} / ${patientGender}\n\n` +
           `📲 *Doctor Access Link:*\n${profileUrl}\n\n` +
           `*(Doctors & Staff: Tap the link above to open complete patient medical profile & prescriptions)*`;
}

function shareQRViaWhatsApp() {
    if (!currentQRData) return;
    const msg = getShareMessageForModal();
    const waUrl = `https://api.whatsapp.com/send?text=${encodeURIComponent(msg)}`;
    window.open(waUrl, '_blank');
}

async function shareQRViaNative() {
    if (!currentQRData) return;
    const msg = getShareMessageForModal();
    const p = currentQRData.patient || {};
    const patientName = `${p.name || ''} ${p.surname || ''}`.trim() || 'Patient';
    const patientMrn = p.id || 'record';
    const profileUrl = currentQRData.url || window.location.href;

    try {
        if (navigator.canShare && currentQRData.qr_image_url) {
            const localImgUrl = `api/qr.php?action=image&patient_id=${encodeURIComponent(patientMrn)}&token=${encodeURIComponent(currentQRData.token || '')}`;
            const res = await fetch(localImgUrl);
            const blob = await res.blob();
            const file = new File([blob], `Patient_QR_${patientMrn}.png`, { type: 'image/png' });

            if (navigator.canShare({ files: [file] })) {
                await navigator.share({
                    title: `Patient Health Record - ${patientName}`,
                    text: msg,
                    files: [file]
                });
                return;
            }
        }
    } catch(e) {
        console.warn('Native file share fallback', e);
    }

    if (navigator.share) {
        try {
            await navigator.share({
                title: `Patient Health Record - ${patientName}`,
                text: msg,
                url: profileUrl
            });
            return;
        } catch(e) {}
    }

    navigator.clipboard.writeText(msg).then(() => {
        alert('Share message and QR link copied to clipboard!');
    }).catch(() => {
        prompt('Copy patient message & link:', msg);
    });
}
</script>
