<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Models\Teacher;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TeacherController extends MasterController
{
    protected string $model = Teacher::class;

    protected string $resource = 'guru';

    protected string $title = 'Guru';

    protected array $columns = ['name' => 'Nama guru', 'code' => 'Kode/NIP', 'account_label' => 'Akun masuk'];

    protected array $searchColumns = ['name', 'code'];

    protected array $uniqueKeys = ['teachers_code_unique' => 'code'];

    protected function query(): Builder
    {
        return parent::query()->with('user:id,email');
    }

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                if ($value === null || $value === '') {
                    return;
                }
                $message = $this->duplicateMessage(
                    Teacher::class, 'code', $value, $record, [],
                    'Kode/NIP sudah dipakai guru lain.',
                    'Kode/NIP sudah dipakai guru arsip. Aktifkan kembali guru itu atau gunakan kode lain.',
                );
                if ($message) {
                    $fail($message);
                }
            }],
        ];
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        return $created ? "Guru \"{$entry->name}\" ditambahkan. Buat akun masuknya lewat Data Pengguna dengan peran Guru." : "Data guru \"{$entry->name}\" diperbarui.";
    }
}
