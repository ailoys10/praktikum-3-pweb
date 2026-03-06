<?php
class Transaksi {
    private $conn;
    private $table_name = "transaksi";
    public $id;
    public $tanggal;
    public $tipe;
    public $kategori;
    public $jumlah;
    public $keterangan;
    public function __construct(PDO $db) {
        $this->conn = $db;
    }
    //  READ — Ambil semua transaksi (dengan filter bulan opsional)
    /**
     * Mengambil daftar transaksi.
     * @param  string|null $bulan  Format "YYYY-MM", jika null ambil semua.
     * @param  int         $limit
     * @param  int         $offset
     * @return PDOStatement
     */
    public function read(?string $bulan = null, int $limit = 100, int $offset = 0): PDOStatement {
        if ($bulan !== null) {
            [$tahun, $bln] = array_pad(explode('-', $bulan), 2, null);
            $query = "SELECT id, tanggal, tipe, kategori, jumlah, keterangan
                      FROM {$this->table_name}
                      WHERE YEAR(tanggal) = :tahun AND MONTH(tanggal) = :bulan
                      ORDER BY tanggal DESC, id DESC
                      LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':tahun',  (int)$tahun, PDO::PARAM_INT);
            $stmt->bindValue(':bulan',  (int)$bln,   PDO::PARAM_INT);
            $stmt->bindValue(':limit',  $limit,       PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset,      PDO::PARAM_INT);
        } else {
            $query = "SELECT id, tanggal, tipe, kategori, jumlah, keterangan
                      FROM {$this->table_name}
                      ORDER BY tanggal DESC, id DESC
                      LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt;
    }
    //  READ ONE — Ambil satu transaksi berdasarkan ID
    /**
     * Mengambil satu baris transaksi berdasarkan $this->id.
     * @return array|false
     */
    public function readOne(): array|false {
        $query = "SELECT id, tanggal, tipe, kategori, jumlah, keterangan
                  FROM {$this->table_name}
                  WHERE id = :id
                  LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $this->id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }
    //  SUMMARY — Agregasi pemasukan, pengeluaran, saldo per bulan
    /**
     * @param  string 
     * @return array
     */
    public function summary(string $bulan): array {
        [$tahun, $bln] = array_pad(explode('-', $bulan), 2, null);
        $query = "SELECT
                    SUM(CASE WHEN tipe = 'pemasukan'   THEN jumlah ELSE 0 END) AS total_pemasukan,
                    SUM(CASE WHEN tipe = 'pengeluaran' THEN jumlah ELSE 0 END) AS total_pengeluaran
                  FROM {$this->table_name}
                  WHERE YEAR(tanggal) = :tahun AND MONTH(tanggal) = :bulan";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':tahun' => (int)$tahun, ':bulan' => (int)$bln]);
        $row = $stmt->fetch();

        $pemasukan    = (int)($row['total_pemasukan']   ?? 0);
        $pengeluaran  = (int)($row['total_pengeluaran'] ?? 0);

        return [
            'bulan'             => $bulan,
            'total_pemasukan'   => $pemasukan,
            'total_pengeluaran' => $pengeluaran,
            'saldo'             => $pemasukan - $pengeluaran,
        ];
    }

    //  CREATE — Tambah transaksi baru
    /**
     * Menyimpan transaksi baru ke database.
     * Menggunakan property: tanggal, tipe, kategori, jumlah, keterangan.
     * @return bool
     */
    public function create(): bool {
        $query = "INSERT INTO {$this->table_name}
                    (tanggal, tipe, kategori, jumlah, keterangan)
                  VALUES
                    (:tanggal, :tipe, :kategori, :jumlah, :keterangan)";

        $stmt = $this->conn->prepare($query);

        // Sanitasi input
        $this->tanggal    = htmlspecialchars(strip_tags($this->tanggal));
        $this->tipe       = htmlspecialchars(strip_tags($this->tipe));
        $this->kategori   = htmlspecialchars(strip_tags($this->kategori));
        $this->jumlah     = (int)$this->jumlah;
        $this->keterangan = $this->keterangan
                            ? htmlspecialchars(strip_tags($this->keterangan))
                            : null;

        $stmt->bindParam(':tanggal',    $this->tanggal);
        $stmt->bindParam(':tipe',       $this->tipe);
        $stmt->bindParam(':kategori',   $this->kategori);
        $stmt->bindParam(':jumlah',     $this->jumlah,     PDO::PARAM_INT);
        $stmt->bindParam(':keterangan', $this->keterangan);

        if ($stmt->execute()) {
            $this->id = (int)$this->conn->lastInsertId();
            return true;
        }
        return false;
    }
    //  UPDATE — Perbarui transaksi berdasarkan ID
    /**
     * Memperbarui data transaksi yang sudah ada.
     * Menggunakan property: id, tanggal, tipe, kategori, jumlah, keterangan.
     * @return bool
     */
    public function update(): bool {
        $query = "UPDATE {$this->table_name}
                  SET
                    tanggal    = :tanggal,
                    tipe       = :tipe,
                    kategori   = :kategori,
                    jumlah     = :jumlah,
                    keterangan = :keterangan
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitasi input
        $this->id         = (int)$this->id;
        $this->tanggal    = htmlspecialchars(strip_tags($this->tanggal));
        $this->tipe       = htmlspecialchars(strip_tags($this->tipe));
        $this->kategori   = htmlspecialchars(strip_tags($this->kategori));
        $this->jumlah     = (int)$this->jumlah;
        $this->keterangan = $this->keterangan
                            ? htmlspecialchars(strip_tags($this->keterangan))
                            : null;

        $stmt->bindParam(':id',         $this->id,         PDO::PARAM_INT);
        $stmt->bindParam(':tanggal',    $this->tanggal);
        $stmt->bindParam(':tipe',       $this->tipe);
        $stmt->bindParam(':kategori',   $this->kategori);
        $stmt->bindParam(':jumlah',     $this->jumlah,     PDO::PARAM_INT);
        $stmt->bindParam(':keterangan', $this->keterangan);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
    //  DELETE — Hapus transaksi berdasarkan ID
    /**
     * Menghapus transaksi berdasarkan $this->id.
     * @return bool
     */
    public function delete(): bool {
        $query = "DELETE FROM {$this->table_name} WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        $this->id = (int)$this->id;
        $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
    //  COUNT — Hitung total baris (untuk pagination)
    /**
     * Menghitung total transaksi (opsional filter bulan).
     * @param  string|null $bulan
     * @return int
     */
    public function count(?string $bulan = null): int {
        if ($bulan !== null) {
            [$tahun, $bln] = array_pad(explode('-', $bulan), 2, null);
            $query = "SELECT COUNT(*) FROM {$this->table_name}
                      WHERE YEAR(tanggal) = :tahun AND MONTH(tanggal) = :bulan";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':tahun' => (int)$tahun, ':bulan' => (int)$bln]);
        } else {
            $stmt = $this->conn->query("SELECT COUNT(*) FROM {$this->table_name}");
        }
        return (int)$stmt->fetchColumn();
    }
}
?>
