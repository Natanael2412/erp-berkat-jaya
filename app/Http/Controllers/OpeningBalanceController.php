<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\OpeningBalanceItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\OpeningBalanceService;
use App\Support\Accounts;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpeningBalanceController extends Controller
{
    public function __construct(private OpeningBalanceService $service) {}

    public function index()
    {
        $isLocked = $this->service->isLocked();
        $lockReason = $this->service->lockReason();

        $assetAccounts = Account::where('type', 'asset')
            ->where('is_active', true)
            ->whereNotIn('code', [Accounts::PERSEDIAAN, Accounts::PIUTANG_USAHA])
            ->orderBy('code')
            ->get();

        $cashAccounts = Account::where('is_cash', true)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $products = Product::with('baseUnit')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        $items = OpeningBalanceItem::with(['account', 'product.baseUnit', 'productBatch', 'supplier', 'journal', 'creator', 'updater', 'locker', 'settlementJournals'])
            ->where('status', $isLocked ? 'locked' : 'draft')
            ->orderBy('id')
            ->get();

        $cutoffDate = $items->first()?->cutoff_date?->toDateString() ?? today()->toDateString();
        $openingJournal = $items->first()?->journal;

        return view('opening_balances.index', [
            'isLocked' => $isLocked,
            'lockReason' => $lockReason,
            'cutoffDate' => $cutoffDate,
            'openingJournal' => $openingJournal,
            'items' => $items,
            'assetAccounts' => $assetAccounts,
            'cashAccounts' => $cashAccounts,
            'products' => $products,
            'suppliers' => $suppliers,
        ]);
    }

    public function saveDraft(Request $request)
    {
        $data = $this->validatedPayload($request);
        $this->service->saveDraft($data['cutoff_date'], $data);

        return redirect()->route('opening-balances.index')
            ->with('success', 'Draft saldo awal berhasil disimpan. Belum ada batch atau jurnal yang dibuat.');
    }

    public function lock(Request $request)
    {
        $data = $this->validatedPayload($request);
        $journal = $this->service->lockOpeningBalance($data['cutoff_date'], $data);

        return redirect()->route('opening-balances.index')
            ->with('success', "Saldo awal berhasil difinalisasi & dikunci. Jurnal pembuka {$journal->journal_number} telah dibuat.");
    }

    public function settle(Request $request, OpeningBalanceItem $openingBalanceItem)
    {
        $data = $request->validate([
            'settlement_date' => ['required', 'date', 'before_or_equal:today'],
            'account_id' => ['required', Rule::exists('accounts', 'id')->where('is_cash', true)->where('is_active', true)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $journal = $this->service->settleItem(
            $openingBalanceItem,
            $data['settlement_date'],
            (int) $data['account_id'],
            (float) $data['amount'],
            $data['notes'] ?? null,
        );

        $kind = $openingBalanceItem->item_type === 'payable' ? 'Pelunasan utang awal' : 'Penerimaan piutang awal';

        return redirect()->route('opening-balances.index')
            ->with('success', "{$kind} sebesar " . rp($data['amount']) . " dicatat ({$journal->journal_number}).");
    }

    private function validatedPayload(Request $request): array
    {
        return $request->validate([
            'cutoff_date' => ['required', 'date', 'before_or_equal:today'],
            'assets' => ['nullable', 'array'],
            'assets.*.account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'assets.*.amount' => ['nullable', 'numeric', 'min:0'],
            'assets.*.notes' => ['nullable', 'string', 'max:255'],
            'inventories' => ['nullable', 'array'],
            'inventories.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'inventories.*.qty' => ['nullable', 'integer', 'min:0'],
            'inventories.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'inventories.*.notes' => ['nullable', 'string', 'max:255'],
            'payables' => ['nullable', 'array'],
            'payables.*.supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'payables.*.reference_number' => ['nullable', 'string', 'max:60'],
            'payables.*.due_date' => ['nullable', 'date'],
            'payables.*.amount' => ['nullable', 'numeric', 'min:0'],
            'payables.*.notes' => ['nullable', 'string', 'max:255'],
            'receivables' => ['nullable', 'array'],
            'receivables.*.counterparty_name' => ['nullable', 'string', 'max:150'],
            'receivables.*.reference_number' => ['nullable', 'string', 'max:60'],
            'receivables.*.due_date' => ['nullable', 'date'],
            'receivables.*.amount' => ['nullable', 'numeric', 'min:0'],
            'receivables.*.notes' => ['nullable', 'string', 'max:255'],
        ]);
    }
}

