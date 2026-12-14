<!-- Global Confirmation Modal (Bhooma Terracotta & Slate) -->
<div id="modal-confirm-global" class="hidden fixed inset-0 z-[200] flex items-center justify-center p-4 bg-[#182026]/65 transition-opacity overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="cp-card bg-white rounded-2xl max-w-xl w-full p-5 sm:p-7 relative my-8 max-h-[90vh] overflow-y-auto shadow-2xl border border-[#E2D9CC]">
        <button type="button" onclick="closeConfirmModal()" aria-label="Close confirmation" class="absolute top-4 right-4 text-[#4B5563] hover:text-[#182026] bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] w-9 h-9 rounded-full flex items-center justify-center transition">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
        <div class="flex items-center gap-4 mb-4 pr-8">
            <div id="confirm-icon-bg" class="w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] shrink-0">
                <i id="confirm-icon" class="fa-solid fa-circle-info"></i>
            </div>
            <div>
                <h3 id="confirm-title" class="text-xl font-extrabold text-[#182026] tracking-tight">Confirm Action</h3>
                <p id="confirm-subtitle" class="text-sm text-[#4B5563]">Please review the details below.</p>
            </div>
        </div>

        <div id="confirm-details" class="bg-[#FAF7F2] p-4 rounded-xl border border-[#E2D9CC] text-sm text-[#182026] mb-6 space-y-2">
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3">
            <button type="button" onclick="closeConfirmModal()" class="cp-btn cp-btn-secondary flex-1">
                Cancel
            </button>
            <button type="button" id="confirm-btn-execute" class="cp-btn cp-btn-primary flex-1">
                Confirm
            </button>
        </div>
    </div>
</div>

<script>
    let globalConfirmCallback = null;
    let globalCancelCallback = null;

    function openConfirmModal(title, subtitle, detailsHtml, callback, type = 'info', cancelCallback = null) {
        document.getElementById('confirm-title').textContent = title;
        document.getElementById('confirm-subtitle').textContent = subtitle;
        document.getElementById('confirm-details').innerHTML = detailsHtml;

        globalConfirmCallback = callback;
        globalCancelCallback = cancelCallback;

        const btn = document.getElementById('confirm-btn-execute');
        const iconBg = document.getElementById('confirm-icon-bg');
        const icon = document.getElementById('confirm-icon');

        if (type === 'danger') {
            btn.className = 'cp-btn cp-btn-danger flex-1';
            btn.innerHTML = '<i class="fa-solid fa-trash mr-1"></i> Delete';
            iconBg.className = 'w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-[#FEE2E2] text-[#C81E1E] border border-[#FCA5A5] shrink-0';
            icon.className = 'fa-solid fa-triangle-exclamation';
        } else if (type === 'success') {
            btn.className = 'cp-btn cp-btn-pine flex-1';
            btn.innerHTML = '<i class="fa-solid fa-check mr-1"></i> Confirm';
            iconBg.className = 'w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-[#E7F5F1] text-[#0F6B58] border border-[#A7DFD2] shrink-0';
            icon.className = 'fa-solid fa-circle-check';
        } else {
            btn.className = 'cp-btn cp-btn-primary flex-1';
            btn.innerHTML = 'Confirm';
            iconBg.className = 'w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-[#FCEEE9] text-[#A8432A] border border-[#F2C9BE] shrink-0';
            icon.className = 'fa-solid fa-circle-info';
        }

        document.getElementById('modal-confirm-global').classList.remove('hidden');
    }

    function closeConfirmModal() {
        document.getElementById('modal-confirm-global').classList.add('hidden');
        if (globalCancelCallback) globalCancelCallback();
        globalConfirmCallback = null;
        globalCancelCallback = null;
    }

    document.getElementById('confirm-btn-execute').addEventListener('click', () => {
        if (globalConfirmCallback) globalConfirmCallback();
        document.getElementById('modal-confirm-global').classList.add('hidden');
        globalConfirmCallback = null;
        globalCancelCallback = null;
    });
</script>
