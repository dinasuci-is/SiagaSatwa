<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role('admin');
$users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$warga = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='warga'")->fetchColumn();
$petugas = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='petugas'")->fetchColumn();
$reports = (int)$pdo->query("SELECT COUNT(*) FROM laporan")->fetchColumn();
$pending = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Baru'")->fetchColumn();
$handling = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Dalam Penanganan'")->fetchColumn();
$late = jumlah_terlambat($pdo);
$zones = (int)$pdo->query("SELECT COUNT(*) FROM zona")->fetchColumn();
$animals = (int)$pdo->query("SELECT COUNT(*) FROM satwa")->fetchColumn();
$zoneRows = $pdo->query('SELECT * FROM zona ORDER BY nama_zona')->fetchAll();
$zoneStats = [];
foreach ($zoneRows as $zr) {
    $zoneStats[] = array_merge($zr, zone_risk($pdo, $zr['id']));
}
$recent = $pdo->query("SELECT l.id,l.created_at,l.tanggal_kejadian,l.jenis,l.status,l.deskripsi,z.nama_zona,u.nama,s.nama_satwa
    FROM laporan l
    JOIN users u ON u.id=l.user_id
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    ORDER BY l.created_at DESC
    LIMIT 7")->fetchAll();
layout_header('Dashboard admin', 'Dashboard');
require_once '../includes/peta_zona.php';
$mapReports = $pdo->query("SELECT l.id,l.zona_id,l.tanggal_kejadian,l.status,l.deskripsi,s.nama_satwa,z.nama_zona
    FROM laporan l
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.jenis='penampakan' AND l.status IN('Baru','Terverifikasi','Dalam Penanganan')
    ORDER BY l.created_at DESC")->fetchAll();
?>
<div class="stats">
<div class="stat">
<span>Total pengguna</span><b><?= $users ?></b><small><?= $warga ?> warga · <?= $petugas ?> petugas</small>
</div>
<div class="stat">
<span>Total laporan</span><b><?= $reports ?></b>
</div>
<div class="stat">
<span>Zona terdaftar</span><b><?= $zones ?></b>
</div>
<div class="stat">
<span>Data satwa</span><b><?= $animals ?></b>
</div>
</div>
<section class="content-card">
<div class="section-head">
<div>
<h2>Ringkasan operasional</h2>
<p class="muted">Pantau kondisi sistem dan progres seluruh laporan.</p>
</div>
<a class="btn btn-outline" href="../petugas/statistik.php">Lihat statistik lengkap</a>
</div>
<div class="stats">
<div class="stat">
<span>Baru</span><b><?= $pending ?></b>
</div>
<div class="stat<?= $late ? ' stat-alert' : '' ?>">
<span>Menunggu lebih dari <?= BATAS_MENUNGGU_JAM ?> jam</span><b><?= $late ?></b>
</div>
<div class="stat">
<span>Dalam penanganan</span><b><?= $handling ?></b>
</div>
</div>
</section>
<?php render_peta_zona($zoneStats, $mapReports, 'Peta Monitoring Seluruh Zona'); ?>
<section class="content-card">
<div class="section-head">
<div>
<h2>Aktivitas laporan terbaru</h2>
<p class="muted">Data laporan lintas zona untuk pemantauan admin.</p>
</div>
<a class="btn btn-outline" href="../petugas/laporan.php">Buka antrean</a>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>ID</th>
<th>Pelapor</th>
<th>Zona</th>
<th>Satwa/jenis</th>
<th>Status</th>
<th>Dibuat</th>
</tr>
</thead>
<tbody>
<?php foreach ($recent as $r): ?>
<tr>
<td>#<?= (int)$r['id'] ?></td>
<td><?= e($r['nama']) ?></td>
<td><?= e($r['nama_zona']) ?></td>
<td><?= e($r['nama_satwa'] ?: $r['jenis']) ?></td>
<td>
<div class="cell-badges">
<span class="badge"><?= e($r['status']) ?></span><?= menunggu_badge($r['status'], $r['created_at']) ?>
</div>
</td>
<td><?= e($r['created_at']) ?>
<br>
<small><?= e(waktu_lalu($r['created_at'])) ?></small>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$recent): ?><tr><td colspan="6">Belum ada laporan masuk.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php layout_footer(); ?>
