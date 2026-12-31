<?php
declare(strict_types=1);

const SKPI_CATEGORIES = ['Ormawa', 'Kompetisi', 'Seminar', 'Pengabdian'];
const SKPI_STATUSES = ['Menunggu', 'Disetujui', 'Ditolak'];
const SKPI_MAX_UPLOAD_BYTES = 2 * 1024 * 1024; // 2 MB

/**
 * Escape string safely for HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Return or generate the session CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verifyCsrfToken(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Store a flash notification message in session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the flash notification from session.
 *
 * @return array{type: string, message: string}|null
 */
function consumeFlash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Validate and store an uploaded supporting document safely.
 * Checks upload error code, 2 MB limit, and real MIME type via finfo.
 *
 * @return array{ok: bool, nama?: string|null, pesan?: string}
 */
function uploadBerkas(array $file, string $uploadDir = __DIR__ . '/../uploads'): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'nama' => null];
    }

    if (in_array($errorCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return ['ok' => false, 'pesan' => 'Ukuran file melebihi batas maksimal 2 MB.'];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'pesan' => 'Terjadi kesalahan saat mengunggah file.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > SKPI_MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'pesan' => 'Ukuran file melebihi batas maksimal 2 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'pesan' => 'Berkas unggahan tidak valid.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo !== false ? finfo_file($finfo, $tmpName) : false;
    if ($finfo !== false) {
        unset($finfo);
    }

    $izinkan = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];

    if (!is_string($mime) || !isset($izinkan[$mime])) {
        $mimeLabel = is_string($mime) ? $mime : 'tidak dikenal';
        return ['ok' => false, 'pesan' => "Tipe file tidak diizinkan ({$mimeLabel}). Hanya PDF, JPG, PNG."];
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'pesan' => 'Gagal menyiapkan folder penyimpanan uploads.'];
    }

    $namaBaru = 'berkas_' . bin2hex(random_bytes(12)) . '.' . $izinkan[$mime];
    $tujuan = rtrim($uploadDir, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . $namaBaru;

    if (!move_uploaded_file($tmpName, $tujuan)) {
        return ['ok' => false, 'pesan' => 'Gagal memindahkan file ke folder uploads.'];
    }

    return ['ok' => true, 'nama' => $namaBaru];
}

/**
 * Validate and normalize SKPI create/update input payload.
 *
 * @return array{errors: array<string, string>, data: array<string, mixed>}
 */
function validateSkpiPayload(array $input): array
{
    $errors = [];

    $mahasiswaIdRaw = trim((string) ($input['mahasiswa_id'] ?? ''));
    $namaKegiatan = trim((string) ($input['nama_kegiatan'] ?? ''));
    $namaOrmawa = trim((string) ($input['nama_ormawa'] ?? ''));
    $kategori = trim((string) ($input['kategori'] ?? ''));
    $tanggalKegiatan = trim((string) ($input['tanggal_kegiatan'] ?? ''));
    $status = trim((string) ($input['status'] ?? 'Menunggu'));

    if ($mahasiswaIdRaw === '' || !ctype_digit($mahasiswaIdRaw) || (int) $mahasiswaIdRaw <= 0) {
        $errors['mahasiswa_id'] = 'ID Mahasiswa wajib berupa angka bulat positif.';
    }

    $kegiatanLen = mb_strlen($namaKegiatan, 'UTF-8');
    if ($kegiatanLen < 3 || $kegiatanLen > 150) {
        $errors['nama_kegiatan'] = 'Nama kegiatan wajib diisi (3–150 karakter).';
    }

    $ormawaLen = mb_strlen($namaOrmawa, 'UTF-8');
    if ($ormawaLen < 2 || $ormawaLen > 100) {
        $errors['nama_ormawa'] = 'Nama Ormawa/penyelenggara wajib diisi (2–100 karakter).';
    }

    if (!in_array($kategori, SKPI_CATEGORIES, true)) {
        $errors['kategori'] = 'Kategori kegiatan tidak valid.';
    }

    $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $tanggalKegiatan);
    $dateErrors = DateTimeImmutable::getLastErrors();
    $hasDateError = $dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0);
    if ($parsedDate === false || $hasDateError || $parsedDate->format('Y-m-d') !== $tanggalKegiatan) {
        $errors['tanggal_kegiatan'] = 'Tanggal kegiatan wajib menggunakan format YYYY-MM-DD yang valid.';
    }

    if (!in_array($status, SKPI_STATUSES, true)) {
        $errors['status'] = 'Status verifikasi tidak valid.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'mahasiswa_id' => (int) $mahasiswaIdRaw,
            'nama_kegiatan' => $namaKegiatan,
            'nama_ormawa' => $namaOrmawa,
            'kategori' => $kategori,
            'tanggal_kegiatan' => $tanggalKegiatan,
            'status' => $status,
        ],
    ];
}

/**
 * Return Tailwind badge classes for an SKPI status.
 */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Disetujui' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
        'Menunggu' => 'bg-amber-100 text-amber-800 border border-amber-200',
        'Ditolak' => 'bg-rose-100 text-rose-800 border border-rose-200',
        default => 'bg-slate-100 text-slate-800 border border-slate-200',
    };
}

/**
 * Return Tailwind badge classes for an SKPI category.
 */
function categoryBadgeClass(string $category): string
{
    return match ($category) {
        'Ormawa' => 'bg-sky-50 text-sky-800 border border-sky-200',
        'Kompetisi' => 'bg-violet-50 text-violet-800 border border-violet-200',
        'Seminar' => 'bg-teal-50 text-teal-800 border border-teal-200',
        'Pengabdian' => 'bg-orange-50 text-orange-800 border border-orange-200',
        default => 'bg-slate-50 text-slate-700 border border-slate-200',
    };
}
