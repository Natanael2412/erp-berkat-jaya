<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Laporan Posisi Keuangan (Neraca)</h2>
        <p class="page-subtitle">Posisi aset, liabilitas, dan pemisahan ekuitas per akhir periode ({{ $period['label'] ?? '' }}).</p>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-secondary btn-sm no-print">Export PDF</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-secondary btn-sm no-print">Export CSV</a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm no-print">Cetak</button>
    </x-slot>

    <div class="card max-w-5xl mx-auto mb-6">
        <div class="card-header bg-slate-50 border-b border-slate-200 no-print">
            <form method="GET" action="{{ route('reports.balance-sheet') }}" class="flex flex-wrap gap-3 items-end">
                @include('reports.partials.period-filter', ['period' => $period])
                <div>
                    <button type="submit" class="btn btn-dark">Tampilkan Neraca</button>
                </div>
            </form>
        </div>

        <div class="p-6 text-center border-b border-slate-200">
            <h1 class="text-2xl font-black text-gunmetal uppercase tracking-wider">ERP Berkat Jaya</h1>
            <h2 class="text-lg font-bold text-slate-600">Laporan Posisi Keuangan (Neraca)</h2>
            <p class="text-sm text-slate-500">Per tanggal {{ \Carbon\Carbon::parse($asOf)->translatedFormat('d F Y') }} · Mode {{ $mode === 'yearly' ? 'Tahunan' : ($mode === 'custom' ? 'Rentang Kustom' : 'Bulanan') }}</p>
        </div>

        <div class="p-4 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-8 md:gap-12">
            <!-- Kolom Kiri: Aset -->
            <div>
                <h3 class="text-lg font-black uppercase tracking-wider text-gunmetal mb-4 border-b-2 border-gunmetal pb-2">Aset (Harta)</h3>

                <div class="space-y-1 mb-6">
                    @forelse($assets as $asset)
                        <div class="flex justify-between py-1 px-1 hover:bg-slate-50">
                            <span class="text-slate-700">{{ $asset->account->name }}</span>
                            <span class="num">Rp {{ number_format($asset->balance, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <div class="py-2 text-slate-400 italic text-sm">Tidak ada saldo aset.</div>
                    @endforelse
                </div>

                <div class="flex justify-between p-3 mt-4 bg-teal-50 border-t-2 border-teal-200 rounded-b">
                    <span class="font-black uppercase tracking-wider text-teal-900">Total Aset</span>
                    <span class="num text-lg font-black text-teal-800">Rp {{ number_format($total_assets, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Kolom Kanan: Kewajiban & Ekuitas -->
            <div>
                <!-- Kewajiban (Liabilitas) -->
                <div class="mb-8">
                    <h3 class="text-lg font-black uppercase tracking-wider text-gunmetal mb-4 border-b-2 border-gunmetal pb-2">Kewajiban (Liabilitas)</h3>
                    <div class="space-y-1 mb-4">
                        @forelse($liabilities as $liability)
                            <div class="flex justify-between py-1 px-1 hover:bg-slate-50">
                                <span class="text-slate-700">{{ $liability->account->name }}</span>
                                <span class="num">Rp {{ number_format($liability->balance, 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <div class="py-2 text-slate-400 italic text-sm">Tidak ada saldo kewajiban.</div>
                        @endforelse
                    </div>
                    <div class="flex justify-between p-2 bg-slate-50 border-t border-slate-200 font-bold">
                        <span class="text-slate-700">Total Liabilitas</span>
                        <span class="num text-slate-800">Rp {{ number_format($total_liabilities, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Ekuitas (Modal & Pemisahan Laba Rugi) -->
                <div>
                    <h3 class="text-lg font-black uppercase tracking-wider text-gunmetal mb-4 border-b-2 border-gunmetal pb-2">Ekuitas (Modal)</h3>
                    <div class="space-y-1 mb-4">
                        @forelse($equity as $eq)
                            <div class="flex justify-between py-1 px-1 hover:bg-slate-50">
                                <span class="text-slate-700">{{ $eq->account->name }}</span>
                                <span class="num {{ $eq->signed < 0 ? 'text-red-600' : '' }}">
                                    {{ $eq->signed < 0 ? '(' : '' }}Rp {{ number_format(abs($eq->signed), 0, ',', '.') }}{{ $eq->signed < 0 ? ')' : '' }}
                                </span>
                            </div>
                        @empty
                            <div class="py-2 text-slate-400 italic text-sm">Tidak ada saldo ekuitas riil.</div>
                        @endforelse

                        @if(abs((float) $retained_earnings) >= 0.01)
                            <div class="flex justify-between py-1 px-1 hover:bg-slate-50">
                                <span class="text-slate-700 font-medium">Laba Ditahan</span>
                                <span class="num font-semibold {{ $retained_earnings < 0 ? 'text-red-600' : 'text-slate-800' }}">
                                    {{ $retained_earnings < 0 ? '(' : '' }}Rp {{ number_format(abs($retained_earnings), 0, ',', '.') }}{{ $retained_earnings < 0 ? ')' : '' }}
                                </span>
                            </div>
                        @endif

                        @if($mode === 'yearly')
                            <div class="flex justify-between py-1 px-1 hover:bg-slate-50">
                                <span class="font-semibold text-teal-700">Laba Rugi Tahun Berjalan</span>
                                <span class="num font-bold {{ $ytd_earnings < 0 ? 'text-red-600' : 'text-teal-700' }}">
                                    {{ $ytd_earnings < 0 ? '(' : '' }}Rp {{ number_format(abs($ytd_earnings), 0, ',', '.') }}{{ $ytd_earnings < 0 ? ')' : '' }}
                                </span>
                            </div>
                        @else
                            <div class="flex justify-between py-1 px-1 hover:bg-slate-50">
                                <span class="text-slate-700 font-medium">Laba Rugi Tahun Berjalan (YTD s.d. bln lalu)</span>
                                <span class="num font-semibold {{ $ytd_prior_earnings < 0 ? 'text-red-600' : 'text-slate-800' }}">
                                    {{ $ytd_prior_earnings < 0 ? '(' : '' }}Rp {{ number_format(abs($ytd_prior_earnings), 0, ',', '.') }}{{ $ytd_prior_earnings < 0 ? ')' : '' }}
                                </span>
                            </div>
                            <div class="flex justify-between py-1 px-1 hover:bg-slate-50">
                                <span class="font-semibold text-teal-700">Laba Rugi Bulan Berjalan</span>
                                <span class="num font-bold {{ $current_month_earnings < 0 ? 'text-red-600' : 'text-teal-700' }}">
                                    {{ $current_month_earnings < 0 ? '(' : '' }}Rp {{ number_format(abs($current_month_earnings), 0, ',', '.') }}{{ $current_month_earnings < 0 ? ')' : '' }}
                                </span>
                            </div>
                        @endif
                    </div>
                    <div class="flex justify-between p-2 bg-slate-50 border-t border-slate-200 font-bold">
                        <span class="text-slate-700">Total Ekuitas</span>
                        <span class="num text-slate-800">Rp {{ number_format($total_equity, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="flex justify-between p-3 mt-6 bg-orange-50 border-t-2 border-orange-200 rounded-b">
                    <span class="font-black uppercase tracking-wider text-orange-900">Total Liabilitas &amp; Ekuitas</span>
                    <span class="num text-lg font-black text-orange-800">Rp {{ number_format($total_liabilities + $total_equity, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="p-4 bg-slate-100 text-center rounded-b-lg border-t border-slate-200">
            @if($balanced)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-sm font-bold">
                    Neraca Seimbang (Total Aset = Total Liabilitas + Total Ekuitas · Selisih Rp 0)
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-100 text-red-800 text-sm font-bold">
                    Neraca Tidak Seimbang! Selisih: Rp {{ number_format(abs($total_assets - ($total_liabilities + $total_equity)), 0, ',', '.') }}
                </span>
            @endif
        </div>
    </div>
</x-app-layout>
