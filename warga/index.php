<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role('warga');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['baca_notifikasi'])) {
    csrf_verify();
    $q = $pdo->prepare("UPDATE notifikasi_zona SET dibaca_at = NOW() WHERE id = ? AND user_id = ?");
    $q->execute([(int)$_POST['baca_notifikasi'], current_user()['id']]);
    go('index.php');
}
$u = current_user();
if ($u['zona_id']) {
    $zoneRisk = zone_risk($pdo, $u['zona_id']);
} else {
    $zoneRisk = ['skor' => 0, 'bobot_maks' => 0, 'jumlah' => 0, 'risiko' => risk_info(0)];
}
$score = $zoneRisk['skor'];
$risk = $zoneRisk['risiko'];
$q = $pdo->prepare("SELECT l.*, s.nama_satwa, z.nama_zona
    FROM laporan l
    LEFT
    JOIN satwa s ON s.id = l.satwa_id
    JOIN zona z ON z.id = l.zona_id
    WHERE l.zona_id = ? AND l.jenis = 'penampakan' AND l.status IN ('Baru', 'Terverifikasi', 'Dalam Penanganan')
    ORDER BY l.created_at DESC
    LIMIT 5");
$q->execute([$u['zona_id']]);
$reports = $q->fetchAll();
$countQuery = $pdo->prepare("SELECT COUNT(*)
    FROM laporan
    WHERE zona_id = ? AND jenis = 'penampakan' AND status IN ('Baru', 'Terverifikasi', 'Dalam Penanganan')");
$countQuery->execute([$u['zona_id']]);
$activeReportCount = (int)$countQuery->fetchColumn();
$mine = $pdo->prepare("SELECT status, COUNT(*) AS jumlah FROM laporan WHERE user_id = ? GROUP BY status");
$mine->execute([$u['id']]);
$statusCounts = ['Baru' => 0, 'Terverifikasi' => 0, 'Dalam Penanganan' => 0, 'Selesai' => 0, 'Ditolak' => 0];
foreach ($mine->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int)$row['jumlah'];
}
$nq = $pdo->prepare("SELECT n.*, l.tanggal_kejadian, l.deskripsi, l.status AS status_laporan, s.nama_satwa, z.nama_zona
    FROM notifikasi_zona n
    JOIN laporan l ON l.id = n.laporan_id
    JOIN zona z ON z.id = l.zona_id
    LEFT
    JOIN satwa s ON s.id = l.satwa_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 5");
$nq->execute([$u['id']]);
$alerts = $nq->fetchAll();
$unread = jumlah_peringatan_belum_dibaca($pdo, $u['id'], $u['zona_id']);
require_once '../includes/peta_zona.php';
$mapZones = [];
if ($u['zona_id']) {
    $zq = $pdo->prepare("SELECT * FROM zona WHERE id = ?");
    $zq->execute([$u['zona_id']]);
    $myZone = $zq->fetch();
    if ($myZone) {
        $mapZones[] = array_merge($myZone, zone_risk($pdo, $u['zona_id']));
    }
}
layout_header('Dashboard warga', 'Dashboard');
?>
<div class="risk-banner <?= e($risk[1]) ?>">
<div>
<span class="eyebrow">TINGKAT RISIKO ZONA ANDA</span>
<h2><?= e($risk[0]) ?></h2>
<p><?= e($risk[2]) ?></p>
</div>
<div class="risk-score">
<b><?= $score ?></b><span>SKOR RISIKO</span>
</div>
</div>
<?php if ($mapZones): render_peta_zona($mapZones, $reports, 'Peta Risiko Zona Tempat Tinggal Anda'); else: ?>
<section class="content-card">
<h2>Peta Risiko Zona</h2>
<p class="empty">Anda belum memiliki zona tempat tinggal. Silakan hubungi petugas untuk memperbarui data zona akun Anda.</p>
</section>
<?php endif; ?>
<div class="stats">
<div class="stat">
<span>Zona tempat tinggal</span>
<b class="stat-small"><?php
$z = $pdo->prepare("SELECT nama_zona FROM zona WHERE id = ?");
$z->execute([$u['zona_id']]);
echo e($z->fetchColumn() ?: 'Belum dipilih'); ?></b>
</div>
<div class="stat">
<span>Penampakan aktif</span><b><?= $activeReportCount ?></b>
</div>
<div class="stat">
<span>Peringatan belum dibaca</span><b><?= $unread ?></b>
</div>
<div class="stat">
<span>Laporan saya aktif</span>
<b><?= $statusCounts['Baru'] + $statusCounts['Terverifikasi'] + $statusCounts['Dalam Penanganan'] ?></b>
</div>
</div>
<div class="feature-grid">
<a class="feature" href="laporan_buat.php"><span>PELAPORAN</span>
<h3>Laporkan satwa →</h3>
<p>Kirim laporan dengan foto, lokasi zona, tanggal, dan deskripsi.</p>
</a><a class="feature" href="laporan.php"><span>PEMANTAUAN</span>
<h3>Laporan saya →</h3>
<p>Pantau verifikasi dan progres tindakan petugas.</p>
</a><a class="feature" href="../status-zona.php"><span>KESELAMATAN</span>
<h3>Informasi zona →</h3>
<p>Lihat status risiko dan panduan keselamatan warga.</p>
</a>
</div>
<section class="content-card">
<div class="section-head">
<div>
<h2>Peringatan zona</h2>
<p class="muted">Peringatan otomatis saat ada laporan satwa berisiko tinggi, atau saat status zona tempat tinggal Anda naik ke Bahaya. Laporan belum tentu terverifikasi.</p>
</div>
</div>
<?php foreach ($alerts as $a): $isDanger = ($a['tipe'] ?? '') === 'bahaya'; $dangerActive = $risk[0] === 'Bahaya'; ?>
<div class="zone-alert <?= empty($a['dibaca_at']) ? 'unread' : '' ?>">
<div>
<span class="alert-label">PERINGATAN ZONA · <?php if ($isDanger): ?><?= $dangerActive ? (empty($a['dibaca_at']) ? 'BAHAYA · BARU' : 'BAHAYA · TERSIMPAN') : 'BERAKHIR' ?><?php elseif ($a['status_laporan'] === 'Ditolak'): ?>DICABUT<?php elseif ($a['status_laporan'] === 'Selesai'): ?>SELESAI<?php else: ?><?= empty($a['dibaca_at']) ? 'BARU' : 'TERSIMPAN' ?><?php endif; ?></span>
<h3><?= e($a['judul']) ?></h3>
<p><?php if ($isDanger): ?><?= $dangerActive ? e($a['pesan']) : 'Status zona Anda sudah turun dari Bahaya. Peringatan ini telah berakhir.' ?><?php elseif ($a['status_laporan'] === 'Ditolak'): ?>Laporan telah ditolak petugas. Peringatan ini tidak lagi aktif.<?php elseif ($a['status_laporan'] === 'Selesai'): ?>Laporan telah selesai ditangani petugas. Peringatan ini sudah berakhir.<?php else: ?><?= e($a['pesan']) ?><?php endif; ?></p>
<small><?= $isDanger ? 'Laporan pemicu: ' : '' ?><?= e($a['nama_satwa'] ?: 'Satwa tidak diketahui') ?> · <?= e($a['nama_zona']) ?> · <?= e($a['status_laporan']) ?> · tanggal kejadian <?= e($a['tanggal_kejadian']) ?></small>
</div>
<?php if (empty($a['dibaca_at'])): ?>
<form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline" name="baca_notifikasi" value="<?= (int)$a['id'] ?>">Tandai dibaca</button>
</form>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$alerts): ?>
<p class="empty">Belum ada peringatan khusus untuk zona Anda. Tetap ikuti panduan keselamatan.</p>
<?php endif; ?>
</section>
<section class="content-card">
<div class="section-head">
<div>
<h2>Aktivitas penampakan terbaru</h2>
<p class="muted">Maksimal 5 laporan penampakan aktif terbaru dari zona Anda.</p>
</div>
<a href="laporan_buat.php" class="btn btn-primary">+ Buat laporan</a>
</div>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Tanggal</th>
<th>Satwa</th>
<th>Deskripsi</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php foreach ($reports as $r): ?>
<tr>
<td><?= e($r['tanggal_kejadian']) ?></td>
<td><?= e($r['nama_satwa'] ?: 'Satwa tidak diketahui') ?></td>
<td><?= e($r['deskripsi']) ?></td>
<td>
<span class="badge"><?= e($r['status']) ?></span>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$reports): ?>
<tr>
<td colspan="4" class="empty">Belum ada laporan penampakan pada zona ini.</td>
</tr>
<?php endif; ?>
</tbody></table></div></section>
<section class="content-card">
<h2>Ringkasan laporan pribadi</h2>
<div class="stats">
<div class="stat">
<span>Baru</span><b><?= $statusCounts['Baru'] ?></b>
</div>
<div class="stat">
<span>Terverifikasi</span><b><?= $statusCounts['Terverifikasi'] ?></b>
</div>
<div class="stat">
<span>Dalam penanganan</span><b><?= $statusCounts['Dalam Penanganan'] ?></b>
</div>
<div class="stat">
<span>Selesai</span><b><?= $statusCounts['Selesai'] ?></b>
</div>
</div>
</section>
<?php layout_footer(); ?>
