      "use strict";
      /* BACKEND: ganti PRODUCTS dengan data dari API, mis. fetch('/api/kebaya').then(r => r.json()).
   Tiap warna punya `img` (foto kebaya pada warna tsb). `base` = index warna default. */
      const PRODUCTS = window.DATA_koleksi_1_1;

      // Deskripsi tiap produk ditampilkan pada popup detail kebaya.
      
      const STOCK_BY_NAME = window.DATA_koleksi_1_2;
      const SIZES = ["S", "M", "L", "XL", "XXL"];
      const normalizeText = (value) => String(value || "").trim().toLocaleLowerCase("id-ID");
      function variantsFor(product, colorName) {
        return (STOCK_BY_NAME[product.name] || []).filter(row => normalizeText(row.warna) === normalizeText(colorName));
      }
      function stockFor(product, colorName, sizeName) {
        const color = product.colors.find(item => normalizeText(item.name) === normalizeText(colorName));
        const sizes = color && Array.isArray(color.sizes) ? color.sizes : [];
        if (sizeName) return sizes.filter(item => normalizeText(item.size) === normalizeText(sizeName)).reduce((sum, item) => sum + Number(item.stock || 0), 0);
        // Tampilan stok warna/kartu: 2 pcs, tidak dijumlahkan dari semua ukuran.
        return sizes.reduce((s, i) => s + i.stock, 0);
      }


      const grid = document.getElementById("productGrid");
      const toast = document.getElementById("toast");
      const rupiah = (n) => "Rp. " + n.toLocaleString("id-ID");
      const state = {}; // { [id]: { color: index, size: string|null } }

      const el = (tag, cls, text) => {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined) node.textContent = text;
        return node;
      };

      function showToast(message) {
        toast.textContent = message;
        toast.classList.add("is-show");
        clearTimeout(showToast.t);
        showToast.t = setTimeout(() => toast.classList.remove("is-show"), 2400);
      }

      /* Ganti foto dengan efek fade */
      function swapImage(img, src) {
        if (img.src === src) return;
        img.classList.add("is-swapping");
        const next = new Image();
        next.onload = () => {
          img.src = src;
          requestAnimationFrame(() => img.classList.remove("is-swapping"));
        };
        next.src = src;
      }

      function renderCard(p, index) {
        state[p.id] = { color: p.base, size: null };

        const card = el("article", "card");
        card.style.setProperty("--card-index", index);
        const media = el("div", "card__media");
        const img = el("img", "card__img");
        img.src = p.colors[p.base].img;
        img.alt = `${p.name} warna ${p.colors[p.base].name}`;
        img.loading = "lazy";
        media.append(img);

        const body = el("div", "card__body");
        const title = el("h2", "card__name", p.name);
        body.append(title);

        const price = el("p", "card__price");
        price.innerHTML = `<b></b> / ${p.days} hari`;
        price.querySelector("b").textContent = rupiah(p.price);

        const rowColor = el("div", "row row--colors");
        rowColor.append(
          el("span", "", `warna : ${p.colors[p.base].label || p.colors[p.base].name}`),
          el("span"),
        );

        const tampilSisa = (c) => {
          const n = stockFor(p, c.name);
          rowColor.lastChild.textContent = n > 0 ? `${n} stok` : "habis";
          media.classList.toggle("is-habis", n <= 0);
        };
        tampilSisa(p.colors[p.base]);

        const swatches = el("div", "swatches");
        swatches.setAttribute("role", "radiogroup");
        swatches.setAttribute("aria-label", `Pilihan warna ${p.name}`);
        p.colors.forEach((c, i) => {
          const b = el("button", "swatch");
          b.type = "button";
          b.style.background = c.hex;
          b.setAttribute("role", "radio");
          b.setAttribute("aria-label", c.label || c.name);
          b.title = c.label || c.name;
          b.setAttribute("aria-checked", String(i === p.base));
          b.addEventListener("click", () => {
            state[p.id].color = i;
            swatches
              .querySelectorAll(".swatch")
              .forEach((s, k) =>
                s.setAttribute("aria-checked", String(k === i)),
              );
            img.alt = `${p.name} warna ${c.name}`;
            tampilSisa(c);
            title.textContent = p.name;
            rowColor.firstChild.textContent = `warna : ${c.label || c.name}`;
            renderSizes(c);
            swapImage(img, c.img);
          });
          swatches.append(b);
        });

        const rowSize = el("div", "row row--sizes");
        const sizes = el("div", "sizes");
        function renderSizes(color) {
          state[p.id].size = null;
          sizes.replaceChildren(...SIZES.map((s) => {
            const variants = color.sizes.filter(v => normalizeText(v.size) === normalizeText(s));
            const stockUkuran = variants.reduce((total, v) => total + Number(v.stock || 0), 0);
            const b = el("button", "size", s);
            b.type = "button";
            b.dataset.size = s;
            // Semua ukuran selalu ditampilkan; ukuran yang belum diinput atau stoknya habis dinonaktifkan.
            b.disabled = variants.length === 0 || stockUkuran <= 0;
            b.title = variants.length === 0 ? "Ukuran belum diinput admin" : (stockUkuran <= 0 ? "Stok habis" : "Pilih ukuran");
            b.style.opacity = b.disabled ? ".35" : "";
            b.setAttribute("aria-pressed", "false");
            b.addEventListener("click", () => {
              if (b.disabled) return;
              state[p.id].size = state[p.id].size === s ? null : s;
              sizes.querySelectorAll(".size").forEach((x) =>
                x.setAttribute("aria-pressed", String(x.dataset.size === state[p.id].size)));
            });
            return b;
          }));
        }
        renderSizes(p.colors[p.base]);
        rowSize.append(el("span", "", "ukuran :"), sizes);

        const btn = el("button", "btn-choose", "Pilih Kebaya");
        btn.type = "button";
        btn.addEventListener("click", () => openKebayaModal(p));

        body.append(
          price,
          rowColor,
          swatches,
          el("div", "divider"),
          rowSize,
          btn,
        );
        card.append(media, body);
        return card;
      }

      /* ===== Interaksi popup pilih kebaya ===== */
      const kebayaModal = document.getElementById("kebayaModal");
      const sizeGuideModal = document.getElementById("sizeGuideModal");
      let activeProduct = null,
        activeColor = 0,
        activeSize = null,
        activeQty = 1;
      function openKebayaModal(product) {
        activeProduct = product;
        activeColor = state[product.id]?.color ?? product.base ?? 0;
        activeSize = null;
        activeQty = 1;
        document.getElementById("modalProductPrice").textContent =
          rupiah(product.price) + ` / ${product.days} hari`;
        document.getElementById("modalDescription").textContent = product.description || "Kebaya pilihan Famira.";
        document.getElementById("modalQty").textContent = activeQty;
        renderModalWarna();
        kebayaModal.hidden = false;
        document.body.classList.add("modal-open");
      }
      /* Foto, nama, stok, dan ukuran popup mengikuti warna yang dipilih */
      function renderModalWarna() {
        const product = activeProduct;
        const color = product.colors[activeColor];
        const label = color.label || color.name;
        document.getElementById("modalProductName").textContent = `${product.name} - ${label}`;
        const photo = document.getElementById("modalProductImage");
        photo.src = color.img;
        photo.alt = `${product.name} warna ${label}`;
        const showStock = (n) => {
          const badge = document.getElementById("modalStock");
          badge.textContent = n > 0 ? `● Tersedia ${n} pcs` : "● Habis";
          badge.classList.toggle("is-habis", n <= 0);
          photo.classList.toggle("is-habis", n <= 0);
          document.getElementById("modalCart").disabled = n <= 0;
          document.getElementById("modalConfirm").disabled = n <= 0;
        };
        showStock(color.sizes.reduce((s, i) => s + i.stock, 0));
        const colors = document.getElementById("modalColors");
        colors.replaceChildren(...product.colors.map((c, index) => {
          const b = el("button", "kebaya-modal__color");
          b.type = "button";
          b.title = c.label || c.name;
          b.setAttribute("aria-label", b.title);
          b.setAttribute("aria-pressed", String(index === activeColor));
          const dot = el("span", "kebaya-modal__dot");
          dot.style.background = c.hex;
          b.append(dot);
          b.addEventListener("click", () => {
            activeColor = index;
            activeSize = null;
            activeQty = 1;
            document.getElementById("modalQty").textContent = activeQty;
            renderModalWarna();
          });
          return b;
        }));
        const sizes = document.getElementById("modalSizes");
        sizes.replaceChildren(...SIZES.map((size) => {
          const variants = color.sizes.filter(v => normalizeText(v.size) === normalizeText(size));
          const stockUkuran = variants.reduce((total, v) => total + Number(v.stock || 0), 0);
          const b = el("button", "kebaya-modal__size", size);
          b.type = "button";
          b.setAttribute("aria-pressed", String(activeSize === size));
          b.disabled = variants.length === 0 || stockUkuran <= 0;
          b.title = variants.length === 0 ? "Ukuran belum diinput admin" : (stockUkuran <= 0 ? "Stok habis" : "Pilih ukuran");
          b.addEventListener("click", () => {
            if (b.disabled) return;
            activeSize = size;
            activeQty = 1;
            document.getElementById("modalQty").textContent = activeQty;
            showStock(stockUkuran);
            sizes.querySelectorAll("button").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
          });
          return b;
        }));
      }
      function closeKebayaModal() {
        kebayaModal.hidden = true;
        sizeGuideModal.hidden = true;
        document.body.classList.remove("modal-open");
      }
      kebayaModal
        .querySelectorAll("[data-modal-close]")
        .forEach((b) => b.addEventListener("click", closeKebayaModal));
      document.getElementById("openSizeGuide").addEventListener("click", () => {
        sizeGuideModal.hidden = false;
      });
      sizeGuideModal.querySelectorAll("[data-size-guide-close]").forEach((b) =>
        b.addEventListener("click", () => {
          sizeGuideModal.hidden = true;
        }),
      );
      document.getElementById("qtyMinus").addEventListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        activeQty = Math.max(1, activeQty - 1);
        document.getElementById("modalQty").textContent = activeQty;
      });
      document.getElementById("qtyPlus").addEventListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        if (!activeProduct) return;
        const varianAktif = activeSize
          ? activeProduct.colors[activeColor].sizes.find(v => normalizeText(v.size) === normalizeText(activeSize))
          : null;
        // Sebelum ukuran dipilih, tombol jumlah tetap aktif mengikuti stok warna.
        const stokAktif = varianAktif ? Number(varianAktif.stock) : stockFor(activeProduct, activeProduct.colors[activeColor].name, null);
        if (activeQty < stokAktif) {
          activeQty++;
          document.getElementById("modalQty").textContent = activeQty;
        } else {
          showToast("Jumlah sudah mencapai stok tersedia.");
        }
      });
      document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
          if (!sizeGuideModal.hidden) {
            sizeGuideModal.hidden = true;
          } else if (!kebayaModal.hidden) {
            closeKebayaModal();
          }
        }
      });
      /* ===== Penyimpanan pilihan kebaya ===== */
      const CART_STORAGE_KEY = "famira_cart_multiple_v1";
      let cartItems = [];
      try {
        cartItems = JSON.parse(localStorage.getItem(CART_STORAGE_KEY) || "[]");
        if (!Array.isArray(cartItems)) cartItems = [];
      } catch (error) {
        cartItems = [];
      }

      function saveCart() {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cartItems));
      }

      function addActiveProductToCart() {
        if (!activeProduct) {
          showToast("Pilih kebaya terlebih dahulu.");
          return false;
        }
        if (!activeSize) {
          showToast("Pilih ukuran terlebih dahulu.");
          return false;
        }

        const selectedColor = activeProduct.colors[activeColor];
        if (stockFor(activeProduct, selectedColor.name, activeSize) < activeQty) {
          showToast("Stok untuk warna dan ukuran ini tidak mencukupi.");
          return false;
        }

        const existing = cartItems.find(item =>
          Number(item.id) === Number(activeProduct.id) &&
          normalizeText(item.color) === normalizeText(selectedColor.name) &&
          normalizeText(item.size) === normalizeText(activeSize)
        );
        const variant = selectedColor.sizes.find(v => normalizeText(v.size) === normalizeText(activeSize));

        if (existing) {
          const stock = variant ? Number(variant.stock) : 0;
          if (Number(existing.quantity) + activeQty > stock) {
            showToast("Jumlah gabungan melebihi stok yang tersedia.");
            return false;
          }
          existing.quantity = Number(existing.quantity) + Number(activeQty);
        } else {
          cartItems.push({
            id: activeProduct.id,
            variantId: variant ? variant.id : null,
            name: activeProduct.name,
            price: Number(activeProduct.price || 0),
            days: Number(activeProduct.days || 3),
            description: activeProduct.description || "Kebaya pilihan Famira.",
            image: selectedColor.img,
            color: selectedColor.name,
            colorHex: selectedColor.hex,
            size: activeSize,
            quantity: Number(activeQty)
          });
        }

        saveCart();
        return true;
      }

      /* Ikon keranjang: simpan pilihan lalu buka halaman Keranjang Multiple. */
      const modalCartButton = document.getElementById("modalCart");
      const modalSubmitButton = document.getElementById("modalConfirm");

      modalCartButton.addEventListener("click", function(event) {
        event.preventDefault();
        event.stopPropagation();
        if (addActiveProductToCart()) {
          window.location.href = "keranjang_multiple.php";
        }
      });

      /* Submit: simpan pilihan lalu langsung buka halaman Pemesanan.
         Delegasi capture memastikan klik tetap tertangkap walau ada handler
         lain pada elemen popup yang menghentikan bubbling. */
      document.addEventListener("click", function(event) {
        const submit = event.target.closest("#modalConfirm");
        if (!submit) return;
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
        if (addActiveProductToCart()) {
          window.location.assign("pemesanan.php");
        }
      }, true);

      grid.append(...PRODUCTS.map(renderCard));
      if (!PRODUCTS.length) grid.innerHTML = '<p style="grid-column:1/-1;width:100%;text-align:center">Belum ada kebaya yang tersedia.</p>';
    
