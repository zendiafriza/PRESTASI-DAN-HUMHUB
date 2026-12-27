<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExpansionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        /* ---------------- 1. HUMHUB v15: 9 RESPONSE UNITS ---------------- */
        if (DB::table('response_units')->count() === 0) {
            $units = [
                ['KES', '🩺', 'Kesehatan', 'Unit Kesehatan Darurat', 'Emergency Health Unit', 'Aktif', 70, 3200000000, 3, 'Pos kesehatan dan klinik bergerak, layanan kesehatan ibu & anak, MISP kesehatan reproduksi, MHPSS, serta surveilans penyakit.', 'Sphere (Kesehatan), MISP, Pedoman IASC MHPSS', ['Klinik bergerak & pos kesehatan', 'Kesehatan ibu & bayi baru lahir', 'Imunisasi rutin & kejar', 'Surveilans wabah & MHPSS'], ['M' => 'Klinik bergerak dan tim imunisasi keliling', 'T' => 'Pos kesehatan sementara dan ruang laktasi', 'D' => 'Telekonsultasi dan pesan kesehatan WhatsApp'], [['Konsultasi di pos kesehatan', 6000, 2310], ['Ibu hamil mendapat ANC', 400, 148]], ['NGO' => 40, 'Univ' => 25, 'Startup' => 15, 'Kom' => 20], ['NGO' => 'pos kesehatan komunitas', 'Univ' => 'relawan klinis & surveilans', 'Startup' => 'telemedisin & rujukan', 'Kom' => 'kader promosi kesehatan'], 'Koordinator unit, dokter, bidan, perawat, MHPSS, logistik medis', null],
                ['GIZ', '🍲', 'Gizi', 'Unit Gizi Darurat', 'Emergency Nutrition Unit', 'Aktif', 65, 1400000000, 2, 'Skrining & penanganan gizi buruk berbasis komunitas, PMBA darurat, konseling laktasi, dan dapur umum bergizi.', 'Sphere (Gizi), PGBM/CMAM, IYCF-E', ['Skrining LILA & rujukan', 'Konseling PMBA & ruang laktasi', 'Dapur umum bergizi', 'Survei gizi SMART'], ['M' => 'Tim skrining LILA keliling desa', 'T' => 'Pos gizi dan dapur umum bergizi', 'D' => 'Konseling PMBA jarak jauh & pengingat jadwal'], [['Balita terskrining LILA', 3000, 1120], ['Ibu menerima konseling PMBA', 800, 260]], ['NGO' => 30, 'Univ' => 20, 'Startup' => 10, 'Kom' => 40], ['NGO' => 'layanan gizi komunitas', 'Univ' => 'survei & analisis gizi', 'Startup' => 'pencatatan skrining digital', 'Kom' => 'kader posyandu & dapur umum'], 'Koordinator gizi, ahli gizi, konselor laktasi, petugas data', null],
                ['WASH', '🚰', 'Air & Sanitasi', 'Unit Air, Sanitasi & Higiene Darurat', 'Emergency WASH Unit', 'Aktif', 65, 1800000000, 3, 'Penyediaan air bersih, jamban darurat aman & inklusif, kit higiene/kebersihan menstruasi, dan promosi higiene.', 'Sphere (WASH), Standar Kemenkes', ['Pengolahan air bersih', 'Jamban darurat & limbah', 'Kit higiene & menstruasi', 'WASH sekolah tahan iklim'], ['M' => 'Truk air bersih & promotor higiene keliling', 'T' => 'Titik air, jamban darurat & cuci tangan', 'D' => 'Pesan higiene WhatsApp & lapor fasilitas rusak'], [['Orang dapat air bersih ≥15 L/hari', 5000, 2100], ['Jamban darurat berfungsi', 120, 46]], ['NGO' => 35, 'Univ' => 15, 'Startup' => 15, 'Kom' => 35], ['NGO' => 'layanan air & sanitasi', 'Univ' => 'uji kualitas air & rekayasa', 'Startup' => 'sensor air & pemetaan', 'Kom' => 'kader kesehatan lingkungan'], 'Koordinator WASH, teknisi air, ahli sanitasi, promotor higiene', 'Jamban & titik air terpisah, berpenerangan, berkunci dari dalam, dan ramah disabilitas.'],
                ['PDD', '📚', 'Pendidikan', 'Unit Pendidikan Darurat', 'Emergency Education Unit', 'Aktif', 65, 2100000000, 3, 'Ruang belajar sementara, kit belajar siswa, pelatihan guru psikososial, pembelajaran sosial-emosional & sekolah aman.', 'INEE Minimum Standards, SPAB', ['Ruang belajar sementara', 'Kit belajar siswa & guru', 'Pelatihan psikososial guru', 'Kampanye kembali ke sekolah'], ['M' => 'Guru keliling & perpustakaan bergerak', 'T' => 'Ruang belajar sementara (RBS)', 'D' => 'Materi belajar luring ponsel & radio'], [['Anak kembali belajar', 2500, 960], ['Guru terlatih dukungan psikososial', 120, 54]], ['NGO' => 30, 'Univ' => 25, 'Startup' => 15, 'Kom' => 30], ['NGO' => 'pendampingan sekolah', 'Univ' => 'fakultas keguruan & modul', 'Startup' => 'pembelajaran digital luring', 'Kom' => 'guru relawan & komite sekolah'], 'Koordinator pendidikan, fasilitator guru, pendamping psikososial', null],
                ['PA', '🧸', 'Perlindungan Anak', 'Unit Perlindungan Anak Darurat', 'Emergency Child Protection Unit', 'Aktif', 75, 1600000000, 3, 'Ruang ramah anak, manajemen kasus, penelusuran & penyatuan keluarga, pencegahan kekerasan, keamanan digital & PSEA.', 'CPMS, Safeguarding & PSEA', ['Ruang ramah anak (RRA)', 'Manajemen kasus & rujukan', 'Keluarga aman & anti-perundungan', 'Keamanan digital anak & PSEA'], ['M' => 'Tim perlindungan anak keliling', 'T' => 'Ruang ramah anak', 'D' => 'Pengaduan/konseling daring & edukasi aman'], [['Anak mengakses ruang ramah anak', 1500, 610], ['Kasus ditangani sesuai SOP', 120, 41]], ['NGO' => 45, 'Univ' => 20, 'Startup' => 10, 'Kom' => 25], ['NGO' => 'layanan kasus terlatih', 'Univ' => 'supervisi klinis psikologi', 'Startup' => 'sistem kasus terenkripsi', 'Kom' => 'fasilitator RRA'], 'Koordinator PA, pekerja kasus, fasilitator RRA, safeguarding', 'Data kasus anak tetap di ruang data terenkripsi; hanya angka agregat naik ke donor.'],
                ['LVH', '💼', 'Penghidupan', 'Unit Penghidupan Darurat', 'Emergency Livelihood Unit', 'Siaga', 60, 900000000, 1, 'Bantuan tunai/e-voucer, pemulihan usaha mikro, padat karya tunai, pertanian/perikanan, dan ekonomi kaum muda.', 'Sphere, MERS, Panduan CALP', ['Bantuan tunai & e-voucer', 'Pemulihan usaha mikro', 'Padat karya tunai', 'Analisis pasar cepat'], ['M' => 'Tim pendaftaran bantuan tunai keliling', 'T' => 'Pos layanan usaha & padat karya', 'D' => 'Bantuan tunai digital & kelas usaha daring'], [['Rumah tangga menerima tunai', 1200, 320], ['Usaha mikro kembali beroperasi', 300, 65]], ['NGO' => 25, 'Univ' => 15, 'Startup' => 30, 'Kom' => 30], ['NGO' => 'pendampingan usaha', 'Univ' => 'analisis pasar & ekonomi', 'Startup' => 'distribusi tunai digital', 'Kom' => 'koperasi & BUMDes'], 'Koordinator penghidupan, petugas tunai, analis pasar, keuangan', null],
                ['KON', '🏗️', 'Konstruksi', 'Unit Konstruksi Darurat', 'Emergency Construction Unit', 'Aktif', 60, 2600000000, 2, 'Hunian darurat/sementara, ruang belajar sementara, perbaikan sekolah aman, dan penilaian kerusakan bangunan.', 'Sphere (Hunian), Build Back Safer, SNI', ['Shelter kit & huntara', 'Pembangunan RBS', 'Penilaian kerusakan sekolah', 'Konstruksi adaptif iklim'], ['M' => 'Tim penilai kerusakan keliling', 'T' => 'Hunian sementara & RBS', 'D' => 'Panduan bangun aman video & konsultasi'], [['Keluarga di hunian layak', 500, 210], ['RBS berdiri', 20, 7]], ['NGO' => 25, 'Univ' => 20, 'Startup' => 15, 'Kom' => 40], ['NGO' => 'program hunian & WASH', 'Univ' => 'desain teknik sipil', 'Startup' => 'konstruksi modular', 'Kom' => 'tukang lokal & gotong royong'], 'Koordinator konstruksi, insinyur sipil, ahli WASH, pengawas', null],
                ['KLS', '🧭', 'Klaster Pendidikan', 'Unit Klaster & Koordinasi Pendidikan', 'Education Cluster & Coordination Unit', 'Aktif', 75, 800000000, 3, 'Ko-koordinasi klaster bersama dinas pendidikan: pemetaan 4W/5W, asesmen bersama (JENA), dan advokasi.', 'Global Education Cluster, INEE MS', ['Sekretariat & rapat klaster', 'Pemetaan 4W/5W', 'Asesmen JENA bersama', 'Advokasi sumber daya'], ['M' => 'Tim koordinasi ke kabupaten terdampak', 'T' => 'Sekretariat klaster di hub', 'D' => 'Dasbor 4W/5W & grup koordinasi daring'], [['Mitra melapor 4W/5W', 40, 23], ['Celah layanan tertutup', 15, 6]], ['NGO' => 35, 'Univ' => 30, 'Startup' => 20, 'Kom' => 15], ['NGO' => 'fokal klaster daerah', 'Univ' => 'riset kebijakan', 'Startup' => 'dasbor informasi', 'Kom' => 'forum guru & komite sekolah'], 'Koordinator klaster, manajemen informasi, advokasi', null],
                ['MEAL', '📊', 'Asesmen & MEAL', 'Tim Asesmen, Monitoring & Evaluasi', 'Assessment, M&E Team', 'Aktif', 70, 900000000, 4, 'Asesmen cepat 72 jam, kajian risiko & peringatan dini, pemantauan indikator semua unit, umpan balik, & evaluasi independen.', 'CHS, MIRA, OECD-DAC', ['Asesmen cepat 72 jam', 'Pemantauan indikator lintas unit', 'Umpan balik & pengaduan', 'Evaluasi akhir independen'], ['M' => 'Enumerator keliling', 'T' => 'Meja umpan balik di lokasi', 'D' => 'Survei digital, hotline & SMS'], [['Laporan asesmen tepat waktu', 6, 4], ['Umpan balik ditindaklanjuti ≤7 hari (%)', 90, 78]], ['NGO' => 25, 'Univ' => 40, 'Startup' => 20, 'Kom' => 15], ['NGO' => 'enumerator lokal', 'Univ' => 'evaluasi independen', 'Startup' => 'data digital', 'Kom' => 'pemantau komunitas'], 'Koordinator MEAL, enumerator, analis data, akuntabilitas', 'Evaluasi akhir dilakukan pihak independen di luar tim pelaksana program.'],
            ];
            foreach ($units as $u) {
                DB::table('response_units')->insert([
                    'code' => $u[0], 'icon' => $u[1], 'short_name' => $u[2], 'name' => $u[3], 'english_name' => $u[4],
                    'status' => $u[5], 'self_pct' => $u[6], 'budget_idr' => $u[7], 'active_provinces' => $u[8],
                    'description' => $u[9], 'standards' => $u[10], 'activities' => json_encode($u[11]),
                    'modalities' => json_encode($u[12]), 'indicators' => json_encode($u[13]),
                    'ip_mix' => json_encode($u[14]), 'ip_roles' => json_encode($u[15]),
                    'team_info' => $u[16], 'note' => $u[17], 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        if (DB::table('hub_nodes')->count() === 0) {
            $hubs = [
                ['JKT', 'Jakarta', 0, 'Tingkat 1 (Super Hub)', 106.85, -6.20, 'National Humanitarian HQ', 'Nasional + koordinasi Kalimantan', 'Komando nasional, strategi, donor, kebijakan, pengadaan nasional, surge & QA.', 10, 14, 6],
                ['MDN', 'Medan', 0, 'Tingkat 1 (Hub Utama)', 98.67, 3.59, 'Hub Utama Sumatra', 'Aceh sampai Lampung', 'Jaringan mitra & titik stok maju terpilih.', 10, 9, 4],
                ['MKS', 'Makassar', 0, 'Tingkat 1 (Hub Utama)', 119.43, -5.15, 'Hub Utama Indonesia Timur', 'Sulawesi, Maluku, NTT, NTB', 'Konsolidasi logistik, deployment mitra, akses kepulauan.', 11, 10, 4],
                ['SBY', 'Surabaya', 1, 'Tingkat 2 (Hub Utama)', 112.75, -7.25, 'Hub Jawa & Bali', 'Jawa, Bali, alternatif NTT/NTB', 'Gerbang logistik alternatif dan dukungan teknis.', 6, 8, 3],
                ['MND', 'Manado', 1, 'Tingkat 2 (Subregional)', 124.84, 1.47, 'Subregional Utara', 'Sulut, Gorontalo, Maluku Utara', 'Akses kepulauan & kesiapan vendor lokal.', 3, 4, 2],
                ['SRG', 'Sorong', 1, 'Tingkat 2 (Subregional)', 131.26, -0.88, 'Subregional Papua Barat', 'Papua Barat & Barat Daya', 'Simpul logistik awal wilayah barat Papua.', 2, 3, 2],
                ['JPR', 'Jayapura', 1, 'Tingkat 2 (Hub Utama)', 140.72, -2.53, 'Subregional Papua', 'Papua & Papua Selatan', 'Koordinasi & antarmuka logistik udara/laut.', 4, 5, 2],
                ['TMK', 'Timika', 3, 'Tingkat 3 (Usulan)', 136.89, -4.55, 'Basis Operasi Maju', 'Papua Tengah & Pegunungan', 'Jejak kecil; naik status sesuai data aktivasi & akses udara.', 2, 2, 1],
                ['BTJ', 'Banda Aceh', 2, 'Hub Pendukung', 95.32, 5.55, 'Hub Pendukung', 'Aceh', 'Titik koordinasi & stok siaga daerah.', 1, 4, 2],
                ['PDG', 'Padang', 2, 'Hub Pendukung', 100.35, -0.95, 'Hub Pendukung', 'Sumatera Barat', 'Titik koordinasi & stok siaga daerah.', 1, 3, 2],
                ['PKU', 'Pekanbaru', 2, 'Hub Pendukung', 101.45, 0.51, 'Hub Pendukung', 'Riau', 'Titik koordinasi & stok siaga daerah.', 1, 2, 1],
                ['PLM', 'Palembang', 2, 'Hub Pendukung', 104.76, -2.98, 'Hub Pendukung', 'Sumatera Selatan', 'Titik koordinasi & stok siaga daerah.', 1, 3, 2],
                ['NBX', 'Nabire', 2, 'Hub Pendukung', 135.50, -3.37, 'Hub Pendukung', 'Papua Tengah', 'Titik koordinasi & stok siaga daerah.', 1, 2, 1],
                ['MKW', 'Manokwari', 2, 'Hub Pendukung', 134.06, -0.86, 'Hub Pendukung', 'Papua Barat', 'Titik koordinasi & stok siaga daerah.', 1, 2, 1],
            ];
            foreach ($hubs as $h) {
                DB::table('hub_nodes')->insert([
                    'code' => $h[0], 'name' => $h[1], 'tier' => $h[2], 'tier_label' => $h[3],
                    'lon' => $h[4], 'lat' => $h[5], 'role_title' => $h[6], 'coverage' => $h[7],
                    'functions' => $h[8], 'provinces_count' => $h[9], 'partners_count' => $h[10], 'vendors_count' => $h[11],
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        if (DB::table('er_signals')->count() === 0) {
            DB::table('er_signals')->insert([
                ['code' => 'SIG-041', 'province' => 'Sumatera Utara', 'hazard' => 'Banjir dan longsor', 'affected' => 42000, 'displaced' => 12000, 'schools_damaged' => true, 'gov_declaration' => true, 'capacity_gap' => 2, 'funding_ready' => true, 'status' => 'Menunggu Triage', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'SIG-042', 'province' => 'Aceh', 'hazard' => 'Banjir', 'affected' => 6000, 'displaced' => 900, 'schools_damaged' => false, 'gov_declaration' => true, 'capacity_gap' => 1, 'funding_ready' => true, 'status' => 'Menunggu Triage', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'SIG-043', 'province' => 'Nusa Tenggara Timur', 'hazard' => 'Gempa', 'affected' => 1200, 'displaced' => 150, 'schools_damaged' => false, 'gov_declaration' => false, 'capacity_gap' => 0, 'funding_ready' => true, 'status' => 'Menunggu Triage', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'SIG-044', 'province' => 'Maluku Utara', 'hazard' => 'Erupsi', 'affected' => 9000, 'displaced' => 2500, 'schools_damaged' => true, 'gov_declaration' => true, 'capacity_gap' => 1, 'funding_ready' => true, 'status' => 'Alert Terbit', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('er_declarations')->count() === 0) {
            DB::table('er_declarations')->insert([
                [
                    'code' => 'ER-2026-002',
                    'signal_code' => 'SIG-044',
                    'province' => 'Sulawesi Tengah',
                    'hazard' => 'Banjir bandang',
                    'scale' => 'Penuh',
                    'partner_pct' => 35,
                    'partner_hubs' => 3,
                    'day_zero' => now()->subDays(12)->toDateString(),
                    'units' => json_encode(['KES', 'WASH', 'PDD', 'PA', 'KLS', 'MEAL']),
                    'readiness_checks' => json_encode([
                        'kode_hub' => true, 'day_zero' => true, 'jna_bnpb' => true,
                        'kontak' => true, 'mitra_porsi' => true, 'due_diligence' => true,
                        'keamanan' => false, 'vendor_harga' => false, 'kurs_usd' => true,
                    ]),
                    'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }

        if (DB::table('hh_economy_items')->count() === 0) {
            DB::table('hh_economy_items')->insert([
                ['code' => 'k1', 'unit_code' => 'KES', 'item_type' => 'P', 'icon' => '🎒', 'name' => 'Tas Siaga Keluarga', 'price_idr' => 425000, 'weight_kg' => 4, 'per_unit' => 'tas', 'segments' => 'NIP', 'lead_time' => '2–4 hari', 'vendor_name' => 'UD Aceh Sehat Mandiri (contoh)', 'vendor_verified' => true, 'description' => 'Isi 3 hari: senter, radio, P3K dasar, masker, kantong dokumen kedap air.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'w1', 'unit_code' => 'WASH', 'item_type' => 'P', 'icon' => '🧼', 'name' => 'Kit Higiene Keluarga', 'price_idr' => 185000, 'weight_kg' => 3, 'per_unit' => 'kit', 'segments' => 'NIP', 'lead_time' => '2–4 hari', 'vendor_name' => 'Koperasi Air Bersih Sumatera', 'vendor_verified' => true, 'description' => 'Sabun, sikat & pasta gigi, pembalut, handuk, ember bertutup.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'p1', 'unit_code' => 'PDD', 'item_type' => 'P', 'icon' => '📚', 'name' => 'Kit Belajar Darurat Siswa', 'price_idr' => 6800000, 'weight_kg' => 30, 'per_unit' => 'paket 40 siswa', 'segments' => 'NIP', 'lead_time' => '5–7 hari', 'vendor_name' => 'CV Medan Logistik Kemanusiaan', 'vendor_verified' => true, 'description' => 'Tas, alat tulis, buku, papan tulis kecil, panduan guru.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'a1', 'unit_code' => 'PA', 'item_type' => 'P', 'icon' => '🧸', 'name' => 'Kit Ruang Ramah Anak', 'price_idr' => 9500000, 'weight_kg' => 35, 'per_unit' => 'kit 50 anak', 'segments' => 'NIP', 'lead_time' => '5–7 hari', 'vendor_name' => 'PT Hub Siaga Mandiri', 'vendor_verified' => true, 'description' => 'Permainan edukatif, alat seni, tikar, panduan fasilitator.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'k4', 'unit_code' => 'KES', 'item_type' => 'L', 'icon' => '🧠', 'name' => 'Pelatihan Pertolongan Pertama Psikologis (PFA)', 'price_idr' => 3500000, 'weight_kg' => 0, 'per_unit' => 'angkatan (25 org)', 'segments' => 'NIP', 'lead_time' => 'jadwal 7 hari', 'vendor_name' => 'Lembaga Pelatihan Tangguh', 'vendor_verified' => true, 'description' => '1 hari, fasilitator tersertifikasi, mengacu IASC MHPSS.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'a2', 'unit_code' => 'PA', 'item_type' => 'L', 'icon' => '🛡️', 'name' => 'Pelatihan Safeguarding & PSEA Organisasi', 'price_idr' => 5000000, 'weight_kg' => 0, 'per_unit' => 'angkatan (25 org)', 'segments' => 'NIP', 'lead_time' => 'jadwal 7 hari', 'vendor_name' => 'Lembaga Pelatihan Tangguh', 'vendor_verified' => true, 'description' => 'Kebijakan, kode etik, mekanisme lapor, dan tindak lanjut.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'm1', 'unit_code' => 'MEAL', 'item_type' => 'J', 'icon' => '🔎', 'name' => 'Asesmen Cepat Multisektor 72 Jam', 'price_idr' => 55000000, 'weight_kg' => 0, 'per_unit' => 'asesmen', 'segments' => 'NI', 'lead_time' => 'mobilisasi 24 jam', 'vendor_name' => 'Konsultan Asesmen Nusantara', 'vendor_verified' => true, 'description' => 'Tim asesmen, kuesioner terstandar, laporan awal 72 jam.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'w4', 'unit_code' => 'WASH', 'item_type' => 'J', 'icon' => '🚚', 'name' => 'Pengiriman Air Bersih Truk Tangki', 'price_idr' => 2800000, 'weight_kg' => 0, 'per_unit' => '5.000 liter', 'segments' => 'NI', 'lead_time' => 'mobilisasi 24 jam', 'vendor_name' => 'Koperasi Air Bersih Sumatera', 'vendor_verified' => true, 'description' => 'Termasuk klorinasi dan uji sisa klor di titik distribusi.', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'c2', 'unit_code' => 'KON', 'item_type' => 'P', 'icon' => '💧', 'name' => 'Filter Air Keluarga Portabel', 'price_idr' => 780000, 'weight_kg' => 3, 'per_unit' => 'unit', 'segments' => 'NIP', 'lead_time' => '2–4 hari', 'vendor_name' => 'Koperasi Air Bersih Sumatera', 'vendor_verified' => true, 'description' => 'Untuk air keruh; kapasitas harian satu keluarga.', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        /* ---------------- 3. PRESTASI v5 ---------------- */
        if (DB::table('competency_assessments')->count() === 0) {
            $users = DB::table('users')->get();
            $domains = [
                'Safeguarding' => [3, 4],
                'GEDSI' => [2, 3],
                'SDM & Human Capital' => [2, 3],
                'Keuangan' => [2, 3],
                'Rantai Pasok' => [1, 2],
                'Tata Kelola' => [3, 4],
                'Mobilisasi Komunitas' => [3, 4],
                'Komunikasi & Branding' => [2, 3],
                'Advokasi & Kampanye' => [2, 3],
                'Penggalangan Dana' => [1, 2],
            ];
            foreach ($users as $u) {
                foreach ($domains as $d => [$lvl, $mat]) {
                    DB::table('competency_assessments')->insert([
                        'user_id' => $u->id, 'domain' => $d, 'self_level' => $lvl, 'org_maturity' => $mat,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        }

        if (DB::table('org_certifications')->count() === 0) {
            DB::table('org_certifications')->insert([
                ['org_name' => 'Yayasan Sahabat Anak Nusantara (Anda)', 'province' => 'Jawa Barat', 'step' => 2, 'score' => null, 'level' => null, 'assessor_name' => 'Rina S.', 'docs_uploaded' => json_encode([true, true, true, false, true, false]), 'note' => 'Lengkapi 2 dokumen tersisa untuk lanjut visitasi asesor.', 'is_current_org' => true, 'created_at' => $now, 'updated_at' => $now],
                ['org_name' => 'Yayasan Pesisir Tangguh (Contoh)', 'province' => 'Sulawesi Tengah', 'step' => 5, 'score' => 91, 'level' => 'Platinum', 'assessor_name' => 'Rina S.', 'docs_uploaded' => json_encode([true, true, true, true, true, true]), 'note' => 'Tersertifikasi Platinum, berlaku 2 tahun.', 'is_current_org' => false, 'created_at' => $now, 'updated_at' => $now],
                ['org_name' => 'Lembaga Perlindungan Anak Nusa (Contoh)', 'province' => 'NTT', 'step' => 4, 'score' => 80, 'level' => 'Gold', 'assessor_name' => 'Budi H.', 'docs_uploaded' => json_encode([true, true, true, true, true, true]), 'note' => 'Menunggu keputusan akhir komite.', 'is_current_org' => false, 'created_at' => $now, 'updated_at' => $now],
                ['org_name' => 'Yayasan Air Bersih Nusantara (Contoh)', 'province' => 'Aceh', 'step' => 3, 'score' => null, 'level' => null, 'assessor_name' => 'Rina S.', 'docs_uploaded' => json_encode([true, true, true, true, true, true]), 'note' => 'Tahap visitasi asesor.', 'is_current_org' => false, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('lsp_schemes')->count() === 0) {
            DB::table('lsp_schemes')->insert([
                ['code' => 'LSP-SG-P', 'field' => 'Safeguarding', 'level' => 'Praktisi', 'title' => 'Safeguarding – Praktisi', 'competency_units' => 'Kebijakan & kode etik, pelaporan & penanganan insiden, rekrutmen aman', 'requirements' => '2 kredensial terverifikasi di bidang Safeguarding. Uji: tulis, wawancara, portofolio.', 'status' => 'Terdaftar Uji', 'schedule_label' => '2027-01-20 • TUK Jakarta', 'cert_number' => null, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'LSP-SG-S', 'field' => 'Safeguarding', 'level' => 'Spesialis', 'title' => 'Safeguarding – Spesialis', 'competency_units' => 'Audit kebijakan safeguarding, investigasi insiden, kepemimpinan budaya aman', 'requirements' => 'Praktisi terbit + 1 kredensial L3.', 'status' => 'Tersedia', 'schedule_label' => '2027-02-14 • TUK Online', 'cert_number' => null, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'LSP-CP-P', 'field' => 'Child Protection', 'level' => 'Praktisi', 'title' => 'Child Protection – Praktisi', 'competency_units' => 'Identifikasi risiko, manajemen kasus, rujukan layanan ramah anak', 'requirements' => '2 kredensial terverifikasi di bidang Perlindungan Anak.', 'status' => 'Tersedia', 'schedule_label' => '2027-01-28 • TUK Surabaya', 'cert_number' => null, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'LSP-CRG-P', 'field' => 'Child Rights Governance', 'level' => 'Praktisi', 'title' => 'Child Rights Governance – Praktisi', 'competency_units' => 'Kerangka hak anak (KHA), pemantauan, akuntabilitas & partisipasi anak', 'requirements' => '2 kredensial terverifikasi di bidang Tata Kelola Hak Anak.', 'status' => 'Lulus', 'schedule_label' => 'Lulus 2026', 'cert_number' => 'SI-CRG-88412', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('expert_pool')->count() === 0) {
            DB::table('expert_pool')->insert([
                ['code' => 'K-001', 'pool_type' => 'tal', 'city' => 'Jakarta', 'availability' => 'Segera', 'years_exp' => 6, 'lsp_certified' => true, 'has_field_evidence' => true, 'competencies' => json_encode(['Safeguarding', 'Perlindungan Anak']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'K-014', 'pool_type' => 'tal', 'city' => 'Bandung', 'availability' => 'Segera', 'years_exp' => 4, 'lsp_certified' => true, 'has_field_evidence' => true, 'competencies' => json_encode(['MEAL & Data', 'Pendidikan']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'K-022', 'pool_type' => 'tal', 'city' => 'Makassar', 'availability' => '1 bulan', 'years_exp' => 5, 'lsp_certified' => false, 'has_field_evidence' => true, 'competencies' => json_encode(['Kemanusiaan', 'WASH']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'TRN-01', 'pool_type' => 'trn', 'city' => 'Surabaya', 'availability' => 'Segera', 'years_exp' => 11, 'lsp_certified' => true, 'has_field_evidence' => true, 'competencies' => json_encode(['Safeguarding', 'Tata Kelola Hak Anak']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'TRN-05', 'pool_type' => 'trn', 'city' => 'Medan', 'availability' => '1 bulan', 'years_exp' => 9, 'lsp_certified' => true, 'has_field_evidence' => true, 'competencies' => json_encode(['Kemanusiaan', 'Pendidikan']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'COA-02', 'pool_type' => 'coa', 'city' => 'Jakarta', 'availability' => 'Segera', 'years_exp' => 13, 'lsp_certified' => true, 'has_field_evidence' => true, 'competencies' => json_encode(['Keuangan', 'Penggalangan Dana']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'MEN-03', 'pool_type' => 'men', 'city' => 'Kupang', 'availability' => 'Segera', 'years_exp' => 14, 'lsp_certified' => true, 'has_field_evidence' => true, 'competencies' => json_encode(['Partisipasi Anak', 'Perlindungan Anak']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'ASR-01', 'pool_type' => 'asr', 'city' => 'Remote', 'availability' => '1 bulan', 'years_exp' => 12, 'lsp_certified' => true, 'has_field_evidence' => true, 'competencies' => json_encode(['Safeguarding', 'MEAL & Data']), 'invited' => false, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('spark_jobs')->count() === 0) {
            DB::table('spark_jobs')->insert([
                ['code' => 'JOB-01', 'title' => 'Child Safeguarding Manager', 'organization' => 'Save the Children Indonesia', 'location' => 'Jakarta', 'job_type' => 'Penuh waktu', 'required_domains' => json_encode(['Safeguarding', 'Perlindungan Anak']), 'required_cert' => 'Safeguarding – Spesialis', 'applicants_count' => 14, 'my_status' => null, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'JOB-02', 'title' => 'Konsultan Review Kebijakan Safeguarding Mitra', 'organization' => 'Save the Children Indonesia', 'location' => 'Remote', 'job_type' => 'Konsultan', 'required_domains' => json_encode(['Safeguarding', 'Tata Kelola']), 'required_cert' => 'Safeguarding – Praktisi', 'applicants_count' => 9, 'my_status' => 'Shortlist', 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'JOB-03', 'title' => 'WASH Field Officer', 'organization' => 'Konsorsium Air Bersih', 'location' => 'Palu', 'job_type' => 'Kontrak', 'required_domains' => json_encode(['WASH', 'Kemanusiaan']), 'required_cert' => null, 'applicants_count' => 18, 'my_status' => null, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'JOB-04', 'title' => 'MEAL Officer', 'organization' => 'NGO Lokalisasi', 'location' => 'Jakarta', 'job_type' => 'Penuh waktu', 'required_domains' => json_encode(['MEAL & Data', 'Tata Kelola']), 'required_cert' => null, 'applicants_count' => 11, 'my_status' => null, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'JOB-05', 'title' => 'Fasilitator Sekolah Aman & Perlindungan Anak', 'organization' => 'Jaringan Pendidikan Inklusif (Contoh)', 'location' => 'Bandung', 'job_type' => 'Kontrak', 'required_domains' => json_encode(['Pendidikan', 'Perlindungan Anak']), 'required_cert' => null, 'applicants_count' => 7, 'my_status' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('mitra_programs')->count() === 0) {
            DB::table('mitra_programs')->insert([
                ['title' => 'Beasiswa Safeguarding untuk NGO Lokal', 'funder' => 'Save the Children Indonesia', 'program_type' => 'Beasiswa', 'domain' => 'Safeguarding', 'quota' => 30, 'awarded' => 12, 'completed' => 7, 'criteria' => 'Organisasi lokal, prioritas Indonesia Timur', 'applied' => false, 'created_at' => $now, 'updated_at' => $now],
                ['title' => 'Pelatihan Sponsor: MEAL untuk Mitra', 'funder' => 'Donor Contoh', 'program_type' => 'Pelatihan sponsor', 'domain' => 'MEAL & Data', 'quota' => 40, 'awarded' => 25, 'completed' => 18, 'criteria' => 'Staf program mitra donor', 'applied' => false, 'created_at' => $now, 'updated_at' => $now],
                ['title' => 'Hibah Penguatan Kapasitas Lembaga', 'funder' => 'CSR Contoh', 'program_type' => 'Peluang pendanaan', 'domain' => 'Tata Kelola', 'quota' => 5, 'awarded' => 1, 'completed' => 0, 'criteria' => 'Minimal tersertifikasi Silver', 'applied' => false, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }
}
