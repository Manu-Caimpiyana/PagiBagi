<?php

namespace Tests\Feature\KepalaSekolah;

use App\Models\Fund;
use App\Models\User;
use App\Notifications\CampaignDecidedNotification;
use App\Notifications\CampaignSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class CampaignApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function createPendingCampaign(User $creator, array $overrides = []): Fund
    {
        return Fund::create(array_merge([
            'code' => 'CMP-2026-01',
            'name' => 'Peduli Bencana Sekolah',
            'type' => 'campaign',
            'slug' => 'peduli-bencana-sekolah-'.Str::random(6),
            'description' => 'Penggalangan dana bantuan kemanusiaan.',
            'target_amount' => 5000000,
            'start_date' => '2026-11-29',
            'end_date' => '2026-12-29',
            'status' => 'pending_approval',
            'created_by' => $creator->id,
        ], $overrides));
    }

    public function test_only_kepala_sekolah_can_access_campaign_approval_and_core_fund_returns_404(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $campaign = $this->createPendingCampaign($guruPj);

        $coreFund = Fund::create([
            'code' => 'INF',
            'name' => 'Infak Masjid',
            'type' => 'masjid',
            'slug' => 'infak-masjid',
            'status' => 'active',
        ]);

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $guruPj] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('kepala-sekolah.persetujuan.index', ['tab' => 'campaign']))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('kepala-sekolah.persetujuan.campaign.show', $campaign))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('kepala-sekolah.persetujuan.campaign.approve', $campaign))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('kepala-sekolah.persetujuan.campaign.reject', $campaign), [
                'rejection_note' => 'Alasan penolakan.',
            ])->assertStatus(403);
        }

        $this->actingAs($kepsek)->get(route('kepala-sekolah.persetujuan.campaign.show', $coreFund))->assertStatus(404);
        $this->actingAs($kepsek)->post(route('kepala-sekolah.persetujuan.campaign.approve', $coreFund))->assertStatus(404);
        $this->actingAs($kepsek)->post(route('kepala-sekolah.persetujuan.campaign.reject', $coreFund), [
            'rejection_note' => 'Alasan penolakan.',
        ])->assertStatus(404);
    }

    public function test_show_campaign_auto_reads_notification_and_displays_details(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $campaign = $this->createPendingCampaign($guruPj);

        $kepsek->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => CampaignSubmittedNotification::class,
            'data' => [
                'event_key' => "campaign.submitted:{$campaign->id}:1",
                'category' => 'campaign',
                'action' => 'submitted',
                'title' => 'Persetujuan Campaign',
                'message' => 'Menunggu aktivasi',
                'target_url' => "/kepala-sekolah/persetujuan/campaign/{$campaign->id}",
                'entity_type' => 'fund',
                'entity_id' => $campaign->id,
            ],
        ]);

        $this->actingAs($kepsek)
            ->get(route('kepala-sekolah.persetujuan.index', ['tab' => 'campaign']))
            ->assertOk()
            ->assertSee($campaign->name);

        $this->actingAs($kepsek)
            ->get(route('kepala-sekolah.persetujuan.campaign.show', $campaign))
            ->assertOk()
            ->assertSee('5.000.000');

        $this->assertEquals(0, $kepsek->fresh()->unreadNotifications()->count());
    }

    public function test_approve_campaign_activates_fund_makes_it_available_for_submissions_and_notifies_creator(): void
    {
        Notification::fake();

        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $campaign = $this->createPendingCampaign($guruPj, [
            'rejection_note' => 'Catatan lama sebelum revisi.',
        ]);

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.campaign.approve', $campaign))
            ->assertRedirect(route('kepala-sekolah.persetujuan.campaign.show', $campaign));

        $campaign->refresh();
        $this->assertSame('active', $campaign->status);
        $this->assertSame($kepsek->id, $campaign->approved_by);
        $this->assertNotNull($campaign->approved_at);
        $this->assertNull($campaign->rejection_note);

        $this->assertTrue(
            Fund::query()->where('status', 'active')->whereKey($campaign->id)->exists()
        );

        Notification::assertSentTo($guruPj, CampaignDecidedNotification::class);
    }

    public function test_reject_campaign_requires_note_and_notifies_creator(): void
    {
        Notification::fake();

        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $campaign = $this->createPendingCampaign($guruPj);

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.campaign.reject', $campaign), [
                'rejection_note' => 'No',
            ])
            ->assertSessionHasErrors('rejection_note');

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.campaign.reject', $campaign), [
                'rejection_note' => 'Deskripsi rincian penerima manfaat perlu diperjelas.',
            ])
            ->assertRedirect(route('kepala-sekolah.persetujuan.campaign.show', $campaign));

        $campaign->refresh();
        $this->assertSame('rejected', $campaign->status);
        $this->assertSame($kepsek->id, $campaign->approved_by);
        $this->assertNull($campaign->approved_at);
        $this->assertSame('Deskripsi rincian penerima manfaat perlu diperjelas.', $campaign->rejection_note);

        Notification::assertSentTo($guruPj, CampaignDecidedNotification::class);
    }

    public function test_non_pending_approval_campaigns_cannot_be_approved_or_rejected(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach (['draft', 'active', 'rejected', 'completed', 'cancelled'] as $index => $status) {
            $campaign = $this->createPendingCampaign($guruPj, [
                'code' => "CMP-2026-1{$index}",
                'status' => $status,
            ]);

            $this->actingAs($kepsek)
                ->post(route('kepala-sekolah.persetujuan.campaign.approve', $campaign))
                ->assertSessionHasErrors('status');

            $this->actingAs($kepsek)
                ->post(route('kepala-sekolah.persetujuan.campaign.reject', $campaign), [
                    'rejection_note' => 'Alasan penolakan valid.',
                ])
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $campaign->fresh()->status);
        }
    }
}
