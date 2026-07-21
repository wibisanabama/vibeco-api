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

        // 1. Seed Admin: admin@smkn1cianjur.sch.id (password: password)
        $admin = Admin::create([
            'name' => 'Admin VibEco',
            'email' => 'admin@smkn1cianjur.sch.id',
        ]);

        User::create([
            'userable_type' => Admin::class,
            'userable_id' => $admin->id,
            'login_identifier' => 'admin@smkn1cianjur.sch.id',
            'password' => Hash::make('password'),
        ]);

        // List of names to generate 2-word random Indonesian names
        $firstNames = ['Budi', 'Dewi', 'Rian', 'Siti', 'Ahmad', 'Eko', 'Rini', 'Aditya', 'Putri', 'Fauzan', 'Agus', 'Mega', 'Taufik', 'Dian', 'Hendra', 'Indah', 'Rudi', 'Sri', 'Yanto', 'Fitri', 'Bambang', 'Wulan', 'Aris', 'Novi', 'Joko', 'Kartika', 'Andi', 'Lia', 'Surya', 'Anisa', 'Fajar', 'Tari', 'Giri', 'Yulia', 'Dwi', 'Bayu', 'Gilang', 'Rahmat', 'Lukman', 'Ayu'];
        $lastNames = ['Santoso', 'Lestari', 'Hidayat', 'Aminah', 'Fauzi', 'Prasetyo', 'Kusuma', 'Saputra', 'Sari', 'Ramadhan', 'Wijaya', 'Utami', 'Setiawan', 'Ningsih', 'Gunawan', 'Rahayu', 'Wibowo', 'Mulyani', 'Nugroho', 'Astuti', 'Hadi', 'Puspita', 'Harahap', 'Siregar', 'Lubis', 'Nasution', 'Simanjuntak', 'Tanjung', 'Ginting', 'Sitorus', 'Manurung', 'Pane', 'Hasibuan', 'Pasaribu', 'Sinaga', 'Napitupulu', 'Pohan', 'Lumbantobing'];

        $usedNips = [];
        $generateName = function() use ($firstNames, $lastNames) {
            return $firstNames[array_rand($firstNames)] . ' ' . $lastNames[array_rand($lastNames)];
        };

        $generateUniqueNip = function() use (&$usedNips) {
            do {
                $nip = (string) mt_rand(10000, 99999);
            } while (in_array($nip, $usedNips));
            $usedNips[] = $nip;
            return $nip;
        };

        // 2. Teachers: 5 total
        // 3 Homeroom teachers, 1 regular teacher, 1 PLH teacher.
        // Save teachers to assign as homeroom later
        $homeroomTeachers = [];
        for ($i = 0; $i < 3; $i++) {
            $nip = $generateUniqueNip();
            $teacher = Teacher::create([
                'nip' => $nip,
                'name' => $generateName(),
                'is_plh' => false,
            ]);
            $homeroomTeachers[] = $teacher;

            User::create([
                'userable_type' => Teacher::class,
                'userable_id' => $teacher->id,
                'login_identifier' => $nip,
                'password' => Hash::make('password'),
            ]);
        }

        // 1 Regular Teacher
        $nipRegular = $generateUniqueNip();
        $regularTeacher = Teacher::create([
            'nip' => $nipRegular,
            'name' => $generateName(),
            'is_plh' => false,
        ]);
        User::create([
            'userable_type' => Teacher::class,
            'userable_id' => $regularTeacher->id,
            'login_identifier' => $nipRegular,
            'password' => Hash::make('password'),
        ]);

        // 1 PLH Teacher
        $nipPlh = $generateUniqueNip();
        $plhTeacher = Teacher::create([
            'nip' => $nipPlh,
            'name' => $generateName(),
            'is_plh' => true,
        ]);
        User::create([
            'userable_type' => Teacher::class,
            'userable_id' => $plhTeacher->id,
            'login_identifier' => $nipPlh,
            'password' => Hash::make('password'),
        ]);

        // 3. Classes: X, XI, XII
        $classes = [];
        $classNames = ['X', 'XI', 'XII'];
        foreach ($classNames as $index => $name) {
            $class = SchoolClass::create([
                'name' => $name,
                'homeroom_teacher_id' => $homeroomTeachers[$index]->id,
            ]);
            $classes[] = $class;
        }

        // 4. Students & Schedules: 45 total (15 per class)
        $usedNiss = [];
        $generateUniqueNis = function() use (&$usedNiss) {
            do {
                $nis = (string) mt_rand(10000, 99999);
            } while (in_array($nis, $usedNiss));
            $usedNiss[] = $nis;
            return $nis;
        };

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        foreach ($classes as $class) {
            $classStudents = [];
            
            // Create 15 students for this class
            for ($i = 0; $i < 15; $i++) {
                $nis = $generateUniqueNis();
                $student = Student::create([
                    'nis' => $nis,
                    'name' => $generateName(),
                    'school_class_id' => $class->id,
                ]);
                $classStudents[] = $student;

                User::create([
                    'userable_type' => Student::class,
                    'userable_id' => $student->id,
                    'login_identifier' => $nis,
                    'password' => Hash::make('password'),
                ]);
            }

            // Distribute 15 students to 5 days, 3 students per day
            foreach ($days as $dayIndex => $dayName) {
                for ($j = 0; $j < 3; $j++) {
                    $studentIndex = ($dayIndex * 3) + $j;
                    $st = $classStudents[$studentIndex];
                    PiketTeam::create([
                        'school_class_id' => $class->id,
                        'day_of_week' => $dayName,
                        'student_id' => $st->id,
                    ]);
                }
            }
        }

        // 5. App settings: upload window 06:00-18:00, school coordinates -6.82683444714493, 107.1373220758853, radius 100m.
        AppSetting::query()->delete();
        AppSetting::create(['key' => 'upload_start_time', 'value' => '06:00']);
        AppSetting::create(['key' => 'upload_end_time', 'value' => '18:00']);
        AppSetting::create(['key' => 'school_latitude', 'value' => '-6.82683444714493']);
        AppSetting::create(['key' => 'school_longitude', 'value' => '107.1373220758853']);
        AppSetting::create(['key' => 'school_radius', 'value' => '100']);
    }
}
