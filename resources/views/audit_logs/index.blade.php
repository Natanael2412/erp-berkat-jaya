<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="page-title">Log Aktivitas (Audit Trail)</h2>
            <p class="page-subtitle">Jejak lengkap seluruh perubahan data master, transaksi operasional, dan aksi kritis sistem.</p>
        </div>
    </x-slot>

    <div class="card mb-6" x-data="{
        diffOpen: false,
        selected: null,
        openDiff(payload) {
            this.selected = payload;
            this.diffOpen = true;
        },
        allKeys(oldObj, newObj) {
            const set = new Set([
                ...Object.keys(oldObj || {}),
                ...Object.keys(newObj || {}),
            ]);
            return Array.from(set);
        },
        fmt(val) {
            if (val === null || val === undefined || val === '') return '—';
            if (typeof val === 'boolean') return val ? 'Ya' : 'Tidak';
            if (typeof val === 'object') return JSON.stringify(val);
            return String(val);
        }
    }">
        <div class="card-header bg-slate-50">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                <div>
                    <label class="label">Pengguna</label>
                    <select name="user_id" class="input text-xs">
                        <option value="">Semua User</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }} ({{ $u->roleLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Modul / Entitas</label>
                    <select name="module" class="input text-xs">
                        <option value="">Semua Modul</option>
                        @foreach($modules as $fqcn => $label)
                            <option value="{{ $fqcn }}" @selected(request('module') === $fqcn)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Aksi</label>
                    <select name="action" class="input text-xs">
                        <option value="">Semua Aksi</option>
                        @foreach($actions as $code => $label)
                            <option value="{{ $code }}" @selected(request('action') === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Mulai Tanggal</label>
                    <input type="date" name="from" value="{{ $from }}" class="input text-xs">
                </div>
                <div>
                    <label class="label">Sampai Tanggal</label>
                    <input type="date" name="to" value="{{ $to }}" class="input text-xs">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-dark btn-sm flex-1">Filter</button>
                    <a href="{{ route('audit-logs.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-wrap table-wrap-sticky">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Modul</th>
                        <th>Aksi</th>
                        <th>Keterangan</th>
                        <th class="text-right">Detail Diff</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $badgeClass = match($log->action) {
                                'created' => 'badge-green',
                                'updated', 'price_changed', 'convert_settlement' => 'badge-blue',
                                'deleted', 'voided', 'write_off' => 'badge-red',
                                'locked', 'settled', 'confirm_replacement' => 'badge-teal',
                                'upload_proof' => 'badge-orange',
                                default => 'badge-gray',
                            };
                            $hasDiff = !empty($log->old_values) || !empty($log->new_values);
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-600">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="text-sm font-semibold text-gunmetal">{{ $log->user?->name ?? 'Sistem / CLI' }}</div>
                                @if($log->ip_address)
                                    <div class="font-mono text-[10px] text-slate-400">{{ $log->ip_address }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-gray">{{ $log->moduleLabel() }}</span>
                                <span class="ml-1 font-mono text-[11px] text-slate-400">#{{ $log->auditable_id }}</span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge {{ $badgeClass }}">{{ $log->actionLabel() }}</span>
                            </td>
                            <td class="text-sm text-slate-700">{{ $log->description ?: '—' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if($hasDiff)
                                    <button type="button"
                                            @click="openDiff(@js([
                                                'time' => $log->created_at?->format('d/m/Y H:i:s'),
                                                'user' => $log->user?->name ?? 'Sistem / CLI',
                                                'module' => $log->moduleLabel() . ' #' . $log->auditable_id,
                                                'action' => $log->actionLabel(),
                                                'description' => $log->description,
                                                'old_values' => $log->old_values ?? [],
                                                'new_values' => $log->new_values ?? [],
                                            ]))"
                                            class="btn btn-secondary btn-sm">
                                        Lihat Diff
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500">Belum ada catatan aktivitas yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $logs->links() }}</div>
        @endif

        {{-- Modal Detail Diff Nilai Lama vs Nilai Baru --}}
        <div x-cloak x-show="diffOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="diffOpen = false">
            <div class="w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl" @click.outside="diffOpen = false">
                <template x-if="selected">
                    <div>
                        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3.5">
                            <div>
                                <h3 class="text-sm font-bold uppercase tracking-wider text-gunmetal">
                                    Detail Perubahan · <span class="text-teal-700" x-text="selected.module"></span>
                                </h3>
                                <p class="text-xs text-slate-500">
                                    <span x-text="selected.action"></span> oleh <strong x-text="selected.user"></strong> · <span class="font-mono" x-text="selected.time"></span>
                                </p>
                            </div>
                            <button type="button" @click="diffOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                        </div>

                        <div class="p-5 space-y-4">
                            <div class="rounded-md bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700" x-show="selected.description" x-text="selected.description"></div>

                            <div class="table-wrap border border-slate-200 rounded-lg">
                                <table class="table text-xs">
                                    <thead>
                                        <tr>
                                            <th class="w-1/4">Field</th>
                                            <th class="w-3/8 bg-red-50/70 text-red-700">Nilai Lama</th>
                                            <th class="w-3/8 bg-emerald-50/70 text-emerald-700">Nilai Baru</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="key in allKeys(selected.old_values, selected.new_values)" :key="key">
                                            <tr>
                                                <td class="font-mono font-bold text-slate-700" x-text="key"></td>
                                                <td class="font-mono text-red-700 bg-red-50/30 break-all" x-text="fmt(selected.old_values[key])"></td>
                                                <td class="font-mono text-emerald-700 bg-emerald-50/30 break-all" x-text="fmt(selected.new_values[key])"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="sticky bottom-0 flex justify-end border-t border-slate-200 bg-slate-50 px-5 py-3">
                            <button type="button" @click="diffOpen = false" class="btn btn-secondary btn-sm">Tutup</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-app-layout>

