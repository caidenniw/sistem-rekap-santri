<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'officer_id', 'is_active'])]
class SchoolClass extends Model
{
    protected $table = 'school_classes';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'class_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class, 'class_id');
    }

    public function getOfficerLabelAttribute(): string
    {
        return $this->officer?->name ?? 'Belum ditugaskan';
    }
}
