/* ==========================================================================
   Unified Admin CRUD Center (PRESTASI & HumHub)
   Full Create, Read, Update, Delete backed by Laravel + MySQL
   ========================================================================== */

(function () {
  "use strict";

  let usersCache = [];
  let gamesCache = [];
  let activeTab = null;
  let loadedOnce = false;
  let loading = false;

  const core = () => window.SPARK_CORE;
  const esc = (s) => core().esc(s);
  const rp = (n) => "Rp " + Math.round(Number(n || 0)).toLocaleString("id-ID");

  async function ensureData() {
    if (loading) return;
    loading = true;
    const site = window.APP_SITE;
    try {
      const uRes = await core().api("/api/admin/users");
      usersCache = uRes.users || [];
    } catch {
      usersCache = [];
    }
    if (site === "prestasi") {
      try {
        const gRes = await core().api("/api/prestasi/games");
        gamesCache = gRes.sessions || [];
      } catch {
        gamesCache = [];
      }
    }
    loadedOnce = true;
    loading = false;
  }

  function confirmDelete(label) {
    return window.confirm(`Yakin ingin menghapus "${label}" secara permanen dari MySQL?`);
  }

  async function afterChange(msg) {
    await ensureData();
    await core().refreshBootstrap();
    if (window.SPARK_EXT?.load) await window.SPARK_EXT.load();
    if (window.PRESTASI_GAME?.load) await window.PRESTASI_GAME.load();
    if (window.HUMHUB_SA?.load) await window.HUMHUB_SA.load();
    core().closeModal();
    core().toast(msg, "success");
    core().render();
  }

  /* ==================== RENDER PRESTASI ADMIN CRUD ==================== */
  function renderPrestasi(data) {
    if (!activeTab) activeTab = "courses";
    if (!loadedOnce && !loading) ensureData().then(() => { if (document.getElementById("adminCrudMount")) core().render(); });

    const tabs = [
      ["courses", `Kursus (${data.prestasi.courses.length})`],
      ["webinars", `Webinar (${data.prestasi.webinars.length})`],
      ["resources", `Sumber Daya (${data.prestasi.resources.length})`],
      ["games", `Video & Game (${gamesCache.length})`],
      ["rewards", `Reward (${window.SPARK_EXT?.getGamification?.()?.rewards?.length || 0})`],
      ["users", `Pengguna (${usersCache.length})`]
    ];

    let body = "";
    if (activeTab === "courses") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Kursus (CRUD)</h3><button class="btn btn-sm btn-prestasi" data-crud-add="course">+ Tambah Kursus</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Kode</th><th>Judul Kursus</th><th>Kategori</th><th>Durasi</th><th>Modul</th><th>Aksi</th></tr></thead>
          <tbody>${data.prestasi.courses.map((c) => `<tr>
            <td><strong>${esc(c.code)}</strong></td>
            <td><strong>${esc(c.title)}</strong></td>
            <td><span class="pill-badge pill-prestasi">${esc(c.category)}</span></td>
            <td>${esc(c.duration)}</td>
            <td>${c.modules.length}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="course|${c.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="course|${c.id}|${esc(c.title)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "webinars") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Webinar &amp; Acara (CRUD)</h3><button class="btn btn-sm btn-prestasi" data-crud-add="webinar">+ Tambah Webinar</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Judul</th><th>Tanggal</th><th>Jenis</th><th>Pembicara</th><th>Kuota</th><th>Aksi</th></tr></thead>
          <tbody>${data.prestasi.webinars.map((w) => `<tr>
            <td><strong>${esc(w.title)}</strong></td>
            <td>${esc(w.date)}<div style="font-size:11px;color:var(--muted);">${esc(w.time)}</div></td>
            <td><span class="pill-badge pill-info">${esc(w.type)}</span></td>
            <td>${esc(w.speaker)}</td>
            <td>${esc(w.seats)}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="webinar|${w.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="webinar|${w.id}|${esc(w.title)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "resources") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Perpustakaan Sumber Daya (CRUD)</h3><button class="btn btn-sm btn-prestasi" data-crud-add="resource">+ Tambah Sumber Daya</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Judul</th><th>Jenis</th><th>Topik</th><th>Tahun</th><th>Format</th><th>Aksi</th></tr></thead>
          <tbody>${data.prestasi.resources.map((r) => `<tr>
            <td><strong>${esc(r.title)}</strong></td>
            <td><span class="pill-badge pill-success">${esc(r.type)}</span></td>
            <td>${esc(r.topic)}</td>
            <td>${esc(r.year)}</td>
            <td>${esc(r.format)}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="resource|${r.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="resource|${r.id}|${esc(r.title)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "games") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Sesi Video &amp; Game Quizizz (CRUD)</h3><button class="btn btn-sm btn-prestasi" id="qzNewSessionBtn">+ Tambah Sesi Game</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Kode</th><th>Judul Sesi</th><th>Kesulitan</th><th>Timer</th><th>Hadiah</th><th>Aksi</th></tr></thead>
          <tbody>${gamesCache.map((g) => `<tr>
            <td><strong>${esc(g.code)}</strong></td>
            <td>${g.icon} <strong>${esc(g.title)}</strong></td>
            <td><span class="pill-badge pill-purple">${esc(g.difficulty)}</span></td>
            <td>${g.time_per_question} dtk</td>
            <td>+${g.xp_per_correct} XP/soal • ${g.coin_reward} 🪙</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="game|${g.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="game|${g.id}|${esc(g.title)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "rewards") {
      const rws = window.SPARK_EXT?.getGamification?.()?.rewards || [];
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Toko Reward Gamifikasi (CRUD)</h3><button class="btn btn-sm btn-prestasi" data-crud-add="reward">+ Tambah Reward</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Reward</th><th>Kategori</th><th>Harga Koin</th><th>Stok</th><th>Gelar</th><th>Aksi</th></tr></thead>
          <tbody>${rws.map((r) => `<tr>
            <td>${r.icon} <strong>${esc(r.name)}</strong></td>
            <td><span class="pill-badge pill-neutral">${esc(r.category)}</span></td>
            <td>🪙 ${r.costCoins}</td>
            <td>${r.stock}</td>
            <td>${esc(r.unlockTitle || "—")}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="reward|${r.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="reward|${r.id}|${esc(r.name)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else {
      body = renderUsersTable();
    }

    return `
      <div class="card mb-16" id="adminCrudMount">
        <div class="card-head" style="flex-wrap:wrap;gap:10px;">
          <div>
            <h3>🛠️ Pusat CRUD Admin PRESTASI</h3>
            <small>Tambah, lihat, ubah, dan hapus data langsung di database MySQL</small>
          </div>
          <div class="chip-tabs">
            ${tabs.map(([k, lbl]) => `<button class="chip-tab prestasi ${activeTab === k ? "active" : ""}" data-crud-tab="${k}">${lbl}</button>`).join("")}
          </div>
        </div>
        ${body}
      </div>`;
  }

  /* ==================== RENDER HUMHUB ADMIN CRUD ==================== */
  function renderHumhub(data) {
    if (!activeTab) activeTab = "sitreps";
    if (!loadedOnce && !loading) ensureData().then(() => { if (document.getElementById("adminCrudMount")) core().render(); });
    const sa = window.HUMHUB_SA?.getData?.() || { vendors: [], vouchers: [] };

    const tabs = [
      ["sitreps", `SitRep (${data.humhub.sitreps.length})`],
      ["market", `Permintaan Mitra (${data.humhub.marketplace.length})`],
      ["tools", `Alat & Standar (${data.humhub.tools.length})`],
      ["vendors", `Vendor (${(sa.vendors || []).length})`],
      ["vouchers", `Voucher (${(sa.vouchers || []).length})`],
      ["feedback", `Umpan Balik (${data.humhub.communityFeedback.length})`],
      ["users", `Pengguna (${usersCache.length})`]
    ];

    let body = "";
    if (activeTab === "sitreps") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Laporan SitRep (CRUD)</h3><button class="btn btn-sm btn-humhub" id="addSitrepBtn">+ Tambah SitRep</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Kode</th><th>Judul</th><th>Wilayah</th><th>Level</th><th>Klaster</th><th>Aksi</th></tr></thead>
          <tbody>${data.humhub.sitreps.map((s) => `<tr>
            <td><strong>${esc(s.code)}</strong></td>
            <td><strong>${esc(s.title)}</strong></td>
            <td>${esc(s.region)}</td>
            <td><span class="pill-badge ${s.level === "Tanggap Darurat" ? "pill-danger" : s.level === "Siaga" ? "pill-warning" : "pill-info"}">${esc(s.level)}</span></td>
            <td>${esc(s.cluster)}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="sitrep|${s.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="sitrep|${s.id}|${esc(s.code)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "market") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Papan Permintaan Mitra (CRUD)</h3><button class="btn btn-sm btn-humhub" id="addMarketBtn">+ Tambah Listing</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Jenis</th><th>Judul</th><th>Wilayah</th><th>Urgensi</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>${data.humhub.marketplace.map((m) => `<tr>
            <td><span class="pill-badge ${m.type === "Permintaan" ? "pill-danger" : "pill-humhub"}">${esc(m.type)}</span></td>
            <td><strong>${esc(m.title)}</strong><div style="font-size:11px;color:var(--muted);">${esc(m.qty)}</div></td>
            <td>${esc(m.region)}</td>
            <td>${esc(m.urgency)}</td>
            <td><span class="pill-badge pill-info">${esc(m.status)}</span></td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="market|${m.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="market|${m.id}|${esc(m.title)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "tools") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Alat &amp; Standar Kemanusiaan (CRUD)</h3><button class="btn btn-sm btn-humhub" data-crud-add="tool">+ Tambah Alat/SOP</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Judul</th><th>Standar</th><th>Kategori</th><th>Versi</th><th>Format</th><th>Aksi</th></tr></thead>
          <tbody>${data.humhub.tools.map((t) => `<tr>
            <td><strong>${esc(t.title)}</strong></td>
            <td><span class="pill-badge pill-humhub">${esc(t.standard)}</span></td>
            <td>${esc(t.category)}</td>
            <td>${esc(t.version)}</td>
            <td>${esc(t.format)}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="tool|${t.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="tool|${t.id}|${esc(t.title)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "vendors") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Supplier &amp; Vendor (CRUD)</h3><button class="btn btn-sm btn-humhub" data-crud-add="vendor">+ Tambah Vendor</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Toko</th><th>Jenis</th><th>Kota / Hub</th><th>Status</th><th>Produk</th><th>Aksi</th></tr></thead>
          <tbody>${(sa.vendors || []).map((v) => `<tr>
            <td>${v.logo_emoji} <strong>${esc(v.store_name)}</strong></td>
            <td>${esc(v.vendor_type)}</td>
            <td>${esc(v.city)} (${esc(v.hub_code)})</td>
            <td><span class="pill-badge ${v.is_official ? "pill-success" : "pill-humhub"}">${v.is_official ? "Official" : "Verified"}</span></td>
            <td>${v.products_count}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="vendor|${v.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="vendor|${v.id}|${esc(v.store_name)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "vouchers") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Voucher Promo (CRUD)</h3><button class="btn btn-sm btn-humhub" data-crud-add="voucher">+ Tambah Voucher</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Kode</th><th>Judul Promo</th><th>Tipe</th><th>Nilai</th><th>Min. Belanja</th><th>Aksi</th></tr></thead>
          <tbody>${(sa.vouchers || []).map((v) => `<tr>
            <td><strong>${esc(v.code)}</strong></td>
            <td>${esc(v.title)}</td>
            <td><span class="pill-badge pill-neutral">${esc(v.discount_type)}</span></td>
            <td>${v.discount_type === "percent" ? `${v.discount_value}%` : rp(v.discount_value)}</td>
            <td>${rp(v.min_spend_idr)}</td>
            <td><div class="flex-wrap">
              <button class="btn btn-sm" data-crud-edit="voucher|${v.id}">Edit</button>
              <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="voucher|${v.id}|${esc(v.code)}">Hapus</button>
            </div></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else if (activeTab === "feedback") {
      body = `
        <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Umpan Balik Komunitas (CRUD)</h3><button class="btn btn-sm btn-humhub" id="addFeedbackBtn">+ Tambah</button></div>
        <div class="table-wrap"><table>
          <thead><tr><th>Wilayah</th><th>Kategori</th><th>Uraian</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>${data.humhub.communityFeedback.map((f) => `<tr>
            <td>${esc(f.region)}</td>
            <td>${esc(f.category)}</td>
            <td style="max-width:320px;">${esc(f.note)}</td>
            <td><select class="select" style="height:30px;font-size:12px;" data-crud-fb-status="${f.id}">
              ${["Diterima", "Ditindaklanjuti", "Selesai"].map((st) => `<option ${f.status === st ? "selected" : ""}>${st}</option>`).join("")}
            </select></td>
            <td><button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="feedback|${f.id}|Umpan balik #${f.id}">Hapus</button></td>
          </tr>`).join("")}</tbody>
        </table></div>`;
    } else {
      body = renderUsersTable();
    }

    return `
      <div class="card mb-16" id="adminCrudMount">
        <div class="card-head" style="flex-wrap:wrap;gap:10px;">
          <div>
            <h3>🛠️ Pusat CRUD Admin HumHub</h3>
            <small>Tambah, lihat, ubah, dan hapus data langsung di database MySQL</small>
          </div>
          <div class="chip-tabs">
            ${tabs.map(([k, lbl]) => `<button class="chip-tab humhub ${activeTab === k ? "active" : ""}" data-crud-tab="${k}">${lbl}</button>`).join("")}
          </div>
        </div>
        ${body}
      </div>`;
  }

  function renderUsersTable() {
    const cls = window.APP_SITE === "humhub" ? "btn-humhub" : "btn-prestasi";
    return `
      <div class="flex-between mb-16"><h3 style="font-size:15px;">Kelola Akun Pengguna (CRUD)</h3><button class="btn btn-sm ${cls}" data-crud-add="user">+ Tambah Pengguna</button></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>Username &amp; Email</th><th>Peran</th><th>Provider</th><th>Akses Situs</th><th>Aksi</th></tr></thead>
        <tbody>${usersCache.map((u) => `<tr>
          <td><strong>${esc(u.name)}</strong><div style="font-size:11px;color:var(--muted);">${esc(u.organization)}</div></td>
          <td><strong>${esc(u.username)}</strong><div style="font-size:11px;color:var(--muted);">${esc(u.email)}</div></td>
          <td><span class="pill-badge pill-info">${esc(u.roleLabel)}</span></td>
          <td><span class="pill-badge ${u.auth_provider.includes("google") ? "pill-success" : "pill-neutral"}">${u.auth_provider.includes("google") ? "Gmail/Google" : "Lokal"}</span></td>
          <td>${(u.allowed_hubs || []).join(", ")}</td>
          <td><div class="flex-wrap">
            <button class="btn btn-sm" data-crud-edit="user|${u.id}">Edit</button>
            <button class="btn btn-sm btn-ghost" style="color:var(--danger);" data-crud-del="user|${u.id}|${esc(u.username)}">Hapus</button>
          </div></td>
        </tr>`).join("")}</tbody>
      </table></div>`;
  }

  /* ==================== MODAL FORMS ==================== */
  function openForm(title, fieldsHtml, onSave) {
    const cls = window.APP_SITE === "humhub" ? "btn-humhub" : "btn-prestasi";
    core().openModal({
      title,
      subtitle: "Tersimpan langsung ke database MySQL",
      size: "modal-lg",
      body: `<form id="crudModalForm" class="form-grid">${fieldsHtml}</form>`,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn ${cls}" id="crudSaveBtn">Simpan Data</button>`
    });
    document.getElementById("crudSaveBtn").onclick = async () => {
      const form = document.getElementById("crudModalForm");
      if (!form.reportValidity()) return;
      try {
        await onSave(new FormData(form), form);
      } catch (err) {
        core().toast(err.message, "error");
      }
    };
  }

  function openUserForm(u = null) {
    const hubs = u?.allowed_hubs || ["prestasi", "humhub"];
    openForm(
      u ? `Edit Pengguna: ${u.username}` : "Tambah Pengguna Baru",
      `
        <div class="form-field"><label>Nama Lengkap</label><input class="input" name="name" required value="${esc(u?.name || "")}" /></div>
        <div class="form-field"><label>Username</label><input class="input" name="username" required value="${esc(u?.username || "")}" /></div>
        <div class="form-field"><label>Email</label><input class="input" type="email" name="email" required value="${esc(u?.email || "")}" /></div>
        <div class="form-field"><label>Password ${u ? "(kosongkan jika tidak ubah)" : ""}</label><input class="input" type="password" name="password" ${u ? "" : "required minlength='6'"} /></div>
        <div class="form-field"><label>Peran (Role)</label><select class="select" name="role">
          ${[["admin", "Super Admin"], ["prestasi_admin", "Admin PRESTASI"], ["humhub_admin", "Koordinator HumHub"], ["key_user", "Staf Utama"], ["partner", "Mitra / Vendor"], ["learner", "Peserta / Relawan"], ["public", "Umum / Publik"]].map(([v, l]) => `<option value="${v}" ${u?.role === v ? "selected" : ""}>${l}</option>`).join("")}
        </select></div>
        <div class="form-field"><label>Organisasi</label><input class="input" name="organization" value="${esc(u?.organization || "")}" /></div>
        <div class="form-field full" style="flex-direction:row;gap:16px;align-items:center;">
          <label style="display:flex;gap:6px;align-items:center;"><input type="checkbox" name="hub_prestasi" ${hubs.includes("prestasi") ? "checked" : ""} /> Akses PRESTASI (8001)</label>
          <label style="display:flex;gap:6px;align-items:center;"><input type="checkbox" name="hub_humhub" ${hubs.includes("humhub") ? "checked" : ""} /> Akses HumHub (8002)</label>
        </div>
      `,
      async (fd, form) => {
        const allowed_hubs = [];
        if (form.querySelector("[name='hub_prestasi']").checked) allowed_hubs.push("prestasi");
        if (form.querySelector("[name='hub_humhub']").checked) allowed_hubs.push("humhub");
        const payload = {
          name: String(fd.get("name")), username: String(fd.get("username")), email: String(fd.get("email")),
          role: String(fd.get("role")), organization: String(fd.get("organization") || ""),
          allowed_hubs: allowed_hubs.length ? allowed_hubs : ["prestasi"]
        };
        if (fd.get("password")) payload.password = String(fd.get("password"));
        await core().api(u ? `/api/admin/users/${u.id}` : "/api/admin/users", u ? "PUT" : "POST", payload);
        await afterChange(u ? "Data pengguna diperbarui!" : "Pengguna baru ditambahkan!");
      }
    );
  }

  function handleAction(kind, mode, id) {
    const data = window.SPARK_CORE?.getData?.();
    if (kind === "user") return openUserForm(mode === "edit" ? usersCache.find((x) => String(x.id) === String(id)) : null);

    if (kind === "course") {
      const item = mode === "edit" ? data.prestasi.courses.find((x) => String(x.id) === String(id)) : null;
      return openForm(item ? "Edit Kursus" : "Tambah Kursus",
        `<div class="form-field full"><label>Judul Kursus</label><input class="input" name="title" required value="${esc(item?.title || "")}" /></div>
         <div class="form-field"><label>Kode</label><input class="input" name="code" required value="${esc(item?.code || "PRS-NEW-" + Math.floor(Math.random() * 900 + 100))}" /></div>
         <div class="form-field"><label>Kategori</label><select class="select" name="category">${["Pengamanan Anak", "Kemanusiaan", "Lokalisasi & Kemitraan", "Tata Kelola & Digital"].map((c) => `<option ${item?.category === c ? "selected" : ""}>${c}</option>`).join("")}</select></div>
         <div class="form-field"><label>Durasi</label><input class="input" name="duration" value="${esc(item?.duration || "2 Jam")}" /></div>
         <div class="form-field"><label>Level</label><input class="input" name="level" value="${esc(item?.level || "Pemula")}" /></div>
         <div class="form-field full"><label>Ringkasan</label><textarea class="textarea" name="summary" required>${esc(item?.summary || "")}</textarea></div>`,
        async (fd) => {
          await core().api(item ? `/api/prestasi/courses/${item.id}` : "/api/prestasi/courses", item ? "PUT" : "POST", Object.fromEntries(fd.entries()));
          await afterChange(item ? "Kursus diperbarui!" : "Kursus baru ditambahkan!");
        });
    }

    if (kind === "webinar") {
      const item = mode === "edit" ? data.prestasi.webinars.find((x) => String(x.id) === String(id)) : null;
      return openForm(item ? "Edit Webinar" : "Tambah Webinar",
        `<div class="form-field full"><label>Judul Webinar</label><input class="input" name="title" required value="${esc(item?.title || "")}" /></div>
         <div class="form-field"><label>Tanggal</label><input class="input" name="event_date" required value="${esc(item?.date || "10 Februari 2027")}" /></div>
         <div class="form-field"><label>Waktu</label><input class="input" name="event_time" required value="${esc(item?.time || "09.30 – 11.00 WIB")}" /></div>
         <div class="form-field"><label>Pembicara</label><input class="input" name="speaker" required value="${esc(item?.speaker || "")}" /></div>
         <div class="form-field"><label>Jenis</label><select class="select" name="type">${["Webinar Mendatang", "Acara Virtual", "Rekaman Tersedia"].map((c) => `<option ${item?.type === c ? "selected" : ""}>${c}</option>`).join("")}</select></div>
         <div class="form-field"><label>Kapasitas</label><input class="input" type="number" name="capacity" required value="100" /></div>
         <div class="form-field full"><label>Deskripsi</label><textarea class="textarea" name="description" required>${esc(item?.desc || "")}</textarea></div>`,
        async (fd) => {
          const p = Object.fromEntries(fd.entries()); p.capacity = Number(p.capacity);
          await core().api(item ? `/api/prestasi/webinars/${item.id}` : "/api/prestasi/webinars", item ? "PUT" : "POST", p);
          await afterChange(item ? "Webinar diperbarui!" : "Webinar baru ditambahkan!");
        });
    }

    if (kind === "resource") {
      const item = mode === "edit" ? data.prestasi.resources.find((x) => String(x.id) === String(id)) : null;
      return openForm(item ? "Edit Sumber Daya" : "Tambah Sumber Daya",
        `<div class="form-field full"><label>Judul</label><input class="input" name="title" required value="${esc(item?.title || "")}" /></div>
         <div class="form-field"><label>Jenis</label><select class="select" name="type">${["Lessons Learned", "Praktik Terbaik", "Panduan"].map((c) => `<option ${item?.type === c ? "selected" : ""}>${c}</option>`).join("")}</select></div>
         <div class="form-field"><label>Topik</label><input class="input" name="topic" required value="${esc(item?.topic || "Kemanusiaan")}" /></div>
         <div class="form-field"><label>Tahun</label><input class="input" name="year" required value="${esc(item?.year || "2027")}" /></div>
         <div class="form-field"><label>Format</label><input class="input" name="format" required value="${esc(item?.format || "PDF • 1,5 MB")}" /></div>
         <div class="form-field full"><label>Ringkasan</label><textarea class="textarea" name="summary" required>${esc(item?.summary || "")}</textarea></div>`,
        async (fd) => {
          await core().api(item ? `/api/prestasi/resources/${item.id}` : "/api/prestasi/resources", item ? "PUT" : "POST", Object.fromEntries(fd.entries()));
          await afterChange(item ? "Sumber daya diperbarui!" : "Sumber daya baru ditambahkan!");
        });
    }

    if (kind === "game") {
      const item = gamesCache.find((x) => String(x.id) === String(id));
      if (!item) return;
      return openForm(`Edit Sesi Game: ${item.code}`,
        `<div class="form-field full"><label>Judul Sesi</label><input class="input" name="title" required value="${esc(item.title)}" /></div>
         <div class="form-field"><label>Kategori</label><input class="input" name="category" required value="${esc(item.category)}" /></div>
         <div class="form-field"><label>Kesulitan</label><select class="select" name="difficulty">${["Mudah", "Menengah", "Menantang"].map((c) => `<option ${item.difficulty === c ? "selected" : ""}>${c}</option>`).join("")}</select></div>
         <div class="form-field full"><label>Judul Video</label><input class="input" name="video_title" required value="${esc(item.video_title)}" /></div>
         <div class="form-field"><label>Timer/Soal (dtk)</label><input class="input" type="number" name="time_per_question" min="10" max="60" value="${item.time_per_question}" /></div>
         <div class="form-field"><label>XP per Benar</label><input class="input" type="number" name="xp_per_correct" min="5" value="${item.xp_per_correct}" /></div>
         <div class="form-field"><label>Koin Reward</label><input class="input" type="number" name="coin_reward" min="5" value="${item.coin_reward}" /></div>
         <div class="form-field full"><label>Deskripsi</label><textarea class="textarea" name="description">${esc(item.description || "")}</textarea></div>`,
        async (fd) => {
          const p = Object.fromEntries(fd.entries());
          p.time_per_question = Number(p.time_per_question); p.xp_per_correct = Number(p.xp_per_correct); p.coin_reward = Number(p.coin_reward);
          await core().api(`/api/prestasi/games/${item.id}`, "PUT", p);
          await afterChange("Sesi Video & Game diperbarui!");
        });
    }

    if (kind === "reward") {
      const rws = window.SPARK_EXT?.getGamification?.()?.rewards || [];
      const item = mode === "edit" ? rws.find((x) => String(x.id) === String(id)) : null;
      return openForm(item ? "Edit Reward" : "Tambah Reward Gamifikasi",
        `<div class="form-field full"><label>Nama Reward</label><input class="input" name="name" required value="${esc(item?.name || "")}" /></div>
         <div class="form-field"><label>Kategori</label><input class="input" name="category" required value="${esc(item?.category || "Gelar Profil")}" /></div>
         <div class="form-field"><label>Ikon Emoji</label><input class="input" name="icon" value="${esc(item?.icon || "🎁")}" /></div>
         <div class="form-field"><label>Harga Koin</label><input class="input" type="number" name="cost_coins" required value="${item?.costCoins ?? 50}" /></div>
         <div class="form-field"><label>Stok</label><input class="input" type="number" name="stock" required value="${item?.stock ?? 50}" /></div>
         <div class="form-field full"><label>Gelar Profil (Opsional)</label><input class="input" name="unlock_title" value="${esc(item?.unlockTitle || "")}" /></div>
         <div class="form-field full"><label>Deskripsi</label><textarea class="textarea" name="description" required>${esc(item?.description || "")}</textarea></div>`,
        async (fd) => {
          const p = Object.fromEntries(fd.entries()); p.cost_coins = Number(p.cost_coins); p.stock = Number(p.stock);
          await core().api(item ? `/api/prestasi/gamification/rewards/${item.id}` : "/api/prestasi/gamification/rewards", item ? "PUT" : "POST", p);
          await afterChange(item ? "Reward diperbarui!" : "Reward baru ditambahkan!");
        });
    }

    if (kind === "sitrep") {
      const item = data.humhub.sitreps.find((x) => String(x.id) === String(id));
      if (!item) return;
      return openForm(`Edit SitRep: ${item.code}`,
        `<div class="form-field full"><label>Judul</label><input class="input" name="title" required value="${esc(item.title)}" /></div>
         <div class="form-field"><label>Wilayah</label><input class="input" name="region_name" required value="${esc(item.region)}" /></div>
         <div class="form-field"><label>Level</label><select class="select" name="level">${["Normal", "Waspada", "Siaga", "Tanggap Darurat"].map((l) => `<option ${item.level === l ? "selected" : ""}>${l}</option>`).join("")}</select></div>
         <div class="form-field"><label>Klaster</label><input class="input" name="cluster" value="${esc(item.cluster)}" /></div>
         <div class="form-field"><label>Estimasi Terdampak</label><input class="input" name="affected" value="${esc(item.affected)}" /></div>
         <div class="form-field full"><label>Ringkasan</label><textarea class="textarea" name="summary" required>${esc(item.summary)}</textarea></div>
         <div class="form-field full"><label>Rencana Aksi</label><textarea class="textarea" name="actions">${esc(item.actions)}</textarea></div>`,
        async (fd) => {
          await core().api(`/api/humhub/sitreps/${item.id}`, "PUT", Object.fromEntries(fd.entries()));
          await afterChange("SitRep diperbarui!");
        });
    }

    if (kind === "market") {
      const item = data.humhub.marketplace.find((x) => String(x.id) === String(id));
      if (!item) return;
      return openForm(`Edit Listing: ${item.title}`,
        `<div class="form-field"><label>Jenis</label><select class="select" name="type"><option ${item.type === "Permintaan" ? "selected" : ""}>Permintaan</option><option ${item.type === "Penawaran" ? "selected" : ""}>Penawaran</option></select></div>
         <div class="form-field"><label>Urgensi</label><select class="select" name="urgency">${["Tinggi", "Sedang", "Rendah"].map((u) => `<option ${item.urgency === u ? "selected" : ""}>${u}</option>`).join("")}</select></div>
         <div class="form-field full"><label>Judul</label><input class="input" name="title" required value="${esc(item.title)}" /></div>
         <div class="form-field"><label>Kategori</label><input class="input" name="category" required value="${esc(item.category)}" /></div>
         <div class="form-field"><label>Jumlah</label><input class="input" name="qty" required value="${esc(item.qty)}" /></div>
         <div class="form-field"><label>Wilayah</label><input class="input" name="region_name" required value="${esc(item.region)}" /></div>
         <div class="form-field"><label>Status</label><select class="select" name="status">${["Terbuka", "Disetujui", "Menunggu Review", "Tercocokkan"].map((s) => `<option ${item.status === s ? "selected" : ""}>${s}</option>`).join("")}</select></div>
         <div class="form-field full"><label>Catatan</label><textarea class="textarea" name="notes">${esc(item.notes)}</textarea></div>`,
        async (fd) => {
          await core().api(`/api/humhub/marketplace/${item.id}`, "PUT", Object.fromEntries(fd.entries()));
          await afterChange("Listing mitra diperbarui!");
        });
    }

    if (kind === "tool") {
      const item = mode === "edit" ? data.humhub.tools.find((x) => String(x.id) === String(id)) : null;
      return openForm(item ? "Edit Alat & Standar" : "Tambah Alat & Standar",
        `<div class="form-field full"><label>Judul</label><input class="input" name="title" required value="${esc(item?.title || "")}" /></div>
         <div class="form-field"><label>Standar</label><input class="input" name="standard" required value="${esc(item?.standard || "Standar SCIDN")}" /></div>
         <div class="form-field"><label>Kategori</label><input class="input" name="category" required value="${esc(item?.category || "SOP")}" /></div>
         <div class="form-field"><label>Versi</label><input class="input" name="version" required value="${esc(item?.version || "v1.0")}" /></div>
         <div class="form-field"><label>Format</label><input class="input" name="format" required value="${esc(item?.format || "PDF • 1,2 MB")}" /></div>
         <div class="form-field full"><label>Deskripsi</label><textarea class="textarea" name="description" required>${esc(item?.desc || "")}</textarea></div>`,
        async (fd) => {
          await core().api(item ? `/api/humhub/tools/${item.id}` : "/api/humhub/tools", item ? "PUT" : "POST", Object.fromEntries(fd.entries()));
          await afterChange(item ? "Alat/standar diperbarui!" : "Alat/standar baru ditambahkan!");
        });
    }

    if (kind === "vendor") {
      const vs = window.HUMHUB_SA?.getData?.()?.vendors || [];
      const item = mode === "edit" ? vs.find((x) => String(x.id) === String(id)) : null;
      return openForm(item ? "Edit Vendor" : "Tambah Supplier / Vendor",
        `<div class="form-field"><label>Nama Toko</label><input class="input" name="store_name" required value="${esc(item?.store_name || "")}" /></div>
         <div class="form-field"><label>Jenis Usaha</label><select class="select" name="vendor_type">${["Supplier Kit", "Produsen", "Distributor", "Armada Logistik", "Lembaga Pelatihan"].map((t) => `<option ${item?.vendor_type === t ? "selected" : ""}>${t}</option>`).join("")}</select></div>
         <div class="form-field"><label>Kota</label><input class="input" name="city" required value="${esc(item?.city || "Jakarta")}" /></div>
         <div class="form-field"><label>Kode Hub</label><input class="input" name="hub_code" required value="${esc(item?.hub_code || "JKT")}" /></div>
         <div class="form-field"><label>Emoji Toko</label><input class="input" name="logo_emoji" value="${esc(item?.logo_emoji || "🏪")}" /></div>
         <div class="form-field full"><label>Deskripsi</label><textarea class="textarea" name="description">${esc(item?.description || "")}</textarea></div>
         <div class="form-field full" style="flex-direction:row;gap:16px;align-items:center;">
           <label style="display:flex;gap:6px;align-items:center;"><input type="checkbox" name="verified" ${item?.verified !== false ? "checked" : ""} /> Verified</label>
           <label style="display:flex;gap:6px;align-items:center;"><input type="checkbox" name="is_official" ${item?.is_official ? "checked" : ""} /> Official Store</label>
         </div>`,
        async (fd, form) => {
          const p = Object.fromEntries(fd.entries());
          p.verified = form.querySelector("[name='verified']").checked;
          p.is_official = form.querySelector("[name='is_official']").checked;
          await core().api(item ? `/api/humhub/vendors/${item.id}` : "/api/humhub/vendors", item ? "PUT" : "POST", p);
          await afterChange(item ? "Vendor diperbarui!" : "Vendor baru ditambahkan!");
        });
    }

    if (kind === "voucher") {
      const vs = window.HUMHUB_SA?.getData?.()?.vouchers || [];
      const item = mode === "edit" ? vs.find((x) => String(x.id) === String(id)) : null;
      return openForm(item ? "Edit Voucher" : "Tambah Voucher Promo",
        `<div class="form-field"><label>Kode Voucher</label><input class="input" name="code" required value="${esc(item?.code || "")}" /></div>
         <div class="form-field"><label>Tipe Diskon</label><select class="select" name="discount_type">${["percent", "fixed", "shipping"].map((t) => `<option ${item?.discount_type === t ? "selected" : ""}>${t}</option>`).join("")}</select></div>
         <div class="form-field full"><label>Judul Promo</label><input class="input" name="title" required value="${esc(item?.title || "")}" /></div>
         <div class="form-field"><label>Nilai (% atau Rp)</label><input class="input" type="number" name="discount_value" required value="${item?.discount_value ?? 10}" /></div>
         <div class="form-field"><label>Min. Belanja (Rp)</label><input class="input" type="number" name="min_spend_idr" required value="${item?.min_spend_idr ?? 200000}" /></div>
         <div class="form-field"><label>Maks. Diskon (Rp)</label><input class="input" type="number" name="max_discount_idr" required value="${item?.max_discount_idr ?? 300000}" /></div>`,
        async (fd) => {
          const p = Object.fromEntries(fd.entries());
          p.discount_value = Number(p.discount_value); p.min_spend_idr = Number(p.min_spend_idr); p.max_discount_idr = Number(p.max_discount_idr);
          await core().api(item ? `/api/humhub/vouchers/${item.id}` : "/api/humhub/vouchers", item ? "PUT" : "POST", p);
          await afterChange(item ? "Voucher diperbarui!" : "Voucher baru ditambahkan!");
        });
    }
  }

  document.addEventListener("click", async (e) => {
    const c = core();
    if (!c) return;

    const tab = e.target.closest("[data-crud-tab]");
    if (tab) {
      activeTab = tab.dataset.crudTab;
      if (["users", "games"].includes(activeTab)) await ensureData();
      c.render();
      return;
    }

    const add = e.target.closest("[data-crud-add]");
    if (add) { handleAction(add.dataset.crudAdd, "add"); return; }

    const edit = e.target.closest("[data-crud-edit]");
    if (edit) {
      const [kind, id] = edit.dataset.crudEdit.split("|");
      handleAction(kind, "edit", id);
      return;
    }

    const del = e.target.closest("[data-crud-del]");
    if (del) {
      const [kind, id, label] = del.dataset.crudDel.split("|");
      if (!confirmDelete(label || kind)) return;
      const map = {
        user: `/api/admin/users/${id}`,
        course: `/api/prestasi/courses/${id}`,
        webinar: `/api/prestasi/webinars/${id}`,
        resource: `/api/prestasi/resources/${id}`,
        game: `/api/prestasi/games/${id}`,
        reward: `/api/prestasi/gamification/rewards/${id}`,
        sitrep: `/api/humhub/sitreps/${id}`,
        market: `/api/humhub/marketplace/${id}`,
        tool: `/api/humhub/tools/${id}`,
        vendor: `/api/humhub/vendors/${id}`,
        voucher: `/api/humhub/vouchers/${id}`,
        feedback: `/api/humhub/feedback/${id}`
      };
      try {
        await c.api(map[kind], "DELETE");
        await afterChange(`${label || kind} berhasil dihapus.`);
      } catch (err) {
        c.toast(err.message, "error");
      }
    }
  });

  document.addEventListener("change", async (e) => {
    if (e.target.dataset.crudFbStatus) {
      try {
        await core().api(`/api/humhub/feedback/${e.target.dataset.crudFbStatus}`, "PUT", { status: e.target.value });
        await afterChange("Status umpan balik diperbarui!");
      } catch (err) {
        core().toast(err.message, "error");
      }
    }
  });

  window.ADMIN_CRUD = { ensureData, renderPrestasi, renderHumhub };
})();
