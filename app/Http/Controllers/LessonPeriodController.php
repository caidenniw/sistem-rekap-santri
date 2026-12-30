<?php

namespace App\Http\Controllers;

use App\Enums\Weekday;
use App\Models\ClassSchedule;
use App\Models\LessonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LessonPeriodController extends Controller
{
    public function index(): View
    {
        $periods = LessonPeriod::orderBy('weekday')->orderBy('period_number')->get()->groupBy(fn ($p) => $p->weekday->value);

        return view('academic.periods.index', compact('periods'));
    }

    public function create(Request $request): View
    {
        $weekday = (int) $request->query('weekday', 1);

        return view('academic.periods.form', ['record' => null, 'weekday' => in_array($weekday, range(1, 6), true) ? $weekday : 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        LessonPeriod::create($data);

        return redirect()->route('jam-pelajaran.index')->with('status', 'Jam pelajaran tersimpan.');
    }

    public function edit(string $record): View
    {
        $period = LessonPeriod::findOrFail($record);

        return view('academic.periods.form', ['record' => $period, 'weekday' => $period->weekday->value]);
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $period = LessonPeriod::findOrFail($record);
        $period->update($this->validated($request, $period));

        return redirect()->route('jam-pelajaran.index')->with('status', 'Jam pelajaran diperbarui.');
    }

    public function destroy(string $record): RedirectResponse
    {
        $period = LessonPeriod::findOrFail($record);
        if (ClassSchedule::where('weekday', $period->weekday->value)->where('period_number', $period->period_number)->exists()) {
            throw ValidationException::withMessages(['period' => 'Jam ini masih dipakai jadwal pelajaran. Hapus atau ubah jadwalnya dulu.']);
        }
        $period->delete();

        return redirect()->route('jam-pelajaran.index')->with('status', 'Jam pelajaran dihapus.');
    }

    private function validated(Request $request, ?LessonPeriod $record): array
    {
        $data = $request->validate([
            'weekday' => ['required', Rule::enum(Weekday::class)],
            'period_number' => ['required', 'integer', 'min:1', 'max:20'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ], ['ends_at.after' => 'Jam selesai harus setelah jam mulai.']);
        $duplicate = LessonPeriod::where('weekday', $data['weekday'])->where('period_number', $data['period_number'])
            ->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['period_number' => 'Jam ke-'.$data['period_number'].' pada hari itu sudah ada.']);
        }

        return $data;
    }
}
