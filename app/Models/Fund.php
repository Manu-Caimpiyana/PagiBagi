<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'type',
    'slug',
    'description',
    'target_amount',
    'start_date',
    'end_date',
    'status',
    'cover_path',
    'created_by',
    'approved_by',
    'approved_at',
    'rejection_note',
])]
class Fund extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class, 'fund_id');
    }

    public function submissionFundTotals(): HasMany
    {
        return $this->hasMany(SubmissionFundTotal::class, 'fund_id');
    }

    public function donationRequests(): HasMany
    {
        return $this->hasMany(DonationRequest::class, 'fund_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'fund_id');
    }
}
