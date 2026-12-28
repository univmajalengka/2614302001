<?php
require_once __DIR__ . '/koneksi.php';

// =====================================================================
// Halaman TABEL DATA PEMESANAN
// Menampilkan semua data yang diinput lewat formulir pesan_tiket.php.
// Dilengkapi aksi Edit (ke edit_pemesanan.php) dan Hapus dengan pop-up konfirmasi.
// =====================================================================

$errorProses = '';

// Proses HAPUS (hanya menerima metode POST dari form di dalam pop-up konfirmasi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $idHapus = isset($_POST['id']) && is_numeric($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($idHapus > 0) {
        $stmtHapus = mysqli_prepare($koneksi, "DELETE FROM pemesanan WHERE id = ?");
        mysqli_stmt_bind_param($stmtHapus, "i", $idHapus);

        if (mysqli_stmt_execute($stmtHapus)) {
            $jumlahTerhapus = mysqli_stmt_affected_rows($stmtHapus);
            mysqli_stmt_close($stmtHapus);

            // Post/Redirect/Get supaya refresh halaman tidak mengulang penghapusan
            header('Location: data_pemesanan.php?status=' . ($jumlahTerhapus > 0 ? 'terhapus' : 'tidak_ditemukan'));
            exit;
        } else {
            $errorProses = 'Gagal menghapus data: ' . mysqli_stmt_error($stmtHapus);
            mysqli_stmt_close($stmtHapus);
        }
    } else {
        $errorProses = 'ID pemesanan tidak valid.';
    }
}

// Pencarian sederhana (berdasarkan nama, kode pemesanan, atau no HP)
$keyword = trim((string) ($_GET['q'] ?? ''));
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $stmtCari = mysqli_prepare($koneksi, "SELECT * FROM pemesanan WHERE nama_pemesan LIKE ? OR kode_pemesanan LIKE ? OR no_hp LIKE ? ORDER BY id DESC");
    mysqli_stmt_bind_param($stmtCari, "sss", $like, $like, $like);
    mysqli_stmt_execute($stmtCari);
    $daftarPemesanan = mysqli_fetch_all(mysqli_stmt_get_result($stmtCari), MYSQLI_ASSOC);
    mysqli_stmt_close($stmtCari);
} else {
    $daftarPemesanan = mysqli_fetch_all(mysqli_query($koneksi, "SELECT * FROM pemesanan ORDER BY id DESC"), MYSQLI_ASSOC);
}

// Ringkasan statistik keseluruhan (tanpa terpengaruh kolom pencarian)
$statistik = mysqli_fetch_assoc(mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS jml_pesanan,
            COALESCE(SUM(jumlah_dewasa + jumlah_anak), 0) AS jml_tiket,
            COALESCE(SUM(total_harga), 0) AS total_omzet
     FROM pemesanan"
));

$namaHariIndo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

$judul_halaman = 'Data pemesanan tiket - Taman Margasatwa Ragunan';
$menu_aktif = 'data_pesanan';
require __DIR__ . '/includes/header.php';
?>
<section class="judul-halaman">
  <div class="bungkus">
    <h1>Tabel data pemesanan</h1>
    <p>Semua data tiket yang diinput melalui formulir <a href="pesan_tiket.php" style="font-weight:700;text-decoration:underline">pesan_tiket.php</a> masuk ke tabel ini.</p>
  </div>
</section>

<main class="bungkus konten">

  <?php if (isset($_GET['status'])): ?>
    <?php if ($_GET['status'] === 'terhapus'): ?>
      <div class="alert-sukses">
        <strong>Data pemesanan berhasil dihapus.</strong> Data yang dipilih sudah dihapus dari tabel <code>pemesanan</code> di database.
      </div>
    <?php elseif ($_GET['status'] === 'diubah'): ?>
      <div class="alert-sukses">
        <strong>Data pemesanan berhasil diperbarui.</strong> Perubahan sudah disimpan ke tabel <code>pemesanan</code> di database.
      </div>
    <?php elseif ($_GET['status'] === 'tidak_ditemukan'): ?>
      <div class="alert-error">
        Data pemesanan yang Anda cari tidak ditemukan (mungkin sudah dihapus sebelumnya).
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($errorProses !== ''): ?>
    <div class="alert-error"><?= e($errorProses) ?></div>
  <?php endif; ?>

  <div class="stat-grid">
    <div class="stat-kotak">
      <small>Total pemesanan</small>
      <strong><?= (int) $statistik['jml_pesanan'] ?></strong>
      <span>transaksi tersimpan</span>
    </div>
    <div class="stat-kotak">
      <small>Total tiket dipesan</small>
      <strong><?= (int) $statistik['jml_tiket'] ?></strong>
      <span>pengunjung (dewasa + anak)</span>
    </div>
    <div class="stat-kotak">
      <small>Total nilai pemesanan</small>
      <strong><?= rupiah($statistik['total_omzet']) ?></strong>
      <span>termasuk wahana &amp; parkir</span>
    </div>
  </div>

  <div class="bar-toolbar">
    <form method="get" action="data_pemesanan.php" class="form-cari">
      <input type="search" name="q" placeholder="Cari nama, kode pemesanan, atau No. HP..." value="<?= e($keyword) ?>">
      <button type="submit" class="tombol kecil">Cari</button>
      <?php if ($keyword !== ''): ?>
        <a class="tombol garis kecil" href="data_pemesanan.php">Reset</a>
      <?php endif; ?>
    </form>
    <div class="bar-toolbar-tombol">
      <a class="tombol kecil" href="pesan_tiket.php">+ Tambah pemesanan baru</a>
    </div>
  </div>

  <?php if (empty($daftarPemesanan)): ?>
    <div class="kotak-kosong">
      <h3><?= $keyword !== '' ? 'Data tidak ditemukan' : 'Belum ada data pemesanan' ?></h3>
      <p><?= $keyword !== ''
          ? 'Tidak ada pemesanan yang cocok dengan kata kunci "' . e($keyword) . '".'
          : 'Tabel pemesanan masih kosong. Silakan isi formulir beli tiket terlebih dahulu, maka data akan langsung muncul di tabel ini.' ?></p>
      <a class="tombol" href="<?= $keyword !== '' ? 'data_pemesanan.php' : 'pesan_tiket.php' ?>">
        <?= $keyword !== '' ? 'Tampilkan semua data' : 'Buka formulir pesan tiket' ?>
      </a>
    </div>
  <?php else: ?>
    <p class="catatan" style="margin-bottom:8px">
      Menampilkan <strong><?= count($daftarPemesanan) ?></strong> data<?= $keyword !== '' ? ' untuk pencarian "' . e($keyword) . '"' : ' (diurutkan dari pemesanan terbaru)' ?>.
    </p>
    <div class="geser tabel-pemesanan-wrap">
      <table class="tabel tabel-pemesanan">
        <thead>
          <tr>
            <th style="width:48px">No</th>
            <th>Kode pemesanan</th>
            <th>Data pemesan</th>
            <th>Tanggal kunjungan</th>
            <th>Rincian tiket</th>
            <th style="text-align:right">Total harga</th>
            <th style="text-align:center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = 1; foreach ($daftarPemesanan as $row): ?>
          <?php
            $waktuTanggal = strtotime($row['tanggal_kunjungan']);
            $namaHari = $namaHariIndo[(int) date('N', $waktuTanggal)] ?? '';
            $labelTarif = $row['hari_kategori'] === 'weekend' ? 'Tarif akhir pekan/libur' : 'Tarif hari biasa';
            $totalTiketOrang = (int) $row['jumlah_dewasa'] + (int) $row['jumlah_anak'];
          ?>
          <tr id="baris-<?= (int) $row['id'] ?>">
            <td><?= $no++ ?></td>
            <td>
              <strong><?= e($row['kode_pemesanan']) ?></strong><br>
              <small class="teks-muted">Diinput: <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></small>
            </td>
            <td>
              <strong><?= e($row['nama_pemesan']) ?></strong><br>
              <small class="teks-muted"><?= e($row['no_hp']) ?></small>
            </td>
            <td style="white-space:nowrap">
              <?= date('d/m/Y', $waktuTanggal) ?><br>
              <small class="teks-muted"><?= e($namaHari) ?> &middot; <?= e($labelTarif) ?></small>
            </td>
            <td>
              <div><?= (int) $row['jumlah_dewasa'] ?> dewasa &middot; <?= (int) $row['jumlah_anak'] ?> anak (<?= $totalTiketOrang ?> org)</div>
              <div class="daftar-badge">
                <?php if ($row['tiket_schmutzer']): ?>
                  <span class="badge hijau">Schmutzer</span>
                <?php endif; ?>
                <?php if ($row['tiket_satwa_anak']): ?>
                  <span class="badge kuning">Satwa Anak</span>
                <?php endif; ?>
                <?php if ((int) $row['biaya_parkir'] > 0): ?>
                  <span class="badge abu"><?= e($row['jenis_parkir']) ?> (<?= rupiah($row['biaya_parkir']) ?>)</span>
                <?php endif; ?>
              </div>
            </td>
            <td style="text-align:right;font-weight:700;white-space:nowrap"><?= rupiah($row['total_harga']) ?></td>
            <td>
              <div class="baris-aksi">
                <a class="tombol edit kecil" href="edit_pemesanan.php?id=<?= (int) $row['id'] ?>">Edit</a>
                <button
                  type="button"
                  class="tombol hapus kecil tombol-buka-hapus"
                  data-id="<?= (int) $row['id'] ?>"
                  data-kode="<?= e($row['kode_pemesanan']) ?>"
                  data-nama="<?= e($row['nama_pemesan']) ?>"
                  data-tanggal="<?= date('d/m/Y', $waktuTanggal) ?>"
                  data-total="<?= e(rupiah($row['total_harga'])) ?>"
                >Hapus</button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <div class="aksi">
    <a class="tombol garis" href="index.php">&larr; Kembali ke Beranda</a>
    <a class="tombol garis" href="tiket.php">Informasi &amp; harga tiket</a>
  </div>
</main>

<!-- POP-UP KONFIRMASI HAPUS DATA -->
<div class="modal-overlay" id="modal-hapus" hidden>
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="judul-modal-hapus">
    <div class="modal-ikon" aria-hidden="true">!</div>
    <h2 id="judul-modal-hapus">Konfirmasi hapus data</h2>
    <p>Apakah Anda yakin ingin menghapus data pemesanan berikut? Data yang sudah dihapus <strong>tidak dapat dikembalikan</strong>.</p>

    <div class="modal-detail">
      <div><span>Kode pemesanan</span><strong id="hapus-kode">-</strong></div>
      <div><span>Nama pemesan</span><strong id="hapus-nama">-</strong></div>
      <div><span>Tanggal kunjungan</span><strong id="hapus-tanggal">-</strong></div>
      <div><span>Total harga</span><strong id="hapus-total">-</strong></div>
    </div>

    <form method="post" action="data_pemesanan.php" class="modal-aksi" id="form-hapus">
      <input type="hidden" name="aksi" value="hapus">
      <input type="hidden" name="id" id="hapus-id" value="">
      <button type="button" class="tombol garis" id="tombol-batal-hapus">Batal</button>
      <button type="submit" class="tombol hapus">Ya, hapus data</button>
    </form>
  </div>
</div>

<script>
  (function () {
    const modal = document.getElementById("modal-hapus");
    const inputId = document.getElementById("hapus-id");
    const elKode = document.getElementById("hapus-kode");
    const elNama = document.getElementById("hapus-nama");
    const elTanggal = document.getElementById("hapus-tanggal");
    const elTotal = document.getElementById("hapus-total");
    const btnBatal = document.getElementById("tombol-batal-hapus");

    function bukaModal(tombol) {
      inputId.value = tombol.dataset.id;
      elKode.textContent = tombol.dataset.kode;
      elNama.textContent = tombol.dataset.nama;
      elTanggal.textContent = tombol.dataset.tanggal;
      elTotal.textContent = tombol.dataset.total;
      modal.hidden = false;
      document.body.style.overflow = "hidden";
      btnBatal.focus();
    }

    function tutupModal() {
      modal.hidden = true;
      document.body.style.overflow = "";
      inputId.value = "";
    }

    document.querySelectorAll(".tombol-buka-hapus").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        bukaModal(tombol);
      });
    });

    btnBatal.addEventListener("click", tutupModal);

    // Klik area gelap di luar kotak pop-up juga menutup pop-up
    modal.addEventListener("click", function (event) {
      if (event.target === modal) tutupModal();
    });

    // Tombol Escape pada keyboard menutup pop-up
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) tutupModal();
    });
  })();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
