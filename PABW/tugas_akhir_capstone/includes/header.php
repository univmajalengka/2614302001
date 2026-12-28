<?php
// Variabel yang bisa diisi sebelum memanggil file ini:
// $judul_halaman (string) -> isi tag <title>
// $menu_aktif    (string) -> penanda menu aktif (beranda, paket, tiket, jadwal, petunjuk, galeri, video)
$judul_halaman = $judul_halaman ?? 'Taman Margasatwa Ragunan';
$menu_aktif    = $menu_aktif ?? '';

$menuItems = [
    ['kode' => 'beranda',  'href' => 'index.php',    'label' => 'Beranda'],
    ['kode' => 'paket',    'href' => 'paket.php',    'label' => 'Paket wisata'],
    ['kode' => 'tiket',    'href' => 'tiket.php',    'label' => 'Informasi tiket'],
    ['kode' => 'jadwal',   'href' => 'jadwal.php',   'label' => 'Jadwal'],
    ['kode' => 'makan',    'href' => 'jadwal.php#makan-satwa', 'label' => 'Makan satwa'],
    ['kode' => 'petunjuk', 'href' => 'petunjuk.php', 'label' => 'Petunjuk arah'],
    ['kode' => 'galeri',   'href' => 'galeri.php',   'label' => 'Galeri'],
    ['kode' => 'video',    'href' => 'video.php',    'label' => 'Video'],
    ['kode' => 'data_pesanan', 'href' => 'data_pemesanan.php', 'label' => 'Data pemesanan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul_halaman) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,800&family=Figtree:wght@400;600;700&display=swap">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="atas"><div class="bungkus atas-isi">
  <a class="merek" href="index.php"><span class="logo" aria-hidden="true">R</span><span><strong>Ragunan</strong><small>Taman Margasatwa</small></span></a>
  <nav class="menu" aria-label="Menu utama"><?php foreach ($menuItems as $item): ?><a href="<?= e($item['href']) ?>"<?= $menu_aktif === $item['kode'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a><?php endforeach; ?></nav>
  <a class="tombol kecil" href="pesan_tiket.php"<?= $menu_aktif === 'pesan' ? ' aria-current="page"' : '' ?>>Beli tiket masuk</a>
</div></header>
