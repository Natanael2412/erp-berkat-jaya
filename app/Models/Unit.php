<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use Auditable;

    protected $fillable = ['code', 'name', 'allows_decimal', 'updated_by'];

    protected $casts = [
        'allows_decimal' => 'boolean',
    ];

    public function productUnits()
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function allowsDecimal(): bool
    {
        return false;
    }
}
