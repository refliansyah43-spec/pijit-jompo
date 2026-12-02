<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Daftar Terapis';
$therapists = $pdo->query('SELECT id,nama,data_dummy FROM terapis WHERE aktif=1 ORDER BY id')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space"><div class="eyebrow">Tim terapis</div><h1 class="display-5 dashboard-title mt-2">Kenali terapis yang tersedia.</h1><p class="muted mb-4">Slot ketersediaan mengikuti jadwal yang dipasang admin.</p><div class="row g-3"><?php foreach ($therapists as $therapist): ?><div class="col-sm-6 col-lg-4"><div class="surface-card card-body"><div class="icon-tile mb-3"><?= e(mb_substr($therapist['nama'], 0, 1)) ?></div><h2 class="h5"><?= e($therapist['nama']) ?></h2><?php if ($therapist['data_dummy']): ?><span class="badge text-bg-warning">Data dummy — perlu diganti admin</span><?php endif; ?></div></div><?php endforeach; ?></div><?php if (!$therapists): ?><div class="empty-state">Belum ada terapis yang aktif.</div><?php endif; ?></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
