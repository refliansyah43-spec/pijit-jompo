<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('pelanggan');

$services = $pdo->query('SELECT id,nama,harga,durasi_menit FROM layanan WHERE aktif=1 AND harga IS NOT NULL AND durasi_menit IS NOT NULL ORDER BY nama')->fetchAll();
$scheduleWindows = $pdo->query(
    'SELECT j.id,j.terapis_id,j.mulai,j.selesai,j.jenis_layanan,t.nama AS terapis_nama
     FROM jadwal j JOIN terapis t ON t.id=j.terapis_id
     WHERE j.aktif=1 AND j.selesai>NOW() AND t.aktif=1
     ORDER BY j.mulai,t.nama'
)->fetchAll();
$activeReservations = $pdo->query(
    "SELECT terapis_id,mulai,selesai FROM reservasi
     WHERE status IN ('pending','confirmed','in_progress') AND selesai>NOW()
     ORDER BY mulai"
)->fetchAll();
$availabilityOptions = [];
$now = new DateTimeImmutable($pdo->query('SELECT NOW()')->fetchColumn());
foreach ($services as $service) {
    $duration = (int)$service['durasi_menit'];
    foreach ($scheduleWindows as $window) {
        $allowedModes = $window['jenis_layanan'] === 'keduanya'
            ? ['di_tempat','panggilan']
            : [$window['jenis_layanan']];
        foreach ($allowedModes as $mode) {
            $start = new DateTimeImmutable($window['mulai']);
            $windowEnd = new DateTimeImmutable($window['selesai']);
            while ($start <= $now) {
                $start = $start->modify('+60 minutes');
            }
            while (true) {
                $end = $start->modify('+' . $duration . ' minutes');
                if ($end > $windowEnd) {
                    break;
                }
                $isBusy = false;
                foreach ($activeReservations as $reservation) {
                    if (
                        (int)$reservation['terapis_id'] === (int)$window['terapis_id']
                        && $reservation['mulai'] < $end->format('Y-m-d H:i:s')
                        && $reservation['selesai'] > $start->format('Y-m-d H:i:s')
                    ) {
                        $isBusy = true;
                        break;
                    }
                }
                if (!$isBusy) {
                    $availabilityOptions[] = [
                        'service_id' => (string)$service['id'],
                        'mode' => $mode,
                        'value' => (int)$service['id'] . '|' . $mode . '|' . (int)$window['id'] . '|' . $start->format('Y-m-d H:i:s'),
                        'label' => $window['terapis_nama'] . ' · ' . $start->format('d M Y H:i'),
                    ];
                }
                $start = $start->modify('+60 minutes');
            }
        }
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $serviceId = filter_input(INPUT_POST, 'layanan_id', FILTER_VALIDATE_INT);
    $slotChoice = trim($_POST['slot_choice'] ?? '');
    $choiceParts = explode('|', $slotChoice, 4);
    $choiceServiceId = count($choiceParts) === 4 ? filter_var($choiceParts[0], FILTER_VALIDATE_INT) : false;
    $choiceMode = $choiceParts[1] ?? '';
    $slotId = count($choiceParts) === 4 ? filter_var($choiceParts[2], FILTER_VALIDATE_INT) : false;
    $requestedStart = null;
    if (
        count($choiceParts) === 4
        && preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $choiceParts[3])
    ) {
        $parsedStart = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $choiceParts[3]);
        if ($parsedStart && $parsedStart->format('Y-m-d H:i:s') === $choiceParts[3]) {
            $requestedStart = $parsedStart;
        }
    }
    $mode = $_POST['jenis_layanan'] ?? '';
    $address = trim($_POST['alamat'] ?? '');
    $maps = trim($_POST['lokasi_maps'] ?? '');
    $note = trim($_POST['catatan'] ?? '');
    if (!$serviceId || !$choiceServiceId || $choiceServiceId !== $serviceId || !$slotId || !$requestedStart) $errors[] = 'Pilih layanan, jenis layanan, dan waktu yang tersedia.';
    if (!in_array($choiceMode, ['di_tempat','panggilan'], true) || $choiceMode !== $mode) $errors[] = 'Pilihan jenis layanan dan jadwal tidak sesuai.';
    if (!in_array($mode, ['di_tempat','panggilan'], true)) $errors[] = 'Pilih jenis layanan yang valid.';
    if ($mode === 'panggilan' && ($address === '' || $maps === '')) $errors[] = 'Alamat lengkap dan tautan Google Maps wajib diisi untuk layanan panggilan.';
    if (strlen($address) > 5000 || strlen($maps) > 500 || strlen($note) > 2000) $errors[] = 'Panjang alamat, tautan, atau catatan melebihi batas.';
    if ($mode === 'panggilan' && $maps !== '') {
        $mapUrl = filter_var($maps, FILTER_VALIDATE_URL);
        $mapParts = $mapUrl ? parse_url($maps) : false;
        if (!$mapParts || ($mapParts['scheme'] ?? '') !== 'https' || empty($mapParts['host'])) {
            $errors[] = 'Lokasi Google Maps harus berupa tautan HTTPS yang valid.';
        }
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $serviceStmt = $pdo->prepare('SELECT harga,durasi_menit FROM layanan WHERE id=? AND aktif=1 FOR UPDATE');
            $serviceStmt->execute([$serviceId]);
            $service = $serviceStmt->fetch();
            $slotStmt = $pdo->prepare('SELECT id,terapis_id,mulai,selesai,jenis_layanan FROM jadwal WHERE id=? AND aktif=1 AND selesai>NOW() FOR UPDATE');
            $slotStmt->execute([$slotId]);
            $slot = $slotStmt->fetch();
            if (!$service || !$slot || !$service['durasi_menit'] || $service['harga'] === null) {
                throw new RuntimeException('Layanan belum memiliki harga/durasi atau jadwal tidak lagi tersedia.');
            }
            if ($slot['jenis_layanan'] !== 'keduanya' && $slot['jenis_layanan'] !== $mode) {
                throw new RuntimeException('Jenis layanan tidak tersedia untuk terapis pada jadwal tersebut.');
            }
            $therapistLock = $pdo->prepare('SELECT id FROM terapis WHERE id=? AND aktif=1 FOR UPDATE');
            $therapistLock->execute([$slot['terapis_id']]);
            if (!$therapistLock->fetchColumn()) {
                throw new RuntimeException('Terapis ini tidak lagi tersedia. Silakan pilih jadwal lain.');
            }
            $windowStart = new DateTimeImmutable($slot['mulai']);
            $windowEnd = new DateTimeImmutable($slot['selesai']);
            $minuteOffset = $requestedStart->getTimestamp() - $windowStart->getTimestamp();
            if (
                $requestedStart <= new DateTimeImmutable($pdo->query('SELECT NOW()')->fetchColumn())
                || $minuteOffset < 0
                || $minuteOffset % 3600 !== 0
            ) {
                throw new RuntimeException('Waktu mulai tidak sesuai dengan pilihan jadwal per jam.');
            }
            $start = $requestedStart;
            $end = $start->modify('+' . (int)$service['durasi_menit'] . ' minutes');
            if ($end > $windowEnd) throw new RuntimeException('Durasi layanan harus selesai paling lambat pada akhir jadwal.');
            $conflict = $pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE terapis_id=? AND status IN ('pending','confirmed','in_progress') AND mulai < ? AND selesai > ?");
            $conflict->execute([$slot['terapis_id'], $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')]);
            if ((int)$conflict->fetchColumn() > 0) throw new RuntimeException('Jadwal terapis baru saja dipesan. Silakan pilih jam lain.');
            $insert = $pdo->prepare("INSERT INTO reservasi (pelanggan_id,layanan_id,terapis_id,jadwal_id,harga,mulai,selesai,jenis_layanan,alamat,lokasi_maps,catatan,status) VALUES (?,?,?,?,?,?,?,?,?,?,?, 'pending')");
            $insert->execute([current_user()['id'], $serviceId, $slot['terapis_id'], $slotId, $service['harga'], $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $mode, $mode === 'panggilan' ? $address : null, $mode === 'panggilan' ? $maps : null, $note ?: null]);
            $pdo->commit();
            flash('Permintaan reservasi terkirim dan menunggu pemeriksaan admin.');
            redirect('history.php');
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}
$pageTitle = 'Buat Reservasi';
require __DIR__ . '/includes/header.php';
?>
<div class="container section-space"><div class="eyebrow">Reservasi baru</div><h1 class="h2 mt-2 mb-2">Pilih layanan dan jadwal.</h1><p class="muted mb-4">Pilih tanggal dan jam mulai. Jam tersedia ditampilkan per 60 menit, mengikuti durasi layanan serta giliran terapis di tempat atau panggilan. Permintaan berstatus pending sampai disetujui admin.</p><div class="col-lg-8"><?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<?php if (!$services): ?><div class="alert alert-warning">Belum ada layanan yang memiliki harga dan durasi. Silakan hubungi admin.</div><?php endif; ?>
<form method="post" class="surface-card card-body"><?= csrf_field() ?>
<label class="form-label">Layanan</label><select class="form-select mb-3" id="layanan_id" name="layanan_id" required><option value="">Pilih layanan</option><?php foreach ($services as $service): ?><option value="<?= (int)$service['id'] ?>" <?= (string)($_POST['layanan_id'] ?? '') === (string)$service['id'] ? 'selected' : '' ?>><?= e($service['nama']) ?> — <?= e(format_money($service['harga'])) ?> / <?= (int)$service['durasi_menit'] ?> menit</option><?php endforeach; ?></select>
<label class="form-label">Jenis layanan</label><select class="form-select mb-3" id="jenis_layanan" name="jenis_layanan" required><option value="di_tempat" <?= ($_POST['jenis_layanan'] ?? 'di_tempat') === 'di_tempat' ? 'selected' : '' ?>>Di tempat</option><option value="panggilan" <?= ($_POST['jenis_layanan'] ?? '') === 'panggilan' ? 'selected' : '' ?>>Panggilan ke rumah</option></select>
<label class="form-label">Hari, jam mulai, dan terapis</label><select class="form-select mb-2" id="slot_choice" name="slot_choice" required><option value="">Pilih jadwal</option><?php foreach ($availabilityOptions as $option): ?><option value="<?= e($option['value']) ?>" data-service-id="<?= e($option['service_id']) ?>" data-service-mode="<?= e($option['mode']) ?>"><?= e($option['label']) ?></option><?php endforeach; ?></select><p class="small text-warning" data-no-appointment-slots <?= $availabilityOptions ? 'hidden' : '' ?>><?= $availabilityOptions ? '' : 'Belum ada jadwal yang cocok. Silakan cek kembali nanti.' ?></p>
<div data-home-address><label class="form-label">Alamat lengkap</label><textarea class="form-control mb-3" name="alamat" rows="3" maxlength="5000"><?= e($_POST['alamat'] ?? '') ?></textarea></div><div data-home-address><label class="form-label">Lokasi Google Maps (tautan)</label><input class="form-control mb-3" name="lokasi_maps" type="url" maxlength="500" value="<?= e($_POST['lokasi_maps'] ?? '') ?>"></div>
<label class="form-label">Catatan (opsional)</label><textarea class="form-control mb-4" name="catatan" rows="2" maxlength="2000"><?= e($_POST['catatan'] ?? '') ?></textarea>
<button class="btn btn-primary" <?= !$services || !$availabilityOptions ? 'disabled' : '' ?>>Kirim permintaan reservasi</button></form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
