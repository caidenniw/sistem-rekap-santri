<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use App\Http\Requests\ReportFilters;
use App\Models\Activity;
use App\Models\AttendanceStatus;
use App\Models\Student;
use App\Services\AttendanceReport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, AttendanceReport $report): View|Response
    {
        return $this->period($request, $report, false);
    }

    public function kegiatan(Request $request, AttendanceReport $report): View|Response
    {
        return $this->activityMatrix($request, $report, false);
    }

    public function students(Request $request, AttendanceReport $report): View|Response
    {
        return $this->studentList($request, $report, false);
    }

    public function student(Request $request, AttendanceReport $report, string $student): View|Response
    {
        return $this->studentDetail($request, $report, (int) $student, false);
    }

    public function print(Request $request, AttendanceReport $report): Response
    {
        $mode = $request->query('mode');
        $mode = is_string($mode) ? $mode : 'periode';

        return match ($mode) {
            'kegiatan' => $this->activityMatrix($request, $report, true),
            'santri' => $this->studentList($request, $report, true),
            'santri-detail' => $this->studentDetail($request, $report, (int) $request->query('student_id'), true),
            default => $this->period($request, $report, true),
        };
    }

    private function period(Request $request, AttendanceReport $report, bool $print): Response
    {
        $context = $this->filters($request);
        if ($context['errors']->any()) {
            return response()->view('reports.index', $context, 422);
        }

        return DB::transaction(function () use ($request, $report, $print, $context): Response {
            ['filters' => $filters, 'student' => $student] = $context;
            $base = $report->baseQuery($request->user(), $filters);
            $totals = $report->totals($base);
            $count = $this->count($totals);
            if ($student) {
                $query = $report->detail($base);
                $rows = $print ? $query->cursor() : $query->paginate(25)->appends($filters);
                $byActivity = collect();
            } else {
                $rows = $report->activities($base)
                    ->sortBy(fn ($row) => [ActivityGroup::from($row->group)->order(), $row->id])->values();
                $byActivity = $report->perActivity($base, $rows->pluck('id')->all());
            }

            return response()->view($print ? 'reports.print' : 'reports.index',
                $context + compact('totals', 'count', 'rows', 'byActivity') + ['mode' => 'periode']);
        });
    }

    private function activityMatrix(Request $request, AttendanceReport $report, bool $print): Response
    {
        $context = $this->filters($request);
        if ($context['errors']->any()) {
            return response()->view('reports.kegiatan', $context, 422);
        }

        return DB::transaction(function () use ($request, $report, $print, $context): Response {
            ['filters' => $filters] = $context;
            $base = $report->baseQuery($request->user(), $filters);
            $totals = $report->totals($base);
            $count = $this->count($totals);
            $activities = $this->scopedActivities($request, $filters);
            $counts = $report->perActivity($base, $activities->pluck('id')->all());
            $statuses = AttendanceStatus::orderBy('id')->get();

            return response()->view($print ? 'reports.print' : 'reports.kegiatan',
                $context + compact('totals', 'count', 'activities', 'counts', 'statuses') + ['mode' => 'kegiatan']);
        });
    }

    private function studentList(Request $request, AttendanceReport $report, bool $print): Response
    {
        $context = $this->filters($request);
        if ($context['errors']->any()) {
            return response()->view('reports.santri', $context, 422);
        }

        $q = $request->query('q');
        $q = is_string($q) ? mb_substr(trim($q), 0, 120) : '';

        return DB::transaction(function () use ($request, $report, $print, $context, $q): Response {
            ['filters' => $filters] = $context;
            $base = $report->baseQuery($request->user(), $filters);
            $totals = $report->totals($base);
            $count = $this->count($totals);

            $query = Student::search($q)->where(function ($group) use ($filters): void {
                $group->where('is_active', true)->orWhereIn('id', DB::table('attendance_records as records')
                    ->join('attendance_sessions as sessions', 'sessions.id', '=', 'records.attendance_session_id')
                    ->whereBetween('sessions.attendance_date', [$filters['from'], $filters['to']])
                    ->select('records.student_id'));
            })->orderBy('name')->orderBy('id');

            $students = $print ? $query->get() : $query->paginate(25)->appends($filters + ['q' => $q]);
            $ids = $students instanceof \Illuminate\Pagination\LengthAwarePaginator ? $students->getCollection()->modelKeys() : $students->modelKeys();
            $counts = $report->perStudent($base, $ids);
            $statuses = AttendanceStatus::orderBy('id')->get();

            return response()->view($print ? 'reports.print' : 'reports.santri',
                $context + compact('totals', 'count', 'students', 'counts', 'q', 'statuses') + ['mode' => 'santri']);
        });
    }

    private function studentDetail(Request $request, AttendanceReport $report, int $studentId, bool $print): Response
    {
        $student = Student::findOrFail($studentId);
        $context = $this->filters($request);
        $context['filters']['student_id'] = $student->id;
        $context['student'] = $student;
        if ($context['errors']->any()) {
            return response()->view('reports.index', $context, 422);
        }

        return DB::transaction(function () use ($request, $report, $student, $print, $context): Response {
            ['filters' => $filters] = $context;
            $base = $report->baseQuery($request->user(), $filters, $student->id);
            $totals = $report->totals($base);
            $count = $this->count($totals);
            $query = $report->detail($base);
            $rows = $print ? $query->cursor() : $query->paginate(25)->appends($filters);

            return response()->view($print ? 'reports.print' : 'reports.santri-detail',
                $context + compact('totals', 'count', 'rows') + ['mode' => 'santri-detail']);
        });
    }

    private function scopedActivities(Request $request, array $filters): Collection
    {
        $scope = ActivityCategory::forRole($request->user()->role);

        return Activity::query()
            ->when($scope, fn ($query, ActivityCategory $category) => $query->where('category', $category->value))
            ->when($filters['group'] ?? null, fn ($query, string $group) => $query->where('group', $group))
            ->when($filters['activity_id'] ?? null, fn ($query, int|string $id) => $query->where('id', $id))
            ->get()
            ->sortBy(fn (Activity $activity) => [$activity->group->order(), $activity->id])
            ->values();
    }

    private function filters(Request $request): array
    {
        $scope = ActivityCategory::forRole($request->user()->role);
        $validator = ReportFilters::validate($request);
        $errors = $validator->errors();
        $input = $validator->getData();
        $chosenCategory = is_string($input['category'] ?? null) ? ActivityCategory::tryFrom($input['category']) : null;
        $chosenGroup = is_string($input['group'] ?? null) ? ActivityGroup::tryFrom($input['group']) : null;
        abort_if($chosenCategory && $scope && $chosenCategory !== $scope, 403);
        $activity = null;
        $student = null;
        if ($errors->isEmpty()) {
            if ($input['activity_id'] ?? null) {
                $activity = Activity::find($input['activity_id']);
                abort_if($activity && $scope && $activity->category !== $scope, 403);
                if (! $activity || ($chosenCategory && $activity->category !== $chosenCategory) || ($chosenGroup && $activity->group !== $chosenGroup)) {
                    $errors->add('activity_id', 'Pilih kegiatan yang sesuai dengan filter.');
                }
            }
            if ($input['student_id'] ?? null) {
                $student = Student::find($input['student_id']);
                if (! $student) {
                    $errors->add('student_id', 'Santri tidak ditemukan.');
                }
            }
        }
        $categories = $scope ? [$scope] : ActivityCategory::cases();
        $activities = Activity::query()->when($scope, fn ($query, ActivityCategory $category) => $query->where('category', $category->value))
            ->get()->sortBy(fn (Activity $activity) => [$activity->group->order(), $activity->id])->values();
        $groups = $activities->pluck('group')->unique()->sortBy(fn (ActivityGroup $group) => $group->order())->values()->all();
        $filters = array_filter($input, fn ($value) => is_scalar($value) && $value !== '');
        $errors = (new \Illuminate\Support\ViewErrorBag)->put('default', $errors);

        return compact('filters', 'student', 'activity', 'categories', 'groups', 'activities', 'errors');
    }

    private function count(Collection $totals): int
    {
        return $totals->sum(fn ($group) => $group->sum('total'));
    }
}
