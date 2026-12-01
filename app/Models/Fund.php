<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'type',
    'description',
    'status',
])]
class Fund extends Model
{
    use HasFactory;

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
