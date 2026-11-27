@extends('layouts.app', ['title' => 'Pengiriman & Checkout - Maelani Collection'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900">Pengiriman & Checkout</h1>
            <p class="text-xs text-gray-500 mt-1">Lengkapi alamat pengiriman dan pilih ekspedisi, lalu kirim pesanan ke WhatsApp Admin untuk konfirmasi.</p>
        </div>
        <a href="{{ route('cart.index') }}" class="text-xs font-semibold text-[#344054] hover:underline">&larr; Kembali ke Keranjang</a>
    </div>

    @if($cartItems->isEmpty())
        <div class="bg-white rounded-3xl border border-gray-100 p-12 text-center space-y-4 shadow-xs">
            <div class="w-20 h-20 rounded-full bg-[#F7F8FA] border border-[#E5E7EB] text-[#344054] flex items-center justify-center mx-auto">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            </div>
            <h3 class="font-bold text-gray-800 text-lg">Keranjang Belanja Anda Masih Kosong</h3>
            <p class="text-xs text-gray-500 max-w-sm mx-auto">Jelajahi koleksi pilihan Maelani Collection untuk menambahkan produk favorit Anda.</p>
            <a href="{{ route('home') }}" class="inline-block px-6 py-3 rounded-2xl text-xs font-bold bg-[#111827] hover:bg-[#344054] text-white shadow-sm transition">
                Mulai Belanja Sekarang
            </a>
        </div>
    @else

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Kolom Kiri: Ringkasan Produk yang Dipilih -->
            <div class="lg:col-span-7 space-y-4">

                @if($hasPreOrder)
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
                        <span class="text-lg">⏳</span>
                        <div>
                            <strong class="font-bold">Pesanan Anda Mengandung Produk Pre-Order (PO)</strong>
                            <p class="mt-0.5 text-[11px] leading-relaxed">
                                Setelah Anda menekan tombol pesan ke WhatsApp, Admin akan mengonfirmasi kuota produksi dan memberikan petunjuk pembayaran <strong>Down Payment (DP)</strong> terlebih dahulu.
                            </p>
                        </div>
                    </div>
                @endif

                <div class="bg-white rounded-3xl border border-gray-100 p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h3 class="font-serif text-lg font-bold text-gray-900">Produk yang Dipesan</h3>
                        <span class="text-[11px] font-semibold text-gray-500">{{ $cartItems->count() }} item</span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @foreach($cartItems as $item)
                            <div class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                                <img src="{{ $item->product?->primary_image_url }}" alt="{{ $item->product?->name }}"
                                     class="w-14 h-16 rounded-xl object-cover bg-[#F7F8FA] border border-gray-100 shrink-0">
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-xs text-gray-900 truncate">{{ $item->product?->name }}</p>
                                    <p class="text-[11px] text-gray-500">
                                        {{ $item->productVariant ? ($item->productVariant->color . ' - ' . $item->productVariant->size) : 'Standar' }}
                                    </p>
                                    @if($item->notes)
                                        <p class="text-[11px] text-gray-500 italic mt-0.5">Catatan: {{ $item->notes }}</p>
                                    @endif
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        Harga sebelum diskon pcs: Rp {{ number_format($item->public_unit_price, 0, ',', '.') }} &times; {{ $item->quantity }}
                                    </p>
                                </div>
                                <p class="text-xs font-bold text-[#344054] shrink-0">
                                    Rp {{ number_format($item->public_subtotal, 0, ',', '.') }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#344054] hover:underline">
                        &larr; Ubah pilihan produk di keranjang
                    </a>
                </div>

            </div>

            <!-- Kolom Kanan: Data Pengiriman & Checkout WhatsApp -->
            <div class="lg:col-span-5 space-y-4">
                
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-xs space-y-6">
                    
                    <h3 class="font-serif text-lg font-bold text-gray-900 border-b border-gray-100 pb-3">
                        Rincian & Checkout Pesanan
                    </h3>

                    <!-- Quantity discount information -->
                    <div class="p-3.5 rounded-2xl bg-[#F7F8FA] border border-[#E5E7EB]/60 flex items-center justify-between text-xs">
                        <div>
                            <span class="text-gray-500">Jumlah pcs yang di-checkout:</span>
                            <p class="font-bold text-[#344054]">{{ $quantity }} pcs</p>
                        </div>
                        @if($discountPercentage > 0)
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-600 text-white">
                                Diskon {{ rtrim(rtrim(number_format($discountPercentage, 2, '.', ''), '0'), '.') }}%
                            </span>
                        @else
                            <span class="text-[11px] text-gray-500">Harga normal</span>
                        @endif
                    </div>

                    <!-- Form Data Pengiriman -->
                    <form action="{{ route('cart.checkout') }}" method="POST" id="checkoutForm" class="space-y-4">
                        @csrf

                        @foreach($selectedItemIds as $selectedItemId)
                            <input type="hidden" name="items[]" value="{{ $selectedItemId }}">
                        @endforeach

                        <div>
                            <label for="customer_name" class="block text-xs font-semibold text-gray-700 mb-1">Nama Penerima *</label>
                            <input type="text" name="customer_name" id="customer_name" value="{{ old('customer_name', $user->name) }}" required
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                            @error('customer_name')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="customer_phone" class="block text-xs font-semibold text-gray-700 mb-1">Nomor WhatsApp Penerima *</label>
                            <input type="tel" name="customer_phone" id="customer_phone" value="{{ old('customer_phone', $user->phone) }}" required placeholder="Contoh: 081234567890"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                            @error('customer_phone')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div id="singleAddressWrapper">
                            <label for="customer_address" class="block text-xs font-semibold text-gray-700 mb-1">Alamat Lengkap Pengiriman *</label>
                            <textarea name="customer_address" id="customer_address" rows="3" required placeholder="{{ $shippingEnabled ? 'Jalan, No. Rumah, RT/RW, Kode Pos' : 'Jalan, No. Rumah, RT/RW, Kelurahan, Kecamatan, Kota, Kode Pos' }}"
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">{{ old('customer_address', ($user->address_detail ?: $user->address)) }}</textarea>
                            @error('customer_address')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror

                            @if($shippingEnabled)
                                <div class="mt-3 rounded-2xl border border-[#E5E7EB]/60 bg-[#F7F8FA] p-3.5 space-y-3" data-location-group>
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-gray-800">Lokasi Pengiriman</p>
                                        <span class="text-[10px] text-gray-400">Wajib untuk J&amp;T/POS; kelurahan opsional</span>
                                    </div>

                                    @include('cart.partials.location-fields', [
                                        'idPrefix' => 'single',
                                        'provinceName' => '',
                                        'cityName' => '',
                                        'districtName' => 'district_id',
                                        'subdistrictName' => 'subdistrict_id',
                                    ])

                                    <input type="hidden" name="destination_label" id="singleDestinationLabel" data-location-label value="{{ old('destination_label') }}">
                                    @error('district_id')
                                        <p class="text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                        </div>

                        <!-- Opsi Kirim ke Beberapa Alamat (kebutuhan reseller/agen) -->
                        <div class="rounded-2xl border border-[#E5E7EB]/60 bg-[#F7F8FA] p-3.5 space-y-3">
                            <label for="splitShipments" class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" name="split_shipments" id="splitShipments" value="1"
                                       @checked(old('split_shipments'))
                                       class="mt-0.5 w-4 h-4 rounded border-gray-300 text-[#111827] focus:ring-[#111827]">
                                <span>
                                    <span class="block text-xs font-bold text-gray-800">Kirim ke beberapa alamat berbeda</span>
                                    <span class="block text-[11px] text-gray-500">Aktifkan bila pesanan ini harus dibagi ke beberapa tujuan, misal 10 pcs ke alamat A, 15 pcs ke alamat B, dst.</span>
                                </span>
                            </label>

                            <div id="splitShipmentPanel" class="hidden space-y-3">
                                <div class="rounded-2xl bg-white border border-gray-200 p-3 space-y-1.5">
                                    <p class="text-[11px] font-bold text-gray-700">Sisa yang belum dibagi:</p>
                                    @foreach($cartItems as $item)
                                        <div class="flex items-center justify-between gap-3 text-[11px] text-gray-600">
                                            <span class="min-w-0 truncate">
                                                {{ $item->product?->name }} x{{ $item->quantity }}
                                            </span>
                                            <span id="remaining-{{ $item->id }}" class="shrink-0 font-bold text-red-600">{{ $item->quantity }} pcs</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div id="destinationRows" class="space-y-3">
                                    @php
                                        $destinationRows = old('destinations', [
                                            ['recipient_name' => '', 'phone' => '', 'address' => '', 'quantities' => []],
                                            ['recipient_name' => '', 'phone' => '', 'address' => '', 'quantities' => []],
                                        ]);
                                    @endphp

                                    @foreach($destinationRows as $index => $destination)
                                        @include('cart.partials.destination-row', [
                                            'index' => $index,
                                            'destination' => $destination,
                                            'cartItems' => $cartItems,
                                        ])
                                    @endforeach
                                </div>

                                <button type="button" id="addDestination"
                                        class="w-full py-2.5 rounded-xl border border-dashed border-[#111827]/60 text-[11px] font-bold text-[#344054] hover:bg-white transition">
                                    + Tambah Tujuan Pengiriman
                                </button>

                                <p id="splitShipmentWarning" class="hidden text-[11px] text-red-600 bg-red-50 border border-red-200 rounded-xl px-3 py-2">
                                    Total pembagian tiap produk harus sama persis dengan jumlah di keranjang sebelum pesanan dikirim.
                                </p>
                            </div>
                        </div>

                        <!-- Opsi Kirim sebagai Dropshipper -->
                        <div class="rounded-2xl border border-[#E5E7EB]/60 bg-[#F7F8FA] p-3.5 space-y-3">
                            <label for="isDropship" class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" name="is_dropship" id="isDropship" value="1"
                                       @checked(old('is_dropship'))
                                       class="mt-0.5 w-4 h-4 rounded border-gray-300 text-[#111827] focus:ring-[#111827]">
                                <span>
                                    <span class="block text-xs font-bold text-gray-800">Kirim sebagai Dropshipper</span>
                                    <span class="block text-[11px] text-gray-500">
                                        Paket dikirim atas nama Anda sebagai dropshipper. Dikenakan biaya tambahan
                                        <strong>Rp {{ number_format($dropshipFee, 0, ',', '.') }}</strong> per pesanan.
                                    </span>
                                </span>
                            </label>

                            <div id="dropshipPanel" class="{{ old('is_dropship') ? '' : 'hidden' }} space-y-3">
                                <div>
                                    <label for="dropshipper_name" class="block text-xs font-semibold text-gray-700 mb-1">Nama Dropshipper *</label>
                                    <input type="text" name="dropshipper_name" id="dropshipper_name"
                                           value="{{ old('dropshipper_name') }}" placeholder="Nama yang dicantumkan sebagai pengirim"
                                           @if(old('is_dropship')) required @endif
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                                    @error('dropshipper_name')
                                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="dropshipper_phone" class="block text-xs font-semibold text-gray-700 mb-1">Nomor HP Dropshipper *</label>
                                    <input type="tel" name="dropshipper_phone" id="dropshipper_phone"
                                           value="{{ old('dropshipper_phone') }}" placeholder="Contoh: 081234567890"
                                           @if(old('is_dropship')) required @endif
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                                    @error('dropshipper_phone')
                                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <p class="text-[11px] leading-relaxed rounded-xl bg-white border border-[#E5E7EB]/60 px-3 py-2 text-[#344054]">
                                    Biaya layanan dropship <strong>Rp {{ number_format($dropshipFee, 0, ',', '.') }}</strong> otomatis ditambahkan ke estimasi total bayar.
                                    Nama dan nomor HP di atas akan dicantumkan sebagai pengirim paket.
                                </p>
                            </div>
                        </div>

                        @error('destinations')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @error('destinations.*.quantities')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @error('destinations.*.recipient_name')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @error('destinations.*.address')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @php
                            $destinationDistrictErrors = collect($errors->keys())
                                ->filter(fn (string $key) => str_ends_with($key, '.district_id'))
                                ->flatMap(fn (string $key) => $errors->get($key));
                        @endphp
                        @if($destinationDistrictErrors->isNotEmpty())
                            <p class="text-xs text-red-600">{{ $destinationDistrictErrors->first() }}</p>
                        @endif

                        <!-- Ekspedisi & Estimasi Ongkir (wajib sebelum pesanan dikonfirmasi ke admin) -->
                        <div class="rounded-2xl border border-[#E5E7EB]/60 bg-[#F7F8FA] p-3.5 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs font-bold text-gray-800">Ekspedisi Pengiriman *</p>
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-white border border-[#E5E7EB]/60 text-[#344054]">
                                    {{ $shippingEnabled ? 'Estimasi Realtime' : 'Ongkir dihitung Admin' }}
                                </span>
                            </div>

                            <p class="text-[11px] text-gray-500 leading-relaxed">
                                Pilih ekspedisi di bawah ini untuk melihat estimasi ongkir ke alamat tujuan.
                                Untuk <strong>SPX, Indah Cargo, Baraka &amp; Opsional/Lainnya</strong>, tarif ongkir dikonfirmasi Admin via WhatsApp.
                            </p>

                            <div class="grid grid-cols-2 gap-2.5" id="courierCards">
                                @foreach($couriers as $code => $label)
                                    @php($isManualCourier = \App\Services\RajaOngkirClient::isManualCourier($code))
                                    <label data-courier-card="{{ $code }}"
                                           @if($isManualCourier) data-manual-courier="1" @endif
                                           class="relative flex cursor-pointer flex-col gap-1.5 rounded-2xl border bg-white px-3 py-3 transition hover:border-[#111827] {{ old('courier') === $code ? 'border-[#111827] ring-1 ring-[#111827]' : 'border-[#E5E7EB]/60' }}">
                                        <input type="radio" name="courier" value="{{ $code }}" @checked(old('courier') === $code) class="sr-only">
                                        <span class="text-xs font-bold text-gray-800 flex items-center gap-1.5" data-courier-name>
                                            {{ $label }}
                                            @if($isManualCourier)
                                                <span class="text-[9px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">Via Admin</span>
                                            @endif
                                        </span>
                                        <span class="text-[11px] font-semibold text-gray-400" data-courier-price>{{ $isManualCourier ? 'Ongkir via Admin' : ($shippingEnabled ? 'Pilih tujuan dulu' : 'Ongkir dihitung Admin') }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('courier')
                                <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror

                            <div id="serviceOptions" class="space-y-2 hidden"></div>
                            <p id="estimateStatus" class="hidden text-[11px] leading-relaxed rounded-xl px-3 py-2 border"></p>
                            <input type="hidden" name="shipping_cost" id="shippingCostInput" value="{{ old('shipping_cost') }}">

                            @unless($shippingEnabled)
                                <p class="text-[11px] text-gray-500 leading-relaxed">
                                    Estimasi ongkir akan dihitung oleh Admin saat konfirmasi WhatsApp sesuai tujuan pengiriman.
                                </p>
                            @endunless
                        </div>

                        <div>
                            <label for="order_notes" class="block text-xs font-semibold text-gray-700 mb-1">Catatan Tambahan untuk Admin</label>
                            <input type="text" name="order_notes" id="order_notes" placeholder="Catatan pengiriman, kurir pilihan, dll"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
                        </div>

                        <!-- Ringkasan Biaya -->
                        <div class="pt-4 border-t border-gray-100 space-y-2 text-xs">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal Produk:</span>
                                <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                            </div>
                            @if($discountPercentage > 0)
                                <div class="flex justify-between text-emerald-700 font-semibold">
                                    <span>Diskon {{ $quantity }} pcs ({{ rtrim(rtrim(number_format($discountPercentage, 2, '.', ''), '0'), '.') }}%):</span>
                                    <span>- Rp {{ number_format($discountAmount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div id="dropshipRow" class="flex justify-between text-gray-600 {{ old('is_dropship') ? '' : 'hidden' }}">
                                <span>Biaya Layanan Dropship:</span>
                                <span id="dropshipAmount">Rp {{ number_format($dropshipFee, 0, ',', '.') }}</span>
                            </div>
                            <div id="ongkirRow" class="flex justify-between text-gray-600 hidden">
                                <span>Estimasi Ongkir <span id="ongkirLabel" class="text-gray-400"></span>:</span>
                                <span id="ongkirAmount">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-sm font-bold text-gray-900 pt-2 border-t border-gray-100">
                                <span id="grandTotalLabel">Total Pembayaran:</span>
                                <span class="text-lg text-[#344054]"><span id="grandTotal">Rp {{ number_format($total, 0, ',', '.') }}</span></span>
                            </div>
                        </div>

                        <!-- Tombol Checkout WhatsApp -->
                        <button type="submit" id="checkoutSubmit"
                                class="w-full py-4 px-6 rounded-2xl font-bold text-sm bg-emerald-600 hover:bg-emerald-700 text-white shadow-md hover:shadow-lg transition flex items-center justify-center gap-2">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
                                <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.275.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.158.572 4.186 1.572 5.941l-1.667 6.091 6.273-1.644c1.705.931 3.655 1.464 5.727 1.464 6.627 0 12-5.373 12-12s-5.373-12-12-12z"/>
                            </svg>
                            <span>Pesan via WhatsApp Admin</span>
                        </button>

                        <p class="text-[11px] text-gray-400 text-center leading-normal">
                            Dengan mengklik tombol di atas, pesanan Anda akan tersimpan di sistem dan Anda akan langsung diarahkan ke WhatsApp admin untuk konfirmasi
                            @if($hasPreOrder)
                                <strong>pembayaran DP</strong>.
                            @else
                                <strong>pembayaran lunas</strong>.
                            @endif
                        </p>
                    </form>

                    <template id="destinationTemplate">
                        @include('cart.partials.destination-row', [
                            'index' => '__IDX__',
                            'destination' => [],
                            'cartItems' => $cartItems,
                        ])
                    </template>

                </div>

            </div>

        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const toggle = document.getElementById('splitShipments');
                const panel = document.getElementById('splitShipmentPanel');
                const singleAddressWrapper = document.getElementById('singleAddressWrapper');
                const addressField = document.getElementById('customer_address');
                const rowsContainer = document.getElementById('destinationRows');
                const template = document.getElementById('destinationTemplate');
                const addButton = document.getElementById('addDestination');
                const submitButton = document.getElementById('checkoutSubmit');
                const warning = document.getElementById('splitShipmentWarning');

                if (! toggle || ! rowsContainer || ! template) {
                    return;
                }

                const cartTotals = @json($cartItems->mapWithKeys(fn ($item) => [$item->id => (int) $item->quantity]));
                let nextIndex = rowsContainer.querySelectorAll('[data-destination-row]').length;

                const rowElements = () => rowsContainer.querySelectorAll('[data-destination-row]');

                const renumberRows = () => {
                    rowElements().forEach((row, position) => {
                        const label = row.querySelector('[data-destination-number]');

                        if (label) {
                            label.textContent = position + 1;
                        }
                    });
                };

                const addRow = () => {
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = template.innerHTML.replaceAll('__IDX__', String(nextIndex)).trim();
                    nextIndex++;

                    rowsContainer.appendChild(wrapper.firstElementChild);
                    document.dispatchEvent(new CustomEvent('destination-added'));
                    renumberRows();
                    syncDestinationInputsState();
                    updateRemaining();
                };

                const syncDestinationInputsState = () => {
                    const disabled = ! toggle.checked;

                    rowsContainer.querySelectorAll('input, textarea, select').forEach((input) => {
                        input.disabled = disabled;
                    });

                    if (! disabled) {
                        // Combobox turunan tetap terkunci sampai pilihan induknya terisi.
                        const levels = ['province', 'city', 'district', 'subdistrict'];

                        rowsContainer.querySelectorAll('[data-location-group]').forEach((group) => {
                            levels.forEach((level, position) => {
                                const combobox = group.querySelector('[data-combobox][data-level="' + level + '"]');
                                const text = combobox ? combobox.querySelector('[data-combobox-text]') : null;
                                const parent = position === 0 ? null : group.querySelector('[data-location-' + levels[position - 1] + ']');

                                if (text) {
                                    text.disabled = position > 0 && (! parent || parent.value === '');
                                }
                            });
                        });
                    }
                };

                const updateRemaining = () => {
                    let remainingTotal = 0;

                    Object.entries(cartTotals).forEach(([itemId, orderedQuantity]) => {
                        let allocated = 0;

                        rowsContainer.querySelectorAll('input[data-cart-item="' + itemId + '"]').forEach((input) => {
                            allocated += Math.max(0, parseInt(input.value, 10) || 0);
                        });

                        const remaining = orderedQuantity - allocated;
                        const badge = document.getElementById('remaining-' + itemId);

                        if (badge) {
                            badge.textContent = remaining + ' pcs';
                            badge.classList.toggle('text-red-600', remaining !== 0);
                            badge.classList.toggle('text-emerald-600', remaining === 0);
                        }

                        remainingTotal += Math.abs(remaining);
                    });

                    const isValid = ! toggle.checked || remainingTotal === 0;

                    submitButton.disabled = ! isValid;
                    submitButton.classList.toggle('opacity-50', ! isValid);
                    submitButton.classList.toggle('cursor-not-allowed', ! isValid);
                    warning.classList.toggle('hidden', isValid);
                };

                const applySplitState = () => {
                    const isSplit = toggle.checked;

                    panel.classList.toggle('hidden', ! isSplit);
                    singleAddressWrapper.classList.toggle('hidden', isSplit);
                    addressField.required = ! isSplit;

                    if (isSplit) {
                        while (rowElements().length < 2) {
                            addRow();
                        }
                    }

                    syncDestinationInputsState();
                    updateRemaining();
                };

                toggle.addEventListener('change', applySplitState);
                addButton.addEventListener('click', addRow);
                rowsContainer.addEventListener('input', updateRemaining);

                rowsContainer.addEventListener('click', (event) => {
                    const removeButton = event.target.closest('[data-remove-destination]');

                    if (! removeButton || rowElements().length <= 1) {
                        return;
                    }

                    removeButton.closest('[data-destination-row]').remove();
                    renumberRows();
                    updateRemaining();
                });

                applySplitState();
            });
        </script>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const shippingEnabled = @json($shippingEnabled);
                const form = document.getElementById('checkoutForm');
                const courierCards = document.getElementById('courierCards');
                const serviceOptions = document.getElementById('serviceOptions');
                const estimateStatus = document.getElementById('estimateStatus');
                const shippingCostInput = document.getElementById('shippingCostInput');
                const ongkirRow = document.getElementById('ongkirRow');
                const ongkirLabel = document.getElementById('ongkirLabel');
                const ongkirAmount = document.getElementById('ongkirAmount');
                const grandTotal = document.getElementById('grandTotal');
                const grandTotalLabel = document.getElementById('grandTotalLabel');
                const dropshipToggle = document.getElementById('isDropship');
                const dropshipPanel = document.getElementById('dropshipPanel');
                const dropshipperName = document.getElementById('dropshipper_name');
                const dropshipperPhone = document.getElementById('dropshipper_phone');
                const dropshipRow = document.getElementById('dropshipRow');
                const dropshipAmount = document.getElementById('dropshipAmount');
                const toggle = document.getElementById('splitShipments');
                const rowsContainer = document.getElementById('destinationRows');

                if (! form || ! courierCards) {
                    return;
                }

                const baseTotal = @json((float) $total);
                const dropshipFeeAmount = @json((float) $dropshipFee);
                const csrfToken = form.querySelector('input[name="_token"]').value;
                const oldCourierService = @json(old('courier_service'));
                const courierNames = @json($couriers);
                const manualCouriers = @json(array_keys(\App\Services\RajaOngkirClient::MANUAL_COURIERS));
                const isManualCourier = (code) => manualCouriers.includes(code);
                const urls = {
                    provinces: @json(route('cart.shipping.provinces')),
                    cities: @json(route('cart.shipping.cities', ['provinceId' => '__ID__'])),
                    districts: @json(route('cart.shipping.districts', ['cityId' => '__ID__'])),
                    subdistricts: @json(route('cart.shipping.subdistricts', ['districtId' => '__ID__'])),
                    estimate: @json(route('cart.shipping.estimate')),
                };

                const locationCache = { provinces: null, cities: {}, districts: {}, subdistricts: {} };
                let lastServices = [];
                let lastEstimate = null;
                let lastEstimateKey = null;
                let estimateTimer = null;
                let estimateSequence = 0;

                const selectedCourier = () => (form.querySelector('input[name="courier"]:checked') || {}).value || '';

                const courierLabelFor = (code) => courierNames[code] || String(code || '').toUpperCase();

                const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

                const jsonFetch = async (url, options = {}) => {
                    const response = await fetch(url, {
                        credentials: 'same-origin',
                        ...options,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            ...(options.headers || {}),
                        },
                    });
                    let payload = {};

                    try {
                        payload = await response.json();
                    } catch (error) {
                        payload = {};
                    }

                    return { ok: response.ok, payload };
                };

                const showStatus = (message, tone = 'hint') => {
                    if (! message) {
                        estimateStatus.classList.add('hidden');
                        return;
                    }

                    const tones = {
                        hint: ['bg-amber-50', 'text-amber-800', 'border-amber-200'],
                        error: ['bg-red-50', 'text-red-600', 'border-red-200'],
                        loading: ['bg-white', 'text-gray-500', 'border-gray-200'],
                    };
                    const active = tones[tone] || tones.hint;

                    Object.values(tones).flat().forEach((cls) => estimateStatus.classList.remove(cls));
                    active.forEach((cls) => estimateStatus.classList.add(cls));
                    estimateStatus.textContent = message;
                    estimateStatus.classList.remove('hidden');
                };

                /* ---------- Combobox pencarian wilayah ---------- */

                const comboboxOf = (element) => element.closest('[data-combobox]');
                const textInputOf = (combobox) => combobox.querySelector('[data-combobox-text]');
                const hiddenOf = (combobox) => combobox.querySelector('input[type="hidden"]');

                const renderComboboxList = (combobox, query = '') => {
                    const list = combobox.querySelector('[data-combobox-list]');
                    const items = combobox.__items || [];
                    const needle = String(query).trim().toLowerCase();
                    const matches = needle === ''
                        ? items
                        : items.filter((item) => String(item.name).toLowerCase().includes(needle));
                    const limited = matches.slice(0, 60);

                    list.innerHTML = '';

                    limited.forEach((item) => {
                        const option = document.createElement('li');
                        option.dataset.value = String(item.id);
                        option.dataset.name = item.name;
                        option.className = 'cursor-pointer px-3 py-2 text-xs text-gray-700 truncate hover:bg-[#F7F8FA]';
                        option.textContent = item.name;
                        list.appendChild(option);
                    });

                    if (matches.length > limited.length) {
                        const hint = document.createElement('li');
                        hint.className = 'px-3 py-2 text-[11px] italic text-gray-400';
                        hint.textContent = 'Ketik lebih spesifik… (' + matches.length + ' hasil)';
                        list.appendChild(hint);
                    }

                    if (matches.length === 0) {
                        const empty = document.createElement('li');
                        empty.className = 'px-3 py-2 text-[11px] italic text-gray-400';
                        empty.textContent = 'Tidak ditemukan';
                        list.appendChild(empty);
                    }
                };

                const openCombobox = (combobox) => {
                    const text = textInputOf(combobox);

                    if (! text || text.disabled) {
                        return;
                    }

                    renderComboboxList(combobox, '');
                    combobox.querySelector('[data-combobox-list]').classList.remove('hidden');
                    text.select();
                };

                const closeCombobox = (combobox) => {
                    const list = combobox.querySelector('[data-combobox-list]');

                    if (list) {
                        list.classList.add('hidden');
                    }
                };

                const selectComboboxItem = (combobox, value, name) => {
                    const hidden = hiddenOf(combobox);
                    const text = textInputOf(combobox);

                    hidden.value = value;
                    hidden.dataset.name = name;
                    text.value = name;
                    closeCombobox(combobox);
                    hidden.dispatchEvent(new Event('change', { bubbles: true }));
                };

                const clearCombobox = (combobox, placeholder, locked = true) => {
                    const hidden = hiddenOf(combobox);
                    const text = textInputOf(combobox);

                    combobox.__items = [];
                    hidden.value = '';
                    hidden.dataset.name = '';
                    text.value = '';
                    text.placeholder = placeholder;
                    text.disabled = locked;
                    closeCombobox(combobox);
                };

                const fillCombobox = (combobox, items, placeholder) => {
                    const hidden = hiddenOf(combobox);
                    const text = textInputOf(combobox);

                    combobox.__items = items || [];
                    hidden.value = '';
                    hidden.dataset.name = '';
                    text.value = '';
                    text.placeholder = placeholder;
                    text.disabled = false;
                    closeCombobox(combobox);
                };

                const showChip = (group, text, visible) => {
                    const chip = group.querySelector('[data-location-chip]');
                    const chipText = group.querySelector('[data-chip-text]');

                    if (! chip || ! chipText) {
                        return;
                    }

                    chip.classList.toggle('hidden', ! visible);
                    chip.classList.toggle('flex', visible);
                    chipText.textContent = visible ? text : '';
                };

                const updateLocationLabel = (group) => {
                    if (! group) {
                        return;
                    }

                    const labelField = group.querySelector('[data-location-label]');
                    const subdistrictHidden = group.querySelector('[data-location-subdistrict]');
                    const label = ['subdistrict', 'district', 'city', 'province']
                        .map((level) => group.querySelector('[data-location-' + level + ']'))
                        .filter((hidden) => hidden && hidden.value !== '')
                        .map((hidden) => String(hidden.dataset.name || '').trim())
                        .filter((name) => name !== '')
                        .join(', ');

                    if (labelField) {
                        labelField.value = label;
                    }

                    showChip(group, '✓ ' + label, Boolean(subdistrictHidden && subdistrictHidden.value !== ''));
                };

                const syncChipFromLabel = (group) => {
                    const labelField = group.querySelector('[data-location-label]');
                    const subdistrictHidden = group.querySelector('[data-location-subdistrict]');
                    const label = labelField ? labelField.value : '';

                    showChip(group, '✓ ' + label, Boolean(subdistrictHidden && subdistrictHidden.value !== '') && label !== '');
                };

                const handleProvinceChange = async (provinceHidden) => {
                    const group = provinceHidden.closest('[data-location-group]');
                    const cityCombobox = group.querySelector('[data-combobox][data-level="city"]');
                    const districtCombobox = group.querySelector('[data-combobox][data-level="district"]');
                    const subdistrictCombobox = group.querySelector('[data-combobox][data-level="subdistrict"]');

                    clearCombobox(cityCombobox, 'Pilih provinsi dulu');
                    clearCombobox(districtCombobox, 'Pilih kota dulu');
                    clearCombobox(subdistrictCombobox, 'Pilih kecamatan dulu');
                    updateLocationLabel(group);

                    if (provinceHidden.value !== '') {
                        try {
                            if (! locationCache.provinces) {
                                const { ok, payload } = await jsonFetch(urls.provinces);

                                if (! ok) {
                                    throw new Error(payload.message || 'Gagal memuat data provinsi.');
                                }

                                locationCache.provinces = payload.data || [];
                            }

                            const provinceId = provinceHidden.value;

                            if (! locationCache.cities[provinceId]) {
                                const { ok, payload } = await jsonFetch(urls.cities.replace('__ID__', provinceId));

                                if (! ok) {
                                    throw new Error(payload.message || 'Gagal memuat data kota/kabupaten.');
                                }

                                locationCache.cities[provinceId] = payload.data || [];
                            }

                            fillCombobox(cityCombobox, locationCache.cities[provinceId], 'Ketik untuk cari kota/kabupaten…');
                        } catch (error) {
                            showStatus(error.message, 'error');
                        }
                    }

                    scheduleEstimate();
                };

                const handleCityChange = async (cityHidden) => {
                    const group = cityHidden.closest('[data-location-group]');
                    const districtCombobox = group.querySelector('[data-combobox][data-level="district"]');
                    const subdistrictCombobox = group.querySelector('[data-combobox][data-level="subdistrict"]');

                    clearCombobox(districtCombobox, 'Pilih kota dulu');
                    clearCombobox(subdistrictCombobox, 'Pilih kecamatan dulu');
                    updateLocationLabel(group);

                    if (cityHidden.value !== '') {
                        try {
                            const cityId = cityHidden.value;

                            if (! locationCache.districts[cityId]) {
                                const { ok, payload } = await jsonFetch(urls.districts.replace('__ID__', cityId));

                                if (! ok) {
                                    throw new Error(payload.message || 'Gagal memuat data kecamatan.');
                                }

                                locationCache.districts[cityId] = payload.data || [];
                            }

                            fillCombobox(districtCombobox, locationCache.districts[cityId], 'Ketik untuk cari kecamatan…');
                        } catch (error) {
                            showStatus(error.message, 'error');
                        }
                    }

                    scheduleEstimate();
                };

                const handleDistrictChange = async (districtHidden) => {
                    const group = districtHidden.closest('[data-location-group]');
                    const subdistrictCombobox = group.querySelector('[data-combobox][data-level="subdistrict"]');

                    clearCombobox(subdistrictCombobox, 'Pilih kecamatan dulu');
                    updateLocationLabel(group);

                    if (districtHidden.value !== '') {
                        try {
                            const districtId = districtHidden.value;

                            if (! locationCache.subdistricts[districtId]) {
                                const { ok, payload } = await jsonFetch(urls.subdistricts.replace('__ID__', districtId));

                                if (! ok) {
                                    throw new Error(payload.message || 'Gagal memuat data kelurahan/desa.');
                                }

                                locationCache.subdistricts[districtId] = payload.data || [];
                            }

                            fillCombobox(subdistrictCombobox, locationCache.subdistricts[districtId], 'Ketik untuk cari kelurahan/desa…');
                        } catch (error) {
                            showStatus(error.message, 'error');
                        }
                    }

                    scheduleEstimate();
                };

                const collectDestinations = () => {
                    if (toggle && toggle.checked) {
                        return Array.from(rowsContainer.querySelectorAll('[data-destination-row]')).map((row) => {
                            const districtSelect = row.querySelector('[data-location-district]');
                            const subdistrictSelect = row.querySelector('[data-location-subdistrict]');
                            const items = {};

                            row.querySelectorAll('input[data-cart-item]').forEach((input) => {
                                const quantity = parseInt(input.value, 10) || 0;

                                if (quantity > 0) {
                                    items[input.getAttribute('data-cart-item')] = quantity;
                                }
                            });

                            return {
                                district_id: districtSelect ? districtSelect.value : '',
                                subdistrict_id: subdistrictSelect ? subdistrictSelect.value : '',
                                items: items,
                            };
                        });
                    }

                    const districtSelect = document.getElementById('singleDistrict');
                    const subdistrictSelect = document.getElementById('singleSubdistrict');

                    return [{
                        district_id: districtSelect ? districtSelect.value : '',
                        subdistrict_id: subdistrictSelect ? subdistrictSelect.value : '',
                        items: null,
                    }];
                };

                const updateSummary = () => {
                    serviceOptions.querySelectorAll('input[name="courier_service"]').forEach((radio) => {
                        const card = radio.closest('label');

                        card.classList.toggle('border-[#111827]', radio.checked);
                        card.classList.toggle('bg-[#F7F8FA]', radio.checked);
                        card.classList.toggle('ring-1', radio.checked);
                        card.classList.toggle('ring-[#111827]', radio.checked);
                    });

                    const checked = serviceOptions.querySelector('input[name="courier_service"]:checked');
                    const courierName = selectedCourier() ? courierLabelFor(selectedCourier()) : '';
                    const dropshipActive = Boolean(dropshipToggle && dropshipToggle.checked);
                    const dropshipFee = dropshipActive ? dropshipFeeAmount : 0;
                    let shippingCost = 0;

                    rowsContainer.querySelectorAll('[data-row-shipping-cost]').forEach((input) => {
                        input.value = '';
                    });

                    if (checked) {
                        shippingCost = parseInt(checked.getAttribute('data-cost'), 10) || 0;
                        shippingCostInput.value = String(shippingCost);
                        ongkirRow.classList.remove('hidden');
                        ongkirLabel.textContent = '(' + courierName + ' ' + checked.value + ')';
                        ongkirAmount.textContent = formatRupiah(shippingCost);

                        const service = lastServices.find((item) => item.service === checked.value);

                        if (service && service.per_destination) {
                            rowsContainer.querySelectorAll('[data-row-shipping-cost]').forEach((input, position) => {
                                if (service.per_destination[position] !== undefined) {
                                    input.value = String(service.per_destination[position]);
                                }
                            });
                        }
                    } else {
                        shippingCostInput.value = '';
                        ongkirRow.classList.add('hidden');
                        ongkirLabel.textContent = '';
                    }

                    if (dropshipRow) {
                        dropshipRow.classList.toggle('hidden', ! dropshipActive);
                    }

                    if (dropshipAmount) {
                        dropshipAmount.textContent = formatRupiah(dropshipFee);
                    }

                    grandTotalLabel.textContent = (shippingCost > 0 || dropshipFee > 0)
                        ? 'Estimasi Total Bayar:'
                        : 'Total Pembayaran:';
                    grandTotal.textContent = formatRupiah(baseTotal + shippingCost + dropshipFee);
                };

                const syncDropshipState = () => {
                    const active = Boolean(dropshipToggle && dropshipToggle.checked);

                    if (dropshipPanel) {
                        dropshipPanel.classList.toggle('hidden', ! active);
                    }

                    if (dropshipperName) {
                        dropshipperName.required = active;
                    }

                    if (dropshipperPhone) {
                        dropshipperPhone.required = active;
                    }

                    updateSummary();
                };

                const clearServices = () => {
                    serviceOptions.innerHTML = '';
                    serviceOptions.classList.add('hidden');
                    lastServices = [];
                    updateSummary();
                };

                const renderServices = (services) => {
                    lastServices = services;

                    if (! services.length) {
                        const code = selectedCourier();
                        const otherCode = Object.keys(courierNames).find((key) => key !== code
                            && ! isManualCourier(key)
                            && Boolean(lastEstimate && lastEstimate[key] && lastEstimate[key].length));
                        const otherAvailable = Boolean(otherCode);

                        showStatus(
                            otherAvailable
                                ? courierLabelFor(code) + ' belum bisa memberikan estimasi untuk tujuan ini. Pilih ' + courierLabelFor(otherCode) + ', atau lanjut pesan tanpa estimasi — ongkir dihitung Admin.'
                                : 'Estimasi ongkir belum tersedia untuk rute ini. Pesanan tetap bisa dikirim, ongkir dihitung Admin saat konfirmasi.',
                            'hint',
                        );
                        return;
                    }

                    const courierName = courierLabelFor(selectedCourier());
                    const destinationCount = collectDestinations().length;

                    serviceOptions.innerHTML = '';

                    services.forEach((service, position) => {
                        const card = document.createElement('label');
                        card.className = 'flex items-start gap-3 rounded-xl border border-[#E5E7EB]/60 bg-white px-3 py-2.5 cursor-pointer hover:border-[#111827] transition';

                        const radio = document.createElement('input');
                        radio.type = 'radio';
                        radio.name = 'courier_service';
                        radio.value = service.service;
                        radio.required = true;
                        radio.checked = Boolean(oldCourierService) && service.service === oldCourierService;
                        radio.setAttribute('data-cost', String(service.cost));
                        radio.className = 'mt-0.5 w-4 h-4 border-gray-300 text-[#111827] focus:ring-[#111827]';

                        const body = document.createElement('span');
                        body.className = 'min-w-0 flex-1';

                        const title = document.createElement('span');
                        title.className = 'block text-xs font-bold text-gray-800';
                        title.textContent = courierName + ' ' + service.service + (service.description ? ' – ' + service.description : '');

                        const meta = document.createElement('span');
                        meta.className = 'block text-[11px] text-gray-500';
                        meta.textContent = (service.etd ? 'Estimasi ' + service.etd.replace(/days?/, 'hari') : '')
                            + (destinationCount > 1 ? ' · untuk ' + destinationCount + ' tujuan' : '');

                        const price = document.createElement('span');
                        price.className = 'block text-xs font-bold text-[#344054] mt-0.5';
                        price.textContent = formatRupiah(service.cost) + (destinationCount > 1 ? ' total' : '');

                        body.append(title, meta, price);
                        card.append(radio, body);
                        serviceOptions.appendChild(card);
                    });

                    serviceOptions.classList.remove('hidden');
                    updateSummary();
                };

                const updateCourierCards = () => {
                    courierCards.querySelectorAll('[data-courier-card]').forEach((card) => {
                        const price = card.querySelector('[data-courier-price]');

                        if (! price) {
                            return;
                        }

                        // Cargo manual: tarif selalu dikonfirmasi Admin via WhatsApp.
                        if (isManualCourier(card.dataset.courierCard)) {
                            price.textContent = 'Ongkir via Admin';
                            price.classList.add('text-gray-400');
                            price.classList.remove('text-[#344054]');
                            return;
                        }

                        if (! shippingEnabled) {
                            price.textContent = 'Ongkir dihitung Admin';
                            return;
                        }

                        const services = lastEstimate ? (lastEstimate[card.dataset.courierCard] || []) : null;
                        const available = Boolean(services && services.length);

                        if (! lastEstimate) {
                            price.textContent = 'Pilih tujuan dulu';
                        } else if (available) {
                            const cheapest = services.reduce((minimum, service) => Math.min(minimum, service.cost), Infinity);
                            price.textContent = 'Mulai ' + formatRupiah(cheapest);
                        } else {
                            price.textContent = 'Tidak tersedia';
                        }

                        price.classList.toggle('text-gray-400', ! available);
                        price.classList.toggle('text-[#344054]', available);
                    });
                };

                const setCourierCardsLoading = () => {
                    courierCards.querySelectorAll('[data-courier-card]').forEach((card) => {
                        if (isManualCourier(card.dataset.courierCard)) {
                            return;
                        }

                        const price = card.querySelector('[data-courier-price]');

                        if (! price) {
                            return;
                        }

                        price.textContent = 'Menghitung…';
                        price.classList.add('text-gray-400');
                        price.classList.remove('text-[#344054]');
                    });
                };

                const updateCourierCardStyles = () => {
                    courierCards.querySelectorAll('[data-courier-card]').forEach((card) => {
                        const active = Boolean(card.querySelector('input[name="courier"]:checked'));

                        card.classList.toggle('border-[#111827]', active);
                        card.classList.toggle('ring-1', active);
                        card.classList.toggle('ring-[#111827]', active);
                        card.classList.toggle('border-[#E5E7EB]/60', ! active);
                    });
                };

                const runEstimate = async () => {
                    if (! shippingEnabled) {
                        return;
                    }

                    const courier = selectedCourier();
                    clearServices();

                    if (courier === '') {
                        showStatus('Pilih ekspedisi terlebih dahulu untuk melihat estimasi ongkir.', 'hint');
                        updateCourierCards();
                        return;
                    }

                    // Ekspedisi manual tidak punya tarif API: lewati hit ongkir, Admin
                    // yang mengonfirmasi biaya lewat WhatsApp.
                    if (isManualCourier(courier)) {
                        showStatus(
                            courier === 'lainnya'
                                ? 'Opsional/Lainnya: gunakan opsi ini jika ekspedisi pilihan Anda belum tersedia. Ongkir dikonfirmasi Admin via WhatsApp setelah pesanan dikirim.'
                                : courierLabelFor(courier) + ': ongkir dikonfirmasi Admin via WhatsApp setelah pesanan dikirim. Berat & volume barang dicek Admin, jadi totalnya menyusul.',
                            'hint',
                        );
                        updateCourierCards();
                        return;
                    }

                    const destinations = collectDestinations();

                    if (destinations.some((destination) => ! destination.district_id)) {
                        showStatus('Pilih kecamatan tujuan pada setiap alamat untuk melihat estimasi ongkir. Kelurahan/desa bersifat opsional.', 'hint');
                        updateCourierCards();
                        return;
                    }

                    const requestKey = JSON.stringify(destinations);
                    const sequence = ++estimateSequence;
                    showStatus('Menghitung estimasi ongkir…', 'loading');
                    setCourierCardsLoading();

                    try {
                        const { ok, payload } = await jsonFetch(urls.estimate, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({ courier: courier, destinations: destinations }),
                        });

                        if (sequence !== estimateSequence) {
                            return;
                        }

                        if (! ok) {
                            if (lastEstimateKey !== requestKey) {
                                lastEstimate = null;
                            }

                            showStatus(payload.message || 'Estimasi ongkir tidak tersedia. Coba lagi atau hubungi admin.', 'error');
                            updateCourierCards();
                            return;
                        }

                        lastEstimate = payload.couriers || {};
                        lastEstimateKey = requestKey;
                        showStatus('');
                        updateCourierCards();
                        renderServices(lastEstimate[courier] || []);
                    } catch (error) {
                        if (sequence === estimateSequence) {
                            if (lastEstimateKey !== requestKey) {
                                lastEstimate = null;
                            }

                            showStatus('Estimasi ongkir gagal dihubungi. Coba lagi atau hubungi admin.', 'error');
                            updateCourierCards();
                        }
                    }
                };

                const scheduleEstimate = (delay = 400) => {
                    if (! shippingEnabled) {
                        return;
                    }

                    clearTimeout(estimateTimer);
                    estimateTimer = setTimeout(runEstimate, delay);
                };

                const syncLocationRequired = () => {
                    const isSplit = Boolean(toggle && toggle.checked);
                    const courier = selectedCourier();
                    const requiresApiLocation = shippingEnabled && courier !== '' && ! isManualCourier(courier);

                    document.querySelectorAll('[data-location-group]').forEach((group) => {
                        const inRow = Boolean(group.closest('[data-destination-row]'));
                        const active = inRow === isSplit;

                        group.querySelectorAll('[data-location-province], [data-location-city], [data-location-district], [data-location-subdistrict], [data-combobox-text]').forEach((input) => {
                            const level = input.closest('[data-combobox]')?.dataset.level;
                            input.required = active && requiresApiLocation && level !== 'subdistrict';
                        });
                    });
                };

                document.addEventListener('change', (event) => {
                    if (event.target.matches('[data-location-province]')) {
                        handleProvinceChange(event.target);
                    } else if (event.target.matches('[data-location-city]')) {
                        handleCityChange(event.target);
                    } else if (event.target.matches('[data-location-district]')) {
                        handleDistrictChange(event.target);
                    } else if (event.target.matches('[data-location-subdistrict]')) {
                        updateLocationLabel(event.target.closest('[data-location-group]'));
                        scheduleEstimate(150);
                    }
                });

                courierCards.addEventListener('change', () => {
                    updateCourierCardStyles();
                    clearServices();

                    const code = selectedCourier();
                    syncLocationRequired();

                    if (isManualCourier(code)) {
                        runEstimate();
                        return;
                    }

                    const cached = code !== '' && lastEstimate ? (lastEstimate[code] || []) : null;

                    if (cached) {
                        // Data sudah diambil sekali untuk semua ekspedisi — ganti kartu tanpa hit API.
                        renderServices(cached);
                    } else {
                        scheduleEstimate(150);
                    }
                });

                serviceOptions.addEventListener('change', updateSummary);

                if (toggle) {
                    toggle.addEventListener('change', () => {
                        syncLocationRequired();
                        scheduleEstimate(150);
                    });
                }

                if (dropshipToggle) {
                    dropshipToggle.addEventListener('change', syncDropshipState);
                }

                if (rowsContainer) {
                    rowsContainer.addEventListener('input', (event) => {
                        if (event.target.closest('[data-combobox]')) {
                            return;
                        }

                        scheduleEstimate(700);
                    });
                }

                document.addEventListener('click', (event) => {
                    if (event.target.closest('#addDestination, [data-remove-destination]')) {
                        scheduleEstimate(250);
                    }
                });

                /* ---------- Interaksi combobox: fokus, ketik, pilih, keyboard ---------- */

                document.addEventListener('focusin', (event) => {
                    const text = event.target.closest('[data-combobox-text]');

                    if (text) {
                        openCombobox(comboboxOf(text));
                    }
                });

                document.addEventListener('focusout', (event) => {
                    const text = event.target.closest('[data-combobox-text]');

                    if (! text) {
                        return;
                    }

                    const combobox = comboboxOf(text);

                    window.setTimeout(() => {
                        closeCombobox(combobox);

                        const hidden = hiddenOf(combobox);
                        text.value = hidden.dataset.name || '';
                    }, 150);
                });

                document.addEventListener('mousedown', (event) => {
                    if (event.target.closest('[data-combobox-list]')) {
                        // Jangan blur input supaya klik pilihan tidak menutup daftar lebih dulu.
                        event.preventDefault();
                    }
                });

                document.addEventListener('click', (event) => {
                    const option = event.target.closest('[data-combobox-list] li[data-value]');

                    if (! option) {
                        return;
                    }

                    selectComboboxItem(comboboxOf(option), option.dataset.value, option.dataset.name);
                });

                document.addEventListener('input', (event) => {
                    const text = event.target.closest('[data-combobox-text]');

                    if (! text) {
                        return;
                    }

                    const combobox = comboboxOf(text);
                    const hidden = hiddenOf(combobox);

                    renderComboboxList(combobox, text.value);
                    combobox.querySelector('[data-combobox-list]').classList.remove('hidden');

                    if (text.value === '' && hidden.value !== '') {
                        // Teks dihapus = pilihan batal, turunkan level di bawahnya.
                        hidden.value = '';
                        hidden.dataset.name = '';
                        hidden.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                document.addEventListener('keydown', (event) => {
                    const text = event.target.closest('[data-combobox-text]');

                    if (! text) {
                        return;
                    }

                    const combobox = comboboxOf(text);
                    const list = combobox.querySelector('[data-combobox-list]');
                    const options = Array.from(list.querySelectorAll('li[data-value]'));

                    if (event.key === 'Escape') {
                        closeCombobox(combobox);
                        return;
                    }

                    if (event.key === 'Enter') {
                        event.preventDefault();

                        const active = list.querySelector('li.is-active') || (options.length === 1 ? options[0] : null);

                        if (active) {
                            selectComboboxItem(combobox, active.dataset.value, active.dataset.name);
                        }

                        return;
                    }

                    if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && options.length) {
                        event.preventDefault();

                        const current = options.findIndex((option) => option.classList.contains('is-active'));
                        const next = event.key === 'ArrowDown'
                            ? Math.min(current + 1, options.length - 1)
                            : Math.max(current - 1, 0);

                        options.forEach((option, position) => {
                            option.classList.toggle('is-active', position === next);
                            option.classList.toggle('bg-[#F7F8FA]', position === next);
                            option.classList.toggle('font-semibold', position === next);
                        });

                        options[next].scrollIntoView({ block: 'nearest' });
                    }
                });

                /* ---------- Validasi sebelum dikirim ke admin ---------- */

                form.addEventListener('submit', (event) => {
                    const courier = selectedCourier();

                    if (shippingEnabled && courier !== '' && ! isManualCourier(courier)) {
                        const isSplit = Boolean(toggle && toggle.checked);
                        const groups = isSplit
                            ? Array.from(rowsContainer.querySelectorAll('[data-destination-row]'))
                                .map((row) => row.querySelector('[data-location-group]'))
                                .filter(Boolean)
                            : Array.from(document.querySelectorAll('#singleAddressWrapper [data-location-group]'));
                        const incomplete = groups.find((group) => {
                            const district = group.querySelector('[data-location-district]');
                            return ! district || district.value === '';
                        });

                        if (incomplete) {
                            event.preventDefault();
                            showStatus('Lengkapi Provinsi, Kota/Kabupaten, dan Kecamatan tujuan. Kelurahan/Desa opsional untuk estimasi yang lebih akurat.', 'error');

                            const focusable = incomplete.querySelector('[data-combobox-text]:not([disabled])');

                            if (focusable) {
                                focusable.focus();
                            }

                            return;
                        }
                    }

                    if (courier === '') {
                        event.preventDefault();
                        showStatus('Pilih ekspedisi pengiriman dulu sebelum mengirim pesanan ke admin.', 'error');
                        courierCards.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });

                document.addEventListener('destination-added', () => {
                    if (! shippingEnabled || ! locationCache.provinces) {
                        return;
                    }

                    rowsContainer.querySelectorAll('[data-destination-row] [data-combobox][data-level="province"]').forEach((combobox) => {
                        if (! combobox.__items) {
                            fillCombobox(combobox, locationCache.provinces, 'Ketik untuk cari provinsi…');
                        }
                    });
                });

                const bootstrap = async () => {
                    syncLocationRequired();
                    syncDropshipState();
                    updateCourierCardStyles();
                    updateCourierCards();

                    if (! shippingEnabled) {
                        return;
                    }

                    try {
                        const { ok, payload } = await jsonFetch(urls.provinces);

                        if (! ok) {
                            throw new Error(payload.message || 'Gagal memuat data provinsi.');
                        }

                        locationCache.provinces = payload.data || [];

                        document.querySelectorAll('[data-combobox][data-level="province"]').forEach((combobox) => {
                            fillCombobox(combobox, locationCache.provinces, 'Ketik untuk cari provinsi…');
                        });
                    } catch (error) {
                        showStatus(error.message, 'error');
                    }

                    // Buka kembali pilihan wilayah yang sudah tersimpan saat validasi gagal.
                    document.querySelectorAll('[data-location-group]').forEach((group) => {
                        ['province', 'city', 'district', 'subdistrict'].forEach((level) => {
                            const hidden = group.querySelector('[data-location-' + level + ']');
                            const text = group.querySelector('[data-combobox][data-level="' + level + '"] [data-combobox-text]');

                            if (hidden && text && (level === 'province' || hidden.value !== '')) {
                                text.disabled = false;
                            }
                        });
                    });

                    document.querySelectorAll('[data-location-group]').forEach(syncChipFromLabel);

                    if (selectedCourier() !== '') {
                        scheduleEstimate(150);
                    } else {
                        showStatus('Pilih ekspedisi terlebih dahulu untuk melihat estimasi ongkir.', 'hint');
                    }
                };

                bootstrap();
            });
        </script>

    @endif

</div>
@endsection
