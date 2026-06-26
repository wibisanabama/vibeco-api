<?php

namespace Database\Factories;

use App\Models\PiketSubmission;
use App\Models\Student;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

class PiketSubmissionFactory extends Factory
{
    protected $model = PiketSubmission::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'school_class_id' => SchoolClass::factory(),
            'submission_date' => now()->toDateString(),
            'photos' => ['photo1.jpg', 'photo2.jpg', 'photo3.jpg'],
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'ai_score' => 85,
            'ai_findings' => ['lantai kotor', 'papan tulis belum dihapus'],
            'status' => 'pending',
            'verified_by' => null,
            'verified_at' => null,
            'final_score' => null,
            'notes' => null,
        ];
    }
}
