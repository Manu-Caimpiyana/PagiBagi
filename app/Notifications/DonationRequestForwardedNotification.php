<?php

namespace App\Notifications;

use App\Models\DonationRequest;

class DonationRequestForwardedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly DonationRequest $donationRequest,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->donationRequest->reviewed_at?->timestamp ?? now()->timestamp;

        return "donation_request.forwarded:{$this->donationRequest->id}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $amountFormatted = number_format((int) $this->donationRequest->amount_requested, 0, ',', '.');

        return [
            'event_key' => $this->eventKey(),
            'category' => 'donation_request',
            'action' => 'forwarded',
            'title' => "Persetujuan Bantuan ({$this->donationRequest->ticket_code})",
            'message' => "{$this->donationRequest->title} (Rp {$amountFormatted}) diteruskan Guru PJ untuk keputusan Kepala Sekolah.",
            'target_url' => "/kepala-sekolah/persetujuan/bantuan/{$this->donationRequest->id}",
            'entity_type' => 'donation_request',
            'entity_id' => $this->donationRequest->id,
        ];
    }
}
