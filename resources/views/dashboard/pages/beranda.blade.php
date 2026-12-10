                <div x-data="{ summaryModal: null }" @keydown.escape.window="summaryModal = null">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <button type="button" @click="summaryModal = 'average'" aria-haspopup="dialog" class="w-full cursor-pointer text-left bg-white/90 dark:bg-slate-800/90 p-4 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-md flex items-center space-x-4 transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                        <div class="p-3 bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 rounded-xl">
                            <i class="fa-solid fa-chart-line text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Rata-rata Perubahan Harga</p>
                            @if($berandaSummary['average_change'] !== null)
                                @php($averageChange = $berandaSummary['average_change'])
                                <p class="text-sm font-bold {{ $averageChange > 0 ? 'text-red-500' : ($averageChange < 0 ? 'text-emerald-500' : 'text-slate-500') }}">
                                    {{ $averageChange > 0 ? '+' : '' }}{{ number_format($averageChange, 2, ',', '.') }}%
                                    <span class="text-[10px] font-normal text-slate-400">({{ $startDate }} – {{ $endDate }})</span>
                                </p>
                            @else
                                <p class="text-sm font-bold text-slate-500">Belum ada data pembanding</p>
                            @endif
                        </div>
                    </button>

                    <button type="button" @click="summaryModal = 'up'" aria-haspopup="dialog" class="w-full cursor-pointer text-left bg-white/90 dark:bg-slate-800/90 p-4 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-md flex items-center space-x-4 transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                        <div class="p-3 bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20 rounded-xl">
                            <i class="fa-solid fa-arrow-trend-up text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Komoditas Naik</p>
                            <p class="text-sm font-bold text-red-600 dark:text-red-400">{{ $berandaSummary['commodities_up'] }} Komoditas</p>
                        </div>
                    </button>

                    <button type="button" @click="summaryModal = 'down'" aria-haspopup="dialog" class="w-full cursor-pointer text-left bg-white/90 dark:bg-slate-800/90 p-4 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-md flex items-center space-x-4 transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                        <div class="p-3 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 rounded-xl">
                            <i class="fa-solid fa-arrow-trend-down text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Komoditas Turun</p>
                            <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400">{{ $berandaSummary['commodities_down'] }} Komoditas</p>
                        </div>
                    </button>

                    <button type="button" @click="summaryModal = 'monitored'" aria-haspopup="dialog" class="w-full cursor-pointer text-left bg-white/90 dark:bg-slate-800/90 p-4 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-md flex items-center space-x-4 transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        <div class="p-3 bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20 rounded-xl">
                            <i class="fa-solid fa-layer-group text-xl"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Komoditas Terpantau</p>
                            <p class="text-base font-bold text-blue-600 dark:text-blue-400">{{ $berandaSummary['commodities_monitored'] }} Komoditas</p>
                        </div>
                    </button>
                    </div>

                    <div x-cloak x-show="summaryModal !== null" x-transition class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" @click.self="summaryModal = null">
                        <section role="dialog" aria-modal="true" aria-labelledby="summary-modal-title" class="w-full max-w-4xl max-h-[85vh] overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-800">
                            <header class="flex items-start justify-between gap-4 border-b border-slate-200 p-5 dark:border-slate-700">
                                <div>
                                    <h2 id="summary-modal-title" x-show="summaryModal === 'average'" class="text-lg font-bold text-slate-900 dark:text-white">Rincian Perubahan Harga Komoditas</h2>
                                    <h2 x-show="summaryModal === 'up'" class="text-lg font-bold text-red-600 dark:text-red-400">Komoditas yang Mengalami Kenaikan</h2>
                                    <h2 x-show="summaryModal === 'down'" class="text-lg font-bold text-emerald-600 dark:text-emerald-400">Komoditas yang Mengalami Penurunan</h2>
                                    <h2 x-show="summaryModal === 'monitored'" class="text-lg font-bold text-blue-600 dark:text-blue-400">Daftar Komoditas Terpantau</h2>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">SIKEPO Pasar Panji &bull; {{ $startDate }} s/d {{ $endDate }}</p>
                                </div>
                                <button type="button" @click="summaryModal = null" aria-label="Tutup rincian" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:hover:bg-slate-700 dark:hover:text-white">
                                    <i class="fa-solid fa-xmark text-lg"></i>
                                </button>
                            </header>

                            <div class="max-h-[calc(85vh-88px)] overflow-auto p-5">
                                <div x-show="summaryModal !== 'monitored'">
                                    @if($berandaSummary['commodity_changes'] === [])
                                        <p class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada data pembanding harga untuk komoditas pada rentang ini.</p>
                                    @else
                                        <div class="overflow-x-auto">
                                            <table class="w-full min-w-[680px] text-left text-sm">
                                                <thead class="border-b border-slate-200 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                                    <tr>
                                                        <th class="px-3 py-2">Komoditas</th>
                                                        <th class="px-3 py-2">Harga pembanding</th>
                                                        <th class="px-3 py-2">Harga terbaru</th>
                                                        <th class="px-3 py-2">Perubahan harga</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                                    @foreach($berandaSummary['commodity_changes'] as $change)
                                                        <tr x-show="summaryModal === 'average' || summaryModal === '{{ $change['direction'] }}'">
                                                            <td class="px-3 py-3 font-semibold text-slate-800 dark:text-slate-200">{{ $change['commodity'] }}</td>
                                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-300">
                                                                Rp {{ number_format($change['start_price'], 0, ',', '.') }}
                                                                <span class="block text-xs text-slate-400">{{ \Carbon\Carbon::parse($change['start_date'])->format('d/m/Y') }}</span>
                                                            </td>
                                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-300">
                                                                Rp {{ number_format($change['end_price'], 0, ',', '.') }}
                                                                <span class="block text-xs text-slate-400">{{ \Carbon\Carbon::parse($change['end_date'])->format('d/m/Y') }}</span>
                                                            </td>
                                                            <td class="px-3 py-3 font-bold {{ $change['direction'] === 'up' ? 'text-red-600 dark:text-red-400' : ($change['direction'] === 'down' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500') }}">
                                                                {{ $change['price_change'] > 0 ? '+' : ($change['price_change'] < 0 ? '-' : '') }}Rp {{ number_format(abs($change['price_change']), 0, ',', '.') }}
                                                                <span class="block text-xs font-semibold">{{ $change['percentage_change'] > 0 ? '+' : '' }}{{ number_format($change['percentage_change'], 2, ',', '.') }}%</span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                    <p x-show="summaryModal === 'up' && {{ $berandaSummary['commodities_up'] === 0 ? 'true' : 'false' }}" class="mt-4 text-center text-sm text-slate-500 dark:text-slate-400">
                                        Tidak ada komoditas yang naik pada rentang tanggal ini.
                                    </p>
                                    <p x-show="summaryModal === 'down' && {{ $berandaSummary['commodities_down'] === 0 ? 'true' : 'false' }}" class="mt-4 text-center text-sm text-slate-500 dark:text-slate-400">
                                        Tidak ada komoditas yang turun pada rentang tanggal ini.
                                    </p>
                                </div>

                                <div x-show="summaryModal === 'monitored'">
                                    @if($berandaSummary['monitored_details'] === [])
                                        <p class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada komoditas terpantau pada rentang tanggal ini.</p>
                                    @else
                                        <div class="overflow-x-auto">
                                            <table class="w-full min-w-[560px] text-left text-sm">
                                                <thead class="border-b border-slate-200 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                                    <tr>
                                                        <th class="px-3 py-2">Komoditas</th>
                                                        <th class="px-3 py-2">Harga terakhir</th>
                                                        <th class="px-3 py-2">Perubahan harga</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                                                    @foreach($berandaSummary['monitored_details'] as $detail)
                                                        <tr>
                                                            <td class="px-3 py-3 font-semibold text-slate-800 dark:text-slate-200">{{ $detail['commodity'] }}</td>
                                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-300">
                                                                Rp {{ number_format($detail['end_price'], 0, ',', '.') }}
                                                                <span class="block text-xs text-slate-400">{{ \Carbon\Carbon::parse($detail['end_date'])->format('d/m/Y') }}</span>
                                                            </td>
                                                            <td class="px-3 py-3 font-semibold {{ $detail['direction'] === 'up' ? 'text-red-600 dark:text-red-400' : ($detail['direction'] === 'down' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500') }}">
                                                                @if($detail['percentage_change'] === null)
                                                                    Belum ada pembanding
                                                                @else
                                                                    {{ $detail['price_change'] > 0 ? '+' : ($detail['price_change'] < 0 ? '-' : '') }}Rp {{ number_format(abs($detail['price_change']), 0, ',', '.') }}
                                                                    <span class="block text-xs font-semibold">{{ $detail['percentage_change'] > 0 ? '+' : '' }}{{ number_format($detail['percentage_change'], 2, ',', '.') }}%</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                <div class="bg-white/90 dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-xl space-y-3">
                    <div class="border-b border-slate-200 dark:border-slate-700 pb-3">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                            <i class="fa-solid fa-scale-balanced text-blue-500"></i> Perbandingan Harga SIKEPO dan SP2KP
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ $startDate }} s/d {{ $endDate }} &bull; Menampilkan semua komoditas dari kedua sumber. Selisih dihitung sebagai SP2KP dikurangi SIKEPO jika tanggal dan satuan cocok.
                        </p>
                    </div>

                    @if($priceComparisons->isEmpty())
                        <p class="py-6 text-center text-sm text-slate-500 dark:text-slate-400">
                            Belum ada data komoditas SIKEPO atau SP2KP di database pada rentang terpilih.
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[760px] text-left text-xs">
                                <thead class="text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                                    <tr>
                                        <th class="px-3 py-2 font-semibold">Komoditas</th>
                                        <th class="px-3 py-2 font-semibold">Tanggal SIKEPO</th>
                                        <th class="px-3 py-2 font-semibold">Tanggal SP2KP</th>
                                        <th class="px-3 py-2 font-semibold">SIKEPO (Pasar Panji)</th>
                                        <th class="px-3 py-2 font-semibold">SP2KP</th>
                                        <th class="px-3 py-2 font-semibold">Selisih (SP2KP − SIKEPO)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/70">
                                    @foreach($priceComparisons as $comparison)
                                        <tr>
                                            <td class="px-3 py-2.5 font-semibold text-slate-800 dark:text-slate-200">{{ $comparison['commodity'] }}</td>
                                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">
                                                {{ $comparison['sikepo_date'] ? \Carbon\Carbon::parse($comparison['sikepo_date'])->format('d/m/Y') : '—' }}
                                            </td>
                                            <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">
                                                {{ $comparison['sp2kp_date'] ? \Carbon\Carbon::parse($comparison['sp2kp_date'])->format('d/m/Y') : '—' }}
                                            </td>
                                            <td class="px-3 py-2.5 text-slate-700 dark:text-slate-200">
                                                @if($comparison['sikepo_price'] !== null)
                                                    Rp {{ number_format($comparison['sikepo_price'], 0, ',', '.') }}
                                                    @if($comparison['sikepo_unit'])<span class="text-slate-400">/{{ $comparison['sikepo_unit'] }}</span>@endif
                                                @else
                                                    <span class="text-slate-400">Tidak tersedia</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2.5 text-slate-700 dark:text-slate-200">
                                                @if($comparison['sp2kp_price'] !== null)
                                                    Rp {{ number_format($comparison['sp2kp_price'], 0, ',', '.') }}
                                                    @if($comparison['sp2kp_unit'])<span class="text-slate-400">/{{ $comparison['sp2kp_unit'] }}</span>@endif
                                                @else
                                                    <span class="text-slate-400">Tidak tersedia</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2.5 font-bold {{ $comparison['difference'] > 0 ? 'text-red-600 dark:text-red-400' : ($comparison['difference'] < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500') }}">
                                                @if($comparison['difference'] === null)
                                                    <span class="text-amber-600 dark:text-amber-400">{{ $comparison['difference_reason'] }}</span>
                                                @else
                                                    {{ $comparison['difference'] > 0 ? '+' : ($comparison['difference'] < 0 ? '-' : '') }}Rp {{ number_format(abs($comparison['difference']), 0, ',', '.') }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="bg-white/90 dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-xl space-y-3">
                    <div class="flex justify-between items-center border-b border-slate-200 dark:border-slate-700 pb-3">
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                <i class="fa-solid fa-chart-line text-emerald-500"></i> Grafik Pergerakan Harga Harian SIKEPO dan SP2KP
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Filter: {{ $startDate }} s/d {{ $endDate }} &bull; Garis utuh: SIKEPO; garis putus-putus: SP2KP. Hanya tanggal dengan data database yang ditampilkan.</p>
                        </div>
                        <a href="?tab=monitoring_harga" class="text-xs font-bold text-blue-500 hover:underline">Lihat Detail &rarr;</a>
                    </div>
                    <div class="relative h-[420px]">
                        @if(empty($priceSourceChart['datasets']))
                            <div class="flex h-full items-center justify-center text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada data SIKEPO atau SP2KP dari database untuk komoditas dan rentang tanggal terpilih.
                            </div>
                        @else
                            <canvas id="priceChart"></canvas>
                        @endif
                    </div>
                </div>

            <!-- TAB 2: MONITORING HARGA (SIKEPO & SP2KP) -->
