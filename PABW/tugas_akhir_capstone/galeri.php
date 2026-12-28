<?php
require_once __DIR__ . '/koneksi.php';

$judul_halaman = 'Galeri foto - Taman Margasatwa Ragunan';
$menu_aktif = 'galeri';
require __DIR__ . '/includes/header.php';

$daftarGaleri = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM galeri ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
?>
<section class="judul-halaman"><div class="bungkus"><h1>Galeri foto</h1><p>Foto-foto kegiatan wisata di Taman Margasatwa Ragunan. Klik foto untuk memperbesar.</p></div></section>
<main class="bungkus konten">
<div class="galeri">
<?php foreach ($daftarGaleri as $g): ?>
<figure><a href="<?= e($g['gambar']) ?>" data-cap="<?= e($g['judul']) ?>"><img src="<?= e($g['gambar']) ?>" alt="<?= e($g['judul']) ?>"></a><figcaption><?= e($g['judul']) ?></figcaption></figure>
<?php endforeach; ?>
</div>
</main>
<div class="lightbox" id="lightbox" hidden><button type="button" class="tutup" aria-label="Tutup">&times;</button><img src="" alt=""><p></p></div>
<script>
  const lb = document.getElementById("lightbox");
  document.querySelectorAll(".galeri a").forEach(a => a.addEventListener("click", e => {
    e.preventDefault();
    lb.querySelector("img").src = a.href;
    lb.querySelector("img").alt = a.dataset.cap;
    lb.querySelector("p").textContent = a.dataset.cap;
    lb.hidden = false;
  }));
  lb.addEventListener("click", () => lb.hidden = true);
  document.addEventListener("keydown", e => { if (e.key === "Escape") lb.hidden = true; });
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
