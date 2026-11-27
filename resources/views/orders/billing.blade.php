@extends('layouts.app', ['title' => 'Rincian Tagihan '.$order->order_number.' - Maelani Collection'])

@section('content')
<main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
    <a href="{{ route('orders.history') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#344054] hover:text-[#111827]">
        <span aria-hidden="true">&larr;</span>
        Kembali ke Riwayat Pesanan
    </a>

    <section class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-gray-100 pb-5">
            <div class="space-y-1">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">Rincian Tagihan</p>
                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900">{{ $order->order_number }}</h1>
                <p class="text-sm text-gray-500">{{ $order->created_at->format('d M Y, H:i') }} WIB</p>
            </div>
            <a href="{{ route('orders.invoice.pdf', $order->id) }}" download
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold bg-[#111827] hover:bg-[#344054] text-white transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Unduh Invoice
            </a>
        </div>

        <div class="rounded-xl border border-[#E5E7EB] bg-[#F7F8FA] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#667085]">Status Pesanan</p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <p class="text-lg font-bold text-[#111827]">{{ $order->getStatusLabel() }}</p>
                @if($order->getOutstandingAmount() <= 0)
                    <span class="rounded-md bg-emerald-50 px-2 py-1 text-xs font-bold text-emerald-700">Lunas</span>
                @endif
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="rounded-2xl border border-gray-100 bg-[#F7F8FA]/60 p-4">
                <p class="text-xs font-semibold text-gray-500">Total Tagihan</p>
                <p class="mt-1 text-lg font-bold text-gray-900">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-[#F7F8FA]/60 p-4">
                <p class="text-xs font-semibold text-gray-500">DP Masuk</p>
                <p class="mt-1 text-lg font-bold text-gray-900">Rp {{ number_format((float) $order->dp_amount, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-[#F7F8FA]/60 p-4">
                <p class="text-xs font-semibold text-gray-500">Pelunasan</p>
                <p class="mt-1 text-lg font-bold text-gray-900">Rp {{ number_format((float) $order->settlement_amount, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-[#E5E7EB] bg-[#F7F8FA] p-4">
                <p class="text-xs font-semibold text-[#344054]">Sisa Tagihan</p>
                <p class="mt-1 text-lg font-bold text-[#344054]">Rp {{ number_format($order->getOutstandingAmount(), 0, ',', '.') }}</p>
            </div>
        </div>

        @if($order->billing_notes)
            <div class="rounded-2xl border border-gray-100 p-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500">Catatan dari Admin</h2>
                <p class="mt-2 text-sm text-gray-700 whitespace-pre-line">{{ $order->billing_notes }}</p>
            </div>
        @endif
    </section>

    <section class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-8 shadow-xs">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-4">
            <div>
                <h2 class="font-serif text-xl font-bold text-gray-900">Rincian Pesanan</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $order->type === \App\Models\Order::TYPE_PRE_ORDER ? 'Pre-Order' : 'Ready Stock' }}</p>
            </div>
            <p class="text-sm font-bold text-gray-500">{{ $order->items->sum('quantity') }} pcs</p>
        </div>

        <div class="divide-y divide-gray-100">
            @foreach($order->items as $item)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-gray-900">{{ $item->product_name }}</p>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $item->variant_info ?: 'Standar' }} · {{ $item->quantity }} pcs × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}
                        </p>
                    </div>
                    <p class="font-bold text-gray-900 sm:text-right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</p>
                </div>
            @endforeach
        </div>

        <div class="flex justify-between gap-4 border-t border-gray-100 pt-4">
            <span class="font-bold text-gray-700">Total Tagihan</span>
            <span class="font-bold text-[#344054]">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span>
        </div>
    </section>
</main>
@endsection
