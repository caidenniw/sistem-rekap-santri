<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleAccessTest extends TestCase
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

    private function activityId(string $name): int
    {
        return DB::table('activities')->where('name', $name)->value('id');
    }

    private function statusId(string $code): int
    {
        return DB::table('attendance_statuses')->where('code', $code)->value('id');
    }

    private function studentId(): int
    {
        return DB::table('students')->where('student_number', '001')->value('id');
    }

    public function test_each_role_sees_only_its_menu_and_routes(): void
    {
        $this->actor('admin')->get('/dashboard')->assertOk()
            ->assertSee('Data Santri')->assertSee('Data Kegiatan')->assertSee('Data Pengguna')
            ->assertSee('Status Kehadiran')->assertSee('Rekap Kehadiran')
            ->assertDontSee('Presensi PBM');

        $this->actor('akademik')->get('/dashboard')->assertOk()
            ->assertSee('Presensi PBM')->assertSee('Presensi Salat Zuhur')->assertSee('Presensi Salat Asar')
            ->assertSee('Rekap Kehadiran')->assertSee('Lihat data kehadiran kegiatan akademik Anda.')
            ->assertDontSee('Presensi Tahfiz')->assertDontSee('Presensi Salat Subuh')
            ->assertDontSee('Data Santri');

        $this->actor('pengasuhan')->get('/dashboard')->assertOk()
            ->assertSee('Presensi Tahfiz')->assertSee('Presensi Salat Subuh')->assertSee('Presensi Salat Magrib')
            ->assertSee('Presensi Salat Isya')->assertSee('Rekap Kehadiran')
            ->assertSee('Lihat data kehadiran kegiatan pengasuhan Anda.')
            ->assertDontSee('Presensi PBM')
            ->assertDontSee('Data Santri');

        $this->actor('wakur')->get('/dashboard')->assertOk()
            ->assertSee('Rekap Kehadiran')->assertSee('Rekap per Kegiatan')->assertSee('Rekap per Santri')
            ->assertSee('Cetak Laporan')->assertDontSee('Data Santri')->assertDontSee('Presensi PBM');

        $this->actor('admin')->get('/presensi')->assertForbidden();
        $this->actor('admin')->get('/santri')->assertOk();
        $this->actor('akademik')->get('/santri')->assertForbidden();
        $this->actor('akademik')->get('/presensi')->assertOk();
        $this->actor('pengasuhan')->get('/pengguna')->assertForbidden();
        $this->actor('pengasuhan')->get('/presensi')->assertOk();
        $this->actor('wakur')->get('/presensi')->assertForbidden();
        $this->actor('wakur')->get('/santri')->assertForbidden();
        $this->actor('wakur')->get('/rekap')->assertOk();
        $this->actor('wakur')->get('/rekap/kegiatan')->assertOk();
        $this->actor('wakur')->get('/rekap/santri')->assertOk();
        $this->actor('wakur')->get('/rekap/cetak')->assertOk();
    }

    public function test_salat_duty_and_activity_scope_are_split_between_staff(): void
    {
        $pbm = $this->activityId('PBM');
        $tahfiz = $this->activityId('Tahfiz');
        $subuh = $this->activityId('Salat Subuh');
        $zuhur = $this->activityId('Salat Zuhur');
        $asar = $this->activityId('Salat Asar');
        $magrib = $this->activityId('Salat Magrib');
        $isya = $this->activityId('Salat Isya');
        $payload = ['revision' => 0, 'statuses' => [$this->studentId() => $this->statusId('HADIR')]];

        foreach ([$pbm, $zuhur, $asar] as $allowed) {
            $this->actor('akademik')->get("/presensi/$allowed/2025-01-10")->assertOk();
        }
        foreach ([$tahfiz, $subuh, $magrib, $isya] as $forbidden) {
            $this->actor('akademik')->get("/presensi/$forbidden/2025-01-10")->assertNotFound();
        }
        $this->actor('akademik')->put("/presensi/$subuh/2025-01-10", $payload)->assertNotFound();

        foreach ([$tahfiz, $subuh, $magrib, $isya] as $allowed) {
            $this->actor('pengasuhan')->get("/presensi/$allowed/2025-01-10")->assertOk();
        }
        foreach ([$pbm, $zuhur, $asar] as $forbidden) {
            $this->actor('pengasuhan')->get("/presensi/$forbidden/2025-01-10")->assertNotFound();
        }
        $this->actor('pengasuhan')->put("/presensi/$zuhur/2025-01-10", $payload)->assertNotFound();
    }

    public function test_private_pages_keep_browser_safety_headers(): void
    {
        $this->actor('wakur');
        foreach (['/rekap' => 200, '/rekap/kegiatan' => 200, '/rekap/santri' => 200, '/santri' => 403] as $url => $status) {
            $response = $this->get($url)->assertStatus($status)
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'same-origin')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy', ''));
        }
    }
}
