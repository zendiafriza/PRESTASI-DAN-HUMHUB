/* ==========================================================================
   HumHub Super-App Module
   Gojek (Instan) × Tokopedia × Shopee (Marketplace) × Lalamove (Kargo)
   + Multi-Vendor & Supplier Seller Center (MySQL-backed)
   ========================================================================== */

(function () {
  "use strict";

  let saData = null;
  const st = {
    q: "",
    unit: "Semua",
    vendorId: "Semua",
    sort: "terlaris",
    segment: "N", // P | N | I
    cartTab: "cart", // cart | orders
    vendorTab: "products", // products | orders | profile | directory
    promoCode: "",
    checkoutFleet: "van",
    checkoutOrigin: "Jakarta",
    checkoutDest: "Makassar",
    checkoutAddr: "Posko Utama Respons Darurat (Dummy)",
    checkoutPay: "Dana Darurat ER",
    checkoutPrio: "Darurat ER",
    checkoutNotes: "",
    logFleet: "van",
    logPickupHub: "Jakarta",
    logPickupAddr: "Gudang Hub Nasional Jakarta",
    logDropoffHub: "Banda Aceh",
    logDropoffAddr: "Posko Kecamatan Wilayah Barat (Dummy)",
    logCargo: "15x Kit Higiene & Tas Siaga",
    logWeight: 75,
    logPrio: "Kilat Siaga"
  };

  const UNIT_CATS = [
    ["Semua", "🌐", "Semua"],
    ["KES", "🩺", "Kesehatan"],
    ["GIZ", "🍲", "Gizi"],
    ["WASH", "💧", "WASH"],
    ["PDD", "📚", "Pendidikan"],
    ["PA", "🧸", "Perlind. Anak"],
    ["KON", "⛺", "Tenda & KON"],
    ["LVH", "⚡", "Energi & LVH"],
    ["MEAL", "🔎", "Asesmen"]
  ];

  const SHIP_STEPS = ["Mencari Driver", "Menuju Pickup", "Barang Diambil", "Dalam Perjalanan", "Tiba di Tujuan", "Selesai"];

  const core = () => window.SPARK_CORE;
  const esc = (s) => core().esc(s);
  const rp = (n) => "Rp " + Math.round(Number(n || 0)).toLocaleString("id-ID");

  function discRate() {
    return st.segment === "I" ? 0.15 : st.segment === "N" ? 0.1 : 0;
  }

  function unitPriceOf(p) {
    return Math.round(Number(p.price_idr || 0) * (1 - discRate()));
  }

  function estimateLocal(fleetCode, origin, dest, priority) {
    const f = (saData?.fleets || []).find((x) => x.code === fleetCode) || { label: "Lalamove Van", baseFee: 55000, perKm: 4500, etaBase: "40–60 menit", maxKg: 800, icon: "🚐" };
    const same = String(origin).toLowerCase() === String(dest).toLowerCase();
    let h = 0;
    const key = `${origin}->${dest}`.toLowerCase();
    for (let i = 0; i < key.length; i++) h = (h * 31 + key.charCodeAt(i)) % 45;
    const dist = same ? Math.round((6 + (h % 16)) * 10) / 10 : Math.round((18 + h * 1.4) * 10) / 10;
    const mult = priority === "Darurat ER" ? 1.25 : priority === "Kilat Siaga" ? 1.15 : 1.0;
    const price = Math.round(((f.baseFee + dist * f.perKm) * mult) / 1000) * 1000;
    const eta = same ? f.etaBase : dist > 55 ? "3–6 jam" : "1,5–2,5 jam";
    return { fleet: f, dist, price, eta };
  }

  function promoCalc(subtotal, shipFee, code) {
    if (!code || !saData?.vouchers) return { code: null, disc: 0, shipDisc: 0, label: null };
    const v = saData.vouchers.find((x) => x.code.toUpperCase() === String(code).trim().toUpperCase());
    if (!v || subtotal < v.min_spend_idr) return { code: null, disc: 0, shipDisc: 0, label: null };
    if (v.discount_type === "shipping") return { code: v.code, disc: 0, shipDisc: Math.min(shipFee, v.discount_value), label: v.title };
    if (v.discount_type === "percent") return { code: v.code, disc: Math.min(v.max_discount_idr, Math.round((subtotal * v.discount_value) / 100)), shipDisc: 0, label: v.title };
    return { code: v.code, disc: Math.min(subtotal, v.discount_value), shipDisc: 0, label: v.title };
  }

  async function load() {
    if (window.APP_SITE !== "humhub") return;
    saData = await core().api("/api/humhub/superapp");
    if (saData.userRole === "public") st.segment = "P";
    else if (saData.userRole === "partner" && st.segment === "N") st.segment = "I";
    updateHeaderCart();
  }

  function updateHeaderCart() {
    const badge = document.getElementById("hdrCartCount");
    if (!badge || !saData) return;
    const totalQty = (saData.cart || []).reduce((s, x) => s + Number(x.qty || 0), 0);
    badge.textContent = totalQty;
    badge.classList.toggle("has-items", totalQty > 0);
  }

  function getStats() {
    return {
      cartCount: (saData?.cart || []).reduce((s, x) => s + Number(x.qty || 0), 0),
      productsCount: (saData?.products || []).filter((p) => p.is_active).length,
      vendorsCount: (saData?.vendors || []).length,
      activeShipments: (saData?.shipments || []).filter((s) => s.status !== "Selesai").length,
      ordersCount: (saData?.orders || []).length,
      sellerOrdersNew: (saData?.sellerOrders || []).filter((o) => o.seller_status === "Baru").length
    };
  }

  function renderPage(page) {
    if (!saData) return `<div class="card">Memuat HumHub Super-App dari MySQL...</div>`;
    if (page === "cart_orders") return viewCartOrders();
    if (page === "logistics") return viewLogistics();
    if (page === "vendor_portal") return viewVendorPortal();
    return viewMarketHome();
  }

  /* ===================== 1. MARKETPLACE (TOKOPEDIA × SHOPEE) ===================== */
  function viewMarketHome() {
    const activeProds = saData.products.filter((p) => p.is_active);
    const flashDeals = activeProds.filter((p) => p.is_flash_deal).slice(0, 6);
    const q = st.q.trim().toLowerCase();

    let list = activeProds.filter((p) => {
      const okU = st.unit === "Semua" || p.unit_code === st.unit;
      const okV = st.vendorId === "Semua" || String(p.vendor_id) === String(st.vendorId);
      const okQ = !q || p.name.toLowerCase().includes(q) || p.vendor_name.toLowerCase().includes(q) || p.description.toLowerCase().includes(q) || (p.badge_tag || "").toLowerCase().includes(q);
      return okU && okV && okQ;
    });

    if (st.sort === "murah") list = [...list].sort((a, b) => a.price_idr - b.price_idr);
    else if (st.sort === "rating") list = [...list].sort((a, b) => b.rating - a.rating);
    else if (st.sort === "flash") list = [...list].sort((a, b) => (b.is_flash_deal ? 1 : 0) - (a.is_flash_deal ? 1 : 0));
    else list = [...list].sort((a, b) => b.sold_count - a.sold_count);

    const segLabel = st.segment === "I" ? "Mitra −15%" : st.segment === "N" ? "NGO −10%" : "Publik";
    const stats = getStats();
    const role = saData.userRole || "learner";
    const canSell = Boolean(saData.canSellVendor);
    const isPublic = role === "public";
    const isPartner = role === "partner";
    const heroKicker = isPublic
      ? "HumHub Publik • Belanja Kit & Kirim Instan"
      : isPartner
        ? "Portal Mitra & Vendor • Kelola Penjualan & Belanja"
        : role === "learner"
          ? "Portal Relawan • Kebutuhan Lapangan & Kurir"
          : "HumHub Super-App • Gojek × Tokped × Shopee × Lalamove";
    const heroTitle = isPublic
      ? "Belanja Kebutuhan Darurat & Kirim Cepat untuk Umum"
      : isPartner
        ? "Pusat Jual Beli Supplier, Mitra & Armada Logistik"
        : "Belanja Kit Darurat, Jual Produk Vendor & Kirim Instan";

    return `
      <!-- Super-App Hero Banner -->
      <section class="sa-hero">
        <div class="sa-hero-main">
          <span class="hero-kicker">${heroKicker}</span>
          <h1>${heroTitle}</h1>
          <p>${isPublic ? "Pilih produk & kit resmi dari vendor terverifikasi dengan pengiriman cepat <strong>GoSend &amp; Lalamove</strong> ke lokasi Anda." : `Ekosistem pengadaan kemanusiaan terpadu: <strong>${stats.productsCount} barang &amp; kit siap kirim</strong> dari <strong>${stats.vendorsCount} supplier &amp; vendor terverifikasi</strong>.`}</p>
          <div class="sa-hero-search">
            <span style="font-size:16px;">🔎</span>
            <input type="text" id="saSearchInput" value="${esc(st.q)}" placeholder="Cari kit higiene, tenda RBS, genset, P3K, atau nama vendor..." />
            ${st.q ? `<button class="btn btn-sm btn-ghost" id="saClearSearch">Reset</button>` : ""}
          </div>
          <div class="sa-quick-icons" style="grid-template-columns:repeat(${canSell ? 5 : 4},minmax(0,1fr));">
            <button class="sa-qicon" data-sa-scroll-cat="true">
              <span class="sa-qi-box" style="background:#00AA5B;">🛍️</span>
              <strong>Belanja Kit</strong><small>Tokped/Shopee</small>
            </button>
            <button class="sa-qicon" data-jump="logistics">
              <span class="sa-qi-box" style="background:#F26722;">🚚</span>
              <strong>Kirim Instan</strong><small>GoSend/Lalamove</small>
            </button>
            <button class="sa-qicon" data-jump="cart_orders">
              <span class="sa-qi-box" style="background:#EE4D2D;">🛒</span>
              <strong>Keranjang (${stats.cartCount})</strong><small>Checkout Promo</small>
            </button>
            ${
              canSell
                ? `<button class="sa-qicon" data-jump="vendor_portal">
                     <span class="sa-qi-box" style="background:#0F5FA6;">🏪</span>
                     <strong>Jual / Vendor</strong><small>Kelola Toko</small>
                   </button>`
                : ""
            }
            <button class="sa-qicon" data-jump="sitreps">
              <span class="sa-qi-box" style="background:#DC2626;">🚨</span>
              <strong>${isPublic ? "Info Darurat" : "SitRep"}</strong><small>Pantau Bencana</small>
            </button>
          </div>
        </div>
        <div class="sa-hero-side">
          <div class="sa-voucher-title">🎟️ Voucher &amp; Promo Kemanusiaan</div>
          <div class="sa-voucher-list">
            ${saData.vouchers
              .map(
                (v) => `
              <button class="sa-voucher-chip" data-sa-apply-voucher="${esc(v.code)}" title="Klik untuk pakai di checkout">
                <div>
                  <strong>${esc(v.code)}</strong>
                  <small>${esc(v.title)}</small>
                </div>
                <span class="pill-badge pill-humhub">Pakai</span>
              </button>`
              )
              .join("")}
          </div>
        </div>
      </section>

      <!-- Flash Deal Strip (Shopee Style) -->
      ${
        flashDeals.length
          ? `
      <div class="card sa-flash-wrap mb-16">
        <div class="flex-between" style="flex-wrap:wrap;gap:10px;margin-bottom:12px;">
          <div class="flex-wrap" style="gap:10px;">
            <span class="sa-flash-badge">⚡ FLASH DEAL PRIORITAS</span>
            <strong style="font-size:14.5px;color:var(--ink);">Harga Khusus Siaga Darurat &amp; Vendor Lokal</strong>
          </div>
          <span class="pill-badge pill-danger">⏱ Berakhir 06:42:18</span>
        </div>
        <div class="sa-flash-strip">
          ${flashDeals
            .map((p) => {
              const net = unitPriceOf(p);
              const pctOff = p.original_price_idr && p.original_price_idr > net ? Math.round(((p.original_price_idr - net) / p.original_price_idr) * 100) : 0;
              const stockPct = Math.min(100, Math.max(12, Math.round((p.sold_count / Math.max(1, p.sold_count + p.stock)) * 100)));
              return `
              <article class="sa-flash-card">
                <div class="sa-flash-thumb" data-sa-detail="${p.id}">
                  <span style="font-size:40px;">${p.icon}</span>
                  ${pctOff > 0 ? `<span class="sa-disc-tag">-${pctOff}%</span>` : ""}
                  ${p.badge_tag ? `<span class="sa-mini-tag">${esc(p.badge_tag)}</span>` : ""}
                </div>
                <div class="sa-flash-body">
                  <div class="sa-prod-title" data-sa-detail="${p.id}">${esc(p.name)}</div>
                  <div class="sa-price">${rp(net)}</div>
                  ${p.original_price_idr ? `<div class="sa-orig-price">${rp(p.original_price_idr)}</div>` : ""}
                  <div class="sa-stock-bar"><i style="width:${stockPct}%"></i><span>${p.stock > 0 ? `Tersisa ${p.stock}` : "Habis"}</span></div>
                  <button class="btn btn-sm sa-btn-buy mt-12" style="width:100%;" data-sa-add-cart="${p.id}" ${p.stock <= 0 ? "disabled" : ""}>+ Keranjang</button>
                </div>
              </article>`;
            })
            .join("")}
        </div>
      </div>`
          : ""
      }

      <!-- Category Icons & Segment Switcher -->
      <div class="card mb-16" id="saCatSection">
        <div class="sa-cat-strip">
          ${UNIT_CATS.map(
            ([code, em, lbl]) => `
            <button class="sa-cat-chip ${st.unit === code ? "active" : ""}" data-sa-unit="${code}">
              <span>${em}</span><strong>${lbl}</strong>
            </button>`
          ).join("")}
        </div>
        <div class="sa-toolbar-row">
          <div class="chip-tabs">
            ${
              isPublic
                ? `<span class="pill-badge pill-humhub">Harga Publik Resmi</span>`
                : `<button class="chip-tab humhub ${st.segment === "P" ? "active" : ""}" data-sa-seg="P">Harga Publik</button>
                   <button class="chip-tab humhub ${st.segment === "N" ? "active" : ""}" data-sa-seg="N">NGO (−10%)</button>
                   <button class="chip-tab humhub ${st.segment === "I" ? "active" : ""}" data-sa-seg="I">Mitra Pelaksana (−15%)</button>`
            }
          </div>
          <div class="flex-wrap">
            <select class="select" id="saVendorFilter" style="height:34px;">
              <option value="Semua">Semua Toko / Vendor (${saData.vendors.length})</option>
              ${saData.vendors.map((v) => `<option value="${v.id}" ${String(st.vendorId) === String(v.id) ? "selected" : ""}>${esc(v.store_name)} (${esc(v.city)})</option>`).join("")}
            </select>
            <select class="select" id="saSortSel" style="height:34px;">
              <option value="terlaris" ${st.sort === "terlaris" ? "selected" : ""}>Urutkan: Terlaris</option>
              <option value="murah" ${st.sort === "murah" ? "selected" : ""}>Urutkan: Termurah</option>
              <option value="rating" ${st.sort === "rating" ? "selected" : ""}>Urutkan: Rating Tertinggi</option>
              <option value="flash" ${st.sort === "flash" ? "selected" : ""}>Urutkan: Flash Deal</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Verified Vendor Strip -->
      <div class="card mb-16">
        <div class="card-head">
          <h3>🏪 Toko Resmi Supplier &amp; Vendor Terverifikasi</h3>
          ${canSell ? `<button class="link-btn" data-jump="vendor_portal">Punya Barang/Kit? Buka Toko Sekarang →</button>` : `<small style="color:var(--muted);">Klik toko untuk filter produk</small>`}
        </div>
        <div class="sa-vendor-strip">
          ${saData.vendors
            .map(
              (v) => `
            <button class="sa-vendor-card ${String(st.vendorId) === String(v.id) ? "active" : ""}" data-sa-vendor="${v.id}">
              <span class="sa-v-logo">${v.logo_emoji}</span>
              <div style="text-align:left;min-width:0;">
                <div class="sa-v-name">${esc(v.store_name)} ${v.is_official ? `<span class="sa-official">✓</span>` : ""}</div>
                <div style="font-size:11px;color:var(--muted);">📍 ${esc(v.city)} • ★ ${v.rating.toFixed(1)} • ${v.products_count} produk</div>
              </div>
            </button>`
            )
            .join("")}
          ${st.vendorId !== "Semua" ? `<button class="btn btn-sm" data-sa-vendor="Semua">Reset Toko</button>` : ""}
        </div>
      </div>

      <!-- Product Catalog Grid -->
      <div class="flex-between mb-16">
        <h3 style="font-size:16px;font-weight:800;">Semua Barang, Kit &amp; Layanan (${list.length}) <small style="font-weight:600;color:var(--muted);">• Harga ${segLabel}</small></h3>
        ${canSell ? `<button class="btn btn-sm btn-humhub" data-jump="vendor_portal">+ Jual Barang / Kit Baru</button>` : ""}
      </div>
      ${
        list.length
          ? `<div class="sa-prod-grid">
          ${list
            .map((p) => {
              const net = unitPriceOf(p);
              const pctOff = p.original_price_idr && p.original_price_idr > net ? Math.round(((p.original_price_idr - net) / p.original_price_idr) * 100) : 0;
              return `
              <article class="sa-prod-card card-hover">
                <div class="sa-prod-thumb" data-sa-detail="${p.id}">
                  <span style="font-size:48px;">${p.icon}</span>
                  ${p.badge_tag ? `<span class="sa-prod-badge">${esc(p.badge_tag)}</span>` : ""}
                  ${pctOff > 0 ? `<span class="sa-disc-tag">-${pctOff}%</span>` : ""}
                  <span class="sa-unit-pill">${esc(p.unit_code)}</span>
                </div>
                <div class="sa-prod-body">
                  <div class="sa-prod-vendor">
                    ${p.vendor_official ? `<span class="sa-official-badge">OFFICIAL</span>` : `<span class="sa-ver-badge">✓ Mitra</span>`}
                    <span>${esc(p.vendor_name)}</span>
                  </div>
                  <h4 class="sa-prod-title" data-sa-detail="${p.id}">${esc(p.name)}</h4>
                  <div class="sa-price-row">
                    <strong class="sa-price">${rp(net)}</strong>
                    <small style="color:var(--muted);">/ ${esc(p.per_unit)}</small>
                  </div>
                  ${p.original_price_idr ? `<div class="sa-orig-price">${rp(p.original_price_idr)}</div>` : `<div style="height:15px;"></div>`}
                  <div class="sa-meta-row">
                    <span>⭐ <strong>${p.rating.toFixed(1)}</strong></span>
                    <span>•</span>
                    <span>${p.sold_count} terjual</span>
                    <span>•</span>
                    <span>📍 ${esc(p.vendor_city)}</span>
                  </div>
                  <div class="sa-ship-hint">🚚 GoSend / Lalamove • Stok: <strong>${p.stock}</strong></div>
                  <div class="sa-prod-actions">
                    <button class="btn btn-sm" style="flex:0 0 auto;" data-sa-detail="${p.id}">Detail</button>
                    <button class="btn btn-sm sa-btn-buy" style="flex:1;" data-sa-add-cart="${p.id}" ${p.stock <= 0 ? "disabled" : ""}>${p.stock > 0 ? "+ Keranjang" : "Habis"}</button>
                  </div>
                </div>
              </article>`;
            })
            .join("")}
        </div>`
          : `<div class="empty-state"><strong>Produk tidak ditemukan.</strong>Ubah kata kunci pencarian atau filter kategori/vendor.</div>`
      }
    `;
  }

  /* ===================== 2. CART, CHECKOUT & ORDERS ===================== */
  function viewCartOrders() {
    const cart = saData.cart || [];
    const orders = saData.orders || [];
    const selected = cart.filter((x) => x.selected);
    const subtotal = selected.reduce((s, x) => s + unitPriceOf(x.product) * x.qty, 0);
    const totalWeight = selected.reduce((s, x) => s + (x.product.weight_kg || 0) * x.qty, 0);
    const shipEst = estimateLocal(st.checkoutFleet, st.checkoutOrigin, st.checkoutDest, st.checkoutPrio);
    const promo = promoCalc(subtotal, shipEst.price, st.promoCode);
    const finalShip = Math.max(0, shipEst.price - promo.shipDisc);
    const grandTotal = Math.max(0, subtotal - promo.disc + finalShip);

    return `
      <div class="page-head">
        <div>
          <h1>Keranjang Belanja, Checkout &amp; Pesanan Saya</h1>
          <p>Pengadaan multi-vendor satu pintu dengan perhitungan diskon organisasi, voucher promo &amp; kurir instan <strong>GoSend / Lalamove</strong>.</p>
        </div>
        <div class="chip-tabs">
          <button class="chip-tab humhub ${st.cartTab === "cart" ? "active" : ""}" data-sa-ctab="cart">🛒 Keranjang (${cart.length})</button>
          <button class="chip-tab humhub ${st.cartTab === "orders" ? "active" : ""}" data-sa-ctab="orders">📋 Pesanan Saya (${orders.length})</button>
        </div>
      </div>

      ${
        st.cartTab === "orders"
          ? `<div class="stack" style="gap:14px;">
          ${
            orders.length
              ? orders
                  .map(
                    (o) => `
              <div class="card">
                <div class="flex-between" style="flex-wrap:wrap;gap:8px;padding-bottom:10px;border-bottom:1px solid var(--line);">
                  <div>
                    <strong style="font-size:15px;">${esc(o.order_code)}</strong>
                    <small style="color:var(--muted);margin-left:8px;">${esc(o.created_at)}</small>
                  </div>
                  <div class="flex-wrap">
                    <span class="pill-badge ${o.status === "Selesai" ? "pill-success" : o.status === "Dibatalkan" ? "pill-danger" : "pill-warning"}">${esc(o.status)}</span>
                    <span class="pill-badge pill-humhub">🚚 ${esc(o.courier_fleet)}</span>
                  </div>
                </div>
                <div class="stack mt-12" style="gap:8px;">
                  ${(o.items || [])
                    .map(
                      (it) => `
                    <div class="flex-between" style="padding:8px 10px;background:var(--surface-2);border-radius:9px;">
                      <div style="display:flex;align-items:center;gap:10px;">
                        <span style="font-size:24px;">${it.icon}</span>
                        <div>
                          <strong style="font-size:13px;">${esc(it.product_name)}</strong>
                          <div style="font-size:11.5px;color:var(--muted);">${esc(it.vendor_name)} • ${it.qty} × ${rp(it.unit_price_idr)} • Status Toko: <strong>${esc(it.seller_status)}</strong></div>
                        </div>
                      </div>
                      <strong>${rp(it.line_total_idr)}</strong>
                    </div>`
                    )
                    .join("")}
                </div>
                <div class="flex-between mt-12" style="flex-wrap:wrap;gap:10px;padding-top:10px;border-top:1px solid var(--line);">
                  <div style="font-size:12px;color:var(--muted);">
                    Rute: <strong>${esc(o.origin_hub)} → ${esc(o.destination_hub)}</strong> (${o.distance_km} km) • Kurir: <strong>${esc(o.driver_name || "-")}</strong> (${esc(o.driver_plate || "-")}) • Pembayaran: <strong>${esc(o.payment_method)}</strong>
                  </div>
                  <div class="flex-wrap">
                    <strong style="font-size:16px;color:var(--humhub);">Total: ${rp(o.total_idr)}</strong>
                    <button class="btn btn-sm" data-jump="logistics">Lacak Kurir</button>
                    ${o.status !== "Selesai" && o.status !== "Dibatalkan" ? `<button class="btn btn-sm btn-humhub" data-sa-order-done="${o.id}">✓ Pesanan Diterima</button>` : ""}
                  </div>
                </div>
              </div>`
                  )
                  .join("")
              : `<div class="empty-state"><strong>Belum ada pesanan.</strong>Mulai belanja kebutuhan kit darurat di katalog HumHub.</div>`
          }
        </div>`
          : `<div class="grid grid-2-1">
          <div class="stack" style="gap:12px;">
            ${
              cart.length
                ? cart
                    .map((ci) => {
                      const p = ci.product;
                      const unit = unitPriceOf(p);
                      return `
                  <div class="card sa-cart-row">
                    <input type="checkbox" ${ci.selected ? "checked" : ""} data-sa-cart-sel="${ci.id}" style="width:18px;height:18px;accent-color:#00AA5B;cursor:pointer;" />
                    <div class="sa-cart-icon">${p.icon}</div>
                    <div style="flex:1;min-width:0;">
                      <div style="font-size:11.5px;color:var(--muted);">🏪 ${esc(p.vendor_name)} • 📍 ${esc(p.vendor_city)}</div>
                      <strong style="font-size:14px;">${esc(p.name)}</strong>
                      <div style="font-size:12px;color:var(--humhub);font-weight:800;margin-top:3px;">${rp(unit)} <small style="color:var(--muted);font-weight:500;">/ ${esc(p.per_unit)} • ${p.weight_kg} kg</small></div>
                    </div>
                    <div class="sa-qty-box">
                      <button data-sa-qty="${ci.id}|${ci.qty - 1}" ${ci.qty <= 1 ? "disabled" : ""}>−</button>
                      <span>${ci.qty}</span>
                      <button data-sa-qty="${ci.id}|${ci.qty + 1}">+</button>
                    </div>
                    <div style="min-width:110px;text-align:right;">
                      <strong>${rp(unit * ci.qty)}</strong>
                      <div><button class="link-btn" style="color:var(--danger);font-size:11.5px;" data-sa-cart-del="${ci.id}">Hapus</button></div>
                    </div>
                  </div>`;
                    })
                    .join("")
                : `<div class="empty-state"><strong>Keranjang Anda masih kosong.</strong><div class="mt-12"><button class="btn btn-humhub" data-jump="market_home">Mulai Belanja Kit →</button></div></div>`
            }
          </div>

          <div class="card" style="height:fit-content;">
            <div class="card-head"><h3>Ringkasan Checkout</h3><span class="pill-badge pill-humhub">Total ${totalWeight} kg</span></div>
            <div class="stack" style="gap:10px;">
              <div class="form-field">
                <label>Tipe Harga Organisasi</label>
                ${
                  saData.userRole === "public"
                    ? `<input class="input" value="Harga Publik Resmi" disabled />`
                    : `<select class="select" id="saCoSeg">
                         <option value="P" ${st.segment === "P" ? "selected" : ""}>Harga Publik</option>
                         <option value="N" ${st.segment === "N" ? "selected" : ""}>NGO Intermediate (−10%)</option>
                         <option value="I" ${st.segment === "I" ? "selected" : ""}>Mitra Pelaksana (−15%)</option>
                       </select>`
                }
              </div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-field">
                  <label>Hub Pengirim</label>
                  <select class="select" id="saCoOrigin">
                    ${saData.hubs.map((h) => `<option ${st.checkoutOrigin === h.name ? "selected" : ""}>${esc(h.name)}</option>`).join("")}
                  </select>
                </div>
                <div class="form-field">
                  <label>Hub Tujuan</label>
                  <select class="select" id="saCoDest">
                    ${saData.hubs.map((h) => `<option ${st.checkoutDest === h.name ? "selected" : ""}>${esc(h.name)}</option>`).join("")}
                  </select>
                </div>
              </div>
              <div class="form-field">
                <label>Alamat Posko / Penerima</label>
                <input class="input" id="saCoAddr" value="${esc(st.checkoutAddr)}" />
              </div>
              <div class="form-field">
                <label>Armada Pengiriman (Gojek / Lalamove)</label>
                <select class="select" id="saCoFleet">
                  ${saData.fleets.map((f) => `<option value="${f.code}" ${st.checkoutFleet === f.code ? "selected" : ""}>${f.icon} ${f.label} (maks ${f.maxKg} kg)</option>`).join("")}
                </select>
              </div>
              <div class="grid grid-2" style="gap:8px;">
                <div class="form-field">
                  <label>Prioritas</label>
                  <select class="select" id="saCoPrio">
                    <option ${st.checkoutPrio === "Reguler" ? "selected" : ""}>Reguler</option>
                    <option ${st.checkoutPrio === "Kilat Siaga" ? "selected" : ""}>Kilat Siaga</option>
                    <option ${st.checkoutPrio === "Darurat ER" ? "selected" : ""}>Darurat ER</option>
                  </select>
                </div>
                <div class="form-field">
                  <label>Metode Pembayaran</label>
                  <select class="select" id="saCoPay">
                    <option ${st.checkoutPay === "Dana Darurat ER" ? "selected" : ""}>Dana Darurat ER</option>
                    <option ${st.checkoutPay === "PO Organisasi" ? "selected" : ""}>PO Organisasi</option>
                    <option ${st.checkoutPay === "Transfer Bank VA" ? "selected" : ""}>Transfer Bank VA</option>
                    <option ${st.checkoutPay === "E-Wallet / QRIS" ? "selected" : ""}>E-Wallet / QRIS</option>
                    <option ${st.checkoutPay === "Bayar di Posko" ? "selected" : ""}>Bayar di Posko</option>
                  </select>
                </div>
              </div>
              <div class="form-field">
                <label>Kode Voucher Promo</label>
                <input class="input" id="saCoPromo" value="${esc(st.promoCode)}" placeholder="Contoh: ONGKIRGRATIS" />
                <div class="flex-wrap" style="gap:5px;margin-top:4px;">
                  ${saData.vouchers.map((v) => `<button type="button" class="pill-badge pill-neutral" style="border:0;cursor:pointer;" data-sa-set-promo="${esc(v.code)}">${esc(v.code)}</button>`).join("")}
                </div>
              </div>

              <div class="sa-summary-box">
                <div class="flex-between"><span>Subtotal (${selected.length} item)</span><strong>${rp(subtotal)}</strong></div>
                <div class="flex-between"><span>Ongkir ${esc(shipEst.fleet.label)} (${shipEst.dist} km)</span><strong>${rp(shipEst.price)}</strong></div>
                ${promo.disc > 0 ? `<div class="flex-between" style="color:var(--success);"><span>Diskon Voucher (${esc(promo.code)})</span><strong>−${rp(promo.disc)}</strong></div>` : ""}
                ${promo.shipDisc > 0 ? `<div class="flex-between" style="color:var(--success);"><span>Subsidi Ongkir (${esc(promo.code)})</span><strong>−${rp(promo.shipDisc)}</strong></div>` : ""}
                <div class="flex-between" style="border-top:1px solid var(--line);padding-top:8px;font-size:15px;"><strong>Total Bayar</strong><strong style="color:var(--humhub);">${rp(grandTotal)}</strong></div>
              </div>

              <button class="btn sa-btn-buy" style="width:100%;height:42px;font-size:14px;" id="saCheckoutBtn" ${selected.length === 0 ? "disabled" : ""}>Checkout &amp; Panggil Kurir →</button>
            </div>
          </div>
        </div>`
      }
    `;
  }

  /* ===================== 3. GOJEK × LALAMOVE LOGISTICS ===================== */
  function viewLogistics() {
    const est = estimateLocal(st.logFleet, st.logPickupHub, st.logDropoffHub, st.logPrio);
    return `
      <div class="page-head">
        <div>
          <h1>Kirim Cepat &amp; Lacak Armada (GoSend × Lalamove)</h1>
          <p>Pesan kurir motor instan hingga truk konvoi darurat antar 14 hub &amp; posko lengkap dengan estimasi ongkir real-time dan live tracking.</p>
        </div>
        <span class="pill-badge pill-humhub">${saData.shipments.filter((s) => s.status !== "Selesai").length} Pengiriman Aktif</span>
      </div>

      <div class="grid grid-1-2">
        <!-- Left: Booking Panel -->
        <div class="card" style="height:fit-content;">
          <div class="card-head"><h3>🛵 Pesan Armada Instan / Kargo</h3><span class="pill-badge pill-warning">${esc(st.logPrio)}</span></div>
          <div class="stack" style="gap:10px;">
            <div class="form-field">
              <label>📍 Titik Jemput (Pickup Hub)</label>
              <select class="select" id="saLogPickHub">${saData.hubs.map((h) => `<option ${st.logPickupHub === h.name ? "selected" : ""}>${esc(h.name)}</option>`).join("")}</select>
              <input class="input" id="saLogPickAddr" value="${esc(st.logPickupAddr)}" placeholder="Alamat gudang / vendor..." />
            </div>
            <div class="form-field">
              <label>🏁 Titik Antar (Posko / Tujuan)</label>
              <select class="select" id="saLogDropHub">${saData.hubs.map((h) => `<option ${st.logDropoffHub === h.name ? "selected" : ""}>${esc(h.name)}</option>`).join("")}</select>
              <input class="input" id="saLogDropAddr" value="${esc(st.logDropoffAddr)}" placeholder="Alamat posko penerima..." />
            </div>
            <div class="grid grid-2" style="gap:8px;">
              <div class="form-field"><label>Muatan / Barang</label><input class="input" id="saLogCargo" value="${esc(st.logCargo)}" /></div>
              <div class="form-field"><label>Berat (kg)</label><input class="input" type="number" min="1" id="saLogWeight" value="${st.logWeight}" /></div>
            </div>
            <div class="form-field">
              <label>Prioritas Layanan</label>
              <div class="chip-tabs">
                ${["Reguler", "Kilat Siaga", "Darurat ER"].map((pr) => `<button class="chip-tab humhub ${st.logPrio === pr ? "active" : ""}" data-sa-lprio="${esc(pr)}">${esc(pr)}</button>`).join("")}
              </div>
            </div>

            <div>
              <label style="font-size:12.5px;font-weight:700;display:block;margin-bottom:6px;">Pilih Armada (Gojek / Lalamove)</label>
              <div class="stack" style="gap:7px;">
                ${saData.fleets
                  .map((f) => {
                    const fe = estimateLocal(f.code, st.logPickupHub, st.logDropoffHub, st.logPrio);
                    return `
                  <button type="button" class="sa-fleet-card ${st.logFleet === f.code ? "active" : ""}" data-sa-fleet="${f.code}">
                    <span style="font-size:26px;">${f.icon}</span>
                    <div style="flex:1;text-align:left;">
                      <strong>${esc(f.label)}</strong> <small style="color:var(--muted);">• maks ${f.maxKg.toLocaleString("id-ID")} kg</small>
                      <div style="font-size:11.5px;color:var(--muted);">${esc(f.vehicle)} • ETA ${esc(fe.eta)}</div>
                    </div>
                    <strong style="color:var(--humhub);">${rp(fe.price)}</strong>
                  </button>`;
                  })
                  .join("")}
              </div>
            </div>

            <div class="sa-summary-box">
              <div class="flex-between"><span>Estimasi Jarak</span><strong>${est.dist} km</strong></div>
              <div class="flex-between"><span>Estimasi Waktu (ETA)</span><strong>${esc(est.eta)}</strong></div>
              <div class="flex-between" style="font-size:15px;"><strong>Total Ongkir</strong><strong style="color:#F26722;">${rp(est.price)}</strong></div>
            </div>
            <button class="btn sa-btn-lalamove" style="width:100%;height:42px;font-size:14px;" id="saBookShipBtn">Panggil ${esc(est.fleet.label)} Sekarang →</button>
          </div>
        </div>

        <!-- Right: Live Tracking List -->
        <div class="stack" style="gap:14px;">
          ${saData.shipments
            .map((s) => {
              const curIdx = Math.max(0, SHIP_STEPS.indexOf(s.status));
              return `
            <div class="card sa-track-card">
              <div class="flex-between" style="flex-wrap:wrap;gap:8px;">
                <div>
                  <span class="pill-badge ${s.priority === "Darurat ER" ? "pill-danger" : s.priority === "Kilat Siaga" ? "pill-warning" : "pill-neutral"}">${esc(s.priority)}</span>
                  <strong style="font-size:15px;margin-left:6px;">${esc(s.tracking_code)}</strong>
                  <small style="color:var(--muted);margin-left:6px;">${esc(s.service_type)}</small>
                </div>
                <span class="pill-badge ${s.status === "Selesai" ? "pill-success" : "pill-info"}">${esc(s.status)} • ${esc(s.eta_label)}</span>
              </div>

              <div class="sa-route-box mt-12">
                <div><small>JEMPUT</small><strong>${esc(s.pickup_hub)}</strong><span>${esc(s.pickup_address)}</span></div>
                <div class="sa-route-arrow">➜ ${s.distance_km} km ➜</div>
                <div><small>ANTAR</small><strong>${esc(s.dropoff_hub)}</strong><span>${esc(s.dropoff_address)}</span></div>
              </div>

              <!-- Animated Live Progress Steps -->
              <div class="progress mt-12" style="height:9px;"><div class="progress-bar humhub" style="width:${s.progress_pct}%;"></div></div>
              <div class="sa-track-steps">
                ${SHIP_STEPS.map((lbl, idx) => `<span class="${idx <= curIdx ? "done" : ""}">${idx < curIdx ? "✓ " : ""}${lbl}</span>`).join("")}
              </div>

              <div class="sa-driver-bar mt-12">
                <div style="display:flex;align-items:center;gap:10px;">
                  <span class="sa-driver-ava">👨‍✈️</span>
                  <div>
                    <strong>${esc(s.driver_name)}</strong> <span style="color:#F59E0B;font-weight:700;">★ ${s.driver_rating}</span>
                    <div style="font-size:11.5px;color:var(--muted);">${esc(s.driver_vehicle)} • <strong>${esc(s.driver_plate)}</strong></div>
                    <div style="font-size:11.5px;color:var(--ink-2);">Muatan: ${esc(s.cargo_desc)} • Ongkir: <strong>${rp(s.price_idr)}</strong></div>
                  </div>
                </div>
                ${
                  s.status !== "Selesai"
                    ? `<button class="btn btn-sm btn-humhub" data-sa-advance="${s.id}">Majukan Status →</button>`
                    : `<span class="pill-badge pill-success">✓ Terkirim</span>`
                }
              </div>
            </div>`;
            })
            .join("")}
        </div>
      </div>
    `;
  }

  /* ===================== 4. SUPPLIER & VENDOR SELLER PORTAL ===================== */
  function viewVendorPortal() {
    const myV = saData.myVendor;
    const isAdmin = saData.canManageAllVendors;
    const myProds = isAdmin
      ? saData.products
      : myV
        ? saData.products.filter((p) => Number(p.vendor_id) === Number(myV.id))
        : [];
    const sOrders = saData.sellerOrders || [];
    const totalSold = myProds.reduce((s, p) => s + Number(p.sold_count || 0), 0);
    const totalRev = sOrders.reduce((s, o) => s + Number(o.line_total_idr || 0), 0);

    return `
      <div class="page-head">
        <div>
          <h1>Pusat Supplier &amp; Vendor — Jual Barang &amp; Kit</h1>
          <p>Semua supplier, produsen lokal, distributor, dan lembaga pelatihan dapat mendaftarkan toko dan menjual barang/kit kemanusiaan langsung ke seluruh mitra.</p>
        </div>
        ${myV || isAdmin ? `<button class="btn sa-btn-buy" id="saNewProdBtn">+ Tambah Barang / Kit Dijual</button>` : ""}
      </div>

      ${
        !myV && !isAdmin
          ? `<div class="card mb-16" style="border-top:4px solid #00AA5B;">
          <h3 style="font-size:18px;margin-bottom:6px;">🏪 Buka Toko Supplier / Vendor Anda</h3>
          <p style="font-size:13px;color:var(--muted);margin-bottom:14px;">Daftar sekali dalam 30 detik agar Anda bisa langsung menjual tas siaga, kit higiene, tenda, makanan, jasa logistik, maupun pelatihan.</p>
          <form id="saRegVendorForm" class="form-grid">
            <div class="form-field"><label>Nama Toko / Vendor</label><input class="input" name="store_name" required placeholder="Contoh: CV Mandiri Tangguh Jaya" /></div>
            <div class="form-field"><label>Jenis Usaha</label><select class="select" name="vendor_type"><option>Supplier Kit</option><option>Produsen</option><option>Distributor</option><option>Armada Logistik</option><option>Lembaga Pelatihan</option></select></div>
            <div class="form-field"><label>Kota</label><input class="input" name="city" required value="Bandung" /></div>
            <div class="form-field"><label>Hub Terdekat</label><select class="select" name="hub_code">${saData.hubs.map((h) => `<option value="${esc(h.code)}">${esc(h.name)} (${esc(h.code)})</option>`).join("")}</select></div>
            <div class="form-field"><label>Ikon / Emoji Toko</label><input class="input" name="logo_emoji" value="🏪" /></div>
            <div class="form-field"><label>Deskripsi Singkat</label><input class="input" name="description" placeholder="Barang & kit unggulan yang Anda jual..." /></div>
            <div class="form-field full"><button type="submit" class="btn sa-btn-buy" style="width:fit-content;">Daftarkan Toko &amp; Mulai Jualan →</button></div>
          </form>
        </div>`
          : ""
      }

      <div class="grid grid-4 mb-16">
        <div class="kpi-card" style="--kpi-accent:#00AA5B;">
          <div class="kpi-top"><span>Produk &amp; Kit Aktif</span><span>📦</span></div>
          <div class="kpi-value">${myProds.filter((p) => p.is_active).length}</div>
          <div class="kpi-sub">${isAdmin ? "Semua vendor aktif" : esc(myV?.store_name || "-")}</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#0F5FA6;">
          <div class="kpi-top"><span>Total Unit Terjual</span><span>🛍️</span></div>
          <div class="kpi-value">${totalSold.toLocaleString("id-ID")}</div>
          <div class="kpi-sub">Akumulasi marketplace</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#EE4D2D;">
          <div class="kpi-top"><span>Pesanan Masuk</span><span>📋</span></div>
          <div class="kpi-value">${sOrders.length}</div>
          <div class="kpi-sub">${sOrders.filter((o) => o.seller_status === "Baru").length} perlu diproses</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#D97706;">
          <div class="kpi-top"><span>Nilai Transaksi</span><span>💰</span></div>
          <div class="kpi-value" style="font-size:20px;">${rp(totalRev)}</div>
          <div class="kpi-sub">Total pesanan toko</div>
        </div>
      </div>

      <div class="toolbar">
        <div class="chip-tabs">
          <button class="chip-tab humhub ${st.vendorTab === "products" ? "active" : ""}" data-sa-vtab="products">📦 Produk &amp; Kit (${myProds.length})</button>
          <button class="chip-tab humhub ${st.vendorTab === "orders" ? "active" : ""}" data-sa-vtab="orders">🧾 Pesanan Masuk (${sOrders.length})</button>
          <button class="chip-tab humhub ${st.vendorTab === "profile" ? "active" : ""}" data-sa-vtab="profile">⚙️ Profil Toko</button>
          <button class="chip-tab humhub ${st.vendorTab === "directory" ? "active" : ""}" data-sa-vtab="directory">🏪 Semua Vendor (${saData.vendors.length})</button>
        </div>
      </div>

      ${
        st.vendorTab === "orders"
          ? `<div class="card" style="padding:0;overflow:hidden;"><div class="table-wrap"><table>
          <thead><tr><th>Pesanan</th><th>Produk / Kit</th><th>Vendor</th><th>Qty</th><th>Total</th><th>Tujuan &amp; Kurir</th><th>Status Toko</th><th>Aksi</th></tr></thead>
          <tbody>
            ${
              sOrders.length
                ? sOrders
                    .map(
                      (o) => `<tr>
                <td><strong>${esc(o.order_code)}</strong><div style="font-size:11px;color:var(--muted);">${esc(o.date)}</div></td>
                <td>${o.icon} <strong>${esc(o.product_name)}</strong></td>
                <td>${esc(o.vendor_name)}</td>
                <td>${o.qty}</td>
                <td><strong>${rp(o.line_total_idr)}</strong></td>
                <td>${esc(o.destination_hub)}<div style="font-size:11px;color:var(--muted);">${esc(o.courier_fleet)}</div></td>
                <td><span class="pill-badge ${o.seller_status === "Terkirim" ? "pill-success" : o.seller_status === "Siap Kirim" ? "pill-info" : "pill-warning"}">${esc(o.seller_status)}</span></td>
                <td><div class="flex-wrap">
                  ${o.seller_status === "Baru" ? `<button class="btn btn-sm" data-sa-sstat="${o.id}|Diproses">Proses</button>` : ""}
                  ${o.seller_status === "Baru" || o.seller_status === "Diproses" ? `<button class="btn btn-sm btn-humhub" data-sa-sstat="${o.id}|Siap Kirim">Siap Kirim</button>` : ""}
                  ${o.seller_status === "Siap Kirim" ? `<button class="btn btn-sm sa-btn-lalamove" data-sa-sstat="${o.id}|Terkirim">Serahkan Kurir</button>` : ""}
                </div></td>
              </tr>`
                    )
                    .join("")
                : `<tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px;">Belum ada pesanan masuk.</td></tr>`
            }
          </tbody></table></div></div>`
          : st.vendorTab === "profile"
            ? `<div class="card">
            <h3 style="margin-bottom:12px;">${myV ? `Pengaturan Toko: ${esc(myV.store_name)}` : "Daftarkan Toko / Vendor Anda"}</h3>
            <form id="saRegVendorForm" class="form-grid">
              <div class="form-field"><label>Nama Toko / Vendor</label><input class="input" name="store_name" required value="${esc(myV?.store_name || "")}" placeholder="Contoh: CV Mandiri Tangguh" /></div>
              <div class="form-field"><label>Jenis Usaha</label><select class="select" name="vendor_type">${["Supplier Kit", "Produsen", "Distributor", "Armada Logistik", "Lembaga Pelatihan"].map((t) => `<option ${myV?.vendor_type === t ? "selected" : ""}>${t}</option>`).join("")}</select></div>
              <div class="form-field"><label>Kota</label><input class="input" name="city" required value="${esc(myV?.city || "Jakarta")}" /></div>
              <div class="form-field"><label>Hub Terdekat</label><select class="select" name="hub_code">${saData.hubs.map((h) => `<option value="${esc(h.code)}" ${myV?.hub_code === h.code ? "selected" : ""}>${esc(h.name)} (${esc(h.code)})</option>`).join("")}</select></div>
              <div class="form-field"><label>Ikon Toko (Emoji)</label><input class="input" name="logo_emoji" value="${esc(myV?.logo_emoji || "🏪")}" /></div>
              <div class="form-field"><label>Deskripsi Toko</label><input class="input" name="description" value="${esc(myV?.description || "")}" /></div>
              <div class="form-field full"><button type="submit" class="btn sa-btn-buy" style="width:fit-content;">Simpan Profil Toko</button></div>
            </form>
          </div>`
            : st.vendorTab === "directory"
              ? `<div class="grid grid-3">
              ${saData.vendors
                .map(
                  (v) => `
                <div class="card card-hover" style="display:flex;flex-direction:column;gap:8px;">
                  <div class="flex-between">
                    <span style="font-size:32px;">${v.logo_emoji}</span>
                    <span class="pill-badge ${v.is_official ? "pill-success" : "pill-humhub"}">${v.is_official ? "Official Store" : "Mitra Verified"}</span>
                  </div>
                  <h3>${esc(v.store_name)}</h3>
                  <div style="font-size:12px;color:var(--muted);">${esc(v.vendor_type)} • 📍 ${esc(v.city)} (Hub ${esc(v.hub_code)})</div>
                  <p style="font-size:12.5px;color:var(--ink-2);flex:1;">${esc(v.description || "-")}</p>
                  <div class="flex-between" style="font-size:12px;padding-top:8px;border-top:1px solid var(--line);">
                    <span>★ <strong>${v.rating.toFixed(1)}</strong> • ${v.products_count} produk • ${v.total_sold} terjual</span>
                    <button class="btn btn-sm" data-sa-visit-vendor="${v.id}">Lihat Toko</button>
                  </div>
                </div>`
                )
                .join("")}
            </div>`
              : `<div class="card" style="padding:0;overflow:hidden;"><div class="table-wrap"><table>
              <thead><tr><th>Barang / Kit</th><th>Toko Vendor</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Terjual</th><th>Status</th><th>Aksi</th></tr></thead>
              <tbody>
                ${myProds
                  .map(
                    (p) => `<tr>
                  <td><div style="display:flex;align-items:center;gap:8px;"><span style="font-size:22px;">${p.icon}</span><div><strong>${esc(p.name)}</strong><div style="font-size:11px;color:var(--muted);">${esc(p.code)} • ${p.weight_kg} kg • ${esc(p.per_unit)}</div></div></div></td>
                  <td>${esc(p.vendor_name)}</td>
                  <td><span class="pill-badge pill-humhub">${esc(p.unit_code)}</span></td>
                  <td><strong>${rp(p.price_idr)}</strong>${p.is_flash_deal ? `<div><span class="pill-badge pill-danger" style="font-size:10px;">⚡ Flash</span></div>` : ""}</td>
                  <td><strong>${p.stock}</strong></td>
                  <td>${p.sold_count}</td>
                  <td><span class="pill-badge ${p.is_active ? "pill-success" : "pill-neutral"}">${p.is_active ? "Aktif" : "Nonaktif"}</span></td>
                  <td><div class="flex-wrap">
                    <button class="btn btn-sm" data-sa-edit-prod="${p.id}">Edit</button>
                    <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-sa-del-prod="${p.id}">Hapus</button>
                  </div></td>
                </tr>`
                  )
                  .join("")}
              </tbody></table></div></div>`
      }
    `;
  }

  /* ===================== MODALS ===================== */
  function openProductDetailModal(id) {
    const p = saData.products.find((x) => String(x.id) === String(id));
    if (!p) return;
    const net = unitPriceOf(p);
    core().openModal({
      title: p.name,
      subtitle: `${p.vendor_name} • ${p.vendor_city} • ${p.unit_code}`,
      size: "modal-lg",
      body: `
        <div class="grid grid-1-2" style="gap:16px;">
          <div style="background:linear-gradient(135deg,var(--humhub-soft),var(--surface-2));border-radius:14px;display:grid;place-items:center;min-height:190px;font-size:78px;border:1px solid var(--line);">${p.icon}</div>
          <div class="stack" style="gap:8px;">
            <div class="flex-wrap">
              ${p.vendor_official ? `<span class="sa-official-badge">OFFICIAL STORE</span>` : `<span class="sa-ver-badge">✓ Vendor Terverifikasi</span>`}
              ${p.badge_tag ? `<span class="pill-badge pill-warning">${esc(p.badge_tag)}</span>` : ""}
              <span class="pill-badge pill-neutral">⭐ ${p.rating.toFixed(1)} (${p.reviews_count} ulasan)</span>
            </div>
            <div style="font-size:26px;font-weight:800;color:var(--humhub);">${rp(net)} <small style="font-size:12px;color:var(--muted);font-weight:600;">/ ${esc(p.per_unit)}</small></div>
            ${p.original_price_idr ? `<div class="sa-orig-price" style="font-size:13px;">Harga normal: ${rp(p.original_price_idr)}</div>` : ""}
            <p style="font-size:13px;color:var(--ink-2);line-height:1.6;">${esc(p.description)}</p>
            <div style="font-size:12.5px;color:var(--muted);">
              Stok tersedia: <strong>${p.stock}</strong> • Berat: <strong>${p.weight_kg} kg</strong> • Lead time: <strong>${esc(p.lead_time)}</strong> • Terjual: <strong>${p.sold_count}</strong>
            </div>
            <div class="flex-wrap mt-12">
              <input type="number" min="1" max="${Math.max(1, p.stock)}" value="1" id="saModalQty" class="input" style="width:90px;" />
              <button class="btn sa-btn-buy" id="saModalAddBtn" ${p.stock <= 0 ? "disabled" : ""}>+ Masukkan Keranjang</button>
              <button class="btn btn-humhub" id="saModalBuyNowBtn" ${p.stock <= 0 ? "disabled" : ""}>Beli Langsung</button>
            </div>
          </div>
        </div>

        <div style="margin-top:18px;padding-top:14px;border-top:1px solid var(--line);">
          <h4 style="margin-bottom:10px;">Ulasan Pembeli (${p.reviews.length})</h4>
          <div class="stack mb-16" style="gap:8px;">
            ${p.reviews.length ? p.reviews.map((r) => `<div style="padding:10px;background:var(--surface-2);border-radius:10px;font-size:12.5px;"><strong>${esc(r.reviewer_name)}</strong> <span style="color:#F59E0B;">${"★".repeat(r.rating)}</span> <small style="color:var(--muted);">• ${esc(r.time)}</small><div style="margin-top:3px;">${esc(r.comment)}</div></div>`).join("") : `<p style="font-size:12.5px;color:var(--muted);">Belum ada ulasan untuk produk ini.</p>`}
          </div>
          <form id="saReviewForm" class="form-grid">
            <div class="form-field"><label>Rating</label><select class="select" name="rating"><option value="5">★★★★★ (5)</option><option value="4">★★★★ (4)</option><option value="3">★★★ (3)</option><option value="2">★★ (2)</option><option value="1">★ (1)</option></select></div>
            <div class="form-field"><label>Komentar / Ulasan</label><input class="input" name="comment" required placeholder="Bagikan kualitas kit & kecepatan pengiriman..." /></div>
            <div class="form-field full"><button type="submit" class="btn btn-sm btn-humhub" style="width:fit-content;">Kirim Ulasan</button></div>
          </form>
        </div>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Tutup</button>`
    });

    const addFn = async (goCheckout) => {
      const qty = Math.max(1, Number(document.getElementById("saModalQty")?.value || 1));
      try {
        await core().api("/api/humhub/cart/add", "POST", { product_id: p.id, qty });
        await load();
        core().closeModal();
        core().toast(`${qty}× ${p.name} ditambahkan ke keranjang!`, "success");
        if (goCheckout) core().navigate("cart_orders");
        else core().render();
      } catch (err) {
        core().toast(err.message, "error");
      }
    };
    const b1 = document.getElementById("saModalAddBtn");
    const b2 = document.getElementById("saModalBuyNowBtn");
    if (b1) b1.onclick = () => addFn(false);
    if (b2) b2.onclick = () => addFn(true);

    const rf = document.getElementById("saReviewForm");
    if (rf) {
      rf.onsubmit = async (ev) => {
        ev.preventDefault();
        const fd = new FormData(rf);
        try {
          await core().api(`/api/humhub/products/${p.id}/review`, "POST", { rating: Number(fd.get("rating")), comment: String(fd.get("comment") || "") });
          await load();
          core().toast("Ulasan Anda berhasil disimpan!", "success");
          openProductDetailModal(p.id);
          core().render();
        } catch (err) {
          core().toast(err.message, "error");
        }
      };
    }
  }

  function openProductFormModal(prod = null) {
    const isEdit = Boolean(prod);
    const isAdmin = saData.canManageAllVendors;
    core().openModal({
      title: isEdit ? `Edit Produk: ${prod.name}` : "Tambah Barang / Kit Baru untuk Dijual",
      subtitle: "Tersimpan langsung di database MySQL HumHub Marketplace",
      size: "modal-lg",
      body: `
        <form id="saProdForm" class="form-grid">
          ${!isEdit && isAdmin ? `<div class="form-field full"><label>Pilih Toko Vendor</label><select class="select" name="vendor_id">${saData.vendors.map((v) => `<option value="${v.id}">${esc(v.store_name)} (${esc(v.city)})</option>`).join("")}</select></div>` : ""}
          <div class="form-field full"><label>Nama Barang / Kit / Layanan</label><input class="input" name="name" required value="${esc(prod?.name || "")}" placeholder="Contoh: Kit Selimut & Matras Darurat (Set 10)" /></div>
          <div class="form-field"><label>Kategori Unit</label><select class="select" name="unit_code">${["KES", "GIZ", "WASH", "PDD", "PA", "KON", "LVH", "MEAL"].map((u) => `<option ${prod?.unit_code === u ? "selected" : ""}>${u}</option>`).join("")}</select></div>
          <div class="form-field"><label>Jenis</label><select class="select" name="item_type"><option value="P" ${prod?.item_type === "P" ? "selected" : ""}>Barang / Kit Fisik</option><option value="J" ${prod?.item_type === "J" ? "selected" : ""}>Jasa Lapangan</option><option value="L" ${prod?.item_type === "L" ? "selected" : ""}>Pelatihan</option></select></div>
          <div class="form-field"><label>Harga Jual (Rp)</label><input class="input" type="number" name="price_idr" required min="1000" value="${prod?.price_idr || 250000}" /></div>
          <div class="form-field"><label>Harga Coret / Normal (Opsional)</label><input class="input" type="number" name="original_price_idr" min="0" value="${prod?.original_price_idr || ""}" /></div>
          <div class="form-field"><label>Stok Tersedia</label><input class="input" type="number" name="stock" required min="0" value="${prod?.stock ?? 100}" /></div>
          <div class="form-field"><label>Berat per Unit (kg)</label><input class="input" type="number" name="weight_kg" required min="0" value="${prod?.weight_kg ?? 4}" /></div>
          <div class="form-field"><label>Satuan</label><input class="input" name="per_unit" required value="${esc(prod?.per_unit || "paket")}" /></div>
          <div class="form-field"><label>Lead Time Pengiriman</label><input class="input" name="lead_time" required value="${esc(prod?.lead_time || "1–2 hari")}" /></div>
          <div class="form-field"><label>Ikon Emoji</label><input class="input" name="icon" value="${esc(prod?.icon || "📦")}" /></div>
          <div class="form-field"><label>Badge Label</label><input class="input" name="badge_tag" value="${esc(prod?.badge_tag || "Siap Kirim")}" /></div>
          <div class="form-field full"><label>Deskripsi Lengkap</label><textarea class="textarea" name="description" required>${esc(prod?.description || "")}</textarea></div>
          <div class="form-field full" style="flex-direction:row;gap:18px;align-items:center;">
            <label style="display:flex;gap:6px;align-items:center;cursor:pointer;"><input type="checkbox" name="is_flash_deal" ${prod?.is_flash_deal ? "checked" : ""} /> ⚡ Masukkan ke Flash Deal</label>
            ${isEdit ? `<label style="display:flex;gap:6px;align-items:center;cursor:pointer;"><input type="checkbox" name="is_active" ${prod?.is_active !== false ? "checked" : ""} /> Aktif Dijual</label>` : ""}
          </div>
        </form>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn sa-btn-buy" id="saSaveProdBtn">${isEdit ? "Simpan Perubahan" : "Terbitkan Produk"}</button>`
    });

    document.getElementById("saSaveProdBtn").onclick = async () => {
      const form = document.getElementById("saProdForm");
      const fd = new FormData(form);
      const payload = {
        vendor_id: fd.get("vendor_id") ? Number(fd.get("vendor_id")) : undefined,
        name: String(fd.get("name") || "").trim(),
        unit_code: String(fd.get("unit_code")),
        item_type: String(fd.get("item_type")),
        price_idr: Number(fd.get("price_idr")),
        original_price_idr: fd.get("original_price_idr") ? Number(fd.get("original_price_idr")) : 0,
        stock: Number(fd.get("stock")),
        weight_kg: Number(fd.get("weight_kg")),
        per_unit: String(fd.get("per_unit") || "unit"),
        lead_time: String(fd.get("lead_time") || "1–2 hari"),
        icon: String(fd.get("icon") || "📦"),
        badge_tag: String(fd.get("badge_tag") || ""),
        description: String(fd.get("description") || "").trim(),
        is_flash_deal: form.querySelector("[name='is_flash_deal']")?.checked || false,
        is_active: isEdit ? (form.querySelector("[name='is_active']")?.checked ?? true) : true
      };
      try {
        await core().api(isEdit ? `/api/humhub/vendor/products/${prod.id}` : "/api/humhub/vendor/products", "POST", payload);
        await load();
        core().closeModal();
        core().toast(isEdit ? "Produk diperbarui!" : "Produk/kit baru tayang di HumHub Marketplace!", "success");
        core().render();
      } catch (err) {
        core().toast(err.message, "error");
      }
    };
  }

  /* ===================== EVENT DELEGATION ===================== */
  document.addEventListener("click", (e) => {
    const c = core();
    if (!c || window.APP_SITE !== "humhub") return;

    if (e.target.closest("[data-sa-scroll-cat]")) {
      document.getElementById("saCatSection")?.scrollIntoView({ behavior: "smooth" });
      return;
    }
    if (e.target.closest("#saClearSearch")) { st.q = ""; c.render(); return; }

    const uBtn = e.target.closest("[data-sa-unit]");
    if (uBtn) { st.unit = uBtn.dataset.saUnit; c.render(); return; }

    const segBtn = e.target.closest("[data-sa-seg]");
    if (segBtn) { st.segment = segBtn.dataset.saSeg; c.render(); return; }

    const vBtn = e.target.closest("[data-sa-vendor]");
    if (vBtn) { st.vendorId = vBtn.dataset.saVendor; c.render(); return; }

    const vvBtn = e.target.closest("[data-sa-visit-vendor]");
    if (vvBtn) { st.vendorId = vvBtn.dataset.saVisitVendor; c.navigate("market_home"); return; }

    const ctab = e.target.closest("[data-sa-ctab]");
    if (ctab) { st.cartTab = ctab.dataset.saCtab; c.render(); return; }

    const vtab = e.target.closest("[data-sa-vtab]");
    if (vtab) { st.vendorTab = vtab.dataset.saVtab; c.render(); return; }

    const pVoucher = e.target.closest("[data-sa-apply-voucher]");
    if (pVoucher) {
      st.promoCode = pVoucher.dataset.saApplyVoucher;
      c.toast(`Voucher ${st.promoCode} dipasang untuk checkout!`, "success");
      return;
    }
    const setPromo = e.target.closest("[data-sa-set-promo]");
    if (setPromo) { st.promoCode = setPromo.dataset.saSetPromo; c.render(); return; }

    const det = e.target.closest("[data-sa-detail]");
    if (det) { openProductDetailModal(det.dataset.saDetail); return; }

    const addCart = e.target.closest("[data-sa-add-cart]");
    if (addCart) {
      c.api("/api/humhub/cart/add", "POST", { product_id: Number(addCart.dataset.saAddCart), qty: 1 })
        .then(async () => { await load(); c.toast("Ditambahkan ke keranjang!", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const qtyBtn = e.target.closest("[data-sa-qty]");
    if (qtyBtn) {
      const [id, qty] = qtyBtn.dataset.saQty.split("|");
      c.api(`/api/humhub/cart/${id}/update`, "POST", { qty: Number(qty) })
        .then(async () => { await load(); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const delCart = e.target.closest("[data-sa-cart-del]");
    if (delCart) {
      c.api(`/api/humhub/cart/${delCart.dataset.saCartDel}`, "DELETE")
        .then(async () => { await load(); c.toast("Item dihapus dari keranjang."); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    if (e.target.closest("#saCheckoutBtn")) {
      c.api("/api/humhub/checkout", "POST", {
        segment: st.segment,
        promo_code: st.promoCode || null,
        payment_method: st.checkoutPay,
        origin_hub: st.checkoutOrigin,
        destination_hub: st.checkoutDest,
        destination_address: st.checkoutAddr,
        fleet_code: st.checkoutFleet,
        priority: st.checkoutPrio,
        notes: st.checkoutNotes
      })
        .then(async (res) => {
          await load();
          await c.refreshBootstrap();
          st.cartTab = "orders";
          c.toast(`Pesanan ${res.order_code} berhasil! Kurir ${res.tracking_code} sedang menuju gudang.`, "success");
          c.render();
        })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const ordDone = e.target.closest("[data-sa-order-done]");
    if (ordDone) {
      c.api(`/api/humhub/orders/${ordDone.dataset.saOrderDone}/status`, "POST", { status: "Selesai" })
        .then(async () => { await load(); c.toast("Pesanan ditandai selesai. Terima kasih!", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const fleetBtn = e.target.closest("[data-sa-fleet]");
    if (fleetBtn) { st.logFleet = fleetBtn.dataset.saFleet; c.render(); return; }

    const lprioBtn = e.target.closest("[data-sa-lprio]");
    if (lprioBtn) { st.logPrio = lprioBtn.dataset.saLprio; c.render(); return; }

    if (e.target.closest("#saBookShipBtn")) {
      c.api("/api/humhub/shipments", "POST", {
        fleet_code: st.logFleet,
        pickup_hub: st.logPickupHub,
        pickup_address: st.logPickupAddr,
        dropoff_hub: st.logDropoffHub,
        dropoff_address: st.logDropoffAddr,
        cargo_desc: st.logCargo,
        weight_kg: Number(st.logWeight),
        priority: st.logPrio
      })
        .then(async (res) => { await load(); c.toast(`Armada dipesan! Kode tracking: ${res.tracking_code}`, "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const advBtn = e.target.closest("[data-sa-advance]");
    if (advBtn) {
      c.api(`/api/humhub/shipments/${advBtn.dataset.saAdvance}/advance`, "POST")
        .then(async (res) => { await load(); c.toast(`Status kurir: ${res.status} (${res.progress_pct}%)`, "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    if (e.target.closest("#saNewProdBtn")) { openProductFormModal(null); return; }

    const editProd = e.target.closest("[data-sa-edit-prod]");
    if (editProd) {
      const p = saData.products.find((x) => String(x.id) === String(editProd.dataset.saEditProd));
      if (p) openProductFormModal(p);
      return;
    }

    const delProd = e.target.closest("[data-sa-del-prod]");
    if (delProd) {
      c.api(`/api/humhub/vendor/products/${delProd.dataset.saDelProd}`, "DELETE")
        .then(async () => { await load(); c.toast("Produk berhasil dihapus.", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const sstat = e.target.closest("[data-sa-sstat]");
    if (sstat) {
      const [id, seller_status] = sstat.dataset.saSstat.split("|");
      c.api(`/api/humhub/vendor/order-items/${id}/status`, "POST", { seller_status })
        .then(async () => { await load(); c.toast(`Status pesanan diperbarui ke "${seller_status}".`, "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }
  });

  document.addEventListener("submit", (e) => {
    const c = core();
    if (!c || e.target.id !== "saRegVendorForm") return;
    e.preventDefault();
    const fd = new FormData(e.target);
    c.api("/api/humhub/vendor/register", "POST", Object.fromEntries(fd.entries()))
      .then(async () => { await load(); st.vendorTab = "products"; c.toast("Profil toko supplier/vendor tersimpan!", "success"); c.render(); })
      .catch((err) => c.toast(err.message, "error"));
  });

  document.addEventListener("change", (e) => {
    const c = core();
    if (!c || window.APP_SITE !== "humhub") return;
    if (e.target.id === "saVendorFilter") { st.vendorId = e.target.value; c.render(); }
    else if (e.target.id === "saSortSel") { st.sort = e.target.value; c.render(); }
    else if (e.target.dataset.saCartSel) {
      c.api(`/api/humhub/cart/${e.target.dataset.saCartSel}/update`, "POST", { selected: e.target.checked })
        .then(async () => { await load(); c.render(); });
    }
    else if (e.target.id === "saCoSeg") { st.segment = e.target.value; c.render(); }
    else if (e.target.id === "saCoOrigin") { st.checkoutOrigin = e.target.value; c.render(); }
    else if (e.target.id === "saCoDest") { st.checkoutDest = e.target.value; c.render(); }
    else if (e.target.id === "saCoFleet") { st.checkoutFleet = e.target.value; c.render(); }
    else if (e.target.id === "saCoPrio") { st.checkoutPrio = e.target.value; c.render(); }
    else if (e.target.id === "saCoPay") { st.checkoutPay = e.target.value; }
    else if (e.target.id === "saLogPickHub") { st.logPickupHub = e.target.value; c.render(); }
    else if (e.target.id === "saLogDropHub") { st.logDropoffHub = e.target.value; c.render(); }
  });

  document.addEventListener("input", (e) => {
    if (window.APP_SITE !== "humhub") return;
    if (e.target.id === "saSearchInput") {
      st.q = e.target.value;
      const pos = e.target.selectionStart;
      core().render();
      const el = document.getElementById("saSearchInput");
      if (el) { el.focus(); el.setSelectionRange(pos, pos); }
    } else if (e.target.id === "saCoAddr") { st.checkoutAddr = e.target.value; }
    else if (e.target.id === "saCoPromo") { st.promoCode = e.target.value; }
    else if (e.target.id === "saLogPickAddr") { st.logPickupAddr = e.target.value; }
    else if (e.target.id === "saLogDropAddr") { st.logDropoffAddr = e.target.value; }
    else if (e.target.id === "saLogCargo") { st.logCargo = e.target.value; }
    else if (e.target.id === "saLogWeight") { st.logWeight = Number(e.target.value || 1); }
  });

  window.HUMHUB_SA = { load, renderPage, getStats, getData: () => saData };
})();
