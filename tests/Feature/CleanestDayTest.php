<?php

use App\Models\SchoolClass;
use App\Models\DailyClassScore;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('T_CLEANEST_01: Student requests cleanest day without class ID and receives correct cleanest day and breakdown', function () {
    $class = SchoolClass::factory()->create(['name' => '10-A']);
    $studentUser = createStudentUser(['school_class_id' => $class->id]);

    // Monday (June 29, 2026) -> Score: 90, 80 (Avg: 85)
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-06-29', 'score' => 90]);
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-07-06', 'score' => 80]);

    // Tuesday (June 30, 2026) -> Score: 95 (Avg: 95)
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-06-30', 'score' => 95]);

    // Wednesday (July 01, 2026) -> Score: 70, 75 (Avg: 72.5)
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-07-01', 'score' => 70]);
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-07-08', 'score' => 75]);

    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/cleanest-day');

    $response->assertStatus(200);

    $data = $response->json();
    
    // Class assertions
    expect($data['school_class_id'])->toBe($class->id)
        ->and($data['school_class_name'])->toBe('10-A');

    // Cleanest day assertions: Tuesday is cleanest with 95 average
    expect($data['cleanest_day']['day_of_week'])->toBe('Tuesday')
        ->and($data['cleanest_day']['day_name_id'])->toBe('Selasa')
        ->and($data['cleanest_day']['average_score'])->toEqual(95)
        ->and($data['cleanest_day']['max_score'])->toBe(95);

    // Breakdown sorting: Tuesday (95.0) -> Monday (85.0) -> Wednesday (72.5) -> others (0.0)
    $breakdown = $data['breakdown'];
    expect($breakdown[0]['day_of_week'])->toBe('Tuesday')
        ->and($breakdown[0]['average_score'])->toEqual(95)
        ->and($breakdown[1]['day_of_week'])->toBe('Monday')
        ->and($breakdown[1]['average_score'])->toEqual(85)
        ->and($breakdown[2]['day_of_week'])->toBe('Wednesday')
        ->and($breakdown[2]['average_score'])->toEqual(72.5);

    // Non-active days should be present in breakdown with 0.0 values
    $thursdayBreakdown = collect($breakdown)->firstWhere('day_of_week', 'Thursday');
    expect($thursdayBreakdown)->not->toBeNull()
        ->and($thursdayBreakdown['average_score'])->toEqual(0)
        ->and($thursdayBreakdown['max_score'])->toBe(0)
        ->and($thursdayBreakdown['piket_count'])->toBe(0);
});

test('T_CLEANEST_02: Returns null cleanest day when no daily scores exist but breakdown is still present', function () {
    $class = SchoolClass::factory()->create(['name' => '10-B']);
    $studentUser = createStudentUser(['school_class_id' => $class->id]);

    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/cleanest-day');

    $response->assertStatus(200);

    $data = $response->json();
    expect($data['school_class_id'])->toBe($class->id)
        ->and($data['cleanest_day'])->toBeNull()
        ->and(count($data['breakdown']))->toBe(7);
});

test('T_CLEANEST_03: Teacher can request for specific class ID and defaults to homeroom if omitted', function () {
    $classA = SchoolClass::factory()->create(['name' => 'Class-A']);
    $classB = SchoolClass::factory()->create(['name' => 'Class-B']);

    // Teacher 1 is homeroom for Class-A
    $teacherUser = createTeacherUser();
    $teacher = $teacherUser->userable;
    $classA->update(['homeroom_teacher_id' => $teacher->id]);

    // Monday score for Class-A
    DailyClassScore::create(['school_class_id' => $classA->id, 'date' => '2026-06-29', 'score' => 88]);
    
    // Tuesday score for Class-B
    DailyClassScore::create(['school_class_id' => $classB->id, 'date' => '2026-06-30', 'score' => 92]);

    $token = $teacherUser->createToken('test-token')->plainTextToken;

    // 1. Without class ID (should default to Class-A, homeroom class)
    $responseDefault = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/cleanest-day');

    $responseDefault->assertStatus(200);
    $dataDefault = $responseDefault->json();
    expect($dataDefault['school_class_id'])->toBe($classA->id)
        ->and($dataDefault['cleanest_day']['day_of_week'])->toBe('Monday')
        ->and($dataDefault['cleanest_day']['average_score'])->toEqual(88);

    // 2. With class ID for Class-B
    $responseSpecific = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/cleanest-day?school_class_id=' . $classB->id);

    $responseSpecific->assertStatus(200);
    $dataSpecific = $responseSpecific->json();
    expect($dataSpecific['school_class_id'])->toBe($classB->id)
        ->and($dataSpecific['cleanest_day']['day_of_week'])->toBe('Tuesday')
        ->and($dataSpecific['cleanest_day']['average_score'])->toEqual(92);
});

test('T_CLEANEST_04: Admin requests without school_class_id results in 400 error', function () {
    $adminUser = createAdminUser();
    $token = $adminUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/cleanest-day');

    $response->assertStatus(400)
        ->assertJsonFragment(['message' => 'School class ID is required.']);
});

test('T_CLEANEST_05: Non-existent class ID results in 404 error', function () {
    $adminUser = createAdminUser();
    $token = $adminUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/cleanest-day?school_class_id=99999');

    $response->assertStatus(404)
        ->assertJsonFragment(['message' => 'Class not found.']);
});
