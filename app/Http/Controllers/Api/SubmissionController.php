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

        $now = Carbon::now('Asia/Jakarta');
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

        // Preliminary validation check for blurry or non-classroom photos (skipped in unit tests unless requested)
        if (!app()->runningUnitTests() || $request->hasHeader('X-Validate-Images')) {
            try {
                $imagePaths = [];
                foreach ($request->file('photos') as $photo) {
                    $imagePaths[] = $photo->getRealPath();
                }
                $validation = $this->geminiService->validateImages($imagePaths);
                if (!$validation['valid']) {
                    return response()->json([
                        'message' => 'Validation failed: ' . $validation['reason'],
                        'errors' => ['photos' => [$validation['reason']]]
                    ], 422);
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini preliminary validation failed, bypassing: ' . $e->getMessage());
            }
        }

        // Call Gemini AI
        $aiScore = 0;
        $aiFindings = [];
        $status = 'pending';
        $detailedResult = null;

        try {
            $detailedResult = $this->geminiService->analyzeClassroomCleanlinessDetail($request->file('photos'));
            $aiScore = max(0, min(100, (int) $detailedResult['skor_total']));
            $aiFindings = $detailedResult['temuan_objek'];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Gemini AI detailed scoring failed, falling back: ' . $e->getMessage());
            $status = 'pending_ai';
        }

        // Parse attendance parameter
        $attendanceIds = $request->input('attendance', []);
        if (is_string($attendanceIds)) {
            $attendanceIds = json_decode($attendanceIds, true) ?? [];
        }

        // Fetch all students scheduled for duty today in this class
        $todayDayOfWeek = $now->format('l'); // e.g. Monday
        $scheduledStudentIds = \App\Models\PiketTeam::where('school_class_id', $student->school_class_id)
            ->where('day_of_week', $todayDayOfWeek)
            ->pluck('student_id')
            ->toArray();

        $attendanceData = [];
        if (!empty($scheduledStudentIds)) {
            $scheduledStudents = \App\Models\Student::whereIn('id', $scheduledStudentIds)->get();
            foreach ($scheduledStudents as $s) {
                $present = in_array($s->id, $attendanceIds) || in_array((string)$s->id, $attendanceIds);
                $attendanceData[] = [
                    'student_id' => $s->id,
                    'name' => $s->name,
                    'nis' => $s->nis,
                    'present' => $present
                ];
            }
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
            'attendance' => $attendanceData,
        ]);

        if ($detailedResult) {
            // Save detailed scores directly to daily_class_scores using whereDate to avoid SQLite formatting conflicts
            $dailyScore = \App\Models\DailyClassScore::where('school_class_id', $student->school_class_id)
                ->whereDate('date', $dateStr)
                ->first();

            $updateData = [
                'piket_submission_id' => $submission->id,
                'kategori' => $detailedResult['kategori'],
                'aspek_penilaian' => $detailedResult['aspek_penilaian'],
                'temuan_objek' => $detailedResult['temuan_objek'],
                'saran_perbaikan' => $detailedResult['saran_perbaikan'],
            ];

            if ($dailyScore) {
                $dailyScore->update($updateData);
            } else {
                \App\Models\DailyClassScore::create(array_merge([
                    'school_class_id' => $student->school_class_id,
                    'date' => $dateStr,
                ], $updateData));
            }
        }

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

        $query = PiketSubmission::with(['student', 'schoolClass', 'verifier', 'dailyClassScore']);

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
        $submission = PiketSubmission::with(['student', 'schoolClass', 'verifier', 'dailyClassScore'])->findOrFail($id);
        return response()->json($submission);
    }
}
