<?php

namespace App\Notifications;

use App\Models\Fund;

class CampaignDecidedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly Fund $fund,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->fund->updated_at?->timestamp ?? now()->timestamp;

        return "campaign.decided:{$this->fund->id}:{$this->fund->status}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $isApproved = $this->fund->status === 'active';
        $targetFormatted = number_format((int) $this->fund->target_amount, 0, ',', '.');

        return [
            'event_key' => $this->eventKey(),
            'category' => 'campaign',
            'action' => $isApproved ? 'approved' : 'rejected',
            'title' => $isApproved
                ? "Campaign Disetujui ({$this->fund->code})"
                : "Campaign Ditolak ({$this->fund->code})",
            'message' => $isApproved
                ? "Campaign \"{$this->fund->name}\" (Target Rp {$targetFormatted}) disetujui dan kini aktif menerima infak."
                : "Campaign \"{$this->fund->name}\" ditolak Kepala Sekolah. Alasan: {$this->fund->rejection_note}",
            'target_url' => "/guru-pj/campaign/{$this->fund->id}",
            'entity_type' => 'fund',
            'entity_id' => $this->fund->id,
        ];
    }
}
