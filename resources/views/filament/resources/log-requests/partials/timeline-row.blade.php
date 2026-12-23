<div class="group/row flex items-stretch gap-3 sm:gap-4">
    {{-- Waktu --}}
    <div class="flex w-16 shrink-0 flex-col justify-center py-2.5 text-right leading-tight sm:w-20">
        <div class="text-xs font-semibold text-gray-900 transition-colors duration-150 group-hover/row:text-cyan-700 dark:text-white dark:group-hover/row:text-cyan-400 sm:text-sm">{{ $record->created_at?->format('d M') }}</div>
        <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ $record->created_at?->format('H:i') }}</div>
        <div class="text-[10px] text-gray-400 dark:text-gray-500">{{ $record->created_at?->format('Y') }}</div>
    </div>

    {{-- Node dan garis kontinu selalu sejajar tepat di tengah baris --}}
    <div class="relative flex w-7 shrink-0 items-center justify-center self-stretch">
        @if (! ($isFirst ?? false))
            <div aria-hidden="true" class="absolute top-0 bottom-1/2 left-1/2 w-px -translate-x-1/2 bg-gray-200 transition-colors duration-150 group-hover/row:bg-cyan-400 dark:bg-white/10 dark:group-hover/row:bg-cyan-500/70"></div>
        @endif
        @if (! ($isLast ?? false))
            <div aria-hidden="true" class="absolute top-1/2 bottom-0 left-1/2 w-px -translate-x-1/2 bg-gray-200 transition-colors duration-150 group-hover/row:bg-cyan-400 dark:bg-white/10 dark:group-hover/row:bg-cyan-500/70"></div>
        @endif
        <div class="relative z-10 flex h-7 w-7 items-center justify-center rounded-full ring-4 ring-white transition duration-150 ease-out group-hover/row:scale-110 group-hover/row:ring-cyan-200 group-hover/row:shadow-sm dark:ring-gray-900 dark:group-hover/row:ring-cyan-500/30 {{ $style['node'] }}">
            <x-filament::icon :icon="$meta['icon']" class="h-3.5 w-3.5" />
        </div>
    </div>

    {{-- Kartu --}}
    <div class="flex min-w-0 flex-1 items-center py-2">
        <button
            type="button"
            wire:click="openLogDetail({{ $record->getKey() }})"
            class="w-full min-w-0 cursor-pointer rounded-xl border border-gray-200 bg-white px-4 py-3 text-left transition duration-150 ease-out group-hover/row:-translate-y-0.5 group-hover/row:border-cyan-500 group-hover/row:bg-cyan-50/70 group-hover/row:shadow-sm dark:border-white/10 dark:bg-white/2 dark:group-hover/row:border-cyan-400/70 dark:group-hover/row:bg-cyan-500/10"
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
                <span class="shrink-0 text-[11px] font-medium text-cyan-600 opacity-0 transition duration-150 group-hover/row:opacity-100 dark:text-cyan-400">Detail &rarr;</span>
            </div>
        </button>
    </div>
</div>
