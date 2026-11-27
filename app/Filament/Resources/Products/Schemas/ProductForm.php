<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('ProductTabs')
                    ->tabs([
                        Tab::make('Informasi Produk')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Select::make('category_id')
                                    ->label('Kategori Produk')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                TextInput::make('name')
                                    ->label('Nama Produk')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                TextInput::make('slug')
                                    ->label('Slug URL')
                                    ->required()
                                    ->unique(Product::class, 'slug', ignoreRecord: true),
                                Select::make('type')
                                    ->label('Sistem Penjualan')
                                    ->options([
                                        Product::TYPE_READY_STOCK => 'Ready Stock (Stok Siap Kirim)',
                                        Product::TYPE_PRE_ORDER => 'Pre-Order (PO Produksi)',
                                    ])
                                    ->default(Product::TYPE_READY_STOCK)
                                    ->live()
                                    ->required(),
                                DateTimePicker::make('pre_order_close_at')
                                    ->label('Waktu Tutup Pre-Order (Close PO)')
                                    ->helperText('Batas akhir pesanan pre-order diterima')
                                    ->displayFormat('d M Y, H:i')
                                    ->format('Y-m-d H:i:s')
                                    ->timezone(config('app.timezone'))
                                    ->seconds(false)
                                    ->visible(fn ($get) => $get('type') === Product::TYPE_PRE_ORDER)
                                    ->required(fn ($get) => $get('type') === Product::TYPE_PRE_ORDER),
                                TextInput::make('minimum_dp_percentage')
                                    ->label('Minimal DP Pre-Order')
                                    ->helperText('Persentase DP minimum dari harga produk yang harus dibayar pelanggan')
                                    ->numeric()
                                    ->suffix('%')
                                    ->minValue(1)
                                    ->maxValue(100)
                                    ->visible(fn ($get) => $get('type') === Product::TYPE_PRE_ORDER)
                                    ->required(fn ($get) => $get('type') === Product::TYPE_PRE_ORDER),
                                TextInput::make('base_price')
                                    ->label('Harga Dasar Normal (Mitra)')
                                    ->helperText('Harga retail sebelum diskon jumlah pesanan')
                                    ->required()
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(0),
                                TextInput::make('weight_grams')
                                    ->label('Berat per Pcs')
                                    ->helperText('Dipakai menghitung estimasi ongkir saat checkout')
                                    ->default(300)
                                    ->required()
                                    ->numeric()
                                    ->suffix('gram')
                                    ->minValue(1),
                                Toggle::make('is_active')
                                    ->label('Tampilkan di Website')
                                    ->default(true),
                            ])->columns(2),

                        Tab::make('Deskripsi')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                RichEditor::make('description')
                                    ->label('Deskripsi Lengkap Produk')
                                    ->placeholder('Tuliskan detail bahan, ukuran, keunggulan, dan saran pemakaian...')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Galeri Gambar (Maks 10)')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Repeater::make('images')
                                    ->label('Foto Produk')
                                    ->relationship('images')
                                    ->schema([
                                        FileUpload::make('image_path')
                                            ->label('File Foto')
                                            ->image()
                                            ->disk('public')
                                            ->directory('products')
                                            ->dehydrated(fn ($state) => filled($state))
                                            ->columnSpan(2),
                                        Toggle::make('is_primary')
                                            ->label('Jadikan Foto Utama')
                                            ->default(false)
                                            ->columnSpan(1),
                                        TextInput::make('sort_order')
                                            ->label('Urutan')
                                            ->numeric()
                                            ->default(0)
                                            ->columnSpan(1),
                                    ])
                                    ->columns(4)
                                    ->maxItems(10)
                                    ->addActionLabel('Tambah Foto Produk')
                                    ->reorderable('sort_order')
                                    ->collapsible()
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Variasi & Stok')
                            ->icon('heroicon-o-adjustments-horizontal')
                            ->schema([
                                Repeater::make('variants')
                                    ->label('Daftar Variasi Warna & Ukuran')
                                    ->relationship('variants')
                                    ->schema([
                                        TextInput::make('color')
                                            ->label('Warna')
                                            ->placeholder('misal: Olive, Nude, Hitam')
                                            ->required(),
                                        TextInput::make('size')
                                            ->label('Ukuran')
                                            ->placeholder('misal: S, M, L, XL, Jumbo')
                                            ->required(),
                                        TextInput::make('price')
                                            ->label('Harga Khusus Ukuran Ini')
                                            ->helperText('Kosongkan jika mengikuti harga dasar produk')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->nullable(),
                                        TextInput::make('stock')
                                            ->label('Stok')
                                            ->numeric()
                                            ->default(10)
                                            ->required(),
                                        Toggle::make('is_active')
                                            ->label('Aktif')
                                            ->default(true),
                                    ])
                                    ->columns(5)
                                    ->addActionLabel('Tambah Variasi Baru')
                                    ->collapsible()
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
