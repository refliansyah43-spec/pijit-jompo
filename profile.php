<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('pelanggan');
$user = current_user();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['nama'] ?? '');
    $phone = trim($_POST['telepon'] ?? '');
    if ($name === '' || strlen($name) > 120) $errors[] = 'Nama wajib diisi (maksimal 120 karakter).';
    if (strlen($phone) > 30) $errors[] = 'Nomor telepon terlalu panjang.';
    if (!$errors) {
        $statement = $pdo->prepare('UPDATE users SET nama=?,telepon=? WHERE id=? AND role=\'pelanggan\'');
        $statement->execute([$name, $phone ?: null, $user['id']]);
        $_SESSION['user']['nama'] = $name;
        flash('Profil berhasil diperbarui.');
        redirect('profile.php');
    }
}
$statement = $pdo->prepare('SELECT nama,email,telepon FROM users WHERE id=?');
$statement->execute([$user['id']]);
$profile = $statement->fetch();
$pageTitle = 'Profil';
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space"><div class="eyebrow">Profil pelanggan</div><h1 class="h2 mt-2 mb-4">Informasi akun</h1><div class="col-lg-7"><?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?><form method="post" class="surface-card card-body"><?= csrf_field() ?><label class="form-label">Nama</label><input class="form-control mb-3" name="nama" maxlength="120" required value="<?= e($_POST['nama'] ?? $profile['nama']) ?>"><label class="form-label">Email (tidak dapat diubah)</label><input class="form-control mb-3" disabled value="<?= e($profile['email']) ?>"><label class="form-label">Nomor telepon</label><input class="form-control mb-4" name="telepon" maxlength="30" value="<?= e($_POST['telepon'] ?? $profile['telepon']) ?>"><button class="btn btn-primary">Simpan perubahan</button></form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
