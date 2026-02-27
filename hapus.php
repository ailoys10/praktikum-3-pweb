<?php
// ============================================================
//  hapus.php — DELETE: Hapus Transaksi
//  Menggunakan Prepared Statement + konfirmasi di index.php
// ============================================================
require_once 'connection.php';

$pdo = getDB();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) redirect('index.php');

try {
    // Verifikasi data ada sebelum hapus
    $stmtCheck = $pdo->prepare("SELECT id, kategori, jumlah, tipe FROM transaksi WHERE id = :id LIMIT 1");
    $stmtCheck->execute([':id' => $id]);
    $data = $stmtCheck->fetch();

    if (!$data) redirect('index.php');

    // Hapus dengan Prepared Statement
    $stmtDel = $pdo->prepare("DELETE FROM transaksi WHERE id = :id");
    $stmtDel->execute([':id' => $id]);

    redirect('index.php?success=hapus');
} catch (PDOException $e) {
    die('Gagal menghapus: ' . e($e->getMessage()));
}