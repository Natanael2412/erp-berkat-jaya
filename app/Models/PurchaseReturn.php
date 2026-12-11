<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    use Auditable;

    public const SETTLEMENT_TYPES = [
        'debt_cut' => 'Potong Utang Supplier',
        'refund' => 'Refund Kas/Bank',
        'replacement' => 'Tukar Barang 1:1',
    ];

    public const STATUSES = [
        'completed' => 'Selesai',
        'pending_replacement' => 'Menunggu Pengganti',
    ];

    protected $fillable = [
        'return_number',
        'purchase_order_id',
        'goods_receipt_id',
        'return_date',
        'reason',
        'settlement_type',
        'status',
        'refund_account_id',
        'resolved_at',
        'resolved_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'return_date' => \App\Casts\DateOnly::class,
        'resolved_at' => 'datetime',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function refundAccount()
    {
        return $this->belongsTo(Account::class, 'refund_account_id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function journal()
    {
        return $this->morphOne(Journal::class, 'source');
    }

    public function journals()
    {
        return $this->morphMany(Journal::class, 'source');
    }

    public function settlementLabel(): string
    {
        return self::SETTLEMENT_TYPES[$this->settlement_type] ?? (string) $this->settlement_type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}
