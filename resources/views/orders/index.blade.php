@extends('layouts.app')

@section('title', 'Antrian Order & Faset — SIMO Alfa Optik')

@section('content')
<div class="bg-[#014AAD] text-white px-4 pt-4 pb-5">
    <div class="max-w-5xl mx-auto space-y-3">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-extrabold">Daftar Order & Proses Faset</h1>
            <a href="{{ route('orders.create') }}" class="bg-white text-[#01337A] px-3 py-1.5 rounded-xl text-xs font-bold shadow-sm">
                + Order Baru
            </a>
        </div>
        <form method="GET" action="{{ route('orders.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama pelanggan, no WA, atau nomor nota..."
                   class="w-full rounded-xl px-3.5 py-2.5 text-xs text-slate-800 bg-white focus:outline-none">
        </form>
    </div>
</div>

<div class="max-w-5xl mx-auto p-4 space-y-3">
    <div class="flex gap-1.5 overflow-x-auto pb-1">
        @foreach(['all' => "Semua ({$counts['all']})", 'facet_process' => "Faset ({$counts['facet_process']})", 'ready' => "Siap Ambil ({$counts['ready']})", 'lab_order' => "Lab ({$counts['lab_order']})"] as $k => $lbl)
            <a href="{{ route('orders.index', ['status' => $k, 'q' => $search]) }}"
               class="px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap {{ $status === $k ? 'bg-[#014AAD] text-white' : 'bg-white border border-slate-200 text-slate-600' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    <div class="grid md:grid-cols-2 gap-3">
        @forelse($orders as $o)
            @php
                $badgeClass = match($o->order_status) {
                    'ready' => 'bg-emerald-100 text-emerald-700',
                    'completed' => 'bg-blue-100 text-[#014AAD]',
                    'lab_order' => 'bg-sky-100 text-sky-700',
                    default => 'bg-amber-100 text-amber-700',
                };
                $badgeText = match($o->order_status) {
                    'ready' => 'Siap Diambil',
                    'completed' => 'Selesai',
                    'lab_order' => 'Pesan Lensa Lab',
                    default => 'Proses Faset',
                };
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('orders.show', $o) }}" class="text-sm font-extrabold text-slate-900 hover:text-[#014AAD]">{{ $o->customer?->name }}</a>
                        <div class="text-[11px] text-slate-400">#{{ $o->invoice_no }} • {{ $o->warehouse?->name }}</div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $badgeClass }}">{{ $badgeText }}</span>
                </div>

                <div class="text-xs font-semibold text-slate-700">
                    {{ $o->items->pluck('item_name')->implode(' + ') }}
                </div>

                <div class="flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">
                        Faset: {{ $o->facetWorker?->name ?? '-' }} • Sales: {{ $o->freelanceSales?->name ?? 'Sendiri' }}
                    </span>
                    <span class="font-bold {{ $o->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $o->payment_status === 'paid' ? 'LUNAS • Rp '.number_format($o->total_deal, 0, ',', '.') : 'Sisa Rp '.number_format($o->remainingBalance(), 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex gap-2 pt-1">
                    @if($o->order_status !== 'ready' && $o->order_status !== 'completed')
                        <form action="{{ route('orders.status', $o) }}" method="POST" class="flex-1">
                            @csrf
                            <input type="hidden" name="order_status" value="ready">
                            <input type="hidden" name="notify_wa" value="1">
                            <button type="submit" class="w-full bg-[#014AAD] hover:bg-[#01337A] text-white text-xs font-bold py-2 rounded-xl">
                                Siap Ambil & WA
                            </button>
                        </form>
                    @elseif($o->order_status === 'ready')
                        <form action="{{ route('orders.status', $o) }}" method="POST" class="flex-1">
                            @csrf
                            <input type="hidden" name="order_status" value="completed">
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2 rounded-xl">
                                Serahkan & Selesai
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('orders.show', $o) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs font-bold">
                        Detail / Bayar
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-2 bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-400">
                Belum ada order yang sesuai filter.
            </div>
        @endforelse
    </div>

    <div>{{ $orders->links() }}</div>
</div>
@endsection
