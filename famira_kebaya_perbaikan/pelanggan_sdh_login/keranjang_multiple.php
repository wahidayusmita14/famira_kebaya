<?php
require_once __DIR__ . '/../config.php';
wajib_login();
require_once __DIR__ . '/../config.php';
$namaPelanggan = $_SESSION['nama_pelanggan'] ?? 'Pelanggan';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Keranjang Multiple | Famira Kebaya</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cardo:wght@400;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    :root{--rose:#c48181;--rose-dark:#a65d6d;--line:#e6aab5;--soft:#ffebeb;--font:"Poppins",sans-serif}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--font);background:#fff;color:#95616a}
    button{font:inherit;cursor:pointer}
    .multiple-page{max-width:1330px;width:calc(100% - 7%);margin:24px auto 42px}
    .page-title{font-family:"Cardo",serif;color:#8f4f6f;font-size:30px;margin:0 0 14px}
    .cart-panel{border:1px solid var(--line);border-radius:12px;background:var(--soft);box-shadow:0 2px 6px #e8c2c8;padding:26px 4.2% 20px;min-height:360px}
    .cart-summary{display:inline-flex;padding:7px 17px;margin-bottom:16px;border:1px solid #efc4ca;border-radius:20px;background:#fff;color:#95616a;font-size:12px;box-shadow:0 2px 4px #edc8ce}
    .cart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:24px 6.5%}
    .cart-item-wrap{min-width:0}
    .cart-item-title{width:min(225px,72%);min-height:33px;padding:5px 13px;border:1px solid var(--line);border-radius:10px 10px 10px 0;background:#fff;color:#b47e89;font-size:14px;font-weight:600;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;box-shadow:0 2px 4px #edc8ce}
    .cart-item{position:relative;display:grid;grid-template-columns:130px minmax(0,1fr);gap:13px;min-height:207px;padding:8px;border:1px solid var(--line);border-radius:11px;background:#fff}
    .cart-image{width:100%;height:190px;object-fit:cover;border-radius:9px;background:#f4e9e9}
    .cart-body{min-width:0;padding:5px 22px 3px 0}
    .cart-price{display:inline-block;padding:5px 8px;margin-bottom:8px;border-radius:5px;background:#f8dada;color:#a66d78;font-size:11px}
    .cart-description{color:#b47e89;font-size:10px;line-height:1.55;margin-bottom:9px}
    .cart-options{display:flex;flex-wrap:wrap;gap:10px 17px;align-items:center;color:#a77b83;font-size:10px}
    .option{display:inline-flex;align-items:center;gap:6px}
    .option-value{min-width:24px;min-height:24px;padding:3px 7px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #d7aab0;border-radius:15px;color:#9c737a;background:#fff}
    .dot{width:17px;height:17px;border-radius:50%;border:1px solid #ccc;display:inline-block}
    .remove{position:absolute;top:6px;right:7px;width:21px;height:21px;border:2px solid #222;border-radius:50%;background:#eee;color:#111;font-size:16px;line-height:15px;font-weight:700}
    .empty{grid-column:1/-1;padding:35px 15px;text-align:center;border:1px dashed #d9a3ad;border-radius:10px;background:#fff8f8;color:#b47e89;font-size:13px}
    .actions{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:26px}
    .back{color:#a65d6d;text-decoration:underline;font-size:13px}
    .submit{min-width:130px;padding:10px 28px;border:1px solid #b96e78;border-radius:22px;background:#ffb9b9;color:#8b3d46;font-weight:600;font-size:17px;box-shadow:0 3px 0 #d28c94}
    .submit:disabled{opacity:.5;cursor:not-allowed}
    @media(max-width:850px){.cart-panel{padding:20px 18px}.cart-grid{gap:18px}.cart-item{grid-template-columns:105px minmax(0,1fr)}.cart-image{height:170px}}
    @media(max-width:620px){.multiple-page{width:calc(100% - 28px)}.cart-grid{grid-template-columns:1fr}.cart-item{grid-template-columns:100px minmax(0,1fr);min-height:160px}.cart-image{height:145px}.cart-options{gap:7px}.page-title{font-size:25px}}
  </style>
</head>
<body>
<?php include __DIR__ . '/../include_login/header.php'; ?>
<main class="multiple-page">
  <h1 class="page-title">Keranjang</h1>
  <section class="cart-panel">
    <div class="cart-summary" id="cartTotal">Total Harga : Rp. 0</div>
    <div class="cart-grid" id="cartGrid"></div>
    <div class="actions">
      <a class="back" href="koleksi.php">← Kembali ke Koleksi</a>
      <form id="multipleConfirmForm" method="post" action="konfirmasi_multiple.php">
        <input type="hidden" name="cart_data" id="cartDataInput">
        <button class="submit" type="submit" id="cartSubmit" disabled>Submit</button>
      </form>
    </div>
  </section>
</main>
<?php include __DIR__ . '/../include_login/footer.php'; ?>
<script>
(() => {
  const KEY = "famira_cart_multiple_v1";
  const rupiah = value => "Rp. " + Number(value || 0).toLocaleString("id-ID");
  const grid = document.getElementById("cartGrid");
  const total = document.getElementById("cartTotal");
  const submit = document.getElementById("cartSubmit");
  let items = [];
  try { items = JSON.parse(localStorage.getItem(KEY) || "[]"); if (!Array.isArray(items)) items = []; }
  catch(e) { items = []; }

  function save(){ localStorage.setItem(KEY, JSON.stringify(items)); }
  function node(tag, cls, value){
    const el = document.createElement(tag);
    if(cls) el.className = cls;
    if(value !== undefined) el.textContent = value;
    return el;
  }
  function render(){
    grid.replaceChildren();
    const amount = items.reduce((sum,item) => sum + Number(item.price || 0) * Number(item.quantity || 0), 0);
    total.textContent = "Total Harga : " + rupiah(amount);
    submit.disabled = items.length === 0;

    if(!items.length){
      grid.append(node("div","empty","Keranjang masih kosong. Silakan pilih kebaya dari halaman Koleksi."));
      return;
    }

    items.forEach((item,index) => {
      const wrap = node("article","cart-item-wrap");
      wrap.append(node("div","cart-item-title",item.name || "Kebaya"));
      const card = node("div","cart-item");
      const image = node("img","cart-image");
      image.src = item.image || "";
      image.alt = item.name || "Foto kebaya";
      const body = node("div","cart-body");
      body.append(node("div","cart-price","Harga : "+rupiah(item.price)));
      body.append(node("p","cart-description",item.description || "Kebaya pilihan Famira dengan detail dan desain yang elegan."));
      const options = node("div","cart-options");
      const color = node("span","option");
      color.append(document.createTextNode("Warna : "));
      const dot = node("span","dot");
      dot.style.background = item.colorHex || "#eee";
      color.append(dot,node("span","option-value",item.color || "-"));
      const size = node("span","option");
      size.append(document.createTextNode("Ukuran : "),node("span","option-value",item.size || "-"));
      const qty = node("span","option");
      qty.append(document.createTextNode("Jumlah : "),node("span","option-value",String(item.quantity || 1)));
      options.append(color,size,qty);
      body.append(options);
      const remove = node("button","remove","×");
      remove.type = "button";
      remove.setAttribute("aria-label","Hapus "+(item.name || "produk"));
      remove.addEventListener("click",() => { items.splice(index,1); save(); render(); });
      card.append(image,body,remove);
      wrap.append(card);
      grid.append(wrap);
    });
  }

  document.getElementById("multipleConfirmForm").addEventListener("submit",event => {
    if(!items.length){event.preventDefault();return;}
    document.getElementById("cartDataInput").value = JSON.stringify(items);
  });
  render();
})();
</script>
</body>
</html>
