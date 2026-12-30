<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['class_id', 'attendance_date', 'period_number', 'subject_id', 'teacher_id', 'subject_name', 'teacher_name', 'custom_label', 'starts_at', 'ends_at', 'revision'])]
class AcademicAttendanceSession extends Model
{
    protected function casts(): array
    {
        return ['attendance_date' => 'date:Y-m-d'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(AcademicAttendanceRecord::class);
    }

    public function title(): string
    {
        return $this->custom_label ?: ($this->subject_name ?? 'Pelajaran');
    }
}
