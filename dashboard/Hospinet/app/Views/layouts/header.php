<?php
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <!-- Debug: basePath = <?= htmlspecialchars($basePath ?? 'NOT SET') ?> -->
  <title><?= htmlspecialchars($pageTitle ?? 'HospiNet') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= htmlspecialchars($basePath ?? '') ?>/assets/css/style.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($basePath ?? '') ?>/assets/css/footer_header.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($basePath ?? '') ?>/assets/css/dashboard.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($basePath ?? '') ?>/assets/css/forms.css?v=<?= time() ?>">
  <?php if (!empty($additionalCss)): ?>
    <?php foreach ($additionalCss as $css): ?>
      <link rel="stylesheet" href="<?= htmlspecialchars($basePath ?? '') ?><?= htmlspecialchars($css) ?>?v=<?= time() ?>">
    <?php endforeach; ?>
  <?php endif; ?>

</head>
<body>
    <!-- ========== HEADER ========== -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid" style="max-width: 1200px; margin: 0 auto;">
            <a class="navbar-brand" href="<?= htmlspecialchars($basePath ?? '/') ?>">
                <i class="fas fa-hospital"></i>
                <span>HospiNet</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($basePath ?? '/') ?>">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                    </li>
                    <?php if (isset($_SESSION['user'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/profile') ?>">
                            <i class="fas fa-user-circle"></i> Mon profil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/notifications') ?>">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/contact') ?>">
                            <i class="fas fa-headset"></i> Contact
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/logout') ?>">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/login') ?>">
                            <i class="fas fa-sign-in-alt"></i> Connexion
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars(($basePath ?? '/') . '/register') ?>">
                            <i class="fas fa-user-plus"></i> S'inscrire
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
