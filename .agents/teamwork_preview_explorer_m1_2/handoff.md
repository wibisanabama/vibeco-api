# Handoff Report: Laravel API Routes & Controllers (Explorer 2)

## 1. Observation
- Inspected the repository files in `c:\Users\wibis\Documents\Code\Project\vibeco-api\` using `list_dir` and `find_by_name`.
  - Found that it is a standard Laravel 12 skeleton with only a single authenticatable model `app/Models/User.php` and one controller skeleton `app/Http/Controllers/Controller.php`.
  - The `routes/` directory only contains `console.php` (line 5: `routes/console.php`) and `web.php` (line 6: `routes/web.php`). No `routes/api.php` exists.
  - Checked `bootstrap/app.php` and saw it maps only web and commands (lines 8-12):
    ```php
    return Application::configure(basePath: dirname(__DIR__))
        ->withRouting(
            web: __DIR__.'/../routes/web.php',
            commands: __DIR__.'/../routes/console.php',
            health: '/up',
        )
    ```
- Read `teamwork_preview_explorer_m1_3/findings.md` to analyze the Gemini and validation specifications (coordinates, geofencing, holidays).

---

## 2. Logic Chain
1. Since the project is an empty Laravel 12 skeleton, we must establish route maps, controllers, validation logic, and middleware patterns from scratch.
2. In accordance with the role requirements (Students with NIS, Teachers with NIP, Admins with Email), we decided to recommend a **Separate Authenticatables** design:
   - This registers `Student`, `Teacher`, and `Admin` as separate tables and Eloquent models with Sanctum tokens.
   - It is highly decoupled, prevents table bloating, and fits Sanctum's built-in polymorphic tokenable model naturally.
3. To enforce access control over the endpoints:
   - A custom `EnsureUserRole` middleware checks the class type of the authenticated user.
   - It also handles specific teacher sub-roles (`plh` and `homeroom`) dynamically.
4. For Piket Submissions:
   - The student must be validated as being on duty today (meaning they must belong to the active `PiketTeam` assigned to today's day of the week) and they must not double-submit for their class today.
   - The controller then writes to the storage disk, calls the `GeminiService` to score/inspect, and creates a `pending` submission.
5. For Rankings:
   - CleanRank calculates daily, weekly, and monthly statistics on-the-fly by querying average verified (or AI-fallback) scores grouped by class, sorting them descending.
6. For Schedule:
   - Homeroom teachers need full CRUD control over the `PiketTeam` models and members in their class, whereas students only need to read schedule indices.
7. For Verification:
   - PLH teachers require a queue of pending submissions and an endpoint to update statuses (approved, rejected, adjusted) and save verified scores.

---

## 3. Caveats
- **Timezone settings**: Ensuring `config/app.php` is configured to the school's local timezone (e.g. `Asia/Jakarta`) is critical, as dayOfWeekIso (1-7) calculations and time comparisons rely on the server's timezone alignment.
- **Filament Integration**: If the Filament Admin Panel is added later, the developer must ensure Filament's guards are configured correctly to integrate with the separate authenticatables (or use a shared guard if preferred, although separate guards are fully supported in modern Filament).

---

## 4. Conclusion
We recommend:
- Adding `routes/api.php` and registering it in `bootstrap/app.php`.
- Implementing `AuthController` with polymorphic login logic checking `nis`, `nip`, or `email`.
- Implementing `PiketSubmissionController` executing the on-duty validations and saving Gemini-scored submissions.
- Implementing `RankingController` conducting CleanRank aggregate queries.
- Implementing `ScheduleController` featuring homeroom teacher group/member CRUDs and student read-only maps.
- Implementing `VerificationController` servicing the PLH verification queue.
- Registering and using the custom `EnsureUserRole` middleware.

All recommendations, schemas, signatures, and route mappings have been fully documented in `findings.md` in this directory.

---

## 5. Verification Method
1. **Route registration**: Ensure that running `php artisan route:list` shows the correct route endpoints mapped to their respective controllers and middlewares.
2. **Feature Tests (Pest PHP)**:
   - Write E2E tests for `POST /api/login` using different roles (student, teacher, admin) and verify that it returns a valid Sanctum token.
   - Write mock tests for `POST /api/piket/submissions` that simulate valid/invalid time-windows, geofence positions, and verify that it returns the expected status code.
   - Test `POST /api/piket/verify` to ensure only teachers with PLH role can successfully modify submission statuses.
