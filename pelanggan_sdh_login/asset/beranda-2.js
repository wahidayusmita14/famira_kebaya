      if (new URLSearchParams(location.search).get("testimoni") === "ok") {
        addEventListener("load", () => {
          document.getElementById("testiTitle").scrollIntoView();
          const n = document.createElement("div");
          n.className = "testi-toast";
          n.setAttribute("role", "status");
          n.textContent = "Terima kasih, testimoni Anda sudah terkirim.";
          document.body.append(n);
          setTimeout(() => n.remove(), 4000);
          history.replaceState(null, "", "beranda.php");
        });
      }
    
