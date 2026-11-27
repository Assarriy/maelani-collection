<x-filament-panels::page>
    @php
        $allRecaps = $this->recaps;
        $recaps = $this->filteredRecaps;
        $totalAccounts = $allRecaps->count();
        $totalOrders = $allRecaps->sum('order_count');
        $totalPcs = $allRecaps->sum('total_pcs');
        $totalSpent = $allRecaps->sum('total_nominal');
        $monthLabel = \App\Filament\Pages\MonthlyOrderRecap::formatMonth($this->month);
    @endphp

    <div class="space-y-8 pb-4">
        <header class="rounded-xl border border-[#E5E7EB] bg-white px-6 py-6 sm:px-8">

            <div class="flex flex-col gap-7 xl:flex-row xl:items-end xl:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-md border border-[#E5E7EB] bg-[#F7F8FA] px-3 py-1 text-xs font-bold tracking-[0.12em] text-[#344054]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#C9A227]"></span>
                        LAPORAN PELANGGAN
                    </span>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight text-[#111827] sm:text-4xl">
                        Rekap Bulanan Pelanggan
                    </h2>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-[#667085] sm:text-base">
                        Pantau jumlah pesanan, produk, dan nilai belanja setiap pelanggan dalam satu periode.
                    </p>
                    <p class="mt-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-gray-200">
                        <svg class="h-4 w-4 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Z"/>
                        </svg>
                        Periode: {{ $monthLabel }}
                    </p>
                </div>

                <div class="w-full space-y-3 rounded-xl border border-[#E5E7EB] bg-[#F7F8FA] p-4 xl:w-80">
                    <div>
                        <label for="recapMonth" class="mb-2 block text-xs font-bold uppercase tracking-[0.16em] text-amber-100">
                            Periode Transaksi
                        </label>
                        <input
                            id="recapMonth"
                            type="month"
                            wire:model.live="month"
                            value="{{ $this->month }}"
                            max="{{ now()->format('Y-m') }}"
                            class="w-full rounded-xl border border-white/15 bg-white px-3.5 py-2.5 text-sm font-semibold text-gray-900 shadow-sm outline-none transition focus:border-amber-300 focus:ring-4 focus:ring-amber-300/20"
                        >
                    </div>

                    <a
                        href="{{ route('recap.monthly.pdf', ['month' => $this->month]) }}"
                        target="_blank"
                        rel="noopener"
                        title="Unduh rekap bulan ini dalam format PDF"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#C9A227] px-4 py-2.5 text-sm font-bold text-gray-950 shadow-sm transition hover:bg-amber-300 focus:outline-none focus:ring-4 focus:ring-amber-200/30"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v12m0 0 4-4m-4 4-4-4m-3 8h14a2 2 0 0 0 2-2v-2"/>
                        </svg>
                        Unduh Rekap PDF
                    </a>
                </div>
            </div>
        </header>

        <section class="space-y-4" aria-labelledby="recap-summary-heading">
            <div>
                <h3 id="recap-summary-heading" class="text-lg font-bold tracking-tight text-gray-950">Ringkasan Periode</h3>
                <p class="mt-0.5 text-sm leading-5 text-gray-500">Total aktivitas pelanggan pada {{ $monthLabel }}.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg sm:p-6">
                    <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-600">Akun Aktif</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-sky-950">{{ number_format($totalAccounts, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Pelanggan bertransaksi</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-sky-100 text-sky-700">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.87a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </span>
                    </div>
                </article>

                <article class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg sm:p-6">
                    <div class="absolute inset-x-0 top-0 h-1 bg-blue-500"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-600">Jumlah Pesanan</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-blue-950">{{ number_format($totalOrders, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Pesanan dihitung dalam rekap</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-100 text-blue-700">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                            </svg>
                        </span>
                    </div>
                </article>

                <article class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg sm:p-6">
                    <div class="absolute inset-x-0 top-0 h-1 bg-amber-500"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-gray-600">Total Pcs Dipesan</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-amber-950">{{ number_format($totalPcs, 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-gray-500">Jumlah seluruh item</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 5 9 5 9-5"/>
                            </svg>
                        </span>
                    </div>
                </article>

                <article class="relative overflow-hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg sm:p-6">
                    <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-emerald-800">Total Pengeluaran</p>
                            <p class="mt-3 break-words text-2xl font-bold tracking-tight text-emerald-950 sm:text-3xl">
                                Rp {{ number_format($totalSpent, 0, ',', '.') }}
                            </p>
                            <p class="mt-1 text-xs text-emerald-800/75">Akumulasi transaksi tercatat</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v12m4-9.5c0-1.38-1.79-2.5-4-2.5s-4 1.12-4 2.5 1.79 2.5 4 2.5 4 1.12 4 2.5-1.79 2.5-4 2.5-4-1.12-4-2.5"/>
                            </svg>
                        </span>
                    </div>
                </article>
            </div>
        </section>

        <section class="space-y-4" aria-labelledby="recap-customers-heading">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 id="recap-customers-heading" class="text-lg font-bold tracking-tight text-gray-950">Rincian Pelanggan</h3>
                    <p class="mt-0.5 text-sm leading-5 text-gray-500">Diurutkan dari nominal transaksi terbesar.</p>
                </div>
                <div class="flex w-full flex-col gap-2 sm:w-auto sm:min-w-80">
                    <label for="customer-search" class="text-xs font-bold uppercase tracking-[0.12em] text-gray-500">
                        Cari Nama Pelanggan
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-4.34-4.34m1.34-5.66a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                        </svg>
                        <input
                            id="customer-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Ketik nama pelanggan..."
                            autocomplete="off"
                            class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-10 pr-3.5 text-sm text-gray-900 shadow-sm outline-none transition placeholder:text-gray-400 focus:border-[#C9A227] focus:ring-4 focus:ring-[#E5E7EB]/40"
                        >
                    </div>
                </div>
            </div>

            <div class="flex">
                <span class="inline-flex w-fit items-center rounded-full border border-[#E5E7EB] bg-[#F7F8FA] px-3 py-1 text-xs font-semibold text-[#675b15]">
                    @if(trim($this->search) !== '')
                        {{ number_format($recaps->count(), 0, ',', '.') }} dari {{ number_format($totalAccounts, 0, ',', '.') }} akun ditemukan
                    @else
                        {{ number_format($totalAccounts, 0, ',', '.') }} akun
                    @endif
                </span>
            </div>

            @forelse($recaps as $recap)
                <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition duration-200 hover:border-gray-300 hover:shadow-md">
                    <div class="border-b border-gray-100 bg-gradient-to-r from-white to-[#F7F8FA]/70 p-5 sm:p-6">
                        <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#f5f0d8] text-[#746416]">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.87a4 4 0 0 1 0 7.75"/>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="break-words text-base font-bold text-gray-950">{{ $recap['user']->name }}</h4>
                                        <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold capitalize text-amber-800">
                                            {{ ucfirst(str_replace('_', ' ', $recap['user']->role)) }}
                                        </span>
                                    </div>
                                    <p class="mt-1 break-all text-xs text-gray-500">
                                        {{ $recap['user']->email }}@if($recap['user']->phone) <span class="px-1 text-gray-300">·</span>{{ $recap['user']->phone }}@endif
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:flex xl:flex-wrap xl:items-center">
                                <div class="rounded-xl border border-gray-200 bg-white px-3 py-2">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Pesanan</p>
                                    <p class="mt-0.5 text-sm font-bold text-gray-900">{{ number_format($recap['order_count'], 0, ',', '.') }}</p>
                                </div>
                                <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Jumlah</p>
                                    <p class="mt-0.5 text-sm font-bold text-amber-900">{{ number_format($recap['total_pcs'], 0, ',', '.') }} pcs</p>
                                </div>
                                <div class="col-span-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 sm:col-span-1">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Total Belanja</p>
                                    <p class="mt-0.5 text-sm font-bold text-emerald-900">Rp {{ number_format($recap['total_nominal'], 0, ',', '.') }}</p>
                                </div>
                                <a
                                    href="{{ route('recap.monthly.user.pdf', ['user' => $recap['user']->id, 'month' => $this->month]) }}"
                                    target="_blank"
                                    rel="noopener"
                                    title="Unduh rekap PDF akun ini ({{ $monthLabel }})"
                                    class="col-span-2 inline-flex items-center justify-center gap-2 rounded-xl border border-[#E5E7EB] bg-[#F7F8FA] px-3 py-2 text-xs font-bold text-[#675b15] transition hover:bg-[#f3efcf] focus:outline-none focus:ring-4 focus:ring-[#E5E7EB]/40 sm:col-span-3 xl:col-span-1"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 21h10a2 2 0 0 0 2-2V9.414a1 1 0 0 0-.293-.707l-5.414-5.414A1 1 0 0 0 12.586 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Zm5-17v5h5"/>
                                    </svg>
                                    PDF Akun Ini
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6">
                        <p class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-gray-500">Produk yang Dipesan</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($recap['products'] as $productName => $pcs)
                                <span class="inline-flex max-w-full items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-700">
                                    <span class="break-words">{{ $productName }}</span>
                                    <span class="shrink-0 rounded-full bg-[#f5f0d8] px-2 py-0.5 text-[11px] font-bold text-[#746416]">
                                        {{ number_format($pcs, 0, ',', '.') }} pcs
                                    </span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center shadow-sm">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F7F8FA] text-[#344054]">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1Z"/>
                        </svg>
                    </span>
                    @if(trim($this->search) !== '')
                        <h4 class="mt-4 text-base font-bold text-gray-900">Pelanggan Tidak Ditemukan</h4>
                        <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-gray-500">
                            Tidak ada pelanggan dengan nama yang cocok dengan pencarian
                            <strong class="font-semibold text-gray-700">“{{ trim($this->search) }}”</strong>
                            pada periode {{ $monthLabel }}.
                        </p>
                    @else
                        <h4 class="mt-4 text-base font-bold text-gray-900">Belum Ada Pesanan</h4>
                        <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-gray-500">
                            Belum ada pesanan tercatat pada bulan <strong class="font-semibold text-gray-700">{{ $monthLabel }}</strong>.
                            Coba pilih periode bulan lainnya.
                        </p>
                    @endif
                </div>
            @endforelse
        </section>

        <footer class="flex flex-col gap-1 border-t border-gray-200 pt-4 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between">
            <span>Rekap Bulanan Pelanggan Maelani Collection</span>
            <span>Pesanan menunggu konfirmasi/pembayaran dan pesanan dibatalkan tidak dihitung.</span>
        </footer>
    </div>
</x-filament-panels::page>
