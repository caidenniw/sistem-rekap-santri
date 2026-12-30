<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Models\Subject;
use Closure;
use Illuminate\Database\Eloquent\Model;

class SubjectController extends MasterController
{
    protected string $model = Subject::class;

    protected string $resource = 'mapel';

    protected string $title = 'Mata Pelajaran';

    protected array $columns = ['name' => 'Nama mata pelajaran', 'code' => 'Kode'];

    protected array $uniqueKeys = ['subjects_code_unique' => 'code'];

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                $message = $this->duplicateMessage(
                    Subject::class, 'code', $value, $record, [],
                    'Kode mata pelajaran sudah dipakai.',
                    'Kode mata pelajaran sudah ada di arsip. Aktifkan kembali mata pelajaran itu atau gunakan kode lain.',
                );
                if ($message) {
                    $fail($message);
                }
            }],
        ];
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        return $created ? "Mata pelajaran \"{$entry->name}\" ditambahkan." : "Data mata pelajaran \"{$entry->name}\" diperbarui.";
    }
}
