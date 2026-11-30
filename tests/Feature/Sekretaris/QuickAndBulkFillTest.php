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

class QuickAndBulkFillTest extends TestCase
{
    use RefreshDatabase;

    private function createDraftContext(): array
    {
        $this->seed(FundSeeder::class);

        $masjid = Fund::where('code', 'MASJID')->firstOrFail();
        $pagiBerbagi = Fund::where('code', 'PAGI-BERBAGI')->firstOrFail();

        $rombel = Rombel::factory()->create(['name' => 'XI PPLG 1']);
        $sekretaris = User::factory()->sekretaris()->create([
            'name' => 'Sekretaris Kelas',
            'nis' => '12400001',
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);
        $siswaA = User::factory()->create([
            'name' => 'Ahmad Fauzan',
            'nis' => '12400002',
            'rombel_id' => $rombel->id,
            'is_active' => true,
        ]);
        $siswaB = User::factory()->create([
            'name' => 'Budi Santoso',
            'nis' => '12400003',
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

        return compact('rombel', 'sekretaris', 'siswaA', 'siswaB', 'submission', 'masjid', 'pagiBerbagi');
    }

    public function test_quick_fill_respects_exclusions_and_overwrite_flag(): void
    {
        $ctx = $this->createDraftContext();

        // Siswa A sudah punya nominal manual 10000
        Contribution::create([
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaA']->id,
            'fund_id' => $ctx['masjid']->id,
            'amount' => 10000,
        ]);

        // Quick fill 2000 tanpa overwrite, kecualikan siswaB
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.quick-fill', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'amount' => 2000,
                'excluded_user_ids' => [$ctx['siswaB']->id],
                'overwrite' => false,
            ])
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertSessionHas('success');

        // Siswa A tetap 10000, Sekretaris terisi 2000, Siswa B tetap 0 (tidak ada baris)
        $this->assertDatabaseHas('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaA']->id,
            'fund_id' => $ctx['masjid']->id,
            'amount' => 10000,
        ]);
        $this->assertDatabaseHas('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['sekretaris']->id,
            'fund_id' => $ctx['masjid']->id,
            'amount' => 2000,
        ]);
        $this->assertDatabaseMissing('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaB']->id,
            'fund_id' => $ctx['masjid']->id,
        ]);
        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['masjid']->id,
            'digital_amount' => 12000,
        ]);

        // Quick fill 3000 DENGAN overwrite = true, kecualikan siswaA -> siswaA jadi 0 (dihapus), siswaB & sekretaris jadi 3000
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.quick-fill', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'amount' => 3000,
                'excluded_user_ids' => [$ctx['siswaA']->id],
                'overwrite' => true,
            ])
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']));

        $this->assertDatabaseMissing('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaA']->id,
            'fund_id' => $ctx['masjid']->id,
        ]);
        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['masjid']->id,
            'digital_amount' => 6000,
        ]);
    }

    public function test_bulk_fill_applies_to_selected_students_and_rejects_foreign_students(): void
    {
        $ctx = $this->createDraftContext();
        $otherRombel = Rombel::factory()->create();
        $foreignStudent = User::factory()->create(['rombel_id' => $otherRombel->id, 'is_active' => true]);

        // Tolak siswa rombel lain
        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.bulk-fill', $ctx['submission']), [
                'fund_id' => $ctx['pagiBerbagi']->id,
                'user_ids' => [$ctx['siswaA']->id, $foreignStudent->id],
                'amount' => 5000,
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('contributions', 0);

        // Bulk fill hanya untuk siswaA & siswaB
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.bulk-fill', $ctx['submission']), [
                'fund_id' => $ctx['pagiBerbagi']->id,
                'user_ids' => [$ctx['siswaA']->id, $ctx['siswaB']->id],
                'amount' => 5000,
            ])
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertSessionHas('success');

        $this->assertSame(2, Contribution::where('submission_id', $ctx['submission']->id)->count());
        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['pagiBerbagi']->id,
            'digital_amount' => 10000,
        ]);
    }

    public function test_spreadsheet_paste_preview_enforces_all_or_nothing_and_applies_valid_rows(): void
    {
        $ctx = $this->createDraftContext();

        // Buat nama duplikat untuk uji ambiguitas nama tanpa NIS
        User::factory()->create([
            'name' => 'Ahmad Fauzan',
            'nis' => '12400099',
            'rombel_id' => $ctx['rombel']->id,
            'is_active' => true,
        ]);

        // Uji all-or-nothing: 1 baris valid + baris ambigu + baris tak dikenal + nominal desimal
        $invalidPaste = "12400003\t5000\nAhmad Fauzan\t2000\n99999999\t3000\n12400001\t2500.75";

        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.paste-preview', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'raw_text' => $invalidPaste,
            ])
            ->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonCount(3, 'errors');

        // Uji tempel valid (format Rp 5.000, 5,000, dan Nama unik)
        $validPaste = "12400002\tRp 5.000\nBudi Santoso\t3,000";

        $previewResponse = $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.paste-preview', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'raw_text' => $validPaste,
            ])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('affected_count', 2)
            ->assertJsonPath('current_fund_total', 0)
            ->assertJsonPath('new_fund_total', 8000);

        $resolvedItems = collect($previewResponse->json('resolved_items'))
            ->map(fn (array $item): array => [
                'user_id' => $item['user_id'],
                'amount' => $item['new_amount'],
            ])
            ->all();

        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.bulk-fill', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'items' => $resolvedItems,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'applied')
            ->assertJsonPath('grand_digital_total', 8000);

        $this->assertDatabaseHas('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaA']->id,
            'amount' => 5000,
        ]);
        $this->assertDatabaseHas('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaB']->id,
            'amount' => 3000,
        ]);
    }

    public function test_undo_restores_previous_state_for_last_action_only(): void
    {
        $ctx = $this->createDraftContext();

        // Langkah 1: Quick Fill 2000 ke seluruh kelas (total 6000)
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.quick-fill', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'amount' => 2000,
            ])
            ->assertRedirect();

        // Langkah 2: Bulk Fill siswaA menjadi 10000 dengan overwrite (total 14000)
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.bulk-fill', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'user_ids' => [$ctx['siswaA']->id],
                'amount' => 10000,
                'overwrite' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['masjid']->id,
            'digital_amount' => 14000,
        ]);

        // Undo hanya memulihkan Langkah 2 -> siswaA kembali 2000, total kembali 6000
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.undo-bulk', $ctx['submission']))
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contributions', [
            'submission_id' => $ctx['submission']->id,
            'user_id' => $ctx['siswaA']->id,
            'amount' => 2000,
        ]);
        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['masjid']->id,
            'digital_amount' => 6000,
        ]);

        // Undo kedua kali ditolak karena hanya 1 langkah terakhir
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.undo-bulk', $ctx['submission']))
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertSessionHas('error');
    }

    public function test_non_draft_submissions_and_other_rombels_are_rejected_and_panel_hidden(): void
    {
        $ctx = $this->createDraftContext();
        $otherRombel = Rombel::factory()->create();
        $otherSecretary = User::factory()->sekretaris()->create([
            'rombel_id' => $otherRombel->id,
            'must_change_password' => false,
        ]);

        $endpoints = [
            ['sekretaris.setoran.quick-fill', ['fund_id' => $ctx['masjid']->id, 'amount' => 2000]],
            ['sekretaris.setoran.bulk-fill', ['fund_id' => $ctx['masjid']->id, 'user_ids' => [$ctx['siswaA']->id], 'amount' => 2000]],
            ['sekretaris.setoran.paste-preview', ['fund_id' => $ctx['masjid']->id, 'raw_text' => "12400002\t2000"]],
            ['sekretaris.setoran.undo-bulk', []],
        ];

        foreach ($endpoints as [$routeName, $payload]) {
            $this->actingAs($otherSecretary)
                ->postJson(route($routeName, $ctx['submission']), $payload)
                ->assertStatus(403);
        }

        $ctx['submission']->update(['status' => 'submitted']);

        foreach ($endpoints as [$routeName, $payload]) {
            $this->actingAs($ctx['sekretaris'])
                ->postJson(route($routeName, $ctx['submission']), $payload)
                ->assertStatus(422);
        }

        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertDontSee('Isi Cepat / Tempel Excel');
    }
}
