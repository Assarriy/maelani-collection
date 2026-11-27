@extends('layouts.app', ['title' => 'Rincian Tagihan - Maelani Collection'])

@section('content')
<main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
    <header class="space-y-2">
        <h1 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900">Rincian Tagihan</h1>
        <p class="text-sm text-gray-500">Daftar tagihan pesanan Anda berdasarkan nomor order.</p>
    </header>

    @include('orders.partials.status-filter', [
        'filterRoute' => 'orders.billing.index',
        'statusOptions' => $statusOptions,
        'selectedStatus' => $selectedStatus,
    ])

    @if($orders->isEmpty())
        <section class="bg-white rounded-3xl border border-gray-100 p-10 sm:p-12 text-center space-y-3 shadow-xs">
            <div class="w-14 h-14 rounded-full bg-[#F7F8FA] text-[#344054] flex items-center justify-center mx-auto text-xl" aria-hidden="true">Rp</div>
            @if($selectedStatus)
                <h2 class="font-bold text-gray-800">Tidak Ada Tagihan dengan Status {{ $statusOptions[$selectedStatus] }}</h2>
                <p class="text-sm text-gray-500">Coba pilih status lain atau tampilkan semua tagihan.</p>
                <a href="{{ route('orders.billing.index') }}" class="inline-flex px-5 py-2.5 rounded-xl text-sm font-bold bg-[#111827] text-white hover:bg-[#344054] transition">
                    Tampilkan Semua Tagihan
                </a>
            @else
                <h2 class="font-bold text-gray-800">Belum Ada Tagihan</h2>
                <p class="text-sm text-gray-500">Tagihan pesanan Anda akan muncul di sini.</p>
                <a href="{{ route('catalog.index') }}" class="inline-flex px-5 py-2.5 rounded-xl text-sm font-bold bg-[#111827] text-white hover:bg-[#344054] transition">
                    Lihat Katalog
                </a>
            @endif
        </section>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <article class="bg-white rounded-3xl border border-gray-100 p-5 sm:p-6 shadow-xs space-y-4">
                    <header class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 border-b border-gray-100 pb-4">
                        <div class="space-y-2">
                            <a href="{{ route('orders.billing', $order->order_number) }}" class="font-bold text-base text-[#344054] hover:text-[#111827]">
                                {{ $order->order_number }}
                            </a>
                            <div>
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold {{ $order->type === \App\Models\Order::TYPE_PRE_ORDER ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $order->type === \App\Models\Order::TYPE_PRE_ORDER ? 'Pre-Order' : 'Ready Stock' }}
                                </span>
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold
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
                            </div>
                        </div>
                    </header>

                    <div class="divide-y divide-gray-100">
                        @foreach($order->items as $item)
                            <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-sm">
                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-900">{{ $item->product_name }}</p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Jenis / Variasi: {{ $item->variant_info ?: 'Standar' }}
                                    </p>
                                </div>
                                <p class="shrink-0 font-semibold text-gray-700">{{ $item->quantity }} pcs</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 border-t border-gray-100 pt-4">
                        <div class="rounded-2xl border border-gray-100 bg-[#F7F8FA]/60 p-3">
                            <p class="text-xs font-semibold text-gray-500">Total Tagihan</p>
                            <p class="mt-1 font-bold text-gray-900">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-gray-100 bg-[#F7F8FA]/60 p-3">
                            <p class="text-xs font-semibold text-gray-500">DP Masuk</p>
                            <p class="mt-1 font-bold text-gray-900">Rp {{ number_format((float) $order->dp_amount, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-gray-100 bg-[#F7F8FA]/60 p-3">
                            <p class="text-xs font-semibold text-gray-500">Pelunasan</p>
                            <p class="mt-1 font-bold text-gray-900">Rp {{ number_format((float) $order->settlement_amount, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-[#E5E7EB] bg-[#F7F8FA] p-3">
                            <p class="text-xs font-semibold text-[#344054]">Sisa Tagihan</p>
                            <p class="mt-1 font-bold text-[#344054]">Rp {{ number_format($order->getOutstandingAmount(), 0, ',', '.') }}</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-4">
                        <a href="{{ route('orders.billing', $order->order_number) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                            Lihat Rincian Tagihan
                        </a>
                        <a href="{{ route('orders.invoice.pdf', $order->id) }}" download
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-[#111827] hover:bg-[#344054] text-white transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Unduh Invoice
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="pt-2">
            {{ $orders->links() }}
        </div>
    @endif
</main>
@endsection
