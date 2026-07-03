<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Admin;
use App\Models\Teacher;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\PiketTeam;
use App\Models\AppSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Delete all existing data to ensure a clean state
        \App\Models\PiketSubmission::query()->delete();
        PiketTeam::query()->delete();
        \Illuminate\Support\Facades\DB::table('daily_class_scores')->delete();
        \Illuminate\Support\Facades\DB::table('monthly_class_scores')->delete();
        User::query()->delete();
        Student::query()->delete();
        Admin::query()->delete();
        Teacher::query()->delete();
        SchoolClass::query()->delete();

        // 1. Admin: admin@zieclean.sch.id (password: password)
        $admin = Admin::create([
            'name' => 'Admin ZieClean',
            'email' => 'admin@zieclean.sch.id',
        ]);

        User::create([
            'userable_type' => Admin::class,
            'userable_id' => $admin->id,
            'login_identifier' => 'admin@zieclean.sch.id',
            'password' => Hash::make('password'),
        ]);

        // 2. Teachers: 1 regular, 1 homeroom (assigned to class 10-A), 1 PLH.
        $teacher1 = Teacher::create([
            'nip' => 'T1001',
            'name' => 'Regular Teacher',
            'is_plh' => false,
        ]);

        $teacher2 = Teacher::create([
            'nip' => 'T1002',
            'name' => 'Homeroom Teacher',
            'is_plh' => false,
        ]);

        $teacher3 = Teacher::create([
            'nip' => 'T1003',
            'name' => 'PLH Teacher',
            'is_plh' => true,
        ]);

        foreach ([$teacher1, $teacher2, $teacher3] as $t) {
            User::create([
                'userable_type' => Teacher::class,
                'userable_id' => $t->id,
                'login_identifier' => $t->nip,
                'password' => Hash::make('password'),
            ]);
        }

        // 3. Classes: 10-A (homeroom: Teacher 2), 11-A (no homeroom), 12-A (no homeroom).
        $class10A = SchoolClass::create([
            'name' => '10-A',
            'homeroom_teacher_id' => $teacher2->id,
        ]);

        $class11A = SchoolClass::create([
            'name' => '11-A',
            'homeroom_teacher_id' => null,
        ]);

        $class12A = SchoolClass::create([
            'name' => '12-A',
            'homeroom_teacher_id' => null,
        ]);

        // 5. Seed fake students for tests: 5 per class (NIS: 10001-10005, 11001-11005, 12001-12005)
        $students10A = [];
        for ($i = 1; $i <= 5; $i++) {
            $nis = '1000' . $i;
            $student = Student::create([
                'nis' => $nis,
                'name' => 'Dummy Student ' . $nis,
                'school_class_id' => $class10A->id,
            ]);
            $students10A[] = $student;

            User::create([
                'userable_type' => Student::class,
                'userable_id' => $student->id,
                'login_identifier' => $nis,
                'password' => Hash::make('password'),
            ]);
        }

        $students11A = [];
        for ($i = 1; $i <= 5; $i++) {
            $nis = '1100' . $i;
            $student = Student::create([
                'nis' => $nis,
                'name' => 'Dummy Student ' . $nis,
                'school_class_id' => $class11A->id,
            ]);
            $students11A[] = $student;

            User::create([
                'userable_type' => Student::class,
                'userable_id' => $student->id,
                'login_identifier' => $nis,
                'password' => Hash::make('password'),
            ]);
        }

        $students12A = [];
        for ($i = 1; $i <= 5; $i++) {
            $nis = '1200' . $i;
            $student = Student::create([
                'nis' => $nis,
                'name' => 'Dummy Student ' . $nis,
                'school_class_id' => $class12A->id,
            ]);
            $students12A[] = $student;

            User::create([
                'userable_type' => Student::class,
                'userable_id' => $student->id,
                'login_identifier' => $nis,
                'password' => Hash::make('password'),
            ]);
        }

        // 6. Seed FAKE Piket Teams (Monday to Friday, 1 student per day)
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        foreach ($days as $index => $day) {
            PiketTeam::create([
                'school_class_id' => $class10A->id,
                'day_of_week' => $day,
                'student_id' => $students10A[$index]->id,
            ]);
        }

        foreach ($days as $index => $day) {
            PiketTeam::create([
                'school_class_id' => $class11A->id,
                'day_of_week' => $day,
                'student_id' => $students11A[$index]->id,
            ]);
        }

        foreach ($days as $index => $day) {
            PiketTeam::create([
                'school_class_id' => $class12A->id,
                'day_of_week' => $day,
                'student_id' => $students12A[$index]->id,
            ]);
        }

        // 7. Seed 16 Dummy students in Class 10-A with dummy names (3 students per day Mon-Fri, 1 on Sunday)
        $dummyStudents = [
            ['nis' => '9900037', 'name' => 'Siswa Dummy 1'],
            ['nis' => '9900038', 'name' => 'Siswa Dummy 2'],
            ['nis' => '9900039', 'name' => 'Siswa Dummy 3'],
            ['nis' => '9900040', 'name' => 'Siswa Dummy 4'],
            ['nis' => '9900041', 'name' => 'Siswa Dummy 5'],
            ['nis' => '9900042', 'name' => 'Siswa Dummy 6'],
            ['nis' => '9900043', 'name' => 'Siswa Dummy 7'],
            ['nis' => '9900044', 'name' => 'Siswa Dummy 8'],
            ['nis' => '9900045', 'name' => 'Siswa Dummy 9'],
            ['nis' => '9900046', 'name' => 'Siswa Dummy 10'],
            ['nis' => '9900047', 'name' => 'Siswa Dummy 11'],
            ['nis' => '9900048', 'name' => 'Siswa Dummy 12'],
            ['nis' => '9900049', 'name' => 'Siswa Dummy 13'],
            ['nis' => '9900050', 'name' => 'Siswa Dummy 14'],
            ['nis' => '9900051', 'name' => 'Siswa Dummy 15'],
            ['nis' => '9900065', 'name' => 'Siswa Dummy 16'],
        ];

        $dummyStudentModels = [];
        foreach ($dummyStudents as $data) {
            $student = Student::create([
                'nis' => $data['nis'],
                'name' => $data['name'],
                'school_class_id' => $class10A->id,
            ]);
            $dummyStudentModels[] = $student;

            User::create([
                'userable_type' => Student::class,
                'userable_id' => $student->id,
                'login_identifier' => $data['nis'],
                'password' => Hash::make('password'),
            ]);
        }

        // 8. Seed Dummy Piket Teams (3 students per day, Mon-Fri)
        foreach ($days as $dayIndex => $dayName) {
            for ($i = 0; $i < 3; $i++) {
                $studentIndex = ($dayIndex * 3) + $i;
                if (isset($dummyStudentModels[$studentIndex])) {
                    PiketTeam::create([
                        'school_class_id' => $class10A->id,
                        'day_of_week' => $dayName,
                        'student_id' => $dummyStudentModels[$studentIndex]->id,
                    ]);
                }
            }
        }

        // Assign Siswa Dummy 16 to Sunday
        if (isset($dummyStudentModels[15])) {
            PiketTeam::create([
                'school_class_id' => $class10A->id,
                'day_of_week' => 'Sunday',
                'student_id' => $dummyStudentModels[15]->id,
            ]);
        }

        // 8.1 Seed 15 Dummy students in Class 11-A (NIS: 9911001-9911015)
        $dummyStudents11A = [];
        for ($i = 1; $i <= 15; $i++) {
            $nis = sprintf('9911%03d', $i); // '9911001' to '9911015'
            $student = Student::create([
                'nis' => $nis,
                'name' => 'Siswa Dummy 11-' . $i,
                'school_class_id' => $class11A->id,
            ]);
            $dummyStudents11A[] = $student;

            User::create([
                'userable_type' => Student::class,
                'userable_id' => $student->id,
                'login_identifier' => $nis,
                'password' => Hash::make('password'),
            ]);
        }

        // 8.2 Seed Dummy Piket Teams for Class 11-A (3 students per day, Mon-Fri)
        foreach ($days as $dayIndex => $dayName) {
            for ($i = 0; $i < 3; $i++) {
                $studentIndex = ($dayIndex * 3) + $i;
                if (isset($dummyStudents11A[$studentIndex])) {
                    PiketTeam::create([
                        'school_class_id' => $class11A->id,
                        'day_of_week' => $dayName,
                        'student_id' => $dummyStudents11A[$studentIndex]->id,
                    ]);
                }
            }
        }

        // 8.3 Seed 15 Dummy students in Class 12-A (NIS: 9912001-9912015)
        $dummyStudents12A = [];
        for ($i = 1; $i <= 15; $i++) {
            $nis = sprintf('9912%03d', $i); // '9912001' to '9912015'
            $student = Student::create([
                'nis' => $nis,
                'name' => 'Siswa Dummy 12-' . $i,
                'school_class_id' => $class12A->id,
            ]);
            $dummyStudents12A[] = $student;

            User::create([
                'userable_type' => Student::class,
                'userable_id' => $student->id,
                'login_identifier' => $nis,
                'password' => Hash::make('password'),
            ]);
        }

        // 8.4 Seed Dummy Piket Teams for Class 12-A (3 students per day, Mon-Fri)
        foreach ($days as $dayIndex => $dayName) {
            for ($i = 0; $i < 3; $i++) {
                $studentIndex = ($dayIndex * 3) + $i;
                if (isset($dummyStudents12A[$studentIndex])) {
                    PiketTeam::create([
                        'school_class_id' => $class12A->id,
                        'day_of_week' => $dayName,
                        'student_id' => $dummyStudents12A[$studentIndex]->id,
                    ]);
                }
            }
        }

        // 9. App settings: upload window 06:00-08:00, school coordinates -6.82683444714493, 107.1373220758853, radius 100m.
        AppSetting::query()->delete();
        AppSetting::create(['key' => 'upload_start_time', 'value' => '06:00']);
        AppSetting::create(['key' => 'upload_end_time', 'value' => '08:00']);
        AppSetting::create(['key' => 'school_latitude', 'value' => '-6.82683444714493']);
        AppSetting::create(['key' => 'school_longitude', 'value' => '107.1373220758853']);
        AppSetting::create(['key' => 'school_radius', 'value' => '100']);
    }
}

