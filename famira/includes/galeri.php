<?php
// DESKRIPSI: tulis "Nama Kebaya" => "kalimatnya". Nama sama dengan nama file, tanpa angka urutan.
$deskripsi = [
    'Kebaya Brokat Maroon' => 'Brokat maroon berpadu selendang, bros, dan taburan mutiara.',
    'Kebaya Bordir Pink'  => 'Bordir bunga, bros mawar, dan lengan bertingkat yang manis.',
    'Kebaya Payet Navy' => 'Payet dan rumbai manik dengan potongan bawah yang anggun.',
    'Kebaya Modern Hitam' => 'Kerah tegak dengan untaian kristal keemasan.',
];
// Semua foto di assets/img/galeri/ otomatis tampil, urut menurut nama file.
$foto = [];
foreach (scandir(__DIR__ . '/../../assets/img/galeri') as $f) {
    if (!preg_match('/\.(webp|png|jpe?g)$/i', $f)) continue;
    $nama = ucwords(trim(str_replace(['-', '_'], ' ', preg_replace('/^\d+[-_ ]*/', '', pathinfo($f, PATHINFO_FILENAME)))));
    $kata = explode(' ', $nama);
    $foto[$f] = ['../assets/img/galeri/' . rawurlencode($f), strtoupper(end($kata)), $nama, $deskripsi[$nama] ?? 'Tersedia untuk disewa di Famira Kebaya.'];
}
uksort($foto, 'strnatcasecmp');
if (!$foto) return;
?>
<link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../famira/asset/galeri.css?v=<?= (int) @filemtime(__DIR__ . '/../asset/galeri.css') ?>">
<section class="gk" id="gk" aria-labelledby="galTitle" aria-roledescription="carousel">
  <h2 id="galTitle">Galeri Kebaya</h2>
  <div class="gk__stage">
    <div class="gk__word" aria-hidden="true"></div>
    <img class="gk__fig" alt="">
    <div class="gk__info"><b></b><p></p><a href="koleksi.php">Jelajahi Koleksi</a></div>
    <button type="button" class="gk__thumb" aria-label="Kebaya berikutnya"><span class="gk__strip"></span></button>
    <div class="gk__dots"></div>
  </div>
</section>
<script>
window.DATA_galeri_1_1 = <?= json_encode(array_values($foto), JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
</script>
<script src="../famira/asset/galeri.js?v=<?= (int) @filemtime(__DIR__ . '/../asset/galeri.js') ?>"></script>