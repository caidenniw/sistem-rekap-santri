<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Models\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AttendanceStatusController extends MasterController
{
    protected string $model = AttendanceStatus::class;
    protected string $resource = 'status';
    protected string $title = 'Status kehadiran';
    protected array $columns = ['label' => 'Nama status', 'code' => 'Kode'];
    protected array $uniqueKeys = ['attendance_statuses_code_unique' => 'code'];

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        $code = ['bail', 'required', 'string', 'max:24', 'regex:/\A[A-Z0-9_]+\z/', $this->unique('attendance_statuses', 'code', $record)];

        return [
            'code' => $record ? ['missing'] : $code,
            'label' => ['required', 'string', 'max:60'],
        ];
    }

    protected function setActive(Model $entry, bool $active): void
    {
        // The roster's "Isi Hadir" shortcut depends on the HADIR status.
        if (! $active && $entry->code === 'HADIR') {
            throw ValidationException::withMessages(['is_active' => 'Status HADIR dipakai untuk pengisian cepat presensi dan tidak bisa diarsipkan.']);
        }
        parent::setActive($entry, $active);
    }
}
