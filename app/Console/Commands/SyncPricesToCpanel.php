<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SyncPricesToCpanel extends Command
{
    protected $signature = 'sigap:sync-cpanel {--days=31 : Jumlah hari ke belakang yang disinkronkan}';
    protected $description = 'Kirim data harga dari database lokal ke SIGAP cPanel';

    private const CPANEL_ENDPOINT = 'https://sigap-sekarkijang.web.bps.go.id/api/sync-prices';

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

        $syncFailed = false;
        $priceColumns = [
            'market_name',
            'commodity_name',
            'unit',
            'price',
            'price_date',
            'created_at',
            'updated_at',
        ];

        $sp2kpRecords = $this->fetchLocalRecords('monitoring_sp2kp_prices', $startDate, $endDate, $priceColumns);
        if ($sp2kpRecords !== []) {
            $syncFailed = ! $this->pushToCpanel($token, 'sp2kp', $sp2kpRecords) || $syncFailed;
        }

        $sekarkijangRecords = $this->fetchLocalRecords('sekarkijang_region_prices', $startDate, $endDate, [
            'region_code',
            'region_name',
            ...$priceColumns,
        ]);
        if ($sekarkijangRecords !== []) {
            $syncFailed = ! $this->pushToCpanel($token, 'sekarkijang', $sekarkijangRecords) || $syncFailed;
        }

        $sikepoRecords = $this->fetchLocalRecords('monitoring_sikepo_prices', $startDate, $endDate, $priceColumns);
        if ($sikepoRecords !== []) {
            $syncFailed = ! $this->pushToCpanel($token, 'sikepo', $sikepoRecords) || $syncFailed;
        }

        if ($syncFailed) {
            $this->error('Sinkronisasi tidak lengkap; periksa kegagalan pengiriman di atas.');
            return self::FAILURE;
        }

        $this->info('Sinkronisasi selesai.');
        return self::SUCCESS;
    }

    private function fetchLocalRecords(string $table, string $startDate, string $endDate, array $columns): array
    {
        return DB::table($table)
            ->whereBetween('price_date', [$startDate, $endDate])
            ->orderBy('price_date')
            ->get($columns)
            ->map(static function ($row): array {
                $record = (array) $row;
                $record['unit'] = is_string($record['unit'] ?? null) && trim($record['unit']) !== ''
                    ? trim($record['unit'])
                    : '—';

                return $record;
            })
            ->all();
    }

    private function pushToCpanel(string $token, string $target, array $records): bool
    {
        $res = Http::withHeaders(['X-Sync-Token' => $token])
            ->timeout(60)
            ->post(self::CPANEL_ENDPOINT, [
                'target'  => $target,
                'records' => $records,
            ]);

        if ($res->successful()) {
            $this->info("[OK] {$target}: " . count($records) . " baris terkirim ke cPanel.");
            return true;
        }
        $this->error("[GAGAL] {$target}: HTTP {$res->status()} - " . $res->body());
        return false;
    }
}