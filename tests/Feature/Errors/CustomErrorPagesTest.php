<?php

namespace Tests\Feature\Errors;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_not_found_renders_custom_error_page(): void
    {
        $this->get('/halaman-yang-tidak-tersedia')
            ->assertStatus(404)
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('logo-pagibagi.svg');
    }

    public function test_405_method_not_allowed_renders_custom_error_page(): void
    {
        $user = User::factory()->create(['must_change_password' => false]);

        $this->actingAs($user)
            ->get('/logout')
            ->assertStatus(405)
            ->assertSee('405')
            ->assertSee('Metode Permintaan Tidak Diizinkan')
            ->assertSee('logo-pagibagi.svg');
    }

    public function test_429_too_many_requests_renders_custom_error_page(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.authenticate'), [
                'identifier' => 'rate-limit-test',
                'password' => 'wrong',
            ])->assertStatus(302);
        }

        $this->post(route('login.authenticate'), [
            'identifier' => 'rate-limit-test',
            'password' => 'wrong',
        ])
            ->assertStatus(429)
            ->assertSee('429')
            ->assertSee('Terlalu Banyak Percobaan')
            ->assertSee('logo-pagibagi.svg');
    }

    public function test_all_custom_error_blade_views_render_cleanly(): void
    {
        $views = [
            '401' => 'Silakan Masuk Terlebih Dahulu',
            '403' => 'Akses Halaman Tidak Diizinkan',
            '404' => 'Halaman Tidak Ditemukan',
            '405' => 'Metode Permintaan Tidak Diizinkan',
            '419' => 'Sesi Halaman Telah Kedaluwarsa',
            '429' => 'Terlalu Banyak Percobaan',
            '500' => 'Terjadi Gangguan pada Server',
            '503' => 'Layanan Sedang Dalam Pemeliharaan',
        ];

        foreach ($views as $code => $expectedHeading) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString($code, $html);
            $this->assertStringContainsString($expectedHeading, $html);
            $this->assertStringContainsString('logo-pagibagi.svg', $html);
        }
    }
}
