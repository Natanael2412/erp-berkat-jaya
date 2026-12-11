<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Services\SalesService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function __construct(private SalesService $service) {}

    public function index()
    {
        $products = Product::where('is_active', true)
            ->with(['activeUnits.unit', 'baseUnit', 'activeBatches', 'availableBatches'])
            ->orderBy('name')
            ->get()
            ->map(function (Product $p) {
                $baseUnitId = $p->base_unit_id;
                $baseProductUnit = $p->activeUnits->firstWhere('unit_id', $baseUnitId) ?? $p->activeUnits->first();
                $hasRolls = $p->activeUnits->contains(fn ($u) => strtoupper($u->unit->code ?? '') === 'ROLL')
                    && $p->availableBatches->isNotEmpty();
                $availableStock = $p->availableStock();

                return [
                    'id' => $p->id,
                    'sku' => $p->sku,
                    'name' => $p->name,
                    'stock' => $availableStock,
                    'quarantined_stock' => $p->quarantinedStock(),
                    'formatted_stock' => num($availableStock, 0),
                    'base_unit' => $p->baseUnit?->name ?? 'Pcs',
                    'base_unit_code' => $p->baseUnit?->code ?? 'PCS',
                    'base_allows_decimal' => false,
                    'has_rolls' => $hasRolls,
                    // Hanya kirim daftar rol fisik untuk produk kabel agar Non-Kabel otomatis memakai Auto-FIFO
                    'batches' => $hasRolls
                        ? $p->availableBatches->map(fn ($b) => [
                            'id' => $b->id,
                            'batch_sku' => $b->batch_sku,
                            'initial_qty' => (int) $b->initial_qty,
                            'remaining_qty' => (int) $b->available_qty,
                        ])->values()
                        : collect(),
                    'default_unit_id' => $baseProductUnit?->id,
                    'default_price' => (float) ($baseProductUnit?->selling_price ?? 0),
                    'units' => $p->activeUnits->map(fn ($u) => [
                        'id' => $u->id,
                        'unit_id' => $u->unit_id,
                        'name' => $u->unit->name,
                        'code' => $u->unit->code,
                        'factor' => (int) round((float) $u->conversion_factor),
                        'price' => (float) $u->selling_price,
                        'formatted_price' => rp($u->selling_price),
                        'allows_decimal' => false,
                    ])->values(),
                ];
            });

        // R6: Hanya kirim jumlah transaksi hari ini (TANPA nominal omzet agar tidak bisa diintip kasir)
        $todayCount = Sale::where('cashier_id', auth()->id())
            ->where('status', 'completed')
            ->whereDate('sale_date', today())
            ->count();

        return view('pos.index', [
            'products' => $products,
            'todayCount' => $todayCount,
        ]);
    }

    /**
     * Klien hanya mengirim product_unit_id + qty. Harga, HPP FIFO, dan total dihitung ulang di server.
     */
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Sale::PAYMENT_METHODS))],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'cart' => ['required', 'array', 'min:1', 'max:100'],
            'cart.*.product_unit_id' => ['required', 'integer', 'exists:product_units,id'],
            'cart.*.product_batch_id' => ['nullable', 'integer', 'exists:product_batches,id'],
            'cart.*.qty' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ], ['cart.required' => 'Keranjang masih kosong.']);

        try {
            $sale = $this->service->checkout(
                $data['cart'],
                $data['payment_method'],
                (float) ($data['amount_paid'] ?? 0),
                $data['payment_reference'] ?? null,
            );
        } catch (ValidationException $e) {
            return response()->json(['message' => collect($e->errors())->flatten()->first()], 422);
        }

        $sale->load('items');

        return response()->json([
            'message' => 'Transaksi berhasil.',
            'invoice_number' => $sale->invoice_number,
            'total' => $sale->total(),
            'change' => $sale->change(),
            'receipt_url' => route('pos.receipt', $sale),
        ]);
    }

    public function receipt(Sale $sale)
    {
        $user = auth()->user();
        if ($user->role === 'cashier' && $sale->cashier_id !== $user->id) {
            abort(403);
        }

        $sale->load(['items.productUnit.product', 'items.productUnit.unit', 'items.productBatch', 'cashier']);

        return view('pos.receipt', compact('sale'));
    }
}
