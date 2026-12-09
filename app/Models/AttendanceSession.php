<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['activity_id', 'attendance_date', 'revision'])]
class AttendanceSession extends Model
{
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }
}
