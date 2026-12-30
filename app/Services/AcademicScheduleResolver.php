<?php

namespace App\Services;

use App\Enums\CalendarDayType;
use App\Models\AcademicCalendarDay;
use App\Models\AcademicDaySession;
use App\Models\ClassSchedule;
use App\Models\LessonPeriod;
use App\Models\SchoolClass;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun daftar sesi pelajaran efektif untuk satu kelas pada satu tanggal:
 * jadwal mingguan, ditimpa Kalender Akademik (libur / jadwal khusus + sesi tambahan/dihapus).
 *
 * Slot: period_number, starts_at, ends_at, subject_id, subject_name,
 *       teacher_id, teacher_name, custom_label, title.
 */
class AcademicScheduleResolver
{
    public function calendarDay(string $date): ?AcademicCalendarDay
    {
        return AcademicCalendarDay::whereDate('calendar_date', $date)->first();
    }

    public function isHoliday(string $date): bool
    {
        return $this->calendarDay($date)?->type === CalendarDayType::Holiday;
    }

    /** @return Collection<int, array<string, mixed>> slot terurut jam ke- */
    public function slotsFor(SchoolClass $class, string $date): Collection
    {
        $day = $this->calendarDay($date);
        if ($day?->type === CalendarDayType::Holiday) {
            return collect();
        }

        $isoWeekday = Carbon::parse($date)->isoWeekday(); // 1 Senin ... 7 Minggu
        $baseWeekday = $isoWeekday <= 6 ? $isoWeekday : null;
        if ($day?->type === CalendarDayType::Custom && $day->base_weekday !== null) {
            $baseWeekday = $day->base_weekday === 0 ? null : $day->base_weekday;
        }

        $periods = LessonPeriod::query()
            ->when($baseWeekday, fn ($q) => $q->where('weekday', $baseWeekday))
            ->get()->keyBy('period_number');

        $slots = collect();
        if ($baseWeekday !== null) {
            $schedules = ClassSchedule::with(['subject', 'teacher'])
                ->where('class_id', $class->id)->where('weekday', $baseWeekday)
                ->orderBy('period_number')->get();
            foreach ($schedules as $schedule) {
                $period = $periods->get($schedule->period_number);
                $slots->put($schedule->period_number, [
                    'period_number' => (int) $schedule->period_number,
                    'starts_at' => $period?->starts_at,
                    'ends_at' => $period?->ends_at,
                    'subject_id' => $schedule->subject_id,
                    'subject_name' => $schedule->subject?->name,
                    'teacher_id' => $schedule->teacher_id,
                    'teacher_name' => $schedule->teacher?->name,
                    'custom_label' => null,
                ]);
            }
        }

        if ($day?->type === CalendarDayType::Custom) {
            $overrides = AcademicDaySession::with(['subject', 'teacher'])
                ->whereDate('session_date', $date)->where('class_id', $class->id)
                ->orderBy('period_number')->get();
            foreach ($overrides as $override) {
                if ($override->is_cancelled) {
                    $slots->forget($override->period_number);

                    continue;
                }
                $existing = $slots->get($override->period_number, []);
                $period = $periods->get($override->period_number);
                $slots->put($override->period_number, [
                    'period_number' => (int) $override->period_number,
                    'starts_at' => $override->starts_at ?? $existing['starts_at'] ?? $period?->starts_at,
                    'ends_at' => $override->ends_at ?? $existing['ends_at'] ?? $period?->ends_at,
                    'subject_id' => $override->subject_id ?? ($override->custom_label ? null : ($existing['subject_id'] ?? null)),
                    'subject_name' => $override->subject?->name ?? ($override->custom_label ? null : ($existing['subject_name'] ?? null)),
                    'teacher_id' => $override->teacher_id ?? ($existing['teacher_id'] ?? null),
                    'teacher_name' => $override->teacher?->name ?? ($existing['teacher_name'] ?? null),
                    'custom_label' => $override->custom_label ?? ($existing['custom_label'] ?? null),
                ]);
            }
        }

        return $slots->sortKeys()->values()->map(function (array $slot): array {
            $slot['title'] = $slot['custom_label'] ?: ($slot['subject_name'] ?? 'Pelajaran');
            $slot['time_label'] = $slot['starts_at'] && $slot['ends_at']
                ? substr((string) $slot['starts_at'], 0, 5).'–'.substr((string) $slot['ends_at'], 0, 5)
                : null;

            return $slot;
        });
    }

    public function slotFor(SchoolClass $class, string $date, int $periodNumber): ?array
    {
        return $this->slotsFor($class, $date)->firstWhere('period_number', $periodNumber);
    }
}
