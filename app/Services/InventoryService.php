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
 * Mesin persediaan terpadu dengan pemisahan arus fisik dan arus biaya (SAK EMKM / PSAK 14):
 * - Arus fisik: pelacakan & pemotongan Unified product_batches (Auto-FIFO non-kabel, rol fisik kabel, karantina).
 * - Arus biaya (akuntansi): Perpetual Moving Average (Rata-Rata Bergerak) pada products.current_hpp.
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
     * Barang masuk: selalu hitung ulang HPP menggunakan Perpetual Moving Average (rata-rata bergerak tertimbang).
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

        $oldQty = (float) $product->current_stock;
        $oldHpp = (float) $product->current_hpp;
        $newQty = round($oldQty + $qtyBase, 4);
        $newHpp = $newQty > 0
            ? round((($oldQty * $oldHpp) + ($qtyBase * $unitCost)) / $newQty, 4)
            : round($unitCost, 4);

        return $this->apply($product, $newQty, $newHpp, $type, $source, $date, $qtyBase, 0, $unitCost, $batchId, $notes);
    }

    /**
     * Barang keluar dengan Perpetual Moving Average (penjualan POS & write-off).
     * Mempertahankan current_hpp selama stok tersisa > 0, dan menolkan current_hpp ketika stok habis.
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
        $newHpp = $newQty > 0 ? $hpp : 0.0;

        $this->apply($product, $newQty, $newHpp, $type, $source, $date, 0, $qtyBase, $hpp, $batchId, $notes);

        return $hpp;
    }

    /**
     * Barang keluar dengan biaya spesifik PO (khusus retur pembelian di PurchaseService).
     * Mengurangi nilai persediaan sebesar nilai retur PO, menghitung ulang Moving Average untuk stok tersisa,
     * dan mengembalikan selisih/residual pembulatan akurat untuk akun 5-1200 (SELISIH_PERSEDIAAN).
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

        $oldQty = (float) $product->current_stock;
        $oldStockValue = $product->stockValue();
        $outCostValue = round($qtyBase * $unitCost, 2);
        $remainingValue = round($oldStockValue - $outCostValue, 2);
        $newQty = round($oldQty - $qtyBase, 4);

        $targetValue = $newQty > 0 ? max(0.0, $remainingValue) : 0.0;
        $newHpp = $newQty > 0 ? round($targetValue / $newQty, 4) : 0.0;

        $this->apply($product, $newQty, $newHpp, $type, $source, $date, 0, $qtyBase, $unitCost, $batchId, $notes);

        $newStockValue = $product->stockValue();
        $actualInventoryReduction = round($oldStockValue - $newStockValue, 2);
        $residual = round($actualInventoryReduction - $outCostValue, 2);

        return abs($residual) < 0.005 ? 0.0 : $residual;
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
