<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LogCategory: string implements HasColor, HasLabel
{
    case Masuk = 'masuk';
    case Keluar = 'keluar';
    case Ditolak = 'ditolak';
    case Dihapus = 'dihapus';

    public function getLabel(): string
    {
        return match ($this) {
            self::Masuk => 'Masuk',
            self::Keluar => 'Keluar',
            self::Ditolak => 'Ditolak',
            self::Dihapus => 'Dihapus',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Masuk => 'success',
            self::Keluar => 'danger',
            self::Ditolak => 'warning',
            self::Dihapus => 'gray',
        };
    }
}
