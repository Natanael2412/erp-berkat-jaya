<?php

namespace App\Services;

use App\Models\Account;
use App\Support\Accounts;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan keuangan diturunkan 100% dari journal_lines (bukan dari tabel transaksi),
 * sehingga buku besar menjadi satu-satunya sumber angka laporan.
 */
class ReportService
{
    /**
     * Saldo setiap akun dalam rentang tanggal (inklusif).
     *
     * @return Collection<int, object{account: Account, debit: float, credit: float, balance: float}>
     */
    public function accountTotals(?string $from = null, ?string $to = null): Collection
    {
        $sums = DB::table('journal_lines')
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->when($from, fn ($q) => $q->where('journals.journal_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('journals.journal_date', '<=', $to))
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id, SUM(journal_lines.debit) AS d, SUM(journal_lines.credit) AS c')
            ->get()
            ->keyBy('account_id');

        return Account::orderBy('code')->get()->map(function (Account $a) use ($sums) {
            $d = round((float) ($sums[$a->id]->d ?? 0), 2);
            $c = round((float) ($sums[$a->id]->c ?? 0), 2);
            $net = $a->normal_balance === 'debit' ? $d - $c : $c - $d;

            return (object) ['account' => $a, 'debit' => $d, 'credit' => $c, 'balance' => round($net, 2)];
        });
    }

    /**
     * Hitung net Laba/(Rugi) murni (Pendapatan - Beban) pada rentang tanggal inklusif.
     */
    public function netIncomeBetween(?string $from, ?string $to): float
    {
        if ($from !== null && $to !== null && $from > $to) {
            return 0.0;
        }

        $t = $this->accountTotals($from, $to);

        $revenue = $t->filter(fn ($r) => $r->account->type === 'revenue')
            ->sum(fn ($r) => $r->account->normal_balance === 'credit' ? $r->balance : -$r->balance);

        $expense = $t->filter(fn ($r) => $r->account->type === 'expense')
            ->sum(fn ($r) => $r->account->normal_balance === 'debit' ? $r->balance : -$r->balance);

        return round($revenue - $expense, 2);
    }

    /** Neraca Saldo: tiap akun ditampilkan di kolom debit atau kredit sesuai saldo bersihnya. */
    public function trialBalance(string $asOf): array
    {
        $rows = $this->accountTotals(null, $asOf)
            ->filter(fn ($r) => $r->debit != 0 || $r->credit != 0)
            ->map(function ($r) {
                $net = round($r->debit - $r->credit, 2);
                $r->tb_debit = $net > 0 ? $net : 0;
                $r->tb_credit = $net < 0 ? -$net : 0;

                return $r;
            })->values();

        $totalDebit = round($rows->sum('tb_debit'), 2);
        $totalCredit = round($rows->sum('tb_credit'), 2);

        return [
            'rows' => $rows,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'balanced' => abs($totalDebit - $totalCredit) < 0.01,
        ];
    }

    /** Laporan Laba Rugi murni untuk rentang tanggal [from, to]. */
    public function incomeStatement(string $from, string $to): array
    {
        $t = $this->accountTotals($from, $to)->keyBy(fn ($r) => $r->account->code);
        $bal = fn (string $code) => $t[$code]->balance ?? 0.0;

        $sales = $bal(Accounts::PENJUALAN);
        $salesReturns = $bal(Accounts::RETUR_PENJUALAN);
        $otherRevenues = $t->filter(fn ($r) => $r->account->type === 'revenue'
            && ! in_array($r->account->code, [Accounts::PENJUALAN, Accounts::RETUR_PENJUALAN], true)
            && $r->balance != 0)->values();
        $otherRevenueTotal = round($otherRevenues->sum(fn ($r) => $r->account->normal_balance === 'credit' ? $r->balance : -$r->balance), 2);

        $netSales = round($sales - $salesReturns + $otherRevenueTotal, 2);
        $cogs = $bal(Accounts::HPP);
        $grossProfit = round($netSales - $cogs, 2);

        $expenses = $t->filter(fn ($r) => $r->account->type === 'expense' && $r->account->code !== Accounts::HPP && $r->balance != 0)->values();
        $totalExpenses = round($expenses->sum(fn ($r) => $r->account->normal_balance === 'debit' ? $r->balance : -$r->balance), 2);

        return [
            'sales' => $sales,
            'sales_returns' => $salesReturns,
            'other_revenues' => $otherRevenues,
            'net_sales' => $netSales,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'total_expenses' => $totalExpenses,
            'net_income' => round($grossProfit - $totalExpenses, 2),
        ];
    }

    /**
     * Laporan Posisi Keuangan (Neraca) per tanggal $asOf dengan pemisahan komponen Ekuitas:
     * - Modal Pemilik / Akun Ekuitas riil (selain Laba Ditahan)
     * - Laba Ditahan (saldo akun 3-1300 + net Laba Rugi seluruh jurnal < 01 Jan tahun $asOf)
     * - Mode 'monthly' / 'custom':
     *     * Laba Rugi Tahun Berjalan (YTD s.d. akhir bulan sebelumnya): 01 Jan .. akhir bulan sebelum $asOf (0 jika Januari)
     *     * Laba Rugi Bulan Berjalan: awal bulan $asOf .. $asOf
     * - Mode 'yearly':
     *     * Laba Rugi Tahun Berjalan: 01 Jan .. $asOf
     */
    public function balanceSheet(string $asOf, string $mode = 'monthly'): array
    {
        $end = Carbon::parse($asOf);
        $yearStart = $end->copy()->startOfYear()->toDateString();
        $beforeYear = $end->copy()->startOfYear()->subDay()->toDateString();
        $monthStart = $end->copy()->startOfMonth()->toDateString();
        $beforeMonth = $end->copy()->startOfMonth()->subDay()->toDateString();

        $t = $this->accountTotals(null, $asOf);

        $assets = $t->filter(fn ($r) => $r->account->type === 'asset')->values();
        $liabilities = $t->filter(fn ($r) => $r->account->type === 'liability')->values();

        $allEquityAccounts = $t->filter(fn ($r) => $r->account->type === 'equity')
            ->map(function ($r) {
                // Prive bersaldo normal debit: mengurangi ekuitas.
                $r->signed = $r->account->normal_balance === 'debit' ? -$r->balance : $r->balance;

                return $r;
            });

        $labaDitahanRow = $allEquityAccounts->first(fn ($r) => $r->account->code === Accounts::LABA_DITAHAN);
        $labaDitahanAccountSigned = $labaDitahanRow ? (float) $labaDitahanRow->signed : 0.0;

        $equity = $allEquityAccounts
            ->filter(fn ($r) => $r->account->code !== Accounts::LABA_DITAHAN)
            ->values();

        $priorYearsNetIncome = $this->netIncomeBetween(null, $beforeYear);
        $retainedEarnings = round($labaDitahanAccountSigned + $priorYearsNetIncome, 2);

        if ($mode === 'yearly') {
            $ytdEarnings = $this->netIncomeBetween($yearStart, $asOf);
            $ytdPriorEarnings = 0.0;
            $currentMonthEarnings = 0.0;
            $currentEarnings = $ytdEarnings;
        } else {
            $ytdPriorEarnings = $end->month === 1 ? 0.0 : $this->netIncomeBetween($yearStart, $beforeMonth);
            $currentMonthEarnings = $this->netIncomeBetween($monthStart, $asOf);
            $ytdEarnings = round($ytdPriorEarnings + $currentMonthEarnings, 2);
            $currentEarnings = $ytdEarnings;
        }

        $totalAssets = round($assets->sum('balance'), 2);
        $totalLiabilities = round($liabilities->sum('balance'), 2);
        $totalEquity = round($equity->sum('signed') + $retainedEarnings + $currentEarnings, 2);

        return [
            'mode' => $mode,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'retained_earnings' => $retainedEarnings,
            'ytd_prior_earnings' => $ytdPriorEarnings,
            'current_month_earnings' => $currentMonthEarnings,
            'ytd_earnings' => $ytdEarnings,
            'current_earnings' => $currentEarnings,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'balanced' => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01,
        ];
    }
}
