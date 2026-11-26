<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role('warga');
$zones = $pdo->query("SELECT * FROM zona ORDER BY nama_zona")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $nama = trim($_POST['nama'] ?? '');
    $zone = (int)($_POST['zona_id'] ?? 0);
    $curPass = (string)($_POST['current_password'] ?? '');
    $newPass = (string)($_POST['new_password'] ?? '');

    $zq = $pdo->prepare('SELECT COUNT(*) FROM zona WHERE id=?');
    $zq->execute([$zone]);
    if ($nama === '' || mb_strlen($nama) > 120 || !$zq->fetchColumn()) {
        flash('Nama atau zona tidak valid.', 'error');
        go('profil.php');
    }

    if ($newPass !== '') {
        $passErr = validate_password_policy($newPass);
        if ($passErr !== null) {
            flash($passErr, 'error');
            go('profil.php');
        }
        $pq = $pdo->prepare('SELECT password FROM users WHERE id=?');
        $pq->execute([current_user()['id']]);
        $hash = (string)$pq->fetchColumn();
        if ($curPass === '' || strlen($curPass) > 72 || !password_verify($curPass, $hash)) {
            security_log('password_change_failed', ['uid' => current_user()['id']]);
            flash('Password saat ini tidak sesuai.', 'error');
            go('profil.php');
        }
        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $q = $pdo->prepare("UPDATE users SET nama=?,zona_id=?,password=? WHERE id=?");
        $q->execute([$nama, $zone, $newHash, current_user()['id']]);
        session_regenerate_id(true);
        $_SESSION['auth_sig'] = user_auth_sig(current_user()['id'], $newHash);
        security_log('password_changed', ['uid' => current_user()['id']]);
    } else {
        $q = $pdo->prepare("UPDATE users SET nama=?,zona_id=? WHERE id=?");
        $q->execute([$nama, $zone, current_user()['id']]);
    }

    $_SESSION['user']['nama'] = $nama;
    $_SESSION['user']['zona_id'] = $zone;
    flash($newPass !== '' ? 'Profil dan password diperbarui.' : 'Profil diperbarui.');
    go('profil.php');
}
layout_header('Profil saya', 'Profil');
?>
<div class="content-card">
<form method="post"><?= csrf_field() ?><label>Nama</label>
<input name="nama" maxlength="120" value="<?= e(current_user()['nama']) ?>" required>
<label>Email</label>
<input value="<?= e(current_user()['email']) ?>" disabled>
<label>Zona tempat tinggal</label>
<select name="zona_id"><?php foreach ($zones as $z): ?>
<option value="<?= (int)$z['id'] ?>" <?= $z['id'] == current_user()['zona_id'] ? 'selected' : '' ?>><?= e($z['nama_zona'] . ' — ' . $z['desa']) ?></option>
<?php endforeach; ?>
</select>
<hr>
<label>Password saat ini (isi hanya jika ingin mengganti password)</label>
<input type="password" name="current_password" maxlength="72" autocomplete="current-password">
<label>Password baru (minimal 8 karakter)</label>
<input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password">
<button class="btn btn-primary">Simpan perubahan</button>
</form>
</div>
<?php layout_footer(); ?>
