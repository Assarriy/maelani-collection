@php
    $quantities = $destination['quantities'] ?? [];
@endphp

<div class="rounded-2xl border border-gray-200 bg-white p-4 space-y-3" data-destination-row>
    <div class="flex items-center justify-between">
        <span class="text-xs font-bold text-gray-800">
            Tujuan <span data-destination-number>{{ is_string($index) ? '' : $index + 1 }}</span>
        </span>
        <button type="button" data-remove-destination class="text-[11px] font-semibold text-red-500 hover:text-red-700 transition">
            Hapus
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-gray-700 mb-1">Nama Penerima *</label>
            <input type="text" name="destinations[{{ $index }}][recipient_name]" value="{{ $destination['recipient_name'] ?? '' }}"
                   class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-gray-700 mb-1">No. WhatsApp (opsional)</label>
            <input type="tel" name="destinations[{{ $index }}][phone]" value="{{ $destination['phone'] ?? '' }}"
                   class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">
        </div>
    </div>

    <div>
        <label class="block text-[11px] font-semibold text-gray-700 mb-1">Alamat Lengkap *</label>
        <textarea name="destinations[{{ $index }}][address]" rows="2" placeholder="{{ $shippingEnabled ? 'Jalan, No. Rumah, RT/RW, Kode Pos' : 'Jalan, No. Rumah, RT/RW, Kelurahan, Kode Pos' }}"
                  class="w-full px-3 py-2 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">{{ $destination['address'] ?? '' }}</textarea>
    </div>

    @if($shippingEnabled)
        <div class="rounded-xl border border-gray-100 bg-[#F7F8FA]/60 p-3" data-location-group>
            <p class="mb-2 text-[11px] font-bold text-gray-600">Lokasi Pengiriman</p>

            @include('cart.partials.location-fields', [
                'idPrefix' => 'row-'.$index,
                'provinceName' => 'destinations['.$index.'][province_id]',
                'cityName' => 'destinations['.$index.'][city_id]',
                'districtName' => 'destinations['.$index.'][district_id]',
                'subdistrictName' => 'destinations['.$index.'][subdistrict_id]',
            ])

            <input type="hidden" name="destinations[{{ $index }}][destination_label]" value="{{ $destination['destination_label'] ?? '' }}" data-location-label>
        </div>
        <input type="hidden" name="destinations[{{ $index }}][shipping_cost]" value="{{ $destination['shipping_cost'] ?? '' }}" data-row-shipping-cost>
    @endif

    <div class="space-y-2">
        <p class="text-[11px] font-semibold text-gray-600">Jumlah kirim ke alamat ini:</p>
        @foreach($cartItems as $item)
            <div class="flex items-center justify-between gap-3">
                <span class="text-[11px] text-gray-600 min-w-0 truncate">
                    {{ $item->product?->name }}
                    ({{ $item->productVariant ? $item->productVariant->color.' - '.$item->productVariant->size : 'Standar' }})
                </span>
                <input type="number" min="0" max="{{ $item->quantity }}"
                       name="destinations[{{ $index }}][quantities][{{ $item->id }}]"
                       value="{{ (int) ($quantities[$item->id] ?? 0) }}"
                       data-cart-item="{{ $item->id }}" data-max="{{ $item->quantity }}"
                       class="w-20 shrink-0 px-2 py-1.5 rounded-lg border border-gray-200 text-xs text-center focus:outline-none focus:ring-2 focus:ring-[#111827]">
            </div>
        @endforeach
    </div>
</div>
