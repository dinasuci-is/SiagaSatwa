<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role('admin');

$t = $_GET['t'] ?? 'zona';
$allowed = ['users', 'zona', 'satwa', 'artikel', 'kontak_darurat'];
if (!in_array($t, $allowed, true)) {
    $t = 'zona';
}

$meta = [
    'users' => [
        'Pengguna',
        ['nama', 'email', 'role', 'zona_id'],
        ['nama' => 'Nama', 'email' => 'Email', 'role' => 'Peran', 'zona_id' => 'Zona']
    ],
    'zona' => [
        'Zona',
        ['nama_zona', 'desa', 'deskripsi'],
        ['nama_zona' => 'Nama zona', 'desa' => 'Wilayah', 'deskripsi' => 'Deskripsi']
    ],
    'satwa' => [
        'Satwa',
        ['nama_satwa',
            'nama_ilmiah',
            'bobot_risiko',
            'status_perlindungan',
            'habitat',
            'perilaku',
            'tanda_kehadiran',
            'tips_aman'],
        [
            'nama_satwa'          => 'Nama satwa',
            'nama_ilmiah'         => 'Nama ilmiah',
            'bobot_risiko'        => 'Bobot risiko (1–3)',
            'status_perlindungan' => 'Status perlindungan',
            'habitat'             => 'Habitat',
            'perilaku'            => 'Perilaku',
            'tanda_kehadiran'     => 'Tanda kehadiran',
            'tips_aman'           => 'Tips aman'
        ]
    ],
    'artikel' => [
        'Artikel',
        ['judul', 'kategori', 'ringkasan', 'isi'],
        ['judul' => 'Judul', 'kategori' => 'Kategori', 'ringkasan' => 'Ringkasan', 'isi' => 'Isi artikel']
    ],
    'kontak_darurat' => [
        'Kontak darurat',
        ['zona_id', 'nama_kontak', 'jabatan', 'no_telepon'],
        ['zona_id' => 'Zona',
            'nama_kontak' => 'Nama kontak',
            'jabatan' => 'Jabatan',
            'no_telepon' => 'Nomor telepon']
    ]
];

[$title, $cols, $labels] = $meta[$t];

$requiredFields = [
    'users'          => ['nama', 'email', 'role'],
    'zona'           => ['nama_zona', 'desa'],
    'satwa'          => ['nama_satwa', 'bobot_risiko', 'status_perlindungan'],
    'artikel'        => ['judul', 'kategori', 'isi'],
    'kontak_darurat' => ['zona_id', 'nama_kontak', 'jabatan', 'no_telepon']
][$t];

$uploadDir = dirname(__DIR__) . '/uploads/satwa/';
$uploadWeb = 'uploads/satwa';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $newPhoto = null;

    try {
        if ($action === 'delete') {
            if ($t === 'users' && $id === (int)current_user()['id']) {
                throw new RuntimeException('Admin tidak dapat menghapus akun yang sedang digunakan.');
            }
            if ($t === 'users') {
                $target = $pdo->prepare('SELECT role FROM users WHERE id = ?');
                $target->execute([$id]);
                if ($target->fetchColumn() === 'admin'
                    && (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() <= 1) {
                    throw new RuntimeException('Admin terakhir tidak boleh dihapus.');
                }
            }
            if ($t === 'satwa') {
                $old = $pdo->prepare('SELECT foto FROM satwa WHERE id = ?');
                $old->execute([$id]);
                $oldPhoto = $old->fetchColumn();
                $q = $pdo->prepare('DELETE FROM satwa WHERE id = ?');
                $q->execute([$id]);
                if ($q->rowCount()) {
                    delete_uploaded_file($oldPhoto, $uploadWeb);
                }
            } else {
                $q = $pdo->prepare("DELETE FROM `$t` WHERE id = ?");
                $q->execute([$id]);
            }
            if ($q->rowCount()) {
                security_log('admin_delete', ['table' => $t, 'target_id' => $id]);
            }
            flash($q->rowCount()
                ? 'Data dihapus.'
                : 'Data tidak ditemukan.', $q->rowCount()
                ? 'success'
                : 'error');
        } else {
            $vals = [];
            foreach ($cols as $c) {
                $vals[] = trim((string)($_POST[$c] ?? ''));
            }

            if ($t === 'users') {
                [$name, $email, $role, $zone] = $vals;
                if ($name === ''
                    || mb_strlen($name) > 120
                    || !filter_var($email, FILTER_VALIDATE_EMAIL)
                    || mb_strlen($email) > 150
                    || !in_array($role, ['warga',
                    'petugas',
                    'admin'], true)) {
                    throw new RuntimeException('Nama, email, atau peran tidak valid.');
                }
                if ($role === 'warga' && (!$zone || !ctype_digit($zone))) {
                    throw new RuntimeException('Warga wajib memiliki zona tempat tinggal.');
                }
                if ($zone !== '' && !ctype_digit($zone)) {
                    throw new RuntimeException('Zona tidak valid.');
                }
                if ($zone !== '') {
                    $zq = $pdo->prepare('SELECT COUNT(*) FROM zona WHERE id = ?');
                    $zq->execute([(int)$zone]);
                    if (!$zq->fetchColumn()) {
                        throw new RuntimeException('Zona yang dipilih tidak tersedia.');
                    }
                }
                if ($action === 'add') {
                    $password = (string)($_POST['password'] ?? '');
                    $passErr = validate_password_policy($password);
                    if ($passErr !== null) {
                        throw new RuntimeException($passErr);
                    }
                    $q = $pdo->prepare('INSERT INTO users(nama,email,role,zona_id,password) VALUES(?,?,?,?,?)');
                    $q->execute([$name,
                        $email,
                        $role,
                        $zone ?: null,
                        password_hash($password, PASSWORD_DEFAULT)]);
                    security_log('admin_user_add', ['email' => $email, 'role' => $role]);
                } else {
                    if ($id === (int)current_user()['id'] && $role !== 'admin') {
                        throw new RuntimeException('Role akun admin yang sedang digunakan tidak dapat diubah.');
                    }
                    $oldRoleQ = $pdo->prepare('SELECT role FROM users WHERE id = ?');
                    $oldRoleQ->execute([$id]);
                    if ($oldRoleQ->fetchColumn() === 'admin'
                        && $role !== 'admin'
                        && (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() <= 1) {
                        throw new RuntimeException('Admin terakhir tidak boleh diturunkan perannya.');
                    }
                    $newPass = (string)($_POST['password'] ?? '');
                    if ($newPass !== '') {
                        $passErr = validate_password_policy($newPass);
                        if ($passErr !== null) {
                            throw new RuntimeException($passErr);
                        }
                    }
                    $q = $pdo->prepare('UPDATE users SET nama=?,email=?,role=?,zona_id=? WHERE id=?');
                    $q->execute([$name, $email, $role, $zone ?: null, $id]);
                    if ($newPass !== '') {
                        $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($newPass, PASSWORD_DEFAULT),
                            $id]);
                    }
                    security_log('admin_user_edit', ['target_id' => $id, 'role' => $role, 'pass_reset' => $newPass !== '']);
                }
            } elseif ($t === 'zona') {
                if ($vals[0] === '' || $vals[1] === '' || mb_strlen($vals[0]) > 100 || mb_strlen($vals[1]) > 100) {
                    throw new RuntimeException('Nama zona dan wilayah wajib diisi (maksimal 100 karakter).');
                }
                if ($action === 'add') {
                    $q = $pdo->prepare('INSERT INTO zona(nama_zona,desa,deskripsi) VALUES(?,?,?)');
                } else {
                    $q = $pdo->prepare('UPDATE zona SET nama_zona=?,desa=?,deskripsi=? WHERE id=?');
                    $vals[] = $id;
                }
                $q->execute($vals);
            } elseif ($t === 'satwa') {
                if ($vals[0] === ''
                    || mb_strlen($vals[0]) > 100
                    || mb_strlen($vals[1]) > 150
                    || !ctype_digit($vals[2])
                    || (int)$vals[2] < 1
                    || (int)$vals[2] > 3
                    || $vals[3] === ''
                    || mb_strlen($vals[3]) > 100) {
                    throw new RuntimeException('Nama satwa, bobot risiko 1–3, dan status perlindungan wajib valid.');
                }
                $newPhoto = process_and_save_image('foto_satwa', $uploadDir, $uploadWeb, 'satwa_', 3 * 1024 * 1024);
                if ($action === 'add') {
                    $q = $pdo->prepare('INSERT INTO satwa(nama_satwa,nama_ilmiah,bobot_risiko,status_perlindungan,habitat,perilaku,tanda_kehadiran,tips_aman,foto)
    VALUES(?,?,?,?,?,?,?,?,?)');
                    $q->execute([...$vals, $newPhoto]);
                } else {
                    $old = $pdo->prepare('SELECT foto FROM satwa WHERE id = ?');
                    $old->execute([$id]);
                    $oldPhoto = $old->fetchColumn();
                    $photoToSave = $newPhoto ?? $oldPhoto;
                    $q = $pdo->prepare('UPDATE satwa
    SET nama_satwa=?,nama_ilmiah=?,bobot_risiko=?,status_perlindungan=?,habitat=?,perilaku=?,tanda_kehadiran=?,tips_aman=?,foto=?
    WHERE id=?');
                    $q->execute([...$vals, $photoToSave, $id]);
                    if ($newPhoto) {
                        delete_uploaded_file($oldPhoto, $uploadWeb);
                    }
                }
            } elseif ($t === 'artikel') {
                if ($vals[0] === '' || mb_strlen($vals[0]) > 200 || !in_array($vals[1], ['Edukasi', 'Panduan'], true) || $vals[3] === '') {
                    throw new RuntimeException('Judul (maks 200 karakter), kategori, dan isi artikel wajib valid.');
                }
                if ($action === 'add') {
                    $q = $pdo->prepare('INSERT INTO artikel(judul,kategori,ringkasan,isi) VALUES(?,?,?,?)');
                } else {
                    $q = $pdo->prepare('UPDATE artikel SET judul=?,kategori=?,ringkasan=?,isi=? WHERE id=?');
                    $vals[] = $id;
                }
                $q->execute($vals);
            } elseif ($t === 'kontak_darurat') {
                if (!ctype_digit($vals[0])
                    || $vals[1] === ''
                    || mb_strlen($vals[1]) > 120
                    || $vals[2] === ''
                    || mb_strlen($vals[2]) > 120
                    || !preg_match('/^[+0-9() .-]{8,20}$/', $vals[3])) {
                    throw new RuntimeException('Zona, nama kontak, jabatan, dan nomor telepon harus valid.');
                }
                $zq = $pdo->prepare('SELECT COUNT(*) FROM zona WHERE id = ?');
                $zq->execute([(int)$vals[0]]);
                if (!$zq->fetchColumn()) {
                    throw new RuntimeException('Zona tidak ditemukan.');
                }
                if ($action === 'add') {
                    $q = $pdo->prepare('INSERT INTO kontak_darurat(zona_id,nama_kontak,jabatan,no_telepon) VALUES(?,?,?,?)');
                } else {
                    $q = $pdo->prepare('UPDATE kontak_darurat SET zona_id=?,nama_kontak=?,jabatan=?,no_telepon=? WHERE id=?');
                    $vals[] = $id;
                }
                $q->execute($vals);
            }

            flash($t === 'satwa'
                ? ($action === 'add'
                ? 'Data satwa dan foto berhasil ditambahkan.'
                : 'Data satwa berhasil diperbarui.')
                : 'Data berhasil disimpan.');
        }
    } catch (Throwable $e) {
        if ($newPhoto) {
            delete_uploaded_file($newPhoto, $uploadWeb);
        }
        $message = 'Data gagal disimpan. Periksa format dan relasi data.';
        if ($e instanceof RuntimeException) {
            $message = $e->getMessage();
        } elseif ($e instanceof PDOException && isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1451) {
            if ($t === 'zona') {
                $message = 'Zona tidak dapat dihapus karena masih digunakan oleh satu atau beberapa laporan. Pertahankan zona tersebut agar riwayat laporan tetap terjaga.';
            } elseif ($t === 'users') {
                $message = 'Pengguna tidak dapat dihapus karena masih tercatat sebagai pelapor atau petugas dalam data laporan dan penanganan. Pertahankan akun tersebut agar riwayat tetap terjaga.';
            } elseif ($t === 'satwa') {
                $message = 'Data satwa tidak dapat dihapus karena masih memiliki relasi dengan data lain.';
            } else {
                $message = 'Data tidak dapat dihapus karena masih digunakan oleh data lain.';
            }
        }
        flash($message, 'error');
    }
    go('master.php?t=' . $t);
}

$pg = paginate((int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(), 12);
$limit = (int)$pg['per'];
$offset = (int)$pg['offset'];
$rows = $pdo->query("SELECT * FROM `$t` ORDER BY id DESC LIMIT $limit OFFSET $offset")->fetchAll();
$zoneOptions = $pdo->query('SELECT id,nama_zona,desa FROM zona ORDER BY nama_zona')->fetchAll();

layout_header('Manajemen ' . $title, 'Kelola Data');
?>
<div class="content-card">
    <h2>Tambah <?= e($title) ?></h2>
    <?php if ($t === 'satwa'): ?>
        <p class="muted">Lengkapi informasi satwa dan unggah foto agar tampil di halaman Info Satwa. Format JPG, PNG, atau WebP; maksimal 3 MB.</p>
    <?php endif; ?>

    <form method="post" class="form-grid" <?= $t === 'satwa' ? 'enctype="multipart/form-data"' : '' ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">

        <?php foreach ($cols as $c): ?>
            <div>
                <label><?= e($labels[$c]) ?></label>
                <?php if ($c === 'role'): ?>
                    <select name="<?= e($c) ?>">
                        <option value="warga">Warga</option>
                        <option value="petugas">Petugas</option>
                        <option value="admin">Admin</option>
                    </select>
                <?php elseif ($c === 'zona_id'): ?>
                    <select name="<?= e($c) ?>">
                        <option value="">Tidak ditetapkan</option>
                        <?php foreach ($zoneOptions as $zo): ?>
                            <option value="<?= (int)$zo['id'] ?>"><?= e($zo['nama_zona'] . ' — ' . $zo['desa']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif ($c === 'bobot_risiko'): ?>
                    <input type="number" name="<?= e($c) ?>" min="1" max="3" required>
                <?php elseif ($c === 'kategori'): ?>
                    <select name="<?= e($c) ?>">
                        <option>Edukasi</option>
                        <option>Panduan</option>
                    </select>
                <?php
elseif (in_array($c, ['isi',
     'ringkasan',
     'habitat',
     'perilaku',
     'tanda_kehadiran',
     'tips_aman',
     'deskripsi'], true)): ?>
                    <textarea name="<?= e($c) ?>" <?= in_array($c, $requiredFields, true) ? 'required' : '' ?>></textarea>
                <?php else: ?>
                    <input name="<?= e($c) ?>" <?= $c === 'email' ? 'type="email"' : '' ?> <?= in_array($c, $requiredFields, true) ? 'required' : '' ?>>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($t === 'satwa'): ?>
            <div class="span2">
                <label for="foto_satwa">Foto satwa</label>
                <input
  id="foto_satwa"
  type="file"
  name="foto_satwa"
  accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
  data-preview-target="preview-tambah-satwa"
  data-max-mb="3">
                <div class="animal-upload-preview" id="preview-tambah-satwa">
                <span>Preview foto akan muncul di sini</span>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($t === 'users'): ?>
            <div>
                <label>Password awal</label>
                <input name="password" type="password" minlength="8" required>
            </div>
        <?php endif; ?>

        <div class="span2">
            <button class="btn btn-primary">Tambah data</button>
        </div>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <?php if ($t === 'satwa'): ?><th>Foto</th><?php endif; ?>
                <?php foreach ($cols as $c): ?><th><?= e($labels[$c]) ?></th><?php endforeach; ?>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <?php if ($t === 'satwa'): ?>
                        <td>
                            <?php if (!empty($r['foto'])): ?>
                                <img class="admin-animal-thumb" src="../<?= e($r['foto']) ?>" alt="Foto <?= e($r['nama_satwa']) ?>">
                            <?php else: ?>
                                <span class="muted">Belum ada foto</span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php foreach ($cols as $c): ?><td><?= e($r[$c] ?? '—') ?></td><?php endforeach; ?>
                    <td>
                        <details>
                            <summary class="edit-summary">Edit</summary>
                            <form method="post" class="edit-form" <?= $t === 'satwa' ? 'enctype="multipart/form-data"' : '' ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">

                                <?php foreach ($cols as $c): ?>
                                    <label><?= e($labels[$c]) ?></label>
                                    <?php if ($c === 'role'): ?>
                                        <select name="<?= e($c) ?>">
                                            <option value="warga" <?= $r[$c] === 'warga' ? 'selected' : '' ?>>Warga</option>
                                            <option value="petugas" <?= $r[$c] === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                                            <option value="admin" <?= $r[$c] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                    <?php elseif ($c === 'zona_id'): ?>
                                        <select name="<?= e($c) ?>">
                                            <option value="">Tidak ditetapkan</option>
                                            <?php foreach ($zoneOptions as $zo): ?>
                                                <option value="<?= (int)$zo['id'] ?>" <?= $r[$c] == $zo['id'] ? 'selected' : '' ?>><?= e($zo['nama_zona'] . ' — ' . $zo['desa']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php elseif ($c === 'bobot_risiko'): ?>
                                        <input type="number" name="<?= e($c) ?>" value="<?= e($r[$c] ?? '') ?>" min="1" max="3" required>
                                    <?php elseif ($c === 'kategori'): ?>
                                        <select name="<?= e($c) ?>">
                                            <option <?= $r[$c] === 'Edukasi' ? 'selected' : '' ?>>Edukasi</option>
                                            <option <?= $r[$c] === 'Panduan' ? 'selected' : '' ?>>Panduan</option>
                                        </select>
                                    <?php
elseif (in_array($c, ['isi',
     'ringkasan',
     'habitat',
     'perilaku',
     'tanda_kehadiran',
     'tips_aman',
     'deskripsi'], true)): ?>
                                        <textarea name="<?= e($c) ?>" <?= in_array($c, $requiredFields, true) ? 'required' : '' ?>><?= e($r[$c] ?? '') ?></textarea>
                                    <?php else: ?>
                                        <input name="<?= e($c) ?>" <?= $c === 'email' ? 'type="email"' : '' ?> value="<?= e($r[$c] ?? '') ?>" <?= in_array($c, $requiredFields, true) ? 'required' : '' ?>>
                                    <?php endif; ?>
                                <?php endforeach; ?>

                                <?php if ($t === 'users'): ?>
                                    <label>Password baru (opsional, minimal 8 karakter)</label>
                                    <input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password">
                                <?php endif; ?>

                                <?php if ($t === 'satwa'): ?>
                                    <label>Foto saat ini</label>
                                    <?php if (!empty($r['foto'])): ?>
                                        <img class="admin-animal-thumb edit-photo" src="../<?= e($r['foto']) ?>" alt="Foto <?= e($r['nama_satwa']) ?>">
                                    <?php else: ?>
                                        <p class="muted">Belum ada foto.</p>
                                    <?php endif; ?>
                                    <label for="foto_satwa_<?= (int)$r['id'] ?>">Ganti foto (opsional)</label>
                                    <input
  id="foto_satwa_<?= (int)$r['id'] ?>"
  type="file"
  name="foto_satwa"
  accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
  data-preview-target="preview-edit-<?= (int)$r['id'] ?>"
  data-max-mb="3">
                                    <div class="animal-upload-preview" id="preview-edit-<?= (int)$r['id'] ?>">
                                    <span>Foto baru akan dipratinjau di sini</span>
                                    </div>
                                <?php endif; ?>

                                <button class="btn btn-sm btn-primary">Simpan</button>
                            </form>
                        </details>
                        <form method="post" data-confirm="Hapus data ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="danger-link">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pagination_nav($pg) ?>
<?php layout_footer(); ?>
