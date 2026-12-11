<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="page-title">Input Jurnal Umum</h2>
                <p class="page-subtitle">Gunakan Mode Template Cepat untuk transaksi rutin atau Mode Manual untuk jurnal penyesuaian bebas.</p>
            </div>
            <a href="{{ route('reports.journals') }}" class="btn btn-secondary">Kembali ke Jurnal Umum</a>
        </div>
    </x-slot>

    @php
        $initialLines = old('lines', [
            ['account_id' => '', 'debit' => '', 'credit' => '', 'memo' => ''],
            ['account_id' => '', 'debit' => '', 'credit' => '', 'memo' => ''],
        ]);
        $initialMode = old('template_type') ? 'template' : (old('lines') ? 'manual' : 'template');
        $initialTemplate = old('template_type', 'expense');
        $priveAccountId = $equityAccounts->firstWhere('code', \App\Support\Accounts::PRIVE)?->id;
        $modalAccountId = $equityAccounts->firstWhere('code', \App\Support\Accounts::MODAL)?->id;
    @endphp

    <div class="max-w-5xl space-y-5" x-data="{
        mode: '{{ $initialMode }}',
        templateType: '{{ $initialTemplate }}',
        amount: '{{ old('amount', '') }}',
        lines: @js(array_values($initialLines)),
        addLine() {
            this.lines.push({ account_id: '', debit: '', credit: '', memo: '' });
        },
        removeLine(index) {
            if (this.lines.length > 2) {
                this.lines.splice(index, 1);
            }
        },
        onDebitInput(line) {
            if (parseFloat(line.debit) > 0) {
                line.credit = '';
            }
        },
        onCreditInput(line) {
            if (parseFloat(line.credit) > 0) {
                line.debit = '';
            }
        },
        get totalDebit() {
            return this.lines.reduce((sum, l) => sum + (parseFloat(l.debit) || 0), 0);
        },
        get totalCredit() {
            return this.lines.reduce((sum, l) => sum + (parseFloat(l.credit) || 0), 0);
        },
        get diff() {
            return Math.abs(this.totalDebit - this.totalCredit);
        },
        get isBalanced() {
            return this.totalDebit > 0 && this.diff < 0.005;
        },
        rp(val) {
            return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
        }
    }">
        {{-- Toggle Mode Template Cepat vs Mode Manual --}}
        <div class="inline-flex flex-wrap gap-1 rounded-lg border border-slate-200 bg-white p-1 shadow-sm">
            <button type="button" @click="mode = 'template'"
                    :class="mode === 'template' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 hover:text-gunmetal'"
                    class="rounded-md px-4 py-2 text-xs font-bold uppercase tracking-wider transition">
                Mode Template Cepat
            </button>
            <button type="button" @click="mode = 'manual'"
                    :class="mode === 'manual' ? 'bg-gunmetal text-white shadow-sm' : 'text-slate-600 hover:text-gunmetal'"
                    class="rounded-md px-4 py-2 text-xs font-bold uppercase tracking-wider transition">
                Mode Manual (Debit / Kredit)
            </button>
        </div>

        {{-- MODE TEMPLATE CEPAT --}}
        <div class="card" x-show="mode === 'template'">
            <div class="card-header bg-slate-50">
                <h3 class="card-title">Pilih Template Transaksi Cepat</h3>
            </div>
            <form method="POST" action="{{ route('journals.store') }}">
                @csrf
                <input type="hidden" name="template_type" :value="templateType">

                <div class="card-body space-y-6">
                    {{-- 4 Kartu Template --}}
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <button type="button" @click="templateType = 'expense'"
                                :class="templateType === 'expense' ? 'border-teal-600 bg-teal-50/70 ring-1 ring-teal-600' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="rounded-lg border p-3.5 text-left transition">
                            <div class="text-xs font-bold uppercase tracking-wider text-teal-700">1. Beban Operasional</div>
                            <div class="mt-1 text-[11px] text-slate-500">Dr. Beban / Cr. Kas-Bank</div>
                        </button>
                        <button type="button" @click="templateType = 'transfer'"
                                :class="templateType === 'transfer' ? 'border-teal-600 bg-teal-50/70 ring-1 ring-teal-600' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="rounded-lg border p-3.5 text-left transition">
                            <div class="text-xs font-bold uppercase tracking-wider text-sky-700">2. Transfer Kas/Bank</div>
                            <div class="mt-1 text-[11px] text-slate-500">Dr. Tujuan / Cr. Asal</div>
                        </button>
                        <button type="button" @click="templateType = 'capital'"
                                :class="templateType === 'capital' ? 'border-teal-600 bg-teal-50/70 ring-1 ring-teal-600' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="rounded-lg border p-3.5 text-left transition">
                            <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">3. Setor Modal</div>
                            <div class="mt-1 text-[11px] text-slate-500">Dr. Kas-Bank / Cr. Modal</div>
                        </button>
                        <button type="button" @click="templateType = 'drawing'"
                                :class="templateType === 'drawing' ? 'border-teal-600 bg-teal-50/70 ring-1 ring-teal-600' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="rounded-lg border p-3.5 text-left transition">
                            <div class="text-xs font-bold uppercase tracking-wider text-orange-700">4. Prive Pemilik</div>
                            <div class="mt-1 text-[11px] text-slate-500">Dr. Prive / Cr. Kas-Bank</div>
                        </button>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label">Tanggal Jurnal <span class="text-red-500">*</span></label>
                            <input type="date" name="journal_date" max="{{ today()->toDateString() }}" value="{{ old('journal_date', today()->toDateString()) }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">Nominal (Rp) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" x-model="amount" class="input num" required placeholder="0">
                        </div>

                        {{-- Fields Template 1: Beban Operasional --}}
                        <template x-if="templateType === 'expense'">
                            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="label">Akun Beban (Debit) <span class="text-red-500">*</span></label>
                                    <select name="expense_account_id" class="input" required>
                                        <option value="">-- Pilih Akun Beban --</option>
                                        @foreach ($expenseAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected(old('expense_account_id') == $acc->id || (!old('expense_account_id') && $acc->code === \App\Support\Accounts::BEBAN_OPERASIONAL))>
                                                {{ $acc->code }} — {{ $acc->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label">Dibayar dari Akun Kas/Bank (Kredit) <span class="text-red-500">*</span></label>
                                    <select name="cash_account_id" class="input" required>
                                        @foreach ($cashAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected(old('cash_account_id') == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>

                        {{-- Fields Template 2: Transfer Antar Kas/Bank --}}
                        <template x-if="templateType === 'transfer'">
                            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="label">Dari Akun Kas/Bank (Kredit) <span class="text-red-500">*</span></label>
                                    <select name="from_account_id" class="input" required>
                                        @foreach ($cashAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected(old('from_account_id') == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label">Ke Akun Kas/Bank Tujuan (Debit) <span class="text-red-500">*</span></label>
                                    <select name="to_account_id" class="input" required>
                                        @foreach ($cashAccounts as $idx => $acc)
                                            <option value="{{ $acc->id }}" @selected(old('to_account_id') == $acc->id || (!old('to_account_id') && $idx === 1))>{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>

                        {{-- Fields Template 3: Setor Modal --}}
                        <template x-if="templateType === 'capital'">
                            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="label">Masuk ke Akun Kas/Bank (Debit) <span class="text-red-500">*</span></label>
                                    <select name="cash_account_id" class="input" required>
                                        @foreach ($cashAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected(old('cash_account_id') == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label">Akun Modal / Ekuitas (Kredit) <span class="text-red-500">*</span></label>
                                    <select name="equity_account_id" class="input" required>
                                        @foreach ($equityAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected(old('equity_account_id', $modalAccountId) == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>

                        {{-- Fields Template 4: Prive --}}
                        <template x-if="templateType === 'drawing'">
                            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="label">Akun Prive / Ekuitas (Debit) <span class="text-red-500">*</span></label>
                                    <select name="equity_account_id" class="input" required>
                                        @foreach ($equityAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected(old('equity_account_id', $priveAccountId) == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label">Diambil dari Kas/Bank (Kredit) <span class="text-red-500">*</span></label>
                                    <select name="cash_account_id" class="input" required>
                                        @foreach ($cashAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected(old('cash_account_id') == $acc->id)>{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>

                        <div class="md:col-span-2">
                            <label class="label">Keterangan / Deskripsi <span class="text-red-500">*</span></label>
                            <input type="text" name="description" maxlength="255" value="{{ old('description') }}" class="input" required placeholder="Contoh: Bayar tagihan listrik & internet toko bulan Desember">
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-200 bg-slate-50 px-5 py-3.5 flex justify-end gap-3 rounded-b-lg">
                    <a href="{{ route('reports.journals') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Posting Jurnal Template</button>
                </div>
            </form>
        </div>

        {{-- MODE MANUAL (EKSISTING) --}}
        <div class="card" x-show="mode === 'manual'" x-cloak>
            <form method="POST" action="{{ route('journals.store') }}">
                @csrf
                <div class="card-body space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="label" for="journal_date">Tanggal Jurnal <span class="text-red-500">*</span></label>
                            <input id="journal_date" type="date" name="journal_date" max="{{ today()->toDateString() }}" value="{{ old('journal_date', today()->toDateString()) }}" class="input" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="label" for="description">Keterangan / Deskripsi Jurnal <span class="text-red-500">*</span></label>
                            <input id="description" type="text" name="description" maxlength="255" value="{{ old('description') }}" class="input" required placeholder="Contoh: Penyesuaian beban listrik bulan berjalan">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-sm font-bold uppercase tracking-wider text-gunmetal">Baris Jurnal</h3>
                            <button type="button" @click="addLine()" class="btn btn-sm btn-secondary">+ Tambah Baris</button>
                        </div>

                        <div class="table-wrap border border-slate-200 rounded-lg">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th class="w-1/3">Akun</th>
                                        <th class="w-1/6 text-right">Debit (Rp)</th>
                                        <th class="w-1/6 text-right">Kredit (Rp)</th>
                                        <th>Memo (Opsional)</th>
                                        <th class="w-16 text-center">Hapus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(line, index) in lines" :key="index">
                                        <tr>
                                            <td>
                                                <select :name="'lines[' + index + '][account_id]'" x-model="line.account_id" class="input text-xs" required>
                                                    <option value="">-- Pilih Akun Aktif --</option>
                                                    @foreach($accounts as $acc)
                                                        <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }} ({{ $acc->typeLabel() }})</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" :name="'lines[' + index + '][debit]'" x-model="line.debit" @input="onDebitInput(line)" class="input num text-xs" placeholder="0">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" :name="'lines[' + index + '][credit]'" x-model="line.credit" @input="onCreditInput(line)" class="input num text-xs" placeholder="0">
                                            </td>
                                            <td>
                                                <input type="text" maxlength="255" :name="'lines[' + index + '][memo]'" x-model="line.memo" class="input text-xs" placeholder="Keterangan baris">
                                            </td>
                                            <td class="text-center">
                                                <button type="button" @click="removeLine(index)" :disabled="lines.length <= 2" class="text-red-600 hover:text-red-800 disabled:text-slate-300 font-bold text-base" title="Hapus baris">&times;</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td class="text-right text-xs uppercase tracking-wider text-slate-600">Total</td>
                                        <td class="num text-teal-700" x-text="rp(totalDebit)"></td>
                                        <td class="num text-orange-700" x-text="rp(totalCredit)"></td>
                                        <td colspan="2">
                                            <div class="flex items-center justify-between gap-2 text-xs">
                                                <span class="text-slate-500">Selisih: <strong class="font-mono" x-text="rp(diff)"></strong></span>
                                                <span x-show="isBalanced" class="badge badge-green">Seimbang (Balanced)</span>
                                                <span x-show="!isBalanced" class="badge badge-red">Tidak Balanced</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-200 bg-slate-50 px-5 py-3.5 flex justify-end gap-3 rounded-b-lg">
                    <a href="{{ route('reports.journals') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" :disabled="!isBalanced" class="btn btn-primary">Posting Jurnal Manual</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
