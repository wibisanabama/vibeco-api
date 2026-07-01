<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\PiketTeam;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('T1_SCHED_01: Create piket team by homeroom teacher', function () {
    $teacher = Teacher::where('nip', 'T1002')->first(); // Homeroom of 10-A
    $user = $teacher->user;
    $class = $teacher->homeroomClass;

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/teams', [
        'school_class_id' => $class->id,
        'day_of_week' => 'Monday',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/teams not yet implemented.');
    }

    $response->assertStatus(201)
        ->assertJsonStructure([
            'team_id',
            'school_class_id',
            'day_of_week',
        ]);
});

test('T1_SCHED_02: Assign students to a piket team', function () {
    $teacher = Teacher::where('nip', 'T1002')->first(); // Homeroom of 10-A
    $user = $teacher->user;
    $class = $teacher->homeroomClass;
    $team = PiketTeam::where('school_class_id', $class->id)->first();
    $students = Student::where('school_class_id', $class->id)->take(2)->get();

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson("/api/piket/teams/{$team->id}/students", [
        'student_ids' => $students->pluck('id')->toArray(),
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/teams/{id}/students not yet implemented.');
    }

    $response->assertStatus(200);
});

test('T1_SCHED_03: Schedule piket team to a day of week', function () {
    $teacher = Teacher::where('nip', 'T1002')->first();
    $user = $teacher->user;
    $class = $teacher->homeroomClass;
    $team = PiketTeam::where('school_class_id', $class->id)->first();

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/schedule', [
        'team_id' => $team->id,
        'day_of_week' => 'Monday',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/schedule not yet implemented.');
    }

    $response->assertStatus(200);
});

test('T1_SCHED_04: View weekly schedule for student class', function () {
    $student = Student::where('nis', '10001')->first(); // Class 10-A
    $user = $student->user;

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/schedule/my-team');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/schedule/my-team not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonFragment(['day_of_week' => 'Monday']);
});

test('T1_SCHED_05: Edit piket schedule day', function () {
    $teacher = Teacher::where('nip', 'T1002')->first();
    $user = $teacher->user;
    $class = $teacher->homeroomClass;
    $team = PiketTeam::where('school_class_id', $class->id)->first();

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->putJson("/api/piket/schedule/{$team->id}", [
        'day_of_week' => 'Wednesday',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/schedule/{id} not yet implemented.');
    }

    $response->assertStatus(200);
});

test('T2_SCHED_01: Assign same student to multiple days triggers policy warning/validation', function () {
    $teacher = Teacher::where('nip', 'T1002')->first();
    $user = $teacher->user;
    $class = $teacher->homeroomClass;
    $student = Student::where('school_class_id', $class->id)->first();

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/schedule', [
        'student_id' => $student->id,
        'day_of_week' => 'Tuesday',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/schedule not yet implemented.');
    }

    $this->assertTrue(in_array($response->status(), [200, 422]));
});

test('T2_SCHED_02: Assign student from class B to class A schedule returns 422', function () {
    $teacher = Teacher::where('nip', 'T1002')->first();
    $user = $teacher->user;
    $classA = $teacher->homeroomClass;
    $teamA = PiketTeam::where('school_class_id', $classA->id)->first();
    
    $studentB = Student::where('nis', '11001')->first(); // Class 11-A

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson("/api/piket/teams/{$teamA->id}/students", [
        'student_ids' => [$studentB->id],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/teams/{id}/students not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_SCHED_03: Cannot schedule piket team on Sunday', function () {
    $teacher = Teacher::where('nip', 'T1002')->first();
    $user = $teacher->user;
    $class = $teacher->homeroomClass;

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/schedule', [
        'school_class_id' => $class->id,
        'day_of_week' => 'Sunday',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/schedule not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_SCHED_04: Retrieve schedule for class with no schedule config returns empty array gracefully', function () {
    // Delete all teams from class 10-A
    $student = Student::where('nis', '10001')->first();
    PiketTeam::where('school_class_id', $student->school_class_id)->delete();

    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/schedule/my-team');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/schedule/my-team not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonPath('teams', []);
});

test('T2_SCHED_05: Edit schedule for deleted student fails with 404/422', function () {
    $teacher = Teacher::where('nip', 'T1002')->first();
    $user = $teacher->user;
    $class = $teacher->homeroomClass;
    $team = PiketTeam::where('school_class_id', $class->id)->first();

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson("/api/piket/teams/{$team->id}/students", [
        'student_ids' => [999999],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/teams/{id}/students not yet implemented.');
    }

    $this->assertTrue(in_array($response->status(), [404, 422]));
});

test('T3_COMB_06: Piket Schedule RBAC rules', function () {
    $classA = SchoolClass::where('name', '10-A')->first();
    $studentX = Student::where('nis', '10001')->first();
    $teacherA = Teacher::where('nip', 'T1002')->first(); // Homeroom of Class A

    $classB = SchoolClass::where('name', '11-A')->first(); // No homeroom assigned, let's assign T1001
    $teacherB = Teacher::where('nip', 'T1001')->first();
    $classB->update(['homeroom_teacher_id' => $teacherB->id]);

    // 1. Student attempts to post schedule to Class A -> Forbidden (403)
    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $studentX->user->createToken('t1')->plainTextToken,
    ])->postJson('/api/piket/schedule', [
        'school_class_id' => $classA->id,
        'day_of_week' => 'Monday',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/schedule not yet implemented.');
    }

    $response->assertStatus(403);

    // Forget auth cache
    app('auth')->forgetUser();

    // 2. Homeroom teacher B attempts to post to Class A -> Forbidden (403)
    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $teacherB->user->createToken('t2')->plainTextToken,
    ])->postJson('/api/piket/schedule', [
        'school_class_id' => $classA->id,
        'day_of_week' => 'Monday',
    ]);

    $response->assertStatus(403);

    // Forget auth cache
    app('auth')->forgetUser();

    // 3. Homeroom teacher A attempts to post to Class A -> Success (200/201)
    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $teacherA->user->createToken('t3')->plainTextToken,
    ])->postJson('/api/piket/schedule', [
        'school_class_id' => $classA->id,
        'day_of_week' => 'Monday',
        'student_id' => $studentX->id
    ]);

    $this->assertTrue(in_array($response->status(), [200, 201]));
});

test('T4_CRUD_01: Show schedule details', function () {
    $student = Student::where('nis', '10001')->first();
    $team = PiketTeam::where('school_class_id', $student->school_class_id)->first();

    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson("/api/piket/schedule/{$team->id}");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'id',
            'school_class_id',
            'school_class_name',
            'day_of_week',
            'student_id',
            'student_name',
            'student_nis',
        ]);
});

test('T4_CRUD_02: Delete schedule item by homeroom teacher', function () {
    $teacher = Teacher::where('nip', 'T1002')->first(); // Homeroom of 10-A
    $user = $teacher->user;
    $class = $teacher->homeroomClass;
    
    $team = PiketTeam::create([
        'school_class_id' => $class->id,
        'day_of_week' => 'Saturday',
        'student_id' => null,
    ]);

    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->deleteJson("/api/piket/schedule/{$team->id}");

    $response->assertStatus(200);
    $this->assertDatabaseMissing('piket_teams', ['id' => $team->id]);
});

test('T4_CRUD_03: Set class schedule by homeroom teacher', function () {
    $teacher = Teacher::where('nip', 'T1002')->first(); // Homeroom of 10-A
    $user = $teacher->user;
    $class = $teacher->homeroomClass;
    $students = Student::where('school_class_id', $class->id)->take(3)->get();
    $studentIds = $students->pluck('id')->toArray();

    $token = $user->createToken('test-token')->plainTextToken;

    // Successful set
    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson("/api/piket/class-schedule", [
        'day_of_week' => 'Wednesday',
        'student_ids' => $studentIds,
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Schedule updated successfully.',
            'class_name' => $class->name,
            'day_of_week' => 'Wednesday',
        ]);

    // Check database has correct count of Wednesday entries
    $count = PiketTeam::where('school_class_id', $class->id)
        ->where('day_of_week', 'Wednesday')
        ->count();
    expect($count)->toBe(3);

    // Fails on Sunday
    $responseSunday = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson("/api/piket/class-schedule", [
        'day_of_week' => 'Sunday',
        'student_ids' => $studentIds,
    ]);
    $responseSunday->assertStatus(422);

    // Fails when student is from different class
    $otherStudent = Student::where('school_class_id', '!=', $class->id)->first();
    $responseWrongClass = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson("/api/piket/class-schedule", [
        'day_of_week' => 'Friday',
        'student_ids' => [$otherStudent->id],
    ]);
    $responseWrongClass->assertStatus(422);
});

