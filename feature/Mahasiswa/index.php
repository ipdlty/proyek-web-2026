<?php
require_once 'config/database.php';

$allowed_statuses = ['Aktif', 'Cuti', 'Lulus', 'Drop Out', 'Mengundurkan Diri', 'Non-Aktif'];

// Proses request POST dari JS (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $action = $_POST['action'] ?? 'save';

    try {
        if ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'ID mahasiswa tidak valid.',
                ]);
                exit;
            }

            $stmt = $db->prepare('DELETE FROM mahasiswa WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Data mahasiswa tidak ditemukan atau sudah dihapus.',
                ]);
                exit;
            }

            $list_data = $db->query('SELECT * FROM mahasiswa ORDER BY id DESC')->fetchAll();
            echo json_encode([
                'status'  => 'success',
                'message' => 'Data mahasiswa berhasil dihapus.',
                'data'    => $list_data,
            ]);
            exit;
        }

        if ($action === 'save') {
            $id           = trim($_POST['id'] ?? '');
            $nim          = trim($_POST['nim'] ?? '');
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $prodi_id     = trim($_POST['prodi_id'] ?? '');
            $angkatan     = trim($_POST['angkatan'] ?? '');
            $email        = trim($_POST['email'] ?? '');
            $status       = trim($_POST['status'] ?? 'Aktif');

            if ($nim === '' || $nama_lengkap === '' || $prodi_id === '' || $angkatan === '' || $email === '' || $status === '') {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Semua field wajib diisi.',
                ]);
                exit;
            }

            if (!filter_var($prodi_id, FILTER_VALIDATE_INT) || (int)$prodi_id < 1) {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'ID Program Studi harus berupa angka minimal 1.',
                ]);
                exit;
            }

            if (!filter_var($angkatan, FILTER_VALIDATE_INT) || (int)$angkatan < 1900 || (int)$angkatan > 2100) {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Angkatan harus berupa tahun yang valid (1900-2100).',
                ]);
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Format email tidak valid.',
                ]);
                exit;
            }

            if (!in_array($status, $allowed_statuses, true)) {
                http_response_code(400);
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Status mahasiswa tidak valid.',
                ]);
                exit;
            }

            if ($id !== '') {
                $id_int = filter_var($id, FILTER_VALIDATE_INT);
                if (!$id_int || $id_int <= 0) {
                    http_response_code(400);
                    echo json_encode([
                        'status'  => 'error',
                        'message' => 'ID mahasiswa tidak valid.',
                    ]);
                    exit;
                }

                $cek = $db->prepare('SELECT id FROM mahasiswa WHERE id = :id');
                $cek->execute([':id' => $id_int]);
                if (!$cek->fetch()) {
                    http_response_code(404);
                    echo json_encode([
                        'status'  => 'error',
                        'message' => 'Data mahasiswa yang akan diubah tidak ditemukan.',
                    ]);
                    exit;
                }

                $sql = 'UPDATE mahasiswa
                        SET nim = :nim,
                            nama_lengkap = :nama_lengkap,
                            prodi_id = :prodi_id,
                            angkatan = :angkatan,
                            email = :email,
                            status = :status
                        WHERE id = :id';
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':nim'          => $nim,
                    ':nama_lengkap' => $nama_lengkap,
                    ':prodi_id'     => (int)$prodi_id,
                    ':angkatan'     => (int)$angkatan,
                    ':email'        => $email,
                    ':status'       => $status,
                    ':id'           => $id_int,
                ]);
                $message = 'Data mahasiswa berhasil diperbarui.';
            } else {
                $sql = 'INSERT INTO mahasiswa (nim, nama_lengkap, prodi_id, angkatan, email, status)
                        VALUES (:nim, :nama_lengkap, :prodi_id, :angkatan, :email, :status)';
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':nim'          => $nim,
                    ':nama_lengkap' => $nama_lengkap,
                    ':prodi_id'     => (int)$prodi_id,
                    ':angkatan'     => (int)$angkatan,
                    ':email'        => $email,
                    ':status'       => $status,
                ]);
                $message = 'Data mahasiswa berhasil ditambahkan.';
            }

            $list_data = $db->query('SELECT * FROM mahasiswa ORDER BY id DESC')->fetchAll();
            echo json_encode([
                'status'  => 'success',
                'message' => $message,
                'data'    => $list_data,
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Aksi tidak dikenali.',
        ]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        $errorCode = $e->errorInfo[1] ?? null;
        if ($errorCode === 1062) {
            $msg = 'Gagal menyimpan data: NIM atau Email sudah terdaftar.';
        } elseif ($errorCode === 1452) {
            $msg = 'Gagal menyimpan data: ID Program Studi tidak ditemukan.';
        } elseif ($errorCode === 1451) {
            $msg = 'Gagal menghapus data: Data masih digunakan oleh tabel lain.';
        } else {
            $msg = 'Terjadi kesalahan database: ' . $e->getMessage();
        }

        echo json_encode([
            'status'  => 'error',
            'message' => $msg,
        ]);
        exit;
    }
}

// Ambil data tabel mahasiswa untuk tampilan awal (Read)
$error = null;
$list_data = [];
try {
    $stmt = $db->query('SELECT * FROM mahasiswa ORDER BY id DESC');
    $list_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Gagal mengambil data: ' . $e->getMessage();
}

include 'includes/header.php';
?>

<!-- Header Konten -->
<div class="flex justify-between items-center mb-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Data Mahasiswa</h1>
        <p class="text-sm text-gray-500">Kelola Data Mahasiswa</p>
    </div>
    <button type="button" onclick="bukaModalTambah()"
        class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition text-sm font-medium">
        + Tambah Data
    </button>
</div>

<!-- Notifikasi Sukses / Gagal di atas tabel data -->
<div id="notifikasiContainer" class="mb-4 <?= $error ? '' : 'hidden' ?>">
    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded text-sm flex items-center justify-between" role="alert">
            <span><?= htmlspecialchars($error); ?></span>
            <button type="button" onclick="sembunyikanNotifikasi()" class="font-bold text-lg leading-none ml-4">&times;</button>
        </div>
    <?php endif; ?>
</div>

<!-- Tabel Data Mahasiswa -->
<div class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50 text-gray-600 text-sm">
            <tr>
                <th class="p-4">No</th>
                <th class="p-4">NIM</th>
                <th class="p-4">Nama</th>
                <th class="p-4">Prodi</th>
                <th class="p-4">Angkatan</th>
                <th class="p-4">Email</th>
                <th class="p-4">Status</th>
                <th class="p-4">Aksi</th>
            </tr>
        </thead>
        <tbody id="tabelBody" class="text-sm text-gray-700">
            <?php if (!empty($list_data)): ?>
                <?php $no = 1; foreach ($list_data as $row): ?>
                <tr class="border-t hover:bg-gray-50">
                    <td class="p-4"><?= $no++ ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['nim']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['prodi_id']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['angkatan']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['email']) ?></td>
                    <td class="p-4"><?= htmlspecialchars($row['status']) ?></td>
                    <td class="p-4 whitespace-nowrap">
                        <button type="button"
                            onclick="bukaModalEditById(<?= (int)$row['id'] ?>)"
                            class="text-blue-600 hover:underline font-medium">
                            Edit
                        </button>
                        <button type="button"
                            onclick="bukaModalHapus(<?= (int)$row['id'] ?>)"
                            class="text-red-600 hover:underline font-medium ml-3">
                            Delete
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="p-4 text-center text-gray-500">Belum ada data</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- MODAL TAMBAH / EDIT DATA -->
<div id="modalForm" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h2 id="modalJudul" class="text-lg font-bold text-gray-800">Tambah Data Mahasiswa</h2>
            <button type="button" onclick="tutupModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>

        <form id="formMahasiswa" class="space-y-4">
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
                <input type="number" name="angkatan" id="inputAngkatan" min="1900" max="2100" required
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
                <button type="submit" id="btnSimpan"
                    class="px-4 py-2 text-sm rounded bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div id="modalHapus" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-sm p-6">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h2 class="text-lg font-bold text-gray-800">Konfirmasi Hapus</h2>
            <button type="button" onclick="tutupModalHapus()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>
        <p class="text-sm text-gray-600 mb-6">
            Apakah Anda yakin ingin menghapus data mahasiswa <strong id="hapusNamaMahasiswa" class="text-gray-800"></strong>?
        </p>
        <div class="flex justify-end gap-2 pt-3 border-t">
            <button type="button" onclick="tutupModalHapus()"
                class="px-4 py-2 text-sm rounded border text-gray-600 hover:bg-gray-100">
                Batal
            </button>
            <button type="button" id="btnKonfirmasiHapus" onclick="prosesHapus()"
                class="px-4 py-2 text-sm rounded bg-red-600 text-white hover:bg-red-700 disabled:opacity-50">
                Hapus
            </button>
        </div>
    </div>
</div>

<script>
let dataMahasiswa = <?= json_encode($list_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> || [];
let idAkanDihapus = null;

const modal = document.getElementById('modalForm');
const modalHapus = document.getElementById('modalHapus');
const modalJudul = document.getElementById('modalJudul');
const formMahasiswa = document.getElementById('formMahasiswa');
const tabelBody = document.getElementById('tabelBody');
const notifikasiContainer = document.getElementById('notifikasiContainer');
const btnSimpan = document.getElementById('btnSimpan');
const btnKonfirmasiHapus = document.getElementById('btnKonfirmasiHapus');
const hapusNamaMahasiswa = document.getElementById('hapusNamaMahasiswa');

const inputId = document.getElementById('inputId');
const inputNim = document.getElementById('inputNim');
const inputNama = document.getElementById('inputNama');
const inputProdiId = document.getElementById('inputProdiId');
const inputAngkatan = document.getElementById('inputAngkatan');
const inputEmail = document.getElementById('inputEmail');
const inputStatus = document.getElementById('inputStatus');

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function tampilkanNotifikasi(tipe, pesan) {
    const isSuccess = tipe === 'success';
    const kelasWarna = isSuccess
        ? 'bg-green-100 border border-green-400 text-green-800'
        : 'bg-red-100 border border-red-400 text-red-800';

    notifikasiContainer.innerHTML = `
        <div class="${kelasWarna} px-4 py-3 rounded text-sm flex items-center justify-between" role="alert">
            <span>${escapeHtml(pesan)}</span>
            <button type="button" onclick="sembunyikanNotifikasi()" class="font-bold text-lg leading-none ml-4">&times;</button>
        </div>
    `;
    notifikasiContainer.classList.remove('hidden');
}

function sembunyikanNotifikasi() {
    notifikasiContainer.innerHTML = '';
    notifikasiContainer.classList.add('hidden');
}

function renderTabel(rows) {
    dataMahasiswa = Array.isArray(rows) ? rows : [];

    if (dataMahasiswa.length === 0) {
        tabelBody.innerHTML = `
            <tr>
                <td colspan="8" class="p-4 text-center text-gray-500">Belum ada data</td>
            </tr>
        `;
        return;
    }

    tabelBody.innerHTML = dataMahasiswa.map((row, index) => `
        <tr class="border-t hover:bg-gray-50">
            <td class="p-4">${index + 1}</td>
            <td class="p-4">${escapeHtml(row.nim)}</td>
            <td class="p-4">${escapeHtml(row.nama_lengkap)}</td>
            <td class="p-4">${escapeHtml(row.prodi_id)}</td>
            <td class="p-4">${escapeHtml(row.angkatan)}</td>
            <td class="p-4">${escapeHtml(row.email)}</td>
            <td class="p-4">${escapeHtml(row.status)}</td>
            <td class="p-4 whitespace-nowrap">
                <button type="button"
                    onclick="bukaModalEditById(${Number(row.id)})"
                    class="text-blue-600 hover:underline font-medium">
                    Edit
                </button>
                <button type="button"
                    onclick="bukaModalHapus(${Number(row.id)})"
                    class="text-red-600 hover:underline font-medium ml-3">
                    Delete
                </button>
            </td>
        </tr>
    `).join('');
}

function bukaModalTambah() {
    modalJudul.textContent = 'Tambah Data Mahasiswa';
    formMahasiswa.reset();
    inputId.value = '';
    inputStatus.value = 'Aktif';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    inputNim.focus();
}

function bukaModalEditById(id) {
    const data = dataMahasiswa.find(item => Number(item.id) === Number(id));
    if (!data) {
        tampilkanNotifikasi('error', 'Data mahasiswa tidak ditemukan.');
        return;
    }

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
    inputNim.focus();
}

function tutupModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function bukaModalHapus(id) {
    const data = dataMahasiswa.find(item => Number(item.id) === Number(id));
    if (!data) {
        tampilkanNotifikasi('error', 'Data mahasiswa tidak ditemukan.');
        return;
    }

    idAkanDihapus = Number(data.id);
    hapusNamaMahasiswa.textContent = `${data.nama_lengkap} (${data.nim})`;
    modalHapus.classList.remove('hidden');
    modalHapus.classList.add('flex');
}

function tutupModalHapus() {
    idAkanDihapus = null;
    modalHapus.classList.add('hidden');
    modalHapus.classList.remove('flex');
}

async function kirimPost(formData) {
    const response = await fetch(window.location.href, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    });

    const text = await response.text();
    try {
        return JSON.parse(text);
    } catch (e) {
        throw new Error('Respons server tidak valid.');
    }
}

formMahasiswa.addEventListener('submit', async function (e) {
    e.preventDefault();

    btnSimpan.disabled = true;
    btnSimpan.textContent = 'Menyimpan...';

    try {
        const formData = new FormData(formMahasiswa);
        formData.append('action', 'save');

        const result = await kirimPost(formData);
        if (result.status === 'success') {
            renderTabel(result.data);
            tutupModal();
            tampilkanNotifikasi('success', result.message);
        } else {
            tutupModal();
            tampilkanNotifikasi('error', result.message || 'Gagal menyimpan data.');
        }
    } catch (err) {
        tutupModal();
        tampilkanNotifikasi('error', err.message || 'Terjadi kesalahan saat mengirim data.');
    } finally {
        btnSimpan.disabled = false;
        btnSimpan.textContent = 'Simpan';
    }
});

async function prosesHapus() {
    if (!idAkanDihapus) return;

    btnKonfirmasiHapus.disabled = true;
    btnKonfirmasiHapus.textContent = 'Menghapus...';

    try {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', String(idAkanDihapus));

        const result = await kirimPost(formData);
        if (result.status === 'success') {
            renderTabel(result.data);
            tutupModalHapus();
            tampilkanNotifikasi('success', result.message);
        } else {
            tutupModalHapus();
            tampilkanNotifikasi('error', result.message || 'Gagal menghapus data.');
        }
    } catch (err) {
        tutupModalHapus();
        tampilkanNotifikasi('error', err.message || 'Terjadi kesalahan saat menghapus data.');
    } finally {
        btnKonfirmasiHapus.disabled = false;
        btnKonfirmasiHapus.textContent = 'Hapus';
    }
}
</script>
<?php
include 'includes/footer.php';
?>
