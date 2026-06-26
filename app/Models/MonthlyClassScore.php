<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyClassScore extends Model
{
    use HasFactory;

    protected $table = 'monthly_class_scores';

    protected $fillable = [
        'school_class_id',
        'year',
        'month',
        'score',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'score' => 'integer',
    ];

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }
}
