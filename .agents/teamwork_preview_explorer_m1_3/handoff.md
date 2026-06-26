# Handoff Report: Gemini & Validation Explorer (Explorer 3)

## 1. Observation
- Checked the existing directories and files in `c:\Users\wibis\Documents\Code\Project\vibeco-api\` via `list_dir`. The project is a standard Laravel 12 skeleton.
- Found the files in `app/`:
  - `Http/Controllers/Controller.php`
  - `Models/User.php`
  - `Providers/AppServiceProvider.php`
- Found the files in `database/migrations/`:
  - `0001_01_01_000000_create_users_table.php`
  - `0001_01_01_000001_create_cache_table.php`
  - `0001_01_01_000002_create_jobs_table.php`
- In `composer.json`, there are no specific libraries installed for Sanctum, Gemini, or Geofencing. The dependencies are:
  - `"laravel/framework": "^12.0"`
  - `"laravel/tinker": "^2.10.1"`
- In `tests/`, verified that Pest PHP is configured as the test runner:
  - `tests/Pest.php` contains: `pest()->extend(Tests\TestCase::class)->in('Feature');`

---

## 2. Logic Chain
1. Since the project is a standard Laravel 12 skeleton with no custom models or migrations yet, the database tables for settings (`app_settings`) and holidays (`holidays`) must be created from scratch during Milestone 2.
2. Based on the requirements for Gemini AI API integration:
   - A server-side API key must be configured in `config/services.php` and loaded from `.env`.
   - Instead of pulling in large third-party libraries that might create version conflicts, Laravel's native `Http` client can send requests directly to the Gemini API (`gemini-1.5-flash` or `gemini-2.5-flash`).
   - Using the `responseMimeType: 'application/json'` and `responseSchema` options of the Gemini API ensures that the response is reliably returned as structured JSON containing `score` and `findings`.
3. Based on the validation requirements (time-window, geofencing, holidays):
   - These are business-logic constraints that can be checked by querying the database (`app_settings` and `holidays` tables).
   - Isolating these rules in a `SubmissionValidationService` keeps the code highly testable and reusable (e.g., both within controllers and command-line checks).
   - By calculating the distance using the Haversine formula (implemented in PHP), the geofence check can determine if the submission coordinates fall within the school's configured boundary.
   - Using Laravel's Form Requests (`StorePiketSubmissionRequest`) allows these checks to run transparently after basic validation, generating uniform 422 JSON validation responses.

---

## 3. Caveats
- **Timezone alignment**: The time-window validation assumes that the server timezone matches the school's timezone (e.g., `Asia/Jakarta` for WIB). If the server is hosted in a different region, `config/app.php` timezone must be configured correctly or timezone-aware matching must be enforced.
- **Form Request vs Middleware**: Both integration methods were provided. Form Requests are recommended for standard API routing since they tie naturally into field validations, but if the orchestrator prefers pipeline separation, route middleware is also viable.

---

## 4. Conclusion
We recommend:
- Creating `app_settings` and `holidays` tables in DB migrations.
- Writing a `GeminiService` using Laravel's `Http` facade targeting the `gemini-1.5-flash` endpoint with structured JSON outputs.
- Writing a `SubmissionValidationService` encapsulating the Sunday/Holiday checks, Time-window verification, and Geofence validation (using the Haversine formula).
- Binding these validations in `StorePiketSubmissionRequest` to return structured errors to the mobile app.

---

## 5. Verification Method
1. **Settings and Holiday DB models**: Inspect database migration files and run `php artisan migrate`. Ensure that tables are successfully generated.
2. **Pest PHP Unit/Feature tests**:
   - Run `php artisan test` (or `./vendor/bin/pest`) to execute the test suite.
   - Use `Http::fake()` to verify that the Gemini service parses response structure correctly without sending outbound network requests.
   - Seed dummy coordinates and settings in tests to verify that the validation service accurately rejects submissions out of bounds or outside specified hours.
