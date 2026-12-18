@php
    $evaluationColumns = \App\Services\Penandaan\PenandaanService::EVALUATION_HEADERS;
    $detailGroups = \App\Models\DataMentahPenandaan::RINCIAN_TMK_GROUPS;
    $detailOptions = \App\Models\DataMentahPenandaan::rincianTmkOptions();
    $period = \Illuminate\Support\Carbon::createFromDate($dataset->periode_tahun, $dataset->periode_bulan, 1)
        ->locale('id')->translatedFormat('F Y');
    $filters = $filters ?? [];
    $tabs = ['' => 'Semua Data', 'saya' => 'Tugas Saya', 'menunggu' => 'Menunggu Evaluasi', 'selesai' => 'Riwayat Selesai'];
    $activeTab = $filters['tab'] ?? '';
    $hideEvaluated = (bool) ($filters['sembunyikan_selesai'] ?? false) && $activeTab !== 'selesai';
    $filterClass = 'rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-800 focus:border-blue-600 focus:outline-none';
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
    $selectClass = 'w-full cursor-pointer rounded border border-gray-300 bg-white px-2 py-1.5 text-xs text-gray-800 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600';
@endphp

<x-layouts.app title="Data Mentah SIPT Penandaan">
    <x-slot:header>Data Mentah SIPT: {{ $dataset->commodityName() }} ({{ $period }})</x-slot:header>
    <x-slot:breadcrumb>
        <a href="{{ route('penandaan.dataset.index') }}" class="hover:underline">Dataset</a> / Data Mentah SIPT
    </x-slot:breadcrumb>

    <div class="min-w-0 space-y-5" x-data="{ pending: 0, hiddenRows: [], mode: 'empty' }"
        x-on:save-start="pending++" x-on:save-end="pending--"
        x-on:row-hidden="hiddenRows.push($event.detail)"
        x-on:beforeunload.window="if (pending) { $event.preventDefault(); $event.returnValue = true }"
        x-on:click.capture.window="if (pending && $event.target.closest('a')) $event.preventDefault()"
        x-on:submit.capture.window="if (pending) $event.preventDefault()">
        <p x-cloak x-show="pending" role="status" class="sticky top-0 z-50 bg-blue-50 p-3 text-sm">Menyimpan evaluasi. Tunggu sebelum berpindah halaman.</p>
        <p x-cloak x-show="hiddenRows.length" role="status" class="text-sm">Baris yang keluar dari filter telah disembunyikan. <a class="underline" href="{{ request()->fullUrl() }}">Perbarui jumlah dan halaman</a></p>
        @if (session('success'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
                {{ session('success') }}
            </p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="list-inside list-disc rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            @include('penandaan::dataset.summary-card', ['label' => 'File Dataset SIPT', 'value' => $dataset->nama_file_asli, 'caption' => $dataset->commodityName().' · '.$period, 'tone' => 'blue', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z'])
            @include('penandaan::dataset.summary-card', ['label' => 'Total Data Mentah', 'value' => number_format($dataset->jumlah_baris, 0, ',', '.').' Baris', 'caption' => count($columns).' Kolom SIPT', 'tone' => 'emerald', 'icon' => 'M4 7v10a3 3 0 003 3h10a3 3 0 003-3V7a3 3 0 00-3-3H7a3 3 0 00-3 3zm0 3h16M9 4v16'])
            @include('penandaan::dataset.summary-card', ['label' => 'Baris Tertampil', 'value' => number_format($rows->total(), 0, ',', '.').' Baris', 'caption' => $rows->total() === $dataset->jumlah_baris ? 'Semua Data' : 'Hasil Filter', 'tone' => 'indigo', 'icon' => 'M3 4h18v3l-7 6v6l-4-2v-4L3 7z'])
        </div>

        <section aria-labelledby="sample-table-heading" class="overflow-hidden rounded-xl border border-gray-200 border-t-2 border-t-emerald-600 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-3.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="sample-table-heading" class="text-sm font-bold text-gray-900">Tabel Data Mentah SIPT</h2>
                    <span class="rounded bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700">{{ number_format($rows->total(), 0, ',', '.') }} Baris</span>
                    @unless ($canEdit)
                        <span class="rounded bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Mode Lihat Saja</span>
                    @endunless
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @unless ($assignedOnly)
                    <a href="{{ route('penandaan.dataset.export', ['dataset' => $dataset, ...$filters]) }}"
                        class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                        Ekspor Excel (.xlsx)
                    </a>
                    <a href="{{ route('penandaan.standarisasi.index', ['dataset' => $dataset->id]) }}"
                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                        Standarisasi Dataset &rarr;
                    </a>
                    @endunless
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-x-3 border-b border-gray-200 px-5">
                <nav aria-label="Status evaluasi" class="flex flex-wrap items-center">
                    @foreach ($tabs as $tab => $label)
                        <a href="{{ route('penandaan.dataset.show', ['dataset' => $dataset, ...\Illuminate\Support\Arr::except($filters, ['tab', 'sembunyikan_selesai']), 'tab' => $tab ?: null]) }}"
                            @if ($activeTab === $tab) aria-current="page" @endif
                            @class([
                                'border-b-2 px-3 py-3 text-xs font-semibold',
                                'border-blue-600 text-blue-700' => $activeTab === $tab,
                                'border-transparent text-gray-600 hover:text-blue-700' => $activeTab !== $tab,
                            ])>{{ $label }}</a>
                    @endforeach
                </nav>
                @if ($activeTab !== 'selesai')
                    <label class="my-1.5 inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-slate-50 px-2.5 py-1.5 text-xs text-gray-700">
                        <input form="sample-filters" type="checkbox" name="sembunyikan_selesai" value="1" @checked($hideEvaluated)
                            x-on:change="$el.form.requestSubmit()" class="accent-blue-600">
                        Sembunyikan baris yang sudah selesai dievaluasi
                    </label>
                @endif
            </div>

            <form id="sample-filters" method="GET" action="{{ route('penandaan.dataset.show', $dataset) }}"
                class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-slate-50/80 px-5 py-3 text-xs">
                @if ($activeTab !== '')
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                @endif
                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex items-center gap-1.5 text-gray-700">
                        Tampilkan
                        <select name="per_page" aria-label="Jumlah baris per halaman" class="{{ $filterClass }}" x-on:change="$el.form.requestSubmit()">
                            @foreach ([25, 50, 100] as $size)
                                <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 50) === $size)>{{ $size }}</option>
                            @endforeach
                        </select>
                        baris
                    </label>

                    <select name="upt" aria-label="Filter UPT" class="{{ $filterClass }} max-w-64" x-on:change="$el.form.requestSubmit()">
                        @include('penandaan::partials.upt-options')
                    </select>

                    <select name="evaluator" aria-label="Filter evaluator" class="{{ $filterClass }} max-w-48" x-on:change="$el.form.requestSubmit()">
                        <option value="">Semua Evaluator</option>
                        @foreach ($evaluators as $evaluator)
                            <option value="{{ $evaluator->id }}" @selected((int) ($filters['evaluator'] ?? 0) === $evaluator->id)>{{ $evaluator->name }}</option>
                        @endforeach
                    </select>

                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="sample-search" class="text-gray-700">Cari</label>
                    <input id="sample-search" type="search" name="cari" value="{{ $filters['cari'] ?? '' }}"
                        placeholder="Sampel, NIE, UPT…" maxlength="100" class="{{ $filterClass }} max-w-52">
                    <x-button type="submit" size="sm">Filter</x-button>
                </div>
            </form>

            @if ($canEdit && ! $assignedOnly && $rows->count() > 1)
                <form id="apply-penandaan-evaluation" method="POST" class="px-5 py-2 text-sm"
                    x-on:submit="if (mode === 'overwrite' && !confirm('Timpa nilai kolom ini pada ' + ($el.querySelectorAll('input[name=&quot;row_ids[]&quot;]:enabled').length - 1) + ' baris lain, termasuk evaluasi selesai?')) $event.preventDefault()"
                    action="{{ route('penandaan.dataset.evaluation.apply', ['dataset' => $dataset, 'page' => $rows->currentPage(), ...$filters]) }}">
                    @csrf
                    @method('PATCH')
                    <label>Terapkan Semua
                        <select name="mode" x-model="mode" class="rounded border-gray-300 text-sm">
                            <option value="empty">Isi hanya yang kosong</option>
                            <option value="overwrite">Timpa semua nilai</option>
                        </select>
                    </label>
                    @foreach ($rows as $sample)
                        <input type="hidden" name="row_ids[]" x-bind:disabled="hiddenRows.includes({{ $sample->id }})" value="{{ $sample->id }}">
                    @endforeach
                </form>
            @endif

            <div class="max-h-[65vh] overflow-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-600"
                tabindex="0" role="region" aria-labelledby="sample-table-heading">
                <table class="min-w-full border-separate border-spacing-0 text-xs">
                    <thead class="sticky top-0 z-20 bg-slate-100 text-[11px] font-bold uppercase tracking-wider text-gray-800 shadow-xs">
                        <tr>
                            @foreach ($columns as $key => $label)
                                <th scope="col" @class([
                                    'border-b border-r border-gray-200 px-3 py-2.5 text-center leading-snug',
                                    'sticky left-0 z-10 bg-slate-200' => $key === 'no',
                                ])>
                                    <div class="{{ $columnWidths[$key] ?? 'w-28' }}">{{ $label }}</div>
                                </th>
                            @endforeach
                            @foreach ($evaluationColumns as $label)
                                <th scope="col" @class([
                                    'min-w-40 border-b border-r border-blue-100 bg-blue-50 px-3 py-2.5 text-center leading-snug text-blue-900',
                                    'border-l border-l-blue-200' => $loop->first,
                                    'border-r-0' => $loop->last,
                                ])>{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php
                                $details = $row->rincian_tmk ?? [];
                                $selectedDetails = array_intersect($details, $detailOptions);
                                $legacyDetails = array_diff($details, $detailOptions);
                                $evaluationTime = $row->evaluationTimeLabel();
                                $usingLoginTime = $canEdit && $evaluationTime === null && $loginTime !== null;
                                $displayedTime = $evaluationTime ?? ($usingLoginTime ? $loginTime : '—');
                            @endphp
                            <tr id="sampel-{{ $row->id }}" class="bg-white even:bg-slate-50/60 hover:bg-blue-50/60 focus-within:bg-blue-50/60"
                                @if ($canEdit)
                                    x-data="penandaanEvaluationRow($el.dataset)" x-show="visible"
                                    data-id="{{ $row->id }}" data-tab="{{ $activeTab }}"
                                    data-hide-complete="{{ $hideEvaluated ? '1' : '0' }}"
                                    data-user="{{ auth()->id() }}" data-filter="{{ $filters['evaluator'] ?? '' }}"
                                    data-evaluation-url="{{ route('penandaan.dataset.evaluation.update', ['dataset' => $dataset, 'row' => $row]) }}"
                                    data-evaluation-time="{{ $displayedTime }}" data-details-count="{{ count($selectedDetails) }}"
                                    data-has-legacy-details="{{ $legacyDetails ? 'true' : 'false' }}"
                                    data-login-time="{{ $usingLoginTime ? 'true' : 'false' }}"
                                @endif>
                                @foreach ($columns as $key => $label)
                                    @php($value = $row->sourceValue($key))
                                    @if ($key === 'no')
                                        <th scope="row" class="sticky left-0 z-10 border-b border-r border-gray-200 bg-slate-50 px-3 py-2.5 text-center align-top font-bold tabular-nums text-gray-800">
                                            {{ $value ?? '—' }}
                                        </th>
                                    @else
                                        <td @class([
                                            'border-b border-r border-gray-100 px-3 py-2.5 align-top leading-relaxed text-gray-700',
                                            'text-center tabular-nums' => str_starts_with($key, 'tanggal_') || in_array($key, ['bulan_anggaran', 'kode_sampel', 'nie'], true),
                                            'font-semibold text-gray-900' => in_array($key, ['upt', 'nama_sampel', 'kesimpulan_upt', 'kesimpulan_pusat'], true),
                                        ])>
                                            <div class="{{ $columnWidths[$key] ?? 'w-28' }} whitespace-pre-wrap break-words"
                                                @if ($value !== null) title="{{ $value }}" @endif>{{ $value ?? '—' }}</div>
                                        </td>
                                    @endif
                                @endforeach

                                @foreach ($options as $field => $choices)
                                    <td @class([
                                        'border-b border-r border-gray-100 px-3 py-2.5 align-top',
                                        'border-l border-l-blue-100' => $loop->first,
                                    ])>
                                        @if ($canEdit)
                                            <div @class(['w-60' => $field === 'hasil_evaluasi', 'w-48' => $field !== 'hasil_evaluasi'])>
                                                <select name="{{ $field }}" data-saved-value="{{ $row->$field }}"
                                                    x-on:focus="trackBulkChoice($el)" x-on:change="saveChoice($el)"
                                                    x-bind:disabled="saving" disabled
                                                    aria-label="{{ $evaluationColumns[$loop->index] }}" class="{{ $selectClass }}">
                                                    <option value="">Pilih</option>
                                                    @foreach ($choices as $value => $label)
                                                        <option value="{{ $value }}" @selected((string) $row->$field === (string) $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                @if (! $assignedOnly && $rows->count() > 1)
                                                    <button type="submit" form="apply-penandaan-evaluation" name="pilihan" value="{{ $row->id }}:{{ $field }}"
                                                        x-cloak x-show="bulkField === @js($field)" x-bind:disabled="saving"
                                                        aria-label="Terapkan {{ $evaluationColumns[$loop->index] }} ke semua baris di halaman ini"
                                                        class="mt-1 w-full cursor-pointer rounded bg-blue-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                                                        Terapkan Semua
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            {{ $choices[$row->$field] ?? '—' }}
                                        @endif
                                    </td>
                                @endforeach

                                <td class="border-b border-r border-gray-100 px-3 py-2.5 align-top">
                                    @if ($canEdit)
                                        <details class="w-64">
                                            <summary class="cursor-pointer rounded border border-gray-300 bg-white px-2 py-1.5 text-gray-800 focus-visible:outline-blue-600">
                                                <span x-text="count ? count + ' dipilih' : 'Pilih rincian TMK'">{{ $selectedDetails ? count($selectedDetails).' dipilih' : 'Pilih rincian TMK' }}</span>
                                            </summary>
                                            <fieldset aria-label="Rincian TMK"
                                                class="mt-1 max-h-48 space-y-1 overflow-y-auto rounded border border-blue-100 bg-white p-2"
                                                x-on:change="saveDetails($el)" x-bind:disabled="saving" disabled>
                                                @foreach ($detailGroups as $group => $groupOptions)
                                                    <div @class(['space-y-1', 'border-t border-gray-200 pt-1' => $group === ''])
                                                        @if ($group !== '') role="group" aria-label="{{ $group }}" @endif>
                                                        @if ($group !== '')
                                                            <div aria-hidden="true" class="rounded bg-blue-50 px-2 py-1 font-semibold text-gray-800">{{ $group }}</div>
                                                        @endif
                                                        @foreach ($groupOptions as $detail)
                                                            <label @class([
                                                                'flex cursor-pointer items-start gap-2 rounded py-1 pr-1 hover:bg-blue-50',
                                                                'pl-3' => $group !== '',
                                                                'pl-1' => $group === '',
                                                            ])>
                                                                <input type="checkbox" name="rincian_tmk[]" value="{{ $detail }}"
                                                                    @checked(in_array($detail, $selectedDetails, true)) class="mt-0.5 accent-blue-600">
                                                                <span @class(['min-w-0 break-words', 'font-bold' => $group === ''])>{{ $detail }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </fieldset>
                                            @if (! $assignedOnly && $rows->count() > 1)
                                                <button type="submit" form="apply-penandaan-evaluation" name="pilihan" value="{{ $row->id }}:rincian_tmk"
                                                    x-cloak x-show="count > 0 && !hasLegacyDetails" x-bind:disabled="saving"
                                                    aria-label="Terapkan Rincian TMK ke semua baris di halaman ini"
                                                    class="mt-1 w-full cursor-pointer rounded bg-blue-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                                                    Terapkan Semua
                                                </button>
                                            @endif
                                        </details>
                                    @else
                                        <div class="w-64 whitespace-pre-line break-words">{{ $details ? implode("\n", $details) : '—' }}</div>
                                    @endif
                                </td>

                                <td class="border-b border-r border-gray-100 px-3 py-2.5 align-top">
                                    @if ($canEdit && ! $assignedOnly)
                                        <div class="w-44">
                                            <select name="evaluator_id" data-saved-value="{{ $row->evaluator_id }}"
                                                x-on:focus="trackBulkChoice($el)" x-on:change="saveChoice($el)"
                                                x-bind:disabled="saving" disabled
                                                aria-label="Evaluator" class="{{ $selectClass }}">
                                                <option value="">Pilih evaluator</option>
                                                @if ($row->evaluator && ! $evaluators->contains('id', $row->evaluator_id))
                                                    <option value="{{ $row->evaluator_id }}" disabled selected>{{ $row->evaluator->name }} (tidak tersedia)</option>
                                                @endif
                                                @foreach ($evaluators as $evaluator)
                                                    <option value="{{ $evaluator->id }}" @selected($row->evaluator_id === $evaluator->id)>{{ $evaluator->name }}</option>
                                                @endforeach
                                            </select>
                                            @if (! $assignedOnly && $rows->count() > 1)
                                                <button type="submit" form="apply-penandaan-evaluation" name="pilihan" value="{{ $row->id }}:evaluator_id"
                                                    x-cloak x-show="bulkField === 'evaluator_id'" x-bind:disabled="saving"
                                                    aria-label="Terapkan evaluator ke semua baris di halaman ini"
                                                    class="mt-1 w-full cursor-pointer rounded bg-blue-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                                                    Terapkan Semua
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        {{ $row->evaluator?->name ?? '—' }}
                                    @endif
                                </td>

                                <td class="border-b border-gray-100 px-3 py-2.5 text-center align-top whitespace-nowrap tabular-nums">
                                    @if ($canEdit)
                                        <span class="font-semibold text-gray-800" x-text="time"
                                            x-bind:title="isLoginTime ? 'Waktu login' : 'Waktu pengerjaan'">{{ $displayedTime }}</span>
                                        <p aria-live="polite" class="mt-0.5 w-40 whitespace-normal text-[11px]"
                                            x-cloak x-show="saving || error" x-bind:class="error ? 'text-red-700' : 'text-gray-500'"
                                            x-text="error || 'Menyimpan…'"></p>
                                    @else
                                        <span class="font-semibold text-gray-800">{{ $displayedTime }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($columns) + count($evaluationColumns) }}" class="px-4 py-12 text-center text-gray-500">{{ $dataset->jumlah_baris ? 'Tidak ada baris yang cocok dengan filter.' : 'Belum ada baris sampel.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($rows->total())
                <div class="flex flex-col gap-3 border-t border-gray-200 bg-slate-50 px-4 py-3 text-xs text-gray-600 sm:flex-row sm:items-center sm:justify-between">
                    @if ($rows->hasPages())
                        <div class="w-full">{{ $rows->links() }}</div>
                    @else
                        <p>{{ $rows->total() }} sampel</p>
                    @endif
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
