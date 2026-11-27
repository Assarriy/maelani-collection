<?php

namespace App\Filament\Resources\Events\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    protected static ?string $title = 'Produk Event';

    protected static ?string $modelLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Produk Event';

    protected function canAttach(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected function canDetach(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected function canDetachAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('primary_image_url')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl(asset('images/logo.png')),

                TextColumn::make('name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('base_price')
                    ->label('Harga Normal')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),

                TextInputColumn::make('promo_price')
                    ->label('Harga Promo (Rp)')
                    ->rules(['nullable', 'numeric', 'min:0'])
                    ->type('number')
                    ->disabled(fn (): bool => ! (auth()->user()?->isAdmin() ?? false)),

                TextInputColumn::make('discount_percent')
                    ->label('Diskon (%)')
                    ->rules(['nullable', 'integer', 'min:0', 'max:100'])
                    ->type('number')
                    ->disabled(fn (): bool => ! (auth()->user()?->isAdmin() ?? false)),
            ])
            ->headerActions([
                AttachAction::make()
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                    ->label('Tambah Produk')
                    ->preloadRecordSelect()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        TextInput::make('promo_price')
                            ->label('Harga Promo (Rp)')
                            ->helperText('Harga khusus selama event, kosongkan jika memakai diskon persen')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0),
                        TextInput::make('discount_percent')
                            ->label('Diskon (%)')
                            ->helperText('Isi salah satu atau keduanya, harga termurah yang dipakai')
                            ->numeric()
                            ->suffix('%')
                            ->minValue(0)
                            ->maxValue(100),
                    ]),
            ])
            ->recordActions([
                DetachAction::make()
                    ->iconButton()
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                ]),
            ])
            ->emptyStateHeading('Belum ada produk di event ini')
            ->emptyStateDescription('Klik "Tambah Produk" untuk memilih produk yang ikut promo event ini.');
    }
}
