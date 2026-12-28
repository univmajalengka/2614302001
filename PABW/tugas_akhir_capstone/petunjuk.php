<?php
require_once __DIR__ . '/koneksi.php';

$judul_halaman = 'Petunjuk arah - Taman Margasatwa Ragunan';
$menu_aktif = 'petunjuk';
require __DIR__ . '/includes/header.php';

$daftarTransport = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM transport ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$daftarSewa      = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM sewa_alat ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
?>
<section class="judul-halaman"><div class="bungkus"><h1>Petunjuk arah</h1><p>Cara menuju Ragunan dan petunjuk arah di dalam kebun.</p></div></section>
<main class="bungkus konten">
<h2 class="judul-bagian">Alamat dan peta</h2>
<div class="alamat"><p><strong>Taman Margasatwa Ragunan</strong><br>Jl. Harsono RM No. 1, Ragunan, Pasar Minggu, Jakarta Selatan</p>
<a class="tombol" href="https://www.google.com/maps/search/?api=1&query=Taman+Margasatwa+Ragunan" target="_blank" rel="noopener">Buka di Google Maps</a></div>

<h2 class="judul-bagian">Menuju Ragunan</h2>
<div class="papan-3 kotak-4">
  <?php foreach ($daftarTransport as $t): ?>
  <div class="kotak"><strong><?= e($t['nama']) ?></strong><p><?= e($t['deskripsi']) ?></p></div>
  <?php endforeach; ?>
</div>
<p class="catatan">Kalau membawa kendaraan pribadi atau rombongan, ada tarif parkir sesuai jenis kendaraan. Di dekat Pintu Utara tersedia parkir motor.</p>

<h2 class="judul-bagian">Petunjuk arah di dalam kebun</h2>
<div class="petunjuk-grid">
  <figure><img src="assets/gambar/petunjuk.jpg" alt="Papan petunjuk arah di dalam kebun"><figcaption>Papan petunjuk hijau di dalam kebun</figcaption></figure>
  <div>
    <p>Ikuti papan hijau berpiktogram di persimpangan jalan. Satu papan di dekat Pintu Utara menunjukkan titik-titik berikut.</p>
    <div class="titik">
      <div><h3>Satwa</h3><ul><li>Burung pelikan</li><li>Jerapah</li><li>Gajah Sumatera</li><li>Buaya</li><li>Onta</li><li>Akuarium</li></ul></div>
      <div><h3>Fasilitas</h3><ul><li>Pusat Informasi</li><li>Taman Satwa Anak</li><li>Masjid</li><li>Pos satpam</li><li>Parkir motor utara</li></ul></div>
      <div><h3>Keliling kebun</h3><ul><li>Rental sepeda utara</li><li>Kereta keliling</li><li>Halte busway</li></ul></div>
    </div>
  </div>
</div>

<h2 class="judul-bagian" id="sewa">Sewa alat di area utara</h2>
<div class="geser"><table class="tabel"><thead><tr><th>Alat</th><th>Tarif</th></tr></thead><tbody>
  <?php foreach ($daftarSewa as $s): ?>
  <tr><td><?= e($s['alat']) ?></td><td><?= e($s['tarif']) ?></td></tr>
  <?php endforeach; ?>
</tbody></table></div>
<p class="catatan">Tarif mengacu pada pemberitaan Desember 2025 dan bisa berubah.</p>

<h2 class="judul-bagian">Tips berjalan di kebun</h2>
<ul class="tips">
  <li>Kawasan Ragunan luas, jadi pakai alas kaki nyaman dan bawa air minum.</li>
  <li>Kalau mengajak anak kecil atau lansia, pertimbangkan kereta keliling atau sewa sepeda.</li>
  <li>Tanyakan arah dan jadwal atraksi di Pusat Informasi.</li>
</ul>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
