<?php

namespace Database\Seeders;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\AttendanceStatus;
use App\Models\Student;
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
            foreach ($students as $index => $name) {
                Student::create([
                    'student_number' => str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'name' => $name,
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
            $password = Hash::make('password');
            foreach ([
                ['admin@gmail.com', UserRole::Admin],
                ['akademik@gmail.com', UserRole::Akademik],
                ['pengasuhan@rekap.test', UserRole::Pengasuhan],
                ['wakur@rekap.test', UserRole::Wakur],
            ] as [$email, $role]) {
                User::create(['name' => $role->label(), 'must_change_password' => false] + compact('email', 'role', 'password'));
            }
            $this->call(AcademicDemoSeeder::class);
        });
    }
}
