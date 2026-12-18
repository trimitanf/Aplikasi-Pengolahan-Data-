@php
    $field = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600';
    $filterField = 'rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-900 focus:border-blue-600 focus:outline-none';
@endphp

<x-layouts.app title="Dataset Pengawasan Penandaan SIPT">
    <x-slot:header>Dataset Pengawasan Penandaan SIPT</x-slot:header>
    <x-slot:breadcrumb>Dataset</x-slot:breadcrumb>

    <div class="space-y-6">
        @if ($assignments->isNotEmpty())
            <x-card title="Tugas saya dari dataset pengguna lain">
                @foreach ($assignments as $assignment)
                    <a class="block py-1 text-sm text-blue-700 underline" href="{{ route('penandaan.dataset.show', ['dataset' => $assignment, 'tab' => 'saya']) }}">{{ $assignment->nama_file_asli }}</a>
                @endforeach
            </x-card>
        @endif
        <div class="grid gap-4 sm:grid-cols-3">
            @include('penandaan::dataset.summary-card', ['label' => 'Total Dataset SIPT', 'value' => number_format($stats['files'], 0, ',', '.').' Berkas', 'tone' => 'blue', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z'])
            @include('penandaan::dataset.summary-card', ['label' => 'Total Baris Data Mentah', 'value' => number_format($stats['rows'], 0, ',', '.').' Baris', 'tone' => 'emerald', 'icon' => 'M4 7v10a3 3 0 003 3h10a3 3 0 003-3V7a3 3 0 00-3-3H7a3 3 0 00-3 3zm0 3h16M9 4v16'])
            @include('penandaan::dataset.summary-card', ['label' => 'Dataset Siap / Valid', 'value' => number_format($stats['valid'], 0, ',', '.').' Berkas', 'tone' => 'indigo', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'])
        </div>

        <div class="grid min-w-0 items-start gap-6 lg:grid-cols-[minmax(15rem,1fr)_minmax(0,2fr)]">
            <x-card title="Unggah Dataset SIPT" subtitle="Unggah file ekspor bulanan SIPT" class="min-w-0">
                <form method="POST" action="{{ route('penandaan.dataset.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="komoditi" class="mb-1.5 block text-xs font-semibold uppercase text-gray-700">Komoditi</label>
                        <select id="komoditi" name="komoditi" class="{{ $field }}">
                            @foreach ($commodities as $code => $label)
                                <option value="{{ $code }}" @selected(old('komoditi', 'SEMUA') === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('komoditi') <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="periode" class="mb-1.5 block text-xs font-semibold uppercase text-gray-700">Tahun</label>
                        <select id="periode" name="periode" required class="{{ $field }}">
                            <option value="all" @selected(old('periode', 'all') === 'all')>Semua Tahun</option>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected((int) old('periode', 'all') === (int) $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-600">Unggah satu bulan anggaran per berkas. Jika memilih Semua Tahun, tahun juga dibaca dari berkas SIPT.</p>
                        @error('periode') <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div x-data="{ name: '' }">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="file" class="text-xs font-semibold uppercase text-gray-700">File Ekspor SIPT</label>
                            <span class="text-[11px] text-gray-500">Maks. 25 MB</span>
                        </div>
                        <div class="relative flex min-h-36 flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-gray-300 bg-slate-50 p-4 text-center focus-within:border-blue-600 hover:border-blue-400">
                            <input id="file" name="file" type="file" accept=".xlsx,.xls,.html,.htm" required
                                class="absolute inset-0 z-10 size-full cursor-pointer opacity-0" x-on:change="name = $event.target.files[0]?.name || ''">
                            <div class="flex size-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 16V4m-4 4 4-4 4 4M5 15v4a1 1 0 001 1h12a1 1 0 001-1v-4"/>
                                </svg>
                            </div>
                            <span class="max-w-full break-words text-xs font-semibold text-blue-700" x-text="name || 'Pilih file dari komputer atau tarik ke sini'">Pilih file dari komputer atau tarik ke sini</span>
                            <span class="text-[11px] text-gray-500">Excel (.xlsx, .xls) atau HTML SIPT</span>
                        </div>
                        @error('file') <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <x-button type="submit" size="sm" class="w-full">Unggah &amp; Proses Validasi</x-button>
                    <p class="rounded-xl border border-blue-100 bg-blue-50 px-3 py-2.5 text-xs leading-relaxed text-blue-900">
                        Unggah berkas ekspor SIPT Penandaan.
                    </p>
                </form>
            </x-card>

            <x-card title="Riwayat Dataset Terdaftar" subtitle="Daftar berkas SIPT dan status pemrosesannya" class="min-w-0">
                <x-slot:headerAction>
                    <form method="GET" action="{{ route('penandaan.dataset.index') }}" class="flex flex-wrap items-center gap-2">
                        <select name="komoditi" aria-label="Filter komoditi" class="{{ $filterField }}">
                            <option value="">Semua Komoditi</option>
                            @foreach ($commodities as $code => $label)
                                <option value="{{ $code }}" @selected(($filters['komoditi'] ?? null) === $code)>{{ $code === 'SEMUA' ? 'Lintas Komoditi' : $label }}</option>
                            @endforeach
                        </select>
                        <select name="tahun" aria-label="Filter tahun" class="{{ $filterField }}">
                            <option value="">Semua Tahun</option>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected((int) ($filters['tahun'] ?? 0) === (int) $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                        <select name="status" aria-label="Filter status" class="{{ $filterField }}">
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                        <x-button type="submit" size="sm" variant="secondary">Filter</x-button>
                        <a href="{{ route('penandaan.dataset.index') }}" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-slate-50">Reset</a>
                    </form>
                </x-slot:headerAction>

                <div class="overflow-x-auto rounded-xl border border-gray-200" tabindex="0" role="region" aria-label="Riwayat dataset penandaan">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-gray-600">
                            <tr>
                                <th scope="col" class="px-3 py-3">Komoditi</th>
                                <th scope="col" class="min-w-28 px-3 py-3">Periode &amp; Pengunggah</th>
                                <th scope="col" class="min-w-40 px-3 py-3">Dokumen File SIPT</th>
                                <th scope="col" class="px-3 py-3">Waktu</th>
                                <th scope="col" class="px-3 py-3 text-right">Baris Data</th>
                                <th scope="col" class="px-3 py-3">Status</th>
                                <th scope="col" class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($datasets as $dataset)
                                @php($detailUrl = route('penandaan.dataset.show', $dataset))
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-3 font-semibold text-gray-800">{{ $dataset->commodityName() }}</td>
                                    <td class="px-3 py-3">
                                        <span class="font-semibold tabular-nums text-gray-800">{{ sprintf('%02d/%d', $dataset->periode_bulan, $dataset->periode_tahun) }}</span>
                                        <span class="mt-0.5 block text-gray-500">{{ $dataset->uploader?->name ?? '—' }}</span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <a href="{{ $detailUrl }}" class="block break-words font-semibold text-blue-700 hover:underline">{{ $dataset->nama_file_asli }}</a>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap tabular-nums text-gray-700">{{ $dataset->uploaded_at?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="px-3 py-3 text-right font-semibold tabular-nums text-gray-800">{{ $dataset->jumlah_baris }}</td>
                                    <td class="px-3 py-3">
                                        <span @class([
                                            'inline-flex rounded-full px-2 py-1 text-[11px] font-semibold whitespace-nowrap',
                                            'bg-red-50 text-red-800' => $dataset->status === 'Gagal',
                                            'bg-blue-50 text-blue-800' => !in_array($dataset->status, ['Gagal', 'Final'], true),
                                            'bg-emerald-50 text-emerald-800' => $dataset->status === 'Final',
                                        ])>{{ $dataset->status }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        @if ($dataset->canBeEditedBy(auth()->user()))
                                            <form method="POST" action="{{ route('penandaan.dataset.destroy', $dataset) }}" class="inline-flex"
                                                onsubmit="return confirm('Hapus dataset ini dari daftar?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Hapus dataset {{ $dataset->nama_file_asli }}" title="Hapus dataset"
                                                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-red-200 text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">
                                                    <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8">
                                        <x-empty-state
                                            :title="array_filter($filters) ? 'Dataset tidak ditemukan' : 'Belum Ada Dataset Terdaftar'"
                                            :description="array_filter($filters) ? 'Tidak ada berkas yang cocok dengan filter yang dipilih.' : 'Berkas SIPT yang berhasil diunggah akan tampil di sini.'" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($datasets->hasPages())
                    <div class="mt-4">{{ $datasets->links() }}</div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
