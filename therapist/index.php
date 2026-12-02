<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('terapis');
$stmt = $pdo->prepare('SELECT id FROM terapis WHERE user_id=? AND aktif=1');
$stmt->execute([current_user()['id']]);
$therapistId = $stmt->fetchColumn();
$pageTitle = 'Dashboard Terapis';
$assetPrefix = '../';
$pagePrefix = '../';
$homeUrl = '../index.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="container section-space"><div class="eyebrow">Area terapis</div><h1 class="h2 dashboard-title mt-2 mb-4">Jadwal & tugas saya</h1>
<?php if (!$therapistId): ?><div class="alert alert-warning">Akun Anda belum terhubung dengan profil terapis yang aktif. Hubungi admin.</div><?php else:
$stmt = $pdo->prepare('SELECT r.*,l.nama AS layanan_nama,u.nama AS pelanggan_nama,u.telepon FROM reservasi r JOIN layanan l ON l.id=r.layanan_id JOIN users u ON u.id=r.pelanggan_id WHERE r.terapis_id=? AND r.status IN (\'confirmed\',\'in_progress\') ORDER BY r.mulai');
$stmt->execute([$therapistId]);
$tasks = $stmt->fetchAll(); ?>
<?php if (!$tasks): ?><div class="empty-state">Belum ada tugas terkonfirmasi.</div><?php else: ?><div class="row g-3"><?php foreach($tasks as $task): ?><div class="col-lg-6"><article class="surface-card card-body"><div class="d-flex justify-content-between"><h2 class="h5"><?=e($task['layanan_nama'])?></h2><span class="status-pill"><?=e($task['status'])?></span></div><p class="mb-1"><strong><?=e($task['pelanggan_nama'])?></strong> · <?=e($task['telepon'] ?: 'Tanpa nomor telepon')?></p><p class="muted"><?=e(date('d M Y H:i',strtotime($task['mulai'])))?>–<?=e(date('H:i',strtotime($task['selesai'])))?></p>
<?php if($task['jenis_layanan']==='panggilan'): ?><div class="alert alert-light border"><strong>Alamat panggilan</strong><br><?=nl2br(e($task['alamat']))?><br><a target="_blank" rel="noopener" href="<?=e($task['lokasi_maps'])?>">Buka lokasi Google Maps</a></div><?php else: ?><p class="small muted">Jenis layanan: di tempat.</p><?php endif; ?>
<?php if($task['catatan']): ?><p><strong>Catatan pelanggan:</strong> <?=e($task['catatan'])?></p><?php endif; ?>
<form method="post" action="process.php"><?=csrf_field()?><input type="hidden" name="reservasi_id" value="<?=(int)$task['id']?>"><?php if($task['status']==='confirmed'): ?><input type="hidden" name="status" value="in_progress"><button class="btn btn-primary">Mulai layanan</button><?php else: ?><input type="hidden" name="status" value="completed"><button class="btn btn-success" data-confirm="Tandai layanan sebagai selesai?">Tandai selesai</button><?php endif; ?></form></article></div><?php endforeach; ?></div><?php endif; ?>
<h2 class="h5 mt-5 mb-3">Jadwal pribadi</h2><?php $schedules=$pdo->prepare('SELECT mulai,selesai,jenis_layanan,aktif FROM jadwal WHERE terapis_id=? ORDER BY mulai DESC');$schedules->execute([$therapistId]); ?><div class="table-responsive surface-card p-3"><table class="table mb-0"><thead><tr><th>Mulai</th><th>Selesai</th><th>Jenis layanan</th><th>Status slot</th></tr></thead><tbody><?php foreach($schedules as $slot): ?><tr><td><?=e(date('d M Y H:i',strtotime($slot['mulai'])))?></td><td><?=e(date('d M Y H:i',strtotime($slot['selesai'])))?></td><td><?=e($slot['jenis_layanan']==='keduanya'?'Keduanya':($slot['jenis_layanan']==='panggilan'?'Panggilan':'Di tempat'))?></td><td><?= $slot['aktif']?'Aktif':'Nonaktif' ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
