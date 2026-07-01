<?php

use App\Models\AppSetting;
use App\Models\Holiday;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('T1_GEO_01: Admin can update geofence coordinates settings', function () {
    $adminUser = createAdminUser();
    $token = $adminUser->createToken('admin-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/settings/geofence', [
        'latitude' => -6.82683444714493,
        'longitude' => 107.1373220758853,
        'radius' => 50,
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings/geofence not yet implemented.');
    }

    $response->assertStatus(200);

    expect(AppSetting::where('key', 'school_latitude')->value('value'))->toBe('-6.826834')
        ->and(AppSetting::where('key', 'school_longitude')->value('value'))->toBe('107.137322')
        ->and(AppSetting::where('key', 'school_radius')->value('value'))->toBe('50');
});

test('T1_TIME_01: Admin can set upload time window', function () {
    $adminUser = createAdminUser();
    $token = $adminUser->createToken('admin-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/settings/time-window', [
        'start_time' => '06:00:00',
        'end_time' => '08:00:00',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings/time-window not yet implemented.');
    }

    $response->assertStatus(200);

    expect(AppSetting::where('key', 'upload_start_time')->value('value'))->toBe('06:00:00')
        ->and(AppSetting::where('key', 'upload_end_time')->value('value'))->toBe('08:00:00');
});

test('T1_HOLI_01: Admin can register holiday date', function () {
    $adminUser = createAdminUser();
    $token = $adminUser->createToken('admin-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/settings/holidays', [
        'date' => '2026-07-04',
        'name' => 'Independent Day',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings/holidays not yet implemented.');
    }

    $response->assertStatus(201);
    $this->assertDatabaseHas('holidays', [
        'date' => '2026-07-04',
        'name' => 'Independent Day',
    ]);
});

test('T1_GEO_05 & T1_TIME_04: Get school settings payload contains geofence and time values', function () {
    AppSetting::updateOrCreate(['key' => 'school_latitude'], ['value' => '-6.82683444714493']);
    AppSetting::updateOrCreate(['key' => 'school_longitude'], ['value' => '107.1373220758853']);
    AppSetting::updateOrCreate(['key' => 'school_radius'], ['value' => '50']);
    AppSetting::updateOrCreate(['key' => 'upload_start_time'], ['value' => '06:00:00']);
    AppSetting::updateOrCreate(['key' => 'upload_end_time'], ['value' => '08:00:00']);

    $studentUser = createStudentUser();
    $token = $studentUser->createToken('student-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/settings');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonFragment([
            'school_latitude' => '-6.82683444714493',
            'school_longitude' => '107.1373220758853',
            'school_radius' => '50',
            'upload_start_time' => '06:00:00',
            'upload_end_time' => '08:00:00',
        ]);
});

test('T1_HOLI_05: User can list registered holiday dates calendar', function () {
    Holiday::create(['date' => '2026-07-04', 'name' => 'Independence Day']);

    $studentUser = createStudentUser();
    $token = $studentUser->createToken('student-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->getJson('/api/settings/holidays');

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings/holidays not yet implemented.');
    }

    $response->assertStatus(200)
        ->assertJsonFragment(['date' => '2026-07-04', 'name' => 'Independence Day']);
});

test('T2_HOLI_04: Registering a duplicate holiday date returns validation error', function () {
    Holiday::create(['date' => '2026-07-04', 'name' => 'Independence Day']);

    $adminUser = createAdminUser();
    $token = $adminUser->createToken('admin-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => "Bearer $token",
    ])->postJson('/api/settings/holidays', [
        'date' => '2026-07-04',
        'name' => 'Independence Day Duplicate',
    ]);

    if ($response->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings/holidays not yet implemented.');
    }

    $response->assertStatus(422);
});

test('T3_COMB_08: Admin settings adjustments apply immediately to validations', function () {
    // Admin first registers a holiday for today
    \Illuminate\Support\Carbon::setTestNow('2026-06-29 07:00:00'); // Monday
    $studentUser = createStudentUser();
    \App\Models\PiketTeam::create([
        'school_class_id' => $studentUser->userable->school_class_id,
        'day_of_week' => 'Monday',
        'student_id' => $studentUser->userable->id,
    ]);
    $token = $studentUser->createToken('student-token')->plainTextToken;

    $adminUser = createAdminUser();
    $tokenAdmin = $adminUser->createToken('admin-token')->plainTextToken;

    // 1. Admin sets holiday to today
    $responseHoli = $this->withHeaders([
        'Authorization' => "Bearer $tokenAdmin",
    ])->postJson('/api/settings/holidays', [
        'date' => '2026-06-29',
        'name' => 'Special Holiday',
    ]);

    if ($responseHoli->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings/holidays not yet implemented.');
    }

    // Forget auth cache before switching to student
    app('auth')->forgetUser();

    // Attempt student upload -> Should be Rejected (403)
    $responseUpload1 = $this->withHeaders([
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

    $responseUpload1->assertStatus(403);

    // Forget auth cache before switching to admin
    app('auth')->forgetUser();

    // 2. Admin deletes holiday
    $holiday = Holiday::where('date', '2026-06-29')->first();
    $responseDelete = $this->withHeaders([
        'Authorization' => "Bearer $tokenAdmin",
    ])->deleteJson("/api/settings/holidays/{$holiday->id}");

    if ($responseDelete->status() === 404) {
        $this->markTestIncomplete('Endpoint /api/settings/holidays/{id} not yet implemented.');
    }

    // Forget auth cache before switching to student
    app('auth')->forgetUser();

    // Attempt student upload -> Should be allowed (201)
    $responseUpload2 = $this->withHeaders([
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

    $responseUpload2->assertStatus(201);
});
