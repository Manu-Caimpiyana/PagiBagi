<?php

namespace Tests\Feature\GuruPj;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StudentAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_guru_pj_can_access_student_account_routes(): void
    {
        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $this->get(route('guru-pj.akun.index'))->assertRedirect(route('login'));

        foreach ([$siswa, $sekretaris, $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('guru-pj.akun.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.akun.store'), [])->assertStatus(403);
        }

        $this->actingAs($guruPj)->get(route('guru-pj.akun.index'))->assertOk();
    }

    public function test_index_lists_only_students_and_secretaries_with_filters_and_search(): void
    {
        $guruPj = User::factory()->guruPj()->create(['name' => 'Pak Guru PJ']);
        $otherGuru = User::factory()->guruPj()->create(['name' => 'Guru Lain Tersembunyi']);
        $kepsek = User::factory()->kepalaSekolah()->create(['name' => 'Bu Kepsek']);

        $rombelA = Rombel::factory()->create(['name' => 'PPLG XI-1']);
        $rombelB = Rombel::factory()->create(['name' => 'TJKT X-1']);
        $rayonA = Rayon::factory()->create(['name' => 'Ciawi 1']);
        $rayonB = Rayon::factory()->create(['name' => 'Tajur 1']);

        $match = User::factory()->create([
            'nis' => '12400001',
            'name' => 'Ahmad Siswa',
            'rombel_id' => $rombelA->id,
            'rayon_id' => $rayonA->id,
            'is_active' => true,
        ]);

        $secretary = User::factory()->sekretaris()->create([
            'nis' => '12400002',
            'name' => 'Budi Sekretaris',
            'rombel_id' => $rombelB->id,
            'rayon_id' => $rayonB->id,
            'is_active' => false,
        ]);

        $trashed = User::factory()->create([
            'nis' => '12400003',
            'name' => 'Citra Terhapus',
            'rombel_id' => $rombelA->id,
            'rayon_id' => $rayonA->id,
        ]);
        $trashed->delete();

        // List excludes guru_pj, kepala_sekolah, and soft-deleted (HTML + Yajra DataTables AJAX)
        $this->actingAs($guruPj)
            ->get(route('guru-pj.akun.index'))
            ->assertOk();

        $ajaxResponse = $this->actingAs($guruPj)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('guru-pj.akun.index'))
            ->assertOk()
            ->assertSee('Ahmad Siswa')
            ->assertSee('Budi Sekretaris')
            ->assertDontSee('Guru Lain Tersembunyi')
            ->assertDontSee('Bu Kepsek')
            ->assertDontSee('Citra Terhapus');

        $listedIds = collect($ajaxResponse->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$match->id, $secretary->id], $listedIds);
        $this->assertNotContains($guruPj->id, $listedIds);
        $this->assertNotContains($otherGuru->id, $listedIds);
        $this->assertNotContains($kepsek->id, $listedIds);

        // Filter by search, rombel, rayon, role, status via Yajra DataTables AJAX
        $this->actingAs($guruPj)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('guru-pj.akun.index', [
                'q' => $match->nis,
                'rombel_id' => $rombelA->id,
                'rayon_id' => $rayonA->id,
                'role' => 'siswa',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertSee('Ahmad Siswa')
            ->assertDontSee('Budi Sekretaris');
    }

    public function test_guru_pj_can_create_student_with_random_8_char_password_and_unique_nis(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombel = Rombel::factory()->create();
        $rayon = Rayon::factory()->create();

        $response = $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.store'), [
                'nis' => ' 12500001 ',
                'name' => ' Siti Nurhaliza ',
                'rombel_id' => $rombel->id,
                'rayon_id' => $rayon->id,
            ]);

        $response->assertRedirect(route('guru-pj.akun.index'))
            ->assertSessionHas('generated_credential');

        $credential = session('generated_credential');
        $this->assertSame('single', $credential['mode']);
        $this->assertSame(8, strlen($credential['password']));
        $this->assertDoesNotMatchRegularExpression('/[0O1Il]/', $credential['password']);

        $student = User::where('nis', '12500001')->firstOrFail();
        $this->assertSame('Siti Nurhaliza', $student->name);
        $this->assertSame('siswa', $student->role);
        $this->assertTrue($student->is_active);
        $this->assertTrue($student->must_change_password);
        $this->assertNotSame($credential['password'], $student->password);
        $this->assertTrue(Hash::check($credential['password'], $student->password));

        // Duplicate NIS fails (active, inactive, and soft-deleted)
        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.store'), [
                'nis' => '12500001',
                'name' => 'Duplikat',
                'rombel_id' => $rombel->id,
                'rayon_id' => $rayon->id,
            ])
            ->assertSessionHasErrors(['nis']);

        $student->delete();
        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.store'), [
                'nis' => '12500001',
                'name' => 'Duplikat Soft Deleted',
                'rombel_id' => $rombel->id,
                'rayon_id' => $rayon->id,
            ])
            ->assertSessionHasErrors(['nis']);
    }

    public function test_guru_pj_cannot_manage_guru_pj_or_kepala_sekolah_accounts(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $otherGuru = User::factory()->guruPj()->create();
        $kepsek = User::factory()->kepalaSekolah()->create();
        $rombel = Rombel::factory()->create();
        $rayon = Rayon::factory()->create();

        foreach ([$otherGuru, $kepsek] as $protected) {
            $this->actingAs($guruPj)->get(route('guru-pj.akun.edit', $protected))->assertStatus(403);
            $this->actingAs($guruPj)->put(route('guru-pj.akun.update', $protected), [
                'nis' => '99999999',
                'name' => 'Hack',
                'rombel_id' => $rombel->id,
                'rayon_id' => $rayon->id,
            ])->assertStatus(403);
            $this->actingAs($guruPj)->patch(route('guru-pj.akun.reset-password', $protected))->assertStatus(403);
            $this->actingAs($guruPj)->patch(route('guru-pj.akun.toggle-status', $protected))->assertStatus(403);
            $this->actingAs($guruPj)->delete(route('guru-pj.akun.destroy', $protected))->assertStatus(403);
        }

        $student = User::factory()->create();
        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.bulk-status'), [
                'action' => 'deactivate',
                'user_ids' => [$student->id, $kepsek->id],
            ])
            ->assertStatus(403);

        $this->assertTrue($kepsek->fresh()->is_active);
        $this->assertTrue($student->fresh()->is_active);
    }

    public function test_reset_password_updates_hash_forces_change_and_allows_login(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $student = User::factory()->create([
            'nis' => '12500002',
            'password' => 'oldpass123',
            'must_change_password' => false,
        ]);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.reset-password', $student))
            ->assertRedirect(route('guru-pj.akun.index'))
            ->assertSessionHas('generated_credential');

        $credential = session('generated_credential');
        $student->refresh();

        $this->assertTrue($student->must_change_password);
        $this->assertTrue(Hash::check($credential['password'], $student->password));
        $this->assertFalse(Hash::check('oldpass123', $student->password));

        // Logout Guru PJ, login as student with new password -> intercepted to /ganti-kata-sandi
        $this->post(route('logout'));
        $this->post(route('login.authenticate'), [
            'identifier' => '12500002',
            'password' => $credential['password'],
        ])->assertRedirect(route('password.change.edit'));
    }

    public function test_toggle_and_bulk_status_update_accounts(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $studentA = User::factory()->create(['is_active' => true]);
        $studentB = User::factory()->create(['is_active' => true]);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.toggle-status', $studentA))
            ->assertRedirect();
        $this->assertFalse($studentA->fresh()->is_active);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.bulk-status'), [
                'action' => 'activate',
                'user_ids' => [$studentA->id, $studentB->id],
            ])
            ->assertRedirect();

        $this->assertTrue($studentA->fresh()->is_active);
        $this->assertTrue($studentB->fresh()->is_active);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.bulk-status'), [
                'action' => 'deactivate',
                'user_ids' => [$studentA->id, $studentB->id],
            ])
            ->assertRedirect();

        $this->assertFalse($studentA->fresh()->is_active);
        $this->assertFalse($studentB->fresh()->is_active);
    }

    public function test_soft_delete_works_without_history_and_is_blocked_when_history_exists(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombel = Rombel::factory()->create();
        $fund = Fund::factory()->create();

        $cleanStudent = User::factory()->create(['rombel_id' => $rombel->id]);
        $this->actingAs($guruPj)
            ->delete(route('guru-pj.akun.destroy', $cleanStudent))
            ->assertRedirect(route('guru-pj.akun.index'));

        $this->assertSoftDeleted('users', ['id' => $cleanStudent->id]);

        // Student with Contribution cannot be soft-deleted
        $contributor = User::factory()->create(['rombel_id' => $rombel->id]);
        $sekretaris = User::factory()->sekretaris()->create(['rombel_id' => $rombel->id]);
        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretaris->id,
            'status' => 'draft',
        ]);
        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $contributor->id,
            'fund_id' => $fund->id,
            'amount' => 5000,
        ]);

        $this->actingAs($guruPj)
            ->delete(route('guru-pj.akun.destroy', $contributor))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted('users', ['id' => $contributor->id]);

        // Secretary who submitted collection cannot be soft-deleted
        $this->actingAs($guruPj)
            ->delete(route('guru-pj.akun.destroy', $sekretaris))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted('users', ['id' => $sekretaris->id]);
    }

    public function test_student_import_routes_and_button_are_removed(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $this->actingAs($guruPj)
            ->get(route('guru-pj.akun.index'))
            ->assertOk()
            ->assertDontSee('Impor Excel')
            ->assertDontSee('akun-btn-import');

        foreach ([
            'guru-pj.akun.import.form',
            'guru-pj.akun.import.template',
            'guru-pj.akun.import.preview',
            'guru-pj.akun.import.preview.show',
            'guru-pj.akun.import.confirm',
            'guru-pj.akun.import.credentials',
        ] as $removedRoute) {
            $this->assertFalse(Route::has($removedRoute), "Route {$removedRoute} seharusnya sudah dihapus.");
        }

        $this->actingAs($guruPj)->get('/guru-pj/akun/impor/template')->assertNotFound();
        $this->actingAs($guruPj)->post('/guru-pj/akun/impor/pratinjau')->assertNotFound();
        $this->actingAs($guruPj)->post('/guru-pj/akun/impor/konfirmasi')->assertNotFound();
        $this->actingAs($guruPj)->get('/guru-pj/akun/impor/unduh-kredensial')->assertNotFound();
    }
}
