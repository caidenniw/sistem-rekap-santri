<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeacherAttendanceTest extends TestCase
{
    use RefreshDatabase;

    // 2025-01-20 adalah Senin. Jadwal demo Senin: guru1 mengajar Bahasa Indonesia jam 1-2 di kelas
    // gabungan 7 Wustha + 7 SMP dan jam 6-8 di 8 Wustha; guru2 mengajar Matematika jam 3-5 di kelas 7.
    private const MONDAY = '2025-01-20';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2025, 1, 20)->setTime(16, 0));
        $this->seed(DemoSeeder::class);
    }

    private function login(string $email): static
    {
        $this->flushSession();

        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    private function classId(string $name): int
    {
        return DB::table('school_classes')->where('name', $name)->value('id');
    }

    private function statusId(string $code): int
    {
        return DB::table('attendance_statuses')->where('code', $code)->value('id');
    }

    private function url(int $classId, int $period, string $date = self::MONDAY): string
    {
        return "/presensi-akademik/$classId/$date/$period";
    }

    public function test_teacher_records_several_periods_and_merged_classes_in_one_sheet(): void
    {
        [$wustha, $smp] = [$this->classId('7 Wustha'), $this->classId('7 SMP')];
        $andi = Student::where('class_id', $wustha)->value('id');
        $budi = Student::where('class_id', $smp)->value('id');
        [$hadir, $alpa] = [$this->statusId('HADIR'), $this->statusId('ALPA')];

        $this->login('guru1@rekap.test')->get('/dashboard')->assertOk()->assertSee('7 SMP + 7 Wustha')->assertSee('Jam ke-1–2');
        $this->get($this->url($wustha, 1))->assertOk()
            ->assertSee("statuses[$wustha-1][$andi]", false)->assertSee("statuses[$wustha-2][$andi]", false)
            ->assertSee("statuses[$smp-2][$budi]", false);

        // Andi hadir jam 1 lalu cabut jam 2.
        $this->put($this->url($wustha, 1), [
            'revisions' => ["$wustha-1" => 0, "$wustha-2" => 0, "$smp-1" => 0, "$smp-2" => 0],
            'statuses' => [
                "$wustha-1" => [$andi => $hadir], "$wustha-2" => [$andi => $alpa],
                "$smp-1" => [$budi => $hadir], "$smp-2" => [$budi => $hadir],
            ],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('academic_attendance_sessions', 4);
        $this->assertSame([$hadir, $alpa], DB::table('academic_attendance_records')->where('student_id', $andi)
            ->orderBy('id')->pluck('attendance_status_id')->all());

        // Guru jam berikutnya melihat status jam sebelumnya.
        $this->login('guru2@rekap.test')->get($this->url($wustha, 3))->assertOk()
            ->assertSee('Jam sebelumnya:')->assertSee('2 Alpa')->assertSee('Salin dari jam ke-2');
    }

    public function test_sheet_is_saved_completely_or_not_at_all(): void
    {
        $class = $this->classId('7 Wustha');
        $andi = Student::where('class_id', $class)->value('id');
        $outsider = Student::where('class_id', $this->classId('8 Wustha'))->value('id');
        $hadir = $this->statusId('HADIR');

        $this->login('guru1@rekap.test')->put($this->url($class, 1), [
            'revisions' => ["$class-1" => 0, "$class-2" => 0],
            'statuses' => ["$class-1" => [$andi => $hadir], "$class-2" => [$outsider => $hadir]],
        ])->assertSessionHasErrors("statuses.$class-2.$outsider");
        $this->assertDatabaseCount('academic_attendance_sessions', 0);

        // Salah satu jam sudah diubah petugas lain: tidak ada jam yang tersimpan sebagian.
        $this->put($this->url($class, 1), [
            'revisions' => ["$class-1" => 0, "$class-2" => 5],
            'statuses' => ["$class-1" => [$andi => $hadir], "$class-2" => [$andi => $hadir]],
        ])->assertSessionHasErrors('statuses');
        $this->assertDatabaseCount('academic_attendance_sessions', 0);
    }

    public function test_teacher_is_limited_to_own_lessons(): void
    {
        $class = $this->classId('7 Wustha');
        $andi = Student::where('class_id', $class)->value('id');
        $hadir = $this->statusId('HADIR');

        $this->login('guru1@rekap.test')->get($this->url($class, 3))->assertNotFound();
        $this->put($this->url($class, 3), ['revisions' => ["$class-3" => 0], 'statuses' => ["$class-3" => [$andi => $hadir]]])->assertNotFound();
        // Menyelipkan jam guru lain lewat lembar sendiri juga ditolak.
        $this->put($this->url($class, 1), ['revisions' => ["$class-3" => 0], 'statuses' => ["$class-3" => [$andi => $hadir]]])
            ->assertSessionHasErrors('statuses');
        $this->assertDatabaseCount('academic_attendance_sessions', 0);

        $this->get('/presensi')->assertForbidden();
        $this->get('/rekap')->assertForbidden();
        $this->get('/rekap-akademik/kelas')->assertForbidden();
        $this->get('/santri')->assertForbidden();
        $this->get('/jadwal-mengajar')->assertOk()->assertSee('Jam ke-1–2 · Bahasa Indonesia · Kelas 7 SMP + 7 Wustha');

        // Rekap guru hanya memuat jam yang ia ajar.
        $this->login('guru2@rekap.test')->put($this->url($class, 3), ['revisions' => ["$class-3" => 0], 'statuses' => ["$class-3" => [$andi => $hadir]]])
            ->assertSessionHasNoErrors();
        $this->get('/rekap-akademik')->assertOk()->assertSee('Matematika');
        $this->login('guru1@rekap.test')->get('/rekap-akademik')->assertOk()->assertDontSee('Matematika');
    }

    public function test_substitute_teacher_takes_over_for_one_date(): void
    {
        $class = $this->classId('7 Wustha');
        $this->login('admin@gmail.com')->post('/kalender-akademik', ['calendar_date' => self::MONDAY, 'type' => 'custom'])->assertRedirect();
        $day = DB::table('academic_calendar_days')->value('id');
        $this->post("/kalender-akademik/$day/sesi", [
            'class_id' => $class, 'period_number' => 1,
            'subject_id' => DB::table('subjects')->where('code', 'BIND')->value('id'),
            'teacher_id' => Teacher::where('code', 'GR4')->value('id'),
        ])->assertSessionHasNoErrors();

        $this->login('guru4@rekap.test')->get($this->url($class, 1))->assertOk();
        $this->login('guru1@rekap.test')->get($this->url($class, 1))->assertNotFound();
        $this->get($this->url($class, 2))->assertOk();
    }

    public function test_schedule_change_keeps_recorded_lesson_with_original_teacher(): void
    {
        $class = $this->classId('7 Wustha');
        $andi = Student::where('class_id', $class)->value('id');
        $this->login('guru1@rekap.test')->put($this->url($class, 1), [
            'revisions' => ["$class-1" => 0], 'statuses' => ["$class-1" => [$andi => $this->statusId('HADIR')]],
        ])->assertSessionHasNoErrors();
        DB::table('class_schedules')->where('class_id', $class)->where('weekday', 1)->whereIn('period_number', [1, 2])
            ->update(['teacher_id' => Teacher::where('code', 'GR4')->value('id')]);

        $this->get($this->url($class, 1))->assertOk();
        $this->login('guru4@rekap.test')->get($this->url($class, 1))->assertNotFound();
        $this->get($this->url($class, 2))->assertOk();
    }

    public function test_admin_links_teacher_account_and_schedule_rejects_clash(): void
    {
        $password = ['password' => 'TemporaryPass123!', 'password_confirmation' => 'TemporaryPass123!'];
        $new = Teacher::create(['name' => 'Guru Baru', 'code' => 'GR9']);
        $taken = Teacher::where('code', 'GR1')->firstOrFail();
        $account = ['name' => 'Guru Baru', 'email' => 'baru@rekap.test', 'role' => 'guru'] + $password;

        $this->login('admin@gmail.com')->get('/pengguna/buat')->assertOk()->assertSee('Guru Baru');
        $this->post('/pengguna', $account)->assertSessionHasErrors('teacher_id');
        $this->post('/pengguna', $account + ['teacher_id' => $taken->id])->assertSessionHasErrors('teacher_id');
        $this->assertDatabaseMissing('users', ['email' => 'baru@rekap.test']);
        $this->post('/pengguna', $account + ['teacher_id' => $new->id])->assertSessionHasNoErrors();
        $user = User::where('email', 'baru@rekap.test')->firstOrFail();
        $this->assertSame($user->id, $new->fresh()->user_id);

        // Mengubah peran melepas tautan guru.
        $this->patch("/pengguna/$user->id", ['name' => $user->name, 'email' => $user->email, 'role' => 'wakur'])->assertSessionHasNoErrors();
        $this->assertNull($new->fresh()->user_id);

        // Guru1 mengajar Bahasa Indonesia di kelas 7 pada Senin jam 1-2.
        $class = $this->classId('8 Wustha');
        $slot = ['class_ids' => [$class], 'weekday' => 1, 'period_from' => 1, 'period_to' => 2, 'teacher_id' => $taken->id];
        $this->post('/jadwal', $slot + ['subject_id' => DB::table('subjects')->where('code', 'MTK')->value('id')])->assertSessionHasErrors('teacher_id');
        // Mapel yang sama berarti kelas digabung.
        $this->post('/jadwal', $slot + ['subject_id' => DB::table('subjects')->where('code', 'BIND')->value('id')])->assertSessionHasNoErrors();
        $this->login('guru1@rekap.test')->get('/presensi-akademik')->assertSee('7 SMP + 7 Wustha + 8 Wustha');
    }
}
