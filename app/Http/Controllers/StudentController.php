<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class StudentController extends MasterController
{
    protected string $model = Student::class;
    protected string $resource = 'santri';
    protected string $title = 'Data santri';
    protected array $columns = ['name' => 'Nama', 'student_number' => 'Kode santri', 'class_label' => 'Kelas'];
    protected array $searchColumns = ['name', 'student_number'];
    protected array $uniqueKeys = ['students_student_number_unique' => 'student_number'];

    protected function query(): Builder
    {
        return parent::query()->with('schoolClass:id,name');
    }

    protected function formOptions(?Model $record): array
    {
        return ['classes' => SchoolClass::where('is_active', true)
            ->when($record?->class_id, fn ($q) => $q->orWhere('id', $record->class_id))
            ->orderBy('name')->get()];
    }

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'class_id' => ['nullable', 'integer', Rule::exists('school_classes', 'id')],
            'student_number' => ['required', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                $message = $this->duplicateMessage(
                    Student::class, 'student_number', $value, $record, [],
                    'Kode santri sudah dipakai santri lain.',
                    'Kode santri sudah dipakai santri arsip. Buka filter "Arsip" di Data Santri lalu aktifkan kembali santri itu, atau gunakan kode lain.',
                );
                if ($message) {
                    $fail($message);
                }
            }],
        ];
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        return $created ? "Santri \"{$entry->name}\" ditambahkan." : "Data santri \"{$entry->name}\" diperbarui.";
    }

    protected function activeMessage(Model $entry): string
    {
        return $entry->is_active
            ? "Santri \"{$entry->name}\" diaktifkan kembali."
            : "Santri \"{$entry->name}\" diarsipkan. Riwayat dan rekapnya tetap tersimpan.";
    }
}
