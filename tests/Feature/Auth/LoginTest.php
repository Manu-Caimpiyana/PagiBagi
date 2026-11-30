<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_can_login_with_nis_and_redirect_to_profil(): void
    {
        $siswa = User::factory()->create([
            'nis' => '12345610',
            'password' => 'secret123',
            'role' => 'siswa',
            'must_change_password' => false,
            'remember_token' => null,
        ]);

        $response = $this->post(route('login.authenticate'), [
            'identifier' => '12345610',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('siswa.profil.index'));
        $this->assertAuthenticatedAs($siswa);
        $this->assertNull($siswa->fresh()->remember_token);
        $this->assertSame(120, (int) config('session.lifetime'));
    }

    public function test_sekretaris_can_login_with_nis_and_redirect_to_setoran(): void
    {
        $sekretaris = User::factory()->sekretaris()->create([
            'nis' => '12345611',
            'password' => 'secret123',
            'must_change_password' => false,
        ]);

        $response = $this->post(route('login.authenticate'), [
            'identifier' => ' 12345611 ',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('sekretaris.setoran.index'));
        $this->assertAuthenticatedAs($sekretaris);
    }

    public function test_guru_pj_can_login_with_nip_or_email_case_insensitively(): void
    {
        $guru = User::factory()->guruPj()->create([
            'nip' => '198501012010011099',
            'email' => 'gurupj.test@pagibagi.sch.id',
            'password' => 'secret123',
            'must_change_password' => false,
        ]);

        // Login with NIP
        $this->post(route('login.authenticate'), [
            'identifier' => '198501012010011099',
            'password' => 'secret123',
        ])->assertRedirect(route('guru-pj.verifikasi.index'));
        $this->assertAuthenticatedAs($guru);

        // Logout then login with uppercase Email + spaces
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.authenticate'), [
            'identifier' => '  GURUPJ.TEST@PAGIBAGI.SCH.ID  ',
            'password' => 'secret123',
        ])->assertRedirect(route('guru-pj.verifikasi.index'));
        $this->assertAuthenticatedAs($guru);
    }

    public function test_kepala_sekolah_can_login_with_nip_or_email(): void
    {
        $kepsek = User::factory()->kepalaSekolah()->create([
            'nip' => '197805122005011099',
            'email' => 'kepsek.test@pagibagi.sch.id',
            'password' => 'secret123',
            'must_change_password' => false,
        ]);

        $this->post(route('login.authenticate'), [
            'identifier' => 'kepsek.test@pagibagi.sch.id',
            'password' => 'secret123',
        ])->assertRedirect(route('kepala-sekolah.persetujuan.index'));
        $this->assertAuthenticatedAs($kepsek);
    }

    public function test_invalid_credentials_and_empty_fields_are_rejected(): void
    {
        User::factory()->create([
            'nis' => '12345612',
            'password' => 'secret123',
            'must_change_password' => false,
        ]);

        $this->post(route('login.authenticate'), [])
            ->assertSessionHasErrors(['identifier', 'password']);

        $this->post(route('login.authenticate'), [
            'identifier' => '12345612',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors(['identifier']);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_and_deactivated_mid_session_is_logged_out(): void
    {
        $inactive = User::factory()->inactive()->create([
            'nis' => '12345613',
            'password' => 'secret123',
            'must_change_password' => false,
        ]);

        // Wrong password does not leak inactive status
        $this->post(route('login.authenticate'), [
            'identifier' => '12345613',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'identifier' => 'NIS/NIP/Email atau kata sandi tidak sesuai.',
        ]);

        // Correct password shows clear inactive message
        $this->post(route('login.authenticate'), [
            'identifier' => '12345613',
            'password' => 'secret123',
        ])->assertSessionHasErrors([
            'identifier' => 'Akun Anda sedang dinonaktifkan. Hubungi Guru PJ untuk informasi lebih lanjut.',
        ]);
        $this->assertGuest();

        // Active user deactivated mid-session
        $active = User::factory()->create([
            'nis' => '12345614',
            'password' => 'secret123',
            'must_change_password' => false,
        ]);

        $this->actingAs($active);
        $active->update(['is_active' => false]);

        $this->get(route('siswa.profil.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_soft_deleted_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'nis' => '12345615',
            'password' => 'secret123',
            'must_change_password' => false,
        ]);
        $user->delete();

        $this->post(route('login.authenticate'), [
            'identifier' => '12345615',
            'password' => 'secret123',
        ])->assertSessionHasErrors(['identifier']);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_attempts_per_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.authenticate'), [
                'identifier' => 'unknown-user',
                'password' => 'wrong',
            ])->assertStatus(302);
        }

        $this->post(route('login.authenticate'), [
            'identifier' => 'unknown-user',
            'password' => 'wrong',
        ])->assertStatus(429);
    }

    public function test_logout_requires_post_and_register_route_does_not_exist(): void
    {
        $user = User::factory()->create([
            'must_change_password' => false,
        ]);

        $this->get('/register')->assertStatus(404);
        $this->actingAs($user)->get('/logout')->assertStatus(405);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_is_stored_as_hash(): void
    {
        $user = User::factory()->create([
            'password' => 'plain-password-123',
        ]);

        $this->assertNotSame('plain-password-123', $user->password);
        $this->assertTrue(Hash::check('plain-password-123', $user->password));
    }
}
