<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Perawatan yang memberi ruang untuk pulih';
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space">
  <section class="hero">
    <div class="eyebrow mb-3">Pijit Jompo · Reservasi perawatan</div>
    <h1>Luangkan waktu untuk merasa lebih baik.</h1>
    <p class="lead muted mt-4 mb-4" style="max-width:620px">Jelajahi pilihan pijat, tentukan jadwal yang tersedia, lalu kirim permintaan reservasi untuk ditinjau admin.</p>
    <a class="btn btn-primary btn-lg" href="services.php">Jelajahi layanan</a>
    <?php if (current_user() && current_user()['role'] === 'pelanggan'): ?> <a class="btn btn-outline-dark btn-lg ms-sm-2 mt-2 mt-sm-0" href="reserve.php">Buat reservasi</a><?php endif; ?>
  </section>
  <section class="section-space pb-0">
    <div class="row align-items-end mb-4"><div class="col"><div class="eyebrow">Pilihan perawatan</div><h2 class="h2 mt-2">Tiga cara untuk beristirahat</h2></div><div class="col-auto"><a href="services.php" class="link-success">Lihat semua</a></div></div>
    <div class="row g-3">
      <?php foreach ($pdo->query('SELECT * FROM layanan WHERE aktif = 1 ORDER BY id') as $service): ?>
      <div class="col-md-4"><div class="surface-card"><div class="card-body"><div class="icon-tile mb-3"><?= e(mb_substr($service['nama'], 0, 1)) ?></div><h3 class="h5"><?= e($service['nama']) ?></h3><p class="muted"><?= e($service['deskripsi'] ?: 'Informasi layanan tersedia saat admin mengaturnya.') ?></p><div class="small"><?= e(format_money($service['harga'])) ?> · <?= $service['durasi_menit'] ? e((string) $service['durasi_menit']) . ' menit' : 'Durasi belum ditetapkan' ?></div></div></div></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="section-space pb-0"><div class="row g-4 align-items-center"><div class="col-lg-7"><div class="eyebrow">Reservasi dengan jelas</div><h2 class="h2 mt-2">Anda memilih jadwal. Admin mengonfirmasi.</h2><p class="muted">Permintaan berstatus pending sampai ditinjau. Pilihan jam dan terapis mengikuti jadwal yang dimasukkan admin, agar tidak menjanjikan slot yang belum tersedia.</p></div><div class="col-lg-5"><div class="surface-card card-body"><div class="fw-semibold mb-2">Informasi usaha</div><p class="muted mb-0">Alamat, jam operasional, harga, dan durasi belum dicantumkan karena belum diberikan. Admin dapat mengatur harga dan durasi layanan melalui dashboard.</p></div></div></div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
