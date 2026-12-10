<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class SekarkijangDashboardTest extends DashboardTestCase
{
    use RefreshDatabase;

    public function test_sekarkijang_displays_weekly_iph_details_by_region(): void
    {
        $response = $this->get('/?tab=sekarkijang');

        $response->assertOk()
            ->assertSee('Rincian Perkembangan IPH Mingguan')
            ->assertSee('Bulan & Tahun')
            ->assertSee('Minggu')
            ->assertSee('IPH Kabupaten Situbondo')
            ->assertSee('px-4 py-5 text-center tabular-nums text-orange-600 dark:text-orange-400">', false)
            ->assertSee('px-4 py-5 text-center tabular-nums text-slate-900 dark:text-white">', false)
            ->assertSee('September 2026')
            ->assertSee('Oktober 2026')
            ->assertSee('I')
            ->assertSee('1,13')
            ->assertSee('0,27')
            ->assertSee('id="iphWeeklyChart"', false)
            ->assertSee('[1.13,0.8,0.65,0.77,0.62,0.27]', false)
            ->assertSee("id: 'iphPointLabels'", false)
            ->assertSee("mode: 'index'", false)
            ->assertSee('maxTicksLimit: 7', false)
            ->assertSee('IPH Kota Probolinggo')
            ->assertDontSee('IPH Provinsi Jawa Timur')
            ->assertSee('Komoditas Penyumbang (Kabupaten Situbondo)')
            ->assertSee('Belum ada data komoditas.')
            ->assertDontSee('id="dashboardFilterForm"', false)
            ->assertDontSee('diestimasi dari data bulanan');
    }

    public function test_sekarkijang_iph_period_filter_limits_table_weeks(): void
    {
        $response = $this->get('/?tab=sekarkijang&iph_start_month=09&iph_start_year=2026&iph_end_month=09&iph_end_year=2026');

        $response->assertOk()
            ->assertSee('Bulan Awal')
            ->assertSee('Tahun Awal')
            ->assertSee('Bulan Akhir')
            ->assertSee('Tahun Akhir')
            ->assertSee('Filter Periode')
            ->assertSee('<option value="09" selected>Sep</option>', false)
            ->assertSee('<option value="2026" selected>2026</option>', false)
            ->assertSee('data-iph-period="September 2026"', false)
            ->assertDontSee('data-iph-period="Oktober 2026"', false);
    }

    public function test_sekarkijang_week_filter_stays_selected_after_filtering_dates(): void
    {
        $response = $this->get('/?tab=sekarkijang&start_date=2026-10-29&end_date=2026-10-31');

        $response->assertOk()
            ->assertSee('<option value="5" selected>Minggu Kelima</option>', false);
    }

    public function test_sekarkijang_comparison_dates_extend_to_today_after_latest_data_fallback(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-16 12:00:00'));
        $latestDate = now()->subMonth()->endOfMonth()->toDateString();
        DB::table('harga_pasar')->insert([
            'nama_pasar' => 'Pasar Rakyat Panji',
            'nama_barang' => 'Beras Medium',
            'harga' => 12000,
            'tanggal_dibuat' => $latestDate,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $monthStart = \Carbon\Carbon::parse($latestDate)->startOfMonth()->toDateString();

        $response = $this->get('/?tab=sekarkijang');

        $response->assertOk()
            ->assertSee('id="sekarkijangStartDate" type="date" name="start_date" value="' . $monthStart . '"', false)
            ->assertSee('id="sekarkijangEndDate" type="date" name="end_date" value="' . now()->toDateString() . '"', false)
            ->assertSee('"16 Nov"', false);
    }

    public function test_sekarkijang_compares_region_prices_using_actual_data_sources(): void
    {
        $records = [];
        for ($index = 1; $index <= 21; $index++) {
            $name = sprintf('Komoditas %02d', $index);
            $latestPrice = 9000 + ($index * 1000);
            $records[] = [
                'nama_pasar' => 'Pasar Rakyat Panji',
                'nama_barang' => $name,
                'harga' => $index === 1 ? 999999 : 8000,
                'tanggal_dibuat' => '2026-10-26',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $records[] = [
                'nama_pasar' => 'Pasar Rakyat Panji',
                'nama_barang' => $name,
                'harga' => $latestPrice,
                'tanggal_dibuat' => '2026-10-27',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('harga_pasar')->insert($records);

        $response = $this->get('/?tab=sekarkijang&start_date=2026-10-01&end_date=2026-10-31');

        $response->assertOk()
            ->assertSee('Perbandingan Harga Antar Kabupaten/Kota Sekarkijang - SP2KP')
            ->assertSee('id="sekarkijangRegionComparisonChart"', false)
            ->assertSee('Kabupaten Situbondo (Pasar Panji)')
            ->assertSee('Kabupaten Banyuwangi')
            ->assertSee('Situbondo menampilkan data Pasar Panji; data enam wilayah lainnya diambil langsung dari SP2KP.')
            ->assertSee('Komoditas 21')
            ->assertSee('26 Oct')
            ->assertSee('27 Oct')
            ->assertSee('<option value="Komoditas 21" selected>Komoditas 21</option>', false)
            ->assertDontSee('20 Komoditas dengan Harga Tertinggi di Pasar Panji')
            ->assertDontSee('<table class="w-full min-w-[520px] text-xs">', false)
            ->assertDontSee('simulasi')
            ->assertDontSee('generateDailySeries', false);
    }

    public function test_sekarkijang_shows_an_empty_state_when_the_selected_period_has_no_prices(): void
    {
        $response = $this->get('/?tab=sekarkijang&start_date=2026-01-01&end_date=2026-01-03');

        $response->assertOk()
            ->assertSee('Belum ada data harga untuk komoditas ini. Ambil data semua wilayah dari SP2KP atau pastikan data SP2KP Situbondo sudah tersedia di Monitoring Harga.')
            ->assertDontSee('id="sekarkijangRegionComparisonChart"', false);
    }
}
