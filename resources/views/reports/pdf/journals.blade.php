@extends('reports.pdf.layout', [
    'docTitle' => 'Jurnal Umum',
    'docSubtitle' => 'Periode ' . \Carbon\Carbon::parse($from)->translatedFormat('d F Y') . ' s/d ' . \Carbon\Carbon::parse($to)->translatedFormat('d F Y'),
])

@section('content')
    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 18%;">No. Jurnal</th>
                <th>Akun &amp; Keterangan</th>
                <th class="num" style="width: 18%;">Debit</th>
                <th class="num" style="width: 18%;">Kredit</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($journals as $journal)
                <tr class="section">
                    <td>{{ \Carbon\Carbon::parse($journal->journal_date)->format('d/m/Y') }}</td>
                    <td>{{ $journal->journal_number }}</td>
                    <td colspan="3">{{ $journal->description }}</td>
                </tr>
                @foreach ($journal->lines as $line)
                    <tr>
                        <td></td>
                        <td>{{ $line->account->code }}</td>
                        <td style="{{ (float) $line->credit > 0 ? 'padding-left: 18px;' : '' }}">{{ $line->account->name }}</td>
                        <td class="num">{{ (float) $line->debit > 0 ? rp($line->debit) : '-' }}</td>
                        <td class="num">{{ (float) $line->credit > 0 ? rp($line->credit) : '-' }}</td>
                    </tr>
                @endforeach
            @endforeach
            <tr class="grand-row">
                <td colspan="3">TOTAL JURNAL</td>
                <td class="num">{{ rp($totalDebit) }}</td>
                <td class="num">{{ rp($totalCredit) }}</td>
            </tr>
        </tbody>
    </table>
@endsection

