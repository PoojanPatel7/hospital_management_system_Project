    </main>
  </div> <!-- End Main Content Wrapper -->

  <script>
    function updateLiveClock() {
      const clockEl = document.getElementById('clock');
      if (clockEl) {
        const d = new Date();
        clockEl.textContent = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      }
    }
    updateLiveClock();
    setInterval(updateLiveClock, 1000);
  </script>
  <script src="assets/js/carepulse-motion.js"></script>
  <?php include_once __DIR__ . '/pwa_ui.php'; ?>
</body>
</html>
