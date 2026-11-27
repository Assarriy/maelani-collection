<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\RajaOngkirClient;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('OrderTabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Informasi Pesanan')
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                TextInput::make('order_number')
                                    ->label('Nomor Pesanan')
                                    ->disabled()
                                    ->dehydrated(false),
                                Select::make('user_id')
                                    ->label('Akun Pembeli')
                                    ->relationship('user', 'name')
                                    ->disabled(),
                                Select::make('user_role')
                                    ->label('Tipe Akun Pembeli')
                                    ->options([
                                        'mitra' => 'Mitra',
                                        'reseller' => 'Reseller',
                                        'sub_agen' => 'Sub Agen',
                                        'agen' => 'Agen',
                                    ])
                                    ->disabled(),
                                Select::make('type')
                                    ->label('Tipe Pesanan')
                                    ->options([
                                        Order::TYPE_READY_STOCK => 'Ready Stock',
                                        Order::TYPE_PRE_ORDER => 'Pre-Order',
                                    ])
                                    ->disabled(),
                                Select::make('status')
                                    ->label('Status Pesanan / Barang')
                                    ->options(Order::statusOptions())
                                    ->helperText('Atur tahap pembayaran dan proses barang. Status Lunas akan mengosongkan sisa tagihan.')
                                    ->required()
                                    ->columnSpanFull(),
                                TextInput::make('customer_name')
                                    ->label('Nama Penerima')
                                    ->required(),
                                TextInput::make('customer_phone')
                                    ->label('No. WhatsApp Penerima')
                                    ->tel()
                                    ->required(),
                                Textarea::make('customer_address')
                                    ->label('Alamat Pengiriman')
                                    ->columnSpanFull(),
                                Textarea::make('notes')
                                    ->label('Catatan dari Pembeli')
                                    ->disabled()
                                    ->columnSpanFull(),
                                Textarea::make('admin_notes')
                                    ->label('Catatan Internal Admin')
                                    ->placeholder('Tambahkan catatan admin, misal: resi, bukti bayar, dll')
                                    ->columnSpanFull(),
                            ])->columns(2),

                        Tab::make('Pembayaran & Tagihan')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                TextInput::make('subtotal')
                                    ->label('Subtotal Produk')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                                TextInput::make('discount_percentage')
                                    ->label('Diskon Jumlah Pcs (%)')
                                    ->numeric()
                                    ->suffix('%')
                                    ->disabled(),
                                TextInput::make('discount_amount')
                                    ->label('Potongan Diskon')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                                TextInput::make('total')
                                    ->label('Total Akhir')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                                TextInput::make('dp_amount')
                                    ->label('Jumlah DP Diterima')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(fn (Get $get): float => max(0, (float) $get('total') - (float) $get('settlement_amount')))
                                    ->live(debounce: 500)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $total = (float) $get('total');
                                        $dpAmount = max(0, (float) $state);
                                        $settlementAmount = max(0, (float) $get('settlement_amount'));

                                        $set('remaining_amount', max(0, $total - $dpAmount - $settlementAmount));
                                    })
                                    ->prefix('Rp')
                                    ->helperText('Nominal DP yang sudah diterima.'),
                                TextInput::make('settlement_amount')
                                    ->label('Jumlah Pelunasan')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(fn (Get $get): float => max(0, (float) $get('total') - (float) $get('dp_amount')))
                                    ->live(debounce: 500)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $total = (float) $get('total');
                                        $dpAmount = max(0, (float) $get('dp_amount'));
                                        $settlementAmount = max(0, (float) $state);

                                        $set('remaining_amount', max(0, $total - $dpAmount - $settlementAmount));
                                    })
                                    ->prefix('Rp')
                                    ->helperText('Nominal pelunasan yang sudah diterima setelah DP.'),
                                TextInput::make('remaining_amount')
                                    ->label('Sisa Tagihan')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(fn (Get $get): float => max(0, (float) $get('total') - (float) $get('dp_amount') - (float) $get('settlement_amount')))
                                    ->readOnly()
                                    ->prefix('Rp'),
                                Textarea::make('billing_notes')
                                    ->label('Catatan Tagihan')
                                    ->maxLength(2000)
                                    ->helperText('Catatan ini dapat dilihat oleh pembeli pada rincian tagihan.')
                                    ->columnSpanFull(),
                            ])->columns(3),

                        Tab::make('Pengiriman & Resi')
                            ->icon('heroicon-o-truck')
                            ->schema([
                                Select::make('courier')
                                    ->label('Ekspedisi')
                                    ->options(RajaOngkirClient::ALL_COURIERS)
                                    ->placeholder('Belum dipilih'),
                                TextInput::make('courier_service')
                                    ->label('Layanan Ekspedisi')
                                    ->placeholder('misal: REG, YES, EZ')
                                    ->helperText('Dipilih pembeli saat checkout; bisa dikoreksi admin'),
                                TextInput::make('shipping_cost')
                                    ->label('Estimasi Ongkir Total')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->helperText('Jumlah estimasi ongkir seluruh tujuan pengiriman'),
                                Toggle::make('is_dropship')
                                    ->label('Kirim sebagai Dropshipper')
                                    ->disabled(),
                                TextInput::make('dropshipper_name')
                                    ->label('Nama Dropshipper')
                                    ->disabled()
                                    ->placeholder('Tidak menggunakan dropship'),
                                TextInput::make('dropshipper_phone')
                                    ->label('No. HP Dropshipper')
                                    ->disabled()
                                    ->placeholder('-'),
                                TextInput::make('dropship_fee')
                                    ->label('Biaya Layanan Dropship')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->helperText('Biaya tambahan yang dibayarkan pembeli untuk pengiriman atas nama dropshipper'),
                                Repeater::make('shipments')
                                    ->label('Tujuan Pengiriman')
                                    ->relationship('shipments')
                                    ->itemLabel(fn (array $state): ?string => trim((Str::limit($state['recipient_name'] ?? 'Tujuan', 30)).' — '.Str::limit($state['full_address'] ?? '', 40), ' —'))
                                    ->schema([
                                        TextInput::make('items_summary')
                                            ->label('Jumlah Kirim')
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->columnSpan(1),
                                        TextInput::make('status')
                                            ->label('Status Pengiriman')
                                            ->formatStateUsing(fn (?string $state) => match ($state) {
                                                Shipment::STATUS_SHIPPED => 'Sudah Dikirim',
                                                Shipment::STATUS_DELIVERED => 'Sudah Diterima',
                                                Shipment::STATUS_CANCELLED => 'Dibatalkan',
                                                default => 'Belum Dikirim',
                                            })
                                            ->disabled()
                                            ->dehydrated(false)
                                            ->columnSpan(1),
                                        TextInput::make('recipient_name')
                                            ->label('Nama Penerima')
                                            ->required()
                                            ->columnSpan(1),
                                        TextInput::make('phone')
                                            ->label('No. WhatsApp Penerima')
                                            ->tel()
                                            ->columnSpan(1),
                                        Textarea::make('full_address')
                                            ->label('Alamat Pengiriman')
                                            ->required()
                                            ->rows(2)
                                            ->columnSpanFull(),
                                        TextInput::make('shipping_cost')
                                            ->label('Ongkir Tujuan Ini')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->helperText('Estimasi ongkir untuk tujuan ini')
                                            ->columnSpan(1),
                                        TextInput::make('tracking_number')
                                            ->label('Nomor Resi')
                                            ->placeholder('misal: JNE0123456789')
                                            ->helperText('Kosongkan hanya bila bukti resi tetap diunggah')
                                            ->columnSpan(1),
                                        FileUpload::make('tracking_proof')
                                            ->label('Gambar Bukti Resi')
                                            ->image()
                                            ->disk('public')
                                            ->directory('shipments')
                                            ->maxSize(3072)
                                            ->openable()
                                            ->downloadable()
                                            ->columnSpan(1),
                                    ])
                                    ->columns(2)
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->collapsible()
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Daftar Item')
                            ->icon('heroicon-o-shopping-cart')
                            ->schema([
                                Repeater::make('items')
                                    ->label('Produk')
                                    ->relationship('items')
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => trim(($state['product_name'] ?? 'Item').' × '.($state['quantity'] ?? '0'), ' ×'))
                                    ->schema([
                                        TextInput::make('product_name')
                                            ->label('Nama Produk')
                                            ->disabled()
                                            ->columnSpan(2),
                                        TextInput::make('variant_info')
                                            ->label('Variasi (Warna - Ukuran)')
                                            ->disabled()
                                            ->columnSpan(2),
                                        TextInput::make('unit_price')
                                            ->label('Harga Satuan')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->disabled(),
                                        TextInput::make('quantity')
                                            ->label('Jumlah')
                                            ->numeric()
                                            ->disabled(),
                                        TextInput::make('subtotal')
                                            ->label('Subtotal')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->disabled(),
                                        Textarea::make('notes')
                                            ->label('Catatan Item')
                                            ->disabled()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(4)
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
