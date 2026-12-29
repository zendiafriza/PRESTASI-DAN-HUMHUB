/* ==========================================================================
   SPARK — Interactive Mockup Engine (PRESTASI LMS & HumHub)
   Save the Children Indonesia | Referensi KAK Job ID 17946
   ========================================================================== */

(function () {
  "use strict";

  const SITE = window.APP_SITE === "humhub" ? "humhub" : "prestasi";
  const IS_PRESTASI = SITE === "prestasi";
  let data = null;

  const RBAC_MATRIX = [
    { feature: "Akses katalog kursus, modul mandiri & webinar", hub: "PRESTASI", admin: "Penuh", key_user: "Penuh", partner: "Penuh", learner: "Penuh" },
    { feature: "Mengikuti kuis, gamifikasi, misi & unduh sertifikat", hub: "PRESTASI", admin: "Penuh", key_user: "Penuh", partner: "Penuh", learner: "Penuh" },
    { feature: "Kelola kursus, konten SCIDN & terbitkan sertifikat", hub: "PRESTASI", admin: "Penuh", key_user: "Terbatas", partner: "Tidak", learner: "Tidak" },
    { feature: "Lihat rekap progres peserta & jalur kapasitas mitra", hub: "PRESTASI", admin: "Penuh", key_user: "Penuh", partner: "Tim sendiri", learner: "Pribadi" },
    { feature: "Baca SitRep, peringatan darurat & standar kemanusiaan", hub: "HumHub", admin: "Penuh", key_user: "Penuh", partner: "Penuh", learner: "Penuh" },
    { feature: "Terbitkan/perbarui SitRep & laporan lapangan", hub: "HumHub", admin: "Penuh", key_user: "Penuh", partner: "Draf/Usul", learner: "Umpan balik" },
    { feature: "Ajukan permintaan / tawarkan sumber daya di pasar digital", hub: "HumHub", admin: "Penuh", key_user: "Penuh", partner: "Penuh", learner: "Lihat saja" },
    { feature: "Verifikasi & setujui listing pasar digital / SitRep", hub: "HumHub", admin: "Penuh", key_user: "Penuh", partner: "Tidak", learner: "Tidak" },
    { feature: "Kelola peran pengguna, konfigurasi & log audit sistem", hub: IS_PRESTASI ? "PRESTASI" : "HumHub", admin: "Penuh", key_user: "Baca audit", partner: "Tidak", learner: "Tidak" }
  ];

  async function refreshCsrfToken() {
    try {
      const r = await fetch("/csrf-token", { credentials: "same-origin", cache: "no-store" });
      if (!r.ok) return null;
      const d = await r.json();
      if (d?.token) {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute("content", d.token);
        document.querySelectorAll('input[name="_token"]').forEach((inp) => { inp.value = d.token; });
        return d.token;
      }
    } catch {}
    return null;
  }

  async function api(url, method = "GET", body = null, retried = false) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
    const opts = {
      method,
      headers: {
        "Accept": "application/json",
        "X-CSRF-TOKEN": csrf
      },
      credentials: "same-origin",
      cache: "no-store"
    };
    if (body !== null) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
    if (res.status === 401) {
      window.location.href = "/login";
      throw new Error("Sesi berakhir. Mengalihkan ke halaman login...");
    }
    if (res.status === 419 && !retried) {
      const fresh = await refreshCsrfToken();
      if (fresh) return api(url, method, body, true);
      window.location.href = "/login";
      throw new Error("Sesi halaman kedaluwarsa. Memuat ulang halaman login...");
    }
    const json = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(json.message || `HTTP ${res.status}`);
    }
    return json;
  }

  window.addEventListener("pageshow", (e) => { if (e.persisted) window.location.reload(); });
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") refreshCsrfToken();
  });

  async function refreshBootstrap() {
    data = await api("/api/bootstrap");
    state.role = data.activeRole || "admin";
    if (IS_PRESTASI && data.prestasi?.gamification && window.SPARK_EXT?.setGamification) {
      window.SPARK_EXT.setGamification(data.prestasi.gamification);
    }
    const metaEl = document.getElementById("backendMetaText");
    if (metaEl && data.backend) {
      metaEl.innerHTML = `<strong>${esc(data.backend.framework)}</strong> • PHP ${esc(data.backend.php)} • <strong>${esc(data.backend.database)}</strong> • UU PDP No. 27/2022`;
    }
  }

  const state = {
    hub: SITE,
    page: IS_PRESTASI ? "dashboard" : "market_home",
    role: "admin",
    selectedCourseId: null,
    selectedModuleId: null,
    selectedRegionId: "reg-sulteng",
    filters: {
      courseQ: "",
      courseCat: "Semua",
      webinarType: "Semua",
      resQ: "",
      resTopic: "Semua",
      sitrepLevel: "Semua",
      marketType: "Semua",
      marketStatus: "Semua",
      marketQ: "",
      toolCat: "Semua",
      feedbackStatus: "Semua"
    },
    quizAnswers: {},
    quizSubmitted: false
  };

  function renderDonutSVG(segments, centerValue, centerLabel, size = 128) {
    const r = 46;
    const c = 2 * Math.PI * r;
    const total = Math.max(1, segments.reduce((s, x) => s + x.value, 0));
    let offset = 0;
    const arcs = segments
      .filter((s) => s.value > 0)
      .map((s) => {
        const len = (s.value / total) * c;
        const arc = `<circle cx="64" cy="64" r="${r}" fill="none" stroke="${s.color}" stroke-width="15" stroke-dasharray="${len} ${c - len}" stroke-dashoffset="${-offset}" transform="rotate(-90 64 64)"/>`;
        offset += len;
        return arc;
      })
      .join("");
    return `
      <svg width="${size}" height="${size}" viewBox="0 0 128 128" role="img" aria-label="${esc(centerLabel)}: ${esc(centerValue)}">
        <circle cx="64" cy="64" r="${r}" fill="none" stroke="var(--bg-subtle)" stroke-width="15"/>
        ${arcs}
        <text x="64" y="61" text-anchor="middle" font-size="22" font-weight="800" fill="var(--ink)">${esc(centerValue)}</text>
        <text x="64" y="77" text-anchor="middle" font-size="10.5" font-weight="600" fill="var(--muted)">${esc(centerLabel)}</text>
      </svg>`;
  }

  function renderRoadmapGantt() {
    const months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu"];
    const barRow = IS_PRESTASI
      ? `<div class="tl-label" style="color:var(--prestasi);">PRESTASI (LMS)</div>
         <div class="tl-track">
           <div class="tl-bar" style="left:4%;width:14%;background:#3B82F6;" title="Mockup disetujui 10 Feb 2027">Mockup</div>
           <div class="tl-bar" style="left:19%;width:21%;background:#0F5FA6;" title="Pengembangan MVP & Uji Coba Internal s.d. 9 Apr 2027">MVP &amp; Uji Internal</div>
           <div class="tl-bar" style="left:41%;width:9%;background:#0284C7;justify-content:center;padding:0 4px;" title="UAT 14 Apr, Pelatihan 23 Apr, Go-Live 30 Apr 2027">Go-Live</div>
           <div class="tl-bar stab" style="left:51%;width:22%;background:#0F5FA6;" title="Stabilisasi & BAST 25 Jun 2027">Stabilisasi → BAST</div>
         </div>`
      : `<div class="tl-label" style="color:var(--humhub);">HumHub</div>
         <div class="tl-track">
           <div class="tl-bar" style="left:14%;width:16%;background:#14B8A6;" title="Mockup disetujui 10 Mar 2027">Mockup</div>
           <div class="tl-bar" style="left:31%;width:26%;background:#0D7A66;" title="Pengembangan MVP & Uji Coba Internal s.d. 28 Mei 2027">MVP &amp; Uji Internal</div>
           <div class="tl-bar" style="left:58%;width:10%;background:#059669;justify-content:center;padding:0 4px;" title="UAT 2 Jun, Pelatihan 11 Jun, Go-Live 17 Jun 2027">Go-Live</div>
           <div class="tl-bar stab" style="left:69%;width:21%;background:#0D7A66;" title="Stabilisasi & BAST 30 Jul 2027">Stabilisasi → BAST</div>
         </div>`;

    return `
      <div class="card mb-16">
        <div class="card-head">
          <h3>Peta Jalan Visual 2027 (Januari – Agustus)</h3>
          <div class="flex-wrap" style="font-size:11.5px;color:var(--muted);">
            <span class="pill-badge ${IS_PRESTASI ? "pill-prestasi" : "pill-humhub"}">${IS_PRESTASI ? "PRESTASI (LMS)" : "HumHub"}</span>
            <span class="pill-badge pill-neutral">Arsir = Stabilisasi 2 Bulan</span>
          </div>
        </div>
        <div class="table-wrap">
          <div class="timeline-grid">
            <div></div>
            ${months.map((m) => `<div class="tl-head">${m}</div>`).join("")}
            ${barRow}
          </div>
        </div>
      </div>`;
  }

  /* --------------------------- SVG Icon Helper --------------------------- */
  const ICONS = {
    home: '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    book: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
    grad: '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12.5V17c0 1.4 2.7 3 6 3s6-1.6 6-3v-4.5"/>',
    route: '<circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="5" r="2.5"/><path d="M6 16.5V11a4 4 0 0 1 4-4h4a4 4 0 0 0 4-4"/>',
    video: '<rect x="2" y="6" width="15" height="12" rx="2"/><path d="m17 10 5-3v10l-5-3z"/>',
    library: '<path d="M4 19h16M5 5h3v11H5zM10.5 5h3v11h-3zM16 5h3v11h-3z"/>',
    shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    globe: '<circle cx="12" cy="12" r="9"/><path d="M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18M3.5 9h17M3.5 15h17"/>',
    alert: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
    box: '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',
    file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h6"/>',
    users: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    msg: '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    award: '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    arrowRight: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    arrowLeft: '<path d="M19 12H5M11 18l-6-6 6-6"/>',
    check: '<path d="M20 6 9 17l-5-5"/>',
    download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
    lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    bookmark: '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
    zap: '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>'
  };

  function icon(name, size = 16) {
    const p = ICONS[name] || ICONS.file;
    return `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
  }

  function esc(str) {
    return String(str ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function getRole() {
    return data.roles[state.role];
  }

  function nowLabel() {
    const d = new Date();
    const hh = String(d.getHours()).padStart(2, "0");
    const mm = String(d.getMinutes()).padStart(2, "0");
    return `Hari ini • ${hh}:${mm}`;
  }

  function addAudit(hub, action) {
    const r = getRole();
    data.auditLogs.unshift({
      time: nowLabel(),
      user: `${r.userName} (${r.label})`,
      hub,
      action
    });
  }

  function toast(msg, type = "") {
    const stack = document.getElementById("toastStack");
    const el = document.createElement("div");
    el.className = `toast ${type}`;
    el.innerHTML = `<span>${type === "success" ? "✓" : type === "warning" ? "!" : type === "error" ? "✕" : "•"}</span><span>${esc(msg)}</span>`;
    stack.appendChild(el);
    if (window.APP_I18N?.speak) window.APP_I18N.speak(msg);
    setTimeout(() => {
      el.style.opacity = "0";
      el.style.transform = "translateX(12px)";
      el.style.transition = "all 0.2s";
      setTimeout(() => el.remove(), 220);
    }, 3200);
  }

  function openModal({ title, subtitle = "", body = "", footer = "", size = "" }) {
    const overlay = document.getElementById("appModal");
    const box = document.getElementById("appModalBox");
    box.className = `modal ${size}`;
    document.getElementById("appModalTitle").textContent = title;
    document.getElementById("appModalSubtitle").textContent = subtitle;
    document.getElementById("appModalBody").innerHTML = body;
    document.getElementById("appModalFooter").innerHTML = footer;
    overlay.hidden = false;
  }

  function closeModal(id = "appModal") {
    const el = document.getElementById(id);
    if (el) el.hidden = true;
  }

  /* --------------------------- Navigation Config --------------------------- */
  function roleAllowedPages() {
    const r = state.role;
    if (IS_PRESTASI) {
      if (["admin", "prestasi_admin"].includes(r)) {
        return ["dashboard", "video_game", "courses", "pathways", "webinars", "resources", "gamification", "leaderboard", "rewards", "competency", "cert_org", "pool_jobs", "roadmap", "governance", "admin"];
      }
      if (r === "key_user") {
        return ["dashboard", "video_game", "courses", "pathways", "webinars", "resources", "gamification", "leaderboard", "rewards", "competency", "cert_org", "pool_jobs", "roadmap", "governance"];
      }
      if (r === "partner") {
        return ["dashboard", "video_game", "pathways", "courses", "webinars", "resources", "competency", "cert_org", "pool_jobs", "gamification", "leaderboard"];
      }
      if (r === "public") {
        return ["courses", "video_game", "webinars", "resources", "leaderboard", "pool_jobs"];
      }
      // learner (peserta)
      return ["dashboard", "video_game", "courses", "webinars", "resources", "gamification", "leaderboard", "rewards", "pool_jobs"];
    } else {
      if (["admin", "humhub_admin"].includes(r)) {
        return ["dashboard", "market_home", "cart_orders", "logistics", "vendor_portal", "sitreps", "marketplace", "tools", "units", "er_funnel", "economy", "coordination", "community", "roadmap", "governance", "admin"];
      }
      if (r === "key_user") {
        return ["dashboard", "market_home", "cart_orders", "logistics", "vendor_portal", "sitreps", "marketplace", "tools", "units", "er_funnel", "coordination", "community", "roadmap", "governance"];
      }
      if (r === "partner") {
        return ["vendor_portal", "market_home", "cart_orders", "logistics", "marketplace", "sitreps", "tools", "coordination", "community"];
      }
      if (r === "public") {
        return ["market_home", "cart_orders", "logistics", "sitreps", "community"];
      }
      // learner (peserta / relawan)
      return ["market_home", "cart_orders", "logistics", "sitreps", "tools", "community"];
    }
  }

  function defaultPageForRole() {
    const r = state.role;
    if (IS_PRESTASI) {
      if (r === "public") return "courses";
      if (r === "partner") return "pathways";
      return "dashboard";
    }
    if (r === "partner") return "vendor_portal";
    if (["admin", "humhub_admin", "key_user"].includes(r)) return "dashboard";
    return "market_home";
  }

  function getSidebarConfig() {
    const r = state.role;
    if (IS_PRESTASI) {
      const gProfile = window.SPARK_EXT?.getGamification?.()?.profile || data.prestasi?.gamification?.profile;
      const gBadge = gProfile ? `Lv.${gProfile.level}` : undefined;

      if (r === "public") {
        return {
          pill: "PRESTASI • Publik",
          title: "Katalog Terbuka",
          desc: "Akses bebas kursus umum, video & game kuis, webinar & pustaka.",
          milestone: { label: "Akun Publik", title: "Mode Eksplorasi", sub: "Daftar kursus & main kuis gratis" },
          sections: [
            {
              label: "Eksplorasi Publik",
              items: [
                { id: "courses", icon: "grad", label: "Katalog Kursus Terbuka", count: data.prestasi.courses.length },
                { id: "video_game", icon: "video", label: "Video & Game Quizizz", count: window.PRESTASI_GAME?.getSessionsCount?.() || 3 },
                { id: "webinars", icon: "video", label: "Webinar & Acara", count: data.prestasi.webinars.length },
                { id: "resources", icon: "library", label: "Perpustakaan Publik", count: data.prestasi.resources.length },
                { id: "leaderboard", icon: "zap", label: "Papan Peringkat" }
              ]
            }
          ]
        };
      }

      if (r === "learner") {
        return {
          pill: "Portal Peserta",
          title: "Ruang Belajar Saya",
          desc: "Kursus, video & game kuis, XP, lencana & toko reward.",
          milestone: { label: "Progres Belajar", title: gProfile ? `Level ${gProfile.level} • ${gProfile.xp} XP` : "Peserta Aktif", sub: gProfile ? `Streak ${gProfile.streakDays} hari • ${gProfile.coins} koin` : "Terus belajar setiap hari!" },
          sections: [
            {
              label: "Belajar Saya",
              items: [
                { id: "dashboard", icon: "home", label: "Beranda Belajar" },
                { id: "video_game", icon: "video", label: "Video & Game Quizizz", count: window.PRESTASI_GAME?.getSessionsCount?.() || 3 },
                { id: "courses", icon: "grad", label: "Katalog Kursus", count: data.prestasi.courses.length },
                { id: "webinars", icon: "video", label: "Webinar & Acara", count: data.prestasi.webinars.length },
                { id: "resources", icon: "library", label: "Pustaka Belajar", count: data.prestasi.resources.length }
              ]
            },
            {
              label: "Gamifikasi Saya",
              items: [
                { id: "gamification", icon: "award", label: "Pusat Gamifikasi", count: gBadge },
                { id: "leaderboard", icon: "zap", label: "Papan Peringkat" },
                { id: "rewards", icon: "box", label: "Toko Reward" }
              ]
            }
          ]
        };
      }

      if (r === "partner") {
        return {
          pill: "Portal Mitra / CSO",
          title: "Kapasitas & Akreditasi",
          desc: "Jalur mitra, sertifikasi organisasi & program hibah.",
          milestone: { label: "Status Mitra", title: "Mitra Pelaksana", sub: "Fokus Lokalisasi & LSP" },
          sections: [
            {
              label: "Program Mitra",
              items: [
                { id: "pathways", icon: "route", label: "Jalur Kapasitas Mitra", count: data.prestasi.pathways.length },
                { id: "courses", icon: "grad", label: "Katalog Kursus", count: data.prestasi.courses.length },
                { id: "webinars", icon: "video", label: "Webinar Mitra", count: data.prestasi.webinars.length },
                { id: "resources", icon: "library", label: "Sumber Daya", count: data.prestasi.resources.length }
              ]
            },
            {
              label: "Akreditasi & Hibah",
              items: [
                { id: "cert_org", icon: "award", label: "Sertifikasi Org & LSP" },
                { id: "competency", icon: "zap", label: "Kompetensi Organisasi" },
                { id: "pool_jobs", icon: "users", label: "Program Mitra & Hibah" }
              ]
            },
            {
              label: "Gamifikasi",
              items: [
                { id: "video_game", icon: "video", label: "Video & Game Quizizz", count: window.PRESTASI_GAME?.getSessionsCount?.() || 3 },
                { id: "gamification", icon: "award", label: "Pusat Gamifikasi", count: gBadge },
                { id: "leaderboard", icon: "zap", label: "Papan Peringkat" }
              ]
            }
          ]
        };
      }

      // admin / prestasi_admin / key_user
      const isAdm = ["admin", "prestasi_admin"].includes(r);
      return {
        pill: isAdm ? "Panel Admin LMS" : "Staf Operasional",
        title: isAdm ? "Kendali PRESTASI" : "Portal Staf SCIDN",
        desc: isAdm ? "Kelola kursus, peserta, LSP, audit & gamifikasi." : "Pembelajaran wajib staf, kompetensi & pemantauan.",
        milestone: { label: "Target Milestone", title: "Go-Live: 30 Apr 2027", sub: "Mockup: 10 Feb • BAST: 25 Jun 2027" },
        sections: [
          {
            label: "Pembelajaran",
            items: [
              { id: "dashboard", icon: "home", label: isAdm ? "Dasbor Pengelola" : "Dasbor Staf" },
              { id: "video_game", icon: "video", label: "Video & Game Quizizz", count: window.PRESTASI_GAME?.getSessionsCount?.() || 3 },
              { id: "courses", icon: "grad", label: "Katalog Kursus", count: data.prestasi.courses.length },
              { id: "pathways", icon: "route", label: "Jalur Kapasitas Mitra", count: data.prestasi.pathways.length },
              { id: "webinars", icon: "video", label: "Webinar & Acara", count: data.prestasi.webinars.length },
              { id: "resources", icon: "library", label: "Perpustakaan Sumber Daya", count: data.prestasi.resources.length }
            ]
          },
          {
            label: "Gamifikasi",
            items: [
              { id: "gamification", icon: "award", label: "Pusat Gamifikasi", count: gBadge },
              { id: "leaderboard", icon: "zap", label: "Papan Peringkat" },
              { id: "rewards", icon: "box", label: "Toko Reward" }
            ]
          },
          {
            label: "PRESTASI v5 (LSP & Talenta)",
            items: [
              { id: "competency", icon: "zap", label: "Kompetensi & Kapasitas Org" },
              { id: "cert_org", icon: "award", label: "Sertifikasi Org & LSP" },
              { id: "pool_jobs", icon: "users", label: "Pool Pakar, Lowongan & Mitra" }
            ]
          },
          {
            label: isAdm ? "Administrasi & Audit" : "Pemantauan",
            items: [
              { id: "roadmap", icon: "calendar", label: "Jadwal & Milestone" },
              { id: "governance", icon: "shield", label: "RBAC & Log Audit" },
              ...(isAdm ? [{ id: "admin", icon: "settings", label: "Admin Konten & Peserta" }] : [])
            ]
          }
        ]
      };
    }

    // HUMHUB SIDEBAR PER ROLE
    const openMarket = data.humhub.marketplace.filter((m) => m.status !== "Tercocokkan").length;
    const saStats = window.HUMHUB_SA?.getStats?.() || {};

    if (r === "public") {
      return {
        pill: "HumHub • Publik",
        title: "Belanja & Kirim Cepat",
        desc: "Beli kit darurat & pesan kurir instan untuk masyarakat umum.",
        milestone: { label: "Layanan Umum", title: "Harga Publik Resmi", sub: "GoSend • Lalamove • Multi-Vendor" },
        sections: [
          {
            label: "Layanan Publik",
            items: [
              { id: "market_home", icon: "box", label: "Belanja Kit & Barang", count: saStats.productsCount },
              { id: "cart_orders", icon: "bookmark", label: "Keranjang & Pesanan", count: saStats.cartCount || undefined },
              { id: "logistics", icon: "route", label: "Kirim GoSend / Lalamove", count: saStats.activeShipments || undefined }
            ]
          },
          {
            label: "Informasi Terbuka",
            items: [
              { id: "sitreps", icon: "alert", label: "Info Darurat Publik", count: data.humhub.sitreps.length },
              { id: "community", icon: "msg", label: "Lapor / Umpan Balik" }
            ]
          }
        ]
      };
    }

    if (r === "learner") {
      return {
        pill: "Portal Relawan",
        title: "Belanja & Info Lapangan",
        desc: "Kebutuhan relawan, kurir instan & info situasi terbaru.",
        milestone: { label: "Mode Relawan", title: "Peserta / Relawan", sub: "Akses baca SitRep & belanja kit" },
        sections: [
          {
            label: "Belanja & Kirim",
            items: [
              { id: "market_home", icon: "box", label: "Belanja Kit & Barang", count: saStats.productsCount },
              { id: "cart_orders", icon: "bookmark", label: "Keranjang & Pesanan", count: saStats.cartCount || undefined },
              { id: "logistics", icon: "route", label: "Kirim GoSend / Lalamove", count: saStats.activeShipments || undefined }
            ]
          },
          {
            label: "Info Lapangan",
            items: [
              { id: "sitreps", icon: "alert", label: "SitRep Publik", count: data.humhub.sitreps.length },
              { id: "tools", icon: "library", label: "Panduan & Standar", count: data.humhub.tools.length },
              { id: "community", icon: "msg", label: "Umpan Balik Komunitas" }
            ]
          }
        ]
      };
    }

    if (r === "partner") {
      return {
        pill: "Portal Vendor & Mitra",
        title: "Toko & Kolaborasi",
        desc: "Kelola penjualan barang/kit, pesanan masuk & koordinasi mitra.",
        milestone: { label: "Seller Center", title: "Harga Mitra (−15%)", sub: "Kelola stok & kirim via kurir" },
        sections: [
          {
            label: "Toko & Penjualan",
            items: [
              { id: "vendor_portal", icon: "users", label: "Pusat Toko Vendor", count: saStats.sellerOrdersNew || undefined },
              { id: "market_home", icon: "box", label: "Lihat Marketplace", count: saStats.productsCount },
              { id: "cart_orders", icon: "bookmark", label: "Keranjang & Pesanan", count: saStats.cartCount || undefined },
              { id: "logistics", icon: "route", label: "Kirim GoSend / Lalamove", count: saStats.activeShipments || undefined }
            ]
          },
          {
            label: "Kolaborasi Mitra",
            items: [
              { id: "marketplace", icon: "file", label: "Papan Permintaan Mitra", count: openMarket },
              { id: "sitreps", icon: "alert", label: "SitRep & Darurat", count: data.humhub.sitreps.length },
              { id: "tools", icon: "library", label: "Alat & Standar", count: data.humhub.tools.length },
              { id: "coordination", icon: "users", label: "Forum Klaster", count: data.humhub.clusters.length }
            ]
          }
        ]
      };
    }

    const isAdm = ["admin", "humhub_admin"].includes(r);
    return {
      pill: isAdm ? "Komando HumHub" : "Staf Lapangan",
      title: isAdm ? "Pusat Kendali & Super-App" : "Operasi Lapangan",
      desc: isAdm ? "Market, logistik, vendor, ER 26 mgg & tata kelola penuh." : "SitRep, ER triage, logistik & koordinasi klaster.",
      milestone: { label: "Target Milestone", title: "Go-Live: 17 Jun 2027", sub: "Mockup: 10 Mar • BAST: 30 Jul 2027" },
      sections: [
        {
          label: "Super-App (Market & Kurir)",
          items: [
            { id: "market_home", icon: "box", label: "Belanja Kit & Barang", count: saStats.productsCount },
            { id: "cart_orders", icon: "bookmark", label: "Keranjang & Pesanan", count: saStats.cartCount || undefined },
            { id: "logistics", icon: "route", label: "Kirim GoSend/Lalamove", count: saStats.activeShipments || undefined },
            { id: "vendor_portal", icon: "users", label: "Pusat Supplier & Vendor", count: saStats.vendorsCount }
          ]
        },
        {
          label: "Respons & Koordinasi",
          items: [
            { id: "dashboard", icon: "globe", label: "Dasbor Respons" },
            { id: "sitreps", icon: "alert", label: "Informasi Darurat / SitRep", count: data.humhub.sitreps.length },
            { id: "marketplace", icon: "file", label: "Papan Permintaan Mitra", count: openMarket },
            { id: "tools", icon: "library", label: "Alat & Standar", count: data.humhub.tools.length }
          ]
        },
        {
          label: "Operasional v15 (9 Unit & ER)",
          items: [
            { id: "units", icon: "shield", label: "9 Unit Respons & 14 Hub", count: 9 },
            { id: "er_funnel", icon: "zap", label: "Corong Respons (ER 26 Mgg)" },
            ...(isAdm ? [{ id: "economy", icon: "award", label: "Simulator Investasi" }] : [])
          ]
        },
        {
          label: isAdm ? "Tata Kelola & Audit" : "Kolaborasi & Audit",
          items: [
            { id: "coordination", icon: "users", label: "Koordinasi Aktor & Klaster", count: data.humhub.clusters.length },
            { id: "community", icon: "msg", label: "Keterlibatan Komunitas", count: data.humhub.communityFeedback.length },
            { id: "roadmap", icon: "calendar", label: "Jadwal & Milestone" },
            { id: "governance", icon: "shield", label: "RBAC & Log Audit" },
            ...(isAdm ? [{ id: "admin", icon: "settings", label: "Persetujuan & Admin" }] : [])
          ]
        }
      ]
    };
  }

  function navigate(targetOrHub, maybePage, opts = {}) {
    let page = maybePage;
    if (["prestasi", "humhub", "home"].includes(targetOrHub)) {
      page = maybePage || "dashboard";
    } else if (targetOrHub) {
      page = targetOrHub;
    } else {
      page = "dashboard";
    }
    if (page !== "video_game" && window.PRESTASI_GAME?.stopTimers) {
      window.PRESTASI_GAME.stopTimers();
    }
    state.hub = SITE;
    state.page = page;
    if (!opts.keepPlayer) {
      state.selectedCourseId = null;
      state.selectedModuleId = null;
      state.quizSubmitted = false;
      state.quizAnswers = {};
    }
    closeMobileSidebar();
    const targetHash = page === "dashboard" ? "#dashboard" : `#${page}`;
    if (window.location.hash !== targetHash) {
      history.replaceState(null, "", targetHash);
    }
    render();
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function closeMobileSidebar() {
    document.getElementById("sidebar").classList.remove("open");
    document.getElementById("sidebarBackdrop").classList.remove("open");
  }

  /* --------------------------- Render Shell --------------------------- */
  function renderHeader() {
    const r = getRole();
    const quickNav = document.getElementById("topbarQuickNav");
    if (quickNav) {
      const rl = state.role;
      let quickItems;
      if (IS_PRESTASI) {
        if (rl === "public") quickItems = [{ id: "courses", label: "Kursus" }, { id: "video_game", label: "🎮 Video & Game" }, { id: "webinars", label: "Webinar" }, { id: "leaderboard", label: "Peringkat" }];
        else if (rl === "learner") quickItems = [{ id: "dashboard", label: "Beranda" }, { id: "video_game", label: "🎮 Video & Game" }, { id: "courses", label: "Kursus" }, { id: "gamification", label: "Gamifikasi" }];
        else if (rl === "partner") quickItems = [{ id: "pathways", label: "Jalur Mitra" }, { id: "video_game", label: "🎮 Video & Game" }, { id: "cert_org", label: "Sertifikasi Org" }, { id: "gamification", label: "Gamifikasi" }];
        else if (["admin", "prestasi_admin"].includes(rl)) quickItems = [{ id: "dashboard", label: "Dasbor" }, { id: "video_game", label: "🎮 Game" }, { id: "courses", label: "Kursus" }, { id: "admin", label: "Admin LMS" }];
        else quickItems = [{ id: "dashboard", label: "Dasbor" }, { id: "video_game", label: "🎮 Video & Game" }, { id: "courses", label: "Kursus" }, { id: "gamification", label: "Gamifikasi" }];
      } else {
        if (rl === "public") quickItems = [{ id: "market_home", label: "🛍️ Belanja" }, { id: "cart_orders", label: "🛒 Keranjang" }, { id: "logistics", label: "🚚 Kirim" }, { id: "sitreps", label: "Info Darurat" }];
        else if (rl === "learner") quickItems = [{ id: "market_home", label: "🛍️ Belanja" }, { id: "cart_orders", label: "🛒 Keranjang" }, { id: "logistics", label: "🚚 Kirim" }, { id: "sitreps", label: "SitRep" }];
        else if (rl === "partner") quickItems = [{ id: "vendor_portal", label: "🏪 Toko Vendor" }, { id: "market_home", label: "🛍️ Market" }, { id: "logistics", label: "🚚 Kirim" }, { id: "sitreps", label: "SitRep" }];
        else if (["admin", "humhub_admin"].includes(rl)) quickItems = [{ id: "dashboard", label: "Dasbor" }, { id: "market_home", label: "🛍️ Market" }, { id: "logistics", label: "🚚 Kirim" }, { id: "vendor_portal", label: "🏪 Vendor" }, { id: "admin", label: "Admin" }];
        else quickItems = [{ id: "dashboard", label: "Dasbor" }, { id: "sitreps", label: "SitRep" }, { id: "logistics", label: "🚚 Kirim" }, { id: "market_home", label: "🛍️ Market" }];
      }
      quickNav.innerHTML = quickItems
        .map((q) => `<button class="quick-tab ${state.page === q.id ? "active" : ""}" data-jump="${q.id}">${esc(q.label)}</button>`)
        .join("");
    }

    document.querySelectorAll(".mb-item[data-jump]").forEach((btn) => {
      btn.classList.toggle("active", btn.dataset.jump === state.page);
    });

    document.getElementById("userAvatar").textContent = r.initials;
    document.getElementById("userName").textContent = r.userName;
    document.getElementById("userRoleLabel").textContent = r.label;

    const unread = data.notifications.filter((n) => n.unread).length;
    const badge = document.getElementById("notifBadge");
    badge.textContent = unread;
    badge.hidden = unread === 0;
  }

  function renderNotifications() {
    const list = document.getElementById("notifList");
    if (!data.notifications.length) {
      list.innerHTML = `<div style="padding:18px;text-align:center;color:var(--muted);font-size:12.5px;">Tidak ada notifikasi baru.</div>`;
      return;
    }
    list.innerHTML = data.notifications
      .map(
        (n) => `
      <div class="notif-item ${n.unread ? "unread" : ""}" data-notif-id="${n.id}">
        <span class="notif-dot"></span>
        <div>
          <strong>${esc(n.title)}</strong>
          <p>${esc(n.desc)}</p>
          <small>${esc(n.time)}</small>
        </div>
      </div>`
      )
      .join("");
  }

  function renderSidebar() {
    const cfg = getSidebarConfig();
    const sidebar = document.getElementById("sidebar");
    sidebar.dataset.hub = state.hub;

    document.getElementById("sidebarHead").innerHTML = `
      <span class="sidebar-hub-pill ${state.hub}">${esc(cfg.pill)}</span>
      <h2>${esc(cfg.title)}</h2>
      <p>${esc(cfg.desc)}</p>
    `;

    document.getElementById("sidebarNav").innerHTML = cfg.sections
      .map(
        (sec) => `
      <div class="nav-section-label">${esc(sec.label)}</div>
      ${sec.items
        .map(
          (it) => `
        <button class="nav-item ${state.page === it.id ? "active" : ""}" data-nav-page="${it.id}">
          ${icon(it.icon, 16)}
          <span>${esc(it.label)}</span>
          ${it.count !== undefined ? `<span class="nav-count">${it.count}</span>` : ""}
        </button>`
        )
        .join("")}`
      )
      .join("");

    document.getElementById("sidebarFooter").innerHTML = `
      <div class="milestone-mini">
        <small>${esc(cfg.milestone.label)}</small>
        <strong>${esc(cfg.milestone.title)}</strong>
        <span>${esc(cfg.milestone.sub)}</span>
      </div>
    `;
  }

  function render() {
    renderHeader();
    renderNotifications();
    renderSidebar();

    const container = document.getElementById("viewContainer");
    const allowedPages = roleAllowedPages();
    if (!allowedPages.includes(state.page)) {
      const fallback = defaultPageForRole();
      container.innerHTML = `
        <div class="card" style="max-width:520px;margin:28px auto;text-align:center;padding:34px 26px;">
          <div style="width:52px;height:52px;border-radius:14px;background:var(--warning-soft);color:var(--warning);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px;">${icon("lock", 24)}</div>
          <h2 style="font-size:20px;margin-bottom:8px;">Tampilan Dibatasi Sesuai Peran</h2>
          <p style="font-size:13.5px;color:var(--muted);line-height:1.6;">Halaman ini khusus untuk pengelola/peran lain dan tidak ditampilkan untuk akun <strong>${esc(getRole().label)}</strong>.</p>
          <button class="btn ${IS_PRESTASI ? "btn-prestasi" : "btn-humhub"} mt-16" data-jump="${fallback}">Kembali ke Beranda Saya</button>
        </div>`;
      return;
    }
    if (state.page === "roadmap") {
      container.innerHTML = viewHomeRoadmap();
    } else if (state.page === "governance") {
      container.innerHTML = viewHomeGovernance();
    } else if (IS_PRESTASI) {
      if (state.selectedCourseId) container.innerHTML = viewCoursePlayer();
      else if (state.page === "video_game" && window.PRESTASI_GAME) container.innerHTML = window.PRESTASI_GAME.render();
      else if (["gamification", "leaderboard", "rewards"].includes(state.page) && window.SPARK_EXT) container.innerHTML = window.SPARK_EXT.renderGamification(state.page);
      else if (["competency", "cert_org", "pool_jobs"].includes(state.page) && window.SPARK_EXT) container.innerHTML = window.SPARK_EXT.renderPrestasiExt(state.page);
      else if (state.page === "courses") container.innerHTML = viewPrestasiCourses();
      else if (state.page === "pathways") container.innerHTML = viewPrestasiPathways();
      else if (state.page === "webinars") container.innerHTML = viewPrestasiWebinars();
      else if (state.page === "resources") container.innerHTML = viewPrestasiResources();
      else if (state.page === "admin") container.innerHTML = viewPrestasiAdmin();
      else container.innerHTML = viewPrestasiDashboard();
    } else {
      if (["market_home", "cart_orders", "logistics", "vendor_portal"].includes(state.page) && window.HUMHUB_SA) container.innerHTML = window.HUMHUB_SA.renderPage(state.page);
      else if (["units", "er_funnel", "economy"].includes(state.page) && window.SPARK_EXT) container.innerHTML = window.SPARK_EXT.renderHumhubExt(state.page);
      else if (state.page === "sitreps") container.innerHTML = viewHumhubSitreps();
      else if (state.page === "marketplace") container.innerHTML = viewHumhubMarketplace();
      else if (state.page === "tools") container.innerHTML = viewHumhubTools();
      else if (state.page === "coordination") container.innerHTML = viewHumhubCoordination();
      else if (state.page === "community") container.innerHTML = viewHumhubCommunity();
      else if (state.page === "admin") container.innerHTML = viewHumhubAdmin();
      else container.innerHTML = viewHumhubDashboard();
    }
    container.classList.remove("view-animate");
    void container.offsetWidth;
    container.classList.add("view-animate");
  }

  /* ========================== STANDALONE ROADMAP & GOVERNANCE ========================== */

  function viewHomeRoadmap() {
    const rows = data.milestones || [];
    const cls = IS_PRESTASI ? "pill-prestasi" : "pill-humhub";
    const siteLabel = IS_PRESTASI ? "PRESTASI (LMS)" : "HumHub (Humanitarian Hub)";
    const goLive = IS_PRESTASI ? "Go-Live 30 Apr 2027" : "Go-Live 17 Jun 2027";
    const renderTable = (list) => `
      <div class="table-wrap">
        <table>
          <thead><tr><th>Tahapan Deliverable</th><th>Target Tanggal</th><th>Status</th></tr></thead>
          <tbody>
            ${list
              .map(
                (r) => `
              <tr>
                <td><strong>${esc(r.phase)}</strong></td>
                <td>${esc(r.date)}</td>
                <td><span class="pill-badge ${r.status === "milestone" ? cls : r.status === "active" ? "pill-warning" : r.status === "final" ? "pill-success" : "pill-neutral"}">${r.status === "active" ? "Fokus Saat Ini" : r.status === "milestone" ? "Go-Live" : r.status === "final" ? "BAST" : "Terjadwal"}</span></td>
              </tr>`
              )
              .join("")}
          </tbody>
        </table>
      </div>`;

    return `
      <div class="page-head">
        <div>
          <h1>Jadwal &amp; KPI Milestone — ${siteLabel}</h1>
          <p>Tahapan implementasi resmi termasuk masa stabilisasi pasca-peluncuran selama 2 bulan.</p>
        </div>
        <div class="page-actions">
          <button class="btn ${IS_PRESTASI ? "btn-prestasi" : "btn-humhub"}" data-jump="dashboard">Kembali ke Dasbor</button>
        </div>
      </div>
      ${renderRoadmapGantt()}
      <div class="card mb-16">
        <div class="card-head">
          <h3>${siteLabel}</h3>
          <span class="pill-badge ${cls}">${goLive}</span>
        </div>
        ${renderTable(rows)}
      </div>
      <div class="card">
        <div class="card-head"><h3>Kriteria Kesiapan Rilis (Quality Gate)</h3></div>
        <div class="grid grid-3">
          <div class="notice notice-success"><span>${icon("check", 16)}</span><div><strong>UAT &amp; Cacat:</strong> Notulen UAT ditandatangani; 0 cacat Kritis atau Tinggi terbuka saat peluncuran.</div></div>
          <div class="notice notice-info"><span>${icon("users", 16)}</span><div><strong>Pelatihan &amp; Panduan:</strong> 100% pengguna kunci &amp; admin terlatih dengan panduan Bahasa Indonesia.</div></div>
          <div class="notice notice-warning"><span>${icon("shield", 16)}</span><div><strong>Dokumentasi &amp; TDU:</strong> Kode di repositori SCIDN, SOP admin, ERD &amp; tinjauan keamanan TDU selesai.</div></div>
        </div>
      </div>
    `;
  }

  function renderRbacTable(filterHub = null) {
    const target = filterHub || (IS_PRESTASI ? "PRESTASI" : "HumHub");
    const rows = RBAC_MATRIX.filter((r) => r.hub === target);
    const cls = (v) => (v === "Penuh" ? "perm-yes" : v === "Tidak" ? "perm-no" : "perm-part");
    return `
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Fitur / Tindakan</th>
              <th>Modul</th>
              <th>Admin SCIDN</th>
              <th>Pengguna Utama</th>
              <th>Mitra Pelaksana</th>
              <th>Pengguna Akhir</th>
            </tr>
          </thead>
          <tbody>
            ${rows
              .map(
                (r) => `
              <tr>
                <td><strong>${esc(r.feature)}</strong></td>
                <td><span class="pill-badge ${r.hub === "PRESTASI" ? "pill-prestasi" : "pill-humhub"}">${r.hub}</span></td>
                <td class="${cls(r.admin)}">${esc(r.admin)}</td>
                <td class="${cls(r.key_user)}">${esc(r.key_user)}</td>
                <td class="${cls(r.partner)}">${esc(r.partner)}</td>
                <td class="${cls(r.learner)}">${esc(r.learner)}</td>
              </tr>`
              )
              .join("")}
          </tbody>
        </table>
      </div>`;
  }

  function renderAuditTable() {
    const rows = data.auditLogs || [];
    if (!getRole().canViewAudit) {
      return `<div class="notice notice-warning"><span>${icon("lock", 16)}</span><div>Log audit hanya dapat dilihat oleh <strong>Admin SCIDN</strong> dan <strong>Pengguna Utama (Staf)</strong>.</div></div>`;
    }
    return `
      <div class="table-wrap">
        <table>
          <thead><tr><th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Aktivitas Tercatat</th></tr></thead>
          <tbody>
            ${rows
              .slice(0, 12)
              .map(
                (l) => `
              <tr>
                <td style="white-space:nowrap;color:var(--muted);">${esc(l.time)}</td>
                <td><strong>${esc(l.user)}</strong></td>
                <td><span class="pill-badge ${l.hub === "PRESTASI" ? "pill-prestasi" : l.hub === "HumHub" ? "pill-humhub" : "pill-neutral"}">${esc(l.hub)}</span></td>
                <td>${esc(l.action)}</td>
              </tr>`
              )
              .join("")}
          </tbody>
        </table>
      </div>`;
  }

  function viewHomeGovernance() {
    const siteName = IS_PRESTASI ? "PRESTASI" : "HumHub";
    return `
      <div class="page-head">
        <div>
          <h1>Tata Kelola RBAC, Keamanan &amp; Log Audit — ${siteName}</h1>
          <p>Pengaturan peran pengguna, kepatuhan UU PDP No. 27/2022, serta jejak audit aktivitas di ${siteName}.</p>
        </div>
      </div>
      <div class="card mb-16">
        <div class="card-head"><h3>Matriks Peran dan Izin (${siteName})</h3><span class="pill-badge pill-neutral">Peran aktif: ${esc(getRole().label)}</span></div>
        ${renderRbacTable(siteName)}
      </div>
      <div class="card">
        <div class="card-head"><h3>Log Audit Aktivitas</h3><small>Tersimpan langsung di MySQL</small></div>
        ${renderAuditTable()}
      </div>
    `;
  }

  /* ========================== PRESTASI (LMS) VIEWS ========================== */
  function viewPrestasiDashboard() {
    const courses = data.prestasi.courses;
    const enrolled = courses.filter((c) => c.enrolled);
    const done = courses.filter((c) => c.progress === 100);
    const inProg = enrolled.filter((c) => c.progress > 0 && c.progress < 100);
    const notStarted = Math.max(0, courses.length - enrolled.length);
    const certs = courses.filter((c) => c.quizPassed);
    const rsvpCount = data.prestasi.webinars.filter((w) => w.registered).length;
    const nextWebinar = data.prestasi.webinars[0];
    const avgProg = enrolled.length ? Math.round(enrolled.reduce((s, c) => s + c.progress, 0) / enrolled.length) : 0;
    const weekly = [
      { d: "Sen", h: 1.2 }, { d: "Sel", h: 2.1 }, { d: "Rab", h: 1.5 },
      { d: "Kam", h: 2.8 }, { d: "Jum", h: 1.9 }, { d: "Sab", h: 0.9 }, { d: "Min", h: 0.6 }
    ];
    const maxH = 3.0;

    const gp = window.SPARK_EXT?.getGamification?.()?.profile || data.prestasi?.gamification?.profile;
    const resumeCourse = inProg[0] || courses[1] || courses[0];
    const isAdminView = ["admin", "prestasi_admin"].includes(state.role);
    const isLearnerView = state.role === "learner";

    const roleStrip = isAdminView
      ? `<div class="role-welcome-strip admin">
           <div><strong>🛡️ Panel Kendali Pengelola LMS (${esc(getRole().label)})</strong><div style="font-size:12.5px;color:var(--muted);">Kelola katalog kursus, pantau capaian peserta, verifikasi sertifikat &amp; audit sistem.</div></div>
           <div class="flex-wrap"><button class="btn btn-sm btn-prestasi" data-jump="admin">Buka Admin Konten</button><button class="btn btn-sm" data-jump="governance">Lihat Audit</button></div>
         </div>`
      : isLearnerView
        ? `<div class="role-welcome-strip learner">
             <div><strong>🎓 Halo, ${esc(getRole().userName)}! Selamat Belajar</strong><div style="font-size:12.5px;color:var(--muted);">Lanjutkan modul Anda, lakukan check-in harian, dan kumpulkan XP untuk naik level!</div></div>
             <div class="flex-wrap"><button class="btn btn-sm btn-gold" data-jump="gamification">🔥 Check-In &amp; Misi</button><button class="btn btn-sm" data-jump="rewards">🪙 Toko Reward</button></div>
           </div>`
        : `<div class="role-welcome-strip ${esc(state.role)}">
             <div><strong>👋 Halo, ${esc(getRole().userName)} (${esc(getRole().label)})</strong><div style="font-size:12.5px;color:var(--muted);">Akses pembelajaran, kompetensi, dan gamifikasi sesuai peran Anda.</div></div>
           </div>`;

    return `
      ${roleStrip}
      <section class="hero prestasi">
        <div>
          <span class="hero-kicker">${isAdminView ? "PANEL PENGELOLA • PRESTASI LMS" : isLearnerView ? "RUANG BELAJAR PESERTA" : "PRESTASI • LEARNING MANAGEMENT SYSTEM"}</span>
          <h1>${isAdminView ? "Pusat Kendali Pembelajaran & Sertifikasi" : isLearnerView ? `Ayo Lanjutkan Belajarmu, ${esc(getRole().userName.split(" ")[0])}!` : "Selamat datang di Pusat Pembelajaran SCIDN"}</h1>
          <p>${isAdminView ? "Pantau statistik peserta, kelola katalog kursus, tinjau progres jalur mitra, dan jaga kualitas pelatihan daring." : "Tingkatkan kompetensi melalui modul pembelajaran mandiri, kuis bersertifikat, webinar, serta sistem <strong>Gamifikasi (XP, Level, Streak, Lencana &amp; Reward)</strong>."}</p>
          <div class="hero-actions">
            <button class="btn btn-hero-primary" data-jump="video_game">🎮 Main Video &amp; Game Quizizz</button>
            ${resumeCourse ? `<button class="btn btn-hero-ghost" data-open-course="${resumeCourse.id}">${icon("book", 16)} Lanjutkan Belajar</button>` : ""}
            <button class="btn btn-hero-ghost" data-jump="gamification">🏆 Gamifikasi</button>
            ${isAdminView ? `<button class="btn btn-hero-ghost" data-jump="admin">⚙️ Admin Konten</button>` : ""}
          </div>
        </div>
        <div class="hero-stats-box">
          <div class="hero-stat"><strong>${enrolled.length}</strong><span>Kursus Diikuti</span></div>
          <div class="hero-stat"><strong>${certs.length}</strong><span>Sertifikat Digital</span></div>
          <div class="hero-stat"><strong>${gp ? `Lv.${gp.level}` : rsvpCount}</strong><span>${gp ? `${Number(gp.xp).toLocaleString("id-ID")} XP` : "Webinar Terdaftar"}</span></div>
          <div class="hero-stat"><strong>${gp ? `🔥 ${gp.streakDays}` : data.prestasi.resources.length}</strong><span>${gp ? "Hari Streak Aktif" : "Pustaka Sumber Daya"}</span></div>
        </div>
      </section>

      <div class="grid grid-4 mb-16">
        <div class="kpi-card" style="--kpi-accent:#15803D;">
          <div class="kpi-top"><span>Kursus Selesai</span><span class="kpi-icon" style="background:var(--success-soft);color:var(--success);">${icon("check", 17)}</span></div>
          <div class="kpi-value">${done.length}/${enrolled.length || 1}</div>
          <div class="kpi-sub">Dari kursus yang diikuti</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#0F5FA6;">
          <div class="kpi-top"><span>Sertifikat Terbit</span><span class="kpi-icon" style="background:var(--prestasi-soft);color:var(--prestasi);">${icon("award", 17)}</span></div>
          <div class="kpi-value">${certs.length}</div>
          <div class="kpi-sub">Tersedia unduh/cetak</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#6D28D9;">
          <div class="kpi-top"><span>Jalur Kapasitas</span><span class="kpi-icon" style="background:var(--purple-soft);color:var(--purple);">${icon("route", 17)}</span></div>
          <div class="kpi-value">${data.prestasi.pathways.length}</div>
          <div class="kpi-sub">Rata-rata progres 53%</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#D97706;">
          <div class="kpi-top"><span>Kursus Disimpan</span><span class="kpi-icon" style="background:var(--warning-soft);color:var(--warning);">${icon("bookmark", 17)}</span></div>
          <div class="kpi-value">${courses.filter((c) => c.bookmarked).length}</div>
          <div class="kpi-sub">Tersimpan di MySQL</div>
        </div>
      </div>

      <div class="grid grid-2 mb-16">
        <div class="card">
          <div class="card-head"><h3>Distribusi Progres Belajar</h3><span class="pill-badge pill-prestasi">Ringkasan</span></div>
          <div class="donut-wrap">
            ${renderDonutSVG(
              [
                { value: done.length, color: "#16A34A" },
                { value: inProg.length, color: "#0F5FA6" },
                { value: notStarted, color: "#CBD5E1" }
              ],
              `${avgProg}%`,
              "Progres"
            )}
            <div class="donut-legend">
              <div class="legend-row"><span><span class="legend-dot" style="background:#16A34A;"></span>Selesai</span><strong>${done.length} kursus</strong></div>
              <div class="legend-row"><span><span class="legend-dot" style="background:#0F5FA6;"></span>Sedang berjalan</span><strong>${inProg.length} kursus</strong></div>
              <div class="legend-row"><span><span class="legend-dot" style="background:#CBD5E1;"></span>Belum diikuti</span><strong>${notStarted} kursus</strong></div>
              <div class="legend-row" style="padding-top:6px;border-top:1px solid var(--line);"><span>Total katalog aktif</span><strong>${courses.length} kursus</strong></div>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-head"><h3>Aktivitas Belajar Mingguan (Simulasi)</h3><small>11,0 jam minggu ini</small></div>
          <div class="bar-chart-wrap">
            ${weekly
              .map(
                (w) => `
              <div class="bar-col" title="${w.d}: ${w.h} jam">
                <div class="bar-val">${w.h}j</div>
                <div class="bar-fill" style="height:${Math.max(12, Math.round((w.h / maxH) * 84))}px;"></div>
                <span>${w.d}</span>
              </div>`
              )
              .join("")}
          </div>
        </div>
      </div>

      <div class="grid grid-2-1">
        <div class="card">
          <div class="card-head">
            <h3>Pembelajaran Saya</h3>
            <button class="link-btn" data-jump="prestasi/courses">Katalog lengkap →</button>
          </div>
          <div class="stack">
            ${enrolled
              .map(
                (c) => `
              <div style="border:1px solid var(--line);border-radius:10px;padding:13px;">
                <div class="flex-between" style="gap:10px;">
                  <div>
                    <span class="pill-badge pill-prestasi" style="margin-bottom:5px;">${esc(c.category)}</span>
                    <div style="font-weight:700;font-size:14px;">${esc(c.title)}</div>
                    <div style="font-size:12px;color:var(--muted);margin-top:2px;">${esc(c.code)} • ${esc(c.duration)} • ${esc(c.format)}</div>
                  </div>
                  <button class="btn btn-sm ${c.quizPassed ? "" : "btn-prestasi"}" data-open-course="${c.id}">
                    ${c.quizPassed ? "Tinjau" : "Lanjutkan"}
                  </button>
                </div>
                <div style="margin-top:10px;display:flex;align-items:center;gap:10px;">
                  <div class="progress"><div class="progress-bar ${c.progress === 100 ? "success" : ""}" style="width:${c.progress}%"></div></div>
                  <span style="font-size:12px;font-weight:700;min-width:38px;text-align:right;">${c.progress}%</span>
                </div>
              </div>`
              )
              .join("")}
          </div>
        </div>

        <div class="stack" style="gap:16px;">
          <div class="card">
            <div class="card-head"><h3>Webinar Terdekat</h3><button class="link-btn" data-jump="webinars">Semua →</button></div>
            ${
              nextWebinar
                ? `<span class="pill-badge pill-info">${esc(nextWebinar.type)}</span>
                   <h4 style="margin-top:8px;font-size:14.5px;">${esc(nextWebinar.title)}</h4>
                   <p style="font-size:12.5px;color:var(--muted);margin-top:4px;">${esc(nextWebinar.date)} • ${esc(nextWebinar.time)}</p>
                   <p style="font-size:12.5px;color:var(--ink-2);margin-top:8px;">${esc(nextWebinar.desc)}</p>
                   <button class="btn btn-sm ${nextWebinar.registered ? "" : "btn-prestasi"} mt-12" data-toggle-webinar="${nextWebinar.id}">
                     ${nextWebinar.registered ? "✓ Sudah Terdaftar" : "Daftar Sesi"}
                   </button>`
                : `<p style="font-size:12.5px;color:var(--muted);">Belum ada webinar terjadwal.</p>`
            }
          </div>
          <div class="card">
            <div class="card-head"><h3>Sertifikat Digital Saya</h3></div>
            ${
              certs.length
                ? certs
                    .map(
                      (c) => `
                  <div class="flex-between" style="padding:8px 0;border-bottom:1px solid var(--line);">
                    <div><strong style="font-size:13px;">${esc(c.title)}</strong><div style="font-size:11.5px;color:var(--muted);">Skor Kuis: ${c.quizScore}%</div></div>
                    <button class="btn btn-sm" data-open-cert="${c.id}">${icon("award", 14)} Lihat</button>
                  </div>`
                    )
                    .join("")
                : `<p style="font-size:12.5px;color:var(--muted);">Selesaikan kuis kursus dengan nilai minimal 70% untuk menerbitkan sertifikat.</p>`
            }
          </div>
        </div>
      </div>
    `;
  }

  function viewPrestasiCourses() {
    const cats = ["Semua", "Disimpan", ...new Set(data.prestasi.courses.map((c) => c.category))];
    const q = state.filters.courseQ.trim().toLowerCase();
    const list = data.prestasi.courses.filter((c) => {
      const okCat = state.filters.courseCat === "Semua"
        ? true
        : state.filters.courseCat === "Disimpan"
          ? Boolean(c.bookmarked)
          : c.category === state.filters.courseCat;
      const okQ = !q || c.title.toLowerCase().includes(q) || c.summary.toLowerCase().includes(q) || c.code.toLowerCase().includes(q);
      return okCat && okQ;
    });

    return `
      <div class="page-head">
        <div>
          <h1>Katalog Kursus &amp; Sertifikasi Daring</h1>
          <p>Pilih modul pembelajaran mandiri untuk staf internal, mitra pelaksana, CSO, maupun relawan. Konten pembelajaran disediakan oleh SCIDN sesuai KAK.</p>
        </div>
        ${
          getRole().canManagePrestasi
            ? `<div class="page-actions"><button class="btn btn-prestasi" id="addCourseBtn">${icon("plus", 15)} Tambah Kursus (Admin)</button></div>`
            : ""
        }
      </div>

      <div class="toolbar">
        <input class="input" id="courseSearchInput" type="search" placeholder="Cari judul, kode, atau topik kursus..." value="${esc(state.filters.courseQ)}" />
        <div class="chip-tabs">
          ${cats
            .map(
              (cat) => `<button class="chip-tab prestasi ${state.filters.courseCat === cat ? "active" : ""}" data-course-cat="${esc(cat)}">${esc(cat)}</button>`
            )
            .join("")}
        </div>
      </div>

      ${
        list.length
          ? `<div class="grid grid-3">
          ${list
            .map(
              (c) => `
            <article class="card course-card card-hover">
              <div class="course-banner" style="background:${c.gradient};">
                <div class="flex-between">
                  <span class="pill-badge">${esc(c.category)}</span>
                  <div style="display:flex;align-items:center;gap:6px;">
                    <span class="pill-badge">${esc(c.code)}</span>
                    <button class="bookmark-btn ${c.bookmarked ? "saved" : ""}" data-bookmark-course="${c.id}" title="${c.bookmarked ? "Hapus dari tersimpan" : "Simpan kursus"}" aria-label="Simpan kursus">
                      ${icon("bookmark", 13)}
                    </button>
                  </div>
                </div>
                <span style="font-size:12px;font-weight:700;opacity:0.95;">${esc(c.level)}</span>
              </div>
              <div class="course-body">
                <h3 class="course-title">${esc(c.title)}</h3>
                <p class="course-desc">${esc(c.summary)}</p>
                <div class="course-meta">
                  <span>⏱ ${esc(c.duration)}</span>
                  <span>📘 ${c.modules.length} modul</span>
                  ${c.certificate ? "<span>🎓 Sertifikat</span>" : ""}
                </div>
                ${
                  c.enrolled
                    ? `<div style="margin-top:auto;">
                        <div class="flex-between" style="font-size:11.5px;margin-bottom:4px;"><span>Progres</span><strong>${c.progress}%</strong></div>
                        <div class="progress"><div class="progress-bar ${c.progress === 100 ? "success" : ""}" style="width:${c.progress}%"></div></div>
                      </div>`
                    : ""
                }
              </div>
              <div class="course-footer">
                ${
                  c.quizPassed
                    ? `<button class="btn btn-sm" data-open-cert="${c.id}">${icon("award", 14)} Sertifikat</button>`
                    : `<span style="font-size:12px;color:var(--muted);">${c.enrolled ? "Sedang berjalan" : "Tersedia"}</span>`
                }
                <button class="btn btn-sm btn-prestasi" data-open-course="${c.id}">
                  ${c.enrolled ? (c.progress === 100 ? "Buka Modul" : "Lanjutkan") : "Daftar & Mulai"}
                </button>
              </div>
            </article>`
            )
            .join("")}
        </div>`
          : `<div class="empty-state"><strong>Tidak ada kursus yang sesuai filter.</strong>Coba ubah kata kunci pencarian atau pilih kategori "Semua".</div>`
      }
    `;
  }

  function recalcCourseProgress(course) {
    const done = course.modules.filter((m) => m.done).length;
    course.progress = Math.round((done / course.modules.length) * 100);
  }

  function viewCoursePlayer() {
    const c = data.prestasi.courses.find((x) => String(x.id) === String(state.selectedCourseId));
    if (!c) {
      state.selectedCourseId = null;
      return viewPrestasiCourses();
    }
    if (!state.selectedModuleId || !c.modules.some((m) => String(m.id) === String(state.selectedModuleId))) {
      state.selectedModuleId = c.modules[0].id;
    }
    const m = c.modules.find((x) => String(x.id) === String(state.selectedModuleId));

    const quizHtml = m.isQuiz
      ? `
      <div class="card">
        <div class="card-head">
          <h3>Evaluasi Akhir — Kuis Penilaian</h3>
          <span class="pill-badge ${c.quizPassed ? "pill-success" : "pill-warning"}">${c.quizPassed ? `Lulus (${c.quizScore}%)` : "Nilai Lulus ≥ 70%"}</span>
        </div>
        ${c.quiz
          .map(
            (q, qi) => `
          <div class="quiz-q">
            <strong style="font-size:13.5px;">${qi + 1}. ${esc(q.q)}</strong>
            ${q.opts
              .map((opt, oi) => {
                const checked = state.quizAnswers[qi] === oi;
                let cls = "";
                if (state.quizSubmitted) {
                  if (oi === q.ans) cls = "correct";
                  else if (checked && oi !== q.ans) cls = "wrong";
                }
                return `
                <label class="quiz-opt ${cls}">
                  <input type="radio" name="q_${qi}" value="${oi}" ${checked ? "checked" : ""} data-quiz-q="${qi}" data-quiz-opt="${oi}" />
                  <span>${esc(opt)}</span>
                </label>`;
              })
              .join("")}
          </div>`
          )
          .join("")}
        <div class="flex-between">
          <button class="btn btn-prestasi" id="submitQuizBtn">Kirim Jawaban &amp; Nilai Kuis</button>
          ${c.quizPassed ? `<button class="btn" data-open-cert="${c.id}">${icon("award", 15)} Pratinjau Sertifikat Digital</button>` : ""}
        </div>
      </div>`
      : `
      <div class="player-stage" style="background:${c.gradient};">
        <div class="flex-between">
          <span class="pill-badge" style="background:rgba(255,255,255,0.22);color:#fff;">${esc(m.type)}</span>
          <span style="font-size:12.5px;opacity:0.9;">Durasi: ${esc(m.duration)}</span>
        </div>
        <div>
          <small style="text-transform:uppercase;letter-spacing:0.06em;opacity:0.85;">${esc(c.code)} • Pratinjau Area Materi</small>
          <h2 style="color:#fff;font-size:22px;margin-top:6px;">${esc(m.title)}</h2>
          <p style="color:rgba(255,255,255,0.9);margin-top:8px;max-width:640px;">Placeholder pemutar video/slide/dokumen interaktif. Pada implementasi produksi SPARK, media dihosting pada penyimpanan SCIDN yang dikelola TDU.</p>
        </div>
        <div class="flex-wrap">
          <button class="btn btn-hero-primary btn-sm" id="toggleModuleDoneBtn">
            ${m.done ? "✓ Selesai Dipelajari" : "Tandai Selesai"}
          </button>
          <button class="btn btn-hero-ghost btn-sm" id="simDownloadModuleBtn">${icon("download", 14)} Unduh Ringkasan PDF</button>
        </div>
      </div>
      <div class="card">
        <h3 style="font-size:15px;margin-bottom:8px;">Ringkasan Materi Pembelajaran</h3>
        <p style="font-size:13.5px;color:var(--ink-2);line-height:1.6;">${esc(m.content)}</p>
        <div class="notice notice-info mt-12">
          <span>${icon("shield", 16)}</span>
          <div>Konten ini bersifat <strong>dummy untuk mockup</strong>. Sesuai KAK, seluruh materi, video, pertanyaan kuis, dan referensi final disediakan oleh SCIDN.</div>
        </div>
      </div>`;

    return `
      <div class="page-head">
        <div>
          <button class="btn btn-sm btn-ghost" id="backToCoursesBtn" style="padding-left:0;margin-bottom:6px;">${icon("arrowLeft", 15)} Kembali ke Katalog</button>
          <h1>${esc(c.title)}</h1>
          <p>${esc(c.code)} • ${esc(c.category)} • ${esc(c.duration)} • Progres Anda: <strong>${c.progress}%</strong></p>
        </div>
        <div class="page-actions">
          ${c.quizPassed ? `<button class="btn btn-prestasi" data-open-cert="${c.id}">${icon("award", 15)} Unduh Sertifikat</button>` : ""}
        </div>
      </div>

      <div class="player-layout">
        <div>${quizHtml}</div>
        <div class="card" style="height:fit-content;">
          <div class="card-head"><h3>Daftar Modul</h3><span class="pill-badge pill-prestasi">${c.progress}%</span></div>
          <div class="progress mb-16"><div class="progress-bar ${c.progress === 100 ? "success" : ""}" style="width:${c.progress}%"></div></div>
          <div class="stack">
            ${c.modules
              .map(
                (mod) => `
              <button class="module-list-item ${mod.id === m.id ? "active" : ""}" data-select-module="${mod.id}">
                <span class="module-check ${mod.done ? "done" : ""}">${mod.done ? "✓" : ""}</span>
                <div style="text-align:left;">
                  <div style="font-size:13px;font-weight:600;color:var(--ink);">${esc(mod.title)}</div>
                  <div style="font-size:11.5px;color:var(--muted);">${esc(mod.type)} • ${esc(mod.duration)}</div>
                </div>
              </button>`
              )
              .join("")}
          </div>
        </div>
      </div>
    `;
  }

  function openCertificateModal(courseId) {
    const c = data.prestasi.courses.find((x) => String(x.id) === String(courseId));
    const r = getRole();
    if (!c) return;
    openModal({
      title: "Pratinjau Sertifikat Digital PRESTASI",
      subtitle: "Format contoh sertifikat daring terverifikasi SPARK",
      size: "modal-lg",
      body: `
        <div class="certificate-frame">
          <div class="cert-brand">Save the Children Indonesia • SPARK / PRESTASI LMS</div>
          <h2>SERTIFIKAT PENYELESAIAN</h2>
          <p style="font-size:13px;color:var(--muted);">Dengan ini menyatakan bahwa</p>
          <div class="cert-name">${esc(r.userName)}</div>
          <p style="font-size:13px;color:var(--ink-2);max-width:540px;margin:0 auto;">telah berhasil menyelesaikan program pembelajaran daring dan memenuhi standar evaluasi kelulusan pada modul:</p>
          <h3 style="font-size:18px;color:var(--prestasi);margin-top:10px;">${esc(c.title)}</h3>
          <p style="font-size:12.5px;color:var(--muted);margin-top:4px;">Kode Modul: ${esc(c.code)} • Nilai Akhir: <strong>${c.quizScore ?? 100}%</strong> • Durasi: ${esc(c.duration)}</p>
          <div class="certificate-meta">
            <div><strong>No. Sertifikat</strong><br/>${esc(c.certificateNumber || `PRS/2027/${c.code}/00142`)}</div>
            <div style="text-align:right;"><strong>Penandatangan (Simulasi)</strong><br/>Direktur Operasi Program &amp; Kemanusiaan<br/>Save the Children Indonesia</div>
          </div>
        </div>
      `,
      footer: `
        <button class="btn" data-close-modal="appModal">Tutup</button>
        <button class="btn btn-prestasi" id="printCertBtn">${icon("download", 15)} Cetak / Simpan PDF</button>
      `
    });
    const pb = document.getElementById("printCertBtn");
    if (pb) pb.onclick = () => window.print();
  }

  function viewPrestasiPathways() {
    return `
      <div class="page-head">
        <div>
          <h1>Jalur Penguatan Kapasitas Mitra</h1>
          <p>Rangkaian modul berjenjang untuk mendukung agenda lokalisasi, penilaian kesiapan mitra pelaksana, dan penguatan tim respons darurat.</p>
        </div>
      </div>
      <div class="stack" style="gap:16px;">
        ${data.prestasi.pathways
          .map(
            (pw) => `
          <div class="card">
            <div class="flex-between" style="flex-wrap:wrap;gap:10px;">
              <div>
                <div class="flex-wrap" style="margin-bottom:6px;">
                  <span class="pill-badge pill-prestasi">Jalur Terstruktur</span>
                  <span class="pill-badge pill-neutral">${esc(pw.audience)}</span>
                  <span class="pill-badge pill-neutral">${esc(pw.duration)}</span>
                </div>
                <h3 style="font-size:17px;">${esc(pw.title)}</h3>
                <p style="font-size:13px;color:var(--muted);margin-top:4px;max-width:740px;">${esc(pw.desc)}</p>
              </div>
              <div style="min-width:140px;text-align:right;">
                <div style="font-size:22px;font-weight:800;color:var(--prestasi);">${pw.progress}%</div>
                <div class="progress" style="margin-top:4px;"><div class="progress-bar" style="width:${pw.progress}%"></div></div>
              </div>
            </div>
            <div class="pathway-steps">
              ${pw.steps
                .map(
                  (st, i) => `
                <div class="pathway-step ${st.status}">
                  <div class="pathway-step-num">Tahap ${i + 1} • ${esc(st.duration)}</div>
                  <h4>${esc(st.title)}</h4>
                  <div class="flex-between" style="margin-top:8px;">
                    <span class="pill-badge ${st.status === "done" ? "pill-success" : st.status === "in_progress" ? "pill-info" : "pill-neutral"}">
                      ${st.status === "done" ? "Selesai" : st.status === "in_progress" ? "Berjalan" : st.status === "locked" ? "Prasyarat" : "Berikutnya"}
                    </span>
                    <button class="btn btn-sm" data-open-course="${st.courseId}">Buka</button>
                  </div>
                </div>`
                )
                .join("")}
            </div>
          </div>`
          )
          .join("")}
      </div>
    `;
  }

  function viewPrestasiWebinars() {
    const types = ["Semua", "Webinar Mendatang", "Acara Virtual", "Rekaman Tersedia"];
    const list = data.prestasi.webinars.filter((w) => state.filters.webinarType === "Semua" || w.type === state.filters.webinarType);
    return `
      <div class="page-head">
        <div>
          <h1>Webinar &amp; Acara Virtual</h1>
          <p>Sesi berbagi pengetahuan langsung, klinik tematik, dan rekaman lokakarya bersama tim program serta mitra.</p>
        </div>
      </div>
      <div class="toolbar">
        <div class="chip-tabs">
          ${types
            .map(
              (t) => `<button class="chip-tab prestasi ${state.filters.webinarType === t ? "active" : ""}" data-webinar-type="${esc(t)}">${esc(t)}</button>`
            )
            .join("")}
        </div>
      </div>
      <div class="grid grid-2">
        ${list
          .map(
            (w) => `
          <div class="card card-hover" style="display:flex;flex-direction:column;gap:10px;">
            <div class="flex-between">
              <span class="pill-badge ${w.type === "Rekaman Tersedia" ? "pill-purple" : "pill-info"}">${esc(w.type)}</span>
              <span style="font-size:12px;color:var(--muted);">${esc(w.seats)}</span>
            </div>
            <h3 style="font-size:15.5px;">${esc(w.title)}</h3>
            <p style="font-size:13px;color:var(--muted);">${esc(w.desc)}</p>
            <div style="font-size:12.5px;color:var(--ink-2);background:var(--bg);padding:9px 11px;border-radius:8px;">
              <div>📅 <strong>${esc(w.date)}</strong> • ${esc(w.time)}</div>
              <div>🎙 Pembicara: ${esc(w.speaker)}</div>
            </div>
            <div class="flex-between" style="margin-top:auto;">
              <span style="font-size:12px;color:var(--muted);">${w.registered ? "Anda sudah terdaftar" : w.type === "Rekaman Tersedia" ? "Siap ditonton" : "Kuota tersedia"}</span>
              ${
                w.type === "Rekaman Tersedia"
                  ? `<button class="btn btn-sm btn-prestasi" data-watch-webinar="${w.id}">${icon("video", 14)} Putar Rekaman</button>`
                  : `<button class="btn btn-sm ${w.registered ? "" : "btn-prestasi"}" data-toggle-webinar="${w.id}">${w.registered ? "Batalkan RSVP" : "Daftar Sekarang"}</button>`
              }
            </div>
          </div>`
          )
          .join("")}
      </div>
    `;
  }

  function viewPrestasiResources() {
    const topics = ["Semua", ...new Set(data.prestasi.resources.map((r) => r.topic))];
    const q = state.filters.resQ.trim().toLowerCase();
    const list = data.prestasi.resources.filter((r) => {
      const okT = state.filters.resTopic === "Semua" || r.topic === state.filters.resTopic;
      const okQ = !q || r.title.toLowerCase().includes(q) || r.summary.toLowerCase().includes(q) || r.type.toLowerCase().includes(q);
      return okT && okQ;
    });

    return `
      <div class="page-head">
        <div>
          <h1>Perpustakaan Sumber Daya PRESTASI</h1>
          <p>Repositori pelajaran yang dipetik (<em>lessons learned</em>), praktik terbaik, dan panduan dari pengalaman implementasi SCIDN.</p>
        </div>
      </div>
      <div class="toolbar">
        <input class="input" id="resSearchInput" type="search" placeholder="Cari dokumen, praktik baik, atau topik..." value="${esc(state.filters.resQ)}" />
        <div class="chip-tabs">
          ${topics
            .map(
              (t) => `<button class="chip-tab prestasi ${state.filters.resTopic === t ? "active" : ""}" data-res-topic="${esc(t)}">${esc(t)}</button>`
            )
            .join("")}
        </div>
      </div>
      <div class="grid grid-3">
        ${list
          .map(
            (r) => `
          <div class="card card-hover" style="display:flex;flex-direction:column;gap:9px;">
            <div class="flex-between">
              <span class="pill-badge ${r.type === "Lessons Learned" ? "pill-warning" : r.type === "Praktik Terbaik" ? "pill-success" : "pill-prestasi"}">${esc(r.type)}</span>
              <span style="font-size:11.5px;color:var(--muted);">${esc(r.year)}</span>
            </div>
            <h3 style="font-size:14.5px;">${esc(r.title)}</h3>
            <p style="font-size:12.5px;color:var(--muted);flex:1;">${esc(r.summary)}</p>
            <div class="flex-between" style="padding-top:8px;border-top:1px solid var(--line);">
              <small style="color:var(--muted);">${esc(r.format)}</small>
              <button class="btn btn-sm" data-preview-res="${r.id}">${icon("download", 13)} Unduh</button>
            </div>
          </div>`
          )
          .join("")}
      </div>
    `;
  }

  function viewPrestasiAdmin() {
    const canManage = getRole().canManagePrestasi;
    return `
      <div class="page-head">
        <div>
          <h1>Admin Konten, CRUD Data &amp; Audit — PRESTASI</h1>
          <p>Kelola seluruh data kursus, webinar, sumber daya, sesi Video &amp; Game, reward gamifikasi, serta akun pengguna di MySQL.</p>
        </div>
        ${canManage ? `<button class="btn btn-prestasi" id="addCourseBtn">${icon("plus", 15)} Tambah Kursus</button>` : ""}
      </div>
      ${canManage && window.ADMIN_CRUD ? window.ADMIN_CRUD.renderPrestasi(data) : ""}
      ${
        !canManage
          ? `<div class="notice notice-warning mb-16"><span>${icon("lock", 16)}</span><div>Anda masuk sebagai <strong>${esc(getRole().label)}</strong>. Penambahan/pengelolaan kursus hanya tersedia untuk peran <strong>Admin SCIDN</strong>.</div></div>`
          : ""
      }
      <div class="card mb-16">
        <div class="card-head"><h3>Rekap Progres Peserta (Data Anonim)</h3><span class="pill-badge pill-neutral">UU PDP 27/2022</span></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Peserta</th><th>Organisasi</th><th>Jalur</th><th>Modul</th><th>Skor</th><th>Sertifikat</th></tr></thead>
            <tbody>
              ${data.prestasi.learnerProgress
                .map(
                  (p) => `
                <tr>
                  <td><strong>${esc(p.name)}</strong></td>
                  <td>${esc(p.org)}</td>
                  <td>${esc(p.pathway)}</td>
                  <td>${esc(p.modulesDone)}</td>
                  <td><strong>${esc(p.score)}</strong></td>
                  <td><span class="pill-badge ${p.certStatus === "Terbit" ? "pill-success" : "pill-warning"}">${esc(p.certStatus)}</span></td>
                </tr>`
                )
                .join("")}
            </tbody>
          </table>
        </div>
      </div>
      <div class="card mb-16">
        <div class="card-head"><h3>Matriks Peran &amp; Izin PRESTASI</h3></div>
        ${renderRbacTable("PRESTASI")}
      </div>
      <div class="card">
        <div class="card-head"><h3>Log Audit PRESTASI</h3></div>
        ${renderAuditTable("PRESTASI")}
      </div>
    `;
  }

  /* ========================== HUMHUB VIEWS ========================== */
  function renderIndonesiaMap() {
    const regions = data.humhub.regions;
    const active = regions.find((r) => r.id === state.selectedRegionId) || regions[0];
    return `
      <div class="map-card-body">
        <div class="region-pills">
          ${regions
            .map(
              (r) => `<button class="region-pill ${r.id === active.id ? "active" : ""}" data-select-region="${r.id}"><span style="width:7px;height:7px;border-radius:50%;background:${r.alertColor};display:inline-block;"></span>${esc(r.name.replace(" (Dummy)", ""))}</button>`
            )
            .join("")}
        </div>
        <div class="flex-between" style="margin-bottom:8px;">
          <strong style="font-size:13px;color:var(--ink);">Peta Situasi &amp; Kesiapsiagaan Indonesia (Skematik Dummy)</strong>
          <div class="flex-wrap" style="font-size:11px;color:var(--muted);">
            <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#C81E1E;"></span> Darurat</span>
            <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#EA580C;"></span> Siaga</span>
            <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#D97706;"></span> Waspada</span>
            <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#0D7A66;"></span> Normal</span>
          </div>
        </div>
        <svg class="indo-map-svg" viewBox="0 0 880 370" role="img" aria-label="Peta skematik titik respons Indonesia">
          <defs>
            <linearGradient id="landGrad" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stop-color="#CBE3DF"/>
              <stop offset="100%" stop-color="#B3D4CE"/>
            </linearGradient>
          </defs>
          <!-- Stylized Indonesia Archipelago Silhouette -->
          <g fill="url(#landGrad)" stroke="#8EB7B0" stroke-width="1.5">
            <!-- Sumatra -->
            <path d="M72 95 L138 128 L195 190 L226 248 L206 258 L160 202 L106 146 L62 108 Z"/>
            <!-- Java -->
            <path d="M236 266 L325 276 L395 292 L390 306 L316 294 L232 280 Z"/>
            <!-- Bali / NT / NTT -->
            <path d="M405 294 L444 298 L442 308 L404 304 Z"/>
            <path d="M454 302 L505 308 L544 316 L540 326 L496 318 L452 311 Z"/>
            <!-- Kalimantan -->
            <path d="M312 115 L376 105 L418 134 L424 198 L392 222 L332 216 L296 184 L298 142 Z"/>
            <!-- Sulawesi -->
            <path d="M452 135 L505 138 L508 154 L478 164 L496 206 L480 226 L462 204 L466 175 L446 160 Z"/>
            <!-- Maluku -->
            <path d="M555 152 L578 148 L586 184 L564 192 Z"/>
            <path d="M565 215 L608 214 L610 228 L566 229 Z"/>
            <!-- Papua -->
            <path d="M645 170 L702 182 L755 190 L808 220 L802 276 L732 260 L688 232 L646 205 Z"/>
          </g>
          ${regions
            .map((r) => {
              const sel = r.id === active.id;
              return `
            <g class="map-node" data-select-region="${r.id}">
              ${r.status !== "Normal" ? `<circle cx="${r.x}" cy="${r.y}" r="14" fill="${r.alertColor}" opacity="0.28" class="map-node-pulse"/>` : ""}
              <circle cx="${r.x}" cy="${r.y}" r="${sel ? 11 : 8.5}" fill="${r.alertColor}" stroke="#fff" stroke-width="${sel ? 3 : 2}"/>
              <rect x="${r.x - 42}" y="${r.y + 14}" width="84" height="19" rx="5" fill="#fff" opacity="0.93" stroke="${sel ? r.alertColor : "#CBD5E1"}" stroke-width="${sel ? 1.5 : 1}"/>
              <text x="${r.x}" y="${r.y + 27}" text-anchor="middle" font-size="10" font-weight="700" fill="#17202A">${esc(r.status)}</text>
            </g>`;
            })
            .join("")}
        </svg>
        <div class="map-detail-box">
          <div class="flex-between" style="flex-wrap:wrap;gap:8px;">
            <div>
              <span class="pill-badge" style="background:${active.alertColor}1A;color:${active.alertColor};">${esc(active.status)}</span>
              <strong style="margin-left:6px;font-size:14px;">${esc(active.name)}</strong>
            </div>
            <div style="font-size:12px;color:var(--muted);">Terdampak: <strong>${esc(active.affected)}</strong> • Posko: <strong>${esc(active.shelters)}</strong> • Aktor: <strong>${esc(active.activeActors)}</strong></div>
          </div>
          <p style="font-size:12.5px;color:var(--ink-2);margin-top:7px;">${esc(active.summary)}</p>
          <p style="font-size:12px;color:var(--humhub);margin-top:5px;"><strong>Prioritas Kebutuhan:</strong> ${esc(active.needs)}</p>
        </div>
      </div>
    `;
  }

  function viewHumhubDashboard() {
    const emergencyCount = data.humhub.sitreps.filter((s) => s.level === "Tanggap Darurat").length;
    const siagaCount = data.humhub.sitreps.filter((s) => s.level === "Siaga").length;
    const waspadaCount = data.humhub.sitreps.filter((s) => s.level === "Waspada").length;
    const normalCount = data.humhub.regions.filter((r) => r.status === "Normal").length;
    const latestEmergency = data.humhub.sitreps.find((s) => s.level === "Tanggap Darurat") || data.humhub.sitreps[0];
    const reqCount = data.humhub.marketplace.filter((m) => m.type === "Permintaan" && m.status !== "Tercocokkan").length;
    const offCount = data.humhub.marketplace.filter((m) => m.type === "Penawaran" && m.status !== "Tercocokkan").length;

    return `
      ${
        latestEmergency
          ? `<div class="alert-ticker">
              <div class="alert-ticker-left">
                <span class="mini-pulse"></span>
                <strong>PEMBARUAN DARURAT (${esc(latestEmergency.code)}):</strong>
                <span>${esc(latestEmergency.title)} — ${esc(latestEmergency.affected)}</span>
              </div>
              <button class="btn btn-sm" data-open-sitrep="${latestEmergency.id}">Buka SitRep →</button>
            </div>`
          : ""
      }

      <section class="hero humhub">
        <div>
          <span class="hero-kicker">HumHub • Humanitarian Hub</span>
          <h1>Koordinasi Kesiapsiagaan &amp; Respons Kemanusiaan</h1>
          <p>Ruang kolaborasi, <strong>Super-App belanja kit darurat</strong>, kurir instan <strong>GoSend/Lalamove</strong>, serta <strong>portal supplier &amp; vendor</strong> terpadu.</p>
          <div class="hero-actions">
            <button class="btn btn-hero-primary" data-jump="market_home">🛍️ Belanja Kit &amp; Barang</button>
            <button class="btn btn-hero-ghost" data-jump="logistics">🚚 Kirim GoSend/Lalamove</button>
            <button class="btn btn-hero-ghost" data-jump="sitreps">${icon("alert", 16)} Papan SitRep</button>
          </div>
        </div>
        <div class="hero-stats-box">
          <div class="hero-stat"><strong>${emergencyCount}</strong><span>Tanggap Darurat Aktif</span></div>
          <div class="hero-stat"><strong>${reqCount}</strong><span>Permintaan Terbuka</span></div>
          <div class="hero-stat"><strong>${offCount}</strong><span>Penawaran Tersedia</span></div>
          <div class="hero-stat"><strong>${data.humhub.clusters.length}</strong><span>Klaster Koordinasi</span></div>
        </div>
      </section>

      <div class="grid grid-4 mb-16">
        <div class="kpi-card">
          <div class="kpi-top"><span>Laporan SitRep</span><span class="kpi-icon" style="background:var(--danger-soft);color:var(--danger);">${icon("alert", 17)}</span></div>
          <div class="kpi-value">${data.humhub.sitreps.length}</div>
          <div class="kpi-sub">Termasuk ${emergencyCount} tanggap darurat</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-top"><span>Listing Pasar Digital</span><span class="kpi-icon" style="background:var(--humhub-soft);color:var(--humhub);">${icon("box", 17)}</span></div>
          <div class="kpi-value">${data.humhub.marketplace.length}</div>
          <div class="kpi-sub">Non-transaksi / non-escrow</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-top"><span>Alat &amp; Standar</span><span class="kpi-icon" style="background:var(--info-soft);color:var(--info);">${icon("file", 17)}</span></div>
          <div class="kpi-value">${data.humhub.tools.length}</div>
          <div class="kpi-sub">SOP, CPMS, Sphere, RHA</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-top"><span>Umpan Balik Warga</span><span class="kpi-icon" style="background:var(--warning-soft);color:var(--warning);">${icon("msg", 17)}</span></div>
          <div class="kpi-value">${data.humhub.communityFeedback.length}</div>
          <div class="kpi-sub">Laporan lapangan anonim</div>
        </div>
      </div>

      <div class="grid grid-2-1">
        <div class="card">
          <div class="card-head">
            <h3>Pemantauan Wilayah Respons</h3>
            <small>Klik titik status untuk detail</small>
          </div>
          ${renderIndonesiaMap()}
        </div>

        <div class="stack" style="gap:16px;">
          <div class="card">
            <div class="card-head"><h3>Distribusi Status Wilayah</h3><small>${data.humhub.regions.length} titik pantau</small></div>
            <div class="donut-wrap">
              ${renderDonutSVG(
                [
                  { value: emergencyCount, color: "#C81E1E" },
                  { value: siagaCount, color: "#EA580C" },
                  { value: waspadaCount, color: "#D97706" },
                  { value: normalCount, color: "#0D7A66" }
                ],
                `${data.humhub.regions.length}`,
                "Wilayah",
                110
              )}
              <div class="donut-legend" style="min-width:120px;">
                <div class="legend-row"><span><span class="legend-dot" style="background:#C81E1E;"></span>Darurat</span><strong>${emergencyCount}</strong></div>
                <div class="legend-row"><span><span class="legend-dot" style="background:#EA580C;"></span>Siaga</span><strong>${siagaCount}</strong></div>
                <div class="legend-row"><span><span class="legend-dot" style="background:#D97706;"></span>Waspada</span><strong>${waspadaCount}</strong></div>
                <div class="legend-row"><span><span class="legend-dot" style="background:#0D7A66;"></span>Normal</span><strong>${normalCount}</strong></div>
              </div>
            </div>
          </div>
          <div class="card">
            <div class="card-head"><h3>SitRep Terbaru</h3><button class="link-btn" data-jump="humhub/sitreps">Semua →</button></div>
            <div class="stack">
              ${data.humhub.sitreps
                .slice(0, 3)
                .map(
                  (s) => `
                <div style="border-bottom:1px solid var(--line);padding-bottom:9px;cursor:pointer;" data-open-sitrep="${s.id}">
                  <div class="flex-between">
                    <span class="pill-badge ${s.level === "Tanggap Darurat" ? "pill-danger" : s.level === "Siaga" ? "pill-warning" : "pill-info"}">${esc(s.level)}</span>
                    <small style="color:var(--muted);">${esc(s.code)}</small>
                  </div>
                  <div style="font-weight:700;font-size:13px;margin-top:4px;">${esc(s.title)}</div>
                  <div style="font-size:11.5px;color:var(--muted);margin-top:2px;">${esc(s.date)}</div>
                </div>`
                )
                .join("")}
            </div>
          </div>
          <div class="card">
            <div class="card-head"><h3>Kebutuhan Prioritas</h3><button class="link-btn" data-jump="humhub/marketplace">Pasar →</button></div>
            <div class="stack">
              ${data.humhub.marketplace
                .slice(0, 3)
                .map(
                  (m) => `
                <div style="padding:8px 10px;border:1px solid var(--line);border-radius:8px;">
                  <div class="flex-between">
                    <span class="pill-badge ${m.type === "Permintaan" ? "pill-danger" : "pill-humhub"}">${esc(m.type)}</span>
                    <span style="font-size:11.5px;font-weight:700;color:var(--muted);">${esc(m.urgency)}</span>
                  </div>
                  <div style="font-size:12.5px;font-weight:700;margin-top:4px;">${esc(m.title)}</div>
                  <div style="font-size:11.5px;color:var(--muted);">${esc(m.region)}</div>
                </div>`
                )
                .join("")}
            </div>
          </div>
        </div>
      </div>
    `;
  }

  function viewHumhubSitreps() {
    const levels = ["Semua", "Tanggap Darurat", "Siaga", "Waspada", "Normal"];
    const list = data.humhub.sitreps.filter((s) => state.filters.sitrepLevel === "Semua" || s.level === state.filters.sitrepLevel);
    return `
      <div class="page-head">
        <div>
          <h1>Papan Informasi Darurat &amp; SitRep</h1>
          <p>Berbagi informasi situasi terkini, tingkat peringatan, estimasi terdampak, dan rencana aksi lintas aktor kemanusiaan.</p>
        </div>
        <div class="page-actions">
          <button class="btn btn-humhub" id="addSitrepBtn" ${getRole().canPostSitrep ? "" : "disabled title='Tidak tersedia untuk peran Pengguna Akhir'"}>${icon("plus", 15)} Buat SitRep Baru</button>
        </div>
      </div>
      <div class="toolbar">
        <div class="chip-tabs">
          ${levels
            .map(
              (lv) => `<button class="chip-tab humhub ${state.filters.sitrepLevel === lv ? "active" : ""}" data-sitrep-level="${esc(lv)}">${esc(lv)}</button>`
            )
            .join("")}
        </div>
      </div>
      <div class="grid grid-2">
        ${list
          .map(
            (s) => `
          <article class="card card-hover" style="display:flex;flex-direction:column;gap:9px;">
            <div class="flex-between">
              <span class="pill-badge ${s.level === "Tanggap Darurat" ? "pill-danger" : s.level === "Siaga" ? "pill-warning" : s.level === "Waspada" ? "pill-info" : "pill-success"}">${esc(s.level)}</span>
              <small style="color:var(--muted);font-weight:700;">${esc(s.code)}</small>
            </div>
            <h3 style="font-size:15.5px;">${esc(s.title)}</h3>
            <p style="font-size:13px;color:var(--ink-2);">${esc(s.summary)}</p>
            <div style="font-size:12px;color:var(--muted);background:var(--bg);padding:8px 10px;border-radius:8px;">
              <div><strong>Wilayah:</strong> ${esc(s.region)} • <strong>Klaster:</strong> ${esc(s.cluster)}</div>
              <div><strong>Dampak:</strong> ${esc(s.affected)}</div>
            </div>
            <div class="flex-between" style="margin-top:auto;">
              <small style="color:var(--muted);">${esc(s.date)}</small>
              <button class="btn btn-sm" data-open-sitrep="${s.id}">Detail &amp; Rencana Aksi</button>
            </div>
          </article>`
          )
          .join("")}
      </div>
    `;
  }

  function viewHumhubMarketplace() {
    const q = state.filters.marketQ.trim().toLowerCase();
    const list = data.humhub.marketplace.filter((m) => {
      const okT = state.filters.marketType === "Semua" || m.type === state.filters.marketType;
      const okS = state.filters.marketStatus === "Semua" || m.status === state.filters.marketStatus;
      const okQ = !q || m.title.toLowerCase().includes(q) || m.region.toLowerCase().includes(q) || m.category.toLowerCase().includes(q);
      return okT && okS && okQ;
    });

    const canPost = state.role !== "learner";
    const canApprove = getRole().canApproveMarket;

    return `
      <div class="page-head">
        <div>
          <h1>Pasar Digital Sumber Daya Kemanusiaan</h1>
          <p>Papan pencocokan <strong>Permintaan</strong> dan <strong>Penawaran</strong> bantuan, peralatan, dan personel antar mitra terverifikasi.</p>
        </div>
        <div class="page-actions">
          <button class="btn btn-humhub" id="addMarketBtn" ${canPost ? "" : "disabled title='Hanya untuk Staf/Admin/Mitra'"}>${icon("plus", 15)} Posting Permintaan / Penawaran</button>
        </div>
      </div>

      <div class="notice notice-warning mb-16">
        <span>${icon("alert", 16)}</span>
        <div><strong>Catatan Cakupan KAK:</strong> Pasar digital ini berfokus pada visibilitas dan pencocokan koordinasi sumber daya. <strong>Pembayaran online, layanan escrow, dan logistik pengiriman berada di luar cakupan platform ini.</strong></div>
      </div>

      <div class="toolbar">
        <input class="input" id="marketSearchInput" type="search" placeholder="Cari item bantuan, kategori, atau wilayah..." value="${esc(state.filters.marketQ)}" />
        <select class="select" id="marketTypeSelect">
          <option ${state.filters.marketType === "Semua" ? "selected" : ""}>Semua</option>
          <option ${state.filters.marketType === "Permintaan" ? "selected" : ""}>Permintaan</option>
          <option ${state.filters.marketType === "Penawaran" ? "selected" : ""}>Penawaran</option>
        </select>
        <select class="select" id="marketStatusSelect">
          <option ${state.filters.marketStatus === "Semua" ? "selected" : ""}>Semua</option>
          <option ${state.filters.marketStatus === "Terbuka" ? "selected" : ""}>Terbuka</option>
          <option ${state.filters.marketStatus === "Disetujui" ? "selected" : ""}>Disetujui</option>
          <option ${state.filters.marketStatus === "Menunggu Review" ? "selected" : ""}>Menunggu Review</option>
          <option ${state.filters.marketStatus === "Tercocokkan" ? "selected" : ""}>Tercocokkan</option>
        </select>
      </div>

      <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Jenis</th><th>Sumber Daya</th><th>Wilayah &amp; Pemilik</th><th>Urgensi</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              ${list
                .map(
                  (m) => `
                <tr>
                  <td><span class="pill-badge ${m.type === "Permintaan" ? "pill-danger" : "pill-humhub"}">${esc(m.type)}</span></td>
                  <td>
                    <strong>${esc(m.title)}</strong>
                    <div style="font-size:11.5px;color:var(--muted);">${esc(m.category)} • ${esc(m.qty)}</div>
                  </td>
                  <td>
                    <div>${esc(m.region)}</div>
                    <div style="font-size:11.5px;color:var(--muted);">${esc(m.owner)}</div>
                  </td>
                  <td><span class="pill-badge ${m.urgency === "Tinggi" ? "pill-danger" : m.urgency === "Sedang" ? "pill-warning" : "pill-neutral"}">${esc(m.urgency)}</span></td>
                  <td><span class="pill-badge ${m.status === "Tercocokkan" ? "pill-success" : m.status === "Menunggu Review" ? "pill-warning" : "pill-info"}">${esc(m.status)}</span></td>
                  <td>
                    <div class="flex-wrap">
                      <button class="btn btn-sm" data-open-market="${m.id}">Detail</button>
                      ${
                        canApprove && m.status === "Menunggu Review"
                          ? `<button class="btn btn-sm btn-humhub" data-approve-market="${m.id}">Setujui</button>`
                          : ""
                      }
                      ${
                        canPost && (m.status === "Terbuka" || m.status === "Disetujui")
                          ? `<button class="btn btn-sm" data-match-market="${m.id}">Tandai Cocok</button>`
                          : ""
                      }
                    </div>
                  </td>
                </tr>`
                )
                .join("")}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  function viewHumhubTools() {
    const cats = ["Semua", ...new Set(data.humhub.tools.map((t) => t.category))];
    const list = data.humhub.tools.filter((t) => state.filters.toolCat === "Semua" || t.category === state.filters.toolCat);
    return `
      <div class="page-head">
        <div>
          <h1>Alat &amp; Standar Kemanusiaan</h1>
          <p>Akses terpusat ke SOP respons cepat, standar global (CPMS, Sphere), templat SitRep, dan daftar periksa perlindungan data.</p>
        </div>
      </div>
      <div class="toolbar">
        <div class="chip-tabs">
          ${cats
            .map(
              (c) => `<button class="chip-tab humhub ${state.filters.toolCat === c ? "active" : ""}" data-tool-cat="${esc(c)}">${esc(c)}</button>`
            )
            .join("")}
        </div>
      </div>
      <div class="grid grid-3">
        ${list
          .map(
            (t) => `
          <div class="card card-hover" style="display:flex;flex-direction:column;gap:9px;">
            <div class="flex-between">
              <span class="pill-badge pill-humhub">${esc(t.standard)}</span>
              <small style="color:var(--muted);">${esc(t.version)}</small>
            </div>
            <h3 style="font-size:14.5px;">${esc(t.title)}</h3>
            <p style="font-size:12.5px;color:var(--muted);flex:1;">${esc(t.desc)}</p>
            <div class="flex-between" style="padding-top:8px;border-top:1px solid var(--line);">
              <small style="color:var(--muted);">${esc(t.format)}</small>
              <button class="btn btn-sm" data-download-tool="${t.id}">${icon("download", 13)} Unduh</button>
            </div>
          </div>`
          )
          .join("")}
      </div>
    `;
  }

  function viewHumhubCoordination() {
    return `
      <div class="page-head">
        <div>
          <h1>Koordinasi Aktor &amp; Forum Klaster</h1>
          <p>Direktori klaster aktif, jadwal rapat koordinasi, serta ruang diskusi lintas aktor kemanusiaan dan mitra lokal.</p>
        </div>
        <button class="btn btn-humhub" id="addThreadBtn">${icon("plus", 15)} Topik Diskusi Baru</button>
      </div>

      <div class="grid grid-4 mb-16">
        ${data.humhub.clusters
          .map(
            (cl) => `
          <div class="card">
            <span class="pill-badge pill-humhub">${cl.members} Aktor</span>
            <h3 style="font-size:14px;margin-top:8px;">${esc(cl.name)}</h3>
            <p style="font-size:12px;color:var(--muted);margin-top:4px;">Ketua: ${esc(cl.lead)}</p>
            <div style="font-size:12px;color:var(--ink-2);margin-top:8px;padding-top:8px;border-top:1px solid var(--line);">
              <strong>Rapat:</strong> ${esc(cl.nextMeeting)}<br/>
              <span style="color:var(--muted);">${esc(cl.topic)}</span>
            </div>
          </div>`
          )
          .join("")}
      </div>

      <div class="card">
        <div class="card-head"><h3>Ruang Diskusi Koordinasi</h3><small>Interaktif — tambahkan balasan pada utas di bawah</small></div>
        <div class="stack" style="gap:12px;">
          ${data.humhub.threads
            .map(
              (th) => `
            <div class="thread-item">
              <div class="flex-between" style="flex-wrap:wrap;gap:6px;">
                <span class="pill-badge pill-neutral">${esc(th.cluster)}</span>
                <small style="color:var(--muted);">${esc(th.author)} • ${esc(th.time)}</small>
              </div>
              <h4 style="font-size:14.5px;margin-top:7px;">${esc(th.title)}</h4>
              <p style="font-size:13px;color:var(--ink-2);margin-top:4px;">${esc(th.body)}</p>
              ${th.replies
                .map(
                  (rp) => `
                <div class="thread-reply">
                  <strong>${esc(rp.author)}</strong> <small style="color:var(--muted);">• ${esc(rp.time)}</small>
                  <p style="margin-top:2px;">${esc(rp.text)}</p>
                </div>`
                )
                .join("")}
              <div class="mt-12" style="display:flex;gap:8px;">
                <input class="input" style="flex:1;" type="text" placeholder="Tulis balasan koordinasi..." data-reply-input="${th.id}" />
                <button class="btn btn-sm btn-humhub" data-send-reply="${th.id}">Kirim</button>
              </div>
            </div>`
            )
            .join("")}
        </div>
      </div>
    `;
  }

  function viewHumhubCommunity() {
    const statuses = ["Semua", "Diterima", "Ditindaklanjuti", "Selesai"];
    const list = data.humhub.communityFeedback.filter((f) => state.filters.feedbackStatus === "Semua" || f.status === state.filters.feedbackStatus);
    return `
      <div class="page-head">
        <div>
          <h1>Keterlibatan Komunitas &amp; Laporan Lapangan</h1>
          <p>Menampung suara, kebutuhan, dan umpan balik komunitas secara aman dan anonim selama kesiapsiagaan maupun tanggap darurat.</p>
        </div>
        <button class="btn btn-humhub" id="addFeedbackBtn">${icon("plus", 15)} Kirim Umpan Balik Anonim</button>
      </div>
      <div class="toolbar">
        <div class="chip-tabs">
          ${statuses
            .map(
              (s) => `<button class="chip-tab humhub ${state.filters.feedbackStatus === s ? "active" : ""}" data-fb-status="${esc(s)}">${esc(s)}</button>`
            )
            .join("")}
        </div>
      </div>
      <div class="stack">
        ${list
          .map(
            (f) => `
          <div class="card">
            <div class="flex-between" style="flex-wrap:wrap;gap:6px;">
              <div class="flex-wrap">
                <span class="pill-badge ${f.status === "Selesai" ? "pill-success" : f.status === "Ditindaklanjuti" ? "pill-info" : "pill-warning"}">${esc(f.status)}</span>
                <span class="pill-badge pill-neutral">${esc(f.category)}</span>
                <span class="pill-badge pill-neutral">${esc(f.region)}</span>
              </div>
              <small style="color:var(--muted);">${esc(f.date)}</small>
            </div>
            <p style="font-size:13.5px;color:var(--ink);margin-top:9px;">${esc(f.note)}</p>
            <div style="font-size:12px;color:var(--muted);margin-top:6px;">Sumber: ${esc(f.source)} • Terlindungi sesuai standar UU PDP No. 27/2022</div>
          </div>`
          )
          .join("")}
      </div>
    `;
  }

  function viewHumhubAdmin() {
    const pending = data.humhub.marketplace.filter((m) => m.status === "Menunggu Review");
    return `
      <div class="page-head">
        <div>
          <h1>Tata Kelola, CRUD Data &amp; Log Audit — HumHub</h1>
          <p>Kelola SitRep, permintaan mitra, alat standar, vendor, voucher promo, umpan balik komunitas, akun pengguna &amp; persetujuan.</p>
        </div>
      </div>
      ${getRole().canManageHumhub && window.ADMIN_CRUD ? window.ADMIN_CRUD.renderHumhub(data) : ""}
      <div class="card mb-16">
        <div class="card-head"><h3>Antrean Persetujuan Pasar Digital</h3><span class="pill-badge pill-warning">${pending.length} Menunggu</span></div>
        ${
          pending.length
            ? pending
                .map(
                  (m) => `
              <div class="flex-between" style="padding:10px 0;border-bottom:1px solid var(--line);flex-wrap:wrap;gap:8px;">
                <div>
                  <strong>${esc(m.title)}</strong>
                  <div style="font-size:12px;color:var(--muted);">${esc(m.type)} • ${esc(m.owner)} • ${esc(m.region)}</div>
                </div>
                <button class="btn btn-sm btn-humhub" data-approve-market="${m.id}" ${getRole().canApproveMarket ? "" : "disabled"}>Setujui &amp; Publikasikan</button>
              </div>`
                )
                .join("")
            : `<p style="font-size:13px;color:var(--muted);">Seluruh listing pasar digital telah ditinjau.</p>`
        }
      </div>
      <div class="card mb-16">
        <div class="card-head"><h3>Matriks Peran &amp; Izin HumHub</h3></div>
        ${renderRbacTable("HumHub")}
      </div>
      <div class="card">
        <div class="card-head"><h3>Log Audit HumHub</h3></div>
        ${renderAuditTable("HumHub")}
      </div>
    `;
  }

  /* --------------------------- Modals / Actions --------------------------- */
  function openAddCourseModal() {
    openModal({
      title: "Tambah Kursus Dummy (Simulasi Admin)",
      subtitle: "Menambahkan entri baru ke katalog PRESTASI di sesi browser ini",
      body: `
        <form id="addCourseForm" class="form-grid">
          <div class="form-field full"><label>Judul Kursus</label><input class="input" name="title" required placeholder="Contoh: Kesiapsiagaan Iklim untuk Sekolah Ramah Anak" /></div>
          <div class="form-field"><label>Kode Modul</label><input class="input" name="code" required value="PRS-NEW-101" /></div>
          <div class="form-field"><label>Kategori</label><select class="select" name="category"><option>Pengamanan Anak</option><option>Kemanusiaan</option><option>Lokalisasi &amp; Kemitraan</option><option>Tata Kelola &amp; Digital</option></select></div>
          <div class="form-field"><label>Durasi</label><input class="input" name="duration" value="2,5 Jam" /></div>
          <div class="form-field"><label>Tingkat</label><input class="input" name="level" value="Pemula" /></div>
          <div class="form-field full"><label>Ringkasan Kursus</label><textarea class="textarea" name="summary" required placeholder="Deskripsi singkat tujuan pembelajaran..."></textarea></div>
        </form>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn btn-prestasi" id="saveCourseBtn">Simpan Kursus</button>`
    });
    document.getElementById("saveCourseBtn").onclick = async () => {
      const fd = new FormData(document.getElementById("addCourseForm"));
      const title = String(fd.get("title") || "").trim();
      const summary = String(fd.get("summary") || "").trim();
      if (!title || !summary) {
        toast("Judul dan ringkasan wajib diisi.", "warning");
        return;
      }
      try {
        await api("/api/prestasi/courses", "POST", {
          code: String(fd.get("code") || "PRS-NEW").trim(),
          title,
          category: String(fd.get("category")),
          level: String(fd.get("level") || "Pemula"),
          duration: String(fd.get("duration") || "2 Jam"),
          summary
        });
        await refreshBootstrap();
        closeModal();
        toast("Kursus baru tersimpan ke database MySQL.", "success");
        render();
      } catch (err) {
        toast(err.message, "error");
      }
    };
  }

  function openAddSitrepModal() {
    openModal({
      title: "Terbitkan Laporan Situasi (SitRep) Baru",
      subtitle: "Gunakan data simulasi/anonim tanpa mencantumkan identitas pribadi anak",
      body: `
        <form id="addSitrepForm" class="form-grid">
          <div class="form-field full"><label>Judul SitRep</label><input class="input" name="title" required placeholder="Contoh: Pembaruan Kesiapsiagaan Banjir Wilayah C" /></div>
          <div class="form-field"><label>Wilayah</label><input class="input" name="region" required value="Wilayah Sulawesi Tengah" /></div>
          <div class="form-field"><label>Tingkat Peringatan</label><select class="select" name="level"><option>Waspada</option><option>Siaga</option><option>Tanggap Darurat</option><option>Normal</option></select></div>
          <div class="form-field"><label>Klaster Terkait</label><input class="input" name="cluster" value="Lintas Klaster" /></div>
          <div class="form-field"><label>Estimasi Terdampak</label><input class="input" name="affected" value="— (simulasi)" /></div>
          <div class="form-field full"><label>Ringkasan Situasi</label><textarea class="textarea" name="summary" required placeholder="Ringkasan kondisi lapangan terbaru..."></textarea></div>
          <div class="form-field full"><label>Rencana Aksi / Koordinasi</label><textarea class="textarea" name="actions" placeholder="Langkah tindak lanjut klaster dan kebutuhan prioritas..."></textarea></div>
        </form>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn btn-humhub" id="saveSitrepBtn">Publikasikan SitRep</button>`
    });
    document.getElementById("saveSitrepBtn").onclick = async () => {
      const fd = new FormData(document.getElementById("addSitrepForm"));
      const title = String(fd.get("title") || "").trim();
      const summary = String(fd.get("summary") || "").trim();
      if (!title || !summary) {
        toast("Judul dan ringkasan situasi wajib diisi.", "warning");
        return;
      }
      try {
        const res = await api("/api/humhub/sitreps", "POST", {
          title,
          region: String(fd.get("region") || "Wilayah Dummy"),
          level: String(fd.get("level")),
          cluster: String(fd.get("cluster") || "Lintas Klaster"),
          affected: String(fd.get("affected") || "—"),
          summary,
          actions: String(fd.get("actions") || "Pemantauan dan kaji cepat lanjutan.")
        });
        await refreshBootstrap();
        closeModal();
        toast(`${res.code} tersimpan ke MySQL dan dipublikasikan.`, "success");
        render();
      } catch (err) {
        toast(err.message, "error");
      }
    };
  }

  function openAddMarketModal() {
    openModal({
      title: "Posting Permintaan / Penawaran Sumber Daya",
      subtitle: "Pasar digital non-transaksi (tanpa pembayaran online, escrow, atau pengiriman)",
      body: `
        <form id="addMarketForm" class="form-grid">
          <div class="form-field"><label>Jenis Listing</label><select class="select" name="type"><option>Permintaan</option><option>Penawaran</option></select></div>
          <div class="form-field"><label>Urgensi</label><select class="select" name="urgency"><option>Tinggi</option><option>Sedang</option><option>Rendah</option></select></div>
          <div class="form-field full"><label>Nama Sumber Daya / Bantuan</label><input class="input" name="title" required placeholder="Contoh: 50 Paket Kit Belajar Darurat" /></div>
          <div class="form-field"><label>Kategori</label><select class="select" name="category"><option>Logistik Bantuan</option><option>Pendidikan &amp; CPiE</option><option>Peralatan WASH</option><option>Personel &amp; Relawan</option><option>Hunian &amp; RBS</option></select></div>
          <div class="form-field"><label>Jumlah / Kapasitas</label><input class="input" name="qty" required placeholder="Contoh: 50 Paket" /></div>
          <div class="form-field full"><label>Lokasi / Wilayah</label><input class="input" name="region" required value="Wilayah Sulawesi Tengah" /></div>
          <div class="form-field full"><label>Catatan Koordinasi</label><textarea class="textarea" name="notes" placeholder="Informasi serah terima atau persyaratan verifikasi mitra..."></textarea></div>
        </form>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn btn-humhub" id="saveMarketBtn">Kirim Listing</button>`
    });
    document.getElementById("saveMarketBtn").onclick = async () => {
      const fd = new FormData(document.getElementById("addMarketForm"));
      const title = String(fd.get("title") || "").trim();
      if (!title) {
        toast("Nama sumber daya wajib diisi.", "warning");
        return;
      }
      try {
        const res = await api("/api/humhub/marketplace", "POST", {
          type: String(fd.get("type")),
          urgency: String(fd.get("urgency")),
          title,
          category: String(fd.get("category")),
          qty: String(fd.get("qty") || "1 Unit"),
          region: String(fd.get("region") || "Wilayah Dummy"),
          notes: String(fd.get("notes") || "")
        });
        await refreshBootstrap();
        closeModal();
        toast(`Listing tersimpan di MySQL dengan status "${res.status}".`, "success");
        render();
      } catch (err) {
        toast(err.message, "error");
      }
    };
  }

  function openAddThreadModal() {
    openModal({
      title: "Mulai Topik Diskusi Klaster Baru",
      body: `
        <form id="addThreadForm" class="form-grid">
          <div class="form-field full"><label>Pilih Klaster</label><select class="select" name="cluster">${data.humhub.clusters.map((c) => `<option>${esc(c.name)}</option>`).join("")}</select></div>
          <div class="form-field full"><label>Judul Diskusi</label><input class="input" name="title" required placeholder="Contoh: Jadwal kaji cepat bersama akhir pekan" /></div>
          <div class="form-field full"><label>Pesan</label><textarea class="textarea" name="body" required placeholder="Tuliskan detail koordinasi..."></textarea></div>
        </form>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn btn-humhub" id="saveThreadBtn">Terbitkan Topik</button>`
    });
    document.getElementById("saveThreadBtn").onclick = async () => {
      const fd = new FormData(document.getElementById("addThreadForm"));
      const title = String(fd.get("title") || "").trim();
      const body = String(fd.get("body") || "").trim();
      if (!title || !body) {
        toast("Judul dan pesan wajib diisi.", "warning");
        return;
      }
      try {
        await api("/api/humhub/threads", "POST", {
          cluster: String(fd.get("cluster")),
          title,
          body
        });
        await refreshBootstrap();
        closeModal();
        toast("Topik diskusi tersimpan ke MySQL.", "success");
        render();
      } catch (err) {
        toast(err.message, "error");
      }
    };
  }

  function openAddFeedbackModal() {
    openModal({
      title: "Kirim Umpan Balik Komunitas (Anonim)",
      subtitle: "Identitas pelapor dilindungi sesuai kebijakan Child Safeguarding & UU PDP No. 27/2022",
      body: `
        <form id="addFbForm" class="form-grid">
          <div class="form-field"><label>Wilayah</label><input class="input" name="region" required value="Wilayah Sulawesi Tengah" /></div>
          <div class="form-field"><label>Kategori</label><select class="select" name="category"><option>Fasilitas Anak</option><option>Pendidikan</option><option>WASH &amp; Kesehatan</option><option>Informasi Darurat</option><option>Keamanan Posko</option></select></div>
          <div class="form-field full"><label>Uraian Kebutuhan / Umpan Balik</label><textarea class="textarea" name="note" required placeholder="Tuliskan masukan atau kebutuhan komunitas tanpa data pribadi sensitif..."></textarea></div>
        </form>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn btn-humhub" id="saveFbBtn">Kirim Anonim</button>`
    });
    document.getElementById("saveFbBtn").onclick = async () => {
      const fd = new FormData(document.getElementById("addFbForm"));
      const note = String(fd.get("note") || "").trim();
      if (!note) {
        toast("Uraian umpan balik wajib diisi.", "warning");
        return;
      }
      try {
        await api("/api/humhub/feedback", "POST", {
          region: String(fd.get("region") || "Wilayah Dummy"),
          category: String(fd.get("category")),
          note
        });
        await refreshBootstrap();
        closeModal();
        toast("Terima kasih, umpan balik anonim tersimpan ke MySQL.", "success");
        render();
      } catch (err) {
        toast(err.message, "error");
      }
    };
  }

  function renderGlobalSearch(query) {
    const q = query.trim().toLowerCase();
    const results = [];
    if (IS_PRESTASI) {
      data.prestasi.courses.forEach((c) => {
        if (!q || c.title.toLowerCase().includes(q) || c.category.toLowerCase().includes(q)) {
          results.push({ label: c.title, meta: `PRESTASI • Kursus • ${c.category}`, action: () => { state.selectedCourseId = c.id; navigate("courses", null, { keepPlayer: true }); } });
        }
      });
      data.prestasi.resources.forEach((r) => {
        if (!q || r.title.toLowerCase().includes(q) || r.topic.toLowerCase().includes(q)) {
          results.push({ label: r.title, meta: `PRESTASI • ${r.type}`, action: () => navigate("resources") });
        }
      });
      const gm = window.SPARK_EXT?.getGamification?.();
      if (gm) {
        gm.badges.forEach((b) => {
          if (!q || b.name.toLowerCase().includes(q) || b.category.toLowerCase().includes(q)) {
            results.push({ label: `${b.icon} ${b.name}`, meta: `Gamifikasi • Lencana (${b.unlocked ? "Terbuka" : "Terkunci"})`, action: () => navigate("gamification") });
          }
        });
        gm.rewards.forEach((rw) => {
          if (!q || rw.name.toLowerCase().includes(q)) {
            results.push({ label: `${rw.icon} ${rw.name}`, meta: `Toko Reward • ${rw.costCoins} Koin`, action: () => navigate("rewards") });
          }
        });
      }
    } else {
      const sa = window.HUMHUB_SA?.getData?.();
      if (sa) {
        (sa.products || []).forEach((p) => {
          if (!q || p.name.toLowerCase().includes(q) || p.vendor_name.toLowerCase().includes(q) || p.unit_code.toLowerCase().includes(q)) {
            results.push({ label: `${p.icon} ${p.name}`, meta: `Marketplace • ${p.vendor_name} • Rp ${Number(p.price_idr).toLocaleString("id-ID")}`, action: () => navigate("market_home") });
          }
        });
        (sa.vendors || []).forEach((v) => {
          if (!q || v.store_name.toLowerCase().includes(q) || v.city.toLowerCase().includes(q)) {
            results.push({ label: `${v.logo_emoji} ${v.store_name}`, meta: `Vendor • ${v.vendor_type} (${v.city})`, action: () => navigate("vendor_portal") });
          }
        });
      }
      data.humhub.sitreps.forEach((s) => {
        if (!q || s.title.toLowerCase().includes(q) || s.region.toLowerCase().includes(q)) {
          results.push({ label: s.title, meta: `HumHub • SitRep (${s.level})`, action: () => navigate("sitreps") });
        }
      });
      data.humhub.marketplace.forEach((m) => {
        if (!q || m.title.toLowerCase().includes(q) || m.region.toLowerCase().includes(q)) {
          results.push({ label: m.title, meta: `HumHub • Pasar (${m.type})`, action: () => navigate("marketplace") });
        }
      });
      data.humhub.tools.forEach((t) => {
        if (!q || t.title.toLowerCase().includes(q) || t.standard.toLowerCase().includes(q)) {
          results.push({ label: t.title, meta: `HumHub • Standar (${t.standard})`, action: () => navigate("tools") });
        }
      });
    }

    const box = document.getElementById("globalSearchResults");
    if (!results.length) {
      box.innerHTML = `<div class="empty-state" style="padding:24px;">Tidak ditemukan hasil untuk "${esc(query)}".</div>`;
      return;
    }
    box.innerHTML = results
      .slice(0, 12)
      .map(
        (r, i) => `
      <div class="search-result-item" data-sr-idx="${i}">
        <div><strong>${esc(r.label)}</strong><small>${esc(r.meta)}</small></div>
        <span style="color:var(--muted);">→</span>
      </div>`
      )
      .join("");
    box.querySelectorAll("[data-sr-idx]").forEach((el) => {
      el.onclick = () => {
        closeModal("searchModal");
        results[Number(el.dataset.srIdx)].action();
      };
    });
  }

  /* --------------------------- Event Delegation --------------------------- */
  document.addEventListener("click", (e) => {
    const closeBtn = e.target.closest("[data-close-modal]");
    if (closeBtn) {
      closeModal(closeBtn.dataset.closeModal);
      if (!closeBtn.dataset.jump) return;
    }
    if (e.target.classList.contains("modal-overlay")) {
      e.target.hidden = true;
      return;
    }

    const notifPop = document.getElementById("notifPopover");
    if (!e.target.closest(".notif-wrap") && !notifPop.hidden) {
      notifPop.hidden = true;
    }

    const bmBtn = e.target.closest("[data-bookmark-course]");
    if (bmBtn) {
      const id = bmBtn.dataset.bookmarkCourse;
      api(`/api/prestasi/courses/${id}/bookmark`, "POST")
        .then(async (res) => {
          await refreshBootstrap();
          window.SPARK_EXT?.showAwardToast?.(res.award);
          toast(res.bookmarked ? "Kursus disimpan ke daftar bookmark (MySQL)." : "Kursus dihapus dari daftar tersimpan.", res.bookmarked ? "success" : "");
          render();
        })
        .catch((err) => toast(err.message, "error"));
      return;
    }

    const navItem = e.target.closest("[data-nav-page]");
    if (navItem) {
      navigate(navItem.dataset.navPage);
      return;
    }

    const jumpBtn = e.target.closest("[data-jump]");
    if (jumpBtn) {
      const parts = jumpBtn.dataset.jump.split("/");
      navigate(parts.length > 1 ? parts[1] : parts[0]);
      return;
    }

    const setRoleBtn = e.target.closest("[data-set-role]");
    if (setRoleBtn) {
      toast("Gunakan tombol Keluar di pojok kanan atas untuk berpindah akun login.", "warning");
      return;
    }

    const openCourse = e.target.closest("[data-open-course]");
    if (openCourse) {
      const c = data.prestasi.courses.find((x) => String(x.id) === String(openCourse.dataset.openCourse));
      if (c) {
        const proceed = () => {
          state.selectedCourseId = c.id;
          state.selectedModuleId = c.modules[0]?.id ?? null;
          state.quizAnswers = {};
          state.quizSubmitted = false;
          navigate("prestasi", "courses", { keepPlayer: true });
        };
        if (!c.enrolled) {
          api(`/api/prestasi/courses/${c.id}/enroll`, "POST")
            .then(async (res) => {
              await refreshBootstrap();
              window.SPARK_EXT?.showAwardToast?.(res.award);
              toast(`Berhasil mendaftar di "${c.title}" (MySQL).`, "success");
              proceed();
            })
            .catch((err) => toast(err.message, "error"));
        } else {
          proceed();
        }
      }
      return;
    }

    if (e.target.closest("#backToCoursesBtn")) {
      state.selectedCourseId = null;
      state.selectedModuleId = null;
      render();
      return;
    }

    const selMod = e.target.closest("[data-select-module]");
    if (selMod) {
      state.selectedModuleId = selMod.dataset.selectModule;
      state.quizSubmitted = false;
      render();
      return;
    }

    if (e.target.closest("#toggleModuleDoneBtn")) {
      const c = data.prestasi.courses.find((x) => String(x.id) === String(state.selectedCourseId));
      const m = c?.modules.find((x) => String(x.id) === String(state.selectedModuleId));
      if (c && m) {
        api(`/api/prestasi/courses/${c.id}/modules/${m.id}/toggle`, "POST")
          .then(async (res) => {
            await refreshBootstrap();
            const updated = data.prestasi.courses.find((x) => String(x.id) === String(c.id));
            const um = updated?.modules.find((x) => String(x.id) === String(m.id));
            window.SPARK_EXT?.showAwardToast?.(res.award);
            toast(um?.done ? "Modul ditandai selesai (MySQL)!" : "Status modul diperbarui.", "success");
            render();
          })
          .catch((err) => toast(err.message, "error"));
      }
      return;
    }

    if (e.target.closest("#simDownloadModuleBtn")) {
      toast("Simulasi unduh ringkasan modul PDF (berkas dummy).", "success");
      return;
    }

    if (e.target.closest("#submitQuizBtn")) {
      const c = data.prestasi.courses.find((x) => String(x.id) === String(state.selectedCourseId));
      if (!c) return;
      api(`/api/prestasi/courses/${c.id}/quiz`, "POST", { answers: state.quizAnswers })
        .then(async (res) => {
          state.quizSubmitted = true;
          await refreshBootstrap();
          window.SPARK_EXT?.showAwardToast?.(res.award);
          if (res.passed) {
            toast(`Selamat! Skor Anda ${res.score}%. Sertifikat ${res.certificateNumber} diterbitkan!`, "success");
          } else {
            toast(`Skor Anda ${res.score}% (minimum 70%). Silakan coba kembali.`, "warning");
          }
          render();
        })
        .catch((err) => toast(err.message, "error"));
      return;
    }

    const certBtn = e.target.closest("[data-open-cert]");
    if (certBtn) {
      openCertificateModal(certBtn.dataset.openCert);
      return;
    }

    const catBtn = e.target.closest("[data-course-cat]");
    if (catBtn) {
      state.filters.courseCat = catBtn.dataset.courseCat;
      render();
      return;
    }

    const wbTypeBtn = e.target.closest("[data-webinar-type]");
    if (wbTypeBtn) {
      state.filters.webinarType = wbTypeBtn.dataset.webinarType;
      render();
      return;
    }

    const wbToggle = e.target.closest("[data-toggle-webinar]");
    if (wbToggle) {
      const id = wbToggle.dataset.toggleWebinar;
      api(`/api/prestasi/webinars/${id}/toggle`, "POST")
        .then(async (res) => {
          await refreshBootstrap();
          window.SPARK_EXT?.showAwardToast?.(res.award);
          toast(res.registered ? "Pendaftaran webinar berhasil dikonfirmasi (MySQL)." : "Pendaftaran webinar dibatalkan.", "success");
          render();
        })
        .catch((err) => toast(err.message, "error"));
      return;
    }

    const watchWb = e.target.closest("[data-watch-webinar]");
    if (watchWb) {
      const w = data.prestasi.webinars.find((x) => String(x.id) === String(watchWb.dataset.watchWebinar));
      if (w) {
        openModal({
          title: w.title,
          subtitle: `Rekaman Sesi Virtual • ${w.time}`,
          body: `<div class="player-stage" style="min-height:190px;margin:0;"><span class="pill-badge" style="background:rgba(255,255,255,0.2);color:#fff;width:fit-content;">Simulasi Pemutar Rekaman</span><div><h3 style="color:#fff;">${esc(w.speaker)}</h3><p style="margin-top:6px;">${esc(w.desc)}</p></div></div>`,
          footer: `<button class="btn" data-close-modal="appModal">Tutup</button>`
        });
      }
      return;
    }

    const resTopicBtn = e.target.closest("[data-res-topic]");
    if (resTopicBtn) {
      state.filters.resTopic = resTopicBtn.dataset.resTopic;
      render();
      return;
    }

    const previewRes = e.target.closest("[data-preview-res]");
    if (previewRes) {
      const r = data.prestasi.resources.find((x) => String(x.id) === String(previewRes.dataset.previewRes));
      if (r) toast(`Simulasi mengunduh "${r.title}" (${r.format}).`, "success");
      return;
    }

    const selRegion = e.target.closest("[data-select-region]");
    if (selRegion) {
      state.selectedRegionId = selRegion.dataset.selectRegion;
      render();
      return;
    }

    const srLv = e.target.closest("[data-sitrep-level]");
    if (srLv) {
      state.filters.sitrepLevel = srLv.dataset.sitrepLevel;
      render();
      return;
    }

    const openSr = e.target.closest("[data-open-sitrep]");
    if (openSr) {
      const s = data.humhub.sitreps.find((x) => String(x.id) === String(openSr.dataset.openSitrep));
      if (s) {
        openModal({
          title: `${s.code} — ${s.title}`,
          subtitle: `${s.region} • ${s.date} • ${s.author}`,
          body: `
            <div class="stack">
              <div class="flex-wrap">
                <span class="pill-badge ${s.level === "Tanggap Darurat" ? "pill-danger" : s.level === "Siaga" ? "pill-warning" : "pill-info"}">${esc(s.level)}</span>
                <span class="pill-badge pill-neutral">Klaster: ${esc(s.cluster)}</span>
                <span class="pill-badge pill-neutral">${esc(s.affected)}</span>
              </div>
              <div><strong>Ringkasan Situasi</strong><p style="font-size:13.5px;color:var(--ink-2);margin-top:4px;">${esc(s.summary)}</p></div>
              <div style="background:var(--humhub-soft);padding:12px;border-radius:10px;border:1px solid #B7E4DA;">
                <strong style="color:var(--humhub);">Rencana Aksi &amp; Koordinasi</strong>
                <p style="font-size:13px;color:var(--ink-2);margin-top:4px;">${esc(s.actions)}</p>
              </div>
            </div>`,
          footer: `<button class="btn" data-close-modal="appModal">Tutup</button>`
        });
      }
      return;
    }

    const openMk = e.target.closest("[data-open-market]");
    if (openMk) {
      const m = data.humhub.marketplace.find((x) => String(x.id) === String(openMk.dataset.openMarket));
      if (m) {
        openModal({
          title: m.title,
          subtitle: `${m.type} • ${m.category} • ${m.qty}`,
          body: `
            <div class="stack">
              <div class="flex-wrap">
                <span class="pill-badge ${m.type === "Permintaan" ? "pill-danger" : "pill-humhub"}">${esc(m.type)}</span>
                <span class="pill-badge pill-neutral">Urgensi: ${esc(m.urgency)}</span>
                <span class="pill-badge pill-info">${esc(m.status)}</span>
              </div>
              <p style="font-size:13px;"><strong>Wilayah:</strong> ${esc(m.region)}<br/><strong>Pengusul:</strong> ${esc(m.owner)}<br/><strong>Tanggal:</strong> ${esc(m.date)}</p>
              <p style="font-size:13px;color:var(--ink-2);background:var(--bg);padding:10px 12px;border-radius:8px;">${esc(m.notes)}</p>
              <div class="notice notice-warning"><span>${icon("alert", 15)}</span><div>Tidak ada transaksi keuangan atau logistik pengiriman di dalam platform. Silakan lanjutkan koordinasi serah terima bersama klaster terkait.</div></div>
            </div>`,
          footer: `<button class="btn" data-close-modal="appModal">Tutup</button>`
        });
      }
      return;
    }

    const approveMk = e.target.closest("[data-approve-market]");
    if (approveMk) {
      const id = approveMk.dataset.approveMarket;
      api(`/api/humhub/marketplace/${id}/approve`, "POST")
        .then(async () => {
          await refreshBootstrap();
          toast("Listing disetujui di MySQL.", "success");
          render();
        })
        .catch((err) => toast(err.message, "error"));
      return;
    }

    const matchMk = e.target.closest("[data-match-market]");
    if (matchMk) {
      const id = matchMk.dataset.matchMarket;
      api(`/api/humhub/marketplace/${id}/match`, "POST")
        .then(async () => {
          await refreshBootstrap();
          toast("Sumber daya ditandai tercocokkan di MySQL.", "success");
          render();
        })
        .catch((err) => toast(err.message, "error"));
      return;
    }

    const toolCat = e.target.closest("[data-tool-cat]");
    if (toolCat) {
      state.filters.toolCat = toolCat.dataset.toolCat;
      render();
      return;
    }

    const dlTool = e.target.closest("[data-download-tool]");
    if (dlTool) {
      const t = data.humhub.tools.find((x) => String(x.id) === String(dlTool.dataset.downloadTool));
      if (t) toast(`Simulasi mengunduh "${t.title}" (${t.format}).`, "success");
      return;
    }

    const sendReply = e.target.closest("[data-send-reply]");
    if (sendReply) {
      const thId = sendReply.dataset.sendReply;
      const input = document.querySelector(`[data-reply-input="${thId}"]`);
      const text = input?.value.trim();
      if (!text) {
        toast("Tuliskan balasan terlebih dahulu.", "warning");
        return;
      }
      api(`/api/humhub/threads/${thId}/reply`, "POST", { body: text })
        .then(async () => {
          await refreshBootstrap();
          toast("Balasan berhasil disimpan ke MySQL.", "success");
          render();
        })
        .catch((err) => toast(err.message, "error"));
      return;
    }

    const fbSt = e.target.closest("[data-fb-status]");
    if (fbSt) {
      state.filters.feedbackStatus = fbSt.dataset.fbStatus;
      render();
      return;
    }

    const notifItem = e.target.closest("[data-notif-id]");
    if (notifItem) {
      const n = data.notifications.find((x) => String(x.id) === String(notifItem.dataset.notifId));
      if (n) {
        api(`/api/notifications/${n.id}/read`, "POST").catch(() => {});
        n.unread = false;
        document.getElementById("notifPopover").hidden = true;
        navigate(n.hub);
      }
      return;
    }

    if (e.target.closest("#addCourseBtn")) return openAddCourseModal();
    if (e.target.closest("#addSitrepBtn")) return openAddSitrepModal();
    if (e.target.closest("#addMarketBtn")) return openAddMarketModal();
    if (e.target.closest("#addThreadBtn")) return openAddThreadModal();
    if (e.target.closest("#addFeedbackBtn")) return openAddFeedbackModal();

    if (e.target.closest("#showScopeModalBtn")) {
      const title = IS_PRESTASI ? "Cakupan & Kepatuhan — PRESTASI LMS" : "Cakupan & Kepatuhan — HumHub";
      const desc = IS_PRESTASI
        ? "Katalog kursus mandiri, evaluasi kuis, sertifikasi digital & LSP, jalur kapasitas mitra, webinar, perpustakaan sumber daya, serta sistem Gamifikasi (XP, Level, Streak, Misi, Lencana, Toko Reward & Papan Peringkat)."
        : "Peta skematik respons wilayah Indonesia, papan informasi darurat/SitRep, pasar digital sumber daya non-transaksi, alat & standar (CPMS/Sphere/SOP), 9 Unit Respons & 14 Hub, Corong ER 26 Minggu, forum klaster, dan keterlibatan komunitas anonim.";
      openModal({
        title,
        subtitle: "Save the Children Indonesia • Laravel + MySQL",
        body: `
          <div class="stack">
            <p style="font-size:13px;color:var(--ink-2);line-height:1.6;">${desc}</p>
            <div class="notice notice-info"><span>${icon("shield", 16)}</span><div>Seluruh data bersifat dummy/anonim sesuai <strong>UU PDP No. 27/2022</strong> &amp; kebijakan <strong>Child Safeguarding</strong>.</div></div>
          </div>`,
        footer: `<button class="btn" data-jump="roadmap" data-close-modal="appModal">Lihat Jadwal Milestone</button><button class="btn btn-primary" data-close-modal="appModal">Tutup</button>`
      });
      return;
    }
  });

  document.addEventListener("change", (e) => {
    if (e.target.id === "roleSelect") {
      const nextRole = e.target.value;
      api("/api/role", "POST", { role: nextRole })
        .then(async () => {
          await refreshBootstrap();
          if (window.SPARK_EXT && window.SPARK_EXT.load) await window.SPARK_EXT.load();
          toast(`Beralih peran simulasi ke: ${getRole().label}`, "success");
          render();
        })
        .catch((err) => toast(err.message, "error"));
    } else if (e.target.id === "marketTypeSelect") {
      state.filters.marketType = e.target.value;
      render();
    } else if (e.target.id === "marketStatusSelect") {
      state.filters.marketStatus = e.target.value;
      render();
    } else if (e.target.dataset.quizQ !== undefined) {
      state.quizAnswers[Number(e.target.dataset.quizQ)] = Number(e.target.dataset.quizOpt);
    }
  });

  document.addEventListener("input", (e) => {
    if (e.target.id === "courseSearchInput") {
      state.filters.courseQ = e.target.value;
      const pos = e.target.selectionStart;
      render();
      const el = document.getElementById("courseSearchInput");
      if (el) { el.focus(); el.setSelectionRange(pos, pos); }
    } else if (e.target.id === "resSearchInput") {
      state.filters.resQ = e.target.value;
      const pos = e.target.selectionStart;
      render();
      const el = document.getElementById("resSearchInput");
      if (el) { el.focus(); el.setSelectionRange(pos, pos); }
    } else if (e.target.id === "marketSearchInput") {
      state.filters.marketQ = e.target.value;
      const pos = e.target.selectionStart;
      render();
      const el = document.getElementById("marketSearchInput");
      if (el) { el.focus(); el.setSelectionRange(pos, pos); }
    } else if (e.target.id === "globalSearchInput") {
      renderGlobalSearch(e.target.value);
    }
  });

  /* Static Header Controls */
  document.getElementById("brandLink").onclick = (e) => {
    e.preventDefault();
    navigate(defaultPageForRole());
  };
  document.getElementById("mobileMenuBtn").onclick = () => {
    document.getElementById("sidebar").classList.toggle("open");
    document.getElementById("sidebarBackdrop").classList.toggle("open");
  };
  document.getElementById("sidebarBackdrop").onclick = closeMobileSidebar;

  document.getElementById("notifBtn").onclick = (e) => {
    e.stopPropagation();
    const pop = document.getElementById("notifPopover");
    pop.hidden = !pop.hidden;
  };
  document.getElementById("markReadBtn").onclick = () => {
    api("/api/notifications/read-all", "POST")
      .then(() => {
        data.notifications.forEach((n) => (n.unread = false));
        renderHeader();
        renderNotifications();
        toast("Semua notifikasi ditandai dibaca.");
      })
      .catch((err) => toast(err.message, "error"));
  };

  const openSearch = () => {
    const m = document.getElementById("searchModal");
    m.hidden = false;
    const inp = document.getElementById("globalSearchInput");
    inp.value = "";
    renderGlobalSearch("");
    setTimeout(() => inp.focus(), 40);
  };
  document.getElementById("globalSearchBtn").onclick = openSearch;
  const mobileSearchBtn = document.getElementById("mobileSearchBtn");
  if (mobileSearchBtn) mobileSearchBtn.onclick = openSearch;

  /* Theme Toggle (Light / Dark) — isolated per website */
  const THEME_KEY = `theme_${SITE}`;
  function applyTheme(theme) {
    document.documentElement.setAttribute("data-theme", theme);
    const sun = document.getElementById("themeIconSun");
    const moon = document.getElementById("themeIconMoon");
    if (sun && moon) {
      sun.hidden = theme === "dark";
      moon.hidden = theme !== "dark";
    }
    try { localStorage.setItem(THEME_KEY, theme); } catch {}
  }
  const savedTheme = (() => {
    try { return localStorage.getItem(THEME_KEY); } catch { return null; }
  })();
  applyTheme(savedTheme || "light");
  const themeBtn = document.getElementById("themeToggleBtn");
  if (themeBtn) {
    themeBtn.onclick = () => {
      const next = document.documentElement.getAttribute("data-theme") === "dark" ? "light" : "dark";
      applyTheme(next);
      toast(`Tema diubah ke mode ${next === "dark" ? "Gelap" : "Terang"}.`);
    };
  }

  /* Copy Deep-Link */
  const copyLinkBtn = document.getElementById("copyLinkBtn");
  if (copyLinkBtn) {
    copyLinkBtn.onclick = () => {
      const url = window.location.href;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(() => toast("Tautan halaman disalin ke clipboard!", "success")).catch(() => toast(url));
      } else {
        toast("Salin tautan dari address bar browser.");
      }
    };
  }

  /* Scroll to top */
  const scrollBtn = document.getElementById("scrollTopBtn");
  window.addEventListener("scroll", () => {
    if (scrollBtn) scrollBtn.hidden = window.scrollY < 260;
  });
  if (scrollBtn) scrollBtn.onclick = () => window.scrollTo({ top: 0, behavior: "smooth" });
  const footerTopBtn = document.getElementById("footerTopBtn");
  if (footerTopBtn) footerTopBtn.onclick = () => window.scrollTo({ top: 0, behavior: "smooth" });
  document.addEventListener("keydown", (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
      e.preventDefault();
      openSearch();
    } else if (e.key === "Escape") {
      closeModal("searchModal");
      closeModal("appModal");
      document.getElementById("notifPopover").hidden = true;
    }
  });

  /* Parse Initial Hash */
  async function initRoute() {
    const hash = window.location.hash.replace(/^#/, "");
    if (hash) {
      const parts = hash.split("/");
      const p = parts.length > 1 ? parts[1] : parts[0];
      if (p && !["home", "prestasi", "humhub"].includes(p)) {
        state.page = p;
      }
    }
    try {
      await refreshBootstrap();
      const hash = window.location.hash.replace(/^#/, "");
      const parts = hash ? hash.split("/") : [];
      const hashPage = parts.length > 1 ? parts[1] : parts[0];
      if (!hashPage || ["home", "prestasi", "humhub"].includes(hashPage)) {
        state.page = defaultPageForRole();
      }
      if (window.SPARK_EXT && window.SPARK_EXT.load) {
        await window.SPARK_EXT.load();
      }
      if (IS_PRESTASI && window.PRESTASI_GAME && window.PRESTASI_GAME.load) {
        await window.PRESTASI_GAME.load();
      }
      if (!IS_PRESTASI && window.HUMHUB_SA && window.HUMHUB_SA.load) {
        await window.HUMHUB_SA.load();
      }
      render();
    } catch (err) {
      document.getElementById("viewContainer").innerHTML = `
        <div class="notice notice-danger">
          <span>!</span>
          <div><strong>Gagal memuat data dari Laravel/MySQL:</strong> ${esc(err.message)}</div>
        </div>`;
    }
  }

  window.SPARK_CORE = { api, esc, toast, openModal, closeModal, render, refreshBootstrap, navigate, getRole, icon, getData: () => data };
  initRoute();
})();
