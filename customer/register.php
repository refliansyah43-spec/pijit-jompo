<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_user()) redirect('../index.php');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['nama'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $phone = trim($_POST['telepon'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || strlen($name) > 120) $errors[] = 'Nama wajib diisi (maksimal 120 karakter).';
    if (!$email) $errors[] = 'Email tidak valid.';
    if (strlen($phone) > 30) $errors[] = 'Nomor telepon terlalu panjang.';
    if (strlen($password) < 10) $errors[] = 'Kata sandi minimal 10 karakter.';
    if (!$errors) {
        try {
            $statement = $pdo->prepare("INSERT INTO users (nama,email,password,telepon,role) VALUES (?,?,?,?,'pelanggan')");
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null]);
            flash('Pendaftaran pelanggan berhasil. Silakan masuk.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') $errors[] = 'Email sudah terdaftar.';
            else throw $exception;
        }
    }
}
$pageTitle = 'Daftar sebagai Pelanggan';
$assetPrefix = '../';
$pagePrefix = '../';
$homeUrl = '../index.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container"><div class="auth-wrap"><div class="eyebrow">Pendaftaran pelanggan</div><h1 class="h2 mt-2 mb-2">Buat akun pelanggan</h1><p class="muted mb-4">Form ini membuat akun pelanggan. Akun admin dan terapis dibuat terpisah.</p><?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="surface-card card-body"><?= csrf_field() ?><input type="hidden" name="role" value="pelanggan"><label class="form-label">Daftar sebagai</label><select class="form-select mb-3" disabled aria-label="Jenis akun"><option selected>Pelanggan</option></select><label class="form-label">Nama lengkap</label><input class="form-control mb-3" name="nama" maxlength="120" required value="<?= e($_POST['nama'] ?? '') ?>"><label class="form-label">Email</label><input class="form-control mb-3" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>"><label class="form-label">Nomor telepon</label><input class="form-control mb-3" name="telepon" maxlength="30"><label class="form-label">Kata sandi (minimal 10 karakter)</label><input class="form-control mb-4" type="password" name="password" minlength="10" required><button class="btn btn-primary w-100">Daftar sebagai pelanggan</button><a class="d-block text-center mt-3" href="../register.php">Pilih jenis akses lain</a></form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
