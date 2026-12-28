<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Models\AttendanceStatus;
use Closure;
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
        $code = ['bail', 'required', 'string', 'max:24', 'regex:/\A[A-Z0-9_]+\z/', function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $message = $this->duplicateMessage(
                AttendanceStatus::class, 'code', $value, $record, [],
                'Kode status sudah dipakai status lain.',
                'Kode status sudah ada di arsip. Buka filter "Arsip" di Status Kehadiran lalu aktifkan kembali status itu, atau gunakan kode lain.',
            );
            if ($message) {
                $fail($message);
            }
        }];

        return [
            'code' => $record ? ['missing'] : $code,
            'label' => ['required', 'string', 'max:60'],
        ];
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        return $created ? "Status \"{$entry->label}\" ditambahkan." : "Status \"{$entry->label}\" diperbarui.";
    }

    protected function activeMessage(Model $entry): string
    {
        return $entry->is_active
            ? "Status \"{$entry->label}\" diaktifkan kembali."
            : "Status \"{$entry->label}\" diarsipkan. Data lama dengan status ini tetap tersimpan.";
    }

    protected function setActive(Model $entry, bool $active): void
    {
        // The roster's "Isi Hadir" shortcut depends on the HADIR status.
        if (! $active && $entry->code === 'HADIR') {
            throw ValidationException::withMessages(['is_active' => 'Status HADIR dipakai untuk tombol Isi Hadir dan tidak dapat diarsipkan.']);
        }
        parent::setActive($entry, $active);
    }
}
