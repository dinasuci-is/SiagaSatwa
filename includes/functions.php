<?php
date_default_timezone_set('Asia/Jakarta');

const SESSION_IDLE_TIMEOUT = 1800;

function send_security_headers() {
    if (headers_sent()) return;
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' blob: data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

send_security_headers();

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
           || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

function client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? 'cli';
}

function security_log($event, array $context = []) {
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $ht = $dir . '/.htaccess';
    if (is_dir($dir) && !is_file($ht)) {
        @file_put_contents($ht, "Require all denied\n");
    }
    $logFile = $dir . '/security.log';
    if (is_file($logFile) && @filesize($logFile) > 5 * 1024 * 1024) {
        @rename($logFile, $dir . '/security_' . date('Ymd_His') . '.log');
    }
    $clean = [];
    foreach ($context as $k => $v) {
        $clean[$k] = is_scalar($v) || $v === null
            ? str_replace(["\r", "\n"], ' ', (string)$v)
            : json_encode($v);
    }
    $entry = json_encode([
        'ts'    => date('c'),
        'event' => (string)$event,
        'ip'    => client_ip(),
        'uid'   => $_SESSION['user']['id'] ?? null,
        'ctx'   => $clean,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($entry !== false) {
        @file_put_contents($logFile, $entry . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

function throttle_file($key) {
    return sys_get_temp_dir() . '/siagasatwa_throttle_' . sha1($key) . '.json';
}

function throttle_cleanup() {
    if (random_int(1, 50) !== 1) return;
    $pattern = sys_get_temp_dir() . '/siagasatwa_throttle_*.json';
    foreach (glob($pattern) ?: [] as $file) {
        if (@filemtime($file) < time() - 3600) {
            @unlink($file);
        }
    }
}

function throttle_wait($key) {
    $f = throttle_file($key);
    if (!is_file($f)) return 0;
    $d = json_decode((string)@file_get_contents($f), true);
    $until = (int)($d['until'] ?? 0);
    if ($until > time()) return $until - time();
    if (time() - (int)($d['last'] ?? 0) > 3600) {
        @unlink($f);
    }
    return 0;
}

function throttle_fail($key, $max = 5, $lockSeconds = 600) {
    throttle_cleanup();
    $f = throttle_file($key);
    $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : [];
    $d = is_array($d) ? $d : [];
    if (time() - (int)($d['last'] ?? 0) > $lockSeconds) $d = [];
    $d['count'] = (int)($d['count'] ?? 0) + 1;
    $d['last']  = time();
    if ($d['count'] >= $max) {
        $d['until'] = time() + $lockSeconds;
        $d['count'] = 0;
    }
    @file_put_contents($f, json_encode($d), LOCK_EX);
}

function throttle_clear($key) {
    $f = throttle_file($key);
    if (is_file($f)) @unlink($f);
}

function rate_limit_hit($key, $max = 5, $windowSeconds = 900) {
    throttle_cleanup();
    $f = throttle_file('rl|' . $key);
    $now = time();
    $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : [];
    $hits = is_array($d['hits'] ?? null) ? $d['hits'] : [];
    $hits = array_values(array_filter($hits, fn($ts) => (int)$ts > ($now - $windowSeconds)));
    if (count($hits) >= $max) {
        @file_put_contents($f, json_encode(['hits' => $hits, 'last' => $now]), LOCK_EX);
        return false;
    }
    $hits[] = $now;
    @file_put_contents($f, json_encode(['hits' => $hits, 'last' => $now]), LOCK_EX);
    return true;
}

function user_auth_sig($userId, $passwordHash) {
    return hash('sha256', (int)$userId . '|' . (string)$passwordHash);
}

function validate_password_policy($password) {
    $len = strlen((string)$password);
    if ($len < 8 || $len > 72) {
        return 'Password harus 8 sampai 72 karakter.';
    }
    $weak = ['password', 'password123', '12345678', '123456789', 'qwerty123', 'admin123'];
    if (in_array(strtolower($password), $weak, true)) {
        return 'Password terlalu umum. Gunakan kombinasi yang lebih kuat.';
    }
    return null;
}

function destroy_auth_session() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function refresh_session_user() {
    global $pdo;
    if (empty($_SESSION['user']) || !isset($pdo) || !($pdo instanceof PDO)) return;
    $last = (int)($_SESSION['last_activity'] ?? 0);
    if ($last > 0 && (time() - $last) > SESSION_IDLE_TIMEOUT) {
        security_log('session_timeout');
        destroy_auth_session();
        session_start();
        flash('Sesi Anda berakhir karena tidak ada aktivitas. Silakan masuk kembali.', 'error');
        header('Location: ' . base_path() . 'auth/login.php');
        exit;
    }
    $q = $pdo->prepare('SELECT id,nama,email,role,zona_id,password FROM users WHERE id=?');
    $q->execute([(int)$_SESSION['user']['id']]);
    $u = $q->fetch();
    $sigOk = $u && !empty($_SESSION['auth_sig'])
        && hash_equals((string)$_SESSION['auth_sig'], user_auth_sig($u['id'], $u['password']));
    if (!$u || !$sigOk) {
        security_log('session_invalidated', ['reason' => $u ? 'sig_mismatch' : 'user_missing']);
        destroy_auth_session();
        session_start();
        flash('Sesi tidak lagi valid. Silakan masuk kembali.', 'error');
        header('Location: ' . base_path() . 'auth/login.php');
        exit;
    }
    unset($u['password']);
    $_SESSION['user'] = $u;
    $_SESSION['last_activity'] = time();
}

function process_and_save_image($field, $destDir, $webPrefix, $filePrefix, $maxBytes) {
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Foto gagal diunggah. Coba pilih ulang.');
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Sumber file unggahan tidak valid.');
    }
    if ((int)$f['size'] <= 0 || (int)$f['size'] > $maxBytes) {
        $mb = (int)round($maxBytes / (1024 * 1024));
        throw new RuntimeException("Ukuran foto maksimal {$mb} MB.");
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($f['tmp_name']);
    $imageInfo = @getimagesize($f['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || !$imageInfo || ($imageInfo['mime'] ?? '') !== $mime) {
        throw new RuntimeException('File harus berupa gambar JPG, PNG, atau WebP yang valid.');
    }
    $w = (int)($imageInfo[0] ?? 0);
    $h = (int)($imageInfo[1] ?? 0);
    if ($w <= 0 || $h <= 0 || $w > 6000 || $h > 6000) {
        throw new RuntimeException('Dimensi gambar tidak valid atau terlalu besar (maksimal 6000x6000 px).');
    }
    if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
        throw new RuntimeException('Folder penyimpanan foto tidak dapat dibuat.');
    }

    $name = $filePrefix . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destPath = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $name;

    // Re-encode gambar via GD bila tersedia untuk menghapus metadata EXIF (termasuk GPS) dan payload tersembunyi
    $reencoded = false;
    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg') && function_exists('imagejpeg')) {
        $src = @imagecreatefromjpeg($f['tmp_name']);
        if ($src) {
            $dst = imagecreatetruecolor($w, $h);
            imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
            $reencoded = @imagejpeg($dst, $destPath, 88);
            imagedestroy($dst);
            imagedestroy($src);
        }
    } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng') && function_exists('imagepng')) {
        $src = @imagecreatefrompng($f['tmp_name']);
        if ($src) {
            $dst = imagecreatetruecolor($w, $h);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $w, $h, $transparent);
            imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
            $reencoded = @imagepng($dst, $destPath, 6);
            imagedestroy($dst);
            imagedestroy($src);
        }
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp') && function_exists('imagewebp')) {
        $src = @imagecreatefromwebp($f['tmp_name']);
        if ($src) {
            $dst = imagecreatetruecolor($w, $h);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
            $reencoded = @imagewebp($dst, $destPath, 88);
            imagedestroy($dst);
            imagedestroy($src);
        }
    }

    if (!$reencoded) {
        if (!move_uploaded_file($f['tmp_name'], $destPath)) {
            throw new RuntimeException('Foto tidak dapat disimpan di server.');
        }
    }

    return rtrim($webPrefix, '/') . '/' . $name;
}

function delete_uploaded_file($path, $webPrefix) {
    $prefix = rtrim($webPrefix, '/') . '/';
    if (!$path || !str_starts_with($path, $prefix)) {
        return;
    }
    $rel = substr($path, strlen($prefix));
    if ($rel === '' || basename($rel) !== $rel) {
        return;
    }
    $full = dirname(__DIR__) . '/' . $prefix . $rel;
    if (is_file($full)) {
        @unlink($full);
    }
}

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function go($url) {
    $safeUrl = str_replace(["\r", "\n"], '', (string)$url);
    header("Location: $safeUrl");
    exit;
}

function flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function take_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function require_login() {
    if (empty($_SESSION['user'])) go(base_path() . 'auth/login.php');
    refresh_session_user();
}

function require_role($roles) {
    require_login();
    $r = (array)$roles;
    if (!in_array($_SESSION['user']['role'], $r, true)) {
        security_log('forbidden_access', [
            'role' => $_SESSION['user']['role'] ?? 'unknown',
            'uri'  => $_SERVER['REQUEST_URI'] ?? ''
        ]);
        http_response_code(403);
        exit('403 — Akses tidak diizinkan.');
    }
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            security_log('csrf_failed', ['uri' => $_SERVER['REQUEST_URI'] ?? '']);
            http_response_code(419);
            exit('Permintaan tidak valid atau sesi telah berakhir. Muat ulang halaman.');
        }
    }
}

function valid_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date && $date <= date('Y-m-d');
}

function risk_info($score, $maxWeight = 0) {
    $score = (int)$score;
    $maxWeight = (int)$maxWeight;
    if ($maxWeight >= 3 || $score >= 5) {
        return ['Bahaya',
            'danger',
            'Terdapat ancaman tinggi atau akumulasi laporan aktif yang tinggi. Hindari area dan ikuti arahan petugas.'];
    }
    if ($maxWeight >= 2 || $score >= 2) {
        return ['Siaga',
            'warning',
            'Terdapat laporan aktif yang memerlukan kewaspadaan. Hindari area laporan dan ikuti arahan petugas.'];
    }
    if ($score >= 1) {
        return ['Waspada',
            'caution',
            'Terdapat laporan penampakan aktif. Jaga jarak dari satwa dan ikuti panduan keselamatan.'];
    }
    return ['Aman', 'safe', 'Tidak ada laporan penampakan aktif di zona ini.'];
}

function zone_risk(PDO $pdo, $zone, $excludeReport = 0) {
    // Fallback bobot ke 1 jika laporan penampakan aktif belum diketahui jenis satwanya
    $q = $pdo->prepare("SELECT COALESCE(SUM(COALESCE(l.bobot_risiko_snapshot,s.bobot_risiko,1)),0) skor,COALESCE(MAX(COALESCE(l.bobot_risiko_snapshot,s.bobot_risiko,1)),0) bobot_maks,COUNT(*) jumlah
    FROM laporan l
    LEFT
    JOIN satwa s ON s.id=l.satwa_id
    WHERE l.zona_id=? AND l.jenis='penampakan' AND l.status IN('Baru','Terverifikasi','Dalam Penanganan') AND l.id<>?");
    $q->execute([$zone, (int)$excludeReport]);
    $r = $q->fetch() ?: ['skor' => 0, 'bobot_maks' => 0, 'jumlah' => 0];
    $r['skor'] = (int)$r['skor'];
    $r['bobot_maks'] = (int)$r['bobot_maks'];
    $r['jumlah'] = (int)$r['jumlah'];
    $r['risiko'] = risk_info($r['skor'], $r['bobot_maks']);
    $r['prioritas'] = $r['risiko'][0] === 'Bahaya'
        ? 'Tinggi'
        : ($r['risiko'][0] === 'Siaga'
        ? 'Sedang'
        : ($r['risiko'][0] === 'Waspada'
        ? 'Pantau'
        : 'Rendah'));
    return $r;
}

function create_zone_alerts(PDO $pdo, $reportId, $zoneId, $reporterId, $animalName, $riskWeight) {
    if ((int)$riskWeight < 3 || !$animalName) return 0;
    $q = $pdo->prepare("SELECT id FROM users WHERE role='warga' AND zona_id=? AND id<>?");
    $q->execute([$zoneId, $reporterId]);
    $residents = $q->fetchAll(PDO::FETCH_COLUMN);
    if (!$residents) return 0;
    $title = 'Peringatan penampakan satwa di zona Anda';
    $message = 'Ada laporan penampakan '
        . $animalName
        . ' di zona tempat tinggal Anda. Laporan ini belum tentu terverifikasi. Jaga jarak, jangan mendekati atau memprovokasi satwa, dan ikuti arahan petugas.';
    $ins = $pdo->prepare("INSERT IGNORE INTO notifikasi_zona(user_id,laporan_id,tipe,judul,pesan)
    VALUES(?,?,'penampakan',?,?)");
    foreach ($residents as $resident) {
        $ins->execute([(int)$resident, (int)$reportId, $title, $message]);
    }
    return count($residents);
}

const BATAS_MENUNGGU_JAM = 24;

function jam_menunggu($createdAt) {
    $t = strtotime((string)$createdAt);
    return $t ? max(0, (int)floor((time() - $t) / 3600)) : 0;
}

function durasi_label($jam) {
    if ($jam < 1) return 'kurang dari 1 jam';
    if ($jam < 48) return $jam . ' jam';
    $hari = intdiv($jam, 24);
    $sisa = $jam % 24;
    return $hari . ' hari' . ($sisa ? ' ' . $sisa . ' jam' : '');
}

function waktu_lalu($createdAt) {
    $t = strtotime((string)$createdAt);
    if (!$t) return '';
    $m = (int)floor((time() - $t) / 60);
    if ($m < 1) return 'baru saja';
    if ($m < 60) return $m . ' menit lalu';
    if ($m < 1440) return intdiv($m, 60) . ' jam lalu';
    return intdiv($m, 1440) . ' hari lalu';
}

function menunggu_badge($status, $createdAt) {
    if ($status !== 'Baru') return '';
    $jam = jam_menunggu($createdAt);
    if ($jam >= BATAS_MENUNGGU_JAM) {
        return '<span class="badge badge-late" title="Melewati batas '
            . BATAS_MENUNGGU_JAM
            . ' jam">⚠ Menunggu '
            . e(durasi_label($jam))
            . '</span>';
    }
    return '<span class="badge badge-wait">Menunggu ' . e(durasi_label($jam)) . '</span>';
}

function jumlah_terlambat(PDO $pdo) {
    return (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Baru' AND created_at<DATE_SUB(NOW(),INTERVAL "
        . BATAS_MENUNGGU_JAM
        . " HOUR)")->fetchColumn();
}

function paginate($total, $perPage = 10) {
    $total = max(0, (int)$total);
    $perPage = max(1, (int)$perPage);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)($_GET['p'] ?? 1)), $pages);
    return [
        'total'  => $total,
        'per'    => $perPage,
        'pages'  => $pages,
        'page'   => $page,
        'offset' => ($page - 1) * $perPage
    ];
}

function pagination_nav(array $pg) {
    if ($pg['total'] === 0) return '';
    $from = $pg['offset'] + 1;
    $to = min($pg['total'], $pg['offset'] + $pg['per']);
    $out = '<div class="pagination"><span class="pagination-info">Menampilkan '
        . $from
        . '–'
        . $to
        . ' dari '
        . $pg['total']
        . '</span>';
    if ($pg['pages'] > 1) {
        $url = function ($n) {
            $q = $_GET;
            $q['p'] = $n;
            return '?' . e(http_build_query($q));
        };
        $out .= '<nav aria-label="Halaman">';
        $out .= $pg['page'] > 1
            ? '<a href="'
            . $url($pg['page'] - 1)
            . '">‹ Sebelumnya</a>'
            : '<span class="disabled">‹ Sebelumnya</span>';
        $shown = [];
        for ($i = 1; $i <= $pg['pages']; $i++) {
            if ($i === 1 || $i === $pg['pages'] || abs($i - $pg['page']) <= 1) $shown[] = $i;
        }
        $prev = 0;
        foreach ($shown as $i) {
            if ($i - $prev > 1) $out .= '<span class="gap">…</span>';
            $out .= $i === $pg['page']
                ? '<span class="current" aria-current="page">'
                . $i
                . '</span>'
                : '<a href="'
                . $url($i)
                . '">'
                . $i
                . '</a>';
            $prev = $i;
        }
        $out .= $pg['page'] < $pg['pages']
            ? '<a href="'
            . $url($pg['page'] + 1)
            . '">Berikutnya ›</a>'
            : '<span class="disabled">Berikutnya ›</span>';
        $out .= '</nav>';
    }
    return $out . '</div>';
}

const JUDUL_PERINGATAN_BAHAYA = 'Zona Anda naik ke status Bahaya';

function create_danger_alerts(PDO $pdo, $reportId, $zoneId, $reporterId, $levelBefore) {
    $after = zone_risk($pdo, $zoneId)['risiko'][0];
    if ($after !== 'Bahaya' || $levelBefore === 'Bahaya') return 0;
    $q = $pdo->prepare("SELECT id FROM users WHERE role='warga' AND zona_id=? AND id<>?");
    $q->execute([$zoneId, $reporterId]);
    $residents = $q->fetchAll(PDO::FETCH_COLUMN);
    if (!$residents) return 0;
    $message = 'Zona tempat tinggal Anda naik ke status Bahaya karena akumulasi laporan penampakan satwa yang masih aktif. Sebagian laporan belum tentu terverifikasi. Hindari area laporan, jaga jarak dari satwa, dan ikuti arahan petugas.';
    $ins = $pdo->prepare("INSERT IGNORE INTO notifikasi_zona(user_id,laporan_id,tipe,judul,pesan)
    VALUES(?,?,'bahaya',?,?)");
    $sent = 0;
    foreach ($residents as $resident) {
        $ins->execute([(int)$resident, (int)$reportId, JUDUL_PERINGATAN_BAHAYA, $message]);
        $sent += $ins->rowCount();
    }
    return $sent;
}

function jumlah_peringatan_belum_dibaca(PDO $pdo, $userId, $zoneId) {
    $q = $pdo->prepare("SELECT n.tipe,l.status
    FROM notifikasi_zona n
    JOIN laporan l ON l.id=n.laporan_id
    WHERE n.user_id=? AND n.dibaca_at IS NULL");
    $q->execute([(int)$userId]);
    $count = 0;
    $dangerNow = null;
    foreach ($q->fetchAll() as $r) {
        if ($r['tipe'] === 'bahaya') {
            if ($dangerNow === null) {
                $dangerNow = $zoneId ? zone_risk($pdo, (int)$zoneId)['risiko'][0] === 'Bahaya' : false;
            }
            if ($dangerNow) $count++;
        } elseif (in_array($r['status'], ['Baru', 'Terverifikasi', 'Dalam Penanganan'], true)) {
            $count++;
        }
    }
    return $count;
}

function base_path() {
    $root = realpath(__DIR__ . '/..');
    $dir = isset($_SERVER['SCRIPT_FILENAME']) ? realpath(dirname($_SERVER['SCRIPT_FILENAME'])) : false;
    if ($root === false || $dir === false) return '';
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $dir = rtrim(str_replace('\\', '/', $dir), '/');
    if ($dir === $root || strpos($dir . '/', $root . '/') !== 0) return '';
    $depth = substr_count(trim(substr($dir, strlen($root)), '/'), '/') + 1;
    return str_repeat('../', $depth);
}

function layout_header($title, $active = '') {
    $u = current_user();
    $role = $u['role'] ?? 'guest';
    $b = base_path();
    $public = [
        'Beranda'     => $b . 'index.php',
        'Status Zona' => $b . 'status-zona.php',
        'Info Satwa'  => $b . 'ensiklopedia.php'
    ];
    $roleMenus = [];
    $new = 0;
    $handling = 0;
    $unreadAlerts = 0;

    if ($role === 'warga') {
        global $pdo;
        if (!isset($pdo)) require_once __DIR__ . '/../config/database.php';
        $unreadAlerts = jumlah_peringatan_belum_dibaca($pdo, $u['id'], $u['zona_id']);
        $roleMenus = [
            'Dashboard'     => $b . 'warga/index.php',
            '+ Lapor Satwa' => $b . 'warga/laporan_buat.php',
            'Laporan Saya'  => $b . 'warga/laporan.php',
            'Profil'        => $b . 'warga/profil.php'
        ];
    }

    if (in_array($role, ['petugas', 'admin'], true)) {
        global $pdo;
        if (!isset($pdo)) require_once __DIR__ . '/../config/database.php';
        $new = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Baru'")->fetchColumn();
        $handling = (int)$pdo->query("SELECT COUNT(*) FROM laporan WHERE status='Dalam Penanganan'")->fetchColumn();
        $roleMenus = [
            'Dashboard'       => $b . $role . '/index.php',
            'Antrean Laporan' => $b . 'petugas/laporan.php',
            'Penanganan'      => $b . 'petugas/penanganan.php',
            'Statistik'       => $b . 'petugas/statistik.php'
        ];
    }

    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' .
        '<title>'
        . e($title)
        . ' · SiagaSatwa</title><link rel="stylesheet" href="'
        . $b
        . 'assets/css/style.css"></head><body>';
    echo '<header class="topbar"><a class="brand" href="'
        . $b
        . 'index.php"><span class="brandmark">S</span><span>Siaga<span class="brandlight">Satwa</span>' .
        '<small>Waspada bersama, lestari selamanya</small></span></a><nav class="mainnav" id="mainnav">';
    foreach ($public as $n => $url) {
        echo '<a class="navlink '
            . ($active === $n
            ? 'active'
            : '')
            . '" href="'
            . $url
            . '">'
            . e($n)
            . '</a>';
    }
    echo '<div class="navdrop"><button class="navlink navdrop-btn '
        . ($active === 'Info Layanan'
        ? 'active'
        : '')
        . '" type="button" aria-haspopup="true">Info Layanan ▾</button><div class="navdrop-menu">' .
        '<a href="'
        . $b
        . 'panduan.php">Panduan &amp; Edukasi</a><a href="'
        . $b
        . 'kontak.php">Kontak Darurat</a></div></div>';
    foreach ($roleMenus as $n => $url) {
        $badge = $n === 'Antrean Laporan'
            ? ' <span class="navbadge">' . $new . '</span>'
            : ($n === 'Penanganan'
                ? ' <span class="navbadge">' . $handling . '</span>'
                : ($n === 'Dashboard' && $role === 'warga' && $unreadAlerts > 0
                    ? ' <span class="navbadge" title="Peringatan belum dibaca">' . $unreadAlerts . '</span>'
                    : ''));
        echo '<a class="navlink '
            . ($active === $n
            ? 'active'
            : '')
            . '" href="'
            . $url
            . '">'
            . e($n)
            . $badge
            . '</a>';
    }
    if ($role === 'admin') {
        echo '<div class="navdrop"><button class="navlink navdrop-btn '
            . ($active === 'Kelola Data'
            ? 'active'
            : '')
            . '" type="button" aria-haspopup="true">Kelola Data ▾</button><div class="navdrop-menu">' .
            '<a href="'
            . $b
            . 'admin/master.php?t=users">Pengguna</a><a href="'
            . $b
            . 'admin/master.php?t=zona">Zona</a><a href="'
            . $b
            . 'admin/master.php?t=satwa">Satwa</a><a href="'
            . $b
            . 'admin/master.php?t=artikel">Artikel</a><a href="'
            . $b
            . 'admin/master.php?t=kontak_darurat">Kontak Darurat</a></div></div>';
    }
    echo '</nav><div class="topright">'
        . ($u
        ? '<span class="userchip">'
        . e($u['nama'])
        . ' · '
        . e(ucfirst($role))
        . '</span><form method="post" action="'
        . $b
        . 'auth/logout.php" class="inlineform">'
        . csrf_field()
        . '<button class="btn btn-outline btn-sm">Keluar</button></form>'
        : '<a href="'
        . $b
        . 'auth/login.php">Masuk</a><a class="btn btn-primary btn-sm" href="'
        . $b
        . 'auth/register.php">Daftar</a>')
        . '</div></header><main class="publicmain">';
    $f = take_flash();
    if ($f) echo '<div class="alert ' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    echo '<div class="pagehead"><div><div class="eyebrow">SISTEM PERINGATAN DINI DAN PENANGANAN KONFLIK SATWA</div>' .
        '<h1>'
        . e($title)
        . '</h1></div></div>';
}

function layout_footer() {
    $base = base_path();
    echo '</main><script src="' . $base . 'assets/js/app.js"></script></body></html>';
}
