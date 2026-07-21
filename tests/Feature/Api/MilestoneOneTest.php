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
    
    $this->seed();
});

test('login endpoints authenticate students, teachers, and admins polymorphically', function () {
    
    $response = $this->postJson('/api/login', [
        'nis' => '10001',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'nis', 'school_class_id', 'school_class_name']]);

    
    $response = $this->postJson('/api/login', [
        'nip' => 'T1002',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'nip', 'is_plh', 'is_homeroom', 'school_class_id', 'school_class_name']]);

    
    $response = $this->postJson('/api/login', [
        'email' => 'admin@smkn1cianjur.sch.id',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'email']]);

    
    $response = $this->postJson('/api/login', [
        'nis' => '10001',
        'password' => 'wrongpassword',
    ]);
    $response->assertStatus(401)
        ->assertJson(['message' => 'Invalid credentials']);
});

test('student JWT login and JWT authenticated requests work successfully', function () {
    
    $response = $this->postJson('/api/student/login', [
        'nis' => '10001',
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure(['token', 'user' => ['id', 'user_id', 'name', 'role', 'nis']]);
        
    $jwtToken = $response->json('token');
    
    
    expect(count(explode('.', $jwtToken)))->toBe(3);

    
    $this->withHeader('Authorization', 'Bearer ' . $jwtToken)
        ->getJson('/api/me')
        ->assertStatus(200)
        ->assertJsonPath('user.nis', '10001');

    
    $this->withHeader('Authorization', 'Bearer ' . $jwtToken . 'invalid')
        ->getJson('/api/me')
        ->assertStatus(401);
});

test('auth middleware endpoints (logout and me) require authentication', function () {
    
    $this->getJson('/api/me')->assertStatus(401);

    
    $student = Student::where('nis', '10001')->first();
    $user = $student->user;
    $token = $user->createToken('test_token')->plainTextToken;

    
    $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/me')
        ->assertStatus(200)
        ->assertJsonPath('user.nis', '10001');

    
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

    $student = Student::where('nis', '10001')->first(); 
    $user = $student->user;
    $token = $user->createToken('test_token')->plainTextToken;

    
    Carbon::setTestNow(Carbon::parse('2026-06-29 07:00:00')); 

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

    
    app('auth')->forgetUser();
    $anotherStudent = Student::where('nis', '10002')->first(); 
    $anotherToken = $anotherStudent->user->createToken('test_token_2')->plainTextToken;

    Carbon::setTestNow(Carbon::parse('2026-06-30 09:00:00')); 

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

    
    Carbon::setTestNow(Carbon::parse('2026-06-30 07:00:00')); 

    $this->withHeader('Authorization', 'Bearer ' . $anotherToken)
        ->postJson('/api/piket/submissions', [
            'photos' => [
                UploadedFile::fake()->image('piket1.jpg'),
                UploadedFile::fake()->image('piket2.jpg'),
                UploadedFile::fake()->image('piket3.jpg'),
            ],
            'latitude' => -6.300000, 
            'longitude' => 107.1373220758853,
        ])
        ->assertStatus(403)
        ->assertJsonPath('message', 'You are too far from school (distance: 58581.32m, maximum: 100.00m).');

    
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
        ->assertJsonPath('message', 'You are not scheduled for piket duty on Tuesday.');

    
    Carbon::setTestNow(Carbon::parse('2026-07-05 07:00:00')); 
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

    
    Holiday::create([
        'date' => '2026-07-01',
        'name' => 'Test Holiday'
    ]);
    Carbon::setTestNow(Carbon::parse('2026-07-01 07:00:00')); 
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
    
    $student = Student::where('nis', '10001')->first(); 
    $anotherClassStudent = Student::where('nis', '11001')->first(); 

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

    
    $token = $student->user->createToken('test_token')->plainTextToken;

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/piket/history');
    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.school_class_id', $student->school_class_id);

    
    app('auth')->forgetUser();
    $plhTeacher = Teacher::where('nip', 'T1003')->first();
    $teacherToken = $plhTeacher->user->createToken('teacher_token')->plainTextToken;

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $teacherToken)
        ->getJson('/api/piket/history');
    $response->assertStatus(200)
        ->assertJsonCount(2);

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $teacherToken)
        ->getJson('/api/piket/history?status=approved');
    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.status', 'approved');
});

test('piket schedules can be listed by anyone and student can see my-team', function () {
    
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('token')->plainTextToken;

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/schedule');
    $response->assertStatus(200)
        ->assertJsonCount(3); 

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/schedule/my-team');
    $response->assertStatus(200)
        ->assertJsonPath('class_id', $student->school_class_id);
});

test('plh teacher can access verification queue and verify submissions', function () {
    
    $student = Student::where('nis', '10001')->first(); 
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

    
    PiketSubmission::calculateClassScores($student->school_class_id, '2026-06-22');

    
    $regularTeacher = Teacher::where('nip', 'T1001')->first();
    $regularToken = $regularTeacher->user->createToken('reg_token')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer ' . $regularToken)
        ->getJson('/api/piket/verification-queue')
        ->assertStatus(403);

    
    app('auth')->forgetUser();
    $plhTeacher = Teacher::where('nip', 'T1003')->first();
    $plhToken = $plhTeacher->user->createToken('plh_token')->plainTextToken;

    $response = $this->withHeader('Authorization', 'Bearer ' . $plhToken)
        ->getJson('/api/piket/verification-queue');
    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $submission->id);

    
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

    
    $dailyScore = DailyClassScore::where('school_class_id', $student->school_class_id)
        ->whereDate('date', '2026-06-22')
        ->first();
    expect($dailyScore->score)->toBe(95);

    
    $monthlyScore = MonthlyClassScore::where('school_class_id', $student->school_class_id)
        ->where('year', 2026)
        ->where('month', 6)
        ->first();
    expect($monthlyScore->score)->toBe(95);
});

test('rankings display sorted classes based on daily, weekly, and monthly intervals', function () {
    
    $teacher = Teacher::where('nip', 'T1001')->first();
    $token = $teacher->user->createToken('token')->plainTextToken;

    $class10A = SchoolClass::where('name', '10-A')->first();
    $class11A = SchoolClass::where('name', '11-A')->first();

    
    DailyClassScore::create(['school_class_id' => $class10A->id, 'date' => '2026-06-22', 'score' => 80]);
    DailyClassScore::create(['school_class_id' => $class11A->id, 'date' => '2026-06-22', 'score' => 90]);

    
    MonthlyClassScore::create(['school_class_id' => $class10A->id, 'year' => 2026, 'month' => 6, 'score' => 80]);
    MonthlyClassScore::create(['school_class_id' => $class11A->id, 'year' => 2026, 'month' => 6, 'score' => 90]);

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/rankings?interval=daily&date=2026-06-22');
    $response->assertStatus(200)
        ->assertJsonPath('0.class_id', $class11A->id)
        ->assertJsonPath('0.score', 90)
        ->assertJsonPath('1.class_id', $class10A->id)
        ->assertJsonPath('1.score', 80);

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/rankings?interval=weekly&date=2026-06-22');
    $response->assertStatus(200)
        ->assertJsonPath('0.class_id', $class11A->id)
        ->assertJsonPath('0.score', 90);

    
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/rankings?interval=monthly&year=2026&month=6');
    $response->assertStatus(200)
        ->assertJsonPath('0.class_id', $class11A->id)
        ->assertJsonPath('0.score', 90);
});
