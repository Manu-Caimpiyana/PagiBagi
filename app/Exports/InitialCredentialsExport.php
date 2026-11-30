<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InitialCredentialsExport
{
    /**
     * @param  array<int, array{nis: string, name: string, rombel: string, rayon: string, password: string}>  $credentials
     */
    public function buildSpreadsheet(array $credentials): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kata Sandi Awal');

        $headers = ['No', 'NIS', 'Nama', 'Rombel', 'Rayon', 'Kata Sandi Awal', 'Catatan'];
        $sheet->fromArray($headers, null, 'A1');

        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '232F3A'],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $rowNum = 2;
        foreach ($credentials as $index => $item) {
            $sheet->setCellValue("A{$rowNum}", $index + 1);
            $sheet->setCellValueExplicit("B{$rowNum}", (string) $item['nis'], DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowNum}", $item['name']);
            $sheet->setCellValue("D{$rowNum}", $item['rombel']);
            $sheet->setCellValue("E{$rowNum}", $item['rayon']);
            $sheet->setCellValueExplicit("F{$rowNum}", (string) $item['password'], DataType::TYPE_STRING);
            $sheet->setCellValue("G{$rowNum}", 'Wajib ganti kata sandi saat login pertama');
            $rowNum++;
        }

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * @param  array<int, array{nis: string, name: string, rombel: string, rayon: string, password: string}>  $credentials
     */
    public function download(array $credentials, string $filename = 'kredensial-awal-siswa.xlsx'): StreamedResponse
    {
        $spreadsheet = $this->buildSpreadsheet($credentials);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
