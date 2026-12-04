<?php

namespace App\Services\Donations;

use App\Models\DonationRequest;
use App\Models\User;
use App\Notifications\DonationRequestCreatedNotification;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DonationRequestService
{
    private const TICKET_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function __construct(
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function generateUniqueTicketCode(): string
    {
        $year = now()->format('Y');
        $maxIndex = strlen(self::TICKET_ALPHABET) - 1;

        do {
            $random = '';
            for ($i = 0; $i < 6; $i++) {
                $random .= self::TICKET_ALPHABET[random_int(0, $maxIndex)];
            }
            $code = "PB-TIKET-{$year}-{$random}";
        } while (DonationRequest::query()->where('ticket_code', $code)->exists());

        return $code;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(array $data, UploadedFile $document, ?User $user = null): DonationRequest
    {
        $storedPath = $document->store('donation-requests/'.now()->format('Y/m'), 'local');

        try {
            return DB::transaction(function () use ($data, $storedPath, $user): DonationRequest {
                $isStudentRole = $user && in_array($user->role, ['siswa', 'sekretaris'], true);

                $donationRequest = DonationRequest::query()->create([
                    'ticket_code' => $this->generateUniqueTicketCode(),
                    'requester_user_id' => $user?->id,
                    'requester_name' => $isStudentRole ? $user->name : trim((string) $data['requester_name']),
                    'requester_type' => $isStudentRole ? 'siswa' : $data['requester_type'],
                    'requester_phone' => trim((string) $data['requester_phone']),
                    'title' => trim((string) $data['title']),
                    'reason' => trim((string) $data['reason']),
                    'amount_requested' => (int) $data['amount_requested'],
                    'status' => 'pending_guru',
                    'document_path' => $storedPath,
                ]);

                $guruPjs = User::query()
                    ->where('role', 'guru_pj')
                    ->where('is_active', true)
                    ->get();

                $this->notificationDispatcher->dispatchUnique(
                    $guruPjs,
                    new DonationRequestCreatedNotification($donationRequest),
                );

                return $donationRequest;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPath);
            throw $e;
        }
    }

    public function findByTicketCode(string $rawCode): ?DonationRequest
    {
        $normalized = strtoupper(trim($rawCode));
        if ($normalized === '') {
            return null;
        }

        return DonationRequest::query()
            ->with(['fund', 'expenses'])
            ->where('ticket_code', $normalized)
            ->first();
    }

    public function maskRequesterName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        return collect($words)
            ->filter(fn (string $word): bool => $word !== '')
            ->map(function (string $word): string {
                $length = mb_strlen($word);
                if ($length <= 1) {
                    return $word.'*';
                }

                return mb_substr($word, 0, 1).str_repeat('*', $length - 1);
            })
            ->implode(' ');
    }

    public function cancelByRequester(DonationRequest $donationRequest, User $user): DonationRequest
    {
        return DB::transaction(function () use ($donationRequest, $user): DonationRequest {
            $locked = DonationRequest::query()
                ->whereKey($donationRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->requester_user_id !== (int) $user->id) {
                abort(403, 'Anda tidak berwenang membatalkan pengajuan bantuan milik orang lain.');
            }

            if ($locked->status !== 'pending_guru') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan hanya dapat dibatalkan selama masih menunggu pemeriksaan Guru PJ.',
                ]);
            }

            $locked->update(['status' => 'cancelled']);

            return $locked->fresh();
        });
    }
}
