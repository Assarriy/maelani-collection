<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\User;
use BackedEnum;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

class MonthlyOrderRecap extends Page
{
    /**
     * Status pesanan yang dihitung dalam rekap (tahap pembayaran sudah dimulai).
     *
     * @var list<string>
     */
    public const COUNTED_STATUSES = [
        Order::STATUS_DP_PAID,
        Order::STATUS_PAID,
        Order::STATUS_PROCESSING,
        Order::STATUS_SHIPPED,
        Order::STATUS_COMPLETED,
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Pesanan & Transaksi';

    protected static ?string $navigationLabel = 'Rekap Bulanan Pelanggan';

    protected static ?string $title = 'Rekapitulasi Pesanan Bulanan per Akun';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.monthly-order-recap';

    /** Bulan terpilih dalam format Y-m */
    public string $month;

    public string $search = '';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function updatedMonth(): void
    {
        if (
            ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)
            || $this->month > now()->format('Y-m')
        ) {
            $this->month = now()->format('Y-m');
        }
    }

    /**
     * Rekap per akun pelanggan untuk bulan terpilih, diurutkan dari
     * pengeluaran terbesar.
     *
     * @return Collection<int, array{user: User, order_count: int, total_pcs: int, total_nominal: float, products: Collection<string, int>}>
     */
    #[Computed]
    public function recaps(): Collection
    {
        return static::recapsForMonth($this->month);
    }

    /**
     * Rekap pelanggan yang cocok dengan pencarian nama.
     *
     * @return Collection<int, array{user: User, order_count: int, total_pcs: int, total_nominal: float, products: Collection<string, int>}>
     */
    #[Computed]
    public function filteredRecaps(): Collection
    {
        $search = trim($this->search);

        if ($search === '') {
            return $this->recaps;
        }

        return $this->recaps
            ->filter(fn (array $recap) => mb_stripos($recap['user']->name, $search) !== false)
            ->values();
    }

    /**
     * Pesanan yang dihitung dalam rekap untuk bulan tertentu (format Y-m),
     * opsional difilter untuk satu akun.
     *
     * @return Collection<int, Order>
     */
    public static function ordersForMonth(string $month, ?int $userId = null): Collection
    {
        $startOfMonth = Carbon::createFromFormat('Y-m-01', $month.'-01')->startOfMonth();

        return Order::query()
            ->whereBetween('created_at', [$startOfMonth, $startOfMonth->copy()->endOfMonth()])
            ->whereIn('status', self::COUNTED_STATUSES)
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->with(['items', 'user'])
            ->get();
    }

    /**
     * Rekap per akun pelanggan untuk bulan tertentu (format Y-m),
     * diurutkan dari pengeluaran terbesar. Dipakai bersama oleh
     * halaman rekap dan export PDF.
     *
     * @return Collection<int, array{user: User, order_count: int, total_pcs: int, total_nominal: float, products: Collection<string, int>}>
     */
    public static function recapsForMonth(string $month, ?int $userId = null): Collection
    {
        return static::ordersForMonth($month, $userId)
            ->groupBy('user_id')
            ->map(fn (Collection $userOrders) => static::summarizeUserOrders($userOrders))
            ->sortByDesc('total_nominal')
            ->values();
    }

    /**
     * Ringkasan pesanan milik satu akun: jumlah pesanan, total pcs,
     * total nominal, dan produk yang dipesan.
     *
     * @param  Collection<int, Order>  $userOrders
     * @return array{user: User, order_count: int, total_pcs: int, total_nominal: float, products: Collection<string, int>}
     */
    public static function summarizeUserOrders(Collection $userOrders): array
    {
        $items = $userOrders->flatMap->items;

        return [
            'user' => $userOrders->first()->user,
            'order_count' => $userOrders->count(),
            'total_pcs' => (int) $items->sum('quantity'),
            'total_nominal' => (float) $userOrders->sum('total'),
            'products' => $items->groupBy('product_name')
                ->map(fn (Collection $productItems) => (int) $productItems->sum('quantity'))
                ->sortDesc(),
        ];
    }

    /**
     * Label bulan berjalan dalam bahasa Indonesia, mis. "Oktober 2026".
     */
    public static function formatMonth(string $month): string
    {
        $date = Carbon::createFromFormat('Y-m-01', $month.'-01');

        return $date ? $date->locale('id')->isoFormat('MMMM YYYY') : $month;
    }
}
