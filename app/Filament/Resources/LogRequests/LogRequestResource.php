<?php

namespace App\Filament\Resources\LogRequests;

use App\Filament\Resources\LogRequests\Pages\ListLogRequests;
use App\Filament\Resources\LogRequests\Tables\LogRequestsTable;
use App\Models\LogRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LogRequestResource extends Resource
{
    protected static ?string $model = LogRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Log Barang';

    protected static ?string $modelLabel = 'Log Barang';

    protected static ?string $pluralModelLabel = 'Log Barang';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return LogRequestsTable::configure($table);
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
            'index' => ListLogRequests::route('/'),
        ];
    }
}
