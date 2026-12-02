<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('terapis');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
verify_csrf();
$reservationId = filter_input(INPUT_POST, 'reservasi_id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
if (!in_array($status, ['in_progress','completed'], true)) {
    flash('Status pengerjaan tidak valid.', 'danger');
    redirect('index.php');
}
$stmt = $pdo->prepare('SELECT id FROM terapis WHERE user_id=? AND aktif=1');
$stmt->execute([current_user()['id']]);
$therapistId = $stmt->fetchColumn();
if (!$therapistId) {
    http_response_code(403);
    exit('Akun ini tidak terhubung dengan profil terapis aktif.');
}
$expected = $status === 'in_progress' ? 'confirmed' : 'in_progress';
$update = $pdo->prepare('UPDATE reservasi SET status=? WHERE id=? AND terapis_id=? AND status=?');
$update->execute([$status, $reservationId, $therapistId, $expected]);
flash($update->rowCount() ? 'Status layanan diperbarui.' : 'Reservasi tidak ditemukan atau statusnya tidak dapat diubah.', $update->rowCount() ? 'success' : 'danger');
redirect('index.php');
