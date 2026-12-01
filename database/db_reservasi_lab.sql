CREATE DATABASE IF NOT EXISTS db_reservasi_lab
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_reservasi_lab;

CREATE TABLE IF NOT EXISTS user (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lab (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_lab VARCHAR(30) NOT NULL,
  nama_lab VARCHAR(120) NOT NULL,
  kapasitas INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('tersedia', 'perawatan', 'tidak_aktif') NOT NULL DEFAULT 'tersedia',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lab_kode (kode_lab)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS peminjaman (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  lab_id INT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  keperluan TEXT NOT NULL,
  jumlah_peserta INT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('pending', 'disetujui', 'ditolak', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
  catatan_admin TEXT NULL DEFAULT NULL,
  approved_by INT UNSIGNED NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_peminjaman_user (user_id),
  KEY idx_peminjaman_lab_jadwal (lab_id, tanggal, jam_mulai, jam_selesai),
  KEY idx_peminjaman_status (status),
  KEY idx_peminjaman_approved_by (approved_by),
  CONSTRAINT fk_peminjaman_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_peminjaman_lab FOREIGN KEY (lab_id) REFERENCES lab (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_peminjaman_approved_by FOREIGN KEY (approved_by) REFERENCES user (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS penggunaan_lab (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  peminjaman_id INT UNSIGNED NOT NULL,
  waktu_mulai_aktual DATETIME NULL DEFAULT NULL,
  waktu_selesai_aktual DATETIME NULL DEFAULT NULL,
  kondisi_lab ENUM('baik', 'ada_kendala', 'perlu_perbaikan') NOT NULL DEFAULT 'baik',
  catatan_penggunaan TEXT NULL DEFAULT NULL,
  dicatat_oleh INT UNSIGNED NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penggunaan_peminjaman (peminjaman_id),
  KEY idx_penggunaan_dicatat_oleh (dicatat_oleh),
  CONSTRAINT fk_penggunaan_peminjaman
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_penggunaan_dicatat_oleh
    FOREIGN KEY (dicatat_oleh) REFERENCES user (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS log_aktivitas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL DEFAULT NULL,
  aksi VARCHAR(100) NOT NULL,
  target_tabel VARCHAR(50) NOT NULL,
  target_id INT UNSIGNED NULL DEFAULT NULL,
  keterangan TEXT NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_user (user_id),
  KEY idx_log_target (target_tabel, target_id),
  CONSTRAINT fk_log_user
    FOREIGN KEY (user_id) REFERENCES user (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Data awal contoh (password plain: Password123!)
INSERT INTO user (nama, email, password, role) VALUES
('Admin Lab', 'admin@kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Juanda Mahasiswa', 'juanda@mhs.kampus.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa')
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

INSERT INTO lab (kode_lab, nama_lab, kapasitas, status) VALUES
('LAB-01', 'Laboratorium Komputer 1', 40, 'tersedia'),
('LAB-02', 'Laboratorium Komputer 2', 35, 'tersedia')
ON DUPLICATE KEY UPDATE nama_lab = VALUES(nama_lab), kapasitas = VALUES(kapasitas), status = VALUES(status);