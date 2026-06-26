# Findings & Recommendations: Gemini Integration & Submission Validation

## 1. Executive Summary
This report outlines the technical design, database schemas, service architectures, and testing strategies for integrating the **Gemini Multimodal API** and implementing the **Submission Constraints Validation** (time-window, geofencing, holidays) in the Laravel 12 backend for the ZieClean project.

We recommend:
- **Gemini Service**: Direct HTTP-based communication using Laravel's `Http` facade. This avoids third-party SDK overhead and guarantees robustness. We use Gemini's native **Structured Outputs** (`responseMimeType: application/json` and `responseSchema`) to enforce the `score` and `findings` format.
- **Validation**: Encapsulating the validation logic (Haversine formula for geofencing, Holiday lookup, and time comparisons) inside a dedicated `SubmissionValidationService`. This service can be invoked within a Laravel **Form Request** (`StorePiketSubmissionRequest`) to keep controllers lean and ensure standard validation error format.

---

## 2. Database Schema Design

To support dynamic configuration of geofencing and submission time-windows, as well as holiday calendar updates, we propose the following database schemas:

### A. App Settings Migration (`create_app_settings_table.php`)
Stores key-value parameters such as GPS coordinates of the school, allowed geofencing radius, and submission hours.

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string, float, integer, time, json
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
```

### B. Holidays Migration (`create_holidays_table.php`)
Stores school holidays that prevent piket submissions.

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
```

### C. Seeder Definition (`AppSettingSeeder.php`)
Seed the configuration settings needed for validation:

```php
namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'piket_start_time',
                'value' => '06:30',
                'type' => 'time',
                'description' => 'Daily piket submission window opening time (HH:MM)'
            ],
            [
                'key' => 'piket_end_time',
                'value' => '08:00',
                'type' => 'time',
                'description' => 'Daily piket submission window closing time (HH:MM)'
            ],
            [
                'key' => 'school_latitude',
                'value' => '-6.200000',
                'type' => 'float',
                'description' => 'Latitude coordinate of the school center'
            ],
            [
                'key' => 'school_longitude',
                'value' => '106.816666',
                'type' => 'float',
                'description' => 'Longitude coordinate of the school center'
            ],
            [
                'key' => 'geofence_radius_meters',
                'value' => '100',
                'type' => 'integer',
                'description' => 'Allowed submission radius around the school center (in meters)'
            ]
        ];

        foreach ($settings as $setting) {
            AppSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
```

---

## 3. Gemini Multimodal API Integration

We will build a service class that sends uploaded images directly to the Gemini API (`gemini-1.5-flash` or `gemini-2.5-flash` model), enforcing a strict JSON return schema.

### A. Configuration (`config/services.php`)
Add a new driver configuration section:

```php
'gemini' => [
    'key' => env('GEMINI_API_KEY'),
    'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
],
```

### B. Gemini Service Implementation (`App\Services\GeminiService.php`)
This service encodes images to base64, attaches them to the request payload, specifies the system instructions, and requests a structured JSON output.

```php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class GeminiService
{
    protected string $apiKey;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.key');
        $this->model = config('services.gemini.model', 'gemini-1.5-flash');
    }

    /**
     * Analyze school cleanliness images.
     *
     * @param array<string> $imagePaths Absolute file paths of the uploaded images
     * @return array{score: int, findings: array<string>}
     * @throws Exception
     */
    public function analyzeCleanliness(array $imagePaths): array
    {
        if (empty($this->apiKey)) {
            throw new Exception("Gemini API key is not configured.");
        }

        $parts = [
            [
                'text' => "You are an AI inspector for school cleanliness (ZieClean). " .
                          "Analyze the cleanliness of the classroom or school area shown in the provided images. " .
                          "Rate the cleanliness on a scale from 0 to 100, where 0 is extremely dirty and 100 is perfectly clean. " .
                          "List specific cleanliness issues or findings in Indonesian language (e.g. 'lantai kotor', 'meja berantakan', 'sampah berserakan'). " .
                          "Provide your response as a strict JSON object with two fields: " .
                          "- 'score': integer from 0 to 100 " .
                          "- 'findings': array of strings listing the issues " .
                          "Return ONLY the raw JSON object, without markdown formatting."
            ]
        ];

        foreach ($imagePaths as $path) {
            if (!file_exists($path)) {
                continue;
            }

            $mimeType = mime_content_type($path) ?: 'image/jpeg';
            $base64Data = base64_encode(file_get_contents($path));

            $parts[] = [
                'inlineData' => [
                    'mimeType' => $mimeType,
                    'data' => $base64Data
                ]
            ];
        }

        if (count($parts) === 1) {
            throw new Exception("No valid images provided for analysis.");
        }

        // Send request with Structured Outputs configuration
        $response = Http::timeout(30)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}", [
                'contents' => [
                    [
                        'parts' => $parts
                    ]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'score' => [
                                'type' => 'INTEGER',
                                'description' => 'Cleanliness score from 0 (dirty) to 100 (perfectly clean)'
                            ],
                            'findings' => [
                                'type' => 'ARRAY',
                                'items' => [
                                    'type' => 'STRING'
                                ],
                                'description' => 'List of specific cleanliness findings/issues identified in the images'
                            ]
                        ],
                        'required' => ['score', 'findings']
                    ]
                ]
            ]);

        if ($response->failed()) {
            Log::error('Gemini API request failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            throw new Exception("Failed to analyze cleanliness images with Gemini API: " . $response->reason());
        }

        $result = $response->json();
        $responseText = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$responseText) {
            throw new Exception("Invalid response structure from Gemini API.");
        }

        $parsed = json_decode($responseText, true);

        if (json_last_error() !== JSON_ERROR_NONE || !isset($parsed['score']) || !isset($parsed['findings'])) {
            Log::error('Failed to parse Gemini response text', ['text' => $responseText]);
            throw new Exception("Gemini API did not return the expected JSON structure.");
        }

        return [
            'score' => (int) $parsed['score'],
            'findings' => (array) $parsed['findings']
        ];
    }
}
```

---

## 4. Validation Helper and Middleware/FormRequest Structure

To handle the business constraints of the daily SmartCheck uploads (time-window, geofencing, and holidays/Sundays), we recommend isolating the check logic into a separate validator service.

### A. Validation Service (`App\Services\SubmissionValidationService.php`)
This service performs the individual checks.

```php
namespace App\Services;

use App\Models\Holiday;
use App\Models\AppSetting;
use Carbon\Carbon;
use Exception;

class SubmissionValidationService
{
    /**
     * Validate that the submission date is not a Sunday or a holiday.
     *
     * @param Carbon $date
     * @return void
     * @throws Exception
     */
    public function validateHoliday(Carbon $date): void
    {
        // 1. Sunday Check
        if ($date->isSunday()) {
            throw new Exception("Submissions are not allowed on Sundays.");
        }

        // 2. Holiday Check
        $dateString = $date->toDateString();
        $isHoliday = Holiday::where('holiday_date', $dateString)->exists();

        if ($isHoliday) {
            throw new Exception("Submissions are not allowed on holidays.");
        }
    }

    /**
     * Validate that the submission time falls within the configured time-window.
     *
     * @param Carbon $time
     * @return void
     * @throws Exception
     */
    public function validateTimeWindow(Carbon $time): void
    {
        $startTimeStr = AppSetting::getValue('piket_start_time', '06:30');
        $endTimeStr = AppSetting::getValue('piket_end_time', '08:00');

        $start = Carbon::createFromFormat('H:i', $startTimeStr, $time->timezone);
        $end = Carbon::createFromFormat('H:i', $endTimeStr, $time->timezone);

        // Normalize dates for time comparison
        $start->setDate($time->year, $time->month, $time->day);
        $end->setDate($time->year, $time->month, $time->day);

        if ($end->lessThan($start)) {
            $end->addDay();
        }

        if (!$time->between($start, $end)) {
            throw new Exception("Submissions are only allowed between {$startTimeStr} and {$endTimeStr}.");
        }
    }

    /**
     * Validate that the coordinates are within the school geofence.
     *
     * @param float $latitude
     * @param float $longitude
     * @return void
     * @throws Exception
     */
    public function validateGeofence(float $latitude, float $longitude): void
    {
        $schoolLat = (float) AppSetting::getValue('school_latitude');
        $schoolLng = (float) AppSetting::getValue('school_longitude');
        $radius = (float) AppSetting::getValue('geofence_radius_meters', 100);

        if (!$schoolLat || !$schoolLng) {
            throw new Exception("School geofencing coordinates are not configured in system settings.");
        }

        $distance = $this->haversineDistance($latitude, $longitude, $schoolLat, $schoolLng);

        if ($distance > $radius) {
            throw new Exception("Submission rejected: You are outside the school area (distance: " . round($distance, 1) . "m, allowed radius: {$radius}m).");
        }
    }

    /**
     * Calculate the Haversine distance between two coordinates in meters.
     */
    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // Earth radius in meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt($1 - $a));

        return $earthRadius * $c;
    }
}
```

### B. Integration Options

We can integrate these checks in either a Form Request or Middleware. We recommend the **Form Request** approach for API validations, as it integrates cleanly with Laravel's validation error lifecycle.

#### Option 1: Form Request (Recommended)
This approach maps the custom constraints directly to Laravel's validation output, returning structured JSON errors automatically.

```php
namespace App\Http\Requests;

use App\Services\SubmissionValidationService;
use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;
use Exception;

class StorePiketSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authentication is handled by Sanctum
    }

    public function rules(): array
    {
        return [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'images' => 'required|array|min:3|max:5',
            'images.*' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any()) {
                return; // Skip complex rules if basic field validation failed
            }

            $validationService = app(SubmissionValidationService::class);
            $now = Carbon::now();

            // 1. Holiday & Sunday Check
            try {
                $validationService->validateHoliday($now);
            } catch (Exception $e) {
                $validator->errors()->add('date', $e->getMessage());
            }

            // 2. Time-Window Check
            try {
                $validationService->validateTimeWindow($now);
            } catch (Exception $e) {
                $validator->errors()->add('time', $e->getMessage());
            }

            // 3. Geofencing Check
            try {
                $validationService->validateGeofence(
                    (float) $this->input('latitude'),
                    (float) $this->input('longitude')
                );
            } catch (Exception $e) {
                $validator->errors()->add('location', $e->getMessage());
            }
        });
    }
}
```

#### Option 2: Middleware
Alternatively, we can use a dedicated route middleware. This separates validation from request parameters, but is less granular for field-level error messages.

```php
namespace App\Http\Middleware;

use App\Services\SubmissionValidationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;
use Exception;

class ValidatePiketSubmission
{
    public function __construct(
        protected SubmissionValidationService $validationService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'images' => 'required|array|min:3|max:5',
            'images.*' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $now = Carbon::now();

        try {
            $this->validationService->validateHoliday($now);
            $this->validationService->validateTimeWindow($now);
            $this->validationService->validateGeofence(
                (float) $request->input('latitude'),
                (float) $request->input('longitude')
            );
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Submission validation failed.',
                'errors' => [
                    'constraints' => [$e->getMessage()]
                ]
            ], 422);
        }

        return $next($request);
    }
}
```

---

## 5. Testing Plan & Strategy (Pest PHP)

To guarantee stability, the developer should implement unit and feature tests. Below are sample test structures utilizing **Pest PHP**.

### A. Testing Gemini Integration
We mock the Gemini REST API calls using `Http::fake()` to ensure tests run offline (important under network-isolated code environments) and assert correctness.

```php
use App\Services\GeminiService;
use Illuminate\Support\Facades\Http;

it('sends images to gemini and parses structured response', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'score' => 90,
                                    'findings' => ['lantai bersih', 'papan tulis terhapus']
                                ])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);

    $service = new GeminiService();
    // Pass a fake path (the service will only use the string path for base64 if it exists)
    // We create a temporary file to read
    $tempFile = tempnam(sys_get_temp_dir(), 'test_img');
    file_put_contents($tempFile, 'fake_image_bytes');

    $result = $service->analyzeCleanliness([$tempFile]);

    expect($result['score'])->toBe(90);
    expect($result['findings'])->toContain('lantai bersih');
    
    unlink($tempFile);
});
```

### B. Testing Constraints Service
Validate holidays, weekends, time boundaries, and geofencing limits.

```php
use App\Services\SubmissionValidationService;
use App\Models\Holiday;
use App\Models\AppSetting;
use Carbon\Carbon;

beforeEach(function () {
    // Clear db settings if needed or use refresh database trait
});

it('rejects submissions on Sundays', function () {
    $service = new SubmissionValidationService();
    $sunday = Carbon::parse('2026-06-28'); // Sunday

    expect(fn() => $service->validateHoliday($sunday))
        ->toThrow(Exception::class, 'Submissions are not allowed on Sundays.');
});

it('rejects submissions on registered holidays', function () {
    Holiday::create([
        'holiday_date' => '2026-08-17',
        'name' => 'Kemerdekaan RI'
    ]);

    $service = new SubmissionValidationService();
    $holiday = Carbon::parse('2026-08-17');

    expect(fn() => $service->validateHoliday($holiday))
        ->toThrow(Exception::class, 'Submissions are not allowed on holidays.');
});

it('allows submissions on normal weekdays', function () {
    $service = new SubmissionValidationService();
    $monday = Carbon::parse('2026-06-29'); // Monday

    expect(fn() => $service->validateHoliday($monday))
        ->not->toThrow(Exception::class);
});

it('rejects submissions outside the allowed time-window', function () {
    AppSetting::create(['key' => 'piket_start_time', 'value' => '06:30']);
    AppSetting::create(['key' => 'piket_end_time', 'value' => '08:00']);

    $service = new SubmissionValidationService();
    
    // Submitting at 06:00
    $earlyTime = Carbon::createFromTimeString('06:00:00');
    expect(fn() => $service->validateTimeWindow($earlyTime))
        ->toThrow(Exception::class, 'Submissions are only allowed between 06:30 and 08:00.');

    // Submitting at 08:30
    $lateTime = Carbon::createFromTimeString('08:30:00');
    expect(fn() => $service->validateTimeWindow($lateTime))
        ->toThrow(Exception::class, 'Submissions are only allowed between 06:30 and 08:00.');
});

it('accepts submissions within the time-window', function () {
    AppSetting::create(['key' => 'piket_start_time', 'value' => '06:30']);
    AppSetting::create(['key' => 'piket_end_time', 'value' => '08:00']);

    $service = new SubmissionValidationService();
    $validTime = Carbon::createFromTimeString('07:15:00');

    expect(fn() => $service->validateTimeWindow($validTime))
        ->not->toThrow(Exception::class);
});

it('validates geofencing radius', function () {
    AppSetting::create(['key' => 'school_latitude', 'value' => '-6.200000']);
    AppSetting::create(['key' => 'school_longitude', 'value' => '106.816666']);
    AppSetting::create(['key' => 'geofence_radius_meters', 'value' => '100']);

    $service = new SubmissionValidationService();

    // Within school (0m distance)
    expect(fn() => $service->validateGeofence(-6.200000, 106.816666))
        ->not->toThrow(Exception::class);

    // Close but within boundary (approx 80m distance)
    expect(fn() => $service->validateGeofence(-6.200500, 106.817100))
        ->not->toThrow(Exception::class);

    // Outside boundary (approx 11km distance)
    expect(fn() => $service->validateGeofence(-6.300000, 106.900000))
        ->toThrow(Exception::class);
});
