
  <!-- Bootstrap 5 JS -->
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmLNDHnFKPNXNHQlz4VGo7eKCup"
    crossorigin="anonymous"></script>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

  <!-- Custom JS -->
  <script src="<?= ASSETS_URL ?>/js/main.js"></script>
  <?= $extraJs ?? '' ?>

  <!-- Toast container -->
  <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:9999"></div>

  <!-- Flash message → Toast (auto-trigger if set) -->
  <?php $flash = get_flash(); if (!empty($flash)): ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      showToast(<?= json_encode($flash['message']) ?>, <?= json_encode($flash['type']) ?>);
    });
  </script>
  <?php endif; ?>
</body>
</html>
