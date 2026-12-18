<x-layouts.app title="Target IKU Penandaan">
    <x-slot:header>Target IKU Penandaan</x-slot:header>
    <x-slot:breadcrumb>Pengawasan Penandaan / Admin / Target IKU</x-slot:breadcrumb>
    <x-card title="Target IKU">
        <p class="text-sm text-gray-600">Gunakan tahun dan indikator yang sama untuk memperbarui target. Capaian belum dihitung otomatis.</p>
        @if ($errors->any())
            <p role="alert" class="text-red-700">{{ $errors->first() }}</p>
        @endif
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        <form method="POST" action="{{ route('penandaan.admin.target-iku.store') }}" class="my-5 flex flex-wrap items-end gap-3 text-sm [&_input]:block [&_select]:block [&_input]:rounded-lg">
            @csrf
            <label>Tahun <input required type="number" min="1900" max="2200" name="tahun" value="{{ old('tahun', now()->year) }}"></label>
            <label>Indikator <input required name="indikator" maxlength="150" value="{{ old('indikator') }}"></label>
            <label>Target <input required name="target" type="number" min="0" step="0.01" value="{{ old('target') }}"></label>
            <label>Satuan <input required name="satuan" maxlength="30" value="{{ old('satuan') }}"></label>
            <button class="rounded-lg bg-teal-700 px-4 py-2 text-white">Simpan</button>
        </form>
        <div class="overflow-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-100"><tr><th class="p-2">Tahun</th><th class="p-2">Indikator</th><th class="p-2">Target</th><th class="p-2">Satuan</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($items as $item)
                    <tr class="border-b"><td class="p-2">{{ $item->tahun }}</td><td class="p-2">{{ $item->indikator }}</td><td class="p-2">{{ $item->target }}</td><td class="p-2">{{ $item->satuan }}</td>
                        <td><form method="POST" action="{{ route('penandaan.admin.target-iku.destroy', $item->id) }}" onsubmit="return confirm('Hapus entri ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-red-700">Hapus</button>
                        </form></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
    </x-card>
</x-layouts.app>
