/* ==========================================================================
   AI Assistant Chatbot & Database Organizer Widget
   Available for ALL authenticated users on PRESTASI (8001) & HumHub (8002)
   - Smart live DB Q&A, navigation shortcuts, voice input & audio read-aloud
   - Database health scan & safe cleanup tools (strictly Admin-only)
   ========================================================================== */

(function () {
  "use strict";

  const SITE = window.APP_SITE === "humhub" ? "humhub" : "prestasi";
  const SITE_NAME = SITE === "humhub" ? "HumHub" : "PRESTASI";

  const state = {
    open: false,
    loaded: false,
    loading: false,
    tab: "chat", // "chat" | "db"
    isAdmin: false,
    userName: "",
    roleLabel: "",
    geminiEnabled: false,
    messages: [],
    suggestions: [],
    dbHealth: null,
    dbLoading: false,
    dbBusy: false,
    recognizing: false
  };

  function esc(s) {
    return String(s ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function formatMd(raw) {
    let html = esc(raw);
    html = html.replace(/`([^`]+)`/g, "<code>$1</code>");
    html = html.replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>");
    html = html.replace(/\n/g, "<br>");
    return html;
  }

  function plainText(raw) {
    return String(raw ?? "")
      .replace(/`([^`]+)`/g, "$1")
      .replace(/\*\*([^*]+)\*\*/g, "$1")
      .replace(/[•✅🟡🔵🟢🛠️✨📚🎮🏆🎁📅📖🏅💼🛒🧾🏪🚚🚨🧭🧰📋💬⚙️🔊🎤]/g, " ")
      .replace(/\s+/g, " ")
      .trim();
  }

  async function apiCall(url, method = "GET", body = null) {
    if (window.SPARK_CORE?.api) {
      return window.SPARK_CORE.api(url, method, body);
    }
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
    const opts = {
      method,
      headers: { Accept: "application/json", "X-CSRF-TOKEN": csrf },
      credentials: "same-origin",
      cache: "no-store"
    };
    if (body !== null) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(body);
    }
    const r = await fetch(url, opts);
    const json = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(json.message || `HTTP ${r.status}`);
    return json;
  }

  function speakText(text) {
    if (window.APP_I18N?.speak) {
      window.APP_I18N.speak(plainText(text), true);
    } else if ("speechSynthesis" in window) {
      window.speechSynthesis.cancel();
      const u = new SpeechSynthesisUtterance(plainText(text));
      u.lang = "id-ID";
      window.speechSynthesis.speak(u);
    }
  }

  function buildWidget() {
    if (document.getElementById("aiChatWrap")) return;
    const wrap = document.createElement("div");
    wrap.id = "aiChatWrap";
    wrap.className = `ai-chat-wrap ai-site-${SITE}`;
    wrap.innerHTML = `
      <div class="ai-chat-panel" id="aiChatPanel" role="dialog" aria-modal="false" aria-label="Asisten AI ${SITE_NAME}" hidden>
        <div class="ai-chat-head">
          <div class="ai-chat-head-info">
            <span class="ai-bot-avatar" aria-hidden="true">🤖</span>
            <div>
              <strong>Asisten AI ${SITE_NAME}</strong>
              <small id="aiHeadSub">Siap membantu • Data langsung MySQL</small>
            </div>
          </div>
          <div class="ai-head-actions">
            <button type="button" class="ai-head-btn" id="aiClearBtn" title="Hapus riwayat chat" aria-label="Hapus riwayat chat">🗑</button>
            <button type="button" class="ai-head-btn" id="aiCloseBtn" title="Tutup" aria-label="Tutup asisten AI">&times;</button>
          </div>
        </div>

        <div class="ai-tabs" id="aiTabs" hidden>
          <button type="button" class="ai-tab active" data-ai-tab="chat">💬 Chat AI</button>
          <button type="button" class="ai-tab" data-ai-tab="db">🛠️ Rapikan DB</button>
        </div>

        <div class="ai-tab-body" id="aiChatBody">
          <div class="ai-messages" id="aiMessages" aria-live="polite"></div>
          <div class="ai-suggestions" id="aiSuggestions"></div>
          <form class="ai-input-row" id="aiInputForm">
            <button type="button" class="ai-mic-btn" id="aiMicBtn" title="Tanya dengan suara" aria-label="Input suara" hidden>🎤</button>
            <input type="text" id="aiInput" placeholder="Tanya apa saja... (mis: rekomendasi, voucher, rapikan db)" maxlength="600" autocomplete="off" />
            <button type="submit" class="ai-send-btn" id="aiSendBtn" aria-label="Kirim pesan">Kirim</button>
          </form>
        </div>

        <div class="ai-tab-body ai-db-body" id="aiDbBody" hidden>
          <div id="aiDbContent"></div>
        </div>
      </div>

      <button type="button" class="ai-chat-fab" id="aiChatFab" aria-label="Buka Asisten AI ${SITE_NAME}" title="Asisten AI & Rapikan Database">
        <span class="ai-fab-icon">🤖</span>
        <span class="ai-fab-label">AI</span>
      </button>
    `;
    document.body.appendChild(wrap);

    document.getElementById("aiChatFab").onclick = togglePanel;
    document.getElementById("aiCloseBtn").onclick = () => setOpen(false);
    document.getElementById("aiClearBtn").onclick = clearHistory;
    document.getElementById("aiInputForm").onsubmit = onSubmit;

    wrap.querySelectorAll("[data-ai-tab]").forEach((btn) => {
      btn.onclick = () => switchTab(btn.dataset.aiTab);
    });

    initVoiceInput();
  }

  function initVoiceInput() {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    const micBtn = document.getElementById("aiMicBtn");
    if (!SR || !micBtn) return;
    micBtn.hidden = false;

    const rec = new SR();
    rec.lang = (window.APP_I18N?.getLocale?.() === "en") ? "en-US" : (window.APP_I18N?.getLocale?.() === "ar") ? "ar-SA" : "id-ID";
    rec.interimResults = false;
    rec.maxAlternatives = 1;

    micBtn.onclick = () => {
      if (state.recognizing) {
        rec.stop();
        return;
      }
      try {
        rec.lang = (window.APP_I18N?.getLocale?.() === "en") ? "en-US" : (window.APP_I18N?.getLocale?.() === "ar") ? "ar-SA" : "id-ID";
        rec.start();
        state.recognizing = true;
        micBtn.classList.add("recording");
        micBtn.textContent = "⏹";
      } catch {}
    };

    rec.onresult = (e) => {
      const txt = e.results?.[0]?.[0]?.transcript || "";
      if (txt) {
        const inp = document.getElementById("aiInput");
        inp.value = txt;
        sendMessage(txt);
      }
    };
    rec.onend = () => {
      state.recognizing = false;
      micBtn.classList.remove("recording");
      micBtn.textContent = "🎤";
    };
    rec.onerror = () => {
      state.recognizing = false;
      micBtn.classList.remove("recording");
      micBtn.textContent = "🎤";
    };
  }

  async function togglePanel() {
    setOpen(!state.open);
  }

  async function setOpen(open) {
    state.open = open;
    const panel = document.getElementById("aiChatPanel");
    if (!panel) return;
    panel.hidden = !open;
    if (open) {
      if (!state.loaded) {
        await loadHistory();
      }
      if (state.tab === "db" && state.isAdmin) {
        await loadDbHealth();
      } else {
        setTimeout(() => document.getElementById("aiInput")?.focus(), 80);
      }
    }
  }

  function switchTab(tab) {
    if (tab === "db" && !state.isAdmin) return;
    state.tab = tab;
    document.querySelectorAll("[data-ai-tab]").forEach((b) => {
      b.classList.toggle("active", b.dataset.aiTab === tab);
    });
    document.getElementById("aiChatBody").hidden = tab !== "chat";
    document.getElementById("aiDbBody").hidden = tab !== "db";
    if (tab === "db") loadDbHealth();
  }

  async function loadHistory() {
    try {
      const res = await apiCall("/api/ai/history");
      state.loaded = true;
      state.isAdmin = Boolean(res.isAdmin);
      state.userName = res.userName || "";
      state.roleLabel = res.roleLabel || "";
      state.geminiEnabled = Boolean(res.geminiEnabled);
      state.messages = Array.isArray(res.messages) ? res.messages : [];
      state.suggestions = Array.isArray(res.suggestions) ? res.suggestions : [];

      document.getElementById("aiTabs").hidden = !state.isAdmin;
      document.getElementById("aiHeadSub").textContent =
        `${state.roleLabel}${state.geminiEnabled ? " • Gemini AI Aktif" : " • Asisten Lokal MySQL"}`;

      renderMessages();
      renderSuggestions();
    } catch (err) {
      const el = document.getElementById("aiMessages");
      if (el) el.innerHTML = `<div class="ai-msg ai-msg-assistant"><div class="ai-bubble">Gagal memuat riwayat asisten: ${esc(err.message)}</div></div>`;
    }
  }

  function renderMessages() {
    const el = document.getElementById("aiMessages");
    if (!el) return;

    const welcomeHtml = `
      <div class="ai-msg ai-msg-assistant">
        <div class="ai-bubble">
          <strong>Halo${state.userName ? " " + esc(state.userName) : ""}! 👋</strong><br>
          Saya Asisten AI <strong>${SITE_NAME}</strong>. Tanya saya soal fitur, pencarian data langsung dari MySQL, panduan audio/bahasa${state.isAdmin ? ", atau ketik <code>rapikan database</code> untuk audit &amp; bersih-bersih DB." : "."}
          <div class="ai-msg-meta">
            <button type="button" class="ai-listen-btn" data-ai-speak-welcome="1">🔊 Dengar</button>
          </div>
        </div>
      </div>
    `;

    const msgsHtml = state.messages.map((m, idx) => {
      const isUser = m.role === "user";
      const actions = Array.isArray(m.actions) ? m.actions : [];
      const actionsHtml = !isUser && actions.length
        ? `<div class="ai-action-row">${actions.map((a, aIdx) =>
            `<button type="button" class="ai-action-chip ${a.type === "db_cleanup" ? "ai-action-primary" : ""}" data-msg-idx="${idx}" data-act-idx="${aIdx}">${esc(a.label)}</button>`
          ).join("")}</div>`
        : "";
      const listenHtml = !isUser
        ? `<button type="button" class="ai-listen-btn" data-speak-idx="${idx}">🔊 Dengar</button>`
        : "";
      return `
        <div class="ai-msg ${isUser ? "ai-msg-user" : "ai-msg-assistant"}">
          <div class="ai-bubble">
            ${isUser ? esc(m.message).replace(/\n/g, "<br>") : formatMd(m.message)}
            ${actionsHtml}
            <div class="ai-msg-meta">${listenHtml}<span>${esc(m.at || "")}</span></div>
          </div>
        </div>
      `;
    }).join("");

    const typingHtml = state.loading
      ? `<div class="ai-msg ai-msg-assistant"><div class="ai-bubble ai-typing"><span></span><span></span><span></span></div></div>`
      : "";

    el.innerHTML = (state.messages.length ? msgsHtml : welcomeHtml) + typingHtml;
    el.scrollTop = el.scrollHeight;

    el.querySelectorAll("[data-ai-speak-welcome]").forEach((btn) => {
      btn.onclick = () => speakText(`Halo ${state.userName}. Saya Asisten AI ${SITE_NAME}. Silakan tanyakan apa saja mengenai fitur, data, atau perawatan database.`);
    });
    el.querySelectorAll("[data-speak-idx]").forEach((btn) => {
      btn.onclick = () => {
        const m = state.messages[Number(btn.dataset.speakIdx)];
        if (m) speakText(m.message);
      };
    });
    el.querySelectorAll("[data-act-idx]").forEach((btn) => {
      btn.onclick = () => {
        const m = state.messages[Number(btn.dataset.msgIdx)];
        const act = m?.actions?.[Number(btn.dataset.actIdx)];
        if (act) runAction(act);
      };
    });
  }

  function renderSuggestions() {
    const el = document.getElementById("aiSuggestions");
    if (!el) return;
    el.innerHTML = state.suggestions.map((s) =>
      `<button type="button" class="ai-sugg-chip">${esc(s)}</button>`
    ).join("");
    el.querySelectorAll(".ai-sugg-chip").forEach((b) => {
      b.onclick = () => sendMessage(b.textContent);
    });
  }

  async function runAction(act) {
    if (act.type === "navigate") {
      if (window.SPARK_CORE?.navigate) {
        window.SPARK_CORE.navigate(act.target);
        if (window.innerWidth <= 640) setOpen(false);
      }
      return;
    }
    if (act.type === "db_panel") {
      switchTab("db");
      return;
    }
    if (act.type === "db_cleanup") {
      const ok = window.confirm(act.confirm || "Jalankan perapihan database yang aman sekarang?");
      if (!ok) return;
      await executeDbCleanup(act.target || "clean_all_safe", true);
    }
  }

  async function onSubmit(e) {
    e.preventDefault();
    const inp = document.getElementById("aiInput");
    const txt = (inp?.value || "").trim();
    if (!txt || state.loading) return;
    inp.value = "";
    await sendMessage(txt);
  }

  async function sendMessage(text) {
    if (state.loading) return;
    state.tab = "chat";
    const tabs = document.getElementById("aiTabs");
    if (tabs && !tabs.hidden) {
      document.querySelectorAll("[data-ai-tab]").forEach((b) => b.classList.toggle("active", b.dataset.aiTab === "chat"));
      document.getElementById("aiChatBody").hidden = false;
      document.getElementById("aiDbBody").hidden = true;
    }

    const now = new Date();
    const hhmm = `${String(now.getHours()).padStart(2, "0")}:${String(now.getMinutes()).padStart(2, "0")}`;
    state.messages.push({ role: "user", message: text, actions: [], at: hhmm });
    state.loading = true;
    renderMessages();

    try {
      const res = await apiCall("/api/ai/chat", "POST", { message: text });
      state.messages.push({
        id: res.id,
        role: "assistant",
        message: res.message,
        intent: res.intent,
        actions: res.actions || [],
        at: res.at || hhmm
      });
      if (Array.isArray(res.suggestions) && res.suggestions.length) {
        state.suggestions = res.suggestions;
        renderSuggestions();
      }
      if (window.APP_I18N?.isAudioOn?.()) {
        speakText(res.message);
      }
    } catch (err) {
      state.messages.push({
        role: "assistant",
        message: `Maaf, terjadi kendala: ${err.message}`,
        actions: [],
        at: hhmm
      });
    } finally {
      state.loading = false;
      renderMessages();
    }
  }

  async function clearHistory() {
    if (!window.confirm("Hapus semua riwayat percakapan Anda dengan Asisten AI di situs ini?")) return;
    try {
      await apiCall("/api/ai/history", "DELETE");
      state.messages = [];
      renderMessages();
      window.SPARK_CORE?.toast?.("Riwayat chat AI dibersihkan.");
    } catch (err) {
      window.SPARK_CORE?.toast?.(err.message, "error");
    }
  }

  async function loadDbHealth() {
    if (!state.isAdmin) return;
    const box = document.getElementById("aiDbContent");
    if (!box) return;
    state.dbLoading = true;
    box.innerHTML = `<div class="ai-db-empty">Memindai kesehatan database MySQL...</div>`;
    try {
      state.dbHealth = await apiCall("/api/ai/db-health");
      renderDbPanel();
    } catch (err) {
      box.innerHTML = `<div class="ai-db-empty" style="color:var(--danger,#dc2626);">Gagal memindai DB: ${esc(err.message)}</div>`;
    } finally {
      state.dbLoading = false;
    }
  }

  async function executeDbCleanup(action, alsoSwitchToChat = false) {
    if (state.dbBusy || !state.isAdmin) return;
    state.dbBusy = true;
    const box = document.getElementById("aiDbContent");
    if (box && state.tab === "db") {
      box.style.opacity = "0.6";
    }
    try {
      const res = await apiCall("/api/ai/db-cleanup", "POST", { action });
      state.dbHealth = res.health;
      window.SPARK_CORE?.toast?.(res.summary || "Database berhasil dirapikan.");
      state.messages.push({
        role: "assistant",
        message: `✅ **Database Berhasil Dirapikan!**\n${res.summary}\n• **Skor Kerapihan:** \`${res.health.score}/100\` (${res.health.status})`,
        intent: "db_cleanup_done",
        actions: [{ type: "db_panel", label: "🛠️ Lihat Laporan DB", target: "db" }],
        at: new Date().toTimeString().slice(0, 5)
      });
      renderMessages();
      renderDbPanel();
      if (alsoSwitchToChat) {
        switchTab("chat");
      }
      if (window.SPARK_CORE?.refreshBootstrap) {
        window.SPARK_CORE.refreshBootstrap().catch(() => {});
      }
    } catch (err) {
      window.SPARK_CORE?.toast?.(err.message, "error");
    } finally {
      state.dbBusy = false;
      if (box) box.style.opacity = "1";
    }
  }

  function renderDbPanel() {
    const box = document.getElementById("aiDbContent");
    const h = state.dbHealth;
    if (!box || !h) return;

    const scoreColor = h.score >= 90 ? "#059669" : h.score >= 70 ? "#D97706" : "#DC2626";
    const t = h.totals || {};

    const issuesHtml = (h.issues || []).map((iss) => {
      const badge = iss.count > 0
        ? `<span class="ai-db-count ${iss.safe ? "is-warn" : "is-info"}">${iss.count}</span>`
        : `<span class="ai-db-count is-ok">0</span>`;
      const btnLabel = iss.action === "optimize_tables" ? "Optimasi" : "Rapikan";
      const showBtn = iss.action === "optimize_tables" || iss.count > 0;
      return `
        <div class="ai-db-issue">
          <div class="ai-db-issue-main">
            <div class="ai-db-issue-title">${esc(iss.title)} ${badge}</div>
            <small>${esc(iss.description)}</small>
          </div>
          ${showBtn ? `<button type="button" class="btn btn-sm ${iss.safe ? "" : "btn-ghost"}" data-db-action="${esc(iss.action)}" data-db-safe="${iss.safe ? "1" : "0"}" data-db-title="${esc(iss.title)}">${btnLabel}</button>` : `<span class="ai-db-ok-tag">✓ Rapi</span>`}
        </div>
      `;
    }).join("");

    const logsHtml = (h.logs || []).slice(0, 5).map((l) => `
      <div class="ai-db-log">
        <div><strong>${esc(l.action)}</strong> • ${esc(l.at)} <small>(${esc(l.by)})</small></div>
        <small>${esc(l.summary)}</small>
      </div>
    `).join("") || `<small style="color:var(--muted);">Belum ada riwayat perawatan database.</small>`;

    const tablesHtml = (h.tables || []).slice(0, 10).map((tb) => `
      <tr>
        <td><code>${esc(tb.name)}</code></td>
        <td style="text-align:right;">${tb.rows}</td>
        <td style="text-align:right;">${tb.size_kb} KB</td>
      </tr>
    `).join("");

    box.innerHTML = `
      <div class="ai-db-hero">
        <div class="ai-db-score" style="--score-color:${scoreColor};">
          <strong>${h.score}</strong>
          <small>/100</small>
        </div>
        <div class="ai-db-hero-info">
          <div class="ai-db-status" style="color:${scoreColor};">${esc(h.status)}</div>
          <div><strong>${esc(h.database)}</strong></div>
          <small>${t.tables} tabel • ${t.rows} baris • ${t.size_kb} KB</small>
        </div>
      </div>

      <div class="ai-db-actions-bar">
        <button type="button" class="btn btn-sm btn-primary" id="aiDbCleanAllBtn" style="flex:1;">✨ Rapikan Semua (Aman)</button>
        <button type="button" class="btn btn-sm" id="aiDbScanBtn">🔄 Scan Ulang</button>
      </div>

      <div class="ai-db-section-title">Temuan &amp; Perapihan</div>
      <div class="ai-db-issues">${issuesHtml}</div>

      <div class="ai-db-section-title">10 Tabel Terbesar</div>
      <div class="ai-db-table-wrap">
        <table class="ai-db-table">
          <thead><tr><th>Tabel</th><th style="text-align:right;">Baris</th><th style="text-align:right;">Ukuran</th></tr></thead>
          <tbody>${tablesHtml}</tbody>
        </table>
      </div>

      <div class="ai-db-section-title">Riwayat Perawatan Terakhir</div>
      <div class="ai-db-logs">${logsHtml}</div>
      <div class="ai-db-foot">Terakhir dipindai: ${esc(h.checked_at)}</div>
    `;

    document.getElementById("aiDbScanBtn").onclick = loadDbHealth;
    document.getElementById("aiDbCleanAllBtn").onclick = () => {
      if (window.confirm("Jalankan pembersihan aman (sesi kedaluwarsa, notifikasi duplikat, orphan rows, normalisasi teks, dan optimasi tabel)?")) {
        executeDbCleanup("clean_all_safe");
      }
    };
    box.querySelectorAll("[data-db-action]").forEach((btn) => {
      btn.onclick = () => {
        const action = btn.dataset.dbAction;
        const safe = btn.dataset.dbSafe === "1";
        const title = btn.dataset.dbTitle;
        const prompt = safe
          ? `Jalankan aksi "${title}" sekarang?`
          : `PERHATIAN: Aksi opsional "${title}" akan menghapus data sesuai aturan. Lanjutkan?`;
        if (window.confirm(prompt)) {
          executeDbCleanup(action);
        }
      };
    });
  }

  function init() {
    buildWidget();
    // Pre-fetch metadata silently after a moment so role badge & suggestions are ready
    setTimeout(() => {
      if (!state.loaded) loadHistory();
    }, 900);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }

  window.AI_CHATBOT = {
    open: () => setOpen(true),
    close: () => setOpen(false),
    openDbPanel: async () => {
      await setOpen(true);
      if (state.isAdmin) switchTab("db");
    }
  };
})();
