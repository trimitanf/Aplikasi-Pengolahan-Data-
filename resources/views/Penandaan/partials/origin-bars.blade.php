@php
    $segments = [
        'mk' => ['MK', '#0f766e'],
        'tmk' => ['TMK', '#be3656'],
        'other' => ['Status lain / kosong', '#64748b'],
    ];
    $missingOrigin = $byCommodity[$code]['total'] - array_sum(array_column($origins, 'total'));
@endphp
<article class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
    <h3 class="text-center text-sm font-bold text-slate-900">{{ $choices['komoditi'][$code] }}</h3>
    @foreach ($origins as $origin => $counts)
        @continue(isset($filters['asal_produk']) && $filters['asal_produk'] !== $origin)
        <div class="mt-5">
            <h4 class="text-sm font-semibold text-slate-700">{{ $choices['asal_produk'][$origin] }}</h4>
            <div class="mt-2 flex items-center gap-3">
                <div aria-hidden="true" class="h-8 min-w-0 flex-1 overflow-hidden rounded-md bg-slate-100">
                    <div class="flex h-full overflow-hidden rounded-md" style="width: {{ 100 * $counts['total'] / max(1, $originMax) }}%">
                        @foreach ($segments as $key => [$label, $color])
                            @if ($counts[$key])
                                <div class="h-full" style="flex: {{ $counts[$key] }}; background-color: {{ $color }}"
                                    title="{{ $label }} {{ $number($counts[$key]) }} ({{ number_format($counts['percentages'][$key], 2, ',', '.') }}%)"></div>
                            @endif
                        @endforeach
                    </div>
                </div>
                <span class="text-sm font-bold tabular-nums text-slate-900"><span class="sr-only">Total </span>{{ $number($counts['total']) }}</span>
            </div>
            @if ($counts['total'])
                <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs tabular-nums text-slate-700">
                    @foreach ($segments as $key => [$label, $color])
                        @continue($key === 'other' && ! $counts[$key])
                        <li class="flex items-center gap-1">
                            <span aria-hidden="true" class="size-2 rounded-full" style="background-color: {{ $color }}"></span>
                            {{ $label }} <strong>{{ $number($counts[$key]) }}</strong>
                            ({{ number_format($counts['percentages'][$key], 2, ',', '.') }}%)
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-xs text-slate-500">Tidak ada data</p>
            @endif
        </div>
    @endforeach
    @if ($missingOrigin)
        <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-600">{{ $number($missingOrigin) }} baris di luar grafik karena asal produk kosong atau tidak dikenali.</p>
    @endif
</article>
