<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mesin persediaan terpadu berbasis Unified product_batches (FIFO) + kartu stok + cache HPP rata-rata tertimbang.
 *
 * Semua method mengasumsikan baris produk SUDAH di-lock lewat lockProducts()
 * di dalam DB::transaction() (pessimistic locking).
 */
class InventoryService
{
    /**
     * Lock baris produk (SELECT ... FOR UPDATE) dengan urutan id menaik
     * agar dua transaksi yang mengunci produk sama tidak saling deadlock.
     *
     * @param  array<int>  $productIds
     * @return Collection<int, Product>
     */
    public function lockProducts(array $productIds): Collection
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('lockProducts() harus dipanggil di dalam transaksi database.');
        }

        $ids = array_values(array_unique($productIds));
        sort($ids);

        return Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    /**
     * Generate nomor SKU Batch unik: -ROL001 untuk produk kabel rol, -BCH001 untuk produk non-kabel.
     */
    public function nextBatchSku(Product $product): string
    {
        $suffix = $product->hasRollUnit() ? '-ROL' : '-BCH';
        $prefix = $product->sku . $suffix;
        $count = ProductBatch::where('product_id', $product->id)->count();
        $seq = $count + 1;

        while (ProductBatch::where('batch_sku', sprintf('%s%03d', $prefix, $seq))->exists()) {
            $seq++;
        }

        return sprintf('%s%03d', $prefix, $seq);
    }

    /**
     * Buat batch persediaan terpadu (untuk Kabel maupun Non-Kabel) dan catat mutasi masuk.
     */
    public function createBatch(
        Product $product,
        int $qtyBase,
        float $unitCost,
        string $movementType,
        ?Model $source,
        CarbonInterface|string $date,
        string $batchSourceType = 'goods_receipt',
        ?int $goodsReceiptId = null,
        ?int $poItemId = null,
        ?string $notes = null,
    ): ProductBatch {
        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'source_type' => $batchSourceType,
            'goods_receipt_id' => $goodsReceiptId,
            'purchase_order_item_id' => $poItemId,
            'batch_sku' => $this->nextBatchSku($product),
            'initial_qty' => $qtyBase,
            'remaining_qty' => $qtyBase,
            'quarantined_qty' => 0,
            'unit_cost' => round($unitCost, 4),
            'received_date' => $date instanceof CarbonInterface ? $date->toDateString() : substr((string) $date, 0, 10),
            'status' => 'active',
        ]);

        $this->stockIn($product, $qtyBase, $unitCost, $movementType, $source, $date, $batch->id, $notes);

        return $batch;
    }

    /**
     * Wrapper kompatibel untuk pembuatan batch rol fisik kabel.
     */
    public function createRollBatch(
        Product $product,
        int $qtyBase,
        float $unitCost,
        string $type,
        ?Model $source,
        CarbonInterface|string $date,
        ?int $goodsReceiptId = null,
        ?int $poItemId = null,
        ?string $batchSourceType = null,
        ?string $notes = null,
    ): ProductBatch {
        $resolvedSourceType = $batchSourceType ?? ($goodsReceiptId ? 'goods_receipt' : 'opening_balance');

        return $this->createBatch(
            $product,
            $qtyBase,
            $unitCost,
            $type,
            $source,
            $date,
            $resolvedSourceType,
            $goodsReceiptId,
            $poItemId,
            $notes,
        );
    }

    /**
     * Hitung ulang stok & HPP rata-rata tertimbang dari seluruh batch aktif produk.
     *
     * @return array{0: float, 1: float, 2: float}|null [qty, hpp, totalValue]
     */
    public function recalculateFromBatches(Product $product): ?array
    {
        if (! ProductBatch::where('product_id', $product->id)->exists()) {
            return null;
        }

        $activeBatches = ProductBatch::where('product_id', $product->id)
            ->where('status', 'active')
            ->where('remaining_qty', '>', 0)
            ->get(['remaining_qty', 'unit_cost']);

        $newQty = (float) $activeBatches->sum('remaining_qty');
        $totalVal = (float) $activeBatches->sum(fn ($b) => (int) $b->remaining_qty * (float) $b->unit_cost);
        $newHpp = $newQty > 0 ? round($totalVal / $newQty, 4) : 0.0;

        return [$newQty, $newHpp, $totalVal];
    }

    /**
     * Barang masuk. Jika produk berbasis batch, saldo dan HPP disinkronkan langsung dari batch aktif
     * (dengan catatan batch terkait sudah disimpan sebelum memanggil stockIn).
     */
    public function stockIn(
        Product $product,
        float $qtyBase,
        float $unitCost,
        string $type,
        ?Model $source,
        CarbonInterface|string $date,
        ?int $batchId = null,
        ?string $notes = null,
    ): StockMovement {
        if ($qtyBase <= 0) {
            throw new \DomainException('Qty masuk harus lebih dari 0.');
        }

        $calc = $batchId !== null ? $this->recalculateFromBatches($product) : null;
        if ($calc !== null) {
            [$newQty, $newHpp] = $calc;
        } else {
            $oldQty = (float) $product->current_stock;
            $oldHpp = (float) $product->current_hpp;
            $newQty = round($oldQty + $qtyBase, 4);
            $newHpp = $newQty > 0
                ? round((($oldQty * $oldHpp) + ($qtyBase * $unitCost)) / $newQty, 4)
                : round($unitCost, 4);
        }

        return $this->apply($product, $newQty, $newHpp, $type, $source, $date, $qtyBase, 0, $unitCost, $batchId, $notes);
    }

    /**
     * Barang keluar dengan HPP rata-rata saat ini (untuk kompatibilitas non-batch).
     */
    public function stockOutAtAverage(
        Product $product,
        float $qtyBase,
        string $type,
        ?Model $source,
        CarbonInterface|string $date,
        ?int $batchId = null,
        ?string $notes = null,
    ): float {
        $this->assertAvailable($product, $qtyBase);

        $hpp = (float) $product->current_hpp;
        $newQty = round((float) $product->current_stock - $qtyBase, 4);

        $this->apply($product, $newQty, $hpp, $type, $source, $date, 0, $qtyBase, $hpp, $batchId, $notes);

        return $hpp;
    }

    /**
     * Barang keluar dengan biaya spesifik batch (penjualan FIFO, write-off, retur pembelian).
     * Pastikan perubahan remaining_qty batch SUDAH disimpan ke DB sebelum memanggil method ini.
     *
     * @return float Selisih nilai (0.0 untuk stok berbasis Unified product_batches)
     */
    public function stockOutAtCost(
        Product $product,
        float $qtyBase,
        float $unitCost,
        string $type,
        ?Model $source,
        CarbonInterface|string $date,
        ?int $batchId = null,
        ?string $notes = null,
    ): float {
        $this->assertAvailable($product, $qtyBase);

        $calc = $batchId !== null ? $this->recalculateFromBatches($product) : null;
        if ($calc !== null) {
            [$newQty, $newHpp] = $calc;
            $residual = 0.0;
        } else {
            $oldQty = (float) $product->current_stock;
            $remainingValue = ($oldQty * (float) $product->current_hpp) - ($qtyBase * $unitCost);
            $newQty = round($oldQty - $qtyBase, 4);

            $targetValue = $newQty > 0 ? max(0, $remainingValue) : 0;
            $newHpp = $newQty > 0 ? round($targetValue / $newQty, 4) : 0;
            $residual = round($remainingValue - $targetValue, 2);
            if (abs($residual) < 0.01) {
                $residual = 0.0;
            }
        }

        $this->apply($product, $newQty, $newHpp, $type, $source, $date, 0, $qtyBase, $unitCost, $batchId, $notes);

        return $residual;
    }

    public function writeOffBatch(ProductBatch $batch, ?int $qty = null, string $reason = '', ?string $date = null): StockMovement
    {
        return app(ProductService::class)->writeOffBatch($batch, $qty, $reason, $date);
    }

    private function assertAvailable(Product $product, float $qtyBase): void
    {
        if ($qtyBase <= 0) {
            throw new \DomainException('Qty keluar harus lebih dari 0.');
        }
        if ($qtyBase - (float) $product->current_stock > 0.00005) {
            throw new \DomainException(sprintf(
                'Stok %s tidak mencukupi (tersedia %s, diminta %s).',
                $product->name,
                rtrim(rtrim(number_format((float) $product->current_stock, 4, ',', '.'), '0'), ','),
                rtrim(rtrim(number_format($qtyBase, 4, ',', '.'), '0'), ','),
            ));
        }
    }

    private function apply(
        Product $product,
        float $newQty,
        float $newHpp,
        string $type,
        ?Model $source,
        CarbonInterface|string $date,
        float $qtyIn,
        float $qtyOut,
        float $unitCost,
        ?int $batchId = null,
        ?string $notes = null,
    ): StockMovement {
        $product->forceFill([
            'current_stock' => $newQty,
            'current_hpp' => $newHpp,
        ])->save();

        return StockMovement::create([
            'product_id' => $product->id,
            'product_batch_id' => $batchId,
            'movement_date' => $date instanceof CarbonInterface ? $date : Carbon::parse($date)->setTimeFrom(now()),
            'type' => $type,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'qty_in' => $qtyIn,
            'qty_out' => $qtyOut,
            'unit_cost' => round($unitCost, 4),
            'balance_qty' => $newQty,
            'balance_hpp' => $newHpp,
            'notes' => $notes,
            'created_by' => auth()->id(),
        ]);
    }
}
