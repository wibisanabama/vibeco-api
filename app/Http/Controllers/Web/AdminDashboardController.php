<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\Student;
use App\Models\User;
use App\Models\PiketSubmission;
use App\Models\AppSetting;
use App\Models\Holiday;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard overview panel.
     */
    public function index()
    {
        $stats = [
            'classes' => SchoolClass::count(),
            'teachers' => Teacher::count(),
            'students' => Student::count(),
            'submissions' => PiketSubmission::whereDate('submission_date', Carbon::today())->count(),
        ];

        $recentSubmissions = PiketSubmission::with(['student', 'schoolClass', 'verifier'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentSubmissions'));
    }

    /**
     * Manage classes page.
     */
    public function classes()
    {
        $classes = SchoolClass::with('homeroomTeacher')->orderBy('name', 'asc')->get();
        $teachers = Teacher::orderBy('name', 'asc')->get();

        return view('admin.classes', compact('classes', 'teachers'));
    }

    /**
     * Store or update a class.
     */
    public function storeClass(Request $request)
    {
        $request->validate([
            'id' => 'nullable|exists:school_classes,id',
            'name' => 'required|string|max:50',
            'homeroom_teacher_id' => 'nullable|exists:teachers,id|unique:school_classes,homeroom_teacher_id,' . $request->id,
        ], [
            'homeroom_teacher_id.unique' => 'Guru ini sudah ditugaskan sebagai wali kelas di kelas lain.',
        ]);

        SchoolClass::updateOrCreate(
            ['id' => $request->id],
            [
                'name' => $request->name,
                'homeroom_teacher_id' => $request->homeroom_teacher_id,
            ]
        );

        return redirect()->route('admin.classes')->with('success', 'Kelas berhasil disimpan.');
    }

    /**
     * Delete a class.
     */
    public function deleteClass($id)
    {
        SchoolClass::findOrFail($id)->delete();
        return redirect()->route('admin.classes')->with('success', 'Kelas berhasil dihapus.');
    }

    /**
     * Manage teachers page.
     */
    public function teachers()
    {
        $teachers = Teacher::with('homeroomClass')->orderBy('name', 'asc')->get();
        return view('admin.teachers', compact('teachers'));
    }

    /**
     * Store a teacher and create login account.
     */
    public function storeTeacher(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'nip' => 'required|string|unique:teachers,nip',
            'password' => 'required|string|min:6',
            'is_plh' => 'nullable|boolean',
        ]);

        $teacher = Teacher::create([
            'nip' => $request->nip,
            'name' => $request->name,
            'is_plh' => $request->boolean('is_plh'),
        ]);

        User::create([
            'userable_type' => Teacher::class,
            'userable_id' => $teacher->id,
            'login_identifier' => $request->nip,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('admin.teachers')->with('success', 'Guru dan akun login berhasil didaftarkan.');
    }

    /**
     * Toggle teacher PLH role.
     */
    public function togglePlh($id)
    {
        $teacher = Teacher::findOrFail($id);
        $teacher->update(['is_plh' => !$teacher->is_plh]);

        return redirect()->route('admin.teachers')->with('success', 'Status PLH Guru berhasil diubah.');
    }

    /**
     * Delete a teacher.
     */
    public function deleteTeacher($id)
    {
        $teacher = Teacher::findOrFail($id);
        // Delete corresponding polymorphic User first
        User::where('userable_type', Teacher::class)->where('userable_id', $teacher->id)->delete();
        $teacher->delete();

        return redirect()->route('admin.teachers')->with('success', 'Guru dan akun login berhasil dihapus.');
    }

    /**
     * Manage students page.
     */
    public function students(Request $request)
    {
        $query = Student::with('schoolClass');
        if ($request->has('school_class_id') && $request->school_class_id !== '') {
            $query->where('school_class_id', $request->school_class_id);
        }
        $students = $query->orderBy('name', 'asc')->get();
        $classes = SchoolClass::orderBy('name', 'asc')->get();

        return view('admin.students', compact('students', 'classes'));
    }

    /**
     * Store a student and create login account.
     */
    public function storeStudent(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'nis' => 'required|string|unique:students,nis',
            'school_class_id' => 'required|exists:school_classes,id',
            'password' => 'required|string|min:6',
        ]);

        $student = Student::create([
            'nis' => $request->nis,
            'name' => $request->name,
            'school_class_id' => $request->school_class_id,
        ]);

        User::create([
            'userable_type' => Student::class,
            'userable_id' => $student->id,
            'login_identifier' => $request->nis,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('admin.students')->with('success', 'Siswa dan akun login berhasil didaftarkan.');
    }

    /**
     * Delete a student.
     */
    public function deleteStudent($id)
    {
        $student = Student::findOrFail($id);
        User::where('userable_type', Student::class)->where('userable_id', $student->id)->delete();
        $student->delete();

        return redirect()->route('admin.students')->with('success', 'Siswa dan akun login berhasil dihapus.');
    }

    /**
     * Manage app settings & holidays.
     */
    public function settings()
    {
        $settings = [
            'upload_start_time' => AppSetting::where('key', 'upload_start_time')->value('value') ?? '06:00',
            'upload_end_time' => AppSetting::where('key', 'upload_end_time')->value('value') ?? '08:00',
            'school_latitude' => AppSetting::where('key', 'school_latitude')->value('value') ?? '-6.200000',
            'school_longitude' => AppSetting::where('key', 'school_longitude')->value('value') ?? '106.816666',
            'school_radius' => AppSetting::where('key', 'school_radius')->value('value') ?? '100',
        ];

        $holidays = Holiday::orderBy('date', 'asc')->get();

        return view('admin.settings', compact('settings', 'holidays'));
    }

    /**
     * Update app settings.
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'upload_start_time' => 'required|date_format:H:i',
            'upload_end_time' => 'required|date_format:H:i|after:upload_start_time',
            'school_latitude' => 'required|numeric|between:-90,90',
            'school_longitude' => 'required|numeric|between:-180,180',
            'school_radius' => 'required|integer|min:0',
        ]);

        foreach ($request->only(['upload_start_time', 'upload_end_time', 'school_latitude', 'school_longitude', 'school_radius']) as $key => $value) {
            AppSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return redirect()->route('admin.settings')->with('success', 'Konfigurasi parameter berhasil diperbarui.');
    }

    /**
     * Add a holiday.
     */
    public function storeHoliday(Request $request)
    {
        $request->validate([
            'date' => 'required|date|unique:holidays,date',
            'name' => 'required|string|max:100',
        ]);

        Holiday::create($request->only(['date', 'name']));

        return redirect()->route('admin.settings')->with('success', 'Hari libur berhasil ditambahkan.');
    }

    /**
     * Delete a holiday.
     */
    public function deleteHoliday($id)
    {
        Holiday::findOrFail($id)->delete();
        return redirect()->route('admin.settings')->with('success', 'Hari libur berhasil dihapus.');
    }
}
