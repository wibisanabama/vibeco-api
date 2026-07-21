<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\PiketSubmission;
use Illuminate\Http\Request;

class StudentProfileController extends Controller
{
    
    public function show(Request $request)
    {
        $user = $request->user();
        $student = $user->userable;

        if (!$student || !($student instanceof Student)) {
            return response()->json([
                'message' => 'Unauthorized. Only students can access the student profile endpoint.'
            ], 403);
        }

        
        $piketHistory = PiketSubmission::with(['student', 'verifier', 'dailyClassScore'])
            ->where('student_id', $student->id)
            ->orderBy('submission_date', 'desc')
            ->get();

        return response()->json([
            'nis' => $student->nis,
            'name' => $student->name,
            'school_class_id' => $student->school_class_id,
            'school_class_name' => $student->schoolClass->name ?? null,
            'piket_history' => $piketHistory
        ]);
    }
}
