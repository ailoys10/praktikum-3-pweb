<?php
// ============================================================
//  edit.php — UPDATE: Edit Transaksi (OOP)
//  Praktikum 4: menggunakan Class Transaksi & Database
// ============================================================
require_once 'config/Database.php';
require_once 'models/Transaksi.php';

$database = new Database();
$pdo = $database->getConnection();
if ($pdo === null) die('Koneksi database gagal.');

$transaksi = new Transaksi($pdo);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: index.php'); exit; }

$transaksi->id = $id;
$data = $transaksi->readOne();
if (!$data) { header('Location: index.php'); exit; }

$errors = [];
$old = $data;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal    = trim($_POST['tanggal']    ?? '');
    $tipe       = trim($_POST['tipe']       ?? '');
    $kategori   = trim($_POST['kategori']   ?? '');
    $jumlahRaw  = trim($_POST['jumlah']     ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $old = array_merge($old, compact('tanggal','tipe','kategori','keterangan'));
    $old['jumlah'] = $jumlahRaw;

    if (empty($tanggal))   $errors[] = 'Tanggal wajib diisi.';
    if (!in_array($tipe,['pemasukan','pengeluaran'],true)) $errors[] = 'Tipe tidak valid.';
    if (empty($kategori))  $errors[] = 'Kategori wajib diisi.';
    if (!is_numeric($jumlahRaw)||(int)$jumlahRaw<=0) $errors[] = 'Jumlah harus angka positif.';

    if (empty($errors)) {
        $transaksi->id         = $id;
        $transaksi->tanggal    = $tanggal;
        $transaksi->tipe       = $tipe;
        $transaksi->kategori   = $kategori;
        $transaksi->jumlah     = (int)$jumlahRaw;
        $transaksi->keterangan = $keterangan ?: null;
        if ($transaksi->update()) { header('Location: index.php?success=edit'); exit; }
        else $errors[] = 'Gagal memperbarui data.';
    }
}
function e(string $s): string { return htmlspecialchars($s,ENT_QUOTES,'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaksi — KasKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="app-navbar">
    <a href="index.php" class="navbar-brand-wrap"><div class="navbar-logo">💰</div><span class="navbar-appname">KasKu</span></a>
    <a href="index.php" class="navbar-back"><i class="bi bi-arrow-left-circle"></i><span class="d-none d-sm-inline">Kembali ke Dashboard</span></a>
</nav>
<div class="form-wrap">
    <div class="form-card">
        <div class="form-card-header">
            <div class="form-header-icon">✏️</div>
            <h4 class="form-header-title">Edit Transaksi</h4>
            <p class="form-header-sub">Perbarui data transaksi ID #<?= $id ?></p>
        </div>
        <div class="form-body">
            <?php if (!empty($errors)): ?>
            <div class="error-alert"><strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Terdapat kesalahan:</strong>
                <ul class="mt-1 mb-0"><?php foreach($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
            <?php endif; ?>
            <form method="POST" novalidate id="transaksiForm">
                <div class="form-group">
                    <label class="form-lbl" for="tanggal"><i class="bi bi-calendar-date me-1"></i> Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" class="app-input" value="<?= e($old['tanggal']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-lbl"><i class="bi bi-arrow-left-right me-1"></i> Tipe Transaksi</label>
                    <div class="tipe-toggle">
                        <label class="tipe-option <?= $old['tipe']==='pemasukan'?'sel-income':'' ?>" id="labelPemasukan">
                            <input type="radio" name="tipe" value="pemasukan" <?= $old['tipe']==='pemasukan'?'checked':'' ?> required>
                            <i class="bi bi-arrow-down-circle me-1"></i> Pemasukan
                        </label>
                        <label class="tipe-option <?= $old['tipe']==='pengeluaran'?'sel-expense':'' ?>" id="labelPengeluaran">
                            <input type="radio" name="tipe" value="pengeluaran" <?= $old['tipe']==='pengeluaran'?'checked':'' ?>>
                            <i class="bi bi-arrow-up-circle me-1"></i> Pengeluaran
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-lbl" for="kategori"><i class="bi bi-tag me-1"></i> Kategori</label>
                    <input type="text" id="kategori" name="kategori" list="kategoriList" class="app-input" placeholder="Mis: Gaji, Makanan..." value="<?= e($old['kategori']) ?>" required>
                    <datalist id="kategoriList"><?php foreach(['Gaji','Freelance','Investasi','Bonus','Makanan','Transportasi','Tagihan','Kesehatan','Hiburan','Belanja','Pendidikan','Lainnya'] as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist>
                </div>
                <div class="form-group">
                    <label class="form-lbl" for="jumlah"><i class="bi bi-cash-coin me-1"></i> Jumlah (Rp)</label>
                    <div class="input-group-prefix">
                        <span class="input-prefix-label">Rp</span>
                        <input type="number" id="jumlah" name="jumlah" class="app-input" placeholder="0" value="<?= e($old['jumlah']) ?>" min="1" required>
                    </div>
                    <small class="form-hint" id="jumlahPreview"></small>
                </div>
                <div class="form-group">
                    <label class="form-lbl" for="keterangan"><i class="bi bi-chat-left-text me-1"></i> Keterangan <span class="form-lbl-optional">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" class="app-textarea" rows="3" placeholder="Catatan tambahan..."><?= e($old['keterangan']??'') ?></textarea>
                </div>
                <div class="form-actions">
                    <a href="index.php" class="btn-secondary-app"><i class="bi bi-x-lg"></i> Batal</a>
                    <button type="submit" class="btn-primary-app"><i class="bi bi-check-lg"></i> Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="app-footer">
    <span>© 2026 <strong style="color:rgba(255,255,255,.8)">KasKu</strong> — Aplikasi Pencatatan Keuangan</span>
    <span class="footer-divider">|</span>
    <span>Dibuat oleh <strong style="color:rgba(255,255,255,.85)">Sipa Nurul Azizah</strong></span>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
</body>
</html>
