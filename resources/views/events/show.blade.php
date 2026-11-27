@extends('layouts.app', ['title' => $event->name . ' | Maelani Collection'])

@section('content')
<div class="space-y-10 sm:space-y-12">

    <!-- Event Hero Banner -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-3xl border border-[#E5E7EB] shadow-xl">
            <div class="absolute inset-0 bg-gradient-to-br from-[#111827] via-[#344054] to-[#6E6114]"></div>
            @if($event->banner_image)
                <img src="{{ asset('storage/' . $event->banner_image) }}" alt=""
                     class="absolute inset-0 w-full h-full object-cover opacity-20">
            @endif

            <div class="relative p-6 sm:p-10 space-y-5 text-white">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-xs font-bold tracking-wide">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-300 animate-pulse"></span>
                    EVENT SPESIAL
                </span>

                <h1 class="font-serif text-2xl sm:text-5xl font-bold leading-tight">
                    {{ $event->name }}
                </h1>

                @if($event->description)
                    <p class="text-sm sm:text-base text-white/80 max-w-2xl leading-relaxed">
                        {{ $event->description }}
                    </p>
                @endif

                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="px-3 py-1.5 rounded-full bg-white/15 border border-white/25">
                        📅 {{ $event->starts_at->format('d M Y') }} — {{ $event->ends_at->format('d M Y') }} WIB
                    </span>
                    <span class="px-3 py-1.5 rounded-full bg-white/15 border border-white/25">
                        🛍️ {{ $products->count() }} Produk Pilihan
                    </span>
                </div>

                @include('events.partials.countdown', ['target' => $event->ends_at])

                <a href="{{ route('catalog.index') }}"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white text-[#344054] hover:bg-[#F7F8FA] font-bold text-sm shadow-md transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                    <span>Lihat Katalog Lengkap</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Produk Pilihan Event -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="text-center max-w-xl mx-auto">
            <span class="text-xs font-bold uppercase tracking-wider text-[#344054]">Produk Pilihan Event</span>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900 mt-1">Khusus Selama Event Berlangsung</h2>
            <p class="text-sm text-gray-500 mt-2">
                Harga spesial otomatis berlaku untuk semua pembeli saat checkout — tanpa kode promo.
            </p>
        </div>

        @if($products->isEmpty())
            <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-gray-100 p-8">
                <img src="{{ asset('images/logo.png') }}" alt="Empty" class="h-16 w-auto mx-auto opacity-40 mb-3">
                <h4 class="font-bold text-gray-700 text-sm">Belum Ada Produk di Event Ini</h4>
                <p class="text-xs text-gray-400 mt-1">Produk pilihan sedang disiapkan. Silakan cek katalog untuk belanja sekarang.</p>
                <a href="{{ route('catalog.index') }}" class="inline-block mt-4 px-4 py-2 rounded-xl text-xs font-semibold bg-[#111827] text-white">Buka Katalog</a>
            </div>
        @else
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach($products as $product)
                    @include('events.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @endif
    </section>

</div>
@endsection
