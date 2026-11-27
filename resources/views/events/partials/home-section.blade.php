{{-- Section event di homepage: banner + countdown + scroll produk. Dirender hanya saat ada event berlangsung. --}}
@if(! empty($event))
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Event sedang berlangsung">
        <div class="relative overflow-hidden rounded-3xl border border-[#E5E7EB] shadow-xl">
            <div class="absolute inset-0 bg-gradient-to-br from-[#111827] via-[#344054] to-[#6E6114]"></div>
            @if($event->banner_image)
                <img src="{{ asset('storage/' . $event->banner_image) }}" alt=""
                     class="absolute inset-0 w-full h-full object-cover opacity-20">
            @endif

            <div class="relative p-5 sm:p-8 lg:p-10 space-y-6 text-white">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-5">
                    <div class="space-y-3">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-xs font-bold tracking-wide">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-300 animate-pulse"></span>
                            EVENT SPESIAL
                        </span>

                        <h2 class="font-serif text-2xl sm:text-4xl font-bold leading-tight">
                            {{ $event->name }}
                        </h2>

                        @if($event->description)
                            <p class="text-sm text-white/80 max-w-xl leading-relaxed">
                                {{ $event->description }}
                            </p>
                        @endif

                        @include('events.partials.countdown', ['target' => $event->ends_at])
                    </div>

                    <a href="{{ route('event.show', $event->slug) }}"
                       class="inline-flex items-center gap-2 self-start px-5 py-3 rounded-2xl bg-white text-[#344054] hover:bg-[#F7F8FA] font-bold text-sm shadow-md transition">
                        <span>Lihat Semua Produk Event</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </a>
                </div>

                @if($event->products->isEmpty())
                    <p class="text-sm text-white/70">
                        Produk pilihan event sedang disiapkan — cek lagi sebentar lagi, ya.
                    </p>
                @else
                    <div class="flex gap-4 overflow-x-auto pb-2 snap-x snap-mandatory -mx-1 px-1">
                        @foreach($event->products as $product)
                            @include('events.partials.product-card', [
                                'product' => $product,
                                'cardClass' => 'w-44 sm:w-56 shrink-0 snap-start',
                            ])
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
