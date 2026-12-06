<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductUnit;
use App\Models\StockMovement;
use App\Support\Accounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function __construct(
        private InventoryService $inventory,
        private JournalService $journal,
    ) {}

    /**
     * Buat produk + satuan + (opsional) saldo awal stok.
     * Saldo awal dijurnal: Persediaan (D) / Modal Pemilik (K).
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

            $product->units()->create([
                'unit_id' => $data['base_unit_id'],
                'conversion_factor' => 1,
                'selling_price' => $data['base_selling_price'],
                'is_active' => true,
            ]);

            foreach ($data['units'] ?? [] as $row) {
                $product->units()->create([
                    'unit_id' => $row['unit_id'],
                    'conversion_factor' => $row['conversion_factor'],
                    'selling_price' => $row['selling_price'],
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
                        $this->inventory->createRollBatch($product, $chunk, $cost, 'opening', $product, $date);
                        $remaining -= $chunk;
                    }
                } else {
                    $this->inventory->stockIn($product, $openingQty, $cost, 'opening', $product, $date);
                }

                $value = round($openingQty * $cost, 2);
                $this->journal->post($date, "Saldo awal persediaan {$product->sku} - {$product->name}", [
                    ['account' => Accounts::PERSEDIAAN, 'debit' => $value],
                    ['account' => Accounts::MODAL, 'credit' => $value],
                ], $product);
            }

            return $product;
        });
    }

    /**
     * Update data produk. Satuan dasar tidak bisa diubah (stok dinyatakan dalam satuan dasar).
     * Satuan yang dihapus dari form dinonaktifkan, bukan dihapus, agar histori transaksi utuh.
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

            $product->units()->where('unit_id', $product->base_unit_id)->update([
                'selling_price' => $data['base_selling_price'],
                'is_active' => true,
            ]);

            $keptIds = [];
            foreach ($data['units'] ?? [] as $row) {
                /** @var ProductUnit $unit */
                $unit = $product->units()->firstOrNew(['unit_id' => $row['unit_id']]);
                $unit->fill([
                    'conversion_factor' => $row['conversion_factor'],
                    'selling_price' => $row['selling_price'],
                    'is_active' => true,
                ])->save();
                $keptIds[] = $unit->id;
            }

            $product->units()
                ->where('unit_id', '!=', $product->base_unit_id)
                ->whereNotIn('id', $keptIds)
                ->update(['is_active' => false]);

            return $product;
        });
    }

    /**
     * Write-off stok rol fisik (rusak, cacat, hilang, atau susut).
     * Mengeluarkan stok pada HPP Moving Average dan menjurnal Beban Write-off (D) / Persediaan (K).
     */
    public function writeOffBatch(ProductBatch $batch, int $qty, string $reason, ?string $date = null): StockMovement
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
            if ($batch->status !== 'active' || $batch->remaining_qty <= 0) {
                throw ValidationException::withMessages([
                    'batch' => "Batch {$batch->batch_sku} sudah tidak aktif atau habis.",
                ]);
            }
            if ($qty <= 0 || $qty > $batch->remaining_qty) {
                throw ValidationException::withMessages([
                    'qty' => "Kuantitas write-off ({$qty}) tidak valid atau melebihi sisa batch {$batch->batch_sku} ({$batch->remaining_qty}).",
                ]);
            }

            $batch->remaining_qty -= $qty;
            $batch->written_off_at = now();
            $batch->written_off_by = auth()->id();
            $batch->write_off_reason = $reason;
            $batch->status = $batch->remaining_qty <= 0 ? 'written_off' : 'active';
            $batch->save();

            $txDate = $date ?? now()->toDateString();
            $hpp = $this->inventory->stockOutAtAverage($product, $qty, 'write_off', $batch, $txDate, $batch->id);

            $movement = StockMovement::where('product_id', $product->id)
                ->where('product_batch_id', $batch->id)
                ->where('type', 'write_off')
                ->latest('id')
                ->firstOrFail();

            $lossValue = round($qty * $hpp, 2);
            if ($lossValue > 0) {
                $unitName = $product->baseUnit?->name ?? 'Unit';
                $this->journal->post($txDate, "Write-off batch {$batch->batch_sku} ({$qty} {$unitName}): {$reason}", [
                    ['account' => Accounts::BEBAN_WRITEOFF, 'debit' => $lossValue],
                    ['account' => Accounts::PERSEDIAAN, 'credit' => $lossValue],
                ], $batch);
            }

            return $movement;
        });
    }
}
