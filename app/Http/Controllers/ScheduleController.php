<?php

namespace App\Http\Controllers;

use App\Enums\Weekday;
use App\Models\ClassSchedule;
use App\Models\LessonPeriod;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $classes = SchoolClass::where('is_active', true)->orderBy('name')->get();
        $classId = (int) $request->query('class_id', $classes->first()?->id ?? 0);
        $weekday = (int) $request->query('weekday', 1);
        $weekday = in_array($weekday, range(1, 6), true) ? $weekday : 1;
        $class = $classes->firstWhere('id', $classId) ?? $classes->first();
        $periods = LessonPeriod::where('weekday', $weekday)->orderBy('period_number')->get();
        $schedules = $class
            ? ClassSchedule::with(['subject', 'teacher'])->where('class_id', $class->id)->where('weekday', $weekday)
                ->orderBy('period_number')->get()->keyBy('period_number')
            : collect();

        return view('academic.schedules.index', compact('classes', 'class', 'weekday', 'periods', 'schedules'));
    }

    public function create(Request $request): View
    {
        return view('academic.schedules.form', $this->options() + [
            'record' => null,
            'classId' => (int) $request->query('class_id', 0),
            'weekday' => in_array((int) $request->query('weekday', 1), range(1, 6), true) ? (int) $request->query('weekday', 1) : 1,
        ]);
    }

    /** Input rentang jam (mis. jam 1-2), untuk satu kelas atau beberapa kelas gabungan, tersimpan per kelas per jam. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_ids' => ['required', 'array', 'max:20'],
            'class_ids.*' => ['integer', 'distinct', Rule::exists('school_classes', 'id')->where('is_active', true)],
            'weekday' => ['required', Rule::enum(Weekday::class)],
            'period_from' => ['required', 'integer', 'min:1', 'max:20'],
            'period_to' => ['required', 'integer', 'min:1', 'max:20', 'gte:period_from'],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('is_active', true)],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('is_active', true)],
        ], ['period_to.gte' => 'Jam akhir tidak boleh sebelum jam awal.']);

        $available = LessonPeriod::where('weekday', $data['weekday'])
            ->whereBetween('period_number', [$data['period_from'], $data['period_to']])
            ->pluck('period_number')->all();
        $missing = array_diff(range($data['period_from'], $data['period_to']), $available);
        if ($missing !== []) {
            throw ValidationException::withMessages(['period_from' => 'Jam ke-'.implode(', ', $missing).' belum diatur di Jam Pelajaran untuk hari itu.']);
        }

        $periods = range($data['period_from'], $data['period_to']);
        $this->assertTeacherFree($data, (int) $data['weekday'], $periods, $data['class_ids']);

        DB::transaction(function () use ($data, $periods): void {
            foreach ($data['class_ids'] as $classId) {
                foreach ($periods as $period) {
                    ClassSchedule::updateOrCreate(
                        ['class_id' => $classId, 'weekday' => $data['weekday'], 'period_number' => $period],
                        ['subject_id' => $data['subject_id'], 'teacher_id' => $data['teacher_id'] ?? null],
                    );
                }
            }
        });

        return redirect()->route('jadwal.index', ['class_id' => $data['class_ids'][0], 'weekday' => $data['weekday']])
            ->with('status', 'Jadwal tersimpan untuk jam ke-'.$data['period_from'].' sampai ke-'.$data['period_to'].'.');
    }

    public function edit(string $record): View
    {
        $schedule = ClassSchedule::findOrFail($record);

        return view('academic.schedules.form', $this->options() + [
            'record' => $schedule,
            'classId' => $schedule->class_id,
            'weekday' => $schedule->weekday->value,
        ]);
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $schedule = ClassSchedule::findOrFail($record);
        $data = $request->validate([
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('is_active', true)],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('is_active', true)],
        ]);
        $this->assertTeacherFree($data, $schedule->weekday->value, [$schedule->period_number], [$schedule->class_id]);
        $schedule->update($data);

        return redirect()->route('jadwal.index', ['class_id' => $schedule->class_id, 'weekday' => $schedule->weekday->value])
            ->with('status', 'Jadwal jam ke-'.$schedule->period_number.' diperbarui.');
    }

    public function destroy(string $record): RedirectResponse
    {
        $schedule = ClassSchedule::findOrFail($record);
        $params = ['class_id' => $schedule->class_id, 'weekday' => $schedule->weekday->value];
        $schedule->delete();

        return redirect()->route('jadwal.index', $params)->with('status', 'Jadwal jam ke-'.$schedule->period_number.' dihapus.');
    }

    /**
     * Guru boleh mengajar mapel yang sama di beberapa kelas pada jam yang sama (kelas gabungan),
     * tetapi tidak mungkin mengajar dua mapel berbeda sekaligus.
     */
    private function assertTeacherFree(array $data, int $weekday, array $periods, array $classIds): void
    {
        if (empty($data['teacher_id'])) {
            return;
        }
        $clash = ClassSchedule::with(['schoolClass', 'subject', 'teacher'])
            ->where('teacher_id', $data['teacher_id'])->where('weekday', $weekday)
            ->whereIn('period_number', $periods)->whereNotIn('class_id', $classIds)
            ->where('subject_id', '!=', $data['subject_id'])->whereRelation('schoolClass', 'is_active', true)
            ->orderBy('period_number')->first();
        if ($clash) {
            throw ValidationException::withMessages(['teacher_id' => "Jadwal bentrok: {$clash->teacher->name} sudah mengajar {$clash->subject->name} di Kelas {$clash->schoolClass->name} pada jam ke-{$clash->period_number}."]);
        }
    }

    private function options(): array
    {
        return [
            'classes' => SchoolClass::where('is_active', true)->orderBy('name')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'teachers' => Teacher::where('is_active', true)->orderBy('name')->get(),
            'periods' => LessonPeriod::orderBy('weekday')->orderBy('period_number')->get()->groupBy(fn ($p) => $p->weekday->value),
        ];
    }
}
