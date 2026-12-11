<x-app-layout>
    @php
        $isOwner = auth()->user()->isOwner();
        $payable = $po->payableAmount();
        $paid = $po->paidAmount();
        $outstanding = $po->outstandingAmount();
        $pStatus = $po->paymentStatus();
        $canReturn = $po->items->contains(fn ($i) => $i->qtyReturnableBase() > 0);
        $statusBadge = ['completed' => 'badge-green', 'cancelled' => 'badge-red', 'partial' => 'badge-orange', 'open' => 'badge-blue'][$po->status] ?? 'badge-gray';
        $payBadge = ['paid' => 'badge-green', 'partial' => 'badge-orange', 'unpaid' => 'badge-red', 'none' => 'badge-gray'][$pStatus];
    @endphp

    <x-slot name="header">
        <div class="flex w-full flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">PO <span class="font-mono text-teal-700">{{ $po->po_number }}</span></h2>
                <p class="page-subtitle">{{ $po->supplier->name }} · dipesan {{ $po->order_date->format('d/m/Y') }}</p>
                <x-audit-meta :model="$po" class="mt-1" />
            </div>
            <a href="{{ route('purchase-orders.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </x-slot>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="kpi">
            <div class="kpi-label">Status Pesanan</div>
            <div class="mt-2"><span class="badge {{ $statusBadge }}">{{ $po->statusLabel() }}</span></div>
            <div class="kpi-foot">Nilai pesanan {{ rp($po->orderedAmount()) }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Utang Diakui</div>
            <div class="kpi-value">{{ rp($payable) }}</div>
            <div class="kpi-foot">barang diterima − retur potong utang</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Sudah Dibayar</div>
            <div class="kpi-value text-emerald-700">{{ rp($paid) }}</div>
            <div class="kpi-foot"><span class="badge {{ $payBadge }}">{{ \App\Models\PurchaseOrder::PAYMENT_STATUSES[$pStatus] }}</span></div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Sisa Utang</div>
            <div class="kpi-value {{ $outstanding > 0 ? 'text-orange-600' : '' }}">{{ rp($outstanding) }}</div>
            <div class="kpi-foot">belum dilunasi</div>
        </div>
    </div>

    {{-- Aksi --}}
    <div class="mb-6 flex flex-wrap gap-3">
        @if ($po->canReceive())
            <a href="{{ route('purchase-orders.receive.form', $po) }}" class="btn btn-primary" id="btn-receive">Terima Barang</a>
        @endif
        @if ($canReturn)
            <a href="{{ route('purchase-orders.return.form', $po) }}" class="btn btn-warning" id="btn-return">Retur ke Supplier</a>
        @endif
        @if ($isOwner && $po->status === 'partial')
            <form method="POST" action="{{ route('purchase-orders.complete', $po) }}" onsubmit="return confirm('Tutup PO? Sisa barang yang belum datang tidak akan diterima lagi.');">
                @csrf
                <button type="submit" class="btn btn-secondary">Tutup PO (sisa tidak datang)</button>
            </form>
        @endif
        @if ($isOwner && $po->canCancel())
            <form method="POST" action="{{ route('purchase-orders.cancel', $po) }}" onsubmit="return confirm('Batalkan PO ini?');">
                @csrf
                <button type="submit" class="btn btn-danger">Batalkan PO</button>
            </form>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3" x-data="{
        proofOpen: false,
        proofUrl: '',
        proofTitle: '',
        openProof(url, title) {
            this.proofUrl = url;
            this.proofTitle = title;
            this.proofOpen = true;
        }
    }">
        <div class="space-y-6 lg:col-span-2">
            {{-- Item --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Rincian Barang</h3></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Dipesan</th>
                                <th class="text-right">Diterima</th>
                                <th class="text-right">Ditolak</th>
                                <th class="text-right">Diretur</th>
                                <th class="text-right">Sisa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($po->items as $item)
                                @php $unitName = $item->productUnit->unit->name; @endphp
                                <tr>
                                    <td>
                                        <div class="font-bold">{{ $item->productUnit->product->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $item->productUnit->product->sku }} · {{ $unitName }} ({{ num($item->conversion_factor, 0) }} {{ $item->productUnit->product->baseUnit->name }})</div>
                                    </td>
                                    <td class="num">{{ rp($item->unit_price) }}</td>
                                    <td class="num">{{ num($item->qty_ordered, 0) }}</td>
                                    <td class="num text-emerald-700">{{ num($item->qtyAccepted(), 0) }}</td>
                                    <td class="num text-red-600">{{ num($item->qtyRejected(), 0) }}</td>
                                    <td class="num text-orange-600">{{ num($item->qtyReturned(), 2) }}</td>
                                    <td class="num font-bold">{{ num($item->qtyRemaining(), 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6" class="text-right text-xs uppercase tracking-wider text-slate-500">Nilai Pesanan</td>
                                <td class="num">{{ rp($po->orderedAmount()) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Riwayat penerimaan --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title">Riwayat Penerimaan (GR)</h3></div>
                <div class="card-body space-y-4">
                    @forelse ($po->receipts as $gr)
                        <div class="rounded-lg border border-slate-200 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-mono text-sm font-bold text-teal-700">{{ $gr->gr_number }}</div>
                                <div class="text-xs text-slate-500">{{ $gr->receipt_date->format('d/m/Y') }}</div>
                            </div>
                            <x-audit-meta :model="$gr" :creator="$gr->receiver" class="mt-1" />
                            <ul class="mt-2 space-y-1 text-sm">
                                @foreach ($gr->items as $gi)
                                    @php
                                        $grBatches = $gi->purchaseOrderItem->productUnit->product->batches
                                            ->where('goods_receipt_id', $gr->id)
                                            ->where('purchase_order_item_id', $gi->purchase_order_item_id);
                                        $baseUnitLabel = $gi->purchaseOrderItem->productUnit->product->baseUnit->name ?? 'Pcs';
                                    @endphp
                                    <li class="space-y-1">
                                        <div class="flex justify-between gap-3">
                                            <span>{{ $gi->purchaseOrderItem->productUnit->product->name }}</span>
                                            <span class="num">+{{ num($gi->qtyAccepted(), 0) }} {{ $gi->purchaseOrderItem->productUnit->unit->name }} @if ((float) $gi->qty_rejected > 0)<span class="text-red-600">(tolak {{ num($gi->qty_rejected, 0) }})</span>@endif</span>
                                        </div>
                                        @if ($grBatches->isNotEmpty())
                                            <div class="flex flex-wrap gap-1 pl-2">
                                                @foreach ($grBatches as $b)
                                                    <span class="rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-teal-700 border border-teal-200">
                                                        {{ $b->batch_sku }} ({{ $b->initial_qty }} {{ $baseUnitLabel }}, tersedia: {{ $b->available_qty }}@if ($b->quarantined_qty > 0), karantina: {{ $b->quarantined_qty }}@endif)
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            @if ($gr->notes) <p class="mt-2 text-xs italic text-slate-500">“{{ $gr->notes }}”</p> @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada barang yang diterima.</p>
                    @endforelse
                </div>
            </div>

            {{-- Riwayat retur & tindak lanjut pending_replacement --}}
            @if ($po->returns->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Riwayat Retur &amp; Tindak Lanjut</h3></div>
                    <div class="card-body space-y-4">
                        @foreach ($po->returns as $ret)
                            @php
                                $isPending = $ret->status === 'pending_replacement';
                                $settlementBadge = match ($ret->settlement_type) {
                                    'refund' => 'badge-blue',
                                    'replacement' => 'badge-teal',
                                    default => 'badge-orange',
                                };
                            @endphp
                            <div class="rounded-lg border {{ $isPending ? 'border-amber-300 bg-amber-50/60' : 'border-orange-200 bg-orange-50/40' }} p-4" x-data="{ showConvert: false, convType: 'debt_cut' }">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-sm font-bold text-orange-700">{{ $ret->return_number }}</span>
                                        <span class="badge {{ $settlementBadge }}">{{ $ret->settlementLabel() }}</span>
                                        <span class="badge {{ $isPending ? 'badge-orange' : 'badge-green' }}">{{ $ret->statusLabel() }}</span>
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $ret->return_date->format('d/m/Y') }}
                                        @if ($ret->goodsReceipt) · GR {{ $ret->goodsReceipt->gr_number }} @endif
                                    </div>
                                </div>
                                <ul class="mt-2 space-y-1 text-sm">
                                    @foreach ($ret->items as $ri)
                                        @php
                                            $retUnitName = $ri->productUnit?->unit?->name ?? $ri->purchaseOrderItem->productUnit->unit->name;
                                            $baseName = $ri->purchaseOrderItem->productUnit->product->baseUnit->name ?? 'Pcs';
                                        @endphp
                                        <li class="flex flex-wrap justify-between gap-3">
                                            <span>
                                                {{ $ri->purchaseOrderItem->productUnit->product->name }}
                                                @if ($ri->productBatch)
                                                    <span class="ml-1 font-mono text-[10px] rounded bg-white px-1.5 py-0.5 border border-slate-200 text-teal-700">{{ $ri->productBatch->batch_sku }}</span>
                                                @endif
                                            </span>
                                            <span class="num">−{{ num($ri->qty, 0) }} {{ $retUnitName }} ({{ $ri->qty_base > 0 ? $ri->qty_base : num($ri->qty, 0) }} {{ $baseName }})</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="mt-2 text-xs italic text-slate-600">Alasan: {{ $ret->reason }}</p>
                                @if ($ret->refundAccount)
                                    <p class="mt-1 text-xs text-slate-600">Akun Refund: <strong>{{ $ret->refundAccount->code }} — {{ $ret->refundAccount->name }}</strong></p>
                                @endif
                                @if ($ret->resolved_at)
                                    <p class="mt-1 text-xs text-emerald-700">Diselesaikan {{ $ret->resolved_at->format('d/m/Y H:i') }} oleh {{ $ret->resolver->name ?? '-' }}</p>
                                @endif
                                <x-audit-meta :model="$ret" class="mt-1.5" />

                                @if ($isPending)
                                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-amber-200 pt-3">
                                        <form method="POST" action="{{ route('purchase-returns.confirm-replacement', $ret) }}" onsubmit="return confirm('Konfirmasi barang pengganti sudah diterima? Stok karantina akan dilepaskan kembali (0 Jurnal).');">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm">Konfirmasi Pengganti Diterima</button>
                                        </form>
                                        <button type="button" @click="showConvert = !showConvert" class="btn btn-secondary btn-sm">
                                            Ubah ke Potong Utang / Refund
                                        </button>
                                    </div>

                                    <form x-cloak x-show="showConvert" method="POST" action="{{ route('purchase-returns.convert-settlement', $ret) }}" class="mt-3 space-y-3 rounded-md border border-slate-200 bg-white p-3">
                                        @csrf
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <label class="label">Ubah Penyelesaian Menjadi</label>
                                                <select name="settlement_type" x-model="convType" class="input text-xs" required>
                                                    <option value="debt_cut">Potong Utang Supplier</option>
                                                    <option value="refund">Refund Kas/Bank</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="label">Tanggal Penyelesaian</label>
                                                <input type="date" name="resolved_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="input text-xs" required>
                                            </div>
                                        </div>
                                        <div x-show="convType === 'refund'" x-cloak>
                                            <label class="label">Akun Penerima Refund (Kas/Bank)</label>
                                            <select name="refund_account_id" class="input text-xs" :required="convType === 'refund'">
                                                <option value="">Pilih Kas/Bank…</option>
                                                @foreach ($cashAccounts as $acc)
                                                    <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="showConvert = false" class="btn btn-ghost btn-sm">Batal</button>
                                            <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('Konfirmasi konversi retur ini menjadi penyelesaian finansial?');">Proses Konversi</button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Pembayaran --}}
        <div class="space-y-6">
            @if ($isOwner && $outstanding > 0)
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Bayar Utang Supplier</h3></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('purchase-orders.pay', $po) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label class="label" for="payment_date">Tanggal</label>
                                <input id="payment_date" type="date" name="payment_date" max="{{ today()->toDateString() }}" value="{{ old('payment_date', today()->toDateString()) }}" class="input" required>
                            </div>
                            <div>
                                <label class="label" for="amount">Jumlah (Rp)</label>
                                <input id="amount" type="number" step="0.01" min="0.01" max="{{ $outstanding }}" name="amount" value="{{ old('amount', $outstanding) }}" class="input" required>
                                <p class="hint">Sisa utang {{ rp($outstanding) }}. Boleh dicicil.</p>
                            </div>
                            <div>
                                <label class="label" for="account_id">Dibayar dari</label>
                                <select id="account_id" name="account_id" class="input" required>
                                    @foreach ($cashAccounts as $acc)
                                        <option value="{{ $acc->id }}" @selected(old('account_id') == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label">Bukti Pembayaran (Opsional)</label>
                                <x-proof-upload name="proof" accept="image/*,.pdf" :required="false" :paste-global="true" hint="JPG, PNG, WebP, atau PDF (maks. 2 MB). Mendukung Ctrl+V, Drag & Drop, atau Kamera/Galeri." />
                            </div>
                            <div>
                                <label class="label" for="pay_notes">Catatan</label>
                                <input id="pay_notes" type="text" name="notes" maxlength="255" value="{{ old('notes') }}" class="input" placeholder="Opsional">
                            </div>
                            <button type="submit" class="btn btn-primary w-full" id="btn-pay">Catat Pembayaran</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h3 class="card-title">Riwayat Pembayaran</h3></div>
                <div class="card-body space-y-3">
                    @forelse ($po->payments as $pay)
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                            <div>
                                <div class="font-mono text-xs font-bold text-teal-700">{{ $pay->payment_number }}</div>
                                <div class="text-xs text-slate-500">{{ $pay->payment_date->format('d/m/Y') }} · {{ $pay->account->name ?? '-' }}</div>
                                @if ($pay->notes) <div class="text-xs italic text-slate-500">“{{ $pay->notes }}”</div> @endif
                                @if ($pay->proof_path)
                                    @php
                                        $payProofUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($pay->proof_path);
                                        $isPdfProof = str_ends_with(strtolower($pay->proof_path), '.pdf');
                                    @endphp
                                    @if ($isPdfProof)
                                        <a href="{{ $payProofUrl }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-teal-600 hover:underline">
                                            Lihat Bukti (PDF)
                                        </a>
                                    @else
                                        <div class="mt-1 flex items-center gap-2">
                                            <button type="button"
                                                    @click="openProof(@js($payProofUrl), @js('Bukti Pembayaran ' . $pay->payment_number))"
                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-teal-600 hover:underline">
                                                Lihat Bukti
                                            </button>
                                            <a href="{{ $payProofUrl }}" target="_blank" class="text-[11px] text-slate-400 hover:underline">({{ basename($pay->proof_path) }})</a>
                                        </div>
                                    @endif
                                @endif
                                <x-audit-meta :model="$pay" class="mt-1" />
                            </div>
                            <div class="num font-bold text-emerald-700">{{ rp($pay->amount) }}</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada pembayaran.</p>
                    @endforelse
                </div>
            </div>

            @if ($po->notes)
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Catatan PO</h3></div>
                    <div class="card-body text-sm text-slate-600">{{ $po->notes }}</div>
                </div>
            @endif
        </div>

        {{-- Lightbox Preview Bukti Pembayaran Supplier --}}
        <div x-cloak x-show="proofOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @keydown.escape.window="proofOpen = false">
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-2xl" @click.outside="proofOpen = false">
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3.5">
                    <h3 class="text-sm font-bold text-gunmetal" x-text="proofTitle"></h3>
                    <button type="button" @click="proofOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                </div>
                <div class="p-5 bg-slate-100 text-center">
                    <img :src="proofUrl" alt="Bukti pembayaran supplier" class="mx-auto max-h-[68vh] rounded border border-slate-200 bg-white object-contain shadow">
                </div>
                <div class="flex justify-between items-center border-t border-slate-200 bg-white px-5 py-3">
                    <a :href="proofUrl" target="_blank" class="text-xs font-semibold text-teal-600 hover:underline">Buka di Tab Baru &rarr;</a>
                    <button type="button" @click="proofOpen = false" class="btn btn-secondary btn-sm">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
