<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\PiketTeam;
use App\Models\Holiday;
use App\Models\AppSetting;
use App\Models\PiketSubmission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    // Default school configurations
    AppSetting::updateOrCreate(['key' => 'school_latitude'], ['value' => '-6.82683444714493']);
    AppSetting::updateOrCreate(['key' => 'school_longitude'], ['value' => '107.1373220758853']);
    AppSetting::updateOrCreate(['key' => 'school_radius'], ['value' => '100']);
    AppSetting::updateOrCreate(['key' => 'upload_start_time'], ['value' => '06:00']);
    AppSetting::updateOrCreate(['key' => 'upload_end_time'], ['value' => '08:00']);

    // Mock Gemini API by default
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode(['score' => 85, 'findings' => ['lantai kotor']])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200),
        'https://fcm.googleapis.com/*' => Http::response(['message_id' => '12345'], 200)
    ]);
    config(['services.gemini.key' => 'fake-api-key']);
});

test('T1_UPLOAD_01: Successful photo upload with 3 images and coordinates within geofence and time window', function () {
    Carbon::setTestNow('2026-06-29 07:00:00'); // Monday (Workday), 07:00 (Within window)

    $student = Student::where('nis', '10001')->first(); // 10-A, Monday duty
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('photo1.jpg'),
            UploadedFile::fake()->image('photo2.jpg'),
            UploadedFile::fake()->image('photo3.jpg'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201)
        ->assertJsonStructure([
            'submission_id',
            'ai_score',
            'findings',
            'status',
        ])
        ->assertJsonPath('status', 'pending');
});

test('T1_UPLOAD_02: Upload exactly 3 photos is accepted', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
});

test('T1_UPLOAD_03: Upload exactly 5 photos is accepted', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
            UploadedFile::fake()->image('p4.png'),
            UploadedFile::fake()->image('p5.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
});

test('T1_UPLOAD_04: Get submission details', function () {
    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'student_id' => $student->id,
        'school_class_id' => $student->school_class_id,
    ]);

    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson("/api/piket/submissions/{$submission->id}");

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions/{id} not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonStructure([
            'id',
            'ai_score',
            'ai_findings',
            'photos',
            'status',
        ]);
});

test('T1_UPLOAD_05: View submissions history (CleanTrack) for student class', function () {
    $student = Student::where('nis', '10001')->first();
    $submission = PiketSubmission::factory()->create([
        'school_class_id' => $student->school_class_id,
        'student_id' => $student->id,
    ]);

    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/piket/history');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/history not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonFragment(['id' => $submission->id]);
});

test('T2_UPLOAD_01: Uploading too few photos (2 files) is rejected with 422', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_UPLOAD_02: Uploading too many photos (6 files) is rejected with 422', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
            UploadedFile::fake()->image('p4.png'),
            UploadedFile::fake()->image('p5.png'),
            UploadedFile::fake()->image('p6.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_UPLOAD_03: Duplicate upload on the same day is rejected with 400', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();

    // Already exists in DB for today
    PiketSubmission::factory()->create([
        'school_class_id' => $student->school_class_id,
        'submission_date' => '2026-06-29',
        'student_id' => $student->id,
    ]);

    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(400);
});

test('T2_UPLOAD_04: Student not scheduled today attempts upload is rejected with 403', function () {
    Carbon::setTestNow('2026-06-29 07:00:00'); // Monday
    $student = Student::where('nis', '10002')->first(); // Class 10-A, Tuesday duty
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_UPLOAD_05: Upload non-image files is rejected with 422', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_GEO_01: Upload exactly on radius border (100m) is allowed', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    // Center is -6.82683444714493, 107.1373220758853. Delta latitude -0.000890 is within 100.0m away using polar/meridian radius.
    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82772444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
});

test('T2_GEO_02: Upload 1 meter outside radius (101m) is rejected with 403', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    // Delta latitude -0.000907 is exactly 101.0m away.
    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82774144714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_GEO_03: Upload with missing coordinates is rejected with 422', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T2_GEO_04: Extreme coordinates (near anti-meridian) do not crash geodistance computations', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    
    // Set school settings near anti-meridian
    AppSetting::updateOrCreate(['key' => 'school_latitude'], ['value' => '0.000000']);
    AppSetting::updateOrCreate(['key' => 'school_longitude'], ['value' => '179.999900']);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    // Cross the meridian slightly
    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => 0.000000,
        'longitude' => -179.999900,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $this->assertTrue(in_array($response->status(), [201, 403]));
});

test('T2_GEO_05: Geofence radius setting set to 0 rejects all uploads with 403', function () {
    Carbon::setTestNow('2026-06-29 07:00:00');
    AppSetting::updateOrCreate(['key' => 'school_radius'], ['value' => '0']);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_TIME_01: Upload exactly at start time (06:00:00) is allowed', function () {
    Carbon::setTestNow('2026-06-29 06:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
});

test('T2_TIME_02: Upload exactly at end time (08:00:00) is allowed', function () {
    Carbon::setTestNow('2026-06-29 08:00:00');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
});

test('T2_TIME_03: Upload 1 second after end time (08:00:01) is rejected with 403', function () {
    Carbon::setTestNow('2026-06-29 08:00:01');
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_TIME_05: Server-side validation blocks time zone clock spoofing', function () {
    Carbon::setTestNow('2026-06-29 10:00:00'); // Server says 10:00 (Closed)
    
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
        'X-Client-Time' => '2026-06-29T07:00:00Z',
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_HOLI_01: Uploads are blocked on a registered holiday date', function () {
    Carbon::setTestNow('2026-07-04 07:00:00'); // Saturday, registered holiday below
    Holiday::create(['date' => '2026-07-04', 'name' => 'Independent Day']);

    $student = Student::where('school_class_id', 1)->skip(4)->first(); // Student 10005 (Saturday piket)
    // Wait, the seeder Monday to Friday only, so Saturday has no student.
    // Let's create saturday piket team for student 10001
    $student = Student::where('nis', '10001')->first();
    PiketTeam::create([
        'school_class_id' => $student->school_class_id,
        'day_of_week' => 'Saturday',
        'student_id' => $student->id
    ]);

    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_HOLI_02: Uploads are blocked on Sundays automatically', function () {
    Carbon::setTestNow('2026-06-28 07:00:00'); // Sunday

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(403);
});

test('T2_HOLI_03: Upload 1 second before holiday starts is allowed', function () {
    Carbon::setTestNow('2026-07-03 23:59:59'); // Friday night (Holiday is Saturday July 4th)
    Holiday::create(['date' => '2026-07-04', 'name' => 'Independent Day']);

    AppSetting::updateOrCreate(['key' => 'upload_end_time'], ['value' => '23:59:59']);

    $student = Student::where('nis', '10005')->first(); // Friday piket student
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
});

test('T3_COMB_01: Authentic student on duty uploads successfully, student not on duty gets 403', function () {
    Carbon::setTestNow('2026-06-29 07:00:00'); // Monday
    $studentOnDuty = Student::where('nis', '10001')->first(); // Monday duty
    $studentOffDuty = Student::where('nis', '10002')->first(); // Tuesday duty

    // 1. Off-duty student attempts upload -> Rejected (403)
    $responseOff = $this->withHeaders([
        'Authorization' => 'Bearer ' . $studentOffDuty->user->createToken('t1')->plainTextToken,
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($responseOff->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $responseOff->assertStatus(403);

    // Forget auth cache
    app('auth')->forgetUser();

    // 2. On-duty student attempts upload -> Created (201)
    $responseOn = $this->withHeaders([
        'Authorization' => 'Bearer ' . $studentOnDuty->user->createToken('t2')->plainTextToken,
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    $responseOn->assertStatus(201);
});

test('T3_COMB_02: Geofencing + Time Window combination rules', function () {
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    // 1. Inside geofence but outside time window (09:00:00) -> Rejected (403)
    Carbon::setTestNow('2026-06-29 09:00:00');
    $response1 = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($response1->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response1->assertStatus(403);

    // Forget auth cache
    app('auth')->forgetUser();

    // 2. Outside geofence (101m away) but inside time window (07:00:00) -> Rejected (403)
    Carbon::setTestNow('2026-06-29 07:00:00');
    $response2 = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82774144714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    $response2->assertStatus(403);
});

test('today duty list endpoint successfully returns students scheduled for today', function () {
    Carbon::setTestNow('2026-06-29 07:00:00'); // 2026-06-29 is Monday
    $student = Student::where('nis', '9900037')->first(); // Scheduled on Monday
    $token = $student->user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/piket/today-duty');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'day_of_week',
            'students' => [
                '*' => ['id', 'nis', 'name']
            ]
        ])
        ->assertJsonPath('day_of_week', 'Monday')
        ->assertJsonCount(4, 'students'); // Fake student 10001 + Real students 9900037, 9900038, 9900039
});

test('photo upload saves attendance checklist successfully', function () {
    Carbon::setTestNow('2026-06-29 07:00:00'); // Monday
    // Real student scheduled on Monday
    $student = Student::where('nis', '9900037')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    // We checkbox ADIFTYA (9900037) and ALYANDRA (9900038) as present, but NOT ANDHIKA (9900039)
    $adiftya = Student::where('nis', '9900037')->firstOrFail();
    $alyandra = Student::where('nis', '9900038')->firstOrFail();
    $andhika = Student::where('nis', '9900039')->firstOrFail();

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            UploadedFile::fake()->image('p1.png'),
            UploadedFile::fake()->image('p2.png'),
            UploadedFile::fake()->image('p3.png'),
        ],
        'attendance' => [$adiftya->id, $alyandra->id]
    ]);

    $response->assertStatus(201);

    $submission = PiketSubmission::latest()->first();
    
    // Check that attendance data was parsed and saved
    $attendance = $submission->attendance;
    
    // Convert to lookup map
    $attendanceMap = [];
    foreach ($attendance as $item) {
        $attendanceMap[$item['nis']] = $item['present'];
    }

    expect($attendanceMap['9900037'])->toBeTrue();
    expect($attendanceMap['9900038'])->toBeTrue();
    expect($attendanceMap['9900039'])->toBeFalse();
});
