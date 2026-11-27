<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required(),

                        TextInput::make('email')
                            ->label('Alamat Email')
                            ->email()
                            ->required()
                            ->unique(User::class, 'email', ignoreRecord: true),

                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Kosongkan jika tidak ingin mengubah password'),

                        TextInput::make('phone')
                            ->label('No. Handphone / WhatsApp')
                            ->tel()
                            ->placeholder('081234567890'),

                        Select::make('role')
                            ->label('Tipe Akun / Role')
                            ->options([
                                User::ROLE_ADMIN => '👑 Administrator (Akses Penuh)',
                                User::ROLE_OWNER => '👁 Owner (Akses Pantau / Read-Only)',
                                User::ROLE_MITRA => 'Mitra',
                                User::ROLE_RESELLER => 'Reseller',
                                User::ROLE_SUB_AGEN => 'Sub Agen',
                                User::ROLE_AGEN => 'Agen',
                            ])
                            ->default(User::ROLE_MITRA)
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Tipe akun tidak memengaruhi diskon. Owner hanya dapat melihat data dan tidak dapat mengubahnya.'),

                        TextInput::make('address')
                            ->label('Kota / Wilayah')
                            ->placeholder('Contoh: Bandung, Jawa Barat'),

                        Textarea::make('address_detail')
                            ->label('Alamat Lengkap Pengiriman')
                            ->placeholder('Jalan, No. Rumah, RT/RW, Kecamatan, Kodepos')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }
}
