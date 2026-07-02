<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\PiketTeam;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /**
     * Display all piket teams grouped by class.
     */
    public function index(Request $request)
    {
        $query = SchoolClass::with('piketTeams.student');

        if ($request->has('school_class_id')) {
            $query->where('id', $request->school_class_id);
        }

        $classes = $query->get();

        $schedule = $classes->map(function ($class) {
            return [
                'class_id' => $class->id,
                'class_name' => $class->name,
                'teams' => $class->piketTeams->map(function ($team) {
                    return [
                        'id' => $team->id,
                        'day_of_week' => $team->day_of_week,
                        'student_id' => $team->student_id,
                        'student_name' => $team->student->name ?? null,
                        'student_nis' => $team->student->nis ?? null,
                    ];
                })
            ];
        });

        return response()->json($schedule);
    }

    /**
     * Display logged-in student's class piket teams.
     */
    public function myTeam(Request $request)
    {
        $user = $request->user();
        $student = $user->userable;

        if (!$student || !($student instanceof Student)) {
            return response()->json([
                'message' => 'Only students have a piket team.'
            ], 403);
        }

        $class = SchoolClass::with('piketTeams.student')->find($student->school_class_id);

        if (!$class) {
            return response()->json([
                'message' => 'Student class not found.'
            ], 404);
        }

        return response()->json([
            'class_id' => $class->id,
            'class_name' => $class->name,
            'teams' => $class->piketTeams->map(function ($team) {
                return [
                    'id' => $team->id,
                    'day_of_week' => $team->day_of_week,
                    'student_id' => $team->student_id,
                    'student_name' => $team->student->name ?? null,
                    'student_nis' => $team->student->nis ?? null,
                ];
            })
        ]);
    }

    /**
     * Create a new piket team.
     */
    public function storeTeam(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'day_of_week' => 'required|string',
        ]);

        $teacher = $request->user()->userable;
        if (!$teacher || !($teacher instanceof \App\Models\Teacher)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $class = SchoolClass::findOrFail($request->school_class_id);

        if ($class->homeroom_teacher_id !== $teacher->id) {
            return response()->json(['message' => 'Forbidden. You are not the homeroom teacher of this class.'], 403);
        }

        $team = \App\Models\PiketTeam::create([
            'school_class_id' => $request->school_class_id,
            'day_of_week' => $request->day_of_week,
            'student_id' => null,
        ]);

        return response()->json([
            'team_id' => $team->id,
            'school_class_id' => $team->school_class_id,
            'day_of_week' => $team->day_of_week,
        ], 201);
    }

    /**
     * Assign students to a piket team.
     */
    public function assignStudents(Request $request, $id)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'integer',
        ]);

        $team = \App\Models\PiketTeam::findOrFail($id);

        $teacher = $request->user()->userable;
        if (!$teacher || !($teacher instanceof \App\Models\Teacher)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($team->schoolClass->homeroom_teacher_id !== $teacher->id) {
            return response()->json(['message' => 'Forbidden. You are not the homeroom teacher of this class.'], 403);
        }

        foreach ($request->student_ids as $studentId) {
            $student = Student::find($studentId);
            if (!$student) {
                return response()->json(['message' => 'Student not found.'], 422);
            }
            if ($student->school_class_id !== $team->school_class_id) {
                return response()->json(['message' => 'Student does not belong to this class.'], 422);
            }
        }

        $studentIds = $request->student_ids;
        if (count($studentIds) > 0) {
            $team->update(['student_id' => $studentIds[0]]);
            for ($i = 1; $i < count($studentIds); $i++) {
                \App\Models\PiketTeam::create([
                    'school_class_id' => $team->school_class_id,
                    'day_of_week' => $team->day_of_week,
                    'student_id' => $studentIds[$i],
                ]);
            }
        }

        return response()->json(['message' => 'Students assigned successfully.']);
    }

    /**
     * Schedule a piket team or student to a day of the week.
     */
    public function storeSchedule(Request $request)
    {
        $request->validate([
            'school_class_id' => 'nullable|exists:school_classes,id',
            'team_id' => 'nullable|exists:piket_teams,id',
            'student_id' => 'nullable|exists:students,id',
            'day_of_week' => 'required|string',
        ]);

        if (strtolower($request->day_of_week) === 'sunday') {
            return response()->json(['message' => 'Cannot schedule piket team on Sunday.'], 422);
        }

        $teacher = $request->user()->userable;
        if (!$teacher || !($teacher instanceof \App\Models\Teacher)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        // Resolve class
        $classId = null;
        if ($request->has('school_class_id')) {
            $classId = $request->school_class_id;
        } elseif ($request->has('team_id')) {
            $team = \App\Models\PiketTeam::find($request->team_id);
            if ($team) {
                $classId = $team->school_class_id;
            }
        } elseif ($request->has('student_id')) {
            $student = Student::find($request->student_id);
            if ($student) {
                $classId = $student->school_class_id;
            }
        }

        if (!$classId) {
            return response()->json(['message' => 'Class not resolved.'], 422);
        }

        $class = SchoolClass::findOrFail($classId);

        if ($class->homeroom_teacher_id !== $teacher->id) {
            return response()->json(['message' => 'Forbidden. You are not the homeroom teacher of this class.'], 403);
        }

        if ($request->has('student_id')) {
            $student = Student::find($request->student_id);
            if ($student && $student->school_class_id !== $classId) {
                return response()->json(['message' => 'Student does not belong to this class.'], 422);
            }

            $existsOnOtherDay = \App\Models\PiketTeam::where('student_id', $request->student_id)
                ->where('day_of_week', '!=', $request->day_of_week)
                ->exists();
            if ($existsOnOtherDay) {
                return response()->json(['message' => 'Student is already scheduled on another day.'], 422);
            }
        }

        if ($request->has('team_id')) {
            $team = \App\Models\PiketTeam::findOrFail($request->team_id);
            $team->update(['day_of_week' => $request->day_of_week]);
        } elseif ($request->has('student_id')) {
            $team = \App\Models\PiketTeam::updateOrCreate(
                ['student_id' => $request->student_id, 'school_class_id' => $classId],
                ['day_of_week' => $request->day_of_week]
            );
        } else {
            $team = \App\Models\PiketTeam::create([
                'school_class_id' => $classId,
                'day_of_week' => $request->day_of_week,
                'student_id' => null,
            ]);
        }

        return response()->json([
            'message' => 'Schedule updated successfully.',
            'team_id' => $team->id,
        ], 200);
    }

    /**
     * Update piket schedule day.
     */
    public function updateSchedule(Request $request, $id)
    {
        $request->validate([
            'day_of_week' => 'required|string',
        ]);

        if (strtolower($request->day_of_week) === 'sunday') {
            return response()->json(['message' => 'Cannot schedule piket team on Sunday.'], 422);
        }

        $team = \App\Models\PiketTeam::findOrFail($id);

        $teacher = $request->user()->userable;
        if (!$teacher || !($teacher instanceof \App\Models\Teacher)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($team->schoolClass->homeroom_teacher_id !== $teacher->id) {
            return response()->json(['message' => 'Forbidden. You are not the homeroom teacher of this class.'], 403);
        }

        $team->update(['day_of_week' => $request->day_of_week]);

        return response()->json(['message' => 'Schedule updated successfully.']);
    }

    /**
     * Get the list of students scheduled for piket duty today.
     */
    public function todayDuty(Request $request)
    {
        $user = $request->user();
        $student = $user->userable;

        if (!$student || !($student instanceof Student)) {
            return response()->json([
                'message' => 'Only students can access today\'s duty list.'
            ], 403);
        }

        $todayDayOfWeek = Carbon::now()->format('l'); // e.g. Monday
        
        $teams = PiketTeam::with('student')
            ->where('school_class_id', $student->school_class_id)
            ->where('day_of_week', $todayDayOfWeek)
            ->get();

        return response()->json([
            'day_of_week' => $todayDayOfWeek,
            'students' => $teams->map(function ($team) {
                return [
                    'id' => $team->student_id,
                    'nis' => $team->student->nis ?? null,
                    'name' => $team->student->name ?? null,
                ];
            })
        ]);
    }

    /**
     * Display a single piket schedule item.
     */
    public function showSchedule(Request $request, $id)
    {
        $team = \App\Models\PiketTeam::with('student', 'schoolClass')->findOrFail($id);

        return response()->json([
            'id' => $team->id,
            'school_class_id' => $team->school_class_id,
            'school_class_name' => $team->schoolClass->name ?? null,
            'day_of_week' => $team->day_of_week,
            'student_id' => $team->student_id,
            'student_name' => $team->student->name ?? null,
            'student_nis' => $team->student->nis ?? null,
        ]);
    }

    /**
     * Delete a piket schedule item.
     */
    public function destroySchedule(Request $request, $id)
    {
        $team = \App\Models\PiketTeam::findOrFail($id);

        $teacher = $request->user()->userable;
        if (!$teacher || !($teacher instanceof \App\Models\Teacher)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($team->schoolClass->homeroom_teacher_id !== $teacher->id) {
            return response()->json(['message' => 'Forbidden. You are not the homeroom teacher of this class.'], 403);
        }

        $team->delete();

        return response()->json(['message' => 'Schedule deleted successfully.']);
    }

    /**
     * Set the complete piket schedule for a specific day of the week (wali kelas / homeroom teacher).
     */
    public function setClassSchedule(Request $request)
    {
        $request->validate([
            'day_of_week' => 'required|string',
            'student_ids' => 'present|array|max:5',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        if (strtolower($request->day_of_week) === 'sunday') {
            return response()->json(['message' => 'Cannot schedule piket team on Sunday.'], 422);
        }

        $teacher = $request->user()->userable;
        if (!$teacher || !($teacher instanceof \App\Models\Teacher)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $class = $teacher->homeroomClass;
        if (!$class) {
            return response()->json(['message' => 'Forbidden. You are not a homeroom teacher of any class.'], 403);
        }

        // Validate that all students belong to this homeroom class
        foreach ($request->student_ids as $studentId) {
            $student = Student::find($studentId);
            if ($student->school_class_id !== $class->id) {
                return response()->json([
                    'message' => "Student ID {$studentId} does not belong to your class."
                ], 422);
            }
        }

        // Clear existing piket schedule for this day and class
        \App\Models\PiketTeam::where('school_class_id', $class->id)
            ->where('day_of_week', $request->day_of_week)
            ->delete();

        // Create new schedule records
        foreach ($request->student_ids as $studentId) {
            \App\Models\PiketTeam::create([
                'school_class_id' => $class->id,
                'day_of_week' => $request->day_of_week,
                'student_id' => $studentId,
            ]);
        }

        // Fetch updated list
        $updatedTeams = \App\Models\PiketTeam::with('student')
            ->where('school_class_id', $class->id)
            ->where('day_of_week', $request->day_of_week)
            ->get()
            ->map(function ($team) {
                return [
                    'id' => $team->id,
                    'student_id' => $team->student_id,
                    'student_name' => $team->student->name ?? null,
                    'student_nis' => $team->student->nis ?? null,
                ];
            });

        return response()->json([
            'message' => 'Schedule updated successfully.',
            'class_name' => $class->name,
            'day_of_week' => $request->day_of_week,
            'teams' => $updatedTeams
        ]);
    }
}
