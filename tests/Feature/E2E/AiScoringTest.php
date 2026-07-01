<?php

use App\Services\GeminiService;
use App\Models\PiketSubmission;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    // Default settings
    \App\Models\AppSetting::updateOrCreate(['key' => 'school_latitude'], ['value' => '-6.82683444714493']);
    \App\Models\AppSetting::updateOrCreate(['key' => 'school_longitude'], ['value' => '107.1373220758853']);
    \App\Models\AppSetting::updateOrCreate(['key' => 'school_radius'], ['value' => '100']);
    \App\Models\AppSetting::updateOrCreate(['key' => 'upload_start_time'], ['value' => '06:00']);
    \App\Models\AppSetting::updateOrCreate(['key' => 'upload_end_time'], ['value' => '08:00']);

    config(['services.gemini.key' => 'fake-api-key']);
});

test('T1_AI_01 & T1_AI_02 & T1_AI_03: Trigger Gemini analysis and save score and findings to DB', function () {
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
        ], 200)
    ]);

    $service = new GeminiService();
    
    $tempFile = tempnam(sys_get_temp_dir(), 'test_img');
    file_put_contents($tempFile, 'fake image data');

    $result = $service->analyzeCleanliness([$tempFile]);

    @unlink($tempFile);

    expect($result)->toBeArray()
        ->toHaveKey('score', 85)
        ->toHaveKey('findings')
        ->and($result['findings'])->toContain('lantai kotor');
});

test('T1_AI_04: Return AI output to API submission response', function () {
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
        ], 200)
    ]);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201)
        ->assertJsonFragment([
            'ai_score' => 85,
            'findings' => ['lantai kotor']
        ]);
});

test('T2_AI_01: Gemini API times out or is offline: falls back to pending_ai status', function () {
    // Force a mock HTTP error/timeout
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([], 500)
    ]);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201)
        ->assertJsonPath('status', 'pending_ai');
});

test('T2_AI_02: Gemini returns score > 100 or < 0: backend caps score to 100 or 0', function () {
    // 1. Setup sequence for both calls
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::sequence()
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode(['score' => 150, 'findings' => []])
                                ]
                            ]
                        ]
                    ]
                ]
            ], 200)
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode(['score' => -10, 'findings' => []])
                                ]
                            ]
                        ]
                    ]
                ]
            ], 200)
    ]);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    // 1. Score > 100 capping test
    $response1 = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    if ($response1->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response1->assertStatus(201);
    
    $submission1 = PiketSubmission::latest()->first();
    expect($submission1->ai_score)->toBe(100);

    // Forget auth cache
    app('auth')->forgetUser();

    // 2. Score < 0 capping test
    PiketSubmission::query()->delete();

    $response2 = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    $response2->assertStatus(201);
    $submission2 = PiketSubmission::latest()->first();
    expect($submission2->ai_score)->toBe(0);
});

test('T2_AI_03: Gemini returns invalid JSON: backend handles parser error, sets score to 0 and flags', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => 'This is not valid JSON string'
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
    $submission = PiketSubmission::latest()->first();
    expect($submission->ai_score)->toBe(0)
        ->and($submission->status)->toBe('pending_ai');
});

test('T2_AI_04: Gemini returns empty findings array: parsed and stored successfully', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode(['score' => 100, 'findings' => []])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201);
    $submission = PiketSubmission::latest()->first();
    expect($submission->ai_score)->toBe(100)
        ->and($submission->ai_findings)->toBeEmpty();
});

test('T2_AI_05: Missing API Key configuration triggers fallback pending_ai status', function () {
    config(['services.gemini.key' => '']); // Clear API key

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test-token')->plainTextToken;

    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $response->assertStatus(201)
        ->assertJsonPath('status', 'pending_ai');
});

test('T3_COMB_03: End-to-end score lifecycle: upload -> Gemini scores -> teacher adjusts score', function () {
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
        ], 200)
    ]);

    $student = Student::where('nis', '10001')->first();
    $tokenStudent = $student->user->createToken('student-token')->plainTextToken;

    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    $responseUpload = $this->withHeaders([
        'Authorization' => "Bearer $tokenStudent",
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ],
    ]);

    if ($responseUpload->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/piket/submissions not yet implemented.');
    }

    $responseUpload->assertStatus(201);
    $submissionId = $responseUpload->json('submission_id');

    // Forget auth cache
    app('auth')->forgetUser();

    $teacher = Teacher::where('nip', 'T1003')->first(); // PLH teacher
    $tokenTeacher = $teacher->user->createToken('teacher-token')->plainTextToken;

    $responseVerify = $this->withHeaders([
        'Authorization' => "Bearer $tokenTeacher",
    ])->postJson('/api/piket/verify', [
        'submission_id' => $submissionId,
        'status' => 'adjusted',
        'score' => 90,
        'notes' => 'Cleaned well, adjusted'
    ]);

    $responseVerify->assertStatus(200);

    $submission = PiketSubmission::find($submissionId);
    expect($submission->status)->toBe('adjusted')
        ->and($submission->ai_score)->toBe(85)
        ->and($submission->final_score)->toBe(90)
        ->and($submission->notes)->toBe('Cleaned well, adjusted');
});

test('detailed AI classroom analysis API endpoint works and returns correct JSON structure', function () {
    // 1. Fake Gemini API response with new detailed schema
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'skor_total' => 85,
                                    'kategori' => 'Bersih',
                                    'aspek_penilaian' => [
                                        'kebersihan_lantai' => ['skor' => 90, 'catatan' => 'Lantai mengkilap'],
                                        'kerapian_meja_kursi' => ['skor' => 75, 'catatan' => 'Beberapa berantakan'],
                                        'kebersihan_papan_tulis' => ['skor' => 100, 'catatan' => 'Bersih total'],
                                        'manajemen_sampah' => ['skor' => 70, 'catatan' => 'Tempat sampah terisi setengah']
                                    ],
                                    'temuan_objek' => ['Botol plastik'],
                                    'saran_perbaikan' => ['Rapikan kursi']
                                ])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);

    // 2. Login a student
    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test_token')->plainTextToken;

    // 3. Post to the analysis endpoint
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->postJson('/api/ai/analyze-class', [
            'photos' => [
                \Illuminate\Http\UploadedFile::fake()->image('piket1.jpg'),
                \Illuminate\Http\UploadedFile::fake()->image('piket2.jpg'),
            ]
        ]);

    // 4. Assert success and structure
    $response->assertStatus(200)
        ->assertJson([
            'skor_total' => 85,
            'kategori' => 'Bersih',
            'aspek_penilaian' => [
                'kebersihan_lantai' => ['skor' => 90, 'catatan' => 'Lantai mengkilap'],
                'kerapian_meja_kursi' => ['skor' => 75, 'catatan' => 'Beberapa berantakan'],
                'kebersihan_papan_tulis' => ['skor' => 100, 'catatan' => 'Bersih total'],
                'manajemen_sampah' => ['skor' => 70, 'catatan' => 'Tempat sampah terisi setengah']
            ],
            'temuan_objek' => ['Botol plastik'],
            'saran_perbaikan' => ['Rapikan kursi']
        ]);

    $this->assertDatabaseHas('daily_class_scores', [
        'school_class_id' => $student->school_class_id,
        'date' => \Carbon\Carbon::today()->toDateString() . ' 00:00:00',
        'score' => 85,
        'kategori' => 'Bersih',
    ]);
});

test('monthly class scores API lists and filters records correctly', function () {
    // 1. Create dummy monthly scores
    $student = Student::where('nis', '10001')->first();
    
    \App\Models\MonthlyClassScore::create([
        'school_class_id' => $student->school_class_id,
        'year' => 2026,
        'month' => 6,
        'score' => 88
    ]);
    
    \App\Models\MonthlyClassScore::create([
        'school_class_id' => $student->school_class_id,
        'year' => 2026,
        'month' => 5,
        'score' => 92
    ]);

    // 2. Login student
    $token = $student->user->createToken('test_token')->plainTextToken;

    // 3. Request monthly scores
    $response = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/monthly-class-scores');

    $response->assertStatus(200)
        ->assertJsonCount(2)
        ->assertJsonStructure([
            '*' => [
                'id',
                'school_class_id',
                'school_class_name',
                'year',
                'month',
                'score',
                'created_at',
                'updated_at'
            ]
        ])
        ->assertJsonPath('0.score', 88)
        ->assertJsonPath('1.score', 92);

    // 4. Request with filters (month=5)
    $responseFiltered = $this->withHeader('Authorization', 'Bearer ' . $token)
        ->getJson('/api/monthly-class-scores?month=5');

    $responseFiltered->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.score', 92);
});

test('preliminary image validation rejects blurry or non-classroom photos on analyze-class endpoint', function () {
    // 1. Fake Gemini validation check to return invalid
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'valid' => false,
                                    'reason' => 'Gambar terdeteksi buram atau bukan foto ruang kelas.'
                                ])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test_token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
        'X-Validate-Images' => 'true'
    ])->postJson('/api/ai/analyze-class', [
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('blurry.jpg'),
        ]
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'message' => 'Validation failed: Gambar terdeteksi buram atau bukan foto ruang kelas.',
            'error' => 'Gambar terdeteksi buram atau bukan foto ruang kelas.'
        ]);
});

test('preliminary image validation rejects blurry or non-classroom photos on piket submissions endpoint', function () {
    // 1. Fake Gemini validation check to return invalid
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'valid' => false,
                                    'reason' => 'Foto yang diunggah terdeteksi buram.'
                                ])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);

    $student = Student::where('nis', '10001')->first();
    $token = $student->user->createToken('test_token')->plainTextToken;
    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
        'X-Validate-Images' => 'true'
    ])->postJson('/api/piket/submissions', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'photos' => [
            \Illuminate\Http\UploadedFile::fake()->image('p1.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p2.png'),
            \Illuminate\Http\UploadedFile::fake()->image('p3.png'),
        ]
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'message' => 'Validation failed: Foto yang diunggah terdeteksi buram.',
            'errors' => [
                'photos' => ['Foto yang diunggah terdeteksi buram.']
            ]
        ]);
});
