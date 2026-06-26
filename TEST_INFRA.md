# Test Infrastructure and Design Document (TEST_INFRA.md)

This document outlines the testing infrastructure, mocking strategies, and the design of the end-to-end (E2E) test suite for the **ZieClean** school cleanliness management system. The test cases verify both the Laravel API endpoints and the Flutter application behaviors, completely independent of backend/frontend implementation choices.

---

## 1. System Core Features (N = 9)

The ZieClean system is evaluated against the following nine (9) core features:

1. **User Authentication & Role-Based Access Control (RBAC)**: Polymorphic Sanctum token-based authentication for Students (NIS), Teachers (NIP), and Admins (email), along with role validation.
2. **Piket Schedule Management**: homeroom teacher CRUD operations for scheduling piket teams and assigning students to days of the week.
3. **Daily SmartCheck (Piket Upload)**: student upload of classroom cleanliness photos (3-5 images), capturing device coordinates and returning scores/findings.
4. **AI Cleanliness Scoring (Gemini AI Integration)**: server-side integration with the Gemini multimodal API to evaluate uploaded photos and generate scores (0-100) and findings.
5. **Teacher Verification Workflow**: PLH teacher validation queue, allowing approval, rejection, or score adjustments with notes.
6. **CleanRank Leaderboard**: dynamic class rankings aggregated daily, weekly, and monthly, with highlighted markers for the user's own class.
7. **School Geofencing**: verification of device GPS coordinates against configured school location and radius (validated client-side and server-side).
8. **Upload Time Window**: client-side countdown and server-side verification of uploads within a configured daily time window.
9. **Holidays & Sundays Enforcement**: automated blocking of uploads on Sundays and configured holiday dates on both client and server sides.

---

## 2. Test Strategy & Infrastructure

### 2.1 E2E REST API Testing (Backend)
- **Framework**: Pest PHP / PHPUnit.
- **Database**: SQLite (in-memory) or MySQL test database (`vibeco_api_test`) with migrations and seeders executed before runs.
- **Mocking**: The Gemini API client and Firebase Cloud Messaging (FCM) dispatchers are mocked to return predictable outputs and prevent network dependencies.

### 2.2 E2E UI Integration Testing (Frontend)
- **Framework**: Flutter `integration_test` package.
- **Environment**: Automated execution on target emulator/device using driver scripts.
- **Mocking**: HTTP client is configured to connect to a local mock server or a running test instance of the Laravel API. GPS location is mocked using system-level mock location providers or client-side service overrides.

### 2.3 External Service Mocking Strategies
- **Gemini API Mock**: Intercepts outgoing HTTP calls to the Gemini endpoint and returns predefined responses:
  - **Success Mock**: Returns a score of `85` and findings `["lantai kotor", "papan tulis belum dihapus"]`.
  - **Perfect Mock**: Returns a score of `100` and findings `[]`.
  - **Failure Mock**: Simulates HTTP 500 error or connection timeout.
- **Firebase Cloud Messaging (FCM) Mock**: Intercepts push notification dispatches, verifies notification payload matches expectations, and stores notifications in a mock queue instead of making real Firebase calls.
- **GPS Location Mock**: Overrides the Geolocator package in Flutter tests to inject custom coordinates:
  - **Inside School**: Matches school lat/lng settings exactly.
  - **Outside School**: Points to coordinates > 1 km away.

---

## 3. Test Case Registry

### Tier 1: Feature Coverage (N = 9 features * 5 tests = 45 tests)

This tier ensures basic functionality of every feature operates correctly under nominal conditions.

| Test ID | Feature | Description | Preconditions | Input/Steps | Expected Result / Assertions |
| --- | --- | --- | --- | --- | --- |
| **T1_AUTH_01** | Auth | Student login via NIS | Student exists in database | Send POST to `/api/login` with NIS and password | HTTP 200; returns valid Sanctum token and student profile role |
| **T1_AUTH_02** | Auth | Teacher login via NIP | Teacher exists in database | Send POST to `/api/login` with NIP and password | HTTP 200; returns valid Sanctum token and teacher profile role |
| **T1_AUTH_03** | Auth | Admin login via Email | Admin exists in database | Send POST to `/api/login` with Email and password | HTTP 200; returns valid Sanctum token and admin profile role |
| **T1_AUTH_04** | Auth | User logout | User is authenticated | Send POST to `/api/logout` with bearer token | HTTP 200; token is revoked; subsequent requests return 401 |
| **T1_AUTH_05** | Auth | Get profile (me) | User is authenticated | Send GET to `/api/me` with bearer token | HTTP 200; returns user details matching the current token |
| **T1_SCHED_01** | Piket Schedule | Create piket team | Homeroom teacher authenticated | Send POST to `/api/piket/teams` to create a new team | HTTP 201; team created successfully in DB |
| **T1_SCHED_02** | Piket Schedule | Assign students to team | Team exists in class | Send POST to `/api/piket/teams/{id}/students` with list of student IDs | HTTP 200; students linked to the piket team in DB |
| **T1_SCHED_03** | Piket Schedule | Schedule team to a day | Team exists | Send POST to `/api/piket/schedule` with team ID and day name (Monday) | HTTP 200; team assigned to day of week successfully |
| **T1_SCHED_04** | Piket Schedule | View class schedule | Student authenticated | Send GET to `/api/piket/schedule` for student's class | HTTP 200; returns weekly schedule with correct teams and days |
| **T1_SCHED_05** | Piket Schedule | Edit piket schedule | Homeroom teacher authenticated | Send PUT to `/api/piket/schedule/{id}` changing day from Monday to Wednesday | HTTP 200; schedule reflects Wednesday in DB |
| **T1_UPLOAD_01** | Piket Upload | Successful photo upload | Student on duty today, inside school, in time window | Send multipart POST to `/api/piket/submissions` with 3 images and coordinates | HTTP 201; submission record created with status `pending` |
| **T1_UPLOAD_02** | Piket Upload | Upload exactly 3 photos | Student on duty today | Send upload request with exactly 3 images | HTTP 201; server accepts and saves 3 image paths |
| **T1_UPLOAD_03** | Piket Upload | Upload exactly 5 photos | Student on duty today | Send upload request with exactly 5 images | HTTP 201; server accepts and saves 5 image paths |
| **T1_UPLOAD_04** | Piket Upload | Get submission details | Submission exists | Send GET to `/api/piket/submissions/{id}` | HTTP 200; returns score, findings list, images, and status |
| **T1_UPLOAD_05** | Piket Upload | View history (CleanTrack) | Student authenticated | Send GET to `/api/piket/submissions` for student's class | HTTP 200; returns list of historical submissions for the class |
| **T1_AI_01** | AI Scoring | Trigger Gemini analysis | Photos uploaded successfully | Backend intercepts photo upload | Dispatches job calling Gemini API client with photos |
| **T1_AI_02** | AI Scoring | Save AI score | Gemini client returns score | Mock Gemini response to return score 85 | DB records score `85` in `ai_score` field |
| **T1_AI_03** | AI Scoring | Save AI findings | Gemini client returns findings | Mock Gemini response to return `["lantai kotor"]` | DB records JSON array `["lantai kotor"]` in `findings` field |
| **T1_AI_04** | AI Scoring | Return AI output to API | Submission upload completed | Perform upload request | API response payload contains AI score and findings |
| **T1_AI_05** | AI Scoring | UI processing feedback | Flutter app upload action | Trigger upload in Flutter UI | UI displays "AI is processing..." loading state indicator |
| **T1_VERIFY_01** | Teacher Verification | List pending queue | PLH teacher authenticated | Send GET to `/api/piket/verifications/pending` | HTTP 200; returns list of submissions with status `pending` |
| **T1_VERIFY_02** | Teacher Verification | Approve AI assessment | PLH teacher authenticated | Send POST to `/api/piket/verify` with status `approved` | HTTP 200; status changes to `approved`, final score matches AI score |
| **T1_VERIFY_03** | Teacher Verification | Reject submission | PLH teacher authenticated | Send POST to `/api/piket/verify` with status `rejected` | HTTP 200; status changes to `rejected`, final score is 0 |
| **T1_VERIFY_04** | Teacher Verification | Adjust score with notes | PLH teacher authenticated | Send POST to `/api/piket/verify` with status `adjusted`, score 90, notes | HTTP 200; status is `adjusted`, final score is 90, notes saved |
| **T1_VERIFY_05** | Teacher Verification | Class monitor breakdown | Homeroom teacher authenticated | Send GET to `/api/class/monitor` for teacher's class | HTTP 200; returns per-team performance and detailed scores |
| **T1_RANK_01** | CleanRank | Get daily rankings | User authenticated | Send GET to `/api/rankings/daily` | HTTP 200; list of classes sorted by daily average score (descending) |
| **T1_RANK_02** | CleanRank | Get weekly rankings | User authenticated | Send GET to `/api/rankings/weekly` | HTTP 200; list of classes sorted by weekly average score (descending) |
| **T1_RANK_03** | CleanRank | Get monthly rankings | User authenticated | Send GET to `/api/rankings/monthly` | HTTP 200; list of classes sorted by monthly average score (descending) |
| **T1_RANK_04** | CleanRank | Highlight user's class | Flutter UI loaded | View rankings page on Flutter client | User's own class is highlighted with distinct color styling |
| **T1_RANK_05** | CleanRank | Dynamic rankings update | Submission verified | Recalculate daily rankings after a score adjustment | Rankings list shows updated scores and positions dynamically |
| **T1_GEO_01** | Geofencing | Set geofence coordinates | Admin authenticated | Send POST to `/api/settings/geofence` with lat, lng, and radius (50m) | HTTP 200; geofence settings updated in database |
| **T1_GEO_02** | Geofencing | Inside geofence client check | GPS location mocks school | Open upload screen on Flutter client | App detects user is at school; enables upload button |
| **T1_GEO_03** | Geofencing | Inside geofence server validation | Coordinates mock school | Send upload request with lat, lng within radius | HTTP 201; server validates location and processes upload |
| **T1_GEO_04** | Geofencing | View distance in app | GPS location mocked | View upload screen on Flutter client | App displays current distance to school (e.g. "12 meters away") |
| **T1_GEO_05** | Geofencing | Get school location settings | User authenticated | Send GET to `/api/settings` | HTTP 200; payload contains correct school lat, lng, and radius |
| **T1_TIME_01** | Upload Time Window | Set time window | Admin authenticated | Send POST to `/api/settings/time-window` with start 06:00 and end 08:00 | HTTP 200; time window updated in database |
| **T1_TIME_02** | Upload Time Window | Within time window client check | Current time mock is 07:00 | Open upload screen on Flutter client | App detects window is active; displays countdown and upload button |
| **T1_TIME_03** | Upload Time Window | Within time window server check | Request received at 07:00 | Send upload request | HTTP 201; server validates request timestamp and processes upload |
| **T1_TIME_04** | Upload Time Window | Get time settings | User authenticated | Send GET to `/api/settings` | HTTP 200; payload contains correct start and end times |
| **T1_TIME_05** | Upload Time Window | Show closed message UI | Current time mock is 09:00 | Open upload screen on Flutter client | App displays "Upload window closed" and disables submit |
| **T1_HOLI_01** | Holidays | Register holiday date | Admin authenticated | Send POST to `/api/settings/holidays` with date "2026-07-04" | HTTP 201; holiday registered in DB |
| **T1_HOLI_02** | Holidays | Check workday validation | Current date is a Monday | Send upload request | HTTP 201; server detects weekday and processes upload |
| **T1_HOLI_03** | Holidays | Sunday auto-holiday check | Current date is a Sunday | Send upload request | HTTP 403; server automatically rejects Sunday uploads |
| **T1_HOLI_04** | Holidays | Show holiday UI screen | Current date is "2026-07-04" | Open upload screen on Flutter client | App displays "Upload disabled today due to holiday" |
| **T1_HOLI_05** | Holidays | List holiday calendar | User authenticated | Send GET to `/api/settings/holidays` | HTTP 200; returns array of registered holiday dates |

---

### Tier 2: Boundary & Corner Cases (N = 9 features * 5 tests = 45 tests)

This tier ensures robust error handling and constraints verification under non-nominal conditions.

| Test ID | Feature | Scenario / Input | Preconditions | Expected Result / Assertions |
| --- | --- | --- | --- | --- |
| **T2_AUTH_01** | Auth | Login with empty NIS/NIP/Email | None | HTTP 422; validation message stating credentials are required |
| **T2_AUTH_02** | Auth | Login with incorrect password | User exists in DB | HTTP 401; response message: "Invalid credentials" |
| **T2_AUTH_03** | Auth | Access protected route with bad token | Invalid header token | HTTP 401; Sanctum rejects request |
| **T2_AUTH_04** | Auth | Regular teacher tries homeroom schedule edit | Regular teacher token | HTTP 403; access forbidden |
| **T2_AUTH_05** | Auth | Student attempts PLH verification queue access | Student token | HTTP 403; access forbidden |
| **T2_SCHED_01** | Piket Schedule | Assign same student to multiple days | Student already on Monday | Rejected or handled per policy (validation error or warning) |
| **T2_SCHED_02** | Piket Schedule | Assign student from class B to class A schedule | Homeroom teacher A | HTTP 422; student must belong to the teacher's class |
| **T2_SCHED_03** | Piket Schedule | Schedule team on Sunday | Homeroom teacher | HTTP 422; cannot schedule piket teams on holidays/Sundays |
| **T2_SCHED_04** | Piket Schedule | Retrieve schedule for class with no schedule | Class has no schedule config | HTTP 200; returns empty schedule array gracefully |
| **T2_SCHED_05** | Piket Schedule | Edit schedule for deleted student | Student ID deleted from DB | HTTP 404/422; foreign key check fails |
| **T2_UPLOAD_01** | Piket Upload | Upload too few photos (2 files) | Student on duty today | HTTP 422; validation error: minimum 3 photos required |
| **T2_UPLOAD_02** | Piket Upload | Upload too many photos (6 files) | Student on duty today | HTTP 422; validation error: maximum 5 photos allowed |
| **T2_UPLOAD_03** | Piket Upload | Duplicate upload on the same day | Team already uploaded today | HTTP 400; validation message: class has already submitted today |
| **T2_UPLOAD_04** | Piket Upload | Student not scheduled today attempts upload | Student not on duty today | HTTP 403; only piket team scheduled for today can upload |
| **T2_UPLOAD_05** | Piket Upload | Upload non-image files (e.g. PDF/TXT) | Student on duty today | HTTP 422; file format must be jpeg, png, or webp |
| **T2_AI_01** | AI Scoring | Gemini API times out or is offline | Backend sends request to Gemini | Backend catches error; saves submission with `pending_ai` fallback status |
| **T2_AI_02** | AI Scoring | Gemini returns score > 100 or < 0 | Gemini returns `150` or `-5` | Backend intercepts and caps score to `100` or `0` in DB |
| **T2_AI_03** | AI Scoring | Gemini returns invalid/corrupted JSON | Response string is not JSON | Backend handles parsing error; sets AI score to 0 and flags for verification |
| **T2_AI_04** | AI Scoring | Gemini returns empty findings array | Clean room (100 score) | DB parses successfully; stores empty array `[]` in DB |
| **T2_AI_05** | AI Scoring | Missing API Key configuration | Server environment missing key | HTTP 500 or uses mock mode with warning logs |
| **T2_VERIFY_01** | Teacher Verification | Override score outside 0-100 (e.g. 110) | PLH teacher token | HTTP 422; score override must be between 0 and 100 |
| **T2_VERIFY_02** | Teacher Verification | Re-verify already verified submission | Submission status is `approved` | HTTP 400; submission is already completed |
| **T2_VERIFY_03** | Teacher Verification | Regular teacher tries to verify | Regular teacher token | HTTP 403; access forbidden |
| **T2_VERIFY_04** | Teacher Verification | Verify with notes exceeding max length | Notes length > 1000 chars | HTTP 422; validation error: notes field too long |
| **T2_VERIFY_05** | Teacher Verification | Verify non-existent submission ID | Submission ID 9999 | HTTP 404; submission not found |
| **T2_RANK_01** | CleanRank | List rankings when database is empty | No classes or scores in DB | HTTP 200; returns list of classes with score `0` or empty array |
| **T2_RANK_02** | CleanRank | Ranking tie-break scenario | Two classes have same average score | System sorts them alphabetically by class name |
| **T2_RANK_03** | CleanRank | Weekly average across month boundary | Submissions exist in both months | Averages calculated across exact past 7 days correctly |
| **T2_RANK_04** | CleanRank | Exclude unverified and rejected scores | Submissions are pending/rejected | Daily score excludes pending/rejected items from rankings |
| **T2_RANK_05** | CleanRank | Multiple submissions division logic | Two submissions in one week | Weekly score divides sum by active school days, not submissions |
| **T2_GEO_01** | Geofencing | Upload exactly on radius border (50m) | Coordinates exactly at 50m | HTTP 201; boundary value is inclusive, upload allowed |
| **T2_GEO_02** | Geofencing | Upload 1 meter outside radius (51m) | Coordinates at 51m | HTTP 403; boundary value exclusive, upload rejected |
| **T2_GEO_03** | Geofencing | Upload with missing GPS coordinates | Payload has null lat/lng | HTTP 422; coordinates required for geofenced upload |
| **T2_GEO_04** | Geofencing | Extreme location coordinates (anti-meridian) | GPS near anti-meridian | System computes geodistance correctly without overflow |
| **T2_GEO_05** | Geofencing | Radius setting set to 0 | Admin updates radius to 0m | All uploads are rejected as outside geofence |
| **T2_TIME_01** | Upload Time Window | Upload exactly at start time (06:00:00) | Current time 06:00:00 | HTTP 201; window start inclusive, upload allowed |
| **T2_TIME_02** | Upload Time Window | Upload exactly at end time (08:00:00) | Current time 08:00:00 | HTTP 201; window end inclusive, upload allowed |
| **T2_TIME_03** | Upload Time Window | Upload 1 second after end time (08:00:01) | Current time 08:00:01 | HTTP 403; upload time window expired, upload rejected |
| **T2_TIME_04** | Upload Time Window | Reverse start/end config (18:00-08:00) | Admin tries overnight config | Filament panel rejects validation or system handles gracefully |
| **T2_TIME_05** | Upload Time Window | Time zone spoofing (client clock offset) | Client clock set to active window | Server uses its internal UTC/WIB time; rejects spoofed request |
| **T2_HOLI_01** | Holidays | Upload on a holiday date | Current date is a registered holiday | HTTP 403; upload blocked on holidays |
| **T2_HOLI_02** | Holidays | Direct API upload bypass on Sunday | Sunday date | HTTP 403; server rejects upload with holiday message |
| **T2_HOLI_03** | Holidays | Upload 1 second before holiday (23:59:59) | Date is eve of holiday | HTTP 201; allowed since date is not yet holiday |
| **T2_HOLI_04** | Holidays | Register duplicate holiday date | Admin inputs duplicate date | Filament resource returns database validation error |
| **T2_HOLI_05** | Holidays | Register holiday on a Sunday | Admin inputs Sunday date | System registers successfully; Sunday auto-blocks regardless |

---

### Tier 3: Cross-Feature Combinations (N = 9 tests)

This tier verifies combinations and interactions between two or more core features of the system.

- **T3_COMB_01: Auth + Piket Schedule + Piket Upload**
  - **Description**: Verifies that only an authenticated student who is assigned to today's piket team for their specific class can successfully upload photos.
  - **Preconditions**: Student is authenticated. They are on Class A. Tuesday team consists of Student X. Today is Tuesday.
  - **Steps**:
    1. Authenticate Student Y (not on Tuesday duty). Send upload request for Class A. -> *Expected: 403 Forbidden.*
    2. Authenticate Student X (on duty). Send upload request for Class A. -> *Expected: 201 Created.*
- **T3_COMB_02: Piket Upload + Geofencing + Time Window**
  - **Description**: Student attempts to upload inside the geofence but outside the time window, or inside the window but outside the geofence.
  - **Preconditions**: Upload time window is 06:00-08:00. Geofence is 50m.
  - **Steps**:
    1. Send upload at 09:00 from school coordinates. -> *Expected: 403 Rejected (Time Window).*
    2. Send upload at 07:00 from home coordinates (1.2 km). -> *Expected: 403 Rejected (Geofence).*
- **T3_COMB_03: Piket Upload + AI Scoring + Teacher Verification**
  - **Description**: Verifies the end-to-end score lifecycle: upload triggers AI scoring, saving a raw score, which is then adjusted by a PLH teacher, saving a final score.
  - **Preconditions**: Student is scheduled today, within geofence and time window.
  - **Steps**:
    1. Upload 3 photos. -> *Expected: 201 Created. AI score saves as 85. Status is 'pending'.*
    2. PLH teacher submits verification: status `adjusted`, score `90`, notes "Cleaned well, adjusted". -> *Expected: 200 OK. Final score updates to 90, status becomes 'adjusted'.*
- **T3_COMB_04: Teacher Verification + CleanRank Leaderboard**
  - **Description**: Verifies that rankings are recalculated and updated dynamically after a PLH teacher verifies a submission.
  - **Preconditions**: Class A daily score is currently 0. Class B daily score is 80.
  - **Steps**:
    1. Student uploads Class A piket photos. -> *Expected: Rank daily leaderboard unchanged (Class A still 0/pending).*
    2. PLH teacher verifies Class A submission with a score of 90. -> *Expected: Leaderboard updates. Class A occupies Rank 1 (score 90), Class B occupies Rank 2 (score 80).*
- **T3_COMB_05: Piket Upload + Holidays/Sundays + Time Window**
  - **Description**: Student attempts to upload during the correct time window (07:00) but on a holiday.
  - **Preconditions**: Date is registered as holiday. Time window is active.
  - **Steps**:
    1. Send upload request on holiday at 07:00. -> *Expected: 403 Rejected with holiday message.*
- **T3_COMB_06: Piket Schedule + User Authentication (RBAC)**
  - **Description**: A student or regular teacher attempts to write to the piket schedule of another class or their own class.
  - **Preconditions**: Homeroom teacher of Class A is authenticated. Student X of Class A is authenticated.
  - **Steps**:
    1. Student X attempts POST to `/api/piket/schedule` for Class A. -> *Expected: 403 Forbidden.*
    2. Homeroom teacher A attempts POST to `/api/piket/schedule` for Class B. -> *Expected: 403 Forbidden.*
    3. Homeroom teacher A attempts POST to `/api/piket/schedule` for Class A. -> *Expected: 200 OK.*
- **T3_COMB_07: Piket Schedule + Piket Upload + Geofencing**
  - **Description**: Student belongs to today's team, uploads within time window, but is outside the geofence.
  - **Preconditions**: Today is Wednesday. Student X is scheduled for Wednesday piket. Geofence is active.
  - **Steps**:
    1. Student X uploads photos from outside geofence. -> *Expected: 403 Rejected (outside school boundary).*
- **T3_COMB_08: Holidays/Sundays + Geofencing + Upload Time Window Settings**
  - **Description**: Admin updates settings (geofence, time window, holiday calendar) and verifies they apply immediately to student upload validations.
  - **Preconditions**: Admin is authenticated. Student is about to upload.
  - **Steps**:
    1. Admin sets holiday to today. Student uploads. -> *Expected: 403 Rejected.*
    2. Admin deletes holiday. Student uploads. -> *Expected: 201 Created.*
- **T3_COMB_09: Auth + Teacher Verification + CleanRank**
  - **Description**: Student checks rankings, PLH teacher verifies cleanliness, student refreshes and sees updated leaderboard rankings and own class highlight.
  - **Preconditions**: Student is authenticated.
  - **Steps**:
    1. Student opens rankings screen. Class A is rank 3.
    2. PLH teacher verifies Class A submission with a score of 98.
    3. Student pulls to refresh rankings. Class A is rank 1, highlighted in green.

---

### Tier 4: Real-World Application Scenarios (at least 5 tests)

This tier simulates full user journeys covering multiple features, components, and roles over simulated time.

#### T4_SCEN_01: Student Daily Cleaning & Upload Flow
- **Description**: A student logs in, completes classroom cleaning duty, opens the app within the time window and at school, captures/uploads photos, views the AI score, and confirms the submission appears in history.
- **Steps**:
  1. Student logs in via NIS. UI redirects to Dashboard.
  2. Dashboard displays countdown: "Upload Closes in 1h 15m" and "You are at School".
  3. Student navigates to SmartCheck tab and captures 3 photos.
  4. Student clicks submit. UI displays "AI is scoring your classroom...".
  5. API executes: receives images, coordinates, calls Gemini mock. DB inserts submission with `ai_score: 85`, `findings: ["papan tulis kotor"]`.
  6. Flutter app receives response. Displays score `85` with an eco-friendly feedback animation and lists findings.
  7. Student navigates to CleanTrack. Sees Tuesday submission with a badge "Pending Verification".

#### T4_SCEN_02: PLH Teacher Verification & Leaderboard Update
- **Description**: A PLH teacher logs in, checks the verification queue, adjusts the score of a pending submission, and verifies that the leaderboard changes immediately for all users.
- **Steps**:
  1. PLH teacher logs in via NIP. UI redirects to Verification Queue.
  2. Queue lists the pending Class 10-A submission from `T4_SCEN_01`.
  3. PLH teacher taps the item, views the 3 classroom images, the AI score of 85, and the finding "papan tulis kotor".
  4. Teacher overrides score to `90` (since papan tulis was clean, only a small smudge), adds notes: "Sangat bersih, papan tulis hanya berdebu sedikit", and clicks approve.
  5. DB updates status to `adjusted`, final score to `90`.
  6. Student logs in and checks CleanTrack. Sees score updated to `90` with the teacher's notes.
  7. Student checks CleanRank. Daily leaderboard aggregates this score, placing Class 10-A at Rank 1.

#### T4_SCEN_03: Homeroom Teacher Mid-week Schedule Adjustment & Monitor
- **Description**: A homeroom teacher logs in, adjusts the piket team schedule mid-week, monitors the class's daily cleanliness scores, and checks the per-team performance breakdown.
- **Steps**:
  1. Homeroom teacher logs in via NIP. UI redirects to Class Monitor.
  2. Teacher taps "Manage Piket", selects Team C, adds Student Z, and re-assigns them to Thursday (replacing Team D).
  3. On Thursday, Student Z logs in, opens the app, uploads classroom photos.
  4. Gemini scores the classroom `95`. PLH teacher approves score.
  5. Homeroom teacher logs in, opens Class Monitor, and views Thursday's daily score `95` and reviews Team C's detailed performance log showing student participations.

#### T4_SCEN_04: Out-of-bounds Geofence & Recovery Flow
- **Description**: A student attempts to upload photos from home (outside geofence), gets blocked, travels to school, enters the geofence, and successfully completes the upload.
- **Steps**:
  1. Student on duty opens the app at 07:00 at home (1.2 km from school).
  2. App geofence check triggers: displays "Too far from school (1.2 km)" in red, and the camera/submit button is disabled.
  3. Student attempts direct POST to `/api/piket/submissions` via postman. Server responds with HTTP 403: "Access denied: outside school geofence".
  4. Student travels to school. Upon arrival (within 30m of school lat/lng), app displays "You are at school" in green and enables the camera/submit button.
  5. Student captures 3 photos and submits successfully.

#### T4_SCEN_05: Holiday Blocking & Next Business Day Resumption
- **Description**: Admin registers a holiday, student attempt is blocked on that day on both client and server, and the system resumes regular operation on the next school day.
- **Steps**:
  1. Admin logs into Filament, navigates to Holiday Resource, and adds "2026-06-29" (Monday) as a holiday.
  2. On Monday, Student on duty opens app. App displays "Holiday - Upload Disabled" and blocks camera.
  3. Student sends direct POST request. Server returns HTTP 403: "Uploads are disabled on holidays".
  4. On Tuesday, 30th June, Student on Tuesday duty opens the app.
  5. No holiday is registered. App enables upload. Student uploads successfully.

---

## 4. Test Execution & Verification

To run E2E tests across both target platforms, execute the following commands in the respective workspace terminals.

### 4.1 Running Laravel REST API E2E Tests (Backend)
Navigate to `c:\Users\wibis\Documents\Code\Project\vibeco-api` and run:
```powershell
# Copy test environment config
copy .env.example .env.testing

# Run database migrations and seed the test database
php artisan migrate:refresh --seed --env=testing

# Execute the E2E API tests via Pest
./vendor/bin/pest
```

### 4.2 Running Flutter Integration E2E Tests (Frontend)
Navigate to `c:\Users\wibis\Documents\Code\Project\vibeco-app` and run:
```powershell
# Run all E2E integration tests on the target Android emulator
flutter test integration_test/app_e2e_test.dart
```
