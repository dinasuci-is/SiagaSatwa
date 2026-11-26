<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
layout_header('Lindungi warga, jaga satwa', 'Beranda');
$stats = $pdo->query("SELECT (SELECT COUNT(*)
    FROM laporan
    WHERE created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)) laporan7,(SELECT COUNT(*)
    FROM laporan
    WHERE status='Selesai') selesai")->fetch();
$zoneRows = $pdo->query('SELECT * FROM zona ORDER BY nama_zona')->fetchAll();
$alerts = [];
$riskZoneCount = 0;
foreach ($zoneRows as $zr) {
    $riskData = zone_risk($pdo, $zr['id']);
    if ($riskData['skor'] > 0) {
        $alerts[] = array_merge($zr, $riskData);
        $riskZoneCount++;
    }
}
usort($alerts, fn($a, $b) => $b['skor'] <=> $a['skor']);
$alerts = array_slice($alerts, 0, 5);
$stats['zona_risiko'] = $riskZoneCount;
$latestArticles = $pdo->query("SELECT id,judul,kategori,ringkasan FROM artikel ORDER BY created_at DESC LIMIT 3")->fetchAll();
?>
<section class="hero">
 <div class="hero-copy">
 <span class="pill">KOLABORASI WARGA & KONSERVASI</span>
 <h2>Keselamatan warga dan kelestarian satwa, <em>dimulai dari informasi.</em>
 </h2>
 <p>Laporkan penampakan atau kerusakan, pantau peringatan zona, dan ikuti tindak lanjut petugas melalui satu sistem yang terhubung.</p>
 <div class="hero-actions">
 <a class="btn btn-primary" href="auth/register.php">Mulai Melapor</a>
 <a class="btn btn-outline" href="auth/login.php">Masuk ke SiagaSatwa</a>
 </div>
 <div class="hero-note">Tanpa aplikasi tambahan · Berbasis zona · Terdata</div>
 </div>
 <div class="hero-art">
 <div class="sun">
 </div>
 <div class="hill hill1">
 </div>
 <div class="hill hill2">
 </div>
 <div class="forest">♧　♧　♧　♧</div>
 <div class="animal">🐘</div>
 <div class="art-caption">Hidup berdampingan dengan alam</div>
 </div>
</section>
<section class="stats-grid">
<div class="stat-card">
<span>Laporan 7 hari terakhir</span><strong><?= $stats['laporan7'] ?></strong>
</div>
<div class="stat-card">
<span>Zona dengan ancaman aktif</span><strong><?= $stats['zona_risiko'] ?></strong>
</div>
<div class="stat-card">
<span>Laporan selesai ditangani</span><strong><?= $stats['selesai'] ?></strong>
</div>
<div class="stat-card">
<span>Zona terpantau</span><strong><?= $pdo->query("SELECT COUNT(*) FROM zona")->fetchColumn() ?></strong>
</div>
</section>
<section class="feature-grid">
<article class="feature">
<span>01 / DETEKSI</span>
<h3>Laporkan lebih cepat</h3>
<p>Catat penampakan atau kerusakan agar informasi dapat ditindaklanjuti petugas.</p>
</article>
<article class="feature">
<span>02 / PERINGATAN</span>
<h3>Waspada berbasis zona</h3>
<p>Skor risiko diperbarui dari seluruh laporan penampakan yang masih aktif.</p>
</article>
<article class="feature">
<span>03 / PERLINDUNGAN</span>
<h3>Penanganan terpantau</h3>
<p>Warga dapat memantau verifikasi dan tindakan petugas hingga laporan selesai.</p>
</article>
</section>
<section class="content-card">
<div class="section-head">
<div>
<h2>Peringatan zona aktif</h2>
<p class="muted">Zona dengan laporan penampakan yang masih aktif.</p>
</div>
<a href="status-zona.php">Semua zona →</a>
</div>
<div class="public-grid">
<?php foreach ($alerts as $a): [$level, $color, $desc] = $a['risiko']; ?>
<article class="zone-card">
<span class="risk-badge <?= $color ?>"><?= e($level) ?></span>
<h3><?= e($a['nama_zona']) ?></h3>
<p><?= e($a['desa']) ?></p>
<b>Skor <?= $a['skor'] ?></b>
<p><?= e($desc) ?></p>
<a href="zona-detail.php?id=<?= (int)$a['id'] ?>">Lihat detail →</a>
</article>
<?php endforeach; ?>
<?php if (!$alerts): ?>
<p class="muted">Belum ada peringatan aktif. Tetap waspada dan laporkan penampakan dari tempat aman.</p>
<?php endif; ?>
</div></section>
<section class="content-card"><h2>Artikel terbaru</h2><div class="public-grid">
<?php foreach ($latestArticles as $a): ?>
<article>
<span class="pill"><?= e($a['kategori']) ?></span>
<h3><?= e($a['judul']) ?></h3>
<p><?= e($a['ringkasan']) ?></p>
<a href="artikel-detail.php?id=<?= (int)$a['id'] ?>">Baca artikel →</a>
</article>
<?php endforeach; ?>
</div></section>
<section class="content-card">
<h2>Jelajahi SiagaSatwa</h2>
<div class="quick-links">
<a href="status-zona.php">Pantau Status Zona</a>
<a href="ensiklopedia.php">Kenali Satwa</a>
<a href="panduan.php">Panduan dan Edukasi</a>
<a href="kontak.php">Kontak Darurat</a>
</div>
</section>
<div class="notice">
<strong>Catatan keselamatan</strong>
<p>Jangan mendekati, mengejar, atau mencoba menangani satwa liar. Jaga jarak aman dan hubungi petugas berwenang.</p>
</div>
<?php layout_footer(); ?>
