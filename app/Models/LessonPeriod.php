<?php

namespace App\Models;

use App\Enums\Weekday;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['weekday', 'period_number', 'starts_at', 'ends_at'])]
class LessonPeriod extends Model
{
    protected function casts(): array
    {
        return ['weekday' => Weekday::class];
    }

    public function timeLabel(): string
    {
        return substr((string) $this->starts_at, 0, 5).'–'.substr((string) $this->ends_at, 0, 5);
    }
}
