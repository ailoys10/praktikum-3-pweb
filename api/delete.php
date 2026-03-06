<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: DELETE");
header("Access-Control-Allow-Headers: Content-Type");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method tidak diizinkan. Gunakan DELETE."]);
    exit;
}
include_once '../config/Database.php';
include_once '../models/Transaksi.php';
$database = new Database();
$db = $database->getConnection();

if ($db === null) {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Koneksi database gagal."]);
    exit;
}
$data = json_decode(file_get_contents("php://input"));
if (json_last_error() !== JSON_ERROR_NONE || empty($data->id)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Field 'id' wajib diisi dalam body JSON."]);
    exit;
}
$transaksi = new Transaksi($db);
$transaksi->id = (int)$data->id;
$existing = $transaksi->readOne();
if (!$existing) {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Transaksi dengan ID {$transaksi->id} tidak ditemukan."]);
    exit;
}
if ($transaksi->delete()) {
    http_response_code(200);
    echo json_encode([
        "status"  => "success",
        "message" => "Transaksi ID {$transaksi->id} berhasil dihapus.",
        "deleted" => [
            "id"       => $existing['id'],
            "tanggal"  => $existing['tanggal'],
            "tipe"     => $existing['tipe'],
            "kategori" => $existing['kategori'],
            "jumlah"   => (int)$existing['jumlah'],
        ]
    ]);
} else {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Gagal menghapus transaksi."]);
}
?>
