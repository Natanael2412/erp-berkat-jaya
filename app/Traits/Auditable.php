<?php

namespace App\Traits;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Reusable Trait ringan untuk Audit Trail (R1):
 * - Mengisi kolom `updated_by` otomatis saat update (jika model tidak immutable & memiliki kolom tsb).
 * - Mencatat event `created`, `updated` (hanya jika ada perubahan non-ignored), dan `deleted` ke `audit_logs`.
 * - Aman saat berjalan di CLI/Seeder/Test ketika `auth()->id()` bernilai null.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::updating(function (Model $model) {
            if ($model->auditImmutable()) {
                return;
            }
            if ($model->hasUpdatedByColumn() && auth()->id()) {
                $model->setAttribute('updated_by', auth()->id());
            }
        });

        static::created(function (Model $model) {
            if (AuditLog::$suspended) {
                return;
            }

            AuditLog::record(
                'created',
                $model,
                $model->auditDescription('created'),
                null,
                $model->auditSanitizedAttributes($model->getAttributes()),
            );
        });

        static::updated(function (Model $model) {
            if (AuditLog::$suspended || $model->auditImmutable()) {
                return;
            }

            $changes = Arr::except($model->getChanges(), $model->auditIgnoredAttributes());
            if ($changes === []) {
                return;
            }

            $oldValues = [];
            foreach (array_keys($changes) as $key) {
                $oldValues[$key] = $model->getOriginal($key);
            }

            AuditLog::record(
                'updated',
                $model,
                $model->auditDescription('updated'),
                $model->auditSanitizedAttributes($oldValues),
                $model->auditSanitizedAttributes($changes),
            );
        });

        static::deleted(function (Model $model) {
            if (AuditLog::$suspended) {
                return;
            }

            AuditLog::record(
                'deleted',
                $model,
                $model->auditDescription('deleted'),
                $model->auditSanitizedAttributes($model->getOriginal()),
                null,
            );
        });
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest('id');
    }

    public function recordAudit(
        string $action,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
    ): AuditLog {
        return AuditLog::record($action, $this, $description, $oldValues, $newValues, $userId);
    }

    public function auditImmutable(): bool
    {
        return false;
    }

    public function hasUpdatedByColumn(): bool
    {
        return true;
    }

    /** @return array<int, string> */
    public function auditIgnoredAttributes(): array
    {
        return ['password', 'remember_token', 'created_at', 'updated_at', 'updated_by'];
    }

    /** @param  array<string, mixed>  $attributes */
    public function auditSanitizedAttributes(array $attributes): array
    {
        return Arr::except($attributes, ['password', 'remember_token', 'created_at', 'updated_at']);
    }

    public function auditDescription(string $action): string
    {
        $module = AuditLog::MODULES[static::class] ?? class_basename(static::class);
        $label = $this->auditLabel();
        $verb = match ($action) {
            'created' => 'Menambahkan',
            'updated' => 'Mengubah',
            'deleted' => 'Menghapus',
            default => ucfirst($action),
        };

        return trim("{$verb} {$module}" . ($label ? " {$label}" : ''));
    }

    public function auditLabel(): string
    {
        foreach (['po_number', 'gr_number', 'return_number', 'payment_number', 'invoice_number', 'journal_number', 'sku', 'code', 'name', 'email'] as $attr) {
            $val = $this->getAttribute($attr);
            if ($val) {
                return (string) $val;
            }
        }

        return '#' . $this->getKey();
    }
}

