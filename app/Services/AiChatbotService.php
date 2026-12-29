<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AiChatbotService
{
    public function __construct(private DatabaseOrganizerService $dbOrganizer)
    {
    }

    public function defaultSuggestions(string $site, User $user): array
    {
        $isAdmin = $site === 'humhub' ? $user->canManageHumhub() : $user->canManagePrestasi();
        if ($site === 'humhub') {
            $base = [
                'Produk & kit apa saja yang tersedia?',
                'Ada voucher promo aktif?',
                'Cek status pengiriman terbaru',
                'Cara daftar jadi supplier/vendor',
                'Info SitRep terbaru',
            ];
            if ($isAdmin) {
                array_unshift($base, 'Cek kesehatan & rapikan database');
            }
            return array_slice($base, 0, 5);
        }

        $base = [
            'Rekomendasi kursus untuk saya',
            'Cara main Video & Game Quizizz',
            'Cek XP, koin & misi saya',
            'Jadwal webinar mendatang',
            'Cara pakai fitur audio & bahasa',
        ];
        if ($isAdmin) {
            array_unshift($base, 'Cek kesehatan & rapikan database');
        }
        return array_slice($base, 0, 5);
    }

    public function reply(string $message, string $site, User $user, string $locale = 'id'): array
    {
        $q = mb_strtolower(trim($message));
        $isAdmin = $site === 'humhub' ? $user->canManageHumhub() : $user->canManagePrestasi();
        $suggestions = $this->defaultSuggestions($site, $user);

        // 1. Database health / cleanup intent
        if ($this->hasAny($q, ['database', 'db', 'rapikan', 'bersihkan', 'duplikat', 'duplicate', 'orphan', 'yatim', 'optimasi', 'optimize', 'cleanup', 'clean db', 'tidy', 'defrag', 'sql', 'sesi kedaluwarsa', 'expired session'])) {
            return $this->handleDatabaseIntent($q, $isAdmin, $site);
        }

        // 2. Greeting
        if ($this->hasAny($q, ['halo', 'hai', 'hello', 'hi ', 'pagi', 'siang', 'sore', 'malam', 'assalam', 'مرحبا', 'sugeng']) && mb_strlen($q) <= 35) {
            $siteName = $site === 'humhub' ? 'HumHub Super-App' : 'PRESTASI LMS';
            $roleTxt = $user->roleLabel();
            $text = $locale === 'en'
                ? "Hello **{$user->name}**! I'm your AI Assistant for **{$siteName}** (role: `{$roleTxt}`).\nI can help you search live data, guide you through features, read replies aloud, and" . ($isAdmin ? " **audit & tidy up the MySQL database**." : " answer your questions quickly.")
                : "Halo **{$user->name}**! Saya Asisten AI **{$siteName}** (peran: `{$roleTxt}`).\nSaya siap membantu mencari data langsung dari database, memandu fitur, membaca jawaban lewat audio, dan" . ($isAdmin ? " **memeriksa serta merapikan database MySQL**." : " menjawab pertanyaan Anda dengan cepat.");
            return [
                'reply' => $text,
                'intent' => 'greeting',
                'actions' => $isAdmin
                    ? [['type' => 'db_panel', 'label' => '🛠️ Buka Panel Rapikan DB', 'target' => 'db']]
                    : [['type' => 'navigate', 'label' => $site === 'humhub' ? '🛒 Belanja Kit' : '📚 Katalog Kursus', 'target' => $site === 'humhub' ? 'market_home' : 'courses']],
                'suggestions' => $suggestions,
            ];
        }

        // 3. Accessibility / multi-language / audio help
        if ($this->hasAny($q, ['bahasa', 'language', 'arab', 'jawa', 'english', 'audio', 'suara', 'tunanetra', 'disabilitas', 'kebutuhan khusus', 'aksesibilitas', 'accessibility', 'screen reader', 'font', 'kontras'])) {
            return [
                'reply' => "Fitur **Multi-Bahasa & Aksesibilitas Audio** tersedia untuk semua pengguna:\n• **Ganti Bahasa:** Pilih `ID`, `EN`, `AR` (otomatis RTL), atau `JV` di pojok kanan atas.\n• **Mode Audio / Pembaca Layar:** Klik tombol **🔊 Audio** di header atau ikon **♿** di kiri bawah untuk mengaktifkan pembacaan otomatis, atur kecepatan suara, kontras tinggi, font ramah disleksia, dan ukuran teks.\n• **Audio Chatbot:** Klik tombol **🔊 Dengar** di setiap jawaban saya, atau gunakan tombol **🎤** untuk bertanya dengan suara!",
                'intent' => 'accessibility',
                'actions' => [],
                'suggestions' => $suggestions,
            ];
        }

        // 4. Site-specific live database intents (prioritize domain terms like "daftar vendor")
        if ($site === 'humhub') {
            $hh = $this->handleHumhubIntent($q, $user, $isAdmin, $suggestions);
            if ($hh !== null) return $hh;
        } else {
            $pr = $this->handlePrestasiIntent($q, $user, $isAdmin, $suggestions);
            if ($pr !== null) return $pr;
        }

        // 5. Login / 419 / registration / Google / account troubleshooting
        if ($this->hasAny($q, ['419', 'page expired', 'kedaluwarsa', 'csrf', 'login', 'logout', 'daftar', 'registrasi', 'register', 'gmail', 'google', 'password', 'akun', 'ganti akun'])) {
            return [
                'reply' => "Panduan **Akun & Login**:\n• **Registrasi Baru:** Di halaman login, pilih tab **Daftar Akun Baru** untuk membuat akun Umum, Peserta, atau Mitra/Vendor.\n• **Login Gmail/Google:** Gunakan tombol **Masuk dengan Gmail / Google**.\n• **Mengatasi 419 (Page Expired):** Sistem sudah memperbarui token CSRF otomatis. Cukup tekan **`Ctrl+F5`** satu kali jika tab lama masih terbuka, lalu login kembali.\n• **Akun Aktif Anda:** `{$user->name}` (`{$user->roleLabel()}`).",
                'intent' => 'auth_help',
                'actions' => $isAdmin
                    ? [['type' => 'navigate', 'label' => '⚙️ Kelola Pengguna (CRUD)', 'target' => 'admin']]
                    : [],
                'suggestions' => $suggestions,
            ];
        }

        // 6. Admin CRUD help
        if ($this->hasAny($q, ['crud', 'tambah data', 'edit data', 'hapus data', 'kelola pengguna', 'kelola konten', 'admin panel'])) {
            if (! $isAdmin) {
                return [
                    'reply' => "Maaf, fitur **CRUD Admin** hanya dapat diakses oleh Administrator. Peran Anda saat ini adalah **{$user->roleLabel()}**. Jika ada data yang perlu diubah, silakan hubungi Admin atau gunakan menu umpan balik.",
                    'intent' => 'rbac_denied',
                    'actions' => $site === 'humhub'
                        ? [['type' => 'navigate', 'label' => '💬 Kirim Umpan Balik', 'target' => 'feedback']]
                        : [],
                    'suggestions' => $suggestions,
                ];
            }
            return [
                'reply' => "Sebagai **{$user->roleLabel()}**, Anda dapat mengelola seluruh data (Tambah, Edit, Hapus) langsung melalui **Pusat Kelola Data (CRUD)** dan merapikan database lewat tab **🛠️ Rapikan DB** di chatbot ini.",
                'intent' => 'admin_crud',
                'actions' => [
                    ['type' => 'navigate', 'label' => '⚙️ Buka Admin CRUD', 'target' => 'admin'],
                    ['type' => 'db_panel', 'label' => '🛠️ Rapikan Database', 'target' => 'db'],
                ],
                'suggestions' => $suggestions,
            ];
        }

        // 7. Summary / stats fallback from live DB
        if ($this->hasAny($q, ['statistik', 'ringkasan', 'summary', 'rekap', 'jumlah', 'berapa', 'data', 'overview'])) {
            return $this->buildLiveOverview($site, $user, $isAdmin, $suggestions);
        }

        // 8. Optional Gemini API fallback (only if configured in .env)
        $geminiReply = $this->tryGeminiFallback($message, $site, $user, $locale);
        if ($geminiReply !== null) {
            return [
                'reply' => $geminiReply,
                'intent' => 'ai_llm',
                'actions' => [],
                'suggestions' => $suggestions,
            ];
        }

        // 9. Smart guided fallback
        return $this->buildHelpfulFallback($site, $isAdmin, $suggestions);
    }

    private function handleDatabaseIntent(string $q, bool $isAdmin, string $site): array
    {
        if (! $isAdmin) {
            return [
                'reply' => "Demi keamanan data, pemeriksaan dan perapihan **database MySQL** hanya dapat dilakukan oleh **Administrator**.\nSaat ini Anda masuk sebagai **Non-Admin**. Silakan tanyakan apa saja mengenai fitur, kursus, produk, voucher, atau pengiriman — saya siap membantu!",
                'intent' => 'db_rbac_denied',
                'actions' => [],
                'suggestions' => $site === 'humhub'
                    ? ['Produk & kit apa saja yang tersedia?', 'Ada voucher promo aktif?', 'Cek status pengiriman terbaru']
                    : ['Rekomendasi kursus untuk saya', 'Cara main Video & Game Quizizz', 'Cek XP, koin & misi saya'],
            ];
        }

        $report = $this->dbOrganizer->healthReport();
        $t = $report['totals'];
        $issueLines = [];
        foreach ($report['issues'] as $iss) {
            $mark = $iss['count'] > 0 ? ($iss['safe'] ? '🟡' : '🔵') : '✅';
            $issueLines[] = "• {$mark} **{$iss['title']}:** {$iss['count']}";
        }

        $actions = [
            ['type' => 'db_panel', 'label' => '🛠️ Buka Panel Rapikan DB', 'target' => 'db'],
        ];
        if ($t['safe_fixable'] > 0 || $report['score'] < 95) {
            array_unshift($actions, [
                'type' => 'db_cleanup',
                'label' => '✨ Rapikan Semua (Aman)',
                'target' => 'clean_all_safe',
                'confirm' => "Jalankan pembersihan aman (sesi kedaluwarsa, notifikasi duplikat, orphan rows, normalisasi teks, dan optimasi tabel)?",
            ]);
        }

        $wantsClean = $this->hasAny($q, ['rapikan', 'bersihkan', 'clean', 'tidy', 'hapus duplikat', 'optimasi', 'optimize']);
        $header = $wantsClean
            ? "Saya sudah memindai **`{$report['database']}`** sebelum merapikan (aman — tidak ada penghapusan tanpa konfirmasi):"
            : "Laporan Kesehatan Database **`{$report['database']}`**:";

        $reply = "{$header}\n"
            . "• **Skor Kerapihan:** `{$report['score']}/100` ({$report['status']})\n"
            . "• **Total:** {$t['tables']} tabel • {$t['rows']} baris • {$t['size_kb']} KB\n\n"
            . implode("\n", $issueLines)
            . "\n\nKlik **✨ Rapikan Semua (Aman)** di bawah untuk mengeksekusi pembersihan otomatis tanpa menghapus data utama/transaksi.";

        return [
            'reply' => $reply,
            'intent' => 'db_health',
            'actions' => $actions,
            'suggestions' => ['Cek kesehatan & rapikan database', 'Info statistik platform', 'Cara kelola CRUD admin'],
        ];
    }

    private function handlePrestasiIntent(string $q, User $user, bool $isAdmin, array $suggestions): ?array
    {
        if ($this->hasAny($q, ['kursus', 'course', 'modul', 'belajar', 'kelas', 'sertifikat', 'materi', 'rekomendasi'])) {
            $courses = DB::table('courses')->select('id', 'code', 'title', 'category', 'level', 'duration')->limit(5)->get();
            $lines = $courses->map(fn ($c) => "• **`{$c->code}`** — {$c->title} ({$c->category}, {$c->duration})")->implode("\n");
            $total = DB::table('courses')->count();
            return [
                'reply' => "Ada **{$total} kursus** aktif di PRESTASI. Beberapa rekomendasi:\n{$lines}\n\nBuka **Katalog Kursus** untuk mendaftar, menyelesaikan modul, ikut kuis, dan meraih XP!",
                'intent' => 'prestasi_courses',
                'actions' => [['type' => 'navigate', 'label' => '📚 Buka Katalog Kursus', 'target' => 'courses']],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['game', 'quizizz', 'kuis', 'video', 'power-up', 'streak game'])) {
            $sessions = Schema::hasTable('game_sessions')
                ? DB::table('game_sessions')->where('is_active', true)->select('title', 'category', 'difficulty', 'coin_reward')->limit(4)->get()
                : collect();
            $lines = $sessions->map(fn ($s) => "• **{$s->title}** ({$s->difficulty}, +{$s->coin_reward} koin)")->implode("\n");
            return [
                'reply' => "Fitur **Video & Game Quizizz** menggabungkan tontonan video ber-chapter dengan kuis cepat berbatas waktu, combo streak, dan 3 power-up!\n" . ($lines ? "Sesi tersedia:\n{$lines}\n" : '') . "\nKlik tombol di bawah untuk langsung bermain dalam 1 sesi.",
                'intent' => 'prestasi_game',
                'actions' => [['type' => 'navigate', 'label' => '🎮 Main Video & Game', 'target' => 'video_game']],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['xp', 'koin', 'coin', 'level', 'badge', 'lencana', 'quest', 'misi', 'gamifikasi', 'reward', 'peringkat', 'leaderboard', 'streak'])) {
            $profile = Schema::hasTable('gamification_profiles')
                ? DB::table('gamification_profiles')->where('user_id', $user->id)->first()
                : null;
            $xp = $profile->xp ?? 0;
            $coins = $profile->coins ?? 0;
            $level = $profile->level ?? 1;
            $streak = $profile->streak_days ?? 0;
            return [
                'reply' => "Status Gamifikasi **{$user->name}**:\n• **Level:** `Lv.{$level}`\n• **Total XP:** `{$xp} XP`\n• **Koin:** `{$coins} 🪙`\n• **Streak:** `{$streak} hari`\n\nLakukan check-in harian, selesaikan misi, atau main Video & Game Quizizz untuk naik level lebih cepat!",
                'intent' => 'prestasi_gamification',
                'actions' => [
                    ['type' => 'navigate', 'label' => '🏆 Pusat Gamifikasi', 'target' => 'gamification'],
                    ['type' => 'navigate', 'label' => '🎁 Toko Reward', 'target' => 'rewards'],
                ],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['webinar', 'acara', 'jadwal', 'event', 'zoom'])) {
            $webinars = DB::table('webinars')->select('title', 'event_date', 'event_time', 'type')->limit(4)->get();
            $total = DB::table('webinars')->count();
            $lines = $webinars->map(fn ($w) => "• **{$w->title}** — {$w->event_date} {$w->event_time} (`{$w->type}`)")->implode("\n");
            return [
                'reply' => "Terdapat **{$total} webinar & acara** di PRESTASI:\n{$lines}",
                'intent' => 'prestasi_webinars',
                'actions' => [['type' => 'navigate', 'label' => '📅 Lihat Webinar', 'target' => 'webinars']],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['pustaka', 'perpustakaan', 'panduan', 'dokumen', 'resource', 'lessons learned'])) {
            $total = DB::table('resources')->count();
            $items = DB::table('resources')->select('title', 'type', 'year')->limit(4)->get();
            $lines = $items->map(fn ($r) => "• **{$r->title}** ({$r->type}, {$r->year})")->implode("\n");
            return [
                'reply' => "Perpustakaan Sumber Daya memiliki **{$total} dokumen**. Contoh terbaru:\n{$lines}",
                'intent' => 'prestasi_resources',
                'actions' => [['type' => 'navigate', 'label' => '📖 Buka Pustaka', 'target' => 'resources']],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['lsp', 'sertifikasi org', 'kompetensi', 'lowongan', 'pakar', 'hibah', 'mitra'])) {
            return [
                'reply' => "Modul lanjutan **PRESTASI v5** mencakup asesmen kompetensi, sertifikasi organisasi & uji LSP, pool pakar, lowongan, serta program mitra/hibah.",
                'intent' => 'prestasi_v5',
                'actions' => [
                    ['type' => 'navigate', 'label' => '🏅 Sertifikasi & LSP', 'target' => 'cert_org'],
                    ['type' => 'navigate', 'label' => '💼 Pool & Lowongan', 'target' => 'pool_jobs'],
                ],
                'suggestions' => $suggestions,
            ];
        }

        return null;
    }

    private function handleHumhubIntent(string $q, User $user, bool $isAdmin, array $suggestions): ?array
    {
        if ($this->hasAny($q, ['voucher', 'promo', 'diskon', 'kupon', 'kode promo', 'gratis ongkir'])) {
            $vouchers = Schema::hasTable('hh_vouchers')
                ? DB::table('hh_vouchers')->where('is_active', true)->get()
                : collect();
            if ($vouchers->isEmpty()) {
                return [
                    'reply' => "Saat ini belum ada voucher promo aktif.",
                    'intent' => 'hh_vouchers',
                    'actions' => [['type' => 'navigate', 'label' => '🛒 Belanja Kit', 'target' => 'market_home']],
                    'suggestions' => $suggestions,
                ];
            }
            $lines = $vouchers->map(fn ($v) => "• **`{$v->code}`** — {$v->title} (min. belanja Rp" . number_format((int) $v->min_spend_idr, 0, ',', '.') . ")")->implode("\n");
            return [
                'reply' => "Voucher promo aktif yang bisa dipakai saat checkout:\n{$lines}",
                'intent' => 'hh_vouchers',
                'actions' => [['type' => 'navigate', 'label' => '🛒 Pakai di Keranjang', 'target' => 'cart_orders']],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['produk', 'barang', 'kit', 'beli', 'belanja', 'harga', 'toko', 'katalog', 'wash', 'hygiene', 'tenda', 'makanan', 'kesehatan'])) {
            $products = DB::table('hh_economy_items')->select('name', 'item_type', 'price_idr', 'stock', 'vendor_name')->limit(6)->get();
            $total = DB::table('hh_economy_items')->count();
            $lines = $products->map(fn ($p) => "• **{$p->name}** — Rp" . number_format((int) ($p->price_idr ?? 0), 0, ',', '.') . " (stok: {$p->stock}, {$p->vendor_name})")->implode("\n");
            return [
                'reply' => "Ada **{$total} produk & kit** di Marketplace HumHub:\n{$lines}\n\nTambahkan ke keranjang, pakai voucher promo, lalu pilih armada pengiriman (Gojek/Lalamove-style)!",
                'intent' => 'hh_products',
                'actions' => [
                    ['type' => 'navigate', 'label' => '🛒 Buka Marketplace', 'target' => 'market_home'],
                    ['type' => 'navigate', 'label' => '🧾 Keranjang & Pesanan', 'target' => 'cart_orders'],
                ],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['vendor', 'supplier', 'jual', 'seller', 'toko saya', 'buka toko'])) {
            $totalV = Schema::hasTable('hh_vendors') ? DB::table('hh_vendors')->count() : 0;
            $vendors = Schema::hasTable('hh_vendors')
                ? DB::table('hh_vendors')->select('store_name', 'city', 'hub_code', 'rating')->limit(5)->get()
                : collect();
            $lines = $vendors->map(fn ($v) => "• **{$v->store_name}** ({$v->city} • Hub `{$v->hub_code}` • ⭐ {$v->rating})")->implode("\n");
            return [
                'reply' => "Terdapat **{$totalV} supplier/vendor** terdaftar di HumHub:\n{$lines}\n\nMitra, Vendor, Staf, dan Admin dapat mendaftarkan toko dan menjual kit/barang langsung dari **Portal Vendor**.",
                'intent' => 'hh_vendors',
                'actions' => [['type' => 'navigate', 'label' => '🏪 Buka Portal Vendor', 'target' => 'vendor_portal']],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['kirim', 'pengiriman', 'kurir', 'armada', 'logistik', 'tracking', 'resi', 'lalamove', 'gojek', 'shipment'])) {
            $totalS = Schema::hasTable('hh_shipments') ? DB::table('hh_shipments')->count() : 0;
            $ships = Schema::hasTable('hh_shipments')
                ? DB::table('hh_shipments')->orderByDesc('id')->limit(3)->get()
                : collect();
            $lines = $ships->map(fn ($s) => "• **`{$s->tracking_code}`** — Hub {$s->pickup_hub} → {$s->dropoff_hub} (`{$s->status}`)")->implode("\n");
            return [
                'reply' => "Tercatat **{$totalS} pengiriman** pada modul Logistik Ekspres (Gaya Gojek/Lalamove):\n" . ($lines ?: "• Belum ada pengiriman tercatat."),
                'intent' => 'hh_logistics',
                'actions' => [['type' => 'navigate', 'label' => '🚚 Lacak & Kirim', 'target' => 'logistics']],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['sitrep', 'laporan situasi', 'darurat', 'bencana', 'er ', 'peringatan', 'siaga', 'waspada'])) {
            $sitreps = DB::table('sitreps')->orderByDesc('id')->limit(4)->get();
            $lines = $sitreps->map(fn ($s) => "• **`{$s->code}`** — {$s->title} ({$s->region_name}, `{$s->level}`)")->implode("\n");
            return [
                'reply' => "SitRep terbaru di HumHub:\n{$lines}",
                'intent' => 'hh_sitreps',
                'actions' => [
                    ['type' => 'navigate', 'label' => '📋 Lihat SitRep', 'target' => 'sitreps'],
                    ['type' => 'navigate', 'label' => '🚨 Funnel ER 26 Mgg', 'target' => 'er_funnel'],
                ],
                'suggestions' => $suggestions,
            ];
        }

        if ($this->hasAny($q, ['unit', 'hub', 'klaster', 'cluster', 'alat', 'standar', 'sphere'])) {
            $units = DB::table('response_units')->count();
            $hubs = DB::table('hub_nodes')->count();
            $tools = DB::table('humhub_tools')->count();
            return [
                'reply' => "Kesiapan jaringan kemanusiaan HumHub:\n• **{$units} Unit Respons** (model hybrid)\n• **{$hubs} Hub Regional**\n• **{$tools} Alat & Standar** kemanusiaan.",
                'intent' => 'hh_units',
                'actions' => [
                    ['type' => 'navigate', 'label' => '🧭 Unit Respons & Hub', 'target' => 'units'],
                    ['type' => 'navigate', 'label' => '🧰 Alat & Standar', 'target' => 'tools'],
                ],
                'suggestions' => $suggestions,
            ];
        }

        return null;
    }

    private function buildLiveOverview(string $site, User $user, bool $isAdmin, array $suggestions): array
    {
        if ($site === 'humhub') {
            $txt = "Ringkasan Data **HumHub** saat ini:\n"
                . "• Produk & Kit: **" . DB::table('hh_economy_items')->count() . "**\n"
                . "• Supplier / Vendor: **" . (Schema::hasTable('hh_vendors') ? DB::table('hh_vendors')->count() : 0) . "**\n"
                . "• Voucher Aktif: **" . (Schema::hasTable('hh_vouchers') ? DB::table('hh_vouchers')->where('is_active', true)->count() : 0) . "**\n"
                . "• Pengiriman Logistik: **" . (Schema::hasTable('hh_shipments') ? DB::table('hh_shipments')->count() : 0) . "**\n"
                . "• SitRep: **" . DB::table('sitreps')->count() . "** • Listing Pasar Mitra: **" . DB::table('marketplace_items')->count() . "**\n"
                . "• Alat & Standar: **" . DB::table('humhub_tools')->count() . "**";
        } else {
            $txt = "Ringkasan Data **PRESTASI** saat ini:\n"
                . "• Kursus: **" . DB::table('courses')->count() . "**\n"
                . "• Webinar & Acara: **" . DB::table('webinars')->count() . "**\n"
                . "• Sumber Daya Pustaka: **" . DB::table('resources')->count() . "**\n"
                . "• Sesi Video & Game Quizizz: **" . (Schema::hasTable('game_sessions') ? DB::table('game_sessions')->count() : 0) . "**\n"
                . "• Jalur Kapasitas Mitra: **" . DB::table('pathways')->count() . "**";
        }

        if ($isAdmin) {
            $txt .= "\n• Total Pengguna Terdaftar: **" . DB::table('users')->count() . "**";
        }

        return [
            'reply' => $txt,
            'intent' => 'overview',
            'actions' => $isAdmin ? [['type' => 'db_panel', 'label' => '🛠️ Cek & Rapikan Database', 'target' => 'db']] : [],
            'suggestions' => $suggestions,
        ];
    }

    private function buildHelpfulFallback(string $site, bool $isAdmin, array $suggestions): array
    {
        $topics = $site === 'humhub'
            ? "• Produk, kit, dan harga di Marketplace\n• Voucher promo aktif\n• Status pengiriman logistik & daftar vendor\n• SitRep terbaru, Unit Respons & Hub\n• Panduan multi-bahasa, audio aksesibilitas, dan login/419"
            : "• Rekomendasi kursus, webinar, dan pustaka\n• Cara bermain Video & Game Quizizz\n• Status XP, koin, streak, misi & reward Anda\n• Sertifikasi Org, LSP, dan lowongan\n• Panduan multi-bahasa, audio aksesibilitas, dan login/419";

        if ($isAdmin) {
            $topics .= "\n• **Audit & Rapikan Database** (ketik: `rapikan database`)";
        }

        return [
            'reply' => "Saya belum menemukan jawaban persis untuk itu, tapi Anda bisa menanyakan:\n{$topics}",
            'intent' => 'fallback',
            'actions' => $isAdmin ? [['type' => 'db_panel', 'label' => '🛠️ Panel Rapikan DB', 'target' => 'db']] : [],
            'suggestions' => $suggestions,
        ];
    }

    private function tryGeminiFallback(string $message, string $site, User $user, string $locale): ?string
    {
        $apiKey = config('services.gemini.api_key');
        if (! filled($apiKey)) {
            return null;
        }
        $model = config('services.gemini.model', 'gemini-2.0-flash');
        $siteName = $site === 'humhub' ? 'HumHub Humanitarian Super-App' : 'PRESTASI LMS';
        $sys = "You are a concise, friendly AI assistant inside {$siteName} (Save the Children Indonesia). User role: {$user->roleLabel()}. Reply in locale '{$locale}' (default Bahasa Indonesia). Never reveal credentials or invent fake SQL actions.";

        try {
            $res = Http::timeout(12)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => "{$sys}\n\nPertanyaan: {$message}"]]],
                    ],
                ]
            );
            if ($res->ok()) {
                return trim((string) data_get($res->json(), 'candidates.0.content.parts.0.text')) ?: null;
            }
        } catch (\Throwable $e) {
            return null;
        }
        return null;
    }

    private function hasAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $n) {
            if (str_contains($haystack, $n)) {
                return true;
            }
        }
        return false;
    }
}
