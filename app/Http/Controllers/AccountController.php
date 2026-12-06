<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index()
    {
        $accounts = Account::withCount('lines')->orderBy('code')->get();

        return view('accounts.index', compact('accounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'normal_balance' => ['required', Rule::in(['debit', 'credit'])],
            'is_cash' => ['nullable', 'boolean'],
        ]);

        Account::create([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'type' => $data['type'],
            'normal_balance' => $data['normal_balance'],
            'is_cash' => $request->boolean('is_cash'),
            'is_active' => true,
        ]);

        return back()->with('success', 'Akun berhasil ditambahkan ke Bagan Akun.');
    }

    public function update(Request $request, Account $account)
    {
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:10', Rule::unique('accounts', 'code')->ignore($account->id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['sometimes', 'required', Rule::in(array_keys(Account::TYPES))],
            'normal_balance' => ['sometimes', 'required', Rule::in(['debit', 'credit'])],
            'is_cash' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newCode = array_key_exists('code', $data) ? trim($data['code']) : $account->code;
        $newName = trim($data['name']);
        $newType = $data['type'] ?? $account->type;
        $newNormalBalance = $data['normal_balance'] ?? $account->normal_balance;
        $newIsCash = $request->has('is_cash') ? $request->boolean('is_cash') : (bool) $account->is_cash;
        $newIsActive = $request->has('is_active') ? $request->boolean('is_active') : (bool) $account->is_active;

        if ($account->isSystemAccount()) {
            if (
                $newCode !== $account->code
                || $newType !== $account->type
                || $newNormalBalance !== $account->normal_balance
                || $newIsCash !== (bool) $account->is_cash
                || ! $newIsActive
            ) {
                throw ValidationException::withMessages([
                    'account' => "Akun sistem {$account->code} ({$account->name}) tidak dapat dinonaktifkan atau diubah kode, tipe, saldo normal, maupun status kasnya.",
                ]);
            }

            $account->update(['name' => $newName]);

            return back()->with('success', "Nama akun sistem {$account->code} diperbarui.");
        }

        if ($account->lines()->exists()) {
            if (
                $newCode !== $account->code
                || $newType !== $account->type
                || $newNormalBalance !== $account->normal_balance
            ) {
                throw ValidationException::withMessages([
                    'account' => "Akun {$account->code} sudah memiliki mutasi jurnal sehingga kode, tipe, dan saldo normalnya dikunci.",
                ]);
            }

            $account->update([
                'name' => $newName,
                'is_cash' => $newIsCash,
                'is_active' => $newIsActive,
            ]);

            return back()->with('success', "Akun {$account->code} diperbarui.");
        }

        $account->update([
            'code' => $newCode,
            'name' => $newName,
            'type' => $newType,
            'normal_balance' => $newNormalBalance,
            'is_cash' => $newIsCash,
            'is_active' => $newIsActive,
        ]);

        return back()->with('success', "Akun {$account->code} diperbarui.");
    }
}

