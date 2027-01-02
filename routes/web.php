<?php

use App\Http\Controllers\AcademicAttendanceController;
use App\Http\Controllers\AcademicCalendarController;
use App\Http\Controllers\AcademicReportController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceStatusController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonPeriodController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::view('/', 'profil')->name('profil');
Route::redirect('/profil-pesantren', '/', 301);
Route::redirect('/profil', '/', 301);

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'auth.session', ActiveAccount::class])->group(function () {
    Route::get('/dashboard', HomeController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'endSession'])->name('logout');
    Route::view('/kata-sandi', 'auth.password')->name('password.edit');
    Route::put('/kata-sandi', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::middleware('can:manage-master')->group(function () {
        foreach ([
            'santri' => [StudentController::class, 'santri'],
            'kegiatan' => [ActivityController::class, 'kegiatan'],
            'status' => [AttendanceStatusController::class, 'status-kehadiran'],
            'pengguna' => [UserController::class, 'pengguna'],
            'kelas' => [SchoolClassController::class, 'kelas'],
            'guru' => [TeacherController::class, 'guru'],
            'mapel' => [SubjectController::class, 'mapel'],
        ] as $name => [$controller, $path]) {
            Route::name($name.'.')->prefix($path)->controller($controller)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/buat', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
                Route::patch('/{record}', 'update')->whereNumber('record')->name('update');
                Route::patch('/{record}/keaktifan', 'active')->whereNumber('record')->name('active');
            });
        }
        Route::put('/pengguna/{record}/kata-sandi', [UserController::class, 'resetPassword'])->whereNumber('record')->name('pengguna.password');

        Route::prefix('jam-pelajaran')->name('jam-pelajaran.')->controller(LessonPeriodController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
            Route::patch('/{record}', 'update')->whereNumber('record')->name('update');
            Route::delete('/{record}', 'destroy')->whereNumber('record')->name('destroy');
        });
        Route::prefix('jadwal')->name('jadwal.')->controller(ScheduleController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
            Route::patch('/{record}', 'update')->whereNumber('record')->name('update');
            Route::delete('/{record}', 'destroy')->whereNumber('record')->name('destroy');
        });
        Route::prefix('kalender-akademik')->name('kalender-akademik.')->controller(AcademicCalendarController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/buat', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{record}', 'show')->whereNumber('record')->name('show');
            Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
            Route::patch('/{record}', 'update')->whereNumber('record')->name('update');
            Route::delete('/{record}', 'destroy')->whereNumber('record')->name('destroy');
            Route::post('/{record}/sesi', 'storeSession')->whereNumber('record')->name('sessions.store');
            Route::delete('/{record}/sesi/{session}', 'destroySession')->whereNumber(['record', 'session'])->name('sessions.destroy');
        });
    });

    Route::middleware('can:record-academic')->prefix('presensi-akademik')->name('presensi-akademik.')->controller(AcademicAttendanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{class}/{date}/{period}', 'show')->whereNumber(['class', 'period'])->name('show');
        Route::put('/{class}/{date}/{period}', 'save')->whereNumber(['class', 'period'])->name('save');
        Route::get('/{class}/{date}/{period}/riwayat/{student}', 'history')->whereNumber(['class', 'period', 'student'])->name('history');
    });

    Route::middleware('can:view-own-schedule')->get('/jadwal-mengajar', [AcademicAttendanceController::class, 'week'])->name('jadwal-mengajar');
    Route::middleware('can:view-academic-reports')->get('/rekap-akademik', [AcademicReportController::class, 'index'])->name('rekap-akademik.index');
    Route::middleware('can:view-class-sheets')->get('/rekap-akademik/kelas', [AcademicReportController::class, 'weekly'])->name('rekap-akademik.kelas');

    Route::middleware('can:record-attendance')->prefix('presensi')->name('presensi.')->controller(AttendanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{activity}/{date}', 'show')->whereNumber('activity')->name('show');
        Route::put('/{activity}/{date}', 'save')->whereNumber('activity')->name('save');
        Route::get('/{activity}/{date}/riwayat/{student}', 'history')->whereNumber(['activity', 'student'])->name('history');
    });

    Route::middleware('can:view-reports')->prefix('rekap')->name('rekap.')->controller(ReportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/kegiatan', 'kegiatan')->name('kegiatan');
        Route::get('/santri', 'students')->name('students');
        Route::get('/pilih-santri', 'pick')->name('pick');
        Route::get('/santri/{student}', 'student')->whereNumber('student')->name('santri');
        Route::get('/cetak', 'print')->name('print');
    });
});
