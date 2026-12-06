<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\PurchaseOrder;
use App\Services\ReportService;
use App\Support\Accounts;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /** Jurnal Umum: semua jurnal beserta barisnya, untuk membuktikan setiap entri seimbang. */
    public function journals(Request $request)
    {
        [$from, $to] = $this->period($request);

        $base = Journal::whereBetween('journal_date', [$from, $to])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('journal_number', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%")));

        if ($request->query('export') === 'csv') {
            $all = (clone $base)->with(['lines.account'])
                ->orderBy('journal_date')->orderBy('id')
                ->get();

            $rows = [];
            foreach ($all as $journal) {
                $jDate = \Carbon\Carbon::parse($journal->journal_date)->format('Y-m-d');
                foreach ($journal->lines as $line) {
                    $rows[] = [
                        $jDate,
                        $journal->journal_number,
                        $journal->description,
                        $line->account->code,
                        $line->account->name,
                        number_format((float) $line->debit, 2, '.', ''),
                        number_format((float) $line->credit, 2, '.', ''),
                        $line->memo ?? '',
                    ];
                }
            }

            return $this->csvDownload(
                "jurnal-umum-{$from}-sd-{$to}.csv",
                ['Tanggal', 'No. Jurnal', 'Deskripsi', 'Kode Akun', 'Nama Akun', 'Debit', 'Kredit', 'Memo'],
                $rows,
            );
        }

        $journals = (clone $base)->with(['lines.account', 'reversalOf'])
            ->orderBy('journal_date')->orderBy('id')
            ->paginate(30)->withQueryString();

        $totals = JournalLine::whereIn('journal_id', (clone $base)->select('id'))
            ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();

        return view('reports.journals', [
            'journals' => $journals,
            'from' => $from,
            'to' => $to,
            'totalDebit' => round((float) $totals->d, 2),
            'totalCredit' => round((float) $totals->c, 2),
        ]);
    }

    /** Buku Besar per akun dengan saldo awal dan saldo berjalan. */
    public function ledger(Request $request)
    {
        [$from, $to] = $this->period($request);
        $accounts = Account::orderBy('code')->get();
        $account = $accounts->firstWhere('id', (int) $request->account_id) ?? $accounts->first();

        $opening = $account->balance(\Carbon\Carbon::parse($from)->subDay()->toDateString());

        $lines = JournalLine::with('journal')
            ->where('account_id', $account->id)
            ->whereHas('journal', fn ($q) => $q->whereBetween('journal_date', [$from, $to]))
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->orderBy('journals.journal_date')->orderBy('journals.id')->orderBy('journal_lines.id')
            ->select('journal_lines.*')
            ->get();

        $running = $opening;
        foreach ($lines as $line) {
            $delta = (float) $line->debit - (float) $line->credit;
            $running = round($running + ($account->normal_balance === 'debit' ? $delta : -$delta), 2);
            $line->running_balance = $running;
        }

        $totalDebit = round((float) $lines->sum('debit'), 2);
        $totalCredit = round((float) $lines->sum('credit'), 2);

        if ($request->query('export') === 'csv') {
            $rows = [[
                $from,
                '',
                'SALDO AWAL',
                '0.00',
                '0.00',
                number_format($opening, 2, '.', ''),
            ]];
            foreach ($lines as $line) {
                $rows[] = [
                    \Carbon\Carbon::parse($line->journal->journal_date)->format('Y-m-d'),
                    $line->journal->journal_number,
                    $line->journal->description,
                    number_format((float) $line->debit, 2, '.', ''),
                    number_format((float) $line->credit, 2, '.', ''),
                    number_format((float) $line->running_balance, 2, '.', ''),
                ];
            }
            $rows[] = [
                $to,
                '',
                'SALDO AKHIR',
                number_format($totalDebit, 2, '.', ''),
                number_format($totalCredit, 2, '.', ''),
                number_format($running, 2, '.', ''),
            ];

            return $this->csvDownload(
                "buku-besar-{$account->code}-{$from}-sd-{$to}.csv",
                ['Tanggal', 'No. Jurnal', 'Keterangan', 'Debit', 'Kredit', 'Saldo Berjalan'],
                $rows,
            );
        }

        return view('reports.ledger', [
            'accounts' => $accounts,
            'account' => $account,
            'from' => $from,
            'to' => $to,
            'opening' => $opening,
            'lines' => $lines,
            'closing' => $running,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
        ]);
    }

    public function trialBalance(Request $request)
    {
        $asOf = $request->date('as_of')?->toDateString() ?? today()->toDateString();
        $tb = $this->reports->trialBalance($asOf);

        if ($request->query('export') === 'csv') {
            $rows = $tb['rows']->map(fn ($r) => [
                $r->account->code,
                $r->account->name,
                number_format((float) $r->tb_debit, 2, '.', ''),
                number_format((float) $r->tb_credit, 2, '.', ''),
            ])->all();
            $rows[] = [
                '',
                'TOTAL',
                number_format((float) $tb['total_debit'], 2, '.', ''),
                number_format((float) $tb['total_credit'], 2, '.', ''),
            ];

            return $this->csvDownload(
                "neraca-saldo-{$asOf}.csv",
                ['Kode Akun', 'Nama Akun', 'Debit', 'Kredit'],
                $rows,
            );
        }

        return view('reports.trial-balance', ['asOf' => $asOf] + $tb);
    }

    public function incomeStatement(Request $request)
    {
        [$from, $to] = $this->period($request);
        $is = $this->reports->incomeStatement($from, $to);

        if ($request->query('export') === 'csv') {
            $rows = [
                ['Pendapatan', 'Penjualan Kotor', number_format((float) $is['sales'], 2, '.', '')],
                ['Pendapatan', 'Retur Penjualan', number_format(-(float) $is['sales_returns'], 2, '.', '')],
                ['Pendapatan', 'Penjualan Bersih', number_format((float) $is['net_sales'], 2, '.', '')],
                ['HPP', 'Harga Pokok Penjualan', number_format((float) $is['cogs'], 2, '.', '')],
                ['Laba Kotor', 'Laba Kotor', number_format((float) $is['gross_profit'], 2, '.', '')],
            ];
            foreach ($is['expenses'] as $exp) {
                $rows[] = ['Beban', "{$exp->account->code} - {$exp->account->name}", number_format((float) $exp->balance, 2, '.', '')];
            }
            $rows[] = ['Beban', 'Total Beban Operasional', number_format((float) $is['total_expenses'], 2, '.', '')];
            $rows[] = ['Ringkasan', $is['net_income'] >= 0 ? 'Laba Bersih' : 'Rugi Bersih', number_format((float) $is['net_income'], 2, '.', '')];

            return $this->csvDownload(
                "laba-rugi-{$from}-sd-{$to}.csv",
                ['Kategori', 'Komponen', 'Jumlah'],
                $rows,
            );
        }

        return view('reports.income-statement', ['from' => $from, 'to' => $to] + $is);
    }

    public function balanceSheet(Request $request)
    {
        $asOf = $request->date('as_of')?->toDateString() ?? today()->toDateString();
        $bs = $this->reports->balanceSheet($asOf);

        if ($request->query('export') === 'csv') {
            $rows = [];
            foreach ($bs['assets'] as $asset) {
                $rows[] = ['Aset', $asset->account->code, $asset->account->name, number_format((float) $asset->balance, 2, '.', '')];
            }
            $rows[] = ['Aset', '', 'Total Aset', number_format((float) $bs['total_assets'], 2, '.', '')];

            foreach ($bs['liabilities'] as $liability) {
                $rows[] = ['Kewajiban', $liability->account->code, $liability->account->name, number_format((float) $liability->balance, 2, '.', '')];
            }
            $rows[] = ['Kewajiban', '', 'Total Kewajiban', number_format((float) $bs['total_liabilities'], 2, '.', '')];

            foreach ($bs['equity'] as $eq) {
                $rows[] = ['Ekuitas', $eq->account->code, $eq->account->name, number_format((float) $eq->signed, 2, '.', '')];
            }
            $rows[] = ['Ekuitas', '', 'Laba/(Rugi) Berjalan', number_format((float) $bs['current_earnings'], 2, '.', '')];
            $rows[] = ['Ekuitas', '', 'Total Ekuitas', number_format((float) $bs['total_equity'], 2, '.', '')];
            $rows[] = ['Ringkasan', '', 'Total Kewajiban & Ekuitas', number_format((float) ($bs['total_liabilities'] + $bs['total_equity']), 2, '.', '')];

            return $this->csvDownload(
                "neraca-{$asOf}.csv",
                ['Kelompok', 'Kode Akun', 'Nama Akun', 'Saldo'],
                $rows,
            );
        }

        return view('reports.balance-sheet', ['asOf' => $asOf] + $bs);
    }

    /** Buku Utang Supplier: daftar PO yang masih memiliki sisa utang + rekonsiliasi akun 2-1100. */
    public function payables(Request $request)
    {
        $openPos = PurchaseOrder::with(['supplier', ...PurchaseOrder::SUMMARY_RELATIONS])
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (PurchaseOrder $po) => $po->outstandingAmount() > 0.005)
            ->values();

        $suppliers = $openPos->groupBy('supplier_id')->map(function ($pos) {
            $supplier = $pos->first()->supplier;

            return (object) [
                'supplier' => $supplier,
                'po_count' => $pos->count(),
                'payable_total' => round($pos->sum(fn ($po) => $po->payableAmount()), 2),
                'paid_total' => round($pos->sum(fn ($po) => $po->paidAmount()), 2),
                'outstanding_total' => round($pos->sum(fn ($po) => $po->outstandingAmount()), 2),
                'orders' => $pos,
            ];
        })->sortByDesc('outstanding_total')->values();

        $totalPayable = round($suppliers->sum('payable_total'), 2);
        $totalPaid = round($suppliers->sum('paid_total'), 2);
        $totalOutstanding = round($suppliers->sum('outstanding_total'), 2);
        $ledgerPayableBalance = round(Account::where('code', Accounts::UTANG_USAHA)->first()?->balance() ?? 0.0, 2);

        if ($request->query('export') === 'csv') {
            $rows = [];
            foreach ($suppliers as $group) {
                foreach ($group->orders as $po) {
                    $rows[] = [
                        $group->supplier->code,
                        $group->supplier->name,
                        $po->po_number,
                        $po->order_date->format('Y-m-d'),
                        $po->statusLabel(),
                        number_format($po->payableAmount(), 2, '.', ''),
                        number_format($po->paidAmount(), 2, '.', ''),
                        number_format($po->outstandingAmount(), 2, '.', ''),
                    ];
                }
            }
            $rows[] = [
                '',
                'TOTAL SISA UTANG PO',
                '',
                '',
                '',
                number_format($totalPayable, 2, '.', ''),
                number_format($totalPaid, 2, '.', ''),
                number_format($totalOutstanding, 2, '.', ''),
            ];
            $rows[] = [
                Accounts::UTANG_USAHA,
                'SALDO AKUN UTANG USAHA (BUKU BESAR)',
                '',
                '',
                '',
                '',
                '',
                number_format($ledgerPayableBalance, 2, '.', ''),
            ];

            return $this->csvDownload(
                'buku-utang-supplier-' . today()->toDateString() . '.csv',
                ['Kode Supplier', 'Nama Supplier', 'No. PO', 'Tanggal PO', 'Status PO', 'Utang Diakui', 'Sudah Dibayar', 'Sisa Utang'],
                $rows,
            );
        }

        return view('reports.payables', [
            'suppliers' => $suppliers,
            'totalPayable' => $totalPayable,
            'totalPaid' => $totalPaid,
            'totalOutstanding' => $totalOutstanding,
            'ledgerPayableBalance' => $ledgerPayableBalance,
        ]);
    }

    /** @return array{0: string, 1: string} */
    private function period(Request $request): array
    {
        $from = $request->date('from')?->toDateString() ?? today()->startOfMonth()->toDateString();
        $to = $request->date('to')?->toDateString() ?? today()->toDateString();

        return $from > $to ? [$to, $from] : [$from, $to];
    }

    /**
     * Stream CSV file with UTF-8 BOM so Microsoft Excel renders Indonesian text & columns cleanly.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    private function csvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
