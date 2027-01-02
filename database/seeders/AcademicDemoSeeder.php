<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ClassSchedule;
use App\Models\LessonPeriod;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

/**
 * Contoh kelas, guru beserta akunnya, mapel, jam, dan jadwal. Dapat dijalankan pada basis data
 * yang sudah berisi santri dan akun, selama data akademiknya masih kosong.
 */
class AcademicDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing') && ! config('app.demo_seed')) {
            throw new LogicException('Data fiktif hanya tersedia pada lingkungan local/testing atau saat DEMO_SEED=true.');
        }
        DB::transaction(function (): void {
            if (SchoolClass::exists() || Teacher::exists() || Subject::exists() || LessonPeriod::exists()) {
                throw new LogicException('Data akademik sudah ada; contoh akademik tidak ditambahkan.');
            }
            $officerId = User::where('role', UserRole::Akademik->value)->where('is_active', true)->value('id');
            $classes = collect(['7 Wustha', '7 SMP', '8 Wustha'])
                ->map(fn (string $name) => SchoolClass::create(['name' => $name, 'officer_id' => $officerId]));
            foreach (Student::whereNull('class_id')->where('is_active', true)->orderBy('id')->get() as $index => $student) {
                $student->update(['class_id' => $classes[$index < 4 ? 0 : ($index < 7 ? 1 : 2)]->id]);
            }

            // Tiap guru memegang satu mapel dan satu akun: guru1@rekap.test dan seterusnya.
            $password = Hash::make('password');
            $lessons = [];
            foreach ([
                ['Ustaz Fiktif A', 'BIND', 'Bahasa Indonesia'],
                ['Ustazah Fiktif B', 'MTK', 'Matematika'],
                ['Ustaz Fiktif C', 'FIQIH', 'Fiqih'],
                ['Ustazah Fiktif D', 'BING', 'Bahasa Inggris'],
            ] as $index => [$name, $code, $subject]) {
                $number = $index + 1;
                $user = User::create([
                    'name' => $name, 'email' => "guru$number@rekap.test", 'role' => UserRole::Guru,
                    'password' => $password, 'must_change_password' => false,
                ]);
                $lessons[] = [
                    'subject_id' => Subject::create(['code' => $code, 'name' => $subject])->id,
                    'teacher_id' => Teacher::create(['name' => $name, 'code' => "GR$number", 'user_id' => $user->id])->id,
                ];
            }

            // Senin-Kamis dan Sabtu 8 jam, Jumat 5 jam; 40 menit per jam dengan jeda istirahat dan ishoma.
            $times = [1 => ['07:40', '08:20'], ['08:20', '09:00'], ['09:00', '09:40'], ['10:00', '10:40'],
                ['10:40', '11:20'], ['13:30', '14:10'], ['14:10', '14:50'], ['14:50', '15:30']];
            foreach (range(1, 6) as $weekday) {
                $count = $weekday === 5 ? 5 : 8;
                foreach (range(1, $count) as $period) {
                    LessonPeriod::create(['weekday' => $weekday, 'period_number' => $period, 'starts_at' => $times[$period][0], 'ends_at' => $times[$period][1]]);
                }
                foreach ([[1, 2], [3, 5], [6, 8]] as $block => [$from, $to]) {
                    if ($to > $count) {
                        continue;
                    }
                    foreach ($classes as $index => $class) {
                        // Kelas 7 Wustha dan 7 SMP belajar bersama, kecuali Jumat jam 1-2.
                        $lesson = $weekday === 5 && $block === 0 && $index === 1
                            ? $lessons[1]
                            : $lessons[($weekday - 1 + $block + ($index === 2 ? 2 : 0)) % 4];
                        foreach (range($from, $to) as $period) {
                            ClassSchedule::create(['class_id' => $class->id, 'weekday' => $weekday, 'period_number' => $period] + $lesson);
                        }
                    }
                }
            }
        });
    }
}
