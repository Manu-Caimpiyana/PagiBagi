<?php

namespace App\Notifications;

use App\Models\CollectionSubmission;

class SubmissionSubmittedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly CollectionSubmission $submission,
        private readonly bool $isResubmission = false,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->submission->submitted_at?->timestamp ?? 0;

        return "submission.submitted:{$this->submission->id}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $rombelName = $this->submission->rombel?->name ?? 'Rombel';
        $dateFormatted = $this->submission->collection_date?->translatedFormat('d M Y') ?? '-';
        $totalDigital = (int) $this->submission->fundTotals->sum('digital_amount');
        $totalFormatted = number_format($totalDigital, 0, ',', '.');

        return [
            'event_key' => $this->eventKey(),
            'category' => 'submission',
            'action' => $this->isResubmission ? 'resubmitted' : 'submitted',
            'title' => $this->isResubmission
                ? "Setoran Revisi dari {$rombelName}"
                : "Setoran Baru dari {$rombelName}",
            'message' => "Setoran Jumat {$dateFormatted} sebesar Rp {$totalFormatted} menunggu verifikasi.",
            'target_url' => "/guru-pj/verifikasi/{$this->submission->id}",
            'entity_type' => 'collection_submission',
            'entity_id' => $this->submission->id,
        ];
    }
}
