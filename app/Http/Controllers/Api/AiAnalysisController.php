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

        try {
            $photos = $request->file('photos');
            $imagePaths = [];

            foreach ($photos as $photo) {
                $imagePaths[] = $photo->getRealPath();
            }

            $result = $this->geminiService->analyzeClassroomCleanlinessDetail($imagePaths);

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to analyze classroom images.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
