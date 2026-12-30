<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['student_id', 'attendance_status_id', 'recorded_by', 'updated_by'])]
class AcademicAttendanceRecord extends Model
{
    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicAttendanceSession::class, 'academic_attendance_session_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(AttendanceStatus::class, 'attendance_status_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(AcademicAttendanceChange::class);
    }
}
