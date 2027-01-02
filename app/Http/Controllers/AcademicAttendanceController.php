<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Exceptions\AttendanceConflict;
use App\Models\AcademicAttendanceRecord;
use App\Models\AcademicAttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\ClassSchedule;
use App\Models\LessonPeriod;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AcademicScheduleResolver;
use App\Services\SaveAcademicAttendance;
use App\Services\TeachingBlocks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcademicAttendanceController extends Controller
{
    public function __construct(private TeachingBlocks $blocks) {}

    /** Jadwal satu tanggal: guru melihat blok yang ia ajar, petugas akademik melihat kelas tugasnya. */
    public function index(Request $request, AcademicScheduleResolver $resolver): View
    {
        $user = $request->user();
        $date = $this->validDate($request->query('date'));
        $calendarDay = $resolver->calendarDay($date);
        $holiday = $resolver->isHoliday($date);
        $blocks = $this->blocks->forUser($user, $date);
        $classes = $user->role === UserRole::Akademik
            ? SchoolClass::where('officer_id', $user->id)->where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('academic.attendance.index', compact('user', 'date', 'calendarDay', 'holiday', 'blocks', 'classes'));
    }

    /** Jadwal mengajar mingguan milik guru yang masuk. */
    public function week(Request $request): View
    {
        $teacher = $request->user()->teacher;
        $times = LessonPeriod::all()->keyBy(fn (LessonPeriod $period) => $period->weekday->value.'-'.$period->period_number);
        $days = ! $teacher ? collect() : ClassSchedule::with(['schoolClass', 'subject'])->where('teacher_id', $teacher->id)
            ->whereRelation('schoolClass', 'is_active', true)->orderBy('weekday')->orderBy('period_number')->get()
            ->groupBy(fn (ClassSchedule $schedule) => $schedule->weekday->value)
            ->map(fn (Collection $day) => $day->groupBy('period_number')
                ->map(fn (Collection $slots, int $period) => [
                    'period' => $period,
                    'title' => $slots->first()->subject->name,
                    'classes' => $slots->pluck('schoolClass.name')->sort()->join(' + '),
                    'time' => $times->get($slots->first()->weekday->value.'-'.$period),
                ])->values()
                ->chunkWhile(fn (array $slot, int $index, Collection $chunk) => $chunk->last()['period'] + 1 === $slot['period']
                    && $chunk->last()['title'] === $slot['title'] && $chunk->last()['classes'] === $slot['classes']));

        return view('academic.attendance.week', compact('teacher', 'days'));
    }

    public function show(Request $request, string $class, string $date, string $period): View
    {
        $block = $this->block($request, $class, $date, $period);
        $entries = $block['entries'];
        $records = AcademicAttendanceRecord::with('status')
            ->whereIntegerInRaw('academic_attendance_session_id', $entries->pluck('session.id')->filter())
            ->get()->groupBy('academic_attendance_session_id')->map->keyBy('student_id');
        $statuses = AttendanceStatus::where('is_active', true)->orderByRaw("code = 'HADIR' desc")->orderBy('id')->get();

        // Jam sebelumnya di kelas yang sama, termasuk yang diisi guru lain: terlihat siapa yang tadi hadir.
        $earlier = AcademicAttendanceSession::whereIntegerInRaw('class_id', $block['classes']->modelKeys())
            ->whereDate('attendance_date', $date)->where('period_number', '<', $block['from'])
            ->orderBy('period_number')->with('records.status')->get();
        $previousPeriod = $earlier->max('period_number');

        $groups = $block['classes']->map(function (SchoolClass $class) use ($entries, $records, $earlier, $previousPeriod): array {
            $mine = $entries->where('class.id', $class->id)->keyBy('period');
            $savedIds = $mine->flatMap(fn (array $entry) => $records->get($entry['session']?->id)?->keys() ?? []);
            $history = $earlier->where('class_id', $class->id)
                ->map(fn ($session) => ['period' => $session->period_number, 'records' => $session->records->keyBy('student_id')]);
            $previous = $history->firstWhere('period', $previousPeriod)['records'] ?? null;
            $students = Student::where(fn ($q) => $q->where('class_id', $class->id)->where('is_active', true))
                ->orWhereIn('id', $savedIds)->orderBy('name')->orderBy('id')->get();

            return [
                'class' => $class,
                'rows' => $students->map(fn (Student $student) => [
                    'student' => $student,
                    'member' => $student->is_active && (int) $student->class_id === (int) $class->id,
                    'cells' => $mine->map(fn (array $entry) => [
                        'key' => $entry['key'],
                        'record' => $records->get($entry['session']?->id)?->get($student->id),
                    ]),
                    'earlier' => $history->map(fn (array $item) => ['period' => $item['period'], 'status' => $item['records']->get($student->id)?->status])
                        ->filter(fn (array $item) => $item['status'] !== null)->values(),
                    'previous' => $previous?->get($student->id)?->attendance_status_id,
                ]),
            ];
        });
        $base = $entries->map(fn (array $entry) => (object) ($records->get($entry['session']?->id)?->map->attendance_status_id->all() ?? []));

        return view('academic.attendance.show', compact('block', 'date', 'groups', 'statuses', 'previousPeriod', 'base'));
    }

    public function save(Request $request, string $class, string $date, string $period, SaveAcademicAttendance $writer): RedirectResponse
    {
        $block = $this->block($request, $class, $date, $period);
        $returnTo = route('presensi-akademik.show', ['class' => $class, 'date' => $date, 'period' => $period]);
        try {
            $data = $request->validate([
                'revisions' => ['required', 'array'],
                'revisions.*' => ['required', 'integer', 'min:0'],
                'statuses' => ['required', 'array'],
                'statuses.*' => ['array', 'max:200'],
                'statuses.*.*' => ['nullable', 'integer', 'min:1'],
                'reasons' => ['sometimes', 'array'],
                'reasons.*' => ['array', 'max:200'],
                'reasons.*.*' => ['nullable', 'string', 'max:255'],
                'base' => ['nullable', 'json'],
            ]);
            $sheets = [];
            foreach ($data['statuses'] as $key => $statuses) {
                $entry = $block['entries']->get($key);
                if (! $entry || ! isset($data['revisions'][$key])) {
                    throw ValidationException::withMessages(['statuses' => 'Jadwal sudah berubah. Muat ulang halaman lalu isi kembali.']);
                }
                foreach (array_keys($statuses) as $id) {
                    if (! is_int($id) || $id < 1) {
                        throw ValidationException::withMessages(['statuses' => 'Data santri tidak valid.']);
                    }
                }
                $sheets[$key] = [
                    'class_id' => $entry['class']->id,
                    'period' => $entry['period'],
                    'revision' => (int) $data['revisions'][$key],
                    'statuses' => $statuses,
                    'reasons' => $data['reasons'][$entry['class']->id] ?? [],
                ];
            }
            $changed = $writer->save($request->user(), $date, $sheets);
        } catch (ValidationException $invalid) {
            throw $invalid->redirectTo($returnTo);
        } catch (AttendanceConflict) {
            // Hanya pilihan yang benar-benar diubah pengguna yang dipertahankan di atas data terbaru.
            $base = json_decode($data['base'] ?? '', true) ?: [];
            $kept = [];
            foreach ($data['statuses'] as $key => $statuses) {
                $kept[$key] = array_filter($statuses, fn ($status, $id) => $status !== null
                    && (string) $status !== (string) ($base[$key][$id] ?? ''), ARRAY_FILTER_USE_BOTH);
            }

            return redirect()->to($returnTo)
                ->withInput(['statuses' => $kept, 'reasons' => $data['reasons'] ?? []])
                ->withErrors(['statuses' => 'Presensi ini baru saja diubah pengguna lain, jadi isian Anda belum tersimpan. Halaman sudah memuat data terbaru dan pilihan Anda tetap dipertahankan. Periksa lalu simpan lagi.']);
        }

        return redirect()->to($returnTo)->with('status', $changed ? 'Presensi tersimpan.' : 'Tidak ada perubahan.');
    }

    public function history(Request $request, string $class, string $date, string $period, string $student): View
    {
        $slot = $this->block($request, $class, $date, $period)['entries']->get((int) $class.'-'.(int) $period);
        abort_unless($slot['session'], 404);
        $record = $slot['session']->records()->where('student_id', $student)->with('student')->firstOrFail();
        $changes = $record->changes()->with(['fromStatus:id,label', 'toStatus:id,label', 'actor:id,name'])
            ->orderByDesc('id')->paginate(25);

        return view('academic.attendance.history', ['class' => $slot['class']] + compact('slot', 'record', 'date', 'period', 'changes'));
    }

    private function block(Request $request, string $class, string $date, string $period): array
    {
        $valid = validator(['date' => $date], ['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->toDateString()]]);
        abort_if($valid->fails(), 422, 'Gunakan tanggal yang sah dan tidak melewati hari ini.');

        return $this->blocks->find($request->user(), $date, (int) $class, (int) $period) ?? abort(404);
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
