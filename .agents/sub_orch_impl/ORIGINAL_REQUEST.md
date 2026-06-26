# Original User Request

## Initial Request — 2026-06-26T04:44:48Z

Build "ZieClean" — a production-ready school cleanliness management system for SMA/SMK. Students photograph their classroom after daily cleanliness duty (piket), an AI (Gemini) automatically scores cleanliness, teachers verify the AI's assessment, and classes are ranked. The system has three components: a Flutter mobile app (for students & teachers), a Laravel REST API + Filament admin panel (for administrators), and a MySQL database (XAMPP).

Working directory:
- Flutter app: c:\Users\wibis\Documents\Code\Project\vibeco-app
- Laravel API: c:\Users\wibis\Documents\Code\Project\vibeco-api

Integrity mode: development

## Requirements

### R1. Laravel Backend — REST API & Database

Build a Laravel 12 REST API with MySQL (XAMPP, database: `vibeco_api`). The API serves the Flutter app and powers the Filament admin panel.

**Database schema must include:**
- **Users** — polymorphic: students (NIS + password), teachers (NIP + password), admins (email + password). Use Laravel Sanctum for token-based auth.
- **Classes** — school classes (e.g., "10-A", "11-B", "12-C") for SMA/SMK (grades 10, 11, 12).
- **Piket Teams** — groups of students assigned to cleaning duty. Each team belongs to a class and is assigned to a day of the week (Monday=Team A, Tuesday=Team B, etc.). Managed by the homeroom teacher (guru wali kelas).
- **Piket Submissions** — a daily submission containing 3-5 photos uploaded by a piket team member on duty that day. Includes: AI score (0-100), AI findings (JSON array of issues like "lantai kotor", "papan tulis belum dihapus"), verification status (pending/approved/rejected/adjusted), teacher notes, final score (after teacher adjustment).
- **Daily Class Scores** — aggregated daily cleanliness score per class.
- **Monthly Class Scores** — aggregated monthly cleanliness score per class.
- **Holidays** — dates when photo upload is disabled. Sundays are automatically holidays.
- **App Settings** — upload time window (start/end time, e.g., 06:00-08:00), school geofence (latitude, longitude, radius in meters).

**Teacher roles:**
- Regular teacher (guru biasa) — view-only access to class rankings.
- Homeroom teacher (guru wali kelas) — assigned to a class, manages piket teams/schedule, monitors their class's daily scores, sees per-team performance breakdown (private to homeroom teacher only).
- PLH teacher (guru PLH / Pendidikan Lingkungan Hidup) — validates AI assessments: can approve, reject, or adjust score + add notes.

**API endpoints** must cover: authentication (login/logout/me), piket submissions (upload photos, get AI score, list history), rankings (daily/weekly/monthly), piket schedule management, teacher verification workflow, and all admin CRUD operations.

**AI Integration:** When photos are submitted, the backend sends them to the Gemini API (multimodal) with a structured prompt requesting a cleanliness score (0-100) and a list of findings. The API key is stored server-side only. Store both the AI's raw score and the teacher-verified final score.

### R2. Laravel Admin Panel (Filament)

Build a Filament PHP admin panel accessible via web browser. Admin logs in with email + password.

**Admin features:**
- CRUD for students (name, NIS, class, password)
- CRUD for classes (grade level, class name, homeroom teacher assignment)
- CRUD for teachers (name, NIP, role type, password)
- Holiday management — calendar picker to set holiday dates, Sundays auto-excluded
- Upload time window setting — set daily start/end time for photo uploads
- Geofence setting — set school coordinates (lat/lng) and radius
- Cleanliness gallery — browse all uploaded photos per class per day, view AI score, findings, and PLH teacher verification status

### R3. Flutter Mobile App

Build a Flutter app for Android (primary target) using clean architecture. Green eco-theme color palette. The app connects to the Laravel API.

**Authentication:**
- Login screen with role selector (Student / Teacher)
- Students login with NIS + password
- Teachers login with NIP + password

**Student features (3 main tabs: SmartCheck, CleanTrack, CleanRank):**
- **Daily SmartCheck** — Camera/gallery to capture 3-5 photos of classroom after cleaning. Enforced rules: only piket team members on duty today can upload, only within the upload time window set by admin, only within school geofence radius. After upload, show AI processing state, then display score (0-100) with animated feedback and list of findings.
- **CleanTrack** — Daily history of their class's cleanliness submissions: date, photos, AI score, final score (after teacher verification), status badge (pending/approved/adjusted/rejected).
- **CleanRank** — Leaderboard of all classes ranked by cleanliness score. Three tabs: Daily, Weekly, Monthly. Show rank position, class name, and score. Highlight user's own class.

**Teacher features (role-dependent):**
- **Regular teacher** — View CleanRank only (same as student's CleanRank).
- **Homeroom teacher (wali kelas)** — CleanRank + Piket Management screen (create/edit teams, assign students to teams, assign teams to days of week) + Class Monitor (daily scores for their class, per-team performance breakdown — visible only to homeroom teacher).
- **PLH teacher** — CleanRank + Verification Queue (list of pending submissions, tap to view photos + AI score + findings, can approve/reject/adjust score + add notes).

**Push notifications** (use Firebase Cloud Messaging):
- Morning reminder to piket team on duty
- Notification to student when their submission has been scored
- Notification to PLH teacher when new submission needs verification

### R4. Geofencing & Time Enforcement

The Flutter app must enforce:
- **Time window**: Compare current time against admin-configured upload window. Show countdown or "upload closed" message outside the window.
- **Geofence**: Use device GPS to check if user is within the school's configured radius. Show distance and "too far from school" message if outside.
- Both checks happen client-side before allowing photo upload, with server-side validation as backup.

## Acceptance Criteria

### Backend & Database
- [ ] `php artisan migrate` runs without errors and creates all required tables
- [ ] Seeder creates sample data: 1 admin, 3 teachers (1 of each role), 3 classes (10-A, 11-A, 12-A), 15 students (5 per class), piket teams for each class
- [ ] All API endpoints return correct JSON responses with proper HTTP status codes
- [ ] Sanctum authentication works: login returns token, protected routes reject unauthorized requests
- [ ] Photo upload endpoint accepts multipart form data with 3-5 images
- [ ] Gemini API integration returns structured score (0-100) and findings array
- [ ] Teacher verification endpoint allows approve/reject/adjust with score override and notes
- [ ] Rankings endpoint returns correct ordering by daily/weekly/monthly aggregated scores
- [ ] Upload is rejected outside configured time window (server-side validation)
- [ ] Upload is rejected outside geofence radius (server-side validation)
- [ ] Holiday dates block uploads on those days

### Admin Panel
- [ ] Filament admin panel loads at /admin route
- [ ] All CRUD resources (students, classes, teachers, holidays, settings) are functional
- [ ] Gallery view shows photos grouped by class and date with score/status info

### Flutter App
- [ ] App builds successfully with `flutter build apk --debug`
- [ ] Login works for both students (NIS) and teachers (NIP) with proper role-based navigation
- [ ] Camera capture works and sends photos to API
- [ ] AI score and findings display correctly after photo submission
- [ ] CleanTrack shows historical data for the logged-in student's class
- [ ] CleanRank displays correct leaderboard with daily/weekly/monthly tabs
- [ ] Homeroom teacher can create and manage piket teams and schedules
- [ ] PLH teacher can view pending submissions and approve/reject/adjust scores
- [ ] Geofence check prevents upload when outside school radius
- [ ] Time window check prevents upload outside configured hours
- [ ] Push notifications are configured (FCM setup in place)

### Integration
- [ ] End-to-end flow works: student uploads photos → AI scores → appears in PLH queue → PLH verifies → score reflects in rankings
- [ ] All three components (Flutter, Laravel API, Filament admin) communicate correctly
