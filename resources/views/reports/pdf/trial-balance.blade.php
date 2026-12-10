@extends('reports.pdf.layout', [
    'docTitle' => 'Neraca Saldo (Trial Balance)',
    'docSubtitle' => 'Per tanggal ' . \Carbon\Carbon::parse($asOf)->translatedFormat('d F Y'),
])

@section('content')
    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Kode</th>
                <th>Nama Akun</th>
                <th class="num" style="width: 22%;">Debit</th>
                <th class="num" style="width: 22%;">Kredit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row->account->code }}</td>
                    <td>{{ $row->account->name }}</td>
                    <td class="num">{{ $row->tb_debit > 0 ? rp($row->tb_debit) : '-' }}</td>
                    <td class="num">{{ $row->tb_credit > 0 ? rp($row->tb_credit) : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align: center;">Tidak ada data saldo.</td></tr>
            @endforelse
            <tr class="grand-row">
                <td colspan="2">TOTAL</td>
                <td class="num">{{ rp($total_debit) }}</td>
                <td class="num">{{ rp($total_credit) }}</td>
            </tr>
        </tbody>
    </table>
@endsection

