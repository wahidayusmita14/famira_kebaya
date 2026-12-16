<?php
// detail_transaksi.php - detail satu transaksi (data dari database)
require "../config.php";
require "fungsi.php";

// Proses ganti status dari dropdown (disimpan ke database, lalu halaman dimuat ulang)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_post = (int)($_GET["id"] ?? 0);
    $status  = $_POST["status"] ?? "";
    try {
        mysqli_begin_transaction($conn);
        simpan_status($conn, $id_post, $status);
        mysqli_commit($conn);
        set_pesan("sukses", "Status transaksi " . kode_transaksi($id_post) . " diubah menjadi $status.");
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_pesan("error", "Gagal mengubah status: " . $ex->getMessage());
    }
    header("Location: detail_transaksi.php?id=$id_post");
    exit;
}

$id = (int)(isset($_GET["id"]) ? $_GET["id"] : 0);

// Buat nota otomatis kalau ada pembayaran yang sudah ada buktinya
buat_nota_otomatis($conn);

// Data transaksi + pelanggan
$t = ambil_satu($conn, "SELECT p.*, pl.nama_lengkap, pl.email, pl.no_hp, pl.alamat
    FROM pemesanan p
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    WHERE p.id_pemesanan = $id");

if (!$t) {
    set_pesan("error", "Transaksi tidak ditemukan.");
    header("Location: kelola_transaksi.php");
    exit;
}

// Kebaya yang disewa
$detail = ambil_semua($conn, "SELECT d.*, pr.nama_produk, pr.gambar, v.warna, v.ukuran
    FROM detail_pemesanan d
    JOIN varian_produk v ON v.id_varian = d.id_varian
    JOIN produk pr ON pr.id_produk = v.id_produk
    WHERE d.id_pemesanan = $id
    ORDER BY d.id_detail");

// Pembayaran & nota terakhir
$bayar = ambil_satu($conn, "SELECT * FROM pembayaran WHERE id_pemesanan = $id ORDER BY id_pembayaran DESC LIMIT 1");
$nota  = ambil_satu($conn, "SELECT n.file_nota FROM nota n
    JOIN pembayaran pb ON pb.id_pembayaran = n.id_pembayaran
    WHERE pb.id_pemesanan = $id ORDER BY n.id_nota DESC LIMIT 1");

$kode = kode_transaksi($id);
$sisa = $t["total_harga"] - $t["total_dp"];

// Status keseluruhan kebaya: Selesai (semua selesai), Berlangsung (ada yang berlangsung), selain itu Belum Diambil
$status_semua = "Belum Diambil";
if (count($detail) > 0) {
    $jumlah_selesai = 0;
    $ada_berlangsung = false;
    foreach ($detail as $d) {
        if ($d["status_kebaya"] === "Selesai") $jumlah_selesai++;
        if ($d["status_kebaya"] === "Berlangsung") $ada_berlangsung = true;
    }
    if ($jumlah_selesai === count($detail)) $status_semua = "Selesai";
    elseif ($ada_berlangsung) $status_semua = "Berlangsung";
}

$file_ktp   = $t["foto_ktp"];
$file_bukti = $bayar ? $bayar["bukti_pembayaran"] : "";
$file_nota  = $nota ? $nota["file_nota"] : "";
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Detail Transaksi | Famira Kebaya</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="transaksi.css" />
  </head>
  <body>
    <?php sprite_ikon(); include "sidebar.php"; ?>

    <main>
      <header class="page-head">
        <div>
          <h1>Detail Transaksi <?= $kode ?></h1>
          <a class="btn-kembali" href="edit_transaksi.php?id=<?= $id ?>"
            >Edit Transaksi
            <svg class="ikon" aria-hidden="true"><use href="#i-arrow" /></svg
          ></a>
        </div>
        <div class="topbar">
          <button type="button" class="icon-btn" aria-label="Notifikasi">
            <svg class="ikon" aria-hidden="true"><use href="#i-bell" /></svg>
          </button>
          <div class="akun">
            <b class="avatar">A</b>
            <div>Admin<small>Administrator</small></div>
          </div>
        </div>
      </header>

      <?php tampil_pesan(); ?>

      <div class="detail-grid">
        <!-- Identitas penyewa & jadwal sewa -->
        <section class="panel" aria-labelledby="judul-identitas">
          <h2 class="panel-judul" id="judul-identitas">
            <svg class="ikon" aria-hidden="true"><use href="#i-orang" /></svg>Detail identitas penyewa &amp; jadwal sewa
          </h2>

          <div class="info-grid">
            <div class="info-item">
              <svg class="ikon" aria-hidden="true"><use href="#i-orang" /></svg>
              <div><small>Nama Pelanggan</small><strong><?= e($t["nama_lengkap"]) ?></strong></div>
            </div>
            <div class="info-item">
              <svg class="ikon" aria-hidden="true"><use href="#i-telp" /></svg>
              <div><small>Nomor HP</small><strong><?= e($t["no_hp"]) ?></strong></div>
            </div>
            <div class="info-item">
              <svg class="ikon" aria-hidden="true"><use href="#i-surel" /></svg>
              <div><small>Email</small><strong><?= e($t["email"]) ?></strong></div>
            </div>

            <div class="info-item">
              <svg class="ikon" aria-hidden="true"><use href="#i-kalender" /></svg>
              <div><small>Tgl Transaksi</small><strong><?= tgl($t["tgl_pemesanan"]) ?></strong></div>
            </div>
            <div class="info-item">
              <svg class="ikon" aria-hidden="true"><use href="#i-kalender" /></svg>
              <div><small>Tgl Mulai Sewa</small><strong><?= tgl($t["tgl_mulai_sewa"]) ?></strong></div>
            </div>
            <div class="info-item">
              <svg class="ikon" aria-hidden="true"><use href="#i-kalender" /></svg>
              <div><small>Tgl Kembali</small><strong><?= tgl($t["tgl_pengembalian"]) ?></strong></div>
            </div>

            <div class="info-item lebar">
              <svg class="ikon" aria-hidden="true"><use href="#i-lokasi" /></svg>
              <div><small>Alamat lengkap</small><strong><?= $t["alamat"] ? e($t["alamat"]) : "-" ?></strong></div>
            </div>
          </div>

          <div class="berkas-grid">
            <div class="berkas">
              Foto KTP
              <img src="<?= e(file_url($file_ktp, FOLDER_KTP, "https://placehold.co/82x46?text=KTP")) ?>" width="82" height="46" alt="Foto KTP <?= e($t["nama_lengkap"]) ?>" />
              <?php if ($file_ktp): ?>
                <a class="btn-lihat" href="<?= e(file_url($file_ktp, FOLDER_KTP)) ?>" target="_blank" rel="noopener">
                  <svg class="ikon" aria-hidden="true"><use href="#i-eye" /></svg>Lihat Foto KTP
                </a>
              <?php else: ?><span class="kosong">Belum ada file</span><?php endif; ?>
            </div>
            <div class="berkas">
              Bukti Transaksi
              <img src="<?= e(file_url($file_bukti, FOLDER_BUKTI, "https://placehold.co/82x46?text=Bukti")) ?>" width="82" height="46" alt="Bukti transaksi" />
              <?php if ($file_bukti): ?>
                <a class="btn-lihat" href="<?= e(file_url($file_bukti, FOLDER_BUKTI)) ?>" target="_blank" rel="noopener">
                  <svg class="ikon" aria-hidden="true"><use href="#i-eye" /></svg>Lihat Bukti
                </a>
              <?php else: ?><span class="kosong">Belum ada file</span><?php endif; ?>
            </div>
            <div class="berkas">
              Nota
              <img src="https://placehold.co/82x46?text=Nota" width="82" height="46" alt="Nota" />
              <?php if ($file_nota): ?>
                <a class="btn-lihat" href="<?= e(file_url($file_nota, FOLDER_NOTA)) ?>" target="_blank" rel="noopener">
                  <svg class="ikon" aria-hidden="true"><use href="#i-eye" /></svg>Lihat Nota
                </a>
              <?php else: ?><span class="kosong">Belum ada file</span><?php endif; ?>
            </div>
          </div>
        </section>

        <!-- Metode, status, dan total -->
        <aside class="samping">
          <section class="panel panel-putih" aria-labelledby="judul-metode">
            <h2 class="panel-judul kecil" id="judul-metode">
              <svg class="ikon" aria-hidden="true"><use href="#i-bunga" /></svg>Metode &amp; Status Sewa
            </h2>

            <!-- Ganti status di sini -> otomatis tersimpan ke database -->
            <form method="post" action="detail_transaksi.php?id=<?= $id ?>">
              <label class="label-kecil" for="status">Status Transaksi:</label>
              <select class="pilih-status penuh" id="status" name="status" onchange="this.form.submit()">
                <?php foreach (["Belum Bayar", "DP 50%", "Lunas"] as $s): ?>
                  <option value="<?= e($s) ?>" <?= $t["status_pemesanan"] === $s ? "selected" : "" ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
            </form>

            <span class="label-kecil">Metode Pembayaran :</span>
            <div class="kotak-metode">
              <svg class="ikon" aria-hidden="true"><use href="#i-dompet" /></svg>
              <?= $bayar ? e(ucfirst($bayar["metode"])) : "-" ?>
            </div>

            <div class="dp-grid">
              <div><b>Jumlah DP :</b><span><?= rupiah($t["total_dp"]) ?></span></div>
              <div><b>Sisa Bayar :</b><span><?= rupiah($sisa) ?></span></div>
            </div>
          </section>

          <div class="total-kartu">
            <svg class="ikon" aria-hidden="true"><use href="#i-dompet" /></svg>
            <small>Total Transaksi</small>
            <strong><?= rupiah($t["total_harga"]) ?></strong>
          </div>
        </aside>

        <!-- Rincian kebaya yang disewa -->
        <section class="panel lebar" aria-labelledby="judul-rincian">
          <div class="rincian-head">
            <div>
              <h2 id="judul-rincian">Rincian Kebaya yang disewa</h2>
              <p>Tampilan detail kebaya yang disewa, ukuran, jumlah pesanan, dan subtotal</p>
            </div>
            <span class="badge <?= kelas_badge($status_semua) ?>"><?= e($status_semua) ?></span>
          </div>

          <div class="tabel-kartu lembut">
            <div class="tabel-geser" tabindex="0" role="region" aria-label="Rincian kebaya, geser ke samping jika tabel terpotong">
              <table class="tabel tabel-rincian">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Foto<br />Kebaya</th>
                    <th>Nama Kebaya</th>
                    <th>Warna</th>
                    <th>Ukuran</th>
                    <th>Jumlah</th>
                    <th>Harga satuan</th>
                    <th>Subtotal</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($detail) === 0): ?>
                    <tr><td colspan="8">Tidak ada kebaya pada transaksi ini.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($detail as $no => $d): ?>
                  <tr>
                    <td class="nomor"><?= $no + 1 ?></td>
                    <td>
                      <img src="<?= e(file_url($d["gambar"], FOLDER_PRODUK, "https://placehold.co/66x40?text=Kebaya")) ?>" width="66" height="40" alt="<?= e($d["nama_produk"]) ?>" />
                    </td>
                    <td><?= e($d["nama_produk"]) ?></td>
                    <td>
                      <span class="warna"><span class="titik" style="--w: <?= e(hex_warna($d["warna"])) ?>"></span><?= e($d["warna"]) ?></span>
                    </td>
                    <td><?= e($d["ukuran"]) ?></td>
                    <td><?= (int)$d["jumlah"] ?></td>
                    <td class="nowrap"><?= rupiah($d["harga_sewa"]) ?></td>
                    <td class="nowrap"><?= rupiah($d["subtotal"]) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="total-baris">
            <span>Total Harga Keseluruhan</span>
            <strong><?= rupiah($t["total_harga"]) ?></strong>
          </div>
        </section>
      </div>
    </main>
  </body>
</html>
