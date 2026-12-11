<?php

namespace App\Models;

use App\Support\Accounts;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use Auditable;

    protected $fillable = ['code', 'name', 'type', 'normal_balance', 'is_cash', 'is_active', 'updated_by'];

    protected $casts = [
        'is_cash' => 'boolean',
        'is_active' => 'boolean',
    ];

    public const TYPES = [
        'asset' => 'Aset',
        'liability' => 'Liabilitas',
        'equity' => 'Ekuitas',
        'revenue' => 'Pendapatan',
        'expense' => 'Beban',
    ];

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isSystemAccount(): bool
    {
        return in_array($this->code, Accounts::systemCodes(), true);
    }

    /** Saldo sesuai saldo normal akun (positif = sesuai saldo normal). */
    public function balance(?string $until = null, ?string $from = null): float
    {
        $query = $this->lines()->join('journals', 'journals.id', '=', 'journal_lines.journal_id');
        if ($from) {
            $query->where('journals.journal_date', '>=', $from);
        }
        if ($until) {
            $query->where('journals.journal_date', '<=', $until);
        }
        $row = $query->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();

        $net = (float) $row->d - (float) $row->c;

        return round($this->normal_balance === 'debit' ? $net : -$net, 2);
    }
}
