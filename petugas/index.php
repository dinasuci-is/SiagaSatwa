<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role(['petugas', 'admin']);
$pending = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Baru'")->fetchColumn();
$verified = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Terverifikasi'")->fetchColumn();
$handling = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Dalam Penanganan'")->fetchColumn();
$doneToday = (int)$pdo->query("SELECT COUNT(*)
    FROM laporan l
    WHERE l.status='Selesai' AND EXISTS(SELECT 1
    FROM penanganan p
    WHERE p.laporan_id=l.id AND p.catatan='Laporan dinyatakan selesai oleh petugas.' AND DATE(p.tanggal)=CURDATE())")->fetchColumn();
$late = jumlah_terlambat($pdo);
$recent = $pdo->query("SELECT l.id,l.status,l.created_at,l.tanggal_kejadian,l.jenis,l.deskripsi,z.nama_zona,s.nama_satwa,COALESCE(l.bobot_risiko_snapshot,s.bobot_risiko,1) bobot_risiko
    FROM laporan l
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.status IN('Baru','Terverifikasi','Dalam Penanganan')
    ORDER BY CASE WHEN l.status='Baru' THEN 0 ELSE 1 END,COALESCE(l.bobot_risiko_snapshot,s.bobot_risiko,0) DESC,l.created_at ASC
    LIMIT 8")->fetchAll();
$high = (int)$pdo->query("SELECT COUNT(*)
    FROM laporan l
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.status IN('Baru','Terverifikasi','Dalam Penanganan') AND COALESCE(l.bobot_risiko_snapshot,s.bobot_risiko,1)>=3")->fetchColumn();
layout_header('Dashboard petugas', 'Dashboard');
require_once '../includes/peta_zona.php';
$zoneRows = $pdo->query('SELECT * FROM zona ORDER BY nama_zona')->fetchAll();
$mapZones = [];
foreach ($zoneRows as $zr) {
    $mapZones[] = array_merge($zr, zone_risk($pdo, $zr['id']));
}
$mapReports = $pdo->query("SELECT l.id,l.zona_id,l.tanggal_kejadian,l.status,l.deskripsi,s.nama_satwa,z.nama_zona
    FROM laporan l
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.jenis='penampakan' AND l.status IN('Baru','Terverifikasi','Dalam Penanganan')
    ORDER BY l.created_at DESC")->fetchAll();
render_peta_zona($mapZones, $mapReports, 'Peta Visualisasi Risiko dan Laporan Aktif');
?>
<div class="stats">
<div class="stat">
<span>Perlu verifikasi</span><b><?= $pending ?></b>
</div>
<div class="stat<?= $late ? ' stat-alert' : '' ?>">
<span>Menunggu lebih dari <?= BATAS_MENUNGGU_JAM ?> jam</span><b><?= $late ?></b>
</div>
<div class="stat">
<span>Terverifikasi, belum ditangani</span><b><?= $verified ?></b>
</div>
<div class="stat">
<span>Dalam penanganan</span><b><?= $handling ?></b>
</div>
<div class="stat">
<span>Prioritas tinggi</span><b><?= $high ?></b>
</div>
<div class="stat">
<span>Selesai hari ini</span><b><?= $doneToday ?></b>
</div>
</div>
<div class="feature-grid">
<a class="feature" href="laporan.php"><span>LANGKAH 1</span>
<h3>Verifikasi laporan →</h3>
<p>Periksa bukti, zona, deskripsi, lalu verifikasi atau berikan alasan penolakan.</p>
</a><a class="feature" href="penanganan.php"><span>LANGKAH 2</span>
<h3>Catat penanganan →</h3>
<p>Catat tindakan lapangan, perkembangan, dan penyelesaian laporan.</p>
</a><a class="feature" href="statistik.php"><span>MONITORING</span>
<h3>Pantau zona →</h3>
<p>Lihat distribusi laporan per zona untuk membantu menentukan prioritas.</p>
</a>
</div>
<section class="content-card">
<div class="section-head">
<div>
<h2>Daftar kerja petugas</h2>
<p class="muted">Laporan baru diprioritaskan. Satwa berbobot risiko tinggi ditampilkan lebih dahulu.</p>
</div>
<a class="btn btn-primary" href="laporan.php">Buka antrean</a>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>ID / tanggal</th>
<th>Zona</th>
<th>Jenis / satwa</th>
<th>Risiko</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php foreach ($recent as $r): ?>
<tr>
<td>#<?= (int)$r['id'] ?> · <?= e($r['tanggal_kejadian']) ?></td>
<td><?= e($r['nama_zona']) ?></td>
<td><?= e($r['nama_satwa'] ?: $r['jenis']) ?>
<br>
<small><?= e($r['deskripsi']) ?></small>
</td>
<td><?php if ((int)$r['bobot_risiko'] >= 3): ?><span class="badge badge-danger">Prioritas tinggi</span><?php elseif ((int)$r['bobot_risiko'] >= 2): ?><span class="badge badge-warning">Perlu perhatian</span><?php else: ?><span class="badge">Normal</span><?php endif; ?></td>
<td>
<div class="cell-badges">
<span class="badge"><?= e($r['status'] ?? '') ?></span><?= menunggu_badge($r['status'], $r['created_at']) ?>
</div>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$recent): ?><tr><td colspan="5">Tidak ada laporan aktif. Antrean bersih!</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php layout_footer(); ?>
