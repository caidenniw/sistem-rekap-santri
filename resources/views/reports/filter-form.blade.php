<search>
<form method="get" action="{{ $action }}" data-report-filters>
    @if(($keepStudent ?? false) && isset($filters['student_id']))
        <input type="hidden" name="student_id" value="{{ $filters['student_id'] }}">
    @endif
    <div class="filters">
        @include('reports.period', ['groupOptions' => $categories])
        <x-field name="group" label="Jenis kegiatan" type="select">
            <option value="">Semua jenis kegiatan</option>
            @foreach($groups as $group)
                <option value="{{ $group->value }}" @selected(($filters['group'] ?? null) === $group->value)>{{ $group->label() }}</option>
            @endforeach
        </x-field>
        <x-field name="activity_id" label="Kegiatan" type="select">
            <option value="">Semua kegiatan</option>
            @foreach($activities as $option)
                <option value="{{ $option->id }}" data-report-category="{{ $option->category->value }}" @selected((string) ($filters['activity_id'] ?? '') === (string) $option->id)>{{ $option->name }} — {{ $option->group->label() }}</option>
            @endforeach
        </x-field>
        @if($showSearch ?? false)
            <x-field name="q" label="Cari santri" type="search" :value="$q ?? ''" :remember="false" maxlength="120" enterkeyhint="search" />
        @endif
    </div>
    <div class="actions">
        <button class="button primary" type="submit">Tampilkan</button>
        @if($showPick ?? false)
            <a class="button secondary" href="{{ route('rekap.pick', \Illuminate\Support\Arr::except($filters, 'student_id')) }}">{{ isset($student) && $student ? 'Ganti santri' : 'Pilih santri' }}</a>
        @endif
        <a class="button secondary" href="{{ $action }}">Reset filter</a>
    </div>
    @if(($keepStudent ?? false) && isset($student) && $student)
        <p class="picked">Santri: <strong>{{ $student->name }}</strong> ({{ $student->student_number }}) · <a href="{{ route('rekap.index', \Illuminate\Support\Arr::except($filters, 'student_id')) }}">Lepas filter santri</a></p>
    @endif
</form>
</search>
