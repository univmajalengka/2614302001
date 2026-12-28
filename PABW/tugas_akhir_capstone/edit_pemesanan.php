<?php
require_once __DIR__ . '/koneksi.php';

// =====================================================================
// Halaman EDIT DATA PEMESANAN
// Dibuka dari tombol "Edit" di tabel data_pemesanan.php
// Total harga dihitung ulang otomatis berdasarkan harga resmi di database.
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

// Fungsi hitung rincian harga (sama dengan perhitungan di pesan_tiket.php)
function hitungRincianEdit($d, $a, $schmutzer, $satwaAnak, $hariKategori, $biayaParkir, $hargaMap)
{
    $hargaSchm = ($hariKategori === 'weekend')
        ? ($hargaMap['schmutzer_weekend'] ?? 7500)
        : ($hargaMap['schmutzer_weekday'] ?? 6000);

    $subDewasa = $d * ($hargaMap['masuk_dewasa'] ?? 4000);
    $subAnak = $a * ($hargaMap['masuk_anak'] ?? 3000);
    $subSchm = $schmutzer ? ($d + $a) * $hargaSchm : 0;
    $subSwa = $satwaAnak ? ($d + $a) * ($hargaMap['satwa_anak'] ?? 2500) : 0;

    return [
        'dewasa' => $subDewasa,
        'anak' => $subAnak,
        'schmutzer' => $subSchm,
        'satwa_anak' => $subSwa,
        'parkir' => (int) $biayaParkir,
        'total' => $subDewasa + $subAnak + $subSchm + $subSwa + (int) $biayaParkir,
    ];
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmtData = mysqli_prepare($koneksi, "SELECT * FROM pemesanan WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmtData, "i", $id);
mysqli_stmt_execute($stmtData);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtData));
mysqli_stmt_close($stmtData);

$errors = [];
$old = null;

if ($data) {
    // Nilai awal dari database untuk mengisi form edit
    $kodeParkirAwal = 'tanpa';
    foreach ($daftarParkir as $p) {
        if ($p['nama_parkir'] === $data['jenis_parkir']) {
            $kodeParkirAwal = $p['kode'];
            break;
        }
    }
    $isWeekendHari = in_array((int) date('N', strtotime($data['tanggal_kunjungan'])), [6, 7], true);
    $liburNasionalAwal = ($data['hari_kategori'] === 'weekend' && !$isWeekendHari) ? 1 : 0;

    $old = [
        'nama_pemesan' => $data['nama_pemesan'],
        'no_hp' => $data['no_hp'],
        'tanggal_kunjungan' => $data['tanggal_kunjungan'],
        'jumlah_dewasa' => (int) $data['jumlah_dewasa'],
        'jumlah_anak' => (int) $data['jumlah_anak'],
        'schmutzer' => (int) $data['tiket_schmutzer'],
        'satwa_anak' => (int) $data['tiket_satwa_anak'],
        'parkir_kode' => $kodeParkirAwal,
        'libur_nasional' => $liburNasionalAwal,
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_edit') {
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

            $rincian = hitungRincianEdit($jDewasa, $jAnak, $schmutzer, $satwaAnak, $hariKategori, $biayaParkir, $hargaMap);
            $total = $rincian['total'];

            $stmtUpdate = mysqli_prepare($koneksi, "UPDATE pemesanan SET
                nama_pemesan = ?,
                no_hp = ?,
                tanggal_kunjungan = ?,
                jumlah_dewasa = ?,
                jumlah_anak = ?,
                tiket_schmutzer = ?,
                tiket_satwa_anak = ?,
                hari_kategori = ?,
                jenis_parkir = ?,
                biaya_parkir = ?,
                total_harga = ?
                WHERE id = ?");

            mysqli_stmt_bind_param(
                $stmtUpdate,
                "sssiiiissiii",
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
                $total,
                $id
            );

            if (mysqli_stmt_execute($stmtUpdate)) {
                mysqli_stmt_close($stmtUpdate);
                header('Location: data_pemesanan.php?status=diubah#baris-' . $id);
                exit;
            } else {
                $errors[] = 'Gagal memperbarui data: ' . mysqli_stmt_error($stmtUpdate);
                mysqli_stmt_close($stmtUpdate);
            }
        }
    }
}

$judul_halaman = 'Edit data pemesanan - Taman Margasatwa Ragunan';
$menu_aktif = 'data_pesanan';
require __DIR__ . '/includes/header.php';
?>
<section class="judul-halaman">
  <div class="bungkus">
    <h1>Edit data pemesanan</h1>
    <p>Ubah data pemesan, tanggal, jumlah tiket, wahana, atau parkir. Total harga akan dihitung ulang otomatis.</p>
  </div>
</section>

<main class="bungkus konten">
  <?php if (!$data): ?>
    <div class="alert-error">
      <strong>Data pemesanan tidak ditemukan.</strong> Mungkin data sudah dihapus atau ID tidak valid.
    </div>
    <a class="tombol" href="data_pemesanan.php">Kembali ke tabel data pemesanan</a>
  <?php else: ?>

    <?php if (!empty($errors)): ?>
      <div class="alert-error">
        <strong>Perubahan belum disimpan, periksa kembali isian berikut:</strong>
        <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <div class="pesan-layout">
      <form method="post" action="edit_pemesanan.php?id=<?= (int) $id ?>" class="form-pesan" style="margin-top:0;max-width:none">
        <input type="hidden" name="aksi" value="simpan_edit">
        <input type="hidden" name="id" value="<?= (int) $id ?>">

        <div class="ringkasan-pesan">
          Mengedit pemesanan dengan kode: <strong><?= e($data['kode_pemesanan']) ?></strong>
        </div>

        <h2 style="font-size:1.35rem">Formulir ubah data pemesanan</h2>

        <div class="form-grid">
          <label>Nama lengkap pemesan
            <input type="text" name="nama_pemesan" maxlength="100" required value="<?= e($old['nama_pemesan']) ?>">
          </label>
          <label>No. HP / WhatsApp
            <input type="tel" name="no_hp" maxlength="25" required value="<?= e($old['no_hp']) ?>">
          </label>
          <label>Tanggal kunjungan
            <input type="date" name="tanggal_kunjungan" id="tanggal_kunjungan" required value="<?= e($old['tanggal_kunjungan']) ?>">
          </label>
        </div>

        <div class="status tutup" id="peringatan-senin" hidden style="font-size:.9rem;padding:10px 14px">Ragunan tutup setiap hari Senin (hari libur satwa). Silakan pilih tanggal Selasa - Minggu.</div>

        <div>
          <h3 class="sub" style="margin-top:4px">Jumlah tiket masuk kawasan</h3>
          <div class="form-grid">
            <label>Jumlah dewasa (<span><?= rupiah($hargaMap['masuk_dewasa']) ?></span> / orang)
              <input type="number" name="jumlah_dewasa" id="jumlah_dewasa" min="0" max="100" required value="<?= max(0, (int) $old['jumlah_dewasa']) ?>">
            </label>
            <label>Jumlah anak (<span><?= rupiah($hargaMap['masuk_anak']) ?></span> / orang)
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

        <div class="aksi" style="margin-top:4px">
          <button type="submit" class="tombol" id="tombol-submit">Simpan perubahan</button>
          <a class="tombol garis" href="data_pemesanan.php">Batal</a>
        </div>
      </form>

      <aside class="ringkasan-card" aria-live="polite">
        <h3>Perkiraan total baru</h3>
        <p class="ringkasan-sub" id="sum-hari">Tarif hari biasa (Selasa - Jumat)</p>
        <div class="ringkasan-baris"><span>Tiket dewasa (<span id="qty-dewasa">0</span> x <?= rupiah($hargaMap['masuk_dewasa']) ?>)</span><strong id="sum-dewasa">Rp0</strong></div>
        <div class="ringkasan-baris"><span>Tiket anak (<span id="qty-anak">0</span> x <?= rupiah($hargaMap['masuk_anak']) ?>)</span><strong id="sum-anak">Rp0</strong></div>
        <div class="ringkasan-baris" id="baris-schmutzer" hidden><span>Schmutzer (<span id="qty-schm">0</span> orang)</span><strong id="sum-schmutzer">Rp0</strong></div>
        <div class="ringkasan-baris" id="baris-satwa-anak" hidden><span>Taman Satwa Anak (<span id="qty-swa">0</span> orang)</span><strong id="sum-satwa-anak">Rp0</strong></div>
        <div class="ringkasan-baris"><span>Biaya parkir</span><strong id="sum-parkir">Rp0</strong></div>
        <div class="ringkasan-total"><span>Total baru</span><strong id="sum-total">Rp0</strong></div>
        <div class="ringkasan-baris" style="margin-top:8px;border-bottom:0"><span>Total sebelum diedit</span><strong><?= rupiah($data['total_harga']) ?></strong></div>
      </aside>
    </div>

  <?php endif; ?>
</main>

<?php if ($data): ?>
<script>
  const HARGA = <?= json_encode($hargaMap) ?>;
  const PARKIR = <?= json_encode($parkirJsMap) ?>;

  function rp(angka) {
    return "Rp" + Math.max(0, angka).toLocaleString("id-ID");
  }

  function hitungEdit() {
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
      document.getElementById(id).addEventListener("input", hitungEdit);
      document.getElementById(id).addEventListener("change", hitungEdit);
    });
  hitungEdit();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
