<x-layouts.app title="Aturan Standarisasi Penandaan">
    <x-slot:header>Aturan Standarisasi Penandaan</x-slot:header>
    <x-slot:breadcrumb>Pengawasan Penandaan / Admin / Aturan Standarisasi</x-slot:breadcrumb>
    <x-card title="Konversi nilai evaluasi">
        <p class="mb-4 text-sm">Nilai kosong tetap kosong. Aturan ini berlaku untuk tabel dan ekspor terstandarisasi.</p>
        @foreach (\App\Services\Penandaan\PenandaanService::EVALUATION_OPTIONS as $field => $options)
            <h3 class="mt-4 font-bold">{{ ucwords(str_replace('_', ' ', $field)) }}</h3>
            @foreach ($options as $code => $label)
                <p>{{ $label }} ({{ $code }}) &rarr; {{ \App\Services\Penandaan\PenandaanService::BINARY_CODES[$code] }}</p>
            @endforeach
        @endforeach
    </x-card>
</x-layouts.app>
