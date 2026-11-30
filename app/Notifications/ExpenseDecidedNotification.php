<?php

namespace App\Notifications;

use App\Models\Expense;

class ExpenseDecidedNotification extends BaseAppNotification
{
    public function __construct(
        private readonly Expense $expense,
    ) {}

    public function eventKey(): string
    {
        $timestamp = $this->expense->updated_at?->timestamp ?? now()->timestamp;

        return "expense.decided:{$this->expense->id}:{$this->expense->status}:{$timestamp}";
    }

    public function toDatabase(object $notifiable): array
    {
        $isApproved = $this->expense->status === 'approved';
        $amountFormatted = number_format((int) $this->expense->total_amount, 0, ',', '.');
        $fundName = $this->expense->fund?->name ?? 'Dana Sekolah';

        return [
            'event_key' => $this->eventKey(),
            'category' => 'expense',
            'action' => $isApproved ? 'approved' : 'rejected',
            'title' => $isApproved
                ? "Pengeluaran Disetujui ({$this->expense->receipt_number})"
                : "Pengeluaran Ditolak ({$this->expense->title})",
            'message' => $isApproved
                ? "Laporan \"{$this->expense->title}\" sebesar Rp {$amountFormatted} dari {$fundName} telah disetujui Kepala Sekolah."
                : "Laporan \"{$this->expense->title}\" ditolak Kepala Sekolah. Alasan: {$this->expense->rejection_note}",
            'target_url' => "/guru-pj/pengeluaran/{$this->expense->id}",
            'entity_type' => 'expense',
            'entity_id' => $this->expense->id,
        ];
    }
}
