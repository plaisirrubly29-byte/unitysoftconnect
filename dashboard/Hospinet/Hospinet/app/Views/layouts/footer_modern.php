<?php
?>
<footer class="text-center text-white py-4" style="background:linear-gradient(90deg,#066a6a,#0ac2a6);margin-top:40px;">
  <div class="container">
    <p class="mb-1">&copy; <?= date('Y') ?> HospiNet</p>
    <small>Conçu pour les hôpitaux et centres de santé — Accessible et sécurisé</small>
  </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Script personnalisé -->
<script src="<?= htmlspecialchars($basePath ?? '') ?>/assets/js/script.js"></script>

</body>
</html>
