<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Retur ke Supplier · <span class="font-mono text-teal-700">{{ $po->po_number }}</span></h2>
                <p class="page-subtitle">{{ $po->supplier->name }} · hanya barang yang sudah diterima yang bisa diretur.</p>
            </div>
            <a href="{{ route('purchase-orders.show', $po) }}" class="btn btn-secondary">Batal &amp; Kembali</a>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('purchase-orders.return', $po) }}" class="grid gap-6 lg:grid-cols-3">
        @csrf

        <div class="card lg:col-span-2">
            <div class="card-header"><h3 class="card-title">Barang yang Diretur</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-right">Diterima</th>
                            <th class="text-right">Sudah Diretur</th>
                            <th class="text-right">Bisa Diretur</th>
                            <th class="text-right bg-orange-50">Retur Sekarang</th>
                        </tr>
                    </thead>
                    @foreach ($po->items as $item)
                        @php
                            $returnable = $item->qtyReturnable();
                            $maxReturnable = (int) round($returnable);
                            $factor = (int) round((float) $item->conversion_factor);
                            $unitCode = strtoupper($item->productUnit->unit->code ?? '');
                            $isRoll = $unitCode === 'ROLL' && $factor > 1;
                            $baseUnitName = $item->productUnit->product->baseUnit->name ?? 'M';
                            $itemBatches = ($batchesByItem ?? collect())->get($item->id, collect());
                            $oldBatchIds = array_values(array_map('intval', old("batch_ids.{$item->id}", [])));
                        @endphp
                        <tbody @if ($isRoll && $returnable > 0) x-data="{ selected: @js($oldBatchIds), maxRet: {{ $maxReturnable }} }" @endif>
                            <tr>
                                <td>
                                    <div class="font-bold">{{ $item->productUnit->product->name }}</div>
                                    <div class="text-xs text-slate-500">{{ rp($item->unit_price) }} / {{ $item->productUnit->unit->name }}</div>
                                </td>
                                <td class="num">{{ num($item->qtyAccepted()) }}</td>
                                <td class="num text-orange-600">{{ num($item->qtyReturned()) }}</td>
                                <td class="num font-bold">{{ num($returnable) }} <span class="text-xs font-medium text-slate-500">{{ $item->productUnit->unit->name }}</span></td>
                                <td class="bg-orange-50/60">
                                    @if ($returnable > 0 && $isRoll)
                                        <input type="number" step="1" min="0" max="{{ $maxReturnable }}" name="items[{{ $item->id }}]"
                                               :value="selected.length" readonly
                                               class="input num w-28 text-right bg-slate-100 cursor-not-allowed"
                                               title="Otomatis mengikuti jumlah batch rol yang dicentang">
                                    @elseif ($returnable > 0)
                                        <input type="number" step="1" min="0" max="{{ $maxReturnable }}" name="items[{{ $item->id }}]"
                                               value="{{ old("items.{$item->id}", 0) }}" class="input num w-28 text-right">
                                    @else
                                        <span class="block text-center text-slate-300">—</span>
                                        <input type="hidden" name="items[{{ $item->id }}]" value="0">
                                    @endif
                                </td>
                            </tr>

                            @if ($isRoll && $returnable > 0)
                                <tr class="bg-slate-50/70">
                                    <td colspan="5" class="py-3">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-2">
                                            Pilih Batch Rol Fisik &amp; No. GR yang Diretur (Utuh {{ $factor }} {{ $baseUnitName }}/Rol)
                                        </div>

                                        @if ($itemBatches->isEmpty())
                                            <p class="text-xs text-slate-500 italic">Tidak ada batch rol aktif tersisa untuk item PO ini.</p>
                                        @else
                                            <div class="grid gap-2 sm:grid-cols-2">
                                                @foreach ($itemBatches as $batch)
                                                    @php $isCut = (int) $batch->remaining_qty < $factor; @endphp
                                                    <label class="flex items-start gap-2.5 rounded-md border p-2.5 text-xs transition {{ $isCut ? 'border-slate-200 bg-slate-100/70 opacity-65 cursor-not-allowed' : 'border-slate-200 bg-white hover:border-teal-400 cursor-pointer' }}">
                                                        <input type="checkbox"
                                                               name="batch_ids[{{ $item->id }}][]"
                                                               value="{{ $batch->id }}"
                                                               x-model.number="selected"
                                                               :disabled="{{ $isCut ? 'true' : 'false' }} || (selected.length >= maxRet && !selected.includes({{ $batch->id }}))"
                                                               class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-600 disabled:cursor-not-allowed">
                                                        <div class="min-w-0 flex-1">
                                                            <div class="flex flex-wrap items-center justify-between gap-1">
                                                                <span class="font-mono font-bold text-teal-700">{{ $batch->batch_sku }}</span>
                                                                @if ($isCut)
                                                                    <span class="badge badge-orange">Sudah terpotong</span>
                                                                @else
                                                                    <span class="badge badge-green">Utuh</span>
                                                                @endif
                                                            </div>
                                                            <div class="mt-0.5 text-slate-500">
                                                                GR: <span class="font-mono">{{ $batch->goodsReceipt?->gr_number ?? '—' }}</span>
                                                                · Sisa: <strong class="font-mono text-slate-700">{{ $batch->remaining_qty }} / {{ $factor }} {{ $baseUnitName }}</strong>
                                                            </div>
                                                        </div>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endif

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
                <div class="card-header"><h3 class="card-title">Dokumen Retur</h3></div>
                <div class="card-body space-y-4">
                    <div>
                        <label class="label" for="return_date">Tanggal Retur <span class="text-red-500">*</span></label>
                        <input id="return_date" type="date" name="return_date" max="{{ today()->toDateString() }}" value="{{ old('return_date', today()->toDateString()) }}" class="input" required>
                        @error('return_date') <p class="input-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="reason">Alasan Retur <span class="text-red-500">*</span></label>
                        <input id="reason" type="text" name="reason" maxlength="255" value="{{ old('reason') }}" class="input" required placeholder="Mis. salah tipe / cacat produksi">
                        @error('reason') <p class="input-error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn btn-warning btn-lg w-full" id="btn-save-return" onclick="return confirm('Simpan retur? Stok dan utang akan dikurangi.');">Simpan Retur</button>
                    <p class="hint">Stok keluar sebesar harga beli, utang supplier berkurang, dan jurnal dibuat otomatis.</p>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
