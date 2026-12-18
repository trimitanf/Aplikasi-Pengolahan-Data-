<x-layouts.app title="Kamus Kategori Penandaan">
    <x-slot:header>Kamus Kategori Penandaan</x-slot:header>
    <x-slot:breadcrumb>Pengawasan Penandaan / Admin / Kamus Kategori</x-slot:breadcrumb>
    <x-card title="Kamus Kategori">
        <p class="text-sm text-gray-600">Istilah yang sama memperbarui pemetaan kategori TMK untuk dashboard dan rekap seluruh periode. Data mentah tetap tersimpan.</p>
        @if ($errors->any())
            <p role="alert" class="text-red-700">{{ $errors->first() }}</p>
        @endif
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        <form method="POST" action="{{ route('penandaan.admin.kamus-kategori.store') }}" class="my-5 flex flex-wrap items-end gap-3 text-sm [&_input]:block [&_select]:block [&_input]:rounded-lg">
            @csrf
            <label>Istilah SIPT <input required name="alias" maxlength="150" value="{{ old('alias') }}"></label>
            <label>Kategori <select name="kategori"><option>Mayor</option><option>Minor</option><option>TIE</option></select></label>
            <button class="rounded-lg bg-teal-700 px-4 py-2 text-white">Simpan</button>
        </form>
        <div class="overflow-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-100"><tr><th class="p-2">Alias</th><th class="p-2">Kategori</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($items as $item)
                    <tr class="border-b"><td class="p-2">{{ $item->alias }}</td><td class="p-2">{{ $item->kategori }}</td>
                        <td><form method="POST" action="{{ route('penandaan.admin.kamus-kategori.destroy', $item->id) }}" onsubmit="return confirm('Hapus entri ini?')">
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
