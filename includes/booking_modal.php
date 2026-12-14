<script>
  // --- Booking Modal Logic ---
  let bookingPatientId = null;
  let allBookingDoctors = [];
  let selectedBookingDoctorId = null;

  window.addEventListener('DOMContentLoaded', async () => {
    try {
      const res = await fetch('api/booking.php?action=get_categories');
      const data = await res.json();
      if (data.status === 'success') {
        const catSelect = document.getElementById('book-category');
        if (catSelect) {
            catSelect.innerHTML = '<option value="">All Specialties / Departments</option>';
            data.categories.forEach(d => {
                catSelect.innerHTML += `<option value="${d.id}">${d.name}</option>`;
            });
        }
      }
    } catch (e) {}
  });

  async function fetchCategoryDoctors(categoryId = '') {
      const slider = document.getElementById('book-doc-slider');
      if (!slider) return;
      slider.innerHTML = '<div class="py-6 text-center text-xs text-slate-400 w-full flex items-center justify-center gap-2"><i class="fa-solid fa-spinner fa-spin text-indigo-500"></i> Loading available doctors...</div>';
      
      try {
          const url = categoryId 
              ? `api/booking.php?action=get_doctors_by_category&category_id=${categoryId}`
              : `api/booking.php?action=get_doctors_by_category`;
          const res = await fetch(url);
          const data = await res.json();
          if (data.status === 'success') {
              allBookingDoctors = data.doctors || [];
              renderBookingDoctorSlider(allBookingDoctors);
          } else {
              slider.innerHTML = `<div class="py-6 text-center text-xs text-rose-500 w-full">${data.message || 'Error loading doctors'}</div>`;
          }
      } catch (e) {
          slider.innerHTML = '<div class="py-6 text-center text-xs text-rose-500 w-full">Error connecting to server.</div>';
      }
  }

  function renderBookingDoctorSlider(doctors) {
      const slider = document.getElementById('book-doc-slider');
      if (!slider) return;
      slider.innerHTML = '';

      if (doctors.length === 0) {
          slider.innerHTML = `
              <div class="py-8 text-center text-slate-400 w-full bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                  <i class="fa-solid fa-user-doctor text-3xl text-slate-300 mb-2 block"></i>
                  <p class="text-xs font-semibold">No doctors available in this specialty.</p>
              </div>
          `;
          selectBookingDoctor('', '', '');
          return;
      }

      doctors.forEach(d => {
          const isSelected = (d.id === selectedBookingDoctorId);
          const initials = (d.name || 'Dr').replace(/^Dr\.?\s*/i, '').substring(0, 2).toUpperCase() || 'DR';
          const cats = (d.categories || []).map(c => `<span class="bg-indigo-50 text-indigo-700 text-[10px] font-bold px-1.5 py-0.5 rounded border border-indigo-100">${c}</span>`).join(' ') || '<span class="text-[10px] text-slate-400">General</span>';
          const isAvail = (d.is_available !== false && d.is_available !== 0);
          const availSlots = d.available_count ?? (d.slots || []).length;
          const totalSlots = d.total_slots ?? (d.slots || []).length;
          const timingText = d.today_timing || (isAvail ? '09:00 AM - 05:00 PM' : 'Day Off');

          const card = document.createElement('div');
          card.id = `book-doc-card-${d.id}`;
          card.className = `w-[260px] sm:w-[280px] shrink-0 snap-start p-3.5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between select-none ${
              isSelected 
                  ? 'border-indigo-600 ring-2 ring-indigo-600 bg-indigo-50/70 shadow-md' 
                  : 'border-slate-200 bg-white hover:border-indigo-300 hover:shadow-sm'
          }`;
          
          card.innerHTML = `
              <div>
                  <div class="flex items-start justify-between gap-2 mb-2.5">
                      <div class="flex items-center gap-2.5 min-w-0">
                          <div class="relative shrink-0">
                              <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 font-extrabold flex items-center justify-center text-xs shadow-inner">
                                  ${initials}
                              </div>
                              <span class="w-2.5 h-2.5 rounded-full ${isAvail ? 'bg-emerald-500' : 'bg-slate-300'} absolute -bottom-0.5 -right-0.5 ring-2 ring-white"></span>
                          </div>
                          <div class="min-w-0">
                              <h4 class="font-extrabold text-slate-900 text-xs truncate" title="${d.name}">${d.name}</h4>
                              <p class="text-[11px] text-slate-500 truncate"><i class="fa-solid fa-phone text-[9px] mr-1 text-slate-400"></i>${d.phone || 'No phone'}</p>
                          </div>
                      </div>
                      <span class="text-[10px] font-black px-1.5 py-0.5 rounded-md ${
                          isSelected ? 'bg-indigo-600 text-white' : 'hidden'
                      }" id="book-doc-check-${d.id}">✓ Selected</span>
                  </div>

                  <div class="mb-2.5 flex flex-wrap gap-1">
                      ${cats}
                  </div>

                  <div class="space-y-1 text-[11px] bg-slate-50/90 rounded-xl p-2 border border-slate-100">
                      <div class="flex items-center justify-between text-slate-600">
                          <span class="font-medium flex items-center gap-1"><i class="fa-regular fa-clock text-slate-400"></i> Hours:</span>
                          <strong class="font-bold ${isAvail ? 'text-slate-800' : 'text-amber-600'}">${timingText}</strong>
                      </div>
                      <div class="flex items-center justify-between text-slate-600">
                          <span class="font-medium flex items-center gap-1"><i class="fa-solid fa-ticket text-slate-400"></i> Free Slots:</span>
                          <strong class="font-bold ${availSlots > 0 ? 'text-emerald-700' : 'text-rose-600'}">${availSlots} / ${totalSlots} available</strong>
                      </div>
                  </div>
              </div>

              <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between">
                  <span class="text-[10px] font-bold ${isAvail ? 'text-emerald-700' : 'text-slate-400'}">
                      <i class="fa-solid fa-circle text-[7px] mr-1"></i>${isAvail ? 'Accepting Patients' : 'Day Off'}
                  </span>
                  <button type="button" class="px-2.5 py-1 rounded-lg text-xs font-bold transition ${
                      isSelected 
                          ? 'bg-indigo-600 text-white shadow-xs' 
                          : 'bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700'
                  }">
                      ${isSelected ? 'Selected' : 'Select'}
                  </button>
              </div>
          `;

          card.onclick = () => selectBookingDoctor(d.id, d.name, `${timingText} • ${availSlots} slots free`);
          slider.appendChild(card);
      });

      // If already a selected doctor in list, make sure it stays active, otherwise default select first available
      if (selectedBookingDoctorId) {
          const found = doctors.find(d => d.id === selectedBookingDoctorId);
          if (found) {
              selectBookingDoctor(found.id, found.name, `${found.today_timing || '09:00 AM - 05:00 PM'} • ${found.available_count ?? 0} slots`);
              return;
          }
      }
      
      if (doctors.length > 0) {
          const first = doctors[0];
          selectBookingDoctor(first.id, first.name, `${first.today_timing || '09:00 AM - 05:00 PM'} • ${first.available_count ?? 0} slots`);
      }
  }

  function selectBookingDoctor(docId, docName, docMeta) {
      selectedBookingDoctorId = docId;
      const input = document.getElementById('book-doctor');
      if (input) input.value = docId;

      // Update cards highlight
      allBookingDoctors.forEach(d => {
          const card = document.getElementById(`book-doc-card-${d.id}`);
          const check = document.getElementById(`book-doc-check-${d.id}`);
          if (card) {
              const isCurr = (d.id === docId);
              card.className = `w-[260px] sm:w-[280px] shrink-0 snap-start p-3.5 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between select-none ${
                  isCurr 
                      ? 'border-indigo-600 ring-2 ring-indigo-600 bg-indigo-50/70 shadow-md' 
                      : 'border-slate-200 bg-white hover:border-indigo-300 hover:shadow-sm'
              }`;
              const btn = card.querySelector('button');
              if (btn) {
                  btn.className = isCurr ? 'px-2.5 py-1 rounded-lg text-xs font-bold transition bg-indigo-600 text-white shadow-xs' : 'px-2.5 py-1 rounded-lg text-xs font-bold transition bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700';
                  btn.textContent = isCurr ? 'Selected' : 'Select';
              }
          }
          if (check) {
              check.classList.toggle('hidden', d.id !== docId);
          }
      });

      // Update selected doctor banner
      const banner = document.getElementById('book-selected-doctor-info');
      const nameEl = document.getElementById('book-selected-doctor-name');
      const metaEl = document.getElementById('book-selected-doctor-meta');
      if (banner && nameEl) {
          if (docId) {
              nameEl.textContent = docName;
              if (metaEl) metaEl.textContent = docMeta || '';
              banner.classList.remove('hidden');
          } else {
              banner.classList.add('hidden');
          }
      }
  }

  function scrollDoctorSlider(sliderId, direction) {
      const el = document.getElementById(sliderId);
      if (el) {
          const scrollAmount = 280 * direction;
          el.scrollBy({ left: scrollAmount, behavior: 'smooth' });
      }
  }

  function openBookingModal(id, name, surname) {
    bookingPatientId = id;
    document.getElementById('book-patient-name').textContent = `${name} ${surname} (${id})`;
    document.getElementById('modal-book').classList.remove('hidden');
    // Load available doctors immediately
    const catVal = document.getElementById('book-category') ? document.getElementById('book-category').value : '';
    fetchCategoryDoctors(catVal);
  }

  function closeBookingModal() {
    document.getElementById('modal-book').classList.add('hidden');
  }

  async function submitBooking(e) {
    e.preventDefault();
    const type = document.querySelector('input[name="book-type"]:checked').value;
    const category_id = document.getElementById('book-category').value;
    const doctor_id = document.getElementById('book-doctor').value;
    const symptoms = document.getElementById('book-symptoms').value.trim();
    
    if (!doctor_id) { 
        showToast('Doctor Required', 'Please select a doctor from the doctor cards.', 'error'); 
        return; 
    }

    try {
        const res = await fetch('api/queue.php?action=book_existing', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ patient_id: bookingPatientId, type, dept: category_id, symptoms, doctor_id })
        });
        const data = await res.json();
        if (data.status === 'success') {
            closeBookingModal();
            document.getElementById('book-symptoms').value = '';
            showToast('Booked', 'Patient added to live queue successfully!');
            if (typeof fetchQueuePipeline === 'function') {
                fetchQueuePipeline(); // update kanban
            }
        } else {
            showToast('Error', data.message, 'error');
        }
    } catch (err) {
        showToast('Error', 'Network error occurred', 'error');
    }
  }
</script>

<!-- BOOKING MODAL (CarePulse Terracotta & Slate) -->
<div id="modal-book" class="hidden fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-[#182026]/75 overflow-y-auto" role="dialog" aria-modal="true">
  <div class="cp-card bg-white rounded-2xl max-w-3xl lg:max-w-4xl w-full p-5 sm:p-7 shadow-2xl relative border border-[#E2D9CC] my-8 max-h-[92vh] overflow-y-auto">
    <button type="button" onclick="closeBookingModal()" class="absolute top-4 right-4 text-[#5C6470] hover:text-[#182026] bg-[#FAF7F2] hover:bg-[#F2ECE1] border border-[#E2D9CC] w-9 h-9 rounded-xl flex items-center justify-center transition cursor-pointer" aria-label="Close booking dialog"><i class="fa-solid fa-xmark text-sm"></i></button>
    
    <div class="flex items-center gap-3.5 mb-5 pb-3 border-b border-[#E2D9CC]">
      <div class="w-11 h-11 rounded-xl bg-[#E7F5F1] border border-[#A7DFD2] text-[#0F6B58] flex items-center justify-center text-xl shrink-0">
        <i class="fa-solid fa-calendar-check"></i>
      </div>
      <div>
        <h3 class="text-lg sm:text-xl font-extrabold text-[#182026]">Book Appointment</h3>
        <p class="text-xs text-[#5C6470] font-medium mt-0.5" id="book-patient-name"></p>
      </div>
    </div>
    
    <form onsubmit="submitBooking(event)" class="space-y-4">
      
      <!-- Priority and Specialty Filter Row -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold text-[#182026] mb-1.5">Consultation Priority *</label>
          <div class="grid grid-cols-2 gap-2.5">
            <label class="border rounded-xl p-2.5 cursor-pointer border-[#E2D9CC] bg-[#FAF7F2] hover:border-[#0F6B58] flex items-center gap-2 transition">
              <input type="radio" name="book-type" value="Regular" checked class="accent-[#0F6B58]">
              <span class="text-xs font-bold text-[#182026]">Regular</span>
            </label>
            <label class="border rounded-xl p-2.5 cursor-pointer border-[#E2D9CC] bg-[#FEE2E2]/45 hover:border-[#C81E1E] flex items-center gap-2 transition">
              <input type="radio" name="book-type" value="Emergency Case" class="accent-[#C81E1E]">
              <span class="text-xs font-bold text-[#C81E1E]">Emergency</span>
            </label>
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-[#182026] mb-1.5">Filter Specialty / Department</label>
          <select id="book-category" onchange="fetchCategoryDoctors(this.value)" class="cp-input !min-h-[40px] !py-2 !text-xs">
            <option value="">All Specialties / Departments</option>
          </select>
        </div>
      </div>

      <!-- Doctor Carousel Slider -->
      <div class="pt-1">
        <div class="flex items-center justify-between mb-2">
          <div>
            <label class="block text-xs font-extrabold uppercase tracking-wider text-[#182026] flex items-center gap-1.5">
              <i class="fa-solid fa-user-doctor text-[#A8432A]"></i> Available Specialist Doctors *
            </label>
            <p class="text-[11px] text-[#5C6470]">Showing doctor specialty, hours, and free slots.</p>
          </div>
          <div class="flex items-center gap-1.5">
            <button type="button" onclick="scrollDoctorSlider('book-doc-slider', -1)" class="w-8 h-8 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] flex items-center justify-center text-xs transition border border-[#E2D9CC] cursor-pointer" title="Previous Doctors">
              <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button type="button" onclick="scrollDoctorSlider('book-doc-slider', 1)" class="w-8 h-8 rounded-xl bg-[#FAF7F2] hover:bg-[#F2ECE1] text-[#182026] flex items-center justify-center text-xs transition border border-[#E2D9CC] cursor-pointer" title="Next Doctors">
              <i class="fa-solid fa-chevron-right"></i>
            </button>
          </div>
        </div>

        <div id="book-doc-slider" class="flex gap-3 overflow-x-auto pb-2 pt-1 scroll-smooth snap-x custom-scrollbar"></div>

        <input type="hidden" id="book-doctor" required>

        <div id="book-selected-doctor-info" class="hidden mt-2 p-3 bg-[#E7F5F1] border border-[#A7DFD2] rounded-xl flex items-center justify-between text-xs">
          <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-[#0F6B58] text-sm"></i>
            <span class="text-[#182026] font-medium">Selected Doctor: <strong id="book-selected-doctor-name" class="text-[#0F6B58] font-extrabold">Dr. Name</strong></span>
          </div>
          <span id="book-selected-doctor-meta" class="text-[#0F6B58] text-[11px] font-bold"></span>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-[#182026] mb-1.5">Reported Symptoms / Complaints *</label>
        <textarea id="book-symptoms" required rows="2" class="cp-input !text-xs" placeholder="Describe current patient symptoms or reason for visit..."></textarea>
      </div>

      <div class="pt-2">
        <button type="submit" class="cp-btn cp-btn-pine w-full !min-h-[44px] text-sm">
          <i class="fa-solid fa-plus-circle"></i> <span>Confirm &amp; Add to Live Queue</span>
        </button>
      </div>
    </form>
  </div>
</div>
