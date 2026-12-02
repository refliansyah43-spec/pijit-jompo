<?php
if (current_user()) {
    $currentRole = current_user()['role'];
    $currentDestination = in_array($currentRole, ['admin', 'admin_pusat'], true)
        ? $pagePrefix . 'admin/index.php'
        : ($currentRole === 'terapis' ? $pagePrefix . 'therapist/index.php' : $homeUrl);
    redirect($currentDestination);
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $loginRoles = $loginRoles ?? [$loginRole];
    $identifierField = $loginIdentifierField ?? 'email';
    $identifier = trim($_POST[$identifierField] ?? '');
    $password = $_POST['password'] ?? '';
    $rolePlaceholders = implode(',', array_fill(0, count($loginRoles), '?'));
    $statement = $pdo->prepare(
        'SELECT u.id,u.nama,u.email,u.username,u.password,u.role,u.aktif,u.session_version,
                u.login_locked_until,(u.login_locked_until IS NOT NULL AND u.login_locked_until > NOW()) AS login_is_locked,
                t.id AS therapist_id
         FROM users u LEFT JOIN terapis t ON t.admin_id=u.id
         WHERE u.' . $identifierField . '=? AND u.role IN (' . $rolePlaceholders . ') LIMIT 1'
    );
    $statement->execute(array_merge([$identifier], $loginRoles));
    $account = $statement->fetch();
    if ($account && $account['aktif'] && (int)$account['login_is_locked']) {
        $error = 'Terlalu banyak percobaan login gagal. Akun dikunci selama 15 menit.';
    } elseif ($account && $account['aktif'] && password_verify($password, $account['password'])) {
        $pdo->prepare('UPDATE users SET failed_login_attempts=0,login_locked_until=NULL WHERE id=?')
            ->execute([$account['id']]);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$account['id'],
            'nama' => $account['nama'],
            'email' => $account['email'],
            'username' => $account['username'],
            'role' => $account['role'],
            'session_version' => (int)$account['session_version'],
            'therapist_id' => $account['therapist_id'] ? (int)$account['therapist_id'] : null,
        ];
        if (password_needs_rehash($account['password'], PASSWORD_DEFAULT)) {
            $update = $pdo->prepare('UPDATE users SET password=? WHERE id=?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), $account['id']]);
        }
        redirect($dashboardUrl);
    } else {
        if ($account && $account['aktif'] && in_array($account['role'], ['admin','terapis'], true)) {
            $failedLogin = $pdo->prepare(
                'UPDATE users
                 SET failed_login_attempts=CASE
                       WHEN login_locked_until IS NOT NULL AND login_locked_until<=NOW() THEN 1
                       ELSE failed_login_attempts+1
                     END,
                     login_locked_until=CASE
                       WHEN login_locked_until IS NOT NULL AND login_locked_until<=NOW() THEN NULL
                       WHEN failed_login_attempts>=5 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                       ELSE NULL
                     END
                 WHERE id=? AND aktif=1 AND (login_locked_until IS NULL OR login_locked_until<=NOW())'
            );
            $failedLogin->execute([$account['id']]);
            $lockCheck = $pdo->prepare('SELECT login_locked_until>NOW() FROM users WHERE id=?');
            $lockCheck->execute([$account['id']]);
            if ((int)$lockCheck->fetchColumn()) {
                $error = 'Terlalu banyak percobaan login gagal. Akun dikunci selama 15 menit.';
            }
        }
        if (!$error) {
            $error = ($loginIdentifierLabel ?? 'Email') . ' atau kata sandi tidak sesuai untuk akun ' . strtolower($loginRoleLabel) . ', atau akun tidak aktif.';
        }
    }
}
$pageTitle = 'Masuk ' . $loginRoleLabel;
require __DIR__ . '/header.php';
?>
<div class="container"><div class="auth-wrap"><div class="eyebrow">Akses <?= e(strtolower($loginRoleLabel)) ?></div><h1 class="h2 mt-2 mb-4">Masuk sebagai <?= e(strtolower($loginRoleLabel)) ?></h1><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><form method="post" class="surface-card card-body"><?= csrf_field() ?><label class="form-label"><?= e($loginIdentifierLabel ?? 'Email') ?></label><input class="form-control mb-3" name="<?= e($loginIdentifierField ?? 'email') ?>" type="<?= e($loginIdentifierType ?? 'email') ?>" autocomplete="username" required><label class="form-label">Kata sandi</label><input class="form-control mb-4" name="password" type="password" autocomplete="current-password" required><button class="btn btn-primary w-100">Masuk sebagai <?= e(strtolower($loginRoleLabel)) ?></button>
<?php if ($loginRole === 'pelanggan'): ?><p class="muted small mt-3 mb-0">Belum punya akun? <a href="<?= e($registerUrl) ?>">Daftar sebagai pelanggan</a>.</p><?php elseif ($loginRole === 'admin' && !$adminExists): ?><p class="muted small mt-3 mb-0">Admin belum tersedia? <a href="../setup.php">Buat akun admin pertama</a>.</p><?php else: ?><p class="muted small mt-3 mb-0"><a href="../login.php">Pilih jenis akses lain</a>.</p><?php endif; ?></form></div></div>
<?php require __DIR__ . '/footer.php'; ?>
