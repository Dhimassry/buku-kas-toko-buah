-- Database Bersih (Siap Deploy Hosting — Tanpa Data Contoh)
-- Import file ini ke database yang sudah dibuat di hosting / phpMyAdmin

CREATE TABLE IF NOT EXISTS kontak (
    id_kontak INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jenis_kontak ENUM('pemasok', 'pelanggan', 'pegawai', 'lainnya') NOT NULL,
    no_hp VARCHAR(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kategori_keuangan (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL,
    tipe ENUM('pemasukan', 'pengeluaran') NOT NULL,
    kelompok_laba_rugi ENUM('pendapatan', 'hpp_kulakan', 'operasional', 'penyusutan', 'non_laba_rugi') NOT NULL,
    tampil_di_form TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS transaksi (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hutang_piutang (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pembayaran_hutang_piutang (
    id_pembayaran BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_hp BIGINT NOT NULL,
    id_transaksi BIGINT NOT NULL,
    tanggal_bayar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nominal_bayar DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (id_hp) REFERENCES hutang_piutang(id_hp) ON DELETE CASCADE,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama_tampilan VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pengguna_token (
    id_token BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT NOT NULL,
    selector VARCHAR(32) NOT NULL UNIQUE,
    validator_hash VARCHAR(64) NOT NULL,
    kadaluarsa DATETIME NOT NULL,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kategori Keuangan Default (Bahasa Zero-Jargon)
INSERT IGNORE INTO kategori_keuangan (id_kategori, nama_kategori, tipe, kelompok_laba_rugi, tampil_di_form) VALUES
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
