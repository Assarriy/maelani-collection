<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Maelani Collection - Koleksi Pilihan untuk Muslimah' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Meta tags halaman (mis. Open Graph untuk pratinjau link share) -->
    @yield('meta')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-[#F7F8FA] text-[#111827] font-sans antialiased selection:bg-[#C9A227]/20 selection:text-[#111827]">

    <div class="bg-[#111827] px-4 py-2 text-center text-[11px] font-medium text-white/90 sm:text-xs">
        Koleksi Muslimah pilihan · Diskon otomatis berdasarkan jumlah pcs
    </div>

    <!-- Main Navigation Bar -->
    <header class="sticky top-0 z-50 border-b border-[#E5E7EB] bg-white/95 backdrop-blur-md transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                
                <!-- Logo & Brand -->
                <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-3 group shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Maelani Collection" class="h-14 w-auto object-contain transition-transform duration-300 group-hover:scale-105 sm:h-16">
                </a>

                <!-- Desktop Navigation Links -->
                <nav class="hidden lg:flex items-center gap-5 lg:gap-8">
                    <a href="{{ route('home') }}" class="text-sm font-semibold hover:text-[#111827] transition {{ request()->routeIs('home') ? 'text-[#111827]' : 'text-gray-700' }}">
                        Beranda
                    </a>
                    @if(! empty($navEvent))
                        <a href="{{ route('event.show', $navEvent->slug) }}" class="text-sm font-semibold hover:text-rose-600 transition {{ request()->routeIs('event.show') ? 'text-rose-600' : 'text-rose-500' }} flex items-center gap-1.5" title="Event: {{ $navEvent->name }}">
                            <span class="inline-block w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            Event
                        </a>
                    @endif
                    <a href="{{ route('catalog.index') }}" class="text-sm font-semibold hover:text-[#111827] transition {{ request()->routeIs('catalog.index') ? 'text-[#111827]' : 'text-gray-700' }}">
                        Katalog
                    </a>
                    @auth
                        <a href="{{ route('orders.history') }}" class="text-sm font-semibold hover:text-[#111827] transition {{ request()->routeIs('orders.history') ? 'text-[#111827]' : 'text-gray-700' }}">
                            Riwayat Pesanan
                        </a>
                        <a href="{{ route('orders.billing.index') }}" class="text-sm font-semibold hover:text-[#111827] transition {{ request()->routeIs('orders.billing*') ? 'text-[#111827]' : 'text-gray-700' }}">
                            Rincian Tagihan
                        </a>
                    @endauth
                </nav>

                <!-- Actions: Cart & Auth -->
                <div class="flex items-center gap-2 sm:gap-4">
                    @auth
                        <!-- Badge Tipe Akun -->
                        <div class="hidden lg:flex flex-col items-end max-w-[8.5rem]">
                            <span class="text-xs font-bold text-gray-900 leading-tight truncate w-full text-right">{{ auth()->user()->name }}</span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full mt-0.5
                                {{ auth()->user()->role === 'admin' ? 'bg-purple-100 text-purple-700' : '' }}
                                {{ auth()->user()->role === 'owner' ? 'bg-indigo-100 text-indigo-700' : '' }}
                                {{ auth()->user()->role === 'agen' ? 'bg-emerald-100 text-emerald-800' : '' }}
                                {{ auth()->user()->role === 'sub_agen' ? 'bg-blue-100 text-blue-800' : '' }}
                                {{ auth()->user()->role === 'reseller' ? 'bg-amber-100 text-amber-800' : '' }}
                                {{ auth()->user()->role === 'mitra' ? 'bg-gray-100 text-gray-700' : '' }}">
                                {{ auth()->user()->getRoleName() }}
                            </span>
                        </div>

                        <!-- Tombol Keranjang -->
                        <a href="{{ route('cart.index') }}" class="relative p-2.5 rounded-full bg-[#F7F8FA] hover:bg-[#F7F8FA] text-[#344054] transition" title="Keranjang Belanja">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                            @php
                                $cartCount = auth()->user()->cartItems()->count();
                            @endphp
                            <span id="cartCountBadge" class="absolute -top-1 -right-1 bg-[#111827] text-white text-[11px] font-bold w-5 h-5 rounded-full flex items-center justify-center shadow-xs"
                                  @if($cartCount === 0) style="display: none;" @endif>
                                {{ $cartCount }}
                            </span>
                        </a>

                        <!-- Dropdown Menu / User Links -->
                        <div class="relative group">
                            <button type="button" id="userMenuButton" aria-haspopup="true" aria-expanded="false" class="flex items-center gap-2 p-1.5 rounded-full hover:bg-gray-100 transition">
                                <div class="w-9 h-9 rounded-full bg-[#111827] text-white flex items-center justify-center font-bold text-sm">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </div>
                            </button>

                            <div id="userMenu" class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 hidden md:group-hover:block transition-all z-50">
                                <div class="px-4 py-2 border-b border-gray-100">
                                    <p class="text-xs text-gray-400">Masuk sebagai</p>
                                    <p class="text-sm font-bold text-gray-800 truncate">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-[#111827] font-semibold mt-0.5">{{ auth()->user()->getRoleName() }}</p>
                                </div>

                                @if(auth()->user()->hasAdminAccess())
                                    <a href="/admin" class="flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-purple-700 hover:bg-purple-50 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        {{ auth()->user()->isOwner() ? 'Panel Pemantauan' : 'Admin Panel Filament' }}
                                    </a>
                                @endif

                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 text-xs text-gray-700 hover:bg-[#F7F8FA] transition">
                                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 10-4 0v4m-2 0h8a2 2 0 012 2v5H5v-5a2 2 0 012-2zm3 0V7a4 4 0 118 0v4"/></svg>
                                    Edit Profil
                                </a>

                                <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-2.5 text-xs text-red-600 hover:bg-red-50 transition text-left">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        Keluar (Logout)
                                    </button>
                                </form>
                            </div>
                        </div>

                    @else
                        <!-- Pengunjung Belum Login -->
                        <a href="{{ route('login') }}" class="text-xs font-semibold text-[#344054] hover:text-[#111827] transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-3 sm:px-4 py-2 rounded-xl text-[11px] sm:text-xs font-semibold bg-[#111827] hover:bg-[#344054] text-white shadow-xs transition duration-200">
                            Daftar Akun
                        </a>
                    @endauth

                    <!-- Tombol Menu (Mobile & Tablet) -->
                    <button type="button" id="mobileMenuButton" aria-controls="mobileMenu" aria-expanded="false" aria-label="Buka menu"
                            class="lg:hidden p-2.5 rounded-full bg-[#F7F8FA] hover:bg-[#F7F8FA] text-[#344054] transition">
                        <svg id="mobileMenuIconOpen" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <svg id="mobileMenuIconClose" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Menu Mobile & Tablet -->
            <div id="mobileMenu" class="hidden lg:hidden max-h-[calc(100vh-5rem)] overflow-y-auto">
                <nav class="pt-2 pb-3 space-y-1 border-t border-gray-100">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('home') ? 'bg-[#F7F8FA] text-[#111827]' : 'text-gray-700 hover:bg-[#F7F8FA] hover:text-[#111827]' }}">
                        Beranda
                    </a>
                    @if(! empty($navEvent))
                        <a href="{{ route('event.show', $navEvent->slug) }}" class="flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('event.show') ? 'bg-rose-50 text-rose-600' : 'text-rose-500 hover:bg-rose-50' }}">
                            <span class="inline-block w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            Event
                        </a>
                    @endif
                    <a href="{{ route('catalog.index') }}" class="flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('catalog.index') ? 'bg-[#F7F8FA] text-[#111827]' : 'text-gray-700 hover:bg-[#F7F8FA] hover:text-[#111827]' }}">
                        Katalog
                    </a>
                    @auth
                        <a href="{{ route('orders.history') }}" class="flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('orders.history') ? 'bg-[#F7F8FA] text-[#111827]' : 'text-gray-700 hover:bg-[#F7F8FA] hover:text-[#111827]' }}">
                            Riwayat Pesanan
                        </a>
                        <a href="{{ route('orders.billing.index') }}" class="flex items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('orders.billing*') ? 'bg-[#F7F8FA] text-[#111827]' : 'text-gray-700 hover:bg-[#F7F8FA] hover:text-[#111827]' }}">
                            Rincian Tagihan
                        </a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <!-- Floating Toast Notifications (Overlay agar tidak menggeser atau menabrak Hero Action) -->
    <div id="toastContainer" class="fixed top-24 inset-x-4 sm:inset-x-auto sm:right-8 z-50 flex flex-col gap-3 max-w-sm sm:max-w-md sm:w-full pointer-events-none">
        @if(session('success'))
            <div id="toastSuccess" class="pointer-events-auto bg-white/95 backdrop-blur-md border border-emerald-200/80 text-gray-800 p-4 rounded-2xl shadow-xl flex items-start gap-3 transition-all duration-300 transform translate-y-0 opacity-100">
                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="flex-1 pr-2">
                    <h5 class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Berhasil</h5>
                    <p class="text-xs text-gray-700 mt-0.5 leading-relaxed">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="dismissToast('toastSuccess')" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div id="toastError" class="pointer-events-auto bg-white/95 backdrop-blur-md border border-red-200/80 text-gray-800 p-4 rounded-2xl shadow-xl flex items-start gap-3 transition-all duration-300 transform translate-y-0 opacity-100">
                <div class="w-8 h-8 rounded-full bg-red-100 text-red-700 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div class="flex-1 pr-2">
                    <h5 class="text-xs font-bold text-red-800 uppercase tracking-wider">Perhatian</h5>
                    <p class="text-xs text-gray-700 mt-0.5 leading-relaxed">{{ session('error') }}</p>
                </div>
                <button type="button" onclick="dismissToast('toastError')" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif
    </div>

    <!-- Main Content Body -->
    <main class="flex-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="mt-20 border-t border-[#E5E7EB] bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 md:grid-cols-[1.4fr_.6fr_.8fr]">
                <div class="space-y-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Maelani Collection" class="h-12 w-auto object-contain">
                    <p class="max-w-md text-sm leading-6 text-[#667085]">Busana muslimah, mukena, dan aksesoris dengan pilihan bahan nyaman untuk aktivitas sehari-hari maupun acara spesial.</p>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-[#111827]">Belanja</h4>
                    <div class="mt-3 space-y-2 text-sm text-[#667085]">
                        <a class="block hover:text-[#111827]" href="{{ route('catalog.index') }}">Katalog</a>
                        <a class="block hover:text-[#111827]" href="{{ route('home', ['type' => 'ready_stock']) }}">Ready Stock</a>
                        <a class="block hover:text-[#111827]" href="{{ route('home', ['type' => 'pre_order']) }}">Pre-Order</a>
                    </div>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-[#111827]">Bantuan</h4>
                    <div class="mt-3 space-y-2 text-sm text-[#667085]">
                        <p>{{ \App\Models\Setting::get('address', 'Indonesia') }}</p>
                        <a class="block hover:text-[#111827]" href="https://wa.me/{{ \App\Models\Setting::getWhatsAppFormatted() }}" target="_blank">WhatsApp Admin</a>
                    </div>
                </div>
            </div>
            <div class="mt-8 flex flex-col gap-2 border-t border-[#E5E7EB] pt-5 text-xs text-[#98A2B3] sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} Maelani Collection</p>
                <p>Pengiriman tersedia ke seluruh Indonesia</p>
            </div>
        </div>
    </footer>

    @livewireScripts
    <script>
        function dismissToast(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add('opacity-0', '-translate-y-2');
                setTimeout(() => el.remove(), 300);
            }
        }

        /**
         * Toast dinamis untuk umpan balik dari sisi klien (mis. salin link).
         * @param {string} message - Pesan yang ditampilkan.
         * @param {'success'|'error'} type - Varian toast.
         */
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            if (!container) return;

            const isError = type === 'error';
            const toast = document.createElement('div');
            toast.id = 'toastDynamic' + Date.now();
            toast.className = 'pointer-events-auto bg-white/95 backdrop-blur-md text-gray-800 p-4 rounded-2xl shadow-xl flex items-start gap-3 transition-all duration-300 transform translate-y-0 opacity-100 border ' +
                (isError ? 'border-red-200/80' : 'border-emerald-200/80');

            const badge = document.createElement('div');
            badge.className = 'w-8 h-8 rounded-full flex items-center justify-center shrink-0 mt-0.5 ' +
                (isError ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700');
            badge.innerHTML = isError
                ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>'
                : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';

            const body = document.createElement('div');
            body.className = 'flex-1 pr-2';

            const title = document.createElement('h5');
            title.className = 'text-xs font-bold uppercase tracking-wider ' + (isError ? 'text-red-800' : 'text-emerald-800');
            title.textContent = isError ? 'Perhatian' : 'Berhasil';

            const text = document.createElement('p');
            text.className = 'text-xs text-gray-700 mt-0.5 leading-relaxed';
            text.textContent = message;

            body.append(title, text);

            const close = document.createElement('button');
            close.type = 'button';
            close.setAttribute('aria-label', 'Tutup');
            close.className = 'text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 transition';
            close.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
            close.addEventListener('click', () => dismissToast(toast.id));

            toast.append(badge, body, close);
            container.appendChild(toast);
            setTimeout(() => dismissToast(toast.id), 5000);
        }

        // Auto dismiss setelah 5 detik
        setTimeout(() => {
            ['toastSuccess', 'toastError'].forEach(id => {
                const el = document.getElementById(id);
                if (el) dismissToast(id);
            });
        }, 5000);

        // Dropdown profile: toggle via klik (menyokong touch/mobile), hover tetap berlaku di desktop
        (function () {
            const button = document.getElementById('userMenuButton');
            const menu = document.getElementById('userMenu');
            if (!button || !menu) return;

            const setOpen = (open) => {
                menu.classList.toggle('hidden', !open);
                button.setAttribute('aria-expanded', String(open));
            };

            button.addEventListener('click', (event) => {
                event.stopPropagation();
                setOpen(menu.classList.contains('hidden'));
            });

            // Tutup menu saat menekan Escape
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') setOpen(false);
            });

            // Tutup menu saat tap/klik di luar menu (area sentuh diperbesar agar nyaman di mobile)
            document.addEventListener('click', (event) => {
                if (menu.classList.contains('hidden')) return;
                if (menu.contains(event.target) || button.contains(event.target)) return;
                setOpen(false);
            });
        })();

        // Menu navigasi mobile & tablet (burger)
        (function () {
            const button = document.getElementById('mobileMenuButton');
            const menu = document.getElementById('mobileMenu');
            if (!button || !menu) return;

            const iconOpen = document.getElementById('mobileMenuIconOpen');
            const iconClose = document.getElementById('mobileMenuIconClose');

            const setOpen = (open) => {
                menu.classList.toggle('hidden', !open);
                button.setAttribute('aria-expanded', String(open));
                button.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');

                if (iconOpen && iconClose) {
                    iconOpen.classList.toggle('hidden', open);
                    iconClose.classList.toggle('hidden', !open);
                }
            };

            button.addEventListener('click', (event) => {
                event.stopPropagation();
                setOpen(menu.classList.contains('hidden'));
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') setOpen(false);
            });

            document.addEventListener('click', (event) => {
                if (menu.classList.contains('hidden')) return;
                if (menu.contains(event.target) || button.contains(event.target)) return;
                setOpen(false);
            });

            // Tutup otomatis saat layar melebar ke ukuran desktop
            window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
                if (event.matches) setOpen(false);
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
