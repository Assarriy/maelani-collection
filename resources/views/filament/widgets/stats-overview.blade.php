<x-filament-widgets::widget>
    @php
        $cardStyles = [
            'amber' => [
                'icon' => 'bg-amber-100 text-amber-700',
                'accent' => 'bg-amber-500',
                'value' => 'text-amber-950',
            ],
            'blue' => [
                'icon' => 'bg-blue-100 text-blue-700',
                'accent' => 'bg-blue-500',
                'value' => 'text-blue-950',
            ],
            'green' => [
                'icon' => 'bg-emerald-100 text-emerald-700',
                'accent' => 'bg-emerald-500',
                'value' => 'text-emerald-950',
            ],
            'orange' => [
                'icon' => 'bg-orange-100 text-orange-700',
                'accent' => 'bg-orange-500',
                'value' => 'text-orange-950',
            ],
            'purple' => [
                'icon' => 'bg-purple-100 text-purple-700',
                'accent' => 'bg-purple-500',
                'value' => 'text-purple-950',
            ],
            'indigo' => [
                'icon' => 'bg-indigo-100 text-indigo-700',
                'accent' => 'bg-indigo-500',
                'value' => 'text-indigo-950',
            ],
            'sky' => [
                'icon' => 'bg-sky-100 text-sky-700',
                'accent' => 'bg-sky-500',
                'value' => 'text-sky-950',
            ],
            'cyan' => [
                'icon' => 'bg-cyan-100 text-cyan-700',
                'accent' => 'bg-cyan-500',
                'value' => 'text-cyan-950',
            ],
            'violet' => [
                'icon' => 'bg-violet-100 text-violet-700',
                'accent' => 'bg-violet-500',
                'value' => 'text-violet-950',
            ],
            'fuchsia' => [
                'icon' => 'bg-fuchsia-100 text-fuchsia-700',
                'accent' => 'bg-fuchsia-500',
                'value' => 'text-fuchsia-950',
            ],
            'gray' => [
                'icon' => 'bg-gray-100 text-gray-700',
                'accent' => 'bg-gray-500',
                'value' => 'text-gray-950',
            ],
        ];
    @endphp

    <div class="space-y-10 pb-4">
        <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-gray-950 via-gray-900 to-[#111827] px-6 py-7 shadow-xl sm:px-8 sm:py-9">
            <div class="pointer-events-none absolute -right-16 -top-24 -z-10 h-72 w-72 rounded-full bg-[#C9A227]/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 right-1/3 -z-10 h-56 w-56 rounded-full bg-amber-300/10 blur-3xl"></div>

            <div class="flex flex-col gap-7 xl:flex-row xl:items-end xl:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-amber-100">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        PANEL ADMINISTRATOR
                    </span>
                    <h2 class="mt-4 font-serif text-3xl font-bold tracking-tight text-white sm:text-4xl">Dashboard Maelani Collection</h2>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-gray-300 sm:text-base">
                        Ringkasan bisnis untuk membantu Anda memantau pesanan, pembayaran, katalog, dan pelanggan Maelani Collection.
                    </p>
                </div>

                <div class="w-full rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm xl:w-80">
                    <label for="dashboard-period-type" class="mb-2 block text-xs font-bold uppercase tracking-[0.16em] text-amber-100">
                        Periode Transaksi
                    </label>
                    <select
                        id="dashboard-period-type"
                        wire:model.live="periodType"
                        class="w-full rounded-xl border border-white/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 shadow-sm outline-none transition focus:border-amber-300 focus:ring-4 focus:ring-amber-300/20"
                    >
                        <option value="month">Per Bulan</option>
                        <option value="quarter">Per Kuartal</option>
                        <option value="year">Per Tahun</option>
                    </select>

                    @if ($periodType === 'month')
                        <label for="dashboard-order-month" class="mt-3 mb-2 block text-xs font-semibold text-gray-200">Pilih bulan</label>
                        <input
                            id="dashboard-order-month"
                            type="month"
                            wire:model.live="selectedMonth"
                            value="{{ $selectedMonth }}"
                            max="{{ $maxMonth }}"
                            class="w-full rounded-xl border border-white/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 shadow-sm outline-none transition focus:border-amber-300 focus:ring-4 focus:ring-amber-300/20"
                        >
                    @elseif ($periodType === 'quarter')
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <div>
                                <label for="dashboard-order-quarter" class="mb-2 block text-xs font-semibold text-gray-200">Kuartal</label>
                                <select
                                    id="dashboard-order-quarter"
                                    wire:model.live="selectedQuarter"
                                    class="w-full rounded-xl border border-white/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 shadow-sm outline-none transition focus:border-amber-300 focus:ring-4 focus:ring-amber-300/20"
                                >
                                    <option value="1">Q1 (Jan–Mar)</option>
                                    <option value="2">Q2 (Apr–Jun)</option>
                                    <option value="3">Q3 (Jul–Sep)</option>
                                    <option value="4">Q4 (Okt–Des)</option>
                                </select>
                            </div>
                            <div>
                                <label for="dashboard-order-quarter-year" class="mb-2 block text-xs font-semibold text-gray-200">Tahun</label>
                                <input
                                    id="dashboard-order-quarter-year"
                                    type="number"
                                    wire:model.change="selectedYear"
                                    min="2000"
                                    max="{{ $maxYear }}"
                                    class="w-full rounded-xl border border-white/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 shadow-sm outline-none transition focus:border-amber-300 focus:ring-4 focus:ring-amber-300/20"
                                >
                            </div>
                        </div>
                    @else
                        <label for="dashboard-order-year" class="mt-3 mb-2 block text-xs font-semibold text-gray-200">Pilih tahun</label>
                        <input
                            id="dashboard-order-year"
                            type="number"
                            wire:model.change="selectedYear"
                            min="2000"
                            max="{{ $maxYear }}"
                            class="w-full rounded-xl border border-white/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 shadow-sm outline-none transition focus:border-amber-300 focus:ring-4 focus:ring-amber-300/20"
                        >
                    @endif

                    <p class="mt-2 text-xs leading-5 text-gray-300">Ringkasan pesanan, produk terjual, dan omset mengikuti periode yang dipilih.</p>
                </div>
            </div>
        </header>

        @foreach($orderGroups as $groupIndex => $group)
            <section class="space-y-4">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#f5f0d8] text-sm font-bold text-[#746416]">
                        {{ str_pad($groupIndex + 1, 2, '0', STR_PAD_LEFT) }}
                    </span>
                    <div>
                        <h3 class="text-lg font-bold tracking-tight text-gray-950">{{ $group['heading'] }}</h3>
                        <p class="mt-0.5 text-sm leading-5 text-gray-500">{{ $group['description'] }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($group['cards'] as $card)
                        @php($style = $cardStyles[$card['color']])
                        <article class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-lg sm:p-6">
                            <div class="absolute inset-x-0 top-0 h-1 {{ $style['accent'] }}"></div>
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-600">{{ $card['label'] }}</p>
                                    <p class="mt-3 break-words text-2xl font-bold tracking-tight {{ $style['value'] }} sm:text-3xl">
                                        {{ $card['value'] }}
                                    </p>
                                </div>
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $style['icon'] }}">
                                    @if(str_contains($card['label'], 'Omset'))
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m4-9.5c0-1.38-1.79-2.5-4-2.5s-4 1.12-4 2.5 1.79 2.5 4 2.5 4 1.12 4 2.5-1.79 2.5-4 2.5-4-1.12-4-2.5"/>
                                        </svg>
                                    @elseif(str_contains($card['label'], 'Pesanan'))
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                                        </svg>
                                    @elseif(str_contains($card['label'], 'Produk'))
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 5 9 5 9-5"/>
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.87a4 4 0 0 1 0 7.75"/>
                                        </svg>
                                    @endif
                                </span>
                            </div>
                            <div class="mt-4 flex items-center gap-2 border-t border-gray-100 pt-3">
                                <span class="h-1.5 w-1.5 rounded-full {{ $style['accent'] }}"></span>
                                <p class="text-xs leading-5 text-gray-500">{{ $card['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section class="space-y-4">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 5 9 5 9-5"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-lg font-bold tracking-tight text-gray-950">Ringkasan Produk</h3>
                    <p class="mt-0.5 text-sm leading-5 text-gray-500">Komposisi produk yang saat ini terdaftar di katalog.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($catalogCards as $card)
                    @php($style = $cardStyles[$card['color']])
                    <article class="group relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-lg sm:p-6">
                        <div class="absolute inset-y-0 left-0 w-1 {{ $style['accent'] }}"></div>
                        <div class="flex items-center gap-4 pl-2">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $style['icon'] }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 5 9 5 9-5"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-600">{{ $card['label'] }}</p>
                                <p class="mt-1 text-2xl font-bold tracking-tight {{ $style['value'] }}">{{ $card['value'] }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ $card['description'] }}</p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.87a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-lg font-bold tracking-tight text-gray-950">Ringkasan Pengguna</h3>
                    <p class="mt-0.5 text-sm leading-5 text-gray-500">Jumlah akun berdasarkan tipe pengguna dan administrator.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                @foreach($userCards as $card)
                    @php($style = $cardStyles[$card['color']])
                    <article class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-md sm:p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-gray-600">{{ $card['label'] }}</p>
                            <span class="h-2 w-2 rounded-full {{ $style['accent'] }}"></span>
                        </div>
                        <p class="mt-3 break-words text-xl font-bold tracking-tight {{ $style['value'] }}">{{ $card['value'] }}</p>
                        <p class="mt-1 text-xs leading-5 text-gray-500">{{ $card['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <footer class="flex flex-col gap-1 border-t border-gray-200 pt-4 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between">
            <span>Dashboard Maelani Collection</span>
            <span>Ringkasan transaksi mengikuti periode bulan yang dipilih.</span>
        </footer>
    </div>
</x-filament-widgets::widget>
