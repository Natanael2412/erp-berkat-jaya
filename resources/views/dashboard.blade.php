<x-app-layout>
    @php
        $isOwner = auth()->user()->isOwner();
        $chartCol = $isOwner ? collect($chart) : collect();
        $chartMax = $isOwner ? max(1, (float) $chartCol->max('value')) : 1;
        $weekTotal = $isOwner ? (float) $chartCol->sum('value') : 0;
        $weekAvg = $isOwner && $chartCol->count() > 0 ? $weekTotal / $chartCol->count() : 0;
        $peakRow = $isOwner ? $chartCol->sortByDesc('value')->first() : null;
        $peakDate = ($peakRow && ($peakRow['value'] ?? 0) > 0) ? $peakRow['date'] : null;
        $shortRp = function (float $v): string {
            if ($v <= 0) {
                return '—';
            }
            if ($v >= 1_000_000) {
                return rtrim(rtrim(number_format($v / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt';
            }
            if ($v >= 1_000) {
                return number_format($v / 1_000, 0, ',', '.') . ' rb';
            }

            return number_format($v, 0, ',', '.');
        };
    @endphp

    <x-slot name="header">
        <div>
            <h2 class="page-title">Dashboard</h2>
            <p class="page-subtitle">{{ now()->translatedFormat('l, d F Y') }} · Selamat bekerja, {{ auth()->user()->name }}.</p>
        </div>
    </x-slot>

    @if ($isOwner)
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="kpi border-l-4 border-l-teal-600">
                <div class="kpi-label">Kas &amp; Bank</div>
                <div class="kpi-value">{{ rp($cash + $bank) }}</div>
                <div class="kpi-foot">Kas {{ rp($cash) }} · Bank {{ rp($bank) }}</div>
            </div>
            <div class="kpi border-l-4 {{ $today['net_income'] >= 0 ? 'border-l-emerald-500' : 'border-l-red-500' }}">
                <div class="kpi-label">Laba Bersih Hari Ini</div>
                <div class="kpi-value {{ $today['net_income'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">{{ rp($today['net_income']) }}</div>
                <div class="kpi-foot">Penjualan bersih {{ rp($today['net_sales']) }}</div>
            </div>
            <div class="kpi border-l-4 border-l-orange-500">
                <div class="kpi-label">Laba Bersih Bulan Ini</div>
                <div class="kpi-value {{ $month['net_income'] >= 0 ? '' : 'text-red-600' }}">{{ rp($month['net_income']) }}</div>
                <div class="kpi-foot">Laba kotor {{ rp($month['gross_profit']) }}</div>
            </div>
            <div class="kpi border-l-4 border-l-slate-800">
                <div class="kpi-label">Persediaan · Utang Usaha</div>
                <div class="kpi-value">{{ rp($inventory) }}</div>
                <div class="kpi-foot">Utang ke supplier {{ rp($payable) }}</div>
            </div>
        </div>

        @if (abs($stockValueCheck - $inventory) >= 1)
            <div class="mb-6 rounded-lg border border-orange-300 bg-orange-50 px-4 py-3 text-sm text-orange-900" role="alert">
                <strong>Selisih persediaan terdeteksi.</strong>
                Nilai kartu stok {{ rp($stockValueCheck) }} berbeda dengan saldo akun Persediaan {{ rp($inventory) }}
                (selisih {{ rp(abs($stockValueCheck - $inventory)) }}). Periksa Jurnal Umum &amp; kartu stok.
            </div>
        @endif

        <div class="mb-6 grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="card-header flex-wrap gap-2">
                    <div>
                        <h3 class="card-title">Penjualan 7 Hari Terakhir</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <span class="rounded-md bg-slate-100 px-2.5 py-1 font-medium text-slate-600">
                            Total: <strong class="font-mono text-gunmetal">{{ rp($weekTotal) }}</strong>
                        </span>
                        <span class="rounded-md bg-teal-50 px-2.5 py-1 font-medium text-teal-800">
                            Rata-rata: <strong class="font-mono">{{ rp($weekAvg) }}/hr</strong>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="relative pt-7">
                        {{-- Garis Grid Horizontal Halus --}}
                        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-7 bottom-7 flex flex-col justify-between">
                            <div class="border-t border-dashed border-slate-200"></div>
                            <div class="border-t border-dashed border-slate-100"></div>
                            <div class="border-t border-dashed border-slate-100"></div>
                            <div class="border-t border-slate-200"></div>
                        </div>

                        <div class="relative flex h-56 items-end gap-2 sm:gap-3">
                            @foreach ($chart as $day)
                                @php
                                    $val = (float) ($day['value'] ?? 0);
                                    $h = $val > 0 ? max(6, round($val / $chartMax * 100)) : 2;
                                    $isPeak = $peakDate && $day['date'] === $peakDate;
                                    $barColor = $loop->last
                                        ? 'bg-gradient-to-t from-orange-600 to-amber-400'
                                        : ($isPeak
                                            ? 'bg-gradient-to-t from-emerald-700 to-teal-400 ring-2 ring-emerald-200'
                                            : 'bg-gradient-to-t from-teal-700/85 to-teal-500/85');
                                @endphp
                                <div class="group relative flex h-full flex-1 flex-col items-center justify-end">
                                    {{-- Tooltip penuh saat hover --}}
                                    <div class="pointer-events-none absolute -top-7 z-10 hidden whitespace-nowrap rounded-md bg-gunmetal px-2.5 py-1 text-[11px] font-semibold text-white shadow-md group-hover:block">
                                        {{ rp($val) }}@if ($isPeak) · Tertinggi @endif
                                    </div>

                                    {{-- Label ringkas permanen di atas batang --}}
                                    <div class="mb-1 text-[10px] font-mono font-bold {{ $isPeak ? 'text-emerald-700' : ($loop->last ? 'text-orange-600' : 'text-slate-500') }}">
                                        {{ $shortRp($val) }}
                                    </div>

                                    <div class="w-full max-w-[48px] rounded-t-md {{ $barColor }} transition-all duration-200 group-hover:brightness-110"
                                         style="height: {{ $h }}%"></div>

                                    <div class="mt-2 flex flex-col items-center leading-tight">
                                        <span class="text-[11px] {{ $loop->last ? 'font-bold text-gunmetal' : 'font-medium text-slate-500' }}">{{ $day['label'] }}</span>
                                        @if ($isPeak)
                                            <span class="mt-0.5 rounded bg-emerald-100 px-1 py-0.5 text-[9px] font-bold uppercase text-emerald-700">Puncak</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-teal-600"></span> Penjualan Harian</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span> Omzet Tertinggi</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-orange-500"></span> Hari Ini</span>
                        </div>
                        <span class="text-[10px] text-slate-400">Arahkan kursor pada batang untuk detail nominal penuh</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Penjualan Terakhir</h3>
                    <a href="{{ route('sales.index') }}" class="text-xs font-semibold text-teal-600 hover:underline">Semua</a>
                </div>
                <div class="card-body space-y-3">
                    @forelse ($recentSales as $sale)
                        <a href="{{ route('sales.show', $sale) }}" class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0 hover:text-teal-700">
                            <div class="min-w-0">
                                <div class="truncate font-mono text-xs font-bold {{ $sale->isVoid() ? 'text-red-500 line-through' : '' }}">{{ $sale->invoice_number }}</div>
                                <div class="text-xs text-slate-500">{{ $sale->sale_date->format('d/m H:i') }} · {{ $sale->cashier->name ?? '-' }}</div>
                            </div>
                            <div class="num font-bold">{{ rp($sale->total()) }}</div>
                        </a>
                    @empty
                        <p class="py-4 text-center text-sm text-slate-500">Belum ada transaksi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <div class="grid gap-6 md:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span> Stok Menipis</h3>
                <a href="{{ route('products.index', ['filter' => 'low']) }}" class="text-xs font-semibold text-teal-600 hover:underline">Lihat semua</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        @forelse ($lowStock as $p)
                            <tr>
                                <td>
                                    <a href="{{ route('products.show', $p) }}" class="font-semibold hover:text-teal-700">{{ $p->name }}</a>
                                    <div class="font-mono text-xs text-slate-500">{{ $p->sku }}</div>
                                </td>
                                <td class="num font-bold text-red-600">{{ num($p->current_stock) }} {{ $p->baseUnit->name }}
                                    <div class="text-xs font-normal text-slate-500">min {{ num($p->min_stock) }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-8 text-center">
                                    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 border border-emerald-200">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        Semua stok dalam batas aman
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-orange-500"></span> PO Aktif (Ordered / Sebagian)</h3>
                <a href="{{ route('purchase-orders.index') }}" class="text-xs font-semibold text-teal-600 hover:underline">Lihat semua</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        @forelse ($openOrders as $po)
                            <tr>
                                <td>
                                    <a href="{{ route('purchase-orders.show', $po) }}" class="font-mono text-sm font-bold text-teal-700 hover:underline">{{ $po->po_number }}</a>
                                    <div class="text-xs text-slate-500">{{ $po->supplier->name ?? '-' }}</div>
                                </td>
                                <td class="text-right">
                                    <span class="badge {{ $po->status === 'partial' ? 'badge-orange' : 'badge-blue' }}">{{ $po->statusLabel() }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="py-6 text-center text-slate-500">Tidak ada PO yang sedang berjalan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
