/* ==========================================================================
   Multi-Language (i18n: ID / EN / AR RTL / JV) &
   Audio / Accessibility Screen-Reader Module (Web Speech API)
   Designed for users with visual impairments & special needs
   ========================================================================== */

(function () {
  "use strict";

  const LANG_KEY = "app_locale";
  const A11Y_KEY = "app_a11y";

  const SPEECH_LANGS = {
    id: "id-ID",
    en: "en-US",
    ar: "ar-SA",
    jv: "id-ID"
  };

  const LANG_LABELS = {
    id: "🇮🇩 Bahasa Indonesia",
    en: "🇬🇧 English",
    ar: "🇸🇦 العربية",
    jv: "🇮🇩 Basa Jawa"
  };

  const DICT = {
    id: {
      search_placeholder: "Cari cepat...",
      logout: "Keluar",
      info_service: "Info Layanan",
      scope_compliance: "Cakupan & Kepatuhan",
      scroll_top: "Ke Atas ↑",
      login_btn: "Masuk →",
      login_google: "Masuk dengan Gmail / Google",
      login_or: "atau masuk dengan username",
      username_label: "Username atau Email",
      username_ph: "Masukkan username atau email",
      password_label: "Password",
      password_ph: "Masukkan password",
      remember_me: "Ingat sesi login di perangkat ini",
      show_pw: "Lihat",
      hide_pw: "Sembunyi",
      privacy_note: "Akses dibatasi sesuai peran akun (RBAC) dan dilindungi standar UU PDP No. 27/2022.",
      audio_on: "Audio Aktif",
      audio_off: "Audio",
      a11y_title: "Aksesibilitas & Audio",
      a11y_subtitle: "Bantuan untuk pengguna kebutuhan khusus",
      a11y_read_page: "🔊 Baca Halaman Ini",
      a11y_stop: "⏹ Hentikan Audio",
      a11y_hover: "Baca otomatis saat sorot / Tab",
      a11y_rate: "Kecepatan Suara",
      a11y_contrast: "Kontras Tinggi",
      a11y_dyslexia: "Font Ramah Disleksia",
      a11y_motion: "Kurangi Animasi",
      a11y_fontsize: "Ukuran Teks",
      a11y_reset: "Reset Pengaturan",
      a11y_lang: "Bahasa Tampilan",
      skip_content: "Lewati ke konten utama",
      crud_title: "Pusat Kelola Data Admin (CRUD)",
      crud_add: "+ Tambah",
      crud_edit: "Edit",
      crud_delete: "Hapus",
      crud_save: "Simpan",
      crud_cancel: "Batal",
      crud_confirm_del: "Yakin ingin menghapus data ini dari database?",
      gmail_modal_title: "Masuk dengan Akun Gmail",
      gmail_modal_sub: "Masukkan alamat @gmail.com Anda untuk masuk langsung (Mode Lokal). Untuk OAuth Google resmi, isi GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET di .env.",
      gmail_email_label: "Alamat Gmail (@gmail.com)",
      gmail_name_label: "Nama Lengkap (Opsional)",
      gmail_submit: "Lanjutkan dengan Gmail →",
      tab_login: "Masuk",
      tab_register: "Daftar Akun Baru",
      no_account: "Belum punya akun?",
      register_now: "Daftar sekarang",
      have_account: "Sudah punya akun?",
      login_now: "Masuk di sini",
      reg_name_label: "Nama Lengkap",
      reg_username_label: "Username",
      reg_role_label: "Daftar Sebagai",
      reg_email_label: "Alamat Email",
      reg_org_label: "Organisasi / Instansi (Opsional)",
      reg_confirm_pw_label: "Ulangi Password",
      reg_submit_btn: "Buat Akun & Masuk →",
      // Sidebar & Quick nav phrase map
      phrases: {}
    },
    en: {
      search_placeholder: "Quick search...",
      logout: "Sign Out",
      info_service: "Service Info",
      scope_compliance: "Scope & Compliance",
      scroll_top: "Back to Top ↑",
      login_btn: "Sign In →",
      login_google: "Continue with Gmail / Google",
      login_or: "or sign in with username",
      username_label: "Username or Email",
      username_ph: "Enter username or email",
      password_label: "Password",
      password_ph: "Enter password",
      remember_me: "Keep me signed in on this device",
      show_pw: "Show",
      hide_pw: "Hide",
      privacy_note: "Access is restricted by role (RBAC) and protected under Indonesia PDP Law No. 27/2022.",
      audio_on: "Audio On",
      audio_off: "Audio",
      a11y_title: "Accessibility & Audio",
      a11y_subtitle: "Support for users with special needs",
      a11y_read_page: "🔊 Read This Page",
      a11y_stop: "⏹ Stop Audio",
      a11y_hover: "Auto-read on hover / Tab focus",
      a11y_rate: "Speech Speed",
      a11y_contrast: "High Contrast",
      a11y_dyslexia: "Dyslexia-Friendly Font",
      a11y_motion: "Reduce Motion",
      a11y_fontsize: "Text Size",
      a11y_reset: "Reset Settings",
      a11y_lang: "Display Language",
      skip_content: "Skip to main content",
      crud_title: "Admin CRUD Data Center",
      crud_add: "+ Add New",
      crud_edit: "Edit",
      crud_delete: "Delete",
      crud_save: "Save",
      crud_cancel: "Cancel",
      crud_confirm_del: "Are you sure you want to delete this record from the database?",
      gmail_modal_title: "Sign in with Gmail Account",
      gmail_modal_sub: "Enter your @gmail.com address to sign in immediately (Local Mode). For live Google OAuth, configure GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET in .env.",
      gmail_email_label: "Gmail Address (@gmail.com)",
      gmail_name_label: "Full Name (Optional)",
      gmail_submit: "Continue with Gmail →",
      tab_login: "Sign In",
      tab_register: "Create Account",
      no_account: "Don't have an account?",
      register_now: "Register now",
      have_account: "Already have an account?",
      login_now: "Sign in here",
      reg_name_label: "Full Name",
      reg_username_label: "Username",
      reg_role_label: "Register As",
      reg_email_label: "Email Address",
      reg_org_label: "Organization (Optional)",
      reg_confirm_pw_label: "Confirm Password",
      reg_submit_btn: "Create Account & Sign In →",
      phrases: {
        "Dasbor Pengelola": "Admin Dashboard",
        "Dasbor Staf": "Staff Dashboard",
        "Dasbor Respons": "Response Dashboard",
        "Beranda Belajar": "Learning Home",
        "Beranda": "Home",
        "Dasbor": "Dashboard",
        "Katalog Kursus": "Course Catalog",
        "Katalog Kursus Terbuka": "Open Course Catalog",
        "Kursus": "Courses",
        "Video & Game Quizizz": "Video & Quizizz Game",
        "🎮 Video & Game": "🎮 Video & Game",
        "🎮 Game": "🎮 Game",
        "Jalur Kapasitas Mitra": "Partner Capacity Pathways",
        "Jalur Mitra": "Partner Pathways",
        "Webinar & Acara": "Webinars & Events",
        "Webinar Mitra": "Partner Webinars",
        "Perpustakaan Sumber Daya": "Resource Library",
        "Perpustakaan Publik": "Public Library",
        "Pustaka Belajar": "Learning Library",
        "Sumber Daya": "Resources",
        "Pusat Gamifikasi": "Gamification Hub",
        "Gamifikasi": "Gamification",
        "Papan Peringkat": "Leaderboard",
        "Toko Reward": "Reward Shop",
        "Kompetensi & Kapasitas Org": "Competency & Org Capacity",
        "Kompetensi Organisasi": "Org Competency",
        "Sertifikasi Org & LSP": "Org Certification & LSP",
        "Pool Pakar, Lowongan & Mitra": "Expert Pool, Jobs & Grants",
        "Program Mitra & Hibah": "Partner Programs & Grants",
        "Jadwal & Milestone": "Schedule & Milestones",
        "RBAC & Log Audit": "RBAC & Audit Logs",
        "RBAC & Keamanan": "RBAC & Security",
        "Admin Konten & Peserta": "Admin CRUD & Users",
        "Admin Konten & Audit": "Admin CRUD & Audit",
        "Admin LMS": "Admin CRUD",
        "Belanja Kit & Barang": "Shop Kits & Supplies",
        "🛍️ Belanja": "🛍️ Shop",
        "🛍️ Market": "🛍️ Market",
        "Keranjang & Pesanan": "Cart & Orders",
        "Keranjang": "Cart",
        "Kirim GoSend/Lalamove": "GoSend/Lalamove Delivery",
        "Kirim GoSend / Lalamove": "GoSend / Lalamove Delivery",
        "🚚 Kirim": "🚚 Ship",
        "Pusat Supplier & Vendor": "Supplier & Vendor Center",
        "Pusat Toko Vendor": "Vendor Store Center",
        "🏪 Toko Vendor": "🏪 Vendor",
        "🏪 Vendor": "🏪 Vendor",
        "Informasi Darurat / SitRep": "Emergency Info / SitRep",
        "Info Darurat Publik": "Public Emergency Info",
        "SitRep Publik": "Public SitReps",
        "SitRep & Darurat": "SitReps & Emergency",
        "Papan Permintaan Mitra": "Partner Request Board",
        "Alat & Standar": "Tools & Standards",
        "Panduan & Standar": "Guides & Standards",
        "9 Unit Respons & 14 Hub": "9 Response Units & 14 Hubs",
        "Corong Respons (ER 26 Mgg)": "ER Funnel (26 Weeks)",
        "Simulator Investasi": "Investment Simulator",
        "Koordinasi Aktor & Klaster": "Actors & Cluster Forum",
        "Forum Klaster": "Cluster Forum",
        "Keterlibatan Komunitas": "Community Feedback",
        "Umpan Balik Komunitas": "Community Feedback",
        "Lapor / Umpan Balik": "Report / Feedback",
        "Persetujuan & Admin": "Admin CRUD & Approvals",
        "Masuk ke PRESTASI": "Sign in to PRESTASI",
        "Masuk ke HumHub": "Sign in to HumHub",
        "Masuk ke PRESTASI →": "Sign in to PRESTASI →",
        "Masuk ke HumHub →": "Sign in to HumHub →",
        "Lihat": "Show",
        "Sembunyi": "Hide"
      }
    },
    ar: {
      search_placeholder: "بحث سريع...",
      logout: "تسجيل الخروج",
      info_service: "معلومات الخدمة",
      scope_compliance: "النطاق والامتثال",
      scroll_top: "العودة للأعلى ↑",
      login_btn: "تسجيل الدخول →",
      login_google: "الدخول عبر حساب Gmail / Google",
      login_or: "أو الدخول باسم المستخدم",
      username_label: "اسم المستخدم أو البريد الإلكتروني",
      username_ph: "أدخل اسم المستخدم أو البريد الإلكتروني",
      password_label: "كلمة المرور",
      password_ph: "أدخل كلمة المرور",
      remember_me: "تذكر تسجيل الدخول على هذا الجهاز",
      show_pw: "إظهار",
      hide_pw: "إخفاء",
      privacy_note: "الدخول مقيّد حسب الصلاحيات (RBAC) ومحمي بموجب قانون حماية البيانات الشخصية.",
      audio_on: "الصوت مفعّل",
      audio_off: "صوت",
      a11y_title: "إمكانية الوصول والصوت",
      a11y_subtitle: "دعم ذوي الاحتياجات الخاصة",
      a11y_read_page: "🔊 اقرأ هذه الصفحة",
      a11y_stop: "⏹ إيقاف الصوت",
      a11y_hover: "قراءة تلقائية عند التمرير / التركيز",
      a11y_rate: "سرعة القراءة",
      a11y_contrast: "تباين عالٍ",
      a11y_dyslexia: "خط مريح للقراءة",
      a11y_motion: "تقليل الحركة",
      a11y_fontsize: "حجم الخط",
      a11y_reset: "إعادة ضبط",
      a11y_lang: "لغة الواجهة",
      skip_content: "الانتقال إلى المحتوى الرئيسي",
      crud_title: "مركز إدارة البيانات (CRUD)",
      crud_add: "+ إضافة",
      crud_edit: "تعديل",
      crud_delete: "حذف",
      crud_save: "حفظ",
      crud_cancel: "إلغاء",
      crud_confirm_del: "هل أنت متأكد من حذف هذا السجل من قاعدة البيانات؟",
      gmail_modal_title: "الدخول بحساب Gmail",
      gmail_modal_sub: "أدخل بريد @gmail.com للدخول مباشرة.",
      gmail_email_label: "عنوان Gmail (@gmail.com)",
      gmail_name_label: "الاسم الكامل (اختياري)",
      gmail_submit: "المتابعة عبر Gmail →",
      tab_login: "تسجيل الدخول",
      tab_register: "إنشاء حساب جديد",
      no_account: "ليس لديك حساب؟",
      register_now: "سجّل الآن",
      have_account: "لديك حساب بالفعل؟",
      login_now: "سجّل الدخول هنا",
      reg_name_label: "الاسم الكامل",
      reg_username_label: "اسم المستخدم",
      reg_role_label: "التسجيل كـ",
      reg_email_label: "البريد الإلكتروني",
      reg_org_label: "المؤسسة (اختياري)",
      reg_confirm_pw_label: "تأكيد كلمة المرور",
      reg_submit_btn: "إنشاء الحساب والدخول →",
      phrases: {
        "Dasbor Pengelola": "لوحة الإدارة",
        "Dasbor Staf": "لوحة الموظفين",
        "Dasbor Respons": "لوحة الاستجابة",
        "Beranda Belajar": "رئيسية التعلم",
        "Dasbor": "لوحة التحكم",
        "Katalog Kursus": "دليل الدورات",
        "Katalog Kursus Terbuka": "الدورات المفتوحة",
        "Kursus": "الدورات",
        "Video & Game Quizizz": "فيديو ولعبة Quizizz",
        "🎮 Video & Game": "🎮 فيديو ولعبة",
        "Webinar & Acara": "الندوات والفعاليات",
        "Perpustakaan Sumber Daya": "مكتبة الموارد",
        "Pusat Gamifikasi": "مركز الألعاب التعليمية",
        "Gamifikasi": "التلعيب",
        "Papan Peringkat": "لوحة المتصدرين",
        "Toko Reward": "متجر المكافآت",
        "Admin Konten & Peserta": "إدارة المحتوى والمستخدمين",
        "Persetujuan & Admin": "الإدارة والموافقات",
        "Belanja Kit & Barang": "تسوق الحقائب والمعدات",
        "🛍️ Belanja": "🛍️ تسوق",
        "Keranjang & Pesanan": "السلة والطلبات",
        "Keranjang": "السلة",
        "Kirim GoSend/Lalamove": "التوصيل السريع",
        "Kirim GoSend / Lalamove": "التوصيل السريع",
        "🚚 Kirim": "🚚 توصيل",
        "Pusat Supplier & Vendor": "مركز الموردين والبائعين",
        "Informasi Darurat / SitRep": "معلومات الطوارئ",
        "Alat & Standar": "الأدوات والمعايير",
        "RBAC & Log Audit": "الصلاحيات وسجل التدقيق",
        "Jadwal & Milestone": "الجدول الزمني",
        "Masuk ke PRESTASI": "الدخول إلى PRESTASI",
        "Masuk ke HumHub": "الدخول إلى HumHub",
        "Masuk ke PRESTASI →": "الدخول إلى PRESTASI →",
        "Masuk ke HumHub →": "الدخول إلى HumHub →"
      }
    },
    jv: {
      search_placeholder: "Golek cepet...",
      logout: "Metu",
      info_service: "Info Layanan",
      scope_compliance: "Cakupan & Kepatuhan",
      scroll_top: "Munggah ↑",
      login_btn: "Mlebu →",
      login_google: "Mlebu nganggo Gmail / Google",
      login_or: "utawa mlebu nganggo username",
      username_label: "Username utawa Email",
      username_ph: "Lebokna username utawa email",
      password_label: "Password",
      password_ph: "Lebokna password",
      remember_me: "Elingi sesi login ing piranti iki",
      show_pw: "Delok",
      hide_pw: "Umpetna",
      privacy_note: "Akses diwatesi miturut peran (RBAC) lan dijaga UU PDP No. 27/2022.",
      audio_on: "Swara Aktif",
      audio_off: "Swara",
      a11y_title: "Aksesibilitas & Swara",
      a11y_subtitle: "Pambantu kanggo kanca disabilitas",
      a11y_read_page: "🔊 Waca Kaca Iki",
      a11y_stop: "⏹ Mandhegake Swara",
      a11y_hover: "Waca otomatis nalika disorot / Tab",
      a11y_rate: "Kacepetan Swara",
      a11y_contrast: "Kontras Dhuwur",
      a11y_dyslexia: "Huruf Gampang Diwaca",
      a11y_motion: "Kurangi Animasi",
      a11y_fontsize: "Ukuran Tulisan",
      a11y_reset: "Reset Setelan",
      a11y_lang: "Basa Tampilan",
      skip_content: "Langsung menyang isi utama",
      crud_title: "Pusat Kelola Data Admin (CRUD)",
      crud_add: "+ Tambah",
      crud_edit: "Owahi",
      crud_delete: "Busek",
      crud_save: "Simpen",
      crud_cancel: "Batal",
      crud_confirm_del: "Yakin arep mbusek data iki saka database?",
      gmail_modal_title: "Mlebu nganggo Akun Gmail",
      gmail_modal_sub: "Lebokna alamat @gmail.com kanggo mlebu langsung.",
      gmail_email_label: "Alamat Gmail (@gmail.com)",
      gmail_name_label: "Jeneng Lengkap (Opsional)",
      gmail_submit: "Terusake nganggo Gmail →",
      tab_login: "Mlebu",
      tab_register: "Daftar Akun Anyar",
      no_account: "Durung duwe akun?",
      register_now: "Daftar saiki",
      have_account: "Wis duwe akun?",
      login_now: "Mlebu ing kene",
      reg_name_label: "Jeneng Lengkap",
      reg_username_label: "Username",
      reg_role_label: "Daftar Minangka",
      reg_email_label: "Alamat Email",
      reg_org_label: "Organisasi (Opsional)",
      reg_confirm_pw_label: "Baleni Password",
      reg_submit_btn: "Gawe Akun & Mlebu →",
      phrases: {
        "Dasbor Pengelola": "Dasbor Admin",
        "Dasbor Staf": "Dasbor Staf",
        "Dasbor Respons": "Dasbor Respons",
        "Beranda Belajar": "Omah Sinau",
        "Katalog Kursus": "Daftar Kursus",
        "Katalog Kursus Terbuka": "Kursus Umum",
        "Video & Game Quizizz": "Video & Dolanan Quizizz",
        "Webinar & Acara": "Webinar & Acara",
        "Perpustakaan Sumber Daya": "Pustaka Sumber Daya",
        "Pusat Gamifikasi": "Pusat Gamifikasi",
        "Papan Peringkat": "Papan Peringkat",
        "Toko Reward": "Toko Hadiah",
        "Admin Konten & Peserta": "Kelola Konten & Pengguna",
        "Persetujuan & Admin": "Kelola & Persetujuan",
        "Belanja Kit & Barang": "Tuku Kit & Barang",
        "Keranjang & Pesanan": "Kranjang & Pesenan",
        "Keranjang": "Kranjang",
        "Kirim GoSend/Lalamove": "Kirim GoSend/Lalamove",
        "Pusat Supplier & Vendor": "Pusat Supplier & Vendor",
        "Informasi Darurat / SitRep": "Info Darurat / SitRep",
        "Alat & Standar": "Piranti & Standar",
        "Jadwal & Milestone": "Jadwal & Target",
        "RBAC & Log Audit": "RBAC & Cathetan Audit",
        "Masuk ke PRESTASI": "Mlebu ing PRESTASI",
        "Masuk ke HumHub": "Mlebu ing HumHub",
        "Masuk ke PRESTASI →": "Mlebu ing PRESTASI →",
        "Masuk ke HumHub →": "Mlebu ing HumHub →"
      }
    }
  };

  function getStoredLocale() {
    try {
      const l = localStorage.getItem(LANG_KEY);
      if (l && DICT[l]) return l;
    } catch {}
    const htmlLang = document.documentElement.getAttribute("lang");
    return htmlLang && DICT[htmlLang] ? htmlLang : "id";
  }

  function loadA11y() {
    const def = { audio: false, hoverRead: true, rate: 1.0, contrast: false, dyslexia: false, reduceMotion: false, fontScale: 100 };
    try {
      return Object.assign(def, JSON.parse(localStorage.getItem(A11Y_KEY) || "{}"));
    } catch {
      return def;
    }
  }

  let locale = getStoredLocale();
  let a11y = loadA11y();
  let lastSpoken = "";
  let speakTimer = null;

  function saveA11y() {
    try { localStorage.setItem(A11Y_KEY, JSON.stringify(a11y)); } catch {}
  }

  function t(key) {
    return DICT[locale]?.[key] || DICT.id[key] || key;
  }

  function tPhrase(text) {
    const trimmed = String(text || "").trim();
    return DICT[locale]?.phrases?.[trimmed] || trimmed;
  }

  function applyLocale(nextLocale, syncServer = true) {
    if (!DICT[nextLocale]) nextLocale = "id";
    locale = nextLocale;
    try { localStorage.setItem(LANG_KEY, locale); } catch {}

    document.documentElement.setAttribute("lang", locale);
    document.documentElement.setAttribute("dir", locale === "ar" ? "rtl" : "ltr");

    document.querySelectorAll("[data-i18n]").forEach((el) => {
      const k = el.dataset.i18n;
      el.textContent = t(k);
    });
    document.querySelectorAll("[data-i18n-ph]").forEach((el) => {
      el.setAttribute("placeholder", t(el.dataset.i18nPh));
    });
    document.querySelectorAll(".lang-select-control").forEach((sel) => {
      if (sel.value !== locale) sel.value = locale;
    });

    // Translate sidebar & topbar nav phrases automatically
    if (locale !== "id") {
      document.querySelectorAll(".nav-item span:not(.nav-count), .quick-tab, .login-title, .login-btn, .mb-item span").forEach((el) => {
        if (!el.dataset.origId) el.dataset.origId = el.textContent.trim();
        el.textContent = tPhrase(el.dataset.origId);
      });
    } else {
      document.querySelectorAll("[data-orig-id]").forEach((el) => {
        el.textContent = el.dataset.origId;
      });
    }

    if (syncServer) {
      fetch(`/lang/${locale}`, { headers: { Accept: "application/json" }, credentials: "same-origin" }).catch(() => {});
    }

    const audioBtnLabel = document.getElementById("audioBtnLabel");
    if (audioBtnLabel) audioBtnLabel.textContent = a11y.audio ? t("audio_on") : t("audio_off");
  }

  function applyA11y() {
    const html = document.documentElement;
    html.classList.toggle("a11y-contrast", Boolean(a11y.contrast));
    html.classList.toggle("a11y-dyslexia", Boolean(a11y.dyslexia));
    html.classList.toggle("a11y-reduce-motion", Boolean(a11y.reduceMotion));
    html.style.fontSize = a11y.fontScale === 100 ? "" : `${a11y.fontScale}%`;

    const audioBtn = document.getElementById("audioToggleBtn");
    const audioBtnLabel = document.getElementById("audioBtnLabel");
    if (audioBtn) {
      audioBtn.classList.toggle("active", Boolean(a11y.audio));
      audioBtn.setAttribute("aria-pressed", a11y.audio ? "true" : "false");
    }
    if (audioBtnLabel) audioBtnLabel.textContent = a11y.audio ? t("audio_on") : t("audio_off");

    const panel = document.getElementById("a11yPanel");
    if (panel) {
      const hr = panel.querySelector("#a11yHoverChk");
      const hc = panel.querySelector("#a11yContrastChk");
      const dy = panel.querySelector("#a11yDyslexiaChk");
      const rm = panel.querySelector("#a11yMotionChk");
      const rt = panel.querySelector("#a11yRateInput");
      const rv = panel.querySelector("#a11yRateVal");
      if (hr) hr.checked = Boolean(a11y.hoverRead);
      if (hc) hc.checked = Boolean(a11y.contrast);
      if (dy) dy.checked = Boolean(a11y.dyslexia);
      if (rm) rm.checked = Boolean(a11y.reduceMotion);
      if (rt) rt.value = String(a11y.rate);
      if (rv) rv.textContent = `${Number(a11y.rate).toFixed(2).replace(/\.00$/, "")}×`;
      panel.querySelectorAll("[data-a11y-font]").forEach((b) => {
        b.classList.toggle("active", Number(b.dataset.a11yFont) === Number(a11y.fontScale));
      });
    }
  }

  /* ==================== TEXT TO SPEECH (WEB SPEECH API) ==================== */
  function stopSpeak() {
    try {
      if ("speechSynthesis" in window) window.speechSynthesis.cancel();
    } catch {}
    lastSpoken = "";
  }

  function speak(text, force = false) {
    if (!force && !a11y.audio) return;
    const clean = String(text || "").replace(/\s+/g, " ").trim();
    if (!clean) return;

    const live = document.getElementById("a11yLiveRegion");
    if (live) live.textContent = clean.slice(0, 260);

    if (!("speechSynthesis" in window)) {
      return;
    }
    try {
      window.speechSynthesis.cancel();
      const u = new SpeechSynthesisUtterance(clean.slice(0, 1200));
      u.lang = SPEECH_LANGS[locale] || "id-ID";
      u.rate = Number(a11y.rate || 1.0);
      u.pitch = 1.0;

      // Pick matching voice if installed
      const voices = window.speechSynthesis.getVoices() || [];
      const exact = voices.find((v) => v.lang && v.lang.toLowerCase().startsWith(locale === "jv" ? "id" : locale));
      if (exact) u.voice = exact;

      window.speechSynthesis.speak(u);
    } catch {}
  }

  function readCurrentPage() {
    const main = document.getElementById("viewContainer") || document.querySelector("main");
    if (!main) return;
    const text = main.innerText || main.textContent || "";
    const trimmed = text.replace(/\s+/g, " ").trim().slice(0, 1100);
    speak(trimmed || document.title, true);
  }

  function labelForEl(el) {
    if (!el) return "";
    return (
      el.getAttribute("aria-label") ||
      el.getAttribute("title") ||
      (el.tagName === "INPUT" || el.tagName === "TEXTAREA" || el.tagName === "SELECT"
        ? el.getAttribute("placeholder") || el.closest(".form-field")?.querySelector("label")?.textContent || el.value
        : el.innerText) ||
      ""
    ).replace(/\s+/g, " ").trim().slice(0, 140);
  }

  function bindHoverAndFocusSpeech() {
    const triggerSpeak = (target) => {
      if (!a11y.audio || !a11y.hoverRead) return;
      const el = target.closest("button, a, [role='button'], h1, h2, h3, .nav-item, .quick-tab, .qz-opt-card, .sa-prod-card, input, select, textarea, .notice");
      if (!el) return;
      const txt = labelForEl(el);
      if (!txt || txt === lastSpoken) return;
      clearTimeout(speakTimer);
      speakTimer = setTimeout(() => {
        lastSpoken = txt;
        speak(txt, true);
      }, 220);
    };

    document.addEventListener("focusin", (e) => triggerSpeak(e.target));
    document.addEventListener("pointerenter", (e) => {
      if (e.target && e.target.closest) triggerSpeak(e.target);
    }, true);
  }

  /* ==================== INJECT FLOATING ACCESSIBILITY WIDGET ==================== */
  function buildA11yWidget() {
    if (document.getElementById("a11yFab")) return;

    const live = document.createElement("div");
    live.id = "a11yLiveRegion";
    live.className = "sr-only";
    live.setAttribute("aria-live", "polite");
    document.body.appendChild(live);

    const wrap = document.createElement("div");
    wrap.className = "a11y-widget-wrap";
    wrap.innerHTML = `
      <div class="a11y-panel" id="a11yPanel" role="dialog" aria-label="${t("a11y_title")}" hidden>
        <div class="a11y-panel-head">
          <div>
            <strong>♿ <span data-i18n="a11y_title">${t("a11y_title")}</span></strong>
            <small data-i18n="a11y_subtitle">${t("a11y_subtitle")}</small>
          </div>
          <button type="button" class="icon-btn" id="a11yCloseBtn" aria-label="Tutup">&times;</button>
        </div>

        <div class="a11y-panel-body">
          <div class="a11y-row" style="gap:6px;">
            <button type="button" class="btn btn-sm btn-primary" style="flex:1;" id="a11yReadPageBtn" data-i18n="a11y_read_page">${t("a11y_read_page")}</button>
            <button type="button" class="btn btn-sm" id="a11yStopBtn" data-i18n="a11y_stop">${t("a11y_stop")}</button>
          </div>

          <label class="a11y-check">
            <input type="checkbox" id="a11yHoverChk" />
            <span data-i18n="a11y_hover">${t("a11y_hover")}</span>
          </label>

          <div class="a11y-slider">
            <div class="flex-between"><span data-i18n="a11y_rate">${t("a11y_rate")}</span><strong id="a11yRateVal">1×</strong></div>
            <input type="range" id="a11yRateInput" min="0.75" max="1.5" step="0.05" value="1" />
          </div>

          <div class="a11y-section">
            <span data-i18n="a11y_fontsize">${t("a11y_fontsize")}</span>
            <div class="a11y-font-btns">
              <button type="button" class="btn btn-sm" data-a11y-font="100">A</button>
              <button type="button" class="btn btn-sm" data-a11y-font="112">A+</button>
              <button type="button" class="btn btn-sm" data-a11y-font="125">A++</button>
            </div>
          </div>

          <label class="a11y-check"><input type="checkbox" id="a11yContrastChk" /><span data-i18n="a11y_contrast">${t("a11y_contrast")}</span></label>
          <label class="a11y-check"><input type="checkbox" id="a11yDyslexiaChk" /><span data-i18n="a11y_dyslexia">${t("a11y_dyslexia")}</span></label>
          <label class="a11y-check"><input type="checkbox" id="a11yMotionChk" /><span data-i18n="a11y_motion">${t("a11y_motion")}</span></label>

          <div class="form-field" style="margin-top:4px;">
            <label data-i18n="a11y_lang">${t("a11y_lang")}</label>
            <select class="select lang-select-control" style="height:34px;">
              ${Object.entries(LANG_LABELS).map(([k, lbl]) => `<option value="${k}" ${k === locale ? "selected" : ""}>${lbl}</option>`).join("")}
            </select>
          </div>

          <button type="button" class="btn btn-sm btn-ghost" id="a11yResetBtn" style="width:100%;" data-i18n="a11y_reset">${t("a11y_reset")}</button>
        </div>
      </div>
      <button type="button" class="a11y-fab" id="a11yFab" aria-label="Buka panel aksesibilitas dan pembaca audio" title="Aksesibilitas & Audio (Kebutuhan Khusus)">
        ♿
      </button>
    `;
    document.body.appendChild(wrap);

    const panel = document.getElementById("a11yPanel");
    document.getElementById("a11yFab").onclick = () => {
      panel.hidden = !panel.hidden;
      if (!panel.hidden && a11y.audio) speak(t("a11y_title"), true);
    };
    document.getElementById("a11yCloseBtn").onclick = () => { panel.hidden = true; };
    document.getElementById("a11yReadPageBtn").onclick = () => readCurrentPage();
    document.getElementById("a11yStopBtn").onclick = () => stopSpeak();
    document.getElementById("a11yHoverChk").onchange = (e) => { a11y.hoverRead = e.target.checked; saveA11y(); };
    document.getElementById("a11yContrastChk").onchange = (e) => { a11y.contrast = e.target.checked; saveA11y(); applyA11y(); };
    document.getElementById("a11yDyslexiaChk").onchange = (e) => { a11y.dyslexia = e.target.checked; saveA11y(); applyA11y(); };
    document.getElementById("a11yMotionChk").onchange = (e) => { a11y.reduceMotion = e.target.checked; saveA11y(); applyA11y(); };
    document.getElementById("a11yRateInput").oninput = (e) => { a11y.rate = Number(e.target.value); saveA11y(); applyA11y(); };
    panel.querySelectorAll("[data-a11y-font]").forEach((btn) => {
      btn.onclick = () => { a11y.fontScale = Number(btn.dataset.a11yFont); saveA11y(); applyA11y(); };
    });
    document.getElementById("a11yResetBtn").onclick = () => {
      stopSpeak();
      a11y = { audio: false, hoverRead: true, rate: 1.0, contrast: false, dyslexia: false, reduceMotion: false, fontScale: 100 };
      saveA11y();
      applyA11y();
    };
  }

  function init() {
    buildA11yWidget();
    applyA11y();
    applyLocale(locale, false);
    bindHoverAndFocusSpeech();

    // Topbar / Login audio toggle
    document.addEventListener("click", (e) => {
      if (e.target.closest("#audioToggleBtn")) {
        a11y.audio = !a11y.audio;
        saveA11y();
        applyA11y();
        if (a11y.audio) {
          speak(locale === "en" ? "Audio screen reader enabled. Hover or press Tab to hear items." : locale === "ar" ? "تم تفعيل القارئ الصوتي." : locale === "jv" ? "Pambaca swara wis aktif." : "Pembaca audio aktif. Arahkan kursor atau tekan Tab untuk mendengar isi halaman.", true);
        } else {
          stopSpeak();
        }
      }
    });

    // Global language selector
    document.addEventListener("change", (e) => {
      if (e.target.classList.contains("lang-select-control")) {
        applyLocale(e.target.value, true);
        if (window.SPARK_CORE?.render) {
          try { window.SPARK_CORE.render(); } catch {}
          setTimeout(() => applyLocale(locale, false), 50);
        }
        if (a11y.audio) {
          speak(LANG_LABELS[locale] || locale, true);
        }
      }
    });

    // Re-apply phrase translations after SPA renders
    if (window.MutationObserver) {
      const target = document.getElementById("sidebarNav");
      if (target) {
        new MutationObserver(() => {
          if (locale !== "id") applyLocale(locale, false);
        }).observe(target, { childList: true });
      }
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }

  window.APP_I18N = {
    t,
    tPhrase,
    getLocale: () => locale,
    setLocale: applyLocale,
    speak,
    stopSpeak,
    readCurrentPage,
    isAudioOn: () => Boolean(a11y.audio)
  };
})();
