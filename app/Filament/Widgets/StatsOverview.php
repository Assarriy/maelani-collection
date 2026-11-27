<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;

class StatsOverview extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.stats-overview';

    public string $periodType = 'month';

    public string $selectedMonth = '';

    public string $selectedQuarter = '1';

    public string $selectedYear = '';

    public function mount(): void
    {
        $this->selectedMonth = now()->format('Y-m');
        $this->selectedQuarter = (string) ceil((int) now()->format('n') / 3);
        $this->selectedYear = now()->format('Y');
    }

    public function updatedPeriodType(): void
    {
        if (! in_array($this->periodType, ['month', 'quarter', 'year'], true)) {
            $this->periodType = 'month';
        }
    }

    public function updatedSelectedMonth(): void
    {
        if (
            ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->selectedMonth)
            || $this->selectedMonth > now()->format('Y-m')
        ) {
            $this->selectedMonth = now()->format('Y-m');
        }
    }

    public function updatedSelectedQuarter(): void
    {
        $currentQuarter = (string) ceil((int) now()->format('n') / 3);

        if (! in_array($this->selectedQuarter, ['1', '2', '3', '4'], true)) {
            $this->selectedQuarter = $currentQuarter;
        }

        if (
            $this->selectedYear === now()->format('Y')
            && (int) $this->selectedQuarter > (int) $currentQuarter
        ) {
            $this->selectedQuarter = $currentQuarter;
        }
    }

    public function updatedSelectedYear(): void
    {
        if (
            ! preg_match('/^\d{4}$/', $this->selectedYear)
            || $this->selectedYear < '2000'
            || $this->selectedYear > now()->format('Y')
        ) {
            $this->selectedYear = now()->format('Y');
        }

        $this->updatedSelectedQuarter();
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    private function getSelectedPeriodRange(): array
    {
        if ($this->periodType === 'quarter') {
            $startMonth = (((int) $this->selectedQuarter - 1) * 3) + 1;
            $start = CarbonImmutable::create((int) $this->selectedYear, $startMonth, 1)->startOfDay();

            return [
                'start' => $start,
                'end' => $start->addMonths(3)->subDay()->endOfDay(),
            ];
        }

        if ($this->periodType === 'year') {
            $start = CarbonImmutable::create((int) $this->selectedYear, 1, 1)->startOfDay();

            return [
                'start' => $start,
                'end' => $start->endOfYear(),
            ];
        }

        $start = CarbonImmutable::createFromFormat('!Y-m', $this->selectedMonth)->startOfMonth();

        return [
            'start' => $start,
            'end' => $start->endOfMonth(),
        ];
    }

    /**
     * @return array{
     *     periodType: string,
     *     selectedMonth: string,
     *     selectedQuarter: string,
     *     selectedYear: string,
     *     maxMonth: string,
     *     maxYear: string,
     *     orderGroups: array<int, array{heading: string, description: string, cards: array<int, array{label: string, value: string, description: string, color: string}>}>,
     *     catalogCards: array<int, array{label: string, value: string, description: string, color: string}>,
     *     userCards: array<int, array{label: string, value: string, description: string, color: string}>
     * }
     */
    protected function getViewData(): array
    {
        $periodRange = $this->getSelectedPeriodRange();
        $periodStart = $periodRange['start'];
        $periodEnd = $periodRange['end'];

        $fullPaymentStatuses = [
            Order::STATUS_PAID,
            Order::STATUS_SHIPPED,
            Order::STATUS_COMPLETED,
        ];
        $needsProcessingStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_DP_PAID,
            Order::STATUS_PAID,
        ];

        $orderStats = Order::query()
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->selectRaw(
                'COUNT(CASE WHEN status IN (?, ?, ?, ?) THEN 1 END) AS needs_processing_count',
                $needsProcessingStatuses,
            )
            ->selectRaw(
                'COUNT(CASE WHEN status IN (?, ?) THEN 1 END) AS processed_count',
                [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED],
            )
            ->selectRaw(
                'COUNT(CASE WHEN status = ? THEN 1 END) AS completed_count',
                [Order::STATUS_COMPLETED],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status IN (?, ?, ?) OR (status = ? AND type = ?) THEN total WHEN status != ? THEN dp_amount ELSE 0 END), 0) AS collected_amount',
                [
                    ...$fullPaymentStatuses,
                    Order::STATUS_PROCESSING,
                    Order::TYPE_READY_STOCK,
                    Order::STATUS_CANCELLED,
                ],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? OR status IN (?, ?, ?) OR (status = ? AND type = ?) THEN 0 WHEN total > dp_amount THEN total - dp_amount ELSE 0 END), 0) AS held_amount',
                [
                    Order::STATUS_CANCELLED,
                    ...$fullPaymentStatuses,
                    Order::STATUS_PROCESSING,
                    Order::TYPE_READY_STOCK,
                ],
            )
            ->first();

        $productCounts = Product::query()
            ->selectRaw(
                'COUNT(CASE WHEN type = ? THEN 1 END) AS ready_stock_count',
                [Product::TYPE_READY_STOCK],
            )
            ->selectRaw(
                'COUNT(CASE WHEN type = ? THEN 1 END) AS pre_order_count',
                [Product::TYPE_PRE_ORDER],
            )
            ->first();

        $soldQuantityStats = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereBetween('orders.created_at', [$periodStart, $periodEnd])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN products.type = ? THEN order_items.quantity END), 0) AS ready_stock_quantity',
                [Product::TYPE_READY_STOCK],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN products.type = ? THEN order_items.quantity END), 0) AS pre_order_quantity',
                [Product::TYPE_PRE_ORDER],
            )
            ->first();

        $userCounts = User::query()
            ->selectRaw('COUNT(CASE WHEN role = ? THEN 1 END) AS mitra_count', [User::ROLE_MITRA])
            ->selectRaw('COUNT(CASE WHEN role = ? THEN 1 END) AS reseller_count', [User::ROLE_RESELLER])
            ->selectRaw('COUNT(CASE WHEN role = ? THEN 1 END) AS sub_agen_count', [User::ROLE_SUB_AGEN])
            ->selectRaw('COUNT(CASE WHEN role = ? THEN 1 END) AS agen_count', [User::ROLE_AGEN])
            ->selectRaw('COUNT(CASE WHEN role = ? THEN 1 END) AS admin_count', [User::ROLE_ADMIN])
            ->first();

        $totalOmset = (float) $orderStats->collected_amount + (float) $orderStats->held_amount;
        $readyStockSoldQuantity = (int) $soldQuantityStats->ready_stock_quantity;
        $preOrderSoldQuantity = (int) $soldQuantityStats->pre_order_quantity;

        return [
            'periodType' => $this->periodType,
            'selectedMonth' => $this->selectedMonth,
            'selectedQuarter' => $this->selectedQuarter,
            'selectedYear' => $this->selectedYear,
            'maxMonth' => now()->format('Y-m'),
            'maxYear' => now()->format('Y'),
            'orderGroups' => [
                [
                    'heading' => 'Ringkasan Pesanan',
                    'description' => 'Jumlah pesanan berdasarkan status pada periode terpilih.',
                    'cards' => [
                        [
                            'label' => 'Pesanan Perlu Diproses',
                            'value' => number_format((int) $orderStats->needs_processing_count, 0, ',', '.').' Pesanan',
                            'description' => 'Menunggu konfirmasi, pembayaran, atau DP',
                            'color' => 'amber',
                        ],
                        [
                            'label' => 'Pesanan Telah Diproses',
                            'value' => number_format((int) $orderStats->processed_count, 0, ',', '.').' Pesanan',
                            'description' => 'Sedang diproses atau dikirim',
                            'color' => 'blue',
                        ],
                        [
                            'label' => 'Pesanan Selesai',
                            'value' => number_format((int) $orderStats->completed_count, 0, ',', '.').' Pesanan',
                            'description' => 'Pesanan sudah selesai diterima',
                            'color' => 'green',
                        ],
                    ],
                ],
                [
                    'heading' => 'Ringkasan Produk Terjual',
                    'description' => 'Jumlah produk yang sudah di-checkout pada periode terpilih, tidak termasuk pesanan dibatalkan.',
                    'cards' => [
                        [
                            'label' => 'Produk Ready Stock Terjual',
                            'value' => number_format($readyStockSoldQuantity, 0, ',', '.').' Pcs',
                            'description' => 'Quantity produk ready stock dari pesanan checkout',
                            'color' => 'purple',
                        ],
                        [
                            'label' => 'Produk Pre-Order Terjual',
                            'value' => number_format($preOrderSoldQuantity, 0, ',', '.').' Pcs',
                            'description' => 'Quantity produk pre-order dari pesanan checkout',
                            'color' => 'indigo',
                        ],
                        [
                            'label' => 'Total Produk Terjual',
                            'value' => number_format($readyStockSoldQuantity + $preOrderSoldQuantity, 0, ',', '.').' Pcs',
                            'description' => 'Total quantity produk ready stock + pre-order',
                            'color' => 'violet',
                        ],
                    ],
                ],
                [
                    'heading' => 'Ringkasan Omset',
                    'description' => 'Nilai pembayaran dan sisa tagihan pesanan pada periode terpilih.',
                    'cards' => [
                        [
                            'label' => 'Omset Sudah Dibayar',
                            'value' => 'Rp '.number_format((float) $orderStats->collected_amount, 0, ',', '.'),
                            'description' => 'Termasuk DP yang sudah diterima',
                            'color' => 'green',
                        ],
                        [
                            'label' => 'Omset Tertahan',
                            'value' => 'Rp '.number_format((float) $orderStats->held_amount, 0, ',', '.'),
                            'description' => 'Sisa tagihan dari pesanan aktif',
                            'color' => 'orange',
                        ],
                        [
                            'label' => 'Total Omset',
                            'value' => 'Rp '.number_format($totalOmset, 0, ',', '.'),
                            'description' => 'Penjumlahan omset sudah dibayar + omset tertahan',
                            'color' => 'violet',
                        ],
                    ],
                ],
            ],
            'catalogCards' => [
                [
                    'label' => 'Produk Ready Stock',
                    'value' => number_format((int) $productCounts->ready_stock_count, 0, ',', '.').' Produk',
                    'description' => 'Total produk dalam katalog',
                    'color' => 'purple',
                ],
                [
                    'label' => 'Produk Pre-Order',
                    'value' => number_format((int) $productCounts->pre_order_count, 0, ',', '.').' Produk',
                    'description' => 'Total produk dalam katalog',
                    'color' => 'indigo',
                ],
            ],
            'userCards' => [
                [
                    'label' => 'Mitra',
                    'value' => number_format((int) $userCounts->mitra_count, 0, ',', '.').' Pengguna',
                    'description' => 'Akun mitra',
                    'color' => 'sky',
                ],
                [
                    'label' => 'Reseller',
                    'value' => number_format((int) $userCounts->reseller_count, 0, ',', '.').' Pengguna',
                    'description' => 'Akun reseller',
                    'color' => 'cyan',
                ],
                [
                    'label' => 'Sub Agen',
                    'value' => number_format((int) $userCounts->sub_agen_count, 0, ',', '.').' Pengguna',
                    'description' => 'Akun sub agen',
                    'color' => 'violet',
                ],
                [
                    'label' => 'Agen',
                    'value' => number_format((int) $userCounts->agen_count, 0, ',', '.').' Pengguna',
                    'description' => 'Akun agen',
                    'color' => 'fuchsia',
                ],
                [
                    'label' => 'Admin',
                    'value' => number_format((int) $userCounts->admin_count, 0, ',', '.').' Akun',
                    'description' => 'Akun administrator',
                    'color' => 'gray',
                ],
            ],
        ];
    }
}
