<?php

namespace App\Filament\Resources\LogRequests\Pages;

use App\Enums\LogCategory;
use App\Filament\Resources\LogRequests\LogRequestResource;
use App\Models\Item;
use App\Models\LogRequest;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

class ListLogRequests extends ListRecords
{
    protected static string $resource = LogRequestResource::class;

    protected string $view = 'filament.resources.log-requests.pages.list-log-requests';

    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $itemId = '';

    #[Url]
    public string $fromDate = '';

    #[Url]
    public string $untilDate = '';

    public ?int $selectedLogId = null;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedItemId(): void
    {
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedUntilDate(): void
    {
        $this->resetPage();
    }

    public function resetLogFilters(): void
    {
        $this->reset(['search', 'category', 'itemId', 'fromDate', 'untilDate']);
        $this->resetPage();
    }

    public function openLogDetail(int $logId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user?->can('viewAny', LogRequest::class) ?? false, 403);

        $this->selectedLogId = $logId;
        $this->dispatch('open-modal', id: 'log-request-detail-modal');
    }

    public function getSelectedLog(): ?LogRequest
    {
        if ($this->selectedLogId === null) {
            return null;
        }

        return LogRequest::query()
            ->with(['item.master_item', 'request_item', 'user'])
            ->find($this->selectedLogId);
    }

    /**
     * @return array<string, string>
     */
    public function getCategoryOptions(): array
    {
        $options = [];

        foreach (LogCategory::cases() as $case) {
            $label = method_exists($case, 'getLabel') ? $case->getLabel() : $case->name;
            $options[$case->value] = $label;
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function getItemOptions(): array
    {
        return Item::query()
            ->withTrashed()
            ->with('master_item')
            ->get()
            ->mapWithKeys(function (Item $item): array {
                $label = $item->master_item !== null
                    ? "{$item->master_item->name} {$item->master_item->type} ({$item->master_item->unit})"
                    : "Item #{$item->id}";

                if ($item->trashed()) {
                    $label .= ' [Terhapus]';
                }

                return [$item->id => $label];
            })
            ->all();
    }

    public function getTimelineRecords(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return LogRequest::query()
            ->with(['item.master_item', 'request_item', 'user'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('item_name', 'like', "%{$search}%")
                        ->orWhere('item_type', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%")
                        ->orWhereHas('item.master_item', function (Builder $master) use ($search): void {
                            $master->where('name', 'like', "%{$search}%")
                                ->orWhere('type', 'like', "%{$search}%");
                        })
                        ->orWhereHas('request_item', fn (Builder $req) => $req->where('code_request', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($this->category !== '', fn (Builder $query) => $query->where('category', $this->category))
            ->when($this->itemId !== '', fn (Builder $query) => $query->where('item_id', $this->itemId))
            ->when($this->fromDate !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->untilDate !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $this->untilDate))
            ->orderByDesc('created_at')
            ->paginate(
                is_numeric($perPage = $this->getTableRecordsPerPage()) && (int) $perPage > 0
                    ? (int) $perPage
                    : 10
            );
    }

    /**
     * @return array{
     *     item_label: string,
     *     category_label: string,
     *     tone: string,
     *     icon: string,
     * }
     */
    public function getTimelineMeta(LogRequest $record): array
    {
        $name = $record->item?->master_item?->name ?? $record->item_name;
        $type = $record->item?->master_item?->type ?? $record->item_type;
        $unit = $record->item?->master_item?->unit ?? $record->item_unit;

        $itemLabel = filled($name)
            ? trim($name.(filled($type) ? " {$type}" : '')).(filled($unit) ? " ({$unit})" : '')
            : 'Barang dihapus';

        $enum = $record->category instanceof BackedEnum
            ? $record->category
            : LogCategory::tryFrom((string) $record->category);

        $value = strtolower((string) ($enum?->value ?? $record->category));
        $label = $enum !== null && method_exists($enum, 'getLabel')
            ? $enum->getLabel()
            : Str::headline($value);

        return match ($value) {
            'masuk', 'in', 'create' => [
                'item_label' => $itemLabel,
                'category_label' => $label,
                'tone' => 'success',
                'icon' => 'heroicon-m-arrow-long-down',
            ],
            'keluar', 'out' => [
                'item_label' => $itemLabel,
                'category_label' => $label,
                'tone' => 'danger',
                'icon' => 'heroicon-m-arrow-long-up',
            ],
            'ditolak', 'rejected' => [
                'item_label' => $itemLabel,
                'category_label' => $label,
                'tone' => 'warning',
                'icon' => 'heroicon-m-x-mark',
            ],
            'dihapus', 'deleted' => [
                'item_label' => $itemLabel,
                'category_label' => $label,
                'tone' => 'gray',
                'icon' => 'heroicon-m-trash',
            ],
            default => [
                'item_label' => $itemLabel,
                'category_label' => $label,
                'tone' => 'primary',
                'icon' => 'heroicon-m-document-text',
            ],
        };
    }
}
