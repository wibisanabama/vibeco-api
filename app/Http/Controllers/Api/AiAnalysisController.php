<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Exception;

class AiAnalysisController extends Controller
{
    protected GeminiService $geminiService;

    public function __construct(GeminiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    /**
     * Analyze class images for cleanliness and neatness using Gemini.
     */
    public function analyze(Request $request)
    {
        $request->validate([
            'photos' => 'required|array|min:1|max:5',
            'photos.*' => 'required|image|mimes:jpeg,png,jpg|max:10240', // max 10MB per photo
        ]);

        $student = $request->user()->userable;
        if (!$student || !($student instanceof \App\Models\Student)) {
            return response()->json([
                'message' => 'Unauthorized. Only students can perform classroom AI analysis.'
            ], 403);
        }

        try {
            $photos = $request->file('photos');
            $imagePaths = [];

            foreach ($photos as $photo) {
                $imagePaths[] = $photo->getRealPath();
            }

            // Preliminary Blur & Classroom validation check using cheap AI (skipped in unit tests unless requested)
            if (!app()->runningUnitTests() || $request->hasHeader('X-Validate-Images')) {
                $validation = $this->geminiService->validateImages($imagePaths);
                if (!$validation['valid']) {
                    return response()->json([
                        'message' => 'Validation failed: ' . $validation['reason'],
                        'error' => $validation['reason']
                    ], 422);
                }
            }

            $result = $this->geminiService->analyzeClassroomCleanlinessDetail($imagePaths);

            // Save to daily_class_scores table
            \App\Models\DailyClassScore::updateOrCreate(
                [
                    'school_class_id' => $student->school_class_id,
                    'date' => \Carbon\Carbon::today()->toDateString(),
                ],
                [
                    'score' => $result['skor_total'],
                    'kategori' => $result['kategori'],
                    'aspek_penilaian' => $result['aspek_penilaian'],
                    'temuan_objek' => $result['temuan_objek'],
                    'saran_perbaikan' => $result['saran_perbaikan'],
                ]
            );

            // Recalculate monthly class score
            $today = \Carbon\Carbon::today();
            $year = $today->year;
            $month = $today->month;
            $averageScore = \App\Models\DailyClassScore::where('school_class_id', $student->school_class_id)
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->avg('score') ?? 0;

            \App\Models\MonthlyClassScore::updateOrCreate(
                ['school_class_id' => $student->school_class_id, 'year' => $year, 'month' => $month],
                ['score' => (int) round($averageScore)]
            );

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to analyze classroom images.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
