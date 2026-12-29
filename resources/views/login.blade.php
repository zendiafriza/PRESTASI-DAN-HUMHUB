@php
  $isPrestasi = ($site ?? 'prestasi') === 'prestasi';
  $siteShort = $isPrestasi ? 'PRESTASI' : 'HumHub';
  $siteFull = $isPrestasi ? 'Sistem Manajemen Pembelajaran (LMS)' : 'Humanitarian Hub';
  $siteDesc = $isPrestasi
      ? 'Masukkan akun Anda untuk mengakses kursus daring, sertifikasi LSP, jalur kapasitas mitra, Gamifikasi & Video Game Quizizz.'
      : 'Masukkan akun Anda untuk mengakses marketplace kit darurat, kurir GoSend/Lalamove, portal vendor, SitRep & 9 Unit Respons.';
  $accent = $isPrestasi ? '#0F5FA6' : '#0D7A66';
  $accentDark = $isPrestasi ? '#0A477E' : '#065F46';
  $accentGlow = $isPrestasi ? 'rgba(15, 95, 166, 0.14)' : 'rgba(13, 122, 102, 0.14)';
  $curLocale = $locale ?? session('locale', 'id');
@endphp
<!DOCTYPE html>
<html lang="{{ $curLocale }}" dir="{{ $curLocale === 'ar' ? 'rtl' : 'ltr' }}" data-theme="light" data-site="{{ $site }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="{{ $accent }}" />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='{{ urlencode($accent) }}'/><text x='16' y='22' font-size='18' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>{{ $isPrestasi ? 'P' : 'H' }}</text></svg>" />
  <title>Masuk — {{ $siteShort }} | Save the Children Indonesia</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/spark.css') }}" />
  <style>
    body.login-page {
      background-image:
        radial-gradient(circle at 15% 10%, {{ $accentGlow }}, transparent 42%),
        radial-gradient(circle at 88% 85%, {{ $accentGlow }}, transparent 40%);
    }
    .login-shell {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 68px 20px 36px;
    }
    .login-card {
      width: 100%;
      max-width: 470px;
      background: var(--surface);
      border: 1px solid var(--line);
      border-top: 4px solid {{ $accent }};
      border-radius: 20px;
      padding: 30px 28px;
      box-shadow: var(--shadow-lg);
    }
    .auth-tabs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      background: var(--bg-subtle);
      padding: 5px;
      border-radius: 12px;
      border: 1px solid var(--line);
      margin: 14px 0 18px;
    }
    .auth-tab {
      height: 38px;
      border: 0;
      border-radius: 9px;
      background: transparent;
      color: var(--muted);
      font-weight: 700;
      font-size: 13.5px;
      cursor: pointer;
      transition: all 0.16s ease;
    }
    .auth-tab:hover { color: var(--ink); }
    .auth-tab.active {
      background: var(--surface);
      color: {{ $accent }};
      box-shadow: var(--shadow-xs);
    }
    .auth-switch-hint {
      text-align: center;
      font-size: 12.5px;
      color: var(--muted);
      margin-top: 14px;
    }
    .auth-switch-hint button {
      border: 0; background: transparent; padding: 0; cursor: pointer;
      color: {{ $accent }}; font-weight: 700; font-size: 12.5px;
    }
    .auth-switch-hint button:hover { text-decoration: underline; }
    .login-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
    .login-title { font-size: 24px; font-weight: 800; letter-spacing: -0.02em; }
    .login-sub { font-size: 13.5px; color: var(--muted); margin-top: 6px; line-height: 1.55; }
    .pw-wrap { position: relative; display: flex; align-items: center; }
    .pw-wrap .input { width: 100%; padding-inline-end: 78px; height: 42px; }
    .pw-toggle {
      position: absolute; inset-inline-end: 6px;
      border: 0; background: transparent; color: var(--muted);
      cursor: pointer; padding: 6px 8px; border-radius: 8px; font-size: 12px; font-weight: 700;
    }
    .pw-toggle:hover { color: var(--ink); background: var(--bg-subtle); }
    .login-btn {
      width: 100%; height: 44px; font-size: 14px; font-weight: 700; margin-top: 4px;
      background: linear-gradient(135deg, {{ $accent }}, {{ $accentDark }});
      border-color: transparent; color: #fff;
      box-shadow: 0 6px 18px {{ $accentGlow }};
    }
    .login-btn:hover { filter: brightness(1.06); }
    .login-toolbar {
      position: fixed; top: 14px; inset-inline-end: 18px; z-index: 50;
      display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    }
    .login-pill {
      display: inline-flex; align-items: center; gap: 6px;
      font-size: 10.5px; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase;
      padding: 3px 9px; border-radius: 99px;
      background: {{ $accentGlow }}; color: {{ $accent }};
      margin-bottom: 10px;
    }
    .input:focus {
      border-color: {{ $accent }};
      box-shadow: 0 0 0 3px {{ $accentGlow }};
    }
  </style>
</head>
<body class="login-page site-{{ $site }}">
  <a href="#loginMain" class="skip-link" data-i18n="skip_content">Lewati ke konten utama</a>
  <div class="accent-bar site-accent-{{ $site }}" aria-hidden="true"></div>

  <div class="login-toolbar">
    <select class="select lang-select-control" aria-label="Pilih Bahasa" style="height:34px;font-size:12px;">
      <option value="id" {{ $curLocale === 'id' ? 'selected' : '' }}>🇮🇩 ID</option>
      <option value="en" {{ $curLocale === 'en' ? 'selected' : '' }}>🇬🇧 EN</option>
      <option value="ar" {{ $curLocale === 'ar' ? 'selected' : '' }}>🇸🇦 AR</option>
      <option value="jv" {{ $curLocale === 'jv' ? 'selected' : '' }}>🇮🇩 JV</option>
    </select>
    <button type="button" class="audio-toggle-btn" id="audioToggleBtn" aria-pressed="false" title="Aktifkan / Matikan Pembaca Audio">
      <span>🔊</span>
      <span id="audioBtnLabel" data-i18n="audio_off">Audio</span>
    </button>
    <button type="button" class="icon-btn" id="loginThemeBtn" title="Mode Terang / Gelap" aria-label="Ubah tema">◐</button>
  </div>

  <main class="login-shell" id="loginMain" tabindex="-1">
    <section class="login-card">
      <div class="login-brand">
        @if ($isPrestasi)
          <svg viewBox="0 0 36 36" width="40" height="40" fill="none" aria-hidden="true">
            <defs>
              <linearGradient id="lbg" x1="0" y1="0" x2="36" y2="36">
                <stop offset="0%" stop-color="#1E88E5"/>
                <stop offset="100%" stop-color="#0A477E"/>
              </linearGradient>
            </defs>
            <rect width="36" height="36" rx="10" fill="url(#lbg)"/>
            <path d="M18 8 6.5 13.8 18 19.6l11.5-5.8L18 8z" fill="#fff"/>
            <path d="M10.5 16.5V22c0 1.8 3.4 3.6 7.5 3.6s7.5-1.8 7.5-3.6v-5.5L18 20.2l-7.5-3.7z" fill="rgba(255,255,255,0.88)"/>
            <circle cx="27.5" cy="10" r="2.5" fill="#FFD166"/>
          </svg>
        @else
          <svg viewBox="0 0 36 36" width="40" height="40" fill="none" aria-hidden="true">
            <defs>
              <linearGradient id="lbg" x1="0" y1="0" x2="36" y2="36">
                <stop offset="0%" stop-color="#14B8A6"/>
                <stop offset="100%" stop-color="#065F46"/>
              </linearGradient>
            </defs>
            <rect width="36" height="36" rx="10" fill="url(#lbg)"/>
            <circle cx="18" cy="18" r="9.5" stroke="#fff" stroke-width="2.1"/>
            <path d="M18 8.5a12 12 0 0 1 0 19M18 8.5a12 12 0 0 0 0 19M9 18h18" stroke="#fff" stroke-width="1.8"/>
            <circle cx="27.5" cy="9.5" r="2.4" fill="#F87171"/>
          </svg>
        @endif
        <div>
          <strong style="font-size:20px;font-weight:800;letter-spacing:0.02em;color:var(--ink);">{{ $siteShort }}</strong>
          <div style="font-size:11.5px;color:var(--muted);font-weight:600;">Save the Children Indonesia</div>
        </div>
      </div>

      @php
        $hasRegErr = $errors->hasAny(['name', 'username', 'email', 'password', 'password_confirmation', 'account_type', 'organization']);
        $startRegister = request()->query('tab') === 'register' || old('_form') === 'register' || $hasRegErr;
      @endphp

      <span class="login-pill">{{ $siteFull }}</span>

      <!-- Auth Tabs: Login vs Register -->
      <div class="auth-tabs" role="tablist" aria-label="Pilih Masuk atau Daftar">
        <button type="button" role="tab" id="tabLoginBtn" class="auth-tab {{ $startRegister ? '' : 'active' }}" aria-selected="{{ $startRegister ? 'false' : 'true' }}" data-i18n="tab_login">Masuk</button>
        <button type="button" role="tab" id="tabRegisterBtn" class="auth-tab {{ $startRegister ? 'active' : '' }}" aria-selected="{{ $startRegister ? 'true' : 'false' }}" data-i18n="tab_register">Daftar Akun Baru</button>
      </div>

      <h1 class="login-title" id="authHeading">{{ $startRegister ? "Daftar di {$siteShort}" : "Masuk ke {$siteShort}" }}</h1>
      <p class="login-sub" id="authSub">{{ $startRegister ? 'Buat akun baru untuk mulai menggunakan seluruh layanan sesuai peran Anda.' : $siteDesc }}</p>

      @if (session('status'))
        <div class="notice notice-success mt-12"><div>{{ session('status') }}</div></div>
      @endif

      @if ($errors->any())
        <div class="notice notice-danger mt-12" role="alert">
          <div>{{ $errors->first() }}</div>
        </div>
      @endif

      <!-- LOGIN PANEL -->
      <div id="loginPanel" {{ $startRegister ? 'hidden' : '' }}>
        <!-- Google / Gmail Login Button -->
        <div class="mt-16">
          @if ($googleConfigured)
            <a href="{{ route('auth.google') }}" class="google-btn">
              <svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true">
                <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.9-5.5 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.2.8 3.9 1.5l2.7-2.6C16.9 3.3 14.7 2.4 12 2.4 6.7 2.4 2.4 6.7 2.4 12s4.3 9.6 9.6 9.6c5.5 0 9.2-3.9 9.2-9.4 0-.6-.1-1.1-.2-1.6H12z"/>
              </svg>
              <span data-i18n="login_google">Masuk dengan Gmail / Google</span>
            </a>
          @else
            <button type="button" class="google-btn" id="openGmailModalBtn">
              <svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true">
                <path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.8h5.4c-.2 1.2-.9 2.3-2 3v2.5h3.2c1.9-1.7 3-4.3 3-7.3z"/>
                <path fill="#34A853" d="M12 22c2.7 0 5-.9 6.6-2.4l-3.2-2.5c-.9.6-2 1-3.4 1-2.6 0-4.9-1.8-5.7-4.2H3v2.6C4.7 19.8 8.1 22 12 22z"/>
                <path fill="#FBBC05" d="M6.3 13.9c-.2-.6-.3-1.2-.3-1.9s.1-1.3.3-1.9V7.5H3C2.4 8.9 2 10.4 2 12s.4 3.1 1 4.5l3.3-2.6z"/>
                <path fill="#EA4335" d="M12 5.9c1.5 0 2.8.5 3.8 1.5l2.9-2.9C17 2.9 14.7 2 12 2 8.1 2 4.7 4.2 3 7.5l3.3 2.6C7.1 7.7 9.4 5.9 12 5.9z"/>
              </svg>
              <span data-i18n="login_google">Masuk dengan Gmail / Google</span>
            </button>
          @endif
        </div>

        <div class="login-divider"><span data-i18n="login_or">atau masuk dengan username</span></div>

        <form method="POST" action="{{ route('login.post') }}" class="stack" style="gap:14px;">
          @csrf
          <div class="form-field">
            <label for="loginInput" data-i18n="username_label">Username atau Email</label>
            <input id="loginInput" name="login" type="text" class="input" style="height:42px;" value="{{ old('login') }}" data-i18n-ph="username_ph" placeholder="Masukkan username atau email" autocomplete="username" required />
          </div>

          <div class="form-field">
            <label for="pwInput" data-i18n="password_label">Password</label>
            <div class="pw-wrap">
              <input id="pwInput" name="password" type="password" class="input" data-i18n-ph="password_ph" placeholder="Masukkan password" autocomplete="current-password" required />
              <button type="button" class="pw-toggle" id="pwToggleBtn" data-i18n="show_pw">Lihat</button>
            </div>
          </div>

          <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ink-2);cursor:pointer;">
            <input type="checkbox" name="remember" />
            <span data-i18n="remember_me">Ingat sesi login di perangkat ini</span>
          </label>

          <button type="submit" class="btn login-btn">Masuk ke {{ $siteShort }} →</button>
        </form>

        <div class="auth-switch-hint">
          <span data-i18n="no_account">Belum punya akun?</span>
          <button type="button" id="goRegisterLink" data-i18n="register_now">Daftar sekarang</button>
        </div>
      </div>

      <!-- REGISTER PANEL -->
      <div id="registerPanel" {{ $startRegister ? '' : 'hidden' }}>
        <form method="POST" action="{{ route('register.post') }}" class="stack mt-12" style="gap:12px;">
          @csrf
          <input type="hidden" name="_form" value="register" />

          <div class="form-field">
            <label for="regName" data-i18n="reg_name_label">Nama Lengkap</label>
            <input id="regName" name="name" type="text" class="input" style="height:40px;" value="{{ old('name') }}" placeholder="Contoh: Budi Pratama" required />
          </div>

          <div class="form-grid" style="gap:10px;">
            <div class="form-field">
              <label for="regUsername" data-i18n="reg_username_label">Username</label>
              <input id="regUsername" name="username" type="text" class="input" style="height:40px;" value="{{ old('username') }}" placeholder="budi_pratama" autocomplete="username" required />
            </div>
            <div class="form-field">
              <label for="regType" data-i18n="reg_role_label">Daftar Sebagai</label>
              <select id="regType" name="account_type" class="select" style="height:40px;" required>
                <option value="public" {{ old('account_type', 'public') === 'public' ? 'selected' : '' }}>Umum / Publik</option>
                <option value="learner" {{ old('account_type') === 'learner' ? 'selected' : '' }}>Peserta / Relawan</option>
                <option value="partner" {{ old('account_type') === 'partner' ? 'selected' : '' }}>Mitra / Vendor</option>
              </select>
            </div>
          </div>

          <div class="form-field">
            <label for="regEmail" data-i18n="reg_email_label">Alamat Email</label>
            <input id="regEmail" name="email" type="email" class="input" style="height:40px;" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required />
          </div>

          <div class="form-field">
            <label for="regOrg" data-i18n="reg_org_label">Organisasi / Instansi (Opsional)</label>
            <input id="regOrg" name="organization" type="text" class="input" style="height:40px;" value="{{ old('organization') }}" placeholder="Nama yayasan / sekolah / komunitas / toko" />
          </div>

          <div class="form-grid" style="gap:10px;">
            <div class="form-field">
              <label for="regPw" data-i18n="password_label">Password</label>
              <div class="pw-wrap">
                <input id="regPw" name="password" type="password" class="input" style="height:40px;" minlength="6" placeholder="Min. 6 karakter" autocomplete="new-password" required />
              </div>
            </div>
            <div class="form-field">
              <label for="regPwConfirm" data-i18n="reg_confirm_pw_label">Ulangi Password</label>
              <div class="pw-wrap">
                <input id="regPwConfirm" name="password_confirmation" type="password" class="input" style="height:40px;" minlength="6" placeholder="Konfirmasi password" autocomplete="new-password" required />
              </div>
            </div>
          </div>

          <button type="submit" class="btn login-btn" data-i18n="reg_submit_btn">Buat Akun &amp; Masuk →</button>
        </form>

        <div class="auth-switch-hint">
          <span data-i18n="have_account">Sudah punya akun?</span>
          <button type="button" id="goLoginLink" data-i18n="login_now">Masuk di sini</button>
        </div>
      </div>

      <div class="notice notice-info mt-16">
        <div data-i18n="privacy_note">
          <strong>Keamanan &amp; Privasi:</strong> Akses dibatasi sesuai peran akun (RBAC) dan dilindungi standar <strong>UU PDP No. 27/2022</strong>.
        </div>
      </div>
    </section>
  </main>

  <!-- Gmail Quick Login Modal (when GOOGLE_CLIENT_ID is not yet set in .env) -->
  @if (!$googleConfigured)
  <div class="modal-overlay" id="gmailModal" {{ request()->query('gmail') ? '' : 'hidden' }}>
    <div class="modal modal-md" role="dialog" aria-modal="true" aria-labelledby="gmailModalTitle">
      <div class="modal-header">
        <div>
          <h3 id="gmailModalTitle" data-i18n="gmail_modal_title">Masuk dengan Akun Gmail</h3>
          <p class="modal-subtitle" data-i18n="gmail_modal_sub">Masukkan alamat @gmail.com Anda untuk masuk langsung (Mode Lokal). Untuk OAuth Google resmi, isi GOOGLE_CLIENT_ID &amp; GOOGLE_CLIENT_SECRET di .env.</p>
        </div>
        <button type="button" class="icon-btn" id="closeGmailModalBtn" aria-label="Tutup">&times;</button>
      </div>
      <form method="POST" action="{{ route('auth.gmail.local') }}">
        @csrf
        <div class="modal-body stack" style="gap:12px;">
          <div class="form-field">
            <label for="gmailInput" data-i18n="gmail_email_label">Alamat Gmail (@gmail.com)</label>
            <input id="gmailInput" name="gmail" type="email" class="input" placeholder="namaanda@gmail.com" value="{{ old('gmail') }}" required />
          </div>
          <div class="form-field">
            <label for="gmailNameInput" data-i18n="gmail_name_label">Nama Lengkap (Opsional)</label>
            <input id="gmailNameInput" name="gmail_name" type="text" class="input" placeholder="Nama lengkap Anda" value="{{ old('gmail_name') }}" />
          </div>
          <div class="notice notice-info">
            <div>Akun Gmail baru otomatis terdaftar di MySQL sebagai pengguna <strong>Umum / Publik</strong> dan dapat mengakses {{ $siteShort }}.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn" id="cancelGmailModalBtn" data-i18n="crud_cancel">Batal</button>
          <button type="submit" class="btn login-btn" style="width:auto;margin:0;height:38px;" data-i18n="gmail_submit">Lanjutkan dengan Gmail →</button>
        </div>
      </form>
    </div>
  </div>
  @endif

  <script>
    (function () {
      const storageKey = "theme_{{ $site }}";
      const saved = (() => { try { return localStorage.getItem(storageKey); } catch { return null; } })();
      document.documentElement.setAttribute("data-theme", saved || "light");
      document.getElementById("loginThemeBtn").onclick = () => {
        const next = document.documentElement.getAttribute("data-theme") === "dark" ? "light" : "dark";
        document.documentElement.setAttribute("data-theme", next);
        try { localStorage.setItem(storageKey, next); } catch {}
      };
      const pw = document.getElementById("pwInput");
      const toggle = document.getElementById("pwToggleBtn");
      toggle.onclick = () => {
        const show = pw.type === "password";
        pw.type = show ? "text" : "password";
        toggle.textContent = show ? (window.APP_I18N?.t("hide_pw") || "Sembunyi") : (window.APP_I18N?.t("show_pw") || "Lihat");
      };

      const gm = document.getElementById("gmailModal");
      const openGm = document.getElementById("openGmailModalBtn");
      const closeGm = () => { if (gm) gm.hidden = true; };
      if (openGm && gm) openGm.onclick = () => { gm.hidden = false; document.getElementById("gmailInput")?.focus(); };
      document.getElementById("closeGmailModalBtn")?.addEventListener("click", closeGm);
      document.getElementById("cancelGmailModalBtn")?.addEventListener("click", closeGm);
      if (gm) gm.addEventListener("click", (e) => { if (e.target === gm) closeGm(); });

      // Switch between Login and Register panels
      const loginPanel = document.getElementById("loginPanel");
      const regPanel = document.getElementById("registerPanel");
      const tabLogin = document.getElementById("tabLoginBtn");
      const tabReg = document.getElementById("tabRegisterBtn");
      const heading = document.getElementById("authHeading");
      const sub = document.getElementById("authSub");
      const siteShort = @json($siteShort);
      const loginDesc = @json($siteDesc);
      const setMode = (mode) => {
        const isReg = mode === "register";
        loginPanel.hidden = isReg;
        regPanel.hidden = !isReg;
        tabLogin.classList.toggle("active", !isReg);
        tabReg.classList.toggle("active", isReg);
        tabLogin.setAttribute("aria-selected", !isReg ? "true" : "false");
        tabReg.setAttribute("aria-selected", isReg ? "true" : "false");
        heading.textContent = isReg ? `Daftar di ${siteShort}` : `Masuk ke ${siteShort}`;
        sub.textContent = isReg ? "Buat akun baru untuk mulai menggunakan seluruh layanan sesuai peran Anda." : loginDesc;
        if (window.APP_I18N?.speak) window.APP_I18N.speak(heading.textContent);
        if (isReg) document.getElementById("regName")?.focus();
        else document.getElementById("loginInput")?.focus();
      };
      tabLogin.onclick = () => setMode("login");
      tabReg.onclick = () => setMode("register");
      document.getElementById("goRegisterLink")?.addEventListener("click", () => setMode("register"));
      document.getElementById("goLoginLink")?.addEventListener("click", () => setMode("login"));

      // Anti-419: Refresh all CSRF tokens when page is restored from bfcache or refocused
      const refreshCsrfTokens = () => {
        fetch("/csrf-token", { credentials: "same-origin", cache: "no-store" })
          .then((r) => r.ok ? r.json() : null)
          .then((d) => {
            if (d && d.token) {
              document.querySelectorAll('input[name="_token"]').forEach((inp) => { inp.value = d.token; });
            }
          })
          .catch(() => {});
      };
      window.addEventListener("pageshow", (e) => {
        if (e.persisted) window.location.reload();
        else refreshCsrfTokens();
      });
      document.addEventListener("visibilitychange", () => {
        if (document.visibilityState === "visible") refreshCsrfTokens();
      });
    })();
  </script>
  <script src="{{ asset('js/i18n-a11y.js') }}"></script>
</body>
</html>
