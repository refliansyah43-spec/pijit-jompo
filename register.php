<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');
$pageTitle = 'Pilih Jenis Pendaftaran';
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space">
  <div class="text-center mb-4"><div class="eyebrow">Pendaftaran pelanggan</div><h1 class="display-6 dashboard-title mt-2">Buat akun untuk mulai reservasi.</h1><p class="muted">Pendaftaran mandiri hanya tersedia untuk pelanggan. Akun admin dan terapis dikelola melalui sistem.</p></div>
  <div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="surface-card card-body text-center"><div class="icon-tile mb-3 mx-auto">P</div><h2 class="h4">Daftar sebagai pelanggan</h2><p class="muted">Buat akun untuk memilih layanan, terapis, dan jadwal reservasi.</p><a class="btn btn-primary" href="customer/register.php">Lanjut daftar pelanggan</a><a class="d-block mt-3" href="customer/login.php">Sudah punya akun? Masuk</a></div></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
