<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Exceptions\AttendanceConflict;
use App\Models\Activity;
use App\Models\AttendanceSession;
use App\Models\AttendanceStatus;
use App\Models\Student;
use App\Services\SaveAttendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private const PER_PAGE = 100;

    public function index(Request $request): View|RedirectResponse
    {
        $query = $this->activities($request);
        $category = ActivityCategory::forRole($request->user()->role);
        $today = today()->toDateString();
        if ($request->hasAny(['activity_id', 'date'])) {
            $request->merge(['date' => $request->input('date') ?: $today]);
            try {
                $data = $request->validate([
                    'activity_id' => ['required', 'integer', 'min:1'],
                    'date' => $this->dateRules($today),
                ]);
            } catch (ValidationException $invalid) {
                throw $invalid->redirectTo(route('presensi.index'));
            }
            $query->findOrFail($data['activity_id']);

            return redirect()->route('presensi.show', ['activity' => $data['activity_id'], 'date' => $data['date']]);
        }
        $activities = $this->ordered($query->where(fn (Builder $q) => $q->where('is_active', true)
            ->orWhereIn('id', AttendanceSession::select('activity_id'))));

        return view('attendance.index', compact('activities', 'category', 'today'));
    }

    public function show(Request $request, string $activity, string $date): View
    {
        [$activity, $session] = $this->context($request, $activity, $date);
        $filters = $this->filters($request);
        $savedIds = $session?->records()->select('student_id');
        $students = Student::search($filters['q'])->where(function (Builder $q) use ($activity, $savedIds): void {
            if ($activity->is_active) {
                $q->where('is_active', true);
            }
            if ($savedIds) {
                $q->orWhereIn('id', $savedIds);
            }
        })->orderBy('name')->orderBy('id')->paginate(self::PER_PAGE)->appends(['q' => $filters['q']]);
        $ids = $students->getCollection()->modelKeys();
        $records = $session?->records()->whereIntegerInRaw('student_id', $ids)->with('status')->get()->keyBy('student_id') ?? collect();
        $statuses = AttendanceStatus::where('is_active', true)->orderByRaw("code = 'HADIR' desc")->orderBy('id')->get();
        $sessionTotal = $session?->records()->count() ?? 0;
        $hadir = $statuses->firstWhere('code', 'HADIR');
        $params = ['activity' => $activity->id, 'date' => $date] + $filters;

        return view('attendance.show', compact('activity', 'session', 'date', 'students', 'records', 'statuses', 'hadir', 'params', 'filters', 'sessionTotal'));
    }

    public function save(Request $request, string $activity, string $date, SaveAttendance $writer): RedirectResponse|Response
    {
        [$activity] = $this->context($request, $activity, $date);
        $params = ['activity' => $activity->id, 'date' => $date] + $this->filters($request);
        $returnTo = route('presensi.show', $params);
        try {
            $data = $request->validate([
                'revision' => ['required', 'integer', 'min:0'],
                'statuses' => ['required', 'array', 'max:'.self::PER_PAGE],
                'statuses.*' => ['nullable', 'integer', 'min:1'],
                'reasons' => ['sometimes', 'array', 'max:'.self::PER_PAGE],
                'reasons.*' => ['nullable', 'string', 'max:255'],
            ]);
            foreach (array_keys($data['statuses']) as $id) {
                if (! is_int($id) || $id < 1) {
                    throw ValidationException::withMessages(['statuses' => 'Data santri tidak valid.']);
                }
            }
            $reasons = $data['reasons'] ?? [];
            if (array_diff_key($reasons, $data['statuses'])) {
                throw ValidationException::withMessages(['reasons' => 'Alasan perubahan tidak sesuai dengan data santri.']);
            }
            $changed = $writer->save($request->user(), $activity, $date, (int) $data['revision'], $data['statuses'], $reasons);
        } catch (ValidationException $invalid) {
            throw $invalid->redirectTo($returnTo);
        } catch (AttendanceConflict $conflict) {
            $latest = AttendanceSession::where('activity_id', $activity->id)->where('attendance_date', $date)->first();
            $statusLabels = AttendanceStatus::pluck('label', 'id');
            $latestRecords = $latest?->records()->get()->keyBy('student_id') ?? collect();
            $studentNames = Student::whereIntegerInRaw('id', array_map('intval', array_keys($data['statuses'])))->pluck('name', 'id');
            $attempted = [];
            foreach ($data['statuses'] as $studentId => $statusId) {
                $savedId = $latestRecords->get($studentId)?->attendance_status_id;
                if ($statusId === null || (int) $statusId === (int) $savedId) {
                    continue;
                }
                $attempted[] = [
                    'student_id' => (int) $studentId,
                    'name' => $studentNames[$studentId] ?? 'Santri #'.$studentId,
                    'from' => $savedId ? ($statusLabels[$savedId] ?? 'Status #'.$savedId) : 'Belum diisi',
                    'to' => $statusLabels[$statusId] ?? 'Status #'.$statusId,
                    'reason' => is_string($reasons[$studentId] ?? null) ? $reasons[$studentId] : null,
                    'needs_reason' => $savedId !== null,
                ];
            }

            // Blank rows stay untouched on retry; only rows the officer actually chose are resubmitted.
            $chosen = array_filter($data['statuses'], fn ($statusId) => $statusId !== null && $statusId !== '');

            return response()->view('attendance.conflict', [
                'message' => $conflict->getMessage(),
                'params' => $params,
                'attempted' => $attempted,
                'latestRevision' => (int) ($latest?->revision ?? 0),
                'payload' => ['statuses' => $chosen, 'reasons' => array_intersect_key($reasons, $chosen)],
                'reloadUrl' => $returnTo,
                'saveUrl' => route('presensi.save', $params),
            ], 409);
        }

        return redirect()->to($returnTo)->with('status', $changed ? 'Presensi tersimpan.' : 'Tidak ada perubahan.');
    }

    public function history(Request $request, string $activity, string $date, string $student): View
    {
        [$activity, $session] = $this->context($request, $activity, $date);
        abort_unless($session, 404);
        $record = $session->records()->where('student_id', $student)->with('student')->firstOrFail();
        $query = $this->filters($request);
        $listPage = $request->query('presensi_page');
        $back = ['activity' => $activity, 'date' => $date, 'q' => $query['q'], 'page' => max(1, (int) (is_scalar($listPage) ? $listPage : 1))];
        $changes = $record->changes()->with(['fromStatus:id,label', 'toStatus:id,label', 'actor:id,name'])->orderByDesc('id')->paginate(25)
            ->appends(['q' => $back['q'], 'presensi_page' => $back['page']]);

        return view('attendance.history', compact('activity', 'record', 'date', 'changes', 'back'));
    }

    private function activities(Request $request): Builder
    {
        // PBM diganti presensi pelajaran berbasis kelas; kegiatan PBM lama tidak diisi lagi.
        return Activity::where('category', ActivityCategory::forRole($request->user()->role)?->value)->where('group', '!=', 'pbm');
    }

    private function ordered(Builder $query)
    {
        return $query->get()->sortBy(fn (Activity $activity) => [$activity->group->order(), $activity->id])->values();
    }

    private function context(Request $request, string $id, string $date): array
    {
        $valid = validator(['date' => $date], ['date' => $this->dateRules(today()->toDateString())]);
        abort_if($valid->fails(), 422, 'Gunakan tanggal yang sah dan tidak melewati hari ini.');
        $activity = $this->activities($request)->findOrFail($id);
        $session = AttendanceSession::where('activity_id', $activity->id)->where('attendance_date', $date)->first();
        abort_if(! $activity->is_active && ! $session, 404);

        return [$activity, $session];
    }

    private function dateRules(string $today): array
    {
        return ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.$today];
    }

    private function filters(Request $request): array
    {
        $q = $request->query('q');
        $page = $request->query('page');

        return ['q' => is_string($q) ? mb_substr(trim($q), 0, 120) : '', 'page' => max(1, (int) (is_scalar($page) ? $page : 1))];
    }
}
