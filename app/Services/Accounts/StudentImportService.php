<?php

namespace App\Services\Accounts;

use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class StudentImportService
{
    public const MAX_ROWS = 500;

    public function __construct(
        private readonly PasswordGeneratorService $passwordGenerator,
    ) {}

    /**
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     summary: array{total: int, valid: int, invalid: int},
     *     can_confirm: bool
     * }
     */
    public function parseAndValidate(UploadedFile $file): array
    {
        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Pastikan file berformat .xlsx yang valid.',
            ]);
        }

        $sheet = $spreadsheet->getSheet(0);
        $rawRows = $sheet->toArray(null, true, true, false);

        if (count($rawRows) === 0) {
            throw ValidationException::withMessages([
                'file' => 'File Excel kosong.',
            ]);
        }

        $headerMap = $this->resolveHeaderMap($rawRows[0]);

        $dataRows = [];
        foreach (array_slice($rawRows, 1) as $offset => $rawRow) {
            $excelRowNumber = $offset + 2;
            $values = [
                'nis' => $this->cleanCell($rawRow[$headerMap['nis']] ?? null),
                'nama' => $this->cleanCell($rawRow[$headerMap['nama']] ?? null),
                'rombel' => $this->cleanCell($rawRow[$headerMap['rombel']] ?? null),
                'tahun_ajaran' => $headerMap['tahun_ajaran'] !== null
                    ? $this->cleanCell($rawRow[$headerMap['tahun_ajaran']] ?? null)
                    : '',
                'rayon' => $this->cleanCell($rawRow[$headerMap['rayon']] ?? null),
            ];

            // Abaikan baris kosong di akhir sheet
            if (implode('', $values) === '') {
                continue;
            }

            $dataRows[] = ['row_number' => $excelRowNumber, ...$values];
        }

        if (count($dataRows) === 0) {
            throw ValidationException::withMessages([
                'file' => 'File Excel tidak memiliki baris data siswa.',
            ]);
        }

        if (count($dataRows) > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'Jumlah data melebihi batas maksimal '.self::MAX_ROWS.' baris per unggahan.',
            ]);
        }

        $rombels = Rombel::query()->get();
        $rayons = Rayon::query()->get();

        $existingNisList = User::withTrashed()
            ->whereNotNull('nis')
            ->pluck('nis')
            ->map(fn (string $nis): string => trim($nis))
            ->flip()
            ->all();

        $seenNisInFile = [];
        $validatedRows = [];
        $validCount = 0;
        $invalidCount = 0;

        foreach ($dataRows as $item) {
            $errors = [];

            $nis = $item['nis'];
            $name = $item['nama'];
            $rombelInput = $item['rombel'];
            $academicYearInput = $item['tahun_ajaran'];
            $rayonInput = $item['rayon'];

            if ($nis === '') {
                $errors[] = 'NIS wajib diisi.';
            } elseif (mb_strlen($nis) > 50) {
                $errors[] = 'NIS maksimal 50 karakter.';
            } else {
                if (isset($seenNisInFile[$nis])) {
                    $errors[] = "NIS duplikat di dalam file (sama dengan baris {$seenNisInFile[$nis]}).";
                } else {
                    $seenNisInFile[$nis] = $item['row_number'];
                }

                if (isset($existingNisList[$nis])) {
                    $errors[] = 'NIS sudah terdaftar di database (termasuk arsip terhapus).';
                }
            }

            if ($name === '') {
                $errors[] = 'Nama siswa wajib diisi.';
            } elseif (mb_strlen($name) > 255) {
                $errors[] = 'Nama siswa maksimal 255 karakter.';
            }

            $matchedRombel = null;
            if ($rombelInput === '') {
                $errors[] = 'Rombel wajib diisi.';
            } else {
                $rombelMatches = $rombels->filter(function (Rombel $rombel) use ($rombelInput, $academicYearInput): bool {
                    $nameMatches = mb_strtolower(trim($rombel->name)) === mb_strtolower($rombelInput);
                    if (! $nameMatches) {
                        return false;
                    }

                    if ($academicYearInput !== '') {
                        return mb_strtolower(trim($rombel->academic_year)) === mb_strtolower($academicYearInput);
                    }

                    return true;
                })->values();

                if ($rombelMatches->isEmpty()) {
                    $errors[] = $academicYearInput !== ''
                        ? "Rombel \"{$rombelInput}\" ({$academicYearInput}) tidak ditemukan."
                        : "Rombel \"{$rombelInput}\" tidak ditemukan.";
                } elseif ($rombelMatches->count() > 1) {
                    $errors[] = 'Nama rombel ditemukan di lebih dari satu tahun ajaran; isi kolom tahun_ajaran.';
                } else {
                    $matchedRombel = $rombelMatches->first();
                }
            }

            $matchedRayon = null;
            if ($rayonInput === '') {
                $errors[] = 'Rayon wajib diisi.';
            } else {
                $lowerRayon = mb_strtolower($rayonInput);
                $matchedRayon = $rayons->first(function (Rayon $rayon) use ($lowerRayon): bool {
                    return mb_strtolower(trim($rayon->name)) === $lowerRayon
                        || mb_strtolower(trim($rayon->code)) === $lowerRayon;
                });

                if (! $matchedRayon) {
                    $errors[] = "Rayon \"{$rayonInput}\" tidak ditemukan.";
                }
            }

            $isValid = count($errors) === 0;
            if ($isValid) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            $validatedRows[] = [
                'row_number' => $item['row_number'],
                'nis' => $nis,
                'name' => $name,
                'rombel_input' => $rombelInput,
                'academic_year_input' => $academicYearInput,
                'rayon_input' => $rayonInput,
                'rombel_id' => $matchedRombel?->id,
                'rombel_label' => $matchedRombel ? "{$matchedRombel->name} ({$matchedRombel->academic_year})" : $rombelInput,
                'rayon_id' => $matchedRayon?->id,
                'rayon_label' => $matchedRayon?->name ?? $rayonInput,
                'valid' => $isValid,
                'errors' => $errors,
            ];
        }

        return [
            'rows' => $validatedRows,
            'summary' => [
                'total' => count($validatedRows),
                'valid' => $validCount,
                'invalid' => $invalidCount,
            ],
            'can_confirm' => count($validatedRows) > 0 && $invalidCount === 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $previewRows
     * @return array<int, array{nis: string, name: string, rombel: string, rayon: string, password: string}>
     */
    public function confirm(array $previewRows): array
    {
        if (count($previewRows) === 0) {
            throw ValidationException::withMessages([
                'import' => 'Tidak ada data pratinjau impor untuk disimpan.',
            ]);
        }

        foreach ($previewRows as $row) {
            if (! ($row['valid'] ?? false) || empty($row['rombel_id']) || empty($row['rayon_id'])) {
                throw ValidationException::withMessages([
                    'import' => 'Impor dibatalkan (kebijakan all-or-nothing) karena masih terdapat baris gagal.',
                ]);
            }
        }

        return DB::transaction(function () use ($previewRows): array {
            $nisList = array_column($previewRows, 'nis');
            $conflictingNis = User::withTrashed()
                ->whereIn('nis', $nisList)
                ->pluck('nis')
                ->all();

            if (count($conflictingNis) > 0) {
                throw ValidationException::withMessages([
                    'import' => 'Terjadi konflik NIS yang baru saja terdaftar di sistem: '.implode(', ', $conflictingNis).'. Silakan unggah ulang file.',
                ]);
            }

            $rombelIds = array_unique(array_column($previewRows, 'rombel_id'));
            $rayonIds = array_unique(array_column($previewRows, 'rayon_id'));

            if (Rombel::whereIn('id', $rombelIds)->count() !== count($rombelIds)) {
                throw ValidationException::withMessages([
                    'import' => 'Sebagian rombel pada data impor sudah tidak tersedia. Silakan unggah ulang file.',
                ]);
            }

            if (Rayon::whereIn('id', $rayonIds)->count() !== count($rayonIds)) {
                throw ValidationException::withMessages([
                    'import' => 'Sebagian rayon pada data impor sudah tidak tersedia. Silakan unggah ulang file.',
                ]);
            }

            $credentials = [];

            foreach ($previewRows as $row) {
                $plainPassword = $this->passwordGenerator->generate(8);

                User::create([
                    'nis' => $row['nis'],
                    'name' => $row['name'],
                    'email' => null,
                    'nip' => null,
                    'password' => $plainPassword,
                    'role' => 'siswa',
                    'rombel_id' => $row['rombel_id'],
                    'rayon_id' => $row['rayon_id'],
                    'is_active' => true,
                    'must_change_password' => true,
                    'show_on_leaderboard' => true,
                ]);

                $credentials[] = [
                    'nis' => (string) $row['nis'],
                    'name' => (string) $row['name'],
                    'rombel' => (string) ($row['rombel_label'] ?? ''),
                    'rayon' => (string) ($row['rayon_label'] ?? ''),
                    'password' => $plainPassword,
                ];
            }

            return $credentials;
        });
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @return array{nis: int, nama: int, rombel: int, tahun_ajaran: int|null, rayon: int}
     */
    private function resolveHeaderMap(array $headerRow): array
    {
        $normalized = [];
        foreach ($headerRow as $index => $cell) {
            $key = mb_strtolower($this->cleanCell($cell));
            if ($key !== '') {
                $normalized[$key] = (int) $index;
            }
        }

        $required = ['nis', 'nama', 'rombel', 'rayon'];
        $missing = array_values(array_filter($required, fn (string $col): bool => ! array_key_exists($col, $normalized)));

        if (count($missing) > 0) {
            throw ValidationException::withMessages([
                'file' => 'Header template tidak sesuai. Kolom wajib yang belum ada: '.implode(', ', $missing).'.',
            ]);
        }

        return [
            'nis' => $normalized['nis'],
            'nama' => $normalized['nama'],
            'rombel' => $normalized['rombel'],
            'tahun_ajaran' => $normalized['tahun_ajaran'] ?? null,
            'rayon' => $normalized['rayon'],
        ];
    }

    private function cleanCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }
}
