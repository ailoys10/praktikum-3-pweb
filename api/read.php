<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
// Tolak method selain GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method tidak diizinkan. Gunakan GET."]);
    exit;
}
include_once '../config/Database.php';
include_once '../models/Transaksi.php';
// Koneksi database
$database = new Database();
$db = $database->getConnection();

if ($db === null) {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Koneksi database gagal."]);
    exit;
}
$transaksi = new Transaksi($db);
// mbil satu transaksi berdasarkan ?id=X
if (!empty($_GET['id'])) {
    $transaksi->id = (int)$_GET['id'];
    $row = $transaksi->readOne();
    if ($row) {
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "data"   => $row
        ]);
    } else {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Transaksi dengan ID {$transaksi->id} tidak ditemukan."]);
    }
    exit;
}
//Ambil banyak transaksi
$bulan   = !empty($_GET['bulan'])    ? $_GET['bulan']    : null;
$page    = max(1, (int)($_GET['page']     ?? 1));
$perPage = max(1, (int)($_GET['per_page'] ?? 8));
$offset  = ($page - 1) * $perPage;

$stmt       = $transaksi->read($bulan, $perPage, $offset);
$totalRows  = $transaksi->count($bulan);
$totalPages = (int)ceil($totalRows / $perPage);

$rows = $stmt->fetchAll();

if (count($rows) > 0) {
    $meta = [
        "total_data"  => $totalRows,
        "total_pages" => $totalPages,
        "current_page"=> $page,
        "per_page"    => $perPage,
    ];
    if ($bulan !== null) {
        $meta["summary"] = $transaksi->summary($bulan);
    }
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "meta"   => $meta,
        "data"   => $rows,
    ]);
} else {
    http_response_code(404);
    echo json_encode([
        "status"  => "error",
        "message" => $bulan
            ? "Tidak ada transaksi pada bulan {$bulan}."
            : "Belum ada data transaksi.",
    ]);
}
?>
