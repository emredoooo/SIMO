<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#014AAD">
    <link rel="manifest" href="/manifest.json">
    <title>@yield('title', 'SIMO — Alfa Optik')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
                    colors: {
                        alfa: {
                            blue: '#014AAD',
                            dark: '#01337A',
                            soft: '#E8F0FE',
                            red: '#FF1616',
                            navy: '#0A1935',
                        }
                    }
                }
            }
        };
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F4F7FB; color: #0F172A; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen antialiased pb-20 lg:pb-0">
    <div class="flex min-h-screen">
        <!-- Desktop Sidebar (Midnight Navy #0A1935) -->
        <aside class="hidden lg:flex lg:flex-col lg:w-64 bg-[#0A1935] text-white shrink-0 sticky top-0 h-screen p-5 justify-between">
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <img src="/images/alfa-logo.svg" alt="Alfa Optik" class="w-12 h-9 rounded-lg bg-white p-0.5 shadow-sm">
                    <div>
                        <div class="font-extrabold text-base tracking-tight leading-none">
                            <span class="text-white">ALFA</span> <span class="text-[#FF4D4D]">OPTIK</span>
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5">SIMO • Management System</div>
                    </div>
                </div>

                <nav class="space-y-1 text-sm font-medium">
                    @php
                        $navItems = [
                            ['route' => 'dashboard', 'match' => 'dashboard*', 'label' => 'Dashboard Ringkasan'],
                            ['route' => 'orders.create', 'match' => 'orders.create', 'label' => '+ Transaksi Baru (POS)'],
                            ['route' => 'orders.index', 'match' => 'orders.index', 'label' => 'Antrian Order & Faset'],
                            ['route' => 'warehouses.index', 'match' => 'warehouses.*', 'label' => 'Gudang & Matriks Lensa'],
                            ['route' => 'commissions.index', 'match' => 'commissions.*', 'label' => 'Sales & Komisi'],
                            ['route' => 'whatsapp.index', 'match' => 'whatsapp.*', 'label' => 'Bot WA & Reminder'],
                        ];
                    @endphp
                    @foreach($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           class="block px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs($item['match']) ? 'bg-[#014AAD] text-white font-bold shadow' : 'text-slate-300 hover:bg-white/10' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach

                    @if(auth()->user()?->isOwner())
                        <div class="pt-3 mt-3 border-t border-white/10 space-y-1">
                            <div class="px-3.5 text-[10px] uppercase tracking-wider text-slate-400 font-bold">Menu Owner</div>
                            <a href="{{ route('expenses.index') }}"
                               class="block px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('expenses.*') ? 'bg-[#014AAD] text-white font-bold' : 'text-slate-300 hover:bg-white/10' }}">
                                Pengeluaran & Ops
                            </a>
                            <a href="{{ route('settings.index') }}"
                               class="block px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('settings.*') ? 'bg-[#014AAD] text-white font-bold' : 'text-slate-300 hover:bg-white/10' }}">
                                Pengaturan Optik
                            </a>
                        </div>
                    @endif
                </nav>
            </div>

            <div class="bg-[#132952] rounded-xl p-3.5 space-y-2">
                <div class="text-xs font-bold text-white">{{ auth()->user()?->name }}</div>
                <div class="text-[11px] text-blue-200">
                    {{ auth()->user()?->isOwner() ? 'Owner (Semua Cabang)' : (auth()->user()?->warehouse?->name ?? 'Staff') }}
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full mt-1 text-left text-xs font-semibold text-red-300 hover:text-red-200">
                        Keluar Akun →
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Flash Notifications -->
            @if(session('success') || session('warning') || $errors->any())
                <div class="px-4 pt-3 max-w-6xl w-full mx-auto">
                    @if(session('success'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm font-semibold">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if(session('warning'))
                        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-xl text-sm font-semibold">
                            {{ session('warning') }}
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            <main class="flex-1">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Mobile Fixed Bottom Navigation (HP Kasir & Owner) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 z-40 px-1 py-1.5 grid grid-cols-5 text-[10px]">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-0.5 py-1 {{ request()->routeIs('dashboard*') ? 'text-[#014AAD] font-bold' : 'text-slate-400 font-medium' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z"/></svg>
            <span>Ringkasan</span>
        </a>
        <a href="{{ route('orders.index') }}" class="flex flex-col items-center gap-0.5 py-1 {{ request()->routeIs('orders.*') ? 'text-[#014AAD] font-bold' : 'text-slate-400 font-medium' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/></svg>
            <span>Transaksi</span>
        </a>
        <a href="{{ route('warehouses.index') }}" class="flex flex-col items-center gap-0.5 py-1 {{ request()->routeIs('warehouses.*') ? 'text-[#014AAD] font-bold' : 'text-slate-400 font-medium' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2 3 7v10l9 5 9-5V7l-9-5Z"/></svg>
            <span>Gudang</span>
        </a>
        <a href="{{ route('commissions.index') }}" class="flex flex-col items-center gap-0.5 py-1 {{ request()->routeIs('commissions.*') ? 'text-[#014AAD] font-bold' : 'text-slate-400 font-medium' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            <span>Sales</span>
        </a>
        <a href="{{ route('whatsapp.index') }}" class="flex flex-col items-center gap-0.5 py-1 {{ request()->routeIs('whatsapp.*') ? 'text-[#014AAD] font-bold' : 'text-slate-400 font-medium' }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 0 0-7.7 13.6L3 21l4.6-1.2A9 9 0 1 0 12 3Z"/></svg>
            <span>Bot WA</span>
        </a>
    </nav>

    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
    </script>
</body>
</html>
