@extends('layouts.app', ['title' => 'Riwayat Pesanan Saya - Maelani Collection'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">

    <div>
        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900">Riwayat Pesanan Saya</h1>
        <p class="text-xs text-gray-500 mt-1">Pantau status konfirmasi DP, pembayaran lunas, proses produksi, dan pengiriman pesanan Anda</p>
    </div>

    @include('orders.partials.status-filter', [
        'filterRoute' => 'orders.history',
        'statusOptions' => $statusOptions,
        'selectedStatus' => $selectedStatus,
    ])

    @if($orders->isEmpty())
        <div class="bg-white rounded-3xl border border-gray-100 p-12 text-center space-y-3 shadow-xs">
            <div class="w-16 h-16 rounded-full bg-[#F7F8FA] text-[#344054] flex items-center justify-center mx-auto text-xl font-bold">
                🛍️
            </div>
            @if($selectedStatus)
                <h3 class="font-bold text-gray-800 text-base">Tidak Ada Pesanan dengan Status {{ $statusOptions[$selectedStatus] }}</h3>
                <p class="text-xs text-gray-400">Coba pilih status lain atau tampilkan semua pesanan.</p>
                <a href="{{ route('orders.history') }}" class="inline-block mt-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-[#111827] text-white">
                    Tampilkan Semua Pesanan
                </a>
            @else
                <h3 class="font-bold text-gray-800 text-base">Belum Ada Pesanan</h3>
                <p class="text-xs text-gray-400">Anda belum pernah membuat pesanan di Maelani Collection.</p>
                <a href="{{ route('home') }}" class="inline-block mt-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-[#111827] text-white">
                    Mulai Belanja
                </a>
            @endif
        </div>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <div class="bg-white rounded-3xl border border-gray-100 p-6 shadow-xs space-y-4">
                    
                    <!-- Header Kartu Pesanan -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-100 text-xs">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="font-bold text-sm text-gray-900">{{ $order->order_number }}</span>
                            <span class="text-gray-400">•</span>
                            <span class="text-gray-500">{{ $order->created_at->format('d M Y, H:i') }} WIB</span>
                            <span class="px-2 py-0.5 rounded-md font-bold {{ $order->type === 'pre_order' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $order->type === 'pre_order' ? 'Pre-Order' : 'Ready Stock' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Status Badge -->
                            <span class="px-3 py-1 rounded-full text-xs font-bold
                                {{ $order->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : '' }}
                                {{ $order->status === 'dp_paid' ? 'bg-blue-100 text-blue-800' : '' }}
                                {{ $order->status === 'pending' ? 'bg-amber-100 text-amber-800' : '' }}
                                {{ $order->status === 'confirmed' ? 'bg-sky-100 text-sky-800' : '' }}
                                {{ $order->status === 'processing' ? 'bg-purple-100 text-purple-800' : '' }}
                                {{ $order->status === 'shipped' ? 'bg-cyan-100 text-cyan-800' : '' }}
                                {{ $order->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : '' }}
                                {{ $order->status === 'cancelled' ? 'bg-red-100 text-red-800' : '' }}">
                                {{ $order->getStatusLabel() }}
                            </span>

                            @if($order->shipments->count() > 1)
                                <!-- Progres Pengiriman Multi-Alamat -->
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-gray-100 text-gray-700">
                                    Pengiriman: {{ $order->shipments->whereIn('status', ['shipped', 'delivered'])->count() }}/{{ $order->shipments->count() }} terkirim
                                </span>
                            @endif

                            <!-- Download PDF Invoice -->
                            <a href="{{ route('orders.invoice.pdf', $order->id) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Cetak Invoice
                            </a>

                        </div>
                    </div>

                    @if($order->reconfirmed_at)
                        <!-- Penanda Konfirmasi Ulang Terkirim -->
                        <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                            🔄 Konfirmasi ulang terkirim {{ $order->reconfirmed_at->format('d M Y, H:i') }} WIB — menunggu tanggapan admin.
                            @if($order->reconfirm_note)
                                <span class="italic">"{{ $order->reconfirm_note }}"</span>
                            @endif
                        </p>
                    @endif

                    <!-- Item-item Pesanan -->
                    <div class="divide-y divide-gray-50">
                        @foreach($order->items as $item)
                            <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-gray-800 break-words">{{ $item->product_name }}</p>
                                    <p class="text-gray-500 text-[11px]">Variasi: {{ $item->variant_info }} • {{ $item->quantity }} pcs x Rp {{ number_format($item->unit_price, 0, ',', '.') }} ({{ \App\Models\Product::getPriceTierLabel($item->price_tier ?? 'best_price') }})</p>
                                    @if($item->notes)
                                        <p class="text-[10px] text-gray-400 italic">Catatan: {{ $item->notes }}</p>
                                    @endif
                                </div>
                                <div class="font-bold text-gray-900 text-right shrink-0">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($order->shipments->isNotEmpty())
                        <!-- Info Pengiriman per Tujuan (multi-alamat + resi) -->
                        <div class="rounded-2xl border border-gray-100 bg-[#F7F8FA]/60 p-4 space-y-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-700">Info Pengiriman</p>

                            <div class="space-y-3">
                                @foreach($order->shipments as $shipmentIndex => $shipment)
                                    <div class="bg-white rounded-2xl border border-gray-100 p-3.5 space-y-1.5 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-bold text-gray-800">
                                                Pengiriman {{ $shipmentIndex + 1 }} — {{ $shipment->recipient_name }}
                                                <span class="font-normal text-gray-400">({{ $shipment->total_quantity }} pcs)</span>
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold
                                                {{ $shipment->status === 'shipped' ? 'bg-cyan-100 text-cyan-800' : '' }}
                                                {{ $shipment->status === 'delivered' ? 'bg-emerald-100 text-emerald-800' : '' }}
                                                {{ $shipment->status === 'pending' ? 'bg-amber-100 text-amber-800' : '' }}
                                                {{ $shipment->status === 'cancelled' ? 'bg-red-100 text-red-800' : '' }}">
                                                {{ $shipment->getStatusLabel() }}
                                            </span>
                                        </div>

                                        <p class="text-[11px] text-gray-500">
                                            Tujuan: {{ $shipment->full_address }}
                                        </p>

                                        <p class="text-[11px] text-gray-500">
                                            Produk:
                                            @foreach($shipment->items as $shipmentItem)
                                                {{ $shipmentItem->orderItem?->product_name ?? 'Produk' }}
                                                @if($shipmentItem->orderItem?->variant_info)
                                                    ({{ $shipmentItem->orderItem->variant_info }})
                                                @endif
                                                x{{ $shipmentItem->quantity }} pcs{{ $loop->last ? '' : ', ' }}
                                            @endforeach
                                        </p>

                                        @if($shipment->tracking_number)
                                            <p class="text-[11px] text-gray-700">
                                                No. Resi: <strong>{{ $shipment->tracking_number }}</strong>
                                            </p>
                                        @endif

                                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                            @if($shipment->tracking_proof_url)
                                                <button type="button"
                                                        onclick="openTrackingProof('{{ $shipment->tracking_proof_url }}', '{{ $order->order_number }} - Pengiriman {{ $shipmentIndex + 1 }}')"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                    Lihat Bukti Resi
                                                </button>
                                            @elseif(! $shipment->tracking_number)
                                                <span class="text-[11px] text-gray-400 italic">Resi belum tersedia</span>
                                            @endif

                                            @if($shipment->shipped_at)
                                                <span class="text-[11px] text-gray-400">
                                                    Dikirim {{ $shipment->shipped_at->format('d M Y, H:i') }} WIB
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Footer Kartu -->
                    <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div class="text-gray-500">
                            Penerima: <strong>{{ $order->customer_name }}</strong> ({{ $order->customer_phone }})
                        </div>
                        <div class="text-right">
                            <span class="text-gray-500">Total Pembayaran:</span>
                            <span class="text-base font-bold text-[#344054] ml-2">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if(in_array($order->status, ['pending', 'confirmed']))
                        <div class="flex flex-col sm:flex-row sm:justify-end gap-2 border-t border-gray-100 pt-4">
                            <button type="button"
                                    onclick="openReconfirmModal('{{ $order->id }}', '{{ $order->order_number }}')"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold bg-[#111827] hover:bg-[#344054] text-white transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                Konfirmasi Ulang
                            </button>

                            @if($order->status === 'pending')
                                <button type="button"
                                        onclick="openCancelOrderModal(this)"
                                        data-cancel-url="{{ route('orders.cancel', $order) }}"
                                        data-order-number="{{ $order->order_number }}"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 transition">
                                    Batalkan Pesanan
                                </button>
                            @endif
                        </div>
                    @endif

                </div>
            @endforeach
        </div>

        @if($orders->contains(fn ($order) => $order->status === 'pending'))
            <!-- Modal Konfirmasi Pembatalan Pesanan -->
            <div id="cancelOrderModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="cancelOrderModalTitle">
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeCancelOrderModal()"></div>

                <div class="relative bg-white rounded-3xl border border-gray-100 shadow-xl w-full max-w-md p-6 space-y-5">
                    <div class="space-y-2">
                        <div class="w-12 h-12 rounded-full bg-red-50 text-red-600 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                        <h3 id="cancelOrderModalTitle" class="font-serif text-lg font-bold text-gray-900">Batalkan Pesanan?</h3>
                        <p class="text-sm text-gray-600">
                            Anda yakin ingin membatalkan pesanan <span id="cancelOrderNumber" class="font-bold text-gray-900"></span>?
                            Stok barang akan dikembalikan dan pesanan tidak dapat dipulihkan.
                        </p>
                    </div>

                    <form id="cancelOrderForm" method="POST" action="" class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        @csrf
                        <button type="button" onclick="closeCancelOrderModal()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-100 transition">
                            Jangan Batalkan
                        </button>
                        <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-red-600 hover:bg-red-700 text-white transition">
                            Ya, Batalkan Pesanan
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Modal Bukti Resi Pengiriman -->
        <div id="trackingProofModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="trackingProofTitle">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closeTrackingProof()"></div>

            <div class="relative bg-white rounded-3xl border border-gray-100 shadow-xl w-full max-w-lg p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <h3 id="trackingProofTitle" class="font-serif text-lg font-bold text-gray-900">Bukti Resi Pengiriman</h3>
                        <p id="trackingProofSubtitle" class="text-xs text-gray-500"></p>
                    </div>
                    <button type="button" onclick="closeTrackingProof()" class="text-gray-400 hover:text-gray-700 text-lg leading-none">&times;</button>
                </div>

                <img id="trackingProofImage" src="" alt="Bukti resi pengiriman"
                     class="w-full max-h-[70vh] object-contain rounded-2xl border border-gray-100 bg-[#F7F8FA]">
            </div>
        </div>

        <!-- Modal Konfirmasi Ulang Pesanan -->
        <div id="reconfirmModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="reconfirmModalTitle">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeReconfirmModal()"></div>

            <div class="relative bg-white rounded-3xl border border-gray-100 shadow-xl w-full max-w-md p-6 space-y-4">
                <div class="space-y-1">
                    <h3 id="reconfirmModalTitle" class="font-serif text-lg font-bold text-gray-900">Konfirmasi Ulang Pesanan</h3>
                    <p class="text-xs text-gray-500">
                        Kirim pesan singkat ke admin untuk mempercepat konfirmasi pesanan
                        <span id="reconfirmOrderNumber" class="font-bold text-gray-800"></span>
                    </p>
                </div>

                <form id="reconfirmForm" method="POST" action="" class="space-y-3">
                    @csrf
                    <input type="hidden" name="order_id" value="{{ old('order_id') }}">
                    <input type="hidden" name="order_number" value="{{ old('order_number') }}">

                    <div>
                        <label for="reconfirmMessage" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1.5">Pesan untuk Admin (Opsional)</label>
                        <textarea name="message" id="reconfirmMessage" rows="3" maxlength="500"
                                  placeholder="Contoh: Admin, saya sudah transfer BCA Rp 150.000 tadi jam 10.00 ya..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs">{{ old('message') }}</textarea>
                        @error('message')
                            <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" onclick="closeReconfirmModal()" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-100 transition">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-[#111827] hover:bg-[#344054] text-white shadow-xs transition">
                            Kirim Konfirmasi Ulang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            const reconfirmUrlTemplate = @json(route('orders.reconfirm', '__ORDER__'));

            function openReconfirmModal(orderId, orderNumber) {
                const modal = document.getElementById('reconfirmModal');

                document.getElementById('reconfirmForm').action = reconfirmUrlTemplate.replace('__ORDER__', orderId);
                document.getElementById('reconfirmOrderNumber').textContent = orderNumber;

                modal.classList.remove('hidden');
                document.getElementById('reconfirmMessage').focus();
            }

            function closeReconfirmModal() {
                document.getElementById('reconfirmModal').classList.add('hidden');
            }

            function openCancelOrderModal(button) {
                const modal = document.getElementById('cancelOrderModal');

                document.getElementById('cancelOrderForm').action = button.dataset.cancelUrl;
                document.getElementById('cancelOrderNumber').textContent = button.dataset.orderNumber;

                modal.classList.remove('hidden');
                modal.querySelector('button[type="submit"]').focus();
            }

            function closeCancelOrderModal() {
                document.getElementById('cancelOrderModal').classList.add('hidden');
            }

            function openTrackingProof(imageUrl, subtitle) {
                const modal = document.getElementById('trackingProofModal');

                document.getElementById('trackingProofImage').src = imageUrl;
                document.getElementById('trackingProofSubtitle').textContent = subtitle ?? '';

                modal.classList.remove('hidden');
            }

            function closeTrackingProof() {
                const modal = document.getElementById('trackingProofModal');

                modal.classList.add('hidden');
                document.getElementById('trackingProofImage').src = '';
            }

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeReconfirmModal();
                    closeCancelOrderModal();
                    closeTrackingProof();
                }
            });

            @if($errors->has('message'))
                // Buka kembali modal saat validasi pesan gagal
                openReconfirmModal('{{ old('order_id') }}', '{{ old('order_number') }}');
            @endif
        </script>

        <div class="pt-4">
            {{ $orders->links() }}
        </div>
    @endif

</div>
@endsection
