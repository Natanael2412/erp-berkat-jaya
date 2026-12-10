@extends('reports.pdf.layout', [
    'docTitle' => 'Laporan Laba Rugi (Income Statement)',
    'docSubtitle' => 'Periode ' . \Carbon\Carbon::parse($from)->translatedFormat('d F Y') . ' s/d ' . \Carbon\Carbon::parse($to)->translatedFormat('d F Y'),
])

@section('content')
    <table>
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="num" style="width: 28%;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr class="section"><td colspan="2">Pendapatan Operasional</td></tr>
            <tr><td>Penjualan Kotor</td><td class="num">{{ rp($sales) }}</td></tr>
            <tr><td>Retur &amp; Potongan Penjualan</td><td class="num">({{ rp($sales_returns) }})</td></tr>
            <tr class="total-row"><td>Penjualan Bersih</td><td class="num">{{ rp($net_sales) }}</td></tr>

            <tr class="section"><td colspan="2">Harga Pokok Penjualan (HPP)</td></tr>
            <tr><td>Beban Harga Pokok Penjualan</td><td class="num">{{ rp($cogs) }}</td></tr>
            <tr class="total-row"><td>Laba Kotor</td><td class="num">{{ rp($gross_profit) }}</td></tr>

            <tr class="section"><td colspan="2">Beban Operasional &amp; Lainnya</td></tr>
            @forelse ($expenses as $exp)
                <tr><td>{{ $exp->account->code }} — {{ $exp->account->name }}</td><td class="num">{{ rp($exp->balance) }}</td></tr>
            @empty
                <tr><td colspan="2" style="color: #64748b;">Tidak ada beban operasional pada periode ini.</td></tr>
            @endforelse
            <tr class="total-row"><td>Total Beban Operasional</td><td class="num">{{ rp($total_expenses) }}</td></tr>

            <tr class="grand-row">
                <td>{{ $net_income >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' }}</td>
                <td class="num">{{ rp($net_income) }}</td>
            </tr>
        </tbody>
    </table>
@endsection

