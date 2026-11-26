<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$zones = $pdo->query("SELECT * FROM zona ORDER BY nama_zona")->fetchAll();
$rows = [];
foreach ($zones as $zone) {
    $rows[] = array_merge($zone, zone_risk($pdo, $zone['id']));
}
layout_header('Status Risiko Zona', 'Status Zona');
require_once 'includes/peta_zona.php';
$mapReports = $pdo->query("SELECT l.id,l.zona_id,l.tanggal_kejadian,l.status,l.deskripsi,s.nama_satwa,z.nama_zona
    FROM laporan l
    JOIN zona z ON z.id=l.zona_id
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.jenis='penampakan' AND l.status IN('Baru','Terverifikasi','Dalam Penanganan')
    ORDER BY l.created_at DESC")->fetchAll();
render_peta_zona($rows, $mapReports, 'Peta Visualisasi Risiko Berbasis Zona');
?>
<div class="content-card">
 <p class="muted">Status risiko dihitung dari akumulasi bobot laporan penampakan aktif. Laporan Baru, Terverifikasi, dan Dalam Penanganan dihitung; laporan Selesai atau Ditolak tidak dihitung. Pemetaan ini bersifat visualisasi zona, bukan titik GPS.</p>
 <div class="public-grid">
<?php foreach ($rows as $r): [$level, $color, $desc] = $r['risiko']; ?>
 <article class="zone-card">
 <span class="risk-badge <?= $color ?>"><?= e($level) ?></span>
 <h2>
 <a href="zona-detail.php?id=<?= (int)$r['id'] ?>"><?= e($r['nama_zona']) ?></a>
 </h2>
 <p><?= e($r['desa']) ?></p>
 <strong>Skor ancaman aktif: <?= $r['skor'] ?></strong>
 <p><?= e($desc) ?></p>
 <div class="zone-priority">Prioritas pemantauan: <b><?= e($r['prioritas']) ?></b>
 </div>
 <small><?= (int)$r['jumlah'] ?> laporan penampakan aktif</small>
 </article>
<?php endforeach; ?>
 </div>
</div>
<?php layout_footer(); ?>
