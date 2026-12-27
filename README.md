# PRESTASI & HumHub (Laravel 12 + MySQL)

Dua website **terpisah secara penuh** dalam satu codebase Laravel 12 + MySQL (`spark_db`) untuk **Save the Children Indonesia**:

1. **PRESTASI (`http://127.0.0.1:8001/`)** — Sistem Manajemen Pembelajaran (LMS v5), Sertifikasi LSP, Jalur Kapasitas Mitra, **Gamifikasi** (XP, Level 1–10, Daily Check-In & Streak, Misi Harian/Mingguan, 9 Lencana, Toko Reward, Papan Peringkat), serta **Video & Game Quizizz** dalam 1 sesi terpadu.
2. **HumHub Super-App (`http://127.0.0.1:8002/`)** — Gabungan **Marketplace (ala Tokopedia × Shopee)**, **Pengiriman Instan & Kargo (ala Gojek GoSend × Lalamove)**, **Pusat Supplier & Vendor** (semua supplier/vendor dapat membuka toko & menjual barang/kit), serta fitur kemanusiaan **9 Unit Respons & 14 Hub**, **SitRep Darurat**, **Corong Respons ER 26 Minggu**, dan **Forum Klaster**.

> **Catatan:** Modul lama telah dibersihkan (takedown total) dan kedua situs memiliki tema, cookie sesi (`prestasi_session` / `humhub_session`), halaman login, dan isolasi API tersendiri.

## Tampilan Berbeda per Peran (RBAC)
- `admin` — Super Admin (kendali penuh kedua website)
- `prestasi_admin` — Admin PRESTASI (khusus `8001`)
- `humhub_admin` — Koordinator HumHub (khusus `8002`)
- `key_user` — Staf Operasional
- `partner` — Mitra Pelaksana / Supplier & Vendor (langsung masuk ke Portal Mitra / Pusat Toko Vendor)
- `learner` — Peserta / Relawan (ruang belajar & belanja bersih tanpa panel admin/audit)
- `public` — Umum / Publik (katalog kursus terbuka & etalase belanja harga publik)

## Kebutuhan Sistem
- **PHP** `>= 8.2` (diuji pada XAMPP PHP `8.2.12`)
- **MySQL / MariaDB** (database: `spark_db`)
- **Composer**

## Cara Instalasi & Menjalankan
1. Salin `.env.example` ke `.env`, sesuaikan koneksi MySQL (`DB_DATABASE=spark_db`), lalu generate key:
   ```powershell
   composer install
   php artisan key:generate
   ```
2. Jalankan migrasi & seeder:
   ```powershell
   php artisan migrate --seed
   ```
3. Jalankan kedua website sekaligus (PowerShell):
   ```powershell
   .\start-all.ps1
   ```
   Atau jalankan secara terpisah:
   - PRESTASI (`8001`): `.\start-prestasi.ps1`
   - HumHub (`8002`): `.\start-humhub.ps1`

## Kepatuhan & Keamanan
Seluruh data pada seeder bersifat **dummy / anonim** sesuai **UU PDP No. 27/2022** dan kebijakan **Child Safeguarding**. File `.env`, `vendor/`, dan log tidak disertakan dalam repositori ini.
