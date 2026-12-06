<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3 w-full">
            <div>
                <h2 class="page-title">Input Jurnal Umum Manual</h2>
                <p class="page-subtitle">Catat jurnal penyesuaian atau koreksi manual. Total Debit wajib sama dengan Total Kredit.</p>
            </div>
            <a href="{{ route('reports.journals') }}" class="btn btn-secondary">Kembali ke Jurnal Umum</a>
        </div>
    </x-slot>

    @php
        $initialLines = old('lines', [
            ['account_id' => '', 'debit' => '', 'credit' => '', 'memo' => ''],
            ['account_id' => '', 'debit' => '', 'credit' => '', 'memo' => ''],
        ]);
    @endphp

    <div class="card max-w-5xl" x-data="{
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
            return 'Rp ' + Math.round(val).toLocaleString('id-ID');
        }
    }">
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
</x-app-layout>

