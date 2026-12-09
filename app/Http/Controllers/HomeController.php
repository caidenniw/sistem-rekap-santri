<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Models\Activity;
use App\Models\AttendanceSession;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $scope = ActivityCategory::forRole($user->role);
        $activities = Activity::query()
            ->when($scope, fn ($query, ActivityCategory $category) => $query->where('category', $category->value))
            ->where('is_active', true)->get()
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

        return view('home', compact('user', 'activities', 'todayRecords', 'monthRecords', 'todaySessions', 'studentCount', 'activityCount'));
    }
}
