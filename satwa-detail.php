<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$q = $pdo->prepare('SELECT * FROM satwa WHERE id = ?');
$q->execute([(int)($_GET['id'] ?? 0)]);
$a = $q->fetch();
if (!$a) {
    http_response_code(404);
    exit('Satwa tidak ditemukan');
}
layout_header('Profil ' . $a['nama_satwa']);
?>
<section class="content-card satwa-detail">
    <div class="satwa-photo">
        <?php if (!empty($a['foto'])): ?>
            <img class="animal-photo detail-photo" src="<?= e($a['foto']) ?>" alt="Foto <?= e($a['nama_satwa']) ?>">
        <?php else: ?>
            <div class="animal-photo animal-photo-placeholder detail-photo">Foto satwa belum tersedia</div>
        <?php endif; ?>
    </div>
    <div class="satwa-info">
        <span class="pill"><?= e($a['status_perlindungan']) ?></span>
        <h2><?= e($a['nama_satwa']) ?></h2>
        <p class="satwa-scientific-name"><i><?= e($a['nama_ilmiah'] ?? '') ?></i></p>
        <h3>Habitat</h3><p><?= nl2br(e($a['habitat'] ?? 'Belum tersedia')) ?></p>
        <h3>Perilaku</h3><p><?= nl2br(e($a['perilaku'] ?? 'Belum tersedia')) ?></p>
        <h3>Tanda kehadiran</h3><p><?= nl2br(e($a['tanda_kehadiran'] ?? 'Belum tersedia')) ?></p>
        <h3>Tips aman</h3><p><?= nl2br(e($a['tips_aman'] ?? 'Jaga jarak dan hubungi petugas.')) ?></p>
    </div>
</section>
<?php layout_footer(); ?>
