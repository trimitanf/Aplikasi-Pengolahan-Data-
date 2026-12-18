@php
    $number = fn ($value) => number_format($value, 0, ',', '.');
    $filterLabels = ['tahun' => 'Tahun', 'periode' => 'Bulan Anggaran', 'komoditi' => 'Komoditi', 'asal_produk' => 'Asal Produk', 'upt' => 'UPT', 'metode' => 'Metode Sampling'];
    $baseFilters = \Illuminate\Support\Arr::except($filters, ['kategori_tmk', 'rincian_tmk', 'kategori_page']);
    $categoryUrl = fn ($key) => route('penandaan.dashboard', [...$baseFilters, 'kategori_tmk' => $key]).'#rincian-tmk';
    $selectedFinding = $filters['rincian_tmk'] ?? null;
    $selectedCategory = $filters['kategori_tmk'] ?? null;
    $pies = [];
    foreach ($byCommodity as $code => $counts) {
        $pies[$code] = [];
        foreach (['mk' => 'MK', 'tmk' => 'TMK', 'other' => 'Belum ada / status lain'] as $key => $label) {
            if ($key === 'other' && ! $counts[$key]) {
                continue;
            }
            $pies[$code][] = [
                'label' => $label,
                'count' => $counts[$key],
                'share' => $counts['total'] ? number_format($counts['percentages'][$key], 2, ',', '.').'%' : '—',
                'color' => ['mk' => '#0f766e', 'tmk' => '#be3656', 'other' => '#64748b'][$key],
            ];
        }
    }
    $unclassified = $summary['total'] - array_sum(array_column($byCommodity, 'total'));
    $tmkPanels = [
        'tmkSeverity' => [
            'title' => 'Kategori TMK',
            'series' => [
                ['key' => 'mayor', 'label' => 'TMK Mayor', 'color' => '#be3656'],
                ['key' => 'minor', 'label' => 'TMK Minor', 'color' => '#92400e'],
            ],
        ],
        'tmkAcquisition' => [
            'title' => 'Perolehan Sampel TMK',
            'series' => [
                ['key' => 'online', 'label' => 'Online', 'color' => '#0f766e'],
                ['key' => 'offline', 'label' => 'Offline', 'color' => '#1d4ed8'],
            ],
        ],
        'tieCount' => [
            'title' => 'Jumlah Produk TIE',
            'series' => [
                ['key' => 'tie', 'label' => 'TIE', 'color' => '#7c3aed'],
            ],
        ],
    ];
    $tmkTotal = array_sum(array_column($tmkByCommodity, 'total'));
    $missingSeverity = $tmkTotal - array_sum(array_column($tmkByCommodity, 'mayor')) - array_sum(array_column($tmkByCommodity, 'minor'));
    $missingMethod = $tmkTotal - array_sum(array_column($tmkByCommodity, 'online')) - array_sum(array_column($tmkByCommodity, 'offline'));
    $series = ['OBA' => '#0f766e', 'OK' => '#2563eb', 'SK' => '#b45309'];
    if (array_sum(array_column($findingBreakdown, 'SEMUA'))) {
        $series['SEMUA'] = '#64748b';
    }
    $findingLabels = array_keys($findings);
    $chartData = [
        'findings' => [
            'rows' => array_map(fn ($label) => [
                'label' => $label,
                'total' => $findings[$label]['count'],
                'share' => $findingTotal ? number_format($findings[$label]['basisPoints'] / 100, 2, ',', '.').'%' : null,
                'url' => $findings[$label]['count']
                    ? route('penandaan.dashboard', [...$baseFilters, 'rincian_tmk' => $label]).'#rincian-tmk'
                    : null,
            ], $findingLabels),
            'series' => array_values(array_map(fn ($code, $color) => [
                'label' => $code === 'SEMUA' ? 'Belum teridentifikasi' : $code,
                'color' => $color,
                'counts' => array_map(fn ($label) => $findingBreakdown[$label][$code], $findingLabels),
            ], array_keys($series), array_values($series))),
        ],
        'tmkByCommodity' => $tmkByCommodity,
        'tmkPanels' => $tmkPanels,
        'pies' => $pies,
        'trend' => ['labels' => $trendLabels, 'rows' => array_values($trend)],
        'categories' => array_map(fn ($item) => [
            ...$item, 'url' => $categoryUrl($item['key']), 'selected' => $selectedCategory === $item['key'],
        ], array_slice($categories, 0, 8)),
    ];
    $metrics = [
        ['Jumlah Pengawasan', 'total', 'Total jumlah data yang diawasi', 'text-blue-800', 'bg-blue-600', 'bg-blue-50'],
        ['Jumlah MK', 'mk', 'Memenuhi Ketentuan', 'text-teal-800', 'bg-teal-700', 'bg-teal-50'],
        ['Jumlah TMK', 'tmk', 'Tidak Memenuhi Ketentuan', 'text-rose-800', 'bg-rose-600', 'bg-rose-50'],
    ];
@endphp

<x-layouts.app title="Dashboard Pengawasan Penandaan OTSK">
    <x-slot:header>Dashboard Pengawasan Penandaan OTSK</x-slot:header>
    <x-slot:breadcrumb>Pengawasan Penandaan / Dashboard</x-slot:breadcrumb>
    <div class="min-w-0 space-y-5" x-data="penandaanDashboard(@js($chartData))">
        <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
            <form method="GET" action="{{ route('penandaan.dashboard') }}" class="flex flex-wrap items-end gap-3">
                @foreach ($filterLabels as $field => $label)
                    <div class="min-w-36 flex-1">
                        <label for="dashboard-{{ $field }}" class="mb-1 block text-xs font-semibold text-slate-700">{{ $label }}</label>
                        <select id="dashboard-{{ $field }}" name="{{ $field }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">
                            @if ($field === 'upt')
                                @include('penandaan::partials.upt-options', ['upts' => $choices['upt']])
                            @else
                                <option value="">{{ match ($field) { 'tahun' => 'Semua Tahun', 'komoditi' => 'Semua Komoditi', default => 'Semua' } }}</option>
                                @foreach ($choices[$field] as $value => $option)
                                    <option value="{{ $value }}" @selected((string) ($filters[$field] ?? '') === (string) $value)>{{ $option }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                @endforeach
                <x-button type="submit" size="sm" class="h-9">Terapkan</x-button>
                <a href="{{ route('penandaan.dashboard') }}" class="flex h-9 items-center rounded-lg border border-gray-300 px-3 text-xs font-medium text-slate-700 hover:bg-slate-50">Reset</a>
            </form>
        </section>

        <section aria-label="Ringkasan dataset" class="space-y-3">
            <dl class="grid gap-4 md:grid-cols-3">
                @foreach ($metrics as [$label, $key, $caption, $color, $bar, $tint])
                    @php($share = $percentages[$key])
                    <div class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
                        <dt class="text-sm font-semibold text-slate-700">{{ $label }}</dt>
                        <dd class="mt-2 flex flex-wrap items-center justify-between gap-2 tabular-nums {{ $color }}">
                            <span class="text-3xl font-bold">{{ $number($summary[$key]) }}</span>
                            <span class="rounded-full px-2.5 py-1 text-sm font-semibold {{ $tint }}">{{ $share === null ? '—' : number_format($share, 2, ',', '.').'%' }}</span>
                        </dd>
                        <dd class="mt-2 text-xs text-slate-600">{{ $caption }}</dd>
                        <dd aria-hidden="true" class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $bar }}" style="width: {{ $share ?? 0 }}%"></div>
                        </dd>
                    </div>
                @endforeach
        </section>

        @if ($summary['total'] === 0)
            <x-empty-state :title="array_filter($baseFilters) ? 'Tidak Ada Sampel untuk Filter Ini' : 'Belum Ada Sampel SIPT'"
                :description="array_filter($baseFilters) ? 'Ubah periode, komoditi, asal produk, UPT, atau metode sampling.' : 'Dashboard terisi setelah berkas SIPT Penandaan diunggah.'">
                <x-slot:action>
                    <a href="{{ route('penandaan.dataset.index') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Kelola Dataset</a>
                </x-slot:action>
            </x-empty-state>
        @endif

        <section aria-labelledby="commodity-title" class="space-y-3">
            <h2 id="commodity-title" class="text-lg font-bold text-slate-900">Total Pengawasan Penandaan per Komoditi</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                @foreach ($pies as $code => $slices)
                    <article class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
                        <h3 class="text-center text-sm font-bold text-slate-900">{{ $choices['komoditi'][$code] }}</h3>
                        <p class="mt-1 text-center text-xs text-slate-600">{{ $number($byCommodity[$code]['total']) }} pengawasan</p>
                        <div class="relative mx-auto my-4 flex h-64 max-w-64 items-center justify-center">
                            @if ($byCommodity[$code]['total'])
                                <canvas x-ref="pie{{ $code }}" role="img" aria-label="Proporsi hasil pengawasan {{ $code }}" aria-describedby="legend-{{ $code }}"></canvas>
                            @else
                                <p class="text-sm text-slate-500">Tidak ada data untuk pilihan ini</p>
                            @endif
                        </div>
                        <dl id="legend-{{ $code }}" class="divide-y divide-slate-100 text-sm">
                            @foreach ($slices as $slice)
                                <div class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <dt class="flex items-center gap-2 text-slate-700">
                                        <span class="size-2.5 rounded-full" style="background-color: {{ $slice['color'] }}"></span>
                                        {{ $slice['label'] }}
                                    </dt>
                                    <dd class="font-semibold tabular-nums text-slate-900">
                                        {{ $number($slice['count']) }}
                                        <span class="ml-2 text-xs text-slate-600">{{ $slice['share'] }}</span>
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach
        </section>

        <section aria-labelledby="origin-title" class="space-y-3">
            <h2 id="origin-title" class="text-lg font-bold text-slate-900">Rincian Pengawasan Berdasarkan Asal Produk</h2>
            <div class="grid gap-4 lg:grid-cols-3">
                @foreach ($byOrigin as $code => $origins)
                    @include('penandaan::partials.origin-bars')
                @endforeach
            </div>
        </section>

        <section aria-labelledby="tmk-overview-title" class="space-y-3">
            <h2 id="tmk-overview-title" class="text-lg font-bold text-slate-900">Ringkasan TMK per Komoditi</h2>
            <div class="grid gap-4 xl:grid-cols-3">
                @foreach ($tmkPanels as $ref => $panel)
                    <x-card :title="$panel['title']">
                        <div class="flex min-h-5 flex-wrap gap-x-4 gap-y-1">
                            @foreach ($panel['series'] as $seriesItem)
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                                    <span aria-hidden="true" class="size-2.5 rounded-sm" style="background-color: {{ $seriesItem['color'] }}"></span>
                                    {{ $seriesItem['label'] }}
                                </span>
                            @endforeach
                        </div>
                        <div class="relative mt-3 h-52">
                            <canvas x-ref="{{ $ref }}" role="img" aria-label="{{ $panel['title'] }} per komoditi. Angka tersedia pada tabel di bawah."></canvas>
                        </div>
                        <details class="mt-3 text-xs text-slate-700">
                            <summary class="cursor-pointer font-semibold text-teal-800">Lihat angka {{ $panel['title'] }}</summary>
                            <table class="mt-2 w-full tabular-nums">
                                <caption class="sr-only">{{ $panel['title'] }} per komoditi</caption>
                                <thead><tr class="border-b border-slate-200">
                                    <th scope="col" class="py-1.5 text-left">Komoditi</th>
                                    @foreach ($panel['series'] as $seriesItem)
                                        <th scope="col" class="py-1.5 text-right">{{ $seriesItem['label'] }}</th>
                                    @endforeach
                                </tr></thead>
                                <tbody>
                                    @foreach ($tmkByCommodity as $code => $counts)
                                        <tr class="border-b border-slate-100">
                                            <th scope="row" class="py-1.5 text-left font-medium" title="{{ $choices['komoditi'][$code] }}">{{ $code }}</th>
                                            @foreach ($panel['series'] as $seriesItem)
                                                <td class="py-1.5 text-right">{{ $number($counts[$seriesItem['key']]) }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </details>
                        @if ($ref === 'tmkSeverity' && $missingSeverity)
                            <p class="mt-2 text-xs text-slate-600">{{ $number($missingSeverity) }} sampel TMK belum memiliki kategori yang dikenali.</p>
                        @elseif ($ref === 'tmkAcquisition' && $missingMethod)
                            <p class="mt-2 text-xs text-slate-600">{{ $number($missingMethod) }} sampel TMK belum memiliki metode Online atau Offline.</p>
                        @elseif ($ref === 'tieCount')
                            <p class="mt-2 text-xs text-slate-600">TIE (Tanpa Izin Edar) juga tercakup dalam TMK Mayor.</p>
                        @endif
                    </x-card>
                @endforeach
            </div>
            @if ($summary['tmk'] > $tmkTotal)
                <p class="text-xs text-slate-600">{{ $number($summary['tmk'] - $tmkTotal) }} sampel TMK memiliki komoditi yang belum dikenali.</p>
            @endif
        </section>

        <x-card title="Rincian Temuan TMK" subtitle="Berdasarkan pilihan Rincian TMK pada sampel dengan kesimpulan TMK Pusat">
            <div class="mb-4 flex flex-col items-start gap-2">
                <strong class="text-sm text-slate-900">{{ $number($findingTotal) }} temuan dari {{ $number($summary['tmk'] - $missingFindings) }} sampel</strong>
                <div class="flex flex-wrap gap-4 text-xs font-semibold text-slate-700">
                    @foreach ($series as $code => $color)
                        <span class="flex items-center gap-1.5">
                            <span class="size-3 rounded-sm" style="background-color: {{ $color }}"></span>
                            {{ $code === 'SEMUA' ? 'Belum teridentifikasi' : $code }}
                            {{ $number(array_sum(array_column($findingBreakdown, $code))) }}
                        </span>
                    @endforeach
                </div>
            </div>
            <div class="relative w-full" style="height: {{ count($findings) * 34 + 48 }}px">
                <canvas x-ref="findings" role="img" aria-label="Grafik batang jumlah temuan TMK per komoditi" aria-describedby="finding-chart-help"></canvas>
            </div>
            <details class="mt-3 text-xs text-slate-700" @if ($selectedFinding !== null) open @endif>
                <summary class="cursor-pointer font-semibold text-teal-800">Lihat semua rincian</summary>
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-left tabular-nums">
                        <caption class="sr-only">Jumlah dan persentase temuan TMK per komoditi</caption>
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th scope="col" class="px-2 py-2">Rincian</th>
                                @foreach ($series as $code => $color)
                                    <th scope="col" class="px-2 py-2 text-right">{{ $code === 'SEMUA' ? 'Belum teridentifikasi' : $code }}</th>
                                @endforeach
                                <th scope="col" class="px-2 py-2 text-right">Total</th>
                                <th scope="col" class="px-2 py-2 text-right">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chartData['findings']['rows'] as $row)
                                <tr class="border-b border-slate-100">
                                    <th scope="row" class="px-2 py-2 font-medium">
                                        @if ($row['url'])
                                            <a href="{{ $row['url'] }}" class="text-teal-800 hover:underline"
                                                @if ($row['label'] === $selectedFinding) aria-current="true" @endif>{{ $row['label'] }}</a>
                                        @else
                                            {{ $row['label'] }}
                                        @endif
                                    </th>
                                    @foreach (array_keys($series) as $code)
                                        <td class="px-2 py-2 text-right">{{ $number($findingBreakdown[$row['label']][$code]) }}</td>
                                    @endforeach
                                    <td class="px-2 py-2 text-right font-semibold">{{ $number($row['total']) }}</td>
                                    <td class="px-2 py-2 text-right">{{ $row['share'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @if ($missingFindings)
                <p class="mt-2 text-xs text-amber-800">{{ $number($missingFindings) }} sampel TMK belum memiliki rincian yang dapat dihitung.</p>
            @endif
        </x-card>

        <div class="grid min-w-0 items-start gap-5 xl:grid-cols-2">
            <x-card title="Tren Hasil Pengawasan" subtitle="Kesimpulan pusat per Bulan Anggaran">
                @if ($trend)
                    <div class="relative h-64 sm:h-72"><canvas x-ref="trend" role="img" aria-label="Grafik tren hasil pengawasan"></canvas></div>
                    <details class="mt-3 text-xs text-slate-700">
                        <summary class="cursor-pointer font-semibold text-teal-800">Lihat data tren</summary>
                        <div class="mt-2 overflow-x-auto">
                            <table class="w-full text-left tabular-nums">
                                <thead><tr class="border-b"><th scope="col" class="py-2">Bulan</th><th scope="col">MK</th><th scope="col">TMK</th><th scope="col">Menunggu</th><th scope="col">Status Lain</th></tr></thead>
                                <tbody>
                                    @foreach (array_values($trend) as $i => $month)
                                        <tr class="border-b border-slate-100">
                                            <th scope="row" class="py-1.5 font-medium">{{ $trendLabels[$i] }}</th>
                                            @foreach ($month as $count)
                                                <td>{{ $number($count) }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @else
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada data tren.</p>
                @endif
            </x-card>

            <x-card title="Kategori TMK Terbanyak" subtitle="Berdasarkan kesimpulan TMK dari Pusat">
                @if ($categories)
                    <div class="relative h-64 sm:h-72"><canvas x-ref="categories" role="img" aria-label="Grafik jumlah sampel menurut kategori TMK"></canvas></div>
                    <details class="mt-3 text-xs text-slate-700">
                        <summary class="cursor-pointer font-semibold text-teal-800">Lihat semua kategori</summary>
                        <ul class="mt-2 divide-y divide-slate-100">
                            @foreach ($categories as $category)
                                <li>
                                    <a href="{{ $categoryUrl($category['key']) }}" class="flex items-center justify-between gap-3 py-1.5 text-teal-800 hover:underline">
                                        <span class="min-w-0 break-words">{{ $category['label'] }}</span>
                                        <span class="shrink-0 font-semibold tabular-nums">{{ $number($category['count']) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @else
                    <p class="py-8 text-center text-sm text-slate-500">Belum ada sampel dengan kesimpulan TMK Pusat.</p>
                @endif
            </x-card>
        </div>

        @if ($selectedCategory !== null || $selectedFinding !== null)
            <section id="rincian-tmk" aria-label="Rincian sampel TMK" class="scroll-mt-4">
                <x-card title="Rincian Sampel TMK" :subtitle="($selectedFinding ?? collect($categories)->firstWhere('key', $selectedCategory)['label'] ?? $selectedCategory).' · '.$number($detailTotal).' sampel'">
                    <x-slot:headerAction>
                        <a href="{{ route('penandaan.dashboard', $baseFilters) }}" class="text-xs font-semibold text-teal-800 hover:underline">Tutup rincian</a>
                    </x-slot:headerAction>
                    <div class="overflow-x-auto rounded-lg border border-slate-200" tabindex="0" role="region" aria-label="Tabel rincian sampel TMK">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-700">
                                <tr>
                                    @foreach (['Kode Sampel', 'Nama Sampel', 'UPT', 'Rincian Ketidaksesuaian', 'Usulan Tindak Lanjut'] as $header)
                                        <th scope="col" class="px-3 py-2.5">{{ $header }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($details as $sample)
                                    @php($code = $sample->sourceValue('kode_sampel'))
                                    <tr class="align-top">
                                        <td class="min-w-36 px-3 py-2.5">
                                            <a href="{{ route('penandaan.dataset.show', ['dataset' => $sample->dataset, 'cari' => \Illuminate\Support\Str::limit($code ?: ($sample->sourceValue('nama_sampel') ?? ''), 100, '')]) }}#sampel-{{ $sample->id }}"
                                                class="font-semibold text-teal-800 hover:underline">{{ $code ?: 'Buka dataset' }}</a>
                                        </td>
                                        <td class="min-w-36 px-3 py-2.5">{{ $sample->sourceValue('nama_sampel') ?? '—' }}</td>
                                        <td class="min-w-32 px-3 py-2.5">{{ $sample->sourceValue('upt') ?? '—' }}</td>
                                        <td class="min-w-44 px-3 py-2.5 break-words whitespace-pre-line">{{ $sample->sourceValue('rincian_ketidaksesuaian') ?? '—' }}</td>
                                        <td class="min-w-44 px-3 py-2.5 break-words whitespace-pre-line">{{ $sample->sourceValue('usulan_tindak_lanjut') ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Tidak ada sampel pada kategori dan filter ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($details->hasPages())
                        <div class="mt-4">{{ $details->links() }}</div>
                    @endif
                </x-card>
            </section>
        @endif
    </div>
</x-layouts.app>
