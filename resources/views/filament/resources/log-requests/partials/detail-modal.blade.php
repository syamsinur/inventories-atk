@props(['log', 'meta'])

<x-filament::modal id="log-request-detail-modal" width="lg">
    <x-slot name="heading">Detail Keterangan Log</x-slot>

    @if ($log)
        @php
            $rows = [
                'Waktu' => $log->created_at?->format('d M Y H:i') ?? '-',
                'Kategori' => $meta['category_label'] ?? '-',
                'Barang' => $meta['item_label'] ?? '-',
                'Oleh' => $log->user?->name ?? '-',
                'Mutasi Stok' => "{$log->stock_before} -> {$log->stock_after} (Jumlah: {$log->qty})",
                'Kode Permintaan' => $log->request_item?->code_request ?? '-',
            ];
        @endphp

        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            @foreach ($rows as $label => $value)
                <div>
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="font-semibold text-gray-900 dark:text-white">{{ $value }}</dd>
                </div>
            @endforeach
            <div class="sm:col-span-2">
                <dt class="text-xs text-gray-500 dark:text-gray-400">Keterangan</dt>
                <dd class="mt-1 rounded-lg border border-gray-200 bg-gray-50 p-3 text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-gray-100">
                    {{ $log->message ?: '-' }}
                </dd>
            </div>
        </dl>
    @endif

    <x-slot name="footer">
        <x-filament::button color="gray" x-on:click="$dispatch('close-modal', { id: 'log-request-detail-modal' })">
            Tutup
        </x-filament::button>
    </x-slot>
</x-filament::modal>
