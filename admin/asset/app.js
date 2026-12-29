/* app.js - seluruh JavaScript panel admin Famira Kebaya dalam satu file.
   File ini dipakai dua kali: sebagai script halaman dan sebagai service worker notifikasi. */
if (typeof window === "undefined") {

/* ================= Service worker (dulu sw.js) ================= */
// sw.js - service worker kecil agar notifikasi pesanan juga muncul di HP (Chrome Android) dan bisa diklik.
self.addEventListener("install", function () { self.skipWaiting(); });
self.addEventListener("activate", function (e) { e.waitUntil(self.clients.claim()); });

self.addEventListener("notificationclick", function (e) {
  e.notification.close();
  var url = (e.notification.data && e.notification.data.url) || "../kelola_transaksi.php";
  var folderAdmin = new URL("../", self.location.href).href;   // app.js ada di folder asset
  e.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then(function (daftar) {
      for (var i = 0; i < daftar.length; i++) {
        var c = daftar[i];
        if (c.url.indexOf(folderAdmin) === 0 && "focus" in c) {
          c.postMessage({ bukaUrl: url });
          return c.focus();
        }
      }
      return self.clients.openWindow(url);
    })
  );
});

} else {

/* ================= Menu samping / HP (sidebar.php) ================= */
(function () {
  if (!document.querySelector(".tombol-menu")) return;

  // Buka dan tutup menu di layar kecil
  (function () {
    var tombol = document.querySelector(".tombol-menu");
    function atur(buka) {
      document.body.classList.toggle("menu-buka", buka);
      tombol.setAttribute("aria-expanded", buka);
    }
    tombol.addEventListener("click", function () { atur(!document.body.classList.contains("menu-buka")); });
    document.querySelector(".latar-menu").addEventListener("click", function () { atur(false); });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") atur(false); });
    window.matchMedia("(min-width: 901px)").addEventListener("change", function (m) { if (m.matches) atur(false); });
  })();
})();

/* ================= Login (login.php) ================= */
(function () {
  if (!document.getElementById("loginForm")) return;

      // ===== PENGATURAN BACK END =====
      // Isi dengan endpoint login kamu, contoh: "/api/login"
      // Kalau masih kosong, halaman berjalan dalam mode demo.
      const LOGIN_URL = "proses_login.php";

      const form = document.getElementById("loginForm");
      const button = document.getElementById("btnLogin");
      const message = document.getElementById("message");

      form.addEventListener("submit", async (event) => {
        event.preventDefault();

        const data = {
          username: form.username.value.trim(),
          password: form.password.value
        };

        if (!data.username || !data.password) {
          message.textContent = "Username dan password wajib diisi.";
          return;
        }

        if (!LOGIN_URL) {
          message.textContent = "Mode demo: form aktif, back end belum disambungkan.";
          return;
        }

        button.disabled = true;
        button.textContent = "Memproses...";
        message.textContent = "";

        try {
          const response = await fetch(LOGIN_URL, {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "Accept": "application/json"
            },
            body: JSON.stringify(data)
          });

          const result = await response.json();

          if (!response.ok || !result.success) {
            message.textContent = result.message || "Username atau password salah.";
            return;
          }

          window.location.href = result.redirect || "/dashboard";
        } catch (error) {
          message.textContent = "Tidak bisa terhubung ke server. Coba lagi.";
        } finally {
          button.disabled = false;
          button.textContent = "Masuk ke Dashboard";
        }
      });
})();

/* ================= Register (register.php) ================= */
(function () {
  if (!document.getElementById("registerForm")) return;

      const form = document.getElementById("registerForm");
      const button = document.getElementById("btnDaftar");
      const message = document.getElementById("message");

      form.addEventListener("submit", async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(form));

        if (data.password !== data.konfirmasi) {
          message.textContent = "Konfirmasi password tidak sama.";
          return;
        }

        button.disabled = true;
        button.textContent = "Memproses...";
        message.textContent = "";
        let berhasil = false;

        try {
          const response = await fetch("proses_register.php", {
            method: "POST",
            headers: { "Content-Type": "application/json", "Accept": "application/json" },
            body: JSON.stringify(data)
          });
          const result = await response.json();
          message.textContent = result.message;
          berhasil = response.ok && result.success;
          if (berhasil) setTimeout(() => window.location.href = "login.php", 1500);
        } catch (error) {
          message.textContent = "Tidak bisa terhubung ke server. Coba lagi.";
        } finally {
          if (!berhasil) {
            button.disabled = false;
            button.textContent = "Daftar";
          }
        }
      });
})();

/* ================= Ikon mata password (login.php & register.php) ================= */
(function () {
  // Tombol .pw-mata ada di dalam div.field.field-pw. Ikon selalu tampil, baik kolom kosong maupun terisi.
  document.querySelectorAll(".field-pw").forEach(function (kotak) {
    var input = kotak.querySelector("input");
    var tombol = kotak.querySelector(".pw-mata");
    if (!input || !tombol) return;

    // Tempatkan ikon tepat di tengah-tengah kolom input
    function sejajarkan() {
      if (!input.offsetHeight) return;
      tombol.style.bottom = "auto";
      tombol.style.top = input.offsetTop + (input.offsetHeight - tombol.offsetHeight) / 2 + "px";
    }

    // Klik ikon tidak boleh memindahkan fokus dari kolom yang sedang diketik
    tombol.addEventListener("mousedown", function (ev) { ev.preventDefault(); });

    tombol.addEventListener("click", function () {
      var tampil = input.type === "password";
      var aktif = document.activeElement === input;
      var awal = input.selectionStart, akhir = input.selectionEnd;

      input.type = tampil ? "text" : "password";
      tombol.setAttribute("aria-pressed", tampil ? "true" : "false");
      var teks = tampil ? "Sembunyikan password" : "Tampilkan password";
      tombol.setAttribute("aria-label", teks);
      tombol.title = teks;

      if (aktif && awal !== null) input.setSelectionRange(awal, akhir);   // posisi kursor tetap
    });

    sejajarkan();
    window.addEventListener("load", sejajarkan);
    window.addEventListener("resize", sejajarkan);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(sejajarkan);
  });
})();

/* ================= Kelola User (kelola_user.php) ================= */
(function () {
  if (!document.documentElement.classList.contains("pg-user")) return;

  const dlgHapus = document.getElementById("dlgHapus");
  const dlgDetail = document.getElementById("dlgDetail");
  const dlgAdmin = document.getElementById("dlgAdmin");

  // Tombol hapus: isi id dan jenis aksi, lalu tampilkan pop-up konfirmasi
  document.querySelectorAll("[data-hapus]").forEach(tombol => tombol.addEventListener("click", () => {
    document.getElementById("hapusId").value = tombol.dataset.id;
    document.getElementById("hapusAksi").value = tombol.dataset.aksi;
    dlgHapus.showModal();
  }));

  // Tombol lihat: isi pop-up dari data pada tombol (memakai textContent agar aman)
  const isi = {dId: "id", dNama: "nama", dEmail: "email", dHp: "hp", dAlamat: "alamat", dTb: "tb", dBb: "bb", dUkuran: "ukuran"};
  document.querySelectorAll("[data-detail]").forEach(tombol => tombol.addEventListener("click", () => {
    for (const [elemen, kunci] of Object.entries(isi)) document.getElementById(elemen).textContent = tombol.dataset[kunci];
    dlgDetail.showModal();
  }));

  // Tombol lihat admin: isi pop-up dari data pada tombol (textContent agar aman)
  document.querySelectorAll("[data-detail-admin]").forEach(tombol => tombol.addEventListener("click", () => {
    const d = tombol.dataset;
    document.getElementById("aId").textContent = d.id;
    document.getElementById("aUsername").textContent = d.username;
    document.getElementById("aUsernameJudul").textContent = d.username;
    document.getElementById("aHp").textContent = d.hp;
    document.getElementById("aRole").textContent = d.role;
    document.getElementById("aRoleBadge").textContent = d.role;
    dlgAdmin.showModal();
  }));

  // Tombol tutup, Esc, dan klik area gelap menutup pop-up
  document.querySelectorAll("[data-tutup]").forEach(t => t.addEventListener("click", () => t.closest("dialog").close()));
  [dlgHapus, dlgDetail, dlgAdmin].forEach(d => d.addEventListener("click", ev => { if (ev.target === d) d.close(); }));
})();

/* ================= Cetak Laporan (cetak_laporan.php) ================= */
(function () {
  if (!document.documentElement.classList.contains("pg-cetak")) return;

  // Klik area gelap di luar kotak = tutup pop-up
  document.getElementById("dlgCetak").addEventListener("click", ev => { if (ev.target === ev.currentTarget) ev.currentTarget.close(); });

  const D = JSON.parse(document.getElementById("dataGrafik").textContent);
  let tampil = "semua";   // semua | ini | lalu

  function gambar() {
    const W = 1000, H = 330, kiri = 90, kanan = 15, atas = 15, bawah = 40;
    const nilai = [...D.ini, ...D.lalu].filter(v => v !== null);
    const maks = Math.max(...nilai, 1);
    const langkah = Math.pow(10, Math.floor(Math.log10(maks / 4)));
    const unit = [1, 1.5, 2, 2.5, 5, 10].map(k => k * langkah).find(u => u * 4 >= maks);
    const atasY = unit * 4;
    const x = i => kiri + i * (W - kiri - kanan) / 11;
    const y = v => atas + (H - atas - bawah) * (1 - v / atasY);
    let s = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Grafik pendapatan per bulan">`;
    for (let k = 0; k <= 4; k++) {
      const yy = y(unit * k);
      s += `<line x1="${kiri}" x2="${W - kanan}" y1="${yy}" y2="${yy}" stroke="#ddd"/><text x="${kiri - 8}" y="${yy + 4}" text-anchor="end">${(unit * k).toLocaleString("id-ID")}</text>`;
    }
    D.bulan.forEach((b, i) => {
      s += `<line x1="${x(i)}" x2="${x(i)}" y1="${atas}" y2="${H - bawah}" stroke="#eee"/><text x="${x(i)}" y="${H - 15}" text-anchor="${i === 11 ? "end" : "middle"}">${b}</text>`;
    });
    const garis = (data, warna, label) => {
      const titik = data.map((v, i) => v === null ? null : [x(i), y(v)]).filter(Boolean);
      s += `<polyline fill="none" stroke="${warna}" stroke-width="1.5" points="${titik.map(p => p.join(",")).join(" ")}"/>`;
      data.forEach((v, i) => { if (v !== null) s += `<circle cx="${x(i)}" cy="${y(v)}" r="3.5" fill="${warna}"><title>${label}, ${D.bulan[i]}: Rp ${v.toLocaleString("id-ID")}</title></circle>`; });
    };
    if (tampil !== "ini")  garis(D.lalu, "#FE8144", D.tahunLalu);
    if (tampil !== "lalu") garis(D.ini,  "#103295", D.tahunIni);
    document.getElementById("grafik").innerHTML = s + "</svg>";
    document.getElementById("btnIni").classList.toggle("mati", tampil === "lalu");
    document.getElementById("btnLalu").classList.toggle("mati", tampil === "ini");
  }
  // Klik "Tahun ini" = hanya tahun ini; klik lagi = tampil keduanya
  document.getElementById("btnIni").onclick  = () => { tampil = tampil === "ini"  ? "semua" : "ini";  gambar(); };
  document.getElementById("btnLalu").onclick = () => { tampil = tampil === "lalu" ? "semua" : "lalu"; gambar(); };
  gambar();
})();

/* ================= Detail Laporan (detail_laporan.php) ================= */
(function () {
  if (!document.documentElement.classList.contains("pg-detlap")) return;

  // Tampilkan dropdown bulan/minggu sesuai jenis periode
  const jenis = document.getElementById("jenis");
  function atur() {
    document.querySelectorAll("[data-untuk]").forEach(el =>
      el.classList.toggle("sembunyi", !el.dataset.untuk.split(" ").includes(jenis.value)));
  }
  jenis.addEventListener("change", atur);
  atur();
})();

/* ================= Edit Transaksi (edit_transaksi.php) ================= */
(function () {
  if (!document.getElementById("total-harga")) return;

        // Hitung subtotal, total, DP dan sisa secara langsung di layar (hasil resmi dihitung ulang oleh PHP saat disimpan)
        var status  = document.getElementById("status");
        var dp      = document.getElementById("dp");
        var sisa    = document.getElementById("sisa");
        var totalEl = document.getElementById("total-harga");
        var teksTotal = document.getElementById("teks-total");

        function rp(n) {
          return "Rp " + n.toLocaleString("id-ID");
        }

        // Biaya sewa lebih dari 3 hari (angkanya sama dengan config.php)
        var mulai = document.getElementById("tgl-mulai"), kembali = document.getElementById("tgl-kembali");
        var tanggalAwal = mulai.value + "|" + kembali.value;
        function biayaHari() {
          if (mulai.value + "|" + kembali.value === tanggalAwal) return parseInt(totalEl.dataset.biaya) || 0;
          if (!mulai.value || !kembali.value) return 0;
          var hari = Math.round((Date.parse(kembali.value) - Date.parse(mulai.value)) / 86400000) + 1;
          return Math.max(0, hari - 3) * 5000;
        }

        function hitung(dariStatus) {
          var total = 0;
          document.querySelectorAll(".jumlah").forEach(function (input) {
            var sub = (parseInt(input.value) || 0) * parseInt(input.dataset.harga);
            document.getElementById(input.dataset.sub).value = rp(sub);
            total += sub;
          });
          total += biayaHari();
          totalEl.textContent = rp(total);
          teksTotal.textContent = rp(total);

          if (status.value === "Lunas") {
            dp.value = total;
          } else if (status.value === "Belum Bayar") {
            dp.value = 0;
          } else if (status.value === "DP 50%" && (dariStatus || !(parseInt(dp.value) > 0))) {
            dp.value = Math.floor(total / 2);
          }   // "Menunggu Konfirmasi" dan "Gagal": DP tidak diubah
          if (parseInt(dp.value) > total) dp.value = total;

          dp.readOnly = status.value !== "DP 50%";
          sisa.value = rp(total - (parseInt(dp.value) || 0));
        }

        status.addEventListener("change", function () { hitung(true); });
        mulai.addEventListener("change", function () { hitung(false); });
        kembali.addEventListener("change", function () { hitung(false); });
        dp.addEventListener("input", function () { hitung(false); });
        document.querySelectorAll(".jumlah").forEach(function (i) {
          i.addEventListener("input", function () { hitung(false); });
        });
        hitung(false);

        // Bulatan warna ikut berubah saat pilihan warna diganti (dan sesuai pilihan saat halaman dibuka)
        document.querySelectorAll(".pilih-warna").forEach(function (pilih) {
          function ubahTitik() {
            var opsi = pilih.options[pilih.selectedIndex];
            var titik = document.getElementById(pilih.dataset.titik);
            if (!opsi || !titik || !opsi.dataset.hex) return;
            titik.style.setProperty("--w", opsi.dataset.hex);
            titik.style.backgroundColor = opsi.dataset.hex;
          }
          pilih.addEventListener("change", ubahTitik);
          pilih.addEventListener("input", ubahTitik);
          ubahTitik();
        });
})();

/* ================= Kelola Kebaya (kebaya_fungsi.php) ================= */
(function () {
  if (!document.documentElement.classList.contains("pg-kebaya")) return;

  /* Interaksi halaman Kelola Kebaya: pop-up hapus, input foto, format rupiah, color picker */
  (function () {
    "use strict";

    /* ---------- Pop-up hapus ---------- */
    var modal = document.getElementById("modalHapus");
    if (modal) {
      var terakhir = null;
      var form = modal.querySelector("form");
      var tutup = function () {
        modal.hidden = true;
        document.body.classList.remove("modal-buka");
        form.querySelector("[type=submit]").disabled = false;
        if (terakhir) terakhir.focus();
      };
      document.querySelectorAll("[data-hapus]").forEach(function (tombol) {
        tombol.addEventListener("click", function () {
          terakhir = tombol;
          form.elements.id.value = tombol.dataset.hapus;
          modal.querySelector("[data-nama]").textContent = tombol.dataset.nama || "kebaya ini";
          modal.hidden = false;
          document.body.classList.add("modal-buka");
          modal.querySelector(".btn-garis").focus();
        });
      });
      modal.addEventListener("click", function (ev) {
        if (ev.target === modal || ev.target.closest("[data-tutup]")) tutup();
      });
      document.addEventListener("keydown", function (ev) {
        if (modal.hidden) return;
        if (ev.key === "Escape") tutup();
        if (ev.key === "Tab") {   // fokus tidak keluar dari pop-up
          var el = modal.querySelectorAll("button");
          var awal = el[0], akhir = el[el.length - 1];
          if (ev.shiftKey && document.activeElement === awal) { ev.preventDefault(); akhir.focus(); }
          else if (!ev.shiftKey && document.activeElement === akhir) { ev.preventDefault(); awal.focus(); }
        }
      });
      form.addEventListener("submit", function () { form.querySelector("[type=submit]").disabled = true; });
    }

    /* ---------- Input foto + pratinjau ---------- */
    var berkas = document.querySelector(".berkas input[type=file]");
    if (berkas) {
      var namaEl = document.querySelector(".berkas-nama");
      var gambar = document.querySelector(".pratinjau");
      var awalNama = namaEl.textContent, awalSrc = gambar.getAttribute("src"), url = null;
      berkas.addEventListener("change", function () {
        if (url) URL.revokeObjectURL(url);
        var f = berkas.files[0];
        if (!f) {
          namaEl.textContent = awalNama;
          if (awalSrc) gambar.src = awalSrc; else gambar.hidden = true;
          return;
        }
        namaEl.textContent = f.name;
        url = URL.createObjectURL(f);
        gambar.src = url;
        gambar.hidden = false;
      });
    }

    /* ---------- Format harga: 75000 -> Rp 75.000 ---------- */
    document.querySelectorAll("[data-rupiah]").forEach(function (el) {
      var format = function () {
        var angka = el.value.replace(/\D/g, "").replace(/^0+(?=\d)/, "");
        el.value = angka ? "Rp " + angka.replace(/\B(?=(\d{3})+(?!\d))/g, ".") : "";
      };
      el.addEventListener("input", format);
      format();
    });

    /* ---------- Color picker ---------- */
    function hsvKeRgb(h, s, v) {
      var f = function (n) {
        var k = (n + h / 60) % 6;
        return Math.round(255 * (v - v * s * Math.max(0, Math.min(k, 4 - k, 1))));
      };
      return [f(5), f(3), f(1)];
    }
    function rgbKeHsv(r, g, b) {
      r /= 255; g /= 255; b /= 255;
      var mx = Math.max(r, g, b), mn = Math.min(r, g, b), d = mx - mn, h = 0;
      if (d) {
        if (mx === r) h = ((g - b) / d) % 6;
        else if (mx === g) h = (b - r) / d + 2;
        else h = (r - g) / d + 4;
        h *= 60; if (h < 0) h += 360;
      }
      return [h, mx ? d / mx : 0, mx];
    }
    function hex(rgb) { return "#" + rgb.map(function (n) { return ("0" + n.toString(16)).slice(-2); }).join("").toUpperCase(); }
    function bacaHex(t) {
      t = t.trim();
      if (t[0] !== "#") t = "#" + t;
      if (/^#[0-9a-f]{3}$/i.test(t)) t = "#" + t.slice(1).replace(/./g, "$&$&");
      return /^#[0-9a-f]{6}$/i.test(t) ? [1, 3, 5].map(function (i) { return parseInt(t.substr(i, 2), 16); }) : null;
    }

    document.querySelectorAll(".cp").forEach(function (cp) {
      var nilai = cp.querySelector(".cp-nilai"), trigger = cp.querySelector(".cp-trigger"),
          pop = cp.querySelector(".cp-pop"), sv = cp.querySelector(".cp-sv"),
          titik = cp.querySelector(".cp-sv-titik"), hue = cp.querySelector(".cp-hue"),
          contoh = cp.querySelectorAll(".cp-contoh"), kolomKode = cp.querySelector(".cp-kode");
      var hsv = rgbKeHsv.apply(null, bacaHex(nilai.value) || [204, 204, 204]);

      function tampil(awal) {
        if (!awal) {   // render pertama tidak menimpa nilai dari server
          var h = hex(hsvKeRgb(hsv[0], hsv[1], hsv[2]));
          nilai.value = h;
          contoh.forEach(function (c) { c.style.background = h; });
          if (kolomKode) kolomKode.value = h;   // kolom kode ikut terisi otomatis
        }
        sv.style.setProperty("--h", hsv[0]);
        hue.value = Math.round(hsv[0]);
        titik.style.left = hsv[1] * 100 + "%";
        titik.style.top = (1 - hsv[2]) * 100 + "%";
      }
      function atur(h) {
        var rgb = bacaHex(h);
        if (!rgb) return false;
        var baru = rgbKeHsv(rgb[0], rgb[1], rgb[2]);
        if (baru[1] === 0 || baru[2] === 0) baru[0] = hsv[0];   // abu-abu/hitam: pertahankan hue
        hsv = baru;
        return true;
      }

      function geser(ev) {
        var k = sv.getBoundingClientRect();
        hsv[1] = Math.min(1, Math.max(0, (ev.clientX - k.left) / k.width));
        hsv[2] = 1 - Math.min(1, Math.max(0, (ev.clientY - k.top) / k.height));
        tampil();
      }
      sv.addEventListener("pointerdown", function (ev) {
        sv.setPointerCapture(ev.pointerId);
        geser(ev);
        sv.onpointermove = geser;
      });
      sv.addEventListener("pointerup", function () { sv.onpointermove = null; });
      sv.addEventListener("pointercancel", function () { sv.onpointermove = null; });
      sv.addEventListener("keydown", function (ev) {
        var langkah = ev.shiftKey ? 0.1 : 0.02, ada = true;
        if (ev.key === "ArrowLeft") hsv[1] = Math.max(0, hsv[1] - langkah);
        else if (ev.key === "ArrowRight") hsv[1] = Math.min(1, hsv[1] + langkah);
        else if (ev.key === "ArrowUp") hsv[2] = Math.min(1, hsv[2] + langkah);
        else if (ev.key === "ArrowDown") hsv[2] = Math.max(0, hsv[2] - langkah);
        else ada = false;
        if (ada) { ev.preventDefault(); tampil(); }
      });
      hue.addEventListener("input", function () { hsv[0] = +hue.value; tampil(); });
      cp.querySelectorAll(".cp-preset button").forEach(function (b) {
        b.addEventListener("click", function () { atur(b.dataset.warna); tampil(); });
      });

      /* Pop-up warna selalu membuka ke ATAS. */
      function buka(ya) {
        pop.hidden = !ya;
        trigger.setAttribute("aria-expanded", ya ? "true" : "false");
        if (ya) sv.focus({ preventScroll: true });
      }
      trigger.addEventListener("click", function () { buka(pop.hidden); });
      document.addEventListener("pointerdown", function (ev) { if (!pop.hidden && !cp.contains(ev.target)) buka(false); });
      cp.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && !pop.hidden) { buka(false); trigger.focus(); } });

      /* Klik kolom kode -> buka color picker */
      if (kolomKode) kolomKode.addEventListener("click", function () { buka(pop.hidden); });

      tampil(true);
    });
  })();
})();

/* ================= Notifikasi pesanan (dulu notif.js) ================= */
/* notif.js - notifikasi pesanan untuk admin (dipasang lewat sidebar.php, jadi aktif di semua halaman admin).
 * - Mengecek notif.php tiap 20 detik.
 * - Lonceng di pojok kanan atas (semua halaman admin): angka merah + daftar pesanan yang perlu ditindaklanjuti.
 * - Pesanan baru / pembayaran masuk -> kotak pemberitahuan di layar + bunyi + notifikasi sistem (laptop & HP).
 * - Angka di menu Kelola Transaksi & Kelola Kebaya = jumlah pesanan menunggu verifikasi.
 * Catatan: notifikasi sistem butuh HTTPS (atau localhost) dan izin dari browser. Halaman admin harus masih terbuka (boleh di tab lain). */
(function () {
  "use strict";
  if (!document.documentElement.classList.contains("pg-admin")) return;
  var API = "notif.php", JEDA = 20000, KUNCI = "famira_notif_dilihat", URL_SEMUA = "kelola_transaksi.php";
  var judulAsli = document.title, swReg = null, audio = null, berhenti = false, memori = null;
  var lonceng = null, panel = null, badgeLonceng = null, daftarEl = null, ringkasEl = null, aktifEl = null;

  function urlDetail(id) { return "detail_transaksi.php?id=" + encodeURIComponent(id); }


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
    navigator.serviceWorker.onmessage = function (e) { if (e.data && e.data.bukaUrl) location.href = e.data.bukaUrl; };
    navigator.serviceWorker.register("asset/app.js").then(function (r) {
      if (r.active) { swReg = r; return; }
      var w = r.installing || r.waiting;
      if (w) w.addEventListener("statechange", function () { if (w.state === "activated") swReg = r; });
    }).catch(function () {});
  }
  function notifSistem(judul, isi, tag, url) {
    if (!("Notification" in window) || Notification.permission !== "granted") return;
    var opsi = { body: isi, tag: tag, data: { url: new URL(url || URL_SEMUA, location.href).href } };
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

}