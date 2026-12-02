<?php
$pageTitle = $pageTitle ?? 'Pijit Jompo';
$user = current_user();
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Pijit Jompo</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e($assetPrefix ?? '') ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= e($homeUrl ?? 'index.php') ?>">Pijit Jompo<span class="brand-dot">.</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="<?= e($homeUrl ?? 'index.php') ?>">Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>about.php">Tentang</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>services.php">Layanan</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>therapists.php">Terapis</a></li>
        <?php if ($user && $user['role'] === 'pelanggan'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>history.php">Reservasi saya</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>profile.php">Profil</a></li>
        <?php endif; ?>
        <?php if (!$user): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>login.php">Masuk</a></li>
          <li class="nav-item"><a class="btn btn-primary px-3" href="<?= e($pagePrefix ?? '') ?>register.php">Daftar</a></li>
        <?php else: ?>
          <?php if (in_array($user['role'], ['admin','admin_pusat'], true)): ?><li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>admin/index.php">Dashboard</a></li><?php endif; ?>
          <?php if ($user['role'] === 'terapis'): ?><li class="nav-item"><a class="nav-link" href="<?= e($pagePrefix ?? '') ?>therapist/index.php">Jadwal saya</a></li><?php endif; ?>
          <li class="nav-item"><form method="post" action="<?= e($pagePrefix ?? '') ?>logout.php" class="d-inline"><?= csrf_field() ?><button class="btn btn-outline-secondary btn-sm">Keluar</button></form></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main>
<?php if ($flashMessage): ?>
  <div class="container mt-3"><div class="alert alert-<?= e($flashMessage['type']) ?> alert-dismissible fade show" role="alert"><?= e($flashMessage['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div></div>
<?php endif; ?>
