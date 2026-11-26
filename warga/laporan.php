<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role('warga');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    csrf_verify();
    $id = (int)$_POST['hapus'];
    $fq = $pdo->prepare("SELECT foto FROM laporan WHERE id=? AND user_id=? AND status='Baru'");
    $fq->execute([$id, current_user()['id']]);
    $oldFoto = $fq->fetchColumn();
    $q = $pdo->prepare("DELETE FROM laporan WHERE id=? AND user_id=? AND status='Baru'");
    $q->execute([$id, current_user()['id']]);
    if ($q->rowCount() && $oldFoto) {
        delete_uploaded_file($oldFoto, 'uploads/laporan');
    }
    flash($q->rowCount()
        ? 'Laporan dihapus.'
        : 'Hanya laporan Baru yang dapat dihapus.', $q->rowCount()
        ? 'success'
        : 'error');
    go('laporan.php');
}
$cq = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE user_id=?");
$cq->execute([current_user()['id']]);
$pg = paginate((int)$cq->fetchColumn(), 8);
$limit = (int)$pg['per'];
$offset = (int)$pg['offset'];
$q = $pdo->prepare("SELECT l.*,z.nama_zona,s.nama_satwa
    FROM laporan l
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.user_id=?
    ORDER BY l.created_at DESC
    LIMIT $limit OFFSET $offset");
$q->execute([current_user()['id']]);
$rows = $q->fetchAll();
layout_header('Laporan saya', 'Laporan Saya');
?>
<div class="section-head">
<p class="muted">Pantau status verifikasi dan tindakan petugas pada laporan Anda.</p>
<a class="btn btn-primary" href="laporan_buat.php">+ Lapor Satwa</a>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Tanggal</th>
<th>Jenis/zona</th>
<th>Detail</th>
<th>Status</th>
<th>Catatan penanganan</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?= e($r['tanggal_kejadian']) ?></td>
<td><?= e(ucfirst($r['jenis']) . ' · ' . $r['nama_zona']) ?></td>
<td>
<b><?= e($r['jenis'] === 'penampakan' ? ($r['nama_satwa'] ?: 'Satwa tidak diketahui') : 'Kerusakan akibat satwa') ?></b>
<br><?= e($r['deskripsi']) ?><?php if (!empty($r['foto']) && str_starts_with($r['foto'], 'uploads/laporan/')): ?>
<br>
<a href="<?= e(base_path() . 'foto-laporan.php?id=' . (int)$r['id']) ?>" target="_blank" rel="noopener noreferrer">Lihat foto bukti</a><?php endif; ?></td>
<td>
<span class="badge"><?= e($r['status']) ?></span><?php if ($r['status'] === 'Ditolak'): ?>
<br>
<small><?= e($r['alasan_tolak'] ?? '') ?></small><?php endif; ?></td>
<td><?php
$q = $pdo->prepare("SELECT jenis_tindakan,catatan,tanggal
    FROM penanganan
    WHERE laporan_id=?
    ORDER BY tanggal DESC");
$q->execute([$r['id']]);
$acts = $q->fetchAll();
foreach ($acts as $a): ?>
<p>
<b><?= e($a['jenis_tindakan']) ?></b>
<br><?= e($a['catatan']) ?>
<br>
<small><?= e($a['tanggal']) ?></small>
</p>
<?php endforeach; ?><?php if (!$acts): ?><small>Belum ada catatan tindakan.</small><?php endif; ?></td>
<td><?php if ($r['status'] === 'Baru'): ?><a href="laporan_buat.php?edit=<?= (int)$r['id'] ?>">Edit</a> · 
<form method="post" class="inlineform" data-confirm="Hapus laporan ini?"><?= csrf_field() ?> <button class="danger-link" name="hapus" value="<?= (int)$r['id'] ?>">Hapus</button>
</form>
<?php else: ?>—<?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">Belum ada laporan.</td></tr><?php endif; ?>
</tbody></table></div>
<?= pagination_nav($pg) ?>
<?php layout_footer(); ?>
