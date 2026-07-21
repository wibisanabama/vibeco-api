# SmartClean API (vibeco-api)

SmartClean is an AI-powered cleanliness monitoring and management system designed for SMKN 1 Cianjur. This repository contains the Laravel backend REST API that supports the student mobile app, teacher mobile app, and the web administration panel.

## Features

- Polymorphic Authentication: Unified login gateway utilizing JWT (JSON Web Tokens) for students (NIS), teachers (NIP), and session-based auth for administrators (Email).
- AI Cleanliness Scoring: Automated image analysis using the Google Gemini Pro Vision API to evaluate classroom cleanliness and provide structured feedback.
- Piket Schedule Management: Homeroom teachers can manage daily piket shifts, student assignments, and weekly class rosters.
- Real-time Leaderboard: Automating scoring aggregates (daily, weekly, monthly) to rank classroom cleanliness performance.
- Verification Workflow: Dedicated review queue for PLH teachers to approve, reject, or manually adjust AI cleanliness scores.
- Administration Control Panel: Web dashboard powered by Filament v3 for managing school classes, students, teachers, holidays, and settings.

## Technology Stack

- Core Framework: Laravel 11.x
- Admin Interface: Filament v3
- Tokens & Auth: Firebase PHP-JWT (JWT-based API authentication)
- AI Engine: Google Gemini API (Google Generative Language SDK)
- Database: MySQL / MariaDB (production), SQLite (testing)

## Prerequisites

- PHP >= 8.2 (required extensions: pdo_mysql, openssl, mbstring, xml, gd, zip)
- Composer >= 2.0
- MySQL >= 8.0 or MariaDB >= 10.4

## Getting Started

### 1. Repository Setup

Clone the repository and enter the directory:

```bash
git clone https://github.com/wibisanabama/vibeco-api.git
cd vibeco-api
```

### 2. Dependency Installation

Install backend PHP packages using Composer:

```bash
composer install
```

### 3. Environment Configuration

Copy the example configuration file:

```bash
cp .env.example .env
```

Configure your local database and API credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password

GEMINI_API_KEY=your_gemini_api_key
```

### 4. Key Generation

Generate the application encryption key:

```bash
php artisan key:generate
```

### 5. Database Migration and Seeding

Run database migrations and seed default values:

```bash
php artisan migrate --seed
```

Note on Seeder Behavior:
- Testing Environment: Seeds static E2E test data (homeroom teachers, Plh teachers, test students, and fixed app settings).
- Development/Production Environment: Seeds randomized student datasets, SMKN 1 Cianjur class structures (X, XI, XII), and distributed piket schedules.

### 6. Local Server Execution

Start the Laravel development server:

```bash
php artisan serve
```

The API endpoints will be accessible at `http://127.0.0.1:8000`.

## Testing

Run the automated test suite to verify endpoint integrations:

```bash
php artisan test
```

The test suite consists of 116 tests covering:
- Authentication & RBAC (Student, Homeroom Teacher, PLH Teacher, Administrator)
- Image upload, geolocation geofencing, time-window checking, and holiday blocking rules
- Score verification workflows and automated weekly/monthly leaderboard updates

## Deployment

Deployments are executed to the production FTP server by packaging the cleaned repository assets:

1. Stage and commit changes in Git.
2. Push commits to the `main` branch.
3. Run the deployment script to pack and upload assets:
   ```bash
   python scratch/deploy_ftp.py
   ```

## License

This project is open-sourced software licensed under the [MIT license](LICENSE).
