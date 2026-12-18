@php
    $number = fn (int $value) => number_format($value, 0, ',', '.');
    $percent = fn (?float $rate) => $rate === null ? '—' : number_format($rate * 100, 2, ',', '.').'%';
    $selectClass = 'h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs font-medium text-gray-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600';
    $filterLabel = 'block text-[10px] font-bold uppercase tracking-wider text-gray-600';
    $tableGrid = 'border-collapse [&_th]:border [&_th]:border-gray-300 [&_td]:border [&_td]:border-gray-300';
@endphp

<x-layouts.app title="Rekap Penandaan">
    <x-slot:header>Rekap Penandaan</x-slot:header>
    <x-slot:breadcrumb>Rekap</x-slot:breadcrumb>

    <div class="min-w-0 space-y-6">
        <x-card>
            <form method="GET" action="{{ route('penandaan.rekap.index') }}" class="flex flex-col gap-4 lg:flex-row lg:items-end">
                <div class="grid flex-1 gap-3 sm:grid-cols-3">
                    <label class="space-y-1.5">
                        <span class="{{ $filterLabel }}">Tahun</span>
                        <select name="tahun" class="{{ $selectClass }}">
                            <option value="">Semua Tahun</option>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </label>
                    @foreach (['bulan_awal' => 'Bulan Awal', 'bulan_akhir' => 'Bulan Akhir'] as $name => $label)
                        <label class="space-y-1.5">
                            <span class="{{ $filterLabel }}">{{ $label }}</span>
                            <select name="{{ $name }}" class="{{ $selectClass }}">
                                @foreach ($months as $month => $monthName)
                                    <option value="{{ $month }}" @selected($filters[$name] === $month)>{{ $monthName }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <x-button type="submit" size="sm" class="h-9 font-semibold">Terapkan Filter</x-button>
                    <a href="{{ route('penandaan.rekap.export', $filters) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                        <svg aria-hidden="true" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Ekspor Excel Rekap (.xlsx)
                    </a>
                </div>
            </form>
            @if ($errors->any())
                <ul role="alert" class="mt-3 list-inside list-disc text-xs font-medium text-gray-900">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <section aria-labelledby="rekap-penandaan-heading" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs">
            <header class="space-y-2 border-b border-gray-200 bg-slate-50/70 px-4 py-6 text-center sm:p-7">
                <h2 id="rekap-penandaan-heading" class="text-base font-extrabold tracking-tight text-gray-900 sm:text-lg">
                    Rekap Data Pengawasan Penandaan
                </h2>
                <p class="text-xs font-semibold text-blue-800">Periode laporan {{ $periodLabel }}</p>
            </header>

            @if ($notes)
                <ul class="mx-4 mt-4 list-inside list-disc space-y-1 rounded-r-lg border-l-2 border-amber-400 bg-amber-50 px-4 py-2 text-xs leading-relaxed text-amber-900 md:mx-6">
                    @foreach ($notes as $note)
                        <li>{{ $note }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,27rem),1fr))] items-start gap-4 p-4 md:gap-6 md:p-6">
                @foreach ($tables as $commodity => $table)
                    <div class="min-w-0 overflow-hidden rounded-xl border border-gray-300">
                        <div class="overflow-x-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-gray-900"
                            tabindex="0" role="region" aria-label="Rekap {{ $table['label'] }}">
                            <table class="{{ $tableGrid }} w-full min-w-[26rem] table-fixed text-xs tabular-nums text-gray-800">
                                <caption class="sr-only">Hasil pengawasan dan uraian TMK {{ $table['label'] }}</caption>
                                <colgroup>
                                    <col class="w-[37%]">
                                    <col class="w-[15%]">
                                    <col class="w-[10%]">
                                    <col class="w-[14%]">
                                    <col class="w-[10%]">
                                    <col class="w-[14%]">
                                </colgroup>
                                <thead class="border-b border-gray-300 bg-gray-100 text-right font-bold uppercase tracking-wide text-gray-900">
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-left">{{ $table['label'] }}</th>
                                        @foreach (['Jumlah Diawasi', 'MK', '% MK', 'TMK', '% TMK'] as $heading)
                                            <th scope="col" class="px-1.5 py-3">{{ $heading }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                @foreach (['' => array_slice($table['summary'], 0, 1), 'Rincian berdasarkan asal produk' => array_slice($table['summary'], 1)] as $group => $summaryRows)
                                    <tbody class="text-right">
                                        @if ($group !== '')
                                            <tr class="bg-[#FFF9C4] text-left">
                                                <th colspan="6" scope="rowgroup" class="px-3 py-1.5 font-semibold">{{ $group }}</th>
                                            </tr>
                                        @endif
                                        @foreach ($summaryRows as $row)
                                            <tr @class([
                                                'bg-[#FFF59D] font-bold text-gray-900' => $group === '',
                                                'hover:bg-gray-50' => $group !== '',
                                            ])>
                                                <th scope="row" @class(['py-2 pr-1.5 text-left', 'pl-3' => $group === '', 'pl-5 font-medium' => $group !== ''])>
                                                    {{ $group === '' ? 'Total Pengawasan Penandaan' : $row['label'] }}
                                                </th>
                                                <td class="px-1.5 py-2">{{ $number($row['total']) }}</td>
                                                <td @class(['px-1.5 py-2', 'text-emerald-700' => $group !== ''])>{{ $number($row['mk']) }}</td>
                                                <td class="whitespace-nowrap px-1.5 py-2">{{ $percent($row['mk_rate']) }}</td>
                                                <td @class(['px-1.5 py-2', 'text-red-700' => $group !== ''])>{{ $number($row['tmk']) }}</td>
                                                <td class="whitespace-nowrap px-1.5 py-2">{{ $percent($row['tmk_rate']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                @endforeach
                                <tbody class="text-right">
                                    <tr class="bg-[#FFF59D] font-bold text-gray-900">
                                        <th colspan="3" scope="rowgroup" class="px-3 py-2 text-left">Uraian TMK</th>
                                        <th id="jumlah-temuan-{{ $commodity }}" class="px-1.5 py-2">Jumlah Temuan</th>
                                        <th id="persen-temuan-{{ $commodity }}" colspan="2" class="px-1.5 py-2">% Temuan</th>
                                    </tr>
                                    @foreach ($table['details'] as $row)
                                        <tr @class([
                                            'bg-[#FFF9C4] font-semibold text-gray-900' => $row['type'] === 'subtotal',
                                            'bg-gray-50 font-bold text-gray-900' => $row['type'] === 'total',
                                            'hover:bg-gray-50' => in_array($row['type'], ['child', 'option'], true),
                                        ])>
                                            <th id="uraian-{{ $commodity }}-{{ $loop->iteration }}" colspan="3" scope="row" @class([
                                                'py-1.5 pr-2 text-left',
                                                'border-t border-gray-400' => $row['type'] === 'total',
                                                'pl-6 font-normal' => $row['type'] === 'child',
                                                'pl-3' => $row['type'] !== 'child',
                                                'font-medium' => $row['type'] === 'option',
                                            ])>{{ $row['label'] }}</th>
                                            <td headers="uraian-{{ $commodity }}-{{ $loop->iteration }} jumlah-temuan-{{ $commodity }}" @class(['px-1.5 py-1.5 text-red-700', 'border-t border-gray-400' => $row['type'] === 'total'])>{{ $number($row['count']) }}</td>
                                            <td colspan="2" headers="uraian-{{ $commodity }}-{{ $loop->iteration }} persen-temuan-{{ $commodity }}" @class(['whitespace-nowrap px-1.5 py-1.5', 'border-t border-gray-400' => $row['type'] === 'total'])>{{ $percent($row['rate']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            <h3 class="border-t border-gray-200 px-4 pt-4 text-sm font-bold text-gray-900 md:px-6 md:pt-6">Rekap Bulanan</h3>
            <div class="grid items-start gap-4 p-4 md:gap-6 md:p-6 xl:grid-cols-3">
                @foreach ($monthlySections as $section)
                    <section class="min-w-0 overflow-hidden rounded-xl border border-gray-300">
                        <h4 id="rekap-bulanan-{{ $loop->iteration }}" class="border-b border-gray-300 bg-[#FFF59D] px-3 py-2.5 text-xs font-bold text-gray-900">
                            {{ $section['title'] }}
                        </h4>
                        <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="rekap-bulanan-{{ $loop->iteration }}">
                            <table aria-labelledby="rekap-bulanan-{{ $loop->iteration }}" @class([
                                $tableGrid,
                                'w-full text-xs tabular-nums',
                                'min-w-[24rem] [&_th]:px-1 [&_td]:px-1',
                            ])>
                                <colgroup><col></colgroup>
                                @foreach ($tables as $table)
                                    <colgroup span="{{ count($section['columns']) }}"></colgroup>
                                @endforeach
                                <thead class="bg-gray-100 font-semibold text-gray-900">
                                    <tr>
                                        <th scope="col" rowspan="2" class="px-3 py-2 text-left">Bulan</th>
                                        @foreach (array_keys($tables) as $commodity)
                                            <th scope="colgroup" colspan="{{ count($section['columns']) }}"
                                                class="px-2 py-2 text-center">{{ $commodity }}</th>
                                        @endforeach
                                    </tr>
                                    <tr class="h-12 bg-[#FFF9C4]">
                                        @foreach ($tables as $table)
                                            @foreach ($section['columns'] as $label)
                                                <th scope="col" class="px-2 py-2 text-center">{{ $label }}</th>
                                            @endforeach
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="text-gray-800">
                                    @foreach ($monthly as $month => $counts)
                                        <tr class="hover:bg-gray-50">
                                            <th scope="row" class="px-3 py-2 text-left font-medium">{{ $months[$month] }}</th>
                                            @foreach (array_keys($tables) as $commodity)
                                                @foreach (array_keys($section['columns']) as $key)
                                                    <td class="px-2 py-2 text-right">{{ $number($counts[$commodity][$key]) }}</td>
                                                @endforeach
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-[#FFF9C4] font-bold text-gray-900">
                                    <tr>
                                        <th scope="row" class="px-3 py-2 text-left">Total</th>
                                        @foreach (array_keys($tables) as $commodity)
                                            @foreach (array_keys($section['columns']) as $key)
                                                <td class="px-2 py-2 text-right">{{ $number($monthlyTotals[$commodity][$key]) }}</td>
                                            @endforeach
                                        @endforeach
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.app>
