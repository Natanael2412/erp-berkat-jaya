<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ProductBatch;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Support\Accounts;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Siklus penjualan (outbound / POS) dengan pemisahan arus fisik dan arus biaya:
 * - Arus fisik: validasi available_qty (remaining_qty - quarantined_qty), pilih rol fisik kabel, Auto-FIFO batch non-kabel.
 * - Arus biaya: Perpetual Moving Average (products.current_hpp); jurnal HPP & Persediaan dari selisih stockValue().
 * - Void: mengembalikan remaining_qty persis ke batch asal, memulihkan stok memakai unit_cost (Moving Average saat jual), dan membalik jurnal.
 */
class SalesService
{
    public function __construct(
        private InventoryService $inventory,
        private JournalService $journal,
    ) {}

    /**
     * @param  array<int, array{product_unit_id: int, qty: int|float, product_batch_id?: int|null}>  $cart
     */
    public function checkout(array $cart, string $paymentMethod, float $amountPaid, ?string $paymentReference = null): Sale
    {
        return DB::transaction(function () use ($cart, $paymentMethod, $amountPaid, $paymentReference) {
            // Harga diambil dari database, BUKAN dari browser.
            $units = ProductUnit::with('product.baseUnit', 'unit')
                ->whereIn('id', array_column($cart, 'product_unit_id'))
                ->get()->keyBy('id');

            $lines = [];
            foreach ($cart as $row) {
                $unit = $units[$row['product_unit_id']] ?? null;
                if (! $unit || ! $unit->is_active || ! $unit->product->is_active) {
                    throw ValidationException::withMessages(['cart' => 'Ada produk/satuan yang tidak aktif. Muat ulang halaman POS.']);
                }

                $rawQty = (float) $row['qty'];
                if ($rawQty <= 0 || abs($rawQty - round($rawQty)) > 0.00005) {
                    throw ValidationException::withMessages([
                        'cart' => "Kuantitas {$unit->unit->name} ({$unit->product->name}) tidak boleh berupa pecahan/desimal. Harus bilangan bulat (Integer).",
                    ]);
                }

                $qty = (int) round($rawQty);
                $lines[] = [
                    'unit' => $unit,
                    'qty' => $qty,
                    'batch_id' => ! empty($row['product_batch_id']) ? (int) $row['product_batch_id'] : null,
                ];
            }

            // Pessimistic locking: lock produk & seluruh batch aktif (FIFO)
            $products = $this->inventory->lockProducts(array_map(fn ($l) => $l['unit']->product_id, $lines));
            $products->load(['baseUnit', 'units.unit']);

            $batchesByProduct = ProductBatch::whereIn('product_id', $products->keys())
                ->where('status', 'active')
                ->whereRaw('remaining_qty - quarantined_qty > 0')
                ->orderBy('received_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get()
                ->groupBy('product_id');

            // Siapkan sisa available_qty sementara untuk alokasi keranjang tanpa mendirty model sebelum disimpan
            $plannedAvail = [];
            foreach ($batchesByProduct as $productBatches) {
                foreach ($productBatches as $batch) {
                    $plannedAvail[$batch->id] = $batch->available_qty;
                }
            }

            // Validasi total available_qty per produk (stok karantina tidak boleh terjual)
            $needed = [];
            foreach ($lines as $l) {
                $pid = $l['unit']->product_id;
                $needed[$pid] = ($needed[$pid] ?? 0) + $l['qty'] * max(1, (int) round((float) $l['unit']->conversion_factor));
            }
            foreach ($needed as $pid => $qtyBase) {
                $p = $products[$pid];
                $pBatches = $batchesByProduct->get($pid, collect());
                $available = (int) $pBatches->sum(fn (ProductBatch $b) => $b->available_qty);
                if ($qtyBase > $available) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok tersedia {$p->name} tidak mencukupi. Tersedia {$available} {$p->baseUnit?->name} (tidak termasuk stok karantina).",
                    ]);
                }
            }

            // Alokasikan batch per baris keranjang
            $resolvedLines = [];
            foreach ($lines as $l) {
                $unit = $l['unit'];
                $product = $products[$unit->product_id];
                $factor = max(1, (int) round((float) $unit->conversion_factor));
                $baseQty = $l['qty'] * $factor;
                $unitCode = strtoupper($unit->unit->code ?? '');
                $productBatches = $batchesByProduct->get($product->id, collect());

                if ($product->hasRollUnit()) {
                    if ($l['batch_id']) {
                        /** @var ProductBatch|null $batch */
                        $batch = $productBatches->firstWhere('id', $l['batch_id']);
                        if (! $batch) {
                            throw ValidationException::withMessages([
                                'cart' => "Rol/Batch yang dipilih untuk {$product->name} tidak ditemukan, sedang dikarantina, atau sudah habis.",
                            ]);
                        }
                        if ($plannedAvail[$batch->id] < $baseQty) {
                            throw ValidationException::withMessages([
                                'cart' => "Stok tersedia pada rol {$batch->batch_sku} ({$product->name}) tidak mencukupi. Tersedia: {$plannedAvail[$batch->id]} {$product->baseUnit?->name}, diminta: {$baseQty} {$product->baseUnit?->name}. Tidak boleh menggabungkan potongan lintas rol.",
                            ]);
                        }
                        $plannedAvail[$batch->id] -= $baseQty;
                        $resolvedLines[] = [
                            'unit' => $unit,
                            'qty' => $l['qty'],
                            'base_qty' => $baseQty,
                            'cuts' => [['batch' => $batch, 'qty_base' => $baseQty]],
                        ];
                    } elseif ($unitCode === 'ROLL' && $l['qty'] > 1) {
                        for ($i = 0; $i < $l['qty']; $i++) {
                            $batch = $productBatches->first(fn (ProductBatch $b) => $plannedAvail[$b->id] >= $factor);
                            if (! $batch) {
                                throw ValidationException::withMessages([
                                    'cart' => "Tidak ada rol fisik {$product->name} yang memiliki stok tersedia utuh {$factor} {$product->baseUnit?->name} untuk memenuhi {$l['qty']} Roll.",
                                ]);
                            }
                            $plannedAvail[$batch->id] -= $factor;
                            $resolvedLines[] = [
                                'unit' => $unit,
                                'qty' => 1,
                                'base_qty' => $factor,
                                'cuts' => [['batch' => $batch, 'qty_base' => $factor]],
                            ];
                        }
                    } else {
                        $batch = $productBatches->first(fn (ProductBatch $b) => $plannedAvail[$b->id] >= $baseQty);
                        if (! $batch) {
                            $maxRoll = (int) ($productBatches->max(fn (ProductBatch $b) => $plannedAvail[$b->id]) ?? 0);
                            throw ValidationException::withMessages([
                                'cart' => "Tidak ada satu rol tunggal {$product->name} yang mencukupi {$baseQty} {$product->baseUnit?->name} (sisa rol tersedia terbesar: {$maxRoll} {$product->baseUnit?->name}). Pilih rol spesifik di POS.",
                            ]);
                        }
                        $plannedAvail[$batch->id] -= $baseQty;
                        $resolvedLines[] = [
                            'unit' => $unit,
                            'qty' => $l['qty'],
                            'base_qty' => $baseQty,
                            'cuts' => [['batch' => $batch, 'qty_base' => $baseQty]],
                        ];
                    }
                } else {
                    // Non-Kabel: Auto-FIFO dari batch aktif tertua (melewati quarantined_qty)
                    $remainingNeed = $baseQty;
                    $cuts = [];
                    foreach ($productBatches as $batch) {
                        if ($remainingNeed <= 0) {
                            break;
                        }
                        $avail = $plannedAvail[$batch->id];
                        if ($avail <= 0) {
                            continue;
                        }
                        $cut = min($remainingNeed, $avail);
                        $plannedAvail[$batch->id] -= $cut;
                        $cuts[] = ['batch' => $batch, 'qty_base' => $cut];
                        $remainingNeed -= $cut;
                    }

                    if ($remainingNeed > 0) {
                        throw ValidationException::withMessages([
                            'cart' => "Stok tersedia {$product->name} tidak mencukupi (tidak termasuk stok karantina).",
                        ]);
                    }

                    $resolvedLines[] = [
                        'unit' => $unit,
                        'qty' => $l['qty'],
                        'base_qty' => $baseQty,
                        'cuts' => $cuts,
                    ];
                }
            }

            $total = round(array_sum(array_map(fn ($l) => round($l['qty'] * (float) $l['unit']->selling_price, 2), $resolvedLines)), 2);
            if ($total <= 0) {
                throw ValidationException::withMessages(['cart' => 'Total transaksi harus lebih dari 0. Periksa harga jual produk.']);
            }

            if ($paymentMethod === 'cash') {
                if ($amountPaid + 0.005 < $total) {
                    throw ValidationException::withMessages(['amount_paid' => 'Uang diterima kurang dari total belanja.']);
                }
            } else {
                $amountPaid = $total;
            }

            $now = now();
            $cleanReference = ($paymentReference !== null && trim($paymentReference) !== '') ? trim($paymentReference) : null;
            $sale = Sale::create([
                'invoice_number' => DocumentNumber::next('INV', $now),
                'sale_date' => $now,
                'cashier_id' => auth()->id(),
                'payment_method' => $paymentMethod,
                'payment_reference' => $cleanReference,
                'amount_paid' => round($amountPaid, 2),
                'status' => 'completed',
            ]);

            $cogs = 0.0;
            foreach ($resolvedLines as $l) {
                $unit = $l['unit'];
                $product = $products[$unit->product_id];
                $hppAtSale = round((float) $product->current_hpp, 4);
                $valueBefore = $product->stockValue();

                foreach ($l['cuts'] as $cutRow) {
                    /** @var ProductBatch $batch */
                    $batch = $cutRow['batch'];
                    $cutQty = (int) $cutRow['qty_base'];

                    $batch->remaining_qty -= $cutQty;
                    if ($batch->remaining_qty <= 0) {
                        $batch->status = 'exhausted';
                    }
                    $batch->save();

                    $this->inventory->stockOutAtAverage($product, $cutQty, 'sale', $sale, $now, $batch->id);
                }

                $valueAfter = $product->stockValue();
                $lineCogs = round($valueBefore - $valueAfter, 2);
                $singleBatchId = count($l['cuts']) === 1 ? $l['cuts'][0]['batch']->id : null;

                $sale->items()->create([
                    'product_unit_id' => $unit->id,
                    'product_batch_id' => $singleBatchId,
                    'conversion_factor' => $unit->conversion_factor,
                    'qty' => $l['qty'],
                    'unit_price' => $unit->selling_price,
                    'hpp_at_sale' => $hppAtSale,
                ]);
                $cogs = round($cogs + $lineCogs, 2);
            }

            $cashAccount = Accounts::forPaymentMethod($paymentMethod);
            $journalLines = [
                ['account' => $cashAccount, 'debit' => $total, 'memo' => 'Penerimaan penjualan'],
                ['account' => Accounts::PENJUALAN, 'credit' => $total, 'memo' => 'Pendapatan penjualan'],
            ];
            if ($cogs > 0) {
                $journalLines[] = ['account' => Accounts::HPP, 'debit' => $cogs, 'memo' => 'Harga pokok penjualan'];
                $journalLines[] = ['account' => Accounts::PERSEDIAAN, 'credit' => $cogs, 'memo' => 'Pengurangan persediaan'];
            }

            $this->journal->post($now, "Penjualan {$sale->invoice_number} ({$sale->paymentLabel()})", $journalLines, $sale);

            return $sale;
        });
    }

    /**
     * Batalkan penjualan: membaca seluruh stock_movements penjualan (type='sale') untuk
     * mengembalikan remaining_qty persis ke masing-masing batch asal, lalu membalik jurnal.
     */
    public function void(Sale $sale, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $reason) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->isVoid()) {
                throw new \DomainException('Transaksi ini sudah dibatalkan.');
            }

            $saleMovements = StockMovement::where('source_type', $sale->getMorphClass())
                ->where('source_id', $sale->id)
                ->where('type', 'sale')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $now = now();

            if ($saleMovements->isNotEmpty()) {
                $products = $this->inventory->lockProducts($saleMovements->pluck('product_id')->all());
                $stockValBefore = round($products->sum(fn ($p) => $p->stockValue()), 2);

                foreach ($saleMovements as $m) {
                    $qty = (int) round((float) $m->qty_out);
                    if ($qty <= 0) {
                        continue;
                    }

                    if ($m->product_batch_id) {
                        $batch = ProductBatch::whereKey($m->product_batch_id)->lockForUpdate()->first();
                        if ($batch) {
                            $batch->remaining_qty += $qty;
                            if ($batch->status === 'exhausted' && $batch->remaining_qty > 0) {
                                $batch->status = 'active';
                            }
                            $batch->save();
                        }
                    }

                    $this->inventory->stockIn(
                        $products[$m->product_id],
                        $qty,
                        (float) $m->unit_cost,
                        'sale_void',
                        $sale,
                        $now,
                        $m->product_batch_id,
                        "Void {$sale->invoice_number}: {$reason}",
                    );
                }
                $stockValAfter = round($products->sum(fn ($p) => $p->stockValue()), 2);
            } else {
                // Fallback untuk data lama yang mungkin tidak memiliki stock_movements ber-batch
                $sale->load('items.productUnit');
                $products = $this->inventory->lockProducts($sale->items->map(fn ($i) => $i->productUnit->product_id)->all());
                $stockValBefore = round($products->sum(fn ($p) => $p->stockValue()), 2);

                foreach ($sale->items as $item) {
                    $baseQty = (int) round($item->baseQty());
                    if ($item->product_batch_id) {
                        $batch = ProductBatch::whereKey($item->product_batch_id)->lockForUpdate()->first();
                        if ($batch) {
                            $batch->remaining_qty += $baseQty;
                            if ($batch->status === 'exhausted' && $batch->remaining_qty > 0) {
                                $batch->status = 'active';
                            }
                            $batch->save();
                        }
                    }

                    $this->inventory->stockIn(
                        $products[$item->productUnit->product_id],
                        $item->baseQty(),
                        (float) $item->hpp_at_sale,
                        'sale_void',
                        $sale,
                        $now,
                        $item->product_batch_id,
                        "Void {$sale->invoice_number}: {$reason}",
                    );
                }
                $stockValAfter = round($products->sum(fn ($p) => $p->stockValue()), 2);
            }

            $original = $sale->journals()->with('lines.account')->whereNull('reversal_of_id')->firstOrFail();
            $this->journal->reverse($original, $now, "Batal penjualan {$sale->invoice_number}: {$reason}", $sale);

            $reversedInvDebit = round(
                $original->lines
                    ->filter(fn ($l) => $l->account?->code === Accounts::PERSEDIAAN)
                    ->sum(fn ($l) => (float) $l->credit - (float) $l->debit),
                2
            );
            $actualInvIncrease = round($stockValAfter - $stockValBefore, 2);
            $voidDiff = round($actualInvIncrease - $reversedInvDebit, 2);
            if (abs($voidDiff) >= 0.01) {
                $adjLines = $voidDiff > 0
                    ? [
                        ['account' => Accounts::PERSEDIAAN, 'debit' => $voidDiff, 'memo' => 'Pembulatan HPP rata-rata void'],
                        ['account' => Accounts::SELISIH_PERSEDIAAN, 'credit' => $voidDiff, 'memo' => 'Pembulatan HPP rata-rata void'],
                    ]
                    : [
                        ['account' => Accounts::SELISIH_PERSEDIAAN, 'debit' => abs($voidDiff), 'memo' => 'Pembulatan HPP rata-rata void'],
                        ['account' => Accounts::PERSEDIAAN, 'credit' => abs($voidDiff), 'memo' => 'Pembulatan HPP rata-rata void'],
                    ];
                $this->journal->post($now, "Penyesuaian pembulatan void {$sale->invoice_number}", $adjLines, $sale);
            }

            AuditLog::withoutAuditing(function () use ($sale, $now, $reason) {
                $sale->update([
                    'status' => 'void',
                    'voided_at' => $now,
                    'voided_by' => auth()->id(),
                    'void_reason' => $reason,
                    'updated_by' => auth()->id(),
                ]);
            });

            AuditLog::record(
                'voided',
                $sale,
                "Void penjualan {$sale->invoice_number}: {$reason}",
                ['status' => 'completed'],
                ['status' => 'void', 'void_reason' => $reason],
            );

            return $sale;
        });
    }
}
