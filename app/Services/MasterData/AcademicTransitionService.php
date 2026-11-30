<?php

namespace App\Services\MasterData;

use App\Models\Rombel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicTransitionService
{
    public function canDeactivateRombel(Rombel $rombel): bool
    {
        return ! $rombel->users()
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->exists();
    }

    /**
     * @param  array<int, int|string>  $userIds
     */
    public function moveStudentsToRombel(array $userIds, int $targetRombelId): int
    {
        return DB::transaction(function () use ($userIds, $targetRombelId): int {
            $targetRombel = Rombel::query()
                ->whereKey($targetRombelId)
                ->where('is_active', true)
                ->first();

            if (! $targetRombel) {
                throw ValidationException::withMessages([
                    'target_rombel_id' => 'Rombel tujuan harus berstatus aktif.',
                ]);
            }

            $students = User::query()
                ->whereIn('id', $userIds)
                ->whereIn('role', ['siswa', 'sekretaris'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            $movedCount = 0;

            foreach ($students as $student) {
                if ((int) $student->rombel_id === $targetRombel->id) {
                    continue;
                }

                $student->update([
                    'rombel_id' => $targetRombel->id,
                    'role' => 'siswa',
                ]);
                $movedCount++;
            }

            return $movedCount;
        });
    }
}
