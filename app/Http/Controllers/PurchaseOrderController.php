<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseService $service) {}

    public function index(Request $request)
    {
        $orders = PurchaseOrder::with(['supplier', ...PurchaseOrder::SUMMARY_RELATIONS])
            ->withCount(['returns as pending_replacements_count' => fn ($q) => $q->where('status', 'pending_replacement')])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('po_number', 'like', "%{$s}%")
                ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$s}%"))))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('purchase_orders.index', compact('orders'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)
            ->with(['activeUnits.unit', 'baseUnit'])
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => $this->service->productPricingInfo($p))
            ->values();

        return view('purchase_orders.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'products' => $products,
        ]);
    }

    /** Endpoint JSON info harga beli terakhir & HPP read-only untuk form PO. */
    public function productPricing(Product $product)
    {
        return response()->json($this->service->productPricingInfo($product));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'order_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_unit_id' => ['required', 'distinct', 'exists:product_units,id'],
            'items.*.qty_ordered' => ['required', 'integer', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.*.product_unit_id.distinct' => 'Produk dengan satuan yang sama tidak boleh dimasukkan dua kali.',
            'items.*.qty_ordered.integer' => 'Kuantitas barang harus berupa bilangan bulat (Integer).',
        ]);

        $po = $this->service->createOrder($data);

        return redirect()->route('purchase-orders.show', $po)->with('success', "PO {$po->po_number} dibuat.");
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load([
            'supplier', 'creator', 'updater',
            'items.productUnit.product.batches', 'items.productUnit.product.baseUnit', 'items.productUnit.unit',
            ...PurchaseOrder::SUMMARY_RELATIONS,
            'receipts.items.purchaseOrderItem.productUnit.product.baseUnit', 'receipts.receiver', 'receipts.journal',
            'returns.items.purchaseOrderItem.productUnit.product.baseUnit',
            'returns.items.productUnit.unit',
            'returns.items.productBatch',
            'returns.goodsReceipt',
            'returns.refundAccount',
            'returns.creator',
            'returns.updater',
            'returns.resolver',
            'returns.journal',
            'payments.account', 'payments.creator', 'payments.updater', 'payments.journal',
        ]);

        return view('purchase_orders.show', [
            'po' => $purchaseOrder,
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function receiveForm(PurchaseOrder $purchaseOrder)
    {
        if (! $purchaseOrder->canReceive()) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)->with('error', 'PO ini tidak dalam status menunggu barang.');
        }
        $purchaseOrder->load(['supplier', 'items.productUnit.product', 'items.productUnit.unit', 'items.receiptItems']);

        return view('purchase_orders.receive', ['po' => $purchaseOrder]);
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $request->validate([
            'receipt_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . $purchaseOrder->order_date->toDateString()],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array'],
            'items.*.qty_received' => ['nullable', 'integer', 'min:0'],
            'items.*.qty_rejected' => ['nullable', 'integer', 'min:0'],
        ], [
            'items.*.qty_received.integer' => 'Kuantitas barang diterima harus berupa bilangan bulat (Integer).',
            'items.*.qty_rejected.integer' => 'Kuantitas barang ditolak harus berupa bilangan bulat (Integer).',
        ]);

        $gr = $this->service->receive($purchaseOrder, $data['receipt_date'], $data['items'], $data['notes'] ?? null);

        return redirect()->route('purchase-orders.show', $purchaseOrder)
            ->with('success', "Penerimaan {$gr->gr_number} disimpan. Stok, HPP, dan jurnal telah diperbarui.");
    }

    public function returnForm(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load([
            'supplier',
            'receipts',
            'items.productUnit.product.baseUnit',
            'items.productUnit.product.activeUnits.unit',
            'items.productUnit.unit',
            ...PurchaseOrder::SUMMARY_RELATIONS,
        ]);

        if ($purchaseOrder->items->every(fn ($i) => $i->qtyReturnableBase() <= 0)) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)->with('error', 'Belum ada barang diterima yang bisa diretur.');
        }

        $poItemIds = $purchaseOrder->items->pluck('id')->all();
        $batchesByItem = ProductBatch::with('goodsReceipt')
            ->whereIn('purchase_order_item_id', $poItemIds)
            ->where('status', 'active')
            ->where('remaining_qty', '>', 0)
            ->orderBy('received_date')
            ->orderBy('id')
            ->get()
            ->groupBy('purchase_order_item_id');

        return view('purchase_orders.return', [
            'po' => $purchaseOrder,
            'batchesByItem' => $batchesByItem,
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function returnGoods(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $request->validate([
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'goods_receipt_id' => ['nullable', 'integer', 'exists:goods_receipts,id'],
            'reason' => ['required', 'string', 'max:255'],
            'settlement_type' => ['nullable', Rule::in(array_keys(PurchaseReturn::SETTLEMENT_TYPES))],
            'refund_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('is_cash', true)->where('is_active', true)],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0'],
            'unit_ids' => ['nullable', 'array'],
            'unit_ids.*' => ['nullable', 'integer', 'exists:product_units,id'],
            'batch_ids' => ['nullable', 'array'],
            'batch_ids.*' => ['array'],
            'batch_ids.*.*' => ['integer', 'exists:product_batches,id'],
        ], [
            'items.*.integer' => 'Kuantitas retur harus berupa bilangan bulat (Integer).',
        ]);

        $settlementType = $data['settlement_type'] ?? 'debt_cut';

        $return = $this->service->returnGoods(
            $purchaseOrder,
            $data['return_date'],
            $data['items'],
            $data['reason'],
            $data['batch_ids'] ?? [],
            $settlementType,
            ! empty($data['refund_account_id']) ? (int) $data['refund_account_id'] : null,
            ! empty($data['goods_receipt_id']) ? (int) $data['goods_receipt_id'] : null,
            $data['unit_ids'] ?? [],
        );

        $msg = match ($settlementType) {
            'replacement' => "Retur {$return->return_number} (Tukar Barang 1:1) disimpan dengan status Menunggu Pengganti. Stok dipindahkan ke karantina (0 jurnal).",
            'refund' => "Retur {$return->return_number} (Refund Kas/Bank) disimpan. Stok dikurangi dan jurnal pengembalian dana dibuat.",
            default => "Retur {$return->return_number} (Potong Utang) disimpan. Stok dan utang supplier telah dikurangi.",
        };

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', $msg);
    }

    public function confirmReplacement(Request $request, PurchaseReturn $purchaseReturn)
    {
        $data = $request->validate([
            'resolved_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $this->service->confirmReplacement($purchaseReturn, $data['resolved_date'] ?? null);

        return redirect()->route('purchase-orders.show', $purchaseReturn->purchase_order_id)
            ->with('success', "Barang pengganti untuk retur {$purchaseReturn->return_number} dikonfirmasi diterima. Stok karantina dilepaskan kembali.");
    }

    public function convertReturnSettlement(Request $request, PurchaseReturn $purchaseReturn)
    {
        $data = $request->validate([
            'settlement_type' => ['required', Rule::in(['debt_cut', 'refund'])],
            'refund_account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('is_cash', true)->where('is_active', true)],
            'resolved_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $this->service->convertReplacementToFinancial(
            $purchaseReturn,
            $data['settlement_type'],
            ! empty($data['refund_account_id']) ? (int) $data['refund_account_id'] : null,
            $data['resolved_date'] ?? null,
        );

        $label = PurchaseReturn::SETTLEMENT_TYPES[$data['settlement_type']];

        return redirect()->route('purchase-orders.show', $purchaseReturn->purchase_order_id)
            ->with('success', "Retur {$purchaseReturn->return_number} berhasil diubah ke {$label}. Stok & jurnal finansial telah diperbarui.");
    }

    public function markAsPaid(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'account_id' => ['required', Rule::exists('accounts', 'id')->where('is_cash', true)->where('is_active', true)],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('payment-proofs/suppliers', 'public')
            : null;

        try {
            $payment = $this->service->pay(
                $purchaseOrder,
                $data['payment_date'],
                (float) $data['amount'],
                (int) $data['account_id'],
                $data['notes'] ?? null,
                $proofPath,
            );
            if ($proofPath) {
                AuditLog::record(
                    'upload_proof',
                    $payment,
                    "Upload bukti pembayaran supplier {$payment->payment_number} ({$purchaseOrder->po_number})",
                    null,
                    ['proof_path' => $proofPath],
                );
            }
        } catch (\Throwable $e) {
            if ($proofPath) {
                Storage::disk('public')->delete($proofPath);
            }

            throw $e;
        }

        return back()->with('success', "Pembayaran {$payment->payment_number} sebesar " . rp($payment->amount) . ' dicatat.');
    }

    public function markAsComplete(PurchaseOrder $purchaseOrder)
    {
        $this->service->markAsComplete($purchaseOrder);

        return back()->with('success', 'PO ditutup. Sisa barang yang belum datang tidak akan diterima lagi.');
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        $this->service->cancel($purchaseOrder);

        return back()->with('success', 'PO dibatalkan.');
    }
}
