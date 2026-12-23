<x-filament-panels::page>
    @php
        $records = $this->getTimelineRecords();
        $selectedLog = $this->getSelectedLog();
        $hasFilters = filled($this->search) || filled($this->category) || filled($this->itemId) || filled($this->fromDate) || filled($this->untilDate);

        $tones = [
            'success' => ['node' => 'bg-emerald-600 text-white ring-emerald-500/20', 'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400'],
            'danger'  => ['node' => 'bg-rose-600 text-white ring-rose-500/20',    'badge' => 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-500/10 dark:text-rose-400'],
            'warning' => ['node' => 'bg-amber-500 text-white ring-amber-500/25',   'badge' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400'],
            'gray'    => ['node' => 'bg-gray-500 text-white ring-gray-500/20',     'badge' => 'bg-gray-100 text-gray-700 ring-gray-500/20 dark:bg-white/10 dark:text-gray-300'],
            'primary' => ['node' => 'bg-cyan-600 text-white ring-cyan-500/20',     'badge' => 'bg-cyan-50 text-cyan-700 ring-cyan-600/20 dark:bg-cyan-500/10 dark:text-cyan-400'],
        ];
    @endphp

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900">
        {{-- Toolbar --}}
        <div class="space-y-3 border-b border-gray-200 p-4 dark:border-white/10">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Riwayat Mutasi Barang</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Klik salah satu kartu untuk melihat detail keterangan log.</p>
                </div>
                <div class="flex items-center gap-2">
                    <x-filament::input.wrapper class="w-64 sm:w-72">
                        <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari barang, kode, user, pesan..." />
                    </x-filament::input.wrapper>
                    @if ($hasFilters)
                        <x-filament::button color="gray" size="sm" wire:click="resetLogFilters">Reset</x-filament::button>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="category">
                        <option value="">Semua Kategori</option>
                        @foreach ($this->getCategoryOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="itemId">
                        <option value="">Semua Barang</option>
                        @foreach ($this->getItemOptions() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::input.wrapper prefix="Dari">
                    <x-filament::input type="date" wire:model.live="fromDate" aria-label="Dari Tanggal" />
                </x-filament::input.wrapper>
                <x-filament::input.wrapper prefix="Sampai">
                    <x-filament::input type="date" wire:model.live="untilDate" aria-label="Sampai Tanggal" />
                </x-filament::input.wrapper>
            </div>
        </div>

        {{-- Timeline --}}
        <div class="p-4 sm:p-6">
            @if ($records->isEmpty())
                <div class="rounded-xl border border-dashed border-gray-200 py-10 text-center text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                    Belum ada riwayat log barang.
                </div>
            @else
                <div>
                    @foreach ($records as $record)
                        @php $meta = $this->getTimelineMeta($record); @endphp
                        @include('filament.resources.log-requests.partials.timeline-row', [
                            'record' => $record,
                            'meta' => $meta,
                            'style' => $tones[$meta['tone']] ?? $tones['primary'],
                            'isFirst' => $loop->first,
                            'isLast' => $loop->last,
                        ])
                    @endforeach
                </div>
            @endif
        </div>

        @if ($records->total() > 0)
            <div class="border-t border-gray-200 px-4 py-3 dark:border-white/10">
                <x-filament::pagination
                    :paginator="$records"
                    :page-options="[10, 25, 50]"
                />
            </div>
        @endif
    </div>

    @include('filament.resources.log-requests.partials.detail-modal', [
        'log' => $selectedLog,
        'meta' => $selectedLog ? $this->getTimelineMeta($selectedLog) : [],
    ])
</x-filament-panels::page>
