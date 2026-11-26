<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$rows = $pdo->query('SELECT k.*,z.nama_zona,z.desa
    FROM kontak_darurat k
    JOIN zona z ON z.id=k.zona_id
    ORDER BY z.nama_zona')->fetchAll();
layout_header('Kontak Darurat', 'Info Layanan');
?>
<div class="notice">
<strong>Jika terjadi konflik satwa</strong>
<p>Utamakan keselamatan, jangan mendekati satwa, dan hubungi petugas berwenang. Dalam keadaan yang mengancam jiwa, hubungi layanan darurat nasional 112.</p>
</div>
<div class="public-grid">
<?php
foreach ($rows as $r): $phone = preg_replace('/[^0-9+]/', '', $r['no_telepon']);
$contoh = stripos($r['nama_kontak'], 'contoh') !== false; ?>
<article class="zone-card">
<h2><?= e($r['nama_zona']) ?></h2>
<p><?= e($r['desa']) ?></p>
<strong><?= e($r['nama_kontak']) ?></strong>
<p><?= e($r['jabatan']) ?></p>
<p><?= e($r['no_telepon']) ?><?php if ($contoh): ?> <span class="badge">Nomor contoh</span><?php endif; ?></p>
<a class="btn btn-primary" href="tel:<?= e($phone) ?>">Hubungi Petugas</a>
</article>
<?php endforeach; ?>
</div>
<?php layout_footer(); ?>
