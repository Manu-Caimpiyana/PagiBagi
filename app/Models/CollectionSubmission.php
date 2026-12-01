<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'rombel_id',
    'collection_date',
    'submitted_by',
    'status',
    'physical_form_handed_over',
    'physical_amount',
    'cash_breakdown',
    'submitted_at',
    'verified_by',
    'verified_at',
    'verification_note',
    'status_history',
])]
class CollectionSubmission extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collection_date' => 'date',
            'physical_form_handed_over' => 'boolean',
            'physical_amount' => 'integer',
            'cash_breakdown' => 'array',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'status_history' => 'array',
        ];
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'rombel_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class, 'submission_id');
    }

    public function fundTotals(): HasMany
    {
        return $this->hasMany(SubmissionFundTotal::class, 'submission_id');
    }
}
