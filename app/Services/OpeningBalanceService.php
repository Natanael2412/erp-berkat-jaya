<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\GoodsReceipt;
use App\Models\Journal;
use App\Models\OpeningBalanceItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\Supplier;
use App\Support\Accounts;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modul Saldo Awal (Opening Balance) & Pelunasan Utang/Piutang Awal.
 *
 * Aturan kunci:
 * - Saldo awal terkunci jika sudah ada item berstatus 'locked' ATAU sudah ada transaksi operasional
 *   (PO, GR, penjualan, atau jurnal non-OB).
 * - Draft disimpan tanpa membuat batch maupun jurnal.
 * - Finalisasi & Kunci membuat product_batches awal + 1 jurnal pembuka (prefix 'OB') yang otomatis
 *   menyeimbangkan selisih ke akun Modal Pemilik (3-1100).
 */
class OpeningBalanceService
{
    public function __construct(
        private InventoryService $inventory,
        private JournalService $journal,
    ) {}

    public function isLocked(): bool
    {
        if (OpeningBalanceItem::where('status', 'locked')->exists()) {
            return true;
        }

        if (PurchaseOrder::exists() || GoodsReceipt::exists() || Sale::exists()) {
            return true;
        }

        return Journal::where(function ($q) {
            $q->whereNull('source_type')
                ->orWhere('source_type', '!=', 'opening_balance');
        })->exists();
    }

    public function lockReason(): ?string
    {
        $locked = OpeningBalanceItem::with('journal')->where('status', 'locked')->first();
        if ($locked) {
            $jNum = $locked->journal?->journal_number ? " ({$locked->journal->journal_number})" : '';

            return "Saldo awal telah difinalisasi dan dikunci pada tanggal cut-off {$locked->cutoff_date->format('d/m/Y')}{$jNum}.";
        }

        if ($this->isLocked()) {
            return 'Saldo awal otomatis terkunci karena transaksi operasional atau jurnal non-saldo awal sudah tercatat di sistem.';
        }

        return null;
    }

    /**
     * Simpan / ganti seluruh baris draft saldo awal tanpa membuat batch atau jurnal.
     *
     * @param  array{
     *     assets?: array<int, array{account_id: int|string, amount: float|int|string, notes?: string|null}>,
     *     inventories?: array<int, array{product_id: int|string, qty: int|string, unit_cost: float|int|string, notes?: string|null}>,
     *     payables?: array<int, array{supplier_id: int|string, reference_number?: string|null, due_date?: string|null, amount: float|int|string, notes?: string|null}>,
     *     receivables?: array<int, array{counterparty_name: string, reference_number?: string|null, due_date?: string|null, amount: float|int|string, notes?: string|null}>
     * }  $payload
     * @return Collection<int, OpeningBalanceItem>
     */
    public function saveDraft(string $cutoffDate, array $payload): Collection
    {
        if ($this->isLocked()) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Saldo awal sudah terkunci dan tidak dapat diubah lagi.',
            ]);
        }

        return DB::transaction(function () use ($cutoffDate, $payload) {
            OpeningBalanceItem::where('status', 'draft')->delete();

            $created = collect();
            $userId = auth()->id();

            $assetRows = $payload['assets'] ?? [];
            $accountIds = array_values(array_filter(array_map('intval', array_column($assetRows, 'account_id'))));
            $accounts = $accountIds ? Account::whereIn('id', $accountIds)->get()->keyBy('id') : collect();

            foreach ($assetRows as $idx => $row) {
                $accountId = (int) ($row['account_id'] ?? 0);
                $amount = round((float) ($row['amount'] ?? 0), 2);
                if ($accountId === 0 && $amount <= 0) {
                    continue;
                }

                $account = $accounts->get($accountId);
                if (! $account || $account->type !== 'asset' || ! $account->is_active || in_array($account->code, [Accounts::PERSEDIAAN, Accounts::PIUTANG_USAHA], true)) {
                    throw ValidationException::withMessages([
                        "assets.{$idx}.account_id" => 'Pilih akun aset kas/bank atau aset lainnya yang aktif (selain Persediaan & Piutang Usaha).',
                    ]);
                }
                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        "assets.{$idx}.amount" => 'Nominal aset awal harus lebih dari 0.',
                    ]);
                }

                $created->push(OpeningBalanceItem::create([
                    'cutoff_date' => $cutoffDate,
                    'status' => 'draft',
                    'item_type' => $account->is_cash ? 'cash_bank' : 'other_asset',
                    'account_id' => $account->id,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'notes' => ! empty($row['notes']) ? trim((string) $row['notes']) : null,
                    'created_by' => $userId,
                ]));
            }

            $inventoryRows = $payload['inventories'] ?? [];
            $productIds = array_values(array_filter(array_map('intval', array_column($inventoryRows, 'product_id'))));
            $products = $productIds ? Product::whereIn('id', $productIds)->get()->keyBy('id') : collect();
            $invAccountId = Account::where('code', Accounts::PERSEDIAAN)->value('id');

            foreach ($inventoryRows as $idx => $row) {
                $productId = (int) ($row['product_id'] ?? 0);
                $qty = (int) round((float) ($row['qty'] ?? 0));
                $unitCost = round((float) ($row['unit_cost'] ?? 0), 4);
                if ($productId === 0 && $qty <= 0 && $unitCost <= 0) {
                    continue;
                }

                $product = $products->get($productId);
                if (! $product) {
                    throw ValidationException::withMessages([
                        "inventories.{$idx}.product_id" => 'Produk persediaan awal tidak valid.',
                    ]);
                }
                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        "inventories.{$idx}.qty" => "Qty persediaan awal {$product->name} harus lebih dari 0.",
                    ]);
                }
                if ($unitCost <= 0) {
                    throw ValidationException::withMessages([
                        "inventories.{$idx}.unit_cost" => "HPP satuan awal {$product->name} harus lebih dari 0.",
                    ]);
                }

                $amount = round($qty * $unitCost, 2);

                $created->push(OpeningBalanceItem::create([
                    'cutoff_date' => $cutoffDate,
                    'status' => 'draft',
                    'item_type' => 'inventory',
                    'account_id' => $invAccountId,
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'notes' => ! empty($row['notes']) ? trim((string) $row['notes']) : null,
                    'created_by' => $userId,
                ]));
            }

            $payableRows = $payload['payables'] ?? [];
            $supplierIds = array_values(array_filter(array_map('intval', array_column($payableRows, 'supplier_id'))));
            $suppliers = $supplierIds ? Supplier::whereIn('id', $supplierIds)->get()->keyBy('id') : collect();
            $payableAccountId = Account::where('code', Accounts::UTANG_USAHA)->value('id');

            foreach ($payableRows as $idx => $row) {
                $supplierId = (int) ($row['supplier_id'] ?? 0);
                $amount = round((float) ($row['amount'] ?? 0), 2);
                if ($supplierId === 0 && $amount <= 0) {
                    continue;
                }

                if (! $suppliers->has($supplierId)) {
                    throw ValidationException::withMessages([
                        "payables.{$idx}.supplier_id" => 'Supplier utang awal tidak valid.',
                    ]);
                }
                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        "payables.{$idx}.amount" => 'Nominal utang awal harus lebih dari 0.',
                    ]);
                }

                $created->push(OpeningBalanceItem::create([
                    'cutoff_date' => $cutoffDate,
                    'status' => 'draft',
                    'item_type' => 'payable',
                    'account_id' => $payableAccountId,
                    'supplier_id' => $supplierId,
                    'reference_number' => ! empty($row['reference_number']) ? trim((string) $row['reference_number']) : null,
                    'due_date' => ! empty($row['due_date']) ? $row['due_date'] : null,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'notes' => ! empty($row['notes']) ? trim((string) $row['notes']) : null,
                    'created_by' => $userId,
                ]));
            }

            $receivableRows = $payload['receivables'] ?? [];
            $receivableAccountId = Account::where('code', Accounts::PIUTANG_USAHA)->value('id');

            foreach ($receivableRows as $idx => $row) {
                $name = trim((string) ($row['counterparty_name'] ?? ''));
                $amount = round((float) ($row['amount'] ?? 0), 2);
                if ($name === '' && $amount <= 0) {
                    continue;
                }

                if ($name === '') {
                    throw ValidationException::withMessages([
                        "receivables.{$idx}.counterparty_name" => 'Nama pelanggan piutang awal wajib diisi.',
                    ]);
                }
                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        "receivables.{$idx}.amount" => 'Nominal piutang awal harus lebih dari 0.',
                    ]);
                }

                $created->push(OpeningBalanceItem::create([
                    'cutoff_date' => $cutoffDate,
                    'status' => 'draft',
                    'item_type' => 'receivable',
                    'account_id' => $receivableAccountId,
                    'counterparty_name' => $name,
                    'reference_number' => ! empty($row['reference_number']) ? trim((string) $row['reference_number']) : null,
                    'due_date' => ! empty($row['due_date']) ? $row['due_date'] : null,
                    'amount' => $amount,
                    'paid_amount' => 0,
                    'notes' => ! empty($row['notes']) ? trim((string) $row['notes']) : null,
                    'created_by' => $userId,
                ]));
            }

            return $created;
        });
    }

    /**
     * Finalisasi & Kunci Saldo Awal: membuat batch persediaan awal & 1 jurnal pembuka (prefix OB).
     */
    public function lockOpeningBalance(?string $cutoffDate = null, ?array $payload = null): Journal
    {
        if ($this->isLocked()) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Saldo awal sudah terkunci dan tidak dapat difinalisasi ulang.',
            ]);
        }

        return DB::transaction(function () use ($cutoffDate, $payload) {
            if ($payload !== null) {
                if (! $cutoffDate) {
                    throw ValidationException::withMessages(['cutoff_date' => 'Tanggal cut-off wajib diisi.']);
                }
                $this->saveDraft($cutoffDate, $payload);
            }

            $items = OpeningBalanceItem::with(['account', 'product.units.unit', 'supplier'])
                ->where('status', 'draft')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'opening_balance' => 'Isi minimal satu item saldo awal sebelum melakukan finalisasi & kunci.',
                ]);
            }

            $resolvedCutoff = $cutoffDate ?: $items->first()->cutoff_date->toDateString();

            $inventoryItems = $items->where('item_type', 'inventory');
            $lockedProducts = $inventoryItems->isNotEmpty()
                ? $this->inventory->lockProducts($inventoryItems->pluck('product_id')->all())->load('units.unit')
                : collect();

            foreach ($inventoryItems as $obItem) {
                $product = $lockedProducts[$obItem->product_id];
                $qty = (int) $obItem->qty;
                $unitCost = (float) $obItem->unit_cost;

                if ($qty <= 0 || $unitCost <= 0) {
                    throw ValidationException::withMessages([
                        'inventories' => "Item persediaan {$product->name} harus memiliki qty dan HPP > 0.",
                    ]);
                }

                $rollUnit = $product->units->first(fn ($pu) => $pu->is_active && strtoupper($pu->unit?->code ?? '') === 'ROLL');
                $firstBatch = null;

                if ($rollUnit && (int) round((float) $rollUnit->conversion_factor) > 1) {
                    $rollCapacity = (int) round((float) $rollUnit->conversion_factor);
                    $remaining = $qty;
                    while ($remaining > 0) {
                        $chunk = min($rollCapacity, $remaining);
                        $batch = $this->inventory->createBatch(
                            $product,
                            $chunk,
                            $unitCost,
                            'opening',
                            $obItem,
                            $resolvedCutoff,
                            'opening_balance',
                            null,
                            null,
                            $obItem->notes ?? 'Saldo awal sistem',
                        );
                        $firstBatch ??= $batch;
                        $remaining -= $chunk;
                    }
                } else {
                    $firstBatch = $this->inventory->createBatch(
                        $product,
                        $qty,
                        $unitCost,
                        'opening',
                        $obItem,
                        $resolvedCutoff,
                        'opening_balance',
                        null,
                        null,
                        $obItem->notes ?? 'Saldo awal sistem',
                    );
                }

                $obItem->product_batch_id = $firstBatch?->id;
                $obItem->save();
            }

            $journalLines = [];
            $totalCashAndOther = 0.0;
            foreach ($items->whereIn('item_type', ['cash_bank', 'other_asset']) as $assetItem) {
                $amt = round((float) $assetItem->amount, 2);
                if ($amt <= 0) {
                    continue;
                }
                $journalLines[] = [
                    'account' => $assetItem->account->code,
                    'debit' => $amt,
                    'memo' => $assetItem->notes ?: "Saldo awal {$assetItem->account->name}",
                ];
                $totalCashAndOther = round($totalCashAndOther + $amt, 2);
            }

            $totalInventory = round((float) $inventoryItems->sum('amount'), 2);
            if ($totalInventory > 0) {
                $journalLines[] = [
                    'account' => Accounts::PERSEDIAAN,
                    'debit' => $totalInventory,
                    'memo' => 'Saldo awal persediaan barang dagang',
                ];
            }

            $totalReceivable = round((float) $items->where('item_type', 'receivable')->sum('amount'), 2);
            if ($totalReceivable > 0) {
                $journalLines[] = [
                    'account' => Accounts::PIUTANG_USAHA,
                    'debit' => $totalReceivable,
                    'memo' => 'Saldo awal piutang usaha',
                ];
            }

            $totalPayable = round((float) $items->where('item_type', 'payable')->sum('amount'), 2);
            if ($totalPayable > 0) {
                $journalLines[] = [
                    'account' => Accounts::UTANG_USAHA,
                    'credit' => $totalPayable,
                    'memo' => 'Saldo awal utang usaha',
                ];
            }

            $totalAssets = round($totalCashAndOther + $totalInventory + $totalReceivable, 2);
            $balancingEquity = round($totalAssets - $totalPayable, 2);

            if ($balancingEquity > 0) {
                $journalLines[] = [
                    'account' => Accounts::MODAL,
                    'credit' => $balancingEquity,
                    'memo' => 'Modal awal penyeimbang',
                ];
            } elseif ($balancingEquity < 0) {
                $journalLines[] = [
                    'account' => Accounts::MODAL,
                    'debit' => abs($balancingEquity),
                    'memo' => 'Defisit modal awal penyeimbang',
                ];
            }

            $journal = $this->journal->post(
                $resolvedCutoff,
                "Saldo Awal Sistem per {$resolvedCutoff}",
                $journalLines,
                null,
                null,
                'opening_balance',
                null,
                'OB',
            );

            $now = now();
            $lockerId = auth()->id();
            OpeningBalanceItem::whereIn('id', $items->pluck('id'))->update([
                'cutoff_date' => $resolvedCutoff,
                'status' => 'locked',
                'journal_id' => $journal->id,
                'locked_at' => $now,
                'locked_by' => $lockerId,
                'updated_by' => $lockerId,
                'updated_at' => $now,
            ]);

            AuditLog::record(
                'locked',
                $journal,
                "Kunci Saldo Awal ({$journal->journal_number}) cut-off {$resolvedCutoff}",
                ['status' => 'draft'],
                [
                    'status' => 'locked',
                    'cutoff_date' => $resolvedCutoff,
                    'journal_number' => $journal->journal_number,
                    'items_count' => $items->count(),
                ],
                $lockerId,
            );

            return $journal;
        });
    }

    /**
     * Cicil atau lunasi Utang Awal / Terima pembayaran Piutang Awal.
     */
    public function settleItem(
        OpeningBalanceItem $item,
        string $date,
        int $cashAccountId,
        float $amount,
        ?string $notes = null,
    ): Journal {
        return DB::transaction(function () use ($item, $date, $cashAccountId, $amount, $notes) {
            $item = OpeningBalanceItem::with('supplier')->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== 'locked' || ! in_array($item->item_type, ['payable', 'receivable'], true)) {
                throw ValidationException::withMessages([
                    'item' => 'Hanya utang awal atau piutang awal yang sudah terkunci yang dapat dilunasi.',
                ]);
            }

            $amount = round($amount, 2);
            $remaining = $item->remainingAmount();

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal pembayaran harus lebih dari 0.']);
            }
            if ($amount - $remaining > 0.005) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi sisa tagihan (' . rp($remaining) . ').',
                ]);
            }

            $cashAccount = Account::whereKey($cashAccountId)
                ->where('is_cash', true)
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->item_type === 'payable') {
                $balance = $cashAccount->balance();
                if ($amount - $balance > 0.005) {
                    throw ValidationException::withMessages([
                        'account_id' => "Saldo {$cashAccount->name} tidak mencukupi (" . rp($balance) . ').',
                    ]);
                }
            }

            $oldPaid = round((float) $item->paid_amount, 2);
            AuditLog::withoutAuditing(function () use ($item, $amount) {
                $item->paid_amount = round((float) $item->paid_amount + $amount, 2);
                $item->updated_by = auth()->id();
                $item->save();
            });

            $cleanNotes = $notes ? trim($notes) : null;
            $refPart = $item->reference_number ? " ({$item->reference_number})" : '';
            $notePart = $cleanNotes ? ": {$cleanNotes}" : '';

            if ($item->item_type === 'payable') {
                $party = $item->supplier?->name ?? 'Supplier';

                $posted = $this->journal->post($date, "Pelunasan utang awal {$party}{$refPart}{$notePart}", [
                    ['account' => Accounts::UTANG_USAHA, 'debit' => $amount],
                    ['account' => $cashAccount->code, 'credit' => $amount],
                ], $item);

                AuditLog::record(
                    'settled',
                    $item,
                    "Pelunasan utang awal {$party}{$refPart} sebesar " . rp($amount),
                    ['paid_amount' => $oldPaid],
                    ['paid_amount' => (float) $item->paid_amount, 'journal_number' => $posted->journal_number],
                );

                return $posted;
            }

            $party = $item->counterparty_name ?: 'Pelanggan';

            $posted = $this->journal->post($date, "Penerimaan piutang awal {$party}{$refPart}{$notePart}", [
                ['account' => $cashAccount->code, 'debit' => $amount],
                ['account' => Accounts::PIUTANG_USAHA, 'credit' => $amount],
            ], $item);

            AuditLog::record(
                'settled',
                $item,
                "Penerimaan piutang awal {$party}{$refPart} sebesar " . rp($amount),
                ['paid_amount' => $oldPaid],
                ['paid_amount' => (float) $item->paid_amount, 'journal_number' => $posted->journal_number],
            );

            return $posted;
        });
    }
}

