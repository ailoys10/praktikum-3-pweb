/* ============================================================
   script.js — KasKu: Interaksi & Validasi Client-Side
   ============================================================ */

/* ── Modal Konfirmasi Hapus ──────────────────────────────── */
function confirmHapus(id) {
  const modal = document.getElementById('modalHapus');
  const btnConfirm = document.getElementById('btnHapusConfirm');
  if (!modal || !btnConfirm) return;

  btnConfirm.href = 'hapus.php?id=' + id;
  modal.style.display = 'flex';

  // Tutup jika klik overlay
  modal.onclick = function (e) {
    if (e.target === modal) closeModal();
  };
}

function closeModal() {
  const modal = document.getElementById('modalHapus');
  if (modal) modal.style.display = 'none';
}

// Tutup modal dengan ESC
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') closeModal();
});

/* ── Auto-dismiss flash alert setelah 4 detik ───────────── */
(function () {
  const alert = document.getElementById('alertFlash');
  if (!alert) return;
  setTimeout(function () {
    alert.style.transition = 'opacity .4s ease, transform .4s ease';
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-6px)';
    setTimeout(function () { alert.remove(); }, 400);
  }, 4000);
})();

/* ── Preview Format Rupiah di form ──────────────────────── */
(function () {
  const jumlahInput = document.getElementById('jumlah');
  const preview     = document.getElementById('jumlahPreview');
  if (!jumlahInput || !preview) return;

  function formatRupiahJS(angka) {
    if (!angka || isNaN(angka)) return '';
    return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
  }

  jumlahInput.addEventListener('input', function () {
    const val = this.value.trim();
    preview.textContent = val ? formatRupiahJS(val) : '';
  });

  // Trigger saat halaman edit (value sudah ada)
  if (jumlahInput.value) {
    preview.textContent = formatRupiahJS(jumlahInput.value);
  }
})();

/* ── Toggle visual aktif pada Tipe radio button ─────────── */
(function () {
  const radios  = document.querySelectorAll('input[name="tipe"]');
  const options = document.querySelectorAll('.tipe-option');
  if (!radios.length) return;

  function updateSelected() {
    options.forEach(function (opt) {
      opt.classList.remove('selected-income', 'selected-expense');
      const radio = opt.querySelector('input[type="radio"]');
      if (radio && radio.checked) {
        opt.classList.add(radio.value === 'pemasukan' ? 'selected-income' : 'selected-expense');
      }
    });
  }

  radios.forEach(function (r) { r.addEventListener('change', updateSelected); });
  updateSelected(); // Inisialisasi
})();

/* ── Validasi form sebelum submit ────────────────────────── */
(function () {
  const form = document.getElementById('transaksiForm');
  if (!form) return;

  form.addEventListener('submit', function (e) {
    let valid = true;
    const required = ['tanggal', 'kategori', 'jumlah'];

    required.forEach(function (name) {
      const el = form.querySelector('[name="' + name + '"]');
      if (!el) return;
      if (!el.value.trim()) {
        el.style.borderColor = '#e74c60';
        el.style.boxShadow   = '0 0 0 3px rgba(231,76,96,.15)';
        valid = false;
      } else {
        el.style.borderColor = '';
        el.style.boxShadow   = '';
      }
    });

    const tipe = form.querySelector('input[name="tipe"]:checked');
    if (!tipe) {
      document.querySelectorAll('.tipe-option').forEach(function (o) {
        o.style.borderColor = '#e74c60';
      });
      valid = false;
    }

    const jumlahEl = form.querySelector('[name="jumlah"]');
    if (jumlahEl && parseInt(jumlahEl.value) <= 0) {
      jumlahEl.style.borderColor = '#e74c60';
      valid = false;
    }

    if (!valid) {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  });

  // Reset highlight saat diketik
  form.querySelectorAll('input, textarea').forEach(function (el) {
    el.addEventListener('input', function () {
      this.style.borderColor = '';
      this.style.boxShadow   = '';
    });
  });
})();