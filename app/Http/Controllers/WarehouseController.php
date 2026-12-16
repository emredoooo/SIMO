<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\PriceCipherService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $warehouses = Warehouse::query()->where('is_active', true)->get();
        $activeWarehouseId = $request->integer('warehouse_id') ?: ($request->user()->warehouse_id ?? $warehouses->first()?->id);
        $category = $request->string('category', 'lens_stock')->toString();

        $stocks = WarehouseStock::query()
            ->with('product')
            ->where('warehouse_id', $activeWarehouseId)
            ->whereHas('product', fn ($q) => $q->when($category !== 'all', fn ($pq) => $pq->where('category', $category)))
            ->get();

        // Susun Matriks Lensa SPH x CYL untuk kategori lens_stock
        $lensMatrix = [];
        $sphValues = ['-0.50', '-1.00', '-1.50', '-2.00'];
        $cylValues = ['0.00', '-0.50', '-1.00', '-1.50'];
        foreach ($stocks->filter(fn ($s) => $s->product?->category === 'lens_stock') as $ws) {
            $sph = $ws->product->sph ?? '0.00';
            $cyl = $ws->product->cyl ?? '0.00';
            $lensMatrix[$sph][$cyl] = [
                'product_id' => $ws->product_id,
                'qty' => $ws->quantity,
                'min' => $ws->product->min_stock,
            ];
        }

        $recentMovements = StockMovement::query()
            ->with(['product', 'fromWarehouse', 'toWarehouse', 'user', 'responsibleUser'])
            ->latest()
            ->limit(15)
            ->get();

        $allProducts = Product::query()->where('is_active', true)->orderBy('name')->get();
        $staffList = User::query()->where('is_active', true)->orderBy('name')->get();

        return view('warehouses.index', compact(
            'warehouses', 'activeWarehouseId', 'category', 'stocks',
            'lensMatrix', 'sphValues', 'cylValues', 'recentMovements',
            'allProducts', 'staffList'
        ));
    }

    public function storeProduct(Request $request, PriceCipherService $cipher, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:frame,lens_stock,lens_order,softlens,liquid,accessory'],
            'supplier_code' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:80'],
            'variant' => ['nullable', 'string', 'max:80'],
            'sph' => ['nullable', 'string', 'max:16'],
            'cyl' => ['nullable', 'string', 'max:16'],
            'hpp_price' => ['nullable', 'integer', 'min:0'],
            'patokan_price' => ['required', 'integer', 'min:0'],
            'sell_price' => ['required', 'integer', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'expired_at' => ['nullable', 'date'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'initial_qty' => ['required', 'integer', 'min:0'],
        ]);

        $hpp = $request->user()->isOwner() ? (int) ($data['hpp_price'] ?? 0) : 0;

        $product = Product::create([
            'category' => $data['category'],
            'supplier_code' => $data['supplier_code'] ?? null,
            'name' => $data['name'],
            'brand' => $data['brand'] ?? null,
            'variant' => $data['variant'] ?? null,
            'sph' => $data['sph'] ?? null,
            'cyl' => $data['cyl'] ?? null,
            'hpp_price' => $hpp,
            'patokan_price' => (int) $data['patokan_price'],
            'sell_price' => (int) $data['sell_price'],
            'cipher_code' => $cipher->encode((int) $data['patokan_price']),
            'min_stock' => (int) ($data['min_stock'] ?? 2),
            'expired_at' => $data['expired_at'] ?? null,
        ]);

        if ((int) $data['initial_qty'] > 0 && $product->category !== 'lens_order') {
            $stock->adjustStock(
                (int) $data['warehouse_id'],
                $product->id,
                (int) $data['initial_qty'],
                'in',
                $request->user()->id,
                'Stok awal produk baru'
            );
        }

        return back()->with('success', "Produk {$product->name} (Kode Tag: {$product->cipher_code}) berhasil ditambahkan.");
    }

    public function transfer(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'from_warehouse_id' => ['required', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'exists:warehouses,id', 'different:from_warehouse_id'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $stock->transferBetweenWarehouses(
            (int) $data['from_warehouse_id'],
            (int) $data['to_warehouse_id'],
            (int) $data['product_id'],
            (int) $data['quantity'],
            $request->user()->id,
            $data['notes'] ?? null
        );

        return back()->with('success', 'Mutasi stok antar gudang berhasil dicatat.');
    }

    public function opname(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'product_id' => ['required', 'exists:products,id'],
            'actual_qty' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $stock->recordOpname(
            (int) $data['warehouse_id'],
            (int) $data['product_id'],
            (int) $data['actual_qty'],
            $data['notes'] ?? null
        );

        return back()->with('success', 'Stock opname berhasil diperbarui.');
    }

    public function recordBrokenLens(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'responsible_user_id' => ['nullable', 'exists:users,id'],
            'penalty_amount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $penalty = $request->user()->isOwner() ? (int) ($data['penalty_amount'] ?? 0) : 0;

        $stock->recordBrokenLens(
            (int) $data['warehouse_id'],
            (int) $data['product_id'],
            (int) $data['quantity'],
            ! empty($data['responsible_user_id']) ? (int) $data['responsible_user_id'] : null,
            $penalty,
            $data['notes'] ?? null
        );

        return back()->with('success', 'Laporan lensa pecah / gagal faset berhasil dicatat.');
    }
}
