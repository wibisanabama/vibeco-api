<?php

use App\Models\User;
use App\Models\Admin;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest is redirected to admin login when accessing dashboard', function () {
    $response = $this->get('/admin/dashboard');
    $response->assertRedirect('/admin/login');
});

test('admin login page renders successfully', function () {
    $response = $this->get('/admin/login');
    $response->assertStatus(200)
        ->assertSee('VibEco')
        ->assertSee('Masuk ke Dashboard');
});

test('admin can login with correct credentials', function () {
    $response = $this->post('/admin/login', [
        'email' => 'admin@smkn1cianjur.sch.id',
        'password' => 'password'
    ]);

    $response->assertRedirect('/admin/dashboard');
    $this->assertAuthenticated();
});

test('admin login fails with incorrect credentials', function () {
    $response = $this->post('/admin/login', [
        'email' => 'admin@smkn1cianjur.sch.id',
        'password' => 'wrong-password'
    ]);

    $response->assertStatus(302); // Redirect back with validation error
    $this->assertGuest();
});

test('non-admin user is rejected by admin middleware', function () {
    $student = Student::where('nis', '10001')->first();
    $user = $student->user;

    // Login as student via web session
    $response = $this->actingAs($user)
        ->get('/admin/dashboard');

    // Middleware should redirect to login with errors since user is not admin
    $response->assertRedirect('/admin/login');
});

test('admin dashboard renders stats for authenticated admin', function () {
    $adminUser = User::where('userable_type', Admin::class)->first();

    $response = $this->actingAs($adminUser)
        ->get('/admin/dashboard');

    $response->assertStatus(200)
        ->assertSee('Total Kelas')
        ->assertSee('Total Guru')
        ->assertSee('Total Siswa');
});
