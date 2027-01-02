<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AcademicAttendanceRecord;
use App\Models\AcademicAttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\ClassSchedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\AcademicScheduleResolver;
use App\Services\TeachingBlocks;
use Illuminate\Database\Eloquent\Collection;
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

        $classes = $this->classesFor($user);
        // Guru hanya melihat jam yang ia ajar; 0 menjaga akun tanpa tautan guru tetap kosong.
        $teacherId = $user->role === UserRole::Guru ? ($user->teacher?->id ?? 0) : null;
        $classId = (int) $request->query('class_id', 0);
        $selected = $classId ? $classes->firstWhere('id', $classId) : null;
        $scoped = $selected ? collect([$selected]) : $classes;
        $scopedIds = $scoped->pluck('id')->all();

        // Progres per kelas per hari: jam terjadwal vs jam yang sudah ada presensinya.
        $filledByClassDate = AcademicAttendanceSession::whereIn('class_id', $scopedIds)
            ->when($teacherId !== null, fn ($q) => $q->where('teacher_id', $teacherId))
            ->whereBetween('attendance_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('class_id, attendance_date, COUNT(*) as filled_sessions')
            ->groupBy('class_id', 'attendance_date')->get()
            ->keyBy(fn ($row) => $row->class_id.'|'.Carbon::parse($row->attendance_date)->toDateString());
        $progress = [];
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $dateString = $date->toDateString();
            foreach ($scoped as $class) {
                $scheduled = $this->resolver->slotsFor($class, $dateString)
                    ->when($teacherId !== null, fn ($slots) => $slots->where('teacher_id', $teacherId))->count();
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
            ->whereIn('sessions.class_id', $scopedIds ?: [0])
            ->when($teacherId !== null, fn ($q) => $q->where('sessions.teacher_id', $teacherId));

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

    /** Lembar absen satu kelas selama satu minggu, seperti absen kertas: santri x jam pelajaran. */
    public function weekly(Request $request, TeachingBlocks $blocks): View
    {
        $classes = $this->classesFor($request->user())->where('is_active', true)->values();
        $class = $classes->firstWhere('id', (int) $request->query('class_id', 0)) ?? $classes->first();
        $date = $this->dateOr($request->query('date'), today());
        $monday = $date->copy()->startOfWeek(Carbon::MONDAY);
        $statuses = AttendanceStatus::orderBy('id')->get();
        $presentId = $statuses->firstWhere('code', 'HADIR')?->id;
        $absentId = $statuses->firstWhere('code', 'ALPA')?->id;

        $days = ! $class ? collect() : collect(range(0, 5))->map(function (int $offset) use ($monday, $class, $blocks): array {
            $day = $monday->copy()->addDays($offset);
            $entries = $blocks->entries($class, $day->toDateString());

            return ['date' => $day, 'key' => $day->toDateString(), 'entries' => $entries, 'blocks' => $blocks->group($entries)];
        })->filter(fn (array $day) => $day['entries']->isNotEmpty())->values();

        $records = AcademicAttendanceRecord::whereIntegerInRaw('academic_attendance_session_id', $days->flatMap(
            fn (array $day) => $day['entries']->pluck('session.id')->filter()))->get()->groupBy('academic_attendance_session_id');
        $students = ! $class ? collect() : Student::where(fn ($q) => $q->where('class_id', $class->id)->where('is_active', true))
            ->orWhereIn('id', $records->flatten(1)->pluck('student_id')->unique())->orderBy('name')->orderBy('id')->get();

        $cells = $counts = $leaving = [];
        $leavers = collect();
        foreach ($days as $day) {
            $present = [];
            foreach ($day['entries'] as $entry) {
                foreach ($records->get($entry['session']?->id) ?? [] as $record) {
                    [$student, $status] = [$record->student_id, $record->attendance_status_id];
                    $cells[$entry['key'].'|'.$day['key']][$student] = $status;
                    $counts[$student][$status] = ($counts[$student][$status] ?? 0) + 1;
                    if ($status === $presentId) {
                        $present[$student] = true;
                    } elseif ($status === $absentId && isset($present[$student])) {
                        $leaving[$day['key']][$student][$entry['period']] = true;
                    }
                }
            }
            foreach ($leaving[$day['key']] ?? [] as $student => $periods) {
                $leavers->push([
                    'name' => $students->firstWhere('id', $student)?->name,
                    'day' => $day['date']->translatedFormat('l, d/m/Y'),
                    'periods' => implode(', ', array_keys($periods)),
                ]);
            }
        }

        return view('academic.reports.weekly', [
            'date' => $date->toDateString(),
            'letters' => $statuses->mapWithKeys(fn (AttendanceStatus $status) => [$status->id => mb_strtoupper(mb_substr($status->label, 0, 1))]),
        ] + compact('classes', 'class', 'monday', 'days', 'students', 'statuses', 'presentId', 'cells', 'counts', 'leaving', 'leavers'));
    }

    private function classesFor(User $user): Collection
    {
        $teacherId = $user->role === UserRole::Guru ? ($user->teacher?->id ?? 0) : null;

        return SchoolClass::query()
            ->when($user->role === UserRole::Akademik, fn ($q) => $q->where('officer_id', $user->id))
            ->when($teacherId !== null, fn ($q) => $q->where(fn ($own) => $own
                ->whereIn('id', ClassSchedule::where('teacher_id', $teacherId)->select('class_id'))
                ->orWhereIn('id', AcademicAttendanceSession::where('teacher_id', $teacherId)->select('class_id'))))
            ->orderBy('name')->get();
    }

    private function dateOr(mixed $value, Carbon $fallback): Carbon
    {
        if (is_string($value) && validator(['d' => $value], ['d' => 'date_format:Y-m-d'])->passes()) {
            return Carbon::parse($value)->startOfDay();
        }

        return $fallback->copy()->startOfDay();
    }
}
