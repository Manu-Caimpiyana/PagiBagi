<?php

namespace App\Exports;

use App\Models\Rayon;
use App\Models\Rombel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportTemplateExport
{
    public function buildSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;

        // Sheet 1: Data Siswa
        $dataSheet = $spreadsheet->getActiveSheet();
        $dataSheet->setTitle('Data Siswa');

        $headers = ['nis', 'nama', 'rombel', 'tahun_ajaran', 'rayon'];
        $dataSheet->fromArray($headers, null, 'A1');

        $dataSheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '232F3A'],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sampleRombel = Rombel::query()->where('is_active', true)->orderBy('id')->first();
        $sampleRayon = Rayon::query()->orderBy('id')->first();

        $dataSheet->setCellValueExplicit('A2', '12345999', DataType::TYPE_STRING);
        $dataSheet->setCellValue('B2', 'Contoh Nama Siswa');
        $dataSheet->setCellValue('C2', $sampleRombel?->name ?? 'PPLG XI-1');
        $dataSheet->setCellValue('D2', $sampleRombel?->academic_year ?? '2026/2027');
        $dataSheet->setCellValue('E2', $sampleRayon?->name ?? 'Ciawi 1');

        foreach (range('A', 'E') as $col) {
            $dataSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Referensi Rombel & Rayon
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi');

        $refSheet->fromArray(['Nama Rombel', 'Tahun Ajaran', 'Tingkat', 'Status'], null, 'A1');
        $refSheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '5A90C2'],
            ],
        ]);

        $rombels = Rombel::query()->orderByDesc('academic_year')->orderBy('name')->get();
        $rowIdx = 2;
        foreach ($rombels as $rombel) {
            $refSheet->setCellValue("A{$rowIdx}", $rombel->name);
            $refSheet->setCellValue("B{$rowIdx}", $rombel->academic_year);
            $refSheet->setCellValue("C{$rowIdx}", $rombel->grade_level);
            $refSheet->setCellValue("D{$rowIdx}", $rombel->is_active ? 'Aktif' : 'Nonaktif');
            $rowIdx++;
        }

        $refSheet->fromArray(['Kode Rayon', 'Nama Rayon', 'Pembina'], null, 'F1');
        $refSheet->getStyle('F1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '8FA36B'],
            ],
        ]);

        $rayons = Rayon::query()->orderBy('name')->get();
        $rayonRow = 2;
        foreach ($rayons as $rayon) {
            $refSheet->setCellValue("F{$rayonRow}", $rayon->code);
            $refSheet->setCellValue("G{$rayonRow}", $rayon->name);
            $refSheet->setCellValue("H{$rayonRow}", $rayon->mentor_name);
            $rayonRow++;
        }

        foreach (['A', 'B', 'C', 'D', 'F', 'G', 'H'] as $col) {
            $refSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function download(string $filename = 'template-impor-siswa.xlsx'): StreamedResponse
    {
        $spreadsheet = $this->buildSpreadsheet();

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
