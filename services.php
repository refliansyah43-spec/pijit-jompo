<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Daftar Layanan';
$services = $pdo->query('SELECT * FROM layanan WHERE aktif = 1 ORDER BY id')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space"><div class="eyebrow">Daftar layanan</div><h1 class="display-5 dashboard-title mt-2 mb-4">Pilih perawatan yang sesuai.</h1><div class="row g-3">
<?php foreach ($services as $service): ?><div class="col-md-6 col-lg-4"><article class="surface-card"><div class="card-body"><div class="icon-tile mb-3"><?= e(mb_substr($service['nama'], 0, 1)) ?></div><h2 class="h4"><?= e($service['nama']) ?></h2><p class="muted"><?= e($service['deskripsi'] ?: 'Deskripsi layanan belum ditambahkan.') ?></p><div class="d-flex justify-content-between border-top pt-3"><span><?= e(format_money($service['harga'])) ?></span><span><?= $service['durasi_menit'] ? e((string)$service['durasi_menit']) . ' menit' : 'Durasi belum ditetapkan' ?></span></div></div></article></div><?php endforeach; ?>
</div><?php if (!$services): ?><div class="empty-state">Belum ada layanan aktif.</div><?php endif; ?></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
