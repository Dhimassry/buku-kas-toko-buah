CREATE DATABASE IF NOT EXISTS db_toko_buah;
USE db_toko_buah;

-- 1. Tabel Kontak
CREATE TABLE kontak (
    id_kontak INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jenis_kontak ENUM('pemasok', 'pelanggan', 'pegawai', 'lainnya') NOT NULL,
    no_hp VARCHAR(20) DEFAULT NULL
);

-- 2. Tabel Kategori Keuangan
CREATE TABLE kategori_keuangan (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL,
    tipe ENUM('pemasukan', 'pengeluaran') NOT NULL,
    kelompok_laba_rugi ENUM('pendapatan', 'hpp_kulakan', 'operasional', 'penyusutan', 'non_laba_rugi') NOT NULL,
    tampil_di_form TINYINT(1) DEFAULT 1
);

-- 3. Tabel Transaksi
CREATE TABLE transaksi (
    id_transaksi BIGINT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_kategori INT NOT NULL,
    id_kontak INT DEFAULT NULL,
    tipe ENUM('pemasukan', 'pengeluaran') NOT NULL,
    nominal DECIMAL(15,2) NOT NULL,
    metode_bayar ENUM('tunai', 'transfer', 'qris') NOT NULL DEFAULT 'tunai',
    keterangan TEXT,
    FOREIGN KEY (id_kategori) REFERENCES kategori_keuangan(id_kategori),
    FOREIGN KEY (id_kontak) REFERENCES kontak(id_kontak) ON DELETE SET NULL
);

-- 4. Tabel Hutang & Piutang
CREATE TABLE hutang_piutang (
    id_hp BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_kontak INT NOT NULL,
    jenis ENUM('hutang_dagang', 'piutang_dagang', 'piutang_lainnya') NOT NULL,
    tanggal_catat DATE NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    total_nominal DECIMAL(15,2) NOT NULL,
    sisa_nominal DECIMAL(15,2) NOT NULL,
    status ENUM('belum_lunas', 'cicilan', 'lunas') NOT NULL DEFAULT 'belum_lunas',
    keterangan TEXT,
    FOREIGN KEY (id_kontak) REFERENCES kontak(id_kontak)
);

-- 5. Tabel Pembayaran Cicilan / Pelunasan
CREATE TABLE pembayaran_hutang_piutang (
    id_pembayaran BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_hp BIGINT NOT NULL,
    id_transaksi BIGINT NOT NULL,
    tanggal_bayar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nominal_bayar DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (id_hp) REFERENCES hutang_piutang(id_hp) ON DELETE CASCADE,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE
);

-- Data Awal Kategori (Bahasa Zero-Jargon)
INSERT INTO kategori_keuangan (id_kategori, nama_kategori, tipe, kelompok_laba_rugi, tampil_di_form) VALUES
(1, 'Penjualan Tunai', 'pemasukan', 'pendapatan', 1),
(2, 'Penjualan QRIS/Transfer', 'pemasukan', 'pendapatan', 1),
(3, 'Pemasukan Lainnya', 'pemasukan', 'pendapatan', 1),
(4, 'Kulakan Buah', 'pengeluaran', 'hpp_kulakan', 1),
(5, 'Plastik & Listrik', 'pengeluaran', 'operasional', 1),
(6, 'Buah Busuk / Susut', 'pengeluaran', 'penyusutan', 1),
(7, 'Pengeluaran Lainnya', 'pengeluaran', 'operasional', 1),
(8, 'Bayar Piutang Pembeli', 'pemasukan', 'pendapatan', 0),
(9, 'Bayar Hutang Agen', 'pengeluaran', 'hpp_kulakan', 0),
(10, 'Pengembalian Kasbon', 'pemasukan', 'non_laba_rugi', 0);

-- Data Contoh Kontak
INSERT INTO kontak (nama, jenis_kontak, no_hp) VALUES
('Agen Jeruk Pak Budi', 'pemasok', '6281234567890'),
('Bu Ani (Warung Jus)', 'pelanggan', '6281298765432'),
('Mas Eko (Karyawan)', 'pegawai', '6285611223344');

-- Data Contoh Transaksi Bulan Ini
INSERT INTO transaksi (tanggal, id_kategori, tipe, nominal, metode_bayar, keterangan) VALUES
(NOW(), 1, 'pemasukan', 1850000, 'tunai', 'Penjualan buah harian'),
(NOW(), 2, 'pemasukan', 650000, 'qris', 'Penjualan QRIS pagi-siang'),
(NOW(), 4, 'pengeluaran', 1200000, 'tunai', 'Kulakan mangga & jeruk'),
(NOW(), 5, 'pengeluaran', 150000, 'tunai', 'Beli kantong plastik & token listrik'),
(NOW(), 6, 'pengeluaran', 85000, 'tunai', 'Buah alpukat & pisang busuk');

-- Data Contoh Hutang & Piutang
INSERT INTO hutang_piutang (id_kontak, jenis, tanggal_catat, tanggal_jatuh_tempo, total_nominal, sisa_nominal, status, keterangan) VALUES
(1, 'hutang_dagang', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 1500000, 1500000, 'belum_lunas', 'Kulakan jeruk medan 3 peti'),
(2, 'piutang_dagang', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 350000, 350000, 'belum_lunas', 'Ambil alpukat & jambu 15 kg'),
(3, 'piutang_lainnya', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 200000, 200000, 'belum_lunas', 'Kasbon bulanan');
