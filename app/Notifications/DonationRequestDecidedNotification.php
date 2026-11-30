<?php

namespace App\Notifications;

use App\Models\DonationRequest;

class DonationRequestDecidedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly DonationRequest $donationRequest,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->donationRequest->approved_at?->timestamp ?? now()->timestamp;

        return "donation_request.decided:{$this->donationRequest->id}:{$this->donationRequest->status}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $isApproved = $this->donationRequest->status === 'approved';
        $amountFormatted = number_format((int) $this->donationRequest->amount_approved, 0, ',', '.');
        $fundName = $this->donationRequest->fund?->name ?? 'Dana Sekolah';

        return [
            'event_key' => $this->eventKey(),
            'category' => 'donation_request',
            'action' => $isApproved ? 'approved' : 'rejected',
            'title' => $isApproved
                ? "Pengajuan Bantuan Disetujui ({$this->donationRequest->ticket_code})"
                : "Pengajuan Bantuan Ditolak ({$this->donationRequest->ticket_code})",
            'message' => $isApproved
                ? "{$this->donationRequest->title} disetujui sebesar Rp {$amountFormatted} dari {$fundName}. Silakan lanjutkan pencatatan pengeluaran."
                : "{$this->donationRequest->title} ditolak Kepala Sekolah. Alasan: {$this->donationRequest->rejection_note}",
            'target_url' => "/guru-pj/pengajuan-bantuan/{$this->donationRequest->id}",
            'entity_type' => 'donation_request',
            'entity_id' => $this->donationRequest->id,
        ];
    }
}
