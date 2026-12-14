<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SyncPricesToCpanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_sends_the_local_sikepo_price_to_cpanel(): void
    {
        $hadEnvToken = array_key_exists('SIGAP_SYNC_TOKEN', $_ENV);
        $originalEnvToken = $_ENV['SIGAP_SYNC_TOKEN'] ?? null;
        $hadServerToken = array_key_exists('SIGAP_SYNC_TOKEN', $_SERVER);
        $originalServerToken = $_SERVER['SIGAP_SYNC_TOKEN'] ?? null;
        $originalProcessToken = getenv('SIGAP_SYNC_TOKEN');

        putenv('SIGAP_SYNC_TOKEN=local-sync-token');
        $_ENV['SIGAP_SYNC_TOKEN'] = 'local-sync-token';
        $_SERVER['SIGAP_SYNC_TOKEN'] = 'local-sync-token';

        try {
            $priceDate = Carbon::today()->subDay()->toDateString();
            Schema::drop('monitoring_sikepo_prices');
            Schema::create('monitoring_sikepo_prices', function (Blueprint $table) {
                $table->id();
                $table->string('market_name')->default('');
                $table->string('commodity_name');
                $table->string('unit', 30)->nullable();
                $table->decimal('price', 14, 2);
                $table->date('price_date');
                $table->timestamps();
            });
            DB::table('monitoring_sikepo_prices')->insert([
                'market_name' => 'Pasar Rakyat Panji',
                'commodity_name' => 'Daging Sapi Paha Belakang (Super)',
                'unit' => null,
                'price' => 120000,
                'price_date' => $priceDate,
            ]);

            Http::fake([
                'sigap-sekarkijang.web.bps.go.id/api/sync-prices' => Http::response(['status' => 'ok']),
                '*' => Http::response(''),
            ]);

            $this->artisan('sigap:sync-cpanel', ['--days' => 7])
                ->assertExitCode(0);

            Http::assertSent(function ($request) use ($priceDate) {
                $records = $request->data()['records'] ?? [];

                return $request->url() === 'https://sigap-sekarkijang.web.bps.go.id/api/sync-prices'
                    && $request->hasHeader('X-Sync-Token', 'local-sync-token')
                    && ($request->data()['target'] ?? null) === 'sikepo'
                    && count($records) === 1
                    && ($records[0]['commodity_name'] ?? null) === 'Daging Sapi Paha Belakang (Super)'
                    && ($records[0]['unit'] ?? null) === '—'
                    && (float) ($records[0]['price'] ?? 0) === 120000.0
                    && ($records[0]['price_date'] ?? null) === $priceDate;
            });
        } finally {
            putenv($originalProcessToken === false ? 'SIGAP_SYNC_TOKEN' : 'SIGAP_SYNC_TOKEN='.$originalProcessToken);
            if ($hadEnvToken) {
                    $_ENV['SIGAP_SYNC_TOKEN'] = $originalEnvToken;
            } else {
                    unset($_ENV['SIGAP_SYNC_TOKEN']);
            }
            if ($hadServerToken) {
                    $_SERVER['SIGAP_SYNC_TOKEN'] = $originalServerToken;
            } else {
                    unset($_SERVER['SIGAP_SYNC_TOKEN']);
            }
        }
    }

    public function test_sync_receiver_replaces_null_units_before_database_upsert(): void
    {
        $hadEnvToken = array_key_exists('SIGAP_SYNC_TOKEN', $_ENV);
        $originalEnvToken = $_ENV['SIGAP_SYNC_TOKEN'] ?? null;
        $hadServerToken = array_key_exists('SIGAP_SYNC_TOKEN', $_SERVER);
        $originalServerToken = $_SERVER['SIGAP_SYNC_TOKEN'] ?? null;
        $originalProcessToken = getenv('SIGAP_SYNC_TOKEN');

        putenv('SIGAP_SYNC_TOKEN=local-sync-token');
        $_ENV['SIGAP_SYNC_TOKEN'] = 'local-sync-token';
        $_SERVER['SIGAP_SYNC_TOKEN'] = 'local-sync-token';

        try {
            $request = Request::create('/api/sync-prices', 'POST', [
                'target' => 'sikepo',
                'records' => [[
                    'market_name' => 'Pasar Rakyat Panji',
                    'commodity_name' => 'Daging Sapi Paha Belakang (Super)',
                    'unit' => null,
                    'price' => 120000,
                    'price_date' => '2026-12-10',
                    'created_at' => now()->toDateTimeString(),
                    'updated_at' => now()->toDateTimeString(),
                ]],
            ], [], [], ['HTTP_X_SYNC_TOKEN' => 'local-sync-token']);

            $response = app(\App\Http\Controllers\MonitoringHargaImportController::class)->receiveSync($request);

            $this->assertSame(200, $response->getStatusCode());
            $this->assertDatabaseHas('monitoring_sikepo_prices', [
                'market_name' => 'Pasar Rakyat Panji',
                'commodity_name' => 'Daging Sapi Paha Belakang (Super)',
                'unit' => '—',
                'price' => 120000,
                'price_date' => '2026-12-10',
            ]);
        } finally {
            putenv($originalProcessToken === false ? 'SIGAP_SYNC_TOKEN' : 'SIGAP_SYNC_TOKEN='.$originalProcessToken);
            if ($hadEnvToken) {
                $_ENV['SIGAP_SYNC_TOKEN'] = $originalEnvToken;
            } else {
                unset($_ENV['SIGAP_SYNC_TOKEN']);
            }
            if ($hadServerToken) {
                $_SERVER['SIGAP_SYNC_TOKEN'] = $originalServerToken;
            } else {
                unset($_SERVER['SIGAP_SYNC_TOKEN']);
            }
        }
    }
}
