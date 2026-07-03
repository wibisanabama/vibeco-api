<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PiketSubmission;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VerificationController extends Controller
{
    /**
     * Display the PLH teacher verification queue (pending submissions).
     */
    public function queue(Request $request)
    {
        $teacher = $request->user()->userable;

        if (!$teacher || !($teacher instanceof Teacher) || !$teacher->is_plh) {
            return response()->json([
                'message' => 'Unauthorized. Only PLH teachers can access the verification queue.'
            ], 403);
        }

        $submissions = PiketSubmission::with(['student', 'schoolClass'])
            ->where('status', 'pending')
            ->orderBy('submission_date', 'asc')
            ->get();

        return response()->json($submissions);
    }

    /**
     * Verify a submission (approve, reject, or adjust).
     */
    public function verify(Request $request)
    {
        $request->validate([
            'submission_id' => 'required',
            'status' => 'required|in:approved,rejected,adjusted',
            'score' => 'required_if:status,adjusted|integer|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        $teacher = $request->user()->userable;

        if (!$teacher || !($teacher instanceof Teacher) || !$teacher->is_plh) {
            return response()->json([
                'message' => 'Unauthorized. Only PLH teachers can verify submissions.'
            ], 403);
        }

        $submission = PiketSubmission::findOrFail($request->submission_id);

        if ($submission->status !== 'pending') {
            return response()->json([
                'message' => 'This submission has already been verified.'
            ], 400);
        }

        $status = $request->status;
        $finalScore = null;

        if ($status === 'approved') {
            $finalScore = $submission->ai_score;
        } elseif ($status === 'adjusted') {
            $finalScore = (int) $request->score;
        } elseif ($status === 'rejected') {
            $finalScore = 0;
        }

        $submission->update([
            'status' => $status,
            'verified_by' => $teacher->id,
            'verified_at' => Carbon::now(),
            'final_score' => $finalScore,
            'notes' => $request->notes,
        ]);

        // Recalculate scores for that class and date
        PiketSubmission::calculateClassScores($submission->school_class_id, $submission->submission_date->toDateString());

        return response()->json([
            'message' => 'Submission verified successfully.',
            'submission' => $submission->load(['student', 'schoolClass', 'verifier'])
        ]);
    }

    /**
     * Display homeroom teacher's class performance monitor.
     */
    public function monitor(Request $request)
    {
        $teacher = $request->user()->userable;

        if (!$teacher || !($teacher instanceof Teacher)) {
            return response()->json([
                'message' => 'Unauthorized. Only teachers can access the monitor.'
            ], 403);
        }

        $class = $teacher->homeroomClass;
        if (!$class) {
            return response()->json([
                'message' => 'Teacher does not have a homeroom class.'
            ], 404);
        }

        $submissions = PiketSubmission::with(['student'])
            ->where('school_class_id', $class->id)
            ->orderBy('submission_date', 'desc')
            ->get();

        $total = $submissions->count();
        $avg = $submissions->whereIn('status', ['approved', 'adjusted'])->avg('final_score') ?? 0;

        $students = $class->students()->get()->map(function ($student) {
            return [
                'id' => $student->id,
                'name' => $student->name,
                'nis' => $student->nis,
            ];
        });

        return response()->json([
            'class_id' => $class->id,
            'class_name' => $class->name,
            'performance_summary' => [
                'total_submissions' => $total,
                'average_score' => (int) round($avg),
            ],
            'submissions' => $submissions,
            'students' => $students,
        ]);
    }
}
