@extends('layouts.app', ['title' => 'Edit Profil - Maelani Collection'])

@section('content')
<main class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="space-y-6">
        <header class="space-y-2">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#111827]">Pengaturan Akun</p>
            <h1 class="font-serif text-3xl font-bold text-gray-900 sm:text-4xl">Edit Profil</h1>
            <p class="text-sm leading-6 text-gray-600">Perbarui nama, alamat default, dan sandi akun Anda.</p>
        </header>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="space-y-5 rounded-3xl border border-[#E5E7EB]/60 bg-white p-6 shadow-sm sm:p-8">
                <div class="space-y-1">
                    <h2 class="font-serif text-xl font-bold text-gray-900">Informasi Profil</h2>
                    <p class="text-sm text-gray-500">Alamat ini akan digunakan sebagai alamat default saat berbelanja.</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="mb-1.5 block text-sm font-semibold text-gray-700">Nama Lengkap</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', auth()->user()->name) }}"
                            required
                            maxlength="255"
                            autocomplete="name"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-[#111827] focus:ring-2 focus:ring-[#111827]/20"
                        >
                        @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="address" class="mb-1.5 block text-sm font-semibold text-gray-700">Kota / Wilayah</label>
                        <input
                            id="address"
                            name="address"
                            type="text"
                            value="{{ old('address', auth()->user()->address) }}"
                            maxlength="255"
                            autocomplete="address-level2"
                            placeholder="Contoh: Bandung, Jawa Barat"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-[#111827] focus:ring-2 focus:ring-[#111827]/20"
                        >
                        @error('address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address_detail" class="mb-1.5 block text-sm font-semibold text-gray-700">Alamat Lengkap Default</label>
                        <textarea
                            id="address_detail"
                            name="address_detail"
                            rows="3"
                            maxlength="1000"
                            autocomplete="street-address"
                            placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan, dan kode pos"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-[#111827] focus:ring-2 focus:ring-[#111827]/20"
                        >{{ old('address_detail', auth()->user()->address_detail) }}</textarea>
                        @error('address_detail')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="space-y-5 rounded-3xl border border-[#E5E7EB]/60 bg-white p-6 shadow-sm sm:p-8">
                <div class="space-y-1">
                    <h2 class="font-serif text-xl font-bold text-gray-900">Ubah Sandi</h2>
                    <p class="text-sm text-gray-500">Kosongkan bagian ini jika tidak ingin mengganti sandi.</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="current_password" class="mb-1.5 block text-sm font-semibold text-gray-700">Sandi Saat Ini</label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-[#111827] focus:ring-2 focus:ring-[#111827]/20"
                        >
                        @error('current_password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-gray-700">Sandi Baru</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            minlength="8"
                            autocomplete="new-password"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-[#111827] focus:ring-2 focus:ring-[#111827]/20"
                        >
                        <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter.</p>
                        @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-gray-700">Konfirmasi Sandi Baru</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            minlength="8"
                            autocomplete="new-password"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-[#111827] focus:ring-2 focus:ring-[#111827]/20"
                        >
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#111827] px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#344054] focus:outline-none focus:ring-4 focus:ring-[#111827]/25">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</main>
@endsection
