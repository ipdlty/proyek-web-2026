<?php
require_once 'config/database.php';
include 'includes/header.php';

$error = null;
$success = null;

// Proses Simpan (Tambah / Edit) saat form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id           = $_POST['id'] ?? '';
    $nim          = trim($_POST['nim'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $prodi_id     = trim($_POST['prodi_id'] ?? ''); // Pastikan name di form HTML juga 'prodi_id' (atau ganti $_POST['prodi'] jika belum diubah)
    $angkatan     = trim($_POST['angkatan'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $status       = trim($_POST['status'] ?? 'Aktif');

    try {
        if ($id !== '') {
            // UPDATE data
            $sql = "UPDATE mahasiswa 
                    SET nim = :nim, 
                        nama_lengkap = :nama_lengkap, 
                        prodi_id = :prodi_id, 
                        angkatan = :angkatan, 
                        email = :email, 
                        status = :status 
                    WHERE id = :id";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':nim'          => $nim,
                ':nama_lengkap' => $nama_lengkap,
                ':prodi_id'     => $prodi_id,
                ':angkatan'     => $angkatan,
                ':email'        => $email,
                ':status'       => $status,
                ':id'           => $id,
            ]);
            $success = "Data berhasil diperbarui.";
        } else {
            // INSERT data baru (kolom created_at otomatis terisi CURRENT_TIMESTAMP)
            $sql = "INSERT INTO mahasiswa (nim, nama_lengkap, prodi_id, angkatan, email, status) 
                    VALUES (:nim, :nama_lengkap, :prodi_id, :angkatan, :email, :status)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':nim'          => $nim,
                ':nama_lengkap' => $nama_lengkap,
                ':prodi_id'     => $prodi_id,
                ':angkatan'     => $angkatan,
                ':email'        => $email,
                ':status'       => $status,
            ]);
            $success = "Data berhasil ditambahkan.";
        }

        // REDIRECT ke GET agar tidak muncul Confirm Form Resubmission saat F5
        $halaman_saat_ini = basename($_SERVER['PHP_SELF']);
        header("Location: " . $halaman_saat_ini);
        exit; 
    } catch (PDOException $e) {
        $error = "Gagal menyimpan data: " . $e->getMessage();
    }
}

// Ambil data tabel mahasiswa
try {
    $stmt = $db->query("SELECT * FROM mahasiswa ORDER BY id DESC");
    $list_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
}

?>

<!-- Notifikasi -->
<?php if ($success): ?>
    <div class="bg-green-100 text-green-800 px-4 py-3 rounded mb-4 text-sm">
        <?= htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-100 text-red-800 px-4 py-3 rounded mb-4 text-sm">
        <?= htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- konten -->
 <div class="flex justify-between item-center">
    <div>
        <h1 class="text-2x1 font-bold">Data Mahasiswa</h1>
        <p class="text-sm">Kelola Data Mahasiswa</p>
    </div>
   <button type="button" onclick="bukaModalTambah()"
            class="bg-blue-600 text-white px-4 py-4 rounded hover:bg-blue-700 transition">
            Tambah Data
        </button>
    

    
</div>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50 text-gray-600 text-sm">
            <tr>
                <th class="p-4">no</th>
                <th class="p-4">nim</th>
                <th class="p-4">nama</th>
                <th class="p-4">prodi</th>
                <th class="p-4">angkatan</th>
                <th class="p-4">email</th>
                <th class="p-4">status</th>
                <th class="p-4">aksi</th>
            </tr>
        </thead>
        <tbody class="text-sm text-gray-700">
            <?php if (!empty($list_data)): ?>
                <?php $no = 1; foreach ($list_data as $row): ?>
                <tr class="border-t">
                    <td class="p-4"><?= $no++ ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['nim']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['prodi_id']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['angkatan']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['email']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['status']) ?></td>
                    <td class="p-4">
                        <button type="button"
                            onclick='bukaModalEdit(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP); ?>)'
                            class="text-blue-600 hover:underline font-medium">
                            Edit
                        </button>
                        <a href="hapus.php?id=<?= $row['id'] ?>" class="text-red-600 ml-2">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="p-4 text-center">Belum ada data</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- MODAL TAMBAH / EDIT DATA -->
<div id="modalForm" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h2 id="modalJudul" class="text-lg font-bold text-gray-800">Tambah Data Wisuda</h2>
            <button type="button" onclick="tutupModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>

        <form method="POST" action="" class="space-y-4">
            <!-- Kosong = Tambah, Berisi ID = Edit -->
            <input type="hidden" name="id" id="inputId">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                <input type="text" name="nim" id="inputNim" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" id="inputNama" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ID Program Studi</label>
                <input type="number" name="prodi_id" id="inputProdiId" min="1" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Angkatan</label>
                <input type="number" name="angkatan" id="inputAngkatan" min="1900" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email" id="inputEmail" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="inputStatus" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="Aktif">Aktif</option>
                    <option value="Cuti">Cuti</option>
                    <option value="Lulus">Lulus</option>
                    <option value="Drop Out">Drop Out</option>
                    <option value="Mengundurkan Diri">Mengundurkan Diri</option>
                    <option value="Non-Aktif">Non-Aktif</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t">
                <button type="button" onclick="tutupModal()"
                    class="px-4 py-2 text-sm rounded border text-gray-600 hover:bg-gray-100">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 text-sm rounded bg-blue-600 text-white hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById('modalForm');
const modalJudul = document.getElementById('modalJudul');
const inputId = document.getElementById('inputId');
const inputNim = document.getElementById('inputNim');
const inputNama = document.getElementById('inputNama');
const inputProdiId = document.getElementById('inputProdiId');
const inputAngkatan = document.getElementById('inputAngkatan');
const inputEmail = document.getElementById('inputEmail');
const inputStatus = document.getElementById('inputStatus');

function bukaModalTambah() {
    modalJudul.textContent = 'Tambah Data Mahasiswa';
    inputId.value = '';
    inputNim.value = '';
    inputNama.value = '';
    inputProdiId.value = '';
    inputAngkatan.value = '';
    inputEmail.value = '';
    inputStatus.value = 'Aktif';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function bukaModalEdit(data) {
    modalJudul.textContent = 'Edit Data Mahasiswa';
    inputId.value = data.id;
    inputNim.value = data.nim;
    inputNama.value = data.nama_lengkap;
    inputProdiId.value = data.prodi_id;
    inputAngkatan.value = data.angkatan;
    inputEmail.value = data.email;
    inputStatus.value = data.status;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function tutupModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
<?php
include 'includes/footer.php'
?>

