<x-layouts.app title="Kamus Kategori Penandaan">
    <x-slot:header>
        Kamus Kategori & Master Data Penandaan
    </x-slot:header>
    <x-slot:breadcrumb>
        Pengawasan Penandaan / Admin / Kamus Kategori
    </x-slot:breadcrumb>

    <div class="space-y-6">
        <x-card title="Daftar Kamus Kategori Standar Penandaan">
            <x-slot:headerAction>
                <button
                    type="button"
                    disabled
                    class="inline-flex items-center gap-2 px-4 py-2 bg-teal-600/60 text-white text-xs font-semibold rounded-lg opacity-75 cursor-not-allowed"
                    title="Penambahan kategori akan diaktifkan setelah skema kamus penandaan ditetapkan"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Kategori</span>
                </button>
            </x-slot:headerAction>

            <div class="py-12 px-4 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Framework Kamus Kategori Penandaan Siap</h3>
                <p class="text-sm text-gray-500 max-w-lg mx-auto leading-relaxed">
                    Ruang kerja ini disiapkan untuk mengelola taksonomi, kategori temuan penandaan, dan master klasifikasi yang menjadi acuan proses pembersihan dan standarisasi data penandaan.
                </p>
                <div class="mt-6 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 text-xs font-medium">
                    <span class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></span>
                    <span>Master Kategori Mandiri Penandaan</span>
                </div>
            </div>
        </x-card>
    </div>
</x-layouts.app>
