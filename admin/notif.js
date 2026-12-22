/* notif.js - notifikasi pesanan untuk admin (dipasang lewat sidebar.php, jadi aktif di semua halaman admin).
 * - Mengecek notif.php tiap 20 detik.
 * - Lonceng di pojok kanan atas (semua halaman admin): angka merah + daftar pesanan yang perlu ditindaklanjuti.
 * - Pesanan baru / pembayaran masuk -> kotak pemberitahuan di layar + bunyi + notifikasi sistem (laptop & HP).
 * - Angka di menu Kelola Transaksi & Kelola Kebaya = jumlah pesanan menunggu verifikasi.
 * Catatan: notifikasi sistem butuh HTTPS (atau localhost) dan izin dari browser. Halaman admin harus masih terbuka (boleh di tab lain). */
(function () {
  "use strict";
  var API = "notif.php", JEDA = 20000, KUNCI = "famira_notif_dilihat", URL_SEMUA = "kelola_transaksi.php";
  var judulAsli = document.title, swReg = null, audio = null, berhenti = false, memori = null;
  var lonceng = null, panel = null, badgeLonceng = null, daftarEl = null, ringkasEl = null, aktifEl = null;

  function urlDetail(id) { return "detail_transaksi.php?id=" + encodeURIComponent(id); }

  /* ---------- gaya (disisipkan sendiri supaya tidak tergantung file CSS halaman) ---------- */
  var gaya = document.createElement("style");
  gaya.textContent =
    ".notif-badge{display:inline-block;min-width:20px;padding:1px 6px;margin-left:8px;border-radius:10px;background:#ff3b6b;color:#fff;font:600 12px/18px Poppins,sans-serif;text-align:center}" +
    ".notif-badge[hidden]{display:none}" +
    ".notif-lonceng{position:relative}" +
    ".notif-lonceng .notif-badge{position:absolute;top:-4px;right:-4px;margin:0;box-shadow:0 0 0 2px #fff}" +
    ".notif-panel{position:absolute;top:calc(100% + 10px);right:0;z-index:1500;width:min(380px,calc(100vw - 24px));max-height:min(70vh,520px);display:flex;flex-direction:column;background:#fff;border:1px solid #f9a3c4;border-radius:16px;box-shadow:0 12px 32px rgba(180,40,100,.28);font-family:Poppins,sans-serif;text-align:left;overflow:hidden}" +
    ".notif-panel[hidden]{display:none}" +
    ".notif-kepala{padding:14px 16px 10px;border-bottom:1px solid #fde1ee}" +
    ".notif-kepala b{display:block;color:#f0498a;font-size:17px}" +
    ".notif-kepala span{color:#8c6a8e;font-size:12.5px}" +
    ".notif-daftar{overflow-y:auto;flex:1}" +
    ".notif-item{display:block;padding:11px 16px;border-bottom:1px solid #fdeef5;color:#2c2c2c;text-decoration:none}" +
    ".notif-item:hover{background:#fff3f8}" +
    ".notif-item b{display:flex;justify-content:space-between;gap:8px;font-size:14px;font-weight:600;color:#2c2c2c}" +
    ".notif-item small{display:block;margin-top:2px;color:#777;font-size:12.5px}" +
    ".notif-status{flex:none;padding:1px 8px;border-radius:10px;font-size:11px;font-weight:500;background:#ffe8f1;color:#e0307f}" +
    ".notif-status.verif{background:#fff3cf;color:#8a5a00}" +
    ".notif-kosong{padding:26px 16px;text-align:center;color:#8c6a8e;font-size:13.5px}" +
    ".notif-kaki{display:flex;flex-direction:column;gap:8px;padding:10px 16px 12px;border-top:1px solid #fde1ee}" +
    ".notif-kaki a,.notif-kaki button{font:500 13px Poppins,sans-serif;text-align:center;padding:8px 12px;border-radius:10px;cursor:pointer;text-decoration:none}" +
    ".notif-kaki a{background:#ff7fb1;color:#fff;border:0}" +
    ".notif-kaki button{background:#fff;color:#ff4d94;border:1px solid #ff4d94}" +
    ".notif-wadah{position:fixed;top:16px;right:16px;z-index:2000;display:flex;flex-direction:column;gap:10px;width:min(360px,calc(100vw - 32px))}" +
    ".notif-toast{background:#fff;border:1px solid #f9a3c4;border-left:5px solid #ff4d94;border-radius:12px;padding:12px 14px;box-shadow:0 8px 24px rgba(180,40,100,.25);cursor:pointer;font-family:Poppins,sans-serif;animation:notif-masuk .2s ease-out}" +
    ".notif-toast b{display:block;color:#f0498a;font-size:15px;margin-bottom:2px}" +
    ".notif-toast span{display:block;color:#555;font-size:13px;line-height:1.4}" +
    ".notif-aktif{position:fixed;right:16px;bottom:16px;z-index:2000;display:flex;align-items:center;gap:8px;padding:9px 14px;background:#ff7fb1;color:#fff;border:0;border-radius:22px;box-shadow:0 4px 12px rgba(255,127,177,.5);font:500 13px Poppins,sans-serif;cursor:pointer}" +
    ".notif-aktif i{font-style:normal;opacity:.8;padding-left:6px;border-left:1px solid rgba(255,255,255,.5)}" +
    ".notif-grup{display:flex;align-items:center;gap:16px}" +
    ".notif-baris{justify-content:flex-end}" +
    ".notif-tombol,.icon-btn.notif-lonceng{display:grid;place-items:center;flex:none;width:46px;height:46px;border:0;border-radius:50%;background:#ffcfe1;color:#ff559e;box-shadow:none;cursor:pointer;transition:background-color .2s,color .2s}" +
    ".notif-tombol:hover,.icon-btn.notif-lonceng:hover{background:#f288b6;color:#fff}" +
    ".notif-tombol svg,.icon-btn.notif-lonceng svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}" +
    "@media (max-width:900px){.notif-panel{position:fixed;top:62px;left:12px;right:12px;width:auto}}" +
    "@media print{.notif-tombol,.notif-baris{display:none}}" +
    "@keyframes notif-masuk{from{opacity:0;transform:translateY(-8px)}}";
  document.head.appendChild(gaya);

  /* ---------- penyimpanan "sudah diberitahu" (tidak muncul dua kali) ---------- */
  function bacaDilihat() {
    try { var s = JSON.parse(localStorage.getItem(KUNCI) || "null"); if (Array.isArray(s)) return s; } catch (e) {}
    return memori;
  }
  function simpanDilihat(a) {
    a = a.slice(-300); memori = a;
    try { localStorage.setItem(KUNCI, JSON.stringify(a)); } catch (e) {}
  }

  /* ---------- bunyi ---------- */
  function bukaKunciAudio() {
    try {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (AC && !audio) audio = new AC();
      if (audio && audio.state === "suspended") audio.resume();
    } catch (e) {}
  }
  document.addEventListener("pointerdown", bukaKunciAudio, { once: true });
  function bunyi() {
    try {
      if (!audio || audio.state !== "running") return;
      [880, 1175].forEach(function (f, i) {
        var o = audio.createOscillator(), g = audio.createGain(), t = audio.currentTime + i * 0.18;
        o.frequency.value = f; o.connect(g); g.connect(audio.destination);
        g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.25, t + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.16);
        o.start(t); o.stop(t + 0.17);
      });
    } catch (e) {}
  }

  /* ---------- kotak pemberitahuan di layar ---------- */
  var wadah = null;
  function toast(judul, isi, url) {
    if (!wadah) { wadah = document.createElement("div"); wadah.className = "notif-wadah"; wadah.setAttribute("aria-live", "polite"); document.body.appendChild(wadah); }
    var el = document.createElement("div"); el.className = "notif-toast"; el.setAttribute("role", "status");
    var b = document.createElement("b"); b.textContent = judul;
    var s = document.createElement("span"); s.textContent = isi;
    el.appendChild(b); el.appendChild(s);
    el.addEventListener("click", function () { location.href = url || URL_SEMUA; });
    wadah.appendChild(el);
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 9000);
  }

  /* ---------- notifikasi sistem (laptop & HP) ---------- */
  function siapkanSW() {
    if (!("serviceWorker" in navigator) || swReg) return;
    navigator.serviceWorker.register("sw.js").then(function () { return navigator.serviceWorker.ready; })
      .then(function (r) { swReg = r; }).catch(function () {});
  }
  function notifSistem(judul, isi, tag, url) {
    if (!("Notification" in window) || Notification.permission !== "granted") return;
    var opsi = { body: isi, tag: tag, data: { url: url || URL_SEMUA } };
    if (swReg && swReg.showNotification) { swReg.showNotification(judul, opsi); return; }
    try {
      var n = new Notification(judul, opsi);
      n.onclick = function () { window.focus(); location.href = url || URL_SEMUA; n.close(); };
    } catch (e) {}
  }
  if ("Notification" in window && Notification.permission === "granted") siapkanSW();

  function bisaAktifkan() {
    if (!("Notification" in window) || Notification.permission !== "default") return false;
    try { if (sessionStorage.getItem("famira_notif_tutup")) return false; } catch (e) {}
    return true;
  }
  function aktifkan(selesai) {
    bukaKunciAudio();
    Notification.requestPermission().then(function (hasil) {
      if (hasil === "granted") { siapkanSW(); toast("Notifikasi aktif", "Anda akan diberi tahu saat ada reservasi atau pembayaran baru."); }
      if (selesai) selesai();
    });
  }
  /* tombol melayang: hanya dipakai di halaman yang tidak punya lonceng */
  function tombolMelayang() {
    if (!bisaAktifkan()) return;
    var t = document.createElement("button"); t.type = "button"; t.className = "notif-aktif";
    t.textContent = "🔔 Aktifkan notifikasi pesanan";
    var x = document.createElement("i"); x.textContent = "✕"; x.title = "Sembunyikan"; t.appendChild(x);
    t.addEventListener("click", function (ev) {
      if (ev.target === x) { try { sessionStorage.setItem("famira_notif_tutup", "1"); } catch (e) {} t.remove(); return; }
      aktifkan(function () { t.remove(); });
    });
    document.body.appendChild(t);
  }

  /* ---------- lonceng di pojok kanan atas ---------- */
  /* halaman yang belum punya lonceng dibuatkan: di sebelah kiri nama admin / tombol Print, atau di kanan atas */
  function buatLonceng() {
    var isi = document.querySelector("main");
    if (!isi) return null;
    var tombol = document.createElement("button");
    tombol.type = "button"; tombol.className = "notif-tombol"; tombol.setAttribute("aria-label", "Notifikasi");
    tombol.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>';
    var grup = document.createElement("div"); grup.className = "notif-grup";
    grup.appendChild(tombol);
    var akun = isi.querySelector(".akun, .btn-print, .unduh");   // nama admin, tombol Print, atau Excel/PDF
    if (akun) { akun.parentNode.insertBefore(grup, akun); grup.appendChild(akun); }
    else { grup.className += " notif-baris"; isi.insertBefore(grup, isi.firstChild); }
    return tombol;
  }

  function pasangLonceng() {
    lonceng = document.querySelector('.icon-btn[aria-label="Notifikasi"]') || buatLonceng();
    if (!lonceng) return false;
    lonceng.classList.add("notif-lonceng");
    lonceng.setAttribute("aria-haspopup", "true");
    lonceng.setAttribute("aria-expanded", "false");
    badgeLonceng = document.createElement("span"); badgeLonceng.className = "notif-badge"; badgeLonceng.hidden = true;
    lonceng.appendChild(badgeLonceng);

    var induk = lonceng.parentNode;   // .topbar
    induk.style.position = "relative";
    panel = document.createElement("div"); panel.className = "notif-panel"; panel.hidden = true;
    panel.setAttribute("role", "dialog"); panel.setAttribute("aria-label", "Notifikasi pesanan");

    var kepala = document.createElement("div"); kepala.className = "notif-kepala";
    var jd = document.createElement("b"); jd.textContent = "Notifikasi";
    ringkasEl = document.createElement("span");
    kepala.appendChild(jd); kepala.appendChild(ringkasEl);

    daftarEl = document.createElement("div"); daftarEl.className = "notif-daftar";

    var kaki = document.createElement("div"); kaki.className = "notif-kaki";
    var semua = document.createElement("a"); semua.href = URL_SEMUA; semua.textContent = "Lihat semua transaksi";
    aktifEl = document.createElement("button"); aktifEl.type = "button"; aktifEl.textContent = "Aktifkan notifikasi di perangkat ini"; aktifEl.hidden = !bisaAktifkan();
    aktifEl.addEventListener("click", function () { aktifkan(function () { aktifEl.hidden = true; }); });
    kaki.appendChild(aktifEl); kaki.appendChild(semua);

    panel.appendChild(kepala); panel.appendChild(daftarEl); panel.appendChild(kaki);
    induk.appendChild(panel);

    function buka(ya) { panel.hidden = !ya; lonceng.setAttribute("aria-expanded", ya ? "true" : "false"); }
    lonceng.addEventListener("click", function (ev) { ev.stopPropagation(); buka(panel.hidden); });
    panel.addEventListener("click", function (ev) { ev.stopPropagation(); });
    document.addEventListener("click", function () { buka(false); });
    document.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && !panel.hidden) { buka(false); lonceng.focus(); } });
    return true;
  }

  function isiPanel(d) {
    var daftar = d.daftar || [];
    ringkasEl.textContent = (d.verifikasi || 0) + " menunggu verifikasi · " + (d.belum_bayar || 0) + " belum bayar";
    daftarEl.textContent = "";
    if (!daftar.length) {
      var k = document.createElement("div"); k.className = "notif-kosong"; k.textContent = "Tidak ada pesanan yang perlu ditindaklanjuti.";
      daftarEl.appendChild(k); return;
    }
    daftar.forEach(function (x) {
      var p = pesan(x), a = document.createElement("a"); a.className = "notif-item"; a.href = urlDetail(x.id);
      var b = document.createElement("b"), jd = document.createElement("span"), st = document.createElement("span");
      jd.textContent = p[0];
      st.className = "notif-status" + (x.status === "Belum Bayar" ? "" : " verif");
      st.textContent = x.status === "Belum Bayar" ? "Belum Bayar" : "Menunggu Verifikasi";
      b.appendChild(jd); b.appendChild(st);
      var s = document.createElement("small"); s.textContent = x.nama + " · " + x.total;
      a.appendChild(b); a.appendChild(s); daftarEl.appendChild(a);
    });
  }

  /* ---------- proses hasil dari server ---------- */
  function isiBadge(d) {
    var n = d.verifikasi || 0, total = (d.verifikasi || 0) + (d.belum_bayar || 0);
    document.querySelectorAll("[data-notif-badge]").forEach(function (el) { el.textContent = n > 99 ? "99+" : n; el.hidden = n < 1; });
    if (badgeLonceng) { badgeLonceng.textContent = total > 99 ? "99+" : total; badgeLonceng.hidden = total < 1; }
    document.title = (n > 0 ? "(" + n + ") " : "") + judulAsli;
  }
  function pesan(x) {
    return x.status === "Belum Bayar"
      ? ["Reservasi baru " + x.kode, x.nama + " · " + x.total + " · menunggu pembayaran"]
      : ["Pembayaran masuk " + x.kode, x.nama + " · " + x.total + " · menunggu verifikasi"];
  }
  function proses(d) {
    isiBadge(d);
    if (panel) isiPanel(d);
    var daftar = d.daftar || [], kunci = daftar.map(function (x) { return x.id + ":" + x.status; });
    var dilihat = bacaDilihat();
    if (dilihat === null) { simpanDilihat(kunci); return; }   // kunjungan pertama: jangan membanjiri dengan data lama

    var baru = daftar.filter(function (x, i) { return dilihat.indexOf(kunci[i]) < 0; }).reverse();
    if (!baru.length) return;
    simpanDilihat(dilihat.concat(baru.map(function (x) { return x.id + ":" + x.status; })));

    var banyak = baru.length > 3;
    var tampil = banyak ? [["Ada " + baru.length + " pesanan baru", "Buka Kelola Transaksi untuk melihatnya.", URL_SEMUA]]
                        : baru.map(function (x) { var p = pesan(x); return [p[0], p[1], urlDetail(x.id)]; });
    tampil.forEach(function (p, i) {
      toast(p[0], p[1], p[2]);
      if (document.hidden) notifSistem(p[0], p[1], "pesanan-" + (banyak ? "banyak" : baru[i].id + baru[i].status), p[2]);
    });
    bunyi();
  }

  function cek() {
    if (berhenti) return;
    fetch(API, { credentials: "same-origin", cache: "no-store" })
      .then(function (r) { if (r.status === 401) { berhenti = true; return null; } return r.ok ? r.json() : null; })
      .then(function (d) { if (d && !d.galat) proses(d); })
      .catch(function () {});
  }

  function mulai() {
    if (!pasangLonceng()) tombolMelayang();
    cek(); setInterval(cek, JEDA);
  }
  document.addEventListener("visibilitychange", function () { if (!document.hidden) cek(); });
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", mulai); else mulai();
})();
