<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AuditLog extends Model
{
    public $timestamps = false;

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    public static bool $suspended = false;

    public const ACTIONS = [
        'created' => 'Dibuat',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus',
        'voided' => 'Void Penjualan',
        'locked' => 'Kunci Saldo Awal',
        'settled' => 'Pelunasan Saldo Awal',
        'upload_proof' => 'Upload Bukti Bayar',
        'write_off' => 'Write-off Stok',
        'price_changed' => 'Ubah Harga Jual',
        'confirm_replacement' => 'Konfirmasi Pengganti',
        'convert_settlement' => 'Konversi Retur',
    ];

    public const MODULES = [
        Product::class => 'Produk',
        ProductUnit::class => 'Satuan Produk',
        Unit::class => 'Master Satuan',
        Supplier::class => 'Supplier',
        PurchaseOrder::class => 'Purchase Order',
        GoodsReceipt::class => 'Penerimaan Barang (GR)',
        PurchaseReturn::class => 'Retur Pembelian',
        SupplierPayment::class => 'Pembayaran Supplier',
        Sale::class => 'Penjualan (POS)',
        Journal::class => 'Jurnal Umum',
        OpeningBalanceItem::class => 'Saldo Awal',
        Account::class => 'Bagan Akun (COA)',
        User::class => 'Pengguna',
    ];

    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'description',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function auditable()
    {
        return $this->morphTo();
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? ucfirst(str_replace('_', ' ', (string) $this->action));
    }

    public function moduleLabel(): string
    {
        return self::MODULES[$this->auditable_type] ?? class_basename((string) $this->auditable_type);
    }

    /**
     * Jalankan closure tanpa memicu logging otomatis dari trait Auditable
     * (dipakai saat bisnis mencatat aksi eksplisit seperti voided / upload_proof agar tidak dobel).
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutAuditing(callable $callback): mixed
    {
        $prev = self::$suspended;
        self::$suspended = true;
        try {
            return $callback();
        } finally {
            self::$suspended = $prev;
        }
    }

    /**
     * Catat entri audit secara eksplisit maupun dari Trait Auditable.
     */
    public static function record(
        string $action,
        Model $auditable,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
    ): self {
        $resolvedUserId = $userId
            ?? auth()->id()
            ?? self::inferActorId($auditable);

        $sensitive = ['password', 'remember_token'];
        $cleanOld = $oldValues !== null ? Arr::except($oldValues, $sensitive) : null;
        $cleanNew = $newValues !== null ? Arr::except($newValues, $sensitive) : null;

        $ip = null;
        if (! app()->runningInConsole() && request()) {
            $ip = request()->ip();
        }

        return self::create([
            'user_id' => $resolvedUserId,
            'action' => $action,
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'old_values' => $cleanOld ?: null,
            'new_values' => $cleanNew ?: null,
            'description' => $description ? mb_substr($description, 0, 255) : null,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }

    private static function inferActorId(Model $model): ?int
    {
        foreach (['updated_by', 'voided_by', 'resolved_by', 'locked_by', 'payment_proof_uploaded_by', 'created_by', 'received_by', 'cashier_id'] as $col) {
            $val = $model->getAttribute($col);
            if ($val) {
                return (int) $val;
            }
        }

        return null;
    }
}

