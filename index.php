<?php
// ============================================================
//  index.php — Dashboard Utama
// ============================================================
require_once 'connection.php';

$pdo = getDB();

// -------------------------------------------------------
//  Ambil parameter filter bulan
// -------------------------------------------------------
$bulanFilter = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
[$tahunF, $bulanF] = array_pad(explode('-', $bulanFilter), 2, null);

// -------------------------------------------------------
//  Agregasi: total pemasukan, pengeluaran, saldo
// -------------------------------------------------------
try {
    $stmtAgg = $pdo->prepare("
        SELECT
            SUM(CASE WHEN tipe = 'pemasukan'   THEN jumlah ELSE 0 END) AS total_pemasukan,
            SUM(CASE WHEN tipe = 'pengeluaran' THEN jumlah ELSE 0 END) AS total_pengeluaran
        FROM transaksi
        WHERE YEAR(tanggal) = :tahun AND MONTH(tanggal) = :bulan
    ");
    $stmtAgg->execute([':tahun' => $tahunF, ':bulan' => $bulanF]);
    $agg = $stmtAgg->fetch();
} catch (PDOException $e) {
    die('Query error: ' . e($e->getMessage()));
}

$totalPemasukan  = (int)($agg['total_pemasukan']  ?? 0);
$totalPengeluaran = (int)($agg['total_pengeluaran'] ?? 0);
$saldo           = $totalPemasukan - $totalPengeluaran;

// -------------------------------------------------------
//  Pagination
// -------------------------------------------------------
$perPage     = 8;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($currentPage - 1) * $perPage;

try {
    $stmtCount = $pdo->prepare("
        SELECT COUNT(*) FROM transaksi
        WHERE YEAR(tanggal) = :tahun AND MONTH(tanggal) = :bulan
    ");
    $stmtCount->execute([':tahun' => $tahunF, ':bulan' => $bulanF]);
    $totalRows  = (int)$stmtCount->fetchColumn();
    $totalPages = (int)ceil($totalRows / $perPage);
} catch (PDOException $e) {
    die('Query error: ' . e($e->getMessage()));
}

// -------------------------------------------------------
//  Ambil data transaksi (dengan ORDER BY & LIMIT)
// -------------------------------------------------------
try {
    $stmtList = $pdo->prepare("
        SELECT id, tanggal, tipe, kategori, jumlah, keterangan
        FROM transaksi
        WHERE YEAR(tanggal) = :tahun AND MONTH(tanggal) = :bulan
        ORDER BY tanggal DESC, id DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmtList->bindValue(':tahun',  $tahunF, PDO::PARAM_INT);
    $stmtList->bindValue(':bulan',  $bulanF, PDO::PARAM_INT);
    $stmtList->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmtList->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmtList->execute();
    $transaksi = $stmtList->fetchAll();
} catch (PDOException $e) {
    die('Query error: ' . e($e->getMessage()));
}

// -------------------------------------------------------
//  Pesan flash (setelah tambah/edit/hapus)
// -------------------------------------------------------
$flash = '';
if (isset($_GET['success'])) {
    $map = [
        'tambah' => 'Transaksi berhasil ditambahkan! 🎉',
        'edit'   => 'Transaksi berhasil diperbarui! ✏️',
        'hapus'  => 'Transaksi berhasil dihapus! 🗑️',
    ];
    $flash = $map[$_GET['success']] ?? '';
}

// -------------------------------------------------------
//  Daftar bulan untuk dropdown filter
// -------------------------------------------------------
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("-$i month");
    $months[] = [
        'value' => date('Y-m', $ts),
        'label' => date('F Y', $ts),
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KasKu — Pencatatan Keuangan Pribadi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar">
    <div class="container-fluid px-4 d-flex align-items-center justify-content-between">
        <div class="nav-brand">
            <span class="brand-icon">💰</span>
            <span class="brand-name">KasKu</span>
        </div>
        <div class="nav-subtitle">Pencatatan Keuangan Pribadi</div>
    </div>
</nav>

<!-- ===== MAIN CONTENT ===== -->
<main class="main-content">
    <div class="container-fluid px-4">

        <!-- Flash Message -->
        <?php if ($flash): ?>
        <div class="alert-flash" id="alertFlash">
            <i class="bi bi-check-circle-fill me-2"></i><?= e($flash) ?>
            <button onclick="this.parentElement.remove()" class="alert-close">×</button>
        </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">Dashboard Keuangan</h1>
                <p class="page-subtitle">Pantau pemasukan & pengeluaran Anda</p>
            </div>
            <a href="tambah.php" class="btn-primary-custom">
                <i class="bi bi-plus-lg me-1"></i> Tambah Transaksi
            </a>
        </div>

        <!-- Filter Bulan -->
        <form method="GET" class="filter-bar mb-4">
            <label class="filter-label"><i class="bi bi-calendar3 me-1"></i> Filter Bulan:</label>
            <select name="bulan" onchange="this.form.submit()" class="filter-select">
                <?php foreach ($months as $m): ?>
                <option value="<?= e($m['value']) ?>" <?= $m['value'] === $bulanFilter ? 'selected' : '' ?>>
                    <?= e($m['label']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>

        <!-- Summary Cards -->
        <div class="row g-4 mb-4">
            <!-- Saldo -->
            <div class="col-lg-4 col-md-6">
                <div class="summary-card card-saldo">
                    <div class="card-inner">
                        <div class="card-icon-wrap icon-saldo">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div class="card-info">
                            <span class="card-label">Saldo Akhir</span>
                            <span class="card-amount <?= $saldo >= 0 ? 'amount-positive' : 'amount-negative' ?>">
                                <?= formatRupiah($saldo) ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-footer-note">
                        <?= date('F Y', strtotime($bulanFilter . '-01')) ?>
                    </div>
                </div>
            </div>
            <!-- Pemasukan -->
            <div class="col-lg-4 col-md-6">
                <div class="summary-card card-income">
                    <div class="card-inner">
                        <div class="card-icon-wrap icon-income">
                            <i class="bi bi-arrow-down-circle"></i>
                        </div>
                        <div class="card-info">
                            <span class="card-label">Total Pemasukan</span>
                            <span class="card-amount amount-income"><?= formatRupiah($totalPemasukan) ?></span>
                        </div>
                    </div>
                    <div class="card-footer-note">
                        <i class="bi bi-arrow-up-right-circle text-success me-1"></i>Uang masuk bulan ini
                    </div>
                </div>
            </div>
            <!-- Pengeluaran -->
            <div class="col-lg-4 col-md-6">
                <div class="summary-card card-expense">
                    <div class="card-inner">
                        <div class="card-icon-wrap icon-expense">
                            <i class="bi bi-arrow-up-circle"></i>
                        </div>
                        <div class="card-info">
                            <span class="card-label">Total Pengeluaran</span>
                            <span class="card-amount amount-expense"><?= formatRupiah($totalPengeluaran) ?></span>
                        </div>
                    </div>
                    <div class="card-footer-note">
                        <i class="bi bi-arrow-down-right-circle text-danger me-1"></i>Uang keluar bulan ini
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress bar pengeluaran vs pemasukan -->
        <?php if ($totalPemasukan > 0): ?>
        <div class="progress-section mb-4">
            <div class="d-flex justify-content-between mb-1">
                <small class="text-muted">Penggunaan dana</small>
                <small class="text-muted"><?= round(($totalPengeluaran / $totalPemasukan) * 100, 1) ?>%</small>
            </div>
            <div class="progress-bar-wrap">
                <div class="progress-bar-fill" style="width: <?= min(100, round(($totalPengeluaran / $totalPemasukan) * 100)) ?>%"></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabel Transaksi -->
        <div class="table-card">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="bi bi-list-ul me-2"></i>Riwayat Transaksi
                </h2>
                <span class="table-count"><?= $totalRows ?> data</span>
            </div>

            <?php if (empty($transaksi)): ?>
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <p class="empty-text">Belum ada transaksi untuk bulan ini.</p>
                <a href="tambah.php" class="btn-primary-custom">Tambah Sekarang</a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="trans-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tanggal</th>
                            <th>Tipe</th>
                            <th>Kategori</th>
                            <th>Jumlah</th>
                            <th>Keterangan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksi as $i => $row): ?>
                        <tr class="<?= $row['tipe'] === 'pengeluaran' ? 'row-expense' : 'row-income' ?>">
                            <td class="num-col"><?= $offset + $i + 1 ?></td>
                            <td class="date-col">
                                <span class="date-badge"><?= date('d M Y', strtotime($row['tanggal'])) ?></span>
                            </td>
                            <td>
                                <?php if ($row['tipe'] === 'pemasukan'): ?>
                                <span class="badge-income"><i class="bi bi-arrow-down me-1"></i>Pemasukan</span>
                                <?php else: ?>
                                <span class="badge-expense"><i class="bi bi-arrow-up me-1"></i>Pengeluaran</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="kategori-tag"><?= e($row['kategori']) ?></span>
                            </td>
                            <td class="amount-col">
                                <span class="<?= $row['tipe'] === 'pemasukan' ? 'text-income' : 'text-expense' ?>">
                                    <?= $row['tipe'] === 'pengeluaran' ? '-' : '+' ?><?= formatRupiah((int)$row['jumlah']) ?>
                                </span>
                            </td>
                            <td class="ket-col"><?= e($row['keterangan'] ?? '-') ?></td>
                            <td class="action-col">
                                <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn-edit" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button onclick="confirmHapus(<?= (int)$row['id'] ?>)" class="btn-hapus" title="Hapus">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination-wrap">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a href="?bulan=<?= e($bulanFilter) ?>&page=<?= $p ?>"
                   class="page-btn <?= $p === $currentPage ? 'page-btn-active' : '' ?>">
                    <?= $p ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>

    </div><!-- /container -->
</main>

<!-- Modal konfirmasi hapus -->
<div id="modalHapus" class="modal-overlay" style="display:none;">
    <div class="modal-box">
        <div class="modal-icon">🗑️</div>
        <h3 class="modal-title">Hapus Transaksi?</h3>
        <p class="modal-text">Data yang dihapus tidak dapat dikembalikan.</p>
        <div class="modal-actions">
            <button onclick="closeModal()" class="btn-cancel">Batal</button>
            <a id="btnHapusConfirm" href="#" class="btn-danger-custom">Ya, Hapus</a>
        </div>
    </div>
</div>

<script src="/keuangan-app/assets/js/script.js"></script>
</body>
</html>