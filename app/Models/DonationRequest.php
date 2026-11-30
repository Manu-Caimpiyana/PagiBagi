<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'ticket_code',
    'requester_user_id',
    'requester_name',
    'requester_type',
    'requester_phone',
    'title',
    'reason',
    'amount_requested',
    'amount_approved',
    'fund_id',
    'status',
    'document_path',
    'reviewed_by',
    'reviewed_at',
    'review_note',
    'approved_by',
    'approved_at',
    'rejection_note',
])]
class DonationRequest extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_requested' => 'integer',
            'amount_approved' => 'integer',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class, 'fund_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'donation_request_id');
    }
}
