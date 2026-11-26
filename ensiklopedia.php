<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$term = trim($_GET['q'] ?? '');
$escapedTerm = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
$q = $pdo->prepare("SELECT * FROM satwa WHERE nama_satwa LIKE ? ESCAPE '\\\\' OR nama_ilmiah LIKE ? ESCAPE '\\\\' ORDER BY nama_satwa");
$q->execute(['%' . $escapedTerm . '%', '%' . $escapedTerm . '%']);
$rows = $q->fetchAll();
layout_header('Ensiklopedia Satwa', 'Info Satwa');
?>
<div class="content-card">
<form method="get" class="searchbar">
<input name="q" placeholder="Cari nama satwa..." value="<?= e($term) ?>">
<button class="btn btn-primary">Cari</button>
</form>
<div class="public-grid">
<?php foreach ($rows as $a): ?><article class="zone-card">
<?php if (!empty($a['foto'])): ?><img class="animal-photo" src="<?= e($a['foto']) ?>" alt="Foto <?= e($a['nama_satwa']) ?>" loading="lazy">
<?php else: ?>
<div class="animal-photo animal-photo-placeholder" role="img" aria-label="Foto <?= e($a['nama_satwa']) ?> belum tersedia">Foto belum tersedia</div>
<?php endif; ?>
<span class="pill"><?= e($a['status_perlindungan']) ?></span>
<h2><?= e($a['nama_satwa']) ?></h2>
<i><?= e($a['nama_ilmiah'] ?? '') ?></i>
<p><?= e($a['habitat'] ?? 'Informasi habitat belum tersedia.') ?></p>
<a href="satwa-detail.php?id=<?= (int)$a['id'] ?>">Lihat profil →</a>
</article>
<?php endforeach; ?></div>
<?php if (!$rows): ?><p>Satwa tidak ditemukan.</p><?php endif; ?>
</div>
<?php layout_footer(); ?>
