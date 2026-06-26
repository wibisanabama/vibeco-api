# Test Plan — E2E Testing Track

## Objectives
1. Inventory all ZieClean system features.
2. Define E2E test cases for 4 tiers (Feature, Boundary, Combinatorial, Real-World Application) and document in `TEST_INFRA.md` at project root.
3. Coordinate development of Laravel API E2E tests and Flutter integration tests.
4. Verify tests pass and publish `TEST_READY.md` at project root.

## Milestones and Sub-tasks
1. **Test Design & Feature Inventory**
   - Identify ZieClean core features: Auth, Piket Schedule, Piket Upload, AI Scoring (mock/real), Teacher Verification, Rankings, Geofencing, Time Windows, Holidays.
   - Design test scenarios for Tiers 1-4.
   - Create `TEST_INFRA.md` at the project root.

2. **REST API E2E Test Suite**
   - Set up API E2E tests in Laravel.
   - Implement Tier 1-4 API test cases using Pest/PHPUnit.
   - Verify Sanctum Auth, upload, AI scoring mock, verification queue, rankings, geofence, and holiday restrictions.

3. **Flutter Integration E2E Test Suite**
   - Set up integration test environment for the Flutter app.
   - Implement Tier 1-4 UI integration test cases using `integration_test` package.
   - Verify login, upload screen, CleanTrack history, CleanRank leaderboards, homeroom management, PLH verification UI.

4. **Test Readiness Declaration**
   - Run both API and Flutter test suites.
   - Ensure 100% pass rate.
   - Generate `TEST_READY.md` at the project root with the test summary and commands.
