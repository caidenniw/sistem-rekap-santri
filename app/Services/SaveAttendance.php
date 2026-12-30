<?php

namespace App\Services;

use App\Enums\ActivityCategory;
use App\Exceptions\AttendanceConflict;
use App\Models\Activity;
use App\Models\AttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAttendance
{
    public function save(User $actor, Activity $activity, string $date, int $revision, array $statuses, array $reasons): bool
    {
        return DB::transaction(function () use ($actor, $activity, $date, $revision, $statuses, $reasons): bool {
            // Lock the parent even when this activity/date does not have a session yet.
            $activity = Activity::whereKey($activity->id)->lockForUpdate()->firstOrFail();
            abort_unless($activity->category === ActivityCategory::forRole($actor->role) && $activity->group->value !== 'pbm', 404);
            $key = ['activity_id' => $activity->id, 'attendance_date' => $date];
            $session = AttendanceSession::where($key)->first();
            abort_if(! $session && ! $activity->is_active, 404);
            if ((int) ($session?->revision ?? 0) !== $revision) {
                throw new AttendanceConflict;
            }

            $ids = array_keys($statuses);
            $students = Student::whereIntegerInRaw('id', $ids)->orderBy('id')->sharedLock()->pluck('is_active', 'id');
            $options = AttendanceStatus::whereIntegerInRaw('id', array_filter($statuses, fn ($id) => $id !== null))
                ->orderBy('id')->sharedLock()->pluck('is_active', 'id');
            $records = $session?->records()->whereIntegerInRaw('student_id', $ids)->get()->keyBy('student_id');
            $changes = [];
            $errors = [];
            foreach ($statuses as $studentId => $new) {
                $old = $records?->get($studentId)?->attendance_status_id;
                $reason = $reasons[$studentId] ?? null;
                $field = 'statuses.'.$studentId;
                if (! $students->has($studentId) || ($old === null && (! $activity->is_active || ! $students[$studentId]))) {
                    $errors[$field] = 'Santri ini tidak dapat diisi pada kegiatan dan tanggal tersebut.';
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

            $session ??= AttendanceSession::create($key + ['revision' => 0]);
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
        });
    }
}
