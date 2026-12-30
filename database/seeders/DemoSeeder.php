<?php

namespace Database\Seeders;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\AttendanceStatus;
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

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing') && ! config('app.demo_seed')) {
            throw new LogicException('Data fiktif hanya tersedia pada lingkungan local/testing atau saat DEMO_SEED=true.');
        }
        DB::transaction(function (): void {
            if (User::exists() || Student::exists() || Activity::exists() || AttendanceStatus::exists()) {
                throw new LogicException('Data demo membutuhkan basis data kosong.');
            }
            // Nama fiktif; kemiripan dengan orang sungguhan tidak disengaja.
            $students = [
                'Ahmad Fadhil Ramadhan',
                'Muhammad Rizky Pratama',
                'Fauzan Adhim',
                'Zikri Alhamdi',
                'Hafizh Nurrahman',
                'Rafi Alfarizi',
                'Syahdan Maulana',
                'Naufal Hidayat',
                'Alif Putra Minang',
                'Farhan Ramadhan',
                'Aditya Syahputra',
                'Hanif Zulkarnain',
                'Ilham Saputra',
            ];
            $class71 = SchoolClass::create(['name' => '7.1']);
            $class81 = SchoolClass::create(['name' => '8.1']);
            foreach ($students as $index => $name) {
                Student::create([
                    'student_number' => str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'class_id' => $index < 7 ? $class71->id : $class81->id,
                ]);
            }
            foreach ([
                ['name' => 'Tahfiz', 'category' => ActivityCategory::Pengasuhan, 'group' => ActivityGroup::Tahfiz],
                ['name' => 'Salat Subuh', 'category' => ActivityCategory::Pengasuhan, 'group' => ActivityGroup::Salat],
                ['name' => 'Salat Zuhur', 'category' => ActivityCategory::Akademik, 'group' => ActivityGroup::Salat],
                ['name' => 'Salat Asar', 'category' => ActivityCategory::Akademik, 'group' => ActivityGroup::Salat],
                ['name' => 'Salat Magrib', 'category' => ActivityCategory::Pengasuhan, 'group' => ActivityGroup::Salat],
                ['name' => 'Salat Isya', 'category' => ActivityCategory::Pengasuhan, 'group' => ActivityGroup::Salat],
            ] as $activity) {
                Activity::create($activity);
            }
            foreach (['HADIR' => 'Hadir', 'IZIN' => 'Izin', 'SAKIT' => 'Sakit', 'ALPA' => 'Alpa'] as $code => $label) {
                AttendanceStatus::create(compact('code', 'label'));
            }
            $password = Hash::make('DemoSantri2026!');
            $users = [];
            foreach (['admin' => UserRole::Admin, 'akademik' => UserRole::Akademik, 'pengasuhan' => UserRole::Pengasuhan, 'wakur' => UserRole::Wakur] as $key => $role) {
                $users[$key] = User::create(['name' => ucfirst($key).' Demo', 'email' => "$key@example.test", 'must_change_password' => false] + compact('role', 'password'));
            }

            // Master akademik fiktif: guru, mata pelajaran, jam, dan jadwal mingguan.
            $teachers = [];
            foreach (['Ustaz Fiktif A', 'Ustazah Fiktif B', 'Ustaz Fiktif C'] as $index => $name) {
                $teachers[] = Teacher::create(['name' => $name, 'code' => 'GR'.($index + 1)]);
            }
            $subjects = [];
            foreach (['MTK' => 'Matematika', 'BIND' => 'Bahasa Indonesia', 'FIQIH' => 'Fiqih', 'BING' => 'Bahasa Inggris'] as $code => $name) {
                $subjects[$code] = Subject::create(compact('code', 'name'));
            }
            // Senin-Kamis & Sabtu 8 jam x 45 menit mulai 07.00; Jumat 5 jam.
            foreach (range(1, 6) as $weekday) {
                $count = $weekday === 5 ? 5 : 8;
                $start = 7 * 60;
                foreach (range(1, $count) as $period) {
                    LessonPeriod::create([
                        'weekday' => $weekday,
                        'period_number' => $period,
                        'starts_at' => sprintf('%02d:%02d', intdiv($start, 60), $start % 60),
                        'ends_at' => sprintf('%02d:%02d', intdiv($start + 45, 60), ($start + 45) % 60),
                    ]);
                    $start += 45;
                }
            }
            $codes = array_keys($subjects);
            foreach ([$class71, $class81] as $classIndex => $class) {
                foreach (range(1, 6) as $weekday) {
                    $count = $weekday === 5 ? 5 : 8;
                    foreach (range(1, $count) as $period) {
                        $code = $codes[($period + $weekday + $classIndex) % count($codes)];
                        ClassSchedule::create([
                            'class_id' => $class->id,
                            'weekday' => $weekday,
                            'period_number' => $period,
                            'subject_id' => $subjects[$code]->id,
                            'teacher_id' => $teachers[($period + $classIndex) % count($teachers)]->id,
                        ]);
                    }
                }
            }
            SchoolClass::whereIn('id', [$class71->id, $class81->id])
                ->update(['officer_id' => $users['akademik']->id]);
        });
    }
}
