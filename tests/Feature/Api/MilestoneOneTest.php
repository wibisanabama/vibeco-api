<?php

use App\Models\User;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\Admin;
use App\Models\PiketSubmission;
use App\Models\DailyClassScore;
use App\Models\MonthlyClassScore;
use App\Models\Holiday;
use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Seed database before each test
    $this->seed();
});

test('login endpoints authenticate students, teachers, and admins polymorphically', function () {
    // 1. Test Student login (NIS + password)
    $response = $this->postJson('/api/login', [
        'nis' => '10001',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'nis', 'school_class_id', 'school_class_name']]);

    // 2. Test Teacher login (NIP + password)
    $response = $this->postJson('/api/login', [
        'nip' => 'T1002',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'nip', 'is_plh', 'is_homeroom', 'school_class_id', 'school_class_name']]);

    // 3. Test Admin login (email + password)
    $response = $this->postJson('/api/login', [
        'email' => 'admin@smkn1cianjur.sch.id',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'email']]);

    // 4. Test Invalid credentials login
    $response = $this->postJson('/api/login', [
        'nis' => '10001',
        'password' => 'wrongpassword',
    ]);
    $response->assertStatus(401)
        ->assertJson(['message' => 'Invalid credentials']);
});

test('student JWT login and JWT authenticated requests work successfully', function () {
    // 1. Successful student JWT login
    $response = $this->postJson('/api/student/login', [
        'nis' => '10001',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'nis']]);
        
    $jwtToken = $response->json('token');
    
    // Ensure the token has 3 parts (is a valid JWT format)
    expect(count(explode('.', $jwtToken)))->toBe(3);

    // 2. Access /api/me with valid JWT token -> Success
    $this->withHeader('Authorization', 'Bearer ' . $jwtToken)
        ->getJson('/api/me')
        ->assertStatus(200)
        ->assertJsonPath('user.nis', '10001');

    // 3. Access /api/me with invalid JWT token -> Unauthenticated
    $this->withHeader('Authorization', 'Bearer ' . $jwtToken . 'invalid')
        ->getJson('/api/me')
        ->assertStatus(401);
});

test('auth middleware endpoints (logout and me) require authentication', function () {
    // Test me when unauthenticated
    $this->getJson('/api/me')->assertStatus(401);

    // Login a student
    $student = Student::where('nis', '10001')->first();
    $user = $student->user;
    $token = $user->createToken('test_token')->plainTextToken;

    // Test me when authenticated
    $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/me')
        ->assertStatus(200)
        ->assertJsonPath('user.nis', '10001');

    // Test logout when authenticated
    $this->withHeader('Authorization', 'Bearer ' . $token)
        ->postJson('/api/logout')
        ->assertStatus(200)
        ->assertJson(['message' => 'Successfully logged out.']);
});

test('piket submission validation checks: schedule, time-window, geofencing, holidays, sundays', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode(['score' => 85, 'findings' => ['lantai bersih']])]]]
            ]]
        ], 200)
    ]);

    $student = Student::where('nis', '10001')->first(); // Class 10-A, Monday duty
    $user = $student->user;
    $token = $user->createToken('test_token')->plainTextToken;

    // 1. Submit on Monday during valid time window and coordinates -> SUCCESS
    Carbon::setTestNow(Carbon::parse('2026-06-29 07:00:00')); // Monday, 7:00 AM

    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.82683444714493,
            'longitude' => 107.1373220758853,
        ]);

    $response->assertStatus(201)
        ->assertJson([
            'ai_score' => 85,
            'findings' => ['lantai bersih'],
            'status' => 'pending'
        ]);

    // 2. Submit duplicate on the same day -> Fails
    $this->withHeader('Authorization', 'Bearer ' . $token)
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.82683444714493,
            'longitude' => 107.1373220758853,
        ])
        ->assertStatus(400)
        ->assertJsonPath('message', 'Your class has already uploaded a piket report for today.');

    // 3. Submit outside time window (09:00 AM) -> Fails
    app('auth')->forgetUser();
    $anotherStudent = Student::where('nis', '10002')->first(); // Class 10-A, Tuesday duty
    $anotherToken = $anotherStudent->user->createToken('test_token_2')->plainTextToken;

    Carbon::setTestNow(Carbon::parse('2026-06-30 09:00:00')); // Tuesday, 9:00 AM

    $this->withHeader('Authorization', 'Bearer ' . $anotherToken)
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.82683444714493,
            'longitude' => 107.1373220758853,
        ])
        ->assertStatus(403)
        ->assertJsonPath('message', 'Piket upload is only allowed between 06:00 and 08:00.');

    // 4. Submit outside geofence (too far) -> Fails
    Carbon::setTestNow(Carbon::parse('2026-06-30 07:00:00')); // Tuesday, 7:00 AM

    $this->withHeader('Authorization', 'Bearer ' . $anotherToken)
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.300000, // Very far latitude
            'longitude' => 107.1373220758853,
        ])
        ->assertStatus(403)
        ->assertJsonPath('message', 'You are too far from school (distance: 58581.32m, maximum: 100.00m).');

    // 5. Submit when not on duty -> Fails
    app('auth')->forgetUser();
    $this->withHeader('Authorization', 'Bearer ' . $token) // Student 10001 (NIS 10001) is Monday, today is Tuesday
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.82683444714493,
            'longitude' => 107.1373220758853,
        ])
        ->assertStatus(403)
        ->assertJsonPath('message', 'You are not scheduled for piket duty on Tuesday.');

    // 6. Submit on Sunday -> Fails
    Carbon::setTestNow(Carbon::parse('2026-07-05 07:00:00')); // Sunday
    app('auth')->forgetUser();
    $this->withHeader('Authorization', 'Bearer ' . $token)
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.82683444714493,
            'longitude' => 107.1373220758853,
        ])
        ->assertStatus(403)
        ->assertJsonPath('message', 'Piket submissions are not allowed on Sundays.');

    // 7. Submit on Holiday -> Fails
    Holiday::create([
        'date' => '2026-07-01',
        'name' => 'Test Holiday'
    ]);
    Carbon::setTestNow(Carbon::parse('2026-07-01 07:00:00')); // Wednesday (normally Student 10003 is on duty)
    app('auth')->forgetUser();
    $thirdStudent = Student::where('nis', '10003')->first();
    $thirdToken = $thirdStudent->user->createToken('test_token_3')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer ' . $thirdToken)
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.82683444714493,
            'longitude' => 107.1373220758853,
        ])
        ->assertStatus(403)
        ->assertJsonPath('message', 'Piket submissions are not allowed on holidays.');
});

test('piket history endpoint returns correct filtered results', function () {
    // Seed some submissions
    $student = Student::where('nis', '10001')->first(); // Class 10-A
    $anotherClassStudent = Student::where('nis', '11001')->first(); // Class 11-A

    PiketSubmission::create([
        'student_id' => $student->id,
        'school_class_id' => $student->school_class_id,
        'submission_date' => '2026-06-22',
        'photos' => ['photo1.jpg'],
        'latitude' => -6.82683444714493,
        'longitude' => 106.8,
        'ai_score' => 80,
        'status' => 'pending',
    ]);

    PiketSubmission::create([
        'student_id' => $anotherClassStudent->id,
        'school_class_id' => $anotherClassStudent->school_class_id,
        'submission_date' => '2026-06-22',
        'photos' => ['photo2.jpg'],
        'latitude' => -6.82683444714493,
        'longitude' => 106.8,
        'ai_score' => 90,
        'status' => 'approved',
    ]);

    // Student 10001 NIS logs in
    $token = $student->user->createToken('test_token')->plainTextToken;

    // Student must only see their class's submissions (Class 10-A)
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/piket/history');
    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.school_class_id', $student->school_class_id);

    // PLH Teacher logs in (Teacher T1003)
    app('auth')->forgetUser();
    $plhTeacher = Teacher::where('nip', 'T1003')->first();
    $teacherToken = $plhTeacher->user->createToken('teacher_token')->plainTextToken;

    // Teacher should see all submissions
    $response = $this->withHeader('Authorization', 'Bearer ' . $teacherToken)
        ->getJson('/api/piket/history');
    $response->assertStatus(200)
        ->assertJsonCount(2);

    // Teacher filters by status approved
    $response = $this->withHeader('Authorization', 'Bearer ' . $teacherToken)
        ->getJson('/api/piket/history?status=approved');
    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.status', 'approved');
});

test('piket schedules can be listed by anyone and student can see my-team', function () {
    // Login student
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('token')->plainTextToken;

    // Get all schedules
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/schedule');
    $response->assertStatus(200)
        ->assertJsonCount(3); // 3 classes in total

    // Get my class team
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/schedule/my-team');
    $response->assertStatus(200)
        ->assertJsonPath('class_id', $student->school_class_id);
});

test('plh teacher can access verification queue and verify submissions', function () {
    // Seed a pending submission
    $student = Student::where('nis', '10001')->first(); // Class 10-A
    $submission = PiketSubmission::create([
        'student_id' => $student->id,
        'school_class_id' => $student->school_class_id,
        'submission_date' => '2026-06-22',
        'photos' => ['photo1.jpg'],
        'latitude' => -6.82683444714493,
        'longitude' => 106.8,
        'ai_score' => 80,
        'status' => 'pending',
    ]);

    // Recalculate class scores initially
    PiketSubmission::calculateClassScores($student->school_class_id, '2026-06-22');

    // 1. Regular teacher tries to view queue -> forbidden
    $regularTeacher = Teacher::where('nip', 'T1001')->first();
    $regularToken = $regularTeacher->user->createToken('reg_token')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer ' . $regularToken)
        ->getJson('/api/piket/verification-queue')
        ->assertStatus(403);

    // 2. PLH teacher views queue -> success
    app('auth')->forgetUser();
    $plhTeacher = Teacher::where('nip', 'T1003')->first();
    $plhToken = $plhTeacher->user->createToken('plh_token')->plainTextToken;

    $response = $this->withHeader('Authorization', 'Bearer ' . $plhToken)
        ->getJson('/api/piket/verification-queue');
    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $submission->id);

    // 3. PLH teacher verifies and adjusts score -> success
    $response = $this->withHeader('Authorization', 'Bearer ' . $plhToken)
        ->postJson('/api/piket/verify', [
            'submission_id' => $submission->id,
            'status' => 'adjusted',
            'score' => 95,
            'notes' => 'Sangat bersih setelah dibersihkan ulang.'
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('submission.status', 'adjusted')
        ->assertJsonPath('submission.final_score', 95);

    // Verify daily class scores got updated
    $dailyScore = DailyClassScore::where('school_class_id', $student->school_class_id)
        ->whereDate('date', '2026-06-22')
        ->first();
    expect($dailyScore->score)->toBe(95);

    // Verify monthly class scores got updated
    $monthlyScore = MonthlyClassScore::where('school_class_id', $student->school_class_id)
        ->where('year', 2026)
        ->where('month', 6)
        ->first();
    expect($monthlyScore->score)->toBe(95);
});

test('rankings display sorted classes based on daily, weekly, and monthly intervals', function () {
    // Login teacher
    $teacher = Teacher::where('nip', 'T1001')->first();
    $token = $teacher->user->createToken('token')->plainTextToken;

    $class10A = SchoolClass::where('name', '10-A')->first();
    $class11A = SchoolClass::where('name', '11-A')->first();

    // Seed some daily scores
    DailyClassScore::create(['school_class_id' => $class10A->id, 'date' => '2026-06-22', 'score' => 80]);
    DailyClassScore::create(['school_class_id' => $class11A->id, 'date' => '2026-06-22', 'score' => 90]);

    // Monthly class scores
    MonthlyClassScore::create(['school_class_id' => $class10A->id, 'year' => 2026, 'month' => 6, 'score' => 80]);
    MonthlyClassScore::create(['school_class_id' => $class11A->id, 'year' => 2026, 'month' => 6, 'score' => 90]);

    // 1. Check daily rankings sorted descending
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/rankings?interval=daily&date=2026-06-22');
    $response->assertStatus(200)
        ->assertJsonPath('0.class_id', $class11A->id)
        ->assertJsonPath('0.score', 90)
        ->assertJsonPath('1.class_id', $class10A->id)
        ->assertJsonPath('1.score', 80);

    // 2. Check weekly rankings
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/rankings?interval=weekly&date=2026-06-22');
    $response->assertStatus(200)
        ->assertJsonPath('0.class_id', $class11A->id)
        ->assertJsonPath('0.score', 90);

    // 3. Check monthly rankings
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/rankings?interval=monthly&year=2026&month=6');
    $response->assertStatus(200)
        ->assertJsonPath('0.class_id', $class11A->id)
        ->assertJsonPath('0.score', 90);
});
