    </main>
    <footer class="bg-white border-t border-slate-200 px-6 py-4 text-center text-xs text-slate-500">
      &copy; 2026 Universitas Islam Majapahit (UNIM) &mdash; Modul Kegiatan &amp; Ormawa SKPI &bull;
      <a href="https://elearning.unim.ac.id/login/index.php" target="_blank" rel="noopener noreferrer" class="text-emerald-700 hover:underline">
        e-Learning UNIM
      </a>
    </footer>
  </div>
</div>

<script>
(() => {
  'use strict';

  // Light-dismiss fallback for browsers without closedby attribute support
  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const isOutside = (e, dlg) => {
      const r = dlg.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    document.querySelectorAll('dialog[closedby="any"]').forEach((dlg) => {
      let pressedOutside = false;
      dlg.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e, dlg); });
      dlg.addEventListener('pointerup', (e) => {
        if (pressedOutside && isOutside(e, dlg)) {
          dlg.close('');
        }
      });
    });
  }

  // Modal Form (Tambah & Edit SKPI)
  const formModal = document.getElementById('modal-skpi-form');
  const formEl = document.getElementById('skpi-crud-form');
  const formTitle = document.getElementById('modal-form-title');
  const formActionInput = document.getElementById('form-action');
  const formIdInput = document.getElementById('form-id');
  const submitBtn = document.getElementById('form-submit-btn');
  const berkasInput = document.getElementById('berkas');
  const currentBerkasInfo = document.getElementById('current-berkas-info');

  const fieldIds = ['mahasiswa_id', 'nama_kegiatan', 'nama_ormawa', 'kategori', 'tanggal_kegiatan', 'status'];

  const clearFieldError = (field) => {
    field.setCustomValidity('');
    field.removeAttribute('aria-invalid');
    const errEl = document.getElementById('err-' + field.id);
    if (errEl) {
      errEl.textContent = '';
      errEl.classList.add('hidden');
    }
  };

  const validateField = (field) => {
    clearFieldError(field);
    const val = field.value.trim();

    if (field.id === 'mahasiswa_id') {
      if (!/^[1-9]\d*$/.test(val)) {
        field.setCustomValidity('ID Mahasiswa wajib berupa angka positif (contoh: 101).');
      }
    } else if (field.id === 'nama_kegiatan') {
      if (val.length < 3 || val.length > 150) {
        field.setCustomValidity('Nama kegiatan minimal 3 dan maksimal 150 karakter.');
      }
    } else if (field.id === 'nama_ormawa') {
      if (val.length < 2 || val.length > 100) {
        field.setCustomValidity('Nama Ormawa minimal 2 dan maksimal 100 karakter.');
      }
    }

    if (!field.checkValidity()) {
      field.setAttribute('aria-invalid', 'true');
      const errEl = document.getElementById('err-' + field.id);
      if (errEl) {
        errEl.textContent = field.validationMessage;
        errEl.classList.remove('hidden');
      }
      return false;
    }
    return true;
  };

  if (formEl) {
    fieldIds.forEach((id) => {
      const el = document.getElementById(id);
      if (!el) return;
      el.addEventListener('input', () => clearFieldError(el));
      el.addEventListener('blur', () => {
        if (el.value.trim() !== '' || el.dataset.touched === 'true') {
          validateField(el);
        }
      });
      el.addEventListener('focus', () => { el.dataset.touched = 'true'; });
    });

    formEl.addEventListener('submit', (e) => {
      let firstInvalid = null;
      fieldIds.forEach((id) => {
        const el = document.getElementById(id);
        if (el && !validateField(el) && !firstInvalid) {
          firstInvalid = el;
        }
      });
      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.focus();
      } else if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';
      }
    });
  }

  const openCreateModal = () => {
    if (!formModal || !formEl) return;
    formTitle.textContent = 'Tambah Catatan Kegiatan / Ormawa SKPI';
    formActionInput.value = 'create';
    formIdInput.value = '';
    submitBtn.disabled = false;
    submitBtn.textContent = 'Simpan Catatan';
    formEl.reset();
    if (berkasInput) berkasInput.value = '';
    if (currentBerkasInfo) {
      currentBerkasInfo.textContent = '';
      currentBerkasInfo.classList.add('hidden');
    }
    document.getElementById('tanggal_kegiatan').value = new Date().toISOString().slice(0, 10);
    document.getElementById('status').value = 'Menunggu';
    fieldIds.forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        delete el.dataset.touched;
        clearFieldError(el);
      }
    });
    formModal.showModal();
  };

  const openEditModal = (data) => {
    if (!formModal || !formEl) return;
    formTitle.textContent = 'Edit Catatan Kegiatan / Ormawa SKPI';
    formActionInput.value = 'update';
    formIdInput.value = data.id;
    submitBtn.disabled = false;
    submitBtn.textContent = 'Simpan Perubahan';
    if (berkasInput) berkasInput.value = '';
    if (currentBerkasInfo) {
      if (data.berkas_pendukung) {
        currentBerkasInfo.textContent = 'Berkas saat ini: ' + data.berkas_pendukung + ' (kosongkan jika tidak ingin mengganti).';
        currentBerkasInfo.classList.remove('hidden');
      } else {
        currentBerkasInfo.textContent = '';
        currentBerkasInfo.classList.add('hidden');
      }
    }
    fieldIds.forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.value = data[id] ?? '';
        delete el.dataset.touched;
        clearFieldError(el);
      }
    });
    formModal.showModal();
  };

  if (formModal) {
    formModal.addEventListener('close', () => {
      formModal.returnValue = '';
    });
  }

  // Modal Detail
  const detailModal = document.getElementById('modal-skpi-detail');
  const openDetailModal = (data) => {
    if (!detailModal) return;
    document.getElementById('detail-nama-kegiatan').textContent = data.nama_kegiatan;
    document.getElementById('detail-mahasiswa-id').textContent = data.mahasiswa_id;
    document.getElementById('detail-nama-ormawa').textContent = data.nama_ormawa;
    document.getElementById('detail-kategori').textContent = data.kategori;
    document.getElementById('detail-tanggal').textContent = data.tanggal_kegiatan;
    document.getElementById('detail-status').textContent = data.status;
    document.getElementById('detail-created').textContent = data.created_at;

    const berkasWrap = document.getElementById('detail-berkas');
    if (berkasWrap) {
      berkasWrap.textContent = '';
      if (data.berkas_pendukung) {
        const link = document.createElement('a');
        link.href = '../uploads/' + encodeURIComponent(data.berkas_pendukung);
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.className = 'text-emerald-700 hover:underline font-medium';
        link.textContent = 'Lihat Berkas (' + data.berkas_pendukung + ')';
        berkasWrap.appendChild(link);
      } else {
        berkasWrap.textContent = '-';
      }
    }

    detailModal.showModal();
  };

  if (detailModal) {
    detailModal.addEventListener('close', () => {
      detailModal.returnValue = '';
    });
  }

  // Modal Konfirmasi Hapus
  const deleteModal = document.getElementById('modal-skpi-delete');
  const openDeleteModal = (data) => {
    if (!deleteModal) return;
    document.getElementById('delete-id-input').value = data.id;
    document.getElementById('delete-item-name').textContent = data.nama_kegiatan;
    deleteModal.showModal();
  };

  if (deleteModal) {
    deleteModal.addEventListener('close', () => {
      deleteModal.returnValue = '';
    });
  }

  // Delegate button actions cleanly
  document.addEventListener('click', (e) => {
    const createBtn = e.target.closest('[data-open-create]');
    if (createBtn) {
      openCreateModal();
      return;
    }

    const editBtn = e.target.closest('[data-open-edit]');
    if (editBtn) {
      openEditModal(JSON.parse(editBtn.dataset.record));
      return;
    }

    const detailBtn = e.target.closest('[data-open-detail]');
    if (detailBtn) {
      openDetailModal(JSON.parse(detailBtn.dataset.record));
      return;
    }

    const deleteBtn = e.target.closest('[data-open-delete]');
    if (deleteBtn) {
      openDeleteModal(JSON.parse(deleteBtn.dataset.record));
      return;
    }

    const closeBtn = e.target.closest('[data-close-dialog]');
    if (closeBtn) {
      const dlg = closeBtn.closest('dialog');
      if (dlg) dlg.close('');
    }
  });

  // Sortable Table (Progressive Enhancement)
  const table = document.getElementById('skpi-table');
  const sortStatus = document.getElementById('table-sort-status');
  const collator = new Intl.Collator('id', { numeric: true, sensitivity: 'base' });

  if (table && table.tBodies[0]) {
    const tbody = table.tBodies[0];

    const sortBy = (button) => {
      const th = button.closest('th');
      if (!th) return;
      const direction = th.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';

      for (const header of table.tHead.rows[0].cells) {
        header.removeAttribute('aria-sort');
      }
      th.setAttribute('aria-sort', direction);

      const index = th.cellIndex;
      const type = th.dataset.type || 'text';
      const factor = direction === 'ascending' ? 1 : -1;

      const getVal = (row) => {
        const cell = row.cells[index];
        return (cell?.dataset.value ?? cell?.textContent ?? '').trim();
      };

      const rows = Array.from(tbody.rows).sort((a, b) => {
        const va = getVal(a);
        const vb = getVal(b);
        if (type === 'number') {
          return factor * (Number(va) - Number(vb));
        }
        return factor * collator.compare(va, vb);
      });

      const applyOrder = () => {
        for (const row of rows) {
          if (typeof tbody.moveBefore === 'function') {
            tbody.moveBefore(row, null);
          } else {
            tbody.appendChild(row);
          }
        }
      };

      applyOrder();

      if (sortStatus) {
        sortStatus.textContent = `Diurutkan berdasarkan ${button.textContent.trim()}, ${direction === 'ascending' ? 'menaik' : 'menurun'}, ${rows.length} baris.`;
      }
    };

    table.tHead.querySelectorAll('button[data-sort-col]').forEach((btn) => {
      btn.addEventListener('click', () => sortBy(btn));
    });
  }

  // Live instant table search filter (progressive enhancement on top of server GET search)
  const searchInput = document.getElementById('filter-q');
  const liveCountEl = document.getElementById('live-row-count');
  if (searchInput && table && table.tBodies[0]) {
    searchInput.addEventListener('input', () => {
      const term = searchInput.value.trim().toLowerCase();
      let visible = 0;
      Array.from(table.tBodies[0].rows).forEach((row) => {
        const haystack = (row.dataset.search || '').toLowerCase();
        const match = term === '' || haystack.includes(term);
        row.hidden = !match;
        if (match) visible++;
      });
      if (liveCountEl) {
        liveCountEl.textContent = String(visible);
      }
    });
  }
})();
</script>
</body>
</html>
