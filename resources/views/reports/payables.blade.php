<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Buku Utang Supplier</h2>
        <p class="page-subtitle">Daftar sisa utang Purchase Order &amp; Utang Saldo Awal per supplier beserta rekonsiliasi saldo Utang Usaha (2-1100).</p>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-secondary btn-sm no-print">Export PDF</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-secondary btn-sm no-print">Export CSV</a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm no-print">Cetak</button>
    </x-slot>

    @php
        $globalOutstanding = $unfilteredOutstanding ?? $totalOutstanding;
        $diff = round(abs($globalOutstanding - $ledgerPayableBalance), 2);
        $reconciled = $diff < 1.0;
    @endphp

    {{-- Pencarian & Filter Supplier (R3) --}}
    <div class="card mb-6 no-print">
        <div class="card-header bg-slate-50">
            <form method="GET" action="{{ route('reports.payables') }}" class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-5">
                    <label class="label" for="payables_q">Cari Supplier / Kode / No. PO / Nota Awal</label>
                    <input id="payables_q" type="text" name="q" value="{{ $q ?? request('q') }}" class="input text-xs" placeholder="Contoh: Sinar Listrik, SUP-001, PO-2026..., INV-OLD-...">
                </div>
                <div class="lg:col-span-4">
                    <label class="label" for="payables_supplier_id">Filter Supplier</label>
                    <select id="payables_supplier_id" name="supplier_id" class="input text-xs">
                        <option value="">Semua Supplier</option>
                        @foreach(($allSuppliers ?? collect()) as $sup)
                            <option value="{{ $sup->id }}" @selected((string) ($supplierId ?? request('supplier_id')) === (string) $sup->id)>
                                {{ $sup->code }} — {{ $sup->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2 lg:col-span-3">
                    <button type="submit" class="btn btn-dark btn-sm flex-1">Filter</button>
                    <a href="{{ route('reports.payables') }}" class="btn btn-ghost btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="kpi">
            <div class="kpi-label">Total Utang Diakui {{ !empty($isFiltered) ? '(Terfilter)' : '' }}</div>
            <div class="kpi-value">{{ rp($totalPayable) }}</div>
            <div class="kpi-foot">PO terbuka + Utang Saldo Awal</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Sudah Dibayar {{ !empty($isFiltered) ? '(Terfilter)' : '' }}</div>
            <div class="kpi-value text-emerald-700">{{ rp($totalPaid) }}</div>
            <div class="kpi-foot">cicilan / pembayaran parsial</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Total Sisa Utang {{ !empty($isFiltered) ? '(Terfilter)' : '' }}</div>
            <div class="kpi-value text-orange-600">{{ rp($totalOutstanding) }}</div>
            <div class="kpi-foot">{{ $suppliers->count() }} supplier PO · {{ ($openingPayables ?? collect())->count() }} utang awal</div>
        </div>
        <div class="kpi {{ $reconciled ? 'border-emerald-200 bg-emerald-50/30' : 'border-red-200 bg-red-50/30' }}">
            <div class="kpi-label">Saldo Akun 2-1100 (Buku Besar)</div>
            <div class="kpi-value {{ $reconciled ? 'text-teal-800' : 'text-red-700' }}">{{ rp($ledgerPayableBalance) }}</div>
            <div class="kpi-foot">
                @if($reconciled)
                    <span class="badge badge-green">Terekonsiliasi</span>
                @else
                    <span class="badge badge-red">Selisih {{ rp($diff) }}</span>
                @endif
                @if(!empty($isFiltered))
                    <span class="block mt-1 text-[11px] text-slate-500">Total global semua supplier: {{ rp($globalOutstanding) }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="space-y-6">
        @if(($openingPayables ?? collect())->isNotEmpty())
            <div class="card">
                <div class="card-header bg-teal-50/50 flex-wrap">
                    <div>
                        <h3 class="card-title">Sisa Utang Usaha Saldo Awal</h3>
                        <p class="text-xs text-slate-500">Utang lama sebelum cut-off sistem yang belum lunas.</p>
                    </div>
                    <a href="{{ route('opening-balances.index') }}" class="btn btn-secondary btn-sm no-print">Kelola Pelunasan</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Supplier</th>
                                <th>No. Nota Lama</th>
                                <th>Jatuh Tempo</th>
                                <th class="text-right">Nominal Awal</th>
                                <th class="text-right">Sudah Dibayar</th>
                                <th class="text-right">Sisa Utang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($openingPayables as $ob)
                                <tr>
                                    <td class="font-bold">
                                        {{ $ob->supplier?->name ?? '-' }}
                                        @if($ob->supplier?->code)
                                            <span class="ml-1 font-mono text-[11px] text-slate-400">({{ $ob->supplier->code }})</span>
                                        @endif
                                    </td>
                                    <td class="font-mono text-xs text-teal-700">{{ $ob->reference_number ?: 'SALDO-AWAL' }}</td>
                                    <td>{{ $ob->due_date ? $ob->due_date->format('d/m/Y') : '—' }}</td>
                                    <td class="num">{{ rp($ob->amount) }}</td>
                                    <td class="num text-emerald-700">{{ rp($ob->paid_amount) }}</td>
                                    <td class="num font-bold text-orange-600">{{ rp($ob->remainingAmount()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @forelse($suppliers as $group)
            <div class="card">
                <div class="card-header bg-slate-50 flex-wrap">
                    <div>
                        <h3 class="card-title">{{ $group->supplier->name }}</h3>
                        <p class="text-xs text-slate-500 font-mono">{{ $group->supplier->code }} · {{ $group->po_count }} PO belum lunas</p>
                    </div>
                    <div class="flex flex-wrap gap-4 sm:gap-6 text-sm">
                        <div>
                            <span class="text-xs text-slate-500">Utang Diakui:</span>
                            <strong class="font-mono text-gunmetal">{{ rp($group->payable_total) }}</strong>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500">Dibayar:</span>
                            <strong class="font-mono text-emerald-700">{{ rp($group->paid_total) }}</strong>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500">Sisa Utang:</span>
                            <strong class="font-mono text-orange-600">{{ rp($group->outstanding_total) }}</strong>
                        </div>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. PO</th>
                                <th>Tanggal Order</th>
                                <th class="text-center">Status PO</th>
                                <th class="text-right">Utang Diakui</th>
                                <th class="text-right">Sudah Dibayar</th>
                                <th class="text-right">Sisa Utang</th>
                                <th class="text-right no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group->orders as $po)
                                <tr>
                                    <td class="font-mono font-bold text-teal-700">{{ $po->po_number }}</td>
                                    <td>{{ $po->order_date->format('d/m/Y') }}</td>
                                    <td class="text-center"><span class="badge badge-gray">{{ $po->statusLabel() }}</span></td>
                                    <td class="num">{{ rp($po->payableAmount()) }}</td>
                                    <td class="num text-emerald-700">{{ rp($po->paidAmount()) }}</td>
                                    <td class="num font-bold text-orange-600">{{ rp($po->outstandingAmount()) }}</td>
                                    <td class="text-right no-print">
                                        <a href="{{ route('purchase-orders.show', $po) }}" class="text-sm font-semibold text-teal-600 hover:underline">Detail / Bayar</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            @if(($openingPayables ?? collect())->isEmpty())
                <div class="card">
                    <div class="card-body py-12 text-center text-slate-500">
                        Tidak ada utang supplier yang cocok dengan filter saat ini.
                    </div>
                </div>
            @endif
        @endforelse
    </div>
</x-app-layout>
