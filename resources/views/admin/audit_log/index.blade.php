<x-layouts.app title="Log Aktivitas Sistem">
    <x-slot:header>
        Log Aktivitas &amp; Audit Trail
    </x-slot:header>
    <x-slot:breadcrumb>
        Administrator / Log Aktivitas
    </x-slot:breadcrumb>

    <div class="space-y-6">
        @if (!empty($tableMissing))
            <x-alert type="warning">
                <strong class="block font-bold mb-0.5">Tabel Audit Log Belum Dimigrasi</strong>
                Tabel <code>audit_logs</code> belum tersedia di database. Jalankan perintah <code>php artisan migrate</code> untuk mengaktifkan pencatatan log aktivitas.
            </x-alert>
        @endif

        <x-card title="Filter Riwayat Aktivitas">
            <form method="GET" action="{{ route('audit-log.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div>
                    <label for="cari" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                        Pencarian
                    </label>
                    <input
                        id="cari"
                        type="text"
                        name="cari"
                        value="{{ $cari ?? '' }}"
                        placeholder="Username, IP, atau deskripsi..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600"
                    >
                </div>

                <div>
                    <label for="module" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                        Modul
                    </label>
                    <select
                        id="module"
                        name="module"
                        class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 bg-white"
                    >
                        <option value="">Semua Modul</option>
                        @foreach ($modules as $mod)
                            <option value="{{ $mod }}" @selected($filterModule === $mod)>{{ strtoupper($mod) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="action" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                        Aksi
                    </label>
                    <select
                        id="action"
                        name="action"
                        class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 bg-white"
                    >
                        <option value="">Semua Aksi</option>
                        @foreach ($actions as $act)
                            <option value="{{ $act }}" @selected($filterAction === $act)>{{ $act }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="primary" size="sm">Filter</x-button>
                    @if ($cari || $filterModule || $filterAction)
                        <a href="{{ route('audit-log.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </x-card>

        <x-card title="Catatan Audit Sistem" subtitle="Rekaman login, pengelolaan pengguna, dan perubahan dataset penting">
            @if ($logs->isEmpty())
                <div class="py-12 text-center text-sm text-gray-500">
                    Belum ada catatan aktivitas yang sesuai dengan filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs">
                        <thead class="bg-gray-50 text-[11px] font-semibold text-gray-600 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-left">Waktu</th>
                                <th class="px-4 py-3 text-left">Pengguna</th>
                                <th class="px-4 py-3 text-center">Modul</th>
                                <th class="px-4 py-3 text-left">Aksi</th>
                                <th class="px-4 py-3 text-left">Deskripsi</th>
                                <th class="px-4 py-3 text-left">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($logs as $log)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="px-4 py-3 whitespace-nowrap text-gray-500 font-mono">
                                        {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-semibold text-gray-800">
                                        {{ $log->username ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 uppercase">
                                            {{ $log->module }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-mono text-blue-700">
                                        {{ $log->action }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $log->description }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-mono text-gray-500">
                                        {{ $log->ip_address ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="mt-4">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
