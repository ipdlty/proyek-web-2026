<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!punya_role(['admin', 'dosen'])) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$type = strtolower(trim((string) ($_GET['type'] ?? 'pdf')));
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

$sql = 'SELECT id, mahasiswa_id, nama_kegiatan, nama_ormawa, berkas_pendukung, kategori, tanggal_kegiatan, status
        FROM kegiatan_ormawa_skpi';
if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY tanggal_kegiatan DESC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

if ($type === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_skpi_unim.xls"');

    echo "\xEF\xBB\xBF";
    echo "<table border='1'>";
    echo '<tr>'
        . '<th>No</th>'
        . '<th>ID Mahasiswa</th>'
        . '<th>Nama Kegiatan</th>'
        . '<th>Ormawa / Penyelenggara</th>'
        . '<th>Kategori</th>'
        . '<th>Tanggal</th>'
        . '<th>Status</th>'
        . '<th>Berkas</th>'
        . '</tr>';

    foreach ($data as $i => $r) {
        echo '<tr>'
            . '<td>' . ($i + 1) . '</td>'
            . '<td style="mso-number-format:\'\\@\'">' . e($r['mahasiswa_id']) . '</td>'
            . '<td>' . e($r['nama_kegiatan']) . '</td>'
            . '<td>' . e($r['nama_ormawa']) . '</td>'
            . '<td>' . e($r['kategori']) . '</td>'
            . '<td>' . e($r['tanggal_kegiatan']) . '</td>'
            . '<td>' . e($r['status'] ?? '-') . '</td>'
            . '<td>' . e($r['berkas_pendukung'] ?? '-') . '</td>'
            . '</tr>';
    }

    echo '</table>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Data Kegiatan &amp; Ormawa SKPI - UNIM</title>
  <link rel="icon" type="image/png" href="assets/logo-unim.png">
  <style>
    body {
      font-family: Arial, system-ui, -apple-system, sans-serif;
      font-size: 12px;
      color: #0f172a;
      margin: 24px;
      line-height: 1.5;
    }
    .toolbar {
      display: flex;
      gap: 8px;
      margin-bottom: 16px;
    }
    .btn {
      padding: 6px 12px;
      border-radius: 6px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #0f172a;
      font-size: 12px;
      cursor: pointer;
      text-decoration: none;
    }
    .btn-primary {
      background: #047857;
      border-color: #047857;
      color: #ffffff;
    }
    .kop {
      display: flex;
      align-items: center;
      gap: 16px;
      border-bottom: 3px double #0f172a;
      padding-bottom: 12px;
      margin-bottom: 16px;
    }
    .kop img {
      height: 54px;
      width: auto;
    }
    .kop h1 {
      margin: 0;
      font-size: 16px;
    }
    .kop p {
      margin: 2px 0 0;
      font-size: 12px;
      color: #475569;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 12px;
    }
    th, td {
      border: 1px solid #333333;
      padding: 6px 8px;
      text-align: left;
    }
    thead th {
      background: #f1f5f9;
    }
    .ttd {
      margin-top: 32px;
      display: flex;
      justify-content: flex-end;
    }
    .ttd-box {
      width: 240px;
      text-align: center;
    }
    .ttd-space {
      height: 56px;
    }
    @media print {
      body { margin: 12px; }
      .no-print { display: none; }
    }
  </style>
</head>
<body onload="window.print()">
  <div class="toolbar no-print">
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="export.php?type=excel<?= $kategoriFilter !== '' ? '&amp;kategori=' . urlencode($kategoriFilter) : '' ?><?= $statusFilter !== '' ? '&amp;status=' . urlencode($statusFilter) : '' ?><?= $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : '' ?>" class="btn">Download Excel (.xls)</a>
    <a href="includes/index.php" class="btn">Kembali ke Dashboard</a>
  </div>

  <header class="kop">
    <img src="assets/logo-unim.png" alt="Logo Universitas Islam Majapahit (UNIM)">
    <div>
      <h1>UNIVERSITAS ISLAM MAJAPAHIT (UNIM)</h1>
      <p>Laporan Rekapitulasi Kegiatan &amp; Organisasi Kemahasiswaan (SKPI)</p>
      <p>Dicetak pada: <?= e(date('d-m-Y H:i')) ?> WIB | Total Data: <?= count($data) ?> catatan</p>
    </div>
  </header>

  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>ID Mahasiswa</th>
        <th>Nama Kegiatan / Jabatan</th>
        <th>Ormawa / Penyelenggara</th>
        <th>Kategori</th>
        <th>Tanggal</th>
        <th>Status</th>
        <th>Berkas</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($data === []): ?>
        <tr>
          <td colspan="8" style="text-align:center;">Tidak ada data untuk dicetak.</td>
        </tr>
      <?php else: ?>
        <?php foreach ($data as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e((string) $r['mahasiswa_id']) ?></td>
            <td><?= e($r['nama_kegiatan']) ?></td>
            <td><?= e($r['nama_ormawa']) ?></td>
            <td><?= e($r['kategori']) ?></td>
            <td><?= e($r['tanggal_kegiatan']) ?></td>
            <td><?= e($r['status'] ?? '-') ?></td>
            <td><?= !empty($r['berkas_pendukung']) ? e($r['berkas_pendukung']) : '-' ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="ttd">
    <div class="ttd-box">
      <p>Mojokerto, <?= e(date('d F Y')) ?></p>
      <p>Bagian Kemahasiswaan &amp; SKPI UNIM</p>
      <div class="ttd-space"></div>
      <p><strong>( ____________________ )</strong></p>
    </div>
  </div>
</body>
</html>
