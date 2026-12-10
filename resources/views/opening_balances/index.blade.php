<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Modul Saldo Awal (Opening Balance)</h2>
                <p class="page-subtitle">
                    {{ $isLocked ? 'Arsip saldo awal terkunci beserta pencatatan pelunasan Utang Awal & Piutang Awal.' : 'Setup saldo awal 3 tab (Kas/Bank/Aset, Persediaan Awal, Utang & Piutang Awal) dengan modal penyeimbang otomatis.' }}
                </p>
            </div>
            @if ($openingJournal)
                <a href="{{ route('reports.journals', ['q' => $openingJournal->journal_number, 'period_mode' => 'custom', 'start_date' => $openingJournal->journal_date->toDateString(), 'end_date' => $openingJournal->journal_date->toDateString()]) }}"
                   class="btn btn-secondary btn-sm font-mono">
                    Lihat Jurnal {{ $openingJournal->journal_number }}
                </a>
            @endif
        </div>
    </x-slot>

    @if (! $isLocked)
        @php
            $draftAssets = old('assets') ?? $items->whereIn('item_type', ['cash_bank', 'other_asset'])->map(fn ($i) => [
                'account_id' => $i->account_id,
                'amount' => (float) $i->amount,
                'notes' => $i->notes ?? '',
            ])->values()->all();
            if (empty($draftAssets)) {
                $draftAssets = [['account_id' => '', 'amount' => '', 'notes' => '']];
            }

            $draftInventories = old('inventories') ?? $items->where('item_type', 'inventory')->map(fn ($i) => [
                'product_id' => $i->product_id,
                'qty' => (int) $i->qty,
                'unit_cost' => (float) $i->unit_cost,
                'notes' => $i->notes ?? '',
            ])->values()->all();

            $draftPayables = old('payables') ?? $items->where('item_type', 'payable')->map(fn ($i) => [
                'supplier_id' => $i->supplier_id,
                'reference_number' => $i->reference_number ?? '',
                'due_date' => $i->due_date?->toDateString() ?? '',
                'amount' => (float) $i->amount,
                'notes' => $i->notes ?? '',
            ])->values()->all();

            $draftReceivables = old('receivables') ?? $items->where('item_type', 'receivable')->map(fn ($i) => [
                'counterparty_name' => $i->counterparty_name ?? '',
                'reference_number' => $i->reference_number ?? '',
                'due_date' => $i->due_date?->toDateString() ?? '',
                'amount' => (float) $i->amount,
                'notes' => $i->notes ?? '',
            ])->values()->all();
        @endphp

        <form method="POST"
              action="{{ route('opening-balances.draft') }}"
              x-data="openingBalanceWizard(@js($draftAssets), @js($draftInventories), @js($draftPayables), @js($draftReceivables))"
              class="grid gap-6 lg:grid-cols-3">
            @csrf

            <div class="space-y-6 lg:col-span-2">
                {{-- Cut-Off Date --}}
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Tanggal Cut-Off Saldo Awal</h3></div>
                    <div class="card-body grid gap-4 md:grid-cols-2 md:items-end">
                        <div>
                            <label class="label" for="cutoff_date">Tanggal Cut-Off <span class="text-red-500">*</span></label>
                            <input id="cutoff_date" type="date" name="cutoff_date" max="{{ today()->toDateString() }}" value="{{ old('cutoff_date', $cutoffDate) }}" class="input" required>
                            @error('cutoff_date') <p class="input-error">{{ $message }}</p> @enderror
                        </div>
                        <p class="hint">Seluruh batch persediaan awal dan Jurnal Pembuka (<span class="font-mono">OB-...</span>) akan memakai tanggal cut-off ini. Biasanya akhir bulan sebelum sistem mulai dipakai (mis. 30 September 2026).</p>
                    </div>
                </div>

                {{-- 3 Tab Wizard --}}
                <div class="card">
                    <div class="border-b border-slate-200 bg-slate-50 px-5 pt-3">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="tab = 'assets'"
                                    :class="tab === 'assets' ? 'border-teal-600 text-teal-700 bg-white' : 'border-transparent text-slate-500 hover:text-gunmetal'"
                                    class="rounded-t-md border-b-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition">
                                1. Kas, Bank &amp; Aset Lain (<span x-text="assets.length"></span>)
                            </button>
                            <button type="button" @click="tab = 'inventory'"
                                    :class="tab === 'inventory' ? 'border-teal-600 text-teal-700 bg-white' : 'border-transparent text-slate-500 hover:text-gunmetal'"
                                    class="rounded-t-md border-b-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition">
                                2. Persediaan Awal (<span x-text="inventories.length"></span>)
                            </button>
                            <button type="button" @click="tab = 'ar_ap'"
                                    :class="tab === 'ar_ap' ? 'border-teal-600 text-teal-700 bg-white' : 'border-transparent text-slate-500 hover:text-gunmetal'"
                                    class="rounded-t-md border-b-2 px-4 py-2 text-xs font-bold uppercase tracking-wider transition">
                                3. Utang &amp; Piutang Awal (<span x-text="payables.length + receivables.length"></span>)
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        {{-- TAB 1: Kas, Bank & Aset Lain --}}
                        <div x-show="tab === 'assets'" class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">Kas, Bank &amp; Aset Lainnya</h4>
                                <button type="button" @click="addAsset()" class="btn btn-secondary btn-sm">+ Tambah Aset</button>
                            </div>

                            <template x-for="(row, i) in assets" :key="i">
                                <div class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-12 md:items-end">
                                    <div class="md:col-span-5">
                                        <label class="label">Akun Aset</label>
                                        <select :name="`assets[${i}][account_id]`" x-model="row.account_id" class="input text-xs">
                                            <option value="">-- Pilih Akun --</option>
                                            @foreach ($assetAccounts as $acc)
                                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }} {{ $acc->is_cash ? '(Kas/Bank)' : '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="label">Nominal (Rp)</label>
                                        <input type="number" step="0.01" min="0" :name="`assets[${i}][amount]`" x-model="row.amount" class="input num text-xs" placeholder="0">
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="label">Keterangan</label>
                                        <input type="text" maxlength="255" :name="`assets[${i}][notes]`" x-model="row.notes" class="input text-xs" placeholder="Opsional">
                                    </div>
                                    <div class="md:col-span-1">
                                        <button type="button" @click="assets.splice(i, 1)" class="btn btn-ghost btn-sm w-full text-red-600">&times;</button>
                                    </div>
                                </div>
                            </template>
                            <p class="text-sm text-slate-500" x-show="assets.length === 0">Belum ada baris Kas/Bank/Aset Lain.</p>
                        </div>

                        {{-- TAB 2: Persediaan Awal --}}
                        <div x-show="tab === 'inventory'" x-cloak class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600">Rincian Persediaan Barang Dagang Awal</h4>
                                <button type="button" @click="addInventory()" class="btn btn-secondary btn-sm">+ Tambah Produk</button>
                            </div>

                            <template x-for="(row, i) in inventories" :key="i">
                                <div class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 md:grid-cols-12 md:items-end">
                                    <div class="md:col-span-4">
                                        <label class="label">Produk</label>
                                        <select :name="`inventories[${i}][product_id]`" x-model="row.product_id" class="input text-xs">
                                            <option value="">-- Pilih Produk --</option>
                                            @foreach ($products as $p)
                                                <option value="{{ $p->id }}">{{ $p->sku }} — {{ $p->name }} ({{ $p->baseUnit->name }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="label">Qty Dasar</label>
                                        <input type="number" step="1" min="0" :name="`inventories[${i}][qty]`" x-model="row.qty" class="input num text-xs" placeholder="0">
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="label">HPP / Satuan Dasar</label>
                                        <input type="number" step="0.01" min="0" :name="`inventories[${i}][unit_cost]`" x-model="row.unit_cost" class="input num text-xs" placeholder="0">
                                    </div>
                                    <div class="md:col-span-2 text-right">
                                        <label class="label text-right">Subtotal</label>
                                        <div class="py-2 font-mono text-xs font-bold text-teal-700" x-text="rp((Number(row.qty) || 0) * (Number(row.unit_cost) || 0))"></div>
                                    </div>
                                    <div class="md:col-span-1">
                                        <button type="button" @click="inventories.splice(i, 1)" class="btn btn-ghost btn-sm w-full text-red-600">&times;</button>
                                    </div>
                                </div>
                            </template>
                            <p class="text-sm text-slate-500" x-show="inventories.length === 0">Belum ada persediaan awal. Klik "+ Tambah Produk" untuk menambahkan stok awal ke batch FIFO.</p>
                        </div>

                        {{-- TAB 3: Utang Awal & Piutang Awal --}}
                        <div x-show="tab === 'ar_ap'" x-cloak class="space-y-6">
                            {{-- Utang Awal --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-orange-700">Utang Usaha Awal (Kewajiban ke Supplier)</h4>
                                    <button type="button" @click="addPayable()" class="btn btn-secondary btn-sm">+ Tambah Utang Awal</button>
                                </div>
                                <template x-for="(row, i) in payables" :key="i">
                                    <div class="grid gap-3 rounded-lg border border-orange-200 bg-orange-50/40 p-3 md:grid-cols-12 md:items-end">
                                        <div class="md:col-span-4">
                                            <label class="label">Supplier</label>
                                            <select :name="`payables[${i}][supplier_id]`" x-model="row.supplier_id" class="input text-xs">
                                                <option value="">-- Pilih Supplier --</option>
                                                @foreach ($suppliers as $sup)
                                                    <option value="{{ $sup->id }}">{{ $sup->code }} — {{ $sup->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="label">No. Nota Lama</label>
                                            <input type="text" maxlength="60" :name="`payables[${i}][reference_number]`" x-model="row.reference_number" class="input font-mono text-xs" placeholder="INV-OLD-...">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="label">Jatuh Tempo</label>
                                            <input type="date" :name="`payables[${i}][due_date]`" x-model="row.due_date" class="input text-xs">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="label">Nominal (Rp)</label>
                                            <input type="number" step="0.01" min="0" :name="`payables[${i}][amount]`" x-model="row.amount" class="input num text-xs">
                                        </div>
                                        <div class="md:col-span-1">
                                            <button type="button" @click="payables.splice(i, 1)" class="btn btn-ghost btn-sm w-full text-red-600">&times;</button>
                                        </div>
                                    </div>
                                </template>
                                <p class="text-xs text-slate-500" x-show="payables.length === 0">Tidak ada utang usaha awal.</p>
                            </div>

                            {{-- Piutang Awal --}}
                            <div class="space-y-3 border-t border-slate-200 pt-5">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-teal-700">Piutang Usaha Awal (Tagihan ke Pelanggan)</h4>
                                    <button type="button" @click="addReceivable()" class="btn btn-secondary btn-sm">+ Tambah Piutang Awal</button>
                                </div>
                                <template x-for="(row, i) in receivables" :key="i">
                                    <div class="grid gap-3 rounded-lg border border-teal-200 bg-teal-50/40 p-3 md:grid-cols-12 md:items-end">
                                        <div class="md:col-span-4">
                                            <label class="label">Nama Pelanggan</label>
                                            <input type="text" maxlength="150" :name="`receivables[${i}][counterparty_name]`" x-model="row.counterparty_name" class="input text-xs" placeholder="Nama pelanggan / proyek">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="label">No. Nota Lama</label>
                                            <input type="text" maxlength="60" :name="`receivables[${i}][reference_number]`" x-model="row.reference_number" class="input font-mono text-xs" placeholder="NOTA-...">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="label">Jatuh Tempo</label>
                                            <input type="date" :name="`receivables[${i}][due_date]`" x-model="row.due_date" class="input text-xs">
                                        </div>
                                        <div class="md:col-span-3">
                                            <label class="label">Nominal (Rp)</label>
                                            <input type="number" step="0.01" min="0" :name="`receivables[${i}][amount]`" x-model="row.amount" class="input num text-xs">
                                        </div>
                                        <div class="md:col-span-1">
                                            <button type="button" @click="receivables.splice(i, 1)" class="btn btn-ghost btn-sm w-full text-red-600">&times;</button>
                                        </div>
                                    </div>
                                </template>
                                <p class="text-xs text-slate-500" x-show="receivables.length === 0">Tidak ada piutang usaha awal.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Auto-Balancing Preview Card --}}
            <div>
                <div class="card sticky top-24">
                    <div class="card-header"><h3 class="card-title">Auto-Balancing Preview</h3></div>
                    <div class="card-body space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Kas, Bank &amp; Aset Lain</span>
                            <span class="num font-semibold" x-text="rp(totalAssetsOther)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Persediaan Barang Awal</span>
                            <span class="num font-semibold" x-text="rp(totalInventory)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Piutang Usaha Awal</span>
                            <span class="num font-semibold" x-text="rp(totalReceivable)"></span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-gunmetal">
                            <span>Total Aset (Debit)</span>
                            <span class="num text-teal-700" x-text="rp(totalAssets)"></span>
                        </div>

                        <div class="flex justify-between pt-2">
                            <span class="text-slate-600">Total Utang Awal (Kredit)</span>
                            <span class="num font-semibold text-orange-700" x-text="rp(totalPayable)"></span>
                        </div>

                        <div class="rounded-lg border border-teal-200 bg-teal-50/70 p-3 mt-2">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-teal-800">Modal Awal Penyeimbang (3-1100)</div>
                            <div class="mt-1 font-mono text-xl font-black" :class="balancingEquity < 0 ? 'text-red-600' : 'text-teal-800'" x-text="rp(balancingEquity)"></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">= Total Aset − Total Utang Awal</div>
                        </div>

                        <div class="space-y-2 pt-3 border-t border-slate-200">
                            <button type="submit" formaction="{{ route('opening-balances.draft') }}" class="btn btn-secondary w-full" id="btn-save-ob-draft">
                                Simpan Draft
                            </button>
                            <button type="submit"
                                    formaction="{{ route('opening-balances.lock') }}"
                                    onclick="return confirm('Finalisasi & Kunci Saldo Awal? Setelah dikunci, batch persediaan awal & jurnal pembuka (OB) dibuat dan saldo awal tidak dapat diubah lagi.');"
                                    class="btn btn-primary w-full" id="btn-lock-ob">
                                Finalisasi &amp; Kunci
                            </button>
                        </div>
                        <p class="hint">Draft tidak membuat batch maupun jurnal. Finalisasi membuat Jurnal Pembuka <span class="font-mono">OB</span> seimbang secara otomatis.</p>
                    </div>
                </div>
            </div>
        </form>

        <script>
            function openingBalanceWizard(assets, inventories, payables, receivables) {
                return {
                    tab: 'assets',
                    assets: assets || [],
                    inventories: inventories || [],
                    payables: payables || [],
                    receivables: receivables || [],
                    addAsset() { this.assets.push({ account_id: '', amount: '', notes: '' }); },
                    addInventory() { this.inventories.push({ product_id: '', qty: '', unit_cost: '', notes: '' }); },
                    addPayable() { this.payables.push({ supplier_id: '', reference_number: '', due_date: '', amount: '', notes: '' }); },
                    addReceivable() { this.receivables.push({ counterparty_name: '', reference_number: '', due_date: '', amount: '', notes: '' }); },
                    get totalAssetsOther() { return this.assets.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0); },
                    get totalInventory() { return this.inventories.reduce((s, r) => s + ((parseFloat(r.qty) || 0) * (parseFloat(r.unit_cost) || 0)), 0); },
                    get totalReceivable() { return this.receivables.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0); },
                    get totalAssets() { return this.totalAssetsOther + this.totalInventory + this.totalReceivable; },
                    get totalPayable() { return this.payables.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0); },
                    get balancingEquity() { return this.totalAssets - this.totalPayable; },
                    rp(v) {
                        const num = Math.round(Number(v) || 0);
                        return (num < 0 ? '-Rp ' : 'Rp ') + Math.abs(num).toLocaleString('id-ID');
                    }
                };
            }
        </script>
    @else
        {{-- MODE ARSIP READ-ONLY & PELUNASAN UTANG/PIUTANG AWAL --}}
        @php
            $lockedAssets = $items->whereIn('item_type', ['cash_bank', 'other_asset']);
            $lockedInventories = $items->where('item_type', 'inventory');
            $lockedPayables = $items->where('item_type', 'payable');
            $lockedReceivables = $items->where('item_type', 'receivable');
            $sumAssets = round((float) $lockedAssets->sum('amount') + (float) $lockedInventories->sum('amount') + (float) $lockedReceivables->sum('amount'), 2);
            $sumPayables = round((float) $lockedPayables->sum('amount'), 2);
            $balancingModal = round($sumAssets - $sumPayables, 2);
        @endphp

        <div class="mb-6 rounded-lg border border-teal-200 bg-teal-50 px-5 py-4 text-sm text-teal-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="badge badge-teal mr-2">Terkunci (Read-Only)</span>
                    <strong>{{ $lockReason }}</strong>
                </div>
                @if ($openingJournal)
                    <span class="font-mono text-xs font-bold">{{ $openingJournal->journal_number }}</span>
                @endif
            </div>
        </div>

        <div x-data="{
            settleOpen: false,
            settleTitle: '',
            settleAction: '',
            settleMax: 0,
            settleAmount: 0,
            settleDate: '{{ today()->toDateString() }}',
            settleNotes: '',
            openSettle(id, title, remaining) {
                this.settleTitle = title;
                this.settleAction = '{{ url('opening-balances') }}/' + id + '/settle';
                this.settleMax = remaining;
                this.settleAmount = remaining;
                this.settleDate = '{{ today()->toDateString() }}';
                this.settleNotes = '';
                this.settleOpen = true;
            }
        }" class="space-y-6">
            @if ($items->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="kpi">
                        <div class="kpi-label">Total Aset Awal</div>
                        <div class="kpi-value text-teal-700">{{ rp($sumAssets) }}</div>
                        <div class="kpi-foot">Kas/Bank + Persediaan + Piutang</div>
                    </div>
                    <div class="kpi">
                        <div class="kpi-label">Total Utang Awal</div>
                        <div class="kpi-value text-orange-600">{{ rp($sumPayables) }}</div>
                        <div class="kpi-foot">Sisa belum lunas: {{ rp($lockedPayables->sum(fn ($i) => $i->remainingAmount())) }}</div>
                    </div>
                    <div class="kpi">
                        <div class="kpi-label">Total Piutang Awal</div>
                        <div class="kpi-value text-sky-700">{{ rp($lockedReceivables->sum('amount')) }}</div>
                        <div class="kpi-foot">Sisa belum diterima: {{ rp($lockedReceivables->sum(fn ($i) => $i->remainingAmount())) }}</div>
                    </div>
                    <div class="kpi">
                        <div class="kpi-label">Modal Awal Penyeimbang</div>
                        <div class="kpi-value">{{ rp($balancingModal) }}</div>
                        <div class="kpi-foot">Cut-off {{ \Carbon\Carbon::parse($cutoffDate)->format('d/m/Y') }}</div>
                    </div>
                </div>

                {{-- Daftar Utang Awal & Aksi Pelunasan --}}
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Daftar Utang Usaha Awal &amp; Pelunasan</h3></div>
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
                                    <th class="text-center">Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lockedPayables as $item)
                                    @php $rem = $item->remainingAmount(); @endphp
                                    <tr>
                                        <td class="font-bold">{{ $item->supplier?->name ?? '-' }}</td>
                                        <td class="font-mono text-xs">{{ $item->reference_number ?: '—' }}</td>
                                        <td>{{ $item->due_date ? $item->due_date->format('d/m/Y') : '—' }}</td>
                                        <td class="num">{{ rp($item->amount) }}</td>
                                        <td class="num text-emerald-700">{{ rp($item->paid_amount) }}</td>
                                        <td class="num font-bold {{ $rem > 0 ? 'text-orange-600' : 'text-slate-400' }}">{{ rp($rem) }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $item->isSettled() ? 'badge-green' : ((float) $item->paid_amount > 0 ? 'badge-orange' : 'badge-red') }}">{{ $item->paymentStatusLabel() }}</span>
                                        </td>
                                        <td class="text-right">
                                            @if ($rem > 0)
                                                <button type="button"
                                                        @click="openSettle({{ $item->id }}, @js('Bayar Utang Awal · ' . ($item->supplier?->name ?? 'Supplier')), {{ $rem }})"
                                                        class="btn btn-primary btn-sm">
                                                    Bayar / Lunasi
                                                </button>
                                            @else
                                                <span class="text-xs text-slate-400">Lunas</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="py-6 text-center text-slate-500">Tidak ada utang usaha awal.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Daftar Piutang Awal & Aksi Penerimaan --}}
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Daftar Piutang Usaha Awal &amp; Penerimaan</h3></div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Pelanggan</th>
                                    <th>No. Nota Lama</th>
                                    <th>Jatuh Tempo</th>
                                    <th class="text-right">Nominal Awal</th>
                                    <th class="text-right">Sudah Diterima</th>
                                    <th class="text-right">Sisa Piutang</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lockedReceivables as $item)
                                    @php $rem = $item->remainingAmount(); @endphp
                                    <tr>
                                        <td class="font-bold">{{ $item->counterparty_name }}</td>
                                        <td class="font-mono text-xs">{{ $item->reference_number ?: '—' }}</td>
                                        <td>{{ $item->due_date ? $item->due_date->format('d/m/Y') : '—' }}</td>
                                        <td class="num">{{ rp($item->amount) }}</td>
                                        <td class="num text-emerald-700">{{ rp($item->paid_amount) }}</td>
                                        <td class="num font-bold {{ $rem > 0 ? 'text-sky-700' : 'text-slate-400' }}">{{ rp($rem) }}</td>
                                        <td class="text-center">
                                            <span class="badge {{ $item->isSettled() ? 'badge-green' : ((float) $item->paid_amount > 0 ? 'badge-orange' : 'badge-blue') }}">{{ $item->paymentStatusLabel() }}</span>
                                        </td>
                                        <td class="text-right">
                                            @if ($rem > 0)
                                                <button type="button"
                                                        @click="openSettle({{ $item->id }}, @js('Terima Piutang Awal · ' . $item->counterparty_name), {{ $rem }})"
                                                        class="btn btn-primary btn-sm">
                                                    Terima Pembayaran
                                                </button>
                                            @else
                                                <span class="text-xs text-slate-400">Lunas</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="py-6 text-center text-slate-500">Tidak ada piutang usaha awal.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Arsip Kas/Bank/Aset & Persediaan Awal --}}
                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">Arsip Kas, Bank &amp; Aset Lain</h3></div>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Akun</th><th class="text-right">Nominal</th></tr></thead>
                                <tbody>
                                    @forelse ($lockedAssets as $a)
                                        <tr>
                                            <td><span class="font-mono text-xs text-slate-500 mr-1">{{ $a->account?->code }}</span> <strong>{{ $a->account?->name }}</strong></td>
                                            <td class="num font-bold">{{ rp($a->amount) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2" class="py-6 text-center text-slate-500">Tidak ada data.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h3 class="card-title">Arsip Persediaan Awal</h3></div>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Produk</th><th class="text-right">Qty</th><th class="text-right">HPP</th><th class="text-right">Total</th></tr></thead>
                                <tbody>
                                    @forelse ($lockedInventories as $inv)
                                        <tr>
                                            <td>
                                                <div class="font-semibold">{{ $inv->product?->name }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">{{ $inv->product?->sku }} @if ($inv->productBatch) · {{ $inv->productBatch->batch_sku }} @endif</div>
                                            </td>
                                            <td class="num">{{ num($inv->qty, 0) }} {{ $inv->product?->baseUnit?->name }}</td>
                                            <td class="num">{{ rp($inv->unit_cost) }}</td>
                                            <td class="num font-bold">{{ rp($inv->amount) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="py-6 text-center text-slate-500">Tidak ada data.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-body py-10 text-center text-slate-500">
                        Belum ada dokumen Saldo Awal yang disimpan sebelum transaksi operasional dimulai.
                    </div>
                </div>
            @endif

            {{-- Modal Pelunasan Utang / Penerimaan Piutang Awal --}}
            <div x-cloak x-show="settleOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="settleOpen = false">
                <div class="w-full max-w-md rounded-lg border border-slate-200 bg-white shadow-xl" @click.outside="settleOpen = false">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gunmetal" x-text="settleTitle"></h3>
                        <button type="button" @click="settleOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                    </div>
                    <form method="POST" :action="settleAction" class="space-y-4 p-5">
                        @csrf
                        <div>
                            <label class="label">Tanggal Transaksi <span class="text-red-500">*</span></label>
                            <input type="date" name="settlement_date" x-model="settleDate" max="{{ today()->toDateString() }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">Akun Kas / Bank <span class="text-red-500">*</span></label>
                            <select name="account_id" class="input" required>
                                @foreach ($cashAccounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Nominal (Rp) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" min="0.01" :max="settleMax" name="amount" x-model="settleAmount" class="input num" required>
                            <p class="hint">Sisa tagihan: <strong class="font-mono" x-text="'Rp ' + Math.round(settleMax).toLocaleString('id-ID')"></strong> (mendukung cicil maupun lunas).</p>
                        </div>
                        <div>
                            <label class="label">Keterangan</label>
                            <input type="text" name="notes" x-model="settleNotes" maxlength="255" class="input" placeholder="Opsional">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="settleOpen = false" class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan &amp; Posting Jurnal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</x-app-layout>

