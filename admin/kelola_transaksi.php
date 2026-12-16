<?php
// kelola_transaksi.php - daftar semua transaksi (data dari database)
require "../config.php";
require "fungsi.php";

// ---------- 0. Proses tombol (ganti status, konfirmasi, hapus) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id   = (int)($_POST["id"] ?? 0);
    $aksi = $_POST["aksi"] ?? "";

    try {
        mysqli_begin_transaction($conn);

        if ($aksi === "status") {
            // Admin ganti status pembayaran -> disimpan ke database
            $status = $_POST["status"] ?? "";
            simpan_status($conn, $id, $status);
            set_pesan("sukses", "Status transaksi " . kode_transaksi($id) . " diubah menjadi $status.");

        } elseif ($aksi === "konfirmasi") {
            // Majukan status kebaya: Belum Diambil -> Berlangsung -> Selesai (stok ikut berubah)
            $daftar = ambil_semua($conn, "SELECT id_detail, id_varian, jumlah, status_kebaya
                FROM detail_pemesanan WHERE id_pemesanan = $id");
            if (count($daftar) === 0) throw new Exception("Transaksi tidak punya kebaya.");

            $ada_perubahan = false;
            foreach ($daftar as $d) {
                $id_detail = (int)$d["id_detail"];
                $id_varian = (int)$d["id_varian"];
                $jumlah    = (int)$d["jumlah"];

                if ($d["status_kebaya"] === "Belum Diambil") {
                    $v = ambil_satu($conn, "SELECT stok_tersedia FROM varian_produk WHERE id_varian = $id_varian");
                    if ($v["stok_tersedia"] < $jumlah) throw new Exception("Stok kebaya tidak cukup untuk diambil.");
                    mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = stok_tersedia - $jumlah WHERE id_varian = $id_varian");
                    mysqli_query($conn, "UPDATE detail_pemesanan SET status_kebaya = 'Berlangsung' WHERE id_detail = $id_detail");
                    $ada_perubahan = true;
                } elseif ($d["status_kebaya"] === "Berlangsung") {
                    mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = stok_tersedia + $jumlah WHERE id_varian = $id_varian");
                    mysqli_query($conn, "UPDATE detail_pemesanan SET status_kebaya = 'Selesai' WHERE id_detail = $id_detail");
                    $ada_perubahan = true;
                }
            }
            if ($ada_perubahan) {
                set_pesan("sukses", "Status kebaya pada transaksi " . kode_transaksi($id) . " berhasil dimajukan.");
            } else {
                set_pesan("error", "Semua kebaya pada transaksi " . kode_transaksi($id) . " sudah Selesai.");
            }

        } elseif ($aksi === "hapus") {
            // Kalau ada kebaya yang sedang disewa, kembalikan dulu stoknya
            $berjalan = ambil_semua($conn, "SELECT id_varian, jumlah FROM detail_pemesanan
                WHERE id_pemesanan = $id AND status_kebaya = 'Berlangsung'");
            foreach ($berjalan as $d) {
                mysqli_query($conn, "UPDATE varian_produk SET stok_tersedia = stok_tersedia + " . (int)$d["jumlah"] . "
                    WHERE id_varian = " . (int)$d["id_varian"]);
            }
            // Hapus dari tabel anak ke tabel induk (urutan penting karena ada foreign key)
            mysqli_query($conn, "DELETE n FROM nota n
                JOIN pembayaran pb ON pb.id_pembayaran = n.id_pembayaran
                WHERE pb.id_pemesanan = $id");
            mysqli_query($conn, "DELETE FROM pembayaran WHERE id_pemesanan = $id");
            mysqli_query($conn, "DELETE FROM detail_pemesanan WHERE id_pemesanan = $id");
            mysqli_query($conn, "DELETE FROM pemesanan WHERE id_pemesanan = $id");
            set_pesan("sukses", "Transaksi " . kode_transaksi($id) . " berhasil dihapus.");
        }

        mysqli_commit($conn);
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_pesan("error", "Gagal: " . $ex->getMessage());
    }

    header("Location: kelola_transaksi.php");
    exit;
}

// ---------- Buat nota otomatis untuk pembayaran yang sudah ada buktinya ----------
buat_nota_otomatis($conn);

// ---------- 1. Angka ringkasan di kartu atas ----------
$ringkas = ambil_satu($conn, "SELECT
    (SELECT COUNT(*) FROM pemesanan) AS total,
    (SELECT COUNT(*) FROM pemesanan WHERE status_pemesanan = 'Belum Bayar') AS verifikasi,
    (SELECT COUNT(*) FROM detail_pemesanan WHERE status_kebaya = 'Berlangsung') AS belum_kembali,
    (SELECT COUNT(*) FROM pemesanan p
        WHERE p.status_pemesanan = 'Lunas'
        AND EXISTS (SELECT 1 FROM detail_pemesanan d WHERE d.id_pemesanan = p.id_pemesanan)
        AND NOT EXISTS (SELECT 1 FROM detail_pemesanan d
                        WHERE d.id_pemesanan = p.id_pemesanan AND d.status_kebaya <> 'Selesai')
    ) AS berhasil");

// ---------- 2. Data transaksi + kebaya yang disewa ----------
$baris = ambil_semua($conn, "SELECT
        p.id_pemesanan, p.tgl_mulai_sewa, p.tgl_pengembalian, p.total_harga,
        p.foto_ktp, p.status_pemesanan,
        pl.nama_lengkap, pl.no_hp,
        d.id_detail, d.jumlah, d.status_kebaya,
        pr.nama_produk, pr.gambar,
        v.warna, v.ukuran
    FROM pemesanan p
    JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
    LEFT JOIN detail_pemesanan d ON d.id_pemesanan = p.id_pemesanan
    LEFT JOIN varian_produk v ON v.id_varian = d.id_varian
    LEFT JOIN produk pr ON pr.id_produk = v.id_produk
    ORDER BY p.id_pemesanan DESC, d.id_detail ASC");

// Kelompokkan: satu transaksi bisa punya beberapa kebaya
$transaksi = [];
foreach ($baris as $b) {
    $id = $b["id_pemesanan"];
    if (!isset($transaksi[$id])) {
        $transaksi[$id] = ["info" => $b, "detail" => []];
    }
    if ($b["id_detail"] !== null) {
        $transaksi[$id]["detail"][] = $b;
    }
}

// ---------- 3. Nota terakhir tiap transaksi ----------
$nota = [];
$daftar_nota = ambil_semua($conn, "SELECT pb.id_pemesanan, n.jenis_nota, n.file_nota
    FROM nota n
    JOIN pembayaran pb ON pb.id_pembayaran = n.id_pembayaran
    ORDER BY n.id_nota ASC");
foreach ($daftar_nota as $n) {
    $nota[$n["id_pemesanan"]][] = $n; // satu transaksi bisa punya nota DP dan nota lunas
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Kelola Transaksi | Famira Kebaya</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Poltawski+Nowy:ital,wght@0,500;1,500&family=Poppins:wght@400;500;600&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="transaksi.css" />
  </head>
  <body>
    <?php sprite_ikon(); include "sidebar.php"; ?>

    <main>
      <header class="page-head">
        <div>
          <h1>Kelola Transaksi</h1>
          <p>Atur data transaksi penyewaan kebaya</p>
        </div>
        <div class="topbar">
          <button type="button" class="icon-btn" aria-label="Notifikasi">
            <svg class="ikon" aria-hidden="true"><use href="#i-bell" /></svg>
          </button>
          <a class="akun" href="profil.php">
            <b class="avatar">A</b>
            <div>Admin<small>Administrator</small></div>
          </a>
        </div>
      </header>

      <?php tampil_pesan(); ?>

      <!-- Ringkasan -->
      <section class="ringkasan" aria-label="Ringkasan transaksi">
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Total Transaksi<strong><?= (int)$ringkas["total"] ?></strong></div>
        </article>
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Verifikasi Pesanan<strong><?= (int)$ringkas["verifikasi"] ?></strong></div>
        </article>
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Kebaya Belum Dikembalikan<strong><?= (int)$ringkas["belum_kembali"] ?></strong></div>
        </article>
        <article class="kartu">
          <span class="bulat"><svg class="ikon" aria-hidden="true"><use href="#i-baju" /></svg></span>
          <div>Pesanan Berhasil<strong><?= (int)$ringkas["berhasil"] ?></strong></div>
        </article>
      </section>

      <!-- Tabel transaksi -->
      <section class="tabel-kartu">
        <div
          class="tabel-geser"
          tabindex="0"
          role="region"
          aria-label="Tabel transaksi, geser ke samping untuk melihat kolom lainnya"
        >
          <table class="tabel">
            <thead>
              <tr>
                <th>Id<br />Transaksi</th>
                <th>Nama Pelanggan</th>
                <th>No. HP</th>
                <th>Foto KTP</th>
                <th>Nama Kebaya</th>
                <th>Foto<br />Kebaya</th>
                <th>Jumlah<br />Pesan</th>
                <th>Total Harga</th>
                <th>Tgl Mulai</th>
                <th>Tgl Kembali</th>
                <th>Status</th>
                <th>Nota</th>
                <th>Status Kebaya</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($transaksi) === 0): ?>
                <tr><td colspan="14">Belum ada transaksi.</td></tr>
              <?php endif; ?>

              <?php foreach ($transaksi as $id => $t): ?>
                <?php
                  $info   = $t["info"];
                  $detail = $t["detail"];
                  $jml_baris = max(1, count($detail)); // jumlah baris (rowspan)
                  $kode = kode_transaksi($id);
                  $nota_ini = isset($nota[$id]) ? $nota[$id] : [];

                  // Kalau tidak ada detail, buat 1 baris kosong supaya tabel tetap rapi
                  $baris_kebaya = count($detail) > 0 ? $detail : [null];
                ?>
                <?php foreach ($baris_kebaya as $i => $k): ?>
                <tr>
                  <?php if ($i === 0): ?>
                  <td rowspan="<?= $jml_baris ?>" class="kode"><?= $kode ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="kiri"><?= e($info["nama_lengkap"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="nowrap"><?= e($info["no_hp"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>">
                    <img
                      src="<?= e(file_url($info["foto_ktp"], FOLDER_KTP, "https://placehold.co/86x61?text=KTP")) ?>"
                      width="86" height="61"
                      alt="Foto KTP <?= e($info["nama_lengkap"]) ?>"
                    />
                  </td>
                  <?php endif; ?>

                  <?php if ($k): ?>
                    <td>
                      <?= e($k["nama_produk"]) ?>
                      <span class="kecil"><?= e($k["warna"]) ?> · <?= e($k["ukuran"]) ?></span>
                    </td>
                    <td>
                      <img
                        src="<?= e(file_url($k["gambar"], FOLDER_PRODUK, "https://placehold.co/90x37?text=Kebaya")) ?>"
                        width="90" height="37"
                        alt="<?= e($k["nama_produk"]) ?>"
                      />
                    </td>
                    <td><?= (int)$k["jumlah"] ?></td>
                  <?php else: ?>
                    <td>-</td><td>-</td><td>-</td>
                  <?php endif; ?>

                  <?php if ($i === 0): ?>
                  <td rowspan="<?= $jml_baris ?>" class="nowrap"><?= rupiah($info["total_harga"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="nowrap"><?= tgl($info["tgl_mulai_sewa"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>" class="nowrap"><?= tgl($info["tgl_pengembalian"]) ?></td>
                  <td rowspan="<?= $jml_baris ?>">
                    <!-- Admin ganti status -> otomatis tersimpan ke database -->
                    <form method="post" action="kelola_transaksi.php" class="form-aksi">
                      <input type="hidden" name="aksi" value="status" />
                      <input type="hidden" name="id" value="<?= $id ?>" />
                      <select
                        class="pilih-status"
                        name="status"
                        aria-label="Status pembayaran <?= $kode ?>"
                        onchange="this.form.submit()"
                      >
                        <?php foreach (["Belum Bayar", "DP 50%", "Lunas"] as $s): ?>
                          <option value="<?= e($s) ?>" <?= $info["status_pemesanan"] === $s ? "selected" : "" ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                  <td rowspan="<?= $jml_baris ?>">
                    <?php foreach ($nota_ini as $n): ?>
                      <a class="nota" href="<?= e(file_url($n["file_nota"], FOLDER_NOTA)) ?>" target="_blank" rel="noopener">
                        <svg class="ikon" aria-hidden="true"><use href="#i-file" /></svg><?= $n["jenis_nota"] === "Pelunasan" ? "Nota Lunas" : "Nota DP" ?>
                      </a>
                    <?php endforeach; ?>
                    <?php if (count($nota_ini) === 0): ?>-<?php endif; ?>
                  </td>
                  <?php endif; ?>

                  <td>
                    <?php if ($k): ?>
                      <span class="badge <?= kelas_badge($k["status_kebaya"]) ?>"><?= e($k["status_kebaya"]) ?></span>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>

                  <?php if ($i === 0): ?>
                  <td rowspan="<?= $jml_baris ?>">
                    <div class="aksi">
                      <a class="btn-ikon" href="detail_transaksi.php?id=<?= $id ?>" title="Lihat detail" aria-label="Lihat detail <?= $kode ?>">
                        <svg class="ikon" aria-hidden="true"><use href="#i-eye" /></svg>
                      </a>
                      <a class="btn-ikon" href="edit_transaksi.php?id=<?= $id ?>" title="Edit" aria-label="Edit <?= $kode ?>">
                        <svg class="ikon" aria-hidden="true"><use href="#i-edit" /></svg>
                      </a>
                      <a class="btn-ikon bahaya" href="#hapus-<?= $id ?>" title="Hapus" aria-label="Hapus <?= $kode ?>">
                        <svg class="ikon" aria-hidden="true"><use href="#i-trash" /></svg>
                      </a>
                      <!-- Konfirmasi: memajukan status kebaya (Belum Diambil -> Berlangsung -> Selesai) -->
                      <form method="post" action="kelola_transaksi.php" class="form-aksi">
                        <input type="hidden" name="aksi" value="konfirmasi" />
                        <input type="hidden" name="id" value="<?= $id ?>" />
                        <button type="submit" class="btn-ikon utama" title="Konfirmasi (maju ke status kebaya berikutnya)" aria-label="Konfirmasi <?= $kode ?>">
                          <svg class="ikon" aria-hidden="true"><use href="#i-cek" /></svg>
                        </button>
                      </form>
                    </div>
                  </td>
                  <?php endif; ?>
                </tr>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>

    <!-- Popup konfirmasi hapus: satu popup untuk tiap transaksi -->
    <?php foreach ($transaksi as $id => $t): ?>
    <div class="modal-overlay" id="hapus-<?= $id ?>">
      <a class="modal-latar" href="#" aria-label="Tutup popup"></a>
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="judul-hapus-<?= $id ?>">
        <a class="modal-tutup" href="#" aria-label="Tutup">
          <svg class="ikon" width="24" height="24" aria-hidden="true"><use href="#i-x" /></svg>
        </a>
        <span class="modal-ikon"><svg class="ikon" aria-hidden="true"><use href="#i-trash" /></svg></span>
        <h2 id="judul-hapus-<?= $id ?>">Hapus Data?</h2>
        <p>Apakah anda yakin ingin menghapus transaksi <?= kode_transaksi($id) ?>?</p>
        <hr />
        <form method="post" action="kelola_transaksi.php">
          <input type="hidden" name="aksi" value="hapus" />
          <input type="hidden" name="id" value="<?= $id ?>" />
          <div class="modal-aksi">
            <a class="btn btn-lembut" href="#">Batal</a>
            <button type="submit" class="btn btn-utama">
              <svg class="ikon" aria-hidden="true"><use href="#i-trash" /></svg>Hapus Data
            </button>
          </div>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </body>
</html>
