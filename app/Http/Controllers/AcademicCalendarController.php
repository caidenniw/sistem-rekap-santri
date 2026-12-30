<?php

namespace App\Http\Controllers;

use App\Enums\CalendarDayType;
use App\Models\AcademicCalendarDay;
use App\Models\AcademicDaySession;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AcademicCalendarController extends Controller
{
    public function index(): View
    {
        $days = AcademicCalendarDay::orderByDesc('calendar_date')->paginate(25);

        return view('academic.calendar.index', compact('days'));
    }

    public function create(): View
    {
        return view('academic.calendar.form', ['record' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $day = AcademicCalendarDay::create($this->validated($request, null));

        return redirect()->route('kalender-akademik.show', $day)->with('status', 'Kalender akademik tersimpan.');
    }

    public function show(string $record): View
    {
        $day = AcademicCalendarDay::findOrFail($record);
        $sessions = AcademicDaySession::with(['schoolClass', 'subject', 'teacher'])
            ->whereDate('session_date', $day->calendar_date->toDateString())
            ->orderBy('class_id')->orderBy('period_number')->get();

        return view('academic.calendar.show', [
            'day' => $day,
            'sessions' => $sessions,
            'classes' => SchoolClass::where('is_active', true)->orderBy('name')->get(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'teachers' => Teacher::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function edit(string $record): View
    {
        return view('academic.calendar.form', ['record' => AcademicCalendarDay::findOrFail($record)]);
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        $day = AcademicCalendarDay::findOrFail($record);
        $oldDate = $day->calendar_date->toDateString();
        $day->update($this->validated($request, $day));
        if ($day->calendar_date->toDateString() !== $oldDate) {
            AcademicDaySession::whereDate('session_date', $oldDate)
                ->update(['session_date' => $day->calendar_date->toDateString()]);
        }

        return redirect()->route('kalender-akademik.show', $day)->with('status', 'Kalender akademik diperbarui.');
    }

    public function destroy(string $record): RedirectResponse
    {
        $day = AcademicCalendarDay::findOrFail($record);
        AcademicDaySession::whereDate('session_date', $day->calendar_date->toDateString())->delete();
        $day->delete();

        return redirect()->route('kalender-akademik.index')->with('status', 'Tanggal kembali mengikuti jadwal mingguan biasa.');
    }

    /** Tambah/ubah/hapus sesi satu kelas pada tanggal jadwal khusus. */
    public function storeSession(Request $request, string $record): RedirectResponse
    {
        $day = AcademicCalendarDay::findOrFail($record);
        abort_unless($day->type === CalendarDayType::Custom, 404);
        $data = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('is_active', true)],
            'period_number' => ['required', 'integer', 'min:1', 'max:20'],
            'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('is_active', true)],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('is_active', true)],
            'custom_label' => ['nullable', 'string', 'max:120'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i'],
            'is_cancelled' => ['sometimes', 'boolean'],
        ]);
        $data['is_cancelled'] = $request->boolean('is_cancelled');
        if (! $data['is_cancelled'] && empty($data['subject_id']) && empty(trim((string) ($data['custom_label'] ?? '')))) {
            throw ValidationException::withMessages(['subject_id' => 'Pilih mata pelajaran atau isi nama kegiatan bebas, atau centang "Sesi ditiadakan".']);
        }
        if (! empty($data['starts_at']) && ! empty($data['ends_at']) && $data['ends_at'] <= $data['starts_at']) {
            throw ValidationException::withMessages(['ends_at' => 'Jam selesai harus setelah jam mulai.']);
        }
        $data['custom_label'] = trim((string) ($data['custom_label'] ?? '')) ?: null;
        AcademicDaySession::updateOrCreate(
            ['session_date' => $day->calendar_date->toDateString(), 'class_id' => $data['class_id'], 'period_number' => $data['period_number']],
            $data,
        );

        return redirect()->route('kalender-akademik.show', $day)->with('status', 'Sesi khusus tersimpan.');
    }

    public function destroySession(string $record, string $session): RedirectResponse
    {
        $day = AcademicCalendarDay::findOrFail($record);
        AcademicDaySession::whereDate('session_date', $day->calendar_date->toDateString())->whereKey($session)->delete();

        return redirect()->route('kalender-akademik.show', $day)->with('status', 'Sesi khusus dihapus; jam itu kembali mengikuti jadwal dasar.');
    }

    private function validated(Request $request, ?AcademicCalendarDay $record): array
    {
        $data = $request->validate([
            'calendar_date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::enum(CalendarDayType::class)],
            'base_weekday' => ['nullable', 'integer', 'min:0', 'max:6'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $duplicate = AcademicCalendarDay::whereDate('calendar_date', $data['calendar_date'])
            ->when($record, fn ($q) => $q->whereKeyNot($record->id))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['calendar_date' => 'Tanggal itu sudah ada di kalender akademik. Ubah data yang sudah ada.']);
        }
        if ($data['type'] !== CalendarDayType::Custom->value) {
            $data['base_weekday'] = null;
        }

        return $data;
    }
}
