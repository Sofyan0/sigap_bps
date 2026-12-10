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

    public function test_excel_upload_filters_sekarkijang_regions_and_stores_situbondo_contributions(): void
    {
        $commodities = 'DAGING AYAM RAS(-0.5981), CABAI RAWIT(-0.5804), CABAI MERAH(-0.3495)';
        $file = $this->makeExcelUpload([
            ['No', 'Kode Kabupaten', 'Pulau', 'Provinsi', 'Kabupaten/Kota', 'Perubahan IPH', 'Komoditas Andil Besar'],
            [0, 3519, 'Jawa', 'JAWA TIMUR', 'KAB. MADIUN', '0,46', 'DAGING SAPI(0.7621)'],
            [23, 3512, 'Jawa', 'JAWA TIMUR', 'KAB. SITUBONDO', '-1,72', $commodities],
            [24, 3511, 'Jawa', 'JAWA TIMUR', 'KAB. BONDOWOSO', '-1,67', 'DAGING AYAM RAS(-0.9889)'],
            [25, 3510, 'Jawa', 'JAWA TIMUR', 'KAB. BANYUWANGI', '-0,59', 'CABAI RAWIT(-0.4)'],
            [26, 3509, 'Jawa', 'JAWA TIMUR', 'KAB. JEMBER', '-0,60', 'CABAI MERAH(-0.3)'],
            [3, 3513, 'Jawa', 'JAWA TIMUR', 'KAB. PROBOLINGGO', '0,12', 'CABAI RAWIT(0.083)'],
            [27, 3574, 'Jawa', 'JAWA TIMUR', 'KOTA PROBOLINGGO', '-0,65', 'DAGING AYAM RAS(-0.5)'],
            [7, 3508, 'Jawa', 'JAWA TIMUR', 'KAB. LUMAJANG', '-0,20', 'DAGING AYAM RAS(-0.34)'],
        ]);

        $this->followingRedirects()
            ->post(route('sekarkijang-iph.upload'), [
                'iph_file' => $file,
                'iph_period' => 'M1 November 2026',
            ])
            ->assertOk()
            ->assertSee('Komoditas Penyumbang (Kabupaten Situbondo)')
            ->assertSee('DAGING AYAM RAS(-0.5981)')
            ->assertSee('CABAI RAWIT(-0.5804)')
            ->assertSee('CABAI MERAH(-0.3495)')
            ->assertDontSee('DAGING SAPI(0.7621)')
            ->assertSee('IPH Kabupaten Bondowoso')
            ->assertSee('-1,67');

        $this->assertDatabaseHas('iph_reports', [
            'period_date' => '2026-11-01',
            'week_of_month' => 1,
            'regency_code' => '3512',
            'regency_name' => 'Kabupaten Situbondo',
            'iph_change' => -1.72,
            'main_commodities' => $commodities,
        ]);
        $this->assertDatabaseHas('iph_reports', [
            'period_date' => '2026-11-01',
            'week_of_month' => 1,
            'regency_code' => '3511',
            'regency_name' => 'Kabupaten Bondowoso',
            'iph_change' => -1.67,
        ]);
        $this->assertDatabaseCount('iph_reports', 7);
    }

    public function test_commodity_upload_requires_a_week_period(): void
    {
        $file = $this->makeExcelUpload([
            ['Kabupaten/Kota', 'Perubahan IPH', 'Komoditas Andil Besar'],
            ['Kabupaten Situbondo', '-0,60', 'DAGING AYAM RAS(-0.5981)'],
        ]);

        $this->from('/?tab=sekarkijang')
            ->post(route('sekarkijang-iph.upload'), ['iph_file' => $file])
            ->assertRedirect('/?tab=sekarkijang')
            ->assertSessionHasErrors('iph_period');

        $this->assertDatabaseCount('iph_reports', 0);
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
