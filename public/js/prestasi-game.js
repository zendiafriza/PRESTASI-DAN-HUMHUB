/* ==========================================================================
   PRESTASI Video + Quizizz Game (All-in-One Learning Session)
   Phase 1: Interactive Video Player (Synced Chapters + Subtitles + Speed)
   Phase 2: Quizizz-Style Live Game (Timer, Streak, Power-Ups, Feedback)
   Phase 3: Result, Confetti, XP/Coins Reward & Live Session Leaderboard
   ========================================================================== */

(function () {
  "use strict";

  let gData = null;
  let videoInterval = null;
  let quizInterval = null;

  const s = {
    mode: "lobby", // lobby | video | quiz | result
    session: null,
    // video state
    vidTime: 0,
    vidPlaying: false,
    vidSpeed: 1,
    vidDone: false,
    // quiz state
    qIdx: 0,
    score: 0,
    streak: 0,
    maxStreak: 0,
    correct: 0,
    answers: [],
    chosen: null,
    locked: false,
    timeLeft: 20,
    startedAt: 0,
    // power-ups (1x per session)
    pu5050Used: false,
    puTimeUsed: false,
    puDoubleUsed: false,
    hiddenOpts: [],
    doubleActive: false,
    // result
    lastResult: null,
    saving: false
  };

  const OPT_COLORS = ["opt-blue", "opt-teal", "opt-amber", "opt-coral"];
  const OPT_SHAPES = ["▲", "◆", "●", "■"];

  const core = () => window.SPARK_CORE;
  const esc = (str) => core().esc(str);

  function stopTimers() {
    if (videoInterval) { clearInterval(videoInterval); videoInterval = null; }
    if (quizInterval) { clearInterval(quizInterval); quizInterval = null; }
    s.vidPlaying = false;
  }

  async function load() {
    if (window.APP_SITE !== "prestasi") return;
    gData = await core().api("/api/prestasi/games");
  }

  function getSessionsCount() {
    return gData?.sessions?.length || 0;
  }

  function spawnConfetti() {
    const colors = ["#DA291C", "#009CA6", "#F2A900", "#FC4C02", "#9A3324", "#D1CCBD"];
    const layer = document.createElement("div");
    layer.className = "qz-confetti-layer";
    for (let i = 0; i < 42; i++) {
      const bit = document.createElement("i");
      bit.style.left = `${Math.random() * 100}%`;
      bit.style.background = colors[i % colors.length];
      bit.style.animationDelay = `${Math.random() * 0.45}s`;
      bit.style.animationDuration = `${1.4 + Math.random() * 1.1}s`;
      bit.style.transform = `rotate(${Math.random() * 360}deg)`;
      layer.appendChild(bit);
    }
    document.body.appendChild(layer);
    setTimeout(() => layer.remove(), 2700);
  }

  function render() {
    if (!gData) return `<div class="card">Memuat Sesi Video &amp; Game Quizizz...</div>`;
    if (s.mode === "video" && s.session) return viewVideoPhase();
    if (s.mode === "quiz" && s.session) return viewQuizPhase();
    if (s.mode === "result" && s.session) return viewResultPhase();
    return viewLobby();
  }

  function stepHeader(activeStep) {
    const steps = [
      [1, "🎬 Tonton Video"],
      [2, "🎮 Main Game Kuis"],
      [3, "🏆 Hasil & Peringkat"]
    ];
    return `
      <div class="qz-steps">
        <button class="btn btn-sm btn-ghost" id="qzExitBtn">← Keluar Sesi</button>
        <div class="qz-step-track">
          ${steps.map(([n, lbl]) => `<span class="qz-step ${n === activeStep ? "active" : n < activeStep ? "done" : ""}">${n < activeStep ? "✓ " : ""}${lbl}</span>`).join("")}
        </div>
        <span class="pill-badge pill-purple">${esc(s.session.difficulty)}</span>
      </div>`;
  }

  /* ===================== LOBBY ===================== */
  function viewLobby() {
    stopTimers();
    const st = gData.stats || { totalPlays: 0, bestScore: 0, avgAccuracy: 0 };
    return `
      <section class="qz-hero">
        <div>
          <span class="hero-kicker">Mode Interaktif • Video + Game Quizizz + Soal</span>
          <h1>Belajar Seru: Tonton Video, Main Game &amp; Menang!</h1>
          <p>Dalam <strong>1 sesi terpadu</strong>: simak video animasi singkat ber-chapter, lalu langsung tantang dirimu di arena kuis bergaya <strong>Quizizz</strong> dengan timer, streak multiplier, power-up (50:50, +10 Dtk, 2× Poin), dan hadiah XP &amp; Koin!</p>
          <div class="hero-actions">
            ${gData.sessions[0] ? `<button class="btn btn-hero-primary" data-qz-start="${gData.sessions[0].id}">▶ Mulai Sesi Pertama</button>` : ""}
            ${gData.canCreate ? `<button class="btn btn-hero-ghost" id="qzNewSessionBtn">+ Buat Sesi Game (Admin)</button>` : ""}
          </div>
        </div>
        <div class="hero-stats-box">
          <div class="hero-stat"><strong>${gData.sessions.length}</strong><span>Sesi Video &amp; Game</span></div>
          <div class="hero-stat"><strong>${st.totalPlays}</strong><span>Sesi Dimainkan</span></div>
          <div class="hero-stat"><strong>${Number(st.bestScore).toLocaleString("id-ID")}</strong><span>Skor Tertinggi</span></div>
          <div class="hero-stat"><strong>${st.avgAccuracy}%</strong><span>Akurasi Rata-rata</span></div>
        </div>
      </section>

      <div class="grid grid-3">
        ${gData.sessions
          .map(
            (sess) => `
          <article class="card qz-lobby-card card-hover">
            <div class="qz-lobby-banner" style="background:${sess.gradient};">
              <div class="flex-between">
                <span class="pill-badge" style="background:rgba(255,255,255,0.22);color:#fff;">${esc(sess.difficulty)}</span>
                <span class="pill-badge" style="background:rgba(0,0,0,0.28);color:#fff;">${sess.questions.length} Soal • ${sess.video_duration_sec} dtk</span>
              </div>
              <div style="font-size:42px;margin:8px 0 4px;">${sess.icon}</div>
              <strong style="font-size:15.5px;color:#fff;line-height:1.3;">${esc(sess.title)}</strong>
            </div>
            <div class="qz-lobby-body">
              <p style="font-size:12.5px;color:var(--muted);flex:1;">${esc(sess.description)}</p>
              <div class="flex-wrap" style="font-size:11.5px;font-weight:700;">
                <span class="pill-badge pill-info">🎬 Video ${sess.video_chapters.length} Bab</span>
                <span class="pill-badge pill-warning">⚡ +${sess.xp_per_correct} XP/soal</span>
                <span class="pill-badge pill-success">🪙 +${sess.coin_reward} Koin</span>
              </div>
              <div class="qz-mini-best">
                <span>Rekor Anda: <strong>${sess.my_best_score > 0 ? `${sess.my_best_score.toLocaleString("id-ID")} (${sess.my_best_accuracy}%)` : "Belum main"}</strong></span>
                <small style="color:var(--muted);">${sess.plays_count}× dimainkan</small>
              </div>
              <button class="btn qz-btn-play" style="width:100%;" data-qz-start="${sess.id}">🎬 Tonton Video &amp; Main Game →</button>
            </div>
          </article>`
          )
          .join("")}
      </div>
    `;
  }

  /* ===================== PHASE 1: INTERACTIVE VIDEO ===================== */
  function currentChapter() {
    const chs = s.session.video_chapters || [];
    let cur = chs[0] || { emoji: "🎬", title: s.session.video_title, subtitle: s.session.description, key_point: "" };
    for (const c of chs) {
      if (s.vidTime >= Number(c.time_sec || 0)) cur = c;
    }
    return cur;
  }

  function viewVideoPhase() {
    const sess = s.session;
    const dur = Math.max(10, Number(sess.video_duration_sec || 36));
    const pct = Math.min(100, Math.round((s.vidTime / dur) * 100));
    const ch = currentChapter();
    const mmss = (sec) => {
      sec = Math.max(0, Math.floor(sec));
      return `${String(Math.floor(sec / 60)).padStart(2, "0")}:${String(sec % 60).padStart(2, "0")}`;
    };

    return `
      ${stepHeader(1)}
      <div class="grid grid-2-1">
        <div class="card" style="padding:16px;">
          <div class="flex-between mb-16">
            <div>
              <h2 style="font-size:18px;">${esc(sess.video_title)}</h2>
              <small style="color:var(--muted);">Simak video materi singkat sebelum masuk ke kuis game!</small>
            </div>
            <span class="pill-badge ${s.vidDone ? "pill-success" : "pill-info"}">${s.vidDone ? "✓ Video Selesai" : s.vidPlaying ? "▶ Memutar..." : "⏸ Jeda"}</span>
          </div>

          <!-- Animated Built-in Lesson Video Player -->
          <div class="qz-video-stage" style="background:${sess.gradient};">
            <div class="qz-vid-orb o1"></div>
            <div class="qz-vid-orb o2"></div>
            <div class="qz-vid-content ${s.vidPlaying ? "playing" : ""}" id="qzVidStageContent">
              <div class="qz-vid-emoji" id="qzVidEmoji">${ch.emoji || "🎬"}</div>
              <span class="qz-vid-badge" id="qzVidKey">${esc(ch.key_point || "POIN INTI")}</span>
              <h3 id="qzVidTitle">${esc(ch.title)}</h3>
              <p id="qzVidSub">${esc(ch.subtitle)}</p>
            </div>
            <button class="qz-vid-bigplay" id="qzVidToggleBtn" aria-label="Putar atau jeda video">${s.vidPlaying ? "⏸" : "▶"}</button>
          </div>

          <!-- Video Controls -->
          <div class="qz-vid-controls mt-12">
            <button class="btn btn-sm btn-prestasi" id="qzVidCtrlPlay">${s.vidPlaying ? "⏸ Jeda" : "▶ Putar"}</button>
            <div class="qz-vid-bar" id="qzVidSeekBar" title="Klik untuk lompat waktu">
              <div class="qz-vid-bar-fill" id="qzVidFill" style="width:${pct}%;"></div>
            </div>
            <span class="qz-vid-time" id="qzVidTimeLabel">${mmss(s.vidTime)} / ${mmss(dur)}</span>
            <button class="btn btn-sm" id="qzVidSpeedBtn">${s.vidSpeed}×</button>
          </div>

          <div class="flex-between mt-16" style="flex-wrap:wrap;gap:10px;">
            <button class="btn btn-sm btn-ghost" id="qzSkipToQuizBtn">Lewati langsung ke Game Kuis →</button>
            <button class="btn qz-btn-play ${s.vidDone ? "pulse" : ""}" id="qzGoQuizBtn">🎮 Lanjut ke Game Kuis (${sess.questions.length} Soal) →</button>
          </div>
        </div>

        <div class="card" style="height:fit-content;">
          <div class="card-head"><h3>Daftar Bab Video</h3><small>${sess.video_chapters.length} Bab</small></div>
          <div class="stack" style="gap:8px;">
            ${sess.video_chapters
              .map((c, idx) => {
                const active = ch.title === c.title;
                const passed = s.vidTime > Number(c.time_sec) + 8;
                return `
                <button class="qz-chapter-btn ${active ? "active" : passed ? "done" : ""}" data-qz-chap="${Number(c.time_sec)}">
                  <span style="font-size:20px;">${c.emoji || "📌"}</span>
                  <div style="text-align:left;flex:1;">
                    <strong>${idx + 1}. ${esc(c.title)}</strong>
                    <div style="font-size:11.5px;color:var(--muted);">${esc(c.key_point)}</div>
                  </div>
                  <small>${mmss(c.time_sec)}</small>
                </button>`;
              })
              .join("")}
          </div>
        </div>
      </div>
    `;
  }

  function updateVideoDOM() {
    if (s.mode !== "video" || !s.session) return;
    const dur = Math.max(10, Number(s.session.video_duration_sec || 36));
    const pct = Math.min(100, Math.round((s.vidTime / dur) * 100));
    const ch = currentChapter();
    const mmss = (sec) => {
      sec = Math.max(0, Math.floor(sec));
      return `${String(Math.floor(sec / 60)).padStart(2, "0")}:${String(sec % 60).padStart(2, "0")}`;
    };
    const fill = document.getElementById("qzVidFill");
    const tl = document.getElementById("qzVidTimeLabel");
    if (fill) fill.style.width = `${pct}%`;
    if (tl) tl.textContent = `${mmss(s.vidTime)} / ${mmss(dur)}`;
    const tEl = document.getElementById("qzVidTitle");
    if (tEl && tEl.textContent !== ch.title) {
      document.getElementById("qzVidEmoji").textContent = ch.emoji || "🎬";
      document.getElementById("qzVidKey").textContent = ch.key_point || "POIN INTI";
      tEl.textContent = ch.title;
      document.getElementById("qzVidSub").textContent = ch.subtitle;
    }
  }

  function toggleVideoPlay() {
    if (s.vidPlaying) {
      if (videoInterval) { clearInterval(videoInterval); videoInterval = null; }
      s.vidPlaying = false;
    } else {
      const dur = Math.max(10, Number(s.session.video_duration_sec || 36));
      if (s.vidTime >= dur) s.vidTime = 0;
      s.vidPlaying = true;
      videoInterval = setInterval(() => {
        s.vidTime += 0.25 * s.vidSpeed;
        if (s.vidTime >= dur) {
          s.vidTime = dur;
          s.vidDone = true;
          clearInterval(videoInterval);
          videoInterval = null;
          s.vidPlaying = false;
          core().toast("Video selesai! Sekarang lanjut ke Game Kuis! 🎮", "xp");
          core().render();
          return;
        }
        updateVideoDOM();
      }, 250);
    }
    core().render();
  }

  /* ===================== PHASE 2: QUIZIZZ GAME ARENA ===================== */
  function startQuizPhase() {
    stopTimers();
    s.mode = "quiz";
    s.qIdx = 0;
    s.score = 0;
    s.streak = 0;
    s.maxStreak = 0;
    s.correct = 0;
    s.answers = [];
    s.chosen = null;
    s.locked = false;
    s.hiddenOpts = [];
    s.doubleActive = false;
    s.pu5050Used = false;
    s.puTimeUsed = false;
    s.puDoubleUsed = false;
    s.startedAt = Date.now();
    startQuestionTimer();
    core().render();
  }

  function startQuestionTimer() {
    if (quizInterval) { clearInterval(quizInterval); quizInterval = null; }
    s.timeLeft = Number(s.session.time_per_question || 20);
    quizInterval = setInterval(() => {
      if (s.mode !== "quiz" || s.locked) return;
      s.timeLeft -= 1;
      const bar = document.getElementById("qzTimerFill");
      const num = document.getElementById("qzTimerNum");
      const maxT = Number(s.session.time_per_question || 20);
      if (bar) {
        const pct = Math.max(0, Math.min(100, (s.timeLeft / maxT) * 100));
        bar.style.width = `${pct}%`;
        bar.classList.toggle("danger", s.timeLeft <= 5);
      }
      if (num) num.textContent = `${Math.max(0, s.timeLeft)} dtk`;
      if (s.timeLeft <= 0) {
        handleAnswer(-1); // timeout
      }
    }, 1000);
  }

  function handleAnswer(optIdx) {
    if (s.locked) return;
    s.locked = true;
    if (quizInterval) { clearInterval(quizInterval); quizInterval = null; }
    const q = s.session.questions[s.qIdx];
    s.chosen = optIdx;
    s.answers[s.qIdx] = optIdx;

    if (optIdx === Number(q.correct_index)) {
      s.correct++;
      s.streak++;
      s.maxStreak = Math.max(s.maxStreak, s.streak);
      const speedBonus = Math.round((Math.max(0, s.timeLeft) / Math.max(1, s.session.time_per_question)) * 350);
      const streakMult = Math.min(2.5, 1 + (s.streak - 1) * 0.25);
      const puMult = s.doubleActive ? 2 : 1;
      const gained = Math.round((Number(q.points || 1000) + speedBonus) * streakMult * puMult);
      s.score += gained;
      spawnConfetti();
      core().toast(`Benar! +${gained.toLocaleString("id-ID")} poin${s.streak >= 2 ? ` (🔥 Streak ×${s.streak})` : ""}`, "xp");
    } else {
      s.streak = 0;
      core().toast(optIdx === -1 ? "Waktu habis! Perhatikan penjelasannya." : "Kurang tepat, coba perhatikan penjelasannya!", "warning");
    }
    s.doubleActive = false;
    core().render();
  }

  function viewQuizPhase() {
    const sess = s.session;
    const q = sess.questions[s.qIdx];
    const maxT = Number(sess.time_per_question || 20);
    const pctT = Math.max(0, Math.min(100, (s.timeLeft / maxT) * 100));
    const isCorrect = s.locked && s.chosen === Number(q.correct_index);

    return `
      ${stepHeader(2)}
      <div class="qz-arena">
        <!-- Arena HUD -->
        <div class="qz-hud">
          <div class="qz-hud-item"><span>Soal</span><strong>${s.qIdx + 1} / ${sess.questions.length}</strong></div>
          <div class="qz-hud-item"><span>Skor</span><strong style="color:#FDE047;">${s.score.toLocaleString("id-ID")}</strong></div>
          <div class="qz-hud-item"><span>Streak</span><strong>${s.streak > 0 ? `🔥 ${s.streak}×` : "0×"}</strong></div>
          <div class="qz-hud-item"><span>Waktu</span><strong id="qzTimerNum">${Math.max(0, s.timeLeft)} dtk</strong></div>
        </div>
        <div class="qz-timer-track"><div class="qz-timer-fill ${s.timeLeft <= 5 ? "danger" : ""}" id="qzTimerFill" style="width:${pctT}%;"></div></div>

        <!-- Question Card -->
        <div class="qz-question-box">
          ${s.doubleActive ? `<span class="pill-badge pill-warning mb-16">⚡ 2× Poin Aktif untuk Soal Ini!</span>` : ""}
          <h2>${esc(q.question)}</h2>
        </div>

        <!-- 4 Colorful Quizizz Answer Cards -->
        <div class="qz-options-grid">
          ${q.options
            .map((opt, idx) => {
              const hidden = s.hiddenOpts.includes(idx);
              let stateCls = "";
              if (s.locked) {
                if (idx === Number(q.correct_index)) stateCls = "correct";
                else if (idx === s.chosen) stateCls = "wrong";
                else stateCls = "dimmed";
              }
              return `
              <button class="qz-opt-card ${OPT_COLORS[idx]} ${stateCls}" data-qz-ans="${idx}" ${s.locked || hidden ? "disabled" : ""} style="${hidden ? "opacity:0.15;pointer-events:none;" : ""}">
                <span class="qz-opt-shape">${OPT_SHAPES[idx]}</span>
                <span class="qz-opt-text">${esc(opt)}</span>
                <kbd class="qz-opt-key">${idx + 1}</kbd>
              </button>`;
            })
            .join("")}
        </div>

        <!-- Power-Ups -->
        <div class="qz-powerups">
          <button class="qz-pu-btn" id="qzPu5050" ${s.pu5050Used || s.locked ? "disabled" : ""}>✂️ 50:50 ${s.pu5050Used ? "(Dipakai)" : ""}</button>
          <button class="qz-pu-btn" id="qzPuTime" ${s.puTimeUsed || s.locked ? "disabled" : ""}>⏸️ +10 Dtk ${s.puTimeUsed ? "(Dipakai)" : ""}</button>
          <button class="qz-pu-btn" id="qzPuDouble" ${s.puDoubleUsed || s.locked ? "disabled" : ""}>⚡ 2× Poin ${s.puDoubleUsed ? "(Dipakai)" : ""}</button>
        </div>

        <!-- Feedback Banner -->
        ${
          s.locked
            ? `<div class="qz-feedback ${isCorrect ? "ok" : "bad"}">
                <div>
                  <strong>${isCorrect ? "🎉 Jawaban Benar!" : s.chosen === -1 ? "⏰ Waktu Habis!" : "❌ Belum Tepat!"}</strong>
                  <p>${esc(q.explanation || "")}</p>
                </div>
                <button class="btn btn-hero-primary" id="qzNextBtn">${s.qIdx + 1 >= sess.questions.length ? "🏆 Lihat Hasil Akhir" : "Soal Berikutnya →"}</button>
              </div>`
            : ""
        }
      </div>
    `;
  }

  async function finishGame() {
    if (s.saving) return;
    s.saving = true;
    stopTimers();
    const elapsed = Math.max(5, Math.round((Date.now() - s.startedAt) / 1000));
    try {
      const res = await core().api(`/api/prestasi/games/${s.session.id}/complete`, "POST", {
        video_completed: true,
        answers: s.answers,
        time_spent_sec: elapsed,
        client_score: s.score,
        max_streak: s.maxStreak
      });
      s.lastResult = res.result;
      if (window.SPARK_EXT?.setGamification && res.gamification) {
        window.SPARK_EXT.setGamification(res.gamification);
      }
      if (res.award) window.SPARK_EXT?.showAwardToast?.(res.award);
      await load();
      // Keep fresh leaderboard reference
      s.session = gData.sessions.find((x) => x.id === s.session.id) || s.session;
      s.mode = "result";
      spawnConfetti();
      core().render();
    } catch (err) {
      core().toast(err.message, "error");
    } finally {
      s.saving = false;
    }
  }

  /* ===================== PHASE 3: RESULT & LEADERBOARD ===================== */
  function viewResultPhase() {
    const r = s.lastResult || { score: s.score, correct: s.correct, total: s.session.questions.length, accuracy: 0, maxStreak: s.maxStreak, xpEarned: 0, coinsEarned: 0, rank: 1 };
    const lb = s.session.leaderboard || [];

    return `
      ${stepHeader(3)}
      <section class="qz-result-hero">
        <div style="font-size:52px;margin-bottom:4px;">${r.accuracy >= 80 ? "🏆" : r.accuracy >= 60 ? "🎉" : "💪"}</div>
        <h1>${r.accuracy >= 80 ? "Luar Biasa! Kamu Juara!" : r.accuracy >= 60 ? "Bagus Sekali! Sesi Selesai!" : "Terus Berlatih, Pasti Bisa!"}</h1>
        <p>${esc(s.session.title)} • Peringkat Anda di Sesi Ini: <strong>#${r.rank}</strong></p>

        <div class="qz-result-stats">
          <div><small>Skor Akhir</small><strong>${Number(r.score).toLocaleString("id-ID")}</strong></div>
          <div><small>Akurasi</small><strong>${r.accuracy}% (${r.correct}/${r.total})</strong></div>
          <div><small>Streak Terbaik</small><strong>🔥 ${r.maxStreak}×</strong></div>
          <div><small>Hadiah Didapat</small><strong style="color:#FDE047;">+${r.xpEarned} XP • +${r.coinsEarned} 🪙</strong></div>
        </div>

        <div class="hero-actions" style="justify-content:center;margin-top:20px;">
          <button class="btn btn-hero-primary" id="qzReplayBtn">🔄 Main Ulang Game</button>
          <button class="btn btn-hero-ghost" id="qzRewatchBtn">🎬 Tonton Video Ulang</button>
          <button class="btn btn-hero-ghost" id="qzBackLobbyBtn">Pilih Sesi Lain</button>
        </div>
      </section>

      <div class="card">
        <div class="card-head"><h3>🏆 Papan Peringkat Sesi: ${esc(s.session.title)}</h3><small>Rekor terbaik per peserta (MySQL)</small></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Rank</th><th>Peserta</th><th>Skor Terbaik</th><th>Akurasi</th><th>Streak</th><th>Waktu</th></tr></thead>
            <tbody>
              ${lb
                .map(
                  (row) => `
                <tr class="leader-row ${row.isMe ? "me" : ""}">
                  <td><strong>${row.rank === 1 ? "🥇" : row.rank === 2 ? "🥈" : row.rank === 3 ? "🥉" : `#${row.rank}`}</strong></td>
                  <td><div style="display:flex;align-items:center;gap:8px;"><span class="avatar" style="width:30px;height:30px;font-size:11px;">${esc(row.initials)}</span><strong>${esc(row.name)}</strong> ${row.isMe ? `<span class="pill-badge pill-purple">Anda</span>` : ""}</div></td>
                  <td><strong style="color:var(--prestasi);">${row.score.toLocaleString("id-ID")}</strong></td>
                  <td>${row.accuracy_pct}%</td>
                  <td>🔥 ${row.max_streak}×</td>
                  <td>${row.time_spent_sec} dtk</td>
                </tr>`
                )
                .join("")}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  function openNewSessionModal() {
    core().openModal({
      title: "Buat Sesi Video & Game Quizizz Baru",
      subtitle: "Tersimpan langsung ke database MySQL PRESTASI",
      body: `
        <form id="qzNewForm" class="form-grid">
          <div class="form-field full"><label>Judul Sesi Game</label><input class="input" name="title" required placeholder="Contoh: Kuis Cepat Standar WASH" /></div>
          <div class="form-field"><label>Kategori</label><select class="select" name="category"><option>Pengamanan Anak</option><option>Kemanusiaan</option><option>Tata Kelola &amp; Digital</option><option>Lokalisasi</option></select></div>
          <div class="form-field"><label>Kesulitan</label><select class="select" name="difficulty"><option>Mudah</option><option>Menengah</option><option>Menantang</option></select></div>
          <div class="form-field full"><label>Judul Video Materi</label><input class="input" name="video_title" required placeholder="Video Interaktif: Pengantar WASH Aman" /></div>
          <div class="form-field full"><label>Pertanyaan Pertama</label><input class="input" name="q1" required placeholder="Apa fungsi utama sanitasi aman di posko?" /></div>
          <div class="form-field"><label>Pilihan 1</label><input class="input" name="o0" required placeholder="Pilihan A" /></div>
          <div class="form-field"><label>Pilihan 2</label><input class="input" name="o1" required placeholder="Pilihan B" /></div>
          <div class="form-field"><label>Pilihan 3</label><input class="input" name="o2" required placeholder="Pilihan C" /></div>
          <div class="form-field"><label>Pilihan 4</label><input class="input" name="o3" required placeholder="Pilihan D" /></div>
          <div class="form-field full"><label>Jawaban Benar</label><select class="select" name="q1_ans"><option value="0">Pilihan 1</option><option value="1">Pilihan 2</option><option value="2">Pilihan 3</option><option value="3">Pilihan 4</option></select></div>
        </form>
      `,
      footer: `<button class="btn" data-close-modal="appModal">Batal</button><button class="btn qz-btn-play" id="qzSaveNewBtn">Simpan Sesi</button>`
    });
    document.getElementById("qzSaveNewBtn").onclick = async () => {
      const fd = new FormData(document.getElementById("qzNewForm"));
      try {
        await core().api("/api/prestasi/games", "POST", {
          title: String(fd.get("title") || ""),
          category: String(fd.get("category") || "Pengamanan Anak"),
          difficulty: String(fd.get("difficulty") || "Mudah"),
          video_title: String(fd.get("video_title") || ""),
          q1: String(fd.get("q1") || ""),
          q1_opts: [String(fd.get("o0")), String(fd.get("o1")), String(fd.get("o2")), String(fd.get("o3"))],
          q1_ans: Number(fd.get("q1_ans") || 0)
        });
        await load();
        core().closeModal();
        core().toast("Sesi Video & Game baru ditambahkan!", "success");
        core().render();
      } catch (err) {
        core().toast(err.message, "error");
      }
    };
  }

  /* ===================== EVENTS ===================== */
  document.addEventListener("click", (e) => {
    const c = core();
    if (!c || window.APP_SITE !== "prestasi") return;

    const startBtn = e.target.closest("[data-qz-start]");
    if (startBtn) {
      const sess = gData?.sessions?.find((x) => String(x.id) === String(startBtn.dataset.qzStart));
      if (sess) {
        stopTimers();
        s.session = sess;
        s.mode = "video";
        s.vidTime = 0;
        s.vidDone = false;
        s.vidSpeed = 1;
        c.render();
      }
      return;
    }

    if (e.target.closest("#qzExitBtn") || e.target.closest("#qzBackLobbyBtn")) {
      stopTimers();
      s.mode = "lobby";
      s.session = null;
      c.render();
      return;
    }

    if (e.target.closest("#qzVidToggleBtn") || e.target.closest("#qzVidCtrlPlay")) {
      toggleVideoPlay();
      return;
    }

    if (e.target.closest("#qzVidSpeedBtn")) {
      const speeds = [1, 1.25, 1.5, 2];
      s.vidSpeed = speeds[(speeds.indexOf(s.vidSpeed) + 1) % speeds.length];
      c.render();
      return;
    }

    const seek = e.target.closest("#qzVidSeekBar");
    if (seek && s.session) {
      const rect = seek.getBoundingClientRect();
      const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
      s.vidTime = ratio * Number(s.session.video_duration_sec || 36);
      if (ratio >= 0.95) s.vidDone = true;
      updateVideoDOM();
      c.render();
      return;
    }

    const chap = e.target.closest("[data-qz-chap]");
    if (chap) {
      s.vidTime = Number(chap.dataset.qzChap);
      updateVideoDOM();
      c.render();
      return;
    }

    if (e.target.closest("#qzGoQuizBtn") || e.target.closest("#qzSkipToQuizBtn") || e.target.closest("#qzReplayBtn")) {
      startQuizPhase();
      return;
    }

    if (e.target.closest("#qzRewatchBtn")) {
      stopTimers();
      s.mode = "video";
      s.vidTime = 0;
      s.vidDone = false;
      c.render();
      return;
    }

    const ansBtn = e.target.closest("[data-qz-ans]");
    if (ansBtn) {
      handleAnswer(Number(ansBtn.dataset.qzAns));
      return;
    }

    if (e.target.closest("#qzPu5050") && !s.pu5050Used && !s.locked) {
      const q = s.session.questions[s.qIdx];
      const wrongs = [0, 1, 2, 3].filter((i) => i !== Number(q.correct_index));
      s.hiddenOpts = wrongs.sort(() => Math.random() - 0.5).slice(0, 2);
      s.pu5050Used = true;
      c.toast("Power-Up 50:50 diaktifkan! 2 jawaban salah disingkirkan.", "info");
      c.render();
      return;
    }

    if (e.target.closest("#qzPuTime") && !s.puTimeUsed && !s.locked) {
      s.timeLeft += 10;
      s.puTimeUsed = true;
      c.toast("Power-Up +10 Detik diaktifkan!", "info");
      c.render();
      return;
    }

    if (e.target.closest("#qzPuDouble") && !s.puDoubleUsed && !s.locked) {
      s.doubleActive = true;
      s.puDoubleUsed = true;
      c.toast("Power-Up 2× Poin aktif untuk soal ini!", "xp");
      c.render();
      return;
    }

    if (e.target.closest("#qzNextBtn")) {
      if (s.qIdx + 1 >= s.session.questions.length) {
        finishGame();
      } else {
        s.qIdx++;
        s.chosen = null;
        s.locked = false;
        s.hiddenOpts = [];
        startQuestionTimer();
        c.render();
      }
      return;
    }

    if (e.target.closest("#qzNewSessionBtn")) openNewSessionModal();
  });

  // Keyboard shortcuts 1-4 during Quizizz Arena
  document.addEventListener("keydown", (e) => {
    if (window.APP_SITE !== "prestasi" || s.mode !== "quiz" || s.locked) return;
    if (["1", "2", "3", "4"].includes(e.key)) {
      const idx = Number(e.key) - 1;
      if (!s.hiddenOpts.includes(idx)) handleAnswer(idx);
    }
  });

  window.PRESTASI_GAME = { load, render, getSessionsCount, stopTimers };
})();
