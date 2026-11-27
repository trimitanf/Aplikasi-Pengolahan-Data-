<x-layouts.app title="Report Evaluator Penandaan">
    <x-slot:header>
        Report Evaluator Penandaan
    </x-slot:header>
    <x-slot:breadcrumb>
        Pengawasan Penandaan / Admin / Report Evaluator
    </x-slot:breadcrumb>

    <div class="space-y-6">
        <x-card title="Rekap Beban Kerja & Evaluasi Penandaan">
            <x-slot:headerAction>
                <button
                    type="button"
                    disabled
                    class="inline-flex items-center gap-2 px-4 py-2 bg-teal-600/60 text-white text-xs font-semibold rounded-lg opacity-75 cursor-not-allowed"
                    title="Ekspor Report Evaluator Penandaan akan diaktifkan setelah skema dataset penandaan tersedia"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Ekspor Report</span>
                </button>
            </x-slot:headerAction>

            <div class="py-12 px-4 text-center">
                <div class="w-16 h-16 mx-auto mb-4 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-gray-900 mb-1">Framework Report Evaluator Penandaan Siap</h3>
                <p class="text-sm text-gray-500 max-w-lg mx-auto leading-relaxed">
                    Halaman ini dikhususkan bagi Admin Pengawasan Penandaan untuk memantau pembagian tugas UPT, progres pembersihan data, dan tanggal evaluasi tim evaluator penandaan secara terpisah dari modul Iklan.
                </p>
                <div class="mt-6 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-teal-50 border border-teal-200 text-teal-700 text-xs font-medium">
                    <span class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></span>
                    <span>Admin Penandaan &bull; Terisolasi dari Modul Iklan</span>
                </div>
            </div>
        </x-card>
    </div>
</x-layouts.app>
