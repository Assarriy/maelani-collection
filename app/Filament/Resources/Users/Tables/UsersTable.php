<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Pengguna')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('role')
                    ->label('Tipe Akun')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        User::ROLE_ADMIN => 'Admin',
                        User::ROLE_OWNER => 'Owner (Read-Only)',
                        User::ROLE_AGEN => 'Agen',
                        User::ROLE_SUB_AGEN => 'Sub Agen',
                        User::ROLE_RESELLER => 'Reseller',
                        default => 'Mitra',
                    })
                    ->color(fn ($state) => match ($state) {
                        User::ROLE_ADMIN => 'danger',
                        User::ROLE_OWNER => 'info',
                        User::ROLE_AGEN => 'success',
                        User::ROLE_SUB_AGEN => 'info',
                        User::ROLE_RESELLER => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('orders_count')
                    ->label('Total Pesanan')
                    ->counts('orders')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('created_at')
                    ->label('Terdaftar Sejak')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Filter Tipe Akun')
                    ->options([
                        User::ROLE_ADMIN => 'Admin',
                        User::ROLE_OWNER => 'Owner',
                        User::ROLE_MITRA => 'Mitra',
                        User::ROLE_RESELLER => 'Reseller',
                        User::ROLE_SUB_AGEN => 'Sub Agen',
                        User::ROLE_AGEN => 'Agen',
                    ]),
            ])
            ->actions([
                EditAction::make()
                    ->iconButton()
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                Action::make('reset_password')
                    ->label('Reset Sandi')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => 'Reset sandi '.$record->name.'?')
                    ->modalDescription('Masukkan sandi baru yang mudah disampaikan kepada pemilik akun. Sandi wajib minimal 8 karakter.')
                    ->modalSubmitActionLabel('Reset Sandi')
                    ->schema([
                        TextInput::make('password')
                            ->label('Sandi Baru')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(8),
                        TextInput::make('password_confirmation')
                            ->label('Konfirmasi Sandi Baru')
                            ->password()
                            ->revealable()
                            ->required()
                            ->same('password'),
                    ])
                    ->action(function (User $record, array $data): void {
                        abort_unless(auth()->user()?->isAdmin(), 403);

                        $record->password = $data['password'];
                        $record->setRememberToken(Str::random(60));
                        $record->save();

                        Notification::make()
                            ->title('Sandi berhasil direset')
                            ->body("Sandi akun {$record->name} berhasil diperbarui. Sampaikan sandi baru secara langsung kepada pemilik akun.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                ]),
            ]);
    }
}
