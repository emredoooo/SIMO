@extends('layouts.app')

@section('title', 'Gudang & Matriks Lensa — SIMO Alfa Optik')

@section('content')
<div class="bg-[#014AAD] text-white px-4 pt-4 pb-5" x-data="{ modal: null }">
    <div class="max-w-5xl mx-auto space-y-3">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-extrabold">Gudang & Stok (3 Lokasi)</h1>
            <button @click="modal = 'transfer'" class="bg-white text-[#01337A] px-3 py-1.5 rounded-xl text-xs font-bold shadow-sm">
                ⇄ Pindah Stok
            </button>
        </div>

        <div class="grid grid-cols-3 gap-1 bg-[#01337A] p-1 rounded-xl text-[11px]">
            @foreach($warehouses as $w)
                <a href="{{ route('warehouses.index', ['warehouse_id' => $w->id, 'category' => $category]) }}"
                   class="text-center py-1.5 px-2 rounded-lg truncate {{ (int)$activeWarehouseId === $w->id ? 'bg-white text-[#01337A] font-bold' : 'text-blue-200 font-medium' }}">
                    {{ $w->name }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Modal Transfer Stok -->
    <div x-show="modal === 'transfer'" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4 text-slate-900">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3">
            <div class="flex justify-between items-center">
                <h3 class="font-extrabold text-sm text-[#014AAD]">Transfer Stok Antar 3 Gudang</h3>
                <button @click="modal = null" class="text-slate-400 font-bold">✕</button>
            </div>
            <form action="{{ route('warehouses.transfer') }}" method="POST" class="space-y-2.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-500 mb-1">Dari Gudang</label>
                    <select name="from_warehouse_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                        @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected($w->id === (int)$activeWarehouseId)>{{ $w->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-500 mb-1">Ke Gudang Tujuan</label>
                    <select name="to_warehouse_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                        @foreach($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-500 mb-1">Produk</label>
                    <select name="product_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                        @foreach($allProducts->where('category', '!=', 'lens_order') as $p)
                            <option value="{{ $p->id }}">{{ $p->supplier_code }} • {{ $p->name }} {{ $p->variant }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-500 mb-1">Jumlah</label>
                        <input type="number" name="quantity" value="1" min="1" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-500 mb-1">Catatan</label>
                        <input type="text" name="notes" placeholder="Oper stok cabang" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                </div>
                <button type="submit" class="w-full bg-[#014AAD] text-white font-bold py-2.5 rounded-xl">Simpan Mutasi Stok</button>
            </form>
        </div>
    </div>
</div>

<div class="max-w-5xl mx-auto p-4 space-y-4" x-data="{ modal: null }">
    <!-- Filter Kategori -->
    <div class="flex gap-1.5 overflow-x-auto pb-1">
        @foreach(['lens_stock' => 'Lensa Stok (Matriks)', 'frame' => 'Frame', 'softlens' => 'Softlens (Exp)', 'liquid' => 'Cairan & Aksesoris', 'all' => 'Semua'] as $ck => $cl)
            <a href="{{ route('warehouses.index', ['warehouse_id' => $activeWarehouseId, 'category' => $ck]) }}"
               class="px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap {{ $category === $ck ? 'bg-[#014AAD] text-white' : 'bg-white border border-slate-200 text-slate-600' }}">
                {{ $cl }}
            </a>
        @endforeach
    </div>

    <!-- Matriks Lensa SPH x CYL -->
    @if($category === 'lens_stock' || $category === 'all')
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Matriks Lensa Stok: Bluecromic 1.56</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#E8F0FE] text-[#014AAD]">Min. Stok: 2</span>
            </div>
            <div class="overflow-x-auto">
                <div class="min-w-[340px] space-y-1.5 text-center text-[11px]">
                    <div class="grid grid-cols-5 gap-1.5">
                        <div class="bg-slate-100 py-1.5 rounded-lg font-bold text-slate-500">SPH \ CYL</div>
                        @foreach($cylValues as $cyl)
                            <div class="bg-slate-100 py-1.5 rounded-lg font-bold text-slate-600">{{ $cyl }}</div>
                        @endforeach
                    </div>
                    @foreach($sphValues as $sph)
                        <div class="grid grid-cols-5 gap-1.5">
                            <div class="bg-slate-100 py-2 rounded-lg font-bold text-slate-800">{{ $sph }}</div>
                            @foreach($cylValues as $cyl)
                                @php
                                    $cell = $lensMatrix[$sph][$cyl] ?? ['qty' => 0, 'min' => 2];
                                    $q = (int) $cell['qty'];
                                    $cls = $q <= 0 ? 'bg-red-100 text-red-700' : ($q <= 1 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700');
                                @endphp
                                <div class="py-2 rounded-lg font-bold {{ $cls }}">
                                    {{ $q <= 0 ? 'Order' : "{$q} pcs" }}
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="text-[10px] text-slate-400">Hijau = Aman • Kuning = Menipis (1 pcs) • Merah = Kosong (Order ke Lab)</div>
        </div>
    @endif

    <!-- Daftar Barang di Gudang Aktif -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Daftar Produk di Gudang</h2>
            <button @click="modal = 'addProduct'" class="text-xs font-bold text-[#014AAD]">+ Tambah Produk</button>
        </div>

        <div class="space-y-2">
            @foreach($stocks as $ws)
                @php $p = $ws->product; @endphp
                @if($p)
                    <div class="bg-slate-50 rounded-xl p-3 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold text-slate-900">
                                {{ $p->supplier_code ? $p->supplier_code.' • ' : '' }}{{ $p->name }} {{ $p->variant ? "({$p->variant})" : '' }}
                            </div>
                            <div class="text-[11px] text-slate-500">
                                Patokan: Rp {{ number_format($p->patokan_price, 0, ',', '.') }} (Kode: <span class="font-bold">{{ $p->cipher_code }}</span>)
                                @if(auth()->user()?->isOwner())
                                    • HPP: <span class="font-bold text-slate-700">Rp {{ number_format($p->hpp_price, 0, ',', '.') }}</span>
                                @endif
                                @if($p->expired_at)
                                    • <span class="text-red-600 font-semibold">Exp: {{ $p->expired_at->format('d M Y') }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $ws->quantity <= $p->min_stock ? 'bg-amber-100 text-amber-700' : 'bg-[#E8F0FE] text-[#014AAD]' }}">
                            Stok: {{ $ws->quantity }}
                        </span>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="grid grid-cols-2 gap-2 pt-2">
            <button @click="modal = 'opname'" class="bg-[#014AAD] text-white font-bold py-2.5 rounded-xl text-xs">
                Input Stock Opname
            </button>
            <button @click="modal = 'broken'" class="bg-red-50 border border-red-200 text-red-700 font-bold py-2.5 rounded-xl text-xs">
                Catat Lensa Pecah
            </button>
        </div>
    </div>

    <!-- Riwayat Mutasi & Lensa Pecah -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
        <h2 class="text-sm font-bold text-slate-900">Jejak Pindah Barang & Lensa Pecah Terbaru</h2>
        @foreach($recentMovements as $m)
            <div class="text-xs bg-slate-50 rounded-xl p-2.5 flex justify-between items-center gap-2">
                <div>
                    <span class="font-bold text-slate-800">{{ $m->product?->name }}</span>
                    <span class="text-slate-500">({{ strtoupper($m->type) }} • {{ $m->quantity }} pcs)</span>
                    <div class="text-[10px] text-slate-400">
                        {{ $m->fromWarehouse?->name ?? 'Supplier' }} → {{ $m->toWarehouse?->name ?? 'Keluar/Rusak' }}
                        • Oleh: {{ $m->user?->name ?? 'Sistem' }} • {{ $m->created_at?->format('d M H:i') }}
                    </div>
                </div>
                @if($m->type === 'broken_lens' && auth()->user()?->isOwner())
                    <span class="text-[10px] font-bold text-red-600">Rugi Rp {{ number_format($m->loss_amount, 0, ',', '.') }}</span>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Modal Stock Opname -->
    <div x-show="modal === 'opname'" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3">
            <div class="flex justify-between items-center">
                <h3 class="font-extrabold text-sm text-[#014AAD]">Catat Stock Opname</h3>
                <button @click="modal = null" class="text-slate-400 font-bold">✕</button>
            </div>
            <form action="{{ route('warehouses.opname') }}" method="POST" class="space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="warehouse_id" value="{{ $activeWarehouseId }}">
                <select name="product_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                    @foreach($allProducts->where('category', '!=', 'lens_order') as $p)
                        <option value="{{ $p->id }}">{{ $p->supplier_code }} • {{ $p->name }} {{ $p->variant }}</option>
                    @endforeach
                </select>
                <input type="number" name="actual_qty" min="0" required placeholder="Jumlah stok fisik sebenarnya" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
                <input type="text" name="notes" placeholder="Catatan selisih opname" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                <button type="submit" class="w-full bg-[#014AAD] text-white font-bold py-2.5 rounded-xl">Simpan Opname</button>
            </form>
        </div>
    </div>

    <!-- Modal Lensa Pecah -->
    <div x-show="modal === 'broken'" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3">
            <div class="flex justify-between items-center">
                <h3 class="font-extrabold text-sm text-red-600">Lapor Lensa Pecah / Gagal Faset</h3>
                <button @click="modal = null" class="text-slate-400 font-bold">✕</button>
            </div>
            <form action="{{ route('warehouses.broken-lens') }}" method="POST" class="space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="warehouse_id" value="{{ $activeWarehouseId }}">
                <select name="product_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                    @foreach($allProducts->where('category', 'lens_stock') as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} {{ $p->variant }}</option>
                    @endforeach
                </select>
                <input type="number" name="quantity" value="1" min="1" required class="w-full rounded-xl border border-slate-200 px-3 py-2 font-bold">
                <select name="responsible_user_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                    <option value="">-- Petugas Faset --</option>
                    @foreach($staffList as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach
                </select>
                @if(auth()->user()?->isOwner())
                    <input type="number" name="penalty_amount" value="0" min="0" placeholder="Denda potong gaji opsional (Rp)" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                @endif
                <input type="text" name="notes" placeholder="Keterangan pecah saat proses faset" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                <button type="submit" class="w-full bg-red-600 text-white font-bold py-2.5 rounded-xl">Catat Stok Rusak</button>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Produk -->
    <div x-show="modal === 'addProduct'" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3">
            <div class="flex justify-between items-center">
                <h3 class="font-extrabold text-sm text-[#014AAD]">Tambah Produk Baru</h3>
                <button @click="modal = null" class="text-slate-400 font-bold">✕</button>
            </div>
            <form action="{{ route('warehouses.products.store') }}" method="POST" class="space-y-2 text-xs">
                @csrf
                <input type="hidden" name="warehouse_id" value="{{ $activeWarehouseId }}">
                <select name="category" class="w-full rounded-xl border border-slate-200 px-3 py-2 font-semibold">
                    <option value="frame">Frame</option>
                    <option value="lens_stock">Lensa Stok</option>
                    <option value="lens_order">Lensa Order Lab</option>
                    <option value="softlens">Softlens</option>
                    <option value="liquid">Cairan</option>
                    <option value="accessory">Aksesoris</option>
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="supplier_code" placeholder="Kode Supplier (RB-5154)" class="rounded-xl border border-slate-200 px-3 py-2">
                    <input type="text" name="name" required placeholder="Nama Produk *" class="rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="sph" placeholder="SPH (-1.50)" class="rounded-xl border border-slate-200 px-3 py-2">
                    <input type="text" name="cyl" placeholder="CYL (-0.50)" class="rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    @if(auth()->user()?->isOwner())
                        <input type="number" name="hpp_price" placeholder="HPP Modal" class="rounded-xl border border-slate-200 px-3 py-2">
                    @endif
                    <input type="number" name="patokan_price" required placeholder="Patokan *" class="rounded-xl border border-slate-200 px-3 py-2">
                    <input type="number" name="sell_price" required placeholder="Harga Jual *" class="rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="initial_qty" value="1" min="0" required placeholder="Stok Awal" class="rounded-xl border border-slate-200 px-3 py-2">
                    <input type="date" name="expired_at" class="rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <button type="submit" class="w-full bg-[#014AAD] text-white font-bold py-2.5 rounded-xl">Simpan Produk</button>
            </form>
        </div>
    </div>
</div>
@endsection
