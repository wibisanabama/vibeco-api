<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PiketSubmission extends Model
{
    use HasFactory;

    protected $table = 'piket_submissions';

    protected $fillable = [
        'student_id',
        'school_class_id',
        'submission_date',
        'photos',
        'latitude',
        'longitude',
        'ai_score',
        'ai_findings',
        'status',
        'verified_by',
        'verified_at',
        'final_score',
        'notes',
        'attendance',
    ];

    protected $appends = [
        'submitted_by',
    ];

    protected $casts = [
        'photos' => 'array',
        'ai_findings' => 'array',
        'verified_at' => 'datetime',
        'submission_date' => 'date:Y-m-d',
        'latitude' => 'float',
        'longitude' => 'float',
        'ai_score' => 'integer',
        'final_score' => 'integer',
        'attendance' => 'array',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'verified_by');
    }

    public function dailyClassScore(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DailyClassScore::class, 'piket_submission_id');
    }

    public function getSubmittedByAttribute()
    {
        return $this->student?->name;
    }

    protected static function booted()
    {
        static::saved(function ($submission) {
            $date = $submission->submission_date;
            $dateStr = ($date instanceof \Carbon\Carbon || $date instanceof \DateTimeInterface)
                ? $date->toDateString()
                : (string) $date;
            static::calculateClassScores($submission->school_class_id, $dateStr);
        });

        static::deleted(function ($submission) {
            $date = $submission->submission_date;
            $dateStr = ($date instanceof \Carbon\Carbon || $date instanceof \DateTimeInterface)
                ? $date->toDateString()
                : (string) $date;
            static::calculateClassScores($submission->school_class_id, $dateStr);
        });
    }

    /**
     * Centralized method to calculate class scores for a specific date.
     */
    public static function calculateClassScores(int $schoolClassId, string $date): void
    {
        $submission = self::where('school_class_id', $schoolClassId)
            ->whereDate('submission_date', $date)
            ->first();

        $scoreValue = 0;
        $submissionId = null;

        if ($submission) {
            if ($submission->status === 'approved' || $submission->status === 'adjusted') {
                $scoreValue = $submission->final_score ?? $submission->ai_score ?? 0;
            }
            $submissionId = $submission->id;
        }

        $dailyScore = DailyClassScore::where('school_class_id', $schoolClassId)
            ->whereDate('date', $date)
            ->first();

        if ($dailyScore) {
            $dailyScore->update([
                'score' => $scoreValue,
                'piket_submission_id' => $submissionId
            ]);
        } else {
            DailyClassScore::create([
                'school_class_id' => $schoolClassId,
                'date' => $date,
                'score' => $scoreValue,
                'piket_submission_id' => $submissionId
            ]);
        }

        $carbonDate = \Carbon\Carbon::parse($date);
        $year = $carbonDate->year;
        $month = $carbonDate->month;

        $sumScore = DailyClassScore::where('school_class_id', $schoolClassId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->sum('score') ?? 0;

        MonthlyClassScore::updateOrCreate(
            ['school_class_id' => $schoolClassId, 'year' => $year, 'month' => $month],
            ['score' => (int) $sumScore]
        );
    }
}
