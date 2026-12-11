<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Jurnal bersifat immutable. Koreksi dilakukan lewat JournalService::reverse().
 */
class Journal extends Model
{
    use Auditable;

    public const TEMPLATE_TYPES = [
        'expense' => 'Beban Operasional',
        'transfer' => 'Transfer Kas/Bank',
        'capital' => 'Setoran Modal',
        'drawing' => 'Prive Pemilik',
    ];

    protected $fillable = [
        'journal_number',
        'journal_date',
        'description',
        'template_type',
        'source_type',
        'source_id',
        'reversal_of_id',
        'created_by',
        'updated_by',
    ];

    public function auditImmutable(): bool
    {
        return true;
    }

    protected $casts = ['journal_date' => \App\Casts\DateOnly::class];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Jurnal tidak boleh diubah. Gunakan jurnal pembalik.'));
        static::deleting(fn () => throw new \LogicException('Jurnal tidak boleh dihapus. Gunakan jurnal pembalik.'));
    }

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }

    public function source()
    {
        if ($this->exists && ($this->source_id === null || ! class_exists(self::getActualClassNameForMorph((string) $this->source_type)))) {
            return $this->morphEagerTo('source', 'source_type', 'source_id', null);
        }

        return $this->morphTo();
    }

    public function reversalOf()
    {
        return $this->belongsTo(Journal::class, 'reversal_of_id');
    }

    public function reversedBy()
    {
        return $this->hasOne(Journal::class, 'reversal_of_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function totalDebit(): float
    {
        return round((float) $this->lines->sum('debit'), 2);
    }

    public function totalCredit(): float
    {
        return round((float) $this->lines->sum('credit'), 2);
    }
}
