<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan Toko';

    protected static ?string $navigationLabel = 'Pengaturan & Kontak';

    protected static ?string $title = 'Pengaturan Toko & WhatsApp';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'store_name' => Setting::get('store_name', 'Maelani Collection'),
            'store_tagline' => Setting::get('store_tagline', 'Koleksi pilihan, tampil anggun setiap hari'),
            'whatsapp_number' => Setting::get('whatsapp_number', '081249781394'),
            'bank_info' => Setting::get('bank_info', 'Informasi rekening dapat dikonfirmasi melalui admin Maelani Collection.'),
            'address' => Setting::get('address', 'Jakarta, Indonesia'),
            'quantity_discount_tier_1_min_quantity' => Setting::get('quantity_discount_tier_1_min_quantity', '5'),
            'quantity_discount_tier_1_percentage' => Setting::get('quantity_discount_tier_1_percentage', '10'),
            'quantity_discount_tier_2_min_quantity' => Setting::get('quantity_discount_tier_2_min_quantity', '20'),
            'quantity_discount_tier_2_percentage' => Setting::get('quantity_discount_tier_2_percentage', '15'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Brand & Kontak')
                    ->disabled(fn (): bool => auth()->user()?->isAdmin() !== true)
                    ->schema([
                        TextInput::make('store_name')
                            ->label('Nama Brand / Toko')
                            ->required(),

                        TextInput::make('store_tagline')
                            ->label('Tagline / Slogan Brand'),

                        TextInput::make('whatsapp_number')
                            ->label('Nomor WhatsApp Admin (Checkout Pesanan)')
                            ->helperText('Nomor WhatsApp aktif admin (contoh: 081249781394)')
                            ->required()
                            ->tel(),

                        TextInput::make('address')
                            ->label('Alamat / Kota Toko'),

                        Textarea::make('bank_info')
                            ->label('Informasi Rekening Bank (Transfer & DP)')
                            ->helperText('Tampil di invoice dan instruksi pembayaran pembeli')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])->columns(2),
                Section::make('Diskon Berdasarkan Jumlah Pcs')
                    ->description('Diskon dihitung dari jumlah pcs yang dipilih untuk checkout, bukan dari level akun.')
                    ->disabled(fn (): bool => auth()->user()?->isAdmin() !== true)
                    ->schema([
                        TextInput::make('quantity_discount_tier_1_min_quantity')
                            ->label('Minimal pcs untuk diskon pertama')
                            ->helperText('Contoh: 5 pcs')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),

                        TextInput::make('quantity_discount_tier_1_percentage')
                            ->label('Diskon pertama (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),

                        TextInput::make('quantity_discount_tier_2_min_quantity')
                            ->label('Minimal pcs untuk diskon kedua')
                            ->helperText('Harus lebih besar daripada batas diskon pertama.')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),

                        TextInput::make('quantity_discount_tier_2_percentage')
                            ->label('Diskon kedua (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                    ])->columns(2),
            ]);
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $state = $this->form->getState();

        if ((int) $state['quantity_discount_tier_2_min_quantity'] <= (int) $state['quantity_discount_tier_1_min_quantity']) {
            $this->addError(
                'data.quantity_discount_tier_2_min_quantity',
                'Batas diskon kedua harus lebih besar daripada batas diskon pertama.',
            );

            return;
        }

        foreach ($state as $key => $value) {
            Setting::set($key, $value);
        }

        Notification::make()
            ->title('Pengaturan toko berhasil disimpan')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        if (! (auth()->user()?->isAdmin() ?? false)) {
            return [];
        }

        return [
            Action::make('save')
                ->label('Simpan Perubahan')
                ->action('save')
                ->color('primary')
                ->icon('heroicon-o-check'),
        ];
    }
}
