<?php
/**
 * CarePulse OS — Unified Billing & Invoice Drawer
 * Exposes window.openInvoiceDrawer({ patient_id, patient_name?, appointment_id?, bed_number?, invoice_type?, stay_days?, invoice_id?, onSaved? })
 */
$cpIsAdminActor = !empty($_SESSION['is_admin']) && empty($_SESSION['staff_id']);
?>
<div id="cp-invoice-drawer" class="hidden fixed inset-0 z-[185] bg-[#182026]/65 flex justify-end" role="dialog" aria-modal="true" aria-labelledby="cp-inv-drawer-title" onclick="if (event.target === this) closeInvoiceDrawer()">
  <div class="w-full max-w-2xl bg-[#FAF7F2] h-full flex flex-col shadow-2xl border-l border-[#E2D9CC] overflow-hidden" onclick="event.stopPropagation()">
    <!-- Drawer Header -->
    <div class="px-5 py-4 bg-[#182026] text-white flex items-center justify-between gap-3 shrink-0">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-[#A8432A] text-white flex items-center justify-center text-base shrink-0">
          <i class="fa-solid fa-file-invoice-dollar"></i>
        </div>
        <div class="min-w-0">
          <h3 id="cp-inv-drawer-title" class="text-sm sm:text-base font-extrabold truncate">Billing &amp; Invoice Center</h3>
          <p id="cp-inv-drawer-subtitle" class="text-[11px] text-[#CBBFA9] font-medium truncate">Patient ID: --</p>
        </div>
      </div>
      <button type="button" onclick="closeInvoiceDrawer()" aria-label="Close Invoice Drawer" class="w-9 h-9 rounded-lg bg-white/10 hover:bg-[#C81E1E] text-white flex items-center justify-center cursor-pointer transition shrink-0">
        <i class="fa-solid fa-xmark text-sm"></i>
      </button>
    </div>

    <!-- Sub-Tabs -->
    <div class="px-5 py-2.5 bg-white border-b border-[#E2D9CC] flex items-center justify-between gap-2 shrink-0">
      <div class="flex items-center gap-2">
        <button type="button" id="cp-inv-tab-create" onclick="switchInvoiceDrawerTab('create')" class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold bg-[#182026] text-white cursor-pointer transition">
          <i class="fa-solid fa-plus mr-1"></i> Issue Invoice
        </button>
        <button type="button" id="cp-inv-tab-history" onclick="switchInvoiceDrawerTab('history')" class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] hover:border-[#A8432A] cursor-pointer transition">
          <i class="fa-solid fa-receipt mr-1"></i> Patient Invoices (<span id="cp-inv-history-count">0</span>)
        </button>
      </div>
      <span id="cp-inv-currency-pill" class="cp-mono cp-num text-[11px] font-bold px-2.5 py-1 rounded-md bg-[#FAF7F2] border border-[#E2D9CC] text-[#4B5563]">INR</span>
    </div>

    <!-- Drawer Content Area -->
    <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4">
      <!-- PANEL 1: CREATE INVOICE -->
      <form id="cp-inv-create-panel" onsubmit="submitCarePulseInvoice(event)" class="space-y-4">
        <div class="bg-white rounded-2xl p-4 border border-[#E2D9CC] grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="cp-inv-type" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Bill Type</label>
            <select id="cp-inv-type" class="cp-input !text-xs">
              <option value="opd">OPD Consultation</option>
              <option value="online">Online Telehealth</option>
              <option value="ipd_discharge">IPD Bed Discharge</option>
              <option value="procedure">Procedure / Misc</option>
            </select>
          </div>
          <div>
            <label for="cp-inv-appt-id" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Appointment # (Opt)</label>
            <input type="text" id="cp-inv-appt-id" class="cp-input !text-xs cp-mono" placeholder="Auto if linked">
          </div>
          <div>
            <label for="cp-inv-bed-num" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Bed # (Opt)</label>
            <input type="text" id="cp-inv-bed-num" class="cp-input !text-xs cp-mono" placeholder="e.g. ICU-01">
          </div>
        </div>

        <!-- Tariff Quick Picker -->
        <div class="bg-white rounded-2xl p-4 border border-[#E2D9CC] space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-[#182026]">Hospital Tariff &amp; Line Items</span>
            <div class="flex items-center gap-2">
              <select id="cp-inv-tariff-select" class="cp-input !py-1.5 !text-xs max-w-[230px]">
                <option value="">-- Select Tariff to Add --</option>
              </select>
              <button type="button" onclick="addSelectedTariffRow()" class="cp-btn cp-btn-secondary !min-h-[34px] !px-2.5 !text-xs shrink-0">
                <i class="fa-solid fa-plus"></i> Add Tariff
              </button>
              <button type="button" onclick="addInvoiceLineItem()" class="cp-btn cp-btn-ink !min-h-[34px] !px-2.5 !text-xs shrink-0">
                <i class="fa-solid fa-pen"></i> Custom
              </button>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-xs">
              <thead>
                <tr class="border-b border-[#E2D9CC] text-[10px] uppercase tracking-wider text-[#5C6470]">
                  <th class="text-left py-2 pr-2 font-extrabold">Description</th>
                  <th class="text-right py-2 px-1.5 font-extrabold w-20">Qty</th>
                  <th class="text-right py-2 px-1.5 font-extrabold w-28">Unit Price</th>
                  <th class="text-right py-2 pl-1.5 font-extrabold w-24">Total</th>
                  <th class="w-8"></th>
                </tr>
              </thead>
              <tbody id="cp-inv-items-tbody" class="divide-y divide-[#FAF7F2]"></tbody>
            </table>
          </div>
        </div>

        <!-- Totals & Payment -->
        <div class="bg-white rounded-2xl p-4 border border-[#E2D9CC] grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="space-y-2.5">
            <div class="grid grid-cols-2 gap-2.5">
              <div>
                <label for="cp-inv-discount" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Discount</label>
                <input type="number" min="0" step="0.01" id="cp-inv-discount" value="0" oninput="recalcInvoiceTotals()" class="cp-input !text-xs cp-num">
              </div>
              <div>
                <label for="cp-inv-tax" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Tax %</label>
                <input type="number" min="0" max="100" step="0.01" id="cp-inv-tax" value="0" oninput="recalcInvoiceTotals()" class="cp-input !text-xs cp-num">
              </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
              <div>
                <label for="cp-inv-paid" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Paid Amount</label>
                <input type="number" min="0" step="0.01" id="cp-inv-paid" value="0" oninput="recalcInvoiceTotals()" class="cp-input !text-xs cp-num">
              </div>
              <div>
                <label for="cp-inv-method" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Payment Method</label>
                <select id="cp-inv-method" class="cp-input !text-xs">
                  <option value="Cash">Cash</option>
                  <option value="UPI">UPI</option>
                  <option value="Card">Card</option>
                  <option value="Bank Transfer">Bank Transfer</option>
                  <option value="Insurance">Insurance</option>
                </select>
              </div>
            </div>
            <label class="flex items-center gap-2 text-xs font-bold text-[#182026] pt-1 cursor-pointer">
              <input type="checkbox" id="cp-inv-mark-paid" checked onchange="toggleMarkFullPaid()" class="w-4 h-4 accent-[#0F6B58]">
              <span>Collect 100% payment now (Mark Paid)</span>
            </label>
          </div>

          <div class="bg-[#FAF7F2] rounded-xl p-3.5 border border-[#E2D9CC] space-y-1.5 text-xs cp-num">
            <div class="flex justify-between text-[#5C6470]"><span>Subtotal</span><strong id="cp-inv-sum-sub">0.00</strong></div>
            <div class="flex justify-between text-[#5C6470]"><span>Discount</span><strong id="cp-inv-sum-disc">-0.00</strong></div>
            <div class="flex justify-between text-[#5C6470]"><span>Tax</span><strong id="cp-inv-sum-tax">0.00</strong></div>
            <div class="flex justify-between text-sm font-extrabold text-[#182026] pt-2 border-t border-[#E2D9CC]">
              <span>Grand Total</span>
              <span id="cp-inv-sum-total" class="text-[#A8432A]">0.00</span>
            </div>
            <div class="flex justify-between text-xs font-bold text-[#0F6B58]">
              <span>Balance Due</span>
              <span id="cp-inv-sum-due">0.00</span>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-[#E2D9CC]">
          <label for="cp-inv-notes" class="block text-[10px] font-extrabold uppercase tracking-wider text-[#5C6470] mb-1">Billing Notes (Optional)</label>
          <textarea id="cp-inv-notes" rows="2" class="cp-input !text-xs" placeholder="Remarks visible on patient receipt..."></textarea>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-1">
          <button type="button" onclick="closeInvoiceDrawer()" class="cp-btn cp-btn-secondary !min-h-[42px] !px-4 !text-xs">Cancel</button>
          <button type="submit" id="cp-inv-submit-btn" class="cp-btn cp-btn-primary !min-h-[42px] !px-5 !text-xs">
            <i class="fa-solid fa-check"></i>
            <span>Generate &amp; Save Invoice</span>
          </button>
        </div>
      </form>

      <!-- PANEL 2: HISTORY & RECEIPTS -->
      <div id="cp-inv-history-panel" class="hidden space-y-3">
        <div id="cp-inv-history-list" class="space-y-3">
          <div class="cp-skel h-24 w-full rounded-2xl"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const IS_ADMIN_ACTOR = <?php echo $cpIsAdminActor ? 'true' : 'false'; ?>;
  let invState = {
    patient_id: '',
    patient_name: '',
    appointment_id: '',
    bed_number: '',
    invoice_type: 'opd',
    stay_days: 1,
    currency: 'INR',
    tax_percent: 0,
    tariffs: [],
    billing: {},
    items: [],
    onSaved: null
  };

  function esc(v) {
    if (v === null || v === undefined) return '';
    return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function formatMoney(n) {
    const sym = invState.currency === 'INR' ? 'Rs. ' : (invState.currency + ' ');
    return sym + Number(n || 0).toFixed(2);
  }

  async function loadDefaultsAndHistory() {
    try {
      const [defRes, listRes] = await Promise.all([
        fetch('api/invoices.php?action=get_defaults'),
        fetch(`api/invoices.php?action=list&patient_id=${encodeURIComponent(invState.patient_id)}`)
      ]);
      const defData = await defRes.json();
      const listData = await listRes.json();

      if (defData.status === 'success') {
        invState.tariffs = Array.isArray(defData.tariffs) ? defData.tariffs : [];
        invState.billing = defData.billing || {};
        invState.currency = String(invState.billing.currency_symbol || 'INR');
        invState.tax_percent = Number(invState.billing.tax_percent || 0);
        document.getElementById('cp-inv-currency-pill').textContent = invState.currency;
        document.getElementById('cp-inv-tax').value = invState.tax_percent;

        const sel = document.getElementById('cp-inv-tariff-select');
        sel.innerHTML = '<option value="">-- Select Tariff to Add --</option>' +
          invState.tariffs.map(t => `<option value="${t.id}">${esc(t.charge_name)} (${Number(t.amount).toFixed(2)})</option>`).join('');

        if (invState.items.length === 0) {
          seedDefaultLineItems();
        }
      }

      if (listData.status === 'success') {
        renderHistoryList(listData.invoices || []);
      }
    } catch (err) {
      console.error('Invoice drawer load error:', err);
    }
  }

  function seedDefaultLineItems() {
    const tType = invState.invoice_type;
    const findTariff = (code) => invState.tariffs.find(t => String(t.charge_type).toLowerCase() === code);
    invState.items = [];

    if (tType === 'online') {
      const t = findTariff('online_consultation');
      invState.items.push({
        charge_id: t ? t.id : null,
        description: t ? t.charge_name : 'Online Video Consultation Fee',
        quantity: 1,
        unit_price: t ? Number(t.amount) : 500
      });
    } else if (tType === 'ipd_discharge') {
      const days = Math.max(1, Number(invState.stay_days || 1));
      const bUpper = String(invState.bed_number || '').toUpperCase();
      const key = bUpper.includes('ICU') ? 'icu_bed_daily' : (bUpper.includes('HDU') ? 'hdu_bed_daily' : 'general_bed_daily');
      const t = findTariff(key) || findTariff('ipd_admission');
      const fallbackRate = key === 'icu_bed_daily' ? 3500 : (key === 'hdu_bed_daily' ? 2200 : 1200);
      invState.items.push({
        charge_id: t ? t.id : null,
        description: (t ? t.charge_name : 'Inpatient Bed Stay') + (invState.bed_number ? ` (Bed #${invState.bed_number})` : ''),
        quantity: days,
        unit_price: t ? Number(t.amount) : fallbackRate
      });
    } else {
      const t = findTariff('opd_consultation') || invState.tariffs[0];
      invState.items.push({
        charge_id: t ? t.id : null,
        description: t ? t.charge_name : 'OPD Doctor Consultation Fee',
        quantity: 1,
        unit_price: t ? Number(t.amount) : 300
      });
    }
    renderLineItems();
  }

  function renderLineItems() {
    const tbody = document.getElementById('cp-inv-items-tbody');
    if (invState.items.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-[#5C6470]">No items added. Add from hospital tariffs or custom row.</td></tr>';
      recalcInvoiceTotals();
      return;
    }
    tbody.innerHTML = invState.items.map((it, idx) => `
      <tr>
        <td class="py-1.5 pr-2">
          <input type="text" value="${esc(it.description)}" oninput="updateInvItem(${idx}, 'description', this.value)" class="cp-input !py-1.5 !text-xs" required>
        </td>
        <td class="py-1.5 px-1.5">
          <input type="number" min="0.5" step="0.5" value="${it.quantity}" oninput="updateInvItem(${idx}, 'quantity', this.value)" class="cp-input !py-1.5 !text-xs text-right cp-num" required>
        </td>
        <td class="py-1.5 px-1.5">
          <input type="number" min="0" step="0.01" value="${it.unit_price}" oninput="updateInvItem(${idx}, 'unit_price', this.value)" class="cp-input !py-1.5 !text-xs text-right cp-num" required>
        </td>
        <td class="py-1.5 pl-1.5 text-right font-extrabold text-[#182026] cp-num" id="cp-inv-row-total-${idx}">
          ${(Number(it.quantity || 0) * Number(it.unit_price || 0)).toFixed(2)}
        </td>
        <td class="py-1.5 text-center">
          <button type="button" onclick="removeInvItem(${idx})" class="text-[#C81E1E] hover:opacity-75 p-1 cursor-pointer" title="Remove row"><i class="fa-solid fa-trash-can"></i></button>
        </td>
      </tr>
    `).join('');
    recalcInvoiceTotals();
  }

  window.updateInvItem = function (idx, field, val) {
    if (!invState.items[idx]) return;
    if (field === 'description') invState.items[idx].description = val;
    else invState.items[idx][field] = Number(val || 0);
    const rt = document.getElementById(`cp-inv-row-total-${idx}`);
    if (rt) rt.textContent = (Number(invState.items[idx].quantity || 0) * Number(invState.items[idx].unit_price || 0)).toFixed(2);
    recalcInvoiceTotals();
  };

  window.removeInvItem = function (idx) {
    invState.items.splice(idx, 1);
    renderLineItems();
  };

  window.addSelectedTariffRow = function () {
    const sel = document.getElementById('cp-inv-tariff-select');
    const id = Number(sel.value || 0);
    const t = invState.tariffs.find(x => Number(x.id) === id);
    if (!t) return;
    invState.items.push({ charge_id: t.id, description: t.charge_name, quantity: 1, unit_price: Number(t.amount) });
    sel.value = '';
    renderLineItems();
  };

  window.addInvoiceLineItem = function () {
    invState.items.push({ charge_id: null, description: '', quantity: 1, unit_price: 0 });
    renderLineItems();
  };

  window.toggleMarkFullPaid = function () {
    recalcInvoiceTotals();
  };

  window.recalcInvoiceTotals = function () {
    const sub = invState.items.reduce((acc, it) => acc + (Number(it.quantity || 0) * Number(it.unit_price || 0)), 0);
    const disc = Math.max(0, Math.min(sub, Number(document.getElementById('cp-inv-discount').value || 0)));
    const taxPct = Math.max(0, Math.min(100, Number(document.getElementById('cp-inv-tax').value || 0)));
    const taxAmt = (sub - disc) * (taxPct / 100);
    const total = (sub - disc) + taxAmt;

    const markPaid = document.getElementById('cp-inv-mark-paid').checked;
    const paidEl = document.getElementById('cp-inv-paid');
    if (markPaid) {
      paidEl.value = total.toFixed(2);
    }
    const paid = Math.max(0, Math.min(total, Number(paidEl.value || 0)));
    const due = Math.max(0, total - paid);

    document.getElementById('cp-inv-sum-sub').textContent = sub.toFixed(2);
    document.getElementById('cp-inv-sum-disc').textContent = '-' + disc.toFixed(2);
    document.getElementById('cp-inv-sum-tax').textContent = taxAmt.toFixed(2);
    document.getElementById('cp-inv-sum-total').textContent = formatMoney(total);
    document.getElementById('cp-inv-sum-due').textContent = formatMoney(due);
  };

  window.switchInvoiceDrawerTab = function (tab) {
    const cPanel = document.getElementById('cp-inv-create-panel');
    const hPanel = document.getElementById('cp-inv-history-panel');
    const cBtn = document.getElementById('cp-inv-tab-create');
    const hBtn = document.getElementById('cp-inv-tab-history');

    if (tab === 'history') {
      cPanel.classList.add('hidden');
      hPanel.classList.remove('hidden');
      hBtn.className = 'px-3.5 py-1.5 rounded-lg text-xs font-extrabold bg-[#182026] text-white cursor-pointer transition';
      cBtn.className = 'px-3.5 py-1.5 rounded-lg text-xs font-extrabold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] cursor-pointer transition';
    } else {
      hPanel.classList.add('hidden');
      cPanel.classList.remove('hidden');
      cBtn.className = 'px-3.5 py-1.5 rounded-lg text-xs font-extrabold bg-[#182026] text-white cursor-pointer transition';
      hBtn.className = 'px-3.5 py-1.5 rounded-lg text-xs font-extrabold bg-[#FAF7F2] text-[#4B5563] border border-[#E2D9CC] cursor-pointer transition';
    }
  };

  function renderHistoryList(invoices) {
    document.getElementById('cp-inv-history-count').textContent = invoices.length;
    const listEl = document.getElementById('cp-inv-history-list');
    if (!invoices.length) {
      listEl.innerHTML = '<div class="bg-white rounded-2xl p-6 text-center text-xs text-[#5C6470] border border-dashed border-[#CBBFA9]">No invoices recorded for this patient yet.</div>';
      return;
    }

    const badgeMap = {
      paid: 'bg-[#E7F5F1] text-[#0F6B58] border-[#A7DFD2]',
      partial: 'bg-[#FEF3C7] text-[#92400E] border-[#FDE68A]',
      unpaid: 'bg-[#FEE2E2] text-[#C81E1E] border-[#FCA5A5]',
      waived: 'bg-[#FAF7F2] text-[#5C6470] border-[#E2D9CC]'
    };

    listEl.innerHTML = invoices.map(inv => `
      <div class="bg-white rounded-2xl p-4 border border-[#E2D9CC] space-y-2.5">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <span class="cp-mono cp-num text-xs font-extrabold text-[#182026]">${esc(inv.invoice_number)}</span>
              <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase border ${badgeMap[inv.payment_status] || badgeMap.unpaid}">${esc(inv.payment_status)}</span>
              <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-[#FAF7F2] text-[#5C6470] border border-[#E2D9CC]">${esc(inv.invoice_type)}</span>
            </div>
            <div class="text-[11px] text-[#5C6470] mt-1">${esc(inv.created_at || '')} ${inv.bed_number ? '&bull; Bed #' + esc(inv.bed_number) : ''}</div>
          </div>
          <div class="text-right cp-num">
            <div class="text-sm font-extrabold text-[#182026]">${formatMoney(inv.total_amount)}</div>
            <div class="text-[11px] text-[#5C6470]">Paid: ${formatMoney(inv.paid_amount)} ${inv.balance_due > 0 && inv.payment_status !== 'waived' ? `&bull; <strong class="text-[#C81E1E]">Due ${formatMoney(inv.balance_due)}</strong>` : ''}</div>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#FAF7F2]">
          <button type="button" onclick="printCarePulseInvoice(${inv.id})" class="cp-btn cp-btn-secondary !min-h-[34px] !px-3 !text-xs">
            <i class="fa-solid fa-print"></i> Print Receipt
          </button>
          ${inv.balance_due > 0 && inv.payment_status !== 'waived' ? `
            <button type="button" onclick="collectFullInvoicePayment(${inv.id})" class="cp-btn cp-btn-pine !min-h-[34px] !px-3 !text-xs">
              <i class="fa-solid fa-indian-rupee-sign"></i> Mark Paid (${formatMoney(inv.balance_due)})
            </button>
          ` : ''}
          ${IS_ADMIN_ACTOR && inv.payment_status !== 'waived' && inv.payment_status !== 'paid' ? `
            <button type="button" onclick="waiveCarePulseInvoice(${inv.id})" class="cp-btn cp-btn-secondary !min-h-[34px] !px-3 !text-xs text-[#C81E1E]">
              <i class="fa-solid fa-ban"></i> Waive
            </button>
          ` : ''}
        </div>
      </div>
    `).join('');
  }

  window.submitCarePulseInvoice = async function (e) {
    e.preventDefault();
    const btn = document.getElementById('cp-inv-submit-btn');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

    const invType = document.getElementById('cp-inv-type').value;
    const action = invType === 'ipd_discharge'
      ? 'create_from_bed_discharge'
      : (invType === 'procedure' ? 'create_custom' : 'create_from_consultation');

    const payload = {
      patient_id: invState.patient_id,
      appointment_id: document.getElementById('cp-inv-appt-id').value.trim(),
      bed_number: document.getElementById('cp-inv-bed-num').value.trim(),
      invoice_type: invType,
      items: invState.items.filter(it => String(it.description || '').trim() !== ''),
      discount_amount: Number(document.getElementById('cp-inv-discount').value || 0),
      tax_percent: Number(document.getElementById('cp-inv-tax').value || 0),
      paid_amount: Number(document.getElementById('cp-inv-paid').value || 0),
      mark_paid: document.getElementById('cp-inv-mark-paid').checked,
      payment_method: document.getElementById('cp-inv-method').value,
      notes: document.getElementById('cp-inv-notes').value.trim()
    };

    try {
      const res = await fetch(`api/invoices.php?action=${action}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.status === 'success') {
        if (window.showToast) showToast('Invoice Generated', data.message || 'Invoice saved cleanly.', 'success');
        await loadDefaultsAndHistory();
        switchInvoiceDrawerTab('history');
        if (typeof invState.onSaved === 'function') invState.onSaved(data.invoice);
      } else if (window.showToast) {
        showToast('Billing Error', data.message || 'Could not generate invoice.', 'error');
      }
    } catch (err) {
      if (window.showToast) showToast('Network Error', 'Failed to reach billing API.', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = orig;
    }
  };

  window.collectFullInvoicePayment = async function (invoiceId) {
    try {
      const res = await fetch('api/invoices.php?action=record_payment', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: invoiceId, mark_full: true, payment_method: document.getElementById('cp-inv-method')?.value || 'Cash' })
      });
      const data = await res.json();
      if (data.status === 'success') {
        if (window.showToast) showToast('Payment Collected', data.message, 'success');
        await loadDefaultsAndHistory();
      } else if (window.showToast) {
        showToast('Error', data.message || 'Payment update failed.', 'error');
      }
    } catch (err) {}
  };

  window.waiveCarePulseInvoice = async function (invoiceId) {
    try {
      const res = await fetch('api/invoices.php?action=waive', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: invoiceId, reason: 'Hospital administration fee waiver' })
      });
      const data = await res.json();
      if (data.status === 'success') {
        if (window.showToast) showToast('Invoice Waived', data.message, 'success');
        await loadDefaultsAndHistory();
      } else if (window.showToast) {
        showToast('Error', data.message || 'Could not waive invoice.', 'error');
      }
    } catch (err) {}
  };

  window.printCarePulseInvoice = async function (invoiceId) {
    try {
      const res = await fetch(`api/invoices.php?action=get&id=${encodeURIComponent(invoiceId)}`);
      const data = await res.json();
      if (data.status !== 'success' || !data.invoice) return;
      const inv = data.invoice;
      const hosp = (data.billing && data.billing.hospital) || {};
      const sym = (data.billing && data.billing.currency_symbol) === 'INR' ? 'Rs. ' : ((data.billing?.currency_symbol || '') + ' ');

      const rowsHtml = (inv.items || []).map((it, idx) => `
        <tr>
          <td style="padding:8px;border-bottom:1px solid #e5e7eb;">${idx + 1}. ${esc(it.description)}</td>
          <td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:right;">${Number(it.quantity).toFixed(2)}</td>
          <td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:right;">${sym}${Number(it.unit_price).toFixed(2)}</td>
          <td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:700;">${sym}${Number(it.line_total).toFixed(2)}</td>
        </tr>
      `).join('');

      const w = window.open('', '_blank', 'width=820,height=900');
      if (!w) {
        if (window.showToast) showToast('Popup Blocked', 'Allow popups to print receipt.', 'error');
        return;
      }
      w.document.write(`<!DOCTYPE html><html><head><title>Receipt ${esc(inv.invoice_number)}</title></head><body style="font-family:Arial,sans-serif;color:#182026;padding:32px;max-width:760px;margin:auto;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #A8432A;padding-bottom:16px;margin-bottom:20px;">
          <div style="display:flex;gap:14px;align-items:center;">
            <img src="${esc(hosp.logo_url || 'images/Logo.png')}" style="height:56px;width:56px;object-fit:contain;" />
            <div>
              <h2 style="margin:0;font-size:20px;">${esc(hosp.name || 'Hospital Receipt')}</h2>
              <div style="font-size:12px;color:#4B5563;margin-top:4px;">${esc(hosp.address || '')} ${hosp.phone ? ' | Tel: ' + esc(hosp.phone) : ''}</div>
              <div style="font-size:11px;color:#6B7280;margin-top:2px;">${hosp.registration_no ? 'Reg: ' + esc(hosp.registration_no) : ''} ${hosp.gst_no ? ' | GSTIN: ' + esc(hosp.gst_no) : ''}</div>
            </div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:11px;text-transform:uppercase;color:#6B7280;font-weight:700;">Tax Invoice / Receipt</div>
            <div style="font-size:18px;font-weight:800;margin-top:2px;">${esc(inv.invoice_number)}</div>
            <div style="font-size:11px;color:#4B5563;margin-top:2px;">${esc(inv.created_at || '')}</div>
          </div>
        </div>
        <div style="background:#FAF7F2;border:1px solid #E2D9CC;border-radius:10px;padding:12px 16px;margin-bottom:20px;display:flex;justify-content:space-between;font-size:13px;">
          <div><strong>Patient:</strong> ${esc(inv.patient_full_name)} (${esc(inv.patient_id)})<br/><strong>Phone:</strong> ${esc(inv.patient_phone || 'N/A')}</div>
          <div style="text-align:right;"><strong>Status:</strong> ${esc(String(inv.payment_status).toUpperCase())}<br/><strong>Mode:</strong> ${esc(inv.payment_method || 'Cash')}</div>
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:18px;">
          <thead><tr style="background:#182026;color:#fff;"><th style="padding:9px;text-align:left;">Service / Item</th><th style="padding:9px;text-align:right;">Qty</th><th style="padding:9px;text-align:right;">Unit Price</th><th style="padding:9px;text-align:right;">Amount</th></tr></thead>
          <tbody>${rowsHtml}</tbody>
        </table>
        <div style="width:280px;margin-left:auto;font-size:13px;">
          <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Subtotal</span><span>${sym}${Number(inv.subtotal).toFixed(2)}</span></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Discount</span><span>-${sym}${Number(inv.discount_amount).toFixed(2)}</span></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Tax (${Number(inv.tax_percent).toFixed(1)}%)</span><span>${sym}${Number(inv.tax_amount).toFixed(2)}</span></div>
          <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid #182026;font-weight:800;font-size:15px;"><span>Total</span><span>${sym}${Number(inv.total_amount).toFixed(2)}</span></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0;color:#0F6B58;font-weight:700;"><span>Paid</span><span>${sym}${Number(inv.paid_amount).toFixed(2)}</span></div>
          <div style="display:flex;justify-content:space-between;padding:4px 0;color:#C81E1E;font-weight:700;"><span>Balance Due</span><span>${sym}${Number(inv.balance_due).toFixed(2)}</span></div>
        </div>
        ${inv.notes ? `<p style="font-size:12px;color:#4B5563;margin-top:20px;"><strong>Notes:</strong> ${esc(inv.notes)}</p>` : ''}
        <script>window.onload=function(){window.print();};<\/script>
      </body></html>`);
      w.document.close();
    } catch (err) {}
  };

  window.openInvoiceDrawer = async function (opts = {}) {
    invState.patient_id = String(opts.patient_id || '').trim();
    if (!invState.patient_id) {
      if (window.showToast) showToast('Missing Patient', 'Patient ID is required for billing.', 'error');
      return;
    }
    invState.patient_name = String(opts.patient_name || invState.patient_id);
    invState.appointment_id = opts.appointment_id ? String(opts.appointment_id) : '';
    invState.bed_number = opts.bed_number ? String(opts.bed_number) : '';
    invState.invoice_type = String(opts.invoice_type || 'opd');
    invState.stay_days = Number(opts.stay_days || 1);
    invState.items = [];
    invState.onSaved = typeof opts.onSaved === 'function' ? opts.onSaved : null;

    document.getElementById('cp-inv-drawer-subtitle').textContent = `${invState.patient_name} · ${invState.patient_id}`;
    document.getElementById('cp-inv-type').value = invState.invoice_type;
    document.getElementById('cp-inv-appt-id').value = invState.appointment_id;
    document.getElementById('cp-inv-bed-num').value = invState.bed_number;
    document.getElementById('cp-inv-discount').value = '0';
    document.getElementById('cp-inv-notes').value = '';
    document.getElementById('cp-inv-mark-paid').checked = true;

    document.getElementById('cp-invoice-drawer').classList.remove('hidden');
    switchInvoiceDrawerTab(opts.openTab === 'history' ? 'history' : 'create');
    await loadDefaultsAndHistory();
  };

  window.closeInvoiceDrawer = function () {
    document.getElementById('cp-invoice-drawer').classList.add('hidden');
  };

  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const el = document.getElementById('cp-invoice-drawer');
      if (el && !el.classList.contains('hidden')) closeInvoiceDrawer();
    }
  });
})();
</script>
