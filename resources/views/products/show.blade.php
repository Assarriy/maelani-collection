@extends('layouts.app', ['title' => $product->name . ' - Maelani Collection'])

@php
    /*
     * URL & template pesan untuk fitur "Bagikan Produk" (WhatsApp, Telegram,
     * Instagram, Salin Link). Gambar produk ikut tampil sebagai pratinjau
     * link (link preview) di WhatsApp/Telegram lewat tag Open Graph yang
     * dirender pada section `meta` di bawah.
     */
    $shareBaseUrl = rtrim(config('app.share_url'), '/');
    $shareUrl = $shareBaseUrl.route('product.show', $product->slug, false);
    $shareImageUrl = $product->primary_image_url;
    $shareImageHost = parse_url($shareImageUrl, PHP_URL_HOST);
    $applicationHost = parse_url(config('app.url'), PHP_URL_HOST);

    if ($shareImageHost === null || $shareImageHost === $applicationHost) {
        $shareImagePath = parse_url($shareImageUrl, PHP_URL_PATH) ?: '/images/logo.png';
        $shareImageUrl = $shareBaseUrl.$shareImagePath;
    }

    $shareDescription = trim(preg_replace('/\s+/', ' ', strip_tags((string) $product->description)));

    $shareStatus = $product->type === \App\Models\Product::TYPE_PRE_ORDER
        ? 'Pre-Order' . ($product->pre_order_close_at
            ? ' — Tutup PO ' . $product->pre_order_close_at->format('d M Y, H:i') . ' WIB'
            : ' — Batas waktu fleksibel')
        : 'Ready Stock — Siap dikirim';

    $sharePriceText = 'Rp ' . number_format((float) $product->base_price, 0, ',', '.');
    $sharePriceLabel = '💰 ' . $sharePriceText;

    $shareSummaryLines = array_values(array_filter([
        '📦 ' . $shareStatus,
        $sharePriceLabel,
        $product->category ? '🧕 Kategori: ' . $product->category->name : null,
    ]));

    $shareVariantLines = [];
    if ($product->variants->isNotEmpty()) {
        $shareVariantLines[] = $product->type === \App\Models\Product::TYPE_PRE_ORDER
            ? '🎨 Variasi & ukuran tersedia:'
            : '🎨 Rincian variasi & stok:';

        foreach ($product->variants->groupBy(fn ($variant) => trim((string) ($variant->color ?: 'Standar'))) as $color => $variants) {
            $shareVariantLines[] = '• '.$color;

            foreach ($variants as $variant) {
                $size = trim((string) ($variant->size ?: 'All Size'));
                $shareVariantLines[] = $product->type === \App\Models\Product::TYPE_PRE_ORDER
                    ? '  '.$size
                    : '  '.$size.' = '.(int) $variant->stock.' pcs';
            }
        }
    }

    // Baris isi pesan: cuplikan deskripsi + ringkasan produk.
    $shareCommonLines = array_merge(
        $shareDescription !== '' ? [\Illuminate\Support\Str::limit($shareDescription, 140), ''] : [],
        $shareSummaryLines,
        $shareVariantLines
    );

    $shareFooterLine = 'Boleh banget dibagikan ke grup atau komunitas kamu, ya! 😊';

    // WhatsApp: hanya menerima teks, jadi link ikut di dalam pesan.
    $shareWhatsAppText = implode("\n", array_merge(
        ['✨ *' . $product->name . '*'],
        $shareCommonLines,
        ['', 'Yuk langsung cek detail & pilih warnanya di sini 👇', $shareUrl, ''],
        [$shareFooterLine]
    ));

    // Telegram: link dikirim lewat parameter `url` sehingga tidak diulang di teks.
    $shareTelegramText = implode("\n", array_merge(
        ['✨ ' . $product->name],
        $shareCommonLines,
        ['', $shareFooterLine]
    ));

    $shareWhatsAppUrl = 'https://wa.me/?text=' . rawurlencode($shareWhatsAppText);
    $shareTelegramUrl = 'https://t.me/share/url?url=' . rawurlencode($shareUrl) . '&text=' . rawurlencode($shareTelegramText);

    $shareMetaDescription = trim(implode(' ', array_filter([
        $shareDescription !== '' ? \Illuminate\Support\Str::limit($shareDescription, 160) : null,
        $shareStatus . ' • ' . $sharePriceText . ' • Belanja di Maelani Collection',
    ])));

    // Struktur Data Variasi Produk untuk Interaktivitas 2 Bagian (Warna & Ukuran)
    $hasVariants = $product->variants->isNotEmpty();
    $variantsData = $product->variants->map(function ($variant) use ($product) {
        $eventDiscount = $product->getBestEventDiscount($variant);
        $priceQuotes = collect([1, 5, 20])->mapWithKeys(fn (int $quantity) => [
            $quantity => $product->getPriceQuote(auth()->user(), $variant, $quantity),
        ]);

        return [
            'id' => $variant->id,
            'color' => trim((string) ($variant->color ?: 'Standar')),
            'size' => trim((string) ($variant->size ?: 'All Size')),
            'sku' => $variant->sku,
            'price' => $priceQuotes[1]['unit_price'],
            'price_quotes' => $priceQuotes,
            'original_price' => (float) $product->getOriginalPrice($variant),
            'stock' => (int) $variant->stock,
            'has_event_discount' => (bool) $eventDiscount,
            'event_percent' => $eventDiscount['percent'] ?? 0,
        ];
    })->values();

    $uniqueColors = $variantsData->pluck('color')->unique()->values();
    $uniqueSizes = $variantsData->pluck('size')->unique()->values();

    $hasMeaningfulColors = $uniqueColors->isNotEmpty() && !($uniqueColors->count() === 1 && in_array(strtolower($uniqueColors[0]), ['standar', '-', 'default', '']));
    $hasMeaningfulSizes = $uniqueSizes->isNotEmpty() && !($uniqueSizes->count() === 1 && in_array(strtolower($uniqueSizes[0]), ['all size', 'standar', '-', 'default', '']));

    $productPriceQuotes = collect([1, 5, 20])->mapWithKeys(fn (int $quantity) => [
        $quantity => $product->getPriceQuote(auth()->user(), null, $quantity),
    ]);
    $minPrice = $variantsData->isNotEmpty() ? $variantsData->min('price') : $productPriceQuotes[1]['unit_price'];
    $maxPrice = $variantsData->isNotEmpty() ? $variantsData->max('price') : $productPriceQuotes[1]['unit_price'];
    $hasPriceRange = $minPrice < $maxPrice;

    // Gambar Galeri Produk
    $images = $product->images;
    $imageUrls = array_values($images->isNotEmpty()
        ? $images->map->url->all()
        : $product->local_image_urls);
    if (empty($imageUrls)) {
        $imageUrls = [$product->primary_image_url];
    }
    $mainImage = $imageUrls[0] ?? $product->primary_image_url;
@endphp

@section('meta')
    <meta name="description" content="{{ $shareMetaDescription }}">

    <!-- Open Graph: membuat link share menampilkan gambar & info produk sebagai pratinjau -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Maelani Collection">
    <meta property="og:title" content="{{ $product->name }}">
    <meta property="og:description" content="{{ $shareMetaDescription }}">
    <meta property="og:url" content="{{ $shareUrl }}">
    <meta property="og:image" content="{{ $shareImageUrl }}">
    <meta property="og:image:secure_url" content="{{ $shareImageUrl }}">
    <meta property="og:image:alt" content="{{ $product->name }}">

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $product->name }}">
    <meta name="twitter:description" content="{{ $shareMetaDescription }}">
    <meta name="twitter:image" content="{{ $shareImageUrl }}">
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-10 space-y-12">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-gray-500 overflow-x-auto whitespace-nowrap pb-1">
        <a href="{{ route('home') }}" class="hover:text-[#111827] transition">Beranda</a>
        <span class="text-gray-300">/</span>
        <a href="{{ route('catalog.index', ['category' => $product->category?->slug]) }}" class="hover:text-[#111827] transition">{{ $product->category?->name }}</a>
        <span class="text-gray-300">/</span>
        <span class="text-gray-900 font-semibold truncate">{{ $product->name }}</span>
    </nav>

    <!-- Product Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
        
        <!-- Kolom Kiri: Galeri Foto (Desain Kompak & Langsung Terlihat Tanpa Perlu Scroll) -->
        <div class="lg:col-span-6 space-y-3.5">

            <!-- Main Big Image Container -->
            <div id="mainImageContainer" class="group relative mx-auto max-h-[500px] aspect-[4/5] w-full max-w-[480px] select-none overflow-hidden rounded-xl border border-[#E5E7EB] bg-[#F7F8FA]">
                <img id="mainProductImage" src="{{ $mainImage }}" alt="{{ $product->name }}" 
                     class="w-full h-full object-cover object-top transition-all duration-300">

                <!-- Status Badges Floating (Top Left) -->
                <div class="absolute top-4 left-4 flex flex-col gap-1.5 items-start z-10 pointer-events-none">
                    @if($product->type === \App\Models\Product::TYPE_PRE_ORDER)
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-amber-500 text-white shadow-md flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                            Pre-Order (PO)
                        </span>
                        @if($product->pre_order_close_at)
                            <span class="px-3 py-1 rounded-lg text-[11px] font-semibold bg-black/75 text-white backdrop-blur-xs">
                                Tutup PO: {{ $product->pre_order_close_at->format('d M Y, H:i') }} WIB
                            </span>
                        @endif
                    @else
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-600 text-white shadow-md">
                            Ready Stock Siap Kirim
                        </span>
                    @endif
                </div>

                @if(count($imageUrls) > 1)
                    <!-- Tombol Navigasi Panah Kiri (Prev) -->
                    <button type="button" onclick="prevProductImage()" 
                            aria-label="Foto Sebelumnya"
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/85 hover:bg-white text-gray-800 shadow-md backdrop-blur-xs flex items-center justify-center transition-all opacity-85 hover:opacity-100 hover:scale-105 z-10 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    </button>

                    <!-- Tombol Navigasi Panah Kanan (Next) -->
                    <button type="button" onclick="nextProductImage()" 
                            aria-label="Foto Berikutnya"
                            class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/85 hover:bg-white text-gray-800 shadow-md backdrop-blur-xs flex items-center justify-center transition-all opacity-85 hover:opacity-100 hover:scale-105 z-10 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>

                    <!-- Counter Badge (Bottom Right) -->
                    <div class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full text-[11px] font-bold bg-black/60 text-white backdrop-blur-xs shadow-xs z-10" id="imageCounterBadge">
                        1 / {{ count($imageUrls) }}
                    </div>
                @endif
            </div>

            <!-- Thumbnail Carousel (Langsung terlihat tepat di bawah foto tanpa perlu scroll) -->
            @if(count($imageUrls) > 1)
                <div class="flex items-center gap-2.5 overflow-x-auto py-1 scrollbar-none justify-start sm:justify-center max-w-[480px] mx-auto px-1" id="thumbnailGallery">
                    @foreach($imageUrls as $index => $imageUrl)
                        <button type="button" 
                                data-index="{{ $index }}"
                                data-image-url="{{ $imageUrl }}"
                                onclick="switchProductImage('{{ $imageUrl }}', this, {{ $index }})"
                                aria-label="Lihat Foto {{ $index + 1 }}"
                                class="shrink-0 w-14 h-18 sm:w-16 sm:h-20 rounded-xl overflow-hidden border-2 transition-all focus:outline-none bg-gray-50 cursor-pointer {{ $index === 0 ? 'border-[#111827] ring-2 ring-[#111827]/30 scale-105 shadow-xs' : 'border-transparent opacity-70 hover:opacity-100 hover:border-gray-300' }} thumbnail-btn">
                            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Informasi, Variasi, & Pembelian -->
        <div class="lg:col-span-6 space-y-6">
            
            <!-- Category & Title -->
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#F7F8FA] text-[#344054] border border-[#E5E7EB]">
                        {{ $product->category?->name }}
                    </span>
                    @if($product->type === \App\Models\Product::TYPE_READY_STOCK)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Stok Siap Kirim
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                            Produksi Pre-Order
                        </span>
                    @endif
                </div>
                <h1 class="text-2xl font-extrabold leading-tight tracking-tight text-[#111827] sm:text-3xl lg:text-4xl">
                    {{ $product->name }}
                </h1>
            </div>

            <!-- Pre-Order Notice Banner -->
            @if($product->type === \App\Models\Product::TYPE_PRE_ORDER)
                @if($product->isPreOrderClosed())
                    <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-xs text-red-900 space-y-1">
                        <p class="font-bold flex items-center gap-1.5">
                            <span>⛔</span> Pre-Order Sudah Ditutup
                        </p>
                        <p>
                            Batas penutupan PO: <strong>{{ $product->pre_order_close_at ? $product->pre_order_close_at->format('d F Y, H:i') : '-' }} WIB</strong>. 
                            Pemesanan untuk produk ini sudah tidak dapat dilakukan.
                        </p>
                    </div>
                @else
                    <div class="p-4 rounded-2xl bg-amber-50/80 border border-amber-200/80 text-xs text-amber-900 space-y-1">
                        <p class="font-bold flex items-center gap-1.5">
                            <span>⏳</span> Sistem Pemesanan Pre-Order
                        </p>
                        <p class="leading-relaxed">
                            Produk ini diproduksi khusus setelah pesanan masuk. Batas penutupan PO: 
                            <strong>{{ $product->pre_order_close_at ? $product->pre_order_close_at->format('d F Y, H:i') : 'Fleksibel' }} WIB</strong>.
                            Setelah masuk keranjang, konfirmasi & pembayaran DP dapat diselesaikan melalui WhatsApp.
                        </p>
                    </div>
                @endif
            @endif

            <!-- Harga publik dan diskon event -->
            @php
                $eventDiscount = $product->getBestEventDiscount();
            @endphp
            <div class="p-5 rounded-2xl bg-[#F7F8FA] border border-[#E5E7EB]/60 space-y-2.5">
                @if($eventDiscount)
                    <!-- Banner Event + Countdown -->
                    <div class="p-3 rounded-xl bg-gradient-to-r from-orange-500 to-rose-500 text-white space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-bold uppercase tracking-wider">
                                🔥 {{ $eventDiscount['event']->name }} — Diskon {{ $eventDiscount['percent'] }}%
                            </p>
                            <a href="{{ route('event.show', $eventDiscount['event']->slug) }}" class="text-[11px] font-bold underline underline-offset-2 hover:opacity-80 transition">
                                Lihat Event
                            </a>
                        </div>
                        @include('events.partials.countdown', ['target' => $eventDiscount['event']->ends_at])
                    </div>
                @endif

                <div class="flex flex-wrap items-baseline gap-3">
                    <span id="displayPrice" class="font-bold text-2xl sm:text-3xl text-[#344054]">
                        @if($hasPriceRange)
                            Rp {{ number_format($minPrice, 0, ',', '.') }} - {{ number_format($maxPrice, 0, ',', '.') }}
                        @else
                            Rp {{ number_format($minPrice, 0, ',', '.') }}
                        @endif
                    </span>

                    <span id="displayOriginalPrice" class="text-sm text-gray-400 line-through {{ $eventDiscount ? '' : 'hidden' }}">
                        Rp {{ number_format($product->getOriginalPrice(), 0, ',', '.') }}
                    </span>

                    <span id="displayEventBadge" class="px-2 py-0.5 rounded-md text-xs font-bold bg-orange-100 text-orange-800 {{ $eventDiscount ? '' : 'hidden' }}">
                        Event -{{ $eventDiscount['percent'] ?? 0 }}%
                    </span>
                    <span id="displayPriceTier" class="px-2 py-0.5 rounded-md text-xs font-semibold bg-white text-gray-600 border border-gray-200">
                        {{ $productPriceQuotes[1]['price_label'] }}
                    </span>
                </div>

                <p class="text-xs text-gray-500 pt-0.5">
                    Mitra mendapat harga khusus. Grosir berlaku mulai 5 pcs dan Partai mulai 20 pcs untuk produk ini.
                    @guest
                        <a href="{{ route('login') }}" class="font-bold text-[#344054] underline">Masuk</a> untuk melihat harga Mitra.
                    @endguest
                </p>
            </div>

            <!-- Form Pemesanan & Tambah ke Keranjang -->
            <form action="{{ route('cart.add', $product->id) }}" method="POST" id="orderForm" class="space-y-6">
                @csrf

                @if($hasVariants)
                    <!-- Hidden input to submit the selected variant ID -->
                    <input type="hidden" name="product_variant_id" id="selectedVariantId" value="">
                    @error('product_variant_id')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="p-5 rounded-2xl bg-white border border-gray-200/80 shadow-xs space-y-5">
                        
                        <!-- BAGIAN 1: Pilihan Warna / Variasi -->
                        @if($hasMeaningfulColors)
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold uppercase tracking-wider text-gray-800">
                                        Warna: <span id="selectedColorLabel" class="text-[#344054] font-bold normal-case text-sm ml-1">-</span>
                                    </span>
                                    <span class="text-[11px] text-gray-400">Pilih warna</span>
                                </div>

                                <div class="flex flex-wrap gap-2" id="colorListContainer">
                                    @foreach($uniqueColors as $color)
                                        <button type="button" 
                                                data-color="{{ $color }}"
                                                onclick="selectColor('{{ addslashes($color) }}')"
                                                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition border cursor-pointer color-pill-btn">
                                            {{ $color }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- BAGIAN 2: Pilihan Ukuran -->
                        <div class="space-y-2.5 pt-1 border-t border-gray-100">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold uppercase tracking-wider text-gray-800">
                                    Ukuran: <span id="selectedSizeLabel" class="text-[#344054] font-bold normal-case text-sm ml-1">-</span>
                                </span>
                                <span id="sizePriceNote" class="text-[11px] font-semibold text-[#344054]"></span>
                            </div>

                            <div class="flex flex-wrap gap-2" id="sizeListContainer">
                                <!-- Ukuran pills di-render secara dinamis oleh JavaScript berdasarkan warna yang dipilih -->
                            </div>
                        </div>

                        <!-- Baris Info Stok Dinamis -->
                        <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                            <span class="text-gray-500">Ketersediaan Stok:</span>
                            <span id="stockStatusBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span id="stockCountText">Memuat stok...</span>
                            </span>
                        </div>

                    </div>
                @endif

                <!-- Kolom Catatan Pemesanan -->
                <div class="space-y-1.5">
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                        Catatan Khusus Pesanan (Opsional)
                    </label>
                    <textarea name="notes" id="notes" rows="2" 
                              placeholder="Contoh: Request bungkus kado, catatan bordir, atau alternatif warna..."
                              class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs leading-relaxed"></textarea>
                </div>

                <!-- Quantity Selector & Action Button -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                    @if($product->isPreOrderClosed())
                        <button type="button" disabled
                                class="w-full py-4 px-6 rounded-2xl font-bold text-sm bg-gray-200 text-gray-500 cursor-not-allowed flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                            <span>Pre-Order Sudah Ditutup</span>
                        </button>
                    @else
                        <!-- Quantity Input Stepper -->
                        <div class="flex items-center justify-between sm:justify-start border border-gray-200 rounded-2xl bg-white p-1 self-start sm:self-auto shrink-0 shadow-2xs">
                            <button type="button" onclick="decrementQty()" 
                                    class="w-10 h-10 rounded-xl hover:bg-gray-100 active:bg-gray-200 flex items-center justify-center font-bold text-gray-700 text-lg transition">
                                -
                            </button>
                            <input type="number" name="quantity" id="quantityInput" value="1" min="1" max="99" 
                                   class="w-14 text-center text-sm font-bold text-gray-900 focus:outline-none border-none">
                            <button type="button" onclick="incrementQty()" 
                                    class="w-10 h-10 rounded-xl hover:bg-gray-100 active:bg-gray-200 flex items-center justify-center font-bold text-gray-700 text-lg transition">
                                +
                            </button>
                        </div>

                        <!-- Tombol Tambah ke Keranjang -->
                        @auth
                            <button type="submit" id="addToCartButton"
                                    class="flex-1 py-4 px-6 rounded-2xl font-bold text-sm bg-[#111827] hover:bg-[#344054] text-white shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                                <span id="addToCartLabel">Masukkan ke Keranjang</span>
                            </button>
                            <button type="submit" id="buyNowButton"
                                    formaction="{{ route('cart.buy-now', $product->id) }}"
                                    class="flex-1 py-4 px-6 rounded-2xl font-bold text-sm bg-white hover:bg-[#F7F8FA] text-[#344054] border border-[#111827] shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                                <span>Beli Langsung</span>
                            </button>
                        @else
                            <!-- Jika Belum Login: Arahkan ke Login -->
                            <a href="{{ route('login') }}" 
                               class="flex-1 py-4 px-6 rounded-2xl font-bold text-sm bg-[#111827] hover:bg-[#344054] text-white shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 text-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013 3v1"/></svg>
                                <span>Masuk untuk Memesan Produk</span>
                            </a>
                        @endauth
                    @endif
                </div>

                @guest
                    <p class="text-[11px] text-amber-800 bg-amber-50/80 p-3 rounded-xl border border-amber-200">
                        🔒 <strong>Perhatian:</strong> Fitur keranjang dan pemesanan hanya dapat diakses setelah login. Silakan <a href="{{ route('login') }}" class="underline font-bold text-[#344054]">Masuk</a> atau <a href="{{ route('register') }}" class="underline font-bold text-[#344054]">Daftar Akun Baru</a> secara gratis.
                    </p>
                @endguest
            </form>

            <!-- Bagikan Produk ke Komunitas / Grup (WhatsApp, Telegram, Instagram, Salin Link) -->
            <div class="p-4 rounded-2xl bg-white border border-gray-100 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-700">Bagikan Produk Ini</p>
                    <p class="text-[11px] text-gray-500">Ajak komunitas atau pelanggan Anda dengan membagikan link produk ini.</p>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <!-- WhatsApp -->
                    <a href="{{ $shareWhatsAppUrl }}" target="_blank" rel="noopener noreferrer"
                       title="Bagikan ke WhatsApp" aria-label="Bagikan ke WhatsApp"
                       class="w-9 h-9 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white flex items-center justify-center shadow-2xs transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                        </svg>
                    </a>

                    <!-- Telegram -->
                    <a href="{{ $shareTelegramUrl }}" target="_blank" rel="noopener noreferrer"
                       title="Bagikan ke Telegram" aria-label="Bagikan ke Telegram"
                       class="w-9 h-9 rounded-full bg-[#229ED9] hover:bg-[#1D8BC4] text-white flex items-center justify-center shadow-2xs transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z" />
                        </svg>
                    </a>

                    <!-- Instagram -->
                    <button type="button" id="instagramShareButton" onclick="shareToInstagram()"
                            title="Bagikan ke Instagram" aria-label="Bagikan ke Instagram"
                            class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#F58529] via-[#DD2A7B] to-[#8134AF] hover:opacity-90 text-white flex items-center justify-center shadow-2xs transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.069-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                        </svg>
                    </button>

                    <!-- Salin Link -->
                    <button type="button" id="copyShareButton" onclick="copyShareLink()"
                            title="Salin link produk" aria-label="Salin link produk"
                            class="w-9 h-9 rounded-full bg-[#F7F8FA] hover:bg-[#F7F8FA] text-[#344054] border border-[#E5E7EB]/60 flex items-center justify-center shadow-2xs transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Deskripsi Produk -->
            <div class="pt-6 border-t border-gray-100 space-y-3">
                <h3 class="font-serif text-lg font-bold text-gray-900 flex items-center gap-2">
                    <span>📖</span> Deskripsi Produk
                </h3>
                <div class="rich-text text-xs sm:text-sm leading-relaxed p-5 rounded-2xl bg-[#F7F8FA]/40 border border-gray-100">
                    @if(strip_tags($product->description) === $product->description)
                        {!! nl2br(e($product->description)) !!}
                    @else
                        {!! $product->description !!}
                    @endif
                </div>
            </div>

        </div>

    </div>

    <!-- Produk Terkait -->
    @if($relatedProducts->count() > 0)
        <div class="pt-12 border-t border-gray-100 space-y-6">
            <div class="flex items-center justify-between">
                <h3 class="font-serif text-xl sm:text-2xl font-bold text-gray-900">Koleksi Terkait Lainnya</h3>
                <a href="{{ route('catalog.index', ['category' => $product->category?->slug]) }}" class="text-xs font-bold text-[#344054] hover:underline flex items-center gap-1">
                    Lihat Semua
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6">
                @foreach($relatedProducts as $rel)
                    <a href="{{ route('product.show', $rel->slug) }}" class="group bg-white rounded-2xl border border-gray-100 overflow-hidden shadow-2xs hover:shadow-md transition">
                        <div class="aspect-[4/5] bg-[#F7F8FA] overflow-hidden">
                            <img src="{{ $rel->primary_image_url }}" alt="{{ $rel->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-3">
                            <p class="text-[10px] text-gray-400 uppercase font-semibold">{{ $rel->category?->name }}</p>
                            <h4 class="font-bold text-xs text-gray-900 group-hover:text-[#344054] transition truncate mt-0.5">{{ $rel->name }}</h4>
                            @php($relatedPriceRange = $rel->getPriceRangeForUser(auth()->user()))
                            <p class="font-bold text-xs text-[#344054] mt-1">
                                Rp {{ number_format($relatedPriceRange['min'], 0, ',', '.') }}
                                @if($relatedPriceRange['max'] > $relatedPriceRange['min'])
                                    - Rp {{ number_format($relatedPriceRange['max'], 0, ',', '.') }}
                                @endif
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>

<script>
    // Data variasi dari backend
    const productVariants = @json($variantsData);
    const productPriceQuotes = @json($productPriceQuotes);
    const productType = @json($product->type);
    const isPreOrderClosed = @json($product->isPreOrderClosed());
    const productImages = @json($imageUrls);

    let selectedColor = null;
    let selectedSize = null;
    let currentImageIndex = 0;

    // Inisialisasi pilihan variasi awal
    document.addEventListener('DOMContentLoaded', function () {
        const quantityInput = document.getElementById('quantityInput');
        if (quantityInput) {
            quantityInput.addEventListener('input', updateVariantDetails);
            quantityInput.addEventListener('change', updateVariantDetails);
        }

        if (!productVariants || productVariants.length === 0) return;

        // Pilih warna pertama sebagai default
        selectedColor = productVariants[0].color;
        
        // Render tombol ukuran untuk warna yang aktif
        renderColorButtons();
        renderSizeButtons();
        
        // Pilih ukuran pertama yang tersedia untuk warna tersebut
        const availableSizes = getSizesForColor(selectedColor);
        if (availableSizes.length > 0) {
            selectSize(availableSizes[0].size);
        } else {
            updateVariantDetails();
        }
    });

    function switchProductImage(url, button, index) {
        const main = document.getElementById('mainProductImage');
        if (main) main.src = url;

        if (typeof index === 'number') {
            currentImageIndex = index;
        } else if (button && button.dataset.index) {
            currentImageIndex = parseInt(button.dataset.index) || 0;
        } else {
            const foundIndex = productImages.indexOf(url);
            if (foundIndex !== -1) currentImageIndex = foundIndex;
        }

        // Update Counter Badge
        const counter = document.getElementById('imageCounterBadge');
        if (counter && productImages.length > 0) {
            counter.textContent = (currentImageIndex + 1) + ' / ' + productImages.length;
        }

        // Update Thumbnails Active Class & Auto Scroll
        document.querySelectorAll('.thumbnail-btn').forEach((btn, idx) => {
            const isActive = idx === currentImageIndex;
            if (isActive) {
                btn.className = 'shrink-0 w-14 h-18 sm:w-16 sm:h-20 rounded-xl overflow-hidden border-2 transition-all focus:outline-none bg-gray-50 cursor-pointer border-[#111827] ring-2 ring-[#111827]/30 scale-105 shadow-xs thumbnail-btn';
                btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            } else {
                btn.className = 'shrink-0 w-14 h-18 sm:w-16 sm:h-20 rounded-xl overflow-hidden border-2 transition-all focus:outline-none bg-gray-50 cursor-pointer border-transparent opacity-70 hover:opacity-100 hover:border-gray-300 thumbnail-btn';
            }
        });
    }

    function prevProductImage() {
        if (!productImages || productImages.length <= 1) return;
        currentImageIndex = (currentImageIndex - 1 + productImages.length) % productImages.length;
        switchProductImage(productImages[currentImageIndex], null, currentImageIndex);
    }

    function nextProductImage() {
        if (!productImages || productImages.length <= 1) return;
        currentImageIndex = (currentImageIndex + 1) % productImages.length;
        switchProductImage(productImages[currentImageIndex], null, currentImageIndex);
    }

    // Touch swipe support on main image for mobile
    (function initImageTouchSwipe() {
        const container = document.getElementById('mainImageContainer');
        if (!container) return;

        let touchStartX = 0;
        let touchEndX = 0;

        container.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        container.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            const diff = touchEndX - touchStartX;
            if (Math.abs(diff) > 40) {
                if (diff < 0) {
                    nextProductImage();
                } else {
                    prevProductImage();
                }
            }
        }, { passive: true });
    })();

    function getSizesForColor(color) {
        return productVariants.filter(v => v.color.toLowerCase() === color.toLowerCase());
    }

    function selectColor(color) {
        selectedColor = color;
        renderColorButtons();
        renderSizeButtons();

        // Cek apakah ukuran yang sebelumnya dipilih masih tersedia di warna baru ini
        const availableSizes = getSizesForColor(color);
        const exists = availableSizes.some(v => v.size.toLowerCase() === (selectedSize || '').toLowerCase());
        
        if (exists) {
            updateVariantDetails();
        } else if (availableSizes.length > 0) {
            selectSize(availableSizes[0].size);
        } else {
            updateVariantDetails();
        }
    }

    function selectSize(size) {
        selectedSize = size;
        renderSizeButtons();
        updateVariantDetails();
    }

    function renderColorButtons() {
        const colorLabel = document.getElementById('selectedColorLabel');
        if (colorLabel) colorLabel.textContent = selectedColor || '-';

        document.querySelectorAll('.color-pill-btn').forEach(btn => {
            const color = btn.dataset.color;
            const isActive = color.toLowerCase() === (selectedColor || '').toLowerCase();

            if (isActive) {
                btn.className = 'px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition border cursor-pointer color-pill-btn bg-[#111827] text-white border-[#111827] shadow-xs';
            } else {
                btn.className = 'px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition border cursor-pointer color-pill-btn bg-white text-gray-700 border-gray-200 hover:border-[#111827] hover:text-[#111827]';
            }
        });
    }

    function renderSizeButtons() {
        const container = document.getElementById('sizeListContainer');
        if (!container) return;

        const sizes = getSizesForColor(selectedColor || '');
        const sizeLabel = document.getElementById('selectedSizeLabel');
        if (sizeLabel) sizeLabel.textContent = selectedSize || '-';

        container.innerHTML = '';

        sizes.forEach(v => {
            const isActive = v.size.toLowerCase() === (selectedSize || '').toLowerCase();
            const isOutOfStock = productType === 'ready_stock' && v.stock <= 0;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.size = v.size;
            btn.onclick = () => selectSize(v.size);

            let classes = 'min-w-[48px] px-3.5 py-2 rounded-xl text-xs sm:text-sm transition border flex items-center justify-center gap-1.5 ';

            if (isActive) {
                classes += 'bg-gray-900 text-white font-bold border-gray-900 shadow-xs ring-2 ring-gray-900/10';
            } else if (isOutOfStock) {
                classes += 'bg-gray-50 text-gray-400 border-gray-200 line-through cursor-pointer opacity-60';
            } else {
                classes += 'bg-white text-gray-800 font-semibold border-gray-200 hover:border-[#111827] hover:text-[#111827]';
            }

            btn.className = classes;

            // Konten teks ukuran
            let content = v.size;
            if (isOutOfStock) {
                content += ' <span class="text-[10px] font-normal no-underline">(Habis)</span>';
            }
            btn.innerHTML = content;

            container.appendChild(btn);
        });
    }

    function updateVariantDetails() {
        const variant = productVariants.find(v => 
            v.color.toLowerCase() === (selectedColor || '').toLowerCase() &&
            v.size.toLowerCase() === (selectedSize || '').toLowerCase()
        );

        const hiddenInput = document.getElementById('selectedVariantId');
        const priceEl = document.getElementById('displayPrice');
        const origPriceEl = document.getElementById('displayOriginalPrice');
        const eventBadge = document.getElementById('displayEventBadge');
        const priceTierEl = document.getElementById('displayPriceTier');
        const quantity = Math.max(1, parseInt(document.getElementById('quantityInput')?.value || '1', 10));
        const quantityTier = quantity >= 20 ? 20 : quantity >= 5 ? 5 : 1;
        const priceQuote = variant
            ? variant.price_quotes[quantityTier]
            : productPriceQuotes[quantityTier];
        const stockCountText = document.getElementById('stockCountText');
        const stockStatusBadge = document.getElementById('stockStatusBadge');
        const addToCartBtn = document.getElementById('addToCartButton');
        const addToCartLabel = document.getElementById('addToCartLabel');
        const buyNowBtn = document.getElementById('buyNowButton');
        const sizePriceNote = document.getElementById('sizePriceNote');

        if (!variant) {
            if (hiddenInput) hiddenInput.value = '';
            if (productVariants.length === 0 && priceQuote) {
                if (priceEl) priceEl.textContent = 'Rp ' + Math.round(priceQuote.unit_price).toLocaleString('id-ID');
                if (priceTierEl) priceTierEl.textContent = priceQuote.price_label;
            }
            if (productVariants.length > 0) {
                if (addToCartBtn) addToCartBtn.disabled = true;
                if (buyNowBtn) buyNowBtn.disabled = true;
            }
            return;
        }

        // 1. Update ID di input hidden
        if (hiddenInput) hiddenInput.value = variant.id;

        // 2. Update Harga
        if (priceEl) {
            priceEl.textContent = 'Rp ' + Math.round(priceQuote.unit_price).toLocaleString('id-ID');
        }

        if (priceTierEl) {
            priceTierEl.textContent = priceQuote.price_label;
        }

        if (origPriceEl) {
            if (variant.has_event_discount) {
                origPriceEl.textContent = 'Rp ' + Math.round(variant.original_price).toLocaleString('id-ID');
                origPriceEl.classList.remove('hidden');
            } else {
                origPriceEl.classList.add('hidden');
            }
        }

        if (eventBadge) {
            if (variant.has_event_discount) {
                eventBadge.textContent = 'Event -' + variant.event_percent + '%';
                eventBadge.classList.remove('hidden');
            } else {
                eventBadge.classList.add('hidden');
            }
        }

        // 3. Catatan perbedaan harga variasi bila ada
        if (sizePriceNote) {
            sizePriceNote.textContent = 'Rp ' + Math.round(priceQuote.unit_price).toLocaleString('id-ID');
        }

        // 4. Update Stok & Tombol Beli
        if (productType === 'pre_order') {
            if (stockCountText) stockCountText.textContent = 'Pre-Order Terbuka';
            if (stockStatusBadge) {
                stockStatusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200';
                stockStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span><span>Pre-Order Terbuka</span>';
            }
            if (addToCartBtn && !isPreOrderClosed) {
                addToCartBtn.disabled = false;
                if (addToCartLabel) addToCartLabel.textContent = 'Masukkan ke Keranjang';
            }
            if (buyNowBtn) buyNowBtn.disabled = isPreOrderClosed;
        } else {
            // Ready stock
            const isAvailable = variant.stock > 0;
            if (buyNowBtn) buyNowBtn.disabled = !isAvailable;
            if (stockStatusBadge) {
                if (isAvailable) {
                    stockStatusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200';
                    stockStatusBadge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>Stok: ${variant.stock} pcs</span>`;
                } else {
                    stockStatusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200';
                    stockStatusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span><span>Stok Habis</span>';
                }
            }

            if (addToCartBtn) {
                if (isAvailable) {
                    addToCartBtn.disabled = false;
                    if (addToCartLabel) addToCartLabel.textContent = 'Masukkan ke Keranjang';
                } else {
                    addToCartBtn.disabled = true;
                    if (addToCartLabel) addToCartLabel.textContent = 'Stok Variasi Habis';
                }
            }
        }
    }

    function incrementQty() {
        const input = document.getElementById('quantityInput');
        if (!input) return;
        const current = parseInt(input.value) || 1;
        input.value = current + 1;
        updateVariantDetails();
    }

    function decrementQty() {
        const input = document.getElementById('quantityInput');
        if (!input) return;
        const current = parseInt(input.value) || 1;
        if (current > 1) {
            input.value = current - 1;
            updateVariantDetails();
        }
    }

    /**
     * Salin teks ke clipboard (Clipboard API + Fallback)
     */
    function copyTextToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise((resolve, reject) => {
            const helper = document.createElement('textarea');
            helper.value = text;
            helper.setAttribute('readonly', '');
            helper.style.position = 'fixed';
            helper.style.opacity = '0';
            document.body.appendChild(helper);
            helper.select();

            const copied = document.execCommand('copy');
            document.body.removeChild(helper);

            copied ? resolve() : reject(new Error('Browser tidak mendukung penyalinan otomatis.'));
        });
    }

    async function copyShareLink(successMessage) {
        try {
            await copyTextToClipboard(@json($shareUrl));
            showToast(successMessage || 'Link produk berhasil disalin. Tempel (paste) di mana pun Anda ingin membagikannya.');
            flashCopyShareButton();
            return true;
        } catch (error) {
            showToast('Gagal menyalin otomatis. Salin manual: ' + @json($shareUrl), 'error');
            return false;
        }
    }

    async function shareToInstagram() {
        await copyShareLink('Link sudah disalin! Tempel (paste) link ini di Instagram Stories, Reels, atau chat grup Anda.');
        window.open('https://www.instagram.com/', '_blank', 'noopener');
    }

    function flashCopyShareButton() {
        const button = document.getElementById('copyShareButton');
        if (!button) return;

        button.style.backgroundColor = '#059669';
        button.style.borderColor = '#059669';
        button.style.color = '#ffffff';

        setTimeout(() => {
            button.style.backgroundColor = '';
            button.style.borderColor = '';
            button.style.color = '';
        }, 2000);
    }

    function updateCartBadge(count) {
        const badge = document.getElementById('cartCountBadge');
        if (!badge || typeof count !== 'number') return;
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }

    // AJAX Form Add to Cart
    (function () {
        const form = document.getElementById('orderForm');
        if (!form || !window.fetch) return;

        const button = document.getElementById('addToCartButton');
        const label = document.getElementById('addToCartLabel');
        const defaultLabel = label ? label.textContent.trim() : '';
        let busy = false;

        form.addEventListener('submit', async (event) => {
            if (event.submitter?.id === 'buyNowButton') return;

            if (busy) return;

            event.preventDefault();
            busy = true;

            if (button) button.disabled = true;
            if (label) label.textContent = 'Menambahkan…';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const firstError = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
                    showToast(firstError || payload.message || 'Gagal menambahkan ke keranjang. Coba lagi ya.', 'error');
                    return;
                }

                showToast(payload.message || 'Produk berhasil ditambahkan ke keranjang.');
                updateCartBadge(payload.cart_count);

                if (label) {
                    label.textContent = '✓ Masuk Keranjang';
                    setTimeout(() => { label.textContent = defaultLabel; }, 1600);
                }
            } catch (error) {
                showToast('Koneksi terputus. Coba lagi ya.', 'error');
            } finally {
                busy = false;
                if (button) button.disabled = false;
                if (label && label.textContent === 'Menambahkan…') {
                    label.textContent = defaultLabel;
                }
            }
        });
    })();
</script>
@endsection
