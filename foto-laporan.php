<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$q = $pdo->prepare('SELECT user_id, foto FROM laporan WHERE id = ?');
$q->execute([$id]);
$row = $q->fetch();

if (!$row || empty($row['foto'])) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$u = current_user();
if (!in_array($u['role'], ['admin', 'petugas'], true) && (int)$row['user_id'] !== (int)$u['id']) {
    security_log('unauthorized_photo_access', ['laporan_id' => $id]);
    http_response_code(403);
    exit('403 — Akses tidak diizinkan.');
}

$foto = (string)$row['foto'];
$prefix = 'uploads/laporan/';
if (!str_starts_with($foto, $prefix)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}
$rel = substr($foto, strlen($prefix));
if ($rel === '' || basename($rel) !== $rel) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$full = __DIR__ . '/uploads/laporan/' . $rel;
if (!is_file($full)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($full);
$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(403);
    exit('Tipe file tidak valid.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: inline; filename="' . $rel . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
