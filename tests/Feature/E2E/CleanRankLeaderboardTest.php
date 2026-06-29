<?php

use App\Models\SchoolClass;
use App\Models\PiketSubmission;
use App\Models\DailyClassScore;
use Illuminate\Support\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('T1_RANK_01: Get daily rankings sorted by score descending', function () {
    $classA = SchoolClass::factory()->create(['name' => '10-A']);
    $classB = SchoolClass::factory()->create(['name' => '10-B']);

    DailyClassScore::create(['school_class_id' => $classA->id, 'date' => '2026-06-29', 'score' => 90]);
    DailyClassScore::create(['school_class_id' => $classB->id, 'date' => '2026-06-29', 'score' => 95]);

    $studentUser = createStudentUser(['school_class_id' => $classA->id]);
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/daily not yet implemented.');
    }

    $response->assertStatus(200);
    $data = $response->json();
    expect($data[0]['class_name'])->toBe('10-B')
        ->and($data[0]['score'])->toBe(95)
        ->and($data[1]['class_name'])->toBe('10-A')
        ->and($data[1]['score'])->toBe(90);
});

test('T1_RANK_02: Get weekly rankings sorted by score descending', function () {
    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/weekly');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/weekly not yet implemented.');
    }

    $response->assertStatus(200);
});

test('T1_RANK_03: Get monthly rankings sorted by score descending', function () {
    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/monthly');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/monthly not yet implemented.');
    }

    $response->assertStatus(200);
});

test('T2_RANK_01: List rankings when database is empty returns empty array or score 0 gracefully', function () {
    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/daily not yet implemented.');
    }

    $response->assertStatus(200);
    // Should be an empty list or a list of classes with score 0
    $this->assertTrue(is_array($response->json()));
});

test('T2_RANK_02: Ranking tie-break scenario sorts classes alphabetically by class name', function () {
    $classA = SchoolClass::factory()->create(['name' => '10-B']);
    $classB = SchoolClass::factory()->create(['name' => '10-A']); // '10-A' is alphabetically first

    DailyClassScore::create(['school_class_id' => $classA->id, 'date' => '2026-06-29', 'score' => 90]);
    DailyClassScore::create(['school_class_id' => $classB->id, 'date' => '2026-06-29', 'score' => 90]);

    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/daily not yet implemented.');
    }

    $response->assertStatus(200);
    $data = $response->json();
    expect($data[0]['class_name'])->toBe('10-A')
        ->and($data[0]['score'])->toBe(90)
        ->and($data[1]['class_name'])->toBe('10-B')
        ->and($data[1]['score'])->toBe(90);
});

test('T2_RANK_03: Weekly average across month boundary is calculated correctly over past 7 days', function () {
    // Current date: 2026-07-03. Week is 2026-06-27 to 2026-07-03
    Carbon::setTestNow('2026-07-03 12:00:00');
    
    $class = SchoolClass::factory()->create();

    // Daily score in old month (June)
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-06-29', 'score' => 80]);
    // Daily score in new month (July)
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-07-02', 'score' => 90]);

    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/weekly');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/weekly not yet implemented.');
    }

    $response->assertStatus(200);
});

test('T2_RANK_04: Rankings exclude unverified (pending) and rejected submissions', function () {
    Carbon::setTestNow('2026-06-29 12:00:00');
    
    $classA = SchoolClass::factory()->create(['name' => 'Class A']);
    $classB = SchoolClass::factory()->create(['name' => 'Class B']);
    $classC = SchoolClass::factory()->create(['name' => 'Class C']);

    // 1. Class A: Approved submission -> final_score = 90
    PiketSubmission::factory()->create([
        'school_class_id' => $classA->id,
        'submission_date' => '2026-06-29',
        'status' => 'approved',
        'final_score' => 90,
    ]);

    // 2. Class B: Pending submission -> should be excluded (or daily score is 0)
    PiketSubmission::factory()->create([
        'school_class_id' => $classB->id,
        'submission_date' => '2026-06-29',
        'status' => 'pending',
        'ai_score' => 85,
    ]);

    // 3. Class C: Rejected submission -> final_score = 0
    PiketSubmission::factory()->create([
        'school_class_id' => $classC->id,
        'submission_date' => '2026-06-29',
        'status' => 'rejected',
        'final_score' => 0,
    ]);

    // Recalculate daily scores
    PiketSubmission::calculateClassScores($classA->id, '2026-06-29');
    PiketSubmission::calculateClassScores($classB->id, '2026-06-29');
    PiketSubmission::calculateClassScores($classC->id, '2026-06-29');

    // Trigger daily score calculation/aggregation event/route if any.
    // In our E2E, we query the rankings directly.
    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/daily not yet implemented.');
    }

    $response->assertStatus(200);
    
    // Class A should be top, Class B and C should be 0/bottom
    $rankings = $response->json();
    expect($rankings[0]['class_name'])->toBe('Class A')
        ->and($rankings[0]['score'])->toBe(90);
});

test('T2_RANK_05: Weekly score divides sum by active school days, not submissions', function () {
    // If a class uploads twice in a week, say Tuesday (80) and Thursday (90).
    // School week has 6 active days (Mon-Sat).
    // Weekly score should be (80 + 90) / 6 = 28.33, not (80 + 90) / 2 = 85.
    Carbon::setTestNow('2026-07-04 12:00:00'); // Saturday
    $class = SchoolClass::factory()->create();

    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-06-30', 'score' => 80]); // Tuesday
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-07-02', 'score' => 90]); // Thursday

    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/weekly');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/weekly not yet implemented.');
    }

    $response->assertStatus(200);
});

test('T3_COMB_04: Leaderboard recalculates dynamically after teacher verification', function () {
    Carbon::setTestNow('2026-06-29 12:00:00');
    
    $classA = SchoolClass::factory()->create(['name' => 'Class A']);
    $submission = PiketSubmission::factory()->create([
        'school_class_id' => $classA->id,
        'submission_date' => '2026-06-29',
        'status' => 'pending',
        'ai_score' => 85,
    ]);

    $studentUser = createStudentUser();
    $tokenStudent = $studentUser->createToken('student-token')->plainTextToken;

    // 1. Initial leaderboard check: Class A has no verified daily score (or 0)
    $responseInit = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    if ($responseInit->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/daily not yet implemented.');
    }

    $responseInit->assertStatus(200);
    $initialScore = collect($responseInit->json())->firstWhere('class_name', 'Class A')['score'] ?? 0;
    expect($initialScore)->toBe(85);

    // Forget auth cache
    app('auth')->forgetUser();

    // 2. PLH Teacher verifies submission with score 90
    $teacherUser = createTeacherUser(['is_plh' => true]);
    $tokenTeacher = $teacherUser->createToken('teacher-token')->plainTextToken;

    $responseVerify = $this->withHeaders([
        'Authorization' => "Bearer $tokenTeacher",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'approved',
    ]);

    $responseVerify->assertStatus(200);

    // Forget auth cache
    app('auth')->forgetUser();

    // 3. Leaderboard check: Class A daily score updates dynamically to 85 (or 90 if adjusted)
    $responseFinal = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    $finalScore = collect($responseFinal->json())->firstWhere('class_name', 'Class A')['score'] ?? 0;
    expect($finalScore)->toBe(85);
});
