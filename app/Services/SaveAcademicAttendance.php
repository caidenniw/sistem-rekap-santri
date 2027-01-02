<?php

namespace App\Services;

use App\Exceptions\AttendanceConflict;
use App\Models\AcademicAttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan satu lembar presensi (beberapa jam dan/atau kelas gabungan) sekaligus: semua atau tidak sama sekali.
 * Tiap kelas + tanggal + jam ke- tetap menjadi sesi sendiri, mengikuti pola SaveAttendance:
 * revision lock, alasan perubahan wajib, dan riwayat perubahan.
 */
class SaveAcademicAttendance
{
    public function __construct(private AcademicScheduleResolver $resolver, private TeachingBlocks $blocks) {}

    /** @param array<string, array{class_id: int, period: int, revision: int, statuses: array, reasons: array}> $sheets */
    public function save(User $actor, string $date, array $sheets): bool
    {
        return DB::transaction(function () use ($actor, $date, $sheets): bool {
            // Semua kelas dikunci sebelum membaca sesi: urutan tetap mencegah deadlock, dan snapshot
            // transaksi baru terbentuk setelah kunci didapat sehingga revision yang dibaca pasti terbaru.
            $classes = SchoolClass::whereIntegerInRaw('id', array_unique(array_column($sheets, 'class_id')))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $changed = false;
            $errors = [];
            foreach ($sheets as $key => $sheet) {
                $class = $classes->get($sheet['class_id']) ?? abort(404);
                try {
                    $changed = $this->saveSession($actor, $class, $date, $sheet) || $changed;
                } catch (ValidationException $invalid) {
                    foreach ($invalid->errors() as $field => $messages) {
                        [$group, $studentId] = explode('.', $field);
                        $errors[$group.'.'.($group === 'reasons' ? $class->id : $key).'.'.$studentId] = $messages;
                    }
                }
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            return $changed;
        });
    }

    private function saveSession(User $actor, SchoolClass $class, string $date, array $sheet): bool
    {
        ['period' => $period, 'revision' => $revision, 'statuses' => $statuses, 'reasons' => $reasons] = $sheet;
        $key = ['class_id' => $class->id, 'attendance_date' => $date, 'period_number' => $period];
        $session = AcademicAttendanceSession::where($key)->first();
        $slot = $session?->teacher_id === null ? $this->resolver->slotFor($class, $date, $period) : null;
        abort_unless($session || ($class->is_active && $slot), 404);
        abort_unless($this->blocks->canRecord($actor, $class, $session?->teacher_id ?? $slot['teacher_id'] ?? null), 404);
        if ((int) ($session?->revision ?? 0) !== $revision) {
            throw new AttendanceConflict;
        }

        $ids = array_keys($statuses);
        $students = Student::whereIntegerInRaw('id', $ids)->orderBy('id')->sharedLock()
            ->get(['id', 'class_id', 'is_active'])->keyBy('id');
        $options = AttendanceStatus::whereIntegerInRaw('id', array_filter($statuses, fn ($id) => $id !== null))
            ->orderBy('id')->sharedLock()->pluck('is_active', 'id');
        $records = $session?->records()->whereIntegerInRaw('student_id', $ids)->get()->keyBy('student_id');
        $changes = [];
        $errors = [];
        foreach ($statuses as $studentId => $new) {
            $old = $records?->get($studentId)?->attendance_status_id;
            $reason = $reasons[$studentId] ?? null;
            $field = 'statuses.'.$studentId;
            $student = $students->get($studentId);
            if (! $student || ($old === null && ((int) $student->class_id !== (int) $class->id || ! $student->is_active))) {
                $errors[$field] = 'Santri ini bukan anggota kelas tersebut atau sudah diarsipkan.';
            } elseif ($new === null && $old !== null) {
                $errors[$field] = 'Status yang sudah tersimpan tidak dapat dikosongkan.';
            } elseif ($new !== null && (int) $new !== $old && ! $options->get($new)) {
                $errors[$field] = 'Status yang dipilih tidak tersedia atau sudah diarsipkan.';
            } elseif ($new !== null && (int) $new !== $old) {
                if ($old !== null && ($reason === null || $reason === '')) {
                    $errors['reasons.'.$studentId] = 'Alasan perubahan wajib diisi.';
                } else {
                    $changes[$studentId] = [$old, (int) $new, $old === null ? null : $reason];
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        if ($changes === []) {
            return false;
        }

        $session ??= AcademicAttendanceSession::create($key + [
            'subject_id' => $slot['subject_id'],
            'teacher_id' => $slot['teacher_id'],
            'subject_name' => $slot['subject_name'],
            'teacher_name' => $slot['teacher_name'],
            'custom_label' => $slot['custom_label'],
            'starts_at' => $slot['starts_at'],
            'ends_at' => $slot['ends_at'],
            'revision' => 0,
        ]);
        foreach ($changes as $studentId => [$old, $new, $reason]) {
            $entry = $records?->get($studentId);
            $values = ['attendance_status_id' => $new, 'updated_by' => $actor->id];
            if ($entry) {
                $entry->update($values);
            } else {
                $entry = $session->records()->create($values + ['student_id' => $studentId, 'recorded_by' => $actor->id]);
            }
            $entry->changes()->create(['from_status_id' => $old, 'to_status_id' => $new, 'changed_by' => $actor->id, 'reason' => $reason, 'created_at' => now()]);
        }
        $session->increment('revision');

        return true;
    }
}
