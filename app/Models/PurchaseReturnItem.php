<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseReturnItem extends Model
{
    protected $fillable = [
        'purchase_return_id',
        'purchase_order_item_id',
        'product_batch_id',
        'product_unit_id',
        'conversion_factor',
        'qty',
        'qty_base',
    ];

    protected $casts = [
        'conversion_factor' => 'decimal:4',
        'qty' => 'decimal:4',
        'qty_base' => 'integer',
    ];

    public function purchaseReturn()
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function productBatch()
    {
        return $this->belongsTo(ProductBatch::class);
    }

    public function productUnit()
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function value(?PurchaseOrderItem $poItem = null): float
    {
        $poItem ??= $this->purchaseOrderItem;

        if ((int) $this->qty_base > 0) {
            if ($this->product_unit_id && (int) $this->product_unit_id === (int) $poItem->product_unit_id) {
                return round((float) $this->qty * (float) $poItem->unit_price, 2);
            }

            $unitCost = $this->productBatch
                ? (float) $this->productBatch->unit_cost
                : $poItem->baseUnitCost();

            return round((int) $this->qty_base * $unitCost, 2);
        }

        return round((float) $this->qty * (float) $poItem->unit_price, 2);
    }
}
