<?php require_once __DIR__ . '/../config.php';
if (pelangganSudahLogin()) { header('Location: ../pelanggan_sdh_login/beranda.php'); exit; } ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Koleksi Kebaya | Famira Kebaya</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Kapakana&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{
  --primary:#8F4F6F; --rose:#C48181; --rose-dark:#A65D5D; --rose-deep:#7A4444;
  --blush:#FFC6C6; --soft:#FFF2F2; --text-rose:#B76B6B; --wine:#932E2E;
  --font-main:'Poppins',sans-serif; --font-serif:'Cardo',serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
[hidden]{display:none!important}
body{font-family:var(--font-main);background:#fff;color:#4F3B14}
a{color:inherit;text-decoration:none}
button{font-family:inherit;cursor:pointer}
svg{display:block}

/* ===== Top bar ===== */
.topbar{height:41px;background:var(--primary);color:#fff;font-size:13px;display:flex;align-items:center;justify-content:space-between;padding:0 47px}
.topbar__promo{display:flex;align-items:center;gap:9px}
.topbar__promo svg{width:24px;height:24px;padding:3px;background:#fff;border-radius:50%;color:var(--primary)}
.topbar__right{display:flex;align-items:center;gap:20px}
.topbar__social{display:flex;gap:12px}
.topbar__social svg{width:18px;height:18px;padding:2px;background:#000;border-radius:4px;color:#fff}

/* ===== Header ===== */
.header{position:sticky;top:0;z-index:20;height:89px;background:var(--soft);border-bottom:1px solid var(--blush);box-shadow:0 4px 4px #F1CFD4;display:flex;align-items:center;justify-content:space-between;padding:0 47px}
.logo{font-family:var(--font-serif);font-style:italic;font-weight:700;font-size:34px;color:var(--wine);letter-spacing:.5px;text-shadow:0 4px 4px #FFB9B9;white-space:nowrap}
.nav{display:flex;align-items:center;gap:6px;padding:4px 40px 4px 38px;border:1px solid var(--primary);border-radius:30px}
.nav a{font-size:20px;padding:3px 22px;border-radius:30px;color:#4F3B14;transition:color .25s,background .25s,box-shadow .25s}
.nav a:hover{color:var(--primary)}
.nav a.is-active{background:var(--primary);color:#fff;box-shadow:0 1px 1px rgba(163,42,42,.25)}
.btn-login{font-size:12px;font-weight:500;color:#743353;background:#FFB9B9;border-radius:15px;padding:6px 32px;transition:transform .2s,box-shadow .2s}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 4px 10px rgba(116,51,83,.25)}

/* ===== Hero ===== */
.hero{position:relative;height:380px;overflow:hidden;text-align:center;
  background:radial-gradient(circle at 12% 70%,#FFD6D6 0,transparent 22%),radial-gradient(circle at 88% 30%,#FFD6D6 0,transparent 20%),radial-gradient(circle at 50% 0,#FFF7F7 0,transparent 60%),#FFEBEB}
.hero__crumb{position:absolute;left:47px;top:26px;font-size:14px;color:var(--text-rose)}
.hero__eyebrow{padding-top:54px;font-size:14px;color:var(--text-rose);letter-spacing:.3px}
.hero__title{margin-top:6px;font-family:'Carattere',cursive;font-weight:400;font-size:56px;line-height:1.2;color:var(--wine);text-shadow:0 4px 4px #FFC6C6}
.hero__text{max-width:835px;margin:14px auto 0;font-family:var(--font-serif);font-size:24px;line-height:1.35;color:#990000}
.btn-guide{display:inline-block;margin-top:34px;padding:13px 31px;font:400 24px var(--font-serif);color:#990000;background:#FFF4F4;border:1px solid var(--text-rose);border-radius:20px;box-shadow:0 4px 4px var(--blush);transition:transform .25s,box-shadow .25s}
.btn-guide:hover{transform:translateY(-3px);box-shadow:0 10px 18px rgba(255,127,146,.35)}

/* ===== Grid produk ===== */
.catalog{background:rgba(255,217,217,.33);padding:62px 24px 142px}
.grid{max-width:1212px;margin:0 auto;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:64px 56px}

.card{background:#fff;border:1px solid var(--blush);border-radius:20px;box-shadow:0 4px 4px #FF7F92;transition:transform .35s ease,box-shadow .35s ease}
.card:hover{transform:translateY(-6px);box-shadow:0 14px 26px rgba(255,127,146,.45)}
.card__media{position:relative;overflow:hidden;border-radius:20px 20px 0 0;aspect-ratio:364/357;background:#f4e9e9}
.card__img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .9s cubic-bezier(.2,.7,.2,1),opacity .28s ease,filter .5s}
.card__img.is-swapping{opacity:0}
.card__media::after{ /* kilap */
  content:"";position:absolute;inset:0;pointer-events:none;
  background:linear-gradient(110deg,transparent 38%,rgba(255,255,255,.55) 50%,transparent 62%);
  transform:translateX(-120%)}
.card__media::before{ /* vignette lembut */
  content:"";position:absolute;inset:0;z-index:1;pointer-events:none;opacity:0;transition:opacity .5s;
  background:radial-gradient(circle at 50% 40%,rgba(255,255,255,.22),transparent 65%)}
.card__media:hover .card__img{transform:scale(1.07);filter:saturate(1.08) contrast(1.03)}
.card__media:hover::before{opacity:1}
.card__media:hover::after{transform:translateX(120%);transition:transform 1.1s ease}

.card__body{padding:19px 21px 22px}
.card__name{font:400 24px/1.2 var(--font-serif);color:#000}
.card__price{margin-top:10px;color:var(--text-rose);font-family:var(--font-serif);font-size:20px}
.card__price b{font:600 20px var(--font-main)}
.card__price span{font-size:24px}
.row{display:flex;justify-content:space-between;align-items:center;font-size:16px;color:var(--rose)}
.row--colors{margin-top:22px}
.swatches{display:flex;gap:9px;margin-top:10px;min-height:27px}
.swatch{width:25px;height:25px;border-radius:50%;border:1px solid #ccc;padding:0;outline:2px solid transparent;outline-offset:3px;transition:transform .2s,outline-color .2s}
.swatch:hover{transform:scale(1.15)}
.swatch[aria-checked="true"]{outline-color:var(--rose)}
.swatch:focus-visible{outline-color:var(--primary)}
.swatch[aria-checked="true"]{filter:brightness(.75);box-shadow:inset 0 0 0 2px rgba(0,0,0,.25)}
.divider{height:1px;background:var(--blush);margin:20px 0 16px}
.row--sizes{align-items:flex-start}
.sizes{display:flex;gap:4px}
.size{width:28px;height:28px;border:1px solid var(--blush);border-radius:5px;background:#fff;color:#FFA3A3;font:600 16px var(--font-main);padding:0;transition:background .2s,color .2s,transform .2s}
.size[data-size="XXL"]{font-size:12px}
.size:hover{transform:translateY(-2px);border-color:#FFA3A3}
.size[aria-pressed="true"]{background:#FFA3A3;color:#fff;border-color:#FFA3A3}

.btn-choose{display:block;width:100%;height:42px;margin-top:34px;border:0;border-radius:12px;background:var(--rose);color:#fff;font:400 24px var(--font-serif);
  box-shadow:0 2px 0 #B07070;transition:background .25s,transform .2s,box-shadow .2s}
.btn-choose:hover{background:var(--rose-dark);transform:translateY(-3px);box-shadow:0 6px 0 var(--rose-deep),0 12px 18px rgba(122,68,68,.35)}
.btn-choose:active{transform:translateY(1px);box-shadow:0 1px 0 var(--rose-deep)}
.btn-choose:focus-visible{outline:3px solid var(--primary);outline-offset:3px}

/* ===== Toast ===== */
.toast{position:fixed;left:50%;bottom:28px;z-index:50;transform:translate(-50%,30px);opacity:0;pointer-events:none;background:var(--primary);color:#fff;padding:12px 22px;border-radius:30px;font-size:15px;box-shadow:0 8px 20px rgba(143,79,111,.35);transition:opacity .3s,transform .3s}
.toast.is-show{opacity:1;transform:translate(-50%,0)}
/* FOOTER: mengikuti halaman koleksi Famira */
.footer{background:var(--primary);color:#fff;padding:70px 64px 55px}
.footer__inner{max-width:1272px;margin:0 auto;display:grid;grid-template-columns:1.5fr 1fr 1.1fr 1.3fr;gap:32px}
.footer .logo{color:#fff;font-size:34px}
.footer__tag{margin-top:18px;font-family:var(--font-serif);font-style:italic;font-size:16px;line-height:1.5;padding-left:25px;color:#f8e8ee}
.footer__social{display:flex;gap:15px;margin:20px 0 0 80px}
.footer__social a{display:grid;place-items:center;width:25px;height:25px;color:#fff;transition:transform .2s,color .2s}
.footer__social a:hover{transform:translateY(-3px);color:#ffd0d8}
.footer__social svg{width:23px;height:23px}
.footer h3{font-size:19px;font-weight:600;margin-bottom:16px;color:#fff}
.footer li{list-style:none;font-size:15px;font-weight:300;margin-bottom:11px;color:#f7eaf0}
.footer li a{transition:padding-left .25s,color .25s}
.footer li a:hover{padding-left:6px;color:#ffd0d8}
.footer .contact li{display:flex;align-items:flex-start;gap:10px;font-weight:300}
.footer .contact svg{width:17px;height:17px;flex:none;margin-top:3px}
.footer-bottom{max-width:1272px;margin:30px auto 0;padding-top:17px;border-top:1px solid #ffffff35;text-align:center;font-size:12px;color:#f2dce5}

@keyframes riseIn{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:1100px){.footer__inner{grid-template-columns:1fr 1fr}.nav{gap:2px}.nav a{padding:7px 12px;font-size:14px}.logo{font-size:29px}}
@media(max-width:720px){
 .topbar{padding:0 16px}.topbar__promo span{font-size:10px}.topbar__right{gap:10px}
 .header{padding:12px 16px;flex-wrap:wrap;min-height:auto}.header .logo{font-size:25px}.nav{order:3;width:100%;justify-content:center;gap:0;padding:3px}.nav a{font-size:12px;padding:7px 10px}.btn-login{font-size:12px;min-width:70px}
 .breadcrumb,.contact-wrap{width:calc(100% - 28px)}.breadcrumb{margin:16px auto 18px}.contact-wrap{margin-bottom:48px}
 .contact-panel{padding:25px 15px}h1{font-size:29px;margin-bottom:20px}
 .contact-card{gap:13px;padding:13px;min-height:88px}.contact-icon{width:56px;height:56px;flex-basis:56px}.contact-icon svg{width:30px;height:30px}
 .contact-label{font-size:12px}.contact-value{font-size:14px}.contact-note{font-size:11px}
 .social-title{font-size:25px;margin:25px 0 15px 2px}.social-links{margin-left:2px}.social-link{width:58px;height:58px}
 .map-section{margin-top:25px}.map-link img{height:260px}.map-cta{right:12px;bottom:12px;padding:9px 15px;font-size:12px}
 .footer{padding:48px 23px 28px}.footer__inner{grid-template-columns:1fr 1fr;gap:27px 18px}.footer .logo{font-size:23px}.footer__tag{font-size:13px;padding-left:5px}.footer__social{margin-left:30px}.footer h3{font-size:15px}.footer li{font-size:12px}
}
@media(max-width:420px){.topbar__right>a{display:none}.nav a{padding:7px 8px;font-size:11px}.footer__inner{grid-template-columns:1fr}.footer__tag{white-space:normal}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;animation-duration:.01ms!important;transition-duration:.01ms!important}}


/* ===== Animasi tombol dan popup Famira ===== */
button,.btn-guide,.btn-login{ -webkit-tap-highlight-color:transparent }
button:focus-visible,a:focus-visible{outline:3px solid #8F4F6F;outline-offset:3px}
.btn-guide,.btn-login,.btn-choose,.modal__action,.qty button,.modal__close,.guide__close{
  position:relative;overflow:hidden;isolation:isolate;
}
.btn-guide::after,.btn-login::after,.btn-choose::after,.modal__action::after{
  content:"";position:absolute;inset:-40% auto -40% -70%;width:45%;
  background:linear-gradient(100deg,transparent,rgba(255,255,255,.65),transparent);
  transform:skewX(-20deg);transition:left .65s ease;z-index:-1;pointer-events:none;
}
.btn-guide:hover::after,.btn-login:hover::after,.btn-choose:hover::after,.modal__action:hover::after{left:130%}
.btn-guide:active,.btn-login:active,.btn-choose:active,.modal__action:active{transform:translateY(1px) scale(.985)}
.card{animation:cardRise .65s both;animation-delay:calc(var(--card-index,0) * 70ms)}
@keyframes cardRise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
.modal-backdrop{position:fixed;inset:0;z-index:100;background:rgba(45,25,32,.48);backdrop-filter:blur(5px);display:grid;place-items:center;padding:22px;opacity:0;visibility:hidden;transition:opacity .28s ease,visibility .28s ease}
.modal-backdrop.is-open{opacity:1;visibility:visible}
.modal-panel{width:min(1014px,100%);max-height:min(92vh,900px);overflow:auto;background:#fff;border-radius:15px;box-shadow:0 24px 70px rgba(65,25,40,.28);transform:translateY(24px) scale(.98);transition:transform .32s cubic-bezier(.2,.8,.2,1)}
.modal-backdrop.is-open .modal-panel{transform:translateY(0) scale(1)}
.modal__header{min-height:84px;padding:20px 34px;display:flex;align-items:center;justify-content:space-between;background:#fff}
.modal__heading{font-size:25px;color:var(--rose);font-weight:600}
.modal__close,.guide__close{width:38px;height:38px;border:0;border-radius:50%;background:#fff0f0;color:#8f3434;font-size:27px;line-height:1;transition:background .2s,transform .2s}
.modal__close:hover,.guide__close:hover{background:#ffdada;transform:rotate(90deg)}
.modal__content{background:#fff5f5;padding:34px 36px 48px;display:grid;grid-template-columns:minmax(250px,.82fr) minmax(0,1.18fr);gap:7%;align-items:start}
.modal__photo-wrap{height:410px;border-radius:24px;overflow:hidden;background:#eadfda}
.modal__photo{width:100%;height:100%;object-fit:cover;display:block;transition:opacity .25s,transform .5s}
.modal__photo-wrap:hover .modal__photo{transform:scale(1.035)}
.modal__info{min-width:0;color:#e66f8c}
.modal__stock{display:inline-flex;align-items:center;gap:10px;padding:6px 18px;border-radius:30px;background:#a9e8cb;color:#287e58;font-size:14px;font-weight:600}
.modal__title{font:700 34px/1.2 var(--font-serif);color:#8e3434;margin:20px 0 12px}
.modal__price{font:700 30px var(--font-serif);color:#ee6687;margin-bottom:12px}
.modal__price small{font-size:15px;font-weight:400;color:#c77b8b}
.modal__description{font-size:16px;line-height:1.65;color:#df7890;margin-bottom:22px}
.modal__label{font-size:16px;font-weight:600;color:#e66f8c;margin:18px 0 10px}
.modal__colors{display:flex;flex-wrap:wrap;gap:9px}
.modal__color{min-width:145px;display:flex;align-items:center;gap:10px;justify-content:center;padding:8px 14px;border:1px solid #efb1bd;border-radius:28px;background:#fff;color:#d98b9b;box-shadow:0 3px 4px rgba(180,100,115,.13);transition:all .22s}
.modal__color:hover{transform:translateY(-2px);box-shadow:0 6px 12px rgba(180,100,115,.2)}
.modal__color[aria-pressed=true]{border-color:#c77b8b;background:#fff0f2;color:#9c4b5b;box-shadow:0 0 0 2px rgba(199,123,139,.12)}
.modal__dot{width:30px;height:30px;flex:none;border:1px solid #ddd;border-radius:50%}
.modal__size-row{display:flex;justify-content:space-between;gap:16px;align-items:end;flex-wrap:wrap}
.modal__sizes{display:flex;gap:8px;flex-wrap:wrap}
.modal__size{width:40px;height:41px;border:1px solid #eaa3b1;border-radius:10px;background:#fff;color:#df6f88;font-weight:600;font-size:16px;transition:all .2s}
.modal__size:hover{transform:translateY(-3px);box-shadow:0 5px 10px #f4cbd2}
.modal__size[aria-pressed=true]{background:#ee6687;color:#fff;border-color:#ee6687;box-shadow:0 4px 9px #edb4c0}
.modal__recommended{text-align:center;color:#d87b8e;font-size:13px}
.modal__recommended strong{display:block;margin:7px auto 0;width:40px;height:40px;border-radius:10px;background:#ee6687;color:#fff;font-size:18px;line-height:40px}
.modal__guide-link{border:0;background:transparent;padding:0;color:#b47b80;font:600 16px var(--font-main);text-decoration:none;cursor:pointer;transition:color .2s}.modal__guide-link:hover{color:#8e3434;text-decoration:underline}.modal__bottom{margin-top:54px;border-bottom:1px solid #9c7777;padding:0 2px 10px;display:flex;justify-content:space-between;align-items:center;color:#b47b80;font-weight:600}
.qty{display:flex;align-items:center;gap:12px}
.qty button{border:0;background:transparent;color:#d96f87;font-size:24px;width:24px;height:28px;line-height:1}
.qty output{min-width:30px;text-align:center;background:#fff;border-radius:50%;padding:5px;color:#c77b8b;font-weight:500}
.modal__actions{display:flex;justify-content:flex-end;align-items:center;gap:14px;margin-top:14px}
.modal__action{min-width:120px;padding:10px 24px;border:0;border-radius:28px;background:#c77b80;color:white;font-weight:600;font-size:16px;box-shadow:0 4px 0 #a96269,0 7px 13px rgba(130,65,75,.15);transition:all .2s}
.modal__action:hover{background:#a95763;transform:translateY(-3px);box-shadow:0 6px 0 #85434d,0 12px 18px rgba(130,65,75,.24)}
.modal__cart{width:44px;height:42px;min-width:44px;padding:0;font-size:20px}
.guide-panel{width:min(751px,100%);background:#fff;border:1px solid #f3cbd1;border-radius:13px;padding:24px 38px 32px;box-shadow:0 24px 70px rgba(65,25,40,.28);transform:translateY(20px) scale(.98);transition:transform .3s}
.modal-backdrop.is-open .guide-panel{transform:translateY(0) scale(1)}
.guide__top{display:flex;justify-content:space-between;align-items:center;gap:12px}
.guide__eyebrow{font-size:11px;letter-spacing:.4px;color:#b9878d}
.guide__title{font:400 26px var(--font-serif);color:#8e3434;margin-top:3px}
.guide__tolerance{background:#f4eeee;border-radius:24px;padding:10px 17px;color:#777;font-size:12px;white-space:nowrap}
.guide__table-wrap{overflow-x:auto;margin-top:20px}
.guide__table{width:100%;border-collapse:collapse;min-width:570px;font-size:13px}
.guide__table th{padding:15px 9px;text-align:left;color:#8e3434;font-weight:500;border-bottom:1px solid #f1cbd1;white-space:nowrap}
.guide__table td{padding:20px 9px;color:#999;border-bottom:1px solid #f1cbd1;white-space:nowrap}
.guide__table td:first-child{color:#8e3434;font-weight:600}
.guide__note{margin-top:38px;padding:16px 24px;border:1px solid #f0cbd0;border-radius:14px;background:linear-gradient(110deg,#fff0ef,#fff7f5);color:#98616a}
.guide__note strong{display:block;color:#8e3434;margin-bottom:5px;font-size:15px}
.guide__note p{font-size:13px;line-height:1.6}
body.modal-lock{overflow:hidden}
@media(max-width:760px){.modal-backdrop{padding:10px}.modal__header{min-height:66px;padding:14px 18px}.modal__heading{font-size:20px}.modal__content{grid-template-columns:1fr;gap:22px;padding:20px}.modal__photo-wrap{height:min(58vw,360px);max-width:100%}.modal__title{font-size:28px;margin-top:14px}.modal__price{font-size:25px}.modal__bottom{margin-top:32px}.guide-panel{padding:20px 16px}.guide__title{font-size:23px}.guide__tolerance{font-size:10px;padding:8px 10px}.guide__note{margin-top:24px;padding:14px}}
@media(max-width:420px){.modal__color{min-width:calc(50% - 6px);flex:1}.modal__size-row{align-items:start}.modal__recommended{font-size:11px}.modal__actions{gap:10px}.modal__action{min-width:105px}.guide__tolerance{max-width:125px;white-space:normal;text-align:center}}

/* ===== Responsive ===== */
@media(max-width:1100px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.footer__inner{grid-template-columns:1fr 1fr}.nav{display:none}}
@media(max-width:680px){
  .topbar{padding:0 16px}.topbar__promo span{display:none}.header{padding:0 16px}.logo{font-size:26px}
  .hero__title{font-size:40px}.hero__text{font-size:18px;padding:0 16px}.hero__crumb{left:16px}
  .grid{grid-template-columns:1fr}.catalog{padding:40px 16px 80px}.footer{padding:56px 24px}.footer__inner{grid-template-columns:1fr}
}
@media(prefers-reduced-motion:reduce){*{transition-duration:.01ms!important;animation:none!important}}
.modal__size:disabled{opacity:.35;cursor:not-allowed;text-decoration:line-through}
</style>
<style>.color,.modal__color,.kebaya-modal__color{width:34px!important;height:34px!important;min-width:0!important;padding:4px!important;border-radius:50%!important;flex:none}.color i,.modal__dot,.kebaya-modal__dot{display:block!important;width:100%!important;height:100%!important;margin:0!important;border-radius:50%!important;border:1px solid #0003}</style>
</head>
<body>

<div class="topbar">
  <div class="topbar__promo">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4"/><path d="M5 12v8h14v-8M12 8v12M12 8c-3-5-7-2-4 0M12 8c3-5 7-2 4 0"/></svg>
    <span>Free Konsultasi dan styling untuk semua penyewaan</span>
  </div>
  <div class="topbar__right">
    <a href="#">Bantuan</a>
    <div class="topbar__social">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M14 4v10a3 3 0 1 1-3-3v-2a5 5 0 1 0 5 5V9a6 6 0 0 0 4 1.5v-2A4 4 0 0 1 16 4z"/></svg>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.5"/></svg>
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M10 8.5v7l6-3.5z"/></svg>
    </div>
  </div>
</div>

<?php $activePage = 'koleksi'; require __DIR__ . '/includes/navbar.php'; ?>

<section class="hero">
  <p class="hero__crumb">Koleksi / Koleksi kebaya</p>
  <p class="hero__eyebrow">FAMIRA KEBAYA RENTAL</p>
  <h1 class="hero__title">Koleksi Sewa Kebaya &amp; Pilihan Warna</h1>
  <p class="hero__text">Temukan siluet, warna pastel, dan ukuran yang paling pas untuk menemani momen istimewamu.</p>
  <button class="btn-guide" id="openGuideFromHero" type="button">Panduan Ukuran</button>
</section>

<main class="catalog">
  <div class="grid" id="productGrid" aria-live="polite"></div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>


<!-- Popup detail produk -->
<div class="modal-backdrop" id="productModal" aria-hidden="true">
  <section class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <header class="modal__header"><h2 class="modal__heading" id="modalHeading">Detail Kebaya</h2><button class="modal__close" type="button" data-close-product aria-label="Tutup">&times;</button></header>
    <div class="modal__content">
      <div class="modal__photo-wrap"><img class="modal__photo" id="modalPhoto" alt="Foto kebaya"></div>
      <div class="modal__info">
        <span class="modal__stock" id="modalStock">● Tersedia</span>
        <h2 class="modal__title" id="modalTitle">Nama Kebaya</h2>
        <p class="modal__price" id="modalPrice"></p>
        <p class="modal__description" id="modalDescription">Kebaya elegan dengan detail bordir yang anggun untuk menemani momen istimewamu.</p>
        <p class="modal__label">PILIH WARNA:</p><div class="modal__colors" id="modalColors"></div>
        <div class="modal__size-row"><div><p class="modal__label">PILIH UKURAN TERSEDIA:</p><div class="modal__sizes" id="modalSizes"></div></div><div class="modal__recommended">Ukuran yang disarankan<strong id="recommendedSize">M</strong></div></div>
        <div class="modal__bottom"><button type="button" class="modal__guide-link" id="openGuideFromProduct">Panduan ukuran :</button><div class="qty"><button type="button" id="qtyMinus" aria-label="Kurangi jumlah">−</button><output id="qtyValue">1</output><button type="button" id="qtyPlus" aria-label="Tambah jumlah">+</button></div></div>
        <div class="modal__actions"><!-- Tombol Keranjang -->
          <button
              class="modal__cart"
              type="button"
              id="cartButton"
              title="Keranjang">
              🛒
          </button>

          <!-- Tombol Submit -->
          <button
              class="modal__action"
              type="button"
              id="submitButton">
              Submit
          </button></div>
                </div>
              </div>
            </section>
        </div>
<!-- Popup panduan ukuran -->
<div class="modal-backdrop" id="guideModal" aria-hidden="true">
  <section class="guide-panel" role="dialog" aria-modal="true" aria-labelledby="guideTitle">
    <div class="guide__top"><div><p class="guide__eyebrow">SIZE CHART STANDAR</p><h2 class="guide__title" id="guideTitle">Ukuran Kebaya</h2></div><div style="display:flex;align-items:center;gap:10px"><span class="guide__tolerance">Toleransi Jahitan 2–3 cm</span><button class="guide__close" type="button" data-close-guide aria-label="Tutup">&times;</button></div></div>
    <div class="guide__table-wrap"><table class="guide__table"><thead><tr><th>Ukuran</th><th>Lingkar Dada</th><th>Lingkar Pinggang</th><th>Lingkar Pinggul</th><th>Panjang Baju</th></tr></thead><tbody>
      <tr><td>S</td><td>84–88 cm</td><td>68–72 cm</td><td>90–94 cm</td><td>65 cm</td></tr>
      <tr><td>M</td><td>90–94 cm</td><td>74–78 cm</td><td>96–100 cm</td><td>67 cm</td></tr>
      <tr><td>L</td><td>96–100 cm</td><td>80–84 cm</td><td>102–106 cm</td><td>68 cm</td></tr>
      <tr><td>XL</td><td>102–106 cm</td><td>86–90 cm</td><td>108–112 cm</td><td>70 cm</td></tr>
      <tr><td>XXL</td><td>108–114 cm</td><td>92–98 cm</td><td>114–120 cm</td><td>72 cm</td></tr>
    </tbody></table></div>
    <div class="guide__note"><strong>Bingung menentukan ukuran?</strong><p>Konsultasikan lingkar badanmu dengan stylis kami sebelum booking.</p></div>
  </section>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
'use strict';
/* BACKEND: ganti PRODUCTS dengan data dari API, mis. fetch('/api/kebaya').then(r => r.json()).
   Tiap warna punya `img` (foto kebaya pada warna tsb). `base` = index warna default. */
const FALLBACK_PRODUCTS = [];
let PRODUCTS = FALLBACK_PRODUCTS;   // diganti data database setelah api/produk.php berhasil dimuat
let SUGGESTED = null;             // ukuran saran untuk pelanggan yang sedang login
const CHECKOUT_URL = 'pemesanan.html'; // halaman checkout setelah login: sesuaikan dengan nama file Anda

const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];
const grid  = document.getElementById('productGrid');
const toast = document.getElementById('toast');
const rupiah = (n) => 'Rp. ' + n.toLocaleString('id-ID');
const state = {}; // { [id]: { color: index, size: string|null } }

const el = (tag, cls, text) => {
  const node = document.createElement(tag);
  if (cls) node.className = cls;
  if (text !== undefined) node.textContent = text;
  return node;
};

function showToast(message) {
  toast.textContent = message;
  toast.classList.add('is-show');
  clearTimeout(showToast.t);
  showToast.t = setTimeout(() => toast.classList.remove('is-show'), 2400);
}

/* Ganti foto dengan efek fade */
function swapImage(img, src) {
  if (img.src === src) return;
  img.classList.add('is-swapping');
  const next = new Image();
  next.onload = () => { img.src = src; requestAnimationFrame(() => img.classList.remove('is-swapping')); };
  next.src = src;
}


let activeProduct = null;
let activeColor = 0;
let activeSize = null;
let activeQty = 1;
const productModal = document.getElementById('productModal');
const guideModal = document.getElementById('guideModal');
const modalPhoto = document.getElementById('modalPhoto');
const modalColors = document.getElementById('modalColors');
const modalSizes = document.getElementById('modalSizes');
const loginUrl = 'login.html'; // Sesuaikan jika nama file login berbeda.

function openModal(modal) {
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
  document.body.classList.add('modal-lock');
}
function closeModal(modal) {
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
  if (![productModal, guideModal].some(m => m.classList.contains('is-open'))) document.body.classList.remove('modal-lock');
}
function openGuide() { closeModal(productModal); openModal(guideModal); }
document.getElementById('openGuideFromHero').addEventListener('click', openGuide);
document.getElementById('openGuideFromProduct').addEventListener('click', openGuide);
document.querySelectorAll('[data-close-product]').forEach(b => b.addEventListener('click', () => closeModal(productModal)));
document.querySelectorAll('[data-close-guide]').forEach(b => b.addEventListener('click', () => closeModal(guideModal)));
[productModal, guideModal].forEach(modal => modal.addEventListener('click', e => { if (e.target === modal) closeModal(modal); }));
document.addEventListener('keydown', e => { if (e.key === 'Escape') { if (guideModal.classList.contains('is-open')) closeModal(guideModal); else if (productModal.classList.contains('is-open')) closeModal(productModal); } });

function updateModalPhoto() {
  if (!activeProduct) return;
  const selected = activeProduct.colors[activeColor];
  modalPhoto.style.opacity = '0.35';
  const next = new Image();
  next.onload = () => { modalPhoto.src = selected.img; modalPhoto.alt = `${activeProduct.name} warna ${selected.name}`; modalPhoto.style.opacity = '1'; };
  next.onerror = () => { modalPhoto.src = selected.img; modalPhoto.style.opacity = '1'; };
  next.src = selected.img;
}
function renderModalColors() {
  modalColors.replaceChildren();
  activeProduct.colors.forEach((color, index) => {
    const button = el('button', 'modal__color'); button.type = 'button';
    button.setAttribute('aria-pressed', String(index === activeColor));
    const dot = el('span', 'modal__dot'); dot.style.background = color.hex;
    button.append(dot); button.setAttribute('aria-label', color.name);
    button.addEventListener('click', () => { activeColor = index; if (!(((activeProduct.colors[index].sizes || {})[activeSize] || {}).stok > 0)) activeSize = null; renderModalColors(); renderModalSizes(); updateStockLabel(); updateModalPhoto(); });
    modalColors.append(button);
  });
}
function renderModalSizes() {
  modalSizes.replaceChildren();
  SIZES.forEach(size => {
    const button = el('button', 'modal__size', size); button.type = 'button';
    button.setAttribute('aria-pressed', String(activeSize === size));
    const stok = stokUkuran(size); button.disabled = stok < 1; button.title = stok < 1 ? 'Stok habis' : `${stok} tersedia`;
    button.addEventListener('click', () => { activeSize = size; activeQty = Math.min(activeQty, stok); document.getElementById('qtyValue').textContent = activeQty; renderModalSizes(); updateStockLabel(); });
    modalSizes.append(button);
  });
}
function openProduct(p) {
  activeProduct = p; activeColor = p.base; activeSize = null; activeQty = 1;
  document.getElementById('modalHeading').textContent = p.name;
  document.getElementById('modalTitle').textContent = p.name;
  updateStockLabel();
  document.getElementById('modalPrice').innerHTML = '';
  const price = el('span', '', rupiah(p.price));
  const small = el('small', '', ` / ${p.days} hari sewa (set lengkap)`);
  document.getElementById('modalPrice').append(price, small);
  document.getElementById('qtyValue').textContent = activeQty;
  document.getElementById('recommendedSize').textContent = SUGGESTED || '–';
  renderModalColors(); renderModalSizes(); updateModalPhoto(); openModal(productModal);
}
document.getElementById('qtyMinus').addEventListener('click', () => { activeQty = Math.max(1, activeQty - 1); document.getElementById('qtyValue').textContent = activeQty; });
document.getElementById('qtyPlus').addEventListener('click', () => { if (!activeProduct) return; if (activeQty < maxQty()) activeQty++; else showToast('Jumlah melebihi stok yang tersedia.'); document.getElementById('qtyValue').textContent = activeQty; });
function stokUkuran(size) { return (((activeProduct.colors[activeColor].sizes || {})[size] || {}).stok) || 0; }
function maxQty() { return activeSize ? stokUkuran(activeSize) : activeProduct.colors[activeColor].stock; }
function updateStockLabel() {
  const stok = activeSize ? stokUkuran(activeSize) : activeProduct.colors[activeColor].stock;
  document.getElementById('modalStock').textContent = stok > 0 ? `● Tersedia ${stok} pcs` : '● Stok habis';
}

/* Tambah ke keranjang lewat api/keranjang.php. Jika belum login (401) -> arahkan ke halaman login. */
async function kirimPilihan(menujuCheckout) {
  if (!activeProduct) return;
  if (!activeSize) { showToast('Silakan pilih ukuran kebaya terlebih dahulu.'); return; }
  const v = (activeProduct.colors[activeColor].sizes || {})[activeSize];
  if (!v || v.stok < 1) { showToast(v ? 'Ukuran ini sedang habis.' : 'Katalog sedang tidak tersedia, coba lagi nanti.'); return; }
  try {
    const res = await fetch('api/keranjang.php', {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'add', id_varian: v.id_varian, jumlah: activeQty })
    });
    if (res.status === 401) {
      // Simpan pilihan sementara agar bisa dilanjutkan setelah login.
      try { sessionStorage.setItem('famira_selected_kebaya', JSON.stringify({ id_varian: v.id_varian, name: activeProduct.name, color: activeProduct.colors[activeColor].name, size: activeSize, quantity: activeQty })); } catch (e) {}
      showToast('Silakan login terlebih dahulu.');
      setTimeout(() => { window.location.href = loginUrl; }, 1000);
      return;
    }
    const data = await res.json();
    if (!res.ok) { showToast(data.message || 'Gagal menambahkan ke keranjang.'); return; }
    showToast('Ditambahkan ke keranjang.');
    if (menujuCheckout) setTimeout(() => { window.location.href = CHECKOUT_URL; }, 700);
  } catch (err) { showToast('Server tidak dapat dihubungi.'); }
}
document.getElementById('submitButton').addEventListener('click', () => kirimPilihan(true));
document.getElementById('cartButton').addEventListener('click', () => kirimPilihan(false));

function renderCard(p, index) {
  state[p.id] = { color: p.base, size: null };
  const card = el('article', 'card'); card.style.setProperty('--card-index', index);
  const media = el('div', 'card__media');
  const img = el('img', 'card__img'); img.src = p.colors[p.base].img; img.alt = `${p.name} warna ${p.colors[p.base].name}`; img.loading = 'lazy'; media.append(img);
  const body = el('div', 'card__body'); body.append(el('h2', 'card__name', p.name));
  const price = el('p', 'card__price'); price.innerHTML = `<b></b> <span>/</span> ${p.days} hari`; price.querySelector('b').textContent = rupiah(p.price);
  const rowColor = el('div', 'row row--colors'); rowColor.append(el('span', '', 'warna :'), el('span', '', `${p.stock} stok`));
  const swatches = el('div', 'swatches'); swatches.setAttribute('role', 'radiogroup'); swatches.setAttribute('aria-label', `Pilihan warna ${p.name}`);
  p.colors.forEach((c, i) => { const b = el('button', 'swatch'); b.type = 'button'; b.style.background = c.hex; b.setAttribute('role', 'radio'); b.setAttribute('aria-label', c.name); b.setAttribute('aria-checked', String(i === p.base)); b.addEventListener('click', () => { state[p.id].color = i; swatches.querySelectorAll('.swatch').forEach((s,k) => s.setAttribute('aria-checked', String(k === i))); img.alt = `${p.name} warna ${c.name}`; swapImage(img,c.img); }); swatches.append(b); });
  const rowSize = el('div', 'row row--sizes'); const sizes = el('div', 'sizes');
  SIZES.forEach(size => { const b = el('button', 'size', size); b.type = 'button'; b.dataset.size = size; b.setAttribute('aria-pressed','false'); b.addEventListener('click', () => { state[p.id].size = state[p.id].size === size ? null : size; sizes.querySelectorAll('.size').forEach(x => x.setAttribute('aria-pressed', String(x.dataset.size === state[p.id].size))); }); sizes.append(b); });
  rowSize.append(el('span', '', 'ukuran :'), sizes);
  const btn = el('button', 'btn-choose', 'Login untuk memesan'); btn.type = 'button'; btn.addEventListener('click', () => { window.location.href = 'login.php'; });
  body.append(price,rowColor,swatches,el('div','divider'),btn); card.append(media,body); return card;
}


/* Muat katalog dari database (api/produk.php). Foto: pakai foto yang diunggah admin;
   bila belum ada, pakai foto bawaan halaman ini yang namanya sama. Jika API gagal, tampilkan data bawaan. */
function dariApi(p) {
  const lama = FALLBACK_PRODUCTS.find(x => x.name.toLowerCase() === p.name.toLowerCase());
  const foto = (nama) => { const c = lama && lama.colors.find(k => k.name.toLowerCase() === nama.toLowerCase()); return (c || (lama && lama.colors[lama.base]) || {}).img || ''; };
  p.colors.forEach(c => { c.img = c.img || p.img || foto(c.name); });
  if (!p.colors.length) p.colors = [{ name: '-', hex: '#CCCCCC', img: p.img || foto(''), stock: 0, sizes: {} }];
  return p;
}
/* ===== PERBAIKAN FAMIRA =====
   Tempel SEMUA isi file ini di dalam <script> koleksi.php,
   tepat DI ATAS baris  muatKatalog();
   Fungsi bernama sama di bawah ini otomatis menggantikan yang lama. */

const URUTAN = ['S', 'M', 'L', 'XL', 'XXL'];
const rapikan = (t) => String(t || '').trim().replace(/\s+/g, ' ').toLowerCase();
const posisi = (s) => (URUTAN.indexOf(s) + 1) || 99;
const daftarUkuran = (color) => Object.keys(color.sizes).sort((a, b) => posisi(a) - posisi(b));

/* Gabungkan kebaya dengan nama + jenis (+ harga & durasi) yang sama */
function gabungkan(list) {
  const grup = new Map();
  list.forEach((p) => {
    const key = [rapikan(p.name), rapikan(p.jenis || p.kategori), p.price, p.days].join('|');
    if (!grup.has(key)) grup.set(key, { ...p, colors: [], stock: 0, base: 0 });
    const g = grup.get(key);
    (p.colors || []).forEach((c) => {
      let warna = g.colors.find((x) => rapikan(x.name) === rapikan(c.name));
      if (!warna) {
        warna = { name: c.name, hex: c.hex, img: p.img || c.img || '', sizes: {}, stock: 0 };
        g.colors.push(warna);
      }
      Object.entries(c.sizes || {}).forEach(([nama, v]) => {
        const ukuran = nama.trim().toUpperCase();
        const s = warna.sizes[ukuran] || (warna.sizes[ukuran] = { stok: 0, varian: [] });
        const stok = Number(v.stok) || 0;
        s.stok += stok;
        s.varian.push({ id_varian: v.id_varian, stok });
        warna.stock += stok;
        g.stock += stok;
      });
    });
  });
  return [...grup.values()].map((g) => {
    if (!g.colors.length) g.colors = [{ name: '-', hex: '#CCCCCC', img: g.img || '', sizes: {}, stock: 0 }];
    g.base = Math.max(0, g.colors.findIndex((c) => c.stock > 0));
    return g;
  });
}

async function muatKatalog() {
  try {
    const res = await fetch('api/produk.php', { credentials: 'same-origin' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    PRODUCTS = gabungkan(data.products);
    SUGGESTED = data.suggested;
    if (!PRODUCTS.length) { grid.replaceChildren(el('p', '', 'Belum ada kebaya yang tersedia.')); return; }
    grid.replaceChildren(...PRODUCTS.map(renderCard));
  } catch (err) {
    console.warn('Katalog gagal dimuat', err);
    showToast('Katalog sedang tidak tersedia.');
  }
}

function renderCard(p, index) {
  const card = el('article', 'card'); card.style.setProperty('--card-index', index);
  const media = el('div', 'card__media');
  const img = el('img', 'card__img'); img.loading = 'lazy'; img.src = p.colors[p.base].img; img.alt = p.name; media.append(img);
  const price = el('p', 'card__price'); price.append(el('b', '', rupiah(p.price)), ` / ${p.days} hari`);
  const rowColor = el('div', 'row row--colors'); rowColor.append(el('span', '', 'warna :'), el('span', '', `${p.stock} stok`));
  const swatches = el('div', 'swatches');
  const sizes = el('div', 'sizes');
  const tampilUkuran = (c) => sizes.replaceChildren(...daftarUkuran(c).map((nama) => {
    const b = el('button', 'size', nama); b.type = 'button'; b.dataset.size = nama;
    b.disabled = c.sizes[nama].stok < 1; b.style.opacity = b.disabled ? '.35' : '';
    b.addEventListener('click', () => sizes.querySelectorAll('.size').forEach((x) => x.setAttribute('aria-pressed', String(x === b))));
    return b;
  }));
  p.colors.forEach((c, i) => {
    const b = el('button', 'swatch'); b.type = 'button'; b.style.background = c.hex; b.title = c.name;
    b.setAttribute('aria-label', c.name); b.setAttribute('aria-checked', String(i === p.base));
    b.addEventListener('click', () => {
      swatches.querySelectorAll('.swatch').forEach((s) => s.setAttribute('aria-checked', String(s === b)));
      swapImage(img, c.img); tampilUkuran(c);
    });
    swatches.append(b);
  });
  tampilUkuran(p.colors[p.base]);
  const rowSize = el('div', 'row row--sizes'); rowSize.append(el('span', '', 'ukuran :'), sizes);
  const btn = el('button', 'btn-choose', 'Login untuk memesan'); btn.type = 'button';
  btn.addEventListener('click', () => { window.location.href = 'login.php'; });
  const body = el('div', 'card__body');
  body.append(el('h2', 'card__name', p.name), price, rowColor, swatches, el('div', 'divider'), rowSize, btn);
  card.append(media, body); return card;
}

/* Popup hanya menampilkan ukuran yang diinput admin */
function renderModalSizes() {
  modalSizes.replaceChildren(...daftarUkuran(activeProduct.colors[activeColor]).map((size) => {
    const stok = stokUkuran(size);
    const b = el('button', 'modal__size', size); b.type = 'button';
    b.disabled = stok < 1; b.title = stok < 1 ? 'Stok habis' : `${stok} tersedia`;
    b.setAttribute('aria-pressed', String(activeSize === size));
    b.addEventListener('click', () => {
      activeSize = size; activeQty = Math.min(activeQty, stok);
      document.getElementById('qtyValue').textContent = activeQty;
      renderModalSizes(); updateStockLabel();
    });
    return b;
  }));
}

/* Keranjang: respons langsung, anti klik ganda, ada batas waktu */
let sedangKirim = false;
async function kirimPilihan(menujuCheckout) {
  if (!activeProduct || sedangKirim) return;
  if (!activeSize) { showToast('Silakan pilih ukuran kebaya terlebih dahulu.'); return; }
  const data = activeProduct.colors[activeColor].sizes[activeSize];
  if (!data || data.stok < activeQty) { showToast('Stok tidak mencukupi.'); return; }

  const tombol = [document.getElementById('cartButton'), document.getElementById('submitButton')];
  const kunci = (ya) => { sedangKirim = ya; tombol.forEach((t) => { t.disabled = ya; t.style.opacity = ya ? '.6' : ''; }); };
  kunci(true);
  if (!menujuCheckout) closeModal(productModal);   // langsung tutup, tidak menunggu server
  showToast(menujuCheckout ? 'Memproses pesanan…' : 'Menambahkan ke keranjang…');

  let sisa = activeQty;
  try {
    // Jika stok tersebar di beberapa data admin, jumlahnya dibagi otomatis
    for (const v of data.varian) {
      const jumlah = Math.min(sisa, v.stok);
      if (jumlah < 1) continue;
      const res = await fetch('api/keranjang.php', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', id_varian: v.id_varian, jumlah }),
        signal: AbortSignal.timeout(10000)
      });
      if (res.status === 401) { window.location.href = 'login.php'; return; }
      const hasil = await res.json().catch(() => null);
      if (!res.ok || !hasil) throw new Error((hasil && hasil.message) || 'Gagal menambahkan ke keranjang.');
      sisa -= jumlah;
      if (!sisa) break;
    }
    if (menujuCheckout) window.location.href = CHECKOUT_URL;
    else showToast('Ditambahkan ke keranjang.');
  } catch (err) {
    openModal(productModal);
    showToast(err.name === 'Error' ? err.message : 'Koneksi bermasalah. Cek keranjang sebelum mencoba lagi.');
  } finally {
    kunci(false);
  }
}

async function muatKatalog() {
  try {
    const res = await fetch('api/produk.php', { credentials: 'same-origin' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    PRODUCTS = data.products.map(dariApi);
    SUGGESTED = data.suggested;
    if (!PRODUCTS.length) { grid.replaceChildren(el('p', '', 'Belum ada kebaya yang tersedia.')); return; }
  } catch (err) {
    console.warn('Katalog dari database tidak tersedia, ', err);
    showToast('Katalog sedang tidak tersedia.');
  }
  grid.replaceChildren(...PRODUCTS.map((product, index) => renderCard(product, index)));
}
muatKatalog();


</script>
</body>
</html>
