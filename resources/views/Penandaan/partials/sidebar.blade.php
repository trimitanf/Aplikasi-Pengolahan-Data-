@php
    $user = auth()->user();
    $isAdminPenandaan = $user && $user->isAdminPenandaan();
@endphp

<!-- Dashboard Penandaan -->
<a
    href="{{ route('penandaan.dashboard') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.dashboard*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.dashboard*'),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
    </svg>
    <span>Dashboard</span>
</a>

<!-- Dataset Penandaan -->
<a
    href="{{ route('penandaan.dataset.index') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.dataset*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.dataset*'),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
    </svg>
    <span>Dataset</span>
</a>

<!-- Standarisasi Penandaan -->
<a
    href="{{ route('penandaan.standarisasi.index') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.standarisasi*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.standarisasi*'),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
    </svg>
    <span>Data Terstandarisasi</span>
</a>

<!-- Rekap Penandaan -->
<a
    href="{{ route('penandaan.rekap.index') }}"
    @class([
        'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
        'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.rekap*'),
        'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.rekap*'),
    ])
>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
    </svg>
    <span>Rekap</span>
</a>

@if ($isAdminPenandaan)
    <!-- Separator Menu Admin Penandaan -->
    <div class="pt-4 pb-1">
        <span class="px-3.5 text-[10px] font-bold uppercase tracking-wider text-blue-200/70">
            Menu Admin Penandaan
        </span>
    </div>

    <!-- Report Evaluator Penandaan -->
    <a
        href="{{ route('penandaan.admin.report-evaluator.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.admin.report-evaluator*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.admin.report-evaluator*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
        </svg>
        <span>Report Evaluator</span>
    </a>

    <!-- Kamus Kategori Penandaan -->
    <a
        href="{{ route('penandaan.admin.kamus-kategori.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.admin.kamus-kategori*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.admin.kamus-kategori*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
        </svg>
        <span>Kamus Kategori</span>
    </a>

    <!-- Aturan Standarisasi & Insight Penandaan -->
    <a
        href="{{ route('penandaan.admin.aturan-standarisasi.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.admin.aturan-standarisasi*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.admin.aturan-standarisasi*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
        <span>Aturan Standarisasi</span>
    </a>

    <!-- Target IKU Penandaan -->
    <a
        href="{{ route('penandaan.admin.target-iku.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.admin.target-iku*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.admin.target-iku*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
        <span>Target IKU</span>
    </a>

    <!-- Tim Pengawasan Penandaan -->
    <a
        href="{{ route('penandaan.admin.pengguna.index') }}"
        @class([
            'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
            'bg-white/20 text-white shadow-xs font-semibold' => request()->routeIs('penandaan.admin.pengguna*'),
            'text-blue-100/90 hover:bg-white/10 hover:text-white' => !request()->routeIs('penandaan.admin.pengguna*'),
        ])
    >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        <span>Tim Penandaan</span>
    </a>
@endif
