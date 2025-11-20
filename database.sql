-- Database structure for DISLOG PMI
-- Create database
CREATE DATABASE IF NOT EXISTS dislog_pmi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dislog_pmi;

-- Table: stok_barang
CREATE TABLE IF NOT EXISTS stok_barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barcode VARCHAR(100) DEFAULT NULL,
    nama_barang VARCHAR(255) NOT NULL,
    jenis_barang VARCHAR(100) NOT NULL,
    jumlah INT NOT NULL DEFAULT 0,
    satuan VARCHAR(50) NOT NULL,
    hps DECIMAL(15,2) DEFAULT 0,
    lokasi VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_barcode (barcode),
    INDEX idx_nama_barang (nama_barang),
    INDEX idx_lokasi (lokasi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: riwayat_penerimaan
CREATE TABLE IF NOT EXISTS riwayat_penerimaan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_unik VARCHAR(100) NOT NULL UNIQUE,
    tanggal DATE NOT NULL,
    pengirim VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_kode_unik (kode_unik),
    INDEX idx_tanggal (tanggal),
    INDEX idx_pengirim (pengirim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: riwayat_penerimaan_items
CREATE TABLE IF NOT EXISTS riwayat_penerimaan_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    riwayat_id INT NOT NULL,
    kode_item VARCHAR(100) NOT NULL,
    barcode VARCHAR(100) DEFAULT NULL,
    nama_barang VARCHAR(255) NOT NULL,
    jenis_barang VARCHAR(100) NOT NULL,
    jumlah INT NOT NULL,
    satuan VARCHAR(50) NOT NULL,
    hps DECIMAL(15,2) DEFAULT 0,
    lokasi VARCHAR(100) NOT NULL,
    FOREIGN KEY (riwayat_id) REFERENCES riwayat_penerimaan(id) ON DELETE CASCADE,
    INDEX idx_riwayat_id (riwayat_id),
    INDEX idx_kode_item (kode_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: riwayat_pengiriman
CREATE TABLE IF NOT EXISTS riwayat_pengiriman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_unik VARCHAR(100) NOT NULL UNIQUE,
    tanggal DATE NOT NULL,
    penerima VARCHAR(255) NOT NULL,
    tujuan VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_kode_unik (kode_unik),
    INDEX idx_tanggal (tanggal),
    INDEX idx_penerima (penerima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: riwayat_pengiriman_items
CREATE TABLE IF NOT EXISTS riwayat_pengiriman_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    riwayat_id INT NOT NULL,
    kode_item VARCHAR(100) NOT NULL,
    barcode VARCHAR(100) DEFAULT NULL,
    nama_barang VARCHAR(255) NOT NULL,
    jenis_barang VARCHAR(100) NOT NULL,
    jumlah INT NOT NULL,
    satuan VARCHAR(50) NOT NULL,
    hps DECIMAL(15,2) DEFAULT 0,
    lokasi VARCHAR(100) NOT NULL,
    FOREIGN KEY (riwayat_id) REFERENCES riwayat_pengiriman(id) ON DELETE CASCADE,
    INDEX idx_riwayat_id (riwayat_id),
    INDEX idx_kode_item (kode_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: users (untuk login)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: pmi2025)
INSERT INTO users (user_id, password, nama) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator')
ON DUPLICATE KEY UPDATE user_id=user_id;

