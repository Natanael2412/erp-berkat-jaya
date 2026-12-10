<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $fillable = ['purchase_order_id', 'product_unit_id', 'conversion_factor', 'qty_ordered', 'unit_price'];

    protected $casts = [
        'conversion_factor' => 'decimal:4',
        'qty_ordered' => 'decimal:4',
        'unit_price' => 'decimal:2',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function productUnit()
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function receiptItems()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function returnItems()
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    /** Qty diterima bersih (datang - ditolak), dalam satuan beli. */
    public function qtyAccepted(): float
    {
        return round($this->receiptItems->sum(fn ($r) => (float) $r->qty_received - (float) $r->qty_rejected), 4);
    }

    public function qtyRejected(): float
    {
        return round((float) $this->receiptItems->sum('qty_rejected'), 4);
    }

    public function qtyAcceptedBase(): int
    {
        return (int) round($this->qtyAccepted() * (float) $this->conversion_factor);
    }

    public function qtyReturnedBase(): int
    {
        return (int) $this->returnItems->sum(function (PurchaseReturnItem $r) {
            $ret = $r->purchaseReturn;
            if ($ret && $ret->settlement_type === 'replacement' && $ret->status === 'completed') {
                return 0;
            }

            if ((int) $r->qty_base > 0) {
                return (int) $r->qty_base;
            }

            return (int) round((float) $r->qty * (float) $this->conversion_factor);
        });
    }

    public function qtyReturnableBase(): int
    {
        return max(0, $this->qtyAcceptedBase() - $this->qtyReturnedBase());
    }

    public function qtyReturned(): float
    {
        $factor = max(1.0, (float) $this->conversion_factor);

        return round($this->qtyReturnedBase() / $factor, 4);
    }

    public function qtyRemaining(): float
    {
        return max(0, round((float) $this->qty_ordered - $this->qtyAccepted(), 4));
    }

    /** Qty yang masih bisa diretur ke supplier (dalam satuan beli PO). */
    public function qtyReturnable(): float
    {
        $factor = max(1.0, (float) $this->conversion_factor);

        return max(0, round($this->qtyReturnableBase() / $factor, 4));
    }

    public function receivedValue(): float
    {
        return round($this->receiptItems->sum(fn ($r) => $r->value($this)), 2);
    }

    public function debtCutReturnedValue(): float
    {
        return round($this->returnItems->sum(function (PurchaseReturnItem $r) {
            $ret = $r->purchaseReturn;
            $settlement = $ret?->settlement_type ?? 'debt_cut';
            $status = $ret?->status ?? 'completed';

            if ($settlement !== 'debt_cut' || $status !== 'completed') {
                return 0.0;
            }

            return $r->value($this);
        }), 2);
    }

    public function returnedValue(): float
    {
        return $this->debtCutReturnedValue();
    }

    /** Biaya per satuan dasar. */
    public function baseUnitCost(): float
    {
        return round((float) $this->unit_price / (float) $this->conversion_factor, 4);
    }
}
