/* ============================================================
   script.js — KasKu: Interaksi & Validasi Client-Side
   ============================================================ */

// ── Modal Konfirmasi Hapus ──────────────────────────────────
function confirmHapus(id) {
    const modal = document.getElementById('modalHapus');
    const btnConfirm = document.getElementById('btnHapusConfirm');
    if (!modal || !btnConfirm) return;

    btnConfirm.href = 'hapus.php?id=' + id;
    modal.style.display = 'flex';

    // Tutup modal kalau klik overlay
    modal.addEventListener('click', function handleOverlay(e) {
        if (e.target === modal) {
            closeModal();
            modal.removeEventListener('click', handleOverlay);
        }
    });
}

function closeModal() {
    const modal = document.getElementById('modalHapus');
    if (modal) modal.style.display = 'none';
}

// Tutup modal dengan tombol Escape
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
});

// ── Auto-hide flash alert ──────────────────────────────────
(function () {
    const flash = document.getElementById('flashAlert');
    if (flash) {
        setTimeout(function () {
            flash.style.transition = 'opacity .4s ease';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 400);
        }, 4000);
    }
})();

// ── Format Rupiah Preview ──────────────────────────────────
(function () {
    const jumlahInput = document.getElementById('jumlah');
    const preview     = document.getElementById('jumlahPreview');
    if (!jumlahInput || !preview) return;

    function formatRp(val) {
        if (!val || isNaN(val) || Number(val) <= 0) return '';
        return 'Rp ' + Number(val).toLocaleString('id-ID');
    }

    jumlahInput.addEventListener('input', function () {
        preview.textContent = formatRp(this.value);
    });

    // Tampilkan preview saat load jika ada nilai
    if (jumlahInput.value) {
        preview.textContent = formatRp(jumlahInput.value);
    }
})();

// ── Tipe Toggle Styling ─────────────────────────────────────
(function () {
    const radios = document.querySelectorAll('input[name="tipe"]');
    const labelPemasukan   = document.getElementById('labelPemasukan');
    const labelPengeluaran = document.getElementById('labelPengeluaran');

    if (!radios.length) return;

    function updateToggle() {
        radios.forEach(function (radio) {
            const label = radio.closest('.tipe-option');
            if (!label) return;
            label.classList.remove('sel-income', 'sel-expense');
            if (radio.checked) {
                if (radio.value === 'pemasukan')   label.classList.add('sel-income');
                if (radio.value === 'pengeluaran') label.classList.add('sel-expense');
            }
        });
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', updateToggle);
    });

    // Inisialisasi saat halaman dimuat
    updateToggle();
})();
