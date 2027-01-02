@php($user = auth()->user())
@php($link = fn (string $route, string $label, bool $current, array $query = []) => '<a href="'.e(route($route, $query)).'"'.($current ? ' aria-current="page"' : '').'>'.e($label).'</a>')
<nav aria-label="Navigasi utama">
    @unless($user->must_change_password)
        {!! $link('dashboard', 'Beranda', request()->routeIs('dashboard')) !!}

        @can('manage-master')
            <p class="nav-group">Data Master</p>
            {!! $link('santri.index', 'Data Santri', request()->routeIs('santri.*')) !!}
            {!! $link('kegiatan.index', 'Data Kegiatan', request()->routeIs('kegiatan.*')) !!}
            {!! $link('status.index', 'Status Kehadiran', request()->routeIs('status.*')) !!}
            {!! $link('pengguna.index', 'Data Pengguna', request()->routeIs('pengguna.*')) !!}
            <p class="nav-group">Akademik</p>
            {!! $link('kelas.index', 'Data Kelas', request()->routeIs('kelas.*')) !!}
            {!! $link('guru.index', 'Data Guru', request()->routeIs('guru.*')) !!}
            {!! $link('mapel.index', 'Data Mata Pelajaran', request()->routeIs('mapel.*')) !!}
            {!! $link('jam-pelajaran.index', 'Jam Pelajaran', request()->routeIs('jam-pelajaran.*')) !!}
            {!! $link('jadwal.index', 'Jadwal Pelajaran', request()->routeIs('jadwal.*')) !!}
            {!! $link('kalender-akademik.index', 'Kalender Akademik', request()->routeIs('kalender-akademik.*')) !!}
        @endcan

        @can('record-academic')
            <p class="nav-group">Presensi Pelajaran</p>
            {!! $link('presensi-akademik.index', $user->can('view-own-schedule') ? 'Mengajar Hari Ini' : 'Jadwal Hari Ini', request()->routeIs('presensi-akademik.*')) !!}
            @can('view-own-schedule')
                {!! $link('jadwal-mengajar', 'Jadwal Mengajar', request()->routeIs('jadwal-mengajar')) !!}
            @endcan
            {!! $link('rekap-akademik.index', 'Rekap Akademik', request()->routeIs('rekap-akademik.index')) !!}
            @can('view-class-sheets')
                {!! $link('rekap-akademik.kelas', 'Absen Mingguan Kelas', request()->routeIs('rekap-akademik.kelas')) !!}
            @endcan
        @endcan

        @can('record-attendance')
            <p class="nav-group">Presensi</p>
            {!! $link('presensi.index', 'Presensi', request()->routeIs('presensi.index') && ! request()->filled('activity_id')) !!}
            @foreach($menuActivities as $activity)
                {!! $link('presensi.index', 'Presensi '.$activity->name, request()->routeIs('presensi.*') && (string) request()->route('activity') === (string) $activity->id, ['activity_id' => $activity->id]) !!}
            @endforeach
            <p class="nav-group">Laporan</p>
            {!! $link('rekap.index', 'Rekap Kehadiran', request()->routeIs('rekap.index')) !!}
            {!! $link('rekap.kegiatan', 'Rekap per Kegiatan', request()->routeIs('rekap.kegiatan')) !!}
            {!! $link('rekap.students', 'Rekap per Santri', request()->routeIs('rekap.students', 'rekap.santri', 'rekap.pick')) !!}
        @elsecan('view-reports')
            <p class="nav-group">Laporan</p>
            {!! $link('rekap.index', 'Rekap Kehadiran', request()->routeIs('rekap.index')) !!}
            {!! $link('rekap.kegiatan', 'Rekap per Kegiatan', request()->routeIs('rekap.kegiatan')) !!}
            {!! $link('rekap.students', 'Rekap per Santri', request()->routeIs('rekap.students', 'rekap.santri', 'rekap.pick')) !!}
            {!! $link('rekap.print', 'Cetak Laporan', request()->routeIs('rekap.print')) !!}
            {!! $link('rekap-akademik.index', 'Rekap Akademik', request()->routeIs('rekap-akademik.index')) !!}
            {!! $link('rekap-akademik.kelas', 'Absen Mingguan Kelas', request()->routeIs('rekap-akademik.kelas')) !!}
        @endcan
    @endunless
    <div class="account-menu">
        <p class="nav-group">Akun</p>
        {!! $link('password.edit', 'Ganti kata sandi', request()->routeIs('password.*')) !!}
        <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Keluar</button></form>
    </div>
</nav>
