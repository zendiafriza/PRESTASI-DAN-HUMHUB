@php
  $isPrestasi = ($site ?? 'prestasi') === 'prestasi';
  $siteShort = $isPrestasi ? 'PRESTASI' : 'HumHub';
  $siteFull = $isPrestasi ? 'Sistem Manajemen Pembelajaran (LMS)' : 'Humanitarian Hub';
  $siteDesc = $isPrestasi
      ? 'Masukkan akun Anda untuk mengakses kursus daring, sertifikasi LSP, jalur kapasitas mitra, dan fitur Gamifikasi.'
      : 'Masukkan akun Anda untuk mengakses dasbor kesiapsiagaan, SitRep darurat, pasar sumber daya, 9 Unit Respons & ER 26 Minggu.';
  $accent = $isPrestasi ? '#0F5FA6' : '#0D7A66';
  $accentDark = $isPrestasi ? '#0A477E' : '#065F46';
  $accentGlow = $isPrestasi ? 'rgba(15, 95, 166, 0.14)' : 'rgba(13, 122, 102, 0.14)';
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light" data-site="{{ $site }}">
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
      padding: 28px 20px;
    }
    .login-card {
      width: 100%;
      max-width: 440px;
      background: var(--surface);
      border: 1px solid var(--line);
      border-top: 4px solid {{ $accent }};
      border-radius: 20px;
      padding: 34px 30px;
      box-shadow: var(--shadow-lg);
    }
    .login-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
    .login-title { font-size: 24px; font-weight: 800; letter-spacing: -0.02em; }
    .login-sub { font-size: 13.5px; color: var(--muted); margin-top: 6px; line-height: 1.55; }
    .pw-wrap { position: relative; display: flex; align-items: center; }
    .pw-wrap .input { width: 100%; padding-right: 76px; height: 42px; }
    .pw-toggle {
      position: absolute; right: 6px;
      border: 0; background: transparent; color: var(--muted);
      cursor: pointer; padding: 6px 8px; border-radius: 8px; font-size: 12px; font-weight: 700;
    }
    .pw-toggle:hover { color: var(--ink); background: var(--bg-subtle); }
    .login-btn {
      width: 100%; height: 44px; font-size: 14px; font-weight: 700; margin-top: 6px;
      background: linear-gradient(135deg, {{ $accent }}, {{ $accentDark }});
      border-color: transparent; color: #fff;
      box-shadow: 0 6px 18px {{ $accentGlow }};
    }
    .login-btn:hover { filter: brightness(1.06); }
    .login-theme-btn { position: fixed; top: 16px; right: 18px; z-index: 50; }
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
  <div class="accent-bar site-accent-{{ $site }}" aria-hidden="true"></div>
  <button class="icon-btn login-theme-btn" id="loginThemeBtn" title="Mode Terang / Gelap" aria-label="Ubah tema">◐</button>

  <main class="login-shell">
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

      <span class="login-pill">{{ $siteFull }}</span>
      <h1 class="login-title">Masuk ke {{ $siteShort }}</h1>
      <p class="login-sub">{{ $siteDesc }}</p>

      @if (session('status'))
        <div class="notice notice-success mt-12"><div>{{ session('status') }}</div></div>
      @endif

      @if ($errors->any())
        <div class="notice notice-danger mt-12">
          <div>{{ $errors->first() }}</div>
        </div>
      @endif

      <form method="POST" action="{{ route('login.post') }}" class="stack mt-16" style="gap:14px;">
        @csrf
        <div class="form-field">
          <label for="loginInput">Username atau Email</label>
          <input id="loginInput" name="login" type="text" class="input" style="height:42px;" value="{{ old('login') }}" placeholder="Masukkan username atau email" autocomplete="username" required autofocus />
        </div>

        <div class="form-field">
          <label for="pwInput">Password</label>
          <div class="pw-wrap">
            <input id="pwInput" name="password" type="password" class="input" placeholder="Masukkan password" autocomplete="current-password" required />
            <button type="button" class="pw-toggle" id="pwToggleBtn">Lihat</button>
          </div>
        </div>

        <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ink-2);cursor:pointer;">
          <input type="checkbox" name="remember" />
          <span>Ingat sesi login di perangkat ini</span>
        </label>

        <button type="submit" class="btn login-btn">Masuk ke {{ $siteShort }} →</button>
      </form>

      <div class="notice notice-info mt-16">
        <div>
          <strong>Keamanan &amp; Privasi:</strong> Akses dibatasi sesuai peran akun (RBAC) dan dilindungi standar <strong>UU PDP No. 27/2022</strong>.
        </div>
      </div>
    </section>
  </main>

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
        toggle.textContent = show ? "Sembunyi" : "Lihat";
      };
    })();
  </script>
</body>
</html>
