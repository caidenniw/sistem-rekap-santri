<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportsTest extends TestCase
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

    private function studentId(string $code = '001'): int
    {
        return DB::table('students')->where('student_number', $code)->value('id');
    }

    private function record(string $activity, string $date, array $statuses): void
    {
        $row = DB::table('activities')->where('name', $activity)->first();
        $options = DB::table('attendance_statuses')->pluck('id', 'code');
        $values = array_map(fn ($code) => $options[$code], $statuses);
        $this->actor($row->category)->put("/presensi/{$row->id}/$date", ['revision' => 0, 'statuses' => $values])->assertRedirect();
    }

    public function test_period_report_counts_persisted_rows_and_scopes_staff(): void
    {
        $a = $this->studentId();
        $this->record('Salat Zuhur', '2025-01-10', [$a => 'HADIR']);
        $this->record('Salat Subuh', '2025-01-10', [$a => 'IZIN']);
        $this->record('Tahfiz', '2025-01-10', [$a => 'SAKIT', $this->studentId('002') => 'ALPA']);

        $page = $this->actor('admin')->get('/rekap?'.self::DAY)->assertOk()
            ->assertSeeInOrder(['Tahfiz', 'Salat Subuh', 'Salat Zuhur']);
        $page->assertSee('4 data kehadiran')->assertSee('Hadir: 1')->assertSee('Izin: 1')
            ->assertSee('Sakit: 1')->assertSee('Alpa: 1');

        $this->get('/rekap?'.self::DAY."&student_id=$a")->assertOk()
            ->assertSee('Ahmad Fadhil Ramadhan')->assertSee('3 data kehadiran')->assertDontSee('Muhammad Rizky Pratama');
        $this->get('/rekap?from=2025-01-12&to=2025-01-12')->assertSee('Belum ada presensi yang tercatat pada periode ini.');
        $this->get('/rekap?from=2025-01-10')->assertUnprocessable()->assertDontSee('Hadir: 1');
        $this->get('/rekap?from=2025-01-12&to=2025-01-10')->assertUnprocessable();

        $this->actor('akademik')->get('/rekap?'.self::DAY)->assertOk()->assertSee('Salat Zuhur')->assertDontSee('Tahfiz')->assertDontSee('Salat Subuh');
        $this->get('/rekap?'.self::DAY.'&category=pengasuhan')->assertForbidden();
        $this->get('/rekap/cetak?'.self::DAY.'&category=pengasuhan')->assertForbidden();
        $this->actor('wakur')->get('/rekap/cetak?'.self::DAY)->assertOk()->assertSee('Pondok Pesantren Syech Ahmad Chatib Al Minangkabawi');
    }

    public function test_activity_matrix_and_student_summary_show_totals_and_detail(): void
    {
        $a = $this->studentId();
        $b = $this->studentId('002');
        $this->record('Salat Zuhur', '2025-01-10', [$a => 'HADIR']);
        $this->record('Salat Subuh', '2025-01-10', [$a => 'IZIN']);
        $this->record('Tahfiz', '2025-01-10', [$a => 'SAKIT', $b => 'ALPA']);

        $this->actor('wakur')->get('/rekap/kegiatan?'.self::DAY)->assertOk()
            ->assertSee('Jumlah kehadiran per kegiatan dan status')->assertDontSee('PBM')->assertSee('Tahfiz')
            ->assertSee('Salat Subuh')->assertSee('Salat Zuhur')->assertSee('Hadir')->assertSee('Total');

        $this->get('/rekap/santri?'.self::DAY)->assertOk()
            ->assertSee('Jumlah kehadiran per santri')->assertSee('Ahmad Fadhil Ramadhan')->assertSee('Muhammad Rizky Pratama')
            ->assertSeeInOrder(['Ahmad Fadhil Ramadhan', '001', '1', '1', '1', '0', '3'])
            ->assertSeeInOrder(['Muhammad Rizky Pratama', '002', '0', '0', '0', '1', '1']);

        $this->get("/rekap/santri/$a?".self::DAY)->assertOk()
            ->assertSee('Rekap Ahmad Fadhil Ramadhan')->assertSee('3 data kehadiran')
            ->assertSee('Salat Zuhur')->assertSee('Salat Subuh')->assertSee('Tahfiz');

        $this->actor('akademik')->get('/rekap/kegiatan?'.self::DAY)->assertOk()
            ->assertSee('Salat Zuhur')->assertDontSee('Tahfiz')->assertDontSee('Salat Subuh');
    }

    public function test_print_keeps_all_filtered_records_and_supports_each_mode(): void
    {
        $student = $this->studentId();
        $activity = DB::table('activities')->where('name', 'Salat Zuhur')->value('id');
        $actor = User::where('email', 'akademik@example.test')->value('id');
        $status = DB::table('attendance_statuses')->where('code', 'HADIR')->value('id');
        for ($day = 1; $day <= 26; $day++) {
            $session = DB::table('attendance_sessions')->insertGetId(['activity_id' => $activity, 'attendance_date' => sprintf('2024-12-%02d', $day)]);
            DB::table('attendance_records')->insert(['attendance_session_id' => $session, 'student_id' => $student, 'attendance_status_id' => $status, 'recorded_by' => $actor, 'updated_by' => $actor]);
        }
        $query = "?from=2024-12-01&to=2024-12-26&student_id=$student";
        $first = $this->actor('admin')->get('/rekap'.$query)->assertOk()->assertSee('26 data kehadiran')->assertSee('26/12/2024')->assertDontSee('<th scope="row">01/12/2024</th>', false);
        $second = $this->get('/rekap'.$query.'&page=2')->assertOk()->assertSee('26 data kehadiran')->assertSee('<th scope="row">01/12/2024</th>', false)->assertDontSee('<th scope="row">02/12/2024</th>', false);
        $this->assertSame(25, substr_count($first->getContent(), '<th scope="row">'));
        $this->assertSame(1, substr_count($second->getContent(), '<th scope="row">'));

        $print = $this->get('/rekap/cetak'.$query.'&mode=periode')->assertOk()->assertSee('Pondok Pesantren Syech Ahmad Chatib Al Minangkabawi')->assertSee('26 data kehadiran');
        $this->assertSame(26, substr_count($print->getContent(), '<th scope="row">'));
        $this->get('/rekap/cetak?from=2024-12-01&to=2024-12-26&mode=kegiatan')->assertOk()->assertSee('Jumlah kehadiran per kegiatan dan status');
        $this->get('/rekap/cetak?from=2024-12-01&to=2024-12-26&mode=santri')->assertOk()->assertSee('Jumlah kehadiran per santri');
        $this->get('/rekap/cetak'.$query.'&mode=santri-detail')->assertOk()->assertSee('26 data kehadiran');
    }

    public function test_report_dates_outside_supported_range_are_rejected(): void
    {
        $this->actor('admin')->get('/rekap?from=0000-01-01&to=2025-01-20')->assertUnprocessable();
    }
}
