<?php

namespace Tests\Feature\Sekretaris;

use App\Models\CollectionSubmission;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartCashCounterTest extends TestCase
{
    use RefreshDatabase;

    private function createDraftContext(): array
    {
        $this->seed(FundSeeder::class);

        $masjid = Fund::where('code', 'MASJID')->firstOrFail();
        $pagiBerbagi = Fund::where('code', 'PAGI-BERBAGI')->firstOrFail();

        $rombel = Rombel::factory()->create(['name' => 'XII PPLG 1']);
        $sekretaris = User::factory()->sekretaris()->create([
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);
        $siswa = User::factory()->create([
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

        foreach ([$masjid, $pagiBerbagi] as $fund) {
            SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fund->id,
                'digital_amount' => 0,
                'physical_amount' => 0,
            ]);
        }

        return compact('rombel', 'sekretaris', 'siswa', 'submission', 'masjid', 'pagiBerbagi');
    }

    public function test_authorization_and_non_draft_status_guards(): void
    {
        $ctx = $this->createDraftContext();
        $otherRombel = Rombel::factory()->create();
        $otherSecretary = User::factory()->sekretaris()->create([
            'rombel_id' => $otherRombel->id,
            'must_change_password' => false,
        ]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $payload = [
            'fund_id' => $ctx['masjid']->id,
            'breakdown' => ['10000' => 1],
        ];

        foreach ([$otherSecretary, $guruPj] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), $payload)
                ->assertStatus(403);
        }

        foreach (['submitted', 'verified', 'revision_requested'] as $lockedStatus) {
            $ctx['submission']->update(['status' => $lockedStatus]);

            $this->actingAs($ctx['sekretaris'])
                ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), $payload)
                ->assertStatus(422);
        }
    }

    public function test_eight_denominations_calculation_json_storage_and_discrepancy(): void
    {
        $ctx = $this->createDraftContext();

        // Set digital_amount masjid = 262.000 lewat endpoint kontribusi US-05
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 262000],
                ],
            ])
            ->assertOk();

        // 1*100k + 2*50k + 0*20k + 3*10k + 4*5k + 5*2k + 2*1k + 0*500 = 262.000 (Cocok)
        $breakdown = [
            '100000' => 1,
            '50000' => 2,
            '20000' => 0,
            '10000' => 3,
            '5000' => 4,
            '2000' => 5,
            '1000' => 2,
            '500' => 0,
        ];

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'physical_amount' => 99999999, // harus diabaikan server
                'breakdown' => $breakdown,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'saved')
            ->assertJsonPath('fund_id', $ctx['masjid']->id)
            ->assertJsonPath('digital_amount', 262000)
            ->assertJsonPath('physical_amount', 262000)
            ->assertJsonPath('discrepancy', 0)
            ->assertJsonPath('cash_breakdown.100000', 1)
            ->assertJsonPath('cash_breakdown.1000', 2);

        $fundTotal = SubmissionFundTotal::where('submission_id', $ctx['submission']->id)
            ->where('fund_id', $ctx['masjid']->id)
            ->firstOrFail();

        $this->assertSame(262000, $fundTotal->physical_amount);
        $this->assertSame($breakdown, $fundTotal->cash_breakdown);

        // Tambah 1 lembar 5.000 -> Selisih Lebih +5.000
        $breakdown['5000'] = 5;
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'breakdown' => $breakdown,
            ])
            ->assertOk()
            ->assertJsonPath('physical_amount', 267000)
            ->assertJsonPath('discrepancy', 5000);

        // Kurangi jadi hanya 250.000 -> Selisih Kurang -12.000
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'breakdown' => ['100000' => 2, '50000' => 1],
            ])
            ->assertOk()
            ->assertJsonPath('physical_amount', 250000)
            ->assertJsonPath('discrepancy', -12000);
    }

    public function test_validation_rejects_negative_decimal_unknown_denomination_and_inactive_fund(): void
    {
        $ctx = $this->createDraftContext();
        $inactiveFund = Fund::factory()->create(['status' => 'completed']);

        $invalidPayloads = [
            // Negatif
            ['fund_id' => $ctx['masjid']->id, 'breakdown' => ['10000' => -1]],
            // Desimal
            ['fund_id' => $ctx['masjid']->id, 'breakdown' => ['10000' => 1.5]],
            // String non-angka
            ['fund_id' => $ctx['masjid']->id, 'breakdown' => ['10000' => 'dua']],
            // Pecahan di luar 8 pecahan resmi PRD
            ['fund_id' => $ctx['masjid']->id, 'breakdown' => ['200' => 5]],
            ['fund_id' => $ctx['masjid']->id, 'breakdown' => ['2500' => 1]],
            // Dana non-active
            ['fund_id' => $inactiveFund->id, 'breakdown' => ['10000' => 1]],
        ];

        foreach ($invalidPayloads as $payload) {
            $this->actingAs($ctx['sekretaris'])
                ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), $payload)
                ->assertStatus(422);
        }
    }

    public function test_digital_updates_preserve_cash_counter_and_sync_discrepancy(): void
    {
        $ctx = $this->createDraftContext();

        // Simpan hitungan fisik 50.000
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['pagiBerbagi']->id,
                'breakdown' => ['50000' => 1],
            ])
            ->assertOk()
            ->assertJsonPath('discrepancy', 50000);

        // Update kontribusi digital jadi 45.000 -> physical_amount tetap 50.000, discrepancy jadi +5.000
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['pagiBerbagi']->id, 'amount' => 45000],
                ],
            ])
            ->assertOk()
            ->assertJsonPath("fund_totals.{$ctx['pagiBerbagi']->id}.digital_amount", 45000)
            ->assertJsonPath("fund_totals.{$ctx['pagiBerbagi']->id}.physical_amount", 50000)
            ->assertJsonPath("fund_totals.{$ctx['pagiBerbagi']->id}.discrepancy", 5000);

        $fundTotal = SubmissionFundTotal::where('submission_id', $ctx['submission']->id)
            ->where('fund_id', $ctx['pagiBerbagi']->id)
            ->firstOrFail();

        $this->assertSame(1, $fundTotal->cash_breakdown['50000']);
    }

    public function test_cash_counter_persists_on_reload_and_locks_when_read_only(): void
    {
        $ctx = $this->createDraftContext();

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'breakdown' => ['20000' => 3, '500' => 4],
            ])
            ->assertOk();

        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('Smart Cash Counter')
            ->assertSee('Rp 62.000')
            ->assertSee('Selisih Lebih +Rp 62.000');

        $ctx['submission']->update(['status' => 'verified']);

        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('data-cash-counter', false)
            ->assertSee('data-editable="false"', false)
            ->assertDontSee('Simpan Hitungan Fisik');
    }
}
