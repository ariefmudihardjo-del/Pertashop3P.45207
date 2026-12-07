-- Digital Bookkeeping System Pertashop 3P.45207
-- Import lewat phpMyAdmin atau: mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS pertashop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE pertashop_db;

DROP TABLE IF EXISTS shift_log;
DROP TABLE IF EXISTS bbm;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('direktur','admin') NOT NULL DEFAULT 'admin',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bbm (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL,
  harga_per_liter DECIMAL(12,2) NOT NULL,
  tera_min DECIMAL(6,2) NOT NULL DEFAULT 10,
  tera_max DECIMAL(6,2) NOT NULL DEFAULT 20,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE shift_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  shift ENUM('Pagi','Siang','Malam') NOT NULL,
  bbm_id INT NOT NULL,
  petugas VARCHAR(100) NOT NULL,
  meteran_awal DECIMAL(12,2) NOT NULL,
  meteran_akhir DECIMAL(12,2) NOT NULL,
  liter_meter DECIMAL(12,2) NOT NULL COMMENT 'meteran_akhir - meteran_awal',
  tera_liter DECIMAL(6,2) NOT NULL DEFAULT 10,
  liter_terjual DECIMAL(12,2) NOT NULL COMMENT 'liter_meter - tera_liter',
  harga_per_liter DECIMAL(12,2) NOT NULL,
  total_seharusnya DECIMAL(14,2) NOT NULL,
  uang_masuk DECIMAL(14,2) NOT NULL,
  selisih DECIMAL(14,2) NOT NULL COMMENT 'uang_masuk - total_seharusnya',
  catatan VARCHAR(255) DEFAULT NULL,
  dibuat_oleh INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (bbm_id) REFERENCES bbm(id),
  FOREIGN KEY (dibuat_oleh) REFERENCES users(id),
  INDEX idx_tanggal (tanggal)
) ENGINE=InnoDB;

-- Akun awal: direktur / direktur123  dan  admin / admin123 (segera ganti password)
INSERT INTO users (nama, username, password, role) VALUES
('Direktur Pertashop', 'direktur', '$2y$10$ZcJO7w0wVWL23ZHQJ14j1.9LLvwTvH7DMxOkDuyodzenxorizx8qe', 'direktur'),
('Admin Pertashop', 'admin', '$2y$10$GZrq/mXibABSuIU04c/TyOp3uzT9qmNjjjQslxbNwhxxxtiH3te8K', 'admin');

INSERT INTO bbm (nama, harga_per_liter, tera_min, tera_max) VALUES
('Pertamax', 12500, 10, 20);
