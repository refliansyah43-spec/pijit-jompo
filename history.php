<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('pelanggan');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_input(INPUT_POST, 'reservasi_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    if ($action === 'cancel') {
        $stmt = $pdo->prepare("UPDATE reservasi SET status='cancelled' WHERE id=? AND pelanggan_id=? AND status='pending'");
        $stmt->execute([$id, current_user()['id']]);
        flash($stmt->rowCount() ? 'Reservasi pending berhasil dibatalkan.' : 'Reservasi tidak dapat dibatalkan. Hanya permintaan pending yang dapat dibatalkan.', $stmt->rowCount() ? 'success' : 'danger');
    } elseif ($action === 'payment_request') {
        $method = $_POST['metode'] ?? '';
        $reference = trim($_POST['referensi_transfer'] ?? '');
        if (!in_array($method, ['tunai','transfer_bank'], true)) {
            flash('Metode pembayaran tidak valid.', 'danger');
            redirect('history.php');
        }
        if (($method === 'transfer_bank' && $reference === '') || strlen($reference) > 255) {
            flash('Isi referensi transfer (maksimal 255 karakter) untuk pembayaran transfer.', 'danger');
            redirect('history.php');
        }
        $pdo->beginTransaction();
        $reservationStmt = $pdo->prepare("SELECT id,harga FROM reservasi WHERE id=? AND pelanggan_id=? AND status='completed' FOR UPDATE");
        $reservationStmt->execute([$id, current_user()['id']]);
        $reservation = $reservationStmt->fetch();
        if (!$reservation) {
            $pdo->rollBack();
            flash('Pembayaran hanya dapat dipilih untuk layanan yang sudah selesai.', 'danger');
            redirect('history.php');
        }
        $paymentStmt = $pdo->prepare('SELECT id,status FROM pembayaran WHERE reservasi_id=? FOR UPDATE');
        $paymentStmt->execute([$id]);
        $payment = $paymentStmt->fetch();
        if ($payment && $payment['status'] === 'lunas') {
            $pdo->rollBack();
            flash('Pembayaran ini sudah lunas.', 'danger');
            redirect('history.php');
        }
        if ($payment) {
            $pdo->prepare("UPDATE pembayaran SET metode=?,referensi_transfer=?,jumlah=? WHERE id=?")->execute([$method, $method === 'transfer_bank' ? $reference : null, $reservation['harga'], $payment['id']]);
        } else {
            $pdo->prepare("INSERT INTO pembayaran (reservasi_id,jumlah,metode,status,referensi_transfer) VALUES (?,?,?,'belum_bayar',?)")->execute([$id, $reservation['harga'], $method, $method === 'transfer_bank' ? $reference : null]);
        }
        $pdo->commit();
        flash('Pilihan pembayaran tersimpan. Pembayaran transfer menunggu verifikasi admin.');
    } else {
        flash('Tindakan tidak dikenali.', 'danger');
    }
    redirect('history.php');
}
$stmt = $pdo->prepare('SELECT r.*,l.nama AS layanan_nama,t.nama AS terapis_nama,p.id AS pembayaran_id,p.status AS pembayaran_status,p.metode AS pembayaran_metode,p.referensi_transfer FROM reservasi r JOIN layanan l ON l.id=r.layanan_id JOIN terapis t ON t.id=r.terapis_id LEFT JOIN pembayaran p ON p.reservasi_id=r.id WHERE r.pelanggan_id=? ORDER BY r.mulai DESC');
$stmt->execute([current_user()['id']]);
$reservations = $stmt->fetchAll();
$pageTitle = 'Riwayat Reservasi';
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space"><div class="d-flex flex-column flex-sm-row justify-content-between gap-3 mb-4"><div><div class="eyebrow">Akun pelanggan</div><h1 class="h2 mt-2">Riwayat reservasi</h1></div><a class="btn btn-primary align-self-sm-center" href="reserve.php">Buat reservasi</a></div>
<?php if (!$reservations): ?><div class="empty-state">Belum ada reservasi. <a href="reserve.php">Buat reservasi pertama</a>.</div><?php else: ?><div class="table-responsive surface-card p-3"><table class="table mb-0"><thead><tr><th>Layanan & terapis</th><th>Waktu</th><th>Jenis</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr></thead><tbody><?php foreach ($reservations as $row): ?><tr><td><strong><?= e($row['layanan_nama']) ?></strong><br><span class="small muted"><?= e($row['terapis_nama']) ?></span></td><td><?= e(date('d M Y H:i', strtotime($row['mulai']))) ?><br><span class="small muted">s.d. <?= e(date('H:i', strtotime($row['selesai']))) ?></span></td><td><?= $row['jenis_layanan'] === 'panggilan' ? 'Panggilan' : 'Di tempat' ?></td><td><span class="status-pill"><?= e($row['status']) ?></span></td><td><?= e($row['pembayaran_status'] ?? 'Belum dibuat') ?><?php if ($row['pembayaran_metode']): ?><br><span class="small muted"><?= e($row['pembayaran_metode']) ?></span><?php endif; ?><?php if ($row['status']==='completed' && $row['pembayaran_status']!=='lunas'): ?><form method="post" class="mt-2"><?=csrf_field()?><input type="hidden" name="action" value="payment_request"><input type="hidden" name="reservasi_id" value="<?=(int)$row['id']?>"><select class="form-select form-select-sm mb-1" name="metode" required><option value="tunai" <?=$row['pembayaran_metode']==='tunai'?'selected':''?>>Tunai</option><option value="transfer_bank" <?=$row['pembayaran_metode']==='transfer_bank'?'selected':''?>>Transfer bank</option></select><input class="form-control form-control-sm mb-1" name="referensi_transfer" maxlength="255" placeholder="Referensi transfer (wajib untuk transfer)" value="<?=e($row['referensi_transfer'])?>"><button class="btn btn-sm btn-outline-primary">Pilih metode</button></form><?php endif; ?></td><td><?php if ($row['status'] === 'pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="reservasi_id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Batalkan permintaan reservasi ini?">Batalkan</button></form><?php else: ?><span class="small muted">—</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
