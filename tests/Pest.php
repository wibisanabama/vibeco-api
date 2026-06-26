<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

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

