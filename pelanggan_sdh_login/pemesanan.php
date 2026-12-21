<?php
require_once __DIR__ . '/../config.php';

$pesanError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_pemesanan'])) {
    $itemsJson = $_POST['items_json'] ?? '[]';
    $items = json_decode($itemsJson, true);
    if (!is_array($items) || !$items) {
        $pesanError = 'Keranjang masih kosong. Silakan pilih kebaya terlebih dahulu.';
    } elseif (empty($_POST['tanggal_mulai']) || empty($_POST['tanggal_selesai'])) {
        $pesanError = 'Tanggal sewa dan pengembalian wajib dipilih.';
    } elseif (empty($_FILES['foto_ktp']['name']) || $_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK) {
        $pesanError = 'Silakan upload foto KTP terlebih dahulu.';
    } else {
        $mulai = $_POST['tanggal_mulai'];
        $selesai = $_POST['tanggal_selesai'];
        $d1 = DateTime::createFromFormat('Y-m-d', $mulai);
        $d2 = DateTime::createFromFormat('Y-m-d', $selesai);
        if (!$d1 || !$d2 || $d2 < $d1) {
            $pesanError = 'Tanggal pengembalian harus sama atau setelah tanggal mulai sewa.';
        } else {
            $ext = strtolower(pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            if (!in_array($ext, $allowed, true) || $_FILES['foto_ktp']['size'] > 5 * 1024 * 1024) {
                $pesanError = 'File harus JPG, PNG, WEBP, atau PDF dengan ukuran maksimal 5 MB.';
            } else {
                $uploadDir = __DIR__ . '/../uploads/ktp/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
                $namaFile = 'ktp_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $uploadDir . $namaFile)) {
                    $_SESSION['famira_checkout_pending'] = [
                        'items' => $items,
                        'tanggal_mulai' => $mulai,
                        'tanggal_selesai' => $selesai,
                        'foto_ktp' => 'uploads/ktp/' . $namaFile,
                        'total' => (int)($_POST['total_harga'] ?? 0),
                        'dp' => (int)($_POST['total_dp'] ?? 0),
                        'dibuat_pada' => date('Y-m-d H:i:s')
                    ];
                    header('Location: pemesanan.php?tersimpan=1');
                    exit;
                } else {
                    $pesanError = 'Upload gagal. Periksa izin folder uploads/ktp.';
                }
            }
        }
    }
}

$checkoutTersimpan = !empty($_GET['tersimpan']) && !empty($_SESSION['famira_checkout_pending']);
$namaPelanggan = $_SESSION['nama_pelanggan'] ?? 'Pelanggan';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pemesanan | Famira Kebaya</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cardo:ital,wght@0,400;0,700;1,400&family=Carattere&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#914d70;--wine:#932e2e;--rose:#c48181;--soft:#fff2f2;--blush:#ffc6c6;--font-main:'Poppins',sans-serif;--font-serif:'Cardo',serif}
*{box-sizing:border-box}body{margin:0;background:#fffafa;color:#65434b;font-family:var(--font-main)}button,input{font:inherit}.order-page{max-width:1180px;margin:34px auto 58px;padding:0 24px}.crumb{font-size:12px;color:#b77b86;margin-bottom:18px}.page-title{text-align:center;font:italic 36px var(--font-serif);color:var(--wine);margin:0}.page-sub{text-align:center;color:#a77b80;font:16px var(--font-serif);margin:8px 0 28px}.section-pill{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;border-radius:24px;background:#ffdede;color:#8d4c5c;font-size:13px;font-weight:600;margin-bottom:12px}.order-layout{display:grid;grid-template-columns:1.05fr .95fr;gap:34px;align-items:start}.panel{background:#fff;border:1px solid #f0d5d9;border-radius:16px;padding:18px;box-shadow:0 4px 14px #f5dfe3}.items-list{display:grid;gap:12px}.order-item{display:grid;grid-template-columns:84px 1fr auto;gap:12px;align-items:center;border:1px solid #f0d1d6;border-radius:12px;padding:9px;background:#fffafa}.order-item img{width:84px;height:96px;object-fit:cover;border-radius:9px;background:#f7e9e9}.item-name{font:700 17px var(--font-serif);color:#8c4d5b}.item-meta{font-size:11px;color:#a77b80;margin-top:4px}.item-price{font-size:12px;color:#a75d6a;margin-top:6px}.qty-tools{display:flex;align-items:center;gap:8px;margin-top:7px}.qty-tools button,.add-more{border:1px solid #e8b8c0;background:#fff;border-radius:50%;width:24px;height:24px;color:#a65d6d;cursor:pointer}.qty-tools output{font-size:12px}.item-remove{border:0;background:transparent;color:#b77b86;cursor:pointer;font-size:18px}.summary{margin-top:16px;padding-top:14px;border-top:1px solid #edcbd1}.summary-row{display:flex;justify-content:space-between;gap:12px;font-size:13px;padding:6px 0}.summary-row.total{font-weight:600;color:#8f4f6f;font-size:15px}.add-more-wrap{display:flex;justify-content:flex-end;margin-top:12px}.add-more-link{border:0;border-radius:20px;background:#f8e5e8;color:#8f4f6f;padding:8px 14px;text-decoration:none;font-size:12px}.form-title{font:700 18px var(--font-serif);color:#8c4d5b;margin:0 0 14px}.form-card{background:#fffafa;border:1px solid #f2d6da;border-radius:12px;padding:14px;margin-bottom:14px}.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}.field label{display:block;font-size:11px;color:#a66c78;margin-bottom:6px}.field input[type=date],.field input[type=file]{width:100%;border:1px solid #e8c4ca;background:#fff;border-radius:8px;padding:10px;color:#77545a;font-size:12px}.calendar-link{display:inline-flex;align-items:center;gap:7px;margin-top:10px;color:#a45e6c;text-decoration:none;font-size:12px}.upload-box{border:1px dashed #e2aeb8;background:#fff;border-radius:10px;padding:13px}.upload-box small{display:block;color:#a77b80;font-size:10px;margin-top:7px}.dp-box{padding:18px;text-align:center;background:#fff;border:1px solid #f0d5d9;border-radius:12px;color:#9b6570;font-size:14px;font-weight:600}.actions{display:flex;justify-content:flex-end;gap:12px;margin-top:18px}.btn{border:0;border-radius:22px;padding:10px 25px;cursor:pointer;text-decoration:none;font-size:12px}.btn-cancel{background:#fff;border:1px solid #d99aa5;color:#a35e6b}.btn-next{background:linear-gradient(90deg,#c48181,#ec7185);color:white;box-shadow:0 3px 8px #e8c3ca}.notice{padding:12px 15px;border-radius:10px;margin-bottom:16px;font-size:12px;background:#fff0f0;color:#9b4c5b}.notice.success{background:#eaf8ef;color:#32734a}.empty{text-align:center;padding:35px 10px;color:#a77b80;font-size:13px}.empty a{color:#914d70}.flower{position:fixed;right:3%;bottom:14%;font-size:100px;color:#f2d8df;opacity:.35;pointer-events:none;z-index:-1}
@media(max-width:800px){.order-layout{grid-template-columns:1fr}.order-page{margin-top:24px}.form-row{grid-template-columns:1fr}.page-title{font-size:30px}}@media(max-width:480px){.order-item{grid-template-columns:68px 1fr auto}.order-item img{width:68px;height:82px}.actions{flex-wrap:wrap}.btn{flex:1;text-align:center}}
</style>
</head>
<body>
<?php include __DIR__ . '/../include_login/header.php'; ?>
<main class="order-page">
  <div class="crumb">Beranda / Keranjang / Form Pemesanan</div>
  <h1 class="page-title">Formulir Pemesanan</h1>
  <p class="page-sub">Lengkapi data sewa kebaya dengan benar, lalu cek kembali sebelum mengirim pesanan.</p>
  <?php if ($pesanError): ?><div class="notice"><?= htmlspecialchars($pesanError) ?></div><?php endif; ?>
  <?php if ($checkoutTersimpan): ?><div class="notice success">Data pemesanan dan file KTP berhasil disimpan sementara. Tahap penyimpanan transaksi ke database perlu disambungkan ke tabel pesanan.</div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" id="orderForm">
    <input type="hidden" name="items_json" id="itemsJson">
    <input type="hidden" name="total_harga" id="totalHargaInput">
    <input type="hidden" name="total_dp" id="totalDpInput">
    <div class="section-pill">♟ Detail Pesanan</div>
    <div class="order-layout">
      <section class="panel">
        <div id="itemsList" class="items-list"><div class="empty">Memuat kebaya pilihan...</div></div>
        <div class="summary">
          <div class="summary-row"><span>Jumlah Kebaya</span><strong id="jumlahKebaya">0 pcs</strong></div>
          <div class="summary-row total"><span>Total Harga</span><strong id="totalHarga">Rp 0</strong></div>
          <div class="summary-row"><span>DP (50%)</span><strong id="totalDP">Rp 0</strong></div>
        </div>
        <div class="add-more-wrap"><a class="add-more-link" href="koleksi.php">＋ Tambah kebaya dari koleksi</a></div>
      </section>
      <section>
        <div class="form-card">
          <h2 class="form-title">1. Periode Penyewaan</h2>
          <div class="form-row">
            <div class="field"><label for="tanggalMulai">Tanggal Mulai Sewa</label><input type="date" id="tanggalMulai" name="tanggal_mulai" required></div>
            <div class="field"><label for="tanggalSelesai">Tanggal Pengembalian</label><input type="date" id="tanggalSelesai" name="tanggal_selesai" required></div>
          </div>
          <a class="calendar-link" href="kalender_sewa.php">▦ Pilih tanggal melalui kalender</a>
        </div>
        <div class="form-card">
          <h2 class="form-title">2. Upload Foto KTP</h2>
          <div class="upload-box"><div class="field"><label for="fotoKtp">Upload Foto KTP / Identitas</label><input type="file" id="fotoKtp" name="foto_ktp" accept=".jpg,.jpeg,.png,.webp,.pdf" required><small>Format JPG, PNG, WEBP, atau PDF. Maksimal 5 MB.</small></div><small id="fileName">Belum ada file dipilih.</small></div>
        </div>
        <div class="dp-box">Bayar lunas / DP minimal 50%<br><span style="font-size:11px;font-weight:400">Nominal DP dihitung otomatis dari total harga kebaya.</span></div>
        <div class="actions"><a href="keranjang_multiple.php" class="btn btn-cancel">Batal</a><button type="submit" name="submit_pemesanan" class="btn btn-next">Lanjutkan Pembayaran</button></div>
      </section>
    </div>
  </form>
</main>
<div class="flower">❀</div>
<?php include __DIR__ . '/../include_login/footer.php'; ?>
<script>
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
  const meta=document.createElement('div');meta.className='item-meta';meta.textContent='Warna: '+(item.color||'-')+' • Ukuran: '+(item.size||'-');
  const pr=document.createElement('div');pr.className='item-price';pr.textContent=money(price)+' / kebaya';
  const tools=document.createElement('div');tools.className='qty-tools';
  const minus=document.createElement('button');minus.type='button';minus.textContent='−';minus.onclick=()=>{item.quantity=Math.max(1,q-1);save()};
  const out=document.createElement('output');out.textContent=q+' pcs';
  const plus=document.createElement('button');plus.type='button';plus.textContent='+';plus.onclick=()=>{item.quantity=q+1;save()};
  tools.append(minus,out,plus);info.append(name,meta,pr,tools);
  const remove=document.createElement('button');remove.type='button';remove.className='item-remove';remove.textContent='×';remove.title='Hapus kebaya';remove.onclick=()=>{cart.splice(i,1);save()};
  row.append(img,info,remove);list.append(row);
 });
 const dp=Math.ceil(total/2);document.getElementById('jumlahKebaya').textContent=qty+' pcs';document.getElementById('totalHarga').textContent=money(total);document.getElementById('totalDP').textContent=money(dp);document.getElementById('itemsJson').value=JSON.stringify(cart);document.getElementById('totalHargaInput').value=total;document.getElementById('totalDpInput').value=dp;
}
const start=document.getElementById('tanggalMulai'),end=document.getElementById('tanggalSelesai');
function loadDates(){try{const d=JSON.parse(localStorage.getItem(DATE_KEY)||'{}');if(d.start)start.value=d.start;if(d.end)end.value=d.end;}catch(e){}}
function storeDates(){localStorage.setItem(DATE_KEY,JSON.stringify({start:start.value,end:end.value}));}
start.addEventListener('change',()=>{end.min=start.value;if(end.value&&end.value<start.value)end.value='';storeDates()});end.addEventListener('change',storeDates);
document.getElementById('fotoKtp').addEventListener('change',e=>{document.getElementById('fileName').textContent=e.target.files[0]?.name||'Belum ada file dipilih.'});
document.getElementById('orderForm').addEventListener('submit',e=>{if(!cart.length){e.preventDefault();alert('Keranjang masih kosong.');return;}if(!start.value||!end.value||end.value<start.value){e.preventDefault();alert('Pilih periode sewa yang benar.');return;}storeDates();});
loadDates();render();
</script>
</body>
</html>
