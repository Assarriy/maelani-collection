{{--
    Kartu produk konteks event: harga coret + badge diskon event + label "Harga Event".
    Variabel opsional: $cardClass (kelas tambahan untuk kartu, mis. lebar saat scroll horizontal).
--}}
@php
    $eventDiscount = $product->getBestEventDiscount();
    $priceRange = $product->getPriceRangeForUser(auth()->user());
    $publicPrice = $priceRange['min'];
    $maximumPublicPrice = $priceRange['max'];
    $originalPrice = $product->base_price;
@endphp

<div class="group bg-white rounded-2xl border {{ $product->isPreOrderClosed() ? 'border-red-200' : 'border-gray-100' }} overflow-hidden shadow-xs {{ $product->isPreOrderClosed() ? '' : 'hover:shadow-lg' }} transition duration-300 flex flex-col {{ $cardClass ?? '' }}">
    <div>
        <!-- Image Container with Badge -->
        <div class="relative overflow-hidden aspect-[4/5] bg-[#F7F8FA]">
            <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}"
                 class="w-full h-full object-cover {{ $product->isPreOrderClosed() ? 'grayscale' : 'group-hover:scale-105' }} transition duration-500">

            <div class="absolute top-2.5 left-2.5 flex flex-col gap-1 items-start">
                @if($product->type === \App\Models\Product::TYPE_PRE_ORDER)
                    @if($product->isPreOrderClosed())
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-600 text-white shadow-xs">
                            PRE-ORDER DITUTUP
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            Pre-Order
                        </span>
                    @endif
                @else
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-600 text-white shadow-xs">
                        Ready Stock
                    </span>
                @endif
            </div>

            @if($product->isPreOrderClosed())
                <div class="absolute inset-0 bg-black/40 flex items-center justify-center">
                    <span class="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold shadow-lg tracking-wide">
                        PRE-ORDER DITUTUP
                    </span>
                </div>
            @endif

            @if($eventDiscount)
                <div class="absolute top-2.5 right-2.5">
                    <span class="px-2 py-1 rounded-full text-[10px] font-bold bg-orange-500 text-white shadow-xs">
                        -{{ $eventDiscount['percent'] }}%
                    </span>
                </div>
            @endif
        </div>

        <!-- Card Body -->
        <div class="p-4 space-y-1.5">
            <span class="text-[11px] text-gray-400 uppercase tracking-wider font-semibold">
                {{ $product->category?->name }}
            </span>
            <h3 class="font-bold text-sm text-gray-900 group-hover:text-[#344054] transition line-clamp-2">
                <a href="{{ route('product.show', $product->slug) }}">
                    {{ $product->name }}
                </a>
            </h3>
            <p class="text-[11px] text-gray-500">
                {{ $product->variants->count() }} Pilihan Variasi
            </p>
        </div>
    </div>

    <!-- Card Footer: Pricing & Action -->
    <div class="p-4 pt-0 mt-auto">
        <div class="pt-2 border-t border-gray-50 flex flex-col">
            @if($eventDiscount)
                <span class="text-[10px] text-gray-400 line-through">
                    Rp {{ number_format($originalPrice, 0, ',', '.') }}
                </span>
            @endif

            <div class="flex items-baseline justify-between gap-1">
                <span class="font-bold text-base text-[#344054]">
                    Rp {{ number_format($publicPrice, 0, ',', '.') }}
                    @if($maximumPublicPrice > $publicPrice)
                        - Rp {{ number_format($maximumPublicPrice, 0, ',', '.') }}
                    @endif
                </span>
                @if($eventDiscount)
                    <span class="text-[9px] font-bold text-orange-700 bg-orange-50 px-1.5 py-0.5 rounded whitespace-nowrap">
                        Harga Event
                    </span>
                @endif
            </div>
        </div>

        @if($product->isPreOrderClosed())
            <span class="w-full mt-3 py-2 rounded-xl text-center text-xs font-bold bg-red-100 text-red-700 border border-red-300 block cursor-not-allowed">
                PRE-ORDER DITUTUP
            </span>
        @else
            <a href="{{ route('product.show', $product->slug) }}"
               class="w-full mt-3 py-2 rounded-xl text-center text-xs font-bold bg-[#F7F8FA] group-hover:bg-[#111827] text-[#344054] group-hover:text-white border border-[#E5E7EB]/60 transition block">
                Pilih Variasi & Pesan
            </a>
        @endif
    </div>
</div>
