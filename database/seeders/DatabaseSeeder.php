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

        // 4. 15 Students: 5 per class (NIS: 10001-10005, 11001-11005, 12001-12005, password: password).
        $students10A = [];
        for ($i = 1; $i <= 5; $i++) {
            $nis = '1000' . $i;
            $student = Student::create([
                'nis' => $nis,
                'name' => 'Student ' . $nis,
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
                'name' => 'Student ' . $nis,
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
                'name' => 'Student ' . $nis,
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

        // 5. Piket Teams: Monday to Friday teams per class, each assigning exactly 1 student of that class.
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        // Class 10-A
        foreach ($days as $index => $day) {
            PiketTeam::create([
                'school_class_id' => $class10A->id,
                'day_of_week' => $day,
                'student_id' => $students10A[$index]->id,
            ]);
        }

        // Class 11-A
        foreach ($days as $index => $day) {
            PiketTeam::create([
                'school_class_id' => $class11A->id,
                'day_of_week' => $day,
                'student_id' => $students11A[$index]->id,
            ]);
        }

        // Class 12-A
        foreach ($days as $index => $day) {
            PiketTeam::create([
                'school_class_id' => $class12A->id,
                'day_of_week' => $day,
                'student_id' => $students12A[$index]->id,
            ]);
        }

        // 6. App settings: upload window 06:00-08:00, school coordinates -6.200000, 106.816666, radius 100m.
        AppSetting::create(['key' => 'upload_start_time', 'value' => '06:00']);
        AppSetting::create(['key' => 'upload_end_time', 'value' => '08:00']);
        AppSetting::create(['key' => 'school_latitude', 'value' => '-6.200000']);
        AppSetting::create(['key' => 'school_longitude', 'value' => '106.816666']);
        AppSetting::create(['key' => 'school_radius', 'value' => '100']);
    }
}

