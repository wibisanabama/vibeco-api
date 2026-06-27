<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MonthlyClassScore;
use App\Models\Student;
use Illuminate\Http\Request;

class MonthlyClassScoreController extends Controller
{
    /**
     * Get monthly class scores history.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $schoolClassId = $request->input('school_class_id');

        // If user is a student, enforce their own class
        if ($user->userable instanceof Student) {
            $schoolClassId = $user->userable->school_class_id;
        }

        $query = MonthlyClassScore::with('schoolClass');

        if ($schoolClassId) {
            $query->where('school_class_id', $schoolClassId);
        }

        if ($request->has('year')) {
            $query->where('year', (int) $request->input('year'));
        }

        if ($request->has('month')) {
            $query->where('month', (int) $request->input('month'));
        }

        $scores = $query->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        $formatted = $scores->map(function ($score) {
            return [
                'id' => $score->id,
                'school_class_id' => $score->school_class_id,
                'school_class_name' => $score->schoolClass->name ?? null,
                'year' => $score->year,
                'month' => $score->month,
                'score' => $score->score,
                'created_at' => $score->created_at,
                'updated_at' => $score->updated_at,
            ];
        });

        return response()->json($formatted);
    }
}
