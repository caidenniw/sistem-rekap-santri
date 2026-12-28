<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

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

    private function student(string $number = '001'): int
    {
        return DB::table('students')->where('student_number', $number)->value('id');
    }

    private function statusId(string $code): int
    {
        return DB::table('attendance_statuses')->where('code', $code)->value('id');
    }

    private function attendanceUrl(string $activity, string $date = '2025-01-10'): string
    {
        $id = DB::table('activities')->where('name', $activity)->value('id');

        return "/presensi/$id/$date";
    }

    public function test_blank_entries_are_not_absences_and_sessions_are_distinct(): void
    {
        $a = $this->student();
        $b = $this->student('002');
        $subuh = $this->attendanceUrl('Salat Subuh');
        $this->actor('pengasuhan')->put($subuh, ['revision' => 0, 'statuses' => [$a => null]])->assertRedirect()->assertSessionHas('status', 'Tidak ada perubahan.');
        $this->assertDatabaseCount('attendance_sessions', 0);
        $this->put($subuh, ['revision' => 0, 'statuses' => [$a => $this->statusId('HADIR'), $b => null]])->assertRedirect();
        $this->put($this->attendanceUrl('Tahfiz'), ['revision' => 0, 'statuses' => [$a => $this->statusId('SAKIT'), $b => $this->statusId('ALPA')]])->assertRedirect();
        $this->assertDatabaseCount('attendance_sessions', 2);
        $this->assertDatabaseCount('attendance_records', 3);
        $this->get($subuh)->assertSee('Belum diisi');
        $this->assertDatabaseCount('attendance_changes', 3);
    }

    public function test_invalid_date_scope_and_batch_never_write_partially(): void
    {
        $a = $this->student();
        $b = $this->student('002');
        $subuh = $this->attendanceUrl('Salat Subuh');
        $input = ['revision' => 0, 'statuses' => [$a => $this->statusId('HADIR'), $b => $this->statusId('HADIR')]];
        $this->actor('akademik')->get($subuh)->assertNotFound();
        $this->put($subuh, $input)->assertNotFound();
        $this->actor('pengasuhan')->get($this->attendanceUrl('Salat Subuh', '2025-02-30'))->assertUnprocessable();
        $this->put($this->attendanceUrl('Salat Subuh', '2025-01-21'), $input)->assertUnprocessable();
        $this->put($subuh, ['revision' => 0, 'statuses' => array_fill(1, 101, $this->statusId('HADIR'))])->assertSessionHasErrors('statuses');
        $this->put($this->attendanceUrl('PBM'), $input)->assertNotFound();
        $this->assertDatabaseCount('attendance_sessions', 0);
    }

    public function test_corrections_require_reason_and_cannot_overwrite_newer_revision(): void
    {
        $a = $this->student();
        $subuh = $this->attendanceUrl('Salat Subuh');
        $this->actor('pengasuhan')->from($subuh)->put($subuh, ['revision' => 0, 'statuses' => [$a => $this->statusId('HADIR')]])->assertRedirect();
        $change = ['revision' => 1, 'statuses' => [$a => $this->statusId('IZIN')]];
        $this->put($subuh, $change)->assertSessionHasErrors("reasons.$a");
        $this->put($subuh, $change + ['reasons' => [$a => 'Koreksi lembar presensi']])->assertRedirect();
        $this->put($subuh, ['revision' => 1, 'statuses' => [$a => $this->statusId('ALPA')], 'reasons' => [$a => 'Tab lama']])->assertStatus(409)->assertSee('Muat ulang');
        $this->get("$subuh/riwayat/$a")->assertOk()->assertSee('Koreksi lembar presensi')->assertDontSee('Tab lama');
        $this->assertDatabaseCount('attendance_changes', 2);
        $this->assertDatabaseHas('attendance_records', ['student_id' => $a, 'attendance_status_id' => $this->statusId('IZIN')]);
    }

    public function test_archived_data_remains_correctable_without_allowing_new_entries(): void
    {
        $a = $this->student();
        $b = $this->student('002');
        $subuh = $this->attendanceUrl('Salat Subuh');
        $sakit = $this->statusId('SAKIT');
        $this->actor('pengasuhan')->from($subuh)->put($subuh, ['revision' => 0, 'statuses' => [$a => $sakit]])->assertRedirect();
        DB::table('students')->where('id', $a)->update(['is_active' => false]);
        DB::table('activities')->where('name', 'Salat Subuh')->update(['is_active' => false]);
        DB::table('attendance_statuses')->where('id', $sakit)->update(['is_active' => false]);
        $this->get($subuh)->assertOk()->assertSee('Ahmad Fadhil Ramadhan')->assertDontSee('Muhammad Rizky Pratama');
        $this->put($subuh, ['revision' => 1, 'statuses' => [$a => $sakit]])->assertRedirect()->assertSessionHas('status', 'Tidak ada perubahan.');
        $this->put($subuh, ['revision' => 1, 'statuses' => [$b => $this->statusId('HADIR')]])->assertSessionHasErrors("statuses.$b");
        $this->put($this->attendanceUrl('Tahfiz'), ['revision' => 0, 'statuses' => [$b => $sakit]])->assertSessionHasErrors("statuses.$b");
        $this->put($this->attendanceUrl('Tahfiz'), ['revision' => 0, 'statuses' => [$a => $this->statusId('HADIR')]])->assertSessionHasErrors("statuses.$a");
        $this->put($subuh, ['revision' => 1, 'statuses' => [$a => $this->statusId('HADIR')], 'reasons' => [$a => 'Koreksi arsip']])->assertRedirect();
        $this->assertDatabaseHas('attendance_records', ['student_id' => $a, 'attendance_status_id' => $this->statusId('HADIR')]);
        $this->assertDatabaseCount('attendance_records', 1);
    }

    public function test_invalid_attendance_keeps_user_in_same_session_without_trusting_referer(): void
    {
        $session = $this->attendanceUrl('Salat Subuh').'?q=Contoh&page=2';
        $this->actor('pengasuhan')->withHeader('Referer', 'https://example.org/unrelated')
            ->put($session, ['revision' => 0, 'statuses' => 'invalid'])
            ->assertRedirect($session)->assertSessionHasErrors('statuses');
        $this->assertDatabaseCount('attendance_sessions', 0);
    }

    public function test_impossible_storage_dates_cannot_open_presensi(): void
    {
        $this->actor('pengasuhan')->get($this->attendanceUrl('Salat Subuh', '0000-01-01'))->assertUnprocessable();
    }

    public function test_attendance_page_counts_only_saved_records_on_current_page(): void
    {
        $url = $this->attendanceUrl('Salat Subuh');
        $this->actor('pengasuhan')->put($url, ['revision' => 0, 'statuses' => [$this->student() => $this->statusId('HADIR')]])->assertRedirect();
        $this->get($url)->assertOk()->assertSeeText('Sudah tersimpan: 1 dari 13 santri di halaman ini');
        $this->get($url.'?q=Rizky')->assertOk()->assertSeeText('Sudah tersimpan: 0 dari 1 santri di halaman ini');
    }
}
