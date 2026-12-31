<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';
$namaPelanggan = $_SESSION['nama_pelanggan'] ?? 'Pelanggan';

// Produk, nama, harga, warna, dan foto berasal dari desain katalog awal.
// Database dibaca untuk mengambil stok varian; varian yang belum terdaftar memakai stok sementara 2 pcs.
$stokKoleksi = [];
$sqlStok = "SELECT p.nama_produk, v.id_varian, v.warna, v.ukuran, " . SQL_STOK_PELANGGAN . " AS stok_tersedia
            FROM produk p
            LEFT JOIN varian_produk v ON v.id_produk = p.id_produk
            ORDER BY p.id_produk, v.id_varian";
$resultStok = mysqli_query($conn, $sqlStok);
if ($resultStok) {
    while ($row = mysqli_fetch_assoc($resultStok)) {
        $nama = trim((string)$row['nama_produk']);
        if (!isset($stokKoleksi[$nama])) $stokKoleksi[$nama] = [];
        if (!empty($row['id_varian'])) {
            $stokKoleksi[$nama][] = [
                'id' => (int)$row['id_varian'],
                'warna' => trim((string)$row['warna']),
                'ukuran' => (string)$row['ukuran'],
                'stok' => (int)$row['stok_tersedia']
            ];
        }
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Koleksi Multiple | Famira Kebaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="asset/keranjang_multiple.css?v=<?= (int) @filemtime(__DIR__ . '/asset/keranjang_multiple.css') ?>">
</head>
  <body>
    <?php include __DIR__ . '/../include_login/header.php'; ?>

    <section class="hero">
      <p class="hero__crumb">Koleksi / Keranjang</p>
      <p class="hero__eyebrow">FAMIRA KEBAYA RENTAL</p>
      <h1 class="hero__title">Keranjang Kebaya</h1>
      <p class="hero__text">
        Kebaya yang kamu pilih dari halaman Koleksi akan muncul di keranjang ini.
        Kamu juga bisa memilih kebaya lainnya langsung dari halaman ini tanpa kembali ke Koleksi.
      </p>
      <div class="hero__actions">
        <a class="btn-guide" href="cara_sewa.php">Panduan Ukuran</a>
      </div>
      <p class="hero-cart-count" id="heroCartCount">Jumlah kebaya di keranjang: 0 pcs</p>
    </section>

    <main class="catalog">
      <div class="grid" id="productGrid" aria-live="polite"></div>
    </main>

    <section class="inline-cart" id="inlineCart" aria-label="Keranjang belanja">
      <div class="inline-cart__panel">
        <h2 class="inline-cart__title">Keranjang</h2>
        <div class="inline-cart__summary" id="inlineCartTotal">Total Harga : Rp. 0</div>
        <div class="inline-cart__grid" id="inlineCartGrid"></div>
        <form class="inline-cart__actions" id="inlineCartForm" method="post" action="pemesanan.php">
          <input type="hidden" name="cart_data" id="inlineCartData">
          <button class="inline-cart__submit" type="submit" id="inlineCartSubmit" disabled>Submit</button>
        </form>
      </div>
    </section>
    <button class="floating-cart" id="floatingCartButton" type="button" aria-label="Lihat keranjang" title="Lihat keranjang">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="19" r="1.2"/><circle cx="18" cy="19" r="1.2"/></svg>
      <span class="floating-cart__count" id="floatingCartCount">0</span>
    </button>

    <?php include __DIR__ . '/../include_login/footer.php'; ?>

    <div class="kebaya-modal" id="kebayaModal" hidden>
      <div class="kebaya-modal__backdrop" data-modal-close></div>
      <section
        class="kebaya-modal__box"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalProductName"
      >
        <div class="kebaya-modal__head">
          <h2 id="modalProductName">Kebaya Kutubaru</h2>
          <button
            class="kebaya-modal__close"
            type="button"
            data-modal-close
            aria-label="Tutup"
          >
            ×
          </button>
        </div>
        <div class="kebaya-modal__main">
          <img
            class="kebaya-modal__image"
            id="modalProductImage"
            src=""
            alt=""
          />
          <div class="kebaya-modal__content">
            <span class="kebaya-modal__stock" id="modalStock">● Tersedia</span>
            <p class="kebaya-modal__price" id="modalProductPrice"></p>
            <p class="kebaya-modal__description" id="modalDescription">
              Kebaya elegan dengan detail bordir dan payet yang menambah kesan
              anggun untuk berbagai acara spesial.
            </p>
            <p class="kebaya-modal__label">PILIH WARNA:</p>
            <div class="kebaya-modal__colors" id="modalColors"></div>
            <p class="kebaya-modal__label">PILIH UKURAN TERSEDIA:</p>
            <div class="kebaya-modal__sizes" id="modalSizes"></div>
            <div class="kebaya-modal__quantity">
              <span>Jumlah pesan:</span>
              <div class="quantity-control">
                <button type="button" id="qtyMinus" aria-label="Kurangi">
                  −</button
                ><output id="modalQty">1</output
                ><button type="button" id="qtyPlus" aria-label="Tambah">
                  +
                </button>
              </div>
              <span>Rekomendasi ukuranmu: <b><?= htmlspecialchars(ukuran_saran($conn)) ?></b></span>
            </div>
            <button
              class="kebaya-modal__guide"
              type="button"
              id="openSizeGuide"
            >
              Panduan ukuran ›
            </button>
            <div class="kebaya-modal__actions">
              <button
                class="kebaya-modal__cart"
                type="button"
                id="modalCart"
                aria-label="Tambahkan ke keranjang"
                title="Tambahkan ke keranjang"
              >
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                  <path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.5L21 8H6"></path>
                  <circle cx="10" cy="19" r="1.2"></circle>
                  <circle cx="18" cy="19" r="1.2"></circle>
                </svg>
              </button
              ><button
                class="kebaya-modal__submit"
                type="button"
                id="modalConfirm"
              >
                Submit
              </button>
            </div>
          </div>
        </div>
      </section>
    </div>

    <div class="size-guide-modal" id="sizeGuideModal" hidden>
      <div class="size-guide-modal__backdrop" data-size-guide-close></div>
      <section
        class="size-guide-modal__box"
        role="dialog"
        aria-modal="true"
        aria-labelledby="sizeGuideTitle"
      >
        <div class="size-guide-modal__head">
          <div>
            <p class="size-guide-modal__eyebrow">SIZE CHART STANDAR</p>
            <h2 class="size-guide-modal__title" id="sizeGuideTitle">
              Ukuran Kebaya
            </h2>
          </div>
          <div style="display: flex; align-items: center; gap: 14px">
            <span class="size-guide-modal__tolerance"
              >Toleransi Jahitan 2-3 cm</span
            ><button
              class="size-guide-modal__close"
              type="button"
              data-size-guide-close
              aria-label="Tutup"
            >
              ×
            </button>
          </div>
        </div>
        <table class="size-guide-table">
          <thead>
            <tr>
              <th>Ukuran</th>
              <th>Lingkar Dada</th>
              <th>Lingkar Pinggang</th>
              <th>Lingkar Pinggul</th>
              <th>Panjang Baju</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>S</td>
              <td>84–88 cm</td>
              <td>68–72 cm</td>
              <td>90–94 cm</td>
              <td>65 cm</td>
            </tr>
            <tr>
              <td>M</td>
              <td>90–94 cm</td>
              <td>74–78 cm</td>
              <td>96–100 cm</td>
              <td>67 cm</td>
            </tr>
            <tr>
              <td>L</td>
              <td>96–100 cm</td>
              <td>80–84 cm</td>
              <td>102–106 cm</td>
              <td>68 cm</td>
            </tr>
            <tr>
              <td>XL</td>
              <td>102–106 cm</td>
              <td>86–90 cm</td>
              <td>108–112 cm</td>
              <td>70 cm</td>
            </tr>
            <tr>
              <td>XXL</td>
              <td>108–114 cm</td>
              <td>92–98 cm</td>
              <td>114–120 cm</td>
              <td>72 cm</td>
            </tr>
          </tbody>
        </table>
        <div class="size-guide-callout">
          <strong>Bingung menentukan ukuran?</strong>Konsultasikan lingkar
          badanmu dengan stylis kami sebelum booking.
        </div>
      </section>
    </div>

    <div class="toast" id="toast" role="status"></div>

    <script>
window.DATA_keranjang_multiple_1_1 = <?= json_encode(katalog_produk($conn), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.DATA_keranjang_multiple_1_2 = <?= json_encode($stokKoleksi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="asset/keranjang_multiple.js?v=<?= (int) @filemtime(__DIR__ . '/asset/keranjang_multiple.js') ?>"></script>
  </body>
</html>
