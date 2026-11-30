<?php

namespace Tests\Feature\Sekretaris;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContributionInputTest extends TestCase
{
    use RefreshDatabase;

    private function createDraftSubmissionWithSetup(): array
    {
        $this->seed(FundSeeder::class);

        $masjid = Fund::where('code', 'MASJID')->firstOrFail();
        $pagiBerbagi = Fund::where('code', 'PAGI-BERBAGI')->firstOrFail();
        $activeCampaign = Fund::factory()->create([
            'name' => 'Peduli Banjir',
            'type' => 'campaign',
            'status' => 'active',
        ]);

        $rombel = Rombel::factory()->create(['name' => 'X PPLG 1']);
        $sekretaris = User::factory()->sekretaris()->create([
            'name' => 'Sekretaris Kelas',
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);
        $siswaA = User::factory()->create([
            'name' => 'Ahmad Fauzan',
            'nis' => '12400001',
            'rombel_id' => $rombel->id,
            'is_active' => true,
        ]);
        $siswaB = User::factory()->create([
            'name' => 'Budi Santoso',
            'nis' => '12400002',
            'rombel_id' => $rombel->id,
            'is_active' => true,
        ]);

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretaris->id,
            'status' => 'draft',
            'physical_form_handed_over' => false,
        ]);

        foreach ([$masjid, $pagiBerbagi, $activeCampaign] as $fund) {
            SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fund->id,
                'digital_amount' => 0,
                'physical_amount' => 0,
            ]);
        }

        return compact('rombel', 'sekretaris', 'siswaA', 'siswaB', 'submission', 'masjid', 'pagiBerbagi', 'activeCampaign');
    }

    public function test_authorization_and_non_draft_status_guards(): void
    {
        $ctx = $this->createDraftSubmissionWithSetup();
        $rombelLain = Rombel::factory()->create();

        $siswa = $ctx['siswaA']->forceFill(['must_change_password' => false]);
        $siswa->save();
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $sekretarisLain = User::factory()->sekretaris()->create([
            'rombel_id' => $rombelLain->id,
            'must_change_password' => false,
        ]);

        $payload = [
            'items' => [
                ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 5000],
            ],
        ];

        foreach ([$siswa, $guruPj, $kepsek, $sekretarisLain] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), $payload)
                ->assertStatus(403);
        }

        foreach (['submitted', 'verified', 'revision_requested'] as $lockedStatus) {
            $ctx['submission']->update(['status' => $lockedStatus]);

            $this->actingAs($ctx['sekretaris'])
                ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), $payload)
                ->assertStatus(422);
        }
    }

    public function test_upsert_contributions_saves_rows_updates_digital_totals_and_is_idempotent(): void
    {
        $ctx = $this->createDraftSubmissionWithSetup();

        $response = $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 5000],
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['pagiBerbagi']->id, 'amount' => 2500],
                    ['user_id' => $ctx['siswaB']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 3000],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('status', 'saved')
            ->assertJsonPath('grand_digital_total', 10500)
            ->assertJsonPath("fund_totals.{$ctx['masjid']->id}.digital_amount", 8000)
            ->assertJsonPath("fund_totals.{$ctx['pagiBerbagi']->id}.digital_amount", 2500);

        $this->assertDatabaseHas('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaA']->id,
            'fund_id' => $ctx['masjid']->id,
            'amount' => 5000,
        ]);
        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['masjid']->id,
            'digital_amount' => 8000,
        ]);

        // Update nominal siswa A pada masjid (tidak menduplikasi baris)
        $secondResponse = $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 10000],
                ],
            ]);

        $secondResponse->assertOk()
            ->assertJsonPath('grand_digital_total', 15500)
            ->assertJsonPath("fund_totals.{$ctx['masjid']->id}.digital_amount", 13000);

        $this->assertSame(1, Contribution::query()
            ->where('submission_id', $ctx['submission']->id)
            ->where('user_id', $ctx['siswaA']->id)
            ->where('fund_id', $ctx['masjid']->id)
            ->count());
        $this->assertSame(3, Contribution::where('submission_id', $ctx['submission']->id)->count());
    }

    public function test_zero_or_empty_amount_does_not_create_row_and_deletes_existing_contribution(): void
    {
        $ctx = $this->createDraftSubmissionWithSetup();

        // Kirim 0 dan null sejak awal -> tidak boleh membuat baris di contributions
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 0],
                    ['user_id' => $ctx['siswaB']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => null],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('grand_digital_total', 0);

        $this->assertDatabaseCount('contributions', 0);

        // Simpan nilai > 0 terlebih dahulu
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 5000],
                    ['user_id' => $ctx['siswaB']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 2000],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('grand_digital_total', 7000);

        $this->assertDatabaseCount('contributions', 2);

        // Ubah siswa A menjadi 0 dan siswa B menjadi null -> kedua baris dihapus
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 0],
                    ['user_id' => $ctx['siswaB']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => null],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('grand_digital_total', 0)
            ->assertJsonPath("fund_totals.{$ctx['masjid']->id}.digital_amount", 0);

        $this->assertDatabaseCount('contributions', 0);
        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['masjid']->id,
            'digital_amount' => 0,
        ]);
    }

    public function test_validation_rejects_invalid_amounts_foreign_or_inactive_students_and_inactive_funds(): void
    {
        $ctx = $this->createDraftSubmissionWithSetup();

        $rombelLain = Rombel::factory()->create();
        $siswaRombelLain = User::factory()->create(['rombel_id' => $rombelLain->id, 'is_active' => true]);
        $siswaNonaktif = User::factory()->inactive()->create(['rombel_id' => $ctx['rombel']->id]);
        $inactiveFund = Fund::factory()->create(['status' => 'completed']);

        $invalidPayloads = [
            // Negatif
            ['items' => [['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => -100]]],
            // Desimal
            ['items' => [['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 2500.5]]],
            // String non-angka
            ['items' => [['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 'lima ribu']]],
            // Siswa rombel lain
            ['items' => [['user_id' => $siswaRombelLain->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 5000]]],
            // Siswa nonaktif
            ['items' => [['user_id' => $siswaNonaktif->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 5000]]],
            // Dana non-active
            ['items' => [['user_id' => $ctx['siswaA']->id, 'fund_id' => $inactiveFund->id, 'amount' => 5000]]],
        ];

        foreach ($invalidPayloads as $payload) {
            $this->actingAs($ctx['sekretaris'])
                ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), $payload)
                ->assertStatus(422);
        }

        $this->assertDatabaseCount('contributions', 0);
    }

    public function test_saved_contributions_persist_on_reload_and_lock_when_read_only(): void
    {
        $ctx = $this->createDraftSubmissionWithSetup();

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 4500],
                    ['user_id' => $ctx['siswaA']->id, 'fund_id' => $ctx['activeCampaign']->id, 'amount' => 3000],
                ],
            ])
            ->assertOk();

        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('value="4500"', false)
            ->assertSee('value="3000"', false)
            ->assertSee('Rp 7.500')
            ->assertSee('data-editable="true"', false)
            ->assertSee($ctx['activeCampaign']->name);

        $ctx['submission']->update(['status' => 'submitted']);

        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('data-editable="false"', false)
            ->assertSee('Terkunci (Baca-Saja)')
            ->assertSee('disabled', false);
    }
}
