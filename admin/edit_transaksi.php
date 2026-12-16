<?php
// edit_transaksi.php - edit transaksi, hasilnya disimpan ke database
require "../config.php";
require "fungsi.php";

$id = (int)(isset($_GET["id"]) ? $_GET["id"] : 0);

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

// ======================================================
// PROSES SIMPAN (jalan saat tombol "Simpan Perubahan" ditekan)
// ======================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $nama    = trim($_POST["nama"] ?? "");
        $telepon = trim($_POST["telepon"] ?? "");
        $email   = trim($_POST["email"] ?? "");
        $alamat  = trim($_POST["alamat"] ?? "");
        $mulai   = $_POST["tgl_mulai"] ?? "";
        $kembali = $_POST["tgl_kembali"] ?? "";
        $status  = $_POST["status"] ?? "";
        $dp      = (int)($_POST["dp"] ?? 0);

        // Cek isian
        if ($nama === "") throw new Exception("Nama penyewa wajib diisi.");
        if (!preg_match("/^[0-9+ ]{8,15}$/", $telepon)) throw new Exception("Nomor telepon tidak valid (8-15 angka).");
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception("Format email tidak valid.");
        if ($mulai === "" || $kembali === "") throw new Exception("Tanggal sewa wajib diisi.");
        if ($kembali < $mulai) throw new Exception("Tanggal kembali tidak boleh sebelum tanggal mulai.");

        mysqli_begin_transaction($conn);

        // 1. Data pelanggan
        mysqli_query($conn, "UPDATE pelanggan SET
            nama_lengkap = '" . esc($conn, $nama) . "',
            no_hp        = '" . esc($conn, $telepon) . "',
            email        = '" . esc($conn, $email) . "',
            alamat       = '" . esc($conn, $alamat) . "'
            WHERE id_pelanggan = " . (int)$t["id_pelanggan"]);

        // 2. Detail kebaya (hanya yang statusnya masih "Belum Diambil")
        $kebaya_post = isset($_POST["kebaya"]) ? $_POST["kebaya"] : [];
        foreach ($kebaya_post as $id_detail => $isi) {
            $id_detail = (int)$id_detail;
            $d = ambil_satu($conn, "SELECT d.id_detail, d.status_kebaya, v.id_produk
                FROM detail_pemesanan d
                JOIN varian_produk v ON v.id_varian = d.id_varian
                WHERE d.id_detail = $id_detail AND d.id_pemesanan = $id");
            if (!$d || $d["status_kebaya"] !== "Belum Diambil") continue;

            $jumlah = max(1, (int)($isi["jumlah"] ?? 1));
            $warna  = $isi["warna"] ?? "";
            $ukuran = $isi["ukuran"] ?? "";

            // Cari varian (produk yang sama + warna + ukuran yang dipilih)
            $v = ambil_satu($conn, "SELECT id_varian FROM varian_produk
                WHERE id_produk = " . (int)$d["id_produk"] . "
                AND warna = '" . esc($conn, $warna) . "'
                AND ukuran = '" . esc($conn, $ukuran) . "'");
            if (!$v) throw new Exception("Kombinasi warna $warna ukuran $ukuran tidak tersedia untuk kebaya ini.");

            mysqli_query($conn, "UPDATE detail_pemesanan SET
                id_varian = " . (int)$v["id_varian"] . ",
                jumlah    = $jumlah,
                subtotal  = $jumlah * harga_sewa
                WHERE id_detail = $id_detail");
        }

        // 3. Hitung ulang total harga dari semua detail
        $hit = ambil_satu($conn, "SELECT COALESCE(SUM(subtotal), 0) AS total FROM detail_pemesanan WHERE id_pemesanan = $id");
        $total_baru = (int)$hit["total"];

        mysqli_query($conn, "UPDATE pemesanan SET
            tgl_mulai_sewa   = '" . esc($conn, $mulai) . "',
            tgl_pengembalian = '" . esc($conn, $kembali) . "',
            total_harga      = $total_baru
            WHERE id_pemesanan = $id");

        // 4. Status + DP (setelah total terbaru tersimpan)
        simpan_status($conn, $id, $status, $dp);

        mysqli_commit($conn);
        set_pesan("sukses", "Transaksi " . kode_transaksi($id) . " berhasil diperbarui.");
        header("Location: detail_transaksi.php?id=$id");
        exit;

    } catch (mysqli_sql_exception $ex) {
        mysqli_rollback($conn);
        if ($ex->getCode() == 1062) {
            set_pesan("error", "Email sudah dipakai pelanggan lain.");
        } else {
            set_pesan("error", "Gagal menyimpan: " . $ex->getMessage());
        }
        header("Location: edit_transaksi.php?id=$id");
        exit;
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_pesan("error", $ex->getMessage());
        header("Location: edit_transaksi.php?id=$id");
        exit;
    }
}

// ======================================================
// TAMPILKAN FORM
// ======================================================
$detail = ambil_semua($conn, "SELECT d.*, pr.id_produk, pr.nama_produk, pr.gambar, v.warna, v.ukuran
    FROM detail_pemesanan d
    JOIN varian_produk v ON v.id_varian = d.id_varian
    JOIN produk pr ON pr.id_produk = v.id_produk
    WHERE d.id_pemesanan = $id
    ORDER BY d.id_detail");

$bayar = ambil_satu($conn, "SELECT metode FROM pembayaran WHERE id_pemesanan = $id ORDER BY id_pembayaran DESC LIMIT 1");
$kode  = kode_transaksi($id);
$sisa  = $t["total_harga"] - $t["total_dp"];
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit Transaksi | Famira Kebaya</title>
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
        <h1>Edit Transaksi</h1>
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

      <form class="form-edit" action="edit_transaksi.php?id=<?= $id ?>" method="post" autocomplete="off">
        <!-- Informasi transaksi: ID, tanggal, metode TIDAK bisa diedit -->
        <section class="kartu-form kartu-info" aria-labelledby="judul-info">
          <h2 id="judul-info">Informasi Transaksi</h2>
          <div class="baris-info">
            <div class="kolom-info">
              <div class="field">
                <label for="id">ID Transaksi</label>
                <input class="isian" id="id" type="text" value="<?= $kode ?>" readonly style="width: 162px" />
              </div>
              <div class="field">
                <label for="tgl-transaksi">Tanggal Transaksi</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-kalender" /></svg>
                  <input class="isian" id="tgl-transaksi" type="text" value="<?= tgl($t["tgl_pemesanan"]) ?>" readonly style="width: 196px" />
                </div>
              </div>
              <div class="field">
                <label for="metode">Metode Pembayaran</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-dompet" /></svg>
                  <input class="isian" id="metode" type="text" value="<?= $bayar ? e(ucfirst($bayar["metode"])) : "-" ?>" readonly style="width: 204px" />
                </div>
              </div>
            </div>

            <div class="kotak-status">
              <label for="status">Status Transaksi *</label>
              <select class="isian" id="status" name="status" required>
                <?php foreach (["Belum Bayar", "DP 50%", "Lunas"] as $s): ?>
                  <option value="<?= e($s) ?>" <?= $t["status_pemesanan"] === $s ? "selected" : "" ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </section>

        <div class="dua-kolom">
          <!-- Data penyewa -->
          <section class="kartu-form kotak" aria-labelledby="judul-penyewa">
            <h2 class="kecil" id="judul-penyewa">
              <svg class="ikon" aria-hidden="true"><use href="#i-orang" /></svg>Data Penyewa
            </h2>
            <div class="tumpuk">
              <div class="field">
                <label for="nama">Nama Penyewa</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-orang" /></svg>
                  <input class="isian" id="nama" name="nama" type="text" value="<?= e($t["nama_lengkap"]) ?>" maxlength="100" required />
                </div>
              </div>
              <div class="field">
                <label for="telepon">Nomor Telepon</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-telp" /></svg>
                  <input class="isian" id="telepon" name="telepon" type="tel" inputmode="tel" value="<?= e($t["no_hp"]) ?>" maxlength="15" pattern="[0-9+ ]{8,15}" required />
                </div>
              </div>
              <div class="field">
                <label for="email">Email</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-surel" /></svg>
                  <input class="isian" id="email" name="email" type="email" value="<?= e($t["email"]) ?>" maxlength="50" required />
                </div>
              </div>
              <div class="field">
                <label for="alamat">Alamat</label>
                <div class="dengan-ikon">
                  <svg class="ikon" aria-hidden="true"><use href="#i-rumah" /></svg>
                  <input class="isian" id="alamat" name="alamat" type="text" value="<?= e($t["alamat"]) ?>" maxlength="150" />
                </div>
              </div>
            </div>
          </section>

          <div class="kolom-kanan">
            <!-- Tanggal penyewaan -->
            <section class="kartu-form" aria-labelledby="judul-tanggal">
              <h2 id="judul-tanggal">Tanggal Penyewaan</h2>
              <div class="grid-2">
                <div class="field">
                  <label for="tgl-mulai">Tanggal Mulai</label>
                  <input class="isian" id="tgl-mulai" name="tgl_mulai" type="date" value="<?= e($t["tgl_mulai_sewa"]) ?>" required />
                </div>
                <div class="field">
                  <label for="tgl-kembali">Tanggal Kembali</label>
                  <input class="isian" id="tgl-kembali" name="tgl_kembali" type="date" value="<?= e($t["tgl_pengembalian"]) ?>" min="<?= e($t["tgl_mulai_sewa"]) ?>" required />
                </div>
              </div>
            </section>

            <!-- Pembayaran -->
            <section class="kartu-form kotak" aria-labelledby="judul-bayar">
              <h2 class="kecil" id="judul-bayar">Pembayaran</h2>
              <div class="grid-2">
                <div class="field">
                  <label for="dp">Uang Muka (DP)</label>
                  <div class="rupiah">
                    <span>Rp</span
                    ><input class="isian" id="dp" name="dp" type="number" inputmode="numeric" min="0" step="1000" value="<?= (int)$t["total_dp"] ?>" />
                  </div>
                </div>
                <div class="field">
                  <label for="sisa">Sisa Pembayaran</label>
                  <input class="isian sisa" id="sisa" type="text" value="<?= rupiah($sisa) ?>" readonly />
                </div>
              </div>
              <p class="catatan">
                <svg class="ikon" aria-hidden="true"><use href="#i-info" /></svg>
                <span>DP diisi bebas hanya saat status "DP 50%" (otomatis 50% dari total: <b id="teks-total"><?= rupiah($t["total_harga"]) ?></b>). Status "Lunas" = DP penuh, "Belum Bayar" = DP 0.</span>
              </p>
            </section>
          </div>
        </div>

        <!-- Edit detail kebaya -->
        <section class="panel-detail" aria-labelledby="judul-detail">
          <div class="kepala">
            <h2
              id="judul-detail"
              style="display: flex; align-items: center; gap: 10px; font: 500 20px var(--font-isi)"
            >
              <svg class="ikon" width="25" height="25" aria-hidden="true"><use href="#i-pensil" /></svg>Edit Detail Kebaya
            </h2>
          </div>

          <div class="daftar-item">
            <?php if (count($detail) === 0): ?>
              <p>Tidak ada kebaya pada transaksi ini.</p>
            <?php endif; ?>

            <?php foreach ($detail as $no => $d): ?>
              <?php
                $bisa_edit = ($d["status_kebaya"] === "Belum Diambil");
                $nonaktif  = $bisa_edit ? "" : "disabled";
                $idd = (int)$d["id_detail"];

                // Pilihan warna & ukuran yang ada untuk produk ini
                $daftar_warna  = ambil_semua($conn, "SELECT DISTINCT warna FROM varian_produk WHERE id_produk = " . (int)$d["id_produk"] . " ORDER BY warna");
                $daftar_ukuran = ambil_semua($conn, "SELECT DISTINCT ukuran FROM varian_produk WHERE id_produk = " . (int)$d["id_produk"] . " ORDER BY FIELD(ukuran, 'XS','S','M','L','XL','XXL'), ukuran");
              ?>
              <article class="item">
                <span class="nomor-bulat"><?= $no + 1 ?></span>
                <img src="<?= e(file_url($d["gambar"], FOLDER_PRODUK, "https://placehold.co/100x100?text=Kebaya")) ?>" width="100" height="100" alt="<?= e($d["nama_produk"]) ?>" />
                <div class="item-isi">
                  <div class="field lebar2">
                    <label>Nama Kebaya</label>
                    <input class="isian besar" type="text" value="<?= e($d["nama_produk"]) ?>" readonly />
                  </div>
                  <div class="field">
                    <label for="warna-<?= $idd ?>">Warna</label>
                    <select class="isian besar" id="warna-<?= $idd ?>" name="kebaya[<?= $idd ?>][warna]" <?= $nonaktif ?>>
                      <?php foreach ($daftar_warna as $w): ?>
                        <option value="<?= e($w["warna"]) ?>" <?= $w["warna"] === $d["warna"] ? "selected" : "" ?>><?= e($w["warna"]) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="field">
                    <label for="ukuran-<?= $idd ?>">Ukuran</label>
                    <select class="isian besar" id="ukuran-<?= $idd ?>" name="kebaya[<?= $idd ?>][ukuran]" <?= $nonaktif ?>>
                      <?php foreach ($daftar_ukuran as $u): ?>
                        <option value="<?= e($u["ukuran"]) ?>" <?= $u["ukuran"] === $d["ukuran"] ? "selected" : "" ?>><?= e($u["ukuran"]) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="field lebar2">
                    <label for="subtotal-<?= $idd ?>">Subtotal</label>
                    <input class="isian besar" id="subtotal-<?= $idd ?>" type="text" value="<?= rupiah($d["subtotal"]) ?>" readonly />
                  </div>
                  <div class="field">
                    <label for="jumlah-<?= $idd ?>">Jumlah</label>
                    <input
                      class="isian besar jumlah"
                      id="jumlah-<?= $idd ?>"
                      name="kebaya[<?= $idd ?>][jumlah]"
                      type="number" min="1" max="1000" step="1"
                      value="<?= (int)$d["jumlah"] ?>"
                      data-harga="<?= (int)$d["harga_sewa"] ?>"
                      data-sub="subtotal-<?= $idd ?>"
                      style="text-align: center"
                      <?= $nonaktif ?>
                    />
                  </div>
                  <?php if (!$bisa_edit): ?>
                    <p class="ket-kecil">Kebaya ini sudah berstatus "<?= e($d["status_kebaya"]) ?>", jadi tidak bisa diubah.</p>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>

          <div class="total-edit">
            <span>Total Harga :</span><strong id="total-harga"><?= rupiah($t["total_harga"]) ?></strong>
          </div>
        </section>

        <div class="aksi-form">
          <a class="btn-batal" href="detail_transaksi.php?id=<?= $id ?>">
            <svg class="ikon" aria-hidden="true"><use href="#i-kembali" /></svg>Batal
          </a>
          <button type="submit" class="btn-simpan">
            <svg class="ikon" aria-hidden="true"><use href="#i-simpan" /></svg>Simpan Perubahan
          </button>
        </div>
      </form>
    </main>

    <script>
      // Hitung subtotal, total, DP dan sisa secara langsung di layar (hasil resmi dihitung ulang oleh PHP saat disimpan)
      var status  = document.getElementById("status");
      var dp      = document.getElementById("dp");
      var sisa    = document.getElementById("sisa");
      var totalEl = document.getElementById("total-harga");
      var teksTotal = document.getElementById("teks-total");

      function rp(n) {
        return "Rp " + n.toLocaleString("id-ID");
      }

      function hitung(dariStatus) {
        var total = 0;
        document.querySelectorAll(".jumlah").forEach(function (input) {
          var sub = (parseInt(input.value) || 0) * parseInt(input.dataset.harga);
          document.getElementById(input.dataset.sub).value = rp(sub);
          total += sub;
        });
        totalEl.textContent = rp(total);
        teksTotal.textContent = rp(total);

        if (status.value === "Lunas") {
          dp.value = total;
        } else if (status.value === "Belum Bayar") {
          dp.value = 0;
        } else if (dariStatus || !(parseInt(dp.value) > 0)) {
          dp.value = Math.floor(total / 2);
        }
        if (parseInt(dp.value) > total) dp.value = total;

        dp.readOnly = status.value !== "DP 50%";
        sisa.value = rp(total - (parseInt(dp.value) || 0));
      }

      status.addEventListener("change", function () { hitung(true); });
      dp.addEventListener("input", function () { hitung(false); });
      document.querySelectorAll(".jumlah").forEach(function (i) {
        i.addEventListener("input", function () { hitung(false); });
      });
      hitung(false);
    </script>
  </body>
</html>
