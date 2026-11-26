-- SiagaSatwa — skema + data demo (siap import ke database hosting).
-- Buat database terlebih dahulu lewat panel hosting (cPanel/DirectAdmin/dll.), lalu import file ini.
-- PERHATIAN: tabel lama dengan nama sama akan dihapus dan dibuat ulang.
-- Password awal semua akun contoh: password123 (WAJIB diganti sebelum/sesudah deploy).

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS notifikasi_zona;
DROP TABLE IF EXISTS penanganan;
DROP TABLE IF EXISTS laporan;
DROP TABLE IF EXISTS artikel;
DROP TABLE IF EXISTS kontak_darurat;
DROP TABLE IF EXISTS satwa;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS zona;
SET FOREIGN_KEY_CHECKS=1;

-- ---------------------------------------------------------------- STRUKTUR
CREATE TABLE zona (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_zona VARCHAR(100) NOT NULL,
  desa VARCHAR(100) NOT NULL,
  deskripsi TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('warga','petugas','admin') NOT NULL DEFAULT 'warga',
  zona_id INT NULL,
  FOREIGN KEY (zona_id) REFERENCES zona(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE satwa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_satwa VARCHAR(100) NOT NULL,
  nama_ilmiah VARCHAR(150) NULL,
  bobot_risiko INT NOT NULL DEFAULT 1,
  status_perlindungan VARCHAR(100) NOT NULL,
  habitat TEXT NULL,
  perilaku TEXT NULL,
  tanda_kehadiran TEXT NULL,
  tips_aman TEXT NULL,
  foto VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE artikel (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  kategori ENUM('Edukasi','Panduan') NOT NULL DEFAULT 'Edukasi',
  ringkasan TEXT NULL,
  isi LONGTEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kontak_darurat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  zona_id INT NOT NULL,
  nama_kontak VARCHAR(120) NOT NULL,
  jabatan VARCHAR(120) NOT NULL,
  no_telepon VARCHAR(30) NOT NULL,
  FOREIGN KEY (zona_id) REFERENCES zona(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laporan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  zona_id INT NOT NULL,
  satwa_id INT NULL,
  jenis ENUM('penampakan','kerusakan') NOT NULL,
  deskripsi TEXT NOT NULL,
  foto VARCHAR(255) NULL,
  tanggal_kejadian DATE NOT NULL,
  status ENUM('Baru','Terverifikasi','Dalam Penanganan','Selesai','Ditolak') NOT NULL DEFAULT 'Baru',
  bobot_risiko_snapshot INT NULL,
  alasan_tolak TEXT NULL,
  diverifikasi_oleh INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_laporan_zona_status (zona_id, status),
  KEY idx_laporan_status_waktu (status, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (zona_id) REFERENCES zona(id),
  FOREIGN KEY (satwa_id) REFERENCES satwa(id) ON DELETE SET NULL,
  FOREIGN KEY (diverifikasi_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penanganan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  laporan_id INT NOT NULL,
  petugas_id INT NOT NULL,
  jenis_tindakan ENUM('Penggiringan satwa',
      'Pemasangan pagar atau alarm',
      'Evakuasi',
      'Patroli tambahan',
      'Penyuluhan warga',
      'Lainnya') NOT NULL,
  catatan TEXT NOT NULL,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (laporan_id) REFERENCES laporan(id) ON DELETE CASCADE,
  FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifikasi_zona (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  laporan_id INT NOT NULL,
  tipe ENUM('penampakan','bahaya') NOT NULL DEFAULT 'penampakan',
  judul VARCHAR(180) NOT NULL,
  pesan TEXT NOT NULL,
  dibaca_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unik_notifikasi (user_id, laporan_id, tipe),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (laporan_id) REFERENCES laporan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- DATA MASTER
INSERT INTO zona (id,nama_zona,desa,deskripsi) VALUES
(1,'Zona 1','Leuser bagian utara','Tepi hutan penyangga Ekosistem Leuser bagian utara'),
(2,'Zona 2','Leuser bagian tengah','Kebun warga dan permukiman di jalur jelajah gajah'),
(3,'Zona 3','Leuser bagian timur','Persawahan dan aliran sungai di sisi timur'),
(4,'Zona 4','Leuser bagian selatan','Dekat koridor satwa dan sungai di sisi selatan');

INSERT INTO satwa (
    id, nama_satwa, nama_ilmiah, bobot_risiko, status_perlindungan,
    habitat, perilaku, tanda_kehadiran, tips_aman, foto
) VALUES
(1,
    'Harimau sumatra',
    'Panthera tigris sumatrae',
    3,
    'Dilindungi',
    'Hutan hujan Sumatra, termasuk Ekosistem Leuser, dan kawasan dengan tutupan vegetasi rapat',
    'Satwa liar yang cenderung menghindari manusia',
    'Jejak kaki besar, cakaran, suara auman',
    'Jangan mendekat atau mengejar. Masuk ke bangunan aman dan hubungi petugas.',
    'uploads/satwa/satwa_094d376f5c9008678a5ec9c1.jpg'),
(2,
    'Gajah sumatra',
    'Elephas maximus sumatranus',
    2,
    'Dilindungi',
    'Hutan, padang rumput, dan koridor jelajah di Sumatra, sering melintasi kebun warga',
    'Bergerak dalam kelompok dan dapat bereaksi defensif bila terkejut',
    'Jejak kaki besar, kotoran, pohon atau tanaman rusak',
    'Jaga jarak, jangan menghalangi jalur, dan ikuti arahan petugas.',
    'uploads/satwa/satwa_2e936c00705c9f022380cd30.jpg'),
(3,
    'Beruang madu',
    'Helarctos malayanus',
    2,
    'Dilindungi',
    'Hutan tropis dataran rendah',
    'Umumnya menghindari manusia dan aktif mencari pakan',
    'Bekas cakaran pohon, sarang lebah rusak',
    'Jangan mendekat atau memberi makan. Laporkan dari tempat aman.',
    'uploads/satwa/satwa_b14ceba0e0e16e7d9e931b8f.jpg'),
(4,
    'Orangutan sumatra',
    'Pongo abelii',
    1,
    'Dilindungi',
    'Hutan hujan dataran rendah hingga pegunungan di Sumatra bagian utara, termasuk Leuser',
    'Banyak beraktivitas di pepohonan dan menghindari kontak manusia',
    'Sarang di pepohonan, ranting patah',
    'Jangan memberi makan atau menyentuh. Hubungi petugas konservasi.',
    'uploads/satwa/satwa_ec221ba062240d780d9055ac.jpg'),
(5,
    'Babi hutan',
    'Sus scrofa',
    1,
    'Tidak dilindungi',
    'Hutan, semak, dan area pertanian',
    'Dapat mencari makan di lahan pertanian',
    'Tanah tergali dan jejak kaki',
    'Jangan mengepung atau memprovokasi. Jaga jarak aman.',
    'uploads/satwa/satwa_c030ee832e817505125420ed.jpg');

-- Semua akun demo memakai password123
INSERT INTO users (id,nama,email,password,role,zona_id) VALUES
(1,
    'Administrator',
    'admin@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'admin',
    NULL),
(2,
    'Petugas Konservasi',
    'petugas@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'petugas',
    NULL),
(3,
    'Warga Demo',
    'warga@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    1),
(4,
    'Rudi Hartono',
    'rudi@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'petugas',
    NULL),
(5,
    'Siti Rahmawati',
    'siti@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    1),
(6,
    'Agus Prasetyo',
    'agus@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    2),
(7,
    'Dewi Lestari',
    'dewi@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    2),
(8,
    'Joko Santoso',
    'joko@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    3),
(9,
    'Rina Wulandari',
    'rina@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    3),
(10,
    'Bambang Wijaya',
    'bambang@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    4),
(11,
    'Ani Kusuma',
    'ani@siagasatwa.test',
    '$2y$12$c43GLpvvr5CVZgVCHPADIOuZc/ze67OHdKuTpUz6WLvicdylMRiVi',
    'warga',
    1);

INSERT INTO artikel (judul,kategori,ringkasan,isi,created_at) VALUES
('Cara Membaca Status Risiko Zona',
 'Panduan',
 'Aman, Waspada, Siaga, dan Bahaya dihitung otomatis dari laporan penampakan yang masih aktif.',
 'Setiap zona di SiagaSatwa memiliki status risiko yang dihitung otomatis dari laporan penampakan satwa yang masih aktif, yaitu laporan berstatus Baru, Terverifikasi, atau Dalam Penanganan. Setiap jenis satwa punya bobot risiko, dan skor zona adalah jumlah bobot dari laporan aktif tersebut.

Arti setiap status:

1. Aman: tidak ada laporan penampakan aktif di zona Anda. Tetap berhati-hati saat beraktivitas di tepi hutan.
2. Waspada: ada laporan penampakan aktif dengan skor rendah. Jaga jarak dari satwa dan ikuti panduan keselamatan.
3. Siaga: ada laporan aktif yang memerlukan kewaspadaan, misalnya satwa dengan bobot risiko sedang atau skor yang mulai naik. Hindari area laporan dan ikuti arahan petugas.
4. Bahaya: ada satwa berisiko tinggi atau laporan aktif yang menumpuk. Hindari area tersebut, tetap berada di tempat aman, dan ikuti arahan petugas.

Hal yang perlu diketahui:

- Laporan yang belum diverifikasi tetap dihitung agar peringatan tidak terlambat. Status bisa berubah setelah petugas memeriksa laporan.
- Laporan yang sudah Selesai atau Ditolak tidak lagi dihitung, sehingga status zona dapat turun.
- Saat status zona Anda naik, Anda akan menerima notifikasi di dashboard. Pelapor tidak menerima notifikasi dari laporannya sendiri.

Contoh agar lebih mudah dipahami:

- Satu laporan harimau sumatra sudah cukup membuat zona berstatus Bahaya, karena harimau memiliki bobot risiko tertinggi.
- Satu laporan gajah sumatra membuat zona berstatus Siaga. Jika ada beberapa laporan gajah aktif dan skornya mencapai 5 atau lebih, status naik menjadi Bahaya.
- Jika semua laporan sudah Selesai atau Ditolak, zona kembali ke status Aman.

Kebiasaan yang disarankan untuk warga:

1. Lihat dashboard sebelum berangkat ke kebun, terutama pagi dan sore hari.
2. Beri tahu keluarga dan tetangga jika status zona naik.
3. Saat status Siaga atau Bahaya, hindari bekerja sendirian di tepi hutan dan jangan beraktivitas di area yang disebut dalam laporan.
4. Pantau perubahan status, karena status dapat turun setelah petugas menyelesaikan penanganan.

Status ini adalah peringatan dini, bukan jaminan keamanan. Jika Anda melihat satwa secara langsung, tetap utamakan keselamatan dan hubungi petugas.',
 DATE_SUB(NOW(), INTERVAL 2 DAY)),
('Cara Membuat Laporan yang Berguna',
 'Panduan',
 'Laporan yang jelas membantu petugas memeriksa dan bergerak lebih cepat.',
 'Laporan yang lengkap dan akurat membantu petugas memverifikasi kejadian dan menentukan langkah penanganan. Saat membuat laporan di SiagaSatwa, usahakan mengisi hal berikut:

1. Jenis laporan: penampakan satwa atau kerusakan akibat satwa.
2. Zona dan lokasi kejadian, misalnya dekat kebun, sungai, jalan, atau tepi hutan.
3. Jenis satwa. Jika ragu, pilih yang paling mendekati dan lihat Ensiklopedia Satwa untuk membandingkan ciri-cirinya.
4. Tanggal dan waktu kejadian.
5. Deskripsi singkat: jumlah satwa, arah bergerak, apa yang sedang dilakukan satwa, dan kerusakan yang terjadi jika ada.
6. Foto bukti. Ambil foto hanya dari jarak yang aman, jangan mendekati satwa demi foto.

Setelah laporan dikirim, statusnya akan berjalan seperti ini:

Baru, lalu diperiksa petugas. Jika sesuai menjadi Terverifikasi, jika tidak menjadi Ditolak beserta alasannya. Laporan yang ditindaklanjuti berstatus Dalam Penanganan, dan Selesai jika penanganan sudah rampung. Anda dapat memantaunya kapan saja di halaman Laporan Saya.

Mohon melapor dengan jujur. Laporan yang keliru dapat memengaruhi status zona dan membuat warga lain khawatir tanpa alasan.

Perbandingan contoh deskripsi:

Kurang membantu: "Ada gajah di kebun."

Lebih membantu: "Sekitar 5 ekor gajah terlihat pukul 05.30 di tepi kebun jagung dekat sungai, bergerak ke arah permukiman. Dua petak jagung rusak. Tidak ada yang terluka."

Untuk laporan kerusakan, catat juga apa yang rusak (tanaman, pagar, kandang, atau bangunan), perkiraan luas atau jumlahnya, dan kapan kerusakan ditemukan. Foto kerusakan dapat diambil setelah satwa pergi dan keadaan aman. Dokumentasi yang baik membantu petugas menilai kejadian dan tindak lanjut yang diperlukan.

Jika Anda tidak yakin satwa apa yang terlihat, jelaskan ciri-cirinya, seperti ukuran, warna, dan suara. Petugas dapat membantu mengidentifikasinya saat memeriksa laporan.

Dalam keadaan darurat, hubungi kontak petugas di zona Anda terlebih dahulu, lalu buat laporan setelah situasi aman.',
 DATE_SUB(NOW(), INTERVAL 5 DAY)),
('Langkah Aman Saat Satwa Terlihat',
 'Panduan',
 'Utamakan keselamatan diri dan jangan memprovokasi satwa.',
 'Jika Anda melihat satwa liar di dekat rumah atau kebun, tujuan utamanya adalah keselamatan, bukan mengusir atau mengambil foto.

Yang sebaiknya dilakukan:

1. Tetap tenang. Hindari berteriak atau bergerak mendadak.
2. Jangan mendekat, mengejar, atau mencoba menyentuh satwa.
3. Mundur perlahan sambil tetap memperhatikan arah satwa. Jangan berlari, karena gerakan cepat dapat memancing satwa untuk mengejar.
4. Ajak anak-anak dan orang di sekitar Anda menjauh, lalu masuk ke bangunan yang kokoh jika ada.
5. Kandangkan ternak hanya jika bisa dilakukan tanpa mendekati satwa.
6. Hubungi petugas atau kontak darurat zona Anda, lalu buat laporan di SiagaSatwa setelah situasi aman.

Yang sebaiknya dihindari:

- Memberi makan satwa.
- Melempar benda atau memancing reaksi satwa.
- Mengepung atau mengusir satwa sendirian tanpa petugas. Satwa yang terdesak bisa menjadi agresif.
- Mengikuti jejak satwa untuk melihat dari dekat.

Persiapan sebelum satwa datang:

1. Simpan nomor kontak petugas konservasi di ponsel dan catat di tempat yang mudah dilihat keluarga.
2. Sepakati di keluarga ke mana semua orang berlindung jika satwa mendekati rumah.
3. Siapkan senter dan ponsel yang terisi daya, terutama jika tinggal dekat tepi hutan.
4. Hindari bekerja sendirian di tepi hutan pada senja, malam, dan dini hari. Pada waktu itu satwa lebih sering melintas dan jarak pandang kita terbatas.

Setelah satwa pergi:

- Jangan langsung keluar. Tunggu kabar dari petugas atau pastikan area sudah aman.
- Periksa kerusakan dari jarak aman, lalu foto sebagai dokumentasi.
- Beri tahu tetangga dan buat laporan jika belum, agar zona Anda mendapat status yang akurat.

Jika satwa berada di dalam permukiman, tetaplah di dalam rumah sampai petugas memberikan arahan.',
 DATE_SUB(NOW(), INTERVAL 9 DAY)),
('Apa yang Harus Dilakukan Saat Gajah Masuk Kebun',
 'Edukasi',
 'Gajah dapat merusak kebun dalam semalam. Ketahui apa yang aman dan tidak aman dilakukan warga.',
 'Gajah sumatra adalah satwa besar yang hidup berkelompok. Ketika jalur jelajah dan hutannya menyempit, kawanan gajah dapat masuk ke kebun dan merusak tanaman. Keselamatan warga dan gajah sama-sama harus dijaga.

Jika gajah masuk atau mendekati kebun:

1. Menjauh dan jangan menghalangi jalurnya.
2. Hubungi petugas BKSDA atau tim penanganan konflik setempat, serta perangkat desa.
3. Beri tahu tetangga, terutama yang sedang berada di kebun pada malam atau dini hari.
4. Laporkan di SiagaSatwa agar status zona dan warga lain mendapat peringatan.
5. Setelah keadaan aman, foto dan catat kerusakan sebagai dokumentasi.

Yang sebaiknya dihindari:

- Mendekat untuk melihat atau memotret.
- Menggiring sendiri tanpa pelatihan. Penggiringan memerlukan pengetahuan tentang perilaku gajah. Misalnya, kelompok yang membawa anak membutuhkan waktu lebih lama untuk digiring.
- Hanya mengandalkan petasan. Cara ini tidak selalu berhasil dan dapat membuat gajah panik.
- Memasang jerat, racun, atau aliran listrik buatan sendiri. Semuanya dapat membahayakan manusia dan melukai satwa dilindungi.

Mengapa gajah masuk kebun?

Gajah membutuhkan makanan dalam jumlah besar dan menjelajah jauh setiap hari. Tanaman seperti pisang, tebu, jagung, dan kelapa mudah dijangkau serta lebih menarik dibanding vegetasi hutan. Jika jalur jelajah mereka terpotong kebun atau permukiman, kawanan akan tetap berusaha melewati jalur yang sama.

Peran warga dalam jangka pendek:

- Membentuk kelompok siaga atau patroli desa yang bekerja bersama petugas, sehingga ada yang memantau pergerakan gajah dan memberi kabar lebih cepat.
- Menyepakati tanda peringatan desa, misalnya kentongan atau pesan grup, agar semua warga tahu ketika gajah mendekat.
- Merawat bersama pagar atau penghalau yang sudah dipasang. Pagar kejut, misalnya, harus dibersihkan dari ranting dan tumbuhan yang menempel secara rutin supaya tetap berfungsi.

Untuk jangka panjang, beberapa wilayah memakai kombinasi pagar kejut yang dipasang dan dirawat bersama petugas, parit penghalau, pagar hayati dari tanaman yang tidak disukai gajah, dan patroli warga bersama petugas. Tanyakan kepada petugas konservasi cara yang paling cocok untuk wilayah Anda.',
 DATE_SUB(NOW(), INTERVAL 13 DAY)),
('Mengamankan Kebun dan Ternak dari Satwa Liar',
 'Edukasi',
 'Kebiasaan kecil dapat mengurangi alasan satwa masuk ke kebun dan permukiman.',
 'Kebun, lumbung, dan kandang yang mudah dijangkau bisa menjadi alasan satwa datang ke permukiman. Beberapa langkah sederhana dapat membantu mengurangi risikonya.

Untuk kebun dan rumah:

1. Panen tepat waktu dan jangan biarkan buah jatuh membusuk di kebun.
2. Simpan hasil panen dan pakan di tempat tertutup, jauh dari tepi hutan.
3. Tutup tempat sampah dan jangan membuang sisa makanan sembarangan. Beruang madu, misalnya, tertarik pada sampah, buah, dan madu.
4. Perbaiki pagar yang rusak dan rapikan semak lebat di sekitar rumah agar satwa tidak mudah bersembunyi.
5. Pertimbangkan pagar hayati, yaitu tanaman di batas kebun yang tidak disukai satwa. Di beberapa wilayah, warga menanam jeruk nipis yang hasilnya juga dapat dijual. Tanyakan kepada petugas tanaman apa yang cocok di daerah Anda.

Untuk ternak:

1. Kandangkan ternak sebelum petang dalam kandang yang kuat dan tertutup.
2. Jangan melepas ternak di dekat tepi hutan, terutama malam dan dini hari.
3. Kubur atau buang bangkai ternak dengan benar karena baunya dapat menarik satwa pemangsa.

Kebiasaan harian yang membantu:

- Periksa pagar dan kandang setiap sore sebelum gelap.
- Jangan meninggalkan makanan ternak atau hasil panen di luar semalaman.
- Jangan membuang sisa dapur, kulit buah, atau bangkai di tepi hutan atau di kebun.
- Hindari menyimpan madu, buah matang, atau garam di tempat terbuka dekat tepi hutan.

Bekerja sama dengan tetangga:

Satwa tidak mengenal batas kebun. Pagar yang kuat di satu kebun tidak banyak berguna jika kebun di sebelahnya terbuka. Sepakati perawatan pagar bersama, bergantian memantau area tepi hutan, dan saling memberi kabar jika ada penampakan atau tanda kehadiran satwa. Semakin cepat kabar tersebar, semakin banyak waktu warga untuk bersiap.

Jika kebun atau ternak Anda rusak akibat satwa, buat laporan kerusakan di SiagaSatwa lengkap dengan foto agar kejadiannya tercatat.',
 DATE_SUB(NOW(), INTERVAL 17 DAY)),
('Mengenali Tanda Kehadiran Satwa Liar',
 'Edukasi',
 'Jejak, cakaran, dan tanaman rusak dapat menjadi petunjuk bahwa satwa liar melintas.',
 'Tidak semua satwa terlihat langsung. Mengenali tanda kehadirannya membantu Anda lebih waspada dan membuat laporan yang lebih akurat.

Gajah sumatra:
- Jejak kaki bulat dan besar.
- Kotoran besar berserat.
- Batang pisang, tebu, atau pohon yang patah atau tumbang, serta jalur tanaman yang terinjak.

Harimau sumatra:
- Jejak empat jari dengan bantalan besar, biasanya tanpa bekas cakar.
- Cakaran pada batang pohon dan suara auman.
- Ternak yang diserang atau diseret.

Beruang madu:
- Cakaran atau sobekan pada batang pohon.
- Sarang lebah atau rayap yang dirusak.
- Buah, kelapa muda, atau sampah yang diacak-acak.

Orangutan sumatra:
- Sarang dari dahan yang dilipat di atas pohon.
- Sisa buah yang jatuh di bawah pohon.

Tanda umum yang perlu diperhatikan:

- Tanaman atau pagar yang rusak dalam semalam tanpa sebab yang jelas.
- Ternak atau anjing yang tiba-tiba gelisah, atau suara hewan yang tidak biasa pada malam hari.
- Bau menyengat, bekas gesekan badan pada batang pohon, atau tanah yang terinjak dan terbongkar.

Tips mendokumentasikan jejak:

1. Pastikan tidak ada satwa di sekitar dan keadaan sudah aman sebelum mendekati jejak.
2. Letakkan benda pembanding seperti pulpen atau korek di samping jejak agar ukurannya terlihat di foto.
3. Foto dari atas, lalu foto lagi dari jarak agak jauh agar lokasi dan sekitarnya terlihat.
4. Jejak di tanah basah akan hilang jika hujan, jadi segera laporkan.

Tanda kehadiran tidak selalu berarti satwa masih berada di dekat Anda, tetapi tetap perlu dianggap sebagai peringatan dini.

Jika Anda menemukan tanda yang tampak baru, jangan mengikuti atau mencarinya. Menjauhlah dengan tenang, foto dari jarak aman jika memungkinkan, lalu laporkan di SiagaSatwa. Ciri lebih lengkap setiap satwa tersedia di Ensiklopedia Satwa.',
 DATE_SUB(NOW(), INTERVAL 21 DAY)),
('Hidup Berdampingan dengan Satwa Liar',
 'Edukasi',
 'Memahami penyebab konflik dan cara sederhana mengurangi risikonya.',
 'Konflik antara manusia dan satwa liar umumnya bukan karena satwa ingin menyerang. Hutan yang menyempit, jalur jelajah yang terpotong oleh kebun, dan berkurangnya makanan alami membuat gajah, harimau, dan beruang madu lebih sering masuk ke kebun dan permukiman.

Hidup berdampingan berarti mengurangi alasan satwa mendekat dan menjaga keselamatan kita sendiri. Prinsip dasarnya:

1. Jaga jarak. Satwa yang merasa terancam dapat bereaksi dengan cepat.
2. Jangan memberi makan satwa liar. Satwa yang terbiasa diberi makan akan lebih sering mendekati manusia.
3. Amankan sumber makanan di sekitar rumah dan kebun.
4. Laporkan penampakan lebih awal agar warga lain dan petugas dapat bersiap.
5. Jangan membalas dengan melukai atau membunuh satwa.

Harimau sumatra, gajah sumatra, beruang madu, dan orangutan sumatra termasuk satwa dilindungi. Melukai atau membunuhnya dilarang dan dapat dikenai sanksi pidana. Tindakan balasan juga tidak menyelesaikan masalah, karena justru mengurangi populasi satwa yang sudah terancam, sementara penyebab konflik tetap ada.

Mengapa satwa liar penting bagi kita?

Gajah membantu menyebarkan biji tumbuhan hutan, sedangkan harimau sebagai pemangsa puncak ikut menjaga keseimbangan jumlah satwa mangsa. Hutan yang sehat juga menjaga sumber air, mencegah longsor, dan melindungi lahan pertanian warga. Artinya, menjaga satwa dan habitatnya ikut menjaga kehidupan manusia.

Hal yang bisa dilakukan sehari-hari:

- Mengajarkan anak-anak untuk tidak mendekati atau mengganggu satwa liar.
- Tidak memburu atau memasang jerat di dalam maupun sekitar kawasan hutan.
- Tidak membuka lahan baru di kawasan hutan lindung.
- Menyebarkan informasi yang benar kepada tetangga dan saling mengingatkan tentang langkah aman.
- Memantau status zona di SiagaSatwa secara rutin.

SiagaSatwa dibuat agar warga dan petugas bisa bekerja sama: warga melapor, petugas memeriksa dan menangani, dan semua orang mendapat peringatan lebih awal.',
 DATE_SUB(NOW(), INTERVAL 26 DAY));

INSERT INTO kontak_darurat (zona_id,nama_kontak,jabatan,no_telepon) VALUES
(1,'Pos Konservasi Zona 1 (contoh)','Petugas konservasi','0812-0000-0101'),
(2,'Pos Konservasi Zona 2 (contoh)','Petugas konservasi','0812-0000-0102'),
(3,'Pos Konservasi Zona 3 (contoh)','Petugas konservasi','0812-0000-0103'),
(4,'Pos Konservasi Zona 4 (contoh)','Petugas konservasi','0812-0000-0104');

INSERT INTO laporan (id,
    user_id,
    zona_id,
    satwa_id,
    jenis,
    deskripsi,
    foto,
    tanggal_kejadian,
    status,
    bobot_risiko_snapshot,
    alasan_tolak,
    diverifikasi_oleh,
    created_at) VALUES
(1,
    5,
    1,
    1,
    'penampakan',
    'Harimau terlihat melintas di tepi hutan dekat ladang jagung sekitar pukul 05.30. Terlihat dari jarak jauh, tidak ada yang mendekat.',
    NULL,
    CURDATE(),
    'Dalam Penanganan',
    3,
    NULL,
    2,
    DATE_SUB(NOW(),
    INTERVAL 52 HOUR)),
(2,
    3,
    1,
    5,
    'penampakan',
    'Sekelompok babi hutan menggali tanah di kebun belakang permukiman dan merusak tanaman singkong.',
    NULL,
    CURDATE(),
    'Baru',
    1,
    NULL,
    NULL,
    DATE_SUB(NOW(),
    INTERVAL 30 HOUR)),
(3,
    11,
    1,
    NULL,
    'kerusakan',
    'Pagar kebun jagung roboh dan sebagian tanaman rusak, ditemukan jejak kaki besar di sekitarnya.',
    NULL,
    CURDATE(),
    'Baru',
    NULL,
    NULL,
    NULL,
    DATE_SUB(NOW(),
    INTERVAL 2 HOUR)),
(4,
    6,
    2,
    2,
    'penampakan',
    'Seekor gajah terlihat di pinggir kebun pisang, sempat mengambil beberapa tandan lalu kembali ke arah hutan.',
    NULL,
    CURDATE(),
    'Terverifikasi',
    2,
    NULL,
    4,
    DATE_SUB(NOW(),
    INTERVAL 28 HOUR)),
(5,
    7,
    2,
    5,
    'penampakan',
    'Babi hutan melintas di jalan kampung menjelang malam, warga diminta menjaga ternak.',
    NULL,
    CURDATE(),
    'Baru',
    1,
    NULL,
    NULL,
    DATE_SUB(NOW(),
    INTERVAL 5 HOUR)),
(6,
    6,
    2,
    NULL,
    'kerusakan',
    'Pagar kandang kambing jebol dan atap kandang rusak. Diduga akibat gangguan satwa pada malam hari.',
    NULL,
    CURDATE(),
    'Dalam Penanganan',
    NULL,
    NULL,
    2,
    DATE_SUB(NOW(),
    INTERVAL 70 HOUR)),
(7,
    8,
    3,
    4,
    'penampakan',
    'Orangutan terlihat di pohon besar dekat jalan setapak koridor selatan, tampak tenang.',
    NULL,
    CURDATE(),
    'Baru',
    1,
    NULL,
    NULL,
    DATE_SUB(NOW(),
    INTERVAL 26 HOUR)),
(8,
    10,
    4,
    3,
    'penampakan',
    'Beruang madu terlihat mencari sarang lebah di pohon dekat sungai.',
    NULL,
    CURDATE(),
    'Selesai',
    2,
    NULL,
    2,
    DATE_SUB(NOW(),
    INTERVAL 5 DAY)),
(9,
    10,
    4,
    5,
    'penampakan',
    'Diduga babi hutan di tepi sawah, terlihat samar di malam hari.',
    NULL,
    CURDATE(),
    'Ditolak',
    1,
    'Setelah dicek petugas di lokasi, hewan tersebut ternyata anjing liar.',
    4,
    DATE_SUB(NOW(),
    INTERVAL 4 DAY)),
(10,
    3,
    1,
    1,
    'penampakan',
    'Jejak kaki besar dan suara auman terdengar dari arah hutan pada dini hari.',
    NULL,
    CURDATE(),
    'Selesai',
    3,
    NULL,
    2,
    DATE_SUB(NOW(),
    INTERVAL 6 DAY)),
(11,
    7,
    2,
    2,
    'penampakan',
    'Gajah melintas di jalur koridor dan sempat menghalangi jalan desa.',
    NULL,
    CURDATE(),
    'Selesai',
    2,
    NULL,
    4,
    DATE_SUB(NOW(),
    INTERVAL 9 DAY)),
(12,
    9,
    3,
    5,
    'penampakan',
    'Babi hutan merusak tanaman ubi di lahan warga.',
    NULL,
    CURDATE(),
    'Selesai',
    1,
    NULL,
    2,
    DATE_SUB(NOW(),
    INTERVAL 20 HOUR)),
(13,
    9,
    3,
    NULL,
    'kerusakan',
    'Pagar kebun sayur rusak dan beberapa petak tanaman diinjak.',
    NULL,
    CURDATE(),
    'Selesai',
    NULL,
    NULL,
    4,
    DATE_SUB(NOW(),
    INTERVAL 12 DAY)),
(14,
    6,
    2,
    3,
    'penampakan',
    'Dikira beruang di semak belakang rumah.',
    NULL,
    CURDATE(),
    'Ditolak',
    2,
    'Laporan duplikat dengan laporan yang sudah ditangani sebelumnya.',
    2,
    DATE_SUB(NOW(),
    INTERVAL 8 DAY)),
(15,
    10,
    4,
    NULL,
    'kerusakan',
    'Saluran irigasi kecil rusak dan tanaman padi terinjak di dekat sungai.',
    NULL,
    CURDATE(),
    'Selesai',
    NULL,
    NULL,
    2,
    DATE_SUB(NOW(),
    INTERVAL 14 DAY));

UPDATE laporan SET tanggal_kejadian = DATE(created_at);

INSERT INTO penanganan (laporan_id,petugas_id,jenis_tindakan,catatan,tanggal) VALUES
(1,
    2,
    'Patroli tambahan',
    'Patroli malam ditambah di perbatasan hutan utara selama tiga hari.',
    DATE_SUB(NOW(),
    INTERVAL 40 HOUR)),
(1,
    4,
    'Pemasangan pagar atau alarm',
    'Alarm suara dipasang di dua titik dekat ladang jagung.',
    DATE_SUB(NOW(),
    INTERVAL 20 HOUR)),
(6,
    2,
    'Pemasangan pagar atau alarm',
    'Pagar sementara dipasang, perbaikan permanen dikoordinasikan dengan perangkat desa.',
    DATE_SUB(NOW(),
    INTERVAL 30 HOUR)),
(8,
    2,
    'Penggiringan satwa',
    'Beruang digiring kembali ke arah hutan bersama warga yang dikoordinasi petugas.',
    DATE_SUB(NOW(),
    INTERVAL 118 HOUR)),
(8,2,'Lainnya','Laporan dinyatakan selesai oleh petugas.',DATE_SUB(NOW(),INTERVAL 116 HOUR)),
(10,
    2,
    'Patroli tambahan',
    'Patroli dilakukan di titik jejak ditemukan, tidak ada tanda keberadaan harimau setelahnya.',
    DATE_SUB(NOW(),
    INTERVAL 140 HOUR)),
(10,
    4,
    'Penyuluhan warga',
    'Penyuluhan keselamatan untuk warga yang tinggal dekat hutan.',
    DATE_SUB(NOW(),
    INTERVAL 138 HOUR)),
(10,2,'Lainnya','Laporan dinyatakan selesai oleh petugas.',DATE_SUB(NOW(),INTERVAL 136 HOUR)),
(11,
    4,
    'Penggiringan satwa',
    'Gajah digiring kembali ke jalur koridor, jalan desa dibuka kembali.',
    DATE_SUB(NOW(),
    INTERVAL 214 HOUR)),
(11,4,'Lainnya','Laporan dinyatakan selesai oleh petugas.',DATE_SUB(NOW(),INTERVAL 212 HOUR)),
(12,
    2,
    'Penyuluhan warga',
    'Warga diberi saran pengamanan lahan dan penyimpanan hasil panen.',
    DATE_SUB(NOW(),
    INTERVAL 4 HOUR)),
(12,2,'Lainnya','Laporan dinyatakan selesai oleh petugas.',DATE_SUB(NOW(),INTERVAL 2 HOUR)),
(13,
    4,
    'Pemasangan pagar atau alarm',
    'Pagar bambu diperbaiki bersama kelompok tani.',
    DATE_SUB(NOW(),
    INTERVAL 280 HOUR)),
(13,4,'Lainnya','Laporan dinyatakan selesai oleh petugas.',DATE_SUB(NOW(),INTERVAL 278 HOUR)),
(15,
    2,
    'Penyuluhan warga',
    'Warga diberi arahan penanganan kerusakan irigasi.',
    DATE_SUB(NOW(),
    INTERVAL 330 HOUR)),
(15,2,'Lainnya','Laporan dinyatakan selesai oleh petugas.',DATE_SUB(NOW(),INTERVAL 328 HOUR));

INSERT INTO notifikasi_zona (user_id,laporan_id,judul,pesan,dibaca_at,created_at) VALUES
(3,
    1,
    'Peringatan penampakan satwa di zona Anda',
    'Ada laporan penampakan Harimau sumatra di zona tempat tinggal Anda. Laporan ini belum tentu terverifikasi. Jaga jarak, jangan mendekati atau memprovokasi satwa, dan ikuti arahan petugas.',
    NULL,
    DATE_SUB(NOW(),
    INTERVAL 52 HOUR)),
(11,
    1,
    'Peringatan penampakan satwa di zona Anda',
    'Ada laporan penampakan Harimau sumatra di zona tempat tinggal Anda. Laporan ini belum tentu terverifikasi. Jaga jarak, jangan mendekati atau memprovokasi satwa, dan ikuti arahan petugas.',
    DATE_SUB(NOW(),
    INTERVAL 48 HOUR),
    DATE_SUB(NOW(),
    INTERVAL 52 HOUR)),
(5,
    10,
    'Peringatan penampakan satwa di zona Anda',
    'Ada laporan penampakan Harimau sumatra di zona tempat tinggal Anda. Laporan ini belum tentu terverifikasi. Jaga jarak, jangan mendekati atau memprovokasi satwa, dan ikuti arahan petugas.',
    DATE_SUB(NOW(),
    INTERVAL 140 HOUR),
    DATE_SUB(NOW(),
    INTERVAL 144 HOUR)),
(11,
    10,
    'Peringatan penampakan satwa di zona Anda',
    'Ada laporan penampakan Harimau sumatra di zona tempat tinggal Anda. Laporan ini belum tentu terverifikasi. Jaga jarak, jangan mendekati atau memprovokasi satwa, dan ikuti arahan petugas.',
    DATE_SUB(NOW(),
    INTERVAL 140 HOUR),
    DATE_SUB(NOW(),
    INTERVAL 144 HOUR));
