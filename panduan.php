<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$articles = $pdo->query('SELECT id,judul,kategori,ringkasan,created_at FROM artikel ORDER BY created_at DESC')->fetchAll();
layout_header('Panduan dan Edukasi', 'Info Layanan');
?>
<div class="content-card">
<h2>Sebelum bertemu satwa</h2>
<ul>
<li>Jaga kebersihan lingkungan dan amankan sumber makanan.</li>
<li>Hindari memasuki habitat atau area yang sedang ditutup petugas.</li>
<li>Kenali kontak petugas konservasi di wilayahmu.</li>
</ul>
<h2>Saat melihat satwa</h2>
<ul>
<li>Jangan mendekat, mengejar, memberi makan, atau memprovokasi.</li>
<li>Jaga jarak dan bergerak menuju tempat aman tanpa menghalangi jalur satwa.</li>
<li>Jangan mencoba menangani satwa sendiri.</li>
</ul>
<h2>Setelah kejadian</h2>
<ul>
<li>Laporkan lokasi dan waktu kejadian melalui SiagaSatwa.</li>
<li>Jika ada kerusakan, dokumentasikan dari tempat aman.</li>
<li>Hubungi petugas melalui halaman Kontak Darurat.</li>
</ul>
</div>
<section id="artikel"><div class="section-head"><h2>Artikel edukasi</h2></div><div class="public-grid">
<?php foreach ($articles as $r): ?>
<article class="content-card">
<span class="pill"><?= e($r['kategori']) ?></span>
<h3><?= e($r['judul']) ?></h3>
<p><?= e($r['ringkasan']) ?></p>
<small><?= e($r['created_at']) ?></small>
<p>
<a href="artikel-detail.php?id=<?= (int)$r['id'] ?>">Baca selengkapnya →</a>
</p>
</article>
<?php endforeach; ?>
<?php if (!$articles): ?><p class="muted">Belum ada artikel.</p><?php endif; ?>
</div></section>
<section id="faq" class="content-card"><h2>Pertanyaan umum</h2>
<details><summary>Apakah harus login untuk melihat status zona?</summary>
<p>Tidak. Status zona dapat dilihat publik tanpa login.</p>
</details>
<details><summary>Apakah laporan langsung memengaruhi risiko?</summary>
<p>Ya. Laporan penampakan berstatus Baru, Terverifikasi, atau Dalam Penanganan dihitung selama laporan masih aktif, tanpa batas umur otomatis. Laporan Selesai dan Ditolak tidak dihitung sebagai ancaman aktif. Laporan Baru tetap dihitung sebagai peringatan dini, dengan label belum terverifikasi.</p>
</details>
<details><summary>Bagaimana saya tahu laporan sudah ditangani?</summary>
<p>Buka menu Laporan Saya untuk melihat status dan catatan tindakan petugas sampai Selesai.</p>
</details>
<details><summary>Apakah semua laporan langsung diverifikasi?</summary>
<p>Laporan baru diperiksa petugas. Laporan penampakan yang belum ditolak tetap dihitung untuk peringatan dini.</p>
</details>
</section>
<?php layout_footer(); ?>
