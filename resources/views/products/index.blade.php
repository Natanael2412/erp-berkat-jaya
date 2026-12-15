<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Modul Persediaan · Monitoring Produk &amp; Stok</h2>
                <p class="page-subtitle">1 baris per produk (Total Stok, Karantina, Tersedia, HPP) beserta rincian batch &amp; Write-Off.</p>
            </div>
            <a href="{{ route('products.create') }}" class="btn btn-primary" id="btn-add-product">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Tambah Produk
            </a>
        </div>
    </x-slot>

    @php
        $batchMap = $products->getCollection()->mapWithKeys(function ($product) {
            return [
                $product->id => [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'base_unit' => $product->baseUnit->name,
                    'has_roll' => $product->hasRollUnit(),
                    'total_stock' => (int) round((float) $product->current_stock),
                    'quarantined_stock' => $product->quarantinedStock(),
                    'available_stock' => $product->availableStock(),
                    'write_off_product_url' => route('products.write-off', $product),
                    'batches' => $product->activeBatches->map(fn ($b) => [
                        'id' => $b->id,
                        'batch_sku' => $b->batch_sku,
                        'source_label' => $b->goodsReceipt?->gr_number ?? $b->sourceTypeLabel(),
                        'received_date' => $b->received_date?->format('d/m/Y') ?? '—',
                        'remaining_qty' => (int) $b->remaining_qty,
                        'quarantined_qty' => (int) $b->quarantined_qty,
                        'available_qty' => (int) $b->available_qty,
                        'unit_cost' => (float) $b->unit_cost,
                        'write_off_url' => route('products.batches.write-off', [$product, $b]),
                    ])->values()->all(),
                ],
            ];
        });
    @endphp

    <div class="card" x-data="{
        batchMap: @js($batchMap),
        modalOpen: false,
        activeProduct: null,
        woModalOpen: false,
        woTitle: '',
        woAction: '',
        woMaxQty: 1,
        woQty: 1,
        woFixedFull: false,
        woDate: '{{ today()->toDateString() }}',
        woReason: '',
        openBatches(productId) {
            this.activeProduct = this.batchMap[productId] || null;
            this.modalOpen = !!this.activeProduct;
        },
        openBatchWriteOff(product, batch) {
            this.woTitle = 'Write-off Rol ' + batch.batch_sku + ' (' + product.name + ')';
            this.woAction = batch.write_off_url;
            this.woMaxQty = batch.available_qty;
            this.woQty = batch.available_qty;
            this.woFixedFull = product.has_roll;
            this.woDate = '{{ today()->toDateString() }}';
            this.woReason = '';
            this.modalOpen = false;
            this.woModalOpen = true;
        },
        openProductWriteOff(product) {
            this.woTitle = 'Write-off Stok · ' + product.name;
            this.woAction = product.write_off_product_url;
            this.woMaxQty = product.available_stock;
            this.woQty = 1;
            this.woFixedFull = false;
            this.woDate = '{{ today()->toDateString() }}';
            this.woReason = '';
            this.modalOpen = false;
            this.woModalOpen = true;
        },
        rp(v) {
            return 'Rp ' + Math.round(Number(v) || 0).toLocaleString('id-ID');
        }
    }">
        <div class="card-header bg-slate-50">
            <form method="GET" action="{{ route('products.index') }}" class="flex w-full flex-wrap items-end gap-3">
                <div class="min-w-[220px] flex-1">
                    <label class="label" for="q">Cari SKU / Nama</label>
                    <input id="q" type="text" name="q" value="{{ request('q') }}" class="input" placeholder="Contoh: kabel, LED, KBL-...">
                </div>
                <div class="w-full sm:w-48">
                    <label class="label" for="filter">Tampilkan</label>
                    <select id="filter" name="filter" class="input w-full">
                        <option value="">Produk aktif</option>
                        <option value="low" @selected(request('filter') === 'low')>Stok menipis</option>
                        <option value="inactive" @selected(request('filter') === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-dark">Filter</button>
                    <a href="{{ route('products.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Nama Produk</th>
                        <th>Satuan &amp; Harga Jual</th>
                        <th class="text-right">Total Stok</th>
                        <th class="text-right">Karantina</th>
                        <th class="text-right">Stok Tersedia</th>
                        <th class="text-right">HPP</th>
                        <th class="text-right">Nilai Persediaan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $quarantined = $product->quarantinedStock();
                            $available = $product->availableStock();
                        @endphp
                        <tr>
                            <td class="font-mono text-xs font-semibold text-teal-700">{{ $product->sku }}</td>
                            <td>
                                <a href="{{ route('products.show', $product) }}" class="font-bold text-gunmetal hover:text-teal-700">{{ $product->name }}</a>
                                @unless ($product->is_active)
                                    <span class="badge badge-gray ml-1">Nonaktif</span>
                                @endunless
                                @if ($product->isLowStock())
                                    <span class="badge badge-red ml-1">Menipis</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($product->units->where('is_active', true) as $pu)
                                        <span class="badge {{ $pu->is_default_purchase ? 'badge-teal' : 'badge-gray' }}"
                                              title="1 {{ $pu->unit->name }} = {{ num($pu->conversion_factor, 0) }} {{ $product->baseUnit->name }}{{ $pu->is_default_purchase ? ' (Default Beli PO)' : '' }}">
                                            {{ $pu->unit->name }} · {{ rp($pu->selling_price) }}
                                            @if ($pu->is_default_purchase) ★ @endif
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="num font-semibold">
                                {{ num($product->current_stock, 0) }} <span class="text-xs font-normal text-slate-500">{{ $product->baseUnit->name }}</span>
                            </td>
                            <td class="num {{ $quarantined > 0 ? 'font-bold text-orange-600' : 'text-slate-400' }}">
                                {{ $quarantined > 0 ? num($quarantined, 0) . ' ' . $product->baseUnit->name : '0' }}
                            </td>
                            <td class="num font-bold {{ $available <= (float) $product->min_stock ? 'text-red-600' : 'text-emerald-700' }}">
                                {{ num($available, 0) }} <span class="text-xs font-medium text-slate-500">{{ $product->baseUnit->name }}</span>
                            </td>
                            <td class="num">{{ rp($product->current_hpp) }}</td>
                            <td class="num font-semibold">{{ rp($product->stockValue()) }}</td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            @click="openBatches({{ $product->id }})"
                                            class="btn btn-secondary btn-sm">
                                        Detail Batch ({{ $product->activeBatches->count() }})
                                    </button>
                                    <a href="{{ route('products.show', $product) }}" class="text-xs font-semibold text-teal-600 hover:text-teal-800">Kartu Stok</a>
                                    <a href="{{ route('products.edit', $product) }}" class="text-xs font-semibold text-slate-600 hover:text-gunmetal">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-slate-500">Tidak ada produk yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $products->links() }}</div>
        @endif

        {{-- Modal Detail Batch --}}
        <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="modalOpen = false">
            <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl" @click.outside="modalOpen = false">
                <template x-if="activeProduct">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                            <div>
                                <h3 class="text-sm font-bold uppercase tracking-wider text-gunmetal">
                                    Detail Batch · <span class="font-mono text-teal-700" x-text="activeProduct.sku"></span> — <span x-text="activeProduct.name"></span>
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Total: <strong x-text="activeProduct.total_stock"></strong> ·
                                    Karantina: <strong class="text-orange-600" x-text="activeProduct.quarantined_stock"></strong> ·
                                    Tersedia: <strong class="text-emerald-700" x-text="activeProduct.available_stock"></strong>
                                    <span x-text="activeProduct.base_unit"></span>
                                </p>
                            </div>
                            <button type="button" @click="modalOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                        </div>

                        <div class="max-h-[60vh] overflow-y-auto p-5">
                            <template x-if="activeProduct.batches.length === 0">
                                <p class="py-6 text-center text-sm text-slate-500">Belum ada batch aktif untuk produk ini.</p>
                            </template>
                            <template x-if="activeProduct.batches.length > 0">
                                <div class="table-wrap border border-slate-200 rounded-lg">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>SKU Batch</th>
                                                <th>Sumber / Ref</th>
                                                <th>Tgl Masuk</th>
                                                <th class="text-right">Remaining</th>
                                                <th class="text-right">Karantina</th>
                                                <th class="text-right">Tersedia</th>
                                                <th class="text-right">Harga Beli Batch</th>
                                                <th class="text-right" x-show="activeProduct.has_roll">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="b in activeProduct.batches" :key="b.id">
                                                <tr>
                                                    <td class="font-mono text-xs font-bold text-teal-700" x-text="b.batch_sku"></td>
                                                    <td class="font-mono text-xs text-slate-600" x-text="b.source_label"></td>
                                                    <td class="text-xs" x-text="b.received_date"></td>
                                                    <td class="num font-semibold" x-text="b.remaining_qty + ' ' + activeProduct.base_unit"></td>
                                                    <td class="num" :class="b.quarantined_qty > 0 ? 'font-bold text-orange-600' : 'text-slate-400'" x-text="b.quarantined_qty"></td>
                                                    <td class="num font-bold text-emerald-700" x-text="b.available_qty + ' ' + activeProduct.base_unit"></td>
                                                    <td class="num" x-text="rp(b.unit_cost)"></td>
                                                    <td class="text-right" x-show="activeProduct.has_roll">
                                                        <button type="button"
                                                                x-show="b.available_qty > 0"
                                                                @click="openBatchWriteOff(activeProduct, b)"
                                                                class="btn btn-danger btn-sm">
                                                            Write-off Rol
                                                        </button>
                                                        <span x-show="b.available_qty <= 0" class="text-xs text-slate-400">Karantina</span>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>
                        </div>

                        <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-5 py-3.5 rounded-b-lg">
                            <div>
                                <button type="button"
                                        x-show="!activeProduct.has_roll && activeProduct.available_stock > 0"
                                        @click="openProductWriteOff(activeProduct)"
                                        class="btn btn-danger btn-sm">
                                    Write-off Stok
                                </button>
                            </div>
                            <button type="button" @click="modalOpen = false" class="btn btn-secondary btn-sm">Tutup</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Modal Write-Off (Kabel Rol / Non-Kabel) --}}
        <div x-cloak x-show="woModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="woModalOpen = false">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl" @click.outside="woModalOpen = false">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gunmetal" x-text="woTitle"></h3>
                    <button type="button" @click="woModalOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                </div>
                <form method="POST" :action="woAction" class="space-y-4 p-5">
                    @csrf
                    <div>
                        <label class="label">Qty Write-off (satuan dasar) <span class="text-red-500">*</span></label>
                        <input type="number" name="qty" x-model.number="woQty" min="1" :max="woMaxQty" step="1" :readonly="woFixedFull" class="input num" required>
                        <p class="hint" x-show="woFixedFull">Write-off rol kabel menolkan seluruh sisa tersedia rol (<strong x-text="woMaxQty"></strong>).</p>
                        <p class="hint" x-show="!woFixedFull">Dipotong otomatis dari batch tertua (maks. stok tersedia: <strong x-text="woMaxQty"></strong>, tidak termasuk karantina).</p>
                    </div>
                    <div>
                        <label class="label">Tanggal Write-off <span class="text-red-500">*</span></label>
                        <input type="date" name="write_off_date" x-model="woDate" max="{{ today()->toDateString() }}" class="input" required>
                    </div>
                    <div>
                        <label class="label">Alasan Write-off <span class="text-red-500">*</span></label>
                        <input type="text" name="reason" x-model="woReason" maxlength="255" class="input" required placeholder="Mis. rusak / pecah / sisa ujung kabel">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="woModalOpen = false" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Konfirmasi write-off persediaan? Jurnal Beban Write-off (5-1300) akan dicatat otomatis.');">Simpan Write-off</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
