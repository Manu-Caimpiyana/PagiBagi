<?php

namespace Tests\Feature\GuruPj;

use App\Models\CollectionSubmission;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_guru_pj_can_access_rombel_and_rayon_routes(): void
    {
        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $this->get(route('guru-pj.rombel.index'))->assertRedirect(route('login'));
        $this->get(route('guru-pj.rayon.index'))->assertRedirect(route('login'));

        foreach ([$siswa, $sekretaris, $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('guru-pj.rombel.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.rombel.bulk-move.form'))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.rayon.index'))->assertStatus(403);
        }

        $this->actingAs($guruPj)->get(route('guru-pj.rombel.index'))->assertOk();
        $this->actingAs($guruPj)->get(route('guru-pj.rombel.bulk-move.form'))->assertOk();
        $this->actingAs($guruPj)->get(route('guru-pj.rayon.index'))->assertOk();
    }

    public function test_rombel_composite_uniqueness_and_filtering(): void
    {
        $guruPj = User::factory()->guruPj()->create();

        // Create PPLG XI-1 for 2026/2027
        $this->actingAs($guruPj)
            ->post(route('guru-pj.rombel.store'), [
                'name' => 'PPLG XI-1',
                'academic_year' => '2026/2027',
                'grade_level' => 11,
            ])
            ->assertRedirect(route('guru-pj.rombel.index'));

        // Same name on different academic year is allowed
        $this->actingAs($guruPj)
            ->post(route('guru-pj.rombel.store'), [
                'name' => 'PPLG XI-1',
                'academic_year' => '2027/2028',
                'grade_level' => 11,
            ])
            ->assertRedirect(route('guru-pj.rombel.index'));

        // Duplicate name + academic year fails validation
        $this->actingAs($guruPj)
            ->post(route('guru-pj.rombel.store'), [
                'name' => 'PPLG XI-1',
                'academic_year' => '2026/2027',
                'grade_level' => 11,
            ])
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('rombels', 2);

        // Filter by academic year (HTML + Yajra DataTables AJAX)
        $this->actingAs($guruPj)
            ->get(route('guru-pj.rombel.index', ['academic_year' => '2027/2028']))
            ->assertOk();

        $ajaxResponse = $this->actingAs($guruPj)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('guru-pj.rombel.index', ['academic_year' => '2027/2028']))
            ->assertOk();

        $this->assertCount(1, $ajaxResponse->json('data'));
        $this->assertStringContainsString('2027/2028', $ajaxResponse->json('data.0.academic_year'));
    }

    public function test_rombel_cannot_be_deactivated_while_it_has_active_students(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombel = Rombel::factory()->create(['is_active' => true]);
        $student = User::factory()->create(['rombel_id' => $rombel->id, 'is_active' => true]);

        // Blocked while active student exists
        $this->actingAs($guruPj)
            ->patch(route('guru-pj.rombel.toggle-status', $rombel))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue($rombel->fresh()->is_active);

        // Once student is deactivated, rombel can be deactivated
        $student->update(['is_active' => false]);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.rombel.toggle-status', $rombel))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($rombel->fresh()->is_active);
    }

    public function test_bulk_move_transfers_students_demotes_secretary_and_rejects_inactive_target(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $oldRombel = Rombel::factory()->create(['name' => 'PPLG X-1', 'academic_year' => '2025/2026', 'is_active' => true]);
        $activeTarget = Rombel::factory()->create(['name' => 'PPLG XI-1', 'academic_year' => '2026/2027', 'is_active' => true]);
        $inactiveTarget = Rombel::factory()->create(['name' => 'PPLG XII-OLD', 'academic_year' => '2024/2025', 'is_active' => false]);

        $siswa = User::factory()->create(['rombel_id' => $oldRombel->id, 'is_active' => true]);
        $sekretaris = User::factory()->sekretaris()->create(['rombel_id' => $oldRombel->id, 'is_active' => true]);

        // Inactive target rombel is rejected
        $this->actingAs($guruPj)
            ->post(route('guru-pj.rombel.bulk-move'), [
                'target_rombel_id' => $inactiveTarget->id,
                'user_ids' => [$siswa->id, $sekretaris->id],
            ])
            ->assertSessionHasErrors(['target_rombel_id']);

        $this->assertSame($oldRombel->id, $siswa->fresh()->rombel_id);

        // Active target succeeds and auto-demotes sekretaris
        $this->actingAs($guruPj)
            ->post(route('guru-pj.rombel.bulk-move'), [
                'target_rombel_id' => $activeTarget->id,
                'user_ids' => [$siswa->id, $sekretaris->id],
            ])
            ->assertRedirect(route('guru-pj.rombel.index'))
            ->assertSessionHas('success');

        $this->assertSame($activeTarget->id, $siswa->fresh()->rombel_id);
        $this->assertSame($activeTarget->id, $sekretaris->fresh()->rombel_id);
        $this->assertSame('siswa', $sekretaris->fresh()->role);

        // Now oldRombel can be deactivated safely
        $this->actingAs($guruPj)
            ->patch(route('guru-pj.rombel.toggle-status', $oldRombel))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($oldRombel->fresh()->is_active);
    }

    public function test_rayon_crud_and_delete_guards_for_rombel_and_rayon(): void
    {
        $guruPj = User::factory()->guruPj()->create();

        // Create Rayon
        $this->actingAs($guruPj)
            ->post(route('guru-pj.rayon.store'), [
                'code' => 'cia-9',
                'name' => 'Ciawi 9',
                'mentor_name' => 'Ust. Budi',
            ])
            ->assertRedirect(route('guru-pj.rayon.index'));

        $rayon = Rayon::where('code', 'CIA-9')->firstOrFail();
        $this->assertSame('Ciawi 9', $rayon->name);

        // Update Rayon
        $this->actingAs($guruPj)
            ->put(route('guru-pj.rayon.update', $rayon), [
                'code' => 'cia-9',
                'name' => 'Ciawi Sembilan',
                'mentor_name' => 'Ust. Budi Santoso',
            ])
            ->assertRedirect(route('guru-pj.rayon.index'));
        $this->assertSame('Ciawi Sembilan', $rayon->fresh()->name);

        // Clean rombel & rayon can be deleted
        $cleanRombel = Rombel::factory()->create();
        $cleanRayon = Rayon::factory()->create();

        $this->actingAs($guruPj)->delete(route('guru-pj.rombel.destroy', $cleanRombel))->assertRedirect();
        $this->actingAs($guruPj)->delete(route('guru-pj.rayon.destroy', $cleanRayon))->assertRedirect();
        $this->assertDatabaseMissing('rombels', ['id' => $cleanRombel->id]);
        $this->assertDatabaseMissing('rayons', ['id' => $cleanRayon->id]);

        // Rayon referenced by soft-deleted student cannot be deleted
        $trashedStudent = User::factory()->create(['rayon_id' => $rayon->id]);
        $trashedStudent->delete();

        $this->actingAs($guruPj)
            ->delete(route('guru-pj.rayon.destroy', $rayon))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('rayons', ['id' => $rayon->id]);

        // Rombel referenced by collection_submissions cannot be deleted
        $rombelWithSub = Rombel::factory()->create();
        $submitter = User::factory()->sekretaris()->create();
        CollectionSubmission::create([
            'rombel_id' => $rombelWithSub->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $submitter->id,
            'status' => 'draft',
        ]);

        $this->actingAs($guruPj)
            ->delete(route('guru-pj.rombel.destroy', $rombelWithSub))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('rombels', ['id' => $rombelWithSub->id]);
    }
}
