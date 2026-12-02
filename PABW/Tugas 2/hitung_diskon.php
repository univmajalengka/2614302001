<?php
/**
 * Program Hitung Diskon Belanja
 * -----------------------------------------------------------
 * Aturan diskon:
 *   1. Total belanja >= Rp 100.000                -> diskon 10%
 *   2. Total belanja >= Rp  50.000 dan < 100.000  -> diskon 5%
 *   3. Total belanja <  Rp  50.000                -> tidak ada diskon
 *
 * Cara menjalankan:
 *   php -S localhost:8000   (di folder file ini)
 *   lalu buka http://localhost:8000/hitung_diskon.php
 */

declare(strict_types=1);

// ---------------------------------------------------------------
// Konstanta aturan diskon (mudah diubah di satu tempat)
// ---------------------------------------------------------------
const BATAS_DISKON_BESAR = 100000;
const BATAS_DISKON_KECIL = 50000;
const PERSEN_DISKON_BESAR = 10;
const PERSEN_DISKON_KECIL = 5;

// ---------------------------------------------------------------
// Prosedur / fungsi
// ---------------------------------------------------------------

/**
 * Menentukan persentase diskon berdasarkan total belanja.
 */
function hitungPersenDiskon(float $totalBelanja): int
{
    if ($totalBelanja >= BATAS_DISKON_BESAR) {
        return PERSEN_DISKON_BESAR;
    }
    if ($totalBelanja >= BATAS_DISKON_KECIL) {
        return PERSEN_DISKON_KECIL;
    }
    return 0;
}

/**
 * Menghitung nilai diskon (dalam rupiah) dari total belanja.
 * Fungsi inilah yang mengembalikan nilai diskon.
 */
function hitungDiskon(float $totalBelanja): float
{
    return $totalBelanja * hitungPersenDiskon($totalBelanja) / 100;
}

/**
 * Format angka menjadi rupiah, contoh: 120000 -> "Rp 120.000".
 */
function formatRupiah(float $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Mengubah input pengguna ("120.000", "120000") menjadi angka.
 * Mengembalikan null jika input kosong atau tidak valid.
 */
function bacaAngka(string $input): ?float
{
    $bersih = preg_replace('/[\s.]/', '', trim($input));
    if ($bersih === '' || !ctype_digit($bersih)) {
        return null;
    }
    return (float) $bersih;
}

// ---------------------------------------------------------------
// Proses form
// ---------------------------------------------------------------
$inputMentah = '';
$error       = '';
$hasil       = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputMentah  = (string) ($_POST['total_belanja'] ?? '');
    $totalBelanja = bacaAngka($inputMentah);

    if ($totalBelanja === null) {
        $error = 'Masukkan total belanja berupa angka, tanpa huruf atau tanda minus.';
    } else {
        $persen = hitungPersenDiskon($totalBelanja);
        $diskon = hitungDiskon($totalBelanja);

        $hasil = [
            'total'  => $totalBelanja,
            'persen' => $persen,
            'diskon' => $diskon,
            'bayar'  => $totalBelanja - $diskon,
        ];
    }
}

// Fungsi singkat untuk menghindari XSS saat menampilkan input
function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hitung Diskon Belanja</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <h1>Hitung Diskon Belanja</h1>
    <p class="sub">Masukkan total belanja untuk melihat diskon dan jumlah yang harus dibayar.</p>

    <form method="post" action="">
        <label for="total_belanja">Total belanja</label>
        <div class="field">
            <span>Rp</span>
            <input type="text" id="total_belanja" name="total_belanja"
                   inputmode="numeric" placeholder="120000" autocomplete="off"
                   value="<?= e($inputMentah) ?>" required>
        </div>
        <button type="submit">Hitung</button>
    </form>

    <?php if ($error !== ''): ?>
        <div class="error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($hasil !== null): ?>
        <section class="hasil" aria-live="polite">
            <dl>
                <div class="baris">
                    <dt>Total belanja</dt>
                    <dd><?= formatRupiah($hasil['total']) ?></dd>
                </div>
                <div class="baris diskon">
                    <dt>Diskon (<?= $hasil['persen'] ?>%)</dt>
                    <dd>− <?= formatRupiah($hasil['diskon']) ?></dd>
                </div>
                <div class="baris bayar">
                    <dt>Total yang harus dibayar</dt>
                    <dd><?= formatRupiah($hasil['bayar']) ?></dd>
                </div>
            </dl>
        </section>
    <?php endif; ?>

    <table>
        <caption>Ketentuan diskon</caption>
        <thead>
            <tr><th>Total belanja</th><th>Diskon</th></tr>
        </thead>
        <tbody>
            <tr class="<?= ($hasil['persen'] ?? null) === PERSEN_DISKON_BESAR ? 'aktif' : '' ?>">
                <td>≥ <?= formatRupiah(BATAS_DISKON_BESAR) ?></td>
                <td><?= PERSEN_DISKON_BESAR ?>%</td>
            </tr>
            <tr class="<?= ($hasil['persen'] ?? null) === PERSEN_DISKON_KECIL ? 'aktif' : '' ?>">
                <td><?= formatRupiah(BATAS_DISKON_KECIL) ?> – kurang dari <?= formatRupiah(BATAS_DISKON_BESAR) ?></td>
                <td><?= PERSEN_DISKON_KECIL ?>%</td>
            </tr>
            <tr class="<?= ($hasil !== null && $hasil['persen'] === 0) ? 'aktif' : '' ?>">
                <td>&lt; <?= formatRupiah(BATAS_DISKON_KECIL) ?></td>
                <td>Tidak ada</td>
            </tr>
        </tbody>
    </table>
</main>
</body>
</html>
