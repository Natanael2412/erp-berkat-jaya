<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Unit;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private ProductService $service) {}

    public function index(Request $request)
    {
        $products = Product::with(['baseUnit', 'units.unit', 'activeBatches.goodsReceipt'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")))
            ->when($request->filter === 'low', fn ($q) => $q->whereColumn('current_stock', '<=', 'min_stock'))
            ->when($request->filter === 'inactive', fn ($q) => $q->where('is_active', false), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.form', [
            'product' => new Product(['is_active' => true, 'min_stock' => 0]),
            'units' => Unit::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = $this->service->create($data);

        return redirect()->route('products.show', $product)->with('success', 'Produk ditambahkan.');
    }

    public function show(Request $request, Product $product)
    {
        $product->load(['baseUnit', 'units.unit', 'batches.goodsReceipt.purchaseOrder', 'batches.writtenOffBy', 'updater']);
        $from = $request->date('from')?->toDateString();
        $to = $request->date('to')?->toDateString();

        $movements = $product->stockMovements()
            ->with(['source', 'batch'])
            ->when($from, fn ($q) => $q->whereDate('movement_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('movement_date', '<=', $to))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('products.show', compact('product', 'movements', 'from', 'to'));
    }

    /** Write-off 1 batch spesifik (khususnya rol fisik kabel; default menolkan seluruh available_qty). */
    public function writeOffBatch(Request $request, Product $product, ProductBatch $batch)
    {
        abort_if($batch->product_id !== $product->id, 404);

        $data = $request->validate([
            'qty' => ['nullable', 'integer', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
            'write_off_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $qty = isset($data['qty']) ? (int) $data['qty'] : null;
        $movement = $this->service->writeOffBatch(
            $batch,
            $qty,
            $data['reason'],
            $data['write_off_date'] ?? null,
        );

        $cut = (int) round((float) $movement->qty_out);

        return redirect()->route('products.show', $product)
            ->with('success', "Write-off batch {$batch->batch_sku} sebanyak {$cut} {$product->baseUnit?->name} berhasil dicatat.");
    }

    /** Write-off produk Non-Kabel secara Auto-FIFO dari batch tertua (melewati stok karantina). */
    public function writeOffProduct(Request $request, Product $product)
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
            'write_off_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $this->service->writeOffProductFifo(
            $product,
            (int) $data['qty'],
            $data['reason'],
            $data['write_off_date'] ?? null,
        );

        return redirect()->route('products.show', $product)
            ->with('success', "Write-off {$product->name} sebanyak {$data['qty']} {$product->baseUnit?->name} berhasil dicatat.");
    }

    public function edit(Product $product)
    {
        $product->load(['baseUnit', 'units.unit', 'updater']);

        return view('products.form', [
            'product' => $product,
            'units' => Unit::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        $this->service->update($product, $data);

        return redirect()->route('products.show', $product)->with('success', 'Produk diperbarui.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $baseUnitId = $product?->base_unit_id ?? $request->input('base_unit_id');

        $rules = [
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:150'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'base_selling_price' => ['required', 'numeric', 'min:0'],
            'base_is_default_purchase' => ['nullable', 'boolean'],
            'units' => ['array'],
            'units.*.unit_id' => ['required', 'distinct', 'exists:units,id', Rule::notIn([$baseUnitId])],
            'units.*.conversion_factor' => ['required', 'integer', 'gt:1'],
            'units.*.selling_price' => ['required', 'numeric', 'min:0'],
            'units.*.is_default_purchase' => ['nullable', 'boolean'],
        ];

        if (! $product) {
            $rules += [
                'base_unit_id' => ['required', 'exists:units,id'],
                'opening_qty' => ['nullable', 'integer', 'min:0'],
                'opening_cost' => ['required_with:opening_qty', 'nullable', 'numeric', 'min:0'],
                'opening_date' => ['nullable', 'date', 'before_or_equal:today'],
            ];
        }

        return $request->validate($rules, [
            'units.*.unit_id.not_in' => 'Satuan konversi tidak boleh sama dengan satuan dasar.',
            'units.*.unit_id.distinct' => 'Satuan konversi tidak boleh ganda.',
            'units.*.conversion_factor.gt' => 'Isi konversi harus lebih dari 1 satuan dasar.',
            'opening_cost.required_with' => 'HPP awal wajib diisi bila ada stok awal.',
        ], [
            'base_selling_price' => 'harga jual satuan dasar',
            'opening_qty' => 'stok awal',
            'opening_cost' => 'HPP awal',
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }
}
