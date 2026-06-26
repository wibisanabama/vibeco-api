<?php

namespace Database\Factories;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        return [
            'nip' => fake()->unique()->numerify('19##########'),
            'name' => fake()->name(),
            'is_plh' => false,
        ];
    }
}
