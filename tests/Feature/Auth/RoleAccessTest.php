<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_visiting_protected_routes(): void
    {
        foreach ([
            route('siswa.profil.index'),
            route('sekretaris.setoran.index'),
            route('guru-pj.verifikasi.index'),
            route('kepala-sekolah.persetujuan.index'),
            route('password.change.edit'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_visiting_login_is_redirected_by_is_guest_middleware(): void
    {
        $sekretaris = User::factory()->sekretaris()->create([
            'must_change_password' => false,
        ]);

        $this->actingAs($sekretaris)
            ->get(route('login'))
            ->assertRedirect(route('sekretaris.setoran.index'));

        $mustChange = User::factory()->create([
            'must_change_password' => true,
        ]);

        $this->actingAs($mustChange)
            ->get(route('login'))
            ->assertRedirect(route('password.change.edit'));
    }

    public function test_cross_role_access_returns_custom_403_page(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa', 'must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $roleRoutes = [
            'siswa' => route('siswa.profil.index'),
            'sekretaris' => route('sekretaris.setoran.index'),
            'guru_pj' => route('guru-pj.verifikasi.index'),
            'kepala_sekolah' => route('kepala-sekolah.persetujuan.index'),
        ];

        $users = [
            'siswa' => $siswa,
            'sekretaris' => $sekretaris,
            'guru_pj' => $guruPj,
            'kepala_sekolah' => $kepsek,
        ];

        foreach ($users as $userRole => $user) {
            foreach ($roleRoutes as $targetRole => $url) {
                $response = $this->actingAs($user)->get($url);

                if ($userRole === $targetRole || ($userRole === 'sekretaris' && $targetRole === 'siswa')) {
                    $response->assertOk();
                } else {
                    $response->assertStatus(403)
                        ->assertSee('Akses Halaman Tidak Diizinkan');
                }
            }
        }
    }
}
