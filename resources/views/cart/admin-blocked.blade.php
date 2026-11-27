@extends('layouts.app', ['title' => 'Halaman Admin - Maelani Collection'])

@section('content')
<div class="relative overflow-hidden bg-gradient-to-b from-[#F7F8FA] via-[#F7F8FA]/60 to-[#F7F8FA]">

    <!-- Subtle Brand Glow -->
    <div class="absolute -top-20 -left-20 w-96 h-96 rounded-full bg-[#E5E7EB]/30 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -right-24 w-[28rem] h-[28rem] rounded-full bg-[#111827]/10 blur-3xl pointer-events-none"></div>

    <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">

        <!-- Badge -->
        <div class="flex justify-center mb-8">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#111827]/10 border border-[#111827]/25 text-xs font-semibold text-[#344054] uppercase tracking-widest">
                <span class="w-1.5 h-1.5 rounded-full bg-[#111827] animate-pulse"></span>
                Zona Admin
            </span>
        </div>

        <!-- Hero Icon -->
        <div class="flex justify-center mb-10">
            <div class="relative">
                <!-- Ring -->
                <div class="absolute -inset-3 rounded-full border-2 border-dashed border-[#111827]/30 animate-[spin_20s_linear_infinite]"></div>
                <div class="relative w-28 h-28 rounded-full bg-gradient-to-br from-[#111827] to-[#344054] shadow-lg flex items-center justify-center">
                    <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 10-8 0v4m-3 0h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2v-8a2 2 0 012-2z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Heading -->
        <div class="text-center space-y-5 mb-12">
            <h1 class="font-serif text-3xl sm:text-5xl font-bold text-gray-900 leading-tight">
                <span class="sr-only">admin ngapain belanja</span>
                admin <span class="italic text-[#344054]">ngapain</span> belanja<span class="text-[#111827]">?</span>
            </h1>
            <p class="text-gray-600 text-sm sm:text-base leading-relaxed max-w-xl mx-auto">
                Akun <strong class="text-[#344054]">admin</strong> bertugas mengelola toko dan pesanan.
                Halaman checkout hanya untuk <strong>Mitra</strong>, <strong>Reseller</strong>, dan <strong>Agen</strong>.
            </p>
        </div>

        <!-- Info Card -->
        <div class="bg-white/70 backdrop-blur rounded-2xl border border-[#E5E7EB]/60 shadow-sm p-6 sm:p-8 mb-10">
            <div class="grid sm:grid-cols-2 gap-6">

                <!-- Bisa -->
                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded-full bg-emerald-100 flex items-center justify-center">
                            <svg class="w-2.5 h-2.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        Bisa Dilakukan
                    </p>
                    <ul class="text-xs text-gray-600 space-y-2">
                        <li class="flex gap-2"><span class="text-emerald-500 mt-0.5">&#9679;</span> Kelola produk &amp; kategori</li>
                        <li class="flex gap-2"><span class="text-emerald-500 mt-0.5">&#9679;</span> Proses pesanan pembeli</li>
                        <li class="flex gap-2"><span class="text-emerald-500 mt-0.5">&#9679;</span> Atur pengaturan toko</li>
                        <li class="flex gap-2"><span class="text-emerald-500 mt-0.5">&#9679;</span> Rekap pre-order</li>
                    </ul>
                </div>

                <!-- Tidak Bisa -->
                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-600 flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded-full bg-rose-100 flex items-center justify-center">
                            <svg class="w-2.5 h-2.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                        </span>
                        Tidak Bisa
                    </p>
                    <ul class="text-xs text-gray-600 space-y-2">
                        <li class="flex gap-2"><span class="text-rose-400 mt-0.5">&#9679;</span> Checkout / pesan produk</li>
                        <li class="flex gap-2"><span class="text-rose-400 mt-0.5">&#9679;</span> Gunakan fitur keranjang</li>
                        <li class="flex gap-2"><span class="text-rose-400 mt-0.5">&#9679;</span> Akses WhatsApp checkout</li>
                    </ul>
                </div>

            </div>
        </div>

        <!-- CTA Buttons -->
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="/admin"
               class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-xl text-sm font-bold bg-[#111827] hover:bg-[#344054] text-white shadow-md hover:shadow-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Panel Admin
            </a>
            <a href="{{ route('home') }}"
               class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-xl text-sm font-bold bg-white hover:bg-[#F7F8FA] text-[#344054] border border-[#E5E7EB] shadow-sm transition">
                Kembali ke Beranda
            </a>
        </div>

        <!-- Footer hint -->
        <p class="text-center text-xs text-gray-400 mt-10 italic">
            Ingin belanja? Logout dulu, lalu masuk dengan akun Mitra / Reseller / Agen.
        </p>

    </div>
</div>
@endsection
