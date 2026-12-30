<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';
$namaPelanggan = $_SESSION['nama_pelanggan'] ?? 'Pelanggan';

// Produk, nama, harga, warna, dan foto berasal dari desain katalog awal.
// Database hanya dibaca untuk mengambil stok warna/ukuran yang dikelola admin.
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
    <title>Koleksi Kebaya | Famira Kebaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600&display=swap"
      rel="stylesheet"
    />
    <style>
      :root {
        --primary: #8f4f6f;
        --rose: #c48181;
        --rose-dark: #a65d5d;
        --rose-deep: #7a4444;
        --blush: #ffc6c6;
        --soft: #fff2f2;
        --text-rose: #b76b6b;
        --wine: #932e2e;
        --font-main: "Poppins", sans-serif;
        --font-serif: "Cardo", serif;
      }
      *,
      *::before,
      *::after {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
      }
      [hidden] {
        display: none !important;
      }
      body {
        font-family: var(--font-main);
        background: #fff;
        color: #4f3b14;
      }
      a {
        color: inherit;
        text-decoration: none;
      }
      button {
        font-family: inherit;
        cursor: pointer;
      }
      svg {
        display: block;
      }

      /* ===== Top bar ===== */
      .topbar {
        height: 41px;
        background: var(--primary);
        color: #fff;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 47px;
      }
      .topbar__promo {
        display: flex;
        align-items: center;
        gap: 9px;
      }
      .topbar__promo svg {
        width: 24px;
        height: 24px;
        padding: 3px;
        background: #fff;
        border-radius: 50%;
        color: var(--primary);
      }
      .topbar__right {
        display: flex;
        align-items: center;
        gap: 20px;
      }
      .topbar__social {
        display: flex;
        gap: 12px;
      }
      .topbar__social svg {
        width: 18px;
        height: 18px;
        padding: 2px;
        background: #000;
        border-radius: 4px;
        color: #fff;
      }

      .topbar__social a {
        position: relative;
        z-index: 1002;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        border-radius: 4px;
        cursor: pointer;
        pointer-events: auto;
        transition:
          transform 0.2s,
          opacity 0.2s;
      }
      .topbar__social a:hover {
        transform: translateY(-2px);
        opacity: 0.8;
      }
      .topbar__social a svg {
        display: block;
        width: 18px;
        height: 18px;
        padding: 2px;
        background: #000;
        border-radius: 4px;
        color: #fff;
        pointer-events: none;
      }
      .footer__social a {
        position: relative;
        z-index: 1002;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        cursor: pointer;
        pointer-events: auto;
        transition:
          transform 0.2s,
          opacity 0.2s;
      }
      .footer__social a:hover {
        transform: translateY(-3px);
        opacity: 0.8;
      }
      .footer__social a svg {
        display: block;
        width: 24px;
        height: 24px;
        pointer-events: none;
      }
      .profile-link {
        display: grid;
        place-items: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        color: #4f3b14;
        transition:
          background 0.25s,
          color 0.25s;
      }
      .profile-link:hover {
        background: #ffb9b9;
        color: var(--wine);
      }
      .profile-link svg {
        width: 22px;
        height: 22px;
      }

      /* ===== Header ===== */
      .header {
        position: sticky;
        top: 0;
        z-index: 20;
        height: 89px;
        background: var(--soft);
        border-bottom: 1px solid var(--blush);
        box-shadow: 0 4px 4px #f1cfd4;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 47px;
      }
      .logo {
        font-family: var(--font-serif);
        font-style: italic;
        font-weight: 700;
        font-size: 34px;
        color: var(--wine);
        letter-spacing: 0.5px;
        text-shadow: 0 4px 4px #ffb9b9;
        white-space: nowrap;
      }
      .nav {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 4px 40px 4px 38px;
        border: 1px solid var(--primary);
        border-radius: 30px;
      }
      .nav a {
        font-size: 20px;
        padding: 3px 22px;
        border-radius: 30px;
        color: #4f3b14;
        transition:
          color 0.25s,
          background 0.25s,
          box-shadow 0.25s;
      }
      .nav a:hover {
        color: var(--primary);
      }
      .nav a.is-active {
        background: var(--primary);
        color: #fff;
        box-shadow: 0 1px 1px rgba(163, 42, 42, 0.25);
      }
      .btn-login {
        font-size: 12px;
        font-weight: 500;
        color: #743353;
        background: #ffb9b9;
        border-radius: 15px;
        padding: 6px 32px;
        transition:
          transform 0.2s,
          box-shadow 0.2s;
      }
      .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(116, 51, 83, 0.25);
      }

      /* ===== Hero ===== */
      .hero {
        position: relative;
        height: 380px;
        overflow: hidden;
        text-align: center;
        background:
          radial-gradient(circle at 12% 70%, #ffd6d6 0, transparent 22%),
          radial-gradient(circle at 88% 30%, #ffd6d6 0, transparent 20%),
          radial-gradient(circle at 50% 0, #fff7f7 0, transparent 60%), #ffebeb;
      }
      .hero__crumb {
        position: absolute;
        left: 47px;
        top: 26px;
        font-size: 14px;
        color: var(--text-rose);
      }
      .hero__eyebrow {
        padding-top: 54px;
        font-size: 14px;
        color: var(--text-rose);
        letter-spacing: 0.3px;
      }
      .hero__title {
        margin-top: 6px;
        font-family: "Carattere", cursive;
        font-weight: 400;
        font-size: 56px;
        line-height: 1.2;
        color: var(--wine);
        text-shadow: 0 4px 4px #ffc6c6;
      }
      .hero__text {
        max-width: 835px;
        margin: 14px auto 0;
        font-family: var(--font-serif);
        font-size: 24px;
        line-height: 1.35;
        color: #990000;
      }
      .btn-guide {
        display: inline-block;
        margin-top: 34px;
        padding: 13px 31px;
        font: 400 24px var(--font-serif);
        color: #990000;
        background: #fff4f4;
        border: 1px solid var(--text-rose);
        border-radius: 20px;
        box-shadow: 0 4px 4px var(--blush);
        transition:
          transform 0.25s,
          box-shadow 0.25s;
      }
      .btn-guide:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 18px rgba(255, 127, 146, 0.35);
      }

      /* ===== Grid produk ===== */
      .catalog {
        background: rgba(255, 217, 217, 0.33);
        padding: 62px 24px 142px;
      }
      .grid {
        max-width: 1212px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 64px 56px;
      }

      .card {
        background: #fff;
        border: 1px solid var(--blush);
        border-radius: 20px;
        box-shadow: 0 4px 4px #ff7f92;
        transition:
          transform 0.35s ease,
          box-shadow 0.35s ease;
      }
      .card:hover {
        transform: translateY(-6px);
        box-shadow: 0 14px 26px rgba(255, 127, 146, 0.45);
      }
      .card__media {
        position: relative;
        overflow: hidden;
        border-radius: 20px 20px 0 0;
        aspect-ratio: 364/357;
        background: #f4e9e9;
      }
      .card__img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition:
          transform 0.9s cubic-bezier(0.2, 0.7, 0.2, 1),
          opacity 0.28s ease,
          filter 0.5s;
      }
      .card__img.is-swapping {
        opacity: 0;
      }
      .card__media::after {
        /* kilap */
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        background: linear-gradient(
          110deg,
          transparent 38%,
          rgba(255, 255, 255, 0.55) 50%,
          transparent 62%
        );
        transform: translateX(-120%);
      }
      .card__media::before {
        /* vignette lembut */
        content: "";
        position: absolute;
        inset: 0;
        z-index: 1;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.5s;
        background: radial-gradient(
          circle at 50% 40%,
          rgba(255, 255, 255, 0.22),
          transparent 65%
        );
      }
      .card__media:hover .card__img {
        transform: scale(1.07);
        filter: saturate(1.08) contrast(1.03);
      }
      .card__media:hover::before {
        opacity: 1;
      }
      .card__media:hover::after {
        transform: translateX(120%);
        transition: transform 1.1s ease;
      }

      .card__body {
        padding: 19px 21px 22px;
      }
      .card__name {
        font: 400 24px/1.2 var(--font-serif);
        color: #000;
      }
      .card__price {
        margin-top: 10px;
        color: var(--text-rose);
        font-family: var(--font-serif);
        font-size: 20px;
      }
      .card__price b {
        font: 600 20px var(--font-main);
      }
      .card__price span {
        font-size: 24px;
      }
      .row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 16px;
        color: var(--rose);
      }
      .row--colors {
        margin-top: 22px;
      }
      .swatches {
        display: flex;
        gap: 9px;
        margin-top: 10px;
        min-height: 27px;
      }
      .swatch {
        width: 25px;
        height: 25px;
        border-radius: 50%;
        border: 1px solid #ccc;
        padding: 0;
        outline: 2px solid transparent;
        outline-offset: 3px;
        transition:
          transform 0.2s,
          outline-color 0.2s;
      }
      .swatch:hover {
        transform: scale(1.15);
      }
      .swatch[aria-checked="true"] {
        outline-color: var(--rose);
      }
      .swatch:focus-visible {
        outline-color: var(--primary);
      }
      .divider {
        height: 1px;
        background: var(--blush);
        margin: 20px 0 16px;
      }
      .row--sizes {
        align-items: flex-start;
      }
      .sizes {
        display: flex;
        gap: 4px;
      }
      .size {
        width: 28px;
        height: 28px;
        border: 1px solid var(--blush);
        border-radius: 5px;
        background: #fff;
        color: #ffa3a3;
        font: 600 16px var(--font-main);
        padding: 0;
        transition:
          background 0.2s,
          color 0.2s,
          transform 0.2s;
      }
      .size[data-size="XXL"] {
        font-size: 12px;
      }
      .size:hover {
        transform: translateY(-2px);
        border-color: #ffa3a3;
      }
      .size[aria-pressed="true"] {
        background: #ffa3a3;
        color: #fff;
        border-color: #ffa3a3;
      }
      .size:disabled {
        opacity: .35;
        cursor: not-allowed;
        transform: none;
        background: #f7eeee;
        color: #bda5a5;
      }

      .btn-choose {
        display: block;
        width: 100%;
        height: 42px;
        margin-top: 34px;
        border: 0;
        border-radius: 12px;
        background: var(--rose);
        color: #fff;
        font: 400 24px var(--font-serif);
        box-shadow: 0 2px 0 #b07070;
        transition:
          background 0.25s,
          transform 0.2s,
          box-shadow 0.2s;
      }
      .btn-choose:hover {
        background: var(--rose-dark);
        transform: translateY(-3px);
        box-shadow:
          0 6px 0 var(--rose-deep),
          0 12px 18px rgba(122, 68, 68, 0.35);
      }
      .btn-choose:active {
        transform: translateY(1px);
        box-shadow: 0 1px 0 var(--rose-deep);
      }
      .btn-choose:focus-visible {
        outline: 3px solid var(--primary);
        outline-offset: 3px;
      }

      /* ===== Toast ===== */
      .toast {
        position: fixed;
        left: 50%;
        bottom: 28px;
        z-index: 10001;
        transform: translate(-50%, 30px);
        opacity: 0;
        pointer-events: none;
        background: var(--primary);
        color: #fff;
        padding: 12px 22px;
        border-radius: 30px;
        font-size: 15px;
        box-shadow: 0 8px 20px rgba(143, 79, 111, 0.35);
        transition:
          opacity 0.3s,
          transform 0.3s;
      }
      .toast.is-show {
        opacity: 1;
        transform: translate(-50%, 0);
      }

      /* ===== Footer ===== */
      .footer {
        background: var(--primary);
        color: #fff;
        padding: 80px 84px 70px;
      }
      .footer__inner {
        max-width: 1272px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1.5fr 1fr 1.1fr 1.3fr;
        gap: 32px;
      }
      .footer .logo {
        color: #fff;
        font-size: 36px;
      }
      .footer__tag {
        margin-top: 22px;
        font-family: "Kapakana", cursive;
        font-size: 26px;
        line-height: 1.3;
        padding-left: 40px;
        white-space: nowrap;
      }
      .footer__social {
        display: flex;
        gap: 15px;
        margin: 22px 0 0 102px;
      }
      .footer__social svg {
        width: 24px;
        height: 24px;
      }
      .footer h3 {
        font-size: 23px;
        font-weight: 600;
        margin-bottom: 18px;
      }
      .footer li {
        list-style: none;
        font-size: 20px;
        font-weight: 300;
        margin-bottom: 12px;
      }
      .footer li a {
        transition: padding-left 0.25s;
      }
      .footer li a:hover {
        padding-left: 6px;
      }
      .contact li {
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 300;
      }
      .contact svg {
        width: 18px;
        height: 18px;
        flex: none;
      }

      /* ===== POPUP PILIH KEBAYA - mengikuti desain Figma ===== */
      body.modal-open {
        overflow: hidden;
      }
      .kebaya-modal[hidden],
      .size-guide-modal[hidden] {
        display: none !important;
      }
      .kebaya-modal,
      .size-guide-modal {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: grid;
        place-items: center;
        padding: 18px;
      }
      .kebaya-modal__backdrop,
      .size-guide-modal__backdrop {
        position: absolute;
        inset: 0;
        background: rgba(255, 248, 248, 0.72);
        backdrop-filter: blur(2px);
      }
      .kebaya-modal__box {
        position: relative;
        z-index: 1;
        width: min(680px, calc(100vw - 32px));
        height: min(520px, calc(100vh - 32px));
        overflow: hidden;
        background: #fff7f7;
        border: 1px solid #f1dfe1;
        border-radius: 17px;
        box-shadow: 0 12px 35px rgba(100, 50, 60, 0.13);
        display: grid;
        grid-template-columns: 1fr;
        grid-template-rows: 54px minmax(0, 1fr);
      }
      .kebaya-modal__head {
        grid-row: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 26px;
        background: #fff;
        border-bottom: 1px solid #f3e5e7;
        gap: 12px;
      }
      .kebaya-modal__head h2 {
        font: 500 17px var(--font-main);
        color: #bd8588;
      }
      .kebaya-modal__close {
        border: 0;
        background: transparent;
        color: #bd8588;
        font-size: 24px;
        line-height: 1;
        width: 28px;
        height: 28px;
      }
      .kebaya-modal__main {
        min-height: 0;
        display: grid;
        grid-template-columns: 34% 66%;
        gap: 0;
        padding: 28px 24px 22px;
      }
      .kebaya-modal__image {
        width: 100%;
        height: 100%;
        min-height: 0;
        max-height: none;
        object-fit: contain;
        background: #f3e8e5;
        border-radius: 13px;
        padding: 8px;
      }
      .kebaya-modal__content {
        min-width: 0;
        overflow: auto;
        padding: 0 12px 0 28px;
        color: #75464c;
      }
      .kebaya-modal__stock {
        display: table;
        margin: 0 auto 9px;
        padding: 5px 15px;
        border-radius: 20px;
        background: #d9f3e4;
        color: #347b55;
        font-size: 10px;
      }
      .kebaya-modal__price {
        font: 600 20px var(--font-serif);
        color: #a65d5d;
        margin: 0 0 5px;
      }
      .kebaya-modal__description {
        font-size: 10px;
        line-height: 1.55;
        color: #c18a91;
        margin-bottom: 10px;
      }
      .kebaya-modal__label {
        font-size: 10px;
        font-weight: 600;
        color: #b87983;
        margin: 10px 0 6px;
      }
      .kebaya-modal__colors,
      .kebaya-modal__sizes {
        display: flex;
        gap: 9px;
        flex-wrap: wrap;
      }
      .kebaya-modal__color {
        min-width: 86px;
        border: 1px solid #efd4da;
        background: #fff;
        border-radius: 18px;
        padding: 5px 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        color: #9b777b;
        font-size: 10px;
      }
      .kebaya-modal__dot {
        width: 13px;
        height: 13px;
        border-radius: 50%;
        border: 1px solid #bbb;
        display: inline-block;
        flex: none;
      }
      .kebaya-modal__color[aria-pressed="true"],
      .kebaya-modal__size[aria-pressed="true"] {
        outline: 1px solid #c17f89;
        background: #fff0f2;
      }
      .kebaya-modal__size {
        min-width: 27px;
        padding: 4px 6px;
        border: 1px solid #efd4da;
        border-radius: 5px;
        background: #fff;
        color: #9c6c74;
        font-size: 10px;
      }
      .kebaya-modal__quantity {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 14px;
        padding-top: 10px;
        border-top: 1px solid #f0dfe2;
        font-size: 10px;
        color: #9a6972;
      }
      .quantity-control {
        display: flex;
        align-items: center;
        gap: 9px;
        border: 0;
        background: transparent;
      }
      .quantity-control button {
        width: 20px;
        height: 20px;
        border: 0;
        background: transparent;
        color: #9b6471;
        font-size: 15px;
      }
      .quantity-control output {
        min-width: 15px;
        text-align: center;
        font-size: 11px;
        color: #754652;
      }
      .kebaya-modal__guide {
        display: block;
        margin-top: 8px;
        border: 0;
        background: transparent;
        color: #98636d;
        text-decoration: underline;
        font-size: 10px;
        padding: 0;
      }
      .kebaya-modal__actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 9px;
        margin-top: 8px;
      }
      .kebaya-modal__cart {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 1px solid #b97884;
        border-radius: 50%;
        background: #c58b94;
        color: #fff;
        cursor: pointer;
        position: relative;
        z-index: 20;
        visibility: visible;
        opacity: 1;
        box-shadow: 0 2px 4px rgba(120, 70, 80, .2);
      }
      .kebaya-modal__cart svg {
        display: block;
        width: 19px;
        height: 19px;
        fill: none;
        stroke: #fff;
        stroke-width: 1.9;
        stroke-linecap: round;
        stroke-linejoin: round;
        pointer-events: none;
      }
      .kebaya-modal__cart:hover {
        background: #a96c79;
        transform: translateY(-1px);
      }
      .kebaya-modal__submit {
        min-width: 82px;
        padding: 6px 14px;
        border: 0;
        border-radius: 20px;
        background: #b77b84;
        color: #fff;
        font-size: 10px;
      }
      .kebaya-modal__submit:hover {
        background: #965967;
      }
      /* ===== POPUP PANDUAN UKURAN - mengikuti desain Figma ===== */
      .size-guide-modal {
        z-index: 10001;
      }
      .size-guide-modal__box {
        position: relative;
        z-index: 1;
        width: min(1140px, calc(100vw - 40px));
        max-height: 92vh;
        overflow: auto;
        background: #fff;
        border: 1px solid #efd5dc;
        border-radius: 13px;
        padding: 48px 48px 44px;
        box-shadow: 0 12px 35px rgba(100, 50, 60, 0.12);
        color: #754652;
      }
      .size-guide-modal__head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 24px;
      }
      .size-guide-modal__eyebrow {
        font: 13px var(--font-serif);
        color: #a77b80;
      }
      .size-guide-modal__title {
        font: 32px var(--font-serif);
        color: #8d303b;
        margin-top: 4px;
      }
      .size-guide-modal__tolerance {
        background: #f5f0f0;
        border-radius: 25px;
        padding: 12px 22px;
        font-size: 14px;
        color: #876c70;
        white-space: nowrap;
      }
      .size-guide-modal__close {
        border: 0;
        background: transparent;
        color: #9a6870;
        font-size: 25px;
        padding: 0 2px;
      }
      .size-guide-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        margin: 8px 0 48px;
      }
      .size-guide-table th {
        text-align: left;
        color: #8b4e5b;
        font-weight: 500;
        padding: 17px 22px;
        border-bottom: 1px solid #e9cbd2;
        white-space: nowrap;
      }
      .size-guide-table td {
        padding: 22px;
        color: #9b9293;
        border-bottom: 1px solid #efd9de;
      }
      .size-guide-table td:first-child {
        color: #8b4e5b;
        font-weight: 600;
      }
      .size-guide-callout {
        position: relative;
        overflow: hidden;
        border: 1px solid #f0d7dc;
        border-radius: 13px;
        padding: 22px 30px;
        min-height: 138px;
        background:
          radial-gradient(ellipse at 10% 90%, #f7dfe3 0 2%, transparent 20%),
          radial-gradient(ellipse at 82% 20%, #f9e6e8 0 2%, transparent 18%),
          linear-gradient(110deg, #fff0f1, #fff8f7);
        font-size: 14px;
        color: #a77b80;
      }
      .size-guide-callout:after {
        content: "✿  ❀     ✿";
        position: absolute;
        right: 30px;
        bottom: 12px;
        color: #d9b6bd;
        font-size: 28px;
        letter-spacing: 18px;
        opacity: 0.65;
        pointer-events: none;
      }
      .size-guide-callout strong {
        display: block;
        font-size: 20px;
        color: #8b4e5b;
        margin-bottom: 8px;
      }
      @media (max-width: 700px) {
        .kebaya-modal__box {
          height: min(680px, calc(100vh - 24px));
          grid-template-rows: 48px minmax(0, 1fr);
        }
        .kebaya-modal__main {
          grid-template-columns: 1fr;
          grid-template-rows: 190px minmax(0, 1fr);
          padding: 14px;
        }
        .kebaya-modal__image {
          height: 190px;
        }
        .kebaya-modal__content {
          padding: 14px 4px 0;
        }
        .size-guide-modal__box {
          padding: 22px 16px;
        }
        .size-guide-modal__head {
          align-items: flex-start;
        }
        .size-guide-modal__title {
          font-size: 25px;
        }
        .size-guide-modal__tolerance {
          font-size: 10px;
          padding: 8px 10px;
        }
        .size-guide-table {
          font-size: 10px;
          margin-bottom: 24px;
        }
        .size-guide-table th,
        .size-guide-table td {
          padding: 10px 5px;
        }
        .size-guide-callout {
          padding: 16px;
          min-height: 95px;
        }
        .size-guide-callout strong {
          font-size: 15px;
        }
      }


      /* ===== Responsive ===== */
      @media (max-width: 1100px) {
        .grid {
          grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .footer__inner {
          grid-template-columns: 1fr 1fr;
        }
        .header {
          height: auto;
          min-height: 89px;
          flex-wrap: wrap;
          row-gap: 8px;
          padding: 12px 24px;
        }
        .nav {
          display: flex;
          order: 3;
          flex: 0 0 100%;
          justify-content: center;
          flex-wrap: wrap;
          gap: 2px;
          padding: 4px 8px;
          position: relative;
          z-index: 30;
        }
        .nav a {
          font-size: 14px;
          padding: 6px 12px;
          white-space: nowrap;
        }
      }
      @media (max-width: 680px) {
        .topbar {
          padding: 0 12px;
        }
        .topbar__promo span {
          display: none;
        }
        .header {
          padding: 10px 12px;
          min-height: 0;
          gap: 8px;
        }
        .logo {
          font-size: 22px;
        }
        .nav {
          display: flex;
          width: 100%;
          flex: 0 0 100%;
          gap: 2px;
          padding: 4px;
          overflow-x: auto;
          justify-content: flex-start;
          flex-wrap: nowrap;
          border-radius: 18px;
          scrollbar-width: thin;
        }
        .nav a {
          font-size: 12px;
          padding: 7px 10px;
          flex: 0 0 auto;
        }
        .hero__title {
          font-size: 40px;
        }
        .hero__text {
          font-size: 18px;
          padding: 0 16px;
        }
        .hero__crumb {
          left: 16px;
        }
        .grid {
          grid-template-columns: 1fr;
        }
        .catalog {
          padding: 40px 16px 80px;
        }
        .footer {
          padding: 56px 24px;
        }
        .footer__inner {
          grid-template-columns: 1fr;
        }
      }
      @media (prefers-reduced-motion: reduce) {
        * {
          transition-duration: 0.01ms !important;
          animation: none !important;
        }
      }

      /* ===== Penyesuaian popup Koleksi agar sama dengan popup Beranda ===== */
      .kebaya-modal {
        /* Popup harus berada di atas header include yang sticky */
        z-index: 5000 !important;
        padding: 16px;
        background: transparent;
        pointer-events: auto;
      }
      .size-guide-modal {
        z-index: 5100 !important;
        pointer-events: auto;
      }
      .kebaya-modal__backdrop {
        background: rgba(90, 40, 60, 0.45);
        backdrop-filter: blur(4px);
      }
      .kebaya-modal__box {
        width: 100%;
        max-width: 1014px;
        height: auto;
        max-height: calc(100vh - 32px);
        overflow: auto;
        border: 0;
        border-radius: 30px;
        background: rgba(255, 242, 242, 0.97);
        box-shadow: 0 30px 70px rgba(60, 20, 40, 0.4);
        display: block;
      }
      .kebaya-modal__head {
        height: 84px;
        padding: 0 45px;
        background: #fff;
        border: 0;
      }
      .kebaya-modal__head h2 {
        font: 600 24px var(--font-main);
        color: var(--rose);
      }
      .kebaya-modal__close {
        display: grid;
        place-items: center;
        width: 33px;
        height: 33px;
        border-radius: 50%;
        background: #ffe9e9;
        color: var(--wine);
        font-size: 23px;
        transition: background .3s, color .3s, transform .3s;
      }
      .kebaya-modal__close:hover {
        background: var(--wine);
        color: #fff;
        transform: rotate(90deg) scale(1.1);
        box-shadow: 0 4px 10px rgba(147, 46, 46, .4);
      }
      .kebaya-modal__main {
        grid-template-columns: 330px minmax(0, 1fr);
        gap: 73px;
        padding: 43px 66px 50px 37px;
      }
      .kebaya-modal__image {
        width: 330px;
        height: 407px;
        aspect-ratio: 330 / 407;
        object-fit: cover;
        padding: 0;
        border-radius: 25px;
        background: #f1e3e3;
        box-shadow: 0 8px 20px rgba(147, 46, 46, .18);
      }
      .kebaya-modal__content {
        overflow: visible;
        padding: 0;
        color: var(--wine);
      }
      .kebaya-modal__stock {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        padding: 5px 22px;
        border-radius: 25px;
        background: #a4ebc5;
        color: #1d8143;
        font: 600 14px var(--font-main);
      }
      .kebaya-modal__price {
        margin-top: 6px;
        font: 700 32px var(--font-serif);
        color: #ff6078;
      }
      .kebaya-modal__description {
        margin: 12px 0 0;
        font-size: 15px;
        line-height: 1.55;
        color: #ff6178;
      }
      .kebaya-modal__label {
        margin: 22px 0 12px;
        font: 600 16px var(--font-main);
        color: #ff6178;
      }
      .kebaya-modal__colors { gap: 8px 12px; }
      .kebaya-modal__color {
        width: 176px;
        min-height: 41px;
        justify-content: flex-start;
        gap: 14px;
        padding: 4px 14px;
        border: 1px solid #ffa3a3;
        border-radius: 30px;
        box-shadow: 0 2px 2px #ffc6c6;
        color: #a6a6a6;
        font: 500 15px var(--font-main);
        transition: transform .25s, box-shadow .25s, color .25s, border-color .25s, background .25s;
      }
      .kebaya-modal__color:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 12px rgba(255, 127, 146, .35);
      }
      .kebaya-modal__dot {
        width: 27px;
        height: 27px;
      }
      .kebaya-modal__color[aria-pressed="true"] {
        border-color: #ff6178;
        color: #ff6178;
        background: #fff5f5;
        box-shadow: 0 0 0 2px #ffc6c6, 0 6px 10px rgba(255, 127, 146, .35);
      }
      .kebaya-modal__sizes { gap: 12px; }
      .kebaya-modal__size {
        width: 40px;
        min-width: 40px;
        height: 40px;
        padding: 0;
        border: 1px solid #ffa3a3;
        border-radius: 10px;
        color: #ff6178;
        font: 600 17px var(--font-main);
        transition: transform .2s, background .2s, color .2s, box-shadow .2s;
      }
      .kebaya-modal__size:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 10px rgba(255, 127, 146, .35);
      }
      .kebaya-modal__size[aria-pressed="true"] {
        outline: 0;
        border-color: #ff6078;
        background: #ff6078;
        color: #fff;
      }
      .kebaya-modal__size:disabled {
        opacity: .35;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
        background: #f7eeee;
        color: #bda5a5;
      }
      .kebaya-modal__quantity {
        margin-top: 28px;
        padding: 14px 0 8px;
        border-top: 1px solid #d9a9ae;
        color: #ff6178;
        font-size: 14px;
      }
      .quantity-control { gap: 12px; }
      .quantity-control button {
        width: 30px;
        height: 30px;
        border: 1px solid #ffa3a3;
        border-radius: 50%;
        background: #fff;
        color: #ff6178;
        font-size: 20px;
      }
      .quantity-control output { font-size: 16px; color: var(--wine); }
      .quantity-control,
      .quantity-control button {
        position: relative;
        z-index: 10002;
        pointer-events: auto !important;
        cursor: pointer;
        touch-action: manipulation;
      }
      .kebaya-modal__guide {
        margin-top: 15px;
        color: var(--text-rose);
        font: 600 15px var(--font-main);
      }
      .kebaya-modal__actions {
        position: relative;
        z-index: 10010 !important;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 14px;
        margin-top: 22px;
        padding-top: 15px;
        border-top: 1px solid #d9a9ae;
        pointer-events: auto;
      }
      .kebaya-modal__actions button {
        position: relative;
        z-index: 10011 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        pointer-events: auto !important;
        cursor: pointer;
        touch-action: manipulation;
      }
      .kebaya-modal__cart,
      .kebaya-modal__submit {
        pointer-events: auto !important;
        cursor: pointer;
      }
      .kebaya-modal__cart svg { pointer-events: none; }
      .kebaya-modal__cart {
        width: 46px;
        height: 46px;
        flex-basis: 46px;
        border: 1px solid #b97884;
        background: #c58b94;
        box-shadow: 0 3px 0 #965967, 0 5px 8px rgba(0,0,0,.16);
      }
      .kebaya-modal__cart svg { width: 22px; height: 22px; }
      .kebaya-modal__description {
        font-size: 13px;
        line-height: 1.7;
        color: #956b73;
        margin: 8px 0 16px;
      }
      .kebaya-modal__submit {
        min-width: 140px;
        min-height: 46px;
        padding: 0 28px;
        border-radius: 30px;
        background: var(--rose);
        color: #fff;
        font: 600 16px var(--font-main);
        box-shadow: 0 3px 0 #a65d5d, 0 5px 8px rgba(0,0,0,.2);
        transition: .25s;
      }
      .kebaya-modal__submit:hover {
        background: #a65d5d;
        transform: translateY(-3px);
        box-shadow: 0 7px 0 #7a4444, 0 12px 18px rgba(122,68,68,.35);
      }
      @media (max-width: 850px) {
        .kebaya-modal__main {
          grid-template-columns: minmax(0, 1fr);
          gap: 24px;
          padding: 24px;
        }
        .kebaya-modal__image {
          width: min(100%, 330px);
          height: auto;
          max-height: 360px;
          justify-self: center;
          aspect-ratio: 330 / 300;
        }
      }
      @media (max-width: 520px) {
        .kebaya-modal__head { height: 62px; padding: 0 20px; }
        .kebaya-modal__head h2 { font-size: 18px; }
        .kebaya-modal__main { padding: 18px; }
        .kebaya-modal__price { font-size: 25px; }
        .kebaya-modal__color { width: auto; min-width: 130px; }
        .kebaya-modal__actions { justify-content: stretch; }
        .kebaya-modal__submit { flex: 1; min-width: 0; }
      }

          .kebaya-modal__description { color: #ff6178 !important; }

      /* ===== Keranjang langsung di halaman koleksi ===== */
      .inline-cart { display:none; margin:42px auto 38px; max-width:1330px; width:calc(100% - 7%); scroll-margin-top:110px; }
      .inline-cart.is-open { display:block; animation:cartReveal .28s ease both; }
      @keyframes cartReveal { from {opacity:0; transform:translateY(18px)} to {opacity:1; transform:translateY(0)} }
      .inline-cart__panel { border:1px solid #e6aab5; border-radius:12px; background:#ffebeb; box-shadow:0 2px 6px #e8c2c8; padding:26px 4.2% 20px; }
      .inline-cart__title { font-family:'Cardo',serif; color:#8f4f6f; font-size:30px; margin:0 0 14px; }
      .inline-cart__summary { display:inline-flex; padding:7px 17px; margin-bottom:16px; border:1px solid #efc4ca; border-radius:20px; background:#fff; color:#95616a; font-size:12px; }
      .inline-cart__grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:24px 6.5%; }
      .inline-cart__item-title { width:min(225px,72%); min-height:33px; padding:5px 13px; border:1px solid #e6aab5; border-radius:10px 10px 10px 0; background:#fff; color:#b47e89; font-size:14px; font-weight:600; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
      .inline-cart__item { position:relative; display:grid; grid-template-columns:130px minmax(0,1fr); gap:13px; min-height:207px; padding:8px; border:1px solid #e6aab5; border-radius:11px; background:#fff; }
      .inline-cart__image { width:100%; height:190px; object-fit:cover; border-radius:9px; background:#f4e9e9; }
      .inline-cart__body { min-width:0; padding:5px 22px 3px 0; }
      .inline-cart__price { display:inline-block; padding:5px 8px; margin-bottom:8px; border-radius:5px; background:#f8dada; color:#a66d78; font-size:11px; }
      .inline-cart__desc { color:#b47e89; font-size:10px; line-height:1.55; margin-bottom:9px; }
      .inline-cart__options { display:flex; flex-wrap:wrap; gap:10px 12px; align-items:center; color:#a77b83; font-size:10px; }
      .inline-cart__pill { min-width:24px; min-height:24px; padding:3px 7px; display:inline-flex; align-items:center; justify-content:center; border:1px solid #d7aab0; border-radius:15px; color:#9c737a; background:#fff; }
      .inline-cart__remove { position:absolute; top:6px; right:7px; width:23px; height:23px; border:1px solid #b96e78; border-radius:50%; background:#fff0f0; color:#9c5362; font-size:17px; line-height:18px; }
      .inline-cart__empty { grid-column:1/-1; padding:35px 15px; text-align:center; border:1px dashed #d9a3ad; border-radius:10px; background:#fff8f8; color:#b47e89; font-size:13px; }
      .inline-cart__actions { display:flex; justify-content:flex-end; align-items:center; gap:12px; margin-top:26px; }
      .inline-cart__submit { min-width:130px; padding:10px 28px; border:1px solid #b96e78; border-radius:22px; background:#ffb9b9; color:#8b3d46; font-weight:600; font-size:16px; box-shadow:0 3px 0 #d28c94; }
      .inline-cart__submit:disabled { opacity:.5; cursor:not-allowed; }
      .floating-cart { position:fixed; z-index:1200; right:25px; bottom:25px; width:58px; height:58px; display:flex; align-items:center; justify-content:center; border:1px solid #b96e78; border-radius:50%; background:#ffb9c5; color:#8f4f6f; box-shadow:0 4px 14px #9c536255; cursor:pointer; }
      .floating-cart svg { width:25px; height:25px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
      .floating-cart__count { position:absolute; top:-5px; right:-4px; min-width:21px; height:21px; padding:0 5px; display:flex; align-items:center; justify-content:center; border-radius:20px; background:#914d70; color:white; font-size:11px; font-weight:600; }
      @media(max-width:850px){ .inline-cart__panel{padding:20px 18px}.inline-cart__grid{gap:18px}.inline-cart__item{grid-template-columns:105px minmax(0,1fr)}.inline-cart__image{height:170px} }
      @media(max-width:620px){ .inline-cart{width:calc(100% - 28px)}.inline-cart__grid{grid-template-columns:1fr}.inline-cart__item{grid-template-columns:100px minmax(0,1fr);min-height:160px}.inline-cart__image{height:145px}.inline-cart__options{gap:7px}.inline-cart__title{font-size:25px}.floating-cart{right:16px;bottom:18px;width:54px;height:54px} }
    </style>
  <style>.color,.modal__color,.kebaya-modal__color{width:34px!important;height:34px!important;min-width:0!important;padding:4px!important;border-radius:50%!important;flex:none}.color i,.modal__dot,.kebaya-modal__dot{display:block!important;width:100%!important;height:100%!important;margin:0!important;border-radius:50%!important;border:1px solid #0003}</style>
<style>
/* Popup detail kebaya: ukuran ringkas agar muat tanpa digeser */
#kebayaModal .kebaya-modal__box{width:min(720px,calc(100vw - 32px));max-height:calc(100vh - 24px)}
#kebayaModal .kebaya-modal__head{height:auto;min-height:0;padding:12px 22px}
#kebayaModal .kebaya-modal__head h2{font-size:18px}
#kebayaModal .kebaya-modal__close{width:30px;height:30px;font-size:19px}
#kebayaModal .kebaya-modal__main{grid-template-columns:240px minmax(0,1fr);gap:24px;padding:18px 22px;align-items:start}
#kebayaModal .kebaya-modal__image{width:100%;height:320px;min-height:0;border-radius:16px;object-fit:cover}
#kebayaModal .kebaya-modal__stock{padding:4px 12px;font-size:11px}
#kebayaModal .kebaya-modal__price{font-size:22px;margin:6px 0 2px}
#kebayaModal .kebaya-modal__description{font-size:12px;line-height:1.45;margin:0;max-height:36px;overflow-y:auto}
#kebayaModal .kebaya-modal__label{font-size:12px;margin:10px 0 6px}
#kebayaModal .kebaya-modal__color{width:30px!important;height:30px!important;min-height:0!important;max-height:30px!important;padding:3px!important}
#kebayaModal .kebaya-modal__sizes{gap:8px}
#kebayaModal .kebaya-modal__size{width:34px;min-width:34px;height:34px;font-size:13px;border-radius:8px}
#kebayaModal .kebaya-modal__quantity{margin-top:12px;padding:9px 0 0;gap:10px;font-size:12px}
#kebayaModal .kebaya-modal__quantity button{width:26px;height:26px;font-size:15px}
#kebayaModal .kebaya-modal__guide{margin:8px 0 0;font-size:12px}
#kebayaModal .kebaya-modal__actions{margin-top:8px;padding-top:10px;gap:10px}
#kebayaModal .kebaya-modal__cart{width:38px!important;height:38px!important;min-height:0!important;min-width:38px!important;padding:0!important}
#kebayaModal .kebaya-modal__cart svg{width:18px;height:18px}
#kebayaModal .kebaya-modal__submit{height:38px!important;min-height:0!important;min-width:120px;padding:0 24px!important;font-size:13px}
@media(max-width:640px){
  #kebayaModal .kebaya-modal__main{grid-template-columns:1fr;gap:12px;padding:14px 16px}
  #kebayaModal .kebaya-modal__image{height:200px;object-fit:contain}
  #kebayaModal .kebaya-modal__quantity{flex-wrap:wrap}
}

/* Popup panduan ukuran: ringkas agar muat tanpa digeser */
#sizeGuideModal .size-guide-modal__box{width:min(620px,calc(100vw - 32px))!important;max-height:calc(100vh - 24px)!important;min-height:0!important;padding:18px 22px!important;border-radius:16px}
#sizeGuideModal .size-guide-modal__head{margin:0 0 8px!important;padding:0!important;min-height:0!important;gap:10px}
#sizeGuideModal .size-guide-modal__eyebrow{font-size:10px!important;margin:0!important}
#sizeGuideModal .size-guide-modal__title{font-size:20px!important;margin:0!important}
#sizeGuideModal .size-guide-modal__tolerance{font-size:10px!important;padding:5px 10px!important}
#sizeGuideModal .size-guide-modal__close{width:30px!important;height:30px!important;font-size:19px!important;flex:none}
#sizeGuideModal .size-guide-table{margin:0!important;min-width:0!important;width:100%}
#sizeGuideModal .size-guide-table th,#sizeGuideModal .size-guide-table td{padding:7px 6px!important;font-size:12px!important;line-height:1.3!important;height:auto!important}
#sizeGuideModal .size-guide-callout{margin:12px 0 0!important;padding:10px 14px!important;min-height:0!important;height:auto!important;font-size:11.5px!important;line-height:1.5!important;border-radius:12px}
#sizeGuideModal .size-guide-callout strong{font-size:13px!important;margin:0 0 2px!important;display:block}
#sizeGuideModal .size-guide-callout::after{display:none!important}
@media(max-width:480px){
  #sizeGuideModal .size-guide-modal__box{padding:14px 12px!important}
  #sizeGuideModal .size-guide-modal__tolerance{display:none}
  #sizeGuideModal .size-guide-table th,#sizeGuideModal .size-guide-table td{padding:7px 3px!important;font-size:10.5px!important;white-space:normal!important}
}

/* Rekomendasi ukuran: label dengan kotak ukuran di bawahnya */
#kebayaModal .kebaya-modal__quantity>span:last-child{display:flex;flex-direction:column;align-items:center;gap:5px;margin-left:auto;text-align:center}
#kebayaModal .kebaya-modal__quantity>span:last-child b{display:grid;place-items:center;min-width:36px;height:36px;padding:0 6px;border-radius:9px;background:#ee6687;color:#fff;font-size:15px;font-weight:700;line-height:1;box-shadow:0 3px 7px rgba(238,102,135,.3)}
</style>
<style>
/* Kartu koleksi disamakan dengan halaman sebelum login.
   Header memuat Bootstrap (juga punya .card dan .row), jadi aturannya dibatasi ke .catalog agar menang. */
.catalog{font-family:var(--font-main);line-height:normal;color:#4F3B14}
.catalog .card{display:block;position:static;height:auto;background:#fff;color:inherit;border:1px solid var(--blush);border-radius:20px;animation:cardRise .65s backwards;animation-delay:calc(var(--card-index,0) * 70ms)}
@keyframes cardRise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
.catalog .card__name{margin:0;line-height:1.2}
.catalog .card__price{margin:10px 0 0}
.catalog .row{flex-wrap:nowrap;margin-left:0;margin-right:0}
.catalog .row>*{width:auto;max-width:none;flex-shrink:1;margin-top:0;padding:0}
.catalog .row--colors{margin-top:22px}
.catalog .swatch[aria-checked="true"]{filter:brightness(.75);box-shadow:inset 0 0 0 2px rgba(0,0,0,.25)}
.catalog .btn-choose{position:relative;overflow:hidden;isolation:isolate}
.catalog .btn-choose::after{content:"";position:absolute;inset:-40% auto -40% -70%;width:45%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.65),transparent);transform:skewX(-20deg);transition:left .65s ease;z-index:-1;pointer-events:none}
.catalog .btn-choose:hover::after{left:130%}
.catalog .btn-choose:active{transform:translateY(1px) scale(.985)}
@media(prefers-reduced-motion:reduce){.catalog .card{animation:none}}
.card__media.is-habis .card__img,.card__media.is-habis:hover .card__img{filter:blur(5px) grayscale(.35);transform:scale(1.06)}
.kebaya-modal__image.is-habis{filter:blur(5px) grayscale(.35)}
#modalStock.is-habis{background:#fbdada;color:#a22d3d}
.kebaya-modal__actions button:disabled{opacity:.45;cursor:not-allowed!important}
#kebayaModal .kebaya-modal__size:disabled{opacity:.35;cursor:not-allowed;transform:none;box-shadow:none}
</style>
</head>
  <body>
    <?php include __DIR__ . '/../include_login/header.php'; ?>

    <section class="hero">
      <p class="hero__crumb">Koleksi / Koleksi kebaya</p>
      <p class="hero__eyebrow">FAMIRA KEBAYA RENTAL</p>
      <h1 class="hero__title">Koleksi Sewa Kebaya &amp; Pilihan Warna</h1>
      <p class="hero__text">
        Temukan siluet, warna pastel, dan ukuran yang paling pas untuk menemani
        momen istimewamu.
      </p>
      <a class="btn-guide" href="cara_sewa.php">Panduan Ukuran</a>
    </section>

    <main class="catalog">
      <div class="grid" id="productGrid" aria-live="polite"></div>
    </main>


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
      "use strict";
      /* BACKEND: ganti PRODUCTS dengan data dari API, mis. fetch('/api/kebaya').then(r => r.json()).
   Tiap warna punya `img` (foto kebaya pada warna tsb). `base` = index warna default. */
      const PRODUCTS = <?= json_encode(katalog_produk($conn), JSON_HEX_TAG | JSON_HEX_AMP) ?>;

      // Deskripsi tiap produk ditampilkan pada popup detail kebaya.
      
      const STOCK_BY_NAME = <?= json_encode($stokKoleksi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
      const SIZES = ["S", "M", "L", "XL", "XXL"];
      const normalizeText = (value) => String(value || "").trim().toLocaleLowerCase("id-ID");
      function variantsFor(product, colorName) {
        return (STOCK_BY_NAME[product.name] || []).filter(row => normalizeText(row.warna) === normalizeText(colorName));
      }
      function stockFor(product, colorName, sizeName) {
        const color = product.colors.find(item => normalizeText(item.name) === normalizeText(colorName));
        const sizes = color && Array.isArray(color.sizes) ? color.sizes : [];
        if (sizeName) return sizes.filter(item => normalizeText(item.size) === normalizeText(sizeName)).reduce((sum, item) => sum + Number(item.stock || 0), 0);
        // Tampilan stok warna/kartu: 2 pcs, tidak dijumlahkan dari semua ukuran.
        return sizes.reduce((s, i) => s + i.stock, 0);
      }


      const grid = document.getElementById("productGrid");
      const toast = document.getElementById("toast");
      const rupiah = (n) => "Rp. " + n.toLocaleString("id-ID");
      const state = {}; // { [id]: { color: index, size: string|null } }

      const el = (tag, cls, text) => {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined) node.textContent = text;
        return node;
      };

      function showToast(message) {
        toast.textContent = message;
        toast.classList.add("is-show");
        clearTimeout(showToast.t);
        showToast.t = setTimeout(() => toast.classList.remove("is-show"), 2400);
      }

      /* Ganti foto dengan efek fade */
      function swapImage(img, src) {
        if (img.src === src) return;
        img.classList.add("is-swapping");
        const next = new Image();
        next.onload = () => {
          img.src = src;
          requestAnimationFrame(() => img.classList.remove("is-swapping"));
        };
        next.src = src;
      }

      function renderCard(p, index) {
        state[p.id] = { color: p.base, size: null };

        const card = el("article", "card");
        card.style.setProperty("--card-index", index);
        const media = el("div", "card__media");
        const img = el("img", "card__img");
        img.src = p.colors[p.base].img;
        img.alt = `${p.name} warna ${p.colors[p.base].name}`;
        img.loading = "lazy";
        media.append(img);

        const body = el("div", "card__body");
        const title = el("h2", "card__name", `${p.name} - ${p.colors[p.base].label || p.colors[p.base].name}`);
        body.append(title);

        const price = el("p", "card__price");
        price.innerHTML = `<b></b> / ${p.days} hari`;
        price.querySelector("b").textContent = rupiah(p.price);

        const rowColor = el("div", "row row--colors");
        rowColor.append(
          el("span", "", `warna : ${p.colors[p.base].label || p.colors[p.base].name}`),
          el("span"),
        );

        const tampilSisa = (c) => {
          const n = stockFor(p, c.name);
          rowColor.lastChild.textContent = n > 0 ? `${n} stok` : "habis";
          media.classList.toggle("is-habis", n <= 0);
        };
        tampilSisa(p.colors[p.base]);

        const swatches = el("div", "swatches");
        swatches.setAttribute("role", "radiogroup");
        swatches.setAttribute("aria-label", `Pilihan warna ${p.name}`);
        p.colors.forEach((c, i) => {
          const b = el("button", "swatch");
          b.type = "button";
          b.style.background = c.hex;
          b.setAttribute("role", "radio");
          b.setAttribute("aria-label", c.label || c.name);
          b.title = c.label || c.name;
          b.setAttribute("aria-checked", String(i === p.base));
          b.addEventListener("click", () => {
            state[p.id].color = i;
            swatches
              .querySelectorAll(".swatch")
              .forEach((s, k) =>
                s.setAttribute("aria-checked", String(k === i)),
              );
            img.alt = `${p.name} warna ${c.name}`;
            tampilSisa(c);
            title.textContent = `${p.name} - ${c.label || c.name}`;
            rowColor.firstChild.textContent = `warna : ${c.label || c.name}`;
            renderSizes(c);
            swapImage(img, c.img);
          });
          swatches.append(b);
        });

        const rowSize = el("div", "row row--sizes");
        const sizes = el("div", "sizes");
        function renderSizes(color) {
          state[p.id].size = null;
          // Semua ukuran selalu ditampilkan. Ukuran yang belum diinput admin
          // atau stoknya kosong tetap terlihat, tetapi tidak bisa dipilih.
          sizes.replaceChildren(...SIZES.map((s) => {
            const variant = color.sizes.find(v => normalizeText(v.size) === normalizeText(s));
            const b = el("button", "size", s);
            b.type = "button";
            b.dataset.size = s;
            b.disabled = !variant || Number(variant.stock) <= 0;
            b.style.opacity = b.disabled ? ".35" : "";
            b.title = b.disabled
              ? (!variant ? "Ukuran belum tersedia" : "Stok habis")
              : "Pilih ukuran";
            b.setAttribute("aria-pressed", "false");
            b.addEventListener("click", () => {
              if (b.disabled) return;
              state[p.id].size = state[p.id].size === s ? null : s;
              sizes.querySelectorAll(".size").forEach((x) =>
                x.setAttribute("aria-pressed", String(x.dataset.size === state[p.id].size)));
            });
            return b;
          }));
        }
        renderSizes(p.colors[p.base]);
        rowSize.append(el("span", "", "ukuran :"), sizes);

        const btn = el("button", "btn-choose", "Pilih Kebaya");
        btn.type = "button";
        btn.addEventListener("click", () => openKebayaModal(p));

        body.append(
          price,
          rowColor,
          swatches,
          el("div", "divider"),
          rowSize,
          btn,
        );
        card.append(media, body);
        return card;
      }

      /* ===== Interaksi popup pilih kebaya ===== */
      const kebayaModal = document.getElementById("kebayaModal");
      const sizeGuideModal = document.getElementById("sizeGuideModal");
      let activeProduct = null,
        activeColor = 0,
        activeSize = null,
        activeQty = 1;
      function openKebayaModal(product) {
        activeProduct = product;
        activeColor = state[product.id]?.color ?? product.base ?? 0;
        activeSize = null;
        activeQty = 1;
        document.getElementById("modalProductPrice").textContent =
          rupiah(product.price) + ` / ${product.days} hari`;
        document.getElementById("modalDescription").textContent = product.description || "Kebaya pilihan Famira.";
        document.getElementById("modalQty").textContent = activeQty;
        renderModalWarna();
        kebayaModal.hidden = false;
        document.body.classList.add("modal-open");
      }
      /* Foto, nama, stok, dan ukuran popup mengikuti warna yang dipilih */
      function renderModalWarna() {
        const product = activeProduct;
        const color = product.colors[activeColor];
        const label = color.label || color.name;
        document.getElementById("modalProductName").textContent = `${product.name} - ${label}`;
        const photo = document.getElementById("modalProductImage");
        photo.src = color.img;
        photo.alt = `${product.name} warna ${label}`;
        const showStock = (n) => {
          const badge = document.getElementById("modalStock");
          badge.textContent = n > 0 ? `● Tersedia ${n} pcs` : "● Habis";
          badge.classList.toggle("is-habis", n <= 0);
          photo.classList.toggle("is-habis", n <= 0);
          document.getElementById("modalCart").disabled = n <= 0;
          document.getElementById("modalConfirm").disabled = n <= 0;
        };
        showStock(color.sizes.reduce((s, i) => s + i.stock, 0));
        const colors = document.getElementById("modalColors");
        colors.replaceChildren(...product.colors.map((c, index) => {
          const b = el("button", "kebaya-modal__color");
          b.type = "button";
          b.title = c.label || c.name;
          b.setAttribute("aria-label", b.title);
          b.setAttribute("aria-pressed", String(index === activeColor));
          const dot = el("span", "kebaya-modal__dot");
          dot.style.background = c.hex;
          b.append(dot);
          b.addEventListener("click", () => {
            activeColor = index;
            activeSize = null;
            activeQty = 1;
            document.getElementById("modalQty").textContent = activeQty;
            renderModalWarna();
          });
          return b;
        }));
        const sizes = document.getElementById("modalSizes");
        // Popup juga menampilkan seluruh pilihan ukuran S sampai XXL.
        sizes.replaceChildren(...SIZES.map((sizeName) => {
          const variant = color.sizes.find(v => normalizeText(v.size) === normalizeText(sizeName));
          const b = el("button", "kebaya-modal__size", sizeName);
          b.type = "button";
          b.setAttribute("aria-pressed", "false");
          b.disabled = !variant || Number(variant.stock) <= 0;
          b.title = b.disabled
            ? (!variant ? "Ukuran belum tersedia" : "Stok habis")
            : "Pilih ukuran";
          b.addEventListener("click", () => {
            if (b.disabled) return;
            activeSize = sizeName;
            activeQty = 1;
            document.getElementById("modalQty").textContent = activeQty;
            showStock(Number(variant.stock));
            sizes.querySelectorAll("button").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
          });
          return b;
        }));
      }
      function closeKebayaModal() {
        kebayaModal.hidden = true;
        sizeGuideModal.hidden = true;
        document.body.classList.remove("modal-open");
      }
      kebayaModal
        .querySelectorAll("[data-modal-close]")
        .forEach((b) => b.addEventListener("click", closeKebayaModal));
      document.getElementById("openSizeGuide").addEventListener("click", () => {
        sizeGuideModal.hidden = false;
      });
      sizeGuideModal.querySelectorAll("[data-size-guide-close]").forEach((b) =>
        b.addEventListener("click", () => {
          sizeGuideModal.hidden = true;
        }),
      );
      document.getElementById("qtyMinus").addEventListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        activeQty = Math.max(1, activeQty - 1);
        document.getElementById("modalQty").textContent = activeQty;
      });
      document.getElementById("qtyPlus").addEventListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        if (!activeProduct) return;
        const varianAktif = activeSize
          ? activeProduct.colors[activeColor].sizes.find(v => normalizeText(v.size) === normalizeText(activeSize))
          : null;
        // Sebelum ukuran dipilih, tombol jumlah tetap aktif mengikuti stok warna.
        const stokAktif = varianAktif ? Number(varianAktif.stock) : stockFor(activeProduct, activeProduct.colors[activeColor].name, null);
        if (activeQty < stokAktif) {
          activeQty++;
          document.getElementById("modalQty").textContent = activeQty;
        } else {
          showToast("Jumlah sudah mencapai stok tersedia.");
        }
      });
      document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
          if (!sizeGuideModal.hidden) {
            sizeGuideModal.hidden = true;
          } else if (!kebayaModal.hidden) {
            closeKebayaModal();
          }
        }
      });
      /* ===== Penyimpanan pilihan kebaya ===== */
      const CART_STORAGE_KEY = "famira_cart_multiple_v1";
      let cartItems = [];
      try {
        cartItems = JSON.parse(localStorage.getItem(CART_STORAGE_KEY) || "[]");
        if (!Array.isArray(cartItems)) cartItems = [];
      } catch (error) {
        cartItems = [];
      }

      function saveCart() {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cartItems));
      }

      function addActiveProductToCart() {
        if (!activeProduct) {
          showToast("Pilih kebaya terlebih dahulu.");
          return false;
        }
        if (!activeSize) {
          showToast("Pilih ukuran terlebih dahulu.");
          return false;
        }

        const selectedColor = activeProduct.colors[activeColor];
        if (stockFor(activeProduct, selectedColor.name, activeSize) < activeQty) {
          showToast("Stok untuk warna dan ukuran ini tidak mencukupi.");
          return false;
        }

        const existing = cartItems.find(item =>
          Number(item.id) === Number(activeProduct.id) &&
          normalizeText(item.color) === normalizeText(selectedColor.name) &&
          normalizeText(item.size) === normalizeText(activeSize)
        );
        const variant = selectedColor.sizes.find(v => normalizeText(v.size) === normalizeText(activeSize));

        if (existing) {
          const stock = variant ? Number(variant.stock) : 0;
          if (Number(existing.quantity) + activeQty > stock) {
            showToast("Jumlah gabungan melebihi stok yang tersedia.");
            return false;
          }
          existing.quantity = Number(existing.quantity) + Number(activeQty);
        } else {
          cartItems.push({
            id: activeProduct.id,
            variantId: variant ? variant.id : null,
            name: activeProduct.name,
            price: Number(activeProduct.price || 0),
            days: Number(activeProduct.days || 3),
            description: activeProduct.description || "Kebaya pilihan Famira.",
            image: selectedColor.img,
            color: selectedColor.name,
            colorHex: selectedColor.hex,
            size: activeSize,
            quantity: Number(activeQty)
          });
        }

        saveCart();
        return true;
      }

      /* Ikon keranjang: simpan pilihan lalu buka halaman Keranjang Multiple. */
      const modalCartButton = document.getElementById("modalCart");
      const modalSubmitButton = document.getElementById("modalConfirm");

      modalCartButton.addEventListener("click", function(event) {
        event.preventDefault();
        event.stopPropagation();
        if (addActiveProductToCart()) {
          window.location.href = "keranjang_multiple.php";
        }
      });

      /* Submit: simpan pilihan lalu langsung buka halaman Pemesanan.
         Delegasi capture memastikan klik tetap tertangkap walau ada handler
         lain pada elemen popup yang menghentikan bubbling. */
      document.addEventListener("click", function(event) {
        const submit = event.target.closest("#modalConfirm");
        if (!submit) return;
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
        if (addActiveProductToCart()) {
          window.location.assign("pemesanan.php");
        }
      }, true);

      grid.append(...PRODUCTS.map(renderCard));
      if (!PRODUCTS.length) grid.innerHTML = '<p style="grid-column:1/-1;width:100%;text-align:center">Belum ada kebaya yang tersedia.</p>';
    </script>
  </body>
</html>
