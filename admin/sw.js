// sw.js - service worker kecil agar notifikasi pesanan juga muncul di HP (Chrome Android) dan bisa diklik.
self.addEventListener("install", function () { self.skipWaiting(); });
self.addEventListener("activate", function (e) { e.waitUntil(self.clients.claim()); });

self.addEventListener("notificationclick", function (e) {
  e.notification.close();
  var url = (e.notification.data && e.notification.data.url) || "kelola_transaksi.php";
  e.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then(function (daftar) {
      for (var i = 0; i < daftar.length; i++) {
        var c = daftar[i];
        if ("focus" in c) {
          return c.focus().then(function (w) { return w && "navigate" in w ? w.navigate(url) : w; });
        }
      }
      return self.clients.openWindow(url);
    })
  );
});
