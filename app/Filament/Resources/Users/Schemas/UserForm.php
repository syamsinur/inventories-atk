<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(100)
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null),
                        TextInput::make('username')
                            ->label('Username')
                            ->required()
                            ->maxLength(50)
                            ->regex('/^[a-zA-Z0-9._-]+$/')
                            ->unique(table: 'users', column: 'username', ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                            ->validationMessages([
                                'regex' => 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau strip (-).',
                                'unique' => 'Username tersebut sudah digunakan oleh akun lain.',
                            ]),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->nullable()
                            ->maxLength(100)
                            ->unique(table: 'users', column: 'email', ignoreRecord: true)
                            // Ubah string kosong menjadi null agar constraint unique nullable di MySQL tidak bentrok.
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                            ->validationMessages([
                                'unique' => 'Email tersebut sudah terdaftar pada akun lain.',
                            ]),
                        Select::make('role')
                            ->label('Peran')
                            ->options(UserRole::class)
                            ->default(UserRole::User)
                            ->required()
                            // Mencegah admin menurunkan perannya sendiri secara tidak sengaja.
                            ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                            ->helperText(fn (?User $record): ?string => $record !== null && $record->id === auth()->id()
                                ? 'Anda tidak dapat mengubah peran akun sendiri.'
                                : null
                            ),
                        TextInput::make('password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            // Saat Edit, abaikan field password jika kosong agar hash lama tetap aman.
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? 'Kosongkan jika tidak ingin mengubah kata sandi.'
                                : null
                            ),
                        TextInput::make('password_confirmation')
                            ->label('Konfirmasi Kata Sandi')
                            ->password()
                            ->revealable()
                            ->same('password')
                            ->requiredWith('password')
                            ->dehydrated(false),
                        Toggle::make('is_active')
                            ->label('Akun Aktif')
                            ->default(true)
                            // Mencegah admin menonaktifkan akunnya sendiri saat sedang login.
                            ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                            ->helperText('Nonaktifkan akun untuk mencabut akses login tanpa menghapus riwayat transaksi.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
