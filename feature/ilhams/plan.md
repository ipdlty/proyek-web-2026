# Rencana Modul Kegiatan dan Ormawa SKPI (`ilhams`) — UNIM

## 1. Tujuan Modul
Menyediakan sistem pengelolaan kegiatan kemahasiswaan dan organisasi mahasiswa (Ormawa) Universitas Islam Majapahit (UNIM) untuk kebutuhan Surat Keterangan Pendamping Ijazah (SKPI) berbasis PHP Native (PDO) dan MySQL (`InnoDB`, `utf8mb4`), dilengkapi fitur upload berkas aman (validasi MIME `finfo`, batas 2 MB, proteksi `uploads/.htaccess`), kontrol role (`auth.php`), serta export laporan Excel & PDF (`export.php`).

## 2. Struktur File
- `../config/database.php` — Koneksi PDO global ke database `si_kampus_db`.
- `assets/logo-unim.png` — Logo resmi Universitas Islam Majapahit (UNIM).
- `uploads/.htaccess` — Proteksi folder upload agar skrip PHP/PHTML/PHAR tidak bisa dieksekusi.
- `auth.php` — Pengelola sesi dan pengecekan role (`punya_role(['admin', 'dosen'])`).
- `index.php` — Entry point modul yang mengarahkan langsung ke `includes/index.php`.
- `export.php` — Export laporan Excel (`.xls`) dan Cetak/Simpan PDF berformat kop resmi UNIM (dibatasi role `admin` dan `dosen`).
- `print.php` — Alias cetak laporan yang meneruskan ke `export.php`.
- `schema.sql` — Skema tabel utama `kegiatan_ormawa_skpi` (termasuk kolom `berkas_pendukung`) beserta 5 data dummy awal.
- `includes/functions.php` — Helper sanitasi output, token CSRF, flash message, `uploadBerkas()`, dan validasi input.
- `includes/header.php` — Layout header, switcher role demo, sidebar UNIM, tautan [e-Learning UNIM](https://elearning.unim.ac.id/login/index.php), favicon, dan CSS responsif.
- `includes/footer.php` — Footer serta script progressive enhancement untuk modal dialog, validasi form, live search, dan sorting tabel.
- `includes/index.php` — Controller & halaman utama (CRUD lengkap + upload berkas, verifikasi cepat status, filter kategori/status, pencarian, dan statistik global).

## 3. Cara Menjalankan Demo
1. Pastikan Apache & MySQL berjalan di Laragon.
2. Pastikan kolom `berkas_pendukung` sudah ada pada tabel `kegiatan_ormawa_skpi` (jalankan `schema.sql` atau `ALTER TABLE`).
3. Buka di browser: `http://localhost/proyek-web-2026/feature/ilhams/`.
