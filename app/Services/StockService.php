<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function __construct(private AuditService $audit) {}

    public function adjustStock(
        int $warehouseId,
        int $productId,
        int $delta,
        string $type,
        ?int $userId = null,
        ?string $notes = null
    ): WarehouseStock {
        return DB::transaction(function () use ($warehouseId, $productId, $delta, $type, $userId, $notes) {
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $productId],
                ['quantity' => 0]
            );
            $stock->increment('quantity', $delta);

            StockMovement::create([
                'product_id' => $productId,
                'from_warehouse_id' => $delta < 0 ? $warehouseId : null,
                'to_warehouse_id' => $delta > 0 ? $warehouseId : null,
                'user_id' => $userId ?? auth()->id(),
                'type' => $type,
                'quantity' => abs($delta),
                'notes' => $notes,
            ]);

            return $stock->fresh();
        });
    }

    public function transferBetweenWarehouses(
        int $fromWarehouseId,
        int $toWarehouseId,
        int $productId,
        int $quantity,
        ?int $userId = null,
        ?string $notes = null
    ): StockMovement {
        if ($fromWarehouseId === $toWarehouseId) {
            throw new \InvalidArgumentException('Gudang asal dan tujuan tidak boleh sama.');
        }

        return DB::transaction(function () use ($fromWarehouseId, $toWarehouseId, $productId, $quantity, $userId, $notes) {
            $fromStock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $fromWarehouseId, 'product_id' => $productId],
                ['quantity' => 0]
            );
            $toStock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $toWarehouseId, 'product_id' => $productId],
                ['quantity' => 0]
            );

            $fromStock->decrement('quantity', $quantity);
            $toStock->increment('quantity', $quantity);

            $movement = StockMovement::create([
                'product_id' => $productId,
                'from_warehouse_id' => $fromWarehouseId,
                'to_warehouse_id' => $toWarehouseId,
                'user_id' => $userId ?? auth()->id(),
                'type' => 'transfer',
                'quantity' => $quantity,
                'notes' => $notes ?? 'Mutasi stok antar gudang',
            ]);

            $this->audit->log(
                'stock_transfer',
                'Product',
                $productId,
                "Transfer {$quantity} unit dari gudang #{$fromWarehouseId} ke #{$toWarehouseId}",
                null,
                ['quantity' => $quantity, 'from' => $fromWarehouseId, 'to' => $toWarehouseId]
            );

            return $movement;
        });
    }

    public function recordBrokenLens(
        int $warehouseId,
        int $productId,
        int $quantity,
        ?int $responsibleUserId = null,
        int $penaltyAmount = 0,
        ?string $notes = null
    ): StockMovement {
        return DB::transaction(function () use ($warehouseId, $productId, $quantity, $responsibleUserId, $penaltyAmount, $notes) {
            $product = Product::findOrFail($productId);
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $productId],
                ['quantity' => 0]
            );
            $stock->decrement('quantity', $quantity);

            $lossAmount = (int) $product->hpp_price * $quantity;

            $movement = StockMovement::create([
                'product_id' => $productId,
                'from_warehouse_id' => $warehouseId,
                'user_id' => auth()->id(),
                'responsible_user_id' => $responsibleUserId,
                'type' => 'broken_lens',
                'quantity' => $quantity,
                'loss_amount' => $lossAmount,
                'penalty_amount' => $penaltyAmount,
                'notes' => $notes ?? 'Lensa pecah / gagal faset',
            ]);

            $this->audit->log(
                'broken_lens',
                'StockMovement',
                $movement->id,
                "Lensa pecah: {$product->name} ({$quantity} pcs). Rugi HPP Rp ".number_format($lossAmount, 0, ',', '.').($penaltyAmount > 0 ? ", Denda Rp ".number_format($penaltyAmount, 0, ',', '.') : ''),
                null,
                ['loss_amount' => $lossAmount, 'penalty_amount' => $penaltyAmount, 'responsible_user_id' => $responsibleUserId]
            );

            return $movement;
        });
    }

    public function recordOpname(
        int $warehouseId,
        int $productId,
        int $actualQty,
        ?string $notes = null
    ): StockMovement {
        return DB::transaction(function () use ($warehouseId, $productId, $actualQty, $notes) {
            $stock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $productId],
                ['quantity' => 0]
            );
            $oldQty = (int) $stock->quantity;
            $diff = $actualQty - $oldQty;
            $stock->update(['quantity' => $actualQty]);

            $movement = StockMovement::create([
                'product_id' => $productId,
                'from_warehouse_id' => $diff < 0 ? $warehouseId : null,
                'to_warehouse_id' => $diff >= 0 ? $warehouseId : null,
                'user_id' => auth()->id(),
                'type' => 'opname',
                'quantity' => abs($diff),
                'notes' => $notes ?? "Stock Opname: {$oldQty} -> {$actualQty}",
            ]);

            $this->audit->log(
                'stock_opname',
                'Product',
                $productId,
                "Stock opname gudang #{$warehouseId}: {$oldQty} -> {$actualQty}",
                ['quantity' => $oldQty],
                ['quantity' => $actualQty]
            );

            return $movement;
        });
    }
}
