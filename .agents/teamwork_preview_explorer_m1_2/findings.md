# Findings & Recommendations: Laravel API Routes and Controllers Architecture

## 1. Executive Summary
This document provides the architectural design, route registrations, controller definitions, validation rules, and implementation logic for the Laravel 12 API backend of the **ZieClean** school cleanliness management system. 

### Key Recommendations:
1. **Authentication Architecture**: Use **Separate Authenticatables** (`Student`, `Teacher`, `Admin` models) rather than a single unified `User` table. Laravel Sanctum supports polymorphic token authentication natively out of the box. This provides clean separation of columns (NIS for students, NIP for teachers, email for admins) and direct Eloquent relationship modeling without complex polymorphic joins on a central user table.
2. **Role-Based Access Control**: Implement a custom route middleware (`EnsureUserRole`) that inspects the type of the authenticated model (e.g. `Student`, `Teacher`, `Admin`) and checks specific sub-roles (e.g., `plh` or `homeroom` teachers) to secure API endpoints.
3. **SmartCheck Piket Submissions**: The controller should integrate with the `SubmissionValidationService` (for geofence, time-window, and holiday checks) and call the `GeminiService` asynchronously or synchronously upon upload. It verifies that the submitting student is on duty today before creating a `pending` submission.
4. **Rankings (CleanRank)**: Implement on-the-fly aggregation of verified piket submission scores grouped by school class, supporting daily, weekly, and monthly intervals.

---

## 2. API Routes Registration (`routes/api.php`)

To expose the API routes, we must register them in `routes/api.php` and configure Laravel to load them in `bootstrap/app.php`.

### A. API Routing File (`routes/api.php`)
```php
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PiketSubmissionController;
use App\Http\Controllers\Api\RankingController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\VerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ==========================================
// Public Authentication Routes
// ==========================================
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// ==========================================
// Authenticated Routes (Sanctum Protected)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth Profile
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    // ==========================================
    // Student & Teacher Common Routes
    // ==========================================
    // History (Students see their class, Teachers see filtered history)
    Route::get('/piket/history', [PiketSubmissionController::class, 'history'])->name('api.piket.history');
    
    // CleanRankings (Daily, Weekly, Monthly)
    Route::get('/rankings', [RankingController::class, 'index'])->name('api.rankings');
    
    // Class Schedules & Teams View
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('api.schedule.index');
    Route::get('/schedule/my-team', [ScheduleController::class, 'myTeam'])
        ->middleware('role:student')
        ->name('api.schedule.my-team');

    // ==========================================
    // Student-Only Routes
    // ==========================================
    Route::middleware('role:student')->group(function () {
        // Daily SmartCheck submission
        Route::post('/piket/submissions', [PiketSubmissionController::class, 'store'])->name('api.piket.store');
    });

    // ==========================================
    // Teacher-Only Routes
    // ==========================================
    Route::middleware('role:teacher')->group(function () {
        
        // Homeroom Teacher: Schedule & Team Management
        Route::middleware('role:teacher:homeroom')->group(function () {
            Route::post('/schedule/teams', [ScheduleController::class, 'storeTeam'])->name('api.schedule.store-team');
            Route::put('/schedule/teams/{team_id}', [ScheduleController::class, 'updateTeam'])->name('api.schedule.update-team');
            Route::delete('/schedule/teams/{team_id}', [ScheduleController::class, 'destroyTeam'])->name('api.schedule.destroy-team');
        });

        // PLH Teacher: Cleanliness Verification Queue & Verification Action
        Route::middleware('role:teacher:plh')->group(function () {
            Route::get('/piket/verification-queue', [VerificationController::class, 'queue'])->name('api.piket.queue');
            Route::post('/piket/verify', [VerificationController::class, 'verify'])->name('api.piket.verify');
        });
    });
});
```

### B. Registering routes in `bootstrap/app.php`
Modify the application routing configuration to include the API routing path:
```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // Add this line
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register the role middleware alias
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserRole::class,
        ]);
    })
```

---

## 3. Role-Based Access Control Middleware

Since authentication uses separate models for different roles, our custom middleware will inspect the class type of the authenticated user to verify authorization.

### `App\Http\Middleware\EnsureUserRole.php`
```php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roles
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // 1. Determine base role type
        $userRole = null;
        if ($user instanceof \App\Models\Student) {
            $userRole = 'student';
        } elseif ($user instanceof \App\Models\Teacher) {
            $userRole = 'teacher';
        } elseif ($user instanceof \App\Models\Admin) {
            $userRole = 'admin';
        }

        // 2. Validate base role
        if (!$userRole || !in_array($userRole, $roles)) {
            // Check if user is checking for subroles (e.g. teacher:plh)
            $hasSubroleMatch = false;
            foreach ($roles as $role) {
                if (str_starts_with($role, $userRole . ':')) {
                    $hasSubroleMatch = true;
                    break;
                }
            }
            if (!$hasSubroleMatch) {
                return response()->json(['message' => 'Forbidden. Unauthorized role.'], 403);
            }
        }

        // 3. Validate specific Teacher sub-roles (homeroom / plh)
        if ($user instanceof \App\Models\Teacher) {
            if (in_array('teacher:plh', $roles)) {
                if ($user->role !== 'plh' && $user->role !== 'both') {
                    return response()->json(['message' => 'Forbidden. PLH teacher privileges required.'], 403);
                }
            }
            if (in_array('teacher:homeroom', $roles)) {
                if ($user->role !== 'homeroom' && $user->role !== 'both') {
                    return response()->json(['message' => 'Forbidden. Homeroom teacher privileges required.'], 403);
                }
            }
        }

        return $next($request);
    }
}
```

---

## 4. API Endpoints, Validation, and Controller Structures

Below are the recommended controller implementations, validation configurations, and structured responses.

### 4.1 Authentication Controller (`AuthController`)
Handles polymorphically logging in three distinct user tables, token revocation, and profile mapping.

#### Route Contracts:
- `POST /api/login`: Validates credentials and returns Sanctum token.
- `POST /api/logout`: Revokes the current token.
- `GET /api/me`: Returns detailed authenticated profile.

#### Validation Rules (`login`):
- Credentials are conditional:
  - If `nis` is present: `nis` (required, numeric), `password` (required, string)
  - If `nip` is present: `nip` (required, numeric), `password` (required, string)
  - If `email` is present: `email` (required, email), `password` (required, string)
  - General: at least one of `nis`, `nip`, or `email` must be filled.

#### Implementation:
```php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'nis' => 'required_without_all:nip,email|numeric',
            'nip' => 'required_without_all:nis,email|numeric',
            'email' => 'required_without_all:nis,nip|email',
            'password' => 'required|string',
        ]);

        $user = null;
        $role = null;

        // 1. Attempt Student login
        if ($request->filled('nis')) {
            $user = Student::where('nis', $request->nis)->first();
            $role = 'student';
        } 
        // 2. Attempt Teacher login
        elseif ($request->filled('nip')) {
            $user = Teacher::where('nip', $request->nip)->first();
            $role = 'teacher';
        } 
        // 3. Attempt Admin login
        elseif ($request->filled('email')) {
            $user = Admin::where('email', $request->email)->first();
            $role = 'admin';
        }

        // 4. Verify password
        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'credentials' => ['Kredensial yang diberikan salah.'],
            ]);
        }

        // 5. Generate token
        $token = $user->createToken('auth_token')->plainTextToken;

        // 6. Map and return response
        return response()->json([
            'token' => $token,
            'user' => $this->formatUserResponse($user, $role),
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Berhasil keluar.'
        ], 200);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $role = null;

        if ($user instanceof Student) {
            $role = 'student';
            $user->load('schoolClass');
        } elseif ($user instanceof Teacher) {
            $role = 'teacher';
            $user->load('schoolClasses'); // Homeroom class relation if any
        } elseif ($user instanceof Admin) {
            $role = 'admin';
        }

        return response()->json([
            'user' => $this->formatUserResponse($user, $role)
        ], 200);
    }

    private function formatUserResponse($user, string $role): array
    {
        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $role,
        ];

        if ($role === 'student') {
            $data['nis'] = $user->nis;
            $data['class'] = $user->schoolClass ? [
                'id' => $user->schoolClass->id,
                'name' => $user->schoolClass->name,
            ] : null;
        } elseif ($role === 'teacher') {
            $data['nip'] = $user->nip;
            $data['teacher_role'] = $user->role; // 'homeroom', 'plh', 'both'
        } elseif ($role === 'admin') {
            $data['email'] = $user->email;
        }

        return $data;
    }
}
```

---

### 4.2 Piket Submissions Controller (`PiketSubmissionController`)
Manages daily cleanliness uploads, integrates with constraint check services, calls Gemini, and renders class submission logs.

#### Route Contracts:
- `POST /api/piket/submissions`: Daily SmartCheck upload. Requires student role, coordinate-validation, and returns AI cleanliness output.
- `GET /api/piket/history`: Returns submission history. Accessible by students (viewing their class) and teachers (viewing custom classes).

#### Form Request: `StorePiketSubmissionRequest`
Encapsulates basic parameter checks and invokes `SubmissionValidationService` (Holiday, Time-Window, Geofencing). *See Explorer 3’s design.*

#### Submitting Student Scheduled check:
A submission should only be permitted if the submitting student is part of the `PiketTeam` that is assigned to today's day of the week.
Let's add this check directly in the controller's logic:
- Get current day of the week (e.g. `Carbon::now()->dayOfWeekIso` returns 1 for Monday to 7 for Sunday).
- Query `PiketTeam` for the student's class where `day_of_week` equals today's day.
- Verify if the authenticated student belongs to this team (via the team-members pivot).

#### Implementation:
```php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePiketSubmissionRequest;
use App\Models\PiketSubmission;
use App\Models\PiketTeam;
use App\Services\GeminiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PiketSubmissionController extends Controller
{
    public function __construct(
        protected GeminiService $geminiService
    ) {}

    public function store(StorePiketSubmissionRequest $request)
    {
        $student = $request->user();
        $classId = $student->school_class_id;

        if (!$classId) {
            return response()->json([
                'message' => 'Pengajuan ditolak: Siswa belum terdaftar di kelas manapun.'
            ], 422);
        }

        // 1. Verify student is on duty today
        $todayDayOfWeek = Carbon::now()->dayOfWeekIso; // 1 (Mon) - 7 (Sun)
        
        $activeTeam = PiketTeam::where('school_class_id', $classId)
            ->where('day_of_week', $todayDayOfWeek)
            ->first();

        if (!$activeTeam) {
            return response()->json([
                'message' => 'Pengajuan ditolak: Tidak ada jadwal piket yang terdaftar untuk kelas Anda hari ini.'
            ], 422);
        }

        $isOnDuty = $activeTeam->students()->where('student_id', $student->id)->exists();

        if (!$isOnDuty) {
            return response()->json([
                'message' => 'Pengajuan ditolak: Anda tidak termasuk dalam jadwal piket hari ini.'
            ], 422);
        }

        // 2. Prevent double submission for the class today
        $hasSubmitted = PiketSubmission::where('piket_team_id', $activeTeam->id)
            ->whereDate('submission_date', Carbon::today())
            ->exists();

        if ($hasSubmitted) {
            return response()->json([
                'message' => 'Pengajuan ditolak: Kelas Anda sudah mengirimkan laporan piket hari ini.'
            ], 422);
        }

        // 3. Store uploaded images
        $uploadedPaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('piket_submissions', 'public');
                $uploadedPaths[] = Storage::disk('public')->path($path);
            }
        }

        // 4. Call Gemini AI analysis
        try {
            $analysis = $this->geminiService->analyzeCleanliness($uploadedPaths);
        } catch (\Exception $e) {
            // Clean up files on analysis failure to prevent orphan files
            foreach ($uploadedPaths as $path) {
                if (file_exists($path)) {
                    unlink($path);
                }
            }
            return response()->json([
                'message' => 'Terjadi kesalahan saat menganalisis foto piket menggunakan AI.',
                'error' => $e->getMessage()
            ], 500);
        }

        // 5. Convert absolute filesystem paths to web accessible storage paths
        $relativePaths = array_map(function ($path) {
            return str_replace(Storage::disk('public')->path(''), '', $path);
        }, $uploadedPaths);

        // 6. Create Piket Submission
        $submission = PiketSubmission::create([
            'piket_team_id' => $activeTeam->id,
            'submitted_by_student_id' => $student->id,
            'submission_date' => Carbon::today(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'ai_score' => $analysis['score'],
            'ai_findings' => $analysis['findings'],
            'verified_score' => null, // Left null until PLH teacher verifies
            'status' => 'pending',
            'image_paths' => $relativePaths,
        ]);

        return response()->json([
            'submission_id' => $submission->id,
            'ai_score' => $submission->ai_score,
            'findings' => $submission->ai_findings,
            'status' => $submission->status,
        ], 201);
    }

    public function history(Request $request)
    {
        $user = $request->user();
        $query = PiketSubmission::with(['piketTeam.schoolClass', 'student']);

        // Filter based on role
        if ($user instanceof \App\Models\Student) {
            // Students can only see their class's history
            $classId = $user->school_class_id;
            $query->whereHas('piketTeam', function ($q) use ($classId) {
                $q->where('school_class_id', $classId);
            });
        } elseif ($user instanceof \App\Models\Teacher) {
            // Teachers can filter by class_id or view all
            if ($request->filled('class_id')) {
                $query->whereHas('piketTeam', function ($q) use ($request) {
                    $q->where('school_class_id', $request->class_id);
                });
            }
        }

        // Optional date range filters
        if ($request->filled('start_date')) {
            $query->whereDate('submission_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('submission_date', '<=', $request->end_date);
        }

        $submissions = $query->orderBy('submission_date', 'desc')
            ->paginate($request->input('per_page', 10));

        // Format return structure
        $submissions->getCollection()->transform(function ($sub) {
            return [
                'id' => $sub->id,
                'class_name' => $sub->piketTeam->schoolClass->name,
                'team_name' => $sub->piketTeam->name,
                'submitted_by' => $sub->student->name,
                'submission_date' => $sub->submission_date->toDateString(),
                'ai_score' => $sub->ai_score,
                'verified_score' => $sub->verified_score,
                'status' => $sub->status, // pending, approved, rejected, adjusted
                'notes' => $sub->verification_notes,
                'images' => array_map(fn($path) => asset('storage/' . $path), $sub->image_paths),
            ];
        });

        return response()->json($submissions, 200);
    }
}
```

---

### 4.3 Ranking Controller (`RankingController`)
Computes CLEANRANK scores using aggregated submission data.

#### Route Contracts:
- `GET /api/rankings`: Retrieves rankings. Expects query parameter `type` (daily, weekly, monthly).

#### Validation Rules:
- `type`: `required|string|in:daily,weekly,monthly`
- `date`: `nullable|date_format:Y-m-d` (defaults to today)

#### Implementation:
```php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RankingController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'type' => 'required|string|in:daily,weekly,monthly',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $date = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();
        
        // Base Query builder for calculations
        $query = SchoolClass::query()
            ->select('school_classes.id', 'school_classes.name');

        if ($request->type === 'daily') {
            $query->leftJoin('piket_teams', 'school_classes.id', '=', 'piket_teams.school_class_id')
                ->leftJoin('piket_submissions', function ($join) use ($date) {
                    $join->on('piket_teams.id', '=', 'piket_submissions.piket_team_id')
                        ->whereDate('piket_submissions.submission_date', $date->toDateString());
                })
                ->select(
                    'school_classes.id',
                    'school_classes.name',
                    // Score logic: Use verified score first; if status is approved/adjusted, verified_score is set.
                    // If verified_score is null (pending), fallback to 0 or ai_score? 
                    // Best Practice: Only count verified scores or fall back to AI score. Let's use COALESCE(verified_score, ai_score, 0)
                    DB::raw('COALESCE(piket_submissions.verified_score, piket_submissions.ai_score, 0) as score'),
                    DB::raw('piket_submissions.status as submission_status')
                )
                ->orderByDesc('score');
        } 
        
        elseif ($request->type === 'weekly') {
            $startOfWeek = $date->copy()->startOfWeek()->toDateString();
            $endOfWeek = $date->copy()->endOfWeek()->toDateString();

            $query->leftJoin('piket_teams', 'school_classes.id', '=', 'piket_teams.school_class_id')
                ->leftJoin('piket_submissions', function ($join) use ($startOfWeek, $endOfWeek) {
                    $join->on('piket_teams.id', '=', 'piket_submissions.piket_team_id')
                        ->whereBetween('piket_submissions.submission_date', [$startOfWeek, $endOfWeek]);
                })
                ->select(
                    'school_classes.id',
                    'school_classes.name',
                    DB::raw('ROUND(AVG(COALESCE(piket_submissions.verified_score, piket_submissions.ai_score, 0)), 1) as score'),
                    DB::raw('COUNT(piket_submissions.id) as total_submissions')
                )
                ->groupBy('school_classes.id', 'school_classes.name')
                ->orderByDesc('score');
        } 
        
        elseif ($request->type === 'monthly') {
            $startOfMonth = $date->copy()->startOfMonth()->toDateString();
            $endOfMonth = $date->copy()->endOfMonth()->toDateString();

            $query->leftJoin('piket_teams', 'school_classes.id', '=', 'piket_teams.school_class_id')
                ->leftJoin('piket_submissions', function ($join) use ($startOfMonth, $endOfMonth) {
                    $join->on('piket_teams.id', '=', 'piket_submissions.piket_team_id')
                        ->whereBetween('piket_submissions.submission_date', [$startOfMonth, $endOfMonth]);
                })
                ->select(
                    'school_classes.id',
                    'school_classes.name',
                    DB::raw('ROUND(AVG(COALESCE(piket_submissions.verified_score, piket_submissions.ai_score, 0)), 1) as score'),
                    DB::raw('COUNT(piket_submissions.id) as total_submissions')
                )
                ->groupBy('school_classes.id', 'school_classes.name')
                ->orderByDesc('score');
        }

        $rankings = $query->get();

        // Map and append rank position
        $rankingsResponse = $rankings->map(function ($item, $index) {
            return [
                'rank' => $index + 1,
                'class_id' => $item->id,
                'class_name' => $item->name,
                'score' => (float) ($item->score ?? 0),
                'details' => [
                    'status' => $item->submission_status ?? null,
                    'total_submissions' => $item->total_submissions ?? null,
                ]
            ];
        });

        return response()->json([
            'type' => $request->type,
            'period_date' => $date->toDateString(),
            'rankings' => $rankingsResponse
        ], 200);
    }
}
```

---

### 4.4 Schedule & Team Management Controller (`ScheduleController`)
Provides read-only schedule tables for students, and full CRUD schedulers for homeroom teachers.

#### Route Contracts:
- `GET /api/schedule`: Show weekly piket teams for a class.
- `GET /api/schedule/my-team`: Show team members for currently logged-in student.
- `POST /api/schedule/teams`: Create new team (Homeroom teacher).
- `PUT /api/schedule/teams/{team_id}`: Update team (Homeroom teacher).
- `DELETE /api/schedule/teams/{team_id}`: Delete team (Homeroom teacher).

#### Validation Rules (`storeTeam` & `updateTeam`):
- `name`: `required|string|max:50` (e.g. "Kelompok Senin A")
- `day_of_week`: `required|integer|between:1,6` (1: Monday, 6: Saturday)
- `student_ids`: `required|array|min:1`
- `student_ids.*`: `required|exists:students,id` (must exist and belong to the teacher's class)

#### Implementation:
```php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PiketTeam;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Find targeted class ID
        $classId = null;
        if ($user instanceof Student) {
            $classId = $user->school_class_id;
        } elseif ($user instanceof \App\Models\Teacher) {
            $classId = $request->input('class_id'); // Teachers can specify class
            
            // If homeroom teacher doesn't specify, default to their homeroom class
            if (!$classId && $user->role === 'homeroom') {
                $classId = $user->schoolClass?->id;
            }
        }

        if (!$classId) {
            return response()->json(['message' => 'Parameter class_id tidak ditemukan.'], 400);
        }

        // Get weekly schedule
        $teams = PiketTeam::where('school_class_id', $classId)
            ->with('students')
            ->orderBy('day_of_week')
            ->get();

        $formatted = $teams->map(function ($team) {
            return [
                'team_id' => $team->id,
                'team_name' => $team->name,
                'day_of_week' => $team->day_of_week, // 1 to 6
                'day_name' => $this->getDayName($team->day_of_week),
                'members' => $team->students->map(fn($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'nis' => $s->nis,
                ])
            ];
        });

        return response()->json([
            'class_id' => $classId,
            'schedule' => $formatted
        ], 200);
    }

    public function myTeam(Request $request)
    {
        $student = $request->user();
        
        // Find team containing student
        $team = PiketTeam::where('school_class_id', $student->school_class_id)
            ->whereHas('students', function ($q) use ($student) {
                $q->where('student_id', $student->id);
            })
            ->with('students')
            ->first();

        if (!$team) {
            return response()->json([
                'message' => 'Anda belum terdaftar di kelompok piket manapun.'
            ], 404);
        }

        return response()->json([
            'team_id' => $team->id,
            'team_name' => $team->name,
            'day_of_week' => $team->day_of_week,
            'day_name' => $this->getDayName($team->day_of_week),
            'members' => $team->students->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'nis' => $s->nis,
                'is_me' => $s->id === $student->id
            ])
        ], 200);
    }

    public function storeTeam(Request $request)
    {
        $teacher = $request->user();
        
        // Retrieve teacher's class
        $class = $teacher->schoolClass; // BelongsTo SchoolClass relation
        if (!$class) {
            return response()->json(['message' => 'Akses ditolak: Anda tidak terdaftar sebagai Wali Kelas.'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:50',
            'day_of_week' => 'required|integer|between:1,6',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'required|exists:students,id',
        ]);

        // Verify all students belong to this homeroom class
        $invalidStudents = Student::whereIn('id', $request->student_ids)
            ->where('school_class_id', '!=', $class->id)
            ->exists();

        if ($invalidStudents) {
            return response()->json(['message' => 'Beberapa siswa tidak terdaftar di kelas Anda.'], 422);
        }

        // Create piket team
        $team = PiketTeam::create([
            'school_class_id' => $class->id,
            'name' => $request->name,
            'day_of_week' => $request->day_of_week,
        ]);

        // Sync team members
        $team->students()->sync($request->student_ids);

        return response()->json([
            'message' => 'Kelompok piket berhasil dibuat.',
            'team_id' => $team->id
        ], 201);
    }

    public function updateTeam(Request $request, $teamId)
    {
        $teacher = $request->user();
        $class = $teacher->schoolClass;

        if (!$class) {
            return response()->json(['message' => 'Akses ditolak: Anda tidak terdaftar sebagai Wali Kelas.'], 403);
        }

        $team = PiketTeam::where('id', $teamId)
            ->where('school_class_id', $class->id)
            ->firstOrFail();

        $request->validate([
            'name' => 'sometimes|required|string|max:50',
            'day_of_week' => 'sometimes|required|integer|between:1,6',
            'student_ids' => 'sometimes|required|array|min:1',
            'student_ids.*' => 'required|exists:students,id',
        ]);

        if ($request->filled('name')) {
            $team->name = $request->name;
        }
        if ($request->filled('day_of_week')) {
            $team->day_of_week = $request->day_of_week;
        }
        $team->save();

        if ($request->has('student_ids')) {
            // Verify students
            $invalidStudents = Student::whereIn('id', $request->student_ids)
                ->where('school_class_id', '!=', $class->id)
                ->exists();

            if ($invalidStudents) {
                return response()->json(['message' => 'Beberapa siswa tidak terdaftar di kelas Anda.'], 422);
            }
            $team->students()->sync($request->student_ids);
        }

        return response()->json(['message' => 'Kelompok piket berhasil diperbarui.'], 200);
    }

    public function destroyTeam($teamId)
    {
        $teacher = $request->user();
        $class = $teacher->schoolClass;

        if (!$class) {
            return response()->json(['message' => 'Akses ditolak: Anda tidak terdaftar sebagai Wali Kelas.'], 403);
        }

        $team = PiketTeam::where('id', $teamId)
            ->where('school_class_id', $class->id)
            ->firstOrFail();

        // Detach students first (pivot clean-up)
        $team->students()->detach();
        $team->delete();

        return response()->json(['message' => 'Kelompok piket berhasil dihapus.'], 200);
    }

    private function getDayName(int $day): string
    {
        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];
        return $days[$day] ?? '';
    }
}
```

---

### 4.5 Teacher Verification Controller (`VerificationController`)
Coordinates the PLH Teacher's verification queue and verification scoring adjustments.

#### Route Contracts:
- `GET /api/piket/verification-queue`: Fetches pending submissions.
- `POST /api/piket/verify`: Performs PLH Teacher verification action.

#### Validation Rules (`verify`):
- `submission_id`: `required|exists:piket_submissions,id` (target must have status = `pending`)
- `status`: `required|string|in:approved,rejected,adjusted`
- `score`: `required_if:status,adjusted|nullable|integer|between:0,100` (required ONLY if status is set to `adjusted`)
- `notes`: `nullable|string|max:500`

#### Implementation:
```php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PiketSubmission;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VerificationController extends Controller
{
    public function queue(Request $request)
    {
        // Get all pending submissions needing PLH action
        $submissions = PiketSubmission::with(['piketTeam.schoolClass', 'student'])
            ->where('status', 'pending')
            ->orderBy('submission_date', 'asc')
            ->paginate($request->input('per_page', 10));

        $submissions->getCollection()->transform(function ($sub) {
            return [
                'submission_id' => $sub->id,
                'class_name' => $sub->piketTeam->schoolClass->name,
                'team_name' => $sub->piketTeam->name,
                'submitted_by' => $sub->student->name,
                'submission_date' => $sub->submission_date->toDateString(),
                'ai_score' => $sub->ai_score,
                'findings' => $sub->ai_findings,
                'images' => array_map(fn($path) => asset('storage/' . $path), $sub->image_paths),
            ];
        });

        return response()->json($submissions, 200);
    }

    public function verify(Request $request)
    {
        $request->validate([
            'submission_id' => 'required|exists:piket_submissions,id',
            'status' => 'required|string|in:approved,rejected,adjusted',
            'score' => 'required_if:status,adjusted|nullable|integer|between:0,100',
            'notes' => 'nullable|string|max:500',
        ]);

        $teacher = $request->user();
        
        $submission = PiketSubmission::where('id', $request->submission_id)
            ->where('status', 'pending')
            ->first();

        if (!$submission) {
            return response()->json([
                'message' => 'Laporan tidak ditemukan atau sudah diverifikasi sebelumnya.'
            ], 422);
        }

        // Apply score adjustments based on status
        $finalScore = null;
        if ($request->status === 'approved') {
            $finalScore = $submission->ai_score;
        } elseif ($request->status === 'adjusted') {
            $finalScore = (int) $request->score;
        } elseif ($request->status === 'rejected') {
            $finalScore = 0; // Rejection sets cleanliness score to 0
        }

        // Update submission details
        $submission->update([
            'status' => $request->status,
            'verified_score' => $finalScore,
            'verified_by_teacher_id' => $teacher->id,
            'verification_notes' => $request->notes,
            'verified_at' => Carbon::now(),
        ]);

        return response()->json([
            'message' => 'Laporan piket berhasil diverifikasi.',
            'submission_id' => $submission->id,
            'status' => $submission->status,
            'final_score' => $submission->verified_score
        ], 200);
    }
}
```

---

## 5. API Response Formats & Error Handling Standards

To ensure the Flutter mobile application handles API responses gracefully, we recommend enforcing standard JSON structures and HTTP status codes:

### A. Success Responses
- **GET Requests (Data Retrieval)**: `200 OK`
  ```json
  {
    "data": { ... }
  }
  ```
- **POST/PUT Requests (Creation/Edits)**: `201 Created` or `200 OK`
  ```json
  {
    "message": "Operasi berhasil dijalankan.",
    "id": 12
  }
  ```

### B. Error Responses
- **Unauthenticated**: `401 Unauthorized`
  ```json
  {
    "message": "Unauthenticated."
  }
  ```
- **Forbidden (Middleware checks)**: `403 Forbidden`
  ```json
  {
    "message": "Forbidden. PLH teacher privileges required."
  }
  ```
- **Validation Errors (Fields & Business Constraints)**: `422 Unprocessable Entity`
  ```json
  {
    "message": "Data yang diberikan tidak valid.",
    "errors": {
      "images": ["Setidaknya unggah 3 sampai 5 foto."],
      "location": ["Submission rejected: You are outside the school area."]
    }
  }
  ```
- **Resource Not Found**: `404 Not Found`
  ```json
  {
    "message": "Resource not found."
  }
  ```
- **Internal Server Error**: `500 Internal Server Error`
  ```json
  {
    "message": "Terjadi kesalahan pada server.",
    "error": "Debugging traceback or details (only in local/staging environment)"
  }
  ```
