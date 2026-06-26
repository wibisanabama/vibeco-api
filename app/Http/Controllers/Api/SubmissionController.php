<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PiketSubmission;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\GeminiService;
use App\Services\SubmissionValidationService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SubmissionController extends Controller
{
    protected GeminiService $geminiService;
    protected SubmissionValidationService $validationService;

    public function __construct(GeminiService $geminiService, SubmissionValidationService $validationService)
    {
        $this->geminiService = $geminiService;
        $this->validationService = $validationService;
    }

    /**
     * Submit piket photos & check rules.
     */
    public function store(Request $request)
    {
        $request->validate([
            'photos' => 'required|array|min:3|max:5',
            'photos.*' => 'image|max:10240', // Max 10MB per image
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user = $request->user();
        $student = $user->userable;

        if (!$student || !($student instanceof Student)) {
            return response()->json(['message' => 'Only students can submit piket reports.'], 403);
        }

        $now = Carbon::now();
        $dateStr = $now->toDateString();

        // Check if class already submitted for today
        $existing = PiketSubmission::where('school_class_id', $student->school_class_id)
            ->whereDate('submission_date', $dateStr)
            ->exists();

        if ($existing) {
            return response()->json([
                'message' => 'Your class has already uploaded a piket report for today.'
            ], 400);
        }

        // Validate using service
        $validationResult = $this->validationService->validate($student, (float) $request->latitude, (float) $request->longitude, $now);
        if (!$validationResult['valid']) {
            return response()->json([
                'message' => $validationResult['message']
            ], 403);
        }

        // Upload photos
        $photoPaths = [];
        foreach ($request->file('photos') as $photo) {
            $path = $photo->store('piket_photos', 'public');
            $photoPaths[] = $path;
        }

        // Call Gemini AI
        $aiScore = null;
        $aiFindings = null;
        $status = 'pending';

        try {
            $aiResult = $this->geminiService->analyzeCleanliness($request->file('photos'));
            $aiScore = max(0, min(100, (int) $aiResult['score']));
            $aiFindings = $aiResult['findings'];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Gemini AI scoring failed, falling back: ' . $e->getMessage());
            $aiScore = 0;
            $aiFindings = [];
            $status = 'pending_ai';
        }

        // Save submission
        $submission = PiketSubmission::create([
            'student_id' => $student->id,
            'school_class_id' => $student->school_class_id,
            'submission_date' => $dateStr,
            'photos' => $photoPaths,
            'latitude' => (float) $request->latitude,
            'longitude' => (float) $request->longitude,
            'ai_score' => $aiScore,
            'ai_findings' => $aiFindings,
            'status' => $status,
        ]);


        return response()->json([
            'submission_id' => $submission->id,
            'ai_score' => $submission->ai_score,
            'findings' => $submission->ai_findings,
            'status' => $submission->status
        ], 201);
    }

    /**
     * Get submission log history.
     */
    public function history(Request $request)
    {
        $user = $request->user();
        $userable = $user->userable;

        $query = PiketSubmission::with(['student', 'schoolClass', 'verifier']);

        if ($userable instanceof Student) {
            // Students can only see their own class's history
            $query->where('school_class_id', $userable->school_class_id);
        } elseif ($userable instanceof Teacher) {
            // Teachers can filter
            if ($request->has('school_class_id')) {
                $query->where('school_class_id', $request->school_class_id);
            }
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            if ($request->has('date')) {
                $query->whereDate('submission_date', $request->date);
            }
        }

        $submissions = $query->orderBy('submission_date', 'desc')->get();

        return response()->json($submissions);
    }

    /**
     * Get details of a specific submission.
     */
    public function show($id)
    {
        $submission = PiketSubmission::with(['student', 'schoolClass', 'verifier'])->findOrFail($id);
        return response()->json($submission);
    }
}
