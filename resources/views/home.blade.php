@extends('layouts.app', ['title' => 'Maelani Collection - Koleksi Pilihan untuk Muslimah'])

@section('content')
<div class="space-y-12 sm:space-y-16">

    <section class="border-b border-[#E5E7EB] bg-white">
        <div class="mx-auto max-w-7xl px-4 py-9 sm:px-6 sm:py-12 lg:px-8 lg:py-14">
            <div class="grid items-center gap-8">
                <div class="max-w-2xl">
                    <p class="mb-4 text-xs font-bold uppercase tracking-[0.16em] text-[#C9A227]">Maelani Collection</p>
                    <h1 class="text-4xl font-extrabold leading-[1.08] tracking-[-0.04em] text-[#111827] sm:text-5xl lg:text-6xl">
                        Koleksi muslimah untuk tampilan yang sederhana dan elegan.
                    </h1>
                    <p class="mt-5 max-w-xl text-sm leading-7 text-[#667085] sm:text-base">
                        Pilih koleksi favorit dengan harga yang jelas, variasi lengkap, dan harga khusus sesuai akun serta jumlah pembelian.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('catalog.index') }}" class="inline-flex h-11 items-center rounded-lg bg-[#111827] px-5 text-sm font-bold text-white transition hover:bg-[#C9A227] hover:text-[#111827]">
                            Lihat katalog
                        </a>
                        <a href="{{ route('home', ['type' => 'pre_order']) }}" class="inline-flex h-11 items-center rounded-lg border border-[#D0D5DD] bg-white px-5 text-sm font-bold text-[#344054] transition hover:border-[#C9A227]">
                            Pre-Order
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Section Event (dirender hanya saat ada event berlangsung) -->
    @include('events.partials.home-section', ['event' => $event ?? null])

    <!-- Kategori Pilihan -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-5 flex items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#C9A227]">Kategori</p>
                <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-[#111827]">Belanja berdasarkan kategori</h2>
            </div>
            <a href="{{ route('catalog.index') }}" class="hidden text-sm font-bold text-[#344054] hover:text-[#C9A227] sm:block">Lihat semua →</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            @foreach($categories as $category)
                <a href="{{ route('catalog.index', ['category' => $category->slug]) }}" 
                   class="group flex min-h-36 flex-col items-center rounded-xl border p-4 text-center transition
                          {{ $currentCategory === $category->slug ? 'border-[#C9A227] bg-[#FFFCF0]' : 'border-[#E5E7EB] bg-white hover:border-[#C9A227]' }}">
                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-lg border border-[#E5E7EB] bg-[#F7F8FA] p-2.5 transition group-hover:bg-[#FFFCF0]">
                        <img src="{{ $category->image_url }}" 
                             alt="{{ $category->name }}" 
                             class="w-full h-full object-contain">
                    </div>
                    <span class="font-bold text-sm text-gray-800 group-hover:text-[#344054] transition">{{ $category->name }}</span>
                    <span class="text-[11px] text-gray-400 mt-0.5">{{ $category->products_count }} Produk</span>
                </a>
            @endforeach
        </div>
    </section>

    <!-- Filter & Katalog Produk -->
    <section id="katalog" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        
        <!-- Filter Toolbar -->
        <div class="bg-white p-4 sm:p-6 rounded-2xl border border-gray-100 shadow-sm space-y-4">
            <form method="GET" action="{{ route('home') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                
                <!-- Search Input -->
                <div class="lg:col-span-4 relative">
                    <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Cari gamis, tunik, pashmina..." 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>

                <!-- Category Select -->
                <div class="lg:col-span-3">
                    <select name="category" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ $currentCategory === $cat->slug ? 'selected' : '' }}>
                                {{ $cat->name }} ({{ $cat->products_count }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Type Select (Ready Stock vs PO) -->
                <div class="lg:col-span-3">
                    <select name="type" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                        <option value="">Semua Tipe Penjualan</option>
                        <option value="ready_stock" {{ $currentType === 'ready_stock' ? 'selected' : '' }}>Ready Stock</option>
                        <option value="pre_order" {{ $currentType === 'pre_order' ? 'selected' : '' }}>Pre-Order (PO)</option>
                    </select>
                </div>

                <!-- Sort Select -->
                <div class="lg:col-span-2">
                    <select name="sort" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                        <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="price_asc" {{ $currentSort === 'price_asc' ? 'selected' : '' }}>Harga Terendah</option>
                        <option value="price_desc" {{ $currentSort === 'price_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
                    </select>
                </div>

            </form>

            <!-- Quick Filter Pills -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100 text-xs">
                <span class="text-gray-400 font-medium">Filter Cepat:</span>
                <a href="{{ route('home') }}" class="px-3 py-1 rounded-full border {{ !$currentCategory && !$currentType ? 'bg-[#111827] text-white border-[#111827]' : 'bg-gray-50 text-gray-700 hover:bg-gray-100' }}">Semua</a>
                <a href="{{ route('home', ['type' => 'ready_stock']) }}" class="px-3 py-1 rounded-full border {{ $currentType === 'ready_stock' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-gray-50 text-gray-700 hover:bg-gray-100' }}">Ready Stock</a>
                <a href="{{ route('home', ['type' => 'pre_order']) }}" class="px-3 py-1 rounded-full border {{ $currentType === 'pre_order' ? 'bg-amber-600 text-white border-amber-600' : 'bg-gray-50 text-gray-700 hover:bg-gray-100' }}">Pre-Order</a>
                @foreach($categories as $cat)
                    <a href="{{ route('catalog.index', ['category' => $cat->slug]) }}" class="px-3 py-1 rounded-full border {{ $currentCategory === $cat->slug ? 'bg-[#111827] text-white border-[#111827]' : 'bg-gray-50 text-gray-700 hover:bg-gray-100' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Product Cards Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            @forelse($products as $product)
                @php
                    $eventDiscount = $product->getBestEventDiscount();
                    $minimumStorefrontPrice = $product->storefront_price_min;
                    $maximumStorefrontPrice = $product->storefront_price_max;
                    $originalPrice = $product->base_price;
                @endphp

                <div class="group flex flex-col justify-between overflow-hidden rounded-xl border border-[#E5E7EB] bg-white transition hover:border-[#C9A227]/70 hover:shadow-[0_10px_28px_rgba(16,24,40,.07)]">
                    
                    <div>
                        <!-- Image Container with Badge -->
                        <div class="relative aspect-[4/5] overflow-hidden bg-[#F7F8FA]">
                            <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" 
                                 class="h-full w-full object-cover transition duration-300 {{ $product->isPreOrderClosed() ? 'grayscale' : 'group-hover:scale-[1.02]' }}">
                            
                            <!-- System Badge (Ready Stock / PO) -->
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
                                        @if($product->pre_order_close_at)
                                            <span class="px-2 py-0.5 rounded-md text-[9px] font-semibold bg-black/70 text-white backdrop-blur-xs">
                                                Close: {{ $product->pre_order_close_at->format('d/m') }}
                                            </span>
                                        @endif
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
                            @elseif($eventDiscount)
                                <!-- Badge promo event -->
                                <div class="absolute top-2.5 right-2.5">
                                    <span class="px-2 py-1 rounded-full text-[10px] font-bold bg-orange-500 text-white shadow-xs">
                                        EVENT -{{ $eventDiscount['percent'] }}%
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Card Body -->
                        <div class="space-y-1.5 p-3 sm:p-4">
                            <span class="text-[11px] text-gray-400 uppercase tracking-wider font-semibold">
                                {{ $product->category?->name }}
                            </span>
                            <h3 class="line-clamp-2 text-sm font-bold leading-5 text-[#111827] transition group-hover:text-[#C9A227]">
                                <a href="{{ route('product.show', $product->slug) }}">
                                    {{ $product->name }}
                                </a>
                            </h3>

                            <!-- Variasi Tersedia -->
                            <p class="text-[11px] text-gray-500">
                                {{ $product->variants->count() }} Pilihan Variasi
                            </p>
                        </div>
                    </div>

                    <!-- Card Footer: Pricing & Action -->
                    <div class="p-3 pt-0 sm:p-4 sm:pt-0">
                        <div class="pt-2 border-t border-gray-50 flex flex-col">
                            @if($eventDiscount)
                                <span class="text-[10px] text-gray-400 line-through">
                                    Rp {{ number_format($originalPrice, 0, ',', '.') }}
                                </span>
                                <div class="flex items-baseline justify-between gap-1">
                                    <span class="font-bold text-base text-[#344054]">
                                        Rp {{ number_format($minimumStorefrontPrice, 0, ',', '.') }}
                                    </span>
                                    <span class="text-[9px] font-bold text-orange-700 bg-orange-50 px-1.5 py-0.5 rounded whitespace-nowrap">
                                        Harga Event
                                    </span>
                                </div>
                            @else
                                <span class="font-bold text-base text-[#344054]">
                                    Rp {{ number_format($minimumStorefrontPrice, 0, ',', '.') }}
                                    @if($maximumStorefrontPrice > $minimumStorefrontPrice)
                                        - Rp {{ number_format($maximumStorefrontPrice, 0, ',', '.') }}
                                    @endif
                                </span>
                            @endif
                        </div>

                        @if($product->isPreOrderClosed())
                            <span class="w-full mt-3 py-2 rounded-xl text-center text-xs font-bold bg-red-100 text-red-700 border border-red-300 block cursor-not-allowed">
                                PRE-ORDER DITUTUP
                            </span>
                        @else
                            <a href="{{ route('product.show', $product->slug) }}" 
                               class="mt-3 block w-full rounded-lg border border-[#D0D5DD] bg-white py-2.5 text-center text-xs font-bold text-[#344054] transition hover:border-[#111827] hover:bg-[#111827] hover:text-white">
                                Pilih Variasi & Pesan
                            </a>
                        @endif
                    </div>

                </div>
            @empty
                <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-gray-100 p-8">
                    <img src="{{ asset('images/logo.png') }}" alt="Empty" class="h-16 w-auto mx-auto opacity-40 mb-3">
                    <h4 class="font-bold text-gray-700 text-sm">Tidak Ada Produk yang Ditemukan</h4>
                    <p class="text-xs text-gray-400 mt-1">Coba sesuaikan kata kunci pencarian atau ganti filter kategori.</p>
                    <a href="{{ route('home') }}" class="inline-block mt-4 px-4 py-2 rounded-xl text-xs font-semibold bg-[#111827] text-white">Reset Filter</a>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-6">
            {{ $products->links() }}
        </div>

    </section>

</div>
@endsection
