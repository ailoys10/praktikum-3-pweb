<?php
// ============================================================
//  hapus.php — DELETE: Hapus Transaksi (OOP)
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
$existing = $transaksi->readOne();
if (!$existing) { header('Location: index.php'); exit; }

if ($transaksi->delete()) {
    header('Location: index.php?success=hapus');
} else {
    die('Gagal menghapus transaksi.');
}
exit;
