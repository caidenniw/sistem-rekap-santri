@php($user = auth()->user())
<nav aria-label="Navigasi utama">
    @unless($user->must_change_password)
        <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
        @can('manage-master')
            @foreach(['santri' => 'Data Santri', 'kegiatan' => 'Data Kegiatan', 'pengguna' => 'Data Pengguna', 'status' => 'Status Kehadiran'] as $key => $label)
                @if(Route::has($key.'.index'))<a href="{{ route($key.'.index') }}" @if(request()->routeIs($key.'.*')) aria-current="page" @endif>{{ $label }}</a>@endif
            @endforeach
            @if(Route::has('rekap.index'))<a href="{{ route('rekap.index') }}" @if(request()->routeIs('rekap.*')) aria-current="page" @endif>Rekapitulasi Kehadiran</a>@endif
        @endcan

        @if(in_array($user->role, [App\Enums\UserRole::Akademik, App\Enums\UserRole::Pengasuhan], true))
            @foreach($menuActivities as $activity)
                <a href="{{ route('presensi.index', ['activity_id' => $activity->id]) }}"
                    @if(request()->routeIs('presensi.*') && (string) request()->route('activity') === (string) $activity->id) aria-current="page" @endif>
                    Presensi {{ $activity->name }}
                </a>
            @endforeach
            <a href="{{ route('rekap.index') }}" @if(request()->routeIs('rekap.index')) aria-current="page" @endif>
                {{ $user->role === App\Enums\UserRole::Akademik ? 'Rekap Akademik' : 'Rekap Pengasuhan' }}
            </a>
        @endif

        @if($user->role === App\Enums\UserRole::Wakur)
            <a href="{{ route('rekap.kegiatan') }}" @if(request()->routeIs('rekap.kegiatan')) aria-current="page" @endif>Rekap Per Kegiatan</a>
            <a href="{{ route('rekap.students') }}" @if(request()->routeIs('rekap.students', 'rekap.santri')) aria-current="page" @endif>Rekap Per Santri</a>
            <a href="{{ route('rekap.index') }}" @if(request()->routeIs('rekap.index')) aria-current="page" @endif>Filter Periode</a>
            <a href="{{ route('rekap.print') }}">Cetak Laporan</a>
        @endif

        @if($user->role === App\Enums\UserRole::Admin)
            @if(Route::has('rekap.kegiatan'))<a href="{{ route('rekap.kegiatan') }}" @if(request()->routeIs('rekap.kegiatan')) aria-current="page" @endif>Rekap Per Kegiatan</a>@endif
            @if(Route::has('rekap.students'))<a href="{{ route('rekap.students') }}" @if(request()->routeIs('rekap.students', 'rekap.santri')) aria-current="page" @endif>Rekap Per Santri</a>@endif
        @endif
    @endunless
    <div class="account-menu">
        <a href="{{ route('password.edit') }}" @if(request()->routeIs('password.*')) aria-current="page" @endif>Ganti kata sandi</a>
        <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Keluar</button></form>
    </div>
</nav>
