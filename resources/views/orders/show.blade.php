@extends('layouts.app')

@section('title', "Nota #{$order->invoice_no} — SIMO Alfa Optik")

@section('content')
<div class="bg-[#014AAD] text-white px-4 py-4">
    <div class="max-w-3xl mx-auto flex items-center justify-between">
        <div>
            <div class="text-[11px] text-blue-200 font-bold">{{ $order->warehouse?->name }}</div>
            <h1 class="text-lg font-extrabold">Nota #{{ $order->invoice_no }}</h1>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-500 text-white' : 'bg-amber-400 text-slate-900' }}">
            {{ $order->payment_status === 'paid' ? 'LUNAS' : 'Sisa Rp '.number_format($order->remainingBalance(), 0, ',', '.') }}
        </span>
    </div>
</div>

<div class="max-w-3xl mx-auto p-4 space-y-4">
    <!-- Info Pelanggan & Resep -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex justify-between items-start">
            <div>
                <div class="text-sm font-extrabold text-slate-900">{{ $order->customer?->name }} ({{ $order->customer?->age ?? '-' }} Th)</div>
                <div class="text-xs text-slate-500">{{ $order->customer?->phone }} • {{ $order->customer?->address }}</div>
            </div>
            <div class="text-right text-[11px] text-slate-400">
                <div>{{ $order->created_at?->format('d M Y H:i') }}</div>
                <div>Kasir: {{ $order->cashier?->name ?? '-' }}</div>
            </div>
        </div>

        @if($order->prescription)
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-200 text-xs">
                <div class="font-bold text-[#014AAD] mb-1.5">Resep Mata (PD: {{ $order->prescription->pd ?? '-' }} | Prisma: {{ $order->prescription->prisma ?? '-' }})</div>
                <div class="grid grid-cols-5 gap-1 text-center text-[11px]">
                    <div class="font-bold text-slate-400">Mata</div><div class="font-bold text-slate-400">SPH</div><div class="font-bold text-slate-400">CYL</div><div class="font-bold text-slate-400">AXIS</div><div class="font-bold text-slate-400">ADD</div>
                    <div class="font-bold text-[#014AAD]">OD</div><div>{{ $order->prescription->od_sph ?? '-' }}</div><div>{{ $order->prescription->od_cyl ?? '-' }}</div><div>{{ $order->prescription->od_axis ?? '-' }}</div><div>{{ $order->prescription->od_add ?? '-' }}</div>
                    <div class="font-bold text-[#014AAD]">OS</div><div>{{ $order->prescription->os_sph ?? '-' }}</div><div>{{ $order->prescription->os_cyl ?? '-' }}</div><div>{{ $order->prescription->os_axis ?? '-' }}</div><div>{{ $order->prescription->os_add ?? '-' }}</div>
                </div>
            </div>
        @endif

        <div class="space-y-1.5 pt-1">
            @foreach($order->items as $it)
                <div class="flex justify-between text-xs">
                    <span class="font-semibold text-slate-700">{{ $it->item_name }} (x{{ $it->quantity }})</span>
                    <span class="font-bold text-slate-900">Rp {{ number_format($it->deal_price * $it->quantity, 0, ',', '.') }}</span>
                </div>
            @endforeach
            @if($order->discount_amount > 0)
                <div class="flex justify-between text-xs text-red-600">
                    <span>Potongan Harga ({{ $order->discount_type }})</span>
                    <span>- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex justify-between text-sm font-extrabold text-[#014AAD] pt-2 border-t border-slate-100">
                <span>Total Deal</span>
                <span>Rp {{ number_format($order->total_deal, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Kirim WA Bot + Fallback Manual -->
        <div class="grid grid-cols-2 gap-2 pt-2">
            <form action="{{ route('whatsapp.send-order', $order) }}" method="POST">
                @csrf
                <input type="hidden" name="type" value="invoice">
                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-xs">
                    Kirim Nota via Bot WA
                </button>
            </form>
            <a href="{{ $waInvoiceUrl }}" target="_blank" class="text-center bg-slate-100 border border-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-xs">
                Fallback wa.me Manual
            </a>
        </div>
    </div>

    <!-- Pelunasan / Cicilan -->
    @if($order->remainingBalance() > 0)
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
            <div class="text-xs font-extrabold text-[#014AAD] uppercase">Catat Pelunasan / Angsuran (Sisa Rp {{ number_format($order->remainingBalance(), 0, ',', '.') }})</div>
            <form action="{{ route('orders.payment', $order) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                @csrf
                <input type="number" name="amount" value="{{ $order->remainingBalance() }}" min="1000" required class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold">
                <select name="method" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                    <option value="cash">Tunai</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer</option>
                </select>
                <input type="text" name="note" placeholder="Pelunasan saat ambil" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <button type="submit" class="bg-[#014AAD] text-white font-bold py-2 rounded-xl text-xs">Simpan Bayar</button>
            </form>
        </div>
    @endif

    <!-- Riwayat Pembayaran -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
        <div class="text-xs font-extrabold text-slate-700 uppercase">Riwayat Pembayaran</div>
        @foreach($order->payments as $p)
            <div class="flex justify-between text-xs bg-slate-50 px-3 py-2 rounded-xl">
                <span>{{ $p->paid_at?->format('d M Y H:i') }} • {{ strtoupper($p->method) }} ({{ $p->note }})</span>
                <span class="font-bold text-emerald-600">Rp {{ number_format($p->amount, 0, ',', '.') }}</span>
            </div>
        @endforeach
    </div>

    <!-- Edit / Tautkan Sales Freelance (Dengan Audit Log Wajib) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex justify-between items-center">
            <div class="text-xs font-extrabold text-[#014AAD] uppercase">Sales Freelance & Petugas</div>
            <span class="text-[11px] text-slate-500">Pemeriksa: {{ $order->examiner?->name ?? '-' }} • Faset: {{ $order->facetWorker?->name ?? '-' }}</span>
        </div>
        <div class="text-xs text-slate-600">
            Sales saat ini: <span class="font-bold text-slate-900">{{ $order->freelanceSales?->name ?? 'Datang Sendiri (Tanpa Sales)' }}</span>
            (Komisi: Rp {{ number_format($order->sales_commission_amount, 0, ',', '.') }})
        </div>
        <form action="{{ route('orders.sales', $order) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            @csrf
            <select name="freelance_sales_id" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                <option value="">-- Tanpa Sales --</option>
                @foreach($salesList as $s)
                    <option value="{{ $s->id }}" @selected($order->freelance_sales_id === $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
            <input type="text" name="reason" required placeholder="Alasan edit (masuk Audit Log)" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
            <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold py-2 rounded-xl text-xs">
                Update Sales (Tercatat Audit)
            </button>
        </form>
    </div>
</div>
@endsection
