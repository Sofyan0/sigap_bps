<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

class SyncPricesToCpanel extends Command
{
    protected $signature = 'sigap:sync-cpanel {--days=7 : Jumlah hari ke belakang yang ditarik}';
    protected $description = 'Ambil data SP2KP & SIKEPO dari lokal lalu kirim ke SIGAP cPanel';

    private const CPANEL_ENDPOINT = 'https://sigap-sekarkijang.web.bps.go.id/api/sync-prices';

    private const SEKARKIJANG_REGIONS = [
        '3511' => ['name' => 'Kabupaten Bondowoso', 'level' => '2', 'market_id' => ''],
        '3510' => ['name' => 'Kabupaten Banyuwangi', 'level' => '2', 'market_id' => ''],
        '3509' => ['name' => 'Kabupaten Jember', 'level' => '2', 'market_id' => ''],
        '3513' => ['name' => 'Kabupaten Probolinggo', 'level' => '2', 'market_id' => ''],
        '3574' => ['name' => 'Kota Probolinggo', 'level' => '3', 'market_id' => '460'],
        '3508' => ['name' => 'Kabupaten Lumajang', 'level' => '2', 'market_id' => ''],
    ];

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $endDate = Carbon::today()->toDateString();
        $startDate = Carbon::today()->subDays($days)->toDateString();
        $token = (string) env('SIGAP_SYNC_TOKEN', '');

        if ($token === '') {
            $this->error('SIGAP_SYNC_TOKEN belum diatur di .env lokal.');
            return self::FAILURE;
        }

        $this->info("Mengambil data periode {$startDate} s/d {$endDate}...");

        // 1. Ambil & kirim SP2KP Situbondo
        $sp2kpSitubondo = $this->fetchSp2kp($startDate, $endDate, '3512', '1360', '3');
        if ($sp2kpSitubondo !== []) {
            $records = array_map(fn ($row) => $row + [
                'market_name' => 'Situbondo',
                'created_at'  => now()->toDateTimeString(),
                'updated_at'  => now()->toDateTimeString(),
            ], $sp2kpSitubondo);
            $this->pushToCpanel($token, 'sp2kp', $records);
        }

        // 2. Ambil & kirim 6 wilayah Sekarkijang
        $sekarkijangRecords = [];
        foreach (self::SEKARKIJANG_REGIONS as $code => $cfg) {
            $rows = $this->fetchSp2kp($startDate, $endDate, $code, $cfg['market_id'], $cfg['level']);
            foreach ($rows as $row) {
                $sekarkijangRecords[] = $row + [
                    'region_code' => $code,
                    'region_name' => $cfg['name'],
                    'market_name' => $cfg['name'],
                    'created_at'  => now()->toDateTimeString(),
                    'updated_at'  => now()->toDateTimeString(),
                ];
            }
        }
        if ($sekarkijangRecords !== []) {
            $this->pushToCpanel($token, 'sekarkijang', $sekarkijangRecords);
        }

        // 3. Ambil & kirim SIKEPO Pasar Panji
        $sikepoRecords = $this->fetchSikepo($startDate, $endDate);
        if ($sikepoRecords !== []) {
            $this->pushToCpanel($token, 'sikepo', $sikepoRecords);
        }

        $this->info('Sinkronisasi selesai.');
        return self::SUCCESS;
    }

    private function pushToCpanel(string $token, string $target, array $records): void
    {
        $res = Http::withoutVerifying()
            ->withHeaders(['X-Sync-Token' => $token])
            ->timeout(60)
            ->post(self::CPANEL_ENDPOINT, [
                'target'  => $target,
                'records' => $records,
            ]);

        if ($res->successful()) {
            $this->info("[OK] {$target}: " . count($records) . " baris terkirim ke cPanel.");
        } else {
            $this->error("[GAGAL] {$target}: HTTP {$res->status()} - " . $res->body());
        }
    }

    private function fetchSp2kp(string $startDate, string $endDate, string $regionCode, string $marketId, string $level): array
    {
        $res = Http::asMultipart()
            ->acceptJson()
            ->withHeaders([
                'Origin'  => 'https://sp2kp.kemendag.go.id',
                'Referer' => 'https://sp2kp.kemendag.go.id/',
            ])
            ->timeout(60)
            ->post('https://api-sp2kp.kemendag.go.id/report/api/average-price/export-area-daily-json', [
                'start_date'     => $startDate,
                'end_date'       => $endDate,
                'level'          => $level,
                'variant_ids'    => '',
                'kode_provinsi'  => '35',
                'kode_kab_kota'  => $regionCode,
                'pasar_id'       => $marketId,
                'skip_sat_sun'   => 'true',
                'tipe_komoditas' => '1',
            ]);

        $payload = $res->json();
        if (! $res->successful() || ($payload['status'] ?? null) !== 'success') {
            return [];
        }

        $records = [];
        foreach ($payload['data'] ?? [] as $item) {
            $commodity = trim((string) ($item['variant'] ?? ''));
            $unit = trim((string) ($item['satuan'] ?? ''));
            foreach ($item['daftarHarga'] ?? [] as $daily) {
                $date = $daily['date'] ?? null;
                $price = $daily['harga'] ?? null;
                if ($commodity !== '' && is_string($date) && is_numeric($price) && (float) $price > 0) {
                    $records[$commodity.'|'.$date] = [
                        'commodity_name' => $commodity,
                        'unit'           => $unit,
                        'price'          => (float) $price,
                        'price_date'     => $date,
                    ];
                }
            }
        }

        return array_values($records);
    }

    private function fetchSikepo(string $startDate, string $endDate): array
    {
        $res = Http::withoutVerifying()
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Referer'    => 'https://sikepo.situbondokab.go.id/',
            ])
            ->timeout(60)
            ->get('https://sikepo.situbondokab.go.id/export-excel', [
                'id_pasar' => '1',
                'tglmulai' => $startDate,
                'tglakhir' => $endDate,
            ]);

        if (! $res->successful() || $res->body() === '') {
            return [];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'sikepo');
        file_put_contents($tmp, $res->body());

        try {
            $rows = IOFactory::load($tmp)->getActiveSheet()->toArray(null, true, true, false);
        } finally {
            @unlink($tmp);
        }

        $records = [];
        $uniqueCommodities = [];

        foreach ($rows as $row) {
            $texts = [];
            $price = null;
            $date = null;

            foreach ($row as $val) {
                $str = trim((string) $val);
                if ($str === '') {
                    continue;
                }

                // 1. Deteksi sel tanggal
                $parsedDate = $this->parseSikepoDate($val);
                if ($parsedDate !== null && $parsedDate >= '2020-01-01' && $parsedDate <= '2035-12-31') {
                    $date = $parsedDate;
                    continue;
                }

                // 2. Deteksi sel harga (angka >= 100, menghindari nomor urut 1..99)
                $parsedPrice = $this->parseSikepoPrice($val);
                if ($parsedPrice !== null && $parsedPrice >= 100) {
                    $price = $parsedPrice;
                    continue;
                }

                // 3. Kumpulkan sel teks
                if (! is_numeric($str)) {
                    $texts[] = $str;
                }
            }

            if ($price === null || $date === null || $texts === []) {
                continue;
            }

            // Buang nama pasar ("Pasar Rakyat Panji") dan judul kolom header
            $filteredTexts = array_values(array_filter($texts, function ($t) {
                return stripos($t, 'pasar') === false
                    && ! in_array(strtolower($t), ['no', 'pasar', 'nama pasar', 'komoditas', 'komoditi', 'nama komoditas', 'nama barang', 'satuan', 'unit', 'harga', 'tanggal'], true);
            }));

            if ($filteredTexts === []) {
                continue;
            }

            $commodity = $filteredTexts[0];
            $unit = $filteredTexts[1] ?? 'kg';

            $uniqueCommodities[$commodity] = true;
            $records[$commodity.'|'.$date] = [
                'market_name'    => 'Pasar Rakyat Panji',
                'commodity_name' => $commodity,
                'unit'           => $unit,
                'price'          => $price,
                'price_date'     => $date,
                'created_at'     => now()->toDateTimeString(),
                'updated_at'     => now()->toDateTimeString(),
            ];
        }

        $this->line('   -> Terdeteksi ' . count($uniqueCommodities) . ' jenis komoditas SIKEPO.');

        return array_values($records);
    }

    private function parseSikepoPrice($value): ?float
    {
        if (is_numeric($value)) {
            $price = (float) $value;
            return $price > 0 ? $price : null;
        }

        $raw = preg_replace('/[^\d.,-]/', '', trim((string) $value));
        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, ',') && str_contains($raw, '.')) {
            $raw = strrpos($raw, ',') > strrpos($raw, '.')
                ? str_replace(',', '.', str_replace('.', '', $raw))
                : str_replace(',', '', $raw);
        } elseif (str_contains($raw, ',')) {
            $raw = preg_match('/^-?\d{1,3}(?:,\d{3})+$/', $raw)
                ? str_replace(',', '', $raw)
                : str_replace(',', '.', $raw);
        } elseif (preg_match('/\.\d{3}$/', $raw)) {
            $raw = str_replace('.', '', $raw);
        }

        $price = is_numeric($raw) ? (float) $raw : 0;
        return $price > 0 ? $price : null;
    }

    private function parseSikepoDate($value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value) && (float) $value >= 20000 && (float) $value <= 100000) {
            return SpreadsheetDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y', '!Y/m/d', '!m/d/Y'] as $format) {
            $dt = \DateTime::createFromFormat($format, $text);
            if ($dt !== false && $dt->format(substr($format, 1)) === $text) {
                return $dt->format('Y-m-d');
            }
        }

        $timestamp = strtotime(str_replace('/', '-', $text));
        return $timestamp !== false ? date('Y-m-d', $timestamp) : null;
    }
}