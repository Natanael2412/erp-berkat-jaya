<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="page-title">Riwayat Penjualan</h2>
                <p class="page-subtitle">Daftar transaksi penjualan POS beserta rekonsiliasi bukti Transfer &amp; QRIS.</p>
            </div>
        </div>
    </x-slot>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="kpi">
            <div class="kpi-label">Total Transaksi Selesai</div>
            <div class="kpi-value text-teal-600">{{ number_format($summaryCount, 0, ',', '.') }}</div>
            <div class="kpi-foot">Periode: {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Total Pendapatan (Gross)</div>
            <div class="kpi-value text-emerald-600">Rp {{ number_format($summaryTotal, 0, ',', '.') }}</div>
            <div class="kpi-foot">Dari transaksi status Selesai</div>
        </div>
        <div class="kpi {{ ($missingProofCount ?? 0) > 0 ? 'border-amber-300 bg-amber-50/40' : '' }}">
            <div class="kpi-label">TF/QRIS Belum Ada Bukti</div>
            <div class="kpi-value {{ ($missingProofCount ?? 0) > 0 ? 'text-amber-600' : 'text-emerald-700' }}">{{ number_format($missingProofCount ?? 0, 0, ',', '.') }}</div>
            <div class="kpi-foot">
                @if(($missingProofCount ?? 0) > 0)
                    <a href="{{ route('sales.index', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'proof_status' => 'missing']) }}" class="font-semibold text-amber-700 hover:underline">
                        Tampilkan yang belum upload &rarr;
                    </a>
                @else
                    Semua bukti TF/QRIS sudah lengkap
                @endif
            </div>
        </div>
    </div>

    <div class="card mb-6" x-data="{
        uploadOpen: false,
        uploadAction: '',
        uploadInvoice: '',
        uploadMethod: '',
        uploadHasProof: false,
        previewOpen: false,
        previewUrl: '',
        previewTitle: '',
        previewMeta: '',
        openUpload(action, invoice, method, hasProof) {
            this.uploadAction = action;
            this.uploadInvoice = invoice;
            this.uploadMethod = method;
            this.uploadHasProof = !!hasProof;
            this.uploadOpen = true;
        },
        openPreview(url, title, meta) {
            this.previewUrl = url;
            this.previewTitle = title;
            this.previewMeta = meta;
            this.previewOpen = true;
        }
    }">
        <div class="card-header bg-slate-50 flex-col items-stretch gap-3">
            <form method="GET" action="{{ route('sales.index') }}" class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                <div>
                    <label class="label">Mulai Tanggal</label>
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="input text-xs">
                </div>
                <div>
                    <label class="label">Sampai Tanggal</label>
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="input text-xs">
                </div>
                <div>
                    <label class="label">Status</label>
                    <select name="status" class="input text-xs">
                        <option value="">Semua Status</option>
                        <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                        <option value="void" @selected(request('status') === 'void')>Dibatalkan (Void)</option>
                    </select>
                </div>
                <div>
                    <label class="label">Bukti TF/QRIS</label>
                    <select name="proof_status" class="input text-xs">
                        <option value="">Semua</option>
                        <option value="missing" @selected(($proofStatus ?? '') === 'missing')>Belum Ada Bukti (TF/QRIS)</option>
                        <option value="uploaded" @selected(($proofStatus ?? '') === 'uploaded')>Sudah Ada Bukti</option>
                    </select>
                </div>
                <div>
                    <label class="label">Cari Invoice / Ref</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="INV-2026... / QRIS-..." class="input text-xs">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-dark btn-sm flex-1">Filter</button>
                    <a href="{{ route('sales.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                </div>
            </form>

            {{-- Filter Cepat Rekonsiliasi Bukti Closing --}}
            <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 pt-2.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Filter Cepat:</span>
                <a href="{{ route('sales.index', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'proof_status' => ($proofStatus ?? '') === 'missing' ? '' : 'missing']) }}"
                   class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold transition {{ ($proofStatus ?? '') === 'missing' ? 'border-amber-500 bg-amber-500 text-white' : 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                    <span>Belum Ada Bukti (TF/QRIS)</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ ($proofStatus ?? '') === 'missing' ? 'bg-white/25 text-white' : 'bg-amber-200 text-amber-900' }}">
                        {{ $missingProofCount ?? 0 }}
                    </span>
                </a>
                @if(($proofStatus ?? '') !== '')
                    <a href="{{ route('sales.index', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}" class="text-xs font-semibold text-slate-500 hover:text-gunmetal">
                        Tampilkan Semua
                    </a>
                @endif
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal &amp; Waktu</th>
                        <th>No. Struk (Invoice)</th>
                        <th>Kasir</th>
                        <th>Metode Bayar</th>
                        <th class="text-center">Bukti TF/QRIS</th>
                        <th class="text-right">Total Transaksi</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                        @php
                            $proofUrl = $sale->payment_proof ? \Illuminate\Support\Facades\Storage::disk('public')->url($sale->payment_proof) : null;
                            $proofMeta = $sale->payment_proof_uploaded_at
                                ? 'Diunggah oleh ' . ($sale->paymentProofUploader?->name ?? 'Sistem') . ' (' . $sale->payment_proof_uploaded_at->format('d/m/Y H:i') . ')'
                                : '';
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="font-semibold">{{ $sale->sale_date->format('d/m/Y') }}</div>
                                <div class="text-xs text-slate-500">{{ $sale->sale_date->format('H:i') }}</div>
                            </td>
                            <td class="whitespace-nowrap font-mono font-medium text-teal-700">
                                {{ $sale->invoice_number }}
                                @if($sale->payment_reference)
                                    <div class="text-[11px] text-slate-400">{{ $sale->payment_reference }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">{{ $sale->cashier->name }}</td>
                            <td class="whitespace-nowrap">{{ $sale->paymentLabel() }}</td>
                            <td class="whitespace-nowrap text-center">
                                @if($sale->requiresPaymentProof())
                                    @if($sale->hasPaymentProof())
                                        <span class="badge badge-green">Ada Bukti</span>
                                    @else
                                        <span class="badge bg-amber-100 text-amber-800">Belum Ada Bukti</span>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="num text-teal-700 font-bold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-center">
                                @if($sale->status === 'completed')
                                    <span class="badge badge-green">Selesai</span>
                                @elseif($sale->status === 'void')
                                    <span class="badge badge-red">Void</span>
                                @else
                                    <span class="badge badge-gray">{{ $sale->status }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    @if($sale->requiresPaymentProof())
                                        @if($proofUrl)
                                            <button type="button"
                                                    @click="openPreview(@js($proofUrl), @js('Bukti ' . $sale->invoice_number . ' (' . $sale->paymentLabel() . ')'), @js($proofMeta))"
                                                    class="text-xs font-semibold text-emerald-700 hover:underline">
                                                Lihat Bukti
                                            </button>
                                        @endif
                                        @if(!$sale->isVoid())
                                            <button type="button"
                                                    @click="openUpload(@js(route('sales.upload-proof', $sale)), @js($sale->invoice_number), @js($sale->paymentLabel()), {{ $sale->hasPaymentProof() ? 'true' : 'false' }})"
                                                    class="btn btn-sm {{ $sale->hasPaymentProof() ? 'btn-secondary' : 'btn-warning' }}">
                                                {{ $sale->hasPaymentProof() ? 'Ganti Bukti' : 'Upload Bukti' }}
                                            </button>
                                        @endif
                                    @endif
                                    <a href="{{ route('sales.show', $sale) }}" class="text-xs font-semibold text-teal-600 hover:text-teal-800">Detail</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-500">
                                Tidak ada transaksi penjualan yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sales->hasPages())
            <div class="border-t border-slate-200 p-4">{{ $sales->links() }}</div>
        @endif

        {{-- Modal Upload / Ganti Bukti Pembayaran (Multi-Device + Ctrl+V) --}}
        <div x-cloak x-show="uploadOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="uploadOpen = false">
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-xl" @click.outside="uploadOpen = false">
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-gunmetal">
                            <span x-text="uploadHasProof ? 'Ganti Bukti Pembayaran' : 'Upload Bukti Pembayaran'"></span>
                        </h3>
                        <p class="text-xs text-slate-500">
                            <span class="font-mono font-bold text-teal-700" x-text="uploadInvoice"></span> · <span x-text="uploadMethod"></span>
                        </p>
                    </div>
                    <button type="button" @click="uploadOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                </div>
                <form method="POST" :action="uploadAction" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    <template x-if="uploadOpen">
                        <div>
                            <x-proof-upload name="proof" accept="image/jpeg,image/png,image/webp,image/*" :required="true" :paste-global="true" />
                        </div>
                    </template>
                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-3">
                        <button type="button" @click="uploadOpen = false" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Bukti</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Preview Lightbox Bukti Pembayaran --}}
        <div x-cloak x-show="previewOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @keydown.escape.window="previewOpen = false">
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-2xl" @click.outside="previewOpen = false">
                <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-bold text-gunmetal" x-text="previewTitle"></h3>
                        <p class="text-xs text-slate-500" x-show="previewMeta" x-text="previewMeta"></p>
                    </div>
                    <button type="button" @click="previewOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                </div>
                <div class="p-5 text-center bg-slate-100">
                    <img :src="previewUrl" alt="Bukti pembayaran" class="mx-auto max-h-[65vh] rounded-md border border-slate-200 bg-white object-contain shadow">
                </div>
                <div class="flex justify-between items-center border-t border-slate-200 bg-white px-5 py-3">
                    <a :href="previewUrl" target="_blank" class="text-xs font-semibold text-teal-600 hover:underline">Buka di Tab Baru &rarr;</a>
                    <button type="button" @click="previewOpen = false" class="btn btn-secondary btn-sm">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
