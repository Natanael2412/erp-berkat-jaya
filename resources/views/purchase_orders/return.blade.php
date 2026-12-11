<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Retur ke Supplier · <span class="font-mono text-teal-700">{{ $po->po_number }}</span></h2>
                <p class="page-subtitle">{{ $po->supplier->name }} · pilih satuan retur, batch/GR asal, dan cara penyelesaian (Potong Utang / Refund / Tukar Barang 1:1).</p>
            </div>
            <a href="{{ route('purchase-orders.show', $po) }}" class="btn btn-secondary">Batal &amp; Kembali</a>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('purchase-orders.return', $po) }}"
          x-data="{
              settlementType: '{{ old('settlement_type', 'debt_cut') }}',
              selectedGr: '{{ old('goods_receipt_id', '') }}'
          }"
          class="grid gap-6 lg:grid-cols-3">
        @csrf

        <div class="card lg:col-span-2">
            <div class="card-header flex-wrap">
                <h3 class="card-title">Barang yang Diretur</h3>
                @if ($po->receipts->isNotEmpty())
                    <div class="flex w-full sm:w-auto flex-wrap items-center gap-2">
                        <label class="text-xs font-semibold text-slate-600" for="goods_receipt_id">Filter GR Asal:</label>
                        <select id="goods_receipt_id" name="goods_receipt_id" x-model="selectedGr" class="input w-full sm:w-56 text-xs">
                            <option value="">Semua GR pada PO ini</option>
                            @foreach ($po->receipts as $gr)
                                <option value="{{ $gr->id }}">{{ $gr->gr_number }} ({{ $gr->receipt_date->format('d/m/Y') }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-right">Diterima</th>
                            <th class="text-right">Bisa Diretur</th>
                            <th>Satuan Retur</th>
                            <th class="text-right bg-orange-50">Qty Retur</th>
                        </tr>
                    </thead>
                    @foreach ($po->items as $item)
                        @php
                            $product = $item->productUnit->product;
                            $baseUnitName = $product->baseUnit->name ?? 'Pcs';
                            $returnableBase = $item->qtyReturnableBase();
                            $poFactor = max(1, (int) round((float) $item->conversion_factor));
                            $unitCode = strtoupper($item->productUnit->unit->code ?? '');
                            $isRollPo = $unitCode === 'ROLL' && $poFactor > 1;
                            $itemBatches = ($batchesByItem ?? collect())->get($item->id, collect());
                            $oldBatchIds = array_values(array_map('intval', old("batch_ids.{$item->id}", [])));
                            $defaultUnitId = (int) old("unit_ids.{$item->id}", $item->product_unit_id);
                            $unitOptions = $product->activeUnits->map(fn ($u) => [
                                'id' => $u->id,
                                'name' => $u->unit->name,
                                'code' => strtoupper($u->unit->code ?? ''),
                                'factor' => max(1, (int) round((float) $u->conversion_factor)),
                            ])->values();
                        @endphp
                        <tbody x-data="{
                            unitId: {{ $defaultUnitId }},
                            units: @js($unitOptions),
                            selected: @js($oldBatchIds),
                            returnableBase: {{ $returnableBase }},
                            get activeUnit() { return this.units.find(u => u.id == this.unitId) || this.units[0]; },
                            get isRollMode() { return this.activeUnit && this.activeUnit.code === 'ROLL' && this.activeUnit.factor > 1; },
                            get maxInUnit() { return this.activeUnit ? Math.floor(this.returnableBase / this.activeUnit.factor) : 0; }
                        }">
                            <tr>
                                <td>
                                    <div class="font-bold">{{ $product->name }}</div>
                                    <div class="text-xs text-slate-500">{{ rp($item->unit_price) }} / {{ $item->productUnit->unit->name }} (HPP dasar {{ rp($item->baseUnitCost()) }}/{{ $baseUnitName }})</div>
                                </td>
                                <td class="num">{{ num($item->qtyAcceptedBase(), 0) }} <span class="text-xs text-slate-500">{{ $baseUnitName }}</span></td>
                                <td class="num font-bold">{{ num($returnableBase, 0) }} <span class="text-xs font-medium text-slate-500">{{ $baseUnitName }}</span></td>
                                <td>
                                    @if ($returnableBase > 0)
                                        <select name="unit_ids[{{ $item->id }}]" x-model.number="unitId" @change="selected = []" class="input text-xs w-32">
                                            @foreach ($product->activeUnits as $pu)
                                                <option value="{{ $pu->id }}">{{ $pu->unit->name }} ({{ num($pu->conversion_factor, 0) }} {{ $baseUnitName }})</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="bg-orange-50/60">
                                    @if ($returnableBase > 0)
                                        <template x-if="isRollMode">
                                            <input type="number" step="1" min="0" :max="maxInUnit" name="items[{{ $item->id }}]"
                                                   :value="selected.length" readonly
                                                   class="input num w-24 text-right bg-slate-100 cursor-not-allowed"
                                                   title="Otomatis mengikuti jumlah batch rol yang dicentang">
                                        </template>
                                        <template x-if="!isRollMode">
                                            <input type="number" step="1" min="0" :max="maxInUnit" name="items[{{ $item->id }}]"
                                                   value="{{ old("items.{$item->id}", 0) }}" class="input num w-24 text-right">
                                        </template>
                                    @else
                                        <span class="block text-center text-slate-300">—</span>
                                        <input type="hidden" name="items[{{ $item->id }}]" value="0">
                                    @endif
                                </td>
                            </tr>

                            @if ($returnableBase > 0 && $itemBatches->isNotEmpty())
                                <tr class="bg-slate-50/70">
                                    <td colspan="5" class="py-3">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-2">
                                            <span x-show="isRollMode">Pilih Batch Rol Fisik &amp; No. GR yang Diretur (Utuh {{ $poFactor }} {{ $baseUnitName }}/Rol)</span>
                                            <span x-show="!isRollMode">Batch Aktif Tersedia dari PO Ini (opsional pilih batch spesifik)</span>
                                        </div>

                                        <div class="grid gap-2 sm:grid-cols-2">
                                            @foreach ($itemBatches as $batch)
                                                @php
                                                    $avail = (int) $batch->available_qty;
                                                    $isCutRoll = $avail < $poFactor;
                                                @endphp
                                                <label x-show="!selectedGr || selectedGr == '{{ $batch->goods_receipt_id }}'"
                                                       class="flex items-start gap-2.5 rounded-md border p-2.5 text-xs transition border-slate-200 bg-white hover:border-teal-400 cursor-pointer">
                                                    <input type="checkbox"
                                                           name="batch_ids[{{ $item->id }}][]"
                                                           value="{{ $batch->id }}"
                                                           x-model.number="selected"
                                                           :disabled="(isRollMode && {{ $isCutRoll ? 'true' : 'false' }}) || {{ $avail <= 0 ? 'true' : 'false' }} || (isRollMode && selected.length >= maxInUnit && !selected.includes({{ $batch->id }}))"
                                                           class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-600 disabled:cursor-not-allowed">
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                                            <span class="font-mono font-bold text-teal-700">{{ $batch->batch_sku }}</span>
                                                            @if ($batch->quarantined_qty > 0)
                                                                <span class="badge badge-orange">Karantina {{ $batch->quarantined_qty }}</span>
                                                            @elseif ($isRollPo && $isCutRoll)
                                                                <span class="badge badge-orange">Sudah terpotong</span>
                                                            @else
                                                                <span class="badge badge-green">Tersedia</span>
                                                            @endif
                                                        </div>
                                                        <div class="mt-0.5 text-slate-500">
                                                            GR: <span class="font-mono">{{ $batch->goodsReceipt?->gr_number ?? '—' }}</span>
                                                            · Tersedia: <strong class="font-mono text-emerald-700">{{ $avail }}</strong> / Fisik {{ $batch->remaining_qty }} {{ $baseUnitName }}
                                                        </div>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>

                                        @error("batch_ids.{$item->id}") <p class="input-error mt-1.5">{{ $message }}</p> @enderror
                                        @error("items.{$item->id}") <p class="input-error mt-1.5">{{ $message }}</p> @enderror
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @endforeach
                </table>
            </div>
        </div>

        <div>
            <div class="card sticky top-24">
                <div class="card-header"><h3 class="card-title">Dokumen &amp; Penyelesaian Retur</h3></div>
                <div class="card-body space-y-4">
                    <div>
                        <label class="label" for="return_date">Tanggal Retur <span class="text-red-500">*</span></label>
                        <input id="return_date" type="date" name="return_date" max="{{ today()->toDateString() }}" value="{{ old('return_date', today()->toDateString()) }}" class="input" required>
                        @error('return_date') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label" for="settlement_type">Cara Penyelesaian <span class="text-red-500">*</span></label>
                        <select id="settlement_type" name="settlement_type" x-model="settlementType" class="input" required>
                            @foreach (\App\Models\PurchaseReturn::SETTLEMENT_TYPES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('settlement_type') <p class="input-error">{{ $message }}</p> @enderror
                        <p class="hint" x-show="settlementType === 'debt_cut'">Mengurangi sisa utang PO ({{ rp($po->outstandingAmount()) }}) &amp; stok. Jurnal: Dr. Utang Usaha / Cr. Persediaan.</p>
                        <p class="hint" x-show="settlementType === 'refund'">Supplier mengembalikan uang ke Kas/Bank. Stok berkurang, utang PO tidak berubah. Jurnal: Dr. Kas-Bank / Cr. Persediaan.</p>
                        <p class="hint" x-show="settlementType === 'replacement'">Tukar barang 1:1. <strong>0 Jurnal</strong>, stok dipindahkan ke <strong>Karantina</strong> sampai barang pengganti diterima.</p>
                    </div>

                    <div x-show="settlementType === 'refund'" x-cloak>
                        <label class="label" for="refund_account_id">Akun Penerima Refund (Kas/Bank) <span class="text-red-500">*</span></label>
                        <select id="refund_account_id" name="refund_account_id" class="input" :required="settlementType === 'refund'">
                            <option value="">Pilih Kas/Bank…</option>
                            @foreach ($cashAccounts as $acc)
                                <option value="{{ $acc->id }}" @selected(old('refund_account_id') == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                        @error('refund_account_id') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label" for="reason">Alasan Retur <span class="text-red-500">*</span></label>
                        <input id="reason" type="text" name="reason" maxlength="255" value="{{ old('reason') }}" class="input" required placeholder="Mis. salah tipe / cacat produksi">
                        @error('reason') <p class="input-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-warning btn-lg w-full" id="btn-save-return" onclick="return confirm('Simpan retur pembelian sesuai cara penyelesaian yang dipilih?');">Simpan Retur</button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
