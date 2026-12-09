<?php

namespace App\Models;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'category', 'group', 'is_active'])]
class Activity extends Model
{
    protected function casts(): array
    {
        return [
            'category' => ActivityCategory::class,
            'group' => ActivityGroup::class,
            'is_active' => 'boolean',
        ];
    }

    public function scopeForCategory(Builder $query, ActivityCategory $category): void
    {
        $query->where('category', $category->value);
    }
}
