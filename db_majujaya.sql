-- SI-KASIR Database Schema
-- Created: May 2026
-- Database: db_majujaya

-- Create Database
CREATE DATABASE IF NOT EXISTS db_majujaya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_majujaya;

-- Table 1: Master User (m_user)
CREATE TABLE m_user (
  id_user INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('Admin', 'Kasir') NOT NULL DEFAULT 'Kasir',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 2: Master Product (m_produk)
CREATE TABLE m_produk (
  id_produk INT PRIMARY KEY AUTO_INCREMENT,
  nama_produk VARCHAR(100) NOT NULL,
  harga_jual DECIMAL(10, 2) NOT NULL,
  stok INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 3: Transaction Header (t_penjualan)
CREATE TABLE t_penjualan (
  id_penjualan INT PRIMARY KEY AUTO_INCREMENT,
  nomor_nota VARCHAR(50) NOT NULL UNIQUE,
  tgl_transaksi DATETIME DEFAULT CURRENT_TIMESTAMP,
  id_user INT NOT NULL,
  total_bayar DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (id_user) REFERENCES m_user(id_user) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 4: Transaction Detail (t_penjualan_detail)
CREATE TABLE t_penjualan_detail (
  id_detail INT PRIMARY KEY AUTO_INCREMENT,
  id_penjualan INT NOT NULL,
  id_produk INT NOT NULL,
  qty INT NOT NULL,
  subtotal DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (id_penjualan) REFERENCES t_penjualan(id_penjualan) ON DELETE CASCADE,
  FOREIGN KEY (id_produk) REFERENCES m_produk(id_produk) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 5: Stock Log (t_log_stok)
CREATE TABLE t_log_stok (
  id_log INT PRIMARY KEY AUTO_INCREMENT,
  id_produk INT NOT NULL,
  tipe ENUM('Masuk', 'Keluar') NOT NULL,
  jumlah INT NOT NULL,
  keterangan VARCHAR(200),
  waktu_log TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_produk) REFERENCES m_produk(id_produk) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Sample Users
-- Admin user: username=admin, password=admin123
INSERT INTO m_user (username, password, role) VALUES 
('admin', '$2y$10$YIjlrVyPHZUvx8.KvJf5mOwGMR3.lJWmMM8q3eVWNyq6IY6oR/Fja', 'Admin'),
('kasir', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/TVG', 'Kasir');

-- Insert Sample Products
INSERT INTO m_produk (nama_produk, harga_jual, stok) VALUES 
('Aqua Mineral 500ml', 5000.00, 50),
('Sprite 1500ml', 8000.00, 30),
('Indomie Goreng', 2500.00, 100),
('Chitato Rasa Pedas', 12000.00, 25),
('Teh Botol Sosro', 4000.00, 40);

-- Insert Sample Stock Log (Initial Stock)
INSERT INTO t_log_stok (id_produk, tipe, jumlah, keterangan) VALUES 
(1, 'Masuk', 50, 'Stok awal produk baru'),
(2, 'Masuk', 30, 'Stok awal produk baru'),
(3, 'Masuk', 100, 'Stok awal produk baru'),
(4, 'Masuk', 25, 'Stok awal produk baru'),
(5, 'Masuk', 40, 'Stok awal produk baru');

-- Verify Tables Created
SHOW TABLES;
SHOW TABLE STATUS;
