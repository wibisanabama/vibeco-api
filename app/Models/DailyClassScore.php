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
        'date',
        'score',
    ];

    protected $casts = [
        'date' => 'date',
        'score' => 'integer',
    ];

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }
}
