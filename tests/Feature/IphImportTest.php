<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class IphImportTest extends DashboardTestCase
{
    use RefreshDatabase;

    public function test_excel_upload_adds_weekly_iph_values_to_the_summary(): void
    {
        $file = $this->makeExcelUpload([
            ['Kode BPS', 'Kabupaten/Kota', 'M1 November 2026', 'Tipe', 'Sumber'],
            ['3512', 'Kabupaten Situbondo', '1,45', 'Aktual', 'Laporan IPH Uji'],
        ]);

        $this->followingRedirects()
            ->post(route('sekarkijang-iph.upload'), ['iph_file' => $file])
            ->assertOk()
            ->assertSee('1,45')
            ->assertSee('Laporan IPH Uji')
            ->assertSee('M1 November 2026');

        $this->assertDatabaseHas('iph_reports', [
            'period_date' => '2026-11-01',
            'week_of_month' => 1,
            'regency_code' => '3512',
            'regency_name' => 'Kabupaten Situbondo',
            'iph_change' => 1.45,
            'status' => 'Aktual',
            'data_source' => 'Laporan IPH Uji',
        ]);
    }

    public function test_invalid_iph_excel_format_is_rejected_without_writing_data(): void
    {
        $file = $this->makeExcelUpload([
            ['Kolom Tidak Valid'],
            ['Bukan data IPH'],
        ]);

        $this->from('/?tab=sekarkijang')
            ->post(route('sekarkijang-iph.upload'), ['iph_file' => $file])
            ->assertRedirect('/?tab=sekarkijang')
            ->assertSessionHasErrors('iph_file');

        $this->assertDatabaseCount('iph_reports', 0);
    }

    public function test_dashboard_and_upload_work_when_data_source_migration_is_not_applied(): void
    {
        Schema::table('iph_reports', function ($table) {
            $table->dropColumn('data_source');
        });

        $this->get('/?tab=sekarkijang')->assertOk();

        $file = $this->makeExcelUpload([
            ['Kode BPS', 'Kabupaten/Kota', 'M1 November 2026'],
            ['3512', 'Kabupaten Situbondo', '1,45'],
        ]);

        $this->followingRedirects()
            ->post(route('sekarkijang-iph.upload'), ['iph_file' => $file])
            ->assertOk()
            ->assertSee('1,45');

        $this->assertDatabaseHas('iph_reports', [
            'period_date' => '2026-11-01',
            'week_of_month' => 1,
            'regency_code' => '3512',
            'iph_change' => 1.45,
        ]);
    }

    private function makeExcelUpload(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $temporaryPath = tempnam(sys_get_temp_dir(), 'iph-report');

        try {
            (new Xlsx($spreadsheet))->save($temporaryPath);

            return UploadedFile::fake()->createWithContent(
                'iph-report.xlsx',
                file_get_contents($temporaryPath)
            );
        } finally {
            unlink($temporaryPath);
        }
    }
}
