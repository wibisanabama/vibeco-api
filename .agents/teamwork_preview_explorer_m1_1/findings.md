# ZieClean DB and Auth Exploration & Recommendations (Milestone 1)

This report details the findings and architectural recommendations for the database and authentication layout of the ZieClean School Cleanliness Management System, ready for implementation in Milestone 2.

---

## 1. Existing Codebase Analysis

Our scan of the current repository at `c:\Users\wibis\Documents\Code\Project\vibeco-api` shows a standard, boilerplate Laravel 12 skeleton with no custom features implemented yet.

### Current Database Configuration
- **Connection**: MySQL (`DB_CONNECTION=mysql`)
- **Database**: `vibeco_api` (from `.env` line 26)
- **User/Password**: `root` with no password (typical for local XAMPP/Sail setups).
- **Session Driver**: `database` (from `.env` line 30)

### Code Layout Status
- **Migrations**: Only default Laravel tables (`users`, `cache`, `jobs`).
- **Models**: Only the default `User` model (`app/Models/User.php`).
- **Seeders**: Only standard `DatabaseSeeder.php` generating a single test user.
- **Routes**: No `routes/api.php` route file. Default routes configured in `bootstrap/app.php` only cover `routes/web.php` and `routes/console.php`.
- **Sanctum**: Not yet installed or configured in `composer.json` or `config/auth.php`.

---

## 2. Recommended Database Schema Design

We recommend creating 11 core tables to support Milestone 1 cleanliness operations, piket schedules, scoring, and configurations.

### Entity Relationship Diagram (Mental Model)
```
  [Admin] -- (morphs) --+
                        |
[Student] -- (morphs) --+--> [User] (Auth & Sanctum Tokens)
    |                   |
    |                   +--> [Teacher]
    |                          ^
    |                          | (homeroom)
    v                          |
[SchoolClass] <----------------+
    |
    v (has 5)
[PiketTeam] <--- [PiketSubmission] <--- [Student] (uploader)
                       ^
                       | (verified by)
                   [Teacher]
```

### Table Details

#### 1. `users` (Central Auth Table)
Acts as the central authentication table for Sanctum. Holds passwords and polymorphic pointers.
- `id` (BIGINT UNSIGNED, Primary Key)
- `login_identifier` (VARCHAR, Unique, Indexed) - Stores Student NIS, Teacher NIP, or Admin Email.
- `password` (VARCHAR)
- `userable_type` (VARCHAR) - Morph class: `App\Models\Student`, `App\Models\Teacher`, or `App\Models\Admin`.
- `userable_id` (BIGINT UNSIGNED) - ID corresponding to the concrete entity.
- `remember_token` (VARCHAR, Nullable)
- `created_at`, `updated_at` (Timestamps)

#### 2. `admins`
- `id` (BIGINT UNSIGNED, Primary Key)
- `name` (VARCHAR)
- `email` (VARCHAR, Unique)
- `created_at`, `updated_at` (Timestamps)

#### 3. `teachers`
- `id` (BIGINT UNSIGNED, Primary Key)
- `name` (VARCHAR)
- `nip` (VARCHAR, Unique, Indexed)
- `role` (ENUM: `'regular'`, `'homeroom'`, `'plh'`)
- `created_at`, `updated_at` (Timestamps)

#### 4. `school_classes`
- `id` (BIGINT UNSIGNED, Primary Key)
- `name` (VARCHAR, e.g., "10-A", "11-A", "12-A")
- `grade_level` (TINYINT) - e.g., `10`, `11`, `12`
- `homeroom_teacher_id` (BIGINT UNSIGNED, Nullable, Foreign Key to `teachers.id`, Unique)
- `created_at`, `updated_at` (Timestamps)

#### 5. `students`
- `id` (BIGINT UNSIGNED, Primary Key)
- `name` (VARCHAR)
- `nis` (VARCHAR, Unique, Indexed)
- `school_class_id` (BIGINT UNSIGNED, Nullable, Foreign Key to `school_classes.id`, Cascade on Delete)
- `piket_team_id` (BIGINT UNSIGNED, Nullable, Foreign Key to `piket_teams.id`, Set Null on Delete)
- `created_at`, `updated_at` (Timestamps)

#### 6. `piket_teams`
- `id` (BIGINT UNSIGNED, Primary Key)
- `school_class_id` (BIGINT UNSIGNED, Foreign Key to `school_classes.id`, Cascade on Delete)
- `name` (VARCHAR, e.g. "Team Senin")
- `day_of_week` (ENUM: `'Monday'`, `'Tuesday'`, `'Wednesday'`, `'Thursday'`, `'Friday'`, `'Saturday'`)
- `created_at`, `updated_at` (Timestamps)
- *Unique Constraint*: `(school_class_id, day_of_week)` to prevent multiple teams for the same day in one class.

#### 7. `piket_submissions`
- `id` (BIGINT UNSIGNED, Primary Key)
- `piket_team_id` (BIGINT UNSIGNED, Foreign Key to `piket_teams.id`)
- `uploader_id` (BIGINT UNSIGNED, Foreign Key to `students.id`)
- `submission_date` (DATE)
- `photos` (JSON) - JSON array of paths (e.g. `["photos/sub1_1.jpg", "photos/sub1_2.jpg", ...]`)
- `latitude` (DECIMAL(10, 8))
- `longitude` (DECIMAL(11, 8))
- `ai_score` (TINYINT UNSIGNED) - Raw score 0-100 from Gemini API.
- `ai_findings` (JSON) - JSON array of findings from Gemini API (e.g. `["lantai kotor", "papan tulis belum dihapus"]`).
- `status` (ENUM: `'pending'`, `'approved'`, `'rejected'`, `'adjusted'`) - Default `'pending'`.
- `verifier_id` (BIGINT UNSIGNED, Nullable, Foreign Key to `teachers.id`)
- `verification_notes` (TEXT, Nullable)
- `final_score` (TINYINT UNSIGNED, Nullable) - Corrected cleanliness score.
- `created_at`, `updated_at` (Timestamps)
- *Index*: `submission_date` and `status` for rapid ranking calculations.

#### 8. `daily_class_scores`
- `id` (BIGINT UNSIGNED, Primary Key)
- `school_class_id` (BIGINT UNSIGNED, Foreign Key to `school_classes.id`, Cascade on Delete)
- `score_date` (DATE)
- `score` (DECIMAL(5, 2)) - Final verified score for that day.
- `created_at`, `updated_at` (Timestamps)
- *Unique Constraint*: `(school_class_id, score_date)`

#### 9. `monthly_class_scores`
- `id` (BIGINT UNSIGNED, Primary Key)
- `school_class_id` (BIGINT UNSIGNED, Foreign Key to `school_classes.id`, Cascade on Delete)
- `year` (INT)
- `month` (TINYINT)
- `average_score` (DECIMAL(5, 2))
- `created_at`, `updated_at` (Timestamps)
- *Unique Constraint*: `(school_class_id, year, month)`

#### 10. `holidays`
- `id` (BIGINT UNSIGNED, Primary Key)
- `holiday_date` (DATE, Unique)
- `description` (VARCHAR, Nullable)
- `created_at`, `updated_at` (Timestamps)

#### 11. `app_settings` (Single-Row Config)
- `id` (BIGINT UNSIGNED, Primary Key)
- `upload_start_time` (TIME) - Default `'06:00'`
- `upload_end_time` (TIME) - Default `'08:00'`
- `school_latitude` (DECIMAL(10, 8)) - Default `-6.200000`
- `school_longitude` (DECIMAL(11, 8)) - Default `106.816666`
- `school_radius_meters` (INT) - Default `100`
- `created_at`, `updated_at` (Timestamps)

---

## 3. Eloquent Models and Polymorphic Relationships

Below is the design of the Eloquent models implementing the polymorphic role relation.

### `User` Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'login_identifier',
        'password',
        'userable_type',
        'userable_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function userable(): MorphTo
    {
        return $this->morphTo();
    }

    // Role Helper Methods
    public function isStudent(): bool
    {
        return $this->userable_type === Student::class;
    }

    public function isTeacher(): bool
    {
        return $this->userable_type === Teacher::class;
    }

    public function isAdmin(): bool
    {
        return $this->userable_type === Admin::class;
    }
}
```

### `Student` Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = ['name', 'nis', 'school_class_id', 'piket_team_id'];

    public function user(): MorphOne
    {
        return $this->morphOne(User::class, 'userable');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function piketTeam(): BelongsTo
    {
        return $this->belongsTo(PiketTeam::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(PiketSubmission::class, 'uploader_id');
    }
}
```

### `Teacher` Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = ['name', 'nip', 'role'];

    public function user(): MorphOne
    {
        return $this->morphOne(User::class, 'userable');
    }

    public function schoolClass(): HasOne
    {
        return $this->hasOne(SchoolClass::class, 'homeroom_teacher_id');
    }

    public function verifiedSubmissions(): HasMany
    {
        return $this->hasMany(PiketSubmission::class, 'verifier_id');
    }
}
```

### `Admin` Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Admin extends Model
{
    protected $fillable = ['name', 'email'];

    public function user(): MorphOne
    {
        return $this->morphOne(User::class, 'userable');
    }
}
```

---

## 4. Auth & Sanctum Setup Design

### Step-by-Step Sanctum Installation
1. Install Sanctum package:
   ```bash
   composer require laravel/sanctum
   php artisan sanctum:install
   ```
2. In `app/Models/User.php`, use the `Laravel\Sanctum\HasApiTokens` trait.
3. In `bootstrap/app.php`, apply Sanctum middleware to API routes:
   ```php
   ->withMiddleware(function (Middleware $middleware) {
       $middleware->statefulApi();
   })
   ```

### API Login Route Flow
A single unified POST endpoint `/api/login` will handle requests for Students, Teachers, and Admins:
- **Student inputs**: `{ "nis": "10001", "password": "password" }`
- **Teacher inputs**: `{ "nip": "198202022006022002", "password": "password" }`
- **Admin inputs**: `{ "email": "admin@zieclean.sch.id", "password": "password" }`

**Controller Logic Implementation Sketch:**
```php
public function login(Request $request)
{
    $request->validate([
        'nis' => 'string|required_without_all:nip,email',
        'nip' => 'string|required_without_all:nis,email',
        'email' => 'email|required_without_all:nis,nip',
        'password' => 'string|required',
    ]);

    // Determine target Login ID
    $loginId = $request->nis ?? $request->nip ?? $request->email;
    $type = null;

    if ($request->has('nis')) {
        $type = Student::class;
    } elseif ($request->has('nip')) {
        $type = Teacher::class;
    } else {
        $type = Admin::class;
    }

    // Find central User
    $user = User::where('login_identifier', $loginId)
                ->where('userable_type', $type)
                ->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Credentials invalid.'], 401);
    }

    // Load polymorphic details for token response
    $user->load('userable');
    
    // Add custom claims or role strings to response
    $role = match ($type) {
        Student::class => 'student',
        Teacher::class => 'teacher',
        Admin::class => 'admin',
    };

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => [
            'id' => $user->id,
            'name' => $user->userable->name,
            'role' => $role,
            'login_identifier' => $user->login_identifier,
            'details' => $user->userable
        ]
    ]);
}
```

---

## 5. Seeder Specifications

The following dataset must be registered in seeders to enable development testing.

### Seed 1: Admin User
- **Admin Record**: Name: `Admin ZieClean`, Email: `admin@zieclean.sch.id`
- **User Record**: Login Identifier: `admin@zieclean.sch.id`, Password: `password` (hashed), Userable: `App\Models\Admin`

### Seed 2: Teachers (3 Teachers, 1 per role)
1. **Teacher 1 (Regular)**:
   - Name: `Guru Biasa`
   - NIP: `198101012005011001`
   - Role: `regular`
   - User Record: Login ID: `198101012005011001`, Password: `password`, Userable: `App\Models\Teacher`
2. **Teacher 2 (Homeroom)**:
   - Name: `Guru Wali Kelas`
   - NIP: `198202022006022002`
   - Role: `homeroom`
   - User Record: Login ID: `198202022006022002`, Password: `password`, Userable: `App\Models\Teacher`
3. **Teacher 3 (PLH)**:
   - Name: `Guru PLH`
   - NIP: `198303032007031003`
   - Role: `plh`
   - User Record: Login ID: `198303032007031003`, Password: `password`, Userable: `App\Models\Teacher`

### Seed 3: Classes (3 Classes)
1. **Class 10-A** (Grade 10)
   - Homeroom Teacher: `Guru Wali Kelas` (Teacher 2)
2. **Class 11-A** (Grade 11)
   - Homeroom Teacher: `null` (since there is only 1 homeroom teacher, remaining classes have unassigned homeroom teachers initially)
3. **Class 12-A** (Grade 12)
   - Homeroom Teacher: `null`

### Seed 4: Students (15 Students, 5 per class)
We seed 5 students for each class, assigning them sequential NIS identifiers.
- **For Class 10-A**:
  1. Student Name: `Siswa Sepuluh Satu`, NIS: `10001`, Userable: `App\Models\Student`
  2. Student Name: `Siswa Sepuluh Dua`, NIS: `10002`, Userable: `App\Models\Student`
  3. Student Name: `Siswa Sepuluh Tiga`, NIS: `10003`, Userable: `App\Models\Student`
  4. Student Name: `Siswa Sepuluh Empat`, NIS: `10004`, Userable: `App\Models\Student`
  5. Student Name: `Siswa Sepuluh Lima`, NIS: `10005`, Userable: `App\Models\Student`
- **For Class 11-A**:
  6. Student Name: `Siswa Sebelas Satu`, NIS: `11001`, Userable: `App\Models\Student`
  7. Student Name: `Siswa Sebelas Dua`, NIS: `11002`, Userable: `App\Models\Student`
  8. Student Name: `Siswa Sebelas Tiga`, NIS: `11003`, Userable: `App\Models\Student`
  9. Student Name: `Siswa Sebelas Empat`, NIS: `11004`, Userable: `App\Models\Student`
  10. Student Name: `Siswa Sebelas Lima`, NIS: `11005`, Userable: `App\Models\Student`
- **For Class 12-A**:
  11. Student Name: `Siswa Dua Belas Satu`, NIS: `12001`, Userable: `App\Models\Student`
  12. Student Name: `Siswa Dua Belas Dua`, NIS: `12002`, Userable: `App\Models\Student`
  13. Student Name: `Siswa Dua Belas Tiga`, NIS: `12003`, Userable: `App\Models\Student`
  14. Student Name: `Siswa Dua Belas Empat`, NIS: `12004`, Userable: `App\Models\Student`
  15. Student Name: `Siswa Dua Belas Lima`, NIS: `12005`, Userable: `App\Models\Student`
- *Note*: All student passwords default to `password` (hashed in `users` table).

### Seed 5: Piket Teams and Schedules
For each class, the seeder will instantiate 5 piket teams representing duty schedules from Monday to Friday. Each student in the class is assigned to exactly 1 team (resulting in 1 student on duty per day).
- **Class 10-A Teams**:
  - `Team Senin` (Monday): Assigned Student: `Siswa Sepuluh Satu`
  - `Team Selasa` (Tuesday): Assigned Student: `Siswa Sepuluh Dua`
  - `Team Rabu` (Wednesday): Assigned Student: `Siswa Sepuluh Tiga`
  - `Team Kamis` (Thursday): Assigned Student: `Siswa Sepuluh Empat`
  - `Team Jumat` (Friday): Assigned Student: `Siswa Sepuluh Lima`
- **Class 11-A Teams**:
  - `Team Senin` (Monday): Assigned Student: `Siswa Sebelas Satu`
  - `Team Selasa` (Tuesday): Assigned Student: `Siswa Sebelas Dua`
  - `Team Rabu` (Wednesday): Assigned Student: `Siswa Sebelas Tiga`
  - `Team Kamis` (Thursday): Assigned Student: `Siswa Sebelas Empat`
  - `Team Jumat` (Friday): Assigned Student: `Siswa Sebelas Lima`
- **Class 12-A Teams**:
  - `Team Senin` (Monday): Assigned Student: `Siswa Dua Belas Satu`
  - `Team Selasa` (Tuesday): Assigned Student: `Siswa Dua Belas Dua`
  - `Team Rabu` (Wednesday): Assigned Student: `Siswa Dua Belas Tiga`
  - `Team Kamis` (Thursday): Assigned Student: `Siswa Dua Belas Empat`
  - `Team Jumat` (Friday): Assigned Student: `Siswa Dua Belas Lima`

### Seed 6: Default App Settings
Seed a single row in the `app_settings` table to represent default values for validation:
- `upload_start_time`: `06:00`
- `upload_end_time`: `08:00`
- `school_latitude`: `-6.200000`
- `school_longitude`: `106.816666`
- `school_radius_meters`: `100`
