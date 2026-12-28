<?php
require_once __DIR__ . '/koneksi.php';

$judul_halaman = 'Taman Margasatwa Ragunan';
$menu_aktif = 'beranda';
require __DIR__ . '/includes/header.php';

// Jadwal hari ini dari database untuk chip status buka/tutup
$hariIniAngka = (int) date('w');
$stmtHariIni = mysqli_prepare($koneksi, "SELECT * FROM jadwal_operasional WHERE hari_angka = ? LIMIT 1");
mysqli_stmt_bind_param($stmtHariIni, "i", $hariIniAngka);
mysqli_stmt_execute($stmtHariIni);
$jadwalHariIni = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtHariIni));
mysqli_stmt_close($stmtHariIni);

$isBukaHariIni = ($jadwalHariIni && $jadwalHariIni['is_buka']) ? 'true' : 'false';
$bukaMenit  = $jadwalHariIni && $jadwalHariIni['jam_buka']  ? ((int) substr($jadwalHariIni['jam_buka'], 0, 2) * 60 + (int) substr($jadwalHariIni['jam_buka'], 3, 2)) : 420;
$tutupMenit = $jadwalHariIni && $jadwalHariIni['jam_tutup'] ? ((int) substr($jadwalHariIni['jam_tutup'], 0, 2) * 60 + (int) substr($jadwalHariIni['jam_tutup'], 3, 2)) : 960;
$tutupJamLabel = $jadwalHariIni && $jadwalHariIni['jam_tutup'] ? date('H.i', strtotime($jadwalHariIni['jam_tutup'])) : '16.00';
$bukaJamLabel  = $jadwalHariIni && $jadwalHariIni['jam_buka']  ? date('H.i', strtotime($jadwalHariIni['jam_buka']))  : '07.00';

// Data dari tabel galeri, paket_wisata, dan video
$daftarGaleri = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM galeri ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$daftarPaket  = ambilPaket($koneksi, true);
$video        = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM video ORDER BY id ASC LIMIT 1"));
?>
<section class="hero"><div class="bungkus hero-isi">
  <div class="hero-teks">
    <p class="chip" id="chip">Memeriksa jadwal...</p>
    <h1>Berjumpa orangutan, jerapah, dan ribuan satwa lain di tengah kota</h1>
    <p class="lead">Taman Margasatwa Ragunan di Jakarta Selatan buka Selasa sampai Minggu. Tiket masuk dewasa Rp4.000 dan anak Rp3.000, jadi liburan keluarga tetap hemat.</p>
    <div class="aksi">
      <a class="tombol" href="pesan_tiket.php">Beli tiket masuk</a>
      <a class="tombol garis" href="paket.php">Lihat paket wisata</a>
      <a class="tombol garis" href="<?= e($video['url']) ?>" target="_blank" rel="noopener">Tonton di YouTube</a>
    </div>
  </div>
  <div class="trio">
    <figure class="a"><img src="assets/gambar/orangutan.jpg" alt="Orangutan bergelantungan"><figcaption>Orangutan</figcaption></figure>
    <figure class="b"><img src="assets/gambar/jerapah.jpg" alt="Jerapah"><figcaption>Jerapah</figcaption></figure>
    <figure class="c"><img src="assets/gambar/beruang.jpg" alt="Beruang madu"><figcaption>Beruang madu</figcaption></figure>
  </div>
</div></section>
<main>
<section class="bagian"><div class="bungkus">
  <div class="kepala"><h2>Kegiatan seru selama berkunjung</h2><a href="galeri.php">Buka galeri foto</a></div>
  <div class="strip" tabindex="0" aria-label="Foto kegiatan wisata, geser ke samping"><?php foreach ($daftarGaleri as $g): ?><figure><img src="<?= e($g['gambar']) ?>" alt="<?= e($g['caption_beranda']) ?>"><figcaption><?= e($g['caption_beranda']) ?></figcaption></figure><?php endforeach; ?></div>
</div></section>

<section class="bagian"><div class="bungkus">
  <div class="kepala"><h2>Paket wisata pilihan</h2><a href="paket.php">Semua paket dan harga</a></div>
  <?php foreach ($daftarPaket as $p): ?>
  <article class="paket-baris">
  <img src="<?= e($p['gambar']) ?>" alt="<?= e($p['alt_gambar']) ?>">
  <div><h3><?= e($p['nama']) ?></h3><p><?= e($p['deskripsi']) ?></p><ul class="termasuk"><?php foreach ($p['fasilitas'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></div>
  <div class="harga"><small>Dewasa</small><strong><?= rupiah($p['harga_dewasa']) ?></strong><span>Anak <?= rupiah($p['harga_anak']) ?></span><em><?= $p['harga_dewasa_akhir_pekan'] !== null ? 'Akhir pekan: dewasa ' . rupiah($p['harga_dewasa_akhir_pekan']) . ', anak ' . rupiah($p['harga_anak_akhir_pekan']) : 'Harga sama setiap hari' ?></em><a class="tombol kecil garis" href="jadwal.php">Cek jadwal</a></div>
</article>
  <?php endforeach; ?>
</div></section>

<section class="video-band"><div class="bungkus video-isi">
  <a class="cuplikan" href="<?= e($video['url']) ?>" target="_blank" rel="noopener" aria-label="Tonton video di YouTube">
    <img src="<?= e($video['thumbnail']) ?>" alt="<?= e($video['alt_thumbnail']) ?>"><span class="play" aria-hidden="true"></span>
  </a>
  <div><h2><?= e($video['judul_beranda']) ?></h2>
  <p><?= e($video['deskripsi_beranda']) ?></p>
  <div class="aksi"><a class="tombol" href="<?= e($video['url']) ?>" target="_blank" rel="noopener">Buka di YouTube</a></div></div>
</div></section>

<section class="bagian"><div class="bungkus">
  <div class="kepala"><h2>Rencanakan kunjunganmu</h2></div>
  <div class="papan-3">
    <a class="papan" href="jadwal.php"><strong>Jam buka</strong><p>Selasa sampai Minggu<br>07.00 - 16.00 WIB</p><p>Senin tutup, libur satwa</p><em>Jadwal lengkap</em></a>
    <a class="papan" href="tiket.php"><strong>Informasi tiket</strong><p>Dewasa Rp4.000<br>Anak Rp3.000</p><p>Schmutzer mulai Rp6.000</p><em>Harga dan cara beli</em></a>
    <a class="papan" href="jadwal.php#makan-satwa"><strong>Jadwal makan satwa</strong><p>Gorila 10.30, gajah 11.00, harimau 14.00</p><p>Jadwal Minggu dan hari libur</p><em>Lihat semua jam</em></a>
    <a class="papan" href="petunjuk.php"><strong>Petunjuk arah</strong><p>Naik Transjakarta, MRT, atau KRL, lalu ikuti papan hijau di dalam kebun</p><em>Lihat rute dan peta</em></a>
  </div>
</div></section>
</main>
<script>
  const j = new Date(new Date().toLocaleString("en-US", { timeZone: "Asia/Jakarta" }));
  const m = j.getHours() * 60 + j.getMinutes();
  const isBukaHariIni = <?= $isBukaHariIni ?>;
  const buka = <?= (int) $bukaMenit ?>, tutup = <?= (int) $tutupMenit ?>;
  const chip = document.getElementById("chip");
  if (!isBukaHariIni) { chip.textContent = "Hari ini tutup (libur satwa)"; chip.classList.add("tutup"); }
  else if (m >= buka && m < tutup) { chip.textContent = "Buka sekarang sampai <?= e($tutupJamLabel) ?> WIB"; chip.classList.add("buka"); }
  else { chip.textContent = "Sedang tutup, buka pukul <?= e($bukaJamLabel) ?> WIB"; chip.classList.add("tutup"); }
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
