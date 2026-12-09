<?php

namespace App\Services;

use App\Enums\ActivityCategory;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceReport
{
    public function scopeFor(User $viewer): ?ActivityCategory
    {
        return match ($viewer->role) {
            UserRole::Akademik => ActivityCategory::Akademik,
            UserRole::Pengasuhan => ActivityCategory::Pengasuhan,
            default => null,
        };
    }

    public function baseQuery(User $viewer, array $filters, ?int $studentId = null): Builder
    {
        $scope = $this->scopeFor($viewer);
        $selected = isset($filters['category']) ? ActivityCategory::tryFrom($filters['category']) : null;
        abort_if($selected && $scope && $selected !== $scope, 403);
        $studentId ??= $filters['student_id'] ?? null;

        return DB::table('attendance_records as records')
            ->join('attendance_sessions as sessions', 'sessions.id', '=', 'records.attendance_session_id')
            ->join('activities', 'activities.id', '=', 'sessions.activity_id')
            ->join('attendance_statuses as statuses', 'statuses.id', '=', 'records.attendance_status_id')
            ->join('students', 'students.id', '=', 'records.student_id')
            ->whereBetween('sessions.attendance_date', [$filters['from'], $filters['to']])
            ->when($scope ?? $selected, fn (Builder $query, ActivityCategory $category) => $query->where('activities.category', $category->value))
            ->when($filters['group'] ?? null, fn (Builder $query, string $group) => $query->where('activities.group', $group))
            ->when($filters['activity_id'] ?? null, fn (Builder $query, int|string $id) => $query->where('activities.id', $id))
            ->when($studentId, fn (Builder $query, int|string $id) => $query->where('students.id', $id));
    }

    public function totals(Builder $base): Collection
    {
        return (clone $base)->select('activities.category', 'statuses.id as status_id', 'statuses.code', 'statuses.label')
            ->selectRaw('COUNT(*) AS total')->groupBy('activities.category', 'statuses.id', 'statuses.code', 'statuses.label')
            ->orderBy('statuses.id')->get()->groupBy('category');
    }

    public function detail(Builder $base): Builder
    {
        return (clone $base)->select('sessions.attendance_date', 'activities.category', 'activities.group', 'activities.name as activity', 'statuses.label as status_label')
            ->orderByDesc('sessions.attendance_date')->orderBy('activities.name')->orderBy('records.id');
    }

    public function activities(Builder $base): Collection
    {
        return (clone $base)->select('activities.id', 'activities.name', 'activities.category', 'activities.group')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('activities.id', 'activities.name', 'activities.category', 'activities.group')
            ->get();
    }

    public function perActivity(Builder $base, array $ids): Collection
    {
        return (clone $base)->whereIntegerInRaw('activities.id', $ids)->select('activities.id', 'statuses.code', 'statuses.label')
            ->selectRaw('COUNT(*) AS total')->groupBy('activities.id', 'statuses.code', 'statuses.label')
            ->orderBy('statuses.id')->get()->groupBy('id');
    }

    public function perStudent(Builder $base, array $ids): Collection
    {
        return (clone $base)->whereIntegerInRaw('students.id', $ids)->select('students.id', 'statuses.code', 'statuses.label')
            ->selectRaw('COUNT(*) AS total')->groupBy('students.id', 'statuses.code', 'statuses.label')
            ->orderBy('statuses.id')->get()->groupBy('id');
    }
}
