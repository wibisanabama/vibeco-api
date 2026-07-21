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
    public function run(): void
    {
        \App\Models\PiketSubmission::query()->delete();
        PiketTeam::query()->delete();
        \Illuminate\Support\Facades\DB::table('daily_class_scores')->delete();
        \Illuminate\Support\Facades\DB::table('monthly_class_scores')->delete();
        User::query()->delete();
        Student::query()->delete();
        Admin::query()->delete();
        Teacher::query()->delete();
        SchoolClass::query()->delete();

        if (app()->environment('testing')) {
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

            if (isset($dummyStudentModels[15])) {
                PiketTeam::create([
                    'school_class_id' => $class10A->id,
                    'day_of_week' => 'Sunday',
                    'student_id' => $dummyStudentModels[15]->id,
                ]);
            }

            AppSetting::create(['key' => 'upload_start_time', 'value' => '06:00']);
            AppSetting::create(['key' => 'upload_end_time', 'value' => '08:00']);
            AppSetting::create(['key' => 'school_latitude', 'value' => '-6.82683444714493']);
            AppSetting::create(['key' => 'school_longitude', 'value' => '107.1373220758853']);
            AppSetting::create(['key' => 'school_radius', 'value' => '100']);
        } else {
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

            $classes = [];
            $classNames = ['X', 'XI', 'XII'];
            foreach ($classNames as $index => $name) {
                $class = SchoolClass::create([
                    'name' => $name,
                    'homeroom_teacher_id' => $homeroomTeachers[$index]->id,
                ]);
                $classes[] = $class;
            }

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

            AppSetting::query()->delete();
            AppSetting::create(['key' => 'upload_start_time', 'value' => '06:00']);
            AppSetting::create(['key' => 'upload_end_time', 'value' => '18:00']);
            AppSetting::create(['key' => 'school_latitude', 'value' => '-6.82683444714493']);
            AppSetting::create(['key' => 'school_longitude', 'value' => '107.1373220758853']);
            AppSetting::create(['key' => 'school_radius', 'value' => '100']);
        }
    }
}
