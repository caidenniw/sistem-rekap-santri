<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use App\Http\Requests\MasterRequest;
use App\Models\Activity;
use App\Models\AttendanceSession;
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
            $name[] = $this->unique('activities', 'name', $record)->where('category', $category);
        }

        return [
            'name' => $name,
            'category' => $locked ? ['missing'] : ['required', Rule::enum(ActivityCategory::class)],
            'group' => $locked ? ['missing'] : ['required', Rule::enum(ActivityGroup::class)],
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
                throw ValidationException::withMessages(['category' => 'Kegiatan ini baru saja mendapat data presensi, jadi jenis dan bagiannya tidak bisa diubah lagi.']);
            }
            parent::persist($record, $data);
        });
    }

    protected function formOptions(?Model $record): array
    {
        return ['locked' => $record && $this->hasSessions($record)];
    }

    // Once attendance exists, moving an activity to the other team would move its history too.
    private function hasSessions(Model $record): bool
    {
        return AttendanceSession::where('activity_id', $record->id)->exists();
    }
}
