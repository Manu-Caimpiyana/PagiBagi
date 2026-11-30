<?php

namespace App\Services\Pdf;

use App\Models\Expense;
use Dompdf\Dompdf;
use Dompdf\Options;

class ExpenseReceiptPdfService
{
    public function render(Expense $expense): string
    {
        $expense->loadMissing(['fund', 'items', 'creator', 'approver', 'donationRequest']);
        $kop = config('pagibagi.kop_sekolah');

        $logoDataUri = $this->resolveLogoDataUri((string) ($kop['logo_path'] ?? 'images/logo-wikrama.png'));

        $html = view('pdf.expense-receipt', [
            'expense' => $expense,
            'kop' => $kop,
            'logoDataUri' => $logoDataUri,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function buildFilename(Expense $expense): string
    {
        $safeNumber = str_replace(['/', '\\', ' '], '-', (string) $expense->receipt_number);

        return ($safeNumber ?: "NOTA-EXPENSE-{$expense->id}").'.pdf';
    }

    private function resolveLogoDataUri(string $relativePath): ?string
    {
        $fullPath = public_path($relativePath);
        if (! is_file($fullPath) || ! is_readable($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';
        $content = base64_encode((string) file_get_contents($fullPath));

        return "data:{$mime};base64,{$content}";
    }
}
