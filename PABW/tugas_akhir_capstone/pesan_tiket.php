<?php
require_once __DIR__ . '/koneksi.php';

// =====================================================================
// Halaman khusus pemesanan tiket (dibuka dari tombol "Beli tiket masuk")
// Harga mengacu pada situs resmi: https://ragunanzoo.jakarta.go.id/ticket/
// - Dewasa: Rp4.000, Anak: Rp3.000
// - Schmutzer (usia 3+): Rp6.000 (Selasa-Jumat), Rp7.500 (Sabtu, Minggu, libur)
// - Taman Satwa Anak: Rp2.500
// - Parkir sesuai tabel parkir dari situs resmi
// =====================================================================

$barisTiket = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM tiket ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$hargaMap = [];
foreach ($barisTiket as $t) {
    $hargaMap[$t['kode']] = (int) $t['harga'];
}

$daftarParkir = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM parkir ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$parkirMap = [];
$parkirJsMap = [];
foreach ($daftarParkir as $p) {
    $parkirMap[$p['kode']] = ['nama' => $p['nama_parkir'], 'tarif' => (int) $p['tarif']];
    $parkirJsMap[$p['kode']] = (int) $p['tarif'];
}

// Fungsi bantu untuk subtotal struk
function hitungRincian($d, $a, $schmutzer, $satwaAnak, $hariKategori, $biayaParkir, $hargaMap)
{
    $hargaSchm = ($hariKategori === 'weekend')
        ? ($hargaMap['schmutzer_weekend'] ?? 7500)
        : ($hargaMap['schmutzer_weekday'] ?? 6000);

    return [
        'dewasa' => $d * ($hargaMap['masuk_dewasa'] ?? 4000),
        'anak' => $a * ($hargaMap['masuk_anak'] ?? 3000),
        'schmutzer' => $schmutzer ? ($d + $a) * $hargaSchm : 0,
        'satwa_anak' => $satwaAnak ? ($d + $a) * ($hargaMap['satwa_anak'] ?? 2500) : 0,
        'parkir' => (int) $biayaParkir,
        'total' => ($d * ($hargaMap['masuk_dewasa'] ?? 4000))
                 + ($a * ($hargaMap['masuk_anak'] ?? 3000))
                 + ($schmutzer ? ($d + $a) * $hargaSchm : 0)
                 + ($satwaAnak ? ($d + $a) * ($hargaMap['satwa_anak'] ?? 2500) : 0)
                 + (int) $biayaParkir,
    ];
}

// Nilai awal form (mendukung isi otomatis dari tombol kalkulator di halaman tiket.php)
$defaultTanggal = date('Y-m-d');
if ((int) date('w', strtotime($defaultTanggal)) === 1) {
    $defaultTanggal = date('Y-m-d', strtotime('+1 day'));
}

$parkirAwal = (string) ($_GET['parkir'] ?? 'tanpa');
if (!isset($parkirMap[$parkirAwal])) {
    $parkirAwal = 'tanpa';
}

$old = [
    'nama_pemesan' => '',
    'no_hp' => '',
    'tanggal_kunjungan' => $defaultTanggal,
    'jumlah_dewasa' => (isset($_GET['dewasa']) && is_numeric($_GET['dewasa'])) ? min(100, max(0, (int) $_GET['dewasa'])) : 2,
    'jumlah_anak' => (isset($_GET['anak']) && is_numeric($_GET['anak'])) ? min(100, max(0, (int) $_GET['anak'])) : 1,
    'schmutzer' => (!empty($_GET['schmutzer']) && $_GET['schmutzer'] !== '0') ? 1 : 0,
    'satwa_anak' => (!empty($_GET['satwa_anak']) && $_GET['satwa_anak'] !== '0') ? 1 : 0,
    'parkir_kode' => $parkirAwal,
    'libur_nasional' => 0,
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_pemesan'] = trim($_POST['nama_pemesan'] ?? '');
    $old['no_hp'] = trim($_POST['no_hp'] ?? '');
    $old['tanggal_kunjungan'] = trim($_POST['tanggal_kunjungan'] ?? '');
    $old['jumlah_dewasa'] = (isset($_POST['jumlah_dewasa']) && is_numeric($_POST['jumlah_dewasa'])) ? (int) $_POST['jumlah_dewasa'] : -1;
    $old['jumlah_anak'] = (isset($_POST['jumlah_anak']) && is_numeric($_POST['jumlah_anak'])) ? (int) $_POST['jumlah_anak'] : -1;
    $old['schmutzer'] = !empty($_POST['tiket_schmutzer']) ? 1 : 0;
    $old['satwa_anak'] = !empty($_POST['tiket_satwa_anak']) ? 1 : 0;
    $old['parkir_kode'] = (string) ($_POST['parkir_kode'] ?? 'tanpa');
    $old['libur_nasional'] = !empty($_POST['libur_nasional']) ? 1 : 0;

    if ($old['nama_pemesan'] === '' || mb_strlen($old['nama_pemesan']) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^[0-9+\-\s]{8,25}$/', $old['no_hp'])) {
        $errors[] = 'Nomor HP / WhatsApp tidak valid (isi 8-25 digit angka).';
    }

    $tglObj = DateTime::createFromFormat('Y-m-d', $old['tanggal_kunjungan']);
    if (!$tglObj || $tglObj->format('Y-m-d') !== $old['tanggal_kunjungan']) {
        $errors[] = 'Tanggal kunjungan tidak valid.';
    } elseif ($old['tanggal_kunjungan'] < date('Y-m-d')) {
        $errors[] = 'Tanggal kunjungan tidak boleh tanggal yang sudah lewat.';
    } elseif ((int) $tglObj->format('w') === 1) {
        $errors[] = 'Tanggal kunjungan jatuh pada hari Senin. Ragunan tutup setiap hari Senin (libur satwa). Silakan pilih hari Selasa - Minggu.';
    }

    if ($old['jumlah_dewasa'] < 0 || $old['jumlah_dewasa'] > 100 || $old['jumlah_anak'] < 0 || $old['jumlah_anak'] > 100) {
        $errors[] = 'Jumlah dewasa dan anak harus berupa angka antara 0 sampai 100.';
    } elseif ($old['jumlah_dewasa'] + $old['jumlah_anak'] < 1) {
        $errors[] = 'Minimal pemesanan adalah 1 tiket (dewasa atau anak).';
    }

    if (!isset($parkirMap[$old['parkir_kode']])) {
        $errors[] = 'Pilihan parkir kendaraan tidak valid.';
    }

    if (empty($errors)) {
        $jDewasa = (int) $old['jumlah_dewasa'];
        $jAnak = (int) $old['jumlah_anak'];
        $schmutzer = (int) $old['schmutzer'];
        $satwaAnak = (int) $old['satwa_anak'];

        $isAkhirPekan = in_array((int) date('N', strtotime($old['tanggal_kunjungan'])), [6, 7], true);
        $hariKategori = ($isAkhirPekan || $old['libur_nasional']) ? 'weekend' : 'weekday';
        $biayaParkir = $parkirMap[$old['parkir_kode']]['tarif'];
        $jenisParkir = $parkirMap[$old['parkir_kode']]['nama'];

        $rincian = hitungRincian($jDewasa, $jAnak, $schmutzer, $satwaAnak, $hariKategori, $biayaParkir, $hargaMap);
        $total = $rincian['total'];

        $kodePemesanan = 'RGN' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

        $stmt = mysqli_prepare($koneksi, "INSERT INTO pemesanan
            (kode_pemesanan, nama_pemesan, no_hp, tanggal_kunjungan, jumlah_dewasa, jumlah_anak, tiket_schmutzer, tiket_satwa_anak, hari_kategori, jenis_parkir, biaya_parkir, total_harga)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param(
            $stmt,
            "ssssiiiissii",
            $kodePemesanan,
            $old['nama_pemesan'],
            $old['no_hp'],
            $old['tanggal_kunjungan'],
            $jDewasa,
            $jAnak,
            $schmutzer,
            $satwaAnak,
            $hariKategori,
            $jenisParkir,
            $biayaParkir,
            $total
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header('Location: pesan_tiket.php?sukses=' . urlencode($kodePemesanan));
            exit;
        } else {
            $errors[] = 'Gagal menyimpan pemesanan: ' . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

// Data struk pemesanan yang baru berhasil (diambil ulang dari database)
$pesananSukses = null;
$rincianSukses = null;
if (isset($_GET['sukses']) && $_GET['sukses'] !== '') {
    $kodeCari = (string) $_GET['sukses'];
    $stmtCari = mysqli_prepare($koneksi, "SELECT * FROM pemesanan WHERE kode_pemesanan = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtCari, "s", $kodeCari);
    mysqli_stmt_execute($stmtCari);
    $pesananSukses = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCari));
    mysqli_stmt_close($stmtCari);

    if ($pesananSukses) {
        $rincianSukses = hitungRincian(
            (int) $pesananSukses['jumlah_dewasa'],
            (int) $pesananSukses['jumlah_anak'],
            (int) $pesananSukses['tiket_schmutzer'],
            (int) $pesananSukses['tiket_satwa_anak'],
            $pesananSukses['hari_kategori'],
            (int) $pesananSukses['biaya_parkir'],
            $hargaMap
        );
    }
}

$pesananTerbaru = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM pemesanan ORDER BY id DESC LIMIT 5"), MYSQLI_ASSOC);

$judul_halaman = 'Pesan tiket masuk - Taman Margasatwa Ragunan';
$menu_aktif = 'pesan';
require __DIR__ . '/includes/header.php';
?>
<section class="judul-halaman"><div class="bungkus"><h1>Pesan tiket masuk</h1><p>Isi formulir di bawah ini untuk memesan tiket langsung di website ini. Harga sesuai situs resmi Taman Margasatwa Ragunan.</p></div></section>
<main class="bungkus konten">

  <?php if ($pesananSukses && $rincianSukses): ?>
  <div class="alert-sukses" style="max-width:820px">
    <h3>Pemesanan tiket berhasil!</h3>
    <p><strong>Kode pemesanan:</strong> <span style="font-size:1.15rem"><?= e($pesananSukses['kode_pemesanan']) ?></span></p>
    <p><strong>Nama pemesan:</strong> <?= e($pesananSukses['nama_pemesan']) ?> &middot; <strong>No. HP:</strong> <?= e($pesananSukses['no_hp']) ?></p>
    <p><strong>Tanggal kunjungan:</strong> <?= date('d/m/Y', strtotime($pesananSukses['tanggal_kunjungan'])) ?> (<?= $pesananSukses['hari_kategori'] === 'weekend' ? 'tarif akhir pekan/libur untuk Schmutzer' : 'tarif hari biasa' ?>)</p>
    <div class="geser" style="margin-top:10px">
      <table class="tabel">
        <tbody>
          <tr><td>Tiket masuk dewasa (<?= (int) $pesananSukses['jumlah_dewasa'] ?> x <?= rupiah($hargaMap['masuk_dewasa']) ?>)</td><td style="text-align:right"><?= rupiah($rincianSukses['dewasa']) ?></td></tr>
          <tr><td>Tiket masuk anak (<?= (int) $pesananSukses['jumlah_anak'] ?> x <?= rupiah($hargaMap['masuk_anak']) ?>)</td><td style="text-align:right"><?= rupiah($rincianSukses['anak']) ?></td></tr>
          <?php if ($pesananSukses['tiket_schmutzer']): ?>
          <tr><td>Tiket Pusat Primata Schmutzer (<?= ((int) $pesananSukses['jumlah_dewasa'] + (int) $pesananSukses['jumlah_anak']) ?> orang)</td><td style="text-align:right"><?= rupiah($rincianSukses['schmutzer']) ?></td></tr>
          <?php endif; ?>
          <?php if ($pesananSukses['tiket_satwa_anak']): ?>
          <tr><td>Tiket Taman Satwa Anak (<?= ((int) $pesananSukses['jumlah_dewasa'] + (int) $pesananSukses['jumlah_anak']) ?> orang)</td><td style="text-align:right"><?= rupiah($rincianSukses['satwa_anak']) ?></td></tr>
          <?php endif; ?>
          <tr><td><?= e($pesananSukses['jenis_parkir']) ?></td><td style="text-align:right"><?= rupiah($rincianSukses['parkir']) ?></td></tr>
          <tr style="font-weight:800;background:var(--mist)"><td><strong>Total pembayaran</strong></td><td style="text-align:right"><strong><?= rupiah($pesananSukses['total_harga']) ?></strong></td></tr>
        </tbody>
      </table>
    </div>
    <p class="catatan" style="color:inherit">Simpan kode pemesanan ini sebagai bukti pemesanan. Data tersimpan di tabel <code>pemesanan</code> pada database (bisa dilihat di phpMyAdmin).</p>
    <div class="aksi" style="margin-top:14px">
      <a class="tombol" href="data_pemesanan.php#baris-<?= (int) $pesananSukses['id'] ?>">Lihat di tabel data pemesanan</a>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
  <div class="alert-error">
    <strong>Pemesanan belum berhasil, periksa kembali isian berikut:</strong>
    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>

  <div class="pesan-layout">
    <form method="post" action="pesan_tiket.php" class="form-pesan" style="margin-top:0;max-width:none">
      <h2 style="font-size:1.35rem">Formulir pemesanan tiket</h2>

      <div class="form-grid">
        <label>Nama lengkap pemesan
          <input type="text" name="nama_pemesan" maxlength="100" required placeholder="Contoh: Budi Santoso" value="<?= e($old['nama_pemesan']) ?>">
        </label>
        <label>No. HP / WhatsApp
          <input type="tel" name="no_hp" maxlength="25" required placeholder="Contoh: 081234567890" value="<?= e($old['no_hp']) ?>">
        </label>
        <label>Tanggal kunjungan
          <input type="date" name="tanggal_kunjungan" id="tanggal_kunjungan" min="<?= date('Y-m-d') ?>" required value="<?= e($old['tanggal_kunjungan']) ?>">
        </label>
      </div>

      <div class="status tutup" id="peringatan-senin" hidden style="font-size:.9rem;padding:10px 14px">Ragunan tutup setiap hari Senin (hari libur satwa). Silakan pilih tanggal Selasa - Minggu.</div>

      <div>
        <h3 class="sub" style="margin-top:4px">Jumlah tiket masuk kawasan</h3>
        <div class="form-grid">
          <label>Jumlah dewasa (<span id="harga-label-dewasa"><?= rupiah($hargaMap['masuk_dewasa']) ?></span> / orang)
            <input type="number" name="jumlah_dewasa" id="jumlah_dewasa" min="0" max="100" required value="<?= max(0, (int) $old['jumlah_dewasa']) ?>">
          </label>
          <label>Jumlah anak (<span id="harga-label-anak"><?= rupiah($hargaMap['masuk_anak']) ?></span> / orang)
            <input type="number" name="jumlah_anak" id="jumlah_anak" min="0" max="100" required value="<?= max(0, (int) $old['jumlah_anak']) ?>">
          </label>
        </div>
      </div>

      <div>
        <h3 class="sub" style="margin-top:4px">Tiket wahana tambahan (opsional)</h3>
        <div class="pilihan-wahana">
          <label class="cek-box">
            <input type="checkbox" name="tiket_schmutzer" id="tiket_schmutzer" value="1" <?= $old['schmutzer'] ? 'checked' : '' ?>>
            <span><strong>Pusat Primata Schmutzer</strong><br><small id="label-harga-schmutzer">Rp6.000 / orang</small></span>
          </label>
          <label class="cek-box">
            <input type="checkbox" name="tiket_satwa_anak" id="tiket_satwa_anak" value="1" <?= $old['satwa_anak'] ? 'checked' : '' ?>>
            <span><strong>Taman Satwa Anak</strong><br><small><?= rupiah($hargaMap['satwa_anak']) ?> / orang</small></span>
          </label>
        </div>
        <label class="cek" style="display:inline-block;margin-top:10px;font-size:.88rem">
          <input type="checkbox" name="libur_nasional" id="libur_nasional" value="1" <?= $old['libur_nasional'] ? 'checked' : '' ?>> Kunjungan saat hari libur nasional (berlaku tarif Schmutzer akhir pekan)
        </label>
        <p class="catatan">Tiket Schmutzer berlaku untuk pengunjung usia 3 tahun ke atas. Tiket wahana dibeli per orang (dewasa maupun anak).</p>
      </div>

      <div>
        <h3 class="sub" style="margin-top:4px">Parkir kendaraan (opsional)</h3>
        <label>Tarif parkir resmi per hari
          <select name="parkir_kode" id="parkir_kode">
            <?php foreach ($daftarParkir as $p): ?>
            <option value="<?= e($p['kode']) ?>" <?= $old['parkir_kode'] === $p['kode'] ? 'selected' : '' ?>><?= e($p['nama_parkir']) ?> — <?= $p['tarif'] > 0 ? rupiah($p['tarif']) : 'Gratis / Rp0' ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <div>
        <button type="submit" class="tombol" id="tombol-submit">Pesan tiket sekarang</button>
      </div>
    </form>

    <aside class="ringkasan-card" aria-live="polite">
      <h3>Ringkasan pesanan</h3>
      <p class="ringkasan-sub" id="sum-hari">Tarif hari biasa (Selasa - Jumat)</p>
      <div class="ringkasan-baris"><span>Tiket dewasa (<span id="qty-dewasa">2</span> x <?= rupiah($hargaMap['masuk_dewasa']) ?>)</span><strong id="sum-dewasa">Rp0</strong></div>
      <div class="ringkasan-baris"><span>Tiket anak (<span id="qty-anak">1</span> x <?= rupiah($hargaMap['masuk_anak']) ?>)</span><strong id="sum-anak">Rp0</strong></div>
      <div class="ringkasan-baris" id="baris-schmutzer" hidden><span>Schmutzer (<span id="qty-schm">0</span> orang)</span><strong id="sum-schmutzer">Rp0</strong></div>
      <div class="ringkasan-baris" id="baris-satwa-anak" hidden><span>Taman Satwa Anak (<span id="qty-swa">0</span> orang)</span><strong id="sum-satwa-anak">Rp0</strong></div>
      <div class="ringkasan-baris"><span>Biaya parkir</span><strong id="sum-parkir">Rp0</strong></div>
      <div class="ringkasan-total"><span>Total</span><strong id="sum-total">Rp0</strong></div>
      <p class="catatan">Harga sesuai situs resmi ragunanzoo.jakarta.go.id. Perubahan harga dapat dilakukan pengelola sewaktu-waktu.</p>
    </aside>
  </div>

  <h2 class="judul-bagian">Daftar harga resmi Taman Margasatwa Ragunan</h2>
  <p class="catatan" style="margin-bottom:12px">Harga di bawah ini mengacu pada situs resmi Ragunan (<a href="https://ragunanzoo.jakarta.go.id/ticket/" target="_blank" rel="noopener" style="font-weight:700;color:var(--gold-deep)">ragunanzoo.jakarta.go.id/ticket/</a>).</p>
  <div class="papan-harga">
    <div>
      <h3 class="sub">Tiket masuk &amp; wahana</h3>
      <div class="geser">
        <table class="tabel">
          <thead><tr><th>Jenis tiket</th><th>Harga</th></tr></thead>
          <tbody>
            <?php foreach ($barisTiket as $t): ?>
            <tr><td><?= e($t['nama_tiket']) ?></td><td style="white-space:nowrap"><?= rupiah($t['harga']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="catatan">Catatan: hari Senin Ragunan tutup (libur satwa). Harga Schmutzer untuk usia 3 tahun ke atas.</p>
    </div>
    <div>
      <h3 class="sub">Parkir kendaraan &amp; fasilitas lain</h3>
      <div class="geser">
        <table class="tabel">
          <thead><tr><th>Jenis kendaraan / fasilitas</th><th>Tarif resmi</th></tr></thead>
          <tbody>
            <?php foreach ($daftarParkir as $p): ?>
              <?php if ($p['kode'] !== 'tanpa'): ?>
              <tr><td><?= e($p['nama_parkir']) ?></td><td style="white-space:nowrap"><?= rupiah($p['tarif']) ?></td></tr>
              <?php endif; ?>
            <?php endforeach; ?>
            <tr><td>Kereta keliling (train zoo)</td><td style="white-space:nowrap">Rp20.000</td></tr>
            <tr><td>Sepeda tunggal</td><td style="white-space:nowrap">Rp15.000</td></tr>
            <tr><td>Sepeda ganda</td><td style="white-space:nowrap">Rp20.000</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php if (!empty($pesananTerbaru)): ?>
  <h2 class="judul-bagian">5 pemesanan terbaru</h2>
  <div class="aksi" style="margin:0 0 14px">
    <a class="tombol garis kecil" href="data_pemesanan.php">Buka tabel data pemesanan (Edit / Hapus) &rarr;</a>
  </div>
  <div class="geser">
    <table class="tabel">
      <thead><tr><th>Kode pemesanan</th><th>Nama</th><th>Tanggal kunjungan</th><th>Jumlah tiket</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($pesananTerbaru as $row): ?>
        <tr>
          <td><?= e($row['kode_pemesanan']) ?></td>
          <td><?= e($row['nama_pemesan']) ?></td>
          <td><?= date('d/m/Y', strtotime($row['tanggal_kunjungan'])) ?></td>
          <td><?= (int) $row['jumlah_dewasa'] ?> dewasa, <?= (int) $row['jumlah_anak'] ?> anak</td>
          <td><?= rupiah($row['total_harga']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

</main>
<script>
  const HARGA = <?= json_encode($hargaMap) ?>;
  const PARKIR = <?= json_encode($parkirJsMap) ?>;

  function rp(angka) {
    return "Rp" + Math.max(0, angka).toLocaleString("id-ID");
  }

  function hitungPesanan() {
    const d = Math.min(100, Math.max(0, parseInt(document.getElementById("jumlah_dewasa").value, 10) || 0));
    const a = Math.min(100, Math.max(0, parseInt(document.getElementById("jumlah_anak").value, 10) || 0));
    const schm = document.getElementById("tiket_schmutzer").checked;
    const swa = document.getElementById("tiket_satwa_anak").checked;
    const liburNas = document.getElementById("libur_nasional").checked;
    const parkirKode = document.getElementById("parkir_kode").value;
    const parkirTarif = PARKIR[parkirKode] || 0;

    const tglVal = document.getElementById("tanggal_kunjungan").value;
    let isSenin = false;
    let kat = "weekday";
    if (tglVal) {
      const tgl = new Date(tglVal + "T00:00:00");
      const hariKe = tgl.getDay();
      isSenin = (hariKe === 1);
      if (hariKe === 6 || hariKe === 0 || liburNas) kat = "weekend";
    } else if (liburNas) {
      kat = "weekend";
    }

    const hargaSchm = (kat === "weekend") ? HARGA.schmutzer_weekend : HARGA.schmutzer_weekday;
    document.getElementById("label-harga-schmutzer").textContent =
      rp(hargaSchm) + " / orang (" + (kat === "weekend" ? "tarif akhir pekan/libur" : "tarif hari biasa") + ")";

    const subDewasa = d * HARGA.masuk_dewasa;
    const subAnak = a * HARGA.masuk_anak;
    const subSchm = schm ? (d + a) * hargaSchm : 0;
    const subSwa = swa ? (d + a) * HARGA.satwa_anak : 0;
    const total = subDewasa + subAnak + subSchm + subSwa + parkirTarif;

    document.getElementById("qty-dewasa").textContent = d;
    document.getElementById("qty-anak").textContent = a;
    document.getElementById("sum-dewasa").textContent = rp(subDewasa);
    document.getElementById("sum-anak").textContent = rp(subAnak);

    document.getElementById("baris-schmutzer").hidden = !schm;
    document.getElementById("qty-schm").textContent = (d + a);
    document.getElementById("sum-schmutzer").textContent = rp(subSchm);

    document.getElementById("baris-satwa-anak").hidden = !swa;
    document.getElementById("qty-swa").textContent = (d + a);
    document.getElementById("sum-satwa-anak").textContent = rp(subSwa);

    document.getElementById("sum-parkir").textContent = rp(parkirTarif);
    document.getElementById("sum-total").textContent = rp(total);
    document.getElementById("sum-hari").textContent = (kat === "weekend")
      ? "Tarif akhir pekan / libur nasional untuk Schmutzer"
      : "Tarif hari biasa (Selasa - Jumat) untuk Schmutzer";

    document.getElementById("peringatan-senin").hidden = !isSenin;
    document.getElementById("tombol-submit").disabled = isSenin;
  }

  ["jumlah_dewasa", "jumlah_anak", "tiket_schmutzer", "tiket_satwa_anak", "parkir_kode", "libur_nasional", "tanggal_kunjungan"]
    .forEach(function (id) {
      document.getElementById(id).addEventListener("input", hitungPesanan);
      document.getElementById(id).addEventListener("change", hitungPesanan);
    });
  hitungPesanan();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
