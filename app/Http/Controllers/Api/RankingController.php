<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\DailyClassScore;
use App\Models\MonthlyClassScore;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Carbon\Carbon;

class RankingController extends Controller
{
    /**
     * Get class rankings by daily, weekly, or monthly intervals.
     */
    public function index(Request $request)
    {
        $interval = $request->input('interval', 'daily');
        $dateStr = $request->input('date', today()->toDateString());
        $date = Carbon::parse($dateStr);

        $classes = SchoolClass::all();
        $rankings = collect();

        if ($interval === 'daily') {
            $rankings = $classes->map(function ($class) use ($dateStr) {
                $scoreRecord = DailyClassScore::where('school_class_id', $class->id)
                    ->whereDate('date', $dateStr)
                    ->first();
                return [
                    'class_id' => $class->id,
                    'class_name' => $class->name,
                    'score' => $scoreRecord ? (int) $scoreRecord->score : 0,
                ];
            });
        } elseif ($interval === 'weekly') {
            $startOfWeek = $date->copy()->startOfWeek()->toDateString();
            $endOfWeek = $date->copy()->endOfWeek()->toDateString();

            $rankings = $classes->map(function ($class) use ($startOfWeek, $endOfWeek) {
                $avgScore = DailyClassScore::where('school_class_id', $class->id)
                    ->whereBetween('date', [$startOfWeek . ' 00:00:00', $endOfWeek . ' 23:59:59'])
                    ->avg('score') ?? 0;
                return [
                    'class_id' => $class->id,
                    'class_name' => $class->name,
                    'score' => (int) round($avgScore),
                ];
            });
        } elseif ($interval === 'monthly') {
            $year = (int) ($request->input('year') ?? $date->year);
            $month = (int) ($request->input('month') ?? $date->month);

            $rankings = $classes->map(function ($class) use ($year, $month) {
                $scoreRecord = MonthlyClassScore::where('school_class_id', $class->id)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->first();
                return [
                    'class_id' => $class->id,
                    'class_name' => $class->name,
                    'score' => $scoreRecord ? (int) $scoreRecord->score : 0,
                ];
            });
        } else {
            return response()->json(['message' => 'Invalid interval. Choose daily, weekly, or monthly.'], 400);
        }

        $sortedRankings = $rankings->sortBy('class_name')->sortByDesc('score')->values()->all();

        return response()->json($sortedRankings);
    }

    /**
     * Get the cleanest day of the week in a classroom scope.
     */
    public function cleanestDay(Request $request)
    {
        $user = $request->user();
        $schoolClassId = $request->input('school_class_id');

        // Fallbacks based on user role if school_class_id is not provided
        if (!$schoolClassId && $user) {
            $userable = $user->userable;
            if ($userable instanceof Student) {
                $schoolClassId = $userable->school_class_id;
            } elseif ($userable instanceof Teacher) {
                $homeroom = $userable->homeroomClass;
                if ($homeroom) {
                    $schoolClassId = $homeroom->id;
                }
            }
        }

        if (!$schoolClassId) {
            return response()->json(['message' => 'School class ID is required.'], 400);
        }

        $schoolClass = SchoolClass::find($schoolClassId);
        if (!$schoolClass) {
            return response()->json(['message' => 'Class not found.'], 404);
        }

        // Get all daily class scores for the specified class
        $dailyScores = DailyClassScore::where('school_class_id', $schoolClassId)->get();

        $dayTranslations = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        // Standard order of days
        $dayOrder = [
            'Monday' => 1,
            'Tuesday' => 2,
            'Wednesday' => 3,
            'Thursday' => 4,
            'Friday' => 5,
            'Saturday' => 6,
            'Sunday' => 7,
        ];

        // Group scores by English day name
        $grouped = $dailyScores->groupBy(function ($score) {
            return Carbon::parse($score->date)->format('l');
        });

        $breakdown = collect();

        foreach ($dayTranslations as $englishDay => $indonesianDay) {
            $scoresForDay = $grouped->get($englishDay, collect());
            $piketCount = $scoresForDay->count();
            
            $averageScore = $piketCount > 0 ? (float) $scoresForDay->avg('score') : 0.0;
            $maxScore = $piketCount > 0 ? (int) $scoresForDay->max('score') : 0;

            // Round the average score to 2 decimal places
            $averageScore = round($averageScore, 2);

            $breakdown->push([
                'day_of_week' => $englishDay,
                'day_name_id' => $indonesianDay,
                'average_score' => $averageScore,
                'max_score' => $maxScore,
                'piket_count' => $piketCount,
                'order' => $dayOrder[$englishDay],
            ]);
        }

        // Sort breakdown by average score desc, then by max score desc, then by day order asc
        $sortedBreakdown = $breakdown->sort(function ($a, $b) {
            if ($a['average_score'] !== $b['average_score']) {
                return $b['average_score'] <=> $a['average_score'];
            }
            if ($a['max_score'] !== $b['max_score']) {
                return $b['max_score'] <=> $a['max_score'];
            }
            return $a['order'] <=> $b['order'];
        })->values();

        // The cleanest day is the first element of sorted breakdown if there's any piket scores recorded
        $cleanestDay = null;
        $hasScores = $dailyScores->count() > 0;
        
        if ($hasScores) {
            $topDay = $sortedBreakdown->first();
            $cleanestDay = [
                'day_of_week' => $topDay['day_of_week'],
                'day_name_id' => $topDay['day_name_id'],
                'average_score' => $topDay['average_score'],
                'max_score' => $topDay['max_score'],
            ];
        }

        // Remove order field from final breakdown response to keep it clean
        $finalBreakdown = $sortedBreakdown->map(function ($day) {
            unset($day['order']);
            return $day;
        });

        return response()->json([
            'school_class_id' => $schoolClass->id,
            'school_class_name' => $schoolClass->name,
            'cleanest_day' => $cleanestDay,
            'breakdown' => $finalBreakdown,
        ]);
    }
}
