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
            'physical_amount' => 0,
        ]);

        foreach ([$masjid, $pagiBerbagi] as $fund) {
            SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fund->id,
                'digital_amount' => 0,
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

    public function test_unified_cash_counter_matches_split_funds_with_single_bill_and_calculates_discrepancy(): void
    {
        $ctx = $this->createDraftContext();

        // Kasus nyata: siswa bayar Rp 5.000 ke Masjid + Rp 5.000 ke Pagi Berbagi memakai 1 lembar Rp 10.000,
        // ditambah kontribusi lain sehingga total gabungan = 262.000 (150k Masjid + 112k Pagi Berbagi).
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 150000],
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['pagiBerbagi']->id, 'amount' => 112000],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('grand_digital_total', 262000);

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
                'physical_amount' => 99999999, // harus diabaikan server
                'breakdown' => $breakdown,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'saved')
            ->assertJsonPath('digital_amount', 262000)
            ->assertJsonPath('physical_amount', 262000)
            ->assertJsonPath('discrepancy', 0)
            ->assertJsonPath('cash_breakdown.100000', 1)
            ->assertJsonPath('cash_breakdown.1000', 2);

        $freshSubmission = $ctx['submission']->fresh();
        $this->assertSame(262000, $freshSubmission->physical_amount);
        $this->assertSame($breakdown, $freshSubmission->cash_breakdown);

        // Tambah 1 lembar 5.000 -> Selisih Lebih +5.000
        $breakdown['5000'] = 5;
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'breakdown' => $breakdown,
            ])
            ->assertOk()
            ->assertJsonPath('physical_amount', 267000)
            ->assertJsonPath('discrepancy', 5000);

        // Kurangi jadi hanya 250.000 -> Selisih Kurang -12.000
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'breakdown' => ['100000' => 2, '50000' => 1],
            ])
            ->assertOk()
            ->assertJsonPath('physical_amount', 250000)
            ->assertJsonPath('discrepancy', -12000);
    }

    public function test_validation_rejects_negative_decimal_and_unknown_denominations(): void
    {
        $ctx = $this->createDraftContext();

        $invalidPayloads = [
            // Negatif
            ['breakdown' => ['10000' => -1]],
            // Desimal
            ['breakdown' => ['10000' => 1.5]],
            // String non-angka
            ['breakdown' => ['10000' => 'dua']],
            // Pecahan di luar 8 pecahan resmi PRD
            ['breakdown' => ['200' => 5]],
            ['breakdown' => ['2500' => 1]],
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

        // Simpan hitungan fisik gabungan 10.000 (1 lembar Rp 10.000)
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'breakdown' => ['10000' => 1],
            ])
            ->assertOk()
            ->assertJsonPath('discrepancy', 10000);

        // Update kontribusi digital: 5.000 Masjid + 5.000 Pagi Berbagi = 10.000 -> selisih 0
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 5000],
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['pagiBerbagi']->id, 'amount' => 5000],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('grand_digital_total', 10000)
            ->assertJsonPath('physical_amount', 10000)
            ->assertJsonPath('discrepancy', 0);

        $this->assertSame(1, $ctx['submission']->fresh()->cash_breakdown['10000']);
    }

    public function test_cash_counter_persists_on_reload_and_locks_when_read_only(): void
    {
        $ctx = $this->createDraftContext();

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'breakdown' => ['20000' => 3, '500' => 4],
            ])
            ->assertOk();

        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('Hitung Pecahan Uang Fisik Rombel')
            ->assertDontSee('role="tablist"', false)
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
