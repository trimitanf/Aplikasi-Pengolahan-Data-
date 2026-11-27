<x-layouts.app title="Tim Pengawasan Penandaan">
    <x-slot:header>
        Tim Pengawasan Penandaan
    </x-slot:header>
    <x-slot:breadcrumb>
        Pengawasan Penandaan / Admin / Tim Penandaan
    </x-slot:breadcrumb>

    <div class="space-y-6">
        <x-card title="Daftar Admin &amp; Evaluator Penandaan" subtitle="Akun dengan hak akses modul pengawasan penandaan">
            @if ($users->isEmpty())
                <div class="py-10 text-center text-sm text-gray-500">
                    Belum ada pengguna dengan role Admin Penandaan atau Evaluator Penandaan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-left">Nama</th>
                                <th class="px-4 py-3 text-left">Username</th>
                                <th class="px-4 py-3 text-center">Role</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($users as $u)
                                <tr class="hover:bg-gray-50/60">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $u->name }}</td>
                                    <td class="px-4 py-3 text-gray-600 font-mono text-xs">{{ $u->username }}</td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($u->role === 'admin_penandaan')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-teal-100 text-teal-800">
                                                Admin Penandaan
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-cyan-100 text-cyan-800">
                                                Evaluator Penandaan
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($u->is_active)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
