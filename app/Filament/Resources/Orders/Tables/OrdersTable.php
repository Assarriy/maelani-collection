<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Services\RajaOngkirClient;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('No. Pesanan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable()
                    ->description(fn (Order $record) => $record->type === Order::TYPE_PRE_ORDER ? 'Pre-Order' : 'Ready Stock'),

                TextColumn::make('customer_name')
                    ->label('Pembeli')
                    ->searchable()
                    ->description(fn (Order $record) => $record->customer_phone.' · '.match ($record->user_role) {
                        'reseller' => 'Reseller (-10%)',
                        'sub_agen' => 'Sub Agen (-20%)',
                        'agen' => 'Agen (-30%)',
                        default => 'Mitra',
                    }),

                TextColumn::make('total')
                    ->label('Total Bayar')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->description(fn (Order $record) => collect([
                        $record->courier
                            ? '🚚 '.(RajaOngkirClient::ALL_COURIERS[$record->courier] ?? strtoupper($record->courier)).($record->courier_service ? ' · '.$record->courier_service : '')
                            : null,
                        $record->shipping_cost > 0 ? 'Ongkir Rp '.number_format((float) $record->shipping_cost, 0, ',', '.') : null,
                    ])->filter()->join("\n") ?: null)
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Order $record) => $record->getStatusLabel())
                    ->color(fn (Order $record) => $record->getStatusColor())
                    ->description(fn (Order $record) => collect(array_filter([
                        $record->reconfirmed_at
                            ? '🔄 Konfirmasi ulang: '.$record->reconfirmed_at->format('d M Y, H:i')
                                .($record->reconfirm_note ? ' — '.Str::limit($record->reconfirm_note, 60) : '')
                            : null,
                        $record->shipments->count() > 1 ? '📦 Pengiriman: '.$record->shipments->whereIn('status', ['shipped', 'delivered'])->count().'/'.$record->shipments->count().' terkirim' : null,
                    ]))->join("\n")),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options(Order::statusOptions()),

                SelectFilter::make('type')
                    ->label('Filter Tipe')
                    ->options([
                        Order::TYPE_READY_STOCK => 'Ready Stock',
                        Order::TYPE_PRE_ORDER => 'Pre-Order',
                    ]),

                SelectFilter::make('user_role')
                    ->label('Filter Tipe Akun Pembeli')
                    ->options([
                        'mitra' => 'Mitra',
                        'reseller' => 'Reseller',
                        'sub_agen' => 'Sub Agen',
                        'agen' => 'Agen',
                    ]),
            ])
            ->actions([
                // Aksi per langkah urutan status pesanan
                self::statusTransitionAction(
                    Order::STATUS_CONFIRMED,
                    'heroicon-o-check-badge',
                    'info',
                    'Setujui pesanan ini? Status akan berpindah ke Menunggu Pembayaran / Menunggu DP.',
                ),
                self::statusTransitionAction(
                    Order::STATUS_DP_PAID,
                    'heroicon-o-banknotes',
                    'primary',
                    'Apakah pembeli ini telah mentransfer DP? Status akan berpindah ke Sudah DP.',
                ),
                self::statusTransitionAction(
                    Order::STATUS_PAID,
                    'heroicon-o-check-circle',
                    'success',
                    fn (Order $record) => $record->type === Order::TYPE_PRE_ORDER
                        ? 'Apakah pelunasan pesanan pre-order ini sudah diverifikasi? Status akan berpindah ke Lunas.'
                        : 'Apakah pembayaran pesanan ini sudah diverifikasi? Status akan berpindah ke Lunas.',
                ),
                self::statusTransitionAction(
                    Order::STATUS_PROCESSING,
                    'heroicon-o-cog-6-tooth',
                    'purple',
                    'Mulai proses produksi / pengemasan pesanan ini? Status akan berpindah ke Diproduksi / Diproses.',
                ),
                self::statusTransitionAction(
                    Order::STATUS_SHIPPED,
                    'heroicon-o-truck',
                    'cyan',
                    'Pesanan sudah diserahkan ke kurir? Status akan berpindah ke Sedang Dikirim.',
                ),
                self::statusTransitionAction(
                    Order::STATUS_COMPLETED,
                    'heroicon-o-face-smile',
                    'success',
                    'Pesanan sudah diterima pembeli? Status akan berpindah ke Selesai.',
                ),

                EditAction::make()
                    ->iconButton()
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),

                Action::make('download_invoice')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->url(fn (Order $record) => route('orders.invoice.pdf', $record->id))
                    ->openUrlInNewTab()
                    ->iconButton(),

                ActionGroup::make([
                    Action::make('cancel_order')
                        ->label('Batalkan Pesanan')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (Order $record) => (auth()->user()?->isAdmin() ?? false) && $record->canBeCancelled())
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Pesanan')
                        ->modalDescription('Status pesanan ini akan diubah menjadi Dibatalkan.')
                        ->action(function (Order $record) {
                            abort_unless(auth()->user()?->isAdmin(), 403);

                            $record->update(['status' => Order::STATUS_CANCELLED]);

                            Notification::make()
                                ->title('Status pesanan diubah ke Dibatalkan')
                                ->warning()
                                ->send();
                        }),
                ])->label('Aksi Lainnya')->icon('heroicon-o-ellipsis-vertical'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('confirm_pending_orders')
                        ->label('Setujui Pesanan Terpilih')
                        ->icon('heroicon-o-check-badge')
                        ->color('info')
                        ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                        ->requiresConfirmation()
                        ->modalHeading('Konfirmasi pesanan terpilih?')
                        ->modalDescription('Hanya pesanan berstatus Menunggu Konfirmasi yang akan disetujui. Pesanan dengan status lain tidak akan diubah.')
                        ->modalSubmitActionLabel('Ya, Konfirmasi')
                        ->action(function (Collection $records): void {
                            abort_unless(auth()->user()?->isAdmin(), 403);

                            $confirmedCount = DB::transaction(function () use ($records): int {
                                $confirmedCount = 0;

                                foreach ($records as $record) {
                                    $order = Order::query()
                                        ->lockForUpdate()
                                        ->find($record->getKey());

                                    if (
                                        $order === null
                                        || ! isset($order->availableStatusTransitions()[Order::STATUS_CONFIRMED])
                                    ) {
                                        continue;
                                    }

                                    $order->update(['status' => Order::STATUS_CONFIRMED]);
                                    $confirmedCount++;
                                }

                                return $confirmedCount;
                            });

                            $skippedCount = $records->count() - $confirmedCount;
                            $notification = Notification::make()
                                ->title($confirmedCount > 0 ? 'Konfirmasi pesanan selesai' : 'Tidak ada pesanan yang dikonfirmasi')
                                ->body("{$confirmedCount} pesanan berhasil dikonfirmasi. {$skippedCount} pesanan dilewati karena statusnya bukan Menunggu Konfirmasi.");

                            if ($confirmedCount > 0) {
                                $notification->success();
                            } else {
                                $notification->warning();
                            }

                            $notification->send();
                        }),
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                ]),
            ]);
    }

    /**
     * Tombol aksi untuk memindahkan pesanan ke satu status tujuan dalam
     * urutan status. Hanya tampil jika status tujuan memang tersedia
     * dari status pesanan saat ini (lihat Order::availableStatusTransitions).
     */
    private static function statusTransitionAction(
        string $targetStatus,
        string $icon,
        string $color,
        string|Closure $modalDescription,
    ): Action {
        return Action::make('set_status_'.$targetStatus)
            ->label(fn (Order $record) => $record->availableStatusTransitions()[$targetStatus] ?? 'Perbarui Status')
            ->icon($icon)
            ->color($color)
            ->visible(fn (Order $record) => (auth()->user()?->isAdmin() ?? false) && isset($record->availableStatusTransitions()[$targetStatus]))
            ->requiresConfirmation()
            ->modalHeading('Perbarui Status Pesanan')
            ->modalDescription($modalDescription)
            ->action(function (Order $record) use ($targetStatus) {
                abort_unless(auth()->user()?->isAdmin(), 403);

                $record->update(['status' => $targetStatus]);

                Notification::make()
                    ->title('Status pesanan diubah ke '.$record->getStatusLabel())
                    ->success()
                    ->send();
            });
    }
}
