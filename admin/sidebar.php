<?php
// Sidebar bersama: ubah di sini, semua halaman ikut berubah
function ikon($n) {
    $p = [
        "home"  => '<path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z" fill="currentColor"/>',
        "nota"  => '<path d="M4 4h16v16H4zM8 9h8M8 14l2 2 5-4"/>',
        "baju"  => '<path d="M8 2l4 3 4-3v8l3 12H5L8 10z" fill="currentColor"/>',
        "cetak" => '<path d="M7 8V3h10v5M7 17H3V9h18v8h-4M7 14h10v7H7z"/>',
        "user"  => '<path d="M12 4a4 4 0 110 8 4 4 0 010-8zM4 21c0-8 16-8 16 0z" fill="currentColor"/>',
        "bunga" => '<g fill="currentColor"><circle cx="12" cy="6" r="5"/><circle cx="18" cy="10" r="5"/><circle cx="16" cy="17" r="5"/><circle cx="8" cy="17" r="5"/><circle cx="6" cy="10" r="5"/><circle cx="12" cy="12" r="5"/></g><circle cx="12" cy="12" r="3" fill="#fff" stroke="none"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24">' . $p[$n] . '</svg>';
}

$menu = [
    ["dashboard.php", "home", "Beranda"], ["kelola_transaksi.php", "nota", "Kelola Transaksi"],
    ["kelola_kebaya.php", "baju", "Kelola Kebaya"], ["cetak_laporan.php", "cetak", "Cetak Laporan"],
    ["kelola_user.php", "user", "Kelola User"],
];
$halaman = $menuAktif ?? basename($_SERVER["SCRIPT_NAME"]);
?>
<aside class="sidebar">
  <div class="merek">
    <?= ikon("bunga") ?>
    <p class="serif"><i>FAMIRA⌢KEBAYA</i></p>
    <span>Sewa Kebaya</span>
  </div>
  <nav>
    <?php foreach ($menu as [$url, $ik, $teks]): ?>
      <a href="<?= $url ?>" class="<?= $halaman === $url ? "aktif" : "" ?>"><?= ikon($ik) . $teks ?></a>
    <?php endforeach ?>
  </nav>
  <div class="bawah">
    <a class="profil" href="profil.php"><b class="avatar">A</b>Administrator</a>
    <a href="logout.php" id="btnKeluar">↪ Keluar</a>
  </div>
</aside>

<!-- Pop-up konfirmasi keluar (dipakai semua halaman yang memuat sidebar) -->
<dialog id="dlgKeluar" class="dlg-keluar" aria-labelledby="judulKeluar">
  <button type="button" class="x" aria-label="Tutup" data-tutup-keluar>×</button>
  <div class="lingkar"><svg class="ikon" viewBox="0 0 24 24"><path d="M9 4H5a1 1 0 00-1 1v14a1 1 0 001 1h4M16 8l4 4-4 4M20 12H9"/></svg></div>
  <h2 id="judulKeluar">Keluar?</h2>
  <p>Apakah anda yakin ingin keluar dari akun ini?</p>
  <hr>
  <div class="pilihan">
    <button type="button" class="batal" data-tutup-keluar>Batal</button>
    <a class="ya" href="logout.php">Ya, Keluar</a>
  </div>
</dialog>
<style>
  .dlg-keluar { margin:auto; border:0; padding:28px 36px 32px; width:min(420px,92vw); border-radius:20px; background:#fff; text-align:center; box-shadow:0 10px 40px rgba(255,85,158,.3); }
  .dlg-keluar::backdrop { background:rgba(120,40,80,.35); }
  .dlg-keluar .x { position:absolute; top:12px; right:16px; background:none; border:0; font-size:28px; line-height:1; color:#7d6a9a; cursor:pointer; }
  .dlg-keluar .lingkar { display:grid; place-items:center; width:56px; height:56px; margin:6px auto 14px; border-radius:50%; background:#FFDBEA; color:#FF559E; }
  .dlg-keluar .lingkar .ikon { width:26px; height:26px; }
  .dlg-keluar h2 { font:600 24px "Poppins",sans-serif; color:#FF4D94; }
  .dlg-keluar p { margin:8px 0 22px; color:#7d6a9a; font-size:17px; font-weight:400; }
  .dlg-keluar hr { border:0; border-top:1px solid #FBA0C7; margin-bottom:22px; }
  .dlg-keluar .pilihan { display:flex; gap:20px; }
  .dlg-keluar .pilihan > * { flex:1; padding:9px 0; border-radius:15px; border:1px solid #FF559E; font:500 16px "Poppins",sans-serif; text-align:center; cursor:pointer; }
  .dlg-keluar .batal { background:#FFE5EF; color:#FF559E; }
  .dlg-keluar .ya { background:#FF559E; color:#fff; }
</style>
<script>
(function () {
  var dlg = document.getElementById("dlgKeluar");
  // Klik "Keluar": tampilkan pop-up dulu (tanpa JavaScript, link tetap langsung logout)
  document.getElementById("btnKeluar").addEventListener("click", function (ev) {
    ev.preventDefault();
    dlg.showModal();
  });
  dlg.querySelectorAll("[data-tutup-keluar]").forEach(function (t) {
    t.addEventListener("click", function () { dlg.close(); });
  });
  // Klik area gelap di luar kotak juga menutup pop-up
  dlg.addEventListener("click", function (ev) { if (ev.target === dlg) dlg.close(); });
})();
</script>