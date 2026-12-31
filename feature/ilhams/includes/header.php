<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SI-KAMPUS UNIM - Kegiatan &amp; Ormawa SKPI</title>
  <link rel="icon" type="image/png" href="../assets/logo-unim.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .visually-hidden {
      position: absolute;
      clip-path: inset(50%);
      overflow: hidden;
      width: 1px;
      height: 1px;
      margin: -1px;
      padding: 0;
      border: 0;
      white-space: nowrap;
    }

    dialog:modal {
      overscroll-behavior: contain;
      max-height: min(92dvh, 780px);
    }

    dialog::backdrop {
      background: rgba(15, 23, 42, 0.55);
      backdrop-filter: blur(2px);
      overflow: hidden;
      overscroll-behavior: contain;
    }

    input:focus-visible,
    select:focus-visible,
    button:focus-visible,
    a:focus-visible {
      outline: 2px solid #047857;
      outline-offset: 2px;
    }

    input:user-invalid,
    select:user-invalid {
      border-color: #e11d48;
    }

    .table-wrapper {
      overflow: auto;
      max-inline-size: 100%;
      max-block-size: min(560px, 75vh);
      container-type: inline-size;
    }

    .skpi-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }

    .skpi-table thead {
      position: sticky;
      inset-block-start: 0;
      z-index: 3;
    }

    .skpi-table th.is-sortable {
      padding: 0;
    }

    .sort-btn {
      width: 100%;
      min-height: 40px;
      padding: 0.75rem 1rem;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      font: inherit;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: inherit;
      background: transparent;
      border: 0;
      cursor: pointer;
      text-align: left;
      white-space: nowrap;
    }

    .sort-btn:hover {
      color: #0f172a;
      background: #f1f5f9;
    }

    .sort-indicator::after {
      content: "↕";
      opacity: 0.35;
      font-size: 0.75rem;
    }

    th[aria-sort="ascending"] .sort-indicator::after {
      content: "↑";
      opacity: 1;
      color: #047857;
    }

    th[aria-sort="descending"] .sort-indicator::after {
      content: "↓";
      opacity: 1;
      color: #047857;
    }

    .skpi-table tbody th {
      font-weight: 600;
      text-align: left;
      background: #ffffff;
    }

    @container (width >= 760px) {
      .skpi-table tbody th {
        position: sticky;
        inset-inline-start: 0;
        z-index: 1;
        box-shadow: 1px 0 0 #e2e8f0;
      }

      .skpi-table tbody tr:hover th {
        background: #f8fafc;
      }
    }

    @container (width < 760px) {
      .skpi-table,
      .skpi-table thead,
      .skpi-table tbody,
      .skpi-table tr,
      .skpi-table th,
      .skpi-table td {
        display: block;
      }

      .skpi-table thead {
        display: none;
      }

      .skpi-table tr {
        margin-block-end: 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        padding: 0.5rem 0.75rem;
        background: #ffffff;
      }

      .skpi-table tbody th {
        position: sticky;
        inset-block-start: 0;
        z-index: 2;
        background: #f8fafc;
        padding: 0.5rem 0.75rem;
        border-radius: 0.375rem;
      }

      .skpi-table {
        --label-2: "ID Mahasiswa";
        --label-3: "Ormawa";
        --label-4: "Berkas";
        --label-5: "Kategori";
        --label-6: "Tanggal";
        --label-7: "Status";
        --label-8: "Dibuat";
        --label-9: "Aksi";
      }

      .skpi-table td {
        padding: 0.35rem 0.5rem;
        border: 0;
      }

      .skpi-table td:nth-child(2)::before { content: var(--label-2) ": "; font-weight: 600; color: #475569; }
      .skpi-table td:nth-child(3)::before { content: var(--label-3) ": "; font-weight: 600; color: #475569; }
      .skpi-table td:nth-child(4)::before { content: var(--label-4) ": "; font-weight: 600; color: #475569; }
      .skpi-table td:nth-child(5)::before { content: var(--label-5) ": "; font-weight: 600; color: #475569; }
      .skpi-table td:nth-child(6)::before { content: var(--label-6) ": "; font-weight: 600; color: #475569; }
      .skpi-table td:nth-child(7)::before { content: var(--label-7) ": "; font-weight: 600; color: #475569; }
      .skpi-table td:nth-child(8)::before { content: var(--label-8) ": "; font-weight: 600; color: #475569; }
      .skpi-table td:nth-child(9)::before { content: var(--label-9) ": "; font-weight: 600; color: #475569; display: block; margin-bottom: 0.25rem; }
    }
  </style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans">
<div class="min-h-screen flex flex-col md:flex-row">
  <aside class="w-full md:w-64 bg-slate-900 text-white flex flex-col shrink-0">
    <div class="p-4 border-b border-slate-800">
      <div class="bg-white rounded-lg p-2.5 flex items-center justify-center shadow-sm">
        <img src="../assets/logo-unim.png" alt="Logo Universitas Islam Majapahit (UNIM)" class="h-10 w-auto object-contain">
      </div>
      <p class="text-xs text-slate-300 text-center mt-2 font-medium tracking-wide">
        SI-KAMPUS &bull; UNIM
      </p>
    </div>

    <nav class="p-4 space-y-1.5 flex-1" aria-label="Navigasi Modul">
      <a href="index.php" class="block px-4 py-2.5 rounded-lg bg-emerald-700 text-white font-medium text-sm shadow-sm">
        Kegiatan &amp; Ormawa SKPI
      </a>
      <?php if (!empty($boleh_kelola)): ?>
        <a href="../export.php?type=pdf<?= !empty($currentQueryString) ? '&amp;' . e($currentQueryString) : '' ?>" target="_blank" rel="noopener noreferrer" class="block px-4 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white text-sm transition-colors">
          Export PDF SKPI &nearr;
        </a>
        <a href="../export.php?type=excel<?= !empty($currentQueryString) ? '&amp;' . e($currentQueryString) : '' ?>" class="block px-4 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white text-sm transition-colors">
          Export Excel (.xls)
        </a>
      <?php endif; ?>
      <div class="pt-3 mt-3 border-t border-slate-800">
        <a href="https://elearning.unim.ac.id/login/index.php" target="_blank" rel="noopener noreferrer" class="block px-4 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white text-sm transition-colors">
          e-Learning UNIM &nearr;
        </a>
      </div>
    </nav>
  </aside>

  <div class="flex-1 flex flex-col min-w-0">
    <header class="bg-white shadow-sm min-h-16 py-3 flex items-center px-6 justify-between border-b border-slate-200 gap-3 flex-wrap">
      <div>
        <span class="font-semibold text-slate-800 block">Universitas Islam Majapahit (UNIM)</span>
        <span class="text-xs text-slate-500">Dashboard / Sistem Informasi Kegiatan &amp; Ormawa SKPI</span>
      </div>
      <div class="flex items-center gap-3 flex-wrap">
        <form method="POST" action="index.php" class="flex items-center gap-2">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">
          <input type="hidden" name="action" value="switch_role">
          <input type="hidden" name="return_query" value="<?= e($currentQueryString ?? '') ?>">
          <label for="role-switcher" class="text-xs font-medium text-slate-600">Role Aktif:</label>
          <select id="role-switcher" name="role" class="border border-slate-300 rounded-lg px-2.5 py-1 text-xs font-medium bg-white text-slate-800">
            <option value="admin" <?= ($activeRole ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="dosen" <?= ($activeRole ?? '') === 'dosen' ? 'selected' : '' ?>>Dosen</option>
            <option value="mahasiswa" <?= ($activeRole ?? '') === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
          </select>
          <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-medium cursor-pointer">
            Ganti
          </button>
        </form>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
          <?= e(getCurrentUserLabel()) ?>
        </span>
      </div>
    </header>
    <main class="p-6 flex-1 space-y-6">
