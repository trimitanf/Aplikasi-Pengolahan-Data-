<x-layouts.app title="Aturan Standarisasi & Insight Penandaan">
    <x-slot:header>
        Aturan Standarisasi, Pembersihan &amp; Insight Penandaan
    </x-slot:header>
    <x-slot:breadcrumb>
        Pengawasan Penandaan / Admin / Aturan Standarisasi &amp; Insight
    </x-slot:breadcrumb>

    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-xl border border-gray-200/80 shadow-xs">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-teal-50 text-teal-700 border border-teal-200">
                    Tahap 1
                </span>
                <h4 class="text-sm font-bold text-gray-900 mt-3">Pembersihan Data (Data Cleaning)</h4>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                    Normalisasi teks mentah, penghapusan duplikasi, dan penyeragaman format sebelum dianalisis lebih lanjut.
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-gray-200/80 shadow-xs">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    Tahap 2
                </span>
                <h4 class="text-sm font-bold text-gray-900 mt-3">Aturan Standarisasi Kategori</h4>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                    Pemetaan frasa atau temuan ke dalam kamus kategori standar penandaan secara terstruktur.
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl border border-gray-200/80 shadow-xs">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                    Tahap 3
                </span>
                <h4 class="text-sm font-bold text-gray-900 mt-3">Penarikan Kesimpulan &amp; Insight</h4>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                    Aturan agregasi, pola temuan pelanggaran penandaan, dan kesimpulan analitik lintas UPT.
                </p>
            </div>
        </div>

        <x-card title="Konfigurasi Pipeline Standarisasi & Insight Penandaan">
            <div class="py-12 px-4 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Framework Aturan Standarisasi &amp; Insight Siap</h3>
                <p class="text-sm text-gray-500 max-w-lg mx-auto leading-relaxed">
                    Modul ini disiapkan khusus untuk aturan pemrosesan teks penandaan yang lebih kompleks dibandingkan konversi numerik pada modul Iklan.
                </p>
                <div class="mt-6 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 text-xs font-medium">
                    <span class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></span>
                    <span>Siap Dikembangkan Sesuai Kebutuhan Analitik Penandaan</span>
                </div>
            </div>
        </x-card>
    </div>
</x-layouts.app>
