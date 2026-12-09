-- Jalankan di HeidiSQL / phpMyAdmin (Laragon). Membuat database dan 4 tabel.
CREATE DATABASE IF NOT EXISTS selada_hidroponik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE selada_hidroponik;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS batches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  tanggal_tanam DATE NOT NULL,
  jumlah_paralon TINYINT NOT NULL DEFAULT 6,
  tanggal_panen DATE NULL,                 -- tanggal panen NYATA (diisi saat panen)
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS measurements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  batch_id INT NOT NULL,
  tanggal DATE NOT NULL,
  paralon TINYINT NOT NULL,                -- nomor paralon (1..jumlah_paralon)
  ppm DECIMAL(7,2) NOT NULL,               -- nutrisi dan pH dicatat PER PARALON
  ph DECIMAL(4,2) NOT NULL,
  suhu DECIMAL(4,1) NOT NULL,              -- suhu dan kelembapan udara sama untuk satu batch pada hari itu
  kelembapan DECIMAL(4,1) NOT NULL,
  catatan VARCHAR(255) NULL,
  UNIQUE KEY uq_batch_tanggal_paralon (batch_id, tanggal, paralon),
  FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS predictions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  batch_id INT NOT NULL,
  tanggal_ukur DATE NOT NULL,
  umur SMALLINT NOT NULL,
  prediksi_umur_panen DECIMAL(5,2) NOT NULL,
  prediksi_tanggal_panen DATE NOT NULL,
  versi_model VARCHAR(30) NOT NULL DEFAULT 'rf-v1',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pred (batch_id, tanggal_ukur),
  FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE CASCADE
) ENGINE=InnoDB;
