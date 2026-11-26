<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role(['petugas', 'admin']);

// Status laporan
$statuses = ['Baru', 'Terverifikasi', 'Dalam Penanganan', 'Selesai', 'Ditolak'];
$statusRows = array_fill_keys($statuses, 0);
foreach ($pdo->query("SELECT status,COUNT(*) jumlah FROM laporan GROUP BY status")->fetchAll() as $r) {
    $statusRows[$r['status']] = (int)$r['jumlah'];
}
$total = array_sum($statusRows);
$aktif = $statusRows['Baru'] + $statusRows['Terverifikasi'] + $statusRows['Dalam Penanganan'];
$late = jumlah_terlambat($pdo);

// Penampakan aktif per zona (angka sama dengan yang dipakai skor risiko)
$zones = [];
foreach ($pdo->query('SELECT * FROM zona ORDER BY nama_zona')->fetchAll() as $zr) {
    $newQ = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE zona_id=? AND jenis='penampakan' AND status='Baru'");
    $newQ->execute([$zr['id']]);
    $zones[] = array_merge($zr, zone_risk($pdo, $zr['id']), ['baru' => (int)$newQ->fetchColumn()]);
}
$maxZone = max(array_merge([1], array_column($zones, 'jumlah')));

// Satwa berisiko tinggi yang masih aktif (kompatibel dengan ONLY_FULL_GROUP_BY)
$high = $pdo->query("SELECT COALESCE(s.nama_satwa,'Satwa tidak diketahui') satwa,COUNT(*) jumlah
    FROM laporan l
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.status IN('Baru','Terverifikasi','Dalam Penanganan') AND COALESCE(l.bobot_risiko_snapshot,s.bobot_risiko,1)>=3 AND l.jenis='penampakan'
    GROUP BY l.satwa_id, s.nama_satwa
    ORDER BY jumlah DESC")->fetchAll();

// Tindakan petugas, satwa terbanyak, tren bulanan (kompatibel dengan ONLY_FULL_GROUP_BY)
$actions = $pdo->query("SELECT jenis_tindakan,COUNT(*) jumlah
    FROM penanganan
    GROUP BY jenis_tindakan
    ORDER BY jumlah DESC")->fetchAll();
$animals = $pdo->query("SELECT s.nama_satwa,COUNT(l.id) jumlah
    FROM satwa s
    LEFT
    JOIN laporan l ON l.satwa_id=s.id AND l.jenis='penampakan'
    GROUP BY s.id, s.nama_satwa
    ORDER BY jumlah DESC
    LIMIT 8")->fetchAll();
$months = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') bulan,COUNT(*) jumlah
    FROM laporan
    WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY bulan")->fetchAll();

function stat_bar($label, $value, $max, $sub = '') {
    $w = $max > 0 ? max($value > 0 ? 2 : 0, min(100, $value / $max * 100)) : 0;
    return '<div class="bar-row"><span>'
        . e($label)
        . ($sub !== ''
        ? '<small>'
        . e($sub)
        . '</small>'
        : '')
        . '</span><div class="bar-track"><div class="bar-fill" style="width:'
        . round($w, 1)
        . '%"></div></div><b>'
        . (int)$value
        . '</b></div>';
}

layout_header('Statistik', 'Statistik');
?>
<div class="stats">
  <div class="stat"><span>Total laporan</span><b><?= $total ?></b></div>
  <div class="stat"><span>Laporan aktif</span><b><?= $aktif ?></b></div>
  <div class="stat<?= $late ? ' stat-alert' : '' ?>">
  <span>Menunggu lebih dari <?= BATAS_MENUNGGU_JAM ?> jam</span><b><?= $late ?></b>
  </div>
  <div class="stat"><span>Selesai</span><b><?= $statusRows['Selesai'] ?></b></div>
</div>

<div class="content-card"><h2>Distribusi status laporan</h2>
<?php foreach ($statusRows as $label => $count) echo stat_bar($label, $count, max(1, $total)); ?>
</div>

<div class="content-card"><h2>Penampakan aktif per zona</h2>
<p class="muted">Penampakan aktif adalah laporan penampakan berstatus Baru, Terverifikasi, atau Dalam Penanganan; angka ini sama dengan yang dipakai untuk skor risiko zona.</p>
<?php
foreach ($zones as $z) echo stat_bar($z['nama_zona'], $z['jumlah'], $maxZone, $z['risiko'][0]
     . ' · skor '
     . $z['skor']
     . ' · '
     . $z['baru']
     . ' belum diverifikasi'); ?>
</div>

<div class="content-card"><h2>Satwa berisiko tinggi yang masih aktif</h2>
<?php foreach ($high as $r) echo stat_bar($r['satwa'], $r['jumlah'], max(1, max(array_column($high, 'jumlah')))); ?>
<?php if (!$high): ?><p class="muted">Tidak ada laporan satwa berisiko tinggi yang aktif.</p><?php endif; ?>
</div>

<div class="content-card"><h2>Satwa paling sering dilaporkan</h2>
<?php foreach ($animals as $r) echo stat_bar($r['nama_satwa'], $r['jumlah'], max(1, max(array_column($animals, 'jumlah')))); ?>
<?php if (!$animals): ?><p class="muted">Belum ada data penampakan.</p><?php endif; ?>
</div>

<div class="content-card"><h2>Jenis tindakan petugas</h2>
<?php foreach ($actions as $r) echo stat_bar($r['jenis_tindakan'], $r['jumlah'], max(1, max(array_column($actions, 'jumlah')))); ?>
<?php if (!$actions): ?><p class="muted">Belum ada tindakan penanganan yang dicatat.</p><?php endif; ?>
</div>

<div class="content-card"><h2>Tren laporan 6 bulan terakhir</h2>
<?php foreach ($months as $m) echo stat_bar($m['bulan'], $m['jumlah'], max(1, max(array_column($months, 'jumlah')))); ?>
<?php if (!$months): ?><p class="muted">Belum ada laporan dalam periode ini.</p><?php endif; ?>
</div>
<?php layout_footer(); ?>
