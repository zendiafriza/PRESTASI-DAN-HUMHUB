<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HumhubSuperAppSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $humhubUser = User::where('username', 'humhub')->first();
        $mitraUser = User::where('username', 'mitra')->first();
        $adminUser = User::where('username', 'admin')->first();

        /* 1. Seed Official & Partner Vendors / Suppliers */
        $vendorsData = [
            ['VND-001', 'UD Aceh Sehat Mandiri', 'Supplier Kit', 'Banda Aceh', 'BTJ', '🏥', 'Penyedia tas siaga keluarga, P3K darurat, dan perlengkapan kesehatan dasar siap kirim.', 4.92, 186, '± 8 menit', true, true, $mitraUser?->id],
            ['VND-002', 'Koperasi Air Bersih Sumatera', 'Produsen', 'Medan', 'MDN', '💧', 'Produsen lokal kit higiene keluarga, filter air portabel, dan armada truk tangki klorinasi.', 4.89, 244, '± 12 menit', true, true, null],
            ['VND-003', 'CV Medan Logistik Kemanusiaan', 'Distributor', 'Medan', 'MDN', '📦', 'Distributor utama kit belajar darurat siswa, tenda ruang belajar sementara, dan logistik sekolah.', 4.86, 132, '± 15 menit', true, false, null],
            ['VND-004', 'PT Hub Siaga Mandiri', 'Supplier Kit', 'Jakarta', 'JKT', '🛡️', 'Gudang nasional kit Ruang Ramah Anak, perlengkapan huntara, dan paket darurat 72 jam.', 4.95, 412, '± 5 menit', true, true, $humhubUser?->id],
            ['VND-005', 'Lembaga Pelatihan Tangguh', 'Lembaga Pelatihan', 'Surabaya', 'SBY', '🎓', 'Penyedia pelatihan resmi PFA, Safeguarding & PSEA, serta simulasi tanggap darurat terakreditasi.', 4.94, 98, '± 20 menit', true, true, null],
            ['VND-006', 'Konsultan Asesmen Nusantara', 'Lembaga Pelatihan', 'Makassar', 'MKS', '🔎', 'Tim asesmen cepat 72 jam multisektor, enumerator lokal, dan survei MEAL darurat.', 4.88, 67, '± 18 menit', true, false, null],
            ['VND-007', 'CV Tenda Nusantara Express', 'Armada Logistik', 'Jakarta', 'JKT', '⛺', 'Produsen tenda serbaguna posko/RBS, genset portabel, selimut darurat, dan armada pengiriman.', 4.90, 159, '± 9 menit', true, true, $adminUser?->id],
        ];

        $vendorIds = [];
        foreach ($vendorsData as [$code, $name, $type, $city, $hub, $emoji, $desc, $rating, $revs, $resp, $ver, $off, $uid]) {
            DB::table('hh_vendors')->updateOrInsert(
                ['store_code' => $code],
                [
                    'user_id' => $uid,
                    'store_name' => $name,
                    'slug' => Str::slug($name),
                    'vendor_type' => $type,
                    'city' => $city,
                    'hub_code' => $hub,
                    'logo_emoji' => $emoji,
                    'description' => $desc,
                    'rating' => $rating,
                    'reviews_count' => $revs,
                    'response_time_label' => $resp,
                    'verified' => $ver,
                    'is_official' => $off,
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
            $vendorIds[$name] = DB::table('hh_vendors')->where('store_code', $code)->value('id');
        }

        /* 2. Enrich existing hh_economy_items */
        $enrich = [
            'k1' => [120, 342, 4.93, 88, 495000, true, 'Terlaris'],
            'w1' => [350, 890, 4.91, 214, 220000, true, 'Siap Kirim 24J'],
            'p1' => [45, 76, 4.88, 34, 7400000, false, 'SNI / INEE'],
            'a1' => [28, 54, 4.96, 29, 10200000, true, 'Resmi CPMS'],
            'k4' => [20, 41, 4.95, 19, null, false, 'Terakreditasi'],
            'a2' => [25, 63, 4.94, 27, null, false, 'Wajib Mitra'],
            'm1' => [10, 18, 4.87, 12, null, false, 'Mobilisasi 24J'],
            'w4' => [40, 115, 4.90, 41, 3100000, false, 'Truk Tangki'],
            'c2' => [95, 260, 4.89, 73, 890000, true, 'Flash Deal'],
        ];
        foreach ($enrich as $code => [$stock, $sold, $rating, $revs, $orig, $flash, $tag]) {
            $item = DB::table('hh_economy_items')->where('code', $code)->first();
            if ($item) {
                DB::table('hh_economy_items')->where('code', $code)->update([
                    'vendor_id' => $vendorIds[$item->vendor_name] ?? null,
                    'stock' => $stock,
                    'sold_count' => $sold,
                    'rating' => $rating,
                    'reviews_count' => $revs,
                    'original_price_idr' => $orig,
                    'is_flash_deal' => $flash,
                    'is_active' => true,
                    'badge_tag' => $tag,
                    'updated_at' => $now,
                ]);
            }
        }

        /* 3. Add extra emergency kits & goods sold by vendors */
        $extraProducts = [
            ['t1', 'KON', 'P', '⛺', 'Tenda Posko & RBS Serbaguna 6×10 m', 14500000, 16900000, 85, 'unit', 'NIP', '3–5 hari', 'CV Tenda Nusantara Express', true, 'Tenda terpal PVC anti-UV & tahan angin untuk posko darurat atau Ruang Belajar Sementara kapasitas 40 anak.', 18, 44, 4.92, 22, true, 'Flash Deal'],
            ['g1', 'GIZ', 'P', '🍲', 'Paket Dapur Umum & Pangan Bergizi', 1250000, 1450000, 18, 'paket 50 porsi', 'NIP', '1–2 hari', 'UD Aceh Sehat Mandiri', true, 'Bahan makanan pokok bergizi, minyak, protein tahan lama, dan bumbu standar PMBA/gizi darurat.', 160, 520, 4.94, 108, true, 'Prioritas Banjir'],
            ['s1', 'KES', 'P', '🩺', 'Tas Medis & P3K Darurat Lapangan', 2400000, 2750000, 9, 'tas', 'NIP', '1–2 hari', 'UD Aceh Sehat Mandiri', true, 'Tensi digital, oksimeter, perban steril, antiseptik, termometer, dan peralatan triase cepat.', 55, 130, 4.91, 46, false, 'Standar WHO'],
            ['l1', 'KON', 'P', '🔦', 'Lampu Tenaga Surya Posko (Isi 6)', 960000, 1180000, 6, 'paket', 'NIP', '1–3 hari', 'CV Tenda Nusantara Express', true, 'Penerangan aman ramah anak untuk jalur jamban & posko malam hari, tahan hingga 14 jam.', 85, 298, 4.93, 64, true, 'Rekomendasi'],
            ['w5', 'WASH', 'P', '🧴', 'Kit Kebersihan Menstruasi & Ibu', 145000, 175000, 2, 'kit', 'NIP', '1–2 hari', 'Koperasi Air Bersih Sumatera', true, 'Pembalut higienis, pakaian dalam bersih, sabun, tas tahan air, dan kartu panduan kesehatan.', 420, 1040, 4.97, 236, true, 'Terlaris'],
            ['p2', 'PDD', 'P', '🎒', 'Ransel Sekolah Siaga Anak (Set 10)', 1850000, 2100000, 12, 'set 10 anak', 'NIP', '2–4 hari', 'CV Medan Logistik Kemanusiaan', true, 'Tas tahan air, buku tulis, alat tulis lengkap, botol minum BPA-free, dan kartu kontak darurat.', 75, 185, 4.89, 51, false, 'Siap Kirim 24J'],
            ['e1', 'LVH', 'P', '⚡', 'Genset Silent Portabel 2.000W', 5800000, 6500000, 24, 'unit', 'NIP', '2–4 hari', 'PT Hub Siaga Mandiri', true, 'Sumber listrik cadangan hemat bahan bakar untuk posko komunikasi, laptop MEAL, dan vaksin.', 14, 31, 4.86, 15, false, 'Garansi 1 Thn'],
        ];
        foreach ($extraProducts as [$code, $unit, $type, $icon, $name, $price, $orig, $wt, $per, $seg, $lead, $vname, $ver, $desc, $stock, $sold, $rat, $rev, $flash, $tag]) {
            DB::table('hh_economy_items')->updateOrInsert(
                ['code' => $code],
                [
                    'vendor_id' => $vendorIds[$vname] ?? null,
                    'unit_code' => $unit,
                    'item_type' => $type,
                    'icon' => $icon,
                    'name' => $name,
                    'price_idr' => $price,
                    'original_price_idr' => $orig,
                    'weight_kg' => $wt,
                    'min_order' => 1,
                    'per_unit' => $per,
                    'segments' => $seg,
                    'lead_time' => $lead,
                    'vendor_name' => $vname,
                    'vendor_verified' => $ver,
                    'description' => $desc,
                    'stock' => $stock,
                    'sold_count' => $sold,
                    'rating' => $rat,
                    'reviews_count' => $rev,
                    'is_flash_deal' => $flash,
                    'is_active' => true,
                    'badge_tag' => $tag,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        /* 4. Seed Vouchers */
        $vouchers = [
            ['SIAGACEPAT', 'Diskon 10% Pengiriman Cepat ER', 'percent', 10, 200000, 350000],
            ['ONGKIRGRATIS', 'Gratis Ongkir Lalamove / GoSend s.d. Rp 150rb', 'shipping', 150000, 300000, 150000],
            ['MITRALOKAL', 'Potongan Rp 100.000 Dukung Vendor Lokal', 'fixed', 100000, 500000, 100000],
            ['TANGGAP2027', 'Cashback / Diskon 5% Paket Kit Darurat', 'percent', 5, 1000000, 500000],
        ];
        foreach ($vouchers as [$code, $title, $type, $val, $min, $max]) {
            DB::table('hh_vouchers')->updateOrInsert(
                ['code' => $code],
                [
                    'title' => $title, 'discount_type' => $type, 'discount_value' => $val,
                    'min_spend_idr' => $min, 'max_discount_idr' => $max, 'is_active' => true,
                    'updated_at' => $now, 'created_at' => $now,
                ]
            );
        }

        /* 5. Seed Sample Product Reviews */
        if (DB::table('hh_product_reviews')->count() === 0) {
            $sampleIds = DB::table('hh_economy_items')->whereIn('code', ['w1', 'k1', 't1', 'a1', 'w5'])->pluck('id', 'code');
            $reviews = [
                ['w1', 'Koordinator WASH Sulteng', 5, 'Pengemasan rapi, isi lengkap sesuai standar Sphere. Langsung terkirim ke posko via Lalamove Van!'],
                ['k1', 'Mitra Siaga Jabar', 5, 'Sangat membantu keluarga terdampak banjir. Kualitas tas kedap air bagus dan P3K lengkap.'],
                ['t1', 'Tim RBS Sulawesi Tengah', 5, 'Tenda kokoh, pemasangan cepat oleh 4 orang. Cocok untuk ruang belajar sementara anak-anak.'],
                ['a1', 'Fasilitator PA Nasional', 5, 'Anak-anak sangat senang dengan alat seni dan permainan edukatif di kit RRA ini.'],
                ['w5', 'Relawan Kesehatan Aceh', 5, 'Sangat responsif kebutuhan perempuan & ibu di pengungsian. Pengiriman kurang dari 1 hari.'],
            ];
            foreach ($reviews as [$code, $name, $rat, $comment]) {
                if (isset($sampleIds[$code])) {
                    DB::table('hh_product_reviews')->insert([
                        'product_id' => $sampleIds[$code],
                        'reviewer_name' => $name,
                        'rating' => $rat,
                        'comment' => $comment,
                        'created_at' => $now->copy()->subDays(rand(1, 7)),
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        /* 6. Seed Sample Live Gojek/Lalamove Shipments & Orders */
        if (DB::table('hh_orders')->count() === 0 && $humhubUser) {
            $ordId = DB::table('hh_orders')->insertGetId([
                'order_code' => 'HH-ORD-20261227-101',
                'buyer_id' => $humhubUser->id,
                'segment' => 'I',
                'promo_code' => 'ONGKIRGRATIS',
                'subtotal_idr' => 3700000,
                'discount_idr' => 0,
                'shipping_fee_idr' => 145000,
                'total_idr' => 3845000,
                'payment_method' => 'Dana Darurat ER',
                'origin_hub' => 'Medan',
                'destination_hub' => 'Banda Aceh',
                'destination_address' => 'Posko Utama Kecamatan Wilayah Barat (Dummy)',
                'courier_fleet' => 'Lalamove Van',
                'distance_km' => 28.4,
                'eta_label' => '55 menit',
                'status' => 'Dalam Pengiriman',
                'driver_name' => 'Hendra Saputra',
                'driver_plate' => 'BK 8842 HH',
                'notes' => 'Prioritas posko banjir — hubungi koordinator lapangan saat tiba.',
                'created_at' => $now->copy()->subHours(2),
                'updated_at' => $now,
            ]);
            $w1 = DB::table('hh_economy_items')->where('code', 'w1')->first();
            if ($w1) {
                DB::table('hh_order_items')->insert([
                    'order_id' => $ordId,
                    'product_id' => $w1->id,
                    'vendor_id' => $w1->vendor_id,
                    'product_name' => $w1->name,
                    'vendor_name' => $w1->vendor_name,
                    'icon' => $w1->icon,
                    'unit_price_idr' => 157250,
                    'qty' => 20,
                    'weight_kg' => 60,
                    'line_total_idr' => 3145000,
                    'seller_status' => 'Siap Kirim',
                    'created_at' => $now->copy()->subHours(2),
                    'updated_at' => $now,
                ]);
            }

            DB::table('hh_shipments')->insert([
                [
                    'tracking_code' => 'LLM-HH-2701',
                    'user_id' => $humhubUser->id,
                    'order_id' => $ordId,
                    'service_type' => 'Lalamove Van',
                    'fleet_code' => 'van',
                    'pickup_hub' => 'Medan',
                    'pickup_address' => 'Gudang Koperasi Air Bersih Sumatera',
                    'dropoff_hub' => 'Banda Aceh',
                    'dropoff_address' => 'Posko Utama Wilayah Barat (Dummy)',
                    'cargo_desc' => '20x Kit Higiene Keluarga (60 kg)',
                    'weight_kg' => 60,
                    'distance_km' => 28.4,
                    'price_idr' => 145000,
                    'eta_label' => '32 menit lagi',
                    'priority' => 'Darurat ER',
                    'driver_name' => 'Hendra Saputra',
                    'driver_vehicle' => 'Daihatsu Gran Max Blind Van',
                    'driver_plate' => 'BK 8842 HH',
                    'driver_rating' => 4.95,
                    'status' => 'Dalam Perjalanan',
                    'progress_pct' => 70,
                    'created_at' => $now->copy()->subMinutes(45),
                    'updated_at' => $now,
                ],
                [
                    'tracking_code' => 'GS-HH-2702',
                    'user_id' => $humhubUser->id,
                    'order_id' => null,
                    'service_type' => 'GoSend Instan',
                    'fleet_code' => 'motor',
                    'pickup_hub' => 'Jakarta',
                    'pickup_address' => 'Hub Nasional Jakarta (Gudang Medik)',
                    'dropoff_hub' => 'Jakarta',
                    'dropoff_address' => 'Pos Kesehatan Sementara Timur',
                    'cargo_desc' => '2x Tas Medis & P3K Darurat (18 kg)',
                    'weight_kg' => 18,
                    'distance_km' => 9.6,
                    'price_idr' => 38000,
                    'eta_label' => '18 menit lagi',
                    'priority' => 'Kilat Siaga',
                    'driver_name' => 'Rizky Hidayat',
                    'driver_vehicle' => 'Honda PCX 160 Courier Box',
                    'driver_plate' => 'B 4190 SGH',
                    'driver_rating' => 4.98,
                    'status' => 'Barang Diambil',
                    'progress_pct' => 48,
                    'created_at' => $now->copy()->subMinutes(18),
                    'updated_at' => $now,
                ],
            ]);
        }
    }
}
