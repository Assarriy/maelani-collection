@extends('layouts.app', ['title' => 'Masuk ke Akun - Maelani Collection'])

@section('content')
<div class="py-16 px-4 sm:px-6 lg:px-8 max-w-md mx-auto">
    <div class="bg-white rounded-3xl border border-[#E5E7EB]/60 p-8 shadow-sm">
        
        <div class="text-center mb-8">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Maelani Collection" class="h-20 w-20 object-contain mx-auto mb-3">
            <h2 class="font-serif text-xl sm:text-2xl font-bold text-gray-900">Selamat Datang Kembali</h2>
            <p class="text-xs text-gray-500 mt-1">Masuk untuk mengakses keranjang dan diskon berdasarkan jumlah pcs pesanan</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold text-gray-700 mb-1">Alamat Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-gray-700 mb-1">Kata Sandi (Password)</label>
                <input type="password" name="password" id="password" required
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                @error('password')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-gray-600">
                    <input type="checkbox" name="remember" class="rounded text-[#111827] focus:ring-[#111827]">
                    <span>Ingat Saya</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm bg-[#111827] hover:bg-[#344054] text-white transition shadow-sm">
                Masuk Sekarang
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-gray-100 text-center text-xs text-gray-500">
            Belum memiliki akun?
            <a href="{{ route('register') }}" class="font-bold text-[#344054] hover:underline">Daftar Akun Baru</a>
        </div>



    </div>
</div>
@endsection
