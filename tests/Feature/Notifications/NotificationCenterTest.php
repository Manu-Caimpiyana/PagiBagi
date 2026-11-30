<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\BaseAppNotification;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private function createTestNotification(User $user, array $overrides = []): DatabaseNotification
    {
        $id = (string) Str::uuid();

        return $user->notifications()->create([
            'id' => $id,
            'type' => 'App\\Notifications\\TestNotification',
            'data' => array_merge([
                'event_key' => 'test.event:'.$id,
                'category' => 'submission',
                'action' => 'submitted',
                'title' => 'Setoran Baru Kelas X',
                'message' => 'Menunggu verifikasi Guru PJ.',
                'target_url' => '/guru-pj/verifikasi',
                'entity_type' => 'submission',
                'entity_id' => 1,
            ], $overrides['data'] ?? []),
            'read_at' => $overrides['read_at'] ?? null,
        ]);
    }

    public function test_only_guru_pj_kepala_sekolah_and_sekretaris_can_access_notifications_and_bell(): void
    {
        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $this->actingAs($siswa)->get(route('notifikasi.index'))->assertStatus(403);
        $this->actingAs($siswa)->get(route('notifikasi.summary'))->assertStatus(403);
        $this->actingAs($siswa)->post(route('notifikasi.read-all'))->assertStatus(403);
        $this->actingAs($siswa)->get(route('siswa.profil.index'))->assertOk()->assertDontSee('data-notif-root', false);

        foreach ([$sekretaris, $guruPj, $kepsek] as $allowed) {
            $this->actingAs($allowed)->get(route('notifikasi.index'))
                ->assertOk()
                ->assertSee('data-notif-root', false);
            $this->actingAs($allowed)->getJson(route('notifikasi.summary'))->assertOk();
        }
    }

    public function test_dispatch_unique_deduplicates_same_event_key_and_allows_distinct_event_keys(): void
    {
        $guruPj = User::factory()->guruPj()->create(['is_active' => true]);
        $dispatcher = app(NotificationDispatcherService::class);

        $makeNotification = function (string $eventKey): BaseAppNotification {
            return new class($eventKey) extends BaseAppNotification
            {
                public function __construct(private readonly string $key) {}

                public function eventKey(): string
                {
                    return $this->key;
                }

                public function toDatabase(object $notifiable): array
                {
                    return [
                        'event_key' => $this->key,
                        'category' => 'submission',
                        'title' => 'Setoran Masuk',
                        'message' => 'Silakan periksa setoran.',
                        'target_url' => '/guru-pj/verifikasi',
                        'entity_type' => 'submission',
                        'entity_id' => 10,
                    ];
                }
            };
        };

        $dispatcher->dispatchUnique([$guruPj], $makeNotification('submission.submitted:10:1000'));
        $dispatcher->dispatchUnique([$guruPj], $makeNotification('submission.submitted:10:1000'));

        $this->assertSame(1, $guruPj->notifications()->count());

        $dispatcher->dispatchUnique([$guruPj], $makeNotification('submission.submitted:10:2000'));
        $this->assertSame(2, $guruPj->notifications()->count());
    }

    public function test_summary_endpoint_returns_exact_unread_count_and_max_ten_items(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        for ($i = 1; $i <= 8; $i++) {
            $this->createTestNotification($guruPj, ['data' => ['title' => "Unread {$i}"]]);
        }
        for ($i = 1; $i <= 4; $i++) {
            $this->createTestNotification($guruPj, ['data' => ['title' => "Read {$i}"], 'read_at' => now()]);
        }

        $response = $this->actingAs($guruPj)->getJson(route('notifikasi.summary'));
        $response->assertOk()
            ->assertJsonPath('unread_count', 8);

        $this->assertCount(10, $response->json('items'));
    }

    public function test_open_marks_read_redirects_safely_and_blocks_idor_or_open_redirect(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $otherGuru = User::factory()->guruPj()->create(['must_change_password' => false]);

        $ownNotif = $this->createTestNotification($guruPj, [
            'data' => ['target_url' => '/guru-pj/verifikasi'],
        ]);

        $this->actingAs($guruPj)
            ->get(route('notifikasi.open', $ownNotif->id))
            ->assertRedirect('/guru-pj/verifikasi');

        $this->assertNotNull($ownNotif->fresh()->read_at);

        // IDOR attempt by another user
        $this->actingAs($otherGuru)
            ->get(route('notifikasi.open', $ownNotif->id))
            ->assertStatus(404);

        // Open redirect prevention
        $evilNotif = $this->createTestNotification($guruPj, [
            'data' => ['target_url' => 'https://evil.test/phish'],
        ]);

        $this->actingAs($guruPj)
            ->get(route('notifikasi.open', $evilNotif->id))
            ->assertRedirect(route('guru-pj.verifikasi.index'));
    }

    public function test_mark_all_as_read_only_updates_authenticated_users_notifications(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $this->createTestNotification($guruPj);
        $this->createTestNotification($guruPj);
        $this->createTestNotification($kepsek);

        $this->actingAs($guruPj)
            ->post(route('notifikasi.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $guruPj->fresh()->unreadNotifications()->count());
        $this->assertSame(1, $kepsek->fresh()->unreadNotifications()->count());
    }

    public function test_index_filters_unread_vs_all_accurately(): void
    {
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);

        $this->createTestNotification($sekretaris, ['data' => ['title' => 'Item Belum Dibaca']]);
        $this->createTestNotification($sekretaris, ['data' => ['title' => 'Item Sudah Dibaca'], 'read_at' => now()]);

        $unreadResponse = $this->actingAs($sekretaris)
            ->get(route('notifikasi.index', ['tab' => 'unread']))
            ->assertOk();

        $unreadItems = $unreadResponse->viewData('notifications');
        $this->assertCount(1, $unreadItems);
        $this->assertSame('Item Belum Dibaca', $unreadItems->first()->data['title']);

        $allResponse = $this->actingAs($sekretaris)
            ->get(route('notifikasi.index', ['tab' => 'all']))
            ->assertOk();

        $this->assertCount(2, $allResponse->viewData('notifications'));
    }
}
