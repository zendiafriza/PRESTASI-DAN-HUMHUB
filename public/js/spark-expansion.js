/* ==========================================================================
   Extension Module — PRESTASI v5 + Gamifikasi & HumHub v15
   Standalone per website (window.APP_SITE) • Laravel + MySQL (/api/expansion)
   ========================================================================== */

(function () {
  "use strict";

  let extData = null;
  const ex = {
    selectedHubCode: "JKT",
    selectedPool: "tal",
    econSeg: "N",
    econUnit: "Semua",
    invFund: 120,
    invLocal: 50,
    invPartner: 30,
    questFilter: "Semua",
    badgeFilter: "Semua"
  };

  const ORG_DOCS = [
    "Akta dan pengesahan badan hukum",
    "Laporan keuangan dua tahun terakhir",
    "Kebijakan safeguarding dan kode etik",
    "Kebijakan antifraud",
    "Struktur organisasi dan dewan",
    "Laporan program"
  ];

  const CERT_STEPS = ["Pendaftaran", "Asesmen mandiri", "Unggah dokumen", "Visitasi asesor", "Keputusan komite", "Surveilans"];
  const ER_CHECKS = [
    ["kode_hub", "Kode respons dan lokasi Hub"],
    ["day_zero", "Day 0 ditetapkan"],
    ["jna_bnpb", "JNA & data resmi BNPB/BPBD terlampir"],
    ["kontak", "Kontak utama diisi"],
    ["mitra_porsi", "Mitra 1–6 & porsi mitra 25–40%"],
    ["due_diligence", "Due diligence, PSEAH, safeguarding mitra"],
    ["keamanan", "Asesmen keamanan lokasi"],
    ["vendor_harga", "Harga satuan divalidasi penawaran vendor"],
    ["kurs_usd", "Kurs perencanaan IDR 17.500/USD disepakati"]
  ];

  const core = () => window.SPARK_CORE;
  const esc = (s) => core().esc(s);
  const rp = (n) => "Rp " + Math.round(Number(n || 0)).toLocaleString("id-ID");
  const fm = (n) => {
    n = Number(n || 0);
    if (n >= 1e9) return "Rp " + (n / 1e9).toFixed(2).replace(".", ",") + " M";
    if (n >= 1e6) return "Rp " + (n / 1e6).toFixed(1).replace(".", ",") + " jt";
    return rp(n);
  };

  async function load() {
    extData = await core().api("/api/expansion");
    updateHeaderGami();
  }

  function getGamification() {
    return extData?.gamification || null;
  }

  function setGamification(g) {
    if (!g) return;
    if (!extData) extData = {};
    extData.gamification = g;
    updateHeaderGami();
  }

  function updateHeaderGami() {
    const pill = document.getElementById("headerGamiPill");
    if (!pill || !extData?.gamification?.profile) return;
    const p = extData.gamification.profile;
    pill.hidden = false;
    const lvl = document.getElementById("hdrGamiLvl");
    const xp = document.getElementById("hdrGamiXp");
    const st = document.getElementById("hdrGamiStreak");
    const co = document.getElementById("hdrGamiCoins");
    if (lvl) lvl.textContent = `Lv.${p.level}`;
    if (xp) xp.textContent = Number(p.xp).toLocaleString("id-ID");
    if (st) st.textContent = p.streakDays;
    if (co) co.textContent = Number(p.coins).toLocaleString("id-ID");
  }

  function showAwardToast(award) {
    if (!award) return;
    const parts = [];
    if (award.xpAwarded > 0) parts.push(`+${award.xpAwarded} XP`);
    if (award.coinsAwarded > 0) parts.push(`+${award.coinsAwarded} Koin`);
    if (award.leveledUp) parts.push(`NAIK LEVEL ${award.level}! 🎉`);
    if (parts.length) core().toast(parts.join(" • "), "xp");
    if (Array.isArray(award.unlockedBadges)) {
      award.unlockedBadges.forEach((b) => {
        core().toast(`Lencana Terbuka: ${b.icon} ${b.name} (+${b.xp} XP)`, "xp");
      });
    }
  }

  /* ===================== 1. GAMIFIKASI PRESTASI ===================== */
  function renderGamification(page) {
    const g = getGamification();
    if (!g) return `<div class="card">Memuat data Gamifikasi PRESTASI dari MySQL...</div>`;
    if (page === "leaderboard") return viewLeaderboard(g);
    if (page === "rewards") return viewRewards(g);
    return viewGamificationHub(g);
  }

  function viewGamificationHub(g) {
    const p = g.profile;
    const quests = g.quests.filter((q) => ex.questFilter === "Semua" || q.type === ex.questFilter);
    const readyCount = g.quests.filter((q) => q.completed && !q.claimed).length;
    const badgeCats = ["Semua", ...new Set(g.badges.map((b) => b.category))];
    const badges = g.badges.filter((b) => ex.badgeFilter === "Semua" || b.category === ex.badgeFilter);

    return `
      <section class="gami-hero">
        <div>
          <span class="hero-kicker">Pusat Gamifikasi PRESTASI • Peringkat #${p.rank || "-"}</span>
          <h1>Level ${p.level} — ${esc(p.equippedTitle)}</h1>
          <p style="color:rgba(255,255,255,0.92);font-size:13.5px;margin-top:6px;">
            Total <strong>${Number(p.xp).toLocaleString("id-ID")} XP</strong> •
            ${p.level >= 10 ? "Level Maksimal Tercapai!" : `${Number(p.xpToNext).toLocaleString("id-ID")} XP lagi menuju <strong>Lv.${p.nextLevel} (${esc(p.nextTitle)})</strong>`}
          </p>
          <div class="gami-xp-track" aria-label="Progres Level XP">
            <div class="gami-xp-fill" style="width:${p.progressPct}%;"></div>
          </div>
          <div class="flex-between" style="font-size:12px;color:rgba(255,255,255,0.85);margin-top:6px;">
            <span>${Number(p.currentMinXp).toLocaleString("id-ID")} XP</span>
            <span>${p.progressPct}%</span>
            <span>${Number(p.nextLevelXp).toLocaleString("id-ID")} XP</span>
          </div>
          <div class="hero-actions">
            <button class="btn btn-hero-primary" data-jump="leaderboard">🏆 Papan Peringkat</button>
            <button class="btn btn-hero-ghost" data-jump="rewards">🪙 Toko Reward (${Number(p.coins).toLocaleString("id-ID")} Koin)</button>
          </div>
        </div>
        <div class="streak-card">
          <div class="streak-flame">🔥</div>
          <div class="streak-num">${p.streakDays} Hari</div>
          <div class="streak-sub">Streak Belajar Aktif • Rekor Terbaik: ${p.bestStreak} hari</div>
          ${
            p.checkedInToday
              ? `<button class="btn btn-hero-ghost" style="width:100%;" disabled>✓ Check-In Hari Ini Selesai</button>`
              : `<button class="btn btn-gold" style="width:100%;" id="gamiCheckInBtn">Check-In Harian (+25 XP, +10 Koin)</button>`
          }
          <div style="font-size:11px;color:rgba(255,255,255,0.82);margin-top:8px;">Bonus +50 XP &amp; +20 Koin setiap kelipatan 7 hari berturut-turut!</div>
        </div>
      </section>

      <div class="grid grid-4 mb-16">
        <div class="kpi-card" style="--kpi-accent:#0F5FA6;">
          <div class="kpi-top"><span>Total XP</span><span style="font-size:18px;">⚡</span></div>
          <div class="kpi-value">${Number(p.xp).toLocaleString("id-ID")}</div>
          <div class="kpi-sub">Level ${p.level} (${esc(p.title)})</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#D97706;">
          <div class="kpi-top"><span>Saldo Koin Belajar</span><span style="font-size:18px;">🪙</span></div>
          <div class="kpi-value">${Number(p.coins).toLocaleString("id-ID")}</div>
          <div class="kpi-sub">Tukar di Toko Reward</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#15803D;">
          <div class="kpi-top"><span>Lencana Terbuka</span><span style="font-size:18px;">🏅</span></div>
          <div class="kpi-value">${p.unlockedBadgesCount}/${p.totalBadgesCount}</div>
          <div class="kpi-sub">Koleksi pencapaian PRESTASI</div>
        </div>
        <div class="kpi-card" style="--kpi-accent:#EA580C;">
          <div class="kpi-top"><span>Misi Siap Klaim</span><span style="font-size:18px;">🎯</span></div>
          <div class="kpi-value">${readyCount}</div>
          <div class="kpi-sub">Peringkat #${p.rank || "-"} dari ${g.leaderboard.length} peserta</div>
        </div>
      </div>

      <div class="grid grid-2-1 mb-16">
        <div class="card">
          <div class="card-head">
            <h3>Misi Harian &amp; Mingguan</h3>
            <div class="chip-tabs">
              ${["Semua", "harian", "mingguan"]
                .map(
                  (f) =>
                    `<button class="chip-tab prestasi ${ex.questFilter === f ? "active" : ""}" data-gami-qfilter="${f}">${f === "Semua" ? "Semua" : f === "harian" ? "Harian" : "Mingguan"}</button>`
                )
                .join("")}
            </div>
          </div>
          <div class="grid grid-2" style="gap:10px;">
            ${quests
              .map((q) => {
                const pct = Math.min(100, Math.round((q.progress / Math.max(1, q.target)) * 100));
                const stateCls = q.claimed ? "claimed" : q.completed ? "ready" : "";
                return `
                <div class="quest-card ${stateCls}">
                  <div class="flex-between">
                    <span class="pill-badge ${q.type === "harian" ? "pill-info" : "pill-purple"}">${q.type === "harian" ? "Harian" : "Mingguan"}</span>
                    <span class="quest-reward-tag">+${q.xpReward} XP • +${q.coinReward} 🪙</span>
                  </div>
                  <h4 style="font-size:14px;">${esc(q.title)}</h4>
                  <p style="font-size:12px;color:var(--muted);flex:1;">${esc(q.description)}</p>
                  <div>
                    <div class="flex-between" style="font-size:11.5px;margin-bottom:4px;">
                      <span>Progres</span>
                      <strong>${q.progress}/${q.target}</strong>
                    </div>
                    <div class="progress"><div class="progress-bar ${q.completed ? "success" : ""}" style="width:${pct}%"></div></div>
                  </div>
                  ${
                    q.claimed
                      ? `<button class="btn btn-sm" disabled>✓ Hadiah Diklaim</button>`
                      : q.completed
                        ? `<button class="btn btn-sm btn-gold" data-gami-claim="${q.id}">Klaim Hadiah →</button>`
                        : `<button class="btn btn-sm btn-ghost" disabled>Selesaikan tugas untuk klaim</button>`
                  }
                </div>`;
              })
              .join("")}
          </div>
        </div>

        <div class="card">
          <div class="card-head"><h3>Riwayat XP &amp; Koin</h3><small>Tersimpan di MySQL</small></div>
          ${
            g.recentLogs.length
              ? g.recentLogs
                  .map(
                    (l) => `
                <div class="xp-log-row">
                  <div>
                    <div style="font-weight:600;color:var(--ink);">${esc(l.description)}</div>
                    <small style="color:var(--muted);">${esc(l.time)}</small>
                  </div>
                  <div style="text-align:right;">
                    ${l.xp > 0 ? `<div class="xp-gain">+${l.xp} XP</div>` : ""}
                    ${l.coins > 0 ? `<div class="xp-gain" style="font-size:11px;color:var(--warning);">+${l.coins} 🪙</div>` : l.coins < 0 ? `<div class="xp-spend">${l.coins} 🪙</div>` : ""}
                  </div>
                </div>`
                  )
                  .join("")
              : `<p style="font-size:12.5px;color:var(--muted);">Belum ada aktivitas gamifikasi tercatat.</p>`
          }
        </div>
      </div>

      <div class="card">
        <div class="card-head">
          <h3>Koleksi Lencana (Badges)</h3>
          <div class="chip-tabs">
            ${badgeCats
              .map((c) => `<button class="chip-tab prestasi ${ex.badgeFilter === c ? "active" : ""}" data-gami-bfilter="${esc(c)}">${esc(c)}</button>`)
              .join("")}
          </div>
        </div>
        <div class="badge-grid">
          ${badges
            .map(
              (b) => `
            <div class="badge-card ${b.unlocked ? "unlocked" : "locked"}">
              <div class="badge-emoji" style="${b.unlocked ? `background:${b.color}20;border:2px solid ${b.color};` : ""}">${b.icon}</div>
              <strong style="font-size:14px;">${esc(b.name)}</strong>
              <span class="pill-badge ${b.unlocked ? "pill-success" : "pill-neutral"}" style="margin:0 auto;">
                ${b.unlocked ? `✓ Terbuka${b.unlockedAt ? ` • ${esc(b.unlockedAt)}` : ""}` : "Terkunci"}
              </span>
              <p style="font-size:12px;color:var(--muted);">${esc(b.description)}</p>
              <small style="font-weight:700;color:var(--prestasi);">Bonus +${b.xpReward} XP &amp; +10 Koin</small>
            </div>`
            )
            .join("")}
        </div>
      </div>
    `;
  }

  function viewLeaderboard(g) {
    const lb = g.leaderboard;
    const top1 = lb[0];
    const top2 = lb[1];
    const top3 = lb[2];

    const podiumCard = (row, cls, medal) => {
      if (!row) return `<div></div>`;
      return `
        <div class="podium-card ${cls}">
          <div class="podium-medal">${medal}</div>
          <div class="podium-avatar">${esc(row.initials)}</div>
          <strong style="font-size:15px;">${esc(row.name)} ${row.isMe ? `<span class="pill-badge pill-prestasi">Anda</span>` : ""}</strong>
          <div style="font-size:12px;color:var(--prestasi);font-weight:700;margin-top:2px;">${esc(row.title)}</div>
          <div style="font-size:20px;font-weight:800;margin-top:8px;">${Number(row.xp).toLocaleString("id-ID")} <small style="font-size:12px;color:var(--muted);">XP</small></div>
          <div style="font-size:11.5px;color:var(--muted);margin-top:4px;">Lv.${row.level} • 🔥 ${row.streak} hr • 🏅 ${row.badges}</div>
        </div>`;
    };

    return `
      <div class="page-head">
        <div>
          <h1>Papan Peringkat Pembelajar PRESTASI</h1>
          <p>Peringkat dihitung secara langsung dari total XP dan streak belajar aktif yang tersimpan di MySQL.</p>
        </div>
        <button class="btn btn-prestasi" data-jump="gamification">← Kembali ke Pusat Gamifikasi</button>
      </div>

      <div class="leader-podium">
        ${podiumCard(top2, "rank-2", "🥈")}
        ${podiumCard(top1, "rank-1", "🥇")}
        ${podiumCard(top3, "rank-3", "🥉")}
      </div>

      <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Peringkat</th><th>Peserta</th><th>Gelar Profil</th><th>Level</th><th>Total XP</th><th>Streak</th><th>Lencana</th></tr>
            </thead>
            <tbody>
              ${lb
                .map(
                  (r) => `
                <tr class="leader-row ${r.isMe ? "me" : ""}">
                  <td><strong>#${r.rank}</strong></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                      <span class="avatar avatar-prestasi" style="width:32px;height:32px;font-size:11px;">${esc(r.initials)}</span>
                      <div>
                        <strong>${esc(r.name)}</strong> ${r.isMe ? `<span class="pill-badge pill-prestasi">Anda</span>` : ""}
                        <div style="font-size:11.5px;color:var(--muted);">${esc(r.org || "")}</div>
                      </div>
                    </div>
                  </td>
                  <td><span class="pill-badge pill-neutral">${esc(r.title)}</span></td>
                  <td><strong>Lv.${r.level}</strong></td>
                  <td><strong style="color:var(--prestasi);">${Number(r.xp).toLocaleString("id-ID")} XP</strong></td>
                  <td>🔥 ${r.streak} hari</td>
                  <td>🏅 ${r.badges}</td>
                </tr>`
                )
                .join("")}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  function viewRewards(g) {
    const p = g.profile;
    return `
      <div class="page-head">
        <div>
          <h1>Toko Reward Koin Belajar</h1>
          <p>Tukarkan koin yang Anda kumpulkan dari check-in harian, penyelesaian modul, kuis, dan misi untuk gelar profil &amp; fasilitas eksklusif.</p>
        </div>
        <div class="flex-wrap">
          <span class="coin-pill" style="font-size:14px;padding:7px 14px;">🪙 Saldo: ${Number(p.coins).toLocaleString("id-ID")} Koin</span>
          <button class="btn" data-jump="gamification">← Pusat Gamifikasi</button>
        </div>
      </div>

      <div class="reward-grid">
        ${g.rewards
          .map((rw) => {
            const canAfford = p.coins >= rw.costCoins;
            const isEquipped = rw.unlockTitle && p.equippedTitle === rw.unlockTitle;
            return `
            <div class="reward-card">
              <div class="flex-between">
                <div class="reward-icon">${rw.icon}</div>
                <span class="pill-badge pill-neutral">${esc(rw.category)}</span>
              </div>
              <h3 style="font-size:15.5px;">${esc(rw.name)}</h3>
              <p style="font-size:12.5px;color:var(--muted);flex:1;">${esc(rw.description)}</p>
              <div class="flex-between" style="font-size:12px;">
                <span class="coin-pill">🪙 ${rw.costCoins} Koin</span>
                <span style="color:var(--muted);">Sisa stok: ${rw.stock}</span>
              </div>
              ${
                rw.redeemed
                  ? rw.unlockTitle
                    ? isEquipped
                      ? `<button class="btn btn-sm" disabled>✓ Gelar Sedang Dipakai</button>`
                      : `<button class="btn btn-sm btn-prestasi" data-gami-equip="${esc(rw.unlockTitle)}">Pakai Gelar Ini</button>`
                    : `<button class="btn btn-sm" disabled>✓ Sudah Ditukar</button>`
                  : `<button class="btn btn-sm ${canAfford ? "btn-gold" : ""}" data-gami-redeem="${rw.id}" ${!canAfford || rw.stock <= 0 ? "disabled" : ""}>${!canAfford ? "Koin Belum Cukup" : rw.stock <= 0 ? "Stok Habis" : "Tukar Koin →"}</button>`
              }
            </div>`;
          })
          .join("")}
      </div>
    `;
  }

  /* ===================== 2. HUMHUB v15 VIEWS ===================== */
  function renderHumhubExt(page) {
    if (!extData?.hhv15) return `<div class="card">Memuat data HumHub v15 dari MySQL...</div>`;
    if (page === "er_funnel") return viewHumhubErFunnel();
    if (page === "economy") return viewHumhubEconomy();
    return viewHumhubUnitsAndHubs();
  }

  function viewHumhubUnitsAndHubs() {
    const units = extData.hhv15.units;
    const hubs = extData.hhv15.hubs;
    const selHub = hubs.find((h) => h.code === ex.selectedHubCode) || hubs[0];
    const proj = (lon, lat) => [((Number(lon) - 94) * 20).toFixed(1), ((7.8 - Number(lat)) * 20).toFixed(1)];
    const tierCol = ["#FF6A3D", "#0D9488", "#64748B", "#F59E0B"];
    const links = [["JKT", "MDN"], ["JKT", "SBY"], ["SBY", "MKS"], ["MKS", "MND"], ["MKS", "JPR"], ["JPR", "TMK"], ["JPR", "SRG"]];
    const hubMap = {};
    hubs.forEach((h) => (hubMap[h.code] = h));

    return `
      <div class="page-head">
        <div>
          <h1>9 Unit Respons &amp; Peta Jaringan 14 Hub Nasional</h1>
          <p>Setiap unit respons beroperasi melalui <strong>3 modalitas</strong> (Bergerak, Sementara, Digital) dengan <strong>model hybrid 60–75% dikelola langsung</strong> dan <strong>25–40% Implementing Partner</strong>.</p>
        </div>
      </div>

      <div class="grid grid-2-1 mb-16">
        <div class="card">
          <div class="card-head"><h3>Peta Jaringan Hub (Koordinat Lintang/Bujur)</h3><small>Klik titik hub untuk detail</small></div>
          <div class="map-card-body">
            <svg viewBox="0 0 1000 370" class="indo-map-svg" role="img" aria-label="Peta 14 hub Humanitarian Hub">
              <g fill="#B3D4CE" stroke="#7AAEA5" stroke-width="1.2">
                <path d="M26,44L106,86L188,162L236,252L222,272L148,214L96,121L32,62Z"/>
                <path d="M224,291L316,294L409,312L409,324L304,311L234,292Z"/>
                <path d="M409,319L518,326L652,335L606,358L456,334Z"/>
                <path d="M313,115L418,57L498,50L499,136L438,236L336,216L299,144Z"/>
                <path d="M452,135L520,136L580,147L535,184L576,262L508,260L498,212L514,160Z"/>
                <path d="M740,174L812,186L940,208L940,338L856,252L764,216Z"/>
              </g>
              ${links
                .map(([a, b]) => {
                  const ha = hubMap[a], hb = hubMap[b];
                  if (!ha || !hb) return "";
                  const [x1, y1] = proj(ha.lon, ha.lat), [x2, y2] = proj(hb.lon, hb.lat);
                  return `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="#475569" stroke-width="1.3" stroke-dasharray="5 5" opacity="0.65"/>`;
                })
                .join("")}
              ${hubs
                .map((h) => {
                  const [cx, cy] = proj(h.lon, h.lat);
                  const r = h.tier === 0 ? 10 : h.tier === 1 ? 7.5 : 5.5;
                  const sel = h.code === selHub.code;
                  return `<g class="map-node" data-ex-hub="${esc(h.code)}">
                    ${sel ? `<circle cx="${cx}" cy="${cy}" r="16" fill="${tierCol[h.tier]}" opacity="0.25" class="map-node-pulse"/>` : ""}
                    <circle cx="${cx}" cy="${cy}" r="${r}" fill="${tierCol[h.tier]}" stroke="#fff" stroke-width="${sel ? 3 : 1.5}"/>
                    ${h.tier !== 2 || sel ? `<text x="${cx}" y="${Number(cy) + r + 12}" text-anchor="middle" font-size="10.5" font-weight="700" fill="var(--ink)">${esc(h.name)}</text>` : ""}
                  </g>`;
                })
                .join("")}
            </svg>
          </div>
        </div>

        <div class="card">
          <div class="card-head">
            <h3>${esc(selHub.name)}</h3>
            <span class="pill-badge pill-humhub">${esc(selHub.tier_label)}</span>
          </div>
          <p style="font-size:13px;font-weight:700;color:var(--ink);">${esc(selHub.role_title)}</p>
          <p style="font-size:12.5px;color:var(--muted);margin-top:4px;"><strong>Cakupan:</strong> ${esc(selHub.coverage)}</p>
          <p style="font-size:12.5px;color:var(--ink-2);margin-top:6px;">${esc(selHub.functions)}</p>
          <div class="grid grid-3 mt-12" style="gap:8px;text-align:center;">
            <div style="background:var(--surface-2);padding:8px;border-radius:8px;"><strong>${selHub.provinces_count}</strong><div style="font-size:11px;color:var(--muted);">Provinsi</div></div>
            <div style="background:var(--surface-2);padding:8px;border-radius:8px;"><strong>${selHub.partners_count}</strong><div style="font-size:11px;color:var(--muted);">Mitra</div></div>
            <div style="background:var(--surface-2);padding:8px;border-radius:8px;"><strong>${selHub.vendors_count}</strong><div style="font-size:11px;color:var(--muted);">Vendor</div></div>
          </div>
          <div class="region-pills mt-12">
            ${hubs.slice(0, 8).map((h) => `<button class="region-pill ${h.code === selHub.code ? "active" : ""}" data-ex-hub="${esc(h.code)}">${esc(h.name)}</button>`).join("")}
          </div>
        </div>
      </div>

      <div class="grid grid-2">
        ${units
          .map(
            (u) => `
          <div class="card">
            <div class="flex-between">
              <div style="display:flex;align-items:center;gap:9px;">
                <span style="font-size:24px;">${u.icon}</span>
                <div>
                  <h3 style="font-size:15px;">${esc(u.name)}</h3>
                  <small style="color:var(--muted);">${esc(u.english_name)} • ${esc(u.standards)}</small>
                </div>
              </div>
              <span class="pill-badge ${u.status === "Aktif" ? "pill-success" : "pill-warning"}">${esc(u.status)}</span>
            </div>
            <p style="font-size:12.5px;color:var(--ink-2);margin-top:8px;">${esc(u.description)}</p>
            <div class="mod-grid">
              <div class="mod-tile"><strong>🚐 Bergerak</strong>${esc(u.modalities.M || "")}</div>
              <div class="mod-tile"><strong>⛺ Sementara</strong>${esc(u.modalities.T || "")}</div>
              <div class="mod-tile"><strong>📱 Digital</strong>${esc(u.modalities.D || "")}</div>
            </div>
            <div class="mt-12">
              <div class="flex-between" style="font-size:12px;margin-bottom:4px;">
                <span>Dikelola langsung: <strong>${u.self_pct}%</strong></span>
                <span>Implementing Partner: <strong>${100 - u.self_pct}%</strong></span>
              </div>
              <div class="hybrid-bar"><i style="width:${u.self_pct}%;background:#0D7A66;"></i><i style="width:${100 - u.self_pct}%;background:#2563EB;"></i></div>
              <div class="slider-row humhub-range" style="border:0;padding:4px 0 0;">
                <small style="color:var(--muted);">Atur porsi langsung (60–75%)</small>
                <input type="range" min="60" max="75" value="${u.self_pct}" data-ex-unit-slider="${esc(u.code)}" />
                <span class="range-label">${u.self_pct}%</span>
              </div>
            </div>
            ${u.note ? `<div class="notice notice-info mt-12"><div>${esc(u.note)}</div></div>` : ""}
          </div>`
          )
          .join("")}
      </div>
    `;
  }

  function viewHumhubErFunnel() {
    const signals = extData.hhv15.signals;
    const decls = extData.hhv15.declarations;
    const scoreOf = (g) => (g.affected >= 10000 ? 2 : g.affected >= 3000 ? 1 : 0) + (g.displaced >= 1000 ? 1 : 0) + (g.schools_damaged ? 1 : 0) + (g.gov_declaration ? 1 : 0) + Number(g.capacity_gap) + (g.funding_ready ? 1 : 0);

    return `
      <div class="page-head">
        <div>
          <h1>Corong Respons (Notifikasi → Alert → Deklarasi ER 26 Minggu)</h1>
          <p>Sistem triage berbasis skor risiko 0–8 (Alert mulai skor ≥3, Deklarasi ER mulai skor ≥6) beserta checklist kesiapan Response Plan.</p>
        </div>
      </div>

      <div class="card mb-16">
        <div class="card-head"><h3>Antrean Triage Notifikasi Pemerintah</h3><small>Tersimpan di MySQL (er_signals)</small></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Kode</th><th>Wilayah &amp; Bahaya</th><th>Dampak</th><th>Skor</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody>
              ${signals
                .map((s) => {
                  const sc = scoreOf(s);
                  return `<tr>
                    <td><strong>${esc(s.code)}</strong></td>
                    <td><strong>${esc(s.hazard)}</strong><div style="font-size:11.5px;color:var(--muted);">${esc(s.province)}</div></td>
                    <td>${Number(s.affected).toLocaleString("id-ID")} terdampak<div style="font-size:11.5px;color:var(--muted);">${Number(s.displaced).toLocaleString("id-ID")} mengungsi</div></td>
                    <td><span class="pill-badge ${sc >= 6 ? "pill-danger" : sc >= 3 ? "pill-warning" : "pill-neutral"}">${sc} / 8</span></td>
                    <td><span class="pill-badge pill-info">${esc(s.status)}</span></td>
                    <td>
                      <div class="flex-wrap">
                        ${s.status === "Menunggu Triage" ? `<button class="btn btn-sm" data-ex-triage="${s.id}|alert">Alert</button><button class="btn btn-sm btn-humhub" data-ex-triage="${s.id}|declare">Deklarasi ER</button><button class="btn btn-sm btn-ghost" data-ex-triage="${s.id}|skip">Abaikan</button>` : `<small style="color:var(--muted);">Selesai diproses</small>`}
                      </div>
                    </td>
                  </tr>`;
                })
                .join("")}
            </tbody>
          </table>
        </div>
      </div>

      <div class="stack">
        ${decls
          .map((d) => {
            const checks = d.readiness_checks || {};
            const doneCount = ER_CHECKS.filter(([k]) => checks[k]).length;
            const pct = Math.round((doneCount / ER_CHECKS.length) * 100);
            return `
            <div class="card">
              <div class="card-head">
                <div><h3>${esc(d.code)} — ${esc(d.hazard)}, ${esc(d.province)}</h3><small>Day 0: ${esc(d.day_zero || "-")} • Skala: ${esc(d.scale)} • ${d.partner_hubs}/6 Hub Mitra • Porsi Mitra: ${d.partner_pct}%</small></div>
                <span class="pill-badge pill-success">Kesiapan ${doneCount}/${ER_CHECKS.length} (${pct}%)</span>
              </div>
              <div class="progress mb-16"><div class="progress-bar humhub" style="width:${pct}%"></div></div>
              <div class="grid grid-3" style="gap:8px;">
                ${ER_CHECKS.map(
                  ([k, label]) => `
                  <label style="display:flex;gap:8px;align-items:center;padding:8px 10px;border:1px solid var(--line);border-radius:9px;cursor:pointer;background:${checks[k] ? "var(--success-soft)" : "var(--surface-2)"};font-size:12.5px;">
                    <input type="checkbox" ${checks[k] ? "checked" : ""} data-ex-er-check="${d.id}|${k}" />
                    <span>${esc(label)}</span>
                  </label>`
                ).join("")}
              </div>
            </div>`;
          })
          .join("")}
      </div>
    `;
  }

  function viewHumhubEconomy() {
    const items = extData.hhv15.economyItems;
    const disc = ex.econSeg === "N" ? 0.1 : ex.econSeg === "I" ? 0.15 : 0;
    const toPartner = ex.invFund * (ex.invPartner / 100) * 1e9;
    const toLocalVendor = ex.invFund * ((100 - ex.invPartner) / 100) * (ex.invLocal / 100) * 1e9;
    const frameworkVal = ex.invFund * 0.15 * 1e9;

    const filtered = items.filter((it) => ex.econUnit === "Semua" || it.unit_code === ex.econUnit);
    return `
      <div class="page-head">
        <div>
          <h1>Katalog Ekonomi Sebidang &amp; Simulator Investasi Lokalisasi</h1>
          <p>Menyelaraskan katalog barang/jasa/pelatihan 9 unit respons dengan harga bertingkat (Publik, NGO Intermediate −10%, Implementing Partner −15%).</p>
        </div>
      </div>

      <div class="card mb-16">
        <div class="card-head"><h3>Simulator Model Investasi &amp; Lokalisasi</h3><span class="pill-badge pill-humhub">Portal Investor</span></div>
        <div class="grid grid-2">
          <div>
            <div class="slider-row humhub-range"><span>Dana Respons Tahunan</span><input type="range" min="40" max="400" step="10" value="${ex.invFund}" id="exInvFund" /><span class="range-label">Rp ${ex.invFund} M</span></div>
            <div class="slider-row humhub-range"><span>Porsi Vendor Lokal</span><input type="range" min="20" max="80" step="5" value="${ex.invLocal}" id="exInvLocal" /><span class="range-label">${ex.invLocal}%</span></div>
            <div class="slider-row humhub-range"><span>Porsi ke Mitra Lokal</span><input type="range" min="25" max="40" step="1" value="${ex.invPartner}" id="exInvPartner" /><span class="range-label">${ex.invPartner}%</span></div>
          </div>
          <div class="grid grid-3" style="gap:10px;align-content:center;">
            <div style="background:var(--humhub-soft);padding:12px;border-radius:10px;"><small style="color:var(--muted);">Dana ke Mitra Lokal</small><div style="font-size:16px;font-weight:800;color:var(--humhub);margin-top:4px;">${fm(toPartner)}</div></div>
            <div style="background:var(--info-soft);padding:12px;border-radius:10px;"><small style="color:var(--muted);">Vendor Lokal</small><div style="font-size:16px;font-weight:800;color:var(--info);margin-top:4px;">${fm(toLocalVendor)}</div></div>
            <div style="background:var(--warning-soft);padding:12px;border-radius:10px;"><small style="color:var(--muted);">Perjanjian Kerangka</small><div style="font-size:16px;font-weight:800;color:var(--warning);margin-top:4px;">${fm(frameworkVal)}</div></div>
          </div>
        </div>
      </div>

      <div class="toolbar">
        <div class="chip-tabs">
          <button class="chip-tab humhub ${ex.econSeg === "P" ? "active" : ""}" data-ex-eseg="P">Harga Publik</button>
          <button class="chip-tab humhub ${ex.econSeg === "N" ? "active" : ""}" data-ex-eseg="N">NGO Intermediate (−10%)</button>
          <button class="chip-tab humhub ${ex.econSeg === "I" ? "active" : ""}" data-ex-eseg="I">Mitra Pelaksana (−15%)</button>
        </div>
        <select class="select" id="exEconUnitSel">
          <option value="Semua">Semua Unit</option>
          ${["KES", "WASH", "PDD", "PA", "KON", "MEAL"].map((u) => `<option ${ex.econUnit === u ? "selected" : ""}>${u}</option>`).join("")}
        </select>
      </div>

      <div class="grid grid-3">
        ${filtered
          .map((it) => {
            const net = Math.round(it.price_idr * (1 - disc));
            return `
            <div class="card card-hover" style="display:flex;flex-direction:column;gap:8px;">
              <div class="flex-between">
                <span class="pill-badge pill-humhub">${esc(it.unit_code)} • ${it.item_type === "P" ? "Barang" : it.item_type === "J" ? "Jasa" : "Pelatihan"}</span>
                <span style="font-size:20px;">${it.icon}</span>
              </div>
              <h3>${esc(it.name)}</h3>
              <p style="font-size:12.5px;color:var(--muted);flex:1;">${esc(it.description)}</p>
              <div>
                <div style="font-size:17px;font-weight:800;color:var(--ink);">${rp(net)} <small style="font-size:11px;font-weight:600;color:var(--muted);">/ ${esc(it.per_unit)}</small></div>
                ${disc > 0 ? `<small style="text-decoration:line-through;color:var(--muted);">${rp(it.price_idr)}</small>` : ""}
              </div>
              <small style="color:var(--muted);border-top:1px solid var(--line);padding-top:7px;">✓ ${esc(it.vendor_name)} • ${esc(it.lead_time)}</small>
            </div>`;
          })
          .join("")}
      </div>
    `;
  }

  /* ===================== 3. PRESTASI v5 VIEWS ===================== */
  function renderPrestasiExt(page) {
    if (!extData?.prestasiv5) return `<div class="card">Memuat data PRESTASI v5 dari MySQL...</div>`;
    if (page === "cert_org") return viewPrestasiCertOrg();
    if (page === "pool_jobs") return viewPrestasiPoolJobs();
    return viewPrestasiCompetency();
  }

  function viewPrestasiCompetency() {
    const comps = extData.prestasiv5.competencies;
    const lad = ["", "Pemula", "Terampil", "Profesional", "Ahli"];
    const outcomes = [
      ["Findable", "Mudah ditemukan donor dan mitra", ["Komunikasi & Branding", "Mobilisasi Komunitas", "Advokasi & Kampanye"]],
      ["Credible", "Dipercaya lewat tata kelola & safeguarding", ["Safeguarding", "Tata Kelola", "Keuangan"]],
      ["Fundable", "Layak didanai", ["Keuangan", "Penggalangan Dana", "Rantai Pasok"]],
      ["Sustainable", "Bertahan tanpa satu donor", ["SDM & Human Capital", "GEDSI", "Penggalangan Dana"]]
    ];
    const matOf = (d) => (comps.find((c) => c.domain === d)?.org_maturity || 2);

    return `
      <div class="page-head">
        <div>
          <h1>Kerangka Kompetensi &amp; Kapasitas Organisasi (10 Domain)</h1>
          <p>Nilai mandiri kompetensi individu (L1–L4) dan kematangan organisasi (1–5). Setiap pembaruan memberi <strong>+15 XP &amp; +5 Koin</strong>.</p>
        </div>
      </div>

      <div class="grid grid-4 mb-16">
        ${outcomes
          .map(([title, desc, doms]) => {
            const pct = Math.round((doms.reduce((s, d) => s + matOf(d), 0) / (doms.length * 5)) * 100);
            return `<div class="kpi-card">
              <div class="kpi-top"><span>${title}</span><strong style="color:var(--prestasi);">${pct}%</strong></div>
              <div class="progress"><div class="progress-bar" style="width:${pct}%"></div></div>
              <div class="kpi-sub">${desc}</div>
            </div>`;
          })
          .join("")}
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div class="card-head"><h3>Penilaian Diri Individu (Target: Profesional / L3)</h3></div>
          ${comps
            .map(
              (c) => `
            <div class="slider-row">
              <strong>${esc(c.domain)}</strong>
              <input type="range" min="1" max="4" value="${c.self_level}" data-ex-comp="${esc(c.domain)}|self_level" />
              <span class="range-label" style="font-size:11.5px;color:var(--prestasi);">${lad[c.self_level]}</span>
            </div>`
            )
            .join("")}
        </div>
        <div class="card">
          <div class="card-head"><h3>Kematangan Organisasi (Skala 1–5)</h3></div>
          ${comps
            .map(
              (c) => `
            <div class="slider-row">
              <strong>${esc(c.domain)}</strong>
              <input type="range" min="1" max="5" value="${c.org_maturity}" data-ex-comp="${esc(c.domain)}|org_maturity" />
              <span class="range-label">${c.org_maturity} / 5</span>
            </div>`
            )
            .join("")}
        </div>
      </div>
    `;
  }

  function viewPrestasiCertOrg() {
    const orgs = extData.prestasiv5.orgCerts;
    const mine = orgs.find((o) => o.is_current_org) || orgs[0];
    const schemes = extData.prestasiv5.lspSchemes;
    return `
      <div class="page-head">
        <div>
          <h1>Sertifikasi Organisasi (Bronze–Platinum) &amp; LSP/TUK</h1>
          <p>Pipeline 6 tahap akreditasi lembaga mitra serta skema uji kompetensi profesi Safeguarding, Child Protection, &amp; Child Rights Governance.</p>
        </div>
      </div>

      <div class="card mb-16">
        <div class="card-head">
          <h3>Sertifikasi Lembaga Anda: ${esc(mine.org_name)}</h3>
          <span class="pill-badge pill-prestasi">Tahap ${mine.step + 1} / 6</span>
        </div>
        <div class="pipeline-6">
          ${CERT_STEPS.map((st, i) => `<div class="pipe-step ${i < mine.step ? "done" : i === mine.step ? "now" : ""}"><i>${i < mine.step ? "✓" : i + 1}</i>${st}</div>`).join("")}
        </div>
        <p style="font-size:12.5px;color:var(--muted);margin-bottom:10px;">${esc(mine.note || "")}</p>
        <div class="grid grid-2" style="gap:8px;">
          ${ORG_DOCS.map((doc, idx) => {
            const ok = Boolean((mine.docs_uploaded || [])[idx]);
            return `<label style="display:flex;align-items:center;gap:8px;padding:9px 11px;border:1px solid var(--line);border-radius:9px;cursor:pointer;background:${ok ? "var(--success-soft)" : "var(--surface-2)"};font-size:12.5px;">
              <input type="checkbox" ${ok ? "checked" : ""} data-ex-orgdoc="${mine.id}|${idx}" />
              <span>${esc(doc)}</span>
            </label>`;
          }).join("")}
        </div>
      </div>

      <div class="card mb-16">
        <div class="card-head"><h3>Skema Uji Kompetensi LSP &amp; TUK (Individu)</h3><span class="pill-badge pill-neutral">Berlaku 3 Tahun</span></div>
        <div class="grid grid-2">
          ${schemes
            .map(
              (s) => `
            <div style="border:1px solid var(--line);border-radius:11px;padding:13px;">
              <div class="flex-between">
                <span class="pill-badge ${s.status === "Lulus" ? "pill-success" : s.status === "Terdaftar Uji" ? "pill-info" : "pill-neutral"}">${esc(s.status)}</span>
                <small style="color:var(--muted);">${esc(s.schedule_label || "")}</small>
              </div>
              <h4 style="margin-top:6px;">${esc(s.title)}</h4>
              <p style="font-size:12px;color:var(--ink-2);margin-top:4px;">${esc(s.competency_units)}</p>
              <p style="font-size:11.5px;color:var(--muted);margin-top:4px;">Syarat: ${esc(s.requirements)}</p>
              <div class="mt-12">
                ${s.status === "Lulus" ? `<span class="pill-badge pill-success">No: ${esc(s.cert_number)}</span>` : s.status === "Terdaftar Uji" ? `<span class="pill-badge pill-info">Terjadwal</span>` : `<button class="btn btn-sm btn-prestasi" data-ex-lsp="${s.id}">Daftar Uji (+45 XP)</button>`}
              </div>
            </div>`
            )
            .join("")}
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>Registri Organisasi Tersertifikasi (Contoh)</h3></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Organisasi</th><th>Provinsi</th><th>Asesor</th><th>Skor</th><th>Peringkat</th></tr></thead>
            <tbody>
              ${orgs.map((o) => `<tr><td><strong>${esc(o.org_name)}</strong></td><td>${esc(o.province)}</td><td>${esc(o.assessor_name || "-")}</td><td>${o.score ?? "—"}</td><td><span class="pill-badge ${o.level ? "pill-success" : "pill-neutral"}">${esc(o.level || "Proses")}</span></td></tr>`).join("")}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  function viewPrestasiPoolJobs() {
    const pv = extData.prestasiv5;
    const poolLabels = [["tal", "Talenta"], ["trn", "Trainer"], ["coa", "Coach"], ["men", "Mentor"], ["asr", "Asesor"]];
    const poolList = pv.expertPool.filter((p) => p.pool_type === ex.selectedPool);

    return `
      <div class="page-head">
        <div>
          <h1>Pool Pakar, Lowongan &amp; Program Mitra</h1>
          <p>Ekosistem talenta kemanusiaan terverifikasi LSP, peluang karier/konsultan, serta beasiswa dan hibah mitra lokal.</p>
        </div>
      </div>

      <div class="card mb-16">
        <div class="card-head"><h3>Pool Pakar Terverifikasi (Anonim)</h3><div class="chip-tabs">${poolLabels.map(([k, lbl]) => `<button class="chip-tab prestasi ${ex.selectedPool === k ? "active" : ""}" data-ex-pool="${k}">${lbl}</button>`).join("")}</div></div>
        <div class="grid grid-3">
          ${poolList
            .map(
              (x) => `
            <div style="border:1px solid var(--line);border-radius:10px;padding:12px;">
              <div class="flex-between"><strong>${esc(x.code)}</strong><span class="pill-badge ${x.lsp_certified ? "pill-success" : "pill-neutral"}">${x.lsp_certified ? "LSP ✓" : "Terverifikasi"}</span></div>
              <div style="font-size:12px;color:var(--muted);margin-top:3px;">${esc(x.city)} • ${x.years_exp} thn • Siap ${esc(x.availability)}</div>
              <div class="flex-wrap mt-12">${(x.competencies || []).map((c) => `<span class="pill-badge pill-prestasi">${esc(c)}</span>`).join("")}</div>
              <button class="btn btn-sm ${x.invited ? "" : "btn-prestasi"} mt-12" data-ex-invite="${x.id}">${x.invited ? "✓ Diundang" : "Undang Kandidat"}</button>
            </div>`
            )
            .join("")}
        </div>
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div class="card-head"><h3>Lowongan Staf &amp; Konsultan</h3></div>
          <div class="stack">
            ${pv.jobs
              .map(
                (j) => `
              <div style="border:1px solid var(--line);border-radius:10px;padding:12px;">
                <div class="flex-between"><strong>${esc(j.title)}</strong><span class="pill-badge pill-neutral">${esc(j.job_type)}</span></div>
                <div style="font-size:12px;color:var(--muted);margin-top:2px;">${esc(j.organization)} • ${esc(j.location)} • ${j.applicants_count} pelamar</div>
                <div class="flex-wrap mt-12">${(j.required_domains || []).map((d) => `<span class="pill-badge pill-info">${esc(d)}</span>`).join("")}</div>
                <button class="btn btn-sm ${j.my_status ? "" : "btn-prestasi"} mt-12" data-ex-apply-job="${j.id}">${j.my_status ? `Status: ${esc(j.my_status)} (Tarik)` : "Lamar Posisi (+30 XP)"}</button>
              </div>`
              )
              .join("")}
          </div>
        </div>
        <div class="card">
          <div class="card-head"><h3>Program Mitra (Beasiswa &amp; Hibah)</h3></div>
          <div class="stack">
            ${pv.mitraPrograms
              .map(
                (p) => `
              <div style="border:1px solid var(--line);border-radius:10px;padding:12px;">
                <div class="flex-between"><span class="pill-badge pill-purple">${esc(p.program_type)}</span><small style="color:var(--muted);">${p.awarded}/${p.quota} penerima</small></div>
                <h4 style="margin-top:6px;">${esc(p.title)}</h4>
                <div style="font-size:12px;color:var(--muted);">${esc(p.funder)} • ${esc(p.criteria)}</div>
                <div class="progress mt-12"><div class="progress-bar" style="width:${Math.min(100, Math.round((p.awarded / Math.max(1, p.quota)) * 100))}%"></div></div>
                <button class="btn btn-sm ${p.applied ? "" : "btn-prestasi"} mt-12" data-ex-apply-mitra="${p.id}">${p.applied ? "✓ Pengajuan Terkirim" : "Ajukan Program (+30 XP)"}</button>
              </div>`
              )
              .join("")}
          </div>
        </div>
      </div>
    `;
  }

  /* ===================== EVENT HANDLERS ===================== */
  document.addEventListener("click", (e) => {
    const c = core();
    if (!c) return;

    const hub = e.target.closest("[data-ex-hub]");
    if (hub) { ex.selectedHubCode = hub.dataset.exHub; c.render(); return; }

    const pool = e.target.closest("[data-ex-pool]");
    if (pool) { ex.selectedPool = pool.dataset.exPool; c.render(); return; }

    const eseg = e.target.closest("[data-ex-eseg]");
    if (eseg) { ex.econSeg = eseg.dataset.exEseg; c.render(); return; }

    const qf = e.target.closest("[data-gami-qfilter]");
    if (qf) { ex.questFilter = qf.dataset.gamiQfilter; c.render(); return; }

    const bf = e.target.closest("[data-gami-bfilter]");
    if (bf) { ex.badgeFilter = bf.dataset.gamiBfilter; c.render(); return; }

    if (e.target.closest("#gamiCheckInBtn")) {
      c.api("/api/prestasi/gamification/checkin", "POST")
        .then((res) => {
          setGamification(res.gamification);
          showAwardToast(res.award);
          c.render();
        })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const claimBtn = e.target.closest("[data-gami-claim]");
    if (claimBtn) {
      c.api(`/api/prestasi/gamification/quests/${claimBtn.dataset.gamiClaim}/claim`, "POST")
        .then((res) => {
          setGamification(res.gamification);
          showAwardToast(res.award);
          c.render();
        })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const redeemBtn = e.target.closest("[data-gami-redeem]");
    if (redeemBtn) {
      c.api(`/api/prestasi/gamification/rewards/${redeemBtn.dataset.gamiRedeem}/redeem`, "POST")
        .then((res) => {
          setGamification(res.gamification);
          c.toast("Reward berhasil ditukar!", "success");
          if (Array.isArray(res.unlockedBadges) && res.unlockedBadges.length) {
            showAwardToast({ unlockedBadges: res.unlockedBadges });
          }
          c.render();
        })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const equipBtn = e.target.closest("[data-gami-equip]");
    if (equipBtn) {
      c.api("/api/prestasi/gamification/title", "POST", { title: equipBtn.dataset.gamiEquip })
        .then((res) => {
          setGamification(res.gamification);
          c.toast(`Gelar "${equipBtn.dataset.gamiEquip}" aktif dipakai!`, "success");
          c.render();
        })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const tri = e.target.closest("[data-ex-triage]");
    if (tri) {
      const [id, action] = tri.dataset.exTriage.split("|");
      c.api(`/api/humhub/signals/${id}/triage`, "POST", { action })
        .then(async () => { await load(); await c.refreshBootstrap(); c.toast("Status triage disimpan ke MySQL.", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const lsp = e.target.closest("[data-ex-lsp]");
    if (lsp) {
      c.api(`/api/prestasi/lsp/${lsp.dataset.exLsp}/register`, "POST")
        .then(async (res) => { await load(); showAwardToast(res.award); c.toast("Berhasil terdaftar pada uji kompetensi LSP.", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const inv = e.target.closest("[data-ex-invite]");
    if (inv) {
      c.api(`/api/prestasi/pool/${inv.dataset.exInvite}/invite`, "POST")
        .then(async (res) => { await load(); c.toast(res.invited ? "Undangan kandidat terkirim." : "Undangan dibatalkan.", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const job = e.target.closest("[data-ex-apply-job]");
    if (job) {
      c.api(`/api/prestasi/jobs/${job.dataset.exApplyJob}/apply`, "POST")
        .then(async (res) => { await load(); showAwardToast(res.award); c.toast(res.applied ? "Lamaran tersimpan di MySQL." : "Lamaran ditarik.", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }

    const mp = e.target.closest("[data-ex-apply-mitra]");
    if (mp) {
      c.api(`/api/prestasi/mitra-programs/${mp.dataset.exApplyMitra}/apply`, "POST")
        .then(async (res) => { await load(); showAwardToast(res.award); c.toast("Pengajuan program mitra diperbarui di MySQL.", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
      return;
    }
  });

  document.addEventListener("change", (e) => {
    const c = core();
    if (!c) return;

    if (e.target.id === "exEconUnitSel") {
      ex.econUnit = e.target.value;
      c.render();
    } else if (e.target.dataset.exErCheck) {
      const [id, key] = e.target.dataset.exErCheck.split("|");
      c.api(`/api/humhub/er/${id}/check`, "POST", { key })
        .then(async () => { await load(); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
    } else if (e.target.dataset.exOrgdoc) {
      const [id, index] = e.target.dataset.exOrgdoc.split("|");
      c.api(`/api/prestasi/org-certs/${id}/doc`, "POST", { index: Number(index) })
        .then(async (res) => { await load(); showAwardToast(res.award); c.toast("Status dokumen diperbarui di MySQL.", "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
    } else if (e.target.dataset.exUnitSlider) {
      const code = e.target.dataset.exUnitSlider;
      c.api(`/api/humhub/units/${code}/hybrid`, "POST", { self_pct: Number(e.target.value) })
        .then(async () => { await load(); c.toast(`Porsi hybrid ${code} tersimpan di MySQL.`, "success"); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
    } else if (e.target.dataset.exComp) {
      const [domain, field] = e.target.dataset.exComp.split("|");
      const payload = { domain };
      payload[field] = Number(e.target.value);
      c.api("/api/prestasi/competencies", "POST", payload)
        .then(async (res) => { await load(); showAwardToast(res.award); c.render(); })
        .catch((err) => c.toast(err.message, "error"));
    }
  });

  document.addEventListener("input", (e) => {
    if (e.target.id === "exInvFund") { ex.invFund = Number(e.target.value); core().render(); }
    else if (e.target.id === "exInvLocal") { ex.invLocal = Number(e.target.value); core().render(); }
    else if (e.target.id === "exInvPartner") { ex.invPartner = Number(e.target.value); core().render(); }
  });

  window.SPARK_EXT = {
    load,
    getGamification,
    setGamification,
    showAwardToast,
    renderGamification,
    renderPrestasiExt,
    renderHumhubExt
  };
})();
