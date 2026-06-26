# Scope: E2E Testing Track

## Architecture
This track designs and implements a comprehensive, requirement-driven, opaque-box test suite for the ZieClean school cleanliness management system. The test cases verify both the Laravel API endpoints and the Flutter application behaviors, completely independent of backend/frontend implementation choices.

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| 1 | Test Design & Feature Inventory | Define features and design Tier 1, 2, 3, and 4 test cases in `TEST_INFRA.md` | None | DONE |
| 2 | REST API E2E Test Suite | Implement API level test cases for Tiers 1-4 verifying auth, uploads, scoring, verification, rankings | M1 | PLANNED |
| 3 | Flutter Integration E2E Test Suite | Implement Flutter UI integration test cases for Tiers 1-4 verifying login, upload screens, rankings, verification queues | M1 | DONE |
| 4 | Test Readiness Declaration | Verify all tests can run and publish `TEST_READY.md` at project root | M2, M3 | PLANNED |
