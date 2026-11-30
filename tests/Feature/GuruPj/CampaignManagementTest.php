<?php

namespace Tests\Feature\GuruPj;

use App\Models\Fund;
use App\Models\User;
use App\Notifications\CampaignSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createCampaignFund(User $creator, array $overrides = []): Fund
    {
        return Fund::create(array_merge([
            'code' => 'CMP-2026-99',
            'name' => 'Peduli Bencana Sekolah',
            'type' => 'campaign',
            'slug' => 'peduli-bencana-sekolah-'.uniqid(),
            'description' => 'Penggalangan dana untuk membantu siswa terdampak bencana.',
            'target_amount' => 5000000,
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-01',
            'status' => 'draft',
            'created_by' => $creator->id,
        ], $overrides));
    }

    public function test_only_guru_pj_can_access_campaign_routes(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $campaign = $this->createCampaignFund($guruPj);

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('guru-pj.campaign.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.campaign.create'))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.campaign.store'), [])->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.campaign.show', $campaign))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.campaign.edit', $campaign))->assertStatus(403);
            $this->actingAs($unauthorized)->put(route('guru-pj.campaign.update', $campaign), [])->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.campaign.submit', $campaign))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.campaign.close', $campaign))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.campaign.cancel', $campaign))->assertStatus(403);
        }
    }

    public function test_create_draft_without_or_with_cover_and_generate_unique_slugs(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $this->actingAs($guruPj)
            ->post(route('guru-pj.campaign.store'), [
                'name' => 'Peduli Bencana Cianjur',
                'description' => 'Penggalangan dana kemanusiaan untuk warga terdampak gempa.',
                'target_amount' => 10000000,
                'start_date' => '2026-11-29',
                'end_date' => '2026-12-29',
                'action' => 'draft',
            ])
            ->assertRedirect();

        $this->actingAs($guruPj)
            ->post(route('guru-pj.campaign.store'), [
                'name' => 'Peduli Bencana Cianjur',
                'description' => 'Penggalangan dana kemanusiaan gelombang kedua untuk warga.',
                'target_amount' => 5000000,
                'start_date' => '2026-11-29',
                'end_date' => '2026-12-30',
                'cover' => UploadedFile::fake()->image('sampul.jpg'),
                'action' => 'draft',
            ])
            ->assertRedirect();

        $campaigns = Fund::query()->where('type', 'campaign')->orderBy('id')->get();
        $this->assertCount(2, $campaigns);
        $this->assertSame('peduli-bencana-cianjur', $campaigns[0]->slug);
        $this->assertNull($campaigns[0]->cover_path);
        $this->assertSame('peduli-bencana-cianjur-2', $campaigns[1]->slug);
        $this->assertNotNull($campaigns[1]->cover_path);
        Storage::disk('public')->assertExists($campaigns[1]->cover_path);

        $this->actingAs($guruPj)
            ->get(route('guru-pj.campaign.show', $campaigns[0]))
            ->assertOk()
            ->assertSee('PROGRAM KEBAIKAN PAGI BERBAGI');
    }

    public function test_submit_draft_or_rejected_notifies_active_kepala_sekolah_once(): void
    {
        Notification::fake();

        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $activeKepsek = User::factory()->kepalaSekolah()->create(['is_active' => true]);
        $inactiveKepsek = User::factory()->kepalaSekolah()->inactive()->create();

        $draft = $this->createCampaignFund($guruPj, ['status' => 'draft']);
        $rejected = $this->createCampaignFund($guruPj, [
            'code' => 'CMP-2026-98',
            'status' => 'rejected',
            'rejection_note' => 'Target terlalu besar.',
        ]);

        $this->actingAs($guruPj)
            ->post(route('guru-pj.campaign.submit', $draft))
            ->assertRedirect(route('guru-pj.campaign.show', $draft));

        $this->actingAs($guruPj)
            ->post(route('guru-pj.campaign.submit', $rejected))
            ->assertRedirect(route('guru-pj.campaign.show', $rejected));

        $this->assertSame('pending_approval', $draft->fresh()->status);
        $this->assertSame('pending_approval', $rejected->fresh()->status);
        $this->assertNull($rejected->fresh()->rejection_note);

        Notification::assertSentToTimes($activeKepsek, CampaignSubmittedNotification::class, 2);
        Notification::assertNotSentTo($inactiveKepsek, CampaignSubmittedNotification::class);
    }

    public function test_active_campaign_locks_target_and_period_allows_description_cover_update_and_close(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $oldCover = UploadedFile::fake()->image('old-cover.jpg')->store('campaigns', 'public');

        $campaign = $this->createCampaignFund($guruPj, [
            'name' => 'Renovasi Perpustakaan',
            'target_amount' => 8000000,
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-15',
            'status' => 'active',
            'cover_path' => $oldCover,
        ]);

        $this->actingAs($guruPj)
            ->put(route('guru-pj.campaign.update', $campaign), [
                'name' => 'Judul Diubah Paksa',
                'target_amount' => 99999999,
                'start_date' => '2026-01-01',
                'end_date' => '2027-12-31',
                'description' => 'Deskripsi terbaru campaign renovasi perpustakaan sekolah.',
                'cover' => UploadedFile::fake()->image('new-cover.jpg'),
            ])
            ->assertRedirect(route('guru-pj.campaign.show', $campaign));

        $campaign->refresh();
        $this->assertSame('Renovasi Perpustakaan', $campaign->name);
        $this->assertSame(8000000, $campaign->target_amount);
        $this->assertSame('2026-11-01', $campaign->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-15', $campaign->end_date->format('Y-m-d'));
        $this->assertSame('Deskripsi terbaru campaign renovasi perpustakaan sekolah.', $campaign->description);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($campaign->cover_path);

        $this->actingAs($guruPj)
            ->post(route('guru-pj.campaign.close', $campaign))
            ->assertRedirect(route('guru-pj.campaign.show', $campaign));

        $this->assertSame('completed', $campaign->fresh()->status);
    }

    public function test_cancel_guards_and_core_fund_returns_404(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $coreFund = Fund::create([
            'code' => 'INF',
            'name' => 'Infak Masjid',
            'type' => 'masjid',
            'slug' => 'infak-masjid',
            'status' => 'active',
        ]);

        $this->actingAs($guruPj)
            ->get(route('guru-pj.campaign.show', $coreFund))
            ->assertStatus(404);

        $active = $this->createCampaignFund($guruPj, ['status' => 'active']);
        $this->actingAs($guruPj)
            ->post(route('guru-pj.campaign.cancel', $active))
            ->assertSessionHasErrors('status');

        $draft = $this->createCampaignFund($guruPj, ['code' => 'CMP-2026-77', 'status' => 'draft']);
        $this->actingAs($guruPj)
            ->post(route('guru-pj.campaign.cancel', $draft))
            ->assertRedirect(route('guru-pj.campaign.show', $draft));
        $this->assertSame('cancelled', $draft->fresh()->status);
    }
}
