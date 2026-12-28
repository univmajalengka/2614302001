<?php
require_once __DIR__ . '/koneksi.php';

$judul_halaman = 'Jadwal operasional - Taman Margasatwa Ragunan';
$menu_aktif = 'jadwal';
require __DIR__ . '/includes/header.php';

$jadwalHarian = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM jadwal_operasional ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$jadwalArea   = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM jadwal_area ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$jadwalLibur  = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM jadwal_libur ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$jadwalMakan  = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM jadwal_makan ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
?>
<section class="judul-halaman"><div class="bungkus"><h1>Jadwal operasional</h1><p>Jam buka, jadwal makan satwa, dan jadwal khusus hari libur.</p></div></section>
<main class="bungkus konten">

      <div class="status" id="status" aria-live="polite">Memeriksa jadwal hari ini...</div>

      <h3 class="sub">Jam buka reguler</h3>
      <div class="geser">
        <table class="tabel jadwal" id="tabel-jadwal">
          <thead><tr><th>Hari</th><th>Jam buka</th><th>Keterangan</th></tr></thead>
          <tbody>
            <?php foreach ($jadwalHarian as $j): ?>
            <tr data-hari="<?= (int) $j['hari_angka'] ?>">
              <td><?= e($j['nama_hari']) ?></td>
              <?php if ($j['is_buka']): ?>
              <td><?= date('H.i', strtotime($j['jam_buka'])) . ' - ' . date('H.i', strtotime($j['jam_tutup'])) ?> WIB</td>
              <?php else: ?>
              <td class="tutup-teks">Tutup</td>
              <?php endif; ?>
              <td><?= e($j['keterangan']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <h3 class="sub">Jam buka per area</h3>
      <div class="geser">
        <table class="tabel">
          <thead><tr><th>Area</th><th>Jam</th><th>Keterangan</th></tr></thead>
          <tbody>
            <?php foreach ($jadwalArea as $a): ?>
            <tr><td><?= e($a['area']) ?></td><td><?= e($a['jam']) ?></td><td><?= e($a['keterangan']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <h3 class="sub">Jadwal khusus hari libur</h3>
      <div class="geser">
        <table class="tabel">
          <thead><tr><th>Periode</th><th>Jam buka</th><th>Keterangan</th></tr></thead>
          <tbody>
            <?php foreach ($jadwalLibur as $l): ?>
            <tr><td><?= e($l['periode']) ?></td><td><?= e($l['jam_buka']) ?></td><td><?= e($l['keterangan']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <h2 class="judul-bagian" id="makan-satwa">Jadwal makan satwa</h2>
      <p class="status" id="berikut">Memeriksa jadwal makan satwa berikutnya...</p>
      <div class="geser">
        <table class="tabel jadwal" id="tabel-makan">
          <thead><tr><th>Jam (WIB)</th><th>Satwa</th><th>Keterangan</th></tr></thead>
          <tbody>
            <?php foreach ($jadwalMakan as $m):
              $menit = (int) substr($m['jam'], 0, 2) * 60 + (int) substr($m['jam'], 3, 2);
            ?>
            <tr data-menit="<?= $menit ?>">
              <td><?= date('H.i', strtotime($m['jam'])) ?></td>
              <td><?= e($m['satwa']) ?></td>
              <td><?= e($m['keterangan']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <ul class="tips">
        <li>Jadwal ini mengacu pada papan jadwal hari Minggu dan hari libur serta pengumuman pengelola. Pada hari biasa, jam makan tergantung petugas kandang.</li>
        <li>Atraksi makan satwa dan foto bersama satwa umumnya digelar pada akhir pekan, hari libur, dan kunjungan malam.</li>
        <li>Datang 15 menit sebelum jam makan supaya dapat tempat yang enak untuk melihat.</li>
      </ul>
      <p class="catatan">Jam bisa berubah sewaktu-waktu. Cek akun Instagram @ragunanzoo atau papan di Pusat Informasi pada hari kunjungan.</p>
      <script>
        (function () {
          var t = new Date(new Date().toLocaleString("en-US", { timeZone: "Asia/Jakarta" }));
          var now = t.getHours() * 60 + t.getMinutes();
          var rows = document.querySelectorAll("#tabel-makan tbody tr"), next = null;
          rows.forEach(function (r) { if (!next && +r.dataset.menit >= now) next = r; });
          var box = document.getElementById("berikut");
          if (next) { next.classList.add("hari-ini"); box.textContent = "Berikutnya: " + next.cells[0].textContent + " WIB, " + next.cells[1].textContent + "."; }
          else { box.textContent = "Atraksi makan satwa hari ini sudah selesai. Coba lagi besok pagi."; }
        })();
      </script>

      <h3 class="sub">Tips mengatur waktu kunjungan</h3>
      <ul class="tips">
        <li>Datang pagi hari supaya satwa masih aktif dan udara belum terlalu panas.</li>
        <li>Hindari hari Senin, kecuali ada pengumuman buka khusus saat libur panjang.</li>
        <li>Pusat Primata Schmutzer baru buka pukul 09.00, jadi mulai dari area lain dulu.</li>
        <li>Saat libur panjang pengunjung bisa sangat banyak, jadi beli tiket lewat situs resmi atau mesin Razootix supaya tidak antre lama.</li>
      </ul>

      <p class="catatan">Jadwal dikumpulkan dari pemberitaan dan pengumuman @ragunanzoo sampai Oktober 2026. Jadwal libur bisa berubah, jadi cek ragunanzoo.jakarta.go.id sebelum berkunjung.</p>
    </main>

    <script>
      const hari = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
      const sekarang = new Date(new Date().toLocaleString("en-US", { timeZone: "Asia/Jakarta" }));
      const h = sekarang.getDay();
      const menit = sekarang.getHours() * 60 + sekarang.getMinutes();
      const barisHariIni = document.querySelector('#tabel-jadwal tr[data-hari="' + h + '"]');
      const buka = <?= (int) ($jadwalHarian[1]['jam_buka'] ? (substr($jadwalHarian[1]['jam_buka'], 0, 2) * 60 + substr($jadwalHarian[1]['jam_buka'], 3, 2)) : 420) ?>;
      const tutup = <?= (int) ($jadwalHarian[1]['jam_tutup'] ? (substr($jadwalHarian[1]['jam_tutup'], 0, 2) * 60 + substr($jadwalHarian[1]['jam_tutup'], 3, 2)) : 960) ?>;
      if (barisHariIni) barisHariIni.classList.add("hari-ini");

      const jamBukaTeks = String(Math.floor(buka / 60)).padStart(2, "0") + "." + String(buka % 60).padStart(2, "0");
      const jamTutupTeks = String(Math.floor(tutup / 60)).padStart(2, "0") + "." + String(tutup % 60).padStart(2, "0");

      let pesan, kelas;
      if (barisHariIni && barisHariIni.querySelector(".tutup-teks")) { pesan = "Hari ini " + hari[h] + ": Ragunan tutup (libur satwa)."; kelas = "tutup"; }
      else if (menit < buka) { pesan = "Hari ini " + hari[h] + ": belum buka. Buka pukul " + jamBukaTeks + " WIB."; kelas = "tutup"; }
      else if (menit >= tutup) { pesan = "Hari ini " + hari[h] + ": sudah tutup. Buka lagi besok pukul " + jamBukaTeks + " WIB (kecuali Senin)."; kelas = "tutup"; }
      else { pesan = "Hari ini " + hari[h] + ": Ragunan sedang buka sampai pukul " + jamTutupTeks + " WIB."; kelas = "buka"; }
      const el = document.getElementById("status");
      el.textContent = pesan + " (jadwal reguler, waktu Jakarta)";
      el.classList.add(kelas);
    </script>
<?php require __DIR__ . '/includes/footer.php'; ?>
