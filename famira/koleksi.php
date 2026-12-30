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
.topbar{height:41px;background:var(--primary);color:#fff;font-size:13px;display:flex;align-items:center;justify-content:space-between;padding:0 47px}
.topbar__promo{display:flex;align-items:center;gap:9px}
.topbar__promo svg{width:24px;height:24px;padding:3px;background:#fff;border-radius:50%;color:var(--primary)}
.topbar__right{display:flex;align-items:center;gap:20px}
.topbar__social{display:flex;gap:12px}
.topbar__social svg{width:18px;height:18px;padding:2px;background:#000;border-radius:4px;color:#fff}
.header{position:sticky;top:0;z-index:20;height:89px;background:var(--soft);border-bottom:1px solid var(--blush);box-shadow:0 4px 4px #F1CFD4;display:flex;align-items:center;justify-content:space-between;padding:0 47px}
.logo{font-family:var(--font-serif);font-style:italic;font-weight:700;font-size:34px;color:var(--wine);letter-spacing:.5px;text-shadow:0 4px 4px #FFB9B9;white-space:nowrap}
.nav{display:flex;align-items:center;gap:6px;padding:4px 40px 4px 38px;border:1px solid var(--primary);border-radius:30px}
.nav a{font-size:20px;padding:3px 22px;border-radius:30px;color:#4F3B14;transition:color .25s,background .25s,box-shadow .25s}
.nav a:hover{color:var(--primary)}
.nav a.is-active{background:var(--primary);color:#fff;box-shadow:0 1px 1px rgba(163,42,42,.25)}
.btn-login{font-size:12px;font-weight:500;color:#743353;background:#FFB9B9;border-radius:15px;padding:6px 32px;transition:transform .2s,box-shadow .2s}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 4px 10px rgba(116,51,83,.25)}
.hero{position:relative;height:380px;overflow:hidden;text-align:center;
  background:radial-gradient(circle at 12% 70%,#FFD6D6 0,transparent 22%),radial-gradient(circle at 88% 30%,#FFD6D6 0,transparent 20%),radial-gradient(circle at 50% 0,#FFF7F7 0,transparent 60%),#FFEBEB}
.hero__crumb{position:absolute;left:47px;top:26px;font-size:14px;color:var(--text-rose)}
.hero__eyebrow{padding-top:54px;font-size:14px;color:var(--text-rose);letter-spacing:.3px}
.hero__title{margin-top:6px;font-family:'Carattere',cursive;font-weight:400;font-size:56px;line-height:1.2;color:var(--wine);text-shadow:0 4px 4px #FFC6C6}
.hero__text{max-width:835px;margin:14px auto 0;font-family:var(--font-serif);font-size:24px;line-height:1.35;color:#990000}
.btn-guide{display:inline-block;margin-top:34px;padding:13px 31px;font:400 24px var(--font-serif);color:#990000;background:#FFF4F4;border:1px solid var(--text-rose);border-radius:20px;box-shadow:0 4px 4px var(--blush);transition:transform .25s,box-shadow .25s}
.btn-guide:hover{transform:translateY(-3px);box-shadow:0 10px 18px rgba(255,127,146,.35)}
.catalog{background:rgba(255,217,217,.33);padding:62px 24px 142px}
.grid{max-width:1212px;margin:0 auto;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:64px 56px}
.card{background:#fff;border:1px solid var(--blush);border-radius:20px;box-shadow:0 4px 4px #FF7F92;transition:transform .35s ease,box-shadow .35s ease}
.card:hover{transform:translateY(-6px);box-shadow:0 14px 26px rgba(255,127,146,.45)}
.card__media{position:relative;overflow:hidden;border-radius:20px 20px 0 0;aspect-ratio:364/357;background:#f4e9e9}
.card__img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .9s cubic-bezier(.2,.7,.2,1),opacity .28s ease,filter .5s}
.card__img.is-swapping{opacity:0}
.card__media::after{ 
  content:"";position:absolute;inset:0;pointer-events:none;
  background:linear-gradient(110deg,transparent 38%,rgba(255,255,255,.55) 50%,transparent 62%);
  transform:translateX(-120%)}
.card__media::before{ 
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
.toast{position:fixed;left:50%;bottom:28px;z-index:50;transform:translate(-50%,30px);opacity:0;pointer-events:none;background:var(--primary);color:#fff;padding:12px 22px;border-radius:30px;font-size:15px;box-shadow:0 8px 20px rgba(143,79,111,.35);transition:opacity .3s,transform .3s}
.toast.is-show{opacity:1;transform:translate(-50%,0)}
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
@media(max-width:1100px){
.footer__inner{grid-template-columns:1fr 1fr}
.nav{gap:2px}
.nav a{padding:7px 12px;font-size:14px}
.logo{font-size:29px}
}
@media(max-width:720px){
.topbar{padding:0 16px}
.topbar__promo span{font-size:10px}
.topbar__right{gap:10px}
.header{padding:12px 16px;flex-wrap:wrap;min-height:auto}
.header .logo{font-size:25px}
.nav{order:3;width:100%;justify-content:center;gap:0;padding:3px}
.nav a{font-size:12px;padding:7px 10px}
.btn-login{font-size:12px;min-width:70px}
.breadcrumb,.contact-wrap{width:calc(100% - 28px)}
.breadcrumb{margin:16px auto 18px}
.contact-wrap{margin-bottom:48px}
.contact-panel{padding:25px 15px}
h1{font-size:29px;margin-bottom:20px}
.contact-card{gap:13px;padding:13px;min-height:88px}
.contact-icon{width:56px;height:56px;flex-basis:56px}
.contact-icon svg{width:30px;height:30px}
.contact-label{font-size:12px}
.contact-value{font-size:14px}
.contact-note{font-size:11px}
.social-title{font-size:25px;margin:25px 0 15px 2px}
.social-links{margin-left:2px}
.social-link{width:58px;height:58px}
.map-section{margin-top:25px}
.map-link img{height:260px}
.map-cta{right:12px;bottom:12px;padding:9px 15px;font-size:12px}
.footer{padding:48px 23px 28px}
.footer__inner{grid-template-columns:1fr 1fr;gap:27px 18px}
.footer .logo{font-size:23px}
.footer__tag{font-size:13px;padding-left:5px}
.footer__social{margin-left:30px}
.footer h3{font-size:15px}
.footer li{font-size:12px}
}
@media(max-width:420px){
.topbar__right>a{display:none}
.nav a{padding:7px 8px;font-size:11px}
.footer__inner{grid-template-columns:1fr}
.footer__tag{white-space:normal}
}
@media(prefers-reduced-motion:reduce){
*,*::before,*::after{scroll-behavior:auto!important;animation-duration:.01ms!important;transition-duration:.01ms!important}
}
button,.btn-guide,.btn-login{ -webkit-tap-highlight-color:transparent }
button:focus-visible,a:focus-visible{outline:3px solid #8F4F6F;outline-offset:3px}
.btn-guide,.btn-login,.btn-choose{
  position:relative;overflow:hidden;isolation:isolate;
}
.btn-guide::after,.btn-login::after,.btn-choose::after{
  content:"";position:absolute;inset:-40% auto -40% -70%;width:45%;
  background:linear-gradient(100deg,transparent,rgba(255,255,255,.65),transparent);
  transform:skewX(-20deg);transition:left .65s ease;z-index:-1;pointer-events:none;
}
.btn-guide:hover::after,.btn-login:hover::after,.btn-choose:hover::after{left:130%}
.btn-guide:active,.btn-login:active,.btn-choose:active{transform:translateY(1px) scale(.985)}
.card{animation:cardRise .65s both;animation-delay:calc(var(--card-index,0) * 70ms)}
@keyframes cardRise{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:760px){
}
@media(max-width:420px){
}
@media(max-width:1100px){
.grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.footer__inner{grid-template-columns:1fr 1fr}
.nav{display:none}
}
@media(max-width:680px){
.topbar{padding:0 16px}
.topbar__promo span{display:none}
.header{padding:0 16px}
.logo{font-size:26px}
.hero__title{font-size:40px}
.hero__text{font-size:18px;padding:0 16px}
.hero__crumb{left:16px}
.grid{grid-template-columns:1fr}
.catalog{padding:40px 16px 80px}
.footer{padding:56px 24px}
.footer__inner{grid-template-columns:1fr}
}
@media(prefers-reduced-motion:reduce){
*{transition-duration:.01ms!important;animation:none!important}
}

/* Popup: sama dengan halaman pelanggan yang sudah login */
body.modal-open{overflow: hidden;}
.kebaya-modal[hidden],
      .size-guide-modal[hidden]{display: none !important;}
.kebaya-modal,
      .size-guide-modal{position: fixed;
        inset: 0;
        z-index: 9999;
        display: grid;
        place-items: center;
        padding: 18px;}
.kebaya-modal__backdrop,
      .size-guide-modal__backdrop{position: absolute;
        inset: 0;
        background: rgba(255, 248, 248, 0.72);
        backdrop-filter: blur(2px);}
.kebaya-modal__box{position: relative;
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
        grid-template-rows: 54px minmax(0, 1fr);}
.kebaya-modal__head{grid-row: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 26px;
        background: #fff;
        border-bottom: 1px solid #f3e5e7;
        gap: 12px;}
.kebaya-modal__head h2{font: 500 17px var(--font-main);
        color: #bd8588;}
.kebaya-modal__close{border: 0;
        background: transparent;
        color: #bd8588;
        font-size: 24px;
        line-height: 1;
        width: 28px;
        height: 28px;}
.kebaya-modal__main{min-height: 0;
        display: grid;
        grid-template-columns: 34% 66%;
        gap: 0;
        padding: 28px 24px 22px;}
.kebaya-modal__image{width: 100%;
        height: 100%;
        min-height: 0;
        max-height: none;
        object-fit: contain;
        background: #f3e8e5;
        border-radius: 13px;
        padding: 8px;}
.kebaya-modal__content{min-width: 0;
        overflow: auto;
        padding: 0 12px 0 28px;
        color: #75464c;}
.kebaya-modal__stock{display: table;
        margin: 0 auto 9px;
        padding: 5px 15px;
        border-radius: 20px;
        background: #d9f3e4;
        color: #347b55;
        font-size: 10px;}
.kebaya-modal__price{font: 600 20px var(--font-serif);
        color: #a65d5d;
        margin: 0 0 5px;}
.kebaya-modal__description{font-size: 10px;
        line-height: 1.55;
        color: #c18a91;
        margin-bottom: 10px;}
.kebaya-modal__label{font-size: 10px;
        font-weight: 600;
        color: #b87983;
        margin: 10px 0 6px;}
.kebaya-modal__colors,
      .kebaya-modal__sizes{display: flex;
        gap: 9px;
        flex-wrap: wrap;}
.kebaya-modal__color{min-width: 86px;
        border: 1px solid #efd4da;
        background: #fff;
        border-radius: 18px;
        padding: 5px 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        color: #9b777b;
        font-size: 10px;}
.kebaya-modal__dot{width: 13px;
        height: 13px;
        border-radius: 50%;
        border: 1px solid #bbb;
        display: inline-block;
        flex: none;}
.kebaya-modal__color[aria-pressed="true"],
      .kebaya-modal__size[aria-pressed="true"]{outline: 1px solid #c17f89;
        background: #fff0f2;}
.kebaya-modal__size{min-width: 27px;
        padding: 4px 6px;
        border: 1px solid #efd4da;
        border-radius: 5px;
        background: #fff;
        color: #9c6c74;
        font-size: 10px;}
.kebaya-modal__quantity{display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 14px;
        padding-top: 10px;
        border-top: 1px solid #f0dfe2;
        font-size: 10px;
        color: #9a6972;}
.quantity-control{display: flex;
        align-items: center;
        gap: 9px;
        border: 0;
        background: transparent;}
.quantity-control button{width: 20px;
        height: 20px;
        border: 0;
        background: transparent;
        color: #9b6471;
        font-size: 15px;}
.quantity-control output{min-width: 15px;
        text-align: center;
        font-size: 11px;
        color: #754652;}
.kebaya-modal__guide{display: block;
        margin-top: 8px;
        border: 0;
        background: transparent;
        color: #98636d;
        text-decoration: underline;
        font-size: 10px;
        padding: 0;}
.kebaya-modal__actions{display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 9px;
        margin-top: 8px;}
.kebaya-modal__cart{display: inline-flex;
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
        box-shadow: 0 2px 4px rgba(120, 70, 80, .2);}
.kebaya-modal__cart svg{display: block;
        width: 19px;
        height: 19px;
        fill: none;
        stroke: #fff;
        stroke-width: 1.9;
        stroke-linecap: round;
        stroke-linejoin: round;
        pointer-events: none;}
.kebaya-modal__cart:hover{background: #a96c79;
        transform: translateY(-1px);}
.kebaya-modal__submit{min-width: 82px;
        padding: 6px 14px;
        border: 0;
        border-radius: 20px;
        background: #b77b84;
        color: #fff;
        font-size: 10px;}
.kebaya-modal__submit:hover{background: #965967;}
.size-guide-modal{z-index: 10001;}
.size-guide-modal__box{position: relative;
        z-index: 1;
        width: min(1140px, calc(100vw - 40px));
        max-height: 92vh;
        overflow: auto;
        background: #fff;
        border: 1px solid #efd5dc;
        border-radius: 13px;
        padding: 48px 48px 44px;
        box-shadow: 0 12px 35px rgba(100, 50, 60, 0.12);
        color: #754652;}
.size-guide-modal__head{display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-bottom: 24px;}
.size-guide-modal__eyebrow{font: 13px var(--font-serif);
        color: #a77b80;}
.size-guide-modal__title{font: 32px var(--font-serif);
        color: #8d303b;
        margin-top: 4px;}
.size-guide-modal__tolerance{background: #f5f0f0;
        border-radius: 25px;
        padding: 12px 22px;
        font-size: 14px;
        color: #876c70;
        white-space: nowrap;}
.size-guide-modal__close{border: 0;
        background: transparent;
        color: #9a6870;
        font-size: 25px;
        padding: 0 2px;}
.size-guide-table{width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        margin: 8px 0 48px;}
.size-guide-table th{text-align: left;
        color: #8b4e5b;
        font-weight: 500;
        padding: 17px 22px;
        border-bottom: 1px solid #e9cbd2;
        white-space: nowrap;}
.size-guide-table td{padding: 22px;
        color: #9b9293;
        border-bottom: 1px solid #efd9de;}
.size-guide-table td:first-child{color: #8b4e5b;
        font-weight: 600;}
.size-guide-callout{position: relative;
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
        color: #a77b80;}
.size-guide-callout:after{content: "✿  ❀     ✿";
        position: absolute;
        right: 30px;
        bottom: 12px;
        color: #d9b6bd;
        font-size: 28px;
        letter-spacing: 18px;
        opacity: 0.65;
        pointer-events: none;}
.size-guide-callout strong{display: block;
        font-size: 20px;
        color: #8b4e5b;
        margin-bottom: 8px;}
@media (max-width: 700px){
.kebaya-modal__box{height: min(680px, calc(100vh - 24px));
          grid-template-rows: 48px minmax(0, 1fr);}
.kebaya-modal__main{grid-template-columns: 1fr;
          grid-template-rows: 190px minmax(0, 1fr);
          padding: 14px;}
.kebaya-modal__image{height: 190px;}
.kebaya-modal__content{padding: 14px 4px 0;}
.size-guide-modal__box{padding: 22px 16px;}
.size-guide-modal__head{align-items: flex-start;}
.size-guide-modal__title{font-size: 25px;}
.size-guide-modal__tolerance{font-size: 10px;
          padding: 8px 10px;}
.size-guide-table{font-size: 10px;
          margin-bottom: 24px;}
.size-guide-table th,
        .size-guide-table td{padding: 10px 5px;}
.size-guide-callout{padding: 16px;
          min-height: 95px;}
.size-guide-callout strong{font-size: 15px;}
}
.kebaya-modal{z-index: 5000 !important;
        padding: 16px;
        background: transparent;
        pointer-events: auto;}
.size-guide-modal{z-index: 5100 !important;
        pointer-events: auto;}
.kebaya-modal__backdrop{background: rgba(90, 40, 60, 0.45);
        backdrop-filter: blur(4px);}
.kebaya-modal__box{width: 100%;
        max-width: 1014px;
        height: auto;
        max-height: calc(100vh - 32px);
        overflow: auto;
        border: 0;
        border-radius: 30px;
        background: rgba(255, 242, 242, 0.97);
        box-shadow: 0 30px 70px rgba(60, 20, 40, 0.4);
        display: block;}
.kebaya-modal__head{height: 84px;
        padding: 0 45px;
        background: #fff;
        border: 0;}
.kebaya-modal__head h2{font: 600 24px var(--font-main);
        color: var(--rose);}
.kebaya-modal__close{display: grid;
        place-items: center;
        width: 33px;
        height: 33px;
        border-radius: 50%;
        background: #ffe9e9;
        color: var(--wine);
        font-size: 23px;
        transition: background .3s, color .3s, transform .3s;}
.kebaya-modal__close:hover{background: var(--wine);
        color: #fff;
        transform: rotate(90deg) scale(1.1);
        box-shadow: 0 4px 10px rgba(147, 46, 46, .4);}
.kebaya-modal__main{grid-template-columns: 330px minmax(0, 1fr);
        gap: 73px;
        padding: 43px 66px 50px 37px;}
.kebaya-modal__image{width: 330px;
        height: 407px;
        aspect-ratio: 330 / 407;
        object-fit: cover;
        padding: 0;
        border-radius: 25px;
        background: #f1e3e3;
        box-shadow: 0 8px 20px rgba(147, 46, 46, .18);}
.kebaya-modal__content{overflow: visible;
        padding: 0;
        color: var(--wine);}
.kebaya-modal__stock{display: inline-flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        padding: 5px 22px;
        border-radius: 25px;
        background: #a4ebc5;
        color: #1d8143;
        font: 600 14px var(--font-main);}
.kebaya-modal__price{margin-top: 6px;
        font: 700 32px var(--font-serif);
        color: #ff6078;}
.kebaya-modal__description{margin: 12px 0 0;
        font-size: 15px;
        line-height: 1.55;
        color: #ff6178;}
.kebaya-modal__label{margin: 22px 0 12px;
        font: 600 16px var(--font-main);
        color: #ff6178;}
.kebaya-modal__colors{gap: 8px 12px;}
.kebaya-modal__color{width: 176px;
        min-height: 41px;
        justify-content: flex-start;
        gap: 14px;
        padding: 4px 14px;
        border: 1px solid #ffa3a3;
        border-radius: 30px;
        box-shadow: 0 2px 2px #ffc6c6;
        color: #a6a6a6;
        font: 500 15px var(--font-main);
        transition: transform .25s, box-shadow .25s, color .25s, border-color .25s, background .25s;}
.kebaya-modal__color:hover{transform: translateY(-3px);
        box-shadow: 0 8px 12px rgba(255, 127, 146, .35);}
.kebaya-modal__dot{width: 27px;
        height: 27px;}
.kebaya-modal__color[aria-pressed="true"]{border-color: #ff6178;
        color: #ff6178;
        background: #fff5f5;
        box-shadow: 0 0 0 2px #ffc6c6, 0 6px 10px rgba(255, 127, 146, .35);}
.kebaya-modal__sizes{gap: 12px;}
.kebaya-modal__size{width: 40px;
        min-width: 40px;
        height: 40px;
        padding: 0;
        border: 1px solid #ffa3a3;
        border-radius: 10px;
        color: #ff6178;
        font: 600 17px var(--font-main);
        transition: transform .2s, background .2s, color .2s, box-shadow .2s;}
.kebaya-modal__size:hover{transform: translateY(-3px);
        box-shadow: 0 6px 10px rgba(255, 127, 146, .35);}
.kebaya-modal__size[aria-pressed="true"]{outline: 0;
        border-color: #ff6078;
        background: #ff6078;
        color: #fff;}
.kebaya-modal__quantity{margin-top: 28px;
        padding: 14px 0 8px;
        border-top: 1px solid #d9a9ae;
        color: #ff6178;
        font-size: 14px;}
.quantity-control{gap: 12px;}
.quantity-control button{width: 30px;
        height: 30px;
        border: 1px solid #ffa3a3;
        border-radius: 50%;
        background: #fff;
        color: #ff6178;
        font-size: 20px;}
.quantity-control output{font-size: 16px; color: var(--wine);}
.quantity-control,
      .quantity-control button{position: relative;
        z-index: 10002;
        pointer-events: auto !important;
        cursor: pointer;
        touch-action: manipulation;}
.kebaya-modal__guide{margin-top: 15px;
        color: var(--text-rose);
        font: 600 15px var(--font-main);}
.kebaya-modal__actions{position: relative;
        z-index: 10010 !important;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 14px;
        margin-top: 22px;
        padding-top: 15px;
        border-top: 1px solid #d9a9ae;
        pointer-events: auto;}
.kebaya-modal__actions button{position: relative;
        z-index: 10011 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        pointer-events: auto !important;
        cursor: pointer;
        touch-action: manipulation;}
.kebaya-modal__cart,
      .kebaya-modal__submit{pointer-events: auto !important;
        cursor: pointer;}
.kebaya-modal__cart svg{pointer-events: none;}
.kebaya-modal__cart{width: 46px;
        height: 46px;
        flex-basis: 46px;
        border: 1px solid #b97884;
        background: #c58b94;
        box-shadow: 0 3px 0 #965967, 0 5px 8px rgba(0,0,0,.16);}
.kebaya-modal__cart svg{width: 22px; height: 22px;}
.kebaya-modal__description{font-size: 13px;
        line-height: 1.7;
        color: #956b73;
        margin: 8px 0 16px;}
.kebaya-modal__submit{min-width: 140px;
        min-height: 46px;
        padding: 0 28px;
        border-radius: 30px;
        background: var(--rose);
        color: #fff;
        font: 600 16px var(--font-main);
        box-shadow: 0 3px 0 #a65d5d, 0 5px 8px rgba(0,0,0,.2);
        transition: .25s;}
.kebaya-modal__submit:hover{background: #a65d5d;
        transform: translateY(-3px);
        box-shadow: 0 7px 0 #7a4444, 0 12px 18px rgba(122,68,68,.35);}
@media (max-width: 850px){
.kebaya-modal__main{grid-template-columns: minmax(0, 1fr);
          gap: 24px;
          padding: 24px;}
.kebaya-modal__image{width: min(100%, 330px);
          height: auto;
          max-height: 360px;
          justify-self: center;
          aspect-ratio: 330 / 300;}
}
@media (max-width: 520px){
.kebaya-modal__head{height: 62px; padding: 0 20px;}
.kebaya-modal__head h2{font-size: 18px;}
.kebaya-modal__main{padding: 18px;}
.kebaya-modal__price{font-size: 25px;}
.kebaya-modal__color{width: auto; min-width: 130px;}
.kebaya-modal__actions{justify-content: stretch;}
.kebaya-modal__submit{flex: 1; min-width: 0;}
}
.kebaya-modal__description{color: #ff6178 !important;}
.card__media.is-habis .card__img,.card__media.is-habis:hover .card__img{filter:blur(5px) grayscale(.35);transform:scale(1.06)}
.kebaya-modal__image.is-habis{filter:blur(5px) grayscale(.35)}
#modalStock.is-habis{background:#fbdada;color:#a22d3d}
.kebaya-modal__actions button:disabled{opacity:.45;cursor:not-allowed!important}
#kebayaModal .kebaya-modal__size:disabled{opacity:.35;cursor:not-allowed;transform:none;box-shadow:none}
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
/* Penyamaan tampilan kartu dengan halaman koleksi publik.
   Bagian ini hanya mengatur visual dan ukuran; event/fitur login tetap memakai JavaScript asli. */
.catalog{background:rgba(255,217,217,.33)!important;padding:62px 24px 142px!important;font-family:var(--font-main)!important;line-height:normal!important;color:#4F3B14!important}
.catalog .grid{max-width:1212px!important;margin:0 auto!important;display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:64px 56px!important}
.catalog .card{display:block!important;position:static!important;height:auto!important;min-width:0!important;background:#fff!important;color:inherit!important;border:1px solid var(--blush)!important;border-radius:20px!important;box-shadow:0 4px 4px #FF7F92!important;overflow:hidden;transition:transform .35s ease,box-shadow .35s ease!important;animation:cardRise .65s both;animation-delay:calc(var(--card-index,0) * 70ms)}
.catalog .card:hover{transform:translateY(-6px)!important;box-shadow:0 14px 26px rgba(255,127,146,.45)!important}
.catalog .card__media{position:relative!important;overflow:hidden!important;border-radius:20px 20px 0 0!important;aspect-ratio:364/357!important;background:#f4e9e9!important;width:100%!important}
.catalog .card__img{width:100%!important;height:100%!important;object-fit:cover!important;display:block!important;transition:transform .9s cubic-bezier(.2,.7,.2,1),opacity .28s ease,filter .5s!important}
.catalog .card__media:hover .card__img{transform:scale(1.07);filter:saturate(1.08) contrast(1.03)}
.catalog .card__body{padding:19px 21px 22px!important}
.catalog .card__name{margin:0!important;font:400 24px/1.2 var(--font-serif)!important;color:#000!important}
.catalog .card__price{margin:10px 0 0!important;color:var(--text-rose)!important;font-family:var(--font-serif)!important;font-size:20px!important}
.catalog .card__price b{font:600 20px var(--font-main)!important}
.catalog .row{display:flex!important;justify-content:space-between!important;align-items:center!important;flex-wrap:nowrap!important;margin:0!important;font-size:16px!important;color:var(--rose)!important}
.catalog .row>*{width:auto!important;max-width:none!important;flex-shrink:1!important;margin-top:0!important;padding:0!important}
.catalog .row--colors{margin-top:22px!important}
.catalog .swatches{display:flex!important;gap:9px!important;margin-top:10px!important;min-height:27px!important}
.catalog .swatch{width:25px!important;height:25px!important;flex:0 0 25px!important;border-radius:50%!important;border:1px solid #ccc!important;padding:0!important;outline:2px solid transparent!important;outline-offset:3px!important;transition:transform .2s,outline-color .2s!important}
.catalog .swatch:hover{transform:scale(1.15)}
.catalog .swatch[aria-checked="true"]{outline-color:var(--rose)!important;filter:brightness(.75);box-shadow:inset 0 0 0 2px rgba(0,0,0,.25)}
.catalog .divider{height:1px!important;background:var(--blush)!important;margin:20px 0 16px!important}
.catalog .row--sizes{align-items:flex-start!important}
.catalog .sizes{display:flex!important;gap:4px!important;flex-wrap:nowrap!important}
.catalog .size{width:28px!important;height:28px!important;flex:0 0 28px!important;border:1px solid var(--blush)!important;border-radius:5px!important;background:#fff!important;color:#FFA3A3!important;font:600 16px var(--font-main)!important;padding:0!important;transition:background .2s,color .2s,transform .2s!important}
.catalog .size[data-size="XXL"]{font-size:12px!important}
.catalog .size:disabled{opacity:.35!important;cursor:not-allowed!important;transform:none!important;box-shadow:none!important}
.catalog .size:hover:not(:disabled){transform:translateY(-2px);border-color:#FFA3A3!important}
.catalog .size[aria-pressed="true"]{background:#FFA3A3!important;color:#fff!important;border-color:#FFA3A3!important}
.catalog .btn-choose{display:block!important;width:100%!important;height:42px!important;margin-top:34px!important;border:0!important;border-radius:12px!important;background:var(--rose)!important;color:#fff!important;font:400 24px var(--font-serif)!important;box-shadow:0 2px 0 #B07070!important;transition:background .25s,transform .2s,box-shadow .2s!important}
.catalog .btn-choose:hover{background:var(--rose-dark)!important;transform:translateY(-3px)!important;box-shadow:0 6px 0 var(--rose-deep),0 12px 18px rgba(122,68,68,.35)!important}
.catalog .btn-choose:active{transform:translateY(1px)!important;box-shadow:0 1px 0 var(--rose-deep)!important}
@media(max-width:1100px){.catalog .grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:42px 30px!important}}
@media(max-width:680px){.catalog{padding:40px 16px 80px!important}.catalog .grid{grid-template-columns:1fr!important;max-width:430px!important;gap:30px!important}.catalog .card__body{padding:17px 18px 20px!important}}
@media(prefers-reduced-motion:reduce){.catalog .card{animation:none!important}}
</style>
</style>
</head>
<body>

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
              <span>Rekomendasi ukuranmu: <b>–</b></span>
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

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
'use strict';
/* Katalog berasal dari kebaya yang diinput admin (api/produk.php). Pengunjung belum login:
   semua kebaya bisa dilihat, tombol keranjang dan Submit mengarah ke halaman login. */
const LOGIN_URL = 'login.php';
const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];
const grid  = document.getElementById('productGrid');
const toast = document.getElementById('toast');
const rupiah = (n) => 'Rp. ' + n.toLocaleString('id-ID');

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
const kebayaModal = document.getElementById('kebayaModal');
const sizeGuideModal = document.getElementById('sizeGuideModal');
const ukuranTersedia = () => SIZES; // Semua ukuran selalu ditampilkan; ukuran tanpa input admin akan disabled
const byId = (id) => document.getElementById(id);
const tampilStok = (n) => {
  byId('modalStock').textContent = n > 0 ? `● Tersedia ${n} pcs` : '● Habis';
  ['modalStock', 'modalProductImage'].forEach((id) => byId(id).classList.toggle('is-habis', n <= 0));
  ['modalCart', 'modalConfirm'].forEach((id) => { byId(id).disabled = n <= 0; });
};

/* Isi popup mengikuti warna yang dipilih */
function renderModal() {
  const color = activeProduct.colors[activeColor];
  byId('modalProductName').textContent = activeProduct.name;
  byId('modalProductImage').src = color.img;
  byId('modalProductImage').alt = `${activeProduct.name} warna ${color.label}`;
  byId('modalQty').textContent = activeQty;
  tampilStok(activeSize ? Number(color.sizes?.[activeSize]?.stok ?? color.sizes?.[activeSize]?.stock ?? 0) : Number(color.stock ?? 0));

  byId('modalColors').replaceChildren(...activeProduct.colors.map((c, i) => {
    const b = el('button', 'kebaya-modal__color'); b.type = 'button'; b.title = c.label;
    b.setAttribute('aria-label', c.label);
    b.setAttribute('aria-pressed', String(i === activeColor));
    const dot = el('span', 'kebaya-modal__dot'); dot.style.background = c.hex; b.append(dot);
    b.addEventListener('click', () => { activeColor = i; activeSize = null; activeQty = 1; renderModal(); });
    return b;
  }));
  byId('modalSizes').replaceChildren(...ukuranTersedia().map((size) => {
    const variant = color.sizes?.[size];
    const n = Number(variant?.stok ?? variant?.stock ?? 0);
    const b = el('button', 'kebaya-modal__size', size); b.type = 'button';
    b.disabled = n < 1; if (b.disabled) b.title = 'Stok habis';
    b.setAttribute('aria-pressed', String(activeSize === size));
    b.addEventListener('click', () => { activeSize = size; activeQty = 1; renderModal(); });
    return b;
  }));
}
function openProduct(p, colorIndex) {
  activeProduct = p; activeColor = colorIndex; activeSize = null; activeQty = 1;
  byId('modalProductPrice').textContent = `${rupiah(p.price)} / ${p.days} hari`;
  byId('modalDescription').textContent = p.description || 'Kebaya pilihan Famira.';
  renderModal();
  kebayaModal.hidden = false;
  document.body.classList.add('modal-open');
}
function closeProduct() {
  kebayaModal.hidden = true;
  sizeGuideModal.hidden = true;
  document.body.classList.remove('modal-open');
}
function openGuide() { sizeGuideModal.hidden = false; document.body.classList.add('modal-open'); }
function closeGuide() {
  sizeGuideModal.hidden = true;
  if (kebayaModal.hidden) document.body.classList.remove('modal-open');
}
kebayaModal.querySelectorAll('[data-modal-close]').forEach((b) => b.addEventListener('click', closeProduct));
sizeGuideModal.querySelectorAll('[data-size-guide-close]').forEach((b) => b.addEventListener('click', closeGuide));
byId('openSizeGuide').addEventListener('click', openGuide);
byId('openGuideFromHero').addEventListener('click', openGuide);
document.addEventListener('keydown', (e) => {
  if (e.key !== 'Escape') return;
  if (!sizeGuideModal.hidden) closeGuide(); else if (!kebayaModal.hidden) closeProduct();
});
byId('qtyMinus').addEventListener('click', () => { activeQty = Math.max(1, activeQty - 1); byId('modalQty').textContent = activeQty; });
byId('qtyPlus').addEventListener('click', () => {
  if (!activeProduct) return;
  const color = activeProduct.colors[activeColor];
  const maks = activeSize ? color.sizes[activeSize].stok : color.stock;
  if (activeQty < maks) activeQty++; else showToast('Jumlah sudah mencapai stok tersedia.');
  byId('modalQty').textContent = activeQty;
});

/* Belum login: keranjang dan Submit langsung ke halaman login */
['modalCart', 'modalConfirm'].forEach((id) =>
  byId(id).addEventListener('click', () => { window.location.href = LOGIN_URL; }));

function renderCard(p, index) {
  let dipilih = p.base;
  const card = el('article', 'card'); card.style.setProperty('--card-index', index);
  const media = el('div', 'card__media');
  const img = el('img', 'card__img'); img.loading = 'lazy'; media.append(img);
  const name = el('h2', 'card__name');
  const price = el('p', 'card__price'); price.append(el('b', '', rupiah(p.price)), ` / ${p.days} hari`);
  const rowColor = el('div', 'row row--colors'); const label = el('span'); const stok = el('span'); rowColor.append(label, stok);
  const swatches = el('div', 'swatches'); swatches.setAttribute('role', 'radiogroup'); swatches.setAttribute('aria-label', `Pilihan warna ${p.name}`);
  const sizes = el('div', 'sizes');

  const pilihWarna = (i) => {
    dipilih = i;
    const c = p.colors[i];
    if (img.getAttribute('src')) swapImage(img, c.img); else img.src = c.img;
    img.alt = `${p.name} warna ${c.label}`;
    name.textContent = p.name;
    label.textContent = `warna : ${c.label}`;
    stok.textContent = c.stock > 0 ? `${c.stock} stok` : 'habis';
    media.classList.toggle('is-habis', c.stock <= 0);
    [...swatches.children].forEach((s, k) => s.setAttribute('aria-checked', String(k === i)));
    sizes.replaceChildren(...ukuranTersedia().map((nama) => {
      const b = el('button', 'size', nama); b.type = 'button'; b.dataset.size = nama;
      const variant = c.sizes?.[nama];
      const stokUkuran = Number(variant?.stok ?? variant?.stock ?? 0);
      b.disabled = stokUkuran < 1; b.style.opacity = b.disabled ? '.35' : '';
      b.addEventListener('click', () => [...sizes.children].forEach((x) => x.setAttribute('aria-pressed', String(x === b))));
      return b;
    }));
  };
  p.colors.forEach((c, i) => {
    const b = el('button', 'swatch'); b.type = 'button'; b.style.background = c.hex; b.title = c.label;
    b.setAttribute('role', 'radio'); b.setAttribute('aria-label', c.label);
    b.addEventListener('click', () => pilihWarna(i));
    swatches.append(b);
  });
  pilihWarna(dipilih);

  const rowSize = el('div', 'row row--sizes'); rowSize.append(el('span', '', 'ukuran :'), sizes);
  const btn = el('button', 'btn-choose', 'Pilih Kebaya'); btn.type = 'button';
  btn.addEventListener('click', () => openProduct(p, dipilih));
  const body = el('div', 'card__body');
  body.append(name, price, rowColor, swatches, el('div', 'divider'), rowSize, btn);
  card.append(media, body); return card;
}

async function muatKatalog() {
  try {
    const res = await fetch('api/produk.php', { credentials: 'same-origin' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const { products } = await res.json();
    if (!products.length) { grid.replaceChildren(el('p', '', 'Belum ada kebaya yang tersedia.')); return; }
    products.forEach((p) => { p.base = Math.max(0, p.colors.findIndex((c) => c.stock > 0)); });
    grid.replaceChildren(...products.map(renderCard));
  } catch (err) {
    console.warn('Katalog gagal dimuat', err);
    grid.replaceChildren(el('p', '', 'Katalog sedang tidak tersedia. Muat ulang halaman untuk mencoba lagi.'));
  }
}
muatKatalog();
</script>
</body>
</html>
