<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    $role = current_user()['role'];
    redirect(in_array($role, ['admin','admin_pusat'], true) ? 'admin/index.php' : ($role === 'terapis' ? 'therapist/index.php' : 'index.php'));
}
$pageTitle = 'Pilih Halaman Masuk';
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space">
  <div class="text-center mb-5"><div class="eyebrow">Akses akun</div><h1 class="display-6 dashboard-title mt-2">Masuk sebagai siapa?</h1><p class="muted">Pilih halaman masuk sesuai jenis akun Anda.</p></div>
  <div class="row g-3 justify-content-center">
    <div class="col-md-4"><div class="surface-card card-body"><div class="icon-tile mb-3">P</div><h2 class="h4">Pelanggan</h2><p class="muted">Kelola profil, buat reservasi, dan lihat riwayat layanan.</p><a class="btn btn-primary" href="customer/login.php">Masuk sebagai pelanggan</a><a class="d-block mt-3" href="customer/register.php">Belum punya akun? Daftar</a></div></div>
    <div class="col-md-4"><div class="surface-card card-body"><div class="icon-tile mb-3">T</div><h2 class="h4">Terapis</h2><p class="muted">Lihat jadwal pribadi dan perbarui status tugas layanan.</p><a class="btn btn-outline-primary" href="therapist/login.php">Masuk sebagai terapis</a><p class="small muted mt-3 mb-0">Akun terapis dibuat oleh admin.</p></div></div>
    <div class="col-md-4"><div class="surface-card card-body"><div class="icon-tile mb-3">A</div><h2 class="h4">Admin</h2><p class="muted">Kelola layanan, jadwal, reservasi, pelanggan, dan pembayaran.</p><a class="btn btn-outline-primary" href="admin/login.php">Masuk sebagai admin</a><p class="small muted mt-3 mb-0">Admin pertama? <a href="setup.php">Buat akun admin</a>.</p></div></div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
