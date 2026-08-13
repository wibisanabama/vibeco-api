# SmartClean API (VibEco Backend)

SmartClean API is a robust backend RESTful service and administrative panel designed for managing and monitoring school classroom cleanliness using artificial intelligence at SMKN 1 Cianjur. Built on Laravel, the system processes multimodal cleanliness inspection reports, enforces geofencing and operational time windows, calculates real-time class cleanliness leaderboards, and provides role-based administrative workflows for students, teachers, and school administrators.

---

## Technical Features

- **Polymorphic Authentication Gateway**: Unified API authentication leveraging JSON Web Tokens (JWT) for mobile clients (Students using NIS, Teachers using NIP) alongside session-based web authentication for administrators.
- **Automated AI Cleanliness Assessment**: Integration with Google Gemini Vision API (`gemini-2.0-flash`) for automated visual inspection of submitted classroom photos, evaluating cleanliness levels, identifying waste items, and generating structured scoring metrics.
- **Geofencing & Operational Time Enforcement**: Real-time GPS coordinate validation ensuring reports are submitted within designated school boundary radius and allowed operational hours (06:00 - 18:00 WIB), blocking submissions on registered holidays.
- **Verification & Approval Workflow**: Review pipeline for Pembina Lingkungan Hidup (PLH) teachers to inspect AI-generated scores, approve or reject submissions, adjust scores, and add feedback.
- **Automated Ranking & Score Aggregation**: Dynamic background score computation providing daily, weekly, and monthly cleanliness leaderboards per class.
- **Administrative Control Panel**: Web-based administration interface for managing classes, students, teachers, duty schedules, holiday calendars, geofence radius, and submission time windows.

---

## Technology Stack

- **Framework**: Laravel 12.x
- **Runtime**: PHP 8.2+
- **Database Engine**: MySQL 8.0+ / MariaDB 10.4+ (Production), SQLite (Testing)
- **Authentication**: Custom JWT Service (Firebase PHP-JWT) & Laravel Sanctum
- **AI Integration**: Google Gemini API (Google Generative AI SDK)
- **Frontend / Landing Page**: Blade Templates & Tailwind CSS

---

## Prerequisites

Ensure the target environment meets the following requirements before installation:

- **PHP**: Version 8.2 or higher
- **PHP Extensions**: `pdo_mysql`, `openssl`, `mbstring`, `xml`, `gd`, `zip`, `curl`, `json`
- **Composer**: Version 2.5 or higher
- **Database**: MySQL 8.0+, MariaDB 10.4+, or SQLite 3

---

## Environment Configuration

Create the local environment configuration file from the provided template:

```bash
cp .env.example .env
```

Configure the essential environment variables in `.env`:

```env
APP_NAME=SmartClean
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smartclean_db
DB_USERNAME=root
DB_PASSWORD=

JWT_SECRET=your_jwt_secret_key_here

GEMINI_API_KEY=your_google_gemini_api_key_here
```

Generate the application encryption key:

```bash
php artisan key:generate
```

---

## Installation & Setup

1. **Clone Repository**:
   ```bash
   git clone https://github.com/wibisanabama/vibeco-api.git
   cd vibeco-api
   ```

2. **Install Dependencies**:
   ```bash
   composer install
   ```

3. **Run Database Migrations & Seeders**:
   ```bash
   php artisan migrate --seed
   ```

4. **Start Development Server**:
   ```bash
   php artisan serve
   ```
   The server will be available at `http://127.0.0.1:8000`.

---

## API Endpoints Reference

### Authentication
- `POST /api/login` - General login endpoint
- `POST /api/student/login` - Student login via NIS
- `POST /api/teacher/login` - Teacher login via NIP
- `POST /api/logout` - Invalidate current session/token (Authenticated)
- `GET /api/me` - Fetch authenticated user details

### Submissions & Inspection
- `POST /api/piket/submissions` - Submit classroom cleanliness photos with GPS coordinates (Student)
- `GET /api/piket/submissions` - Retrieve submission history
- `GET /api/piket/submissions/{id}` - Retrieve details of a specific submission

### Schedule & Duty Management
- `GET /api/schedule` - Fetch global duty schedule
- `GET /api/schedule/my-team` - Fetch duty team for logged-in student (Student)
- `GET /api/piket/today-duty` - Check if logged-in student has duty today (Student)
- `POST /api/piket/class-schedule` - Update class duty schedule (Teacher)

### Leaderboard & Rankings
- `GET /api/rankings` - Fetch overall class cleanliness rankings
- `GET /api/rankings/daily` - Fetch daily rankings
- `GET /api/rankings/weekly` - Fetch weekly rankings
- `GET /api/rankings/monthly` - Fetch monthly rankings

### Verification & Monitoring (PLH / Teachers)
- `GET /api/piket/verification-queue` - Fetch pending verification queue (PLH Teacher)
- `POST /api/piket/verify` - Approve, reject, or adjust submission score (PLH Teacher)
- `GET /api/class/monitor` - Monitor class performance history (Teacher)

### Settings & Configuration (Admin)
- `GET /api/settings` - Fetch application settings (Geofence, time windows)
- `POST /api/settings/geofence` - Update school geofence latitude, longitude, and radius (Admin)
- `POST /api/settings/time-window` - Update allowed submission start and end times (Admin)
- `GET /api/settings/holidays` - List registered holidays
- `POST /api/settings/holidays` - Add new holiday (Admin)
- `DELETE /api/settings/holidays/{id}` - Remove holiday (Admin)

---

## Testing & Quality Assurance

Automated unit and integration tests are powered by PHPUnit and Pest PHP.

Run the test suite:

```bash
php artisan test
```

The automated test suite covers 116+ test cases including:
- Authentication & Role-Based Access Control (RBAC)
- Geofencing coordinate distance calculation & boundary checks
- Submission time window and holiday restriction validation
- Automated score aggregation and leaderboard updates
- Verification workflow permissions and state changes

---

## Deployment Workflow

To deploy changes to the live production server via FTP deployment automation:

1. Verify all automated tests pass locally:
   ```bash
   php artisan test
   ```
2. Ensure working directory changes are committed.
3. Execute the deployment script:
   ```bash
   python scratch/ftp_deploy.py
   ```

---

## Copyright & License Notice

Copyright (c) 2026 Wibisanabama. All Rights Reserved.

This software and associated documentation files are proprietary and confidential. Developed specifically for the LKSN AI 2026 competition, this repository is made publicly available strictly for portfolio presentation, code review, and educational demonstration purposes. 

No permission is granted to copy, modify, merge, publish, distribute, sublicense, sell, host, or reuse any portion of this codebase for commercial or non-commercial purposes without explicit prior written consent from the copyright holder.
