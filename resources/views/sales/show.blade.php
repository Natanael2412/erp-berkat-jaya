<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3 w-full">
            <div>
                <h2 class="page-title">Detail Transaksi #{{ $sale->invoice_number }}</h2>
                <p class="page-subtitle">Rincian item terjual, bukti pembayaran, dan jurnal akuntansi terkait.</p>
                <x-audit-meta :model="$sale" :creator="$sale->cashier" class="mt-1" />
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('sales.invoice', $sale) }}" target="_blank" class="btn btn-dark btn-sm">Cetak Invoice A4</a>
                <a href="{{ route('sales.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
            </div>
        </div>
    </x-slot>

    @php
        $proofUrl = $sale->payment_proof ? \Illuminate\Support\Facades\Storage::disk('public')->url($sale->payment_proof) : null;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{ previewOpen: false }">
        <!-- Kolom Kiri: Info Transaksi & Bukti Pembayaran -->
        <div class="lg:col-span-1 space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Informasi Umum</h3>
                    @if(! $sale->isVoid())
                        <span class="badge badge-green">Selesai</span>
                    @else
                        <span class="badge badge-red">Dibatalkan</span>
                    @endif
                </div>
                <div class="card-body space-y-4">
                    <div>
                        <div class="text-xs text-slate-500 uppercase tracking-wide font-bold">Waktu Transaksi</div>
                        <div class="font-medium mt-1">{{ $sale->sale_date->format('d/m/Y H:i:s') }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 uppercase tracking-wide font-bold">Kasir</div>
                        <div class="font-medium mt-1">{{ $sale->cashier->name }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 uppercase tracking-wide font-bold">Metode Pembayaran</div>
                        <div class="font-medium mt-1">{{ $sale->paymentLabel() }}</div>
                    </div>
                    @if($sale->payment_reference)
                    <div>
                        <div class="text-xs text-slate-500 uppercase tracking-wide font-bold">No. Referensi Pembayaran</div>
                        <div class="font-mono font-medium mt-1">{{ $sale->payment_reference }}</div>
                    </div>
                    @endif
                    @if($sale->isVoid())
                    <div class="bg-red-50 p-3 rounded border border-red-200 mt-4">
                        <div class="text-xs text-red-600 uppercase tracking-wide font-bold mb-1">Dibatalkan Oleh</div>
                        <div class="font-medium text-red-800">{{ $sale->voider->name ?? '-' }}</div>
                        <div class="text-xs text-red-600 uppercase tracking-wide font-bold mt-2 mb-1">Alasan Void</div>
                        <div class="text-sm text-red-800 italic">"{{ $sale->void_reason }}"</div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Bukti Pembayaran Transfer / QRIS (R2) --}}
            @if($sale->requiresPaymentProof())
                <div class="card {{ $sale->hasPaymentProof() ? 'border-emerald-200' : 'border-amber-300' }}">
                    <div class="card-header">
                        <h3 class="card-title">Bukti Pembayaran ({{ $sale->paymentLabel() }})</h3>
                        @if($sale->hasPaymentProof())
                            <span class="badge badge-green">Ada Bukti</span>
                        @else
                            <span class="badge bg-amber-100 text-amber-800">Belum Ada Bukti</span>
                        @endif
                    </div>
                    <div class="card-body space-y-4">
                        @if($proofUrl)
                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-center">
                                <img src="{{ $proofUrl }}"
                                     alt="Bukti pembayaran {{ $sale->invoice_number }}"
                                     @click="previewOpen = true"
                                     class="mx-auto max-h-52 cursor-pointer rounded object-contain hover:opacity-90 transition">
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 px-1">
                                    <span>
                                        Diunggah: <strong class="text-slate-700">{{ $sale->paymentProofUploader?->name ?? 'Sistem' }}</strong>
                                        @if($sale->payment_proof_uploaded_at)
                                            ({{ $sale->payment_proof_uploaded_at->format('d/m/Y H:i') }})
                                        @endif
                                    </span>
                                    <button type="button" @click="previewOpen = true" class="font-semibold text-teal-600 hover:underline">Perbesar</button>
                                </div>
                            </div>
                        @endif

                        @if(! $sale->isVoid())
                            <form method="POST" action="{{ route('sales.upload-proof', $sale) }}" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <x-proof-upload name="proof" accept="image/jpeg,image/png,image/webp,image/*" :required="true" :paste-global="true" />
                                @error('proof') <p class="input-error">{{ $message }}</p> @enderror
                                <button type="submit" class="btn {{ $sale->hasPaymentProof() ? 'btn-secondary' : 'btn-primary' }} w-full">
                                    {{ $sale->hasPaymentProof() ? 'Ganti Bukti Pembayaran' : 'Upload Bukti Pembayaran' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Jurnal Terkait -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Jurnal Akuntansi (Buku Besar)</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-wrap">
                        <table class="table text-xs">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th>Akun</th>
                                    <th class="text-right">Debit</th>
                                    <th class="text-right">Kredit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sale->journals as $journal)
                                    @foreach($journal->lines as $line)
                                    <tr>
                                        <td>{{ $line->account->code }} - {{ $line->account->name }}</td>
                                        <td class="text-right {{ $line->debit > 0 ? 'font-bold text-gunmetal' : 'text-slate-400' }}">{{ $line->debit > 0 ? number_format($line->debit, 0, ',', '.') : '-' }}</td>
                                        <td class="text-right {{ $line->credit > 0 ? 'font-bold text-gunmetal' : 'text-slate-400' }}">{{ $line->credit > 0 ? number_format($line->credit, 0, ',', '.') : '-' }}</td>
                                    </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if(auth()->user()->isOwner() && ! $sale->isVoid())
            <div class="card border-red-200">
                <div class="card-body">
                    <h3 class="text-red-700 font-bold mb-2">Batalkan (Void) Transaksi</h3>
                    <p class="text-xs text-slate-500 mb-4">Membatalkan penjualan akan mengembalikan stok barang dan membuat jurnal pembalik secara otomatis.</p>

                    <form action="{{ route('sales.void', $sale) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan transaksi ini? Tindakan ini tidak dapat diurungkan.');">
                        @csrf
                        <div class="mb-3">
                            <label class="label">Alasan Void</label>
                            <input type="text" name="void_reason" required class="input" placeholder="Contoh: Salah input kasir">
                        </div>
                        <button type="submit" class="btn btn-danger w-full">Void Transaksi</button>
                    </form>
                </div>
            </div>
            @endif
        </div>

        <!-- Kolom Kanan: Rincian Item -->
        <div class="lg:col-span-2">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Rincian Item (Keranjang)</h3>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Satuan</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sale->items as $item)
                            <tr>
                                <td>
                                    <div class="font-bold">{{ $item->productUnit->product->name ?? 'Produk Dihapus' }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $item->productUnit->product->sku ?? '-' }}
                                        @if($item->productBatch)
                                            · <span class="font-mono font-semibold text-teal-700">Batch: {{ $item->productBatch->batch_sku }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $item->productUnit->unit->name ?? '-' }}</td>
                                <td class="num">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td class="num">{{ num($item->qty) }}</td>
                                <td class="num font-bold text-teal-700">Rp {{ number_format($item->qty * $item->unit_price, 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-right uppercase tracking-wider text-slate-500 text-xs">Total Pembayaran</td>
                                <td class="num text-lg text-emerald-600 font-black">Rp {{ number_format($sale->total(), 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        @if($proofUrl)
            <div x-cloak x-show="previewOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @keydown.escape.window="previewOpen = false">
                <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-2xl" @click.outside="previewOpen = false">
                    <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3.5">
                        <h3 class="text-sm font-bold text-gunmetal">Bukti Pembayaran · {{ $sale->invoice_number }}</h3>
                        <button type="button" @click="previewOpen = false" class="text-lg font-bold text-slate-400 hover:text-slate-700">&times;</button>
                    </div>
                    <div class="p-5 bg-slate-100 text-center">
                        <img src="{{ $proofUrl }}" alt="Bukti pembayaran" class="mx-auto max-h-[68vh] rounded border border-slate-200 bg-white object-contain shadow">
                    </div>
                    <div class="flex justify-between items-center border-t border-slate-200 bg-white px-5 py-3">
                        <a href="{{ $proofUrl }}" target="_blank" class="text-xs font-semibold text-teal-600 hover:underline">Buka di Tab Baru &rarr;</a>
                        <button type="button" @click="previewOpen = false" class="btn btn-secondary btn-sm">Tutup</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
