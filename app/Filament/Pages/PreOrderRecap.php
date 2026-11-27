<?php

namespace App\Filament\Pages;

use App\Models\Product;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

class PreOrderRecap extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Pre-Order';

    protected static ?string $navigationLabel = 'Rekap Pre-Order (Close PO)';

    protected static ?string $title = 'Rekapitulasi Produksi Pre-Order';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.pre-order-recap';

    /** @var Collection<int, Product> */
    public Collection $products;

    public string $search = '';

    public function mount(): void
    {
        $this->products = Product::where('type', Product::TYPE_PRE_ORDER)
            ->with(['category', 'variants', 'orderItems.order'])
            ->orderBy('pre_order_close_at', 'asc')
            ->get();
    }

    /**
     * Produk pre-order yang cocok dengan pencarian nama produk.
     *
     * @return Collection<int, Product>
     */
    #[Computed]
    public function filteredProducts(): Collection
    {
        $search = trim($this->search);

        if ($search === '') {
            return $this->products;
        }

        return $this->products
            ->filter(fn (Product $product) => mb_stripos($product->name, $search) !== false)
            ->values();
    }
}
