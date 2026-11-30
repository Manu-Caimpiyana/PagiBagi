<?php

namespace App\Notifications;

use App\Models\Fund;

class CampaignSubmittedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly Fund $fund,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->fund->updated_at?->timestamp ?? now()->timestamp;

        return "campaign.submitted:{$this->fund->id}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $targetFormatted = number_format((int) $this->fund->target_amount, 0, ',', '.');

        return [
            'event_key' => $this->eventKey(),
            'category' => 'campaign',
            'action' => 'submitted',
            'title' => "Persetujuan Campaign ({$this->fund->code})",
            'message' => "Campaign \"{$this->fund->name}\" dengan target Rp {$targetFormatted} diajukan Guru PJ untuk persetujuan Kepala Sekolah.",
            'target_url' => "/kepala-sekolah/persetujuan/campaign/{$this->fund->id}",
            'entity_type' => 'fund',
            'entity_id' => $this->fund->id,
        ];
    }
}
