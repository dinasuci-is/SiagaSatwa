<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_role('warga');

$zones   = $pdo->query("SELECT * FROM zona ORDER BY nama_zona")->fetchAll();
$animals = $pdo->query("SELECT * FROM satwa ORDER BY nama_satwa")->fetchAll();

$editId  = (int)($_GET['edit'] ?? 0);
$editing = null;
if ($editId) {
    $q = $pdo->prepare("SELECT * FROM laporan WHERE id=? AND user_id=? AND status='Baru'");
    $q->execute([$editId, current_user()['id']]);
    $editing = $q->fetch();
    if (!$editing) {
        flash('Laporan hanya dapat diedit saat berstatus Baru.', 'error');
        go('laporan.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $type        = $_POST['jenis'] ?? '';
    $zone        = (int)($_POST['zona_id'] ?? 0);
    $rawAnimal   = (int)($_POST['satwa_id'] ?? 0);
    $animal      = ($type === 'penampakan' && $rawAnimal > 0) ? $rawAnimal : null;
    $desc        = trim($_POST['deskripsi'] ?? '');
    $date        = $_POST['tanggal_kejadian'] ?? '';
    $editPost    = (int)($_POST['edit_id'] ?? 0);
    $removePhoto = !empty($_POST['hapus_foto']);
    $oldPhoto    = null;

    if ($editPost) {
        $q = $pdo->prepare("SELECT foto FROM laporan WHERE id=? AND user_id=? AND status='Baru'");
        $q->execute([$editPost, current_user()['id']]);
        $oldPhoto = $q->fetchColumn();
        if ($oldPhoto === false) {
            flash('Laporan tidak ditemukan atau tidak dapat diedit.', 'error');
            go('laporan.php');
        }
    }

    $photo = $removePhoto ? null : $oldPhoto;
    $zoneCheck = $pdo->prepare('SELECT COUNT(*) FROM zona WHERE id=?');
    $zoneCheck->execute([$zone]);

    $animalExists = true;
    if ($animal !== null) {
        $animalCheck = $pdo->prepare('SELECT COUNT(*) FROM satwa WHERE id=?');
        $animalCheck->execute([$animal]);
        $animalExists = (bool)$animalCheck->fetchColumn();
    }

    $uploadError = '';
    try {
        $uploaded = process_and_save_image(
            'foto',
            __DIR__ . '/../uploads/laporan',
            'uploads/laporan',
            'laporan_',
            5 * 1024 * 1024
        );
        if ($uploaded !== null) {
            $photo = $uploaded;
        }
    } catch (RuntimeException $e) {
        $uploadError = $e->getMessage();
    }

    $saved = false;
    $valid = in_array($type, ['penampakan', 'kerusakan'], true)
        && $zoneCheck->fetchColumn()
        && $desc !== ''
        && mb_strlen($desc) <= 2000
        && valid_date($date)
        && $animalExists;

    if ($uploadError || !$valid) {
        if ($photo && $photo !== $oldPhoto) {
            delete_uploaded_file($photo, 'uploads/laporan');
        }
        flash($uploadError ?: 'Periksa kembali data laporan. Tanggal tidak boleh di masa depan dan deskripsi maksimal 2000 karakter.', 'error');
    } else {
        $snapshot   = null;
        $animalName = null;
        $riskWeight = 0;

        if ($type === 'penampakan') {
            if ($animal !== null) {
                $sq = $pdo->prepare('SELECT nama_satwa,bobot_risiko FROM satwa WHERE id=?');
                $sq->execute([$animal]);
                $ar = $sq->fetch();
                if ($ar) {
                    $animalName = $ar['nama_satwa'];
                    $riskWeight = (int)$ar['bobot_risiko'];
                    $snapshot   = $riskWeight;
                }
            } else {
                // Satwa belum diketahui: tetap diberi bobot dasar 1 untuk peringatan dini
                $riskWeight = 1;
                $snapshot   = 1;
            }
        }

        if ($editPost) {
            $pdo->beginTransaction();
            try {
                $levelBefore = zone_risk($pdo, $zone, $editPost)['risiko'][0];
                $q = $pdo->prepare("UPDATE laporan
    SET zona_id=?,satwa_id=?,jenis=?,deskripsi=?,foto=?,tanggal_kejadian=?,bobot_risiko_snapshot=?
    WHERE id=? AND user_id=? AND status='Baru'");
                $q->execute([$zone,
                    $animal,
                    $type,
                    $desc,
                    $photo,
                    $date,
                    $snapshot,
                    $editPost,
                    current_user()['id']]);
                if (!$q->rowCount()) throw new RuntimeException('Laporan tidak dapat diperbarui.');

                $pdo->prepare('DELETE FROM notifikasi_zona WHERE laporan_id=?')->execute([$editPost]);
                $alertCount  = create_zone_alerts($pdo, $editPost, $zone, current_user()['id'], $animalName, $riskWeight);
                $alertCount += create_danger_alerts($pdo, $editPost, $zone, current_user()['id'], $levelBefore);
                $pdo->commit();
                $saved = true;

                if ($oldPhoto && $photo !== $oldPhoto) {
                    delete_uploaded_file($oldPhoto, 'uploads/laporan');
                }
                $msg = 'Laporan berhasil diperbarui.';
                if ($alertCount > 0) $msg .= ' Peringatan zona diperbarui dan dikirim kepada '
                    . $alertCount
                    . ' warga.';
                flash($msg);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($photo && $photo !== $oldPhoto) {
                    delete_uploaded_file($photo, 'uploads/laporan');
                }
                flash('Laporan gagal diperbarui.', 'error');
            }
        } else {
            $pdo->beginTransaction();
            try {
                $lockUser = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
                $lockUser->execute([current_user()['id']]);
                $cq = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE user_id=? AND status='Baru'");
                $cq->execute([current_user()['id']]);
                if ((int)$cq->fetchColumn() >= 5) {
                    $pdo->rollBack();
                    delete_uploaded_file($photo, 'uploads/laporan');
                    flash('Anda masih memiliki 5 laporan yang menunggu verifikasi. Tunggu petugas memprosesnya sebelum membuat laporan baru.', 'error');
                    go('laporan.php');
                }

                $levelBefore = zone_risk($pdo, $zone)['risiko'][0];
                $q = $pdo->prepare("INSERT INTO laporan(user_id,zona_id,satwa_id,jenis,deskripsi,foto,tanggal_kejadian,status,bobot_risiko_snapshot)
    VALUES(?,?,?,?,?,?,?,'Baru',?)");
                $q->execute([current_user()['id'], $zone, $animal, $type, $desc, $photo, $date, $snapshot]);
                $reportId = (int)$pdo->lastInsertId();

                $alertCount  = create_zone_alerts($pdo, $reportId, $zone, current_user()['id'], $animalName, $riskWeight);
                $alertCount += create_danger_alerts($pdo, $reportId, $zone, current_user()['id'], $levelBefore);
                $pdo->commit();
                $saved = true;

                $msg = 'Laporan berhasil dikirim. Terima kasih telah membantu menjaga keselamatan warga dan satwa.';
                if ($alertCount > 0) $msg .= ' Peringatan zona juga dikirim ke '
                    . $alertCount
                    . ' warga lain di zona ini.';
                flash($msg);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($photo && $photo !== $oldPhoto) {
                    delete_uploaded_file($photo, 'uploads/laporan');
                }
                flash('Laporan gagal disimpan. Pastikan database telah dimigrasi.', 'error');
            }
        }

        if ($saved && $removePhoto && $oldPhoto) {
            delete_uploaded_file($oldPhoto, 'uploads/laporan');
        }
        go('laporan.php');
    }
}

layout_header($editing ? 'Edit laporan' : 'Buat laporan', '+ Lapor Satwa');
?>
<div class="content-card">
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="edit_id" value="<?= (int)($editing['id'] ?? 0) ?>">

    <div class="span2">
      <label>Jenis laporan</label>
      <select name="jenis" id="jenisLaporan">
        <option value="penampakan" <?= ($editing['jenis'] ?? '') === 'penampakan' ? 'selected' : '' ?>>Penampakan satwa</option>
        <option value="kerusakan" <?= ($editing['jenis'] ?? '') === 'kerusakan' ? 'selected' : '' ?>>Kerusakan akibat satwa</option>
      </select>
    </div>

    <div>
      <label>Zona kejadian</label>
      <select name="zona_id" required>
        <?php foreach ($zones as $z): ?>
          <option value="<?= (int)$z['id'] ?>" <?= $z['id'] == ($editing['zona_id'] ?? current_user()['zona_id']) ? 'selected' : '' ?>>
            <?= e($z['nama_zona'] . ' — ' . $z['desa']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div id="satwaField">
      <label>Satwa yang terlihat (opsional jika tidak yakin)</label>
      <select name="satwa_id">
        <option value="">Satwa tidak diketahui / belum yakin</option>
        <?php foreach ($animals as $a): ?>
          <option value="<?= (int)$a['id'] ?>" <?= ($editing['satwa_id'] ?? 0) == $a['id'] ? 'selected' : '' ?>>
            <?= e($a['nama_satwa']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <small>Jika tidak yakin, jangan mendekati satwa untuk mengidentifikasinya.</small>
    </div>

    <div>
      <label>Tanggal kejadian</label>
      <input type="date" name="tanggal_kejadian" value="<?= e($editing['tanggal_kejadian'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" required>
    </div>

    <div class="span2">
      <label>Foto bukti (opsional)</label>
      <input type="file" name="foto" id="fotoBukti" accept="image/jpeg,image/png,image/webp" data-preview-target="previewFoto" data-max-mb="5">
      <small>Ambil foto dengan kamera atau pilih dari galeri. JPG, PNG, WEBP, maksimal 5 MB. Jangan mendekati satwa demi mengambil foto.</small>
      <?php if (!empty($editing['foto']) && str_starts_with($editing['foto'], 'uploads/laporan/')): ?>
        <div class="photo-preview">
          <img src="<?= e(base_path() . 'foto-laporan.php?id=' . (int)$editing['id']) ?>" alt="Foto bukti laporan" style="max-width:220px;max-height:180px;border-radius:8px">
          <label><input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat menyimpan</label>
        </div>
      <?php endif; ?>
      <div id="previewFoto" class="photo-preview"></div>
    </div>

    <div class="span2">
      <label>Deskripsi kejadian</label>
      <textarea name="deskripsi" rows="4" required maxlength="2000" placeholder="Ceritakan lokasi umum dan kondisi kejadian. Jangan mengambil risiko untuk mendapatkan bukti."><?= e($editing['deskripsi'] ?? '') ?></textarea>
    </div>

    <div class="span2">
      <button class="btn btn-primary"><?= $editing ? 'Simpan perubahan' : 'Kirim laporan' ?></button>
    </div>
  </form>
</div>
<?php layout_footer(); ?>
