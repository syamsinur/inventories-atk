@props(['record', 'meta', 'style'])

<div class="flex items-center gap-3 py-2.5 sm:gap-4">
    {{-- Waktu --}}
    <div class="w-16 shrink-0 text-right leading-tight sm:w-20">
        <div class="text-xs font-semibold text-gray-900 dark:text-white sm:text-sm">{{ $record->created_at?->format('d M') }}</div>
        <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ $record->created_at?->format('H:i') }}</div>
        <div class="text-[10px] text-gray-400 dark:text-gray-500">{{ $record->created_at?->format('Y') }}</div>
    </div>

    {{-- Node di atas garis kontinu --}}
    <div class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full ring-4 ring-white dark:ring-gray-900 {{ $style['node'] }}">
        <x-filament::icon :icon="$meta['icon']" class="h-3.5 w-3.5" />
    </div>

    {{-- Kartu --}}
    <button
        type="button"
        wire:click="openLogDetail({{ $record->getKey() }})"
        class="group min-w-0 flex-1 rounded-xl border border-gray-200 bg-white px-4 py-3 text-left transition hover:border-amber-500/60 hover:bg-amber-50/30 dark:border-white/10 dark:bg-white/[0.02] dark:hover:border-amber-400/50 dark:hover:bg-white/[0.04]"
    >
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $meta['item_label'] }}</span>
                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $style['badge'] }}">
                    {{ $meta['category_label'] }}
                </span>
                @if ($record->request_item?->code_request)
                    <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300">
                        {{ $record->request_item->code_request }}
                    </span>
                @endif
            </div>
            <div class="shrink-0 text-xs text-gray-600 dark:text-gray-300">
                Qty: <strong class="text-gray-900 dark:text-white">{{ number_format($record->qty) }}</strong>
                <span class="text-gray-400">({{ $record->stock_before }} &rarr; {{ $record->stock_after }})</span>
            </div>
        </div>

        <div class="mt-1.5 flex items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
            <div class="min-w-0 truncate">
                <span class="font-medium text-gray-600 dark:text-gray-300">{{ $record->user?->name ?? '-' }}</span>
                @if (filled($record->message))
                    <span class="mx-1">&middot;</span>
                    <span>{{ $record->message }}</span>
                @endif
            </div>
            <span class="shrink-0 text-[11px] text-amber-600 opacity-0 transition group-hover:opacity-100 dark:text-amber-400">Detail</span>
        </div>
    </button>
</div>