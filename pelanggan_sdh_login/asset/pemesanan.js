const CART_KEY='famira_cart_multiple_v1';
const DATE_KEY='famira_rental_dates_v1';
const money=n=>'Rp '+Number(n||0).toLocaleString('id-ID');
const list=document.getElementById('itemsList');
let cart=[];
try{cart=JSON.parse(localStorage.getItem(CART_KEY)||'[]');if(!Array.isArray(cart))cart=[];}catch(e){cart=[];}
function save(){localStorage.setItem(CART_KEY,JSON.stringify(cart));render();}
function render(){list.replaceChildren();let qty=0,total=0;
 if(!cart.length){list.innerHTML='<div class="empty">Keranjang masih kosong.<br><a href="koleksi.php">Pilih kebaya dari koleksi</a></div>';}
 cart.forEach((item,i)=>{let q=Number(item.quantity||1),price=Number(item.price||0);qty+=q;total+=q*price;
  const row=document.createElement('article');row.className='order-item';
  const img=document.createElement('img');img.src=item.image||'';img.alt=item.name||'Kebaya';img.onerror=()=>{img.style.visibility='hidden'};
  const info=document.createElement('div');
  const name=document.createElement('div');name.className='item-name';name.textContent=item.name||'Kebaya';
  const meta=document.createElement('div');meta.className='item-meta';meta.textContent=' Ukuran: '+(item.size||'-');const bulat=document.createElement('i');bulat.style.cssText='display:inline-block;width:14px;height:14px;border-radius:50%;border:1px solid #0003;background:'+(item.colorHex||(String(item.color).match(/#[0-9a-f]{6}$/i)||['#ccc'])[0]);meta.prepend(bulat);
  const pr=document.createElement('div');pr.className='item-price';pr.textContent=money(price)+' / kebaya';
  const tools=document.createElement('div');tools.className='qty-tools';
  const minus=document.createElement('button');minus.type='button';minus.textContent='−';minus.onclick=()=>{item.quantity=Math.max(1,q-1);save()};
  const out=document.createElement('output');out.textContent=q+' pcs';
  const plus=document.createElement('button');plus.type='button';plus.textContent='+';plus.onclick=()=>{item.quantity=q+1;save()};
  tools.append(minus,out,plus);info.append(name,meta,pr,tools);
  const remove=document.createElement('button');remove.type='button';remove.className='item-remove';remove.textContent='×';remove.title='Hapus kebaya';remove.onclick=()=>{cart.splice(i,1);save()};
  row.append(img,info,remove);list.append(row);
 });
 // Biaya hari tambahan, sekali per pesanan (angkanya sama dengan config.php)
 const ekstra=Math.max(0,lamaSewa()-3), biaya=cart.length?ekstra*5000:0;
 total+=biaya;
 document.getElementById('barisTambahan').style.display=biaya?'':'none';
 document.getElementById('labelTambahan').textContent='Biaya tambahan ('+ekstra+' hari)';
 document.getElementById('biayaTambahan').textContent=money(biaya);
 const dp=Math.ceil(total/2);document.getElementById('jumlahKebaya').textContent=qty+' pcs';document.getElementById('totalHarga').textContent=money(total);document.getElementById('totalDP').textContent=money(dp);document.getElementById('itemsJson').value=JSON.stringify(cart);document.getElementById('totalHargaInput').value=total;document.getElementById('totalDpInput').value=dp;
}
const start=document.getElementById('tanggalMulai'),end=document.getElementById('tanggalSelesai');
function loadDates(){try{const d=JSON.parse(localStorage.getItem(DATE_KEY)||'{}');if(d.start)start.value=d.start;if(d.end)end.value=d.end;}catch(e){}}
function storeDates(){localStorage.setItem(DATE_KEY,JSON.stringify({start:start.value,end:end.value}));}
// Lama sewa (hari), tanggal mulai dan kembali ikut dihitung
function lamaSewa(){const a=document.getElementById('tanggalMulai').value,b=document.getElementById('tanggalSelesai').value;return a&&b?Math.round((Date.parse(b)-Date.parse(a))/86400000)+1:0;}
// Tanggal kembali paling cepat = hari ke-3; kalau kurang, diisi otomatis
function aturTanggal(){if(start.value){const d=new Date(start.value+'T00:00:00Z');d.setUTCDate(d.getUTCDate()+2);end.min=d.toISOString().slice(0,10);if(!end.value||end.value<end.min)end.value=end.min;storeDates();}render();}
start.addEventListener('change',aturTanggal);end.addEventListener('change',aturTanggal);
document.getElementById('fotoKtp').addEventListener('change',e=>{document.getElementById('fileName').textContent=e.target.files[0]?.name||'Belum ada file dipilih.'});
document.getElementById('orderForm').addEventListener('submit',e=>{if(!cart.length){e.preventDefault();alert('Keranjang masih kosong.');return;}if(lamaSewa()<3){e.preventDefault();alert('Lama sewa minimal 3 hari.');return;}storeDates();});

const paymentMethodModal=document.getElementById('paymentMethodModal');
const bankTransferModal=document.getElementById('bankTransferModal');
const showPaymentModal=()=>{paymentMethodModal.hidden=false;document.body.style.overflow='hidden';};
const closePaymentModals=()=>{paymentMethodModal.hidden=true;bankTransferModal.hidden=true;document.body.style.overflow='';};
document.querySelectorAll('[data-payment-close]').forEach(btn=>btn.addEventListener('click',closePaymentModals));
paymentMethodModal.addEventListener('click',e=>{if(e.target===paymentMethodModal)closePaymentModals();});
bankTransferModal.addEventListener('click',e=>{if(e.target===bankTransferModal)closePaymentModals();});
document.getElementById('chooseBankTransfer').addEventListener('click',()=>{paymentMethodModal.hidden=true;bankTransferModal.hidden=false;startPaymentCountdown();});
const pendingTotal = window.DATA_pemesanan_1_1;
const pendingDp = window.DATA_pemesanan_1_2;
const moneyPayment = n => 'Rp ' + Number(n||0).toLocaleString('id-ID');
const paymentChoiceInput = document.getElementById('pilihanPembayaranInput');
function updatePaymentChoice(){
 const selected=document.querySelector('input[name="pilihan_pembayaran_ui"]:checked')?.value||'dp';
 paymentChoiceInput.value=selected;
 document.getElementById('nominalTerpilih').textContent='Nominal yang harus dibayar: '+(selected==='lunas'?'Lunas ':'DP 50% ')+moneyPayment(selected==='lunas'?pendingTotal:pendingDp);
}
document.getElementById('labelNominalDp').textContent=moneyPayment(pendingDp);
document.getElementById('labelNominalLunas').textContent=moneyPayment(pendingTotal);
document.querySelectorAll('input[name="pilihan_pembayaran_ui"]').forEach(r=>r.addEventListener('change',updatePaymentChoice));
updatePaymentChoice();
document.getElementById('chooseCash').addEventListener('click',()=>{closePaymentModals();alert('Metode bayar di tempat dipilih. Silakan konfirmasi langsung kepada pihak Famira Kebaya.');location.href='riwayat.php';});
const proofInput=document.getElementById('buktiPembayaran');
const proofForm=document.getElementById('proofUploadForm');
const proofStatus=document.getElementById('proofUploadStatus');
const proofText=document.getElementById('proofUploadText');
const proofPreview=document.getElementById('proofFilePreview');
const proofImage=document.getElementById('proofImagePreview');
const proofName=document.getElementById('proofFileName');
const proofSize=document.getElementById('proofFileSize');
let proofObjectUrl=null;
proofInput.addEventListener('change',()=>{
 const file=proofInput.files && proofInput.files[0];
 if(!file){proofForm.classList.remove('has-file');proofPreview.classList.remove('active');proofStatus.textContent='Belum ada file';proofText.textContent='Klik untuk upload bukti pembayaran';return;}
 const allowed=['image/jpeg','image/png','image/webp','application/pdf'];
 if(!allowed.includes(file.type) || file.size>5*1024*1024){
   alert('File harus JPG, PNG, WEBP, atau PDF dengan ukuran maksimal 5 MB.');
   proofInput.value='';proofForm.classList.remove('has-file');proofPreview.classList.remove('active');
   proofStatus.textContent='Belum ada file';proofText.textContent='Klik untuk upload bukti pembayaran';return;
 }
 proofForm.classList.add('has-file');proofPreview.classList.add('active');
 proofStatus.textContent='✓ File terpilih';proofText.textContent='Bukti pembayaran berhasil dipilih';
 proofName.textContent=file.name;proofSize.textContent=(file.size/1024).toFixed(0)+' KB · Siap dikirim';
 if(proofObjectUrl)URL.revokeObjectURL(proofObjectUrl);
 if(file.type.startsWith('image/')){proofObjectUrl=URL.createObjectURL(file);proofImage.src=proofObjectUrl;proofImage.hidden=false;}
 else{proofImage.removeAttribute('src');proofImage.hidden=true;}
});
async function copyBankNumber(button){
 const value=button.dataset.copy||'';
 try{
   if(navigator.clipboard && window.isSecureContext){await navigator.clipboard.writeText(value);}
   else{
     const temp=document.createElement('textarea');temp.value=value;temp.style.position='fixed';temp.style.opacity='0';document.body.appendChild(temp);temp.select();
     const copied=document.execCommand('copy');temp.remove();if(!copied)throw new Error('Copy gagal');
   }
   const old=button.innerHTML;button.classList.add('copied');button.title='Berhasil disalin';button.setAttribute('aria-label','Berhasil disalin');
   button.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
   setTimeout(()=>{button.innerHTML=old;button.classList.remove('copied');button.title='Salin nomor rekening';button.setAttribute('aria-label','Salin nomor rekening');},1400);
 }catch(err){alert('Nomor tidak berhasil disalin. Silakan salin secara manual: '+value);}
}
document.querySelectorAll('.copy-bank').forEach(button=>button.addEventListener('click',()=>copyBankNumber(button)));
const paymentDeadline = window.DATA_pemesanan_1_3;
const paymentExpiredOnLoad = window.DATA_pemesanan_1_4;
let countdownTimer=null;
function startPaymentCountdown(){
 if(countdownTimer)clearInterval(countdownTimer);
 const update=()=>{
   let remaining=Math.max(0,paymentDeadline-Math.floor(Date.now()/1000));
   const h=Math.floor(remaining/3600),m=Math.floor((remaining%3600)/60),sec=remaining%60;
   document.getElementById('countHours').textContent=String(h).padStart(2,'0');
   document.getElementById('countMinutes').textContent=String(m).padStart(2,'0');
   document.getElementById('countSeconds').textContent=String(sec).padStart(2,'0');
   if(remaining<=0){
     clearInterval(countdownTimer);countdownTimer=null;
     const form=document.getElementById('proofUploadForm');
     if(form)form.hidden=true;
     let notice=document.getElementById('paymentExpired');
     if(!notice){
       notice=document.createElement('div');notice.id='paymentExpired';notice.className='payment-expired';
       notice.textContent='Pembayaran gagal. Batas waktu 24 jam telah habis. Silakan buat pemesanan baru.';
       document.querySelector('.transfer-deadline').after(notice);
     }
   }
 };
 update();
 if(paymentDeadline>Math.floor(Date.now()/1000))countdownTimer=setInterval(update,1000);
}
if(paymentExpiredOnLoad){
 bankTransferModal.hidden=false;document.body.style.overflow='hidden';startPaymentCountdown();
}else if(new URLSearchParams(location.search).get('tersimpan')==='1'||new URLSearchParams(location.search).get('bukti')==='1'){
 showPaymentModal();
}

loadDates();aturTanggal();
