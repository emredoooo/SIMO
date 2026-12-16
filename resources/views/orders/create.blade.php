@extends('layouts.app')

@section('title', 'Transaksi Baru (POS) — SIMO Alfa Optik')

@section('content')
<div class="bg-[#014AAD] text-white px-4 py-4">
    <div class="max-w-3xl mx-auto flex items-center justify-between">
        <div>
            <h1 class="text-lg font-extrabold">Transaksi Baru & Resep Mata</h1>
            <p class="text-xs text-blue-100">Input cepat via HP • Otomatis hitung patokan & komisi</p>
        </div>
        <a href="{{ route('orders.index') }}" class="text-xs font-bold bg-[#01337A] px-3 py-1.5 rounded-lg">Antrian</a>
    </div>
</div>

@php
    $frameJson = $frames->map(fn($p) => ['id' => $p->id, 'label' => "{$p->supplier_code} • {$p->name}", 'patokan' => $p->patokan_price, 'sell' => $p->sell_price, 'cipher' => $p->cipher_code])->values();
    $lensJson = $lenses->map(fn($p) => ['id' => $p->id, 'label' => "{$p->name} {$p->variant}", 'patokan' => $p->patokan_price, 'sell' => $p->sell_price, 'cat' => $p->category])->values();
@endphp

<form action="{{ route('orders.store') }}" method="POST"
      x-data="{
        frames: @js($frameJson),
        lenses: @js($lensJson),
        frameId: '{{ $frames->first()?->id }}',
        frameDeal: {{ $frames->first()?->sell_price ?? 300000 }},
        framePatokan: {{ $frames->first()?->patokan_price ?? 250000 }},
        lensId: '{{ $lenses->first()?->id }}',
        lensDeal: {{ $lenses->first()?->sell_price ?? 250000 }},
        lensPatokan: {{ $lenses->first()?->patokan_price ?? 200000 }},
        discountType: 'none',
        discountAmount: 0,
        paidAmount: 250000,
        paymentScheme: 'dp',
        pickFrame() {
            const f = this.frames.find(x => String(x.id) === String(this.frameId));
            if (f) { this.frameDeal = f.sell; this.framePatokan = f.patokan; }
        },
        pickLens() {
            const l = this.lenses.find(x => String(x.id) === String(this.lensId));
            if (l) { this.lensDeal = l.sell; this.lensPatokan = l.patokan; }
        },
        get subtotalDeal() { return Number(this.frameDeal || 0) + Number(this.lensDeal || 0); },
        get subtotalPatokan() { return Number(this.framePatokan || 0) + Number(this.lensPatokan || 0); },
        get computedDiscount() {
            const d = Number(this.discountAmount || 0);
            if (this.discountType === 'percent') return Math.round(this.subtotalDeal * Math.min(100, d) / 100);
            if (this.discountType === 'none') return 0;
            return d;
        },
        get totalDeal() { return Math.max(0, this.subtotalDeal - this.computedDiscount); },
        get negoSurplus() { return this.totalDeal - this.subtotalPatokan; }
      }"
      class="max-w-3xl mx-auto p-4 space-y-4">
    @csrf
    <input type="hidden" name="has_prescription" value="1">

    <!-- 1. Cabang, Pelanggan & Sales Freelance -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="text-xs font-extrabold text-[#014AAD] uppercase">1. Cabang, Pelanggan & Sales</div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Cabang Transaksi</label>
                <select name="warehouse_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" @selected($w->id == $defaultWarehouseId)>{{ $w->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Sales Freelance (Komisi 10%)</label>
                <select name="freelance_sales_id" class="w-full rounded-xl border border-slate-200 bg-[#E8F0FE] text-[#01337A] px-3 py-2 text-xs font-bold">
                    <option value="">-- Datang Sendiri (Tanpa Sales) --</option>
                    @foreach($salesList as $s)
                        <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->commission_pct }}%)</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2">
            <div class="col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Nama Pelanggan *</label>
                <input type="text" name="customer_name" required placeholder="Contoh: Budi Santoso"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Usia</label>
                <input type="number" name="customer_age" placeholder="34"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">No. WhatsApp Pelanggan *</label>
                <input type="text" name="customer_phone" required placeholder="0812xxxxxxxx"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Alamat</label>
                <input type="text" name="customer_address" placeholder="Pulung Kencana / Penawartama"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
            </div>
        </div>
    </div>

    <!-- 2. Resep Mata (OD / OS) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-extrabold text-[#014AAD] uppercase">2. Resep Mata (OD / OS)</span>
            <div class="flex gap-2">
                <input type="text" name="pd" placeholder="PD (64)" class="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold">
                <input type="text" name="prisma" placeholder="Prisma" class="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold">
            </div>
        </div>

        <div class="grid grid-cols-5 gap-1.5 text-center text-[10px] font-bold text-slate-500">
            <div class="bg-slate-100 py-1.5 rounded-lg">Mata</div>
            <div class="bg-slate-100 py-1.5 rounded-lg">SPH</div>
            <div class="bg-slate-100 py-1.5 rounded-lg">CYL</div>
            <div class="bg-slate-100 py-1.5 rounded-lg">AXIS</div>
            <div class="bg-slate-100 py-1.5 rounded-lg">ADD</div>
        </div>
        <div class="grid grid-cols-5 gap-1.5 text-xs">
            <div class="bg-[#E8F0FE] text-[#01337A] font-bold rounded-lg flex items-center justify-center text-[11px]">OD (Ka)</div>
            <input type="text" name="od_sph" placeholder="-1.50" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
            <input type="text" name="od_cyl" placeholder="-0.50" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
            <input type="text" name="od_axis" placeholder="90" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
            <input type="text" name="od_add" placeholder="-" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
        </div>
        <div class="grid grid-cols-5 gap-1.5 text-xs">
            <div class="bg-[#E8F0FE] text-[#01337A] font-bold rounded-lg flex items-center justify-center text-[11px]">OS (Ki)</div>
            <input type="text" name="os_sph" placeholder="-1.25" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
            <input type="text" name="os_cyl" placeholder="-0.25" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
            <input type="text" name="os_axis" placeholder="85" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
            <input type="text" name="os_add" placeholder="-" class="rounded-lg border border-slate-200 px-2 py-1.5 text-center font-semibold">
        </div>
    </div>

    <!-- 3. Frame, Lensa, Harga Nego & Petugas -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="text-xs font-extrabold text-[#014AAD] uppercase">3. Frame, Lensa & Petugas (5k / 5k)</div>

        <!-- Frame Row -->
        <div class="bg-slate-50 rounded-xl p-3 space-y-2 border border-slate-200">
            <div class="flex justify-between items-center text-[11px]">
                <span class="font-bold text-slate-700">Frame</span>
                <span class="text-slate-500">Patokan: Rp <span x-text="Number(framePatokan).toLocaleString('id-ID')"></span></span>
            </div>
            <select name="items[0][product_id]" x-model="frameId" @change="pickFrame()" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold">
                @foreach($frames as $f)
                    <option value="{{ $f->id }}">{{ $f->supplier_code }} • {{ $f->name }} (Tag: {{ $f->cipher_code }})</option>
                @endforeach
            </select>
            <input type="hidden" name="items[0][quantity]" value="1">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Harga Deal Frame (Rp)</label>
                <input type="number" name="items[0][deal_price]" x-model="frameDeal" required
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-extrabold text-[#014AAD]">
            </div>
        </div>

        <!-- Lens Row -->
        <div class="bg-slate-50 rounded-xl p-3 space-y-2 border border-slate-200">
            <div class="flex justify-between items-center text-[11px]">
                <span class="font-bold text-slate-700">Lensa</span>
                <span class="text-slate-500">Patokan: Rp <span x-text="Number(lensPatokan).toLocaleString('id-ID')"></span></span>
            </div>
            <select name="items[1][product_id]" x-model="lensId" @change="pickLens()" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold">
                @foreach($lenses as $l)
                    <option value="{{ $l->id }}">{{ $l->name }} — {{ $l->variant }}</option>
                @endforeach
            </select>
            <input type="hidden" name="items[1][quantity]" value="1">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Harga Deal Lensa (Rp)</label>
                <input type="number" name="items[1][deal_price]" x-model="lensDeal" required
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-extrabold text-[#014AAD]">
            </div>
        </div>

        <!-- Petugas Pemeriksa & Faset -->
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Pemeriksa (+Rp {{ number_format($examFee, 0, ',', '.') }})</label>
                <select name="examiner_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold">
                    <option value="">-- Tidak ada --</option>
                    @foreach($staffList as $st)
                        <option value="{{ $st->id }}" @selected($st->id === auth()->id())>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Petugas Faset (+Rp {{ number_format($facetFee, 0, ',', '.') }})</label>
                <select name="facet_worker_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold">
                    <option value="">-- Belum diproses --</option>
                    @foreach($staffList as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- 4. Diskon, Pembayaran & Kirim WA -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="text-xs font-extrabold text-[#014AAD] uppercase">4. Potongan Harga & Pembayaran</div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Jenis Promo / Potongan</label>
                <select name="discount_type" x-model="discountType" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold">
                    <option value="none">Tanpa Potongan</option>
                    <option value="nominal_rp">Potongan Rp (Izin Owner)</option>
                    <option value="percent">Diskon %</option>
                    <option value="package">Harga Paket</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Nominal / % Potongan</label>
                <input type="number" name="discount_amount" x-model="discountAmount" min="0"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-red-600">
            </div>
        </div>

        <div class="bg-[#E8F0FE] rounded-xl p-3 flex items-center justify-between">
            <div>
                <div class="text-[11px] font-semibold text-[#01337A]">Total Nota Deal</div>
                <div class="text-[10px]" :class="negoSurplus >= 0 ? 'text-emerald-700 font-bold' : 'text-red-600 font-bold'">
                    Selisih dari Patokan: <span x-text="(negoSurplus >= 0 ? '+Rp ' : '-Rp ') + Math.abs(negoSurplus).toLocaleString('id-ID')"></span>
                </div>
            </div>
            <div class="text-xl font-extrabold text-[#014AAD]">
                Rp <span x-text="totalDeal.toLocaleString('id-ID')"></span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Skema Bayar</label>
                <select name="payment_scheme" x-model="paymentScheme" @change="if(paymentScheme === 'full') paidAmount = totalDeal"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2 py-2 text-xs font-semibold">
                    <option value="dp">DP</option>
                    <option value="full">Lunas</option>
                    <option value="installment_special">Cicilan Khusus</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Metode</label>
                <select name="payment_method" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2 py-2 text-xs font-semibold">
                    <option value="cash">Tunai</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Dibayar Sekarang (Rp)</label>
                <input type="number" name="paid_amount" x-model="paidAmount" min="0" required
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-bold">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Status Awal Pengerjaan</label>
                <select name="order_status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold">
                    <option value="facet_process">Proses Faset</option>
                    <option value="lab_order">Pesan Lensa Lab</option>
                    <option value="ready">Siap Diambil</option>
                    <option value="completed">Langsung Selesai</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Catatan (Opsional)</label>
                <input type="text" name="notes" placeholder="Izin potongan owner via telpon"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs">
            </div>
        </div>

        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 pt-1">
            <input type="checkbox" name="send_wa" value="1" checked class="rounded text-[#014AAD]">
            Kirim Nota Digital ke WhatsApp Pelanggan Otomatis (Bot Baileys)
        </label>

        <button type="submit" class="w-full bg-[#014AAD] hover:bg-[#01337A] text-white font-bold py-3.5 rounded-xl text-sm shadow transition">
            Simpan Transaksi & Kirim Nota WA
        </button>
    </div>
</form>
@endsection
