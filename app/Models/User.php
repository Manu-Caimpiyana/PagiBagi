<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'nis',
    'nip',
    'password',
    'role',
    'phone',
    'avatar_path',
    'rayon_id',
    'rombel_id',
    'is_active',
    'must_change_password',
    'show_on_leaderboard',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'show_on_leaderboard' => 'boolean',
        ];
    }

    public function rayon(): BelongsTo
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class, 'rombel_id');
    }

    public function submittedCollections(): HasMany
    {
        return $this->hasMany(CollectionSubmission::class, 'submitted_by');
    }

    public function verifiedCollections(): HasMany
    {
        return $this->hasMany(CollectionSubmission::class, 'verified_by');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class, 'user_id');
    }

    public function createdFunds(): HasMany
    {
        return $this->hasMany(Fund::class, 'created_by');
    }

    public function approvedFunds(): HasMany
    {
        return $this->hasMany(Fund::class, 'approved_by');
    }

    public function donationRequests(): HasMany
    {
        return $this->hasMany(DonationRequest::class, 'requester_user_id');
    }

    public function reviewedDonationRequests(): HasMany
    {
        return $this->hasMany(DonationRequest::class, 'reviewed_by');
    }

    public function approvedDonationRequests(): HasMany
    {
        return $this->hasMany(DonationRequest::class, 'approved_by');
    }

    public function createdExpenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'created_by');
    }

    public function approvedExpenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'approved_by');
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            'siswa' => 'siswa.profil.index',
            'sekretaris' => 'sekretaris.setoran.index',
            'guru_pj' => 'guru-pj.verifikasi.index',
            'kepala_sekolah' => 'kepala-sekolah.persetujuan.index',
            default => 'home',
        };
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'siswa' => 'Siswa',
            'sekretaris' => 'Sekretaris Rombel',
            'guru_pj' => 'Guru PJ',
            'kepala_sekolah' => 'Kepala Sekolah',
            default => ucfirst($this->role),
        };
    }
}
