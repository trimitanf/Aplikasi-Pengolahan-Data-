<x-layouts.app title="Target IKU Penandaan">
    <x-slot:header>
        Target IKU Pengawasan Penandaan
    </x-slot:header>
    <x-slot:breadcrumb>
        Pengawasan Penandaan / Admin / Target IKU
    </x-slot:breadcrumb>

    <div class="space-y-6">
        <x-card title="Daftar Target IKU Pengawasan Penandaan">
            <x-slot:headerAction>
                <button
                    type="button"
                    disabled
                    class="inline-flex items-center gap-2 px-4 py-2 bg-teal-600/60 text-white text-xs font-semibold rounded-lg opacity-75 cursor-not-allowed"
                    title="Pengaturan target IKU penandaan akan diaktifkan setelah indikator penandaan ditetapkan"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Target IKU</span>
                </button>
            </x-slot:headerAction>

            <div class="py-12 px-4 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Framework Target IKU Penandaan Siap</h3>
                <p class="text-sm text-gray-500 max-w-lg mx-auto leading-relaxed">
                    Halaman ini disiapkan untuk mengelola target capaian Indikator Kinerja Utama (IKU) tahunan dan triwulanan khusus pengawasan penandaan, terpisah dari target IKU pengawasan iklan.
                </p>
                <div class="mt-6 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 text-xs font-medium">
                    <span class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></span>
                    <span>Indikator Kinerja Khusus Penandaan</span>
                </div>
            </div>
        </x-card>
    </div>
</x-layouts.app>
