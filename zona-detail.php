<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$q = $pdo->prepare('SELECT * FROM zona WHERE id=?');
$q->execute([$id]);
$z = $q->fetch();
if (!$z) {
    http_response_code(404);
    exit('Zona tidak ditemukan');
}
$risk = zone_risk($pdo, $id);
[$level, $color, $desc] = $risk['risiko'];
$q = $pdo->prepare("SELECT l.*,s.nama_satwa
    FROM laporan l
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.zona_id=? AND l.jenis='penampakan' AND l.status IN('Baru','Terverifikasi','Dalam Penanganan')
    ORDER BY l.tanggal_kejadian DESC");
$q->execute([$id]);
$logs = $q->fetchAll();
layout_header('Detail ' . $z['nama_zona']);
?>
<div class="content-card">
<span class="risk-badge <?= $color ?>"><?= e($level) ?></span>
<h2><?= e($z['nama_zona']) ?> — <?= e($z['desa']) ?></h2>
<p><?= e($z['deskripsi']) ?></p>
<h3>Skor ancaman aktif: <?= $risk['skor'] ?></h3>
<p><?= e($desc) ?></p>
<p>
<b>Prioritas pemantauan: <?= e($risk['prioritas']) ?></b>
</p>
<small>Skor menghitung seluruh laporan penampakan berstatus Baru, Terverifikasi, atau Dalam Penanganan. Laporan Selesai dan Ditolak tidak dihitung.</small>
</div>
<div class="content-card"><h2>Laporan penampakan aktif</h2>
<?php if (!$logs): ?><p>Belum ada laporan penampakan aktif di zona ini.</p>
<?php else: ?>
<div class="table-wrap">
<table>
<tr>
<th>Tanggal kejadian</th>
<th>Satwa</th>
<th>Status</th>
<th>Deskripsi</th>
</tr>
<?php foreach ($logs as $l): ?>
<tr>
<td><?= e($l['tanggal_kejadian']) ?></td>
<td><?= e($l['nama_satwa'] ?? 'Satwa tidak diketahui') ?></td>
<td><?= e($l['status']) ?></td>
<td><?= e($l['deskripsi']) ?></td>
</tr>
<?php endforeach; ?>
</table></div><?php endif; ?>
</div>
<?php layout_footer(); ?>
