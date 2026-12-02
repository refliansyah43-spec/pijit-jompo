<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
verify_csrf();
$action = $_POST['action'] ?? '';
$returnTab = preg_replace('/[^a-z_]/', '', $_POST['return_tab'] ?? 'dashboard');
if (!in_array($returnTab, ['dashboard','customers','services','therapists','admins','schedules','reservations','payments','reports'], true)) $returnTab = 'dashboard';
$back = 'index.php?tab=' . $returnTab;

try {
    if ($action === 'force_logout_all') {
        assert_admin_center();
        $pdo->beginTransaction();
        $pdo->exec('UPDATE users SET session_version=session_version+1');
        $pdo->commit();
        log_admin($pdo, 'Memaksa logout semua sesi', 'Versi sesi seluruh akun dinaikkan.');
        flash('Semua sesi telah diakhiri. Silakan masuk kembali.');
    } elseif ($action === 'customer_toggle') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        assert_admin_customer_access($pdo, (int)$id);
        $stmt = $pdo->prepare("UPDATE users SET aktif=1-aktif,session_version=session_version+1 WHERE id=? AND role='pelanggan'");
        $stmt->execute([$id]);
        log_admin($pdo, 'Mengubah status akun pelanggan', 'User ID ' . (int)$id);
        flash('Status akun pelanggan diperbarui.');
    } elseif ($action === 'customer_save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $name = trim($_POST['nama'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $phone = trim($_POST['telepon'] ?? '');
        if (!$id || $name === '' || strlen($name) > 120 || !$email || strlen($phone) > 30) {
            throw new RuntimeException('Nama, email, atau nomor telepon pelanggan tidak valid.');
        }
        assert_admin_customer_access($pdo, (int)$id);
        $stmt = $pdo->prepare("UPDATE users SET nama=?,email=?,telepon=? WHERE id=? AND role='pelanggan'");
        $stmt->execute([$name, $email, $phone ?: null, $id]);
        log_admin($pdo, 'Mengubah data pelanggan', 'User ID ' . (int)$id);
        flash('Data pelanggan berhasil diperbarui.');
    } elseif ($action === 'service_save') {
        assert_admin_center();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $name = trim($_POST['nama'] ?? '');
        $description = trim($_POST['deskripsi'] ?? '');
        $priceInput = trim($_POST['harga'] ?? '');
        $durationInput = trim($_POST['durasi_menit'] ?? '');
        $price = $priceInput === '' ? null : filter_var($priceInput, FILTER_VALIDATE_FLOAT);
        $duration = $durationInput === '' ? null : filter_var($durationInput, FILTER_VALIDATE_INT);
        if ($name === '' || strlen($name) > 100) throw new RuntimeException('Nama layanan wajib diisi (maksimal 100 karakter).');
        if (strlen($description) > 5000) throw new RuntimeException('Deskripsi layanan terlalu panjang.');
        if ($priceInput !== '' && ($price === false || $price <= 0)) throw new RuntimeException('Harga harus berupa angka lebih besar dari nol atau dikosongkan.');
        if ($durationInput !== '' && ($duration === false || $duration <= 0 || $duration > 1440)) throw new RuntimeException('Durasi harus antara 1–1440 menit atau dikosongkan.');
        if ($id) {
            $stmt = $pdo->prepare('UPDATE layanan SET nama=?,deskripsi=?,harga=?,durasi_menit=? WHERE id=?');
            $stmt->execute([$name, $description ?: null, $price, $duration, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO layanan (nama,deskripsi,harga,durasi_menit) VALUES (?,?,?,?)');
            $stmt->execute([$name, $description ?: null, $price, $duration]);
        }
        log_admin($pdo, 'Menyimpan data layanan', $name);
        flash('Data layanan berhasil disimpan.');
    } elseif ($action === 'service_toggle') {
        assert_admin_center();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare('UPDATE layanan SET aktif=1-aktif WHERE id=?');
        $stmt->execute([$id]);
        log_admin($pdo, 'Mengubah status layanan', 'Layanan ID ' . (int)$id);
        flash('Status layanan diperbarui.');
    } elseif ($action === 'therapist_save') {
        assert_admin_center();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $name = trim($_POST['nama'] ?? '');
        $phone = trim($_POST['telepon'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $managerPassword = $_POST['manager_password'] ?? '';
        if ($name === '' || strlen($name) > 120 || strlen($phone) > 30) throw new RuntimeException('Nama wajib diisi (maksimal 120 karakter) dan telepon maksimal 30 karakter.');
        if (!$email) throw new RuntimeException('Email akun terapis tidak valid.');
        if (!$id && !is_four_digit_pin($password)) throw new RuntimeException('PIN login terapis harus terdiri dari tepat 4 angka.');
        $pdo->beginTransaction();
        $centerLock = $pdo->query("SELECT id FROM users WHERE role='admin_pusat' ORDER BY id LIMIT 1 FOR UPDATE");
        if (!$centerLock->fetchColumn()) throw new RuntimeException('Akun admin pusat tidak ditemukan. Buat akun pusat melalui setup terlebih dahulu.');
        if ($id) {
            $lookup = $pdo->prepare('SELECT user_id,admin_id FROM terapis WHERE id=? FOR UPDATE');
            $lookup->execute([$id]);
            $therapist = $lookup->fetch();
            if (!$therapist) throw new RuntimeException('Data terapis tidak ditemukan.');
            if (!$therapist['user_id'] && !is_four_digit_pin($password)) throw new RuntimeException('PIN akun terapis baru harus terdiri dari tepat 4 angka.');
            if ($therapist['user_id']) {
                $userId = (int)$therapist['user_id'];
                if ($password !== '' && !is_four_digit_pin($password)) throw new RuntimeException('PIN terapis harus terdiri dari tepat 4 angka.');
                $userStmt = $pdo->prepare("UPDATE users SET nama=?,email=?,telepon=?,aktif=1,session_version=session_version+1 WHERE id=? AND role='terapis'");
                $userStmt->execute([$name, $email, $phone ?: null, $userId]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                }
            } else {
                $create = $pdo->prepare("INSERT INTO users (nama,email,password,telepon,role) VALUES (?,?,?,?,'terapis')");
                $create->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null]);
                $userId = (int)$pdo->lastInsertId();
            }
            if ($therapist['admin_id']) {
                $managerId = (int)$therapist['admin_id'];
                $pdo->prepare("UPDATE users SET aktif=1,session_version=session_version+1 WHERE id=? AND role='admin'")->execute([$managerId]);
            } else {
                if (!is_four_digit_pin($managerPassword)) throw new RuntimeException('PIN admin pengelola harus terdiri dari tepat 4 angka.');
                $managerUsername = next_admin_username($pdo);
                assert_unique_admin_password($pdo, $managerPassword);
                $managerNumber = substr($managerUsername, 5);
                $managerStmt = $pdo->prepare("INSERT INTO users (nama,username,password,role) VALUES (?,?,?,'admin')");
                $managerStmt->execute(['Admin Pengelola ' . $managerNumber, $managerUsername, password_hash($managerPassword, PASSWORD_DEFAULT)]);
                $managerId = (int)$pdo->lastInsertId();
            }
            $pdo->prepare('UPDATE terapis SET user_id=?,admin_id=?,nama=?,telepon=?,data_dummy=0,aktif=1 WHERE id=?')
                ->execute([$userId, $managerId, $name, $phone ?: null, $id]);
        } else {
            $create = $pdo->prepare("INSERT INTO users (nama,email,password,telepon,role) VALUES (?,?,?,?,'terapis')");
            $create->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null]);
            $userId = (int)$pdo->lastInsertId();
            if (!is_four_digit_pin($managerPassword)) throw new RuntimeException('PIN admin pengelola harus terdiri dari tepat 4 angka.');
            $managerUsername = next_admin_username($pdo);
            assert_unique_admin_password($pdo, $managerPassword);
            $managerNumber = substr($managerUsername, 5);
            $managerStmt = $pdo->prepare("INSERT INTO users (nama,username,password,role) VALUES (?,?,?,'admin')");
            $managerStmt->execute(['Admin Pengelola ' . $managerNumber, $managerUsername, password_hash($managerPassword, PASSWORD_DEFAULT)]);
            $managerId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO terapis (user_id,admin_id,nama,telepon) VALUES (?,?,?,?)')->execute([$userId, $managerId, $name, $phone ?: null]);
        }
        $pdo->commit();
        log_admin($pdo, $id ? 'Memperbarui terapis dan penugasannya' : 'Membuat terapis dan admin pengelola', $name . (isset($managerUsername) ? ' — username ' . $managerUsername : ''));
        flash('Data terapis tersimpan bersama satu akun admin pengelola' . (isset($managerUsername) ? ' (' . $managerUsername . ').' : '.'));
    } elseif ($action === 'therapist_toggle') {
        assert_admin_center();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare('SELECT user_id,admin_id FROM terapis WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $therapist = $stmt->fetch();
        if (!$therapist) throw new RuntimeException('Data terapis tidak ditemukan.');
        $isActive = (int)$pdo->query('SELECT aktif FROM terapis WHERE id=' . (int)$id)->fetchColumn();
        if ($isActive) {
            $activeTasks = $pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE terapis_id=? AND status IN ('pending','confirmed','in_progress')");
            $activeTasks->execute([$id]);
            if ((int)$activeTasks->fetchColumn()) throw new RuntimeException('Terapis memiliki reservasi aktif. Selesaikan atau batalkan reservasi terlebih dahulu.');
        }
        $pdo->prepare('UPDATE terapis SET aktif=1-aktif WHERE id=?')->execute([$id]);
        if ($therapist['user_id']) $pdo->prepare("UPDATE users SET aktif=(SELECT aktif FROM terapis WHERE id=?),session_version=session_version+1 WHERE id=? AND role='terapis'")->execute([$id, $therapist['user_id']]);
        if ($therapist['admin_id']) $pdo->prepare("UPDATE users SET aktif=(SELECT aktif FROM terapis WHERE id=?),session_version=session_version+1 WHERE id=? AND role='admin'")->execute([$id, $therapist['admin_id']]);
        log_admin($pdo, 'Mengubah status terapis', 'Terapis ID ' . (int)$id);
        flash('Status terapis dan admin pengelolanya diperbarui.');
    } elseif ($action === 'therapist_delete') {
        assert_admin_center();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT user_id,admin_id,aktif,nama FROM terapis WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $therapist = $stmt->fetch();
        if (!$therapist) throw new RuntimeException('Data terapis tidak ditemukan.');
        if ((int)$therapist['aktif']) throw new RuntimeException('Hanya terapis nonaktif yang dapat dihapus.');
        $reservations = $pdo->prepare('SELECT COUNT(*) FROM reservasi WHERE terapis_id=?');
        $reservations->execute([$id]);
        if ((int)$reservations->fetchColumn()) {
            throw new RuntimeException('Terapis memiliki histori reservasi. Nonaktifkan saja agar histori tetap utuh.');
        }
        if ($therapist['user_id']) {
            $accountStmt = $pdo->prepare("SELECT aktif FROM users WHERE id=? AND role='terapis' FOR UPDATE");
            $accountStmt->execute([$therapist['user_id']]);
            $account = $accountStmt->fetch();
            if ($account && (int)$account['aktif']) throw new RuntimeException('Akun login terapis masih aktif. Nonaktifkan terlebih dahulu.');
        }
        if ($therapist['admin_id']) {
            $managerStmt = $pdo->prepare("SELECT aktif FROM users WHERE id=? AND role='admin' FOR UPDATE");
            $managerStmt->execute([$therapist['admin_id']]);
            $manager = $managerStmt->fetch();
            if ($manager && (int)$manager['aktif']) throw new RuntimeException('Akun admin pengelola masih aktif. Nonaktifkan terapis terlebih dahulu.');
        }
        $pdo->prepare('DELETE FROM terapis WHERE id=? AND aktif=0')->execute([$id]);
        if ($therapist['user_id']) {
            $pdo->prepare("DELETE FROM users WHERE id=? AND role='terapis' AND aktif=0")->execute([$therapist['user_id']]);
        }
        if ($therapist['admin_id']) {
            $pdo->prepare("DELETE FROM users WHERE id=? AND role='admin' AND aktif=0")->execute([$therapist['admin_id']]);
        }
        $pdo->commit();
        log_admin($pdo, 'Menghapus terapis dan admin pengelola nonaktif', 'Terapis ID ' . (int)$id . ' — ' . $therapist['nama']);
        flash('Profil terapis dan akun admin pengelolanya dihapus. Jadwal terkait ikut dihapus.');
    } elseif ($action === 'schedule_save') {
        $therapistId = filter_input(INPUT_POST, 'terapis_id', FILTER_VALIDATE_INT);
        $startInput = $_POST['mulai'] ?? '';
        $endInput = $_POST['selesai'] ?? '';
        $scheduleMode = $_POST['jenis_layanan'] ?? 'keduanya';
        $start = DateTime::createFromFormat('Y-m-d\TH:i', $startInput);
        $end = DateTime::createFromFormat('Y-m-d\TH:i', $endInput);
        $databaseNow = new DateTime($pdo->query('SELECT NOW()')->fetchColumn());
        if (!$therapistId || !$start || !$end || $end <= $start || $start <= $databaseNow) throw new RuntimeException('Pilih terapis serta waktu mulai dan selesai yang valid di masa depan.');
        if (!in_array($scheduleMode, ['di_tempat','panggilan','keduanya'], true)) throw new RuntimeException('Jenis layanan pada jadwal tidak valid.');
        assert_admin_therapist_access((int)$therapistId);
        $pdo->beginTransaction();
        $therapistLock = $pdo->prepare('SELECT id FROM terapis WHERE id=? AND aktif=1 FOR UPDATE');
        $therapistLock->execute([$therapistId]);
        if (!$therapistLock->fetchColumn()) throw new RuntimeException('Terapis tidak ditemukan atau sedang nonaktif.');
        $overlap = $pdo->prepare('SELECT COUNT(*) FROM jadwal WHERE terapis_id=? AND aktif=1 AND mulai < ? AND selesai > ?');
        $overlap->execute([$therapistId, $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s')]);
        if ((int)$overlap->fetchColumn()) throw new RuntimeException('Jadwal terapis bertabrakan dengan jadwal lain.');
        $pdo->prepare('INSERT INTO jadwal (terapis_id,mulai,selesai,jenis_layanan) VALUES (?,?,?,?)')
            ->execute([$therapistId, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $scheduleMode]);
        $pdo->commit();
        log_admin($pdo, 'Menambahkan jadwal terapis', 'Terapis ID ' . (int)$therapistId);
        flash('Jadwal terapis berhasil ditambahkan.');
    } elseif ($action === 'schedule_toggle') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $scheduleStmt = $pdo->prepare('SELECT * FROM jadwal WHERE id=?');
        $scheduleStmt->execute([$id]);
        $schedule = $scheduleStmt->fetch();
        if (!$schedule) throw new RuntimeException('Jadwal tidak ditemukan.');
        assert_admin_therapist_access((int)$schedule['terapis_id']);
        if ($schedule['aktif']) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE jadwal_id=? AND status IN ('pending','confirmed','in_progress')");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn()) throw new RuntimeException('Jadwal masih memiliki reservasi aktif dan tidak dapat dinonaktifkan.');
        } else {
            $overlap = $pdo->prepare('SELECT COUNT(*) FROM jadwal WHERE terapis_id=? AND aktif=1 AND id<>? AND mulai < ? AND selesai > ?');
            $overlap->execute([$schedule['terapis_id'], $id, $schedule['selesai'], $schedule['mulai']]);
            if ((int)$overlap->fetchColumn()) throw new RuntimeException('Jadwal bertabrakan dengan slot aktif lain dan tidak dapat diaktifkan.');
        }
        $pdo->prepare('UPDATE jadwal SET aktif=1-aktif WHERE id=?')->execute([$id]);
        log_admin($pdo, 'Mengubah status jadwal', 'Jadwal ID ' . (int)$id);
        flash('Status jadwal diperbarui.');
    } elseif ($action === 'reservation_decide') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $decision = $_POST['decision'] ?? '';
        if (!in_array($decision, ['confirmed','rejected'], true)) throw new RuntimeException('Keputusan reservasi tidak valid.');
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM reservasi WHERE id=? FOR UPDATE');
        $stmt->execute([$id]);
        $reservation = $stmt->fetch();
        if (!$reservation || $reservation['status'] !== 'pending') throw new RuntimeException('Reservasi tidak ditemukan atau sudah diproses.');
        assert_admin_therapist_access((int)$reservation['terapis_id']);
        if ($decision === 'confirmed') {
            $therapistLock = $pdo->prepare('SELECT id FROM terapis WHERE id=? AND aktif=1 FOR UPDATE');
            $therapistLock->execute([$reservation['terapis_id']]);
            if (!$therapistLock->fetchColumn()) throw new RuntimeException('Terapis tidak ditemukan atau sedang nonaktif.');
            $conflict = $pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE terapis_id=? AND id<>? AND status IN ('pending','confirmed','in_progress') AND mulai < ? AND selesai > ?");
            $conflict->execute([$reservation['terapis_id'], $id, $reservation['selesai'], $reservation['mulai']]);
            if ((int)$conflict->fetchColumn()) throw new RuntimeException('Jadwal terapis telah dipakai reservasi lain.');
        }
        $pdo->prepare('UPDATE reservasi SET status=? WHERE id=?')->execute([$decision, $id]);
        $pdo->commit();
        log_admin($pdo, 'Memproses reservasi', 'Reservasi #' . (int)$id . ' menjadi ' . $decision);
        flash('Reservasi berhasil ' . ($decision === 'confirmed' ? 'dikonfirmasi.' : 'ditolak.'));
    } elseif ($action === 'payment_save') {
        $reservationId = filter_input(INPUT_POST, 'reservasi_id', FILTER_VALIDATE_INT);
        $method = $_POST['metode'] ?? '';
        $paid = isset($_POST['lunas']) ? 1 : 0;
        if (!in_array($method, ['tunai','transfer_bank'], true)) throw new RuntimeException('Metode pembayaran tidak valid.');
        $stmt = $pdo->prepare('SELECT r.id,r.status,r.harga,r.terapis_id FROM reservasi r WHERE r.id=?');
        $stmt->execute([$reservationId]);
        $reservation = $stmt->fetch();
        if (!$reservation || $reservation['status'] !== 'completed') throw new RuntimeException('Pembayaran hanya dapat dibuat untuk layanan yang sudah selesai.');
        assert_admin_therapist_access((int)$reservation['terapis_id']);
        $pdo->beginTransaction();
        $exists = $pdo->prepare('SELECT id FROM pembayaran WHERE reservasi_id=? FOR UPDATE');
        $exists->execute([$reservationId]);
        $paymentId = $exists->fetchColumn();
        if ($paymentId) {
            $sql = 'UPDATE pembayaran SET metode=?,jumlah=?,status=?,diverifikasi_oleh=?,diverifikasi_pada=? WHERE id=?';
            $pdo->prepare($sql)->execute([$method, $reservation['harga'], $paid ? 'lunas' : 'belum_bayar', $paid ? current_user()['id'] : null, $paid ? date('Y-m-d H:i:s') : null, $paymentId]);
        } else {
            $pdo->prepare('INSERT INTO pembayaran (reservasi_id,jumlah,metode,status,diverifikasi_oleh,diverifikasi_pada) VALUES (?,?,?,?,?,?)')
                ->execute([$reservationId, $reservation['harga'], $method, $paid ? 'lunas' : 'belum_bayar', $paid ? current_user()['id'] : null, $paid ? date('Y-m-d H:i:s') : null]);
        }
        $pdo->commit();
        log_admin($pdo, 'Mengelola pembayaran', 'Reservasi #' . (int)$reservationId . ' — ' . $method . ($paid ? ' — lunas' : ' — belum bayar'));
        flash('Data pembayaran berhasil disimpan.');
    } else {
        throw new RuntimeException('Tindakan tidak dikenali.');
    }
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($exception->getCode() === '23000') flash('Data gagal disimpan: email mungkin sudah digunakan atau data terkait masih dipakai.', 'danger');
    else throw $exception;
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash($exception->getMessage(), 'danger');
}
redirect($back);
