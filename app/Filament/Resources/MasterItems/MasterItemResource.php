<?php

namespace App\Filament\Resources\MasterItems;

use App\Filament\Resources\MasterItems\Pages\CreateMasterItem;
use App\Filament\Resources\MasterItems\Pages\EditMasterItem;
use App\Filament\Resources\MasterItems\Pages\ListMasterItems;
use App\Filament\Resources\MasterItems\Schemas\MasterItemForm;
use App\Filament\Resources\MasterItems\Tables\MasterItemsTable;
use App\Models\MasterItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MasterItemResource extends Resource
{
    protected static ?string $model = MasterItem::class;

    // navigation label
    protected static ?string $navigationLabel = 'Master Barang';

    // model label
    protected static ?string $modelLabel = 'Master Barang';

    // plural model label
    protected static ?string $pluralModelLabel = 'Master Barang';

    // icon
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    // sort
    protected static ?int $navigationSort = 0;

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof MasterItem && ! $record->trashed() && $record->canBeDeleted();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDelete(Model $record): bool
    {
        return $record instanceof MasterItem && $record->trashed() && $record->canBeForceDeleted();
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return MasterItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MasterItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterItems::route('/'),
            'create' => CreateMasterItem::route('/create'),
            'edit' => EditMasterItem::route('/{record}/edit'),
        ];
    }
}
