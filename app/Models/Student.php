<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['student_number', 'name', 'is_active'])]
class Student extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        if ($term !== '') {
            $query->where(fn (Builder $group) => $group
                ->where('student_number', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%'));
        }
    }
}
