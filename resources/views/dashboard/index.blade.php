@extends('layouts.app')

@section('title', 'Dashboard — SIMO Alfa Optik')

@section('content')
<!-- Mobile Blue Brand Header -->
<div class="bg-[#014AAD] text-white px-4 pt-4 pb-5 lg:hidden">
    <div class="flex items-center justify-between mb-3">
        <div class="flex items-center gap-2.5">
            <img src="/images/alfa-logo.svg" alt="Alfa Optik" class="w-11 h-8 rounded-lg bg-white p-0.5">
            <div>
                <div class="text-[10px] font-bold text-blue-200 tracking-wider">ALFA OPTIK</div>
                <div class="text-base font-extrabold leading-tight">Halo, {{ explode(' ', $user->name)[0] }}</div>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ ($botStatus['connected'] ?? false) ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
            {{ ($botStatus['connected'] ?? false) ? 'WA Bot Online' : 'WA Bot Offline' }}
        </span>
    </div>

    @if($user->isOwner())
        <div class="flex gap-1.5 overflow-x-auto pb-2">
            <a href="{{ route('dashboard', ['period' => $period]) }}"
               class="px-3 py-1 rounded-full text-[11px] font-bold whitespace-nowrap {{ $warehouseId === 0 ? 'bg-white text-[#01337A]' : 'bg-[#01337A] text-blue-100' }}">
                Semua Cabang
            </a>
            @foreach($warehouses->where('type', 'branch') as $w)
                <a href="{{ route('dashboard', ['period' => $period, 'warehouse_id' => $w->id]) }}"
                   class="px-3 py-1 rounded-full text-[11px] font-bold whitespace-nowrap {{ $warehouseId === $w->id ? 'bg-white text-[#01337A]' : 'bg-[#01337A] text-blue-100' }}">
                    {{ $w->name }}
                </a>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-4 gap-1 bg-[#01337A] p-1 rounded-xl text-[11px]">
        @foreach(['today' => 'Hari Ini', 'week' => 'Minggu', 'month' => 'Bulan Ini', 'year' => 'Tahun'] as $pk => $pl)
            <a href="{{ route('dashboard', ['period' => $pk, 'warehouse_id' => $warehouseId]) }}"
               class="text-center py-1.5 rounded-lg font-semibold {{ $period === $pk ? 'bg-white text-[#01337A] font-bold' : 'text-blue-200' }}">
                {{ $pl }}
            </a>
        @endforeach
    </div>
</div>

<div class="max-w-6xl mx-auto p-4 lg:p-6 space-y-4">
    <!-- Desktop Header Bar -->
    <div class="hidden lg:flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Ringkasan Eksekutif {{ $user->isOwner() ? 'Owner' : 'Cabang' }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Periode: {{ $periodLabel }} • Realtime</p>
        </div>
        <div class="flex items-center gap-2">
            @if($user->isOwner())
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <select name="warehouse_id" onchange="this.form.submit()" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        <option value="0">Semua Cabang (2)</option>
                        @foreach($warehouses as $w)
                            <option value="{{ $w->id }}" @selected($warehouseId === $w->id)>{{ $w->name }}</option>
                        @endforeach
                    </select>
                    <select name="period" onchange="this.form.submit()" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                        <option value="today" @selected($period === 'today')>Hari Ini</option>
                        <option value="week" @selected($period === 'week')>Minggu Ini</option>
                        <option value="month" @selected($period === 'month')>Bulan Ini</option>
                        <option value="year" @selected($period === 'year')>Tahun Ini</option>
                    </select>
                </form>
            @endif
            <a href="{{ route('dashboard.export', ['period' => $period, 'warehouse_id' => $warehouseId]) }}"
               class="bg-[#014AAD] hover:bg-[#01337A] text-white text-xs font-bold px-4 py-2 rounded-xl shadow-sm">
                Export CSV / Excel
            </a>
            <a href="{{ route('orders.create') }}"
               class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-sm">
                + Transaksi Baru
            </a>
        </div>
    </div>

    <!-- Quick Action Mobile -->
    <div class="lg:hidden flex gap-2">
        <a href="{{ route('orders.create') }}" class="flex-1 bg-[#014AAD] text-white text-center font-bold py-2.5 rounded-xl text-xs shadow-sm">
            + Transaksi Baru
        </a>
        @if($user->isOwner())
            <a href="{{ route('expenses.index') }}" class="px-4 bg-white border border-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-xs">
                Pengeluaran
            </a>
            <a href="{{ route('settings.index') }}" class="px-3 bg-white border border-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-xs">
                Setting
            </a>
        @endif
    </div>

    <!-- Hero KPI Cards -->
    @if($user->isOwner())
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[11px] font-bold text-slate-500 uppercase">Laba Bersih ({{ $periodLabel }})</span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#E8F0FE] text-[#014AAD]">
                    Nego +Rp {{ number_format($negoSurplus, 0, ',', '.') }}
                </span>
            </div>
            <div class="text-2xl lg:text-3xl font-extrabold text-slate-900">
                Rp {{ number_format($netProfit, 0, ',', '.') }}
            </div>
            <div class="grid grid-cols-3 gap-2 mt-3">
                <div class="bg-slate-50 rounded-xl p-2.5">
                    <div class="text-[10px] text-slate-400 font-semibold">Omzet Bersih</div>
                    <div class="text-xs font-extrabold text-slate-800">Rp {{ number_format($omzet, 0, ',', '.') }}</div>
                </div>
                <div class="bg-slate-50 rounded-xl p-2.5">
                    <div class="text-[10px] text-slate-400 font-semibold">HPP + Ops + Pecah</div>
                    <div class="text-xs font-extrabold text-red-600">Rp {{ number_format($totalHpp + $expensesTotal + $brokenLensLoss, 0, ',', '.') }}</div>
                </div>
                <div class="bg-slate-50 rounded-xl p-2.5">
                    <div class="text-[10px] text-slate-400 font-semibold">Komisi Sales+Staf</div>
                    <div class="text-xs font-extrabold text-amber-600">Rp {{ number_format($salesCommission + $staffCommission, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Kas Masuk</div>
            <div class="text-lg font-extrabold text-emerald-600 mt-0.5">Rp {{ number_format($cashIn, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">Tunai • QRIS • Transfer</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Total Transaksi</div>
            <div class="text-lg font-extrabold text-[#014AAD] mt-0.5">{{ $orderCount }} Nota</div>
            <div class="text-[10px] text-slate-400">{{ $paidCount }} Lunas • {{ $orderCount - $paidCount }} DP/Cicil</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Piutang DP / Cicil</div>
            <div class="text-lg font-extrabold text-amber-600 mt-0.5">Rp {{ number_format($receivables, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">Belum dilunasi pelanggan</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Pengeluaran</div>
            <div class="text-lg font-extrabold text-red-600 mt-0.5">Rp {{ number_format($expensesTotal, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">Operasional & promosi</div>
        </div>
    </div>

    <!-- Target Cabang & Selisih Nego -->
    <div class="grid lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Target Omzet Cabang (Rp 20 jt)</h2>
                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-[#E8F0FE] text-[#014AAD]">
                    Selisih Nego
                </span>
            </div>
            @foreach($branches as $b)
                <div class="space-y-1">
                    <div class="flex justify-between text-xs">
                        <span class="font-semibold text-slate-800">{{ $b['name'] }}</span>
                        <span class="font-bold text-[#014AAD]">Rp {{ number_format($b['omzet'], 0, ',', '.') }} ({{ $b['pct'] }}%)</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $b['pct'] >= 90 ? 'bg-emerald-500' : 'bg-[#014AAD]' }}" style="width: {{ $b['pct'] }}%"></div>
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Kelebihan jual di atas patokan: <span class="font-bold text-emerald-600">+Rp {{ number_format($b['nego_surplus'], 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- 6-Month Simple Bar Chart -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Tren Omzet 6 Bulan Terakhir</h2>
                <span class="text-[10px] font-semibold text-slate-400">Semua cabang</span>
            </div>
            @php $maxOmzet = max(1, collect($trend)->max('omzet')); @endphp
            <div class="grid grid-cols-6 gap-2 items-end h-36 pt-4">
                @foreach($trend as $t)
                    @php $h = max(8, (int) round(($t['omzet'] / $maxOmzet) * 100)); @endphp
                    <div class="flex flex-col items-center gap-1 h-full justify-end">
                        <div class="w-full max-w-[32px] bg-[#014AAD] rounded-t-md" style="height: {{ $h }}%" title="Rp {{ number_format($t['omzet'], 0, ',', '.') }}"></div>
                        <span class="text-[10px] font-semibold text-slate-500">{{ $t['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Alert Banner -->
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-3.5 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
        <div>
            <span class="font-bold">Perhatian Hari Ini:</span>
            {{ $lowStockCount }} produk stok menipis/kosong • {{ $dueReminderCount }} pelanggan jatuh tempo pengingat kontrol WA 6-bulan.
        </div>
        <a href="{{ route('whatsapp.index') }}" class="font-bold text-[#014AAD] underline">Buka Bot WA →</a>
    </div>

    <!-- Transaksi Terbaru -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-bold text-slate-900">Transaksi Terbaru</h2>
            <a href="{{ route('orders.index') }}" class="text-xs font-bold text-[#014AAD]">Lihat Semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="p-2.5 rounded-l-lg">Nota</th>
                        <th class="p-2.5">Pelanggan</th>
                        <th class="p-2.5">Sales (10%)</th>
                        <th class="p-2.5">Total Deal</th>
                        <th class="p-2.5 rounded-r-lg">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentOrders as $o)
                        <tr>
                            <td class="p-2.5 font-bold text-[#014AAD]">
                                <a href="{{ route('orders.show', $o) }}">#{{ $o->invoice_no }}</a>
                                <div class="text-[10px] text-slate-400 font-normal">{{ $o->warehouse?->name }}</div>
                            </td>
                            <td class="p-2.5 font-semibold text-slate-800">{{ $o->customer?->name }}</td>
                            <td class="p-2.5 text-slate-600">{{ $o->freelanceSales?->name ?? 'Datang Sendiri' }}</td>
                            <td class="p-2.5 font-bold">Rp {{ number_format($o->total_deal, 0, ',', '.') }}</td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $o->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $o->payment_status === 'paid' ? 'LUNAS' : 'Sisa Rp '.number_format($o->remainingBalance(), 0, ',', '.') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-4 text-center text-slate-400">Belum ada transaksi di periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
