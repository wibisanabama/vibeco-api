# VibEco API

Backend sistem pengelolaan kebersihan kelas di SMKN 1 Cianjur. Menyediakan REST API untuk aplikasi Flutter siswa dan guru, serta panel administrasi berbasis web.

## Fitur

- Autentikasi siswa, guru, dan administrator.
- Pengelolaan kelas, siswa, guru, jadwal piket, dan hari libur.
- Pengiriman laporan dengan 3–5 foto, koordinat lokasi, dan data kehadiran.
- Validasi jadwal piket, jam unggah, radius sekolah, dan satu laporan per kelas per hari.
- Penilaian foto kelas melalui Google Gemini.
- Verifikasi laporan oleh guru PLH: menyetujui, menolak, atau menyesuaikan skor.
- Riwayat laporan, monitoring kelas, dan peringkat harian, mingguan, serta bulanan.

## Teknologi

- PHP 8.2 atau lebih baru dan Laravel 12.
- MySQL atau MariaDB.
- Laravel Sanctum dan layanan JWT internal untuk autentikasi API.
- Filament 3 dan Blade untuk antarmuka administrasi.
- Pest dan PHPUnit untuk pengujian.

## Persyaratan

- PHP beserta ekstensi yang dibutuhkan Composer dan driver database yang digunakan.
- Composer 2.
- MySQL atau MariaDB yang sudah berjalan.
- API key Google Gemini untuk penilaian foto.
- Ekstensi PDO SQLite untuk menjalankan pengujian.

## Instalasi Lokal

1. Clone repositori dan pasang dependensi:

   ```sh
   git clone https://github.com/wibisanabama/vibeco-api.git
   cd vibeco-api
   composer install
   ```

2. Salin konfigurasi lingkungan:

   ```sh
   cp .env.example .env
   ```

   Pada PowerShell, gunakan `Copy-Item .env.example .env`.

3. Buat database kosong bernama `vibeco_api`. Sesuaikan konfigurasi berikut di `.env`:

   ```dotenv
   APP_NAME=VibEco
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=vibeco_api
   DB_USERNAME=your_database_user
   DB_PASSWORD=your_database_password

   GEMINI_API_KEY=your_gemini_api_key
   GEMINI_MODEL=your_gemini_model
   ```

   Ganti nilai placeholder dengan konfigurasi lokal. Isi `GEMINI_MODEL` dengan ID model yang tersedia untuk API key Anda. Jangan commit file `.env`.

4. Buat application key, tabel database, dan tautan penyimpanan foto:

   ```sh
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
   ```

5. Jalankan server:

   ```sh
   php artisan serve
   ```

   Aplikasi tersedia di `http://127.0.0.1:8000`, API di `/api`, dan panel admin di `/admin`.

### Data Awal

Untuk mengisi data awal pada database pengembangan baru:

```sh
php artisan db:seed
```

Seeder menghapus data pengguna, kelas, jadwal, laporan, dan skor yang sudah ada sebelum mengisi ulang. Jangan jalankan pada database yang datanya perlu dipertahankan. Tinjau `database/seeders/DatabaseSeeder.php` dan ubah kredensial akun bawaan sebelum digunakan di luar pengembangan lokal.

## Penggunaan API

Endpoint login tersedia tanpa token:

- `POST /api/login`: menerima NIS, NIP, atau email beserta password; menghasilkan token Sanctum.
- `POST /api/student/login`: menerima NIS dan password; menghasilkan JWT.
- `POST /api/teacher/login`: menerima NIP dan password; menghasilkan JWT.

Endpoint lain memerlukan header `Authorization: Bearer <token>`. Hak akses tambahan mengikuti peran pengguna.

Rute utama mencakup `/api/piket/submissions`, `/api/schedule`, `/api/rankings`, `/api/piket/verification-queue`, dan `/api/settings`. Definisi lengkap tersedia di `routes/api.php`.

Untuk melihat daftar rute:

```sh
php artisan route:list --path=api
```

## Pengujian

```sh
php artisan test
```

Konfigurasi `phpunit.xml` menggunakan SQLite in-memory. Pengujian mencakup autentikasi, jadwal, unggah laporan, penilaian AI, verifikasi, peringkat, dan administrasi.

## Struktur Proyek

- `app/Http/Controllers/Api/`: endpoint API.
- `app/Http/Controllers/Web/`: halaman administrasi Blade.
- `app/Filament/`: resource dan halaman panel Filament.
- `app/Models/`: model, relasi, dan perhitungan skor kelas.
- `app/Services/`: integrasi AI, JWT, dan validasi laporan.
- `database/`: migrasi, factory, dan seeder.
- `routes/`: definisi rute API dan web.
- `tests/`: pengujian otomatis.

## Hak Penggunaan

Copyright 2026. Seluruh hak dilindungi.

Repositori ini dipublikasikan untuk portofolio. Penyalinan, modifikasi, distribusi, atau penggunaan ulang kode tanpa izin tidak diperbolehkan.
