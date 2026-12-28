<?php
require_once __DIR__ . '/koneksi.php';

$judul_halaman = 'Video wisata - Taman Margasatwa Ragunan';
$menu_aktif = 'video';
require __DIR__ . '/includes/header.php';

$video = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM video ORDER BY id ASC LIMIT 1"));
?>
<section class="judul-halaman"><div class="bungkus"><h1>Video wisata</h1><p>Tonton video wisata Ragunan di YouTube.</p></div></section>
<main class="bungkus konten video-halaman">
  <a class="cuplikan" href="<?= e($video['url']) ?>" target="_blank" rel="noopener" aria-label="Tonton video di YouTube">
    <img src="<?= e($video['thumbnail']) ?>" alt="<?= e($video['alt_thumbnail']) ?>"><span class="play" aria-hidden="true"></span>
  </a>
  <div class="video-info">
    <h2><?= e($video['judul']) ?></h2>
    <p><?= e($video['deskripsi']) ?></p>
    <a class="tombol" href="<?= e($video['url']) ?>" target="_blank" rel="noopener">Buka di YouTube</a>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
