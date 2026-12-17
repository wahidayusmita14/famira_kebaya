<?php
/*
 * Fungsi bersama untuk semua halaman Kelola Kebaya.
 * Semua query ke tabel produk / varian_produk ada di file ini,
 * jadi kalau nama kolom di database berbeda, cukup ubah di sini.
 *
 *   produk         : id_produk, nama_produk, deskripsi, harga_sewa, foto
 *   varian_produk  : id_varian, id_produk, warna, ukuran, stok
 *   detail_pemesanan: id_pemesanan, id_varian, jumlah
 */
require_once __DIR__ . "/../config.php";
header("Cache-Control: no-store");
if (empty($_SESSION["admin"])) { header("Location: login.php"); exit; }
if (empty($_SESSION["token"])) $_SESSION["token"] = bin2hex(random_bytes(32));

const STATUS_AKTIF = "'Lunas','DP 50%'";     // status pemesanan yang dianggap "masih disewa"
const STOK_TIPIS   = 2;                      // stok tersedia <= angka ini diberi tanda kuning (i)
const MAKS_FOTO    = 5 * 1024 * 1024;        // 5 MB
const FOTO_DIR     = __DIR__ . "/../assets/img/kebaya/";
const FOTO_URL     = "../assets/img/kebaya/";
const DAFTAR_UKURAN = ["S", "M", "L", "XL", "XXL"];
const MAKS_NAMA_WARNA = 25;                  // panjang maksimal nama warna yang diketik admin

function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
function kode($id) { return sprintf("T%03d", $id); }
function rupiah($n) { return "Rp " . number_format((float) $n, 0, ",", "."); }
function tglPanjang($t) {
    $bln = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
    $w = strtotime((string) $t);
    return $w ? date("j", $w) . " " . $bln[date("n", $w) - 1] . " " . date("Y", $w) : "-";
}

/* ===== Pesan sekali tampil & CSRF ===== */
function setPesan($teks, $jenis = "sukses") { $_SESSION["pesan_kebaya"] = [$jenis, $teks]; }
function ambilPesan() {
    $p = $_SESSION["pesan_kebaya"] ?? null;
    unset($_SESSION["pesan_kebaya"]);
    return $p;
}
function tokenValid() {
    $t = $_POST["token"] ?? "";
    return is_string($t) && hash_equals($_SESSION["token"], $t);
}

/* ===== Warna =====
 * Kolom varian_produk.warna menyimpan "<nama warna>|<#HEX>", contoh: "Putih|#FFFFFF".
 * Nama warna diketik sendiri oleh admin; kode HEX hanya dipakai untuk bulatan contoh warna.
 * Data lama yang isinya hanya "#HEX" tetap terbaca (namanya ditebak dari kode warnanya).
 */
function gabungWarna($nama, $hex) { return $nama . "|" . strtoupper($hex); }
function rapikanNama($nama) {
    $r = preg_replace('/\s+/u', " ", trim((string) $nama));
    return $r === null ? trim((string) $nama) : $r;
}
function kunciWarna($nama) { return mb_strtolower(rapikanNama($nama)); }

/** Mengembalikan [nama warna, kode hex] dari isi kolom warna. */
function pecahWarna($tersimpan) {
    $s = trim((string) $tersimpan);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $s)) return [namaWarnaTerdekat($s), strtoupper($s)];
    if (preg_match('/^(.+)\|(#[0-9a-fA-F]{6})$/su', $s, $m) && trim($m[1]) !== "") return [trim($m[1]), strtoupper($m[2])];
    return [$s !== "" ? $s : namaWarnaTerdekat("#CCCCCC"), "#CCCCCC"];
}
function warnaAman($tersimpan) { return pecahWarna($tersimpan)[1]; }   // kode hex untuk bulatan warna
function namaWarna($tersimpan) { return pecahWarna($tersimpan)[0]; }   // nama warna untuk ditampilkan

/** Pesan galat bila nama/kode warna dari form tidak valid; string kosong bila valid. */
function galatWarna($nama, $hex) {
    if ($nama === "" || !mb_check_encoding($nama, "UTF-8") || mb_strlen($nama) > MAKS_NAMA_WARNA)
        return "Nama warna wajib diisi, maksimal " . MAKS_NAMA_WARNA . " karakter.";
    if (strpos($nama, "|") !== false || preg_match('/[\x00-\x1F\x7F]/', $nama))
        return "Nama warna tidak boleh mengandung tanda |.";
    if (!preg_match('/^#[0-9A-F]{6}$/', $hex))
        return "Contoh warna tidak valid. Pilih warna dengan color picker.";
    return "";
}
/** Jumlah karakter yang muat di kolom varian_produk.warna (0 bila tidak dapat dibaca). */
function batasKolomWarna($conn) {
    try {
        $r = $conn->query("SELECT CHARACTER_MAXIMUM_LENGTH AS p FROM INFORMATION_SCHEMA.COLUMNS
                           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'varian_produk' AND COLUMN_NAME = 'warna' LIMIT 1");
        $b = $r ? $r->fetch_assoc() : null;
        return $b && $b["p"] !== null ? (int) $b["p"] : 0;
    } catch (Throwable $ex) { error_log($ex->getMessage()); return 0; }
}
function pesanKolomWarna($batas) {
    return "Kolom warna di database hanya muat $batas karakter. Jalankan sekali di phpMyAdmin: "
         . "ALTER TABLE varian_produk MODIFY warna VARCHAR(40);";
}
/** Tebakan nama warna terdekat dari kode hex (hanya untuk data lama yang belum punya nama). */
function namaWarnaTerdekat($hex) {
    $daftar = [
        "Hitam" => "#000000", "Putih" => "#FFFFFF", "Abu-abu" => "#808080", "Merah" => "#E53935",
        "Maroon" => "#800000", "Merah Muda" => "#FF8FB8", "Pink" => "#FF4D94", "Fuchsia" => "#C2185B",
        "Oranye" => "#FB8C00", "Kuning" => "#FDD835", "Emas" => "#D4AF37", "Krem" => "#F5E6C8",
        "Coklat" => "#6D4C41", "Hijau" => "#43A047", "Hijau Muda" => "#88FB54", "Hijau Tua" => "#1B5E20",
        "Tosca" => "#00A8A0", "Biru" => "#1E66F5", "Biru Muda" => "#90C3FE", "Navy" => "#0D1B4C",
        "Ungu" => "#7B1FA2", "Lavender" => "#C9A8F0", "Peach" => "#FFCBA4", "Salem" => "#FA8072",
    ];
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $hex)) $hex = "#CCCCCC";
    [$r, $g, $b] = sscanf($hex, "#%02x%02x%02x");
    $terbaik = "Hitam"; $jarak = PHP_INT_MAX;
    foreach ($daftar as $nama => $h) {
        [$r2, $g2, $b2] = sscanf($h, "#%02x%02x%02x");
        $rata = ($r + $r2) / 2;   // jarak warna berbobot (lebih dekat dengan persepsi mata)
        $d = (2 + $rata / 256) * ($r - $r2) ** 2 + 4 * ($g - $g2) ** 2 + (2 + (255 - $rata) / 256) * ($b - $b2) ** 2;
        if ($d < $jarak) { $jarak = $d; $terbaik = $nama; }
    }
    return $terbaik;
}

/* ===== Foto ===== */
function fotoUrl($nama) { return $nama ? FOTO_URL . rawurlencode(basename($nama)) : ""; }
function hapusFoto($nama) {
    if (!$nama) return;
    $path = FOTO_DIR . basename($nama);
    if (is_file($path)) @unlink($path);
}
/** Mengembalikan nama file baru, null bila tidak ada file, atau null + $galat bila gagal. */
function unggahFoto(array $f, &$galat) {
    $kode = $f["error"] ?? UPLOAD_ERR_NO_FILE;
    if ($kode === UPLOAD_ERR_NO_FILE) return null;
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) { $galat = "Ukuran foto terlalu besar (maksimal 5 MB)."; return null; }
    if ($kode !== UPLOAD_ERR_OK) { $galat = "Foto gagal diunggah. Coba lagi."; return null; }
    if ($f["size"] > MAKS_FOTO) { $galat = "Ukuran foto maksimal 5 MB."; return null; }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f["tmp_name"]);
    $ekstensi = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"][$mime] ?? null;
    if (!$ekstensi || !@getimagesize($f["tmp_name"])) { $galat = "Format foto harus JPG, PNG, atau WEBP."; return null; }

    if (!is_dir(FOTO_DIR) && !@mkdir(FOTO_DIR, 0755, true)) { $galat = "Folder foto tidak dapat dibuat di server."; return null; }
    $nama = "kebaya_" . bin2hex(random_bytes(8)) . "." . $ekstensi;
    if (!@move_uploaded_file($f["tmp_name"], FOTO_DIR . $nama)) { $galat = "Foto gagal disimpan di server."; return null; }
    return $nama;
}

/* ===== Query ===== */
function ambilVarian($conn, $id) {
    $q = $conn->prepare("SELECT v.id_varian, v.id_produk, v.warna, v.ukuran, v.stok_total AS stok, v.stok_tersedia,
                                p.nama_produk, p.deskripsi, p.harga_sewa, p.gambar AS foto
                         FROM varian_produk v JOIN produk p ON p.id_produk = v.id_produk
                         WHERE v.id_varian = ? LIMIT 1");
    $q->bind_param("i", $id);
    $q->execute();
    return $q->get_result()->fetch_assoc() ?: null;
}
/** Jumlah kebaya yang sedang disewa per varian: [id_varian => jumlah]. */
function jumlahDisewa($conn) {
    $hasil = [];
    try {
        $r = $conn->query("SELECT d.id_varian, SUM(d.jumlah) AS total
                           FROM detail_pemesanan d JOIN pemesanan p ON p.id_pemesanan = d.id_pemesanan
                           WHERE p.status_pemesanan IN (" . STATUS_AKTIF . ") AND p.tgl_pengembalian >= CURDATE()
                           GROUP BY d.id_varian");
        foreach ($r as $baris) $hasil[(int) $baris["id_varian"]] = (int) $baris["total"];
    } catch (Throwable $ex) { error_log($ex->getMessage()); }
    return $hasil;
}
function daftarSewa($conn, $idVarian) {
    $q = $conn->prepare("SELECT p.tgl_mulai_sewa, p.tgl_pengembalian, pl.nama_lengkap, d.jumlah
                         FROM detail_pemesanan d
                         JOIN pemesanan p ON p.id_pemesanan = d.id_pemesanan
                         JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                         WHERE d.id_varian = ? AND p.status_pemesanan IN (" . STATUS_AKTIF . ")
                           AND p.tgl_pengembalian >= CURDATE()
                         ORDER BY p.tgl_mulai_sewa, p.id_pemesanan");
    $q->bind_param("i", $idVarian);
    $q->execute();
    return $q->get_result()->fetch_all(MYSQLI_ASSOC);
}
function varianKembar($conn, $idProduk, $namaWarna, $ukuran, $kecuali = 0) {
    $q = $conn->prepare("SELECT warna FROM varian_produk WHERE id_produk = ? AND ukuran = ? AND id_varian <> ?");
    $q->bind_param("isi", $idProduk, $ukuran, $kecuali);
    $q->execute();
    $cari = kunciWarna($namaWarna);
    foreach ($q->get_result() as $baris) {
        if (kunciWarna(namaWarna($baris["warna"])) === $cari) return true;
    }
    return false;
}
function namaVarian($v) {
    return $v["nama_produk"] . " - " . namaWarna($v["warna"]) . " (" . $v["ukuran"] . ")";
}

/* ===== Tampilan bersama ===== */
function ikonK($n) {
    $p = [
        "pensil"  => '<path d="M4 20h4L19 9l-4-4L4 16zM14 6l4 4"/>',
        "mata"    => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3" fill="currentColor"/>',
        "sampah"  => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        "plus"    => '<path d="M12 5v14M5 12h14"/>',
        "panah"   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        "tutup"   => '<path d="M6 6l12 12M18 6L6 18"/>',
        "bawah"   => '<path d="M6 9l6 6 6-6"/>',
        "info"    => '<path d="M12 11v6" stroke-linecap="round"/><circle cx="12" cy="7" r="1.2" fill="currentColor"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . $p[$n] . '</svg>';
}

/** Sidebar yang sama persis, hanya menu "Kelola Kebaya" dibuat aktif di halaman detail/edit/tambah. */
function tampilSidebar() {
    ob_start();
    include __DIR__ . "/sidebar.php";
    echo str_replace('<a href="kelola_kebaya.php" class="">', '<a href="kelola_kebaya.php" class="aktif">', ob_get_clean());
}
function kepalaHalaman($judul, $sub = "", $kanan = "") {
    echo '<header class="kepala-kebaya"><div><h1>' . e($judul) . '</h1>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div>'
       . ($kanan ?: '<a class="akun" href="profil.php"><b class="avatar">A</b><div>' . e($_SESSION["admin"]) . '<small>Administrator</small></div></a>')
       . '</header>';
}
function tampilPesan() {
    if ($p = ambilPesan()) echo '<p class="pesan-kebaya ' . e($p[0]) . '" role="status">' . e($p[1]) . '</p>';
}
function kepalaHtml($judul) { ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | Famira Kebaya</title>
  <link href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="dashboard.css">
  <link rel="stylesheet" href="kebaya.css?v=<?= (int) @filemtime(__DIR__ . "/kebaya.css") ?>">
</head>
<body>
<?php }

/* ===== Isi form tambah & edit ===== */
function formKebaya($nilai, $fotoSaatIni, $labelStok, $teksSimpan) {
$hex = warnaAman($nilai["hex"]);
$daftarUkuran = DAFTAR_UKURAN;
if ($nilai["ukuran"] !== "" && !in_array($nilai["ukuran"], $daftarUkuran, true)) $daftarUkuran[] = $nilai["ukuran"];
$presetWarna = ["Hitam" => "#000000", "Putih" => "#FFFFFF", "Merah" => "#E53935", "Maroon" => "#800000",
                "Pink" => "#FF4D94", "Merah muda" => "#FF8FB8", "Kuning" => "#FDD835", "Emas" => "#D4AF37",
                "Hijau" => "#43A047", "Biru" => "#1E66F5", "Navy" => "#0D1B4C", "Ungu" => "#7B1FA2",
                "Coklat" => "#6D4C41", "Krem" => "#F5E6C8"];
?>
<h2 class="judul-form">Informasi Kebaya</h2>
<div class="baris-dua">
  <label class="isian">Nama kebaya
    <input type="text" name="nama" value="<?= e($nilai["nama"]) ?>" placeholder="Masukkan nama kebaya" maxlength="50" required>
  </label>
  <label class="isian">Harga sewa (Rp)
    <input type="text" name="harga" value="<?= e($nilai["harga"]) ?>" placeholder="Masukkan harga sewa" inputmode="numeric" data-rupiah required>
  </label>
</div>

<div class="isian">
  <span class="label-teks">Foto Kebaya</span>
  <label class="berkas">
    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
    <span class="berkas-btn">Pilih File</span>
    <span class="berkas-nama" data-kosong="Belum ada file dipilih"><?= $fotoSaatIni ? e($fotoSaatIni) : "Belum ada file dipilih" ?></span>
  </label>
  <small class="petunjuk">Format JPG/PNG/WEBP, maksimal 5 MB.<?= $fotoSaatIni ? " Kosongkan jika tidak ingin mengganti foto." : "" ?></small>
  <img class="pratinjau" alt="Pratinjau foto kebaya" <?= $fotoSaatIni ? 'src="' . e(fotoUrl($fotoSaatIni)) . '"' : "hidden" ?>>
</div>

<label class="isian">Deskripsi kebaya
  <textarea name="deskripsi" rows="3" maxlength="2000" placeholder="Masukkan deskripsi kebaya"><?= e($nilai["deskripsi"]) ?></textarea>
</label>

<h2 class="judul-form">Varian Kebaya</h2>
<div class="baris-varian">
  <div class="isian">
    <label class="label-teks" for="warnaNama">Warna</label>
    <div class="cp" data-nilai="<?= e($hex) ?>">
      <input type="hidden" name="hex" value="<?= e($hex) ?>" class="cp-nilai">
      <div class="cp-baris">
        <button type="button" class="cp-trigger" aria-haspopup="dialog" aria-expanded="false" aria-label="Pilih contoh tampilan warna">
          <span class="cp-contoh" style="background:<?= e($hex) ?>"></span>
          <?= ikonK("bawah") ?>
        </button>
        <input type="text" id="warnaNama" name="warna" class="cp-nama" value="<?= e($nilai["warna"]) ?>" placeholder="Warna" maxlength="<?= MAKS_NAMA_WARNA ?>" autocomplete="off" required>
      </div>
      <div class="cp-pop" role="dialog" aria-label="Pilih contoh warna" hidden>
        <div class="cp-sv" tabindex="0" aria-label="Pilih kecerahan dan saturasi warna (gunakan tombol panah)"><i class="cp-sv-titik"></i></div>
        <input type="range" class="cp-hue" min="0" max="360" step="1" value="0" aria-label="Pilih jenis warna">
        <div class="cp-preset" role="group" aria-label="Warna cepat">
          <?php foreach ($presetWarna as $namaP => $kodeP): ?><button type="button" data-warna="<?= e($kodeP) ?>" style="background:<?= e($kodeP) ?>" title="<?= e($namaP) ?>" aria-label="Warna <?= e($namaP) ?>"></button><?php endforeach ?>
        </div>
      </div>
    </div>
  </div>

  <label class="isian">Ukuran
    <select name="ukuran" required>
      <option value="" disabled <?= $nilai["ukuran"] === "" ? "selected" : "" ?>>Ukuran</option>
      <?php foreach ($daftarUkuran as $u): ?>
        <option value="<?= e($u) ?>" <?= $nilai["ukuran"] === $u ? "selected" : "" ?>><?= e($u) ?></option>
      <?php endforeach ?>
    </select>
  </label>

  <label class="isian"><?= e($labelStok) ?>
    <input type="number" name="stok" value="<?= e($nilai["stok"]) ?>" min="0" max="9999" step="1" inputmode="numeric" required>
  </label>
</div>

<div class="aksi-form">
  <a class="btn-garis" href="kelola_kebaya.php">Batal</a>
  <button type="submit" class="btn-penuh"><?= e($teksSimpan) ?></button>
</div>
<?php }

/* ===== Pop-up konfirmasi hapus ===== */
function modalHapus() { ?>
<div class="modal-latar" id="modalHapus" hidden>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalJudul" aria-describedby="modalIsi">
    <button type="button" class="modal-tutup" data-tutup aria-label="Tutup"><?= ikonK("tutup") ?></button>
    <span class="modal-ikon"><?= ikonK("sampah") ?></span>
    <h2 id="modalJudul">Hapus Kebaya</h2>
    <p id="modalIsi">Apakah anda yakin ingin menghapus <b data-nama>kebaya ini</b>? Data yang dihapus tidak dapat dikembalikan.</p>
    <form method="post" action="kelola_kebaya.php">
      <input type="hidden" name="token" value="<?= e($_SESSION["token"]) ?>">
      <input type="hidden" name="id" value="">
      <div class="modal-garis"></div>
      <div class="modal-tombol">
        <button type="button" class="btn-garis" data-tutup>Batal</button>
        <button type="submit" class="btn-penuh">Hapus</button>
      </div>
    </form>
  </div>
</div>
<?php }

/* ===== JavaScript halaman kebaya ===== */
function skripKebaya() {
    echo "<script>\n" . <<<'JS'
/* Interaksi halaman Kelola Kebaya: pop-up hapus, input foto, format rupiah, color picker */
(function () {
  "use strict";

  /* ---------- Pop-up hapus ---------- */
  var modal = document.getElementById("modalHapus");
  if (modal) {
    var terakhir = null;
    var form = modal.querySelector("form");
    var tutup = function () {
      modal.hidden = true;
      document.body.classList.remove("modal-buka");
      form.querySelector("[type=submit]").disabled = false;
      if (terakhir) terakhir.focus();
    };
    document.querySelectorAll("[data-hapus]").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        terakhir = tombol;
        form.elements.id.value = tombol.dataset.hapus;
        modal.querySelector("[data-nama]").textContent = tombol.dataset.nama || "kebaya ini";
        modal.hidden = false;
        document.body.classList.add("modal-buka");
        modal.querySelector(".btn-garis").focus();
      });
    });
    modal.addEventListener("click", function (ev) {
      if (ev.target === modal || ev.target.closest("[data-tutup]")) tutup();
    });
    document.addEventListener("keydown", function (ev) {
      if (modal.hidden) return;
      if (ev.key === "Escape") tutup();
      if (ev.key === "Tab") {   // fokus tidak keluar dari pop-up
        var el = modal.querySelectorAll("button");
        var awal = el[0], akhir = el[el.length - 1];
        if (ev.shiftKey && document.activeElement === awal) { ev.preventDefault(); akhir.focus(); }
        else if (!ev.shiftKey && document.activeElement === akhir) { ev.preventDefault(); awal.focus(); }
      }
    });
    form.addEventListener("submit", function () { form.querySelector("[type=submit]").disabled = true; });
  }

  /* ---------- Input foto + pratinjau ---------- */
  var berkas = document.querySelector(".berkas input[type=file]");
  if (berkas) {
    var namaEl = document.querySelector(".berkas-nama");
    var gambar = document.querySelector(".pratinjau");
    var awalNama = namaEl.textContent, awalSrc = gambar.getAttribute("src"), url = null;
    berkas.addEventListener("change", function () {
      if (url) URL.revokeObjectURL(url);
      var f = berkas.files[0];
      if (!f) {
        namaEl.textContent = awalNama;
        if (awalSrc) gambar.src = awalSrc; else gambar.hidden = true;
        return;
      }
      namaEl.textContent = f.name;
      url = URL.createObjectURL(f);
      gambar.src = url;
      gambar.hidden = false;
    });
  }

  /* ---------- Format harga: 75000 -> Rp 75.000 ---------- */
  document.querySelectorAll("[data-rupiah]").forEach(function (el) {
    var format = function () {
      var angka = el.value.replace(/\D/g, "").replace(/^0+(?=\d)/, "");
      el.value = angka ? "Rp " + angka.replace(/\B(?=(\d{3})+(?!\d))/g, ".") : "";
    };
    el.addEventListener("input", format);
    format();
  });

  /* ---------- Color picker ---------- */
  function hsvKeRgb(h, s, v) {
    var f = function (n) {
      var k = (n + h / 60) % 6;
      return Math.round(255 * (v - v * s * Math.max(0, Math.min(k, 4 - k, 1))));
    };
    return [f(5), f(3), f(1)];
  }
  function rgbKeHsv(r, g, b) {
    r /= 255; g /= 255; b /= 255;
    var mx = Math.max(r, g, b), mn = Math.min(r, g, b), d = mx - mn, h = 0;
    if (d) {
      if (mx === r) h = ((g - b) / d) % 6;
      else if (mx === g) h = (b - r) / d + 2;
      else h = (r - g) / d + 4;
      h *= 60; if (h < 0) h += 360;
    }
    return [h, mx ? d / mx : 0, mx];
  }
  function hex(rgb) { return "#" + rgb.map(function (n) { return ("0" + n.toString(16)).slice(-2); }).join("").toUpperCase(); }
  function bacaHex(t) {
    t = t.trim();
    if (t[0] !== "#") t = "#" + t;
    if (/^#[0-9a-f]{3}$/i.test(t)) t = "#" + t.slice(1).replace(/./g, "$&$&");
    return /^#[0-9a-f]{6}$/i.test(t) ? [1, 3, 5].map(function (i) { return parseInt(t.substr(i, 2), 16); }) : null;
  }

  /* Nama warna umum -> kode warna (huruf besar/kecil tidak berpengaruh) */
  var WARNA_NAMA = {
    "hitam": "#000000", "putih": "#FFFFFF", "abu-abu": "#808080", "abu": "#808080", "silver": "#C0C0C0",
    "merah": "#E53935", "maroon": "#800000", "marun": "#800000",
    "pink": "#FF4D94", "merah muda": "#FF8FB8", "fuchsia": "#C2185B",
    "oranye": "#FB8C00", "orange": "#FB8C00", "kuning": "#FDD835", "emas": "#D4AF37", "gold": "#D4AF37",
    "krem": "#F5E6C8", "cream": "#F5E6C8", "coklat": "#6D4C41", "cokelat": "#6D4C41",
    "hijau": "#43A047", "hijau muda": "#88FB54", "hijau tua": "#1B5E20", "tosca": "#00A8A0",
    "biru": "#1E66F5", "biru muda": "#90C3FE", "biru tua": "#0D1B4C", "navy": "#0D1B4C",
    "ungu": "#7B1FA2", "lavender": "#C9A8F0", "peach": "#FFCBA4", "salem": "#FA8072"
  };

  document.querySelectorAll(".cp").forEach(function (cp) {
    var nilai = cp.querySelector(".cp-nilai"), trigger = cp.querySelector(".cp-trigger"),
        pop = cp.querySelector(".cp-pop"), sv = cp.querySelector(".cp-sv"),
        titik = cp.querySelector(".cp-sv-titik"), hue = cp.querySelector(".cp-hue"),
        contoh = cp.querySelectorAll(".cp-contoh");
    var hsv = rgbKeHsv.apply(null, bacaHex(nilai.value) || [204, 204, 204]);

    function tampil(awal) {
      if (!awal) {   // render pertama tidak menimpa nilai dari server
        var h = hex(hsvKeRgb(hsv[0], hsv[1], hsv[2]));
        nilai.value = h;
        contoh.forEach(function (c) { c.style.background = h; });
      }
      sv.style.setProperty("--h", hsv[0]);
      hue.value = Math.round(hsv[0]);
      titik.style.left = hsv[1] * 100 + "%";
      titik.style.top = (1 - hsv[2]) * 100 + "%";
    }
    function atur(h) {
      var rgb = bacaHex(h);
      if (!rgb) return false;
      var baru = rgbKeHsv(rgb[0], rgb[1], rgb[2]);
      if (baru[1] === 0 || baru[2] === 0) baru[0] = hsv[0];   // abu-abu/hitam: pertahankan hue
      hsv = baru;
      return true;
    }

    function geser(ev) {
      var k = sv.getBoundingClientRect();
      hsv[1] = Math.min(1, Math.max(0, (ev.clientX - k.left) / k.width));
      hsv[2] = 1 - Math.min(1, Math.max(0, (ev.clientY - k.top) / k.height));
      tampil();
    }
    sv.addEventListener("pointerdown", function (ev) {
      sv.setPointerCapture(ev.pointerId);
      geser(ev);
      sv.onpointermove = geser;
    });
    sv.addEventListener("pointerup", function () { sv.onpointermove = null; });
    sv.addEventListener("pointercancel", function () { sv.onpointermove = null; });
    sv.addEventListener("keydown", function (ev) {
      var langkah = ev.shiftKey ? 0.1 : 0.02, ada = true;
      if (ev.key === "ArrowLeft") hsv[1] = Math.max(0, hsv[1] - langkah);
      else if (ev.key === "ArrowRight") hsv[1] = Math.min(1, hsv[1] + langkah);
      else if (ev.key === "ArrowUp") hsv[2] = Math.min(1, hsv[2] + langkah);
      else if (ev.key === "ArrowDown") hsv[2] = Math.max(0, hsv[2] - langkah);
      else ada = false;
      if (ada) { ev.preventDefault(); tampil(); }
    });
    hue.addEventListener("input", function () { hsv[0] = +hue.value; tampil(); });
    cp.querySelectorAll(".cp-preset button").forEach(function (b) {
      b.addEventListener("click", function () { atur(b.dataset.warna); tampil(); });
    });

    /* Pop-up warna selalu membuka ke ATAS. */
    function buka(ya) {
      pop.hidden = !ya;
      trigger.setAttribute("aria-expanded", ya ? "true" : "false");
      if (ya) sv.focus({ preventScroll: true });
    }
    trigger.addEventListener("click", function () { buka(pop.hidden); });
    document.addEventListener("pointerdown", function (ev) { if (!pop.hidden && !cp.contains(ev.target)) buka(false); });
    cp.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && !pop.hidden) { buka(false); trigger.focus(); } });

    /* Ketik nama warna (mis. "Biru") -> color picker otomatis ikut ke warna itu */
    var kolomNama = cp.querySelector(".cp-nama");
    if (kolomNama) {
      kolomNama.addEventListener("input", function () {
        var kode = WARNA_NAMA[kolomNama.value.replace(/\s+/g, " ").trim().toLowerCase()];
        if (kode && atur(kode)) tampil();
      });
    }

    tampil(true);
  });
})();
JS
    . "\n</script>\n</body>\n</html>";
}
