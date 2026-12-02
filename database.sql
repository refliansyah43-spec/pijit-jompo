CREATE DATABASE IF NOT EXISTS pijit_jompo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pijit_jompo;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(120) NOT NULL,
  email VARCHAR(190) NULL UNIQUE,
  username VARCHAR(60) NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  telepon VARCHAR(30) NULL,
  role ENUM('pelanggan','admin_pusat','admin','terapis') NOT NULL DEFAULT 'pelanggan',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  session_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
  failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  login_locked_until DATETIME NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE layanan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE,
  deskripsi TEXT NULL,
  harga DECIMAL(12,2) NULL,
  durasi_menit SMALLINT UNSIGNED NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE terapis (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL UNIQUE,
  admin_id INT UNSIGNED NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  telepon VARCHAR(30) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  data_dummy TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_terapis_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_terapis_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE jadwal (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  terapis_id INT UNSIGNED NOT NULL,
  mulai DATETIME NOT NULL,
  selesai DATETIME NOT NULL,
  jenis_layanan ENUM('di_tempat','panggilan','keduanya') NOT NULL DEFAULT 'keduanya',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_jadwal_terapis FOREIGN KEY (terapis_id) REFERENCES terapis(id) ON DELETE CASCADE,
  INDEX idx_jadwal_terapis_waktu (terapis_id, mulai, selesai)
) ENGINE=InnoDB;

CREATE TABLE reservasi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pelanggan_id INT UNSIGNED NOT NULL,
  layanan_id INT UNSIGNED NOT NULL,
  terapis_id INT UNSIGNED NOT NULL,
  jadwal_id INT UNSIGNED NOT NULL,
  harga DECIMAL(12,2) NOT NULL,
  mulai DATETIME NOT NULL,
  selesai DATETIME NOT NULL,
  jenis_layanan ENUM('di_tempat','panggilan') NOT NULL,
  alamat TEXT NULL,
  lokasi_maps VARCHAR(500) NULL,
  catatan TEXT NULL,
  status ENUM('pending','confirmed','rejected','cancelled','in_progress','completed') NOT NULL DEFAULT 'pending',
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservasi_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reservasi_layanan FOREIGN KEY (layanan_id) REFERENCES layanan(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reservasi_terapis FOREIGN KEY (terapis_id) REFERENCES terapis(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reservasi_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE RESTRICT,
  INDEX idx_reservasi_terapis_waktu (terapis_id, mulai, selesai, status),
  INDEX idx_reservasi_pelanggan (pelanggan_id, dibuat_pada)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservasi_id INT UNSIGNED NOT NULL UNIQUE,
  jumlah DECIMAL(12,2) NOT NULL,
  metode ENUM('tunai','transfer_bank') NOT NULL,
  status ENUM('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar',
  referensi_transfer VARCHAR(255) NULL,
  diverifikasi_oleh INT UNSIGNED NULL,
  diverifikasi_pada DATETIME NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pembayaran_reservasi FOREIGN KEY (reservasi_id) REFERENCES reservasi(id) ON DELETE CASCADE,
  CONSTRAINT fk_pembayaran_admin FOREIGN KEY (diverifikasi_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE aktivitas_admin (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  aktivitas VARCHAR(255) NOT NULL,
  detail TEXT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_aktivitas_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO layanan (nama, deskripsi) VALUES
  ('Pijat Tradisional', 'Lama layanan dan harga ditetapkan oleh admin.'),
  ('Refleksi', 'Lama layanan dan harga ditetapkan oleh admin.'),
  ('Pijat Relaksasi', 'Lama layanan dan harga ditetapkan oleh admin.');

INSERT INTO terapis (nama, data_dummy) VALUES
  ('Terapis Dummy 1', 1), ('Terapis Dummy 2', 1), ('Terapis Dummy 3', 1),
  ('Terapis Dummy 4', 1), ('Terapis Dummy 5', 1);
