<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Cluster;
use App\Models\ClusterThread;
use App\Models\CommunityFeedback;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseModule;
use App\Models\HumhubTool;
use App\Models\MarketplaceItem;
use App\Models\Milestone;
use App\Models\Pathway;
use App\Models\PathwayStep;
use App\Models\QuizQuestion;
use App\Models\Region;
use App\Models\ResourceItem;
use App\Models\Sitrep;
use App\Models\SparkNotification;
use App\Models\ThreadReply;
use App\Models\User;
use App\Models\Webinar;
use App\Models\WebinarRegistration;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* ---------------- 1. DEMO RBAC USERS ---------------- */
        $admin = User::updateOrCreate(
            ['email' => 'admin@spark.local'],
            [
                'name' => 'Raka Pratama',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'organization' => 'Save the Children Indonesia — TDU & Ops Program',
                'initials' => 'RP',
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@spark.local'],
            [
                'name' => 'Nadia Kusuma',
                'password' => Hash::make('password'),
                'role' => 'key_user',
                'organization' => 'Tim Operasi Program & Kemanusiaan SCIDN',
                'initials' => 'NK',
            ]
        );

        $partner = User::updateOrCreate(
            ['email' => 'mitra@spark.local'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => 'partner',
                'organization' => 'Yayasan Sahabat Anak Nusantara (Mitra Dummy)',
                'initials' => 'BS',
            ]
        );

        $learner = User::updateOrCreate(
            ['email' => 'peserta@spark.local'],
            [
                'name' => 'Siti Rahma',
                'password' => Hash::make('password'),
                'role' => 'learner',
                'organization' => 'Relawan Komunitas (Akun Anonim)',
                'initials' => 'SR',
            ]
        );

        /* ---------------- 2. MILESTONES ---------------- */
        if (Milestone::count() === 0) {
            $milestones = [
                ['PRESTASI (LMS)', 'Persetujuan Mockup', '10 Feb 2027', 'active', 1],
                ['PRESTASI (LMS)', 'Fitur MVP & Uji Coba Internal', '9 Apr 2027', 'upcoming', 2],
                ['PRESTASI (LMS)', 'Persetujuan UAT', '14 Apr 2027', 'upcoming', 3],
                ['PRESTASI (LMS)', 'Pelatihan Pengguna & Admin', '23 Apr 2027', 'upcoming', 4],
                ['PRESTASI (LMS)', 'Go-Live Produksi SPARK', '30 Apr 2027', 'milestone', 5],
                ['PRESTASI (LMS)', 'Serah Terima & BAST', '25 Jun 2027', 'final', 6],
                ['HumHub', 'Persetujuan Mockup', '10 Mar 2027', 'active', 7],
                ['HumHub', 'Fitur MVP & Uji Coba Internal', '28 Mei 2027', 'upcoming', 8],
                ['HumHub', 'Persetujuan UAT', '2 Jun 2027', 'upcoming', 9],
                ['HumHub', 'Pelatihan Pengguna & Admin', '11 Jun 2027', 'upcoming', 10],
                ['HumHub', 'Go-Live Produksi SPARK', '17 Jun 2027', 'milestone', 11],
                ['HumHub', 'Serah Terima & BAST', '30 Jul 2027', 'final', 12],
            ];
            foreach ($milestones as [$hub, $phase, $date, $status, $ord]) {
                Milestone::create([
                    'hub' => $hub,
                    'phase' => $phase,
                    'target_date' => $date,
                    'status' => $status,
                    'sort_order' => $ord,
                ]);
            }
        }

        /* ---------------- 3. NOTIFICATIONS ---------------- */
        if (SparkNotification::count() === 0) {
            SparkNotification::insert([
                ['hub' => 'humhub', 'title' => 'SitRep Baru — Siaga Banjir Wilayah B', 'description' => 'Pembaruan kondisi posko pengungsian dan kebutuhan WASH telah diterbitkan.', 'is_read' => false, 'created_at' => now(), 'updated_at' => now()],
                ['hub' => 'prestasi', 'title' => 'Webinar Besok: Lokalisasi & MEAL', 'description' => 'Sesi dimulai pukul 09.30 WIB. Pastikan Anda telah mengunduh bahan bacaan.', 'is_read' => false, 'created_at' => now(), 'updated_at' => now()],
                ['hub' => 'humhub', 'title' => 'Listing Sumber Daya Disetujui', 'description' => 'Penawaran 120 Kit Kebersihan Keluarga siap dikoordinasikan antar mitra.', 'is_read' => false, 'created_at' => now(), 'updated_at' => now()],
                ['hub' => 'prestasi', 'title' => 'Sertifikat Tersedia untuk Diunduh', 'description' => 'Selamat! Anda memenuhi nilai kelulusan modul Pengamanan Anak Dasar.', 'is_read' => false, 'created_at' => now(), 'updated_at' => now()],
                ['hub' => 'prestasi', 'title' => 'Pengingat Jadwal UAT', 'description' => 'Data uji wajib menggunakan data dummy/anonim sesuai UU PDP No. 27/2022.', 'is_read' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        /* ---------------- 4. PRESTASI: COURSES ---------------- */
        $coursesData = [
            [
                'code' => 'PRS-CSG-101',
                'title' => 'Pengamanan Anak (Child Safeguarding) Dasar',
                'category' => 'Pengamanan Anak',
                'level' => 'Wajib • Pemula',
                'duration' => '3 Jam',
                'format' => 'Mandiri + Kuis',
                'gradient' => 'linear-gradient(135deg, #B61F14 0%, #DA291C 100%)',
                'summary' => 'Prinsip dasar perlindungan anak, kode etik staf dan mitra, pencegahan eksploitasi, serta alur pelaporan aman dalam setiap program SCIDN.',
                'modules' => [
                    ['1. Konsep & Kebijakan Pengamanan Anak', 'Video & Slide', '35 mnt', false, 'Menjelaskan definisi pengamanan anak (Child Safeguarding), tanggung jawab bersama staf dan mitra pelaksana, serta komitmen nol toleransi terhadap kekerasan dan eksploitasi anak.'],
                    ['2. Kode Etik & Interaksi Aman dengan Anak', 'Bacaan Mandiri', '40 mnt', false, 'Panduan praktis perilaku yang diperbolehkan dan dilarang selama kunjungan lapangan, dokumentasi foto/video, serta pengelolaan data pribadi anak sesuai UU No. 27/2022.'],
                    ['3. Mekanisme Pelaporan & Respons Insiden', 'Studi Kasus', '45 mnt', false, 'Langkah cepat melaporkan dugaan insiden dalam 24 jam melalui kanal rahasia yang ditunjuk, menjaga kerahasiaan pelapor, dan prinsip kepentingan terbaik anak.'],
                    ['4. Evaluasi Akhir & Sertifikasi', 'Kuis Penilaian', '20 mnt', true, 'Jawab 3 pertanyaan pilihan ganda. Nilai minimum kelulusan adalah 70% untuk menerbitkan sertifikat digital.'],
                ],
                'quiz' => [
                    ['Berapa prinsip utama dalam penggunaan data dan dokumentasi foto anak di program SCIDN?', ['Boleh dibagikan bebas jika menarik untuk laporan', 'Wajib mendapat persetujuan yang sah dan menjaga privasi/martabat anak', 'Cukup mencantumkan nama lengkap tanpa izin wali'], 1],
                    ['Apa langkah pertama saat menemukan indikasi pelanggaran pengamanan anak di lapangan?', ['Melakukan investigasi pribadi terlebih dahulu', 'Mengunggah ke grup media sosial untuk konfirmasi', 'Segera melaporkan melalui kanal resmi dan rahasia sesuai SOP SCIDN'], 2],
                    ['Siapa saja yang wajib mematuhi kebijakan Child Safeguarding?', ['Hanya staf penuh waktu', 'Staf, mitra pelaksana, konsultan, relawan, dan pihak terkait lainnya', 'Hanya tim Perlindungan Anak'], 1],
                ],
            ],
            [
                'code' => 'PRS-EIE-201',
                'title' => 'Pendidikan dalam Situasi Darurat (EiE)',
                'category' => 'Kemanusiaan',
                'level' => 'Menengah',
                'duration' => '4,5 Jam',
                'format' => 'Mandiri + Studi Kasus',
                'gradient' => 'linear-gradient(135deg, #0B3A67 0%, #0F5FA6 100%)',
                'summary' => 'Kerangka standar INEE, penyiapan Ruang Belajar Sementara (RBS), dukungan psikososial bagi peserta didik, dan keberlanjutan pembelajaran saat bencana.',
                'modules' => [
                    ['1. Standar Minimum INEE & Kesiapsiagaan', 'Video Pendek', '40 mnt', false, 'Ringkasan lima domain standar minimum INEE untuk memastikan akses pendidikan yang aman, bermartabat, dan setara selama keadaan darurat.'],
                    ['2. Perencanaan Ruang Belajar Sementara (RBS)', 'Panduan PDF', '50 mnt', false, 'Kriteria pemilihan lokasi aman, aksesibilitas inklusif, fasilitas WASH ramah anak, dan pelibatan komite sekolah/orang tua.'],
                    ['3. Dukungan Psikososial & Pembelajaran Fleksibel', 'Studi Kasus', '60 mnt', false, 'Strategi pembelajaran darurat untuk mengurangi stres pascabencana serta penyediaan modul belajar ringkas untuk anak di pengungsian.'],
                    ['4. Kuis Pemahaman & Sertifikat EiE', 'Kuis Penilaian', '20 mnt', true, 'Uji pemahaman mengenai penerapan standar EiE di lapangan. Nilai minimum kelulusan: 70%.'],
                ],
                'quiz' => [
                    ['Faktor utama dalam menentukan lokasi Ruang Belajar Sementara (RBS) adalah?', ['Dekat pusat perbelanjaan', 'Aman dari bahaya lanjutan, inklusif, dan mudah dijangkau anak', 'Memiliki lahan parkir luas'], 1],
                    ['Mengapa dukungan psikososial penting dalam respons pendidikan darurat?', ['Membantu anak memulihkan rasa aman dan kesiapan belajar', 'Menggantikan seluruh mata pelajaran wajib selamanya', 'Hanya dibutuhkan oleh guru senior'], 0],
                    ['Dokumen acuan global untuk standar kualitas pendidikan dalam darurat adalah?', ['INEE Minimum Standards', 'Standar ISO 9001 Manufaktur', 'Manual Akuntansi Komersial'], 0],
                ],
            ],
            [
                'code' => 'PRS-LOC-204',
                'title' => 'Penguatan Kapasitas Mitra & Manajemen Proposal',
                'category' => 'Lokalisasi & Kemitraan',
                'level' => 'Menengah',
                'duration' => '3,5 Jam',
                'format' => 'Jalur Mitra',
                'gradient' => 'linear-gradient(135deg, #0D7A66 0%, #159A80 100%)',
                'summary' => 'Membantu organisasi masyarakat sipil (CSO) dan mitra lokal memperkuat tata kelola program, penyusunan proposal berbasis bukti, dan pelaporan akuntabel.',
                'modules' => [
                    ['1. Agenda Lokalisasi & Kemitraan Setara', 'Video & Slide', '35 mnt', false, 'Bagaimana kolaborasi strategis antara SCIDN dan mitra lokal mendorong kepemimpinan lokal yang berkelanjutan dan berdampak jangka panjang.'],
                    ['2. Analisis Masalah & Kerangka Logis (Logframe)', 'Templat Kerja', '55 mnt', false, 'Penyusunan pohon masalah, indikator terukur (SMART), asumsi risiko, dan keterkaitan antara aktivitas, keluaran, dan hasil.'],
                    ['3. Tata Kelola Keuangan & Pelaporan Dampak', 'Bacaan Mandiri', '45 mnt', false, 'Praktik pencatatan transparan, kepatuhan anti-penipuan, dan pengarsipan bukti kegiatan secara tertib.'],
                    ['4. Kuis Akhir Penguatan Mitra', 'Kuis Penilaian', '20 mnt', true, 'Evaluasi kompetensi dasar penyusunan proposal dan pelaporan kemitraan.'],
                ],
                'quiz' => [
                    ['Indikator yang baik dalam kerangka logis harus memenuhi prinsip?', ['Umum dan sulit diukur', 'SMART (Spesifik, Terukur, Dapat Dicapai, Relevan, Berbatas Waktu)', 'Berdasarkan opini pribadi'], 1],
                    ['Tujuan utama agenda lokalisasi adalah?', ['Memusatkan seluruh keputusan di kantor pusat', 'Memperkuat kapasitas dan kepemimpinan aktor lokal dalam program', 'Mengurangi partisipasi masyarakat'], 1],
                    ['Prinsip utama dalam pelaporan keuangan mitra adalah?', ['Transparansi, akuntabilitas, dan bukti pendukung yang valid', 'Menggabungkan dana proyek dengan dana pribadi', 'Menyimpan kuitansi hanya jika diminta donor'], 0],
                ],
            ],
            [
                'code' => 'PRS-PDP-105',
                'title' => 'Perlindungan Data Pribadi (UU No. 27/2022) untuk Program',
                'category' => 'Tata Kelola & Digital',
                'level' => 'Pemula',
                'duration' => '2 Jam',
                'format' => 'Mandiri',
                'gradient' => 'linear-gradient(135deg, #4C1D95 0%, #6D28D9 100%)',
                'summary' => 'Penerapan praktis privasi sejak tahap desain (privacy by design), anonimisasi data penerima manfaat, dan kepatuhan pengumpulan data digital lapangan.',
                'modules' => [
                    ['1. Pokok-Pokok UU PDP No. 27/2022', 'Video & Infografis', '30 mnt', false, 'Pengenalan hak subjek data, data pribadi umum dan spesifik (termasuk data anak), serta prinsip minimisasi data.'],
                    ['2. Praktik Anonimisasi & Keamanan Perangkat', 'Panduan Praktis', '40 mnt', false, 'Cara memisahkan data identitas, penggunaan sandi kuat, enkripsi berkas, dan larangan menyimpan data sensitif di perangkat umum.'],
                    ['3. Kuis Kepatuhan Data Pribadi', 'Kuis Penilaian', '15 mnt', true, 'Evaluasi penerapan perlindungan data pribadi pada aktivitas program sehari-hari.'],
                ],
                'quiz' => [
                    ['Apa yang dimaksud prinsip minimisasi data?', ['Mengumpulkan sebanyak mungkin data cadangan', 'Hanya mengumpulkan data yang benar-benar diperlukan untuk tujuan sah program', 'Membagikan seluruh basis data ke publik'], 1],
                    ['Untuk pengujian dan UAT platform SPARK, jenis data apa yang wajib digunakan?', ['Data penerima manfaat asli', 'Data dummy atau anonim', 'Data finansial sensitif'], 1],
                    ['Data anak menurut UU PDP memerlukan perlindungan?', ['Khusus dan persetujuan dari orang tua/wali sesuai ketentuan', 'Tidak perlu izin', 'Boleh dijual untuk riset pasar'], 0],
                ],
            ],
            [
                'code' => 'PRS-MEL-302',
                'title' => 'MEAL Praktis: Pemantauan, Evaluasi, Akuntabilitas & Belajar',
                'category' => 'Lokalisasi & Kemitraan',
                'level' => 'Lanjutan',
                'duration' => '5 Jam',
                'format' => 'Mandiri + Lokakarya',
                'gradient' => 'linear-gradient(135deg, #B45309 0%, #D97706 100%)',
                'summary' => 'Merancang sistem pemantauan berbasis umpan balik komunitas, analisis pelajaran yang dipetik, dan penyajian data yang mudah dipahami pemangku kepentingan.',
                'modules' => [
                    ['1. Fondasi Sistem MEAL Terpadu', 'Video', '45 mnt', false, 'Keterkaitan antara perencanaan indikator, pengumpulan data lapangan, mekanisme umpan balik, dan pembelajaran organisasi.'],
                    ['2. Mekanisme Umpan Balik Ramah Anak & Komunitas', 'Studi Kasus', '55 mnt', false, 'Merancang saluran keluhan yang mudah diakses, aman, dan memiliki siklus tindak lanjut yang jelas.'],
                    ['3. Kuis Pemahaman MEAL', 'Kuis Penilaian', '20 mnt', true, 'Uji penerapan siklus pembelajaran dan akuntabilitas program.'],
                ],
                'quiz' => [
                    ['Huruf L dalam MEAL merujuk pada?', ['Logistik', 'Learning (Pembelajaran)', 'Lisensi'], 1],
                    ['Mekanisme umpan balik komunitas harus bersifat?', ['Aman, rahasia, mudah diakses, dan ditindaklanjuti', 'Hanya menerima pujian', 'Berbayar'], 0],
                    ['Kapan pelajaran yang dipetik (lessons learned) sebaiknya didokumentasikan?', ['Sepanjang siklus program, bukan hanya akhir proyek', 'Tidak perlu didokumentasikan', 'Hanya saat terjadi kegagalan besar'], 0],
                ],
            ],
            [
                'code' => 'PRS-WSH-112',
                'title' => 'Standar WASH & Kesehatan Anak di Pengungsian',
                'category' => 'Kemanusiaan',
                'level' => 'Menengah',
                'duration' => '3 Jam',
                'format' => 'Mandiri',
                'gradient' => 'linear-gradient(135deg, #0E7490 0%, #0891B2 100%)',
                'summary' => 'Pengenalan standar air bersih, sanitasi layak, promosi kebersihan tangan, dan kebutuhan higienitas ramah anak dan perempuan saat respons darurat.',
                'modules' => [
                    ['1. Standar Minimum Air & Sanitasi Darurat', 'Slide Interaktif', '40 mnt', false, 'Indikator cakupan air bersih per orang per hari dan rasio jamban aman di lokasi pengungsian.'],
                    ['2. Edukasi Kebersihan Ramah Anak', 'Video', '35 mnt', false, 'Pendekatan partisipatif untuk mendorong perilaku cuci tangan pakai sabun dan kebersihan lingkungan.'],
                    ['3. Kuis Standar WASH', 'Kuis Penilaian', '15 mnt', true, 'Penilaian akhir kompetensi dasar WASH respons darurat.'],
                ],
                'quiz' => [
                    ['Fasilitas sanitasi di pengungsian wajib memperhatikan aspek?', ['Keamanan, privasi, pencahayaan, dan akses inklusif', 'Biaya termurah tanpa sekat', 'Jarak sejauh mungkin dari posko'], 0],
                    ['Mengapa kit kebersihan keluarga perlu disesuaikan kebutuhan lokal?', ['Agar relevan, bermartabat, dan langsung bermanfaat', 'Agar lebih sulit didistribusikan', 'Hanya untuk kebutuhan formalitas'], 0],
                    ['Salah satu upaya paling efektif mencegah penyakit menular di posko adalah?', ['Cuci tangan pakai sabun dengan air mengalir', 'Menghindari edukasi masyarakat', 'Mengurangi jumlah titik air'], 0],
                ],
            ],
        ];

        $courseMap = [];
        foreach ($coursesData as $cd) {
            $course = Course::firstOrCreate(
                ['code' => $cd['code']],
                [
                    'title' => $cd['title'],
                    'category' => $cd['category'],
                    'level' => $cd['level'],
                    'duration' => $cd['duration'],
                    'format' => $cd['format'],
                    'gradient' => $cd['gradient'],
                    'summary' => $cd['summary'],
                    'certificate_enabled' => true,
                ]
            );
            $courseMap[$cd['code']] = $course;

            if ($course->modules()->count() === 0) {
                foreach ($cd['modules'] as $idx => [$mTitle, $mType, $mDur, $isQuiz, $mContent]) {
                    CourseModule::create([
                        'course_id' => $course->id,
                        'sort_order' => $idx + 1,
                        'title' => $mTitle,
                        'type' => $mType,
                        'duration' => $mDur,
                        'content' => $mContent,
                        'is_quiz' => $isQuiz,
                    ]);
                }
            }
            if ($course->quizQuestions()->count() === 0) {
                foreach ($cd['quiz'] as $idx => [$qText, $opts, $ans]) {
                    QuizQuestion::create([
                        'course_id' => $course->id,
                        'sort_order' => $idx + 1,
                        'question' => $qText,
                        'options' => $opts,
                        'correct_index' => $ans,
                    ]);
                }
            }
        }

        // Seed initial enrollments for demo admin user & other roles
        $csgMods = $courseMap['PRS-CSG-101']->modules()->pluck('id')->all();
        $eieMods = $courseMap['PRS-EIE-201']->modules()->take(2)->pluck('id')->all();
        $locMods = $courseMap['PRS-LOC-204']->modules()->take(1)->pluck('id')->all();

        foreach ([$admin, $staff, $partner, $learner] as $u) {
            CourseEnrollment::firstOrCreate(
                ['user_id' => $u->id, 'course_id' => $courseMap['PRS-CSG-101']->id],
                [
                    'completed_module_ids' => $csgMods,
                    'progress' => 100,
                    'quiz_score' => $u->id === $learner->id ? 100 : 93,
                    'quiz_passed' => true,
                    'certificate_number' => 'PRS/2027/PRS-CSG-101/00' . (140 + $u->id),
                    'bookmarked' => false,
                ]
            );
            CourseEnrollment::firstOrCreate(
                ['user_id' => $u->id, 'course_id' => $courseMap['PRS-EIE-201']->id],
                [
                    'completed_module_ids' => $eieMods,
                    'progress' => 50,
                    'quiz_score' => null,
                    'quiz_passed' => false,
                    'bookmarked' => true,
                ]
            );
        }
        CourseEnrollment::firstOrCreate(
            ['user_id' => $admin->id, 'course_id' => $courseMap['PRS-LOC-204']->id],
            [
                'completed_module_ids' => $locMods,
                'progress' => 25,
                'quiz_passed' => false,
                'bookmarked' => false,
            ]
        );
        CourseEnrollment::firstOrCreate(
            ['user_id' => $partner->id, 'course_id' => $courseMap['PRS-LOC-204']->id],
            [
                'completed_module_ids' => $locMods,
                'progress' => 50,
                'quiz_score' => 85,
                'quiz_passed' => false,
                'bookmarked' => false,
            ]
        );

        /* ---------------- 5. PATHWAYS ---------------- */
        if (Pathway::count() === 0) {
            $pw1 = Pathway::create([
                'title' => 'Jalur Penguatan Kapasitas Mitra Lokalisasi (Level Fondasi)',
                'audience' => 'Mitra Pelaksana & CSO Terpilih',
                'duration' => '± 12 Jam • 4 Tahap',
                'description' => 'Jalur terstruktur bagi mitra baru dalam agenda lokalisasi SCIDN untuk membangun fondasi kepatuhan, perlindungan anak, data pribadi, dan manajemen proposal.',
            ]);
            foreach ([
                ['Pengamanan Anak Dasar', 'done', '3 Jam', 'PRS-CSG-101'],
                ['Perlindungan Data Pribadi', 'in_progress', '2 Jam', 'PRS-PDP-105'],
                ['Manajemen Proposal & Kemitraan', 'in_progress', '3,5 Jam', 'PRS-LOC-204'],
                ['MEAL & Akuntabilitas Komunitas', 'locked', '3,5 Jam', 'PRS-MEL-302'],
            ] as $i => [$t, $st, $dur, $code]) {
                PathwayStep::create(['pathway_id' => $pw1->id, 'course_id' => $courseMap[$code]->id, 'sort_order' => $i + 1, 'title' => $t, 'status' => $st, 'duration' => $dur]);
            }

            $pw2 = Pathway::create([
                'title' => 'Jalur Kesiapsiagaan & Respons Kemanusiaan Cepat',
                'audience' => 'Tim Tanggap Darurat & Relawan Mitra',
                'duration' => '± 10,5 Jam • 3 Tahap',
                'description' => 'Mempersiapkan tim gabungan lintas wilayah dalam merespons keadaan darurat secara cepat sesuai standar CPMS, INEE, dan WASH.',
            ]);
            foreach ([
                ['Pengamanan Anak dalam Darurat', 'done', '3 Jam', 'PRS-CSG-101'],
                ['Pendidikan dalam Situasi Darurat', 'in_progress', '4,5 Jam', 'PRS-EIE-201'],
                ['Standar WASH & Kesehatan Anak', 'pending', '3 Jam', 'PRS-WSH-112'],
            ] as $i => [$t, $st, $dur, $code]) {
                PathwayStep::create(['pathway_id' => $pw2->id, 'course_id' => $courseMap[$code]->id, 'sort_order' => $i + 1, 'title' => $t, 'status' => $st, 'duration' => $dur]);
            }
        }

        /* ---------------- 6. WEBINARS ---------------- */
        if (Webinar::count() === 0) {
            $w1 = Webinar::create([
                'title' => 'Lokalisasi dalam Praktik: Pelajaran dari Kemitraan Wilayah Timur',
                'event_date' => '14 Januari 2027',
                'event_time' => '09.30 – 11.30 WIB',
                'speaker' => 'Tim Kemitraan & Perwakilan CSO (Dummy)',
                'type' => 'Webinar Mendatang',
                'capacity' => 120,
                'registered_count' => 78,
                'seats_label' => '78 / 120 terdaftar',
                'description' => 'Diskusi interaktif mengenai praktik terbaik kolaborasi setara, transfer kepemimpinan program, dan pembelajaran bersama dari implementasi tahun sebelumnya.',
            ]);
            WebinarRegistration::firstOrCreate(['webinar_id' => $w1->id, 'user_id' => $admin->id]);

            Webinar::create([
                'title' => 'Simulasi Koordinasi Ruang Belajar Sementara & Perlindungan Anak',
                'event_date' => '22 Januari 2027',
                'event_time' => '13.30 – 15.00 WIB',
                'speaker' => 'Spesialis EiE & CPiE SCIDN (Dummy)',
                'type' => 'Acara Virtual',
                'capacity' => 80,
                'registered_count' => 44,
                'seats_label' => '44 / 80 terdaftar',
                'description' => 'Sesi klinik praktis mengenai alur penyiapan RBS dalam 72 jam pertama pascabencana serta sinergi lintas HumHub dan PRESTASI.',
            ]);
            Webinar::create([
                'title' => 'Klinik Data Pribadi (UU PDP No. 27/2022) untuk Pengelola Program',
                'event_date' => '29 Januari 2027',
                'event_time' => '10.00 – 11.30 WIB',
                'speaker' => 'Unit Teknologi & Digital (TDU)',
                'type' => 'Webinar Mendatang',
                'capacity' => 100,
                'registered_count' => 61,
                'seats_label' => '61 / 100 terdaftar',
                'description' => 'Pembahasan contoh kasus anonimisasi survei, pengelolaan unggahan dokumen aman, dan penerapan kontrol akses berbasis peran.',
            ]);
            Webinar::create([
                'title' => 'Rekaman: Penyusunan Laporan Dampak Berbasis Bukti',
                'event_date' => '12 Desember 2026',
                'event_time' => 'Durasi 75 Menit',
                'speaker' => 'Tim MEAL Nasional (Dummy)',
                'type' => 'Rekaman Tersedia',
                'capacity' => 500,
                'registered_count' => 312,
                'seats_label' => '312 tayangan',
                'description' => 'Arsip sesi lokakarya mengenai visualisasi capaian indikator program dan cara mendokumentasikan lessons learned.',
            ]);
        }

        /* ---------------- 7. RESOURCES ---------------- */
        if (ResourceItem::count() === 0) {
            ResourceItem::insert([
                ['title' => 'Pelajaran yang Dipetik: Respons Gempa Wilayah A (2025)', 'type' => 'Lessons Learned', 'topic' => 'Kemanusiaan', 'year' => '2026', 'format' => 'PDF • 2,4 MB', 'summary' => 'Rangkuman temuan koordinasi klaster, efektivitas logistik kit pendidikan, dan rekomendasi peningkatan kecepatan kaji cepat.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Praktik Baik: Penguatan Komite Perlindungan Anak Desa', 'type' => 'Praktik Terbaik', 'topic' => 'Pengamanan Anak', 'year' => '2026', 'format' => 'PDF • 1,8 MB', 'summary' => 'Model pendampingan masyarakat yang berhasil memperkuat deteksi dini dan mekanisme rujukan ramah anak.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Toolkit Fasilitasi Lokakarya Mitra (Bahasa Indonesia)', 'type' => 'Panduan', 'topic' => 'Lokalisasi', 'year' => '2026', 'format' => 'DOCX/PDF • 3,1 MB', 'summary' => 'Kumpulan templat agenda, lembar refleksi, dan panduan fasilitator untuk pertemuan penilaian kemitraan.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Ringkasan Eksekutif: Inovasi Pembelajaran Mandiri Daring', 'type' => 'Lessons Learned', 'topic' => 'Tata Kelola & Digital', 'year' => '2025', 'format' => 'PDF • 1,5 MB', 'summary' => 'Evaluasi tingkat penyelesaian modul mandiri pada wilayah dengan konektivitas rendah dan strategi modul ringan.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Infografis Standar Dokumentasi & Persetujuan Etis Anak', 'type' => 'Praktik Terbaik', 'topic' => 'Pengamanan Anak', 'year' => '2026', 'format' => 'PNG/PDF • 1,2 MB', 'summary' => 'Daftar periksa visual cepat sebelum mengambil foto, video, atau kutipan cerita anak di lapangan.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Panduan Integrasi Pembelajaran & Kesiapsiagaan Bencana', 'type' => 'Panduan', 'topic' => 'Kemanusiaan', 'year' => '2026', 'format' => 'PDF • 2,9 MB', 'summary' => 'Menyelaraskan jalur sertifikasi PRESTASI dengan peran respons lapangan yang terdaftar di HumHub.', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        /* ---------------- 8. HUMHUB: REGIONS ---------------- */
        $regions = [
            ['reg-aceh', 'Wilayah Barat (Aceh — Dummy)', 112, 120, 'Waspada', '#D97706', '1.240 jiwa', '4 titik', '6 organisasi', 'Pemantauan curah hujan tinggi dan kesiapsiagaan posko logistik bersama mitra lokal.', 'Kit kebersihan keluarga, tenda ruang ramah anak.'],
            ['reg-jabar', 'Wilayah Jawa Barat (Dummy)', 280, 274, 'Siaga', '#EA580C', '3.480 jiwa', '9 titik', '11 organisasi', 'Koordinasi pemulihan sarana air bersih dan dukungan psikososial bagi 420 anak usia sekolah.', 'Modul belajar darurat, filter air bersih portabel.'],
            ['reg-sulteng', 'Wilayah Sulawesi Tengah (Dummy)', 472, 188, 'Tanggap Darurat', '#C81E1E', '5.820 jiwa', '14 titik', '15 organisasi', 'Banjir bandang melanda 3 kecamatan. Kaji cepat terpadu lintas klaster sedang berlangsung.', '200 Kit WASH, 3 Ruang Belajar Sementara, relawan CPiE.'],
            ['reg-ntt', 'Wilayah NTT / Kupang (Dummy)', 525, 318, 'Waspada', '#D97706', '980 jiwa', '2 titik', '5 organisasi', 'Antisipasi kekeringan musiman dan distribusi tandon air untuk sekolah dasar mitra.', 'Dukungan edukasi hemat air dan pemetaan sumber air.'],
            ['reg-papua', 'Wilayah Papua Pegunungan (Dummy)', 752, 222, 'Normal', '#0D7A66', '—', 'Posko Siaga', '4 organisasi', 'Tahap kesiapsiagaan rutin, simulasi komunikasi darurat, dan pembaruan daftar kontak mitra.', 'Pembaruan inventaris tahunan dan pelatihan staf baru.'],
        ];
        foreach ($regions as [$code, $name, $x, $y, $status, $color, $aff, $sh, $act, $sum, $needs]) {
            Region::firstOrCreate(['code' => $code], [
                'name' => $name, 'map_x' => $x, 'map_y' => $y, 'status' => $status, 'alert_color' => $color,
                'affected_label' => $aff, 'shelters_label' => $sh, 'active_actors_label' => $act, 'summary' => $sum, 'needs' => $needs,
            ]);
        }

        /* ---------------- 9. HUMHUB: SITREPS ---------------- */
        if (Sitrep::count() === 0) {
            Sitrep::insert([
                ['code' => 'SITREP-2027-014', 'title' => 'Respons Banjir Bandang — Wilayah Sulawesi Tengah (Simulasi)', 'region_name' => 'Wilayah Sulawesi Tengah', 'level' => 'Tanggap Darurat', 'cluster' => 'Lintas Klaster', 'affected' => '5.820 jiwa terdampak (1.640 anak)', 'author_name' => 'Tim Koordinasi Lapangan (Dummy)', 'summary' => 'Akses jalan utama di 2 desa terhambat. 14 posko sementara aktif dengan prioritas air bersih, sanitasi ramah anak, dan pendampingan psikososial.', 'actions' => 'Distribusi tahap awal 80 kit kebersihan, aktivasi forum koordinasi harian pukul 08.00 WIB, dan kaji cepat sekolah terdampak.', 'created_by' => $admin->id, 'created_at' => now()->subMinutes(45), 'updated_at' => now()->subMinutes(45)],
                ['code' => 'SITREP-2027-013', 'title' => 'Pembaruan Pemulihan Sarana WASH — Wilayah Jawa Barat (Simulasi)', 'region_name' => 'Wilayah Jawa Barat', 'level' => 'Siaga', 'cluster' => 'WASH', 'affected' => '3.480 jiwa terdampak', 'author_name' => 'Klaster WASH & Pendidikan (Dummy)', 'summary' => '6 dari 9 titik pengungsian telah mendapatkan suplai air bersih stabil. Perlu tambahan tangki portabel di 3 lokasi perbukitan.', 'actions' => 'Koordinasi peminjaman filter air melalui Pasar Digital Sumber Daya HumHub dan monitoring kualitas air mingguan.', 'created_by' => $staff->id, 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()],
                ['code' => 'SITREP-2027-012', 'title' => 'Peringatan Dini Curah Hujan Tinggi — Wilayah Barat', 'region_name' => 'Wilayah Barat (Aceh)', 'level' => 'Waspada', 'cluster' => 'Kesiapsiagaan', 'affected' => 'Potensi 1.240 jiwa', 'author_name' => 'Unit Kesiapsiagaan Bencana (Dummy)', 'summary' => 'Curah hujan diperkirakan meningkat dalam 5 hari ke depan. Posko siaga mitra lokal telah memeriksa stok perlengkapan darurat.', 'actions' => 'Pengecekan ulang daftar kontak darurat, validasi jalur evakuasi ramah anak, dan penyiagaan relawan.', 'created_by' => $staff->id, 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)],
                ['code' => 'SITREP-2027-011', 'title' => 'Laporan Kesiapsiagaan Kekeringan — Wilayah NTT', 'region_name' => 'Wilayah NTT', 'level' => 'Waspada', 'cluster' => 'Ketahanan & WASH', 'affected' => '980 jiwa', 'author_name' => 'Mitra Pelaksana Area Timur (Dummy)', 'summary' => 'Debit beberapa sumur komunitas menurun. Diperlukan koordinasi cadangan air bagi fasilitas pendidikan dasar.', 'actions' => 'Pemetaan titik air alternatif dan edukasi perilaku higienis bersama komite sekolah.', 'created_by' => $partner->id, 'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(4)],
            ]);
        }

        /* ---------------- 10. HUMHUB: MARKETPLACE ---------------- */
        if (MarketplaceItem::count() === 0) {
            MarketplaceItem::insert([
                ['type' => 'Permintaan', 'title' => '200 Paket Kit Kebersihan Keluarga (WASH)', 'category' => 'Logistik Bantuan', 'region_name' => 'Wilayah Sulawesi Tengah', 'qty' => '200 Paket', 'owner_name' => 'Klaster WASH Regional (Dummy)', 'status' => 'Terbuka', 'urgency' => 'Tinggi', 'notes' => 'Diperlukan untuk 5 posko pengungsian prioritas. Koordinasi penjemputan/pengiriman dilakukan di luar sistem (non-transaksi).', 'created_by' => $staff->id, 'created_at' => now(), 'updated_at' => now()],
                ['type' => 'Penawaran', 'title' => '120 Paket Kit Pendidikan Darurat & Mainan Ramah Anak', 'category' => 'Pendidikan & CPiE', 'region_name' => 'Gudang Transit Makassar (Dummy)', 'qty' => '120 Paket', 'owner_name' => 'Yayasan Sahabat Anak Nusantara', 'status' => 'Disetujui', 'urgency' => 'Sedang', 'notes' => 'Tersedia untuk dialokasikan ke mitra terverifikasi yang menjalankan Ruang Belajar Sementara.', 'created_by' => $partner->id, 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()],
                ['type' => 'Permintaan', 'title' => '3 Fasilitator Dukungan Psikososial Anak (CPiE)', 'category' => 'Personel & Relawan', 'region_name' => 'Wilayah Sulawesi Tengah', 'qty' => '3 Orang (14 hari)', 'owner_name' => 'Tim Perlindungan Anak SCIDN', 'status' => 'Terbuka', 'urgency' => 'Tinggi', 'notes' => 'Diutamakan yang telah menyelesaikan sertifikasi Pengamanan Anak Dasar di PRESTASI.', 'created_by' => $admin->id, 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()],
                ['type' => 'Penawaran', 'title' => '4 Unit Filter Air Bersih Portabel (Kapasitas Komunitas)', 'category' => 'Peralatan WASH', 'region_name' => 'Wilayah Jawa Barat', 'qty' => '4 Unit', 'owner_name' => 'Koalisi Air Bersih Lokal (Dummy)', 'status' => 'Tercocokkan', 'urgency' => 'Sedang', 'notes' => 'Telah terkoordinasi untuk peminjaman ke posko pemulihan tahap dua.', 'created_by' => $partner->id, 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)],
                ['type' => 'Penawaran', 'title' => 'Tenda Serbaguna Ruang Belajar Sementara (6x10 m)', 'category' => 'Hunian & RBS', 'region_name' => 'Gudang Regional Barat (Dummy)', 'qty' => '2 Unit', 'owner_name' => 'Forum Pengurangan Risiko Bencana', 'status' => 'Menunggu Review', 'urgency' => 'Rendah', 'notes' => 'Menunggu verifikasi Admin/Pengguna Utama sebelum dipublikasikan ke seluruh klaster.', 'created_by' => $partner->id, 'created_at' => now()->subDays(3), 'updated_at' => now()->subDays(3)],
            ]);
        }

        /* ---------------- 11. HUMHUB: TOOLS ---------------- */
        if (HumhubTool::count() === 0) {
            HumhubTool::insert([
                ['title' => 'SOP Kaji Cepat Kebutuhan (RHA) Lintas Klaster', 'standard' => 'Standar SCIDN', 'category' => 'Asesmen', 'version' => 'v2.3', 'format' => 'PDF • 1,9 MB', 'description' => 'Prosedur operasional pengumpulan data kebutuhan darurat 48 jam pertama dengan pendekatan ramah anak dan perlindungan data.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Ringkasan Standar CPMS (Perlindungan Anak Kemanusiaan)', 'standard' => 'CPMS 2019', 'category' => 'Perlindungan Anak', 'version' => 'v1.4', 'format' => 'PDF • 3,2 MB', 'description' => 'Referensi inti standar minimum perlindungan anak dalam aksi kemanusiaan untuk staf dan mitra pelaksana.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Daftar Periksa Kesiapan Ruang Ramah Anak (RRA)', 'standard' => 'Standar Klaster', 'category' => 'Perlindungan Anak', 'version' => 'v2.0', 'format' => 'DOCX • 680 KB', 'description' => 'Instrumen pemeriksaan keamanan lokasi, rasio fasilitator, dan keterlibatan komunitas.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Templat Laporan Situasi (SitRep) Standar SPARK', 'standard' => 'Standar SCIDN', 'category' => 'Pelaporan', 'version' => 'v1.1', 'format' => 'DOCX • 420 KB', 'description' => 'Format ringkas pelaporan kondisi darurat terstandar untuk publikasi di HumHub.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Panduan Standar Sphere: WASH & Nutrisi Darurat', 'standard' => 'Sphere Handbook', 'category' => 'WASH', 'version' => 'Edisi Adaptasi', 'format' => 'PDF • 4,1 MB', 'description' => 'Acuan kualitas layanan dasar air, sanitasi, promosi kebersihan, dan respons kemanusiaan bermartabat.', 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Checklist Keamanan Data & Anonimisasi Lapangan', 'standard' => 'UU PDP 27/2022', 'category' => 'Keamanan Data', 'version' => 'v1.0', 'format' => 'PDF • 910 KB', 'description' => 'Panduan cepat memastikan tidak ada data pribadi anak atau penerima manfaat terbuka pada formulir darurat.', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        /* ---------------- 12. HUMHUB: CLUSTERS & THREADS ---------------- */
        if (Cluster::count() === 0) {
            $c1 = Cluster::create(['name' => 'Klaster Perlindungan Anak (CPiE)', 'lead' => 'Tim Perlindungan Anak SCIDN', 'members_count' => 28, 'next_meeting' => 'Kamis, 08.00 WIB', 'topic' => 'Pemetaan ruang ramah anak & alur rujukan darurat.']);
            $c2 = Cluster::create(['name' => 'Klaster Pendidikan dalam Darurat (EiE)', 'lead' => 'Koordinator Pendidikan Regional', 'members_count' => 34, 'next_meeting' => 'Kamis, 10.00 WIB', 'topic' => 'Pemenuhan RBS & distribusi kit belajar tahap awal.']);
            $c3 = Cluster::create(['name' => 'Klaster WASH & Kesehatan', 'lead' => 'Forum Mitra WASH (Dummy)', 'members_count' => 22, 'next_meeting' => 'Jumat, 09.00 WIB', 'topic' => 'Sinkronisasi filter air dan kit kebersihan keluarga.']);
            Cluster::create(['name' => 'Forum Lokalisasi & Kesiapsiagaan CSO', 'lead' => 'Perwakilan Mitra Lokal', 'members_count' => 41, 'next_meeting' => 'Senin, 13.30 WIB', 'topic' => 'Integrasi kesiapsiagaan komunitas dan jalur pelatihan PRESTASI.']);

            $t1 = ClusterThread::create([
                'cluster_id' => $c1->id,
                'author_name' => 'Nadia Kusuma (Pengguna Utama)',
                'title' => 'Sinkronisasi jadwal shift fasilitator Ruang Ramah Anak — Wilayah Sulawesi Tengah',
                'body' => 'Rekan mitra yang memiliki relawan tersertifikasi Pengamanan Anak Dasar mohon bantu konfirmasi ketersediaan untuk rotasi minggu depan (14 hari). Format daftar menggunakan kode anonim.',
            ]);
            ThreadReply::create(['thread_id' => $t1->id, 'author_name' => 'Budi Santoso (Mitra Pelaksana)', 'body' => 'Tim kami siap mendukung 2 fasilitator mulai Senin. Keduanya telah lulus kursus PRS-CSG-101 di PRESTASI.']);

            $t2 = ClusterThread::create([
                'cluster_id' => $c3->id,
                'author_name' => 'Raka Pratama (Admin SCIDN)',
                'title' => 'Konfirmasi distribusi 120 kit kebersihan dari gudang transit',
                'body' => 'Mohon mitra penerima memastikan titik serah terima di posko kecamatan sesuai SitRep-2027-014. Pencatatan pengiriman tetap menggunakan berita acara manual di luar modul pasar digital.',
            ]);
            ThreadReply::create(['thread_id' => $t2->id, 'author_name' => 'Tim Mitra WASH Regional', 'body' => 'Terkonfirmasi. Titik penerima telah disiapkan di Posko 2 dan Posko 5.']);
        }

        /* ---------------- 13. COMMUNITY FEEDBACK ---------------- */
        if (CommunityFeedback::count() === 0) {
            CommunityFeedback::insert([
                ['region_name' => 'Wilayah Sulawesi Tengah', 'category' => 'Fasilitas Anak', 'status' => 'Ditindaklanjuti', 'note' => 'Usulan penambahan penerangan tenaga surya di jalur menuju jamban posko agar lebih aman bagi anak di malam hari.', 'source_label' => 'Perwakilan Komunitas (Anonim)', 'created_at' => now(), 'updated_at' => now()],
                ['region_name' => 'Wilayah Jawa Barat', 'category' => 'Pendidikan', 'status' => 'Diterima', 'note' => 'Orang tua mengharapkan jadwal belajar tambahan sore hari untuk siswa kelas akhir yang terdampak banjir.', 'source_label' => 'Komite Sekolah (Anonim)', 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)],
                ['region_name' => 'Wilayah Barat (Aceh)', 'category' => 'Informasi Darurat', 'status' => 'Selesai', 'note' => 'Permintaan poster peringatan dini dengan bahasa lokal yang mudah dipahami lansia dan anak-anak.', 'source_label' => 'Relawan Desa (Anonim)', 'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(4)],
            ]);
        }

        /* ---------------- 14. AUDIT LOGS ---------------- */
        if (AuditLog::count() === 0) {
            AuditLog::record($admin, 'HumHub', 'Menerbitkan SITREP-2027-014 setelah tinjauan anonimisasi data.');
            AuditLog::record($staff, 'HumHub', 'Menyetujui listing pasar digital (120 Kit Pendidikan Darurat).');
            AuditLog::record($learner, 'PRESTASI', 'Menyelesaikan kuis PRS-CSG-101 dengan skor 100% — sertifikat diterbitkan.');
            AuditLog::record($admin, 'PRESTASI', 'Memvalidasi basis data MySQL spark_db & kepatuhan data dummy/anonim.');
        }

        $this->call([
            ExpansionSeeder::class,
            AuthUsersSeeder::class,
            GamificationSeeder::class,
            HumhubSuperAppSeeder::class,
            QuizGameSeeder::class,
        ]);
    }
}
