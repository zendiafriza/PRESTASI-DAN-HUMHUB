<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuizGameSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $sessions = [
            [
                'code' => 'PLAY-CSG-01',
                'title' => 'Tantangan Pengamanan Anak (Child Safeguarding)',
                'category' => 'Pengamanan Anak',
                'difficulty' => 'Mudah',
                'video_title' => 'Video Interaktif: 4 Prinsip Emas Lingkungan Aman Anak',
                'video_duration_sec' => 36,
                'video_chapters' => [
                    ['time_sec' => 0,  'emoji' => '🛡️', 'title' => 'Nol Toleransi Kekerasan', 'subtitle' => 'Setiap anak berhak tumbuh aman dari segala bentuk kekerasan, penelantaran, dan eksploitasi di mana pun program berjalan.', 'key_point' => 'Berlaku untuk staf, mitra, relawan & konsultan'],
                    ['time_sec' => 9,  'emoji' => '🤝', 'title' => 'Kode Etik & Batasan Aman', 'subtitle' => 'Selalu jaga batasan profesional, hindari berduaan tanpa pengawasan di ruang tertutup, dan hormati martabat anak.', 'key_point' => 'Prinsip dua orang dewasa (Two-Adult Rule)'],
                    ['time_sec' => 18, 'emoji' => '📸', 'title' => 'Dokumentasi & Privasi Etis', 'subtitle' => 'Wajib meminta persetujuan sah wali/anak sebelum mengambil foto/video serta tidak membuka alamat atau identitas sensitif anak.', 'key_point' => 'Consent + Anonimisasi UU PDP'],
                    ['time_sec' => 27, 'emoji' => '🚨', 'title' => 'Lapor Cepat & Rahasia (≤24 Jam)', 'subtitle' => 'Laporkan dugaan insiden segera melalui kanal resmi rahasia SCIDN — jangan menyelidiki sendiri atau mengunggah ke media sosial.', 'key_point' => 'Prioritas: Kepentingan terbaik anak'],
                ],
                'time_per_question' => 20,
                'xp_per_correct' => 25,
                'coin_reward' => 30,
                'gradient' => 'linear-gradient(135deg, #4F46E5 0%, #7C3AED 55%, #EC4899 100%)',
                'icon' => '🛡️',
                'description' => 'Tonton video singkat 4 bab lalu taklukkan 5 soal cepat ala Quizizz dengan streak bonus & power-up!',
                'questions' => [
                    ['Siapa saja yang wajib mematuhi kebijakan Pengamanan Anak (Child Safeguarding)?', ['Hanya staf HRD & manajemen puncak', 'Staf, mitra pelaksana, relawan, konsultan, dan pihak terkait', 'Hanya guru di ruang kelas', 'Hanya orang tua kandung'], 1, 'Kebijakan Child Safeguarding mengikat seluruh staf, mitra, relawan, konsultan, serta vendor yang berinteraksi dengan program.', 1000],
                    ['Berapa batas waktu pelaporan dugaan insiden pengamanan anak melalui kanal resmi?', ['Maksimal 24 jam', 'Setelah 1 bulan evaluasi', 'Saat akhir proyek tahunan', 'Jika sudah viral di media sosial'], 0, 'Setiap dugaan insiden wajib dilaporkan sesegera mungkin (maksimal 24 jam) ke kanal rahasia yang ditunjuk.', 1000],
                    ['Sebelum mengambil foto atau video anak di lapangan, langkah wajib pertama adalah?', ['Langsung unggah ke media sosial', 'Mencantumkan nama lengkap dan alamat rumah', 'Meminta persetujuan etis (consent) yang sah & menjaga martabat anak', 'Meminta anak menandatangani kontrak bisnis'], 2, 'Persetujuan sah (informed consent) serta perlindungan privasi dan martabat anak adalah syarat mutlak.', 1000],
                    ['Apa langkah TEPAT saat menemukan indikasi pelanggaran terhadap anak di lokasi program?', ['Melakukan investigasi pribadi sendiri', 'Mendiamkan agar tidak menimbulkan keributan', 'Menceritakan di grup chat publik', 'Melaporkan secara rahasia melalui kanal resmi sesuai SOP'], 3, 'Penanganan dilakukan oleh tim terlatih; pelapor wajib menjaga kerahasiaan dan tidak melakukan investigasi sendiri.', 1000],
                    ['Apa arti prinsip utama "kepentingan terbaik anak"?', ['Keputusan mengutamakan keselamatan, kesejahteraan, dan hak anak', 'Keputusan mengikuti anggaran termurah saja', 'Mengutamakan kecepatan publikasi laporan', 'Mengabaikan suara anak dalam kegiatan'], 0, 'Keselamatan, kesehatan, martabat, dan kesejahteraan anak selalu menjadi prioritas tertinggi.', 1000],
                ],
            ],
            [
                'code' => 'PLAY-EIE-02',
                'title' => 'Misi Cepat: Pendidikan dalam Darurat (EiE)',
                'category' => 'Kemanusiaan',
                'difficulty' => 'Menengah',
                'video_title' => 'Video Interaktif: Membangun Ruang Belajar Aman 72 Jam',
                'video_duration_sec' => 36,
                'video_chapters' => [
                    ['time_sec' => 0,  'emoji' => '📚', 'title' => 'Hak Belajar Tidak Pernah Berhenti', 'subtitle' => 'Dalam bencana alam maupun krisis, pendidikan membantu menjaga rutinitas, harapan, dan perlindungan anak dari risiko.', 'key_point' => 'Standar Minimum INEE'],
                    ['time_sec' => 9,  'emoji' => '⛺', 'title' => 'Lokasi Ruang Belajar Sementara (RBS)', 'subtitle' => 'Pilih area bebas bahaya lanjutan, mudah diakses anak penyandang disabilitas, dekat fasilitas WASH aman & berpenerangan.', 'key_point' => 'Aman, Inklusif & Ramah Anak'],
                    ['time_sec' => 18, 'emoji' => '💚', 'title' => 'Dukungan Psikososial (PSS)', 'subtitle' => 'Bermain kreatif, bercerita, dan rutinitas hangat membantu anak pulih dari stres pascabencana sebelum mengejar target akademik.', 'key_point' => 'Pemulihan emosi = fondasi belajar'],
                    ['time_sec' => 27, 'emoji' => '🎒', 'title' => 'Koordinasi Guru, Komite & Kit Belajar', 'subtitle' => 'Bagikan kit belajar darurat, latih fasilitator lokal, dan libatkan orang tua agar siswa kembali bersekolah dengan aman.', 'key_point' => 'Sinergi HumHub & PRESTASI'],
                ],
                'time_per_question' => 18,
                'xp_per_correct' => 30,
                'coin_reward' => 40,
                'gradient' => 'linear-gradient(135deg, #0284C7 0%, #0F5FA6 55%, #0D7A66 100%)',
                'icon' => '⛺',
                'description' => 'Pelajari standar INEE & penyiapan Ruang Belajar Sementara lewat video singkat lalu uji kecepatanmu!',
                'questions' => [
                    ['Dokumen acuan global standar kualitas Pendidikan dalam Situasi Darurat (EiE) adalah?', ['ISO 9001 Pabrik', 'INEE Minimum Standards', 'Manual Pajak Tahunan', 'Standar Konstruksi Mall'], 1, 'INEE Minimum Standards menjadi panduan global akses pendidikan aman dan berkualitas saat krisis.', 1000],
                    ['Faktor paling utama saat memilih lokasi Ruang Belajar Sementara (RBS) adalah?', ['Dekat pusat belanja', 'Lahan parkir truk yang luas', 'Aman dari bahaya lanjutan, inklusif, dan mudah dijangkau anak', 'Jauh dari fasilitas air bersih'], 2, 'Keamanan fisik, akses inklusif (ramah disabilitas), dan kedekatan dengan WASH aman adalah prioritas.', 1000],
                    ['Mengapa dukungan psikososial (PSS) penting bagi anak di pengungsian?', ['Menggantikan pendidikan formal selamanya', 'Membantu memulihkan rasa aman dan kesiapan mental belajar', 'Hanya dibutuhkan oleh kepala sekolah', 'Untuk hiburan tanpa tujuan pemulihan'], 1, 'PSS mengurangi stres pascabencana sehingga anak merasa aman dan siap kembali belajar.', 1000],
                    ['Fasilitas pendukung penting agar RBS aman bagi anak perempuan & disabilitas adalah?', ['Jamban terpisah, berkunci, berpenerangan & akses landai', 'Papan iklan besar di depan kelas', 'Satu pintu tanpa ventilasi', 'Tanpa aturan keselamatan'], 0, 'Sanitasi terpisah, berpenerangan, berkunci dari dalam, dan aksesibel mencegah risiko kekerasan.', 1000],
                    ['Siapa mitra kunci di tingkat sekolah yang perlu dilibatkan sejak awal respons EiE?', ['Hanya penyedia katering luar kota', 'Guru, komite sekolah, orang tua, dan dinas pendidikan setempat', 'Hanya fotografer media', 'Tidak perlu melibatkan masyarakat lokal'], 1, 'Pelibatan lokal memastikan keberlanjutan belajar, rasa kepemilikan, dan kesesuaian konteks budaya.', 1000],
                ],
            ],
            [
                'code' => 'PLAY-PDP-03',
                'title' => 'Tantangan Privasi Data & UU PDP No. 27/2022',
                'category' => 'Tata Kelola & Digital',
                'difficulty' => 'Menantang',
                'video_title' => 'Video Interaktif: Jaga Data Anak di Era Digital',
                'video_duration_sec' => 36,
                'video_chapters' => [
                    ['time_sec' => 0,  'emoji' => '🔐', 'title' => 'Data Anak = Data Spesifik', 'subtitle' => 'Menurut UU PDP No. 27/2022, data anak termasuk data pribadi spesifik yang membutuhkan perlindungan ekstra dan izin wali.', 'key_point' => 'Persetujuan eksplisit orang tua/wali'],
                    ['time_sec' => 9,  'emoji' => '✂️', 'title' => 'Prinsip Minimisasi Data', 'subtitle' => 'Kumpulkan hanya kolom data yang benar-benar dibutuhkan untuk tujuan sah program. Jangan menyimpan data berlebih tanpa dasar.', 'key_point' => 'Collect only what you need'],
                    ['time_sec' => 18, 'emoji' => '🧪', 'title' => 'Anonimisasi & Data Dummy Uji', 'subtitle' => 'Untuk pelatihan, mockup, dan pengujian UAT sistem, wajib menggunakan data dummy atau anonim agar identitas asli terlindungi.', 'key_point' => 'Zero real PII in test/UAT'],
                    ['time_sec' => 27, 'emoji' => '📱', 'title' => 'Keamanan Perangkat & Akses RBAC', 'subtitle' => 'Gunakan sandi kuat, enkripsi berkas, akses berbasis peran (RBAC), dan jangan bagikan spreadsheet penerima manfaat di grup terbuka.', 'key_point' => 'Privacy by Design'],
                ],
                'time_per_question' => 15,
                'xp_per_correct' => 35,
                'coin_reward' => 50,
                'gradient' => 'linear-gradient(135deg, #0F172A 0%, #6D28D9 52%, #0EA5E9 100%)',
                'icon' => '🔐',
                'description' => 'Mode cepat 15 detik/soal! Kuasai keamanan data pribadi anak sesuai UU PDP No. 27/2022.',
                'questions' => [
                    ['Apa yang dimaksud dengan prinsip "minimisasi data"?', ['Mengumpulkan semua data cadangan yang mungkin berguna', 'Hanya mengumpulkan data yang relevan dan benar-benar dibutuhkan', 'Menghapus laporan keuangan organisasi', 'Membagikan data ke semua vendor'], 1, 'Minimisasi data mengurangi risiko kebocoran dengan hanya memproses data yang sungguh diperlukan.', 1000],
                    ['Jenis data apa yang WAJIB digunakan saat UAT atau pengujian sistem?', ['Data asli penerima manfaat', 'Foto KTP staf lapangan', 'Data dummy atau anonim', 'Daftar nomor telepon wali murid'], 2, 'Sesuai UU PDP & kebijakan TDU, lingkungan pengujian/UAT wajib menggunakan data dummy/anonim.', 1000],
                    ['Menurut UU PDP No. 27/2022, data pribadi anak termasuk kategori?', ['Data publik bebas pakai', 'Data pribadi spesifik yang perlu perlindungan khusus', 'Data komersial biasa', 'Data arsip sementara'], 1, 'Data anak adalah data pribadi spesifik sehingga wajib mendapat izin sah orang tua/wali dan pengamanan ketat.', 1000],
                    ['Praktik mana yang PALING BERISIKO melanggar privasi data di lapangan?', ['Menggunakan kode anonim peserta', 'Mengaktifkan akses berbasis peran (RBAC)', 'Mengirim daftar nama lengkap penerima ke grup chat terbuka', 'Menyimpan berkas terenkripsi'], 2, 'Membagikan data identitas asli ke grup chat terbuka sangat rawan kebocoran dan penyalahgunaan.', 1000],
                    ['Apa arti pendekatan "Privacy by Design"?', ['Privasi dipertimbangkan hanya setelah terjadi kebocoran', 'Privasi dibangun sejak tahap awal perancangan sistem & proses', 'Privasi hanya urusan divisi hukum', 'Menonaktifkan password agar mudah login'], 1, 'Privacy by Design memastikan perlindungan data tertanam di setiap fitur dan alur sejak awal desain.', 1000],
                ],
            ],
        ];

        foreach ($sessions as $s) {
            $qs = $s['questions'];
            unset($s['questions']);
            DB::table('game_sessions')->updateOrInsert(
                ['code' => $s['code']],
                array_merge($s, [
                    'video_chapters' => json_encode($s['video_chapters']),
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
            $sid = DB::table('game_sessions')->where('code', $s['code'])->value('id');
            if (DB::table('game_questions')->where('session_id', $sid)->count() === 0) {
                foreach ($qs as $idx => [$q, $opts, $ans, $exp, $pts]) {
                    DB::table('game_questions')->insert([
                        'session_id' => $sid,
                        'sort_order' => $idx + 1,
                        'question' => $q,
                        'options' => json_encode($opts),
                        'correct_index' => $ans,
                        'explanation' => $exp,
                        'points' => $pts,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Seed lively initial leaderboard attempts for each session
        if (DB::table('game_attempts')->count() === 0) {
            $users = User::whereIn('username', ['prestasi', 'admin', 'staff', 'peserta', 'mitra'])->get();
            $allSess = DB::table('game_sessions')->get();
            foreach ($allSess as $sess) {
                foreach ($users as $i => $u) {
                    $corr = max(3, 5 - ($i % 3));
                    $acc = (int) round(($corr / 5) * 100);
                    $score = $corr * 1050 + max(0, 600 - $i * 120);
                    DB::table('game_attempts')->insert([
                        'session_id' => $sess->id,
                        'user_id' => $u->id,
                        'video_completed' => true,
                        'score' => $score,
                        'correct_count' => $corr,
                        'total_questions' => 5,
                        'max_streak' => min($corr, 4),
                        'accuracy_pct' => $acc,
                        'time_spent_sec' => 38 + $i * 7,
                        'xp_earned' => $corr * (int) $sess->xp_per_correct,
                        'coins_earned' => (int) $sess->coin_reward,
                        'completed_at' => $now->copy()->subHours(rand(2, 48)),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
}
