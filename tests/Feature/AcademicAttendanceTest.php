<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcademicAttendanceTest extends TestCase
{
    use RefreshDatabase;

    // 2025-01-20 adalah Senin.
    private const MONDAY = '2025-01-20';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2025, 1, 20)->setTime(10, 0));
        $this->seed(DemoSeeder::class);
    }

    private function actor(string $role): static
    {
        return $this->actingAs(User::where('role', $role)->firstOrFail());
    }

    private function classId(string $name = '8 Wustha'): int
    {
        return DB::table('school_classes')->where('name', $name)->value('id');
    }

    private function studentId(string $code = '008'): int
    {
        // Santri 008-013 berada di kelas 8 Wustha pada data demo.
        return DB::table('students')->where('student_number', $code)->value('id');
    }

    private function statusId(string $code): int
    {
        return DB::table('attendance_statuses')->where('code', $code)->value('id');
    }

    private function slotUrl(int $period, string $date = self::MONDAY, ?int $classId = null): string
    {
        return '/presensi-akademik/'.($classId ?? $this->classId())."/$date/$period";
    }

    private function sheet(int $period, int $revision, array $statuses, array $reasons = [], ?int $classId = null): array
    {
        $classId ??= $this->classId();

        return ['revisions' => ["$classId-$period" => $revision], 'statuses' => ["$classId-$period" => $statuses], 'reasons' => [$classId => $reasons]];
    }

    public function test_admin_manages_academic_master_data_and_schedule_range(): void
    {
        $this->actor('admin');
        $this->post('/kelas', ['name' => '9.1'])->assertRedirect('/kelas');
        $this->post('/kelas', ['name' => '9.1'])->assertSessionHasErrors('name');
        $this->post('/guru', ['name' => 'Guru Baru', 'code' => 'GR99'])->assertRedirect('/guru');
        $this->post('/mapel', ['name' => 'Sejarah', 'code' => 'SEJ'])->assertRedirect('/mapel');
        $this->post('/mapel', ['name' => 'Sejarah Lain', 'code' => 'SEJ'])->assertSessionHasErrors('code');

        // Jam pelajaran Senin jam ke-9 dan ke-10 (45 menit), lalu jadwal rentang 9-10.
        $this->post('/jam-pelajaran', ['weekday' => 1, 'period_number' => 9, 'starts_at' => '13:00', 'ends_at' => '13:45'])->assertRedirect('/jam-pelajaran');
        $this->post('/jam-pelajaran', ['weekday' => 1, 'period_number' => 9, 'starts_at' => '13:00', 'ends_at' => '13:45'])->assertSessionHasErrors('period_number');
        $this->post('/jam-pelajaran', ['weekday' => 1, 'period_number' => 10, 'starts_at' => '13:45', 'ends_at' => '14:30'])->assertRedirect('/jam-pelajaran');
        $this->post('/jam-pelajaran', ['weekday' => 1, 'period_number' => 11, 'starts_at' => '14:30', 'ends_at' => '14:00'])->assertSessionHasErrors('ends_at');

        $class = $this->classId('9.1');
        $subject = DB::table('subjects')->where('code', 'SEJ')->value('id');
        $teacher = DB::table('teachers')->where('code', 'GR99')->value('id');
        $this->post('/jadwal', [
            'class_ids' => [$class], 'weekday' => 1, 'period_from' => 9, 'period_to' => 10,
            'subject_id' => $subject, 'teacher_id' => $teacher,
        ])->assertRedirect();
        // Rentang tersimpan per jam.
        $this->assertDatabaseHas('class_schedules', ['class_id' => $class, 'weekday' => 1, 'period_number' => 9, 'subject_id' => $subject]);
        $this->assertDatabaseHas('class_schedules', ['class_id' => $class, 'weekday' => 1, 'period_number' => 10, 'subject_id' => $subject]);
        // Jam yang belum diatur ditolak.
        $this->post('/jadwal', [
            'class_ids' => [$class], 'weekday' => 1, 'period_from' => 11, 'period_to' => 11, 'subject_id' => $subject,
        ])->assertSessionHasErrors('period_from');

        // Santri dapat dipindah kelas oleh admin.
        $student = $this->studentId('001');
        $this->patch("/santri/$student", ['student_number' => '001', 'name' => 'Ahmad Fadhil Ramadhan', 'class_id' => $class])
            ->assertRedirect('/santri');
        $this->assertDatabaseHas('students', ['id' => $student, 'class_id' => $class]);
    }

    public function test_one_class_cannot_be_assigned_to_two_officers(): void
    {
        $this->actor('admin');
        $class = $this->classId();
        $second = User::factory()->create(['role' => 'akademik', 'must_change_password' => false]);

        // Kelas 8 Wustha sudah dipegang petugas akademik demo; petugas kedua tidak bisa mengambilnya.
        $this->patch("/pengguna/$second->id", [
            'name' => $second->name, 'email' => $second->email, 'role' => 'akademik', 'class_ids' => [$class],
        ])->assertSessionHasErrors('class_ids');
        $this->assertSame(
            User::where('role', 'akademik')->value('id'),
            SchoolClass::find($class)->officer_id,
        );

        // Admin melepas dari petugas pertama, lalu memindahkan ke petugas kedua.
        $first = User::where('role', 'akademik')->firstOrFail();
        $otherClass = $this->classId('7 Wustha');
        $this->patch("/pengguna/$first->id", [
            'name' => $first->name, 'email' => $first->email, 'role' => 'akademik', 'class_ids' => [$otherClass],
        ])->assertRedirect('/pengguna');
        $this->assertNull(SchoolClass::find($class)->officer_id);
        $this->patch("/pengguna/$second->id", [
            'name' => $second->name, 'email' => $second->email, 'role' => 'akademik', 'class_ids' => [$class],
        ])->assertRedirect('/pengguna');
        $this->assertSame($second->id, SchoolClass::find($class)->officer_id);

        // Mengubah peran melepas penugasan kelas.
        $this->patch("/pengguna/$second->id", [
            'name' => $second->name, 'email' => $second->email, 'role' => 'pengasuhan',
        ])->assertRedirect('/pengguna');
        $this->assertNull(SchoolClass::find($class)->officer_id);
    }

    public function test_officer_only_sees_and_fills_assigned_classes_per_period(): void
    {
        $andi = $this->studentId('008');
        $budi = $this->studentId('009');

        $this->actor('akademik')->get('/presensi-akademik')->assertOk()
            ->assertSee('Kelas 8 Wustha')->assertSee('Jam ke-1–2')->assertSee('Belum diisi');
        $this->get($this->slotUrl(1))->assertOk()->assertSee('Semua Hadir');

        // Hadir jam 1, Alpa jam 2 untuk santri yang sama.
        $this->put($this->slotUrl(1), $this->sheet(1, 0, [$andi => $this->statusId('HADIR'), $budi => $this->statusId('HADIR')]))
            ->assertSessionHasNoErrors();
        $this->put($this->slotUrl(2), $this->sheet(2, 0, [$andi => $this->statusId('ALPA'), $budi => $this->statusId('HADIR')]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('academic_attendance_sessions', 2);
        $this->assertDatabaseHas('academic_attendance_records', ['student_id' => $andi, 'attendance_status_id' => $this->statusId('ALPA')]);

        // Tombol salin jam sebelumnya tersedia di jam ke-2 dan seterusnya.
        $this->get($this->slotUrl(3))->assertOk()->assertSee('Salin dari jam ke-2');

        // Santri kelas lain tidak bisa diisi di kelas ini.
        $outsider = $this->studentId('001');
        $this->put($this->slotUrl(3), $this->sheet(3, 0, [$outsider => $this->statusId('HADIR')]))
            ->assertSessionHasErrors('statuses.'.$this->classId()."-3.$outsider");
        $this->assertDatabaseCount('academic_attendance_sessions', 2);

        // Petugas lain yang tidak memegang kelas ini tidak bisa membuka/mengisi.
        $other = User::factory()->create(['role' => 'akademik', 'must_change_password' => false]);
        $this->flushSession();
        $this->actingAs($other)->get($this->slotUrl(1))->assertNotFound();
        $this->put($this->slotUrl(1), $this->sheet(1, 1, [$andi => $this->statusId('IZIN')], [$andi => 'x']))
            ->assertNotFound();
        $this->get('/presensi-akademik')->assertOk()->assertSee('Belum ada kelas yang ditugaskan');

        // Pengasuhan dan admin tidak mengisi presensi pelajaran.
        $this->flushSession();
        $this->actor('pengasuhan')->get('/presensi-akademik')->assertForbidden();
        $this->actor('admin')->get('/presensi-akademik')->assertForbidden();
        $this->actor('wakur')->get('/presensi-akademik')->assertForbidden();
    }

    public function test_corrections_require_reason_revision_and_history(): void
    {
        $andi = $this->studentId('008');
        $url = $this->slotUrl(1);
        $class = $this->classId();
        $budi = $this->studentId('009');
        $hadir = $this->statusId('HADIR');
        $this->actor('akademik')->put($url, $this->sheet(1, 0, [$andi => $hadir]))->assertSessionHasNoErrors();

        $this->put($url, $this->sheet(1, 1, [$andi => $this->statusId('IZIN')]))
            ->assertSessionHasErrors("reasons.$class.$andi");
        $this->put($url, $this->sheet(1, 1, [$andi => $this->statusId('IZIN')], [$andi => 'Surat izin menyusul']))
            ->assertSessionHasNoErrors();
        // Tab lama: ditolak, isian baru dipertahankan, dan status Andi yang tidak disentuh tidak dikembalikan ke Hadir.
        $this->put($url, $this->sheet(1, 1, [$andi => $hadir, $budi => $hadir], [$andi => 'Tab lama'])
            + ['base' => json_encode(["$class-1" => [$andi => $hadir]])])
            ->assertSessionHasErrors('statuses')->assertSessionHasInput('statuses', ["$class-1" => [$budi => $hadir]]);
        $this->assertDatabaseMissing('academic_attendance_records', ['student_id' => $budi]);
        $this->get("$url/riwayat/$andi")->assertOk()->assertSee('Surat izin menyusul')->assertDontSee('Tab lama');
        $this->assertDatabaseCount('academic_attendance_changes', 2);
    }

    public function test_holiday_and_custom_day_sessions(): void
    {
        $andi = $this->studentId('008');
        $class = $this->classId();

        $this->travelTo(now()->setDate(2025, 1, 22)->setTime(10, 0));
        // Selasa 2025-01-21 libur.
        $this->actor('admin')->post('/kalender-akademik', [
            'calendar_date' => '2025-01-21', 'type' => 'holiday', 'note' => 'Libur semester',
        ])->assertRedirect();
        $this->actor('akademik')->get('/presensi-akademik?date=2025-01-21')->assertOk()->assertSee('Libur');
        $this->get($this->slotUrl(1, '2025-01-21'))->assertNotFound();

        // Rabu 2025-01-22 jadwal khusus memakai jadwal Jumat (5 jam) + Class Meeting jam 6,
        // jam 1 ditiadakan.
        $this->actor('admin')->post('/kalender-akademik', [
            'calendar_date' => '2025-01-22', 'type' => 'custom', 'base_weekday' => 5, 'note' => 'Class meeting',
        ])->assertRedirect();
        $day = DB::table('academic_calendar_days')->where('calendar_date', '2025-01-22')->value('id');
        $this->post("/kalender-akademik/$day/sesi", [
            'class_id' => $class, 'period_number' => 1, 'is_cancelled' => '1',
        ])->assertRedirect();
        $this->post("/kalender-akademik/$day/sesi", [
            'class_id' => $class, 'period_number' => 6, 'custom_label' => 'Class Meeting',
        ])->assertRedirect();

        $page = $this->actor('akademik')->get('/presensi-akademik?date=2025-01-22')->assertOk()
            ->assertSee('Jadwal khusus')->assertSee('Class Meeting')->assertSee('Jam ke-6');
        $page->assertDontSee('Jam ke-7');
        // Jam 1 yang ditiadakan tidak bisa diisi dan tidak dihitung.
        $this->get($this->slotUrl(1, '2025-01-22'))->assertNotFound();
        // Kegiatan bebas tetap diabsen per kelas.
        $this->put($this->slotUrl(6, '2025-01-22'), $this->sheet(6, 0, [$andi => $this->statusId('HADIR')]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_attendance_sessions', [
            'class_id' => $class, 'attendance_date' => '2025-01-22', 'period_number' => 6, 'custom_label' => 'Class Meeting',
        ]);
    }

    public function test_academic_report_progress_and_scope(): void
    {
        $andi = $this->studentId('008');
        $this->actor('akademik')->put($this->slotUrl(1), $this->sheet(1, 0, [$andi => $this->statusId('HADIR')]))->assertSessionHasNoErrors();
        $this->put($this->slotUrl(2), $this->sheet(2, 0, [$andi => $this->statusId('ALPA')]))->assertSessionHasNoErrors();

        $query = '?from=2025-01-20&to=2025-01-20';
        $this->actor('admin')->get('/rekap-akademik'.$query)->assertOk()
            ->assertSee('Progres pengisian per kelas per hari')
            ->assertSee('Kelas 8 Wustha')->assertSee('Per mata pelajaran')->assertSee('Per guru')
            ->assertSee('Per santri');
        $this->actor('wakur')->get('/rekap-akademik'.$query)->assertOk();
        $this->actor('akademik')->get('/rekap-akademik'.$query)->assertOk()->assertSee('Kelas 8 Wustha');
        $this->actor('pengasuhan')->get('/rekap-akademik'.$query)->assertForbidden();

        // Absen mingguan menandai santri yang hadir lalu Alpa pada hari yang sama.
        $weekly = '/rekap-akademik/kelas?date=2025-01-20&class_id='.$this->classId();
        $this->actor('wakur')->get($weekly)->assertOk()->assertSee('Indikasi cabut minggu ini')->assertSee('jam ke-2');
        $this->actor('pengasuhan')->get($weekly)->assertForbidden();

        // Petugas tanpa kelas tidak melihat progres kelas orang lain.
        $other = User::factory()->create(['role' => 'akademik', 'must_change_password' => false]);
        $this->flushSession();
        $this->actingAs($other)->get('/rekap-akademik'.$query)->assertOk()
            ->assertSee('Tidak ada jam pelajaran terjadwal');
    }

    public function test_legacy_pbm_activity_is_no_longer_fillable(): void
    {
        $pbm = DB::table('activities')->insertGetId([
            'category' => 'akademik', 'group' => 'pbm', 'name' => 'PBM', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $andi = $this->studentId('008');
        $this->actor('akademik')->get("/presensi/$pbm/2025-01-20")->assertNotFound();
        $this->put("/presensi/$pbm/2025-01-20", ['revision' => 0, 'statuses' => [$andi => $this->statusId('HADIR')]])
            ->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertDontSee('Presensi PBM');
        // Kegiatan baru berjenis PBM juga tidak bisa dibuat lagi.
        $this->actor('admin')->post('/kegiatan', ['name' => 'PBM Baru', 'category' => 'akademik', 'group' => 'pbm'])
            ->assertSessionHasErrors('group');
    }
}
