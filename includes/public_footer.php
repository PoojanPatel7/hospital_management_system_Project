  </main>

  <footer class="border-t border-[#E2D9CC] bg-white mt-auto">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[#4B5563]">
      <div class="flex items-center gap-3">
        <span class="font-extrabold text-[#182026]"><?php echo htmlspecialchars(CP_HOSPITAL_FULL_NAME); ?></span>
        <span class="text-[#CBBFA9]">|</span>
        <span class="cp-num"><?php echo htmlspecialchars(CP_EMERGENCY_HOURS); ?></span>
      </div>
      <div class="flex flex-wrap items-center justify-center sm:justify-end gap-x-3 gap-y-1 font-semibold">
        <a href="patient_book.php" class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2 hover:text-[#A8432A] transition">Book Appointment</a>
        <a href="about.php" class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2 hover:text-[#A8432A] transition">About Hospital</a>
        <a href="tel:<?php echo htmlspecialchars(CP_HELPLINE_TEL); ?>" class="min-h-[44px] sm:min-h-0 inline-flex items-center px-2 cp-num hover:text-[#0F6B58] transition">Helpline: <?php echo htmlspecialchars(CP_HELPLINE_DISPLAY); ?></a>
      </div>
    </div>
  </footer>

  <script src="assets/js/carepulse-motion.js"></script>
  <?php include_once __DIR__ . '/pwa_ui.php'; ?>
</body>
</html>
