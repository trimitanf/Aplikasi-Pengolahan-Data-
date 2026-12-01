@php
    $user = auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $isTrashActive = request()->routeIs('dataset.trash*');
    $isDatasetActive = request()->routeIs('dataset*') && !request()->routeIs('dataset.standardisasi*') && !$isTrashActive;
    $trashCount = $trashCount ?? 0;
@endphp

<!-- Dashboard -->
<a
    href="{{ route('dashboard') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('dashboard*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('dashboard*'),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
    </svg>
    <span>Dashboard</span>
</a>

<!-- Dataset Iklan (Dropdown untuk Admin, Direct Link untuk Evaluator) -->
@if ($isAdmin)
    <div x-data="{ openDataset: {{ ($isDatasetActive || $isTrashActive) ? 'true' : 'false' }} }" class="space-y-1">
        <button
            type="button"
            @click="openDataset = !openDataset"
            @class([
                'w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 cursor-pointer',
                'bg-white/20 text-white shadow-xs font-semibold' => $isDatasetActive || $isTrashActive,
                'text-blue-100/90 hover:bg-white/10 hover:text-white' => !($isDatasetActive || $isTrashActive),
            ])
        >
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span>Dataset</span>
            </div>
            <svg class="w-4 h-4 transition-transform duration-200" :class="openDataset ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
        <div x-show="openDataset" class="pl-9 pr-2 space-y-1 py-1">
            <a
                href="{{ route('dataset.index') }}"
                @class([
                    'flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors',
                    'bg-white/20 text-white font-semibold' => $isDatasetActive,
                    'text-blue-200 hover:text-white hover:bg-white/10' => !$isDatasetActive,
                ])
            >
                <span>Daftar Dataset</span>
            </a>
            <a
                href="{{ route('dataset.trash') }}"
                @class([
                    'flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-medium transition-colors',
                    'bg-white/20 text-white font-semibold' => $isTrashActive,
                    'text-blue-200 hover:text-white hover:bg-white/10' => !$isTrashActive,
                ])
            >
                <span>Kotak Sampah</span>
                @if ($trashCount > 0)
                    <span class="inline-flex items-center justify-center px-1.5 py-0.5 text-[9px] font-bold rounded-full bg-red-500 text-white">
                        {{ $trashCount }}
                    </span>
                @endif
            </a>
        </div>
    </div>
@else
    <!-- Direct Link untuk Evaluator: Langsung ke Daftar Dataset -->
    <a
        href="{{ route('dataset.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => $isDatasetActive,
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !$isDatasetActive,
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
        </svg>
        <span>Dataset</span>
    </a>
@endif

<!-- Standarisasi Dataset (per-dataset) -->
<a
    href="{{ route('standarisasi.index') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('standarisasi*') || request()->routeIs('dataset.standardisasi*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !(request()->routeIs('standarisasi*') || request()->routeIs('dataset.standardisasi*')),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
    </svg>
    <span>Standarisasi Dataset</span>
</a>

<!-- Data Terstandarisasi (Master Terpadu Semua UPT) -->
<a
    href="{{ route('data-tersimpan.index') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('data-tersimpan*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('data-tersimpan*'),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
    </svg>
    <span>Data Terstandarisasi</span>
</a>

<!-- Rekap Iklan -->
<a
    href="{{ route('rekap.index') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('rekap*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('rekap*'),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
    </svg>
    <span>Rekap</span>
</a>

@if ($isAdmin)
    <!-- Separator Menu Admin -->
    <div class="pt-4 pb-1">
        <span class="px-3.5 text-[10px] font-bold uppercase tracking-wider text-blue-200/70">
            Menu Administrator
        </span>
    </div>

    <!-- Report Evaluator -->
    <a
        href="{{ route('report-evaluator.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('report-evaluator*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('report-evaluator*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
        </svg>
        <span>Report Evaluator</span>
    </a>

    <!-- Master Data -->
    <a
        href="{{ route('kamus-kode.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('kamus-kode*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('kamus-kode*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
        </svg>
        <span>Master Data</span>
    </a>

    <!-- Target IKU -->
    <a
        href="{{ route('target-iku.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('target-iku*') || request()->routeIs('pengaturan*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('target-iku*') && !request()->routeIs('pengaturan*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
        <span>Target IKU</span>
    </a>

    <!-- Kelola Pengguna -->
    <a
        href="{{ route('pengguna.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('pengguna*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('pengguna*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        <span>Kelola Pengguna</span>
    </a>
@endif
