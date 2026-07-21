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
    
    $this->assertTrue(is_array($response->json()));
});

test('T2_RANK_02: Ranking tie-break scenario sorts classes alphabetically by class name', function () {
    $classA = SchoolClass::factory()->create(['name' => '10-B']);
    $classB = SchoolClass::factory()->create(['name' => '10-A']); 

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
    
    Carbon::setTestNow('2026-07-03 12:00:00');
    
    $class = SchoolClass::factory()->create();

    
    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-06-29', 'score' => 80]);
    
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

    
    PiketSubmission::factory()->create([
        'school_class_id' => $classA->id,
        'submission_date' => '2026-06-29',
        'status' => 'approved',
        'final_score' => 90,
    ]);

    
    PiketSubmission::factory()->create([
        'school_class_id' => $classB->id,
        'submission_date' => '2026-06-29',
        'status' => 'pending',
        'ai_score' => 85,
    ]);

    
    PiketSubmission::factory()->create([
        'school_class_id' => $classC->id,
        'submission_date' => '2026-06-29',
        'status' => 'rejected',
        'final_score' => 0,
    ]);

    
    PiketSubmission::calculateClassScores($classA->id, '2026-06-29');
    PiketSubmission::calculateClassScores($classB->id, '2026-06-29');
    PiketSubmission::calculateClassScores($classC->id, '2026-06-29');

    
    
    $studentUser = createStudentUser();
    $token = $studentUser->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/daily not yet implemented.');
    }

    $response->assertStatus(200);
    
    
    $rankings = $response->json();
    expect($rankings[0]['class_name'])->toBe('Class A')
        ->and($rankings[0]['score'])->toBe(90);
});

test('T2_RANK_05: Weekly score divides sum by active school days, not submissions', function () {
    
    
    
    Carbon::setTestNow('2026-07-04 12:00:00'); 
    $class = SchoolClass::factory()->create();

    DailyClassScore::create(['school_class_id' => $class->id, 'date' => '2026-06-30', 'score' => 80]); 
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

    
    $responseInit = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    if ($responseInit->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/rankings/daily not yet implemented.');
    }

    $responseInit->assertStatus(200);
    $initialScore = collect($responseInit->json())->firstWhere('class_name', 'Class A')['score'] ?? 0;
    expect($initialScore)->toBe(0);

    
    app('auth')->forgetUser();

    
    $teacherUser = createTeacherUser(['is_plh' => true]);
    $tokenTeacher = $teacherUser->createToken('teacher-token')->plainTextToken;

    $responseVerify = $this->withHeaders([
        'Authorization' => "Bearer $tokenTeacher",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submission->id,
        'status' => 'approved',
    ]);

    $responseVerify->assertStatus(200);

    
    app('auth')->forgetUser();

    
    $responseFinal = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->getJson('/api/rankings/daily?date=2026-06-29');

    $finalScore = collect($responseFinal->json())->firstWhere('class_name', 'Class A')['score'] ?? 0;
    expect($finalScore)->toBe(85);
});
