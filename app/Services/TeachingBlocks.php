<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AcademicAttendanceSession;
use App\Models\AcademicDaySession;
use App\Models\ClassSchedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;

/**
 * Menyatukan jam pelajaran yang berurutan (mapel dan guru sama) menjadi satu blok mengajar.
 * Untuk guru, kelas yang diajar bersamaan (kelas gabungan) juga menjadi satu blok.
 * Presensi tetap tersimpan per kelas dan per jam.
 */
class TeachingBlocks
{
    public function __construct(private AcademicScheduleResolver $resolver) {}

    /** Petugas akademik mengisi kelas tugasnya; guru mengisi jam yang ia ajar. */
    public function canRecord(User $user, SchoolClass $class, ?int $teacherId): bool
    {
        return match ($user->role) {
            UserRole::Akademik => (int) $class->officer_id === (int) $user->id,
            UserRole::Guru => $teacherId !== null && $teacherId === $user->teacher?->id,
            default => false,
        };
    }

    /** @return Collection<int, array<string, mixed>> blok yang boleh diisi pengguna, urut jam lalu kelas */
    public function forUser(User $user, string $date): Collection
    {
        $blocks = collect();
        foreach ($this->classesFor($user, $date) as $class) {
            $entries = $this->entries($class, $date)
                ->filter(fn (array $entry) => $this->canRecord($user, $class, $entry['teacher_id']));
            $blocks = $blocks->concat($this->group($entries));
        }
        if ($user->role === UserRole::Guru) {
            $blocks = $blocks->groupBy(fn (array $block) => $block['title'].'|'.implode(',', array_keys($block['periods'])))
                ->map(fn (Collection $same) => $this->merge($same))->values();
        }
        $totals = Student::whereIntegerInRaw('class_id', $blocks->flatMap(fn (array $block) => $block['classes']->modelKeys())->unique())
            ->where('is_active', true)->groupBy('class_id')->selectRaw('class_id, COUNT(*) as total')->pluck('total', 'class_id');

        return $blocks->map(function (array $block) use ($totals): array {
            $students = (int) $block['classes']->sum(fn (SchoolClass $class) => $totals[$class->id] ?? 0);

            return $block + [
                'class_label' => $block['classes']->pluck('name')->join(' + '),
                'period_label' => $this->periodLabel($block),
                'student_total' => $students,
                'expected' => $students * count($block['periods']),
                'filled' => $block['entries']->sum(fn (array $entry) => (int) $entry['session']?->records_count),
            ];
        })->sortBy([['from', 'asc'], ['class_label', 'asc']])->values();
    }

    public function find(User $user, string $date, int $classId, int $period): ?array
    {
        return $this->forUser($user, $date)->first(fn (array $block) => $block['entries']->has("$classId-$period"));
    }

    /**
     * Semua jam satu kelas pada satu tanggal. Sesi yang sudah terisi memakai data saat diisi,
     * jadi perubahan jadwal belakangan tidak memindahkan riwayat ke guru lain.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function entries(SchoolClass $class, string $date): Collection
    {
        $slots = $this->resolver->slotsFor($class, $date)->keyBy('period_number');
        $sessions = AcademicAttendanceSession::where('class_id', $class->id)
            ->whereDate('attendance_date', $date)->withCount('records')->get()->keyBy('period_number');

        return $slots->keys()->merge($sessions->keys())->unique()->sort()
            ->filter(fn (int $period) => $class->is_active || $sessions->has($period))
            ->map(function (int $period) use ($class, $slots, $sessions): array {
                $slot = $slots->get($period);
                $session = $sessions->get($period);
                $starts = $session?->starts_at ?? $slot['starts_at'] ?? null;
                $ends = $session?->ends_at ?? $slot['ends_at'] ?? null;

                return [
                    'key' => $class->id.'-'.$period,
                    'class' => $class,
                    'period' => $period,
                    'session' => $session,
                    'title' => $session?->title() ?? $slot['title'],
                    'teacher_id' => $session?->teacher_id ?? $slot['teacher_id'] ?? null,
                    'teacher_name' => $session?->teacher_name ?? $slot['teacher_name'] ?? null,
                    'starts_at' => $starts ? substr((string) $starts, 0, 5) : null,
                    'ends_at' => $ends ? substr((string) $ends, 0, 5) : null,
                ];
            })->values();
    }

    /** @param Collection<int, array<string, mixed>> $entries jam satu kelas, terurut */
    public function group(Collection $entries): Collection
    {
        return $entries->values()->chunkWhile(fn (array $entry, int $index, Collection $chunk) => $chunk->last()['period'] + 1 === $entry['period']
            && $chunk->last()['title'] === $entry['title']
            && $chunk->last()['teacher_id'] === $entry['teacher_id'])
            ->map(fn (Collection $chunk) => [
                'classes' => new Models([$chunk->first()['class']]),
                'entries' => $chunk->keyBy('key'),
                'periods' => $chunk->mapWithKeys(fn (array $entry) => [$entry['period'] => $entry['starts_at'] && $entry['ends_at']
                    ? $entry['starts_at'].'–'.$entry['ends_at'] : null])->all(),
                'from' => $chunk->first()['period'],
                'to' => $chunk->last()['period'],
                'time_label' => $chunk->first()['starts_at'] && $chunk->last()['ends_at']
                    ? $chunk->first()['starts_at'].'–'.$chunk->last()['ends_at'] : null,
                'title' => $chunk->first()['title'],
                'teacher_name' => $chunk->first()['teacher_name'],
            ])->values();
    }

    private function merge(Collection $same): array
    {
        return [
            'classes' => new Models($same->flatMap(fn (array $block) => $block['classes'])->all()),
            'entries' => $same->flatMap(fn (array $block) => $block['entries']->values())->keyBy('key'),
        ] + $same->first();
    }

    private function periodLabel(array $block): string
    {
        return 'Jam ke-'.$block['from'].($block['to'] > $block['from'] ? '–'.$block['to'] : '');
    }

    private function classesFor(User $user, string $date): Collection
    {
        if ($user->role === UserRole::Akademik) {
            return SchoolClass::where('officer_id', $user->id)->orderBy('name')->get();
        }
        $teacherId = $user->role === UserRole::Guru ? $user->teacher?->id : null;
        if ($teacherId === null) {
            return collect();
        }

        return SchoolClass::where(fn ($q) => $q
            ->whereIn('id', ClassSchedule::where('teacher_id', $teacherId)->select('class_id'))
            ->orWhereIn('id', AcademicDaySession::whereDate('session_date', $date)->where('teacher_id', $teacherId)->select('class_id'))
            ->orWhereIn('id', AcademicAttendanceSession::whereDate('attendance_date', $date)->where('teacher_id', $teacherId)->select('class_id')))
            ->orderBy('name')->get();
    }
}
