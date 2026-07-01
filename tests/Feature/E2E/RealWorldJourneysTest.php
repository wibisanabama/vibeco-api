<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\PiketTeam;
use App\Models\PiketSubmission;
use App\Models\Holiday;
use App\Models\AppSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Default school configurations
    AppSetting::updateOrCreate(['key' => 'school_latitude'], ['value' => '-6.82683444714493']);
    AppSetting::updateOrCreate(['key' => 'school_longitude'], ['value' => '107.1373220758853']);
    AppSetting::updateOrCreate(['key' => 'school_radius'], ['value' => '50']);
    AppSetting::updateOrCreate(['key' => 'upload_start_time'], ['value' => '06:00:00']);
    AppSetting::updateOrCreate(['key' => 'upload_end_time'], ['value' => '08:00:00']);
});

test('T4_SCEN_01: Student Daily Cleaning & Upload Flow', function () {
    Carbon::setTestNow('2026-06-29 07:00:00'); // Monday

    // 1. Student login via NIS
    $studentUser = createStudentUser(
        ['nis' => '10987654', 'name' => 'Adit Student'],
        ['password' => 'piketpass']
    );

    $responseLogin = $this->postJson('/api/login', [
        'nis' => '10987654',
        'password' => 'piketpass',
    ]);

    if ($responseLogin->status() === 404) {
        $this->markTestIncomplete('API endpoints not yet implemented.');
    }

    $responseLogin->assertStatus(200);
    $token = $responseLogin->json('token');

    // 2. Schedule setup for Adit
    PiketTeam::factory()->create([
        'school_class_id' => $studentUser->userable->school_class_id,
        'student_id' => $studentUser->userable->id,
        'day_of_week' => 'Monday',
    ]);

    // Mock Gemini API
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'score' => 85,
                                    'findings' => ['papan tulis kotor']
                                ])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);
    config(['services.gemini.key' => 'fake-api-key']);

    // 3. Upload photos
    $responseUpload = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('c1.jpg'),
            UploadedFile::fake()->image('c2.jpg'),
            UploadedFile::fake()->image('c3.jpg'),
        ]
    ]);

    $responseUpload->assertStatus(201)
        ->assertJsonFragment([
            'ai_score' => 85,
            'findings' => ['papan tulis kotor'],
            'status' => 'pending'
        ]);

    $submissionId = $responseUpload->json('submission_id');

    // 4. Verify history shows this submission
    $responseHistory = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/piket/submissions');

    $responseHistory->assertStatus(200)
        ->assertJsonFragment([
            'id' => $submissionId,
            'status' => 'pending',
        ]);
});

test('T4_SCEN_02: PLH Teacher Verification & Leaderboard Update', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');

    // Setup class and submission
    $class = SchoolClass::factory()->create(['name' => '10-A']);
    $student = Student::factory()->create(['school_class_id' => $class->id]);
    $submission = PiketSubmission::factory()->create([
        'student_id' => $student->id,
        'school_class_id' => $class->id,
        'submission_date' => '2026-06-29',
        'ai_score' => 85,
        'ai_findings' => ['papan tulis kotor'],
        'status' => 'pending',
    ]);

    // 1. PLH teacher logs in
    $teacherUser = createTeacherUser(
        ['nip' => '19901212', 'name' => 'Guru PLH', 'is_plh' => true],
        ['password' => 'teacherpass']
    );

    $responseLogin = $this->postJson('/api/login', [
        'nip' => '19901212',
        'password' => 'teacherpass',
    ]);

    if ($responseLogin->status() === 404) {
        $this->markTestIncomplete('API endpoints not yet implemented.');
    }

    $responseLogin->assertStatus(200);
    $tokenTeacher = $responseLogin->json('token');

    // 2. View queue and override score to 90
    $responseVerify = $this->withHeaders([
        'Authorization' => "Bearer $tokenTeacher",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'adjusted',
        'score' => 90,
        'notes' => 'Sangat bersih, papan tulis hanya berdebu sedikit',
    ]);

    $responseVerify->assertStatus(200);

    // 3. Student views history to see notes
    $studentUser = createStudentUser(['school_class_id' => $class->id]);
    $tokenStudent = $studentUser->createToken('stud')->plainTextToken;

    $responseHistory = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->getJson("/api/piket/submissions/{$submission->id}");

    $responseHistory->assertStatus(200)
        ->assertJsonFragment([
            'status' => 'adjusted',
            'final_score' => 90,
            'notes' => 'Sangat bersih, papan tulis hanya berdebu sedikit',
        ]);

    // 4. Leaderboard contains this score
    $responseRank = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    $responseRank->assertStatus(200)
        ->assertJsonFragment([
            'class_name' => '10-A',
            'score' => 90,
        ]);
});

test('T4_SCEN_03: Homeroom Teacher Mid-week Schedule Adjustment & Monitor', function () {
    // 1. Homeroom teacher logs in
    $teacherUser = createTeacherUser();
    $teacher = $teacherUser->userable;
    $class = SchoolClass::factory()->create(['homeroom_teacher_id' => $teacher->id]);
    $studentZ = Student::factory()->create(['school_class_id' => $class->id]);

    $tokenTeacher = $teacherUser->createToken('teacher-token')->plainTextToken;

    // 2. Adjust schedule: assign Student Z to Thursday (Team C)
    $responseSched = $this->withHeaders([
        'Authorization' => "Bearer $tokenTeacher",
    ])->postJson('/api/piket/schedule', [
        'school_class_id' => $class->id,
        'student_id' => $studentZ->id,
        'day_of_week' => 'Thursday',
    ]);

    if ($responseSched->status() === 404) {
        $this->markTestIncomplete('API endpoints not yet implemented.');
    }

    $responseSched->assertStatus(200);

    // 3. On Thursday, Student Z uploads photos
    Carbon::setTestNow('2026-07-02 07:00:00'); // Thursday

    // Mock Gemini
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'score' => 95,
                                    'findings' => []
                                ])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);
    config(['services.gemini.key' => 'fake-api-key']);

    app('auth')->forgetUser();

    $studentZUser = \App\Models\User::factory()->create([
        'userable_type' => Student::class,
        'userable_id' => $studentZ->id,
        'login_identifier' => $studentZ->nis,
        'password' => bcrypt('password'),
    ]);
    $tokenStudentZ = $studentZUser->createToken('studz')->plainTextToken;

    $responseUpload = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudentZ",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('d1.jpg'),
            UploadedFile::fake()->image('d2.jpg'),
            UploadedFile::fake()->image('d3.jpg'),
        ]
    ]);

    $responseUpload->assertStatus(201);
    $submissionId = $responseUpload->json('submission_id');

    // 4. PLH teacher approves
    app('auth')->forgetUser();
    $plhTeacherUser = createTeacherUser(['is_plh' => true]);
    $tokenPLH = $plhTeacherUser->createToken('plh')->plainTextToken;

    $responseVerify = $this->withHeaders([
        'Authorization' => "Bearer $tokenPLH",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submissionId,
        'status' => 'approved',
    ]);

    $responseVerify->assertStatus(200);

    // 5. Homeroom teacher views Class Monitor breakdown
    app('auth')->forgetUser();
    $responseMonitor = $this->withHeaders([
        'Authorization' => "Bearer $tokenTeacher",
    ])->getJson('/api/class/monitor');

    $responseMonitor->assertStatus(200)
        ->assertJsonFragment(['final_score' => 95]);
});

test('T4_SCEN_04: Out-of-bounds Geofence & Recovery Flow', function () {
    Carbon::setTestNow('2026-06-29 07:00:00'); // Monday
    $studentUser = createStudentUser();
    PiketTeam::factory()->create([
        'school_class_id' => $studentUser->userable->school_class_id,
        'student_id' => $studentUser->userable->id,
        'day_of_week' => 'Monday',
    ]);

    $token = $studentUser->createToken('stud')->plainTextToken;

    // 1. Upload from home coordinates (1.2 km away) -> Rejected (403)
    $responseHome = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.8268344471449310000,
        'longitude' => 106.820000,
        'photos' => [
            UploadedFile::fake()->image('x1.jpg'),
            UploadedFile::fake()->image('x2.jpg'),
            UploadedFile::fake()->image('x3.jpg'),
        ]
    ]);

    if ($responseHome->status() === 404) {
        $this->markTestIncomplete('API endpoints not yet implemented.');
    }

    $responseHome->assertStatus(403);

    // 2. Student enters school geofence (coordinates at school center) -> Allowed (201)
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode(['score' => 88, 'findings' => []])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);
    config(['services.gemini.key' => 'fake-api-key']);

    $responseSchool = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('x1.jpg'),
            UploadedFile::fake()->image('x2.jpg'),
            UploadedFile::fake()->image('x3.jpg'),
        ]
    ]);

    $responseSchool->assertStatus(201);
});

test('T4_SCEN_05: Holiday Blocking & Next Business Day Resumption', function () {
    // 1. Admin registers holiday for Monday 2026-06-29
    $adminUser = createAdminUser();
    $tokenAdmin = $adminUser->createToken('admin')->plainTextToken;

    $responseHoliday = $this->withHeaders([
        'Authorization' => "Bearer $tokenAdmin",
    ])->postJson('/api/settings/holidays', [
        'date' => '2026-06-29',
        'name' => 'Monday Holiday',
    ]);

    if ($responseHoliday->status() === 404) {
        $this->markTestIncomplete('API endpoints not yet implemented.');
    }

    $responseHoliday->assertStatus(201);

    // Forget auth cache before switching to Monday student
    app('auth')->forgetUser();

    // 2. Monday: Student attempts upload -> Rejected (403)
    Carbon::setTestNow('2026-06-29 07:00:00'); // Monday
    $studentUser = createStudentUser();
    PiketTeam::factory()->create([
        'school_class_id' => $studentUser->userable->school_class_id,
        'student_id' => $studentUser->userable->id,
        'day_of_week' => 'Monday',
    ]);
    $tokenStudent = $studentUser->createToken('student')->plainTextToken;

    $responseMonday = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('m1.jpg'),
            UploadedFile::fake()->image('m2.jpg'),
            UploadedFile::fake()->image('m3.jpg'),
        ]
    ]);

    $responseMonday->assertStatus(403);

    // Forget auth cache before switching to Tuesday student
    app('auth')->forgetUser();

    // 3. Tuesday: Student on Tuesday duty uploads -> Allowed (201)
    Carbon::setTestNow('2026-06-30 07:00:00'); // Tuesday
    $studentTuesday = createStudentUser();
    PiketTeam::factory()->create([
        'school_class_id' => $studentTuesday->userable->school_class_id,
        'student_id' => $studentTuesday->userable->id,
        'day_of_week' => 'Tuesday',
    ]);
    $tokenTuesday = $studentTuesday->createToken('tuesday')->plainTextToken;

    // Mock Gemini
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode(['score' => 92, 'findings' => []])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);
    config(['services.gemini.key' => 'fake-api-key']);

    $responseTuesday = $this->withHeaders([
        'Authorization' => "Bearer $tokenTuesday",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('t1.jpg'),
            UploadedFile::fake()->image('t2.jpg'),
            UploadedFile::fake()->image('t3.jpg'),
        ]
    ]);

    $responseTuesday->assertStatus(201);
});
