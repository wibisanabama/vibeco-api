<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\DailyClassScore;
use App\Models\MonthlyClassScore;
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
}
