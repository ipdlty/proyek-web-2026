<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/functions.php';

$csrfToken = getCsrfToken();
$activeRole = getCurrentRole();
$boleh_kelola = punya_role(['admin', 'dosen']);

// Handle POST mutations (Switch Role, Create, Update, Verify Status, Delete) with PRG pattern
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sesi keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.');
        header('Location: index.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    $returnQuery = trim((string) ($_POST['return_query'] ?? ''));
    $redirectTarget = 'index.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

    if ($action === 'switch_role') {
        $requestedRole = trim((string) ($_POST['role'] ?? ''));
        if (setCurrentRole($requestedRole)) {
            setFlash('success', 'Role aktif berhasil diubah menjadi "' . ucfirst($requestedRole) . '".');
        } else {
            setFlash('error', 'Role yang dipilih tidak valid.');
        }
        header('Location: ' . $redirectTarget);
        exit;
    }

    if (!$boleh_kelola) {
        setFlash('error', 'Akses ditolak: hanya role Admin atau Dosen yang dapat mengubah data.');
        header('Location: ' . $redirectTarget);
        exit;
    }

    try {
        if ($action === 'create') {
            $validation = validateSkpiPayload($_POST);
            if ($validation['errors'] !== []) {
                setFlash('error', implode(' ', $validation['errors']));
                header('Location: ' . $redirectTarget);
                exit;
            }

            $hasilUpload = uploadBerkas($_FILES['berkas'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
            if (!$hasilUpload['ok']) {
                setFlash('error', (string) ($hasilUpload['pesan'] ?? 'Gagal mengunggah berkas pendukung.'));
                header('Location: ' . $redirectTarget);
                exit;
            }

            $namaBerkas = $hasilUpload['nama'] ?? null;
            $data = $validation['data'];

            $stmt = $pdo->prepare(
                'INSERT INTO kegiatan_ormawa_skpi
                    (mahasiswa_id, nama_kegiatan, nama_ormawa, berkas_pendukung, kategori, tanggal_kegiatan, status)
                 VALUES
                    (:mahasiswa_id, :nama_kegiatan, :nama_ormawa, :berkas_pendukung, :kategori, :tanggal_kegiatan, :status)'
            );
            $stmt->execute([
                ':mahasiswa_id' => $data['mahasiswa_id'],
                ':nama_kegiatan' => $data['nama_kegiatan'],
                ':nama_ormawa' => $data['nama_ormawa'],
                ':berkas_pendukung' => $namaBerkas,
                ':kategori' => $data['kategori'],
                ':tanggal_kegiatan' => $data['tanggal_kegiatan'],
                ':status' => $data['status'],
            ]);

            setFlash('success', 'Catatan kegiatan SKPI berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $validation = validateSkpiPayload($_POST);

            if ($id === false || $id === null || $id <= 0) {
                setFlash('error', 'ID catatan tidak valid.');
                header('Location: ' . $redirectTarget);
                exit;
            }

            if ($validation['errors'] !== []) {
                setFlash('error', implode(' ', $validation['errors']));
                header('Location: ' . $redirectTarget);
                exit;
            }

            $hasilUpload = uploadBerkas($_FILES['berkas'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
            if (!$hasilUpload['ok']) {
                setFlash('error', (string) ($hasilUpload['pesan'] ?? 'Gagal mengunggah berkas pendukung.'));
                header('Location: ' . $redirectTarget);
                exit;
            }

            $namaBerkas = $hasilUpload['nama'] ?? null;
            $data = $validation['data'];

            $stmt = $pdo->prepare(
                'UPDATE kegiatan_ormawa_skpi
                 SET mahasiswa_id = :mahasiswa_id,
                     nama_kegiatan = :nama_kegiatan,
                     nama_ormawa = :nama_ormawa,
                     berkas_pendukung = COALESCE(:berkas_pendukung, berkas_pendukung),
                     kategori = :kategori,
                     tanggal_kegiatan = :tanggal_kegiatan,
                     status = :status
                 WHERE id = :id'
            );
            $stmt->execute([
                ':id' => $id,
                ':mahasiswa_id' => $data['mahasiswa_id'],
                ':nama_kegiatan' => $data['nama_kegiatan'],
                ':nama_ormawa' => $data['nama_ormawa'],
                ':berkas_pendukung' => $namaBerkas,
                ':kategori' => $data['kategori'],
                ':tanggal_kegiatan' => $data['tanggal_kegiatan'],
                ':status' => $data['status'],
            ]);

            setFlash('success', 'Perubahan catatan SKPI berhasil disimpan.');
        } elseif ($action === 'verify') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $newStatus = trim((string) ($_POST['status'] ?? ''));

            if ($id === false || $id === null || $id <= 0 || !in_array($newStatus, SKPI_STATUSES, true)) {
                setFlash('error', 'Data verifikasi tidak valid.');
                header('Location: ' . $redirectTarget);
                exit;
            }

            $stmt = $pdo->prepare('UPDATE kegiatan_ormawa_skpi SET status = :status WHERE id = :id');
            $stmt->execute([
                ':id' => $id,
                ':status' => $newStatus,
            ]);

            setFlash('success', "Status catatan SKPI berhasil diperbarui menjadi \"{$newStatus}\".");
        } elseif ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id <= 0) {
                setFlash('error', 'ID catatan untuk dihapus tidak valid.');
                header('Location: ' . $redirectTarget);
                exit;
            }

            $stmt = $pdo->prepare('DELETE FROM kegiatan_ormawa_skpi WHERE id = :id');
            $stmt->execute([':id' => $id]);

            setFlash('success', 'Catatan kegiatan SKPI berhasil dihapus.');
        } else {
            setFlash('error', 'Aksi tidak dikenali.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Kesalahan database: ' . $e->getMessage());
    }

    header('Location: ' . $redirectTarget);
    exit;
}

// Read & sanitize GET filter parameters
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$kategoriFilter = trim((string) ($_GET['kategori'] ?? ''));
$searchQuery = trim((string) ($_GET['q'] ?? ''));

if (!in_array($statusFilter, SKPI_STATUSES, true)) {
    $statusFilter = '';
}
if (!in_array($kategoriFilter, SKPI_CATEGORIES, true)) {
    $kategoriFilter = '';
}

$conditions = [];
$params = [];

if ($statusFilter !== '') {
    $conditions[] = 'status = :status';
    $params[':status'] = $statusFilter;
}
if ($kategoriFilter !== '') {
    $conditions[] = 'kategori = :kategori';
    $params[':kategori'] = $kategoriFilter;
}
if ($searchQuery !== '') {
    $conditions[] = '(nama_kegiatan LIKE :q1 OR nama_ormawa LIKE :q2 OR CAST(mahasiswa_id AS CHAR) LIKE :q3)';
    $likeValue = '%' . $searchQuery . '%';
    $params[':q1'] = $likeValue;
    $params[':q2'] = $likeValue;
    $params[':q3'] = $likeValue;
}

$sql = 'SELECT id, mahasiswa_id, nama_kegiatan, nama_ormawa, berkas_pendukung, kategori, tanggal_kegiatan, status, created_at
        FROM kegiatan_ormawa_skpi';

if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY tanggal_kegiatan DESC, id DESC';

$records = [];
$stats = [
    'total' => 0,
    'disetujui' => 0,
    'menunggu' => 0,
    'ditolak' => 0,
];
$categoryCounts = array_fill_keys(SKPI_CATEGORIES, 0);
$errorMessage = null;

try {
    $statsStmt = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'Disetujui'), 0) AS disetujui,
            COALESCE(SUM(status = 'Menunggu'), 0) AS menunggu,
            COALESCE(SUM(status = 'Ditolak'), 0) AS ditolak
         FROM kegiatan_ormawa_skpi"
    );
    $statsRow = $statsStmt->fetch();
    if ($statsRow !== false) {
        $stats = [
            'total' => (int) $statsRow['total'],
            'disetujui' => (int) $statsRow['disetujui'],
            'menunggu' => (int) $statsRow['menunggu'],
            'ditolak' => (int) $statsRow['ditolak'],
        ];
    }

    $catStmt = $pdo->query('SELECT kategori, COUNT(*) AS jumlah FROM kegiatan_ormawa_skpi GROUP BY kategori');
    foreach ($catStmt->fetchAll() as $catRow) {
        if (isset($categoryCounts[$catRow['kategori']])) {
            $categoryCounts[$catRow['kategori']] = (int) $catRow['jumlah'];
        }
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
} catch (PDOException $e) {
    $errorMessage = 'Gagal mengambil data tabel kegiatan_ormawa_skpi: ' . $e->getMessage();
}

$filteredCount = count($records);
$isFiltered = $statusFilter !== '' || $kategoriFilter !== '' || $searchQuery !== '';
$flash = consumeFlash();

$currentQueryParts = [];
if ($kategoriFilter !== '') {
    $currentQueryParts['kategori'] = $kategoriFilter;
}
if ($statusFilter !== '') {
    $currentQueryParts['status'] = $statusFilter;
}
if ($searchQuery !== '') {
    $currentQueryParts['q'] = $searchQuery;
}
$currentQueryString = http_build_query($currentQueryParts);

$buildFilterUrl = static function (?string $kategori, ?string $status, string $q): string {
    $query = [];
    if ($kategori !== null && $kategori !== '') {
        $query['kategori'] = $kategori;
    }
    if ($status !== null && $status !== '') {
        $query['status'] = $status;
    }
    if ($q !== '') {
        $query['q'] = $q;
    }
    $qs = http_build_query($query);
    return 'index.php' . ($qs !== '' ? '?' . $qs : '');
};

include __DIR__ . '/header.php';
?>

<?php if ($flash !== null): ?>
  <?php
  $flashClasses = $flash['type'] === 'success'
      ? 'bg-emerald-50 border-emerald-300 text-emerald-900'
      : 'bg-rose-50 border-rose-300 text-rose-900';
  ?>
  <div role="status" aria-live="polite" class="rounded-lg border px-4 py-3 text-sm flex items-center justify-between gap-3 <?= $flashClasses ?>">
    <span><?= e($flash['message']) ?></span>
    <a href="<?= e($buildFilterUrl($kategoriFilter, $statusFilter, $searchQuery)) ?>" class="text-xs font-semibold underline shrink-0">Tutup</a>
  </div>
<?php endif; ?>

<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="bg-white rounded-lg border border-slate-200 p-4 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-slate-500 font-medium">Total Catatan</p>
    <p class="text-2xl font-bold text-slate-900 mt-1"><?= $stats['total'] ?></p>
    <p class="text-xs text-slate-500 mt-1">Seluruh data SKPI UNIM</p>
  </div>
  <div class="bg-white rounded-lg border border-slate-200 p-4 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-slate-500 font-medium">Disetujui</p>
    <p class="text-2xl font-bold text-emerald-700 mt-1"><?= $stats['disetujui'] ?></p>
    <p class="text-xs text-slate-500 mt-1">
      <?= $stats['total'] > 0 ? round(($stats['disetujui'] / $stats['total']) * 100) : 0 ?>% terverifikasi
    </p>
  </div>
  <div class="bg-white rounded-lg border border-slate-200 p-4 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-slate-500 font-medium">Menunggu</p>
    <p class="text-2xl font-bold text-amber-600 mt-1"><?= $stats['menunggu'] ?></p>
    <p class="text-xs text-slate-500 mt-1">Perlu verifikasi operator</p>
  </div>
  <div class="bg-white rounded-lg border border-slate-200 p-4 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-slate-500 font-medium">Ditolak</p>
    <p class="text-2xl font-bold text-rose-600 mt-1"><?= $stats['ditolak'] ?></p>
    <p class="text-xs text-slate-500 mt-1">Perlu perbaikan berkas</p>
  </div>
</section>

<section class="bg-white rounded-lg border border-slate-200 p-4 shadow-sm">
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
    <div>
      <h1 class="text-lg font-semibold text-slate-900">Daftar Kegiatan &amp; Ormawa SKPI</h1>
      <p class="text-sm text-slate-500">
        Rekap aktivitas kemahasiswaan UNIM &bull; Menampilkan <strong id="live-row-count" class="text-slate-700"><?= $filteredCount ?></strong> dari <?= $stats['total'] ?> catatan.
      </p>
    </div>

    <?php if ($boleh_kelola): ?>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-open-create class="inline-flex items-center gap-1.5 bg-emerald-700 hover:bg-emerald-600 text-white text-sm font-medium px-4 py-2 rounded-lg shadow-sm cursor-pointer">
          <span>+ Tambah Kegiatan SKPI</span>
        </button>
        <a href="../export.php?type=pdf<?= $currentQueryString !== '' ? '&amp;' . e($currentQueryString) : '' ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium px-3 py-2 rounded-lg">
          Export PDF
        </a>
        <a href="../export.php?type=excel<?= $currentQueryString !== '' ? '&amp;' . e($currentQueryString) : '' ?>" class="inline-flex items-center bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-medium px-3 py-2 rounded-lg">
          Export Excel (.xls)
        </a>
      </div>
    <?php endif; ?>
  </div>

  <!-- Quick Category Pills (1-click filter) -->
  <div class="flex flex-wrap items-center gap-2 mb-4 pb-3 border-b border-slate-100" aria-label="Filter cepat kategori">
    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 mr-1">Kategori:</span>
    <a href="<?= e($buildFilterUrl('', $statusFilter, $searchQuery)) ?>"
       class="px-3 py-1.5 rounded-full text-xs font-medium border transition-colors <?= $kategoriFilter === '' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' ?>">
      Semua (<?= $stats['total'] ?>)
    </a>
    <?php foreach (SKPI_CATEGORIES as $cat): ?>
      <a href="<?= e($buildFilterUrl($cat, $statusFilter, $searchQuery)) ?>"
         class="px-3 py-1.5 rounded-full text-xs font-medium border transition-colors <?= $kategoriFilter === $cat ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' ?>">
        <?= e($cat) ?> (<?= $categoryCounts[$cat] ?>)
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Search & Explicit Filter Form -->
  <search>
    <form action="index.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end mb-4">
      <div class="lg:col-span-5">
        <label for="filter-q" class="block text-xs font-medium text-slate-600 mb-1">Cari Kegiatan / Ormawa / ID Mahasiswa</label>
        <input type="search" id="filter-q" name="q" value="<?= e($searchQuery) ?>"
               placeholder="Ketik nama kegiatan, BEM, UKM, atau ID..."
               autocorrect="off" autocapitalize="none" spellcheck="false"
               class="w-full min-h-[42px] border border-slate-400 rounded-lg px-3 py-2 text-sm bg-white text-slate-900">
      </div>

      <div class="lg:col-span-3">
        <label for="filter-kategori" class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
        <select id="filter-kategori" name="kategori" class="w-full min-h-[42px] border border-slate-400 rounded-lg px-3 py-2 text-sm bg-white text-slate-900 cursor-pointer">
          <option value="">Semua Kategori</option>
          <?php foreach (SKPI_CATEGORIES as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $kategoriFilter === $cat ? 'selected' : '' ?>>
              <?= e($cat) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-2">
        <label for="filter-status" class="block text-xs font-medium text-slate-600 mb-1">Status</label>
        <select id="filter-status" name="status" class="w-full min-h-[42px] border border-slate-400 rounded-lg px-3 py-2 text-sm bg-white text-slate-900 cursor-pointer">
          <option value="">Semua Status</option>
          <?php foreach (SKPI_STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
              <?= e($st) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="lg:col-span-2 flex items-center gap-2">
        <button type="submit" class="flex-1 min-h-[42px] bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium px-4 py-2 rounded-lg cursor-pointer">
          Terapkan
        </button>
        <?php if ($isFiltered): ?>
          <a href="index.php" class="min-h-[42px] inline-flex items-center justify-center px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
            Reset
          </a>
        <?php endif; ?>
      </div>
    </form>
  </search>

  <?php if ($errorMessage !== null): ?>
    <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
      <?= e($errorMessage) ?>
    </div>
  <?php elseif ($records === []): ?>
    <div class="p-8 text-center border border-dashed border-slate-300 rounded-lg bg-slate-50">
      <p class="text-sm font-medium text-slate-700">Belum ada data kegiatan atau ormawa SKPI yang sesuai filter.</p>
      <p class="text-xs text-slate-500 mt-1">Coba ubah filter pencarian atau tambahkan catatan baru.</p>
      <?php if ($isFiltered): ?>
        <a href="index.php" class="inline-block mt-3 text-sm font-medium text-emerald-700 hover:underline">Tampilkan Semua Data</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div id="table-sort-status" role="status" class="visually-hidden"></div>
    <div tabindex="0" role="region" aria-labelledby="skpi-table-caption" class="table-wrapper border border-slate-200 rounded-lg">
      <table id="skpi-table" class="skpi-table text-sm">
        <caption id="skpi-table-caption" class="visually-hidden">
          Tabel daftar kegiatan dan ormawa SKPI mahasiswa Universitas Islam Majapahit
        </caption>
        <thead>
          <tr class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider">
            <th scope="col" data-type="text" class="is-sortable border-b border-slate-200">
              <button type="button" data-sort-col aria-description="Sortable" class="sort-btn">
                Nama Kegiatan <span class="sort-indicator" aria-hidden="true"></span>
              </button>
            </th>
            <th scope="col" data-type="number" class="is-sortable border-b border-slate-200">
              <button type="button" data-sort-col aria-description="Sortable" class="sort-btn">
                ID Mhs <span class="sort-indicator" aria-hidden="true"></span>
              </button>
            </th>
            <th scope="col" data-type="text" class="is-sortable border-b border-slate-200">
              <button type="button" data-sort-col aria-description="Sortable" class="sort-btn">
                Ormawa <span class="sort-indicator" aria-hidden="true"></span>
              </button>
            </th>
            <th scope="col" class="px-4 py-3 text-left border-b border-slate-200 whitespace-nowrap">Berkas</th>
            <th scope="col" data-type="text" class="is-sortable border-b border-slate-200">
              <button type="button" data-sort-col aria-description="Sortable" class="sort-btn">
                Kategori <span class="sort-indicator" aria-hidden="true"></span>
              </button>
            </th>
            <th scope="col" data-type="text" aria-sort="descending" class="is-sortable border-b border-slate-200">
              <button type="button" data-sort-col aria-description="Sortable" class="sort-btn">
                Tanggal <span class="sort-indicator" aria-hidden="true"></span>
              </button>
            </th>
            <th scope="col" data-type="text" class="is-sortable border-b border-slate-200">
              <button type="button" data-sort-col aria-description="Sortable" class="sort-btn">
                Status <span class="sort-indicator" aria-hidden="true"></span>
              </button>
            </th>
            <th scope="col" data-type="text" class="is-sortable border-b border-slate-200">
              <button type="button" data-sort-col aria-description="Sortable" class="sort-btn">
                Dibuat <span class="sort-indicator" aria-hidden="true"></span>
              </button>
            </th>
            <th scope="col" class="px-4 py-3 text-left border-b border-slate-200 whitespace-nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          <?php foreach ($records as $row): ?>
            <?php
            $recordJson = e(json_encode([
                'id' => (int) $row['id'],
                'mahasiswa_id' => (int) $row['mahasiswa_id'],
                'nama_kegiatan' => $row['nama_kegiatan'],
                'nama_ormawa' => $row['nama_ormawa'],
                'berkas_pendukung' => $row['berkas_pendukung'],
                'kategori' => $row['kategori'],
                'tanggal_kegiatan' => $row['tanggal_kegiatan'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
            ], JSON_UNESCAPED_UNICODE));
            $searchHaystack = strtolower($row['nama_kegiatan'] . ' ' . $row['nama_ormawa'] . ' ' . $row['mahasiswa_id'] . ' ' . $row['kategori'] . ' ' . $row['status']);
            ?>
            <tr class="hover:bg-slate-50" data-search="<?= e($searchHaystack) ?>">
              <th scope="row" class="px-4 py-3 text-slate-900">
                <?= e($row['nama_kegiatan']) ?>
              </th>
              <td class="px-4 py-3 text-slate-700" data-value="<?= e((string) $row['mahasiswa_id']) ?>">
                <?= e((string) $row['mahasiswa_id']) ?>
              </td>
              <td class="px-4 py-3 text-slate-700">
                <?= e($row['nama_ormawa']) ?>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <?php if (!empty($row['berkas_pendukung'])): ?>
                  <a href="../uploads/<?= urlencode((string) $row['berkas_pendukung']) ?>" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline text-xs font-medium">
                    Lihat Berkas
                  </a>
                <?php else: ?>
                  <span class="text-slate-400 text-xs">-</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3">
                <span class="inline-block px-2.5 py-0.5 rounded-md text-xs font-medium <?= categoryBadgeClass((string) $row['kategori']) ?>">
                  <?= e($row['kategori']) ?>
                </span>
              </td>
              <td class="px-4 py-3 text-slate-600 whitespace-nowrap" data-value="<?= e($row['tanggal_kegiatan']) ?>">
                <?= e($row['tanggal_kegiatan']) ?>
              </td>
              <td class="px-4 py-3" data-value="<?= e($row['status']) ?>">
                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium <?= statusBadgeClass((string) $row['status']) ?>">
                  <?= e($row['status']) ?>
                </span>
              </td>
              <td class="px-4 py-3 text-slate-500 whitespace-nowrap" data-value="<?= e($row['created_at']) ?>">
                <?= e($row['created_at']) ?>
              </td>
              <td class="px-4 py-3">
                <div class="flex flex-wrap items-center gap-1.5">
                  <button type="button" data-open-detail data-record="<?= $recordJson ?>" class="px-2.5 py-1 text-xs font-medium rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 cursor-pointer">
                    Detail
                  </button>
                  <?php if ($boleh_kelola): ?>
                    <button type="button" data-open-edit data-record="<?= $recordJson ?>" class="px-2.5 py-1 text-xs font-medium rounded border border-sky-300 bg-sky-50 hover:bg-sky-100 text-sky-800 cursor-pointer">
                      Edit
                    </button>
                    <?php if ($row['status'] !== 'Disetujui'): ?>
                      <form method="POST" action="index.php" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="verify">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="status" value="Disetujui">
                        <input type="hidden" name="return_query" value="<?= e($currentQueryString) ?>">
                        <button type="submit" class="px-2.5 py-1 text-xs font-medium rounded border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 cursor-pointer">
                          Setujui
                        </button>
                      </form>
                    <?php endif; ?>
                    <?php if ($row['status'] !== 'Ditolak'): ?>
                      <form method="POST" action="index.php" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="verify">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="status" value="Ditolak">
                        <input type="hidden" name="return_query" value="<?= e($currentQueryString) ?>">
                        <button type="submit" class="px-2.5 py-1 text-xs font-medium rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 cursor-pointer">
                          Tolak
                        </button>
                      </form>
                    <?php endif; ?>
                    <button type="button" data-open-delete data-record="<?= $recordJson ?>" class="px-2.5 py-1 text-xs font-medium rounded border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-800 cursor-pointer">
                      Hapus
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- Modal Form Tambah / Edit Catatan SKPI -->
<dialog id="modal-skpi-form" closedby="any" aria-labelledby="modal-form-title" class="rounded-xl border border-slate-200 shadow-2xl p-0 w-[min(94vw,560px)] bg-white text-slate-800 m-auto">
  <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
    <h1 id="modal-form-title" class="text-base font-semibold text-slate-900">Tambah Catatan Kegiatan / Ormawa SKPI</h1>
    <button type="button" data-close-dialog aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-800 px-2 py-1 rounded text-sm font-medium cursor-pointer">&times;</button>
  </div>

  <form id="skpi-crud-form" method="POST" action="index.php" enctype="multipart/form-data" class="p-6 space-y-4" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" id="form-action" name="action" value="create">
    <input type="hidden" id="form-id" name="id" value="">
    <input type="hidden" name="return_query" value="<?= e($currentQueryString) ?>">

    <div>
      <label for="mahasiswa_id" class="block text-sm font-medium text-slate-700 mb-1">ID Mahasiswa <span aria-hidden="true" class="text-rose-600">*</span></label>
      <input type="text" id="mahasiswa_id" name="mahasiswa_id" inputmode="numeric" pattern="[1-9][0-9]*"
             placeholder="Contoh: 106" required autofocus aria-describedby="help-mahasiswa_id err-mahasiswa_id"
             class="w-full min-h-[44px] border border-slate-400 rounded-lg px-3 py-2 text-sm">
      <p id="help-mahasiswa_id" class="text-xs text-slate-500 mt-1">Masukkan angka ID mahasiswa (tanpa huruf atau spasi).</p>
      <p id="err-mahasiswa_id" class="text-xs text-rose-600 mt-1 hidden" role="alert"></p>
    </div>

    <div>
      <label for="nama_kegiatan" class="block text-sm font-medium text-slate-700 mb-1">Nama Kegiatan / Jabatan Ormawa <span aria-hidden="true" class="text-rose-600">*</span></label>
      <input type="text" id="nama_kegiatan" name="nama_kegiatan" minlength="3" maxlength="150"
             placeholder="Contoh: Juara 1 Lomba Web Design Tingkat Nasional" required aria-describedby="err-nama_kegiatan"
             class="w-full min-h-[44px] border border-slate-400 rounded-lg px-3 py-2 text-sm">
      <p id="err-nama_kegiatan" class="text-xs text-rose-600 mt-1 hidden" role="alert"></p>
    </div>

    <div>
      <label for="nama_ormawa" class="block text-sm font-medium text-slate-700 mb-1">Nama Ormawa / Penyelenggara <span aria-hidden="true" class="text-rose-600">*</span></label>
      <input type="text" id="nama_ormawa" name="nama_ormawa" list="ormawa-unim-list" minlength="2" maxlength="100"
             placeholder="Contoh: BEM Fakultas Teknik UNIM" required aria-describedby="err-nama_ormawa"
             class="w-full min-h-[44px] border border-slate-400 rounded-lg px-3 py-2 text-sm">
      <datalist id="ormawa-unim-list">
        <option value="BEM Universitas Islam Majapahit"></option>
        <option value="DPM Universitas Islam Majapahit"></option>
        <option value="BEM Fakultas Teknik"></option>
        <option value="Himpunan Mahasiswa Teknik Informatika"></option>
        <option value="UKM Cyber Security"></option>
        <option value="UKM Pengabdian Masyarakat"></option>
        <option value="UKM Seni Tari"></option>
        <option value="UKM Penalaran &amp; Riset"></option>
      </datalist>
      <p id="err-nama_ormawa" class="text-xs text-rose-600 mt-1 hidden" role="alert"></p>
    </div>

    <div>
      <label for="berkas" class="block text-sm font-medium text-slate-700 mb-1">Bukti Pendukung (PDF / JPG / PNG, Maks. 2MB)</label>
      <input type="file" id="berkas" name="berkas" accept=".pdf,.jpg,.jpeg,.png"
             class="w-full border border-slate-400 rounded-lg px-3 py-2 text-sm bg-white file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
      <p id="current-berkas-info" class="text-xs text-emerald-700 mt-1 hidden"></p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="kategori" class="block text-sm font-medium text-slate-700 mb-1">Kategori <span aria-hidden="true" class="text-rose-600">*</span></label>
        <select id="kategori" name="kategori" required aria-describedby="err-kategori"
                class="w-full min-h-[44px] border border-slate-400 rounded-lg px-3 py-2 text-sm bg-white">
          <?php foreach (SKPI_CATEGORIES as $cat): ?>
            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
        <p id="err-kategori" class="text-xs text-rose-600 mt-1 hidden" role="alert"></p>
      </div>

      <div>
        <label for="tanggal_kegiatan" class="block text-sm font-medium text-slate-700 mb-1">Tanggal Kegiatan <span aria-hidden="true" class="text-rose-600">*</span></label>
        <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" required aria-describedby="err-tanggal_kegiatan"
               class="w-full min-h-[44px] border border-slate-400 rounded-lg px-3 py-2 text-sm">
        <p id="err-tanggal_kegiatan" class="text-xs text-rose-600 mt-1 hidden" role="alert"></p>
      </div>
    </div>

    <div>
      <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status Verifikasi <span aria-hidden="true" class="text-rose-600">*</span></label>
      <select id="status" name="status" required aria-describedby="err-status"
              class="w-full min-h-[44px] border border-slate-400 rounded-lg px-3 py-2 text-sm bg-white">
        <?php foreach (SKPI_STATUSES as $st): ?>
          <option value="<?= e($st) ?>"><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
      <p id="err-status" class="text-xs text-rose-600 mt-1 hidden" role="alert"></p>
    </div>

    <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" data-close-dialog class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
        Batal
      </button>
      <button id="form-submit-btn" type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white text-sm font-medium cursor-pointer">
        Simpan Catatan
      </button>
    </div>
  </form>
</dialog>

<!-- Modal Detail Catatan SKPI -->
<dialog id="modal-skpi-detail" closedby="any" aria-labelledby="modal-detail-title" class="rounded-xl border border-slate-200 shadow-2xl p-0 w-[min(94vw,500px)] bg-white text-slate-800 m-auto">
  <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
    <h1 id="modal-detail-title" class="text-base font-semibold text-slate-900">Detail Catatan SKPI UNIM</h1>
    <button type="button" data-close-dialog aria-label="Tutup dialog" class="text-slate-500 hover:text-slate-800 px-2 py-1 rounded text-sm font-medium cursor-pointer">&times;</button>
  </div>
  <div class="p-6 space-y-3 text-sm">
    <div>
      <span class="text-xs uppercase tracking-wide text-slate-500 block">Nama Kegiatan</span>
      <p id="detail-nama-kegiatan" class="font-semibold text-slate-900 mt-0.5"></p>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <span class="text-xs uppercase tracking-wide text-slate-500 block">ID Mahasiswa</span>
        <p id="detail-mahasiswa-id" class="font-medium text-slate-800 mt-0.5"></p>
      </div>
      <div>
        <span class="text-xs uppercase tracking-wide text-slate-500 block">Kategori</span>
        <p id="detail-kategori" class="font-medium text-slate-800 mt-0.5"></p>
      </div>
    </div>
    <div>
      <span class="text-xs uppercase tracking-wide text-slate-500 block">Ormawa / Penyelenggara</span>
      <p id="detail-nama-ormawa" class="font-medium text-slate-800 mt-0.5"></p>
    </div>
    <div>
      <span class="text-xs uppercase tracking-wide text-slate-500 block">Berkas Pendukung</span>
      <p id="detail-berkas" class="mt-0.5 text-slate-700"></p>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <span class="text-xs uppercase tracking-wide text-slate-500 block">Tanggal Kegiatan</span>
        <p id="detail-tanggal" class="font-medium text-slate-800 mt-0.5"></p>
      </div>
      <div>
        <span class="text-xs uppercase tracking-wide text-slate-500 block">Status</span>
        <p id="detail-status" class="font-medium text-slate-800 mt-0.5"></p>
      </div>
    </div>
    <div>
      <span class="text-xs uppercase tracking-wide text-slate-500 block">Waktu Dicatat</span>
      <p id="detail-created" class="text-slate-600 mt-0.5"></p>
    </div>
  </div>
  <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
    <button type="button" data-close-dialog autofocus class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium cursor-pointer">
      Tutup
    </button>
  </div>
</dialog>

<!-- Modal Konfirmasi Hapus -->
<dialog id="modal-skpi-delete" closedby="any" aria-labelledby="modal-delete-title" class="rounded-xl border border-slate-200 shadow-2xl p-0 w-[min(94vw,440px)] bg-white text-slate-800 m-auto">
  <div class="px-6 py-4 border-b border-slate-200">
    <h1 id="modal-delete-title" class="text-base font-semibold text-rose-700">Hapus Catatan SKPI?</h1>
  </div>
  <form method="POST" action="index.php" class="p-6 space-y-4">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" id="delete-id-input" name="id" value="">
    <input type="hidden" name="return_query" value="<?= e($currentQueryString) ?>">

    <p class="text-sm text-slate-600">
      Catatan <strong id="delete-item-name" class="text-slate-900"></strong> akan dihapus permanen dari database. Tindakan ini tidak dapat dibatalkan.
    </p>

    <div class="flex items-center justify-end gap-2 pt-2">
      <button type="button" data-close-dialog autofocus class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
        Batal
      </button>
      <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium cursor-pointer">
        Ya, Hapus
      </button>
    </div>
  </form>
</dialog>

<?php include __DIR__ . '/footer.php'; ?>
