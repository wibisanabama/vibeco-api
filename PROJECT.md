# Project: ZieClean School Cleanliness Management System

## Architecture
ZieClean is structured as a client-server system consisting of:
1. **Laravel REST API Backend & Filament Admin Panel (`vibeco-api`)**:
   - Framework: Laravel 12
   - Database: MySQL
   - Authentication: Laravel Sanctum (token-based), polymorphic roles for Students (NIS), Teachers (NIP), and Admins (email).
   - AI Engine: Gemini Multimodal API for automatic photo scoring & findings generation.
   - Admin UI: Filament PHP (CRUDs, holiday calendar, settings, cleanliness gallery).
2. **Flutter Mobile Application (`vibeco-app`)**:
   - Framework: Flutter
   - UI Architecture: Layered Clean Architecture (Presentation, Domain, Data) with a green eco-theme color palette.
   - Primary features: Daily SmartCheck (camera, geofence, time-window), CleanTrack, CleanRank, Homeroom Piket Scheduler, PLH Verification Queue, FCM Push Notifications.

```
+-------------------------------------------------------------+
|                        Filament Admin                       |
|       (CRUD, Holidays, Settings, Gallery, Coordinates)      |
+-------------------------------------------------------------+
                               | (Direct DB Access)
                               v
+------------------+     HTTP REST     +----------------------+
|   Flutter App    |<=================>|  Laravel 12 API      |
|  (Mobile Client) |     (Sanctum)     |  (Business Logic)    |
+------------------+                   +----------------------+
                                                  |
                                                  v
                                       +----------------------+
                                       |  Gemini AI API       |
                                       |  (Score & Findings)  |
                                       +----------------------+
```

## Code Layout
### Laravel API & Admin Panel (`vibeco-api`)
- `app/Models/` - Database Models (User, Student, Teacher, Admin, SchoolClass, PiketTeam, PiketSubmission, DailyScore, MonthlyScore, Holiday, AppSetting)
- `app/Http/Controllers/Api/` - REST API Controllers (Auth, Submission, Schedule, Ranking, Verification)
- `app/Filament/Resources/` - Filament CRUD resources
- `database/migrations/` - DB Migrations
- `database/seeders/` - Seeder with sample data
- `tests/Feature/Api/` - E2E REST API tests

### Flutter Mobile App (`vibeco-app`)
- `lib/core/` - Shared services, constants, and theme
- `lib/features/auth/` - Authentication screens and logic
- `lib/features/smart_check/` - SmartCheck upload, time-window, geofence check
- `lib/features/clean_track/` - Submission history
- `lib/features/clean_rank/` - Daily/Weekly/Monthly rankings
- `lib/features/piket_management/` - Homeroom teacher schedule & team CRUD
- `lib/features/verification/` - PLH teacher verification queue
- `integration_test/` - Integration tests verifying user flows

## Milestones
| # | Milestone Name | Scope | Dependencies | Status |
|---|----------------|-------|--------------|--------|
| 1 | E2E Testing Suite (`TEST_READY.md`) | Setup test runner and write opaque-box REST API and Flutter integration tests (Tiers 1-4) | None | PLANNED |
| 2 | Laravel API Backend & DB | DB migrations, Sanctum auth, REST API endpoints, seeders, Gemini integration | None | PLANNED |
| 3 | Filament Admin Panel | CRUD resources for students, teachers, classes, holidays, settings, and gallery | M2 | PLANNED |
| 4 | Flutter App Layout & Auth | Green eco-theme setup, role selection login (Student/Teacher) | M2 | PLANNED |
| 5 | Flutter App Student Features | SmartCheck (upload, local checks, AI feedback), CleanTrack, CleanRank | M2, M4 | PLANNED |
| 6 | Flutter App Teacher Features | Regular ranking view, Homeroom management & monitor, PLH verification queue, FCM setup | M2, M4, M5 | PLANNED |
| 7 | Final Milestone Integration | Pass 100% of E2E test suite (Tiers 1-4) and run Adversarial Coverage Hardening (Tier 5) | M1, M2, M3, M4, M5, M6 | PLANNED |

## Interface Contracts
### Authentication
- `POST /api/login`: returns Sanctum token and user profile
  - Input Student: `{ "nis": "...", "password": "..." }`
  - Input Teacher: `{ "nip": "...", "password": "..." }`
  - Input Admin: `{ "email": "...", "password": "..." }`
  - Response: `{ "token": "...", "user": { "id": 1, "name": "...", "role": "student|teacher|admin", ... } }`

### Submissions
- `POST /api/piket/submissions`: Multipart form upload (3-5 images) with current lat/lng
  - Response: `{ "submission_id": 1, "ai_score": 85, "findings": ["lantai kotor"], "status": "pending" }`

### Verification
- `POST /api/piket/verify`: Teacher verification action
  - Input: `{ "submission_id": 1, "status": "approved|rejected|adjusted", "score": 90, "notes": "..." }`
