-- ============================================================
--  Script SQL: Aplikasi Pencatatan Keuangan Pribadi
--  Database: keuangan_pribadi
-- ============================================================

CREATE DATABASE IF NOT EXISTS keuangan_pribadi
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE keuangan_pribadi;

-- -------------------------------------------------------
-- Tabel: transaksi
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS transaksi (
    id          INT             NOT NULL AUTO_INCREMENT,
    tanggal     DATE            NOT NULL,
    tipe        ENUM('pemasukan','pengeluaran') NOT NULL,
    kategori    VARCHAR(50)     NOT NULL,
    jumlah      INT             NOT NULL,
    keterangan  TEXT            NULL,
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Data Dummy (5 Contoh)
-- -------------------------------------------------------
INSERT INTO transaksi (tanggal, tipe, kategori, jumlah, keterangan) VALUES
('2026-02-01', 'pemasukan',   'Gaji',          8500000,  'Gaji bulan Februari 2026'),
('2026-02-03', 'pengeluaran', 'Makanan',         350000,  'Belanja bulanan supermarket'),
('2026-02-07', 'pemasukan',   'Freelance',      1200000,  'Proyek desain logo klien'),
('2026-02-10', 'pengeluaran', 'Transportasi',    200000,  'Bensin & parkir minggu ini'),
('2026-02-15', 'pengeluaran', 'Tagihan',         450000,  'Tagihan listrik & internet');