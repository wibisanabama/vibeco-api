# Plan: ZieClean Implementation Track

This plan outlines the steps for executing the 7 implementation milestones for ZieClean.

## Milestones & Execution Plan

### Milestone 1: Laravel API Backend & DB
- **Objective**: Create migrations, models, seeders, auth endpoints using Sanctum, API endpoints for Piket submissions and rankings, Gemini AI integration.
- **Verification**:
  - Run migrations and seeders (`php artisan migrate:refresh --seed`).
  - Send requests to auth, upload, rankings endpoints and check JSON output.
  - Check Gemini integration mock / live execution returns score (0-100) and findings JSON.

### Milestone 2: Filament Admin Panel
- **Objective**: Build Filament resources for Student, Class, Teacher, Holiday, Settings, and cleanliness photo gallery.
- **Verification**:
  - Load Filament admin panel at `/admin` and authenticate.
  - Verify CRUD operations for all resources.
  - Verify settings page and upload window/geofence modifications persist in database.
  - Check Cleanliness Gallery display and filters.

### Milestone 3: Flutter App Layout & Auth
- **Objective**: Configure Flutter project with green eco-theme, implement Login screen with role selector (Student/Teacher) and NIS/NIP Sanctum token login.
- **Verification**:
  - Compile the app using `flutter build apk --debug`.
  - Verify UI theme, role selector, input validations.
  - Authenticate using valid and invalid credentials; ensure correct page redirection.

### Milestone 4: Flutter App Student Features
- **Objective**: Build SmartCheck tab (uploading 3-5 images, client-side geofence & time checks), CleanTrack history, and CleanRank leaderboards.
- **Verification**:
  - Upload photos using camera/gallery under simulated geofence/time conditions.
  - Verify mock/actual AI score animation and findings list.
  - Verify history tab matches backend records and rankings display leaderboards.

### Milestone 5: Flutter App Teacher Features & FCM
- **Objective**: Class Monitor and Piket Scheduler for homeroom teachers, verification queue for PLH teachers, push notifications with Firebase Cloud Messaging.
- **Verification**:
  - Verify homeroom teacher scheduling interface (creating teams, assigning student/day).
  - Verify PLH verification queue displays pending submissions, details, and allow approve/reject/adjust.
  - Verify FCM notifications are initialized.

### Milestone 6: Integration & Verification (E2E)
- **Objective**: Wait for `TEST_READY.md` to be published by the E2E Testing Orchestrator, then run E2E test suite against all integrated components.
- **Verification**:
  - Run the test suite command specified in `TEST_READY.md`.
  - Pass 100% of E2E tests (Tiers 1-4).

### Milestone 7: Adversarial Hardening (Tier 5)
- **Objective**: Perform white-box vulnerability checks, test boundaries, logic flaws, and optimize performance.
- **Verification**:
  - Challenger identifies gaps and writes adversarial tests.
  - Worker fixes them, and Reviewer validates.
  - Forensic Audit passes cleanly.
