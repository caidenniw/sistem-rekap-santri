<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthAndMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_school_profile_is_available_without_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Syech Ahmad Chatib')
            ->assertSee('Penerimaan Santri Baru 2027/2028')
            ->assertSee('Sistem Rekap Kegiatan Santri');

        $this->get('/profil-pesantren')->assertRedirect('/');
        $this->get('/profil')->assertRedirect('/');
    }

    public function test_guests_are_redirected_and_login_normalizes_email(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        User::factory()->create(['email' => 'staff@example.test', 'role' => 'akademik', 'must_change_password' => false]);
        $this->post('/login', ['email' => 'STAFF@EXAMPLE.TEST', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/')->assertOk()->assertSee('Syech Ahmad Chatib');
        $this->get('/login')->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_sixth_bad_login_is_rate_limited_with_normalized_key(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['email' => 'Staff@example.test', 'password' => 'no'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'staff@example.test', 'password' => 'no'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_temporary_password_must_change_and_revokes_other_sessions(): void
    {
        $user = User::factory()->create(['role' => 'wakur', 'must_change_password' => true]);
        DB::table('sessions')->insert(['id' => 'other-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/kata-sandi');
        $this->get('/dashboard')->assertRedirect('/kata-sandi');
        $new = ['password' => 'ChangedPass123!', 'password_confirmation' => 'ChangedPass123!'];
        $this->put('/kata-sandi', $new + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put('/kata-sandi', $new + ['current_password' => 'password'])->assertRedirect('/dashboard');
        $this->assertDatabaseMissing('sessions', ['id' => 'other-session']);
        $this->get('/dashboard')->assertOk();
    }

    public function test_inactive_user_cannot_start_or_continue_session(): void
    {
        $user = User::factory()->create(['role' => 'pengasuhan', 'is_active' => false]);
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_master_preserves_student_code_and_prevents_duplicates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'must_change_password' => false]));
        $input = ['student_number' => '003', 'name' => 'Santri Contoh C'];
        $this->post('/santri', $input)->assertRedirect('/santri');
        $this->post('/santri', $input)->assertSessionHasErrors('student_number');
        $id = DB::table('students')->where('student_number', '003')->value('id');
        $this->get('/santri')->assertOk()->assertSee('003');
        $this->patch("/santri/$id/keaktifan", ['is_active' => false])->assertRedirect()
            ->assertSessionHas('status', 'Santri "Santri Contoh C" diarsipkan. Riwayat dan rekapnya tetap tersimpan.');
        $this->get('/santri')->assertOk()->assertDontSee('<th scope="row">Santri Contoh C</th>', false);
        $this->get('/santri?state=arsip')->assertSee('<th scope="row">Santri Contoh C</th>', false);
    }

    public function test_catalog_requires_group_and_keeps_name_unique_within_category(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'must_change_password' => false]));
        $activity = ['name' => 'Belajar', 'category' => 'akademik', 'group' => 'salat'];
        $this->post('/kegiatan', $activity)->assertRedirect('/kegiatan');
        $this->post('/kegiatan', $activity)->assertSessionHasErrors('name');
        $this->post('/kegiatan', array_replace($activity, ['category' => 'pengasuhan', 'group' => 'tahfiz']))->assertRedirect('/kegiatan');
        $this->post('/kegiatan', ['name' => 'Tanpa jenis', 'category' => 'akademik'])->assertSessionHasErrors('group');
        $this->assertDatabaseCount('activities', 2);

        $status = ['code' => 'SAKIT', 'label' => 'Sakit'];
        $this->post('/status-kehadiran', $status)->assertRedirect('/status-kehadiran');
        $this->post('/status-kehadiran', $status)->assertSessionHasErrors('code');
        $this->assertDatabaseCount('attendance_statuses', 1);
        $this->assertDatabaseHas('attendance_statuses', ['code' => 'SAKIT', 'label' => 'Sakit']);
    }

    public function test_admin_creates_staff_and_revokes_sessions_on_reset(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'must_change_password' => false]));
        $input = ['name' => 'Petugas Akademik', 'email' => 'AKADEMIK@EXAMPLE.TEST', 'role' => 'akademik', 'password' => 'TestingPass123!', 'password_confirmation' => 'TestingPass123!'];
        $this->post('/pengguna', $input)->assertRedirect('/pengguna');
        $user = User::where('email', 'akademik@example.test')->firstOrFail();
        $this->assertSame('akademik@example.test', $user->email);
        $this->assertTrue($user->must_change_password);
        DB::table('sessions')->insert(['id' => 'akademik-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->put("/pengguna/$user->id/kata-sandi", ['password' => 'TemporaryPass456!', 'password_confirmation' => 'TemporaryPass456!'])->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'akademik-session']);
        $this->post('/logout')->assertRedirect('/login');
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'TestingPass123!'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'TemporaryPass456!'])->assertRedirect('/kata-sandi');
        $this->get('/presensi')->assertRedirect('/kata-sandi');
        $user->update(['must_change_password' => false]);
        $this->actingAs($user->fresh())->get('/presensi')->assertOk();
        $this->get('/santri')->assertForbidden();
    }

    public function test_admin_can_change_role_but_not_to_admin_and_hadir_cannot_be_archived(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'must_change_password' => false]));
        $user = User::factory()->create(['role' => 'akademik', 'must_change_password' => false]);
        DB::table('sessions')->insert(['id' => 'old-role', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $base = ['name' => $user->name, 'email' => $user->email];

        $this->patch("/pengguna/$user->id", $base + ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->patch("/pengguna/$user->id", $base + ['role' => 'pengasuhan'])->assertRedirect('/pengguna');
        $this->assertSame('pengasuhan', $user->fresh()->role->value);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-role']);

        $this->post('/status-kehadiran', ['code' => 'HADIR', 'label' => 'Hadir']);
        $hadir = DB::table('attendance_statuses')->where('code', 'HADIR')->value('id');
        $this->patch("/status-kehadiran/$hadir", ['label' => 'Hadir tepat waktu'])->assertRedirect('/status-kehadiran');
        $this->assertDatabaseHas('attendance_statuses', ['id' => $hadir, 'label' => 'Hadir tepat waktu']);
        $this->patch("/status-kehadiran/$hadir/keaktifan", ['is_active' => '0'])->assertSessionHasErrors('is_active');
        $this->assertDatabaseHas('attendance_statuses', ['id' => $hadir, 'is_active' => true]);

        $this->post('/kegiatan', ['name' => 'Belajar', 'category' => 'akademik', 'group' => 'salat']);
        $activity = DB::table('activities')->where('name', 'Belajar')->value('id');
        $this->patch("/kegiatan/$activity", ['name' => 'Belajar', 'category' => 'pengasuhan', 'group' => 'tahfiz'])->assertRedirect('/kegiatan');
        $this->assertDatabaseHas('activities', ['id' => $activity, 'category' => 'pengasuhan', 'group' => 'tahfiz']);
    }

    public function test_invalid_master_value_returns_to_form_without_rendering_error(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'must_change_password' => false]));
        $this->followingRedirects()->from('/santri/buat')->post('/santri', ['student_number' => '001', 'name' => ['invalid']])
            ->assertOk()->assertSee('Nama harus berupa teks.');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_temporary_password_cannot_be_reused(): void
    {
        $password = 'TemporaryPass123!';
        $user = User::factory()->create(['role' => 'akademik', 'password' => $password]);
        $this->post('/login', ['email' => $user->email, 'password' => $password])->assertRedirect('/kata-sandi');
        $this->from('/kata-sandi')->put('/kata-sandi', ['current_password' => $password, 'password' => $password, 'password_confirmation' => $password])
            ->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_session_from_before_password_reset_cannot_open_home(): void
    {
        $user = User::factory()->create(['role' => 'akademik', 'must_change_password' => false]);
        $stamp = auth()->guard('web')->hashPasswordForCookie($user->getAuthPassword());
        $user->changePassword('ResetPassword123!', true);
        $this->actingAs($user->fresh())->withSession(['password_hash_web' => $stamp])->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_stale_request_cannot_overwrite_concurrent_admin_reset(): void
    {
        $stale = User::factory()->create(['role' => 'akademik', 'must_change_password' => false]);
        $stale->fresh()->changePassword('AdminResetPassword123!', true);
        $this->actingAs($stale)->from('/kata-sandi')->put('/kata-sandi', [
            'current_password' => 'password', 'password' => 'SelfChangePassword123!', 'password_confirmation' => 'SelfChangePassword123!',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue($stale->fresh()->must_change_password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('AdminResetPassword123!', $stale->fresh()->password));
    }

    public function test_matching_email_spellings_share_login_quota(): void
    {
        User::factory()->create(['role' => 'akademik', 'email' => 'stafé@example.test']);
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['email' => 'stafé@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'stafe@example.test', 'password' => 'wrong'])->assertTooManyRequests();
    }
}
