<x-app-layout>
    <x-slot name="header">
        <h2 class="page-title">Neraca Saldo (Trial Balance)</h2>
        <p class="page-subtitle">Ringkasan saldo buku besar dari setiap akun hingga tanggal akhir periode.</p>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-secondary btn-sm no-print">Export PDF</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-secondary btn-sm no-print">Export CSV</a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm no-print">Cetak</button>
    </x-slot>

    <div class="card max-w-4xl mx-auto mb-6">
        <div class="card-header bg-slate-50 no-print">
            <form method="GET" action="{{ route('reports.trial-balance') }}" class="flex flex-wrap gap-3 items-end">
                @include('reports.partials.period-filter', ['period' => $period])
                <div>
                    <button type="submit" class="btn btn-dark">Tampilkan Neraca Saldo</button>
                </div>
            </form>
        </div>

        <div class="p-6 text-center border-b border-slate-200">
            <h1 class="text-2xl font-black text-gunmetal uppercase tracking-wider">ERP Berkat Jaya</h1>
            <h2 class="text-lg font-bold text-slate-600">Neraca Saldo</h2>
            <p class="text-sm text-slate-500">Per tanggal {{ \Carbon\Carbon::parse($asOf)->translatedFormat('d F Y') }}</p>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-24">Kode</th>
                        <th>Nama Akun</th>
                        <th class="text-right w-40">Debit</th>
                        <th class="text-right w-40">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="font-mono font-medium text-slate-500">{{ $row->account->code }}</td>
                            <td class="font-bold text-slate-700">{{ $row->account->name }}</td>
                            <td class="num {{ $row->tb_debit > 0 ? 'text-teal-700 font-bold' : 'text-slate-400' }}">
                                {{ $row->tb_debit > 0 ? number_format($row->tb_debit, 0, ',', '.') : '-' }}
                            </td>
                            <td class="num {{ $row->tb_credit > 0 ? 'text-orange-700 font-bold' : 'text-slate-400' }}">
                                {{ $row->tb_credit > 0 ? number_format($row->tb_credit, 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-500">
                                Tidak ada data saldo pada tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-slate-50 border-t-4 border-slate-300">
                        <td colspan="2" class="text-right font-black uppercase tracking-wider text-slate-600">Total</td>
                        <td class="num text-lg font-black text-teal-800 border-b-4 border-double border-teal-800">
                            {{ number_format($total_debit, 0, ',', '.') }}
                        </td>
                        <td class="num text-lg font-black text-orange-800 border-b-4 border-double border-orange-800">
                            {{ number_format($total_credit, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="p-4 bg-slate-50 text-center">
            @if($balanced)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-sm font-bold">
                    Sisi Debit dan Kredit Seimbang (Balanced)
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-100 text-red-800 text-sm font-bold">
                    Terdapat Selisih Rp {{ number_format(abs($total_debit - $total_credit), 0, ',', '.') }}
                </span>
            @endif
        </div>
    </div>
</x-app-layout>
