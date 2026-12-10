@extends('reports.pdf.layout', [
    'docTitle' => 'Laporan Posisi Keuangan (Neraca)',
    'docSubtitle' => 'Per tanggal ' . \Carbon\Carbon::parse($asOf)->translatedFormat('d F Y') . ' · Mode ' . ($mode === 'yearly' ? 'Tahunan' : ($mode === 'custom' ? 'Rentang Kustom' : 'Bulanan')),
])

@section('content')
    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Kode</th>
                <th>Aset (Harta)</th>
                <th class="num" style="width: 28%;">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($assets as $asset)
                <tr>
                    <td>{{ $asset->account->code }}</td>
                    <td>{{ $asset->account->name }}</td>
                    <td class="num">{{ rp($asset->balance) }}</td>
                </tr>
            @endforeach
            <tr class="grand-row">
                <td colspan="2">TOTAL ASET</td>
                <td class="num">{{ rp($total_assets) }}</td>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Kode</th>
                <th>Liabilitas &amp; Ekuitas</th>
                <th class="num" style="width: 28%;">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr class="section"><td colspan="3">Kewajiban (Liabilitas)</td></tr>
            @foreach ($liabilities as $liability)
                <tr>
                    <td>{{ $liability->account->code }}</td>
                    <td>{{ $liability->account->name }}</td>
                    <td class="num">{{ rp($liability->balance) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2">Total Liabilitas</td>
                <td class="num">{{ rp($total_liabilities) }}</td>
            </tr>

            <tr class="section"><td colspan="3">Ekuitas (Modal)</td></tr>
            @foreach ($equity as $eq)
                <tr>
                    <td>{{ $eq->account->code }}</td>
                    <td>{{ $eq->account->name }}</td>
                    <td class="num">{{ rp($eq->signed, true) }}</td>
                </tr>
            @endforeach
            @if (abs((float) $retained_earnings) >= 0.01)
                <tr>
                    <td>{{ \App\Support\Accounts::LABA_DITAHAN }}</td>
                    <td>Laba Ditahan</td>
                    <td class="num">{{ rp($retained_earnings, true) }}</td>
                </tr>
            @endif
            @if ($mode === 'yearly')
                <tr>
                    <td></td>
                    <td class="bold">Laba Rugi Tahun Berjalan</td>
                    <td class="num bold">{{ rp($ytd_earnings, true) }}</td>
                </tr>
            @else
                <tr>
                    <td></td>
                    <td>Laba Rugi Tahun Berjalan (YTD s.d. akhir bulan sebelumnya)</td>
                    <td class="num">{{ rp($ytd_prior_earnings, true) }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="bold">Laba Rugi Bulan Berjalan</td>
                    <td class="num bold">{{ rp($current_month_earnings, true) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td colspan="2">Total Ekuitas</td>
                <td class="num">{{ rp($total_equity) }}</td>
            </tr>
            <tr class="grand-row">
                <td colspan="2">TOTAL LIABILITAS &amp; EKUITAS</td>
                <td class="num">{{ rp($total_liabilities + $total_equity) }}</td>
            </tr>
        </tbody>
    </table>

    <div style="text-align: center; margin-top: 8px;">
        @if ($balanced)
            <span class="badge-ok">NERACA SEIMBANG (Total Aset = Total Liabilitas + Total Ekuitas)</span>
        @else
            <span class="badge-err">NERACA TIDAK SEIMBANG · Selisih {{ rp(abs($total_assets - ($total_liabilities + $total_equity))) }}</span>
        @endif
    </div>
@endsection

