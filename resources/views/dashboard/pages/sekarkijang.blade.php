<div class="bg-white/90 dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-xl space-y-4">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-200 dark:border-slate-700 pb-3 gap-2">
        <div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-table text-amber-500"></i>
                Rincian Perkembangan IPH Mingguan
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Wilayah Tapal Kuda - periode tabel {{ $iphStartMonthLabel }} {{ $iphStartYear }} sampai {{ $iphEndMonthLabel }} {{ $iphEndYear }} (%)
            </p>
        </div>
    </div>

    @if(session('iph_success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
            {{ session('iph_success') }}
        </div>
    @endif
    @error('iph_file')
        <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs font-semibold text-red-600 dark:text-red-400">
            {{ $message }}
        </div>
    @enderror
    @error('iph_period')
        <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs font-semibold text-red-600 dark:text-red-400">
            {{ $message }}
        </div>
    @enderror

    <div class="flex flex-col gap-3 rounded-xl border border-slate-200 dark:border-slate-700 p-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-[11px] text-slate-500 dark:text-slate-400 sm:max-w-[58%]">
            Unggah Excel IPH mingguan atau file rincian dengan kolom Kabupaten/Kota, Perubahan IPH, dan Komoditas Andil Besar. Sistem hanya mengambil tujuh wilayah Sekarkijang. Isi periode untuk file rincian.
        </p>
        <form method="POST" action="{{ route('sekarkijang-iph.upload') }}" enctype="multipart/form-data" class="flex w-full min-w-0 flex-col gap-2 sm:w-auto sm:flex-1 sm:flex-row sm:items-end sm:justify-end">
            @csrf
            <input type="file" name="iph_file" accept=".csv,.txt,.xls,.xlsx" required class="w-full min-w-0 text-xs text-slate-600 sm:max-w-[270px] file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold dark:text-slate-300 dark:file:bg-slate-700">
            <div class="w-full min-w-0 sm:max-w-[190px]">
                <label for="iphPeriod" class="mb-1 block text-[10px] font-semibold text-slate-500 dark:text-slate-400">Periode file rincian</label>
                <input id="iphPeriod" type="text" name="iph_period" value="{{ old('iph_period') }}" placeholder="M1 November 2026" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
            </div>
            <button type="submit" class="w-full shrink-0 rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-white shadow transition hover:bg-amber-400 sm:w-auto">
                <i class="fa-solid fa-file-arrow-up mr-1"></i> Upload Nilai IPH
            </button>
        </form>
    </div>

    <div class="border-b border-slate-200 dark:border-slate-700 pb-4">
        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Tren IPH</h4>
        <div class="relative h-[380px] w-full">
            <canvas id="iphWeeklyChart" aria-label="Grafik nilai IPH mingguan tujuh kabupaten dan kota" role="img"></canvas>
        </div>
    </div>

    <form method="GET" action="" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 dark:border-slate-700 p-4 sm:grid-cols-2 xl:grid-cols-[1.4fr_0.9fr_1.4fr_0.9fr_auto] xl:items-end">
        <input type="hidden" name="tab" value="sekarkijang">
        <input type="hidden" name="source" value="sp2kp">
        <input type="hidden" name="commodity" value="all">
        <input type="hidden" name="start_date" value="{{ $sekarkijangComparisonStartDate }}">
        <input type="hidden" name="end_date" value="{{ $sekarkijangComparisonEndDate }}">
        @if($sekarkijangSelectedCommodity)
            <input type="hidden" name="sekarkijang_commodity" value="{{ $sekarkijangSelectedCommodity }}">
        @endif

        <div class="space-y-1.5">
            <label for="iphStartMonth" class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Bulan Awal</label>
            <select id="iphStartMonth" name="iph_start_month" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                @foreach($iphMonthOptions as $monthNumber => $monthName)
                    <option value="{{ sprintf('%02d', $monthNumber) }}" {{ $iphStartMonth === sprintf('%02d', $monthNumber) ? 'selected' : '' }}>{{ $monthName }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1.5">
            <label for="iphStartYear" class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun Awal</label>
            <select id="iphStartYear" name="iph_start_year" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                @foreach($iphYearOptions as $yearOption)
                    <option value="{{ $yearOption }}" {{ $iphStartYear === $yearOption ? 'selected' : '' }}>{{ $yearOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1.5">
            <label for="iphEndMonth" class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Bulan Akhir</label>
            <select id="iphEndMonth" name="iph_end_month" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                @foreach($iphMonthOptions as $monthNumber => $monthName)
                    <option value="{{ sprintf('%02d', $monthNumber) }}" {{ $iphEndMonth === sprintf('%02d', $monthNumber) ? 'selected' : '' }}>{{ $monthName }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1.5">
            <label for="iphEndYear" class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Tahun Akhir</label>
            <select id="iphEndYear" name="iph_end_year" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                @foreach($iphYearOptions as $yearOption)
                    <option value="{{ $yearOption }}" {{ $iphEndYear === $yearOption ? 'selected' : '' }}>{{ $yearOption }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-600 px-6 py-3 text-sm font-bold text-white shadow transition hover:bg-orange-500">
            <i class="fa-solid fa-filter"></i>
            Filter Periode
        </button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
        <table class="min-w-[1450px] w-full border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                    <th scope="col" class="border-b border-r border-slate-200 dark:border-slate-700 px-4 py-4 text-left whitespace-nowrap">Bulan &amp; Tahun</th>
                    <th scope="col" class="border-b border-r border-slate-200 dark:border-slate-700 px-4 py-4 text-center">Minggu</th>
                    @foreach($iphWeeklySummary as $row)
                        @if($row['code'] !== '35')
                        <th scope="col" class="border-b border-r border-slate-200 dark:border-slate-700 px-4 py-4 text-center whitespace-nowrap">IPH {{ $row['name'] }}</th>
                        @endif
                    @endforeach
                    <th scope="col" class="border-b border-r border-slate-200 dark:border-slate-700 px-4 py-4 text-center whitespace-nowrap">Komoditas Penyumbang (Kabupaten Situbondo)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($iphTableWeekIndices as $weekIndex)
                    @php
                        $week = $iphWeekColumns[$weekIndex];
                        preg_match('/^M([1-5])\s+(.+)$/', $week, $weekParts);
                        $weekNumber = (int) ($weekParts[1] ?? 0);
                        $weekLabel = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V'][$weekNumber] ?? '—';
                        $monthAndYear = $weekParts[2] ?? $week;
                        $weekKey = $orderedIphWeekKeys[$weekIndex];
                    @endphp
                    <tr data-iph-period="{{ $monthAndYear }}" class="bg-white dark:bg-slate-800/70 hover:bg-blue-50 dark:hover:bg-slate-700/60">
                        <th scope="row" class="border-b border-r border-slate-200 dark:border-slate-700 px-4 py-5 text-left font-semibold text-slate-800 dark:text-white whitespace-nowrap">{{ $monthAndYear }}</th>
                        <td class="border-b border-r border-slate-200 dark:border-slate-700 px-4 py-5 text-center text-slate-600 dark:text-slate-300">{{ $weekLabel }}</td>
                        @foreach($iphWeeklySummary as $row)
                            @if($row['code'] !== '35')
                            @php
                                $value = $row['values'][$weekIndex] ?? null;
                            @endphp
                            <td class="border-b border-r border-slate-200 dark:border-slate-700 px-4 py-5 text-center tabular-nums {{ is_numeric($value) ? ($value > 0 ? 'text-red-600 dark:text-red-400' : ($value < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500')) : 'text-slate-400' }}">
                                {{ is_numeric($value) ? number_format((float) $value, 2, ',', '.') : '—' }}
                            </td>
                            @endif
                        @endforeach
                        <td class="min-w-[280px] border-b border-r border-slate-200 dark:border-slate-700 px-4 py-4 align-top text-slate-700 dark:text-slate-300">
                            @php
                                $commodityText = $iphCommodityContributions[$weekKey] ?? '';
                                $commodityItems = preg_split('/\s*[,;\r\n]+\s*/u', $commodityText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                            @endphp
                            @if($commodityItems !== [])
                                <ul class="list-disc space-y-1 pl-5">
                                    @foreach($commodityItems as $commodityItem)
                                        <li>{{ trim($commodityItem) }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-slate-400">Belum ada data komoditas.</span>
                            @endif
                        </td>
                    </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($iphWeeklySummary) + 2 }}" class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Tidak ada data IPH pada periode yang dipilih.
                                </td>
                            </tr>
                        @endforelse
            </tbody>
        </table>
    </div>

    <p class="text-[11px] text-slate-500 dark:text-slate-400">
        Komoditas penyumbang Situbondo ditampilkan per minggu dari unggahan Excel. Harga dan ranking tidak ditampilkan. Geser tabel ke samping untuk melihat seluruh kolom.
    </p>
</div>

<!-- PERBANDINGAN HARGA 20 KOMODITAS SP2KP -->
<div class="bg-white/90 dark:bg-slate-800/90 p-5 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-xl space-y-4">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center border-b border-slate-200 dark:border-slate-700 pb-3 gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-chart-line text-emerald-500"></i>
                Perbandingan Harga Antar Kabupaten/Kota Sekarkijang - SP2KP
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Tren {{ $sekarkijangSelectedCommodity ?? 'komoditas' }} hingga {{ \Carbon\Carbon::parse($sekarkijangComparisonEndDate)->translatedFormat('d M Y') }}.
                Situbondo memakai data SP2KP dari Monitoring Harga bila tersedia; enam wilayah lainnya diambil langsung dari SP2KP.
            </p>
        </div>

        <form method="GET" action="" class="flex flex-wrap items-center gap-2 bg-slate-50 dark:bg-slate-900 p-2 rounded-xl border border-slate-200 dark:border-slate-700/80">
            <input type="hidden" name="tab" value="sekarkijang">
            <input type="hidden" name="source" value="sp2kp">
            <input type="hidden" name="commodity" value="all">

            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                <label for="sekarkijangCommodity">Komoditas:</label>
                <select id="sekarkijangCommodity" name="sekarkijang_commodity" onchange="this.form.submit()" class="max-w-[220px] bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-white px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-600 focus:outline-none">
                    @foreach($sekarkijangCommodityOptions as $commodityName)
                        <option value="{{ $commodityName }}" {{ $sekarkijangSelectedCommodity === $commodityName ? 'selected' : '' }}>{{ $commodityName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400 border-l border-slate-200 dark:border-slate-700 pl-2">
                <label for="sekarkijangMonth">Bulan:</label>
                <input id="sekarkijangMonth" type="month" value="{{ $periodStart->format('Y-m') }}" class="bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-white px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-600 focus:outline-none cursor-pointer">
                <label for="sekarkijangWeek">Minggu:</label>
                <select id="sekarkijangWeek" class="bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-white px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-600 focus:outline-none cursor-pointer">
                    <option value="" {{ $selectedSekarkijangWeek === '' ? 'selected' : '' }}>Pilih minggu</option>
                    <option value="all" {{ $selectedSekarkijangWeek === 'all' ? 'selected' : '' }}>Semua minggu</option>
                    <option value="1" {{ $selectedSekarkijangWeek === '1' ? 'selected' : '' }}>Minggu Pertama</option>
                    <option value="2" {{ $selectedSekarkijangWeek === '2' ? 'selected' : '' }}>Minggu Kedua</option>
                    <option value="3" {{ $selectedSekarkijangWeek === '3' ? 'selected' : '' }}>Minggu Ketiga</option>
                    <option value="4" {{ $selectedSekarkijangWeek === '4' ? 'selected' : '' }}>Minggu Keempat</option>
                    <option value="5" {{ $selectedSekarkijangWeek === '5' ? 'selected' : '' }}>Minggu Kelima</option>
                </select>
            </div>

            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400 border-l border-slate-200 dark:border-slate-700 pl-2">
                <span>Tanggal:</span>
                <input id="sekarkijangStartDate" type="date" name="start_date" value="{{ $sekarkijangComparisonStartDate }}" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-white px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-600 focus:outline-none cursor-pointer">
                <span>s/d</span>
                <input id="sekarkijangEndDate" type="date" name="end_date" value="{{ $sekarkijangComparisonEndDate }}" onchange="this.form.submit()" class="bg-white dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-white px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-600 focus:outline-none cursor-pointer">
            </div>
        </form>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
            {{ session('success') }}
        </div>
    @endif
    @error('excel_file')
        <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs font-semibold text-red-600 dark:text-red-400">
            {{ $message }}
        </div>
    @enderror
    @error('sp2kp')
        <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs font-semibold text-red-600 dark:text-red-400">
            {{ $message }}
        </div>
    @enderror

    @if(session('warning'))
        <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-xs font-semibold text-amber-700 dark:text-amber-300">
            {{ session('warning') }}
        </div>
    @endif

    <form method="POST" action="{{ route('sekarkijang-prices.fetch-all') }}" class="flex flex-col gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-900/60 dark:bg-emerald-950/20">
        @csrf
        <input type="hidden" name="start_date" value="{{ $sekarkijangComparisonStartDate }}">
        <input type="hidden" name="end_date" value="{{ $sekarkijangComparisonEndDate }}">
        @if($sekarkijangSelectedCommodity)
            <input type="hidden" name="sekarkijang_commodity" value="{{ $sekarkijangSelectedCommodity }}">
        @endif
        <p class="text-[11px] text-slate-600 dark:text-slate-300">
            Ambil harga SP2KP Kabupaten/Kota Probolinggo, Bondowoso, Banyuwangi, Jember, dan Lumajang sekaligus. Data Situbondo menggunakan tabel Monitoring Harga yang sudah ada.
        </p>
        <button type="submit" class="shrink-0 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow transition hover:bg-emerald-500">
            <i class="fa-solid fa-cloud-arrow-down mr-1"></i> Ambil Data Semua Wilayah SP2KP
        </button>
    </form>

    @if(count($sekarkijangComparisonDatasets) > 0)
        <div class="overflow-x-auto">
            <div class="relative h-[480px] min-w-[900px]">
                <canvas id="sekarkijangRegionComparisonChart"></canvas>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Situbondo menampilkan data {{ $sekarkijangSitubondoSource }}; data enam wilayah lainnya diambil langsung dari SP2KP.
        </p>
    @else
        <div class="flex min-h-[300px] items-center justify-center rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-6 text-center text-sm text-slate-500 dark:text-slate-400">
            Belum ada data harga untuk komoditas ini. Ambil data semua wilayah dari SP2KP atau pastikan data SP2KP Situbondo sudah tersedia di Monitoring Harga.
        </div>
    @endif
    
</div>
