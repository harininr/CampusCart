<?php
/**
 * CampusCart – footer.php
 * Closes body, loads JS scripts
 * Params: $extraJS (array of JS filenames)
 */
?>
  <!-- Main JS -->
  <script src="<?= APP_URL ?>/assets/js/main.js"></script>

  <?php if (!empty($extraJS)): ?>
    <?php foreach ($extraJS as $js): ?>
      <script src="<?= APP_URL . '/assets/js/' . e($js) ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Inline page scripts -->
  <?php if (!empty($inlineScript)): ?>
    <script><?= $inlineScript ?></script>
  <?php endif; ?>

  <!-- Sidebar toggle for mobile -->
  <style>
    @media (max-width: 1024px) {
      .navbar-mobile-toggle { display: block !important; }
    }
  </style>
</body>
</html>
