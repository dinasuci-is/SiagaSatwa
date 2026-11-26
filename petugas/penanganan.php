<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role(['petugas', 'admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan'])) {
    csrf_verify();
    $id = (int)$_POST['batalkan'];
    $reason = trim($_POST['alasan_tolak'] ?? '');
    if ($reason === '' || mb_strlen($reason) > 500) {
        flash('Alasan pembatalan wajib diisi (maksimal 500 karakter).', 'error');
        go('penanganan.php');
    }
    $q = $pdo->prepare("UPDATE laporan
    SET status='Ditolak',alasan_tolak=?,diverifikasi_oleh=?
    WHERE id=? AND status='Terverifikasi'");
    $q->execute([$reason, current_user()['id'], $id]);
    if ($q->rowCount()) {
        security_log('report_cancelled', ['laporan_id' => $id]);
    }
    flash($q->rowCount()
        ? 'Laporan dibatalkan dan tidak lagi dihitung sebagai ancaman aktif.'
        : 'Hanya laporan Terverifikasi yang belum ditangani yang dapat dibatalkan.', $q->rowCount()
        ? 'success'
        : 'error');
    go('penanganan.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selesai'])) {
    csrf_verify();
    $id = (int)$_POST['selesai'];
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare("UPDATE laporan
    SET status='Selesai'
    WHERE id=? AND status IN('Terverifikasi','Dalam Penanganan')");
        $q->execute([$id]);
        if ($q->rowCount()) {
            $ins = $pdo->prepare("INSERT INTO penanganan(laporan_id,petugas_id,jenis_tindakan,catatan,tanggal)
    VALUES(?,?,'Lainnya','Laporan dinyatakan selesai oleh petugas.',NOW())");
            $ins->execute([$id, current_user()['id']]);
            $pdo->commit();
            flash('Laporan ditandai Selesai dan riwayat penyelesaian tercatat.');
        } else {
            $pdo->rollBack();
            flash('Status laporan tidak dapat diubah.', 'error');
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('Gagal menyelesaikan laporan.', 'error');
    }
    go('penanganan.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['laporan_id'] ?? 0);
    $jenis = $_POST['jenis_tindakan'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    $valid = ['Penggiringan satwa',
        'Pemasangan pagar atau alarm',
        'Evakuasi',
        'Patroli tambahan',
        'Penyuluhan warga',
        'Lainnya'];
    if (!in_array($jenis, $valid, true) || $catatan === '') {
        flash('Lengkapi jenis tindakan dan catatan.', 'error');
        go('penanganan.php');
    }
    $q = $pdo->prepare("SELECT status FROM laporan WHERE id=?");
    $q->execute([$id]);
    $st = $q->fetchColumn();
    if (!in_array($st, ['Terverifikasi', 'Dalam Penanganan'], true)) {
        flash('Hanya laporan terverifikasi yang dapat ditangani.', 'error');
        go('penanganan.php');
    }
    $pdo->beginTransaction();
    try {
        $q = $pdo->prepare("INSERT INTO penanganan(laporan_id,petugas_id,jenis_tindakan,catatan,tanggal)
    VALUES(?,?,?,?,NOW())");
        $q->execute([$id, current_user()['id'], $jenis, $catatan]);
        $pdo->prepare("UPDATE laporan SET status='Dalam Penanganan' WHERE id=? AND status='Terverifikasi'")->execute([$id]);
        $pdo->commit();
        flash('Tindakan lapangan berhasil dicatat.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('Gagal menyimpan tindakan.', 'error');
    }
    go('penanganan.php');
}
$pg = paginate((int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status IN('Terverifikasi','Dalam Penanganan')")->fetchColumn(), 6);
$limit = (int)$pg['per'];
$offset = (int)$pg['offset'];
$rows = $pdo->query("SELECT l.*,u.nama,z.nama_zona,s.nama_satwa,(SELECT COUNT(*)
    FROM penanganan p
    WHERE p.laporan_id=l.id) jumlah_tindakan
    FROM laporan l
    JOIN users u ON u.id=l.user_id
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.status IN('Terverifikasi','Dalam Penanganan')
    ORDER BY l.created_at ASC
    LIMIT $limit OFFSET $offset")->fetchAll();
layout_header('Penanganan lapangan', 'Penanganan');
?>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Laporan</th>
<th>Zona</th>
<th>Status</th>
<th>Riwayat tindakan</th>
<th>Catat tindakan</th>
</tr>
</thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td>#<?= (int)$r['id'] ?> · <?= e($r['nama']) ?>
<br><?= e($r['nama_satwa'] ?: $r['jenis']) ?>
<p><?= e($r['deskripsi']) ?></p>
</td>
<td><?= e($r['nama_zona']) ?></td>
<td><?= e($r['status']) ?></td>
<td><?php
$q = $pdo->prepare("SELECT p.*,u.nama
    FROM penanganan p
    JOIN users u ON u.id=p.petugas_id
    WHERE p.laporan_id=?
    ORDER BY p.tanggal DESC");
$q->execute([$r['id']]);
foreach ($q->fetchAll() as $a): ?>
<p>
<b><?= e($a['jenis_tindakan']) ?></b>
<br><?= e($a['catatan']) ?>
<br>
<small><?= e($a['tanggal']) ?> · <?= e($a['nama']) ?></small>
</p>
<?php endforeach; ?><?php if (!$r['jumlah_tindakan']): ?><small>Belum ada tindakan.</small><?php endif; ?></td>
<td>
<form method="post"><?= csrf_field() ?><input type="hidden" name="laporan_id" value="<?= (int)$r['id'] ?>">
<label>Tindakan</label>
<select name="jenis_tindakan" required>
<option value="">Pilih tindakan</option>
<?php
foreach (['Penggiringan satwa',
     'Pemasangan pagar atau alarm',
     'Evakuasi',
     'Patroli tambahan',
     'Penyuluhan warga',
     'Lainnya'] as $x): ?>
<option><?= e($x) ?></option>
<?php endforeach; ?>
</select>
<label>Catatan</label><textarea name="catatan" required></textarea><button class="btn btn-sm btn-primary">Simpan tindakan</button>
</form>
<form method="post" class="inlineform" data-confirm="Tandai laporan ini selesai?"><?= csrf_field() ?> <button class="btn btn-sm btn-outline" name="selesai" value="<?= (int)$r['id'] ?>">Tandai Selesai</button>
</form>
<?php if ($r['status'] === 'Terverifikasi'): ?>
<form
  method="post"
    data-confirm="Batalkan laporan ini? Laporan akan ditandai Ditolak."><?= csrf_field() ?><label>Batalkan laporan (tidak valid / tidak ada ancaman)</label>
  <input name="alasan_tolak" maxlength="500" placeholder="Alasan wajib diisi" required>
  <button class="btn btn-sm btn-danger" name="batalkan" value="<?= (int)$r['id'] ?>">Batalkan laporan</button>
</form>
<?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">Tidak ada laporan yang perlu ditangani.</td></tr><?php endif; ?>
</tbody></table></div>
<?= pagination_nav($pg) ?>
<?php layout_footer(); ?>
