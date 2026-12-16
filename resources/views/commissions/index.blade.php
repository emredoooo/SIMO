@extends('layouts.app')

@section('title', 'Komisi Sales & Pegawai — SIMO Alfa Optik')

@section('content')
<div class="bg-[#014AAD] text-white px-4 pt-4 pb-5" x-data="{ openSalesModal: false }">
    <div class="max-w-5xl mx-auto space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-lg font-extrabold">Komisi & Performa</h1>
                <p class="text-xs text-blue-100">Periode Tutup Buku: {{ $month }}</p>
            </div>
            <button @click="openSalesModal = true" class="bg-white text-[#01337A] px-3 py-1.5 rounded-xl text-xs font-bold">
                + Sales Baru
            </button>
        </div>

        <div class="grid grid-cols-2 gap-1 bg-[#01337A] p-1 rounded-xl text-xs">
            <a href="{{ route('commissions.index', ['month' => $month, 'tab' => 'sales']) }}"
               class="text-center py-2 rounded-lg {{ $tab === 'sales' ? 'bg-white text-[#01337A] font-bold' : 'text-blue-200' }}">
                Sales Freelance ({{ $salesList->count() }})
            </a>
            <a href="{{ route('commissions.index', ['month' => $month, 'tab' => 'staff']) }}"
               class="text-center py-2 rounded-lg {{ $tab === 'staff' ? 'bg-white text-[#01337A] font-bold' : 'text-blue-200' }}">
                Pegawai Cabang ({{ $staffList->count() }})
            </a>
        </div>
    </div>

    <!-- Modal Tambah Sales Freelance -->
    <div x-show="openSalesModal" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4 text-slate-900">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3">
            <div class="flex justify-between items-center">
                <h3 class="font-extrabold text-sm text-[#014AAD]">Daftarkan Sales Freelance Baru</h3>
                <button @click="openSalesModal = false" class="text-slate-400 font-bold">✕</button>
            </div>
            <form action="{{ route('commissions.sales.store') }}" method="POST" class="space-y-2.5 text-xs">
                @csrf
                <input type="text" name="name" required placeholder="Nama Sales *" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                <input type="text" name="phone" required placeholder="No. WhatsApp (0812...) *" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="bank_name" placeholder="Bank (BCA/BRI)" class="rounded-xl border border-slate-200 px-3 py-2">
                    <input type="text" name="bank_account" placeholder="No. Rekening" class="rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <input type="number" name="commission_pct" value="10" step="0.5" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                <button type="submit" class="w-full bg-[#014AAD] text-white font-bold py-2.5 rounded-xl">Simpan Sales</button>
            </form>
        </div>
    </div>
</div>

<div class="max-w-5xl mx-auto p-4 space-y-4">
    <form method="GET" action="{{ route('commissions.index') }}" class="flex items-center gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold">
    </form>

    <!-- Summary Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
        <div class="flex justify-between items-center">
            <span class="text-[11px] font-bold text-slate-500 uppercase">Total Komisi Sales (10% Lunas)</span>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">Tutup Buku Bulanan</span>
        </div>
        <div class="text-2xl font-extrabold text-[#014AAD]">Rp {{ number_format($totalSalesCommission, 0, ',', '.') }}</div>
        <div class="grid grid-cols-2 gap-2 pt-1">
            <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-[10px] text-slate-400">Omzet dari Sales</div>
                <div class="text-xs font-bold text-slate-800">Rp {{ number_format($totalSalesOmzet, 0, ',', '.') }}</div>
            </div>
            <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-[10px] text-slate-400">Komisi Pegawai (5k+5k)</div>
                <div class="text-xs font-bold text-slate-800">Rp {{ number_format($totalStaffCommission, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    @if($tab === 'sales')
        <div class="grid md:grid-cols-2 gap-3">
            @foreach($salesList as $item)
                @php $s = $item['model']; @endphp
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm font-extrabold text-slate-900">{{ $s->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $s->phone }} • {{ $s->bank_name }} {{ $s->bank_account }}</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $item['payout'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $item['payout'] ? 'Sudah Dicairkan' : 'Menunggu Tutup Buku' }}
                        </span>
                    </div>
                    <div class="flex justify-between items-end pt-1">
                        <div class="text-xs text-slate-600">
                            <div class="font-semibold">{{ $item['paid_count'] }} Pelanggan Lunas</div>
                            <div class="text-[11px] text-slate-400">Omzet: Rp {{ number_format($item['omzet'], 0, ',', '.') }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] text-slate-400">Komisi {{ $s->commission_pct }}%</div>
                            <div class="text-base font-extrabold text-[#014AAD]">Rp {{ number_format($item['commission'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    @if(auth()->user()?->isOwner() && !$item['payout'] && $item['commission'] > 0)
                        <form action="{{ route('commissions.payout') }}" method="POST" class="pt-1">
                            @csrf
                            <input type="hidden" name="recipient_type" value="freelance_sales">
                            <input type="hidden" name="recipient_id" value="{{ $s->id }}">
                            <input type="hidden" name="period_month" value="{{ $month }}">
                            <input type="hidden" name="gross_amount" value="{{ $item['commission'] }}">
                            <button type="submit" class="w-full bg-[#014AAD] text-white font-bold py-2 rounded-xl text-xs">
                                Tandai Cairkan Tutup Buku
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="grid md:grid-cols-2 gap-3">
            @foreach($staffList as $item)
                @php $u = $item['model']; @endphp
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="text-sm font-extrabold text-slate-900">{{ $u->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $u->warehouse?->name }} • Gaji Pokok: Rp {{ number_format($u->base_salary, 0, ',', '.') }}</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#E8F0FE] text-[#014AAD]">
                            Periksa {{ $item['exam_count'] }}x • Faset {{ $item['facet_count'] }}x
                        </span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-red-600 font-semibold">Denda Pecah: -Rp {{ number_format($item['penalties'], 0, ',', '.') }}</span>
                        <span class="font-extrabold text-[#014AAD] text-sm">Komisi: Rp {{ number_format($item['commission_total'], 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Audit Edit Sales -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
        <div class="text-xs font-extrabold text-slate-700 uppercase">Jejak Audit Perubahan Sales</div>
        @forelse($salesAudits as $log)
            <div class="text-xs bg-slate-50 rounded-xl p-2.5 text-slate-600">
                {{ $log->description }} <span class="text-slate-400">({{ $log->created_at?->format('d M Y H:i') }})</span>
            </div>
        @empty
            <div class="text-xs text-slate-400">Belum ada perubahan penautan sales.</div>
        @endforelse
    </div>
</div>
@endsection
