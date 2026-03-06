<?php
//  config/Database.php — Koneksi Database (OOP)

class Database {
    private $host     = "localhost";
    private $db_name  = "keuangan_pribadi";
    private $username = "root";
    private $password = "";
    private $charset  = "utf8mb4";

    public $conn;
    /**
     * Membuat dan mengembalikan koneksi PDO ke database.
     */
    public function getConnection(): ?PDO {
        $this->conn = null;

        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";

            $this->conn = new PDO($dsn, $this->username, $this->password);

            $this->conn->setAttribute(PDO::ATTR_ERRMODE,            PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES,   false);

        } catch (PDOException $e) {
            // Kembalikan null dan biarkan endpoint menangani error
            error_log("Koneksi Database Gagal: " . $e->getMessage());
            $this->conn = null;
        }

        return $this->conn;
    }
}
?>
