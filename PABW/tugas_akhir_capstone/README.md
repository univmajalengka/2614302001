# Website Informasi dan Pemesanan Tiket Taman Margasatwa Ragunan

Website informatif, dinamis, dan responsif berbasis PHP dan MySQL yang dikembangkan untuk memenuhi Tugas Akhir Capstone mata kuliah Pengembangan Aplikasi Berbasis Web (PABW). Website ini mengenalkan Taman Margasatwa Ragunan, menampilkan informasi jadwal operasional, galeri, dan paket wisata, serta mengelola pemesanan tiket secara online dengan fitur CRUD (Create, Read, Update, Delete).

## Website

- [Lihat Website](http://ragunan-capstone.infinityfreeapp.com)

## Fitur Utama

### Halaman Informasi
- Beranda dengan informasi ringkas mengenai Taman Margasatwa Ragunan (`index.php`).
- Jadwal operasional dan petunjuk kunjungan wisata (`jadwal.php`).
- Galeri foto area, satwa, dan suasana wisata (`galeri.php`).
- Daftar paket tiket atau layanan kunjungan (`paket.php`).
- Navigasi responsif untuk desktop maupun mobile.

### Daftar Paket / Tiket
| Jenis Layanan | Keterangan | Estimasi Harga |
| :--- | :--- | :--- |
| Tiket Reguler | Akses masuk area Taman Margasatwa Ragunan | Sesuai ketentuan pengelola |
| Paket Kunjungan | Pilihan paket atau layanan tambahan (jika tersedia) | Disesuaikan pada halaman pemesanan |

### Sistem Pemesanan (CRUD)
- Pemilihan jenis tiket/paket dan tanggal kunjungan (`pesan_tiket.php`).
- Pengisian identitas pemesan dan kontak aktif.
- Validasi input sebelum disimpan ke database.
- Create: menyimpan data pemesanan baru ke database MySQL.
- Update: memperbarui data pemesanan yang sudah tersimpan (`edit_pemesanan.php`).

### Daftar Pesanan
- Read: menampilkan daftar pesanan tiket yang masuk (`data_pemesanan.php`).
- Detail tanggal, jumlah, total, dan keterangan pesanan.
- Tombol aksi untuk mengedit atau menghapus data pesanan.
- Delete: menghapus data pesanan yang sudah tidak diperlukan.

## Teknologi yang Digunakan
- HTML5 & CSS3
- JavaScript
- PHP
- MySQL / MariaDB
- InfinityFree
- Git & GitHub

## Struktur Direktori
```text
tugas_akhir_capstone/
├── assets/
├── DOKUMENTASI CAPSTONE.pdf
├── Link YouTube Dokumentasi Web.txt
├── README.md
├── data_pemesanan.php
├── edit_pemesanan.php
├── galeri.php
├── index.php
├── jadwal.php
├── koneksi.php
├── paket.php
└── pesan_tiket.php
