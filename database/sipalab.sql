CREATE DATABASE IF NOT EXISTS sipalab
	CHARACTER SET utf8mb4
	COLLATE utf8mb4_unicode_ci;

USE sipalab;

CREATE TABLE IF NOT EXISTS users (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	username VARCHAR(50) NOT NULL UNIQUE,
	password VARCHAR(255) NOT NULL,
	nama_lengkap VARCHAR(100) NOT NULL,
	role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kategori_alat (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	nama_kategori VARCHAR(50) NOT NULL UNIQUE,
	deskripsi TEXT NULL,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alat (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	kode_alat VARCHAR(30) NOT NULL UNIQUE,
	nama_alat VARCHAR(100) NOT NULL,
	kategori_id INT UNSIGNED NOT NULL,
	kondisi ENUM('baik', 'rusak ringan', 'rusak berat') NOT NULL DEFAULT 'baik',
	jumlah_stok INT UNSIGNED NOT NULL DEFAULT 0,
	gambar_alat VARCHAR(255) NULL,
	deskripsi TEXT NULL,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	CONSTRAINT fk_alat_kategori
		FOREIGN KEY (kategori_id) REFERENCES kategori_alat(id)
		ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS peminjam (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	nis_nip VARCHAR(20) NOT NULL UNIQUE,
	nama VARCHAR(100) NOT NULL,
	kelas_jabatan VARCHAR(50) NOT NULL,
	no_hp VARCHAR(15) NULL,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS peminjaman (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	peminjam_id INT UNSIGNED NOT NULL,
	user_id INT UNSIGNED NOT NULL,
	tanggal_pinjam DATE NOT NULL,
	tanggal_kembali_rencana DATE NOT NULL,
	tanggal_kembali_aktual DATE NULL,
	status ENUM('dipinjam', 'terlambat', 'dikembalikan') NOT NULL DEFAULT 'dipinjam',
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	CONSTRAINT fk_peminjaman_peminjam
		FOREIGN KEY (peminjam_id) REFERENCES peminjam(id)
		ON UPDATE CASCADE ON DELETE RESTRICT,
	CONSTRAINT fk_peminjaman_user
		FOREIGN KEY (user_id) REFERENCES users(id)
		ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_peminjaman (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	peminjaman_id INT UNSIGNED NOT NULL,
	alat_id INT UNSIGNED NOT NULL,
	jumlah INT UNSIGNED NOT NULL,
	kondisi_saat_kembali ENUM('baik', 'rusak ringan', 'rusak berat') NULL,
	UNIQUE KEY uq_detail_peminjaman_alat (peminjaman_id, alat_id),
	CONSTRAINT fk_detail_peminjaman
		FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id)
		ON UPDATE CASCADE ON DELETE CASCADE,
	CONSTRAINT fk_detail_alat
		FOREIGN KEY (alat_id) REFERENCES alat(id)
		ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;
