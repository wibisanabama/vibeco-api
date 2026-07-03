# SmartClean API (Vibeco-API)

SmartClean (ZieClean) adalah sistem manajemen kebersihan piket berbasis AI yang diimplementasikan di SMKN 1 Cianjur. Repositori ini berisi **Laravel Backend API** yang digunakan untuk mendukung aplikasi mobile siswa (SmartClean Siswa), aplikasi mobile guru (SmartClean Guru), dan menyediakan panel administrasi berbasis web.

---

## Fitur Utama

- **Autentikasi Multi-User**: Autentikasi terpisah untuk Admin (Web), Guru (Mobile), dan Siswa (Mobile) menggunakan JWT custom dan session.
- **AI Cleanliness Scanner**: Analisis foto kebersihan kelas secara otomatis menggunakan Gemini AI API.
- **Piket Schedule Management**: Pengaturan jadwal piket harian kelas.
- **Real-time Leaderboard & Scoring**: Kalkulasi otomatis skor kebersihan harian/bulanan kelas berdasarkan penilaian AI dan verifikasi guru.
- **Verification Queue**: Sistem antrean bagi guru untuk melakukan verifikasi hasil piket siswa.
- **Filament Admin Panel**: Dashboard admin berbasis web untuk mengelola data kelas, siswa, guru, jadwal libur, dan riwayat submit kebersihan.

---

## Tech Stack

- **Framework**: Laravel 11.x
- **Admin Panel**: Filament v3
- **Autentikasi**: Firebase PHP-JWT & Laravel Sanctum
- **Integrasi AI**: Gemini AI (Google Generative Language API)
- **Database**: MySQL / MariaDB

---

## Persyaratan Sistem

- PHP >= 8.2
- Composer
- Ekstensi PHP yang dibutuhkan Laravel (PDO, OpenSSL, Mbstring, XML, GD, dll.)
- MySQL/MariaDB

---

## Panduan Instalasi & Setup

### 1. Clone Repositori
```bash
git clone https://github.com/wibisanabama/vibeco-api.git
cd vibeco-api
```

### 2. Install Dependencies
```bash
composer install
```

### 3. Setup Environment File
Salin file `.env.example` ke `.env` dan konfigurasikan database serta API Key Anda:
```bash
cp .env.example .env
```
Sesuaikan konfigurasi berikut di `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database_anda
DB_USERNAME=username_database_anda
DB_PASSWORD=password_database_anda

GEMINI_API_KEY=api_key_gemini_anda
```

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Jalankan Migrasi & Seeder
Buat skema database dan isi data awal dummy (kelas Romawi X, XI, XII, 5 guru acak, dan 45 siswa jadwal terdistribusi):
```bash
php artisan migrate --seed
```

### 6. Menjalankan Server Lokal
```bash
php artisan serve
```
API Anda akan berjalan di `http://127.0.0.1:8000`.

---

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](LICENSE).
