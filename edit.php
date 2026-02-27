<?php
// ============================================================
//  edit.php — UPDATE: Edit Transaksi
// ============================================================
require_once 'connection.php';

$pdo = getDB();

// Ambil ID dari GET
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) redirect('index.php');

// Ambil data lama
try {
    $stmtGet = $pdo->prepare("SELECT * FROM transaksi WHERE id = :id LIMIT 1");
    $stmtGet->execute([':id' => $id]);
    $data = $stmtGet->fetch();
} catch (PDOException $e) {
    die('Query error: ' . e($e->getMessage()));
}

if (!$data) redirect('index.php');

$errors = [];
$old    = $data; // pre-fill form dengan data lama

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal    = trim($_POST['tanggal']    ?? '');
    $tipe       = trim($_POST['tipe']       ?? '');
    $kategori   = trim($_POST['kategori']   ?? '');
    $jumlahRaw  = trim($_POST['jumlah']     ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $old = array_merge($old, compact('tanggal', 'tipe', 'kategori', 'keterangan'));
    $old['jumlah'] = $jumlahRaw;

    // Validasi
    if (empty($tanggal))              $errors[] = 'Tanggal wajib diisi.';
    if (!in_array($tipe, ['pemasukan', 'pengeluaran'], true)) $errors[] = 'Tipe tidak valid.';
    if (empty($kategori))             $errors[] = 'Kategori wajib diisi.';
    if (!is_numeric($jumlahRaw) || (int)$jumlahRaw <= 0) $errors[] = 'Jumlah harus angka positif.';

    if (empty($errors)) {
        try {
            $stmtUp = $pdo->prepare("
                UPDATE transaksi
                SET tanggal = :tanggal, tipe = :tipe, kategori = :kategori,
                    jumlah = :jumlah, keterangan = :keterangan
                WHERE id = :id
            ");
            $stmtUp->execute([
                ':tanggal'    => $tanggal,
                ':tipe'       => $tipe,
                ':kategori'   => $kategori,
                ':jumlah'     => (int)$jumlahRaw,
                ':keterangan' => $keterangan ?: null,
                ':id'         => $id,
            ]);
            redirect('index.php?success=edit');
        } catch (PDOException $e) {
            $errors[] = 'Gagal memperbarui: ' . e($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaksi — KasKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container-fluid px-4 d-flex align-items-center justify-content-between">
        <div class="nav-brand">
            <a href="index.php" class="back-link"><i class="bi bi-arrow-left-circle me-2"></i></a>
            <span class="brand-icon">💰</span>
            <span class="brand-name">KasKu</span>
        </div>
        <div class="nav-subtitle">Edit Transaksi #<?= $id ?></div>
    </div>
</nav>

<main class="main-content">
    <div class="form-wrapper">
        <div class="form-card">
            <div class="form-card-header">
                <div class="form-card-icon">✏️</div>
                <h2 class="form-card-title">Edit Transaksi</h2>
                <p class="form-card-subtitle">Perbarui data transaksi ID #<?= $id ?></p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="error-box">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" novalidate id="transaksiForm">

                <!-- Tanggal -->
                <div class="form-group">
                    <label class="form-label" for="tanggal">
                        <i class="bi bi-calendar-date me-1"></i> Tanggal
                    </label>
                    <input type="date" id="tanggal" name="tanggal"
                           class="form-input" value="<?= e($old['tanggal']) ?>" required>
                </div>

                <!-- Tipe -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="bi bi-arrow-left-right me-1"></i> Tipe Transaksi
                    </label>
                    <div class="tipe-toggle">
                        <label class="tipe-option <?= $old['tipe'] === 'pemasukan' ? 'selected-income' : '' ?>">
                            <input type="radio" name="tipe" value="pemasukan"
                                   <?= $old['tipe'] === 'pemasukan' ? 'checked' : '' ?> required>
                            <i class="bi bi-arrow-down-circle me-1"></i> Pemasukan
                        </label>
                        <label class="tipe-option <?= $old['tipe'] === 'pengeluaran' ? 'selected-expense' : '' ?>">
                            <input type="radio" name="tipe" value="pengeluaran"
                                   <?= $old['tipe'] === 'pengeluaran' ? 'checked' : '' ?>>
                            <i class="bi bi-arrow-up-circle me-1"></i> Pengeluaran
                        </label>
                    </div>
                </div>

                <!-- Kategori -->
                <div class="form-group">
                    <label class="form-label" for="kategori">
                        <i class="bi bi-tag me-1"></i> Kategori
                    </label>
                    <input type="text" id="kategori" name="kategori" list="kategoriList"
                           class="form-input" placeholder="Mis: Gaji, Makanan..."
                           value="<?= e($old['kategori']) ?>" required>
                    <datalist id="kategoriList">
                        <?php foreach (['Gaji','Freelance','Investasi','Bonus','Makanan','Transportasi','Tagihan','Kesehatan','Hiburan','Belanja','Pendidikan','Lainnya'] as $k): ?>
                        <option value="<?= e($k) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <!-- Jumlah -->
                <div class="form-group">
                    <label class="form-label" for="jumlah">
                        <i class="bi bi-cash-coin me-1"></i> Jumlah (Rp)
                    </label>
                    <div class="input-prefix-wrap">
                        <span class="input-prefix">Rp</span>
                        <input type="number" id="jumlah" name="jumlah"
                               class="form-input input-with-prefix" placeholder="0"
                               value="<?= e($old['jumlah']) ?>" min="1" required>
                    </div>
                    <small class="form-hint" id="jumlahPreview"></small>
                </div>

                <!-- Keterangan -->
                <div class="form-group">
                    <label class="form-label" for="keterangan">
                        <i class="bi bi-chat-left-text me-1"></i> Keterangan
                        <span class="label-optional">(opsional)</span>
                    </label>
                    <textarea id="keterangan" name="keterangan" class="form-textarea"
                              rows="3" placeholder="Catatan tambahan..."><?= e($old['keterangan'] ?? '') ?></textarea>
                </div>

                <!-- Actions -->
                <div class="form-actions">
                    <a href="index.php" class="btn-cancel-form">
                        <i class="bi bi-x-lg me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn-submit">
                        <i class="bi bi-check-lg me-1"></i> Perbarui
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="assets/js/script.js"></script>
</body>
</html>