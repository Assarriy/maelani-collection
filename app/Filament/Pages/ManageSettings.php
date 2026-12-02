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
            ]);
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $state = $this->form->getState();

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
