<x-field name="from" label="Tanggal mulai" type="date" :value="$filters['from'] ?? null" min="1000-01-01" :max="today()->toDateString()" :remember="false" required />
<x-field name="to" label="Tanggal akhir" type="date" :value="$filters['to'] ?? null" min="1000-01-01" :max="today()->toDateString()" :remember="false" required />
<x-field name="category" label="Bagian" type="select">
    @if(count($groupOptions) > 1)<option value="">Semua bagian</option>@endif
    @foreach($groupOptions as $group)<option value="{{ $group->value }}" @selected(($filters['category'] ?? null) === $group->value)>{{ $group->label() }}</option>@endforeach
</x-field>
