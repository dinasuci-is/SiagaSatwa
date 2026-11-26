<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
if (current_user()) {
    go('../' . current_user()['role'] . '/index.php');
}
$zones = $pdo->query("SELECT id,nama_zona,desa FROM zona ORDER BY nama_zona")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!rate_limit_hit('reg|' . client_ip(), 5, 900)) {
        security_log('register_rate_limited');
        flash('Terlalu banyak pendaftaran dari jaringan Anda. Coba lagi beberapa menit lagi.', 'error');
        go('register.php');
    }
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $zone = (int)($_POST['zona_id'] ?? 0);

    $zoneExists = false;
    if ($zone > 0) {
        $zq = $pdo->prepare('SELECT COUNT(*) FROM zona WHERE id = ?');
        $zq->execute([$zone]);
        $zoneExists = (bool)$zq->fetchColumn();
    }

    $passErr = validate_password_policy($pass);
    if (!$nama
        || mb_strlen($nama) > 120
        || mb_strlen($email) > 150
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !$zoneExists) {
        flash('Lengkapi data nama, email, dan zona yang valid.', 'error');
    } elseif ($passErr !== null) {
        flash($passErr, 'error');
    } else {
        try {
            $q = $pdo->prepare("INSERT INTO users(nama,email,password,role,zona_id) VALUES(?,?,?,'warga',?)");
            $q->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT), $zone]);
            security_log('register_success', ['email' => $email, 'zona_id' => $zone]);
            flash('Pendaftaran berhasil. Silakan masuk.');
            go('login.php');
        } catch (PDOException $e) {
            flash('Email sudah digunakan atau data tidak valid.', 'error');
        }
    }
}
layout_header('Daftar warga');
?>
<div class="auth-card">
<h2>Buat akun warga</h2>
<p class="muted">Pilih zona tempat tinggal agar peringatan yang diterima relevan.</p>
<form method="post"><?= csrf_field() ?><label>Nama lengkap</label>
<input name="nama" maxlength="120" required>
<label>Email</label>
<input type="email" name="email" maxlength="150" autocomplete="email" required>
<label>Zona tempat tinggal</label>
<select name="zona_id" required>
<option value="">Pilih zona</option>
<?php foreach ($zones as $z): ?>
<option value="<?= (int)$z['id'] ?>"><?= e($z['nama_zona'] . ' — ' . $z['desa']) ?></option>
<?php endforeach; ?>
</select>
<label>Password (minimal 8 karakter)</label>
<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
<button class="btn btn-primary full">Buat akun</button>
</form>
</div>
<?php layout_footer(); ?>
