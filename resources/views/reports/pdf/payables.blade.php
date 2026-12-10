@extends('reports.pdf.layout', [
    'docTitle' => 'Buku Utang Supplier',
    'docSubtitle' => 'Per tanggal ' . today()->translatedFormat('d F Y') . ' · Rekonsiliasi Akun 2-1100 Utang Usaha',
])

@section('content')
    <table>
        <thead>
            <tr>
                <th>Supplier</th>
                <th style="width: 18%;">No. PO / Ref</th>
                <th style="width: 12%;">Tanggal</th>
                <th class="num" style="width: 16%;">Utang Diakui</th>
                <th class="num" style="width: 16%;">Dibayar</th>
                <th class="num" style="width: 16%;">Sisa Utang</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($openingPayables as $ob)
                <tr>
                    <td>{{ $ob->supplier?->name ?? 'Saldo Awal' }}</td>
                    <td>{{ $ob->reference_number ?: 'SALDO-AWAL' }}</td>
                    <td>{{ $ob->cutoff_date->format('d/m/Y') }}</td>
                    <td class="num">{{ rp($ob->amount) }}</td>
                    <td class="num">{{ rp($ob->paid_amount) }}</td>
                    <td class="num bold">{{ rp($ob->remainingAmount()) }}</td>
                </tr>
            @endforeach
            @foreach ($suppliers as $group)
                @foreach ($group->orders as $po)
                    <tr>
                        <td>{{ $group->supplier->name }}</td>
                        <td>{{ $po->po_number }}</td>
                        <td>{{ $po->order_date->format('d/m/Y') }}</td>
                        <td class="num">{{ rp($po->payableAmount()) }}</td>
                        <td class="num">{{ rp($po->paidAmount()) }}</td>
                        <td class="num bold">{{ rp($po->outstandingAmount()) }}</td>
                    </tr>
                @endforeach
            @endforeach
            <tr class="grand-row">
                <td colspan="3">TOTAL SISA UTANG SUPPLIER</td>
                <td class="num">{{ rp($totalPayable) }}</td>
                <td class="num">{{ rp($totalPaid) }}</td>
                <td class="num">{{ rp($totalOutstanding) }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="5">SALDO AKUN 2-1100 UTANG USAHA (BUKU BESAR)</td>
                <td class="num">{{ rp($ledgerPayableBalance) }}</td>
            </tr>
        </tbody>
    </table>
@endsection

