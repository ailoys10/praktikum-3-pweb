<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method tidak diizinkan. Gunakan PUT."]);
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

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Format JSON tidak valid."]);
    exit;
}
$errors = [];
if (empty($data->id))       $errors[] = "Field 'id' wajib diisi.";
if (empty($data->tanggal))  $errors[] = "Field 'tanggal' wajib diisi (format: YYYY-MM-DD).";
if (empty($data->tipe))     $errors[] = "Field 'tipe' wajib diisi ('pemasukan' atau 'pengeluaran').";
if (empty($data->kategori)) $errors[] = "Field 'kategori' wajib diisi.";
if (empty($data->jumlah))   $errors[] = "Field 'jumlah' wajib diisi.";

if (!empty($data->tipe) && !in_array($data->tipe, ['pemasukan', 'pengeluaran'], true)) {
    $errors[] = "Nilai 'tipe' harus 'pemasukan' atau 'pengeluaran'.";
}

if (!empty($data->jumlah) && (!is_numeric($data->jumlah) || (int)$data->jumlah <= 0)) {
    $errors[] = "Nilai 'jumlah' harus berupa angka positif.";
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Data tidak valid.", "errors" => $errors]);
    exit;
}

$transaksi = new Transaksi($db);

// Cek apakah transaksi dengan ID tersebut ada
$transaksi->id = (int)$data->id;
$existing = $transaksi->readOne();

if (!$existing) {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Transaksi dengan ID {$transaksi->id} tidak ditemukan."]);
    exit;
}

// Isi semua field dan update
$transaksi->tanggal    = $data->tanggal;
$transaksi->tipe       = $data->tipe;
$transaksi->kategori   = $data->kategori;
$transaksi->jumlah     = (int)$data->jumlah;
$transaksi->keterangan = $data->keterangan ?? null;

if ($transaksi->update()) {
    http_response_code(200);
    echo json_encode([
        "status"  => "success",
        "message" => "Transaksi ID {$transaksi->id} berhasil diperbarui.",
        "data"    => [
            "id"         => $transaksi->id,
            "tanggal"    => $transaksi->tanggal,
            "tipe"       => $transaksi->tipe,
            "kategori"   => $transaksi->kategori,
            "jumlah"     => $transaksi->jumlah,
            "keterangan" => $transaksi->keterangan,
        ]
    ]);
} else {
    http_response_code(503);
    echo json_encode(["status" => "error", "message" => "Gagal memperbarui transaksi."]);
}
?>
