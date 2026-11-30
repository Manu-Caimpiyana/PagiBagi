<?php

namespace App\Services\Expenses;

use App\Models\Expense;

class ReceiptNumberGeneratorService
{
    public function nextNumber(int $year): string
    {
        $prefix = "NOTA/PB/{$year}/";

        $existingNumbers = Expense::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('receipt_number');

        $maxSequence = 0;
        foreach ($existingNumbers as $number) {
            $suffix = (int) str_replace($prefix, '', (string) $number);
            if ($suffix > $maxSequence) {
                $maxSequence = $suffix;
            }
        }

        $nextSequence = $maxSequence + 1;

        return $prefix.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
    }
}
