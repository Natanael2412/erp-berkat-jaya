<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UPDATED_BY_TABLES = [
        'users',
        'units',
        'suppliers',
        'products',
        'product_units',
        'purchase_orders',
        'purchase_returns',
        'sales',
        'supplier_payments',
        'opening_balance_items',
        'accounts',
        'journals',
    ];

    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('user_id');
            $table->index('created_at');
        });

        foreach (self::UPDATED_BY_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        Schema::table('sales', function (Blueprint $table) {
            $table->string('payment_proof', 255)->nullable()->after('payment_reference');
            $table->foreignId('payment_proof_uploaded_by')
                ->nullable()
                ->after('payment_proof')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('payment_proof_uploaded_at')->nullable()->after('payment_proof_uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_proof_uploaded_by');
            $table->dropColumn(['payment_proof', 'payment_proof_uploaded_at']);
        });

        foreach (array_reverse(self::UPDATED_BY_TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('updated_by');
            });
        }

        Schema::dropIfExists('audit_logs');
    }
};

