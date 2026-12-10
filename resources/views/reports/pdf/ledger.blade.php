@extends('reports.pdf.layout', [
    'docTitle' => 'Buku Besar (Ledger) — ' . $account->code . ' ' . $account->name,
    'docSubtitle' => 'Periode ' . \Carbon\Carbon::parse($from)->translatedFormat('d F Y') . ' s/d ' . \Carbon\Carbon::parse($to)->translatedFormat('d F Y') . ' · Saldo Normal: ' . ucfirst($account->normal_balance),
])

@section('content')
    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 18%;">No. Jurnal</th>
                <th>Keterangan</th>
                <th class="num" style="width: 16%;">Debit</th>
                <th class="num" style="width: 16%;">Kredit</th>
                <th class="num" style="width: 18%;">Saldo Berjalan</th>
            </tr>
        </thead>
        <tbody>
            <tr class="section">
                <td>{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }}</td>
                <td></td>
                <td>SALDO AWAL PERIODE</td>
                <td class="num">-</td>
                <td class="num">-</td>
                <td class="num">{{ rp($opening) }}</td>
            </tr>
            @forelse ($lines as $line)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($line->journal->journal_date)->format('d/m/Y') }}</td>
                    <td>{{ $line->journal->journal_number }}</td>
                    <td>{{ $line->journal->description }}</td>
                    <td class="num">{{ (float) $line->debit > 0 ? rp($line->debit) : '-' }}</td>
                    <td class="num">{{ (float) $line->credit > 0 ? rp($line->credit) : '-' }}</td>
                    <td class="num bold">{{ rp($line->running_balance) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align: center; color: #64748b;">Tidak ada mutasi jurnal pada periode ini.</td></tr>
            @endforelse
            <tr class="grand-row">
                <td>{{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</td>
                <td></td>
                <td>SALDO AKHIR PERIODE</td>
                <td class="num">{{ rp($totalDebit) }}</td>
                <td class="num">{{ rp($totalCredit) }}</td>
                <td class="num">{{ rp($closing) }}</td>
            </tr>
        </tbody>
    </table>
@endsection

