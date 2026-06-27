<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClassScore extends Model
{
    use HasFactory;

    protected $table = 'daily_class_scores';

    protected $fillable = [
        'school_class_id',
        'piket_submission_id',
        'date',
        'score',
        'kategori',
        'aspek_penilaian',
        'temuan_objek',
        'saran_perbaikan',
    ];

    protected $casts = [
        'date' => 'date',
        'score' => 'integer',
        'aspek_penilaian' => 'array',
        'temuan_objek' => 'array',
        'saran_perbaikan' => 'array',
    ];

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function piketSubmission(): BelongsTo
    {
        return $this->belongsTo(PiketSubmission::class, 'piket_submission_id');
    }
}
