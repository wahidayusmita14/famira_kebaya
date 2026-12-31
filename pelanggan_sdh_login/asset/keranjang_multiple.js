      "use strict";
      /* BACKEND: ganti PRODUCTS dengan data dari API, mis. fetch('/api/kebaya').then(r => r.json()).
   Tiap warna punya `img` (foto kebaya pada warna tsb). `base` = index warna default. */
      const PRODUCTS = window.DATA_keranjang_multiple_1_1;

      // Deskripsi tiap produk ditampilkan pada popup detail kebaya.
      
      const STOCK_BY_NAME = window.DATA_keranjang_multiple_1_2;
      const SIZES = ["S", "M", "L", "XL", "XXL"];
      const normalizeText = (value) => String(value || "").trim().toLocaleLowerCase("id-ID");
      function variantsFor(product, colorName) {
        return (STOCK_BY_NAME[product.name] || []).filter(row => normalizeText(row.warna) === normalizeText(colorName));
      }
      function stockFor(product, colorName, sizeName) {
        const color = product.colors.find(item => normalizeText(item.name) === normalizeText(colorName));
        const sizes = color && Array.isArray(color.sizes) ? color.sizes : [];
        if (sizeName) {
          const variant = sizes.find(item => normalizeText(item.size) === normalizeText(sizeName));
          return variant ? Number(variant.stock || 0) : 0;
        }
        // Stok warna untuk tampilan kartu memakai stok terbesar dari satu varian,
        // bukan menjumlahkan stok seluruh ukuran.
        return sizes.reduce((max, item) => Math.max(max, Number(item.stock || 0)), 0);
      }

      // Hubungkan pilihan warna/ukuran katalog ke varian database.
      // Jika varian belum tersedia di database, gunakan stok sementara 2 pcs.
      function findProductRows(product) {
        const exact = STOCK_BY_NAME[product.name];
        if (exact) return exact;
        const productWords = normalizeText(product.name).split(/\s+/).slice(0, 2).join(" ");
        const key = Object.keys(STOCK_BY_NAME).find(name => {
          const dbName = normalizeText(name);
          return dbName === normalizeText(product.name) || dbName.includes(productWords) || normalizeText(product.name).includes(dbName);
        });
        return key ? STOCK_BY_NAME[key] : [];
      }
      PRODUCTS.forEach(product => {
        const dbRows = findProductRows(product);
        product.colors.forEach(color => {
          color.sizes = SIZES.map(size => {
            const row = dbRows.find(item =>
              normalizeText(item.warna) === normalizeText(color.name) &&
              normalizeText(item.ukuran) === normalizeText(size)
            );
            // Stok sementara ditetapkan 2 pcs per kombinasi warna dan ukuran.
            // ID varian database tetap disimpan agar nanti mudah mengikuti stok admin.
            return { id: row ? Number(row.id) : null, size, stock: row ? Number(row.stok) : 0 };
          });
        });
        product.stock = product.colors.length
          ? Math.max(...product.colors.map(color => color.sizes.reduce((max, item) => Math.max(max, item.stock), 0)))
          : 0;
      });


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

      function renderCard(p) {
        state[p.id] = { color: p.base, size: null };

        const card = el("article", "card");
        const media = el("div", "card__media");
        const img = el("img", "card__img");
        img.src = p.colors[p.base].img;
        img.alt = `${p.name} warna ${p.colors[p.base].name}`;
        img.loading = "lazy";
        media.append(img);
        const cartBadge = el("span", "card__cart-count", "0");
        cartBadge.dataset.productId = String(p.id);
        cartBadge.hidden = true;
        media.append(cartBadge);

        const body = el("div", "card__body");
        body.append(el("h2", "card__name", p.name));

        const price = el("p", "card__price");
        price.innerHTML = `<b></b> <span>/</span> ${p.days} hari`;
        price.querySelector("b").textContent = rupiah(p.price);

        const rowColor = el("div", "row row--colors");
        rowColor.append(
          el("span", "", "warna :"),
          el("span", "", `${stockFor(p, p.colors[p.base].name)} stok`),
        );

        const swatches = el("div", "swatches");
        swatches.setAttribute("role", "radiogroup");
        swatches.setAttribute("aria-label", `Pilihan warna ${p.name}`);
        p.colors.forEach((c, i) => {
          const b = el("button", "swatch");
          b.type = "button";
          b.style.background = c.hex;
          b.setAttribute("role", "radio");
          b.setAttribute("aria-label", c.name);
          b.setAttribute("aria-checked", String(i === p.base));
          b.addEventListener("click", () => {
            state[p.id].color = i;
            swatches
              .querySelectorAll(".swatch")
              .forEach((s, k) =>
                s.setAttribute("aria-checked", String(k === i)),
              );
            img.alt = `${p.name} warna ${c.name}`;
            rowColor.lastChild.textContent = `${stockFor(p, c.name)} stok`;
            swapImage(img, c.img);
          });
          swatches.append(b);
        });

        const rowSize = el("div", "row row--sizes");
        const sizes = el("div", "sizes");
        [...new Set(p.colors[p.base].sizes.map(v => v.size))].forEach((s) => {
          const b = el("button", "size", s);
          b.type = "button";
          b.dataset.size = s;
          b.setAttribute("aria-pressed", "false");
          b.addEventListener("click", () => {
            state[p.id].size = state[p.id].size === s ? null : s;
            sizes
              .querySelectorAll(".size")
              .forEach((x) =>
                x.setAttribute(
                  "aria-pressed",
                  String(x.dataset.size === state[p.id].size),
                ),
              );
          });
          sizes.append(b);
        });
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
        activeColor = product.base || 0;
        activeSize = null;
        activeQty = 1;
        document.getElementById("modalProductName").textContent = product.name;
        document.getElementById("modalProductPrice").textContent =
          rupiah(product.price) + ` / ${product.days} hari`;
        document.getElementById("modalDescription").textContent = product.description || "Kebaya pilihan Famira.";
        const stokWarna = () => product.colors[activeColor].sizes.length ? 2 : 0;
        document.getElementById("modalStock").textContent =
          stokWarna() > 0 ? `● Tersedia ${stokWarna()} pcs` : "● Stok habis";
        document.getElementById("modalQty").textContent = activeQty;
        const photo = document.getElementById("modalProductImage");
        photo.src = product.colors[activeColor].img;
        photo.alt = `${product.name} warna ${product.colors[activeColor].name}`;
        const colors = document.getElementById("modalColors");
        colors.replaceChildren();
        product.colors.forEach((color, index) => {
          const b = el("button", "kebaya-modal__color");
          b.type = "button";
          b.setAttribute("aria-pressed", String(index === activeColor));
          const dot = el("span", "kebaya-modal__dot");
          dot.style.background = color.hex;
          b.append(dot); b.setAttribute("aria-label", color.name);
          b.addEventListener("click", () => {
            activeColor = index;
            activeSize = null;
            activeQty = 1;
            document.getElementById("modalQty").textContent = activeQty;
            const stokWarna = color.sizes.reduce((s, i) => s + i.stock, 0);
            document.getElementById("modalStock").textContent = stokWarna > 0 ? `● Tersedia ${stokWarna} pcs` : "● Stok habis";
            photo.src = color.img;
            photo.alt = `${product.name} warna ${color.name}`;
            colors
              .querySelectorAll("button")
              .forEach((x, i) =>
                x.setAttribute("aria-pressed", String(i === index)),
              );
          });
          colors.append(b);
        });
        const sizes = document.getElementById("modalSizes");
        sizes.replaceChildren();
        product.colors[activeColor].sizes.forEach((variant) => {
          const size = variant.size;
          const b = el("button", "kebaya-modal__size", size);
          b.type = "button";
          b.setAttribute("aria-pressed", "false");
          b.disabled = variant.stock <= 0;
          if (variant.stock <= 0) b.title = "Stok habis";
          b.addEventListener("click", () => {
            activeSize = size;
            activeQty = 1;
            document.getElementById("modalQty").textContent = activeQty;
            document.getElementById("modalStock").textContent = variant.stock > 0 ? `● Tersedia ${variant.stock} pcs` : "● Stok habis";
            sizes
              .querySelectorAll("button")
              .forEach((x) =>
                x.setAttribute("aria-pressed", String(x.textContent === size)),
              );
          });
          sizes.append(b);
        });
        kebayaModal.hidden = false;
        document.body.classList.add("modal-open");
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
      /* ===== Keranjang langsung di halaman Koleksi ===== */
      const CART_STORAGE_KEY = "famira_cart_multiple_v1";
      let cartItems = [];
      try {
        cartItems = JSON.parse(localStorage.getItem(CART_STORAGE_KEY) || "[]");
        if (!Array.isArray(cartItems)) cartItems = [];
      } catch (error) { cartItems = []; }

      const inlineCart = document.getElementById("inlineCart");
      const inlineCartGrid = document.getElementById("inlineCartGrid");
      const inlineCartTotal = document.getElementById("inlineCartTotal");
      const inlineCartSubmit = document.getElementById("inlineCartSubmit");
      const floatingCartCount = document.getElementById("floatingCartCount");
      const floatingCartButton = document.getElementById("floatingCartButton");
      const rupiahCart = value => "Rp. " + Number(value || 0).toLocaleString("id-ID");

      function saveCart() { localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cartItems)); }
      function makeCartNode(tag, cls, value) {
        const el = document.createElement(tag);
        if (cls) el.className = cls;
        if (value !== undefined) el.textContent = value;
        return el;
      }
      function getProductCartQuantity(productId) {
        return cartItems
          .filter(item => Number(item.id) === Number(productId))
          .reduce((sum, item) => sum + Number(item.quantity || 0), 0);
      }

      function updateProductCartBadges() {
        document.querySelectorAll(".card__cart-count[data-product-id]").forEach(badge => {
          const quantity = getProductCartQuantity(badge.dataset.productId);
          badge.textContent = String(quantity);
          badge.hidden = quantity <= 0;
        });
      }

      function renderInlineCart() {
        inlineCartGrid.replaceChildren();
        const count = cartItems.reduce((sum,item) => sum + Number(item.quantity || 0), 0);
        const amount = cartItems.reduce((sum,item) => sum + Number(item.price || 0) * Number(item.quantity || 0), 0);
        floatingCartCount.textContent = String(count);
        const heroCartCount = document.getElementById("heroCartCount");
        if (heroCartCount) heroCartCount.textContent = "Jumlah kebaya di keranjang: " + count + " pcs";
        inlineCartTotal.textContent = "Jumlah Kebaya : " + count + " pcs  |  Total Harga : " + rupiahCart(amount);
        updateProductCartBadges();
        inlineCartSubmit.disabled = cartItems.length === 0;
        if (!cartItems.length) {
          inlineCartGrid.append(makeCartNode("div", "inline-cart__empty", "Keranjang masih kosong. Pilih kebaya dari koleksi di atas."));
          return;
        }
        cartItems.forEach((item,index) => {
          const wrap = makeCartNode("article", "inline-cart__item-wrap");
          wrap.append(makeCartNode("div", "inline-cart__item-title", item.name || "Kebaya"));
          const card = makeCartNode("div", "inline-cart__item");
          const image = makeCartNode("img", "inline-cart__image");
          image.src = item.image || ""; image.alt = item.name || "Foto kebaya";
          const body = makeCartNode("div", "inline-cart__body");
          body.append(makeCartNode("div", "inline-cart__price", "Harga : " + rupiahCart(item.price)));
          body.append(makeCartNode("p", "inline-cart__desc", item.description || "Kebaya pilihan Famira."));
          const options = makeCartNode("div", "inline-cart__options");
          const color = makeCartNode("span", "", "Warna : ");
          const dot = makeCartNode("span", "inline-cart__pill", "");
          dot.style.cssText = "display:inline-block;width:18px;height:18px;min-width:18px;padding:0;border-radius:50%;background:" + (item.colorHex || (String(item.color).match(/#[0-9a-f]{6}$/i) || ["#ccc"])[0]);
          const size = makeCartNode("span", "", "Ukuran : "); size.append(makeCartNode("span", "inline-cart__pill", item.size || "-"));
          const qty = makeCartNode("span", "", "Jumlah : "); qty.append(makeCartNode("span", "inline-cart__pill", String(item.quantity || 1)));
          options.append(color,dot,size,qty); body.append(options);
          const remove = makeCartNode("button", "inline-cart__remove", "×");
          remove.type = "button"; remove.setAttribute("aria-label", "Hapus " + (item.name || "produk"));
          remove.addEventListener("click", () => { cartItems.splice(index,1); saveCart(); renderInlineCart(); });
          card.append(image,body,remove); wrap.append(card); inlineCartGrid.append(wrap);
        });
      }

      function addActiveProductToCart() {
        if (!activeProduct) { showToast("Pilih kebaya terlebih dahulu."); return false; }
        if (!activeSize) { showToast("Pilih ukuran terlebih dahulu."); return false; }
        const selectedColor = activeProduct.colors[activeColor];
        if (stockFor(activeProduct, selectedColor.name, activeSize) < activeQty) {
          showToast("Stok untuk warna dan ukuran ini tidak mencukupi."); return false;
        }
        const existing = cartItems.find(item => Number(item.id) === Number(activeProduct.id) && normalizeText(item.color) === normalizeText(selectedColor.name) && normalizeText(item.size) === normalizeText(activeSize));
        const variant = selectedColor.sizes.find(v => normalizeText(v.size) === normalizeText(activeSize));
        if (existing) {
          const stock = variant ? Number(variant.stock) : 0;
          if (Number(existing.quantity) + activeQty > stock) { showToast("Stok varian ini tersisa " + Math.max(0, stock - Number(existing.quantity)) + " pcs."); return false; }
          existing.quantity = Number(existing.quantity) + activeQty;
        } else {
          cartItems.push({ id:activeProduct.id, variantId:variant ? variant.id : null, name:activeProduct.name, price:Number(activeProduct.price || 0), days:Number(activeProduct.days || 3), description:activeProduct.description || "Kebaya pilihan Famira.", image:selectedColor.img, color:selectedColor.name, colorHex:selectedColor.hex, size:activeSize, quantity:Number(activeQty) });
        }
        saveCart(); renderInlineCart();
        showToast("Kebaya berhasil ditambahkan ke keranjang.");
        return true;
      }

      // Ikon keranjang di popup hanya menambahkan produk; tidak meninggalkan halaman Koleksi.
      const modalCartButton = document.getElementById("modalCart");
      const modalSubmitButton = document.getElementById("modalConfirm");
      modalCartButton.addEventListener("click", function(event) {
        event.preventDefault(); event.stopPropagation();
        if (addActiveProductToCart()) closeKebayaModal();
      });
      modalSubmitButton.addEventListener("click", function(event) {
        event.preventDefault(); event.stopPropagation();
        if (addActiveProductToCart()) {
          closeKebayaModal();
          window.location.href = "pemesanan.php";
        }
      });

      floatingCartButton.addEventListener("click", () => {
        inlineCart.classList.add("is-open");
        renderInlineCart();
        inlineCart.scrollIntoView({ behavior:"smooth", block:"start" });
      });
      document.getElementById("inlineCartForm").addEventListener("submit", event => {
        if (!cartItems.length) { event.preventDefault(); return; }
        document.getElementById("inlineCartData").value = JSON.stringify(cartItems);
      });
      renderInlineCart();

      grid.append(...PRODUCTS.map(renderCard));
      if (!PRODUCTS.length) grid.innerHTML = '<p style="grid-column:1/-1;width:100%;text-align:center">Belum ada kebaya yang tersedia.</p>';
    
