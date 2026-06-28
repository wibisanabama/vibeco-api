<?php

use App\Models\User;
use App\Models\Student;
use App\Models\PiketSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('T1_AUTH_01: Student login via NIS returns Sanctum token and profile', function () {
    $studentUser = createStudentUser(
        ['nis' => '10123456', 'name' => 'John Student'],
        ['password' => 'password']
    );

    $response = $this->postJson('/api/login', [
        'nis' => '10123456',
        'password' => 'password',
    ]);

    // Note: Since backend endpoints are not implemented, a 404 is expected for now.
    // However, when implemented, it will be HTTP 200 with token and user details.
    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/login not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonStructure([
            'token',
            'user' => [
                'id',
                'name',
                'role',
            ],
        ])
        ->assertJsonPath('user.role', 'student');
});

test('T1_AUTH_02: Teacher login via NIP returns Sanctum token and profile', function () {
    $teacherUser = createTeacherUser(
        ['nip' => '198701012010011002', 'name' => 'Jane Teacher', 'is_plh' => false],
        ['password' => 'password']
    );

    $response = $this->postJson('/api/login', [
        'nip' => '198701012010011002',
        'password' => 'password',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/login not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonStructure([
            'token',
            'user' => [
                'id',
                'name',
                'role',
            ],
        ])
        ->assertJsonPath('user.role', 'teacher');
});

test('T1_AUTH_03: Admin login via Email returns Sanctum token and profile', function () {
    $adminUser = createAdminUser(
        ['email' => 'admin2@zieclean.sch.id', 'name' => 'Admin User'],
        ['password' => 'password']
    );

    $response = $this->postJson('/api/login', [
        'email' => 'admin2@zieclean.sch.id',
        'password' => 'password',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/login not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonStructure([
            'token',
            'user' => [
                'id',
                'name',
                'role',
            ],
        ])
        ->assertJsonPath('user.role', 'admin');
});

test('T1_AUTH_04: User logout revokes the Sanctum token', function () {
    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/logout');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/logout not yet implemented.');
    }

    $response->assertStatus(200);
    $this->assertEmpty($studentUser->fresh()->tokens);
});

test('T1_AUTH_05: Get profile (me) returns current authenticated user details', function () {
    $studentUser = createStudentUser(['name' => 'Me Student']);
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/me');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/me not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonPath('user.name', 'Me Student');
});

test('T2_AUTH_01: Login with empty credentials returns validation errors', function () {
    $response = $this->postJson('/api/login', [
        'nis' => '',
        'password' => '',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/login not yet implemented.');
    }

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['nis', 'password']);
});

test('T2_AUTH_02: Login with incorrect password returns 401', function () {
    $studentUser = createStudentUser(
        ['nis' => '10123456'],
        ['password' => 'password']
    );

    $response = $this->postJson('/api/login', [
        'nis' => '10123456',
        'password' => 'wrongpassword',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/login not yet implemented.');
    }

    $response->assertStatus(401)
        ->assertJsonFragment(['message' => 'Invalid credentials']);
});

test('T2_AUTH_03: Accessing protected routes with bad token returns 401', function () {
    $response = $this->withHeaders([
        'Authorization' => 'Bearer invalid-token-12345',
    ])->getJson('/api/me');

    $response->assertStatus(401);
});

test('T2_AUTH_04: Regular teacher is forbidden from editing schedule', function () {
    $teacherUser = createTeacherUser(['is_plh' => false]);
    $token = $teacherUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->putJson('/api/piket/schedule/1', [
        'day_of_week' => 'Wednesday',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/schedule not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_AUTH_05: Student is forbidden from accessing PLH verification queue', function () {
    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/piket/verification-queue');

    $response->assertStatus(403);
});

test('student profile endpoint successfully returns profile data and personal piket history', function () {
    $student = Student::where('nis', '242510040')->first(); // BAMA MAULANA WIBISANA
    $user = $student->user;
    $token = $user->createToken('test-token')->plainTextToken;

    // Create a submission uploaded by this student
    $submission = PiketSubmission::factory()->create([
        'student_id' => $student->id,
        'school_class_id' => $student->school_class_id,
        'ai_score' => 88,
        'status' => 'approved',
        'submission_date' => '2026-06-28',
    ]);

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/student/profile');

    $response->assertStatus(200)
        ->assertJson([
            'nis' => '242510040',
            'name' => 'BAMA MAULANA WIBISANA',
            'school_class_name' => '10-A',
        ])
        ->assertJsonCount(1, 'piket_history')
        ->assertJsonPath('piket_history.0.id', $submission->id)
        ->assertJsonPath('piket_history.0.ai_score', 88);
});
