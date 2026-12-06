<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\JournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManualJournalController extends Controller
{
    public function __construct(private JournalService $journal) {}

    public function create()
    {
        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        return view('journals.create', compact('accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'journal_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', Rule::exists('accounts', 'id')->where('is_active', true)],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ], [
            'lines.required' => 'Tambahkan minimal 2 baris jurnal.',
            'lines.min' => 'Jurnal umum minimal terdiri dari 2 baris.',
            'lines.*.account_id.exists' => 'Akun yang dipilih tidak ditemukan atau sedang nonaktif.',
        ]);

        $accounts = Account::whereIn('id', collect($data['lines'])->pluck('account_id'))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $errors = [];
        $formattedLines = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach (array_values($data['lines']) as $idx => $line) {
            $rowNum = $idx + 1;
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit > 0 && $credit > 0) {
                $errors["lines.{$idx}.debit"] = "Baris ke-{$rowNum}: isi debit ATAU kredit saja, tidak boleh keduanya.";
                continue;
            }
            if ($debit <= 0 && $credit <= 0) {
                $errors["lines.{$idx}.debit"] = "Baris ke-{$rowNum}: nominal debit atau kredit harus lebih dari 0.";
                continue;
            }

            $account = $accounts->get((int) $line['account_id']);
            if (! $account) {
                $errors["lines.{$idx}.account_id"] = "Baris ke-{$rowNum}: akun tidak aktif atau tidak ditemukan.";
                continue;
            }

            $formattedLines[] = [
                'account' => $account->code,
                'debit' => $debit,
                'credit' => $credit,
                'memo' => ! empty($line['memo']) ? trim((string) $line['memo']) : null,
            ];
            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);
        if ($totalDebit <= 0 || abs($totalDebit - $totalCredit) >= 0.005) {
            throw ValidationException::withMessages([
                'lines' => sprintf(
                    'Jurnal tidak seimbang: Total Debit (%s) harus sama dengan Total Kredit (%s).',
                    rp($totalDebit),
                    rp($totalCredit),
                ),
            ]);
        }

        $journal = DB::transaction(fn () => $this->journal->post(
            $data['journal_date'],
            trim($data['description']),
            $formattedLines,
            null,
            null,
            'manual',
        ));

        return redirect()->route('reports.journals')
            ->with('success', "Jurnal manual {$journal->journal_number} berhasil diposting.");
    }
}

