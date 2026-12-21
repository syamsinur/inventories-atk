<?php

namespace App\Filament\Resources\MasterItems\Pages;

use App\Filament\Resources\MasterItems\MasterItemResource;
use App\Models\MasterItem;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMasterItem extends CreateRecord
{
    protected static string $resource = MasterItemResource::class;

    private int $createdUnitsCount = 0;

    protected function beforeCreate(): void
    {
        $name = trim((string) ($this->data['name'] ?? ''));
        $type = trim((string) ($this->data['type'] ?? ''));
        $units = $this->extractUnits($this->data);

        if ($name === '' || $type === '') {
            return;
        }

        if ($units === []) {
            Notification::make()
                ->warning()
                ->title('Satuan tidak valid')
                ->body('Masukkan minimal satu satuan yang tidak kosong.')
                ->send();

            $this->halt();
        }

        // Ambil seluruh satuan pada grup nama + jenis sekaligus dengan lockForUpdate agar bebas race condition.
        $existingUnits = MasterItem::query()
            ->withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->whereRaw('LOWER(TRIM(type)) = ?', [mb_strtolower($type)])
            ->lockForUpdate()
            ->get()
            ->keyBy(fn (MasterItem $item): string => mb_strtolower(trim($item->unit)));

        $activeConflicts = [];
        $trashedConflicts = [];

        foreach ($units as $unit) {
            $key = mb_strtolower($unit);

            if (! $existingUnits->has($key)) {
                continue;
            }

            /** @var MasterItem $existing */
            $existing = $existingUnits->get($key);

            if ($existing->trashed()) {
                $trashedConflicts[] = $unit;
            } else {
                $activeConflicts[] = $unit;
            }
        }

        if ($activeConflicts !== [] || $trashedConflicts !== []) {
            $messages = [];

            if ($activeConflicts !== []) {
                $list = implode(', ', $activeConflicts);
                $messages[] = "Sudah terdaftar: {$list}.";
            }

            if ($trashedConflicts !== []) {
                $list = implode(', ', $trashedConflicts);
                $messages[] = "Ada di Data Terhapus: {$list} (silakan pulihkan melalui filter Data Terhapus).";
            }

            Notification::make()
                ->warning()
                ->title('Beberapa satuan sudah ada')
                ->body("Master barang \"{$name} ({$type})\" — ".implode(' ', $messages))
                ->send();

            $this->halt();
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $name = trim((string) ($data['name'] ?? ''));
        $type = trim((string) ($data['type'] ?? ''));
        $units = $this->extractUnits($data);

        $firstRecord = null;
        $this->createdUnitsCount = 0;

        foreach ($units as $unit) {
            $record = MasterItem::query()->create([
                'name' => $name,
                'type' => $type,
                'unit' => $unit,
            ]);

            $firstRecord ??= $record;
            $this->createdUnitsCount++;
        }

        return $firstRecord;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->createdUnitsCount > 1
            ? "{$this->createdUnitsCount} satuan master barang berhasil dibuat"
            : 'Master barang berhasil dibuat';
    }

    /**
     * Membersihkan input tag satuan (trim, buang kosong, dan cegah duplikat case-insensitive).
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function extractUnits(array $data): array
    {
        $rawUnits = $data['units'] ?? [];

        if (! is_array($rawUnits)) {
            $rawUnits = [$rawUnits];
        }

        $uniqueUnits = [];

        foreach ($rawUnits as $rawUnit) {
            $unit = trim((string) $rawUnit);

            if ($unit === '') {
                continue;
            }

            $key = mb_strtolower($unit);

            if (! array_key_exists($key, $uniqueUnits)) {
                $uniqueUnits[$key] = $unit;
            }
        }

        return array_values($uniqueUnits);
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
