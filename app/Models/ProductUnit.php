<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class ProductUnit extends Model
{
    use Auditable;

    protected $fillable = [
        'product_id',
        'unit_id',
        'conversion_factor',
        'selling_price',
        'is_default_purchase',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'conversion_factor' => 'decimal:4',
        'selling_price' => 'decimal:2',
        'is_default_purchase' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function label(): string
    {
        return $this->product->name . ' / ' . $this->unit->name;
    }
}
