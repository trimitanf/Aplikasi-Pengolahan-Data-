<div class="flex min-w-0 items-center gap-3.5 rounded-xl border border-gray-200/80 bg-white p-4 shadow-xs">
    <div @class([
        'flex size-11 shrink-0 items-center justify-center rounded-xl',
        'bg-blue-50 text-blue-600' => $tone === 'blue',
        'bg-emerald-50 text-emerald-600' => $tone === 'emerald',
        'bg-indigo-50 text-indigo-600' => $tone === 'indigo',
    ])>
        <svg aria-hidden="true" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $icon }}" />
        </svg>
    </div>
    <div class="min-w-0">
        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">{{ $label }}</p>
        <p @class(['break-words font-bold', $valueClass ?? 'text-gray-900', 'text-sm' => $tone === 'blue' && isset($caption), 'text-xl' => $tone !== 'blue' || !isset($caption)])>{{ $value }}</p>
        @if (isset($caption))
            <p class="mt-0.5 text-xs text-gray-600">{{ $caption }}</p>
        @endif
    </div>
</div>
