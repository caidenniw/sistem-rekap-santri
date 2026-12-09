<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'label', 'is_active'])]
class AttendanceStatus extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
