-- ============================================================
-- Modul: Bebas Pustaka & Perpustakaan
-- MySQL 8.x | InnoDB | utf8mb4
-- ============================================================

CREATE TABLE IF NOT EXISTS bebas_pustaka (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nim               VARCHAR(20)  NOT NULL,
    mahasiswa_nama    VARCHAR(100) NOT NULL,
    nomor_surat       VARCHAR(50)  NULL,
    tanggal_pengajuan DATE         NOT NULL,
    jumlah_tanggungan INT UNSIGNED NOT NULL DEFAULT 0,
    total_denda       INT UNSIGNED NOT NULL DEFAULT 0,
    status            ENUM('diajukan','disetujui','ditolak') NOT NULL DEFAULT 'diajukan',
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nomor_surat (nomor_surat),
    KEY idx_nim (nim),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;