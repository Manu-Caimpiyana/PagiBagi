<?php

namespace Tests\Feature\Sekretaris;

use App\Models\CollectionSubmission;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CollectionSubmissionRevisionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createRevisionRequestedContext(): array
    {
        $this->seed(FundSeeder::class);

        $masjid = Fund::where('code', 'MASJID')->firstOrFail();
        $pagiBerbagi = Fund::where('code', 'PAGI-BERBAGI')->firstOrFail();

        $rombel = Rombel::factory()->create(['name' => 'XI PPLG 2']);
        $sekretaris = User::factory()->sekretaris()->create([
            'name' => 'Siti Aisyah',
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);
        $siswa = User::factory()->create([
            'rombel_id' => $rombel->id,
            'is_active' => true,
        ]);
        $guruPj = User::factory()->guruPj()->create([
            'name' => 'Budi Santoso',
            'is_active' => true,
        ]);

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretaris->id,
            'submitted_at' => '2026-11-27 08:15:00',
            'status' => 'revision_requested',
            'verified_by' => $guruPj->id,
            'verification_note' => 'Jumlah uang fisik Infak Masjid kurang Rp 10.000 dari catatan.',
            'status_history' => [
                [
                    'status' => 'submitted',
                    'action' => 'submitted',
                    'actor_id' => $sekretaris->id,
                    'actor_name' => $sekretaris->name,
                    'at' => '2026-11-27T08:15:00+07:00',
                    'note' => 'Map fisik diserahkan bersamaan',
                ],
                [
                    'status' => 'revision_requested',
                    'action' => 'revision_requested',
                    'actor_id' => $guruPj->id,
                    'actor_name' => $guruPj->name,
                    'at' => '2026-11-27T09:05:00+07:00',
                    'note' => 'Jumlah uang fisik Infak Masjid kurang Rp 10.000 dari catatan.',
                ],
            ],
        ]);

        foreach ([$masjid, $pagiBerbagi] as $fund) {
            SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fund->id,
                'digital_amount' => 0,
                'physical_amount' => 0,
            ]);
        }

        return compact('rombel', 'sekretaris', 'siswa', 'guruPj', 'submission', 'masjid', 'pagiBerbagi');
    }

    public function test_opening_submission_auto_reads_notifications_and_blocks_foreign_secretaries(): void
    {
        $ctx = $this->createRevisionRequestedContext();
        $otherRombel = Rombel::factory()->create();
        $otherSecretary = User::factory()->sekretaris()->create([
            'rombel_id' => $otherRombel->id,
            'must_change_password' => false,
        ]);

        // Buat notifikasi revisi belum dibaca milik sekretaris
        $ctx['sekretaris']->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\SubmissionRevisionRequestedNotification',
            'data' => [
                'event_key' => "submission.decided:{$ctx['submission']->id}:revision_requested:1",
                'category' => 'submission',
                'title' => 'Setoran Perlu Revisi',
                'message' => $ctx['submission']->verification_note,
                'target_url' => "/sekretaris/setoran/{$ctx['submission']->id}",
                'entity_type' => 'submission',
                'entity_id' => $ctx['submission']->id,
            ],
            'read_at' => null,
        ]);

        $this->assertSame(1, $ctx['sekretaris']->unreadNotifications()->count());

        // Sekretaris rombel lain ditolak 403
        $this->actingAs($otherSecretary)
            ->post(route('sekretaris.setoran.start-revision', $ctx['submission']))
            ->assertStatus(403);

        // Buka halaman setoran -> notifikasi otomatis dibaca + banner & timeline tampil
        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('Perlu Revisi dari Guru PJ')
            ->assertSee($ctx['submission']->verification_note)
            ->assertSee('Mulai Perbaiki Setoran')
            ->assertSee('Timeline Riwayat Status Setoran')
            ->assertSee('Diminta Revisi oleh Guru PJ');

        $this->assertSame(0, $ctx['sekretaris']->fresh()->unreadNotifications()->count());
    }

    public function test_revision_requested_is_locked_until_start_revision_and_reopens_to_draft(): void
    {
        $ctx = $this->createRevisionRequestedContext();

        // Sebelum klik Mulai Perbaiki -> US-05 dan US-07 ditolak 422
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

        // Klik Mulai Perbaiki Setoran -> status menjadi draft & status_history bertambah
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.start-revision', $ctx['submission']))
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertSessionHas('success');

        $fresh = $ctx['submission']->fresh();
        $this->assertSame('draft', $fresh->status);
        $this->assertCount(3, $fresh->status_history);
        $this->assertSame('revision_started', $fresh->status_history[2]['action']);

        // Memanggil start-revision saat sudah draft ditolak 422
        $this->actingAs($ctx['sekretaris'])
            ->postJson(route('sekretaris.setoran.start-revision', $fresh))
            ->assertStatus(422);

        // Catatan revisi tetap tampil saat draft pasca-revisi
        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $fresh))
            ->assertOk()
            ->assertSee('Catatan Revisi Guru PJ (Sedang Diperbaiki)')
            ->assertSee($ctx['submission']->verification_note)
            ->assertSee('Mulai Diperbaiki Sekretaris');

        // Input & cash counter kini terbuka
        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $fresh), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 10000],
                ],
            ])
            ->assertOk();
    }

    public function test_resubmitting_after_revision_creates_new_history_entry_and_new_guru_notification(): void
    {
        $ctx = $this->createRevisionRequestedContext();

        // Anggap Guru PJ sudah menerima 1 notifikasi pada pengiriman awal
        Carbon::setTestNow('2026-11-27 08:15:00');
        $ctx['guruPj']->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\SubmissionSubmittedNotification',
            'data' => [
                'event_key' => "submission.submitted:{$ctx['submission']->id}:".now()->timestamp,
                'category' => 'submission',
                'action' => 'submitted',
                'title' => 'Setoran Baru dari XI PPLG 2',
                'message' => 'Setoran awal',
                'target_url' => "/guru-pj/verifikasi/{$ctx['submission']->id}",
                'entity_type' => 'collection_submission',
                'entity_id' => $ctx['submission']->id,
            ],
        ]);

        // Sekretaris mulai perbaiki pada 09:15 dan kirim ulang pada 09:20
        Carbon::setTestNow('2026-11-27 09:15:00');
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.start-revision', $ctx['submission']))
            ->assertRedirect();

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $ctx['submission']), [
                'items' => [
                    ['user_id' => $ctx['siswa']->id, 'fund_id' => $ctx['masjid']->id, 'amount' => 20000],
                ],
            ])
            ->assertOk();

        $this->actingAs($ctx['sekretaris'])
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $ctx['submission']), [
                'fund_id' => $ctx['masjid']->id,
                'breakdown' => ['20000' => 1],
            ])
            ->assertOk();

        Carbon::setTestNow('2026-11-27 09:20:00');
        $this->actingAs($ctx['sekretaris'])
            ->post(route('sekretaris.setoran.submit', $ctx['submission']), [
                'physical_form_handed_over' => true,
            ])
            ->assertRedirect(route('sekretaris.setoran.show', $ctx['submission']));

        $fresh = $ctx['submission']->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertSame('2026-11-27 09:20:00', $fresh->submitted_at->format('Y-m-d H:i:s'));
        $this->assertCount(4, $fresh->status_history);
        $this->assertSame('resubmitted', $fresh->status_history[3]['action']);

        // Guru PJ sekarang punya 2 notifikasi (pengiriman awal + pengiriman ulang pasca-revisi)
        $this->assertSame(2, $ctx['guruPj']->notifications()->count());
        $latestNotif = $ctx['guruPj']->notifications()->latest('created_at')->first();
        $this->assertSame('resubmitted', $latestNotif->data['action']);
        $this->assertStringContainsString('Setoran Revisi', $latestNotif->data['title']);
    }

    public function test_null_status_history_renders_safely(): void
    {
        $ctx = $this->createRevisionRequestedContext();
        $ctx['submission']->update(['status_history' => null]);

        $this->actingAs($ctx['sekretaris'])
            ->get(route('sekretaris.setoran.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('Belum ada riwayat perubahan status yang tercatat pada setoran ini.');
    }
}
