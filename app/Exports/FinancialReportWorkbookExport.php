<?php

namespace App\Exports;

use App\Services\Reports\FinancialReportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportWorkbookExport
{
    private const RUPIAH_FORMAT = '#,##0';

    public function buildWorkbook(
        string $type,
        array $filters,
        FinancialReportService $reportService,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];
        $periodLabel = "Periode: {$dateFrom} s/d {$dateTo}";

        if ($type === 'semua') {
            $this->addSaldoSheet($spreadsheet, $reportService->getFundBalancesReport($dateFrom, $dateTo), $periodLabel);
            $this->addSetoranSheet($spreadsheet, $reportService->getSubmissionsReport($filters), $periodLabel);
            $this->addSiswaSheet($spreadsheet, $reportService->getStudentContributionsReport($filters), $periodLabel);
            $this->addPengeluaranSheet($spreadsheet, $reportService->getExpensesReport($filters), $periodLabel);
        } elseif ($type === 'saldo') {
            $this->addSaldoSheet($spreadsheet, $reportService->getFundBalancesReport($dateFrom, $dateTo), $periodLabel);
        } elseif ($type === 'siswa') {
            $this->addSiswaSheet($spreadsheet, $reportService->getStudentContributionsReport($filters), $periodLabel);
        } elseif ($type === 'pengeluaran') {
            $this->addPengeluaranSheet($spreadsheet, $reportService->getExpensesReport($filters), $periodLabel);
        } else {
            $this->addSetoranSheet($spreadsheet, $reportService->getSubmissionsReport($filters), $periodLabel);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function download(
        string $type,
        array $filters,
        FinancialReportService $reportService,
    ): StreamedResponse {
        $spreadsheet = $this->buildWorkbook($type, $filters, $reportService);
        $filename = $this->resolveFilename($type, $filters['date_from'], $filters['date_to']);

        return new StreamedResponse(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function resolveFilename(string $type, string $dateFrom, string $dateTo): string
    {
        $prefix = match ($type) {
            'semua' => 'rekap-lengkap-pagibagi',
            'siswa' => 'rekap-per-siswa',
            'pengeluaran' => 'rekap-pengeluaran',
            'saldo' => 'saldo-dana',
            default => 'rekap-setoran',
        };

        return "{$prefix}-{$dateFrom}-sd-{$dateTo}.xlsx";
    }

    private function addSetoranSheet(Spreadsheet $spreadsheet, array $report, string $periodLabel): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Rekap Setoran');
        $lastCol = 'H';

        $headers = ['No', 'Tanggal Jumat', 'Rombel', 'Tahun Ajaran', 'Pengirim', 'Verifikator', 'Rincian Dana Sah', 'Total Terverifikasi (Rp)'];
        $this->prepareSheetHeader($sheet, 'REKAP SETORAN TERVERIFIKASI — PAGI BERBAGI', $periodLabel, $headers, $lastCol);

        $rowNum = 5;
        if ($report['rows']->isEmpty()) {
            $this->writeEmptyRow($sheet, $rowNum, $lastCol);
            $rowNum++;
        } else {
            foreach ($report['rows'] as $index => $row) {
                $sheet->setCellValue("A{$rowNum}", $index + 1);
                $sheet->setCellValue("B{$rowNum}", $this->safeCellText($row['collection_date']));
                $sheet->setCellValue("C{$rowNum}", $this->safeCellText($row['rombel_name']));
                $sheet->setCellValue("D{$rowNum}", $this->safeCellText($row['academic_year']));
                $sheet->setCellValue("E{$rowNum}", $this->safeCellText($row['submitter_name']));
                $sheet->setCellValue("F{$rowNum}", $this->safeCellText($row['verifier_name']));
                $sheet->setCellValue("G{$rowNum}", $this->safeCellText($row['breakdown_summary']));
                $sheet->setCellValue("H{$rowNum}", (int) $row['verified_total']);
                $sheet->getStyle("H{$rowNum}")->getNumberFormat()->setFormatCode(self::RUPIAH_FORMAT);
                $rowNum++;
            }
        }

        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
        $sheet->setCellValue("H{$rowNum}", (int) $report['totals']['verified_total']);
        $this->styleTotalRow($sheet, $rowNum, $lastCol, ['H']);
        $this->finalizeColumns($sheet, range('A', $lastCol));
    }

    private function addSiswaSheet(Spreadsheet $spreadsheet, array $report, string $periodLabel): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Rekap per Siswa');
        $lastCol = 'H';

        $headers = ['No', 'NIS', 'Nama Siswa', 'Rombel', 'Rayon', 'Status Akun', 'Jumlah Setoran', 'Total Infak (Rp)'];
        $this->prepareSheetHeader($sheet, 'REKAP KONTRIBUSI PER SISWA — PAGI BERBAGI', $periodLabel, $headers, $lastCol);

        $rowNum = 5;
        if ($report['rows']->isEmpty()) {
            $this->writeEmptyRow($sheet, $rowNum, $lastCol);
            $rowNum++;
        } else {
            foreach ($report['rows'] as $index => $row) {
                $sheet->setCellValue("A{$rowNum}", $index + 1);
                $sheet->setCellValue("B{$rowNum}", $this->safeCellText($row['nis']));
                $sheet->setCellValue("C{$rowNum}", $this->safeCellText($row['name']));
                $sheet->setCellValue("D{$rowNum}", $this->safeCellText($row['rombel_name']));
                $sheet->setCellValue("E{$rowNum}", $this->safeCellText($row['rayon_name']));
                $sheet->setCellValue("F{$rowNum}", $this->safeCellText($row['account_status']));
                $sheet->setCellValue("G{$rowNum}", (int) $row['submission_count']);
                $sheet->setCellValue("H{$rowNum}", (int) $row['total_amount']);
                $sheet->getStyle("H{$rowNum}")->getNumberFormat()->setFormatCode(self::RUPIAH_FORMAT);
                $rowNum++;
            }
        }

        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
        $sheet->setCellValue("H{$rowNum}", (int) $report['totals']['total_amount']);
        $this->styleTotalRow($sheet, $rowNum, $lastCol, ['H']);
        $this->finalizeColumns($sheet, range('A', $lastCol));
    }

    private function addPengeluaranSheet(Spreadsheet $spreadsheet, array $report, string $periodLabel): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Rekap Pengeluaran');
        $lastCol = 'H';

        $headers = ['No', 'Tanggal', 'No. Nota', 'Uraian Pengeluaran', 'Kategori Tujuan', 'Sumber Dana', 'Penerima Manfaat', 'Nominal (Rp)'];
        $this->prepareSheetHeader($sheet, 'REKAP PENGELUARAN DISETUJUI — PAGI BERBAGI', $periodLabel, $headers, $lastCol);

        $rowNum = 5;
        if ($report['rows']->isEmpty()) {
            $this->writeEmptyRow($sheet, $rowNum, $lastCol);
            $rowNum++;
        } else {
            foreach ($report['rows'] as $index => $row) {
                $sheet->setCellValue("A{$rowNum}", $index + 1);
                $sheet->setCellValue("B{$rowNum}", $this->safeCellText($row['expense_date']));
                $sheet->setCellValue("C{$rowNum}", $this->safeCellText($row['receipt_number']));
                $sheet->setCellValue("D{$rowNum}", $this->safeCellText($row['title']));
                $sheet->setCellValue("E{$rowNum}", $this->safeCellText($row['purpose_label']));
                $sheet->setCellValue("F{$rowNum}", $this->safeCellText($row['fund_name']));
                $sheet->setCellValue("G{$rowNum}", $this->safeCellText($row['beneficiary_name']));
                $sheet->setCellValue("H{$rowNum}", (int) $row['total_amount']);
                $sheet->getStyle("H{$rowNum}")->getNumberFormat()->setFormatCode(self::RUPIAH_FORMAT);
                $rowNum++;
            }
        }

        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        $sheet->mergeCells("A{$rowNum}:G{$rowNum}");
        $sheet->setCellValue("H{$rowNum}", (int) $report['totals']['total_amount']);
        $this->styleTotalRow($sheet, $rowNum, $lastCol, ['H']);
        $this->finalizeColumns($sheet, range('A', $lastCol));
    }

    private function addSaldoSheet(Spreadsheet $spreadsheet, array $report, string $periodLabel): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Saldo Dana');
        $lastCol = 'G';

        $headers = ['No', 'Kode Dana', 'Nama Dana', 'Saldo Awal (Rp)', 'Masuk Periode (Rp)', 'Keluar Periode (Rp)', 'Saldo Akhir (Rp)'];
        $this->prepareSheetHeader($sheet, 'LAPORAN SALDO DANA 4 KOLOM — PAGI BERBAGI', $periodLabel, $headers, $lastCol);

        $rowNum = 5;
        if ($report['rows']->isEmpty()) {
            $this->writeEmptyRow($sheet, $rowNum, $lastCol);
            $rowNum++;
        } else {
            foreach ($report['rows'] as $index => $row) {
                $sheet->setCellValue("A{$rowNum}", $index + 1);
                $sheet->setCellValue("B{$rowNum}", $this->safeCellText($row['fund_code']));
                $sheet->setCellValue("C{$rowNum}", $this->safeCellText($row['fund_name']));
                $sheet->setCellValue("D{$rowNum}", (int) $row['opening_balance']);
                $sheet->setCellValue("E{$rowNum}", (int) $row['period_in']);
                $sheet->setCellValue("F{$rowNum}", (int) $row['period_out']);
                $sheet->setCellValue("G{$rowNum}", (int) $row['closing_balance']);
                $sheet->getStyle("D{$rowNum}:G{$rowNum}")->getNumberFormat()->setFormatCode(self::RUPIAH_FORMAT);
                $rowNum++;
            }
        }

        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        $sheet->mergeCells("A{$rowNum}:C{$rowNum}");
        $sheet->setCellValue("D{$rowNum}", (int) $report['totals']['opening_balance']);
        $sheet->setCellValue("E{$rowNum}", (int) $report['totals']['period_in']);
        $sheet->setCellValue("F{$rowNum}", (int) $report['totals']['period_out']);
        $sheet->setCellValue("G{$rowNum}", (int) $report['totals']['closing_balance']);
        $this->styleTotalRow($sheet, $rowNum, $lastCol, ['D', 'E', 'F', 'G']);
        $this->finalizeColumns($sheet, range('A', $lastCol));
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function prepareSheetHeader(
        Worksheet $sheet,
        string $title,
        string $periodLabel,
        array $headers,
        string $lastCol,
    ): void {
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('1E252B');

        $sheet->setCellValue('A2', $periodLabel);
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('4E565E');

        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '232F3A'],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->freezePane('A5');
    }

    private function writeEmptyRow(Worksheet $sheet, int $rowNum, string $lastCol): void
    {
        $sheet->setCellValue("A{$rowNum}", 'Tidak ada data pada periode ini.');
        $sheet->mergeCells("A{$rowNum}:{$lastCol}{$rowNum}");
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    /**
     * @param  array<int, string>  $currencyCols
     */
    private function styleTotalRow(Worksheet $sheet, int $rowNum, string $lastCol, array $currencyCols): void
    {
        $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E252B']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'EFE8D8'],
            ],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '2C343C']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '2C343C']],
            ],
        ]);

        foreach ($currencyCols as $col) {
            $sheet->getStyle("{$col}{$rowNum}")->getNumberFormat()->setFormatCode(self::RUPIAH_FORMAT);
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function finalizeColumns(Worksheet $sheet, array $columns): void
    {
        foreach ($columns as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function safeCellText(?string $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
