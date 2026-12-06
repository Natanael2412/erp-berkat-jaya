<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Akuntansi · Bagan Akun (COA)</h2>
        <p class="page-subtitle">Kelola daftar akun buku besar. Akun sistem bawaan terlindungi dari penghapusan atau perubahan struktur.</p>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Tambah / Edit Akun -->
        <div class="lg:col-span-1">
            <div class="card" x-data="{
                isEdit: false,
                isSystem: false,
                hasLines: false,
                code: '',
                name: '',
                type: 'expense',
                normal_balance: 'debit',
                is_cash: false,
                is_active: true,
                initEdit(acc) {
                    this.isEdit = true;
                    this.isSystem = !!acc.is_system;
                    this.hasLines = !!acc.has_lines;
                    this.code = acc.code;
                    this.name = acc.name;
                    this.type = acc.type;
                    this.normal_balance = acc.normal_balance;
                    this.is_cash = !!acc.is_cash;
                    this.is_active = !!acc.is_active;
                    $refs.form.action = '/accounts/' + acc.id;
                    $refs.method.value = 'PUT';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
                resetForm() {
                    this.isEdit = false;
                    this.isSystem = false;
                    this.hasLines = false;
                    this.code = '';
                    this.name = '';
                    this.type = 'expense';
                    this.normal_balance = 'debit';
                    this.is_cash = false;
                    this.is_active = true;
                    $refs.form.action = '{{ route('accounts.store') }}';
                    $refs.method.value = 'POST';
                }
            }">
                <div class="card-header flex justify-between items-center">
                    <h3 class="card-title" x-text="isEdit ? 'Edit Akun' : 'Tambah Akun Baru'"></h3>
                    <button x-show="isEdit" @click="resetForm()" type="button" class="text-xs text-slate-500 hover:text-red-500 font-bold uppercase tracking-wider" x-cloak>Batal Edit</button>
                </div>
                <div class="card-body">
                    <form x-ref="form" action="{{ route('accounts.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_method" value="POST" x-ref="method">

                        <div>
                            <label class="label" for="acc_code">Kode Akun <span class="text-red-500">*</span></label>
                            <input id="acc_code" type="text" name="code" x-model="code" :disabled="isSystem || hasLines" maxlength="10" class="input font-mono" required placeholder="Contoh: 6-1200">
                            @error('code') <p class="input-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="label" for="acc_name">Nama Akun <span class="text-red-500">*</span></label>
                            <input id="acc_name" type="text" name="name" x-model="name" maxlength="100" class="input" required placeholder="Contoh: Beban Promosi">
                            @error('name') <p class="input-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="label" for="acc_type">Tipe Akun <span class="text-red-500">*</span></label>
                            <select id="acc_type" name="type" x-model="type" :disabled="isSystem || hasLines" class="input" required>
                                @foreach(\App\Models\Account::TYPES as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type') <p class="input-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="label" for="acc_normal">Saldo Normal <span class="text-red-500">*</span></label>
                            <select id="acc_normal" name="normal_balance" x-model="normal_balance" :disabled="isSystem || hasLines" class="input" required>
                                <option value="debit">Debit</option>
                                <option value="credit">Kredit</option>
                            </select>
                            @error('normal_balance') <p class="input-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="hidden" name="is_cash" value="0" :disabled="isSystem">
                                <input type="checkbox" name="is_cash" value="1" x-model="is_cash" :disabled="isSystem" class="rounded border-slate-300 text-teal-600 focus:ring-teal-600 mt-0.5">
                                <span class="text-sm">
                                    <strong class="font-semibold text-slate-800">Akun Kas / Bank</strong>
                                    <span class="block text-xs text-slate-500">Muncul sebagai pilihan sumber pembayaran utang supplier.</span>
                                </span>
                            </label>
                        </div>

                        <template x-if="isEdit && !isSystem">
                            <div class="pt-1 border-t border-slate-200">
                                <label class="flex items-start gap-2.5 cursor-pointer">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" x-model="is_active" class="rounded border-slate-300 text-teal-600 focus:ring-teal-600 mt-0.5">
                                    <span class="text-sm">
                                        <strong class="font-semibold text-slate-800">Akun Aktif</strong>
                                        <span class="block text-xs text-slate-500">Akun nonaktif tidak muncul di form input transaksi/jurnal baru.</span>
                                    </span>
                                </label>
                            </div>
                        </template>

                        <div x-show="isSystem" x-cloak class="rounded bg-teal-50 border border-teal-200 p-3 text-xs text-teal-800">
                            Akun sistem bawaan: hanya nama akun yang dapat diubah; kode, tipe, dan status aktif terkunci.
                        </div>

                        <div x-show="!isSystem && hasLines" x-cloak class="rounded bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800">
                            Akun ini sudah memiliki histori jurnal. Kode, tipe, dan saldo normal dikunci agar laporan tetap konsisten.
                        </div>

                        <button type="submit" class="btn w-full" :class="isEdit ? 'btn-warning' : 'btn-primary'" x-text="isEdit ? 'Simpan Perubahan' : 'Tambah Akun'"></button>
                    </form>
                </div>

                <!-- Helper Data for Alpine -->
                <div class="hidden">
                    @foreach($accounts as $account)
                        <button type="button" id="edit-acc-{{ $account->id }}" @click="initEdit({{ json_encode([
                            'id' => $account->id,
                            'code' => $account->code,
                            'name' => $account->name,
                            'type' => $account->type,
                            'normal_balance' => $account->normal_balance,
                            'is_cash' => (bool) $account->is_cash,
                            'is_active' => (bool) $account->is_active,
                            'is_system' => $account->isSystemAccount(),
                            'has_lines' => $account->lines_count > 0,
                        ]) }})"></button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Akun -->
        <div class="lg:col-span-2">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Daftar Bagan Akun</h3>
                    <span class="badge badge-gray">{{ $accounts->count() }} Akun</span>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Akun</th>
                                <th>Tipe</th>
                                <th>Saldo Normal</th>
                                <th class="text-center">Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($accounts as $account)
                                <tr class="{{ !$account->is_active ? 'opacity-60 bg-slate-50' : '' }}">
                                    <td class="font-mono font-bold text-teal-700">{{ $account->code }}</td>
                                    <td>
                                        <div class="font-bold text-gunmetal">{{ $account->name }}</div>
                                        <div class="mt-0.5 flex flex-wrap gap-1">
                                            @if($account->isSystemAccount())
                                                <span class="badge badge-teal">Sistem</span>
                                            @endif
                                            @if($account->is_cash)
                                                <span class="badge badge-blue">Kas/Bank</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $account->typeLabel() }}</td>
                                    <td class="uppercase text-xs font-semibold text-slate-600">{{ $account->normal_balance }}</td>
                                    <td class="text-center">
                                        @if($account->is_active)
                                            <span class="badge badge-green">Aktif</span>
                                        @else
                                            <span class="badge badge-red">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <button type="button" onclick="document.getElementById('edit-acc-{{ $account->id }}').click()" class="text-sm font-semibold text-orange-600 hover:text-orange-800">Edit</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

