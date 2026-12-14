<?php

namespace App\Filament\Resources\RequestItems;

use App\Filament\Resources\RequestItems\Pages\CreateRequestItem;
use App\Filament\Resources\RequestItems\Pages\EditRequestItem;
use App\Filament\Resources\RequestItems\Pages\ListRequestItems;
use App\Filament\Resources\RequestItems\Schemas\RequestItemForm;
use App\Filament\Resources\RequestItems\Tables\RequestItemsTable;
use App\Models\RequestItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RequestItemResource extends Resource
{
    protected static ?string $model = RequestItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return RequestItemForm::configure($schema);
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
