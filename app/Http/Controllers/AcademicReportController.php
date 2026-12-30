<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AcademicAttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AcademicScheduleResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicReportController extends Controller
{
    public function __construct(private AcademicScheduleResolver $resolver) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $to = $this->dateOr($request->query('to'), today());
        $from = $this->dateOr($request->query('from'), $to->copy()->startOfMonth());
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        // Batasi rentang progres harian agar halaman tetap ringan.
        if ($from->diffInDays($to) > 31) {
            $from = $to->copy()->subDays(31);
        }

        $classes = SchoolClass::query()
            ->when($user->role === UserRole::Akademik, fn ($q) => $q->where('officer_id', $user->id))
            ->orderBy('name')->get();
        $classId = (int) $request->query('class_id', 0);
        $selected = $classId ? $classes->firstWhere('id', $classId) : null;
        $scoped = $selected ? collect([$selected]) : $classes;
        $scopedIds = $scoped->pluck('id')->all();

        // Progres per kelas per hari: jam terjadwal vs jam yang sudah ada presensinya.
        $filledByClassDate = AcademicAttendanceSession::whereIn('class_id', $scopedIds)
            ->whereBetween('attendance_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('class_id, attendance_date, COUNT(*) as filled_sessions')
            ->groupBy('class_id', 'attendance_date')->get()
            ->keyBy(fn ($row) => $row->class_id.'|'.Carbon::parse($row->attendance_date)->toDateString());
        $progress = [];
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $dateString = $date->toDateString();
            foreach ($scoped as $class) {
                $scheduled = $this->resolver->slotsFor($class, $dateString)->count();
                if ($scheduled === 0) {
                    continue;
                }
                $filled = (int) ($filledByClassDate->get($class->id.'|'.$dateString)?->filled_sessions ?? 0);
                $progress[] = [
                    'date' => $dateString,
                    'class' => $class->name,
                    'scheduled' => $scheduled,
                    'filled' => min($filled, $scheduled),
                ];
            }
        }

        $base = DB::table('academic_attendance_records as records')
            ->join('academic_attendance_sessions as sessions', 'sessions.id', '=', 'records.academic_attendance_session_id')
            ->join('attendance_statuses as statuses', 'statuses.id', '=', 'records.attendance_status_id')
            ->join('students', 'students.id', '=', 'records.student_id')
            ->whereBetween('sessions.attendance_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('sessions.class_id', $scopedIds ?: [0]);

        $statuses = AttendanceStatus::orderBy('id')->get();
        $totals = (clone $base)->select('statuses.id as status_id', 'statuses.code', 'statuses.label')
            ->selectRaw('COUNT(*) as total')->groupBy('statuses.id', 'statuses.code', 'statuses.label')
            ->orderBy('statuses.id')->get();

        $perStudent = (clone $base)->select('students.id', 'students.name', 'statuses.code')
            ->selectRaw('COUNT(*) as total')->groupBy('students.id', 'students.name', 'statuses.code')
            ->orderBy('students.name')->get()->groupBy('id');
        $studentNames = Student::whereIn('id', $perStudent->keys())->pluck('name', 'id');

        $perSubject = (clone $base)
            ->selectRaw("COALESCE(sessions.custom_label, sessions.subject_name, 'Pelajaran') as title, statuses.code, COUNT(*) as total")
            ->groupBy('title', 'statuses.code')->orderBy('title')->get()->groupBy('title');
        $perTeacher = (clone $base)->whereNotNull('sessions.teacher_name')
            ->select('sessions.teacher_name', 'statuses.code')
            ->selectRaw('COUNT(*) as total')->groupBy('sessions.teacher_name', 'statuses.code')
            ->orderBy('sessions.teacher_name')->get()->groupBy('teacher_name');

        return view('academic.reports.index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'classes' => $classes,
            'selected' => $selected,
            'progress' => collect($progress)->sortByDesc('date')->values(),
            'statuses' => $statuses,
            'totals' => $totals,
            'perStudent' => $perStudent,
            'studentNames' => $studentNames,
            'perSubject' => $perSubject,
            'perTeacher' => $perTeacher,
        ]);
    }

    private function dateOr(mixed $value, Carbon $fallback): Carbon
    {
        if (is_string($value) && validator(['d' => $value], ['d' => 'date_format:Y-m-d'])->passes()) {
            return Carbon::parse($value)->startOfDay();
        }

        return $fallback->copy()->startOfDay();
    }
}
