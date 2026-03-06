<?php
// ============================================================
//  index.php — Dashboard Utama (OOP Model)
//  Praktikum 4 · Sipa Nurul Azizah
// ============================================================
require_once 'config/Database.php';
require_once 'models/Transaksi.php';

$database = new Database();
$pdo      = $database->getConnection();

if ($pdo === null) {
    die('<div style="font-family:sans-serif;color:#c0392b;padding:2rem;">
            <strong>Koneksi database gagal.</strong><br>
            Pastikan MySQL berjalan dan konfigurasi di config/Database.php sudah benar.
         </div>');
}

$transaksi        = new Transaksi($pdo);
$bulanFilter      = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$summary          = $transaksi->summary($bulanFilter);
$totalPemasukan   = $summary['total_pemasukan'];
$totalPengeluaran = $summary['total_pengeluaran'];
$saldo            = $summary['saldo'];
$perPage          = 8;
$currentPage      = max(1, (int)($_GET['page'] ?? 1));
$offset           = ($currentPage - 1) * $perPage;
$totalRows        = $transaksi->count($bulanFilter);
$totalPages       = (int)ceil($totalRows / $perPage);
$stmt             = $transaksi->read($bulanFilter, $perPage, $offset);
$rows             = $stmt->fetchAll();

$flash = '';
if (isset($_GET['success'])) {
    $map = ['tambah'=>'Transaksi berhasil ditambahkan! 🎉','edit'=>'Transaksi berhasil diperbarui! ✏️','hapus'=>'Transaksi berhasil dihapus! 🗑️'];
    $flash = $map[$_GET['success']] ?? '';
}
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("-$i month");
    $months[] = ['value'=>date('Y-m',$ts),'label'=>date('F Y',$ts)];
}

// Data chart: 6 bulan terakhir
$chartLabels = [];
$chartIncome = [];
$chartExpense = [];
for ($i = 5; $i >= 0; $i--) {
    $ts  = strtotime("-$i month");
    $bln = date('Y-m', $ts);
    $s   = $transaksi->summary($bln);
    $chartLabels[]  = date('M Y', $ts);
    $chartIncome[]  = $s['total_pemasukan'];
    $chartExpense[] = $s['total_pengeluaran'];
}

$pct = ($totalPemasukan > 0) ? min(100, round(($totalPengeluaran / $totalPemasukan) * 100)) : 0;
$pctIncome  = ($totalPemasukan + $totalPengeluaran > 0) ? round(($totalPemasukan / ($totalPemasukan + $totalPengeluaran)) * 100) : 0;
$pctExpense = ($totalPemasukan + $totalPengeluaran > 0) ? 100 - $pctIncome : 0;

function formatRupiah(int $a): string { return 'Rp '.number_format($a,0,',','.'); }
function e(string $s): string { return htmlspecialchars($s,ENT_QUOTES,'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KasKu — Dashboard Keuangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="app-navbar">
    <a href="index.php" class="navbar-brand-wrap">
        <div class="navbar-logo">💰</div>
        <span class="navbar-appname">KasKu</span>
    </a>
    <span class="navbar-subtitle d-none d-sm-block">Pencatatan Keuangan Pribadi</span>
</nav>

<!-- MAIN -->
<div class="main-wrap">

    <?php if ($flash): ?>
    <div class="flash-alert" id="flashAlert">
        <span><i class="bi bi-check-circle-fill me-2"></i><?= e($flash) ?></span>
        <button class="flash-close" onclick="this.parentElement.remove()">×</button>
    </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="page-head">
        <div>
            <h1><i class="bi bi-speedometer2 me-2" style="color:var(--primary)"></i>Dashboard Keuangan</h1>
            <p>Pantau pemasukan &amp; pengeluaran Anda secara real-time</p>
        </div>
        <a href="tambah.php" class="btn-primary-app">
            <i class="bi bi-plus-lg"></i> Tambah Transaksi
        </a>
    </div>

    <!-- Filter Bulan -->
    <div class="filter-card">
        <span class="filter-label"><i class="bi bi-calendar3 me-1"></i> Filter Bulan:</span>
        <form method="GET" class="d-flex align-items-center gap-2">
            <select name="bulan" class="filter-select" onchange="this.form.submit()">
                <?php foreach ($months as $m): ?>
                <option value="<?= e($m['value']) ?>" <?= $m['value']===$bulanFilter?'selected':'' ?>><?= e($m['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="sum-card sum-card-saldo">
            <div class="sum-card-top">
                <div class="sum-icon sum-icon-blue"><i class="bi bi-wallet2"></i></div>
                <div>
                    <div class="sum-label">Saldo Akhir</div>
                    <div class="sum-amount <?= $saldo>=0?'sum-amount-blue':'sum-amount-red' ?>"><?= formatRupiah($saldo) ?></div>
                </div>
            </div>
            <div class="sum-footer"><i class="bi bi-calendar-check me-1"></i><?= date('F Y',strtotime($bulanFilter.'-01')) ?></div>
        </div>
        <div class="sum-card sum-card-income">
            <div class="sum-card-top">
                <div class="sum-icon sum-icon-green"><i class="bi bi-arrow-down-circle-fill"></i></div>
                <div>
                    <div class="sum-label">Total Pemasukan</div>
                    <div class="sum-amount sum-amount-green"><?= formatRupiah($totalPemasukan) ?></div>
                </div>
            </div>
            <div class="sum-footer"><i class="bi bi-arrow-up-right me-1 text-success"></i>Uang masuk bulan ini</div>
        </div>
        <div class="sum-card sum-card-expense">
            <div class="sum-card-top">
                <div class="sum-icon sum-icon-red"><i class="bi bi-arrow-up-circle-fill"></i></div>
                <div>
                    <div class="sum-label">Total Pengeluaran</div>
                    <div class="sum-amount sum-amount-red"><?= formatRupiah($totalPengeluaran) ?></div>
                </div>
            </div>
            <div class="sum-footer"><i class="bi bi-arrow-down-right me-1 text-danger"></i>Uang keluar bulan ini</div>
        </div>
    </div>

    <!-- Chart + Progress Row -->
    <div class="chart-progress-row">

        <!-- Chart.js Bar Chart -->
        <div class="chart-card">
            <div class="chart-card-title"><i class="bi bi-bar-chart-fill" style="color:var(--primary)"></i> Tren Keuangan 6 Bulan</div>
            <div class="chart-card-sub">Perbandingan pemasukan dan pengeluaran per bulan</div>
            <div class="chart-container">
                <canvas id="trendChart"></canvas>
            </div>
        </div>

        <!-- Progress Card -->
        <div class="progress-card">
            <div>
                <div class="progress-card-title"><i class="bi bi-pie-chart-fill" style="color:var(--primary)"></i> Distribusi Dana</div>
                <div class="progress-card-sub">Komposisi keuangan bulan ini</div>

                <!-- Pemasukan bar -->
                <div class="progress-item">
                    <div class="progress-meta">
                        <span class="progress-name">
                            <span class="progress-dot" style="background:var(--income-color)"></span>
                            Pemasukan
                        </span>
                        <span class="progress-value" style="color:var(--income-color)"><?= formatRupiah($totalPemasukan) ?></span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill progress-fill-income" style="width:<?= $pctIncome ?>%"></div>
                    </div>
                </div>

                <!-- Pengeluaran bar -->
                <div class="progress-item">
                    <div class="progress-meta">
                        <span class="progress-name">
                            <span class="progress-dot" style="background:var(--expense-color)"></span>
                            Pengeluaran
                        </span>
                        <span class="progress-value" style="color:var(--expense-color)"><?= formatRupiah($totalPengeluaran) ?></span>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill progress-fill-expense <?= $pct>=90?'danger':'' ?>" style="width:<?= $pctExpense ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Ratio -->
            <div class="usage-ratio-wrap">
                <div class="usage-ratio-pct" style="color:<?= $pct>=90?'#f59e0b':($pct>=75?'#dc2626':'var(--primary)') ?>"><?= $pct ?>%</div>
                <div class="usage-ratio-label">Penggunaan Dana<?= $pct>=90?' ⚠️':'' ?></div>
            </div>
        </div>

    </div>

    <!-- Tabel Transaksi -->
    <div class="table-card">
        <div class="table-card-head">
            <h5 class="table-card-title"><i class="bi bi-list-ul" style="color:var(--primary)"></i> Riwayat Transaksi</h5>
            <span class="table-count-badge"><?= $totalRows ?> data</span>
        </div>

        <?php if (empty($rows)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p class="empty-text">Belum ada transaksi untuk bulan ini.</p>
            <a href="tambah.php" class="btn-primary-app"><i class="bi bi-plus-lg"></i> Tambah Sekarang</a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="app-table">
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
                    <?php foreach ($rows as $i => $row): ?>
                    <tr>
                        <td class="text-muted fw-600" style="font-weight:600"><?= $offset+$i+1 ?></td>
                        <td><span class="date-text"><?= date('d M Y',strtotime($row['tanggal'])) ?></span></td>
                        <td>
                            <?= $row['tipe']==='pemasukan'
                                ? '<span class="badge-income"><i class="bi bi-arrow-down"></i> Pemasukan</span>'
                                : '<span class="badge-expense"><i class="bi bi-arrow-up"></i> Pengeluaran</span>'
                            ?>
                        </td>
                        <td><span class="category-tag"><?= e($row['kategori']) ?></span></td>
                        <td>
                            <span class="<?= $row['tipe']==='pemasukan'?'amount-income':'amount-expense' ?>">
                                <?= $row['tipe']==='pengeluaran'?'−':'+' ?><?= formatRupiah((int)$row['jumlah']) ?>
                            </span>
                        </td>
                        <td><span class="ket-text" title="<?= e($row['keterangan']??'') ?>"><?= e($row['keterangan']??'—') ?></span></td>
                        <td class="text-center">
                            <div class="d-flex gap-2 justify-content-center">
                                <a href="edit.php?id=<?= (int)$row['id'] ?>" class="tbl-btn-edit" title="Edit transaksi">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button onclick="confirmHapus(<?= (int)$row['id'] ?>)" class="tbl-btn-del" title="Hapus transaksi">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="pagination-wrap">
            <?php for ($p=1;$p<=$totalPages;$p++): ?>
            <a href="?bulan=<?= e($bulanFilter) ?>&page=<?= $p ?>"
               class="page-btn <?= $p===$currentPage?'page-btn-active':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

</div><!-- /main-wrap -->

<!-- Modal Hapus -->
<div id="modalHapus" class="modal-overlay" style="display:none;">
    <div class="modal-box">
        <div class="modal-icon-wrap">🗑️</div>
        <h5 class="modal-title">Hapus Transaksi?</h5>
        <p class="modal-body">Data yang dihapus tidak dapat dikembalikan. Pastikan Anda yakin.</p>
        <div class="modal-footer-btns">
            <button onclick="closeModal()" class="btn-secondary-app"><i class="bi bi-x-lg"></i> Batal</button>
            <a id="btnHapusConfirm" href="#" class="btn-danger-app"><i class="bi bi-trash3"></i> Ya, Hapus</a>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="app-footer">
    <span>© 2026 <strong style="color:rgba(255,255,255,.8)">KasKu</strong> — Aplikasi Pencatatan Keuangan</span>
    <span class="footer-divider">|</span>
    <span>Dibuat oleh <strong style="color:rgba(255,255,255,.85)">Sipa Nurul Azizah</strong></span>
    <span class="footer-divider">|</span>
    <span>Dibuat dengan <span class="footer-heart">♥</span> menggunakan PHP &amp; Bootstrap 5</span>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
// ── Chart.js: Tren Keuangan 6 Bulan ──────────────────────────
(function() {
    const labels  = <?= json_encode($chartLabels) ?>;
    const income  = <?= json_encode($chartIncome) ?>;
    const expense = <?= json_encode($chartExpense) ?>;

    const ctx = document.getElementById('trendChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: income,
                    backgroundColor: 'rgba(5,150,105,.75)',
                    borderColor: 'rgba(5,150,105,1)',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    borderSkipped: false,
                },
                {
                    label: 'Pengeluaran',
                    data: expense,
                    backgroundColor: 'rgba(220,38,38,.65)',
                    borderColor: 'rgba(220,38,38,1)',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    borderSkipped: false,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: '600' },
                        usePointStyle: true,
                        pointStyle: 'circle',
                        padding: 16,
                        color: '#475569',
                    }
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: '700' },
                    bodyFont:  { family: "'Plus Jakarta Sans', sans-serif", size: 12 },
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        label: function(ctx) {
                            const val = ctx.raw;
                            return ' ' + ctx.dataset.label + ': Rp ' + val.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' },
                        color: '#94a3b8',
                    },
                    border: { display: false },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(148,163,184,.15)', drawTicks: false },
                    border: { display: false },
                    ticks: {
                        font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 },
                        color: '#94a3b8',
                        padding: 8,
                        callback: function(val) {
                            if (val >= 1000000) return 'Rp ' + (val/1000000).toFixed(1) + 'jt';
                            if (val >= 1000)    return 'Rp ' + (val/1000).toFixed(0) + 'rb';
                            return 'Rp ' + val;
                        }
                    }
                }
            },
            interaction: { mode: 'index', intersect: false },
            animation: { duration: 800, easing: 'easeInOutQuart' },
        }
    });
})();
</script>
</body>
</html>
