<?php

namespace Tests\Feature\GuruPj;

use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_pj_can_download_excel_template_with_two_sheets(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        Rombel::factory()->create(['name' => 'PPLG XI-1', 'academic_year' => '2026/2027']);
        Rayon::factory()->create(['name' => 'Ciawi 1', 'code' => 'CIA-1']);

        $response = $this->actingAs($guruPj)->get(route('guru-pj.akun.import.template'));
        $response->assertOk();

        $binary = $response->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'tpl_').'.xlsx';
        file_put_contents($tmpFile, $binary);

        $spreadsheet = IOFactory::load($tmpFile);
        @unlink($tmpFile);

        $this->assertSame(2, $spreadsheet->getSheetCount());
        $this->assertSame('Data Siswa', $spreadsheet->getSheet(0)->getTitle());
        $this->assertSame('Referensi', $spreadsheet->getSheet(1)->getTitle());
        $this->assertSame(['nis', 'nama', 'rombel', 'tahun_ajaran', 'rayon'], $spreadsheet->getSheet(0)->toArray()[0]);
    }

    public function test_all_or_nothing_import_blocks_save_when_any_row_fails(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombel = Rombel::factory()->create(['name' => 'PPLG XI-1', 'academic_year' => '2026/2027']);
        $rayon = Rayon::factory()->create(['name' => 'Ciawi 1', 'code' => 'CIA-1']);
        User::factory()->create(['nis' => '12520001']);

        $file = $this->makeExcelUpload([
            ['nis', 'nama', 'rombel', 'tahun_ajaran', 'rayon'],
            ['12520010', 'Siswa Valid Satu', 'PPLG XI-1', '2026/2027', 'Ciawi 1'],
            ['12520011', 'Siswa Valid Dua', 'PPLG XI-1', '2026/2027', 'CIA-1'],
            ['12520001', 'NIS Sudah Ada', 'PPLG XI-1', '2026/2027', 'Ciawi 1'],
        ]);

        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.import.preview'), ['file' => $file])
            ->assertRedirect(route('guru-pj.akun.import.preview.show'));

        $this->actingAs($guruPj)
            ->get(route('guru-pj.akun.import.preview.show'))
            ->assertOk()
            ->assertSee('Siswa Valid Satu')
            ->assertSee('NIS sudah terdaftar di database');

        // Direct POST to confirm must be rejected and 0 new students saved
        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.import.confirm'))
            ->assertRedirect(route('guru-pj.akun.import.form'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['nis' => '12520010']);
        $this->assertDatabaseMissing('users', ['nis' => '12520011']);
    }

    public function test_valid_import_saves_all_students_and_allows_one_time_credentials_download(): void
    {
        $guruPj = User::factory()->guruPj()->create();
        $rombel = Rombel::factory()->create(['name' => 'PPLG XI-1', 'academic_year' => '2026/2027']);
        $rayon = Rayon::factory()->create(['name' => 'Ciawi 1', 'code' => 'CIA-1']);

        $file = $this->makeExcelUpload([
            ['nis', 'nama', 'rombel', 'tahun_ajaran', 'rayon'],
            ['12530001', 'Andi Pratama', 'PPLG XI-1', '2026/2027', 'Ciawi 1'],
            ['12530002', 'Bela Kartika', 'PPLG XI-1', '2026/2027', 'CIA-1'],
        ]);

        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.import.preview'), ['file' => $file])
            ->assertRedirect(route('guru-pj.akun.import.preview.show'));

        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.import.confirm'))
            ->assertRedirect(route('guru-pj.akun.index'))
            ->assertSessionHas('success');

        $andi = User::where('nis', '12530001')->firstOrFail();
        $bela = User::where('nis', '12530002')->firstOrFail();
        $this->assertSame('siswa', $andi->role);
        $this->assertTrue($andi->is_active);
        $this->assertTrue($andi->must_change_password);
        $this->assertSame($rombel->id, $bela->rombel_id);
        $this->assertSame($rayon->id, $bela->rayon_id);

        // First download succeeds and returns matching generated passwords
        $download = $this->actingAs($guruPj)->get(route('guru-pj.akun.import.credentials'));
        $download->assertOk();

        $tmpFile = tempnam(sys_get_temp_dir(), 'cred_').'.xlsx';
        file_put_contents($tmpFile, $download->streamedContent());
        $sheetRows = IOFactory::load($tmpFile)->getActiveSheet()->toArray();
        @unlink($tmpFile);

        $this->assertSame('12530001', (string) $sheetRows[1][1]);
        $this->assertTrue(Hash::check((string) $sheetRows[1][5], $andi->password));
        $this->assertSame('12530002', (string) $sheetRows[2][1]);
        $this->assertTrue(Hash::check((string) $sheetRows[2][5], $bela->password));

        // Second download is rejected because credentials were pulled once
        $this->actingAs($guruPj)
            ->get(route('guru-pj.akun.import.credentials'))
            ->assertRedirect(route('guru-pj.akun.index'))
            ->assertSessionHas('error');
    }

    public function test_import_rejects_invalid_headers_and_non_xlsx_files(): void
    {
        $guruPj = User::factory()->guruPj()->create();

        $badHeader = $this->makeExcelUpload([
            ['kode', 'nama_lengkap'],
            ['123', 'Test'],
        ]);

        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.import.preview'), ['file' => $badHeader])
            ->assertSessionHasErrors(['file']);

        $textFile = UploadedFile::fake()->create('siswa.txt', 10, 'text/plain');
        $this->actingAs($guruPj)
            ->post(route('guru-pj.akun.import.preview'), ['file' => $textFile])
            ->assertSessionHasErrors(['file']);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function makeExcelUpload(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'imp_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            'import-siswa.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
}
