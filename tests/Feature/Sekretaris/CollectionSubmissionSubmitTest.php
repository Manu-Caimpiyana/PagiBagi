<?php

namespace Tests\Feature\Sekretaris;

use App\Models\CollectionSubmission;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use App\Notifications\SubmissionSubmittedNotification;
use App\Services\Notifications\NotificationDispatcherService;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionSubmissionSubmitTest extends TestCase
{
    use RefreshDatabase;

    private function createReadySubmissionContext(): array
    {
        $this->seed(FundSeeder::class);

        $masjid = Fund::where('code', 'MASJID')->firstOrFail();
        $pagiBerbagi = Fund::where('code', 'PAGI-BERBAGI')->firstOrFail();

        $rombel = Rombel::factory()->create(['name' => 'X PPLG 2']);
        $sekretaris = User::factory()->sekretaris()->create([
            'name' => 'Sekretaris X PPLG 2',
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

    public function test_submit_is_blocked_when_empty_discrepant_or_missing_cash_breakdown(): void
    {
        $ctx = $this->createReadySubmissionContext();

        // 1. Total digital masih 0 -> ditolak 422
        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.submit', $ctx['submission']), [])
            ->assertStatus(422);

        // 2. Digital 50.000, fisik masih 0 -> ditolak 422
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 50000],
                ],
            ])
            ->assertOk();

        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.submit', $ctx['submission']), [])
            ->assertStatus(422);

        // 3. Manipulasi DB: physical_amount = 50000 tetapi cash_breakdown kosong -> ditolak 422
        SubmissionFundTotal::where('submission_id', $ctx['submission']->id)
            ->where('fund_id', $ctx['masjid']->id)
            ->update(['physical_amount' => 50000, 'cash_breakdown' => null]);

        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.submit', $ctx['submission']), [])
            ->assertStatus(422);

        $this->assertSame('draft', $ctx['submission']->fresh()->status);
    }

    public function test_successful_submit_updates_status_history_locks_submission_and_prevents_resubmit(): void
    {
        $ctx = $this->createReadySubmissionContext();

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 50000],
                ],
            ])
            ->assertOk();

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'breakdown' => ['50000' => 1],
            ])
            ->assertOk();

        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.submit', $ctx['submission']), [
                'physical_form_handed_over' => true,
            ])
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertSessionHas('success');

        $fresh = $ctx['submission']->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertNotNull($fresh->submitted_at);
        $this->assertTrue($fresh->physical_form_handed_over);
        $this->assertCount(1, $fresh->status_history);
        $this->assertSame('submitted', $fresh->status_history[0]['status']);
        $this->assertSame('submitted', $fresh->status_history[0]['action']);
        $this->assertSame($ctx['sekretaris']->id, $fresh->status_history[0]['actor_id']);

        // Input & cash counter kini terkunci (422)
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 10000],
                ],
            ])
            ->assertStatus(422);

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'breakdown' => ['10000' => 1],
            ])
            ->assertStatus(422);

        // Kirim ulang ditolak (422)
        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.submit', $ctx['submission']), [])
            ->assertStatus(422);
    }

    public function test_submit_dispatches_unique_notification_to_active_guru_pj_only(): void
    {
        $ctx = $this->createReadySubmissionContext();

        $activeGuru1 = User::factory()->guruPj()->create(['is_active' => true]);
        $activeGuru2 = User::factory()->guruPj()->create(['is_active' => true]);
        $inactiveGuru = User::factory()->guruPj()->inactive()->create();
        $kepsek = User::factory()->kepalaSekolah()->create(['is_active' => true]);

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 20000],
                ],
            ]);

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'breakdown' => ['20000' => 1],
            ]);

        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.submit', $ctx['submission']), [])
            ->assertOk();

        $this->assertSame(1, $activeGuru1->notifications()->count());
        $this->assertSame(1, $activeGuru2->notifications()->count());
        $this->assertSame(0, $inactiveGuru->notifications()->count());
        $this->assertSame(0, $kepsek->notifications()->count());

        $notifData = $activeGuru1->notifications()->first()->data;
        $this->assertSame("/guru-pj/verifikasi/{$ctx['submission']->id}", $notifData['target_url']);
        $this->assertSame('submission', $notifData['category']);

        // Panggil dispatcher ulang dengan event_key sama -> tidak menduplikasi notifikasi
        $fresh = $ctx['submission']->fresh(['rombel', 'fundTotals']);
        app(NotificationDispatcherService::class)->dispatchUnique(
            [$activeGuru1, $activeGuru2],
            new SubmissionSubmittedNotification($fresh),
        );

        $this->assertSame(1, $activeGuru1->notifications()->count());
        $this->assertSame(1, $activeGuru2->notifications()->count());
    }

    public function test_physical_form_handover_can_be_updated_when_submitted_and_blocked_when_verified(): void
    {
        $ctx = $this->createReadySubmissionContext();

        $ctx['submission']->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'physical_form_handed_over' => false,
        ]);

        $this->actingAs($ctx['sekretaris'])
            ->patch(route('sekretaris.setoran.physical-handover', $ctx['submission']), [
                'physical_form_handed_over' => true,
            ])
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertSessionHas('success');

        $this->assertTrue($ctx['submission']->fresh()->physical_form_handed_over);

        $ctx['submission']->update(['status' => 'verified']);

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.physical-handover', $ctx['submission']), [
                'physical_form_handed_over' => false,
            ])
            ->assertStatus(422);
    }

    public function test_other_rombel_secretary_gets_403_on_submit_and_handover(): void
    {
        $ctx = $this->createReadySubmissionContext();
        $otherRombel = Rombel::factory()->create();
        $otherSecretary = User::factory()->sekretaris()->create([
            'rombel_id' => $otherRombel->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($otherSecretary)
            ->postJson(route('sekretaris.setoran.submit', $ctx['submission']), [])
            ->assertStatus(403);

        $this->actingAs($otherSecretary)
            ->patchJson(route('sekretaris.setoran.physical-handover', $ctx['submission']), [
                'physical_form_handed_over' => true,
            ])
            ->assertStatus(403);
    }
}
