<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FlowPolishTest extends TestCase
{
    use RefreshDatabase;

    private const DAY = 'from=2025-01-10&to=2025-01-10';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2025, 1, 20)->setTime(10, 0));
        $this->seed(DemoSeeder::class);
    }

    private function actor(string $role): static
    {
        return $this->actingAs(User::where('email', $role.'@example.test')->firstOrFail());
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin', 'must_change_password' => false]));
    }

    private function studentId(string $code = '001'): int
    {
        return DB::table('students')->where('student_number', $code)->value('id');
    }

    private function statusId(string $code): int
    {
        return DB::table('attendance_statuses')->where('code', $code)->value('id');
    }

    private function activityUrl(string $name, string $date = '2025-01-10'): string
    {
        $id = DB::table('activities')->where('name', $name)->value('id');

        return "/presensi/$id/$date";
    }

    public function test_officer_menu_keeps_presensi_entry_and_report_links(): void
    {
        $this->actor('akademik')->get('/dashboard')->assertOk()
            ->assertSee('href="'.route('presensi.index').'">Presensi</a>', false)
            ->assertSee('Jadwal Hari Ini')->assertDontSee('Presensi PBM')
            ->assertSee('Rekap per Kegiatan')
            ->assertSee('Rekap per Santri');
    }

    public function test_officer_without_matching_activity_still_has_a_way_into_presensi(): void
    {
        Activity::where('category', 'akademik')->update(['is_active' => false]);

        $this->actor('akademik')->get('/dashboard')->assertOk()
            ->assertSee('href="'.route('presensi.index').'">Presensi</a>', false)
            ->assertSee('Belum ada kegiatan aktif untuk bagian Anda')
            ->assertDontSee('Presensi PBM');

        $this->get('/presensi')->assertOk()->assertSee('Belum ada kegiatan yang bisa dicatat');
    }

    public function test_setup_checklist_checks_each_category_and_account_separately(): void
    {
        $this->actor('admin')->get('/dashboard')->assertOk()
            ->assertSee('Semua langkah persiapan selesai')
            ->assertSee('Akun petugas akademik sudah aktif');

        Activity::where('category', 'pengasuhan')->update(['is_active' => false]);
        User::where('role', 'pengasuhan')->update(['is_active' => false]);

        $this->get('/dashboard')->assertOk()
            ->assertSee('7 dari 9 selesai.')
            ->assertSee('Kegiatan pengasuhan aktif sudah dibuat')
            ->assertSee('Akun petugas pengasuhan sudah aktif');

        $this->get('/pengguna/buat')->assertOk()
            ->assertSee('Belum ada kegiatan aktif untuk Petugas pengasuhan.');
    }

    public function test_duplicate_archived_records_point_to_reactivation(): void
    {
        $this->admin();

        $this->post('/santri', ['student_number' => 'A01', 'name' => 'Santri A'])->assertRedirect('/santri');
        $student = DB::table('students')->where('student_number', 'A01')->value('id');
        $this->patch("/santri/$student/keaktifan", ['is_active' => '0'])->assertRedirect();
        $this->from('/santri/buat')->post('/santri', ['student_number' => 'A01', 'name' => 'Santri B'])
            ->assertSessionHasErrors(['student_number' => 'Kode santri sudah dipakai santri arsip. Buka filter "Arsip" di Data Santri lalu aktifkan kembali santri itu, atau gunakan kode lain.']);

        $this->post('/kegiatan', ['name' => 'Kegiatan A', 'category' => 'akademik', 'group' => 'salat'])->assertRedirect('/kegiatan');
        $activity = DB::table('activities')->where('name', 'Kegiatan A')->value('id');
        $this->patch("/kegiatan/$activity/keaktifan", ['is_active' => '0'])->assertRedirect();
        $this->from('/kegiatan/buat')->post('/kegiatan', ['name' => 'Kegiatan A', 'category' => 'akademik', 'group' => 'salat'])
            ->assertSessionHasErrors(['name' => 'Nama kegiatan sudah ada di arsip pada bagian yang sama. Buka filter "Arsip" di Data Kegiatan lalu aktifkan kembali kegiatan itu, atau gunakan nama lain.']);

        $this->post('/status-kehadiran', ['code' => 'DISPENSASI', 'label' => 'Dispensasi'])->assertRedirect('/status-kehadiran');
        $status = DB::table('attendance_statuses')->where('code', 'DISPENSASI')->value('id');
        $this->patch("/status-kehadiran/$status/keaktifan", ['is_active' => '0'])->assertRedirect();
        $this->from('/status-kehadiran/buat')->post('/status-kehadiran', ['code' => 'DISPENSASI', 'label' => 'Dispensasi'])
            ->assertSessionHasErrors(['code' => 'Kode status sudah ada di arsip. Buka filter "Arsip" di Status Kehadiran lalu aktifkan kembali status itu, atau gunakan kode lain.']);

        $user = ['name' => 'Petugas', 'email' => 'arsip@example.test', 'role' => 'akademik', 'password' => 'TemporaryPass123!', 'password_confirmation' => 'TemporaryPass123!'];
        $this->post('/pengguna', $user)->assertRedirect('/pengguna');
        $userId = DB::table('users')->where('email', 'arsip@example.test')->value('id');
        $this->patch("/pengguna/$userId/keaktifan", ['is_active' => '0'])->assertRedirect();
        $this->from('/pengguna/buat')->post('/pengguna', $user)
            ->assertSessionHasErrors(['email' => 'Email ini dipakai akun nonaktif. Buka filter "Nonaktif" di Data Pengguna lalu aktifkan kembali akun itu, atau gunakan email lain.']);
    }

    public function test_activity_matrix_respects_category_filter(): void
    {
        $this->actor('wakur')->get('/rekap/kegiatan?'.self::DAY.'&category=akademik')->assertOk()
            ->assertDontSee('<th scope="row">PBM</th>', false)
            ->assertSee('<th scope="row">Salat Zuhur</th>', false)
            ->assertDontSee('<th scope="row">Tahfiz</th>', false)
            ->assertDontSee('<th scope="row">Salat Subuh</th>', false);
    }

    public function test_student_picker_and_reports_scope_archived_students(): void
    {
        $a = $this->studentId();
        $b = $this->studentId('002');
        $hadir = $this->statusId('HADIR');
        $izin = $this->statusId('IZIN');
        $this->actor('akademik')->put($this->activityUrl('Salat Zuhur'), ['revision' => 0, 'statuses' => [$a => $hadir]])->assertRedirect();
        $this->actor('pengasuhan')->put($this->activityUrl('Salat Subuh'), ['revision' => 0, 'statuses' => [$b => $izin]])->assertRedirect();
        DB::table('students')->whereIn('id', [$a, $b])->update(['is_active' => false]);

        $this->actor('wakur')->get('/rekap/santri?'.self::DAY)->assertOk()
            ->assertSee('Ahmad Fadhil Ramadhan')->assertSee('Muhammad Rizky Pratama');
        $this->get('/rekap?'.self::DAY)->assertOk()
            ->assertSee(e(route('rekap.pick', ['from' => '2025-01-10', 'to' => '2025-01-10'])), false);
        $this->get('/rekap/pilih-santri?'.self::DAY.'&q=Rizky')->assertOk()
            ->assertSee('Pilih santri')
            ->assertSee(e(route('rekap.index', ['from' => '2025-01-10', 'to' => '2025-01-10', 'student_id' => $b])), false);

        $this->actor('pengasuhan')->get('/rekap/santri?'.self::DAY)->assertOk()
            ->assertDontSee('Ahmad Fadhil Ramadhan')->assertSee('Muhammad Rizky Pratama');
        $this->get('/rekap/pilih-santri?'.self::DAY)->assertOk()
            ->assertDontSee('Ahmad Fadhil Ramadhan')->assertSee('Muhammad Rizky Pratama');
        $this->get("/rekap/santri/$a?".self::DAY)->assertNotFound();
        $this->get("/rekap/santri/$b?".self::DAY)->assertOk()->assertSee('Rekap Muhammad Rizky Pratama');
    }

    public function test_conflict_page_shows_attempted_changes_and_keeps_them_for_retry(): void
    {
        $a = $this->studentId();
        $url = $this->activityUrl('Salat Subuh');
        $hadir = $this->statusId('HADIR');
        $izin = $this->statusId('IZIN');
        $sakit = $this->statusId('SAKIT');
        $actor = $this->actor('pengasuhan');
        $actor->put($url, ['revision' => 0, 'statuses' => [$a => $hadir]])->assertRedirect();
        $actor->put($url, ['revision' => 1, 'statuses' => [$a => $sakit], 'reasons' => [$a => 'Koreksi']])->assertRedirect();

        $this->put($url, ['revision' => 1, 'statuses' => [$a => $izin], 'reasons' => [$a => 'Salah pilih']])
            ->assertStatus(409)
            ->assertSee('Isian yang belum tersimpan')
            ->assertSeeInOrder(['Ahmad Fadhil Ramadhan', 'Sakit', 'Izin', 'Salah pilih'])
            ->assertSee('name="revision" value="2"', false)
            ->assertSee('Simpan isian saya')
            ->assertSee('Muat ulang halaman');
        $this->assertDatabaseHas('attendance_records', ['student_id' => $a, 'attendance_status_id' => $sakit]);

        $this->put($url, ['revision' => 2, 'statuses' => [$a => $izin], 'reasons' => [$a => 'Salah pilih']])->assertRedirect();
        $this->assertDatabaseHas('attendance_records', ['student_id' => $a, 'attendance_status_id' => $izin]);
    }

    public function test_presensi_validation_uses_translated_attribute_names(): void
    {
        $url = $this->activityUrl('Salat Subuh');
        $this->actor('pengasuhan')->from($url)
            ->put($url, ['revision' => 'x', 'statuses' => 'invalid'])
            ->assertSessionHasErrors(['revision', 'statuses']);
        $errors = session('errors');
        $this->assertStringContainsString('Revisi presensi', $errors->first('revision'));
        $this->assertStringContainsString('Daftar status presensi', $errors->first('statuses'));
    }
}
