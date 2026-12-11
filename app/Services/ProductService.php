<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductUnit;
use App\Models\StockMovement;
use App\Support\Accounts;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function __construct(
        private InventoryService $inventory,
        private JournalService $journal,
    ) {}

    /**
     * Buat produk + satuan (termasuk penandaan default purchase) + (opsional) saldo awal stok.
     * Semua produk (Kabel & Non-Kabel) memakai Unified product_batches.
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $product = Product::create([
                'sku' => $data['sku'],
                'name' => $data['name'],
                'base_unit_id' => $data['base_unit_id'],
                'min_stock' => $data['min_stock'] ?? 0,
                'is_active' => true,
            ]);

            $hasDefaultSecondary = false;
            foreach ($data['units'] ?? [] as $row) {
                if (! empty($row['is_default_purchase'])) {
                    $hasDefaultSecondary = true;
                    break;
                }
            }

            $product->units()->create([
                'unit_id' => $data['base_unit_id'],
                'conversion_factor' => 1,
                'selling_price' => $data['base_selling_price'],
                'is_default_purchase' => ! $hasDefaultSecondary && (bool) ($data['base_is_default_purchase'] ?? false),
                'is_active' => true,
            ]);

            $assignedDefault = false;
            foreach ($data['units'] ?? [] as $row) {
                $isDefault = ! $assignedDefault && ! empty($row['is_default_purchase']);
                if ($isDefault) {
                    $assignedDefault = true;
                }
                $product->units()->create([
                    'unit_id' => $row['unit_id'],
                    'conversion_factor' => $row['conversion_factor'],
                    'selling_price' => $row['selling_price'],
                    'is_default_purchase' => $isDefault,
                    'is_active' => true,
                ]);
            }

            $openingQty = (int) round((float) ($data['opening_qty'] ?? 0));
            if ($openingQty > 0) {
                $cost = (float) $data['opening_cost'];
                $date = $data['opening_date'] ?? now()->toDateString();
                $product = $this->inventory->lockProducts([$product->id])->first();
                $product->load('units.unit');

                $rollUnit = $product->units->first(fn ($pu) => $pu->is_active && strtoupper($pu->unit?->code ?? '') === 'ROLL');
                if ($rollUnit && (int) round((float) $rollUnit->conversion_factor) > 1) {
                    $rollCapacity = (int) round((float) $rollUnit->conversion_factor);
                    $remaining = $openingQty;
                    while ($remaining > 0) {
                        $chunk = min($rollCapacity, $remaining);
                        $this->inventory->createBatch($product, $chunk, $cost, 'opening', $product, $date, 'opening_balance');
                        $remaining -= $chunk;
                    }
                } else {
                    $this->inventory->createBatch($product, $openingQty, $cost, 'opening', $product, $date, 'opening_balance');
                }

                $value = round($openingQty * $cost, 2);
                if ($value > 0) {
                    $this->journal->post($date, "Saldo awal persediaan {$product->sku} - {$product->name}", [
                        ['account' => Accounts::PERSEDIAAN, 'debit' => $value],
                        ['account' => Accounts::MODAL, 'credit' => $value],
                    ], $product);
                }
            }

            return $product;
        });
    }

    /**
     * Update data produk & satuan. Memastikan maksimal 1 satuan aktif bertanda is_default_purchase.
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $product->update([
                'sku' => $data['sku'],
                'name' => $data['name'],
                'min_stock' => $data['min_stock'] ?? 0,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            $hasDefaultSecondary = false;
            foreach ($data['units'] ?? [] as $row) {
                if (! empty($row['is_default_purchase'])) {
                    $hasDefaultSecondary = true;
                    break;
                }
            }

            $baseUnitRow = $product->units()->where('unit_id', $product->base_unit_id)->first();
            $oldBasePrice = $baseUnitRow ? (float) $baseUnitRow->selling_price : null;
            $newBasePrice = round((float) $data['base_selling_price'], 2);

            if ($baseUnitRow) {
                $baseUnitRow->update([
                    'selling_price' => $newBasePrice,
                    'is_default_purchase' => ! $hasDefaultSecondary && (bool) ($data['base_is_default_purchase'] ?? false),
                    'is_active' => true,
                ]);
                if ($oldBasePrice !== null && abs($oldBasePrice - $newBasePrice) >= 0.01) {
                    AuditLog::record(
                        'price_changed',
                        $product,
                        "Ubah harga jual satuan dasar {$product->sku} dari " . rp($oldBasePrice) . ' menjadi ' . rp($newBasePrice),
                        ['base_selling_price' => $oldBasePrice],
                        ['base_selling_price' => $newBasePrice],
                    );
                }
            }

            $keptIds = [];
            $assignedDefault = false;
            foreach ($data['units'] ?? [] as $row) {
                $isDefault = ! $assignedDefault && ! empty($row['is_default_purchase']);
                if ($isDefault) {
                    $assignedDefault = true;
                }

                /** @var ProductUnit $unit */
                $unit = $product->units()->firstOrNew(['unit_id' => $row['unit_id']]);
                $oldPrice = $unit->exists ? (float) $unit->selling_price : null;
                $newPrice = round((float) $row['selling_price'], 2);
                $unit->fill([
                    'conversion_factor' => $row['conversion_factor'],
                    'selling_price' => $newPrice,
                    'is_default_purchase' => $isDefault,
                    'is_active' => true,
                ])->save();
                if ($oldPrice !== null && abs($oldPrice - $newPrice) >= 0.01) {
                    AuditLog::record(
                        'price_changed',
                        $product,
                        "Ubah harga jual satuan konversi {$product->sku} dari " . rp($oldPrice) . ' menjadi ' . rp($newPrice),
                        ['unit_id' => $unit->unit_id, 'selling_price' => $oldPrice],
                        ['unit_id' => $unit->unit_id, 'selling_price' => $newPrice],
                    );
                }
                $keptIds[] = $unit->id;
            }

            $product->units()
                ->where('unit_id', '!=', $product->base_unit_id)
                ->whereNotIn('id', $keptIds)
                ->update([
                    'is_active' => false,
                    'is_default_purchase' => false,
                ]);

            return $product;
        });
    }

    /**
     * Write-off batch spesifik (khususnya rol fisik kabel).
     * Jika $qty null, otomatis menolkan seluruh available_qty rol (melewati quarantined_qty).
     * Mencatat mutasi write_off dan menjurnal Beban Write-off (5-1300) / Persediaan (1-1300).
     */
    public function writeOffBatch(ProductBatch $batch, ?int $qty = null, string $reason = '', ?string $date = null): StockMovement
    {
        return DB::transaction(function () use ($batch, $qty, $reason, $date) {
            $products = $this->inventory->lockProducts([$batch->product_id]);
            $product = $products[$batch->product_id];
            $product->loadMissing('baseUnit');

            $batch = ProductBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'Alasan write-off wajib diisi.']);
            }

            $available = $batch->available_qty;
            if ($batch->status !== 'active' || $available <= 0) {
                throw ValidationException::withMessages([
                    'batch' => "Batch {$batch->batch_sku} tidak memiliki stok tersedia untuk di-write-off (sisa tersedia: {$available}, karantina: {$batch->quarantined_qty}).",
                ]);
            }

            $qtyToCut = $qty ?? $available;
            if ($qtyToCut <= 0 || $qtyToCut > $available) {
                throw ValidationException::withMessages([
                    'qty' => "Kuantitas write-off ({$qtyToCut}) melebihi stok tersedia pada batch {$batch->batch_sku} ({$available} {$product->baseUnit?->name}). Stok karantina tidak boleh di-write-off.",
                ]);
            }

            $batch->remaining_qty -= $qtyToCut;
            $batch->written_off_at = now();
            $batch->written_off_by = auth()->id();
            $batch->write_off_reason = $reason;
            $batch->status = $batch->remaining_qty <= 0 ? 'written_off' : 'active';
            $batch->save();

            $txDate = $date ?? now()->toDateString();
            $unitCost = (float) $batch->unit_cost;
            $residual = $this->inventory->stockOutAtCost($product, $qtyToCut, $unitCost, 'write_off', $batch, $txDate, $batch->id, $reason);

            $movement = StockMovement::where('product_id', $product->id)
                ->where('product_batch_id', $batch->id)
                ->where('type', 'write_off')
                ->latest('id')
                ->firstOrFail();

            $lossValue = round(($qtyToCut * $unitCost) + $residual, 2);
            $unitName = $product->baseUnit?->name ?? 'Unit';
            if ($lossValue > 0) {
                $this->journal->post($txDate, "Write-off batch {$batch->batch_sku} ({$qtyToCut} {$unitName}): {$reason}", [
                    ['account' => Accounts::BEBAN_WRITEOFF, 'debit' => $lossValue],
                    ['account' => Accounts::PERSEDIAAN, 'credit' => $lossValue],
                ], $batch);
            }

            AuditLog::record(
                'write_off',
                $product,
                "Write-off batch {$batch->batch_sku} ({$qtyToCut} {$unitName}): {$reason}",
                ['batch_sku' => $batch->batch_sku, 'remaining_qty' => $batch->remaining_qty + $qtyToCut],
                ['batch_sku' => $batch->batch_sku, 'qty_cut' => $qtyToCut, 'remaining_qty' => $batch->remaining_qty, 'loss_value' => $lossValue, 'reason' => $reason],
            );

            return $movement;
        });
    }

    /**
     * Write-off produk Non-Kabel secara Auto-FIFO dari batch aktif tertua.
     * Hanya memotong available_qty tiap batch (melewati quarantined_qty), mencatat 1 stock_movements per batch,
     * dan menghasilkan 1 jurnal konsolidasi Dr. 5-1300 / Cr. 1-1300.
     *
     * @return Collection<int, StockMovement>
     */
    public function writeOffProductFifo(Product $product, int $qty, string $reason, ?string $date = null): Collection
    {
        return DB::transaction(function () use ($product, $qty, $reason, $date) {
            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'Alasan write-off wajib diisi.']);
            }
            if ($qty <= 0) {
                throw ValidationException::withMessages(['qty' => 'Kuantitas write-off harus lebih dari 0.']);
            }

            $products = $this->inventory->lockProducts([$product->id]);
            $product = $products[$product->id];
            $product->loadMissing('baseUnit');

            $batches = ProductBatch::where('product_id', $product->id)
                ->where('status', 'active')
                ->whereRaw('remaining_qty - quarantined_qty > 0')
                ->orderBy('received_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $totalAvailable = (int) $batches->sum(fn (ProductBatch $b) => $b->available_qty);
            if ($qty > $totalAvailable) {
                throw ValidationException::withMessages([
                    'qty' => "Kuantitas write-off ({$qty}) melebihi total stok tersedia {$product->name} ({$totalAvailable} {$product->baseUnit?->name}, tidak termasuk stok karantina).",
                ]);
            }

            $txDate = $date ?? now()->toDateString();
            $remainingToCut = $qty;
            $totalLossRaw = 0.0;
            $residual = 0.0;
            $movements = collect();

            foreach ($batches as $batch) {
                if ($remainingToCut <= 0) {
                    break;
                }

                $available = $batch->available_qty;
                if ($available <= 0) {
                    continue;
                }

                $cut = min($remainingToCut, $available);
                $batch->remaining_qty -= $cut;
                $batch->written_off_at = now();
                $batch->written_off_by = auth()->id();
                $batch->write_off_reason = $reason;
                if ($batch->remaining_qty <= 0) {
                    $batch->status = 'written_off';
                }
                $batch->save();

                $unitCost = (float) $batch->unit_cost;
                $residual += $this->inventory->stockOutAtCost($product, $cut, $unitCost, 'write_off', $batch, $txDate, $batch->id, $reason);

                $movement = StockMovement::where('product_id', $product->id)
                    ->where('product_batch_id', $batch->id)
                    ->where('type', 'write_off')
                    ->latest('id')
                    ->first();
                if ($movement) {
                    $movements->push($movement);
                }

                $totalLossRaw += $cut * $unitCost;
                $remainingToCut -= $cut;
            }

            $lossValue = round($totalLossRaw + $residual, 2);
            $unitName = $product->baseUnit?->name ?? 'Unit';
            if ($lossValue > 0) {
                $this->journal->post($txDate, "Write-off FIFO {$product->sku} - {$product->name} ({$qty} {$unitName}): {$reason}", [
                    ['account' => Accounts::BEBAN_WRITEOFF, 'debit' => $lossValue],
                    ['account' => Accounts::PERSEDIAAN, 'credit' => $lossValue],
                ], $product);
            }

            AuditLog::record(
                'write_off',
                $product,
                "Write-off stok {$product->sku} ({$qty} {$unitName}): {$reason}",
                null,
                ['qty_cut' => $qty, 'batches_affected' => $movements->count(), 'loss_value' => $lossValue, 'reason' => $reason],
            );

            return $movements;
        });
    }
}
