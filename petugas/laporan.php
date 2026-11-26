<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role(['petugas', 'admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $reason = trim($_POST['alasan_tolak'] ?? '');
    if (!in_array($status, ['Terverifikasi', 'Ditolak'], true)) {
        flash('Status tidak valid.', 'error');
        go('laporan.php');
    }
    if ($status === 'Ditolak' && $reason === '') {
        flash('Alasan penolakan wajib diisi.', 'error');
        go('laporan.php');
    }
    $q = $pdo->prepare("UPDATE laporan
    SET status=?,alasan_tolak=?,diverifikasi_oleh=?
    WHERE id=? AND status='Baru'");
    $q->execute([$status, $status === 'Ditolak' ? $reason : null, current_user()['id'], $id]);
    if ($q->rowCount()) {
        security_log('report_' . strtolower($status), ['laporan_id' => $id]);
    }
    flash($q->rowCount() ? 'Laporan berhasil diperbarui.' : 'Laporan sudah diproses atau tidak ditemukan.');
    go('laporan.php');
}
$pg = paginate((int)$pdo->query("SELECT COUNT(*) FROM laporan")->fetchColumn(), 10);
$limit = (int)$pg['per'];
$offset = (int)$pg['offset'];
$rows = $pdo->query("SELECT l.*,u.nama,v.nama nama_pemroses,z.nama_zona,s.nama_satwa
    FROM laporan l
    JOIN users u ON u.id=l.user_id
    LEFT
    JOIN users v ON v.id=l.diverifikasi_oleh
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    ORDER BY (l.status='Baru') DESC,CASE WHEN l.status='Baru' THEN l.created_at END ASC,l.created_at DESC
    LIMIT $limit OFFSET $offset")->fetchAll();
layout_header('Antrean laporan', 'Antrean Laporan');
?>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Pelapor</th>
<th>Tanggal kejadian</th>
<th>Zona</th>
<th>Jenis/detail</th>
<th>Status</th>
<th>Verifikasi</th>
</tr>
</thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><?= e($r['nama']) ?></td>
<td><?= e($r['tanggal_kejadian']) ?></td>
<td><?= e($r['nama_zona']) ?></td>
<td><?= e($r['jenis'] . ' · ' . ($r['nama_satwa'] ?: $r['deskripsi'])) ?><?php if (!empty($r['foto']) && str_starts_with($r['foto'], 'uploads/laporan/')): ?>
<br>
<a href="<?= e(base_path() . 'foto-laporan.php?id=' . (int)$r['id']) ?>" target="_blank" rel="noopener noreferrer">Lihat foto bukti</a><?php endif; ?></td>
<td>
<div class="cell-badges">
<span class="badge"><?= e($r['status']) ?></span><?= menunggu_badge($r['status'], $r['created_at']) ?>
</div>
<?php if ($r['status'] !== 'Baru' && !empty($r['nama_pemroses'])): ?><small>oleh <?= e($r['nama_pemroses']) ?></small><?php endif; ?></td>
<td><?php if ($r['status'] === 'Baru'): ?>
<form method="post" class="inlineform"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button name="status" value="Terverifikasi" class="btn btn-sm btn-primary">Verifikasi</button><button
  type="button"
  class="btn btn-sm btn-danger js-reject-btn">Tolak</button>
</form>
<?php elseif ($r['status'] === 'Ditolak'): ?><small><?= e($r['alasan_tolak'] ?? '') ?></small><?php else: ?>—<?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">Belum ada laporan.</td></tr><?php endif; ?>
</tbody></table></div>
<?= pagination_nav($pg) ?>
<?php layout_footer(); ?>
