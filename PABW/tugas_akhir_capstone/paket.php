<?php
require_once __DIR__ . '/koneksi.php';

$judul_halaman = 'Paket wisata - Taman Margasatwa Ragunan';
$menu_aktif = 'paket';
require __DIR__ . '/includes/header.php';

$daftarPaket = ambilPaket($koneksi, false);
?>
<section class="judul-halaman"><div class="bungkus"><h1>Paket wisata</h1><p><?= count($daftarPaket) ?> pilihan paket lengkap dengan foto, deskripsi, dan harga per orang.</p></div></section>
<main class="bungkus konten">
<?php foreach ($daftarPaket as $p): ?>
<article class="paket-baris">
  <img src="<?= e($p['gambar']) ?>" alt="<?= e($p['alt_gambar']) ?>">
  <div><h3><?= e($p['nama']) ?></h3><p><?= e($p['deskripsi']) ?></p><ul class="termasuk"><?php foreach ($p['fasilitas'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></div>
  <div class="harga"><small>Dewasa</small><strong><?= rupiah($p['harga_dewasa']) ?></strong><span>Anak <?= rupiah($p['harga_anak']) ?></span><em><?= $p['harga_dewasa_akhir_pekan'] !== null ? 'Akhir pekan: dewasa ' . rupiah($p['harga_dewasa_akhir_pekan']) . ', anak ' . rupiah($p['harga_anak_akhir_pekan']) : 'Harga sama setiap hari' ?></em><a class="tombol kecil garis" href="jadwal.php">Cek jadwal</a></div>
</article>
<?php endforeach; ?>
<div class="papan-3 ke-tiket"><a class="papan" href="tiket.php"><strong>Informasi tiket</strong><p>Harga tiket masuk, tiket Schmutzer, dan kalkulator biaya kunjungan.</p><em>Buka informasi tiket</em></a></div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
