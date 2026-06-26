<?php

namespace Database\Factories;

use App\Models\PiketTeam;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class PiketTeamFactory extends Factory
{
    protected $model = PiketTeam::class;

    public function definition(): array
    {
        return [
            'school_class_id' => SchoolClass::factory(),
            'day_of_week' => fake()->randomElement(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']),
            'student_id' => Student::factory(),
        ];
    }
}
