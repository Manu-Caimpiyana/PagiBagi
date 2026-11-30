<?php

namespace App\Notifications;

use App\Models\CollectionSubmission;

class SubmissionStatusUpdatedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly CollectionSubmission $submission,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->submission->updated_at?->timestamp ?? now()->timestamp;

        return "submission.decided:{$this->submission->id}:{$this->submission->status}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $rombelName = $this->submission->rombel?->name ?? 'Rombel';
        $dateFormatted = $this->submission->collection_date?->translatedFormat('d M Y') ?? '-';
        $isVerified = $this->submission->status === 'verified';

        if ($isVerified) {
            $totalVerified = (int) $this->submission->fundTotals->sum('verified_amount');
            $totalFormatted = number_format($totalVerified, 0, ',', '.');

            return [
                'event_key' => $this->eventKey(),
                'category' => 'submission',
                'action' => 'verified',
                'title' => "Setoran {$rombelName} Diverifikasi",
                'message' => "Setoran Jumat {$dateFormatted} sebesar Rp {$totalFormatted} telah disahkan Guru PJ.",
                'target_url' => "/sekretaris/setoran/{$this->submission->id}",
                'entity_type' => 'collection_submission',
                'entity_id' => $this->submission->id,
            ];
        }

        $note = $this->submission->verification_note ?: 'Silakan periksa kembali catatan Guru PJ.';

        return [
            'event_key' => $this->eventKey(),
            'category' => 'submission',
            'action' => 'revision_requested',
            'title' => "Setoran {$rombelName} Perlu Revisi",
            'message' => "Setoran Jumat {$dateFormatted} diminta revisi: {$note}",
            'target_url' => "/sekretaris/setoran/{$this->submission->id}",
            'entity_type' => 'collection_submission',
            'entity_id' => $this->submission->id,
        ];
    }
}
