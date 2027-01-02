<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\AttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\ClassSchedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\TeachingBlocks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, TeachingBlocks $teaching): View
    {
        $user = $request->user();
        $date = today()->toDateString();
        $blocks = $user->can('record-academic') ? $teaching->forUser($user, $date) : collect();
        $scope = ActivityCategory::forRole($user->role);
        $activities = Activity::query()
            ->when($scope, fn ($query, ActivityCategory $category) => $query->where('category', $category->value))
            ->where('is_active', true)->where('group', '!=', 'pbm')->get()
            ->sortBy(fn (Activity $activity) => [$activity->group->order(), $activity->id])->values();
        $activityIds = $activities->pluck('id');

        $todayRecords = DB::table('attendance_records as records')
            ->join('attendance_sessions as sessions', 'sessions.id', '=', 'records.attendance_session_id')
            ->whereDate('sessions.attendance_date', today())
            ->when($scope, fn ($query) => $query->whereIn('sessions.activity_id', $activityIds))
            ->count();

        $monthRecords = DB::table('attendance_records as records')
            ->join('attendance_sessions as sessions', 'sessions.id', '=', 'records.attendance_session_id')
            ->whereBetween('sessions.attendance_date', [today()->startOfMonth()->toDateString(), today()->toDateString()])
            ->when($scope, fn ($query) => $query->whereIn('sessions.activity_id', $activityIds))
            ->count();

        $todaySessions = AttendanceSession::whereDate('attendance_date', today())
            ->when($scope, fn ($query) => $query->whereIn('activity_id', $activityIds))
            ->count();

        $studentCount = Student::where('is_active', true)->count();
        $activityCount = $activities->count();

        // Recorded students per activity today, for the officer's checklist.
        $todayByActivity = $scope ? DB::table('attendance_records as records')
            ->join('attendance_sessions as sessions', 'sessions.id', '=', 'records.attendance_session_id')
            ->join('students', 'students.id', '=', 'records.student_id')
            ->where('students.is_active', true)
            ->whereDate('sessions.attendance_date', today())
            ->whereIn('sessions.activity_id', $activityIds)
            ->groupBy('sessions.activity_id')
            ->selectRaw('sessions.activity_id as activity_id, count(*) as total')
            ->pluck('total', 'activity_id') : collect();

        $setup = $user->role === UserRole::Admin ? [
            ['done' => AttendanceStatus::where('is_active', true)->where('code', 'HADIR')->exists(), 'label' => 'Status kehadiran utama (HADIR) sudah tersedia', 'route' => 'status.index'],
            ['done' => $activities->contains('category', ActivityCategory::Akademik), 'label' => 'Kegiatan Salat Zuhur/Asar aktif sudah dibuat', 'route' => 'kegiatan.index'],
            ['done' => $activities->contains('category', ActivityCategory::Pengasuhan), 'label' => 'Kegiatan pengasuhan aktif sudah dibuat', 'route' => 'kegiatan.index'],
            ['done' => $studentCount > 0, 'label' => 'Data santri aktif sudah diisi', 'route' => 'santri.index'],
            ['done' => User::where('is_active', true)->where('role', UserRole::Akademik->value)->exists(), 'label' => 'Akun petugas akademik sudah aktif', 'route' => 'pengguna.index'],
            ['done' => User::where('is_active', true)->where('role', UserRole::Pengasuhan->value)->exists(), 'label' => 'Akun petugas pengasuhan sudah aktif', 'route' => 'pengguna.index'],
            ['done' => SchoolClass::where('is_active', true)->exists(), 'label' => 'Kelas sudah dibuat', 'route' => 'kelas.index'],
            ['done' => ClassSchedule::exists(), 'label' => 'Jadwal pelajaran sudah diisi', 'route' => 'jadwal.index'],
            ['done' => Teacher::where('is_active', true)->whereNotNull('user_id')->exists(), 'label' => 'Akun guru sudah dibuat dan ditautkan', 'route' => 'pengguna.index'],
            ['done' => SchoolClass::where('is_active', true)->whereNotNull('officer_id')->exists(), 'label' => 'Kelas sudah ditugaskan ke petugas akademik', 'route' => 'pengguna.index'],
        ] : [];

        return view('home', compact('user', 'date', 'blocks', 'activities', 'todayRecords', 'monthRecords', 'todaySessions', 'studentCount', 'activityCount', 'todayByActivity', 'setup'));
    }
}
