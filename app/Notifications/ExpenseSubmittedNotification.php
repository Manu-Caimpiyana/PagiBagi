<?php

namespace App\Notifications;

use App\Models\Expense;

class ExpenseSubmittedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly Expense $expense,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->expense->updated_at?->timestamp ?? now()->timestamp;

        return "expense.submitted:{$this->expense->id}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $amountFormatted = number_format((int) $this->expense->total_amount, 0, ',', '.');
        $fundName = $this->expense->fund?->name ?? 'Dana Sekolah';

        return [
            'event_key' => $this->eventKey(),
            'category' => 'expense',
            'action' => 'submitted',
            'title' => "Persetujuan Pengeluaran ({$this->expense->title})",
            'message' => "Laporan pengeluaran sebesar Rp {$amountFormatted} dari {$fundName} diajukan Guru PJ untuk persetujuan Kepala Sekolah.",
            'target_url' => "/kepala-sekolah/persetujuan/pengeluaran/{$this->expense->id}",
            'entity_type' => 'expense',
            'entity_id' => $this->expense->id,
        ];
    }
}
