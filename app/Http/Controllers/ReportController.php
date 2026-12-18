<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\OpeningBalanceItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\ReportService;
use App\Support\Accounts;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /** Jurnal Umum: semua jurnal beserta barisnya, untuk membuktikan setiap entri seimbang. */
    public function journals(Request $request)
    {
        $period = $this->resolvePeriod($request);
        [$from, $to] = [$period['start_date'], $period['end_date']];

        $base = Journal::whereBetween('journal_date', [$from, $to])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('journal_number', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%")));

        if ($request->query('export') === 'csv') {
            $all = (clone $base)->with(['lines.account'])
                ->orderBy('journal_date')->orderBy('id')
                ->get();

            $rows = [];
            foreach ($all as $journal) {
                $jDate = Carbon::parse($journal->journal_date)->format('Y-m-d');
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

        $totals = JournalLine::whereIn('journal_id', (clone $base)->select('id'))
            ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();
        $totalDebit = round((float) $totals->d, 2);
        $totalCredit = round((float) $totals->c, 2);

        if ($request->query('export') === 'pdf') {
            $all = (clone $base)->with(['lines.account', 'reversalOf'])
                ->orderBy('journal_date')->orderBy('id')
                ->get();

            return $this->pdfDownload("jurnal-umum-{$from}-sd-{$to}.pdf", 'reports.pdf.journals', [
                'journals' => $all,
                'from' => $from,
                'to' => $to,
                'period' => $period,
                'totalDebit' => $totalDebit,
                'totalCredit' => $totalCredit,
            ]);
        }

        $journals = (clone $base)->with(['lines.account', 'reversalOf', 'creator'])
            ->orderBy('journal_date')->orderBy('id')
            ->paginate(30)->withQueryString();

        return view('reports.journals', [
            'journals' => $journals,
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
        ]);
    }

    /** Buku Besar per akun dengan saldo awal (< start_date) dan saldo berjalan. */
    public function ledger(Request $request)
    {
        $period = $this->resolvePeriod($request);
        [$from, $to] = [$period['start_date'], $period['end_date']];
        $accounts = Account::orderBy('code')->get();
        $account = $accounts->firstWhere('id', (int) $request->account_id) ?? $accounts->first();

        $opening = $account->balance(Carbon::parse($from)->subDay()->toDateString());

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
                    Carbon::parse($line->journal->journal_date)->format('Y-m-d'),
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

        $viewData = [
            'accounts' => $accounts,
            'account' => $account,
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'opening' => $opening,
            'lines' => $lines,
            'closing' => $running,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
        ];

        if ($request->query('export') === 'pdf') {
            return $this->pdfDownload("buku-besar-{$account->code}-{$from}-sd-{$to}.pdf", 'reports.pdf.ledger', $viewData);
        }

        return view('reports.ledger', $viewData);
    }

    public function trialBalance(Request $request)
    {
        $period = $this->resolvePeriod($request, true);
        $asOf = $period['end_date'];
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

        $viewData = ['asOf' => $asOf, 'period' => $period] + $tb;

        if ($request->query('export') === 'pdf') {
            return $this->pdfDownload("neraca-saldo-{$asOf}.pdf", 'reports.pdf.trial-balance', $viewData);
        }

        return view('reports.trial-balance', $viewData);
    }

    public function incomeStatement(Request $request)
    {
        $period = $this->resolvePeriod($request);
        [$from, $to] = [$period['start_date'], $period['end_date']];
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

        $viewData = ['from' => $from, 'to' => $to, 'period' => $period] + $is;

        if ($request->query('export') === 'pdf') {
            return $this->pdfDownload("laba-rugi-{$from}-sd-{$to}.pdf", 'reports.pdf.income-statement', $viewData);
        }

        return view('reports.income-statement', $viewData);
    }

    public function balanceSheet(Request $request)
    {
        $period = $this->resolvePeriod($request, true);
        $asOf = $period['end_date'];
        $bs = $this->reports->balanceSheet($asOf, $period['mode']);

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
            if (abs((float) $bs['retained_earnings']) >= 0.01) {
                $rows[] = ['Ekuitas', Accounts::LABA_DITAHAN, 'Laba Ditahan', number_format((float) $bs['retained_earnings'], 2, '.', '')];
            }
            if ($bs['mode'] === 'yearly') {
                $rows[] = ['Ekuitas', '', 'Laba Rugi Tahun Berjalan', number_format((float) $bs['ytd_earnings'], 2, '.', '')];
            } else {
                $rows[] = ['Ekuitas', '', 'Laba Rugi Tahun Berjalan (YTD s.d. akhir bulan sebelumnya)', number_format((float) $bs['ytd_prior_earnings'], 2, '.', '')];
                $rows[] = ['Ekuitas', '', 'Laba Rugi Bulan Berjalan', number_format((float) $bs['current_month_earnings'], 2, '.', '')];
            }
            $rows[] = ['Ekuitas', '', 'Total Ekuitas', number_format((float) $bs['total_equity'], 2, '.', '')];
            $rows[] = ['Ringkasan', '', 'Total Kewajiban & Ekuitas', number_format((float) ($bs['total_liabilities'] + $bs['total_equity']), 2, '.', '')];

            return $this->csvDownload(
                "neraca-{$asOf}.csv",
                ['Kelompok', 'Kode Akun', 'Nama Akun', 'Saldo'],
                $rows,
            );
        }

        $viewData = ['asOf' => $asOf, 'period' => $period] + $bs;

        if ($request->query('export') === 'pdf') {
            return $this->pdfDownload("neraca-{$asOf}.pdf", 'reports.pdf.balance-sheet', $viewData);
        }

        return view('reports.balance-sheet', $viewData);
    }

    /** Buku Utang Supplier: daftar PO terbuka + sisa Utang Awal terkunci + pencarian & filter supplier + rekonsiliasi akun 2-1100. */
    public function payables(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $qLower = mb_strtolower($q);
        $supplierId = $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null;
        $isFiltered = $q !== '' || $supplierId !== null;

        $allOpenPos = PurchaseOrder::with(['supplier', ...PurchaseOrder::SUMMARY_RELATIONS])
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (PurchaseOrder $po) => $po->outstandingAmount() > 0.005)
            ->values();

        $allOpeningPayables = OpeningBalanceItem::with('supplier')
            ->where('status', 'locked')
            ->where('item_type', 'payable')
            ->orderBy('id')
            ->get()
            ->filter(fn (OpeningBalanceItem $ob) => $ob->remainingAmount() > 0.005)
            ->values();

        $unfilteredOutstanding = round(
            $allOpenPos->sum(fn (PurchaseOrder $po) => $po->outstandingAmount())
            + $allOpeningPayables->sum(fn (OpeningBalanceItem $ob) => $ob->remainingAmount()),
            2,
        );

        $openPos = $allOpenPos->filter(function (PurchaseOrder $po) use ($supplierId, $qLower) {
            if ($supplierId !== null && (int) $po->supplier_id !== $supplierId) {
                return false;
            }
            if ($qLower !== '') {
                $haystack = mb_strtolower(
                    ($po->po_number ?? '') . ' ' . ($po->supplier?->name ?? '') . ' ' . ($po->supplier?->code ?? '')
                );

                return str_contains($haystack, $qLower);
            }

            return true;
        })->values();

        $openingPayables = $allOpeningPayables->filter(function (OpeningBalanceItem $ob) use ($supplierId, $qLower) {
            if ($supplierId !== null && (int) $ob->supplier_id !== $supplierId) {
                return false;
            }
            if ($qLower !== '') {
                $haystack = mb_strtolower(
                    ($ob->reference_number ?? '') . ' ' . ($ob->supplier?->name ?? '') . ' ' . ($ob->supplier?->code ?? '')
                );

                return str_contains($haystack, $qLower);
            }

            return true;
        })->values();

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

        $obPayableTotal = round((float) $openingPayables->sum('amount'), 2);
        $obPaidTotal = round((float) $openingPayables->sum('paid_amount'), 2);
        $obOutstandingTotal = round($openingPayables->sum(fn (OpeningBalanceItem $ob) => $ob->remainingAmount()), 2);

        $totalPayable = round($suppliers->sum('payable_total') + $obPayableTotal, 2);
        $totalPaid = round($suppliers->sum('paid_total') + $obPaidTotal, 2);
        $totalOutstanding = round($suppliers->sum('outstanding_total') + $obOutstandingTotal, 2);
        $ledgerPayableBalance = round(Account::where('code', Accounts::UTANG_USAHA)->first()?->balance() ?? 0.0, 2);
        $allSuppliers = Supplier::orderBy('name')->get();

        if ($request->query('export') === 'csv') {
            $rows = [];
            foreach ($openingPayables as $ob) {
                $rows[] = [
                    $ob->supplier?->code ?? '-',
                    $ob->supplier?->name ?? 'Utang Saldo Awal',
                    $ob->reference_number ?: 'SALDO-AWAL',
                    $ob->cutoff_date->format('Y-m-d'),
                    'Utang Saldo Awal',
                    number_format((float) $ob->amount, 2, '.', ''),
                    number_format((float) $ob->paid_amount, 2, '.', ''),
                    number_format($ob->remainingAmount(), 2, '.', ''),
                ];
            }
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
                'TOTAL SISA UTANG SUPPLIER (PO + SALDO AWAL)',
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
                ['Kode Supplier', 'Nama Supplier', 'No. PO / Ref', 'Tanggal', 'Status', 'Utang Diakui', 'Sudah Dibayar', 'Sisa Utang'],
                $rows,
            );
        }

        $viewData = [
            'suppliers' => $suppliers,
            'openingPayables' => $openingPayables,
            'allSuppliers' => $allSuppliers,
            'q' => $q,
            'supplierId' => $supplierId,
            'isFiltered' => $isFiltered,
            'unfilteredOutstanding' => $unfilteredOutstanding,
            'totalPayable' => $totalPayable,
            'totalPaid' => $totalPaid,
            'totalOutstanding' => $totalOutstanding,
            'ledgerPayableBalance' => $ledgerPayableBalance,
        ];

        if ($request->query('export') === 'pdf') {
            return $this->pdfDownload('buku-utang-supplier-' . today()->toDateString() . '.pdf', 'reports.pdf.payables', $viewData);
        }

        return view('reports.payables', $viewData);
    }

    /**
     * Resolusi Mode Periode fleksibel: Bulanan, Tahunan, atau Rentang Kustom.
     * Tetap mendukung parameter lama `from`, `to`, dan `as_of` tanpa `period_mode`.
     *
     * @return array{mode: string, month: int, year: int, start_date: string, end_date: string, label: string}
     */
    private function resolvePeriod(Request $request, bool $asOfStyle = false): array
    {
        $requestedMode = $request->input('period_mode') ?: $request->input('mode');
        $hasCustomRange = $request->filled('start_date') || $request->filled('end_date') || $request->filled('from') || $request->filled('to');
        $hasAsOf = $request->filled('as_of');

        if (! $requestedMode) {
            if ($hasCustomRange || ($asOfStyle && $hasAsOf)) {
                $mode = 'custom';
            } else {
                $mode = 'monthly';
            }
        } else {
            $mode = in_array($requestedMode, ['monthly', 'yearly', 'custom'], true) ? $requestedMode : 'monthly';
        }

        $now = today();
        $month = max(1, min(12, (int) ($request->input('month') ?: $now->month)));
        $year = max(2000, min(2100, (int) ($request->input('year') ?: $now->year)));

        if ($mode === 'monthly') {
            $base = Carbon::create($year, $month, 1);
            $start = $base->copy()->startOfMonth()->toDateString();
            $end = $base->copy()->endOfMonth()->toDateString();
            $label = 'Bulan ' . $base->translatedFormat('F Y');
        } elseif ($mode === 'yearly') {
            $start = "{$year}-01-01";
            $end = "{$year}-12-31";
            $label = "Tahun {$year}";
        } else {
            $endDate = $request->date('end_date')
                ?? $request->date('to')
                ?? ($asOfStyle ? $request->date('as_of') : null)
                ?? $now;
            $startDate = $request->date('start_date')
                ?? $request->date('from')
                ?? $endDate->copy()->startOfMonth();

            $start = $startDate->toDateString();
            $end = $endDate->toDateString();
            if ($start > $end) {
                [$start, $end] = [$end, $start];
            }
            $month = Carbon::parse($end)->month;
            $year = Carbon::parse($end)->year;
            $label = Carbon::parse($start)->translatedFormat('d F Y') . ' s/d ' . Carbon::parse($end)->translatedFormat('d F Y');
        }

        return [
            'mode' => $mode,
            'month' => $month,
            'year' => $year,
            'start_date' => $start,
            'end_date' => $end,
            'label' => $label,
        ];
    }

    /**
     * Render Blade HTML view ke file PDF A4 menggunakan Dompdf.
     */
    private function pdfDownload(string $filename, string $view, array $data): Response
    {
        $html = view($view, $data)->render();

        $dompdfDir = storage_path('framework/cache/dompdf');
        if (! is_dir($dompdfDir)) {
            @mkdir($dompdfDir, 0775, true);
        }

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('tempDir', $dompdfDir);
        $options->set('fontCache', $dompdfDir);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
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
