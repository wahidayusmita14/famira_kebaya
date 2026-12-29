<?php
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/../config.php';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pilih Periode Sewa | Famira Kebaya</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#914d70;--wine:#932e2e;--rose:#c48181;--blush:#ffc6c6;--font-main:'Poppins',sans-serif;--font-serif:'Cardo',serif}*{box-sizing:border-box}body{margin:0;background:#fffafa;color:#67464e;font-family:var(--font-main)}.calendar-page{max-width:1080px;margin:42px auto 65px;padding:0 25px}.calendar-card{background:#fff;border:1px solid #efcbd2;box-shadow:0 4px 12px #f2dfe2;border-radius:3px;overflow:hidden}.calendar-title{font:italic 30px var(--font-serif);color:#a65d6b;padding:18px 35px;border-bottom:1px solid #f1d7dc}.calendar-controls{background:#ffdddd;padding:22px 34px 28px;display:grid;grid-template-columns:repeat(3,1fr);gap:24px}.field label{display:block;font-size:12px;color:#a65d6b;margin-bottom:8px}.field select,.field input{width:100%;height:40px;border:1px solid #e8bfc7;border-radius:9px;background:#fff;padding:0 12px;color:#80636a;font-size:12px}.field small{font-size:9px;color:#ae7e87}.calendar-area{padding:28px 26px 14px;display:grid;grid-template-columns:1fr 1fr;gap:24px}.month{border:1px solid #e6d9db;border-radius:7px;box-shadow:0 2px 5px #0000000b;padding:14px 16px 17px;min-height:275px}.month-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;color:#292929}.month-head strong{font-size:15px;font-weight:500}.month-head button{border:0;background:transparent;font-size:20px;color:#7a5960;cursor:pointer}.week,.days{display:grid;grid-template-columns:repeat(7,1fr);text-align:center}.week span{font-size:10px;color:#aaa;padding:5px 0 9px}.week span:first-child{color:#d27e91}.day{height:31px;border:0;background:transparent;border-radius:50%;font-size:11px;color:#444;cursor:pointer}.day:hover{background:#fbe3e7}.day.muted{color:#ccc}.day.disabled{color:#ddd;cursor:not-allowed}.day.selected{background:#c48181;color:#fff}.day.in-range{background:#f9e2e6;border-radius:0;color:#8d4d5c}.day.start{border-radius:50% 0 0 50%}.day.finish{border-radius:0 50% 50% 0}.legend{padding:0 28px 14px;color:#a77b80;font-size:10px}.calendar-actions{display:flex;justify-content:flex-end;padding:0 26px 18px}.btn-save{border:0;border-radius:5px;background:#f7cbd2;color:#9c6370;padding:9px 25px;font-size:11px;cursor:pointer}.btn-save:hover{background:#eeb7c2}.selection{padding:0 26px 15px;font-size:12px;color:#95626d}.back{display:inline-block;margin-bottom:14px;color:#a66b77;text-decoration:none;font-size:12px}.notice{margin:0 26px 14px;background:#fff0f0;border-radius:8px;padding:10px;color:#985a68;font-size:11px}
@media(max-width:700px){.calendar-controls{grid-template-columns:1fr;gap:12px;padding:18px}.calendar-area{grid-template-columns:1fr;padding:16px;gap:14px}.calendar-title{padding:16px 20px}.month{min-height:245px}.calendar-page{margin:25px auto}.day{height:29px}}
</style>
</head>
<body>
<?php include __DIR__ . '/../include_login/header.php'; ?>
<main class="calendar-page">
<a href="pemesanan.php" class="back">← Kembali ke Form Pemesanan</a>
<section class="calendar-card">
<h1 class="calendar-title">Pilih Periode Sewa</h1>
<div class="calendar-controls">
 <div class="field"><label for="duration">Durasi</label><select id="duration"><option value="3" selected>3 hari</option><option value="4">4 hari</option><option value="5">5 hari</option><option value="6">6 hari</option><option value="7">7 hari</option></select></div>
 <div class="field"><label for="startDate">Mulai dari</label><input type="date" id="startDate"></div>
 <div class="field"><label for="endDate">Sampai</label><input type="date" id="endDate"><small>Minimal 3 hari. Lebih dari 3 hari tambah Rp 5.000 per hari.</small></div>
</div>
<div class="calendar-area"><div class="month" id="monthA"></div><div class="month" id="monthB"></div></div>
<div class="selection" id="selectionText">Pilih tanggal mulai, lalu tanggal pengembalian.</div>
<div class="legend">Klik tanggal pertama untuk mulai sewa, lalu klik tanggal kedua untuk pengembalian.</div>
<div class="calendar-actions"><button type="button" class="btn-save" id="saveDates">Simpan</button></div>
</section>
</main>
<?php include __DIR__ . '/../include_login/footer.php'; ?>
<script>
const KEY='famira_rental_dates_v1';const monthA=document.getElementById('monthA'),monthB=document.getElementById('monthB');const startInput=document.getElementById('startDate'),endInput=document.getElementById('endDate'),duration=document.getElementById('duration');let first=new Date();first.setHours(0,0,0,0);let view=new Date(first.getFullYear(),first.getMonth(),1);let start=null,end=null;
const fmt=d=>{if(!d)return'';return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')};const parse=s=>{if(!s)return null;const [y,m,d]=s.split('-').map(Number);return new Date(y,m-1,d)};const same=(a,b)=>a&&b&&fmt(a)===fmt(b);
try{const saved=JSON.parse(localStorage.getItem(KEY)||'{}');start=parse(saved.start);end=parse(saved.end);}catch(e){}
if(start)startInput.value=fmt(start);if(end)endInput.value=fmt(end);
// Sewa minimal 3 hari: tanggal kembali yang terlalu cepat dimajukan ke hari ke-3
function setDates(){if(start&&end){const min=new Date(start);min.setDate(min.getDate()+2);if(end<min)end=min;}startInput.value=fmt(start);endInput.value=fmt(end);document.getElementById('selectionText').textContent=(start?'Mulai: '+start.toLocaleDateString('id-ID'):'Mulai belum dipilih')+'  •  '+(end?'Pengembalian: '+end.toLocaleDateString('id-ID'):'Pengembalian belum dipilih');}
function choose(d){if(d<first)return;if(!start||end){start=d;end=null;}else if(d<start){start=d;end=null;}else{end=d;}setDates();render();}
function renderMonth(el,date){const y=date.getFullYear(),m=date.getMonth();const title=date.toLocaleDateString('id-ID',{month:'long',year:'numeric'});const offset=new Date(y,m,1).getDay();const days=new Date(y,m+1,0).getDate();let html='<div class="month-head"><button type="button" data-move="-1" aria-label="Bulan sebelumnya">‹</button><strong>'+title+'</strong><button type="button" data-move="1" aria-label="Bulan berikutnya">›</button></div><div class="week"><span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span></div><div class="days">';for(let i=0;i<offset;i++)html+='<span></span>';for(let n=1;n<=days;n++){const d=new Date(y,m,n);const past=d<first;const chosen=same(d,start)||same(d,end);const range=start&&end&&d>start&&d<end;html+='<button type="button" class="day '+(past?'disabled ':'')+(chosen?'selected ':'')+(range?'in-range ':'')+(same(d,start)?'start ':'')+(same(d,end)?'finish ':'')+'" data-date="'+fmt(d)+'" '+(past?'disabled':'')+'>'+n+'</button>';}html+='</div>';el.innerHTML=html;el.querySelectorAll('[data-move]').forEach(b=>b.onclick=()=>{view.setMonth(view.getMonth()+Number(b.dataset.move));render()});el.querySelectorAll('[data-date]').forEach(b=>b.onclick=()=>choose(parse(b.dataset.date)));}
function render(){renderMonth(monthA,new Date(view.getFullYear(),view.getMonth(),1));renderMonth(monthB,new Date(view.getFullYear(),view.getMonth()+1,1));}
startInput.addEventListener('change',()=>{start=parse(startInput.value);end=null;setDates();render()});endInput.addEventListener('change',()=>{end=parse(endInput.value);if(start&&end&&end<start){alert('Tanggal pengembalian tidak boleh sebelum tanggal mulai.');end=null;}setDates();render()});duration.addEventListener('change',()=>{if(start){end=new Date(start);end.setDate(end.getDate()+Number(duration.value)-1);setDates();render();}});
document.getElementById('saveDates').addEventListener('click',()=>{if(!start||!end||end<start){alert('Pilih tanggal mulai dan tanggal pengembalian terlebih dahulu.');return;}localStorage.setItem(KEY,JSON.stringify({start:fmt(start),end:fmt(end)}));location.href='pemesanan.php';});setDates();render();
</script>
</body>
</html>
