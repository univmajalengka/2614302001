<?php
// =====================================================================
// KONEKSI DATABASE MYSQL (phpMyAdmin)
// Sesuaikan $user, $pass, dan $port jika pengaturan MySQL Anda berbeda.
// Pengaturan bawaan di bawah cocok untuk XAMPP maupun Laragon standar.
// =====================================================================

$host = "127.0.0.1"; // alamat server database (bisa juga "localhost")
$user = "root";      // username MySQL
$pass = "123";          // password MySQL (kosong untuk bawaan XAMPP/Laragon)
$db   = "ragunan";   // nama database yang dibuat dari database.sql
$port = 3306;        // port MySQL (ubah ke 3307 jika MySQL Anda memakai port 3307)

date_default_timezone_set("Asia/Jakarta");

$namaDatabase = (defined('KONEKSI_TANPA_DB') && KONEKSI_TANPA_DB) ? null : $db;

try {
    $koneksi = mysqli_connect($host, $user, $pass, $namaDatabase, $port);
} catch (mysqli_sql_exception $e) {
    $koneksi = false;
    $pesanErrorKoneksi = $e->getMessage();
}

if (!$koneksi) {
    $detail = isset($pesanErrorKoneksi) ? $pesanErrorKoneksi : mysqli_connect_error();
    die(
        "<div style='font-family:sans-serif;max-width:680px;margin:60px auto;padding:24px;border:1px solid #f0b3a8;border-radius:12px;background:#fde7e2;color:#8e2a1c'>"
        . "<h2 style='margin-top:0'>Koneksi ke database gagal</h2>"
        . "<p>" . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . "</p>"
        . "<p><strong>Solusi:</strong></p>"
        . "<ol>"
        . "<li>Pastikan service MySQL/MariaDB sudah berjalan (Start di XAMPP Control Panel atau Laragon).</li>"
        . "<li>Jalankan <a href='setup_database.php'><code>setup_database.php</code></a> untuk membuat database & tabel otomatis, ATAU buka <a href='http://localhost/phpmyadmin'>phpMyAdmin</a> lalu import file <code>database.sql</code>.</li>"
        . "<li>Cek username, password, dan port di file <code>koneksi.php</code>.</li>"
        . "</ol></div>"
    );
}

mysqli_set_charset($koneksi, "utf8mb4");

// Fungsi bantu: mengamankan teks sebelum ditampilkan di HTML
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Fungsi bantu: format angka ke Rupiah, contoh 4000 -> Rp4.000
function rupiah($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

// Fungsi bantu: ambil daftar paket wisata beserta fasilitasnya dari database
function ambilPaket($koneksi, $hanyaBeranda = false)
{
    $sql = "SELECT * FROM paket_wisata";
    if ($hanyaBeranda) {
        $sql .= " WHERE tampil_di_beranda = 1";
    }
    $sql .= " ORDER BY urutan ASC, id ASC";

    $hasil = mysqli_query($koneksi, $sql);
    $daftarPaket = [];

    if ($hasil) {
        $stmtFasilitas = mysqli_prepare($koneksi, "SELECT fasilitas FROM fasilitas_paket WHERE paket_id = ? ORDER BY urutan ASC, id ASC");
        while ($paket = mysqli_fetch_assoc($hasil)) {
            $paketId = (int) $paket['id'];
            mysqli_stmt_bind_param($stmtFasilitas, "i", $paketId);
            mysqli_stmt_execute($stmtFasilitas);
            $hasilFasilitas = mysqli_stmt_get_result($stmtFasilitas);

            $paket['fasilitas'] = [];
            while ($f = mysqli_fetch_assoc($hasilFasilitas)) {
                $paket['fasilitas'][] = $f['fasilitas'];
            }
            $daftarPaket[] = $paket;
        }
        mysqli_stmt_close($stmtFasilitas);
    }

    return $daftarPaket;
}
