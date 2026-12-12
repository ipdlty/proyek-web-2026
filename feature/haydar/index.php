<?php
require_once 'config/database.php';
include 'includes/header.php';

// Ambil data
try {
    $stmt = $db->query("SELECT * FROM bebas_pustaka");
    $list_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
}

?>

<!-- Konter -->

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Data Bebas Pustaka & Perpustakaan</h1>
        <p class="text-sm text-gray-600">Kelola Data Bebas Pustaka & Perpustakaan</p>
    </div>
    <a href="#" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded transition">Tambah Data</a>
</div>

<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-slate-50 border-b border-gray-200 text-gray-600 text-sm">
            <tr>
                <th class="p-4">No</th>
                <th class="p-4">NIM</th>
                <th class="p-4">Nama Lengkap</th>
                <th class="p-4">Nomor Surat</th>
                <th class="p-4">Tanggal</th>
                <th class="p-4">Jumlah Tanggungan</th>
                <th class="p-4">Total Denda</th>
                <th class="p-4">Status</th>
                <th class="p-4">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
            <?php
            if(!empty($list_data)):
                $no = 1;
                foreach($list_data as $row):
            ?>
            <tr class="hover:bg-gray-50 transition">
                <td class="p-4"><?=$no++; ?></td>
                <td class="p-4"><?=$row['nim']; ?></td>
                <td class="p-4"><?=$row['mahasiswa_nama']; ?></td>
                <td class="p-4"><?=$row['nomor_surat']; ?></td>
                <td class="p-4"><?=$row['tanggal_pengajuan']; ?></td>
                <td class="p-4"><?=$row['jumlah_tanggungan']; ?></td>
                <td class="p-4"><?=$row['total_denda']; ?></td>
                <td class="p-4"><?=$row['status']; ?></td>
                <td class="p-4 text-blue-600">Edit Delete</td>
            </tr>
            <?php endforeach;?>
            <?php else:?>
                <tr>
                    <td colspan='9' class="p-4 text-center text-gray-500">Belum ada data</td>
                </tr>
            <?php endif;?>
        </tbody>
    </table>
</div>

<?php
// Footer
include 'includes/footer.php';
?>