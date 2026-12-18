@php
    $period = $selectedDataset
        ? \Illuminate\Support\Carbon::createFromDate($selectedDataset->periode_tahun, $selectedDataset->periode_bulan, 1)
            ->locale('id')->translatedFormat('F Y')
        : null;
    $datasetLabel = $selectedDataset ? $selectedDataset->commodityName().' ('.$period.')' : null;
    $columnWidths = [
        'no' => 'w-8',
        'upt' => 'w-44',
        'bulan_anggaran' => 'w-36',
        'kode_sampel' => 'w-64',
        'kategori_sampel' => 'w-72',
        'bentuk_sediaan' => 'w-48',
        'nama_sampel' => 'w-56',
        'nie' => 'w-64',
        'pendaftar' => 'w-56',
        'tanggal_pengawasan' => 'w-64',
        'tempat_sampling' => 'w-72',
        'metode_pengambilan_sampel' => 'w-44',
        'catatan_tmk_balai' => 'w-80',
        'catatan_tmk_pusat' => 'w-80',
        'rincian_ketidaksesuaian' => 'w-72',
        'usulan_tindak_lanjut' => 'w-56',
        'tanggal_kirim_upt' => 'w-36',
        'tanggal_operator_ke_spv' => 'w-36',
        'tanggal_penyelesaian_laporan' => 'w-36',
    ];
    $filterClass = 'max-w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-900 focus:border-blue-600 focus:outline-none';
@endphp

<x-layouts.app title="Data Terstandarisasi Penandaan">
    <x-slot:header>
        @if ($datasetLabel)
            Data Terstandarisasi: {{ $datasetLabel }}
        @else
            Standarisasi Data Penandaan
        @endif
    </x-slot:header>
    <x-slot:breadcrumb>
        @if ($datasetLabel)
            <a href="{{ route('penandaan.standarisasi.index') }}" class="hover:underline">Data Terstandarisasi</a> /
            <span>{{ $datasetLabel }}</span>
        @else
            Pengawasan Penandaan / Data Terstandarisasi
        @endif
    </x-slot:breadcrumb>

    <div class="min-w-0 space-y-5" x-data>
        <div class="grid gap-4 sm:grid-cols-2">
            @include('penandaan::dataset.summary-card', [
                'label' => 'Total Baris',
                'value' => number_format($totalRows, 0, ',', '.').' Baris',
                'tone' => 'blue',
                'icon' => 'M4 7v10a3 3 0 003 3h10a3 3 0 003-3V7a3 3 0 00-3-3H7a3 3 0 00-3 3zm0 5h16M8 4v16',
            ])
            @include('penandaan::dataset.summary-card', [
                'label' => 'Terstandar Lengkap',
                'caption' => 'Tiga nilai evaluasi valid. Status selesai juga memerlukan evaluator.',
                'value' => number_format($standardizedRows, 0, ',', '.').' Baris',
                'tone' => 'emerald',
                'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                'valueClass' => 'text-emerald-700',
            ])
        </div>

        <section aria-labelledby="standardisasi-penandaan-heading" class="overflow-hidden rounded-xl border border-gray-200 border-t-2 border-t-emerald-600 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-3.5">
                <div class="flex min-w-0 flex-wrap items-center gap-2.5">
                    <h2 id="standardisasi-penandaan-heading" class="text-sm font-bold text-gray-900">Tabel Data Terstandarisasi</h2>
                    <span class="min-w-0 break-words rounded bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700">
                        {{ $selectedDataset?->nama_file_asli ?? 'Semua dataset' }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ $selectedDataset ? route('penandaan.dataset.show', $selectedDataset) : route('penandaan.dataset.index') }}"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                        &larr; Data Mentah
                    </a>
                    @if ($selectedDataset)
                        <a href="{{ route('penandaan.dataset.export', ['dataset' => $selectedDataset, 'standarisasi' => 1, ...\Illuminate\Support\Arr::only($filters, ['upt', 'evaluator', 'cari'])]) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                            <svg aria-hidden="true" class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Ekspor Excel (.xlsx)
                        </a>
                    @endif
                    <a href="{{ route('penandaan.rekap.index', ['tahun' => $selectedDataset?->periode_tahun]) }}"
                        class="rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-blue-700">
                        Rekap &rarr;
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('penandaan.standarisasi.index') }}"
                class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-gray-50/60 px-5 py-3">
                <div class="flex min-w-0 flex-wrap items-center gap-2 text-xs text-gray-700">
                    <label class="inline-flex items-center gap-1.5">
                        Tampilkan
                        <select name="per_page" aria-label="Jumlah baris per halaman" class="{{ $filterClass }}" x-on:change="$el.form.requestSubmit()">
                            @foreach ($pageSizes as $size)
                                <option value="{{ $size }}" @selected($rows->perPage() === $size)>{{ $size }}</option>
                            @endforeach
                        </select>
                        baris
                    </label>
                    <span aria-hidden="true" class="hidden text-gray-300 sm:inline">|</span>
                    <select name="dataset" aria-label="Filter dataset" class="{{ $filterClass }} w-52" x-on:change="$el.form.requestSubmit()">
                        <option value="">Semua dataset</option>
                        @foreach ($datasets as $dataset)
                            <option value="{{ $dataset->id }}" @selected($selectedDataset?->id === $dataset->id)>
                                {{ $dataset->nama_file_asli }} ({{ sprintf('%02d/%04d', $dataset->periode_bulan, $dataset->periode_tahun) }})
                            </option>
                        @endforeach
                    </select>
                    <select name="upt" aria-label="Filter UPT" class="{{ $filterClass }} w-44" x-on:change="$el.form.requestSubmit()">
                        @include('penandaan::partials.upt-options')
                    </select>
                    @if ($canFilterEvaluator)
                        <select name="evaluator" aria-label="Filter evaluator" class="{{ $filterClass }} w-40" x-on:change="$el.form.requestSubmit()">
                            <option value="">Semua Evaluator</option>
                            @foreach ($evaluators as $evaluator)
                                <option value="{{ $evaluator->id }}" @selected((int) ($filters['evaluator'] ?? 0) === $evaluator->id)>{{ $evaluator->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="flex min-w-0 flex-wrap items-center gap-2">
                    <label for="search-penandaan" class="text-xs font-medium text-gray-600">Pencarian</label>
                    <input id="search-penandaan" name="cari" type="search" value="{{ $filters['cari'] ?? '' }}" maxlength="100"
                        placeholder="Produk, NIE, UPT, kode sampel"
                        class="min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-900 focus:border-blue-600 focus:outline-none sm:w-52">
                    <button type="submit" class="cursor-pointer rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Cari</button>
                    @if (isset($filters['upt']) || isset($filters['evaluator']) || isset($filters['cari']))
                        <a href="{{ route('penandaan.standarisasi.index', ['dataset' => $selectedDataset?->id, 'per_page' => $rows->perPage()]) }}"
                            class="rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-600 hover:bg-gray-100">Reset</a>
                    @endif
                </div>
            </form>
            @if ($errors->any())
                <p role="alert" class="border-b border-gray-200 px-5 py-2 text-xs text-red-700">{{ $errors->first() }}</p>
            @endif

            <div class="max-h-[65vh] overflow-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600"
                tabindex="0" role="region" aria-labelledby="standardisasi-penandaan-heading">
                <table class="min-w-full border-separate border-spacing-0 text-xs">
                    <thead class="sticky top-0 z-20 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-gray-700">
                        <tr>
                            @foreach ($columns as $key => $label)
                                <th scope="col" @class([
                                    'border-b border-r border-gray-200 px-3 py-2.5 text-center leading-snug',
                                    'sticky left-0 z-10 bg-slate-100' => $key === 'no',
                                ])>
                                    <div class="{{ $columnWidths[$key] ?? 'w-28' }}">{{ $label }}</div>
                                </th>
                            @endforeach
                            @foreach ($evaluationColumns as $label)
                                <th scope="col" class="min-w-40 border-b border-r border-gray-200 px-3 py-2.5 text-center leading-snug last:border-r-0">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="text-gray-800">
                        @forelse ($rows as $row)
                            @php($source = $row['source'])
                            <tr class="bg-white even:bg-slate-50/60 hover:bg-blue-50/60">
                                @foreach ($columns as $key => $label)
                                    @php($value = $source->sourceValue($key))
                                    @if ($key === 'no')
                                        <th scope="row" class="sticky left-0 z-10 border-b border-r border-gray-200 bg-slate-50 px-3 py-2.5 text-center align-top font-bold tabular-nums text-gray-800">
                                            {{ $value ?? '-' }}
                                        </th>
                                    @else
                                        <td @class([
                                            'border-b border-r border-gray-100 px-3 py-2.5 align-top leading-relaxed text-gray-700',
                                            'text-center tabular-nums' => str_starts_with($key, 'tanggal_') || in_array($key, ['bulan_anggaran', 'kode_sampel', 'nie'], true),
                                            'font-semibold text-gray-900' => in_array($key, ['upt', 'nama_sampel', 'kesimpulan_upt', 'kesimpulan_pusat'], true),
                                        ])>
                                            <div class="{{ $columnWidths[$key] ?? 'w-28' }} whitespace-pre-wrap break-words">{{ $value ?? '-' }}</div>
                                        </td>
                                    @endif
                                @endforeach
                                @foreach ($row['evaluation'] as $field => $value)
                                    <td @class([
                                        'border-b border-r border-gray-100 px-3 py-2.5 text-center align-top font-bold tabular-nums',
                                        'text-emerald-700' => $field === 'hasil_evaluasi' && $value === 1,
                                        'text-red-700' => $field === 'hasil_evaluasi' && $value === 0,
                                        'text-gray-400' => $value === null,
                                    ])>{{ $value ?? '-' }}</td>
                                @endforeach
                                <td class="border-b border-r border-gray-100 px-3 py-2.5 align-top leading-relaxed text-gray-700">
                                    <div class="w-72 whitespace-pre-line break-words">{{ $source->rincian_tmk ? implode("\n", $source->rincian_tmk) : '-' }}</div>
                                </td>
                                <td class="border-b border-r border-gray-100 px-3 py-2.5 align-top text-[11px] font-semibold text-gray-800">
                                    <div class="w-44 break-words">{{ $source->evaluator?->name ?? '-' }}</div>
                                </td>
                                <td class="whitespace-nowrap border-b border-gray-100 px-3 py-2.5 text-center align-top tabular-nums text-gray-800">{{ $source->evaluationTimeLabel() ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($columns) + count($evaluationColumns) }}" class="px-4 py-12 text-center text-gray-500">
                                    {{ $totalRows ? 'Tidak ada data yang sesuai dengan filter.' : 'Belum ada data sampel.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-gray-200 bg-gray-50/50 px-5 py-3 text-xs text-gray-600">
                @if ($rows->hasPages())
                    {{ $rows->links() }}
                @else
                    <div>
                        Menampilkan <strong>{{ $rows->firstItem() ?? 0 }}</strong> sampai <strong>{{ $rows->lastItem() ?? 0 }}</strong>
                        dari <strong>{{ number_format($rows->total(), 0, ',', '.') }}</strong> baris
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-layouts.app>
