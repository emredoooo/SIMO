@extends('layouts.app')

@section('title', 'Pengaturan Optik — SIMO Alfa Optik')

@section('content')
<div class="bg-[#014AAD] text-white px-4 py-4">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-lg font-extrabold">Pengaturan Dinamis Optik (White-Label Ready)</h1>
        <p class="text-xs text-blue-100">Atur kode cipher harga, nominal komisi, dan target cabang tanpa ubah kode</p>
    </div>
</div>

<div class="max-w-3xl mx-auto p-4 space-y-4">
    <form action="{{ route('settings.update') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
        @csrf
        <div>
            <label class="block font-bold text-slate-600 mb-1">Nama Optik</label>
            <input type="text" name="optik_name" value="{{ $settings['optik_name'] ?? 'Alfa Optik' }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
        </div>
        <div>
            <label class="block font-bold text-slate-600 mb-1">Cipher Harga Tag Fisik (10 Huruf = Angka 1..9,0)</label>
            <input type="text" name="price_cipher" value="{{ $settings['price_cipher'] ?? 'rudiyantox' }}" maxlength="10" minlength="10" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono font-bold">
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Komisi Periksa (Rp)</label>
                <input type="number" name="commission_exam" value="{{ $settings['commission_exam'] ?? 5000 }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Komisi Faset (Rp)</label>
                <input type="number" name="commission_facet" value="{{ $settings['commission_facet'] ?? 5000 }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Komisi Sales (%)</label>
                <input type="number" step="0.5" name="commission_sales_pct" value="{{ $settings['commission_sales_pct'] ?? 10 }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Target Cabang (Rp)</label>
                <input type="number" name="branch_target" value="{{ $settings['branch_target'] ?? 20000000 }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Warna Brand Primary</label>
                <input type="text" name="brand_primary" value="{{ $settings['brand_primary'] ?? '#014AAD' }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Warna Brand Accent</label>
                <input type="text" name="brand_accent" value="{{ $settings['brand_accent'] ?? '#FF1616' }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-mono">
            </div>
        </div>
        <button type="submit" class="w-full bg-[#014AAD] text-white font-bold py-3 rounded-xl">Simpan Pengaturan</button>
    </form>
</div>
@endsection
