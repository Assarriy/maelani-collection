@extends('layouts.app', ['title' => 'Daftar Akun Baru - Maelani Collection'])

@section('content')
<div class="py-16 px-4 sm:px-6 lg:px-8 max-w-lg mx-auto">
    <div class="bg-white rounded-3xl border border-[#E5E7EB]/60 p-8 shadow-sm">
        
        <div class="text-center mb-8">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Maelani Collection" class="h-20 w-20 object-contain mx-auto mb-3">
            <h2 class="font-serif text-xl sm:text-2xl font-bold text-gray-900">Pendaftaran Pembeli</h2>
            <p class="text-xs text-gray-500 mt-1">Buat akun untuk mulai berbelanja koleksi Maelani Collection</p>
        </div>

        <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-gray-700 mb-1">Alamat Email *</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold text-gray-700 mb-1">Nomor WhatsApp Aktif *</label>
                <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" required placeholder="Contoh: 081234567890"
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                @error('phone')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-semibold text-gray-700 mb-1">Kata Sandi (Min. 8 Karakter) *</label>
                    <input type="password" name="password" id="password" required
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                    @error('password')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-gray-700 mb-1">Konfirmasi Kata Sandi *</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                </div>
            </div>

            <div>
                <label for="address" class="block text-xs font-semibold text-gray-700 mb-1">Kota / Domisili</label>
                <input type="text" name="address" id="address" value="{{ old('address') }}" placeholder="Contoh: Bandung, Jawa Barat"
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
            </div>

            <div>
                <label for="address_detail" class="block text-xs font-semibold text-gray-700 mb-1">Alamat Lengkap Pengiriman</label>
                <textarea name="address_detail" id="address_detail" rows="2" placeholder="Nama Jalan, Nomor, RT/RW, Kelurahan, Kecamatan"
                          class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">{{ old('address_detail') }}</textarea>
            </div>

            <div class="p-3 bg-[#F7F8FA] rounded-xl text-[11px] text-gray-600 border border-[#E5E7EB]/40">
                ✨ Diskon belanja ditentukan oleh jumlah pcs yang di-checkout, bukan jenis akun.
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm bg-[#111827] hover:bg-[#344054] text-white transition shadow-sm">
                Daftar Sebagai Mitra
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-gray-100 text-center text-xs text-gray-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-[#344054] hover:underline">Masuk ke Sini</a>
        </div>

    </div>
</div>
@endsection
