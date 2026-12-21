<?php require '../config.php'; wajib_login(); $err='';
$cart=json_decode($_POST['cart_data']??'[]',true)?:[]; $items=[]; $total=0;
foreach($cart as $c){
  $v=q('SELECT v.id_varian,v.warna,v.ukuran,p.nama_produk,p.harga_sewa FROM varian_produk v JOIN produk p USING(id_produk) WHERE p.nama_produk=? AND v.warna=? AND v.ukuran=?',[$c['name']??'',$c['color']??'',$c['size']??''])->fetch();
  if(!$v){ $err='Ada produk di keranjang yang belum tersedia di database.'; continue; }
  $v['jumlah']=max(1,(int)($c['quantity']??1)); $total+=$v['harga_sewa']*$v['jumlah']; $items[]=$v;
}
if(!$items && !$err){ header('Location: keranjang_multiple.php'); exit; }
$dp=(int)ceil($total/2);
if(isset($_POST['kirim']) && !$err){ cek_csrf();
  $m=$_POST['mulai']??''; $k=$_POST['kembali']??''; $f=$_FILES['ktp']??null;
  $tipe=($f && $f['error']===0)?mime_content_type($f['tmp_name']):'';
  $ext=['image/jpeg'=>'jpg','image/png'=>'png'][$tipe]??'';
  if(!$m || $m<date('Y-m-d') || $k<$m) $err='Periksa tanggal sewa dan pengembalian.';
  elseif(!$ext || $f['size']>2000000) $err='Foto KTP harus JPG/PNG, maksimal 2 MB.';
  else try{
    $file=bin2hex(random_bytes(12)).".$ext";
    if(!move_uploaded_file($f['tmp_name'],"../uploads_private/$file")) throw new Exception('Gagal menyimpan foto.');
    $pdo->beginTransaction();
    q('INSERT INTO pemesanan(id_pelanggan,tgl_pemesanan,tgl_mulai_sewa,tgl_pengembalian,total_harga,total_dp,foto_ktp) VALUES(?,CURDATE(),?,?,?,?,?)',[$_SESSION['id_pelanggan'],$m,$k,$total,$dp,$file]);
    $idp=$pdo->lastInsertId();
    foreach($items as $i){
      if(!q('UPDATE varian_produk SET stok_tersedia=stok_tersedia-? WHERE id_varian=? AND stok_tersedia>=?',[$i['jumlah'],$i['id_varian'],$i['jumlah']])->rowCount()) throw new Exception('Stok '.$i['nama_produk'].' tidak cukup.');
      q('INSERT INTO detail_pemesanan(id_pemesanan,id_varian,jumlah,harga_sewa,subtotal) VALUES(?,?,?,?,?)',[$idp,$i['id_varian'],$i['jumlah'],$i['harga_sewa'],$i['harga_sewa']*$i['jumlah']]);
    }
    $pdo->commit(); header('Location: riwayat.php?ok=1'); exit;
  }catch(Exception $x){ if($pdo->inTransaction()) $pdo->rollBack(); $err=$x instanceof PDOException?'Pesanan gagal disimpan. Coba lagi.':$x->getMessage(); }
} ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verifikasi Pesanan | Famira Kebaya</title></head>
<body style="margin:0;background:#fdf5f4"><?php include __DIR__.'/../include_login/header.php'; ?>
<main class="fk-page fk-in"><h1>Verifikasi Pesanan</h1><p>Lengkapi data dengan benar, lalu cek kembali sebelum mengirim.</p><?php if($err) echo '<p class="fk-err" role="alert">'.e($err).'</p>'; ?><div class="fk-grid">
<section class="fk-card"><h2>Produk yang dipilih</h2><?php foreach($items as $i): ?><p><b><?= e($i['nama_produk']) ?></b><br><?= e($i['warna']) ?>, ukuran <?= e($i['ukuran']) ?>, <?= $i['jumlah'] ?> buah, <?= uang($i['harga_sewa']) ?></p><?php endforeach ?><p>Total harga: <b><?= uang($total) ?></b><br>Total DP (minimal 50%): <b><?= uang($dp) ?></b></p></section>
<form class="fk-card" method="post" enctype="multipart/form-data" data-kirim>
<input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="cart_data" value="<?= e($_POST['cart_data']??'') ?>"><input type="hidden" name="kirim" value="1">
<label>Tanggal mulai sewa<input type="date" name="mulai" min="<?= date('Y-m-d') ?>" required></label><label>Tanggal pengembalian<input type="date" name="kembali" min="<?= date('Y-m-d') ?>" required></label><label>Foto KTP<input type="file" name="ktp" accept="image/jpeg,image/png" required></label>
<button class="fk-btn">Kirim Pesanan</button> <a href="keranjang_multiple.php">Batal</a></form></div></main>
<?php include __DIR__.'/../include_login/footer.php'; ?></body></html>
