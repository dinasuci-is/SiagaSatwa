<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$q = $pdo->prepare('SELECT * FROM artikel WHERE id=?');
$q->execute([(int)($_GET['id'] ?? 0)]);
$a = $q->fetch();
if (!$a) {
    http_response_code(404);
    exit('Artikel tidak ditemukan');
}
layout_header($a['judul'], 'Info Layanan');
?>
<p>
<a href="panduan.php#artikel">← Kembali ke Panduan dan Edukasi</a>
</p>
<article class="content-card">
<span class="pill"><?= e($a['kategori']) ?></span>
<p class="muted"><?= e($a['created_at']) ?></p>
<h2><?= e($a['judul']) ?></h2>
<p><?= nl2br(e($a['isi'])) ?></p>
</article>
<?php layout_footer(); ?>
