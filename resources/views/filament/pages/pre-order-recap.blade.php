<x-filament-panels::page>
    <div class="space-y-8 pb-4">
        <header class="rounded-xl border border-[#E5E7EB] bg-white px-6 py-6 sm:px-8">

            <div class="relative max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-md border border-[#E5E7EB] bg-[#F7F8FA] px-3 py-1 text-xs font-bold tracking-[0.12em] text-[#344054]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#C9A227]"></span>
                    LAPORAN PRODUKSI
                </span>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-[#111827] sm:text-4xl">
                    Rekap Pre-Order
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-[#667085] sm:text-base">
                    Pantau jumlah pesanan dan nilai penjualan produk pre-order. Unduh rincian variasi untuk kebutuhan produksi dalam format spreadsheet atau PDF.
                </p>
            </div>
        </header>

        <section class="space-y-5" aria-label="Daftar produk pre-order">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="text-lg font-bold tracking-tight text-gray-950">Daftar Produk</h3>
                    <p class="mt-0.5 text-sm text-gray-500">Cari nama produk pre-order yang ingin direkap.</p>
                </div>
                <div class="w-full sm:max-w-sm">
                    <label for="pre-order-product-search" class="sr-only">Cari nama produk</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                            <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/>
                        </svg>
                        <input
                            id="pre-order-product-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama produk..."
                            autocomplete="off"
                            class="w-full rounded-xl border border-gray-300 bg-white py-2.5 pl-10 pr-4 text-sm text-gray-900 shadow-sm outline-none transition placeholder:text-gray-400 focus:border-amber-400 focus:ring-4 focus:ring-amber-200/30"
                        >
                    </div>
                </div>
            </div>

            @forelse($this->filteredProducts as $product)
                @php
                    $isClosed = $product->pre_order_close_at && $product->pre_order_close_at->isPast();
                    $activeItems = $product->orderItems->filter(fn ($item) => $item->order && $item->order->status !== 'cancelled');
                    $itemsByVariant = $activeItems->groupBy('product_variant_id');
                    $totalQtyOrdered = $activeItems->sum('quantity');
                    $totalNominal = $activeItems->sum('subtotal');
                    $uniqueBuyers = $activeItems->pluck('order.user_id')->unique()->count();
                    $variantsByColor = $product->variants->groupBy(fn ($variant) => $variant->color ?: 'Tanpa warna');
                @endphp

                <article class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-5 border-b border-gray-100 p-5 sm:p-6 xl:flex-row xl:items-center xl:justify-between">
                        <div class="flex min-w-0 items-start gap-4">
                            <img
                                src="{{ $product->primary_image_url }}"
                                alt="{{ $product->name }}"
                                class="h-16 w-16 shrink-0 rounded-2xl border border-gray-200 object-cover sm:h-20 sm:w-20"
                            >
                            <div class="min-w-0">
                                <div class="mb-2 flex flex-wrap items-center gap-2">
                                    @if ($isClosed)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                            Tutup PO
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Sedang buka PO
                                        </span>
                                    @endif
                                    @if ($product->category?->name)
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">{{ $product->category->name }}</span>
                                    @endif
                                </div>
                                <h3 class="truncate text-lg font-bold tracking-tight text-gray-950 sm:text-xl">{{ $product->name }}</h3>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 sm:text-sm">
                                    <span>Harga dasar: <strong class="font-semibold text-gray-700">Rp {{ number_format($product->base_price, 0, ',', '.') }}</strong></span>
                                    <span class="hidden text-gray-300 sm:inline">|</span>
                                    <span>
                                        Tutup PO:
                                        <strong class="font-semibold text-gray-700">
                                            {{ $product->pre_order_close_at ? $product->pre_order_close_at->format('d M Y, H:i') . ' WIB' : 'Tidak ditentukan' }}
                                        </strong>
                                    </span>
                                    @if (! $isClosed && $product->pre_order_close_at)
                                        <span class="font-medium text-amber-700">{{ $product->pre_order_close_at->diffForHumans() }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:w-auto xl:shrink-0">
                            <a
                                href="{{ route('preorder.export.spreadsheet', $product->id) }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-200"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 10v6m0 0-3-3m3 3 3-3m2 8H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414A1 1 0 0 1 18 6v13a2 2 0 0 1-2 2Z"/>
                                </svg>
                                Spreadsheet
                            </a>
                            <a
                                href="{{ route('preorder.export.pdf', $product->id) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#C9A227] px-4 py-2.5 text-sm font-bold text-gray-950 shadow-sm transition hover:bg-amber-300 focus:outline-none focus:ring-4 focus:ring-amber-200/50"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 21h10a2 2 0 0 0 2-2V9.414a1 1 0 0 0-.293-.707l-5.414-5.414A1 1 0 0 0 12.586 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Z"/>
                                </svg>
                                Rekap PDF
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 xl:grid-cols-4 sm:p-6">
                        <article class="relative overflow-hidden rounded-2xl border border-sky-100 bg-sky-50/60 p-4">
                            <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
                            <p class="text-sm font-semibold text-gray-600">Total Kuantitas</p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-sky-950">{{ number_format($totalQtyOrdered, 0, ',', '.') }} <span class="text-sm font-medium">pcs</span></p>
                        </article>
                        <article class="relative overflow-hidden rounded-2xl border border-violet-100 bg-violet-50/60 p-4">
                            <div class="absolute inset-x-0 top-0 h-1 bg-violet-500"></div>
                            <p class="text-sm font-semibold text-gray-600">Jumlah Pemesan</p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-violet-950">{{ number_format($uniqueBuyers, 0, ',', '.') }} <span class="text-sm font-medium">pembeli</span></p>
                        </article>
                        <article class="relative overflow-hidden rounded-2xl border border-emerald-100 bg-emerald-50/60 p-4">
                            <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
                            <p class="text-sm font-semibold text-gray-600">Total Nilai Pesanan</p>
                            <p class="mt-2 text-xl font-bold tracking-tight text-emerald-950">Rp {{ number_format($totalNominal, 0, ',', '.') }}</p>
                        </article>
                        <article class="relative overflow-hidden rounded-2xl border border-amber-100 bg-amber-50/60 p-4">
                            <div class="absolute inset-x-0 top-0 h-1 bg-amber-500"></div>
                            <p class="text-sm font-semibold text-gray-600">Jumlah Variasi</p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-amber-950">{{ number_format($product->variants->count(), 0, ',', '.') }} <span class="text-sm font-medium">varian</span></p>
                        </article>
                    </div>

                    <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                        <div class="rounded-2xl border border-gray-200 bg-gray-50/70">
                            <div class="border-b border-gray-200 px-4 py-3 sm:px-5">
                                <h4 class="text-sm font-bold text-gray-900">Rincian variasi dan pesanan</h4>
                                <p class="mt-0.5 text-xs text-gray-500">Pilih warna untuk melihat jumlah per ukuran dan nilai pesanan.</p>
                            </div>

                            @forelse ($variantsByColor as $color => $colorVariants)
                                @php
                                    $colorQty = $colorVariants->sum(fn ($variant) => $itemsByVariant->get($variant->id, collect())->sum('quantity'));
                                @endphp
                                <details class="group border-b border-gray-200 last:border-b-0">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 transition hover:bg-white sm:px-5 [&::-webkit-details-marker]:hidden">
                                        <span class="flex min-w-0 items-center gap-2.5">
                                            <svg class="h-4 w-4 shrink-0 text-gray-400 transition group-open:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 18 6-6-6-6"/>
                                            </svg>
                                            <span class="truncate text-sm font-semibold text-gray-800">{{ $color }}</span>
                                            <span class="shrink-0 rounded-full bg-white px-2 py-0.5 text-xs font-medium text-gray-500 ring-1 ring-gray-200">
                                                {{ $colorVariants->count() }} ukuran
                                            </span>
                                        </span>
                                        <span class="shrink-0 rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">
                                            {{ number_format($colorQty, 0, ',', '.') }} pcs dipesan
                                        </span>
                                    </summary>

                                    <div class="grid grid-cols-1 gap-2 border-t border-gray-200 bg-white p-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 sm:p-4">
                                        @foreach ($colorVariants as $variant)
                                            @php
                                                $variantItems = $itemsByVariant->get($variant->id, collect());
                                                $variantQty = $variantItems->sum('quantity');
                                                $variantTotal = $variantItems->sum('subtotal');
                                            @endphp
                                            <div class="rounded-xl border border-gray-200 bg-white p-3">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p class="text-sm font-bold text-gray-900">{{ $variant->size ?: 'Ukuran standar' }}</p>
                                                        <p class="mt-0.5 text-xs text-gray-500">
                                                            {{ $variant->price ? 'Rp ' . number_format($variant->price, 0, ',', '.') : 'Harga dasar' }}
                                                        </p>
                                                    </div>
                                                    <span class="rounded-lg {{ $variantQty > 0 ? 'bg-amber-100 text-amber-900' : 'bg-gray-100 text-gray-500' }} px-2 py-1 text-xs font-bold">
                                                        {{ number_format($variantQty, 0, ',', '.') }} pcs
                                                    </span>
                                                </div>
                                                <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-2 text-xs">
                                                    <span class="text-gray-500">Subtotal pesanan</span>
                                                    <strong class="font-semibold text-gray-800">Rp {{ number_format($variantTotal, 0, ',', '.') }}</strong>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @empty
                                <p class="px-5 py-4 text-sm text-gray-500">Belum ada variasi terdaftar untuk produk ini.</p>
                            @endforelse
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-gray-200 bg-white px-6 py-12 text-center shadow-sm">
                    @if (trim($search) !== '')
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-800">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                                <path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/>
                            </svg>
                        </span>
                        <h3 class="mt-4 text-base font-bold text-gray-900">Produk tidak ditemukan</h3>
                        <p class="mx-auto mt-1 max-w-lg text-sm leading-6 text-gray-500">
                            Tidak ada produk pre-order dengan nama “{{ trim($search) }}”. Coba kata kunci lain.
                        </p>
                    @else
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-800">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7 12 3 4 7m16 0-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </span>
                        <h3 class="mt-4 text-base font-bold text-gray-900">Belum ada produk pre-order</h3>
                        <p class="mx-auto mt-1 max-w-lg text-sm leading-6 text-gray-500">
                            Buat produk dengan sistem Pre-Order di menu Katalog Produk untuk mulai melihat rekap produksi.
                        </p>
                    @endif
                </div>
            @endforelse
        </section>
    </div>
</x-filament-panels::page>
