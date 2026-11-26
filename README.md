# SiagaSatwa

**Sistem Peringatan Dini dan Penanganan Konflik Satwa** — aplikasi web berbasis **PHP Native + MySQL** untuk proyek akhir Praktikum Pemrograman Web I.

---

## 1. Nama dan Deskripsi Proyek

**SiagaSatwa** (*"Waspada bersama, lestari selamanya"*) adalah sistem informasi berbasis web yang menghubungkan warga, petugas konservasi, dan administrator dalam upaya mitigasi konflik antara manusia dan satwa liar.

Warga dapat melaporkan penampakan satwa atau kerusakan akibat satwa dari tempat aman. Sistem secara otomatis menghitung skor dan tingkat risiko tiap zona, mengirimkan peringatan dini dalam aplikasi kepada warga lain di zona yang sama, serta menyediakan antrean prioritas dan pencatatan penanganan lapangan bagi petugas hingga laporan selesai.

### Tim Pengembang
*(Isi nama masing-masing anggota sebelum dikumpulkan.)*

| Anggota | Peran | Tanggung Jawab |
|---|---|---|
| **[Nama Anggota 1]** | Fullstack & Project Manager (PM) | Koordinasi tim dan manajemen proyek; integrasi alur pelaporan warga, statistik & monitoring, serta manajemen data master admin; pengujian alur menyeluruh dan deployment |
| **[Nama Anggota 2]** | Frontend | Tampilan CSS responsif (`assets/css/style.css`); interaksi JavaScript (`assets/js/app.js`); peta zona SVG interaktif (legenda, filter status, tooltip); antarmuka dashboard warga, petugas, admin, dan halaman publik |
| **[Nama Anggota 3]** | Backend | Perancangan skema SQL dan data contoh; koneksi PDO; autentikasi, session, dan RBAC; logika skor risiko zona dan notifikasi otomatis; alur verifikasi & penanganan petugas; keamanan (CSRF, prepared statement, rate limiting, validasi & re-encoding unggahan, endpoint `foto-laporan.php`, CSP, audit log) |

---

## 2. Latar Belakang dan Tujuan Proyek

### Latar Belakang
Wilayah penyangga kawasan konservasi—seperti studi kasus pada **Ekosistem Leuser, Aceh (Sumatra)**—kerap mengalami interaksi dan konflik antara satwa liar dan manusia. BKSDA Aceh mencatat **542 kejadian konflik gajah–manusia** dalam enam tahun terakhir (Irwandi dkk., 2026, *Biodiversitas* 27(1)), di samping kemunculan satwa dilindungi lainnya seperti harimau sumatra, beruang madu, dan orangutan. *(Catatan: Zona 1–4 pada aplikasi bersifat fiktif dan peta SVG bersifat ilustratif, bukan koordinat GPS sebenarnya.)*

Permasalahan utama yang melatarbelakangi pembuatan sistem ini meliputi:
1. **Lambatnya penyebaran peringatan dini** ke warga sekitar saat satwa berbahaya terdeteksi di suatu zona.
2. **Alur pelaporan dan tindak lanjut petugas belum terstruktur**, sehingga laporan berisiko tinggi dan laporan yang sudah menunggu lama sulit diprioritaskan.
3. **Minimnya portal informasi terpusat** yang memuat status risiko wilayah, panduan keselamatan, pengenalan satwa, dan kontak darurat petugas.

### Tujuan Proyek
- Menyediakan kanal pelaporan cepat berbasis zona beserta foto bukti yang aman bagi privasi pelapor.
- Mengotomatisasi perhitungan skor risiko zona dan pengiriman peringatan dini kepada warga di zona terdampak.
- Membantu petugas konservasi memprioritaskan verifikasi serta mencatat riwayat tindakan penanganan lapangan secara transparan.
- Memberikan akses informasi publik (peta risiko, ensiklopedia satwa, panduan edukasi, dan kontak darurat) tanpa perlu login.

---

## 3. Daftar Fitur dan Modul yang Diimplementasikan

Aplikasi ini terdiri atas **12 modul fungsional** yang saling terhubung:

1. **Modul Autentikasi & Kontrol Akses** (`auth/login.php`, `auth/register.php`, `auth/logout.php`, `includes/functions.php`)  
   Login, registrasi warga, logout berbasis `POST + CSRF`, pembatasan akses 3 peran (`warga`, `petugas`, `admin`), *rate limiting* login dan registrasi, invalidasi sesi otomatis saat password berubah, serta *idle timeout* 30 menit.
2. **Modul Profil & Zona Warga** (`warga/profil.php`)  
   Pembaruan nama, zona tempat tinggal warga, dan penggantian password mandiri dengan verifikasi password saat ini.
3. **Modul Pelaporan Konflik Satwa** (`warga/laporan_buat.php`, `warga/laporan.php`)  
   Pembuatan laporan penampakan atau kerusakan dengan foto bukti, pengeditan dan penghapusan laporan berstatus `Baru`, serta pembatasan kuota maksimal 5 laporan berstatus `Baru` per warga (menggunakan penguncian transaksi database `FOR UPDATE`).
4. **Modul Skor Risiko & Peringatan Zona Otomatis** (`includes/functions.php`, `warga/index.php`)  
   Perhitungan skor risiko zona dari seluruh laporan penampakan aktif (`Baru`, `Terverifikasi`, `Dalam Penanganan`), penentuan level (`Aman`, `Waspada`, `Siaga`, `Bahaya`), serta pengiriman notifikasi otomatis ke warga di zona yang sama apabila ada satwa berbobot `>= 3` atau status zona naik ke `Bahaya`.
5. **Modul Peta Visualisasi Risiko Zona** (`includes/peta_zona.php`, `status-zona.php`, `zona-detail.php`, `assets/js/app.js`)  
   Peta SVG dinamis dengan pewarnaan otomatis sesuai skor risiko, legenda, filter titik laporan berdasarkan status, *tooltip* interaktif, serta halaman detail per zona.
6. **Modul Verifikasi & Antrean Laporan Petugas** (`petugas/index.php`, `petugas/laporan.php`)  
   Antrean laporan yang memprioritaskan status `Baru` dan bobot risiko satwa tertinggi, indikator keterlambatan `> 24 jam`, akses aman foto bukti lewat `foto-laporan.php`, serta verifikasi atau penolakan (wajib mengisi alasan).
7. **Modul Penanganan Lapangan** (`petugas/penanganan.php`)  
   Pencatatan multi-tindakan lapangan (*Penggiringan satwa*, *Pemasangan pagar atau alarm*, *Evakuasi*, *Patroli tambahan*, *Penyuluhan warga*, *Lainnya*), perubahan status ke `Dalam Penanganan` hingga `Selesai`, serta pembatalan laporan terverifikasi yang tidak valid.
8. **Modul Statistik & Monitoring** (`petugas/statistik.php`, `admin/index.php`)  
   Statistik distribusi status laporan, penampakan aktif per zona, satwa berisiko tinggi aktif, satwa terbanyak dilaporkan, jenis tindakan petugas, tren 6 bulan terakhir, dan monitoring lintas zona untuk admin.
9. **Modul Ensiklopedia Satwa** (`ensiklopedia.php`, `satwa-detail.php`)  
   Katalog profil satwa (foto, status perlindungan, habitat, perilaku, tanda kehadiran, dan tips aman) dilengkapi fitur pencarian.
10. **Modul Panduan, Artikel Edukasi & FAQ** (`panduan.php`, `artikel-detail.php`)  
    Panduan keselamatan (sebelum, saat, dan setelah bertemu satwa), artikel edukasi, dan pertanyaan umum (FAQ).
11. **Modul Kontak Darurat Berbasis Zona** (`kontak.php`)  
    Daftar pos dan kontak petugas konservasi per zona beserta tautan panggilan langsung (`tel:`).
12. **Modul Manajemen Data Master Admin** (`admin/master.php`)  
    CRUD lengkap dengan *pagination* untuk 5 entitas master: **Pengguna**, **Zona**, **Satwa** (dengan upload & pratinjau foto), **Artikel**, dan **Kontak Darurat**, disertai perlindungan agar akun admin terakhir tidak dapat dihapus atau diturunkan perannya.

### Aturan Skor Risiko Zona
Skor dihitung dari akumulasi bobot satwa (`1` rendah, `2` sedang, `3` tinggi) pada laporan **penampakan aktif** (`Baru`, `Terverifikasi`, `Dalam Penanganan`). Laporan `Selesai` dan `Ditolak` tidak dihitung.
- **Aman (Hijau):** skor `0`
- **Waspada (Kuning):** skor `1`
- **Siaga (Oranye):** skor `2–4`, atau terdapat satwa berbobot `2`
- **Bahaya (Merah):** skor `>= 5`, atau terdapat satwa berbobot `3`

### Lapisan Keamanan Aplikasi
- Prepared statement PDO (`ATTR_EMULATE_PREPARES => false`) dan validasi tipe/panjang input.
- Hashing password dengan `password_hash()`/`password_verify()` serta kebijakan password (8–72 karakter, menolak password umum).
- Token CSRF (`random_bytes(32)` + `hash_equals()`) pada seluruh aksi `POST`.
- Validasi unggahan gambar (`finfo` + `getimagesize()`), *re-encoding* via GD untuk menghapus metadata EXIF (termasuk GPS), serta penyajian foto bukti laporan melalui endpoint terautentikasi (`foto-laporan.php`).
- Pembatasan akses langsung ke `uploads/laporan/`, `config/`, `includes/`, `database/`, dan `logs/` via `.htaccess`.
- HTTP Security Headers (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, dan `Content-Security-Policy` dengan seluruh JavaScript dipusatkan di `assets/js/app.js`).
- Pencatatan event keamanan (*login*, *rate limit*, akses `403`, kegagalan CSRF, mutasi admin, verifikasi laporan) ke `logs/security.log`.

---

## 4. Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| **Backend** | PHP Native (**PHP 8.0+**) dengan ekstensi `pdo_mysql`, `fileinfo`, dan `gd` |
| **Database** | MySQL / MariaDB (`utf8mb4_unicode_ci`, 8 tabel relasional) |
| **Frontend** | HTML5, CSS3 responsif, Vanilla JavaScript (`assets/js/app.js`), SVG |
| **Web Server** | Apache (dengan `.htaccess` / `mod_headers`) atau Nginx |
| **Dependensi Eksternal** | Tidak ada (tanpa framework dan tanpa API eksternal) |

---

## 5. Panduan Instalasi dan Konfigurasi

### A. Instalasi Lokal (XAMPP)
1. Ekstrak folder `siagasatwa` ke direktori webroot, misalnya:
   ```text
   C:\xampp\htdocs\siagasatwa\
   ```
2. Pastikan modul Apache dan MySQL berjalan di **XAMPP Control Panel**.
3. Pastikan ekstensi PHP `pdo_mysql`, `fileinfo`, dan `gd` aktif pada `php.ini` (hilangkan tanda `;` pada `extension=gd` bila belum aktif, lalu restart Apache).
4. Buka `http://localhost/phpmyadmin`, buat database baru bernama `siagasatwa_db`, lalu impor file:
   ```text
   database/siagasatwa_db.sql
   ```
   > **Catatan:** File SQL berisi perintah `DROP TABLE IF EXISTS` untuk membuat ulang seluruh tabel dan data contoh, sehingga jangan diimpor ke database yang sudah berisi data produksi.
5. Periksa konfigurasi koneksi di `config/database.php`:
   ```php
   $host    = 'localhost';
   $db      = 'siagasatwa_db';
   $user    = 'root';
   $pass    = '';
   ```
   Sesuaikan `$user` dan `$pass` apabila MySQL lokal Anda menggunakan password.
6. Pastikan folder `uploads/laporan/`, `uploads/satwa/`, dan `logs/` memiliki izin tulis (*write permission*) oleh Apache/PHP.

### B. Konfigurasi Tambahan untuk Deploy Publik (Hosting / VPS)
1. Aktifkan **HTTPS (SSL/TLS)** agar cookie sesi `Secure` dan header `Strict-Transport-Security` aktif otomatis.
2. Ubah kredensial database pada `config/database.php` (gunakan user database khusus dengan password kuat, bukan `root` tanpa password).
3. Login sebagai Admin, lalu **ganti seluruh password akun demo** dan perbarui **Kontak Darurat** contoh melalui menu **Kelola Data**.
4. Hapus folder `database/` dari webroot setelah proses impor database selesai.
5. Jika menggunakan **Nginx** (bukan Apache, sehingga `.htaccess` tidak dibaca), tambahkan blokir akses langsung pada konfigurasi `server {}` untuk `/config/`, `/includes/`, `/database/`, `/logs/`, dan `/uploads/laporan/`, serta nonaktifkan eksekusi PHP di `/uploads/satwa/`.

---

## 6. Panduan Menjalankan Aplikasi

1. Jalankan Apache dan MySQL, lalu buka browser dan akses:
   ```text
   http://localhost/siagasatwa/
   ```
2. **Jelajahi Halaman Publik** (tanpa login):  
   Buka **Beranda**, **Status Zona** (coba filter status dan tooltip peta SVG), **Info Satwa**, **Panduan & Edukasi**, serta **Kontak Darurat**.
3. **Masuk Menggunakan Akun Uji Awal** *(password awal seluruh akun demo: `password123` — wajib diganti sebelum deploy)*:

   | Peran | Email | Keterangan |
   |---|---|---|
   | **Admin** | `admin@siagasatwa.test` | Monitoring lintas zona dan CRUD seluruh data master |
   | **Petugas** | `petugas@siagasatwa.test` | Verifikasi dan penanganan laporan (petugas lain: `rudi@siagasatwa.test`) |
   | **Warga** | `warga@siagasatwa.test` | Warga Zona 1 (warga lain: `siti`, `ani`, `agus`, `dewi`, `joko`, `rina`, `bambang` @siagasatwa.test) |

   Warga baru juga dapat mendaftar secara mandiri melalui halaman **Daftar** (`auth/register.php`).

4. **Alur Pengujian Peringatan Zona Otomatis**:
   - Login sebagai **`dewi@siagasatwa.test`** (Zona 2, status awal **Siaga** dengan skor `3`), buka **+ Lapor Satwa**, lalu kirim laporan penampakan **Gajah sumatra** (bobot `2`) di **Zona 2**. Skor Zona 2 akan naik menjadi `5` (**Bahaya**).
   - Login sebagai **`agus@siagasatwa.test`** (juga Zona 2): badge merah muncul di menu **Dashboard**, banner status berubah menjadi **Bahaya**, dan notifikasi *"Zona Anda naik ke status Bahaya"* tampil di dashboard.
   - Login sebagai **`petugas@siagasatwa.test`**: verifikasi laporan di **Antrean Laporan**, catat tindakan di **Penanganan**, lalu klik **Tandai Selesai**. Skor Zona 2 kembali turun dan peringatan di dashboard Agus berubah menjadi **Berakhir**.
