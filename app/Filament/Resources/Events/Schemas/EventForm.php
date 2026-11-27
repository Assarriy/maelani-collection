<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Models\Event;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Event')
                    ->placeholder('misal: Flash Sale 10.10, Ramadhan Sale')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                TextInput::make('slug')
                    ->label('Slug URL')
                    ->helperText('Alamat halaman event: /event/slug')
                    ->required()
                    ->unique(Event::class, 'slug', ignoreRecord: true),
                DateTimePicker::make('starts_at')
                    ->label('Mulai Event')
                    ->required()
                    ->seconds(false)
                    ->displayFormat('d M Y, H:i')
                    ->format('Y-m-d H:i:s')
                    ->timezone(config('app.timezone')),
                DateTimePicker::make('ends_at')
                    ->label('Berakhir Event')
                    ->helperText('Event tampil di website hanya di antara waktu mulai dan berakhir')
                    ->required()
                    ->seconds(false)
                    ->displayFormat('d M Y, H:i')
                    ->format('Y-m-d H:i:s')
                    ->timezone(config('app.timezone'))
                    ->after('starts_at'),
                FileUpload::make('banner_image')
                    ->label('Banner Event')
                    ->image()
                    ->disk('public')
                    ->directory('events')
                    ->imageCropAspectRatio('16:6')
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Deskripsi Event')
                    ->rows(4)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->helperText('Matikan untuk menyembunyikan event tanpa menghapus jadwalnya')
                    ->default(true),
            ])->columns(2);
    }
}
