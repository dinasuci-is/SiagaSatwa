<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
if (current_user()) {
    go('../' . current_user()['role'] . '/index.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $lockedUntil = (int)($_SESSION['login_locked_until'] ?? 0);
    $emailIn = trim($_POST['email'] ?? '');
    $ip = client_ip();
    $keyE = 'e|' . strtolower($emailIn) . '|' . $ip;
    $keyI = 'i|' . $ip;
    if ($lockedUntil > time() || throttle_wait($keyE) > 0 || throttle_wait($keyI) > 0) {
        security_log('login_throttled', ['email' => $emailIn]);
        flash('Terlalu banyak percobaan. Coba lagi beberapa menit kemudian.', 'error');
    } else {
        $q = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $q->execute([$emailIn]);
        $u = $q->fetch();
        $passIn = (string)($_POST['password'] ?? '');
        if ($u && strlen($passIn) <= 72 && password_verify($passIn, $u['password'])) {
            unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
            throttle_clear($keyE);
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'      => $u['id'],
                'nama'    => $u['nama'],
                'email'   => $u['email'],
                'role'    => $u['role'],
                'zona_id' => $u['zona_id']
            ];
            $_SESSION['auth_sig'] = user_auth_sig($u['id'], $u['password']);
            $_SESSION['last_activity'] = time();
            security_log('login_success', ['uid' => $u['id'], 'role' => $u['role']]);
            go('../' . $u['role'] . '/index.php');
        } else {
            $_SESSION['login_attempts'] = (int)($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_locked_until'] = time() + 600;
                $_SESSION['login_attempts'] = 0;
            }
            throttle_fail($keyE, 5);
            throttle_fail($keyI, 20);
            security_log('login_failed', ['email' => $emailIn]);
            flash('Email atau password tidak sesuai.', 'error');
        }
    }
}
layout_header('Masuk ke akun');
?>
<div class="auth-card">
    <h2>Selamat datang kembali</h2>
    <p class="muted">Masuk untuk melihat informasi sesuai peran Anda.</p>
    <form method="post">
        <?= csrf_field() ?>
        <label>Email</label>
        <input type="email" name="email" autocomplete="email" required>
        <label>Password</label>
        <input type="password" name="password" maxlength="72" autocomplete="current-password" required>
        <button class="btn btn-primary full">Masuk</button>
    </form>
    <p class="muted center">Belum punya akun? <a href="register.php">Daftar sebagai warga</a></p>
</div>
<?php layout_footer(); ?>
