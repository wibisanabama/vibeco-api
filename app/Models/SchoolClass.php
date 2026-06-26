<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    use HasFactory;

    protected $table = 'school_classes';

    protected $fillable = [
        'name',
        'homeroom_teacher_id',
    ];

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'school_class_id');
    }

    public function piketTeams(): HasMany
    {
        return $this->hasMany(PiketTeam::class, 'school_class_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(PiketSubmission::class, 'school_class_id');
    }

    public function dailyScores(): HasMany
    {
        return $this->hasMany(DailyClassScore::class, 'school_class_id');
    }

    public function monthlyScores(): HasMany
    {
        return $this->hasMany(MonthlyClassScore::class, 'school_class_id');
    }
}
