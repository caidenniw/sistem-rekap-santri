<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['session_date', 'class_id', 'period_number', 'subject_id', 'teacher_id', 'custom_label', 'starts_at', 'ends_at', 'is_cancelled'])]
class AcademicDaySession extends Model
{
    protected function casts(): array
    {
        return ['session_date' => 'date:Y-m-d', 'is_cancelled' => 'boolean'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
