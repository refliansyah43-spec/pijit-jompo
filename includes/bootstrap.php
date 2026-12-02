<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');
    }
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function current_user(): ?array
{
    static $resolved = false;
    static $user = null;
    if ($resolved) {
        return $user;
    }
    $resolved = true;
    $sessionUser = $_SESSION['user'] ?? null;
    if (!$sessionUser) {
        return null;
    }
    $statement = $GLOBALS['pdo']->prepare(
        'SELECT u.role,u.aktif,u.session_version,t.id AS therapist_id
         FROM users u LEFT JOIN terapis t ON t.admin_id=u.id
         WHERE u.id=?'
    );
    $statement->execute([$sessionUser['id']]);
    $account = $statement->fetch();
    if (
        !$account
        || !(int)$account['aktif']
        || !isset($sessionUser['session_version'])
        || (int)$sessionUser['session_version'] !== (int)$account['session_version']
        || $sessionUser['role'] !== $account['role']
        || ($sessionUser['role'] === 'admin' && (int)($sessionUser['therapist_id'] ?? 0) !== (int)($account['therapist_id'] ?? 0))
        || ($sessionUser['role'] === 'admin' && empty($account['therapist_id']))
    ) {
        unset($_SESSION['user']);
        return null;
    }
    $user = $sessionUser;
    return $user;
}

function require_role(string $role): void
{
    $user = current_user();
    if (!$user) {
        $directory = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $prefix = in_array($directory, ['admin', 'therapist'], true) ? '../' : '';
        header('Location: ' . $prefix . 'login.php');
        exit;
    }
    $roleMatches = $user['role'] === $role || ($role === 'admin' && $user['role'] === 'admin_pusat');
    if (!$roleMatches) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk membuka halaman ini.');
    }
}

function require_admin_center(): void
{
    $user = current_user();
    if (!$user || $user['role'] !== 'admin_pusat') {
        http_response_code(403);
        exit('Aksi ini hanya tersedia untuk admin pusat.');
    }
}

function assert_admin_center(): void
{
    $user = current_user();
    if (!$user || $user['role'] !== 'admin_pusat') {
        throw new RuntimeException('Aksi ini hanya tersedia untuk admin pusat.');
    }
}

function managed_therapist_id(): ?int
{
    $user = current_user();
    if (!$user || $user['role'] !== 'admin') {
        return null;
    }
    return isset($user['therapist_id']) ? (int)$user['therapist_id'] : null;
}

function admin_can_access_therapist(int $therapistId): bool
{
    $user = current_user();
    return $user && (
        $user['role'] === 'admin_pusat'
        || ($user['role'] === 'admin' && managed_therapist_id() === $therapistId)
    );
}

function assert_admin_therapist_access(int $therapistId): void
{
    if (!admin_can_access_therapist($therapistId)) {
        throw new RuntimeException('Anda tidak memiliki akses ke terapis ini.');
    }
}

function assert_admin_customer_access(PDO $pdo, int $customerId): void
{
    $user = current_user();
    if ($user && $user['role'] === 'admin_pusat') {
        return;
    }
    $therapistId = managed_therapist_id();
    if (!$therapistId) {
        throw new RuntimeException('Akun admin belum ditugaskan ke terapis.');
    }
    $statement = $pdo->prepare('SELECT 1 FROM reservasi WHERE pelanggan_id=? AND terapis_id=? LIMIT 1');
    $statement->execute([$customerId, $therapistId]);
    if (!$statement->fetchColumn()) {
        throw new RuntimeException('Pelanggan ini tidak terkait dengan terapis yang Anda kelola.');
    }
}

function next_admin_username(PDO $pdo): string
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username=?');
    for ($number = 1; $number < 1000000; $number++) {
        $username = 'admin' . $number;
        $statement->execute([$username]);
        if (!(int)$statement->fetchColumn()) {
            return $username;
        }
    }
    throw new RuntimeException('Tidak dapat menentukan username admin berikutnya.');
}

function assert_unique_admin_password(PDO $pdo, string $password): void
{
    $accounts = $pdo->query("SELECT password FROM users WHERE role IN ('admin_pusat','admin')");
    foreach ($accounts as $account) {
        if (password_verify($password, $account['password'])) {
            throw new RuntimeException('Setiap akun admin harus memakai kata sandi yang berbeda.');
        }
    }
}

function is_four_digit_pin(string $password): bool
{
    return preg_match('/\A[0-9]{4}\z/', $password) === 1;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function log_admin(PDO $pdo, string $activity, ?string $detail = null): void
{
    $user = current_user();
    $statement = $pdo->prepare('INSERT INTO aktivitas_admin (admin_id, aktivitas, detail) VALUES (?, ?, ?)');
    $statement->execute([$user['id'] ?? null, $activity, $detail]);
}

function format_money(?string $amount): string
{
    return $amount === null ? 'Belum ditetapkan' : 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function active_reservation_statuses(): array
{
    return ['pending', 'confirmed', 'in_progress'];
}
