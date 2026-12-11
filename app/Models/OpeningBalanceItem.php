<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class OpeningBalanceItem extends Model
{
    use Auditable;

    public const STATUSES = [
        'draft' => 'Draft',
        'locked' => 'Terkunci',
    ];

    public const ITEM_TYPES = [
        'cash_bank' => 'Kas & Bank',
        'other_asset' => 'Aset Lainnya',
        'inventory' => 'Persediaan Barang',
        'payable' => 'Utang Usaha Awal',
        'receivable' => 'Piutang Usaha Awal',
    ];

    protected $fillable = [
        'cutoff_date',
        'status',
        'item_type',
        'account_id',
        'product_id',
        'product_batch_id',
        'supplier_id',
        'counterparty_name',
        'reference_number',
        'due_date',
        'qty',
        'unit_cost',
        'amount',
        'paid_amount',
        'journal_id',
        'notes',
        'created_by',
        'updated_by',
        'locked_at',
        'locked_by',
    ];

    protected $casts = [
        'cutoff_date' => DateOnly::class,
        'due_date' => DateOnly::class,
        'locked_at' => 'datetime',
        'qty' => 'integer',
        'unit_cost' => 'decimal:4',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productBatch()
    {
        return $this->belongsTo(ProductBatch::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function locker()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function settlementJournals()
    {
        return $this->morphMany(Journal::class, 'source');
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->amount - (float) $this->paid_amount, 2));
    }

    public function isSettled(): bool
    {
        return $this->remainingAmount() <= 0.005;
    }

    public function paymentStatusLabel(): string
    {
        if ($this->isSettled()) {
            return 'Lunas';
        }

        return (float) $this->paid_amount > 0 ? 'Dicicil' : 'Belum Dibayar';
    }
}

