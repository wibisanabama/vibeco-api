# Scope: Implementation Track

## Architecture
This track coordinates the end-to-end implementation of the Laravel REST API backend, the Filament admin panel, and the Flutter mobile application based on the requirements in `ORIGINAL_REQUEST.md`.

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| 1 | Laravel API Backend & DB | Database migrations, models, seeders, Sanctum auth, API endpoints, Gemini AI integration, server-side validation | None | IN_PROGRESS |
| 2 | Filament Admin Panel | Filament admin panel resources, calendar picker, settings page, cleanliness photo gallery | M1 | PLANNED |
| 3 | Flutter App Layout & Auth | Green eco-theme configuration, role selection login screens (NIS and NIP login via Sanctum API) | M1 | PLANNED |
| 4 | Flutter App Student Features | SmartCheck (photo upload, geofence check, time-window check), CleanTrack history, CleanRank rankings | M1, M3 | PLANNED |
| 5 | Flutter App Teacher Features | Regular teacher views, Homeroom teacher scheduler & monitor, PLH teacher verification screen, FCM configuration | M1, M3, M4 | PLANNED |
| 6 | Integration & Verification (Tiers 1-4) | Integrate all components and pass 100% of the opaque-box test suite from `TEST_READY.md` | M1, M2, M3, M4, M5 | PLANNED |
| 7 | Adversarial Hardening (Tier 5) | Challenger-led white-box vulnerability testing, edge cases, and code optimization | M6 | PLANNED |
