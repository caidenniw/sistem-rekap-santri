<?php

namespace App\Http\Controllers;

use App\Exceptions\AttendanceConflict;
use App\Models\AcademicAttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AcademicScheduleResolver;
use App\Services\SaveAcademicAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcademicAttendanceController extends Controller
{
    private const PER_PAGE = 100;

    public function __construct(private AcademicScheduleResolver $resolver) {}

    /** Jadwal hari ini: kelas yang dipegang petugas, jam ke-1..n, badge sudah/belum diisi. */
    public function index(Request $request): View
    {
        $date = $this->validDate($request->query('date'));
        $classes = SchoolClass::where('officer_id', $request->user()->id)->where('is_active', true)
            ->orderBy('name')->get();
        $calendarDay = $this->resolver->calendarDay($date);
        $holiday = $this->resolver->isHoliday($date);

        $rows = $classes->map(function (SchoolClass $class) use ($date) {
            $slots = $this->resolver->slotsFor($class, $date);
            $sessions = AcademicAttendanceSession::where('class_id', $class->id)
                ->whereDate('attendance_date', $date)->withCount('records')->get()->keyBy('period_number');
            $studentTotal = Student::where('class_id', $class->id)->where('is_active', true)->count();

            return [
                'class' => $class,
                'student_total' => $studentTotal,
                'slots' => $slots->map(fn (array $slot) => $slot + [
                    'filled' => (int) ($sessions->get($slot['period_number'])?->records_count ?? 0),
                ]),
            ];
        });

        return view('academic.attendance.index', compact('date', 'rows', 'calendarDay', 'holiday'));
    }

    public function show(Request $request, string $class, string $date, string $period): View
    {
        [$class, $slot, $session] = $this->context($request, $class, $date, (int) $period);
        $savedIds = $session?->records()->select('student_id');
        $students = Student::where(function ($q) use ($class, $savedIds): void {
            $q->where(fn ($g) => $g->where('class_id', $class->id)->where('is_active', true));
            if ($savedIds) {
                $q->orWhereIn('id', $savedIds);
            }
        })->orderBy('name')->orderBy('id')->paginate(self::PER_PAGE);
        $ids = $students->getCollection()->modelKeys();
        $records = $session?->records()->whereIntegerInRaw('student_id', $ids)->with('status')->get()->keyBy('student_id') ?? collect();
        $statuses = AttendanceStatus::where('is_active', true)->orderByRaw("code = 'HADIR' desc")->orderBy('id')->get();
        $hadir = $statuses->firstWhere('code', 'HADIR');

        // Status jam sebelumnya pada kelas+tanggal yang sama, untuk tombol salin.
        $previous = AcademicAttendanceSession::where('class_id', $class->id)
            ->whereDate('attendance_date', $date)->where('period_number', '<', (int) $period)
            ->orderByDesc('period_number')->first();
        $previousStatuses = $previous
            ? $previous->records()->pluck('attendance_status_id', 'student_id')->all()
            : [];

        return view('academic.attendance.show', compact(
            'class', 'slot', 'session', 'date', 'period', 'students', 'records', 'statuses', 'hadir', 'previous', 'previousStatuses'
        ));
    }

    public function save(Request $request, string $class, string $date, string $period, SaveAcademicAttendance $writer): RedirectResponse|Response
    {
        [$class] = $this->context($request, $class, $date, (int) $period);
        $params = ['class' => $class->id, 'date' => $date, 'period' => (int) $period];
        $returnTo = route('presensi-akademik.show', $params);
        try {
            $data = $request->validate([
                'revision' => ['required', 'integer', 'min:0'],
                'statuses' => ['required', 'array', 'max:'.self::PER_PAGE],
                'statuses.*' => ['nullable', 'integer', 'min:1'],
                'reasons' => ['sometimes', 'array', 'max:'.self::PER_PAGE],
                'reasons.*' => ['nullable', 'string', 'max:255'],
            ]);
            foreach (array_keys($data['statuses']) as $id) {
                if (! is_int($id) || $id < 1) {
                    throw ValidationException::withMessages(['statuses' => 'Data santri tidak valid.']);
                }
            }
            $reasons = $data['reasons'] ?? [];
            if (array_diff_key($reasons, $data['statuses'])) {
                throw ValidationException::withMessages(['reasons' => 'Alasan perubahan tidak sesuai dengan data santri.']);
            }
            $changed = $writer->save($request->user(), $class, $date, (int) $period, (int) $data['revision'], $data['statuses'], $reasons);
        } catch (ValidationException $invalid) {
            throw $invalid->redirectTo($returnTo);
        } catch (AttendanceConflict $conflict) {
            $latest = AcademicAttendanceSession::where('class_id', $class->id)
                ->whereDate('attendance_date', $date)->where('period_number', (int) $period)->first();
            $statusLabels = AttendanceStatus::pluck('label', 'id');
            $latestRecords = $latest?->records()->get()->keyBy('student_id') ?? collect();
            $studentNames = Student::whereIntegerInRaw('id', array_map('intval', array_keys($data['statuses'])))->pluck('name', 'id');
            $attempted = [];
            foreach ($data['statuses'] as $studentId => $statusId) {
                $savedId = $latestRecords->get($studentId)?->attendance_status_id;
                if ($statusId === null || (int) $statusId === (int) $savedId) {
                    continue;
                }
                $attempted[] = [
                    'student_id' => (int) $studentId,
                    'name' => $studentNames[$studentId] ?? 'Santri #'.$studentId,
                    'from' => $savedId ? ($statusLabels[$savedId] ?? 'Status #'.$savedId) : 'Belum diisi',
                    'to' => $statusLabels[$statusId] ?? 'Status #'.$statusId,
                    'reason' => is_string($reasons[$studentId] ?? null) ? $reasons[$studentId] : null,
                    'needs_reason' => $savedId !== null,
                ];
            }
            $chosen = array_filter($data['statuses'], fn ($statusId) => $statusId !== null && $statusId !== '');

            return response()->view('attendance.conflict', [
                'message' => $conflict->getMessage(),
                'params' => $params,
                'attempted' => $attempted,
                'latestRevision' => (int) ($latest?->revision ?? 0),
                'payload' => ['statuses' => $chosen, 'reasons' => array_intersect_key($reasons, $chosen)],
                'reloadUrl' => $returnTo,
                'saveUrl' => route('presensi-akademik.save', $params),
            ], 409);
        }

        return redirect()->to($returnTo)->with('status', $changed ? 'Presensi tersimpan.' : 'Tidak ada perubahan.');
    }

    public function history(Request $request, string $class, string $date, string $period, string $student): View
    {
        [$class, $slot, $session] = $this->context($request, $class, $date, (int) $period);
        abort_unless($session, 404);
        $record = $session->records()->where('student_id', $student)->with('student')->firstOrFail();
        $changes = $record->changes()->with(['fromStatus:id,label', 'toStatus:id,label', 'actor:id,name'])
            ->orderByDesc('id')->paginate(25);

        return view('academic.attendance.history', compact('class', 'slot', 'record', 'date', 'period', 'changes'));
    }

    private function context(Request $request, string $classId, string $date, int $period): array
    {
        $valid = validator(['date' => $date], ['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->toDateString()]]);
        abort_if($valid->fails(), 422, 'Gunakan tanggal yang sah dan tidak melewati hari ini.');
        $class = SchoolClass::where('officer_id', $request->user()->id)->findOrFail($classId);
        $session = AcademicAttendanceSession::where('class_id', $class->id)
            ->whereDate('attendance_date', $date)->where('period_number', $period)->first();
        $slot = $this->resolver->slotFor($class, $date, $period);
        if (! $slot && $session) {
            $slot = [
                'period_number' => $period,
                'starts_at' => $session->starts_at,
                'ends_at' => $session->ends_at,
                'subject_id' => $session->subject_id,
                'subject_name' => $session->subject_name,
                'teacher_id' => $session->teacher_id,
                'teacher_name' => $session->teacher_name,
                'custom_label' => $session->custom_label,
                'title' => $session->title(),
                'time_label' => $session->starts_at && $session->ends_at
                    ? substr((string) $session->starts_at, 0, 5).'–'.substr((string) $session->ends_at, 0, 5) : null,
            ];
        }
        abort_unless($slot, 404);

        return [$class, $slot, $session];
    }

    private function validDate(mixed $date): string
    {
        $today = today()->toDateString();
        if (! is_string($date) || $date === '') {
            return $today;
        }
        $valid = validator(['date' => $date], ['date' => ['date_format:Y-m-d', 'before_or_equal:'.$today]]);

        return $valid->fails() ? $today : $date;
    }
}
