<x-field name="from" label="Dari tanggal" type="date" :value="$filters['from'] ?? null" min="1000-01-01" :max="today()->toDateString()" :remember="false" required />
<x-field name="to" label="Sampai tanggal" type="date" :value="$filters['to'] ?? null" min="1000-01-01" :max="today()->toDateString()" :remember="false" required />
<x-field name="category" label="Kelompok kegiatan" type="select">
    @if(count($groupOptions) > 1)<option value="">Semua kelompok</option>@endif
    @foreach($groupOptions as $group)<option value="{{ $group->value }}" @selected(($filters['category'] ?? null) === $group->value)>{{ $group->label() }}</option>@endforeach
</x-field>
