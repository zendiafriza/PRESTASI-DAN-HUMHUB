<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GamificationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $badges = [
            ['BDG-FIRST', 'Langkah Pertama', 'Selesaikan minimal 1 modul pembelajaran di PRESTASI.', '🚀', '#0F5FA6', 'Belajar', 50, 'modules', 1],
            ['BDG-EXPLORER', 'Penjelajah Ilmu', 'Selesaikan 4 modul dari berbagai kursus.', '🧭', '#0284C7', 'Belajar', 100, 'modules', 4],
            ['BDG-QUIZ', 'Penakluk Kuis', 'Lulus minimal 1 evaluasi kuis dengan skor ≥ 70%.', '🎯', '#15803D', 'Kuis', 80, 'quizzes', 1],
            ['BDG-PERFECT', 'Skor Sempurna', 'Raih nilai 100% pada salah satu kuis kursus.', '💎', '#7C3AED', 'Kuis', 120, 'perfect', 1],
            ['BDG-STREAK3', 'Konsisten 3 Hari', 'Pertahankan streak belajar aktif selama 3 hari.', '🔥', '#EA580C', 'Streak', 75, 'streak', 3],
            ['BDG-STREAK7', 'Semangat 7 Hari', 'Pertahankan streak belajar aktif selama 7 hari.', '⚡', '#DC2626', 'Streak', 180, 'streak', 7],
            ['BDG-WEBINAR', 'Aktif Berdiskusi', 'Mendaftar minimal 1 webinar atau acara virtual.', '🎙️', '#0D7A66', 'Sosial', 60, 'webinars', 1],
            ['BDG-XP500', 'Pembelajar Unggul', 'Kumpulkan minimal 500 XP di platform PRESTASI.', '🏆', '#CA8A04', 'Sertifikasi', 150, 'xp', 500],
            ['BDG-REWARD', 'Kolektor Reward', 'Tukar koin belajar Anda di Toko Reward PRESTASI.', '🎁', '#BE185D', 'Sosial', 60, 'rewards', 1],
        ];
        foreach ($badges as [$code, $name, $desc, $icon, $color, $cat, $xp, $crit, $val]) {
            DB::table('gamification_badges')->updateOrInsert(
                ['code' => $code],
                [
                    'name' => $name, 'description' => $desc, 'icon' => $icon, 'color' => $color,
                    'category' => $cat, 'xp_reward' => $xp, 'criteria_type' => $crit, 'criteria_value' => $val,
                    'updated_at' => $now, 'created_at' => $now,
                ]
            );
        }

        $quests = [
            ['Q-DAY-CHECKIN', 'Check-In Belajar Harian', 'Masuk dan lakukan check-in harian untuk menjaga streak Anda.', 'harian', 'checkin', 1, 25, 10],
            ['Q-DAY-MOD', 'Selesaikan 1 Modul', 'Tandai selesai minimal 1 modul pembelajaran hari ini.', 'harian', 'module', 1, 50, 20],
            ['Q-DAY-BM', 'Simpan 1 Kursus Favorit', 'Bookmark 1 kursus di katalog untuk rencana belajar Anda.', 'harian', 'bookmark', 1, 20, 8],
            ['Q-WK-QUIZ', 'Lulus 1 Kuis Sertifikasi', 'Capai nilai minimal 70% pada kuis akhir kursus minggu ini.', 'mingguan', 'quiz', 1, 150, 45],
            ['Q-WK-COMP', 'Perbarui Asesmen Kompetensi', 'Evaluasi diri pada Kerangka Kompetensi 10 domain minggu ini.', 'mingguan', 'competency', 1, 60, 20],
            ['Q-WK-WEB', 'Ikuti 1 Webinar / Acara', 'Daftar pada sesi webinar atau acara virtual minggu ini.', 'mingguan', 'webinar', 1, 70, 25],
        ];
        foreach ($quests as [$code, $title, $desc, $type, $action, $target, $xp, $coins]) {
            DB::table('gamification_quests')->updateOrInsert(
                ['code' => $code],
                [
                    'title' => $title, 'description' => $desc, 'quest_type' => $type, 'action_key' => $action,
                    'target_count' => $target, 'xp_reward' => $xp, 'coin_reward' => $coins,
                    'updated_at' => $now, 'created_at' => $now,
                ]
            );
        }

        $rewards = [
            ['RWD-TITLE-PIONIR', 'Gelar: Pionir Lokalisasi', 'Tampilkan gelar eksklusif "Pionir Lokalisasi" di papan peringkat.', '🎖️', 'Gelar Profil', 40, 99, 'Pionir Lokalisasi'],
            ['RWD-TITLE-CHAMP', 'Gelar: Duta Pengamanan Anak', 'Gelar kehormatan bagi pembelajar yang aktif menjaga keselamatan anak.', '🛡️', 'Gelar Profil', 60, 99, 'Duta Pengamanan Anak'],
            ['RWD-EBOOK', 'Paket E-Book Praktik Baik 2027', 'Akses eksklusif kumpulan ringkasan studi kasus & infografis lapangan.', '📘', 'Sumber Daya', 80, 50, null],
            ['RWD-VOUCHER', 'Prioritas Kursi Webinar VIP', 'Akses prioritas sesi klinik tematik & tanya-jawab bersama mentor senior.', '🎟️', 'Akses Spesial', 120, 30, null],
            ['RWD-BADGE-GOLD', 'Pin Digital: Juara PRESTASI', 'Gelar prestisius "Juara PRESTASI" dan pin emas di profil peserta.', '👑', 'Gelar Profil', 160, 25, 'Juara PRESTASI'],
        ];
        foreach ($rewards as [$code, $name, $desc, $icon, $cat, $cost, $stock, $title]) {
            DB::table('gamification_rewards')->updateOrInsert(
                ['code' => $code],
                [
                    'name' => $name, 'description' => $desc, 'icon' => $icon, 'category' => $cat,
                    'cost_coins' => $cost, 'stock' => $stock, 'unlock_title' => $title,
                    'updated_at' => $now, 'created_at' => $now,
                ]
            );
        }

        // Seed realistic starting gamification profiles so the leaderboard is lively
        $presets = [
            'admin' => [920, 145, 6, 'Pionir Lokalisasi'],
            'prestasi' => [1180, 210, 9, 'Juara PRESTASI'],
            'staff' => [760, 120, 4, 'Praktisi Muda'],
            'mitra' => [540, 95, 3, 'Pelajar Aktif'],
            'peserta' => [640, 110, 5, 'Duta Pengamanan Anak'],
            'humhub' => [310, 65, 2, 'Penjelajah'],
        ];
        foreach (User::all() as $u) {
            $p = $presets[$u->username] ?? [220, 45, 1, 'Pemula'];
            $lvl = GamificationService::levelInfo($p[0])['level'];
            DB::table('gamification_profiles')->updateOrInsert(
                ['user_id' => $u->id],
                [
                    'xp' => $p[0],
                    'coins' => $p[1],
                    'level' => $lvl,
                    'streak_days' => $p[2],
                    'best_streak' => max($p[2], $p[2] + 1),
                    'last_activity_date' => now()->subDay()->toDateString(),
                    'equipped_title' => $p[3],
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
            GamificationService::checkBadges($u);

            if (DB::table('gamification_xp_logs')->where('user_id', $u->id)->count() === 0) {
                DB::table('gamification_xp_logs')->insert([
                    ['user_id' => $u->id, 'xp_amount' => 120, 'coin_amount' => 40, 'source' => 'quiz', 'description' => 'Lulus kuis Pengamanan Anak Dasar (PRS-CSG-101)', 'created_at' => $now->copy()->subDays(2), 'updated_at' => $now->copy()->subDays(2)],
                    ['user_id' => $u->id, 'xp_amount' => 80, 'coin_amount' => 30, 'source' => 'module', 'description' => 'Menyelesaikan 2 modul Pendidikan dalam Situasi Darurat', 'created_at' => $now->copy()->subDay(), 'updated_at' => $now->copy()->subDay()],
                ]);
            }
        }
    }
}
