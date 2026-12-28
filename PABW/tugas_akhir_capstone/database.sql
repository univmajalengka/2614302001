-- =====================================================================
-- DATABASE WEBSITE TAMAN MARGASATWA RAGUNAN
-- Nama database : ragunan
-- Cara import manual di phpMyAdmin:
--   1. Buka http://localhost/phpmyadmin
--   2. Klik tab "Import" (Impor) di bagian atas
--   3. Pilih file database.sql ini, lalu klik "Go" (Kirim)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS ragunan CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE ragunan;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pemesanan;
DROP TABLE IF EXISTS parkir;
DROP TABLE IF EXISTS fasilitas_paket;
DROP TABLE IF EXISTS paket_wisata;
DROP TABLE IF EXISTS tiket;
DROP TABLE IF EXISTS jadwal_operasional;
DROP TABLE IF EXISTS jadwal_area;
DROP TABLE IF EXISTS jadwal_libur;
DROP TABLE IF EXISTS jadwal_makan;
DROP TABLE IF EXISTS galeri;
DROP TABLE IF EXISTS transport;
DROP TABLE IF EXISTS sewa_alat;
DROP TABLE IF EXISTS video;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. TABEL PAKET WISATA
-- ---------------------------------------------------------------------
CREATE TABLE paket_wisata (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(50) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT NOT NULL,
  gambar VARCHAR(150) NOT NULL,
  alt_gambar VARCHAR(150) NOT NULL,
  harga_dewasa INT NOT NULL,
  harga_anak INT NOT NULL,
  harga_dewasa_akhir_pekan INT DEFAULT NULL,
  harga_anak_akhir_pekan INT DEFAULT NULL,
  tampil_di_beranda TINYINT(1) NOT NULL DEFAULT 0,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE fasilitas_paket (
  id INT AUTO_INCREMENT PRIMARY KEY,
  paket_id INT NOT NULL,
  fasilitas VARCHAR(150) NOT NULL,
  urutan INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_fasilitas_paket FOREIGN KEY (paket_id)
    REFERENCES paket_wisata (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO paket_wisata
  (id, kode, nama, deskripsi, gambar, alt_gambar, harga_dewasa, harga_anak, harga_dewasa_akhir_pekan, harga_anak_akhir_pekan, tampil_di_beranda, urutan) VALUES
  (1, 'jelajah-primata', 'Paket jelajah primata', 'Bertemu gorila, orangutan, siamang, owa, dan monyet di Pusat Primata Schmutzer yang berkonsep open zoo. Cocok untuk keluarga dan rombongan sekolah.', 'assets/gambar/orangutan.jpg', 'Orangutan di Pusat Primata Schmutzer', 10000, 9000, 11500, 10500, 1, 1),
  (2, 'keliling-kebun-satwa', 'Paket keliling kebun satwa', 'Berjalan santai di bawah pohon rindang untuk melihat jerapah, beruang madu, dan satwa lainnya sambil mengikuti papan petunjuk arah.', 'assets/gambar/jerapah.jpg', 'Jerapah di kandangnya', 4000, 3000, NULL, NULL, 1, 2),
  (3, 'keluarga-anak', 'Paket keluarga dengan anak', 'Tiket masuk kawasan ditambah Taman Satwa Anak, tempat anak-anak mengenal satwa dari dekat dan bermain.', 'assets/gambar/beruang.jpg', 'Beruang madu', 6500, 5500, NULL, NULL, 1, 3),
  (4, 'olahraga-pagi', 'Paket olahraga pagi', 'Lari pagi atau jalan santai di jogging track tepi danau yang bisa dipakai mulai pukul 06.00, tanpa tarif tambahan selain tiket masuk.', 'assets/gambar/petunjuk.jpg', 'Papan petunjuk arah di dalam kebun', 4000, 3000, NULL, NULL, 0, 4);

INSERT INTO fasilitas_paket (paket_id, fasilitas, urutan) VALUES
  (1, 'Tiket masuk kawasan', 1),
  (1, 'Tiket Pusat Primata Schmutzer (buka 09.00 - 16.00)', 2),
  (2, 'Tiket masuk kawasan', 1),
  (2, 'Bebas berkeliling area kebun satwa', 2),
  (3, 'Tiket masuk kawasan', 1),
  (3, 'Tiket Taman Satwa Anak', 2),
  (4, 'Tiket masuk kawasan', 1),
  (4, 'Jogging track mulai 06.00 WIB', 2);

-- ---------------------------------------------------------------------
-- 2. TABEL HARGA TIKET
-- ---------------------------------------------------------------------
CREATE TABLE tiket (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(50) NOT NULL UNIQUE,
  nama_tiket VARCHAR(150) NOT NULL,
  harga INT NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO tiket (kode, nama_tiket, harga, urutan) VALUES
  ('masuk_dewasa', 'Tiket masuk kawasan - dewasa', 4000, 1),
  ('masuk_anak', 'Tiket masuk kawasan - anak-anak', 3000, 2),
  ('schmutzer_weekday', 'Pusat Primata Schmutzer - Selasa sampai Jumat (usia 3 tahun ke atas)', 6000, 3),
  ('schmutzer_weekend', 'Pusat Primata Schmutzer - Sabtu, Minggu, hari libur nasional (usia 3 tahun ke atas)', 7500, 4),
  ('satwa_anak', 'Taman Satwa Anak', 2500, 5);

-- Tarif parkir resmi sesuai situs resmi ragunanzoo.jakarta.go.id/ticket/
CREATE TABLE parkir (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE,
  nama_parkir VARCHAR(120) NOT NULL,
  tarif INT NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO parkir (kode, nama_parkir, tarif, urutan) VALUES
  ('tanpa', 'Tanpa parkir / naik transportasi umum', 0, 0),
  ('sepeda', 'Parkir sepeda (per hari)', 1000, 1),
  ('motor', 'Parkir sepeda motor (per hari)', 3000, 2),
  ('mobil', 'Parkir mobil sedan / minibus / pickup kecil (per hari)', 6000, 3),
  ('bus_kecil', 'Parkir bus kecil / truk kecil / pickup besar (per hari)', 12500, 4),
  ('bus_besar', 'Parkir bus besar / truk besar / mobil boks besar (per hari)', 15000, 5);

-- ---------------------------------------------------------------------
-- 3. TABEL JADWAL OPERASIONAL, AREA, LIBUR, DAN MAKAN SATWA
--    hari_angka mengikuti JavaScript Date.getDay(): 0=Minggu, 1=Senin, dst.
-- ---------------------------------------------------------------------
CREATE TABLE jadwal_operasional (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hari_angka TINYINT NOT NULL UNIQUE,
  nama_hari VARCHAR(20) NOT NULL,
  is_buka TINYINT(1) NOT NULL DEFAULT 1,
  jam_buka TIME DEFAULT NULL,
  jam_tutup TIME DEFAULT NULL,
  keterangan VARCHAR(150) NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO jadwal_operasional (hari_angka, nama_hari, is_buka, jam_buka, jam_tutup, keterangan, urutan) VALUES
  (1, 'Senin', 0, NULL, NULL, 'Hari libur satwa', 1),
  (2, 'Selasa', 1, '07:00:00', '16:00:00', 'Hari biasa', 2),
  (3, 'Rabu', 1, '07:00:00', '16:00:00', 'Hari biasa', 3),
  (4, 'Kamis', 1, '07:00:00', '16:00:00', 'Hari biasa', 4),
  (5, 'Jumat', 1, '07:00:00', '16:00:00', 'Hari biasa', 5),
  (6, 'Sabtu', 1, '07:00:00', '16:00:00', 'Akhir pekan, biasanya lebih ramai', 6),
  (0, 'Minggu', 1, '07:00:00', '16:00:00', 'Akhir pekan, biasanya lebih ramai', 7);

CREATE TABLE jadwal_area (
  id INT AUTO_INCREMENT PRIMARY KEY,
  area VARCHAR(100) NOT NULL,
  jam VARCHAR(50) NOT NULL,
  keterangan VARCHAR(200) NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO jadwal_area (area, jam, keterangan, urutan) VALUES
  ('Kawasan Ragunan', '07.00 - 16.00 WIB', 'Selasa sampai Minggu', 1),
  ('Pusat Primata Schmutzer', '09.00 - 16.00 WIB', 'Sesuai papan informasi di lokasi; tiket terpisah', 2),
  ('Jogging track', 'mulai 06.00 WIB', 'Untuk olahraga, tanpa tarif tambahan selain tiket masuk', 3),
  ('Olahraga malam', '17.00 - 22.00 WIB', 'Selasa sampai Jumat, hanya untuk lari, jalan santai, dan bersepeda', 4);

CREATE TABLE jadwal_libur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  periode VARCHAR(150) NOT NULL,
  jam_buka VARCHAR(50) NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO jadwal_libur (periode, jam_buka, keterangan, urutan) VALUES
  ('Libur Lebaran 2026 (22-29 Maret)', '06.00 - 16.00 WIB', 'Tutup di hari pertama Lebaran (21 Maret); hari Senin tetap buka', 1),
  ('Libur Idul Adha 2026 (27-28 Mei)', '10.00 - 16.00 WIB', 'Tetap buka selama libur', 2),
  ('Libur Natal dan Tahun Baru (25 Des 2025 - 4 Jan 2026)', '06.00 - 16.30 WIB', 'Buka lebih awal dan tutup lebih lambat dari biasanya', 3);

CREATE TABLE jadwal_makan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jam TIME NOT NULL,
  satwa VARCHAR(150) NOT NULL,
  keterangan VARCHAR(255) NOT NULL DEFAULT '',
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO jadwal_makan (jam, satwa, keterangan, urutan) VALUES
  ('10:00:00', 'Orangutan (lokasi tengah)', 'Saat libur panjang juga gajah Sumatera dan simpanse', 1),
  ('10:30:00', 'Gorila, pelikan, orangutan (lokasi tengah)', 'Gorila ada di Pusat Primata Schmutzer', 2),
  ('11:00:00', 'Gajah Sumatera, reptil di terarium', 'Dilanjutkan keeper talk. Jerapah juga tercatat 11.00 pada jadwal Mei 2026', 3),
  ('11:30:00', 'Orangutan (lokasi utara)', 'Jadwal papan hari Minggu', 4),
  ('13:00:00', 'Jerapah', 'Jadwal papan hari Minggu dan libur', 5),
  ('13:30:00', 'Burung di aviary dan burung paruh bengkok', '', 6),
  ('14:00:00', 'Harimau Sumatera, siamang, komodo, buaya', 'Komodo kadang diundur 14.30 pada tanggal khusus', 7);

-- ---------------------------------------------------------------------
-- 4. TABEL GALERI FOTO
-- ---------------------------------------------------------------------
CREATE TABLE galeri (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  caption_beranda VARCHAR(150) NOT NULL,
  gambar VARCHAR(150) NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO galeri (judul, caption_beranda, gambar, urutan) VALUES
  ('Pintu masuk Ragunan', 'Antre masuk di pintu gerbang', 'assets/gambar/gerbang.jpg', 1),
  ('Berfoto di depan kandang jerapah', 'Berfoto di depan kandang jerapah', 'assets/gambar/aku.jpg', 2),
  ('Orangutan bermain di menara', 'Melihat orangutan bermain di menara', 'assets/gambar/orangutan.jpg', 3),
  ('Jerapah di Ragunan', 'Memberi semangat si jerapah', 'assets/gambar/jerapah.jpg', 4),
  ('Beruang madu', 'Mengamati beruang madu', 'assets/gambar/beruang.jpg', 5),
  ('Papan Pusat Primata Schmutzer', 'Menuju Pusat Primata Schmutzer', 'assets/gambar/primata.jpg', 6),
  ('Papan petunjuk arah di dalam kebun', 'Mengikuti papan petunjuk arah', 'assets/gambar/petunjuk.jpg', 7);

-- ---------------------------------------------------------------------
-- 5. TABEL TRANSPORT DAN SEWA ALAT (HALAMAN PETUNJUK ARAH)
-- ---------------------------------------------------------------------
CREATE TABLE transport (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO transport (nama, deskripsi, urutan) VALUES
  ('Transjakarta', 'Bus berhenti di Halte Ragunan, tepat di depan pintu masuk. Rute yang menuju ke sini: Koridor 6, 6A (via Kuningan), 6B (via Semanggi), 6N (via Blok M dan Kemang), 4H dari Pulogadung, dan 13D dari Ciledug.', 1),
  ('MRT', 'Turun di Stasiun Fatmawati, lalu lanjut naik ojek online atau angkutan umum ke Ragunan.', 2),
  ('KRL', 'Turun di Stasiun Tanjung Barat, lalu lanjut naik ojek online ke Ragunan.', 3),
  ('Mikrotrans JakLingko', 'JAK45 dari Lebak Bulus ke Ragunan, atau JAK47 dari Pasar Minggu ke Ciganjur lewat Ragunan.', 4);

CREATE TABLE sewa_alat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alat VARCHAR(100) NOT NULL,
  tarif VARCHAR(100) NOT NULL,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO sewa_alat (alat, tarif, urutan) VALUES
  ('Scooter', 'Rp25.000 per jam', 1),
  ('Stroller', 'Rp35.000 - Rp60.000 per jam', 2);

-- ---------------------------------------------------------------------
-- 6. TABEL VIDEO
-- ---------------------------------------------------------------------
CREATE TABLE video (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  judul_beranda VARCHAR(150) NOT NULL,
  deskripsi TEXT NOT NULL,
  deskripsi_beranda TEXT NOT NULL,
  url VARCHAR(255) NOT NULL,
  thumbnail VARCHAR(150) NOT NULL,
  alt_thumbnail VARCHAR(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO video (id, judul, judul_beranda, deskripsi, deskripsi_beranda, url, thumbnail, alt_thumbnail) VALUES
  (1, 'Video wisata Ragunan di YouTube', 'Lihat suasana kunjungan sebelum berangkat',
   'Tonton suasana Taman Margasatwa Ragunan, dari pintu masuk sampai bertemu satwa, sebelum datang langsung. Video dibuka di YouTube pada tab baru.',
   'Video aktivitas wisata di Ragunan, dari pintu masuk sampai bertemu satwa. Tombol di bawah membuka YouTube di tab baru.',
   'https://www.youtube.com/results?search_query=Taman+Margasatwa+Ragunan',
   'assets/gambar/orangutan.jpg', 'Orangutan di Ragunan, klik untuk menonton video di YouTube');

-- ---------------------------------------------------------------------
-- 7. TABEL PEMESANAN TIKET (DATA DARI FORMULIR WEBSITE)
-- ---------------------------------------------------------------------
CREATE TABLE pemesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_pemesanan VARCHAR(30) NOT NULL UNIQUE,
  nama_pemesan VARCHAR(100) NOT NULL,
  no_hp VARCHAR(25) NOT NULL,
  tanggal_kunjungan DATE NOT NULL,
  jumlah_dewasa INT NOT NULL DEFAULT 0,
  jumlah_anak INT NOT NULL DEFAULT 0,
  tiket_schmutzer TINYINT(1) NOT NULL DEFAULT 0,
  tiket_satwa_anak TINYINT(1) NOT NULL DEFAULT 0,
  hari_kategori VARCHAR(20) NOT NULL DEFAULT 'weekday',
  jenis_parkir VARCHAR(120) NOT NULL DEFAULT 'Tanpa parkir / naik transportasi umum',
  biaya_parkir INT NOT NULL DEFAULT 0,
  total_harga INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
