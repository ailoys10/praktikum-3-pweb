<?php
// ============================================================
//  connection.php — Koneksi Database via PDO
//  Konfigurasi: sesuaikan HOST, DBNAME, USER, PASS
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'keuangan_pribadi');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Tampilkan pesan ramah; jangan bocorkan detail ke user
            die('<div style="font-family:sans-serif;color:#c0392b;padding:2rem;">
                    <strong>Koneksi database gagal.</strong><br>
                    Pastikan MySQL berjalan dan konfigurasi di connection.php sudah benar.<br>
                    <small>Error: ' . htmlspecialchars($e->getMessage()) . '</small>
                 </div>');
        }
    }

    return $pdo;
}

// -------------------------------------------------------
//  Helper: Format angka ke Rupiah
// -------------------------------------------------------
function formatRupiah(int $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// -------------------------------------------------------
//  Helper: Sanitasi output (XSS protection)
// -------------------------------------------------------
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// -------------------------------------------------------
//  Helper: Redirect
// -------------------------------------------------------
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}