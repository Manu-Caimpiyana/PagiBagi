<?php

namespace App\Notifications;

use App\Models\DonationRequest;

class DonationRequestCreatedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly DonationRequest $donationRequest,
    ) {}

    public function eventKey(): string
    {
        return "donation_request.created:{$this->donationRequest->id}";
    }

    public function toDatabase(object $notifiable): array
    {
        $amountFormatted = number_format((int) $this->donationRequest->amount_requested, 0, ',', '.');

        return [
            'event_key' => $this->eventKey(),
            'category' => 'donation_request',
            'action' => 'created',
            'title' => "Pengajuan Bantuan Baru ({$this->donationRequest->ticket_code})",
            'message' => "{$this->donationRequest->requester_name} mengajukan {$this->donationRequest->title} sebesar Rp {$amountFormatted}.",
            'target_url' => "/guru-pj/pengajuan-bantuan/{$this->donationRequest->id}",
            'entity_type' => 'donation_request',
            'entity_id' => $this->donationRequest->id,
        ];
    }
}
