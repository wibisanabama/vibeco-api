<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;


class UserFactory extends Factory
{
    
    protected static ?string $password;

    
    public function definition(): array
    {
        return [
            'login_identifier' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'userable_type' => null,
            'userable_id' => null,
        ];
    }
}
