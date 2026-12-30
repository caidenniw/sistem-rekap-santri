<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use App\Http\Requests\MasterRequest;
use App\Models\Activity;
use App\Models\AttendanceSession;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityController extends MasterController
{
    protected string $model = Activity::class;
    protected string $resource = 'kegiatan';
    protected string $title = 'Kegiatan';
    protected array $columns = ['name' => 'Nama kegiatan', 'group' => 'Jenis', 'category' => 'Dicatat oleh'];
    protected array $uniqueKeys = ['activities_category_name_unique' => 'name'];

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        $locked = $record && $this->hasSessions($record);
        $category = $locked ? $record->category->value : $request->input('category');
        $name = ['bail', 'required', 'string', 'max:100'];
        if (is_string($category)) {
            $name[] = function (string $attribute, mixed $value, Closure $fail) use ($record, $category): void {
                $message = $this->duplicateMessage(
                    Activity::class, 'name', $value, $record, ['category' => $category],
                    'Nama kegiatan sudah dipakai kegiatan aktif pada bagian yang sama.',
                    'Nama kegiatan sudah ada di arsip pada bagian yang sama. Buka filter "Arsip" di Data Kegiatan lalu aktifkan kembali kegiatan itu, atau gunakan nama lain.',
                );
                if ($message) {
                    $fail($message);
                }
            };
        }

        return [
            'name' => $name,
            'category' => $locked ? ['missing'] : ['required', Rule::enum(ActivityCategory::class)],
            'group' => $locked ? ['missing'] : ['required', Rule::enum(ActivityGroup::class)->except(ActivityGroup::Pbm)],
        ];
    }

    protected function persist(Model $record, array $data): void
    {
        if (! $record->exists || ! array_intersect_key($data, ['category' => 1, 'group' => 1])) {
            parent::persist($record, $data);

            return;
        }
        // Same row lock SaveAttendance takes, so the first session cannot slip in between check and save.
        DB::transaction(function () use ($record, $data): void {
            Activity::whereKey($record->id)->lockForUpdate()->first();
            if ($this->hasSessions($record) && ($data['category'] !== $record->category->value || $data['group'] !== $record->group->value)) {
                throw ValidationException::withMessages(['category' => 'Kegiatan ini baru saja mendapat data presensi, sehingga jenis dan bagiannya tidak dapat diubah lagi. Muat ulang halaman.']);
            }
            parent::persist($record, $data);
        });
    }

    protected function formOptions(?Model $record): array
    {
        return ['locked' => $record && $this->hasSessions($record)];
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        $message = $created ? "Kegiatan \"{$entry->name}\" ditambahkan." : "Kegiatan \"{$entry->name}\" diperbarui.";
        if ($created) {
            $message .= " {$entry->category->recorder()} dapat mencatatnya di menu Presensi.";
        } elseif ($entry->wasChanged('category')) {
            $message .= " Kini {$entry->category->recorder()} dapat mencatatnya di menu Presensi.";
        }

        return $message;
    }

    protected function activeMessage(Model $entry): string
    {
        return $entry->is_active
            ? "Kegiatan \"{$entry->name}\" diaktifkan kembali."
            : "Kegiatan \"{$entry->name}\" diarsipkan. Data presensinya tetap tersimpan.";
    }

    // Once attendance exists, moving an activity to the other team would move its history too.
    private function hasSessions(Model $record): bool
    {
        return AttendanceSession::where('activity_id', $record->id)->exists();
    }
}
