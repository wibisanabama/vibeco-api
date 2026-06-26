## 2026-06-26T04:48:59Z
Implement Milestone 1 (Laravel API Backend & DB) for the ZieClean project.
1. Database Migrations, Models & Relations:
   - Create migrations for: admins, teachers, school_classes, piket_teams, students, users (with polymorphic relation userable_type and userable_id, login_identifier, password), piket_submissions, daily_class_scores, monthly_class_scores, holidays, and app_settings.
   - Design corresponding Eloquent models. Ensure polymorphic relations morph correctly between User and Student/Teacher/Admin.
2. Sanctum & Authentication:
   - Install and configure Laravel Sanctum if not already present.
   - Implement AuthController with /api/login, /api/logout, and /api/me.
   - /api/login must polymorphically authenticate:
     * Students (NIS + password)
     * Teachers (NIP + password)
     * Admins (email + password)
     * Generate and return Sanctum plainTextToken.
3. Middleware & Services:
   - Implement EnsureUserRole middleware to check student/teacher/admin roles and teacher sub-roles (homeroom, plh).
   - Implement GeminiService using Laravel's Http client to send uploaded images (3-5 photos) to the Gemini API, requesting a structured JSON containing a score (0-100) and an array of findings.
   - Implement SubmissionValidationService to perform time-window check, geofencing (Haversine formula), and holiday/Sunday checks.
4. API Endpoints & Business Logic:
   - /api/piket/submissions (POST): upload 3-5 photos, validate against time, geofencing, holidays, and verify student is on duty today. Call GeminiService. Save the submission.
   - /api/piket/history (GET): return submission log history for students (their class only) and teachers (filterable).
   - /api/rankings (GET): calculate and return class rankings by daily, weekly, or monthly intervals.
   - /api/schedule (GET): display piket teams.
   - /api/schedule/my-team (GET): display logged-in student's team.
   - /api/piket/verification-queue (GET): PLH teacher verification queue.
   - /api/piket/verify (POST): PLH teacher verification (approve, reject, or adjust score/notes).
5. Database Seeder:
   - Implement DatabaseSeeder (or separate seeders) with:
     * 1 Admin: admin@zieclean.sch.id (password: password)
     * 3 Teachers: 1 regular, 1 homeroom (assigned to class 10-A), 1 PLH.
     * 3 Classes: 10-A (homeroom: Teacher 2), 11-A (no homeroom), 12-A (no homeroom).
     * 15 Students: 5 per class (NIS: 10001-10005, 11001-11005, 12001-12005, password: password).
     * Piket Teams: Monday to Friday teams per class, each assigning exactly 1 student of that class.
     * App settings: upload window 06:00-08:00, school coordinates -6.200000, 106.816666, radius 100m.
6. Build and Test:
   - Verify that all migrations and seeders run cleanly.
   - Add feature tests for the APIs. Ensure they execute successfully.
