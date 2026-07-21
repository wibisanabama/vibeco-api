<?php



pest()->extend(Tests\TestCase::class)
 
    ->in('Feature');



expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});



function createStudentUser(array $studentAttributes = [], array $userAttributes = [])
{
    $student = \App\Models\Student::factory()->create($studentAttributes);
    return \App\Models\User::factory()->create(array_merge([
        'userable_type' => \App\Models\Student::class,
        'userable_id' => $student->id,
        'login_identifier' => $student->nis,
        'password' => \Illuminate\Support\Facades\Hash::make($userAttributes['password'] ?? 'password'),
    ], \Illuminate\Support\Arr::except($userAttributes, ['password'])));
}

function createTeacherUser(array $teacherAttributes = [], array $userAttributes = [])
{
    $teacher = \App\Models\Teacher::factory()->create($teacherAttributes);
    return \App\Models\User::factory()->create(array_merge([
        'userable_type' => \App\Models\Teacher::class,
        'userable_id' => $teacher->id,
        'login_identifier' => $teacher->nip,
        'password' => \Illuminate\Support\Facades\Hash::make($userAttributes['password'] ?? 'password'),
    ], \Illuminate\Support\Arr::except($userAttributes, ['password'])));
}

function createAdminUser(array $adminAttributes = [], array $userAttributes = [])
{
    $admin = \App\Models\Admin::factory()->create($adminAttributes);
    return \App\Models\User::factory()->create(array_merge([
        'userable_type' => \App\Models\Admin::class,
        'userable_id' => $admin->id,
        'login_identifier' => $admin->email,
        'password' => \Illuminate\Support\Facades\Hash::make($userAttributes['password'] ?? 'password'),
    ], \Illuminate\Support\Arr::except($userAttributes, ['password'])));
}

\Illuminate\Testing\TestResponse::macro('assertJsonSequence', function (array $expected) {
    $actual = $this->json();
    foreach ($expected as $index => $expectedItem) {
        \PHPUnit\Framework\Assert::assertArrayHasKey($index, $actual, "Index {$index} not found in JSON response");
        $actualItem = $actual[$index];
        foreach ($expectedItem as $key => $val) {
            \PHPUnit\Framework\Assert::assertArrayHasKey($key, $actualItem, "Key {$key} not found in JSON response at index {$index}");
            \PHPUnit\Framework\Assert::assertEquals($val, $actualItem[$key], "Value for key {$key} at index {$index} does not match");
        }
    }
    return $this;
});

