@php
  $isPrestasi = ($site ?? 'prestasi') === 'prestasi';
  $userRole = Auth::user()->role ?? 'learner';
  $roleModeLabel = match ($userRole) {
      'admin' => 'Mode Super Admin',
      'prestasi_admin' => 'Mode Admin LMS',
      'humhub_admin' => 'Mode Komando HumHub',
      'key_user' => 'Mode Staf Operasional',
      'partner' => 'Mode Mitra & Vendor',
      'public' => 'Mode Umum / Publik',
      default => 'Mode Peserta Belajar',
  };
  $isPrivileged = in_array($userRole, ['admin', 'prestasi_admin', 'humhub_admin', 'key_user'], true);
  $curLocale = session('locale', request()->cookie('app_locale', Auth::user()->preferred_lang ?? 'id'));
  if (! in_array($curLocale, ['id', 'en', 'ar', 'jv'], true)) { $curLocale = 'id'; }
  $siteTitle = $isPrestasi ? 'PRESTASI — Sistem Manajemen Pembelajaran' : 'HumHub — Humanitarian Hub';
  $siteShort = $isPrestasi ? 'PRESTASI' : 'HumHub';
  $siteSub = match ($userRole) {
      'public' => $isPrestasi ? 'Katalog Pembelajaran Terbuka' : 'Belanja Kit & Pengiriman Publik',
      'learner' => $isPrestasi ? 'Portal Belajar Peserta' : 'Portal Relawan & Pembelajar',
      'partner' => $isPrestasi ? 'Portal Akreditasi & Mitra' : 'Portal Supplier & Vendor',
      default => $isPrestasi ? 'Learning Management System • SCIDN' : 'Humanitarian Hub • SCIDN',
  };
  $siteBadge = $isPrestasi ? 'LMS v5 + GAMIFIKASI' : 'SUPER-APP • LOGISTIK & MARKET';
  $themeColor = $isPrestasi ? '#0F5FA6' : '#0D7A66';
@endphp
<!DOCTYPE html>
<html lang="{{ $curLocale }}" dir="{{ $curLocale === 'ar' ? 'rtl' : 'ltr' }}" data-theme="light" data-site="{{ $site }}" data-role="{{ $userRole }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="{{ $themeColor }}" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='{{ urlencode($themeColor) }}'/><text x='16' y='22' font-size='18' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>{{ $isPrestasi ? 'P' : 'H' }}</text></svg>" />
  <title>{{ $siteTitle }} | Save the Children Indonesia</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/spark.css') }}" />
</head>
<body class="site-{{ $site }} role-{{ $userRole }}">
  <a href="#mainContent" class="skip-link" data-i18n="skip_content">Lewati ke konten utama</a>
  <div class="accent-bar site-accent-{{ $site }} role-accent-{{ $userRole }}" aria-hidden="true"></div>

  <!-- Standalone Top Header -->
  <header class="topbar" role="banner">
    <div class="topbar-left">
      <button class="icon-btn mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka menu navigasi" title="Menu">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <a href="#dashboard" class="brand" id="brandLink" aria-label="{{ $siteShort }} Beranda">
        <span class="brand-mark" aria-hidden="true">
          @if ($isPrestasi)
            <svg viewBox="0 0 32 32" width="32" height="32" fill="none">
              <defs>
                <linearGradient id="siteGrad" x1="0" y1="0" x2="32" y2="32">
                  <stop offset="0%" stop-color="#1E88E5"/>
                  <stop offset="100%" stop-color="#0A477E"/>
                </linearGradient>
              </defs>
              <rect width="32" height="32" rx="9" fill="url(#siteGrad)"/>
              <path d="M16 7 6 12l10 5 10-5-10-5z" fill="#fff"/>
              <path d="M9.5 14.2V19c0 1.6 2.9 3.2 6.5 3.2s6.5-1.6 6.5-3.2v-4.8L16 17.5l-6.5-3.3z" fill="rgba(255,255,255,0.88)"/>
              <circle cx="24.5" cy="9" r="2.2" fill="#FFD166"/>
            </svg>
          @else
            <svg viewBox="0 0 32 32" width="32" height="32" fill="none">
              <defs>
                <linearGradient id="siteGrad" x1="0" y1="0" x2="32" y2="32">
                  <stop offset="0%" stop-color="#14B8A6"/>
                  <stop offset="100%" stop-color="#065F46"/>
                </linearGradient>
              </defs>
              <rect width="32" height="32" rx="9" fill="url(#siteGrad)"/>
              <circle cx="16" cy="16" r="8.5" stroke="#fff" stroke-width="1.9"/>
              <path d="M16 7.5a11 11 0 0 1 0 17M16 7.5a11 11 0 0 0 0 17M8 16h16" stroke="#fff" stroke-width="1.6"/>
              <circle cx="24.5" cy="8.5" r="2.2" fill="#F87171"/>
            </svg>
          @endif
        </span>
        <span class="brand-text">
          <span class="brand-title">{{ $siteShort }} <span class="brand-ver site-ver-{{ $site }}">{{ $siteBadge }}</span></span>
          <span class="brand-sub">{{ $siteSub }}</span>
        </span>
      </a>
    </div>

    <div class="topbar-center-quick" id="topbarQuickNav"></div>

    <div class="topbar-right">
      @if ($isPrestasi && $userRole !== 'public')
        <button class="header-gami-pill" id="headerGamiPill" data-jump="gamification" title="Buka Pusat Gamifikasi" hidden>
          <span class="gami-lvl-badge" id="hdrGamiLvl">Lv.1</span>
          <span class="gami-mini-stat">⚡ <strong id="hdrGamiXp">0</strong></span>
          <span class="gami-mini-stat">🔥 <strong id="hdrGamiStreak">0</strong></span>
          <span class="gami-mini-stat">🪙 <strong id="hdrGamiCoins">0</strong></span>
        </button>
      @elseif (!$isPrestasi)
        <button class="header-cart-pill" id="headerCartPill" data-jump="cart_orders" title="Keranjang Belanja & Pesanan">
          <span>🛒</span>
          <span class="cart-label">Keranjang</span>
          <span class="cart-badge" id="hdrCartCount">0</span>
        </button>
      @endif

      <select class="select lang-select-control" aria-label="Pilih Bahasa" title="Bahasa / Language" style="height:34px;font-size:12px;padding:0 6px;">
        <option value="id" {{ $curLocale === 'id' ? 'selected' : '' }}>🇮🇩 ID</option>
        <option value="en" {{ $curLocale === 'en' ? 'selected' : '' }}>🇬🇧 EN</option>
        <option value="ar" {{ $curLocale === 'ar' ? 'selected' : '' }}>🇸🇦 AR</option>
        <option value="jv" {{ $curLocale === 'jv' ? 'selected' : '' }}>🇮🇩 JV</option>
      </select>

      <button type="button" class="audio-toggle-btn" id="audioToggleBtn" aria-pressed="false" title="Mode Audio / Pembaca Layar (Kebutuhan Khusus)">
        <span>🔊</span>
        <span id="audioBtnLabel" data-i18n="audio_off">Audio</span>
      </button>

      <div class="search-trigger" id="globalSearchBtn" role="button" tabindex="0" aria-label="Pencarian cepat">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <span class="search-label">Cari cepat...</span>
        <kbd>Ctrl+K</kbd>
      </div>

      <button class="icon-btn" id="copyLinkBtn" aria-label="Salin tautan halaman" title="Salin tautan halaman ini">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
      </button>

      <button class="icon-btn" id="themeToggleBtn" aria-label="Ubah tema terang/gelap" title="Mode Terang / Gelap">
        <svg id="themeIconSun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
        <svg id="themeIconMoon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" hidden><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
      </button>

      <div class="notif-wrap">
        <button class="icon-btn" id="notifBtn" aria-label="Notifikasi" title="Notifikasi">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span class="notif-badge" id="notifBadge" hidden>0</span>
        </button>
        <div class="popover" id="notifPopover" hidden>
          <div class="popover-head">
            <strong>Notifikasi {{ $siteShort }}</strong>
            <button class="link-btn" id="markReadBtn">Tandai dibaca</button>
          </div>
          <div class="popover-body" id="notifList"></div>
        </div>
      </div>

      <div class="user-chip" id="userChip" title="Akun login aktif">
        <span class="avatar avatar-{{ $site }}" id="userAvatar">{{ Auth::user()->initials ?? ($isPrestasi ? 'PR' : 'HH') }}</span>
        <span class="user-meta">
          <strong id="userName">{{ Auth::user()->name }}</strong>
          <small id="userRoleLabel">{{ Auth::user()->roleLabel() }}</small>
        </span>
      </div>

      <form method="POST" action="{{ route('logout') }}" style="margin:0;">
        @csrf
        <button type="submit" class="btn btn-sm" title="Keluar / Ganti Akun" data-i18n="logout">Keluar</button>
      </form>
    </div>
  </header>

  <!-- Main Workspace Shell -->
  <div class="app-shell">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <aside class="sidebar" id="sidebar" data-hub="{{ $site }}" aria-label="Navigasi modul">
      <div class="sidebar-head" id="sidebarHead"></div>
      <nav class="sidebar-nav" id="sidebarNav"></nav>
      <div class="sidebar-footer" id="sidebarFooter"></div>
    </aside>

    <main class="main-content" id="mainContent" tabindex="-1">
      <div class="compliance-banner role-banner-{{ $userRole }}">
        <div class="compliance-items">
          <span class="role-mode-chip role-chip-{{ $userRole }}">{{ $roleModeLabel }}</span>
          <span class="compliance-text" id="backendMetaText">Menghubungkan ke <strong>spark_db</strong>...</span>
        </div>
        <div class="flex-wrap">
          <button class="link-btn" id="showScopeModalBtn">{{ $isPrivileged ? 'Cakupan & Kepatuhan' : 'Info Layanan' }}</button>
        </div>
      </div>

      <div id="viewContainer" class="view-container">
        <div class="card" style="text-align:center;padding:48px 20px;">
          <h3>Memuat {{ $siteShort }} dari MySQL...</h3>
          <p style="color:var(--muted);margin-top:6px;">Menyiapkan ruang kerja {{ $siteTitle }}.</p>
        </div>
      </div>

      <footer class="app-footer">
        <div>
          <strong>{{ $siteShort }}</strong> • Save the Children Indonesia
          <span class="footer-sep">•</span>
          Laravel + MySQL (<code>spark_db</code>) • Standar UU PDP No. 27/2022
        </div>
        <div class="flex-wrap">
          @if ($isPrivileged)
            <button class="link-btn" data-jump="roadmap">Jadwal</button>
            <button class="link-btn" data-jump="governance">RBAC &amp; Audit</button>
          @endif
          <button class="link-btn" id="footerTopBtn">Ke Atas ↑</button>
        </div>
      </footer>
    </main>
  </div>

  <!-- Mobile Bottom Navigation (Dedicated per site) -->
  <nav class="mobile-bottom-nav" aria-label="Navigasi cepat seluler" style="grid-template-columns:repeat(4,1fr);">
  @if ($isPrestasi)
    <div id="mobileBottomInner" style="display:contents;">
      <button class="mb-item active" data-jump="{{ $userRole === 'public' ? 'courses' : ($userRole === 'partner' ? 'pathways' : 'dashboard') }}">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
        <span>{{ $userRole === 'public' ? 'Kursus' : ($userRole === 'partner' ? 'Jalur' : 'Beranda') }}</span>
      </button>
      <button class="mb-item" data-jump="{{ $userRole === 'public' ? 'webinars' : 'courses' }}">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12.5V17c0 1.4 2.7 3 6 3s6-1.6 6-3v-4.5"/></svg>
        <span>{{ $userRole === 'public' ? 'Webinar' : 'Kursus' }}</span>
      </button>
      <button class="mb-item" data-jump="{{ $userRole === 'public' ? 'resources' : 'gamification' }}">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
        <span>{{ $userRole === 'public' ? 'Pustaka' : 'Gamifikasi' }}</span>
      </button>
    </div>
  @else
    <button class="mb-item active" data-jump="{{ $userRole === 'partner' ? 'vendor_portal' : ($isPrivileged ? 'dashboard' : 'market_home') }}">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
      <span>{{ $userRole === 'partner' ? 'Toko' : 'Belanja' }}</span>
    </button>
    <button class="mb-item" data-jump="logistics">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
      <span>Kirim</span>
    </button>
    <button class="mb-item" data-jump="{{ $userRole === 'public' || $userRole === 'learner' ? 'cart_orders' : 'vendor_portal' }}">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      <span>{{ $userRole === 'public' || $userRole === 'learner' ? 'Keranjang' : 'Vendor' }}</span>
    </button>
  @endif
    <button class="mb-item" id="mobileSearchBtn">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <span>Cari</span>
    </button>
  </nav>

  <button class="scroll-top-btn" id="scrollTopBtn" aria-label="Kembali ke atas" hidden>
    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
  </button>

  <!-- Global Search Modal -->
  <div class="modal-overlay" id="searchModal" hidden>
    <div class="modal modal-md" role="dialog" aria-modal="true" aria-label="Pencarian {{ $siteShort }}">
      <div class="search-modal-input-wrap">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="text" id="globalSearchInput" placeholder="{{ $isPrestasi ? 'Cari kursus, lencana, misi, sumber daya...' : 'Cari SitRep, pasar sumber daya, alat standar, klaster...' }}" autocomplete="off" />
        <button class="icon-btn" data-close-modal="searchModal" aria-label="Tutup">&times;</button>
      </div>
      <div class="search-results" id="globalSearchResults"></div>
    </div>
  </div>

  <!-- Generic Interactive Modal -->
  <div class="modal-overlay" id="appModal" hidden>
    <div class="modal" id="appModalBox" role="dialog" aria-modal="true" aria-labelledby="appModalTitle">
      <div class="modal-header">
        <div>
          <h3 id="appModalTitle">Judul</h3>
          <p id="appModalSubtitle" class="modal-subtitle"></p>
        </div>
        <button class="icon-btn" data-close-modal="appModal" aria-label="Tutup">&times;</button>
      </div>
      <div class="modal-body" id="appModalBody"></div>
      <div class="modal-footer" id="appModalFooter"></div>
    </div>
  </div>

  <div class="toast-stack" id="toastStack" aria-live="polite"></div>

  <script>window.APP_SITE = @json($site);</script>
  <script src="{{ asset('js/i18n-a11y.js') }}"></script>
  <script src="{{ asset('js/spark-expansion.js') }}"></script>
  @if ($isPrestasi)
    <script src="{{ asset('js/prestasi-game.js') }}"></script>
  @else
    <script src="{{ asset('js/humhub-superapp.js') }}"></script>
  @endif
  <script src="{{ asset('js/admin-crud.js') }}"></script>
  <script src="{{ asset('js/spark-app.js') }}"></script>
  <script src="{{ asset('js/ai-chatbot.js') }}"></script>
</body>
</html>
