<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Models\SchoolClass;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SchoolClassController extends MasterController
{
    protected string $model = SchoolClass::class;

    protected string $resource = 'kelas';

    protected string $title = 'Kelas';

    protected array $columns = ['name' => 'Nama kelas', 'officer_label' => 'Petugas akademik'];

    protected array $searchColumns = ['name'];

    protected array $uniqueKeys = ['school_classes_name_unique' => 'name'];

    protected function query(): Builder
    {
        return parent::query()->with('officer:id,name');
    }

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:60', function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                $message = $this->duplicateMessage(
                    SchoolClass::class, 'name', $value, $record, [],
                    'Nama kelas sudah dipakai kelas lain.',
                    'Nama kelas sudah ada di arsip. Buka filter "Arsip" di Data Kelas lalu aktifkan kembali kelas itu, atau gunakan nama lain.',
                );
                if ($message) {
                    $fail($message);
                }
            }],
        ];
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        return $created ? "Kelas \"{$entry->name}\" ditambahkan. Tugaskan ke petugas akademik lewat Data Pengguna." : "Data kelas \"{$entry->name}\" diperbarui.";
    }

    protected function activeMessage(Model $entry): string
    {
        return $entry->is_active
            ? "Kelas \"{$entry->name}\" diaktifkan kembali."
            : "Kelas \"{$entry->name}\" diarsipkan. Jadwal dan riwayat presensinya tetap tersimpan.";
    }
}
