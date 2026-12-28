<?php
require_once __DIR__ . '/koneksi.php';

$barisTiket = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM tiket ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$hargaMap = [];
foreach ($barisTiket as $t) {
    $hargaMap[$t['kode']] = (int) $t['harga'];
}

$judul_halaman = 'Informasi tiket - Taman Margasatwa Ragunan';
$menu_aktif = 'tiket';
require __DIR__ . '/includes/header.php';
?>
<section class="judul-halaman"><div class="bungkus"><h1>Informasi tiket</h1><p>Harga tiket masuk, tiket wahana, kalkulator biaya, dan cara membelinya.</p></div></section>
<main class="bungkus konten">
<h2 class="judul-bagian" id="tiket">Harga tiket</h2>
      <div class="geser">
        <table class="tabel">
          <thead><tr><th>Jenis tiket</th><th>Harga per orang</th></tr></thead>
          <tbody>
            <?php foreach ($barisTiket as $t): ?>
            <tr><td><?= e($t['nama_tiket']) ?></td><td><?= rupiah($t['harga']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="catatan">Harga sesuai situs resmi Taman Margasatwa Ragunan (<a href="https://ragunanzoo.jakarta.go.id/ticket/" target="_blank" rel="noopener">ragunanzoo.jakarta.go.id/ticket/</a>). Tiket Pusat Primata Schmutzer berlaku untuk usia 3 tahun ke atas.</p>
      <div class="aksi"><a class="tombol" href="pesan_tiket.php">Beli tiket masuk</a></div>

      <h2 class="judul-bagian">Hitung Perkiraan Biaya</h2>
      <div class="hitung">
        <label>Jumlah dewasa <input type="number" id="dewasa" min="0" value="2"></label>
        <label>Jumlah anak <input type="number" id="anak" min="0" value="1"></label>
        <label>Hari kunjungan <select id="hari"><option value="weekday">Selasa - Jumat</option><option value="weekend">Sabtu, Minggu, libur nasional</option></select></label>
        <label class="cek"><input type="checkbox" id="schmutzer"> Pusat Primata Schmutzer</label>
        <label class="cek"><input type="checkbox" id="satwaanak"> Taman Satwa Anak</label>
        <p class="total">Perkiraan total: <strong id="total">Rp0</strong></p>
        <div style="flex-basis:100%"><a class="tombol" id="tombol-lanjut-pesan" href="pesan_tiket.php">Beli tiket dengan pilihan ini</a></div>
      </div>

    <script>
      const HARGA = <?= json_encode($hargaMap) ?>;
      const ids = ["dewasa", "anak", "hari", "schmutzer", "satwaanak"];
      function hitung() {
        const d = Math.max(0, parseInt(document.getElementById("dewasa").value, 10) || 0);
        const a = Math.max(0, parseInt(document.getElementById("anak").value, 10) || 0);
        const kat = document.getElementById("hari").value === "weekend" ? "weekend" : "weekday";
        const schm = document.getElementById("schmutzer").checked;
        const anakWahana = document.getElementById("satwaanak").checked;
        const hargaSchmutzer = kat === "weekend" ? HARGA.schmutzer_weekend : HARGA.schmutzer_weekday;

        let total = d * HARGA.masuk_dewasa + a * HARGA.masuk_anak;
        if (schm) total += (d + a) * hargaSchmutzer;
        if (anakWahana) total += (d + a) * HARGA.satwa_anak;
        document.getElementById("total").textContent = "Rp" + total.toLocaleString("id-ID");

        // Teruskan pilihan kalkulator ke formulir pesan_tiket.php
        const params = new URLSearchParams({
          dewasa: d,
          anak: a,
          schmutzer: schm ? 1 : 0,
          satwa_anak: anakWahana ? 1 : 0
        });
        document.getElementById("tombol-lanjut-pesan").href = "pesan_tiket.php?" + params.toString();
      }
      ids.forEach(i => document.getElementById(i).addEventListener("input", hitung));
      hitung();
    </script>

<h2 class="judul-bagian">Cara membeli tiket</h2>
<div class="papan-3 kotak-4">
  <div class="kotak"><strong>Online di website ini</strong><p>Pesan tiket langsung lewat formulir di website ini. Pilih tanggal dan jumlah tiket, lalu simpan kode pemesanannya.</p><a class="tombol kecil" href="pesan_tiket.php">Isi formulir tiket</a></div>
  <div class="kotak"><strong>Mesin Razootix</strong><p>Mesin tiket otomatis di setiap pintu masuk dan wahana seperti Pusat Primata Schmutzer dan Taman Satwa Anak. Pilih jumlah tiket masuk dan wahana yang diinginkan.</p></div>
  <div class="kotak"><strong>Loket</strong><p>Beli langsung di loket dekat pintu masuk kawasan Ragunan.</p></div>
  <div class="kotak"><strong>Kartu JakCard</strong><p>Kartu JakCard Bank DKI dibeli dan diisi saldo di loket. Satu kartu bisa dipakai lebih dari satu orang.</p></div>
</div>
<h2 class="judul-bagian">Yang perlu diketahui</h2>
<ul class="tips">
  <li>Tiket Pusat Primata Schmutzer dan Taman Satwa Anak dibeli terpisah dari tiket masuk kawasan.</li>
  <li>Harga Schmutzer berbeda menurut hari: Selasa sampai Jumat (Rp6.000) dan akhir pekan atau libur nasional (Rp7.500) untuk usia 3 tahun ke atas.</li>
  <li>Rental scooter dan stroller di area utara punya tarif sendiri, lihat halaman <a href="petunjuk.php#sewa">Petunjuk arah</a>.</li>
  <li>Kenaikan tarif masuk sedang diusulkan, jadi cek harga resmi di <a href="https://ragunanzoo.jakarta.go.id/ticket/" target="_blank" rel="noopener">ragunanzoo.jakarta.go.id</a> sebelum berkunjung.</li>
</ul>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
