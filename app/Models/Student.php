<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_number', 'name', 'class_id', 'is_active'])]
class Student extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function getClassLabelAttribute(): string
    {
        return $this->schoolClass?->name ?? 'Belum ada kelas';
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        if ($term !== '') {
            $query->where(fn (Builder $group) => $group
                ->where('student_number', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%'));
        }
    }
}
