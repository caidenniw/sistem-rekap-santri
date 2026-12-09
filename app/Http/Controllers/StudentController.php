<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;

class StudentController extends MasterController
{
    protected string $model = Student::class;
    protected string $resource = 'santri';
    protected string $title = 'Data santri';
    protected array $columns = ['name' => 'Nama', 'student_number' => 'Kode santri'];
    protected array $uniqueKeys = ['students_student_number_unique' => 'student_number'];

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'student_number' => ['required', 'string', 'max:32', $this->unique('students', 'student_number', $record)],
        ];
    }
}
