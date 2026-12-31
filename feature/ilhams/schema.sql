-- Skema Database Modul Kegiatan dan Ormawa SKPI
-- Engine: InnoDB | Charset: utf8mb4 | Target: PHP Native (PDO)

CREATE TABLE IF NOT EXISTS kegiatan_ormawa_skpi (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    mahasiswa_id INT UNSIGNED NOT NULL,
    nama_kegiatan VARCHAR(150) NOT NULL,
    nama_ormawa VARCHAR(100) NOT NULL,
    berkas_pendukung VARCHAR(255) NULL,
    kategori ENUM('Ormawa', 'Kompetisi', 'Seminar', 'Pengabdian') NOT NULL DEFAULT 'Ormawa',
    tanggal_kegiatan DATE NOT NULL,
    status ENUM('Menunggu', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_mahasiswa_id (mahasiswa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jika tabel sudah dibuat sebelumnya tanpa kolom berkas_pendukung, jalankan sekali:
-- ALTER TABLE kegiatan_ormawa_skpi ADD COLUMN berkas_pendukung VARCHAR(255) NULL AFTER nama_ormawa;

-- Data dummy untuk demo Read (tampil data)
INSERT INTO kegiatan_ormawa_skpi
    (mahasiswa_id, nama_kegiatan, nama_ormawa, berkas_pendukung, kategori, tanggal_kegiatan, status)
VALUES
    (101, 'Ketua Panitia Pekan Ilmiah Mahasiswa', 'BEM Fakultas Teknik', NULL, 'Ormawa', '2026-02-14', 'Disetujui'),
    (102, 'Juara 2 Lomba Desain Web Nasional', 'Himpunan Mahasiswa Teknik Informatika', NULL, 'Kompetisi', '2026-03-22', 'Disetujui'),
    (103, 'Peserta Seminar Nasional Keamanan Siber', 'UKM Cyber Security', NULL, 'Seminar', '2026-04-10', 'Menunggu'),
    (104, 'Relawan Literasi Digital Desa Binaan', 'UKM Pengabdian Masyarakat', NULL, 'Pengabdian', '2026-05-05', 'Disetujui'),
    (105, 'Sekretaris Umum Periode 2025/2026', 'UKM Seni Tari', NULL, 'Ormawa', '2026-01-20', 'Ditolak');
