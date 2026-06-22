-- =============================================
-- DATABASE: laundryku
-- =============================================

CREATE DATABASE IF NOT EXISTS laundryku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laundryku;

-- Tabel Users (Admin)
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    nama       VARCHAR(100) NOT NULL,
    email      VARCHAR(100),
    role       ENUM('admin','kasir') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert admin default (password: admin123)
INSERT INTO users (username, password, nama, role) VALUES
('admin', 'admin123', 'Administrator', 'admin'),
('kasir1', '123456', 'Nama Kasir', 'kasir');

-- Tabel Pelanggan
CREATE TABLE pelanggan (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nama       VARCHAR(100) NOT NULL,
    telepon    VARCHAR(20),
    alamat     TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Paket
CREATE TABLE paket (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    nama_paket   VARCHAR(100) NOT NULL,
    harga_per_kg INT          NOT NULL,
    estimasi     INT          NOT NULL COMMENT 'hari',
    keterangan   TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert paket default
INSERT INTO paket (nama_paket, harga_per_kg, estimasi, keterangan) VALUES
('Reguler',  5000,  3, 'Laundry standar, selesai 3 hari'),
('Express',  8000,  1, 'Selesai dalam 1 hari'),
('Kilat',   12000,  4, 'Selesai dalam 4 jam');

-- Tabel Transaksi
CREATE TABLE transaksi (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    no_order      VARCHAR(30) NOT NULL UNIQUE,
    id_pelanggan  INT         NOT NULL,
    id_paket      INT         NOT NULL,
    berat         DECIMAL(5,2) NOT NULL,
    total_harga   INT          NOT NULL,
    catatan       TEXT,
    status        ENUM('proses','selesai','diambil','batal') DEFAULT 'proses',
    tanggal_masuk DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id),
    FOREIGN KEY (id_paket) REFERENCES paket(id)
);

-- Tabel Pembayaran
CREATE TABLE pembayaran (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi   INT  NOT NULL UNIQUE,
    jumlah_bayar   INT  NOT NULL,
    kembalian      INT  DEFAULT 0,
    metode_bayar   ENUM('tunai','transfer','qris') DEFAULT 'tunai',
    tanggal_bayar  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id)
);

-- Menambahkan kolom email ke Tabel Pelanggan
ALTER TABLE pelanggan
ADD email VARCHAR(100);

-- Menambahkan dan menautkan id dari Tabel Users ke Tabel Transaksi
ALTER TABLE transaksi
ADD COLUMN id_user INT AFTER id,
ADD FOREIGN KEY (id_user) REFERENCES users(id);

-- =============================================
-- SELESAI! Login dengan:
-- Username : admin
-- Password : password   
-- =============================================
