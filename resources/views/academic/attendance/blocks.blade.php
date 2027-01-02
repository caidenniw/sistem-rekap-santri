<ul class="today-list" role="list">
    @foreach($blocks as $block)
        @php($first = $block['entries']->first())
        <li>
            <div>
                <strong>{{ $block['period_label'] }} · {{ $block['title'] }}</strong>
                <span class="muted">Kelas {{ $block['class_label'] }}@if($block['classes']->count() > 1) (gabungan)@endif · {{ $block['time_label'] ?? 'Jam belum diatur' }}@if($showTeacher ?? false) · {{ $block['teacher_name'] ?? 'Guru belum ditentukan' }}@endif</span>
            </div>
            <span @class(['badge', 'neutral' => $block['filled'] === 0, 'warn' => $block['filled'] > 0 && $block['filled'] < $block['expected']])>
                {{ $block['filled'] === 0 ? 'Belum diisi' : ($block['filled'] >= $block['expected'] ? 'Lengkap' : 'Terisi sebagian') }}
            </span>
            <a class="button {{ $block['filled'] >= $block['expected'] && $block['filled'] > 0 ? 'secondary' : 'primary' }}" href="{{ route('presensi-akademik.show', ['class' => $first['class']->id, 'date' => $date, 'period' => $block['from']]) }}">
                {{ $block['filled'] === 0 ? 'Isi presensi' : ($block['filled'] >= $block['expected'] ? 'Lihat / ubah' : 'Lengkapi') }}<span class="visually-hidden"> kelas {{ $block['class_label'] }} {{ $block['period_label'] }}</span>
            </a>
        </li>
    @endforeach
</ul>
