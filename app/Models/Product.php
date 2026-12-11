<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use Auditable;

    protected $fillable = [
        'sku',
        'name',
        'base_unit_id',
        'min_stock',
        'current_stock',
        'current_hpp',
        'is_active',
        'updated_by',
    ];

    public function auditIgnoredAttributes(): array
    {
        return ['current_stock', 'current_hpp', 'password', 'remember_token', 'created_at', 'updated_at', 'updated_by'];
    }

    protected $casts = [
        'min_stock' => 'decimal:4',
        'current_stock' => 'decimal:4',
        'current_hpp' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function baseUnit()
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    /** Semua satuan (termasuk satuan dasar dengan faktor 1). */
    public function units()
    {
        return $this->hasMany(ProductUnit::class)->orderBy('conversion_factor');
    }

    public function activeUnits()
    {
        return $this->units()->where('is_active', true);
    }

    /** Baris product_units untuk satuan dasar (faktor = 1). */
    public function baseProductUnit(): ?ProductUnit
    {
        return $this->units->firstWhere('unit_id', $this->base_unit_id);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function batches()
    {
        return $this->hasMany(ProductBatch::class)->orderBy('received_date')->orderBy('id');
    }

    public function availableBatches()
    {
        return $this->batches()->where('status', 'active')->whereRaw('remaining_qty - quarantined_qty > 0');
    }

    public function activeBatches()
    {
        return $this->batches()->where('status', 'active')->where('remaining_qty', '>', 0);
    }

    public function quarantinedStock(): int
    {
        if ($this->relationLoaded('activeBatches')) {
            return (int) $this->activeBatches->sum('quarantined_qty');
        }
        if ($this->relationLoaded('batches')) {
            return (int) $this->batches->where('status', 'active')->sum('quarantined_qty');
        }

        return (int) $this->batches()->where('status', 'active')->sum('quarantined_qty');
    }

    public function availableStock(): int
    {
        if ($this->relationLoaded('activeBatches')) {
            if ($this->activeBatches->isNotEmpty()) {
                return (int) $this->activeBatches->sum(fn (ProductBatch $b) => $b->available_qty);
            }
        } elseif ($this->relationLoaded('availableBatches')) {
            if ($this->availableBatches->isNotEmpty()) {
                return (int) $this->availableBatches->sum(fn (ProductBatch $b) => $b->available_qty);
            }
        } elseif ($this->relationLoaded('batches')) {
            $active = $this->batches->where('status', 'active')->where('remaining_qty', '>', 0);
            if ($active->isNotEmpty()) {
                return (int) $active->sum(fn (ProductBatch $b) => $b->available_qty);
            }
        }

        return max(0, (int) round((float) $this->current_stock) - $this->quarantinedStock());
    }

    public function defaultPurchaseUnit(): ?ProductUnit
    {
        $units = $this->relationLoaded('activeUnits')
            ? $this->activeUnits
            : ($this->relationLoaded('units') ? $this->units->where('is_active', true) : $this->activeUnits()->get());

        return $units->firstWhere('is_default_purchase', true)
            ?? $units->firstWhere('unit_id', $this->base_unit_id)
            ?? $units->first();
    }

    public function latestBatchCost(): float
    {
        $latest = $this->batches()
            ->reorder()
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->first();

        return $latest ? (float) $latest->unit_cost : (float) $this->current_hpp;
    }

    public function hasRollUnit(): bool
    {
        if ($this->relationLoaded('units')) {
            return $this->units->contains(fn ($pu) => $pu->is_active && strtoupper($pu->unit?->code ?? '') === 'ROLL');
        }

        return $this->units()->where('is_active', true)
            ->whereHas('unit', fn ($q) => $q->whereRaw('UPPER(code) = ?', ['ROLL']))
            ->exists();
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->min_stock;
    }

    public function stockValue(): float
    {
        return round((float) $this->current_stock * (float) $this->current_hpp, 2);
    }
}
