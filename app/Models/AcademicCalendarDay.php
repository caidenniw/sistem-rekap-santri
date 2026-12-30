<?php

namespace App\Models;

use App\Enums\CalendarDayType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['calendar_date', 'type', 'base_weekday', 'note'])]
class AcademicCalendarDay extends Model
{
    protected function casts(): array
    {
        return [
            'calendar_date' => 'date:Y-m-d',
            'type' => CalendarDayType::class,
            'base_weekday' => 'integer',
        ];
    }
}
