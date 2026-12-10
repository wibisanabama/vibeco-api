# VibEco API

Backend sistem pengelolaan kebersihan kelas untuk SMKN 1 Cianjur. Menyediakan REST API untuk aplikasi mobile siswa dan guru serta panel administrasi berbasis web.

## Kemampuan Utama

- Autentikasi multi-peran (siswa, guru, guru PLH, dan administrator).
- Manajemen data master kelas, siswa, guru, jadwal piket, dan hari libur.
- Pengiriman laporan piket harian dengan 3–5 foto, koordinat geolokasi, dan catatan kehadiran.
- Validasi otomatis terhadap jadwal piket, jendela waktu unggah, geofence radius sekolah, dan batas satu laporan per kelas per hari.
- Penilaian kebersihan kelas berbasis foto menggunakan Google Gemini API.
- Alur verifikasi laporan oleh guru PLH (setujui, tolak, atau penyesuaian skor).
- Pemantauan kelas dan pemeringkatan harian, mingguan, serta bulanan.

## Teknologi

- **Bahasa & Framework:** PHP `^8.2`, Laravel `^12.0`
- **Database:** MySQL / MariaDB (SQLite `:memory:` untuk pengujian)
- **Autentikasi:** Laravel Sanctum `^4.0` dan layanan JWT internal
- **Panel Admin:** Filament `^3.3`, Blade
- **AI Integration:** Google Gemini API
- **Pengujian:** Pest `^3.8`, PHPUnit

## Prasyarat

- PHP `>= 8.2` beserta ekstensi standar Laravel dan `pdo_mysql`
- Ekstensi `pdo_sqlite` untuk menjalankan test suite
- Composer 2
- Server MySQL atau MariaDB yang aktif
- Google Gemini API Key

## Instalasi

1. Clone repositori dan pasang dependensi PHP:

   ```sh
   git clone https://github.com/wibisanabama/vibeco-api.git
   cd vibeco-api
   composer install
   ```

2. Salin berkas konfigurasi lingkungan:

   ```sh
   cp .env.example .env
   ```

   Pada Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Buat database kosong (default: `vibeco_api`) dan sesuaikan variabel berikut pada `.env`:

   | Variabel | Keterangan | Contoh |
   | --- | --- | --- |
   | `APP_URL` | URL dasar aplikasi | `http://127.0.0.1:8000` |
   | `DB_CONNECTION` | Driver database | `mysql` |
   | `DB_HOST` | Host database | `127.0.0.1` |
   | `DB_PORT` | Port database | `3306` |
   | `DB_DATABASE` | Nama database | `vibeco_api` |
   | `DB_USERNAME` | Pengguna database | `root` |
   | `DB_PASSWORD` | Kata sandi database | `""` |
   | `GEMINI_API_KEY` | API key Google Gemini | `your_gemini_api_key` |
   | `GEMINI_MODEL` | ID model Gemini yang digunakan | `gemini-2.0-flash` |

4. Generate application key, jalankan migrasi, dan buat symbolic link penyimpanan:

   ```sh
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
   ```

5. (Opsional) Isi data awal untuk pengembangan lokal:

   ```sh
   php artisan db:seed
   ```

   Peringatan: seeder akan menghapus dan mengisi ulang data pengguna, kelas, jadwal, laporan, serta skor yang ada. Periksa `database/seeders/DatabaseSeeder.php` dan ubah kredensial bawaan sebelum digunakan di luar lingkungan lokal.

6. Jalankan server pengembangan:

   ```sh
   php artisan serve
   ```

   - Aplikasi web: `http://127.0.0.1:8000`
   - Base URL API: `http://127.0.0.1:8000/api`
   - Panel admin: `http://127.0.0.1:8000/admin`

## Autentikasi & Endpoint API

Endpoint autentikasi publik:

| Method | Endpoint | Kredensial | Output |
| --- | --- | --- | --- |
| `POST` | `/api/login` | NIS, NIP, atau email + password | Token Sanctum |
| `POST` | `/api/student/login` | NIS + password | Token JWT |
| `POST` | `/api/teacher/login` | NIP + password | Token JWT |

Seluruh endpoint terproteksi memerlukan header:

```http
Authorization: Bearer <token>
```

Kelompok rute utama di `routes/api.php`:

- `/api/piket/submissions`, `/api/piket/history` — pengiriman dan riwayat laporan piket
- `/api/piket/verification-queue`, `/api/piket/verify`, `/api/class/monitor` — verifikasi dan pemantauan kelas
- `/api/schedule`, `/api/schedule/my-team`, `/api/piket/today-duty`, `/api/piket/teams` — jadwal dan tim piket
- `/api/rankings`, `/api/rankings/daily`, `/api/rankings/weekly`, `/api/rankings/monthly`, `/api/rankings/cleanest-day` — pemeringkatan kelas
- `/api/ai/analyze-class`, `/api/monthly-class-scores` — analisis AI dan rekap skor bulanan
- `/api/settings`, `/api/settings/holidays`, `/api/settings/geofence`, `/api/settings/time-window` — konfigurasi sistem

Untuk melihat daftar lengkap seluruh rute API:

```sh
php artisan route:list --path=api
```

## Pengujian

Jalankan seluruh unit dan feature test:

```sh
php artisan test
```

Konfigurasi pada `phpunit.xml` menggunakan `sqlite` (`:memory:`) dan nilai `GEMINI_API_KEY` tiruan sehingga tidak mengubah database lokal maupun memanggil layanan eksternal.

## Struktur Proyek

```text
app/
├── Filament/                  # Resource dan halaman panel admin Filament
├── Http/Controllers/Api/      # Controller endpoint REST API
├── Http/Controllers/Web/      # Controller halaman web Blade
├── Models/                    # Model Eloquent, relasi, dan logika skor
└── Services/                  # Layanan AI, JWT, dan validasi laporan
database/                      # Migrasi, factory, dan seeder
routes/                        # Definisi rute API dan web
tests/                         # Unit dan feature test
```

## Lisensi

Copyright 2026. Seluruh hak dilindungi.

Repositori ini dipublikasikan untuk keperluan portofolio. Penyalinan, modifikasi, distribusi, atau penggunaan ulang kode tanpa izin tertulis tidak diperbolehkan.
