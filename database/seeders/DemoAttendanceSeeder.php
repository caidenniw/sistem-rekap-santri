<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\AttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing') && ! config('app.demo_seed')) {
            throw new LogicException('Contoh presensi hanya tersedia pada lingkungan local/testing atau saat DEMO_SEED=true.');
        }
        if (AttendanceSession::exists()) {
            return;
        }
        DB::transaction(function (): void {
            $statusIds = AttendanceStatus::pluck('id', 'code');
            $activityIds = Activity::pluck('id', 'name');
            $officers = User::all()->keyBy(fn (User $user) => $user->role->value);
            $students = Student::where('is_active', true)->orderBy('id')->get();
            if ($students->isEmpty() || ! isset($officers[UserRole::Akademik->value], $officers[UserRole::Pengasuhan->value])) {
                throw new LogicException('Jalankan DemoSeeder sebelum DemoAttendanceSeeder.');
            }
            // Pola status agar setiap status muncul pada rekap tanpa data acak.
            $pattern = ['HADIR', 'HADIR', 'HADIR', 'HADIR', 'IZIN', 'HADIR', 'SAKIT', 'HADIR', 'HADIR', 'ALPA', 'HADIR', 'IZIN', 'HADIR'];
            $schedule = [
                ['Salat Asar', UserRole::Akademik],
                ['Tahfiz', UserRole::Pengasuhan],
                ['Salat Subuh', UserRole::Pengasuhan],
                ['Salat Zuhur', UserRole::Akademik],
            ];
            foreach ([today()->subDay(), today()] as $dayIndex => $date) {
                foreach ($schedule as $activityIndex => [$activityName, $officerRole]) {
                    $officer = $officers[$officerRole->value];
                    $session = AttendanceSession::create([
                        'activity_id' => $activityIds[$activityName],
                        'attendance_date' => $date->toDateString(),
                        'revision' => 1,
                    ]);
                    foreach ($students as $studentIndex => $student) {
                        $code = $pattern[($studentIndex + ($activityIndex * 2) + ($dayIndex * 3)) % count($pattern)];
                        $session->records()->create([
                            'student_id' => $student->id,
                            'attendance_status_id' => $statusIds[$code],
                            'recorded_by' => $officer->id,
                            'updated_by' => $officer->id,
                        ]);
                    }
                }
            }
        });
    }
}
