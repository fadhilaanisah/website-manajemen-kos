<?php /* includes/footer.php */ ?>
  <!-- FOOTER -->
  <footer class="app-footer" style="padding:16px 24px;border-top:1px solid var(--border);background:var(--white)">
    <div style="display:flex;align-items:center;justify-content:space-between">
      <span style="font-size:12px;color:var(--text-muted)">
        &copy; <?= date('Y') ?> Comfy Kos — Sistem Pengelolaan Kos
      </span>
      <span style="font-size:12px;color:var(--text-hint)">
        Versi 1.0
      </span>
    </div>
  </footer>

  <!-- JS -->
  <script src="<?= $js_path ?? '../../' ?>assets/js/main.js"></script>
</body>
</html>
