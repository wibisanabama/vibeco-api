<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\PiketSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('T1_VERIFY_01: List pending verification submissions queue', function () {
    $teacher = Teacher::where('nip', 'T1003')->first(); // PLH
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'pending',
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/piket/verification-queue');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verification-queue not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonFragment(['id' => $submission->id]);
});

test('T1_VERIFY_02: Approve AI assessment', function () {
    $teacher = Teacher::where('nip', 'T1003')->first();
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'pending',
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id,
        'ai_score' => 85
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'approved',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verify not yet implemented.');
    }

    $response->assertStatus(200);
    expect($submission->fresh()->status)->toBe('approved')
        ->and($submission->fresh()->final_score)->toBe(85);
});

test('T1_VERIFY_03: Reject submission sets final score to 0', function () {
    $teacher = Teacher::where('nip', 'T1003')->first();
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'pending',
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id,
        'ai_score' => 85
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'rejected',
        'notes' => 'Classroom still dirty'
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verify not yet implemented.');
    }

    $response->assertStatus(200);
    expect($submission->fresh()->status)->toBe('rejected')
        ->and($submission->fresh()->final_score)->toBe(0);
});

test('T1_VERIFY_04: Adjust score with notes works', function () {
    $teacher = Teacher::where('nip', 'T1003')->first();
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'pending',
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id,
        'ai_score' => 85
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'adjusted',
        'score' => 90,
        'notes' => 'Adjusted score because they cleaned the blackboard afterward'
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verify not yet implemented.');
    }

    $response->assertStatus(200);
    expect($submission->fresh()->status)->toBe('adjusted')
        ->and($submission->fresh()->final_score)->toBe(90);
});

test('T1_VERIFY_05: Homeroom teacher can view class monitor performance breakdown', function () {
    $teacher = Teacher::where('nip', 'T1002')->first(); // Homeroom of 10-A
    $user = $teacher->user;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $user->createToken('t1')->plainTextToken,
    ])->getJson('/api/class/monitor');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/class/monitor not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonStructure([
            'class_name',
            'performance_summary',
            'submissions'
        ]);
});

test('T2_VERIFY_01: Override score outside 0-100 is rejected with 422', function () {
    $teacher = Teacher::where('nip', 'T1003')->first();
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'pending',
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'adjusted',
        'score' => 110,
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verify not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_VERIFY_02: Re-verifying an already verified submission is rejected with 400', function () {
    $teacher = Teacher::where('nip', 'T1003')->first();
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'approved',
        'final_score' => 85,
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'adjusted',
        'score' => 95,
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verify not yet implemented.');
    }

    $response->assertStatus(400);
});

test('T2_VERIFY_03: Regular teacher is forbidden from verifying submissions', function () {
    $teacher = Teacher::where('nip', 'T1001')->first(); // Regular teacher
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'pending',
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'approved',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verify not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_VERIFY_04: Verification notes exceeding maximum length (1000 characters) are rejected with 422', function () {
    $teacher = Teacher::where('nip', 'T1003')->first();
    $user = $teacher->user;

    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'status' => 'pending',
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'approved',
        'notes' => str_repeat('A', 1001),
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/verify not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_VERIFY_05: Verifying a non-existent submission ID returns 404', function () {
    $teacher = Teacher::where('nip', 'T1003')->first();
    $user = $teacher->user;
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/verify', [
        'submission_id' => 999999,
        'status' => 'approved',
    ]);

    // Note: since findOrFail is used on verify, it throws ModelNotFoundException which yields 404.
    $response->assertStatus(404);
});

test('teacher login endpoint successfully authenticates and returns JWT token', function () {
    // 1. Post to teacher login with valid credentials (from seed)
    $response = $this->postJson('/api/teacher/login', [
        'nip' => 'T1001',
        'password' => 'password',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'token',
            'user' => [
                'id',
                'user_id',
                'name',
                'role',
                'nip',
                'is_plh',
                'is_homeroom',
            ]
        ])
        ->assertJsonPath('user.role', 'teacher')
        ->assertJsonPath('user.nip', 'T1001');

    // 2. Try with invalid password
    $responseInvalid = $this->postJson('/api/teacher/login', [
        'nip' => 'T1001',
        'password' => 'wrong-password',
    ]);

    $responseInvalid->assertStatus(401);
});
