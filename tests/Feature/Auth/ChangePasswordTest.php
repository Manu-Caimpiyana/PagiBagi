<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_must_change_password_is_redirected_after_login_and_intercepted_on_other_routes(): void
    {
        $siswa = User::factory()->create([
            'nis' => '12345620',
            'password' => 'initialpass1',
            'role' => 'siswa',
            'must_change_password' => true,
        ]);

        $this->post(route('login.authenticate'), [
            'identifier' => '12345620',
            'password' => 'initialpass1',
        ])->assertRedirect(route('password.change.edit'));

        // Accessing dashboard directly is intercepted back to /ganti-kata-sandi
        $this->get(route('siswa.profil.index'))
            ->assertRedirect(route('password.change.edit'));

        // Opening /ganti-kata-sandi is allowed
        $this->get(route('password.change.edit'))
            ->assertOk()
            ->assertSee('Ganti Kata Sandi');

        // Logging out is still allowed
        $this->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_change_validation_rules_are_enforced(): void
    {
        $guru = User::factory()->guruPj()->create([
            'nip' => '198501012010011055',
            'email' => 'guru.pass@pagibagi.sch.id',
            'password' => 'initialpass1',
            'must_change_password' => true,
        ]);

        // Too short & confirmation mismatch
        $this->actingAs($guru)
            ->put(route('password.change.update'), [
                'current_password' => 'initialpass1',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])->assertSessionHasErrors(['password']);

        // Same as current password
        $this->actingAs($guru)
            ->put(route('password.change.update'), [
                'current_password' => 'initialpass1',
                'password' => 'initialpass1',
                'password_confirmation' => 'initialpass1',
            ])->assertSessionHasErrors(['password']);

        // Same as NIP
        $this->actingAs($guru)
            ->put(route('password.change.update'), [
                'current_password' => 'initialpass1',
                'password' => '198501012010011055',
                'password_confirmation' => '198501012010011055',
            ])->assertSessionHasErrors(['password']);

        // Same as Email (case-insensitive)
        $this->actingAs($guru)
            ->put(route('password.change.update'), [
                'current_password' => 'initialpass1',
                'password' => 'GURU.PASS@PAGIBAGI.SCH.ID',
                'password_confirmation' => 'GURU.PASS@PAGIBAGI.SCH.ID',
            ])->assertSessionHasErrors(['password']);

        $this->assertTrue($guru->fresh()->must_change_password);
    }

    public function test_valid_password_change_updates_hash_and_clears_must_change_password_flag(): void
    {
        $siswa = User::factory()->create([
            'nis' => '12345621',
            'password' => 'initialpass1',
            'role' => 'siswa',
            'must_change_password' => true,
        ]);

        $this->actingAs($siswa)
            ->put(route('password.change.update'), [
                'current_password' => 'initialpass1',
                'password' => 'NewSecurePass99',
                'password_confirmation' => 'NewSecurePass99',
            ])->assertRedirect(route('siswa.profil.index'))
            ->assertSessionHas('success');

        $siswa->refresh();
        $this->assertFalse($siswa->must_change_password);
        $this->assertTrue(Hash::check('NewSecurePass99', $siswa->password));

        // Can now access dashboard freely
        $this->actingAs($siswa)
            ->get(route('siswa.profil.index'))
            ->assertOk();
    }
}
