<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminExists = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin_pusat'")->fetchColumn() > 0;
if ($adminExists) {
    http_response_code(403);
    exit('Admin sudah tersedia. Halaman setup dinonaktifkan.');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || strlen($name) > 120) $errors[] = 'Nama wajib diisi (maksimal 120 karakter).';
    if (strlen($password) < 12) $errors[] = 'Kata sandi admin minimal 12 karakter.';
    if (!$errors) {
        try {
            assert_unique_admin_password($pdo, $password);
            $stmt = $pdo->prepare("INSERT INTO users (nama,username,password,role) VALUES (?, 'adminpusat', ?, 'admin_pusat')");
            $stmt->execute([$name, password_hash($password, PASSWORD_DEFAULT)]);
            flash('Akun admin pusat berhasil dibuat. Silakan masuk dengan username adminpusat.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') $errors[] = 'Username adminpusat sudah digunakan.';
            else throw $exception;
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }
}
$pageTitle = 'Buat Admin Pertama';
require __DIR__ . '/includes/header.php';
?>
<div class="container"><div class="auth-wrap">
  <div class="mb-4"><div class="eyebrow">Penyiapan awal</div><h1 class="h2 mt-2">Buat admin pusat</h1><p class="muted">Halaman ini hanya aktif sebelum admin pusat pertama dibuat. Pilih kata sandi pribadi yang kuat dan jangan gunakan kata sandi bersama.</p></div>
  <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
  <form method="post" class="surface-card card-body"><?= csrf_field() ?>
    <label class="form-label">Nama</label><input class="form-control mb-3" name="nama" maxlength="120" required>
    <label class="form-label">Username</label><input class="form-control mb-3" value="adminpusat" disabled>
    <label class="form-label">Kata sandi unik (minimal 12 karakter)</label><input class="form-control mb-4" type="password" name="password" minlength="12" required>
    <button class="btn btn-primary w-100">Buat admin pusat</button>
  </form>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
