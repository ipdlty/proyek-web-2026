# Plan: Modul Bebas Pustaka & Perpustakaan

Stack: PHP Native (PDO) · MySQL 8.4 (InnoDB, utf8mb4) · Laragon · HeidiSQL

---

## 1. Tujuan

Mahasiswa mengajukan surat bebas pustaka. Petugas perpustakaan memeriksa tanggungan, lalu menyetujui atau menolak. Jika disetujui, sistem menerbitkan nomor surat otomatis.

## 2. Scope

**Masuk (MVP):**
- Mahasiswa: ajukan permohonan, lihat daftar dan status pengajuan sendiri.
- Petugas: lihat semua pengajuan, filter status, isi tanggungan dan denda, setujui atau tolak.
- Nomor surat otomatis saat disetujui.

**Tidak masuk (dulu):**
- Tabel peminjaman buku dan master mahasiswa (milik modul lain).
- Cetak PDF surat, notifikasi, upload berkas.

**Keterbatasan yang harus disadari:** karena tidak ada tabel peminjaman, `jumlah_tanggungan` dan `total_denda` diisi manual oleh petugas. Nanti, saat modul peminjaman ada, kedua kolom ini bisa dihitung otomatis lewat query. Untuk MVP, cukup manual.

## 3. Database

File: `scheme.sql` (struktur) dan `seed.sql` (data dummy, dijalankan sekali).

Tabel tunggal `bebas_pustaka`:

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT UNSIGNED PK AI | |
| mahasiswa_id | INT UNSIGNED | referensi modul Mahasiswa, tanpa FK |
| nomor_surat | VARCHAR(50) NULL, UNIQUE | terisi saat disetujui |
| tanggal_pengajuan | DATE | |
| jumlah_tanggungan | INT UNSIGNED DEFAULT 0 | buku belum kembali |
| total_denda | INT UNSIGNED DEFAULT 0 | rupiah |
| status | ENUM('diajukan','disetujui','ditolak') | default `diajukan` |
| created_at | TIMESTAMP | otomatis |

## 4. Aturan Bisnis

1. Satu mahasiswa hanya boleh punya **satu** pengajuan berstatus `diajukan` pada satu waktu.
2. Disetujui **hanya jika** `jumlah_tanggungan = 0` **dan** `total_denda = 0`.
3. Jika tidak memenuhi, status menjadi `ditolak`.
4. Nomor surat hanya dibuat saat status berubah ke `disetujui`, format: `BP/PERPUS/{tahun}/{id 3 digit}`.
5. Pengajuan yang sudah `disetujui` atau `ditolak` tidak bisa diubah lagi. Mahasiswa yang ditolak boleh mengajukan ulang sebagai baris baru.

## 5. Struktur Folder

```
bebas-pustaka/
├── config/
│   └── database.php        # koneksi PDO
├── src/
│   └── BebasPustaka.php    # semua query modul (class model)
├── public/
│   ├── index.php           # daftar pengajuan (Read)
│   ├── ajukan.php          # form pengajuan (Create)
│   └── proses.php          # setujui / tolak (Update, khusus petugas)
├── database/
│   ├── scheme.sql
│   └── seed.sql
└── plan.md
```

## 6. Halaman dan Alur

| Halaman | Aksi | Siapa |
|---|---|---|
| `index.php` | Tampil daftar, filter status | Mahasiswa (data sendiri), Petugas (semua) |
| `ajukan.php` | Form → INSERT status `diajukan` | Mahasiswa |
| `proses.php` | Isi tanggungan dan denda → setujui/tolak | Petugas |

Alur: Mahasiswa ajukan → status `diajukan` → petugas periksa dan isi tanggungan/denda → sistem set `disetujui` + nomor surat, atau `ditolak` → mahasiswa melihat hasil di `index.php`.

## 7. Kode Inti

**config/database.php**

```php
<?php
$dsn = 'mysql:host=127.0.0.1;dbname=NAMA_DATABASE_KAMU;charset=utf8mb4';
$pdo = new PDO($dsn, 'root', '', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
```

**src/BebasPustaka.php**

```php
<?php
class BebasPustaka
{
    public function __construct(private PDO $pdo) {}

    // READ: semua atau filter status
    public function daftar(?string $status = null, ?int $mahasiswaId = null): array
    {
        $sql = "SELECT * FROM bebas_pustaka WHERE 1=1";
        $params = [];
        if ($status)      { $sql .= " AND status = ?";       $params[] = $status; }
        if ($mahasiswaId) { $sql .= " AND mahasiswa_id = ?"; $params[] = $mahasiswaId; }
        $sql .= " ORDER BY tanggal_pengajuan DESC, id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // CREATE: cegah pengajuan ganda yang masih diproses
    public function ajukan(int $mahasiswaId): int
    {
        $cek = $this->pdo->prepare(
            "SELECT COUNT(*) FROM bebas_pustaka WHERE mahasiswa_id = ? AND status = 'diajukan'"
        );
        $cek->execute([$mahasiswaId]);
        if ($cek->fetchColumn() > 0) {
            throw new RuntimeException('Masih ada pengajuan yang diproses.');
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO bebas_pustaka (mahasiswa_id, tanggal_pengajuan) VALUES (?, CURDATE())"
        );
        $stmt->execute([$mahasiswaId]);
        return (int) $this->pdo->lastInsertId();
    }

    // UPDATE: petugas memproses pengajuan
    public function proses(int $id, int $tanggungan, int $denda): string
    {
        $this->pdo->beginTransaction();
        try {
            $row = $this->pdo->prepare(
                "SELECT status FROM bebas_pustaka WHERE id = ? FOR UPDATE"
            );
            $row->execute([$id]);
            $data = $row->fetch();

            if (!$data || $data['status'] !== 'diajukan') {
                throw new RuntimeException('Pengajuan tidak ditemukan atau sudah diproses.');
            }

            if ($tanggungan === 0 && $denda === 0) {
                $status = 'disetujui';
                $nomor  = sprintf('BP/PERPUS/%d/%03d', date('Y'), $id);
            } else {
                $status = 'ditolak';
                $nomor  = null;
            }

            $upd = $this->pdo->prepare(
                "UPDATE bebas_pustaka
                 SET jumlah_tanggungan = ?, total_denda = ?, status = ?, nomor_surat = ?
                 WHERE id = ?"
            );
            $upd->execute([$tanggungan, $denda, $status, $nomor, $id]);

            $this->pdo->commit();
            return $status;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
```

## 8. Keamanan

- Semua query memakai **prepared statement**, tanpa konkatenasi input user.
- Output ke HTML dibungkus `htmlspecialchars()` untuk mencegah XSS.
- `proses.php` wajib cek role petugas dari session. Jangan percaya `mahasiswa_id` dari form: ambil dari session.
- Validasi input: `tanggungan` dan `denda` harus integer >= 0.
- Form POST diberi token CSRF.

## 9. Tahapan Kerja

| # | Tugas | Selesai jika |
|---|---|---|
| 1 | Jalankan `scheme.sql` + `seed.sql` di database | Tabel dan 5 baris tampil di HeidiSQL |
| 2 | Buat `config/database.php` | Koneksi berhasil tanpa error |
| 3 | Buat `BebasPustaka::daftar()` + `index.php` | Data dummy tampil di browser |
| 4 | Tambah filter status | Filter mengubah hasil tabel |
| 5 | Buat `ajukan()` + `ajukan.php` | Baris baru muncul, pengajuan ganda ditolak |
| 6 | Buat `proses()` + `proses.php` | Setujui → ada nomor surat; ada tanggungan → ditolak |
| 7 | Pasang cek role dan CSRF | Mahasiswa tidak bisa membuka `proses.php` |
| 8 | Rapikan tampilan | Tabel terbaca, pesan sukses/gagal jelas |

## 10. Checklist Pengujian

- [ ] Daftar menampilkan 5 data dummy, urut tanggal terbaru.
- [ ] Filter `disetujui` hanya menampilkan 2 baris.
- [ ] Mahasiswa dengan pengajuan `diajukan` tidak bisa mengajukan lagi.
- [ ] Proses dengan tanggungan 0 dan denda 0 → `disetujui` + nomor surat terisi.
- [ ] Proses dengan tanggungan > 0 atau denda > 0 → `ditolak`, nomor surat kosong.
- [ ] Memproses pengajuan yang sudah selesai ditolak dengan pesan error.
- [ ] Input `<script>` di field apa pun tidak tereksekusi di halaman.

## 11. Pengembangan Lanjutan

- Hitung tanggungan dan denda otomatis dari tabel peminjaman (modul lain).
- Cetak surat bebas pustaka sebagai PDF.
- Riwayat dan laporan bulanan untuk perpustakaan.