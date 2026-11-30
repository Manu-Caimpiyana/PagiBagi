<?php

namespace Tests\Feature\GuruPj;

use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentSecretaryRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_appointing_secretary_demotes_previous_secretary_in_same_rombel_only(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombelA = Rombel::factory()->create();
        $rombelB = Rombel::factory()->create();

        $oldSecretaryA = User::factory()->sekretaris()->create(['rombel_id' => $rombelA->id]);
        $candidateA = User::factory()->create(['rombel_id' => $rombelA->id, 'is_active' => true]);
        $secretaryB = User::factory()->sekretaris()->create(['rombel_id' => $rombelB->id]);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.appoint-secretary', $candidateA))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('sekretaris', $candidateA->fresh()->role);
        $this->assertSame('siswa', $oldSecretaryA->fresh()->role);
        $this->assertSame('sekretaris', $secretaryB->fresh()->role);
    }

    public function test_inactive_student_cannot_be_appointed_as_secretary(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombel = Rombel::factory()->create();
        $inactive = User::factory()->inactive()->create(['rombel_id' => $rombel->id]);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.appoint-secretary', $inactive))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('siswa', $inactive->fresh()->role);
    }

    public function test_guru_pj_can_manually_revoke_secretary_role(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombel = Rombel::factory()->create();
        $secretary = User::factory()->sekretaris()->create(['rombel_id' => $rombel->id]);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.revoke-secretary', $secretary))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('siswa', $secretary->fresh()->role);
    }

    public function test_moving_secretary_to_another_rombel_auto_demotes_to_siswa(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombelA = Rombel::factory()->create();
        $rombelB = Rombel::factory()->create();
        $rayon = Rayon::factory()->create();

        $secretary = User::factory()->sekretaris()->create([
            'nis' => '12510001',
            'name' => 'Sekretaris Pindah',
            'rombel_id' => $rombelA->id,
            'rayon_id' => $rayon->id,
        ]);

        $this->actingAs($guruPj)
            ->put(route('guru-pj.akun.update', $secretary), [
                'nis' => '12510001',
                'name' => 'Sekretaris Pindah',
                'rombel_id' => $rombelB->id,
                'rayon_id' => $rayon->id,
            ])
            ->assertRedirect(route('guru-pj.akun.index'))
            ->assertSessionHas('success');

        $secretary->refresh();
        $this->assertSame($rombelB->id, $secretary->rombel_id);
        $this->assertSame('siswa', $secretary->role);
    }

    public function test_deactivating_secretary_via_toggle_or_bulk_auto_demotes_to_siswa(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombelA = Rombel::factory()->create();
        $rombelB = Rombel::factory()->create();

        $secToggle = User::factory()->sekretaris()->create(['rombel_id' => $rombelA->id, 'is_active' => true]);
        $secBulk = User::factory()->sekretaris()->create(['rombel_id' => $rombelB->id, 'is_active' => true]);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.toggle-status', $secToggle))
            ->assertRedirect();

        $secToggle->refresh();
        $this->assertFalse($secToggle->is_active);
        $this->assertSame('siswa', $secToggle->role);

        $this->actingAs($guruPj)
            ->patch(route('guru-pj.akun.bulk-status'), [
                'action' => 'deactivate',
                'user_ids' => [$secBulk->id],
            ])
            ->assertRedirect();

        $secBulk->refresh();
        $this->assertFalse($secBulk->is_active);
        $this->assertSame('siswa', $secBulk->role);
    }

    public function test_warning_banner_lists_rombels_with_active_students_without_secretary(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombelNeedsSec = Rombel::factory()->create(['name' => 'PPLG XII-1']);
        $rombelHasSec = Rombel::factory()->create(['name' => 'PPLG XII-2']);

        $student = User::factory()->create(['rombel_id' => $rombelNeedsSec->id, 'is_active' => true]);
        User::factory()->sekretaris()->create(['rombel_id' => $rombelHasSec->id, 'is_active' => true]);

        $response = $this->actingAs($guruPj)->get(route('guru-pj.akun.index'));
        $response->assertOk();
        $this->assertTrue($response->viewData('rombelsWithoutSecretary')->contains('id', $rombelNeedsSec->id));
        $this->assertFalse($response->viewData('rombelsWithoutSecretary')->contains('id', $rombelHasSec->id));

        // Appointing a secretary clears the warning for that rombel
        $this->actingAs($guruPj)->patch(route('guru-pj.akun.appoint-secretary', $student));

        $afterResponse = $this->actingAs($guruPj)->get(route('guru-pj.akun.index'));
        $this->assertFalse($afterResponse->viewData('rombelsWithoutSecretary')->contains('id', $rombelNeedsSec->id));
    }
}
