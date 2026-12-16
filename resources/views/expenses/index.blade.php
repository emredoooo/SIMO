@extends('layouts.app')

@section('title', 'Pengeluaran Operasional — SIMO Alfa Optik')

@section('content')
<div class="bg-[#014AAD] text-white px-4 py-4">
    <div class="max-w-4xl mx-auto flex justify-between items-center">
        <div>
            <h1 class="text-lg font-extrabold">Pengeluaran & Biaya Operasional</h1>
            <p class="text-xs text-blue-100">Listrik, Sewa, Lab Luar, Gaji & Budget Promosi</p>
        </div>
        <div class="text-right">
            <div class="text-[10px] text-blue-200">Bulan Ini</div>
            <div class="text-base font-extrabold">Rp {{ number_format($totalThisMonth, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="max-w-4xl mx-auto p-4 space-y-4">
    <form action="{{ route('expenses.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3 text-xs">
        @csrf
        <div class="font-extrabold text-[#014AAD] uppercase">Catat Pengeluaran Baru</div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <select name="warehouse_id" class="rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                <option value="">Umum / Pusat</option>
                @foreach($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
            </select>
            <select name="category" class="rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                <option value="Listrik & WiFi">Listrik & WiFi</option>
                <option value="Lab Luar">Tagihan Lab Luar</option>
                <option value="Promosi">Budget Promosi / Event</option>
                <option value="Gaji">Gaji Karyawan</option>
                <option value="Sewa">Sewa Ruko</option>
                <option value="Lainnya">Lainnya</option>
            </select>
            <input type="date" name="expense_date" value="{{ now()->toDateString() }}" required class="rounded-xl border border-slate-200 px-3 py-2">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <input type="text" name="title" required placeholder="Keterangan pengeluaran *" class="sm:col-span-2 rounded-xl border border-slate-200 px-3 py-2">
            <input type="number" name="amount" min="100" required placeholder="Nominal (Rp) *" class="rounded-xl border border-slate-200 px-3 py-2 font-bold">
        </div>
        <button type="submit" class="w-full sm:w-auto px-5 bg-[#014AAD] text-white font-bold py-2.5 rounded-xl">Simpan Pengeluaran</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
        @foreach($expenses as $e)
            <div class="flex items-center justify-between bg-slate-50 rounded-xl p-3 text-xs">
                <div>
                    <div class="font-bold text-slate-900">{{ $e->title }}</div>
                    <div class="text-[10px] text-slate-400">{{ $e->expense_date?->format('d M Y') }} • {{ $e->category }} • {{ $e->warehouse?->name ?? 'Pusat' }}</div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="font-extrabold text-red-600">Rp {{ number_format($e->amount, 0, ',', '.') }}</span>
                    <form action="{{ route('expenses.destroy', $e) }}" method="POST">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-slate-400 hover:text-red-600 font-bold">✕</button>
                    </form>
                </div>
            </div>
        @endforeach
        <div>{{ $expenses->links() }}</div>
    </div>
</div>
@endsection
