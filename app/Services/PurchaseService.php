<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\GoodsReceipt;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductUnit;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\SupplierPayment;
use App\Support\Accounts;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Siklus pembelian (inbound):
 *  1. createOrder     : PO (snapshot satuan & faktor konversi; belum ada jurnal)
 *  2. receive         : Convert-on-Receive & Unified product_batches (Kabel & Non-Kabel), jurnal Persediaan (D) / Utang Usaha (K)
 *  3. returnGoods     : Retur 3 metode (debt_cut, refund, replacement + karantina)
 *  4. confirmReplacement / convertReplacementToFinancial : Tindak lanjut retur pending_replacement
 *  5. pay             : Pelunasan/cicilan -> jurnal Utang Usaha (D) / Kas atau Bank (K)
 */
class PurchaseService
{
    public function __construct(
        private InventoryService $inventory,
        private JournalService $journal,
    ) {}

    /**
     * Data JSON untuk form PO: default purchase unit, auto-fill harga beli terakhir
     * (dengan konversi proporsional jika beda satuan), serta info HPP Terakhir & HPP Rata-rata.
     */
    public function productPricingInfo(Product $product): array
    {
        $product->loadMissing(['activeUnits.unit', 'baseUnit']);

        $unitIds = $product->activeUnits->pluck('id')->all();
        $defaultUnit = $product->defaultPurchaseUnit();

        $latestBatch = ProductBatch::where('product_id', $product->id)
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->first();

        $poItems = PurchaseOrderItem::query()
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->join('product_units', 'product_units.id', '=', 'purchase_order_items.product_unit_id')
            ->where('product_units.product_id', $product->id)
            ->where('purchase_orders.status', '!=', 'cancelled')
            ->orderByDesc('purchase_orders.order_date')
            ->orderByDesc('purchase_order_items.id')
            ->select('purchase_order_items.*')
            ->get();

        $latestByUnit = $poItems->unique('product_unit_id')->keyBy('product_unit_id');
        $latestAny = $poItems->first();

        $unitsData = $product->activeUnits->map(function (ProductUnit $u) use ($latestByUnit, $latestAny) {
            $lastPrice = null;
            if ($latestByUnit->has($u->id)) {
                $lastPrice = round((float) $latestByUnit[$u->id]->unit_price, 2);
            } elseif ($latestAny) {
                $lastBase = (float) $latestAny->unit_price / max(1.0, (float) $latestAny->conversion_factor);
                $lastPrice = round($lastBase * (float) $u->conversion_factor, 2);
            }

            return [
                'id' => $u->id,
                'name' => $u->unit->name,
                'code' => $u->unit->code,
                'factor' => (float) $u->conversion_factor,
                'is_default_purchase' => (bool) $u->is_default_purchase,
                'last_purchase_price' => $lastPrice,
            ];
        })->values()->all();

        $lastHpp = $latestBatch ? (float) $latestBatch->unit_cost : (float) $product->current_hpp;
        $avgHpp = (float) $product->current_hpp;

        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'label' => "{$product->sku} — {$product->name}",
            'base_unit' => $product->baseUnit?->name ?? 'Pcs',
            'default_purchase_unit_id' => $defaultUnit?->id,
            'last_hpp' => round($lastHpp, 4),
            'average_hpp' => round($avgHpp, 4),
            'hpp' => round($avgHpp, 4),
            'units' => $unitsData,
        ];
    }

    public function createOrder(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $po = PurchaseOrder::create([
                'po_number' => DocumentNumber::next('PO', $data['order_date']),
                'supplier_id' => $data['supplier_id'],
                'order_date' => $data['order_date'],
                'notes' => $data['notes'] ?? null,
                'status' => 'open',
                'created_by' => auth()->id(),
            ]);

            $units = ProductUnit::whereIn('id', array_column($data['items'], 'product_unit_id'))->get()->keyBy('id');

            foreach ($data['items'] as $item) {
                $po->items()->create([
                    'product_unit_id' => $item['product_unit_id'],
                    'conversion_factor' => $units[$item['product_unit_id']]->conversion_factor,
                    'qty_ordered' => $item['qty_ordered'],
                    'unit_price' => $item['unit_price'],
                ]);
            }

            return $po;
        });
    }

    /**
     * Penerimaan barang (Convert-on-Receive & Unified product_batches untuk Kabel & Non-Kabel).
     *
     * @param  array<int, array{qty_received: float, qty_rejected: float}>  $lines  keyed by purchase_order_item_id
     */
    public function receive(PurchaseOrder $po, string $date, array $lines, ?string $notes = null): GoodsReceipt
    {
        return DB::transaction(function () use ($po, $date, $lines, $notes) {
            $po = PurchaseOrder::whereKey($po->id)->lockForUpdate()->firstOrFail();
            $po->load(['items.receiptItems', 'items.productUnit.product', 'items.productUnit.unit']);

            if (! $po->canReceive()) {
                throw new \DomainException('PO ini tidak dalam status menunggu barang.');
            }

            $errors = [];
            $toProcess = [];
            foreach ($po->items as $item) {
                $received = (int) round((float) ($lines[$item->id]['qty_received'] ?? 0));
                $rejected = (int) round((float) ($lines[$item->id]['qty_rejected'] ?? 0));

                if ($received === 0 && $rejected === 0) {
                    continue;
                }
                if ($rejected > $received) {
                    $errors["items.{$item->id}.qty_rejected"] = 'Qty ditolak tidak boleh melebihi qty datang.';
                }
                if (($received - $rejected) - $item->qtyRemaining() > 0.00005) {
                    $errors["items.{$item->id}.qty_received"] = 'Qty diterima bersih melebihi sisa pesanan (' . $item->qtyRemaining() . ').';
                }
                $toProcess[] = [$item, $received, $rejected];
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
            if (! $toProcess) {
                throw ValidationException::withMessages(['items' => 'Isi minimal satu qty penerimaan.']);
            }

            $gr = GoodsReceipt::create([
                'gr_number' => DocumentNumber::next('GR', $date),
                'purchase_order_id' => $po->id,
                'receipt_date' => $date,
                'notes' => $notes,
                'received_by' => auth()->id(),
            ]);

            $products = $this->inventory->lockProducts(
                array_map(fn ($row) => $row[0]->productUnit->product_id, $toProcess)
            );
            $products->load('units.unit');

            $stockValBefore = round($products->sum(fn (Product $p) => $p->stockValue()), 2);
            $totalValue = 0.0;
            foreach ($toProcess as [$item, $received, $rejected]) {
                $grItem = $gr->items()->create([
                    'purchase_order_item_id' => $item->id,
                    'qty_received' => $received,
                    'qty_rejected' => $rejected,
                ]);

                $accepted = (int) round($grItem->qtyAccepted());
                if ($accepted <= 0) {
                    continue;
                }

                $product = $products[$item->productUnit->product_id];
                $unitCode = strtoupper($item->productUnit->unit->code ?? '');
                $factor = max(1, (int) round((float) $item->conversion_factor));
                $unitCostBase = $item->baseUnitCost();

                // Kabel (ROLL): pecah per rol fisik; Non-Kabel: buat 1 batch per item GR (Unified product_batches)
                if ($unitCode === 'ROLL' && $factor > 1) {
                    for ($i = 0; $i < $accepted; $i++) {
                        $this->inventory->createBatch(
                            $product,
                            $factor,
                            $unitCostBase,
                            'purchase',
                            $gr,
                            $date,
                            'goods_receipt',
                            $gr->id,
                            $item->id,
                            $notes,
                        );
                    }
                } else {
                    $qtyBase = $accepted * $factor;
                    $this->inventory->createBatch(
                        $product,
                        $qtyBase,
                        $unitCostBase,
                        'purchase',
                        $gr,
                        $date,
                        'goods_receipt',
                        $gr->id,
                        $item->id,
                        $notes,
                    );
                }

                $totalValue += $grItem->value($item);
            }

            $totalValue = round($totalValue, 2);
            $stockValAfter = round($products->sum(fn (Product $p) => $p->stockValue()), 2);
            $inventoryInTotal = round($stockValAfter - $stockValBefore, 2);

            if ($totalValue > 0) {
                $jLines = [
                    ['account' => Accounts::PERSEDIAAN, 'debit' => $inventoryInTotal],
                    ['account' => Accounts::UTANG_USAHA, 'credit' => $totalValue],
                ];
                $roundingDiff = round($totalValue - $inventoryInTotal, 2);
                if ($roundingDiff > 0) {
                    $jLines[] = ['account' => Accounts::SELISIH_PERSEDIAAN, 'debit' => $roundingDiff, 'memo' => 'Pembulatan HPP rata-rata'];
                } elseif ($roundingDiff < 0) {
                    $jLines[] = ['account' => Accounts::SELISIH_PERSEDIAAN, 'credit' => abs($roundingDiff), 'memo' => 'Pembulatan HPP rata-rata'];
                }

                $this->journal->post($date, "Penerimaan barang {$gr->gr_number} atas {$po->po_number}", $jLines, $gr);
            }

            $po->load('items.receiptItems');
            $po->update(['status' => $po->isFullyReceived() ? 'completed' : 'partial']);

            return $gr;
        });
    }

    /**
     * Retur pembelian 3 metode penyelesaian:
     *  - 'debt_cut'    : Potong utang PO, stok keluar, jurnal Dr. Utang Usaha / Cr. Persediaan
     *  - 'refund'      : Pengembalian dana ke Kas/Bank, stok keluar, jurnal Dr. Kas-Bank / Cr. Persediaan
     *  - 'replacement' : Tukar barang 1:1, 0 jurnal, stok tetap, batch.quarantined_qty += qty_base, status pending_replacement
     *
     * @param  array<int, float|int>  $lines  qty retur (dalam satuan retur terpilih atau satuan beli PO) keyed by purchase_order_item_id
     * @param  array<int, array<int, int|string>>  $selectedBatchIdsByItem  batch_ids terpilih per purchase_order_item_id
     * @param  array<int, int|string>  $unitIdsByItem  product_unit_id retur per purchase_order_item_id (default satuan beli PO)
     */
    public function returnGoods(
        PurchaseOrder $po,
        string $date,
        array $lines,
        ?string $reason = null,
        array $selectedBatchIdsByItem = [],
        string $settlementType = 'debt_cut',
        ?int $refundAccountId = null,
        ?int $goodsReceiptId = null,
        array $unitIdsByItem = [],
    ): PurchaseReturn {
        return DB::transaction(function () use (
            $po,
            $date,
            $lines,
            $reason,
            $selectedBatchIdsByItem,
            $settlementType,
            $refundAccountId,
            $goodsReceiptId,
            $unitIdsByItem,
        ) {
            if (! array_key_exists($settlementType, PurchaseReturn::SETTLEMENT_TYPES)) {
                throw ValidationException::withMessages(['settlement_type' => 'Cara penyelesaian retur tidak valid.']);
            }

            $po = PurchaseOrder::whereKey($po->id)->lockForUpdate()->firstOrFail();
            $po->load([
                ...PurchaseOrder::SUMMARY_RELATIONS,
                'items.productUnit.product.units.unit',
                'items.productUnit.product.baseUnit',
                'items.productUnit.unit',
            ]);

            if ($goodsReceiptId !== null) {
                $validGr = $po->receipts()->whereKey($goodsReceiptId)->exists();
                if (! $validGr) {
                    throw ValidationException::withMessages([
                        'goods_receipt_id' => 'Dokumen penerimaan barang (GR) tidak termasuk dalam PO ini.',
                    ]);
                }
            }

            $refundAccount = null;
            if ($settlementType === 'refund') {
                if (! $refundAccountId) {
                    throw ValidationException::withMessages([
                        'refund_account_id' => 'Pilih akun Kas/Bank penerima pengembalian dana (Refund).',
                    ]);
                }
                $refundAccount = Account::whereKey($refundAccountId)
                    ->where('is_cash', true)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();
                if (! $refundAccount) {
                    throw ValidationException::withMessages([
                        'refund_account_id' => 'Akun pengembalian dana harus merupakan akun Kas/Bank yang aktif.',
                    ]);
                }
            }

            $errors = [];
            $requested = [];
            foreach ($po->items as $item) {
                $qty = (int) round((float) ($lines[$item->id] ?? 0));
                if ($qty <= 0) {
                    continue;
                }

                $product = $item->productUnit->product;
                $returnUnitId = ! empty($unitIdsByItem[$item->id]) ? (int) $unitIdsByItem[$item->id] : $item->product_unit_id;
                /** @var ProductUnit|null $returnUnit */
                $returnUnit = $product->units->firstWhere('id', $returnUnitId);
                if (! $returnUnit) {
                    $errors["unit_ids.{$item->id}"] = "Satuan retur tidak valid untuk produk {$product->name}.";
                    continue;
                }

                $returnFactor = max(1, (int) round((float) $returnUnit->conversion_factor));
                $qtyBase = $qty * $returnFactor;
                $returnableBase = $item->qtyReturnableBase();

                if ($qtyBase > $returnableBase) {
                    $errors["items.{$item->id}"] = "Qty retur ({$qtyBase} {$product->baseUnit?->name}) melebihi sisa qty diterima yang dapat diretur ({$returnableBase} {$product->baseUnit?->name}).";
                    continue;
                }

                $requested[] = [
                    'item' => $item,
                    'product' => $product,
                    'return_unit' => $returnUnit,
                    'return_factor' => $returnFactor,
                    'qty' => $qty,
                    'qty_base' => $qtyBase,
                ];
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
            if (! $requested) {
                throw ValidationException::withMessages(['items' => 'Isi minimal satu qty retur.']);
            }

            $products = $this->inventory->lockProducts(
                array_map(fn ($r) => $r['product']->id, $requested)
            );
            $products->load('units.unit', 'baseUnit');

            // Resolusi & lock batch per item retur
            $plannedChunks = [];
            $totalReturnValue = 0.0;

            foreach ($requested as $req) {
                /** @var PurchaseOrderItem $item */
                $item = $req['item'];
                /** @var Product $product */
                $product = $products[$req['product']->id];
                /** @var ProductUnit $returnUnit */
                $returnUnit = $req['return_unit'];
                $returnFactor = $req['return_factor'];
                $qty = $req['qty'];
                $qtyBase = $req['qty_base'];
                $unitCode = strtoupper($returnUnit->unit->code ?? '');

                $selectedIds = array_values(array_unique(array_map('intval', array_filter($selectedBatchIdsByItem[$item->id] ?? []))));

                if ($unitCode === 'ROLL' && $returnFactor > 1) {
                    $rollsToReturn = $qty;
                    if (! empty($selectedIds)) {
                        if (count($selectedIds) !== $rollsToReturn) {
                            throw ValidationException::withMessages([
                                "batch_ids.{$item->id}" => 'Jumlah batch rol yang dipilih (' . count($selectedIds) . ") harus sama dengan jumlah retur ({$rollsToReturn} rol).",
                            ]);
                        }

                        $batches = ProductBatch::whereIn('id', $selectedIds)
                            ->where('product_id', $product->id)
                            ->where('purchase_order_item_id', $item->id)
                            ->when($goodsReceiptId, fn ($q) => $q->where('goods_receipt_id', $goodsReceiptId))
                            ->where('status', 'active')
                            ->whereRaw('remaining_qty - quarantined_qty >= ?', [$returnFactor])
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        if ($batches->count() !== $rollsToReturn) {
                            throw ValidationException::withMessages([
                                "batch_ids.{$item->id}" => 'Batch rol yang dipilih tidak valid, bukan milik PO/GR ini, sedang dikarantina, atau sisa stok batch tidak mencukupi (sudah terpotong).',
                            ]);
                        }
                    } else {
                        $batches = ProductBatch::where('product_id', $product->id)
                            ->where('purchase_order_item_id', $item->id)
                            ->when($goodsReceiptId, fn ($q) => $q->where('goods_receipt_id', $goodsReceiptId))
                            ->where('status', 'active')
                            ->whereRaw('remaining_qty - quarantined_qty >= ?', [$returnFactor])
                            ->orderByDesc('id')
                            ->lockForUpdate()
                            ->limit($rollsToReturn)
                            ->get();

                        if ($batches->count() < $rollsToReturn) {
                            throw ValidationException::withMessages([
                                "items.{$item->id}" => "Jumlah rol utuh tersedia dari PO ini tidak mencukupi untuk diretur (tersedia {$batches->count()} rol utuh, diminta {$rollsToReturn} rol).",
                            ]);
                        }
                    }

                    foreach ($batches as $batch) {
                        $lineVal = (int) $returnUnit->id === (int) $item->product_unit_id
                            ? round(1 * (float) $item->unit_price, 2)
                            : round($returnFactor * (float) $batch->unit_cost, 2);

                        $plannedChunks[] = [
                            'item' => $item,
                            'product' => $product,
                            'batch' => $batch,
                            'unit' => $returnUnit,
                            'factor' => $returnFactor,
                            'qty' => 1,
                            'qty_base' => $returnFactor,
                            'value' => $lineVal,
                        ];
                        $totalReturnValue += $lineVal;
                    }
                } else {
                    $batchQuery = ProductBatch::where('product_id', $product->id)
                        ->where('purchase_order_item_id', $item->id)
                        ->when($goodsReceiptId, fn ($q) => $q->where('goods_receipt_id', $goodsReceiptId))
                        ->when(! empty($selectedIds), fn ($q) => $q->whereIn('id', $selectedIds))
                        ->where('status', 'active')
                        ->whereRaw('remaining_qty - quarantined_qty > 0')
                        ->orderBy('received_date', 'asc')
                        ->orderBy('id', 'asc')
                        ->lockForUpdate();

                    $batches = $batchQuery->get();
                    $totalAvailable = (int) $batches->sum(fn (ProductBatch $b) => $b->available_qty);

                    if ($qtyBase > $totalAvailable) {
                        throw ValidationException::withMessages([
                            "items.{$item->id}" => "Qty retur ({$qtyBase} {$product->baseUnit?->name}) melebihi stok tersedia pada batch PO/GR ini ({$totalAvailable} {$product->baseUnit?->name}, tidak termasuk karantina).",
                        ]);
                    }

                    $baseProductUnit = $product->baseProductUnit() ?? $returnUnit;
                    $remainingNeed = $qtyBase;

                    // Jika 1 batch mencukupi seluruh qty_base, simpan persis dengan satuan retur pilihan user
                    $singleBatch = $batches->first(fn (ProductBatch $b) => $b->available_qty >= $qtyBase);
                    if ($singleBatch) {
                        $lineVal = (int) $returnUnit->id === (int) $item->product_unit_id
                            ? round($qty * (float) $item->unit_price, 2)
                            : round($qtyBase * (float) $singleBatch->unit_cost, 2);

                        $plannedChunks[] = [
                            'item' => $item,
                            'product' => $product,
                            'batch' => $singleBatch,
                            'unit' => $returnUnit,
                            'factor' => $returnFactor,
                            'qty' => $qty,
                            'qty_base' => $qtyBase,
                            'value' => $lineVal,
                        ];
                        $totalReturnValue += $lineVal;
                    } else {
                        foreach ($batches as $batch) {
                            if ($remainingNeed <= 0) {
                                break;
                            }
                            $cut = min($remainingNeed, $batch->available_qty);
                            if ($cut <= 0) {
                                continue;
                            }
                            $lineVal = round($cut * (float) $batch->unit_cost, 2);
                            $plannedChunks[] = [
                                'item' => $item,
                                'product' => $product,
                                'batch' => $batch,
                                'unit' => $baseProductUnit,
                                'factor' => 1,
                                'qty' => $cut,
                                'qty_base' => $cut,
                                'value' => $lineVal,
                            ];
                            $totalReturnValue += $lineVal;
                            $remainingNeed -= $cut;
                        }
                    }
                }
            }

            $totalReturnValue = round($totalReturnValue, 2);

            if ($settlementType === 'debt_cut' && $totalReturnValue - $po->outstandingAmount() > 0.005) {
                throw ValidationException::withMessages([
                    'items' => 'Nilai retur potong utang (' . rp($totalReturnValue) . ') melebihi sisa utang PO ini (' . rp($po->outstandingAmount()) . '). Pilih metode Refund atau Tukar Barang 1:1.',
                ]);
            }

            $resolvedGrId = $goodsReceiptId ?? ($plannedChunks[0]['batch']->goods_receipt_id ?? null);

            $return = PurchaseReturn::create([
                'return_number' => DocumentNumber::next('RB', $date),
                'purchase_order_id' => $po->id,
                'goods_receipt_id' => $resolvedGrId,
                'return_date' => $date,
                'reason' => $reason,
                'settlement_type' => $settlementType,
                'status' => $settlementType === 'replacement' ? 'pending_replacement' : 'completed',
                'refund_account_id' => $settlementType === 'refund' ? $refundAccount?->id : null,
                'created_by' => auth()->id(),
            ]);

            $inventoryOutTotal = 0.0;
            $residual = 0.0;

            foreach ($plannedChunks as $chunk) {
                /** @var ProductBatch $batch */
                $batch = $chunk['batch'];
                /** @var Product $product */
                $product = $chunk['product'];
                $qtyBase = (int) $chunk['qty_base'];

                $return->items()->create([
                    'purchase_order_item_id' => $chunk['item']->id,
                    'product_batch_id' => $batch->id,
                    'product_unit_id' => $chunk['unit']->id,
                    'conversion_factor' => $chunk['factor'],
                    'qty' => $chunk['qty'],
                    'qty_base' => $qtyBase,
                ]);

                if ($settlementType === 'replacement') {
                    // Cabang 3: 0 Jurnal, stok & remaining_qty tetap, tambahkan karantina
                    $batch->quarantined_qty += $qtyBase;
                    $batch->save();
                } else {
                    // Cabang 1 (debt_cut) & Cabang 2 (refund)
                    $batch->remaining_qty -= $qtyBase;
                    if ($batch->remaining_qty <= 0) {
                        $batch->status = 'exhausted';
                    }
                    $batch->save();

                    $unitCost = (float) $batch->unit_cost;
                    $residual += $this->inventory->stockOutAtCost(
                        $product,
                        $qtyBase,
                        $unitCost,
                        'purchase_return',
                        $return,
                        $date,
                        $batch->id,
                        $reason,
                    );
                    $inventoryOutTotal += round($qtyBase * $unitCost, 2);
                }
            }

            if ($settlementType !== 'replacement' && $totalReturnValue > 0) {
                $inventoryOutTotal = round($inventoryOutTotal + $residual, 2);
                $debitAccount = $settlementType === 'debt_cut'
                    ? Accounts::UTANG_USAHA
                    : $refundAccount->code;

                $jLines = [
                    ['account' => $debitAccount, 'debit' => $totalReturnValue],
                    ['account' => Accounts::PERSEDIAAN, 'credit' => $inventoryOutTotal],
                ];

                $diff = round($totalReturnValue - $inventoryOutTotal, 2);
                if ($diff > 0) {
                    $jLines[] = ['account' => Accounts::SELISIH_PERSEDIAAN, 'credit' => $diff, 'memo' => 'Penyesuaian selisih nilai retur'];
                } elseif ($diff < 0) {
                    $jLines[] = ['account' => Accounts::SELISIH_PERSEDIAAN, 'debit' => abs($diff), 'memo' => 'Penyesuaian selisih nilai retur'];
                }

                $label = $settlementType === 'debt_cut' ? 'potong utang' : 'refund dana';
                $this->journal->post($date, "Retur pembelian ({$label}) {$return->return_number} atas {$po->po_number}", $jLines, $return);
            }

            return $return;
        });
    }

    /**
     * Tindak lanjut retur pending_replacement #1: Konfirmasi barang pengganti sudah diterima (0 Jurnal).
     */
    public function confirmReplacement(PurchaseReturn $return, ?string $date = null): PurchaseReturn
    {
        return DB::transaction(function () use ($return) {
            $return = PurchaseReturn::with('items')->whereKey($return->id)->lockForUpdate()->firstOrFail();

            if ($return->status !== 'pending_replacement') {
                throw ValidationException::withMessages([
                    'return' => "Retur {$return->return_number} sudah diselesaikan sebelumnya.",
                ]);
            }

            foreach ($return->items as $ri) {
                if (! $ri->product_batch_id) {
                    continue;
                }
                $batch = ProductBatch::whereKey($ri->product_batch_id)->lockForUpdate()->first();
                if ($batch) {
                    $batch->quarantined_qty = max(0, (int) $batch->quarantined_qty - (int) $ri->qty_base);
                    $batch->save();
                }
            }

            AuditLog::withoutAuditing(function () use ($return) {
                $return->update([
                    'status' => 'completed',
                    'resolved_at' => now(),
                    'resolved_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);
            });

            AuditLog::record(
                'confirm_replacement',
                $return,
                "Konfirmasi barang pengganti diterima untuk retur {$return->return_number}",
                ['status' => 'pending_replacement'],
                ['status' => 'completed'],
            );

            return $return->fresh();
        });
    }

    /**
     * Tindak lanjut retur pending_replacement #2: Ubah ke Potong Utang (debt_cut) atau Refund Kas/Bank (refund).
     */
    public function convertReplacementToFinancial(
        PurchaseReturn $return,
        string $newSettlementType,
        ?int $refundAccountId = null,
        ?string $date = null,
    ): PurchaseReturn {
        return DB::transaction(function () use ($return, $newSettlementType, $refundAccountId, $date) {
            if (! in_array($newSettlementType, ['debt_cut', 'refund'], true)) {
                throw ValidationException::withMessages([
                    'settlement_type' => 'Pilihan konversi retur hanya Potong Utang atau Refund Kas/Bank.',
                ]);
            }

            $po = PurchaseOrder::whereKey($return->purchase_order_id)->lockForUpdate()->firstOrFail();
            $po->load(PurchaseOrder::SUMMARY_RELATIONS);

            $return = PurchaseReturn::with(['items.purchaseOrderItem.productUnit', 'items.productBatch'])
                ->whereKey($return->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($return->status !== 'pending_replacement') {
                throw ValidationException::withMessages([
                    'return' => "Retur {$return->return_number} sudah diselesaikan sebelumnya.",
                ]);
            }

            $refundAccount = null;
            if ($newSettlementType === 'refund') {
                if (! $refundAccountId) {
                    throw ValidationException::withMessages([
                        'refund_account_id' => 'Pilih akun Kas/Bank untuk pengembalian dana (Refund).',
                    ]);
                }
                $refundAccount = Account::whereKey($refundAccountId)
                    ->where('is_cash', true)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();
                if (! $refundAccount) {
                    throw ValidationException::withMessages([
                        'refund_account_id' => 'Akun pengembalian dana harus akun Kas/Bank yang aktif.',
                    ]);
                }
            }

            $totalReturnValue = round($return->items->sum(fn ($ri) => $ri->value($ri->purchaseOrderItem)), 2);

            if ($newSettlementType === 'debt_cut' && $totalReturnValue - $po->outstandingAmount() > 0.005) {
                throw ValidationException::withMessages([
                    'settlement_type' => 'Sisa utang PO (' . rp($po->outstandingAmount()) . ') tidak cukup untuk potong utang (' . rp($totalReturnValue) . '). Pilih metode Refund Kas/Bank.',
                ]);
            }

            $productIds = $return->items->map(fn ($ri) => $ri->purchaseOrderItem->productUnit->product_id)->all();
            $products = $this->inventory->lockProducts($productIds);

            $txDate = $date ?? now()->toDateString();
            $inventoryOutTotal = 0.0;
            $residual = 0.0;

            foreach ($return->items as $ri) {
                $qtyBase = (int) $ri->qty_base;
                $product = $products[$ri->purchaseOrderItem->productUnit->product_id];
                $batch = ProductBatch::whereKey($ri->product_batch_id)->lockForUpdate()->firstOrFail();

                $batch->quarantined_qty = max(0, (int) $batch->quarantined_qty - $qtyBase);
                $batch->remaining_qty = max(0, (int) $batch->remaining_qty - $qtyBase);
                if ($batch->remaining_qty <= 0) {
                    $batch->status = 'exhausted';
                }
                $batch->save();

                $unitCost = (float) $batch->unit_cost;
                $residual += $this->inventory->stockOutAtCost(
                    $product,
                    $qtyBase,
                    $unitCost,
                    'purchase_return',
                    $return,
                    $txDate,
                    $batch->id,
                    "Konversi retur {$return->return_number} ke " . PurchaseReturn::SETTLEMENT_TYPES[$newSettlementType],
                );
                $inventoryOutTotal += round($qtyBase * $unitCost, 2);
            }

            AuditLog::withoutAuditing(function () use ($return, $newSettlementType, $refundAccount) {
                $return->update([
                    'settlement_type' => $newSettlementType,
                    'refund_account_id' => $newSettlementType === 'refund' ? $refundAccount?->id : null,
                    'status' => 'completed',
                    'resolved_at' => now(),
                    'resolved_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);
            });

            AuditLog::record(
                'convert_settlement',
                $return,
                "Konversi retur {$return->return_number} dari Tukar Barang ke " . PurchaseReturn::SETTLEMENT_TYPES[$newSettlementType],
                ['settlement_type' => 'replacement', 'status' => 'pending_replacement'],
                ['settlement_type' => $newSettlementType, 'status' => 'completed', 'refund_account_id' => $refundAccount?->id],
            );

            if ($totalReturnValue > 0) {
                $inventoryOutTotal = round($inventoryOutTotal + $residual, 2);
                $debitAccount = $newSettlementType === 'debt_cut'
                    ? Accounts::UTANG_USAHA
                    : $refundAccount->code;

                $jLines = [
                    ['account' => $debitAccount, 'debit' => $totalReturnValue],
                    ['account' => Accounts::PERSEDIAAN, 'credit' => $inventoryOutTotal],
                ];

                $diff = round($totalReturnValue - $inventoryOutTotal, 2);
                if ($diff > 0) {
                    $jLines[] = ['account' => Accounts::SELISIH_PERSEDIAAN, 'credit' => $diff, 'memo' => 'Penyesuaian selisih nilai retur'];
                } elseif ($diff < 0) {
                    $jLines[] = ['account' => Accounts::SELISIH_PERSEDIAAN, 'debit' => abs($diff), 'memo' => 'Penyesuaian selisih nilai retur'];
                }

                $label = $newSettlementType === 'debt_cut' ? 'potong utang' : 'refund dana';
                $this->journal->post($txDate, "Penyelesaian retur {$return->return_number} ({$label}) atas {$po->po_number}", $jLines, $return);
            }

            return $return->fresh();
        });
    }

    public function pay(PurchaseOrder $po, string $date, float $amount, int $accountId, ?string $notes = null, ?string $proofPath = null): SupplierPayment
    {
        return DB::transaction(function () use ($po, $date, $amount, $accountId, $notes, $proofPath) {
            $po = PurchaseOrder::whereKey($po->id)->lockForUpdate()->firstOrFail();
            $po->load(PurchaseOrder::SUMMARY_RELATIONS);

            $amount = round($amount, 2);
            $outstanding = $po->outstandingAmount();
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal pembayaran harus lebih dari 0.']);
            }
            if ($amount - $outstanding > 0.005) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa utang (Rp ' . number_format($outstanding, 0, ',', '.') . ').']);
            }

            $account = Account::whereKey($accountId)->where('is_cash', true)->where('is_active', true)->lockForUpdate()->firstOrFail();
            $balance = $account->balance();
            if ($amount - $balance > 0.005) {
                throw ValidationException::withMessages([
                    'account_id' => "Saldo {$account->name} tidak cukup (Rp " . number_format($balance, 0, ',', '.') . ').',
                ]);
            }

            $payment = SupplierPayment::create([
                'payment_number' => DocumentNumber::next('BYR', $date),
                'purchase_order_id' => $po->id,
                'payment_date' => $date,
                'amount' => $amount,
                'account_id' => $account->id,
                'proof_path' => $proofPath,
                'notes' => $notes,
                'created_by' => auth()->id(),
            ]);

            $this->journal->post($date, "Pembayaran utang {$po->po_number} ({$payment->payment_number})", [
                ['account' => Accounts::UTANG_USAHA, 'debit' => $amount],
                ['account' => $account->code, 'credit' => $amount],
            ], $payment);

            return $payment;
        });
    }

    public function cancel(PurchaseOrder $po): void
    {
        DB::transaction(function () use ($po) {
            $po = PurchaseOrder::whereKey($po->id)->lockForUpdate()->firstOrFail();
            if (! $po->canCancel()) {
                throw new \DomainException('PO hanya bisa dibatalkan bila belum ada penerimaan barang.');
            }
            $po->update(['status' => 'cancelled']);
        });
    }

    /** Tutup PO walau belum semua barang datang (supplier tidak sanggup memenuhi sisa). */
    public function markAsComplete(PurchaseOrder $po): void
    {
        DB::transaction(function () use ($po) {
            $po = PurchaseOrder::whereKey($po->id)->lockForUpdate()->firstOrFail();
            if ($po->status !== 'partial') {
                throw new \DomainException('Hanya PO yang diterima sebagian yang bisa ditutup manual.');
            }
            $po->update(['status' => 'completed']);
        });
    }
}
