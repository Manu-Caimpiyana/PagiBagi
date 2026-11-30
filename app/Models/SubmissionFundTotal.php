<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'submission_id',
    'fund_id',
    'digital_amount',
    'physical_amount',
    'verified_amount',
    'cash_breakdown',
])]
class SubmissionFundTotal extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'digital_amount' => 'integer',
            'physical_amount' => 'integer',
            'verified_amount' => 'integer',
            'cash_breakdown' => 'array',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(CollectionSubmission::class, 'submission_id');
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class, 'fund_id');
    }
}
