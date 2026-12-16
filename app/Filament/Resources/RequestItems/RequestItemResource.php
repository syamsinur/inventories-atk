<?php

namespace App\Filament\Resources\RequestItems;

use App\Enums\RequestStatus;
use App\Filament\Resources\RequestItems\Pages\CreateRequestItem;
use App\Filament\Resources\RequestItems\Pages\EditRequestItem;
use App\Filament\Resources\RequestItems\Pages\ListRequestItems;
use App\Filament\Resources\RequestItems\Schemas\RequestItemForm;
use App\Filament\Resources\RequestItems\Schemas\RequestItemInfolist;
use App\Filament\Resources\RequestItems\Tables\RequestItemsTable;
use App\Models\RequestItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RequestItemResource extends Resource
{
    protected static ?string $model = RequestItem::class;

    // navigation label
    protected static ?string $navigationLabel = 'Permintaan Barang';

    // model label
    protected static ?string $modelLabel = 'Permintaan Barang';

    // plural model label
    protected static ?string $pluralModelLabel = 'Permintaan Barang';

    // icon
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    // sort
    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', RequestStatus::Pending)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof RequestItem && $record->isPending();
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof RequestItem && $record->isPending();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return RequestItemForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RequestItemInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RequestItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [

        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRequestItems::route('/'),
            'create' => CreateRequestItem::route('/create'),
            'edit' => EditRequestItem::route('/{record}/edit'),
        ];
    }
}
