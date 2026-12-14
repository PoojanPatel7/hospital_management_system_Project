<!-- LOGOUT CONFIRMATION MODAL (Bhooma Terracotta & Slate) -->
<div id="modal-logout-confirm" class="hidden fixed inset-0 z-[250] flex items-center justify-center p-4 bg-[#182026]/65 transition-opacity duration-200 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
  <div class="bg-white rounded-2xl max-w-sm w-full p-6 sm:p-7 shadow-2xl border border-[#E2D9CC] relative text-center flex flex-col items-center my-auto">
    <div class="w-full flex justify-center pt-1 mb-4">
      <img src="images/logout_graphic.png" alt="Logout" class="w-40 sm:w-44 h-auto object-contain pointer-events-none select-none">
    </div>

    <h3 id="logout-modal-title" class="text-2xl font-extrabold text-[#182026] tracking-tight mb-2">Sign Out?</h3>

    <p class="text-xs sm:text-sm text-[#4B5563] leading-relaxed mb-6 px-1">
      End your active session at <?php echo htmlspecialchars($hospital_name ?? 'Bhooma Medicare Hospital'); ?>? You will need to sign back in to access clinical tools.
    </p>

    <div class="w-full space-y-2.5">
      <button type="button" id="btn-confirm-logout" onclick="executeLogout()" class="cp-btn cp-btn-danger w-full !rounded-xl !py-3">
        <span>Yes, Sign Out</span>
      </button>

      <button type="button" onclick="closeLogoutModal()" class="cp-btn cp-btn-secondary w-full !rounded-xl !py-3">
        <span>Stay Signed In</span>
      </button>
    </div>
  </div>
</div>

<script>
  function openLogoutModal() {
    const modal = document.getElementById('modal-logout-confirm');
    if (modal) {
      modal.classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
    }
  }

  function closeLogoutModal() {
    const modal = document.getElementById('modal-logout-confirm');
    if (modal) {
      modal.classList.add('hidden');
      document.body.classList.remove('overflow-hidden');
    }
  }

  async function executeLogout() {
    const btn = document.getElementById('btn-confirm-logout');
    if (btn) {
      btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Signing out...';
      btn.disabled = true;
    }
    try {
      await fetch('api/auth.php?action=logout');
      window.location.href = 'login.php';
    } catch (e) {
      window.location.href = 'login.php';
    }
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeLogoutModal();
  });

  document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('modal-logout-confirm');
    if (modal) {
      modal.addEventListener('click', function(e) {
        if (e.target === modal) closeLogoutModal();
      });
    }
  });
</script>
