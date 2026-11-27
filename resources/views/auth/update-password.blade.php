@extends('layouts.app', ['title' => 'Ubah Sandi - Maelani Collection'])

@section('content')
<main class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <section class="bg-white rounded-3xl border border-[#E5E7EB]/60 p-6 sm:p-8 shadow-sm space-y-6">
        <header class="space-y-2">
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900">Ubah Sandi</h1>
            <p class="text-sm text-gray-500">Masukkan sandi sementara yang diberikan admin, lalu buat sandi baru untuk akun Anda.</p>
        </header>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-sm font-semibold text-gray-700 mb-1.5">Sandi sementara / saat ini</label>
                <input type="password" name="current_password" id="current_password" required autocomplete="current-password"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                @error('current_password')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-gray-700 mb-1.5">Sandi baru</label>
                <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
                <p class="text-xs text-gray-500 mt-1">Minimal 8 karakter.</p>
                @error('password')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-gray-700 mb-1.5">Konfirmasi sandi baru</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#111827] text-sm">
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm bg-[#111827] hover:bg-[#344054] text-white transition shadow-sm">
                Simpan Sandi Baru
            </button>
        </form>
    </section>
</main>
@endsection
