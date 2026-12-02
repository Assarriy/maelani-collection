@extends('layouts.app', ['title' => 'Keranjang Belanja - Maelani Collection'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    <div>
        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900">Keranjang Belanja</h1>
        <p class="text-xs text-gray-500 mt-1">Centang produk yang mau dipesan sekarang, lalu lanjut ke halaman pengiriman. Produk lain tetap tersimpan di keranjang.</p>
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

            <!-- Kolom Kiri: Daftar Item Keranjang -->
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

                <div class="bg-white rounded-3xl border border-gray-100 overflow-hidden shadow-xs">
                    <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3.5 border-b border-gray-100 bg-[#F7F8FA]/50">
                        <label class="flex items-center gap-2.5 text-xs font-bold text-gray-800 cursor-pointer select-none">
                            <input type="checkbox" id="selectAllItems" checked
                                   class="w-4 h-4 rounded border-gray-300 text-[#111827] focus:ring-[#111827]">
                            Pilih semua
                        </label>
                        <span id="selectionCounter" class="text-[11px] font-semibold text-gray-500">
                            {{ $cartItems->count() }} dari {{ $cartItems->count() }} dipilih
                        </span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @foreach($cartItems as $item)
                            @php
                                $quantityPriceQuotes = collect([1, 5, 20])->mapWithKeys(fn (int $quantity) => [
                                    $quantity => $item->product?->getPriceQuote($item->user, $item->productVariant, $quantity)
                                        ?? $item->price_details,
                                ]);
                            @endphp
                            <div class="p-4 sm:p-6 flex flex-col sm:flex-row gap-4 sm:items-center justify-between transition-colors"
                                 data-cart-item="{{ $item->id }}" data-product-id="{{ $item->product_id }}"
                                 data-price-quotes='@json($quantityPriceQuotes)' data-item-subtotal="{{ $item->subtotal }}">

                                <!-- Foto & Info Produk -->
                                <div class="flex items-start gap-3 min-w-0">
                                    <input type="checkbox" name="selected_items[]" value="{{ $item->id }}" checked data-item-checkbox
                                           aria-label="Pilih {{ $item->product?->name }}"
                                           class="mt-1 w-4 h-4 shrink-0 rounded border-gray-300 text-[#111827] focus:ring-[#111827] cursor-pointer">

                                    <img src="{{ $item->product?->primary_image_url }}" alt="{{ $item->product?->name }}"
                                         class="w-20 h-24 rounded-2xl object-cover bg-[#F7F8FA] border border-gray-100 shrink-0">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md {{ $item->product?->type === 'pre_order' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                {{ $item->product?->type === 'pre_order' ? 'Pre-Order' : 'Ready Stock' }}
                                            </span>
                                            <span class="text-[11px] text-gray-400 font-semibold">{{ $item->product?->category?->name }}</span>
                                        </div>
                                        <h4 class="font-bold text-sm text-gray-900 leading-tight">
                                            <a href="{{ route('product.show', $item->product?->slug) }}" class="hover:text-[#111827]">
                                                {{ $item->product?->name }}
                                            </a>
                                        </h4>
                                        <p class="text-xs text-gray-500">
                                            Variasi: <strong>{{ $item->productVariant ? ($item->productVariant->color . ' - ' . $item->productVariant->size) : 'Standar' }}</strong>
                                        </p>
                                        @if($item->notes)
                                            <p class="text-[11px] text-gray-500 italic bg-gray-50 p-1.5 rounded-lg border border-gray-100">
                                                Catatan: {{ $item->notes }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <!-- Qty & Subtotal -->
                                <div class="flex flex-wrap sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-3 pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-100">
                                    <div class="text-right">
                                        <p class="text-[11px] text-gray-400" data-item-price-label>{{ $item->price_details['price_label'] }}:</p>
                                        @if($item->price_details['reference_price'] > $item->unit_price)
                                            <span class="text-[11px] text-gray-400 line-through">Rp {{ number_format($item->price_details['reference_price'], 0, ',', '.') }}</span>
                                        @endif
                                        <p class="text-xs font-semibold text-gray-700" data-item-unit-price>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</p>
                                    </div>

                                    <!-- Form Ubah Qty -->
                                    <form action="{{ route('cart.update', $item->id) }}" method="POST"
                                          class="flex items-center border border-gray-200 rounded-xl bg-white p-0.5"
                                          data-quantity-form data-unit-price="{{ $item->unit_price }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="quantity" value="{{ $item->quantity }}" data-quantity-input>
                                        <button type="submit" name="quantity" value="{{ max(1, $item->quantity - 1) }}" data-quantity-step="-1" aria-label="Kurangi jumlah {{ $item->product?->name }}"
                                                class="w-7 h-7 flex items-center justify-center hover:bg-gray-100 rounded-lg text-xs font-bold text-gray-600">
                                            -
                                        </button>
                                        <span class="w-8 text-center text-xs font-bold text-gray-900" data-quantity-value aria-live="polite">{{ $item->quantity }}</span>
                                        <button type="submit" name="quantity" value="{{ min(99, $item->quantity + 1) }}" data-quantity-step="1" aria-label="Tambah jumlah {{ $item->product?->name }}"
                                                class="w-7 h-7 flex items-center justify-center hover:bg-gray-100 rounded-lg text-xs font-bold text-gray-600">
                                            +
                                        </button>
                                    </form>

                                    <div class="text-right">
                                        <p class="text-[10px] text-gray-400">Subtotal:</p>
                                        <p class="text-sm font-bold text-[#344054]" data-item-subtotal-label>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>
                                    </div>

                                    <!-- Tombol Hapus -->
                                    <form action="{{ route('cart.remove', $item->id) }}" method="POST" id="remove-form-{{ $item->id }}" data-remove-form>
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" data-remove-trigger
                                                data-form-id="remove-form-{{ $item->id }}"
                                                data-product-name="{{ $item->product?->name }}"
                                                data-variant="{{ $item->productVariant ? ($item->productVariant->color . ' - ' . $item->productVariant->size) : 'Standar' }}"
                                                class="text-xs text-red-500 hover:text-red-700 font-medium transition flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Hapus
                                        </button>
                                    </form>
                                </div>

                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-between items-center text-xs text-gray-500 px-2">
                    <a href="{{ route('home') }}" class="hover:text-[#111827] flex items-center gap-1 font-semibold">
                        &larr; Lanjut Pilih Busana Lainnya
                    </a>
                </div>

            </div>

            <!-- Kolom Kanan: Ringkasan Pilihan -->
            <div class="lg:col-span-5 space-y-4">

                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-xs space-y-5 lg:sticky lg:top-24">

                    <h3 class="font-serif text-lg font-bold text-gray-900 border-b border-gray-100 pb-3">
                        Rincian Pesanan
                    </h3>

                    <!-- Harga akhir dihitung di halaman pengiriman -->
                    <div class="p-3.5 rounded-2xl bg-[#F7F8FA] border border-[#E5E7EB]/60 text-xs">
                        <p class="font-bold text-[#344054]">Harga sudah menyesuaikan jumlah per produk</p>
                        <p class="mt-0.5 text-[11px] text-gray-500 leading-relaxed">
                            Grosir mulai 5 pcs dan Partai mulai 20 pcs untuk produk yang sama. Ongkir dihitung di halaman pengiriman.
                        </p>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between text-gray-600">
                            <span>Produk dipilih:</span>
                            <span id="selectedCount" class="font-semibold text-gray-800">{{ $cartItems->count() }} item</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal produk:</span>
                            <span id="selectedSubtotal" class="font-semibold text-gray-800">Rp {{ number_format($publicSubtotal, 0, ',', '.') }}</span>
                        </div>

                        <p class="text-[11px] text-gray-400 leading-relaxed pt-1">
                            Harga Mitra dan harga jumlah besar sudah diterapkan untuk produk yang dipilih.
                        </p>

                        <div class="flex justify-between text-sm font-bold text-gray-900 pt-2 border-t border-gray-100">
                            <span>Total Produk:</span>
                            <span class="text-lg text-[#344054]"><span id="selectedTotal">Rp {{ number_format($publicSubtotal, 0, ',', '.') }}</span></span>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('cart.checkout.form') }}" id="toCheckoutForm">
                        <button type="submit" id="toCheckoutButton"
                                class="w-full py-4 px-6 rounded-2xl font-bold text-sm bg-[#111827] hover:bg-[#344054] text-white shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span>Lanjut ke Pengiriman</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </button>
                    </form>

                    <p class="text-[11px] text-gray-400 text-center leading-normal">
                        Produk yang tidak dicentang tetap tersimpan di keranjang.
                    </p>
                </div>

            </div>

        </div>

        <!-- Modal konfirmasi hapus item -->
        <div id="removeItemModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="removeItemTitle">
            <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm" data-remove-cancel></div>

            <div class="relative w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl space-y-4">
                <div class="w-12 h-12 rounded-full bg-red-50 text-red-600 flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>

                <div class="text-center space-y-1">
                    <h3 id="removeItemTitle" class="font-bold text-sm text-gray-900">Hapus produk dari keranjang?</h3>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        <span id="removeItemName" class="font-semibold text-gray-700"></span>
                        <span id="removeItemVariant" class="block text-[11px] text-gray-400 mt-0.5"></span>
                    </p>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" data-remove-cancel
                            class="flex-1 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-50 transition">
                        Batal
                    </button>
                    <button type="button" id="confirmRemoveItem"
                            class="flex-1 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-xs font-bold text-white transition">
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const itemCheckboxes = Array.from(document.querySelectorAll('[data-item-checkbox]'));
                const selectAll = document.getElementById('selectAllItems');
                const form = document.getElementById('toCheckoutForm');
                const button = document.getElementById('toCheckoutButton');
                const countLabel = document.getElementById('selectedCount');
                const counterLabel = document.getElementById('selectionCounter');
                const subtotalLabel = document.getElementById('selectedSubtotal');
                const totalLabel = document.getElementById('selectedTotal');

                const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');

                document.querySelectorAll('[data-quantity-form]').forEach((quantityForm) => {
                    let pendingQuantity = null;
                    let savedQuantity = Number(quantityForm.querySelector('[data-quantity-input]').value);

                    quantityForm.querySelectorAll('[data-quantity-step]').forEach((button) => {
                        button.addEventListener('click', () => {
                            const currentQuantity = pendingQuantity ?? Number(quantityForm.querySelector('[data-quantity-input]').value);
                            const nextQuantity = Math.max(1, Math.min(99, currentQuantity + Number(button.dataset.quantityStep)));

                            if (nextQuantity === currentQuantity) {
                                return;
                            }

                            pendingQuantity = nextQuantity;
                            quantityForm.querySelector('[data-quantity-value]').textContent = nextQuantity;
                            quantityForm.querySelector('[data-quantity-input]').value = nextQuantity;
                            const cartItem = quantityForm.closest('[data-cart-item]');
                            cartItem.dataset.itemSubtotal = Number(quantityForm.dataset.unitPrice) * nextQuantity;
                            cartItem.querySelector('[data-item-subtotal-label]').textContent = formatRupiah(cartItem.dataset.itemSubtotal);
                            updateSummary();

                            if (quantityForm.dataset.updating === 'true') {
                                return;
                            }

                            quantityForm.dataset.updating = 'true';
                            const savePendingQuantity = async () => {
                                while (pendingQuantity !== null) {
                                    const quantityToSave = pendingQuantity;
                                    pendingQuantity = null;

                                    try {
                                        const response = await fetch(quantityForm.action, {
                                            method: 'POST',
                                            headers: {
                                                Accept: 'application/json',
                                                'X-Requested-With': 'XMLHttpRequest',
                                            },
                                            body: (() => {
                                                const data = new FormData(quantityForm);
                                                data.set('quantity', quantityToSave);
                                                return data;
                                            })(),
                                        });
                                        const result = await response.json();

                                        if (! response.ok) {
                                            throw new Error(result.message || 'Jumlah produk gagal diperbarui.');
                                        }

                                        savedQuantity = result.quantity;
                                        if (pendingQuantity === null) {
                                            quantityForm.querySelector('[data-quantity-input]').value = result.quantity;
                                            quantityForm.querySelector('[data-quantity-value]').textContent = result.quantity;
                                            quantityForm.dataset.unitPrice = result.unit_price;
                                            cartItem.dataset.itemSubtotal = result.subtotal;
                                            cartItem.querySelector('[data-item-subtotal-label]').textContent = formatRupiah(result.subtotal);
                                            updateSummary();
                                        }
                                    } catch (error) {
                                        pendingQuantity = null;
                                        quantityForm.querySelector('[data-quantity-input]').value = savedQuantity;
                                        quantityForm.querySelector('[data-quantity-value]').textContent = savedQuantity;
                                        cartItem.dataset.itemSubtotal = Number(quantityForm.dataset.unitPrice) * savedQuantity;
                                        cartItem.querySelector('[data-item-subtotal-label]').textContent = formatRupiah(cartItem.dataset.itemSubtotal);
                                        updateSummary();
                                        window.alert(error.message || 'Jumlah produk gagal diperbarui. Silakan coba lagi.');
                                    }
                                }

                                quantityForm.dataset.updating = 'false';
                            };

                            savePendingQuantity();
                        });
                    });

                    quantityForm.addEventListener('submit', (event) => event.preventDefault());
                });

                const updateSummary = () => {
                    const selected = itemCheckboxes.filter((checkbox) => checkbox.checked);
                    const selectedQuantitiesByProduct = new Map();
                    selected.forEach((checkbox) => {
                        const item = checkbox.closest('[data-cart-item]');
                        const quantity = Number(item?.querySelector('[data-quantity-input]')?.value || 0);
                        const productId = item?.dataset.productId;
                        if (productId) {
                            selectedQuantitiesByProduct.set(productId, (selectedQuantitiesByProduct.get(productId) || 0) + quantity);
                        }
                    });

                    const subtotal = selected.reduce((sum, checkbox) => {
                        const item = checkbox.closest('[data-cart-item]');
                        if (! item) return sum;

                        const quantity = Number(item.querySelector('[data-quantity-input]')?.value || 0);
                        const totalProductQuantity = selectedQuantitiesByProduct.get(item.dataset.productId) || quantity;
                        const tier = totalProductQuantity >= 20 ? 20 : totalProductQuantity >= 5 ? 5 : 1;
                        const quote = JSON.parse(item.dataset.priceQuotes)[tier];
                        const lineSubtotal = quote.unit_price * quantity;

                        item.dataset.itemSubtotal = lineSubtotal;
                        item.querySelector('[data-item-price-label]').textContent = quote.price_label + ':';
                        item.querySelector('[data-item-unit-price]').textContent = formatRupiah(quote.unit_price);
                        item.querySelector('[data-item-subtotal-label]').textContent = formatRupiah(lineSubtotal);
                        item.querySelector('[data-quantity-form]').dataset.unitPrice = quote.unit_price;

                        return sum + lineSubtotal;
                    }, 0);

                    countLabel.textContent = selected.length + ' item';
                    counterLabel.textContent = selected.length + ' dari ' + itemCheckboxes.length + ' dipilih';
                    subtotalLabel.textContent = formatRupiah(subtotal);
                    totalLabel.textContent = formatRupiah(subtotal);
                    button.disabled = selected.length === 0;

                    if (selectAll) {
                        selectAll.checked = itemCheckboxes.length > 0 && selected.length === itemCheckboxes.length;
                        selectAll.indeterminate = selected.length > 0 && selected.length < itemCheckboxes.length;
                    }

                    itemCheckboxes.forEach((checkbox) => {
                        checkbox.closest('[data-cart-item]').classList.toggle('bg-[#F7F8FA]/60', checkbox.checked);
                    });
                };

                itemCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSummary));

                if (selectAll) {
                    selectAll.addEventListener('change', () => {
                        itemCheckboxes.forEach((checkbox) => {
                            checkbox.checked = selectAll.checked;
                        });

                        updateSummary();
                    });
                }

                form.addEventListener('submit', (event) => {
                    // Bersihkan input lama, lalu bawa hanya item yang dicentang.
                    form.querySelectorAll('input[name="items[]"]').forEach((input) => input.remove());

                    itemCheckboxes.filter((checkbox) => checkbox.checked).forEach((checkbox) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'items[]';
                        input.value = checkbox.value;
                        form.appendChild(input);
                    });

                    if (! itemCheckboxes.some((checkbox) => checkbox.checked)) {
                        event.preventDefault();
                    }
                });

                updateSummary();

                /* ---------- Modal konfirmasi hapus ---------- */
                const modal = document.getElementById('removeItemModal');
                const nameLabel = document.getElementById('removeItemName');
                const variantLabel = document.getElementById('removeItemVariant');
                const confirmButton = document.getElementById('confirmRemoveItem');
                let pendingFormId = null;

                const openModal = () => {
                    modal.classList.remove('hidden');
                    modal.style.display = 'flex';
                };

                const closeModal = () => {
                    modal.style.display = 'none';
                    modal.classList.add('hidden');
                    pendingFormId = null;
                };

                document.querySelectorAll('[data-remove-trigger]').forEach((trigger) => {
                    trigger.addEventListener('click', () => {
                        pendingFormId = trigger.dataset.formId;
                        nameLabel.textContent = trigger.dataset.productName || 'Produk ini';
                        variantLabel.textContent = trigger.dataset.variant || '';
                        openModal();
                    });
                });

                modal.querySelectorAll('[data-remove-cancel]').forEach((element) => {
                    element.addEventListener('click', closeModal);
                });

                confirmButton.addEventListener('click', () => {
                    const target = pendingFormId ? document.getElementById(pendingFormId) : null;

                    if (target) {
                        target.submit();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
                        closeModal();
                    }
                });
            });
        </script>

    @endif

</div>
@endsection
